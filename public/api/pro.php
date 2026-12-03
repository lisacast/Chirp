<?php
// Chirp Pro preview at playchirp.com/pro: a private workspace for therapists and DBT teams.
// Clinicians describe the person they're helping (no names or identifying details) and
// Claude helps them choose DBT skills to recommend, walk a chain, rehearse, and build a
// practice plan. Not connected to any member's Chirp account.
//
// Privacy, same as Chirp: nothing is saved. The conversation lives only in the open page;
// the server passes it to Claude and keeps no copy. Signing out (or closing the tab) clears it.
// Only anonymous daily counts are kept (no text, no IDs).
//
//   GET  /pro                -> sign-in page, or the workspace when signed in
//   GET  /pro?asset=css|js|skills
//   POST /pro  do=unlock     -> password check
//   POST /pro?do=chat (JSON) -> Claude reply
//   POST /pro?do=logout
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';

// Shared preview password, stored only as a hash (the code is public on GitHub).
// To change it: php -r 'echo password_hash("NEW", PASSWORD_DEFAULT);' and paste the hash here,
// or set 'pro_password_hash' in chirp-data/settings.php.
const PRO_PASSWORD_HASH = '$2y$10$/znBp4hxnbHsiDVA3c.GR.RUabXTV3Frex2wZxyiH1ofNgOoncbaK';
const PRO_SESSION_HOURS = 8;
const PRO_MAX_INPUT = 4000;
const PRO_MAX_HISTORY = 30;
const PRO_VERSION = '1';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

$secure = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$do = (string) ($_GET['do'] ?? $_POST['do'] ?? '');

// ---- page files (CSS is public so the sign-in page is styled; app code needs sign-in).
// They live inside pro-assets.php because SiteGround serves plain .js/.css/.json files directly.
if ($method === 'GET' && isset($_GET['asset'])) {
    $asset = (string) $_GET['asset'];
    $types = ['css' => 'text/css', 'js' => 'application/javascript', 'skills' => 'application/json'];
    if (!isset($types[$asset]) || ($asset !== 'css' && !proSignedIn())) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $types[$asset] . '; charset=utf-8');
    header('Cache-Control: private, max-age=300');
    echo proAssets()[$asset];
    exit;
}

header('Cache-Control: no-store');

if ($method === 'POST' && $do === 'unlock') {
    $pw = (string) ($_POST['pw'] ?? '');
    $ok = !chirpThrottle('propw', 8) && password_verify(trim($pw), proPasswordHash());
    if ($ok) {
        proSetCookie(proIssueToken());
        chirpCount(['pro_signin' => 1]);
        header('Location: /pro', true, 303);
        exit;
    }
    proLockPage(true);
}

if ($method === 'POST' && $do === 'logout') {
    proSetCookie('', time() - 3600);
    header('Content-Type: application/json');
    echo '{"ok":true}';
    exit;
}

// Health check with a fixed made-up example (no visitor text): /pro?do=selftest
if ($method === 'GET' && $do === 'selftest') {
    header('Content-Type: application/json; charset=utf-8');
    if (chirpThrottle('proself', 2)) proJson(['error' => 'slow'], 429);
    $settings = proPrivateSettings();
    $apiKey = $settings['anthropic_api_key'] ?? getenv('ANTHROPIC_API_KEY') ?: '';
    if ($apiKey === '' || !is_file(__DIR__ . '/vendor/autoload.php')) proJson(['ok' => false, 'error' => 'offline']);
    require __DIR__ . '/vendor/autoload.php';
    @set_time_limit(120);
    [$p, $err] = proAsk($apiKey, $settings['model'] ?? 'claude-opus-5-5', proSystemPrompt(proSkills()), "Mode the clinician picked: " . proModeLabel('chain') . "\nThe clinician has not filled in a client sketch yet.", [['role' => 'user', 'content' => 'Walk a chain with me: a made-up adult client got a short text from a manager, replayed it all evening, slept badly and called in sick the next day.']]);
    proJson($p ? ['ok' => true, 'secs' => $p['_secs'], 'tokens_out' => $p['_out'] ?? 0, 'words' => str_word_count($p['reply'])] : ['ok' => false, 'error' => $err, 'last' => proLastError()]);
}

if ($method === 'POST' && $do === 'chat') {
    header('Content-Type: application/json; charset=utf-8');
    if (!proSignedIn()) proJson(['error' => 'signin'], 401);
    proChat();
}

if (!proSignedIn()) proLockPage(false);
proAppPage();

// ===========================================================================

