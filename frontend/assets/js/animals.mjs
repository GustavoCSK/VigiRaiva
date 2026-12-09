import { request } from "./api.mjs";
import {
  base,
  esc,
  opts,
  shell,
  title,
  hasPermission,
  date,
  known,
  alertView,
} from "./server-ui.mjs";
import { animalMatchesFilters, applyAnimalFilters, animalFilterOptions } from "./server-rules.mjs";

const LIMIT = 20;
const STORAGE_KEY = "vigiraiva-packs";

const healthOptions = animalFilterOptions.houve_ataque;
const castradoOptions = animalFilterOptions.castrado;

/* ---------- Matilha (grupo de animais) — persistência apenas no cliente ----------
   O backend v2-test não expõe matilhas. A associação é mantida no sessionStorage
   do navegador, servindo ao gerenciamento visual sem alterar a identidade do
   animal nem vincular ocorrências automaticamente (RN08). ---------- */

function loadPacks() {
  try {
    const raw = sessionStorage.getItem(STORAGE_KEY);
    return raw ? JSON.parse(raw) : {};
  } catch {
    return {};
  }
}

function savePacks(packs) {
  try {
    sessionStorage.setItem(STORAGE_KEY, JSON.stringify(packs));
  } catch {}
}

/** Nome da matilha do animal, ou null. */
export function packOf(animalId) {
  const packs = loadPacks();
  const id = Number(animalId);
  for (const [name, ids] of Object.entries(packs)) {
    if (ids.includes(id)) return name;
  }
  return null;
}

/** Lista de [nome, ids[]] de todas as matilhas. */
export function packsList() {
  return Object.entries(loadPacks());
}

/** Adiciona ou remove o animal de uma matilha. packName vazio remove de todas. */
export function togglePack(animalId, packName) {
  const packs = loadPacks();
  const id = Number(animalId);
  if (!packName) {
    for (const [name, ids] of Object.entries(packs)) {
      const idx = ids.indexOf(id);
      if (idx >= 0) ids.splice(idx, 1);
      if (ids.length === 0) delete packs[name];
    }
    savePacks(packs);
    return;
  }
  // Remove de qualquer matilha anterior antes de adicionar à nova
  for (const [name, ids] of Object.entries(packs)) {
    const idx = ids.indexOf(id);
    if (idx >= 0) {
      ids.splice(idx, 1);
      if (ids.length === 0) delete packs[name];
    }
  }
  if (!packs[packName]) packs[packName] = [];
  if (!packs[packName].includes(id)) packs[packName].push(id);
  savePacks(packs);
}

/* ---------- Helpers de render ---------- */

function animalCard(a, selected, onSelect) {
  const pack = packOf(a.id);
  const checked = selected.includes(Number(a.id)) ? "checked" : "";
  const foto = a.foto_url ? `<img src="${esc(a.foto_url)}" alt="Foto de ${esc(a.codigo)}">` : '<span class="no-photo">Sem foto</span>';
  return `
    <article class="animal-card${selected.includes(Number(a.id)) ? " selected" : ""}">
      <input type="checkbox" class="merge-choice" value="${Number(a.id)}" ${checked} aria-label="Selecionar ${esc(a.codigo)}" onchange="this.dispatchEvent(new Event('change'))">
      <a href="${base}animais.html?id=${Number(a.id)}" class="animal-link">${esc(a.codigo)}</a>
      <div class="animal-foto">${foto}</div>
      <div class="animal-info">
        <div><strong>Situação:</strong> ${esc(a.situacao || "—")}</div>
        <div><strong>Ataque:</strong> ${known(a.houve_ataque)}</div>
        <div><strong>Vacinado:</strong> ${known(a.vacinado)}</div>
        <div><strong>Castrado:</strong> ${known(a.castrado)}</div>
        ${pack ? `<div><strong>Matilha:</strong> ${esc(pack)}</div>` : ""}
      </div>
    </article>
  `;
}

function healthSelect(name, label, value, options) {
  return opts(name, label, options, value);
}

