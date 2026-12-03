<?php
// Chirp Pro+ : the client-facing Chirp app, co-branded for an organization (clinic, program, agency).
// Private preview. Not linked anywhere, noindex, password protected.
//
//   /plus                 -> Pro+ overview for organizations (what it is, pricing, demo link)
//   /plus/{org}           -> that organization's co-branded Chirp app (e.g. /plus/wayout)
//   {org}.playchirp.com   -> same app, when a subdomain points here (planned hosting)
//   ?asset=css|js|font-*|logo-*   page files (app code needs sign-in)
//   POST do=unlock | do=logout | do=chat (JSON)
//
// Privacy, same as Chirp: chats are never saved. The server passes the conversation to Claude and
// keeps no copy. Only anonymous daily counts are kept (no text, no IDs).
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';

// Shared preview password, stored only as a hash (the code is public on GitHub).
// To change it: php -r 'echo password_hash("NEW", PASSWORD_DEFAULT);' and paste the hash here,
// or set 'plus_password_hash' in chirp-data/settings.php.
const PLUS_PASSWORD_HASH = '$2y$10$3LaRWUfaoWd.atpKRWDsKOf2wtVyNugG8QFHNHLRkagH2BtykJrym';
const PLUS_SESSION_HOURS = 12;
const PLUS_MAX_INPUT = 500;
const PLUS_MAX_HISTORY = 20;
const PLUS_VERSION = '1';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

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

// ---- page files
if ($method === 'GET' && isset($_GET['asset'])) {
    $a = (string) $_GET['asset'];
    $assets = plusAssets();
    $public = ['css' => 'text/css', 'font-baloo' => 'font/woff2', 'font-figtree' => 'font/woff2'];
    $type = $public[$a] ?? (str_starts_with($a, 'logo-') ? 'image/png' : ($a === 'js' ? 'application/javascript' : null));
    if ($type === null || !isset($assets[$a]) || ($a === 'js' && !plusSignedIn())) { http_response_code(404); exit; }
    header('Content-Type: ' . $type . ($type === 'text/css' || $a === 'js' ? '; charset=utf-8' : ''));
    header('Cache-Control: ' . ($a === 'js' ? 'private, max-age=300' : 'public, max-age=86400'));
    echo str_starts_with($a, 'font-') || str_starts_with($a, 'logo-') ? base64_decode($assets[$a]) : $assets[$a];
    exit;
}

header('Cache-Control: no-store');

