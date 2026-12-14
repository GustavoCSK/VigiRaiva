import test from "node:test";
import assert from "node:assert/strict";
import { hasPermission, navigationItems, known } from "../assets/js/server-ui.mjs";

test("valores booleanos vindos como string mantêm Não=0", () => {
  assert.equal(known("0"), "Não");
  assert.equal(known("1"), "Sim");
});

test("capacidades exigem uma lista válida e o nome exato", () => {
  assert.equal(hasPermission({ permissoes: ["status_gerenciar"] }, "status_gerenciar"), true);
  assert.equal(hasPermission({ permissoes: ["dados_pessoais"] }, "dados_pessoais_exportar"), false);
  assert.equal(hasPermission({ permissoes: "status_gerenciar" }, "status_gerenciar"), false);
  assert.equal(hasPermission(null, "status_gerenciar"), false);
});

test("navegação mantém recursos comuns e limita catálogo a gestores", () => {
  const agent = navigationItems({ permissoes: ["atendimento"] });
  assert.deepEqual(agent.map(([key]) => key), [
    "painel",
    "ocorrencias",
    "alertas",
    "animais",
    "matilhas",
    "fotos",
    "novo-registro",
    "mapas",
    "relatorios",
    "conta",
  ]);
  assert.equal(agent.some(([key]) => key === "usuarios"), false);
  const manager = navigationItems({ permissoes: ["atendimento", "status_gerenciar"] });
  assert.equal(manager.some(([key]) => key === "status"), true);
  assert.equal(manager.at(-1)[0], "conta");
  const admin = navigationItems({ permissoes: ["atendimento", "usuarios_administrar"] });
  assert.equal(admin.some(([key]) => key === "usuarios"), true);
});

test("menu do painel alterna expansão sem remover a navegação", async () => {
  const { shell } = await import("../assets/js/server-ui.mjs");
  const app = { innerHTML: "" };
  const attributes = new Map([["aria-expanded", "false"]]);
  const classes = new Set();
  const button = {
    getAttribute: (name) => attributes.get(name),
    setAttribute: (name, value) => attributes.set(name, value),
  };
  const menu = { classList: { toggle: (name, on) => on ? classes.add(name) : classes.delete(name) }, addEventListener: () => {} };
  const panel = { classList: { toggle: () => {}, remove: () => {} } };
  const previousDocument = globalThis.document;
  globalThis.document = {
    querySelector: (selector) => ({ ".staff-menu-toggle": button, "#staff-nav": menu, "#logout": {}, ".server-layout": panel })[selector],
  };
  try {
    shell(app, () => "", "", "painel", "Conteúdo", { permissoes: [] });
    assert.match(app.innerHTML, /aria-controls="staff-nav" aria-expanded="false"/);
    assert.match(app.innerHTML, /<nav id="staff-nav" class="side-nav menu__nav"/);
    button.onclick();
    assert.equal(attributes.get("aria-expanded"), "true");
    assert.ok(classes.has("is-open"));
    button.onclick();
    assert.equal(attributes.get("aria-expanded"), "false");
    assert.ok(!classes.has("is-open"));
  } finally {
    globalThis.document = previousDocument;
  }
});

test("Escape fecha o menu móvel e devolve o foco ao botão", async () => {
  const { shell } = await import("../assets/js/server-ui.mjs");
  const app = { innerHTML: "" };
  const attributes = new Map([["aria-expanded", "false"]]);
  const classes = new Set();
  let focused = false;
  const button = {
    getAttribute: (name) => attributes.get(name),
    setAttribute: (name, value) => attributes.set(name, value),
    focus: () => { focused = true; },
  };
  const handlers = [];
  const menu = {
    classList: {
      toggle: (name, on) => on ? classes.add(name) : classes.delete(name),
      add: (name) => classes.add(name),
      remove: (name) => classes.delete(name),
      contains: (name) => classes.has(name),
    },
    addEventListener: (type, handler) => handlers.push([type, handler]),
  };
  const panel = { classList: { toggle: () => {}, remove: () => {} } };
  const previousDocument = globalThis.document;
  globalThis.document = {
    querySelector: (selector) => ({ ".staff-menu-toggle": button, "#staff-nav": menu, "#logout": {}, ".server-layout": panel })[selector],
  };
  try {
    shell(app, () => "", "", "painel", "Conteúdo", { permissoes: [] });
    button.onclick();
    assert.equal(attributes.get("aria-expanded"), "true");
    assert.ok(classes.has("is-open"));
    const [, escape] = handlers.find(([type]) => type === "keydown");
    escape({ key: "Escape" });
    assert.equal(attributes.get("aria-expanded"), "false");
    assert.ok(!classes.has("is-open"));
    assert.ok(focused);
  } finally {
    globalThis.document = previousDocument;
  }
});
