<?php
declare(strict_types=1);
namespace VigiRaiva\Controllers;

use PDO;
use VigiRaiva\Services\{AlertService, AuthService, ContactForwardingService, OccurrenceService, StaffService, AnimalService, AnalyticsService, ReportService, StatusService};
use VigiRaiva\Support\{ApiError, RateLimiter, Territory};

final class ApiController
{
    private AuthService $auth;
    private OccurrenceService $occurrences;
    private StaffService $staff;
    private AnimalService $animals;
    private AnalyticsService $analytics;
    private Territory $territory;
    private RateLimiter $rateLimiter;
    private string $root;

    public function __construct(private PDO $db, string $root)
    {
        $this->root = $root;
        $this->auth = new AuthService($db);
        $this->territory = new Territory($root . '/database/boundaries');
        $this->rateLimiter = new RateLimiter($db);
        $this->occurrences = new OccurrenceService($db, $this->territory->municipalBoundary(), $root);
        $this->staff = new StaffService($db);
        $this->animals = new AnimalService($db, $this->staff);
        $this->analytics = new AnalyticsService($db, $this->staff);
    }

    public function handle(string $method, string $path): void
    {
        if ($method === 'GET' && $path === '/api/territorio') {
            $this->json($this->territory->publicData());
            return;
        }
        if ($method === 'POST' && $path === '/api/ocorrencias') {
            $key = $_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? '';
            $known = $this->db->prepare('SELECT 1 FROM idempotencia WHERE chave=?');
            $known->execute([$key]);
            $ip = $this->clientIp();
            $window = RateLimiter::setting('PUBLIC_SUBMIT_WINDOW_SECONDS', 3600, 86400);
            $rules = [['public_attempt_ip', $ip, RateLimiter::setting('PUBLIC_ATTEMPT_IP_LIMIT', 120, 100000), $window]];
            if (!$known->fetchColumn()) {
                $rules[] = ['public_submit_ip', $ip, RateLimiter::setting('PUBLIC_SUBMIT_IP_LIMIT', 30, 10000), $window];
            }
            $this->rateLimiter->consume($rules);
            $files = $this->flattenFiles($_FILES['fotos'] ?? $_FILES['fotos[]'] ?? []);
            $result = $this->occurrences->create($_POST, $files, $key);
            $status = $result['status'];
            unset($result['status']);
            $this->json($result, $status);
            return;
        }
        if ($method === 'POST' && $path === '/api/sessao') {
            $contentType = strtolower(trim(explode(';', (string) ($_SERVER['CONTENT_TYPE'] ?? ''), 2)[0]));
            if ($contentType !== 'application/json') {
                throw new ApiError(415, 'UNSUPPORTED_MEDIA_TYPE', 'Envie JSON');
            }
            if (isset($_SERVER['HTTP_ORIGIN'])) {
                $scheme = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
                $expectedOrigin = $scheme . '://' . (string) ($_SERVER['HTTP_HOST'] ?? '');
                if (!hash_equals(strtolower($expectedOrigin), strtolower((string) $_SERVER['HTTP_ORIGIN']))) {
                    throw new ApiError(403, 'ORIGIN_INVALID', 'Origem inválida');
                }
            }
            $body = $this->body();
            $window = RateLimiter::setting('LOGIN_WINDOW_SECONDS', 900, 86400);
            $this->rateLimiter->consume([
                ['login_ip', $this->clientIp(), RateLimiter::setting('LOGIN_IP_LIMIT', 30, 10000), $window],
                ['login_user', strtolower(trim((string) ($body['usuario'] ?? ''))), RateLimiter::setting('LOGIN_USER_LIMIT', 10, 10000), $window],
            ]);
            $this->json($this->auth->login((string) ($body['usuario'] ?? ''), (string) ($body['senha'] ?? '')));
            return;
        }
        if ($method === 'GET' && $path === '/api/sessao') {
            $this->json($this->auth->session());
            return;
        }
        // M3 T8 — account management.
        if ($method === 'PUT' && $path === '/api/conta/senha') {
            $session = $this->auth->session();
            $this->auth->checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            $this->json($this->auth->changeOwnPassword($session['usuario']['id'], $this->body()));
            return;
        }
        if ($path === '/api/usuarios' && in_array($method, ['GET', 'POST'], true)) {
            $actor = $this->auth->requirePermission('usuarios_administrar');
            $accounts = new \VigiRaiva\Services\AccountService($this->db);
            if ($method === 'GET') {
                $this->json($accounts->list());
                return;
            }
            $this->auth->checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            $this->json($accounts->create($this->body(), $actor), 201);
            return;
        }
        if (preg_match('~^/api/usuarios/(\d+)$~', $path, $match) && $method === 'PATCH') {
            $actor = $this->auth->requirePermission('usuarios_administrar');
            $this->auth->checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            $this->json((new \VigiRaiva\Services\AccountService($this->db))->update((int) $match[1], $this->body(), $actor));
            return;
        }
        if (preg_match('~^/api/usuarios/(\d+)/senha$~', $path, $match) && $method === 'PUT') {
            $actor = $this->auth->requirePermission('usuarios_administrar');
            $this->auth->checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            $this->json((new \VigiRaiva\Services\AccountService($this->db))->resetPassword((int) $match[1], $this->body(), $actor));
            return;
        }
        // Public health endpoints (no auth required)
        if ($method === 'GET' && ($path === '/api/health' || $path === '/health')) {
            $this->json($this->health());
            return;
        }
        if ($method === 'GET' && $path === '/api/ready') {
            $this->json($this->ready());
            return;
        }
        if ($method === 'GET' && $path === '/api/version') {
            $this->json($this->version());
            return;
        }
        if ($method === 'GET' && $path === '/api/indicadores') {
            // ALT-02 — contadores period-scoped: total e pendentes no período
            // (America/Sao_Paulo; fim inclusivo vira exclusivo no dia seguinte).
            $this->json($this->staff->publicIndicators($_GET));
            return;
        }
        $user = $this->auth->requirePermission('atendimento');
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            $this->auth->checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        }
        // M3 T9 — status catalog and occurrence transitions.
        if ($method === 'GET' && $path === '/api/status') {
            $onlyActive = isset($_GET['ativos']) && $_GET['ativos'] === '1';
            $this->json((new StatusService($this->db))->list($onlyActive));
            return;
        }
        if ($method === 'POST' && $path === '/api/status') {
            $this->auth->requirePermission('status_gerenciar');
            $this->auth->checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            $this->json((new StatusService($this->db))->create($this->body()), 201);
            return;
        }
        if (preg_match('~^/api/status/(\d+)$~', $path, $match) && $method === 'PATCH') {
            $this->auth->requirePermission('status_gerenciar');
            $this->auth->checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
            $this->json((new StatusService($this->db))->update((int) $match[1], $this->body()));
            return;
        }
        if (preg_match('~^/api/ocorrencias/(\d+)/status$~', $path, $match) && $method === 'POST') {
            $this->json($this->staff->status((int) $match[1], $this->body(), $this->auth->requirePermission('atendimento'), $this->mayPersonal()));
            return;
        }
        // M3 T10 — individual alerts, owned per recipient.
        if ($method === 'GET' && $path === '/api/alertas') {
            $this->json((new AlertService($this->db))->list($this->auth->requirePermission('atendimento'), $_GET));
            return;
        }
        if (preg_match('~^/api/alertas/(\d+)$~', $path, $match) && $method === 'PATCH') {
            $this->json((new AlertService($this->db))->setRead((int) $match[1], $this->auth->requirePermission('atendimento'), $this->body()));
            return;
        }
        if ($method === 'POST' && $path === '/api/alertas/leitura-lote') {
            $this->json((new AlertService($this->db))->batch($this->auth->requirePermission('atendimento'), $this->body()));
            return;
        }
        // M3 T11 — explicit institutional contact forwarding (internal reference only).
        if (preg_match('~^/api/ocorrencias/(\d+)/repasses$~', $path, $match) && $method === 'POST') {
            $this->json((new ContactForwardingService($this->db, $this->staff))->create((int) $match[1], $this->body(), $this->auth->requirePermission('contato_consultar'), $this->mayPersonal()));
            return;
        }
        if ($method === 'DELETE' && $path === '/api/sessao') {
            $this->auth->logout();
            $this->json(['ok' => true]);
            return;
        }
        if ($method === 'GET' && $path === '/api/ocorrencias') {
            $this->json($this->staff->list($_GET));
            return;
        }
        if ($method === 'GET' && $path === '/api/animais') {
            $this->json($this->animals->list($_GET));
            return;
        }
        if ($method === 'GET' && $path === '/api/mapa-calor') {
            $this->json($this->analytics->map($_GET));
            return;
        }
        // ALT-02 — cartões da home operacional: totais e pendentes no período.
        if ($method === 'GET' && $path === '/api/home') {
            $this->json($this->staff->home($_GET));
            return;
        }
        // ALT-04 — resumo do período com categorias colapsíveis (geral, temporal,
        // classificação, território/mapa de calor, animais). Somente staff.
        if ($method === 'GET' && $path === '/api/resumo') {
            $this->auth->requirePermission('atendimento');
            $this->json($this->analytics->summary($_GET));
            return;
        }
        if ($method === 'GET' && $path === '/api/relatorios/previa/ocorrencias') {
            $this->auth->requirePermission('atendimento');
            $this->json($this->staff->reportPreviewList($_GET));
            return;
        }
        // ALT-05 — catálogo de seleção de exportação (5 IDs estáveis, opt-in).
        if ($method === 'GET' && $path === '/api/exportacao/catalogo') {
            $this->json(ReportService::catalogo());
            return;
        }
        if ($method === 'POST' && $path === '/api/animais/unificacoes') {
            $this->auth->requirePermission('unificacao');
            $this->json($this->animals->merge($this->body(), $user), 201);
            return;
        }
        if ($method === 'POST' && $path === '/api/relatorios') {
            $user = $this->auth->requirePermission('exportacao');
            $body = $this->body();
            $request = ReportService::selecao($body);
            // Impõe a permissão sobre a mesma opção normalizada consumida pela
            // renderização e auditoria (incluir_dados_pessoais), derivada
            // exclusivamente de seleções validadas do catálogo.
            if (($request['incluir_dados_pessoais'] ?? false) === true) {
                $this->auth->requirePermission('dados_pessoais_exportar');
            }
            (new ReportService($this->db, $this->staff))->send($request, $user);
            return;
        }
        if (preg_match('~^/api/ocorrencias/(\d+)$~', $path, $match)) {
            $id = (int) $match[1];
            if ($method === 'GET') {
                $this->json($this->staff->detail($id, $this->mayPersonal()));
                return;
            }
            if ($method === 'PATCH') {
                $this->json($this->staff->patch($id, $this->body(), $user, $this->mayPersonal()));
                return;
            }
        }
        if (preg_match('~^/api/ocorrencias/(\d+)/leitura$~', $path, $match) && $method === 'POST') {
            $this->json($this->staff->read((int) $match[1], $user));
            return;
        }
        if (preg_match('~^/api/ocorrencias/(\d+)/andamentos$~', $path, $match) && $method === 'POST') {
            $this->json($this->staff->progress((int) $match[1], $this->body(), $user, $this->mayPersonal()));
            return;
        }
        if (preg_match('~^/api/animais/(\d+)$~', $path, $match)) {
            $id = (int) $match[1];
            if ($method === 'GET') {
                $this->json($this->animals->detail($id));
                return;
            }
            if ($method === 'PATCH') {
                $this->json($this->animals->patch($id, $this->body(), $user));
                return;
            }
        }
        if ($method === 'GET' && preg_match('~^/api/animais/(\d+)/fotos$~', $path, $match)) {
            // ALT-03 — galeria do animal: somente staff, mesma autorização da
            // entrega de imagem em /api/imagens/{id}.
            $this->auth->requirePermission('atendimento');
            $this->json($this->animals->photos((int) $match[1], $_GET));
            return;
        }
        if (preg_match('~^/api/animais/(\d+)/matilha$~', $path, $match)) {
            if ($method === 'GET') {
                $this->auth->requirePermission('atendimento');
                $this->json($this->animals->matilha((int) $match[1]));
                return;
            }
            if ($method === 'PATCH') {
                $this->auth->requirePermission('unificacao_corrigir');
                $this->json($this->animals->matilhaUpdate((int) $match[1], $this->body(), $user));
                return;
            }
        }
        if (preg_match('~^/api/animais/unificacoes/(\d+)/correcoes$~', $path, $match) && $method === 'POST') {
            $this->auth->requirePermission('unificacao_corrigir');
            $this->json($this->animals->correct((int) $match[1], $this->body(), $user));
            return;
        }
        if (preg_match('~^/api/imagens/(\d+)$~', $path, $match) && $method === 'GET') {
            // Mesma autorização da galeria do animal: somente staff.
            $this->auth->requirePermission('atendimento');
            $this->image((int) $match[1]);
            return;
        }
        throw new ApiError(404, 'NOT_FOUND', 'Rota não encontrada');
    }

    private function health(): array
    {
        $root = $this->root;
        $extensions = ['pdo_sqlite', 'sqlite3', 'gd', 'fileinfo', 'exif', 'iconv', 'intl', 'mbstring', 'opcache'];
        $loaded = [];
        foreach ($extensions as $ext) {
            $loaded[$ext] = extension_loaded($ext);
        }
        $gd = gd_info() ?? [];
        $webp = !empty($gd['WebP Support']);

        $dbOk = false;
        $dbLatency = null;
        try {
            $start = microtime(true);
            $this->db->query('SELECT 1')->fetchColumn();
            $dbLatency = round((microtime(true) - $start) * 1000, 2);
            $dbOk = true;
        } catch (\Throwable) {
            $dbOk = false;
        }

        $storageOk = is_dir($root . '/storage') && is_writable($root . '/storage');
        $storagePath = $root . '/storage';
        $storageFree = $storageOk ? @disk_free_space($storagePath) : 0;
        $storageTotal = $storageOk ? @disk_total_space($storagePath) : 0;
        $storageUsage = $storageTotal > 0 ? round((1 - $storageFree / $storageTotal) * 100, 1) : 0;

        // Check migrations
        $migrationsOk = false;
        try {
            $stmt = $this->db->query("SELECT COUNT(*) FROM migrations");
            $migrationsOk = $stmt && $stmt->fetchColumn() > 0;
        } catch (\Throwable) {
            $migrationsOk = false;
        }

        return [
            'status' => ($dbOk && $storageOk && $migrationsOk) ? 'ok' : 'degraded',
            'version' => '1.0.0', // Update with actual version
            'php' => PHP_VERSION,
            'extensions' => $loaded,
            'webp' => $webp,
            'database' => [
                'status' => $dbOk ? 'ok' : 'error',
                'latency_ms' => $dbLatency,
            ],
            'storage' => [
                'status' => $storageOk ? 'ok' : 'error',
                'free_bytes' => $storageFree,
                'total_bytes' => $storageTotal,
                'usage_percent' => $storageUsage,
            ],
            'migrations' => $migrationsOk ? 'ok' : 'error',
            'timestamp' => \VigiRaiva\Support\Clock::now(),
            'uptime_seconds' => time() - $_SERVER['REQUEST_TIME'],
        ];
    }

    private function ready(): array
    {
        // Readiness probe - checks if service can handle requests
        $dbOk = false;
        try {
            $this->db->query('SELECT 1')->fetchColumn();
            $dbOk = true;
        } catch (\Throwable) {
            $dbOk = false;
        }

        $storageOk = is_dir($this->root . '/storage') && is_writable($this->root . '/storage');

        $ready = $dbOk && $storageOk;

        http_response_code($ready ? 200 : 503);

        return [
            'ready' => $ready,
            'database' => $dbOk,
            'storage' => $storageOk,
            'timestamp' => \VigiRaiva\Support\Clock::now(),
        ];
    }

    private function version(): array
    {
        return [
            'version' => '1.0.0',
            'name' => 'VigiRaiva API',
            'description' => 'Sistema de Vigilância de Raiva Animal - Canoinhas/SC',
            'php' => PHP_VERSION,
            'api_version' => 'v1',
            'docs_url' => 'https://vigiraiva.canoinhas.sc.gov.br/docs/api.md',
            'timestamp' => \VigiRaiva\Support\Clock::now(),
        ];
    }

    private function mayPersonal(): bool
    {
        try {
            $this->auth->requirePermission('contato_consultar');
            return true;
        } catch (ApiError) {
            return false;
        }
    }
    private function clientIp(): string
    {
        $address = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return filter_var($address, FILTER_VALIDATE_IP) ? $address : 'unknown';
    }
    private function body(): array
    {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            throw new ApiError(400, 'INVALID_JSON', 'Envie um objeto JSON');
        }
        return $data;
    }
    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
    private function flattenFiles(array $files): array
    {
        if (!$files) {
            return [];
        }
        if (!is_array($files['name'] ?? null)) {
            return [$files];
        }
        $result = [];
        foreach ($files['name'] as $index => $name) {
            if ($name === '') {
                continue;
            }
            $file = [];
            foreach ($files as $field => $values) {
                $file[$field] = $values[$index];
            }
            $result[] = $file;
        }
        return $result;
    }
    private function image(int $id): void
    {
        $stmt = $this->db->prepare('SELECT caminho FROM fotos WHERE id=?');
        $stmt->execute([$id]);
        $relative = $stmt->fetchColumn();
        if (!$relative || !preg_match('~^storage/uploads/ocorrencias/[0-9]+-[0-9]+\.webp$~', $relative)) {
            throw new ApiError(404, 'NOT_FOUND', 'Foto não encontrada');
        }
        $root = realpath(dirname(__DIR__, 2) . '/storage/uploads/ocorrencias');
        $path = realpath(dirname(__DIR__, 2) . '/' . $relative);
        if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || !is_file($path)) {
            throw new ApiError(503, 'IMAGE_UNAVAILABLE', 'Foto indisponível');
        }
        header('Content-Type: image/webp');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }
}
