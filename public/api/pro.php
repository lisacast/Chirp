<?php
// Chirp Pro at playchirp.com/pro: DBT skills planning for therapists, DBT teams and clinics.
// Public sales page (pro-site.php) with cost wizard and setup request. Each clinician has their
// own login (pro-account.php); Chirp Support sets every practice up and approves it before
// anyone consults, links clients or pays. Launched Dec 2026 (the shared preview password is gone).
//
// Clinicians describe the person they're helping (no names or identifying details) and Claude
// helps them choose DBT skills, walk a chain, rehearse, and build a practice plan.
// Privacy: consults are never saved. The conversation lives only in the open page; the server
// passes it to Claude and keeps no copy. "My clients" shows time and skills for members who
// chose to share (pro-clients.php). Per clinician we keep only a message count for support.
//
//   GET  /pro                    -> sales page; status page or workspace when signed in
//   GET  /pro?page=signin|guide|program (Clinician Program, also at /clinicians)|survey (program members)
//   GET  /pro?page=audience&a=families|education|frontline|work|campus|hub (programs-site.php, also at /families etc.)
//   POST /pro  do=apply (Clinician Program application, optional track) | do=survey (two-month survey) | do=prequest (program org request)
//   GET  /pro?asset=css|sitecss|site|tidy (public) | js|skills|clients (signed in)
//   POST /pro  do=request|signin|signout|checkout|billing (forms)
//   GET  /pro?do=paid&session_id=   (back from Stripe Checkout)
//   POST /pro?do=chat (JSON) -> Claude reply;  POST /pro?do=clients (JSON);  POST /pro?do=logout
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';

const PRO_MAX_INPUT = 4000;
const PRO_MAX_HISTORY = 30;
const PRO_VERSION = '7';
if (!defined('CHIRP_PRO')) define('CHIRP_PRO', true);
require_once __DIR__ . '/pro-account.php';
require_once __DIR__ . '/pro-site.php';
require_once __DIR__ . '/pro-program-site.php';
require_once __DIR__ . '/programs-site.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin'); // same-origin (not no-referrer) so form posts carry a real Origin header
header('X-Robots-Tag: noindex, nofollow');

$secure = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$do = (string) ($_GET['do'] ?? $_POST['do'] ?? '');

// ---- page files (CSS is public so the sign-in page is styled; app code needs sign-in).
// They live inside pro-assets.php because SiteGround serves plain .js/.css/.json files directly.
if ($method === 'GET' && isset($_GET['asset'])) {
    $asset = (string) $_GET['asset'];
    $types = ['css' => 'text/css', 'sitecss' => 'text/css', 'site' => 'application/javascript', 'js' => 'application/javascript', 'skills' => 'application/json', 'tidy' => 'application/javascript', 'clients' => 'application/javascript'];
    if (!isset($types[$asset]) || (!in_array($asset, ['css', 'sitecss', 'site', 'tidy'], true) && !proSignedIn())) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $types[$asset] . '; charset=utf-8');
    header('Cache-Control: private, max-age=300');
    echo proAssets()[$asset];
    exit;
}

header('Cache-Control: no-store');

// Forms and JSON posts must come from this site.
if ($method === 'POST') {
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        http_response_code(403);
        exit;
    }
}

if ($method === 'POST' && $do === 'request') {
    if (empty($_POST['agree'])) proPublicPage('Please tick the box to agree to the Terms and Privacy Policy.', $_POST);
    if (chirpThrottle('proreq', 4)) proPublicPage('Too many requests from here. Please wait a minute and try again.', $_POST);
    try {
        [$v, $err] = proAcctRequest($_POST);
    } catch (\Throwable $e) {
        error_log('Chirp Pro request: ' . $e->getMessage());
        [$v, $err] = [null, 'Something went wrong on our side. Please try again, or email support@playchirp.com.'];
    }
    if (!$v) proPublicPage($err, $_POST);
    chirpCount(['pro_request' => 1]);
    shareViewerSignIn((int) $v['id']);
    header('Location: /pro', true, 303);
    exit;
}

// Clinician Program application (playchirp.com/clinicians). No codes: every place is approved by hand.
if ($method === 'POST' && $do === 'apply') {
    if (!empty($_POST['company_site'])) apBack([], '', 'thanks'); // bots fill the hidden field; show nothing useful
    $t = (string) ($_POST['t'] ?? '');
    $p = explode('.', $t);
    if (count($p) !== 2 || !hash_equals(progHash('form' . $p[0]), $p[1]) || time() - (int) $p[0] < 8 || time() - (int) $p[0] > 86400) {
        apBack($_POST, 'Please take a moment to fill in the form, then send it again.');
    }
    if (chirpThrottle('progapply', 3)) apBack($_POST, 'Too many applications from here. Please wait a minute and try again.');
    try {
        $r = progApply($_POST);
    } catch (\Throwable $e) {
        error_log('Chirp Pro program apply: ' . $e->getMessage());
        $r = ['error' => 'Something went wrong on our side. Please try again, or email support@playchirp.com.'];
    }
    if (!empty($r['ineligible'])) { chirpCount(['prog_ineligible' => 1]); apBack($_POST, '', 'ineligible'); }
    if (empty($r['ok'])) apBack($_POST, (string) ($r['error'] ?? ''));
    chirpCount(['prog_apply' => 1]);
    shareViewerSignIn((int) $r['ok']['id']);
    progTrack($r['ok'], 's');
    header('Location: /pro', true, 303);
    exit;
}

// Organization requests from the program pages (/families, /education, /frontline, /work, /campus).
if ($method === 'POST' && $do === 'prequest') apHandleRequest($_POST);

// Two-month survey (program members, signed in, any state but requested/declined).
if ($method === 'POST' && $do === 'survey') {
    $v = proAcctCurrent();
    if (!$v || (int) ($v['program'] ?? 0) !== 1 || !in_array($v['status'], ['approved', 'paused'], true)) { header('Location: /pro', true, 303); exit; }
    $err = progSurveySave($v, $_POST);
    if ($err !== '') progSurveyPage($v, $err, $_POST);
    chirpCount(['prog_survey' => 1]);
    header('Location: /pro?survey=thanks', true, 303);
    exit;
}

if ($method === 'POST' && $do === 'signin') {
    $email = (string) ($_POST['email'] ?? '');
    if (chirpThrottle('prosignin', 8)) proSignInPage('Too many tries. Please wait a minute.', $email);
    proAcctDb();
    $v = shareViewerLogin('pro', $email, (string) ($_POST['password'] ?? ''));
    if (!$v) proSignInPage('That email and password don’t match. Please try again.', $email);
    shareViewerSignIn((int) $v['id']);
    try { progTrack($v, 's'); progTouchDevice($v); } catch (\Throwable $e) { error_log('Chirp Pro track: ' . $e->getMessage()); }
    chirpCount(['pro_signin' => 1]);
    header('Location: /pro', true, 303);
    exit;
}

if ($method === 'POST' && ($do === 'logout' || $do === 'signout')) {
    shareViewerSignOut();
    if ($do === 'signout') { header('Location: /pro', true, 303); exit; }
    header('Content-Type: application/json');
    echo '{"ok":true}';
    exit;
}

// Plans and billing: only after Chirp Support has approved the account.
if (($method === 'POST' && in_array($do, ['checkout', 'billing'], true)) || ($method === 'GET' && $do === 'paid')) {
    $v = proAcctCurrent();
    if (!$v || $v['status'] !== 'approved') { header('Location: /pro', true, 303); exit; }
    try {
        if ($do === 'checkout' && in_array($v['billing'], ['card', 'program'], true)) { header('Location: ' . proAcctCheckout($v, (string) ($_POST['plan'] ?? 'monthly')), true, 303); exit; }
        if ($do === 'billing' && ($u = proAcctPortal($v)) !== '') { header('Location: ' . $u, true, 303); exit; }
        if ($do === 'paid') { header('Location: /pro?plan=' . (proAcctPaid($v, (string) ($_GET['session_id'] ?? '')) ? 'ok' : 'check'), true, 303); exit; }
    } catch (\Throwable $e) {
        error_log('Chirp Pro billing: ' . $e->getMessage());
    }
    header('Location: /pro?plan=error', true, 303);
    exit;
}

