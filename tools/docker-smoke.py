#!/usr/bin/env python3
"""Read-only checks against the running Compose stack (default localhost:8080)."""
import json
import sys
from urllib.error import HTTPError
from urllib.request import Request, urlopen

base = (sys.argv[1] if len(sys.argv) > 1 else "http://localhost:8080").rstrip("/")


def get(path, expected=200, headers=None):
    try:
        response = urlopen(Request(base + path, headers=headers or {}), timeout=15)
    except HTTPError as error:
        response = error
    with response:
        body = response.read()
        if response.status != expected:
            raise AssertionError(f"{path}: expected {expected}, got {response.status}")
        return response.headers, body


for path in ("/", "/pages/servidor/login.html"):
    headers, body = get(path)
    assert "text/html" in headers.get("Content-Type", ""), path
    assert b"<html" in body.lower(), path
for path in ("/pages/ocorrencia.html?tipo=mordedura", "/pages/ocorrencia.html?tipo=avistamento"):
    headers, body = get(path)
    assert "text/html" in headers.get("Content-Type", ""), path
    assert b'/assets/js/app.mjs' in body, path
for path in ("/assets/js/app.mjs", "/assets/js/api.mjs", "/assets/js/map.mjs", "/assets/js/server.mjs"):
    headers, _ = get(path)
    assert headers.get_content_type() in ("text/javascript", "application/javascript"), f"{path}: browser cannot execute {headers.get_content_type()}"
_, body = get("/health")
assert body.strip() == b"healthy"
headers, body = get("/api/health")
assert "application/json" in headers.get("Content-Type", "")
health = json.loads(body)
assert health["status"] == "ok", health
assert health["webp"] is True, health
assert health["migrations"] == "ok", health
assert all(health["extensions"][name] for name in ("pdo_sqlite", "gd", "fileinfo", "exif", "iconv")), health
_, body = get("/api/ready")
assert json.loads(body)["ready"] is True
_, body = get("/api/territorio")
assert isinstance(json.loads(body), dict)
for path in ("/api/ocorrencias", "/api/imagens/1", "/api/imagens/1.webp"):
    headers, body = get(path, 401)
    assert "application/json" in headers.get("Content-Type", ""), path
    assert "error" in json.loads(body), path
headers, _ = get("/api/sessao", 401)
assert "secure" not in headers.get("Set-Cookie", "").lower()
headers, _ = get("/api/sessao", 401, {"X-Forwarded-Proto": "https"})
assert "; secure" in headers.get("Set-Cookie", "").lower()
for path in ("/.env", "/backend/bootstrap.php", "/tests/private.html"):
    get(path, 404)
print("Docker smoke passed: pages, JavaScript modules, FastCGI API, WebP, SQLite, readiness and access controls")