if ($method === 'POST' && $do === 'unlock') {
    $pw = (string) ($_POST['pw'] ?? '');
    $age = !empty($_POST['age']) || $org === null;
    $ok = !chirpThrottle('pluspw', 8) && password_verify(trim($pw), plusPasswordHash());
    if ($ok && $age) {
        plusSetCookie(plusIssueToken());
        chirpCount(['plus_signin' => 1] + ($orgId ? ['plus_signin:' . $orgId => 1] : []));
        header('Location: ' . $base, true, 303);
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

if (!plusSignedIn()) plusLockPage($org, $base, '');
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

function plusHead(string $title, string $base, ?array $org): string
{
    $v = PLUS_VERSION;
    header("Content-Security-Policy: default-src 'none'; style-src 'self' 'unsafe-inline'; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self' mailto:; base-uri 'none'; frame-ancestors 'none'");
    $css = rtrim($base, '/') === '' ? '/?asset=css' : $base . '?asset=css';
    $vars = $org ? ':root{--org:' . h($org['accent']) . ';--org-deep:' . h($org['accentDeep']) . ';--org-soft:' . h($org['accentSoft']) . '}' : '';
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
        . '<meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#ffffff">'
        . '<title>' . h($title) . '</title><link rel="icon" href="/icon-192.png?v=3"><link rel="apple-touch-icon" href="/apple-touch-icon.png">'
        . '<link rel="stylesheet" href="' . h($css) . '&amp;v=' . $v . '">' . ($vars ? '<style>' . $vars . '</style>' : '') . '</head>';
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
        echo '<body class="gate"><main class="gatecard">'
            . '<div class="cobrand"><img class="orglogo" src="' . h($base) . '?asset=' . h($org['logo']) . '" alt="' . h($org['logoAlt'] ?? $org['parent']) . '"><span class="orgname" style="font-size:1.5rem;margin-top:6px">' . h($org['name']) . '</span>' . plusPowered() . '</div>'
            . '<h1>Your recovery skills, any hour</h1><p class="lead">' . h($org['welcome']) . '</p>'
            . '<div class="gatefeat"><div><span>🌊</span>Ride out cravings with guided tools</div><div><span>🧭</span>Follow your plan for each stage of the program</div><div><span>🤝</span>Reach your sponsor or case manager in one tap</div></div>'
            . ($err === 'pw' ? '<p class="bad" role="alert">That code didn’t work. Check the spelling and capital letters, then try again.</p>' : '')
            . ($err === 'age' ? '<p class="bad" role="alert">Please tick the box to confirm you are 13 or older.</p>' : '')
            . '<form method="post" action="' . h($base) . '" autocomplete="off"><input type="hidden" name="do" value="unlock">'
            . '<div><label class="lbl" for="pw">Program code</label><input class="field" id="pw" name="pw" type="password" required autofocus></div>'
            . '<label class="tick"><input type="checkbox" name="age" value="1" required> I am 13 or older and agree to the Chirp Terms and Privacy Policy.</label>'
            . '<button class="btn btn-primary full" type="submit">Open Chirp</button></form>'
            . '<p class="fine">Chats are never saved. Chirp is an AI skills guide, not a counselor or crisis line. In crisis, call or text 988.' . (!empty($org['demo']) ? ' This is a private demo.' : '') . '</p>'
            . '</main></body></html>';
        exit;
    }
    echo plusHead('Chirp Pro+', $base, null);
    echo '<body class="gate"><main class="gatecard">'
        . '<div class="row" style="justify-content:center;gap:8px"><img class="mascot" style="--s:44px" src="/mascot-128.png" alt=""><span style="font-family:var(--disp);font-weight:800;font-size:2rem">Chirp</span><span class="plustag">PRO+</span></div>'
        . '<h1>Chirp, branded for your organization</h1><p class="lead">This is a private preview. Enter the shared password to continue.</p>'
        . ($err ? '<p class="bad" role="alert">That password didn’t work. Check the spelling and capital letters, then try again.</p>' : '')
        . '<form method="post" action="/plus" autocomplete="off"><input type="hidden" name="do" value="unlock">'
        . '<div><label class="lbl" for="pw">Preview password</label><input class="field" id="pw" name="pw" type="password" required autofocus></div>'
        . '<button class="btn btn-primary full" type="submit">Open the Pro+ preview</button></form></main></body></html>';
    exit;
}

function plusAppPage(array $org, string $base): never
{
    header('Content-Type: text/html; charset=utf-8');
    $cat = json_decode(plusAssets()['skills'], true);
    $crisis = json_decode(plusAssets()['crisis'], true);
    $boot = ['org' => $org, 'base' => rtrim($base, '/') === '' ? '/' : $base, 'skills' => $cat, 'urgent' => $crisis['urgent'], 'fallback' => $crisis['fallback']];
    $js = (rtrim($base, '/') === '' ? '/' : $base) . '?asset=js&amp;v=' . PLUS_VERSION;
    echo plusHead($org['name'] . ' · powered by Chirp', $base, $org);
    echo '<body><noscript>Chirp needs JavaScript turned on.</noscript>'
        . '<script type="application/json" id="boot">' . json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
        . '<script src="' . $js . '"></script></body></html>';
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
- Chain analysis: walk through it one link at a time (vulnerabilities, trigger, thoughts, feelings, body sensations, urges, behavior, consequences), then where a skill could break the chain, repair, and a prevention plan.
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

function plusOverviewPage(array $orgs): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo plusHead('Chirp Pro+ for organizations', '/plus', null);
    $demo = '';
    foreach ($orgs as $o) {
        $demo .= '<a class="bigcard card" href="/plus/' . h($o['id']) . '"><img src="/plus/' . h($o['id']) . '?asset=' . h($o['logo']) . '" alt="" style="height:56px;width:auto"><span><b>' . h($o['name']) . '</b><small>' . h($o['parent']) . ' · ' . h($o['place']) . '. Example Pro+ build for a recovery program.</small></span><span class="go">→</span></a>';
    }
    $pw = plusPowered();
    echo <<<HTML
<body class="overview"><div class="ov">
<header><img class="mascot" style="--s:38px" src="/mascot-128.png" alt=""><span class="word">Chirp</span><span class="plustag">PRO+</span><span class="muted small" style="margin-left:auto">Private preview</span></header>

<section class="heroov">
  <div>
    <p class="kicker" style="color:var(--purple)">For clinics, programs and agencies</p>
    <h1>Give your clients their own Chirp, with your name on it.</h1>
    <p>Pro+ is the Chirp app your clients already love to use, co-branded for your organization. Your logo sits on top, your staff are one tap away inside the chat, and every plan follows your program’s own stages and goals.</p>
    <div class="row wrap" style="margin-top:16px"><a class="btn btn-primary" href="#example">See a live example</a><a class="btn btn-outline" href="#pricing">Pricing</a></div>
  </div>
  <div class="phoneframe"><div class="mini">
    <div class="row" style="justify-content:center;gap:8px;padding-bottom:8px;border-bottom:1px solid var(--hair)"><span style="width:34px;height:34px;border-radius:9px;background:#D7192D"></span><span><b style="font-family:var(--disp)">Your program</b><br>{$pw}</span></div>
    <div class="mb u">I need my sponsor. The craving is bad tonight.</div>
    <div class="mb b">I'm really glad you reached out instead of riding this alone. I've put your sponsor's number right below. While you call, try breathing out slowly for six.</div>
    <div class="contactcard" style="padding:8px 10px"><b>My sponsor</b> · <span class="muted">Call · Text</span></div>
  </div></div>
</section>

<h2>Chirp Pro and Chirp Pro+ are different</h2>
<p class="lead">Pro is a workspace for clinicians. Pro+ is the client app itself, customized for a whole organization.</p>
<div class="tablewrap" style="margin-top:12px"><table class="compare">
<tr><th></th><th>Chirp</th><th>Chirp Pro</th><th>Chirp Pro+</th></tr>
<tr><td><b>Who uses it</b></td><td>Anyone 13 and up</td><td>Therapists and DBT teams</td><td>An organization’s clients or patients</td></tr>
<tr><td><b>What it does</b></td><td>DBT skills chat, tools and practice</td><td>Skills planning, chain analysis, rehearsal and client handouts</td><td>Everything in Chirp, plus the org’s plans, goals, contacts and look</td></tr>
<tr><td><b>Branding</b></td><td>Chirp</td><td>Chirp Pro</td><td>Your logo, “powered by Chirp”</td></tr>
<tr><td><b>Where</b></td><td>playchirp.com</td><td>playchirp.com/pro</td><td>yourname.playchirp.com</td></tr>
<tr><td><b>Who pays</b></td><td>Each member</td><td>Each clinician</td><td>The organization</td></tr>
</table></div>

<h2>What you can customize</h2>
<p class="lead">Your clients always know it’s Chirp underneath. Pro+ never hides that it is powered by Chirp, and the same privacy rules apply.</p>
<div class="grid3" style="margin-top:12px">
  <div class="feature c-lilac"><span class="emo">🏷️</span><b>Your logo and color</b><p>Your logo top center on every screen, your accent color for menus and buttons. The Chirp layout and bird stay the same.</p></div>
  <div class="feature c-yellow"><span class="emo">🤝</span><b>Your staff, inside the chat</b><p>When someone types “I need my case worker” or “call my sponsor”, Chirp shows the right number as a one-tap card.</p></div>
  <div class="feature c-mint"><span class="emo">🧭</span><b>Your treatment stages and goals</b><p>Clients pick their stage of your program. Goals, skills and Chirp’s advice follow your plan for that stage.</p></div>
  <div class="feature c-blush"><span class="emo">🛟</span><b>Your Help screen</b><p>Crisis lines, plus your front desk, intake and after-hours contacts, and the meetings and services you trust.</p></div>
  <div class="feature c-sky"><span class="emo">🧠</span><b>Your program’s voice</b><p>Chirp learns your setting, the people you serve and your values, including faith-based programs, so it speaks your language.</p></div>
  <div class="feature card"><span class="emo">🔒</span><b>Same privacy as Chirp</b><p>Chats are never saved. Staff can’t read them. Ages 13 and up, COPPA compliant. Only anonymous counts are kept.</p></div>
</div>

<h2>How it works</h2>
<div class="grid3" style="margin-top:12px">
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--purple)">Step 1</p><b style="font-family:var(--disp);font-size:1.15rem">Send us your details</b><p class="muted small">Logo, colors, program stages and goals, staff contacts and hours, and any resources you recommend.</p></div>
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--purple)">Step 2</p><b style="font-family:var(--disp);font-size:1.15rem">We build and test it</b><p class="muted small">Your own address like yourname.playchirp.com, ready in about two weeks, plus a training session for your staff.</p></div>
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--purple)">Step 3</p><b style="font-family:var(--disp);font-size:1.15rem">Clients join with a code</b><p class="muted small">Staff hand out a program code. Clients open Chirp on any phone, with nothing to download.</p></div>
</div>

