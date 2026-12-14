<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\DataHora;
use App\Core\Database;
use App\Core\Exceptions\NaoEncontradoException;
use App\Core\Exceptions\ValidacaoException;
use App\Core\Paginacao;
use App\Core\Validator;
use App\Enums\Condicao;
use App\Enums\OrigemRegistro;
use App\Enums\Porte;
use App\Enums\StatusSistema;
use App\Enums\TipoRegistro;
use App\Models\FiltroRegistro;
use App\Models\Registro;
use App\Models\Usuario;
use App\Repositories\AnimalRepository;
use App\Repositories\AvaliacaoSaudeRepository;
use App\Repositories\BairroRepository;
use App\Repositories\HistoricoStatusRepository;
use App\Repositories\RegistroRepository;
use App\Repositories\StatusRepository;
use DateInterval;
use DateTimeImmutable;
use Throwable;

/**
 * Regras de negócio dos registros de avistamento e agressão.
 *
 * Cobre RN01 (status e triagem), RN03 (alerta), RN04 (anonimato),
 * RN05 (vínculo com animal), RN06 (formulário mínimo), RN07 (protocolo)
 * e RN09 (bairro).
 */
final class RegistroService
{
    /**
     * @param Database                  $database
     * @param RegistroRepository        $registroRepository
     * @param StatusRepository          $statusRepository
     * @param HistoricoStatusRepository $historicoRepository
     * @param BairroRepository          $bairroRepository
     * @param AnimalRepository          $animalRepository
     * @param AvaliacaoSaudeRepository  $avaliacaoRepository
     * @param ProtocoloService          $protocoloService
     * @param FotoService               $fotoService
     * @param GeoService                $geoService
     * @param AlertaService             $alertaService
     */
    public function __construct(
        private readonly Database $database,
        private readonly RegistroRepository $registroRepository,
        private readonly StatusRepository $statusRepository,
        private readonly HistoricoStatusRepository $historicoRepository,
        private readonly BairroRepository $bairroRepository,
        private readonly AnimalRepository $animalRepository,
        private readonly AvaliacaoSaudeRepository $avaliacaoRepository,
        private readonly ProtocoloService $protocoloService,
        private readonly FotoService $fotoService,
        private readonly GeoService $geoService,
        private readonly AlertaService $alertaService
    ) {
    }

    /**
     * Cria um registro enviado pela população, sem login.
     *
     * - RN01: entra como "Pendente".
     * - RN04: não recebe nenhum dado de identificação (nem IP, nem autor).
     * - Robôs presos no honeypot ou que enviam rápido demais recebem um
     *   protocolo fictício e nada é gravado.
     *
     * @param array<string, mixed> $dados    Campos do formulário.
     * @param list<array{nome: string, tmp: string, erro: int, tamanho: int}> $arquivos
     * @return array{protocolo: string}
     */
    public function criarPublico(array $dados, array $arquivos): array
    {
        if ($this->pareceRobo($dados)) {
            return ['protocolo' => $this->protocoloService->gerarFicticio()];
        }

        $criado = $this->criar($dados, $arquivos, OrigemRegistro::Publico, null, Config::obter('fotos.max_por_envio_publico'));

        return ['protocolo' => $criado['protocolo']];
    }

    /**
     * Cria um registro feito em campo por usuário autenticado.
     * RN01: entra como "Validado".
     *
     * @param array<string, mixed> $dados
     * @param list<array{nome: string, tmp: string, erro: int, tamanho: int}> $arquivos
     * @param Usuario              $usuario
     * @return array{id: int, protocolo: string}
     */
    public function criarInterno(array $dados, array $arquivos, Usuario $usuario): array
    {
        return $this->criar($dados, $arquivos, OrigemRegistro::Interno, $usuario, Config::obter('fotos.max_por_registro'));
    }

    /**
     * Lista paginada com os filtros RN11.
     *
     * @param FiltroRegistro $filtro
     * @param Paginacao      $paginacao
     * @return array{itens: list<array<string, mixed>>, total: int}
     */
    public function listar(FiltroRegistro $filtro, Paginacao $paginacao): array
    {
        return $this->registroRepository->listar($filtro, $paginacao->pagina, $paginacao->porPagina);
    }

