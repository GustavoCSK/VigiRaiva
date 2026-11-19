<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Validator;
use App\Enums\Porte;
use App\Enums\TipoRegistro;

/**
 * Filtros do painel (RN11): período, bairro, tipo, status e porte.
 *
 * Usado pela lista, pelo mapa, pelas estatísticas e pelos relatórios.
 */
final class FiltroRegistro
{
    /** Valor de bairro_id que representa "bairro não identificado". */
    public const SEM_BAIRRO = 0;

    /**
     * @param string|null       $dataInicio           YYYY-MM-DD (inclusivo).
     * @param string|null       $dataFim              YYYY-MM-DD (inclusivo).
     * @param int|null          $bairroId             0 = sem bairro.
     * @param TipoRegistro|null $tipo
     * @param list<int>         $statusIds
     * @param Porte|null        $porte
     * @param bool              $apenasContabilizados Só status que contam nas estatísticas (RN01).
     */
    public function __construct(
        public readonly ?string $dataInicio = null,
        public readonly ?string $dataFim = null,
        public readonly ?int $bairroId = null,
        public readonly ?TipoRegistro $tipo = null,
        public readonly array $statusIds = [],
        public readonly ?Porte $porte = null,
        public readonly bool $apenasContabilizados = false
    ) {
    }

    /**
     * Monta o filtro a partir da query string ou do corpo JSON.
     *
     * @param array<string, mixed> $dados
     * @param bool                 $apenasContabilizados
     * @return self
     * @throws \App\Core\Exceptions\ValidacaoException
     */
    public static function deDados(array $dados, bool $apenasContabilizados = false): self
    {
        $v = new Validator($dados);

        $filtro = new self(
            $v->data('data_inicio'),
            $v->data('data_fim'),
            $v->inteiro('bairro_id', false, 0),
            $v->enum('tipo', TipoRegistro::class, false),
            $v->listaDeIds('status_id'),
            $v->enum('porte', Porte::class, false),
            $apenasContabilizados
        );

        if ($filtro->dataInicio !== null && $filtro->dataFim !== null && $filtro->dataInicio > $filtro->dataFim) {
            $v->adicionarErro('data_fim', 'A data final deve ser igual ou posterior à inicial.');
        }
        $v->lancarSeHouverErros();

        return $filtro;
    }

    /**
     * Cópia que considera só status que contam nas estatísticas (RN01).
     *
     * @return self
     */
    public function apenasContabilizados(): self
    {
        return new self($this->dataInicio, $this->dataFim, $this->bairroId, $this->tipo, $this->statusIds, $this->porte, true);
    }

    /**
     * Cópia sem restrição de status (usada nas métricas de triagem).
     *
     * @return self
     */
    public function semStatus(): self
    {
        return new self($this->dataInicio, $this->dataFim, $this->bairroId, $this->tipo, [], $this->porte, false);
    }

    /**
     * Cópia restrita a um tipo de registro.
     *
     * @param TipoRegistro $tipo
     * @return self
     */
    public function comTipo(TipoRegistro $tipo): self
    {
        return new self($this->dataInicio, $this->dataFim, $this->bairroId, $tipo, $this->statusIds, $this->porte, $this->apenasContabilizados);
    }

    /**
     * Descrição legível dos filtros, usada no cabeçalho do relatório.
     *
     * @param array<int, string> $nomesStatus  id => nome.
     * @param array<int, string> $nomesBairros id => nome.
     * @return array<string, string>
     */
    public function descrever(array $nomesStatus, array $nomesBairros): array
    {
        $descricao = [];
        if ($this->dataInicio !== null || $this->dataFim !== null) {
            $descricao['Período'] = ($this->dataInicio ?? 'início') . ' a ' . ($this->dataFim ?? 'hoje');
        }
        if ($this->bairroId !== null) {
            $descricao['Bairro'] = $this->bairroId === self::SEM_BAIRRO
                ? 'Não identificado'
                : ($nomesBairros[$this->bairroId] ?? (string) $this->bairroId);
        }
        if ($this->tipo !== null) {
            $descricao['Tipo'] = $this->tipo->rotulo();
        }
        if ($this->statusIds !== []) {
            $descricao['Status'] = implode(', ', array_map(
                static fn (int $id): string => $nomesStatus[$id] ?? (string) $id,
                $this->statusIds
            ));
        }
        if ($this->porte !== null) {
            $descricao['Porte'] = $this->porte->rotulo();
        }

        return $descricao;
    }
}
