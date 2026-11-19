/**
 * Valores e rótulos dos enums do sistema (tipo, porte, condição, lesões...),
 * lidos uma vez de GET /api/opcoes e guardados em memória.
 * @module core/opcoes
 */

import { requisitar } from './api.js';

let promessaOpcoes = null;

/**
 * Busca as opções dos formulários (apenas uma requisição por página).
 * @returns {Promise<Object<string, Array<{valor: string, rotulo: string}>>>} Opções por grupo.
 */
export function carregarOpcoes() {
    promessaOpcoes ??= requisitar('/opcoes').catch((erro) => {
        promessaOpcoes = null;
        throw erro;
    });
    return promessaOpcoes;
}

/**
 * Rótulo legível de um valor de enum.
 * @param {Object<string, Array<{valor: string, rotulo: string}>>} opcoes - Resultado de carregarOpcoes().
 * @param {string} grupo - Grupo (ex.: "porte").
 * @param {string|null} valor - Valor guardado (ex.: "medio").
 * @returns {string} Rótulo (ex.: "Médio") ou o próprio valor se não houver.
 */
export function rotulo(opcoes, grupo, valor) {
    if (valor === null || valor === undefined) {
        return '';
    }
    return opcoes[grupo]?.find((opcao) => opcao.valor === valor)?.rotulo ?? String(valor);
}

/** Opções Sim/Não usadas nos campos booleanos (enviadas como "1"/"0"). */
export const OPCOES_SIM_NAO = Object.freeze([
    { valor: '1', rotulo: 'Sim' },
    { valor: '0', rotulo: 'Não' },
]);