/* ---------- View: lista de animais (com unificação) ---------- */

export async function animalsView(app, header, footer, user, page) {
  const params = new URLSearchParams(location.search);
  const id = params.get("id");
  const mergeMode = params.get("merge") === "1";
  const canManage = hasPermission(user, "unificacao");
  const canCorrect = hasPermission(user, "unificacao_corrigir");

  if (id) {
    await animalDetailView(app, header, footer, user, id);
    return;
  }

  shell(
    app,
    header,
    footer,
    page,
    title(
      "Animais",
      `<a href="${base}painel.html">Voltar ao painel</a>`,
    ) +
      `<div id="view-alert" role="status" tabindex="-1" hidden></div>
      <section class="panel">
        <h2>Cadastro de animais</h2>
        <form id="animal-filters" class="filter-form">
          <label>Código<input name="codigo" placeholder="AN-000001"></label>
          ${opts(
            "situacao",
            "Situação",
            [
              ["", "Todas"],
              ["provisorio", "Provisório"],
              ["consolidado", "Consolidado"],
              ["mesclado", "Mesclado"],
            ],
            "",
          )}
          ${opts("houve_ataque", "Já houve ataque", healthOptions, "")}
          ${opts("vacinado", "Vacinado", healthOptions, "")}
          ${opts("castrado", "Castrado", castradoOptions, "")}
          <button class="primary" type="submit">Aplicar filtros</button>
        </form>
      </section>
      <div id="animals-list" aria-live="polite">Carregando…</div>`,
    user,
  );

  const filterForm = document.querySelector("#animal-filters");
  for (const [key, value] of params)
    if (filterForm.elements[key]) filterForm.elements[key].value = value;

  let all = [];
  try {
    const first = await request("/api/animais?pagina=1&limite=100");
    all = first.items;
    for (let p = 2; p <= Math.ceil(first.total / 100); p++) {
      const extra = await request(`/api/animais?pagina=${p}&limite=100`);
      all.push(...extra.items);
    }
  } catch (error) {
    document.querySelector("#animals-list").textContent = error.message;
    return;
  }

  const listNode = document.querySelector("#animals-list");
  let current = 1;
  const pageSize = LIMIT;

  const render = () => {
    const filters = Object.fromEntries(new FormData(filterForm));
    const filtered = applyAnimalFilters(all, filters);
    const total = filtered.length;
    const pages = Math.ceil(total / pageSize) || 1;
    if (current > pages) current = pages;
    const start = (current - 1) * pageSize;
    const pageItems = filtered.slice(start, start + pageSize);
    const selected = [];

    listNode.innerHTML =
      `<div class="animal-grid" role="list" aria-label="Lista de animais">${pageItems
        .map((a) => animalCard(a, selected, null))
        .join("")}</div>` +
      `<p class="pager-info">${total} animal(es) — página ${current} de ${pages}</p>` +
      `<div class="pager">
        <button id="prev" class="secondary" ${current <= 1 ? "disabled" : ""}>Anterior</button>
        <button id="next" class="secondary" ${current * pageSize >= total ? "disabled" : ""}>Próxima</button>
      </div>`;

    // Rebind checkboxes and pager after render (innerHTML is replaced each time)
    const checkboxes = listNode.querySelectorAll(".merge-choice");
    checkboxes.forEach((cb) => {
      cb.addEventListener("change", () => updateMergePanel());
    });
    document.querySelector("#prev").onclick = () => {
      current--;
      render();
    };
    document.querySelector("#next").onclick = () => {
      current++;
      render();
    };

    updateMergePanel();
  };

  const updateMergePanel = () => {
    const ids = [...listNode.querySelectorAll(".merge-choice:checked")].map(
      (x) => Number(x.value),
    );
    const existing = document.querySelector("#merge-panel");
    if (ids.length < 2 || !canManage) {
      if (existing) existing.remove();
      return;
    }
    if (!existing) {
      const panel = document.createElement("section");
      panel.id = "merge-panel";
      panel.className = "panel";
      panel.innerHTML = mergeFormHTML(ids.length);
      listNode.parentNode.insertBefore(panel, listNode.nextSibling);
    } else {
      existing.querySelector("#merge-selected-count").textContent = ids.length;
    }
    bindMergeForm(ids, all);
  };

  const mergeFormHTML = (count) => `
    <h2>Unificar cadastros</h2>
    <p>Selecionados: <strong id="merge-selected-count">${count}</strong> animais. Escolha qual código manter e resolva os conflitos antes de confirmar.</p>
    <form id="merge-form" class="filter-form">
      <label>Código a manter<select name="manter_id" id="merge-keep"><option value="">Carregando códigos…</option></select></label>
      ${opts("merge_houve_ataque", "Já houve ataque", healthOptions, "")}
      ${opts("merge_vacinado", "Vacinado", healthOptions, "")}
      ${opts("merge_castrado", "Castrado", castradoOptions, "")}
      <label>Matilha do animal mantido<input name="merge_matilha" placeholder="Nome da matilha"></label>
      <div id="merge-preview" aria-live="polite">Prévia dos protocolos ao selecionar os animais.</div>
      <button class="primary" type="submit" id="merge-submit" disabled>Unificar animais</button>
    </form>
    <p class="muted">Ao confirmar, os vínculos das ocorrências serão transferidos para o código mantido. Os relatos originais são preservados.</p>
  `;

  const bindMergeForm = (ids, allAnimals) => {
    const form = document.querySelector("#merge-form");
    if (!form) return;
    const keepSelect = form.querySelector("#merge-keep");
    const submitBtn = form.querySelector("#merge-submit");
    const preview = document.querySelector("#merge-preview");

    keepSelect.innerHTML =
      '<option value="">Selecione o código a manter</option>' +
      allAnimals
        .filter((a) => ids.includes(Number(a.id)))
        .map((a) => `<option value="${Number(a.id)}">${esc(a.codigo)}</option>`)
        .join("");

    keepSelect.addEventListener("change", () => {
      submitBtn.disabled = !keepSelect.value;
      renderMergePreview(ids, allAnimals, preview);
    });

    form.onsubmit = async (e) => {
      e.preventDefault();
      const f = e.currentTarget;
      const keep = Number(f.elements.manter_id.value);
      if (ids.length < 2 || !ids.includes(keep)) {
        alertView("Selecione pelo menos dois animais e escolha o código a manter.");
        return;
      }
      const sources = ids.filter((x) => x !== keep);
      const versions = {};
      for (const a of allAnimals.filter((a) => ids.includes(Number(a.id))))
        versions[a.id] = a.versao;

      // Fetch details for preview (protocolos)
      let details = [];
      try {
        details = await Promise.all(
          [...ids].map((aid) => request(`/api/animais/${aid}`)),
        );
      } catch (error) {
        alertView(error.message);
        return;
      }

      const allProtocols = details.flatMap((d) =>
        (d.ocorrencias || []).map((o) => ({
          protocolo: o.protocolo,
          tipo: o.tipo,
          animalId: d.animal.id,
          animalCodigo: d.animal.codigo,
          foto: o.foto_url || null,
        })),
      );

      const resolucao = {
        houve_ataque:
          f.elements.merge_houve_ataque.value === ""
            ? null
            : Number(f.elements.merge_houve_ataque.value),
        vacinado:
          f.elements.merge_vacinado.value === ""
            ? null
            : Number(f.elements.merge_vacinado.value),
        castrado: f.elements.merge_castrado.value || null,
      };

      const matilha = f.elements.merge_matilha.value.trim();

      const confirmMsg =
        `Unificar os ${ids.length} animais selecionados? Os vínculos serão transferidos para o código mantido. ` +
        `Protocolos envolvidos: ${allProtocols.length}.`;
      if (!confirm(confirmMsg)) return;

      const body = {
        manter_id: keep,
        mesclar_ids: sources,
        versoes: versions,
        resolucao,
      };
      try {
        await request("/api/animais/unificacoes", {
          method: "POST",
          body,
        });
        if (matilha) togglePack(keep, matilha);
        sources.forEach((sid) => togglePack(sid, ""));
        location.href = base + `animais.html?id=${keep}`;
      } catch (error) {
        alertView(error.message);
      }
    };
  };

  async function renderMergePreview(ids, allAnimals, previewNode) {
    if (!previewNode) return;
    const keep = document.querySelector("#merge-keep").value;
    if (!keep) {
      previewNode.textContent = "Selecione o código a manter para ver a prévia.";
      return;
    }
    let details;
    try {
      details = await Promise.all(
        [...ids].map((aid) => request(`/api/animais/${aid}`)),
      );
    } catch (error) {
      previewNode.textContent = "Não foi possível carregar os protocolos.";
      return;
    }

    const keepAnimal = details.find((d) => Number(d.animal.id) === Number(keep));
    const sources = details.filter((d) => Number(d.animal.id) !== Number(keep));

    const keepProtocols = (keepAnimal?.ocorrencias || []).map((o) => ({
      protocolo: o.protocolo,
      tipo: o.tipo,
      foto: o.foto_url || null,
      animal: keepAnimal.animal.codigo,
    }));
    const sourceProtocols = sources.flatMap((d) =>
      (d.ocorrencias || []).map((o) => ({
        protocolo: o.protocolo,
        tipo: o.tipo,
        foto: o.foto_url || null,
        animal: d.animal.codigo,
      })),
    );

    const totalProtocols = keepProtocols.length + sourceProtocols.length;
    const fotoSem = sourceProtocols.filter((p) => !p.foto).length + keepProtocols.filter((p) => !p.foto).length;

    previewNode.innerHTML = `
      <h3>Prévia de unificação (${totalProtocols} protocolo(s))</h3>
      <p><strong>Mantido:</strong> ${esc(keepAnimal?.animal.codigo || "—")} — ${keepProtocols.length} protocolo(s)</p>
      <ul>${keepProtocols.map((p) => `<li>${esc(p.protocolo)} · ${esc(p.tipo)} · ${p.foto ? "com foto" : "sem foto"}</li>`).join("")}</ul>
      <p><strong>Transferidos:</strong> ${sources.map((d) => esc(d.animal.codigo)).join(", ")} — ${sourceProtocols.length} protocolo(s)</p>
      <ul>${sourceProtocols.map((p) => `<li>${esc(p.protocolo)} · ${esc(p.tipo)} (${esc(p.animal)}) · ${p.foto ? "com foto" : "sem foto"}</li>`).join("")}</ul>
      <p class="muted">${fotoSem} protocolo(s) sem foto.</p>
      <h4>Conflitos de saúde</h4>
      <p>Resolva abaixo os valores que serão aplicados ao animal mantido.</p>
    `;
  }

  filterForm.onsubmit = (e) => {
    e.preventDefault();
    current = 1;
    render();
  };

  await render();
}

