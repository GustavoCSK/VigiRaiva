<?php
declare(strict_types=1);
namespace VigiRaiva\Services;

use PDO;
use VigiRaiva\Support\{ApiError, SimplePdf};

final class ReportService
{
    public function __construct(private PDO $db, private StaffService $staff, private ?string $backendRoot = null)
    {
        $this->backendRoot ??= dirname(__DIR__, 2);
    }

    /**
     * Catálogo de seleção de exportação (ALT-05). IDs estáveis; toda seleção
     * é opt-in (P-04: nenhum item marcado por padrão).
     *
     * @return list<array{id:string,label:string,default:bool,permission?:string}>
     */
    public static function catalogo(): array
    {
        return [
            ['id' => 'resumo', 'label' => 'Resumo do período', 'default' => false],
            ['id' => 'campos_basicos', 'label' => 'Campos básicos', 'default' => false],
            ['id' => 'mapa', 'label' => 'Mapa de ocorrências', 'default' => false],
            ['id' => 'fotos', 'label' => 'Fotos', 'default' => false],
            ['id' => 'dados_pessoais', 'label' => 'Dados pessoais (contato)', 'default' => false, 'permission' => 'dados_pessoais_exportar'],
        ];
    }

    /**
     * Valida e normaliza o corpo da requisição de exportação (ALT-05).
     *
     * - `selecao` deve conter apenas IDs do catálogo (caso contrário 422).
     * - `campos` só é aceito quando `campos_basicos` está selecionado (422 caso contrário).
     * - Mapeia IDs para as flags de geração usadas por `generate()`.
     *
     * @return array{selecao:list<string>,filtros:array,campos?:array,incluir_fotos?:bool,incluir_mapa?:bool,incluir_dados_pessoais?:bool}
     */
    public static function selecao(array $request): array
    {
        $selecao = $request['selecao'] ?? [];
        if (!is_array($selecao) || !array_is_list($selecao) || $selecao === []) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Seleção inválida', ['selecao' => 'Informe uma lista de IDs']);
        }
        $known = array_column(self::catalogo(), 'id');
        $invalidos = array_values(array_filter($selecao, static fn($id) => !is_string($id) || !in_array($id, $known, true)));
        if ($invalidos) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Seleção contém IDs não reconhecidos', ['selecao' => 'Use apenas IDs do catálogo: ' . implode(', ', $known)]);
        }

        if (count($selecao) !== count(array_unique($selecao))) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Seleção contém itens repetidos');
        }
        $normalized = ['selecao' => $selecao, 'filtros' => $request['filtros'] ?? []];

        // `campos` só faz sentido quando `campos_basicos` está selecionado.
        if (isset($request['campos']) && !in_array('campos_basicos', $selecao, true)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'campos só é permitido quando campos_basicos está selecionado', ['campos' => 'Remova campos ou selecione campos_basicos']);
        }

        if (array_key_exists('campos', $request)) {
            $normalized['campos'] = $request['campos'];
        }
        if (in_array('campos_basicos', $selecao, true)) {
            $allowedFields = ['protocolo', 'tipo', 'data', 'local', 'andamento', 'caracteristicas', 'animal'];
            $fields = $request['campos'] ?? null;
            if (!is_array($fields) || !array_is_list($fields) || $fields === [] || count(array_filter($fields, 'is_string')) !== count($fields)
                || array_diff($fields, $allowedFields) || count($fields) !== count(array_unique($fields))) {
                throw new ApiError(422, 'VALIDATION_ERROR', 'Selecione campos válidos para os registros', ['campos' => 'Escolha ao menos um campo permitido']);
            }
        }
        $flags = [];
        foreach ($selecao as $id) {
            match ($id) {
                'fotos' => $flags['incluir_fotos'] = true,
                'mapa' => $flags['incluir_mapa'] = true,
                'dados_pessoais' => $flags['incluir_dados_pessoais'] = true,
                'campos_basicos' => $flags['campos_basicos'] = true,
                default => null,
            };
        }
        $normalized = array_merge($normalized, $flags);
        return $normalized;
    }

    public function generate(array $request, ?int $user = null): string
    {
        if (array_key_exists('selecao', $request)) {
            $request = self::selecao($request);
        }
        $filters = $request['filtros'] ?? [];
        if (!is_array($filters)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Filtros inválidos');
        }
        $allowed = ['protocolo', 'tipo', 'data', 'local', 'andamento', 'caracteristicas', 'animal'];
        $isSelection = array_key_exists('selecao', $request);
        $withBasic = $isSelection ? in_array('campos_basicos', $request['selecao'], true) : true;
        $fields = $withBasic ? ($request['campos'] ?? ($isSelection ? $allowed : ['protocolo', 'tipo', 'data', 'andamento', 'animal'])) : [];
        if (!is_array($fields) || array_diff($fields, $allowed)) {
            throw new ApiError(422, 'VALIDATION_ERROR', 'Campos inválidos');
        }
        // Todas as flags de conteúdo derivam exclusivamente das opções
        // normalizadas por `selecao()`, que por sua vez só emite flags para
        // IDs válidos do catálogo (opt-in). Chamadores legados (sem `selecao`)
        // continuam passando `incluir_fotos`/`incluir_mapa`/`incluir_dados_pessoais`
        // direto no request.
        $withPhotos = ($request['incluir_fotos'] ?? false) === true;
        $withMap = ($request['incluir_mapa'] ?? false) === true;
        $withPersonal = ($request['incluir_dados_pessoais'] ?? false) === true;
        if ($withPersonal && ($user === null || !$this->staff->userCanExportPersonal($user))) {
            throw new ApiError(403, 'FORBIDDEN', 'Sem permissão para exportar dados pessoais', ['dados_pessoais' => 'É necessário a permissão dados_pessoais_exportar']);
        }
        $withSummary = $isSelection && in_array('resumo', $request['selecao'], true);
        if ($isSelection) {
            $zone = new \DateTimeZone('-03:00');
            $today = new \DateTimeImmutable('now', $zone);
            $filters['inicio'] ??= $today->modify('first day of this month')->format('Y-m-d');
            $filters['fim'] ??= $today->modify('last day of this month')->format('Y-m-d');
        }
        $this->db->beginTransaction();
        try {
            $filter = $this->staff->filters($filters);
            $from = ' FROM ocorrencias o JOIN animais a ON a.id=o.animal_id' . $filter['sql'];
            $stmt = $this->db->prepare('SELECT COUNT(*)' . $from);
            $stmt->execute($filter['params']);
            if ((int) $stmt->fetchColumn() > self::limit('REPORT_MAX_OCCURRENCES', 500, 100000)) {
                throw new ApiError(422, 'REPORT_TOO_LARGE', 'Muitas ocorrências; refine os filtros', ['filtros' => 'Reduza o conjunto de ocorrências']);
            }
            $photos = [];
            if ($withPhotos) {
                $photoFrom = ' FROM fotos f JOIN ocorrencias o ON o.id=f.ocorrencia_id JOIN animais a ON a.id=o.animal_id' . $filter['sql'];
                $stmt = $this->db->prepare('SELECT COUNT(*)' . $photoFrom);
                $stmt->execute($filter['params']);
                if ((int) $stmt->fetchColumn() > self::limit('REPORT_MAX_PHOTOS', 50, 10000)) {
                    throw new ApiError(422, 'REPORT_TOO_LARGE', 'Muitas fotos; refine os filtros', ['filtros' => 'Reduza o conjunto de fotos']);
                }
                $stmt = $this->db->prepare('SELECT f.ocorrencia_id,f.caminho' . $photoFrom . ' ORDER BY o.id,f.sequencia');
                $stmt->execute($filter['params']);
                $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $bytes = 0;
                $pixels = 0;
                foreach ($photos as $photo) {
                    $path = $this->photoPath($photo['caminho']);
                    $size = @filesize($path);
                    $dimensions = @getimagesize($path);
                    if ($size === false || !$dimensions) {
                        throw new ApiError(503, 'IMAGE_UNAVAILABLE', 'Foto do relatório indisponível');
                    }
                    $bytes += $size;
                    $pixels += $dimensions[0] * $dimensions[1];
                    if ($bytes > self::limit('REPORT_MAX_PHOTO_BYTES', 16777216, 1073741824) || $pixels > self::limit('REPORT_MAX_PHOTO_PIXELS', 8000000, 100000000)) {
                        throw new ApiError(422, 'REPORT_TOO_LARGE', 'Fotos excedem o volume permitido; refine os filtros', ['filtros' => 'Reduza o conjunto de fotos']);
                    }
                }
            }
            $stmt = $this->db->prepare('SELECT o.*,a.codigo animal_codigo' . $from . ' ORDER BY o.id');
            $stmt->execute($filter['params']);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $summary = ($withSummary || $withMap) ? (new AnalyticsService($this->db, $this->staff))->summary($filters) : null;
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        $pdf = new SimplePdf();
        $pdf->page();
        $pdf->text(40, 790, 'VigiRaiva - Canoinhas, SC', 17);
        $zone = new \DateTimeZone('-03:00');
        $pdf->text(40, 767, 'Gerado em ' . (new \DateTimeImmutable('now', $zone))->format('Y-m-d H:i') . ' GMT-3', 10);
        $pdf->text(40, 749, 'Periodo: ' . ($filters['inicio'] ?? 'todos') . ' a ' . ($filters['fim'] ?? 'todos') . ' (GMT-3)', 9);
        $pdf->text(40, 731, 'Filtros: ' . substr(json_encode((object) $filters, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 0, 100), 9);
        $y = 706;
        if (!$isSelection) {
            $pdf->text(40, $y, 'Total: ' . count($rows), 11);
            $y -= 20;
        }
        if ($withSummary) {
            $pdf->text(40, $y, 'Resumo do periodo', 14);
            $pdf->text(40, $y - 20, 'Total: ' . $summary['geral']['total'] . ' | Pendentes: ' . $summary['geral']['pendentes'] . ' | Concluidos: ' . $summary['geral']['concluidos'], 11);
            $y = $this->summaryCharts($pdf, $summary, $y - 43);
        }
        if ($withBasic || $withPersonal) {
            if ($y < 90) {
                $pdf->page();
                $y = 790;
            }
            $pdf->text(40, $y, $withBasic ? 'Registros detalhados' : 'Dados pessoais', 13);
            $y -= 20;
        }
        foreach (($withBasic || $withPersonal ? $rows : []) as $row) {
            if ($y < 65) {
                $pdf->page();
                $y = 790;
            }
            $parts = [];
            if (in_array('protocolo', $fields, true)) {
                $parts[] = $row['protocolo'];
            }
            if (in_array('tipo', $fields, true)) {
                $parts[] = $row['categoria'] . ($row['contato'] ? '/' . $row['contato'] : '');
            }
            if (in_array('data', $fields, true)) {
                $parts[] = (new \DateTimeImmutable($row['enviada_em'], new \DateTimeZone('UTC')))->setTimezone($zone)->format('Y-m-d');
            }
            if (in_array('andamento', $fields, true)) {
                $parts[] = $row['andamento'];
            }
            if (in_array('animal', $fields, true)) {
                $parts[] = $row['animal_codigo'];
            }
            if ($parts !== []) {
                $pdf->text(40, $y, substr(implode(' | ', $parts), 0, 105), 9);
                $y -= 14;
            }
            $detail = [];
            if (in_array('local', $fields, true)) {
                $detail[] = 'Local: ' . $row['latitude'] . ', ' . $row['longitude'];
            }
            if (in_array('caracteristicas', $fields, true)) {
                $detail[] = 'Porte: ' . $row['porte'] . '; agressivo: ' . ($row['agressivo'] ? 'sim' : 'nao') . '; saude: ' . $row['saude'];
            }
            if ($withPersonal && $row['categoria'] === 'ataque') {
                $detail[] = 'Contato: ' . ($row['nome'] ?: '-') . ' / ' . ($row['telefone'] ?: '-') . ' / ' . ($row['cpf'] ?: '-');
            }
            foreach ($detail as $line) {
                $pdf->text(55, $y, substr($line, 0, 110), 8);
                $y -= 12;
            }
            $y -= 5;
        }
        if ($withMap) {
            $this->territorialMap($pdf, $summary['territorial']);
        }
        if ($withPhotos) {
            foreach ($photos as $photo) {
                $path = $this->photoPath($photo['caminho']);
                $pdf->page();
                $pdf->text(40, 790, 'Foto selecionada', 14);
                $size = getimagesize($path);
                $ratio = min(510 / $size[0], 680 / $size[1]);
                $width = $size[0] * $ratio;
                $height = $size[1] * $ratio;
                $pdf->image(40, 770 - $height, $width, $height, $path);
            }
        }
        $output = $pdf->output();
        if ($user !== null) {
            $this->db->prepare('INSERT INTO exportacoes (autor_id,data,incluir_dados_pessoais,total_ocorrencias,filtros_sha256) VALUES (?,?,?,?,?)')
                ->execute([$user, \VigiRaiva\Support\Clock::now(), $withPersonal ? 1 : 0, count($rows), hash('sha256', json_encode($filters, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR))]);
        }
        return $output;
    }

    private function summaryCharts(SimplePdf $pdf, array $summary, float $y): float
    {
        $pdf->text(40, $y, 'Evolucao mensal', 11);
        $y -= 18;
        $series = [
            'registradas' => ['Registros', [0.18, 0.45, 0.70]],
            'ataques' => ['Ataques', [0.84, 0.26, 0.20]],
            'avistamentos' => ['Avistamentos', [0.30, 0.64, 0.36]],
            'fechadas' => ['Fechamentos', [0.56, 0.35, 0.68]],
        ];
        $maximum = 1;
        foreach ($summary['temporal'] as $item) {
            foreach ($series as $key => $_) {
                $maximum = max($maximum, (int) ($item[$key] ?? 0));
            }
        }
        foreach ($summary['temporal'] as $item) {
            if ($y < 135) {
                $pdf->page();
                $y = 790;
            }
            $pdf->text(40, $y, $item['mes'], 9);
            $y -= 12;
            foreach ($series as $key => [$label, $color]) {
                $pdf->text(52, $y, $label, 7);
                $value = (int) ($item[$key] ?? 0);
                $pdf->rectangle(145, $y - 1, 225 * $value / $maximum, 6, ...$color);
                $pdf->text(380, $y, (string) $value, 7);
                $y -= 10;
            }
            $y -= 5;
        }
        $groups = [
            ['Categoria', $summary['classificacao']['por_categoria'], 'categoria'],
            ['Contato em ataques', $summary['classificacao']['contatos_ataque'], 'contato'],
            ['Porte', $summary['classificacao']['por_porte'], 'valor'],
            ['Saude', $summary['classificacao']['por_saude'], 'valor'],
            ['Agressividade', $summary['classificacao']['por_agressividade'], 'valor'],
            ['Agrupamento', $summary['classificacao']['por_agrupamento'], 'valor'],
            ['Status', $summary['classificacao']['por_status'], 'valor'],
            ['Animais (top 10)', $summary['animais'], 'codigo'],
        ];
        foreach ($groups as [$title, $items, $labelKey]) {
            if ($y < 100) { $pdf->page(); $y = 790; }
            $pdf->text(40, $y, $title, 11);
            $y -= 16;
            if ($items === []) {
                $pdf->text(52, $y, 'Sem dados.', 9);
                $y -= 15;
                continue;
            }
            foreach ($items as $item) {
                if ($y < 75) { $pdf->page(); $y = 790; }
                $pdf->text(52, $y, (string) $item[$labelKey], 9);
                $pdf->rectangle(190, $y - 1, 190 * $item['total'] / max(1, $summary['geral']['total']), 7, 0.18, 0.45, 0.70);
                $pdf->text(390, $y, (string) $item['total'], 9);
                $y -= 14;
            }
            $y -= 8;
        }
        if ($y < 75) { $pdf->page(); $y = 790; }
        $pdf->text(40, $y, 'Animais distintos: ' . $summary['animais_total_distintos'], 10);
        return $y - 22;
    }

    /** Shade CigaGEO neighborhoods from the same filtered aggregate as GET /api/resumo. */
    private function territorialMap(SimplePdf $pdf, array $territorial): void
    {
        $pdf->page();
        $pdf->text(40, 790, 'Mapa de calor - Canoinhas', 15);
        $directory = $this->backendRoot . '/database/boundaries';
        $municipal = json_decode(file_get_contents($directory . '/canoinhas-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
        $bairros = json_decode(file_get_contents($directory . '/bairros-ciga.geojson'), true, 512, JSON_THROW_ON_ERROR);
        $ring = $municipal['geometry']['coordinates'][0];
        $xs = array_column($ring, 0);
        $ys = array_column($ring, 1);
        $minLon = min($xs); $maxLon = max($xs); $minLat = min($ys); $maxLat = max($ys);
        $scale = min(450 / ($maxLon - $minLon), 570 / ($maxLat - $minLat));
        $project = static fn(array $point): array => [70 + ($point[0] - $minLon) * $scale, 150 + ($point[1] - $minLat) * $scale];
        $weights = [];
        $unlocated = 0;
        foreach ($territorial['celulas'] as $cell) {
            if ($cell['bairro_id'] === null) {
                $unlocated += $cell['total'];
            } else {
                $weights[$cell['bairro_id']] = ($weights[$cell['bairro_id']] ?? 0) + $cell['peso'];
            }
        }
        $maximum = $weights ? max($weights) : 1;
        foreach ($bairros['features'] as $feature) {
            $weight = $weights[$feature['properties']['id']] ?? 0;
            if ($weight === 0) continue;
            $intensity = $weight / $maximum;
            $geometry = $feature['geometry'];
            $polygons = $geometry['type'] === 'MultiPolygon' ? $geometry['coordinates'] : [$geometry['coordinates']];
            foreach ($polygons as $polygon) {
                $pdf->polygon(array_map($project, $polygon[0]), 1, 1 - 0.82 * $intensity, 0.15 + 0.65 * (1 - $intensity));
            }
        }
        for ($i = 1, $n = count($ring); $i < $n; $i++) {
            [$x1, $y1] = $project($ring[$i - 1]);
            [$x2, $y2] = $project($ring[$i]);
            $pdf->line($x1, $y1, $x2, $y2);
        }
        $pdf->text(40, 125, 'CigaGEO: intensidade por bairro, peso 1 por ocorrencia.', 9);
        $pdf->rectangle(40, 103, 16, 10, 1, 0.18, 0.15);
        $pdf->text(62, 105, 'Maior concentracao', 9);
        $pdf->text(40, 87, 'Celulas: ' . count($weights) . ' | Ocorrencias: ' . $territorial['total'] . ' | Sem bairro: ' . $unlocated, 9);
    }

    private static function limit(string $key, int $default, int $maximum): int
    {
        $value = config($key, (string) $default);
        return max(1, min($maximum, filter_var($value, FILTER_VALIDATE_INT) ?: $default));
    }

    private function photoPath(string $relative): string
    {
        if (!preg_match('~^storage/uploads/ocorrencias/[0-9]+-[0-9]+\.webp$~', $relative)) {
            throw new ApiError(503, 'IMAGE_UNAVAILABLE', 'Foto do relatório indisponível');
        }
        $root = realpath($this->backendRoot . '/storage/uploads/ocorrencias');
        $path = realpath($this->backendRoot . '/' . $relative);
        if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new ApiError(503, 'IMAGE_UNAVAILABLE', 'Foto do relatório indisponível');
        }
        return $path;
    }

    public function send(array $request, int $user): void
    {
        $pdf = $this->generate($request, $user);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="vigiraiva-relatorio.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }
}
