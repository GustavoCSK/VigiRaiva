<?php

declare(strict_types=1);

/**
 * Todas as rotas da API (prefixo /api).
 *
 * publica()  → sem login e sem sessão (RN04).
 * restrita() → login + CSRF (se altera dados) + perfis permitidos.
 *              Sem lista de perfis = qualquer usuário logado.
 */

use App\Controllers\AlertaController;
use App\Controllers\AnimalController;
use App\Controllers\AutenticacaoController;
use App\Controllers\AvaliacaoSaudeController;
use App\Controllers\BairroController;
use App\Controllers\EstatisticaController;
use App\Controllers\FotoController;
use App\Controllers\MatilhaController;
use App\Controllers\OpcoesController;
use App\Controllers\PublicoRegistroController;
use App\Controllers\RegistroController;
use App\Controllers\RelatorioController;
use App\Controllers\StatusController;
use App\Controllers\UsuarioController;
use App\Core\Router;
use App\Enums\Perfil;

return static function (Router $r): void {
    // Matriz de permissões.
    $equipe = null;
    $editaRegistro = Perfil::lista('agente', 'gestor', 'admin');
    $saude = Perfil::lista('saude', 'gestor', 'admin');
    $gestao = Perfil::lista('gestor', 'admin');
    $admin = Perfil::lista('admin');

    // Públicas
    $r->publica('GET', '/opcoes', [OpcoesController::class, 'listar']);
    $r->publica('POST', '/publico/registros', [PublicoRegistroController::class, 'criar']);
    $r->publica('POST', '/auth/login', [AutenticacaoController::class, 'entrar']);

    // Autenticação
    $r->restrita('POST', '/auth/logout', [AutenticacaoController::class, 'sair'], $equipe);
    $r->restrita('GET', '/auth/eu', [AutenticacaoController::class, 'eu'], $equipe);
    $r->restrita('PUT', '/auth/senha', [AutenticacaoController::class, 'trocarSenha'], $equipe);

    // Registros
    $r->restrita('GET', '/registros', [RegistroController::class, 'listar'], $equipe);
    $r->restrita('GET', '/registros/mapa', [RegistroController::class, 'mapa'], $equipe);
    $r->restrita('GET', '/registros/galeria', [RegistroController::class, 'galeria'], $editaRegistro);
    $r->restrita('GET', '/registros/{id}', [RegistroController::class, 'detalhar'], $equipe);
    $r->restrita('POST', '/registros', [RegistroController::class, 'criar'], $equipe);
    $r->restrita('PUT', '/registros/{id}', [RegistroController::class, 'atualizar'], $editaRegistro);
    $r->restrita('PATCH', '/registros/{id}/status', [RegistroController::class, 'alterarStatus'], $equipe);
    $r->restrita('PATCH', '/registros/{id}/animal', [RegistroController::class, 'vincularAnimal'], $editaRegistro);
    $r->restrita('DELETE', '/registros/{id}', [RegistroController::class, 'excluir'], $admin);

    // Fotos
    $r->restrita('GET', '/fotos/{id}', [FotoController::class, 'exibir'], $equipe);
    $r->restrita('POST', '/registros/{id}/fotos', [FotoController::class, 'adicionar'], $equipe);
    $r->restrita('DELETE', '/fotos/{id}', [FotoController::class, 'excluir'], $editaRegistro);

    // Aba Saúde
    $r->restrita('GET', '/registros/{id}/avaliacao', [AvaliacaoSaudeController::class, 'obter'], $equipe);
    $r->restrita('PUT', '/registros/{id}/avaliacao', [AvaliacaoSaudeController::class, 'salvar'], $saude);

    // Animais e matilhas
    $r->restrita('GET', '/animais', [AnimalController::class, 'listar'], $equipe);
    $r->restrita('GET', '/animais/{id}', [AnimalController::class, 'detalhar'], $equipe);
    $r->restrita('POST', '/animais', [AnimalController::class, 'criar'], $editaRegistro);
    $r->restrita('POST', '/animais/juntar-registros', [AnimalController::class, 'juntarRegistros'], $editaRegistro);
    $r->restrita('PUT', '/animais/{id}', [AnimalController::class, 'atualizar'], $equipe);
    $r->restrita('DELETE', '/animais/{id}', [AnimalController::class, 'excluir'], $gestao);
    $r->restrita('GET', '/matilhas', [MatilhaController::class, 'listar'], $equipe);
    $r->restrita('GET', '/matilhas/{id}', [MatilhaController::class, 'detalhar'], $equipe);
    $r->restrita('POST', '/matilhas', [MatilhaController::class, 'criar'], $editaRegistro);
    $r->restrita('PUT', '/matilhas/{id}', [MatilhaController::class, 'atualizar'], $editaRegistro);
    $r->restrita('DELETE', '/matilhas/{id}', [MatilhaController::class, 'excluir'], $gestao);

    // Status, bairros, alertas, estatísticas
    $r->restrita('GET', '/status', [StatusController::class, 'listar'], $equipe);
    $r->restrita('POST', '/status', [StatusController::class, 'criar'], $gestao);
    $r->restrita('PUT', '/status/{id}', [StatusController::class, 'atualizar'], $gestao);
    $r->restrita('DELETE', '/status/{id}', [StatusController::class, 'excluir'], $gestao);
    $r->restrita('GET', '/bairros', [BairroController::class, 'listar'], $equipe);
    $r->restrita('GET', '/alertas', [AlertaController::class, 'listar'], $equipe);
    $r->restrita('GET', '/alertas/contagem', [AlertaController::class, 'contagem'], $equipe);
    $r->restrita('PATCH', '/alertas/{id}/lido', [AlertaController::class, 'marcarLido'], $equipe);
    $r->restrita('DELETE', '/alertas/{id}/lido', [AlertaController::class, 'marcarNaoLido'], $equipe);
    $r->restrita('POST', '/alertas/marcar-todos-lidos', [AlertaController::class, 'marcarTodosLidos'], $equipe);
    $r->restrita('GET', '/estatisticas', [EstatisticaController::class, 'obter'], $equipe);

    // Relatórios (RN12)
    $r->restrita('GET', '/relatorios/campos', [RelatorioController::class, 'campos'], $equipe);
    $r->restrita('POST', '/relatorios', [RelatorioController::class, 'gerar'], $equipe);

    // Usuários
    $r->restrita('GET', '/usuarios', [UsuarioController::class, 'listar'], $admin);
    $r->restrita('POST', '/usuarios', [UsuarioController::class, 'criar'], $admin);
    $r->restrita('PUT', '/usuarios/{id}', [UsuarioController::class, 'atualizar'], $admin);
};
