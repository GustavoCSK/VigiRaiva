/**
 * Cliente HTTP da API do Vigiraiva.
 * Centraliza base URL, envio do token CSRF, conversão de JSON e tratamento de erros.
 * Toda comunicação com o backend passa por aqui.
 * @module core/api
 */

const BASE_API = '/api';
const PAGINA_LOGIN = '/painel/login.html';
const METODOS_SEGUROS = new Set(['GET', 'HEAD']);

let tokenCsrf = null;

/**
 * Erro devolvido pela API (ou falha de rede).
 */
export class ErroApi extends Error {
    /**
     * @param {number} status - Código HTTP (0 para falha de rede).
     * @param {string} codigo - Código do erro (ex.: "VALIDACAO").
     * @param {string} mensagem - Mensagem legível.
     * @param {Object<string, string>} [campos] - Mensagem por campo.
     */
    constructor(status, codigo, mensagem, campos = {}) {
        super(mensagem);
        this.name = 'ErroApi';
        this.status = status;
        this.codigo = codigo;
        this.mensagem = mensagem;
        this.campos = campos;
    }
}

/**
 * Guarda o token CSRF da sessão; ele vai no cabeçalho X-CSRF-Token de toda
 * requisição que altera dados.
 * @param {string|null} token - Token recebido no login ou em /auth/eu.
 */
export function definirTokenCsrf(token) {
    tokenCsrf = token;
}

/**
 * Monta a query string, ignorando valores vazios. Listas viram "1,2,3".
 * @param {Object<string, any>} [parametros] - Parâmetros.
 * @returns {string} Query string sem "?" (pode ser vazia).
 */
export function montarQuery(parametros = {}) {
    const busca = new URLSearchParams();
    for (const [chave, valor] of Object.entries(parametros)) {
        if (valor === null || valor === undefined || valor === '') {
            continue;
        }
        if (Array.isArray(valor)) {
            if (valor.length) {
                busca.set(chave, valor.join(','));
            }
            continue;
        }
        busca.set(chave, String(valor));
    }
    return busca.toString();
}

/**
 * Envia uma requisição para a API e devolve o campo `dados` da resposta.
 * @param {string} caminho - Caminho a partir de /api (ex.: "/registros").
 * @param {{metodo?: string, corpo?: Object|FormData, query?: Object, redirecionarSeDeslogado?: boolean}} [opcoes]
 * @returns {Promise<any>} Conteúdo de `dados` (null quando a resposta é 204).
 * @throws {ErroApi} Quando a API responde com erro.
 */
export async function requisitar(caminho, opcoes = {}) {
    const envelope = await lerJson(await enviar(caminho, opcoes), opcoes);
    return envelope.dados;
}

/**
 * Igual a requisitar(), mas devolve também os dados de paginação.
 * @param {string} caminho - Caminho a partir de /api.
 * @param {{query?: Object}} [opcoes]
 * @returns {Promise<{dados: Array<any>, paginacao: {pagina: number, por_pagina: number, total: number}}>}
 * @throws {ErroApi} Quando a API responde com erro.
 */
export async function requisitarPaginado(caminho, opcoes = {}) {
    const envelope = await lerJson(await enviar(caminho, opcoes), opcoes);
    return { dados: envelope.dados ?? [], paginacao: envelope.paginacao ?? { pagina: 1, por_pagina: 0, total: 0 } };
}

/**
 * Baixa um arquivo gerado pela API (ex.: CSV do relatório).
 * @param {string} caminho - Caminho a partir de /api.
 * @param {{metodo?: string, corpo?: Object}} [opcoes]
 * @returns {Promise<{arquivo: Blob, nome: string}>} Conteúdo e nome sugerido.
 * @throws {ErroApi} Quando a API responde com erro.
 */
export async function baixarArquivo(caminho, opcoes = {}) {
    const resposta = await enviar(caminho, opcoes);
    if (!resposta.ok) {
        await lerJson(resposta, opcoes);
    }
    const disposicao = resposta.headers.get('Content-Disposition') ?? '';
    const nome = /filename="([^"]+)"/.exec(disposicao)?.[1] ?? 'arquivo';
    return { arquivo: await resposta.blob(), nome };
}

/**
 * Faz o fetch com cabeçalhos padrão e CSRF.
 * @param {string} caminho - Caminho a partir de /api.
 * @param {{metodo?: string, corpo?: Object|FormData, query?: Object}} opcoes
 * @returns {Promise<Response>} Resposta bruta.
 * @throws {ErroApi} Em falha de rede.
 */
async function enviar(caminho, { metodo = 'GET', corpo, query } = {}) {
    const consulta = query ? montarQuery(query) : '';
    const url = BASE_API + caminho + (consulta ? `?${consulta}` : '');
    const cabecalhos = { Accept: 'application/json' };
    let corpoFinal;
    if (corpo instanceof FormData) {
        corpoFinal = corpo;
    } else if (corpo !== undefined) {
        cabecalhos['Content-Type'] = 'application/json';
        corpoFinal = JSON.stringify(corpo);
    }
    if (!METODOS_SEGUROS.has(metodo) && tokenCsrf) {
        cabecalhos['X-CSRF-Token'] = tokenCsrf;
    }
    try {
        return await fetch(url, { method: metodo, headers: cabecalhos, body: corpoFinal, credentials: 'same-origin' });
    } catch {
        throw new ErroApi(0, 'REDE', 'Não foi possível falar com o servidor. Verifique a conexão e tente de novo.');
    }
}

/**
 * Converte a resposta em JSON ou lança ErroApi.
 * Uma resposta 401 dentro do painel leva para a tela de login.
 * @param {Response} resposta - Resposta do fetch.
 * @param {{redirecionarSeDeslogado?: boolean}} opcoes
 * @returns {Promise<{dados?: any, paginacao?: Object}>} Envelope da API.
 * @throws {ErroApi} Quando o status não é de sucesso.
 */
async function lerJson(resposta, { redirecionarSeDeslogado = true } = {}) {
    if (resposta.status === 204) {
        return { dados: null };
    }
    let conteudo = null;
    try {
        conteudo = await resposta.json();
    } catch {
        conteudo = null;
    }
    if (resposta.ok && conteudo) {
        return conteudo;
    }
    const erro = conteudo?.erro ?? {};
    if (resposta.status === 401 && redirecionarSeDeslogado) {
        irParaLogin();
    }
    throw new ErroApi(
        resposta.status,
        erro.codigo ?? 'ERRO',
        erro.mensagem ?? 'Ocorreu um erro inesperado. Tente novamente em instantes.',
        erro.campos ?? {}
    );
}

/**
 * Leva para a tela de login guardando a página atual para voltar depois.
 */
export function irParaLogin() {
    const { pathname, search } = window.location;
    if (!pathname.startsWith('/painel/') || pathname === PAGINA_LOGIN) {
        return;
    }
    window.location.assign(`${PAGINA_LOGIN}?volta=${encodeURIComponent(pathname + search)}`);
}
