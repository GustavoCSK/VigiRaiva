import { request, session, login } from "./api.mjs";
import { canForwardContact, filtersFromForm } from "./server-rules.mjs";
import { makeMap } from "./map.mjs";
import { buildFormHTML, setupOccurrenceForm, addressSearchHTML, mapCreditHTML } from "./occurrence-form.mjs";
import {
  alertView,
  base,
  date,
  esc,
  hasPermission,
  known,
  opts,
  shell,
  title,
} from "./server-ui.mjs";
import { alertsView } from "./alerts.mjs";
import { statusView } from "./status.mjs";
import { accountView, usersView } from "./accounts.mjs";
import { animalsView } from "./animals.mjs";
import { loadReportPreview } from "./report-preview.mjs";
import {
  clearPersonalSelection,
  clearReportItems,
  readSavedReportSelection,
  saveReportSelection,
  selectAllReportItems,
  setBasicFields,
  syncBasicFieldsParent,
} from "./report-selection.mjs";

let territoryPromise;
const getTerritory = () => (territoryPromise ||= request('/api/territorio'));

const tz = "America/Sao_Paulo";
export function localMonthBounds(date) {
  const yearMonth = new Intl.DateTimeFormat("sv-SE", { timeZone: tz, year: "numeric", month: "2-digit" }).format(date);
  const [year, month] = yearMonth.split("-").map(Number);
  return { inicio: `${yearMonth}-01`, fim: `${yearMonth}-${new Date(Date.UTC(year, month, 0)).getUTCDate()}` };
}
const { inicio: mesInicio, fim: mesFim } = localMonthBounds(new Date());
const bairroOptions = (territory) => [
  ['', 'Todos'],
  ...(territory?.bairros || []).map((feature) => [feature.properties.id, feature.properties.nome]),
  ['sem_bairro', 'Sem bairro atribuído'],
];
const bairroStateOptions = [
  ['', 'Todos'],
  ['determinado', 'Bairro determinado'],
  ['ambiguo', 'Bairros sobrepostos'],
  ['sem_cobertura', 'Sem cobertura de bairro'],
  ['manual', 'Definido manualmente'],
];
const bairroStateName = (state) => bairroStateOptions.find(([value]) => value === state)?.[1] || 'Estado não informado';
const bairroName = (territory, id, state = '') => {
  if (id && id !== 'sem_bairro')
    return territory?.bairros?.find((feature) => feature.properties.id === id)?.properties.nome || id;
  return state ? bairroStateName(state) : 'Sem bairro atribuído';
};
const baseFilters = () =>
  `<form id="filters" class="panel filter-form"><label>Data inicial<input type="date" name="inicio" value="${mesInicio}"></label><label>Data final<input type="date" name="fim" value="${mesFim}"></label>${opts(
    "tipo",
    "Tipo",
    [
      ["", "Todos"],
      ["mordedura", "Mordedura"],
      ["avistamento", "Avistamento"],
    ],
  )}${opts("andamento", "Andamento", [
    ["", "Todos"],
    ["pendente", "Pendente"],
    ["concluido", "Concluído"],
  ])}${opts("lida", "Leitura", [
    ["", "Todas"],
    ["0", "Não lida"],
    ["1", "Lida"],
  ])}${opts("foto", "Fotos", [
    ["", "Todas"],
    ["1", "Com foto"],
    ["0", "Sem foto"],
  ])}<label>Protocolo<input name="protocolo" placeholder="OC-000001"></label><label>Código do animal<input name="animal" placeholder="AN-000001"></label><button class="primary">Aplicar filtros</button></form>`;
const extraFilters = `${opts("categoria", "Categoria", [
  ["", "Todas"],
  ["ataque", "Ataque"],
  ["avistamento", "Avistamento"],
])}${opts("contato", "Contato", [
  ["", "Todos"],
  ["mordedura", "Mordedura"],
  ["arranhao", "Arranhão"],
  ["lambedura", "Lambedura"],
])}${opts("porte", "Porte", [
  ["", "Todos"],
  ["pequeno", "Pequeno"],
  ["medio", "Médio"],
  ["grande", "Grande"],
])}${opts("agressivo", "Agressivo", [
  ["", "Todos"],
  ["1", "Sim"],
  ["0", "Não"],
])}${opts("saude", "Saúde", [
  ["", "Todas"],
  ["saudavel", "Saudável"],
  ["emagrecido", "Emagrecido"],
  ["machucado", "Machucado"],
])}${opts("em_grupo", "Em grupo", [
  ["", "Todos"],
  ["1", "Sim"],
  ["0", "Não"],
])}${opts("vacinado", "Vacinado", [
  ["", "Todas"],
  ["1", "Sim"],
  ["0", "Não"],
  ["nao_informado", "Não informado"],
])}${opts("castrado", "Castrado", [
  ["", "Todos"],
  ["sim", "Sim"],
  ["nao", "Não"],
  ["em_andamento", "Em andamento"],
  ["nao_informado", "Não informado"],
])}${opts("houve_ataque", "Já houve ataque", [
  ["", "Todos"],
  ["1", "Sim"],
  ["0", "Não"],
  ["nao_informado", "Não informado"],
])}${opts("lesao", "Lesão", [
  ["", "Todas"],
  ["profundo", "Profundo"],
  ["corte", "Corte"],
  ["lacerado", "Lacerado"],
  ["arranhao", "Arranhão"],
  ["lambedura", "Lambedura"],
  ["perfurante", "Perfurante"],
])}`;
const filters = (territory) =>
  baseFilters().replace(
    '<button class="primary">Aplicar filtros</button>',
    extraFilters + opts('bairro', 'Bairro', bairroOptions(territory)) + opts('bairro_estado', 'Situação do bairro', bairroStateOptions) + '<button class="primary">Aplicar filtros</button>',
  );
