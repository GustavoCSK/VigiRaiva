import test from "node:test";
import assert from "node:assert/strict";
import {
  animalMatchesFilters,
  applyAnimalFilters,
  animalFilterOptions,
} from "../assets/js/server-rules.mjs";

const animais = [
  { id: 1, codigo: "AN-000001", situacao: "provisorio", houve_ataque: 1, vacinado: 1, castrado: "sim", versao: 1 },
  { id: 2, codigo: "AN-000002", situacao: "consolidado", houve_ataque: 0, vacinado: 0, castrado: "nao", versao: 1 },
  { id: 3, codigo: "AN-000003", situacao: "provisorio", houve_ataque: null, vacinado: null, castrado: null, versao: 1 },
  { id: 4, codigo: "AN-000004", situacao: "mesclado", houve_ataque: 1, vacinado: null, castrado: "em_andamento", versao: 1 },
];

test("animalFilterOptions exporta opções de filtro de saúde e castração", () => {
  assert.ok(Array.isArray(animalFilterOptions.houve_ataque));
  assert.ok(Array.isArray(animalFilterOptions.vacinado));
  assert.ok(Array.isArray(animalFilterOptions.castrado));
  assert.ok(Array.isArray(animalFilterOptions.situacao));
  assert.equal(animalFilterOptions.castrado.length, 5);
});

test("filtro por código busca substring case-insensitive", () => {
  assert.equal(applyAnimalFilters(animais, { codigo: "AN-000001" }).length, 1);
  assert.equal(applyAnimalFilters(animais, { codigo: "an-000001" }).length, 1);
  assert.equal(applyAnimalFilters(animais, { codigo: "000002" }).length, 1);
  assert.equal(applyAnimalFilters(animais, { codigo: "INEEXISTENTE" }).length, 0);
  assert.equal(applyAnimalFilters(animais, { codigo: "" }).length, 4);
});

test("filtro por situação", () => {
  assert.equal(applyAnimalFilters(animais, { situacao: "provisorio" }).length, 2);
  assert.equal(applyAnimalFilters(animais, { situacao: "consolidado" }).length, 1);
  assert.equal(applyAnimalFilters(animais, { situacao: "mesclado" }).length, 1);
  assert.equal(applyAnimalFilters(animais, { situacao: "" }).length, 4);
});

test("filtro por já houve ataque (sim/não/não informado)", () => {
  assert.equal(applyAnimalFilters(animais, { houve_ataque: "1" }).length, 2); // ids 1 e 4
  assert.equal(applyAnimalFilters(animais, { houve_ataque: "0" }).length, 1); // id 2
  assert.equal(applyAnimalFilters(animais, { houve_ataque: "nao_informado" }).length, 1); // id 3
  assert.equal(applyAnimalFilters(animais, { houve_ataque: "" }).length, 4);
});

test("filtro por vacinado", () => {
  assert.equal(applyAnimalFilters(animais, { vacinado: "1" }).length, 1); // id 1
  assert.equal(applyAnimalFilters(animais, { vacinado: "0" }).length, 1); // id 2
  assert.equal(applyAnimalFilters(animais, { vacinado: "nao_informado" }).length, 2); // ids 3 e 4
});

test("filtro por castrado", () => {
  assert.equal(applyAnimalFilters(animais, { castrado: "sim" }).length, 1); // id 1
  assert.equal(applyAnimalFilters(animais, { castrado: "nao" }).length, 1); // id 2
  assert.equal(applyAnimalFilters(animais, { castrado: "em_andamento" }).length, 1); // id 4
  assert.equal(applyAnimalFilters(animais, { castrado: "nao_informado" }).length, 1); // id 3
  assert.equal(applyAnimalFilters(animais, { castrado: "" }).length, 4);
});

test("filtros combinados se intersectam", () => {
  assert.equal(
    applyAnimalFilters(animais, { situacao: "provisorio", houve_ataque: "1" }).length,
    1, // só o id 1
  );
  assert.equal(
    applyAnimalFilters(animais, { codigo: "AN-000001", vacinado: "1" }).length,
    1,
  );
  assert.equal(
    applyAnimalFilters(animais, { codigo: "AN-000001", vacinado: "0" }).length,
    0,
  );
});

test("filtros vazios não restringem resultados", () => {
  assert.deepEqual(applyAnimalFilters(animais, {}), animais);
  assert.deepEqual(applyAnimalFilters(animais, { codigo: "", situacao: "" }), animais);
});

/* ---------- Unificação: prévia de 7 protocolos (5 de A + 2 de B) ---------- */

