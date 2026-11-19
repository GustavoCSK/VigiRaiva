/**
 * Página painel/animal.html: cadastro (sem ?id=) ou detalhe e edição
 * (?id=) de um animal, com situação atual de vacinação, castração e
 * recolhimento (RN10), matilha (RN08), registros vinculados (RN05) e fotos.
 * @module paginas/animal
 */

import { ErroApi, requisitar } from '../core/api.js';
import { $, botao, criar, definirEnviando, exibirErros, limparErros, mostrarAviso, selo, substituir } from '../core/dom.js';
import { formatarDataHora, nomeBairro } from '../core/formatadores.js';
import { carregarOpcoes, OPCOES_SIM_NAO, rotulo } from '../core/opcoes.js';
import { pode } from '../core/sessao.js';
import { campoAreaTexto, campoEntrada, campoSelecao, grupoOpcoes, lerFormulario } from '../componentes/campos.js';
import { confirmar } from '../componentes/dialogo.js';
import { iniciarPainel } from '../componentes/menu-painel.js';
import { criarTabela } from '../componentes/tabela.js';

const APELIDO_MAX = 80;
const OBSERVACOES_MAX = 2000;

const estado = { usuario: null, opcoes: null, matilhas: [], animal: null };

/**
 * Formulário do animal (criação ou edição).
 * @param {Object|null} animal - Animal atual, ou null para criar.
 * @returns {HTMLFormElement} Formulário.
 */
function formularioAnimal(animal) {
    const { opcoes } = estado;
    const avisoForm = criar('div', { 'aria-live': 'assertive' });
    const salvar = botao(animal ? 'Salvar alterações' : 'Cadastrar animal', { variante: 'primario', tipo: 'submit' });
    const formulario = criar('form', { classe: 'formulario', novalidate: true }, [
        campoEntrada({ rotulo: 'Apelido ou identificação', nome: 'apelido', valor: animal?.apelido ?? '', opcional: true, ajuda: 'Ex.: Caramelo da praça.', atributos: { maxlength: APELIDO_MAX } }),
        grupoOpcoes({ legenda: 'Porte', nome: 'porte', opcoes: opcoes.porte, valor: animal?.porte }),
        grupoOpcoes({ legenda: 'Condição', nome: 'condicao', opcoes: opcoes.condicao, valor: animal?.condicao }),
        grupoOpcoes({ legenda: 'Agressivo?', nome: 'agressivo', opcoes: OPCOES_SIM_NAO, valor: animal ? Number(animal.agressivo) : null }),
        grupoOpcoes({ legenda: 'Vacinado?', nome: 'vacinado', opcoes: opcoes.situacao, valor: animal?.vacinado ?? 'nao' }),
        grupoOpcoes({ legenda: 'Castrado?', nome: 'castrado', opcoes: opcoes.situacao, valor: animal?.castrado ?? 'nao' }),
        grupoOpcoes({ legenda: 'Recolhido?', nome: 'recolhido', opcoes: opcoes.situacao, valor: animal?.recolhido ?? 'nao' }),
        campoSelecao({
            rotulo: 'Matilha',
            nome: 'matilha_id',
            opcoes: estado.matilhas.map((matilha) => ({ valor: matilha.id, rotulo: matilha.nome })),
            valor: animal?.matilha_id ?? '',
            textoVazio: 'Sem matilha',
            opcional: true,
        }),
        campoAreaTexto({ rotulo: 'Observações', nome: 'observacoes', valor: animal?.observacoes ?? '', max: OBSERVACOES_MAX, linhas: 4 }),
        avisoForm,
        criar('div', { classe: 'acoes' }, salvar),
    ]);
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limparErros(formulario);
        avisoForm.replaceChildren();
        definirEnviando(salvar, true, 'Salvando...');
        try {
            const dados = lerFormulario(formulario);
            if (animal) {
                estado.animal = await requisitar(`/animais/${animal.id}`, { metodo: 'PUT', corpo: dados });
                desenhar();
                mostrarAviso($('#aviso-pagina'), 'sucesso', 'Animal atualizado.');
            } else {
                const criado = await requisitar('/animais', { metodo: 'POST', corpo: dados });
                window.location.assign(`/painel/animal.html?id=${criado.id}&criado=1`);
            }
        } catch (erro) {
            definirEnviando(salvar, false);
            if (erro instanceof ErroApi) {
                exibirErros(formulario, erro, avisoForm);
            } else {
                mostrarAviso(avisoForm, 'erro', 'Não foi possível salvar.');
            }
        }
    });
    return formulario;
}

/**
 * Desenha o detalhe do animal.
 */
