<?php
// Progress sharing between a Chirp member and the people helping them
// (Chirp Pro clinicians, and Chirp Pro+ partner managers).
//
// Consent first: the MEMBER makes a short code in Chirp Settings and gives it to their
// clinician or manager, who types it in. The member can see every viewer and stop sharing.
//
// What a viewer sees: time spent in Chirp per day and the skills completed per day.
// Never shared: chats, moods, notes, chain analyses, or anything typed.
// Usage is only stored while a member has at least one viewer, and is deleted when
// the last link ends.
declare(strict_types=1);
require_once __DIR__ . '/auth-lib.php';

const SHARE_CODE_HOURS = 24;
const SHARE_KEEP_DAYS = 120;
const SHARE_VIEWER_COOKIE = 'chirp_viewer';
const SHARE_VIEWER_HOURS = 8;
const SHARE_CODE_CHARS = 'ACDEFGHJKMNPQRTUVWXY3479'; // no look-alikes (0/O, 1/I/L, 5/S, 8/B, 2/Z, 6)

function shareDb(): PDO
{
    static $ready = false;
    $db = chirpDb();
    if ($ready) return $db;
    $db->exec('CREATE TABLE IF NOT EXISTS share_viewers (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        kind TEXT NOT NULL DEFAULT "pro",
        email TEXT UNIQUE NOT NULL,
        pass TEXT NOT NULL,
        name TEXT NOT NULL DEFAULT "",
        org TEXT NOT NULL DEFAULT "",
        created_at INTEGER NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS share_codes (
        code_hash TEXT PRIMARY KEY,
        member_id INTEGER NOT NULL,
        expires INTEGER NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS share_links (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        member_id INTEGER NOT NULL,
        viewer_id INTEGER NOT NULL,
        label TEXT NOT NULL DEFAULT "",
        created_at INTEGER NOT NULL,
        UNIQUE(member_id, viewer_id)
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS share_usage (
        member_id INTEGER NOT NULL,
        day TEXT NOT NULL,
        seconds INTEGER NOT NULL DEFAULT 0,
        skills TEXT NOT NULL DEFAULT "[]",
        PRIMARY KEY (member_id, day)
    )');
    // Default settings a clinician picks for all their linked clients (JSON, e.g. {"talk":"dbt"}).
    $cols = array_column($db->query('PRAGMA table_info(share_viewers)')->fetchAll(), 'name');
    if (!in_array('prefs', $cols, true)) $db->exec('ALTER TABLE share_viewers ADD COLUMN prefs TEXT NOT NULL DEFAULT "{}"');
    $ready = true;
    return $db;
}

// ---------------------------------------------------------------- member side

function shareIsSharing(int $memberId): bool
{
    $st = shareDb()->prepare('SELECT 1 FROM share_links WHERE member_id = ? LIMIT 1');
    $st->execute([$memberId]);
    return (bool) $st->fetchColumn();
}

/** A new 6-character code for this member. Older unused codes are replaced. */
function shareCreateCode(int $memberId): array
{
    $db = shareDb();
    $db->prepare('DELETE FROM share_codes WHERE member_id = ? OR expires < ?')->execute([$memberId, time()]);
    $chars = SHARE_CODE_CHARS;
    $code = '';
    for ($i = 0; $i < 6; $i++) $code .= $chars[random_int(0, strlen($chars) - 1)];
    $expires = time() + SHARE_CODE_HOURS * 3600;
    $db->prepare('INSERT INTO share_codes (code_hash, member_id, expires) VALUES (?, ?, ?)')->execute([hash('sha256', $code), $memberId, $expires]);
    return ['code' => $code, 'expires' => $expires];
}

/** Who can see this member's progress. */
function shareViewersFor(int $memberId): array
{
    $st = shareDb()->prepare('SELECT l.id, l.created_at, v.kind, v.name, v.org, v.prefs FROM share_links l JOIN share_viewers v ON v.id = l.viewer_id WHERE l.member_id = ? ORDER BY l.created_at');
    $st->execute([$memberId]);
    return array_map(fn($r) => [
        'id' => (int) $r['id'],
        'name' => $r['name'] !== '' ? $r['name'] : 'Your clinician',
        'org' => $r['org'],
        'kind' => $r['kind'],
        'since' => (int) $r['created_at'],
        'prefs' => shareCleanPrefs(json_decode((string) $r['prefs'], true)),
    ], $st->fetchAll());
}

/** Only the default settings we know about, with safe values. */
function shareCleanPrefs($p): array
{
    $p = is_array($p) ? $p : [];
    $out = [];
    if (in_array($p['talk'] ?? '', ['everyday', 'dbt'], true)) $out['talk'] = $p['talk'];
    return $out;
}

/** The default settings a member's most recent clinician chose, and who chose them. */
function shareDefaultsFor(array $viewers): ?array
{
    foreach (array_reverse($viewers) as $v) {
        if (!empty($v['prefs']['talk'])) return ['talk' => $v['prefs']['talk'], 'by' => $v['name'] !== 'Your clinician' ? $v['name'] : ($v['org'] !== '' ? $v['org'] : 'Your clinician')];
    }
    return null;
}

function shareViewerSetPrefs(int $viewerId, array $prefs): array
{
    $prefs = shareCleanPrefs($prefs);
    shareDb()->prepare('UPDATE share_viewers SET prefs = ? WHERE id = ?')->execute([json_encode((object) $prefs), $viewerId]);
    return $prefs;
}

/** Member stops sharing with one viewer. Deletes stored usage when nobody is left. */
function shareMemberUnlink(int $memberId, int $linkId): void
{
    shareDb()->prepare('DELETE FROM share_links WHERE id = ? AND member_id = ?')->execute([$linkId, $memberId]);
    shareCleanup($memberId);
}

function shareCleanup(int $memberId): void
{
    if (!shareIsSharing($memberId)) shareDb()->prepare('DELETE FROM share_usage WHERE member_id = ?')->execute([$memberId]);
}

/** Add active time (seconds) and/or a completed skill for today. Ignored when not sharing. */
function shareRecord(int $memberId, string $day, int $seconds, ?string $skillId): bool
{
    if (!shareIsSharing($memberId)) return false;
    $db = shareDb();
    $db->prepare('INSERT OR IGNORE INTO share_usage (member_id, day) VALUES (?, ?)')->execute([$memberId, $day]);
    if ($seconds > 0) $db->prepare('UPDATE share_usage SET seconds = MIN(seconds + ?, 86400) WHERE member_id = ? AND day = ?')->execute([$seconds, $memberId, $day]);
    if ($skillId !== null) {
        $st = $db->prepare('SELECT skills FROM share_usage WHERE member_id = ? AND day = ?');
        $st->execute([$memberId, $day]);
        $list = json_decode((string) $st->fetchColumn(), true) ?: [];
        $list[] = $skillId;
        $list = array_slice($list, -60);
        $db->prepare('UPDATE share_usage SET skills = ? WHERE member_id = ? AND day = ?')->execute([json_encode($list), $memberId, $day]);
    }
    if (random_int(1, 50) === 1) $db->prepare('DELETE FROM share_usage WHERE day < ?')->execute([gmdate('Y-m-d', time() - SHARE_KEEP_DAYS * 86400)]);
    return true;
}

// ---------------------------------------------------------------- viewer side

function shareViewerSecret(): string
{
    $f = chirpDataDir() . '/share-secret.txt';
    $s = is_file($f) ? trim((string) @file_get_contents($f)) : '';
    if (strlen($s) < 32) {
        $s = bin2hex(random_bytes(32));
        @file_put_contents($f, $s, LOCK_EX);
        @chmod($f, 0600);
    }
    return $s;
}

function shareViewerSignIn(int $viewerId): void
{
    $exp = time() + SHARE_VIEWER_HOURS * 3600;
    $data = $viewerId . '.' . $exp;
    $tok = $data . '.' . hash_hmac('sha256', $data, shareViewerSecret());
    $secure = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie(SHARE_VIEWER_COOKIE, $tok, ['expires' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
}

function shareViewerSignOut(): void
{
    $secure = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie(SHARE_VIEWER_COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Strict']);
}

function shareCurrentViewer(string $kind): ?array
{
    $p = explode('.', (string) ($_COOKIE[SHARE_VIEWER_COOKIE] ?? ''));
    if (count($p) !== 3 || !ctype_digit($p[0]) || !ctype_digit($p[1]) || (int) $p[1] < time()) return null;
    if (!hash_equals(hash_hmac('sha256', $p[0] . '.' . $p[1], shareViewerSecret()), $p[2])) return null;
    $st = shareDb()->prepare('SELECT * FROM share_viewers WHERE id = ? AND kind = ?');
    $st->execute([(int) $p[0], $kind]);
    return $st->fetch() ?: null;
}

/** Create a viewer account. Returns [viewer|null, error message]. */
function shareViewerCreate(string $kind, string $email, string $pass, string $name, string $org): array
{
    $email = chirpNormEmail($email);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return [null, 'Please enter a valid email address.'];
    if (mb_strlen($pass) < 10) return [null, 'Please choose a password with at least 10 characters.'];
    $name = mb_substr(trim($name), 0, 80);
    if ($name === '') return [null, 'Please add the name your clients will see, for example “Dr. Rivera”.'];
    try {
        shareDb()->prepare('INSERT INTO share_viewers (kind, email, pass, name, org, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$kind, $email, password_hash($pass, PASSWORD_DEFAULT), $name, mb_substr(trim($org), 0, 120), time()]);
    } catch (\PDOException) {
        return [null, 'That email already has an account. Please sign in instead.'];
    }
    $st = shareDb()->prepare('SELECT * FROM share_viewers WHERE email = ?');
    $st->execute([$email]);
    return [$st->fetch(), ''];
}

function shareViewerLogin(string $kind, string $email, string $pass): ?array
{
    $st = shareDb()->prepare('SELECT * FROM share_viewers WHERE email = ? AND kind = ?');
    $st->execute([chirpNormEmail($email), $kind]);
    $v = $st->fetch();
    return $v && password_verify($pass, $v['pass']) ? $v : null;
}

/** Viewer types in a member's code. Returns [ok, message]. */
function shareRedeem(int $viewerId, string $code, string $label): array
{
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    $db = shareDb();
    $st = $db->prepare('SELECT member_id FROM share_codes WHERE code_hash = ? AND expires > ?');
    $st->execute([hash('sha256', $code), time()]);
    $memberId = $st->fetchColumn();
    if (!$memberId) return [false, 'That code didn’t work. Codes last 24 hours, so please ask your client for a new one.'];
    $db->prepare('DELETE FROM share_codes WHERE code_hash = ?')->execute([hash('sha256', $code)]);
    $label = mb_substr(trim($label), 0, 40);
    try {
        $db->prepare('INSERT INTO share_links (member_id, viewer_id, label, created_at) VALUES (?, ?, ?, ?)')->execute([(int) $memberId, $viewerId, $label, time()]);
    } catch (\PDOException) {
        return [false, 'This client is already linked to you.'];
    }
    return [true, ''];
}

function shareViewerUnlink(int $viewerId, int $linkId): void
{
    $st = shareDb()->prepare('SELECT member_id FROM share_links WHERE id = ? AND viewer_id = ?');
    $st->execute([$linkId, $viewerId]);
    $m = $st->fetchColumn();
    if (!$m) return;
    shareDb()->prepare('DELETE FROM share_links WHERE id = ?')->execute([$linkId]);
    shareCleanup((int) $m);
}

function shareRelabel(int $viewerId, int $linkId, string $label): void
{
    shareDb()->prepare('UPDATE share_links SET label = ? WHERE id = ? AND viewer_id = ?')->execute([mb_substr(trim($label), 0, 40), $linkId, $viewerId]);
}

/**
 * Every client linked to this viewer, with the last `days` days of usage.
 * Usage only counts from the day the link started, so a viewer never sees earlier days.
 */
function shareClients(int $viewerId, int $days = 28): array
{
    $db = shareDb();
    $st = $db->prepare('SELECT id, member_id, label, created_at FROM share_links WHERE viewer_id = ? ORDER BY created_at');
    $st->execute([$viewerId]);
    $out = [];
    $u = $db->prepare('SELECT day, seconds, skills FROM share_usage WHERE member_id = ? AND day >= ? ORDER BY day');
    foreach ($st->fetchAll() as $l) {
        $from = max(gmdate('Y-m-d', time() - ($days - 1) * 86400), gmdate('Y-m-d', (int) $l['created_at']));
        $u->execute([(int) $l['member_id'], $from]);
        $rows = [];
        foreach ($u->fetchAll() as $r) $rows[$r['day']] = ['seconds' => (int) $r['seconds'], 'skills' => json_decode($r['skills'], true) ?: []];
        $out[] = ['id' => (int) $l['id'], 'label' => $l['label'], 'since' => (int) $l['created_at'], 'days' => $rows];
    }
    return $out;
}
