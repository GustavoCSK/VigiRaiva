<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Services\AnalyticsService;
use VigiRaiva\Services\ReportService;
use VigiRaiva\Services\StaffService;
use VigiRaiva\Support\ApiError;

$checks = 0;
function check(bool $condition, string $name): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException('FAILED: ' . $name);
    }
    $checks++;
    echo "ok - $name\n";
}

$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');

$db->prepare('INSERT INTO usuarios (usuario,senha_hash,permissoes) VALUES (?,?,?)')
    ->execute(['alt-synthetic', password_hash('synthetic-password-123', PASSWORD_DEFAULT), '[]']);
$usuarioAlt = (int) $db->query("SELECT id FROM usuarios WHERE usuario='alt-synthetic'")->fetchColumn();

$statusPendente = (int) $db->query("SELECT id FROM status WHERE codigo='pendente'")->fetchColumn();
$statusConcluido = (int) $db->query("SELECT id FROM status WHERE codigo='concluido'")->fetchColumn();

function animal($db, string $codigo): int
{
    $db->prepare("INSERT INTO animais (codigo,situacao,versao) VALUES (?, 'provisorio', 1)")
        ->execute([$codigo]);
    return (int) $db->lastInsertId();
}

function ocorrencia($db, int $animalId, string $protocolo, string $categoria, string $enviadaEm, string $andamento = 'pendente', ?string $contato = null, ?string $bairroEstado = 'manual'): int
{
    $db->prepare(
        "INSERT INTO ocorrencias (protocolo,animal_id,tipo,categoria,contato,enviada_em,latitude,longitude,origem_localizacao,porte,agressivo,saude,em_grupo,andamento,versao,bairro_estado)
         VALUES (?,?, 'avistamento', ?, ?, ?, -26.177, -50.393, 'manual', 'medio', 0, 'saudavel', 0, ?, 1, ?)"
    )->execute([$protocolo, $animalId, $categoria, $contato, $enviadaEm, $andamento, $bairroEstado]);
    return (int) $db->lastInsertId();
}

function fechamento($db, int $ocorrenciaId, string $data): void
{
    global $statusPendente, $statusConcluido;
    $db->prepare(
        "INSERT INTO status_eventos (ocorrencia_id,andamento_id,autor_id,data,status_anterior_id,status_novo_id,status_anterior_nome,status_novo_nome,categoria_anterior,categoria_nova,descricao)
         VALUES (?, NULL, 1, ?, ?, ?, 'Pendente', 'Concluído', 'aberto', 'fechado', NULL)"
    )->execute([$ocorrenciaId, $data, $statusPendente, $statusConcluido]);
}

// --- Dados: dezembro de 2026 (America/Sao_Paulo) ---
$a1 = animal($db, 'AN-ALT-01');
$a2 = animal($db, 'AN-ALT-02');
$a3 = animal($db, 'AN-ALT-03');

// o1: ataque, pendente, dezembro (registro)
$o1 = ocorrencia($db, $a1, 'OC-ALT-01', 'ataque', '2026-12-10 12:00:00', 'pendente', 'arranhao', 'determinado');
// o2: avistamento, concluido, dezembro (registro + fechamento)
$o2 = ocorrencia($db, $a2, 'OC-ALT-02', 'avistamento', '2026-12-12 09:00:00', 'concluido', 'mordedura', 'determinado');
// o3: ataque, pendente, novembro (fora do período pedido)
$o3 = ocorrencia($db, $a3, 'OC-ALT-03', 'ataque', '2026-11-20 14:00:00', 'pendente', null, 'determinado');
fechamento($db, $o2, '2026-12-18 10:00:00');

$staff = new StaffService($db);
$analytics = new AnalyticsService($db, $staff);

// ============ ALT-02 : home (contadores period-scoped) ============
$home = $staff->home(['inicio' => '2026-12-01', 'fim' => '2026-12-31']);
check($home['periodo']['inicio'] === '2026-12-01', 'home: periodo.inicio');
check($home['periodo']['fim'] === '2026-12-31', 'home: periodo.fim');
check($home['total'] === 2, 'home: total no período (o1, o2; o3 de Nov está fora)');
check($home['pendentes'] === 1, 'home: pendentes no período (o1; o2 está concluido)');

