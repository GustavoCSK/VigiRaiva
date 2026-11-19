<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\NaoEncontradoException;
use App\Core\Validator;
use App\Models\Matilha;
use App\Models\Usuario;
use App\Repositories\AnimalRepository;
use App\Repositories\MatilhaRepository;

/**
 * Matilhas: associam cães que andam juntos (RN08).
 *
 * Cada animal pertence a no máximo uma matilha; ao entrar em outra, sai da anterior.
 */
final class MatilhaService
{
    private const NOME_MAX = 80;
    private const OBSERVACOES_MAX = 2000;

    /**
     * @param Database          $database
     * @param MatilhaRepository $matilhaRepository
     * @param AnimalRepository  $animalRepository
     */
    public function __construct(
        private readonly Database $database,
        private readonly MatilhaRepository $matilhaRepository,
        private readonly AnimalRepository $animalRepository
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listar(): array
    {
        return $this->matilhaRepository->listar();
    }

    /**
     * @param int $id
     * @return array<string, mixed> Com a lista de animais.
     * @throws NaoEncontradoException
     */
    public function detalhar(int $id): array
    {
        $matilha = $this->buscar($id)->paraArray();
        $matilha['animais'] = $this->animalRepository->listarPorMatilha($id);

        return $matilha;
    }

    /**
     * @param array<string, mixed> $dados nome, observacoes, animal_ids.
     * @param Usuario              $usuario
     * @return array<string, mixed>
     */
    public function criar(array $dados, Usuario $usuario): array
    {
        [$nome, $observacoes, $animalIds] = $this->validar($dados);

        $id = $this->database->transacao(function () use ($nome, $observacoes, $animalIds, $usuario): int {
            $id = $this->matilhaRepository->inserir($nome, $observacoes, $usuario->id);
            $this->animalRepository->definirMatilha($id, $animalIds);
            return $id;
        });

        return $this->detalhar($id);
    }

    /**
     * @param int                  $id
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     * @throws NaoEncontradoException
     */
    public function atualizar(int $id, array $dados): array
    {
        $this->buscar($id);
        [$nome, $observacoes, $animalIds] = $this->validar($dados);

        $this->database->transacao(function () use ($id, $nome, $observacoes, $animalIds): void {
            $this->matilhaRepository->atualizar($id, $nome, $observacoes);
            $this->animalRepository->definirMatilha($id, $animalIds);
        });

        return $this->detalhar($id);
    }

    /**
     * Os animais ficam sem matilha.
     *
     * @param int $id
     * @throws NaoEncontradoException
     */
    public function excluir(int $id): void
    {
        $this->buscar($id);
        $this->matilhaRepository->excluir($id);
    }

    /**
     * @param array<string, mixed> $dados
     * @return array{0: string, 1: ?string, 2: list<int>}
     */
    private function validar(array $dados): array
    {
        $v = new Validator($dados);
        $nome = $v->texto('nome', true, self::NOME_MAX, 'Informe um nome para a matilha.');
        $observacoes = $v->texto('observacoes', false, self::OBSERVACOES_MAX);
        $animalIds = $v->listaDeIds('animal_ids');

        if (count($this->animalRepository->filtrarExistentes($animalIds)) !== count($animalIds)) {
            $v->adicionarErro('animal_ids', 'Algum dos animais selecionados não existe.');
        }
        $v->lancarSeHouverErros();

        return [(string) $nome, $observacoes, $animalIds];
    }

    /**
     * @param int $id
     * @return Matilha
     * @throws NaoEncontradoException
     */
    private function buscar(int $id): Matilha
    {
        return $this->matilhaRepository->buscarPorId($id) ?? throw new NaoEncontradoException('Matilha não encontrada.');
    }
}
