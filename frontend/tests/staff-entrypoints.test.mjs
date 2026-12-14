import test from "node:test";
import assert from "node:assert/strict";
import { readFileSync } from "node:fs";
import { navigationItems } from "../assets/js/server-ui.mjs";

const root = new URL("../pages/servidor/", import.meta.url);
const roles = [
  { permissoes: ["atendimento"] },
  { permissoes: ["atendimento", "status_gerenciar"] },
  { permissoes: ["atendimento", "status_gerenciar", "usuarios_administrar"] },
];

test("every staff navigation target is a served HTML entry with the matching view", () => {
  const server = readFileSync(new URL("../assets/js/server.mjs", import.meta.url), "utf8");
  for (const user of roles) {
    for (const [page] of navigationItems(user)) {
      const html = readFileSync(new URL(`${page}.html`, root), "utf8");
      assert.match(html, new RegExp(`data-page="${page}"`));
      assert.match(html, /src="\/assets\/js\/app\.mjs"/);
      assert.match(server, new RegExp(page.includes("-") ? `"${page}":` : `\\b${page}:`));
    }
  }
});

test("dynamic pages leave their landmarks to the rendered app", () => {
  const pages = [
    new URL("../pages/ocorrencia.html", import.meta.url),
    ...["login", ...new Set(roles.flatMap(navigationItemsForTest))].map(
      (page) => new URL(`${page}.html`, root),
    ),
  ];
  for (const page of pages) {
    const html = readFileSync(page, "utf8");
    assert.match(html, /<body[^>]*>\s*<div id="app"><\/div>/);
    assert.doesNotMatch(html, /<main\b|<header\b|<footer\b/);
  }
});

function navigationItemsForTest(user) {
  return navigationItems(user).map(([page]) => page);
}
