<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DataHora;
use App\Core\Exceptions\ValidacaoException;
use App\Enums\Condicao;
use App\Enums\OrigemRegistro;
use App\Enums\Porte;
use App\Enums\SituacaoProcedimento;
use App\Enums\TipoLesao;
use App\Enums\TipoRegistro;
use App\Models\FiltroRegistro;
use App\Models\Status;
use App\Models\Usuario;
use App\Repositories\BairroRepository;
use App\Repositories\RelatorioRepository;
use App\Repositories\StatusRepository;
use DateTimeImmutable;

/**
 * Relatório manual com campos escolhidos por checkbox (RN12).
 *
 * Não há relatório automático. Por RN01, só entram registros cujo status
 * contabiliza nas estatísticas.
 */
final class RelatorioService
{
    private const FORMATO_TEXTO = 'texto';
    private const FORMATO_SIM_NAO = 'sim_nao';
    private const FORMATO_DATA_HORA = 'data_hora';
    private const FORMATO_LESOES = 'lesoes';

    /**
     * Lista branca de campos: chave => [grupo, rótulo, formato].
     * O formato é uma das constantes FORMATO_* ou a classe de um enum.
     */
    private const CAMPOS = [
        'protocolo'             => ['Registro', 'Protocolo', self::FORMATO_TEXTO],
        'tipo'                  => ['Registro', 'Tipo', TipoRegistro::class],
        'origem'                => ['Registro', 'Origem', OrigemRegistro::class],
        'data_hora_ocorrencia'  => ['Registro', 'Data/hora da ocorrência', self::FORMATO_DATA_HORA],
        'criado_em'             => ['Registro', 'Data/hora do registro', self::FORMATO_DATA_HORA],
        'latitude'              => ['Registro', 'Latitude', self::FORMATO_TEXTO],
        'longitude'             => ['Registro', 'Longitude', self::FORMATO_TEXTO],
        'bairro'                => ['Registro', 'Bairro', self::FORMATO_TEXTO],
        'porte'                 => ['Registro', 'Porte', Porte::class],
        'agressivo'             => ['Registro', 'Agressivo', self::FORMATO_SIM_NAO],
        'condicao'              => ['Registro', 'Condição aparente', Condicao::class],
        'em_grupo'              => ['Registro', 'Em grupo', self::FORMATO_SIM_NAO],
        'quantidade_caes'       => ['Registro', 'Quantidade de cães', self::FORMATO_TEXTO],
        'referencia'            => ['Registro', 'Ponto de referência', self::FORMATO_TEXTO],
        'status'                => ['Registro', 'Status', self::FORMATO_TEXTO],
        'validado_em'           => ['Registro', 'Validado em', self::FORMATO_DATA_HORA],
        'quantidade_fotos'      => ['Registro', 'Quantidade de fotos', self::FORMATO_TEXTO],
        'ja_houve_ataque'       => ['Avaliação de saúde', 'Já houve ataque', self::FORMATO_SIM_NAO],
        'lesoes'                => ['Avaliação de saúde', 'Lesões', self::FORMATO_LESOES],
        'avaliacao_vacinado'    => ['Avaliação de saúde', 'Vacinado (na avaliação)', SituacaoProcedimento::class],
        'avaliacao_castrado'    => ['Avaliação de saúde', 'Castrado (na avaliação)', SituacaoProcedimento::class],
        'avaliacao_observacoes' => ['Avaliação de saúde', 'Observações da saúde', self::FORMATO_TEXTO],
        'profissional'          => ['Avaliação de saúde', 'Profissional', self::FORMATO_TEXTO],
        'animal_id'             => ['Animal vinculado', 'Código do animal', self::FORMATO_TEXTO],
        'animal_apelido'        => ['Animal vinculado', 'Apelido do animal', self::FORMATO_TEXTO],
        'animal_vacinado'       => ['Animal vinculado', 'Animal vacinado', SituacaoProcedimento::class],
        'animal_castrado'       => ['Animal vinculado', 'Animal castrado', SituacaoProcedimento::class],
        'animal_recolhido'      => ['Animal vinculado', 'Animal recolhido', SituacaoProcedimento::class],
        'matilha'               => ['Animal vinculado', 'Matilha', self::FORMATO_TEXTO],
    ];

    /**
     * @param RelatorioRepository $relatorioRepository
     * @param StatusRepository    $statusRepository
     * @param BairroRepository    $bairroRepository
     */
    public function __construct(
        private readonly RelatorioRepository $relatorioRepository,
        private readonly StatusRepository $statusRepository,
        private readonly BairroRepository $bairroRepository
    ) {
    }

    /**
     * Campos disponíveis para os checkboxes, agrupados.
     *
     * @return list<array{grupo: string, campos: list<array{chave: string, rotulo: string}>}>
     */
    public function campos(): array
    {
        $grupos = [];
        foreach (self::CAMPOS as $chave => [$grupo, $rotulo]) {
            $grupos[$grupo][] = ['chave' => $chave, 'rotulo' => $rotulo];
        }

        return array_map(
            static fn (string $grupo, array $campos): array => ['grupo' => $grupo, 'campos' => $campos],
            array_keys($grupos),
            $grupos
        );
    }