// O filtro comum deve manter o total do card, o total pendente e a lista no
// mesmo escopo; leitura é independente do andamento.
$staff->read($o1, $usuarioAlt);
$filteredDecember = ['inicio' => '2026-12-01', 'fim' => '2026-12-31', 'categoria' => 'ataque'];
$filteredHome = $staff->home($filteredDecember);
$filteredPending = $staff->list($filteredDecember + ['status' => 'pendente']);
check($filteredHome['total'] === 1 && $filteredHome['pendentes'] === 1, 'home: os dois cards preservam período e categoria aplicados');
check($filteredPending['total'] === $filteredHome['pendentes'] && $filteredPending['items'][0]['protocolo'] === 'OC-ALT-01', 'list: pendentes compartilham filtros dos cards');
check($filteredPending['items'][0]['lida'] === true, 'pendente lida continua pendente');
$filteredNovember = ['inicio' => '2026-11-01', 'fim' => '2026-11-30', 'categoria' => 'ataque'];
$novemberHome = $staff->home($filteredNovember);
$novemberPending = $staff->list($filteredNovember + ['status' => 'pendente']);
check($novemberHome['total'] === 1 && $novemberHome['pendentes'] === 1 && $novemberPending['total'] === 1, 'home e lista aplicam o segundo período selecionado');

// Período ausente = mês corrente não se aplica a dados fixos; testa default preenchido
$homeDefault = $staff->home([]);
check(is_array($homeDefault['periodo']) && isset($homeDefault['periodo']['inicio']), 'home: periodo preenchido quando ausente');

// /api/ocorrencias?status=pendente (status é alias de andamento via filters)
$pend = $staff->list(['status' => 'pendente']);
check($pend['total'] === 2, 'list: status=pendente é alias de andamento (o1, o3)');
check(array_column($pend['items'], 'protocolo') === ['OC-ALT-03', 'OC-ALT-01'], 'pendentes ordenadas do mais antigo');
check($staff->publicIndicators(['inicio' => '2026-12-01', 'fim' => '2026-12-31', 'protocolo' => 'OC-ALT-01'])['total'] === 2, 'indicadores publicos ignoram filtro operacional');

$preview = $staff->reportPreviewList(['inicio' => '2026-12-01', 'fim' => '2026-12-31', 'pagina' => 1, 'limite' => 1]);
check($preview['total'] === 2 && count($preview['items']) === 1 && $preview['pagina'] === 1 && $preview['limite'] === 1, 'previa: paginação e filtros iguais aos registros');
check(array_keys($preview['items'][0]) === ['id', 'protocolo', 'tipo', 'enviada_em', 'bairro_id'], 'previa: projeção sem coordenadas ou fotos');

// ============ ALT-04 : resumo do período ============
$resumo = $analytics->summary(['inicio' => '2026-12-01', 'fim' => '2026-12-31']);
check($resumo['periodo']['inicio'] === '2026-12-01', 'resumo: periodo.inicio');
check($resumo['periodo']['fim'] === '2026-12-31', 'resumo: periodo.fim');
check($resumo['geral']['total'] === 2, 'resumo: geral.total');
check($resumo['geral']['pendentes'] === 1, 'resumo: geral.pendentes');
check($resumo['geral']['concluidos'] === 1, 'resumo: geral.concluidos');

// Temporal: dezembro deve ter 2 registradas (o1 ataque, o2 avistamento)
$dez = null;
foreach ($resumo['temporal'] as $m) {
    if ($m['mes'] === '2026-12') {
        $dez = $m;
    }
}
check($dez !== null, 'resumo: temporal tem dezembro');
check($dez['registradas'] === 2, 'resumo: dezembro 2 registradas');
check($dez['ataques'] === 1, 'resumo: dezembro 1 ataque');
check($dez['avistamentos'] === 1, 'resumo: dezembro 1 avistamento');
check($dez['fechadas'] === 1, 'resumo: dezembro 1 fechada (o2)');
$nov = $analytics->summary(['inicio' => '2026-11-01', 'fim' => '2026-11-30'])['temporal'][0];
check($nov['mes'] === '2026-11' && $nov['fechadas'] === 0, 'resumo: mês sem fechamento informa zero');
check($analytics->summary(['inicio' => '2026-11-01', 'fim' => '2026-11-30'])['classificacao']['contatos_ataque'] === [['contato' => 'não informado', 'total' => 1]], 'resumo: contato ausente tem categoria explícita');
// Fechamentos usam o mesmo escopo (período + filtros extras) do restante do resumo.
$filtrado = $analytics->summary(['inicio' => '2026-12-01', 'fim' => '2026-12-31', 'bairro' => 'inexistente']);
$dezFiltrado = null;
foreach ($filtrado['temporal'] as $m) {
    if ($m['mes'] === '2026-12') {
        $dezFiltrado = $m;
    }
}
check($dezFiltrado === null || $dezFiltrado['fechadas'] === 0, 'resumo: fechamentos respeitam o mesmo escopo de filtro (bairro)');

