<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\NaoEncontradoException;
use App\Core\Exceptions\ValidacaoException;
use App\Core\Paginacao;
use App\Core\Validator;
use App\Enums\Condicao;
use App\Enums\Porte;
use App\Enums\SituacaoProcedimento;
use App\Models\Animal;
use App\Models\Usuario;
use App\Repositories\AnimalRepository;
use App\Repositories\MatilhaRepository;
use App\Repositories\RegistroFotoRepository;
use App\Repositories\RegistroRepository;

/**
 * Cadastro de animais e vínculo com registros (RN05, RN08, RN10).
 */
final class AnimalService
{
    private const APELIDO_MAX = 80;
    private const OBSERVACOES_MAX = 2000;
    /** Limite de registros juntados de uma vez (evita pedidos enormes). */
    private const MAX_REGISTROS_JUNTAR = 50;

    /**
     * @param Database               $database
     * @param AnimalRepository       $animalRepository
     * @param RegistroRepository     $registroRepository
     * @param RegistroFotoRepository $fotoRepository
     * @param MatilhaRepository      $matilhaRepository
     */
    public function __construct(
        private readonly Database $database,
        private readonly AnimalRepository $animalRepository,
        private readonly RegistroRepository $registroRepository,
        private readonly RegistroFotoRepository $fotoRepository,
        private readonly MatilhaRepository $matilhaRepository
    ) {
    }

    /**
     * @param array<string, mixed> $query Filtros: porte, matilha_id, vacinado, castrado, recolhido, busca.
     * @param Paginacao            $paginacao
     * @return array{itens: list<array<string, mixed>>, total: int}
     */
    public function listar(array $query, Paginacao $paginacao): array
    {
        $v = new Validator($query);
        $filtros = array_filter([
            'porte'      => $v->enum('porte', Porte::class, false)?->value,
            'matilha_id' => $v->inteiro('matilha_id', false, 1),
            'vacinado'   => $v->enum('vacinado', SituacaoProcedimento::class, false)?->value,
            'castrado'   => $v->enum('castrado', SituacaoProcedimento::class, false)?->value,
            'recolhido'  => $v->enum('recolhido', SituacaoProcedimento::class, false)?->value,
            'busca'      => $v->texto('busca', false, 80),
        ], static fn ($valor): bool => $valor !== null);
        $v->lancarSeHouverErros();

        return $this->animalRepository->listar($filtros, $paginacao->pagina, $paginacao->porPagina);
    }

    /**
     * Detalhe com registros vinculados e fotos desses registros.
     *
     * @param int $id
     * @return array<string, mixed>
     * @throws NaoEncontradoException
     */
    public function detalhar(int $id): array
    {
        $animal = $this->animalRepository->buscarDetalhe($id) ?? throw new NaoEncontradoException('Animal não encontrado.');
        $animal['registros'] = $this->registroRepository->listarPorAnimal($id);
        $animal['fotos'] = $this->fotoRepository->listarPorAnimal($id);

        return $animal;
    }

    /**
     * Junta vários registros (denúncias repetidas) no mesmo animal (RN05).
     * Sem "animal_id", cria um animal com os dados do primeiro registro.
     * Tudo numa transação: ou todos são vinculados, ou nenhum.
     *
     * @param array<string, mixed> $dados registro_ids (lista) e animal_id (opcional).
     * @param Usuario              $usuario
     * @return array<string, mixed> Animal com os registros vinculados.
     * @throws ValidacaoException
     * @throws NaoEncontradoException
     */
    public function juntarRegistros(array $dados, Usuario $usuario): array
    {
        $v = new Validator($dados);
        $registroIds = $v->listaDeIds('registro_ids');
        $animalId = $v->inteiro('animal_id', false, 1);
        if ($registroIds === [] && !$v->temErros()) {
            $v->adicionarErro('registro_ids', 'Selecione ao menos um registro.');
        }
        if (count($registroIds) > self::MAX_REGISTROS_JUNTAR) {
            $v->adicionarErro('registro_ids', 'Selecione no máximo ' . self::MAX_REGISTROS_JUNTAR . ' registros por vez.');
        }
        $v->lancarSeHouverErros();

        $registros = [];
        foreach ($registroIds as $id) {
            $registros[] = $this->registroRepository->buscarPorId($id) ?? throw new NaoEncontradoException('Registro não encontrado.');
        }
        if ($animalId !== null && $this->animalRepository->buscarPorId($animalId) === null) {
            throw new ValidacaoException(['animal_id' => 'Animal não encontrado.']);
        }

        $animalId = $this->database->transacao(function () use ($registros, $animalId, $usuario): int {
            if ($animalId === null) {
                $primeiro = $registros[0];
                $animalId = $this->animalRepository->inserir($this->validar([
                    'porte'     => $primeiro->porte->value,
                    'condicao'  => $primeiro->condicao->value,
                    'agressivo' => (int) $primeiro->agressivo,
                ]) + ['criado_por_id' => $usuario->id]);
            }
            foreach ($registros as $registro) {
                $this->registroRepository->atualizarAnimal($registro->id, $animalId);
            }
            return $animalId;
        });

        return $this->detalhar($animalId);
    }

