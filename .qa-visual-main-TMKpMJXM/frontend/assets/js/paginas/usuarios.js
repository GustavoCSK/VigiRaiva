/**
 * Página painel/usuarios.html: cadastro de usuários (somente admin).
 * Usuários não são excluídos, apenas desativados, para preservar a autoria
 * do histórico. O admin não pode desativar a si mesmo.
 * @module paginas/usuarios
 */

import { requisitar } from '../core/api.js';
import { $, botao, criar, mostrarAviso, selo } from '../core/dom.js';
import { carregarOpcoes } from '../core/opcoes.js';
import { caixaUnica, campoEntrada, campoSelecao, lerFormulario } from '../componentes/campos.js';
import { dialogoFormulario } from '../componentes/dialogo.js';
import { iniciarPainel } from '../componentes/menu-painel.js';
import { criarTabela } from '../componentes/tabela.js';

const COR_ATIVO = '#1F6B3A';
const COR_INATIVO = '#6B7280';

const estado = { usuario: null, opcoes: null, tabela: null };

/**
 * Abre o diálogo de criação ou edição.
 * @param {Object|null} usuario - Usuário a editar, ou null para criar.
 * @returns {Promise<void>}
 */
async function editar(usuario) {
    const ehVoce = usuario?.id === estado.usuario.id;
    const salvo = await dialogoFormulario({
        titulo: usuario ? `Editar ${usuario.nome}` : 'Novo usuário',
        campos: [
            campoEntrada({ rotulo: 'Nome', nome: 'nome', valor: usuario?.nome ?? '', obrigatorio: true, atributos: { maxlength: 120, autocomplete: 'off' } }),
            campoEntrada({ rotulo: 'E-mail', nome: 'email', tipo: 'email', valor: usuario?.email ?? '', obrigatorio: true, atributos: { autocomplete: 'off' } }),
            campoSelecao({ rotulo: 'Perfil', nome: 'perfil', opcoes: estado.opcoes.perfil, valor: usuario?.perfil ?? '', obrigatorio: true }),
            campoEntrada({
                rotulo: usuario ? 'Nova senha' : 'Senha',
                nome: 'senha',
                tipo: 'password',
                obrigatorio: !usuario,
                opcional: Boolean(usuario),
                ajuda: usuario ? 'Deixe em branco para manter a senha atual. Mínimo de 8 caracteres.' : 'Mínimo de 8 caracteres. Combine com a pessoa uma forma segura de entregar a senha.',
                atributos: { autocomplete: 'new-password', minlength: 8 },
            }),
            usuario ? caixaUnica({
                rotulo: 'Ativo (pode entrar no sistema)',
                nome: 'ativo',
                marcado: Boolean(usuario.ativo),
                desabilitado: ehVoce,
                ajuda: ehVoce ? 'Você não pode desativar o próprio usuário.' : '',
            }) : null,
        ],
        aoSalvar: async (formulario) => {
            const corpo = lerFormulario(formulario, { caixas: usuario && !ehVoce ? ['ativo'] : [] });
            return usuario
                ? requisitar(`/usuarios/${usuario.id}`, { metodo: 'PUT', corpo })
                : requisitar('/usuarios', { metodo: 'POST', corpo });
        },
    });
    if (salvo) {
        mostrarAviso($('#aviso-pagina'), 'sucesso', usuario ? 'Usuário atualizado.' : 'Usuário criado.');
        await carregar();
    }
}

/**
 * Busca e mostra os usuários.
 * @returns {Promise<void>}
 */
async function carregar() {
    estado.tabela.carregando();
    try {
        estado.tabela.renderizar(await requisitar('/usuarios'));
    } catch (erro) {
        estado.tabela.renderizar([]);
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar os usuários.');
    }
}

/**
 * Monta a página.
 * @returns {Promise<void>}
 */
async function iniciar() {
    estado.usuario = await iniciarPainel('usuarios', 'admin');
    if (!estado.usuario) {
        return;
    }
    try {
        estado.opcoes = await carregarOpcoes();
    } catch (erro) {
        mostrarAviso($('#aviso-pagina'), 'erro', erro.mensagem ?? 'Não foi possível carregar a página.');
        return;
    }
    $('#novo-usuario').addEventListener('click', () => editar(null));
    estado.tabela = criarTabela($('#tabela-usuarios'), {
        rotulo: 'Usuários',
        textoVazio: 'Nenhum usuário cadastrado.',
        colunas: [
            { titulo: 'Nome', valor: (u) => (u.id === estado.usuario.id ? `${u.nome} (você)` : u.nome) },
            { titulo: 'E-mail', valor: (u) => u.email },
            { titulo: 'Perfil', valor: (u) => u.perfil_rotulo },
            { titulo: 'Situação', valor: (u) => selo(u.ativo ? 'Ativo' : 'Inativo', u.ativo ? COR_ATIVO : COR_INATIVO) },
            { titulo: 'Ações', valor: (u) => botao('Editar', { pequeno: true, icone: 'editar', aoClicar: () => editar(u) }) },
        ],
    });
    await carregar();
}

iniciar();
