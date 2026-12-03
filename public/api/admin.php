<?php
// Chirp Internal: private, aggregate-only usage metrics.
// First visit: choose an admin password (stored only as a hash in chirp-data/admin.json,
// above public_html). To reset it, delete chirp-data/admin.json in SiteGround File Manager.
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';
require_once __DIR__ . '/auth-lib.php';
require_once __DIR__ . '/hub-lib.php';
require_once __DIR__ . '/hub-press.php';
require_once __DIR__ . '/gift-lib.php';
require_once __DIR__ . '/outreach-lib.php';
require_once __DIR__ . '/payers-lib.php';
require_once __DIR__ . '/ops-lib.php';
require_once __DIR__ . '/support-lib.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
$cspNonce = base64_encode(random_bytes(12));
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data: https://playchirp.com; media-src 'self'; font-src 'self'; script-src 'self' 'nonce-$cspNonce'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

// Business spreadsheet feed: Google Sheets reads these with IMPORTDATA and a secret key (no sign-in).
if (isset($_GET['sheet'])) opsServeSheet((string) $_GET['sheet'], (string) ($_GET['k'] ?? ''));

session_name('chirp_admin');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https', 'httponly' => true, 'samesite' => 'Strict']);
session_start();

$authFile = chirpDataDir() . '/admin.json';
$auth = is_file($authFile) ? (json_decode((string) file_get_contents($authFile), true) ?: []) : [];
$error = '';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrfOk = fn() => hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''));

if (($_GET['logout'] ?? '') === '1') { $_SESSION = []; session_destroy(); header('Location: /admin'); exit; }

