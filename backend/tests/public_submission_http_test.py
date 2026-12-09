"""M2 public submissions in a disposable backend copy and SQLite database."""
import concurrent.futures
import http.cookiejar
import json
import os
import pathlib
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.request
import uuid

ROOT = pathlib.Path(__file__).resolve().parents[2]
PHP = os.environ.get('PHP_BIN', 'php')


def main():
    with tempfile.TemporaryDirectory(prefix='vigi-public-') as tmp:
        root = pathlib.Path(tmp)
        shutil.copytree(ROOT / 'backend', root / 'backend', ignore=shutil.ignore_patterns('storage', '.env', 'vendor', '__pycache__'))
        shutil.copytree(ROOT / 'tools', root / 'tools')
        (root / 'frontend').mkdir()
        env = dict(os.environ, DB_PATH=str(root / 'test.sqlite'))
        subprocess.run([PHP, 'backend/bin/migrate.php'], cwd=root, env=env, check=True, capture_output=True)
        subprocess.run([PHP, 'backend/bin/create-user.php', '--password-stdin', '--perfil=agente'], input='synthetic-agent\nsynthetic-password-123\n', text=True, cwd=root, env=env, check=True, capture_output=True)
        servers = []
        try:
            urls = []
            for _ in range(2):
                with socket.socket() as sock:
                    sock.bind(('127.0.0.1', 0))
                    port = sock.getsockname()[1]
                servers.append(subprocess.Popen([PHP, '-S', f'127.0.0.1:{port}', '-t', 'frontend', 'tools/dev-router.php'], cwd=root, env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL))
                urls.append(f'http://127.0.0.1:{port}')
            def request(url, path, body=None, key=None):
                headers = {}
                if body is not None:
                    headers = {'Content-Type': 'application/x-www-form-urlencoded', 'Idempotency-Key': key}
                req = urllib.request.Request(url + path, data=body, headers=headers)
                try:
                    with urllib.request.urlopen(req, timeout=10) as res:
                        return res.status, res.headers, res.read()
                except urllib.error.HTTPError as e:
                    return e.code, e.headers, e.read()
            for url in urls:
                for attempt in range(50):
                    try:
                        status, headers, _ = request(url, '/api/territorio')
                        break
                    except urllib.error.URLError:
                        time.sleep(.1)
                assert status == 200 and not headers.get('Set-Cookie')
            from urllib.parse import urlencode
            fields = {'tipo':'mordedura','latitude':'-26.177','longitude':'-50.393','origem_localizacao':'manual','porte':'medio','agressivo':'0','saude':'saudavel','em_grupo':'0','nome':'','telefone':'','cpf':''}
            payload = urlencode(fields).encode()
            key = str(uuid.uuid4())
            status, headers, raw = request(urls[0], '/api/ocorrencias', payload, key)
            assert status == 201 and not headers.get('Set-Cookie'), (status, raw)
            created = json.loads(raw)
            status, _, raw = request(urls[1], '/api/ocorrencias', payload, key)
            assert status == 200 and json.loads(raw) == created
            changed = dict(fields, telefone='47999999999')
            assert request(urls[0], '/api/ocorrencias', urlencode(changed).encode(), key)[0] == 409
            changed['origem_localizacao'] = 'gps'
            key2 = str(uuid.uuid4())
            with concurrent.futures.ThreadPoolExecutor(max_workers=2) as pool:
                futures = [pool.submit(request, url, '/api/ocorrencias', urlencode(changed).encode(), key2) for url in urls]
                results = [future.result() for future in futures]
            assert sorted(r[0] for r in results) == [200, 201], results
            assert json.loads(results[0][2]) == json.loads(results[1][2])
            outside = dict(fields, latitude='0', longitude='0')
            assert request(urls[0], '/api/ocorrencias', urlencode(outside).encode(), str(uuid.uuid4()))[0] == 422
            with sqlite3.connect(env['DB_PATH']) as db:
                rows = db.execute('SELECT protocolo,nome,telefone,cpf,origem_localizacao FROM ocorrencias ORDER BY id').fetchall()
                assert len(rows) == 2 and rows[0][1:] == (None, None, None, 'manual') and rows[1][1:] == (None, '47999999999', None, 'gps'), rows
                assert db.execute('SELECT COUNT(*) FROM idempotencia').fetchone()[0] == 2
            status, headers, _ = request(urls[0], '/api/sessao')
            assert headers.get('Set-Cookie') and status == 401

            jar = http.cookiejar.CookieJar()
            client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))
            def staff_request(path, data=None, headers=None, method=None):
                req = urllib.request.Request(urls[0] + path, data=data, headers=headers or {}, method=method)
                try:
                    with client.open(req, timeout=10) as response:
                        return response.status, response.headers, response.read()
                except urllib.error.HTTPError as error:
                    return error.code, error.headers, error.read()
            login = json.dumps({'usuario': 'synthetic-agent', 'senha': 'synthetic-password-123'}).encode()
            status, _, raw = staff_request('/api/sessao', login, {'Content-Type': 'application/json'})
            assert status == 200
            session = json.loads(raw)
            cookie = [(c.name, c.value) for c in jar]
            assert cookie
            status, headers, _ = staff_request('/api/territorio')
            assert status == 200 and not headers.get('Set-Cookie')
            public_headers = {'Content-Type': 'application/x-www-form-urlencoded', 'Idempotency-Key': key}
            status, headers, raw = staff_request('/api/ocorrencias', payload, public_headers)
            assert status == 200 and json.loads(raw) == created and not headers.get('Set-Cookie')
            status, headers, _ = staff_request('/api/ocorrencias', urlencode(outside).encode(), dict(public_headers, **{'Idempotency-Key': str(uuid.uuid4())}))
            assert status == 422 and not headers.get('Set-Cookie')
            assert [(c.name, c.value) for c in jar] == cookie
            status, _, raw = staff_request('/api/sessao')
            assert status == 200 and json.loads(raw) == session
            status, _, _ = staff_request('/api/ocorrencias/%s/leitura' % created['id'], b'{}', {'Content-Type':'application/json', 'X-CSRF-Token':session['csrf_token']})
            assert status == 200
            print('OK public session, optional contact, territory, replay and simultaneous duplicate')
        finally:
            for server in servers:
                server.terminate()
                server.wait(timeout=10)


if __name__ == '__main__':
    main()
