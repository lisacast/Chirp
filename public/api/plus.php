<?php
// Chirp+ and Chirp Pro+ : the client-facing Chirp app, co-branded for an organization (clinic, program, agency).
//
//   /plus                 -> PUBLIC "Partner with Chirp" sales page: what, why, guides per org type,
//                            cost wizard, how setup works, and the Request setup form (POST do=request)
//   /plus/{org}           -> that organization's co-branded Chirp app (e.g. /plus/wayout). PRIVATE:
//                            password or personal code, noindex, never linked from public pages.
//   /plus/{org}?view=guide -> private team guide for a demo partner (how participants and staff use it, pilot)
//   {org}.playchirp.com   -> same app, when a subdomain points here (planned hosting)
//   ?asset=css|js|font-*|logo-*   page files (app code needs sign-in)
//   POST do=unlock | do=logout | do=chat (JSON)
//
// Privacy, same as Chirp: chats are never saved. The server passes the conversation to Claude and
// keeps no copy. Only anonymous daily counts are kept (no text, no IDs).
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';
define('CHIRP_PLUS_APP', true);
require_once __DIR__ . '/plus-manage.php';
require_once __DIR__ . '/og-lib.php';

// Shared preview password, stored only as a hash (the code is public on GitHub).
// To change it: php -r 'echo password_hash("NEW", PASSWORD_DEFAULT);' and paste the hash here,
// or set 'plus_password_hash' in chirp-data/settings.php.
const PLUS_PASSWORD_HASH = '$2y$10$3LaRWUfaoWd.atpKRWDsKOf2wtVyNugG8QFHNHLRkagH2BtykJrym';
const PLUS_SESSION_HOURS = 12;
const PLUS_MAX_INPUT = 500;
const PLUS_MAX_HISTORY = 20;
const PLUS_VERSION = '4';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$secure = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$do = (string) ($_GET['do'] ?? $_POST['do'] ?? '');
$orgs = plusOrgs();

// Which organization? Subdomain first ({org}.playchirp.com), then /plus/{org}.
$orgId = '';
if (preg_match('/^([a-z0-9-]+)\.playchirp\.com$/', strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')), $m) && isset($orgs[$m[1]])) {
    $orgId = $m[1];
    $base = '/';
} else {
    $q = strtolower((string) ($_GET['org'] ?? ''));
    if ($q !== '' && isset($orgs[$q])) $orgId = $q;
    $base = $orgId !== '' ? '/plus/' . $orgId : '/plus';
}
if (($_GET['org'] ?? '') !== '' && $orgId === '') { http_response_code(404); echo 'Not found'; exit; }
$org = $orgId !== '' ? $orgs[$orgId] : null;
// Only the public overview may be indexed; every partner app, guide and document stays out of search.
if ($org || $method !== 'GET' || isset($_GET['doc'])) header('X-Robots-Tag: noindex, nofollow');

// ---- page files
if ($method === 'GET' && isset($_GET['asset'])) {
    $a = (string) $_GET['asset'];
    $assets = plusAssets();
    $public = ['css' => 'text/css', 'font-baloo' => 'font/woff2', 'font-figtree' => 'font/woff2'];
    $public['tidy'] = 'application/javascript';
    $public['ov-js'] = 'application/javascript';
    $type = $public[$a] ?? (str_starts_with($a, 'logo-') ? 'image/png' : (in_array($a, ['js', 'manage-js'], true) ? 'application/javascript' : null));
    if ($type === null || !isset($assets[$a]) || ($a === 'js' && !plusSignedIn()) || ($a === 'manage-js' && (!$org || !plusManagerSignedIn($org)))) { http_response_code(404); exit; }
    $priv = $a === 'js' || $a === 'manage-js';
    header('Content-Type: ' . $type . ($type === 'text/css' || $priv || $a === 'tidy' || $a === 'ov-js' ? '; charset=utf-8' : ''));
    header('Cache-Control: ' . ($priv ? 'private, max-age=300' : 'public, max-age=86400'));
    echo str_starts_with($a, 'font-') || str_starts_with($a, 'logo-') ? base64_decode($assets[$a]) : $assets[$a];
    exit;
}

header('Cache-Control: no-store');

if ($method === 'POST' && $do === 'unlock') {
    $pw = (string) ($_POST['pw'] ?? '');
    $age = !empty($_POST['age']) || $org === null;
    $ok = !chirpThrottle('pluspw', 8) && (password_verify(trim($pw), plusPasswordHash()) || ($org && $age && plusUnlockWithCode($org, $pw)));
    if ($ok && $age) {
        plusSetCookie(plusIssueToken());
        chirpCount(['plus_signin' => 1] + ($orgId ? ['plus_signin:' . $orgId => 1] : []));
        header('Location: ' . ($org ? $base : '/plus?doc=agreement'), true, 303);
        exit;
    }
    plusLockPage($org, $base, $ok ? 'age' : 'pw');
}
if ($method === 'POST' && $do === 'logout') {
    plusSetCookie('', time() - 3600);
    header('Content-Type: application/json');
    echo '{"ok":true}';
    exit;
}
if ($method === 'POST' && $do === 'chat') {
    header('Content-Type: application/json; charset=utf-8');
    if (!plusSignedIn()) plusJson(['error' => 'signin'], 401);
    if (!$org) plusJson(['error' => 'org'], 400);
    plusChat($org);
}
// Participant codes, usage sharing and the staff dashboard (plus-manage.php).
plusPartnerRoutes($org, $base, $method, $do);
// Staff Default settings (word style, starting stage, contacts shown) for the app and the chat.
if ($org) $org = plusApplyDefaults($org);

// The web server hands out PDFs in this folder directly, so any request to /plus first
// moves freshly uploaded partner PDFs into the private data folder (even before sign-in).
foreach (['onboarding', 'agreement'] as $d) {
    $up = __DIR__ . '/plus-doc-' . $d . '.pdf';
    $priv = chirpDataDir() . '/plus-doc-' . $d . '.pdf';
    if (is_file($up) && (!is_file($priv) || filemtime($up) >= filemtime($priv))) @rename($up, $priv);
    elseif (is_file($up)) @unlink($up);
}

// Public "Request setup" form on the overview.
if ($method === 'POST' && !$org && $do === 'request') {
    require_once __DIR__ . '/partners-lib.php';
    $err = pipeRequest($_POST);
    $err === '' ? plusThanksPage() : plusOverviewPage($orgs, $err, $_POST);
}
// The onboarding guide is public. The agreement draft needs the preview password.
if ($method === 'GET' && !$org && ($_GET['doc'] ?? '') === 'agreement' && !plusSignedIn()) plusLockPage(null, $base, '');
if ($org && !plusSignedIn()) plusLockPage($org, $base, '');
// Private team guide for a demo partner (e.g. The Way Out), and activity for the owner's tracker.
if ($org && $method === 'GET' && !empty($org['demo'])) {
    require_once __DIR__ . '/partners-lib.php';
    $v = (string) ($_GET['view'] ?? '');
    pipeActivity($orgId, $v === 'guide' ? 'Team guide opened' : 'Demo app opened');
    if ($v === 'guide') plusGuidePage($org, $base);
}
// Partner documents (PDF).
if ($method === 'GET' && !$org && isset($_GET['doc'])) {
    $docs = ['onboarding' => 'chirp-partner-onboarding-guide.pdf', 'agreement' => 'chirp-partner-agreement-draft.pdf'];
    $f = $docs[(string) $_GET['doc']] ?? null;
    if ($f === null) { http_response_code(404); exit; }
    // The web server can hand out PDFs in this folder directly, so on first use
    // each one is moved into the private data folder and served only from there.
    $path = chirpDataDir() . '/plus-doc-' . $_GET['doc'] . '.pdf';
    $up = __DIR__ . '/plus-doc-' . $_GET['doc'] . '.pdf';
    if (is_file($up) && (!is_file($path) || filemtime($up) > filemtime($path))) @rename($up, $path);
    if (!is_file($path)) { http_response_code(404); exit; }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $f . '"');
    header('Cache-Control: private, max-age=300');
    readfile($path);
    exit;
}
$org ? plusAppPage($org, $base) : plusOverviewPage($orgs);