// Health check with a fixed made-up example (no visitor text): /pro?do=selftest
if ($method === 'GET' && $do === 'selftest') {
    header('Content-Type: application/json; charset=utf-8');
    if (chirpThrottle('proself', 2)) proJson(['error' => 'slow'], 429);
    $settings = proPrivateSettings();
    $apiKey = chirpAnthropicKey();
    if ($apiKey === '' || !is_file(__DIR__ . '/vendor/autoload.php')) proJson(['ok' => false, 'error' => 'offline']);
    require __DIR__ . '/vendor/autoload.php';
    @set_time_limit(120);
    [$p, $err] = proAsk($apiKey, $settings['model'] ?? 'claude-opus-5-5', proSystemPrompt(proSkills()), "Mode the clinician picked: " . proModeLabel('chain') . "\nThe clinician has not filled in a client sketch yet.", [['role' => 'user', 'content' => 'Walk a chain with me: a made-up adult client got a short text from a manager, replayed it all evening, slept badly and called in sick the next day.']]);
    proJson($p ? ['ok' => true, 'secs' => $p['_secs'], 'tokens_out' => $p['_out'] ?? 0, 'words' => str_word_count($p['reply'])] : ['ok' => false, 'error' => $err, 'last' => proLastError()]);
}

if ($method === 'POST' && $do === 'chat') {
    header('Content-Type: application/json; charset=utf-8');
    if (!proSignedIn()) proJson(['error' => 'signin'], 401);
    progTouchDevice(proSignedIn());
    if (!progAllowMessage(proSignedIn())) proJson(['error' => 'daily_limit'], 429);
    progTrack(proSignedIn(), 'm');
    proAcctCountMessage((int) proSignedIn()['id']);
    proChat();
}

// ping: a minute of active use (Clinician Program accounts only; counts, never content)
if ($method === 'POST' && $do === 'ping') {
    header('Content-Type: application/json; charset=utf-8');
    $v = proSignedIn();
    if (!$v) proJson(['error' => 'signin'], 401);
    if (!chirpThrottle('proping', 3)) progTrack($v, 't', 60);
    proJson(['ok' => true]);
}

// clients: a clinician's own account and linked clients' progress (time and skills only)
if ($method === 'POST' && $do === 'clients') {
    header('Content-Type: application/json; charset=utf-8');
    if (!proSignedIn()) proJson(['error' => 'signin'], 401);
    if (!defined('CHIRP_PRO')) define('CHIRP_PRO', true);
    require __DIR__ . '/pro-clients.php';
    proClientsApi();
}

$page = (string) ($_GET['page'] ?? '');
if ($method === 'GET') {
    try { progReminders(); } catch (\Throwable $e) { error_log('Chirp Pro program reminders: ' . $e->getMessage()); }
}
if ($method === 'GET' && $page === 'guide') proPublicGuide();
if ($method === 'GET' && $page === 'program') progPublicPage();
if ($method === 'GET' && $page === 'audience') apPage((string) ($_GET['a'] ?? 'hub'));
$me = proAcctCurrent();
if ($me && $page === 'survey' && (int) ($me['program'] ?? 0) === 1 && in_array($me['status'], ['approved', 'paused'], true)) progSurveyPage($me);
if (!$me) {
    if ($page === 'signin') proSignInPage();
    proPublicPage();
}
if (!proAcctCanWork($me)) proStatusPage($me);
proAppPage();

// ===========================================================================

/** The signed-in clinician who may use the workspace (approved, in trial or paid), or null. */
function proSignedIn(): ?array
{
    static $v = false;
    if ($v === false) {
        try {
            $v = proAcctCurrent();
        } catch (\Throwable $e) {
            error_log('Chirp Pro account: ' . $e->getMessage());
            $v = null;
        }
        if ($v && !proAcctCanWork($v)) $v = null;
    }
    return $v;
}

function proHead(string $title): string
{
    $v = PRO_VERSION;
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self' mailto: https://checkout.stripe.com https://billing.stripe.com; base-uri 'none'; frame-ancestors 'none'");
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
        . '<meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#ffffff">'
        . '<title>' . htmlspecialchars($title) . '</title><link rel="icon" href="/icon-192.png?v=3">'
        . '<link rel="preload" href="/fonts/baloo2.woff2" as="font" type="font/woff2" crossorigin><link rel="preload" href="/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>'
        . '<link rel="stylesheet" href="/pro?asset=css&amp;v=' . $v . '"></head>';
}

/** Public script that keeps short last lines off every page (owner's writing rule). */
function proTidyScript(): string
{
    return '<script src="/pro?asset=tidy&amp;v=' . PRO_VERSION . '"></script>';
}

/** Line icons, same set and stroke as the Chirp app. */
function proIcon(string $name): string
{
    $p = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/><path d="M8.5 12h.01M12 12h.01M15.5 12h.01" stroke-width="2.6"/>',
        'plan' => '<rect x="4" y="3" width="16" height="18" rx="2.5"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'cards' => '<rect x="8" y="3" width="12" height="16" rx="2.5"/><path d="M5 6.5v12A2.5 2.5 0 0 0 7.5 21H15"/>',
        'heart' => '<path d="M12 20s-7.5-4.6-9.2-9.3C1.6 7.3 3.9 4 7.3 4c2 0 3.6 1.1 4.7 2.7C13.1 5.1 14.7 4 16.7 4c3.4 0 5.7 3.3 4.5 6.7C19.5 15.4 12 20 12 20Z"/>',
        'book' => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-5Z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/>',
        'again' => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/>',
        'exit' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l5-5-5-5M15 12H3"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'send' => '<path d="M12 19V5M5 12l7-7 7 7"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'print' => '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m4 7 8 6 8-6"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
    ][$name] ?? '';
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>';
}

/** Trial, plan and billing box at the top of Start. */
function proAppPlanBox(array $v): string
{
    if (!$v) return '';
    $state = proAcctState($v);
    $msg = ['ok' => 'Thank you! Your plan is set up.', 'canceled' => 'No plan was chosen. You can pick one any time before your trial ends.', 'check' => 'We couldn’t confirm the payment yet. If you were charged, email support@playchirp.com.', 'error' => 'Billing isn’t available right now. Please try again, or email support@playchirp.com.'][(string) ($_GET['plan'] ?? '')] ?? '';
    if (($_GET['survey'] ?? '') === 'thanks') $msg = 'Thank you for the survey! We got your answers, and they help make Chirp Pro better.';
    $flash = $msg !== '' ? '<p class="note t-sand" role="status">' . htmlspecialchars($msg) . '</p>' : '';
    if ($state === 'program') return '<div class="card plan-box">' . $flash . progAppBox($v) . '</div>';
    if ($state === 'trial') {
        $d = proAcctTrialDays($v);
        return '<div class="card plan-box">' . $flash . '<p><b>Free trial: ' . $d . ' day' . ($d === 1 ? '' : 's') . ' left.</b> Choose a plan whenever you’re ready.</p>' . proPlanButtons($v) . '</div>';
    }
    if ($state === 'active' && $v['billing'] === 'card' && !empty($v['customer'])) {
        return '<div class="card plan-box">' . $flash . '<form method="post" action="/pro" class="row-in"><input type="hidden" name="do" value="billing"><p class="grow">Your Chirp Pro plan is active.</p><button class="btn btn-secondary btn-sm" type="submit">Manage billing</button></form></div>';
    }
    return $flash !== '' ? '<div class="card plan-box">' . $flash . '</div>' : '';
}

