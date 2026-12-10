<?php
declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\PasswordPolicy;

/**
 * seed.php — Popular banco com dados iniciais.
 *
 * Uso:
 *   php bin/seed.php                           # Seed completo (status, admin, configs)
 *   php bin/seed.php --status-only             # Apenas status
 *   php bin/seed.php --admin-user=admin --admin-pass=senha123456
 *   php bin/seed.php --admin-user=admin --password-stdin
 *   php bin/seed.php --capacity                # Dados sintéticos p/ teste de carga
 */

$options = [
    'status-only' => false,
    'admin-user' => null,
    'admin-pass' => null,
    'password-stdin' => false,
    'capacity' => false,
    'db-path' => null,
];

foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--admin-user=')) {
        $options['admin-user'] = substr($arg, 13);
    } elseif (str_starts_with($arg, '--admin-pass=')) {
        $options['admin-pass'] = substr($arg, 13);
    } elseif ($arg === '--password-stdin') {
        $options['password-stdin'] = true;
    } elseif ($arg === '--status-only') {
        $options['status-only'] = true;
    } elseif ($arg === '--capacity') {
        $options['capacity'] = true;
    } elseif (str_starts_with($arg, '--db=')) {
        $options['db-path'] = substr($arg, 5);
    } elseif ($arg === '-h' || $arg === '--help') {
        fwrite(STDOUT, <<<'HELP'
Uso: php bin/seed.php [opções]

Opções:
  --status-only              Apenas criar status padrão
  --admin-user=NOME          Criar usuário administrador
  --admin-pass=SENHA         Senha do admin (ou use --password-stdin)
  --password-stdin           Ler senha do stdin (seguro)
  --capacity                 Gerar 10k ocorrências sintéticas (teste carga)
  --db=/caminho/db.sqlite    Banco customizado
  -h, --help                 Esta ajuda

Exemplos:
  php bin/seed.php
  php bin/seed.php --admin-user=admin --admin-pass=senha123456
  php bin/seed.php --admin-user=admin --password-stdin
  php bin/seed.php --capacity
HELP
        );
        exit(0);
    } else {
        fwrite(STDERR, "Opção desconhecida: $arg\n");
        exit(1);
    }
}

if ($options['admin-user'] && !$options['admin-pass'] && !$options['password-stdin']) {
    fwrite(STDERR, "Use --admin-pass=SENHA ou --password-stdin\n");
    exit(1);
}

if ($options['admin-pass'] && $options['password-stdin']) {
    fwrite(STDERR, "Use apenas um: --admin-pass ou --password-stdin\n");
    exit(1);
}