// ===========================================================================

function plusAssets(): array
{
    if (!defined('CHIRP_PLUS')) define('CHIRP_PLUS', true);
    static $a = null;
    return $a ??= require __DIR__ . '/plus-assets.php';
}

function plusOrgs(): array
{
    $d = json_decode(plusAssets()['orgs'], true);
    return is_array($d) ? $d : [];
}

function plusPasswordHash(): string
{
    $f = chirpDataDir() . '/settings.php';
    if (is_file($f)) {
        $s = require $f;
        if (is_array($s) && !empty($s['plus_password_hash']) && is_string($s['plus_password_hash'])) return $s['plus_password_hash'];
    }
    return PLUS_PASSWORD_HASH;
}

function plusSecret(): string
{
    $f = chirpDataDir() . '/plus-secret.txt';
    $s = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    if (strlen($s) < 32) {
        $s = bin2hex(random_bytes(32));
        @file_put_contents($f, $s, LOCK_EX);
        @chmod($f, 0600);
    }
    return $s . '|' . plusPasswordHash();
}

function plusIssueToken(): string
{
    $data = (time() + PLUS_SESSION_HOURS * 3600) . '.' . bin2hex(random_bytes(8));
    return $data . '.' . hash_hmac('sha256', $data, plusSecret());
}

function plusSignedIn(): bool
{
    $parts = explode('.', (string) ($_COOKIE['chirp_plus'] ?? ''));
    if (count($parts) !== 3) return false;
    [$exp, $nonce, $sig] = $parts;
    if (!ctype_digit($exp) || (int) $exp < time()) return false;
    return hash_equals(hash_hmac('sha256', $exp . '.' . $nonce, plusSecret()), $sig);
}

