import test from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";

const pages = ["acessibilidade", "privacidade", "termos"];

test("public information pages use shared composer for header/footer chrome", () => {
  const app = readFileSync(new URL("../assets/js/app.mjs", import.meta.url), "utf8");
  // The shared footer composer links to the three information documents.
  for (const target of pages) {
    assert.match(app, new RegExp(`href="/pages/${target}\\.html"`));
  }
  for (const page of pages) {
    const html = readFileSync(new URL(`../pages/${page}.html`, import.meta.url), "utf8");
    // app.mjs is loaded and provides the shared header/footer composer.
    assert.match(html, /src="\/assets\/js\/app\.mjs"/);
    // No duplicate static chrome: header and footer are injected by app.mjs.
    assert.strictEqual((html.match(/<header\b/g) || []).length, 0);
    assert.strictEqual((html.match(/<footer\b/g) || []).length, 0);
    // The shared composer supplies the only skip link after rendering.
    assert.strictEqual((html.match(/href="#main"/g) || []).length, 0);
    // Exactly one main content element carries the page body.
    assert.strictEqual((html.match(/<main\b/g) || []).length, 1);
    // No staff side-nav chrome on public pages.
    assert.doesNotMatch(html, /<nav class="side-nav"/);
  }
});

test("app.mjs routes public info pages through the shared composer", () => {
  const app = readFileSync(new URL("../assets/js/app.mjs", import.meta.url), "utf8");
  // Public pages are routed into the shared composer (not initServer).
  for (const page of pages) {
    assert.match(app, new RegExp(`"${page}"`));
  }
  assert.strictEqual((app.match(/href="#main"/g) || []).length, 1);
  // Staff entry points remain covered by initServer.
  for (const page of ["login", "painel", "ocorrencias", "detalhe", "animais", "mapas", "relatorios", "alertas", "status", "conta", "usuarios"]) {
    assert.match(app, new RegExp(`"${page}"`));
  }
});
