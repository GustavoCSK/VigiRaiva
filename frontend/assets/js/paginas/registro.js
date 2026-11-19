/**
 * Página painel/registro.html?id=: detalhe do registro com as abas Dados,
 * Fotos, Saúde (só agressão) e Histórico, mudança de status (RN01) e vínculo
 * com animal (RN05).
 * @module paginas/registro
 */

import { ErroApi, requisitar } from '../core/api.js';
import {
    $, botao, criar, definirEnviando, exibirErros, icone, limparErros, linkBotao, mostrarAviso, selo, substituir,
} from '../core/dom.js';
import { formatarDataHora, nomeBairro, simNao } from '../core/formatadores.js';
import { carregarOpcoes, OPCOES_SIM_NAO, rotulo } from '../core/opcoes.js';
import { pode } from '../core/sessao.js';
import { campoAreaTexto, campoEntrada, campoSelecao, grupoCaixas, grupoOpcoes, lerFormulario } from '../componentes/campos.js';
import { confirmar } from '../componentes/dialogo.js';
import { montarFormularioRegistro } from '../componentes/formulario-registro.js';
import { criarMapa, marcadorRegistro } from '../componentes/mapa.js';
import { iniciarPainel } from '../componentes/menu-painel.js';
import { criarUploadFotos } from '../componentes/upload-fotos.js';

const LIMITE_FOTOS_REGISTRO = 20;
const OBSERVACOES_SAUDE_MAX = 2000;

const estado = {
    id: 0,
    usuario: null,
    opcoes: null,
    bairros: [],
    statusAtivos: [],
    registro: null,
    abaAtual: 'dados',
};

/**
 * Busca o registro e redesenha a página inteira.
 * @returns {Promise<void>}
 */
async function carregar() {
    estado.registro = await requisitar(`/registros/${estado.id}`);
    desenhar();
}

/**
 * Executa uma ação, recarrega a página e mostra o resultado no aviso.
 * @param {() => Promise<any>} acao - Chamada à API.
 * @param {string} sucesso - Mensagem de sucesso.
 * @returns {Promise<boolean>} Verdadeiro se deu certo.
 */
async function executar(acao, sucesso) {
    const aviso = $('#aviso-pagina');
    try {
        await acao();
        await carregar();
        mostrarAviso(aviso, 'sucesso', sucesso);
        return true;
    } catch (erro) {
        mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível concluir a ação.');
        return false;
    }
}

/**
 * Desenha cabeçalho, abas e coluna lateral.
 */
function desenhar() {
    const registro = estado.registro;
    const tipo = rotulo(estado.opcoes, 'tipo', registro.tipo);
    document.title = `Registro ${registro.protocolo} | Painel Vigiraiva`;
    substituir($('#titulo-pagina'), ['Registro ', criar('span', { classe: 'protocolo-titulo', texto: registro.protocolo })]);
    $('#subtitulo').textContent = `${tipo} · ${nomeBairro(registro.bairro_nome)} · ${rotulo(estado.opcoes, 'origem', registro.origem)}`;

    const abas = [
        { id: 'dados', texto: 'Dados', montar: abaDados },
        { id: 'fotos', texto: `Fotos (${registro.fotos.length})`, montar: abaFotos },
        registro.tipo === 'agressao' ? { id: 'saude', texto: 'Saúde', montar: abaSaude } : null,
        { id: 'historico', texto: 'Histórico', montar: abaHistorico },
    ].filter(Boolean);
    if (!abas.some((aba) => aba.id === estado.abaAtual)) {
        estado.abaAtual = 'dados';
    }

    substituir($('#detalhe'), criar('div', { classe: 'detalhe' }, [
        criar('div', {}, montarAbas(abas)),
        criar('aside', { classe: 'detalhe__lateral', 'aria-label': 'Ações do registro' }, [
            cartaoStatus(),
            cartaoAnimal(),
            pode(estado.usuario, 'admin') ? cartaoExcluir() : null,
        ]),
    ]));
}

/**
 * Abas acessíveis (role="tab"), com setas do teclado para navegar.
 * @param {Array<{id: string, texto: string, montar: () => Node}>} abas - Abas.
 * @returns {Array<HTMLElement>} Lista de abas e painel.
 */