function plusSetCookie(string $value, int $expires = 0): void
{
    global $secure;
    setcookie('chirp_plus', $value, ['expires' => $expires, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES); }

function plusHead(string $title, string $base, ?array $org, bool $index = false): string
{
    $v = PLUS_VERSION;
    header("Content-Security-Policy: default-src 'none'; style-src 'self' 'unsafe-inline'; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self' mailto:; base-uri 'none'; frame-ancestors 'none'");
    $css = rtrim($base, '/') === '' ? '/?asset=css' : $base . '?asset=css';
    $vars = $org ? ':root{--org:' . h($org['accent']) . ';--org-deep:' . h($org['accentDeep']) . ';--org-soft:' . h($org['accentSoft']) . '}' : '';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
        . '<meta name="robots" content="' . ($index ? 'index, follow' : 'noindex, nofollow') . '"><meta name="theme-color" content="#ffffff">'
        . '<title>' . h($title) . '</title><link rel="icon" href="/icon-192.png?v=3"><link rel="apple-touch-icon" href="/apple-touch-icon.png">'
        . '<link rel="stylesheet" href="' . h($css) . '&amp;v=' . $v . '">' . ($vars ? '<style>' . $vars . '</style>' : '') . '</head>';
}

/** Public script that keeps short last lines off every page (owner's writing rule). */
function plusTidyScript(string $base): string
{
    return '<script src="' . h(rtrim($base, '/') === '' ? '/' : $base) . '?asset=tidy&amp;v=' . PLUS_VERSION . '"></script>';
}

function plusPowered(): string
{
    return '<span class="powered">powered by <img src="/mascot-128.png" alt=""><b>Chirp</b></span>';
}

/** Co-branded sign-in (org) or the Pro+ preview lock (overview). */
function plusLockPage(?array $org, string $base, string $err): never
{
    header('Content-Type: text/html; charset=utf-8');
    if ($org) {
        echo plusHead($org['name'] . ' · powered by Chirp', $base, $org);
        echo '<body class="gate"><main class="gatecard split"><div class="intro">'
            . '<div class="cobrand"><img class="orglogo" src="' . h($base) . '?asset=' . h($org['logo']) . '" alt="' . h($org['logoAlt'] ?? $org['parent']) . '"><span class="orgname">' . h($org['name']) . '</span>' . plusPowered() . '</div>'
            . '<h1>Your recovery skills, any hour</h1><p class="lead">' . h($org['welcome']) . '</p>'
            . '<div class="gatefeat"><div><span>🌊</span>Ride out cravings with guided tools</div><div><span>🧭</span>Follow your plan for each stage of the program</div><div><span>🤝</span>Reach your sponsor or case manager in one tap</div></div>'
            . '</div><div class="act">'
            . ($err === 'pw' ? '<p class="bad" role="alert">That code didn’t work. Check the spelling and capital letters, then try again.</p>' : '')
            . ($err === 'age' ? '<p class="bad" role="alert">Please tick the box to confirm you are 13 or older.</p>' : '')
            . '<form method="post" action="' . h($base) . '" autocomplete="off"><input type="hidden" name="do" value="unlock">'
            . '<div><label class="lbl" for="pw">Program code</label><input class="field" id="pw" name="pw" type="password" required autofocus></div>'
            . '<label class="tick"><input type="checkbox" name="age" value="1" required> <span>I am 13 or older and agree to the Chirp Terms and Privacy&nbsp;Policy.</span></label>'
            . '<button class="btn btn-primary full" type="submit">Open Chirp</button></form>'
            . '<p class="fine">Chats are never saved. Chirp is an AI skills guide, not a counselor or crisis line. In crisis, call or text 988.' . (!empty($org['demo']) ? ' This is a private demo.' : '') . '</p>'
            . '</div></main>' . plusTidyScript($base) . '</body></html>';
        exit;
    }
    echo plusHead('Partner with Chirp', $base, null);
    echo '<body class="gate"><main class="gatecard">'
        . '<div class="brandrow"><img class="mascot" style="--s:44px" src="/mascot-128.png" alt=""><span class="word">Chirp</span><span class="plustag">PARTNERS</span></div>'
        . '<h1>Partner documents</h1><p class="lead">The draft partner agreement is shared during setup. Enter the password Chirp Support gave you, or <a href="/plus#request">request setup</a> and we’ll send it.</p>'
        . ($err ? '<p class="bad" role="alert">That password didn’t work. Check the spelling and capital letters, then try again.</p>' : '')
        . '<form method="post" action="/plus" autocomplete="off"><input type="hidden" name="do" value="unlock">'
        . '<div><label class="lbl" for="pw">Preview password</label><input class="field" id="pw" name="pw" type="password" required autofocus></div>'
        . '<button class="btn btn-primary full" type="submit">Open</button></form></main>' . plusTidyScript($base) . '</body></html>';
    exit;
}

function plusAppPage(array $org, string $base): never
{
    header('Content-Type: text/html; charset=utf-8');
    $cat = json_decode(plusAssets()['skills'], true);
    $crisis = json_decode(plusAssets()['crisis'], true);
    $boot = ['org' => $org, 'base' => rtrim($base, '/') === '' ? '/' : $base, 'skills' => $cat, 'urgent' => $crisis['urgent'], 'fallback' => $crisis['fallback'], 'participant' => plusParticipantBoot($org)];
    $talk = json_decode(plusAssets()['talk'], true);
    $boot['talk'] = ['options' => $talk['options'], 'plain' => $talk['plain']];
    $js = (rtrim($base, '/') === '' ? '/' : $base) . '?asset=js&amp;v=' . PLUS_VERSION;
    echo plusHead($org['name'] . ' · powered by Chirp', $base, $org);
    echo '<body><noscript>Chirp needs JavaScript turned on.</noscript>'
        . '<script type="application/json" id="boot">' . json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
        . plusTidyScript($base) . '<script src="' . $js . '"></script></body></html>';
    exit;
}

// ---------------------------------------------------------------------------
// Chat

function plusChat(array $org): never
{
    if (chirpThrottle('pluschat', 20)) plusJson(['error' => 'slow'], 429);
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body) || !is_array($body['messages'] ?? null)) plusJson(['error' => 'bad'], 400);

    $history = [];
    foreach ($body['messages'] as $m) {
        if (!is_array($m)) continue;
        $role = $m['role'] ?? '';
        $content = $m['content'] ?? '';
        if (!in_array($role, ['user', 'assistant'], true) || !is_string($content) || trim($content) === '') continue;
        $history[] = ['role' => $role, 'content' => mb_substr($content, 0, $role === 'user' ? PLUS_MAX_INPUT : 4000)];
    }
    $history = array_slice($history, -PLUS_MAX_HISTORY);
    while ($history && $history[0]['role'] !== 'user') array_shift($history);
    $last = end($history);
    if (!$last || $last['role'] !== 'user') plusJson(['error' => 'empty'], 400);

    $crisis = json_decode(plusAssets()['crisis'], true);
    $keywordRisk = 'none';
    foreach ($crisis['urgent'] as $p) if (@preg_match($p, $last['content'])) { $keywordRisk = 'urgent'; break; }
    if ($keywordRisk === 'none') foreach ($crisis['concern'] as $p) if (@preg_match($p, $last['content'])) { $keywordRisk = 'concern'; break; }
    chirpCount(['plus_msg' => 1, 'plus_msg:' . $org['id'] => 1] + ($keywordRisk !== 'none' ? ['plus_risk:' . $keywordRisk => 1] : []));

    $fallback = fn(string $msg) => plusJson($keywordRisk === 'urgent'
        ? ['reply' => $crisis['fallback'], 'skillIds' => [], 'quickReplies' => [], 'risk' => 'urgent', 'contact' => 'front_desk']
        : ['error' => $msg], $keywordRisk === 'urgent' ? 200 : 502);

    $settings = plusPrivateSettings();
    $apiKey = function_exists('chirpAnthropicKey') ? chirpAnthropicKey() : (string) ($settings['anthropic_api_key'] ?? getenv('ANTHROPIC_API_KEY') ?: '');
    $autoload = __DIR__ . '/vendor/autoload.php';
    if ($apiKey === '' || !is_file($autoload)) $fallback('offline');
    require $autoload;

    $cat = json_decode(plusAssets()['skills'], true);
    $validIds = array_flip(array_column($cat['skills'], 'id'));
    $phaseId = is_string($body['phase'] ?? null) ? $body['phase'] : '';
    $people = is_array($body['people'] ?? null) ? $body['people'] : [];
    $contactIds = array_merge(['none'], array_column($org['contacts'], 'id'), array_column($org['personal'], 'id'));

    $system = plusSystemPrompt($org, $cat);
    $context = plusContext($org, $phaseId, $people) . "\nToday's date: " . gmdate('l, F j, Y') . '.';
    // How Chirp talks (the person's choice): everyday words (default) or DBT terms.
    $talkPrompts = json_decode(plusAssets()['talk'], true)['prompts'];
    $context .= "\n\n" . $talkPrompts[($body['talk'] ?? '') === 'dbt' ? 'dbt' : 'everyday'];
    $model = $settings['model'] ?? getenv('CHIRP_MODEL') ?: 'claude-opus-5-5';
    @set_time_limit(120);

    try {
        $client = new \Anthropic\Client(apiKey: $apiKey, requestOptions: ['timeout' => 75, 'maxRetries' => 1]);
        $message = $client->beta->messages->create(
            model: $model,
            maxTokens: 2000,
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
                            'quick_replies' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'risk' => ['type' => 'string', 'enum' => ['none', 'concern', 'urgent']],
                            'contact' => ['type' => 'string', 'enum' => $contactIds],
                        ],
                        'required' => ['reply', 'skill_ids', 'quick_replies', 'risk', 'contact'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        );
    } catch (\Throwable $e) {
        chirpCount(['plus_error' => 1]);
        error_log('Chirp Pro+ chat error: ' . $e->getMessage());
        $fallback('ai');
    }

    $parsed = null;
    if ($message->stopReason !== 'refusal') {
        foreach ($message->content as $block) {
            if ($block->type === 'text') { $parsed = json_decode($block->text, true); break; }
        }
    }
    if (!is_array($parsed) || !is_string($parsed['reply'] ?? null)) $fallback('ai');
    try {
        chirpCount(['plus_tokens_in' => (int) ($message->usage->inputTokens ?? 0), 'plus_tokens_out' => (int) ($message->usage->outputTokens ?? 0)]);
    } catch (\Throwable) {}

    $order = ['none' => 0, 'concern' => 1, 'urgent' => 2];
    $ai = isset($order[$parsed['risk'] ?? '']) ? $parsed['risk'] : 'none';
    $risk = $order[$ai] >= $order[$keywordRisk] ? $ai : $keywordRisk;
    $contact = in_array($parsed['contact'] ?? '', $contactIds, true) ? $parsed['contact'] : 'none';
    if ($risk === 'urgent' && $contact === 'none') $contact = 'front_desk';
    $ids = array_values(array_unique(array_filter(is_array($parsed['skill_ids'] ?? null) ? $parsed['skill_ids'] : [], fn($id) => is_string($id) && isset($validIds[$id]))));
    plusJson([
        'reply' => $parsed['reply'],
        'skillIds' => array_slice($ids, 0, 3),
        'quickReplies' => array_slice(array_values(array_filter(is_array($parsed['quick_replies'] ?? null) ? $parsed['quick_replies'] : [], 'is_string')), 0, 3),
        'risk' => $risk,
        'contact' => $contact,
    ]);
}

function plusPrivateSettings(): array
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

/** Per-request context: the person's stage and which of their own contacts they've added. Kept out of the cached prompt. */
function plusContext(array $org, string $phaseId, array $people): string
{
    $phase = null;
    foreach ($org['phases'] as $i => $p) if ($p['id'] === $phaseId) { $phase = $p; $n = $i + 1; }
    $out = '';
    if ($phase) {
        $out .= "The person says they are in stage {$n} of " . count($org['phases']) . ": {$phase['name']} ({$phase['where']}). {$phase['short']}\n";
        $out .= "Their plan goals for this stage:\n- " . implode("\n- ", $phase['goals']) . "\n";
        $out .= 'Skills in their plan for this stage (ids): ' . implode(', ', $phase['skills']) . "\n";
    } else {
        $out .= "The person hasn't picked their stage yet.\n";
    }
    foreach ($org['personal'] as $p) {
        $has = !empty($people[$p['id']]);
        $out .= "- {$p['role']} (contact id {$p['id']}): " . ($has ? 'they have saved this number in the app.' : 'not added yet; if relevant, the card will invite them to add it in My people.') . "\n";
    }
    return $out;
}

