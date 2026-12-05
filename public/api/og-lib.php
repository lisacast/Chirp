<?php
// Share-card tags (Open Graph + Twitter/X) for the PHP pages: /pro, /plus, /press, /newsroom.
// Images are 1200x630 PNGs in /og, made by scripts/og/render.js.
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
        . '<meta name="twitter:image" content="' . $e($src) . '"><meta name="twitter:image:alt" content="' . $e($alt) . '">';
}
