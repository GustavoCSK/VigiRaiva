"""Two PHP processes must share one persistent quota atomically."""
import os
import pathlib
import subprocess
import tempfile

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get("PHP_BIN", "php")


def main():
    with tempfile.TemporaryDirectory(prefix="vigi-rate-process-") as directory:
        env = os.environ.copy()
        env["DB_PATH"] = str(pathlib.Path(directory) / "test.sqlite")
        subprocess.run([PHP, "backend/bin/migrate.php"], cwd=ROOT, env=env, check=True, capture_output=True)
        workers = [subprocess.Popen([PHP, "backend/tests/rate_limit_worker.php"], cwd=ROOT, env=env, stdout=subprocess.PIPE, stderr=subprocess.PIPE) for _ in range(2)]
        results = []
        for worker in workers:
            output, error = worker.communicate(timeout=20)
            assert worker.returncode == 0, error.decode(errors="replace")
            results.append(output.decode().strip())
        assert sorted(results) == ["allowed", "blocked"], results
        print("OK concurrent persistent rate limit")


if __name__ == "__main__":
    main()