/* ---------- View: detalhe do animal ---------- */

export async function animalDetailView(app, header, footer, user, id) {
  if (!/^\d+$/.test(id || "")) {
    shell(
      app,
      header,
      footer,
      "animais",
      title("Animal não encontrado", `<a href="${base}animais.html">Voltar à lista</a>`) +
        '<p id="view-alert" role="alert">Informe um código de animal válido.</p>',
      user,
    );
    return;
  }

  shell(
    app,
    header,
    footer,
    "animais",
    title(
      "Detalhe do animal",
      `<a href="${base}animais.html">Voltar à lista</a>`,
    ) +
      `<div id="view-alert" role="status" tabindex="-1" hidden></div>
      <div id="animal-detail">Carregando…</div>`,
    user,
  );

  const detailNode = document.querySelector("#animal-detail");
  let animal;
  let ocorrencias;
  let versao;

  try {
    const result = await request(`/api/animais/${encodeURIComponent(id)}`);
    animal = result.animal;
    ocorrencias = result.ocorrencias || [];
    versao = animal.versao;
  } catch (error) {
    detailNode.textContent = error.message;
    return;
  }

  const canEditHealth = hasPermission(user, "unificacao") || hasPermission(user, "atendimento");
  const canCorrect = hasPermission(user, "unificacao_corrigir");
  const pack = packOf(animal.id);

  detailNode.innerHTML =
    `<section class="panel">
      <h2>${esc(animal.codigo)}</h2>
      <dl class="detail-grid">
        <div><dt>Código</dt><dd>${esc(animal.codigo)}</dd></div>
        <div><dt>Situação</dt><dd>${esc(animal.situacao || "—")}</dd></div>
        <div><dt>Versão</dt><dd>${Number(versao)}</dd></div>
        <div><dt>Já houve ataque</dt><dd>${known(animal.houve_ataque)}</dd></div>
        <div><dt>Vacinado</dt><dd>${known(animal.vacinado)}</dd></div>
        <div><dt>Castrado</dt><dd>${known(animal.castrado)}</dd></div>
        ${pack ? `<div><dt>Matilha</dt><dd>${esc(pack)}</dd></div>` : ""}
      </dl>
    </section>
    <section class="panel">
      <h2>Ocorrências vinculadas</h2>
      <ul>
        ${ocorrencias
          .map(
            (o) =>
              `<li><a href="${base}detalhe.html?id=${Number(o.id)}">${esc(o.protocolo)}</a> · ${esc(o.tipo)} · ${date(o.enviada_em)}</li>`,
          )
          .join("") || "<li>Nenhuma ocorrência vinculada.</li>"
      }
    </section>
    <section class="panel" id="saude-section">
      <h2>Saúde</h2>
      <form id="animal-health-form" class="filter-form">
        ${healthSelect("houve_ataque", "Já houve ataque", animal.houve_ataque ?? "", healthOptions)}
        ${healthSelect("vacinado", "Vacinado", animal.vacinado ?? "", healthOptions)}
        ${opts("castrado", "Castrado", castradoOptions, animal.castrado || "")}
        <button class="primary" type="submit" ${!canEditHealth ? "disabled" : ""}>Salvar animal</button>
      </form>
      ${!canEditHealth ? '<p class="muted">Edição de saúde restrita a agente, gestor e administrador.</p>' : ""}
    </section>
    <section class="panel" id="matilha-section">
      <h2>Matilha</h2>
      <div id="matilha-members">
        ${pack
          ? `<p>Este animal está na matilha <strong>${esc(pack)}</strong>.</p>
             <form id="matilha-leave-form"><button class="secondary" type="submit">Sair da matilha</button></form>`
          : `<form id="matilha-join-form"><label>Entrar em matilha<input name="matilha" required></label><button class="secondary" type="submit">Entrar</button></form>`
        }
      </div>
      ${!canCorrect ? '<p class="muted">Gerenciamento de matilhas restrito a gestor e administrador.</p>' : ""}
    </section>`;

  // Health form
  const healthForm = document.querySelector("#animal-health-form");
  if (healthForm && canEditHealth) {
    healthForm.onsubmit = async (e) => {
      e.preventDefault();
      const f = e.currentTarget;
      const v = Object.fromEntries(new FormData(f));
      try {
        await request(`/api/animais/${id}`, {
          method: "PATCH",
          body: {
            versao,
            houve_ataque: v.houve_ataque === "" ? null : Number(v.houve_ataque),
            vacinado: v.vacinado === "" ? null : Number(v.vacinado),
            castrado: v.castrado || null,
          },
        });
        alertView("Dados do animal atualizados.", true);
        location.reload();
      } catch (error) {
        alertView(error.message);
      }
    };
  }

  // Matilha forms
  const leaveForm = document.querySelector("#matilha-leave-form");
  if (leaveForm) {
    leaveForm.onsubmit = (e) => {
      e.preventDefault();
      togglePack(animal.id, "");
      alertView("Animal removido da matilha.", true);
      location.reload();
    };
  }
  const joinForm = document.querySelector("#matilha-join-form");
  if (joinForm && canCorrect) {
    joinForm.onsubmit = (e) => {
      e.preventDefault();
      const f = e.currentTarget;
      togglePack(animal.id, f.elements.matilha.value.trim());
      alertView("Animal adicionado à matilha.", true);
      location.reload();
    };
  }
}

