import { request } from "./api.mjs";
import {
  alertView,
  base,
  date,
  esc,
  opts,
  shell,
  title,
} from "./server-ui.mjs";

const SITUACOES = [
  ["todos", "Todos"],
  ["nao_lidos", "Não lidos"],
  ["lidos", "Lidos"],
];

export async function alertsView(app, header, footer, user, page) {
  shell(
    app,
    header,
    footer,
    page,
    title(
      "Alertas de agressão",
      `<span id="alerts-count" aria-live="polite"></span>`,
    ) +
      `<div id="view-alert" role="alert" hidden></div><form id="alert-filter" class="filter-form" aria-label="Filtro de alertas">${opts(
        "situacao",
        "Situação",
        SITUACOES,
        "todos",
      )}<button class="primary" type="submit">Aplicar filtro</button></form><div id="alerts-list" aria-live="polite">Carregando…</div>`,
    user,
  );
  const container = document.querySelector("#alerts-list");
  const countNode = document.querySelector("#alerts-count");
  const alertNode = document.querySelector("#view-alert");
  const filterForm = document.querySelector("#alert-filter");

  let current = 1;
  let limite = 20;

  const showAlert = (message, kind = "error") => {
    alertNode.hidden = false;
    alertNode.className = `alert ${kind === "success" ? "success" : ""}`;
    alertNode.textContent = message;
    alertNode.scrollIntoView({ block: "center" });
  };
  const hideAlert = () => {
    alertNode.hidden = true;
  };

  const render = (data) => {
    const items = data.items || [];
    countNode.textContent = `Não lidos: ${Number(data.nao_lidos || 0)}`;
    const rows = items
      .map(
        (a) => `
      <tr data-id="${Number(a.id)}">
        <td><label><input type="checkbox" data-alert value="${Number(a.id)}" aria-label="Selecionar alerta ${esc(a.protocolo)}"> <a href="${base}detalhe.html?id=${Number(a.ocorrencia_id)}">${esc(a.protocolo)}</a></label></td>
        <td>${date(a.criado_em)}</td>
        <td><span class="badge ${a.lido ? "pending" : ""}">${a.lido ? "Lido" : "Não lido"}</span></td>
        <td>
          <button class="secondary" type="button" data-toggle="${Number(
            a.id,
          )}">${a.lido ? "Marcar não lido" : "Marcar lido"}</button>
        </td>
      </tr>`,
      )
      .join("");
    container.innerHTML = `
      <div class="table-wrap"><table class="data-table">
        <thead><tr><th>Protocolo</th><th>Criado em</th><th>Situação</th><th>Ação</th></tr></thead>
        <tbody>${rows || '<tr><td colspan="4">Nenhum alerta para este filtro.</td></tr>'}</tbody>
      </table></div>
      <div id="batch-bar" class="panel" hidden>
        <strong id="batch-selected">0 selecionado</strong>
        <button class="secondary" type="button" id="batch-mark-read">Marcar selecionados como lidos</button>
        <button class="secondary" type="button" id="batch-mark-unread">Marcar selecionados como não lidos</button>
        <button class="secondary" type="button" id="batch-cancel">Cancelar seleção</button>
      </div>
      <div class="pager"><button id="prev" class="secondary">Anterior</button><span id="page-info"></span><button id="next" class="secondary">Próxima</button></div>`;
    limite = Number(data.limite) || limite;
    document.querySelector("#page-info").textContent = `Página ${data.pagina} · ${data.total} resultados`;
    document.querySelector("#prev").disabled = current <= 1;
    document.querySelector("#next").disabled = current * limite >= data.total;
    document.querySelector("#prev").onclick = () => { current--; selected.clear(); load(); };
    document.querySelector("#next").onclick = () => { current++; selected.clear(); load(); };
    updateBatchUI();
  };

  const load = async () => {
    hideAlert();
    const formData = new FormData(filterForm);
    const params = new URLSearchParams({
      situacao: formData.get("situacao"),
      pagina: String(current),
      limite: String(limite),
    });
    try {
      const data = await request("/api/alertas?" + params);
      render(data);
    } catch (error) {
      container.textContent = error.message;
    }
  };

  const selected = new Set();
  const updateBatchUI = () => {
    const bar = document.querySelector("#batch-bar");
    const selectedCount = selected.size;
    bar.hidden = selectedCount === 0;
    document.querySelector("#batch-selected").textContent = `${selectedCount} selecionado${
      selectedCount !== 1 ? "s" : ""
    }`;
    container.querySelectorAll("input[type=checkbox]").forEach((input) => {
      input.checked = selected.has(Number(input.value));
    });
  };

  filterForm.onsubmit = (event) => {
    event.preventDefault();
    current = 1;
    selected.clear();
    load();
  };
  container.addEventListener("change", (event) => {
    const input = event.target.closest("input[type=checkbox][data-alert]");
    if (!input) return;
    if (input.checked) selected.add(Number(input.value));
    else selected.delete(Number(input.value));
    updateBatchUI();
  });

  container.addEventListener("click", async (event) => {
    const toggle = event.target.closest("[data-toggle]");
    if (toggle) {
      const id = Number(toggle.dataset.toggle);
      const wantRead = toggle.textContent.includes("Marcar lido");
      toggle.disabled = true;
      try {
        await request(`/api/alertas/${id}`, {
          method: "PATCH",
          body: { lido: wantRead },
        });
        selected.delete(id);
        load();
      } catch (error) {
        showAlert(error.message);
      } finally {
        toggle.disabled = false;
      }
      return;
    }
    if (event.target.matches("#batch-mark-read, #batch-mark-unread")) {
      const ids = [...selected];
      if (ids.length === 0) return;
      const wantRead = event.target.id === "batch-mark-read";
      document.querySelector("#batch-mark-read").disabled = true;
      document.querySelector("#batch-mark-unread").disabled = true;
      try {
        await request("/api/alertas/leitura-lote", {
          method: "POST",
          body: { ids, lido: wantRead },
        });
        selected.clear();
        load();
      } catch (error) {
        showAlert(error.message);
      } finally {
        document.querySelector("#batch-mark-read").disabled = false;
        document.querySelector("#batch-mark-unread").disabled = false;
      }
      return;
    }
    if (event.target.matches("#batch-cancel")) {
      selected.clear();
      updateBatchUI();
      return;
    }
  });

  await load();
}
