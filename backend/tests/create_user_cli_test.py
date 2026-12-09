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
    for username, password in (
        ('short-pass', 'x' * 11),
        ('long-pass', 'x' * 73),
        ('multibyte-pass', 'é' * 37),
    ):
        result = subprocess.run(command + ['--perfil=agente'], input=f'{username}\n{password}\n', text=True, cwd=ROOT, env=env, capture_output=True)
        assert result.returncode != 0, (username, result.stdout, result.stderr)
        assert not pathlib.Path(env['DB_PATH']).exists(), username
    for username, password in (
        (b'nul-pass', b'x' * 11 + b'\0'),
        (b'malformed-pass', b'x' * 11 + b'\xff'),
    ):
        result = subprocess.run(command + ['--perfil=agente'], input=username + b'\n' + password + b'\n', cwd=ROOT, env=env, capture_output=True)
        assert result.returncode != 0, (username, result.stdout, result.stderr)
        assert not pathlib.Path(env['DB_PATH']).exists(), username
    result = subprocess.run(command + ['--perfil=agente'], input='synthetic\nsynthetic-password-123\n', text=True, cwd=ROOT, env=env, capture_output=True)
    assert result.returncode == 0, result.stderr
    with sqlite3.connect(env['DB_PATH']) as db:
        assert db.execute('SELECT perfil FROM usuarios WHERE usuario=?', ('synthetic',)).fetchone() == ('agente',)
    result = subprocess.run(command + ['--perfil=agente'], input=f'synthetic-boundary\n{"x" * 72}\n', text=True, cwd=ROOT, env=env, capture_output=True)
    assert result.returncode == 0, result.stderr
    with sqlite3.connect(env['DB_PATH']) as db:
        assert db.execute('SELECT perfil FROM usuarios WHERE usuario=?', ('synthetic-boundary',)).fetchone() == ('agente',)
print('OK explicit role and 12–72 byte password required for new users')
