import { request } from "./api.mjs";
import { searchAddresses } from "./address.mjs";
import { makeMap } from "./map.mjs";
import { buildOccurrence, firstInvalidField, validateOccurrence } from "./form-rules.mjs";

export function radioGroup(name, legend, options) {
  return `<fieldset class="choice-field" data-radio-group="${name}"><legend>${legend} *</legend><div class="radio-choices">${options.map(([value, label]) => `<label class="radio-choice"><input type="radio" name="${name}" value="${value}" required><span>${label}</span></label>`).join("")}</div><small class="field-error" data-error="${name}"></small></fieldset>`;
}

export const addressSearchHTML = `<search id="address-search" aria-label="Buscar endereço">
  <div class="address-fields">
    <label for="address-query">Rua, número ou ponto de referência em Canoinhas</label>
    <input type="search" id="address-query" maxlength="120" autocomplete="off" enterkeyhint="search" aria-describedby="address-hint">
    <button type="button" id="find-address" class="secondary botao">Localizar no mapa</button>
    <ul id="address-results" class="address-results" aria-label="Sugestões de endereço" hidden></ul>
  </div>
  <p id="address-hint">Digite o nome da rua, com ou sem número, para ver sugestões da base local OpenStreetMap (cobertura parcial).</p>
  <p id="address-status" role="status"></p>
</search>`;

export const mapCreditHTML = `<p class="map-credit">Mapa e endereços © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>.
  Ao carregar o mapa, o OpenStreetMap recebe seu IP, a origem deste site e a área visualizada.</p>
<p id="territory-status" class="map-credit" role="status">Limite e bairros:
  <a href="https://canoinhas.geo.ciga.sc.gov.br/externo">CigaGEO Canoinhas</a>.</p>`;

export function buildFormHTML(tipo, backUrl, backLabel = "← Voltar") {
  const label = tipo === "mordedura" ? "mordedura" : "avistamento";
  return `<div class="form-heading cabecalho-formulario"><a href="${backUrl}">${backLabel}</a><h1>Registrar ${label}</h1><p>Descreva o cão e marque onde aconteceu. Campos com * são obrigatórios.</p></div><form id="report" class="formulario" novalidate><input type="hidden" name="tipo" value="${tipo}"><section class="panel cartao"><h2>Local do relato</h2><p>Podemos usar sua localização atual. Confira o ponto e corrija se o fato ocorreu em outro lugar.</p><div class="location-actions"><button type="button" id="gps" class="secondary botao">Usar minha localização</button><span id="location-status" role="status">Aguardando localização.</span></div><div id="pick-map" class="map" role="group" aria-label="Mapa de Canoinhas. Clique para marcar o local. Também é possível digitar as coordenadas abaixo."></div><small class="field-error" data-error="localizacao"></small><div class="coord-grid"><label>Latitude *<input name="latitude" id="latitude" type="number" step="any" min="-90" max="90" inputmode="decimal" required><small class="field-error" data-error="latitude"></small></label><label>Longitude *<input name="longitude" id="longitude" type="number" step="any" min="-180" max="180" inputmode="decimal" required><small class="field-error" data-error="longitude"></small></label></div><input type="hidden" name="origem_localizacao" value="manual"><input type="hidden" name="precisao_m"></section><section class="panel cartao"><h2>Características do cão</h2><div class="field-grid">${radioGroup("porte", "Porte", [["pequeno", "Pequeno"], ["medio", "Médio"], ["grande", "Grande"]])}${radioGroup("agressivo", "Aparentava ser agressivo?", [["1", "Sim"], ["0", "Não"]])}${radioGroup("saude", "Condição de saúde", [["saudavel", "Aparentemente saudável"], ["emagrecido", "Emagrecido"], ["machucado", "Machucado"]])}${radioGroup("em_grupo", "Estava em grupo?", [["1", "Sim"], ["0", "Não"]])}<label id="quantidade-wrap" hidden>Quantos cães? <input name="quantidade_grupo" type="number" min="1" step="1" inputmode="numeric"><small>Opcional; informe se souber.</small><small class="field-error" data-error="quantidade_grupo"></small></label></div></section><section class="panel cartao"><h2>Fotos</h2><p>Você pode incluir até cinco fotos. O envio de fotos é opcional.</p><label class="upload">Selecionar ou tirar fotos<input id="photos" type="file" accept="image/*" capture="environment" multiple></label><small class="field-error" data-error="fotos"></small><ul id="photo-list" class="photo-list"></ul></section>${tipo === "mordedura" ? `<section class="panel cartao"><h2>Contato, se desejar</h2><p>Se quiser, informe um contato para que a equipe possa retornar sobre o relato e encaminhá-lo ao atendimento responsável. Nome, telefone e CPF são opcionais; você pode enviar sem nenhum deles. O acesso é restrito à equipe autorizada.</p><div class="field-grid"><label>Nome<input name="nome" autocomplete="name"></label><label>Telefone<input name="telefone" type="tel" autocomplete="tel"><small class="field-error" data-error="telefone"></small></label><label>CPF<input name="cpf" inputmode="numeric" autocomplete="off"><small class="field-error" data-error="cpf"></small></label></div></section>` : ""}<div id="form-alert" class="alert" role="alert" hidden></div><button type="submit" id="submit" class="primary botao botao--primario">Enviar relato</button></form>`;
}

export function setupOccurrenceForm(form, mapElement, { onSuccess }) {
  let photos = [], attempted = false, key = crypto.randomUUID(), marker = [];
  for (const errorNode of form.querySelectorAll("[data-error]")) {
    const field = errorNode.dataset.error;
    errorNode.id = `error-${field}`;
    errorNode.setAttribute("aria-live", "polite");
    const controls = form.querySelectorAll(`[name="${field}"]`);
    const targets = controls.length ? controls : field === "fotos" ? [document.querySelector("#photos")] : [];
    for (const control of targets) {
      const describedBy = control.getAttribute("aria-describedby") || "";
      control.setAttribute("aria-describedby", [describedBy, errorNode.id].filter(Boolean).join(" "));
    }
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
    const requestCtrl = new AbortController();
    addressRequest = requestCtrl;
    try {
      const results = await searchAddresses(query, requestCtrl.signal);
      if (requestCtrl.signal.aborted) return;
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
      if (!requestCtrl.signal.aborted) {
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
  form.querySelector('[data-radio-group="em_grupo"]').addEventListener("change", () => {
    const show = form.elements.em_grupo.value === "1";
    document.querySelector("#quantidade-wrap").hidden = !show;
    if (!show) form.elements.quantidade_grupo.value = "";
  });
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
      const controls = form.querySelectorAll(`[name="${node.dataset.error}"]`);
      const targets = controls.length ? controls : node.dataset.error === "fotos" ? [document.querySelector("#photos")] : [];
      for (const control of targets) control.setAttribute("aria-invalid", String(Boolean(message)));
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
      (form.querySelector(`[name="${firstField}"]`) ||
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
      if (onSuccess) onSuccess(result.protocolo);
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
