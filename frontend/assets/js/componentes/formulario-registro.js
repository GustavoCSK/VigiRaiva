/**
 * Formulário de registro compartilhado entre o formulário público
 * (registrar.html), o cadastro em campo (painel/novo-registro.html) e a edição
 * de um registro (painel/registro.html).
 *
 * Aplica RN06: apenas os campos do formulário de registro. O bairro nunca é
 * perguntado ao cidadão (RN09); só aparece na edição, para correção manual.
 * @module componentes/formulario-registro
 */

import { ErroApi } from '../core/api.js';
import {
    anexar, botao, criar, definirEnviando, exibirErros, icone, limparAviso, limparErroAoCorrigir, limparErros, mostrarAviso,
} from '../core/dom.js';
import { apiParaEntradaDataHora, paraEntradaDataHora } from '../core/formatadores.js';
import { OPCOES_SIM_NAO } from '../core/opcoes.js';
import { campoAreaTexto, campoEntrada, campoSelecao, grupoOpcoes } from './campos.js';
import { criarSeletorLocal } from './seletor-local.js';
import { criarUploadFotos } from './upload-fotos.js';

/** Limites iguais aos do backend (config.php). */
const LIMITES = Object.freeze({ referencia: 280, quantidadeCaes: 50, fotosPublico: 5, fotosInterno: 20 });

/** Valor do seletor de bairro que deixa o sistema identificar pelo mapa. */
export const BAIRRO_AUTOMATICO = 'automatico';

/** Erros da API que devem aparecer no bloco de localização. */
const APELIDOS_ERRO = { latitude: 'localizacao', longitude: 'localizacao' };

/** Mensagens da conferência feita antes de enviar (iguais às do backend). */
const OBRIGATORIOS = {
    tipo: 'Escolha o tipo de registro.',
    porte: 'Escolha o porte do animal.',
    agressivo: 'Informe se o animal estava agressivo.',
    condicao: 'Escolha a condição aparente.',
    em_grupo: 'Informe se o animal estava em grupo.',
};

/**
 * Monta o formulário dentro de um <form> vazio.
 * @param {HTMLFormElement} formulario - Formulário (vazio) da página.
 * @param {{modo: 'publico'|'interno'|'edicao', opcoes: Object, tipoInicial?: string,
 *          valores?: Object, bairros?: Array<{id: number, nome: string}>, textoEnviar?: string,
 *          aoEnviar: (dados: FormData) => Promise<void>}} config
 * @returns {{reiniciar: () => void, mapa: any}} Controle do formulário e o mapa do seletor de local.
 */