function montarAbas(abas) {
    const painel = criar('div', { role: 'tabpanel', id: 'painel-aba', tabindex: '0' });
    const botoes = abas.map((aba) => criar('button', {
        classe: 'abas__aba',
        type: 'button',
        role: 'tab',
        id: `aba-${aba.id}`,
        'aria-controls': 'painel-aba',
        texto: aba.texto,
        aoClicar: () => mostrar(aba.id),
    }));
    const mostrar = (id) => {
        estado.abaAtual = id;
        botoes.forEach((botaoAba, indice) => {
            const ativa = abas[indice].id === id;
            botaoAba.setAttribute('aria-selected', String(ativa));
            botaoAba.tabIndex = ativa ? 0 : -1;
        });
        painel.setAttribute('aria-labelledby', `aba-${id}`);
        substituir(painel, abas.find((aba) => aba.id === id).montar());
    };
    const lista = criar('div', { classe: 'abas__lista', role: 'tablist', 'aria-label': 'Seções do registro' }, botoes);
    lista.addEventListener('keydown', (evento) => {
        const atual = botoes.indexOf(document.activeElement);
        if (atual < 0 || !['ArrowLeft', 'ArrowRight'].includes(evento.key)) {
            return;
        }
        const proximo = (atual + (evento.key === 'ArrowRight' ? 1 : -1) + botoes.length) % botoes.length;
        botoes[proximo].focus();
        mostrar(abas[proximo].id);
    });
    queueMicrotask(() => mostrar(estado.abaAtual));
    return [lista, painel];
}

/**
 * Item de lista de definição.
 * @param {string} termo - Rótulo.
 * @param {Node|string} valor - Valor.
 * @returns {HTMLElement} Item.
 */
function dado(termo, valor) {
    return criar('div', { classe: 'lista-dados__item' }, [criar('dt', { texto: termo }), criar('dd', {}, valor === '' || valor === null ? 'Não informado' : valor)]);
}

/**
 * Aba Dados: informações do registro, mapa e edição.
 * @returns {HTMLElement} Conteúdo da aba.
 */
function abaDados() {
    const r = estado.registro;
    const elementoMapa = criar('div', { classe: 'mapa', role: 'img', 'aria-label': 'Local do registro no mapa' });
    const conteudo = criar('div', { classe: 'secao' }, [
        pode(estado.usuario, 'editaRegistro')
            ? criar('div', { classe: 'acoes' }, botao('Editar dados', { icone: 'editar', aoClicar: () => editarDados(conteudo) }))
            : null,
        criar('dl', { classe: 'lista-dados' }, [
            dado('Protocolo', criar('span', { classe: 'mono', texto: r.protocolo })),
            dado('Tipo', rotulo(estado.opcoes, 'tipo', r.tipo)),
            dado('Data da ocorrência', formatarDataHora(r.data_hora_ocorrencia)),
            dado('Registrado em', formatarDataHora(r.criado_em)),
            dado('Origem', rotulo(estado.opcoes, 'origem', r.origem)),
            dado('Registrado por', r.criado_por_nome ?? 'População (anônimo)'),
            dado('Bairro', nomeBairro(r.bairro_nome)),
            dado('Coordenadas', `${Number(r.latitude).toFixed(6)}, ${Number(r.longitude).toFixed(6)}`),
            dado('Porte', rotulo(estado.opcoes, 'porte', r.porte)),
            dado('Agressivo', simNao(r.agressivo)),
            dado('Condição aparente', rotulo(estado.opcoes, 'condicao', r.condicao)),
            dado('Em grupo', simNao(r.em_grupo)),
            Number(r.em_grupo) === 1 ? dado('Quantidade de cães', r.quantidade_caes ?? '') : null,
            dado('Validado em', r.validado_em ? formatarDataHora(r.validado_em) : 'Ainda não validado'),
        ]),
        criar('dl', { classe: 'lista-dados__item' }, dado('Ponto de referência', r.referencia ?? '')),
        elementoMapa,
    ]);
    queueMicrotask(() => {
        const mapa = criarMapa(elementoMapa, { centro: [Number(r.latitude), Number(r.longitude)], zoom: 16 });
        marcadorRegistro({ ...r, status_contabiliza: r.status_contabiliza }).addTo(mapa);
    });
    return conteudo;
}

/**
 * Troca a visão da aba Dados pelo formulário de edição.
 * @param {HTMLElement} contenedor - Conteúdo da aba Dados.
 */
