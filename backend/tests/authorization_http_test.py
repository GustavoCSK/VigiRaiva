"""Synthetic HTTP authorization checks for M1 roles, CSRF, and live sessions."""
import http.cookiejar
import json
import os
import pathlib
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.request
import uuid
from contextlib import closing

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("PHP_BIN", "php")
PASSWORD = "synthetic-password-123"
PERSON_NAME = "Synthetic Citizen"
PERSON_PHONE = "11999999999"
PERSON_CPF = "52998224725"


class Client:
    def __init__(self, base):
        self.base = base
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
        )

    def request(self, path, method="GET", data=None, headers=None):
        headers = dict(headers or {})
        if isinstance(data, dict):
            payload = json.dumps(data).encode()
            headers.setdefault("Content-Type", "application/json")
        else:
            payload = data
        req = urllib.request.Request(self.base + path, data=payload, method=method, headers=headers)
        try:
            with self.opener.open(req, timeout=10) as response:
                return response.status, response.headers, response.read()
        except urllib.error.HTTPError as error:
            return error.code, error.headers, error.read()


def login(client, username, origin=None):
    headers = {} if origin is None else {"Origin": origin}
    status, _, body = client.request(
        "/api/sessao", "POST", {"usuario": username, "senha": PASSWORD}, headers
    )
    assert status == 200, (status, body[:200])
    return json.loads(body)["csrf_token"]


def create_user(env, username, role):
    args = [PHP, "backend/bin/create-user.php", "--password-stdin"]
    if role is not None:
        args.append(f"--perfil={role}")
    subprocess.run(
        args,
        input=f"{username}\n{PASSWORD}\n",
        cwd=ROOT,
        env=env,
        check=True,
        capture_output=True,
        text=True,
    )


def submit_occurrence(client, kind, personal=False):
    boundary = "----vigi-auth-" + uuid.uuid4().hex
    fields = {
        "tipo": kind,
        "latitude": "-26.177",
        "longitude": "-50.393",
        "origem_localizacao": "manual",
        "porte": "medio",
        "agressivo": "0",
        "saude": "saudavel",
        "em_grupo": "0",
    }
    if personal:
        fields.update({"nome": PERSON_NAME, "telefone": PERSON_PHONE, "cpf": PERSON_CPF})
    body = b"".join(
        (
            f"--{boundary}\r\nContent-Disposition: form-data; name=\"{name}\"\r\n\r\n{value}\r\n"
        ).encode()
        for name, value in fields.items()
    ) + f"--{boundary}--\r\n".encode()
    status, _, response = client.request(
        "/api/ocorrencias",
        "POST",
        body,
        {
            "Content-Type": f"multipart/form-data; boundary={boundary}",
            "Idempotency-Key": str(uuid.uuid4()),
        },
    )
    assert status == 201, (status, response[:200])
    return json.loads(response)


def expect_pdf(client, csrf, include_personal, should_include_contact):
    selecao = ["resumo", "campos_basicos"]
    if include_personal:
        selecao.append("dados_pessoais")
    status, headers, body = client.request(
        "/api/relatorios",
        "POST",
        {"selecao": selecao, "filtros": {}, "campos": ["protocolo"]},
        {"X-CSRF-Token": csrf},
    )
    assert status == 200 and headers.get_content_type() == "application/pdf", (status, body[:200])
    assert body.startswith(b"%PDF-1.4")
    for value in (PERSON_NAME, PERSON_PHONE, PERSON_CPF):
        assert (value.encode() in body) is should_include_contact, "PDF personal-data inclusion did not match authorization"


def rejected_login_keeps_session(client, username, base, origin=None, content_type="application/json"):
    headers = {"Content-Type": content_type}
    if origin is not None:
        headers["Origin"] = origin
    payload = json.dumps({"usuario": username, "senha": PASSWORD}).encode()
    status, _, body = client.request("/api/sessao", "POST", payload, headers)
    assert 400 <= status < 500, ("unsafe login was not rejected", status, body[:200])
    status, _, body = client.request("/api/sessao")
    assert status == 200, ("rejected login replaced or cleared the existing session", status, body[:200])
    return json.loads(body)


