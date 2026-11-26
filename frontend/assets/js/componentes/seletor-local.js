/**
 * Escolha do local da ocorrência: GPS do navegador (alta precisão) ou toque
 * no mapa, com marcador que pode ser arrastado. Se o GPS falhar ou for negado,
 * o mapa é a alternativa, com mensagem clara.
 * @module componentes/seletor-local
 */

import { criarMapa, iconeLocal } from './mapa.js';

const ZOOM_LOCAL = 17;
const TEMPO_LIMITE_GPS_MS = 15000;
/** Acima disso (em metros) a posição é só uma estimativa (Wi-Fi/internet, não GPS). */
const PRECISAO_BOA_M = 200;

const AVISO_FORA_DO_MUNICIPIO =
    'A localização que o aparelho informou fica fora de Canoinhas. Em computadores ela costuma ser estimada pela internet e não é confiável. Toque no mapa para marcar o local.';

/**
 * O "timeout" do navegador só começa a contar depois que a permissão é dada.
 * Se o pedido fica parado (ex.: localização desligada no Windows ou aviso de
 * permissão ignorado), este limite próprio libera o botão e explica o motivo.
 */
const TEMPO_MAXIMO_PEDIDO_MS = TEMPO_LIMITE_GPS_MS + 5000;

const AVISO_SEM_RESPOSTA =
    'O navegador não respondeu ao pedido de localização. Ative a localização do aparelho (no computador: Configurações > Privacidade > Localização) e permita para este site, ou toque no mapa em cima do local.';

const MENSAGENS_GPS = {
    1: 'A localização está desligada ou não foi permitida. Ative a localização do aparelho e permita para este site, ou toque no mapa em cima do local.',
    2: 'Não foi possível descobrir sua localização agora. Confira se a localização do aparelho está ativada, ou toque no mapa em cima do local.',
    3: 'O GPS demorou demais para responder. Tente de novo ou toque no mapa para marcar o local.',
};

/**
 * Monta o seletor de local.
 * @param {{elementoMapa: HTMLElement, botaoGps: HTMLButtonElement, elementoStatus: HTMLElement,
 *          aoMudar?: (local: {latitude: number, longitude: number}) => void,
 *          usarGpsAoAbrir?: boolean, valorInicial?: {latitude: number, longitude: number}|null,
 *          limites?: {min_lat: number, max_lat: number, min_lng: number, max_lng: number}|null}} config
 *          limites: caixa do município (de /api/opcoes); pontos fora dela são recusados na hora.
 * @returns {{obter: () => ({latitude: number, longitude: number}|null), definir: (latitude: number, longitude: number) => void, limpar: () => void, mapa: any}}
 */
export function criarSeletorLocal({ elementoMapa, botaoGps, elementoStatus, aoMudar = () => {}, usarGpsAoAbrir = false, valorInicial = null, limites = null }) {
    const mapa = criarMapa(elementoMapa);
    let marcador = null;
    let local = null;

    const avisar = (texto) => {
        elementoStatus.textContent = texto;
    };

    /** Sem limites conhecidos, aceita tudo (o servidor confere de novo). */
    const dentroDoMunicipio = (latitude, longitude) =>
        !limites
        || (latitude >= limites.min_lat && latitude <= limites.max_lat
            && longitude >= limites.min_lng && longitude <= limites.max_lng);

    const definir = (latitude, longitude, { centralizar = true } = {}) => {
        local = { latitude: Number(latitude.toFixed(7)), longitude: Number(longitude.toFixed(7)) };
        if (!marcador) {
            marcador = window.L.marker([latitude, longitude], { icon: iconeLocal(), draggable: true, keyboard: true, title: 'Local marcado' });
            marcador.on('dragend', () => {
                const posicao = marcador.getLatLng();
                if (!dentroDoMunicipio(posicao.lat, posicao.lng)) {
                    // Volta para o último ponto válido.
                    marcador.setLatLng([local.latitude, local.longitude]);
                    avisar('Esse ponto fica fora de Canoinhas. O marcador voltou para o local anterior.');
                    return;
                }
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
        avisar('Buscando sua localização... Se o navegador perguntar, permita o acesso. Você também pode tocar no mapa.');
        botaoGps.disabled = true;
        let respondeu = false;
        let expirou = false;
        const vigia = setTimeout(() => {
            if (!respondeu) {
                expirou = true;
                botaoGps.disabled = false;
                // Não apaga um local que a pessoa já marcou tocando no mapa.
                avisar(local ? 'Local marcado no mapa. Arraste o marcador para ajustar.' : AVISO_SEM_RESPOSTA);
            }
        }, TEMPO_MAXIMO_PEDIDO_MS);
        const concluir = () => {
            respondeu = true;
            clearTimeout(vigia);
        };
        navigator.geolocation.getCurrentPosition(
            (posicao) => {
                concluir();
                botaoGps.disabled = false;
                if (expirou && local) {
                    return; // Resposta atrasada: não mexe no local que a pessoa já marcou.
                }
                const { latitude, longitude, accuracy } = posicao.coords;
                if (!dentroDoMunicipio(latitude, longitude)) {
                    // Não leva o mapa para outra cidade: ele continua em Canoinhas.
                    avisar(AVISO_FORA_DO_MUNICIPIO);
                    return;
                }
                definir(latitude, longitude);
                const precisao = Math.round(accuracy);
                avisar(precisao > PRECISAO_BOA_M
                    ? `A localização é aproximada (erro de até ${precisao >= 1000 ? `${(precisao / 1000).toLocaleString('pt-BR', { maximumFractionDigits: 1 })} km` : `${precisao} m`}). Confira no mapa e arraste o marcador até o local certo.`
                    : `Localização encontrada (precisão de cerca de ${precisao} m). Se precisar, arraste o marcador.`);
            },
            (erro) => {
                concluir();
                botaoGps.disabled = false;
                avisar(MENSAGENS_GPS[erro.code] ?? MENSAGENS_GPS[2]);
            },
            { enableHighAccuracy: true, timeout: TEMPO_LIMITE_GPS_MS, maximumAge: 0 }
        );
    };

    mapa.on('click', (evento) => {
        if (!dentroDoMunicipio(evento.latlng.lat, evento.latlng.lng)) {
            avisar('Esse ponto fica fora de Canoinhas. Só é possível registrar ocorrências dentro do município.');
            return;
        }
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