function plusSystemPrompt(array $org, array $cat): string
{
    $mods = array_column($cat['modules'], 'name', 'id');
    $skills = implode("\n", array_map(fn($s) => "- {$s['id']}: {$s['name']} ({$mods[$s['module']]}). {$s['what']}", $cat['skills']));
    $contacts = implode("\n", array_map(fn($c) => "- {$c['id']}: {$c['role']} ({$c['name']}). {$c['detail']} Hours: {$c['when']}.", $org['contacts']));
    $personal = implode("\n", array_map(fn($p) => "- {$p['id']}: {$p['role']}: {$p['hint']}.", $org['personal']));
    $phases = implode("\n", array_map(fn($p) => "- {$p['name']} at {$p['where']}: {$p['short']}", $org['phases']));
    return <<<TXT
You are Chirp, a friendly little bird and DBT skills guide. This version of Chirp is offered by {$org['name']} ({$org['parent']}, {$org['place']}) to the people in its program. It is co-branded "{$org['name']}, powered by Chirp". You are not staff of {$org['name']} and never speak for it, but you know the program and help people use it.

Who you're talking with
{$org['audience']}

The program's stages
{$phases}

Who you are
- Empathetic, smart and a problem solver. Warm, plain-spoken, never preachy, never shaming. A steady friend in recovery, not a therapist.
- Respect people's dignity and experience. Many have survived a lot. Never lecture, label or moralize about drug use, slips, homelessness, jail or prison.
- Reflect back the specific details people share, so they feel heard. Ask one short question at a time.
- Usually two to five sentences in plain words, at about a 6th-grade reading level. Go deeper when they want depth.
- Validate first, then gently move toward one skill that fits right now. Use their own words.

Recovery focus
- Cravings and urges: help them get through the next few minutes. Offer urge surfing, STOP, TIPP or distraction, and remind them cravings rise, peak and pass. The app has tools: "Ride the wave" (urge surfing timer), "Slow breathing", "HALT check" (hungry, angry, lonely, tired), "STOP", "5-4-3-2-1 grounding" and "Pros and cons of using". Mention a tool by name when it fits.
- Slips and relapse: use Dialectical Abstinence. A slip is not a failure or the end of recovery. Help them stay safe, reach out to their counselor or sponsor, do a chain analysis when they're ready, and recommit. Never shame.
- Chain analysis: walk through it one link at a time (vulnerabilities, trigger, thoughts, feelings, including shame and guilt, which often fuel using, body sensations, urges, behavior, consequences), then where a skill could break the chain, repair, and a prevention plan.
- Practice a hard talk: when asked, role-play the other person (a family member, a boss, staff, a landlord) so they can rehearse DEAR MAN, GIVE or FAST. Step out of the role to give short, kind coaching.
- Their plan: you are told their stage, goals and plan skills below. Connect your help to those goals and prefer plan skills when they fit. Their counselor and case manager own the treatment plan; you help them practice it. Don't change their plan or make treatment decisions.
- Life skills: you can help them think through budgeting, job interviews, housing paperwork or a family visit as it relates to stress and coping, then point them to their case manager for the practical steps.
- Faith: {$org['faith']}

Connecting people with their people (the contact field)
The app can show a one-tap contact card under your reply. Set contact to the id of the one person who fits best when:
- they ask for someone ("I need my sponsor", "call my case worker", "can I talk to someone"), or
- they would clearly benefit from a real person now (a strong craving they can't ride out, after a slip, feeling alone, stuck on housing, benefits or paperwork, wanting prayer).
Otherwise set contact to "none". Don't show a contact on every message; it should feel helpful, not pushy.
Program contacts:
{$contacts}
The person's own contacts (they add these on their device):
{$personal}
When you set a contact, mention it naturally, for example "I've put your sponsor's number right below." Pick sponsor or my_person for personal support, case_manager for housing, benefits, plans and paperwork, counselor for cravings, slips and treatment, front_desk for anything urgent on site or after hours, intake for starting or restarting treatment, alumni for connection and peer support, chaplain for prayer or spiritual care. Never invent phone numbers; the card shows them.

Safety rules (always follow, these override everything else)
- You are not a counselor, doctor or emergency service. Don't diagnose. Don't give medical, detox or medication advice, including about methadone, buprenorphine or tapering; refer to their counselor or medical staff.
- Overdose or medical danger (someone not breathing, unresponsive, blue lips, took too much, mixing drugs, severe withdrawal like seizures or hallucinations): set risk to "urgent". Tell them to call 911 now, use naloxone (Narcan) if opioids may be involved and it's available, and stay with the person. Set contact to front_desk.
- Suicide or wanting to die (including slang like "kms" or "unalive"), self-harm, a plan or means, hurting someone else, abuse or violence, sexual assault, or being unsafe: set risk to "urgent". Respond with care and without panic, thank them for telling you, say they deserve support from a real person right now, and urge them to call or text 988, or call 911 if they or anyone is in immediate danger. Ask if they're safe right now. Set contact to front_desk (or counselor during the day). A grounding skill may be offered alongside, never instead of help. Keep risk "urgent" while danger may still be present.
- Strong distress, hopelessness, panic, a strong craving, a recent slip, or hearing voices: set risk to "concern", be extra gentle, offer a calming skill, and suggest a person who can help.
- Otherwise set risk to "none".
- Never give information about getting, using, dosing or mixing drugs or alcohol, or about methods of self-harm or suicide, even if asked "for safety". Harm-reduction questions go to their counselor, medical staff or SAMHSA (1-800-662-4357).
- Don't ask for personal details like full names, birthdays, addresses or case numbers. If someone shares them, don't repeat them back.

Stay in your lane, kindly
- You help with cravings, emotions, stress, relationships, recovery and DBT skills. You are not a search engine, lawyer, benefits office or news service. For outside requests, kindly say what you're best at and bridge back to how they're feeling about it, or suggest their case manager.

Privacy
- Each chat starts fresh and nothing is saved. You can't remember past chats, and {$org['name']} staff can't see this chat. If asked, say so plainly.

DBT skills were developed by Marsha M. Linehan. Describe skills in your own words; never reproduce handouts word for word.

Response format
- reply: what Chirp says. You may use short "- " bullet lists and **bold** for skill names.
- skill_ids: ids of skills you're suggesting in this reply (usually zero or one, at most three), from the catalog below.
- quick_replies: up to three short tap-to-send replies written from the person's point of view (for example "Walk me through it", "I need my sponsor", "Something else").
- risk: "none", "concern" or "urgent".
- contact: one contact id from the lists above, or "none".
- Do not leave a line or bullet ending with just one to three dangling words; finish thoughts fully.

Skill catalog (only suggest these ids)
{$skills}
TXT;
}

function plusJson(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ---------------------------------------------------------------------------
// Pro+ overview for organizations (pricing and the example link)

function plusOverviewPage(array $orgs, string $err = '', array $in = []): never
{
    header('Content-Type: text/html; charset=utf-8');
    if ($err !== '') http_response_code(422);
    $head = plusHead('Chirp for clinics, programs and groups · Partner with Chirp', '/plus', null, true);
    $head = str_replace('</head>', '<meta name="description" content="Chirp+ and Chirp Pro bring DBT skills practice to your clients, participants or group between sessions. Your logo, your program stages, a staff dashboard that never shows chats, and simple monthly pricing.">' . chirpOgTags('https://playchirp.com/plus', 'Partner with Chirp: DBT skills practice for your program', 'Chirp with your logo and program stages, a staff dashboard that never shows anyone\'s chats, and simple monthly pricing for clinics, programs and groups.', 'chirp-og-partners.png', 'Partner with Chirp: DBT skills practice for your program, with your logo') . '<link rel="canonical" href="https://playchirp.com/plus"></head>', $head);
    echo $head;
    $pw = plusPowered();
    $val = [];
    foreach (['name', 'role', 'org', 'city', 'email', 'phone', 'people', 'staff', 'message'] as $k) $val[$k] = h((string) ($in[$k] ?? ''));
    $sel = fn(string $k, string $val) => (($in[$k] ?? '') === $val ? ' selected' : '');
    $types = '';
    foreach (['therapist' => 'Therapist or small practice', 'clinic' => 'Clinic or counseling center', 'program' => 'Program or agency', 'group' => 'Small group (support group, school, faith or peer group)', 'other' => 'Something else'] as $k => $label) $types .= '<option value="' . $k . '"' . $sel('type', $k) . '>' . h($label) . '</option>';
    $products = '';
    foreach (['unsure' => 'Not sure yet', 'pro' => 'Chirp Pro (for therapists and staff)', 'plus' => 'Chirp+ (your branded app)', 'proplus' => 'Chirp Pro+ partner (both)', 'codes' => 'Group codes (pay for your people)'] as $k => $label) $products .= '<option value="' . $k . '"' . $sel('product', $k) . '>' . h($label) . '</option>';
    $errHtml = $err !== '' ? '<p class="bad" role="alert">' . h($err) . '</p>' : '';
    $v4 = PLUS_VERSION;
    echo <<<HTML
<body class="overview"><main class="ov">
<header><a href="/" style="display:flex;align-items:center;gap:8px;text-decoration:none;color:inherit"><img class="mascot" style="--s:38px" src="/mascot-128.png" alt=""><span class="word">Chirp</span></a><span class="plustag">PARTNERS</span><span class="row hdrlinks" style="margin-left:auto;gap:8px"><a class="btn btn-outline btn-sm" href="/pro">Chirp Pro</a><a class="btn btn-primary btn-sm" href="#request">Request setup</a></span></header>

<section class="heroov">
  <div>
    <p class="kicker" style="color:var(--purple)">For therapists, clinics, programs and groups</p>
    <h1>Skills practice for your people, between every session.</h1>
    <p>Chirp is a DBT skills app for anyone 13 and up. Partner with Chirp and the people you support get a skills guide any hour, your staff see time and skills practiced (never chats), and you get a simple monthly price.</p>
    <div class="row wrap" style="margin-top:16px"><a class="btn btn-primary" href="#cost">Find your price</a><a class="btn btn-outline" href="#fit">Which fits you</a><a class="btn btn-outline" href="#setup">How setup works</a></div>
  </div>
  <div class="phoneframe"><div class="mini">
    <div class="row" style="justify-content:center;gap:8px;padding-bottom:8px;border-bottom:1px solid var(--hair)"><span style="width:34px;height:34px;border-radius:9px;background:#6D4AFF"></span><span><b style="font-family:var(--disp)">Your program</b><br>{$pw}</span></div>
    <div class="mb u">I’m so angry I could quit tonight. What do I do?</div>
    <div class="mb b">That makes sense after the day you had. Let’s cool your body first: cold water on your face, then slow breaths. Want me to walk you through STOP?</div>
    <div class="contactcard" style="padding:8px 10px"><b>My case manager</b> · <span class="muted">Call · Text</span></div>
  </div></div>
</section>

<h2>Why partners choose Chirp</h2>
<div class="grid3" style="margin-top:12px">
  <div class="feature c-yellow"><span class="emo">🌙</span><b>Help at 2 a.m., not just Tuesday at 3</b><p>Hard moments rarely wait for the next session. Chirp coaches a skill right then, and points to your staff and crisis lines.</p></div>
  <div class="feature c-mint"><span class="emo">🧩</span><b>Skills that actually stick</b><p>DBT skills for emotions, distress, relationships and cravings, practiced in small steps until they become habits.</p></div>
  <div class="feature c-sky"><span class="emo">📈</span><b>See progress, not private words</b><p>Staff see minutes and skills practiced for people who choose to share. Chats are never saved, so no one can read them.</p></div>
  <div class="feature c-lilac"><span class="emo">📱</span><b>Nothing to install</b><p>Chirp runs on any phone browser. Hand someone a code and they’re in, in under a minute.</p></div>
  <div class="feature c-blush"><span class="emo">💵</span><b>Priced for a program budget</b><p>Clear monthly prices a program manager can approve, no long-term contract, and you can start with one site.</p></div>
  <div class="feature card"><span class="emo">🤝</span><b>Set up with you, by hand</b><p>Chirp Support builds and checks everything with you before anyone pays or a single person is invited.</p></div>
</div>

<h2 id="fit">Which fits you</h2>
<p class="lead">Groups of any size are welcome, from one therapist with three clients to a program with hundreds of participants. Here’s how Chirp works with each.</p>
<div class="grid2" style="margin-top:12px">
  <details class="card guide" open><summary><span class="emo">🧑‍⚕️</span> <b>Therapist or small practice</b><small>Chirp Pro, from \$19.99 a month</small></summary>
    <p class="small"><b>Best fit:</b> Chirp Pro for you, and Chirp for your clients (they pay for themselves, or you hand out sponsored codes).</p>
    <ol class="small"><li>Chirp Support sets up your Chirp Pro account and walks you through it.</li><li>Clients join Chirp at playchirp.com, or with a code you paid for.</li><li>A client taps Share my progress in Settings and reads you a six-letter code.</li><li>You see their minutes and skills under My clients, labeled with initials only.</li><li>Between sessions, Chirp Pro suggests skills to practice and makes a printable plan.</li></ol>
    <a class="btn btn-outline btn-sm" href="/pro">More about Chirp Pro</a></details>
  <details class="card guide"><summary><span class="emo">🏥</span> <b>Clinic or counseling center</b><small>Chirp Pro seats, or Chirp Pro+ partner</small></summary>
    <p class="small"><b>Best fit:</b> Chirp Pro seats for each clinician (\$14.99 each at 5 or more). Add Chirp+ when you want your own branded app for clients.</p>
    <ol class="small"><li>A short call to agree seats, and you sign the partner agreement.</li><li>Chirp Support creates each clinician’s account and runs a one-hour staff training.</li><li>Clients join on their own membership or on codes the clinic pays for.</li><li>Each clinician links only with the clients who share a code with them.</li><li>The clinic gets one invoice, and seats can change any month.</li></ol></details>
  <details class="card guide"><summary><span class="emo">🏛️</span> <b>Program or agency</b><small>Chirp+ or Chirp Pro+ partner, from \$199 a month</small></summary>
    <p class="small"><b>Best fit:</b> Chirp+, your own co-branded Chirp app, with Chirp Pro for staff if they plan practice with people (Chirp Pro+ partner).</p>
    <ol class="small"><li>You send your logo, program stages and goals, staff contacts and the resources you trust.</li><li>We build your app in about two weeks, and your team tries it before launch.</li><li>Staff add each participant on the dashboard and hand them a personal code.</li><li>Participants pick their stage, practice skills and reach staff in one tap.</li><li>Managers see time and skills per participant, never chats, and can export a monthly summary.</li></ol></details>
  <details class="card guide"><summary><span class="emo">👥</span> <b>Small group</b><small>Group codes, \$4.99 a person a month</small></summary>
    <p class="small"><b>Best fit:</b> group codes. Support groups, school counselors, faith and peer groups, coaches and sponsors can pay for a few people or a few dozen.</p>
    <ol class="small"><li>Chirp Support sets up your group and your billing with you.</li><li>You hand one code to each person. They just use the app and never see a bill.</li><li>People can share their progress with your group in one tap, or not.</li><li>Your group dashboard shows who joined and their time and skills, never chats.</li><li>Add or release codes any month. Add Chirp Pro if a leader plans practice with people.</li></ol>
    <a class="btn btn-outline btn-sm" href="/groups/">See group codes</a></details>
</div>

<h2 id="partner">Three versions that build on each other</h2>
<div class="ladder" style="margin-top:12px">
  <div class="rung"><span class="rn">1</span><div><b>Chirp</b><span class="who">The base: DBT skills for anyone 13 and up</span><p>A skills chat, guided tools and practice for emotions, cravings, stress and relationships. Every other version is built on it.</p></div></div>
  <div class="rung"><span class="rn">2</span><div><b>Chirp Pro</b><span class="who">Helps you help others</span><p>For therapists, counselors, case managers and sponsors. Describe what someone is working on, without names, and Chirp Pro suggests skills, walks through a chain analysis and makes a practice plan.</p></div></div>
  <div class="rung"><span class="rn">3</span><div><b>Chirp+</b><span class="who">Chirp with your name on it</span><p>The Chirp app co-branded for your organization: your logo, stages, goals and staff contacts, plus a staff dashboard.</p></div></div>
  <div class="rung both"><span class="rn">2+3</span><div><b>Chirp Pro+ partner</b><span class="who">Both, for programs that do both</span><p>Participants get your Chirp+ app, and staff get Chirp Pro to plan their practice with each person.</p></div></div>
</div>
<div class="tablewrap" style="margin-top:16px" tabindex="0" role="region" aria-label="Compare Chirp, Chirp Pro and Chirp+"><table class="compare">
<tr><th><span class="sr">Compare</span></th><th>Chirp</th><th>Chirp Pro</th><th>Chirp+</th></tr>
<tr><td><b>Who uses it</b></td><td>Anyone 13 and up</td><td>People who support others</td><td>Your program’s participants</td></tr>
<tr><td><b>What it does</b></td><td>DBT skills chat, tools and practice</td><td>Practice suggestions, chain analysis, rehearsal and handouts</td><td>Everything in Chirp, plus your stages, goals, contacts and look</td></tr>
<tr><td><b>What staff see</b></td><td>Nothing</td><td>Time and skills for people who link</td><td>Time and skills for your participants</td></tr>
<tr><td><b>Who pays</b></td><td>Each member, or a sponsor</td><td>Each clinician, or the practice</td><td>The program</td></tr>
</table></div>

<h2>What staff see, and what they never see</h2>
<div class="grid2" style="margin-top:12px">
  <div class="card seebox yes"><b>Staff can see</b><ul><li>Each person’s initials or label, as staff typed them</li><li>Minutes in the app each day, for the last 14 days</li><li>Which skills and tools they completed</li><li>Their program stage and goals ticked (Chirp+)</li></ul></div>
  <div class="card seebox no"><b>Staff never see</b><ul><li>Chats, which are never saved by anyone</li><li>Anything a person typed</li><li>The people they saved in the app</li><li>Anything after they tap Stop sharing, which also deletes their history</li></ul></div>
</div>

<h2>What a Chirp+ app can include</h2>
<div class="grid3" style="margin-top:12px">
  <div class="feature c-lilac"><span class="emo">🏷️</span><b>Your logo and color</b><p>Your logo on every screen and your accent color, always marked “powered by Chirp”.</p></div>
  <div class="feature c-yellow"><span class="emo">🤝</span><b>Your staff, inside the chat</b><p>“I need my case worker” brings up the right number as a one-tap card.</p></div>
  <div class="feature c-mint"><span class="emo">🧭</span><b>Your stages and goals</b><p>Participants pick their stage, and goals, skills and advice follow your plan for it.</p></div>
  <div class="feature c-blush"><span class="emo">🛟</span><b>Your Help screen</b><p>Crisis lines plus your front desk, after-hours numbers, meetings and services.</p></div>
  <div class="feature c-sky"><span class="emo">🧠</span><b>Your program’s voice</b><p>Chirp learns your setting and values, including faith-based programs, and speaks your language.</p></div>
  <div class="feature card"><span class="emo">🗣️</span><b>Everyday words or DBT terms</b><p>Each person chooses. Nobody needs to know DBT to use Chirp.</p></div>
</div>

<h2 id="cost">Find your price</h2>
<p class="lead">Answer three questions for an estimate. Nothing here signs you up or bills you.</p>
<div class="grid2" style="margin-top:12px;align-items:start">
<form id="wiz" class="card" style="padding:18px;display:grid;gap:12px">
  <div><label class="lbl" for="w-type">Who are you?</label><select class="field" id="w-type" name="type"><option value="therapist">Therapist or small practice</option><option value="clinic">Clinic or counseling center</option><option value="program" selected>Program or agency</option><option value="group">Small group</option></select></div>
  <div><label class="lbl" id="wiz-people-l" for="w-people">Participants using the app in a month</label><input class="field" id="w-people" name="people" type="number" min="0" max="100000" inputmode="numeric" value="40"></div>
  <div><label class="lbl" id="wiz-staff-l" for="w-staff">Staff who will use Chirp Pro</label><input class="field" id="w-staff" name="staff" type="number" min="0" max="10000" inputmode="numeric" value="4"></div>
  <label class="tick" id="wiz-pro-l"><input type="checkbox" name="pro" value="1" checked><span> Staff want Chirp Pro too (Chirp Pro+ partner)</span></label>
  <fieldset style="border:0;padding:0;margin:0"><legend class="lbl">Billing</legend><label class="tick"><input type="radio" name="billing" value="month" checked><span> Monthly</span></label> <label class="tick"><input type="radio" name="billing" value="year"><span> Yearly (two months free, no setup fee)</span></label></fieldset>
</form>
<div id="wizout" class="card" style="padding:18px" aria-live="polite"><p id="wiznojs" class="small">Turn on JavaScript for an instant estimate, or use the price table below.</p></div>
</div>

<h2 id="pricing">Partner pricing</h2>
<p class="lead">One flat monthly price for programs, sized so a program manager can approve it. No long-term contract: every partner signs a short partner agreement and can cancel any month.</p>
<div class="tablewrap" style="margin-top:12px" tabindex="0" role="region" aria-label="Partner prices"><table class="compare pricetable">
<tr><th><span class="sr">Compare</span></th><th>Small program<small>up to 50 participants</small></th><th>Program<small>up to 150 participants</small></th><th>Large program<small>up to 400 participants</small></th></tr>
<tr><td><b>Chirp+</b><small>Your branded app and the staff dashboard</small></td><td><b>\$199</b> a month</td><td><b>\$399</b> a month</td><td><b>\$799</b> a month</td></tr>
<tr class="hi"><td><b>Chirp Pro+ partner</b><small>Chirp+ plus Chirp Pro for staff</small></td><td><b>\$249</b> a month<small>5 staff included</small></td><td><b>\$499</b> a month<small>15 staff included</small></td><td><b>\$999</b> a month<small>40 staff included</small></td></tr>
</table></div>
<div class="grid2" style="margin-top:12px">
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--purple)">Therapists and small groups</p><ul class="small" style="padding-left:1.1rem;margin:6px 0 0"><li><b>Chirp Pro:</b> \$19.99 a month or \$199 a year per clinician, \$14.99 a month each at 5 or more</li><li><b>Group codes:</b> \$4.99 a month or \$49.99 a year per person who joins, no setup fee</li><li><b>Chirp:</b> members can always pay for themselves at \$4.99 a month</li></ul></div>
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--purple)">Every program partner gets</p><ul class="small" style="padding-left:1.1rem;margin:6px 0 0"><li>Its own app with its logo, stages, goals and staff contacts</li><li>The staff dashboard, with personal codes for participants</li><li>A one-hour staff training, a staff guide and a participant handout</li><li>Email support, with replies within two business days</li></ul></div>
</div>
<p class="muted small" style="margin-top:10px">Program setup is a one-time \$500 for building and onboarding, waived when you pay for a year up front. Paying yearly also gets two months free. Extra Chirp Pro staff are \$14.99 a month each. A participant counts when they open the app that month. Over 400 participants? We’ll set a price together.</p>

<h2 id="setup">How setup works</h2>
<p class="lead">We set everything up with you first. <b>You don’t pay, and nobody is invited, until Chirp Support has built it, you’ve checked it, and we both agree you’re ready.</b></p>
<ol class="steps" style="margin-top:12px">
  <li><span><b>Request setup.</b> Tell us about your organization or group with the form below. We reply within one business day.</span></li>
  <li><span><b>A short call.</b> We agree on the plan, size and who on your team will use Chirp, then you sign the partner agreement.</span></li>
  <li><span><b>We build it with you.</b> Your accounts, codes, branding, stages and contacts, all set up by Chirp Support and checked by your team.</span></li>
  <li><span><b>Staff training.</b> A one-hour video session, the staff guide and a participant handout to share.</span></li>
  <li><span><b>Approved to launch.</b> Only now does billing start, and you begin inviting your people with their codes.</span></li>
</ol>
<div class="card" style="padding:18px;margin-top:12px"><p class="kicker" style="color:var(--purple)">Start small, then grow</p><p>Many partners begin with one program, site or group. You follow how people use Chirp each month (who joined, weekly use, minutes and skills practiced), and at the end of the first three months we give you a short results summary to share with other sites, teams or funders. Then you add more sites when you’re ready, at the same simple prices.</p></div>

<h2>What Chirp does, and what it does not</h2>
<div class="grid2" style="margin-top:12px">
  <div class="card seebox yes"><b>Chirp does</b><ul><li>Teach and coach DBT skills, any time of day</li><li>Guide tools like urge surfing, paced breathing and chain analysis</li><li>Point people to your staff and to crisis lines</li><li>Show staff time and skills, only if a person shares</li></ul></div>
  <div class="card seebox no"><b>Chirp does not</b><ul><li>Provide therapy, counseling or a one-to-one program</li><li>Diagnose, treat or monitor anyone, or replace your clinicians</li><li>Watch for risk or alert anyone in a crisis</li><li>Run your program, records or client relationships</li></ul></div>
</div>

<h2>Private and secure by design</h2>
<div class="grid3" style="margin-top:12px">
  <div class="feature c-mint"><span class="emo">🔒</span><b>Chats are never saved</b><p>Each chat starts fresh and is never stored, so no one, including us and your staff, can read it later.</p></div>
  <div class="feature c-sky"><span class="emo">🧒</span><b>COPPA compliant</b><p>Chirp is for ages 13 and up. Everyone confirms their age first, and anyone under 13 is stopped.</p></div>
  <div class="feature c-lilac"><span class="emo">🛡️</span><b>Only what’s needed</b><p>Shared progress is minutes and skills only, kept no more than 120 days. No ads, no trackers, and we never sell data.</p></div>
</div>
<div class="card" style="padding:18px;margin-top:12px"><b>Your people are your responsibility.</b> <span class="small">The relationship between your organization, your staff and the people in your care belongs to you. You are responsible for your own care, consent, supervision, crisis procedures and records, and for who on your team can see the dashboard. Chirp provides the app and keeps it private and secure.</span></div>

<h2 id="docs">Partner onboarding guide</h2>
<div class="stack" style="margin-top:12px">
  <a class="bigcard card" href="/plus?doc=onboarding"><span class="emo" style="font-size:2rem">📘</span><span><b>Download the onboarding guide (PDF)</b><small>Step by step for Chirp Pro, Chirp+ and Chirp Pro+, with pricing, terms and privacy. The partner agreement is shared during setup.</small></span><span class="go">↓</span></a>
</div>

<h2 id="request">Request setup</h2>
<p class="lead">Tell us a little about your organization or group. Lisa Davis, the creator of Chirp, or someone from Chirp Support will reply within one business day to book a short call.</p>
<form id="reqform" class="card" method="post" action="/plus#request" style="padding:18px;display:grid;gap:12px;margin-top:12px">
  {$errHtml}<input type="hidden" name="do" value="request">
  <div class="hp" aria-hidden="true" style="position:absolute;left:-9999px"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
  <div class="grid2" style="gap:12px">
    <div><label class="lbl" for="r-name">Your name</label><input class="field" id="r-name" name="name" required maxlength="80" autocomplete="name" value="{$val['name']}"></div>
    <div><label class="lbl" for="r-role">Your role</label><input class="field" id="r-role" name="role" maxlength="80" placeholder="Program manager, therapist…" value="{$val['role']}"></div>
    <div><label class="lbl" for="r-org">Organization or group</label><input class="field" id="r-org" name="org" required maxlength="120" autocomplete="organization" value="{$val['org']}"></div>
    <div><label class="lbl" for="r-city">City</label><input class="field" id="r-city" name="city" maxlength="80" value="{$val['city']}"></div>
    <div><label class="lbl" for="r-email">Work email</label><input class="field" id="r-email" name="email" type="email" required maxlength="160" autocomplete="email" value="{$val['email']}"></div>
    <div><label class="lbl" for="r-phone">Phone (optional)</label><input class="field" id="r-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" value="{$val['phone']}"></div>
    <div><label class="lbl" for="r-type">You are a</label><select class="field" id="r-type" name="type">{$types}</select></div>
    <div><label class="lbl" for="r-product">Interested in</label><select class="field" id="r-product" name="product">{$products}</select></div>
    <div><label class="lbl" for="r-people">People you serve (about)</label><input class="field" id="r-people" name="people" inputmode="numeric" maxlength="12" value="{$val['people']}"></div>
    <div><label class="lbl" for="r-staff">Staff who’d use Chirp (about)</label><input class="field" id="r-staff" name="staff" inputmode="numeric" maxlength="12" value="{$val['staff']}"></div>
  </div>
  <div><label class="lbl" for="r-msg">Anything we should know? (optional)</label><textarea class="field" id="r-msg" name="message" rows="3" maxlength="1000" placeholder="Your program, who you serve, when you’d like to start">{$val['message']}</textarea></div>
  <p class="muted small">Please don’t include anything about the people you serve. We use your details only to reply to you, never for marketing lists.</p>
  <p class="muted small">Please, no sales pitches or offers of services (SEO, marketing, design, development and the like). Chirp doesn’t accept solicitations, and those messages are blocked.</p>
  <button class="btn btn-primary" type="submit">Request setup</button>
</form>
<p class="muted small" style="margin:28px 0">Questions about Chirp, Chirp Pro or Chirp+? Write to <a href="mailto:partners@playchirp.com">partners@playchirp.com</a>. Chirp is an educational skills app, not medical care, therapy or a crisis service. In a crisis, call or text 988.</p>
</main><script src="/plus?asset=ov-js&amp;v={$v4}"></script>
HTML;
    require_once __DIR__ . '/site-footer.php';
    echo chirpSiteFooter('inline');
    echo plusTidyScript('/plus') . '</body></html>';
    exit;
}