def main():
    with tempfile.TemporaryDirectory(prefix="vigi-auth-http-") as tmp:
        env = os.environ.copy()
        env["DB_PATH"] = str(pathlib.Path(tmp) / "test.sqlite")
        subprocess.run([PHP, "backend/bin/migrate.php"], cwd=ROOT, env=env, check=True, capture_output=True)

        users = {
            "synthetic-agent": "agente",
            "synthetic-manager": "gestor",
            "synthetic-admin": "administrador",
            "synthetic-legacy": "agente",
            "synthetic-no-access": "agente",
        }
        for username, role in users.items():
            create_user(env, username, role)
        with closing(sqlite3.connect(env["DB_PATH"])) as db:
            db.execute(
                "UPDATE usuarios SET perfil=NULL, permissoes=? WHERE usuario=?",
                ('["atendimento","unificacao","exportacao","dados_pessoais"]', "synthetic-legacy"),
            )
            db.execute(
                "UPDATE usuarios SET perfil=NULL, permissoes='[]' WHERE usuario=?",
                ("synthetic-no-access",),
            )
            db.commit()

        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        process = subprocess.Popen(
            [PHP, "-S", f"127.0.0.1:{port}", "-t", "frontend", "tools/dev-router.php"],
            cwd=ROOT,
            env=env,
            stdout=subprocess.DEVNULL,
            stderr=subprocess.DEVNULL,
        )
        base = f"http://127.0.0.1:{port}"
        try:
            visitor = Client(base)
            for _ in range(40):
                try:
                    visitor.request("/api/territorio")
                    break
                except urllib.error.URLError:
                    time.sleep(0.1)
            status, _, _ = visitor.request("/api/ocorrencias")
            assert status == 401, status
            status, _, body = visitor.request("/api/animais/1/fotos")
            assert status == 401, (status, body[:200])
            status, _, body = visitor.request("/api/imagens/1")
            assert status == 401, (status, body[:200])
            no_access = Client(base)
            login(no_access, "synthetic-no-access")
            status, _, body = no_access.request("/api/animais/1/fotos")
            assert status == 403, (status, body[:200])
            status, _, body = no_access.request("/api/imagens/1")
            assert status == 403, (status, body[:200])

            # Unsafe login attempts must not replace an authenticated browser session.
            agent = Client(base)
            agent_csrf = login(agent, "synthetic-agent", origin=base)
            for kwargs in (
                {"origin": "https://attacker.invalid"},
                {"origin": "null"},
                {"origin": base, "content_type": "text/plain"},
            ):
                session = rejected_login_keeps_session(agent, "synthetic-admin", base, **kwargs)
                assert session["usuario"]["usuario"] == "synthetic-agent"
                assert session["usuario"]["perfil"] == "agente"

            # A non-browser JSON client without Origin and a same-origin browser login both work.
            manager = Client(base)
            manager_csrf = login(manager, "synthetic-manager")
            assert json.loads(manager.request("/api/sessao")[2])["usuario"]["perfil"] == "gestor"
            admin = Client(base)
            admin_csrf = login(admin, "synthetic-admin", origin=base)
            legacy = Client(base)
            legacy_csrf = login(legacy, "synthetic-legacy")
            assert json.loads(legacy.request("/api/sessao")[2])["usuario"]["perfil"] is None

            public = Client(base)
            attack = submit_occurrence(public, "mordedura", personal=True)
            sighting = submit_occurrence(public, "avistamento")

            status, _, body = visitor.request(f"/api/ocorrencias/{attack['id']}")
            assert status == 401, (status, body[:200])
            status, _, body = visitor.request("/api/relatorios/previa/ocorrencias?pagina=1&limite=20")
            assert status == 401, (status, body[:200])
            status, _, body = agent.request("/api/relatorios/previa/ocorrencias?pagina=1&limite=20")
            assert status == 200, (status, body[:200])
            preview = json.loads(body)
            assert preview["total"] == 2 and preview["pagina"] == 1 and preview["limite"] == 20, preview
            assert set(preview["items"][0]) == {"id", "protocolo", "tipo", "enviada_em", "bairro_id"}, preview
            status, _, body = agent.request(f"/api/ocorrencias/{attack['id']}")
            assert status == 200, (status, body[:200])
            occurrence = json.loads(body)["ocorrencia"]
            assert [occurrence.get(key) for key in ("nome", "telefone", "cpf")] == [PERSON_NAME, PERSON_PHONE, PERSON_CPF]
            with closing(sqlite3.connect(env["DB_PATH"])) as db:
                animal_id = db.execute("SELECT animal_id FROM ocorrencias WHERE id=?", (attack["id"],)).fetchone()[0]
            status, _, body = agent.request(f"/api/animais/{animal_id}/fotos")
            assert status == 200 and json.loads(body)["total"] == 0, (status, body[:200])
            assert "unificacao_corrigir" not in json.loads(agent.request("/api/sessao")[2])["usuario"]["permissoes"]

            expect_pdf(agent, agent_csrf, include_personal=False, should_include_contact=False)
            status, _, body = agent.request(
                "/api/relatorios",
                "POST",
                {"selecao": ["resumo", "campos_basicos", "dados_pessoais"], "filtros": {}, "campos": ["protocolo"]},
                {"X-CSRF-Token": agent_csrf},
            )
            assert status == 403, (status, body[:200])
            expect_pdf(manager, manager_csrf, include_personal=True, should_include_contact=True)
            expect_pdf(admin, admin_csrf, include_personal=True, should_include_contact=True)
            expect_pdf(admin, admin_csrf, include_personal=False, should_include_contact=False)
            expect_pdf(legacy, legacy_csrf, include_personal=True, should_include_contact=True)

            # A foreign token and a missing token both fail before the mutation executes.
            status, _, body = agent.request(
                f"/api/ocorrencias/{attack['id']}/leitura", "POST", {}, {}
            )
            assert status == 403, (status, body[:200])
            status, _, body = agent.request(
                f"/api/ocorrencias/{attack['id']}/leitura",
                "POST",
                {},
                {"X-CSRF-Token": manager_csrf},
            )
            assert status == 403, (status, body[:200])
            status, _, body = agent.request(
                f"/api/ocorrencias/{attack['id']}/leitura",
                "POST",
                {},
                {"X-CSRF-Token": agent_csrf},
            )
            assert status == 200, (status, body[:200])

            with closing(sqlite3.connect(env["DB_PATH"])) as db:
                animal_ids = {}
                for occurrence_id in (attack["id"], sighting["id"]):
                    row = db.execute(
                        "SELECT animal_id FROM ocorrencias WHERE id=?", (occurrence_id,)
                    ).fetchone()
                    animal_ids[occurrence_id] = row[0]
            merge_payload = {
                "manter_id": animal_ids[attack["id"]],
                "mesclar_ids": [animal_ids[sighting["id"]]],
                "resolucao": {"houve_ataque": None, "vacinado": None, "castrado": None},
                "versoes": {str(animal_ids[attack["id"]]): 1, str(animal_ids[sighting["id"]]): 1},
            }
            status, _, body = manager.request(
                "/api/animais/unificacoes", "POST", merge_payload, {"X-CSRF-Token": manager_csrf}
            )
            assert status == 201, (status, body[:200])
            merge_id = json.loads(body)["unificacao_id"]
            status, _, body = agent.request(
                f"/api/animais/unificacoes/{merge_id}/correcoes",
                "POST",
                {},
                {"X-CSRF-Token": agent_csrf},
            )
            assert status == 403, (status, body[:200])

            # Role and active-state changes are read from SQLite for the same session cookie.
            with closing(sqlite3.connect(env["DB_PATH"])) as db:
                db.execute("UPDATE usuarios SET perfil='agente' WHERE usuario='synthetic-manager'")
                db.commit()
            status, _, body = manager.request("/api/sessao")
            assert status == 200 and json.loads(body)["usuario"]["perfil"] == "agente", (status, body[:200])
            status, _, body = manager.request(
                "/api/relatorios",
                "POST",
                {"selecao": ["resumo", "campos_basicos", "dados_pessoais"], "filtros": {}, "campos": ["protocolo"]},
                {"X-CSRF-Token": manager_csrf},
            )
            assert status == 403, (status, body[:200])

            with closing(sqlite3.connect(env["DB_PATH"])) as db:
                db.execute("UPDATE usuarios SET ativo=0 WHERE usuario='synthetic-admin'")
                db.commit()
            status, _, body = admin.request("/api/sessao")
            assert status == 401, (status, body[:200])

            print("OK HTTP authorization: visitor, role matrix, CSRF, login CSRF, demotion, deactivation")
        finally:
            process.terminate()
            process.wait(timeout=5)


if __name__ == "__main__":
    main()
