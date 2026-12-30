<?php
// The one site footer for PHP pages (/pro, /plus, /press, /newsroom, /contact,
// /health-plans, /ambassadors). Same links and look as the Next pages:
// links come from footer-links.json, styles from /site-footer.css.
declare(strict_types=1);
require_once __DIR__ . '/offer-lib.php';

/**
 * $css: 'inline' puts the stylesheet in a <style> tag (pages whose CSP allows
 * inline styles), 'link' loads /site-footer.css (pages that only allow 'self').
 * $badge: show the small Product Hunt and Trustpilot badges (press pages).
 */
function chirpSiteFooter(string $css = 'inline', bool $badge = false): string
{
    $h = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $f = json_decode((string) @file_get_contents(__DIR__ . '/footer-links.json'), true);
    if (!is_array($f)) return '';
    $style = '';
    $file = __DIR__ . '/../site-footer.css';
    if ($css === 'link') {
        $style = '<link rel="stylesheet" href="/site-footer.css?v=' . (is_file($file) ? filemtime($file) : 1) . '">';
    } elseif (is_file($file)) {
        $style = '<style>' . file_get_contents($file) . '</style>';
    }
    $cols = '';
    foreach ($f['columns'] as $c) {
        $li = '';
        foreach ($c['links'] as [$href, $label]) $li .= '<li><a href="' . $h($href) . '">' . $h($label) . '</a></li>';
        $cols .= '<nav class="cf-col" aria-label="' . $h($c['title']) . '"><h2>' . $h($c['title']) . '</h2><ul>' . $li . '</ul></nav>';
    }
    $crisis = str_replace('988', '<a href="tel:988">988</a>', $h($f['crisis']));
    $ph = $badge ? '<p class="cf-badge"><a href="https://www.producthunt.com/products/chirp-7" target="_blank" rel="noopener noreferrer"><img src="/badges/product-hunt-neutral.svg" alt="Find Chirp on Product Hunt" width="141" height="37" loading="lazy"></a><a href="https://www.trustpilot.com/evaluate/playchirp.com" target="_blank" rel="noopener noreferrer"><img src="/badges/trustpilot.svg" alt="Review Chirp on Trustpilot" width="134" height="37" loading="lazy"></a></p>' : '';
    return $style . '<footer class="cf"><div class="cf-in"><div class="cf-top">'
        . '<div class="cf-brand"><a href="/" class="cf-logo" aria-label="Chirp home"><img src="/mascot-128.png" alt="" width="34" height="34"><span>Chirp</span></a>'
        . '<p class="cf-tag">' . $h($f['tagline']) . '</p><a class="cf-mail" href="mailto:' . $h($f['email']) . '">' . $h($f['email']) . '</a>' . $ph . '</div>'
        . $cols . '</div>'
        . '<div class="cf-crisis"><p>' . $crisis . '</p><a class="cf-help" href="/help/">Get help now</a></div>'
        . '<div class="cf-bottom"><p>© ' . chirpYear() . ' ' . $h($f['owner']) . '. All rights reserved.</p><p>' . $h($f['legal']) . '</p></div>'
        . '</div></footer>'
        // Anonymous visit-journey counts (same script as the Next pages; see /chirp-t.js).
        . '<script src="/chirp-t.js?v=1" data-auto="1" defer></script>';
}
