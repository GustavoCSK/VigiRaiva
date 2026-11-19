<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Exceptions\NaoEncontradoException;
use App\Core\Paginacao;
use App\Models\Usuario;
use App\Repositories\AlertaRepository;

/**
 * Regras dos alertas exibidos na tela inicial do painel (RN03).
 */
final class AlertaService
{
    /**
     * @param AlertaRepository $alertaRepository
     */
    public function __construct(private readonly AlertaRepository $alertaRepository)
    {
    }

    /**
     * Cria o alerta de uma nova agressão.
     *
     * Aplica RN03: todo registro do tipo agressão gera um alerta,
     * independentemente da origem e antes de qualquer validação.
     *
     * @param int         $registroId
     * @param string      $protocolo
     * @param string|null $nomeBairro null quando o bairro não foi identificado.
     * @return int Id do alerta.
     */
    public function criarAlertaDeAgressao(int $registroId, string $protocolo, ?string $nomeBairro): int
    {
        $mensagem = sprintf(
            'Nova agressão/mordida registrada - protocolo %s - %s',
            $protocolo,
            $nomeBairro ?? 'bairro não identificado'
        );

        return $this->alertaRepository->inserir($registroId, $mensagem);
    }

    /**
     * Alertas com o estado lido/não lido do usuário informado.
     *
     * @param Usuario   $usuario
     * @param string    $situacao "nao_lidos", "lidos" ou "todos".
     * @param Paginacao $paginacao
     * @return array{itens: list<array<string, mixed>>, total: int}
     */
    public function listar(Usuario $usuario, string $situacao, Paginacao $paginacao): array
    {
        $situacoes = [AlertaRepository::SITUACAO_NAO_LIDOS, AlertaRepository::SITUACAO_LIDOS, AlertaRepository::SITUACAO_TODOS];
        if (!in_array($situacao, $situacoes, true)) {
            $situacao = AlertaRepository::SITUACAO_TODOS;
        }

        return $this->alertaRepository->listarParaUsuario($usuario->id, $situacao, $paginacao->pagina, $paginacao->porPagina);
    }

    /**
     * @param Usuario $usuario
     * @return int
     */
    public function contarNaoLidos(Usuario $usuario): int
    {
        return $this->alertaRepository->contarNaoLidos($usuario->id);
    }

    /**
     * O estado de leitura é por usuário: marcar como lido não afeta os demais.
     *
     * @param int     $alertaId
     * @param Usuario $usuario
     * @throws NaoEncontradoException
     */
    public function marcarLido(int $alertaId, Usuario $usuario): void
    {
        $this->garantirExistencia($alertaId);
        $this->alertaRepository->marcarLido($alertaId, $usuario->id);
    }

    /**
     * @param int     $alertaId
     * @param Usuario $usuario
     * @throws NaoEncontradoException
     */
    public function marcarNaoLido(int $alertaId, Usuario $usuario): void
    {
        $this->garantirExistencia($alertaId);
        $this->alertaRepository->marcarNaoLido($alertaId, $usuario->id);
    }

    /**
     * @param Usuario $usuario
     */
    public function marcarTodosLidos(Usuario $usuario): void
    {
        $this->alertaRepository->marcarTodosLidos($usuario->id);
    }

    /**
     * @param int $alertaId
     * @throws NaoEncontradoException
     */
    private function garantirExistencia(int $alertaId): void
    {
        if (!$this->alertaRepository->existe($alertaId)) {
            throw new NaoEncontradoException('Alerta não encontrado.');
        }
    }
}
