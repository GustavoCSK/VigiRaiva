import { request } from "./api.mjs";
import { date, esc } from "./server-ui.mjs";

const rowsFor = (counts) => Object.entries(counts).sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0], "pt-BR"));
const summaryTable = (counts, label) => `<div class="table-wrap"><table class="data-table"><thead><tr><th>${label}</th><th>Ocorrências</th></tr></thead><tbody>${rowsFor(counts).map(([name, count]) => `<tr><td>${esc(name)}</td><td>${count}</td></tr>`).join("") || '<tr><td colspan="2">Sem dados.</td></tr>'}</tbody></table></div>`;
const bars = (counts) => { const rows = rowsFor(counts); const max = Math.max(1, ...rows.map(([, value]) => value)); return rows.length ? `<div class="report-bars" aria-hidden="true">${rows.map(([name, value]) => `<div><span>${esc(name)}</span><i style="width:${Math.round(value / max * 100)}%"></i><strong>${value}</strong></div>`).join("")}</div>` : ""; };
const category = (name, content) => `<details class="panel report-category"><summary>${name}</summary><div>${content}</div></details>`;

function tableCells(rows) {
  if (!rows.length) return "";
  return `<div class="table-wrap"><table class="data-table"><thead><tr><th>Bairro</th><th>Estado</th><th>Ocorrências</th><th>Peso</th></tr></thead><tbody>${rows.map((c) => `<tr><td>${esc(c.bairro_id || "—")}</td><td>${esc(c.bairro_estado || "—")}</td><td>${Number(c.total || 0)}</td><td>${Number(c.peso || 1)}</td></tr>`).join("")}</tbody></table></div>`;
}

function territoryMap(celulas, territory) {
  const geometry = territory?.limite?.geometry;
  const rings = geometry?.type === "Polygon" ? geometry.coordinates : geometry?.type === "MultiPolygon" ? geometry.coordinates.flat() : [];
  const points = rings.flat();
  const rows = celulas || [];
  const total = rows.reduce((sum, c) => sum + Number(c.total || 0), 0);
  if (!points.length) {
    return `<div>${rows.length ? tableCells(rows) : '<p>Camada municipal indisponível; consulte a tabela de bairros.</p>'}</div>`;
  }
  const xs = points.map(([x]) => x), ys = points.map(([, y]) => y);
  const left = Math.min(...xs), right = Math.max(...xs), top = Math.max(...ys), bottom = Math.min(...ys);
  const project = ([x, y]) => [Math.round(10 + (x - left) / (right - left || 1) * 580), Math.round(10 + (top - y) / (top - bottom || 1) * 380)];
  const outlines = rings.map((ring) => {
    const sampled = ring.filter((_, index) => index % Math.max(1, Math.floor(ring.length / 900)) === 0);
    return sampled.map((point, index) => `${index ? "L" : "M"}${project(point).join(" ")}`).join(" ") + " Z";
  }).join(" ");
  return `<figure><svg class="report-map" viewBox="0 0 600 400" role="img" aria-label="Mapa municipal com ${rows.length} célula(s) agregada(s), peso igual por ocorrência"><path d="${outlines}" fill="#e8f0f3" stroke="#38627b" stroke-width="2"/></svg><figcaption>${total} ocorrência(s) em ${rows.length} célula(s) agregada(s); peso igual por ocorrência. Fonte do limite municipal: CigaGEO.</figcaption></figure>${tableCells(rows)}`;
}

function detailPage(data, page) {
  const total = Number(data.total) || 0;
  const pages = Math.max(1, Math.ceil(total / 20));
  return `<p>Exibindo página ${page} de ${pages}, ${total} registro(s) no total.</p>` +
    `<div class="table-wrap"><table class="data-table"><thead><tr><th>Protocolo</th><th>Tipo</th><th>Enviada em</th><th>Bairro</th></tr></thead><tbody>${(data.items || []).map((row) => `<tr><td><a href="/pages/servidor/detalhe.html?id=${Number(row.id)}">${esc(row.protocolo)}</a></td><td>${esc(row.tipo || "—")}</td><td>${esc(date(row.enviada_em))}</td><td>${esc(row.bairro_id || "Sem bairro atribuído")}</td></tr>`).join("") || '<tr><td colspan="4">Nenhum registro encontrado.</td></tr>'}</tbody></table></div>` +
    `<div class="report-selection-actions"><button type="button" class="secondary" data-report-page="${page - 1}" ${page === 1 ? "disabled" : ""}>Página anterior</button><button type="button" class="secondary" data-report-page="${page + 1}" ${page >= pages ? "disabled" : ""}>Próxima página</button></div>`;
}