function proPasswordHash(): string
{
    $f = chirpDataDir() . '/settings.php';
    if (is_file($f)) {
        $s = require $f;
        if (is_array($s) && !empty($s['pro_password_hash']) && is_string($s['pro_password_hash'])) return $s['pro_password_hash'];
    }
    return PRO_PASSWORD_HASH;
}

function proSecret(): string
{
    $f = chirpDataDir() . '/pro-secret.txt';
    $s = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    if (strlen($s) < 32) {
        $s = bin2hex(random_bytes(32));
        @file_put_contents($f, $s, LOCK_EX);
        @chmod($f, 0600);
    }
    // Changing the password signs everyone out.
    return $s . '|' . proPasswordHash();
}

function proIssueToken(): string
{
    $exp = time() + PRO_SESSION_HOURS * 3600;
    $nonce = bin2hex(random_bytes(8));
    $data = $exp . '.' . $nonce;
    return $data . '.' . hash_hmac('sha256', $data, proSecret());
}

function proSignedIn(): bool
{
    $t = (string) ($_COOKIE['chirp_pro'] ?? '');
    $parts = explode('.', $t);
    if (count($parts) !== 3) return false;
    [$exp, $nonce, $sig] = $parts;
    if (!ctype_digit($exp) || (int) $exp < time()) return false;
    return hash_equals(hash_hmac('sha256', $exp . '.' . $nonce, proSecret()), $sig);
}

