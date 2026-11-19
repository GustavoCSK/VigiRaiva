<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Porte;
use App\Enums\TipoRegistro;
use App\Models\FiltroRegistro;
use App\Repositories\EstatisticaRepository;

/**
 * Estatísticas do painel e métricas de sucesso (seção 5 do PRD).
 *
 * Aplica RN01: as contagens oficiais só consideram status que contabilizam.
 */
final class EstatisticaService
{
    /**
     * @param EstatisticaRepository $estatisticaRepository
     */
    public function __construct(private readonly EstatisticaRepository $estatisticaRepository)
    {
    }

    /**
     * @param FiltroRegistro $filtro Filtros RN11 escolhidos no painel.
     * @return array<string, mixed>
     */
    public function obter(FiltroRegistro $filtro): array
    {
        $oficial = $filtro->apenasContabilizados();
        $triagem = $this->estatisticaRepository->triagem($filtro->semStatus());
        $animais = $this->estatisticaRepository->animais();

        return [
            'total_registros'            => $this->estatisticaRepository->contar($oficial),
            'total_agressoes'            => $this->estatisticaRepository->contar($oficial->comTipo(TipoRegistro::Agressao)),
            'por_tipo'                   => $this->comRotulos($this->estatisticaRepository->contarPor($oficial, 'tipo'), TipoRegistro::class),
            'por_porte'                  => $this->comRotulos($this->estatisticaRepository->contarPor($oficial, 'porte'), Porte::class),
            'por_bairro'                 => $this->estatisticaRepository->contarPor($oficial, 'bairro'),
            'por_mes'                    => $this->estatisticaRepository->contarPor($oficial, 'mes'),
            'registros_publicos_por_mes' => $this->estatisticaRepository->registrosPublicosPorMes($filtro->semStatus()),
            'triagem'                    => $triagem + [
                'percentual_validados'  => $this->percentual($triagem['validados'], $triagem['total']),
                'percentual_rejeitados' => $this->percentual($triagem['rejeitados'], $triagem['total']),
            ],
            'animais'                    => $animais + [
                'percentual_vacinados'  => $this->percentual($animais['vacinados'], $animais['total']),
                'percentual_castrados'  => $this->percentual($animais['castrados'], $animais['total']),
                'percentual_recolhidos' => $this->percentual($animais['recolhidos'], $animais['total']),
            ],
        ];
    }

    /**
     * Troca o valor gravado pelo rótulo do enum (ex.: "medio" → "Médio").
     *
     * @param list<array{chave: ?string, total: int}> $linhas
     * @param class-string                            $classeEnum
     * @return list<array{chave: ?string, rotulo: string, total: int}>
     */
    private function comRotulos(array $linhas, string $classeEnum): array
    {
        return array_map(
            static fn (array $linha): array => $linha + ['rotulo' => $classeEnum::rotuloDe($linha['chave'])],
            $linhas
        );
    }

    /**
     * @param int $parte
     * @param int $total
     * @return float|null null quando não há base de cálculo.
     */
    private function percentual(int $parte, int $total): ?float
    {
        return $total === 0 ? null : round($parte * 100 / $total, 1);
    }
}
