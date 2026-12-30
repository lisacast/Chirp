<?php
// Daily inspiration email (owner, 2026-12-30): anyone 13+ can sign up on the website, no account needed.
//  - Sign-up form: src/components/DailySignup.tsx on the main pages, and playchirp.com/daily/.
//  - Double opt-in: nobody gets the daily email until they tap the link in a confirmation email.
//  - One short email a day from 7 AM Pacific: a thought, a small practice and one free article.
//    Text only (no pictures, no attachments, no tracking) so it reads well aloud and at any text size.
//  - Every email has a one-tap stop link, and mail apps can show their own Unsubscribe button. Stopping deletes the address.
// It costs nothing: emails go out through the hosting plan's own mail. SiteGround allows 400 emails an hour
// for the whole site, so this sends at most DAILY_PER_RUN per 10-minute run and DAILY_PER_HOUR an hour,
// which leaves room for password resets, receipts and support replies.
// dailyTick() is called from alertsTick() (alerts-lib.php): by the hosting plan's scheduled job
// (daily-cron.php), by the site watcher, or after visits. Words: daily-notes.php.
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';

const DAILY_START_HOUR = 7;    // Pacific
const DAILY_END_HOUR = 20;     // nothing goes out after 8 PM Pacific
const DAILY_PER_RUN = 50;
const DAILY_PER_HOUR = 300;
const DAILY_COMFORT = 1000;    // list size that still arrives in the morning (about 3.5 hours of sending)
const DAILY_PENDING_DAYS = 7;  // unconfirmed sign-ups are deleted after this
const DAILY_BASE = 'https://playchirp.com'; // emails can be sent by the scheduled job, so never use the request's host
const DAILY_ADDRESS = 'Chirp, 8282 Calvine Road #1080, Sacramento, CA 95828'; // U.S. law requires a postal address in this kind of email

