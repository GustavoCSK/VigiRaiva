/**
 * Página painel/relatorios.html: indicadores (estatísticas oficiais) e
 * relatório manual com campos escolhidos por caixas de marcação.
 * Aplica RN12: o relatório só é gerado quando o usuário pede; sai na tela,
 * com gráficos (bairro, tipo de ocorrência, porte e status), ou em PDF.
 * Aplica RN01: só entram registros com status que contabiliza.
 * @module paginas/relatorios
 */

import { baixarArquivo, ErroApi, requisitar } from '../core/api.js';
import { $, botao, criar, definirEnviando, exibirErros, limparErros, mostrarAviso, substituir } from '../core/dom.js';
import { formatarDataHora, formatarDecimal, formatarMes, formatarNumero, formatarPercentual } from '../core/formatadores.js';
import { criarFiltros } from '../componentes/filtros.js';
import { iniciarPainel } from '../componentes/menu-painel.js';

/** Campos que já vêm marcados ao abrir a página. */
const CAMPOS_PADRAO = ['protocolo', 'tipo', 'data_hora_ocorrencia', 'bairro', 'porte', 'status'];

let filtrosAtuais = {};

/**
 * Cartão com um número de destaque.
 * @param {string} rotulo - Descrição.
 * @param {string} valor - Valor já formatado.
 * @returns {HTMLElement} Cartão.
 */
function cartao(rotulo, valor) {
    return criar('div', { classe: 'cartao cartao--numero' }, [
        criar('p', { classe: 'cartao__numero', texto: valor }),
        criar('p', { classe: 'cartao__rotulo', texto: rotulo }),
    ]);
}

/**
 * Tabela simples de contagem (chave, total e percentual).
 * @param {string} titulo - Título da tabela.
 * @param {Array<{chave: string, total: number, rotulo?: string}>} linhas - Contagens.
 * @param {(linha: Object) => string} [nome] - Como exibir a chave.
 * @returns {HTMLElement} Bloco com a tabela.
 */
function tabelaContagem(titulo, linhas, nome = (linha) => linha.rotulo ?? linha.chave) {
    const soma = linhas.reduce((total, linha) => total + linha.total, 0);
    return criar('div', { classe: 'secao' }, [
        criar('h3', { texto: titulo }),
        criar('div', { classe: 'tabela-envolucro' }, criar('table', { classe: 'tabela' }, [
            criar('thead', {}, criar('tr', {}, [
                criar('th', { scope: 'col', texto: titulo.replace(/^Por /, '') }),
                criar('th', { scope: 'col', classe: 'tabela__numero', texto: 'Registros' }),
                criar('th', { scope: 'col', classe: 'tabela__numero', texto: '%' }),
            ])),
            criar('tbody', {}, linhas.length
                ? linhas.map((linha) => criar('tr', {}, [
                    criar('td', { texto: nome(linha) }),
                    criar('td', { classe: 'tabela__numero', texto: formatarNumero(linha.total) }),
                    criar('td', { classe: 'tabela__numero', texto: formatarPercentual(soma ? (linha.total * 100) / soma : null) }),
                ]))
                : criar('tr', {}, criar('td', { classe: 'tabela__vazia', colspan: 3, texto: 'Sem registros no período.' }))),
        ])),
    ]);
}

/**
 * Busca e mostra os indicadores com os filtros atuais.
 * @returns {Promise<void>}
 */
