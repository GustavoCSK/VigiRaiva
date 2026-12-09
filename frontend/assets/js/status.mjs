import { request } from "./api.mjs";
import {
  alertView,
  esc,
  hasPermission,
  opts,
  shell,
  title,
} from "./server-ui.mjs";

export const categoryLabel = (category) =>
  category === "aberto" ? "Aberto" : category === "fechado" ? "Fechado" : category;

export async function statusView(app, header, footer, user, page) {
  const manage = hasPermission(user, "status_gerenciar");
  shell(
    app,
    header,
    footer,
    page,
    title("Catálogo de status") +
      `<div id="view-alert" role="alert" hidden></div><div id="status-list" aria-live="polite">${manage ? "Carregando…" : "Acesso restrito a gestores e administradores."}</div>`,
    user,
  );
  if (!manage) return;
  const container = document.querySelector("#status-list");
  const alertNode = document.querySelector("#view-alert");

  const categoryBadge = (category) =>
    `<span class="badge ${category === "fechado" ? "pending" : ""}">${esc(categoryLabel(category))}</span>`;

  const render = (items) => {
    const rows = items
      .map(
        (s) => `
      <tr data-system="${Boolean(s.sistema)}">
        <td>${esc(s.nome)}</td>
        <td>${categoryBadge(s.categoria)}</td>
        <td>${s.ativo ? "Ativo" : "Desativado"}</td>
        <td>${s.sistema ? "Sim" : "Não"}</td>
        ${manage
          ? `<td><button class="secondary" type="button" aria-label="Editar status ${esc(s.nome)}" data-edit="${Number(
              s.id,
            )}">Editar</button></td>`
          : ""
      }
      </tr>`,
      )
      .join("");
    container.innerHTML = `
      <div class="table-wrap"><table class="data-table"><caption>Status cadastrados</caption>
        <thead>
          <tr><th>Status</th><th>Categoria</th><th>Situação</th><th>Sistema</th>${manage ? "<th>Ação</th>" : ""}</tr>
        </thead>
        <tbody>${rows || `<tr><td colspan="${manage ? 5 : 4}">Nenhum status cadastrado.</td></tr>`}</tbody>
      </table></div>`;
  };

  const showAlert = (message) => {
    alertNode.hidden = false;
    alertNode.className = "alert";
    alertNode.textContent = message;
    alertNode.scrollIntoView({ block: "center" });
  };
  const hideAlert = () => {
    alertNode.hidden = true;
  };

  try {
    const data = await request("/api/status");
    render(data.items || []);
  } catch (error) {
    container.textContent = error.message;
    return;
  }

  container.insertAdjacentHTML(
    "afterend",
    `<section class="panel" id="create-panel"><h2>Criar status</h2><form id="create-status" class="filter-form"><label>Nome<input name="nome" maxlength="80" required></label>${opts(
      "categoria",
      "Categoria",
      [
        ["aberto", "Aberto"],
        ["fechado", "Fechado"],
      ],
    )}<button class="primary" type="submit">Criar status</button></form><div id="create-error" role="alert" hidden></div></section>`,
  );

  const createFormNode = document.querySelector("#create-status");
  const createError = document.querySelector("#create-error");
  createFormNode.onsubmit = async (event) => {
    event.preventDefault();
    hideAlert();
    createError.hidden = true;
    const f = event.currentTarget;
    const body = {
      nome: f.elements.nome.value,
      categoria: f.elements.categoria.value,
    };
    const button = f.querySelector("button");
    button.disabled = true;
    try {
      await request("/api/status", { method: "POST", body });
      f.reset();
      location.reload();
    } catch (error) {
      createError.hidden = false;
      createError.textContent =
        error.fields?.nome || error.fields?.categoria || error.message;
      createError.scrollIntoView({ block: "center" });
    } finally {
      button.disabled = false;
    }
  };

  container.addEventListener("click", async (event) => {
    const button = event.target.closest("[data-edit]");
    if (!button) return;
    if (button.dataset.action === "save") return;
    const id = Number(button.dataset.edit);
    hideAlert();
    const row = button.closest("tr");
    const nameCell = row.children[0];
    const activeCell = row.children[2];

    const originalName = nameCell.textContent.trim();
    const originalActive = activeCell.textContent.trim() === "Ativo";

    const nameInput = document.createElement("input");
    nameInput.type = "text";
    nameInput.setAttribute("aria-label", `Nome do status ${originalName}`);
    nameInput.value = originalName;
    nameInput.minLength = 1;
    nameInput.maxLength = 80;
    nameInput.style.width = "100%";
    nameInput.style.minHeight = "48px";
    nameCell.textContent = "";
    nameCell.append(nameInput);
    nameInput.focus();

    const activeSelect = document.createElement("select");
    activeSelect.innerHTML =
      '<option value="1">Ativo</option><option value="0">Desativado</option>';
    activeSelect.value = originalActive ? "1" : "0";
    activeSelect.disabled = row.dataset.system === "true";
    activeSelect.setAttribute("aria-label", `Situação do status ${originalName}`);
    activeSelect.style.width = "100%";
    activeSelect.style.minHeight = "48px";
    activeCell.textContent = "";
    activeCell.append(activeSelect);

    button.textContent = "Salvar";
    button.setAttribute("aria-label", `Salvar status ${originalName}`);
    button.dataset.action = "save";

    const finishEdit = async () => {
      const body = {};
      const nome = nameInput.value.trim();
      if (nome !== originalName) body.nome = nome;
      if (activeSelect.value !== (originalActive ? "1" : "0"))
        body.ativo = activeSelect.value === "1";
      if (Object.keys(body).length === 0) {
        revertEdit();
        return;
      }
      button.disabled = true;
      try {
        await request(`/api/status/${id}`, { method: "PATCH", body });
        location.reload();
      } catch (error) {
        showAlert(
          error.code === "STATUS_NAME_CONFLICT"
            ? "Já existe um status com este nome."
            : error.code === "STATUS_SYSTEM"
              ? "O status básico do fluxo não pode ser desativado."
              : error.message,
        );
      } finally {
        button.disabled = false;
      }
    };

    const revertEdit = () => {
      nameCell.textContent = originalName;
      activeCell.textContent = originalActive ? "Ativo" : "Desativado";
      button.textContent = "Editar";
      button.setAttribute("aria-label", `Editar status ${originalName}`);
      button.onclick = null;
      delete button.dataset.action;
    };

    button.onclick = finishEdit;
    button.onkeydown = (event) => {
      if (event.key === "Escape") {
        event.preventDefault();
        revertEdit();
      }
    };
    for (const control of [nameInput, activeSelect]) control.onkeydown = (event) => {
      if (event.key === "Escape") { event.preventDefault(); revertEdit(); button.focus(); }
    };
  });
}
