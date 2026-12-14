<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\DataHora;
use App\Models\AvaliacaoSaude;
use PDO;

/**
 * Acesso às tabelas avaliacao_saude e avaliacao_lesao.
 */
final class AvaliacaoSaudeRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param int $registroId
     * @return array<string, mixed>|null Avaliação com "lesoes" e "profissional_nome".
     */
    public function buscarPorRegistro(int $registroId): ?array
    {
        $consulta = $this->pdo->prepare(
            'SELECT a.*, u.nome AS profissional_nome
             FROM avaliacao_saude a JOIN usuario u ON u.id = a.profissional_id
             WHERE a.registro_id = ?'
        );
        $consulta->execute([$registroId]);
        $linha = $consulta->fetch();
        if (!$linha) {
            return null;
        }

        $avaliacao = AvaliacaoSaude::deLinha($linha);
        $avaliacao->lesoes = $this->listarLesoes($avaliacao->id);

        return $avaliacao->paraArray() + ['profissional_nome' => $linha['profissional_nome']];
    }

    /**
     * Cria ou substitui a avaliação de um registro e suas lesões.
     * Deve ser chamado dentro de transação.
     *
     * @param int          $registroId
     * @param array{ja_houve_ataque: bool, vacinado: string, castrado: string, observacoes: ?string, profissional_id: int} $dados
     * @param list<string> $lesoes Valores de TipoLesao.
     */
    public function salvar(int $registroId, array $dados, array $lesoes): void
    {
        $agora = DataHora::agora();
        $consulta = $this->pdo->prepare(
            'INSERT INTO avaliacao_saude (registro_id, ja_houve_ataque, vacinado, castrado, observacoes, profissional_id, criado_em, atualizado_em)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON CONFLICT(registro_id) DO UPDATE SET ja_houve_ataque = excluded.ja_houve_ataque,
                 vacinado = excluded.vacinado, castrado = excluded.castrado, observacoes = excluded.observacoes,
                 profissional_id = excluded.profissional_id, atualizado_em = excluded.atualizado_em'
        );
        $consulta->execute([
            $registroId, (int) $dados['ja_houve_ataque'], $dados['vacinado'], $dados['castrado'],
            $dados['observacoes'], $dados['profissional_id'], $agora, $agora,
        ]);

        $id = $this->pdo->prepare('SELECT id FROM avaliacao_saude WHERE registro_id = ?');
        $id->execute([$registroId]);
        $avaliacaoId = (int) $id->fetchColumn();

        $this->pdo->prepare('DELETE FROM avaliacao_lesao WHERE avaliacao_id = ?')->execute([$avaliacaoId]);
        $insercao = $this->pdo->prepare('INSERT INTO avaliacao_lesao (avaliacao_id, lesao) VALUES (?, ?)');
        foreach ($lesoes as $lesao) {
            $insercao->execute([$avaliacaoId, $lesao]);
        }
    }

    /**
     * @param int $avaliacaoId
     * @return list<string>
     */
    private function listarLesoes(int $avaliacaoId): array
    {
        $consulta = $this->pdo->prepare('SELECT lesao FROM avaliacao_lesao WHERE avaliacao_id = ? ORDER BY lesao');
        $consulta->execute([$avaliacaoId]);

        return $consulta->fetchAll(PDO::FETCH_COLUMN);
    }
}
