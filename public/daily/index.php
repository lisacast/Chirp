<?php
// playchirp.com/daily : sign up for the daily inspiration email, confirm it (?yes=) or stop it (?stop=).
// The sign-up boxes on other pages post here too and get a JSON answer. Logic: api/daily-lib.php.
declare(strict_types=1);
require_once __DIR__ . '/../api/site-footer.php';
require_once __DIR__ . '/../api/daily-lib.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer'); // private links must not travel to other pages
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; font-src 'self'; img-src 'self'; script-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$post = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$err = ''; $email = ''; $private = false;
$title = 'Daily inspiration by email';
$form = true;

if (isset($_GET['stop'])) {
    $private = true; $form = false;
    $tok = (string) $_GET['stop'];
    // A visit only shows a button (mail scanners open links on their own). Mail apps' Unsubscribe buttons send a POST.
    if ($post) {
        dailyStop($tok);
        $title = 'You’re unsubscribed';
        $main = '<h1>You’re unsubscribed</h1><p class="lead">We’ve deleted your address from the daily email list, so you won’t get any more of them. Thank you for reading, and you’re welcome back any time.</p>';
    } elseif (dailyByToken($tok)) {
        $title = 'Stop the daily emails?';
        $main = '<h1>Stop the daily emails?</h1><p class="lead">We’ll take you off the list and delete your address from it.</p><form method="post" action="/daily/?stop=' . dailyX($tok) . '"><button class="btn">Yes, stop the emails</button></form><p class="small" style="margin-top:14px">Changed your mind? Close this page and nothing changes.</p>';
    } else {
        $title = 'You’re not on the list';
        $main = '<h1>You’re not on the list</h1><p class="lead">This address isn’t getting daily emails from Chirp. If one still arrives, write to support@playchirp.com and we’ll sort it out.</p>';
    }
} elseif (isset($_GET['yes'])) {
    $private = true;
    $r = dailyConfirm((string) $_GET['yes']);
    if ($r === 'gone') {
        $title = 'This link has expired';
        $main = '<h1>This link has expired</h1><p class="lead">Confirmation links work for ' . DAILY_PENDING_DAYS . ' days. Sign up again below and we’ll send you a fresh one.</p>';
    } else {
        $form = false;
        $title = 'You’re all set';
        $main = '<h1>You’re all set</h1><p class="lead">' . ($r === 'new' ? 'Your first email is on its way. After that, look for one each morning, from Chirp Support.' : 'You’re already on the list. Look for an email each morning, from Chirp Support.')
            . '</p><p>If it lands in spam, mark it “Not spam” and the next ones should find your inbox. Every email has a link to stop them.</p><p><a href="/learn/">Browse our free articles</a> or <a href="/practice/">try a one-minute breathing exercise</a>.</p>';
    }
} else {
    if ($post) {
        $email = trim((string) ($_POST['email'] ?? ''));
        // Bots fill the hidden field: thank them and do nothing.
        [$ok, $msg] = trim((string) ($_POST['website'] ?? '')) !== '' ? [true, 'Thank you.'] : dailyJoin($email, !empty($_POST['age']), (string) ($_POST['source'] ?? 'daily'));
        if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($ok) { $form = false; $title = 'Check your email'; $main = '<h1>Check your email</h1><p class="lead">' . dailyX($msg) . '</p>'; }
        else { $err = $msg; $title = 'Please check the form'; }
    }
    $main ??= '<h1>A little inspiration, every morning</h1><p class="lead">Get one short email a day from Chirp: a kind thought and one small thing to practice. It’s free, and you don’t need an account.</p>';
}