<h2 id="pricing">Suggested pricing</h2>
<p class="lead">Priced per active client, so organizations only pay for people who use it. An active client is anyone who opens the app in a given month.</p>
<div class="grid3" style="margin-top:12px">
  <div class="price"><p class="kicker" style="color:var(--purple)">Pilot</p><p class="amt">$1,500 <small>for 90 days</small></p><ul><li>Up to 50 clients, setup included</li><li>Your own branded app in about two weeks</li><li>Training, two check-in calls and a final report</li><li>No setup fee if you continue, and the \$1,500 comes off your first year</li></ul><a class="muted small" href="#pilot">What the pilot includes</a></div>
  <div class="price hi"><p class="kicker" style="color:var(--purple)">Pro+ Program</p><p class="amt">$299 <small>a month</small></p><ul><li>Includes 50 active clients</li><li>Then \$5 per active client up to 250, \$4 up to 1,000</li><li>One-time setup \$2,500 (\$1,500 for nonprofits)</li></ul></div>
  <div class="price"><p class="kicker" style="color:var(--purple)">Network</p><p class="amt">Custom <small>1,000+ clients</small></p><ul><li>Many sites under one brand</li><li>\$3 or less per active client</li><li>Each site gets its own contacts and plans</li></ul></div>
</div>
<p class="muted small" style="margin-top:10px">Nonprofits save 20% on monthly fees. Paying yearly gets two months free. Example: a program with 200 active clients pays \$299 + 150 × \$5 = \$1,049 a month, or \$839 as a nonprofit, about \$4.20 per client. That stays below Chirp’s \$4.99 member price, and AI costs average about \$1 to \$3 per active client.</p>

