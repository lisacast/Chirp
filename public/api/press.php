<?php
// Public press page at playchirp.com/press: quick facts and a request form for journalists,
// bloggers and clinicians. A request is saved for the owner and emailed to support@playchirp.com.
// If they ask for an exclusive article, Claude drafts one for the owner to review first.
// Nothing is ever sent to the requester automatically.
declare(strict_types=1);
require_once __DIR__ . '/press-lib.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
$nonce = base64_encode(random_bytes(12));
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; script-src 'self' 'nonce-$nonce'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

// The owner asked for this page to be behind a simple shared password.
const PRESS_PASSWORD = 'dbt';
$pass = hash('sha256', 'chirp-press|' . PRESS_PASSWORD);
$secure = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['do'] ?? '') === 'unlock') {
    $ok = !chirpThrottle('presspw', 10) && hash_equals(PRESS_PASSWORD, strtolower(trim((string) ($_POST['pw'] ?? ''))));
    if ($ok) {
        setcookie('chirp_press', $pass, ['expires' => time() + 60 * 86400, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
        header('Location: /press', true, 303);
        exit;
    }
    echo pressLockPage($h, true);
    exit;
}
if (!hash_equals($pass, (string) ($_COOKIE['chirp_press'] ?? ''))) {
    header('X-Robots-Tag: noindex');
    echo pressLockPage($h, false);
    exit;
}
if (isset($_GET['dl'])) pressTextDownload((string) $_GET['dl']);
if (isset($_GET['img'])) pressImage((string) $_GET['img'], isset($_GET['save']));

$in = fn(string $k, int $max) => mb_substr(trim(str_replace(["\r\n", "\r"], "\n", (string) ($_POST[$k] ?? ''))), 0, $max);
$errors = [];
$done = false;
$v = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $v = [
        'name' => $in('name', 120), 'email' => $in('email', 200), 'outlet' => $in('outlet', 160), 'url' => $in('url', 300),
        'role' => $in('role', 60), 'type' => $in('type', 20), 'audience' => $in('audience', 400), 'topic' => $in('topic', 1200),
        'length' => $in('length', 20), 'deadline' => $in('deadline', 60), 'notes' => $in('notes', 1500),
    ];
    $bot = trim((string) ($_POST['website'] ?? '')) !== '' || (time() - (int) ($_POST['t'] ?? 0)) < 4;
    if ($v['name'] === '') $errors[] = 'Please add your name.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please add an email address we can reply to.';
    if ($v['outlet'] === '') $errors[] = 'Please add your outlet, blog, show or practice.';
    if (!isset(PRESS_TYPES[$v['type']])) $errors[] = 'Please choose what you would like.';
    if (!in_array($v['role'], PRESS_ROLES, true)) $v['role'] = 'Other';
    if (!isset(PRESS_LENGTHS[$v['length']])) $v['length'] = 'standard';
    if ($v['type'] === 'article' && mb_strlen($v['topic']) < 10) $errors[] = 'Tell us a little about the topic or angle you have in mind.';
    if ($v['url'] !== '' && !preg_match('~^https?://~i', $v['url'])) $v['url'] = 'https://' . $v['url'];

    if (!$errors && !$bot) {
        if (chirpThrottle('press', 3) || pressRecentCount(86400) >= 25) {
            $errors[] = 'We’re getting a lot of requests right now. Please email support@playchirp.com and we’ll take it from there.';
        } else {
            $r = $v + ['id' => gmdate('Ymd') . '-' . bin2hex(random_bytes(4)), 'created' => gmdate('c'), 'status' => 'new', 'article' => null, 'error' => '', 'owner_notes' => ''];
            pressSave($r);
            chirpCount(['press_request' => 1]);
            $done = true;
            // Answer the visitor right away, then draft and email in the background.
            ob_start();
            echo pressPage($h, $v, [], true);
            header('Content-Length: ' . ob_get_length());
            header('Connection: close');
            ob_end_flush();
            @flush();
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            ignore_user_abort(true);
            @set_time_limit(300);
            pressProcess($r);
            exit;
        }
    } elseif ($bot && !$errors) {
        $done = true; // quietly accept and drop
    }
}

echo pressPage($h, $v, $errors, $done);

function pressPage(callable $h, array $v, array $errors, bool $done): string {
    $p = pressContent();
    $sel = fn($name, $opts, $cur) => '<select name="' . $name . '" class="field">' . implode('', array_map(fn($k, $l) => '<option value="' . $h(is_int($k) ? $l : $k) . '"' . (((string) (is_int($k) ? $l : $k)) === $cur ? ' selected' : '') . '>' . $h($l) . '</option>', array_keys($opts), $opts)) . '</select>';
    $val = fn($k) => $h($v[$k] ?? '');
    $facts = '';
    foreach (array_slice($p['facts'] ?? [], 0, 14) as $f) $facts .= '<div class="fact"><b>' . $h($f['k']) . '</b><span>' . $h($f['v']) . '</span></div>';

    $o = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Press and media · Chirp</title><meta name="description" content="Press information for Chirp, the DBT skills app, and a form to request an interview, images or an exclusive article.">'
        . '<link rel="icon" href="/chirp-icon-v3.ico" sizes="any"><link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3"><link rel="canonical" href="https://playchirp.com/press">'
        . '<meta property="og:title" content="Press and media · Chirp"><meta property="og:image" content="https://playchirp.com/og/chirp-og.png">'
        . '<style>' . pressCss() . '</style></head><body>'
        . '<header class="bar"><a class="brand" href="/"><img src="/mascot-128.png" alt="" width="36" height="36"><b>Chirp</b></a><a class="btn ghost sm" href="/">Visit playchirp.com</a></header><main>';

    if ($done) {
        return $o . '<section class="card done"><img src="/mascot-128.png" alt="" width="72" height="72"><h1>Thank you, we’ve got it!</h1>'
            . '<p>Your request is with Lisa and the Chirp team. We’ll reply to the email address you gave us, and if you asked for an exclusive article, it will be written just for your outlet and reviewed by Lisa before it comes to you.</p>'
            . '<p class="sub">Anything else in the meantime? Email <a href="mailto:support@playchirp.com">support@playchirp.com</a>.</p><a class="btn" href="/">Back to playchirp.com</a></section></main>' . pressFoot() . '<script src="/pro?asset=tidy&amp;v=3"></script></body></html>';
    }

    $o .= '<section class="top"><div class="hero"><div class="k">Press and media</div><h1>Sharing the Chirp story</h1><p class="lead">' . $h($p['oneliner'] ?? '') . ' Journalists, bloggers, podcasters and clinicians are warmly welcome here.</p>'
        . '<nav class="jump" aria-label="On this page"><a href="#releases">Press releases</a><a href="#articles">Articles</a><a href="#images">Images</a><a href="#facts">Quick facts</a><a href="#request">Request something</a></nav></div>'
        . '<div class="card tint offer"><h2>What we can offer you</h2><ul class="ticks">'
        . '<li><b>An exclusive article</b> written just for your outlet, never published anywhere else and yours to edit</li>'
        . '<li><b>An interview</b> with Chirp creator Lisa Davis</li>'
        . '<li><b>Images and logos</b>, including app visuals, the Chirp bird and a photo of Chirp’s creator</li>'
        . '<li><b>A free account</b> so you can try every part of Chirp yourself</li></ul>'
        . '<p class="sub">Prefer email? Write to <a href="mailto:support@playchirp.com">support@playchirp.com</a>. For partnerships, <a href="mailto:partners@playchirp.com">partners@playchirp.com</a>.</p></div></section>';

    $o .= pressDocs($h, 'releases', 'Press releases', 'Three ready-to-publish announcements introducing Chirp. Use them in full or in part, and keep the crisis line sentence.', $p['releases'] ?? [], 'Press release');
    $o .= pressDocs($h, 'articles', 'Articles about Chirp', 'Three ready-to-run articles on Chirp’s features and the research behind them, with sources. Free to republish with credit to Chirp and a link to playchirp.com.', $p['features'] ?? [], 'Article');

    $imgs = '';
    foreach ($p['media'] ?? [] as $m) {
        $u = '/press?img=' . rawurlencode($m['file']);
        $imgs .= '<figure class="shot"><a href="' . $h($u) . '"><img src="' . $h($u) . '" alt="' . $h($m['title'] . ': ' . $m['note']) . '" loading="lazy" width="540" height="540"></a>'
            . '<figcaption><b>' . $h($m['title']) . '</b><span>' . $h($m['note']) . '</span><a class="btn sm" href="' . $h($u . '&save=1') . '">Download</a></figcaption></figure>';
    }
    $logos = '';
    foreach ($p['logos'] ?? [] as $l) $logos .= '<a class="chip" href="/press?img=' . $h(rawurlencode($l['file'])) . '&amp;save=1">' . $h($l['title']) . '</a>';
    $o .= '<section id="images" class="sec"><div class="sechead"><h2>Images for articles and social posts</h2><p class="sub">Six square images, 1080 × 1080, free to use with stories about Chirp. Please keep the Chirp name and web address in view when you crop or resize them.</p></div>'
        . '<div class="shots">' . $imgs . '</div><div class="logos"><b>Logos and photos</b>' . $logos . '</div></section>';

    $o .= '<section id="facts" class="card"><h2>Quick facts</h2><div class="facts">' . $facts . '</div></section>';

    $o .= '<section class="card form" id="request"><h2>Request something from Chirp</h2><p class="sub">It takes about two minutes. A real person reads every request before anything is sent to you.</p>';
    if ($errors) $o .= '<div class="err" role="alert">' . implode('<br>', array_map($h, $errors)) . '</div>';
    $o .= '<form method="post" action="/press#request" novalidate>'
        . '<input type="hidden" name="t" value="' . time() . '"><div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>'
        . '<div class="two"><label>Your name<input class="field" name="name" value="' . $val('name') . '" autocomplete="name" required></label>'
        . '<label>Email<input class="field" type="email" name="email" value="' . $val('email') . '" autocomplete="email" required></label></div>'
        . '<div class="two"><label>Outlet, blog, show or practice<input class="field" name="outlet" value="' . $val('outlet') . '" required></label>'
        . '<label>Website <span class="opt">(optional)</span><input class="field" name="url" value="' . $val('url') . '" inputmode="url"></label></div>'
        . '<div class="two"><label>You are a…' . $sel('role', PRESS_ROLES, $v['role'] ?? '') . '</label>'
        . '<label>What would you like?' . $sel('type', PRESS_TYPES, $v['type'] ?? 'article') . '</label></div>'
        . '<label>Who reads, listens or watches?<input class="field" name="audience" value="' . $val('audience') . '" placeholder="For example: parents of teens, school counselors, wellness readers"></label>'
        . '<label>Topic or angle you have in mind<textarea class="field" name="topic" rows="3" placeholder="For example: how teens can practice coping skills between therapy sessions">' . $val('topic') . '</textarea></label>'
        . '<div class="two"><label>Article length' . $sel('length', PRESS_LENGTHS, $v['length'] ?? 'standard') . '</label>'
        . '<label>Deadline <span class="opt">(optional)</span><input class="field" name="deadline" value="' . $val('deadline') . '" placeholder="For example: January 15"></label></div>'
        . '<label>Anything else? <span class="opt">(optional)</span><textarea class="field" name="notes" rows="3">' . $val('notes') . '</textarea></label>'
        . '<button class="btn big">Send my request</button><p class="fine">We use your details only to reply to this request. See our <a href="/privacy/">privacy policy</a>.</p></form></section>';
    return $o . '</main>' . pressFoot() . pressScript() . '<script src="/pro?asset=tidy&amp;v=3"></script></body></html>';
}

// One section of ready-to-use documents (press releases or articles) with read, copy and download.
function pressDocs(callable $h, string $id, string $title, string $intro, array $docs, string $kind): string {
    $o = '<section id="' . $id . '" class="sec"><div class="sechead"><h2>' . $h($title) . '</h2><p class="sub">' . $h($intro) . '</p></div><div class="docs">';
    foreach ($docs as $d) {
        $src = '';
        if (!empty($d['sources'])) {
            $src = '<h4>Sources</h4><ol class="src">';
            foreach ($d['sources'] as $x) $src .= '<li>' . $h($x) . '</li>';
            $src .= '</ol>';
        }
        $o .= '<article class="card doc"><div class="kind">' . $h($kind) . '</div><h3>' . $h($d['title']) . '</h3><p class="dek">' . $h($d['dek']) . '</p>'
            . '<details><summary>Read it here</summary><div class="body">' . pressFormat($h, $d['body']) . $src . '</div></details>'
            . '<div class="row"><button class="btn sm" type="button" data-copy="' . $h($d['slug']) . '">Copy text</button><a class="btn sm ghost" href="/press?dl=' . $h($d['slug']) . '">Download .txt</a></div>'
            . '<textarea hidden id="t-' . $h($d['slug']) . '">' . $h($d['full']) . '</textarea></article>';
    }
    return $o . '</div></section>';
}

// Turns the plain-text body into simple HTML: **Subhead**, *italic note*, and • bullet lines.
function pressFormat(callable $h, string $body): string {
    $out = '';
    foreach (preg_split("/\n{2,}/", trim($body)) as $para) {
        $lines = explode("\n", $para);
        if (preg_match('/^\*\*(.+)\*\*$/', $para, $m)) { $out .= '<h4>' . $h($m[1]) . '</h4>'; continue; }
        if (preg_match('/^\*(.+)\*$/s', $para, $m)) { $out .= '<p class="note">' . $h($m[1]) . '</p>'; continue; }
        $bul = array_filter($lines, fn($l) => str_starts_with($l, '• '));
        if ($bul) {
            foreach ($lines as $l) if (!str_starts_with($l, '• ')) $out .= '<p>' . $h($l) . '</p>';
            $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . $h(substr($l, strlen('• '))) . '</li>', $bul)) . '</ul>';
            continue;
        }
        $out .= '<p>' . $h($para) . '</p>';
    }
    return $out;
}

