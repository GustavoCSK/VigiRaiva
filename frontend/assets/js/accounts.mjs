import { request, setCsrfToken } from "./api.mjs";
import { esc, hasPermission, shell, title } from "./server-ui.mjs";

export const passwordHint = "A nova senha deve ter de 12 a 72 bytes em UTF-8. Letras acentuadas podem ocupar mais de um byte.";
export function passwordByteError(value) {
  if (value.includes("\u0000")) return "A nova senha não pode conter caractere nulo.";
  const bytes = new TextEncoder().encode(value).length;
  if (bytes < 12) return "A nova senha deve ter pelo menos 12 bytes em UTF-8.";
  if (bytes > 72) return "A nova senha pode ter no máximo 72 bytes em UTF-8.";
  return "";
}
export function isPasswordFormValid(form) {
  const password = form.querySelector('[name="nova_senha"], [name="senha"]');
  if (!password) return true;
  password.setCustomValidity(passwordByteError(password.value));
  if (!password.reportValidity()) {
    password.focus();
    return false;
  }
  return true;
}
const profiles = ["agente", "gestor", "administrador"];
export const profileOptions = (current) =>
  (profiles.includes(current) ? "" : '<option value="" selected disabled>Perfil não definido (legado) — selecione um perfil</option>') +
  profiles.map((profile) =>
    `<option value="${profile}" ${profile === current ? "selected" : ""}>${profile}</option>`
  ).join("");
export const perfilLabel = (perfil) =>
  profiles.includes(perfil) ? perfil : "Não definido";
const feedback = (message, success = false) => {
  const node = document.querySelector("#view-alert");
  node.hidden = false;
  node.className = success ? "alert success" : "alert";
  node.setAttribute("role", success ? "status" : "alert");
  node.textContent = message;
  node.focus();
};
const submit = async (form, action) => {
  if (!isPasswordFormValid(form)) return;
  const button = form.querySelector('[type="submit"]');
  button.disabled = true;
  try { await action(); }
  catch (error) { feedback(error.fields && Object.values(error.fields)[0] || error.message); }
  finally { button.disabled = false; }
};

export async function accountView(app, header, footer, user, page) {
  shell(app, header, footer, page, title("Minha conta") +
    `<div id="view-alert" role="status" tabindex="-1" hidden></div>
    <section class="panel"><h2>Trocar minha senha</h2><p>${passwordHint} As outras sessões desta conta serão encerradas.</p>
    <form id="password-form" class="filter-form">
      <label>Senha atual<input name="senha_atual" type="password" autocomplete="current-password" required></label>
      <label>Nova senha<input name="nova_senha" type="password" autocomplete="new-password" required></label>
      <button class="primary" type="submit">Trocar senha</button>
    </form></section>`, user);
  document.querySelector("#password-form").onsubmit = (event) => {
    event.preventDefault();
    submit(event.currentTarget, async () => {
      const form = event.currentTarget;
      const result = await request("/api/conta/senha", { method: "PUT", body: {
        senha_atual: form.elements.senha_atual.value,
        nova_senha: form.elements.nova_senha.value,
      }});
      if (result.csrf_token) setCsrfToken(result.csrf_token);
      form.reset();
      feedback("Senha alterada. As outras sessões desta conta serão encerradas.", true);
    });
  };
  document.querySelector('[name="nova_senha"]').oninput = (event) =>
    event.target.setCustomValidity(passwordByteError(event.target.value));
}

