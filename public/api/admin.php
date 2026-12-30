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
require_once __DIR__ . '/leads-lib.php';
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
// Site watcher check-in (a free Google Apps Script calls this every 10 minutes with its own key).
if (isset($_GET['tick'])) { require_once __DIR__ . '/alerts-lib.php'; alertsServeTick((string) ($_GET['k'] ?? '')); }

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
            // One person per line: "email" or "email | note" (e.g. "judge@site.org | Reviewer: Webby").
            // Lines without a "|" may still hold several emails separated by commas or spaces.
            $emails = []; $notes = [];
            foreach (preg_split('/\r\n|\r|\n/', (string) $_POST['comp_emails']) as $line) {
                $parts = explode('|', $line, 2);
                $found = preg_split('/[\s,;]+/', strtolower(trim($parts[0])), -1, PREG_SPLIT_NO_EMPTY);
                $found = array_values(array_filter($found, fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
                foreach ($found as $e) $emails[] = $e;
                $note = trim(mb_substr(strip_tags($parts[1] ?? ''), 0, 120));
                if ($note !== '' && count($found) === 1) $notes[$found[0]] = $note;
            }
            $new['comp_emails'] = array_values(array_unique($emails));
            $new['comp_notes'] = $notes;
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'printables_')) {
    // Printable partners: approve, decline, edit and order (redirects back so a refresh never repeats it).
    require_once __DIR__ . '/printables-lib.php';
    $_SESSION['printables_notice'] = $csrfOk() ? printablesAdminPost() : 'Your session expired. Please try again.';
    header('Location: /admin?view=printables&tab=' . rawurlencode((string) ($_GET['tab'] ?? 'waiting')), true, 303);
    exit;
}
if (($_GET['view'] ?? '') === 'printables' && isset($_SESSION['printables_notice'])) { $GLOBALS['hubNotice'] = (string) $_SESSION['printables_notice']; unset($_SESSION['printables_notice']); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'alerts_')) {
    require_once __DIR__ . '/alerts-lib.php';
    $GLOBALS['hubNotice'] = $csrfOk() ? alertsAdminPost() : 'Your session expired. Please try again.';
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
// Leads and outreach: downloads first, then actions (each redirects back so a refresh never repeats it).
if (($_GET['view'] ?? '') === 'outreach' && ($_GET['xlsx'] ?? '') === '1') leadsXlsx(leadsFilters());
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'lead_')) {
    if (!$csrfOk()) $GLOBALS['hubNotice'] = 'Your session expired. Please try again.';
    elseif ($_POST['do'] === 'lead_eml') $GLOBALS['hubNotice'] = leadsEml((array) ($_POST['ids'] ?? []));
    else { [$msg, $q] = leadsPost(); $_SESSION['lead_notice'] = $msg; header('Location: /admin?view=outreach' . ($q !== '' ? '&' . $q : ''), true, 303); exit; }
}
if (!empty($_SESSION['lead_notice'])) { $GLOBALS['hubNotice'] = $_SESSION['lead_notice']; unset($_SESSION['lead_notice']); }
if (($_GET['view'] ?? '') === 'payers' && ($_GET['csv'] ?? '') === '1') payersCsv();
// Review program: list download, then actions (each redirects back so a refresh never repeats it).
if (($_GET['view'] ?? '') === 'review' && ($_GET['csv'] ?? '') === '1') { require_once __DIR__ . '/review-lib.php'; reviewCsv(); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'review_')) {
    require_once __DIR__ . '/review-lib.php';
    $_SESSION['review_notice'] = $csrfOk() ? reviewAdminPost() : 'Your session expired. Please try again.';
    header('Location: /admin?view=review', true, 303);
    exit;
}
if (($_GET['view'] ?? '') === 'review' && isset($_SESSION['review_notice'])) { $GLOBALS['hubNotice'] = (string) $_SESSION['review_notice']; unset($_SESSION['review_notice']); }
// Daily inspiration email: list download, then actions (each redirects back so a refresh never repeats it).
if (($_GET['view'] ?? '') === 'daily' && ($_GET['csv'] ?? '') === '1') { require_once __DIR__ . '/daily-lib.php'; dailyCsv(); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with((string) ($_POST['do'] ?? ''), 'daily_')) {
    require_once __DIR__ . '/daily-lib.php';
    $_SESSION['daily_notice'] = $csrfOk() ? dailyAdminPost() : 'Your session expired. Please try again.';
    header('Location: /admin?view=daily', true, 303);
    exit;
}
if (($_GET['view'] ?? '') === 'daily' && isset($_SESSION['daily_notice'])) { $GLOBALS['hubNotice'] = (string) $_SESSION['daily_notice']; unset($_SESSION['daily_notice']); }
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

// ---------- Numbers ----------
require_once __DIR__ . '/numbers-lib.php';
page('Numbers · Chirp Internal', hubShell('numbers', numbersView(), $cspNonce));