export async function initServer(app, header, footer, page) {
  if (page === "login") return loginView(app, header, footer);
  let user;
  try {
    user = (await session()).usuario;
  } catch (error) {
    if (error.status === 401) {
      location.replace(base + "login.html");
      return;
    }
    app.innerHTML = `${header(true)}<main id="main" class="shell"><div class="alert" role="alert">${esc(error.message)}</div><button class="secondary" id="retry">Tentar novamente</button></main>${footer}`;
    document.querySelector("#retry").onclick = () => location.reload();
    return;
  }
  const views = {
    painel: dashboard,
    ocorrencias: occurrences,
    detalhe: detail,
    animais: animalsView,
    mapas: maps,
    relatorios: reports,
    alertas: alertsView,
    status: statusView,
    conta: accountView,
    usuarios: usersView,
    fotos: photoIndex,
    matilhas: packIndex,
    "novo-registro": newRecord,
  };
  await (views[page] || dashboard)(app, header, footer, user, page);
}
async function photoIndex(app, header, footer, user, page) {
  shell(app, header, footer, page, title("Fotos dos animais") +
    `<section class="panel cartao"><p>Fotos dos relatos, com acesso ao registro e ao histórico do animal.</p><div id="photo-index" role="status">Carregando fotos…</div><nav class="pagination" id="photo-pages" aria-label="Páginas de fotos"></nav></section>`, user);
  const list = document.querySelector("#photo-index");
  const pages = document.querySelector("#photo-pages");
  let current = 1;
  async function load() {
    list.textContent = "Carregando fotos…";
    try {
      const data = await request(`/api/ocorrencias?foto=1&pagina=${current}&limite=20`);
      list.innerHTML = data.items?.length
        ? `<ul class="animal-photo-grid" aria-label="Fotos dos relatos">${data.items.map((item) => `<li><a href="${base}detalhe.html?id=${Number(item.id)}"><img src="${esc(item.foto_principal_url)}" alt="Foto da ocorrência ${esc(item.protocolo)}" width="320" height="240" loading="lazy"><span><strong>${esc(item.protocolo)}</strong> · ${date(item.enviada_em)}</span></a></li>`).join("")}</ul>`
        : '<p class="empty">Nenhuma foto encontrada.</p>';
      const count = Math.ceil(Number(data.total || 0) / 20);
      pages.innerHTML = count > 1 ? `<button class="secondary botao" data-page="${current - 1}" ${current === 1 ? "disabled" : ""}>Anterior</button><span>Página ${current} de ${count}</span><button class="secondary botao" data-page="${current + 1}" ${current >= count ? "disabled" : ""}>Próxima</button>` : "";
    } catch (error) {
      list.innerHTML = `<p class="alert" role="alert">${esc(error.message)}</p>`;
    }
  }
  pages.onclick = (event) => {
    const next = Number(event.target.closest("button[data-page]")?.dataset.page);
    if (next > 0) { current = next; load(); list.focus(); }
  };
  list.tabIndex = -1;
  await load();
}

export function groupPacks(details) {
  const grouped = new Map();
  for (const detail of details) for (const pack of detail.matilha || []) {
    if (!grouped.has(pack.id)) grouped.set(pack.id, { pack, animals: [] });
    grouped.get(pack.id).animals.push(detail.animal);
  }
  return [...grouped.values()];
}

async function packIndex(app, header, footer, user, page) {
  shell(app, header, footer, page, title("Matilhas") +
    `<section class="panel cartao"><p>As matilhas são vinculadas aos animais. Abra um animal para ver ou ajustar seus vínculos conforme sua permissão.</p><div id="pack-index" role="status">Carregando animais…</div><nav class="pagination" id="pack-pages" aria-label="Páginas de animais"></nav></section>`, user);
  const list = document.querySelector("#pack-index");
  const pages = document.querySelector("#pack-pages");
  let current = 1;
  async function load() {
    list.textContent = "Carregando animais…";
    try {
      const data = await request(`/api/animais?pagina=${current}&limite=20`);
      const details = await Promise.all((data.items || []).map((animal) => request(`/api/animais/${Number(animal.id)}`)));
      const grouped = groupPacks(details);
      list.innerHTML = grouped.length
        ? `<ul class="pending-list">${grouped.map(({ pack, animals }) => `<li><div><strong>${esc(pack.nome)}</strong><span>${esc(pack.situacao)} · ${animals.length} animal(is) nesta página</span></div><div class="acoes">${animals.map((animal) => `<a href="${base}animais.html?id=${Number(animal.id)}">${esc(animal.codigo)}</a>`).join("")}</div></li>`).join("")}</ul>`
        : '<p class="empty">Nenhuma matilha vinculada aos animais desta página.</p>';
      const count = Math.ceil(Number(data.total || 0) / 20);
      pages.innerHTML = count > 1 ? `<button class="secondary botao" data-page="${current - 1}" ${current === 1 ? "disabled" : ""}>Anterior</button><span>Página ${current} de ${count}</span><button class="secondary botao" data-page="${current + 1}" ${current >= count ? "disabled" : ""}>Próxima</button>` : "";
    } catch (error) {
      list.innerHTML = `<p class="alert" role="alert">${esc(error.message)}</p>`;
    }
  }
  pages.onclick = (event) => {
    const next = Number(event.target.closest("button[data-page]")?.dataset.page);
    if (next > 0) { current = next; load(); list.focus(); }
  };
  list.tabIndex = -1;
  await load();
}

