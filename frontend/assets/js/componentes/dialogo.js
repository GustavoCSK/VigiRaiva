/**
 * Diálogos modais com <dialog>: confirmação (com botão de perigo para
 * exclusões) e formulário com envio, erros por campo e indicador de progresso.
 * @module componentes/dialogo
 */

import { ErroApi } from '../core/api.js';
import { botao, criar, definirEnviando, exibirErros, gerarId, limparErros, mostrarAviso } from '../core/dom.js';

/**
 * Cria um <dialog> no fim da página e o remove ao fechar.
 * @param {string} titulo - Título do diálogo.
 * @param {Array<Node>} conteudo - Conteúdo do corpo.
 * @returns {HTMLDialogElement} Diálogo (ainda fechado).
 */
function montarDialogo(titulo, conteudo) {
    const idTitulo = gerarId('dialogo-titulo');
    const dialogo = criar('dialog', { classe: 'dialogo', 'aria-labelledby': idTitulo }, [
        criar('div', { classe: 'dialogo__corpo' }, [criar('h2', { id: idTitulo, texto: titulo }), conteudo]),
    ]);
    dialogo.addEventListener('close', () => dialogo.remove());
    document.body.append(dialogo);
    return dialogo;
}

/**
 * Pede confirmação ao usuário.
 * @param {{titulo: string, mensagem: string|Array<Node|string>, textoConfirmar?: string, perigo?: boolean}} config
 * @returns {Promise<boolean>} Verdadeiro se confirmou.
 */
export function confirmar({ titulo, mensagem, textoConfirmar = 'Confirmar', perigo = false }) {
    return new Promise((resolver) => {
        let confirmado = false;
        const botaoCancelar = botao('Cancelar', { aoClicar: () => dialogo.close() });
        const botaoConfirmar = botao(textoConfirmar, {
            variante: perigo ? 'perigo' : 'primario',
            icone: perigo ? 'lixeira' : null,
            aoClicar: () => {
                confirmado = true;
                dialogo.close();
            },
        });
        const dialogo = montarDialogo(titulo, [
            criar('div', {}, Array.isArray(mensagem) ? mensagem : criar('p', { texto: mensagem })),
            criar('div', { classe: 'dialogo__acoes' }, [botaoCancelar, botaoConfirmar]),
        ]);
        dialogo.addEventListener('close', () => resolver(confirmado));
        dialogo.showModal();
        botaoCancelar.focus();
    });
}

/**
 * Mostra um conteúdo só para leitura, com o botão "Fechar".
 * @param {{titulo: string, conteudo: Array<Node>|Node}} config
 * @returns {Promise<void>} Resolvida ao fechar.
 */
export function mostrarDialogo({ titulo, conteudo }) {
    return new Promise((resolver) => {
        const fechar = botao('Fechar', { variante: 'primario', aoClicar: () => dialogo.close() });
        const dialogo = montarDialogo(titulo, [conteudo, criar('div', { classe: 'dialogo__acoes' }, fechar)]);
        dialogo.addEventListener('close', () => resolver());
        dialogo.showModal();
        fechar.focus();
    });
}

/** Valor que aoSalvar devolve para o diálogo continuar aberto (ex.: o usuário desistiu de uma confirmação). */
export const MANTER_ABERTO = Symbol('manter-aberto');

/**
 * Abre um diálogo com formulário. O envio chama `aoSalvar(formulario)`; se ele
 * lançar ErroApi, os erros aparecem junto aos campos e o diálogo continua aberto.
 * Se devolver MANTER_ABERTO, o diálogo também continua aberto, sem mensagem.
 * @param {{titulo: string, campos: Array<Node>, textoSalvar?: string, aoSalvar: (formulario: HTMLFormElement) => Promise<any>}} config
 * @returns {Promise<any|null>} Resultado de aoSalvar, ou null se cancelado.
 */
export function dialogoFormulario({ titulo, campos, textoSalvar = 'Salvar', aoSalvar }) {
    return new Promise((resolver) => {
        let resultado = null;
        const aviso = criar('div', { 'aria-live': 'assertive' });
        const botaoSalvar = botao(textoSalvar, { variante: 'primario', tipo: 'submit' });
        const formulario = criar('form', { classe: 'formulario', novalidate: true }, [
            aviso,
            campos,
            criar('div', { classe: 'dialogo__acoes' }, [
                botao('Cancelar', { aoClicar: () => dialogo.close() }),
                botaoSalvar,
            ]),
        ]);
        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            limparErros(formulario);
            aviso.replaceChildren();
            definirEnviando(botaoSalvar, true, 'Salvando...');
            try {
                const retorno = await aoSalvar(formulario);
                if (retorno !== MANTER_ABERTO) {
                    resultado = retorno;
                    dialogo.close();
                }
            } catch (erro) {
                if (erro instanceof ErroApi) {
                    exibirErros(formulario, erro, aviso);
                } else {
                    mostrarAviso(aviso, 'erro', 'Não foi possível salvar. Tente novamente.');
                }
            } finally {
                definirEnviando(botaoSalvar, false);
            }
        });
        const dialogo = montarDialogo(titulo, [formulario]);
        dialogo.addEventListener('close', () => resolver(resultado));
        dialogo.showModal();
        formulario.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
    });
}