function pressAllDocs(): array {
    $p = pressContent();
    $all = [];
    foreach (array_merge($p['releases'] ?? [], $p['features'] ?? []) as $d) $all[$d['slug']] = $d;
    return $all;
}

function pressTextDownload(string $slug): never {
    $d = pressAllDocs()[$slug] ?? null;
    if (!$d) { http_response_code(404); exit('Not found'); }
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="chirp-' . preg_replace('/[^a-z0-9-]/', '', $slug) . '.txt"');
    echo $d['full'];
    exit;
}

function pressImage(string $file, bool $save): never {
    $p = pressContent();
    $ok = array_merge(array_column($p['media'] ?? [], 'file'), array_column($p['logos'] ?? [], 'file'));
    $path = __DIR__ . '/hub-files/' . basename($file);
    if (!in_array($file, $ok, true) || !is_file($path)) { http_response_code(404); exit('Not found'); }
    header('Content-Type: ' . (str_ends_with($file, '.jpg') ? 'image/jpeg' : 'image/png'));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    if ($save) header('Content-Disposition: attachment; filename="' . basename($file) . '"');
    readfile($path);
    exit;
}

function pressScript(): string {
    return '<script nonce="' . $GLOBALS['nonce'] . '">document.addEventListener("click",function(e){var b=e.target.closest("[data-copy]");if(!b)return;var t=document.getElementById("t-"+b.dataset.copy).value;navigator.clipboard.writeText(t).then(function(){var o=b.textContent;b.textContent="Copied ✓";setTimeout(function(){b.textContent=o},1800)})})</script>';
}

