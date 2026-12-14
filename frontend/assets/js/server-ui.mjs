import { logout } from "./api.mjs";

export const base = "/pages/servidor/";

export const esc = (value) =>
  String(value ?? "").replace(
    /[&<>"']/g,
    (character) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        character
      ],
  );

export const date = (value) =>
  value
    ? new Intl.DateTimeFormat("pt-BR", {
        timeZone: "America/Sao_Paulo",
        dateStyle: "short",
        timeStyle: "short",
      }).format(new Date(value))
    : "Não informado";

export const known = (value) =>
  value === null || value === undefined
    ? "Não informado"
    : value === 1 || value === true
      ? "Sim"
      : value === 0 || value === false
        ? "Não"
        : String(value);

export const opts = (name, label, options, value = "") =>
  `<label>${label}<select name="${name}">${options.map(([optionValue, text]) => `<option value="${esc(optionValue)}" ${String(value) === String(optionValue) ? "selected" : ""}>${esc(text)}</option>`).join("")}</select></label>`;

export const title = (text, link = "") =>
  `<div class="page-heading"><h1>${text}</h1>${link}</div>`;

export function hasPermission(user, permission) {
  return (
    Array.isArray(user?.permissoes) &&
    user.permissoes.includes(permission)
  );
}

export function navigationItems(user) {
  const items = [
    ["painel", "Painel"],
    ["ocorrencias", "Ocorrências"],
    ["alertas", "Alertas"],
    ["animais", "Animais"],
    ["mapas", "Mapas"],
    ["relatorios", "Relatórios"],
  ];
  if (hasPermission(user, "status_gerenciar"))
    items.push(["status", "Status"]);
  if (hasPermission(user, "usuarios_administrar"))
    items.push(["usuarios", "Usuários"]);
  items.push(["conta", "Minha conta"]);
  return items;
}

export function shell(app, header, footer, page, content, user) {
  app.innerHTML = `${header(true)}<div class="shell server-layout"><button type="button" class="staff-menu-toggle secondary" aria-controls="staff-nav" aria-expanded="false">Menu do painel</button><nav id="staff-nav" class="side-nav" aria-label="Navegação dos servidores">${navigationItems(user)
    .map(
      ([key, name]) =>
        `<a href="${base + key}.html" ${key === page ? 'aria-current="page"' : ""}>${name}</a>`,
    )
    .join("")}<a href="#" id="logout">Sair</a></nav><main id="main" class="server-main">${content}</main></div>${footer}`;
  const menuButton = document.querySelector(".staff-menu-toggle");
  const menu = document.querySelector("#staff-nav");
  menuButton.onclick = () => {
    const expanded = menuButton.getAttribute("aria-expanded") === "true";
    menuButton.setAttribute("aria-expanded", String(!expanded));
    menu.classList.toggle("is-open", !expanded);
  };
  menu.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      menuButton.setAttribute("aria-expanded", "false");
      menu.classList.remove("is-open");
      menuButton.focus();
    }
  });
  document.querySelector("#logout").onclick = async (event) => {
    event.preventDefault();
    try {
      await logout();
      location.href = base + "login.html";
    } catch (error) {
      alertView(error.message);
    }
  };
}

export function alertView(message) {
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