function proSetCookie(string $value, int $expires = 0): void
{
    global $secure;
    // Session cookie: it also ends when the browser closes.
    setcookie('chirp_pro', $value, ['expires' => $expires, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
}

function proHead(string $title): string
{
    $v = PRO_VERSION;
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
        . '<meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#0E1A24">'
        . '<title>' . htmlspecialchars($title) . '</title><link rel="icon" href="/icon-192.png?v=3">'
        . '<link rel="stylesheet" href="/pro?asset=css&amp;v=' . $v . '"></head>';
}

function proLockPage(bool $wrong): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo proHead('Chirp Pro');
    echo '<body class="lock"><main class="lock-card">'
        . '<div class="brand brand-lg"><img src="/mascot-128.png" alt="" width="44" height="44"><span class="word">Chirp</span><span class="pro-tag">PRO</span></div>'
        . '<h1>A skills-planning workspace for therapists and DBT teams</h1>'
        . '<p class="lead">This is a private preview. Enter the shared password to continue.</p>'
        . ($wrong ? '<p class="err" role="alert">That password didn’t work. Please check the spelling and capital letters, then try again.</p>' : '')
        . '<form method="post" action="/pro" autocomplete="off"><input type="hidden" name="do" value="unlock">'
        . '<label for="pw">Preview password</label><input id="pw" name="pw" type="password" required autofocus>'
        . '<button type="submit" class="btn-primary">Open Chirp Pro</button></form>'
        . '<p class="fine">Nothing you type in Chirp Pro is saved. Each session is cleared when you sign out or close the tab.</p>'
        . '</main></body></html>';
    exit;
}

function proAppPage(): never
{
    header('Content-Type: text/html; charset=utf-8');
    $v = PRO_VERSION;
    echo proHead('Chirp Pro workspace');
    echo <<<HTML
<body class="app">
<header class="topbar">
  <div class="brand"><img src="/mascot-128.png" alt="" width="30" height="30"><span class="word">Chirp</span><span class="pro-tag">PRO</span></div>
  <span class="preview-pill">Private preview</span>
  <div class="top-actions">
    <button type="button" class="btn-ghost" id="newCase" title="Clear everything and start over">New<span class="long"> case</span></button>
    <button type="button" class="btn-signout" id="signOut">Sign out<span class="long"> and clear</span></button>
  </div>
</header>

<nav class="tabs" role="tablist" aria-label="Workspace">
  <button role="tab" data-tab="case" aria-selected="false">Client</button>
  <button role="tab" data-tab="consult" aria-selected="true">Consult</button>
  <button role="tab" data-tab="plan" aria-selected="false">Plan <span class="count" id="planCountTab">0</span></button>
  <button role="tab" data-tab="library" aria-selected="false">Skills</button>
</nav>

<div class="workspace">
  <aside class="pane pane-case" id="pane-case" data-pane="case">
    <h2>Who you’re helping</h2>
    <p class="hint">Describe them in general terms. Please leave out names, birthdays, schools, places and contact details.</p>
    <form id="caseForm">
      <label>Age group<select name="age"><option value="">Not set</option><option>13 to 17</option><option>18 to 25</option><option>26 to 64</option><option>65 and older</option></select></label>
      <label>Setting<select name="setting"><option value="">Not set</option><option>Individual therapy</option><option>Skills group</option><option>Intensive outpatient or partial hospital</option><option>Residential</option><option>School or college counseling</option><option>Family or multifamily group</option></select></label>
      <label>Where they are with DBT<select name="stage"><option value="">Not set</option><option>New to DBT skills</option><option>Learning skills, practicing sometimes</option><option>Knows skills, struggles to use them in the moment</option><option>Generalizing and maintaining</option></select></label>
      <fieldset><legend>What you’re working on</legend><div class="chips" id="targetChips"></div></fieldset>
      <fieldset><legend>Modules already taught</legend><div class="chips" id="knownChips"></div></fieldset>
      <label>Notes<textarea name="notes" rows="5" maxlength="1500" placeholder="For example: gets flooded after arguments with a parent, then shuts down or texts friends late at night. Responds well to humor."></textarea></label>
    </form>
    <p class="privacy-note"><strong>Kept in this tab only.</strong> Nothing here is stored on our server or linked to any Chirp member account.</p>
  </aside>

  <main class="pane pane-consult" id="pane-consult" data-pane="consult">
    <div class="modes" role="radiogroup" aria-label="What would you like to do?" id="modes"></div>
    <div class="thread" id="thread" aria-live="polite"></div>
    <div class="phi-warn" id="phiWarn" hidden>This looks like it may include a name, email, phone number or date. Please remove identifying details before sending.</div>
    <form class="composer" id="composer">
      <textarea id="msg" rows="3" maxlength="4000" placeholder="Describe the situation you’d like help with"></textarea>
      <button type="submit" class="btn-primary" id="sendBtn">Send</button>
    </form>
    <div class="consult-tools"><button type="button" class="btn-ghost small-btn" id="copyNotes" hidden>Copy consult notes</button></div>
    <p class="fine center">Chirp Pro supports your clinical judgment. It doesn’t diagnose, and it isn’t a medical device or a substitute for supervision or your agency’s risk protocol.</p>
  </main>

  <aside class="pane pane-plan" id="pane-plan" data-pane="plan">
    <h2>Practice plan</h2>
    <p class="hint" id="planEmpty">Add skills from the consult or the skills list. You can print a one-page handout for your client or copy it into your own notes.</p>
    <ol class="plan-list" id="planList"></ol>
    <label class="plan-goal" id="planGoalWrap" hidden>Practice focus this week<textarea id="planGoal" rows="2" maxlength="300" placeholder="For example: use TIPP when urges hit 7 out of 10, then STOP before texting"></textarea></label>
    <div class="plan-actions" id="planActions" hidden>
      <button type="button" class="btn-primary" id="printPlan">Print client handout</button>
      <button type="button" class="btn-ghost" id="copyPlan">Copy as text</button>
    </div>
  </aside>

  <section class="pane pane-library" id="pane-library" data-pane="library" hidden>
    <div class="lib-head"><h2>DBT skills</h2><input type="search" id="libSearch" placeholder="Search skills" aria-label="Search skills"></div>
    <div class="lib-grid" id="libGrid"></div>
  </section>
</div>

<div class="print-sheet" id="printSheet" aria-hidden="true"></div>
<div class="toast" id="toast" role="status" hidden></div>
<script src="/pro?asset=js&amp;v={$v}"></script>
</body></html>
HTML;
    exit;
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
    $apiKey = $settings['anthropic_api_key'] ?? getenv('ANTHROPIC_API_KEY') ?: '';
    $autoload = __DIR__ . '/vendor/autoload.php';
    if ($apiKey === '' || !is_file($autoload)) proJson(['error' => 'offline'], 503);
    require $autoload;

    $system = proSystemPrompt($catalog) . "\n\nToday's date: " . gmdate('l, F j, Y') . '.';
    $context = "Mode the clinician picked: " . proModeLabel($mode) . "\n" . proSketchText($sketch);
    $model = $settings['model'] ?? getenv('CHIRP_MODEL') ?: 'claude-opus-5-5';
    chirpCount(['pro_msg' => 1, 'pro_mode:' . $mode => 1]);
    @set_time_limit(180);
    [$parsed, $err] = proAsk($apiKey, $model, $system, $context, $history);
    if ($parsed === null) {
        chirpCount(['pro_error' => 1]);
        proJson(['error' => $err === 'timeout' ? 'slow_ai' : 'ai'], 502);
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
        $code = (stripos($msg, 'timed out') !== false || stripos($msg, 'timeout') !== false) ? 'timeout' : 'api';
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
- Walk a chain: guide a behavior chain analysis one link at a time from the clinician's description (vulnerabilities, prompting event, links of thoughts, emotions, sensations and urges, the problem behavior, consequences). Then mark where specific skills could break the chain, plus repair and prevention.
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