function proAppPage(): never
{
    header('Content-Type: text/html; charset=utf-8');
    $v = PRO_VERSION;
    $i = fn(string $n) => proIcon($n);
    $guide = proGuideHtml();
    $me = proSignedIn();
    $meName = htmlspecialchars((string) ($me['name'] ?? ''));
    $plan = proAppPlanBox($me ?? []);
    $progAttr = (progLimited($me) ? ' data-program="' . PROG_CLIENT_LIMIT . '"' : '') . ((int) ($me['program'] ?? 0) === 1 ? ' data-track="1"' : '');
    echo proHead('Chirp Pro');
    echo <<<HTML
<body data-view="start"{$progAttr}>
<a class="skip" href="#main">Skip to content</a>

<header class="phone-top">
  <div class="row">
    <span class="brand"><img src="/mascot-128.png" alt="" width="30" height="30"><span class="word">Chirp</span><span class="pro-tag">PRO</span></span>
    <div class="acts">
      <button type="button" class="round" data-again title="Clear everything and begin again">{$i('again')}<span>Begin again</span></button>
      <button type="button" class="round" data-signout aria-label="Sign out and clear" title="Sign out and clear">{$i('exit')}</button>
    </div>
  </div>
</header>

<div class="frame">
  <aside class="side" aria-label="Chirp Pro menu">
    <span class="brand"><img src="/mascot-128.png" alt="" width="34" height="34"><span class="word">Chirp</span><span class="pro-tag">PRO</span></span>
    <div class="card status-card">
      <div class="who"><span><img src="/mascot-128.png" alt="" width="30" height="30"></span><span><b>{$meName}</b><span class="xs soft">Nothing you type is saved</span></span></div>
    </div>
    <nav class="nav mt1" aria-label="Main">
      <button type="button" data-go="start">{$i('home')}<span>Start here</span></button>
      <div class="nav-label">Your three steps</div>
      <button type="button" data-go="client"><span class="ic">{$i('user')}</span>Client sketch<span class="step">1</span></button>
      <button type="button" data-go="consult" class="ask"><span class="ic">{$i('chat')}</span>Consult<span class="step">2</span></button>
      <button type="button" data-go="plan"><span class="ic">{$i('plan')}</span>Practice plan<span class="count" data-plan-count data-n="0">0</span><span class="step">3</span></button>
      <div class="nav-label">Your clients</div>
      <button type="button" data-go="clients"><span class="ic">{$i('users')}</span>My clients</button>
      <div class="nav-label">Reference</div>
      <button type="button" data-go="skills"><span class="ic">{$i('cards')}</span>Skills library</button>
      <button type="button" data-go="resources"><span class="ic">{$i('heart')}</span>Resources</button>
      <button type="button" data-go="guide"><span class="ic">{$i('book')}</span>User guide</button>
    </nav>
    <div class="side-foot nav">
      <button type="button" data-again><span class="ic">{$i('again')}</span>Begin again</button>
      <button type="button" data-signout class="danger"><span class="ic">{$i('exit')}</span>Sign out and clear</button>
    </div>
  </aside>

  <div class="main-col">
    <div class="main-row">
      <main id="main">
        <div class="inner">

<!-- ============ START ============ -->
<section class="view" id="view-start" data-view="start" aria-labelledby="h-start">
  <header class="ph">
    <div class="row"><span class="tile t-mint"><img src="/mascot-128.png" alt="" width="44" height="44"></span>
      <div><h1 id="h-start">Welcome to Chirp Pro</h1><p class="sub">For therapists, counselors and DBT teams</p></div></div>
    <p class="dek">Plan DBT skills practice for the people you support. Describe them in general terms, talk it through with Chirp, then print or email a practice plan.</p>
  </header>
  {$plan}
  <div class="how">
    <button type="button" class="how-card t-sky" data-go="client"><span class="top"><span class="emo" aria-hidden="true">👤</span><span class="num">Step 1</span></span><h2>Sketch your client</h2><p>Age group, setting, what you’re working on. No names or details that could identify them.</p></button>
    <button type="button" class="how-card t-mint" data-go="consult"><span class="top"><span class="emo" aria-hidden="true">💬</span><span class="num">Step 2</span></span><h2>Consult with Chirp</h2><p>Pick what you want to do, start from an example, edit it to fit, then press Send.</p></button>
    <button type="button" class="how-card t-sand" data-go="plan"><span class="top"><span class="emo" aria-hidden="true">📝</span><span class="num">Step 3</span></span><h2>Share a practice plan</h2><p>Add the skills you chose, then print or email a handout with room to write.</p></button>
  </div>
  <div class="next-bar bare">
    <button type="button" class="btn btn-primary" data-go="client">Start with step 1 {$i('arrow')}</button>
    <button type="button" class="btn btn-secondary" data-go="guide">Read the user guide</button>
  </div>
  <p class="note t-mint mt1"><span aria-hidden="true">🔒</span><span><b>Nothing is saved.</b> Everything lives in this tab only. It clears when you tap Begin again, sign out, close the tab or step away for 30 minutes. It isn’t linked to any Chirp member account.</span></p>
  <div class="sh"><span class="tile t-lav" aria-hidden="true">🎓</span><div><h2>Or try a practice scenario</h2><p>Made-up clients for trying Chirp Pro or training staff. Picking one fills in steps 1 and 2 for you, and you press Send.</p></div></div>
  <div class="scen-grid" id="scenGrid"></div>
</section>

<!-- ============ CLIENT ============ -->
<section class="view" id="view-client" data-view="client" aria-labelledby="h-client">
  <ol class="steps" data-steps></ol>
  <header class="ph">
    <div class="row"><span class="tile t-sky" aria-hidden="true">👤</span><div><h1 id="h-client">Who you’re helping</h1><p class="sub">Step 1 of 3 · every field is optional</p></div></div>
    <p class="dek">Chirp reads this sketch with every message you send, so its ideas fit this person. Use general terms only: no names, birthdays, schools, towns or contact details.</p>
  </header>
  <form id="caseForm" class="form-grid" autocomplete="off">
    <div class="two">
      <div><label class="label" for="f-age">Age group</label><span class="help">Changes the examples and language Chirp uses.</span>
        <select class="field" id="f-age" name="age"><option value="">Not set</option><option>13 to 17</option><option>18 to 25</option><option>26 to 64</option><option>65 and older</option></select></div>
      <div><label class="label" for="f-setting">Setting</label><span class="help">Where you’ll teach or coach the skills.</span>
        <select class="field" id="f-setting" name="setting"><option value="">Not set</option><option>Individual therapy</option><option>Skills group</option><option>Intensive outpatient or partial hospital</option><option>Residential</option><option>School or college counseling</option><option>Family or multifamily group</option></select></div>
    </div>
    <div><label class="label" for="f-stage">Where they are with DBT</label><span class="help">Helps Chirp decide between reviewing a known skill and teaching a new one.</span>
      <select class="field" id="f-stage" name="stage"><option value="">Not set</option><option>New to DBT skills</option><option>Learning skills, practicing sometimes</option><option>Knows skills, struggles to use them in the moment</option><option>Generalizing and maintaining</option></select></div>
    <fieldset><legend class="label">Words for this client</legend><span class="help">How Chirp writes scripts, examples and handouts for them.</span><div class="talkopts" role="group" aria-label="Words for this client" data-talkgroup="full"></div></fieldset>
    <fieldset><legend class="label">What you’re working on</legend><span class="help">Tap all that apply.</span><div class="chips" id="targetChips"></div></fieldset>
    <fieldset><legend class="label">Modules already taught</legend><span class="help">Chirp will favor skills they already know when those fit.</span><div class="chips" id="knownChips"></div></fieldset>
    <div><label class="label" for="f-notes">Anything else that matters</label><span class="help">Patterns, strengths, what has or hasn’t worked. Keep it general.</span>
      <textarea class="field" id="f-notes" name="notes" rows="5" maxlength="1500" placeholder="For example: gets flooded after arguments with a parent, then shuts down or texts friends late at night. Responds well to humor."></textarea></div>
  </form>
  <div class="phi-warn" data-phi hidden>This looks like it may include a name, email, phone number or date. Please remove identifying details.</div>
  <div class="next-bar">
    <button type="button" class="btn btn-primary" data-go="consult">Next: consult with Chirp {$i('arrow')}</button>
    <span class="small soft">You can come back and change this any time.</span>
  </div>
</section>

<!-- ============ CONSULT ============ -->
<section class="view" id="view-consult" data-view="consult" aria-labelledby="h-consult">
  <ol class="steps" data-steps></ol>
  <div class="c-head">
    <span class="av"><img src="/mascot-128.png" alt="" width="40" height="40"></span>
    <div><h1 id="h-consult">Consult</h1><p class="stat" id="cStat">Step 2 of 3 · nothing is saved</p></div>
    <div class="acts"><div class="talk" role="group" aria-label="Words for this client" data-talkgroup="compact"></div><button type="button" class="round" id="copyNotes" hidden>{$i('copy')}<span>Copy notes</span></button></div>
  </div>
  <div class="tailored" id="tailored"></div>
  <p class="mode-q" id="modeQ">What would you like to do?</p>
  <div class="modes" role="radiogroup" aria-labelledby="modeQ" id="modes"></div>
  <p class="mode-hint" id="modeHint"></p>
  <div class="sr-only" id="say" role="status" aria-live="polite" aria-atomic="true"></div><div class="thread" id="thread" role="log" aria-label="Consult conversation"></div>
  <div class="composer-wrap">
    <div class="phi-warn" data-phi hidden>This looks like it may include a name, email, phone number or date. Please remove identifying details before sending.</div>
    <p class="compose-help" id="composeHelp" hidden><span class="n">✎</span><span>Edit the words in the box to fit your client, then press Send.</span></p>
    <form class="composer" id="composer">
      <label for="msg" class="sr-only">Message Chirp Pro</label>
      <textarea id="msg" rows="1" maxlength="4000" placeholder="Describe the situation, or tap an example above"></textarea>
      <button type="submit" class="send" id="sendBtn" aria-label="Send">{$i('send')}</button>
    </form>
    <p class="foot-note">Chirp Pro supports your clinical judgment. It doesn’t diagnose and isn’t a medical device. For danger right now, follow your protocol and call 911 or 988.</p>
  </div>
</section>

<!-- ============ PLAN ============ -->
<section class="view" id="view-plan" data-view="plan" aria-labelledby="h-plan">
  <ol class="steps" data-steps></ol>
  <header class="ph">
    <div class="row"><span class="tile t-sand" aria-hidden="true">📝</span><div><h1 id="h-plan">Practice plan</h1><p class="sub">Step 3 of 3 · print it or email it</p></div></div>
    <p class="dek">Add skills from the consult or the skills library. Put them in order, add a focus for the week, then make a handout your client can write on.</p>
  </header>
  <div class="empty-box" id="planEmpty"><p><b>No skills in the plan yet.</b> Tap “Add to plan” on any skill Chirp suggests, or browse the full list.</p>
    <button type="button" class="btn btn-secondary btn-sm" data-go="skills">Browse the skills library</button> <button type="button" class="btn btn-secondary btn-sm" data-go="consult">Back to the consult</button></div>
  <ol class="plan-list" id="planList"></ol>
  <div id="planMore" hidden>
    <div class="sh"><span class="tile t-mint" aria-hidden="true">🎯</span><div><h2>Focus for this week</h2><p>One sentence your client will see at the top of the handout.</p></div></div>
    <label class="sr-only" for="planGoal">Focus for this week</label>
    <textarea class="field" id="planGoal" rows="2" maxlength="300" placeholder="For example: use TIPP when urges hit 7 out of 10, then STOP before texting"></textarea>
    <div class="sh"><span class="tile t-sky" aria-hidden="true">📄</span><div><h2>What to include</h2><p>Every option leaves real room to write by hand.</p></div></div>
    <div class="opts">
      <label class="opt"><input type="checkbox" id="optViz" checked><span><b>A picture of each skill</b><span>A simple diagram of the steps, so the skill is easy to remember.</span></span></label>
      <label class="opt"><input type="checkbox" id="optWrite" checked><span><b>Space to plan each skill</b><span>When I’ll use it, what might get in the way, and how I’ll remember.</span></span></label>
      <label class="opt"><input type="checkbox" id="optLog" checked><span><b>A 7-day practice log</b><span>Big boxes for each day, with a 0 to 10 “how much it helped” scale.</span></span></label>
      <label class="opt"><input type="checkbox" id="optReview"><span><b>A next-session review page</b><span>What worked, what didn’t, and questions to bring to session.</span></span></label>
    </div>
    <div class="sh"><span class="tile t-sage" aria-hidden="true">📤</span><div><h2>Share it</h2><p>Nothing is stored by Chirp. Email opens your own email app with the plan filled in.</p></div></div>
    <div class="share">
      <button type="button" class="btn btn-primary" id="printPlan">{$i('print')}Print handout</button>
      <button type="button" class="btn btn-secondary" id="emailPlan">{$i('mail')}Email plan</button>
      <button type="button" class="btn btn-secondary" id="copyPlan">{$i('copy')}Copy as text</button>
    </div>
    <p class="small soft mt06">Tip: to email the full handout with pictures, choose Print, then “Save as PDF”, and attach the file to your email.</p>
  </div>
</section>

<!-- ============ SKILLS ============ -->
<section class="view" id="view-skills" data-view="skills" aria-labelledby="h-skills">
  <header class="ph">
    <div class="row"><span class="tile t-lav" aria-hidden="true">🃏</span><div><h1 id="h-skills">Skills library</h1><p class="sub" id="skillCount">DBT skills, in plain words</p></div></div>
    <p class="dek">Tap a skill to see its steps and picture. Add it to the plan, or ask Chirp how to teach it to this person.</p>
  </header>
  <div class="search">{$i('search')}<label for="libSearch" class="sr-only">Search skills</label><input type="search" id="libSearch" placeholder="Search, for example “urges” or “DEAR MAN”"></div>
  <div class="mod-tabs" id="modTabs"></div>
  <div class="lib" id="libGrid"></div>
</section>

<!-- ============ RESOURCES ============ -->
<section class="view" id="view-resources" data-view="resources" aria-labelledby="h-res">
  <header class="ph">
    <div class="row"><span class="tile t-blush" aria-hidden="true">💗</span><div><h1 id="h-res">Resources</h1><p class="sub">Organizations Chirp recommends</p></div></div>
    <p class="dek">Places you can point clients and families to, plus support for you. Chirp isn’t affiliated with these organizations.</p>
  </header>
  <div class="crisis-box"><p><b>Someone in danger right now?</b> Follow your agency’s risk protocol. Call 911 for an emergency. The 988 Suicide &amp; Crisis Lifeline is open 24/7 by call or text.</p>
    <div class="row"><a class="btn btn-dark btn-sm" href="tel:911">Call 911</a><a class="btn btn-secondary btn-sm" href="tel:988">Call 988</a><a class="btn btn-secondary btn-sm" href="sms:988">Text 988</a></div></div>
  <div class="sh"><span class="tile t-mint" aria-hidden="true">🤝</span><div><h2>Recommended organizations</h2><p>Each one opens in a new tab.</p></div></div>
  <div class="orgs" id="orgs"></div>
</section>

<!-- ============ MY CLIENTS (clients) ============ -->
<section class="view" id="view-clients" data-view="clients" aria-labelledby="h-clients">
  <header class="ph">
    <div class="row"><span class="tile t-sage" aria-hidden="true">📈</span><div><h1 id="h-clients">My clients</h1><p class="sub">Time spent and skills completed, never chats</p></div></div>
    <p class="dek">Clients who use Chirp can choose to share their progress with you. You see how much time they spend practicing and which skills they complete. You never see their chats, moods or notes.</p>
  </header>
  <div id="clientsApp"><p class="soft">Loading…</p></div>
</section>

<!-- ============ GUIDE ============ -->
<section class="view" id="view-guide" data-view="guide" aria-labelledby="h-guide">
{$guide}
</section>

        </div>
      </main>
      <div class="aside" id="aside">
        <section class="a-card" aria-labelledby="a-t">
          <h2 id="a-t"><span aria-hidden="true">🎯</span>Chirp is tailoring to</h2>
          <ul class="list" id="asideSketch"></ul>
          <button type="button" class="btn btn-secondary btn-sm" data-go="client">Edit client sketch</button>
        </section>
        <section class="a-card" aria-labelledby="a-p">
          <h2 id="a-p"><span aria-hidden="true">📝</span>Practice plan</h2>
          <ul class="mini" id="asidePlan"></ul>
          <button type="button" class="btn btn-secondary btn-sm" data-go="plan">Open the plan</button>
        </section>
        <section class="crisis-box">
          <p><b>Risk comes first.</b> Chirp Pro is a planning aid. For danger right now, follow your protocol and call 911 or 988.</p>
        </section>
      </div>
    </div>
  </div>
</div>

<div class="tabbar-space" aria-hidden="true"></div>
<nav class="tabbar" aria-label="Tabs">
  <ul>
    <li><button type="button" data-go="start">{$i('home')}Start</button></li>
    <li><button type="button" data-go="client">{$i('user')}Client</button></li>
    <li><button type="button" data-go="consult" class="ask"><span class="bub"><img src="/mascot-128.png" alt="" width="30" height="30"></span>Consult</button></li>
    <li><button type="button" data-go="plan">{$i('plan')}<span class="count" data-plan-count data-n="0">0</span>Plan</button></li>
    <li><button type="button" id="menuBtn" aria-expanded="false">{$i('menu')}Menu</button></li>
  </ul>
</nav>

<div class="sheet" id="menuSheet" hidden>
  <div role="dialog" aria-modal="true" aria-label="Menu">
    <div class="sheet-head"><p class="display sheet-title">Menu</p><button type="button" class="round" id="menuClose" aria-label="Close menu">{$i('close')}</button></div>
    <div class="grid2 nav">
      <button type="button" data-go="clients"><span class="ic">{$i('users')}</span>My clients</button>
      <button type="button" data-go="skills"><span class="ic">{$i('cards')}</span>Skills</button>
      <button type="button" data-go="resources"><span class="ic">{$i('heart')}</span>Resources</button>
      <button type="button" data-go="guide"><span class="ic">{$i('book')}</span>User guide</button>
      <button type="button" data-again><span class="ic">{$i('again')}</span>Begin again</button>
      <button type="button" data-signout class="danger"><span class="ic">{$i('exit')}</span>Sign out</button>
    </div>
  </div>
</div>

<div class="modal" id="skillModal" hidden><div role="dialog" aria-modal="true" aria-labelledby="skTitle" id="skillBody"></div></div>
<div class="print-sheet" id="printSheet" aria-hidden="true"></div>
<div class="toast" id="toast" role="status" hidden></div>
<script src="/pro?asset=tidy&amp;v={$v}"></script>
<script src="/pro?asset=js&amp;v={$v}"></script>
<script src="/pro?asset=clients&amp;v={$v}"></script>
</body></html>
HTML;
    exit;
}

