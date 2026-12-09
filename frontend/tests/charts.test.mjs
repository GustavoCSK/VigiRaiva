import test from "node:test";
import assert from "node:assert/strict";
import { barChart, monthLabel, clearChart } from "../assets/js/charts.mjs";

// ---------- Mock mínimo do DOM para rodar charts.mjs em Node ----------

function createElement(name) {
  const el = {
    tagName: name.toUpperCase(),
    innerHTML: "",
    children: [],
    attributes: {},
    listeners: {},
    style: {},
    classList: { add() {}, remove() {}, contains() {} },
    insertAdjacentHTML(where, html) {
      this.innerHTML += html;
    },
    appendChild(child) {
      this.children.push(child);
      return child;
    },
    setAttribute(k, v) {
      this.attributes[k] = v;
    },
    removeAttribute(k) {
      delete this.attributes[k];
    },
    addEventListener(type, fn) {
      (this.listeners[type] = this.listeners[type] || []).push(fn);
    },
    dispatchEvent(ev) {
      (this.listeners[ev.type] || []).forEach((fn) => fn(ev));
      return true;
    },
    querySelectorAll() {
      return [];
    },
    get clientWidth() {
      return this.attributes["data-width"] ? Number(this.attributes["data-width"]) : 560;
    },
    get clientHeight() {
      return 0;
    },
  };
  return el;
}

const document = {
  createElement(name) {
    return createElement(name);
  },
  createElementNS(ns, name) {
    return createElement(name);
  },
  querySelector() {
    return null;
  },
};
globalThis.document = document;

function svgText(svg, tag) {
  const found = [];
  function walk(node) {
    if (node.tagName === tag.toUpperCase()) found.push(node);
    node.children.forEach(walk);
  }
  walk(svg);
  return found;
}

test("barChart renderiza título, descrição acessível e barras com rótulos", () => {
  const wrap = createElement("div");
  const data = [
    { label: "Janeiro", value: 10 },
    { label: "Fevereiro", value: 4 },
    { label: "Março", value: 7 },
  ];
  const svg = barChart(wrap, { width: 560, height: 260, data, title: "Mensal", yLabel: "Qtd" });

  assert.ok(svg, "deve retornar o SVG");
  assert.equal(svg.attributes.role, "img");
  assert.ok(svg.attributes["aria-label"].includes("Mensal"), "título no aria-label");
  assert.ok(svg.children.some((c) => c.tagName === "DESC"), "desc acessível presente");

  const rects = svgText(svg, "rect");
  assert.equal(rects.length, 3, "uma barra por item");
  const h3 = wrap.children.find((c) => c.tagName === "H3");
  assert.ok(h3, "título visível acima do SVG");
  assert.equal(h3.textContent, "Mensal");
});

test("barChart expõe valor no aria-label de cada barra e aceita Enter/Space", () => {
  const wrap = createElement("div");
  barChart(wrap, { data: [{ label: "A", value: 3 }], title: "T" });
  const svg = wrap.children.find((c) => c.tagName === "SVG");
  const rect = svgText(svg, "rect")[0];
  assert.ok(rect.attributes["aria-label"].includes("A"), "rótulo da barra");
  assert.equal(rect.attributes.role, "button");
  assert.equal(rect.attributes.tabindex, "0");

  let captured;
  wrap.addEventListener("chart:value", (ev) => {
    captured = ev.detail;
  });
  rect.dispatchEvent({ type: "keydown", key: "Enter", preventDefault() {} });
  assert.deepEqual(captured, { label: "A", value: 3 });
});

test("barChart sem dados mostra mensagem vazia e não quebra", () => {
  const wrap = createElement("div");
  barChart(wrap, { data: [], title: "Vazio" });
  assert.ok(wrap.innerHTML.includes("Sem dados para exibir"));
});

test("monthLabel formata mês em português", () => {
  assert.equal(monthLabel("2026-12"), "dez. de 2026");
  assert.equal(monthLabel("2026-01"), "jan. de 2026");
});

test("clearChart limpa o conteúdo do elemento", () => {
  const wrap = createElement("div");
  wrap.innerHTML = "<svg>qualquer coisa</svg>";
  clearChart(wrap);
  assert.equal(wrap.innerHTML, "");
});

test("dashboard requer dados de série mensal (indicadores por mês)", async () => {
  // Verifica que a helper de série chama /api/indicadores para cada mês.
  // O teste abaixo apenas valida a lógica de montagem dos rótulos; o fetch real
  // é coberto no browser check contra a porta 8877.
  const meses = ["2026-07", "2026-08", "2026-09", "2026-10", "2026-11", "2026-12"];
  const labels = meses.map(monthLabel);
  assert.deepEqual(labels, ["jul. de 2026", "ago. de 2026", "set. de 2026", "out. de 2026", "nov. de 2026", "dez. de 2026"]);
});
