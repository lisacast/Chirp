<?php
// Free-month codes (owner, 2026-12-15): a limited set of single-use codes, each giving one new person one
// free month of Chirp with no card. Not shown or linked anywhere on the website; the codes go out through
// social posts and messages. The redeem page is playchirp.com/free-month/ (noindex, not in the sitemap).
//   Redeem: code + email + password + 13+ tick + terms -> account with free access for one calendar month.
//   When the month ends Chirp asks them to choose monthly or yearly (no 14-day trial on top). Nothing is
//   ever charged unless they choose a plan, so there is nothing to cancel.
// Emails (from Chirp Support, signed "Lisa, Chirp Support"): 1 welcome on redeem, 2 a week before the end,
// 3 on the last day. fmTick() sends 2 and 3; it runs from the site watcher (alerts-lib) and the admin screen.
// The codes are NEVER in this repository (it is public): Lisa's list is pasted into Chirp Internal >
// Free-month codes, or made there. Data: chirp-data/free-month-codes.json.
declare(strict_types=1);

const FM_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O, 1/I/L
const FM_SEND_HOUR = 9;
const FM_LATE_DAYS = 3;

function fmFile(): string { return chirpDataDir() . '/free-month-codes.json'; }
function fmTz(): DateTimeZone { return new DateTimeZone('America/Los_Angeles'); }
function fmToday(): string { return (new DateTime('now', fmTz()))->format('Y-m-d'); }
function fmBase(): string { return 'https://playchirp.com'; }
function fmNice(string $ymd): string { return $ymd === '' ? '' : (DateTime::createFromFormat('!Y-m-d', $ymd, fmTz()) ?: new DateTime())->format('l, F j'); }
function fmShort(string $ymd): string { return $ymd === '' ? '' : (DateTime::createFromFormat('!Y-m-d', $ymd, fmTz()) ?: new DateTime())->format('M j, Y'); }

/** Uppercase, letters and digits only, with the CHIRP prefix: "chirp k7m2 9qx" -> "CHIRP-K7M29QX". */
function fmNorm(string $code): string
{
    $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    if (str_starts_with($c, 'CHIRP')) $c = substr($c, 5);
    return $c === '' ? '' : 'CHIRP-' . $c;
}

function fmNewCode(): string
{
    $s = '';
    for ($i = 0; $i < 7; $i++) $s .= FM_ALPHABET[random_int(0, strlen(FM_ALPHABET) - 1)];
    return 'CHIRP-' . $s;
}

function fmLoad(): array
{
    $f = fmFile();
    if (!is_file($f)) return [];
    $d = json_decode((string) file_get_contents($f), true);
    return is_array($d['codes'] ?? null) ? $d['codes'] : [];
}

