<?php
// Share-card tags (Open Graph + Twitter/X) for the PHP pages: /pro, /plus, /press, /newsroom.
// Images are 1200x630 PNGs in /og, made by scripts/og/render.js.
// Also adds schema.org page data (JSON-LD) so search engines and AI tools know who the page belongs to.
// Never call this for private partner demos (/plus/{org}) or signed-in screens.
declare(strict_types=1);

function chirpOgTags(string $url, string $title, string $desc, string $img = 'chirp-og.png', string $alt = 'Chirp, the DBT skills app'): string
{
    $e = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $src = 'https://playchirp.com/og/' . $img;
    return '<meta property="og:type" content="website"><meta property="og:site_name" content="Chirp"><meta property="og:locale" content="en_US">'
        . '<meta property="og:url" content="' . $e($url) . '"><meta property="og:title" content="' . $e($title) . '"><meta property="og:description" content="' . $e($desc) . '">'
        . '<meta property="og:image" content="' . $e($src) . '"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:image:alt" content="' . $e($alt) . '">'
        . '<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="' . $e($title) . '"><meta name="twitter:description" content="' . $e($desc) . '">'
        . '<meta name="twitter:image" content="' . $e($src) . '"><meta name="twitter:image:alt" content="' . $e($alt) . '">'
        . chirpPageLd($url, $title, $desc, $src);
}

/** WebPage + breadcrumb JSON-LD that links the PHP pages to the same Chirp organization as the rest of the site. */
function chirpPageLd(string $url, string $title, string $desc, string $img): string
{
    $site = 'https://playchirp.com';
    $path = (string) parse_url($url, PHP_URL_PATH);
    if ($path === '/press' || str_starts_with($path, '/press/')) return ''; // private press kit page (noindex)
    $names = ['pro' => 'Chirp Pro', 'plus' => 'Partner with Chirp', 'newsroom' => 'Press room', 'programs' => 'Programs', 'clinicians' => 'Clinicians',
        'families' => 'Chirp for Families', 'education' => 'Chirp for Education', 'frontline' => 'Chirp Frontline', 'work' => 'Chirp for Work', 'campus' => 'Chirp Campus', 'printables' => 'Printable Partners'];
    $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Chirp', 'item' => $site . '/']];
    $first = explode('/', trim($path, '/'))[0] ?? '';
    if ($first !== '' && isset($names[$first])) {
        $top = $site . '/' . $first . (in_array($first, ['pro', 'plus'], true) ? '' : '/');
        $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $names[$first], 'item' => $top];
        if (rtrim($url, '/') !== rtrim($top, '/')) $crumbs[] = ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => $url];
    }
    $graph = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => $site . '/#org', 'name' => 'Chirp', 'url' => $site, 'logo' => $site . '/icon-512.png', 'email' => 'support@playchirp.com'],
            ['@type' => 'WebSite', '@id' => $site . '/#website', 'url' => $site, 'name' => 'Chirp', 'publisher' => ['@id' => $site . '/#org']],
            ['@type' => $first === 'newsroom' && !str_contains($url, '?') ? 'CollectionPage' : 'WebPage', '@id' => $url . '#page', 'url' => $url, 'name' => $title, 'description' => $desc,
                'image' => $img, 'inLanguage' => 'en-US', 'isPartOf' => ['@id' => $site . '/#website'], 'publisher' => ['@id' => $site . '/#org'], 'about' => ['@id' => $site . '/#app']],
            ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs],
        ],
    ];
    $json = json_encode($graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    return $json ? '<script type="application/ld+json">' . $json . '</script>' : '';
}