async function newRecord(app, header, footer, user, page) {
  shell(app, header, footer, page, "", user);
  const main = document.querySelector("#main");
  main.innerHTML = buildFormHTML("mordedura", base + "painel.html", "← Voltar ao painel");
  const form = document.querySelector("#report");
  const mapElement = document.querySelector("#pick-map");
  mapElement.insertAdjacentHTML("beforebegin", addressSearchHTML);
  mapElement.insertAdjacentHTML("afterend", mapCreditHTML);
  setupOccurrenceForm(form, mapElement, {
    onSuccess: (protocolo) => {
      main.innerHTML = `<div class="success" style="padding:1rem"><div class="success-mark" aria-hidden="true">✓</div><h2>Relato recebido</h2><p>Protocolo: <strong>${protocolo}</strong></p><p>Guarde este número para sua referência.</p><a class="primary botao botao--primario" href="${base}painel.html">Voltar ao painel</a></div>`;
    },
  });
}
function loginView(app, header, footer) {
  app.innerHTML = `<main id="main" class="login"><div class="cartao login__cartao"><div class="painel__titulo-grupo"><a class="menu__marca" href="/"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>Vigiraiva</a><h1>Acesso da equipe</h1><p class="texto-suave">Vigilância Sanitária e Zoonoses de Canoinhas</p></div><form id="login" class="formulario" method="post" novalidate><div id="login-error" role="alert"></div><label class="campo">Usuário<input class="entrada" name="usuario" autocomplete="username" required></label><label class="campo">Senha<input class="entrada" name="senha" type="password" autocomplete="current-password" required></label><button class="primary botao botao--primario botao--bloco" type="submit">Entrar</button></form><p class="texto-pequeno texto-suave">Esqueceu a senha? Peça ao administrador do sistema para redefinir.</p><a class="texto-pequeno" href="/">Ir para a página pública</a></div></main>`;
  document.querySelector("#login").onsubmit = async (e) => {
    e.preventDefault();
    const f = e.currentTarget,
      b = f.querySelector("button");
    b.disabled = true;
    try {
      await login(f.elements.usuario.value, f.elements.senha.value);
      location.href = base + "painel.html";
    } catch (error) {
      document.querySelector("#login-error").textContent = error.message;
    } finally {
      b.disabled = false;
    }
  };
}
async function dashboard(app, header, footer, user, page) {
  shell(
    app,
    header,
    footer,
    page,
    title("Painel do servidor") +
      `<form class="panel filter-form" id="period-form"><label>Início<input type="date" name="inicio" value="${mesInicio}" required></label><label>Fim<input type="date" name="fim" value="${mesFim}" required></label><button class="secondary">Selecionar período</button></form>
      <div id="metrics" aria-live="polite">Carregando resumo…</div>
      <section class="panel"><h2 id="pending-heading" tabindex="-1">Ocorrências pendentes</h2><div id="pending-list" aria-live="polite">Carregando ocorrências…</div><nav id="pending-pages" class="pagination" aria-label="Páginas de ocorrências pendentes"></nav></section>`,
    user,
  );
  const form = document.querySelector("#period-form");
  const metricsNode = document.querySelector("#metrics");
  const listNode = document.querySelector("#pending-list");
  const pagesNode = document.querySelector("#pending-pages");
  let currentPage = 1;
  async function load() {
    const { inicio, fim } = form.elements;
    if (inicio.value > fim.value) {
      metricsNode.innerHTML = '<p class="alert" role="alert">A data inicial deve ser anterior ou igual à final.</p>';
      listNode.textContent = "";
      pagesNode.textContent = "";
      return;
    }
    const filters = new URLSearchParams({ inicio: inicio.value, fim: fim.value, limite: "10" });
    const pendingFilters = new URLSearchParams(filters);
    pendingFilters.set("andamento", "pendente");
    pendingFilters.set("pagina", String(currentPage));
    metricsNode.textContent = "Carregando resumo…";
    listNode.textContent = "Carregando ocorrências…";
    try {
      const [all, pending] = await Promise.all([
        request(`/api/ocorrencias?${new URLSearchParams({ inicio: inicio.value, fim: fim.value, limite: "1" })}`),
        request(`/api/ocorrencias?${pendingFilters}`),
      ]);
      metricsNode.innerHTML = `<div class="stats home-stats"><div class="stat"><span>Total no período</span><strong>${Number(all.total) || 0}</strong></div><div class="stat"><span>Pendentes no período</span><strong>${Number(pending.total) || 0}</strong></div></div>`;
      listNode.innerHTML = pending.items?.length
        ? `<ul class="pending-list">${pending.items.map((o) => `<li><div><strong>${esc(o.protocolo)}</strong><span>${esc(o.tipo || "Tipo não informado")} · ${date(o.enviada_em)} · ${esc(o.bairro_id ? `Bairro ${o.bairro_id.replace(/^bairro\./, "")}` : "Sem bairro atribuído")}</span></div><a href="${base}detalhe.html?id=${Number(o.id)}">Ver detalhes de ${esc(o.protocolo)}</a></li>`).join("")}</ul>`
        : '<p class="empty">Nenhuma ocorrência pendente</p>';
      const pageCount = Math.ceil((Number(pending.total) || 0) / 10);
      pagesNode.innerHTML = pageCount > 1 ? `<button class="secondary" type="button" data-page="${currentPage - 1}" ${currentPage === 1 ? "disabled" : ""}>Anterior</button><span>Página ${currentPage} de ${pageCount}</span><button class="secondary" type="button" data-page="${currentPage + 1}" ${currentPage >= pageCount ? "disabled" : ""}>Próxima</button>` : "";
    } catch (error) {
      metricsNode.innerHTML = `<p class="alert" role="alert">Não foi possível carregar o resumo: ${esc(error.message)}</p>`;
      listNode.innerHTML = `<p class="alert" role="alert">Não foi possível carregar as ocorrências pendentes.</p>`;
      pagesNode.textContent = "";
    }
  }
  form.onsubmit = (e) => {
    e.preventDefault();
    currentPage = 1;
    load();
  };
  pagesNode.onclick = async (e) => {
    const page = Number(e.target.closest("button[data-page]")?.dataset.page);
    if (page > 0) { currentPage = page; await load(); document.querySelector("#pending-heading").focus(); }
  };
  await load();
}

