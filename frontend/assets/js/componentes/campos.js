/**
 * Construtores de campos de formulário acessíveis (rótulo ligado ao campo,
 * mensagem de erro com aria-live e opções grandes de toque).
 * Cada campo tem um elemento [data-erro-para="nome"] onde core/dom.exibirErros()
 * escreve a mensagem devolvida pela API.
 * @module componentes/campos
 */

import { criar, gerarId } from '../core/dom.js';

/**
 * Elemento de mensagem de erro de um campo.
 * @param {string} nome - Nome do campo na API.
 * @param {string} id - Id do elemento.
 * @returns {HTMLParagraphElement} Elemento de erro.
 */
function mensagemErro(nome, id) {
    return criar('p', { classe: 'campo__erro', id, 'data-erro-para': nome, 'aria-live': 'polite' });
}

/**
 * Rótulo com a marcação "(opcional)" quando for o caso.
 * @param {string} texto - Texto do rótulo.
 * @param {boolean} opcional - Se o campo é opcional.
 * @returns {Array<Node|string>} Conteúdo do rótulo.
 */
function textoRotulo(texto, opcional) {
    return [texto, opcional ? criar('span', { classe: 'campo__opcional', texto: ' (opcional)' }) : null];
}

/**
 * Campo de entrada simples (<input>).
 * @param {{rotulo: string, nome: string, tipo?: string, valor?: any, obrigatorio?: boolean,
 *          opcional?: boolean, ajuda?: string, atributos?: Object}} config
 * @returns {HTMLDivElement} Bloco do campo.
 */
export function campoEntrada({ rotulo, nome, tipo = 'text', valor = '', obrigatorio = false, opcional = false, ajuda = '', atributos = {} }) {
    const id = gerarId(nome);
    const idErro = `${id}-erro`;
    const idAjuda = `${id}-ajuda`;
    const entrada = criar('input', {
        classe: tipo === 'color' ? 'entrada entrada--cor' : 'entrada',
        id,
        name: nome,
        type: tipo,
        value: valor ?? '',
        required: obrigatorio,
        'aria-describedby': [ajuda ? idAjuda : '', idErro].join(' ').trim(),
        ...atributos,
    });
    return criar('div', { classe: 'campo' }, [
        criar('label', { classe: 'campo__rotulo', for: id }, textoRotulo(rotulo, opcional)),
        ajuda ? criar('p', { classe: 'campo__ajuda', id: idAjuda, texto: ajuda }) : null,
        entrada,
        mensagemErro(nome, idErro),
    ]);
}

/**
 * Área de texto com contador de caracteres opcional.
 * @param {{rotulo: string, nome: string, valor?: string, max?: number, opcional?: boolean,
 *          ajuda?: string, linhas?: number}} config
 * @returns {HTMLDivElement} Bloco do campo.
 */
export function campoAreaTexto({ rotulo, nome, valor = '', max = 0, opcional = true, ajuda = '', linhas = 3 }) {
    const id = gerarId(nome);
    const idErro = `${id}-erro`;
    const idAjuda = `${id}-ajuda`;
    const contador = max ? criar('p', { classe: 'campo__contador', 'aria-live': 'polite' }) : null;
    const area = criar('textarea', {
        classe: 'entrada',
        id,
        name: nome,
        rows: linhas,
        maxlength: max || null,
        'aria-describedby': [ajuda ? idAjuda : '', idErro].join(' ').trim(),
    });
    area.value = valor ?? '';
    if (contador) {
        const atualizar = () => {
            contador.textContent = `${area.value.length} de ${max} caracteres`;
        };
        area.addEventListener('input', atualizar);
        atualizar();
    }
    return criar('div', { classe: 'campo' }, [
        criar('label', { classe: 'campo__rotulo', for: id }, textoRotulo(rotulo, opcional)),
        ajuda ? criar('p', { classe: 'campo__ajuda', id: idAjuda, texto: ajuda }) : null,
        area,
        contador,
        mensagemErro(nome, idErro),
    ]);
}

/**
 * Caixa de seleção (<select>).
 * @param {{rotulo: string, nome: string, opcoes: Array<{valor: any, rotulo: string}>, valor?: any,
 *          textoVazio?: string|null, opcional?: boolean, obrigatorio?: boolean}} config
 * @returns {HTMLDivElement} Bloco do campo.
 */
export function campoSelecao({ rotulo, nome, opcoes, valor = '', textoVazio = 'Selecione', opcional = false, obrigatorio = false }) {
    const id = gerarId(nome);
    const idErro = `${id}-erro`;
    const selecao = criar('select', { classe: 'entrada', id, name: nome, required: obrigatorio, 'aria-describedby': idErro }, [
        textoVazio === null ? null : criar('option', { value: '', texto: textoVazio }),
        opcoes.map((opcao) => criar('option', { value: String(opcao.valor), texto: opcao.rotulo })),
    ]);
    selecao.value = valor === null || valor === undefined ? '' : String(valor);
    return criar('div', { classe: 'campo' }, [
        criar('label', { classe: 'campo__rotulo', for: id }, textoRotulo(rotulo, opcional)),
        selecao,
        mensagemErro(nome, idErro),
    ]);
}

