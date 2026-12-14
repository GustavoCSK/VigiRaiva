/**
 * Lista de alertas de agressão com abas "Não lidos", "Lidos" e "Todos".
 * Aplica RN03: o estado lido/não lido é por usuário; marcar aqui não muda
 * nada para os demais usuários.
 * @module componentes/alertas
 */

import { requisitar, requisitarPaginado } from '../core/api.js';
import { botao, criar, icone, linkBotao, mostrarAviso, substituir } from '../core/dom.js';
import { formatarDataHora } from '../core/formatadores.js';

const POR_PAGINA = 20;
const ABAS = [
    { situacao: 'nao_lidos', texto: 'Não lidos' },
    { situacao: 'lidos', texto: 'Lidos' },
    { situacao: 'todos', texto: 'Todos' },
];

/**
 * Monta a lista de alertas.
 * @param {HTMLElement} contenedor - Onde a lista aparece.
 * @param {{aoMudar?: () => void}} [config] - `aoMudar` é chamado quando a contagem pode ter mudado.
 * @returns {{recarregar: () => Promise<void>}}
 */
export function criarListaAlertas(contenedor, { aoMudar = () => {} } = {}) {
    let situacao = 'nao_lidos';
    let pagina = 1;
    let itens = [];

    const lista = criar('ul', { classe: 'alertas', role: 'list' });
    const aviso = criar('div', { 'aria-live': 'polite' });
    const maisAntigos = botao('Ver mais antigos', { aoClicar: () => carregar(pagina + 1) });
    const abas = ABAS.map((aba) => criar('button', {
        classe: 'abas__aba',
        type: 'button',
        role: 'tab',
        'aria-selected': String(aba.situacao === situacao),
        texto: aba.texto,
        aoClicar: () => trocarAba(aba.situacao),
    }));
    const marcarTodos = botao('Marcar todos como lidos', {
        pequeno: true,
        icone: 'sucesso',
        aoClicar: async () => {
            await executar(() => requisitar('/alertas/marcar-todos-lidos', { metodo: 'POST' }));
        },
    });

    substituir(contenedor, [
        criar('div', { classe: 'painel__cabecalho' }, [
            criar('div', { classe: 'abas__lista', role: 'tablist', 'aria-label': 'Situação dos alertas' }, abas),
            marcarTodos,
        ]),
        aviso,
        lista,
        maisAntigos,
    ]);

    const trocarAba = (nova) => {
        situacao = nova;
        abas.forEach((aba, indice) => aba.setAttribute('aria-selected', String(ABAS[indice].situacao === nova)));
        carregar(1);
    };

    const executar = async (acao) => {
        try {
            await acao();
            aoMudar();
            await carregar(1);
        } catch (erro) {
            mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível atualizar o alerta.');
        }
    };

    const itemAlerta = (alerta) => {
        const abrir = linkBotao('Abrir registro', `/painel/registro.html?id=${alerta.registro_id}`, { pequeno: true, variante: 'primario' });
        abrir.addEventListener('click', async (evento) => {
            if (alerta.lido) {
                return;
            }
            evento.preventDefault();
            try {
                await requisitar(`/alertas/${alerta.id}/lido`, { metodo: 'PATCH' });
            } finally {
                window.location.assign(abrir.href);
            }
        });
        const alternar = alerta.lido
            ? botao('Marcar como não lido', { pequeno: true, aoClicar: () => executar(() => requisitar(`/alertas/${alerta.id}/lido`, { metodo: 'DELETE' })) })
            : botao('Marcar como lido', { pequeno: true, aoClicar: () => executar(() => requisitar(`/alertas/${alerta.id}/lido`, { metodo: 'PATCH' })) });
        return criar('li', { classe: alerta.lido ? 'alerta' : 'alerta alerta--nao-lido' }, [
            icone(alerta.lido ? 'sino' : 'alerta', alerta.lido ? 'Lido' : 'Não lido'),
            criar('div', { classe: 'alerta__corpo' }, [
                criar('p', { classe: 'alerta__mensagem', texto: alerta.mensagem }),
                criar('p', { classe: 'alerta__data', texto: `Criado em ${formatarDataHora(alerta.criado_em)}${alerta.lido ? ` · lido em ${formatarDataHora(alerta.lido_em)}` : ''}` }),
                criar('div', { classe: 'acoes' }, [abrir, alternar]),
            ]),
        ]);
    };

    const carregar = async (novaPagina) => {
        try {
            const resposta = await requisitarPaginado('/alertas', { query: { situacao, pagina: novaPagina, por_pagina: POR_PAGINA } });
            pagina = novaPagina;
            itens = novaPagina === 1 ? resposta.dados : [...itens, ...resposta.dados];
            aviso.replaceChildren();
            substituir(lista, itens.length
                ? itens.map(itemAlerta)
                : criar('li', { classe: 'estado-vazio', texto: situacao === 'nao_lidos' ? 'Nenhum alerta não lido.' : 'Nenhum alerta por aqui.' }));
            maisAntigos.hidden = itens.length >= resposta.paginacao.total;
        } catch (erro) {
            mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível carregar os alertas.');
        }
    };

    carregar(1);
    return { recarregar: () => carregar(1) };
}