async function occurrences(app, header, footer, user, page) {
  const territory = await getTerritory().catch(() => null);
  shell(
    app,
    header,
    footer,
    page,
    title("Ocorrências") +
      filters(territory) +
      `<div id="list" aria-live="polite">Carregando…</div><div class="pager"><button id="prev" class="secondary">Anterior</button><span id="page-info"></span><button id="next" class="secondary">Próxima</button></div>`,
    user,
  );
  const form = document.querySelector("#filters");
  for (const [key, value] of new URLSearchParams(location.search))
    if (form.elements[key]) form.elements[key].value = value;
  let current = 1;
  const load = async () => {
    const params = new URLSearchParams(
      filtersFromForm(Object.fromEntries(new FormData(form)), current),
    );
    history.replaceState(null, "", "?" + params);
    try {
      const data = await request("/api/ocorrencias?" + params);
      document.querySelector("#list").innerHTML = data.items.length
        ? `<div class="table-wrap"><table class="data-table"><thead><tr><th>Foto</th><th>Protocolo</th><th>Tipo</th><th>Enviada em</th><th>Bairro</th><th>Animal</th><th>Leitura</th><th>Andamento</th></tr></thead><tbody>${data.items.map((o) => `<tr><td>${o.foto_principal_url ? `<img src="${esc(o.foto_principal_url)}" alt="Foto da ocorrência">` : "Sem foto"}</td><td><a href="${base}detalhe.html?id=${Number(o.id)}">${esc(o.protocolo)}</a></td><td>${esc(o.tipo)}</td><td>${date(o.enviada_em)}</td><td>${esc(bairroName(territory, o.bairro_id, o.bairro_estado))}</td><td>${esc(o.animal_codigo || "—")}</td><td>${o.lida ? "Lida" : "Não lida"}</td><td><span class="badge ${o.andamento === "pendente" ? "pending" : ""}">${esc(o.andamento)}</span></td></tr>`).join("")}</tbody></table></div>`
        : '<p class="empty">Nenhuma ocorrência para estes filtros.</p>';
      document.querySelector("#page-info").textContent =
        `Página ${data.pagina} · ${data.total} resultados`;
      document.querySelector("#prev").disabled = current <= 1;
      document.querySelector("#next").disabled =
        current * data.limite >= data.total;
    } catch (error) {
      document.querySelector("#list").textContent = error.message;
    }
  };
  form.onsubmit = (e) => {
    e.preventDefault();
    current = 1;
    load();
  };
  document.querySelector("#prev").onclick = () => {
    current--;
    load();
  };
  document.querySelector("#next").onclick = () => {
    current++;
    load();
  };
  await load();
}