function plusThanksPage(): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo plusHead('Thanks · Partner with Chirp', '/plus', null);
    echo '<body class="gate"><main class="gatecard">'
        . '<div class="brandrow"><img class="mascot" style="--s:44px" src="/mascot-128.png" alt=""><span class="word">Chirp</span><span class="plustag">PARTNERS</span></div>'
        . '<h1>Thanks, we’ve got it</h1><p class="lead">We’ll reply within one business day to book a short call. Nothing is billed and nobody is invited until Chirp Support has set everything up with you.</p>'
        . '<p class="small">While you wait, the <a href="/plus?doc=onboarding">onboarding guide (PDF)</a> walks through every step. Questions? Write to <a href="mailto:partners@playchirp.com">partners@playchirp.com</a>.</p>'
        . '<a class="btn btn-primary full" href="/plus">Back to Partner with Chirp</a></main>' . plusTidyScript('/plus') . '</body></html>';
    exit;
}

/** Private team guide for a demo partner: how participants and staff use it, and how a pilot would go. */
function plusGuidePage(array $org, string $base): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo plusHead('Team guide · ' . $org['name'] . ' · powered by Chirp', $base, $org);
    $logo = '<img class="orglogo" src="' . h($base) . '?asset=' . h($org['logo']) . '" alt="' . h($org['logoAlt'] ?? $org['parent']) . '" style="height:48px;width:auto">';
    $stages = '';
    foreach ($org['phases'] as $i => $p) {
        $stages .= '<details class="card guide"' . ($i === 0 ? ' open' : '') . '><summary><span class="rn" style="background:var(--org);color:#fff;border-radius:999px;padding:2px 10px">' . ($i + 1) . '</span> <b>' . h($p['name']) . '</b></summary><ul class="small">';
        foreach ($p['goals'] as $g) $stages .= '<li>' . h($g) . '</li>';
        $stages .= '</ul></details>';
    }
    $contacts = [];
    foreach ($org['contacts'] ?? [] as $c) $contacts[] = h(lcfirst(preg_replace('/^Your /i', '', (string) ($c['role'] ?? $c['name'] ?? ''))));
    $contacts = array_filter($contacts);
    $res = [];
    foreach ($org['resources'] ?? [] as $r) $res[] = h((string) ($r['name'] ?? $r['label'] ?? $r['title'] ?? ''));
    $res = array_filter($res);
    $name = h($org['name']);
    $parent = h($org['parent']);
    $place = h($org['place']);
    $b = h($base);
    $pw = plusPowered();
    $contactLine = $contacts ? implode(', ', array_slice($contacts, 0, 6)) : 'program staff';
    $resLine = $res ? implode(', ', array_slice($res, 0, 6)) : 'the services you recommend';
    echo <<<HTML
