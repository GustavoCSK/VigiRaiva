<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\FiltroRegistro;
use PDO;

/**
 * Consulta única e fixa do relatório manual (RN12).
 *
 * Sempre busca todas as colunas disponíveis; o RelatorioService escolhe quais
 * entram no resultado. Assim nenhum texto vindo do usuário entra no SQL.
 */
final class RelatorioRepository
{
    /**
     * @param PDO $pdo
     */
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param FiltroRegistro $filtro Normalmente com apenasContabilizados = true.
     * @return list<array<string, mixed>>
     */
    public function buscarLinhas(FiltroRegistro $filtro): array
    {
        [$where, $parametros] = FiltroRegistroSql::montar($filtro);

        $consulta = $this->pdo->prepare(
            "SELECT r.protocolo, r.tipo, r.origem, r.data_hora_ocorrencia, r.criado_em, r.latitude, r.longitude,
                    COALESCE(b.nome, 'Não identificado') AS bairro, r.porte, r.agressivo, r.condicao, r.em_grupo,
                    r.quantidade_caes, r.referencia, s.nome AS status, r.validado_em,
                    (SELECT COUNT(*) FROM registro_foto f WHERE f.registro_id = r.id) AS quantidade_fotos,
                    av.ja_houve_ataque,
                    (SELECT GROUP_CONCAT(lesao, ',') FROM avaliacao_lesao al WHERE al.avaliacao_id = av.id) AS lesoes,
                    av.vacinado AS avaliacao_vacinado, av.castrado AS avaliacao_castrado,
                    av.observacoes AS avaliacao_observacoes, up.nome AS profissional,
                    a.id AS animal_id, a.apelido AS animal_apelido, a.vacinado AS animal_vacinado,
                    a.castrado AS animal_castrado, a.recolhido AS animal_recolhido, m.nome AS matilha
             FROM registro r
             JOIN status s ON s.id = r.status_id
             LEFT JOIN bairro b ON b.id = r.bairro_id
             LEFT JOIN avaliacao_saude av ON av.registro_id = r.id
             LEFT JOIN usuario up ON up.id = av.profissional_id
             LEFT JOIN animal a ON a.id = r.animal_id
             LEFT JOIN matilha m ON m.id = a.matilha_id
             {$where}
             ORDER BY r.data_hora_ocorrencia, r.id"
        );
        $consulta->execute($parametros);

        return $consulta->fetchAll();
    }
}
