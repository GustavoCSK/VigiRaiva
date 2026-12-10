import test from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";

const pages = ["acessibilidade", "privacidade", "termos"];

test("public information pages keep static landmarks and do not enter staff init", () => {
  for (const page of pages) {
    const html = readFileSync(new URL(`../pages/${page}.html`, import.meta.url), "utf8");
    // One global header, one main, one global footer — no duplicate chrome.
    assert.match(html, /<header\b[^>]*>/);
    assert.match(html, /<main\b[^>]*>/);
    assert.match(html, /<footer\b[^>]*>/);
    assert.strictEqual((html.match(/<header\b/g) || []).length, 1);
    assert.strictEqual((html.match(/<main\b/g) || []).length, 1);
    assert.strictEqual((html.match(/<footer\b/g) || []).length, 1);
    // app.mjs is loaded but must not re-render staff chrome on static public pages.
    assert.match(html, /src="\/assets\/js\/app\.mjs"/);
    assert.doesNotMatch(html, /<nav class="side-nav"/);
    // Shared public footer links to the three information documents.
    for (const target of pages) {
      assert.match(html, new RegExp(`href="/pages/${target}\\.html"`));
    }
  }
});

test("app.mjs restricts staff initialization to staff entry points", () => {
  const app = readFileSync(new URL("../assets/js/app.mjs", import.meta.url), "utf8");
  // Public pages are not routed into initServer.
  for (const page of pages) {
    assert.doesNotMatch(app, new RegExp(`"${page}"`));
  }
  // Staff entry points remain covered.
  for (const page of ["login", "painel", "ocorrencias", "detalhe", "animais", "mapas", "relatorios", "alertas", "status", "conta", "usuarios"]) {
    assert.match(app, new RegExp(`"${page}"`));
  }
});
