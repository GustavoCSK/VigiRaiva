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
    globalThis.fetch = async (url) => {
      calls.push(String(url));
      const data = String(url).startsWith("/api/resumo")
        ? { geral: { total: summaryTotal, pendentes: 1, concluidos: 0 }, temporal: [], classificacao: { por_categoria: [] }, territorial: { celulas: [] }, animais: [] }
        : { items: [row], total: 1 };
      return new Response(JSON.stringify(data), { headers: { "content-type": "application/json" } });
    };
    const partial = await loadReportPreview({ inicio: "2026-12-01" }, null, target, new AbortController().signal);
    assert.equal(partial.complete, false);
    assert.match(target.innerHTML, /registros mudaram/);
    assert.deepEqual(calls.map((url) => url.split("?")[0]), ["/api/resumo", "/api/ocorrencias"]);
    assert.match(calls[1], /limite=20/);

    summaryTotal = 1;
    const complete = await loadReportPreview({ inicio: "2026-12-01" }, null, target, new AbortController().signal);
    assert.equal(complete.complete, true);
  } finally {
    globalThis.fetch = originalFetch;
  }
});
