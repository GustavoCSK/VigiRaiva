import test from "node:test";
import assert from "node:assert/strict";
import { canForwardContact, filtersFromForm, reportRequest } from "../assets/js/server-rules.mjs";

test("filtros vazios não são enviados e paginação é preservada", () => {
  assert.deepEqual(
    filtersFromForm({ tipo: "", lida: "0", inicio: "2026-11-01" }, 2),
    { pagina: "2", limite: "20", lida: "0", inicio: "2026-11-01" },
  );
});
test("relatório começa sem dados pessoais", () => {
  const report = reportRequest(
    { tipo: "mordedura" },
    ["protocolo", "data"],
    {},
  );
  assert.equal(report.incluir_dados_pessoais, false);
  assert.deepEqual(report.filtros, { tipo: "mordedura" });
});
test('bairro CigaGEO é preservado na lista e no PDF', () => {
  assert.equal(filtersFromForm({ bairro: 'bairro.1' }).bairro, 'bairro.1');
  assert.equal(filtersFromForm({ bairro: 'sem_bairro' }).bairro, 'sem_bairro');
  assert.deepEqual(reportRequest({ bairro: 'bairro.1' }, ['protocolo'], {}).filtros, { bairro: 'bairro.1' });
});
test('estado territorial distingue sobreposição e falta de cobertura', () => {
  assert.equal(filtersFromForm({ bairro_estado: 'ambiguo' }).bairro_estado, 'ambiguo');
  assert.equal(filtersFromForm({ bairro_estado: 'sem_cobertura' }).bairro_estado, 'sem_cobertura');
  assert.deepEqual(reportRequest({ bairro_estado: 'ambiguo' }, ['protocolo'], {}).filtros, { bairro_estado: 'ambiguo' });
});
test('repasse depende de ataque com contato real, não da classificação de contato', () => {
  assert.equal(canForwardContact({ categoria: 'ataque', contato: '', telefone: '47999999999' }), true);
  assert.equal(canForwardContact({ categoria: 'ataque', contato: 'mordedura', nome: '', telefone: null, cpf: null }), false);
  assert.equal(canForwardContact({ categoria: 'avistamento', contato: 'mordedura', telefone: '47999999999' }), false);
});