if ($form) {
    $main .= '<section class="card" id="signup" aria-labelledby="su"><h2 id="su">Sign up</h2>'
        . ($err !== '' ? '<p class="err" role="alert" id="err">' . dailyX($err) . '</p>' : '')
        . '<form method="post" action="/daily/#signup"><label for="em">Email address</label><input id="em" type="email" name="email" required maxlength="190" autocomplete="email" value="' . dailyX($email) . '"' . ($err !== '' ? ' aria-invalid="true" aria-describedby="err"' : '') . '>'
        . '<label class="tick"><input type="checkbox" name="age" value="1" required><span>I’m 13 or older, and I’d like Chirp’s daily email.</span></label>'
        . '<div class="hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div><input type="hidden" name="source" value="daily">'
        . '<button class="btn">Send me the daily email</button></form>'
        . '<p class="small" style="margin:12px 0 0">Stop any time with one tap. See our <a href="/privacy/">Privacy Policy</a>.</p></section>';
    $n = dailyNote(dailyToday());
    $main .= '<section class="card note" aria-labelledby="tn"><p class="k">Today’s email</p><h2 id="tn">' . dailyX($n['title']) . '</h2><p>' . dailyX($n['thought']) . '</p><h3>Try this today</h3><p>' . dailyX($n['practice']) . '</p><p style="margin:0"><a href="' . dailyX(substr($n['link'], strlen(DAILY_BASE))) . '">' . dailyX($n['link_text']) . '</a></p></section>';
}

$desc = 'Free daily inspiration by email: one kind thought and one small practice each morning from Chirp. No account needed. Stop any time.';
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . dailyX($title) . ' · Chirp</title><meta name="description" content="' . $desc . '">'
    . ($private ? '<meta name="robots" content="noindex">' : '<link rel="canonical" href="https://playchirp.com/daily/">') . '<link rel="icon" href="/chirp-icon-v3.ico">'
    . '<meta property="og:title" content="A little inspiration, every morning"><meta property="og:description" content="' . $desc . '"><meta property="og:image" content="https://playchirp.com/og/chirp-og.png"><meta property="og:url" content="https://playchirp.com/daily/"><meta name="twitter:card" content="summary_large_image">'
    . '<style>@font-face{font-family:Figtree;src:url(/fonts/figtree.woff2) format("woff2");font-weight:300 900;font-display:swap}@font-face{font-family:"Baloo 2";src:url(/fonts/baloo2.woff2) format("woff2");font-weight:400 800;font-display:swap}'
    . '*{box-sizing:border-box}body{margin:0;background:#F7F6F2;color:#14121F;font:17px/1.4 Figtree,"Segoe UI",system-ui,sans-serif}header{background:#fff;border-bottom:1px solid #EBE9E3}header a{display:flex;align-items:center;gap:8px;font:800 26px/1 "Baloo 2",Figtree,sans-serif;color:#14121F;text-decoration:none;max-width:680px;margin:0 auto;padding:12px 16px}'
    . 'main{max-width:680px;margin:0 auto;padding:24px 16px 48px}h1,h2{font-family:"Baloo 2",Figtree,sans-serif;font-weight:800}h1{font-size:clamp(30px,7vw,42px);line-height:1.1;margin:0 0 10px;text-wrap:balance}h2{font-size:24px;line-height:1.2;margin:0 0 10px}h3{font-size:17px;margin:14px 0 4px}p{margin:0 0 10px;text-wrap:pretty}.lead{font-size:19px;color:#3D3A48;margin-bottom:18px}'
    . '.card{background:#fff;border:1px solid #EBE9E3;border-radius:22px;padding:20px;margin:0 0 16px}.note{background:#E6F7EE;border:0}.k{font-size:14px;font-weight:800;color:#0B5E37;margin:0 0 4px}label{display:block;font-weight:700;margin:0 0 6px}input[type=email]{font:inherit;width:100%;padding:12px 14px;border:2px solid #14121F;border-radius:12px;background:#fff;color:#14121F}'
    . '.tick{display:flex;gap:10px;align-items:flex-start;font-weight:500;margin:14px 0}.tick input{width:24px;height:24px;flex:none;margin:0;accent-color:#14121F}.btn{background:#FFCD05;color:#14121F;font:inherit;font-weight:800;border:0;border-radius:14px;padding:14px 24px;min-height:48px;cursor:pointer}:focus-visible{outline:3px solid #1A4FA3;outline-offset:2px}a{color:#1A4FA3}.err{background:#FFEAF1;color:#8F1233;border-radius:12px;padding:10px 12px;font-weight:700}.small{font-size:15px;color:#55525F}.hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}</style></head><body>'
    . '<header><a href="/"><img src="/mascot-128.png" width="34" height="34" alt="">Chirp</a></header><main>' . $main . '</main>' . chirpSiteFooter('inline') . '</body></html>';