function desenhar() {
    const animal = estado.animal;
    const nome = animal.apelido ?? `Animal código ${animal.id}`;
    document.title = `${nome} | Painel Vigiraiva`;
    $('#titulo-pagina').textContent = nome;
    $('#subtitulo').textContent = `Código ${animal.id} · cadastrado por ${animal.criado_por_nome} em ${formatarDataHora(animal.criado_em)}`;

    const registros = criar('div');
    const tabela = criarTabela(registros, {
        rotulo: 'Registros vinculados',
        textoVazio: 'Nenhum registro vinculado a este animal.',
        linkPara: (r) => `/painel/registro.html?id=${r.id}`,
        colunas: [
            { titulo: 'Protocolo', valor: (r) => criar('a', { classe: 'mono', href: `/painel/registro.html?id=${r.id}`, texto: r.protocolo }) },
            { titulo: 'Data', valor: (r) => formatarDataHora(r.data_hora_ocorrencia) },
            { titulo: 'Tipo', valor: (r) => rotulo(estado.opcoes, 'tipo', r.tipo) },
            { titulo: 'Bairro', valor: (r) => nomeBairro(r.bairro_nome) },
            { titulo: 'Status', valor: (r) => selo(r.status_nome, r.status_cor) },
        ],
    });
    tabela.renderizar(animal.registros);

    const fotos = animal.fotos.length
        ? criar('div', { classe: 'galeria' }, animal.fotos.map((foto) => criar('figure', { classe: 'galeria__item' }, [
            criar('a', { href: `/api/fotos/${foto.id}`, target: '_blank', rel: 'noopener' }, criar('img', {
                classe: 'galeria__imagem',
                src: `/api/fotos/${foto.id}`,
                alt: `Foto ${String(foto.numero).padStart(2, '0')} do protocolo ${foto.protocolo}`,
                loading: 'lazy',
            })),
            criar('figcaption', {}, criar('a', { classe: 'mono', href: `/painel/registro.html?id=${foto.registro_id}`, texto: `${foto.protocolo}-${String(foto.numero).padStart(2, '0')}` })),
        ])))
        : criar('p', { classe: 'estado-vazio', texto: 'Nenhuma foto nos registros vinculados.' });

    substituir($('#detalhe-animal'), criar('div', { classe: 'detalhe' }, [
        criar('div', { classe: 'secao' }, [
            criar('section', { classe: 'cartao secao', 'aria-labelledby': 'titulo-dados' }, [
                criar('h2', { classe: 'cartao__titulo', id: 'titulo-dados', texto: 'Dados e situação atual' }),
                formularioAnimal(animal),
            ]),
            criar('section', { classe: 'secao', 'aria-labelledby': 'titulo-registros' }, [criar('h2', { id: 'titulo-registros', texto: 'Registros vinculados' }), registros]),
            criar('section', { classe: 'secao', 'aria-labelledby': 'titulo-fotos' }, [criar('h2', { id: 'titulo-fotos', texto: 'Fotos dos registros' }), fotos]),
        ]),
        criar('aside', { classe: 'detalhe__lateral' }, [
            criar('section', { classe: 'cartao secao' }, [
                criar('h2', { classe: 'cartao__titulo', texto: 'Matilha' }),
                animal.matilha_id
                    ? criar('p', {}, criar('a', { href: '/painel/matilhas.html', texto: animal.matilha_nome }))
                    : criar('p', { classe: 'texto-suave', texto: 'Não pertence a nenhuma matilha.' }),
            ]),
            pode(estado.usuario, 'gestao') ? cartaoExcluir(animal) : null,
        ]),
    ]));
}

/**
 * Cartão de exclusão (gestor e admin).
 * @param {Object} animal - Animal.
 * @returns {HTMLElement} Cartão.
 */
function cartaoExcluir(animal) {
    return criar('section', { classe: 'cartao secao' }, [
        criar('h2', { classe: 'cartao__titulo', texto: 'Excluir animal' }),
        criar('p', { classe: 'campo__ajuda', texto: 'Os registros vinculados continuam no sistema, só sem o vínculo.' }),
        botao('Excluir animal', {
            variante: 'perigo',
            icone: 'lixeira',
            aoClicar: async () => {
                const confirmado = await confirmar({
                    titulo: 'Excluir animal',
                    mensagem: `O cadastro "${animal.apelido ?? `código ${animal.id}`}" será apagado. Os registros vinculados ficam sem animal.`,
                    textoConfirmar: 'Excluir animal',
                    perigo: true,
                });
                if (!confirmado) {
                    return;
                }
                try {
                    await requisitar(`/animais/${animal.id}`, { metodo: 'DELETE' });
                    window.location.assign('/painel/animais.html');
                } catch (erro) {
                    mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível excluir.');
                }
            },
        }),
    ]);
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    estado.usuario = await iniciarPainel('animais');
    if (!estado.usuario) {
        return;
    }
    const parametros = new URLSearchParams(window.location.search);
    const id = Number(parametros.get('id'));
    const aviso = $('#aviso-pagina');
    try {
        [estado.opcoes, estado.matilhas] = await Promise.all([carregarOpcoes(), requisitar('/matilhas')]);
        if (!parametros.has('id')) {
            if (!pode(estado.usuario, 'editaRegistro')) {
                mostrarAviso(aviso, 'alerta', 'Seu perfil não pode cadastrar animais.');
                return;
            }
            $('#titulo-pagina').textContent = 'Novo animal';
            $('#subtitulo').textContent = 'Para aproveitar os dados de uma ocorrência, use "Criar animal a partir deste registro" na tela do registro.';
            substituir($('#detalhe-animal'), criar('section', { classe: 'cartao' }, formularioAnimal(null)));
            return;
        }
        estado.animal = await requisitar(`/animais/${id}`);
        desenhar();
        if (parametros.has('criado')) {
            mostrarAviso(aviso, 'sucesso', 'Animal cadastrado. Revise a situação e salve se precisar.');
        }
    } catch (erro) {
        mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível carregar o animal.');
    }
}

iniciar();
