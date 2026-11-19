/**
 * Inicialização do Leaflet (arquivos locais em assets/vendor), marcadores
 * dos registros, camada de calor e contornos dos bairros.
 * O Leaflet é carregado como script clássico antes dos módulos e fica em window.L.
 * Pop-ups e dicas recebem elementos DOM (nunca HTML em texto) para evitar XSS.
 * @module componentes/mapa
 */

/** Centro padrão do mapa: Canoinhas/SC (spec, seção 1). */
export const CENTRO_PADRAO = Object.freeze([-26.1766, -50.39]);
export const ZOOM_PADRAO = 13;

const SVG_NS = 'http://www.w3.org/2000/svg';
const URL_TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const ATRIBUICAO = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';
const COR_PADRAO = '#6B7280';

/**
 * Devolve o Leaflet carregado na página.
 * @returns {any} Objeto L do Leaflet.
 * @throws {Error} Se o script do Leaflet não foi incluído.
 */
function leaflet() {
    if (!window.L) {
        throw new Error('Leaflet não carregado: inclua assets/vendor/leaflet/leaflet.js antes do módulo da página.');
    }
    return window.L;
}

/**
 * Cria um mapa com os tiles do OpenStreetMap e a atribuição obrigatória.
 * @param {HTMLElement} elemento - Contêiner do mapa.
 * @param {{centro?: Array<number>, zoom?: number}} [opcoes]
 * @returns {any} Instância de L.Map.
 */
export function criarMapa(elemento, { centro = CENTRO_PADRAO, zoom = ZOOM_PADRAO } = {}) {
    const L = leaflet();
    const mapa = L.map(elemento, { center: centro, zoom, scrollWheelZoom: true });
    mapa.attributionControl.setPrefix(false);
    // As páginas usam Referrer-Policy "no-referrer", mas a política de uso dos
    // servidores do OpenStreetMap recusa (403) imagens pedidas sem Referer.
    // "origin" envia só o endereço do site, nunca a página nem dados do usuário.
    L.tileLayer(URL_TILES, { maxZoom: 19, attribution: ATRIBUICAO, referrerPolicy: 'origin' }).addTo(mapa);
    return mapa;
}

/**
 * Desenha o símbolo de um registro: círculo para avistamento e triângulo para
 * agressão, na cor do status. Status que não contabiliza (ex.: Pendente) fica
 * com preenchimento claro e borda tracejada (RN01).
 * @param {{tipo: string, cor?: string, contabiliza?: boolean}} registro - Dados do símbolo.
 * @returns {SVGSVGElement} Símbolo.
 */
export function simboloRegistro({ tipo, cor, contabiliza }) {
    const corSegura = /^#[0-9A-Fa-f]{6}$/.test(cor ?? '') ? cor : COR_PADRAO;
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('aria-hidden', 'true');
    const forma = document.createElementNS(SVG_NS, tipo === 'agressao' ? 'path' : 'circle');
    if (tipo === 'agressao') {
        forma.setAttribute('d', 'M12 2.5 22 20.5H2z');
    } else {
        forma.setAttribute('cx', '12');
        forma.setAttribute('cy', '12');
        forma.setAttribute('r', '8.5');
    }
    forma.setAttribute('stroke-linejoin', 'round');
    if (contabiliza) {
        forma.setAttribute('fill', corSegura);
        forma.setAttribute('stroke', '#ffffff');
        forma.setAttribute('stroke-width', '2');
    } else {
        forma.setAttribute('fill', '#ffffff');
        forma.setAttribute('fill-opacity', '0.85');
        forma.setAttribute('stroke', corSegura);
        forma.setAttribute('stroke-width', '2.5');
        forma.setAttribute('stroke-dasharray', '3 2');
    }
    svg.append(forma);
    return svg;
}

/**
 * Ícone Leaflet de um registro (um novo por marcador).
 * @param {{tipo: string, cor?: string, contabiliza?: boolean}} registro - Dados do símbolo.
 * @returns {any} L.DivIcon.
 */
export function iconeRegistro(registro) {
    return leaflet().divIcon({
        html: simboloRegistro(registro),
        className: 'marcador-registro',
        iconSize: [26, 26],
        iconAnchor: [13, 13],
        popupAnchor: [0, -12],
    });
}

/**
 * Ícone de alfinete usado para marcar o local no formulário.
 * @returns {any} L.DivIcon.
 */
export function iconeLocal() {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 32');
    svg.setAttribute('aria-hidden', 'true');
    const pino = document.createElementNS(SVG_NS, 'path');
    pino.setAttribute('d', 'M12 1C6 1 1.5 5.5 1.5 11.3 1.5 19 12 31 12 31s10.5-12 10.5-19.7C22.5 5.5 18 1 12 1z');
    pino.setAttribute('fill', 'currentColor');
    pino.setAttribute('stroke', '#ffffff');
    pino.setAttribute('stroke-width', '2');
    const centro = document.createElementNS(SVG_NS, 'circle');
    centro.setAttribute('cx', '12');
    centro.setAttribute('cy', '11.5');
    centro.setAttribute('r', '4');
    centro.setAttribute('fill', '#ffffff');
    svg.append(pino, centro);
    return leaflet().divIcon({ html: svg, className: 'marcador-local', iconSize: [32, 42], iconAnchor: [16, 41] });
}

/**
 * Cria um marcador de registro.
 * @param {{latitude: number, longitude: number, tipo: string, status_cor?: string, status_contabiliza?: any}} registro
 * @param {HTMLElement} [conteudoPopup] - Conteúdo do pop-up (elemento DOM).
 * @returns {any} L.Marker.
 */
export function marcadorRegistro(registro, conteudoPopup) {
    const marcador = leaflet().marker([Number(registro.latitude), Number(registro.longitude)], {
        icon: iconeRegistro({
            tipo: registro.tipo,
            cor: registro.status_cor,
            contabiliza: Number(registro.status_contabiliza) === 1,
        }),
        keyboard: true,
        title: registro.protocolo ? `Protocolo ${registro.protocolo}` : '',
    });
    if (conteudoPopup) {
        marcador.bindPopup(conteudoPopup);
    }
    return marcador;
}

/**
 * Camada de calor (plugin Leaflet.heat).
 * @param {Array<Array<number>>} pontos - Lista de [latitude, longitude].
 * @returns {any} Camada de calor.
 */
export function camadaCalor(pontos) {
    return leaflet().heatLayer(pontos, { radius: 28, blur: 20, maxZoom: 16, minOpacity: 0.35 });
}

/**
 * Camada com os contornos dos bairros e o nome em dica.
 * @param {Array<{id: number, nome: string, geometria: Object}>} bairros - Bairros com GeoJSON.
 * @returns {any} L.GeoJSON.
 */
export function camadaBairros(bairros) {
    const colecao = {
        type: 'FeatureCollection',
        features: bairros.map((bairro) => ({ type: 'Feature', properties: { nome: bairro.nome }, geometry: bairro.geometria })),
    };
    return leaflet().geoJSON(colecao, {
        interactive: true,
        style: { color: '#0d5b4b', weight: 1.5, opacity: 0.8, fillOpacity: 0.04 },
        onEachFeature: (feicao, camada) => {
            const dica = document.createElement('span');
            dica.textContent = feicao.properties.nome;
            camada.bindTooltip(dica, { sticky: true });
        },
    });
}
