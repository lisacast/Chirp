<?php
// Usage tracking for Free access members (owner, 2026-12-04): testers, award judges and reviewers
// use Chirp free, so Chirp Support can see how much they use it. Only for emails on the Free access
// list. Counts and rough minutes only: never chats, moods or anything a person types.
//   member_usage: one row per member per day (UTC): sign-ins, chats, visits, active seconds.
// Active time is estimated from the app's own requests: gaps under 5 minutes count as time in Chirp.
// Not reachable directly (api/.htaccess allowlist). Used by auth-lib.php, chat.php and ops-lib.php.
declare(strict_types=1);

const WATCH_GAP = 300; // seconds between requests that still count as one visit

function watchDb(): PDO
{
    static $ok = false;
    $db = chirpDb();
    if (!$ok) {
        $db->exec('CREATE TABLE IF NOT EXISTS member_usage (
            user_id INTEGER NOT NULL, day TEXT NOT NULL,
            signins INTEGER NOT NULL DEFAULT 0, chats INTEGER NOT NULL DEFAULT 0,
            visits INTEGER NOT NULL DEFAULT 0, secs INTEGER NOT NULL DEFAULT 0, last_at INTEGER NOT NULL DEFAULT 0,
            PRIMARY KEY (user_id, day))');
        $ok = true;
    }
    return $db;
}

/** Notes the owner wrote beside Free access emails ("email | Reviewer: …"), keyed by email. */
function watchNotes(): array
{
    $n = (array) (chirpLocalSettings()['comp_notes'] ?? []);
    $out = [];
    foreach ($n as $e => $note) $out[chirpNormEmail((string) $e)] = (string) $note;
    return $out;
}

/** Record one event for a Free access member. $kind: signin | chat | seen. Never throws. */
function watchHit(array $u, string $kind): void
{
    try {
        if (empty($u['email']) || !chirpIsComp((string) $u['email'])) return;
        $db = watchDb();
        $day = gmdate('Y-m-d');
        $now = time();
        $db->prepare('INSERT OR IGNORE INTO member_usage (user_id, day) VALUES (?, ?)')->execute([(int) $u['id'], $day]);
        // Last request on any day, so a visit that crosses midnight still counts once.
        $st = $db->prepare('SELECT MAX(last_at) FROM member_usage WHERE user_id = ?');
        $st->execute([(int) $u['id']]);
        $last = (int) $st->fetchColumn();
        $gap = $now - $last;
        if ($kind === 'seen' && $gap < 20) return; // one write per 20 seconds is plenty
        $newVisit = $last === 0 || $gap > WATCH_GAP;
        $db->prepare('UPDATE member_usage SET signins = signins + ?, chats = chats + ?, visits = visits + ?, secs = secs + ?, last_at = ? WHERE user_id = ? AND day = ?')
            ->execute([$kind === 'signin' ? 1 : 0, $kind === 'chat' ? 1 : 0, $newVisit ? 1 : 0, $newVisit ? 0 : $gap, $now, (int) $u['id'], $day]);
        $db->prepare('DELETE FROM member_usage WHERE day < ?')->execute([gmdate('Y-m-d', $now - 180 * 86400)]);
    } catch (\Throwable $e) {
        error_log('Chirp watch: ' . $e->getMessage());
    }
}

/**
 * Every Free access email with its usage, for Chirp Internal.
 * Returns rows: email, note, group (reviewer|tester), user (or null if they haven't joined yet),
 * signins, last_seen, days, chats, visits, mins (all-time within 180 days), week (last 7 days), by_day.
 */
function watchList(): array
{
    $emails = array_values(array_unique(array_map('chirpNormEmail', (array) (chirpSettings()['comp_emails'] ?? []))));
    $notes = watchNotes();
    $db = watchDb();
    $rows = [];
    $weekFrom = gmdate('Y-m-d', time() - 6 * 86400);
    foreach ($emails as $e) {
        $st = chirpDb()->prepare('SELECT id, email, created_at FROM users WHERE email = ?');
        $st->execute([$e]);
        $u = $st->fetch() ?: null;
        $r = ['email' => $e, 'note' => $notes[$e] ?? '', 'user' => $u, 'signins' => 0, 'last_seen' => 0, 'days' => 0, 'chats' => 0, 'visits' => 0, 'mins' => 0, 'week' => ['days' => 0, 'chats' => 0, 'mins' => 0], 'by_day' => []];
        $r['group'] = preg_match('/judge|review|award|press|journalist|listing/i', $r['note']) ? 'reviewer' : 'tester';
        if ($u) {
            $q = $db->prepare('SELECT * FROM member_usage WHERE user_id = ? ORDER BY day');
            $q->execute([(int) $u['id']]);
            foreach ($q->fetchAll() as $d) {
                $r['signins'] += (int) $d['signins']; $r['chats'] += (int) $d['chats']; $r['visits'] += (int) $d['visits'];
                $r['mins'] += (int) $d['secs']; $r['days']++;
                $r['last_seen'] = max($r['last_seen'], (int) $d['last_at']);
                $r['by_day'][$d['day']] = ['chats' => (int) $d['chats'], 'mins' => (int) round($d['secs'] / 60), 'visits' => (int) $d['visits']];
                if ($d['day'] >= $weekFrom) { $r['week']['days']++; $r['week']['chats'] += (int) $d['chats']; $r['week']['mins'] += (int) $d['secs']; }
            }
            $r['mins'] = (int) round($r['mins'] / 60);
            $r['week']['mins'] = (int) round($r['week']['mins'] / 60);
        }
        $rows[] = $r;
    }
    usort($rows, fn($a, $b) => [$a['group'] === 'reviewer' ? 0 : 1, -$a['last_seen']] <=> [$b['group'] === 'reviewer' ? 0 : 1, -$b['last_seen']]);
    return $rows;
}
