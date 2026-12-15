<?php
// Mental Health Professional Review Program (owner, 2026-12-15).
// Not advertised on the website: Lisa enrolls each person herself in Chirp Internal > Review program.
//   Interested -> Terms sent (email) -> Agreed (she marks it when they reply "I agree") -> In the program
//   (she clicks "Let them in": three months of free access, five emails go out on their own) -> Finished.
// During the three months the person's email counts as Free access (auth-lib chirpIsComp), so they sign up
// at /join with their own password and no card. Afterwards Chirp asks them to choose a plan (no new trial).
// Emails: 1 on the day they're let in, 2 and 3 at the end of months one and two (feedback forms 1 and 2),
// 4 seven days before the end (final form), 5 on the last day (thank you). reviewTick() sends them; it runs
// from the site watcher (alerts-lib alertsTick) and whenever the Review program screen is opened.
// Feedback forms: playchirp.com/review-feedback/?t=<private token>&f=<1-3> (noindex, not linked anywhere).
// Data: chirp-data/review-program.json. Words: review-content.php. Usage counts come from watch-lib.php.
// The private "next step" flag is only ever shown in Chirp Internal, never in emails or on the site.
declare(strict_types=1);

const REVIEW_STAGES = [
    'interested' => ['Interested', '#E6F0FF'],
    'terms' => ['Terms sent', '#FFF4C2'],
    'agreed' => ['Agreed to terms', '#F1EAFF'],
    'active' => ['In the program', '#E3F6EC'],
    'ended' => ['Finished', '#EFEDE8'],
    'left' => ['Left or removed', '#FFEDE8'],
];
const REVIEW_SEND_HOUR = 9;   // scheduled emails go out from 9 a.m. Pacific on their day
const REVIEW_LATE_DAYS = 3;   // a scheduled email more than this many days late is skipped, not sent

function reviewContent(): array { static $c = null; return $c ??= (require __DIR__ . '/review-content.php'); }
function reviewFile(): string { return chirpDataDir() . '/review-program.json'; }
function reviewTz(): DateTimeZone { return new DateTimeZone('America/Los_Angeles'); }
function reviewToday(): string { return (new DateTime('now', reviewTz()))->format('Y-m-d'); }
function reviewBase(): string { return 'https://playchirp.com'; } // emails can be sent from the site watcher, so never trust the request's host
function reviewNiceDate(string $ymd): string { return $ymd === '' ? '' : (DateTime::createFromFormat('!Y-m-d', $ymd, reviewTz()) ?: new DateTime())->format('l, F j, Y'); }
function reviewShortDate(string $ymd): string { return $ymd === '' ? '' : (DateTime::createFromFormat('!Y-m-d', $ymd, reviewTz()) ?: new DateTime())->format('M j, Y'); }
function reviewFirst(array $p): string { $f = preg_split('/\s+/', trim((string) ($p['name'] ?? ''))) ?: ['']; return $f[0] !== '' ? $f[0] : 'there'; }

/** All people, keyed by id. */
function reviewLoad(): array
{
    $f = reviewFile();
    if (!is_file($f)) return [];
    $d = json_decode((string) file_get_contents($f), true);
    return is_array($d['people'] ?? null) ? $d['people'] : [];
}

