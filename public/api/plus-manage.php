<?php
// Chirp+ partner features, loaded by plus.php:
//   - participant sign-in with a personal code from staff (do=join, do=leave)
//   - usage sharing: active minutes per day and skills completed per day (do=track)
//   - the partner's manager dashboard at /plus/{org}?view=manage (do=mlogin, do=mlogout, do=m-*)
//
// What a partner can see about a participant: the name or initials staff typed in, their program
// stage, goals ticked, active minutes per day and the skills and tools they completed. Never chats,
// never what they typed, never their saved people. A participant can stop sharing at any time, which
// deletes their usage history. Data lives in chirp-data/plus/{org}.json (outside the web root).
declare(strict_types=1);
defined('CHIRP_PLUS_APP') || exit;
date_default_timezone_set('America/Los_Angeles'); // dates and "last active" in the program's time zone

// Manager password for the demo partner (The Way Out), stored only as a hash. A real partner gets
// its own: set 'plus_manager_hash' => ['orgid' => '<bcrypt hash>'] in chirp-data/settings.php.
const PLUS_DEMO_MANAGER_HASH = '$2y$10$DcplH5Xw8nCirqjA.hzUMOAVpk9CdXjOL4D9G38emA1bDrhdAFMhG';
const PLUS_DEMO_CODE = 'WAYOUT-DEMO';
const PLUS_KEEP_DAYS = 120;
const PLUS_CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
// Tools in the app and the DBT skill each one practices.
const PLUS_TOOL_SKILL = ['wave' => 'urge-surfing', 'breathe' => 'tipp', 'halt' => 'please', 'stop' => 'stop', 'ground' => 'observe', 'proscons' => 'pros-cons'];

// ---------------------------------------------------------------------------
// Storage

function plusStoreFile(string $orgId): string
{
    $dir = chirpDataDir() . '/plus';
    if (!is_dir($dir)) { @mkdir($dir, 0750, true); @file_put_contents($dir . '/.htaccess', "Require all denied\n"); }
    return $dir . '/' . preg_replace('/[^a-z0-9-]/', '', $orgId) . '.json';
}

/** Read, change and write the partner's file under an exclusive lock. */
function plusStore(array $org, ?callable $change = null): array
{
    $fh = fopen(plusStoreFile($org['id']), 'c+');
    if (!$fh) return ['participants' => []];
    flock($fh, LOCK_EX);
    $raw = stream_get_contents($fh);
    $d = json_decode($raw ?: '', true);
    if (!is_array($d)) $d = ['participants' => []];
    $d['participants'] ??= [];
    $dirty = false;
    if (!empty($org['demo']) && (($d['seeded'] ?? '') !== date('Y-m-d'))) { $d = plusSeedDemo($d); $dirty = true; }
    if ($change) { $d = $change($d); $dirty = true; }
    if ($dirty) {
        $d = plusPrune($d);
        ftruncate($fh, 0); rewind($fh);
        fwrite($fh, json_encode($d, JSON_UNESCAPED_UNICODE));
        fflush($fh);
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $d;
}

function plusPrune(array $d): array
{
    $cut = date('Y-m-d', strtotime('-' . PLUS_KEEP_DAYS . ' days'));
    foreach ($d['participants'] as &$p) {
        foreach (array_keys($p['days'] ?? []) as $day) if ($day < $cut) unset($p['days'][$day]);
    }
    return $d;
}

function plusCodeHash(string $code): string
{
    return hash('sha256', 'chirp-plus-code|' . strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code)));
}

function plusNewCode(): string
{
    $a = PLUS_CODE_ALPHABET; $s = '';
    for ($i = 0; $i < 8; $i++) $s .= $a[random_int(0, strlen($a) - 1)];
    return substr($s, 0, 4) . '-' . substr($s, 4);
}