function editarDados(contenedor) {
    const formulario = criar('form');
    substituir(contenedor, [
        criar('div', { classe: 'acoes' }, botao('Cancelar edição', { variante: 'texto', icone: 'voltar', aoClicar: () => desenhar() })),
        formulario,
    ]);
    montarFormularioRegistro(formulario, {
        modo: 'edicao',
        opcoes: estado.opcoes,
        valores: estado.registro,
        bairros: estado.bairros,
        textoEnviar: 'Salvar alterações',
        aoEnviar: async (dados) => {
            await requisitar(`/registros/${estado.id}`, { metodo: 'PUT', corpo: Object.fromEntries(dados.entries()) });
            await carregar();
            mostrarAviso($('#aviso-pagina'), 'sucesso', 'Dados do registro atualizados.');
        },
    });
}

/**
 * Aba Fotos: galeria protegida, inclusão e exclusão de fotos.
 * @returns {HTMLElement} Conteúdo da aba.
 */
function abaFotos() {
    const r = estado.registro;
    const podeExcluir = pode(estado.usuario, 'editaRegistro');
    const galeria = r.fotos.length
        ? criar('div', { classe: 'galeria' }, r.fotos.map((foto) => criar('figure', { classe: 'galeria__item' }, [
            criar('a', { href: `/api/fotos/${foto.id}`, target: '_blank', rel: 'noopener' }, criar('img', {
                classe: 'galeria__imagem',
                src: `/api/fotos/${foto.id}`,
                alt: `Foto ${String(foto.numero).padStart(2, '0')} do protocolo ${r.protocolo}`,
                loading: 'lazy',
            })),
            criar('figcaption', { classe: 'mono', texto: foto.nome_arquivo }),
            podeExcluir ? botao('Excluir', { pequeno: true, variante: 'perigo-contorno', icone: 'lixeira', aoClicar: () => excluirFoto(foto) }) : null,
        ])))
        : criar('p', { classe: 'estado-vazio', texto: 'Este registro não tem fotos.' });

    return criar('div', { classe: 'secao' }, [galeria, r.fotos.length < LIMITE_FOTOS_REGISTRO ? formularioNovasFotos() : null]);
}

/**
 * Formulário para acrescentar fotos (recebem os próximos números).
 * @returns {HTMLFormElement} Formulário.
 */
function formularioNovasFotos() {
    const restantes = LIMITE_FOTOS_REGISTRO - estado.registro.fotos.length;
    const entrada = criar('input', { id: 'novas-fotos', classe: 'so-leitor', type: 'file', accept: 'image/*', multiple: true });
    const lista = criar('div', { classe: 'miniaturas' });
    const avisoFotos = criar('div', { 'aria-live': 'polite' });
    const enviar = botao('Enviar fotos', { variante: 'primario', tipo: 'submit' });
    const formulario = criar('form', { classe: 'cartao formulario', novalidate: true }, [
        criar('h3', { texto: 'Acrescentar fotos' }),
        criar('p', { classe: 'campo__ajuda', texto: `Ainda cabem ${restantes} fotos neste registro.` }),
        entrada,
        criar('label', { classe: 'botao', for: 'novas-fotos' }, [icone('camera'), 'Escolher fotos']),
        lista,
        avisoFotos,
        criar('div', { classe: 'acoes' }, enviar),
    ]);
    const upload = criarUploadFotos({ entrada, lista, aviso: avisoFotos, limite: restantes });
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const arquivos = upload.arquivos();
        if (!arquivos.length) {
            mostrarAviso(avisoFotos, 'alerta', 'Escolha ao menos uma foto.');
            return;
        }
        const dados = new FormData();
        arquivos.forEach((arquivo) => dados.append('fotos[]', arquivo, arquivo.name));
        definirEnviando(enviar, true);
        const deuCerto = await executar(() => requisitar(`/registros/${estado.id}/fotos`, { metodo: 'POST', corpo: dados }), 'Fotos adicionadas.');
        if (!deuCerto) {
            definirEnviando(enviar, false);
        }
    });
    return formulario;
}

/**
 * Exclui uma foto após confirmação.
 * @param {{id: number, nome_arquivo: string}} foto - Foto.
 * @returns {Promise<void>}
 */
async function excluirFoto(foto) {
    const confirmado = await confirmar({
        titulo: 'Excluir foto',
        mensagem: `A foto ${foto.nome_arquivo} será apagada definitivamente. O número dela não é reaproveitado.`,
        textoConfirmar: 'Excluir foto',
        perigo: true,
    });
    if (confirmado) {
        await executar(() => requisitar(`/fotos/${foto.id}`, { metodo: 'DELETE' }), 'Foto excluída.');
    }
}

