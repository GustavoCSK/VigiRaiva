<?php
/**
 * Dynamic Sitemap Generator for VigiRaiva
 * Generates sitemap.xml with public URLs
 * Run via cron or access via /sitemap.xml (with nginx rewrite)
 */

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use VigiRaiva\Support\ApiError;

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600'); // Cache for 1 hour
header('X-Content-Type-Options: nosniff');

$baseUrl = 'https://vigiraiva.canoinhas.sc.gov.br';
$today = date('Y-m-d');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"' . "\n";
echo '        xmlns:xhtml="http://www.w3.org/1999/xhtml"' . "\n";
echo '        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

$urls = [
    [
        'loc' => $baseUrl . '/',
        'lastmod' => $today,
        'changefreq' => 'weekly',
        'priority' => '1.0',
        'alternates' => [
            'pt-BR' => $baseUrl . '/',
            'x-default' => $baseUrl . '/'
        ]
    ],
    [
        'loc' => $baseUrl . '/ocorrencia.html',
        'lastmod' => $today,
        'changefreq' => 'monthly',
        'priority' => '0.9',
        'alternates' => [
            'pt-BR' => $baseUrl . '/ocorrencia.html',
            'x-default' => $baseUrl . '/ocorrencia.html'
        ]
    ],
    // Admin pages (lower priority, for discovery only)
    [
        'loc' => $baseUrl . '/login.html',
        'lastmod' => $today,
        'changefreq' => 'yearly',
        'priority' => '0.3',
        'alternates' => []
    ]
];

// Add static informational pages if they exist
$staticPages = [
    ['path' => '/sobre.html', 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['path' => '/contato.html', 'priority' => '0.7', 'changefreq' => 'monthly'],
    ['path' => '/privacidade.html', 'priority' => '0.5', 'changefreq' => 'yearly'],
    ['path' => '/termos.html', 'priority' => '0.5', 'changefreq' => 'yearly'],
];

foreach ($staticPages as $page) {
    $filePath = __DIR__ . '/../frontend' . $page['path'];
    if (is_file($filePath)) {
        $urls[] = [
            'loc' => $baseUrl . $page['path'],
            'lastmod' => date('Y-m-d', filemtime($filePath)),
            'changefreq' => $page['changefreq'],
            'priority' => $page['priority'],
            'alternates' => [
                'pt-BR' => $baseUrl . $page['path'],
                'x-default' => $baseUrl . $page['path']
            ]
        ];
    }
}

foreach ($urls as $url) {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($url['loc'], ENT_QUOTES, 'UTF-8') . "</loc>\n";
    echo "    <lastmod>" . $url['lastmod'] . "</lastmod>\n";
    echo "    <changefreq>" . $url['changefreq'] . "</changefreq>\n";
    echo "    <priority>" . $url['priority'] . "</priority>\n";

    if (!empty($url['alternates'])) {
        foreach ($url['alternates'] as $hreflang => $href) {
            echo "    <xhtml:link rel=\"alternate\" hreflang=\"" . htmlspecialchars($hreflang) . "\" href=\"" . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . "\"/>\n";
        }
    }

    echo "  </url>\n";
}

echo '</urlset>' . "\n";