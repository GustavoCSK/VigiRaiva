/**
 * Página painel/inicio.html: cartões-resumo e alertas de agressão lidos e
 * não lidos (RN03).
 * @module paginas/inicio
 */

import { requisitar, requisitarPaginado } from '../core/api.js';
import { $, criar, linkBotao, mostrarAviso, substituir } from '../core/dom.js';
import { diasAtras, formatarNumero } from '../core/formatadores.js';
import { criarListaAlertas } from '../componentes/alertas.js';
import { guardar as guardarFiltros } from '../componentes/filtros.js';
import { atualizarContagemAlertas, iniciarPainel } from '../componentes/menu-painel.js';

const DIAS_RESUMO = 30;

/**
 * Total de uma lista paginada sem trazer os itens.
 * @param {string} caminho - Rota da API.
 * @param {Object} query - Filtros.
 * @returns {Promise<number>} Total.
 */
async function contar(caminho, query) {
    const { paginacao } = await requisitarPaginado(caminho, { query: { ...query, por_pagina: 1 } });
    return paginacao.total;
}

/**
 * Cartão com um número de destaque e um atalho.
 * @param {string} rotulo - O que o número representa.
 * @param {number} valor - Número.
 * @param {HTMLElement} atalho - Link de ação.
 * @returns {HTMLElement} Cartão.
 */
function cartaoNumero(rotulo, valor, atalho) {
    return criar('div', { classe: 'cartao cartao--numero' }, [
        criar('p', { classe: 'cartao__numero', texto: formatarNumero(valor) }),
        criar('p', { classe: 'cartao__rotulo', texto: rotulo }),
        criar('div', { classe: 'acoes' }, atalho),
    ]);
}

/**
 * Monta os cartões-resumo.
 * @returns {Promise<void>}
 */
async function montarResumo() {
    const contenedor = $('#resumo');
    const statusLista = await requisitar('/status');
    const pendente = statusLista.find((status) => status.chave_sistema === 'pendente');
    const semRejeitado = statusLista.filter((status) => status.chave_sistema !== 'rejeitado').map((status) => String(status.id));
    const periodo = { data_inicio: diasAtras(DIAS_RESUMO), data_fim: '' };

    const [pendentes, agressoes, animais] = await Promise.all([
        contar('/registros', { status_id: pendente ? [pendente.id] : [] }),
        contar('/registros', { ...periodo, tipo: 'agressao', status_id: semRejeitado }),
        contar('/animais', {}),
    ]);

    const verPendentes = linkBotao('Ver fila', '/painel/registros.html', { pequeno: true });
    verPendentes.addEventListener('click', () => guardarFiltros('registros', {
        data_inicio: '', data_fim: '', bairro_id: '', tipo: '', porte: '', status_id: pendente ? [String(pendente.id)] : [],
    }));
    const verAgressoes = linkBotao('Ver agressões', '/painel/registros.html', { pequeno: true });
    verAgressoes.addEventListener('click', () => guardarFiltros('registros', {
        ...periodo, bairro_id: '', tipo: 'agressao', porte: '', status_id: semRejeitado,
    }));

    substituir(contenedor, [
        cartaoNumero('Registros pendentes de triagem', pendentes, verPendentes),
        cartaoNumero(`Agressões nos últimos ${DIAS_RESUMO} dias`, agressoes, verAgressoes),
        cartaoNumero('Animais cadastrados', animais, linkBotao('Ver animais', '/painel/animais.html', { pequeno: true })),
    ]);
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    const usuario = await iniciarPainel('inicio');
    if (!usuario) {
        return;
    }
    $('#subtitulo').textContent = `Olá, ${usuario.nome}.`;
    criarListaAlertas($('#lista-alertas'), { aoMudar: atualizarContagemAlertas });
    try {
        await montarResumo();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar o resumo.');
    }
}

iniciar();
