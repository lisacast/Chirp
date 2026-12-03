<?php
// Community Ambassador kit at playchirp.com/ambassadors/ : free, no password, hidden from search.
// Text lives in scripts/outreach_content.py (written to api/hub-content.php); files in api/hub-files/.
declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

$content = (@include __DIR__ . '/../api/hub-content.php') ?: [];
$kit = $content['ambassador'] ?? [];
$dir = __DIR__ . '/../api/hub-files';
$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

// Files this page may serve: the kit's images (and their JPG previews), Reels (and posters), printables (and previews).
$allowed = [];
foreach ($kit['images'] ?? [] as $f) { $allowed[$f] = 1; $allowed[preg_replace('/\.png$/', '.jpg', $f)] = 1; }
foreach ($kit['videos'] ?? [] as $f) { $allowed[$f] = 1; $allowed[preg_replace('/\.mp4$/', '.jpg', $f)] = 1; }
foreach ($kit['printables'] ?? [] as $p) { $allowed[$p['file']] = 1; $allowed[preg_replace('/\.pdf$/', '.jpg', $p['file'])] = 1; }
$allowed['press-chirp-logo.png'] = 1;

if (isset($_GET['f'])) kitFile((string) $_GET['f'], isset($_GET['save']), $allowed, $dir);
if (isset($_GET['zip'])) kitZip($allowed, $dir);

