import assert from "node:assert/strict";
import { test } from "node:test";
import { loadReportPreview } from "../assets/js/report-preview.mjs";

test("report preview gates export when the filtered result is incomplete", async () => {
  const originalFetch = globalThis.fetch;
  const target = { textContent: "", innerHTML: "" };
  const row = { id: 1, protocolo: "OC-1", tipo: "avistamento", enviada_em: "2026-12-01T03:00:00Z" };
  const calls = [];
  try {
    let summaryTotal = 501;
    let completeContract = true;
    globalThis.fetch = async (url) => {
      calls.push(String(url));
      const data = String(url).startsWith("/api/resumo")
        ? { geral: { total: summaryTotal, pendentes: 1, concluidos: 0 }, temporal: [], classificacao: { por_categoria: [], por_porte: [{ valor: "não informado", total: 1 }], por_saude: [], por_agressividade: [], por_agrupamento: [], por_status: [] }, territorial: { celulas: [{ bairro_id: "bairro.1", total: 1, peso: 1 }] }, animais_total_distintos: 1, animais: [] }
        : { items: [row], total: 1 };
      if (!completeContract && String(url).startsWith("/api/resumo")) delete data.classificacao.por_status;
      return new Response(JSON.stringify(data), { headers: { "content-type": "application/json" } });
    };
    const partial = await loadReportPreview({ inicio: "2026-12-01" }, null, target, new AbortController().signal);
    assert.equal(partial.complete, false);
    assert.match(target.innerHTML, /registros mudaram/);
    assert.deepEqual(calls.map((url) => url.split("?")[0]), ["/api/resumo", "/api/relatorios/previa/ocorrencias"]);
    assert.match(calls[1], /limite=20/);

    summaryTotal = 1;
    const territory = {
      limite: { geometry: { type: "Polygon", coordinates: [[[0, 0], [2, 0], [2, 2], [0, 2], [0, 0]]] } },
      bairros: [{ properties: { id: "bairro.1", nome: "Centro" }, geometry: { type: "MultiPolygon", coordinates: [[[[0, 0], [1, 0], [1, 1], [0, 1], [0, 0]]]] } }],
    };
    const complete = await loadReportPreview({ inicio: "2026-12-01" }, territory, target, new AbortController().signal);
    assert.equal(complete.complete, true);
    assert.match(target.innerHTML, /Mapa de intensidade por bairro/);
    assert.match(target.innerHTML, /Centro: 1 ocorrência\(s\)/);
    assert.match(target.innerHTML, /fill-opacity="0\.95"/);
    assert.match(target.innerHTML, /Menor intensidade/);
    assert.match(target.innerHTML, /Porte/);
    assert.match(target.innerHTML, /não informado/);
    assert.match(target.innerHTML, /1 animal\(is\) distinto\(s\)/);

    await loadReportPreview({}, null, target, new AbortController().signal);
    assert.match(target.innerHTML, /Camada municipal indisponível/);
    assert.match(target.innerHTML, /bairro\.1/);

    completeContract = false;
    const missingDimension = await loadReportPreview({}, territory, target, new AbortController().signal);
    assert.equal(missingDimension.complete, false);
    assert.match(target.innerHTML, /resumo está incompleto/);
  } finally {
    globalThis.fetch = originalFetch;
  }
});