$notice = '';
// Membership settings (signed-in admin only): Stripe key and free tester emails.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['admin']) && ($_POST['do'] ?? '') === 'settings') {
    if (!$csrfOk()) {
        $notice = 'Your session expired. Please try again.';
    } else {
        $new = chirpLocalSettings();
        $key = trim((string) ($_POST['stripe_key'] ?? ''));
        if ($key !== '') {
            if (!preg_match('/^(sk|rk)_(live|test)_[A-Za-z0-9]{10,}$/', $key)) $notice = 'That doesn\'t look like a Stripe secret key. It should start with sk_live_ or rk_live_.';
            else $new['stripe_secret_key'] = $key;
        }
        $ak = trim((string) ($_POST['anthropic_key'] ?? ''));
        if ($ak !== '' && $notice === '') {
            if (!preg_match('/^sk-ant-[A-Za-z0-9_-]{20,}$/', $ak)) $notice = 'That doesn\'t look like a Claude API key. It should start with sk-ant-.';
            elseif (chirpCheckAnthropicKey($ak) === 'rejected') $notice = 'Claude rejected that key. Copy it again from the Claude Console and paste it here.';
            else $new['anthropic_api_key'] = $ak;
        }
        $exp = trim((string) ($_POST['anthropic_key_expires'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp)) $new['anthropic_key_expires'] = $exp;
        if (isset($_POST['sheet_url'])) {
            $su = trim((string) $_POST['sheet_url']);
            if ($su === '' || preg_match('~^https://docs\.google\.com/~', $su)) $new['sheet_url'] = $su;
            elseif ($notice === '') $notice = 'The spreadsheet address should start with https://docs.google.com/.';
        }
        if (isset($_POST['comp_emails'])) {
            $emails = preg_split('/[\s,;]+/', strtolower((string) $_POST['comp_emails']), -1, PREG_SPLIT_NO_EMPTY);
            $new['comp_emails'] = array_values(array_unique(array_filter($emails, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
        }
        if ($notice === '') {
            chirpSaveLocalSettings($new);
            header('Location: /admin?view=settings&saved=1', true, 303);
            exit;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_SESSION['admin'])) {
    if (chirpThrottle('adm', 8)) { $error = 'Too many tries. Wait a minute and try again.'; }
    elseif (!$csrfOk()) { $error = 'Your session expired. Please try again.'; }
    elseif (empty($auth['hash'])) {
        $pw = (string) ($_POST['password'] ?? '');
        if (strlen($pw) < 10) $error = 'Use at least 10 characters.';
        elseif ($pw !== (string) ($_POST['confirm'] ?? '')) $error = 'The two passwords do not match.';
        else {
            $auth = ['hash' => password_hash($pw, PASSWORD_DEFAULT), 'created' => date('c')];
            file_put_contents($authFile, json_encode($auth), LOCK_EX);
            @chmod($authFile, 0600);
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            header('Location: ' . strtok($_SERVER['REQUEST_URI'] ?? '/admin', '?'), true, 303);
            exit;
        }
    } else {
        if (password_verify((string) ($_POST['password'] ?? ''), $auth['hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            header('Location: ' . strtok($_SERVER['REQUEST_URI'] ?? '/admin', '?'), true, 303);
            exit;
        }
        else $error = 'That password is not right.';
    }
}

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');

function page(string $title, string $body): never {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><link rel="icon" href="/chirp-icon-v3.ico" sizes="any"><link rel="icon" href="/icon-192.png?v=3" type="image/png"><link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3"><title>' . $title . '</title><style>' . hubCss() . '</style></head><body>' . $body . '<script src="/pro?asset=tidy&amp;v=3"></script></body></html>';
    exit;
}

if (empty($_SESSION['admin'])) {
    $setup = empty($auth['hash']);
    $f = '<form class="login card" method="post"><img src="/mascot-128.png" alt="" width="56" height="56"><div class="k">Chirp Internal</div><h1>' . ($setup ? 'Create your admin password' : 'Sign in') . '</h1>';
    if ($setup) $f .= '<p class="sub">This is the first visit. Choose a password only you know (10+ characters). It is saved as a secure hash on your server.</p>';
    if ($error) $f .= '<div class="err">' . $h($error) . '</div>';
    $f .= '<input type="hidden" name="csrf" value="' . $h($_SESSION['csrf']) . '"><label>Password<input class="field" type="password" name="password" autocomplete="' . ($setup ? 'new-password' : 'current-password') . '" required autofocus></label>';
    if ($setup) $f .= '<label>Type it again<input class="field" type="password" name="confirm" autocomplete="new-password" required></label>';
    $f .= '<button class="btn">' . ($setup ? 'Save and open dashboard' : 'Sign in') . '</button></form>';
    page('Chirp Internal', '<main>' . $f . '</main>');
}

// ---------- Chirp Internal: files, zips and content pages ----------
if (isset($_GET['file'])) hubServeFile((string) $_GET['file'], ($_GET['dl'] ?? '') === '1');
if (isset($_GET['zip'])) hubServeZip((string) $_GET['zip']);
if (isset($_GET['pressdl'])) hubPressDownload((string) $_GET['pressdl']);
if (isset($_GET['pressart'])) hubPressArticleDownload((string) $_GET['pressart']);
if (isset($_GET['mediaart'])) outreachMediaDownload((string) $_GET['mediaart']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'press_')) {
    $GLOBALS['hubNotice'] = $csrfOk() ? hubPressPost() : 'Your session expired. Please try again.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'pipe_')) {
    require_once __DIR__ . '/partners-lib.php';
    $GLOBALS['hubNotice'] = $csrfOk() ? pipePost() : 'Your session expired. Please try again.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'gift_')) {
    $GLOBALS['hubNotice'] = $csrfOk() ? giftAdminPost() : 'Your session expired. Please try again.';
}
if (isset($_GET['sheetzip']) && class_exists('ZipArchive')) opsSheetZip();
if (isset($_GET['manual'])) opsServeManual((string) $_GET['manual']);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'manual_upload') {
    $GLOBALS['hubNotice'] = $csrfOk() ? opsManualUpload() : 'Your session expired. Please try again.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'support_')) {
    $GLOBALS['hubNotice'] = $csrfOk() ? supportAdminPost() : 'Your session expired. Please try again.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'welcome_test') {
    require_once __DIR__ . '/welcome-lib.php';
    $GLOBALS['hubNotice'] = $csrfOk() ? welcomeAdminPost() : 'Your session expired. Please try again.';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'ops_')) {
    $_SESSION['ops_notice'] = $csrfOk() ? opsPost() : 'Your session expired. Please try again.';
    $back = (string) ($_GET['view'] ?? 'home');
    header('Location: /admin?view=' . (isset(HUB_VIEWS[$back]) ? $back : 'home'), true, 303);
    exit;
}
if (!empty($_SESSION['ops_notice'])) { $GLOBALS['hubNotice'] = $_SESSION['ops_notice']; unset($_SESSION['ops_notice']); }
if ($notice !== '') { $GLOBALS['settingsNotice'] = $notice; $_GET['view'] = 'settings'; }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array((string) ($_POST['do'] ?? ''), ['audio_upload', 'audio_remove'], true)) {
    $GLOBALS['hubNotice'] = $csrfOk() ? outreachAudioPost() : 'Your session expired. Please try again.';
}
if (($_GET['view'] ?? '') === 'payers' && ($_GET['csv'] ?? '') === '1') payersCsv();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'payer_')) {
    if (!$csrfOk()) $GLOBALS['hubNotice'] = 'Your session expired. Please try again.';
    elseif ($_POST['do'] === 'payer_export') $GLOBALS['hubNotice'] = payersExport(array_map('strval', (array) ($_POST['ids'] ?? [])));
    else { $_SESSION['payer_notice'] = payersPost(); header('Location: /admin?view=payers' . (in_array($_POST['do'], ['payer_track', 'payer_drafted', 'payer_remove'], true) ? '&tab=talks' : ($_POST['do'] === 'payer_restore' ? '' : ($_POST['do'] === 'payer_add' ? '&tab=' . (($_POST['stage'] ?? 'draft') === 'draft' ? 'drafts' : 'talks') : ''))), true, 303); exit; }
}
if (!empty($_SESSION['payer_notice'])) { $GLOBALS['hubNotice'] = $_SESSION['payer_notice']; unset($_SESSION['payer_notice']); }
if (isset($_GET['exported'])) $GLOBALS['hubNotice'] = 'Exported ' . (int) $_GET['exported'] . ' draft' . ((int) $_GET['exported'] === 1 ? '' : 's') . '. Open the file in your email app to edit and send. They’re now listed here.';
$view = (string) ($_GET['view'] ?? 'home');
if (!isset(HUB_VIEWS[$view])) $view = 'home';
if ($view !== 'numbers') page(HUB_VIEWS[$view][1] . ' · Chirp Internal', hubShell($view, hubView($view), $cspNonce));