/**
 * Aba Saúde (RN02): avaliação das lesões pelo profissional de saúde.
 * @returns {HTMLElement} Conteúdo da aba.
 */
function abaSaude() {
    const avaliacao = estado.registro.avaliacao;
    const podeEditar = pode(estado.usuario, 'saude');
    const resumo = avaliacao
        ? criar('p', { classe: 'texto-suave', texto: `Última avaliação por ${avaliacao.profissional_nome} em ${formatarDataHora(avaliacao.atualizado_em)}.` })
        : criar('p', { classe: 'texto-suave', texto: 'Ainda sem avaliação de saúde.' });
    if (!podeEditar) {
        return criar('div', { classe: 'secao' }, [resumo, avaliacao ? resumoSaude(avaliacao) : null,
            criar('p', { classe: 'campo__ajuda', texto: 'Apenas profissionais de saúde, gestores e administradores preenchem esta aba.' })]);
    }
    return criar('div', { classe: 'secao' }, [resumo, formularioSaude(avaliacao)]);
}

/**
 * Leitura da avaliação para quem não pode editar.
 * @param {Object} avaliacao - Avaliação de saúde.
 * @returns {HTMLElement} Lista de dados.
 */
function resumoSaude(avaliacao) {
    return criar('dl', { classe: 'lista-dados' }, [
        dado('Já houve ataque', simNao(avaliacao.ja_houve_ataque)),
        dado('Características das lesões', avaliacao.lesoes.map((lesao) => rotulo(estado.opcoes, 'lesao', lesao)).join(', ')),
        dado('Vacinado', rotulo(estado.opcoes, 'situacao', avaliacao.vacinado)),
        dado('Castrado', rotulo(estado.opcoes, 'situacao', avaliacao.castrado)),
        dado('Observações', avaliacao.observacoes ?? ''),
    ]);
}

/**
 * Formulário da aba Saúde.
 * @param {Object|null} avaliacao - Avaliação atual.
 * @returns {HTMLFormElement} Formulário.
 */
function formularioSaude(avaliacao) {
    const situacoes = estado.opcoes.situacao;
    // O PRD pede Sim/Não para vacinação; "Em andamento" só aparece se já estiver gravado (RN10).
    const opcoesVacina = avaliacao?.vacinado === 'em_andamento' ? situacoes : situacoes.filter((opcao) => opcao.valor !== 'em_andamento');
    const avisoForm = criar('div', { 'aria-live': 'assertive' });
    const salvar = botao('Salvar avaliação', { variante: 'primario', tipo: 'submit' });
    const formulario = criar('form', { classe: 'formulario', novalidate: true }, [
        grupoOpcoes({ legenda: 'Já houve ataque deste animal antes?', nome: 'ja_houve_ataque', opcoes: OPCOES_SIM_NAO, valor: avaliacao ? Number(avaliacao.ja_houve_ataque) : null }),
        grupoCaixas({ legenda: 'Características das lesões', nome: 'lesoes', opcoes: estado.opcoes.lesao, valores: avaliacao?.lesoes ?? [] }),
        grupoOpcoes({ legenda: 'Vacinado?', nome: 'vacinado', opcoes: opcoesVacina, valor: avaliacao?.vacinado }),
        grupoOpcoes({ legenda: 'Castrado?', nome: 'castrado', opcoes: situacoes, valor: avaliacao?.castrado }),
        campoAreaTexto({ rotulo: 'Observações', nome: 'observacoes', valor: avaliacao?.observacoes ?? '', max: OBSERVACOES_SAUDE_MAX, linhas: 4 }),
        criar('p', { classe: 'campo__ajuda', texto: 'Ao salvar, um registro Pendente passa a Validado. Se houver animal vinculado, a vacinação e a castração dele também são atualizadas.' }),
        avisoForm,
        criar('div', { classe: 'acoes' }, salvar),
    ]);
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limparErros(formulario);
        avisoForm.replaceChildren();
        definirEnviando(salvar, true, 'Salvando...');
        try {
            await requisitar(`/registros/${estado.id}/avaliacao`, { metodo: 'PUT', corpo: lerFormulario(formulario, { listas: ['lesoes'] }) });
            await carregar();
            mostrarAviso($('#aviso-pagina'), 'sucesso', 'Avaliação de saúde salva.');
        } catch (erro) {
            definirEnviando(salvar, false);
            if (erro instanceof ErroApi) {
                exibirErros(formulario, erro, avisoForm);
            } else {
                mostrarAviso(avisoForm, 'erro', 'Não foi possível salvar a avaliação.');
            }
        }
    });
    return formulario;
}