function kitFile(string $name, bool $save, array $allowed, string $dir): never {
    $name = basename($name);
    $path = $dir . '/' . $name;
    if (!isset($allowed[$name]) || !is_file($path)) { http_response_code(404); exit('Not found'); }
    $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'mp4' => 'video/mp4', 'pdf' => 'application/pdf'];
    $size = filesize($path);
    header('Content-Type: ' . ($types[pathinfo($name, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=86400');
    header('Accept-Ranges: bytes');
    if ($save) header('Content-Disposition: attachment; filename="' . $name . '"');
    $start = 0; $end = $size - 1;
    if (preg_match('/^bytes=(\d*)-(\d*)$/', (string) ($_SERVER['HTTP_RANGE'] ?? ''), $m)) {
        if ($m[1] === '' && $m[2] !== '') $start = max(0, $size - (int) $m[2]);
        else { $start = (int) $m[1]; if ($m[2] !== '') $end = min($end, (int) $m[2]); }
        if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: ' . ($end - $start + 1));
    $fh = fopen($path, 'rb');
    fseek($fh, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fh)) { $chunk = fread($fh, (int) min(65536, $left)); echo $chunk; $left -= strlen($chunk); }
    exit;
}

function kitZip(array $allowed, string $dir): never {
    if (!class_exists('ZipArchive')) { http_response_code(404); exit('Not available'); }
    $tmp = tempnam(sys_get_temp_dir(), 'kit');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    foreach (array_keys($allowed) as $n) {
        if (str_ends_with($n, '.jpg') && (is_file($dir . '/' . substr($n, 0, -4) . '.png') || is_file($dir . '/' . substr($n, 0, -4) . '.mp4') || is_file($dir . '/' . substr($n, 0, -4) . '.pdf'))) continue;
        if (is_file($dir . '/' . $n)) $zip->addFile($dir . '/' . $n, $n);
    }
    $zip->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="chirp-ambassador-kit.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}

$nonce = base64_encode(random_bytes(12));
header('Cache-Control: no-cache');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'nonce-$nonce'; img-src 'self'; media-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");

$u = fn($f, $save = false) => '/ambassadors/?f=' . rawurlencode($f) . ($save ? '&amp;save=1' : '');
$titles = [];
foreach ($content['images'] ?? [] as $im) $titles[$im['file']] = $im['title'];
foreach ($content['videos'] ?? [] as $v) $titles[$v['file']] = str_replace(' (Reel)', '', $v['title']);

$facts = '';
foreach ($kit['facts'] ?? [] as [$k, $v]) $facts .= '<div class="fact"><b>' . $h($k) . '</b><span>' . $h($v) . '</span></div>';

$posts = '';
foreach ($kit['posts'] ?? [] as $i => $p) {
    $posts .= '<article class="card post"><div class="top"><h3>' . $h($p['title']) . '</h3><span class="tag">' . $h($p['where']) . '</span></div>'
        . '<pre id="p' . $i . '" tabindex="0">' . $h($p['text']) . '</pre><button type="button" class="btn sm" data-copy="p' . $i . '">Copy post</button></article>';
}

$prints = '';
foreach ($kit['printables'] ?? [] as $p) {
    $prints .= '<article class="card print"><a href="' . $u($p['file']) . '" target="_blank" rel="noopener"><img src="' . $u(preg_replace('/\.pdf$/', '.jpg', $p['file'])) . '" alt="Preview of ' . $h($p['title']) . '" loading="lazy" width="600" height="776"></a>'
        . '<div><h3>' . $h($p['title']) . '</h3><p>' . $h($p['note']) . '</p><a class="btn sm" href="' . $u($p['file'], true) . '">⬇ Download PDF</a></div></article>';
}

$imgs = '';
foreach ($kit['images'] ?? [] as $f) {
    $imgs .= '<figure class="shot"><img src="' . $u(preg_replace('/\.png$/', '.jpg', $f)) . '" alt="' . $h($titles[$f] ?? 'Chirp image') . '" loading="lazy" width="540" height="540"><figcaption><b>' . $h($titles[$f] ?? '') . '</b><a class="btn sm" href="' . $u($f, true) . '">⬇ Download</a></figcaption></figure>';
}
$vids = '';
foreach ($kit['videos'] ?? [] as $f) {
    $vids .= '<figure class="shot vid"><video controls playsinline preload="none" poster="' . $u(preg_replace('/\.mp4$/', '.jpg', $f)) . '" src="' . $u($f) . '"></video><figcaption><b>' . $h($titles[$f] ?? '') . '</b><a class="btn sm" href="' . $u($f, true) . '">⬇ Download</a></figcaption></figure>';
}

$do = ''; foreach ($kit['guidelines_do'] ?? [] as $g) $do .= '<li>' . $h($g) . '</li>';
$dont = ''; foreach ($kit['guidelines_dont'] ?? [] as $g) $dont .= '<li>' . $h($g) . '</li>';

?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Chirp Ambassador kit</title><link rel="icon" href="/chirp-icon-v3.ico" sizes="any"><link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3">
<style>
:root{--ink:#14121f;--soft:#5d5a69;--page:#f7f6f2;--hair:#ebe9e3;--purple:#7b3ff2;--purple-deep:#6a2fe0;--yellow:#ffcd05;--lilac:#f1eaff;--sky:#e8f1ff;--mint:#e6f7ee;--blush:#ffeaf1;--cream:#fff8dc;--field:#faf9f6}
*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:12px}
body{margin:0;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--page);color:var(--ink);-webkit-font-smoothing:antialiased}
p,li{text-wrap:pretty}h1,h2,h3,.lead,.sub,.fact span,figcaption b,.print p,.rules li,footer p,.thanks p{text-wrap:balance}
a{color:var(--purple-deep)}
.wrap{max-width:1100px;margin:0 auto;padding:0 16px}
header.bar{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 0}
.brand{display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--ink);font-weight:800;font-size:22px}.brand img{width:36px;height:36px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--yellow);color:var(--ink);border:0;border-radius:999px;padding:10px 18px;font:800 15px system-ui,sans-serif;text-decoration:none;cursor:pointer;white-space:nowrap}
.btn.ghost{background:#fff;box-shadow:inset 0 0 0 2px var(--ink)}.btn.sm{padding:7px 14px;font-size:14px}.btn.ok{background:#1fb26b;color:#fff}
.top-grid{display:grid;grid-template-columns:1.3fr 1fr;gap:20px;align-items:start;margin:8px 0 4px}
.k{font-size:12.5px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--purple)}
h1{font-size:clamp(30px,5vw,44px);line-height:1.08;margin:6px 0 10px;letter-spacing:-.01em}
.lead{font-size:18px;line-height:1.5;margin:0 0 14px;color:#2d2a38}
.jump{display:flex;flex-wrap:wrap;gap:8px}.jump a{background:#fff;border:1px solid var(--hair);border-radius:999px;padding:6px 13px;font-size:14px;font-weight:700;color:var(--ink);text-decoration:none}
.card{background:#fff;border:1px solid var(--hair);border-radius:20px;padding:18px}
.facts{background:var(--lilac);border:0}.facts h2{font-size:20px;margin:0 0 6px}
.fact{display:grid;grid-template-columns:96px 1fr;gap:8px;padding:5px 0;border-top:1px solid rgba(106,47,224,.12);font-size:14.5px;line-height:1.4}.fact:first-of-type{border-top:0}
.fact b{font-size:11.5px;text-transform:uppercase;letter-spacing:.06em;color:var(--purple-deep);padding-top:2px}
section{margin:34px 0 0}.sechead{max-width:820px;margin-bottom:14px}.sechead h2{font-size:26px;margin:0 0 4px}.sub{margin:0;color:var(--soft)}
.posts{display:grid;gap:14px;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr));align-items:start}
.post{display:flex;flex-direction:column;gap:10px}.top{display:flex;flex-direction:column;align-items:flex-start;gap:4px}
.post h3{font-size:17px;margin:0;line-height:1.25}.tag{background:var(--field);border:1px solid var(--hair);border-radius:999px;padding:2px 9px;font-size:12px;font-weight:700;color:var(--soft)}
pre{margin:0;white-space:pre-wrap;word-wrap:break-word;font:15px/1.5 system-ui,sans-serif;background:var(--field);border:1px solid var(--hair);border-radius:12px;padding:12px;max-height:260px;overflow:auto}
.post .btn{align-self:flex-start}
.prints{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))}
.print{display:grid;grid-template-columns:150px 1fr;gap:16px;align-items:center}.print img{width:100%;height:auto;border-radius:10px;border:1px solid var(--hair);display:block}
.print h3{margin:0 0 4px;font-size:19px}.print p{margin:0 0 10px;color:var(--soft);font-size:15px}
.shots{display:grid;gap:14px;grid-template-columns:repeat(auto-fill,minmax(min(100%,250px),1fr))}
.shot{margin:0;background:#fff;border:1px solid var(--hair);border-radius:18px;overflow:hidden}.shot img,.shot video{display:block;width:100%;height:auto;aspect-ratio:1;object-fit:cover;background:#eee}.vid video{aspect-ratio:9/16}
.shot figcaption{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 12px}.shot figcaption b{font-size:14.5px;line-height:1.3}
.vids{grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr))}
.rules{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr))}.rules h3{margin:0 0 6px;font-size:18px}.rules ul{margin:0;padding-left:20px}.rules li{margin-bottom:5px}
.do{background:var(--mint);border:0}.dont{background:var(--blush);border:0}
.thanks{display:flex;gap:16px;align-items:center;background:var(--cream);border:0;margin-top:34px}.thanks img{width:64px;height:64px}.thanks p{margin:0}
footer{margin-top:28px;border-top:1px solid var(--hair);padding:16px 0 36px;font-size:13.5px;color:var(--soft)}footer p{margin:3px 0}
@media (max-width:820px){.top-grid{grid-template-columns:1fr}.print{grid-template-columns:110px 1fr}}
</style></head><body>
<div class="wrap">
<header class="bar"><a class="brand" href="/"><img src="/mascot-128.png" alt="" width="36" height="36">Chirp</a><a class="btn ghost sm" href="/">Visit playchirp.com</a></header>
<div class="top-grid">
  <div>
    <div class="k">Community Ambassador kit</div>
    <h1>Share Chirp with your community</h1>
    <p class="lead"><?= $h($kit['intro'] ?? '') ?></p>
    <div class="jump"><a href="#posts">Posts to copy</a><a href="#printables">Free printables</a><a href="#images">Images</a><a href="#reels">Reels</a><a href="#guidelines">Guidelines</a><?php if (class_exists('ZipArchive')): ?><a href="/ambassadors/?zip=1">⬇ Everything (zip)</a><?php endif; ?></div>
  </div>
  <div class="card facts"><h2>Chirp in a nutshell</h2><?= $facts ?></div>
