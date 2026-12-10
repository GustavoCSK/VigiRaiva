import { request } from "./api.mjs";
import { date, esc } from "./server-ui.mjs";

const zone = "America/Sao_Paulo";
const day = (value) => value ? new Intl.DateTimeFormat("sv-SE", { timeZone: zone, year: "numeric", month: "2-digit", day: "2-digit" }).format(new Date(value)) : "Não informado";
const countBy = (rows, key) => rows.reduce((counts, row) => { const label = key(row) || "Não informado"; counts[label] = (counts[label] || 0) + 1; return counts; }, {});
const rowsFor = (counts) => Object.entries(counts).sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0], "pt-BR"));
const summaryTable = (counts, label) => `<div class="table-wrap"><table class="data-table"><thead><tr><th>${label}</th><th>Ocorrências</th></tr></thead><tbody>${rowsFor(counts).map(([name, count]) => `<tr><td>${esc(name)}</td><td>${count}</td></tr>`).join("") || '<tr><td colspan="2">Sem dados.</td></tr>'}</tbody></table></div>`;
const bars = (counts) => { const rows = rowsFor(counts); const max = Math.max(1, ...rows.map(([, value]) => value)); return rows.length ? `<div class="report-bars" aria-hidden="true">${rows.map(([name, value]) => `<div><span>${esc(name)}</span><i style="width:${Math.round(value / max * 100)}%"></i><strong>${value}</strong></div>`).join("")}</div>` : ""; };
const category = (name, content) => `<details class="panel report-category"><summary>${name}</summary><div>${content}</div></details>`;

function territoryMap(rows, territory) {
  const geometry = territory?.limite?.geometry;
  const rings = geometry?.type === "Polygon" ? geometry.coordinates : geometry?.type === "MultiPolygon" ? geometry.coordinates.flat() : [];
  const points = rings.flat();
  if (!points.length) return '<p>Camada municipal indisponível; consulte a tabela de bairros.</p>';
  const xs = points.map(([x]) => x), ys = points.map(([, y]) => y);
  const left = Math.min(...xs), right = Math.max(...xs), top = Math.max(...ys), bottom = Math.min(...ys);
  const project = ([x, y]) => [Math.round(10 + (x - left) / (right - left || 1) * 580), Math.round(10 + (top - y) / (top - bottom || 1) * 380)];
  const outlines = rings.map((ring) => {
    const sampled = ring.filter((_, index) => index % Math.max(1, Math.floor(ring.length / 900)) === 0);
    return sampled.map((point, index) => `${index ? "L" : "M"}${project(point).join(" ")}`).join(" ") + " Z";
  }).join(" ");
  const mapped = rows.filter((row) => Number.isFinite(Number(row.longitude)) && Number.isFinite(Number(row.latitude)));
  return `<figure><svg class="report-map" viewBox="0 0 600 400" role="img" aria-label="Mapa municipal com ${mapped.length} pontos, um por ocorrência"><path d="${outlines}" fill="#e8f0f3" stroke="#38627b" stroke-width="2"/>${mapped.map((row) => { const [x, y] = project([Number(row.longitude), Number(row.latitude)]); return `<circle cx="${x}" cy="${y}" r="4" fill="#a52e31" opacity="0.65"/>`; }).join("")}</svg><figcaption>${mapped.length} de ${rows.length} ocorrências com coordenadas; cada ponto tem o mesmo peso. Fonte do limite municipal: CigaGEO.</figcaption></figure>`;
}

export async function loadReportPreview(filters, territory, target, signal) {
  target.textContent = "Carregando análises…";
  const all = [];
  let total = 0;
  for (let page = 1; page <= 5; page++) {
    const params = new URLSearchParams({ ...filters, pagina: String(page), limite: "100" });
    const data = await request(`/api/ocorrencias?${params}`, { signal });
    if (signal.aborted) return;
    total = Number(data.total) || 0;
    all.push(...(data.items || []));
    if (all.length >= total || !data.items?.length) break;
  }
  if (signal.aborted) return;
  const byDay = countBy(all, (row) => day(row.enviada_em));
  const byType = countBy(all, (row) => row.tipo);
  const byArea = countBy(all, (row) => row.bairro_id ? territory?.bairros?.find((area) => area.properties.id === row.bairro_id)?.properties.nome || row.bairro_id : "Sem bairro atribuído");
  const byAnimal = countBy(all, (row) => row.animal_codigo);
  target.innerHTML = `${total > all.length ? `<p class="alert" role="status">Prévia limitada a ${all.length} de ${total} ocorrências. Refine os filtros para ver todas as análises.</p>` : ""}` +
    category("Geral", `<p>${total} ocorrência(s) no período; ${all.filter((row) => row.andamento === "pendente").length} pendente(s) na prévia.</p>`) +
    category("Temporal", bars(byDay) + summaryTable(byDay, "Data de envio")) +
    category("Classificação", bars(byType) + summaryTable(byType, "Tipo")) +
    category("Territorial e mapa de calor", territoryMap(all, territory) + summaryTable(byArea, "Bairro ou localidade")) +
    category("Animais", `<p>${Object.keys(byAnimal).length} código(s) de animal na prévia.</p>` + summaryTable(byAnimal, "Animal")) +
    category("Registros detalhados", `<div class="table-wrap"><table class="data-table"><thead><tr><th>Protocolo</th><th>Tipo</th><th>Enviada em</th><th>Bairro</th></tr></thead><tbody>${all.map((row) => `<tr><td><a href="/pages/servidor/detalhe.html?id=${Number(row.id)}">${esc(row.protocolo)}</a></td><td>${esc(row.tipo || "—")}</td><td>${esc(date(row.enviada_em))}</td><td>${esc(row.bairro_id || "Sem bairro atribuído")}</td></tr>`).join("") || '<tr><td colspan="4">Nenhum registro encontrado.</td></tr>'}</tbody></table></div>`);
}
