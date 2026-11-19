<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Chaves dos três status obrigatórios (RN01). Os demais status são
 * cadastrados pelo gestor e não têm chave.
 */
enum StatusSistema: string
{
    case Pendente = 'pendente';
    case Validado = 'validado';
    case Rejeitado = 'rejeitado';
}
