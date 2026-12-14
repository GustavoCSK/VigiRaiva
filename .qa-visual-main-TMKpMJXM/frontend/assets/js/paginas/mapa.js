/**
 * Página painel/mapa.html: mapa de pontos e mapa de calor com os filtros RN11.
 * Aplica RN01: registros com status que não contabiliza aparecem com marcador
 * diferenciado; o mapa de calor usa só agressões com status que contabiliza.
 * @module paginas/mapa
 */

import { requisitar } from '../core/api.js';
import { $, criar, mostrarAviso, selo, substituir } from '../core/dom.js';
import { formatarDataHora, formatarNumero, nomeBairro } from '../core/formatadores.js';
import { carregarOpcoes, rotulo } from '../core/opcoes.js';
import { criarFiltros } from '../componentes/filtros.js';
import { camadaBairros, camadaCalor, criarMapa, marcadorRegistro, simboloRegistro } from '../componentes/mapa.js';
import { iniciarPainel } from '../componentes/menu-painel.js';

const COR_LEGENDA = '#57534E';

const estado = {
    mapa: null,
    opcoes: null,
    registros: [],
    modo: 'pontos',
    camadaAtual: null,
    contornos: null,
    primeiraCarga: true,
};

/**
 * Conteúdo do pop-up de um registro (elementos DOM, sem HTML em texto).
 * @param {Object} registro - Registro do mapa.
 * @returns {HTMLElement} Conteúdo.
 */
function popupRegistro(registro) {
    return criar('div', { classe: 'popup-registro' }, [
        criar('strong', { texto: `Protocolo ${registro.protocolo}` }),
        criar('span', { texto: rotulo(estado.opcoes, 'tipo', registro.tipo) }),
        criar('span', { texto: formatarDataHora(registro.data_hora_ocorrencia) }),
        criar('span', { texto: nomeBairro(registro.bairro_nome) }),
        criar('span', {}, selo(registro.status_nome, registro.status_cor)),
        criar('a', { href: `/painel/registro.html?id=${registro.id}`, texto: 'Abrir registro' }),
    ]);
}

/**
 * Redesenha a camada conforme o modo (pontos ou calor).
 */
function desenhar() {
    const L = window.L;
    estado.camadaAtual?.remove();
    const resumo = $('#resumo-mapa');
    if (estado.modo === 'calor') {
        const pontos = estado.registros
            .filter((registro) => registro.tipo === 'agressao' && Number(registro.status_contabiliza) === 1)
            .map((registro) => [Number(registro.latitude), Number(registro.longitude)]);
        estado.camadaAtual = camadaCalor(pontos).addTo(estado.mapa);
        resumo.textContent = `Mapa de calor com ${formatarNumero(pontos.length)} agressões que contam nas estatísticas.`;
        return;
    }
    const grupo = L.layerGroup(estado.registros.map((registro) => marcadorRegistro(registro, popupRegistro(registro))));
    estado.camadaAtual = grupo.addTo(estado.mapa);
    const agressoes = estado.registros.filter((registro) => registro.tipo === 'agressao').length;
    resumo.textContent = `${formatarNumero(estado.registros.length)} registros no mapa: ${formatarNumero(agressoes)} agressões e ${formatarNumero(estado.registros.length - agressoes)} avistamentos.`;
}

/**
 * Busca os registros com os filtros e redesenha o mapa.
 * @param {Object} filtros - Valores dos filtros.
 * @returns {Promise<void>}
 */
async function carregar(filtros) {
    const aviso = $('#aviso-pagina');
    try {
        estado.registros = await requisitar('/registros/mapa', { query: filtros });
        aviso.replaceChildren();
    } catch (erro) {
        mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível carregar o mapa.');
        return;
    }
    desenhar();
    if (estado.primeiraCarga && estado.registros.length) {
        const limites = window.L.latLngBounds(estado.registros.map((registro) => [Number(registro.latitude), Number(registro.longitude)]));
        estado.mapa.fitBounds(limites, { padding: [32, 32], maxZoom: 16 });
    }
    estado.primeiraCarga = false;
}

/**
 * Troca entre pontos e calor.
 * @param {'pontos'|'calor'} modo - Novo modo.
 */
function trocarModo(modo) {
    estado.modo = modo;
    $('#modo-pontos').setAttribute('aria-pressed', String(modo === 'pontos'));
    $('#modo-calor').setAttribute('aria-pressed', String(modo === 'calor'));
    $('#modo-pontos').classList.toggle('botao--primario', modo === 'pontos');
    $('#modo-calor').classList.toggle('botao--primario', modo === 'calor');
    desenhar();
}

/**
 * Liga ou desliga os contornos dos bairros (carregados só quando pedidos).
 * @param {boolean} mostrar - Mostrar ou esconder.
 * @returns {Promise<void>}
 */
async function alternarBairros(mostrar) {
    if (!mostrar) {
        estado.contornos?.remove();
        return;
    }
    try {
        estado.contornos ??= camadaBairros(await requisitar('/bairros', { query: { geometria: 1 } }));
        estado.contornos.addTo(estado.mapa);
        estado.contornos.bringToBack();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar os bairros.');
    }
}

/**
 * Legenda dos símbolos do mapa.
 */
function montarLegenda() {
    const item = (simbolo, texto) => criar('span', { classe: 'legenda__item' }, [simbolo, texto]);
    substituir($('#legenda'), [
        item(simboloRegistro({ tipo: 'avistamento', cor: COR_LEGENDA, contabiliza: true }), 'Avistamento'),
        item(simboloRegistro({ tipo: 'agressao', cor: COR_LEGENDA, contabiliza: true }), 'Agressão/mordida'),
        item(simboloRegistro({ tipo: 'avistamento', cor: COR_LEGENDA, contabiliza: false }), 'Status que não conta nas estatísticas (ex.: Pendente)'),
        criar('span', { classe: 'legenda__item', texto: 'A cor do marcador é a cor do status.' }),
    ]);
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    if (!(await iniciarPainel('mapa'))) {
        return;
    }
    estado.mapa = criarMapa($('#mapa'));
    montarLegenda();
    $('#modo-pontos').addEventListener('click', () => trocarModo('pontos'));
    $('#modo-calor').addEventListener('click', () => trocarModo('calor'));
    $('#mostrar-bairros').addEventListener('change', (evento) => alternarBairros(evento.target.checked));
    $('#modo-pontos').classList.add('botao--primario');
    try {
        estado.opcoes = await carregarOpcoes();
        const filtros = await criarFiltros($('#filtros'), { chave: 'mapa', aoAplicar: carregar });
        await carregar(filtros.valores());
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar o mapa.');
    }
}

iniciar();
