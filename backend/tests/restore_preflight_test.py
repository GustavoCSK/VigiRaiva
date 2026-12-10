"""Regression test for restoring a backup with a missing photo."""

import hashlib
import pathlib
import sqlite3
import subprocess
import tempfile


SCRIPT = pathlib.Path(__file__).resolve().parents[1] / "tools/restore.sh"


def test_invalid_backup_preserves_destination():
    with tempfile.TemporaryDirectory(prefix="vigi-restore-test-") as tmp:
        root = pathlib.Path(tmp)
        backup = root / "backup"
        (backup / "ocorrencias").mkdir(parents=True)
        destination = root / "destination"
        (destination / "backend").mkdir(parents=True)
        db = backup / "vigiraiva.sqlite"
        with sqlite3.connect(db) as con:
            con.execute("CREATE TABLE fotos (caminho TEXT NOT NULL)")
            con.execute(
                "INSERT INTO fotos VALUES (?)",
                ("storage/uploads/ocorrencias/001-1.webp",),
            )

        def restore(*args):
            return subprocess.run(
                ["bash", str(SCRIPT), str(backup), str(destination), *args],
                capture_output=True,
                text=True,
                check=False,
            )

        restored_db = destination / "backend/storage/database/vigiraiva.sqlite"
        restored_photo = destination / "backend/storage/uploads/ocorrencias/001-1.webp"
        invalid = restore()
        assert invalid.returncode != 0
        assert "foto cadastrada ausente" in invalid.stderr
        assert not restored_db.exists()

        source_photo = backup / "ocorrencias/001-1.webp"
        source_photo.write_bytes(b"synthetic-photo")
        assert restore().returncode == 0
        db_hash = hashlib.sha256(restored_db.read_bytes()).digest()

        source_photo.unlink()
        invalid_force = restore("--force")
        assert invalid_force.returncode != 0
        assert hashlib.sha256(restored_db.read_bytes()).digest() == db_hash
        assert restored_photo.read_bytes() == b"synthetic-photo"

        source_photo.write_bytes(b"synthetic-photo-repaired")
        assert restore("--force").returncode == 0
        assert restored_photo.read_bytes() == b"synthetic-photo-repaired"


if __name__ == "__main__":
    test_invalid_backup_preserves_destination()
    print("restore preflight: PASS")
