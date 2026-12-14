<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Sessão PHP usada somente por usuários autenticados.
 *
 * Aplica RN04: as rotas públicas nunca chamam esta classe, portanto nunca
 * recebem cookie.
 */
final class Session
{
    private static bool $iniciada = false;

    /**
     * Inicia a sessão.
     *
     * @param bool $criarSeNaoExistir Se false, só retoma uma sessão cujo cookie
     *                                já veio na requisição (evita criar cookie à toa).
     * @return bool true se há sessão ativa ao final.
     */
    public static function iniciar(bool $criarSeNaoExistir): bool
    {
        if (self::$iniciada) {
            return true;
        }

        $nome = Config::obter('sessao.nome');
        if (!$criarSeNaoExistir && !isset($_COOKIE[$nome])) {
            return false;
        }

        session_name($nome);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::usandoHttps(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_start();
        self::$iniciada = true;

        return true;
    }

    /**
     * @param string $chave
     * @return mixed Valor ou null.
     */
    public static function obter(string $chave): mixed
    {
        return $_SESSION[$chave] ?? null;
    }

    /**
     * @param string $chave
     * @param mixed  $valor
     */
    public static function definir(string $chave, mixed $valor): void
    {
        $_SESSION[$chave] = $valor;
    }

    /**
     * Troca o id da sessão (obrigatório após o login, contra fixação de sessão).
     */
    public static function regenerar(): void
    {
        session_regenerate_id(true);
    }

    /**
     * Encerra a sessão e apaga o cookie.
     */
    public static function destruir(): void
    {
        if (!self::$iniciada) {
            return;
        }

        $_SESSION = [];
        $parametros = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $parametros['path'],
            'secure'   => $parametros['secure'],
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_destroy();
        self::$iniciada = false;
    }

    /**
     * @return bool
     */
    private static function usandoHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['SERVER_PORT'] ?? '') === '443';
    }
}