    /**
     * Galeria de registros com fotos, cada um já com a lista de fotos.
     *
     * @param FiltroRegistro $filtro
     * @param bool           $semAnimal
     * @param Paginacao      $paginacao
     * @return array{itens: list<array<string, mixed>>, total: int}
     */
    public function listarGaleria(FiltroRegistro $filtro, bool $semAnimal, Paginacao $paginacao): array
    {
        $resultado = $this->registroRepository->listarComFotos($filtro, $semAnimal, $paginacao->pagina, $paginacao->porPagina);
        $fotos = $this->fotoService->listarPorRegistros(array_map(static fn (array $linha): int => (int) $linha['id'], $resultado['itens']));
        foreach ($resultado['itens'] as &$item) {
            $item['fotos'] = $fotos[(int) $item['id']] ?? [];
        }
        unset($item);

        return $resultado;
    }

    /**
     * Pontos do mapa (todos os status; o frontend diferencia os que não contabilizam).
     *
     * @param FiltroRegistro $filtro
     * @return list<array<string, mixed>>
     */
    public function listarParaMapa(FiltroRegistro $filtro): array
    {
        return $this->registroRepository->listarParaMapa($filtro);
    }

    /**
     * Detalhe completo: dados, fotos, avaliação de saúde e histórico.
     *
     * @param int $id
     * @return array<string, mixed>
     * @throws NaoEncontradoException
     */
    public function detalhar(int $id): array
    {
        $registro = $this->registroRepository->buscarDetalhe($id) ?? throw new NaoEncontradoException('Registro não encontrado.');

        unset($registro['ultima_foto_numero']);
        $registro['fotos'] = $this->fotoService->listarDoRegistro($id);
        $registro['avaliacao'] = $this->avaliacaoRepository->buscarPorRegistro($id);
        $registro['historico'] = $this->historicoRepository->listarPorRegistro($id);

        return $registro;
    }

    /**
     * Edita os dados básicos. Protocolo e origem nunca mudam (RN07).
     * Se a localização mudar e o bairro não for informado, o bairro é
     * recalculado (RN09).
     *
     * @param int                  $id
     * @param array<string, mixed> $dados
     * @return array<string, mixed> Registro atualizado.
     * @throws NaoEncontradoException
     */
    public function atualizar(int $id, array $dados): array
    {
        $atual = $this->buscar($id);
        $v = new Validator($dados);
        $valores = $this->validarCampos($v);

        $bairroInformado = array_key_exists('bairro_id', $dados);
        $bairroId = $bairroInformado ? $v->inteiro('bairro_id', false, 1) : $atual->bairroId;
        if ($bairroId !== null && !$this->bairroRepository->existe($bairroId)) {
            $v->adicionarErro('bairro_id', 'Bairro inexistente.');
        }
        $v->lancarSeHouverErros();

        $mudouLocal = $valores['latitude'] !== $atual->latitude || $valores['longitude'] !== $atual->longitude;
        if ($mudouLocal && !$bairroInformado) {
            $bairroId = $this->geoService->identificarBairro($valores['latitude'], $valores['longitude'])['id'] ?? null;
        }

        $this->registroRepository->atualizarDados($id, $valores + ['bairro_id' => $bairroId]);

        return $this->detalhar($id);
    }

    /**
     * Muda o status e grava o histórico.
     *
     * Aplica RN01: validado_em é preenchido apenas na primeira vez em que o
     * registro passa para um status que contabiliza nas estatísticas.
     *
     * @param int         $id
     * @param int         $statusId
     * @param string|null $observacao
     * @param Usuario     $usuario
     * @return array<string, mixed> Registro atualizado.
     * @throws NaoEncontradoException
     * @throws ValidacaoException
     */
    public function alterarStatus(int $id, int $statusId, ?string $observacao, Usuario $usuario): array
    {
        $registro = $this->buscar($id);
        $novo = $this->statusRepository->buscarPorId($statusId);

        if ($novo === null || !$novo->ativo) {
            throw new ValidacaoException(['status_id' => 'Escolha um status ativo.']);
        }
        if ($novo->id === $registro->statusId) {
            throw new ValidacaoException(['status_id' => 'O registro já está neste status.']);
        }

        $this->database->transacao(function () use ($registro, $novo, $observacao, $usuario): void {
            $this->registroRepository->atualizarStatus(
                $registro->id,
                $novo->id,
                $novo->contabilizaEstatistica ? DataHora::agora() : null
            );
            $this->historicoRepository->inserir($registro->id, $registro->statusId, $novo->id, $usuario->id, $observacao);
        });

        return $this->detalhar($id);
    }