// ---------- Dashboard ----------
$range = (int) ($_GET['days'] ?? 30);
if (!in_array($range, [7, 30, 90, 365], true)) $range = 30;
$tz = new DateTimeZone('America/Los_Angeles');
$to = (new DateTime('now', $tz))->format('Y-m-d');
$from = (new DateTime('now', $tz))->modify('-' . ($range - 1) . ' days')->format('Y-m-d');
$days = chirpReadMetrics($from, $to);

$tot = [];
foreach ($days as $c) foreach ($c as $k => $n) $tot[$k] = ($tot[$k] ?? 0) + $n;
$g = fn($k) => (int) ($tot[$k] ?? 0);
$prefix = function (string $p) use ($tot): array {
    $o = [];
    foreach ($tot as $k => $n) if (str_starts_with($k, $p . ':')) $o[substr($k, strlen($p) + 1)] = $n;
    arsort($o);
    return $o;
};

if (($_GET['csv'] ?? '') === '1') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="chirp-metrics-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['date', 'metric', 'count']);
    foreach ($days as $d => $c) foreach ($c as $k => $n) fputcsv($out, [$d, $k, $n]);
    exit;
}

$todayC = $days[$to] ?? [];
$avgDau = $g('dau') / $range;
$pv = array_sum($prefix('pv'));
$new = $g('new_device');
$pct = fn($a, $b) => $b > 0 ? round(100 * $a / $b) . '%' : '–';

