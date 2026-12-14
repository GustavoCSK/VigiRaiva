/**
 * Filtros do painel (RN11): período, bairro, tipo, status e porte, todos
 * opcionais e combináveis. Padrão: últimos 30 dias e todos os status exceto
 * Rejeitado. A escolha fica guardada na aba do navegador (sessionStorage).
 * @module componentes/filtros
 */

import { requisitar } from '../core/api.js';
import { botao, criar, selo } from '../core/dom.js';
import { diasAtras, paraEntradaData } from '../core/formatadores.js';
import { carregarOpcoes } from '../core/opcoes.js';
import { campoEntrada, campoSelecao } from './campos.js';

const PREFIXO_ARMAZENAMENTO = 'vigiraiva:filtros:';
const DIAS_PADRAO = 30;
/** Valor de bairro_id que filtra registros sem bairro identificado. */
const SEM_BAIRRO = '0';

/**
 * Lê os filtros guardados na sessão do navegador.
 * @param {string} chave - Identificação da página.
 * @returns {Object|null} Filtros guardados.
 */
function lerGuardados(chave) {
    try {
        return JSON.parse(sessionStorage.getItem(PREFIXO_ARMAZENAMENTO + chave) ?? 'null');
    } catch {
        return null;
    }
}

/**
 * Guarda os filtros na sessão do navegador. Também usado para abrir uma
 * página já filtrada (ex.: atalho "Ver pendentes" do início).
 * @param {string} chave - Identificação da página.
 * @param {{data_inicio?: string, data_fim?: string, bairro_id?: string, tipo?: string, porte?: string, status_id?: string[]}} valores - Filtros.
 */
export function guardar(chave, valores) {
    try {
        sessionStorage.setItem(PREFIXO_ARMAZENAMENTO + chave, JSON.stringify(valores));
    } catch {
        // Sem armazenamento (modo privado): os filtros só não ficam guardados.
    }
}

/**
 * Monta o formulário de filtros dentro de um contêiner.
 * @param {HTMLElement} contenedor - Onde os filtros aparecem.
 * @param {{chave: string, aoAplicar: (valores: Object) => void, textoAplicar?: string}} config
 * @returns {Promise<{valores: () => Object, statusLista: Array<Object>, bairros: Array<Object>}>}
 */
export async function criarFiltros(contenedor, { chave, aoAplicar, textoAplicar = 'Aplicar filtros' }) {
    const [opcoes, statusLista, bairros] = await Promise.all([
        carregarOpcoes(),
        requisitar('/status'),
        requisitar('/bairros'),
    ]);
    const padrao = {
        data_inicio: diasAtras(DIAS_PADRAO),
        data_fim: paraEntradaData(),
        bairro_id: '',
        tipo: '',
        porte: '',
        status_id: statusLista.filter((status) => status.chave_sistema !== 'rejeitado').map((status) => String(status.id)),
    };
    const inicial = { ...padrao, ...(lerGuardados(chave) ?? {}) };

    const caixasStatus = statusLista.map((status) => criar('label', { classe: 'caixa-selecao' }, [
        criar('input', {
            type: 'checkbox',
            name: 'status_id',
            value: String(status.id),
            checked: inicial.status_id.includes(String(status.id)),
        }),
        selo(status.ativo ? status.nome : `${status.nome} (inativo)`, status.cor),
    ]));

    const formulario = criar('form', { classe: 'filtros nao-imprimir', 'aria-label': 'Filtros' }, [
        criar('div', { classe: 'filtros__campos' }, [
            campoEntrada({ rotulo: 'De', nome: 'data_inicio', tipo: 'date', valor: inicial.data_inicio }),
            campoEntrada({ rotulo: 'Até', nome: 'data_fim', tipo: 'date', valor: inicial.data_fim }),
            campoSelecao({
                rotulo: 'Bairro',
                nome: 'bairro_id',
                textoVazio: 'Todos',
                valor: inicial.bairro_id,
                opcoes: [{ valor: SEM_BAIRRO, rotulo: 'Bairro não identificado' }, ...bairros.map((b) => ({ valor: b.id, rotulo: b.nome }))],
            }),
            campoSelecao({ rotulo: 'Tipo', nome: 'tipo', textoVazio: 'Todos', valor: inicial.tipo, opcoes: opcoes.tipo }),
            campoSelecao({ rotulo: 'Porte', nome: 'porte', textoVazio: 'Todos', valor: inicial.porte, opcoes: opcoes.porte }),
        ]),
        criar('fieldset', { classe: 'grupo-opcoes' }, [
            criar('legend', { classe: 'grupo-opcoes__legenda', texto: 'Status' }),
            criar('p', { classe: 'campo__ajuda', texto: 'Sem nenhum marcado, todos os status entram.' }),
            criar('div', { classe: 'filtros__status' }, caixasStatus),
        ]),
        criar('div', { classe: 'acoes' }, [
            botao(textoAplicar, { variante: 'primario', tipo: 'submit' }),
            botao('Restaurar padrão', { variante: 'texto', aoClicar: () => restaurar() }),
        ]),
        criar('p', { classe: 'campo__erro', 'data-erro-para': 'data_fim', 'aria-live': 'polite' }),
    ]);

    const valores = () => {
        const dados = new FormData(formulario);
        return {
            data_inicio: String(dados.get('data_inicio') ?? ''),
            data_fim: String(dados.get('data_fim') ?? ''),
            bairro_id: String(dados.get('bairro_id') ?? ''),
            tipo: String(dados.get('tipo') ?? ''),
            porte: String(dados.get('porte') ?? ''),
            status_id: dados.getAll('status_id').map(String),
        };
    };

    const preencher = (filtros) => {
        for (const nome of ['data_inicio', 'data_fim', 'bairro_id', 'tipo', 'porte']) {
            formulario.elements.namedItem(nome).value = filtros[nome];
        }
        for (const caixa of formulario.querySelectorAll('input[name="status_id"]')) {
            caixa.checked = filtros.status_id.includes(caixa.value);
        }
    };

    const aplicar = () => {
        const atuais = valores();
        guardar(chave, atuais);
        aoAplicar(atuais);
    };

    const restaurar = () => {
        preencher(padrao);
        aplicar();
    };

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        aplicar();
    });

    contenedor.replaceChildren(formulario);
    return { valores, statusLista, bairros, formulario };
}
