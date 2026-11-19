/**
 * Sessão do usuário no painel: confere o login em /api/auth/eu, guarda o
 * token CSRF e expõe a matriz de permissões (spec, seção 9).
 * A matriz aqui serve só para esconder botões; a barreira real fica no backend.
 * @module core/sessao
 */

import { definirTokenCsrf, ErroApi, irParaLogin, requisitar } from './api.js';

/** Perfis que podem executar cada grupo de ações (espelha backend/routes/api.php). */
export const PERMISSOES = Object.freeze({
    equipe: ['agente', 'saude', 'gestor', 'admin'],
    editaRegistro: ['agente', 'gestor', 'admin'],
    saude: ['saude', 'gestor', 'admin'],
    gestao: ['gestor', 'admin'],
    admin: ['admin'],
});

/**
 * Erro lançado quando o perfil do usuário não pode abrir a página.
 */
export class SemPermissaoError extends Error {
    constructor() {
        super('Seu perfil não tem permissão para acessar esta página.');
        this.name = 'SemPermissaoError';
    }
}

/**
 * Diz se o usuário pertence a um grupo de permissão.
 * @param {{perfil: string}} usuario - Usuário logado.
 * @param {keyof PERMISSOES} grupo - Grupo de permissão.
 * @returns {boolean} Verdadeiro se pode.
 */
export function pode(usuario, grupo) {
    return PERMISSOES[grupo]?.includes(usuario?.perfil) ?? false;
}

/**
 * Exige usuário logado (e, opcionalmente, um grupo de permissão).
 * Sem login, redireciona para a tela de login.
 * @param {keyof PERMISSOES} [grupo] - Grupo exigido pela página.
 * @returns {Promise<{id: number, nome: string, email: string, perfil: string, perfil_rotulo: string}>} Usuário.
 * @throws {SemPermissaoError} Quando o perfil não pode abrir a página.
 * @throws {ErroApi} Em falha de comunicação.
 */
export async function exigirSessao(grupo = 'equipe') {
    let dados;
    try {
        dados = await requisitar('/auth/eu');
    } catch (erro) {
        if (erro instanceof ErroApi && erro.status === 401) {
            irParaLogin();
        }
        throw erro;
    }
    definirTokenCsrf(dados.csrf_token);
    if (!pode(dados.usuario, grupo)) {
        throw new SemPermissaoError();
    }
    return dados.usuario;
}

/**
 * Encerra a sessão e volta para o login.
 * @returns {Promise<void>}
 */
export async function sair() {
    try {
        await requisitar('/auth/logout', { metodo: 'POST', redirecionarSeDeslogado: false });
    } finally {
        definirTokenCsrf(null);
        window.location.assign('/painel/login.html');
    }
}