/**
 * Aba Histórico: todas as mudanças de status (RN01).
 * @returns {HTMLElement} Conteúdo da aba.
 */
function abaHistorico() {
    const historico = estado.registro.historico;
    if (!historico.length) {
        return criar('p', { classe: 'estado-vazio', texto: 'Sem histórico.' });
    }
    return criar('ol', { classe: 'historico', role: 'list' }, historico.map((item) => criar('li', { classe: 'historico__item' }, [
        criar('p', {}, item.status_anterior_nome
            ? [`${item.status_anterior_nome} para `, selo(item.status_novo_nome, item.status_novo_cor)]
            : ['Criado como ', selo(item.status_novo_nome, item.status_novo_cor)]),
        criar('p', { classe: 'texto-pequeno texto-suave', texto: `${formatarDataHora(item.criado_em)} · ${item.usuario_nome ?? 'População (anônimo)'}` }),
        item.observacao ? criar('p', { classe: 'texto-pequeno', texto: item.observacao }) : null,
    ])));
}

/**
 * Cartão para mudar o status com observação.
 * @returns {HTMLElement} Cartão.
 */
function cartaoStatus() {
    const r = estado.registro;
    const opcoes = estado.statusAtivos.filter((status) => status.id !== r.status_id).map((status) => ({ valor: status.id, rotulo: status.nome }));
    const avisoStatus = criar('div', { 'aria-live': 'assertive' });
    const alterar = botao('Alterar status', { variante: 'primario', tipo: 'submit' });
    const formulario = criar('form', { classe: 'formulario', novalidate: true }, [
        campoSelecao({ rotulo: 'Novo status', nome: 'status_id', opcoes, textoVazio: 'Selecione' }),
        campoAreaTexto({ rotulo: 'Observação', nome: 'observacao', max: 500, linhas: 2 }),
        avisoStatus,
        alterar,
    ]);
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limparErros(formulario);
        const dados = lerFormulario(formulario);
        definirEnviando(alterar, true, 'Salvando...');
        try {
            await requisitar(`/registros/${estado.id}/status`, { metodo: 'PATCH', corpo: { status_id: dados.status_id, observacao: dados.observacao } });
            await carregar();
            mostrarAviso($('#aviso-pagina'), 'sucesso', 'Status alterado.');
        } catch (erro) {
            definirEnviando(alterar, false);
            if (erro instanceof ErroApi) {
                exibirErros(formulario, erro, avisoStatus);
            }
        }
    });
    return criar('section', { classe: 'cartao secao', 'aria-labelledby': 'titulo-status' }, [
        criar('h2', { classe: 'cartao__titulo', id: 'titulo-status', texto: 'Status' }),
        criar('p', {}, selo(r.status_nome, r.status_cor)),
        Number(r.status_contabiliza) === 1
            ? criar('p', { classe: 'campo__ajuda', texto: 'Este status conta nas estatísticas e relatórios.' })
            : criar('p', { classe: 'campo__ajuda', texto: 'Este status não conta nas estatísticas nem nos relatórios.' }),
        formulario,
    ]);
}

/**
 * Cartão do animal vinculado (RN05): mostrar, desvincular, vincular ou criar.
 * @returns {HTMLElement} Cartão.
 */
function cartaoAnimal() {
    const r = estado.registro;
    const podeVincular = pode(estado.usuario, 'editaRegistro');
    const conteudo = [criar('h2', { classe: 'cartao__titulo', id: 'titulo-animal', texto: 'Animal vinculado' })];
    if (r.animal_id) {
        conteudo.push(
            criar('p', {}, criar('a', { href: `/painel/animal.html?id=${r.animal_id}`, texto: r.animal_apelido ? `${r.animal_apelido} (código ${r.animal_id})` : `Animal código ${r.animal_id}` })),
            podeVincular ? botao('Desvincular', {
                pequeno: true,
                icone: 'vinculo',
                aoClicar: () => executar(() => requisitar(`/registros/${estado.id}/animal`, { metodo: 'PATCH', corpo: { animal_id: null } }), 'Animal desvinculado.'),
            }) : null,
        );
    } else {
        conteudo.push(criar('p', { classe: 'texto-suave', texto: 'Nenhum animal vinculado.' }));
        if (podeVincular) {
            conteudo.push(buscaAnimal(), botao('Criar animal a partir deste registro', {
                icone: 'mais',
                aoClicar: criarAnimal,
            }));
        }
    }
    return criar('section', { classe: 'cartao secao', 'aria-labelledby': 'titulo-animal' }, conteudo);
}