async function detail(app, header, footer, user) {
  const id = new URLSearchParams(location.search).get("id");
  shell(
    app,
    header,
    footer,
    "ocorrencias",
    title(
      "Detalhe da ocorrência",
      `<a href="${base}ocorrencias.html">Voltar à lista</a>`,
    ) + `<div id="detail">Carregando…</div>`,
    user,
  );
  if (!/^\d+$/.test(id || "")) {
    document.querySelector("#detail").textContent = "Ocorrência não informada.";
    return;
  }
  const load = async () => {
    try {
      const [data, territory, statusList] = await Promise.all([
        request("/api/ocorrencias/" + id),
        getTerritory().catch(() => null),
        request("/api/status").catch(() => ({ items: [] })),
      ]),
        o = data.ocorrencia;
      if (!o.lida) {
        await request(`/api/ocorrencias/${id}/leitura`, { method: "POST" });
        o.lida = true;
      }
      const canSeeContact = hasPermission(user, "contato_consultar");
      const canRepasse = canSeeContact && canForwardContact(o);
      const injuries = [
        "profundo",
        "corte",
        "lacerado",
        "arranhao",
        "lambedura",
        "perfurante",
      ];
      document.querySelector("#detail").innerHTML =
        `<section class="panel"><h2>${esc(o.protocolo)}</h2><dl class="detail-grid"><div><dt>Tipo recebido</dt><dd>${esc(o.tipo)}</dd></div><div><dt>Enviado em</dt><dd>${date(o.enviada_em)}</dd></div><div><dt>Andamento</dt><dd>${esc(o.andamento)}</dd></div><div><dt>Leitura global</dt><dd>${o.lida ? "Lida" : "Não lida"}</dd></div><div><dt>Animal</dt><dd><a href="${base}animais.html?id=${Number(o.animal_id)}">${esc(o.animal_codigo)}</a></dd></div><div><dt>Local</dt><dd>${esc(o.latitude)}, ${esc(o.longitude)} (${esc(o.origem_localizacao)})</dd></div><div><dt>Porte / saúde</dt><dd>${esc(o.porte)} / ${esc(o.saude)}</dd></div><div><dt>Agressivo / em grupo</dt><dd>${known(o.agressivo)} / ${known(o.em_grupo)} ${o.quantidade_grupo ? `(${Number(o.quantidade_grupo)} cães)` : ""}</dd></div><div><dt>Status</dt><dd>${o.status ? `<span class="badge ${o.status.categoria === "fechado" ? "pending" : ""}">${esc(o.status.nome)}</span>` : "Não definido"} ${o.status && !o.status.ativo ? "(desativado)" : ""}</dd></div></dl><h3>Fotos</h3><div class="gallery">${o.fotos?.length ? o.fotos.map((f) => `<img src="${esc(f.url)}" alt="Foto ${Number(f.sequencia)} da ocorrência">`).join("") : "Sem fotos"}</div>${canSeeContact && canForwardContact(o) ? `<h3>Contato informado</h3><p>Nome: ${esc(o.nome || "Não informado")} · Telefone: ${esc(o.telefone || "Não informado")} · CPF: ${esc(o.cpf || "Não informado")}</p>` : ""}</section><section class="panel"><h2>Complementar classificação</h2><form id="classification" class="filter-form">${opts(
          "categoria",
          "Categoria",
          [
            ["avistamento", "Avistamento"],
            ["ataque", "Ataque"],
          ],
          o.categoria,
        )}${opts(
          "contato",
          "Contato",
          [
            ["", "Sem contato"],
            ["mordedura", "Mordedura"],
            ["arranhao", "Arranhão"],
            ["lambedura", "Lambedura"],
          ],
          o.contato || "",
        )}<fieldset><legend>Características da lesão</legend><div class="check-list">${injuries.map((i) => `<label><input type="checkbox" name="lesoes" value="${i}" ${o.lesoes?.includes(i) ? "checked" : ""}> ${i}</label>`).join("")}</div></fieldset><button class="primary">Salvar classificação</button></form></section><section class="panel"><h2>Mudança de status</h2><p>Mudar o status registra o autor, o instante (UTC) e as categorias anterior e nova. Repetir o status atual não gera um novo evento.</p><form id="status-change" class="filter-form">${opts(
          "status_id",
          "Novo status",
          (statusList.items || []).filter((s) => s.ativo || s.id === o.status_id).map((s) => [
            String(s.id),
            `${s.nome} (${s.categoria === "aberto" ? "aberto" : "fechado"})`,
          ]),
          o.status ? String(o.status.id) : "",
        )}<button class="primary" type="submit">Mudar status</button></form><h3>Histórico de status</h3><ol>${(data.historico_status || []).map((h) => `<li>${date(h.data)} · ${esc(h.status_anterior_nome || "—")} (${esc(h.categoria_anterior || "sem categoria")}) → ${esc(h.status_novo_nome)} (${esc(h.categoria_nova)}) · servidor ${Number(h.autor_id)}${h.descricao ? ` · ${esc(h.descricao)}` : ""}</li>`).join("") || "<li>Sem alterações.</li>"}</ol></section><section class="panel"><h2>Andamento</h2><form id="progress" class="filter-form">${opts(
          "andamento",
          "Estado",
          [
            ["pendente", "Pendente"],
            ["concluido", "Concluído"],
          ],
          o.andamento,
        )}<label>Descrição opcional<textarea name="descricao"></textarea></label><button class="primary">Salvar andamento</button></form><h3>Histórico</h3><ul>${(data.historico_andamentos || []).map((h) => `<li>${date(h.criado_em || h.data)} · ${esc(h.andamento_anterior || "")} → ${esc(h.andamento_novo || "")} ${esc(h.descricao || "")}</li>`).join("") || "<li>Sem alterações.</li>"}</ul></section>` + (canSeeContact && (canRepasse || data.historico_repasses?.length) ? `<section class="panel"><h2>Repasse de contato</h2><p>Encaminhe o contato da ocorrência à instituição responsável. O registro guarda protocolo, instituição, finalidade, autor e data, sem expor telefone nem CPF.</p>${canRepasse ? `<form id="repasse" class="filter-form"><label>Instituição destinatária<input name="instituicao" required></label><small class="muted">Informe apenas a instituição. Não inclua nome, telefone nem CPF.</small><label>Finalidade<textarea name="finalidade" required></textarea></label><small class="muted">Descreva apenas a finalidade do encaminhamento. Não copie dados pessoais do cidadão.</small><button class="primary" type="submit">Registrar repasse</button></form>` : ""}<h3>Histórico de repasses</h3><ul>${(data.historico_repasses || []).map((r) => `<li>${date(r.data)} · ${esc(r.instituicao)} · ${esc(r.finalidade)} · Autor: servidor ${Number(r.autor_id)}</li>`).join("") || "<li>Sem repasses.</li>"}</ul></section>` : "");
      document.querySelector('#detail .detail-grid').insertAdjacentHTML('beforeend', `<div><dt>Bairro</dt><dd>${esc(bairroName(territory, o.bairro_id, o.bairro_estado))}</dd></div>`);
      const classificationForm = document.querySelector("#classification");
      const syncClassification = () => {
        const isAttack = classificationForm.elements.categoria.value === "ataque";
        classificationForm.elements.contato.closest("label").hidden = !isAttack;
        classificationForm.elements.contato.required = isAttack;
        classificationForm.querySelector("fieldset").hidden = !isAttack;
        if (!isAttack) {
          classificationForm.elements.contato.value = "";
          classificationForm.querySelectorAll('[name="lesoes"]').forEach((input) => { input.checked = false; });
        }
      };
      classificationForm.elements.categoria.addEventListener("change", syncClassification);
      syncClassification();
      classificationForm.onsubmit = async (e) => {
        e.preventDefault();
        const f = e.currentTarget,
          c = f.elements.categoria.value;
        try {
          await request(`/api/ocorrencias/${id}`, {
            method: "PATCH",
            body: {
              versao: o.versao,
              categoria: c,
              contato:
                c === "avistamento" ? null : f.elements.contato.value || null,
              lesoes:
                c === "avistamento"
                  ? []
                  : [...f.querySelectorAll("[name=lesoes]:checked")].map(
                      (x) => x.value,
                    ),
            },
          });
          await load();
        } catch (error) {
          alertView(
            error.status === 409
              ? "Outro servidor alterou este registro. Recarregue para revisar antes de salvar."
              : error.message,
          );
        }
      };
      document.querySelector("#status-change").onsubmit = async (e) => {
        e.preventDefault();
        const f = e.currentTarget;
        try {
          await request(`/api/ocorrencias/${id}/status`, {
            method: "POST",
            body: { status_id: Number(f.elements.status_id.value), versao: o.versao },
          });
          await load();
        } catch (error) {
          alertView(
            error.status === 409
              ? "Outro servidor alterou este registro. Recarregue para revisar antes de salvar."
              : error.message,
          );
        }
      };
      document.querySelector("#progress").onsubmit = async (e) => {
        e.preventDefault();
        const f = e.currentTarget;
        try {
          await request(`/api/ocorrencias/${id}/andamentos`, {
            method: "POST",
            body: {
              versao: o.versao,
              andamento: f.elements.andamento.value,
              descricao: f.elements.descricao.value,
            },
          });
          await load();
        } catch (error) {
          alertView(
            error.status === 409
              ? "Outro servidor alterou este registro. Recarregue para revisar antes de salvar."
              : error.message,
          );
        }
      };
      const repasseForm = document.querySelector("#repasse");
      if (repasseForm) {
        repasseForm.onsubmit = async (e) => {
          e.preventDefault();
          const f = e.currentTarget;
          try {
            await request(`/api/ocorrencias/${id}/repasses`, {
              method: "POST",
              body: {
                instituicao: f.elements.instituicao.value,
                finalidade: f.elements.finalidade.value,
                versao: o.versao,
              },
            });
            f.reset();
            await load();
          } catch (error) {
            alertView(
              error.status === 409
                ? "Outro servidor alterou este registro. Recarregue para revisar antes de salvar."
                : error.code === "CONTACT_UNAVAILABLE"
                  ? "Esta ocorrência não possui contato para repasse."
                  : error.code === "PERSONAL_DATA_IN_FREE_TEXT"
                    ? "Não copie dados pessoais para instituição ou finalidade."
                    : error.message,
            );
          }
        };
      }
    } catch (error) {
      document.querySelector("#detail").textContent = error.message;
    }
  };
  await load();
}

