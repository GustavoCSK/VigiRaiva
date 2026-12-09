"""M3 route authorization and CSRF checks against isolated PHP and SQLite."""
import os
import pathlib
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error

from account_management_http_test import Client, assert_error, body_json, login


ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("PHP_BIN", "php")


def main():
    with tempfile.TemporaryDirectory(prefix="vigi-m3-routes-") as tmp:
        env = {**os.environ, "DB_PATH": str(pathlib.Path(tmp) / "test.sqlite")}
        subprocess.run([PHP, "backend/bin/migrate.php"], cwd=ROOT, env=env, check=True, capture_output=True)
        subprocess.run(
            [PHP, "backend/bin/create-user.php", "--password-stdin", "--perfil=agente"],
            input="synthetic-agent\nsynthetic-password-123\n",
            text=True, cwd=ROOT, env=env, check=True, capture_output=True,
        )
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        process = subprocess.Popen(
            [PHP, "-S", f"127.0.0.1:{port}", "-t", "frontend", "tools/dev-router.php"],
            cwd=ROOT, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL,
        )
        try:
            visitor = Client(f"http://127.0.0.1:{port}")
            for _ in range(40):
                try:
                    visitor.request("/api/territorio")
                    break
                except urllib.error.URLError:
                    time.sleep(0.1)
            else:
                raise AssertionError("Isolated PHP server did not start")
            assert_error(visitor.request("/api/status"), 401, "UNAUTHENTICATED")
            agent = Client(f"http://127.0.0.1:{port}")
            csrf = login(agent, "synthetic-agent")
            catalog = agent.request("/api/status")
            assert catalog[0] == 200 and len(body_json(catalog)["items"]) >= 2
            routes = (
                ("/api/ocorrencias/1/status", "POST", {"status_id": 2, "versao": 1}),
                ("/api/alertas/1", "PATCH", {"lido": True}),
                ("/api/alertas/leitura-lote", "POST", {"ids": [1], "lido": True}),
                ("/api/ocorrencias/1/repasses", "POST", {"instituicao": "Synthetic", "finalidade": "Test", "versao": 1}),
            )
            for path, method, payload in routes:
                assert_error(visitor.request(path, method, payload), 401, "UNAUTHENTICATED")
                assert_error(agent.request(path, method, payload), 403, "CSRF_INVALID")
                assert_error(agent.request(path, method, payload, {"X-CSRF-Token": "foreign"}), 403, "CSRF_INVALID")
            assert agent.request("/api/sessao")[0] == 200
            with sqlite3.connect(env["DB_PATH"]) as db:
                assert db.execute("SELECT count(*) FROM status_eventos").fetchone()[0] == 0
                assert db.execute("SELECT count(*) FROM repasses_contato").fetchone()[0] == 0
            print("OK M3 HTTP: visitor catalog denial, staff catalog, CSRF on all M3 writes")
        finally:
            process.terminate()
            process.wait(timeout=5)


if __name__ == "__main__":
    main()
