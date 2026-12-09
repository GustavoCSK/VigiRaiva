<?php
declare(strict_types=1);

namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;

final class SelectionService
{
    public function __construct(private PDO $db, private StaffService $staff)
    {
    }

    /**
     * Query unificada para tela / listagem / PDF.
     *
     * Filtros suportados: inicio, fim (periodo, vazio permitido), bairro (id ou 'sem_bairro', indeterminado permitido),
     * tipo, categoria, contato, andamento, protocolo, porte, agressivo, saude, em_grupo, vacinado, castrado, houve_ataque,
     * lida, foto, lesao, animal (codigo), matilha (id da matilha ativa a que o animal pertence).
     *
     * Quando $personal=false (default), campos pessoais (nome, telefone, cpf) são removidos dos itens.
     * A autorização para $personal=true deve ser verificada no controlador (permissao 'dados_pessoais_exportar')
     * antes de chamar este serviço.
     *
     * @return array{items:array,pagina:int,limite:int,total:int}
     */
    public function select(array $query, bool $personal = false): array
    {
        $page = max(1, (int) ($query['pagina'] ?? 1));
        $limit = min(100, max(1, (int) ($query['limite'] ?? 20)));

        $filter = $this->staff->filters($query);

        // Filtros adicionais de animal nao cobertos por StaffService::filters()
        $animalConditions = [];
        $animalParams = [];
        if (isset($query['animal']) && $query['animal'] !== '') {
            $animalConditions[] = 'a.codigo = ?';
            $animalParams[] = $query['animal'];
        }
        if (isset($query['matilha']) && $query['matilha'] !== '') {
            $matilhaId = filter_var($query['matilha'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($matilhaId === false) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Matilha invalida', ['matilha' => 'Informe o id da matilha']);
            }
            $animalConditions[] = 'EXISTS (SELECT 1 FROM matilha_membros mm WHERE mm.animal_id = a.id AND mm.matilha_id = ? AND mm.data_saida IS NULL)';
            $animalParams[] = $matilhaId;
        }

        $from = ' FROM ocorrencias o JOIN animais a ON a.id = o.animal_id LEFT JOIN status s ON s.id = o.status_id';
        $where = $filter['sql'];
        if ($animalConditions) {
            $where .= ($where ? ' AND ' : ' WHERE ') . implode(' AND ', $animalConditions);
        }
        $params = array_merge($filter['params'], $animalParams);

        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $sql = 'SELECT o.id,o.protocolo,o.tipo,o.categoria,o.contato,o.enviada_em,o.latitude,o.longitude,o.bairro_id,o.bairro_estado,o.andamento,o.versao,o.status_id,o.nome,o.telefone,o.cpf,s.nome status_nome,s.categoria status_categoria,s.ativo status_ativo,a.codigo animal_codigo,(o.primeira_leitura_em IS NOT NULL) lida,(SELECT id FROM fotos f WHERE f.ocorrencia_id=o.id ORDER BY sequencia LIMIT 1) foto_id' . $from . $where . ' ORDER BY o.id DESC LIMIT ? OFFSET ?';
        $stmt = $this->db->prepare($sql);
        $allParams = array_merge($params, [$limit, ($page - 1) * $limit]);
        foreach ($allParams as $index => $value) {
            $stmt->bindValue($index + 1, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->execute();
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($items as &$item) {
            $item['id'] = (int) $item['id'];
            $item['lida'] = (bool) $item['lida'];
            $item['versao'] = (int) $item['versao'];
            $item['foto_principal_url'] = $item['foto_id'] ? '/api/imagens/' . $item['foto_id'] : null;
            $item['status_id'] = $item['status_id'] === null ? null : (int) $item['status_id'];
            $item['status'] = $item['status_id'] === null ? null : ['id' => $item['status_id'], 'nome' => $item['status_nome'], 'categoria' => $item['status_categoria'], 'ativo' => (bool) $item['status_ativo']];
            unset($item['foto_id'], $item['status_nome'], $item['status_categoria'], $item['status_ativo']);
            if (!$personal) {
                unset($item['nome'], $item['telefone'], $item['cpf']);
            }
        }
        unset($item);

        return ['items' => $items, 'pagina' => $page, 'limite' => $limit, 'total' => $total];
    }
}
