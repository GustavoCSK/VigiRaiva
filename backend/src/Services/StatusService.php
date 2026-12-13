<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;

final class StatusService
{
    public function __construct(private PDO $db)
    {
    }

    public function list(bool $onlyActive = false): array
    {
        $rows = $this->db->query('SELECT * FROM status' . ($onlyActive ? ' WHERE ativo=1' : '') . ' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        return ['items' => array_map($this->output(...), $rows)];
    }

    public function create(array $input): array
    {
        $name = $this->name($input['nome'] ?? null);
        $category = $input['categoria'] ?? null;
        if (!is_string($category) || !in_array($category, ['aberto', 'fechado'], true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Categoria inválida', ['categoria' => 'Escolha aberto ou fechado']);
        }
        $stamp = \VigiRaiva\Support\Clock::now();
        try {
            $this->db->prepare('INSERT INTO status (nome,categoria,codigo,ativo,criado_em,atualizado_em) VALUES (?,?,NULL,1,?,?)')
                ->execute([$name, $category, $stamp, $stamp]);
        } catch (\PDOException $error) {
            throw $this->duplicateName($error);
        }
        return ['status' => $this->find((int) $this->db->lastInsertId())];
    }

    public function update(int $id, array $input): array
    {
        $current = $this->find($id);
        if (array_key_exists('categoria', $input) || array_key_exists('codigo', $input)) {
            throw new ApiError(422, 'STATUS_CATEGORY_IMMUTABLE', 'A categoria do status não pode ser alterada');
        }
        if (!array_key_exists('nome', $input) && !array_key_exists('ativo', $input)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Informe nome ou situação');
        }
        $name = array_key_exists('nome', $input) ? $this->name($input['nome']) : $current['nome'];
        $active = $current['ativo'];
        if (array_key_exists('ativo', $input)) {
            if (!is_bool($input['ativo'])) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Situação inválida', ['ativo' => 'Use verdadeiro ou falso']);
            }
            $active = $input['ativo'];
        }
        if (!$active && $current['sistema']) {
            throw new ApiError(409, 'STATUS_SYSTEM', 'O status básico do fluxo não pode ser desativado');
        }
        try {
            $this->db->prepare('UPDATE status SET nome=?,ativo=?,atualizado_em=? WHERE id=?')
                ->execute([$name, $active ? 1 : 0, \VigiRaiva\Support\Clock::now(), $id]);
        } catch (\PDOException $error) {
            throw $this->duplicateName($error);
        }
        return ['status' => $this->find($id)];
    }

    private function find(int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM status WHERE id=?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new ApiError(404, 'NOT_FOUND', 'Status não encontrado');
        }
        return $this->output($row);
    }

    private function name(mixed $value): string
    {
        if (!is_string($value) || trim($value) === '' || strlen(trim($value)) > 80) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Nome inválido', ['nome' => 'Use de 1 a 80 bytes']);
        }
        return trim($value);
    }

    private function output(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'nome' => $row['nome'],
            'categoria' => $row['categoria'],
            'ativo' => (bool) $row['ativo'],
            'sistema' => $row['codigo'] !== null,
        ];
    }

    private function duplicateName(\PDOException $error): \Throwable
    {
        if ($error->getCode() === '23000') {
            return new ApiError(409, 'STATUS_NAME_CONFLICT', 'Já existe um status com este nome');
        }
        return $error;
    }
}
