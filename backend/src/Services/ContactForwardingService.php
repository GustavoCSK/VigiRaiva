<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\ApiError;

final class ContactForwardingService
{
    public function __construct(private PDO $db, private StaffService $staff)
    {
    }

    public function create(int $id, array $input, int $user, bool $personal): array
    {
        $institution = $this->text($input['instituicao'] ?? null, 'instituicao', 160);
        $purpose = $this->text($input['finalidade'] ?? null, 'finalidade', 500);
        $version = filter_var($input['versao'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($version === false) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Versão inválida', ['versao' => 'Informe a versão atual']);
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT versao,protocolo,categoria,nome,telefone,cpf FROM ocorrencias WHERE id=?');
            $stmt->execute([$id]);
            $occurrence = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$occurrence) {
                throw new ApiError(404, 'NOT_FOUND', 'Ocorrência não encontrada');
            }
            if ((int) $occurrence['versao'] !== $version) {
                throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
            }
            if ($occurrence['categoria'] !== 'ataque' || ($occurrence['nome'] === null && $occurrence['telefone'] === null && $occurrence['cpf'] === null)) {
                throw new ApiError(422, 'CONTACT_UNAVAILABLE', 'Esta ocorrência não possui contato para repasse');
            }
            if ($this->containsContact($institution, $occurrence) || $this->containsContact($purpose, $occurrence)) {
                throw new ApiError(422, 'PERSONAL_DATA_IN_FREE_TEXT', 'Não copie dados pessoais para instituição ou finalidade');
            }
            $reference = 'ocorrencia:' . $id . ':contato';
            $stamp = \VigiRaiva\Support\Clock::now();
            $this->db->prepare('INSERT INTO repasses_contato (ocorrencia_id,protocolo,contato_referencia,instituicao,finalidade,autor_id,data) VALUES (?,?,?,?,?,?,?)')
                ->execute([$id, $occurrence['protocolo'], $reference, $institution, $purpose, $user, $stamp]);
            $forwardingId = (int) $this->db->lastInsertId();
            $update = $this->db->prepare('UPDATE ocorrencias SET versao=versao+1 WHERE id=? AND versao=?');
            $update->execute([$id, $version]);
            if ($update->rowCount() !== 1) {
                throw new ApiError(409, 'VERSION_CONFLICT', 'Registro alterado por outra pessoa');
            }
            $this->staff->audit($user, 'repasse_contato', 'ocorrencia', $id, ['repasse_id' => $forwardingId, 'contato_referencia' => $reference]);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
        return $this->staff->detail($id, $personal);
    }

    private function text(mixed $value, string $field, int $maximum): string
    {
        if (!is_string($value) || trim($value) === '' || strlen(trim($value)) > $maximum) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Texto inválido', [$field => 'Campo obrigatório dentro do limite']);
        }
        return trim($value);
    }

    private function containsContact(string $text, array $occurrence): bool
    {
        $name = trim((string) $occurrence['nome']);
        if ($name !== '' && preg_match('~' . preg_quote($name, '~') . '~iu', $text)) {
            return true;
        }
        $digits = preg_replace('/\D/', '', $text);
        foreach (['telefone', 'cpf'] as $field) {
            $sensitive = preg_replace('/\D/', '', (string) $occurrence[$field]);
            if ($sensitive !== '' && str_contains($digits, $sensitive)) {
                return true;
            }
        }
        return false;
    }
}
