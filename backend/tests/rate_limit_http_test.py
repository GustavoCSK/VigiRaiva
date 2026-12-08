"""HTTP 429, Retry-After and untrusted forwarding-header regression checks."""
import json
import os
import pathlib
import socket
import subprocess
import tempfile
import time
import urllib.error
import urllib.request
import uuid
from contextlib import closing

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("PHP_BIN", "php")


def main():
    with tempfile.TemporaryDirectory(prefix="vigi-limit-http-") as directory:
        env = os.environ.copy()
        env.update({"DB_PATH": str(pathlib.Path(directory) / "test.sqlite"), "LOGIN_IP_LIMIT": "2", "LOGIN_USER_LIMIT": "2", "LOGIN_WINDOW_SECONDS": "60", "PUBLIC_SUBMIT_IP_LIMIT": "1", "PUBLIC_ATTEMPT_IP_LIMIT": "3", "PUBLIC_SUBMIT_WINDOW_SECONDS": "60"})
        subprocess.run([PHP, "backend/bin/migrate.php"], cwd=ROOT, env=env, check=True, capture_output=True)
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        server = subprocess.Popen([PHP, "-S", f"127.0.0.1:{port}", "-t", "frontend", "tools/dev-router.php"], cwd=ROOT, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        def request(path, data=None, headers=None):
            req = urllib.request.Request(f"http://127.0.0.1:{port}{path}", data=data, headers=headers or {})
            try:
                with urllib.request.urlopen(req, timeout=10) as response:
                    return response.status, response.headers, response.read()
            except urllib.error.HTTPError as error:
                return error.code, error.headers, error.read()
        try:
            for _ in range(40):
                try:
                    request("/")
                    break
                except urllib.error.URLError:
                    time.sleep(.1)
            login = json.dumps({"usuario": "synthetic", "senha": "invalid"}).encode()
            assert request("/api/sessao", login, {"Content-Type": "application/json", "X-Forwarded-For": "10.0.0.1"})[0] == 401
            assert request("/api/sessao", login, {"Content-Type": "application/json", "X-Forwarded-For": "10.0.0.2"})[0] == 401
            status, headers, body = request("/api/sessao", login, {"Content-Type": "application/json", "X-Forwarded-For": "10.0.0.3"})
            assert status == 429 and int(headers["Retry-After"]) > 0 and json.loads(body)["error"]["code"] == "RATE_LIMITED"
            boundary = "----vigirate"
            fields = {"tipo":"avistamento","latitude":"-26.177","longitude":"-50.393","origem_localizacao":"manual","porte":"medio","agressivo":"0","saude":"saudavel","em_grupo":"0"}
            multipart = b"".join((f"--{boundary}\r\nContent-Disposition: form-data; name=\"{name}\"\r\n\r\n{value}\r\n").encode() for name, value in fields.items()) + f"--{boundary}--\r\n".encode()
            key = str(uuid.uuid4())
            headers = {"Content-Type": f"multipart/form-data; boundary={boundary}", "Idempotency-Key": key}
            assert request("/api/ocorrencias", multipart, headers)[0] == 201
            assert request("/api/ocorrencias", multipart, headers)[0] == 200
            headers["Idempotency-Key"] = str(uuid.uuid4())
            status, response_headers, body = request("/api/ocorrencias", multipart, headers)
            assert status == 429 and int(response_headers["Retry-After"]) > 0 and json.loads(body)["error"]["code"] == "RATE_LIMITED"
            headers["Idempotency-Key"] = key
            assert request("/api/ocorrencias", multipart, headers)[0] == 200
            assert request("/api/ocorrencias", multipart, headers)[0] == 429
            print("OK HTTP rate limits and Retry-After")
        finally:
            server.terminate()
            server.wait(timeout=5)


if __name__ == "__main__":
    main()
