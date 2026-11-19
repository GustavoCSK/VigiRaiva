<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\NaoEncontradoException;
use App\Core\Exceptions\ValidacaoException;
use App\Core\Validator;
use App\Enums\SituacaoProcedimento;
use App\Enums\TipoLesao;
use App\Enums\TipoRegistro;
use App\Models\Registro;
use App\Models\Usuario;
use App\Repositories\AnimalRepository;
use App\Repositories\AvaliacaoSaudeRepository;
use App\Repositories\RegistroRepository;

/**
 * Aba Saúde: dados técnicos de uma agressão (RN02, RN10).
 */
final class AvaliacaoSaudeService
{
    private const OBSERVACOES_MAX = 2000;

    /**
     * @param Database                 $database
     * @param AvaliacaoSaudeRepository $avaliacaoRepository
     * @param RegistroRepository       $registroRepository
     * @param AnimalRepository         $animalRepository
     * @param RegistroService          $registroService
     */
    public function __construct(
        private readonly Database $database,
        private readonly AvaliacaoSaudeRepository $avaliacaoRepository,
        private readonly RegistroRepository $registroRepository,
        private readonly AnimalRepository $animalRepository,
        private readonly RegistroService $registroService
    ) {
    }

    /**
     * @param int $registroId
     * @return array<string, mixed>|null null quando ainda não foi preenchida.
     * @throws NaoEncontradoException
     */
    public function obter(int $registroId): ?array
    {
        $this->buscarRegistro($registroId);

        return $this->avaliacaoRepository->buscarPorRegistro($registroId);
    }

    /**
     * Cria ou substitui a avaliação.
     *
     * - RN02: só existe para agressões; uma ou mais lesões.
     * - RN10: se o registro estiver vinculado a um animal, a situação atual
     *   de vacinação e castração do animal é atualizada.
     * - Persona C do PRD: ao salvar, um registro "Pendente" passa a "Validado"
     *   e começa a compor as estatísticas.
     *
     * @param int                  $registroId
     * @param array<string, mixed> $dados
     * @param Usuario              $profissional
     * @return array<string, mixed> Avaliação salva.
     * @throws NaoEncontradoException
     * @throws ValidacaoException
     */
    public function salvar(int $registroId, array $dados, Usuario $profissional): array
    {
        $registro = $this->buscarRegistro($registroId);
        if ($registro->tipo !== TipoRegistro::Agressao) {
            throw new ValidacaoException([], 'A aba Saúde existe apenas para registros de agressão.');
        }

        $v = new Validator($dados);
        $jaHouveAtaque = $v->booleano('ja_houve_ataque', true, 'Informe se já houve ataque.');
        $lesoes = $v->listaDeEnum('lesoes', TipoLesao::class);
        $vacinado = $v->enum('vacinado', SituacaoProcedimento::class, true, 'Informe a vacinação.');
        $castrado = $v->enum('castrado', SituacaoProcedimento::class, true, 'Informe a castração.');
        $observacoes = $v->texto('observacoes', false, self::OBSERVACOES_MAX);
        if ($lesoes === [] && !$v->temErros()) {
            $v->adicionarErro('lesoes', 'Marque ao menos uma característica da lesão.');
        }
        $v->lancarSeHouverErros();

        $this->database->transacao(function () use ($registro, $jaHouveAtaque, $lesoes, $vacinado, $castrado, $observacoes, $profissional): void {
            $this->avaliacaoRepository->salvar($registro->id, [
                'ja_houve_ataque' => $jaHouveAtaque,
                'vacinado'        => $vacinado->value,
                'castrado'        => $castrado->value,
                'observacoes'     => $observacoes,
                'profissional_id' => $profissional->id,
            ], array_map(static fn (TipoLesao $lesao): string => $lesao->value, $lesoes));

            if ($registro->animalId !== null) {
                $this->animalRepository->atualizarProcedimentos($registro->animalId, $vacinado->value, $castrado->value);
            }

            $this->registroService->validarSePendente($registro->id, $profissional, 'Validado ao salvar a avaliação de saúde');
        });

        return (array) $this->avaliacaoRepository->buscarPorRegistro($registroId);
    }

    /**
     * @param int $registroId
     * @return Registro
     * @throws NaoEncontradoException
     */
    private function buscarRegistro(int $registroId): Registro
    {
        return $this->registroRepository->buscarPorId($registroId) ?? throw new NaoEncontradoException('Registro não encontrado.');
    }
}