function pressLockPage(callable $h, bool $wrong): string {
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Press and media · Chirp</title><link rel="icon" href="/chirp-icon-v3.ico" sizes="any"><style>' . pressCss() . '</style></head><body>'
        . '<header class="bar"><a class="brand" href="/"><img src="/mascot-128.png" alt="" width="36" height="36"><b>Chirp</b></a></header><main>'
        . '<form class="card done" method="post" action="/press"><img src="/mascot-128.png" alt="" width="72" height="72"><h1>Press and media</h1>'
        . '<p>This page is for journalists, bloggers and clinicians working with Chirp. Please enter the password you were given.</p>'
        . ($wrong ? '<div class="err" role="alert">That password isn’t right. Please try again, or email support@playchirp.com.</div>' : '')
        . '<input type="hidden" name="do" value="unlock"><label style="text-align:left">Password<input class="field" type="password" name="pw" autocomplete="off" required autofocus></label>'
        . '<button class="btn big">Open the press page</button>'
        . '<p class="sub" style="margin-top:14px">Don’t have it? Email <a href="mailto:support@playchirp.com">support@playchirp.com</a>.</p></form></main>' . pressFoot() . '<script src="/pro?asset=tidy&amp;v=3"></script></body></html>';
}

function pressFoot(): string {
    return '<footer><p class="ph"><a href="https://www.producthunt.com/products/chirp-7" target="_blank" rel="noopener noreferrer"><img src="/badges/product-hunt.svg" alt="Find Chirp on Product Hunt" width="250" height="54" loading="lazy"></a></p><p>Chirp is an educational skills app, not a medical service. If you’re in crisis, call or text 988 in the US, or text HOME to 741741.</p><p>© ' . date('Y') . ' NewPath Innovations · <a href="/terms/">Terms</a> · <a href="/privacy/">Privacy</a></p></footer>';
}