/* ---------- View: unificação dedicada (?merge=1) ---------- */

export async function mergeView(app, header, footer, user) {
  const canManage = hasPermission(user, "unificacao");
  shell(
    app,
    header,
    footer,
    "animais",
    title(
      "Unificação de animais",
      `<a href="${base}animais.html">Voltar à lista</a>`,
    ) +
      `<div id="view-alert" role="status" tabindex="-1" hidden></div>
      <section class="panel">
        <h2>Selecionar animais para unificar</h2>
        <p>Escolha dois ou mais cadastros que referem ao mesmo cão.</p>
        <div id="merge-list" aria-live="polite">Carregando…</div>
      </section>`,
    user,
  );

  let all = [];
  try {
    const first = await request("/api/animais?pagina=1&limite=100");
    all = first.items;
    for (let p = 2; p <= Math.ceil(first.total / 100); p++) {
      const extra = await request(`/api/animais?pagina=${p}&limite=100`);
      all.push(...extra.items);
    }
  } catch (error) {
    document.querySelector("#merge-list").textContent = error.message;
    return;
  }

  const listNode = document.querySelector("#merge-list");
  listNode.innerHTML =
    `<div class="animal-grid" role="list">${all
      .map((a) => animalCard(a, [], null))
      .join("")}</div>`;

  const checkboxes = listNode.querySelectorAll(".merge-choice");
  checkboxes.forEach((cb) => {
    cb.addEventListener("change", () => {
      const ids = [...listNode.querySelectorAll(".merge-choice:checked")].map(
        (x) => Number(x.value),
      );
      const panel = document.querySelector("#merge-confirm-panel");
      if (ids.length >= 2 && canManage) {
        if (!panel) {
          const p = document.createElement("section");
          p.id = "merge-confirm-panel";
          p.className = "panel";
          p.innerHTML = mergeFormHTML(ids.length);
          listNode.parentNode.insertBefore(p, listNode.nextSibling);
          bindMergeForm(ids, all, p);
        } else {
          panel.querySelector("#merge-selected-count").textContent = ids.length;
          bindMergeForm(ids, all, panel);
        }
      } else if (panel) {
        panel.remove();
      }
    });
  });
}