function reviewSave(array $people): void
{
    $f = reviewFile();
    file_put_contents($f . '.tmp', json_encode(['people' => $people], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($f . '.tmp', 0600);
    rename($f . '.tmp', $f);
}

/** Calendar months later, kept to the last day of a shorter month (Jan 31 + 1 month = Feb 28). */
function reviewAddMonths(string $ymd, int $n): string
{
    [$y, $m, $d] = array_map('intval', explode('-', $ymd));
    $m += $n;
    $y += intdiv($m - 1, 12);
    $m = ($m - 1) % 12 + 1;
    $d = min($d, (int) date('t', mktime(0, 0, 0, $m, 1, $y)));
    return sprintf('%04d-%02d-%02d', $y, $m, $d);
}

/** Key dates for someone starting on $start: start, m1, m2, week (7 days before the end), end. */
function reviewDates(string $start): array
{
    $end = reviewAddMonths($start, 3);
    return ['start' => $start, 'm1' => reviewAddMonths($start, 1), 'm2' => reviewAddMonths($start, 2),
        'week' => (new DateTime($end))->modify('-7 days')->format('Y-m-d'), 'end' => $end];
}

/** The day each of the five emails is due, keyed 1-5. */
function reviewSchedule(array $p): array
{
    if (empty($p['start'])) return [];
    $d = reviewDates($p['start']);
    $out = [];
    foreach (reviewContent()['emails'] as $n => $e) if (is_int($n)) $out[$n] = $e['when'] === 'approve' ? $d['start'] : $d[$e['when']];
    return $out;
}

function reviewFindByEmail(string $email): ?array
{
    $email = strtolower(trim($email));
    foreach (reviewLoad() as $p) if (strtolower((string) $p['email']) === $email) return $p;
    return null;
}

/** True while someone is in the program (from their start day to the end of their last day, Pacific time). */
function reviewHasAccess(string $email): bool
{
    static $active = null;
    if ($active === null) {
        $active = [];
        $today = reviewToday();
        foreach (reviewLoad() as $p) {
            if (($p['stage'] ?? '') !== 'active' || empty($p['start'])) continue;
            if ($p['start'] <= $today && $today <= reviewDates($p['start'])['end']) $active[strtolower((string) $p['email'])] = true;
        }
    }
    return isset($active[strtolower(trim($email))]);
}

/** True if this email finished the program (so their first paid plan starts without a second free trial). */
function reviewWasReviewer(string $email): bool
{
    $p = reviewFindByEmail($email);
    return $p !== null && !empty($p['start']) && !reviewHasAccess($email);
}

function reviewTermsText(): string
{
    $c = reviewContent();
    $t = strtoupper($c['terms_title']) . "\n";
    foreach ($c['terms'] as $i => [$head, $body]) $t .= "\n" . ($i + 1) . '. ' . $head . "\n" . $body . "\n";
    return rtrim($t);
}

function reviewFormUrl(array $p, int $form): string
{
    return reviewBase() . '/review-feedback/?t=' . rawurlencode((string) $p['token']) . '&f=' . $form;
}

/** [subject, text] for email $n ('terms' or 1-5), filled in for this person. */
function reviewEmailText(array $p, $n): array
{
    $e = reviewContent()['emails'][$n];
    $d = !empty($p['start']) ? reviewDates($p['start']) : ['start' => '', 'end' => ''];
    $vars = ['{first}' => reviewFirst($p), '{email}' => (string) $p['email'], '{start}' => reviewNiceDate($d['start']), '{end}' => reviewNiceDate($d['end']),
        '{form}' => isset($e['form']) ? reviewFormUrl($p, (int) $e['form']) : '', '{base}' => reviewBase(), '{terms}' => $n === 'terms' ? reviewTermsText() : ''];
    return [strtr($e['subject'], $vars), strtr($e['body'], $vars)];
}

/** A simple, warm HTML version of a plain-text email: headings in capitals become bold, links are clickable. */
function reviewEmailHtml(string $subject, string $text): string
{
    $x = fn($s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    $body = '';
    foreach (preg_split('/\n{2,}/', trim($text)) as $para) {
        $lines = explode("\n", $para);
        $html = [];
        foreach ($lines as $l) {
            $s = $x($l);
            $s = preg_replace('~(https://[^\s<]+)~', '<a href="$1" style="color:#14121F;font-weight:700">$1</a>', $s);
            if (preg_match('/^[A-Z][A-Z ’\']{6,}$/u', $l)) $s = '<b style="font-size:13px;letter-spacing:.06em;color:#0B5E37">' . $s . '</b>';
            $html[] = $s;
        }
        $body .= '<p style="margin:0 0 14px">' . implode('<br>', $html) . '</p>';
    }
    return '<!doctype html><html><body style="margin:0;background:#FBF6EC"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FBF6EC"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:580px;background:#fff;border:1px solid #EFE6D4;border-radius:18px">'
        . '<tr><td style="padding:22px 26px 6px;font:800 20px/1.2 \'Segoe UI\',system-ui,sans-serif;color:#14121F">Chirp</td></tr>'
        . '<tr><td style="padding:6px 26px 14px;font:15.5px/1.45 \'Segoe UI\',system-ui,sans-serif;color:#14121F">' . $body . '</td></tr></table>'
        . '<div style="padding:14px 8px;font:12px/1.5 \'Segoe UI\',system-ui,sans-serif;color:#6E6A7A">You’re getting this because you joined the ' . $x(reviewContent()['name']) . '. Reply any time to reach Chirp Support.</div>'
        . '</td></tr></table></body></html>';
}

/** Send email $n to this person and record it. */
function reviewSend(array &$p, $n): bool
{
    require_once __DIR__ . '/alerts-lib.php';
    [$s, $t] = reviewEmailText($p, $n);
    if (!alertsMail((string) $p['email'], $s, $t, reviewEmailHtml($s, $t))) return false;
    $p['sent'][(string) $n] = time();
    $p['log'][] = [time(), 'Sent: ' . ($n === 'terms' ? 'terms email' : 'email ' . $n)];
    return true;
}

/**
 * Send scheduled emails that are due and close finished places. Safe to call often.
 * Returns how many emails went out.
 */
function reviewTick(): int
{
    $f = reviewFile();
    if (!is_file($f)) return 0;
    $lock = @fopen(chirpDataDir() . '/review.lock', 'c');
    if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) return 0;
    $people = reviewLoad();
    $now = new DateTime('now', reviewTz());
    $today = $now->format('Y-m-d');
    $hourOk = (int) $now->format('G') >= REVIEW_SEND_HOUR;
    $sent = 0; $changed = false;
    foreach ($people as $id => &$p) {
        if (($p['stage'] ?? '') !== 'active' || empty($p['start'])) continue;
        foreach (reviewSchedule($p) as $n => $due) {
            if (isset($p['sent'][(string) $n]) || isset($p['skipped'][(string) $n]) || $due > $today) continue;
            if ((new DateTime($due))->diff(new DateTime($today))->days > REVIEW_LATE_DAYS) { $p['skipped'][(string) $n] = time(); $changed = true; continue; }
            if ($n !== 1 && !$hourOk) continue;
            if (reviewSend($p, $n)) { $sent++; $changed = true; }
        }
        if ($today > reviewDates($p['start'])['end']) { $p['stage'] = 'ended'; $p['log'][] = [time(), 'Three months ended']; $changed = true; }
    }
    unset($p);
    if ($changed) reviewSave($people);
    if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    return $sent;
}

// ------------------------------------------------------------------ Chirp Internal

function reviewAdminPost(): string
{
    $people = reviewLoad();
    $do = (string) ($_POST['do'] ?? '');
    $id = (string) ($_POST['id'] ?? '');
    $clean = fn($k, $max = 200) => trim(mb_substr(strip_tags((string) ($_POST[$k] ?? '')), 0, $max));
    if ($do === 'review_add') {
        $email = strtolower($clean('email'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Please enter a valid email address.';
        foreach ($people as $p) if ($p['email'] === $email) return $email . ' is already on the list.';
        $id = bin2hex(random_bytes(5));
        $people[$id] = ['id' => $id, 'name' => $clean('name', 80), 'email' => $email, 'role' => $clean('role', 120), 'where' => $clean('where', 120),
            'note' => $clean('note', 1000), 'stage' => 'interested', 'created' => time(), 'token' => bin2hex(random_bytes(16)), 'sent' => [], 'answers' => [], 'log' => [[time(), 'Added']]];
        reviewSave($people);
        return 'Added ' . ($people[$id]['name'] ?: $email) . '. Next, send the terms.';
    }
    if ($do === 'review_test') {
        $to = $clean('to');
        $n = (string) ($_POST['n'] ?? '');
        $n = ctype_digit($n) ? (int) $n : 'terms';
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !isset(reviewContent()['emails'][$n])) return 'Enter an email address to send the test to.';
        $sample = ['name' => 'Sam Rivera', 'email' => $to, 'token' => 'sample', 'start' => reviewToday()];
        return reviewSend($sample, $n) ? "Sent a test to {$to}. It can take a minute to arrive; check spam if you don’t see it." : 'The server didn’t accept the email. Try again in a minute.';
    }
    if (!isset($people[$id])) return 'That person isn’t on the list any more.';
    $p = &$people[$id];
    $who = $p['name'] ?: $p['email'];
    $msg = '';
    switch ($do) {
        case 'review_terms':
            if (!reviewSend($p, 'terms')) return 'The server didn’t accept the email. Try again in a minute.';
            if (in_array($p['stage'], ['interested', 'terms'], true)) $p['stage'] = 'terms';
            $msg = "Sent the terms to {$who}. When they reply “I agree”, tap “They agreed”.";
            break;
        case 'review_agreed':
            $p['stage'] = 'agreed'; $p['agreed'] = reviewToday(); $p['log'][] = [time(), 'Marked as agreed to the terms'];
            $msg = "{$who} is marked as agreed. Tap “Let them in” when you’re ready.";
            break;
        case 'review_start':
            $start = (string) ($_POST['start'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = reviewToday();
            if ($start < (new DateTime('now', reviewTz()))->modify('-3 days')->format('Y-m-d')) return 'The start date can be today, a future day or up to 3 days ago.';
            $p['stage'] = 'active'; $p['start'] = $start; $p['sent'] = array_intersect_key($p['sent'] ?? [], ['terms' => 1]); $p['skipped'] = [];
            $p['log'][] = [time(), 'Let in, starting ' . $start];
            $first = $start <= reviewToday() ? reviewSend($p, 1) : false;
            $d = reviewDates($start);
            $msg = "{$who} is in, from " . reviewShortDate($start) . ' to ' . reviewShortDate($d['end']) . '. '
                . ($first ? 'The welcome email just went out. ' : ($start > reviewToday() ? 'The welcome email goes out on their start day. ' : 'The welcome email didn’t send; it will try again shortly. '))
                . 'The rest go out on their own.';
            break;
        case 'review_resend':
            $n = (int) ($_POST['n'] ?? 0);
            if ($n < 1 || $n > 5 || empty($p['start'])) return 'Pick an email to send.';
            unset($p['skipped'][(string) $n]);
            $msg = reviewSend($p, $n) ? "Sent email {$n} to {$who}." : 'The server didn’t accept the email. Try again in a minute.';
            break;
        case 'review_save':
            foreach (['name' => 80, 'role' => 120, 'where' => 120, 'note' => 1000, 'next_note' => 500] as $k => $max) if (isset($_POST[$k])) $p[$k] = $clean($k, $max);
            $p['next'] = !empty($_POST['next']);
            $msg = "Saved {$who}.";
            break;
        case 'review_leave':
            $p['stage'] = 'left'; $p['log'][] = [time(), 'Left or removed'];
            $msg = "{$who} is out of the program. Their free access and emails have stopped.";
            break;
        case 'review_back':
            $p['stage'] = !empty($p['start']) ? 'active' : 'interested'; $p['log'][] = [time(), 'Put back'];
            $msg = "{$who} is back on the list.";
            break;
        case 'review_delete':
            if (empty($_POST['sure'])) return 'Tick “Yes, I’m sure” to delete.';
            unset($people[$id]);
            reviewSave($people);
            return "Deleted {$who} and their answers.";
        default:
            return 'Unknown action.';
    }
    unset($p);
    reviewSave($people);
    return $msg;
}

/** Usage counts for someone with free access (watch-lib), or null if they haven't joined yet. */
function reviewUsage(string $email): ?array
{
    try {
        require_once __DIR__ . '/watch-lib.php';
        $st = chirpDb()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([strtolower($email)]);
        $uid = $st->fetchColumn();
        if (!$uid) return null;
        $q = watchDb()->prepare('SELECT COUNT(*) days, COALESCE(SUM(chats),0) chats, COALESCE(SUM(secs),0) secs, COALESCE(MAX(last_at),0) last FROM member_usage WHERE user_id = ?');
        $q->execute([(int) $uid]);
        $r = $q->fetch();
        return ['days' => (int) $r['days'], 'chats' => (int) $r['chats'], 'mins' => (int) round($r['secs'] / 60), 'last' => (int) $r['last']];
    } catch (Throwable $e) {
        return null;
    }
}

/** Plain-language answers for one form. */
function reviewAnswerLines(array $answers, int $form): array
{
    $out = [];
    foreach (reviewContent()['questions'] as $q) {
        if (!in_array($form, $q['forms'], true)) continue;
        $a = $answers[$q['k']] ?? null;
        if ($q['type'] === 'scale') {
            $parts = [];
            foreach ($q['rows'] as $rk => $rl) $parts[] = $rl . ': ' . (($a[$rk] ?? '') !== '' ? $a[$rk] . '/5' : '–');
            $out[] = [$q['q'], implode("\n", $parts)];
        } else {
            $out[] = [$q['q'], is_array($a) ? implode(', ', $a) : (string) ($a ?? '')];
        }
    }
    return $out;
}

function reviewAdminView(string $notice): string
{
    reviewTick();
    $people = reviewLoad();
    $c = reviewContent();
    $csrf = hubH($_SESSION['csrf'] ?? '');
    $hid = fn($do, $id = '') => '<input type="hidden" name="csrf" value="' . $csrf . '"><input type="hidden" name="do" value="' . $do . '">' . ($id !== '' ? '<input type="hidden" name="id" value="' . hubH($id) . '">' : '');
    $btn = fn($do, $id, $label, $cls = 'btn sm', $extra = '') => '<form method="post" class="rvf">' . $hid($do, $id) . $extra . '<button class="' . $cls . '">' . hubH($label) . '</button></form>';
    $count = fn($s) => count(array_filter($people, fn($p) => $p['stage'] === $s));
    $forms = 0;
    foreach ($people as $p) $forms += count($p['answers'] ?? []);

    $o = '<style>.rv .tiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:16px 0}.rv .tile{background:#fff;border:1px solid var(--hair);border-radius:16px;padding:10px 12px}.rv .tile b{display:block;font-size:24px;line-height:1.2}.rv .tile span{font-size:13px;color:var(--soft);font-weight:700}'
        . '.rv .stage{display:inline-block;padding:3px 10px;border-radius:8px;font-size:12px;font-weight:800;white-space:nowrap}.rv .rvf{display:inline-block;margin:0}.rv .acts{display:flex;gap:8px;flex-wrap:wrap;align-items:center}'
        . '.rv table{width:100%;border-collapse:collapse;font-size:14px}.rv td,.rv th{padding:6px 8px;border-bottom:1px solid var(--hair);text-align:left;vertical-align:top}.rv th{font-size:12px;color:var(--soft);text-transform:uppercase;letter-spacing:.04em}'
        . '.rv .person{line-height:1.35}.rv .person h3{margin:0}.rv .meta{font-size:14px;color:var(--soft)}.rv .private{background:#FFF8DC;border:1px dashed #C9A400;border-radius:12px;padding:10px 12px}'
        . '.rv details{border-top:1px solid var(--hair);padding-top:8px}.rv summary{cursor:pointer;font-weight:800}.rv pre{white-space:pre-wrap;font:14px/1.4 inherit;background:var(--field,#faf9f6);border-radius:12px;padding:12px;margin:8px 0}'
        . '.rv .ans dt{font-weight:700;margin-top:8px}.rv .ans dd{margin:2px 0 0;white-space:pre-wrap}.rv .addf{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.rv .addf .wide{grid-column:1/-1}'
        . '.rv .how{counter-reset:s;list-style:none;padding:0;margin:0;display:grid;gap:6px}.rv .how li{counter-increment:s;padding-left:30px;position:relative}.rv .how li:before{content:counter(s);position:absolute;left:0;top:0;width:22px;height:22px;border-radius:6px;background:#E3F6EC;color:#0B5E37;font-weight:800;text-align:center;font-size:13px;line-height:22px}'
        . '@media(max-width:720px){.rv .tiles{grid-template-columns:repeat(2,minmax(0,1fr))}.rv .addf{grid-template-columns:minmax(0,1fr)}}</style><div class="rv">';
    $o .= hubIntro('Review program', 'The ' . hubH($c['name']) . '. It isn’t on the website: you enroll each person yourself. Once you let someone in, their three months of free access and all five emails run on their own.',
        '<a class="btn ghost sm" href="/admin?view=review&amp;csv=1">⬇ Download the list (.csv)</a>');
    if ($notice !== '') $o .= '<div class="okmsg" role="status">' . hubH($notice) . '</div>';
    $o .= '<div class="tiles">'
        . '<div class="tile"><b>' . ($count('interested') + $count('terms')) . '</b><span>Waiting on terms</span></div>'
        . '<div class="tile"><b>' . $count('agreed') . '</b><span>Agreed, not let in</span></div>'
        . '<div class="tile"><b>' . $count('active') . '</b><span>In the program</span></div>'
        . '<div class="tile"><b>' . $count('ended') . '</b><span>Finished</span></div>'
        . '<div class="tile"><b>' . $forms . '</b><span>Feedback forms in</span></div></div>';

    $o .= '<details class="card"' . (!$people ? ' open' : '') . '><summary>How it works</summary><ol class="how">'
        . '<li>Someone emails support@ after seeing the post. Add them below.</li>'
        . '<li>Tap <b>Send terms</b>. They get the program terms by email and reply “I agree”.</li>'
        . '<li>Tap <b>They agreed</b>. Nothing else happens until you say so.</li>'
        . '<li>Tap <b>Let them in</b>. Their email gets free access for three months and the welcome email goes out. They sign up at playchirp.com/join with their own password, no card.</li>'
        . '<li>Emails 2 and 3 (with feedback forms) go out at the end of months one and two, email 4 (final form) a week before the end, and the thank-you on the last day. Answers show up here and in your inbox.</li>'
        . '<li>After three months Chirp asks them to choose monthly or yearly. They don’t get another free trial.</li></ol></details>';

    // Add someone
    $o .= '<h2>Add someone</h2><form method="post" class="card addf">' . $hid('review_add')
        . '<label>Name<input class="field" name="name" maxlength="80" required></label><label>Email<input class="field" type="email" name="email" maxlength="200" required></label>'
        . '<label>Their work<input class="field" name="role" maxlength="120" placeholder="e.g. LCSW, DBT therapist at …"></label><label>Where they heard<input class="field" name="where" maxlength="120" placeholder="e.g. LinkedIn post"></label>'
        . '<label class="wide">Notes<textarea class="field" name="note" rows="2" maxlength="1000"></textarea></label><div class="wide"><button class="btn">Add to the program list</button></div></form>';

    // People
    $order = array_keys(REVIEW_STAGES);
    uasort($people, fn($a, $b) => [array_search($a['stage'], $order, true), -(int) $a['created']] <=> [array_search($b['stage'], $order, true), -(int) $b['created']]);
    $o .= '<h2>People</h2>';
    if (!$people) $o .= '<p class="sub">Nobody yet. Requests from the form at playchirp.com/review-program show up here on their own. If someone emails support@ instead, add them above.</p>';
    $o .= '<div class="cards" style="grid-template-columns:minmax(0,1fr)">';
    foreach ($people as $id => $p) {
        [$sl, $sc] = REVIEW_STAGES[$p['stage']] ?? [$p['stage'], '#eee'];
        $o .= '<article class="card person"><div class="acts" style="justify-content:space-between"><div><h3>' . hubH($p['name'] ?: $p['email']) . '</h3>'
            . '<div class="meta">' . hubH($p['email']) . ($p['role'] ? ' · ' . hubH($p['role']) : '') . (!empty($p['org']) ? ' · ' . hubH($p['org']) : '') . (!empty($p['size']) ? ' · supports ' . hubH($p['size']) . ' a week' : '') . ($p['where'] ? ' · heard via ' . hubH($p['where']) : '') . (($p['source'] ?? '') === 'form' ? ' · asked on the website' : '') . '</div></div>'
            . '<span class="stage" style="background:' . $sc . '">' . hubH($sl) . '</span></div>';
        if (!empty($p['start'])) {
            $d = reviewDates($p['start']);
            $u = reviewUsage($p['email']);
            $o .= '<div class="meta"><b style="color:var(--ink)">Free access ' . hubH(reviewShortDate($d['start'])) . ' to ' . hubH(reviewShortDate($d['end'])) . '.</b> '
                . ($u === null ? 'Hasn’t signed up at playchirp.com/join yet.' : 'Used Chirp on ' . $u['days'] . ' day' . ($u['days'] === 1 ? '' : 's') . ', ' . $u['chats'] . ' chat' . ($u['chats'] === 1 ? '' : 's') . ', about ' . $u['mins'] . ' min' . ($u['last'] ? ' · last seen ' . hubH(opsDate($u['last'], 'M j')) : '') . '.')
                . '</div><table><tr><th>Email</th><th>Due</th><th>Status</th><th></th></tr>';
            foreach (reviewSchedule($p) as $n => $due) {
                $s = $p['sent'][(string) $n] ?? 0;
                $status = $s ? 'Sent ' . opsDate($s, 'M j') : (isset($p['skipped'][(string) $n]) ? 'Skipped (too late)' : ($p['stage'] === 'active' ? 'Scheduled' : '–'));
                $form = $c['emails'][$n]['form'] ?? 0;
                $got = $form && isset($p['answers'][(string) $form]) ? ' · form answered' : '';
                $o .= '<tr><td>' . hubH($c['emails'][$n]['label']) . '</td><td>' . hubH(reviewShortDate($due)) . '</td><td>' . hubH($status . $got) . '</td><td>'
                    . (in_array($p['stage'], ['active', 'ended'], true) ? $btn('review_resend', $id, $s ? 'Send again' : 'Send now', 'btn sm ghost', '<input type="hidden" name="n" value="' . $n . '">') : '') . '</td></tr>';
            }
            $o .= '</table>';
        }
        // Actions by stage
        $o .= '<div class="acts">';
        if (in_array($p['stage'], ['interested', 'terms'], true)) $o .= $btn('review_terms', $id, $p['stage'] === 'terms' ? 'Send terms again' : 'Send terms', $p['stage'] === 'terms' ? 'btn sm ghost' : 'btn sm');
        if ($p['stage'] === 'terms' || $p['stage'] === 'interested') $o .= $btn('review_agreed', $id, 'They agreed', $p['stage'] === 'terms' ? 'btn sm' : 'btn sm ghost');
        if ($p['stage'] === 'agreed') $o .= '<form method="post" class="rvf acts">' . $hid('review_start', $id) . '<label style="font-size:14px">Start<input class="field" type="date" name="start" value="' . reviewToday() . '" style="width:auto;display:inline-block;margin-left:6px"></label><button class="btn sm">Let them in</button></form>';
        if (in_array($p['stage'], ['interested', 'terms', 'agreed', 'active'], true)) $o .= $btn('review_leave', $id, 'Remove from program', 'btn sm ghost');
        if ($p['stage'] === 'left') $o .= $btn('review_back', $id, 'Put back', 'btn sm ghost');
        $o .= '</div>';
        // Feedback answers
        foreach ($p['answers'] ?? [] as $fn => $a) {
            $o .= '<details><summary>' . hubH($c['forms'][(int) $fn]['title'] ?? 'Feedback') . ' · ' . hubH(opsDate((int) $a['at'], 'M j, Y')) . '</summary><dl class="ans">';
            foreach (reviewAnswerLines($a['a'] ?? [], (int) $fn) as [$q, $ans]) $o .= '<dt>' . hubH($q) . '</dt><dd>' . hubH($ans !== '' ? $ans : '–') . '</dd>';
            $o .= '</dl></details>';
        }
        // Notes, private next step, history
        $o .= '<details><summary>Notes and next step</summary><form method="post" class="addf" style="margin-top:8px">' . $hid('review_save', $id)
            . '<label>Name<input class="field" name="name" value="' . hubH($p['name']) . '"></label><label>Their work<input class="field" name="role" value="' . hubH($p['role']) . '"></label>'
            . '<label class="wide">Notes<textarea class="field" name="note" rows="2">' . hubH($p['note']) . '</textarea></label>'
            . '<div class="wide private"><label style="font-weight:800"><input type="checkbox" name="next" value="1"' . (!empty($p['next']) ? ' checked' : '') . '> Private: good fit for the clinician app review</label>'
            . '<label style="display:block;margin-top:6px;font-size:14px">Why (only you see this)<input class="field" name="next_note" value="' . hubH($p['next_note'] ?? '') . '"></label></div>'
            . '<div class="wide"><button class="btn sm">Save</button></div></form>'
            . '<p class="meta" style="margin-top:10px">History: ' . hubH(implode(' · ', array_map(fn($l) => opsDate((int) $l[0], 'M j') . ' ' . $l[1], array_slice($p['log'] ?? [], -8)))) . '</p>'
            . '<form method="post" class="rvf">' . $hid('review_delete', $id) . '<label class="meta"><input type="checkbox" name="sure" value="1"> Yes, I’m sure</label> <button class="btn sm ghost">Delete for good</button></form></details>';
        $o .= '</article>';
    }
    $o .= '</div>';

    // The emails
    $o .= '<h2>The emails</h2><p class="sub">All from “Chirp Support” &lt;support@playchirp.com&gt;, signed “Lisa, Chirp Support”. Replies come to support@. Send yourself a test of any of them.</p><div class="cards" style="grid-template-columns:minmax(0,1fr)">';
    $sample = ['name' => 'Sam Rivera', 'email' => 'sam@example.com', 'token' => 'sample', 'start' => reviewToday()];
    foreach ($c['emails'] as $n => $e) {
        [$s, $t] = reviewEmailText($sample, $n);
        $o .= '<details class="card"><summary>' . hubH($e['label']) . '</summary><div class="meta" style="margin-top:6px">Subject: <b style="color:var(--ink)">' . hubH($s) . '</b></div><pre>' . hubH($t) . '</pre>'
            . '<form method="post" class="acts">' . $hid('review_test') . '<input type="hidden" name="n" value="' . hubH((string) $n) . '"><input class="field" type="email" name="to" required placeholder="you@example.com" style="max-width:280px"><button class="btn sm ghost">Send me a test</button></form></details>';
    }
    $o .= '</div>';
    $o .= '<p class="sub" style="margin-top:14px">Preview a feedback form as reviewers see it (nothing is saved): <a href="/review-feedback/?t=sample&amp;f=1" target="_blank" rel="noopener">month one</a> · <a href="/review-feedback/?t=sample&amp;f=2" target="_blank" rel="noopener">month two</a> · <a href="/review-feedback/?t=sample&amp;f=3" target="_blank" rel="noopener">final</a>.</p>';
    return $o . '</div>';
}

/** Rows for the CSV download and the Google Sheet tab. The private next-step flag is left out of both. */
function reviewSheetRows(): array
{
    $rows = [['Name', 'Email', 'Their work', 'Heard via', 'Works at', 'People they support a week', 'Stage', 'Added', 'Agreed to terms', 'Start', 'Month 1 ends', 'Month 2 ends', 'Final form email', 'Free access ends', 'Emails sent', 'Forms answered', 'Days used', 'Chats', 'Minutes', 'Notes']];
    foreach (reviewLoad() as $p) {
        $d = !empty($p['start']) ? reviewDates($p['start']) : array_fill_keys(['start', 'm1', 'm2', 'week', 'end'], '');
        $u = !empty($p['start']) ? reviewUsage($p['email']) : null;
        $sent = array_filter(array_keys($p['sent'] ?? []), fn($k) => $k !== 'terms');
        $rows[] = [$p['name'], $p['email'], $p['role'], $p['where'], $p['org'] ?? '', $p['size'] ?? '', REVIEW_STAGES[$p['stage']][0] ?? $p['stage'], date('Y-m-d', (int) $p['created']), $p['agreed'] ?? '',
            $d['start'], $d['m1'], $d['m2'], $d['week'], $d['end'], count($sent) . ' of 5', count($p['answers'] ?? []) . ' of 3', $u['days'] ?? '', $u['chats'] ?? '', $u['mins'] ?? '', $p['note']];
    }
    return $rows;
}

function reviewCsv(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="chirp-review-program-' . reviewToday() . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // so Excel reads the curly quotes and accents correctly
    foreach (reviewSheetRows() as $r) fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r));
    exit;
}

// ------------------------------------------------------------------ public feedback form

function reviewFormPage(): never
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    $c = reviewContent();
    $x = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $token = (string) ($_GET['t'] ?? '');
    $form = (int) ($_GET['f'] ?? 0);
    $preview = $token === 'sample';
    $people = $preview ? [] : reviewLoad();
    $pid = null;
    if (!$preview && preg_match('/^[a-f0-9]{32}$/', $token)) foreach ($people as $id => $p) if (hash_equals((string) $p['token'], $token)) { $pid = $id; break; }
    $page = function (string $title, string $inner) use ($x): never {
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . $x($title) . ' · Chirp</title><link rel="icon" href="/chirp-icon-v3.ico"><style>'
            . '*{box-sizing:border-box}body{margin:0;background:#FBF6EC;color:#14121F;font:16px/1.4 Figtree,"Segoe UI",system-ui,sans-serif}main{max-width:620px;margin:0 auto;padding:18px 16px 48px}'
            . '.top{display:flex;align-items:center;gap:8px;font-weight:800;font-size:22px;color:#14121F;text-decoration:none;margin-bottom:14px}h1{font-size:28px;line-height:1.2;margin:0 0 6px}.lead{margin:0 0 16px;color:#3D3A48}'
            . '.card{background:#fff;border:1px solid #EFE6D4;border-radius:20px;padding:18px;margin-bottom:12px}.q{font-weight:700;margin:0 0 10px;line-height:1.3}fieldset{border:0;margin:0;padding:0}legend{padding:0}'
            . '.opt{display:flex;gap:10px;align-items:flex-start;padding:7px 0;line-height:1.3}.opt input{margin-top:3px;width:18px;height:18px;flex:none}'
            . 'textarea,input[type=text]{display:block;width:100%;font:inherit;padding:11px 13px;border:2px solid #14121F;border-radius:12px;background:#fff}textarea{resize:vertical;min-height:90px}'
            . '.scale{display:grid;gap:10px}.srow{display:grid;gap:6px}.dots{display:flex;gap:6px;flex-wrap:wrap}.dots label{position:relative}.dots input{position:absolute;opacity:0}.dots span{display:inline-flex;align-items:center;justify-content:center;min-width:40px;height:40px;border:2px solid #14121F;border-radius:10px;font-weight:800;cursor:pointer;background:#fff}'
            . '.dots input:checked+span{background:#0B5E37;border-color:#0B5E37;color:#fff}.dots input:focus-visible+span{outline:3px solid #FFCD05;outline-offset:2px}'
            . '.btn{display:inline-block;background:#FFCD05;color:#14121F;font-weight:800;border:0;border-radius:12px;padding:13px 26px;font-size:16px;cursor:pointer;text-decoration:none}.small{font-size:14px;color:#625F6E}.note{background:#E3F6EC;border-radius:14px;padding:12px 14px;margin-bottom:12px}</style></head><body><main>'
            . '<a class="top" href="/"><img src="/mascot-128.png" width="34" height="34" alt="">Chirp</a>' . $inner . '</main></body></html>';
        exit;
    };
    if (!isset($c['forms'][$form]) || (!$preview && $pid === null)) {
        http_response_code(404);
        $page('Link not found', '<div class="card"><h1>This link isn’t working</h1><p>Please use the link in your most recent email from Chirp Support, or reply to that email and we’ll send a fresh one.</p></div>');
    }
    $p = $pid !== null ? $people[$pid] : ['name' => 'Sam', 'answers' => []];
    $meta = $c['forms'][$form];
    $qs = array_values(array_filter($c['questions'], fn($q) => in_array($form, $q['forms'], true)));
    $err = '';
    $prev = (array) ($p['answers'][(string) $form]['a'] ?? []);
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        if (chirpThrottle('reviewform', 6)) $err = 'Too many tries. Please wait a minute and try again.';
        else {
            $a = [];
            foreach ($qs as $q) {
                $v = $_POST[$q['k']] ?? null;
                if ($q['type'] === 'checks') $a[$q['k']] = array_values(array_intersect($q['opts'], array_map('strval', (array) $v)));
                elseif ($q['type'] === 'scale') { $a[$q['k']] = []; foreach ($q['rows'] as $rk => $_) { $s = (string) (($v[$rk] ?? '') ?: ''); $a[$q['k']][$rk] = preg_match('/^[1-5]$/', $s) ? (int) $s : ''; } }
                elseif ($q['type'] === 'nps') { $s = (string) ($v ?? ''); $a[$q['k']] = preg_match('/^(10|[0-9])$/', $s) ? (int) $s : ''; }
                elseif ($q['type'] === 'choice') $a[$q['k']] = in_array((string) $v, $q['opts'], true) ? (string) $v : '';
                else $a[$q['k']] = trim(mb_substr(strip_tags((string) $v), 0, $q['type'] === 'line' ? 300 : 4000));
            }
            $filled = count(array_filter($a, fn($v) => is_array($v) ? array_filter($v, fn($y) => $y !== '') : $v !== ''));
            if ($filled < 3) $err = 'Please answer a few of the questions before sending.';
            elseif ($preview) $page('Preview', '<div class="card"><h1>Preview only</h1><p>This was a preview, so nothing was saved or sent. Reviewers see a thank-you message here.</p></div>');
            else {
                $people = reviewLoad();
                if (isset($people[$pid])) {
                    $again = isset($people[$pid]['answers'][(string) $form]);
                    $people[$pid]['answers'][(string) $form] = ['at' => time(), 'a' => $a];
                    $people[$pid]['log'][] = [time(), ($again ? 'Updated ' : 'Answered ') . strtolower($meta['title'])];
                    reviewSave($people);
                    require_once __DIR__ . '/alerts-lib.php';
                    $txt = ($people[$pid]['name'] ?: $people[$pid]['email']) . ' (' . $people[$pid]['email'] . ') ' . ($again ? 'updated' : 'sent') . ' their ' . strtolower($meta['title']) . ".\n\n";
                    foreach (reviewAnswerLines($a, $form) as [$q, $ans]) $txt .= $q . "\n" . ($ans !== '' ? $ans : '–') . "\n\n";
                    alertsMail('support@playchirp.com', 'Review program: ' . strtolower($meta['title']) . ' from ' . ($people[$pid]['name'] ?: $people[$pid]['email']), $txt . 'See everyone’s answers in Chirp Internal: ' . reviewBase() . '/admin?view=review');
                }
                $page('Thank you', '<div class="card"><h1>Thank you, ' . $x(reviewFirst($p)) . '</h1><p>We’ve got your answers. Every one of them helps make Chirp better for the people who need it.</p><p class="small">If you think of anything else, just reply to any email from Chirp Support.</p></div>');
            }
            $prev = $a;
        }
    }
    $o = '<h1>' . $x($meta['title']) . '</h1><p class="lead">' . $x($c['name']) . ' · ' . $x($meta['intro']) . '</p>';
    if ($preview) $o .= '<p class="note small">Preview: this is what reviewers see. Nothing you enter here is saved.</p>';
    if ($prev && !$err) $o .= '<p class="note small">You’ve already sent this form. Change anything below and send it again to update your answers.</p>';
    if ($err) $o .= '<p class="note" role="alert" style="background:#FFEDE8"><b>' . $x($err) . '</b></p>';
    $o .= '<form method="post" action="?t=' . $x(rawurlencode($token)) . '&amp;f=' . $form . '">';
    foreach ($qs as $i => $q) {
        $k = $q['k']; $v = $prev[$k] ?? null; $id = 'q' . $i;
        $o .= '<div class="card">';
        switch ($q['type']) {
            case 'choice':
            case 'checks':
                $multi = $q['type'] === 'checks';
                $o .= '<fieldset><legend class="q">' . $x($q['q']) . '</legend>';
                foreach ($q['opts'] as $j => $opt) {
                    $on = $multi ? in_array($opt, (array) $v, true) : $v === $opt;
                    $o .= '<label class="opt"><input type="' . ($multi ? 'checkbox' : 'radio') . '" name="' . $k . ($multi ? '[]' : '') . '" value="' . $x($opt) . '"' . ($on ? ' checked' : '') . '><span>' . $x($opt) . '</span></label>';
                }
                $o .= '</fieldset>';
                break;
            case 'scale':
                $o .= '<p class="q">' . $x($q['q']) . '</p><div class="scale">';
                foreach ($q['rows'] as $rk => $rl) {
                    $o .= '<fieldset class="srow"><legend>' . $x($rl) . '</legend><div class="dots">';
                    for ($n = 1; $n <= 5; $n++) $o .= '<label><input type="radio" name="' . $k . '[' . $rk . ']" value="' . $n . '"' . ((int) (($v[$rk] ?? 0) ?: 0) === $n ? ' checked' : '') . ' aria-label="' . $n . ' of 5"><span>' . $n . '</span></label>';
                    $o .= '</div></fieldset>';
                }
                $o .= '</div>';
                break;
            case 'nps':
                $o .= '<fieldset><legend class="q">' . $x($q['q']) . '</legend><div class="dots">';
                for ($n = 0; $n <= 10; $n++) $o .= '<label><input type="radio" name="' . $k . '" value="' . $n . '"' . ($v !== null && $v !== '' && (int) $v === $n ? ' checked' : '') . '><span>' . $n . '</span></label>';
                $o .= '</div></fieldset>';
                break;
            case 'line':
                $o .= '<label class="q" for="' . $id . '">' . $x($q['q']) . '</label><input type="text" id="' . $id . '" name="' . $k . '" maxlength="300" value="' . $x((string) $v) . '">';
                break;
            default:
                $o .= '<label class="q" for="' . $id . '">' . $x($q['q']) . (!empty($q['optional']) ? ' <span class="small">(optional)</span>' : '') . '</label><textarea id="' . $id . '" name="' . $k . '" maxlength="4000">' . $x((string) $v) . '</textarea>';
        }
        $o .= '</div>';
    }
    $o .= '<p class="small">Please don’t include anything that could identify a client or another person.</p><button class="btn">Send my feedback</button></form>';
    $page($meta['title'], $o);
}

// ------------------------------------------------------------------ public request form (playchirp.com/review-program)

const REVIEW_ROLES = ['Therapist or counselor', 'Social worker', 'Psychologist', 'Psychiatrist or psychiatric nurse', 'School counselor', 'Peer support specialist', 'Case manager', 'Student or intern', 'Other helping role'];
const REVIEW_SIZES = ['1 to 10', '11 to 25', '26 to 50', 'More than 50', 'I don’t work directly with people right now'];

/**
 * Handles a request to join from the public page. Returns ['state' => 'form'|'sent'|'error', 'msg' => ..., 'v' => values].
 * A request only adds the person as "Interested" in Chirp Internal and tells support@; nobody gets access from it.
 */
function reviewApplyHandle(): array
{
    $v = ['name' => '', 'email' => '', 'org' => '', 'role' => '', 'size' => ''];
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return ['state' => 'form', 'msg' => '', 'v' => $v];
    $clean = fn($k, $max = 120) => trim(mb_substr(preg_replace('/\s+/u', ' ', strip_tags((string) ($_POST[$k] ?? ''))) ?? '', 0, $max));
    foreach (array_keys($v) as $k) $v[$k] = $clean($k);
    $v['email'] = strtolower($v['email']);
    if (trim((string) ($_POST['website'] ?? '')) !== '') return ['state' => 'sent', 'msg' => '', 'v' => $v]; // bots fill the hidden field
    require_once __DIR__ . '/metrics-lib.php';
    if (function_exists('chirpThrottle') && chirpThrottle('reviewapply', 4)) return ['state' => 'error', 'msg' => 'Too many tries. Please wait a minute and try again.', 'v' => $v];
    if ($v['name'] === '' || $v['org'] === '') return ['state' => 'error', 'msg' => 'Please fill in your name and where you work.', 'v' => $v];
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) return ['state' => 'error', 'msg' => 'Please check your email address.', 'v' => $v];
    if (!in_array($v['role'], REVIEW_ROLES, true)) return ['state' => 'error', 'msg' => 'Please choose your role.', 'v' => $v];
    if (!in_array($v['size'], REVIEW_SIZES, true)) return ['state' => 'error', 'msg' => 'Please choose how many people you support.', 'v' => $v];
    if (is_file(__DIR__ . '/pitch-lib.php')) {
        require_once __DIR__ . '/pitch-lib.php';
        if (($why = pitchCheck($v['name'] . "\n" . $v['org'], $v['email'], false, true)) !== '') {
            pitchLog('Review program form', $v['name'], $v['email'], $why, $v['org'], ['role' => $v['role']]);
            return ['state' => 'sent', 'msg' => '', 'v' => $v];
        }
    }
    $people = reviewLoad();
    $dupe = false;
    foreach ($people as $p) if ($p['email'] === $v['email']) { $dupe = true; break; }
    if (!$dupe) {
        $id = bin2hex(random_bytes(5));
        $people[$id] = ['id' => $id, 'name' => $v['name'], 'email' => $v['email'], 'role' => $v['role'], 'where' => '', 'org' => $v['org'], 'size' => $v['size'], 'source' => 'form',
            'note' => '', 'stage' => 'interested', 'created' => time(), 'token' => bin2hex(random_bytes(16)), 'sent' => [], 'answers' => [], 'log' => [[time(), 'Asked to join on the website']]];
        reviewSave($people);
    }
    require_once __DIR__ . '/alerts-lib.php';
    alertsMail('support@playchirp.com', 'Review program request: ' . $v['name'] . ($dupe ? ' (asked again)' : ''),
        $v['name'] . ' asked to join the Mental Health Professional Review Program' . ($dupe ? ' again (they were already on your list)' : '') . ".\n\n"
        . "Email: {$v['email']}\nWorks at: {$v['org']}\nRole: {$v['role']}\nPeople they support in a typical week: {$v['size']}\n\n"
        . 'Nobody gets in until you say so. To send the terms, open Chirp Internal > Review program: ' . reviewBase() . '/admin?view=review');
    return ['state' => 'sent', 'msg' => '', 'v' => $v];
}