function pressCss(): string {
    return ':root{--ink:#14121f;--soft:#5d5a69;--page:#f7f6f2;--hair:#e7e4dc;--purple:#7b3ff2;--purple-deep:#6a2fe0;--yellow:#ffcd05;--lilac:#f1eaff;--field:#faf9f6;--coral:#c81e4a}
*{box-sizing:border-box}body{margin:0;font:17px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--page);color:var(--ink);-webkit-font-smoothing:antialiased}
h1,h2{line-height:1.1;letter-spacing:-.015em;text-wrap:balance;margin:0 0 12px}h1{font-size:clamp(32px,6vw,48px);font-weight:850}h2{font-size:24px;font-weight:800}p,li{text-wrap:pretty}a{color:var(--purple-deep)}
.bar{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;max-width:1080px;margin:0 auto}.brand{display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--ink);font-size:22px}
main{max-width:1080px;margin:0 auto;padding:8px 16px 40px}
.top{display:grid;gap:20px;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);align-items:start;padding:18px 0 8px}.top .card{margin:0}.hero{padding:6px 0 0}.jump{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.jump a{font-size:14px;font-weight:700;text-decoration:none;padding:6px 12px;border-radius:999px;background:#fff;border:1px solid var(--hair);color:var(--ink)}.jump a:hover{border-color:var(--purple)}.k{font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--purple);margin-bottom:8px}.lead{font-size:19px;max-width:62ch;margin:0;color:#2d2a3a}
.card{background:#fff;border:1px solid var(--hair);border-radius:22px;padding:22px;margin-bottom:16px}.card.tint{background:var(--lilac);border-color:#e1d4ff}
p,li,summary{text-wrap:pretty}h1,h2,h3,.lead,.dek,.sub,.ticks li,.fact span,.fact,footer p,label{text-wrap:balance}.offer h2{font-size:21px;margin-bottom:6px}.offer .ticks{margin-bottom:8px}.offer .ticks li{padding:5px 0 5px 30px;line-height:1.4;font-size:16px}.offer .ticks li:before{top:5px}.offer .sub{margin:0;font-size:14.5px}.sec{margin:34px 0 8px}.sechead{max-width:860px;margin-bottom:14px}.sechead h2{margin-bottom:6px}.sechead .sub{margin:0}.docs{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));align-items:start}.doc{margin:0;padding:20px}.kind{font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--purple);margin-bottom:6px}.doc h3{font-size:19px;line-height:1.25;margin:0 0 8px;text-wrap:balance}.dek{font-size:15px;line-height:1.45;color:var(--soft);margin:0 0 12px}details{border-top:1px solid var(--hair);padding-top:10px;margin-bottom:12px}summary{cursor:pointer;font-weight:700;color:var(--purple-deep);font-size:15px}.body{font-size:15.5px;line-height:1.55;padding-top:6px}.body p{margin:0 0 10px}.body h4{font-size:15px;margin:16px 0 6px}.body ul{margin:0 0 10px;padding-left:20px}.body li{margin-bottom:4px}.note{font-style:italic;color:var(--soft);font-size:14px}.src{font-size:13px;line-height:1.45;color:var(--soft);padding-left:22px;margin:0}.src li{margin-bottom:5px}.row{display:flex;flex-wrap:wrap;gap:8px}.shots{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr))}.shot{margin:0;background:#fff;border:1px solid var(--hair);border-radius:18px;overflow:hidden}.shot img{display:block;width:100%;height:auto;aspect-ratio:1}.shot figcaption{display:flex;flex-direction:column;gap:2px;padding:10px 14px 12px}.shot figcaption b{font-size:15px}.shot figcaption span{text-wrap:balance;font-size:13.5px;color:var(--soft);line-height:1.35}.shot .btn{align-self:flex-start;margin-top:8px;padding:6px 14px;font-size:14px}.logos{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:14px;font-size:15px}.logos b{margin-right:4px}.chip{font-size:14px;font-weight:700;text-decoration:none;padding:6px 12px;border-radius:999px;background:var(--lilac);color:var(--purple-deep)}.facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));column-gap:28px}
.fact{display:grid;grid-template-columns:130px 1fr;gap:10px;padding:6px 0;border-bottom:1px solid var(--hair);font-size:14.5px;line-height:1.4}.fact b{font-size:12px;line-height:1.5;text-transform:uppercase;letter-spacing:.06em;color:var(--purple-deep)}
.ticks{list-style:none;padding:0;margin:0 0 14px}.ticks li{padding:8px 0 8px 30px;position:relative}.ticks li:before{content:"✓";position:absolute;left:0;top:7px;width:22px;height:22px;border-radius:50%;background:var(--yellow);display:grid;place-items:center;font-weight:900;font-size:13px}
.sub{color:var(--soft);margin:0 0 14px}.form{margin-top:28px}
label{display:block;font-weight:700;font-size:15px}.opt{font-weight:500;color:var(--soft)}
.field{display:block;width:100%;margin:6px 0 14px;padding:12px 14px;border:2px solid var(--hair);border-radius:12px;font:inherit;font-weight:400;background:var(--field);color:var(--ink)}.field:focus{outline:3px solid var(--purple);outline-offset:1px;border-color:transparent}
.two{display:grid;gap:0 14px;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr))}
.btn{display:inline-flex;align-items:center;justify-content:center;background:var(--yellow);color:var(--ink);border:0;border-radius:999px;padding:12px 22px;font:800 16px system-ui,sans-serif;text-decoration:none;cursor:pointer}.btn.big{width:100%;padding:15px;font-size:17px}.btn.ghost{background:#fff;box-shadow:inset 0 0 0 2px var(--ink)}.btn.sm{padding:8px 14px;font-size:14px}.btn:focus-visible{outline:3px solid var(--purple);outline-offset:2px}
.err{background:#ffeaf1;border:2px solid var(--coral);border-radius:12px;padding:12px;margin-bottom:14px;font-weight:600}
.hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.fine{font-size:13.5px;color:var(--soft);margin:10px 0 0;text-align:center}
.done{text-align:center;max-width:620px;margin:40px auto}.done p{margin:0 0 14px}
footer{max-width:1080px;margin:0 auto;padding:20px 16px 40px;font-size:13.5px;color:var(--soft);border-top:1px solid var(--hair)}footer p{margin:4px 0}footer .ph{margin:0 0 12px}footer .ph img{display:block}
@media (max-width:820px){.top{grid-template-columns:1fr}}@media (max-width:520px){.fact{grid-template-columns:1fr;gap:2px}.card{padding:18px}}';
}
