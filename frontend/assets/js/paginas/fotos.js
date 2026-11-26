/**
 * Página painel/fotos.html: galeria dos registros com fotos, para a equipe
 * reconhecer denúncias repetidas do mesmo cão e juntá-las em um único animal
 * (RN05). Só perfis que editam registros abrem esta página.
 * @module paginas/fotos
 */

import { requisitarPaginado, requisitar } from '../core/api.js';
import { $, botao, criar, linkBotao, mostrarAviso, selo, substituir } from '../core/dom.js';
import { formatarDataHora, formatarNumero, nomeBairro } from '../core/formatadores.js';
import { carregarOpcoes, rotulo } from '../core/opcoes.js';
import { campoEntrada, lerFormulario } from '../componentes/campos.js';
import { dialogoFormulario } from '../componentes/dialogo.js';
import { criarFiltros } from '../componentes/filtros.js';
import { iniciarPainel } from '../componentes/menu-painel.js';

const POR_PAGINA = 24;
/** Mesmo limite do backend (AnimalService::MAX_REGISTROS_JUNTAR). */
const MAX_SELECIONADOS = 50;

const estado = {
    opcoes: null,
    filtros: {},
    pagina: 1,
    /** @type {Map<number, {id: number, protocolo: string}>} */
    selecionados: new Map(),
};

/**
 * Atualiza o texto da contagem e liga/desliga o botão de juntar.
 */
function atualizarSelecao() {
    const total = estado.selecionados.size;
    $('#contagem-selecao').textContent = total === 0
        ? 'Nenhum registro selecionado.'
        : `${formatarNumero(total)} ${total === 1 ? 'registro selecionado' : 'registros selecionados'}: ${[...estado.selecionados.values()].map((r) => r.protocolo).join(', ')}`;
    $('#botao-juntar').disabled = total === 0;
    $('#botao-limpar').disabled = total === 0;
}

/**
 * Cartão de um registro: fotos, dados principais e caixa de seleção.
 * @param {Object} registro - Item de GET /registros/galeria.
 * @returns {HTMLElement} Cartão.
 */
function cartaoRegistro(registro) {
    const caixa = criar('input', {
        type: 'checkbox',
        checked: estado.selecionados.has(registro.id),
        'aria-label': `Selecionar o registro ${registro.protocolo}`,
    });
    const cartao = criar('article', { classe: 'cartao cartao-foto' }, [
        criar('div', { classe: 'galeria cartao-foto__fotos' }, registro.fotos.map((foto) => criar('a', {
            href: `/api/fotos/${foto.id}`,
            target: '_blank',
            rel: 'noopener',
        }, criar('img', {
            classe: 'galeria__imagem',
            src: `/api/fotos/${foto.id}`,
            alt: `Foto ${foto.numero} do protocolo ${registro.protocolo}`,
            loading: 'lazy',
        })))),
        criar('label', { classe: 'caixa-selecao cartao-foto__selecao' }, [
            caixa,
            criar('span', { classe: 'mono', texto: registro.protocolo }),
        ]),
        criar('p', { classe: 'texto-pequeno' }, [
            `${rotulo(estado.opcoes, 'tipo', registro.tipo)} · ${rotulo(estado.opcoes, 'porte', registro.porte)} · ${rotulo(estado.opcoes, 'condicao', registro.condicao)}`,
        ]),
        criar('p', { classe: 'texto-pequeno texto-suave', texto: `${formatarDataHora(registro.data_hora_ocorrencia)} · ${nomeBairro(registro.bairro_nome)}` }),
        registro.referencia ? criar('p', { classe: 'texto-pequeno texto-suave', texto: registro.referencia }) : null,
        criar('div', { classe: 'acoes' }, [
            selo(registro.status_nome, registro.status_cor),
            registro.animal_id
                ? criar('a', { classe: 'texto-pequeno', href: `/painel/animal.html?id=${registro.animal_id}`, texto: registro.animal_apelido ? `${registro.animal_apelido} (código ${registro.animal_id})` : `Animal código ${registro.animal_id}` })
                : criar('span', { classe: 'texto-pequeno texto-suave', texto: 'Sem animal vinculado' }),
            criar('a', { classe: 'texto-pequeno', href: `/painel/registro.html?id=${registro.id}`, texto: 'Abrir registro' }),
        ]),
    ]);
    cartao.classList.toggle('cartao-foto--selecionado', caixa.checked);
    caixa.addEventListener('change', () => {
        if (caixa.checked && estado.selecionados.size >= MAX_SELECIONADOS) {
            caixa.checked = false;
            mostrarAviso($('#aviso-pagina'), 'alerta', `Selecione no máximo ${MAX_SELECIONADOS} registros por vez.`);
            return;
        }
        if (caixa.checked) {
            estado.selecionados.set(registro.id, { id: registro.id, protocolo: registro.protocolo });
        } else {
            estado.selecionados.delete(registro.id);
        }
        cartao.classList.toggle('cartao-foto--selecionado', caixa.checked);
        atualizarSelecao();
    });
    return cartao;
}