async function carregarIndicadores() {
    const contenedor = $('#indicadores');
    substituir(contenedor, criar('p', { classe: 'texto-suave' }, [criar('span', { classe: 'carregando', 'aria-hidden': 'true' }), ' Calculando...']));
    try {
        const e = await requisitar('/estatisticas', { query: filtrosAtuais });
        const publicosPorMes = new Map(e.registros_publicos_por_mes.map((linha) => [linha.chave, linha.total]));
        substituir(contenedor, [
            criar('div', { classe: 'grade grade--3' }, [
                cartao('Registros oficiais no período', formatarNumero(e.total_registros)),
                cartao('Agressões oficiais no período', formatarNumero(e.total_agressoes)),
                cartao('Tempo médio até a validação (dias)', formatarDecimal(e.triagem.media_dias_validacao)),
            ]),
            criar('h3', { texto: 'Triagem dos registros da população' }),
            criar('div', { classe: 'grade grade--3' }, [
                cartao('Registros da população', formatarNumero(e.triagem.total)),
                cartao(`Validados (${formatarNumero(e.triagem.validados)})`, formatarPercentual(e.triagem.percentual_validados)),
                cartao(`Rejeitados (${formatarNumero(e.triagem.rejeitados)})`, formatarPercentual(e.triagem.percentual_rejeitados)),
                cartao('Pendentes de triagem', formatarNumero(e.triagem.pendentes)),
            ]),
            criar('h3', { texto: 'Animais cadastrados (situação atual, sem filtro de período)' }),
            criar('div', { classe: 'grade grade--3' }, [
                cartao('Animais cadastrados', formatarNumero(e.animais.total)),
                cartao('Vacinados', formatarPercentual(e.animais.percentual_vacinados)),
                cartao('Castrados', formatarPercentual(e.animais.percentual_castrados)),
                cartao('Recolhidos', formatarPercentual(e.animais.percentual_recolhidos)),
            ]),
            criar('div', { classe: 'grade grade--2' }, [
                tabelaContagem('Por tipo', e.por_tipo),
                tabelaContagem('Por porte', e.por_porte),
            ]),
            tabelaContagem('Por bairro', e.por_bairro),
            tabelaMeses(e.por_mes, publicosPorMes),
        ]);
    } catch (erro) {
        mostrarAviso(contenedor, 'erro', erro.mensagem ?? 'Não foi possível calcular os indicadores.');
    }
}

/**
 * Registros oficiais e registros enviados pela população, por mês.
 * @param {Array<{chave: string, total: number}>} porMes - Registros oficiais por mês.
 * @param {Map<string, number>} publicos - Registros da população por mês (qualquer status).
 * @returns {HTMLElement} Bloco com a tabela.
 */
function tabelaMeses(porMes, publicos) {
    const meses = [...new Set([...porMes.map((linha) => linha.chave), ...publicos.keys()])].sort();
    const oficiais = new Map(porMes.map((linha) => [linha.chave, linha.total]));
    return criar('div', { classe: 'secao' }, [
        criar('h3', { texto: 'Por mês' }),
        criar('div', { classe: 'tabela-envolucro' }, criar('table', { classe: 'tabela' }, [
            criar('thead', {}, criar('tr', {}, [
                criar('th', { scope: 'col', texto: 'Mês' }),
                criar('th', { scope: 'col', classe: 'tabela__numero', texto: 'Registros oficiais' }),
                criar('th', { scope: 'col', classe: 'tabela__numero', texto: 'Enviados pela população' }),
            ])),
            criar('tbody', {}, meses.length
                ? meses.map((mes) => criar('tr', {}, [
                    criar('td', { texto: formatarMes(mes) }),
                    criar('td', { classe: 'tabela__numero', texto: formatarNumero(oficiais.get(mes) ?? 0) }),
                    criar('td', { classe: 'tabela__numero', texto: formatarNumero(publicos.get(mes) ?? 0) }),
                ]))
                : criar('tr', {}, criar('td', { classe: 'tabela__vazia', colspan: 3, texto: 'Sem registros no período.' }))),
        ])),
    ]);
}

/**
 * Monta as caixas de campos agrupadas, com "marcar/desmarcar todos" por grupo.
 * @param {HTMLFormElement} formulario - Formulário do relatório.
 * @param {Array<{grupo: string, campos: Array<{chave: string, rotulo: string}>}>} grupos - Campos da API.
 * @returns {{pdf: HTMLButtonElement, gerar: HTMLButtonElement, aviso: HTMLElement}}
 */