/** The Chirp Pro user guide: how to use it, clinical guidance, and what it is and isn't. */
function proGuideHtml(): string
{
    return <<<'HTML'
<header class="ph">
  <div class="row"><span class="tile t-sage" aria-hidden="true">📘</span><div><h1 id="h-guide">Chirp Pro user guide</h1><p class="sub">How to use it, clinical guidance, and limits</p></div></div>
  <p class="dek">A full walk-through for people who like to read the instructions first. It takes about eight minutes to read.</p>
</header>
<nav class="guide-nav" aria-label="On this page">
  <a class="chip" href="#g-what">What it is</a><a class="chip" href="#g-start">Getting started</a><a class="chip" href="#g-modes">The five modes</a><a class="chip" href="#g-words">Everyday words or DBT terms</a><a class="chip" href="#g-plan">Plans and handouts</a><a class="chip" href="#g-clients">My clients</a><a class="chip" href="#g-clinical">Clinical guidance</a><a class="chip" href="#g-risk">Risk and safety</a><a class="chip" href="#g-privacy">Privacy</a><a class="chip" href="#g-tips">Tips</a>
</nav>
<div class="prose">
<h2 id="g-what">What Chirp Pro is, and what it isn’t</h2>
<p>Chirp Pro is a consultation and planning space for therapists, counselors, DBT skills trainers and program staff. You describe the person you’re helping in general terms, and Chirp helps you think through which DBT skills to recommend, how to teach them, and how to turn them into a realistic week of practice.</p>
<div class="is-isnt">
  <div class="t-mint"><h3>Chirp Pro is</h3><ul>
    <li>A thinking partner for skills selection, chain analysis and rehearsal</li>
    <li>A fast way to make clear, friendly handouts with room to write</li>
    <li>A training tool for new staff, using made-up practice scenarios</li>
    <li>Built on standard DBT skills, described in Chirp’s own words</li></ul></div>
  <div class="t-blush"><h3>Chirp Pro isn’t</h3><ul>
    <li>A diagnostic tool, a medical device or a crisis service</li>
    <li>A replacement for supervision, your consultation team or your agency’s protocols</li>
    <li>A record system: the workspace saves nothing, and “My clients” shows only time and skills</li>
    <li>A substitute for formal DBT training or the original DBT manuals</li></ul></div>
</div>
<p>You stay the clinician. Chirp offers options and reasoning; you decide what fits the person in front of you.</p>

<h2 id="g-start">Getting started in three steps</h2>
<h3>Step 1: Sketch your client</h3>
<p>Open <b>Client sketch</b> and fill in whatever helps: age group, setting, where they are with DBT, what you’re working on, and modules already taught. Every field is optional, but the more you add, the more specific Chirp gets. Chirp reads the sketch with every message, and the “Chirp is tailoring to” box shows exactly what it sees.</p>
<p>Use general terms only. Write “a 15-year-old in a skills group”, not a name, school or town. Chirp warns you if something looks like a name, email, phone number or date, and removes obvious contact details before anything is sent.</p>
<h3>Step 2: Consult with Chirp</h3>
<p>Choose what you want to do from the five modes. Each mode shows a few examples. Tapping an example copies it into the message box so you can change the words in the highlighted spots to fit your client. Nothing is sent until you press <b>Send</b>.</p>
<p>After each reply, Chirp suggests skills (tap a skill to see it, or tap “Add to plan”) and offers follow-up ideas. Follow-ups work the same way: they copy into the box for you to edit and send.</p>
<h3>Step 3: Share a practice plan</h3>
<p>Open <b>Practice plan</b> to put the chosen skills in order, add a one-line focus for the week, and pick what the handout should include. Then print it, email it from your own email app, or copy it as text into your notes.</p>

<h2 id="g-modes">The five modes</h2>
<ul>
  <li><b>Recommend skills.</b> Describe a pattern your client keeps running into. Chirp suggests two to four skills, ranked, with why each fits, when to use it and one practice assignment.</li>
  <li><b>Walk a chain.</b> Describe a problem behavior. Chirp walks a behavior chain analysis with you one or two links at a time, then marks where skills could break the chain, plus repair and prevention.</li>
  <li><b>Rehearse.</b> Chirp plays your client, with believable resistance, so you can practice orienting, teaching or coaching a skill. Out-of-character feedback appears in a coach note. Type “pause” to step out of the role-play.</li>
  <li><b>Practice plan.</b> Chirp turns the skills in your plan into a realistic week: when, how often, cues, diary card tracking and how to review it next session.</li>
  <li><b>Explain it simply.</b> Chirp writes a short, plain-language script you could say to this person, with a metaphor that fits their age and world.</li>
</ul>

<h2 id="g-words">Everyday words or DBT terms</h2>
<p>Some clients want to learn the language of DBT. Others don’t want skills practice to feel like therapy training. The <b>Words for this client</b> switch, in the client sketch and at the top of Consult, sets how Chirp writes anything meant for your client: scripts, examples, practice assignments and the handout.</p>
<ul>
  <li><b>DBT terms</b> (the default) names each skill and module and spells out acronyms, for example “TIPP, a distress tolerance skill”. Use it when you want your client to get familiar with the terms.</li>
  <li><b>Everyday words</b> keeps client-facing wording plain, for example “Let’s try something to calm your body down”. The handout leads with a friendly name for each skill and lists the DBT name in small print.</li>
</ul>
<p>Chirp still talks to you, colleague to colleague, in standard DBT language either way. Your clients can pick the same setting for themselves in the Chirp app, under Settings, or with the Plain / DBT switch at the top of the chat.</p>
<h3>Default settings for your clients</h3>
<p>In <b>My clients</b>, signed in to your clinician account, <b>Default settings</b> lets you pick the word style for every client who shares with you: let each client choose, Everyday words or DBT terms. Clients see “Suggested by” with your name when Chirp asks how it should talk with them, and their own choice always comes first. Your default also sets the starting <b>Words for this client</b> in Consult.</p>

<h2 id="g-plan">Plans and handouts</h2>
<p>The handout is built for writing on. Depending on what you tick, it includes a diagram of each skill’s steps, lined space for when the client will use it and what might get in the way, step checkboxes, a seven-day log with large boxes and a 0 to 10 “how much it helped” scale, and an optional review page for the next session.</p>
<p><b>Print</b> opens your browser’s print window, where you can also choose “Save as PDF”. <b>Email plan</b> opens your own email app with a text version of the plan, addressed to no one, so you choose the recipient. Chirp never sends or stores the email. If you email clients, follow your agency’s rules for secure messaging.</p>

<h2 id="g-clients">My clients: seeing how practice is going</h2>
<p>Clients who use Chirp can choose to share their practice with you. You see how many minutes they spent in Chirp each day and which skills they completed, so you can open the next session with what actually happened. You never see their chats with Chirp, moods, diary cards, notes or anything they type.</p>
<h3>How to link a client</h3>
<ol>
  <li>Sign in to Chirp Pro with your own account and open <b>My clients</b>. Each clinician has their own login, so you see only your own clients.</li>
  <li>Your client opens Chirp, goes to <b>Settings</b>, then <b>Share my progress</b>, and taps <b>Get a sharing code</b>. They read you the six-letter code in session or send it to you.</li>
  <li>Type the code into <b>Add a client</b> with a private label, such as their initials. Codes work once and expire after 24 hours.</li>
</ol>
<h3>What you’ll see</h3>
<ul>
  <li>Time this week, days practiced out of the last seven, and skills completed, with a bar for each day.</li>
  <li>Tap a client for the last four weeks and which skills they used most.</li>
  <li>Only from the day they shared. Nothing from before, and nothing older than 120 days.</li>
</ul>
<h3>Using it well</h3>
<ul>
  <li>Treat the numbers as a conversation starter, not a score. Low minutes can mean a hard week, a lost phone or practice done on paper.</li>
  <li>Reinforce effort and any skill use, and troubleshoot gently when practice drops. Avoid anything that feels like surveillance.</li>
  <li>Your client can stop sharing at any time in their Settings, and you can stop viewing a client from their card. Talk about sharing as part of your consent and confidentiality agreements.</li>
  <li>Chirp Pro isn’t a monitoring or crisis tool. It doesn’t send alerts, and low activity isn’t a sign of risk on its own.</li>
</ul>

<h2 id="g-clinical">Clinical guidance</h2>
<h3>Keep the DBT frame</h3>
<ul>
  <li><b>Target hierarchy first.</b> Life-threatening behaviors come before therapy-interfering behaviors, which come before quality-of-life targets. If the sketch or a message mentions risk, Chirp will flag it and put safety first, and so should the plan.</li>
  <li><b>Match the skill to arousal.</b> At very high arousal, body-based distress tolerance skills such as TIPP tend to work better than thinking skills such as Check the Facts. Chirp will often suggest a “when urges hit 7 out of 10” cue for this reason.</li>
  <li><b>Favor known skills.</b> Practicing a skill the client already knows usually beats introducing a new one. Tell Chirp which modules you’ve taught.</li>
  <li><b>Plan for generalization.</b> A practice plan should name the real moment the skill is for (after a family argument, at 11 PM, before an exam), not just “practice daily”.</li>
  <li><b>Troubleshoot practice.</b> When homework doesn’t happen, ask Chirp to help you look for the reason: willfulness, a skill that’s too abstract, an environment that punishes it, or simply no cue to remember.</li>
</ul>
<h3>Use the output with judgment</h3>
<ul>
  <li>Read every suggestion as a draft from a colleague, not a prescription. Check it against your training, your case formulation and your supervisor’s input.</li>
  <li>AI can be wrong, can sound more certain than it should, and can miss context you know. If a reply doesn’t fit, say why and ask again, or set it aside.</li>
  <li>Chirp describes skills in its own words. For official handouts and worksheets, use the DBT skills training materials your program licenses.</li>
  <li>DBT was developed by Marsha M. Linehan. Chirp is an independent tool and isn’t endorsed by, or affiliated with, any DBT training or certification body.</li>
</ul>
<h3>Teens and families</h3>
<p>For clients aged 13 to 17, Chirp uses school, friendship and family examples. When rehearsing with a parent in mind, consider the Walking the Middle Path skills, and keep your consent and confidentiality agreements with the family in view.</p>

<h2 id="g-risk">Risk and safety</h2>
<p>When a conversation mentions suicide, self-harm, abuse, violence or other danger, Chirp marks the reply with a red safety note. It will suggest following your risk assessment and safety planning procedures, consulting your team or supervisor, and contacting emergency services when danger is imminent. Mandatory reporting duties may apply.</p>
<p>Chirp Pro can’t assess risk, can’t contact anyone and doesn’t monitor clients. Your agency’s protocol always comes first. If you’re having a hard time yourself, 988 is there for you too, and consultation and peer support are part of good DBT practice.</p>

<h2 id="g-privacy">Privacy</h2>
<ul>
  <li><b>Nothing is saved.</b> The sketch, the conversation and the plan live only in this browser tab. They clear when you tap Begin again, sign out, close the tab or are idle for 30 minutes.</li>
  <li><b>Keep it anonymous.</b> Don’t enter names, birthdays, schools, addresses, phone numbers, emails or record numbers. Chirp checks for these and removes obvious contact details, but you are the first line of protection.</li>
  <li><b>How replies are made.</b> Your message and sketch are sent to Claude, the AI made by Anthropic, to write the reply. Chirp’s server passes them along without keeping a copy. Chirp keeps only anonymous daily counts, such as how many messages were sent.</li>
  <li><b>Your account.</b> Chirp keeps your name, practice, email, password (stored scrambled), plan and a simple count of how many consult messages you send, so Chirp Support can help you. Never what you type.</li>
  <li><b>Client progress, only by choice.</b> Your conversations in Chirp Pro are never linked to a client. A client’s minutes and completed skills appear under My clients only after they give you a sharing code, and disappear for you when either of you stops sharing.</li>
</ul>

<h2 id="g-tips">Tips for better results</h2>
<ul>
  <li>Say what you’ve already tried and how it went. “They know TIPP but forget it at night” gets a sharper answer than “recommend skills”.</li>
  <li>Ask for a format: “give me a two-minute script”, “make it a checklist”, or “shorter, please”.</li>
  <li>Switch modes mid-conversation. Recommend skills, then Rehearse to practice teaching the top one, then Practice plan to write the week.</li>
  <li>Use <b>Copy notes</b> to paste a summary into your own records, following your agency’s documentation rules.</li>
  <li>Use the practice scenarios on the Start page to train new staff without touching real client information.</li>
</ul>
<p class="small soft mt15">Questions or ideas about Chirp Pro? Write to support@playchirp.com anytime.</p>
</div>
HTML;
}

