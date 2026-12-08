"""New accounts require an explicit valid role and never become legacy users."""
import os
import pathlib
import sqlite3
import subprocess
import tempfile

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get('PHP_BIN', 'php')
with tempfile.TemporaryDirectory(prefix='vigi-user-') as tmp:
    env = {**os.environ, 'DB_PATH': str(pathlib.Path(tmp) / 'test.sqlite')}
    command = [PHP, 'backend/bin/create-user.php', '--password-stdin']
    for args in ([], ['--perfll=administrador'], ['--perfil='], ['--perfil=root'], ['--perfil=agente', '--perfil=administrador']):
        result = subprocess.run(command + args, input='synthetic\nsynthetic-password-123\n', text=True, cwd=ROOT, env=env, capture_output=True)
        assert result.returncode != 0, (args, result.stdout, result.stderr)
        assert not pathlib.Path(env['DB_PATH']).exists(), args
    result = subprocess.run(command + ['--perfil=agente'], input='synthetic\nsynthetic-password-123\n', text=True, cwd=ROOT, env=env, capture_output=True)
    assert result.returncode == 0, result.stderr
    with sqlite3.connect(env['DB_PATH']) as db:
        assert db.execute('SELECT perfil FROM usuarios WHERE usuario=?', ('synthetic',)).fetchone() == ('agente',)
print('OK explicit role required for new users')
