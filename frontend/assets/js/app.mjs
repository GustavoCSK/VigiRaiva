import { request } from "./api.mjs";
import {
  buildOccurrence,
  firstInvalidField,
  validateOccurrence,
} from "./form-rules.mjs";
import { makeMap } from "./map.mjs";
import { searchAddresses } from "./address.mjs";
import { initServer } from "./server.mjs";

const app = document.querySelector("#app");
const page = document.body.dataset.page;
const header = (internal = false) =>
  `<a class="skip" href="#main">Ir ao conteúdo</a><header class="site-header"><div class="shell header-row"><a class="brand" href="/"><span class="brand-mark" aria-hidden="true">V</span><span><strong>VigiRaiva</strong><small>Canoinhas · SC</small></span></a>${internal ? '<a href="/pages/servidor/painel.html">Área dos servidores</a>' : '<a href="/pages/servidor/login.html">Acesso dos servidores</a>'}</div></header>`;
const footer = `<footer class="site-footer"><div class="shell"><span>VigiRaiva · Relatos e acompanhamento de cães em Canoinhas</span><nav aria-label="Informações públicas"><a href="/pages/privacidade.html">Privacidade</a><a href="/pages/termos.html">Termos de uso</a><a href="/pages/acessibilidade.html">Acessibilidade</a></nav></div></footer>`;

if (page === "home") {
  app.innerHTML = `${header()}<main id="main" class="shell home"><div class="home-intro"><p class="kicker">Vigilância e cuidado no território</p><h1>Encontrou um cão ou sofreu uma mordedura?</h1><p>Registre o que aconteceu e marque o local. A equipe municipal receberá o relato.</p></div><div class="choice-grid"><a class="choice" href="/pages/ocorrencia.html?tipo=mordedura"><span class="choice-icon" aria-hidden="true">!</span><h2>Fui mordido(a)</h2><p>Informe a mordedura e, se desejar, um contato para a equipe.</p><strong>Registrar mordedura</strong></a><a class="choice" href="/pages/ocorrencia.html?tipo=avistamento"><span class="choice-icon" aria-hidden="true">◎</span><h2>Avistei um cão</h2><p>Compartilhe onde o cão foi visto e suas características.</p><strong>Registrar avistamento</strong></a></div><p class="quiet">O registro pode ser feito sem nome. Ao final, você receberá um número de protocolo.</p></main>${footer}`;
} else if (page === "form") initForm();
else if (["login", "painel", "ocorrencias", "detalhe", "animais", "mapas", "relatorios", "alertas", "status", "conta", "usuarios"].includes(page)) initServer(app, header, footer, page);
else if (["privacidade", "termos", "acessibilidade"].includes(page)) {
  const main = document.querySelector("#main");
  const content = main ? main.innerHTML : "";
  app.innerHTML = `${header()}<main id="main" role="main">${content}</main>${footer}`;
}