export async function usersView(app, header, footer, user, page) {
  const allowed = hasPermission(user, "usuarios_administrar");
  shell(app, header, footer, page, title("Usuários") +
    `<div id="view-alert" role="status" tabindex="-1" hidden></div>` +
    (allowed ? `<section class="panel"><h2>Criar usuário</h2><p>${passwordHint}</p><form id="create-user" class="filter-form">
      <label>Usuário<input name="usuario" required minlength="3" maxlength="64" pattern="[A-Za-z0-9._\\-]{3,64}" autocomplete="off" title="3 a 64 caracteres: letras, dígitos, ponto, traço baixo e hífen."></label>
      <label>Senha inicial<input name="senha" type="password" required autocomplete="new-password"></label>
      <label>Perfil<select name="perfil" required>${profileOptions("")}</select></label>
      <button class="primary" type="submit">Criar usuário</button></form></section>
      <section class="panel"><h2>Contas</h2><p>Para redefinir uma senha, use uma nova senha de 12 a 72 bytes em UTF-8. Letras acentuadas podem ocupar mais de um byte.</p><div id="users-list">Carregando…</div></section>`
      : `<p class="alert">Acesso restrito a administradores.</p>`), user);
  if (!allowed) return;

  const createForm = document.querySelector("#create-user");
  const createSelect = createForm.querySelector('[name="perfil"]');
  const createButton = createForm.querySelector('[type="submit"]');
  createButton.disabled = !createSelect.value;
  createSelect.addEventListener("input", () => {
    createButton.disabled = !createSelect.value;
  });

  const list = document.querySelector("#users-list");
  const load = async () => {
    try {
      const data = await request("/api/usuarios");
      list.innerHTML = `<div class="table-wrap"><table class="data-table"><caption>Contas da equipe</caption>
        <thead><tr><th scope="col">Usuário</th><th scope="col">Perfil</th><th scope="col">Situação</th><th scope="col">Ações</th></tr></thead>
        <tbody>${(data.items || []).map((account) => `<tr data-id="${Number(account.id)}">
          <th scope="row">${esc(account.usuario)}</th><td>${perfilLabel(account.perfil)}</td><td>${account.ativo ? "Ativo" : "Desativado"}</td>
          <td><form class="role-form" aria-label="Perfil de ${esc(account.usuario)}"><select name="perfil" aria-label="Novo perfil de ${esc(account.usuario)}" required>${profileOptions(account.perfil)}</select><button class="secondary" type="submit" ${profiles.includes(account.perfil) ? "" : "disabled"}>Salvar perfil</button></form>
          <button class="secondary active-toggle" type="button" aria-label="${account.ativo ? "Desativar" : "Reativar"} ${esc(account.usuario)}">${account.ativo ? "Desativar" : "Reativar"}</button>
          <form class="reset-form" aria-label="Redefinir senha de ${esc(account.usuario)}"><label>Nova senha para ${esc(account.usuario)}<input name="nova_senha" type="password" autocomplete="new-password" required></label><button class="secondary" type="submit">Redefinir senha</button></form></td>
        </tr>`).join("") || '<tr><td colspan="4">Nenhuma conta cadastrada.</td></tr>'}</tbody></table></div>`;
    } catch (error) { feedback(error.message); list.textContent = "Não foi possível carregar as contas."; }
  };
  document.querySelector("#create-user").onsubmit = (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    if (!form.elements.perfil.value) {
      feedback("Selecione um perfil antes de salvar.");
      return;
    }
    submit(form, async () => {
      await request("/api/usuarios", { method: "POST", body: {
        usuario: form.elements.usuario.value,
        senha: form.elements.senha.value,
        perfil: form.elements.perfil.value,
      }});
      form.reset();
      feedback("Usuário criado.", true);
      await load();
    });
  };
  list.addEventListener("submit", (event) => {
    if (!event.target.matches(".role-form, .reset-form")) return;
    event.preventDefault();
    const form = event.target;
    const row = form.closest("tr");
    const id = Number(row.dataset.id);
    submit(form, async () => {
      if (form.matches(".role-form")) {
        if (!form.elements.perfil.value) {
          feedback("Selecione um perfil antes de salvar.");
          return;
        }
        await request(`/api/usuarios/${id}`, { method: "PATCH", body: { perfil: form.elements.perfil.value }});
        feedback("Perfil atualizado.", true);
      } else {
        await request(`/api/usuarios/${id}/senha`, { method: "PUT", body: { nova_senha: form.elements.nova_senha.value }});
        form.reset();
        feedback("Senha redefinida. As sessões desta conta serão encerradas.", true);
      }
      await load();
    });
  });
  list.addEventListener("change", (event) => {
    if (event.target.matches(".role-form select"))
      event.target.form.querySelector('[type="submit"]').disabled = !event.target.value;
  });
  document.querySelector("#create-user [name=senha]").oninput = (event) =>
    event.target.setCustomValidity(passwordByteError(event.target.value));
  list.addEventListener("input", (event) => {
    if (event.target.matches(".reset-form [name=nova_senha]"))
      event.target.setCustomValidity(passwordByteError(event.target.value));
  });
  list.addEventListener("click", (event) => {
    if (!event.target.matches(".active-toggle")) return;
    const button = event.target;
    const row = button.closest("tr");
    const active = row.children[2].textContent === "Ativo";
    const name = row.children[0].textContent;
    if (!confirm(`${active ? "Desativar" : "Reativar"} ${name}?`)) return;
    button.disabled = true;
    request(`/api/usuarios/${Number(row.dataset.id)}`, { method: "PATCH", body: { ativo: !active } })
      .then(() => { feedback(`Conta ${active ? "desativada" : "reativada"}.`, true); return load(); })
      .catch((error) => feedback(error.message))
      .finally(() => { button.disabled = false; });
  });
  await load();
}
