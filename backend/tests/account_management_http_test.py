"""Synthetic M3 account-management HTTP checks using an isolated SQLite database."""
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
from contextlib import closing

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("PHP_BIN", "php")
PASSWORD = "synthetic-password-123"
NEW_PASSWORD = "synthetic-new-password-456"
RESET_PASSWORD = "synthetic-reset-password-789"
BOUNDARY_PASSWORD = "x" * 72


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
        request = urllib.request.Request(
            self.base + path, data=payload, method=method, headers=headers
        )
        try:
            with self.opener.open(request, timeout=10) as response:
                return response.status, response.headers, response.read()
        except urllib.error.HTTPError as error:
            return error.code, error.headers, error.read()


def body_json(response):
    status, _, body = response
    try:
        return json.loads(body)
    except (json.JSONDecodeError, UnicodeDecodeError) as error:
        raise AssertionError((status, body[:300])) from error


def login(client, username, password=PASSWORD):
    response = client.request(
        "/api/sessao",
        "POST",
        {"usuario": username, "senha": password},
        {"Content-Type": "application/json"},
    )
    assert response[0] == 200, (response[0], response[2][:300])
    session = body_json(response)
    assert "senha" not in session["usuario"] and "senha_hash" not in session["usuario"]
    return session["csrf_token"]


def create_user(env, username, role, password=PASSWORD):
    subprocess.run(
        [PHP, "backend/bin/create-user.php", "--password-stdin", f"--perfil={role}"],
        input=f"{username}\n{password}\n",
        cwd=ROOT,
        env=env,
        check=True,
        capture_output=True,
        text=True,
    )


def account_id(env, username):
    with closing(sqlite3.connect(env["DB_PATH"])) as db:
        row = db.execute("SELECT id FROM usuarios WHERE usuario=?", (username,)).fetchone()
    assert row is not None, username
    return row[0]


def assert_error(response, status, code=None):
    assert response[0] == status, (response[0], response[2][:300])
    payload = body_json(response)
    assert "error" in payload, payload
    if code is not None:
        assert payload["error"]["code"] == code, payload
    return payload


def assert_public_account(payload):
    account = payload["usuario"] if isinstance(payload.get("usuario"), dict) else payload
    assert set(account) == {"id", "usuario", "perfil", "ativo"}, account
    assert isinstance(account["ativo"], bool), account
    return account