// Classificação: por categoria
$porCat = [];
foreach ($resumo['classificacao']['por_categoria'] as $c) {
    $porCat[$c['categoria']] = $c['total'];
}
check($porCat['ataque'] === 1, 'resumo: classificacao ataque=1');
check($porCat['avistamento'] === 1, 'resumo: classificacao avistamento=1');
// o1 é ataque de dezembro com contato 'arranhao' -> contatos_ataque deve ter arranhao=1
check(count($resumo['classificacao']['contatos_ataque']) === 1 && $resumo['classificacao']['contatos_ataque'][0]['contato'] === 'arranhao', 'resumo: contatos_ataque arranhao=1');
foreach (['por_porte' => 'medio', 'por_saude' => 'saudavel', 'por_agressividade' => 'não', 'por_agrupamento' => 'não', 'por_status' => 'não informado'] as $dimension => $value) {
    check($resumo['classificacao'][$dimension] === [['valor' => $value, 'total' => 2]], "resumo: $dimension inclui dois registros");
}
check($resumo['animais_total_distintos'] === 2, 'resumo: dois animais distintos');

// Territorial: células agregadas, sem coordenadas exatas
check($resumo['territorial']['total'] === 2, 'resumo: territorial total=2');
check(count($resumo['territorial']['celulas']) === 1, 'resumo: territorial 1 celula agregada');
check($resumo['territorial']['celulas'][0]['total'] === 2, 'resumo: celula total=2');
check($resumo['territorial']['celulas'][0]['peso'] === 2, 'resumo: celula peso=2');
check(!array_key_exists('latitude', $resumo['territorial']['celulas'][0]) && !array_key_exists('longitude', $resumo['territorial']['celulas'][0]), 'resumo: celula sem coordenadas exatas');

// Animais: top 10
$codigos = array_column($resumo['animais'], 'codigo');
check(in_array('AN-ALT-01', $codigos, true), 'resumo: animais inclui AN-ALT-01');
check(in_array('AN-ALT-02', $codigos, true), 'resumo: animais inclui AN-ALT-02');

// Data invalida -> 422
try {
    $analytics->summary(['inicio' => 'not-a-date']);
    throw new RuntimeException('Esperava 422 para data invalida');
} catch (ApiError $e) {
    check($e->status === 422, 'resumo: data invalida retorna 422');
}
try {
    $analytics->summary(['inicio' => ['2026-12-01']]);
    throw new RuntimeException('Esperava 422 para data não textual');
} catch (ApiError $e) {
    check($e->status === 422, 'resumo: data não textual retorna 422');
}
// Período invertido (início posterior ao fim) -> 422, fuso local GMT-3.
try {
    $analytics->summary(['inicio' => '2026-12-31', 'fim' => '2026-12-01']);
    throw new RuntimeException('Esperava 422 para período invertido');
} catch (ApiError $e) {
    check($e->status === 422, 'resumo: período invertido retorna 422');
}
try {
    $analytics->summary(['inicio' => '2026-12-31', 'fim' => '2026-12-30']);
    throw new RuntimeException('Esperava 422 quando início é o dia seguinte ao fim');
} catch (ApiError $e) {
    check($e->status === 422, 'resumo: dias consecutivos invertidos retornam 422');
}

// ============ ALT-05 : catalogo de selecao ============
$cat = ReportService::catalogo();
check(count($cat) === 5, 'catalogo: exatamente 5 IDs');
$ids = array_column($cat, 'id');
check($ids === ['resumo', 'campos_basicos', 'mapa', 'fotos', 'dados_pessoais'], 'catalogo: IDs na ordem esperada');
foreach ($cat as $item) {
    check($item['default'] === false, 'catalogo: ' . $item['id'] . ' default=false');
}
$dp = $cat[4];
check($dp['id'] === 'dados_pessoais' && $dp['permission'] === 'dados_pessoais_exportar', 'catalogo: dados_pessoais tem permission');

// selecao: valida
$norm = ReportService::selecao(['selecao' => ['resumo', 'mapa'], 'filtros' => ['inicio' => '2026-12-01', 'fim' => '2026-12-31']]);
check($norm['selecao'] === ['resumo', 'mapa'], 'selecao: selecao preservada');
check(isset($norm['incluir_mapa']) && $norm['incluir_mapa'] === true, 'selecao: mapa -> incluir_mapa');
check(!isset($norm['incluir_fotos']), 'selecao: sem fotos');
check(!isset($norm['incluir_dados_pessoais']), 'selecao: sem dados_pessoais');