async function maps(app, header, footer, user, page) {
  shell(
    app,
    header,
    footer,
    page,
    title("Mapa de calor") +
      `<form class="panel filter-form" id="map-form">${opts("modo", "Camada", [
        ["ataques", "Ataques"],
        ["avistamentos", "Avistamentos"],
        ["ambos", "Ambos"],
      ])}<label>Início<input type="date" name="inicio"></label><label>Fim<input type="date" name="fim"></label><button class="primary">Aplicar</button></form><div id="map-result" role="status"></div><div id="heat-map" class="map" role="group" aria-label="Mapa de calor das ocorrências em Canoinhas"></div><div class="heat-legend"><span>Menor concentração</span><span class="heat-ramp" aria-hidden="true"></span><span>Maior concentração</span></div><p class="muted">Manchas mais fortes indicam mais relatos próximos. Cada relato tem o mesmo peso.</p>`,
    user,
  );
  const map = makeMap(document.querySelector("#heat-map"));
  document.querySelector('#heat-map').insertAdjacentHTML('afterend', '<p id="territory-status" class="map-credit" role="status">Limite e bairros: <a href="https://canoinhas.geo.ciga.sc.gov.br/externo">CigaGEO Canoinhas</a>.</p><p class="map-credit">O mapa-base carrega automaticamente. O OpenStreetMap recebe seu IP, a origem deste site e a área visualizada.</p>');
  const territory = await getTerritory().catch(() => null);
  if (territory) map.setTerritory(territory);
  else document.querySelector('#territory-status').textContent =
    'O contorno municipal está indisponível. Os relatos ainda podem ser visualizados.';
  document.querySelector('#map-form button').insertAdjacentHTML('beforebegin', opts('bairro', 'Bairro', bairroOptions(territory)) + opts('bairro_estado', 'Situação do bairro', bairroStateOptions));
  const load = async () => {
    const f = Object.fromEntries(
        new FormData(document.querySelector("#map-form")),
      ),
      params = new URLSearchParams(Object.entries(f).filter(([, v]) => v));
    try {
      const data = await request("/api/mapa-calor?" + params);
      map.setPoints(data.pontos.map((p) => ({ ...p, heat: true })));
      document.querySelector("#map-result").textContent =
        `${data.total} ${data.total === 1 ? "ocorrência representada" : "ocorrências representadas"} na camada ${f.modo}, ${f.bairro ? bairroName(territory, f.bairro) : 'todos os bairros'}${f.bairro_estado ? `, ${bairroStateName(f.bairro_estado)}` : ''}, período ${f.inicio || "início"} a ${f.fim || "hoje"}.`;
    } catch (error) {
      document.querySelector("#map-result").textContent = error.message;
    }
  };
  document.querySelector("#map-form").onsubmit = (e) => {
    e.preventDefault();
    load();
  };
  await load();
}