export async function loadReportPreview(filters, territory, target, signal) {
  target.textContent = "Carregando análises…";
  const params = new URLSearchParams(Object.entries(filters).filter(([, value]) => value !== ""));
  const summary = await request(`/api/resumo?${params}`, { signal });
  if (signal.aborted) return;
  const detailParams = new URLSearchParams({ ...Object.fromEntries(params), pagina: "1", limite: "20" });
  const details = await request(`/api/ocorrencias?${detailParams}`, { signal });
  if (signal.aborted) return;
  const total = Number(summary.geral?.total);
  const consistent = Number.isFinite(total) && total === Number(details.total);
  const byMonth = Object.fromEntries((summary.temporal || []).map((row) => [row.mes, Number(row.registradas) || 0]));
  const byType = Object.fromEntries((summary.classificacao?.por_categoria || []).map((row) => [row.categoria, Number(row.total) || 0]));
  const byAnimal = Object.fromEntries((summary.animais || []).map((row) => [row.codigo, Number(row.total) || 0]));
  const byContact = Object.fromEntries((summary.classificacao?.contatos_ataque || []).map((row) => [row.contato, Number(row.total) || 0]));
  target.innerHTML = `${consistent ? "" : '<p class="alert" role="alert">Os registros mudaram durante a análise. Aplique os filtros novamente antes de exportar.</p>'}` +
    category("Geral", `<p>${total} ocorrência(s) no período; ${Number(summary.geral.pendentes) || 0} pendente(s); ${Number(summary.geral.concluidos) || 0} concluída(s).</p>`) +
    category("Temporal", bars(byMonth) + summaryTable(byMonth, "Mês de envio")) +
    category("Classificação", bars(byType) + summaryTable(byType, "Categoria") + '<h3>Contatos em ataques</h3>' + summaryTable(byContact, "Contato")) +
    category("Territorial e mapa de calor", territoryMap(summary.territorial?.celulas || [], territory)) +
    category("Animais", `<p>${summary.animais?.length || 0} animal(is) listado(s) no resumo.</p>` + summaryTable(byAnimal, "Animal")) +
    category("Registros detalhados", `<div id="report-detail-list">${detailPage(details, 1)}</div>`);
  const detailNode = target.querySelector?.("#report-detail-list");
  if (detailNode) detailNode.onclick = async (event) => {
    const button = event.target.closest("[data-report-page]");
    if (!button || button.disabled) return;
    const page = Number(button.dataset.reportPage);
    detailNode.querySelectorAll("button").forEach((item) => { item.disabled = true; });
    try {
      const nextParams = new URLSearchParams({ ...Object.fromEntries(params), pagina: String(page), limite: "20" });
      const next = await request(`/api/ocorrencias?${nextParams}`, { signal });
      if (signal.aborted) return;
      if (Number(next.total) !== total) {
        detailNode.insertAdjacentHTML("afterbegin", '<p class="alert" role="alert">Os registros mudaram. Aplique os filtros novamente.</p>');
        target.dispatchEvent(new Event("report-incomplete"));
        return;
      }
      detailNode.innerHTML = detailPage(next, page);
      detailNode.querySelector("[data-report-page]")?.focus();
    } catch (error) {
      if (!signal.aborted) {
        detailNode.insertAdjacentHTML("afterbegin", `<p class="alert" role="alert">Não foi possível carregar esta página: ${esc(error.message)}</p>`);
        target.dispatchEvent(new Event("report-incomplete"));
      }
    }
  };
  return { complete: consistent, period: summary.periodo };
}