    /**
     * Cria um animal. Com "registro_id", os campos não informados são
     * copiados do registro e o registro já é vinculado (RN05).
     *
     * @param array<string, mixed> $dados
     * @param Usuario              $usuario
     * @return array<string, mixed> Animal criado.
     */
    public function criar(array $dados, Usuario $usuario): array
    {
        $registroId = (new Validator($dados))->inteiro('registro_id', false, 1);
        $registro = $registroId === null ? null : $this->registroRepository->buscarPorId($registroId);
        if ($registroId !== null && $registro === null) {
            throw new NaoEncontradoException('Registro não encontrado.');
        }

        if ($registro !== null) {
            $dados += [
                'porte'     => $registro->porte->value,
                'condicao'  => $registro->condicao->value,
                'agressivo' => (int) $registro->agressivo,
            ];
        }
        $valores = $this->validar($dados);

        $id = $this->database->transacao(function () use ($valores, $usuario, $registro): int {
            $id = $this->animalRepository->inserir($valores + ['criado_por_id' => $usuario->id]);
            if ($registro !== null) {
                $this->registroRepository->atualizarAnimal($registro->id, $id);
            }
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
        $this->animalRepository->atualizar($id, $this->validar($dados));

        return $this->detalhar($id);
    }

    /**
     * Registros vinculados ficam sem animal (ON DELETE SET NULL).
     *
     * @param int $id
     * @throws NaoEncontradoException
     */
    public function excluir(int $id): void
    {
        $this->buscar($id);
        $this->animalRepository->excluir($id);
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed>
     */
    private function validar(array $dados): array
    {
        $v = new Validator($dados);
        $matilhaId = $v->inteiro('matilha_id', false, 1);
        if ($matilhaId !== null && $this->matilhaRepository->buscarPorId($matilhaId) === null) {
            $v->adicionarErro('matilha_id', 'Matilha não encontrada.');
        }

        $valores = [
            'apelido'     => $v->texto('apelido', false, self::APELIDO_MAX),
            'porte'       => $v->enum('porte', Porte::class, true, 'Escolha o porte.')?->value,
            'condicao'    => $v->enum('condicao', Condicao::class, true, 'Escolha a condição.')?->value,
            'agressivo'   => $v->booleano('agressivo', true, 'Informe se é agressivo.'),
            'vacinado'    => ($v->enum('vacinado', SituacaoProcedimento::class, false) ?? SituacaoProcedimento::Nao)->value,
            'castrado'    => ($v->enum('castrado', SituacaoProcedimento::class, false) ?? SituacaoProcedimento::Nao)->value,
            'recolhido'   => ($v->enum('recolhido', SituacaoProcedimento::class, false) ?? SituacaoProcedimento::Nao)->value,
            'matilha_id'  => $matilhaId,
            'observacoes' => $v->texto('observacoes', false, self::OBSERVACOES_MAX),
        ];
        $v->lancarSeHouverErros();

        return $valores;
    }

    /**
     * @param int $id
     * @return Animal
     * @throws NaoEncontradoException
     */
    private function buscar(int $id): Animal
    {
        return $this->animalRepository->buscarPorId($id) ?? throw new NaoEncontradoException('Animal não encontrado.');
    }
}