function fmSave(array $codes): void
{
    $f = fmFile();
    file_put_contents($f . '.tmp', json_encode(['codes' => $codes], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($f . '.tmp', 0600);
    rename($f . '.tmp', $f);
}

/** One calendar month later, kept to the last day of a shorter month. */
function fmEnd(string $start): string
{
    [$y, $m, $d] = array_map('intval', explode('-', $start));
    $m++;
    if ($m > 12) { $m = 1; $y++; }
    $d = min($d, (int) date('t', mktime(0, 0, 0, $m, 1, $y)));
    return sprintf('%04d-%02d-%02d', $y, $m, $d);
}

function fmWeekBefore(string $end): string { return (new DateTime($end))->modify('-7 days')->format('Y-m-d'); }

function fmByEmail(string $email): ?array
{
    $email = strtolower(trim($email));
    foreach (fmLoad() as $c) if (strtolower((string) ($c['email'] ?? '')) === $email && !empty($c['start'])) return $c;
    return null;
}

/** True from the day someone redeems a code to the end of the month's last day (Pacific time). */
function fmHasAccess(string $email): bool
{
    static $on = null;
    if ($on === null) {
        $on = [];
        $today = fmToday();
        foreach (fmLoad() as $c) {
            if (empty($c['start']) || !empty($c['void'])) continue;
            if ($c['start'] <= $today && $today <= fmEnd($c['start'])) $on[strtolower((string) $c['email'])] = true;
        }
    }
    return isset($on[strtolower(trim($email))]);
}

/** True if this email already had a free month (so their first plan starts without a 14-day trial). */
function fmWasUsed(string $email): bool { return fmByEmail($email) !== null; }

// ------------------------------------------------------------------ emails

function fmEmails(): array
{
    return [
        1 => ['label' => '1. Welcome (when they use the code)', 'subject' => 'Your free month of Chirp starts today',
            'body' => "Hi,\n\nWelcome to Chirp. Your free month is on, and it runs through {end}.\n\nThere’s no card on file and nothing to cancel. When the month is up, you can pick a plan if you’d like to keep going, or simply let it end.\n\nA FEW PLACES TO START\nWhen a feeling is running high, open Chirp and tell it what’s going on in your own words. It walks you through a skill that fits the moment.\nWhen something went sideways and you want to understand why, try the step-by-step look back at what happened.\nWhen you have two quiet minutes, pick a short calm-down exercise from the tools menu.\n\nLog in any time at {base}/login with the email and password you just chose. To keep Chirp one tap away, add a shortcut to playchirp.com on your phone’s home screen.\n\nChirp is a skills practice app, not therapy or a medical service. If you’re ever in crisis, call or text 988 (US).\n\nQuestions? Just reply to this email.\n\nLisa, Chirp Support"],
        2 => ['label' => '2. One week left', 'subject' => 'One week left in your free month of Chirp',
            'body' => "Hi,\n\nA quick heads-up: your free month of Chirp runs through {end}, one week from today.\n\nIf Chirp has been helping, you can keep going for $4.99 a month or $49.99 a year. Log in at {base}/login after your month ends and Chirp will show you both choices. If you’d rather stop, you don’t need to do a thing. Nothing is ever charged unless you choose a plan.\n\nBefore the week is out, it’s a good time to try the skills you haven’t opened yet, or to come back to the ones that worked.\n\nThank you for giving Chirp a try. If anything could be better, just reply and tell me.\n\nLisa, Chirp Support"],
        3 => ['label' => '3. Last day', 'subject' => 'Thank you for trying Chirp',
            'body' => "Hi,\n\nToday is the last day of your free month of Chirp. Thank you for trying it. We truly hope it helped, even in a small way.\n\nThere’s nothing you need to do. No card was ever taken, and nothing will be charged. After today your free account simply rests.\n\nIF YOU EVER WANT TO COME BACK\nLog in at {base}/login with the same email and password, and choose monthly ($4.99) or yearly ($49.99). Chirp only starts a plan when you choose one.\n\nIf you have a minute, I’d love to hear what helped and what didn’t. Just reply to this email.\n\nTake good care,\n\nLisa, Chirp Support"],
    ];
}

function fmEmailText(array $c, int $n): array
{
    $e = fmEmails()[$n];
    $vars = ['{end}' => fmNice(fmEnd((string) $c['start'])), '{base}' => fmBase()];
    return [strtr($e['subject'], $vars), strtr($e['body'], $vars)];
}

function fmSend(array &$c, int $n): bool
{
    require_once __DIR__ . '/alerts-lib.php';
    require_once __DIR__ . '/review-lib.php'; // shared warm HTML email layout
    [$s, $t] = fmEmailText($c, $n);
    $html = str_replace('because you joined the ' . htmlspecialchars(reviewContent()['name'], ENT_QUOTES, 'UTF-8'), 'because you’re using a free month of Chirp', reviewEmailHtml($s, $t));
    if (!alertsMail((string) $c['email'], $s, $t, $html)) return false;
    $c['sent'][(string) $n] = time();
    return true;
}

/** Due days for emails 2 and 3. */
function fmSchedule(array $c): array
{
    $end = fmEnd((string) $c['start']);
    return [1 => (string) $c['start'], 2 => fmWeekBefore($end), 3 => $end];
}

/** Send emails 2 and 3 when due. Safe to call often. Returns how many went out. */
function fmTick(): int
{
    if (!is_file(fmFile())) return 0;
    $lock = @fopen(chirpDataDir() . '/free-month.lock', 'c');
    if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) return 0;
    $codes = fmLoad();
    $now = new DateTime('now', fmTz());
    $today = $now->format('Y-m-d');
    $hourOk = (int) $now->format('G') >= FM_SEND_HOUR;
    $sent = 0; $changed = false;
    foreach ($codes as &$c) {
        if (empty($c['start']) || !empty($c['void'])) continue;
        foreach ([2, 3] as $n) {
            $due = fmSchedule($c)[$n];
            if (isset($c['sent'][(string) $n]) || isset($c['skipped'][(string) $n]) || $due > $today) continue;
            if ((new DateTime($due))->diff(new DateTime($today))->days > FM_LATE_DAYS) { $c['skipped'][(string) $n] = time(); $changed = true; continue; }
            if (!$hourOk) continue;
            // Already chose a plan? Skip the reminders.
            if (fmChosePlan((string) $c['email'])) { $c['skipped'][(string) $n] = time(); $changed = true; continue; }
            if (fmSend($c, $n)) { $sent++; $changed = true; }
        }
    }
    unset($c);
    if ($changed) fmSave($codes);
    if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    return $sent;
}

function fmChosePlan(string $email): bool
{
    try {
        $st = chirpDb()->prepare('SELECT status FROM users WHERE email = ?');
        $st->execute([strtolower($email)]);
        return in_array((string) $st->fetchColumn(), ['trialing', 'active', 'past_due'], true);
    } catch (Throwable $e) { return false; }
}

// ------------------------------------------------------------------ redeem

/**
 * Use a code. Returns ['ok' => true, 'user' => row] or ['error' => message].
 * Rules: code exists, unused, not switched off; the email has no current access and never had a free month.
 */
function fmRedeem(string $code, string $email, string $pass): array
{
    $code = fmNorm($code);
    $email = chirpNormEmail($email);
    $lock = @fopen(chirpDataDir() . '/free-month.lock', 'c');
    if ($lock) flock($lock, LOCK_EX);
    try {
        $codes = fmLoad();
        if ($code === '' || !isset($codes[$code]) || !empty($codes[$code]['void'])) return ['error' => 'That code doesn’t match one of ours. Check the letters and numbers and try again.'];
        if (!empty($codes[$code]['start'])) return ['error' => 'Someone got to that code first, so it’s already been used. If you have another code, try that one.'];
        if (fmByEmail($email)) return ['error' => 'This email has already had a free month of Chirp. Log in at playchirp.com/login to choose a plan.'];
        $st = chirpDb()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch() ?: null;
        if ($u) {
            if (!password_verify($pass, (string) $u['pass'])) return ['error' => 'That email already has a Chirp account. Please use its password, or reset it at playchirp.com/login.'];
            $u = chirpRefreshSubscription($u);
            if (chirpHasAccess($u)) return ['error' => 'You already have Chirp, so you don’t need a code. Pass it on to someone who could use it.'];
        } else {
            chirpDb()->prepare('INSERT INTO users (email, pass, plan, status, created_at) VALUES (?, ?, "monthly", "pending", ?)')
                ->execute([$email, password_hash($pass, PASSWORD_DEFAULT), time()]);
            $st->execute([$email]);
            $u = $st->fetch();
        }
        $codes[$code] += ['sent' => []];
        $codes[$code]['email'] = $email;
        $codes[$code]['start'] = fmToday();
        $codes[$code]['used_at'] = time();
        fmSave($codes);
        $c = $codes[$code];
        if (fmSend($c, 1)) { $codes[$code] = $c; fmSave($codes); }
        if (function_exists('chirpCount')) chirpCount(['freemonth_redeem' => 1]);
        return ['ok' => true, 'user' => $u];
    } finally {
        if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    }
}

function fmPage(): never
{
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    $x = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $page = function (string $title, string $inner) use ($x): never {
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . $x($title) . ' · Chirp</title><link rel="icon" href="/chirp-icon-v3.ico"><style>'
            . '*{box-sizing:border-box}body{margin:0;background:#EEF4FF;color:#14121F;font:16px/1.35 Figtree,"Segoe UI",system-ui,sans-serif}main{max-width:480px;margin:0 auto;padding:16px 16px 40px}'
            . '.top{display:flex;align-items:center;gap:8px;font-weight:800;font-size:22px;color:#14121F;text-decoration:none;margin-bottom:12px}h1{font-size:28px;line-height:1.2;margin:0 0 6px}.lead{margin:0 0 14px;color:#3D3A48}'
            . '.card{background:#fff;border:1px solid #DCE6F7;border-radius:20px;padding:18px}label{display:block;font-weight:700;margin:0 0 12px}'
            . 'input[type=text],input[type=email],input[type=password]{display:block;width:100%;font:inherit;padding:11px 13px;border:2px solid #14121F;border-radius:12px;background:#fff;margin-top:5px}#code{text-transform:uppercase;letter-spacing:.06em;font-weight:800}'
            . '.tick{display:flex;gap:10px;align-items:flex-start;font-weight:500;line-height:1.3}.tick input{margin-top:2px;width:18px;height:18px;flex:none}a{color:#14121F}'
            . '.btn{display:block;width:100%;background:#FFCD05;color:#14121F;font-weight:800;border:0;border-radius:12px;padding:13px 20px;font-size:17px;cursor:pointer;margin-top:6px}.small{font-size:14px;color:#5E5B6A}.err{background:#FFEDE8;border-radius:14px;padding:11px 14px;margin-bottom:12px;font-weight:700}'
            . '.facts{margin:0 0 14px;padding:0;list-style:none;display:grid;gap:4px}.facts li:before{content:"✓ ";color:#2563EB;font-weight:800}</style></head><body><main>'
            . '<a class="top" href="/"><img src="/mascot-128.png" width="34" height="34" alt="">Chirp</a>' . $inner . '</main></body></html>';
        exit;
    };
    $in = ['code' => (string) ($_GET['code'] ?? ''), 'email' => ''];
    $err = '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $in = ['code' => (string) ($_POST['code'] ?? ''), 'email' => trim((string) ($_POST['email'] ?? ''))];
        $pass = (string) ($_POST['password'] ?? '');
        if (chirpThrottle('freemonth', 8)) $err = 'Too many tries. Please wait a minute and try again.';
        elseif (fmNorm($in['code']) === '') $err = 'Please type your code.';
        elseif (!filter_var(chirpNormEmail($in['email']), FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email address.';
        elseif (strlen($pass) < 8 || strlen($pass) > 200) $err = 'Please choose a password with at least 8 characters.';
        elseif (empty($_POST['age13'])) $err = 'Chirp is for people 13 and older.';
        elseif (empty($_POST['terms'])) $err = 'Please agree to the Terms of Use and Privacy Policy.';
        else {
            $r = fmRedeem($in['code'], $in['email'], $pass);
            if (isset($r['error'])) $err = $r['error'];
            else {
                chirpStartSession((int) $r['user']['id']);
                header('Location: /lobby/?welcome=1', true, 303);
                exit;
            }
        }
    }
    $o = '<h1>Your free month of Chirp</h1><p class="lead">Type the code you were given and make your account. That’s it.</p>'
        . '<ul class="facts"><li>One full month, every part of Chirp</li><li>No card needed, nothing to cancel</li><li>When it ends, pick a plan or let it go</li></ul>';
    if ($err !== '') $o .= '<p class="err" role="alert">' . $x($err) . '</p>';
    $o .= '<form method="post" action="/free-month/" class="card" autocomplete="on">'
        . '<label for="code">Your code<input type="text" id="code" name="code" required maxlength="24" autocapitalize="characters" spellcheck="false" placeholder="CHIRP-XXXXXXX" value="' . $x($in['code']) . '"></label>'
        . '<label for="email">Email<input type="email" id="email" name="email" required maxlength="200" autocomplete="email" value="' . $x($in['email']) . '"></label>'
        . '<label for="password">Choose a password<input type="password" id="password" name="password" required minlength="8" maxlength="200" autocomplete="new-password"></label>'
        . '<label class="tick"><input type="checkbox" name="age13" value="1" required> I am 13 or older.</label>'
        . '<label class="tick"><input type="checkbox" name="terms" value="1" required> <span>I agree to the <a href="/terms/" target="_blank" rel="noopener">Terms of Use</a> and <a href="/privacy/" target="_blank" rel="noopener">Privacy Policy</a>.</span></label>'
        . '<button class="btn">Start my free month</button></form>'
        . '<p class="small">Each code works once, for one person. Already have a Chirp account? Use the same email and password. Chirp is a skills practice app, not therapy or a medical service. In crisis, call or text 988 (US).</p>';
    $page('Your free month', $o);
}

// ------------------------------------------------------------------ Chirp Internal

function fmAdminPost(): string
{
    $codes = fmLoad();
    $do = (string) ($_POST['do'] ?? '');
    $clean = fn($k, $max = 200) => trim(mb_substr(strip_tags((string) ($_POST[$k] ?? '')), 0, $max));
    switch ($do) {
        case 'fm_add':
            $batch = $clean('batch', 60) ?: 'Batch ' . fmToday();
            $added = 0; $skipped = 0;
            foreach (preg_split('/[\r\n,;\t]+/', (string) ($_POST['codes'] ?? '')) as $raw) {
                $c = fmNorm($raw);
                if ($c === '' ) continue;
                if (!preg_match('/^CHIRP-[' . FM_ALPHABET . ']{6,12}$/', $c) || isset($codes[$c])) { $skipped++; continue; }
                $codes[$c] = ['code' => $c, 'batch' => $batch, 'added' => time(), 'note' => '', 'sent' => []];
                $added++;
            }
            fmSave($codes);
            return "Added {$added} code" . ($added === 1 ? '' : 's') . ($skipped ? " ({$skipped} skipped: already on the list or not a CHIRP- code)" : '') . '.';
        case 'fm_make':
            $n = max(1, min(500, (int) ($_POST['n'] ?? 0)));
            $batch = $clean('batch', 60) ?: 'Batch ' . fmToday();
            for ($i = 0; $i < $n; $i++) { do { $c = fmNewCode(); } while (isset($codes[$c])); $codes[$c] = ['code' => $c, 'batch' => $batch, 'added' => time(), 'note' => '', 'sent' => []]; }
            fmSave($codes);
            return "Made {$n} new code" . ($n === 1 ? '' : 's') . ' in “' . $batch . '”. Download the list to share them.';
        case 'fm_note':
            $c = fmNorm((string) ($_POST['code'] ?? ''));
            if (!isset($codes[$c])) return 'That code isn’t on the list.';
            $codes[$c]['note'] = $clean('note', 200);
            fmSave($codes);
            return "Saved the note for {$c}.";
        case 'fm_void':
        case 'fm_unvoid':
            $c = fmNorm((string) ($_POST['code'] ?? ''));
            if (!isset($codes[$c])) return 'That code isn’t on the list.';
            $codes[$c]['void'] = $do === 'fm_void';
            fmSave($codes);
            return $do === 'fm_void' ? "{$c} is switched off." . (!empty($codes[$c]['start']) ? ' Their free month has stopped.' : ' Nobody can use it now.') : "{$c} is back on.";
        case 'fm_test':
            $to = $clean('to');
            $n = (int) ($_POST['n'] ?? 0);
            if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !isset(fmEmails()[$n])) return 'Enter an email address to send the test to.';
            $sample = ['email' => $to, 'start' => fmToday(), 'sent' => []];
            return fmSend($sample, $n) ? "Sent a test to {$to}. Check spam if you don’t see it in a minute." : 'The server didn’t accept the email. Try again in a minute.';
    }
    return 'Unknown action.';
}

/** Status label for one code. */
function fmStatus(array $c): string
{
    if (!empty($c['void'])) return 'Switched off';
    if (empty($c['start'])) return 'Not used yet';
    if (fmChosePlan((string) $c['email'])) return 'Chose a plan';
    return fmToday() <= fmEnd((string) $c['start']) ? 'Free month on' : 'Month ended';
}

function fmRows(): array
{
    $rows = [['Code', 'Status', 'Batch', 'Note (where it went)', 'Used by', 'Used on', 'Free month ends', 'Days used', 'Chats', 'Minutes']];
    foreach (fmLoad() as $c) {
        $u = null;
        if (!empty($c['start'])) { require_once __DIR__ . '/review-lib.php'; $u = reviewUsage((string) $c['email']); }
        $rows[] = [$c['code'], fmStatus($c), $c['batch'] ?? '', $c['note'] ?? '', $c['email'] ?? '', $c['start'] ?? '', !empty($c['start']) ? fmEnd($c['start']) : '', $u['days'] ?? '', $u['chats'] ?? '', $u['mins'] ?? ''];
    }
    return $rows;
}

function fmCsv(): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="chirp-free-month-codes-' . fmToday() . '.csv"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    foreach (fmRows() as $r) fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r));
    exit;
}

