/**
 * Verificação anti-robô do Cloudflare Turnstile ("Não sou um robô").
 * Só é carregada quando o backend informa a chave do site em GET /api/opcoes
 * (turnstile_site_key); sem chave, nada de terceiros é carregado.
 * O widget acrescenta ao formulário o campo oculto "cf-turnstile-response",
 * que o backend confere junto ao Cloudflare.
 * @module componentes/turnstile
 */

import { criar } from '../core/dom.js';

const ENDERECO_SCRIPT = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';

/** Texto de privacidade exibido quando a verificação está ligada. */
export const AVISO_PRIVACIDADE = 'Proteção anti-robô: o formulário usa o Cloudflare Turnstile. Ao carregá-lo, seu navegador se conecta aos servidores do Cloudflare, que recebem o seu endereço de internet. O Vigiraiva não envia nem guarda essa informação.';

let promessaScript = null;

/**
 * Carrega o script do Turnstile uma única vez.
 * @returns {Promise<void>}
 */
function carregarScript() {
    promessaScript ??= new Promise((resolver, rejeitar) => {
        const script = criar('script', { src: ENDERECO_SCRIPT, async: true, defer: true });
        script.addEventListener('load', () => resolver());
        script.addEventListener('error', () => {
            promessaScript = null;
            script.remove();
            rejeitar(new Error('Não foi possível carregar a verificação anti-robô.'));
        });
        document.head.append(script);
    });
    return promessaScript;
}

/**
 * Mostra o widget dentro de um contêiner (que deve ficar dentro do formulário).
 * @param {HTMLElement} contenedor - Onde o widget aparece.
 * @param {string|null|undefined} chaveSite - Chave pública; vazia = desligado.
 * @returns {Promise<{reiniciar: () => void}|null>} Controle do widget, ou null se desligado.
 */
export async function montarTurnstile(contenedor, chaveSite) {
    if (!chaveSite) {
        return null;
    }
    contenedor.classList.add('turnstile');
    await carregarScript();
    const id = window.turnstile.render(contenedor, {
        sitekey: chaveSite,
        language: 'pt-br',
        theme: 'auto',
    });
    return {
        // O token vale para um único envio: depois de um erro, pede outro.
        reiniciar: () => window.turnstile.reset(id),
    };
}