/** The request form (or thank-you) for the public page. */
function reviewApplyHtml(array $r): string
{
    $x = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    if ($r['state'] === 'sent') {
        $first = reviewFirst(['name' => $r['v']['name']]);
        return '<section class="card ask" id="join" role="status"><h2>Thank you' . ($first !== 'there' ? ', ' . $x($first) : '') . '</h2><p>We’ve got your request. If there’s a place for you in the program, we’ll email you the terms and all the details you need.</p><p class="small" style="margin:0">Have a question in the meantime? Email us anytime at support@playchirp.com and we’ll help.</p></section>';
    }
    $v = $r['v'];
    $opts = function (array $list, string $cur, string $ph) use ($x): string {
        $o = '<option value="">' . $x($ph) . '</option>';
        foreach ($list as $l) $o .= '<option' . ($l === $cur ? ' selected' : '') . '>' . $x($l) . '</option>';
        return $o;
    };
    return '<section class="card ask" id="join"><h2>Ask to join</h2><p class="small">Just five quick questions about you and the work you do. It takes about a minute.</p>'
        . ($r['state'] === 'error' ? '<p class="err" role="alert">' . $x($r['msg']) . '</p>' : '')
        . '<form method="post" action="/review-program/#join" class="f">'
        . '<label>Your name<input type="text" name="name" required maxlength="80" autocomplete="name" value="' . $x($v['name']) . '"></label>'
        . '<label>Email<input type="email" name="email" required maxlength="120" autocomplete="email" value="' . $x($v['email']) . '"></label>'
        . '<label>Where you work<input type="text" name="org" required maxlength="120" autocomplete="organization" placeholder="Clinic, practice, school or agency" value="' . $x($v['org']) . '"></label>'
        . '<label>Your role<select name="role" required>' . $opts(REVIEW_ROLES, $v['role'], 'Choose one') . '</select></label>'
        . '<label>How many people do you support each week?<select name="size" required>' . $opts(REVIEW_SIZES, $v['size'], 'Choose one') . '</select></label>'
        . '<label class="hp" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>'
        . '<button class="btn" type="submit">Send my request</button></form></section>';
}
