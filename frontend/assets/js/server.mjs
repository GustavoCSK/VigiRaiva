import { request, session, login, logout } from "./api.mjs";
import { filtersFromForm, reportRequest } from "./server-rules.mjs";
import { makeMap } from "./map.mjs";

const base = "/pages/servidor/";
let territoryPromise;
const getTerritory = () => (territoryPromise ||= request('/api/territorio'));
const pages = {
  painel: "Painel",
  ocorrencias: "Ocorrências",
  animais: "Animais",
  mapas: "Mapas",
  relatorios: "Relatórios",
};
const esc = (value) =>
  String(value ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
const date = (value) =>
  value
    ? new Intl.DateTimeFormat("pt-BR", {
        timeZone: "America/Sao_Paulo",
        dateStyle: "short",
        timeStyle: "short",
      }).format(new Date(value))
    : "Não informado";
const known = (value) =>
  value === null || value === undefined
    ? "Não informado"
    : value === 1 || value === true
      ? "Sim"
      : value === 0 || value === false
        ? "Não"
        : String(value);
const opts = (name, label, options, value = "") =>
  `<label>${label}<select name="${name}">${options.map(([v, t]) => `<option value="${esc(v)}" ${String(value) === String(v) ? "selected" : ""}>${esc(t)}</option>`).join("")}</select></label>`;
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
const yesNo = [
  ["", "Não informado"],
  ["1", "Sim"],
  ["0", "Não"],
];
const title = (text, link = "") =>
  `<div class="page-heading"><h1>${text}</h1>${link}</div>`;
const baseFilters = () =>
  `<form id="filters" class="panel filter-form"><label>Data inicial<input type="date" name="inicio"></label><label>Data final<input type="date" name="fim"></label>${opts(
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
  ["", "Todos"],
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
function shell(app, header, footer, page, content) {
  app.innerHTML = `${header(true)}<div class="shell server-layout"><nav class="side-nav" aria-label="Navegação dos servidores">${Object.entries(
    pages,
  )
    .map(
      ([key, name]) =>
        `<a href="${base + key}.html" ${key === page ? 'aria-current="page"' : ""}>${name}</a>`,
    )
    .join(
      "",
    )}<a href="#" id="logout">Sair</a></nav><main id="main" class="server-main">${content}</main></div>${footer}`;
  document.querySelector("#logout").onclick = async (e) => {
    e.preventDefault();
    try {
      await logout();
      location.href = base + "login.html";
    } catch (error) {
      alertView(error.message);
    }
  };
}
function alertView(message) {
  let node = document.querySelector("#view-alert");
  if (!node) {
    node = document.createElement("div");
    node.id = "view-alert";
    node.className = "alert";
    node.setAttribute("role", "alert");
    document.querySelector("#main").prepend(node);
  }
  node.textContent = message;
  node.scrollIntoView({ block: "center" });
}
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
    animais: animals,
    mapas: maps,
    relatorios: reports,
  };
  await (views[page] || dashboard)(app, header, footer, user, page);
}
function loginView(app, header, footer) {
  app.innerHTML = `${header(true)}<main id="main" class="shell"><div class="login-wrap panel"><h1>Acesso dos servidores</h1><p>Entre com sua conta de trabalho.</p><form id="login"><label>Usuário<input name="usuario" autocomplete="username" required></label><label>Senha<input name="senha" type="password" autocomplete="current-password" required></label><div id="login-error" role="alert"></div><button class="primary">Entrar</button></form></div></main>${footer}`;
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
  const month = new Intl.DateTimeFormat("sv-SE", {
    timeZone: "America/Sao_Paulo",
    year: "numeric",
    month: "2-digit",
  }).format(new Date());
  shell(
    app,
    header,
    footer,
    page,
    title("Painel mensal") +
      `<form class="panel" id="month-form"><label>Mês <input type="month" name="mes" value="${month}"></label><button class="secondary">Atualizar</button></form><div id="metrics" aria-live="polite">Carregando indicadores…</div>`,
  );
  const load = async () => {
    try {
      const data = await request(
        "/api/indicadores?mes=" +
          encodeURIComponent(document.querySelector("[name=mes]").value),
      );
      document.querySelector("#metrics").innerHTML = `<div class="stats">${[
        ["total", "Total"],
        ["ataques", "Ataques"],
        ["mordeduras", "Mordeduras"],
        ["avistamentos", "Avistamentos"],
        ["outros_contatos", "Outros contatos"],
        ["nao_lidas", "Não lidas (todos os meses)"],
      ]
        .map(
          ([key, label]) =>
            `<div class="stat"><span>${label}</span><strong>${Number(data[key]) || 0}</strong>${key === "nao_lidas" ? `<a href="${base}ocorrencias.html?lida=0">Ver registros</a>` : ""}</div>`,
        )
        .join("")}</div>`;
    } catch (error) {
      document.querySelector("#metrics").textContent = error.message;
    }
  };
  document.querySelector("#month-form").onsubmit = (e) => {
    e.preventDefault();
    load();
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
  );
  if (!/^\d+$/.test(id || "")) {
    document.querySelector("#detail").textContent = "Ocorrência não informada.";
    return;
  }
  const load = async () => {
    try {
      const [data, territory] = await Promise.all([
        request("/api/ocorrencias/" + id),
        getTerritory().catch(() => null),
      ]),
        o = data.ocorrencia;
      if (!o.lida) {
        await request(`/api/ocorrencias/${id}/leitura`, { method: "POST" });
        o.lida = true;
      }
      const injuries = [
        "profundo",
        "corte",
        "lacerado",
        "arranhao",
        "lambedura",
        "perfurante",
      ];
      document.querySelector("#detail").innerHTML =
        `<section class="panel"><h2>${esc(o.protocolo)}</h2><dl class="detail-grid"><div><dt>Tipo recebido</dt><dd>${esc(o.tipo)}</dd></div><div><dt>Enviado em</dt><dd>${date(o.enviada_em)}</dd></div><div><dt>Andamento</dt><dd>${esc(o.andamento)}</dd></div><div><dt>Leitura global</dt><dd>${o.lida ? "Lida" : "Não lida"}</dd></div><div><dt>Animal</dt><dd><a href="${base}animais.html?id=${Number(o.animal_id)}">${esc(o.animal_codigo)}</a></dd></div><div><dt>Local</dt><dd>${esc(o.latitude)}, ${esc(o.longitude)} (${esc(o.origem_localizacao)})</dd></div><div><dt>Porte / saúde</dt><dd>${esc(o.porte)} / ${esc(o.saude)}</dd></div><div><dt>Agressivo / em grupo</dt><dd>${known(o.agressivo)} / ${known(o.em_grupo)} ${o.quantidade_grupo ? `(${Number(o.quantidade_grupo)} cães)` : ""}</dd></div></dl><h3>Fotos</h3><div class="gallery">${o.fotos?.length ? o.fotos.map((f) => `<img src="${esc(f.url)}" alt="Foto ${Number(f.sequencia)} da ocorrência">`).join("") : "Sem fotos"}</div>${user.permissoes?.includes("dados_pessoais") && o.tipo === "mordedura" ? `<h3>Contato informado</h3><p>Nome: ${esc(o.nome || "Não informado")} · Telefone: ${esc(o.telefone || "Não informado")} · CPF: ${esc(o.cpf || "Não informado")}</p>` : ""}</section><section class="panel"><h2>Complementar classificação</h2><form id="classification" class="filter-form">${opts(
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
        )}<fieldset><legend>Características da lesão</legend><div class="check-list">${injuries.map((i) => `<label><input type="checkbox" name="lesoes" value="${i}" ${o.lesoes?.includes(i) ? "checked" : ""}> ${i}</label>`).join("")}</div></fieldset><button class="primary">Salvar classificação</button></form></section><section class="panel"><h2>Andamento</h2><form id="progress" class="filter-form">${opts(
          "andamento",
          "Estado",
          [
            ["pendente", "Pendente"],
            ["concluido", "Concluído"],
          ],
          o.andamento,
        )}<label>Descrição opcional<textarea name="descricao"></textarea></label><button class="primary">Salvar andamento</button></form><h3>Histórico</h3><ul>${(data.historico_andamentos || []).map((h) => `<li>${date(h.criado_em || h.data)} · ${esc(h.andamento_anterior || "")} → ${esc(h.andamento_novo || "")} ${esc(h.descricao || "")}</li>`).join("") || "<li>Sem alterações.</li>"}</ul></section>`;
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
    } catch (error) {
      document.querySelector("#detail").textContent = error.message;
    }
  };
  await load();
}

async function animals(app, header, footer, user, page) {
  const id = new URLSearchParams(location.search).get("id");
  shell(
    app,
    header,
    footer,
    page,
    title(
      id ? "Cadastro do animal" : "Animais",
      id ? `<a href="${base}animais.html">Voltar à lista</a>` : "",
    ) + `<div id="animals">Carregando…</div>`,
  );
  if (id) {
    try {
      const result = await request("/api/animais/" + encodeURIComponent(id)),
        a = result.animal;
      document.querySelector("#animals").innerHTML =
        `<section class="panel"><h2>${esc(a.codigo)}</h2><p>Situação: ${esc(a.situacao)}</p><form id="animal-form" class="filter-form">${opts("houve_ataque", "Já houve ataque", yesNo, a.houve_ataque ?? "")}${opts("vacinado", "Vacinado", yesNo, a.vacinado ?? "")}${opts(
          "castrado",
          "Castrado",
          [
            ["", "Não informado"],
            ["sim", "Sim"],
            ["nao", "Não"],
            ["em_andamento", "Em andamento"],
          ],
          a.castrado ?? "",
        )}<button class="primary">Salvar animal</button></form></section><section class="panel"><h2>Ocorrências vinculadas</h2><ul>${(result.ocorrencias || []).map((o) => `<li><a href="${base}detalhe.html?id=${Number(o.id)}">${esc(o.protocolo)}</a></li>`).join("") || "<li>Nenhuma ocorrência.</li>"}</ul></section>`;
      document.querySelector("#animal-form").onsubmit = async (e) => {
        e.preventDefault();
        const f = e.currentTarget,
          v = Object.fromEntries(new FormData(f));
        try {
          const out = await request("/api/animais/" + id, {
            method: "PATCH",
            body: {
              versao: a.versao,
              houve_ataque:
                v.houve_ataque === "" ? null : Number(v.houve_ataque),
              vacinado: v.vacinado === "" ? null : Number(v.vacinado),
              castrado: v.castrado || null,
            },
          });
          if (out.divergencia_ataque)
            alertView(
              "A avaliação de ataque diverge de uma mordedura vinculada. Revise o cadastro.",
            );
          else location.reload();
        } catch (error) {
          alertView(error.message);
        }
      };
    } catch (error) {
      document.querySelector("#animals").textContent = error.message;
    }
    return;
  }
  let all = [];
  try {
    const data = await request("/api/animais?pagina=1&limite=100");
    all = data.items;
    for (let p = 2; p <= Math.ceil(data.total / 100); p++) {
      const extra = await request("/api/animais?pagina=" + p + "&limite=100");
      all.push(...extra.items);
    }
    document.querySelector("#animals").innerHTML =
      `<div class="table-wrap"><table class="data-table"><thead><tr><th>Animal</th><th>Situação</th><th>Já houve ataque</th><th>Vacinado</th><th>Castrado</th><th>Selecionar</th></tr></thead><tbody>${all.map((a) => `<tr><td><a href="${base}animais.html?id=${Number(a.id)}">${esc(a.codigo)}</a></td><td>${esc(a.situacao)}</td><td>${known(a.houve_ataque)}</td><td>${known(a.vacinado)}</td><td>${known(a.castrado)}</td><td><input type="checkbox" class="merge-choice" value="${Number(a.id)}" aria-label="Selecionar ${esc(a.codigo)}"></td></tr>`).join("")}</tbody></table></div><p>${data.total} animais no total. </p><section class="panel"><h2>Unificar cadastros</h2><p>Selecione dois ou mais animais, escolha qual código manter e resolva os dados conflitantes. Os relatos originais serão preservados.</p><form id="merge-form" class="filter-form"><label>Código a manter<select name="manter_id" id="keep"><option value="">Selecione animais acima</option></select></label>${opts("houve_ataque", "Já houve ataque", yesNo)}${opts("vacinado", "Vacinado", yesNo)}${opts(
        "castrado",
        "Castrado",
        [
          ["", "Não informado"],
          ["sim", "Sim"],
          ["nao", "Não"],
          ["em_andamento", "Em andamento"],
        ],
      )}<button class="primary">Unificar animais</button></form></section>`;
    const update = () => {
      const ids = [...document.querySelectorAll(".merge-choice:checked")].map(
        (x) => Number(x.value),
      );
      document.querySelector("#keep").innerHTML =
        '<option value="">Selecione</option>' +
        all
          .filter((a) => ids.includes(Number(a.id)))
          .map(
            (a) => `<option value="${Number(a.id)}">${esc(a.codigo)}</option>`,
          )
          .join("");
    };
    document
      .querySelectorAll(".merge-choice")
      .forEach((x) => (x.onchange = update));
    document.querySelector("#merge-form").onsubmit = async (e) => {
      e.preventDefault();
      const f = e.currentTarget,
        ids = [...document.querySelectorAll(".merge-choice:checked")].map((x) =>
          Number(x.value),
        ),
        keep = Number(f.elements.manter_id.value);
      if (ids.length < 2 || !ids.includes(keep)) {
        alertView(
          "Selecione pelo menos dois animais e escolha o código que será mantido.",
        );
        return;
      }
      const values = Object.fromEntries(new FormData(f)),
        versions = {};
      for (const a of all.filter((a) => ids.includes(Number(a.id))))
        versions[a.id] = a.versao;
      const body = {
        manter_id: keep,
        mesclar_ids: ids.filter((x) => x !== keep),
        versoes: versions,
        resolucao: {
          houve_ataque:
            values.houve_ataque === "" ? null : Number(values.houve_ataque),
          vacinado: values.vacinado === "" ? null : Number(values.vacinado),
          castrado: values.castrado || null,
        },
      };
      if (
        !confirm(
          "Unificar os animais selecionados? Os vínculos serão transferidos para o código mantido.",
        )
      )
        return;
      try {
        await request("/api/animais/unificacoes", { method: "POST", body });
        location.href = base + "animais.html?id=" + keep;
      } catch (error) {
        alertView(error.message);
      }
    };
  } catch (error) {
    document.querySelector("#animals").textContent = error.message;
  }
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
      ])}<label>Início<input type="date" name="inicio"></label><label>Fim<input type="date" name="fim"></label><button class="primary">Aplicar</button></form><div id="map-result" role="status"></div><div id="heat-map" class="map" role="img" aria-label="Mapa de calor das ocorrências em Canoinhas"></div><div class="heat-legend"><span>Menor concentração</span><span class="heat-ramp" aria-hidden="true"></span><span>Maior concentração</span></div><p class="muted">Manchas mais fortes indicam mais relatos próximos. Cada relato tem o mesmo peso.</p>`,
  );
  const map = makeMap(document.querySelector("#heat-map"));
  document.querySelector('#heat-map').insertAdjacentHTML('afterend', '<p id="territory-status" class="map-credit" role="status">Limite e bairros: <a href="https://canoinhas.geo.ciga.sc.gov.br/externo">CigaGEO Canoinhas</a>.</p><div class="map-tiles-control"><p>Mapa-base opcional: se ativar, o OpenStreetMap receberá seu IP, a origem deste site e a área visualizada. O mapa e os filtros funcionam sem essa opção.</p><button type="button" id="enable-tiles" class="secondary">Ativar mapa-base OpenStreetMap</button> <button type="button" id="keep-map-local" class="secondary">Continuar sem mapa-base</button><p id="tiles-status" class="map-credit" role="status"></p></div>');
  document.querySelector('#enable-tiles').onclick = (event) => {
    map.enableBaseMap();
    event.currentTarget.disabled = true;
    document.querySelector('#keep-map-local').hidden = true;
    document.querySelector('#tiles-status').innerHTML = 'Mapa-base ativo nesta página. © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>.';
  };
  document.querySelector('#keep-map-local').onclick = () => {
    document.querySelector('#tiles-status').textContent = 'Mapa-base externo não ativado. Os filtros e o mapa continuam disponíveis.';
  };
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
      `<section class="panel"><h2>Conteúdo do PDF</h2><form id="report-form"><fieldset><legend>Campos</legend><div class="check-list">${[
        ["protocolo", "Protocolo"],
        ["tipo", "Tipo"],
        ["data", "Data"],
        ["local", "Local"],
        ["andamento", "Andamento"],
        ["caracteristicas", "Características"],
        ["animal", "Animal"],
      ]
        .map(
          ([value, label]) =>
            `<label><input type="checkbox" name="campos" value="${value}" checked> ${label}</label>`,
        )
        .join(
          "",
        )}</div></fieldset><div class="report-options"><label><input type="checkbox" name="incluir_fotos"> Incluir fotos</label><label><input type="checkbox" name="incluir_mapa"> Incluir mapa</label>${user.permissoes?.includes("dados_pessoais") ? '<label><input type="checkbox" name="incluir_dados_pessoais"> Incluir dados pessoais</label>' : ""}</div><p class="muted">Dados pessoais começam desmarcados. O PDF abrange todos os registros filtrados.</p><button class="primary">Gerar PDF</button></form></section>`,
  );
  const filterForm = document.querySelector("#filters");
  filterForm.onsubmit = (e) => {
    e.preventDefault();
    alertView("Filtros definidos. Gere o PDF para aplicar.");
  };
  document.querySelector("#report-form").onsubmit = async (e) => {
    e.preventDefault();
    const f = e.currentTarget,
      campos = [...f.querySelectorAll("[name=campos]:checked")].map(
        (x) => x.value,
      );
    if (!campos.length) {
      alertView("Escolha pelo menos um campo para o PDF.");
      return;
    }
    const options = Object.fromEntries(new FormData(f));
    const body = reportRequest(
      Object.fromEntries(new FormData(filterForm)),
      campos,
      options,
    );
    const button = f.querySelector("button");
    button.disabled = true;
    try {
      const blob = await request("/api/relatorios", { method: "POST", body });
      const url = URL.createObjectURL(blob),
        link = document.createElement("a");
      link.href = url;
      link.download = "vigiraiva-relatorio.pdf";
      link.click();
      setTimeout(() => URL.revokeObjectURL(url), 60000);
    } catch (error) {
      alertView(error.message);
    } finally {
      button.disabled = false;
    }
  };
}
