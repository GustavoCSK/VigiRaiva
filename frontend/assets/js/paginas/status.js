/**
 * Página painel/status.html: cadastro de status (gestor e admin).
 * Aplica RN01: os status de sistema (Pendente, Validado, Rejeitado) não podem
 * ser excluídos, renomeados, desativados nem mudar a contagem nas estatísticas;
 * status em uso não podem ser excluídos, só desativados.
 * @module paginas/status
 */

import { requisitar } from '../core/api.js';
import { $, botao, criar, mostrarAviso, selo } from '../core/dom.js';
import { simNao } from '../core/formatadores.js';
import { caixaUnica, campoEntrada, lerFormulario } from '../componentes/campos.js';
import { confirmar, dialogoFormulario } from '../componentes/dialogo.js';
import { iniciarPainel } from '../componentes/menu-painel.js';
import { criarTabela } from '../componentes/tabela.js';

const COR_INICIAL = '#2563EB';

let tabela;

/**
 * Abre o diálogo de criação ou edição.
 * @param {Object|null} status - Status atual, ou null para criar.
 * @returns {Promise<void>}
 */
async function editar(status) {
    const sistema = Boolean(status?.de_sistema);
    const salvo = await dialogoFormulario({
        titulo: status ? `Editar status ${status.nome}` : 'Novo status',
        campos: [
            sistema ? criar('p', { classe: 'campo__ajuda', texto: 'Status do sistema: só a descrição, a cor e a ordem podem mudar.' }) : null,
            campoEntrada({ rotulo: 'Nome', nome: 'nome', valor: status?.nome ?? '', obrigatorio: true, atributos: { maxlength: 60, disabled: sistema } }),
            campoEntrada({ rotulo: 'Descrição', nome: 'descricao', valor: status?.descricao ?? '', opcional: true, atributos: { maxlength: 255 } }),
            campoEntrada({ rotulo: 'Cor', nome: 'cor', tipo: 'color', valor: (status?.cor ?? COR_INICIAL).toLowerCase() }),
            campoEntrada({ rotulo: 'Ordem de exibição', nome: 'ordem', tipo: 'number', valor: status?.ordem ?? 0, atributos: { min: 0, max: 999 } }),
            caixaUnica({
                rotulo: 'Conta nas estatísticas e relatórios',
                nome: 'contabiliza_estatistica',
                marcado: Boolean(status?.contabiliza_estatistica),
                desabilitado: sistema,
            }),
            caixaUnica({
                rotulo: 'Ativo (aparece nas opções de escolha)',
                nome: 'ativo',
                marcado: status ? Boolean(status.ativo) : true,
                desabilitado: sistema,
            }),
        ],
        aoSalvar: async (formulario) => {
            const corpo = lerFormulario(formulario, { caixas: ['contabiliza_estatistica', 'ativo'] });
            if (sistema) {
                corpo.nome = status.nome;
            }
            return status
                ? requisitar(`/status/${status.id}`, { metodo: 'PUT', corpo })
                : requisitar('/status', { metodo: 'POST', corpo });
        },
    });
    if (salvo) {
        mostrarAviso($('#aviso-pagina'), 'sucesso', status ? 'Status atualizado.' : 'Status criado.');
        await carregar();
    }
}

/**
 * Exclui um status após confirmação. A API recusa (409) status de sistema ou em uso.
 * @param {Object} status - Status.
 * @returns {Promise<void>}
 */
async function excluir(status) {
    const confirmado = await confirmar({
        titulo: 'Excluir status',
        mensagem: `O status "${status.nome}" será excluído. Se ele já foi usado em algum registro, a exclusão é recusada e você pode desativá-lo.`,
        textoConfirmar: 'Excluir status',
        perigo: true,
    });
    if (!confirmado) {
        return;
    }
    try {
        await requisitar(`/status/${status.id}`, { metodo: 'DELETE' });
        mostrarAviso($('#aviso-pagina'), 'sucesso', 'Status excluído.');
        await carregar();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível excluir.');
    }
}

/**
 * Busca e mostra os status.
 * @returns {Promise<void>}
 */
async function carregar() {
    tabela.carregando();
    try {
        tabela.renderizar(await requisitar('/status'));
    } catch (erro) {
        tabela.renderizar([]);
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar os status.');
    }
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    if (!(await iniciarPainel('status', 'gestao'))) {
        return;
    }
    const botaoNovo = $('#novo-status');
    botaoNovo.hidden = false;
    botaoNovo.addEventListener('click', () => editar(null));
    tabela = criarTabela($('#tabela-status'), {
        rotulo: 'Status',
        textoVazio: 'Nenhum status cadastrado.',
        colunas: [
            { titulo: 'Ordem', valor: (s) => String(s.ordem), classe: 'tabela__numero' },
            { titulo: 'Status', valor: (s) => selo(s.nome, s.cor) },
            { titulo: 'Descrição', valor: (s) => s.descricao ?? '' },
            { titulo: 'Conta nas estatísticas', valor: (s) => simNao(s.contabiliza_estatistica) },
            { titulo: 'Ativo', valor: (s) => simNao(s.ativo) },
            { titulo: 'Tipo', valor: (s) => (s.de_sistema ? 'Do sistema' : 'Personalizado') },
            {
                titulo: 'Ações',
                valor: (s) => criar('div', { classe: 'acoes' }, [
                    botao('Editar', { pequeno: true, icone: 'editar', aoClicar: () => editar(s) }),
                    s.de_sistema ? null : botao('Excluir', { pequeno: true, variante: 'perigo-contorno', icone: 'lixeira', aoClicar: () => excluir(s) }),
                ]),
            },
        ],
    });
    await carregar();
}

iniciar();
