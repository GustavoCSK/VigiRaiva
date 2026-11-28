"""Synthetic end-to-end checks against the development router and a temporary SQLite DB."""
import json
import os
import pathlib
import socket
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

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("PHP_BIN", "php")


def png():
    def chunk(tag, data):
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data))
    raw = b"\x00\xff\x00\x00\xff" * 2
    return b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", 1, 2, 8, 6, 0, 0, 0)) + chunk(b"IDAT", zlib.compress(raw)) + chunk(b"IEND", b"")


def main():
    with tempfile.TemporaryDirectory(prefix="vigi-http-") as tmp:
        env = os.environ.copy()
        env["DB_PATH"] = str(pathlib.Path(tmp) / "test.sqlite")
        subprocess.run([PHP, "backend/bin/migrate.php"], cwd=ROOT, env=env, check=True, capture_output=True)
        subprocess.run([PHP, "backend/bin/create-user.php", "--password-stdin"], input="synthetic-user\nsynthetic-password-123\n", cwd=ROOT, env=env, check=True, capture_output=True, text=True)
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
            status, _, _ = request("/api/ocorrencias")
            assert status == 401
            status, _, body = request("/api/sessao", "POST", {"usuario":"synthetic-user","senha":"synthetic-password-123"}, {"Content-Type":"application/json"})
            assert status == 200, body
            csrf = json.loads(body)["csrf_token"]
            status, _, body = request("/api/ocorrencias")
            assert status == 200 and json.loads(body)["total"] == 1, body
            identifier = created["id"]
            status, _, body = request(f"/api/ocorrencias/{identifier}/leitura", "POST", {}, {"Content-Type":"application/json"})
            assert status == 403 and json.loads(body)["error"]["code"] == "CSRF_INVALID"
            status, _, body = request(f"/api/ocorrencias/{identifier}/leitura", "POST", {}, {"Content-Type":"application/json", "X-CSRF-Token":csrf})
            assert status == 200 and json.loads(body)["lida"]
            status, _, body = request(f"/api/ocorrencias/{identifier}", "PATCH", {"versao":0,"categoria":"ataque","contato":"mordedura","lesoes":[]}, {"Content-Type":"application/json","X-CSRF-Token":csrf})
            assert status == 409 and json.loads(body)["error"]["code"] == "VERSION_CONFLICT"
            status, _, body = request("/api/indicadores")
            assert status == 200 and json.loads(body)["nao_lidas"] == 0
            status, headers, pdf = request("/api/relatorios", "POST", {"campos":["protocolo"],"incluir_fotos":True,"incluir_mapa":True}, {"Content-Type":"application/json","X-CSRF-Token":csrf})
            assert status == 200 and headers.get_content_type() == "application/pdf" and pdf.startswith(b"%PDF-1.4"), (status, pdf[:200])
            try:
                from pypdf import PdfReader
            except ImportError:
                pass
            else:
                parsed = PdfReader(BytesIO(pdf))
                assert created["protocolo"] in "\n".join(page.extract_text() or "" for page in parsed.pages)
            print("OK HTTP: router, submission, retry, auth, read, indicators, PDF")
        finally:
            process.terminate()
            process.wait(timeout=5)
            time.sleep(.2)


if __name__ == "__main__":
    main()
