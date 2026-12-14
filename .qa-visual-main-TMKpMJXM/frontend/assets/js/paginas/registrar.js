/**
 * Página pública registrar.html: formulário anônimo (tipo via ?tipo=).
 * Aplica RN04: não usa sessão e não cria cookie. O único script de terceiros
 * possível é o anti-robô do Cloudflare Turnstile, e só quando estiver configurado.
 * Aplica RN07: mostra o protocolo em destaque ao final do envio.
 * @module paginas/registrar
 */

import { requisitar } from '../core/api.js';
import { $, criar, mostrarAviso } from '../core/dom.js';
import { carregarOpcoes } from '../core/opcoes.js';
import { montarFormularioRegistro } from '../componentes/formulario-registro.js';
import { AVISO_PRIVACIDADE, montarTurnstile } from '../componentes/turnstile.js';

const TITULOS = {
    agressao: 'Registrar agressão ou mordida',
    avistamento: 'Registrar cão avistado',
};

/**
 * Troca o título da página conforme o tipo escolhido.
 * @param {string|null} tipo - Tipo de registro.
 */
function atualizarTitulo(tipo) {
    const titulo = TITULOS[tipo] ?? 'Registrar ocorrência';
    $('#titulo-formulario').textContent = titulo;
    document.title = `${titulo} | Vigiraiva`;
}

/**
 * Mostra a tela de sucesso com o protocolo.
 * @param {string} protocolo - Número de protocolo devolvido pela API.
 */
function mostrarSucesso(protocolo) {
    $('#tela-formulario').hidden = true;
    $('#numero-protocolo').textContent = protocolo;
    $('#tela-sucesso').hidden = false;
    window.scrollTo({ top: 0 });
    $('#titulo-sucesso').focus();
}

/**
 * Copia o protocolo para a área de transferência.
 * @returns {Promise<void>}
 */
async function copiarProtocolo() {
    const status = $('#status-copia');
    const numero = $('#numero-protocolo').textContent ?? '';
    try {
        await navigator.clipboard.writeText(numero);
        status.textContent = 'Protocolo copiado.';
    } catch {
        const selecao = window.getSelection();
        const intervalo = document.createRange();
        intervalo.selectNodeContents($('#numero-protocolo'));
        selecao?.removeAllRanges();
        selecao?.addRange(intervalo);
        status.textContent = 'Não foi possível copiar automaticamente. O número foi selecionado para você copiar.';
    }
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    const tipoInicial = new URLSearchParams(window.location.search).get('tipo');
    const formulario = $('#formulario-registro');
    atualizarTitulo(tipoInicial);
    $('#copiar-protocolo').addEventListener('click', copiarProtocolo);
    $('#novo-registro').href = `/registrar.html${tipoInicial ? `?tipo=${encodeURIComponent(tipoInicial)}` : ''}`;

    let opcoes;
    try {
        opcoes = await carregarOpcoes();
    } catch (erro) {
        mostrarAviso($('#aviso-carregamento'), 'erro', erro.mensagem ?? 'Não foi possível abrir o formulário. Recarregue a página.');
        return;
    }

    let antiRobo = null;
    montarFormularioRegistro(formulario, {
        modo: 'publico',
        opcoes,
        tipoInicial: TITULOS[tipoInicial] ? tipoInicial : null,
        textoEnviar: 'Enviar registro',
        aoEnviar: async (dados) => {
            try {
                const resposta = await requisitar('/publico/registros', { metodo: 'POST', corpo: dados });
                mostrarSucesso(resposta.protocolo);
            } catch (erro) {
                antiRobo?.reiniciar();
                throw erro;
            }
        },
    });
    if (opcoes.turnstile_site_key) {
        const contenedor = criar('div', { 'aria-label': 'Verificação anti-robô' });
        formulario.querySelector('button[type="submit"]')?.before(contenedor);
        $('.publico__rodape-interno').append(criar('p', { texto: AVISO_PRIVACIDADE }));
        try {
            antiRobo = await montarTurnstile(contenedor, opcoes.turnstile_site_key);
        } catch (erro) {
            mostrarAviso(contenedor, 'erro', `${erro.message} Recarregue a página para tentar de novo.`);
        }
    }
    formulario.addEventListener('change', (evento) => {
        if (evento.target.name === 'tipo') {
            atualizarTitulo(evento.target.value);
        }
    });
}

iniciar();
