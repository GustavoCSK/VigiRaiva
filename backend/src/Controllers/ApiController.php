<?php
declare(strict_types=1);
namespace VigiRaiva\Controllers;

use PDO;
use VigiRaiva\Services\{AuthService, OccurrenceService, StaffService, AnimalService, AnalyticsService, ReportService};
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

    public function __construct(private PDO $db, string $root)
    {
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
        $user = $this->auth->requirePermission('atendimento');
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            $this->auth->checkCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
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
        if ($method === 'GET' && $path === '/api/indicadores') {
            $this->json($this->analytics->indicators($_GET['mes'] ?? null));
            return;
        }
        if ($method === 'GET' && $path === '/api/mapa-calor') {
            $this->json($this->analytics->map($_GET));
            return;
        }
        if ($method === 'POST' && $path === '/api/animais/unificacoes') {
            $this->auth->requirePermission('unificacao');
            $this->json($this->animals->merge($this->body(), $user), 201);
            return;
        }
        if ($method === 'POST' && $path === '/api/relatorios') {
            $this->auth->requirePermission('exportacao');
            $body = $this->body();
            if (!empty($body['incluir_dados_pessoais'])) {
                $this->auth->requirePermission('dados_pessoais_exportar');
            }
            (new ReportService($this->db, $this->staff))->send($body);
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
        if (preg_match('~^/api/animais/unificacoes/(\d+)/correcoes$~', $path, $match) && $method === 'POST') {
            $this->auth->requirePermission('unificacao_corrigir');
            $this->json($this->animals->correct((int) $match[1], $this->body(), $user));
            return;
        }
        if (preg_match('~^/api/imagens/(\d+)$~', $path, $match) && $method === 'GET') {
            $this->image((int) $match[1]);
            return;
        }
        throw new ApiError(404, 'NOT_FOUND', 'Rota não encontrada');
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
        header('X-Content-Type-Options: nosniff');
        readfile($path);
    }
}