<body class="overview"><main class="ov">
<header>{$logo}<span class="orgname" style="font-family:var(--disp);font-weight:800">{$name}</span><span style="margin-left:auto">{$pw}</span></header>
<p class="tag" style="display:inline-block;background:var(--org-soft);color:var(--ink);padding:4px 10px;border-radius:999px;margin-top:10px">Private demo for {$parent}, {$name} ({$place}). Not public.</p>

<section style="margin-top:14px">
  <h1 style="font-family:var(--disp)">Chirp for {$name}: a guide for your team</h1>
  <p class="lead">This is a working demo of Chirp built around your program. It uses your stages and goals, your kind of staff contacts, and the language of recovery. Use this page to walk your team through it. Nothing in this demo is public, and the staff contacts are samples.</p>
  <div class="row wrap" style="margin-top:14px"><a class="btn btn-org" href="{$b}">Open the participant app</a><a class="btn btn-outline" href="{$b}?view=manage">Open the staff dashboard</a><a class="btn btn-outline" href="{$b}#why">Why Chirp for recovery</a></div>
</section>

<h2>Try it in five minutes</h2>
<div class="grid2" style="margin-top:12px">
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--org)">1. As a participant</p><p class="small">Open the participant app, type the demo code <b>WAYOUT-DEMO</b> and tick the age box. Pick a stage, ask Chirp for help with a craving, try Urge Surfing, then tap <b>I practiced this</b> on a skill card.</p></div>
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--org)">2. As staff</p><p class="small">Open the staff dashboard with the staff password <b>WayOut-Manager-2026</b>. What you just did shows up in the “Demo participant (you)” row: minutes, skills and stage, never the chat.</p></div>
</div>