// Sample people for the demo partner, refreshed daily so the charts always show the last two weeks.
function plusSeedDemo(array $d): array
{
    $people = [
        ['s1', 'J. M.', 'residential', 0.9, ['chain-analysis', 'urge-surfing', 'dialectical-abstinence', 'dear-man'], 4],
        ['s2', 'R. T.', 'stabilize', 0.7, ['urge-surfing', 'tipp', 'stop', 'self-soothe'], 2],
        ['s3', 'D. L.', 'transitional', 0.5, ['cope-ahead', 'problem-solving', 'burning-bridges'], 3],
        ['s4', 'A. K.', 'residential', 0.25, ['clear-mind', 'pros-cons'], 1],
        ['s5', 'M. S.', 'independent', 0.6, ['please', 'alternate-rebellion', 'cope-ahead', 'positive-events'], 3],
        ['s6', 'T. W.', 'stabilize', 0.0, ['stop'], 0],
    ];
    foreach ($people as $i => [$id, $name, $stage, $rate, $skills, $goals]) {
        $days = [];
        mt_srand(crc32($id));
        for ($n = 13; $n >= 0; $n--) {
            $use = mt_rand(0, 100) / 100 < $rate;
            if ($id === 's6' && $n < 9) $use = false;
            if (!$use) continue;
            $k = [];
            foreach ($skills as $sk) if (mt_rand(0, 100) < 45) $k[$sk] = mt_rand(1, 2);
            $days[date('Y-m-d', strtotime("-$n days"))] = ['s' => mt_rand(4, 26) * 60, 'k' => $k];
        }
        $last = $days ? array_key_last($days) . ' ' . sprintf('%02d:%02d', mt_rand(7, 22), mt_rand(0, 59)) : null;
        $d['participants'][$id] = ['name' => $name, 'sample' => true, 'stage' => $stage, 'goals' => $goals, 'codeHash' => '', 'created' => date('Y-m-d', strtotime('-20 days')), 'joined' => true, 'sharing' => true, 'lastSeen' => $last, 'days' => $days];
    }
    mt_srand();
    if (!isset($d['participants']['demo'])) {
        $d['participants']['demo'] = ['name' => 'Demo participant (you)', 'sample' => true, 'demo' => true, 'stage' => 'stabilize', 'goals' => 0, 'codeHash' => plusCodeHash(PLUS_DEMO_CODE), 'created' => date('Y-m-d'), 'joined' => false, 'sharing' => true, 'lastSeen' => null, 'days' => []];
    }
    $d['seeded'] = date('Y-m-d');
    return $d;
}

// ---------------------------------------------------------------------------
// Participant identity (cookie: org.pid.sig, 180 days, HttpOnly)

function plusIdSecret(): string
{
    $f = chirpDataDir() . '/plus-secret.txt';
    $s = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    if (strlen($s) < 32) { plusSecret(); $s = trim((string) @file_get_contents($f)); }
    return 'participant|' . $s;
}

function plusParticipantId(array $org): ?string
{
    $parts = explode('.', (string) ($_COOKIE['chirp_plus_p'] ?? ''));
    if (count($parts) !== 3 || $parts[0] !== $org['id']) return null;
    if (!hash_equals(hash_hmac('sha256', $parts[0] . '.' . $parts[1], plusIdSecret()), $parts[2])) return null;
    return preg_match('/^[a-z0-9]{1,24}$/', $parts[1]) ? $parts[1] : null;
}