function dailyDb(): PDO
{
    static $db = null;
    if ($db) return $db;
    $f = chirpDataDir() . '/daily.sqlite';
    $db = new PDO('sqlite:' . $f, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('CREATE TABLE IF NOT EXISTS subs (
        id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE, token TEXT NOT NULL UNIQUE, status TEXT NOT NULL DEFAULT "pending",
        source TEXT NOT NULL DEFAULT "", created_at INTEGER NOT NULL, confirmed_at INTEGER NOT NULL DEFAULT 0,
        asked_at INTEGER NOT NULL DEFAULT 0, asks INTEGER NOT NULL DEFAULT 0, last_day TEXT NOT NULL DEFAULT "", sent INTEGER NOT NULL DEFAULT 0)');
    $db->exec('CREATE TABLE IF NOT EXISTS hours (hour TEXT PRIMARY KEY, n INTEGER NOT NULL DEFAULT 0)');
    @chmod($f, 0600);
    return $db;
}

function dailyNow(): DateTime { return new DateTime('now', new DateTimeZone('America/Los_Angeles')); }
function dailyToday(): string { return dailyNow()->format('Y-m-d'); }
function dailyX($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

// ------------------------------------------------------------------ settings and words

function dailyStateFile(): string { return chirpDataDir() . '/daily-settings.json'; }
/** ['paused' => bool, 'edits' => ['2027-01-05' => [title, thought, practice]]] */
function dailyState(): array
{
    $s = is_file(dailyStateFile()) ? json_decode((string) file_get_contents(dailyStateFile()), true) : null;
    return (is_array($s) ? $s : []) + ['paused' => false, 'edits' => []];
}
function dailySaveState(array $s): void
{
    foreach (array_keys($s['edits']) as $d) if ($d < dailyToday()) unset($s['edits'][$d]);
    file_put_contents(dailyStateFile(), json_encode($s, JSON_UNESCAPED_UNICODE), LOCK_EX);
    @chmod(dailyStateFile(), 0600);
}

/** The note for a day: title, thought, practice, link, link_text, edited. */
function dailyNote(string $ymd): array
{
    static $notes = null;
    $notes ??= require __DIR__ . '/daily-notes.php';
    $utc = new DateTimeZone('UTC');
    $n = (int) (new DateTime('2026-12-31', $utc))->diff(new DateTime($ymd, $utc))->format('%r%a');
    $c = count($notes);
    [$title, $thought, $practice, $slug, $lt] = $notes[(($n % $c) + $c) % $c];
    $edit = dailyState()['edits'][$ymd] ?? null;
    if ($edit) [$title, $thought, $practice] = $edit;
    return ['title' => $title, 'thought' => $thought, 'practice' => $practice, 'link' => DAILY_BASE . '/learn/' . $slug . '/', 'link_text' => $lt, 'edited' => (bool) $edit];
}

// ------------------------------------------------------------------ emails

function dailyStopUrl(string $token): string { return DAILY_BASE . '/daily/?stop=' . $token; }

/**
 * Wrap the body of an email. Accessible on purpose: a page language and title, real headings, 17px text,
 * strong contrast, underlined links that make sense on their own, and no pictures.
 */
function dailyWrap(string $title, string $preview, string $inner, string $foot): string
{
    return '<!doctype html><html lang="en" dir="ltr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light dark"><title>' . dailyX($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#ffffff;color:#14121F;font-family:\'Segoe UI\',Helvetica,Arial,sans-serif">'
        . '<div aria-hidden="true" style="display:none;max-height:0;overflow:hidden">' . dailyX($preview) . '</div>'
        . '<div role="article" aria-label="' . dailyX($title) . '" lang="en" style="max-width:560px;margin:0 auto;padding:24px 20px">'
        . '<p style="margin:0 0 18px;font-size:18px;font-weight:800">Chirp</p>' . $inner
        . '<div style="margin:28px 0 0;padding:16px 0 0;border-top:1px solid #D8D4CA;font-size:15px;line-height:1.5;color:#4A4657">' . $foot . '</div></div></body></html>';
}

function dailyP(string $html): string { return '<p style="margin:0 0 16px;font-size:17px;line-height:1.5">' . $html . '</p>'; }
function dailyA(string $url, string $text, string $style = ''): string { return '<a href="' . dailyX($url) . '" style="color:#1A4FA3;text-decoration:underline;' . $style . '">' . dailyX($text) . '</a>'; }

/** [subject, text, html] for one day's email. */
function dailyBuild(string $ymd, string $token): array
{
    $n = dailyNote($ymd);
    $stop = dailyStopUrl($token);
    $crisis = 'Chirp is an educational skills app, not therapy or a crisis service. If you’re in crisis, call or text 988, or call 911 in an emergency.';
    $text = "{$n['title']}\n\n{$n['thought']}\n\nTRY THIS TODAY\n{$n['practice']}\n\nWANT TO READ MORE?\n{$n['link_text']}: {$n['link']}\n\nTake care,\nChirp\n\n"
        . "----\nYou’re getting this because you signed up for daily inspiration from Chirp.\nStop these emails: {$stop}\n\n{$crisis}\n\n" . DAILY_ADDRESS . "\n";
    $h2 = 'margin:0 0 6px;font-size:19px;line-height:1.3;font-weight:800;color:#14121F';
    $html = dailyWrap($n['title'], $n['thought'],
        '<h1 style="margin:0 0 12px;font-size:26px;line-height:1.25;font-weight:800">' . dailyX($n['title']) . '</h1>' . dailyP(dailyX($n['thought']))
        . '<div style="margin:22px 0;padding:16px 18px;background:#E6F7EE;border-radius:14px;color:#14121F"><h2 style="' . $h2 . '">Try this today</h2><p style="margin:0;font-size:17px;line-height:1.5">' . dailyX($n['practice']) . '</p></div>'
        . '<h2 style="margin:0 0 6px;font-size:19px;line-height:1.3;font-weight:800">Want to read more?</h2>' . dailyP(dailyA($n['link'], $n['link_text']))
        . dailyP('Take care,<br>Chirp'),
        '<p style="margin:0 0 10px">You’re getting this because you signed up for daily inspiration from Chirp. ' . dailyA($stop, 'Stop these emails') . '.</p>'
        . '<p style="margin:0 0 10px">' . dailyX($crisis) . '</p><p style="margin:0">' . str_replace('Road #1080, ', 'Road #1080<br>', dailyX(DAILY_ADDRESS)) . '</p>');
    return [$n['title'], $text, $html];
}

/** [subject, text, html] for the "please confirm" email. */
function dailyConfirmBuild(string $token): array
{
    $u = DAILY_BASE . '/daily/?yes=' . $token;
    $why = 'If you didn’t ask for this, you can ignore this email. Nothing else will be sent, and your address will be deleted within ' . DAILY_PENDING_DAYS . ' days.';
    $s = 'Please confirm your daily inspiration from Chirp';
    $lead = 'You asked for a short email from Chirp each morning, with a bit of inspiration and one small thing to practice. Please confirm that this is your email address.';
    $text = "One quick step\n\n{$lead}\n\nConfirm and start my daily email: {$u}\n\n{$why}\n\nChirp Support\n\n----\n" . DAILY_ADDRESS . "\n";
    $html = dailyWrap($s, 'Tap the link to start your daily email.', '<h1 style="margin:0 0 12px;font-size:26px;line-height:1.25;font-weight:800">One quick step</h1>' . dailyP(dailyX($lead))
        . '<p style="margin:0 0 20px"><a href="' . dailyX($u) . '" style="display:inline-block;background:#14121F;color:#ffffff;font-size:17px;font-weight:800;text-decoration:underline;border-radius:12px;padding:14px 22px">Confirm and start my daily email</a></p>'
        . dailyP(dailyX($why)) . dailyP('Chirp Support'), '<p style="margin:0">' . str_replace('Road #1080, ', 'Road #1080<br>', dailyX(DAILY_ADDRESS)) . '</p>');
    return [$s, $text, $html];
}

/** Send one email from Chirp Support. With $stop, mail apps can show their own Unsubscribe button. */
function dailyMail(string $to, array $mail, string $stop = ''): bool
{
    [$subject, $text, $html] = $mail;
    $b = 'chirp-' . bin2hex(random_bytes(8));
    $headers = "From: Chirp Support <support@playchirp.com>\r\nReply-To: support@playchirp.com\r\nMIME-Version: 1.0\r\n"
        . ($stop !== '' ? "List-ID: Chirp daily inspiration <daily.playchirp.com>\r\nList-Unsubscribe: <{$stop}>\r\nList-Unsubscribe-Post: List-Unsubscribe=One-Click\r\n" : '')
        . 'Content-Type: multipart/alternative; boundary="' . $b . '"';
    $body = "--$b\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
        . "--$b\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$b--";
    if (getenv('CHIRP_MAIL_LOG')) { // local tests only: write the email to a file instead of sending it
        file_put_contents((string) getenv('CHIRP_MAIL_LOG'), json_encode(['to' => $to, 'subject' => $subject, 'text' => $text, 'html' => $html, 'headers' => $headers]) . "\n", FILE_APPEND);
        return true;
    }
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers, '-f support@playchirp.com');
}

function dailyHourKey(): string { return dailyNow()->format('Y-m-d H'); }
function dailyHourCount(): int { $q = dailyDb()->prepare('SELECT n FROM hours WHERE hour = ?'); $q->execute([dailyHourKey()]); return (int) $q->fetchColumn(); }
function dailyHourAdd(): void { dailyDb()->prepare('INSERT INTO hours (hour, n) VALUES (?, 1) ON CONFLICT(hour) DO UPDATE SET n = n + 1')->execute([dailyHourKey()]); }

/** Send today's note to one confirmed person, once. Claims the day first, so two runs can never send it twice. */
function dailySendTo(array $s): bool
{
    $today = dailyToday();
    $q = dailyDb()->prepare('UPDATE subs SET last_day = ? WHERE id = ? AND status = "on" AND last_day <> ?');
    $q->execute([$today, $s['id'], $today]);
    if ($q->rowCount() !== 1) return false;
    if (!dailyMail($s['email'], dailyBuild($today, $s['token']), dailyStopUrl($s['token']))) {
        dailyDb()->prepare('UPDATE subs SET last_day = ? WHERE id = ?')->execute([$s['last_day'], $s['id']]);
        return false;
    }
    dailyDb()->prepare('UPDATE subs SET sent = sent + 1 WHERE id = ?')->execute([$s['id']]);
    dailyHourAdd();
    return true;
}

/** Send the next batch if it's time. Safe to call often. Returns how many emails went out. */
function dailyTick(): int
{
    if (!is_file(chirpDataDir() . '/daily.sqlite')) return 0;
    $db = dailyDb();
    $db->prepare('DELETE FROM subs WHERE status = "pending" AND asked_at < ?')->execute([time() - DAILY_PENDING_DAYS * 86400]);
    $db->prepare('DELETE FROM hours WHERE hour < ?')->execute([dailyNow()->modify('-14 days')->format('Y-m-d H')]);
    $h = (int) dailyNow()->format('G');
    if (dailyState()['paused'] || $h < DAILY_START_HOUR || $h >= DAILY_END_HOUR) return 0;
    $room = min(DAILY_PER_RUN, DAILY_PER_HOUR - dailyHourCount());
    if ($room < 1) return 0;
    @set_time_limit(240);
    ignore_user_abort(true);
    $q = $db->prepare('SELECT * FROM subs WHERE status = "on" AND last_day <> ? ORDER BY id LIMIT ' . (int) $room);
    $q->execute([dailyToday()]);
    $sent = 0; $fails = 0;
    foreach ($q->fetchAll() as $s) {
        if (dailySendTo($s)) { $sent++; $fails = 0; }
        elseif (++$fails >= 3) break; // the mail server is saying no: stop and try again next run
    }
    if ($sent) chirpCount(['daily_sent' => $sent]);
    return $sent;
}

// ------------------------------------------------------------------ sign up, confirm, stop

/** Start a sign-up. Returns [ok, message]. The answer never says whether an address is already on the list. */
function dailyJoin(string $email, bool $age, string $source): array
{
    $ok = [true, 'Almost there. We’ve sent an email with a link to tap, so please check your inbox (and your spam folder). Your daily emails start once you confirm.'];
    $email = strtolower(trim($email));
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) return [false, 'That email address doesn’t look right. Please check it and try again.'];
    if (!$age) return [false, 'Please tick the box to confirm that you’re 13 or older.'];
    if (chirpThrottle('daily', 5)) return [false, 'Too many tries. Please wait a minute and try again.'];
    $dom = substr((string) strrchr($email, '@'), 1);
    if (!getenv('CHIRP_MAIL_LOG') && function_exists('checkdnsrr') && !checkdnsrr($dom . '.', 'MX') && !checkdnsrr($dom . '.', 'A')) return [false, 'We couldn’t find “' . $dom . '”. Please check the spelling after the @ sign.'];
    $source = preg_match('/^[a-z0-9-]{1,40}$/', $source) ? $source : '';
    $db = dailyDb();
    $db->prepare('INSERT OR IGNORE INTO subs (email, token, source, created_at) VALUES (?, ?, ?, ?)')->execute([$email, bin2hex(random_bytes(20)), $source, time()]);
    $q = $db->prepare('SELECT * FROM subs WHERE email = ?');
    $q->execute([$email]);
    $s = $q->fetch();
    if ($s['status'] === 'on') return $ok;
    // At most one confirmation email every 5 minutes and four in total, so nobody can flood someone else's inbox.
    if ((int) $s['asked_at'] > time() - 300 || (int) $s['asks'] >= 4) return $ok;
    if (dailyHourCount() >= DAILY_PER_HOUR + 40) return [false, 'We’re getting a lot of sign-ups right now. Please try again in an hour.'];
    if (!dailyMail($email, dailyConfirmBuild($s['token']))) return [false, 'Something went wrong on our side. Please try again in a few minutes.'];
    dailyHourAdd();
    $db->prepare('UPDATE subs SET asked_at = ?, asks = asks + 1 WHERE id = ?')->execute([time(), $s['id']]);
    chirpCount(['daily_ask' => 1]);
    return $ok;
}

function dailyByToken(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{40}$/', $token)) return null;
    $q = dailyDb()->prepare('SELECT * FROM subs WHERE token = ?');
    $q->execute([$token]);
    return $q->fetch() ?: null;
}

/** Confirm a sign-up and send the first note right away. Returns 'new', 'already' or 'gone'. */
function dailyConfirm(string $token): string
{
    $s = dailyByToken($token);
    if (!$s) return 'gone';
    $q = dailyDb()->prepare('UPDATE subs SET status = "on", confirmed_at = ? WHERE id = ? AND status = "pending"');
    $q->execute([time(), $s['id']]);
    if ($q->rowCount() !== 1) return 'already';
    chirpCount(['daily_join' => 1]);
    if (!dailyState()['paused']) dailySendTo(['status' => 'on'] + $s);
    return 'new';
}

/** Stop the emails and delete the address. */
function dailyStop(string $token): void
{
    if (!dailyByToken($token)) return;
    dailyDb()->prepare('DELETE FROM subs WHERE token = ?')->execute([$token]);
    chirpCount(['daily_stop' => 1]);
}

// ------------------------------------------------------------------ Chirp Internal

function dailyCounts(): array
{
    $c = ['on' => 0, 'pending' => 0];
    foreach (dailyDb()->query('SELECT status, COUNT(*) n FROM subs GROUP BY status') as $r) $c[$r['status']] = (int) $r['n'];
    $q = dailyDb()->prepare('SELECT COUNT(*) FROM subs WHERE status = "on" AND last_day = ?');
    $q->execute([dailyToday()]);
    return $c + ['today' => (int) $q->fetchColumn()];
}

function dailyCsv(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="chirp-daily-inspiration-list.csv"');
    $f = fopen('php://output', 'w');
    fputcsv($f, ['Email', 'Status', 'Signed up', 'Confirmed', 'Page', 'Emails sent'], ',', '"', '');
    foreach (dailyDb()->query('SELECT * FROM subs ORDER BY id') as $s) {
        $safe = preg_match('/^[=+\-@]/', $s['email']) ? "'" . $s['email'] : $s['email']; // never let a spreadsheet run it as a formula
        fputcsv($f, [$safe, $s['status'] === 'on' ? 'Getting the emails' : 'Hasn’t confirmed', opsDate((int) $s['created_at'], 'Y-m-d'), opsDate((int) $s['confirmed_at'], 'Y-m-d'), $s['source'], $s['sent']], ',', '"', '');
    }
    exit;
}

function dailyAdminPost(): string
{
    $do = (string) ($_POST['do'] ?? '');
    $s = dailyState();
    $day = (string) ($_POST['day'] ?? '');
    if ($do === 'daily_pause') { $s['paused'] = !$s['paused']; dailySaveState($s); return $s['paused'] ? 'Paused. Nobody gets the daily email until you turn it back on.' : 'The daily email is on again.'; }
    if ($do === 'daily_test') {
        $to = trim((string) ($_POST['to'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{4}-\d\d-\d\d$/', $day)) return 'Enter an email address to send the test to.';
        return dailyMail($to, dailyBuild($day, 'sample')) ? "Sent a test to {$to}. It can take a minute to arrive; check spam if you don’t see it." : 'The server didn’t accept the email. Try again in a minute.';
    }
    if ($do === 'daily_edit') {
        if (!preg_match('/^\d{4}-\d\d-\d\d$/', $day) || $day < dailyToday()) return 'That day has already passed.';
        if (!empty($_POST['reset'])) { unset($s['edits'][$day]); dailySaveState($s); return 'Back to the original words for that day.'; }
        $v = [];
        foreach (['title' => 90, 'thought' => 600, 'practice' => 400] as $k => $max) $v[] = trim(mb_substr(preg_replace('/\s+/u', ' ', strip_tags((string) ($_POST[$k] ?? ''))) ?? '', 0, $max));
        if (in_array('', $v, true)) return 'Please fill in the title, the thought and the practice.';
        $s['edits'][$day] = $v;
        dailySaveState($s);
        return 'Saved your words for ' . (new DateTime($day))->format('l, F j') . '.';
    }
    if ($do === 'daily_remove') {
        $q = dailyDb()->prepare('DELETE FROM subs WHERE email = ?');
        $q->execute([strtolower(trim((string) ($_POST['email'] ?? '')))]);
        return $q->rowCount() ? 'Removed. They won’t get any more daily emails.' : 'That address isn’t on the list.';
    }
    return 'Unknown action.';
}

function dailyAdminView(string $notice): string
{
    $c = dailyCounts();
    $paused = dailyState()['paused'];
    $csrf = '<input type="hidden" name="csrf" value="' . hubH($_SESSION['csrf'] ?? '') . '">';
    $o = hubIntro('Daily inspiration', 'A short morning email for anyone who signs up on the website: one thought, one small practice and a free article. It goes out on its own every day from 7 AM Pacific, and nobody has to press send.',
        '<a class="btn ghost sm" href="/admin?view=daily&amp;csv=1">⬇ Download the list (.csv)</a>');
    if ($notice !== '') $o .= '<div class="okmsg" role="status">' . hubH($notice) . '</div>';
    $o .= '<div class="grid">' . opsTile('Getting the email', $c['on'], $paused ? 'paused right now' : 'confirmed sign-ups', $paused ? 'blush' : 'mint')
        . opsTile('Sent today', $c['today'], 'of ' . $c['on'], 'yellow') . opsTile('Not confirmed yet', $c['pending'], 'deleted after ' . DAILY_PENDING_DAYS . ' days', '') . '</div>';
    $o .= '<p class="note">' . ($c['on'] >= DAILY_COMFORT * 0.8
        ? 'Your list is close to ' . number_format(DAILY_COMFORT) . ' people. Past that, some will get their email later in the day, so it’s time to ask Claude about a mailing service.'
        : 'This is free with your SiteGround plan up to about ' . number_format(DAILY_COMFORT) . ' people. Past that, some would get their email later in the day.') . '</p>';
    $o .= '<form method="post">' . $csrf . '<input type="hidden" name="do" value="daily_pause"><button class="btn sm ghost">' . ($paused ? 'Turn the daily email back on' : 'Pause the daily email') . '</button></form>';
    $o .= '<h2>The next seven days</h2><p class="sub">Change the words for any day, or leave them as they are.</p>';
    for ($i = 0; $i < 7; $i++) {
        $d = dailyNow()->modify("+$i day");
        $ymd = $d->format('Y-m-d');
        $n = dailyNote($ymd);
        $h = '<input type="hidden" name="day" value="' . $ymd . '">';
        $o .= '<details class="card" style="margin-bottom:10px"><summary style="cursor:pointer"><b>' . ($i === 0 ? 'Today' : $d->format('l, M j')) . ':</b> ' . hubH($n['title']) . ($n['edited'] ? ' <span class="tag">Your words</span>' : '') . '</summary>'
            . '<form method="post">' . $csrf . $h . '<input type="hidden" name="do" value="daily_edit">'
            . '<label>Title (also the subject line)<input class="field" name="title" maxlength="90" required value="' . hubH($n['title']) . '"></label>'
            . '<label>Thought<textarea class="field" name="thought" rows="3" maxlength="600" required>' . hubH($n['thought']) . '</textarea></label>'
            . '<label>Try this today<textarea class="field" name="practice" rows="2" maxlength="400" required>' . hubH($n['practice']) . '</textarea></label>'
            . '<div class="row" style="gap:8px"><button class="btn sm">Save</button>' . ($n['edited'] ? '<button class="btn sm ghost" name="reset" value="1">Use the original words</button>' : '') . '</div></form>'
            . '<form method="post" class="row" style="gap:8px;align-items:flex-end;margin-top:10px">' . $csrf . $h . '<input type="hidden" name="do" value="daily_test"><label style="flex:1;min-width:220px">Send me this one as a test<input class="field" type="email" name="to" required></label><button class="btn sm ghost">Send test</button></form></details>';
    }
    $o .= '<h2>Remove someone</h2><p class="sub">People can stop the emails themselves with the link in every email. Use this if someone writes to you instead, or if their address bounces.</p>'
        . '<form method="post" class="card row" style="gap:8px;align-items:flex-end">' . $csrf . '<input type="hidden" name="do" value="daily_remove"><label style="flex:1;min-width:220px">Email address<input class="field" type="email" name="email" required></label><button class="btn sm">Remove</button></form>';
    return $o;
}
