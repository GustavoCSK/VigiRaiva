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

    /** Fotos dos registros (spec, seção 6.3). */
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
     * rejeitadas (RN09). A caixa é propositalmente um pouco maior que o
     * território para não recusar pontos de divisa.
     */
    'limites_municipio' => [
        'min_lat' => -26.55,
        'max_lat' => -25.90,
        'min_lng' => -50.80,
        'max_lng' => -49.90,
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

    'paginacao' => [
        'padrao' => 20,
        'maximo' => 100,
    ],

    'senha' => [
        'tamanho_minimo'          => 8,
        'atraso_falha_segundos'   => 1,
    ],
];