    /**
     * Valida o registro automaticamente se ele ainda estiver "Pendente".
     * Usado quando o profissional de saúde salva a avaliação.
     *
     * @param int     $id
     * @param Usuario $usuario
     * @param string  $observacao
     */
    public function validarSePendente(int $id, Usuario $usuario, string $observacao): void
    {
        $registro = $this->buscar($id);
        $pendente = $this->statusRepository->buscarPorChave(StatusSistema::Pendente);
        if ($registro->statusId !== $pendente->id) {
            return;
        }

        $validado = $this->statusRepository->buscarPorChave(StatusSistema::Validado);
        $this->database->transacao(function () use ($registro, $validado, $usuario, $observacao): void {
            $this->registroRepository->atualizarStatus($registro->id, $validado->id, DataHora::agora());
            $this->historicoRepository->inserir($registro->id, $registro->statusId, $validado->id, $usuario->id, $observacao);
        });
    }

    /**
     * Vincula o registro a um animal ou desfaz o vínculo (RN05).
     *
     * @param int      $id
     * @param int|null $animalId
     * @return array<string, mixed>
     * @throws NaoEncontradoException
     * @throws ValidacaoException
     */
    public function vincularAnimal(int $id, ?int $animalId): array
    {
        $this->buscar($id);
        if ($animalId !== null && $this->animalRepository->buscarPorId($animalId) === null) {
            throw new ValidacaoException(['animal_id' => 'Animal não encontrado.']);
        }

        $this->registroRepository->atualizarAnimal($id, $animalId);

        return $this->detalhar($id);
    }

    /**
     * Acrescenta fotos a um registro existente (próximos números).
     *
     * @param int $id
     * @param list<array{nome: string, tmp: string, erro: int, tamanho: int}> $arquivos
     * @return list<array{id: int, numero: int, nome_arquivo: string}> Todas as fotos do registro.
     * @throws NaoEncontradoException
     */
    public function adicionarFotos(int $id, array $arquivos): array
    {
        $registro = $this->buscar($id);
        if ($arquivos === []) {
            throw new ValidacaoException(['fotos' => 'Escolha ao menos uma foto.']);
        }
        $this->fotoService->validarArquivos($arquivos, Config::obter('fotos.max_por_registro'));

        $gravados = [];
        try {
            $this->database->transacao(function () use ($registro, $arquivos, &$gravados): void {
                $this->fotoService->salvar($registro->id, $registro->protocolo, $arquivos, $gravados);
            });
        } catch (Throwable $erro) {
            $this->fotoService->removerArquivos($gravados);
            throw $erro;
        }

        return $this->fotoService->listarDoRegistro($id);
    }

    /**
     * Exclui o registro e os arquivos das fotos. No uso normal, prefira o
     * status "Rejeitado".
     *
     * @param int $id
     * @throws NaoEncontradoException
     */
    public function excluir(int $id): void
    {
        $this->buscar($id);
        $arquivos = $this->fotoService->caminhosDoRegistro($id);

        $this->registroRepository->excluir($id);
        $this->fotoService->removerArquivos($arquivos);
    }

    /**
     * Fluxo comum de criação, em uma única transação:
     * registro → protocolo → histórico → alerta (se agressão) → fotos.
     *
     * As fotos ficam por último para minimizar arquivos a limpar em caso de
     * erro; se algo falhar, a transação é desfeita e os arquivos apagados.
     *
     * @param array<string, mixed> $dados
     * @param list<array{nome: string, tmp: string, erro: int, tamanho: int}> $arquivos
     * @param OrigemRegistro       $origem
     * @param Usuario|null         $usuario
     * @param int                  $limiteFotos
     * @return array{id: int, protocolo: string}
     */
    private function criar(array $dados, array $arquivos, OrigemRegistro $origem, ?Usuario $usuario, int $limiteFotos): array
    {
        $v = new Validator($dados);
        $valores = $this->validarCampos($v);
        $v->lancarSeHouverErros();
        $this->fotoService->validarArquivos($arquivos, $limiteFotos);

        $status = $this->statusRepository->buscarPorChave(
            $origem === OrigemRegistro::Publico ? StatusSistema::Pendente : StatusSistema::Validado
        );
        $bairro = $this->geoService->identificarBairro($valores['latitude'], $valores['longitude']);

        $gravados = [];
        try {
            return $this->database->transacao(function () use ($valores, $arquivos, $origem, $usuario, $status, $bairro, &$gravados): array {
                $id = $this->registroRepository->inserir($valores + [
                    'origem'        => $origem->value,
                    'bairro_id'     => $bairro['id'] ?? null,
                    'status_id'     => $status->id,
                    'criado_por_id' => $usuario?->id,
                    'validado_em'   => $status->contabilizaEstatistica ? DataHora::agora() : null,
                ]);

                $protocolo = $this->protocoloService->gerar($id);
                $this->registroRepository->atualizarProtocolo($id, $protocolo);
                $this->historicoRepository->inserir($id, null, $status->id, $usuario?->id, 'Registro criado');

                if ($valores['tipo'] === TipoRegistro::Agressao->value) {
                    $this->alertaService->criarAlertaDeAgressao($id, $protocolo, $bairro['nome'] ?? null);
                }

                $this->fotoService->salvar($id, $protocolo, $arquivos, $gravados);

                return ['id' => $id, 'protocolo' => $protocolo];
            });
        } catch (Throwable $erro) {
            $this->fotoService->removerArquivos($gravados);
            throw $erro;
        }
    }

