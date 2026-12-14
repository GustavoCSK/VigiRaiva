<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StatusSistema;

/**
 * Status atribuível a um registro (RN01).
 */
final class Status extends Modelo
{
    public int $id;
    public string $nome;
    public ?string $descricao;
    public string $cor;
    public bool $contabilizaEstatistica;
    public ?StatusSistema $chaveSistema;
    public int $ordem;
    public bool $ativo;
    public string $criadoEm;
    public string $atualizadoEm;

    /**
     * Status de sistema não podem ser excluídos nem renomeados.
     *
     * @return bool
     */
    public function ehDeSistema(): bool
    {
        return $this->chaveSistema !== null;
    }
}
