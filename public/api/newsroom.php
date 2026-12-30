<?php
// Public press room at playchirp.com/newsroom: every news release, publish-ready articles,
// images and logos anyone can use. No password, no form, nothing stored.
// The password-protected press kit and exclusive-article request form stay at /press.
// Unreleased announcements and partnership drafts from the media library are never shown here.
declare(strict_types=1);
require_once __DIR__ . '/press-lib.php';
require_once __DIR__ . '/press-view.php';
require_once __DIR__ . '/og-lib.php';
if (is_file(__DIR__ . '/offer-lib.php')) require_once __DIR__ . '/offer-lib.php';

// Never cached by SiteGround: scheduled releases must show up at their exact minute.
header('Cache-Control: private, no-cache, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
$nonce = base64_encode(random_bytes(12));
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'self' 'nonce-$nonce'; connect-src 'self'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$p = pressContent();
$usage = 'Free to republish in full or in part with credit to Chirp and a link to playchirp.com. Please keep the crisis line sentence.';

// Publish-ready pieces from the media library (status "ready" only).
$library = [];
foreach (((@include __DIR__ . '/hub-content.php') ?: [])['media_library'] ?? [] as $a) {
    if (($a['status'] ?? '') !== 'ready' || empty($a['body'])) continue;
    $library[] = ['slug' => 'lib-' . $a['slug'], 'title' => $a['title'], 'dek' => $a['dek'], 'body' => $a['body'], 'sources' => $a['sources'] ?? [], 'full' => $a['full']];
}
$docs = [];
foreach (array_merge($p['releases'] ?? [], $p['features'] ?? [], $library) as $d) $docs[$d['slug']] = $d;

if (isset($_GET['dl'])) pressTextDownload((string) $_GET['dl'], $docs);
if (isset($_GET['img'])) pressImage((string) $_GET['img'], isset($_GET['save']));

// One article or release on its own page, so it can be shared with a proper link preview.
if (isset($_GET['a']) && isset($docs[(string) $_GET['a']])) {
    $d = $docs[(string) $_GET['a']];
    $url = 'https://playchirp.com/newsroom/?a=' . rawurlencode($d['slug']);
    $isRelease = in_array($d, $p['releases'] ?? [], true);
    $src = '';
    if (!empty($d['sources'])) {
        $src = '<h2 class="srch">Sources</h2><ol class="src">';
        foreach ($d['sources'] as $x) $src .= '<li>' . $h($x) . '</li>';
        $src .= '</ol>';
    }
    $e = 'rawurlencode';
    $share = '<div class="row share"><a class="btn sm" href="https://www.facebook.com/sharer/sharer.php?u=' . $e($url) . '" target="_blank" rel="noopener">Share on Facebook</a>'
        . '<a class="btn sm ghost" href="https://www.linkedin.com/sharing/share-offsite/?url=' . $e($url) . '" target="_blank" rel="noopener">LinkedIn</a>'
        . '<a class="btn sm ghost" href="mailto:?subject=' . $e($d['title']) . '&amp;body=' . $e($d['title'] . "\n" . $url) . '">Email</a>'
        . '<button class="btn sm ghost" type="button" data-copy="' . $h($d['slug']) . '">Copy text</button></div>';
    // A release can end with its own next step ('cta': heading, text, link, button).
    $cta = '<section class="card tint" style="margin-top:22px"><h2>' . (!empty($d['cta'])
        ? $h($d['cta'][0]) . '</h2><p>' . $h($d['cta'][1]) . '</p><div class="row"><a class="btn sm" href="' . $h($d['cta'][2]) . '">' . $h($d['cta'][3]) . '</a><a class="btn sm ghost" href="/start/">See how Chirp works</a></div>'
        : 'Want to try the skills?</h2><p>Chirp is a friendly DBT skills coach for ages 13 and up. Tell it what\'s going on and it walks you through a skill that fits.</p><div class="row"><a class="btn sm" href="/start/">See how Chirp works</a><a class="btn sm ghost" href="/join/">Start a ' . (function_exists('chirpTrialDays') ? chirpTrialDays() : 14) . '-day free trial</a></div>') . '</section>';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . $h($d['title']) . ' · Chirp</title><meta name="description" content="' . $h($d['dek']) . '">'
        . '<link rel="icon" href="/chirp-icon-v3.ico" sizes="any"><link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3"><link rel="canonical" href="' . $h($url) . '">'
        . chirpOgTags($url, $d['title'], $d['dek'], 'chirp-og-news.png', 'Chirp press room')
        . '<style>' . pressCss() . '.one{max-width:720px;margin:0 auto;padding:18px 0 8px}.one h1{font-size:clamp(28px,6vw,40px);line-height:1.15;margin:6px 0 10px}.one .dek{font-size:18px;line-height:1.35}.one .body{font-size:17px;line-height:1.4}.one .body h4{font-size:18px}.srch{font-size:18px;margin:22px 0 8px}.share{margin:14px 0 18px}.back{font-weight:700;font-size:15px}</style></head><body>'
        . '<header class="bar"><a class="brand" href="/"><img src="/mascot-128.png" alt="" width="36" height="36"><b>Chirp</b></a><a class="btn ghost sm" href="/learn/">Read free DBT articles</a></header><main><article class="one">'
        . '<a class="back" href="/newsroom/#' . ($isRelease ? 'releases' : 'articles') . '">← All news and articles</a>'
        . '<div class="kind" style="margin-top:14px">' . ($isRelease ? 'News release' : 'Article') . (!empty($d['date']) ? ' · ' . $h($d['date']) : '') . '</div>'
        . '<h1>' . $h($d['title']) . '</h1><p class="dek">' . $h($d['dek']) . '</p>' . $share
        . '<div class="body">' . pressFormat($h, $d['body']) . $src . '</div>' . $share
        . '<p class="note">' . $h($usage) . '</p>'
        . '<textarea hidden id="t-' . $h($d['slug']) . '">' . $h($d['full']) . '</textarea>'
        . $cta
        . '</article></main>' . pressFoot() . pressScript() . '<script src="/pro?asset=tidy&amp;v=3"></script></body></html>';
    exit;
}

$facts = '';
foreach (array_slice($p['facts'] ?? [], 0, 10) as $f) $facts .= '<div class="fact"><b>' . $h($f['k']) . '</b><span>' . $h($f['v']) . '</span></div>';

$o = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
    . '<title>Press room · Chirp</title><meta name="description" content="News releases, articles, images and logos for Chirp, the DBT skills app for ages 13 and up. Free to use with credit to Chirp.">'
    . '<link rel="icon" href="/chirp-icon-v3.ico" sizes="any"><link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3"><link rel="canonical" href="https://playchirp.com/newsroom/">'
    . chirpOgTags('https://playchirp.com/newsroom/', 'Chirp press room: news, articles and images', 'News releases, articles, images and logos for Chirp, the DBT skills app. Free to use in stories and posts, with credit to Chirp and a link.', 'chirp-og-news.png', 'Chirp press room: news, articles and images')
    . '<style>' . pressCss() . '.nr-top{padding:18px 0 4px;max-width:860px}.nr-contact{display:flex;flex-wrap:wrap;gap:8px 18px;align-items:center;margin-top:14px;font-size:15px}.lib .doc h3{font-size:18px}</style></head><body>'
    . '<header class="bar"><a class="brand" href="/"><img src="/mascot-128.png" alt="" width="36" height="36"><b>Chirp</b></a><a class="btn ghost sm" href="/">Visit playchirp.com</a></header><main>';

$o .= '<section class="nr-top"><div class="k">Press room</div><h1>Chirp news, articles and images</h1>'
    . '<p class="lead">' . $h($p['oneliner'] ?? '') . ' Everything here is free to use in stories, newsletters and posts about Chirp, with credit to Chirp and a link to playchirp.com.</p>'
    . '<nav class="jump" aria-label="On this page"><a href="#releases">News releases</a><a href="#articles">Articles</a><a href="#images">Images and logos</a><a href="#facts">Quick facts</a><a href="#contact">Press contact</a></nav></section>';

$o .= pressDocs($h, 'releases', 'News releases', 'Official announcements from Chirp, newest first. Use them in full or in part, and please keep the crisis line sentence.', $p['releases'] ?? [], 'News release', '/newsroom/');
$o .= pressDocs($h, 'articles', 'Articles about Chirp', $usage . ' Research cited is about DBT skills, not a trial of Chirp itself.', array_merge($p['features'] ?? [], $library), 'Article', '/newsroom/');

$imgs = '';
foreach ($p['media'] ?? [] as $m) {
    $u = '/newsroom/?img=' . rawurlencode($m['file']);
    $imgs .= '<figure class="shot"><a href="' . $h($u) . '"><img src="' . $h($u) . '" alt="' . $h($m['title'] . ': ' . $m['note']) . '" loading="lazy" width="540" height="540"></a>'
        . '<figcaption><b>' . $h($m['title']) . '</b><span>' . $h($m['note']) . '</span><a class="btn sm" href="' . $h($u . '&save=1') . '">Download</a></figcaption></figure>';
}
$o .= '<section id="images" class="sec"><div class="sechead"><h2>Images and logos</h2><p class="sub">Square images, 1080 × 1080, plus the Chirp logo, bird and banner. Tap any image to see it full size. Please keep the Chirp name and web address in view when you crop or resize them.</p></div>'
    . '<div class="shots">' . $imgs . '</div>' . pressLogos($h, $p['logos'] ?? [], '/newsroom/') . '</section>';

$o .= '<section id="facts" class="card"><h2>Quick facts</h2><div class="facts">' . $facts . '</div></section>';

$o .= '<section id="contact" class="card tint"><h2>Press contact</h2><p>For interviews, an exclusive article, a free review account or anything else, email <a href="mailto:support@playchirp.com">support@playchirp.com</a>.</p>'
    . '<div class="nr-contact"><span>Partnerships: <a href="mailto:partners@playchirp.com">partners@playchirp.com</a></span><span>For clinicians and programs: <a href="/plus">playchirp.com/plus</a></span><span>Journalists with a press password: <a href="/press">press kit</a></span></div></section>';

echo $o . '</main>' . pressFoot() . pressScript() . '<script src="/pro?asset=tidy&amp;v=3"></script></body></html>';
