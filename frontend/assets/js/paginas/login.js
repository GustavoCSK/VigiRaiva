/**
 * Página painel/login.html: entrada da equipe.
 * Depois do login volta para a página pedida (?volta=) ou para o início.
 * @module paginas/login
 */

import { ErroApi, requisitar } from '../core/api.js';
import { $, definirEnviando, exibirErros, limparErros, mostrarAviso } from '../core/dom.js';

const PAGINA_INICIAL = '/painel/inicio.html';

/**
 * Destino depois do login. Só aceita caminhos do próprio painel, para que o
 * parâmetro ?volta= não sirva para levar o usuário a outro site.
 * @returns {string} Caminho de destino.
 */
function destino() {
    const volta = new URLSearchParams(window.location.search).get('volta') ?? '';
    return /^\/painel\/[\w-]+\.html(\?[\w=&%.-]*)?$/.test(volta) && !volta.startsWith('/painel/login.html') ? volta : PAGINA_INICIAL;
}

/**
 * Se já houver sessão ativa, pula direto para o painel.
 * @returns {Promise<void>}
 */
async function verificarSessaoAtiva() {
    try {
        await requisitar('/auth/eu', { redirecionarSeDeslogado: false });
        window.location.replace(destino());
    } catch {
        // Sem sessão: continua na tela de login.
    }
}

/**
 * Envia o login.
 * @param {SubmitEvent} evento - Envio do formulário.
 * @returns {Promise<void>}
 */
async function entrar(evento) {
    evento.preventDefault();
    const formulario = /** @type {HTMLFormElement} */ (evento.currentTarget);
    const aviso = $('#aviso-login');
    const botaoEntrar = $('#botao-entrar');
    limparErros(formulario);
    aviso.replaceChildren();
    const dados = new FormData(formulario);
    definirEnviando(botaoEntrar, true, 'Entrando...');
    try {
        await requisitar('/auth/login', {
            metodo: 'POST',
            corpo: { email: String(dados.get('email') ?? ''), senha: String(dados.get('senha') ?? '') },
            redirecionarSeDeslogado: false,
        });
        window.location.assign(destino());
    } catch (erro) {
        definirEnviando(botaoEntrar, false);
        if (erro instanceof ErroApi && Object.keys(erro.campos).length) {
            exibirErros(formulario, erro, aviso);
            return;
        }
        mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível entrar.');
        $('#campo-senha').select();
    }
}

if (new URLSearchParams(window.location.search).has('volta')) {
    mostrarAviso($('#aviso-login'), 'info', 'Faça login para continuar.');
}
$('#formulario-login').addEventListener('submit', entrar);
verificarSessaoAtiva();