function montarFormularioCampos(formulario, grupos) {
    const aviso = criar('div', { 'aria-live': 'assertive' });
    const gerar = botao('Gerar na tela', { variante: 'primario', tipo: 'submit', icone: 'relatorio' });
    const pdf = botao('Baixar PDF', { icone: 'baixar' });
    substituir(formulario, [
        grupos.map(({ grupo, campos }) => {
            const caixas = campos.map((campo) => criar('label', { classe: 'caixa-selecao' }, [
                criar('input', { type: 'checkbox', name: 'campos', value: campo.chave, checked: CAMPOS_PADRAO.includes(campo.chave) }),
                criar('span', { texto: campo.rotulo }),
            ]));
            const marcarTodos = (marcado) => caixas.forEach((rotulo) => { rotulo.querySelector('input').checked = marcado; });
            return criar('fieldset', { classe: 'grupo-opcoes cartao' }, [
                criar('legend', { classe: 'so-leitor', texto: grupo }),
                criar('div', { classe: 'grupo-campos__cabecalho' }, [
                    criar('h3', { texto: grupo, 'aria-hidden': 'true' }),
                    criar('div', { classe: 'acoes' }, [
                        botao('Marcar todos', { pequeno: true, variante: 'texto', aoClicar: () => marcarTodos(true), rotulo: `Marcar todos de ${grupo}` }),
                        botao('Desmarcar todos', { pequeno: true, variante: 'texto', aoClicar: () => marcarTodos(false), rotulo: `Desmarcar todos de ${grupo}` }),
                    ]),
                ]),
                criar('div', { classe: 'lista-caixas' }, caixas),
            ]);
        }),
        criar('p', { classe: 'campo__erro', 'data-erro-para': 'campos', 'aria-live': 'polite' }),
        aviso,
        criar('div', { classe: 'acoes' }, [gerar, pdf]),
    ]);
    return { pdf, gerar, aviso };
}

/**
 * Corpo da requisição do relatório.
 * @param {HTMLFormElement} formulario - Formulário dos campos.
 * @param {'json'|'pdf'} formato - Formato da saída.
 * @returns {{filtros: Object, campos: string[], formato: string}} Corpo.
 */
function pedido(formulario, formato) {
    return { filtros: filtrosAtuais, campos: new FormData(formulario).getAll('campos').map(String), formato };
}

/** Quantas barras cada gráfico mostra; o resto vira "Outros". */
const MAX_BARRAS = 10;

/**
 * Gráfico de barras horizontais (rótulo, barra, quantidade e percentual).
 * @param {{titulo: string, itens: Array<{rotulo: string, total: number}>}} grafico
 * @returns {HTMLElement} Figura com o gráfico.
 */
function graficoBarras({ titulo, itens }) {
    let lista = itens;
    if (itens.length > MAX_BARRAS + 1) {
        const resto = itens.slice(MAX_BARRAS);
        lista = [...itens.slice(0, MAX_BARRAS), { rotulo: `Outros (${resto.length})`, total: resto.reduce((soma, item) => soma + item.total, 0) }];
    }
    const soma = lista.reduce((total, item) => total + item.total, 0);
    const maior = Math.max(1, ...lista.map((item) => item.total));
    return criar('figure', { classe: 'grafico cartao' }, [
        criar('figcaption', { classe: 'grafico__titulo', texto: titulo }),
        lista.length
            ? criar('ul', { classe: 'grafico__lista' }, lista.map((item) => {
                const preenchimento = criar('span', { classe: 'grafico__preenchimento' });
                // Largura via CSSOM (permitida pela CSP, ao contrário do atributo style).
                preenchimento.style.width = `${Math.max(1, (item.total * 100) / maior)}%`;
                return criar('li', { classe: 'grafico__item' }, [
                    criar('span', { classe: 'grafico__rotulo', texto: item.rotulo, title: item.rotulo }),
                    criar('span', { classe: 'grafico__barra', 'aria-hidden': 'true' }, preenchimento),
                    criar('span', { classe: 'grafico__valor', texto: `${formatarNumero(item.total)} (${formatarPercentual(soma ? (item.total * 100) / soma : null)})` }),
                ]);
            }))
            : criar('p', { classe: 'texto-suave texto-pequeno', texto: 'Sem registros no período.' }),
    ]);
}

/**
 * Mostra o relatório na tela, com cabeçalho, gráficos e botão de impressão.
 * @param {{cabecalho: Object, colunas: Array<{chave: string, rotulo: string}>, linhas: string[][], graficos: Array<Object>}} relatorio
 */