<h2 id="pilot">The 90-day pilot, in plain terms</h2>
<p class="lead">A low-risk way for a program to try Chirp Pro+ with real clients before signing up for a full year.</p>
<div class="grid2" style="margin-top:12px">
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--purple)">What the organization gets</p><ul class="small" style="padding-left:1.1rem;margin:6px 0 0">
    <li>Its own Chirp app with its logo and color, at an address like yourname.playchirp.com</li>
    <li>Its program stages and goals, staff contacts on the Help screen, and contact cards in chat</li>
    <li>Up to 50 clients using it for 90 days, on any phone with nothing to download</li>
    <li>A one-hour staff training on video, plus the staff guide and a one-page handout for clients</li>
    <li>Check-in calls at day 30 and day 60, and email support with replies within two business days</li>
    <li>A final report at day 90 with anonymous counts (sign-ins and messages) and a short staff and client survey</li>
  </ul></div>
  <div class="card" style="padding:18px"><p class="kicker" style="color:var(--purple)">What Chirp builds and what it doesn’t</p><ul class="small" style="padding-left:1.1rem;margin:6px 0 0">
    <li>Chirp sets up the program’s details from one intake form: logo, color, stages, goals, contacts and resources</li>
    <li>Chirp tests the app and makes one round of changes the program asks for</li>
    <li>No custom features, no links to the program’s records systems, and no new skills outside the Chirp library</li>
    <li>Chirp never sees or keeps client chats, so there is no client data to manage or hand back</li>
  </ul></div>
</div>
<div class="card" style="padding:18px;margin-top:12px;background:var(--p-yellow)"><p class="kicker" style="color:var(--purple)">What happens at day 90</p><p class="small" style="margin:6px 0 0">The program chooses. To keep going, it moves to the Pro+ Program plan with no setup fee, and the \$1,500 pilot price is taken off its first year’s bill. To stop, the app simply turns off on day 90, and there is nothing to delete because chats were never saved.</p></div>

<h2 id="example">Live example</h2>
<p class="lead">A full Pro+ build for The Salvation Army’s The Way Out recovery program in San Francisco. Staff contacts are samples.</p>
<div class="stack" style="margin-top:12px">{$demo}</div>
<p class="muted small" style="margin:28px 0">Chirp Pro+ is made by NewPath Innovations. Chirp is an educational skills app, not medical care or a crisis service.</p>
</div></body></html>
HTML;
    exit;
}
