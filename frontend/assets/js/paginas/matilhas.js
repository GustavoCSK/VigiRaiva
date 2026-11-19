/**
 * Página painel/matilhas.html: lista, criação e edição de matilhas com a
 * seleção de animais (RN08). Antes de salvar, avisa quando um animal será
 * movido de outra matilha.
 * @module paginas/matilhas
 */

import { requisitar, requisitarPaginado } from '../core/api.js';
import { $, botao, criar, mostrarAviso } from '../core/dom.js';
import { formatarNumero } from '../core/formatadores.js';
import { carregarOpcoes, rotulo } from '../core/opcoes.js';
import { pode } from '../core/sessao.js';
import { campoAreaTexto, campoEntrada, lerFormulario } from '../componentes/campos.js';
import { confirmar, dialogoFormulario, MANTER_ABERTO, mostrarDialogo } from '../componentes/dialogo.js';
import { iniciarPainel } from '../componentes/menu-painel.js';
import { criarTabela } from '../componentes/tabela.js';

const POR_PAGINA_ANIMAIS = 100;
const NOME_MAX = 80;

const estado = { usuario: null, opcoes: null, tabela: null };

/**
 * Busca todos os animais (várias páginas, se preciso) para a seleção.
 * @returns {Promise<Array<Object>>} Animais.
 */
async function todosAnimais() {
    const animais = [];
    for (let pagina = 1; ; pagina += 1) {
        const { dados, paginacao } = await requisitarPaginado('/animais', { query: { pagina, por_pagina: POR_PAGINA_ANIMAIS } });
        animais.push(...dados);
        if (animais.length >= paginacao.total || !dados.length) {
            return animais;
        }
    }
}

/**
 * Descrição curta de um animal.
 * @param {Object} animal - Animal.
 * @returns {string} Ex.: "Caramelo (código 4, Médio)".
 */
function descreverAnimal(animal) {
    return `${animal.apelido ?? 'Sem apelido'} (código ${animal.id}, ${rotulo(estado.opcoes, 'porte', animal.porte)})`;
}

/**
 * Abre o diálogo de criação ou edição.
 * @param {Object|null} matilha - Matilha com a lista de animais, ou null.
 * @returns {Promise<void>}
 */
async function editar(matilha) {
    let animais;
    try {
        animais = await todosAnimais();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar os animais.');
        return;
    }
    const daMatilha = new Set((matilha?.animais ?? []).map((animal) => animal.id));
    const caixas = animais.length
        ? criar('div', { classe: 'lista-caixas' }, animais.map((animal) => criar('label', { classe: 'caixa-selecao' }, [
            criar('input', { type: 'checkbox', name: 'animal_ids', value: String(animal.id), checked: daMatilha.has(animal.id) }),
            criar('span', {}, [
                descreverAnimal(animal),
                animal.matilha_id && animal.matilha_id !== matilha?.id
                    ? criar('span', { classe: 'texto-pequeno texto-suave', texto: ` está em: ${animal.matilha_nome}` })
                    : null,
            ]),
        ])))
        : criar('p', { classe: 'texto-suave', texto: 'Nenhum animal cadastrado ainda.' });

    const salvo = await dialogoFormulario({
        titulo: matilha ? 'Editar matilha' : 'Nova matilha',
        textoSalvar: matilha ? 'Salvar matilha' : 'Criar matilha',
        campos: [
            campoEntrada({ rotulo: 'Nome ou identificação', nome: 'nome', valor: matilha?.nome ?? '', obrigatorio: true, ajuda: 'Ex.: Matilha da Praça Lauro Müller.', atributos: { maxlength: NOME_MAX } }),
            campoAreaTexto({ rotulo: 'Observações', nome: 'observacoes', valor: matilha?.observacoes ?? '', max: 2000 }),
            criar('fieldset', { classe: 'grupo-opcoes', 'data-campo': 'animal_ids' }, [
                criar('legend', { classe: 'grupo-opcoes__legenda', texto: 'Animais da matilha' }),
                caixas,
                criar('p', { classe: 'campo__erro', 'data-erro-para': 'animal_ids', 'aria-live': 'polite' }),
            ]),
        ],
        aoSalvar: async (formulario) => {
            const dados = lerFormulario(formulario, { listas: ['animal_ids'] });
            const movidos = animais.filter((animal) => dados.animal_ids.includes(String(animal.id)) && animal.matilha_id && animal.matilha_id !== matilha?.id);
            if (movidos.length && !(await confirmar({
                titulo: 'Mover animais de matilha',
                mensagem: [
                    criar('p', { texto: 'Estes animais já estão em outra matilha e serão movidos para esta:' }),
                    criar('ul', {}, movidos.map((animal) => criar('li', { texto: `${descreverAnimal(animal)}, hoje em ${animal.matilha_nome}` }))),
                ],
                textoConfirmar: 'Mover e salvar',
            }))) {
                return MANTER_ABERTO;
            }
            const corpo = { nome: dados.nome, observacoes: dados.observacoes, animal_ids: dados.animal_ids.map(Number) };
            return matilha
                ? requisitar(`/matilhas/${matilha.id}`, { metodo: 'PUT', corpo })
                : requisitar('/matilhas', { metodo: 'POST', corpo });
        },
    });
    if (salvo) {
        mostrarAviso($('#aviso-pagina'), 'sucesso', matilha ? 'Matilha atualizada.' : 'Matilha criada.');
        await carregar();
    }
}