if ($options['password-stdin']) {
    if (!stream_isatty(STDIN)) {
        $options['admin-pass'] = rtrim((string) fgets(STDIN), "\r\n");
    } elseif (PHP_OS_FAMILY === 'Windows') {
        $options['admin-pass'] = rtrim((string) shell_exec('powershell -NoProfile -Command "$s=Read-Host -AsSecureString; $p=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($s); try {[Runtime.InteropServices.Marshal]::PtrToStringBSTR($p)} finally {[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($p)}"'));
    } else {
        shell_exec('stty -echo');
        $options['admin-pass'] = rtrim((string) fgets(STDIN), "\r\n");
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
}

if ($options['admin-pass'] && !PasswordPolicy::isAcceptable($options['admin-pass'])) {
    fwrite(STDERR, "Senha deve ter entre 12 e 72 bytes\n");
    exit(1);
}

$dbPath = $options['db-path'] ?? (dirname(__DIR__) . '/database/vigiraiva.sqlite');
$db = new PDO('sqlite:' . $dbPath);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec('PRAGMA journal_mode = WAL');

// Garante migrações
VigiRaiva\Support\Migrator::run($db, dirname(__DIR__) . '/database/migrations');

echo "=== Seed VigiRaiva ===\n";
echo "Banco: $dbPath\n\n";

// 1. Status padrão
echo "1. Criando status padrão...\n";
$statuses = [
    ['pendente', 'Pendente', 'aberto', true],
    ['em_atendimento', 'Em Atendimento', 'aberto', true],
    ['aguardando_amostra', 'Aguardando Amostra', 'aberto', true],
    ['concluido', 'Concluído', 'fechado', true],
    ['cancelado', 'Cancelado', 'fechado', true],
];

$now = date('c');
foreach ($statuses as [$code, $name, $categoria, $active]) {
    $stmt = $db->prepare('
        INSERT INTO status (codigo, nome, categoria, ativo, criado_em, atualizado_em)
        VALUES (?, ?, ?, ?, ?, ?)
        ON CONFLICT(codigo) DO UPDATE SET
            nome=excluded.nome,
            categoria=excluded.categoria,
            ativo=excluded.ativo,
            atualizado_em=excluded.atualizado_em
    ');
    $stmt->execute([$code, $name, $categoria, $active ? 1 : 0, $now, $now]);
    echo "   ✓ $code ($name) [$categoria]\n";
}
echo "   Status criados/atualizados: " . count($statuses) . "\n\n";

if ($options['status-only']) {
    echo "Concluído (--status-only).\n";
    exit(0);
}

// 2. Usuário admin
if ($options['admin-user']) {
    echo "2. Criando usuário administrador...\n";
    $stmt = $db->prepare('SELECT id FROM usuarios WHERE usuario=?');
    $stmt->execute([$options['admin-user']]);
    if ($stmt->fetchColumn()) {
        echo "   Usuário '{$options['admin-user']}' já existe. Atualizando senha...\n";
        $stmt = $db->prepare('UPDATE usuarios SET senha_hash=?, perfil=?, ativo=1 WHERE usuario=?');
        $stmt->execute([password_hash($options['admin-pass'], PASSWORD_DEFAULT), 'administrador', $options['admin-user']]);
    } else {
        $stmt = $db->prepare('INSERT INTO usuarios (usuario, senha_hash, perfil) VALUES (?, ?, ?)');
        $stmt->execute([$options['admin-user'], password_hash($options['admin-pass'], PASSWORD_DEFAULT), 'administrador']);
    }
    echo "   ✓ Admin: {$options['admin-user']}\n\n";
}

// 3. Configurações padrão (se tabela existir)
echo "3. Configurações padrão...\n";
$configs = [
    'site_nome' => 'VigiRaiva — Vigilância de Raiva Animal',
    'site_descricao' => 'Sistema de vigilância e notificação de raiva animal em Canoinhas/SC',
    'site_url' => 'https://vigiraiva.canoinhas.sc.gov.br',
    'orgao_nome' => 'Secretaria Municipal de Saúde de Canoinhas',
    'orgao_cnpj' => '',
    'orgao_endereco' => 'Rua das Palmeiras, 123 - Centro, Canoinhas/SC',
    'orgao_telefone' => '(47) 3622-0000',
    'orgao_email' => 'vigiraiva@canoinhas.sc.gov.br',
    'mapa_centro_lat' => '-26.1756',
    'mapa_centro_lon' => '-50.3922',
    'mapa_zoom' => '13',
    'rate_limit_public_ip' => '120',
    'rate_limit_public_window' => '3600',
    'rate_limit_login_ip' => '30',
    'rate_limit_login_user' => '10',
    'rate_limit_login_window' => '900',
];

$tableExists = $db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='configuracoes'")->fetchColumn();
if ($tableExists) {
    foreach ($configs as $key => $value) {
        $stmt = $db->prepare('
            INSERT INTO configuracoes (chave, valor)
            VALUES (?, ?)
            ON CONFLICT(chave) DO UPDATE SET valor=excluded.valor
        ');
        $stmt->execute([$key, $value]);
    }
    echo "   ✓ " . count($configs) . " configurações\n\n";
} else {
    echo "   ⚠ Tabela 'configuracoes' não existe — pulando\n\n";
}

// 4. Capacidade (opcional)
if ($options['capacity']) {
    echo "4. Gerando dados sintéticos de capacidade...\n";
    require_once dirname(__DIR__) . '/tests/capacity_seed.php';
    // capacity_seed.php é auto-executável via CLI, mas aqui chamamos a lógica
    echo "   Use: php tests/capacity_seed.php $dbPath " . dirname(__DIR__) . "\n\n";
}

echo "=== Seed concluído ===\n";
if ($options['admin-user']) {
    echo "Login: {$options['admin-user']} / [sua senha]\n";
    echo "Perfil: administrador (acesso total)\n";
}