function mergeFormHTML(count) {
  return `
    <h2>Unificar cadastros</h2>
    <p>Selecionados: <strong id="merge-selected-count">${count}</strong> animais.</p>
    <form id="merge-form" class="filter-form">
      <label>Código a manter<select name="manter_id" id="merge-keep"><option value="">Carregando códigos…</option></select></label>
      ${opts("merge_houve_ataque", "Já houve ataque", healthOptions, "")}
      ${opts("merge_vacinado", "Vacinado", healthOptions, "")}
      ${opts("merge_castrado", "Castrado", castradoOptions, "")}
      <label>Matilha do animal mantido<input name="merge_matilha" placeholder="Nome da matilha"></label>
      <div id="merge-preview" aria-live="polite">Prévia dos protocolos ao selecionar o código a manter.</div>
      <button class="primary" type="submit" id="merge-submit" disabled>Unificar animais</button>
    </form>
    <p class="muted">Os vínculos das ocorrências serão transferidos para o código mantido. Os relatos originais são preservados.</p>
  `;
}

function bindMergeForm(ids, allAnimals, panelNode) {
  const form = panelNode.querySelector("#merge-form");
  if (!form) return;
  const keepSelect = form.querySelector("#merge-keep");
  const submitBtn = form.querySelector("#merge-submit");
  const preview = panelNode.querySelector("#merge-preview");

  keepSelect.innerHTML =
    '<option value="">Selecione o código a manter</option>' +
    allAnimals
      .filter((a) => ids.includes(Number(a.id)))
      .map((a) => `<option value="${Number(a.id)}">${esc(a.codigo)}</option>`)
      .join("");

  keepSelect.addEventListener("change", () => {
    submitBtn.disabled = !keepSelect.value;
    renderMergePreview(ids, allAnimals, preview);
  });

  form.onsubmit = async (e) => {
    e.preventDefault();
    const f = e.currentTarget;
    const keep = Number(f.elements.manter_id.value);
    if (ids.length < 2 || !ids.includes(keep)) {
      alertView("Selecione pelo menos dois animais e escolha o código a manter.");
      return;
    }
    const sources = ids.filter((x) => x !== keep);
    const versions = {};
    for (const a of allAnimals.filter((a) => ids.includes(Number(a.id))))
      versions[a.id] = a.versao;

    let details;
    try {
      details = await Promise.all(
        [...ids].map((aid) => request(`/api/animais/${aid}`)),
      );
    } catch (error) {
      alertView(error.message);
      return;
    }

    const allProtocols = details.flatMap((d) =>
      (d.ocorrencias || []).map((o) => o.protocolo),
    );

    const resolucao = {
      houve_ataque:
        f.elements.merge_houve_ataque.value === ""
          ? null
          : Number(f.elements.merge_houve_ataque.value),
      vacinado:
        f.elements.merge_vacinado.value === ""
          ? null
          : Number(f.elements.merge_vacinado.value),
      castrado: f.elements.merge_castrado.value || null,
    };
    const matilha = f.elements.merge_matilha.value.trim();

    if (
      !confirm(
        `Unificar os ${ids.length} animais selecionados? Os vínculos serão transferidos para o código mantido. Protocols: ${allProtocols.length}.`,
      )
    )
      return;

    const body = {
      manter_id: keep,
      mesclar_ids: sources,
      versoes: versions,
      resolucao,
    };
    try {
      await request("/api/animais/unificacoes", { method: "POST", body });
      if (matilha) togglePack(keep, matilha);
      sources.forEach((sid) => togglePack(sid, ""));
      location.href = base + `animais.html?id=${keep}`;
    } catch (error) {
      alertView(error.message);
    }
  };
}

