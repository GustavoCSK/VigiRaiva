/**
 * Tabela paginada. A primeira coluna pode trazer o link para o detalhe;
 * clicar em qualquer ponto da linha também abre o detalhe.
 * @module componentes/tabela
 */

import { botao, criar, substituir } from '../core/dom.js';
import { formatarNumero } from '../core/formatadores.js';

/**
 * @typedef {Object} Coluna
 * @property {string} titulo - Título da coluna.
 * @property {(item: Object) => (Node|string|number|null)} valor - Conteúdo da célula.
 * @property {string} [classe] - Classe CSS da célula.
 */

/**
 * Cria uma tabela paginada dentro de um contêiner.
 * @param {HTMLElement} contenedor - Onde a tabela aparece.
 * @param {{colunas: Coluna[], rotulo: string, textoVazio?: string, linkPara?: (item: Object) => string,
 *          aoMudarPagina?: (pagina: number) => void}} config
 * @returns {{renderizar: (itens: Object[], paginacao?: {pagina: number, por_pagina: number, total: number}) => void,
 *            carregando: () => void}}
 */
export function criarTabela(contenedor, { colunas, rotulo, textoVazio = 'Nenhum item encontrado.', linkPara = null, aoMudarPagina = null }) {
    const corpo = criar('tbody');
    const tabela = criar('table', { classe: linkPara ? 'tabela tabela--clicavel' : 'tabela' }, [
        criar('caption', { classe: 'so-leitor', texto: rotulo }),
        criar('thead', {}, criar('tr', {}, colunas.map((coluna) => criar('th', { scope: 'col', texto: coluna.titulo, classe: coluna.classe ?? null })))),
        corpo,
    ]);
    const paginacao = criar('div', { classe: 'paginacao' });
    substituir(contenedor, [criar('div', { classe: 'tabela-envolucro' }, tabela), paginacao]);

    if (linkPara) {
        corpo.addEventListener('click', (evento) => {
            if (evento.target.closest('a, button, input, label')) {
                return;
            }
            const destino = evento.target.closest('tr')?.dataset.destino;
            if (destino) {
                window.location.assign(destino);
            }
        });
    }

    const linhaUnica = (conteudo) => criar('tr', {}, criar('td', { classe: 'tabela__vazia', colspan: colunas.length }, conteudo));

    return {
        carregando: () => {
            substituir(corpo, linhaUnica([criar('span', { classe: 'carregando', 'aria-hidden': 'true' }), ' Carregando...']));
            paginacao.replaceChildren();
        },
        renderizar: (itens, dadosPaginacao) => {
            substituir(corpo, itens.length
                ? itens.map((item) => criar('tr', { dados: linkPara ? { destino: linkPara(item) } : {} },
                    colunas.map((coluna) => criar('td', { classe: coluna.classe ?? null }, coluna.valor(item)))))
                : linhaUnica(textoVazio));
            renderizarPaginacao(paginacao, dadosPaginacao, aoMudarPagina);
        },
    };
}

/**
 * Controles "Anterior / Próxima" e o resumo "Mostrando X a Y de Z".
 * @param {HTMLElement} contenedor - Área da paginação.
 * @param {{pagina: number, por_pagina: number, total: number}|undefined} dados - Paginação da API.
 * @param {((pagina: number) => void)|null} aoMudarPagina - Ação ao trocar de página.
 */
function renderizarPaginacao(contenedor, dados, aoMudarPagina) {
    if (!dados || !aoMudarPagina) {
        contenedor.replaceChildren();
        return;
    }
    const { pagina, por_pagina: porPagina, total } = dados;
    const totalPaginas = Math.max(1, Math.ceil(total / porPagina));
    const primeiro = total === 0 ? 0 : (pagina - 1) * porPagina + 1;
    const ultimo = Math.min(pagina * porPagina, total);
    const anterior = botao('Anterior', { pequeno: true, aoClicar: () => aoMudarPagina(pagina - 1) });
    const proxima = botao('Próxima', { pequeno: true, aoClicar: () => aoMudarPagina(pagina + 1) });
    anterior.disabled = pagina <= 1;
    proxima.disabled = pagina >= totalPaginas;
    substituir(contenedor, [
        criar('p', { 'aria-live': 'polite', texto: `Mostrando ${formatarNumero(primeiro)} a ${formatarNumero(ultimo)} de ${formatarNumero(total)}` }),
        criar('div', { classe: 'acoes' }, [anterior, criar('span', { texto: `Página ${pagina} de ${totalPaginas}` }), proxima]),
    ]);
}
