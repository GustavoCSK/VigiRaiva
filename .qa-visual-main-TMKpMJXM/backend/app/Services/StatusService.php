<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\ConflitoException;
use App\Core\Exceptions\NaoEncontradoException;
use App\Core\Validator;
use App\Models\Status;
use App\Repositories\StatusRepository;

/**
 * Cadastro de status (RN01).
 *
 * Os três status de sistema (Pendente, Validado, Rejeitado) só podem ter cor,
 * descrição e ordem alteradas. Status em uso não são excluídos, só desativados.
 */
final class StatusService
{
    private const NOME_MAX = 60;
    private const DESCRICAO_MAX = 255;
    private const PADRAO_COR = '/^#[0-9A-Fa-f]{6}$/';

    /**
     * @param StatusRepository $statusRepository
     */
    public function __construct(private readonly StatusRepository $statusRepository)
    {
    }

    /**
     * @param bool $apenasAtivos
     * @return list<array<string, mixed>>
     */
    public function listar(bool $apenasAtivos): array
    {
        return array_map(
            fn (Status $status): array => $this->paraSaida($status),
            $this->statusRepository->listar($apenasAtivos)
        );
    }

    /**
     * @param array<string, mixed> $dados
     * @return array<string, mixed> Status criado.
     */
    public function criar(array $dados): array
    {
        $valores = $this->validar($dados, null);
        $id = $this->statusRepository->inserir($valores);

        return $this->paraSaida($this->buscar($id));
    }

    /**
     * @param int                  $id
     * @param array<string, mixed> $dados
     * @return array<string, mixed> Status atualizado.
     * @throws NaoEncontradoException
     */
    public function atualizar(int $id, array $dados): array
    {
        $atual = $this->buscar($id);
        $valores = $this->validar($dados, $atual);

        if ($atual->ehDeSistema()) {
            // Nome, contagem nas estatísticas e "ativo" sustentam a RN01 e não mudam.
            $valores['nome'] = $atual->nome;
            $valores['contabiliza_estatistica'] = $atual->contabilizaEstatistica;
            $valores['ativo'] = true;
        }

        $this->statusRepository->atualizar($id, $valores);

        return $this->paraSaida($this->buscar($id));
    }

    /**
     * @param int $id
     * @throws ConflitoException Status de sistema ou em uso.
     * @throws NaoEncontradoException
     */
    public function excluir(int $id): void
    {
        $status = $this->buscar($id);

        if ($status->ehDeSistema()) {
            throw new ConflitoException('Este é um status do sistema e não pode ser excluído.');
        }
        if ($this->statusRepository->estaEmUso($id)) {
            throw new ConflitoException('Este status já foi usado em registros. Desative-o em vez de excluir.');
        }

        $this->statusRepository->excluir($id);
    }

    /**
     * @param int $id
     * @return Status
     * @throws NaoEncontradoException
     */
    public function buscar(int $id): Status
    {
        return $this->statusRepository->buscarPorId($id) ?? throw new NaoEncontradoException('Status não encontrado.');
    }

    /**
     * @param array<string, mixed> $dados
     * @param Status|null          $atual null na criação.
     * @return array{nome: string, descricao: ?string, cor: string, contabiliza_estatistica: bool, ordem: int, ativo: bool}
     */
    private function validar(array $dados, ?Status $atual): array
    {
        $v = new Validator($dados);
        $nome = $atual?->ehDeSistema() ? $atual->nome : $v->texto('nome', true, self::NOME_MAX, 'Informe o nome do status.');
        $descricao = $v->texto('descricao', false, self::DESCRICAO_MAX);
        $cor = $v->texto('cor', true, 7, 'Escolha uma cor.');
        $contabiliza = $v->booleano('contabiliza_estatistica', false) ?? false;
        $ordem = $v->inteiro('ordem', false, 0, 999) ?? 0;
        $ativo = $v->booleano('ativo', false) ?? true;

        if ($cor !== null && !preg_match(self::PADRAO_COR, $cor)) {
            $v->adicionarErro('cor', 'Use uma cor no formato #RRGGBB.');
        }
        if ($nome !== null && $this->statusRepository->nomeEmUso($nome, $atual?->id)) {
            $v->adicionarErro('nome', 'Já existe um status com este nome.');
        }
        $v->lancarSeHouverErros();

        return [
            'nome'                    => (string) $nome,
            'descricao'               => $descricao,
            'cor'                     => strtoupper((string) $cor),
            'contabiliza_estatistica' => $contabiliza,
            'ordem'                   => $ordem,
            'ativo'                   => $ativo,
        ];
    }

    /**
     * @param Status $status
     * @return array<string, mixed>
     */
    private function paraSaida(Status $status): array
    {
        return $status->paraArray() + ['de_sistema' => $status->ehDeSistema()];
    }
}
