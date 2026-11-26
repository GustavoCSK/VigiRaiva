<?php

declare(strict_types=1);

/**
 * Configuração central do Vigiraiva.
 *
 * Todos os limites e caminhos usados pela aplicação ficam aqui, para que
 * nenhum valor "mágico" fique espalhado pelo código. Leia com
 * App\Core\Config::obter('grupo.chave').
 */

$raizBackend = dirname(__DIR__);

return [
    /** desenvolvimento | producao. Em produção, detalhes de erro nunca são exibidos. */
    'ambiente' => getenv('VIGIRAIVA_AMBIENTE') ?: 'desenvolvimento',

    'fuso_horario' => 'America/Sao_Paulo',

    'caminhos' => [
        'raiz_backend' => $raizBackend,
        // As variáveis de ambiente permitem apontar para um banco/pasta de teste.
        'banco'        => getenv('VIGIRAIVA_BANCO') ?: $raizBackend . '/database/vigiraiva.sqlite',
        'migrations'   => $raizBackend . '/database/migrations',
        'fotos'        => getenv('VIGIRAIVA_FOTOS') ?: $raizBackend . '/storage/fotos',
        'logs'         => $raizBackend . '/storage/logs',
    ],

    /** Fotos dos registros. */
    'fotos' => [
        'max_por_envio_publico' => 5,
        'max_por_registro'      => 20,
        'tamanho_max_bytes'     => 8 * 1024 * 1024,
        'maior_lado_px'         => 1920,
        'qualidade_jpeg'        => 82,
        'tipos_aceitos'         => ['image/jpeg', 'image/png', 'image/webp'],
        /** Pasta relativa a backend/ que é gravada no banco. */
        'pasta_relativa'        => 'storage/fotos',
    ],

    /**
     * Caixa limite do município de Canoinhas/SC. Coordenadas fora dela são
     * rejeitadas (RN09). Calculada a partir da camada canoinhas:limite_municipal
     * do CIGA Geo (extensão: lat -26.6095 a -26.0019, lng -50.7025 a -50.2932),
     * com cerca de 1 km de folga para não recusar pontos de divisa.
     */
    'limites_municipio' => [
        'min_lat' => -26.62,
        'max_lat' => -25.99,
        'min_lng' => -50.715,
        'max_lng' => -50.28,
    ],

    'sessao' => [
        'nome'                 => 'vigiraiva_sessao',
        'inatividade_segundos' => 8 * 60 * 60,
    ],

    /** Proteção anti-robô do formulário público, sem identificar o cidadão. */
    'formulario_publico' => [
        'tempo_minimo_ms'           => 2000,
        'tolerancia_futuro_segundos' => 5 * 60,
        'idade_maxima_dias'         => 365,
        'referencia_max_caracteres' => 280,
        'quantidade_caes_max'       => 50,
    ],

    /**
     * Cloudflare Turnstile (anti-robô) no formulário público e no login.
     * Desligado enquanto as duas chaves estiverem vazias. As chaves vêm do
     * painel do Cloudflare e NUNCA devem ser gravadas no código/GitHub.
     */
    'turnstile' => [
        'site_key'              => getenv('VIGIRAIVA_TURNSTILE_SITE_KEY') ?: '',
        'secret_key'            => getenv('VIGIRAIVA_TURNSTILE_SECRET_KEY') ?: '',
        'url_verificacao'       => 'https://challenges.cloudflare.com/turnstile/v0/siteverify',
        'tempo_limite_segundos' => 5,
    ],

    'paginacao' => [
        'padrao' => 20,
        'maximo' => 100,
    ],

    'senha' => [
        'tamanho_minimo'          => 8,
        'atraso_falha_segundos'   => 1,
        /** Contra força bruta: após N falhas para o mesmo e-mail, bloqueia por X minutos. */
        'max_falhas_login'        => 5,
        'bloqueio_login_minutos'  => 15,
    ],
];