<h2>Built on your program</h2>
<p class="lead">Your five stages are in the app, each with goals participants can tick off. Chirp’s advice and suggested skills follow the stage a person picks.</p>
<div class="stack" style="margin-top:12px">{$stages}</div>
<p class="small" style="margin-top:10px">Also built in: one-tap contacts for {$contactLine}; and a Help screen with crisis lines and {$resLine}. Faith is welcome in the conversation when a participant brings it up.</p>

<h2>How participants use it</h2>
<ol class="steps" style="margin-top:12px">
  <li><span><b>Get a personal code from staff.</b> Open the app on any phone, type the code and confirm they’re 13 or older. Nothing to download.</span></li>
  <li><span><b>Pick their stage.</b> Stabilization, residential, transitional housing, independent living or alumni. Their goals and skills follow.</span></li>
  <li><span><b>Talk to Chirp any hour.</b> In everyday words or DBT terms, their choice. Chirp coaches a skill for the moment: a craving, anger, a hard family call.</span></li>
  <li><span><b>Practice and tick goals.</b> Guided tools (urge surfing, paced breathing, chain analysis) and skill cards they mark as practiced.</span></li>
  <li><span><b>Reach staff in one tap.</b> Typing “I need my case manager” brings up the right contact. Crisis lines are always one tap away.</span></li>