async function reports(app, header, footer, user, page) {
  const territory = await getTerritory().catch(() => null);
  shell(
    app,
    header,
    footer,
    page,
    title("Relatórios") +
      filters(territory) +
      `<section aria-label="Prévia dos relatórios"><h2>Análises do período</h2><div id="report-preview" role="status">Carregando análises…</div></section>` +
      `<section class="panel" id="report-next"><h2>Próxima etapa</h2><p id="report-ready" role="status">Aguarde a análise do período.</p><button type="button" class="primary" id="open-report-selection" disabled>Gerar relatório</button></section>` +
      `<section class="panel" id="report-selection" hidden><h2 id="report-selection-title" tabindex="-1">Conteúdo do PDF</h2><p id="report-applied-filters"></p><p>Escolha o que incluir. Todos os itens começam desmarcados.</p><form id="report-form"><div class="report-selection-actions"><button type="button" class="secondary" id="select-report-all">Selecionar tudo, exceto dados pessoais</button><button type="button" class="secondary" id="clear-report">Limpar seleção</button></div><fieldset class="report-group" id="export-catalog"><legend>Conteúdo do relatório</legend><p role="status">Carregando opções de exportação…</p></fieldset><p class="muted">Dados pessoais exigem permissão de exportação. O PDF abrange todos os registros filtrados.</p><p id="report-progress" role="status"></p><div class="report-selection-actions"><button type="button" class="secondary" id="back-to-report">Voltar à análise</button><button class="primary" type="submit">Gerar PDF</button></div></form></section>`,
    user,
  );
  const filterForm = document.querySelector("#filters");
  const analysis = document.querySelector('[aria-label="Prévia dos relatórios"]');
  let previewRequest;
  let appliedFilters;
  const next = document.querySelector("#report-next");
  const selection = document.querySelector("#report-selection");
  const openSelection = document.querySelector("#open-report-selection");
  const ready = document.querySelector("#report-ready");
  const showAnalysis = () => {
    selection.hidden = true;
    filterForm.hidden = false;
    analysis.hidden = false;
    next.hidden = false;
    openSelection.focus();
  };
  openSelection.onclick = () => {
    if (!appliedFilters) return;
    document.querySelector("#report-applied-filters").textContent =
      `Período aplicado: ${appliedFilters.inicio || "início"} a ${appliedFilters.fim || "hoje"}. ` +
      [...filterForm.elements].filter((field) => field.name && !["inicio", "fim"].includes(field.name) && appliedFilters[field.name])
        .map((field) => `${field.labels?.[0]?.firstChild?.textContent?.trim() || field.name}: ${field.selectedOptions?.[0]?.textContent || appliedFilters[field.name]}`).join("; ");
    next.hidden = true;
    filterForm.hidden = true;
    analysis.hidden = true;
    selection.hidden = false;
    document.querySelector("#report-selection-title").focus();
  };
  document.querySelector("#back-to-report").onclick = showAnalysis;
  const updatePreview = async () => {
    previewRequest?.abort();
    const controller = previewRequest = new AbortController();
    const values = Object.fromEntries(new FormData(filterForm));
    const target = document.querySelector("#report-preview");
    appliedFilters = undefined;
    openSelection.disabled = true;
    ready.textContent = "Aguarde a análise do período.";
    selection.hidden = true;
    filterForm.hidden = false;
    analysis.hidden = false;
    next.hidden = false;
    if (values.inicio && values.fim && values.inicio > values.fim) {
      target.innerHTML = '<p class="alert" role="alert">A data inicial deve ser anterior ou igual à final.</p>';
      ready.textContent = "Corrija o período e aplique os filtros novamente.";
      return;
    }
    try {
      const result = await loadReportPreview(values, territory, target, controller.signal);
      if (controller.signal.aborted) return;
      if (!result?.complete) {
        ready.textContent = "A análise está incompleta. Refine os filtros e aplique novamente antes de gerar o relatório.";
        return;
      }
      appliedFilters = {
        ...values,
        inicio: result.period?.inicio || values.inicio,
        fim: result.period?.fim || values.fim,
      };
      ready.textContent = "Análise pronta para este período e filtros.";
      openSelection.disabled = false;
    } catch (error) {
      if (!controller.signal.aborted) {
        target.innerHTML = `<p class="alert" role="alert">Não foi possível carregar as análises: ${esc(error.message)}</p>`;
        ready.textContent = "A análise falhou. Aplique os filtros novamente antes de gerar o relatório.";
      }
    }
  };
  const markFiltersStale = () => {
    previewRequest?.abort();
    appliedFilters = undefined;
    openSelection.disabled = true;
    ready.textContent = "Filtros alterados. Aplique-os para atualizar a análise antes de gerar o relatório.";
    if (!selection.hidden) showAnalysis();
  };
  filterForm.addEventListener("input", markFiltersStale);
  filterForm.addEventListener("change", markFiltersStale);
  document.querySelector("#report-preview").addEventListener("report-incomplete", () => {
    appliedFilters = undefined;
    openSelection.disabled = true;
    ready.textContent = "A análise mudou ou está incompleta. Aplique os filtros novamente antes de gerar o relatório.";
  });
  filterForm.onsubmit = (e) => {
    e.preventDefault();
    updatePreview();
  };
  updatePreview();
  const reportForm = document.querySelector("#report-form");
  const catalogNode = reportForm.querySelector("#export-catalog");
  const DETAIL_FIELDS = [
    ["protocolo", "Protocolo"],
    ["tipo", "Tipo"],
    ["data", "Data"],
    ["local", "Local"],
    ["andamento", "Andamento"],
    ["caracteristicas", "Características"],
    ["animal", "Animal"],
  ];
  let catalog = [];
  const mayPersonal =
    Array.isArray(user.permissoes) && user.permissoes.includes("dados_pessoais_exportar");
  async function loadCatalog() {
    try {
      catalog = await request("/api/exportacao/catalogo");
      renderCatalog();
    } catch (error) {
      catalogNode.innerHTML = `<p class="alert" role="alert">Não foi possível carregar as opções de exportação: ${esc(error.message)}</p>`;
    }
  }
  function allowed(item) {
    return !item.permission || (item.permission === "dados_pessoais_exportar" && mayPersonal);
  }
  function renderCatalog() {
    const may = catalog.filter(allowed);
    const saved = readSavedReportSelection(
      sessionStorage,
      "vigiraiva.report-selection",
      [...may.map((item) => item.id), ...DETAIL_FIELDS.map(([value]) => value)],
    );
    catalogNode.innerHTML = may
      .map(
        (item) =>
          `<label class="report-choice"><input type="checkbox" name="selecao" value="${esc(item.id)}" ${item.id === "campos_basicos" ? 'id="report-fields-parent" aria-controls="report-basic-fields"' : ""} ${saved.includes(item.id) ? "checked" : ""}> ${esc(item.label)}</label>` +
          (item.id === "campos_basicos"
            ? `<div class="report-items" id="report-basic-fields" role="group" aria-label="Campos básicos" style="margin-top:var(--space-xs);">${DETAIL_FIELDS.map(
                ([value, label]) =>
                  `<label class="report-choice"><input type="checkbox" name="campo" value="${esc(value)}" ${saved.includes(value) ? "checked" : ""}> ${esc(label)}</label>`,
              ).join("")}</div>`
            : ""),
      )
      .join("");
    const parent = reportForm.querySelector('[name="selecao"][value="campos_basicos"]');
    if (parent) syncBasicFieldsParent(parent, [...reportForm.querySelectorAll('[name="campo"]')]);
  }
  loadCatalog();
  reportForm.onchange = (event) => {
    const parent = reportForm.querySelector('[name="selecao"][value="campos_basicos"]');
    const children = [...reportForm.querySelectorAll('[name="campo"]')];
    if (event.target === parent) setBasicFields(children, parent.checked);
    if (event.target.name === "campo" && parent) syncBasicFieldsParent(parent, children);
    saveReportSelection(
      sessionStorage,
      "vigiraiva.report-selection",
      [...reportForm.querySelectorAll('input[type="checkbox"]')],
    );
  };
  reportForm.querySelector("#select-report-all").onclick = () => {
    selectAllReportItems([...reportForm.querySelectorAll('input[type="checkbox"]')]);
    const parent = reportForm.querySelector('[name="selecao"][value="campos_basicos"]');
    if (parent) syncBasicFieldsParent(parent, [...reportForm.querySelectorAll('[name="campo"]')]);
    reportForm.dispatchEvent(new Event("change"));
  };
  reportForm.querySelector("#clear-report").onclick = () => {
    clearReportItems([...reportForm.querySelectorAll('input[type="checkbox"]')]);
    const parent = reportForm.querySelector('[name="selecao"][value="campos_basicos"]');
    if (parent) syncBasicFieldsParent(parent, [...reportForm.querySelectorAll('[name="campo"]')]);
    reportForm.dispatchEvent(new Event("change"));
  };
  document.querySelector("#report-form").onsubmit = async (e) => {
    e.preventDefault();
    const f = e.currentTarget;
    const selecao = [...f.querySelectorAll('[name="selecao"]:checked')].map((x) => x.value);
    const campos =
      selecao.includes("campos_basicos")
        ? [...f.querySelectorAll('[name="campo"]:checked')].map((x) => x.value)
        : undefined;
    clearPersonalSelection([...f.querySelectorAll('input[type="checkbox"]')]);
    if (!selecao.length) {
      alertView("Escolha pelo menos um item para o PDF.");
      return;
    }
    if (!appliedFilters) {
      alertView("Aplique os filtros e aguarde a análise antes de gerar o PDF.");
      showAnalysis();
      return;
    }
    const body = { selecao, filtros: { ...appliedFilters }, ...(campos ? { campos } : {}) };
    const button = f.querySelector('button[type="submit"]');
    const progress = f.querySelector("#report-progress");
    button.disabled = true;
    progress.textContent = "Gerando PDF…";
    try {
      const blob = await request("/api/relatorios", { method: "POST", body });
      const url = URL.createObjectURL(blob),
        link = document.createElement("a");
      link.href = url;
      link.download = "vigiraiva-relatorio.pdf";
      link.click();
      setTimeout(() => URL.revokeObjectURL(url), 60000);
      progress.textContent = "PDF pronto para baixar.";
    } catch (error) {
      progress.textContent = "Falha ao gerar o PDF. Revise as escolhas e tente novamente.";
      alertView(error.message);
    } finally {
      button.disabled = false;
    }
  };
  document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    if (!selection.hidden) {
      event.preventDefault();
      showAnalysis();
    }
  });
}
