"""Synthetic end-to-end checks against the development router and a temporary SQLite DB."""
import json
import os
import pathlib
import socket
import sqlite3
import struct
import subprocess
import tempfile
import time
import urllib.error
import urllib.request
import http.cookiejar
import uuid
import zlib
from io import BytesIO
from contextlib import closing

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("PHP_BIN", "php")


def png():
    def chunk(tag, data):
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data))
    raw = b"\x00\xff\x00\x00\xff" * 2
    return b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", 1, 2, 8, 6, 0, 0, 0)) + chunk(b"IDAT", zlib.compress(raw)) + chunk(b"IEND", b"")


def main():
    with tempfile.TemporaryDirectory(prefix="vigi-http-") as tmp:
        gallery_image = None
        env = os.environ.copy()
        env["DB_PATH"] = str(pathlib.Path(tmp) / "test.sqlite")
        env["REPORT_MAX_OCCURRENCES"] = "1"
        subprocess.run([PHP, "backend/bin/migrate.php"], cwd=ROOT, env=env, check=True, capture_output=True)
        subprocess.run([PHP, "backend/bin/create-user.php", "--password-stdin", "--perfil=administrador"], input="synthetic-user\nsynthetic-password-123\n", cwd=ROOT, env=env, check=True, capture_output=True, text=True)
        subprocess.run([PHP, "backend/bin/create-user.php", "--password-stdin", "--perfil=agente"], input="restricted-user\nsynthetic-password-123\n", cwd=ROOT, env=env, check=True, capture_output=True, text=True)
        with closing(sqlite3.connect(env["DB_PATH"])) as db:
            db.execute('UPDATE usuarios SET perfil=NULL, permissoes=? WHERE usuario=?', ('["atendimento"]', 'restricted-user'))
            db.commit()
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        process = subprocess.Popen([PHP, "-S", f"127.0.0.1:{port}", "-t", "frontend", "tools/dev-router.php"], cwd=ROOT, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        base = f"http://127.0.0.1:{port}"
        def request(path, method="GET", data=None, headers=None):
            payload = None if data is None else json.dumps(data).encode()
            req = urllib.request.Request(base + path, data=payload, method=method, headers=headers or {})
            try:
                with opener.open(req, timeout=10) as response:
                    body = response.read()
                    return response.status, response.headers, body
            except urllib.error.HTTPError as error:
                return error.code, error.headers, error.read()
        try:
            for _ in range(40):
                try:
                    request("/")
                    break
                except urllib.error.URLError:
                    time.sleep(.1)
            assert request("/backend/.env.example")[0] == 404
            assert request("/../spec.md")[0] == 404
            for asset in ("/structured-data.js", "/manifest.json", "/robots.txt", "/sitemap.xml"):
                assert request(asset)[0] == 200, asset
            assert request("/tools/fixtures/alt04-fixture.html")[0] == 404
            status, _, body = request("/api/territorio")
            territory = json.loads(body)
            assert status == 200 and territory["crs"] == "CRS:84" and len(territory["bairros"]) == 15
            boundary = "----vigismoke"
            fields = {"tipo":"avistamento","latitude":"-26.177","longitude":"-50.393","origem_localizacao":"manual","porte":"medio","agressivo":"0","saude":"saudavel","em_grupo":"0"}
            multipart = b"".join((f"--{boundary}\r\nContent-Disposition: form-data; name=\"{key}\"\r\n\r\n{value}\r\n").encode() for key,value in fields.items())
            multipart += f"--{boundary}--\r\n".encode()
            key = str(uuid.uuid4())
            req = urllib.request.Request(base + "/api/ocorrencias", data=multipart, method="POST", headers={"Content-Type":f"multipart/form-data; boundary={boundary}","Idempotency-Key":key})
            with opener.open(req) as response:
                assert response.status == 201
                created = json.loads(response.read())
            with opener.open(req) as response:
                assert response.status == 200 and json.loads(response.read()) == created
            with closing(sqlite3.connect(env["DB_PATH"])) as db:
                db.execute("UPDATE ocorrencias SET bairro_id=NULL WHERE id=?", (created["id"],))
                db.commit()
            subprocess.run([PHP, "backend/bin/backfill-bairros.php"], cwd=ROOT, env=env, check=True, capture_output=True)
            status, _, _ = request("/api/ocorrencias")
            assert status == 401
            assert request("/api/animais/1/fotos")[0] == 401
            status, _, body = request("/api/sessao", "POST", {"usuario":"synthetic-user","senha":"synthetic-password-123"}, {"Content-Type":"application/json"})
            assert status == 200, body
            csrf = json.loads(body)["csrf_token"]
            status, _, body = request("/api/ocorrencias")
            assert status == 200 and json.loads(body)["total"] == 1, body
            status, _, body = request("/api/animais/1/fotos?pagina=1&limite=20")
            assert status == 200 and json.loads(body)["total"] == 0, body
            status, _, body = request("/api/ocorrencias?bairro=bairro.1")
            assert status == 200 and json.loads(body)["total"] == 1 and json.loads(body)["items"][0]["bairro_id"] == "bairro.1" and json.loads(body)["items"][0]["bairro_estado"] == "determinado"
            status, _, body = request("/api/mapa-calor?bairro=bairro.2")
            assert status == 200 and json.loads(body)["total"] == 0
            identifier = created["id"]
            status, _, body = request(f"/api/ocorrencias/{identifier}/leitura", "POST", {}, {"Content-Type":"application/json"})
            assert status == 403 and json.loads(body)["error"]["code"] == "CSRF_INVALID"
            status, _, body = request(f"/api/ocorrencias/{identifier}/leitura", "POST", {}, {"Content-Type":"application/json", "X-CSRF-Token":csrf})
            assert status == 200 and json.loads(body)["lida"]
            status, _, body = request(f"/api/ocorrencias/{identifier}", "PATCH", {"versao":0,"categoria":"ataque","contato":"mordedura","lesoes":[]}, {"Content-Type":"application/json","X-CSRF-Token":csrf})
            assert status == 409 and json.loads(body)["error"]["code"] == "VERSION_CONFLICT"
            status, _, body = request("/api/indicadores")
            data = json.loads(body)
            assert status == 200 and "periodo" in data and "total" in data and "pendentes" in data and data["pendentes"] >= 0
            status, headers, pdf = request("/api/relatorios", "POST", {"selecao":["resumo","campos_basicos","fotos","mapa"],"filtros":{},"campos":["protocolo"]}, {"Content-Type":"application/json","X-CSRF-Token":csrf})
            assert status == 200 and headers.get_content_type() == "application/pdf" and pdf.startswith(b"%PDF-1.4"), (status, pdf[:200])
            status, headers, rural_pdf = request("/api/relatorios", "POST", {"selecao":["resumo","campos_basicos"],"filtros":{"bairro":"sem_bairro"},"campos":["protocolo"]}, {"Content-Type":"application/json","X-CSRF-Token":csrf})
            assert status == 200 and b"Total: 0" in rural_pdf
            try:
                from pypdf import PdfReader
            except ImportError:
                pass
            else:
                parsed = PdfReader(BytesIO(pdf))
                assert created["protocolo"] in "\n".join(page.extract_text() or "" for page in parsed.pages)
            bite_fields = dict(fields, tipo="mordedura", nome="Pessoa Sintética", telefone="11999999999", cpf="52998224725")
            bite_body = b"".join((f"--{boundary}\r\nContent-Disposition: form-data; name=\"{name}\"\r\n\r\n{value}\r\n").encode() for name, value in bite_fields.items()) + f"--{boundary}--\r\n".encode()
            bite_req = urllib.request.Request(base + "/api/ocorrencias", data=bite_body, method="POST", headers={"Content-Type":f"multipart/form-data; boundary={boundary}","Idempotency-Key":str(uuid.uuid4())})
            with opener.open(bite_req) as response:
                bite_id = json.loads(response.read())["id"]
            status, _, body = request("/api/relatorios", "POST", {"selecao":["resumo","campos_basicos"],"filtros":{},"campos":["protocolo"]}, {"Content-Type": "application/json", "X-CSRF-Token": csrf})
            assert status == 422 and json.loads(body)["error"]["code"] == "REPORT_TOO_LARGE"
            status, headers, filtered_pdf = request("/api/relatorios", "POST", {"selecao":["resumo","campos_basicos"],"filtros":{"protocolo": created["protocolo"]},"campos":["protocolo"]}, {"Content-Type": "application/json", "X-CSRF-Token": csrf})
            assert status == 200 and filtered_pdf.startswith(b"%PDF-1.4")
            status, _, body = request("/api/sessao", "POST", {"usuario":"restricted-user","senha":"synthetic-password-123"}, {"Content-Type":"application/json"})
            assert status == 200
            limited_csrf = json.loads(body)["csrf_token"]
            status, _, body = request(f"/api/ocorrencias/{bite_id}")
            assert status == 200 and "nome" not in json.loads(body)["ocorrencia"]
            status, _, body = request(f"/api/ocorrencias/{bite_id}", "PATCH", {"versao":1,"categoria":"ataque","contato":"mordedura","lesoes":[]}, {"Content-Type":"application/json","X-CSRF-Token":limited_csrf})
            assert status == 200 and "nome" not in json.loads(body)["ocorrencia"] and json.loads(body)["ocorrencia"]["protocolo"]
            status, _, body = request(f"/api/ocorrencias/{bite_id}/andamentos", "POST", {"versao":2,"andamento":"concluido","descricao":""}, {"Content-Type":"application/json","X-CSRF-Token":limited_csrf})
            assert status == 200 and "nome" not in json.loads(body)["ocorrencia"] and json.loads(body)["ocorrencia"]["andamento"] == "concluido"
            status, _, body = request("/api/sessao", "POST", {"usuario":"synthetic-user","senha":"synthetic-password-123"}, {"Content-Type":"application/json"})
            assert status == 200
            full_csrf = json.loads(body)["csrf_token"]
            status, _, body = request(f"/api/ocorrencias/{bite_id}", "PATCH", {"versao":3,"categoria":"ataque","contato":"mordedura","lesoes":[]}, {"Content-Type":"application/json","X-CSRF-Token":full_csrf})
            assert status == 200 and json.loads(body)["ocorrencia"]["nome"] == "Pessoa Sintética"
            status, _, body = request(f"/api/ocorrencias/{bite_id}/andamentos", "POST", {"versao":4,"andamento":"pendente","descricao":""}, {"Content-Type":"application/json","X-CSRF-Token":full_csrf})
            assert status == 200 and json.loads(body)["ocorrencia"]["cpf"] == "52998224725"
            gallery_image = ROOT / "backend/storage/uploads/ocorrencias" / f"{uuid.uuid4().int % 1000000000}-1.webp"
            gallery_image.parent.mkdir(parents=True, exist_ok=True)
            subprocess.run([PHP, "-r", "$im=imagecreatetruecolor(2,2); imagewebp($im,$argv[1]);", str(gallery_image)], check=True, capture_output=True)
            with closing(sqlite3.connect(env["DB_PATH"])) as db:
                db.execute("INSERT INTO fotos (ocorrencia_id,sequencia,caminho) VALUES (?,?,?)", (identifier, 1, str(gallery_image.relative_to(ROOT / "backend"))))
                db.commit()
            status, _, body = request("/api/animais/1/fotos?pagina=1&limite=20")
            gallery = json.loads(body)
            assert status == 200 and gallery["total"] == 1 and gallery["items"][0]["url"].startswith("/api/imagens/"), body
            status, headers, image = request(gallery["items"][0]["url"])
            assert status == 200 and headers.get_content_type() == "image/webp" and image.startswith(b"RIFF")
            print("OK HTTP: router, submission, retry, auth, gallery image, indicators, PDF, report cap, personal-field permissions")
        finally:
            process.terminate()
            process.wait(timeout=5)
            if gallery_image is not None:
                gallery_image.unlink(missing_ok=True)
            time.sleep(.2)


if __name__ == "__main__":
    main()
