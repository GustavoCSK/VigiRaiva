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
    : value === 1 || value === true || value === "1"
      ? "Sim"
      : value === 0 || value === false || value === "0"
        ? "Não"
        : String(value);

export const opts = (name, label, options, value = "") =>
  `<label>${label}<select name="${name}">${options.map(([optionValue, text]) => `<option value="${esc(optionValue)}" ${String(value) === String(optionValue) ? "selected" : ""}>${esc(text)}</option>`).join("")}</select></label>`;

export const title = (text, link = "") =>
  `<div class="page-heading painel__cabecalho"><div class="painel__titulo-grupo"><h1>${text}</h1></div>${link}</div>`;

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
    ["matilhas", "Matilhas"],
    ["fotos", "Fotos dos animais"],
    ["novo-registro", "Novo registro"],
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
  app.innerHTML = `<a class="skip pular-conteudo" href="#main">Ir ao conteúdo</a><div class="shell server-layout painel"><header class="menu"><div class="menu__barra"><a class="menu__marca" href="${base}painel.html"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>Vigiraiva</a><button type="button" class="staff-menu-toggle secondary botao botao--texto menu__alternar" aria-controls="staff-nav" aria-expanded="false">Menu do painel</button></div><nav id="staff-nav" class="side-nav menu__nav" aria-label="Navegação dos servidores"><ul class="menu__lista" role="list">${navigationItems(user)
    .map(
      ([key, name]) =>
        `<li><a class="menu__link" href="${base + key}.html" ${key === page ? 'aria-current="page"' : ""}>${name}</a></li>`,
    )
    .join("")}</ul><div class="menu__usuario"><p class="menu__usuario-nome">${esc(user?.nome || user?.usuario || "Equipe")}</p><a class="menu__link" href="#" id="logout">Sair</a></div></nav></header><main id="main" class="server-main painel__conteudo">${content}</main></div>`;
  const panel = document.querySelector(".server-layout");
  const menuButton = document.querySelector(".staff-menu-toggle");
  const menu = document.querySelector("#staff-nav");
  menuButton.onclick = () => {
    const expanded = menuButton.getAttribute("aria-expanded") === "true";
    menuButton.setAttribute("aria-expanded", String(!expanded));
    menu.classList.toggle("is-open", !expanded);
    panel.classList.toggle("menu--aberto", !expanded);
  };
  menu.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      menuButton.setAttribute("aria-expanded", "false");
      menu.classList.remove("is-open");
      panel.classList.remove("menu--aberto");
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