function fmAdminView(string $notice): string
{
    fmTick();
    $codes = fmLoad();
    $csrf = hubH($_SESSION['csrf'] ?? '');
    $hid = fn($do) => '<input type="hidden" name="csrf" value="' . $csrf . '"><input type="hidden" name="do" value="' . $do . '">';
    $by = [];
    foreach ($codes as $c) $by[fmStatus($c)][] = $c;
    $n = fn($s) => count($by[$s] ?? []);
    $o = '<style>.fm .tiles{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin:16px 0}.fm .tile{background:#fff;border:1px solid var(--hair);border-radius:16px;padding:10px 12px}.fm .tile b{display:block;font-size:24px;line-height:1.2}.fm .tile span{font-size:13px;color:var(--soft);font-weight:700}'
        . '.fm table{width:100%;border-collapse:collapse;font-size:14px}.fm td,.fm th{padding:6px 8px;border-bottom:1px solid var(--hair);text-align:left;vertical-align:middle}.fm th{font-size:12px;color:var(--soft);text-transform:uppercase;letter-spacing:.04em}'
        . '.fm code{font-weight:800;font-size:14px;letter-spacing:.04em}.fm form.in{display:inline-flex;gap:6px;margin:0;align-items:center}.fm .grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.fm pre{white-space:pre-wrap;font:14px/1.4 inherit;background:var(--field,#faf9f6);border-radius:12px;padding:12px;margin:8px 0}'
        . '.fm .scroll{overflow-x:auto}@media(max-width:720px){.fm .tiles{grid-template-columns:repeat(2,minmax(0,1fr))}.fm .grid2{grid-template-columns:minmax(0,1fr)}}</style><div class="fm">';
    $o .= hubIntro('Free-month codes', 'Single-use codes, each giving one new person a free month of Chirp with no card. They aren’t on the website: people use them at playchirp.com/free-month. When the month ends, Chirp asks them to pick a plan, or it simply ends.',
        '<a class="btn ghost sm" href="/admin?view=freemonth&amp;csv=1">⬇ Download all codes (.csv)</a>');
    if ($notice !== '') $o .= '<div class="okmsg" role="status">' . hubH($notice) . '</div>';
    $o .= '<div class="tiles"><div class="tile"><b>' . $n('Not used yet') . '</b><span>Codes left</span></div><div class="tile"><b>' . $n('Free month on') . '</b><span>Free month on now</span></div>'
        . '<div class="tile"><b>' . $n('Month ended') . '</b><span>Month ended, no plan</span></div><div class="tile"><b>' . $n('Chose a plan') . '</b><span>Chose a plan</span></div><div class="tile"><b>' . count($codes) . '</b><span>All codes</span></div></div>';

    // Add or make codes
    $o .= '<div class="grid2"><form method="post" class="card">' . $hid('fm_add') . '<h3>Add codes from a list</h3><p class="sub">Paste codes, one per line.</p><textarea class="field" name="codes" rows="4" placeholder="CHIRP-K7M29QX"></textarea>'
        . '<label style="display:block;margin-top:8px">Batch name<input class="field" name="batch" maxlength="60" placeholder="e.g. December launch"></label><button class="btn sm" style="margin-top:8px">Add codes</button></form>'
        . '<form method="post" class="card">' . $hid('fm_make') . '<h3>Make more codes</h3><p class="sub">Chirp makes new random codes for you.</p><label>How many<input class="field" type="number" name="n" min="1" max="500" value="25"></label>'
        . '<label style="display:block;margin-top:8px">Batch name<input class="field" name="batch" maxlength="60" placeholder="e.g. January"></label><button class="btn sm" style="margin-top:8px">Make codes</button></form></div>';

    // List
    $order = ['Free month on' => 0, 'Chose a plan' => 1, 'Month ended' => 2, 'Not used yet' => 3, 'Switched off' => 4];
    uasort($codes, fn($a, $b) => [$order[fmStatus($a)] ?? 9, -(int) ($a['used_at'] ?? 0), $a['code']] <=> [$order[fmStatus($b)] ?? 9, -(int) ($b['used_at'] ?? 0), $b['code']]);
    $o .= '<h2>Codes</h2>';
    if (!$codes) $o .= '<p class="sub">No codes yet. Add your list or make some above.</p>';
    else {
        $o .= '<div class="card scroll"><table><tr><th>Code</th><th>Status</th><th>Used by</th><th>Month</th><th>Note (where it went)</th><th></th></tr>';
        foreach ($codes as $c) {
            $st = fmStatus($c);
            $o .= '<tr><td><code>' . hubH($c['code']) . '</code></td><td>' . hubH($st) . '</td><td>' . hubH($c['email'] ?? '') . '</td><td>'
                . (!empty($c['start']) ? hubH(fmShort($c['start'])) . ' to ' . hubH(fmShort(fmEnd($c['start']))) : '') . '</td><td><form method="post" class="in">' . $hid('fm_note') . '<input type="hidden" name="code" value="' . hubH($c['code']) . '"><input class="field" name="note" maxlength="200" value="' . hubH($c['note'] ?? '') . '" placeholder="e.g. Drop 1 image" style="min-width:150px"><button class="btn sm ghost">Save</button></form></td><td>'
                . '<form method="post" class="in">' . $hid(!empty($c['void']) ? 'fm_unvoid' : 'fm_void') . '<input type="hidden" name="code" value="' . hubH($c['code']) . '"><button class="btn sm ghost">' . (!empty($c['void']) ? 'Switch on' : 'Switch off') . '</button></form></td></tr>';
        }
        $o .= '</table></div>';
    }

    // Emails
    $o .= '<h2>The emails</h2><p class="sub">From “Chirp Support” &lt;support@playchirp.com&gt;. The welcome goes out when someone uses a code; the other two go out on their own at 9 a.m. Pacific, and are skipped if the person has already chosen a plan.</p><div class="cards" style="grid-template-columns:minmax(0,1fr)">';
    foreach (fmEmails() as $k => $e) {
        [$s, $t] = fmEmailText(['start' => fmToday()], $k);
        $o .= '<details class="card"><summary><b>' . hubH($e['label']) . '</b></summary><div class="sub" style="margin-top:6px">Subject: <b style="color:var(--ink)">' . hubH($s) . '</b></div><pre>' . hubH($t) . '</pre>'
            . '<form method="post" class="in">' . $hid('fm_test') . '<input type="hidden" name="n" value="' . $k . '"><input class="field" type="email" name="to" required placeholder="you@example.com" style="max-width:280px"><button class="btn sm ghost">Send me a test</button></form></details>';
    }
    return $o . '</div><p class="sub" style="margin-top:14px">See the page people use: <a href="/free-month/" target="_blank" rel="noopener">playchirp.com/free-month</a> (not linked anywhere on the site, hidden from search).</p></div>';
}
