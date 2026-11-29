"""Crash/retry and concurrent-process upload checks with a synthetic PNG and SQLite."""
import json
import os
import pathlib
import sqlite3
import subprocess
import tempfile
from contextlib import closing

from http_smoke import png

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("PHP_BIN", "php")


def worker(env, root, photo, key, mode="normal"):
    return subprocess.Popen([PHP, "backend/tests/upload_worker.php", str(root), str(photo), key, mode], cwd=ROOT, env=env, stdout=subprocess.PIPE, stderr=subprocess.PIPE)


def result(process, expected=0):
    output, error = process.communicate(timeout=20)
    assert process.returncode == expected, (process.returncode, error.decode(errors="replace"))
    return json.loads(output) if output else None


def main():
    with tempfile.TemporaryDirectory(prefix="vigi-crash-") as directory:
        root = pathlib.Path(directory)
        photo = root / "photo.png"
        photo.write_bytes(png())
        env = os.environ.copy()
        env["DB_PATH"] = str(root / "test.sqlite")
        subprocess.run([PHP, "backend/bin/migrate.php"], cwd=ROOT, env=env, check=True, capture_output=True)
        result(worker(env, root, photo, "crash-retry-test-1", "crash"), 70)
        orphan = root / "storage/uploads/ocorrencias/001-1.webp"
        assert orphan.is_file()
        with closing(sqlite3.connect(env["DB_PATH"])) as db:
            assert db.execute("SELECT COUNT(*) FROM fotos").fetchone()[0] == 0
        saved = result(worker(env, root, photo, "crash-retry-test-1"))
        assert saved["id"] == 1 and saved["status"] == 201
        assert result(worker(env, root, photo, "crash-retry-test-1"))["status"] == 200
        assert orphan.read_bytes()[:4] == b"RIFF"
        assert len(list((root / "storage/tmp/quarantine").glob("*-001-1.webp"))) == 1
        left = worker(env, root, photo, "concurrent-test-001")
        right = worker(env, root, photo, "concurrent-test-002")
        assert {result(left)["id"], result(right)["id"]} == {2, 3}
        submit = worker(env, root, photo, "concurrent-reconcile-test")
        reconcile = worker(env, root, photo, "unused-reconcile-key", "reconcile")
        assert result(submit)["id"] == 4
        result(reconcile)
        with closing(sqlite3.connect(env["DB_PATH"])) as db:
            paths = [root / path for (path,) in db.execute("SELECT caminho FROM fotos ORDER BY id")]
            assert len(paths) == 4 and all(path.is_file() and path.read_bytes()[:4] == b"RIFF" for path in paths)
        print("OK upload crash, retry, concurrent processes")


if __name__ == "__main__":
    main()
