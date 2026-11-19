<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Foto vinculada a um registro. O arquivo se chama {protocolo}-{NN}.jpg
 * e o caminho é relativo à pasta backend/ (spec 6.2).
 */
final class RegistroFoto extends Modelo
{
    public int $id;
    public int $registroId;
    public int $numero;
    public string $caminho;
    public int $tamanhoBytes;
    public int $largura;
    public int $altura;
    public string $criadoEm;
}