</div>

<section id="posts"><div class="sechead"><h2>Posts to copy</h2><p class="sub">Ready-to-post captions for groups, pages and Reels. Tap Copy, paste and edit them so they sound like you.</p></div><div class="posts"><?= $posts ?></div></section>

<section id="printables"><div class="sechead"><h2>Free printables</h2><p class="sub">Free to print, post on a board or share as a file. Chirp doesn’t sell printables, so these are simply a thank-you to your community.</p></div><div class="prints"><?= $prints ?></div></section>

<section id="images"><div class="sechead"><h2>Images for posts</h2><p class="sub">Square images, 1080 × 1080, for feeds and groups. Please keep the Chirp name and web address in view when you crop or resize them.</p></div><div class="shots"><?= $imgs ?></div></section>

<section id="reels"><div class="sechead"><h2>Reels and Stories</h2><p class="sub">Silent vertical videos, 15 to 20 seconds each, with all the words on screen so they work with the sound off.</p></div><div class="shots vids"><?= $vids ?></div></section>

<section id="guidelines"><div class="sechead"><h2>Sharing guidelines</h2><p class="sub">A few simple rules that keep posts kind and honest, and make it clear that Chirp is a skills app, not therapy.</p></div>
<div class="rules"><div class="card do"><h3>Please do</h3><ul><?= $do ?></ul></div><div class="card dont"><h3>Please don’t</h3><ul><?= $dont ?></ul></div></div></section>

<div class="card thanks"><img src="/mascot-128.png" alt="" width="64" height="64"><p><b>Thank you for sharing Chirp.</b> Questions, or want a free account to try it yourself first? Email <a href="mailto:support@playchirp.com">support@playchirp.com</a> and a real person will get back to you.</p></div>

<footer><p>Chirp is an educational skills app, not a medical service. If you’re in crisis, call or text 988 in the US, or text HOME to 741741.</p><p>© <?= date('Y') ?> NewPath Innovations · <a href="/terms/">Terms</a> · <a href="/privacy/">Privacy</a></p></footer>
</div>
<script nonce="<?= $h($nonce) ?>">document.addEventListener("click",function(e){var b=e.target.closest("[data-copy]");if(!b)return;var t=document.getElementById(b.dataset.copy).textContent,o=b.textContent;function d(){b.textContent="Copied ✓";b.classList.add("ok");setTimeout(function(){b.textContent=o;b.classList.remove("ok")},1600)}if(navigator.clipboard&&window.isSecureContext)navigator.clipboard.writeText(t).then(d,d);else{var a=document.createElement("textarea");a.value=t;document.body.appendChild(a);a.select();try{document.execCommand("copy")}catch(x){}a.remove();d()}})</script>
</body></html>
