/**
 * Escolha do local da ocorrência: GPS do navegador (alta precisão) ou toque
 * no mapa, com marcador que pode ser arrastado. Se o GPS falhar ou for negado,
 * o mapa é a alternativa, com mensagem clara.
 * @module componentes/seletor-local
 */

import { criarMapa, iconeLocal } from './mapa.js';

const ZOOM_LOCAL = 17;
const TEMPO_LIMITE_GPS_MS = 15000;

const MENSAGENS_GPS = {
    1: 'Não foi possível usar o GPS porque a permissão foi negada. Toque no mapa para marcar o local.',
    2: 'Não foi possível descobrir sua localização agora. Toque no mapa para marcar o local.',
    3: 'O GPS demorou demais para responder. Tente de novo ou toque no mapa para marcar o local.',
};

/**
 * Monta o seletor de local.
 * @param {{elementoMapa: HTMLElement, botaoGps: HTMLButtonElement, elementoStatus: HTMLElement,
 *          aoMudar?: (local: {latitude: number, longitude: number}) => void,
 *          usarGpsAoAbrir?: boolean, valorInicial?: {latitude: number, longitude: number}|null}} config
 * @returns {{obter: () => ({latitude: number, longitude: number}|null), definir: (latitude: number, longitude: number) => void, limpar: () => void, mapa: any}}
 */
export function criarSeletorLocal({ elementoMapa, botaoGps, elementoStatus, aoMudar = () => {}, usarGpsAoAbrir = false, valorInicial = null }) {
    const mapa = criarMapa(elementoMapa);
    let marcador = null;
    let local = null;

    const avisar = (texto) => {
        elementoStatus.textContent = texto;
    };

    const definir = (latitude, longitude, { centralizar = true } = {}) => {
        local = { latitude: Number(latitude.toFixed(7)), longitude: Number(longitude.toFixed(7)) };
        if (!marcador) {
            marcador = window.L.marker([latitude, longitude], { icon: iconeLocal(), draggable: true, keyboard: true, title: 'Local marcado' });
            marcador.on('dragend', () => {
                const posicao = marcador.getLatLng();
                definir(posicao.lat, posicao.lng, { centralizar: false });
                avisar('Local ajustado no mapa.');
            });
            marcador.addTo(mapa);
        } else {
            marcador.setLatLng([latitude, longitude]);
        }
        if (centralizar) {
            mapa.setView([latitude, longitude], Math.max(mapa.getZoom(), ZOOM_LOCAL));
        }
        aoMudar(local);
    };

    const localizar = () => {
        if (!('geolocation' in navigator) || !window.isSecureContext) {
            avisar('O GPS não está disponível neste navegador ou endereço. Toque no mapa para marcar o local.');
            return;
        }
        avisar('Buscando sua localização...');
        botaoGps.disabled = true;
        navigator.geolocation.getCurrentPosition(
            (posicao) => {
                botaoGps.disabled = false;
                definir(posicao.coords.latitude, posicao.coords.longitude);
                const precisao = Math.round(posicao.coords.accuracy);
                avisar(`Localização encontrada (precisão de cerca de ${precisao} m). Se precisar, arraste o marcador.`);
            },
            (erro) => {
                botaoGps.disabled = false;
                avisar(MENSAGENS_GPS[erro.code] ?? MENSAGENS_GPS[2]);
            },
            { enableHighAccuracy: true, timeout: TEMPO_LIMITE_GPS_MS, maximumAge: 0 }
        );
    };

    mapa.on('click', (evento) => {
        definir(evento.latlng.lat, evento.latlng.lng, { centralizar: false });
        avisar('Local marcado no mapa. Arraste o marcador para ajustar.');
    });
    botaoGps.addEventListener('click', localizar);

    if (valorInicial) {
        definir(Number(valorInicial.latitude), Number(valorInicial.longitude));
    } else if (usarGpsAoAbrir) {
        localizar();
    }

    return {
        obter: () => local,
        definir: (latitude, longitude) => definir(latitude, longitude),
        limpar: () => {
            marcador?.remove();
            marcador = null;
            local = null;
            avisar('');
        },
        mapa,
    };
}