    /**
     * Valida os campos do formulário. Os erros ficam no
     * validador; quem chama decide quando lançá-los.
     *
     * Aplica RN06: só estes campos são aceitos; qualquer outro é ignorado.
     *
     * @param Validator $v
     * @return array<string, mixed> Colunas prontas para o banco.
     */
    private function validarCampos(Validator $v): array
    {
        $limites = Config::obter('formulario_publico');

        $tipo = $v->enum('tipo', TipoRegistro::class, true, 'Escolha o tipo de registro.');
        $latitude = $v->decimal('latitude', false);
        $longitude = $v->decimal('longitude', false);
        $this->geoService->validarNoMunicipio($latitude, $longitude, $v);
        $dataHora = $v->dataHora('data_hora_ocorrencia', true);
        $porte = $v->enum('porte', Porte::class, true, 'Escolha o porte do animal.');
        $agressivo = $v->booleano('agressivo', true, 'Informe se o animal estava agressivo.');
        $condicao = $v->enum('condicao', Condicao::class, true, 'Escolha a condição aparente.');
        $emGrupo = $v->booleano('em_grupo', true, 'Informe se o animal estava em grupo.');
        $quantidade = $v->inteiro('quantidade_caes', false, 1, $limites['quantidade_caes_max'], 'Informe uma quantidade entre 1 e ' . $limites['quantidade_caes_max'] . '.');
        $referencia = $v->texto('referencia', false, $limites['referencia_max_caracteres']);

        if ($dataHora !== null) {
            $this->validarPeriodoDaOcorrencia($dataHora, $v);
        }

        return [
            'tipo'                 => $tipo?->value,
            'latitude'             => $latitude,
            'longitude'            => $longitude,
            'data_hora_ocorrencia' => $dataHora?->format(DataHora::FORMATO_BANCO),
            'porte'                => $porte?->value,
            'agressivo'            => $agressivo,
            'condicao'             => $condicao?->value,
            'em_grupo'             => $emGrupo,
            // A quantidade só faz sentido quando o cão estava em grupo.
            'quantidade_caes'      => $emGrupo ? $quantidade : null,
            'referencia'           => $referencia,
        ];
    }

    /**
     * A ocorrência não pode estar no futuro (com pequena tolerância de relógio)
     * nem ter mais de um ano.
     *
     * @param DateTimeImmutable $dataHora
     * @param Validator         $v
     */
    private function validarPeriodoDaOcorrencia(DateTimeImmutable $dataHora, Validator $v): void
    {
        $limites = Config::obter('formulario_publico');
        $agora = new DateTimeImmutable();

        if ($dataHora > $agora->add(new DateInterval('PT' . $limites['tolerancia_futuro_segundos'] . 'S'))) {
            $v->adicionarErro('data_hora_ocorrencia', 'A data e o horário não podem estar no futuro.');
        }
        if ($dataHora < $agora->sub(new DateInterval('P' . $limites['idade_maxima_dias'] . 'D'))) {
            $v->adicionarErro('data_hora_ocorrencia', 'A ocorrência tem mais de um ano; procure a Vigilância Sanitária.');
        }
    }

    /**
     * Honeypot preenchido ou formulário enviado rápido demais indicam robô.
     *
     * @param array<string, mixed> $dados
     * @return bool
     */
    private function pareceRobo(array $dados): bool
    {
        $honeypotPreenchido = trim((string) ($dados['site'] ?? '')) !== '';
        $tempoGasto = (int) ($dados['preenchido_em_ms'] ?? 0);

        return $honeypotPreenchido || $tempoGasto < Config::obter('formulario_publico.tempo_minimo_ms');
    }

    /**
     * @param int $id
     * @return Registro
     * @throws NaoEncontradoException
     */
    private function buscar(int $id): Registro
    {
        return $this->registroRepository->buscarPorId($id) ?? throw new NaoEncontradoException('Registro não encontrado.');
    }
}
