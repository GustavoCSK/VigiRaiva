import { request } from "./api.mjs";
import { date, esc } from "./server-ui.mjs";

const detailEndpoint = "/api/relatorios/previa/ocorrencias";
const classificationFields = [
  ["Porte", "por_porte"], ["Saúde", "por_saude"], ["Agressividade", "por_agressividade"],
  ["Agrupamento", "por_agrupamento"], ["Status", "por_status"],
];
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
  const ringsFor = (shape) => shape?.type === "Polygon" ? shape.coordinates : shape?.type === "MultiPolygon" ? shape.coordinates.flat() : [];
  const rings = ringsFor(geometry);
  const points = rings.flat();
  const rows = celulas || [];
  const total = rows.reduce((sum, c) => sum + Number(c.total || 0), 0);
  if (!points.length) {
    return `<div>${rows.length ? tableCells(rows) : '<p>Camada municipal indisponível; consulte a tabela de bairros.</p>'}</div>`;
  }
  const xs = points.map(([x]) => x), ys = points.map(([, y]) => y);
  const left = Math.min(...xs), right = Math.max(...xs), top = Math.max(...ys), bottom = Math.min(...ys);
  const project = ([x, y]) => [Math.round(10 + (x - left) / (right - left || 1) * 580), Math.round(10 + (top - y) / (top - bottom || 1) * 380)];
  const pathFor = (shapeRings) => shapeRings.map((ring) => {
    const sampled = ring.filter((_, index) => index % Math.max(1, Math.floor(ring.length / 900)) === 0);
    return sampled.map((point, index) => `${index ? "L" : "M"}${project(point).join(" ")}`).join(" ") + " Z";
  }).join(" ");
  const max = Math.max(1, ...rows.map((cell) => Number(cell.peso) || Number(cell.total) || 0));
  let withoutArea = 0;
  const areas = rows.map((cell) => {
    const bairro = territory?.bairros?.find((feature) => String(feature.properties?.id) === String(cell.bairro_id));
    const shapeRings = ringsFor(bairro?.geometry);
    if (!shapeRings.length) { withoutArea += Number(cell.total) || 0; return ""; }
    const count = Math.max(0, Number(cell.total) || 0);
    const weight = Number(cell.peso) || count;
    const opacity = weight ? (0.2 + 0.75 * weight / max).toFixed(2) : "0";
    return `<path d="${pathFor(shapeRings)}" fill="var(--blue)" fill-opacity="${opacity}" fill-rule="evenodd"><title>${esc(bairro.properties?.nome || cell.bairro_id)}: ${count} ocorrência(s)</title></path>`;
  }).join("");
  const legend = rows.length ? `<p class="heat-legend">Menor intensidade <span class="report-heat-ramp" aria-hidden="true"></span> Maior intensidade (${max} por bairro)</p>` : "<p>Sem ocorrências para representar no mapa.</p>";
  return `<figure><svg class="report-map" viewBox="0 0 600 400" role="img" aria-label="Mapa de intensidade por bairro, com ${rows.length} célula(s) agregada(s)"><path d="${pathFor(rings)}" fill="#e8f0f3" fill-rule="evenodd"/>${areas}<path d="${pathFor(rings)}" fill="none" stroke="#38627b" stroke-width="2"/></svg><figcaption>${total} ocorrência(s) em ${rows.length} célula(s) agregada(s); peso igual por ocorrência. Fonte dos bairros e do limite municipal: CigaGEO.</figcaption></figure>${legend}${withoutArea ? `<p>${withoutArea} ocorrência(s) sem área mapeada aparecem somente na tabela.</p>` : ""}${tableCells(rows)}`;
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
  const details = await request(`${detailEndpoint}?${detailParams}`, { signal });
  if (signal.aborted) return;
  const total = Number(summary.geral?.total);
  const consistent = Number.isFinite(total) && total === Number(details.total);
  const categoriesComplete = classificationFields.every(([, key]) => Array.isArray(summary.classificacao?.[key])) && summary.animais_total_distintos != null && Number.isFinite(Number(summary.animais_total_distintos));
  const byMonth = Object.fromEntries((summary.temporal || []).map((row) => [row.mes, Number(row.registradas) || 0]));
  const byType = Object.fromEntries((summary.classificacao?.por_categoria || []).map((row) => [row.categoria, Number(row.total) || 0]));
  const byAnimal = Object.fromEntries((summary.animais || []).map((row) => [row.codigo, Number(row.total) || 0]));
  const byContact = Object.fromEntries((summary.classificacao?.contatos_ataque || []).map((row) => [row.contato, Number(row.total) || 0]));
  const classificationDimensions = classificationFields.map(([label, key]) => {
    const counts = Object.fromEntries((summary.classificacao?.[key] || []).map((row) => [row.valor, Number(row.total) || 0]));
    return `<h3>${label}</h3>${bars(counts)}${summaryTable(counts, label)}`;
  }).join("");
  const animalCount = `${Number(summary.animais_total_distintos) || 0} animal(is) distinto(s) no período. Exibindo até 10 com mais ocorrências.`;
  target.innerHTML = `${consistent ? "" : '<p class="alert" role="alert">Os registros mudaram durante a análise. Aplique os filtros novamente antes de exportar.</p>'}` +
    `${categoriesComplete ? "" : '<p class="alert" role="alert">O resumo está incompleto. Aguarde a atualização do serviço antes de exportar.</p>'}` +
    category("Geral", `<p>${total} ocorrência(s) no período; ${Number(summary.geral.pendentes) || 0} pendente(s); ${Number(summary.geral.concluidos) || 0} concluída(s).</p>` + summaryTable(byType, "Tipo/categoria")) +
    category("Temporal", bars(byMonth) + summaryTable(byMonth, "Mês de envio")) +
    category("Classificação", bars(byType) + summaryTable(byType, "Categoria") + '<h3>Contatos em ataques</h3>' + summaryTable(byContact, "Contato") + classificationDimensions) +
    category("Territorial e mapa de calor", territoryMap(summary.territorial?.celulas || [], territory)) +
    category("Animais", `<p>${animalCount}</p>` + summaryTable(byAnimal, "Animal")) +
    category("Registros detalhados", `<div id="report-detail-list">${detailPage(details, 1)}</div>`);
  const detailNode = target.querySelector?.("#report-detail-list");
  if (detailNode) detailNode.onclick = async (event) => {
    const button = event.target.closest("[data-report-page]");
    if (!button || button.disabled) return;
    const page = Number(button.dataset.reportPage);
    detailNode.querySelectorAll("button").forEach((item) => { item.disabled = true; });
    try {
      const nextParams = new URLSearchParams({ ...Object.fromEntries(params), pagina: String(page), limite: "20" });
      const next = await request(`${detailEndpoint}?${nextParams}`, { signal });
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
  return { complete: consistent && categoriesComplete, period: summary.periodo };
}