/**
 * Busca de animal por apelido ou código para vincular.
 * @returns {HTMLFormElement} Formulário de busca.
 */
function buscaAnimal() {
    const resultados = criar('ul', { classe: 'lista-dados', role: 'list', 'aria-live': 'polite' });
    const formulario = criar('form', { classe: 'formulario', role: 'search', novalidate: true }, [
        campoEntrada({ rotulo: 'Vincular a um animal existente', nome: 'busca', tipo: 'search', ajuda: 'Busque pelo apelido ou pelo código do animal.' }),
        botao('Buscar', { tipo: 'submit', pequeno: true }),
        resultados,
    ]);
    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        const busca = lerFormulario(formulario).busca?.trim();
        try {
            const animais = await requisitar('/animais', { query: { busca, por_pagina: 10 } });
            substituir(resultados, animais.length ? animais.map((animal) => criar('li', { classe: 'acoes' }, [
                criar('span', { texto: `${animal.apelido ?? 'Sem apelido'} (código ${animal.id}, ${rotulo(estado.opcoes, 'porte', animal.porte)})` }),
                botao('Vincular', {
                    pequeno: true,
                    variante: 'primario',
                    aoClicar: () => executar(() => requisitar(`/registros/${estado.id}/animal`, { metodo: 'PATCH', corpo: { animal_id: animal.id } }), 'Animal vinculado.'),
                }),
            ])) : criar('li', { classe: 'texto-suave', texto: 'Nenhum animal encontrado.' }));
        } catch (erro) {
            substituir(resultados, criar('li', { classe: 'campo__erro', texto: erro.mensagem ?? 'Falha na busca.' }));
        }
    });
    return formulario;
}

/**
 * Cria um animal com os dados do registro e abre o cadastro dele.
 * @returns {Promise<void>}
 */
async function criarAnimal() {
    try {
        const animal = await requisitar('/animais', { metodo: 'POST', corpo: { registro_id: estado.id } });
        window.location.assign(`/painel/animal.html?id=${animal.id}&criado=1`);
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível criar o animal.');
    }
}

/**
 * Cartão de exclusão do registro (somente admin).
 * @returns {HTMLElement} Cartão.
 */
function cartaoExcluir() {
    return criar('section', { classe: 'cartao secao', 'aria-labelledby': 'titulo-excluir' }, [
        criar('h2', { classe: 'cartao__titulo', id: 'titulo-excluir', texto: 'Excluir registro' }),
        criar('p', { classe: 'campo__ajuda', texto: 'No uso normal, prefira o status Rejeitado. A exclusão apaga o registro, o histórico e as fotos.' }),
        botao('Excluir registro', {
            variante: 'perigo',
            icone: 'lixeira',
            aoClicar: async () => {
                const confirmado = await confirmar({
                    titulo: 'Excluir registro',
                    mensagem: `O registro ${estado.registro.protocolo} e as fotos dele serão apagados definitivamente.`,
                    textoConfirmar: 'Excluir registro',
                    perigo: true,
                });
                if (!confirmado) {
                    return;
                }
                try {
                    await requisitar(`/registros/${estado.id}`, { metodo: 'DELETE' });
                    window.location.assign('/painel/registros.html');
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
    estado.usuario = await iniciarPainel('registros');
    if (!estado.usuario) {
        return;
    }
    const parametros = new URLSearchParams(window.location.search);
    estado.id = Number(parametros.get('id'));
    const aviso = $('#aviso-pagina');
    if (!Number.isInteger(estado.id) || estado.id < 1) {
        mostrarAviso(aviso, 'erro', ['Registro não informado. ', linkBotao('Voltar para a lista', '/painel/registros.html', { pequeno: true })]);
        return;
    }
    try {
        [estado.opcoes, estado.bairros, estado.statusAtivos] = await Promise.all([
            carregarOpcoes(),
            requisitar('/bairros'),
            requisitar('/status', { query: { ativos: 1 } }),
        ]);
        await carregar();
        if (parametros.has('criado')) {
            mostrarAviso(aviso, 'sucesso', `Registro salvo com o protocolo ${estado.registro.protocolo}.`);
        }
    } catch (erro) {
        mostrarAviso(aviso, 'erro', erro.mensagem ?? 'Não foi possível carregar o registro.');
    }
}

iniciar();
