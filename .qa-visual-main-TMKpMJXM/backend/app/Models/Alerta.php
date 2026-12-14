<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Alerta exibido na tela inicial do painel a cada agressão registrada (RN03).
 */
final class Alerta extends Modelo
{
    public int $id;
    public int $registroId;
    public string $mensagem;
    public string $criadoEm;
}