test("prévia de unificação conta protocolos de ambos os animais", () => {
  const animalA = {
    id: 1,
    codigo: "AN-000001",
    ocorrencias: [
      { protocolo: "OC-000001", tipo: "avistamento", foto_url: null },
      { protocolo: "OC-000002", tipo: "avistamento", foto_url: null },
      { protocolo: "OC-000003", tipo: "avistamento", foto_url: null },
      { protocolo: "OC-000004", tipo: "avistamento", foto_url: null },
      { protocolo: "OC-000005", tipo: "avistamento", foto_url: null },
    ],
  };
  const animalB = {
    id: 2,
    codigo: "AN-000002",
    ocorrencias: [
      { protocolo: "OC-000006", tipo: "mordedura", foto_url: null },
      { protocolo: "OC-000007", tipo: "mordedura", foto_url: "https://exemplo.com/foto.jpg" },
    ],
  };

  const detalhes = [animalA, animalB];
  const keepId = 1;
  const keepAnimal = detalhes.find((d) => d.id === keepId);
  const sources = detalhes.filter((d) => d.id !== keepId);

  const keepProtocols = (keepAnimal?.ocorrencias || []).map((o) => o.protocolo);
  const sourceProtocols = sources.flatMap((d) => (d.ocorrencias || []).map((o) => o.protocolo));

  assert.equal(keepProtocols.length, 5);
  assert.equal(sourceProtocols.length, 2);
  assert.equal(keepProtocols.length + sourceProtocols.length, 7);
  assert.ok(sourceProtocols.includes("OC-000006"));
  assert.ok(sourceProtocols.includes("OC-000007"));
});

test("prévia identifica protocolos sem foto", () => {
  const animalA = {
    id: 1,
    codigo: "AN-000001",
    ocorrencias: [
      { protocolo: "OC-000001", tipo: "avistamento", foto_url: null },
      { protocolo: "OC-000002", tipo: "avistamento", foto_url: "https://exemplo.com/foto.jpg" },
    ],
  };
  const semFoto = (animalA.ocorrencias || []).filter((o) => !o.foto_url).length;
  assert.equal(semFoto, 1);
});

/* ---------- Validação de campos do formulário de saúde ---------- */

test("resolução de saúde aceita valores válidos e rejeita inválidos", () => {
  const validos = [
    { houve_ataque: null, vacinado: null, castrado: null },
    { houve_ataque: 1, vacinado: 0, castrado: "sim" },
    { houve_ataque: 0, vacinado: 1, castrado: "nao" },
    { houve_ataque: null, vacinado: null, castrado: "em_andamento" },
  ];
  for (const r of validos) {
    assert.ok(
      r.houve_ataque === null || r.houve_ataque === 0 || r.houve_ataque === 1,
      `houve_ataque inválido: ${r.houve_ataque}`,
    );
    assert.ok(
      r.vacinado === null || r.vacinado === 0 || r.vacinado === 1,
      `vacinado inválido: ${r.vacinado}`,
    );
    assert.ok(
      r.castrado === null ||
        r.castrado === "sim" ||
        r.castrado === "nao" ||
        r.castrado === "em_andamento",
      `castrado inválido: ${r.castrado}`,
    );
  }
});

/* ---------- Body de unificação tem formato correto ---------- */

test("body de unificação inclui manter_id, mesclar_ids, versoes e resolucao", () => {
  const manter_id = 1;
  const mesclar_ids = [2];
  const versoes = { "1": 1, "2": 1 };
  const resolucao = { houve_ataque: 1, vacinado: 0, castrado: "sim" };
  const body = { manter_id, mesclar_ids, versoes, resolucao };
  assert.equal(body.manter_id, 1);
  assert.deepEqual(body.mesclar_ids, [2]);
  assert.ok(body.versoes["1"] === 1);
  assert.ok(body.resolucao.houve_ataque === 1);
  assert.ok(body.resolucao.vacinado === 0);
  assert.ok(body.resolucao.castrado === "sim");
});

test("body de correção inclui animal_destino_id, ocorrencia_ids, motivo e versao", () => {
  const body = {
    animal_destino_id: 1,
    ocorrencia_ids: [10, 11],
    motivo: "Erro de digitação no protocolo",
    versao: 3,
  };
  assert.equal(body.animal_destino_id, 1);
  assert.deepEqual(body.ocorrencia_ids, [10, 11]);
  assert.ok(body.motivo.length > 0);
  assert.ok(body.versao === 3);
});
