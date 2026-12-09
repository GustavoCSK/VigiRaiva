import test from "node:test";
import assert from "node:assert/strict";
import { categoryLabel } from "../assets/js/status.mjs";

test("rótulo de categoria do status é exibido em português", () => {
  assert.equal(categoryLabel("aberto"), "Aberto");
  assert.equal(categoryLabel("fechado"), "Fechado");
  assert.equal(categoryLabel("desconhecida"), "desconhecida");
});
