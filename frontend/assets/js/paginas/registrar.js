/**
 * Página pública registrar.html: formulário anônimo (tipo via ?tipo=).
 * Aplica RN04: não usa sessão, não cria cookie e não carrega script de terceiros.
 * Aplica RN07: mostra o protocolo em destaque ao final do envio.
 * @module paginas/registrar
 */

import { requisitar } from '../core/api.js';
import { $, mostrarAviso } from '../core/dom.js';
import { carregarOpcoes } from '../core/opcoes.js';
import { montarFormularioRegistro } from '../componentes/formulario-registro.js';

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

    montarFormularioRegistro(formulario, {
        modo: 'publico',
        opcoes,
        tipoInicial: TITULOS[tipoInicial] ? tipoInicial : null,
        textoEnviar: 'Enviar registro',
        aoEnviar: async (dados) => {
            const resposta = await requisitar('/publico/registros', { metodo: 'POST', corpo: dados });
            mostrarSucesso(resposta.protocolo);
        },
    });
    formulario.addEventListener('change', (evento) => {
        if (evento.target.name === 'tipo') {
            atualizarTitulo(evento.target.value);
        }
    });
}

iniciar();
