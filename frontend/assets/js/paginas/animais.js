/**
 * Página painel/animais.html: lista paginada dos animais com filtros por
 * apelido/código, porte, matilha e situação de vacinação, castração e recolhimento.
 * @module paginas/animais
 */

import { requisitar, requisitarPaginado } from '../core/api.js';
import { $, botao, criar, mostrarAviso } from '../core/dom.js';
import { carregarOpcoes, rotulo } from '../core/opcoes.js';
import { pode } from '../core/sessao.js';
import { campoEntrada, campoSelecao, lerFormulario } from '../componentes/campos.js';
import { iniciarPainel } from '../componentes/menu-painel.js';
import { criarTabela } from '../componentes/tabela.js';

const POR_PAGINA = 20;

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    const usuario = await iniciarPainel('animais');
    if (!usuario) {
        return;
    }
    $('#novo-animal').hidden = !pode(usuario, 'editaRegistro');
    const aviso = $('#aviso-pagina');
    let filtros = {};

    let opcoes;
    let matilhas;
    try {
        [opcoes, matilhas] = await Promise.all([carregarOpcoes(), requisitar('/matilhas')]);
    } catch (erro) {
        mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível carregar a página.');
        return;
    }

    const situacao = (nome, titulo) => campoSelecao({ rotulo: titulo, nome, opcoes: opcoes.situacao, textoVazio: 'Todos' });
    const formulario = criar('form', { classe: 'filtros', role: 'search', 'aria-label': 'Filtros de animais' }, [
        criar('div', { classe: 'filtros__campos' }, [
            campoEntrada({ rotulo: 'Apelido ou código', nome: 'busca', tipo: 'search' }),
            campoSelecao({ rotulo: 'Porte', nome: 'porte', opcoes: opcoes.porte, textoVazio: 'Todos' }),
            campoSelecao({ rotulo: 'Matilha', nome: 'matilha_id', opcoes: matilhas.map((m) => ({ valor: m.id, rotulo: m.nome })), textoVazio: 'Todas' }),
            situacao('vacinado', 'Vacinado'),
            situacao('castrado', 'Castrado'),
            situacao('recolhido', 'Recolhido'),
        ]),
        criar('div', { classe: 'acoes' }, [botao('Filtrar', { variante: 'primario', tipo: 'submit' })]),
    ]);
    $('#filtros-animais').replaceChildren(formulario);

    const tabela = criarTabela($('#tabela-animais'), {
        rotulo: 'Animais',
        textoVazio: 'Nenhum animal encontrado.',
        linkPara: (animal) => `/painel/animal.html?id=${animal.id}`,
        aoMudarPagina: (pagina) => carregar(pagina),
        colunas: [
            { titulo: 'Código', valor: (a) => criar('a', { href: `/painel/animal.html?id=${a.id}`, texto: String(a.id) }) },
            { titulo: 'Apelido', valor: (a) => a.apelido ?? 'Sem apelido' },
            { titulo: 'Porte', valor: (a) => rotulo(opcoes, 'porte', a.porte) },
            { titulo: 'Vacinado', valor: (a) => rotulo(opcoes, 'situacao', a.vacinado) },
            { titulo: 'Castrado', valor: (a) => rotulo(opcoes, 'situacao', a.castrado) },
            { titulo: 'Recolhido', valor: (a) => rotulo(opcoes, 'situacao', a.recolhido) },
            { titulo: 'Matilha', valor: (a) => a.matilha_nome ?? '' },
            { titulo: 'Registros', valor: (a) => String(a.quantidade_registros), classe: 'tabela__numero' },
        ],
    });

    const carregar = async (pagina = 1) => {
        tabela.carregando();
        try {
            const { dados, paginacao } = await requisitarPaginado('/animais', { query: { ...filtros, pagina, por_pagina: POR_PAGINA } });
            aviso.replaceChildren();
            tabela.renderizar(dados, paginacao);
        } catch (erro) {
            tabela.renderizar([]);
            mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível carregar os animais.');
        }
    };

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        filtros = lerFormulario(formulario);
        carregar(1);
    });
    carregar(1);
}

iniciar();