export function montarFormularioRegistro(formulario, config) {
    const { modo, opcoes, valores = {}, aoEnviar } = config;
    const comFotos = modo !== 'edicao';
    const inicio = performance.now();

    const avisoGeral = criar('div', { 'aria-live': 'assertive' });
    const latitude = criar('input', { type: 'hidden', name: 'latitude' });
    const longitude = criar('input', { type: 'hidden', name: 'longitude' });
    const blocoLocal = montarBlocoLocal();
    const quantidade = campoEntrada({
        rotulo: 'Quantos cães?',
        nome: 'quantidade_caes',
        tipo: 'number',
        valor: valores.quantidade_caes ?? '',
        opcional: true,
        atributos: { min: 1, max: LIMITES.quantidadeCaes, inputmode: 'numeric' },
    });
    const emGrupo = grupoOpcoes({ legenda: 'Estava em grupo?', nome: 'em_grupo', opcoes: OPCOES_SIM_NAO, valor: valores.em_grupo, obrigatorio: true });
    const fotos = comFotos ? montarBlocoFotos(modo === 'publico' ? LIMITES.fotosPublico : LIMITES.fotosInterno) : null;
    const botaoEnviar = botao(config.textoEnviar ?? 'Enviar', { variante: 'primario', tipo: 'submit', icone: modo === 'edicao' ? null : 'sucesso' });
    botaoEnviar.classList.add('botao--grande', 'botao--bloco');

    formulario.classList.add('formulario');
    formulario.noValidate = true;
    formulario.replaceChildren();
    anexar(formulario, [
        grupoOpcoes({ legenda: 'O que aconteceu?', nome: 'tipo', opcoes: opcoes.tipo, valor: valores.tipo ?? config.tipoInicial, obrigatorio: true }),
        blocoLocal.elemento,
        latitude,
        longitude,
        campoEntrada({
            rotulo: 'Data e horário',
            nome: 'data_hora_ocorrencia',
            tipo: 'datetime-local',
            valor: valores.data_hora_ocorrencia ? apiParaEntradaDataHora(valores.data_hora_ocorrencia) : paraEntradaDataHora(),
            obrigatorio: true,
            atributos: { max: paraEntradaDataHora() },
        }),
        grupoOpcoes({ legenda: 'Porte', nome: 'porte', opcoes: opcoes.porte, valor: valores.porte, obrigatorio: true }),
        grupoOpcoes({ legenda: 'Estava agressivo?', nome: 'agressivo', opcoes: OPCOES_SIM_NAO, valor: valores.agressivo, obrigatorio: true }),
        grupoOpcoes({ legenda: 'Condição aparente', nome: 'condicao', opcoes: opcoes.condicao, valor: valores.condicao, obrigatorio: true }),
        emGrupo,
        quantidade,
        fotos?.elemento ?? null,
        campoAreaTexto({
            rotulo: 'Ponto de referência ou descrição',
            nome: 'referencia',
            valor: valores.referencia ?? '',
            max: LIMITES.referencia,
            ajuda: 'Ex.: em frente à escola, perto da praça.',
        }),
        modo === 'edicao' ? campoBairro(config.bairros ?? [], valores.bairro_id) : null,
        modo === 'publico' ? campoIsca() : null,
        avisoGeral,
        botaoEnviar,
    ]);
    limparErroAoCorrigir(formulario);

    const seletor = criarSeletorLocal({
        elementoMapa: blocoLocal.mapa,
        botaoGps: blocoLocal.botaoGps,
        elementoStatus: blocoLocal.status,
        usarGpsAoAbrir: modo !== 'edicao',
        limites: opcoes.limites_municipio ?? null,
        valorInicial: valores.latitude ? { latitude: valores.latitude, longitude: valores.longitude } : null,
        aoMudar: (local) => {
            latitude.value = String(local.latitude);
            longitude.value = String(local.longitude);
            blocoLocal.elemento.classList.remove('grupo-opcoes--invalido');
            blocoLocal.elemento.querySelector('[data-erro-para="localizacao"]').textContent = '';
        },
    });
    const upload = fotos ? criarUploadFotos({ entrada: fotos.entrada, lista: fotos.lista, aviso: fotos.aviso, limite: fotos.limite }) : null;

    const atualizarQuantidade = () => {
        const valor = formulario.querySelector('input[name="em_grupo"]:checked')?.value;
        quantidade.hidden = valor !== '1';
    };
    emGrupo.addEventListener('change', atualizarQuantidade);
    atualizarQuantidade();

    formulario.addEventListener('submit', async (evento) => {
        evento.preventDefault();
        limparErros(formulario);
        limparAviso(avisoGeral);
        const faltando = conferirObrigatorios(formulario, seletor.obter());
        if (Object.keys(faltando).length) {
            exibirErros(formulario, { mensagem: 'Verifique os campos destacados.', campos: faltando }, avisoGeral, APELIDOS_ERRO);
            return;
        }
        const dados = montarDados(formulario, modo, upload, inicio);
        definirEnviando(botaoEnviar, true);
        try {
            await aoEnviar(dados);
        } catch (erro) {
            if (erro instanceof ErroApi) {
                exibirErros(formulario, erro, avisoGeral, APELIDOS_ERRO);
            } else {
                mostrarAviso(avisoGeral, 'erro', 'Não foi possível enviar. Tente novamente.');
            }
        } finally {
            definirEnviando(botaoEnviar, false);
        }
    });

    return {
        reiniciar: () => {
            formulario.reset();
            limparErros(formulario);
            limparAviso(avisoGeral);
            formulario.querySelector('[name="data_hora_ocorrencia"]').value = paraEntradaDataHora();
            seletor.limpar();
            upload?.limpar();
            atualizarQuantidade();
        },
        mapa: seletor.mapa,
    };
}

/**
 * Bloco "Onde foi?" com botão de GPS, mensagem de situação e mapa.
 * @returns {{elemento: HTMLFieldSetElement, mapa: HTMLElement, botaoGps: HTMLButtonElement, status: HTMLElement}}
 */
function montarBlocoLocal() {
    const mapa = criar('div', { classe: 'mapa', role: 'application', 'aria-label': 'Mapa para marcar o local. Toque no ponto da ocorrência.' });
    const botaoGps = botao('Usar minha localização', { icone: 'gps' });
    const status = criar('p', { classe: 'secao-local__status', 'aria-live': 'polite' });
    const elemento = criar('fieldset', { classe: 'grupo-opcoes secao-local', 'data-campo': 'localizacao' }, [
        criar('legend', { classe: 'grupo-opcoes__legenda', texto: 'Onde foi?' }),
        criar('div', { classe: 'aviso aviso--info' }, [
            icone('gps'),
            criar('div', { classe: 'aviso__texto' }, [
                criar('strong', { texto: 'Ative a localização do seu aparelho' }),
                ' e toque em "Usar minha localização", ',
                criar('strong', { texto: 'ou toque no mapa em cima do local' }),
                ' onde aconteceu. Você pode arrastar o marcador para ajustar.',
            ]),
        ]),
        botaoGps,
        // A mensagem fica abaixo do mapa: quando o texto muda de tamanho, o
        // mapa não se desloca e o alfinete não parece sair do ponto tocado.
        mapa,
        status,
        criar('p', { classe: 'campo__erro', 'data-erro-para': 'localizacao', 'aria-live': 'polite' }),
    ]);
    return { elemento, mapa, botaoGps, status };
}

/**
 * Bloco de fotos com <input type="file"> e miniaturas.
 * @param {number} limite - Quantidade máxima de fotos.
 * @returns {{elemento: HTMLElement, entrada: HTMLInputElement, lista: HTMLElement, aviso: HTMLElement, limite: number}}
 */