function initForm() {
  const tipo =
    new URLSearchParams(location.search).get("tipo") === "mordedura"
      ? "mordedura"
      : "avistamento";
  const label = tipo === "mordedura" ? "mordedura" : "avistamento";
  app.innerHTML = `${header()}<main id="main" class="shell form-layout"><div class="form-heading"><a href="/">← Voltar às opções</a><h1>Registrar ${label}</h1><p>Descreva o cão e marque onde aconteceu. Campos com * são obrigatórios.</p></div><form id="report" novalidate><input type="hidden" name="tipo" value="${tipo}"><section class="panel"><h2>Local do relato</h2><p>Podemos usar sua localização atual. Confira o ponto e corrija se o fato ocorreu em outro lugar.</p><div class="location-actions"><button type="button" id="gps" class="secondary">Usar minha localização</button><span id="location-status" role="status">Aguardando localização.</span></div><div id="pick-map" class="map" role="group" aria-label="Mapa de Canoinhas. Clique para marcar o local. Também é possível digitar as coordenadas abaixo."></div><small class="field-error" data-error="localizacao"></small><div class="coord-grid"><label>Latitude *<input name="latitude" id="latitude" type="number" step="any" min="-90" max="90" inputmode="decimal" required><small class="field-error" data-error="latitude"></small></label><label>Longitude *<input name="longitude" id="longitude" type="number" step="any" min="-180" max="180" inputmode="decimal" required><small class="field-error" data-error="longitude"></small></label></div><input type="hidden" name="origem_localizacao" value="manual"><input type="hidden" name="precisao_m"></section><section class="panel"><h2>Características do cão</h2><div class="field-grid"><label>Porte *<select name="porte" required><option value="">Selecione</option><option value="pequeno">Pequeno</option><option value="medio">Médio</option><option value="grande">Grande</option></select><small class="field-error" data-error="porte"></small></label><label>Aparentava ser agressivo? *<select name="agressivo" required><option value="">Selecione</option><option value="1">Sim</option><option value="0">Não</option></select><small class="field-error" data-error="agressivo"></small></label><label>Condição de saúde *<select name="saude" required><option value="">Selecione</option><option value="saudavel">Aparentemente saudável</option><option value="emagrecido">Emagrecido</option><option value="machucado">Machucado</option></select><small class="field-error" data-error="saude"></small></label><label>Estava em grupo? *<select name="em_grupo" id="em-grupo" required><option value="">Selecione</option><option value="1">Sim</option><option value="0">Não</option></select><small class="field-error" data-error="em_grupo"></small></label><label id="quantidade-wrap" hidden>Quantos cães? <input name="quantidade_grupo" type="number" min="1" step="1" inputmode="numeric"><small>Opcional; informe se souber.</small><small class="field-error" data-error="quantidade_grupo"></small></label></div></section><section class="panel"><h2>Fotos</h2><p>Você pode incluir até cinco fotos. O envio de fotos é opcional.</p><label class="upload">Selecionar ou tirar fotos<input id="photos" type="file" accept="image/*" capture="environment" multiple></label><small class="field-error" data-error="fotos"></small><ul id="photo-list" class="photo-list"></ul></section>${tipo === "mordedura" ? `<section class="panel"><h2>Contato, se desejar</h2><p>Se quiser, informe um contato para que a equipe possa retornar sobre o relato e encaminhá-lo ao atendimento responsável. Nome, telefone e CPF são opcionais; você pode enviar sem nenhum deles. O acesso é restrito à equipe autorizada.</p><div class="field-grid"><label>Nome<input name="nome" autocomplete="name"></label><label>Telefone<input name="telefone" type="tel" autocomplete="tel"><small class="field-error" data-error="telefone"></small></label><label>CPF<input name="cpf" inputmode="numeric" autocomplete="off"><small class="field-error" data-error="cpf"></small></label></div></section>` : ""}<div id="form-alert" class="alert" role="alert" hidden></div><button type="submit" id="submit" class="primary">Enviar relato</button></form></main>${footer}`;
  const form = document.querySelector("#report"),
    mapElement = document.querySelector("#pick-map");
  mapElement.insertAdjacentHTML("beforebegin", `
    <search id="address-search" aria-label="Buscar endereço">
      <div class="address-fields">
        <label for="address-query">Rua, número ou ponto de referência em Canoinhas</label>
        <input type="search" id="address-query" maxlength="120" autocomplete="off" enterkeyhint="search" aria-describedby="address-hint">
        <button type="button" id="find-address" class="secondary">Localizar no mapa</button>
        <ul id="address-results" class="address-results" aria-label="Sugestões de endereço" hidden></ul>
      </div>
      <p id="address-hint">Digite o nome da rua, com ou sem número, para ver sugestões da base local OpenStreetMap (cobertura parcial).</p>
      <p id="address-status" role="status"></p>
    </search>`);
  mapElement.insertAdjacentHTML("afterend", `
    <p class="map-credit">Mapa e endereços © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>.
      Ao carregar o mapa, o OpenStreetMap recebe seu IP, a origem deste site e a área visualizada.</p>
    <p id="territory-status" class="map-credit" role="status">Limite e bairros:
      <a href="https://canoinhas.geo.ciga.sc.gov.br/externo">CigaGEO Canoinhas</a>.</p>`);
  let photos = [],
    attempted = false,
    key = crypto.randomUUID(),
    marker = [];
  for (const errorNode of form.querySelectorAll("[data-error]")) {
    const field = errorNode.dataset.error;
    errorNode.id = `error-${field}`;
    errorNode.setAttribute("aria-live", "polite");
    const control =
      form.elements[field] || (field === "fotos" ? document.querySelector("#photos") : null);
    if (!control) continue;
    const describedBy = control.getAttribute("aria-describedby") || "";
    control.setAttribute(
      "aria-describedby",
      [describedBy, errorNode.id].filter(Boolean).join(" "),
    );
  }
  const invalidateAttempt = () => {
    if (attempted) {
      key = crypto.randomUUID();
      attempted = false;
    }
  };
  const map = makeMap(mapElement, {
    onPick: (point) => setLocation(point.latitude, point.longitude, "manual", "", true),
  });
  const addressInput = document.querySelector("#address-query");
  const addressButton = document.querySelector("#find-address");
  const addressStatus = document.querySelector("#address-status");
  const addressResults = document.querySelector("#address-results");
  let addressTimer;
  let addressRequest;
  let locationRevision = 0;

  function clearAddressResults() {
    addressResults.replaceChildren();
    addressResults.hidden = true;
  }

  function selectAddress(result) {
    addressInput.value = result.label;
    setLocation(result.latitude, result.longitude, "manual");
    map.setView(result);
    addressStatus.textContent = result.approximate
      ? "Rua marcada aproximadamente. Ajuste o ponto no mapa."
      : "Endereço marcado. Confira o ponto no mapa.";
    addressInput.focus();
    clearAddressResults();
  }

  async function findAddress(locate) {
    clearTimeout(addressTimer);
    addressRequest?.abort();
    const query = addressInput.value.trim();
    clearAddressResults();
    if (query.length < 3) {
      if (locate) addressStatus.textContent = "Digite pelo menos três caracteres para buscar.";
      return;
    }
    const request = new AbortController();
    addressRequest = request;
    try {
      const results = await searchAddresses(query, request.signal);
      if (request.signal.aborted) return;
      if (locate && results.length) {
        selectAddress(results[0]);
        return;
      }
      for (const result of results) {
        const item = document.createElement("li");
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = result.label + (result.approximate ? " · posição aproximada" : "");
        button.onclick = () => selectAddress(result);
        item.append(button);
        addressResults.append(item);
      }
      addressResults.hidden = results.length === 0;
      addressStatus.textContent = results.length
        ? "Selecione um endereço na lista."
        : "Nenhum resultado em Canoinhas. Tente outro termo ou marque no mapa.";
    } catch {
      if (!request.signal.aborted) {
        addressStatus.textContent = "Busca indisponível. Tente novamente ou marque no mapa.";
      }
    }
  }
  addressButton.onclick = () => findAddress(true);
  addressResults.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    event.preventDefault();
    addressInput.focus();
    clearAddressResults();
    addressStatus.textContent = "";
  });
  addressInput.addEventListener("input", (event) => {
    clearTimeout(addressTimer);
    addressRequest?.abort();
    clearAddressResults();
    addressStatus.textContent = "";
    if (!event.isComposing) addressTimer = setTimeout(() => findAddress(false), 450);
  });
  addressInput.addEventListener("keydown", (event) => {
    if (event.isComposing) return;
    if (event.key === "Escape") {
      clearTimeout(addressTimer);
      addressRequest?.abort();
      clearAddressResults();
      addressStatus.textContent = "";
    } else if (event.key === "Enter") {
      event.preventDefault();
      findAddress(true);
    } else if (event.key === "ArrowDown" && !addressResults.hidden) {
      event.preventDefault();
      addressResults.querySelector("button")?.focus();
    }
  });
  request('/api/territorio')
    .then((territory) => map.setTerritory(territory))
    .catch(() => {
      document.querySelector('#territory-status').textContent =
        'O contorno municipal está indisponível. Você ainda pode digitar as coordenadas.';
    });
  function setLocation(lat, lon, source, accuracy = "", keepView = false) {
    locationRevision++;
    invalidateAttempt();
    form.elements.latitude.value = Number(lat).toFixed(6);
    form.elements.longitude.value = Number(lon).toFixed(6);
    form.elements.origem_localizacao.value = source;
    form.elements.precisao_m.value = accuracy;
    marker = [{ latitude: lat, longitude: lon, title: "Local marcado" }];
    map.setPoints(marker, { keepView });
    document.querySelector("#location-status").textContent =
      source === "gps"
        ? "Localização obtida. Confira o ponto."
        : "Ponto marcado manualmente.";
  }
  function locate() {
    const status = document.querySelector("#location-status");
    if (!navigator.geolocation) {
      status.textContent =
        "GPS indisponível. Marque no mapa ou digite as coordenadas.";
      return;
    }
    status.textContent = "Buscando sua localização…";
    const revision = ++locationRevision;
    navigator.geolocation.getCurrentPosition(
      (p) => {
        if (revision !== locationRevision) return;
        setLocation(
          p.coords.latitude,
          p.coords.longitude,
          "gps",
          p.coords.accuracy,
        );
      },
      () => {
        if (revision !== locationRevision) return;
        status.textContent =
          "GPS indisponível ou recusado. Marque no mapa ou digite as coordenadas.";
      },
      { enableHighAccuracy: true, timeout: 10000 },
    );
  }
  document.querySelector("#gps").onclick = locate;
  locate();
  for (const name of ["latitude", "longitude"])
    form.elements[name].addEventListener("change", () => {
      const lat = Number(form.elements.latitude.value),
        lon = Number(form.elements.longitude.value);
      if (
        form.elements.latitude.value &&
        form.elements.longitude.value &&
        Number.isFinite(lat) &&
        Number.isFinite(lon)
      )
        setLocation(lat, lon, "manual");
    });
  form.elements.em_grupo.onchange = () => {
    const show = form.elements.em_grupo.value === "1";
    document.querySelector("#quantidade-wrap").hidden = !show;
    if (!show) form.elements.quantidade_grupo.value = "";
  };
  const list = document.querySelector("#photo-list");
  function renderPhotos() {
    list.replaceChildren();
    photos.forEach((photo, i) => {
      const li = document.createElement("li"),
        img = document.createElement("img"),
        span = document.createElement("span"),
        button = document.createElement("button");
      img.src = URL.createObjectURL(photo);
      img.alt = "Prévia da foto " + (i + 1);
      img.onload = () => URL.revokeObjectURL(img.src);
      span.textContent = photo.name;
      button.type = "button";
      button.textContent = "Remover";
      button.onclick = () => {
        invalidateAttempt();
        photos.splice(i, 1);
        renderPhotos();
      };
      li.append(img, span, button);
      list.append(li);
    });
  }
  document.querySelector("#photos").onchange = (e) => {
    const selected = [...e.target.files];
    if (photos.length + selected.length > 5) {
      showErrors({ fotos: "Selecione no máximo cinco fotos." });
      e.target.value = "";
      return;
    }
    invalidateAttempt();
    photos.push(...selected);
    e.target.value = "";
    renderPhotos();
    showErrors({});
  };
  form.addEventListener("input", invalidateAttempt);
  function showErrors(errors) {
    document.querySelectorAll("[data-error]").forEach((node) => {
      const message = errors[node.dataset.error] || "";
      node.textContent = message;
      const control =
        form.elements[node.dataset.error] ||
        (node.dataset.error === "fotos" ? document.querySelector("#photos") : null);
      if (control) control.setAttribute("aria-invalid", String(Boolean(message)));
    });
    const alert = document.querySelector("#form-alert");
    alert.hidden = true;
  }
  form.onsubmit = async (event) => {
    event.preventDefault();
    const data = Object.fromEntries(new FormData(form));
    const errors = validateOccurrence(data, photos);
    showErrors(errors);
    if (Object.keys(errors).length) {
      const alert = document.querySelector("#form-alert");
      alert.textContent = "Confira os campos indicados antes de enviar.";
      alert.hidden = false;
      const firstField = firstInvalidField(errors);
      (form.elements[firstField] ||
        (firstField === "fotos" ? document.querySelector("#photos") : null))?.focus();
      return;
    }
    const button = document.querySelector("#submit");
    button.disabled = true;
    button.textContent = "Enviando…";
    attempted = true;
    try {
      const result = await request("/api/ocorrencias", {
        method: "POST",
        body: buildOccurrence(data, photos),
        headers: { "Idempotency-Key": key },
      });
      app.innerHTML = `${header()}<main id="main" class="shell success"><div class="success-mark" aria-hidden="true">✓</div><h1 id="success-heading" tabindex="-1">Relato recebido</h1><p>Guarde este protocolo para sua referência:</p><p class="protocol" id="protocol" role="status" aria-live="polite" aria-atomic="true" aria-label="Número do protocolo"></p><a class="primary button-link" href="/">Voltar ao início</a></main>${footer}`;
      document.querySelector("#success-heading").focus();
      document.querySelector("#protocol").textContent = result.protocolo;
    } catch (error) {
      const alert = document.querySelector("#form-alert");
      alert.textContent = error.message;
      alert.hidden = false;
      showErrors(error.fields || {});
      alert.hidden = false;
      alert.textContent = error.message;
      alert.scrollIntoView({ block: "center" });
    } finally {
      button.disabled = false;
      button.textContent = "Enviar relato";
    }
  };
}
