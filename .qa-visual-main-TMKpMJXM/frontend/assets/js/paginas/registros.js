/**
 * Página painel/registros.html: lista paginada com os filtros RN11,
 * ordenada pela data da ocorrência (mais recentes primeiro).
 * @module paginas/registros
 */

import { requisitarPaginado } from '../core/api.js';
import { $, criar, mostrarAviso, selo } from '../core/dom.js';
import { formatarDataHora, nomeBairro } from '../core/formatadores.js';
import { carregarOpcoes, rotulo } from '../core/opcoes.js';
import { criarFiltros } from '../componentes/filtros.js';
import { iniciarPainel } from '../componentes/menu-painel.js';
import { criarTabela } from '../componentes/tabela.js';

const POR_PAGINA = 20;

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    if (!(await iniciarPainel('registros'))) {
        return;
    }
    const aviso = $('#aviso-pagina');
    let filtrosAtuais = {};
    let opcoes;

    const tabela = criarTabela($('#tabela-registros'), {
        rotulo: 'Registros',
        textoVazio: 'Nenhum registro encontrado com estes filtros.',
        linkPara: (registro) => `/painel/registro.html?id=${registro.id}`,
        aoMudarPagina: (pagina) => carregar(pagina),
        colunas: [
            { titulo: 'Protocolo', valor: (r) => criar('a', { classe: 'mono', href: `/painel/registro.html?id=${r.id}`, texto: r.protocolo }) },
            { titulo: 'Data da ocorrência', valor: (r) => formatarDataHora(r.data_hora_ocorrencia) },
            { titulo: 'Tipo', valor: (r) => rotulo(opcoes, 'tipo', r.tipo) },
            { titulo: 'Bairro', valor: (r) => nomeBairro(r.bairro_nome) },
            { titulo: 'Porte', valor: (r) => rotulo(opcoes, 'porte', r.porte) },
            { titulo: 'Status', valor: (r) => selo(r.status_nome, r.status_cor) },
            { titulo: 'Origem', valor: (r) => rotulo(opcoes, 'origem', r.origem) },
        ],
    });

    const carregar = async (pagina = 1) => {
        tabela.carregando();
        try {
            const { dados, paginacao } = await requisitarPaginado('/registros', {
                query: { ...filtrosAtuais, pagina, por_pagina: POR_PAGINA },
            });
            aviso.replaceChildren();
            tabela.renderizar(dados, paginacao);
        } catch (erro) {
            tabela.renderizar([]);
            mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível carregar os registros.');
        }
    };

    try {
        opcoes = await carregarOpcoes();
        const filtros = await criarFiltros($('#filtros'), {
            chave: 'registros',
            aoAplicar: (valores) => {
                filtrosAtuais = valores;
                carregar(1);
            },
        });
        filtrosAtuais = filtros.valores();
        await carregar(1);
    } catch (erro) {
        mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível carregar a página.');
    }
}

iniciar();