function mostrarRelatorio(relatorio) {
    const { cabecalho, colunas, linhas, graficos = [] } = relatorio;
    const filtros = Array.isArray(cabecalho.filtros) ? [] : Object.entries(cabecalho.filtros);
    substituir($('#resultado-relatorio'), criar('article', { classe: 'relatorio' }, [
        criar('div', { classe: 'acoes nao-imprimir' }, botao('Imprimir', { icone: 'imprimir', aoClicar: () => window.print() })),
        criar('header', { classe: 'relatorio__cabecalho' }, [
            criar('p', { classe: 'relatorio__orgao', texto: 'Vigilância Sanitária de Canoinhas' }),
            criar('h2', { texto: cabecalho.titulo }),
            criar('p', { classe: 'relatorio__filtros' }, filtros.length
                ? filtros.map(([nome, valor]) => criar('span', {}, [criar('strong', { texto: `${nome}: ` }), valor]))
                : criar('span', { texto: 'Sem filtros: todo o período.' })),
            criar('p', { classe: 'texto-pequeno', texto: `Total de registros: ${formatarNumero(cabecalho.total)}. Gerado em ${formatarDataHora(cabecalho.gerado_em)} por ${cabecalho.gerado_por}.` }),
            criar('p', { classe: 'texto-pequeno texto-suave', texto: cabecalho.observacao }),
        ]),
        criar('div', { classe: 'grade grade--2 relatorio__graficos' }, graficos.map(graficoBarras)),
        criar('div', { classe: 'tabela-envolucro' }, criar('table', { classe: 'tabela' }, [
            criar('thead', {}, criar('tr', {}, colunas.map((coluna) => criar('th', { scope: 'col', texto: coluna.rotulo })))),
            criar('tbody', {}, linhas.length
                ? linhas.map((linha) => criar('tr', {}, linha.map((valor) => criar('td', { texto: valor }))))
                : criar('tr', {}, criar('td', { classe: 'tabela__vazia', colspan: colunas.length, texto: 'Nenhum registro oficial com estes filtros.' }))),
        ])),
    ]));
    $('#resultado-relatorio').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/**
 * Baixa o PDF gerado pelo backend (cabeçalho, gráficos e tabela).
 * @param {HTMLFormElement} formulario - Formulário dos campos.
 * @returns {Promise<void>}
 */
async function baixarPdf(formulario) {
    const { arquivo, nome } = await baixarArquivo('/relatorios', { metodo: 'POST', corpo: pedido(formulario, 'pdf') });
    const endereco = URL.createObjectURL(arquivo);
    const link = criar('a', { href: endereco, download: nome, hidden: true });
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(endereco), 1000);
}

/**
 * Executa uma geração de relatório tratando erros de campos.
 * @param {HTMLFormElement} formulario - Formulário.
 * @param {HTMLButtonElement} botaoAcao - Botão que disparou.
 * @param {HTMLElement} aviso - Área de aviso.
 * @param {() => Promise<void>} acao - Geração.
 * @returns {Promise<void>}
 */
async function comTratamento(formulario, botaoAcao, aviso, acao) {
    limparErros(formulario);
    aviso.replaceChildren();
    definirEnviando(botaoAcao, true, 'Gerando...');
    try {
        await acao();
    } catch (erro) {
        if (erro instanceof ErroApi) {
            exibirErros(formulario, erro, aviso);
        } else {
            mostrarAviso(aviso, 'erro', 'Não foi possível gerar o relatório.');
        }
    } finally {
        definirEnviando(botaoAcao, false);
    }
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    if (!(await iniciarPainel('relatorios'))) {
        return;
    }
    const formulario = $('#formulario-relatorio');
    try {
        const [filtros, grupos] = await Promise.all([
            criarFiltros($('#filtros'), {
                chave: 'relatorios',
                textoAplicar: 'Aplicar filtros',
                aoAplicar: (valores) => {
                    filtrosAtuais = valores;
                    $('#resultado-relatorio').replaceChildren();
                    carregarIndicadores();
                },
            }),
            requisitar('/relatorios/campos'),
        ]);
        filtrosAtuais = filtros.valores();
        const { pdf, gerar, aviso } = montarFormularioCampos(formulario, grupos);
        formulario.addEventListener('submit', (evento) => {
            evento.preventDefault();
            comTratamento(formulario, gerar, aviso, async () => {
                mostrarRelatorio(await requisitar('/relatorios', { metodo: 'POST', corpo: pedido(formulario, 'json') }));
            });
        });
        pdf.addEventListener('click', () => comTratamento(formulario, pdf, aviso, () => baixarPdf(formulario)));
        await carregarIndicadores();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar a página.');
    }
}

iniciar();
