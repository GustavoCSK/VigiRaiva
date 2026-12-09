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
      assert.match(server, new RegExp(`\\b${page}:`));
    }
  }
});