function montarBlocoFotos(limite) {
    const entrada = criar('input', {
        id: 'campo-fotos',
        classe: 'so-leitor',
        type: 'file',
        name: 'fotos_selecao',
        accept: 'image/*',
        multiple: true,
        capture: 'environment',
    });
    const rotulo = criar('label', { classe: 'botao', for: 'campo-fotos' }, [icone('camera'), 'Tirar ou escolher fotos']);
    const lista = criar('div', { classe: 'miniaturas' });
    const aviso = criar('div', { 'aria-live': 'polite' });
    const elemento = criar('div', { classe: 'campo' }, [
        criar('span', { classe: 'campo__rotulo' }, ['Fotos', criar('span', { classe: 'campo__opcional', texto: ' (opcional)' })]),
        criar('p', { classe: 'campo__ajuda', texto: `Até ${limite} fotos. Os dados do aparelho e da localização gravados na foto são apagados.` }),
        entrada,
        rotulo,
        lista,
        aviso,
        criar('p', { classe: 'campo__erro', 'data-erro-para': 'fotos', 'aria-live': 'polite' }),
    ]);
    entrada.addEventListener('focus', () => rotulo.classList.add('botao--foco'));
    entrada.addEventListener('blur', () => rotulo.classList.remove('botao--foco'));
    return { elemento, entrada, lista, aviso, limite };
}

/**
 * Seletor de bairro (só na edição pelo painel).
 * @param {Array<{id: number, nome: string}>} bairros - Bairros cadastrados.
 * @param {number|null} bairroAtual - Bairro atual do registro.
 * @returns {HTMLDivElement} Campo.
 */
function campoBairro(bairros, bairroAtual) {
    const campo = campoSelecao({
        rotulo: 'Bairro',
        nome: 'bairro_id',
        textoVazio: null,
        opcoes: [
            { valor: BAIRRO_AUTOMATICO, rotulo: 'Manter ou identificar pelo mapa' },
            { valor: '', rotulo: 'Bairro não identificado' },
            ...bairros.map((bairro) => ({ valor: bairro.id, rotulo: bairro.nome })),
        ],
        valor: BAIRRO_AUTOMATICO,
    });
    campo.append(criar('p', {
        classe: 'campo__ajuda',
        texto: `Bairro atual: ${bairros.find((bairro) => bairro.id === bairroAtual)?.nome ?? 'não identificado'}. Se o local mudar e você não escolher um bairro, ele é identificado pelo mapa.`,
    }));
    return campo;
}

/**
 * Campo-isca (honeypot): invisível para pessoas; robôs costumam preenchê-lo.
 * @returns {HTMLDivElement} Campo escondido.
 */
function campoIsca() {
    return criar('div', { classe: 'isca', 'aria-hidden': 'true' }, [
        criar('label', { for: 'campo-site', texto: 'Não preencha este campo' }),
        criar('input', { id: 'campo-site', type: 'text', name: 'site', tabindex: '-1', autocomplete: 'off' }),
    ]);
}

/**
 * Confere os campos obrigatórios antes de enviar, para poupar o envio das fotos.
 * @param {HTMLFormElement} formulario - Formulário.
 * @param {{latitude: number, longitude: number}|null} local - Local marcado.
 * @returns {Object<string, string>} Mensagem por campo faltando.
 */
function conferirObrigatorios(formulario, local) {
    const faltando = {};
    for (const [nome, mensagem] of Object.entries(OBRIGATORIOS)) {
        if (!formulario.querySelector(`input[name="${nome}"]:checked`)) {
            faltando[nome] = mensagem;
        }
    }
    if (!local) {
        faltando.localizacao = 'Informe o local: use o GPS ou toque no mapa.';
    }
    if (!formulario.querySelector('[name="data_hora_ocorrencia"]').value) {
        faltando.data_hora_ocorrencia = 'Informe a data e o horário.';
    }
    return faltando;
}

/**
 * Monta o FormData do envio (campos, fotos[] e proteções anti-robô).
 * @param {HTMLFormElement} formulario - Formulário.
 * @param {string} modo - Modo do formulário.
 * @param {{arquivos: () => File[]}|null} upload - Fotos selecionadas.
 * @param {number} inicio - Momento em que a página abriu (performance.now()).
 * @returns {FormData} Dados para envio.
 */
function montarDados(formulario, modo, upload, inicio) {
    const dados = new FormData(formulario);
    dados.delete('fotos_selecao');
    if (dados.get('em_grupo') !== '1') {
        dados.delete('quantidade_caes');
    }
    for (const arquivo of upload?.arquivos() ?? []) {
        dados.append('fotos[]', arquivo, arquivo.name);
    }
    if (modo === 'publico') {
        dados.set('preenchido_em_ms', String(Math.round(performance.now() - inicio)));
    }
    if (modo === 'edicao' && dados.get('bairro_id') === BAIRRO_AUTOMATICO) {
        dados.delete('bairro_id');
    }
    return dados;
}