async function renderMergePreview(ids, allAnimals, previewNode) {
  if (!previewNode) return;
  const keep = document.querySelector("#merge-keep").value;
  if (!keep) {
    previewNode.textContent = "Selecione o código a manter para ver a prévia.";
    return;
  }
  let details;
  try {
    details = await Promise.all(
      [...ids].map((aid) => request(`/api/animais/${aid}`)),
    );
  } catch (error) {
    previewNode.textContent = "Não foi possível carregar os protocolos.";
    return;
  }

  const keepAnimal = details.find((d) => Number(d.animal.id) === Number(keep));
  const sources = details.filter((d) => Number(d.animal.id) !== Number(keep));

  const keepProtocols = (keepAnimal?.ocorrencias || []).map((o) => o.protocolo);
  const sourceProtocols = sources.flatMap((d) => (d.ocorrencias || []).map((o) => o.protocolo));

  previewNode.innerHTML = `
    <h3>Prévia de unificação (${keepProtocols.length + sourceProtocols.length} protocolo(s))</h3>
    <p><strong>Mantido:</strong> ${esc(keepAnimal?.animal.codigo || "—")} — ${keepProtocols.length} protocolo(s)</p>
    <ul>${keepProtocols.map((p) => `<li>${esc(p)}</li>`).join("")}</ul>
    <p><strong>Transferidos:</strong> ${sources.map((d) => esc(d.animal.codigo)).join(", ")} — ${sourceProtocols.length} protocolo(s)</p>
    <ul>${sourceProtocols.map((p) => `<li>${esc(p)}</li>`).join("")}</ul>
    <p class="muted">Resolva os conflitos de saúde acima antes de confirmar.</p>
  `;
}