def main():
    with tempfile.TemporaryDirectory(prefix="vigi-accounts-http-") as tmp:
        env = os.environ.copy()
        env["DB_PATH"] = str(pathlib.Path(tmp) / "test.sqlite")
        subprocess.run(
            [PHP, "backend/bin/migrate.php"],
            cwd=ROOT,
            env=env,
            check=True,
            capture_output=True,
        )
        for username, role in (
            ("synthetic-admin", "administrador"),
            ("synthetic-agent", "agente"),
            ("synthetic-manager", "gestor"),
            ("synthetic-legacy", "agente"),
        ):
            create_user(env, username, role)
        with closing(sqlite3.connect(env["DB_PATH"])) as db:
            db.execute(
                "UPDATE usuarios SET perfil=NULL, permissoes=? WHERE usuario=?",
                (
                    '["atendimento","unificacao","exportacao","dados_pessoais"]',
                    "synthetic-legacy",
                ),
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
            else:
                raise AssertionError("Isolated PHP server did not start")

            admin = Client(base)
            agent = Client(base)
            manager = Client(base)
            legacy = Client(base)
            admin_csrf = login(admin, "synthetic-admin")
            agent_csrf = login(agent, "synthetic-agent")
            manager_csrf = login(manager, "synthetic-manager")
            legacy_csrf = login(legacy, "synthetic-legacy")

            assert_error(visitor.request("/api/usuarios"), 401, "UNAUTHENTICATED")
            for client in (agent, manager, legacy):
                assert_error(client.request("/api/usuarios"), 403, "FORBIDDEN")
                assert_error(
                    client.request(
                        "/api/usuarios",
                        "POST",
                        {
                            "usuario": "privilege-escalation",
                            "senha": PASSWORD,
                            "perfil": "administrador",
                        },
                        {"X-CSRF-Token": "foreign"},
                    ),
                    403,
                    "FORBIDDEN",
                )

            response = admin.request("/api/usuarios")
            assert response[0] == 200, (response[0], response[2][:300])
            listed = body_json(response)["items"]
            assert len(listed) == 4
            for account in listed:
                assert_public_account(account)
            assert PASSWORD.encode() not in response[2] and b"senha_hash" not in response[2]

            headers = {"X-CSRF-Token": admin_csrf}
            boundary_account = admin.request(
                "/api/usuarios",
                "POST",
                {"usuario": "boundary-pass", "senha": BOUNDARY_PASSWORD, "perfil": "agente"},
                headers,
            )
            assert boundary_account[0] == 201, (boundary_account[0], boundary_account[2][:300])
            boundary_login = Client(base)
            login(boundary_login, "boundary-pass", BOUNDARY_PASSWORD)

            created_response = admin.request(
                "/api/usuarios",
                "POST",
                {"usuario": "created.agent", "senha": PASSWORD, "perfil": "agente"},
                headers,
            )
            assert created_response[0] == 201, (
                created_response[0],
                created_response[2][:300],
            )
            created = assert_public_account(body_json(created_response))
            assert created["perfil"] == "agente" and created["ativo"] is True
            created_id = created["id"]
            for role in ("gestor", "administrador"):
                response = admin.request(
                    "/api/usuarios", "POST",
                    {"usuario": f"created.{role}", "senha": PASSWORD, "perfil": role},
                    headers,
                )
                assert response[0] == 201, (response[0], response[2][:300])
                assert assert_public_account(body_json(response))["perfil"] == role

            for payload in (
                {"usuario": "created.agent", "senha": PASSWORD, "perfil": "agente"},
                {"usuario": "bad name", "senha": PASSWORD, "perfil": "agente"},
                {"usuario": "bad-user\n", "senha": PASSWORD, "perfil": "agente"},
                {"usuario": "short-password", "senha": "short", "perfil": "agente"},
                {"usuario": "long-password", "senha": "x" * 73, "perfil": "agente"},
                {"usuario": "multibyte-long", "senha": "é" * 37, "perfil": "agente"},
                {"usuario": "nul-password", "senha": "x" * 11 + "\0", "perfil": "agente"},
                {"usuario": "bad-role", "senha": PASSWORD, "perfil": "root"},
                {"usuario": "bad-role", "senha": PASSWORD, "perfil": None},
                {"usuario": ["array-user"], "senha": PASSWORD, "perfil": "agente"},
            ):
                assert_error(
                    admin.request("/api/usuarios", "POST", payload, headers),
                    422,
                    "VALIDATION_ERROR",
                )

            assert_error(
                admin.request(
                    "/api/usuarios",
                    "POST",
                    {"usuario": "missing-csrf", "senha": PASSWORD, "perfil": "agente"},
                ),
                403,
                "CSRF_INVALID",
            )
            assert_error(
                admin.request(
                    "/api/usuarios",
                    "POST",
                    {"usuario": "foreign-csrf", "senha": PASSWORD, "perfil": "agente"},
                    {"X-CSRF-Token": agent_csrf},
                ),
                403,
                "CSRF_INVALID",
            )
            # An agent cannot grant itself a profile or administrator permission.
            assert_error(
                agent.request(
                    f"/api/usuarios/{account_id(env, 'synthetic-agent')}",
                    "PATCH",
                    {"perfil": "administrador"},
                    {"X-CSRF-Token": agent_csrf},
                ),
                403,
                "FORBIDDEN",
            )

            # Wrong current password and unsafe requests leave the account unchanged.
            assert_error(
                agent.request(
                    "/api/conta/senha",
                    "PUT",
                    {"senha_atual": "incorrect-current", "nova_senha": NEW_PASSWORD},
                    {"X-CSRF-Token": agent_csrf},
                ),
                422,
                "VALIDATION_ERROR",
            )
            for current, new in (
                ("\0" + PASSWORD, NEW_PASSWORD),
                (PASSWORD, "x" * 11 + "\0"),
            ):
                assert_error(
                    agent.request(
                        "/api/conta/senha",
                        "PUT",
                        {"senha_atual": current, "nova_senha": new},
                        {"X-CSRF-Token": agent_csrf},
                    ),
                    422,
                    "VALIDATION_ERROR",
                )
            assert_error(
                agent.request(
                    "/api/conta/senha",
                    "PUT",
                    {"senha_atual": PASSWORD, "nova_senha": NEW_PASSWORD},
                ),
                403,
                "CSRF_INVALID",
            )
            assert_error(
                agent.request(
                    "/api/conta/senha",
                    "PUT",
                    {"senha_atual": PASSWORD, "nova_senha": NEW_PASSWORD},
                    {"X-CSRF-Token": admin_csrf},
                ),
                403,
                "CSRF_INVALID",
            )
            assert_error(
                agent.request(
                    "/api/conta/senha",
                    "PUT",
                    {"senha_atual": PASSWORD, "nova_senha": []},
                    {"X-CSRF-Token": agent_csrf},
                ),
                422,
                "VALIDATION_ERROR",
            )
            assert_error(
                agent.request(
                    "/api/conta/senha",
                    "PUT",
                    {"senha_atual": PASSWORD, "nova_senha": "x" * 73},
                    {"X-CSRF-Token": agent_csrf},
                ),
                422,
                "VALIDATION_ERROR",
            )

            other_agent = Client(base)
            login(other_agent, "synthetic-agent")
            changed_response = agent.request(
                "/api/conta/senha",
                "PUT",
                {"senha_atual": PASSWORD, "nova_senha": NEW_PASSWORD},
                {"X-CSRF-Token": agent_csrf},
            )
            assert changed_response[0] == 200, (
                changed_response[0],
                changed_response[2][:300],
            )
            changed = body_json(changed_response)
            assert changed["usuario"]["perfil"] == "agente"
            assert changed["csrf_token"] and changed["csrf_token"] != agent_csrf
            agent_csrf = changed["csrf_token"]
            assert agent.request("/api/sessao")[0] == 200
            assert_error(other_agent.request("/api/sessao"), 401, "UNAUTHENTICATED")
            old_login = Client(base)
            assert_error(
                old_login.request(
                    "/api/sessao",
                    "POST",
                    {"usuario": "synthetic-agent", "senha": PASSWORD},
                    {"Content-Type": "application/json"},
                ),
                401,
                "INVALID_CREDENTIALS",
            )
            new_login = Client(base)
            login(new_login, "synthetic-agent", NEW_PASSWORD)

            # Role changes and deactivation apply to the same existing cookie immediately.
            manager_id = account_id(env, "synthetic-manager")
            demoted_response = admin.request(
                f"/api/usuarios/{manager_id}",
                "PATCH",
                {"perfil": "agente"},
                headers,
            )
            assert demoted_response[0] == 200
            assert assert_public_account(body_json(demoted_response))["perfil"] == "agente"
            manager_session = body_json(manager.request("/api/sessao"))
            assert manager_session["usuario"]["perfil"] == "agente"
            assert "dados_pessoais_exportar" not in manager_session["usuario"]["permissoes"]
            deactivated_response = admin.request(
                f"/api/usuarios/{manager_id}", "PATCH", {"ativo": False}, headers
            )
            assert deactivated_response[0] == 200
            assert assert_public_account(body_json(deactivated_response))["ativo"] is False
            assert_error(manager.request("/api/sessao"), 401, "UNAUTHENTICATED")
            ordered_accounts = body_json(admin.request("/api/usuarios"))["items"]
            assert ordered_accounts[-1]["id"] == manager_id and ordered_accounts[-1]["ativo"] is False
            reactivated_response = admin.request(
                f"/api/usuarios/{manager_id}", "PATCH", {"ativo": True}, headers
            )
            assert reactivated_response[0] == 200
            assert_error(manager.request("/api/sessao"), 401, "UNAUTHENTICATED")
            relogged_manager = Client(base)
            login(relogged_manager, "synthetic-manager")

            # Administrative recovery preserves role/state and revokes all target sessions.
            assert_error(
                admin.request(
                    f"/api/usuarios/{created_id}/senha",
                    "PUT",
                    {"nova_senha": "x" * 73},
                    headers,
                ),
                422,
                "VALIDATION_ERROR",
            )
            assert_error(
                admin.request(
                    f"/api/usuarios/{created_id}/senha",
                    "PUT",
                    {"nova_senha": "x" * 11 + "\0"},
                    headers,
                ),
                422,
                "VALIDATION_ERROR",
            )
            reset_response = admin.request(
                f"/api/usuarios/{created_id}/senha",
                "PUT",
                {"nova_senha": RESET_PASSWORD},
                headers,
            )
            assert reset_response[0] == 200, (reset_response[0], reset_response[2][:300])
            reset = assert_public_account(body_json(reset_response))
            assert reset["perfil"] == "agente" and reset["ativo"] is True
            # The target used above had no cookie; reset the signed-in agent separately.
            agent_id = account_id(env, "synthetic-agent")
            reset_agent_response = admin.request(
                f"/api/usuarios/{agent_id}/senha",
                "PUT",
                {"nova_senha": RESET_PASSWORD},
                headers,
            )
            assert reset_agent_response[0] == 200
            assert_error(agent.request("/api/sessao"), 401, "UNAUTHENTICATED")
            assert_error(new_login.request("/api/sessao"), 401, "UNAUTHENTICATED")
            reset_login = Client(base)
            reset_csrf = login(reset_login, "synthetic-agent", RESET_PASSWORD)
            assert body_json(reset_login.request("/api/sessao"))["usuario"]["perfil"] == "agente"

            # Invalid account updates fail closed without mass assignment or privilege elevation.
            for payload in (
                {"perfil": "root"},
                {"perfil": None},
                {"ativo": "yes"},
                {"ativo": 1},
                {},
            ):
                assert_error(
                    admin.request(f"/api/usuarios/{agent_id}", "PATCH", payload, headers),
                    422,
                    "VALIDATION_ERROR",
                )
            for suffix, payload in (
                (f"/api/usuarios/{agent_id}", {"perfil": "administrador", "ativo": True}),
                (f"/api/usuarios/{agent_id}/senha", {"nova_senha": RESET_PASSWORD}),
            ):
                method = "PATCH" if suffix.endswith(str(agent_id)) else "PUT"
                assert_error(
                    admin.request(suffix, method, payload, {"X-CSRF-Token": reset_csrf}),
                    403,
                    "CSRF_INVALID",
                )
            assert_error(
                admin.request("/api/usuarios/999999", "PATCH", {"ativo": False}, headers),
                404,
                "NOT_FOUND",
            )
            assert_error(
                admin.request(
                    "/api/usuarios/999999/senha", "PUT", {"nova_senha": RESET_PASSWORD}, headers
                ),
                404,
                "NOT_FOUND",
            )

            # The sole administrator cannot remove their own access or deactivate themselves.
            admin_id = account_id(env, "synthetic-admin")
            for payload in ({"perfil": "gestor"}, {"ativo": False}):
                assert_error(
                    admin.request(f"/api/usuarios/{admin_id}", "PATCH", payload, headers),
                    422,
                    "VALIDATION_ERROR",
                )
            assert body_json(admin.request("/api/sessao"))["usuario"]["perfil"] == "administrador"

            # Legacy administration remains denied, while legacy users can rotate their own password.
            legacy_change = legacy.request(
                "/api/conta/senha",
                "PUT",
                {"senha_atual": PASSWORD, "nova_senha": NEW_PASSWORD},
                {"X-CSRF-Token": legacy_csrf},
            )
            assert legacy_change[0] == 200, (legacy_change[0], legacy_change[2][:300])
            assert body_json(legacy_change)["usuario"]["perfil"] is None
            assert_error(legacy.request("/api/usuarios"), 403, "FORBIDDEN")

            with closing(sqlite3.connect(env["DB_PATH"])) as db:
                audit_rows = db.execute(
                    "SELECT autor_id,acao,entidade,entidade_id,detalhes FROM auditoria "
                    "WHERE acao IN ('conta_criada','conta_atualizada','senha_redefinida','senha_alterada')"
                ).fetchall()
            assert len(audit_rows) == 11, audit_rows
            actions = [row[1] for row in audit_rows]
            assert actions.count("conta_criada") == 4
            assert actions.count("conta_atualizada") == 3
            assert actions.count("senha_redefinida") == 2
            assert actions.count("senha_alterada") == 2
            assert all(row[2] == "usuario" for row in audit_rows)
            assert all(
                secret.encode() not in json.dumps(row).encode()
                for row in audit_rows
                for secret in (PASSWORD, NEW_PASSWORD, RESET_PASSWORD, BOUNDARY_PASSWORD)
            ), audit_rows
            admin_id = account_id(env, "synthetic-admin")
            created_audit = next(row for row in audit_rows if row[1] == "conta_criada" and row[3] == created_id)
            assert created_audit[0] == admin_id and created_audit[3] == created_id
            assert json.loads(created_audit[4]) == {"perfil": "agente", "ativo": True}
            reset_audits = [row for row in audit_rows if row[1] == "senha_redefinida"]
            assert all(row[0] == admin_id and json.loads(row[4]) == {} for row in reset_audits), (admin_id, reset_audits)
            self_password_audits = [row for row in audit_rows if row[1] == "senha_alterada"]
            assert all(row[0] == row[3] and json.loads(row[4]) == {} for row in self_password_audits)

            print(
                "OK account HTTP: role matrix, CRUD, CSRF, password reset, session revocation, "
                "lockout safeguards, and secret-free audit"
            )
        finally:
            process.terminate()
            process.wait(timeout=5)


if __name__ == "__main__":
    main()