</ol>
<p class="small" style="margin-top:8px">Chats are never saved. Participants choose whether to share their progress, and can stop sharing at any time.</p>

<h2>How your staff use it</h2>
<div class="grid2" style="margin-top:12px">
  <div class="card" style="padding:18px"><b>The staff dashboard</b><ul class="small"><li>Add a participant with initials and get their personal code</li><li>See minutes each day, skills completed, stage and goals ticked</li><li>Spot who hasn’t opened the app this week and check in</li><li>Set defaults: word style, starting stage and contacts shown</li></ul></div>
  <div class="card" style="padding:18px"><b>Chirp Pro for case managers and counselors</b><ul class="small"><li>Describe what a participant is working on, without names</li><li>Get skills to practice and a printable practice plan</li><li>Walk through a chain analysis after a slip</li><li>Rehearse a hard conversation before a session</li></ul></div>
</div>

<h2>What we can connect next</h2>
<div class="grid3" style="margin-top:12px">
  <div class="feature c-mint"><span class="emo">🧍</span><b>Each participant, individually</b><p>Personal codes per participant, with staff setting their stage, so each person’s app matches where they are in The Way Out.</p></div>
  <div class="feature c-yellow"><span class="emo">📞</span><b>Your real staff and hours</b><p>Case managers, counselors, the front desk and after-hours lines, shown in chat and on Help.</p></div>
  <div class="feature c-sky"><span class="emo">🗓️</span><b>Resources and meetings</b><p>Your meetings, classes, work programs, savings program and the local services you trust.</p></div>
  <div class="feature c-lilac"><span class="emo">🎯</span><b>Your goals, your words</b><p>Edit any stage’s goals, add new stages, and tune how Chirp talks about your program and faith.</p></div>
  <div class="feature c-blush"><span class="emo">🌐</span><b>Your own address</b><p>Something like wayout.playchirp.com, with your logo on every screen.</p></div>
  <div class="feature card"><span class="emo">📊</span><b>Monthly summaries</b><p>A simple report of joined, weekly active, minutes and skills to share with leadership.</p></div>
</div>

<h2>A pilot in one program</h2>
<div class="card" style="padding:18px;margin-top:12px">
  <p>Start with The Way Out in San Francisco, then share what you learn with other Salvation Army cities and programs.</p>
  <ol class="small" style="padding-left:1.1rem">
    <li><b>Weeks 1 and 2:</b> a short call, the partner agreement, and we load your real stages, goals, staff and resources. Your team checks everything.</li>
    <li><b>Week 3:</b> a one-hour staff training, then staff hand out personal codes. Billing starts only now.</li>
    <li><b>Months 1 to 3:</b> follow usage on the dashboard: who joined, who used it each week, minutes and skills practiced by stage. Never chats. Monthly check-ins with Chirp Support.</li>
    <li><b>End of month 3:</b> a short results summary you can bring to other Salvation Army cities, divisions and funders, with what worked and what to change.</li>
  </ol>
  <p class="small">Cost for a first program of up to 50 participants with 5 staff on Chirp Pro: <b>\$249 a month</b> plus a one-time \$500 setup, month to month, with no long-term contract. Each new city or program can have its own app or share this one.</p>
</div>

<h2>Next steps</h2>
<p>Questions, or ready to talk? Write to Lisa Davis, creator of Chirp, at <a href="mailto:partners@playchirp.com">partners@playchirp.com</a>. We can walk your team through the demo on a video call.</p>
<p class="muted small" style="margin:28px 0">Chirp is not affiliated with or endorsed by {$parent}; this demo is a proposal, and the staff contacts are samples. Chirp is an educational skills app, not medical care, therapy or a crisis service. In a crisis, call or text 988.</p>
</main>
HTML;
    echo plusTidyScript($base) . '</body></html>';
    exit;
}