// selecao: fotos/mapa/dados_pessoais mapeiam flags
$norm2 = ReportService::selecao(['selecao' => ['fotos', 'dados_pessoais'], 'filtros' => []]);
check($norm2['incluir_fotos'] === true, 'selecao: fotos -> incluir_fotos');
check($norm2['incluir_dados_pessoais'] === true, 'selecao: dados_pessoais -> incluir_dados_pessoais');

// selecao: campos so com campos_basicos
try {
    ReportService::selecao(['selecao' => ['resumo'], 'filtros' => [], 'campos' => ['protocolo']]);
    throw new RuntimeException('Esperava 422 para campos sem campos_basicos');
} catch (ApiError $e) {
    check($e->status === 422, 'selecao: campos sem campos_basicos retorna 422');
}

// selecao: campos valido com campos_basicos
$norm3 = ReportService::selecao(['selecao' => ['campos_basicos'], 'filtros' => [], 'campos' => ['protocolo', 'data']]);
check($norm3['campos'] === ['protocolo', 'data'], 'selecao: campos valido com campos_basicos');
try {
    ReportService::selecao(['selecao' => ['campos_basicos'], 'campos' => [['protocolo']]]);
    throw new RuntimeException('Esperava 422 para campo não textual');
} catch (ApiError $e) {
    check($e->status === 422, 'selecao: campo não textual retorna 422');
}

// selecao: ID invalido -> 422
try {
    ReportService::selecao(['selecao' => ['inexistente'], 'filtros' => []]);
    throw new RuntimeException('Esperava 422 para ID invalido');
} catch (ApiError $e) {
    check($e->status === 422, 'selecao: ID invalido retorna 422');
}

// selecao: selecao nao e array -> 422
try {
    ReportService::selecao(['selecao' => 'resumo', 'filtros' => []]);
    throw new RuntimeException('Esperava 422 para selecao nao-array');
} catch (ApiError $e) {
    check($e->status === 422, 'selecao: selecao nao-array retorna 422');
}

// selecao: selecao vazia ([]) nao gera PDF -> 422
try {
    ReportService::selecao(['selecao' => [], 'filtros' => []]);
    throw new RuntimeException('Esperava 422 para selecao vazia');
} catch (ApiError $e) {
    check($e->status === 422, 'selecao: selecao vazia retorna 422 (PDF nao gerado)');
}

// generate com selecao: dados_pessoais sem selecionar nao entra
$pdf = (new ReportService($db, $staff))->generate(ReportService::selecao(['selecao' => ['resumo'], 'filtros' => ['inicio' => '2026-12-01', 'fim' => '2026-12-31']]));
check(str_starts_with($pdf, '%PDF-1.4'), 'generate: PDF valido com selecao resumo');

// generate: campos_basicos + campos restringe os campos exibidos
$pdfCampos = (new ReportService($db, $staff))->generate(ReportService::selecao(['selecao' => ['campos_basicos'], 'filtros' => ['inicio' => '2026-12-01', 'fim' => '2026-12-31'], 'campos' => ['protocolo']]));
check(str_contains($pdfCampos, 'OC-ALT-01'), 'generate: PDF com campos_basicos inclui protocolo');

// AC-07: o PDF é inspecionado, não apenas reconhecido pelo cabeçalho.
$db->prepare('UPDATE ocorrencias SET nome=?, telefone=?, cpf=? WHERE id=?')
    ->execute(['PESSOA-SINTETICA', '000000000', '00000000000', $o1]);
$report = new ReportService($db, $staff);
$filters = ['inicio' => '2026-12-01', 'fim' => '2026-12-31'];
$summaryOnly = $report->generate(ReportService::selecao([
    'selecao' => ['resumo'], 'filtros' => $filters,
    'incluir_dados_pessoais' => true, 'incluir_mapa' => true,
]));
check(str_contains($summaryOnly, 'Resumo do periodo') && str_contains($summaryOnly, 'Total: 2'), 'PDF resumo mostra totais');
check(str_contains($summaryOnly, 'Evolucao mensal') && str_contains($summaryOnly, ' re f Q'), 'PDF resumo desenha grafico vetorial');
check(!str_contains($summaryOnly, 'OC-ALT-01') && !str_contains($summaryOnly, 'PESSOA-SINTETICA'), 'PDF resumo omite registros e pessoais');
check(!str_contains($summaryOnly, 'Mapa de calor'), 'flag legada nao ativa mapa');
check(str_contains($summaryOnly, 'GMT-3') && !str_contains($summaryOnly, ' UTC'), 'PDF registra horario GMT-3');
$mapOnly = $report->generate(ReportService::selecao(['selecao' => ['mapa'], 'filtros' => $filters]));
check(str_contains($mapOnly, 'Mapa de calor') && str_contains($mapOnly, ' re f Q'), 'PDF mapa desenha calor');
check(!str_contains($mapOnly, 'OC-ALT-01') && !str_contains($mapOnly, 'Total: 2'), 'PDF mapa omite campos e resumo');
check(!str_contains($mapOnly, 'PESSOA-SINTETICA'), 'PDF mapa omite pessoais');
$currentMonthStart = (new DateTimeImmutable('now', new DateTimeZone('-03:00')))->modify('first day of this month')->format('Y-m-d');
$mapDefault = $report->generate(ReportService::selecao(['selecao' => ['mapa'], 'filtros' => []]));
check(str_contains($mapDefault, 'Periodo: ' . $currentMonthStart), 'PDF mapa sem datas usa mês corrente igual à prévia');
$onlyDate = $report->generate(ReportService::selecao(['selecao' => ['campos_basicos'], 'filtros' => $filters, 'campos' => ['data']]));
check(!str_contains($onlyDate, 'OC-ALT-01') && str_contains($onlyDate, '2026-12-10'), 'PDF exporta somente a data local escolhida');

