import test from "node:test";
import assert from "node:assert/strict";
import {
  buildOccurrence,
  firstInvalidField,
  validateOccurrence,
} from "../assets/js/form-rules.mjs";

const valid = {
  tipo: "mordedura",
  latitude: "-26.177",
  longitude: "-50.394",
  origem_localizacao: "manual",
  porte: "medio",
  agressivo: "0",
  saude: "saudavel",
  em_grupo: "0",
};

test("mordedura aceita identificação vazia", () => {
  assert.deepEqual(validateOccurrence(valid, []), {});
});

test("os dois relatos preservam as escolhas negativas como string 0", () => {
  for (const tipo of ["mordedura", "avistamento"]) {
    const data = { ...valid, tipo, agressivo: "0", em_grupo: "0" };
    assert.deepEqual(validateOccurrence(data, []), {});
    const payload = buildOccurrence(data, []);
    assert.equal(payload.get("agressivo"), "0");
    assert.equal(payload.get("em_grupo"), "0");
  }
});

test("avistamento nunca envia dados pessoais", () => {
  const form = buildOccurrence(
    { ...valid, tipo: "avistamento", nome: "Pessoa", cpf: "123" },
    [],
  );
  assert.equal(form.has("nome"), false);
  assert.equal(form.has("cpf"), false);
});

test("grupo não limpa quantidade e sexta foto é rejeitada", () => {
  const form = buildOccurrence({ ...valid, quantidade_grupo: "3" }, []);
  assert.equal(form.has("quantidade_grupo"), false);
  assert.ok(validateOccurrence(valid, Array(6).fill({})).fotos);
});

test("localização e escolhas explícitas são exigidas", () => {
  assert.ok(
    validateOccurrence({ ...valid, latitude: "", agressivo: "" }, []).latitude,
  );
  assert.ok(
    validateOccurrence({ ...valid, latitude: "", agressivo: "" }, []).agressivo,
  );
});

test("foco de validação segue a ordem visual do formulário", () => {
  const errors = validateOccurrence(
    { ...valid, latitude: "", porte: "", agressivo: "" },
    [],
  );
  assert.equal(firstInvalidField(errors), "latitude");
});

test("coordenadas fora da faixa e CPF com dígitos inválidos são rejeitados", () => {
  assert.ok(validateOccurrence({ ...valid, latitude: "99" }, []).latitude);
  assert.ok(validateOccurrence({ ...valid, cpf: "11111111111" }, []).cpf);
});