$kpis = [
    ['Active today', (int) ($todayC['dau'] ?? 0), 'devices that opened Chirp today'],
    ['Avg daily active', number_format($avgDau, 1), 'per day, last ' . $range . ' days'],
    ['Weekly active', $g('wau'), 'device-weeks in range'],
    ['Monthly active', $g('mau'), 'device-months in range'],
    ['New devices', $new, 'first visits'],
    ['Returning visits', $g('returning'), 'days a past visitor came back'],
    ['Page views', $pv, number_format($pv / $range, 0) . ' per day'],
    ['Chats started', $g('chat_start'), $g('chat_msg') . ' messages sent'],
    ['Chat replies', $g('chat_ok'), $g('chat_error') . ' errors'],
    ['Safety alerts', $g('chat_risk:urgent') + $g('chat_ai_risk:urgent'), ($g('chat_risk:concern') + $g('chat_ai_risk:concern')) . ' concern-level'],
    ['Day-1 retention', $pct($g('retained_d1'), $new), 'came back after 1+ days'],
    ['Day-7 retention', $pct($g('retained_d7'), $new), 'came back after 7+ days'],
    ['Day-30 retention', $pct($g('retained_d30'), $new), 'came back after 30+ days'],
    ['Age check', $g('age_pass'), $g('age_block') . ' under 13, turned away'],
    ['Skills practiced', array_sum($prefix('practiced')), 'cards marked practiced'],
    ['Meditations', $g('listen_start_all'), $pct($g('listen_done_all'), $g('listen_start_all')) . ' finished'],
    ['Articles read', array_sum($prefix('article')), count($prefix('article')) . ' different articles'],
    ['Bingo lines', $g('bingo'), $g('bingo_full') . ' full cards'],
    ['AI tokens', number_format($g('tokens_in') + $g('tokens_out')), number_format($g('tokens_in')) . ' in, ' . number_format($g('tokens_out')) . ' out'],
    ['Help page', (int) ($tot['pv:/help'] ?? 0), $g('sos_pick') . ' used the right-now finder'],
];

$table = function (string $title, array $rows, int $limit = 12, string $empty = 'No data yet') use ($h): string {
    $o = '<div class="card"><h2>' . $h($title) . '</h2>';
    if (!$rows) return $o . '<p class="sub">' . $empty . '</p></div>';
    $max = max($rows) ?: 1;
    $o .= '<table>';
    foreach (array_slice($rows, 0, $limit, true) as $k => $n) {
        $o .= '<tr><td>' . $h($k) . '<div class="bar" style="width:' . round(100 * $n / $max) . '%"></div></td><td>' . number_format($n) . '</td></tr>';
    }
    return $o . '</table></div>';
};

// Trend chart: daily active devices and chats.
$series = [];
for ($d = new DateTime($from, $tz); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) {
    $k = $d->format('Y-m-d');
    $series[$k] = [(int) ($days[$k]['dau'] ?? 0), (int) ($days[$k]['chat_start'] ?? 0)];
}
$W = 1000; $H = 180; $n = count($series); $bw = $W / max(1, $n);
$mx = max(1, max(array_map(fn($v) => max($v), $series)));
$svg = '<svg viewBox="0 0 ' . $W . ' ' . ($H + 24) . '" width="100%" role="img" aria-label="Daily active devices and chats">';
$i = 0;
foreach ($series as $day => [$a, $c]) {
    $x = $i * $bw;
    $ha = $H * $a / $mx; $hc = $H * $c / $mx;
    $svg .= '<rect x="' . round($x + 1, 1) . '" y="' . round($H - $ha, 1) . '" width="' . round(max(1, $bw / 2 - 1), 1) . '" height="' . round($ha, 1) . '" fill="#14121f"><title>' . $day . ': ' . $a . ' active</title></rect>';
    $svg .= '<rect x="' . round($x + $bw / 2, 1) . '" y="' . round($H - $hc, 1) . '" width="' . round(max(1, $bw / 2 - 1), 1) . '" height="' . round($hc, 1) . '" fill="#7b3ff2"><title>' . $day . ': ' . $c . ' chats</title></rect>';
    if ($n <= 31 ? $i % max(1, intdiv($n, 7)) === 0 : $i % 30 === 0) $svg .= '<text x="' . round($x, 1) . '" y="' . ($H + 16) . '">' . substr($day, 5) . '</text>';
    $i++;
}
$svg .= '</svg>';