// Uma linha antiga em UTC e outra nova GMT-3 devem cair no mesmo dia local.
$edgeBefore = ocorrencia($db, $a1, 'OC-EDGE-BEFORE', 'ataque', '2026-12-01T02:59:59Z');
$edgeStart = ocorrencia($db, $a1, 'OC-EDGE-START', 'ataque', '2026-12-01T00:00:00-03:00');
$edgeLast = ocorrencia($db, $a1, 'OC-EDGE-LAST', 'ataque', '2027-01-01T02:59:59Z');
$edgeAfter = ocorrencia($db, $a1, 'OC-EDGE-AFTER', 'ataque', '2027-01-01T03:00:00Z');
// Limites explícitos de midnight/mês em GMT-3: meia-noite do primeiro dia está dentro;
$midnightStart = ocorrencia($db, $a1, 'OC-MIDNIGHT-START', 'ataque', '2026-12-01T00:00:00-03:00');
// meia-noite do primeiro dia do mês seguinte está fora do período de dezembro.
$midnightNext = ocorrencia($db, $a1, 'OC-MIDNIGHT-NEXT', 'ataque', '2027-01-01T00:00:00-03:00');
$december = $staff->list(['inicio' => '2026-12-01', 'fim' => '2026-12-31']);
check($december['total'] === 5, 'filtro inclui bordas locais, midnight GMT-3 e preserva UTC antigo');
$edgePdf = $report->generate(ReportService::selecao(['selecao' => ['campos_basicos'], 'filtros' => $filters, 'campos' => ['protocolo', 'data']]));
check(str_contains($edgePdf, 'OC-EDGE-START') && str_contains($edgePdf, 'OC-EDGE-LAST'), 'PDF inclui as duas bordas do periodo');
check(!str_contains($edgePdf, 'OC-EDGE-BEFORE') && !str_contains($edgePdf, 'OC-EDGE-AFTER'), 'PDF exclui instantes fora do periodo');
check(str_contains($edgePdf, 'OC-EDGE-LAST | 2026-12-31'), 'PDF converte UTC legado para data GMT-3');
$tie1 = ocorrencia($db, $a1, 'OC-TIE-01', 'ataque', '2026-12-20T12:00:00Z');
$tie2 = ocorrencia($db, $a1, 'OC-TIE-02', 'ataque', '2026-12-20T09:00:00-03:00');
$ordered = array_column($staff->list(['status' => 'pendente', 'inicio' => '2026-12-20', 'fim' => '2026-12-20'])['items'], 'protocolo');
check($ordered === ['OC-TIE-01', 'OC-TIE-02'], 'pendentes usam ID crescente para instantes iguais');

// AC-07: gerador autoriza dados_pessoais por conta própria (defesa em profundidade além do controlador)
try {
    $report->generate(ReportService::selecao([
        'selecao' => ['dados_pessoais'], 'filtros' => $filters,
    ]), $usuarioAlt);
    throw new RuntimeException('Esperava 403 para dados_pessoais sem permissão');
} catch (ApiError $e) {
    check($e->status === 403, 'generate: dados_pessoais sem permissão retorna 403');
}
// Renderização sem usuário continua disponível apenas para conteúdo não pessoal.
$pdfLegado = $report->generate(ReportService::selecao([
    'selecao' => ['resumo'], 'filtros' => $filters,
]));
check(str_starts_with($pdfLegado, '%PDF-1.4'), 'generate: seleção sem usuário gera PDF');

echo "OK $checks checks\n";
