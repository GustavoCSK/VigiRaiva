import test from "node:test";
import assert from "node:assert/strict";
import {
  clearPersonalSelection,
  clearReportItems,
  readSavedReportSelection,
  saveReportSelection,
  selectAllReportItems,
  setBasicFields,
  syncBasicFieldsParent,
} from "../assets/js/report-selection.mjs";

const fields = () => [
  { name: "campo", value: "protocolo", checked: false },
  { name: "campo", value: "data", checked: false },
];

test("pai alterna todos os campos básicos, inclusive o estado parcialmente selecionado", () => {
  const children = fields();
  const parent = { checked: false, indeterminate: false };

  setBasicFields(children, true);
  syncBasicFieldsParent(parent, children);
  assert.equal(parent.checked, true);
  assert.equal(parent.indeterminate, false);

  setBasicFields(children, false);
  syncBasicFieldsParent(parent, children);
  assert.equal(parent.checked, false);
  assert.equal(parent.indeterminate, false);
});

test("seleção parcial marca o pai e define o estado indeterminado", () => {
  const children = fields();
  children[0].checked = true;
  const parent = { checked: false, indeterminate: false };

  syncBasicFieldsParent(parent, children);
  assert.equal(parent.checked, true);
  assert.equal(parent.indeterminate, true);
});

test("selecionar tudo inclui filhos elegíveis e exclui dados pessoais", () => {
  const inputs = [
    { name: "selecao", value: "resumo", checked: false },
    { name: "selecao", value: "campos_basicos", checked: false },
    ...fields(),
    { name: "selecao", value: "dados_pessoais", checked: false },
  ];

  selectAllReportItems(inputs);
  assert.deepEqual(inputs.map(({ checked }) => checked), [true, true, true, true, false]);
  clearReportItems(inputs);
  assert.ok(inputs.every(({ checked }) => !checked));
});

test("salva escolhas comuns para retorno/repetição, mas não persiste dados pessoais", () => {
  const entries = new Map();
  const storage = {
    getItem: (key) => entries.get(key) ?? null,
    setItem: (key, value) => entries.set(key, value),
  };
  const inputs = [
    { value: "campos_basicos", checked: true },
    { value: "protocolo", checked: true },
    { value: "dados_pessoais", checked: true },
  ];

  saveReportSelection(storage, "selection", inputs);
  assert.deepEqual(JSON.parse(entries.get("selection")), ["campos_basicos", "protocolo"]);
  assert.deepEqual(
    readSavedReportSelection(storage, "selection", ["campos_basicos", "protocolo"]),
    ["campos_basicos", "protocolo"],
  );
});

test("limpa o opt-in de dados pessoais após cada tentativa de envio", () => {
  const inputs = [
    { name: "selecao", value: "resumo", checked: true },
    { name: "selecao", value: "dados_pessoais", checked: true },
  ];

  clearPersonalSelection(inputs);
  assert.deepEqual(inputs.map(({ checked }) => checked), [true, false]);
});

test("ignora seleção persistida inválida ou dados pessoais", () => {
  const storage = { getItem: () => '["dados_pessoais","nao-catalogado",4]' };
  assert.deepEqual(readSavedReportSelection(storage, "selection", ["resumo"]), []);
  assert.deepEqual(readSavedReportSelection({ getItem: () => "{" }, "selection", []), []);
});