$hours = [];
for ($x = 0; $x < 24; $x++) $hours[sprintf('%02d:00', $x)] = (int) ($tot['hour:' . $x] ?? 0);

$moods = $prefix('mood');
$pages = $prefix('pv');
$practiced = $prefix('practiced');
$articles = $prefix('article');
$listens = $prefix('listen_done');
$starts = $prefix('listen_start');
$medRows = [];
foreach ($starts as $id => $s) $medRows[$id . ' (' . $pct($listens[$id] ?? 0, $s) . ' finished)'] = $s;
$chatSkills = $prefix('chat_skill');
$sos = $prefix('sos');
$tips = $prefix('practice');

$nav = '';
foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'] as $d => $l) $nav .= '<a class="' . ($d === $range ? 'on' : '') . '" href="?days=' . $d . '">' . $l . '</a>';
$nav .= '<a href="?days=' . $range . '&csv=1">⬇ CSV</a>';

$body = '<div class="intro"><div><div class="k">' . $h($from) . ' to ' . $h($to) . ' · Pacific time</div><h1>How Chirp is doing</h1><p class="sub">Counts are anonymous totals. They never include names, emails, IP addresses or chat messages.</p></div><nav class="ranges">' . $nav . '</nav></div>';
// Keys and payments now live on Settings and keys; show a one-line status here.
$aiState = chirpCheckAnthropicKey(chirpAnthropicKey());
$body .= '<div class="card" style="margin:16px 0"><p><b>Chat:</b> ' . ($aiState === 'ok' ? '<span style="color:#0f7a47;font-weight:800">✓ Claude key works</span>' : '<span style="color:#c8321e;font-weight:800">✗ Claude key needs attention</span>') . ' &nbsp; <a href="/admin?view=settings">Settings and keys →</a> &nbsp; <a href="/admin?view=members">Members →</a></p></div>';
$body .= '<div class="grid">';
foreach ($kpis as [$l, $v, $s]) $body .= '<div class="card"><div class="k">' . $h($l) . '</div><div class="big">' . $h($v) . '</div><div class="sub">' . $h($s) . '</div></div>';
$body .= '</div>';
$body .= '<div class="card" style="margin-top:20px"><h2>Daily trend</h2><p class="sub"><span style="color:#14121f">■</span> active devices &nbsp; <span style="color:#7b3ff2">■</span> chats started</p>' . $svg . '</div>';
$body .= '<div class="cols">';
$body .= $table('Moods people picked', $moods);
$body .= $table('Most-visited pages', $pages, 15);
$body .= $table('Skills marked practiced', $practiced, 15);
$body .= $table('Skills Chirp suggested in chat', $chatSkills, 15);
$body .= $table('Articles read', $articles, 15);
$body .= $table('Meditations started', $medRows, 15);
$body .= $table('Right-now finder picks', $sos);
$body .= $table('Practices used', $tips);
$body .= $table('Devices (first visit)', $prefix('device'));
$body .= $table('Where new visitors came from', $prefix('ref'));
$body .= $table('Time of day (visitor local time)', $hours, 24);
$body .= '</div><p class="note">Metrics are counted on your own SiteGround server with no third-party tools and no added cost. Visitors whose browser sends Global Privacy Control are not counted. To reset the admin password, delete <code>chirp-data/admin.json</code> (in the folder above public_html) and visit this page again.</p></main>';
page('Numbers · Chirp Internal', hubShell('numbers', $body, $cspNonce));