/**
 * Botões de página anterior/próxima.
 * @param {{pagina: number, por_pagina: number, total: number}} paginacao
 */
function desenharPaginacao({ pagina, por_pagina: porPagina, total }) {
    const paginas = Math.max(1, Math.ceil(total / (porPagina || POR_PAGINA)));
    const anterior = botao('Anterior', { pequeno: true, aoClicar: () => carregar(pagina - 1) });
    const proxima = botao('Próxima', { pequeno: true, aoClicar: () => carregar(pagina + 1) });
    anterior.disabled = pagina <= 1;
    proxima.disabled = pagina >= paginas;
    substituir($('#paginacao-fotos'), [
        criar('span', { texto: `${formatarNumero(total)} registros com fotos · página ${pagina} de ${paginas}` }),
        criar('div', { classe: 'acoes' }, [anterior, proxima]),
    ]);
}

/**
 * Busca e desenha uma página da galeria.
 * @param {number} [pagina]
 * @returns {Promise<void>}
 */
async function carregar(pagina = 1) {
    estado.pagina = pagina;
    const contenedor = $('#galeria-registros');
    substituir(contenedor, criar('p', { classe: 'texto-suave' }, [criar('span', { classe: 'carregando', 'aria-hidden': 'true' }), ' Carregando fotos...']));
    try {
        const { dados, paginacao } = await requisitarPaginado('/registros/galeria', {
            query: {
                ...estado.filtros,
                sem_animal: $('#apenas-sem-animal').checked ? '1' : '',
                pagina,
                por_pagina: POR_PAGINA,
            },
        });
        substituir(contenedor, dados.length
            ? criar('div', { classe: 'grade-fotos' }, dados.map(cartaoRegistro))
            : criar('p', { classe: 'texto-suave', texto: 'Nenhum registro com fotos para estes filtros.' }));
        desenharPaginacao(paginacao);
    } catch (erro) {
        mostrarAviso(contenedor, 'erro', erro.mensagem ?? 'Não foi possível carregar as fotos.');
    }
}

/**
 * Abre o diálogo para juntar os registros selecionados num animal.
 * @returns {Promise<void>}
 */
async function juntar() {
    const ids = [...estado.selecionados.keys()];
    const animal = await dialogoFormulario({
        titulo: 'Juntar no mesmo animal',
        textoSalvar: 'Juntar registros',
        campos: [
            criar('p', { texto: `Os ${formatarNumero(ids.length)} registros selecionados serão vinculados ao mesmo animal.` }),
            campoEntrada({
                rotulo: 'Código de um animal já cadastrado',
                nome: 'animal_id',
                tipo: 'number',
                opcional: true,
                ajuda: 'Deixe em branco para criar um animal novo com os dados do primeiro registro selecionado.',
                atributos: { min: 1, inputmode: 'numeric' },
            }),
        ],
        aoSalvar: (formulario) => {
            const codigo = lerFormulario(formulario).animal_id?.trim();
            return requisitar('/animais/juntar-registros', {
                metodo: 'POST',
                corpo: { registro_ids: ids, animal_id: codigo ? Number(codigo) : null },
            });
        },
    });
    if (!animal) {
        return;
    }
    estado.selecionados.clear();
    atualizarSelecao();
    mostrarAviso($('#aviso-pagina'), 'sucesso', [
        `${formatarNumero(ids.length)} registros vinculados ao animal código ${animal.id}. `,
        criar('a', { href: `/painel/animal.html?id=${animal.id}`, texto: 'Abrir o cadastro do animal' }),
    ]);
    await carregar(estado.pagina);
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    if (!(await iniciarPainel('fotos', 'editaRegistro'))) {
        return;
    }
    try {
        estado.opcoes = await carregarOpcoes();
        const filtros = await criarFiltros($('#filtros'), {
            chave: 'fotos',
            aoAplicar: (valores) => {
                estado.filtros = valores;
                carregar(1);
            },
        });
        estado.filtros = filtros.valores();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar a página.');
        return;
    }

    const botaoJuntar = botao('Juntar no mesmo animal', { variante: 'primario', icone: 'pata', aoClicar: juntar });
    botaoJuntar.id = 'botao-juntar';
    const botaoLimpar = botao('Limpar seleção', {
        variante: 'texto',
        aoClicar: () => {
            estado.selecionados.clear();
            atualizarSelecao();
            carregar(estado.pagina);
        },
    });
    botaoLimpar.id = 'botao-limpar';
    substituir($('#acoes-selecao'), [botaoJuntar, botaoLimpar, linkBotao('Ver animais', '/painel/animais.html', { variante: 'texto' })]);
    $('#apenas-sem-animal').addEventListener('change', () => carregar(1));
    atualizarSelecao();
    await carregar(1);
}

iniciar();
