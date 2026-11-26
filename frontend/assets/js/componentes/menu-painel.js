/**
 * Menu do painel: confere a sessão, mostra só os itens permitidos ao perfil,
 * o selo de alertas não lidos e as ações "Trocar senha" e "Sair".
 * No celular o menu abre por um botão; em telas largas fica fixo à esquerda.
 * @module componentes/menu-painel
 */

import { ErroApi, requisitar } from '../core/api.js';
import { botao, criar, icone, mostrarAviso, substituir } from '../core/dom.js';
import { exigirSessao, pode, sair } from '../core/sessao.js';
import { campoEntrada, lerFormulario } from './campos.js';
import { dialogoFormulario } from './dialogo.js';

const ITENS = [
    { id: 'inicio', texto: 'Início', href: '/painel/inicio.html', icone: 'inicio', grupo: 'equipe', alertas: true },
    { id: 'mapa', texto: 'Mapa', href: '/painel/mapa.html', icone: 'mapa', grupo: 'equipe' },
    { id: 'registros', texto: 'Registros', href: '/painel/registros.html', icone: 'lista', grupo: 'equipe' },
    { id: 'novo-registro', texto: 'Novo registro', href: '/painel/novo-registro.html', icone: 'mais', grupo: 'equipe' },
    { id: 'animais', texto: 'Animais', href: '/painel/animais.html', icone: 'pata', grupo: 'equipe' },
    { id: 'matilhas', texto: 'Matilhas', href: '/painel/matilhas.html', icone: 'grupo', grupo: 'equipe' },
    { id: 'fotos', texto: 'Fotos dos animais', href: '/painel/fotos.html', icone: 'camera', grupo: 'editaRegistro' },
    { id: 'relatorios', texto: 'Relatórios', href: '/painel/relatorios.html', icone: 'relatorio', grupo: 'equipe' },
    { id: 'status', texto: 'Status', href: '/painel/status.html', icone: 'etiqueta', grupo: 'gestao' },
    { id: 'usuarios', texto: 'Usuários', href: '/painel/usuarios.html', icone: 'usuario', grupo: 'admin' },
];

const contadores = [];

/**
 * Prepara uma página do painel: confere o login, monta o menu e verifica a
 * permissão da página.
 * @param {string} paginaAtual - Id do item do menu (ex.: "registros").
 * @param {'equipe'|'editaRegistro'|'saude'|'gestao'|'admin'} [grupo] - Grupo exigido pela página.
 * @returns {Promise<Object|null>} Usuário logado, ou null se a página não pode continuar.
 */
export async function iniciarPainel(paginaAtual, grupo = 'equipe') {
    const conteudo = document.getElementById('conteudo');
    let usuario;
    try {
        usuario = await exigirSessao('equipe');
    } catch (erro) {
        if (!(erro instanceof ErroApi && erro.status === 401)) {
            mostrarAviso(conteudo, 'erro', erro.mensagem ?? 'Não foi possível carregar o painel.');
        }
        return null;
    }
    montarMenu(usuario, paginaAtual);
    atualizarContagemAlertas();
    if (!pode(usuario, grupo)) {
        mostrarAviso(conteudo, 'alerta', 'Seu perfil não tem permissão para acessar esta página.');
        return null;
    }
    return usuario;
}

/**
 * Atualiza o selo com o número de alertas não lidos.
 * @returns {Promise<void>}
 */
export async function atualizarContagemAlertas() {
    try {
        const { nao_lidos: naoLidos } = await requisitar('/alertas/contagem');
        for (const contador of contadores) {
            contador.textContent = naoLidos > 99 ? '99+' : String(naoLidos);
            contador.hidden = naoLidos === 0;
            contador.setAttribute('aria-label', `${naoLidos} alertas não lidos`);
        }
    } catch {
        for (const contador of contadores) {
            contador.hidden = true;
        }
    }
}

/**
 * Desenha o menu no <header id="menu-painel">.
 * @param {Object} usuario - Usuário logado.
 * @param {string} paginaAtual - Id do item atual.
 */
function montarMenu(usuario, paginaAtual) {
    const cabecalho = document.getElementById('menu-painel');
    cabecalho.classList.add('menu', 'nao-imprimir');
    const novoContador = () => {
        const contador = criar('span', { classe: 'contador', hidden: true });
        contadores.push(contador);
        return contador;
    };

    const alternar = criar('button', {
        classe: 'botao botao--texto menu__alternar',
        type: 'button',
        'aria-expanded': 'false',
        'aria-controls': 'menu-navegacao',
    }, [icone('menu'), 'Menu', novoContador()]);
    alternar.addEventListener('click', () => {
        const aberto = cabecalho.classList.toggle('menu--aberto');
        alternar.setAttribute('aria-expanded', String(aberto));
    });

    const itens = ITENS.filter((item) => pode(usuario, item.grupo)).map((item) => criar('li', {}, criar('a', {
        classe: 'menu__link',
        href: item.href,
        'aria-current': item.id === paginaAtual ? 'page' : null,
    }, [icone(item.icone), item.texto, item.alertas ? novoContador() : null])));

    substituir(cabecalho, [
        criar('div', { classe: 'menu__barra' }, [
            criar('a', { classe: 'menu__marca', href: '/painel/inicio.html' }, [icone('escudo'), 'Vigiraiva']),
            alternar,
        ]),
        criar('nav', { classe: 'menu__nav', id: 'menu-navegacao', 'aria-label': 'Painel' }, [
            criar('ul', { classe: 'menu__lista', role: 'list' }, itens),
            criar('div', { classe: 'menu__usuario' }, [
                criar('p', { classe: 'menu__usuario-nome', texto: usuario.nome }),
                criar('p', { classe: 'texto-pequeno texto-suave', texto: usuario.perfil_rotulo }),
                botao('Trocar senha', { variante: 'texto', pequeno: true, icone: 'cadeado', aoClicar: trocarSenha }),
                botao('Sair', { variante: 'texto', pequeno: true, icone: 'sair', aoClicar: sair }),
            ]),
        ]),
    ]);
}

/**
 * Diálogo para o usuário trocar a própria senha.
 * @returns {Promise<void>}
 */
async function trocarSenha() {
    const salvo = await dialogoFormulario({
        titulo: 'Trocar senha',
        textoSalvar: 'Trocar senha',
        campos: [
            campoEntrada({ rotulo: 'Senha atual', nome: 'senha_atual', tipo: 'password', obrigatorio: true, atributos: { autocomplete: 'current-password' } }),
            campoEntrada({ rotulo: 'Nova senha', nome: 'nova_senha', tipo: 'password', obrigatorio: true, ajuda: 'Mínimo de 8 caracteres.', atributos: { autocomplete: 'new-password', minlength: 8 } }),
        ],
        aoSalvar: async (formulario) => {
            await requisitar('/auth/senha', { metodo: 'PUT', corpo: lerFormulario(formulario) });
            return true;
        },
    });
    const aviso = document.getElementById('aviso-pagina');
    if (salvo && aviso) {
        mostrarAviso(aviso, 'sucesso', 'Senha alterada.');
    }
}
