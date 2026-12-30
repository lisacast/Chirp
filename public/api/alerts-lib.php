<?php
// Daily email and urgent alerts for Chirp Support.
//  - A morning email (about 7 AM Pacific) to support@playchirp.com: new sign-ups, trials ending,
//    payments, failed charges, refunds, disputes, cancellations and open support requests.
//  - Urgent alerts only: the site or chat is down, a spike of failed payments, a bank dispute,
//    or a support message that mentions safety.
// Nothing here costs extra: emails go out through the server's own mail, and the checks run
//   1) when a free Google Apps Script "site watcher" in the owner's Google account calls
//      /admin?tick=1&k=<key> every 10 minutes (it also emails if the site doesn't answer), and
//   2) every 10 minutes from the hosting plan's own scheduled job (daily-cron.php), and
//   3) as a backup, quietly after visits to the site (track.php), at most every 10 minutes.
// State (what was sent and when) is in chirp-data/alerts-state.json, above public_html.
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';
require_once __DIR__ . '/auth-lib.php';

const ALERTS_TO_DEFAULT = 'support@playchirp.com';
const ALERTS_DIGEST_HOUR = 7;       // Pacific time
const ALERTS_TICK_EVERY = 540;      // seconds between checks (a little under 10 minutes, so a 10-minute job never misses its turn)
const ALERTS_FAILED_SPIKE = 3;      // failed charges within 24 hours that count as a spike
const ALERTS_CHAT_ERRORS = 5;       // chat errors in a day (and at least a third of messages) that mean chat is down
const ALERTS_WATCHER_QUIET = 7200;  // seconds without a check-in before the daily email mentions the watcher

// ------------------------------------------------------------------ state and settings

function alertsStateFile(): string { return chirpDataDir() . '/alerts-state.json'; }

function alertsState(): array
{
    $f = alertsStateFile();
    $s = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    return is_array($s) ? $s + ['sent' => [], 'log' => []] : ['sent' => [], 'log' => []];
}