    /**
     * Gera o relatório.
     *
     * @param FiltroRegistro $filtro
     * @param list<mixed>    $campos  Chaves escolhidas (validadas contra a lista branca).
     * @param Usuario        $usuario Quem gerou (vai no cabeçalho).
     * @return array{cabecalho: array<string, mixed>, colunas: list<array{chave: string, rotulo: string}>, linhas: list<list<string>>, graficos: list<array{titulo: string, itens: list<array{rotulo: string, total: int}>}>}
     * @throws ValidacaoException
     */
    public function gerar(FiltroRegistro $filtro, array $campos, Usuario $usuario): array
    {
        $campos = $this->validarCampos($campos);
        $linhas = $this->relatorioRepository->buscarLinhas($filtro->apenasContabilizados());

        $nomesStatus = [];
        foreach ($this->statusRepository->listar() as $status) {
            /** @var Status $status */
            $nomesStatus[$status->id] = $status->nome;
        }
        $nomesBairros = array_column($this->bairroRepository->listarNomes(), 'nome', 'id');

        return [
            'cabecalho' => [
                'titulo'     => 'Relatório de registros - Vigiraiva',
                'filtros'    => $filtro->descrever($nomesStatus, $nomesBairros),
                'total'      => count($linhas),
                'gerado_em'  => DataHora::agora(),
                'gerado_por' => $usuario->nome,
                'observacao' => 'Inclui apenas registros com status que contabiliza nas estatísticas.',
            ],
            'colunas'  => array_map(static fn (string $chave): array => ['chave' => $chave, 'rotulo' => self::CAMPOS[$chave][1]], $campos),
            'linhas'   => array_map(fn (array $linha): array => $this->formatarLinha($linha, $campos), $linhas),
            'graficos' => $this->graficos($linhas),
        ];
    }

    /**
     * Contagens para os gráficos do relatório: bairro, tipo de ocorrência,
     * porte e status. Independem dos campos marcados.
     *
     * @param list<array<string, mixed>> $linhas Linhas cruas do repositório.
     * @return list<array{titulo: string, itens: list<array{rotulo: string, total: int}>}>
     */
    private function graficos(array $linhas): array
    {
        $contar = static function (callable $rotulo) use ($linhas): array {
            $totais = [];
            foreach ($linhas as $linha) {
                $chave = $rotulo($linha);
                $totais[$chave] = ($totais[$chave] ?? 0) + 1;
            }
            arsort($totais);

            return array_map(
                static fn (string|int $chave, int $total): array => ['rotulo' => (string) $chave, 'total' => $total],
                array_keys($totais),
                $totais
            );
        };
        $naoInformado = static fn (string $texto): string => $texto === '' ? 'Não informado' : $texto;

        return [
            ['titulo' => 'Por bairro', 'itens' => $contar(static fn (array $l): string => $naoInformado((string) ($l['bairro'] ?? '')))],
            ['titulo' => 'Por tipo de ocorrência', 'itens' => $contar(static fn (array $l): string => $naoInformado(TipoRegistro::rotuloDe($l['tipo'] ?? null)))],
            ['titulo' => 'Por porte', 'itens' => $contar(static fn (array $l): string => $naoInformado(Porte::rotuloDe($l['porte'] ?? null)))],
            ['titulo' => 'Por status', 'itens' => $contar(static fn (array $l): string => $naoInformado((string) ($l['status'] ?? '')))],
        ];
    }

    /**
     * @param list<mixed> $campos
     * @return list<string>
     * @throws ValidacaoException
     */
    private function validarCampos(array $campos): array
    {
        $validos = array_values(array_filter(
            array_unique($campos),
            static fn ($campo): bool => is_string($campo) && isset(self::CAMPOS[$campo])
        ));

        if ($validos === [] || count($validos) !== count(array_unique($campos))) {
            throw new ValidacaoException(['campos' => 'Marque ao menos uma informação válida para o relatório.']);
        }

        // Mantém a ordem da lista branca, para colunas sempre na mesma sequência.
        return array_values(array_intersect(array_keys(self::CAMPOS), $validos));
    }

    /**
     * @param array<string, mixed> $linha
     * @param list<string>         $campos
     * @return list<string>
     */
    private function formatarLinha(array $linha, array $campos): array
    {
        return array_map(fn (string $campo): string => $this->formatar($linha[$campo] ?? null, self::CAMPOS[$campo][2]), $campos);
    }

    /**
     * @param mixed  $valor
     * @param string $formato
     * @return string
     */
    private function formatar(mixed $valor, string $formato): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }

        return match ($formato) {
            self::FORMATO_TEXTO     => (string) $valor,
            self::FORMATO_SIM_NAO   => (int) $valor === 1 ? 'Sim' : 'Não',
            self::FORMATO_DATA_HORA => (new DateTimeImmutable((string) $valor))->format('d/m/Y H:i'),
            self::FORMATO_LESOES    => implode(', ', array_map(
                static fn (string $lesao): string => TipoLesao::rotuloDe($lesao),
                explode(',', (string) $valor)
            )),
            default                 => $formato::rotuloDe((string) $valor),
        };
    }
}