/**
 * Grupo de opções grandes (rádio estilizado como botão).
 * @param {{legenda: string, nome: string, opcoes: Array<{valor: any, rotulo: string}>, valor?: any,
 *          obrigatorio?: boolean, opcional?: boolean, ajuda?: string, desabilitado?: boolean}} config
 * @returns {HTMLFieldSetElement} Grupo de opções.
 */
export function grupoOpcoes({ legenda, nome, opcoes, valor = null, obrigatorio = false, opcional = false, ajuda = '', desabilitado = false }) {
    const idErro = gerarId(`${nome}-erro`);
    const lista = criar('div', { classe: 'grupo-opcoes__lista' }, opcoes.map((opcao) => criar('label', { classe: 'opcao' }, [
        criar('input', {
            classe: 'opcao__entrada',
            type: 'radio',
            name: nome,
            value: String(opcao.valor),
            checked: valor !== null && valor !== undefined && String(valor) === String(opcao.valor),
            required: obrigatorio,
            disabled: desabilitado,
        }),
        criar('span', { classe: 'opcao__texto', texto: opcao.rotulo }),
    ])));
    return criar('fieldset', { classe: 'grupo-opcoes', 'aria-describedby': idErro, 'data-campo': nome }, [
        criar('legend', { classe: 'grupo-opcoes__legenda' }, textoRotulo(legenda, opcional)),
        ajuda ? criar('p', { classe: 'campo__ajuda', texto: ajuda }) : null,
        lista,
        mensagemErro(nome, idErro),
    ]);
}

/**
 * Grupo de caixas de marcação (múltipla escolha).
 * @param {{legenda: string, nome: string, opcoes: Array<{valor: any, rotulo: string}>,
 *          valores?: Array<any>, desabilitado?: boolean}} config
 * @returns {HTMLFieldSetElement} Grupo de caixas.
 */
export function grupoCaixas({ legenda, nome, opcoes, valores = [], desabilitado = false }) {
    const idErro = gerarId(`${nome}-erro`);
    const marcados = new Set(valores.map(String));
    return criar('fieldset', { classe: 'grupo-opcoes', 'aria-describedby': idErro, 'data-campo': nome }, [
        criar('legend', { classe: 'grupo-opcoes__legenda', texto: legenda }),
        criar('div', { classe: 'lista-caixas' }, opcoes.map((opcao) => criar('label', { classe: 'caixa-selecao' }, [
            criar('input', {
                type: 'checkbox',
                name: nome,
                value: String(opcao.valor),
                checked: marcados.has(String(opcao.valor)),
                disabled: desabilitado,
            }),
            criar('span', { texto: opcao.rotulo }),
        ]))),
        mensagemErro(nome, idErro),
    ]);
}

/**
 * Caixa de marcação única (ex.: "Ativo").
 * @param {{rotulo: string, nome: string, marcado?: boolean, desabilitado?: boolean, ajuda?: string}} config
 * @returns {HTMLDivElement} Bloco do campo.
 */
export function caixaUnica({ rotulo, nome, marcado = false, desabilitado = false, ajuda = '' }) {
    return criar('div', { classe: 'campo' }, [
        criar('label', { classe: 'caixa-selecao' }, [
            criar('input', { type: 'checkbox', name: nome, value: '1', checked: marcado, disabled: desabilitado }),
            criar('span', { texto: rotulo }),
        ]),
        ajuda ? criar('p', { classe: 'campo__ajuda', texto: ajuda }) : null,
        mensagemErro(nome, gerarId(`${nome}-erro`)),
    ]);
}

/**
 * Lê os valores de um formulário como objeto simples.
 * @param {HTMLFormElement} formulario - Formulário.
 * @param {{listas?: Array<string>, caixas?: Array<string>}} [config]
 *   `listas`: nomes com vários valores (viram array);
 *   `caixas`: caixas únicas (viram true/false).
 * @returns {Object<string, any>} Valores.
 */
export function lerFormulario(formulario, { listas = [], caixas = [] } = {}) {
    const dados = new FormData(formulario);
    const resultado = {};
    for (const nome of listas) {
        resultado[nome] = dados.getAll(nome).map(String);
        dados.delete(nome);
    }
    for (const nome of caixas) {
        resultado[nome] = dados.has(nome);
        dados.delete(nome);
    }
    for (const [nome, valor] of dados.entries()) {
        if (typeof valor === 'string') {
            resultado[nome] = valor;
        }
    }
    return resultado;
}