/**
 * Mostra os animais de uma matilha.
 * @param {Object} matilha - Matilha da lista.
 * @returns {Promise<void>}
 */
async function verAnimais(matilha) {
    try {
        const detalhe = await requisitar(`/matilhas/${matilha.id}`);
        await mostrarDialogo({
            titulo: detalhe.nome,
            conteudo: [
                detalhe.observacoes ? criar('p', { texto: detalhe.observacoes }) : null,
                detalhe.animais.length
                    ? criar('ul', {}, detalhe.animais.map((animal) => criar('li', {}, criar('a', { href: `/painel/animal.html?id=${animal.id}`, texto: descreverAnimal(animal) }))))
                    : criar('p', { classe: 'texto-suave', texto: 'Nenhum animal nesta matilha.' }),
            ],
        });
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível abrir a matilha.');
    }
}

/**
 * Exclui uma matilha após confirmação (gestor e admin).
 * @param {Object} matilha - Matilha.
 * @returns {Promise<void>}
 */
async function excluir(matilha) {
    const confirmado = await confirmar({
        titulo: 'Excluir matilha',
        mensagem: `A matilha "${matilha.nome}" será apagada. Os animais continuam cadastrados, só sem matilha.`,
        textoConfirmar: 'Excluir matilha',
        perigo: true,
    });
    if (!confirmado) {
        return;
    }
    try {
        await requisitar(`/matilhas/${matilha.id}`, { metodo: 'DELETE' });
        mostrarAviso($('#aviso-pagina'), 'sucesso', 'Matilha excluída.');
        await carregar();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível excluir.');
    }
}

/**
 * Busca e mostra a lista de matilhas.
 * @returns {Promise<void>}
 */
async function carregar() {
    estado.tabela.carregando();
    try {
        estado.tabela.renderizar(await requisitar('/matilhas'));
    } catch (erro) {
        estado.tabela.renderizar([]);
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar as matilhas.');
    }
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    estado.usuario = await iniciarPainel('matilhas');
    if (!estado.usuario) {
        return;
    }
    const podeEditar = pode(estado.usuario, 'editaRegistro');
    const podeExcluir = pode(estado.usuario, 'gestao');
    try {
        estado.opcoes = await carregarOpcoes();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar a página.');
        return;
    }
    const botaoNova = $('#nova-matilha');
    botaoNova.hidden = !podeEditar;
    botaoNova.addEventListener('click', () => editar(null));

    estado.tabela = criarTabela($('#tabela-matilhas'), {
        rotulo: 'Matilhas',
        textoVazio: 'Nenhuma matilha cadastrada.',
        colunas: [
            { titulo: 'Nome', valor: (m) => m.nome },
            { titulo: 'Animais', valor: (m) => formatarNumero(m.quantidade_animais), classe: 'tabela__numero' },
            { titulo: 'Observações', valor: (m) => m.observacoes ?? '' },
            {
                titulo: 'Ações',
                valor: (m) => criar('div', { classe: 'acoes' }, [
                    botao('Ver animais', { pequeno: true, aoClicar: () => verAnimais(m) }),
                    podeEditar ? botao('Editar', {
                        pequeno: true,
                        icone: 'editar',
                        aoClicar: async () => editar(await requisitar(`/matilhas/${m.id}`)),
                    }) : null,
                    podeExcluir ? botao('Excluir', { pequeno: true, variante: 'perigo-contorno', icone: 'lixeira', aoClicar: () => excluir(m) }) : null,
                ]),
            },
        ],
    });
    await carregar();
}

iniciar();