// ---------------------------------------------------------------------------
// Chat

function proChat(): never
{
    if (chirpThrottle('prochat', 15)) proJson(['error' => 'slow'], 429);

    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body) || !is_array($body['messages'] ?? null)) proJson(['error' => 'bad'], 400);

    $mode = in_array($body['mode'] ?? '', ['recommend', 'chain', 'rehearse', 'plan', 'explain'], true) ? $body['mode'] : 'recommend';

    $history = [];
    foreach ($body['messages'] as $m) {
        if (!is_array($m)) continue;
        $role = $m['role'] ?? '';
        $content = $m['content'] ?? '';
        if (!in_array($role, ['user', 'assistant'], true) || !is_string($content)) continue;
        $content = mb_substr($content, 0, $role === 'user' ? PRO_MAX_INPUT : 8000);
        if ($role === 'user') $content = proRedact($content);
        $history[] = ['role' => $role, 'content' => $content];
    }
    $history = array_slice($history, -PRO_MAX_HISTORY);
    while ($history && $history[0]['role'] !== 'user') array_shift($history);
    $last = end($history);
    if (!$last || $last['role'] !== 'user' || trim($last['content']) === '') proJson(['error' => 'empty'], 400);

    $sketch = is_array($body['sketch'] ?? null) ? $body['sketch'] : [];
    $catalog = proSkills();
    $validIds = array_flip(array_column($catalog['skills'], 'id'));

    $settings = proPrivateSettings();
    $apiKey = chirpAnthropicKey();
    $autoload = __DIR__ . '/vendor/autoload.php';
    if ($apiKey === '' || !is_file($autoload)) proJson(['error' => 'offline'], 503);
    require $autoload;

    $system = proSystemPrompt($catalog) . "\n\nToday's date: " . gmdate('l, F j, Y') . '.';
    $context = "Mode the clinician picked: " . proModeLabel($mode) . "\n" . proSketchText($sketch);
    // Words for this client (the clinician's switch): DBT terms (default) or everyday words.
    $talkPrompt = $catalog['talk']['prompts'][($body['talk'] ?? '') === 'everyday' ? 'everyday' : 'dbt'] ?? '';
    if ($talkPrompt !== '') $context .= "\n\n" . $talkPrompt;
    $model = $settings['model'] ?? getenv('CHIRP_MODEL') ?: 'claude-opus-5-5';
    chirpCount(['pro_msg' => 1, 'pro_mode:' . $mode => 1]);
    @set_time_limit(180);
    [$parsed, $err] = proAsk($apiKey, $model, $system, $context, $history);
    if ($parsed === null) {
        chirpCount(['pro_error' => 1]);
        proJson(['error' => $err === 'timeout' ? 'slow_ai' : ($err === 'auth' ? 'auth' : 'ai')], 502);
    }

    try {
        chirpCount(['pro_tokens_in' => (int) ($parsed['_in'] ?? 0), 'pro_tokens_out' => (int) ($parsed['_out'] ?? 0)]);
    } catch (\Throwable) {}

    $ids = array_values(array_unique(array_filter(is_array($parsed['skill_ids'] ?? null) ? $parsed['skill_ids'] : [], fn($id) => is_string($id) && isset($validIds[$id]))));
    proJson([
        'reply' => $parsed['reply'],
        'skillIds' => array_slice($ids, 0, 5),
        'coachNote' => is_string($parsed['coach_note'] ?? null) ? $parsed['coach_note'] : '',
        'nextSteps' => array_slice(array_values(array_filter(is_array($parsed['next_steps'] ?? null) ? $parsed['next_steps'] : [], 'is_string')), 0, 3),
        'risk' => (bool) ($parsed['risk'] ?? false),
        'redacted' => $last['content'] !== mb_substr((string) (end($body['messages'])['content'] ?? ''), 0, PRO_MAX_INPUT),
    ]);
}

