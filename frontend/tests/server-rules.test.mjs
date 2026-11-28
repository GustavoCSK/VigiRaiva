import test from 'node:test';
import assert from 'node:assert/strict';
import {filtersFromForm, reportRequest} from '../assets/js/server-rules.mjs';

test('filtros vazios não são enviados e paginação é preservada',()=>{
  assert.deepEqual(filtersFromForm({tipo:'',lida:'0',inicio:'2026-11-01'},2),{pagina:'2',limite:'20',lida:'0',inicio:'2026-11-01'});
});
test('relatório começa sem dados pessoais',()=>{
  const report=reportRequest({tipo:'mordedura'},['protocolo','data'],{});
  assert.equal(report.incluir_dados_pessoais,false);
  assert.deepEqual(report.filtros,{tipo:'mordedura'});
});