function plusSetParticipantCookie(array $org, ?string $pid): void
{
    global $secure;
    $v = $pid ? $org['id'] . '.' . $pid . '.' . hash_hmac('sha256', $org['id'] . '.' . $pid, plusIdSecret()) : '';
    setcookie('chirp_plus_p', $v, ['expires' => $pid ? time() + 180 * 86400 : time() - 3600, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
}

/** What the app needs to know at boot about the signed-in participant. */
function plusParticipantBoot(array $org): array
{
    $pid = plusParticipantId($org);
    $p = $pid ? (plusStore($org)['participants'][$pid] ?? null) : null;
    return ['joined' => $p !== null, 'name' => $p ? $p['name'] : '', 'sharing' => $p ? !empty($p['sharing']) : false, 'demo' => !empty($org['demo']), 'demoCode' => !empty($org['demo']) ? PLUS_DEMO_CODE : ''];
}

// ---------------------------------------------------------------------------
// Routes, called from plus.php before the page is drawn. Return without output when not ours.

function plusPartnerRoutes(?array $org, string $base, string $method, string $do): void
{
    if (!$org) return;
    if ($method === 'POST' && in_array($do, ['join', 'leave', 'track', 'share'], true)) {
        header('Content-Type: application/json; charset=utf-8');
        if (!plusSignedIn()) plusJson(['error' => 'signin'], 401);
        $body = json_decode((string) file_get_contents('php://input'), true) ?: [];
        if ($do === 'join') plusJoin($org, (string) ($body['code'] ?? ''));
        $pid = plusParticipantId($org);
        if (!$pid) plusJson(['error' => 'nocode'], 401);
        if ($do === 'leave') { plusSetParticipantCookie($org, null); plusJson(['ok' => true]); }
        if ($do === 'share') plusShare($org, $pid, !empty($body['on']));
        plusTrack($org, $pid, $body);
    }
    $view = (string) ($_GET['view'] ?? '');
    if ($view !== 'manage' && !str_starts_with($do, 'm')) return;
    if ($method === 'POST' && $do === 'mlogin') {
        $ok = !chirpThrottle('plusmgr', 8) && password_verify(trim((string) ($_POST['pw'] ?? '')), plusManagerHash($org));
        if ($ok) {
            plusSetManagerCookie($org, true);
            if (!plusSignedIn()) plusSetCookie(plusIssueToken());
            header('Location: ' . $base . '?view=manage', true, 303);
            exit;
        }
        plusManagerLogin($org, $base, 'pw');
    }
    if ($method === 'POST' && $do === 'mlogout') { plusSetManagerCookie($org, false); header('Location: ' . $base . '?view=manage', true, 303); exit; }
    if ($method === 'POST' && str_starts_with($do, 'm-')) {
        header('Content-Type: application/json; charset=utf-8');
        if (!plusManagerSignedIn($org)) plusJson(['error' => 'signin'], 401);
        plusManagerApi($org, $do);
    }
    if ($method === 'GET' && $view === 'manage') {
        if (!plusManagerSignedIn($org)) plusManagerLogin($org, $base, '');
        if (!empty($org['demo']) && is_file(__DIR__ . '/partners-lib.php')) { require_once __DIR__ . '/partners-lib.php'; pipeActivity($org['id'], 'Staff dashboard opened'); }
        plusManagerPage($org, $base);
    }
}

/** A participant's personal code also opens the app (no shared program code needed). */
function plusUnlockWithCode(array $org, string $code): bool
{
    $id = plusClaimCode($org, $code);
    if (!$id) return false;
    plusSetParticipantCookie($org, $id);
    chirpCount(['plus_join:' . $org['id'] => 1]);
    return true;
}

function plusClaimCode(array $org, string $code): ?string
{
    if (strlen(preg_replace('/[^A-Za-z0-9]/', '', $code)) < 6) return null;
    $h = plusCodeHash($code);
    $found = null;
    plusStore($org, function (array $d) use ($h, &$found) {
        foreach ($d['participants'] as $id => $p) {
            if (($p['codeHash'] ?? '') !== '' && hash_equals($p['codeHash'], $h)) {
                $found = (string) $id;
                $d['participants'][$id]['joined'] = true;
                $d['participants'][$id]['sharing'] = true;
                break;
            }
        }
        return $d;
    });
    return $found;
}

function plusJoin(array $org, string $code): never
{
    if (chirpThrottle('plusjoin', 10)) plusJson(['error' => 'slow'], 429);
    $found = plusClaimCode($org, $code);
    if (!$found) plusJson(['error' => 'code'], 404);
    plusSetParticipantCookie($org, $found);
    chirpCount(['plus_join:' . $org['id'] => 1]);
    $p = plusStore($org)['participants'][$found];
    plusJson(['ok' => true, 'name' => $p['name']]);
}

function plusShare(array $org, string $pid, bool $on): never
{
    plusStore($org, function (array $d) use ($pid, $on) {
        if (!isset($d['participants'][$pid])) return $d;
        $d['participants'][$pid]['sharing'] = $on;
        if (!$on) { $d['participants'][$pid]['days'] = []; $d['participants'][$pid]['goals'] = 0; }
        return $d;
    });
    plusJson(['ok' => true, 'sharing' => $on]);
}

function plusTrack(array $org, string $pid, array $b): never
{
    if (chirpThrottle('plustrack', 30)) plusJson(['error' => 'slow'], 429);
    $skills = array_column(json_decode(plusAssets()['skills'], true)['skills'] ?? [], 'id');
    $sec = max(0, min(90, (int) ($b['sec'] ?? 0)));
    $skill = (string) ($b['skill'] ?? '');
    $tool = (string) ($b['tool'] ?? '');
    if ($tool !== '' && isset(PLUS_TOOL_SKILL[$tool])) $skill = PLUS_TOOL_SKILL[$tool];
    if ($skill !== '' && !in_array($skill, $skills, true)) $skill = '';
    $stage = (string) ($b['stage'] ?? '');
    $stages = array_column($org['phases'], 'id');
    $goals = isset($b['goals']) ? max(0, min(50, (int) $b['goals'])) : null;
    $ok = false;
    plusStore($org, function (array $d) use ($pid, $sec, $skill, $stage, $stages, $goals, &$ok) {
        if (!isset($d['participants'][$pid])) return $d;
        $p = &$d['participants'][$pid];
        $ok = true;
        if (in_array($stage, $stages, true)) $p['stage'] = $stage;
        if (empty($p['sharing'])) return $d;
        $day = date('Y-m-d');
        $p['days'][$day] ??= ['s' => 0, 'k' => []];
        $p['days'][$day]['s'] = min(86400, $p['days'][$day]['s'] + $sec);
        if ($skill !== '') $p['days'][$day]['k'][$skill] = ($p['days'][$day]['k'][$skill] ?? 0) + 1;
        if ($goals !== null) $p['goals'] = $goals;
        $p['lastSeen'] = date('Y-m-d H:i');
        return $d;
    });
    if (!$ok) { plusSetParticipantCookie($org, null); plusJson(['error' => 'gone'], 410); }
    plusJson(['ok' => true]);
}

// ---------------------------------------------------------------------------
// Managers

function plusManagerHash(array $org): string
{
    $f = chirpDataDir() . '/settings.php';
    if (is_file($f)) {
        $s = require $f;
        $h = is_array($s) ? ($s['plus_manager_hash'][$org['id']] ?? '') : '';
        if (is_string($h) && $h !== '') return $h;
    }
    return !empty($org['demo']) ? PLUS_DEMO_MANAGER_HASH : '!';
}

function plusSetManagerCookie(array $org, bool $on): void
{
    global $secure;
    $exp = time() + 12 * 3600;
    $data = $org['id'] . '.' . $exp;
    $v = $on ? $data . '.' . hash_hmac('sha256', $data, 'manager|' . plusIdSecret() . '|' . plusManagerHash($org)) : '';
    setcookie('chirp_plus_m', $v, ['expires' => $on ? $exp : time() - 3600, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
}

function plusManagerSignedIn(array $org): bool
{
    $parts = explode('.', (string) ($_COOKIE['chirp_plus_m'] ?? ''));
    if (count($parts) !== 3 || $parts[0] !== $org['id'] || !ctype_digit($parts[1]) || (int) $parts[1] < time()) return false;
    return hash_equals(hash_hmac('sha256', $parts[0] . '.' . $parts[1], 'manager|' . plusIdSecret() . '|' . plusManagerHash($org)), $parts[2]);
}

function plusManagerApi(array $org, string $do): never
{
    if (chirpThrottle('plusmapi', 40)) plusJson(['error' => 'slow'], 429);
    $b = json_decode((string) file_get_contents('php://input'), true) ?: [];
    $pid = preg_replace('/[^a-z0-9]/', '', (string) ($b['id'] ?? ''));
    if ($do === 'm-add') {
        $name = trim(preg_replace('/\s+/', ' ', (string) ($b['name'] ?? '')));
        $name = mb_substr(strip_tags($name), 0, 40);
        if ($name === '') plusJson(['error' => 'name'], 400);
        $code = plusNewCode();
        $id = bin2hex(random_bytes(6));
        plusStore($org, function (array $d) use ($id, $name, $code) {
            $d['participants'][$id] = ['name' => $name, 'stage' => '', 'goals' => 0, 'codeHash' => plusCodeHash($code), 'created' => date('Y-m-d'), 'joined' => false, 'sharing' => true, 'lastSeen' => null, 'days' => []];
            return $d;
        });
        plusJson(['ok' => true, 'id' => $id, 'code' => $code]);
    }
    if ($do === 'm-reset') {
        $code = plusNewCode(); $ok = false;
        plusStore($org, function (array $d) use ($pid, $code, &$ok) {
            if (isset($d['participants'][$pid]) && empty($d['participants'][$pid]['demo'])) { $d['participants'][$pid]['codeHash'] = plusCodeHash($code); $ok = true; }
            return $d;
        });
        plusJson($ok ? ['ok' => true, 'code' => $code] : ['error' => 'id'], $ok ? 200 : 404);
    }
    if ($do === 'm-defaults') {
        $new = plusCleanDefaults($org, is_array($b['defaults'] ?? null) ? $b['defaults'] : []);
        plusStore($org, function (array $d) use ($new) { $d['defaults'] = $new; return $d; });
        plusJson(['ok' => true, 'defaults' => $new]);
    }
    if ($do === 'm-remove') {
        plusStore($org, function (array $d) use ($pid) {
            if (isset($d['participants'][$pid]) && empty($d['participants'][$pid]['sample'])) unset($d['participants'][$pid]);
            return $d;
        });
        plusJson(['ok' => true]);
    }
    plusJson(['error' => 'bad'], 400);
}

// ---------------------------------------------------------------------------
// Default settings staff choose for everyone in their program. People can still change
// their own word style and stage in the app.

function plusCleanDefaults(array $org, array $in): array
{
    $phases = array_column($org['phases'], 'id');
    $contacts = array_column($org['contacts'], 'id');
    $hide = array_values(array_intersect($contacts, array_map('strval', is_array($in['hide'] ?? null) ? $in['hide'] : [])));
    if (count($hide) >= count($contacts)) $hide = array_slice($hide, 0, max(0, count($contacts) - 1)); // keep at least one contact
    return [
        'talk' => in_array($in['talk'] ?? '', ['everyday', 'dbt'], true) ? $in['talk'] : '',
        'phase' => in_array($in['phase'] ?? '', $phases, true) ? $in['phase'] : '',
        'hide' => $hide,
    ];
}

function plusDefaults(array $org): array
{
    return plusCleanDefaults($org, plusStore($org)['defaults'] ?? []);
}

/** The org as participants see it: hidden contacts removed, default word style and stage attached. */
function plusApplyDefaults(array $org): array
{
    $def = plusDefaults($org);
    $org['contacts'] = array_values(array_filter($org['contacts'], fn($c) => !in_array($c['id'], $def['hide'], true)));
    $org['defaults'] = ['talk' => $def['talk'], 'phase' => $def['phase']];
    return $org;
}

function plusDefaultsCard(array $org): string
{
    $def = plusDefaults($org);
    $talk = '';
    foreach (['' => ['Let each person choose', 'Chirp asks when they start chatting.'], 'everyday' => ['Everyday words', 'Plain, friendly talk with no therapy terms.'], 'dbt' => ['DBT terms', 'Skill names like TIPP and DEAR MAN, so people learn the language of DBT.']] as $id => [$label, $desc]) {
        $talk .= '<label class="defopt"><input type="radio" name="talk" value="' . h($id) . '"' . ($def['talk'] === $id ? ' checked' : '') . '><span><b>' . h($label) . '</b><small>' . h($desc) . '</small></span></label>';
    }
    $stages = '<option value="">' . h('1. ' . $org['phases'][0]['name'] . ' (the first stage)') . '</option>';
    foreach ($org['phases'] as $i => $p) if ($i > 0) $stages .= '<option value="' . h($p['id']) . '"' . ($def['phase'] === $p['id'] ? ' selected' : '') . '>' . h(($i + 1) . '. ' . $p['name']) . '</option>';
    $contacts = '';
    foreach ($org['contacts'] as $c) {
        $contacts .= '<label class="defchk"><input type="checkbox" name="show" value="' . h($c['id']) . '"' . (in_array($c['id'], $def['hide'], true) ? '' : ' checked') . '><span><b>' . h($c['role']) . '</b><small>' . h($c['name'] . ' · ' . $c['when']) . '</small></span></label>';
    }
    return '<section class="card defcard" aria-labelledby="def-h"><h2 id="def-h">Default settings</h2><p class="small muted">These apply to everyone in your program. People can still change their own word style and stage in the app.</p>'
        . '<form id="defform"><fieldset><legend>How Chirp talks</legend><div class="defopts">' . $talk . '</div></fieldset>'
        . '<div class="defrow"><label class="lbl" for="defphase">Starting stage for new participants</label><select class="field" id="defphase" name="phase">' . $stages . '</select></div>'
        . '<fieldset><legend>Contacts shown in the app</legend><p class="small muted">Untick any your program doesn’t want people to call through Chirp. Crisis lines always show.</p><div class="defchks">' . $contacts . '</div></fieldset>'
        . '<div class="row" style="gap:10px;align-items:center"><button class="btn btn-primary">Save defaults</button><span id="defsaved" class="small" role="status"></span></div></form></section>';
}

function plusManagerLogin(array $org, string $base, string $err): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo plusHead('Staff sign-in · ' . $org['name'], $base, $org);
    echo '<body class="gate"><main class="gatecard">'
        . '<div class="cobrand"><img class="orglogo" src="' . h($base) . '?asset=' . h($org['logo']) . '" alt="' . h($org['logoAlt'] ?? $org['parent']) . '"><span class="orgname" style="font-size:1.5rem;margin-top:6px">' . h($org['name']) . '</span>' . plusPowered() . '</div>'
        . '<h1>Staff dashboard</h1><p class="lead">See who is using Chirp, how much time they spend and which skills they practice. You never see what anyone wrote.</p>'
        . ($err === 'pw' ? '<p class="bad" role="alert">That password didn’t work. Check the spelling and capital letters, or ask the person who set up Chirp for your program.</p>' : '')
        . '<form method="post" action="' . h($base) . '?view=manage"><input type="hidden" name="do" value="mlogin">'
        . '<div><label class="lbl" for="mpw">Staff password</label><input class="field" id="mpw" name="pw" type="password" autocomplete="current-password" required autofocus></div>'
        . '<button class="btn btn-primary full" type="submit">Open the dashboard</button></form>'
        . '<p class="fine">' . (!empty($org['demo']) ? 'This is a demo program, so every participant you will see is a sample. ' : '') . '<a href="' . h($base) . '">Open the participant app instead</a></p>'
        . '</main></body></html>';
    exit;
}

function plusMinutes(int $s): string
{
    $m = (int) round($s / 60);
    return $m >= 60 ? intdiv($m, 60) . ' h ' . ($m % 60) . ' min' : $m . ' min';
}

function plusManagerPage(array $org, string $base): never
{
    header('Content-Type: text/html; charset=utf-8');
    $d = plusStore($org);
    $cat = json_decode(plusAssets()['skills'], true)['skills'] ?? [];
    $skillName = array_column($cat, 'name', 'id');
    $stageName = array_column($org['phases'], 'name', 'id');
    $stageIdx = array_flip(array_column($org['phases'], 'id'));
    $today = date('Y-m-d');
    $week = date('Y-m-d', strtotime('-6 days'));
    $days14 = [];
    for ($n = 13; $n >= 0; $n--) $days14[] = date('Y-m-d', strtotime("-$n days"));

    $rows = []; $tot = ['active' => 0, 'sec' => 0, 'skills' => 0, 'people' => 0];
    foreach ($d['participants'] as $id => $p) {
        $tot['people']++;
        $sec7 = 0; $k7 = []; $kAll = [];
        foreach ($p['days'] ?? [] as $day => $v) {
            foreach ($v['k'] ?? [] as $sk => $n) $kAll[$sk] = ($kAll[$sk] ?? 0) + $n;
            if ($day >= $week) { $sec7 += $v['s'] ?? 0; foreach ($v['k'] ?? [] as $sk => $n) $k7[$sk] = ($k7[$sk] ?? 0) + $n; }
        }
        if ($sec7 > 0) $tot['active']++;
        $tot['sec'] += $sec7; $tot['skills'] += array_sum($k7);
        $rows[] = compact('id', 'p', 'sec7', 'k7', 'kAll');
    }
    usort($rows, fn($a, $b) => [empty($b['p']['lastSeen']) ? 0 : 1, $b['p']['lastSeen'] ?? ''] <=> [empty($a['p']['lastSeen']) ? 0 : 1, $a['p']['lastSeen'] ?? '']);

    $out = '';
    foreach ($rows as $r) {
        $p = $r['p']; $id = $r['id'];
        $stage = $p['stage'] !== '' && isset($stageName[$p['stage']]) ? ($stageIdx[$p['stage']] + 1) . '. ' . $stageName[$p['stage']] : 'Not set yet';
        $status = !$p['joined'] ? '<span class="tag tag-wait">Code not used yet</span>' : (empty($p['sharing']) ? '<span class="tag tag-off">Stopped sharing</span>' : '');
        $last = $p['lastSeen'] ? date('M j, g:i a', strtotime($p['lastSeen'])) : '—';
        arsort($r['k7']);
        $top = array_slice($r['k7'], 0, 3, true);
        $topTxt = $top ? implode(', ', array_map(fn($k, $n) => h($skillName[$k] ?? $k) . ($n > 1 ? ' ×' . $n : ''), array_keys($top), $top)) : '<span class="muted">None this week</span>';
        $max = 1; foreach ($days14 as $day) $max = max($max, $p['days'][$day]['s'] ?? 0);
        $bars = '';
        foreach ($days14 as $day) {
            $s = $p['days'][$day]['s'] ?? 0;
            $bars .= '<span title="' . h(date('D M j', strtotime($day)) . ': ' . plusMinutes($s)) . '" style="height:' . max(2, (int) round($s / $max * 40)) . 'px"' . ($s ? '' : ' class="z"') . '></span>';
        }
        arsort($r['kAll']);
        $allSk = $r['kAll'] ? implode('', array_map(fn($k, $n) => '<li><span>' . h($skillName[$k] ?? $k) . '</span><b>' . $n . '</b></li>', array_keys($r['kAll']), $r['kAll'])) : '<li class="muted">No skills completed yet.</li>';
        $sample = !empty($p['sample']) ? ' <span class="tag">sample</span>' : '';
        $acts = empty($p['sample']) ? '<button class="btn btn-outline btn-sm" data-m="reset" data-id="' . h($id) . '">New code</button><button class="btn btn-outline btn-sm" data-m="remove" data-id="' . h($id) . '" data-name="' . h($p['name']) . '">Remove</button>'
            : (!empty($p['demo']) ? '<span class="small muted">Demo code: <b>' . PLUS_DEMO_CODE . '</b></span>' : '');
        $out .= '<details class="prow"><summary><span class="pn"><b>' . h($p['name']) . '</b>' . $sample . $status . '<small>' . h($stage) . '</small></span>'
            . '<span class="pc"><b>' . plusMinutes($r['sec7']) . '</b><small>this week</small></span>'
            . '<span class="pc wide"><b>' . array_sum($r['k7']) . (array_sum($r['k7']) === 1 ? ' skill' : ' skills') . '</b><small>' . $topTxt . '</small></span>'
            . '<span class="pc"><b>' . (int) $p['goals'] . '</b><small>goals ticked</small></span>'
            . '<span class="pc"><b>' . h($last) . '</b><small>last active</small></span></summary>'
            . '<div class="pdetail"><div><p class="small"><b>Active time, last 14 days</b></p><div class="bars" aria-label="Active minutes per day for the last 14 days">' . $bars . '</div>'
            . '<p class="small muted">' . h(date('M j', strtotime($days14[0]))) . ' to today</p></div>'
            . '<div><p class="small"><b>Skills completed, last ' . PLUS_KEEP_DAYS . ' days</b></p><ul class="sklist">' . $allSk . '</ul></div>'
            . '<div class="pacts">' . $acts . '</div></div></details>';
    }

    $isPro = true; // Chirp Pro+ partners also get Chirp Pro for staff.
    $demoNote = !empty($org['demo']) ? '<div class="helper"><span class="n">i</span><p><b>Demo partner.</b> These participants are samples so you can see how the dashboard works. To see the participant side, open the app and use the code <b>' . PLUS_DEMO_CODE . '</b>. Anything you do there shows up in the "Demo participant (you)" row.</p></div>' : '';
    $boot = json_encode(['base' => $base], JSON_HEX_TAG | JSON_HEX_AMP);
    $v = PLUS_VERSION;
    echo plusHead('Staff dashboard · ' . $org['name'], $base, $org);
    echo '<body class="mgr"><header class="mgrbar"><div class="in"><span class="cobrand"><img src="' . h($base) . '?asset=' . h($org['logo']) . '" alt="" style="height:40px"><span><span class="orgname">' . h($org['name']) . '</span><br>' . plusPowered() . '</span></span>'
        . '<span class="tag tag-pro">Staff dashboard</span><form method="post" action="' . h($base) . '?view=manage" style="margin-left:auto"><input type="hidden" name="do" value="mlogout"><button class="btn btn-outline btn-sm">Sign out</button></form></div></header>'
        . '<main class="mgrmain">' . $demoNote
        . '<h1>Your group this week</h1><p class="muted">Time and skills only. Chirp never shows staff what anyone wrote, and chats are never saved.</p>'
        . '<div class="kpis"><div class="kpi"><b>' . $tot['active'] . ' of ' . $tot['people'] . '</b><small>used Chirp in the last 7 days</small></div>'
        . '<div class="kpi"><b>' . plusMinutes($tot['sec']) . '</b><small>active time, all participants</small></div>'
        . '<div class="kpi"><b>' . $tot['skills'] . '</b><small>skills and tools completed</small></div></div>'
        . '<section class="card addcard"><h2>Add a participant</h2><p class="small muted">Type a first name or initials. Chirp makes a personal code to give them. They type it once, the first time they open the app.</p>'
        . '<form id="addform" class="row wrap" style="gap:8px;margin-top:8px"><input id="pname" class="field" maxlength="40" placeholder="First name or initials" required style="flex:1;min-width:180px"><button class="btn btn-primary">Make a code</button></form><div id="codeout"></div></section>'
        . plusDefaultsCard($org)
        . '<section><h2 style="margin-top:22px">Participants</h2><p class="small muted">Tap a row for their last 14 days and every skill they’ve completed.</p><div class="plist">' . $out . '</div></section>'
        . ($isPro ? '<section class="card procard"><span class="tag tag-pro">Chirp Pro</span><h2>Plan practice for someone</h2><p>Describe what a participant is working on, without names or details that identify them. Chirp Pro suggests skills to practice, walks through a chain analysis and makes a printable practice plan.</p><a class="btn btn-primary" href="/pro" target="_blank" rel="noreferrer">Open Chirp Pro</a></section>' : '')
        . '<p class="small muted" style="margin:24px 0">Participants can stop sharing at any time in the app, under About. When they do, their history is deleted. Chirp is an educational skills app, not medical care or a crisis service.</p>'
        . '</main><script type="application/json" id="mboot">' . $boot . '</script><script src="' . h($base) . '?asset=manage-js&amp;v=' . $v . '"></script></body></html>';
    exit;
}
