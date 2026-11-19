<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Condicao;
use App\Enums\OrigemRegistro;
use App\Enums\Porte;
use App\Enums\TipoRegistro;

/**
 * Registro de avistamento ou agressão.
 */
final class Registro extends Modelo
{
    public int $id;
    public string $protocolo;
    public TipoRegistro $tipo;
    public OrigemRegistro $origem;
    public float $latitude;
    public float $longitude;
    public ?int $bairroId;
    public string $dataHoraOcorrencia;
    public Porte $porte;
    public bool $agressivo;
    public Condicao $condicao;
    public bool $emGrupo;
    public ?int $quantidadeCaes;
    public ?string $referencia;
    public int $statusId;
    public ?int $animalId;
    public ?int $criadoPorId;
    public ?string $validadoEm;
    public string $criadoEm;
    public string $atualizadoEm;
}
