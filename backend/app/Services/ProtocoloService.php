<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Geração do número de protocolo (RN07, spec 6.1).
 */
final class ProtocoloService
{
    /** Quantidade mínima de dígitos: 1 → "0001". */
    public const DIGITOS_MINIMOS = 4;

    /**
     * Protocolo definitivo a partir do id do registro.
     *
     * Como o id é único e crescente, o protocolo também é. Números acima de
     * 9999 simplesmente ganham mais dígitos (ex.: "10500").
     *
     * @param int $registroId
     * @return string
     */
    public function gerar(int $registroId): string
    {
        return str_pad((string) $registroId, self::DIGITOS_MINIMOS, '0', STR_PAD_LEFT);
    }

    /**
     * Protocolo de aparência real devolvido a robôs pegos pelo honeypot,
     * para que não percebam o bloqueio. Nada é gravado.
     *
     * @return string
     */
    public function gerarFicticio(): string
    {
        return $this->gerar(random_int(1, 9999));
    }
}