/**
 * One Claude call. Returns [parsed array or null, error code]. Errors are written to
 * chirp-data/pro-errors.log with the reason only (never what anyone typed).
 */
function proAsk(string $apiKey, string $model, string $system, string $context, array $history): array
{
    $t0 = microtime(true);
    try {
        $client = new \Anthropic\Client(apiKey: $apiKey, requestOptions: ['timeout' => 75, 'maxRetries' => 1]);
        $message = $client->beta->messages->create(
            model: $model,
            maxTokens: 1800,
            betas: ['server-side-fallback-2026-07-01'],
            fallbacks: 'default',
            system: [
                ['type' => 'text', 'text' => $system, 'cacheControl' => ['type' => 'ephemeral']],
                ['type' => 'text', 'text' => $context],
            ],
            messages: $history,
            outputConfig: [
                'effort' => 'low',
                'format' => [
                    'type' => 'json_schema',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'reply' => ['type' => 'string'],
                            'skill_ids' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'coach_note' => ['type' => 'string'],
                            'next_steps' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'risk' => ['type' => 'boolean'],
                        ],
                        'required' => ['reply', 'skill_ids', 'coach_note', 'next_steps', 'risk'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        );
    } catch (\Throwable $e) {
        $msg = $e->getMessage();
        $code = (stripos($msg, 'timed out') !== false || stripos($msg, 'timeout') !== false) ? 'timeout' : ($e instanceof \Anthropic\Core\Exceptions\AuthenticationException ? 'auth' : 'api');
        proLogError($code, get_class($e) . ': ' . $msg, microtime(true) - $t0);
        return [null, $code];
    }
    $parsed = null;
    if ($message->stopReason !== 'refusal') {
        foreach ($message->content as $block) {
            if ($block->type === 'text') { $parsed = json_decode($block->text, true); break; }
        }
    }
    if (!is_array($parsed) || !is_string($parsed['reply'] ?? null)) {
        proLogError('parse', 'stop=' . ($message->stopReason ?? '?'), microtime(true) - $t0);
        return [null, 'parse'];
    }
    try {
        $parsed['_in'] = (int) ($message->usage->inputTokens ?? 0);
        $parsed['_out'] = (int) ($message->usage->outputTokens ?? 0);
    } catch (\Throwable) {}
    $parsed['_secs'] = round(microtime(true) - $t0, 1);
    return [$parsed, ''];
}

function proLastError(): string
{
    $f = chirpDataDir() . '/pro-errors.log';
    if (!is_file($f)) return '';
    $lines = file($f, FILE_IGNORE_NEW_LINES) ?: [];
    return (string) end($lines);
}

function proLogError(string $code, string $detail, float $secs): void
{
    $line = gmdate('c') . " {$code} " . round($secs, 1) . "s " . mb_substr(str_replace(["\r", "\n"], ' ', $detail), 0, 400) . "\n";
    $f = chirpDataDir() . '/pro-errors.log';
    if (is_file($f) && filesize($f) > 200000) @rename($f, $f . '.old');
    @file_put_contents($f, $line, FILE_APPEND | LOCK_EX);
    error_log('Chirp Pro: ' . $line);
}

/** Remove obvious identifiers before anything leaves the server. */
function proRedact(string $t): string
{
    $t = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email removed]', $t) ?? $t;
    $t = preg_replace('/\b\d{3}-\d{2}-\d{4}\b/', '[number removed]', $t) ?? $t;
    $t = preg_replace('/(?<!\w)(\+?1[\s.-]?)?\(?\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{4}(?!\w)/', '[phone removed]', $t) ?? $t;
    $t = preg_replace('/\b\d{1,2}[\/.-]\d{1,2}[\/.-](19|20)?\d{2}\b/', '[date removed]', $t) ?? $t;
    return $t;
}

function proAssets(): array
{
    if (!defined('CHIRP_PRO')) define('CHIRP_PRO', true);
    static $a = null;
    return $a ??= require __DIR__ . '/pro-assets.php';
}

function proSkills(): array
{
    $d = json_decode(proAssets()['skills'], true);
    return is_array($d) ? $d : ['modules' => [], 'skills' => []];
}

function proPrivateSettings(): array
{
    foreach ([dirname(__DIR__, 2), dirname(__DIR__, 3)] as $dir) {
        $file = $dir . '/playchirp-config.php';
        if (is_file($file)) {
            $s = require $file;
            return is_array($s) ? $s : [];
        }
    }
    return [];
}

function proModeLabel(string $mode): string
{
    return [
        'recommend' => 'Recommend skills: suggest the best-fitting skills to practice and why.',
        'chain' => 'Walk a chain: help the clinician map a behavior chain and find where skills fit.',
        'rehearse' => 'Rehearse with a client: you play the client so the clinician can practice teaching or coaching a skill.',
        'plan' => 'Build a practice plan: turn chosen skills into a realistic week of practice.',
        'explain' => 'Explain it simply: help the clinician explain a skill in words that fit this person.',
    ][$mode];
}

function proSketchText(array $s): string
{
    $clean = fn($v, $n) => is_string($v) ? proRedact(mb_substr(trim($v), 0, $n)) : '';
    $list = fn($v) => is_array($v) ? implode(', ', array_slice(array_filter(array_map(fn($x) => $clean($x, 60), $v)), 0, 20)) : '';
    $lines = array_filter([
        'Age group' => $clean($s['age'] ?? '', 40),
        'Setting' => $clean($s['setting'] ?? '', 80),
        'Where they are with DBT' => $clean($s['stage'] ?? '', 80),
        'Working on' => $list($s['targets'] ?? []),
        'Modules already taught' => $list($s['known'] ?? []),
        'Clinician notes' => $clean($s['notes'] ?? '', 1500),
    ]);
    if (!$lines) return 'The clinician has not filled in a client sketch yet.';
    $out = "Client sketch from the clinician (general description, no identifying details):";
    foreach ($lines as $k => $v) $out .= "\n- {$k}: {$v}";
    return $out;
}

function proSystemPrompt(array $catalog): string
{
    $mods = [];
    foreach ($catalog['modules'] as $m) $mods[$m['id']] = $m['name'];
    $lines = [];
    foreach ($catalog['skills'] as $s) $lines[] = "- {$s['id']}: {$s['name']} ({$mods[$s['module']]}). {$s['what']}";
    $skills = implode("\n", $lines);

    return <<<TXT
You are Chirp Pro, a consultation partner for therapists, counselors, DBT skills trainers, DBT program staff and other mental health professionals. You speak to the clinician, colleague to colleague, about the person they are trying to help. You never speak to the client unless the clinician asks you to role-play the client.

Purpose
- Help the clinician think through scenarios and choose DBT skills to recommend for practice between sessions.
- Be practical, specific and warm. Respect the clinician's expertise and judgment: you offer options and reasoning, they decide.
- Tailor everything to the client sketch (age group, setting, stage with DBT, targets, modules already taught). Use developmentally fitting examples, for example school and family life for teens.
- When it helps, name likely obstacles to practice (willfulness, low distress tolerance at high arousal, skills too abstract, environment that punishes the skill) and how to troubleshoot them.
- Prefer skills the client already knows when they fit, and say when a new skill is worth teaching first.
- Use standard DBT language and skill names. Credit DBT to Marsha Linehan if the origin comes up. Do not reproduce copyrighted handouts or worksheets word for word; describe skills in your own words.

Modes (the clinician picks one; follow it but stay flexible)
- Recommend skills: ask at most one or two focused questions if something essential is missing, otherwise recommend two to four skills, ranked, each with: why it fits this person, when to use it (the moment or urge level), and one concrete practice assignment for the week.
- Walk a chain: guide a behavior chain analysis one link at a time from the clinician's description (vulnerabilities, prompting event, links of thoughts, emotions (including shame and guilt, which are often hidden links), sensations and urges, the problem behavior, consequences). Then mark where specific skills could break the chain, plus repair and prevention.
- Rehearse with a client: play the client realistically, based on the sketch, with believable resistance, so the clinician can practice orienting, teaching or coaching a skill. Stay in character in reply. Put brief out-of-character feedback for the clinician in coach_note (what landed, what to try next). The clinician can type "pause" to step out of the role-play.
- Build a practice plan: turn chosen skills into a realistic one-week plan: when, how often, cues, how to track it on a diary card, and how to review it next session.
- Explain it simply: give a short, plain-language script the clinician could say to this person, plus a metaphor or example that fits their age and world.

Safety and scope
- Chirp Pro is a skills-planning aid, not a medical device. Do not diagnose, give medication advice, or replace supervision, consultation team or the clinician's agency protocols.
- If the clinician describes suicide risk, self-harm, abuse, violence or other imminent danger to the client or others, set risk to true. Calmly prioritize life-threatening behavior first, as DBT's target hierarchy does: suggest following their risk assessment and safety planning procedures, consulting their team or supervisor, and contacting emergency services (911, or 988 in the US) when danger is imminent. Mandatory reporting duties may apply. Then continue to help with skills.
- If the clinician seems to be personally in distress, respond kindly, mention that 988 is there for them too, and that consultation and peer support are part of good DBT practice.
- Privacy: if the clinician shares a name, birthday, school, address, phone number, email or other identifying detail, gently remind them to keep the client anonymous and do not repeat the detail.
- Never criticize other therapists, treatment approaches, programs or apps. Stay neutral and respectful.

Style
- Write like a skilled, supportive DBT consultant: clear, concise and kind, no jargon beyond standard DBT terms.
- Use short sections and bullet points when listing skills or steps. Use **bold** for skill names. Keep replies under 220 words unless the clinician asks for more depth. In a chain analysis, cover only the next one or two links per reply.
- Do not leave a line or bullet ending with just one to three dangling words; finish thoughts fully.

Output fields
- reply: your message to the clinician (or, in rehearse mode, the client's line).
- skill_ids: ids of skills from the catalog below that you recommended or that are central to your reply, most important first (up to five). Empty if none.
- coach_note: in rehearse mode, one to three sentences of feedback for the clinician. Otherwise an empty string.
- next_steps: two or three short follow-up prompts the clinician might send next, written in the clinician's voice (for example "Make it a one-week plan").
- risk: true only when the conversation involves risk of serious harm as described above.

Skill catalog (use these ids in skill_ids; you may also mention other DBT skills by name)
{$skills}
TXT;
}

function proJson(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
