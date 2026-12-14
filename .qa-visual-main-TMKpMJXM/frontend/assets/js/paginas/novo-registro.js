/**
 * Página painel/novo-registro.html: cadastro em campo pelo agente.
 * Mesmo formulário do público, com GPS automático ao abrir. O registro entra
 * com origem "interno" e status Validado (RN01) e recebe protocolo (RN07).
 * @module paginas/novo-registro
 */

import { requisitar } from '../core/api.js';
import { $, mostrarAviso } from '../core/dom.js';
import { carregarOpcoes } from '../core/opcoes.js';
import { montarFormularioRegistro } from '../componentes/formulario-registro.js';
import { iniciarPainel } from '../componentes/menu-painel.js';

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    if (!(await iniciarPainel('novo-registro'))) {
        return;
    }
    let opcoes;
    try {
        opcoes = await carregarOpcoes();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível abrir o formulário.');
        return;
    }
    const tipoInicial = new URLSearchParams(window.location.search).get('tipo');
    montarFormularioRegistro($('#formulario-registro'), {
        modo: 'interno',
        opcoes,
        tipoInicial,
        textoEnviar: 'Salvar registro',
        aoEnviar: async (dados) => {
            const criado = await requisitar('/registros', { metodo: 'POST', corpo: dados });
            window.location.assign(`/painel/registro.html?id=${criado.id}&criado=1`);
        },
    });
}

iniciar();
