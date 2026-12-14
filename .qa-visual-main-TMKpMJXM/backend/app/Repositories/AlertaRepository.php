<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use PDO;

/**
 * Acesso às tabelas alerta e alerta_leitura (RN03).
 *
 * Um alerta é "não lido" para um usuário quando não há linha em
 * alerta_leitura para o par (alerta, usuário).
 */
final class AlertaRepository
{
    public const SITUACAO_NAO_LIDOS = 'nao_lidos';
    public const SITUACAO_LIDOS = 'lidos';
    public const SITUACAO_TODOS = 'todos';

    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param int    $registroId
     * @param string $mensagem
     * @return int Id criado.
     */
    public function inserir(int $registroId, string $mensagem): int
    {
        $consulta = $this->pdo->prepare('INSERT INTO alerta (registro_id, mensagem, criado_em) VALUES (?, ?, ?)');
        $consulta->execute([$registroId, $mensagem, DataHora::agora()]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param int    $usuarioId
     * @param string $situacao  Uma das constantes SITUACAO_*.
     * @param int    $pagina
     * @param int    $porPagina
     * @return array{itens: list<array<string, mixed>>, total: int}
     */
    public function listarParaUsuario(int $usuarioId, string $situacao, int $pagina, int $porPagina): array
    {
        $condicao = match ($situacao) {
            self::SITUACAO_NAO_LIDOS => ' WHERE l.alerta_id IS NULL',
            self::SITUACAO_LIDOS     => ' WHERE l.alerta_id IS NOT NULL',
            default                  => '',
        };
        $base = ' FROM alerta al
                  JOIN registro r ON r.id = al.registro_id
                  LEFT JOIN alerta_leitura l ON l.alerta_id = al.id AND l.usuario_id = ?' . $condicao;

        $total = $this->pdo->prepare('SELECT COUNT(*)' . $base);
        $total->execute([$usuarioId]);

        $consulta = $this->pdo->prepare(
            'SELECT al.id, al.registro_id, al.mensagem, al.criado_em, l.lido_em,
                    (l.alerta_id IS NOT NULL) AS lido, r.protocolo, r.tipo'
            . $base . ' ORDER BY al.criado_em DESC, al.id DESC LIMIT ? OFFSET ?'
        );
        $consulta->execute([$usuarioId, $porPagina, ($pagina - 1) * $porPagina]);

        $itens = array_map(static function (array $linha): array {
            $linha['lido'] = (bool) $linha['lido'];
            return $linha;
        }, $consulta->fetchAll());

        return ['itens' => $itens, 'total' => (int) $total->fetchColumn()];
    }

    /**
     * @param int $usuarioId
     * @return int
     */
    public function contarNaoLidos(int $usuarioId): int
    {
        $consulta = $this->pdo->prepare(
            'SELECT COUNT(*) FROM alerta al
             WHERE NOT EXISTS (SELECT 1 FROM alerta_leitura l WHERE l.alerta_id = al.id AND l.usuario_id = ?)'
        );
        $consulta->execute([$usuarioId]);

        return (int) $consulta->fetchColumn();
    }

    /**
     * @param int $id
     * @return bool
     */
    public function existe(int $id): bool
    {
        $consulta = $this->pdo->prepare('SELECT 1 FROM alerta WHERE id = ?');
        $consulta->execute([$id]);

        return (bool) $consulta->fetchColumn();
    }

    /**
     * @param int $alertaId
     * @param int $usuarioId
     */
    public function marcarLido(int $alertaId, int $usuarioId): void
    {
        $consulta = $this->pdo->prepare(
            'INSERT OR IGNORE INTO alerta_leitura (alerta_id, usuario_id, lido_em) VALUES (?, ?, ?)'
        );
        $consulta->execute([$alertaId, $usuarioId, DataHora::agora()]);
    }

    /**
     * @param int $alertaId
     * @param int $usuarioId
     */
    public function marcarNaoLido(int $alertaId, int $usuarioId): void
    {
        $this->pdo->prepare('DELETE FROM alerta_leitura WHERE alerta_id = ? AND usuario_id = ?')
            ->execute([$alertaId, $usuarioId]);
    }

    /**
     * @param int $usuarioId
     */
    public function marcarTodosLidos(int $usuarioId): void
    {
        $consulta = $this->pdo->prepare(
            'INSERT OR IGNORE INTO alerta_leitura (alerta_id, usuario_id, lido_em) SELECT id, ?, ? FROM alerta'
        );
        $consulta->execute([$usuarioId, DataHora::agora()]);
    }
}
