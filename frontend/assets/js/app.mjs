import { initServer } from "./server.mjs";
import {
  buildFormHTML,
  setupOccurrenceForm,
  addressSearchHTML,
  mapCreditHTML,
} from "./occurrence-form.mjs";

const app = document.querySelector("#app");
const page = document.body.dataset.page;
const header = (internal = false) =>
  `<a class="skip pular-conteudo" href="#main">Ir ao conteúdo</a><header class="site-header publico__topo"><div class="shell header-row publico__topo-interno"><a class="brand marca" href="/"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>Vigiraiva</a><p class="marca__parceiros">${internal ? "Área da equipe" : "Registro sem conta"}</p></div></header>`;
const footer = `<footer class="site-footer publico__rodape"><div class="shell publico__rodape-interno"><span>VigiRaiva · Relatos e acompanhamento de cães em Canoinhas</span><nav aria-label="Informações públicas"><a href="/pages/privacidade.html">Privacidade</a><a href="/pages/termos.html">Termos de uso</a><a href="/pages/acessibilidade.html">Acessibilidade</a><a href="/pages/servidor/login.html">Acesso da equipe</a></nav></div></footer>`;

if (page === "home" && app) {
  app.innerHTML = `${header()}<main id="main" class="shell home"><div class="home-intro"><p class="kicker">Vigilância e cuidado no território</p><h1>Encontrou um cão ou sofreu uma mordedura?</h1><p>Registre o que aconteceu e marque o local. A equipe municipal receberá o relato.</p></div><div class="choice-grid"><a class="choice" href="/pages/ocorrencia.html?tipo=mordedura"><span class="choice-icon" aria-hidden="true">!</span><h2>Fui mordido(a)</h2><p>Informe a mordedura e, se desejar, um contato para a equipe.</p><strong>Registrar mordedura</strong></a><a class="choice" href="/pages/ocorrencia.html?tipo=avistamento"><span class="choice-icon" aria-hidden="true">◎</span><h2>Avistei um cão</h2><p>Compartilhe onde o cão foi visto e suas características.</p><strong>Registrar avistamento</strong></a></div><p class="quiet">O registro pode ser feito sem nome. Ao final, você receberá um número de protocolo.</p></main>${footer}`;
} else if (page === "form") initForm();
else if (["login", "painel", "ocorrencias", "detalhe", "animais", "mapas", "relatorios", "alertas", "status", "conta", "usuarios", "fotos", "matilhas", "novo-registro"].includes(page)) initServer(app, header, footer, page);
else if (["privacidade", "termos", "acessibilidade"].includes(page)) {
  const main = document.querySelector("#main");
  const content = main ? main.innerHTML : "";
  app.innerHTML = `${header()}<main id="main" class="shell publico__conteudo info-page">${content}</main>${footer}`;
}

function initForm() {
  const tipo =
    new URLSearchParams(location.search).get("tipo") === "mordedura"
      ? "mordedura"
      : "avistamento";
  const label = tipo === "mordedura" ? "mordedura" : "avistamento";
  app.innerHTML = `${header()}<main id="main" class="shell form-layout publico__conteudo">${buildFormHTML(tipo, "/", "← Voltar às opções")}</main>${footer}`;
  const form = document.querySelector("#report");
  const mapElement = document.querySelector("#pick-map");
  mapElement.insertAdjacentHTML("beforebegin", addressSearchHTML);
  mapElement.insertAdjacentHTML("afterend", mapCreditHTML);
  setupOccurrenceForm(form, mapElement, {
    onSuccess: (protocolo) => {
      app.innerHTML = `${header()}<main id="main" class="shell success"><div class="success-mark" aria-hidden="true">✓</div><h1 id="success-heading" tabindex="-1">Relato recebido</h1><p>Guarde este protocolo para sua referência:</p><p class="protocol" id="protocol" role="status" aria-live="polite" aria-atomic="true" aria-label="Número do protocolo"></p><a class="primary button-link botao botao--primario" href="/">Voltar ao início</a></main>${footer}`;
      document.querySelector("#success-heading").focus();
      document.querySelector("#protocol").textContent = protocolo;
    },
  });
}