function alertsSaveState(array $s): void
{
    // Forget one-time alert keys after 60 days so the file stays small.
    foreach ($s['sent'] as $k => $t) if ($t < time() - 60 * 86400) unset($s['sent'][$k]);
    $s['log'] = array_slice($s['log'], -40);
    file_put_contents(alertsStateFile(), json_encode($s, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
    @chmod(alertsStateFile(), 0600);
}

function alertsTo(): string
{
    $t = (string) (chirpLocalSettings()['alerts_to'] ?? '');
    return filter_var($t, FILTER_VALIDATE_EMAIL) ? $t : ALERTS_TO_DEFAULT;
}

function alertsDigestOn(): bool { return empty(chirpLocalSettings()['digest_off']); }

/** Secret key the site watcher sends with each check-in. */
function alertsToken(bool $create = false, bool $renew = false): string
{
    $s = chirpLocalSettings();
    $t = (string) ($s['tick_token'] ?? '');
    if (($t === '' && $create) || $renew) {
        $t = bin2hex(random_bytes(16));
        $s['tick_token'] = $t;
        chirpSaveLocalSettings($s);
    }
    return $t;
}

function alertsNow(): DateTime { return new DateTime('now', new DateTimeZone('America/Los_Angeles')); }

// ------------------------------------------------------------------ sending

/** Send a plain-text email (with an optional HTML version) from Chirp Support. */
function alertsMail(string $to, string $subject, string $text, string $html = ''): bool
{
    $from = "From: Chirp Support <support@playchirp.com>\r\nReply-To: support@playchirp.com\r\nMIME-Version: 1.0\r\n";
    if ($html === '') {
        $headers = $from . 'Content-Type: text/plain; charset=utf-8';
        $body = $text;
    } else {
        $b = 'chirp-' . bin2hex(random_bytes(8));
        $headers = $from . 'Content-Type: multipart/alternative; boundary="' . $b . '"';
        $body = "--$b\r\nContent-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text))
            . "--$b\r\nContent-Type: text/html; charset=utf-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$b--";
    }
    $s = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    if (getenv('CHIRP_MAIL_LOG')) { // local tests only: write the email to a file instead of sending it
        file_put_contents((string) getenv('CHIRP_MAIL_LOG'), json_encode(['to' => $to, 'subject' => $subject, 'text' => $text, 'html' => $html]) . "\n", FILE_APPEND);
        return true;
    }
    return @mail($to, $s, $body, $headers, '-f support@playchirp.com') || @mail($to, $s, $body, $headers);
}

/** Send an alert once per $cooldown seconds for the same $key. Returns true if it was sent now. */
function alertsSend(array &$state, string $key, int $cooldown, string $subject, string $text): bool
{
    if (isset($state['sent'][$key]) && $state['sent'][$key] > time() - $cooldown) return false;
    $text .= "\n\nOpen Chirp Internal: https://playchirp.com/admin\n\nYou get these emails only for urgent things. Change them in Chirp Internal > Daily email and alerts.";
    if (!alertsMail(alertsTo(), 'Chirp alert: ' . $subject, $text)) return false;
    $state['sent'][$key] = time();
    $state['log'][] = ['t' => time(), 'kind' => 'alert', 'text' => $subject];
    return true;
}

/** A support request that mentions safety: tell Chirp Support right away. Called by the contact form. */
function alertsSafety(array $r): void
{
    $state = alertsState();
    $who = trim(($r['name'] ?? '') !== '' ? $r['name'] . ' <' . $r['email'] . '>' : (string) $r['email']);
    alertsSend($state, 'safety:' . $r['id'], 86400 * 60, 'a support message mentions safety',
        "Someone wrote to Chirp Support and their message mentions safety or self-harm. Please answer it first.\n\nFrom: {$who}\n\n" . mb_substr((string) $r['message'], 0, 1500)
        . "\n\nWhat to do:\n1. Open the Support inbox. The crisis answer is already picked for this request.\n2. Send it now. It gives them 988 (call or text), HOME to 741741, and 911.\n3. If they say they are in danger right now and give a location, call 911 for them.\n\nSupport inbox: https://playchirp.com/admin?view=inbox");
    alertsSaveState($state);
}

// ------------------------------------------------------------------ checks

/**
 * Run the checks and the daily email if they're due. $source is 'watcher', 'cron', 'visit' or 'admin'.
 * Returns a short summary for the watcher.
 */
function alertsTick(string $source, bool $force = false): array
{
    $lock = @fopen(chirpDataDir() . '/alerts.lock', 'c');
    if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) return ['busy' => true];
    $state = alertsState();
    if ($source === 'watcher') $state['watcher_ping'] = time();
    $out = ['checked' => false, 'digest' => false];
    if ($force || (int) ($state['last_tick'] ?? 0) < time() - ALERTS_TICK_EVERY) {
        $state['last_tick'] = time();
        alertsSaveState($state); // claim this run before the slower checks
        try { alertsCheck($state); $out['checked'] = true; } catch (Throwable $e) { error_log('Chirp alerts: ' . $e->getMessage()); }
        try { $out['digest'] = digestMaybe($state); } catch (Throwable $e) { error_log('Chirp digest: ' . $e->getMessage()); }
        // Review program: scheduled emails (review-lib.php).
        try { if (is_file(__DIR__ . '/review-lib.php')) { require_once __DIR__ . '/review-lib.php'; $out['review_emails'] = reviewTick(); } } catch (Throwable $e) { error_log('Chirp review: ' . $e->getMessage()); }
        // Daily inspiration email: the next batch (daily-lib.php).
        try { if (is_file(__DIR__ . '/daily-lib.php')) { require_once __DIR__ . '/daily-lib.php'; $out['daily_emails'] = dailyTick(); } } catch (Throwable $e) { error_log('Chirp daily: ' . $e->getMessage()); }
    }
    alertsSaveState($state);
    if ($lock) { flock($lock, LOCK_UN); fclose($lock); }
    return $out;
}

function alertsLoadOps(): void
{
    foreach (['hub-lib', 'gift-lib', 'ops-lib', 'support-lib'] as $lib) require_once __DIR__ . '/' . $lib . '.php';
}

function alertsCheck(array &$state): void
{
    alertsLoadOps();
    // 1. Chat: is Claude accepting the key? (checked at most hourly; the check is free)
    if ((int) ($state['key_check'] ?? 0) < time() - 3600) {
        $state['key_check'] = time();
        $state['key_status'] = chirpCheckAnthropicKey(chirpAnthropicKey());
    }
    if (($state['key_status'] ?? '') === 'rejected') {
        alertsSend($state, 'chat_key', 12 * 3600, 'chat is down (Claude key rejected)',
            "Chirp's chat can't answer anyone right now because Claude is rejecting the saved key. The key may have expired or been turned off.\n\nWhat to do:\n1. Make a new key at console.anthropic.com (API keys).\n2. Paste it in Chirp Internal > Settings and keys, with its expiry date.\n\nSettings: https://playchirp.com/admin?view=settings");
    }
    // 2. Chat errors today (for example the Claude account ran out of credit).
    $today = alertsNow()->format('Y-m-d');
    $m = chirpReadMetrics($today, $today)[$today] ?? [];
    $err = (int) ($m['chat_error'] ?? 0);
    $msgs = (int) ($m['chat_msg'] ?? 0);
    if ($err >= ALERTS_CHAT_ERRORS && $err * 3 >= $msgs) {
        alertsSend($state, 'chat_errors:' . $today, 86400, 'chat is failing for members',
            "{$err} of today's {$msgs} chat messages failed, so members are seeing errors instead of answers.\n\nWhat to check:\n1. console.anthropic.com > Billing: is there credit left?\n2. console.anthropic.com > Status, or status.anthropic.com: is Claude having an outage?\n3. Chirp Internal > Overview: is the Claude key working?");
    }
    // 3. Stripe: failed payment spike and bank disputes (Stripe numbers are cached for 10 minutes).
    if ((chirpSettings()['stripe_secret_key'] ?? '') === '') return;
    $st = opsStripe();
    if (!$st['ok']) return;
    $failed = array_filter($st['charges'], fn($c) => $c['status'] === 'failed' && $c['created'] > time() - 86400);
    if (count($failed) >= ALERTS_FAILED_SPIKE) {
        $who = opsCustomerMap();
        $lines = '';
        foreach (array_slice($failed, 0, 10) as $c) $lines .= '• ' . opsDate($c['created'], 'M j, g:i a') . ' · ' . opsMoney($c['amount']) . ' · ' . ($who[$c['customer']]['who'] ?? $c['email']) . ($c['fail'] ? ' · ' . $c['fail'] : '') . "\n";
        alertsSend($state, 'pay_spike', 86400, count($failed) . ' payments failed in the last 24 hours',
            count($failed) . " payments failed in the last 24 hours. One or two is normal (expired cards); several at once can mean a problem with checkout or with Stripe.\n\n{$lines}\nWhat to do:\n1. Open Money in Chirp Internal and look at the reasons.\n2. If they all say the same thing, check status.stripe.com and your Stripe email.\n3. Stripe retries failed renewals by itself, so members don't need to do anything yet.\n\nMoney: https://playchirp.com/admin?view=money");
    }
    foreach ($st['disputes'] ?? [] as $d) {
        if (!in_array($d['status'], OPS_DISPUTE_OPEN, true)) continue;
        $who = opsCustomerMap();
        $map = [];
        foreach ($st['charges'] as $c) $map[$c['id']] = $who[$c['customer']]['who'] ?? $c['email'];
        alertsSend($state, 'dispute:' . $d['id'], 86400 * 60, 'a bank dispute needs an answer by ' . opsDate($d['due'], 'M j'),
            'Someone asked their bank to reverse a payment of ' . opsMoney($d['amount']) . (($map[$d['charge']] ?? '') !== '' ? ' (' . $map[$d['charge']] . ')' : '') . '. Reason given: ' . opsDisputeReason($d['reason']) . ".\n\nStripe holds the money until you answer. If there's no answer by " . opsDate($d['due'], 'M j, g:i a') . " Pacific, the bank decides for them.\n\nWhat to do:\n1. Open the dispute in Stripe: https://dashboard.stripe.com/disputes/{$d['id']}\n2. Add what you know: when they signed up, that the trial and price were shown, any emails with them.\n3. Submit. Stripe tells you the result.");
    }
}

// ------------------------------------------------------------------ daily email

/** Send the morning email if it's on, it's after 7 AM Pacific, and it hasn't gone out today. */
function digestMaybe(array &$state, bool $force = false): bool
{
    $now = alertsNow();
    if (!$force) {
        if (!alertsDigestOn() || (int) $now->format('G') < ALERTS_DIGEST_HOUR) return false;
        if (($state['digest_day'] ?? '') === $now->format('Y-m-d')) return false;
    }
    $since = (int) ($state['digest_at'] ?? 0);
    if ($since < time() - 7 * 86400 || $since > time() - 3600) $since = time() - 86400;
    [$subject, $text, $html] = digestBuild($since, $state);
    if (!alertsMail(alertsTo(), $subject, $text, $html)) return false;
    if (!$force || ($state['digest_day'] ?? '') !== $now->format('Y-m-d')) {
        $state['digest_day'] = $now->format('Y-m-d');
        $state['digest_at'] = time();
    }
    $state['log'][] = ['t' => time(), 'kind' => 'digest', 'text' => $subject];
    return true;
}

/** Everything the daily email says, as plain data. */
function digestData(int $since, array $state): array
{
    alertsLoadOps();
    $st = opsStripe();
    $members = opsMembers($st);
    $byId = [];
    foreach ($members as $m) $byId[$m['id']] = $m;
    $who = opsCustomerMap();
    $d = ['since' => $since, 'stripe_ok' => $st['ok'], 'signups' => [], 'buyers' => [], 'paid' => [0, 0], 'failed' => [], 'refunds' => [], 'cancels' => [],
        'trials' => [], 'disputes' => [], 'support' => ['new' => 0, 'progress' => 0, 'urgent' => 0, 'open' => []], 'todo' => [], 'usage' => []];
    try {
        $q = chirpDb()->prepare('SELECT id, email FROM users WHERE created_at >= ? ORDER BY created_at');
        $q->execute([$since]);
        foreach ($q->fetchAll() as $u) $d['signups'][] = ['email' => $u['email'], 'label' => $byId[(int) $u['id']]['label'] ?? '', 'note' => $byId[(int) $u['id']]['note'] ?? ''];
        $q = giftDb()->prepare('SELECT kind, email, group_name, created_at FROM sponsors WHERE status = "ready" AND created_at >= ?');
        $q->execute([$since]);
        foreach ($q->fetchAll() as $s) $d['buyers'][] = ($s['kind'] === 'gift' ? 'Gift from ' : 'Group codes for ' . ($s['group_name'] ?: 'a group') . ', bought by ') . $s['email'];
    } catch (Throwable $e) {}
    foreach ($st['charges'] ?? [] as $c) {
        if ($c['created'] < $since) continue;
        $name = $who[$c['customer']]['who'] ?? $c['email'];
        if ($c['paid'] && $c['status'] === 'succeeded') { $d['paid'][0]++; $d['paid'][1] += $c['amount']; }
        elseif ($c['status'] === 'failed') $d['failed'][] = ['who' => $name, 'amount' => $c['amount'], 'why' => $c['fail']];
    }
    $g = opsGlance($st, (int) ceil((time() - $since) / 86400) + 1);
    foreach ($g['refunds'] as $r) if ($r['created'] >= $since) $d['refunds'][] = $r;
    foreach ($g['cancels'] as $c) if ($c['when'] >= $since) $d['cancels'][] = $c;
    $d['disputes'] = $g['disputes_open'];
    foreach ($st['subs'] ?? [] as $s) {
        if ($s['status'] !== 'trialing' || $s['trial_end'] <= time() || $s['trial_end'] > time() + 3 * 86400) continue;
        $d['trials'][] = ['who' => $who[$s['customer']]['who'] ?? '', 'ends' => $s['trial_end'], 'plan' => ($s['interval'] === 'year' ? 'Yearly ' : 'Monthly ') . opsMoney($s['amount']), 'cancelled' => $s['cancel_at_end']];
    }
    usort($d['trials'], fn($a, $b) => $a['ends'] <=> $b['ends']);
    $d['counts'] = ['paying' => opsCount($members, 'Paying'), 'trial' => opsCount($members, 'Free trial'), 'mrr' => opsMrr($st)];
    foreach (supportList() as $r) {
        if ($r['status'] === 'done') continue;
        $d['support'][$r['status']]++;
        if (!empty($r['urgent'])) $d['support']['urgent']++;
        $d['support']['open'][] = ['who' => $r['name'] !== '' ? $r['name'] : $r['email'], 'topic' => SUPPORT_TOPICS[$r['topic']] ?? '', 'when' => (int) $r['created'], 'urgent' => !empty($r['urgent']), 'status' => SUPPORT_STATUS[$r['status']]];
    }
    // Usage yesterday (Pacific), anonymous counts only.
    $y = alertsNow()->modify('-1 day')->format('Y-m-d');
    $m = chirpReadMetrics($y, $y)[$y] ?? [];
    $d['usage'] = ['chats' => (int) ($m['chat_start'] ?? 0), 'devices' => (int) ($m['dau'] ?? 0), 'safety' => (int) (($m['chat_risk:urgent'] ?? 0) + ($m['chat_ai_risk:urgent'] ?? 0))];
    // Things that need Lisa today.
    if ($d['support']['urgent']) $d['todo'][] = $d['support']['urgent'] . ' support ' . ($d['support']['urgent'] === 1 ? 'message mentions' : 'messages mention') . ' safety. Answer first with the crisis reply.';
    foreach ($d['disputes'] as $x) $d['todo'][] = 'Answer the bank dispute for ' . opsMoney($x['amount']) . ' in Stripe by ' . opsDate($x['due'], 'M j') . '.';
    if (($state['key_status'] ?? '') === 'rejected') $d['todo'][] = 'Chat is down: Claude is rejecting the key. Paste a new key in Settings and keys.';
    $days = opsDaysUntil(opsKeyExpires());
    if ($days <= 14) $d['todo'][] = 'The Claude key expires in ' . max(0, $days) . ' day' . ($days === 1 ? '' : 's') . '. Make a new one and paste it in Settings and keys.';
    if (is_file(__DIR__ . '/pro-account.php')) {
        require_once __DIR__ . '/pro-account.php';
        $pp = proPendingCount();
        if ($pp) $d['todo'][] = $pp . ' Chirp Pro ' . ($pp === 1 ? 'clinician is' : 'clinicians are') . ' waiting for setup.';
    }
    if (!$st['ok']) $d['todo'][] = 'Stripe didn’t answer, so money numbers are missing. Check the key in Settings and keys.';
    $ping = (int) ($state['watcher_ping'] ?? 0);
    if (alertsToken() !== '' && $ping && $ping < time() - ALERTS_WATCHER_QUIET) $d['todo'][] = 'The site watcher hasn’t checked in since ' . opsDate($ping, 'M j, g:i a') . '. It may have been switched off in Google.';
    return $d;
}

/** [subject, plain text, html] for the daily email. */
function digestBuild(int $since, array $state): array
{
    $d = digestData($since, $state);
    $now = alertsNow();
    $sinceTxt = abs(time() - 86400 - $since) < 3 * 3600 ? 'in the last 24 hours' : 'since ' . opsDate($since, 'D M j, g:i a');
    $openN = $d['support']['new'] + $d['support']['progress'];
    $bits = [count($d['signups']) . ' new ' . (count($d['signups']) === 1 ? 'account' : 'accounts'), opsMoney($d['paid'][1]) . ' in'];
    if ($d['failed']) $bits[] = count($d['failed']) . ' failed';
    $bits[] = $openN ? $openN . ' to answer' : 'inbox clear';
    $subject = ($d['todo'] ? 'Needs you · ' : '') . 'Chirp today, ' . $now->format('D M j') . ': ' . implode(', ', $bits);

    // Sections as [title, [lines], tone]
    $sec = [];
    if ($d['todo']) $sec[] = ['Needs you today', $d['todo'], 'coral'];
    $l = [];
    foreach ($d['signups'] as $s) $l[] = $s['email'] . ($s['label'] ? ' · ' . $s['label'] : '') . ($s['note'] ? ' (' . $s['note'] . ')' : '');
    foreach ($d['buyers'] as $b) $l[] = $b;
    $sec[] = ['New sign-ups ' . $sinceTxt, $l ?: ['No new accounts.'], 'mint'];
    $l = [];
    $l[] = $d['stripe_ok'] ? $d['paid'][0] . ' payment' . ($d['paid'][0] === 1 ? '' : 's') . ' came in: ' . opsMoney($d['paid'][1]) . '.' : 'Stripe didn’t answer, so payments are missing today.';
    foreach ($d['failed'] as $f) $l[] = 'Failed: ' . opsMoney($f['amount']) . ' from ' . ($f['who'] ?: 'someone') . ($f['why'] ? ' (' . rtrim($f['why'], '.') . ')' : '') . '. Stripe will retry.';
    foreach ($d['refunds'] as $r) $l[] = 'Refunded: ' . opsMoney($r['amount']) . ($r['who'] ? ' to ' . $r['who'] : '') . '.';
    foreach ($d['cancels'] as $c) $l[] = 'Cancelled: ' . ($c['who'] ?: 'someone') . ' (' . $c['plan'] . ', ' . strtolower($c['stage']) . ')' . ($c['reason'] ? '. Reason: ' . strtolower($c['reason']) : '') . ($c['comment'] ? '. They wrote: “' . rtrim($c['comment'], '.') . '”' : '') . '.';
    if ($d['stripe_ok']) $l[] = 'Right now: ' . $d['counts']['paying'] . ' paying, ' . $d['counts']['trial'] . ' in free trial, ' . opsMoney($d['counts']['mrr']) . ' a month in active plans.';
    $sec[] = ['Money ' . $sinceTxt, $l, 'yellow'];
    $l = [];
    foreach ($d['trials'] as $t) $l[] = opsDate($t['ends'], 'D M j') . ': ' . ($t['who'] ?: 'a member') . ' · ' . $t['plan'] . ($t['cancelled'] ? ' · already cancelled, won’t be charged' : ' · first payment that day');
    $sec[] = ['Free trials ending in the next 3 days', $l ?: ['None in the next 3 days.'], 'sky'];
    $l = [];
    foreach (array_slice($d['support']['open'], 0, 8) as $r) $l[] = ($r['urgent'] ? 'URGENT · ' : '') . $r['who'] . ' · ' . $r['topic'] . ' · ' . $r['status'] . ', since ' . opsDate($r['when'], 'M j');
    if (count($d['support']['open']) > 8) $l[] = 'And ' . (count($d['support']['open']) - 8) . ' more.';
    $sec[] = ['Support inbox: ' . ($openN ? $d['support']['new'] . ' new, ' . $d['support']['progress'] . ' in progress' : 'all caught up'), $l ?: ['Nothing waiting. Nice.'], 'blush'];
    $u = $d['usage'];
    $sec[] = ['Yesterday in the app', [$u['chats'] . ' chat' . ($u['chats'] === 1 ? '' : 's') . ' started on ' . $u['devices'] . ' device' . ($u['devices'] === 1 ? '' : 's') . '.' . ($u['safety'] ? ' The crisis card showed ' . $u['safety'] . ' time' . ($u['safety'] === 1 ? '' : 's') . ' (Chirp handled it in the moment; chats aren’t saved).' : '')], 'lilac'];

    $text = 'Good morning! Here’s Chirp for ' . $now->format('l, F j') . ".\n";
    foreach ($sec as [$t, $lines]) $text .= "\n" . strtoupper($t) . "\n" . implode("\n", array_map(fn($x) => '• ' . $x, $lines)) . "\n";
    $text .= "\nOpen Chirp Internal: https://playchirp.com/admin\nSupport inbox: https://playchirp.com/admin?view=inbox\nMoney: https://playchirp.com/admin?view=money\n\nThis email comes every morning around 7. Turn it off or change where it goes in Chirp Internal > Daily email and alerts.";

    $e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $tones = ['coral' => ['#fff0ee', '#d9483b'], 'mint' => ['#eafaf1', '#1f9d63'], 'yellow' => ['#fff7d6', '#e0a800'], 'sky' => ['#eaf3ff', '#3b7be0'], 'blush' => ['#fff1f5', '#e0567f'], 'lilac' => ['#f4f1fb', '#8a7cc0']];
    $html = '<!doctype html><html><body style="margin:0;background:#fffaf0;font-family:-apple-system,Segoe UI,Helvetica,Arial,sans-serif;color:#14121f">'
        . '<div style="max-width:620px;margin:0 auto;padding:22px 16px">'
        . '<div style="font-size:13px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#6b6878">Chirp · daily email</div>'
        . '<h1 style="font-size:24px;line-height:1.2;margin:4px 0 14px">Good morning! Here’s Chirp for ' . $e($now->format('l, F j')) . '.</h1>';
    foreach ($sec as [$t, $lines, $tone]) {
        [$bg, $bar] = $tones[$tone];
        $html .= '<div style="background:' . $bg . ';border-left:6px solid ' . $bar . ';border-radius:12px;padding:12px 16px;margin:0 0 12px">'
            . '<div style="font-size:16px;font-weight:800;margin:0 0 6px">' . $e($t) . '</div>';
        foreach ($lines as $x) $html .= '<div style="font-size:15px;line-height:1.35;margin:3px 0">' . (str_starts_with($x, 'URGENT') ? '<b style="color:#d9483b">' . $e($x) . '</b>' : $e($x)) . '</div>';
        $html .= '</div>';
    }
    $btn = fn($href, $label) => '<a href="' . $href . '" style="display:inline-block;background:#14121f;color:#fff;text-decoration:none;font-weight:800;border-radius:10px;padding:10px 16px;margin:4px 6px 4px 0;font-size:14px">' . $label . '</a>';
    $html .= '<div style="margin:16px 0 8px">' . $btn('https://playchirp.com/admin', 'Open Chirp Internal') . $btn('https://playchirp.com/admin?view=inbox', 'Support inbox') . $btn('https://playchirp.com/admin?view=money', 'Money') . '</div>'
        . '<p style="font-size:13px;line-height:1.35;color:#6b6878;margin:14px 0 0">This email comes every morning around 7. Turn it off or change where it goes in Chirp Internal &gt; Daily email and alerts.</p></div></body></html>';
    return [$subject, $text, $html];
}

// ------------------------------------------------------------------ the site watcher's check-in

/** /admin?tick=1&k=<key>: the site watcher checks in. Answers "chirp-ok" when the site and its data are healthy. */
function alertsServeTick(string $key): never
{
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    $t = alertsToken();
    if ($t === '' || !hash_equals($t, $key)) { http_response_code(403); echo "wrong key\n"; exit; }
    try { chirpDb()->query('SELECT 1')->fetch(); }
    catch (Throwable $e) { http_response_code(500); echo "chirp-db-error\nThe member database didn't open.\n"; exit; }
    $r = alertsTick('watcher');
    $state = alertsState();
    echo 'chirp-ok' . "\n" . (($state['key_status'] ?? '') === 'rejected' ? "chat-key-rejected\n" : '') . ($r['digest'] ?? false ? "daily-email-sent\n" : '');
    exit;
}

/** The Google Apps Script the owner pastes once into script.google.com (free). */
function alertsWatcherScript(string $token): string
{
    $to = alertsTo();
    return <<<JS
// Chirp site watcher. Checks playchirp.com every 10 minutes and emails Chirp Support if it's down.
// Runs free in your Google account. To stop it: Triggers (clock icon) > delete the trigger.
var CHIRP_CHECK = 'https://playchirp.com/admin?tick=1&k={$token}';
var CHIRP_HOME = 'https://playchirp.com/';
var SEND_TO = '{$to}';

function checkChirp() {
  var props = PropertiesService.getScriptProperties();
  var problem = '';
  try {
    var home = UrlFetchApp.fetch(CHIRP_HOME, {muteHttpExceptions: true, followRedirects: true});
    if (home.getResponseCode() !== 200) problem = 'The home page answered with error ' + home.getResponseCode() + '.';
    var r = UrlFetchApp.fetch(CHIRP_CHECK, {muteHttpExceptions: true, followRedirects: false});
    var body = r.getContentText();
    if (!problem && (r.getResponseCode() !== 200 || body.indexOf('chirp-ok') !== 0)) problem = 'The member system answered with error ' + r.getResponseCode() + ': ' + body.slice(0, 120);
  } catch (e) {
    problem = 'playchirp.com didn\\'t answer: ' + e;
  }
  var fails = problem ? Number(props.getProperty('fails') || 0) + 1 : 0;
  props.setProperty('fails', String(fails));
  var down = props.getProperty('down') === '1';
  if (fails === 2 && !down) {
    MailApp.sendEmail(SEND_TO, 'Chirp alert: playchirp.com looks down',
      'The site watcher couldn\\'t reach Chirp twice in a row (about 20 minutes).\\n\\n' + problem +
      '\\n\\nWhat to do:\\n1. Open https://playchirp.com on your phone. If it loads, it was a short blip.\\n' +
      '2. If it doesn\\'t, check SiteGround (Site Tools) or contact SiteGround support, or ask Claude to look.\\n\\nYou\\'ll get one more email when it\\'s back.');
    props.setProperty('down', '1');
    props.setProperty('downSince', new Date().toString());
  }
  if (!problem && down) {
    MailApp.sendEmail(SEND_TO, 'Chirp is back up', 'playchirp.com is answering again. It was down since ' + props.getProperty('downSince') + '.');
    props.setProperty('down', '0');
  }
}

// Run this once (select setup, press Run) to start the 10-minute checks.
function setup() {
  ScriptApp.getProjectTriggers().forEach(function (t) { ScriptApp.deleteTrigger(t); });
  ScriptApp.newTrigger('checkChirp').timeBased().everyMinutes(10).create();
  checkChirp();
}
JS;
}

// ------------------------------------------------------------------ Chirp Internal page

function alertsAdminPost(): string
{
    $do = (string) ($_POST['do'] ?? '');
    $s = chirpLocalSettings();
    if ($do === 'alerts_send_now') {
        $state = alertsState();
        $ok = digestMaybe($state, true);
        alertsSaveState($state);
        return $ok ? 'Sent today’s email to ' . alertsTo() . '. It can take a minute or two to arrive.' : 'The server didn’t accept the email. Try again in a minute.';
    }
    if ($do === 'alerts_save') {
        $to = trim((string) ($_POST['alerts_to'] ?? ''));
        if ($to !== '' && !filter_var($to, FILTER_VALIDATE_EMAIL)) return 'That email address doesn’t look right.';
        $s['alerts_to'] = $to === '' ? ALERTS_TO_DEFAULT : strtolower($to);
        $s['digest_off'] = empty($_POST['digest_on']);
        chirpSaveLocalSettings($s);
        return 'Saved. ' . ($s['digest_off'] ? 'The daily email is off. Urgent alerts still go to ' : 'The daily email and urgent alerts go to ') . $s['alerts_to'] . '.';
    }
    if ($do === 'alerts_newkey') {
        alertsToken(true, true);
        return 'Made a new watcher key. Copy the new script below into your Google Apps Script, or the watcher will start sending “looks down” emails.';
    }
    if ($do === 'alerts_test') {
        $state = alertsState();
        unset($state['sent']['test']);
        $ok = alertsSend($state, 'test', 60, 'test alert (nothing is wrong)', 'This is a test, sent from Chirp Internal so you can see what an urgent alert looks like. Nothing needs doing.');
        alertsSaveState($state);
        return $ok ? 'Test alert sent to ' . alertsTo() . '.' : 'The server didn’t accept the email. Try again in a minute.';
    }
    return '';
}

function alertsAdminView(string $notice): string
{
    alertsLoadOps();
    $h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $state = alertsState();
    $token = alertsToken(true);
    $on = alertsDigestOn();
    $o = hubIntro('Daily email and alerts', 'A short email every morning around 7 with what changed, and an alert only when something is urgent. Everything else waits for the morning email.');
    if ($notice !== '') $o .= '<div class="okmsg" role="status">' . $h($notice) . '</div>';
    $ping = (int) ($state['watcher_ping'] ?? 0);
    $watchOk = $ping > time() - 1800;
    $o .= '<div class="grid">'
        . opsTile('Daily email', $on ? 'On' : 'Off', ($on ? 'around 7 AM Pacific' : 'urgent alerts still on') . ', to ' . alertsTo(), $on ? 'mint' : '')
        . opsTile('Last daily email', ($state['digest_at'] ?? 0) ? opsDate((int) $state['digest_at'], 'D M j') : 'Not yet', ($state['digest_at'] ?? 0) ? 'at ' . opsDate((int) $state['digest_at'], 'g:i a') : 'goes out tomorrow morning', 'yellow')
        . opsTile('Site watcher', $ping ? ($watchOk ? 'Working' : 'Quiet') : 'Not set up', $ping ? 'last check ' . opsDate($ping, 'M j, g:i a') : 'set it up below (5 minutes)', $ping && $watchOk ? 'mint' : 'blush')
        . '</div>';
    $csrf = '<input type="hidden" name="csrf" value="' . $h($_SESSION['csrf'] ?? '') . '">';
    $o .= '<div class="row" style="gap:8px;flex-wrap:wrap;margin-top:12px">'
        . opsForm('alerts_send_now', 'Send today’s email now', '', 'btn sm')
        . opsForm('alerts_test', 'Send a test alert', '', 'btn sm ghost') . '</div>';

    $o .= '<h2>What sends an alert right away</h2><div class="todo">'
        . '<div class="todo-i urgent"><b>The site is down</b><span>The site watcher can’t reach playchirp.com twice in a row (about 20 minutes). You get one more email when it’s back.</span></div>'
        . '<div class="todo-i urgent"><b>Chat is down</b><span>Claude rejects the key, or ' . ALERTS_CHAT_ERRORS . '+ chat messages fail in a day (for example, the Claude account is out of credit).</span></div>'
        . '<div class="todo-i urgent"><b>A support message mentions safety</b><span>Words like suicide, self-harm or “not safe” in the Contact form. The crisis answer is already picked in the inbox.</span></div>'
        . '<div class="todo-i warn"><b>Several payments fail at once</b><span>' . ALERTS_FAILED_SPIKE . ' or more failed in 24 hours. One or two is normal (expired cards) and waits for the morning email.</span></div>'
        . '<div class="todo-i warn"><b>A bank dispute</b><span>Someone asks their bank to reverse a payment. There’s a deadline to answer in Stripe.</span></div>'
        . '</div><p class="note">Each alert is sent once, not over and over. Everything else (sign-ups, payments, trials ending, refunds, cancellations, new support requests) is in the morning email.</p>';

    $o .= '<h2>Settings</h2><div class="card"><form method="post">' . $csrf . '<input type="hidden" name="do" value="alerts_save">'
        . '<label style="display:flex;gap:8px;align-items:center;font-weight:700"><input type="checkbox" name="digest_on" value="1"' . ($on ? ' checked' : '') . '> Send the daily email every morning</label>'
        . '<label>Send the daily email and alerts to<input class="field" type="email" name="alerts_to" value="' . $h(alertsTo()) . '"></label>'
        . '<button class="btn sm">Save</button></form></div>';

    $o .= '<h2 id="watcher">Site watcher (free, in your Google account)</h2><div class="card">'
        . '<p>The site can’t tell you it’s down, so a tiny script in your Google account checks it every 10 minutes and emails you if it doesn’t answer. It’s free and uses the same Google account as your business spreadsheet. Claude can set it up for you.</p>'
        . '<ol class="sub" style="line-height:1.5"><li>Go to <a href="https://script.google.com/home/projects/create" target="_blank" rel="noopener">script.google.com ↗</a> and start a new project. Name it “Chirp site watcher”.</li><li>Delete what’s there, press Copy below, and paste.</li><li>Choose <b>setup</b> in the menu at the top, press <b>Run</b>, and allow it. (Google warns that the app isn’t verified because it’s your own script. Choose Advanced, then Go to Chirp site watcher.)</li><li>Come back here. Site watcher should say Working within 10 minutes.</li></ol>'
        . '<div class="codewrap">' . hubCopy(alertsWatcherScript($token), 'Copy the script') . '</div>'
        . '<div class="row" style="gap:8px;margin-top:8px;flex-wrap:wrap">' . opsForm('alerts_newkey', 'Make a new key', '', 'btn sm ghost', true) . '</div>'
        . '<p class="note">The script holds a private key that only lets it ask “are you OK?”. It can’t see members or money. If it ever leaks, press Make a new key and paste the script again.</p></div>';

    $o .= '<h2>Today’s email, as it would look now</h2>';
    try {
        $since = (int) ($state['digest_at'] ?? 0);
        if ($since < time() - 7 * 86400 || $since > time() - 3600) $since = time() - 86400;
        [$subj, , $html] = digestBuild($since, $state);
        $body = preg_replace('~^.*?<body[^>]*>|</body>.*$~s', '', $html);
        $o .= '<p class="sub"><b>Subject:</b> ' . $h($subj) . '</p><div class="mailprev">' . $body . '</div>';
    } catch (Throwable $e) {
        $o .= '<p class="note">The preview couldn’t be built right now.</p>';
    }
    $o .= '<h2>Recently sent</h2><div class="card">';
    $log = array_reverse($state['log'] ?? []);
    if (!$log) $o .= '<p class="sub">Nothing sent yet.</p>';
    foreach (array_slice($log, 0, 15) as $l) $o .= '<div class="gl-i"><b>' . ($l['kind'] === 'alert' ? '🔔 ' : '☀️ ') . $h($l['text']) . '</b><span class="sub">' . $h(opsDate((int) $l['t'], 'D M j, g:i a')) . '</span></div>';
    return $o . '</div>';
}
