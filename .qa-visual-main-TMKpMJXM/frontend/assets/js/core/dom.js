/**
 * Helpers seguros de criação de elementos.
 * Nenhum dado vindo da API é inserido com innerHTML: todo texto entra por
 * textContent ou nós de texto. Também concentra os ícones SVG (currentColor)
 * e a exibição de avisos e de erros de formulário.
 * @module core/dom
 */

const SVG_NS = 'http://www.w3.org/2000/svg';

/**
 * Desenho dos ícones (traço de 2px em grade 24x24).
 * Cada item é [tag, atributos]; tags aceitas: path, circle, rect.
 */
const ICONES = {
    escudo: [['path', { d: 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z' }], ['path', { d: 'M9 12l2 2 4-4' }]],
    inicio: [['path', { d: 'M3 10.5 12 3l9 7.5' }], ['path', { d: 'M5 9.5V21h14V9.5' }]],
    mapa: [['path', { d: 'M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z' }], ['path', { d: 'M9 4v14M15 6v14' }]],
    pino: [['path', { d: 'M12 21s-7-6.2-7-12a7 7 0 0 1 14 0c0 5.8-7 12-7 12z' }], ['circle', { cx: 12, cy: 9, r: 2.5 }]],
    lista: [['path', { d: 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01' }]],
    mais: [['path', { d: 'M12 5v14M5 12h14' }]],
    pata: [
        ['circle', { cx: 5.5, cy: 10, r: 1.8 }], ['circle', { cx: 9.5, cy: 5.5, r: 1.8 }],
        ['circle', { cx: 14.5, cy: 5.5, r: 1.8 }], ['circle', { cx: 18.5, cy: 10, r: 1.8 }],
        ['path', { d: 'M12 12c-3 0-5.5 3.5-5.5 5.6 0 1.6 1.3 2.4 2.8 2.4 1.2 0 1.8-.6 2.7-.6s1.5.6 2.7.6c1.5 0 2.8-.8 2.8-2.4 0-2.1-2.5-5.6-5.5-5.6z' }],
    ],
    grupo: [
        ['path', { d: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2' }], ['circle', { cx: 9, cy: 7, r: 4 }],
        ['path', { d: 'M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75' }],
    ],
    relatorio: [['path', { d: 'M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z' }], ['path', { d: 'M14 3v6h6M8 13h8M8 17h5' }]],
    etiqueta: [['path', { d: 'M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z' }], ['circle', { cx: 7.5, cy: 7.5, r: 1.5 }]],
    usuario: [['circle', { cx: 12, cy: 8, r: 4 }], ['path', { d: 'M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1' }]],
    sair: [['path', { d: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9' }]],
    cadeado: [['rect', { x: 4, y: 11, width: 16, height: 10, rx: 2 }], ['path', { d: 'M8 11V7a4 4 0 0 1 8 0v4' }]],
    menu: [['path', { d: 'M3 6h18M3 12h18M3 18h18' }]],
    fechar: [['path', { d: 'M18 6 6 18M6 6l12 12' }]],
    gps: [['circle', { cx: 12, cy: 12, r: 3 }], ['circle', { cx: 12, cy: 12, r: 8 }], ['path', { d: 'M12 2v2M12 20v2M2 12h2M20 12h2' }]],
    camera: [['path', { d: 'M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z' }], ['circle', { cx: 12, cy: 13.5, r: 3.5 }]],
    copiar: [['rect', { x: 9, y: 9, width: 12, height: 12, rx: 2 }], ['path', { d: 'M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1' }]],
    sucesso: [['circle', { cx: 12, cy: 12, r: 9 }], ['path', { d: 'M8 12.5l2.5 2.5L16 9.5' }]],
    erro: [['circle', { cx: 12, cy: 12, r: 9 }], ['path', { d: 'M12 7.5V13M12 16.5h.01' }]],
    info: [['circle', { cx: 12, cy: 12, r: 9 }], ['path', { d: 'M12 11v5.5M12 7.5h.01' }]],
    alerta: [['path', { d: 'M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z' }], ['path', { d: 'M12 9v4M12 17h.01' }]],
    sino: [['path', { d: 'M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0' }]],
    lixeira: [['path', { d: 'M3 6h18M8 6V4h8v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6' }]],
    editar: [['path', { d: 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z' }]],
    voltar: [['path', { d: 'M19 12H5M12 19l-7-7 7-7' }]],
    imprimir: [['path', { d: 'M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2' }], ['rect', { x: 6, y: 14, width: 12, height: 8 }]],
    baixar: [['path', { d: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3' }]],
    olho: [['path', { d: 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z' }], ['circle', { cx: 12, cy: 12, r: 3 }]],
    vinculo: [['path', { d: 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7' }]],
};

/** Atributos tratados como propriedades do elemento (e não setAttribute). */
const PROPRIEDADES = new Set(['value', 'checked', 'disabled', 'hidden', 'selected', 'required', 'multiple', 'readOnly', 'open']);

/** Conteúdo dos botões enquanto mostram "Enviando...". */
const conteudoOriginal = new WeakMap();

let contadorIds = 0;

/**
 * Cria um elemento HTML de forma segura.
 * @param {string} tag - Nome da tag (ex.: "div").
 * @param {Object<string, any>} [atributos] - Atributos. Chaves especiais:
 *   `texto` (textContent), `classe` (className), `dados` (dataset),
 *   `aoClicar`/`aoMudar`/`aoEnviar`/`aoDigitar` (eventos) e `ao:<evento>`.
 * @param {Array<Node|string|number|null|false>|Node|string} [filhos] - Filhos; textos viram nós de texto.
 * @returns {HTMLElement} Elemento criado.
 */
export function criar(tag, atributos = {}, filhos = []) {
    const elemento = document.createElement(tag);
    aplicarAtributos(elemento, atributos);
    anexar(elemento, filhos);
    return elemento;
}

/**
 * Acrescenta filhos a um elemento, ignorando valores vazios.
 * @param {Element} pai - Elemento que recebe os filhos.
 * @param {Array<any>|any} filhos - Nós, textos ou listas (aninhadas) deles.
 * @returns {Element} O próprio pai.
 */
export function anexar(pai, filhos) {
    const lista = Array.isArray(filhos) ? filhos.flat(Infinity) : [filhos];
    for (const filho of lista) {
        if (filho === null || filho === undefined || filho === false) {
            continue;
        }
        pai.append(filho instanceof Node ? filho : document.createTextNode(String(filho)));
    }
    return pai;
}

/**
 * Remove todos os filhos de um elemento e, opcionalmente, insere novos.
 * @param {Element} elemento - Elemento a esvaziar.
 * @param {Array<any>|any} [filhos] - Novos filhos.
 * @returns {Element} O próprio elemento.
 */
export function substituir(elemento, filhos = []) {
    elemento.replaceChildren();
    return anexar(elemento, filhos);
}

/**
 * Busca um elemento obrigatório da página.
 * @param {string} seletor - Seletor CSS.
 * @param {ParentNode} [raiz] - Onde procurar.
 * @returns {HTMLElement} Elemento encontrado.
 * @throws {Error} Quando o elemento não existe (erro de montagem da página).
 */
export function $(seletor, raiz = document) {
    const elemento = raiz.querySelector(seletor);
    if (!elemento) {
        throw new Error(`Elemento não encontrado: ${seletor}`);
    }
    return elemento;
}

/**
 * Gera um id único para ligar rótulos e campos.
 * @param {string} [prefixo] - Prefixo legível.
 * @returns {string} Id novo.
 */
export function gerarId(prefixo = 'campo') {
    contadorIds += 1;
    return `${prefixo}-${contadorIds}`;
}

/**
 * Cria um ícone SVG que usa a cor do texto (currentColor).
 * @param {keyof ICONES} nome - Nome do ícone.
 * @param {string} [rotulo] - Texto para leitores de tela; sem ele o ícone é decorativo.
 * @returns {SVGSVGElement} Ícone.
 */
export function icone(nome, rotulo = '') {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    if (rotulo) {
        svg.setAttribute('role', 'img');
        svg.setAttribute('aria-label', rotulo);
    } else {
        svg.setAttribute('aria-hidden', 'true');
    }
    for (const [tag, atributos] of ICONES[nome] ?? []) {
        const forma = document.createElementNS(SVG_NS, tag);
        for (const [chave, valor] of Object.entries(atributos)) {
            forma.setAttribute(chave, String(valor));
        }
        svg.append(forma);
    }
    return svg;
}

/**
 * Cria um botão padrão do sistema.
 * @param {string} texto - Texto visível.
 * @param {{variante?: string, icone?: string, tipo?: string, aoClicar?: Function, pequeno?: boolean, rotulo?: string}} [opcoes]
 * @returns {HTMLButtonElement} Botão.
 */
export function botao(texto, opcoes = {}) {
    const classes = ['botao'];
    if (opcoes.variante) {
        classes.push(`botao--${opcoes.variante}`);
    }
    if (opcoes.pequeno) {
        classes.push('botao--pequeno');
    }
    const atributos = { classe: classes.join(' '), type: opcoes.tipo ?? 'button' };
    if (opcoes.aoClicar) {
        atributos.aoClicar = opcoes.aoClicar;
    }
    if (opcoes.rotulo) {
        atributos['aria-label'] = opcoes.rotulo;
    }
    return criar('button', atributos, [opcoes.icone ? icone(opcoes.icone) : null, texto]);
}

/**
 * Cria um link com aparência de botão.
 * @param {string} texto - Texto visível.
 * @param {string} href - Destino.
 * @param {{variante?: string, icone?: string, pequeno?: boolean}} [opcoes]
 * @returns {HTMLAnchorElement} Link.
 */
export function linkBotao(texto, href, opcoes = {}) {
    const classes = ['botao'];
    if (opcoes.variante) {
        classes.push(`botao--${opcoes.variante}`);
    }
    if (opcoes.pequeno) {
        classes.push('botao--pequeno');
    }
    return criar('a', { classe: classes.join(' '), href }, [opcoes.icone ? icone(opcoes.icone) : null, texto]);
}

/**
 * Cria um selo com a cor de um status.
 * @param {string} texto - Nome do status.
 * @param {string} [cor] - Cor no formato #RRGGBB.
 * @returns {HTMLSpanElement} Selo.
 */
export function selo(texto, cor) {
    const elemento = criar('span', { classe: 'selo', texto });
    if (cor && /^#[0-9A-Fa-f]{6}$/.test(cor)) {
        elemento.style.setProperty('--cor-selo', cor);
    }
    return elemento;
}

/**
 * Mostra um aviso (borda fina, ícone e texto) dentro de um contêiner.
 * @param {Element} contenedor - Onde o aviso aparece (substitui o conteúdo).
 * @param {'erro'|'sucesso'|'alerta'|'info'} tipo - Tipo do aviso.
 * @param {string|Array<any>} conteudo - Texto ou nós do aviso.
 * @returns {HTMLElement} O aviso criado.
 */
export function mostrarAviso(contenedor, tipo, conteudo) {
    const nomesIcone = { erro: 'erro', sucesso: 'sucesso', alerta: 'alerta', info: 'info' };
    const aviso = criar('div', { classe: `aviso aviso--${tipo}` }, [
        icone(nomesIcone[tipo] ?? 'info'),
        criar('div', { classe: 'aviso__texto' }, conteudo),
    ]);
    substituir(contenedor, aviso);
    return aviso;
}

/**
 * Esvazia um contêiner de avisos.
 * @param {Element} contenedor - Contêiner.
 */
export function limparAviso(contenedor) {
    contenedor.replaceChildren();
}

/**
 * Remove as mensagens de erro de um formulário.
 * @param {HTMLFormElement} formulario - Formulário.
 */
export function limparErros(formulario) {
    for (const mensagem of formulario.querySelectorAll('[data-erro-para]')) {
        mensagem.textContent = '';
    }
    for (const invalido of formulario.querySelectorAll('[aria-invalid="true"]')) {
        invalido.removeAttribute('aria-invalid');
    }
    for (const grupo of formulario.querySelectorAll('.campo--invalido, .grupo-opcoes--invalido')) {
        grupo.classList.remove('campo--invalido', 'grupo-opcoes--invalido');
    }
}

/**
 * Apaga a mensagem de erro de um campo assim que o usuário o altera.
 * @param {HTMLFormElement} formulario - Formulário.
 */
export function limparErroAoCorrigir(formulario) {
    const limpar = (evento) => {
        const bloco = evento.target.closest('.campo, .grupo-opcoes');
        if (!bloco) {
            return;
        }
        bloco.classList.remove('campo--invalido', 'grupo-opcoes--invalido');
        const mensagem = bloco.querySelector('[data-erro-para]');
        if (mensagem) {
            mensagem.textContent = '';
        }
        evento.target.removeAttribute('aria-invalid');
    };
    formulario.addEventListener('change', limpar);
    formulario.addEventListener('input', limpar);
}

/**
 * Exibe os erros devolvidos pela API junto de cada campo (erro.campos).
 * Campos sem lugar no formulário entram no aviso geral.
 * @param {HTMLFormElement} formulario - Formulário.
 * @param {{mensagem: string, campos?: Object<string, string>}} erro - Erro da API.
 * @param {Element} [avisoGeral] - Contêiner do aviso geral.
 * @param {Object<string, string>} [apelidos] - Campo da API → campo do formulário (ex.: latitude → localizacao).
 */
export function exibirErros(formulario, erro, avisoGeral, apelidos = {}) {
    limparErros(formulario);
    const semLugar = [];
    let primeiro = null;
    for (const [campoApi, mensagem] of Object.entries(erro.campos ?? {})) {
        const campo = apelidos[campoApi] ?? campoApi;
        const destino = formulario.querySelector(`[data-erro-para="${CSS.escape(campo)}"]`);
        if (!destino) {
            semLugar.push(mensagem);
            continue;
        }
        destino.textContent = mensagem;
        destino.closest('.campo, .grupo-opcoes')?.classList.add(
            destino.closest('.grupo-opcoes') ? 'grupo-opcoes--invalido' : 'campo--invalido'
        );
        const entrada = formulario.querySelector(`[name="${CSS.escape(campo)}"], [data-campo="${CSS.escape(campo)}"]`);
        entrada?.setAttribute('aria-invalid', 'true');
        primeiro ??= entrada ?? destino;
    }
    if (avisoGeral) {
        mostrarAviso(avisoGeral, 'erro', [
            criar('p', { texto: erro.mensagem }),
            semLugar.length ? criar('ul', {}, semLugar.map((texto) => criar('li', { texto }))) : null,
        ]);
    }
    if (primeiro && typeof primeiro.focus === 'function') {
        primeiro.focus({ preventScroll: false });
    } else {
        avisoGeral?.scrollIntoView({ block: 'center' });
    }
}

/**
 * Liga/desliga o estado "enviando" de um botão, com indicador de progresso.
 * @param {HTMLButtonElement} botaoEnvio - Botão de envio.
 * @param {boolean} enviando - Novo estado.
 * @param {string} [textoEnviando] - Texto exibido durante o envio.
 */
export function definirEnviando(botaoEnvio, enviando, textoEnviando = 'Enviando...') {
    if (enviando) {
        if (!conteudoOriginal.has(botaoEnvio)) {
            conteudoOriginal.set(botaoEnvio, [...botaoEnvio.childNodes]);
        }
        botaoEnvio.disabled = true;
        botaoEnvio.setAttribute('aria-busy', 'true');
        substituir(botaoEnvio, [criar('span', { classe: 'carregando', 'aria-hidden': 'true' }), textoEnviando]);
        return;
    }
    botaoEnvio.disabled = false;
    botaoEnvio.removeAttribute('aria-busy');
    if (conteudoOriginal.has(botaoEnvio)) {
        substituir(botaoEnvio, conteudoOriginal.get(botaoEnvio));
        conteudoOriginal.delete(botaoEnvio);
    }
}

/**
 * Aplica atributos, propriedades e eventos a um elemento.
 * @param {HTMLElement} elemento - Elemento.
 * @param {Object<string, any>} atributos - Atributos (ver criar()).
 */
function aplicarAtributos(elemento, atributos) {
    const eventos = { aoClicar: 'click', aoMudar: 'change', aoEnviar: 'submit', aoDigitar: 'input' };
    for (const [chave, valor] of Object.entries(atributos)) {
        if (valor === null || valor === undefined || valor === false && !PROPRIEDADES.has(chave)) {
            continue;
        }
        if (chave === 'texto') {
            elemento.textContent = String(valor);
        } else if (chave === 'classe') {
            elemento.className = valor;
        } else if (chave === 'dados') {
            Object.assign(elemento.dataset, valor);
        } else if (eventos[chave]) {
            elemento.addEventListener(eventos[chave], valor);
        } else if (chave.startsWith('ao:')) {
            elemento.addEventListener(chave.slice(3), valor);
        } else if (PROPRIEDADES.has(chave)) {
            elemento[chave] = valor;
        } else {
            elemento.setAttribute(chave, valor === true ? '' : String(valor));
        }
    }
}
