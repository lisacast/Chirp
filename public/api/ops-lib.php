<?php
// Chirp Internal: run the whole business from one place.
// Overview, Members, Money (Stripe), Chirp Pro clinicians, Partners, the
// Business spreadsheet feed, Settings and keys, and Where things live.
// Included by admin.php after sign-in (the spreadsheet feed checks its own
// secret link instead). Reads accounts.sqlite, chirp-data files and Stripe.
declare(strict_types=1);

const OPS_KEY_EXPIRES_DEFAULT = '2026-12-26';
const OPS_STRIPE_TTL = 600; // refresh Stripe numbers at most every 10 minutes
const OPS_SHEET_TABS = [
    'summary' => 'Summary',
    'daily' => 'Daily activity',
    'members' => 'Members',
    'transactions' => 'Transactions',
    'monthly' => 'Monthly money',
    'gifts' => 'Gifts and group codes',
    'partners' => 'Partners',
    'pro' => 'Chirp Pro clinicians',
    'printables' => 'Printable partners',
    'review' => 'Review program',
    'freemonth' => 'Free-month codes',
];

function opsTz(): DateTimeZone { return new DateTimeZone('America/Los_Angeles'); }
function opsDate(?int $ts, string $f = 'M j, Y'): string { return $ts ? (new DateTime('@' . $ts))->setTimezone(opsTz())->format($f) : ''; }
function opsMoney(int $cents): string { return ($cents < 0 ? '-' : '') . '$' . number_format(abs($cents) / 100, 2); }
function opsH(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

// ------------------------------------------------------------------ data

/** Claude key expiry date (Y-m-d): saved in Settings, or the known date of the current key. */
function opsKeyExpires(): string
{
    $d = (string) (chirpLocalSettings()['anthropic_key_expires'] ?? '');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : OPS_KEY_EXPIRES_DEFAULT;
}

function opsDaysUntil(string $ymd): int
{
    $now = new DateTime('today', opsTz());
    $then = new DateTime($ymd, opsTz());
    return (int) $now->diff($then)->format('%r%a');
}

/** Every page of a Stripe list, up to $max items. */
function opsStripeList(string $path, array $params, int $max = 600): array
{
    $out = [];
    $params['limit'] = 100;
    while (count($out) < $max) {
        $r = chirpStripe('GET', $path, $params);
        foreach ($r['data'] ?? [] as $x) $out[] = $x;
        if (empty($r['has_more']) || empty($r['data'])) break;
        $params['starting_after'] = end($r['data'])['id'];
    }
    return $out;
}

function opsCacheFile(): string { return chirpDataDir() . '/ops-stripe-cache.json'; }

function opsForget(): void { @unlink(opsCacheFile()); }

/** Subscriptions and payments from Stripe, cached for 10 minutes. */
function opsStripe(bool $fresh = false): array
{
    $f = opsCacheFile();
    if (!$fresh && is_file($f) && filemtime($f) > time() - OPS_STRIPE_TTL) {
        $c = json_decode((string) file_get_contents($f), true);
        if (is_array($c)) return $c;
    }
    $res = ['ok' => false, 'error' => '', 'fetched' => time(), 'subs' => [], 'charges' => [], 'refunds' => [], 'disputes' => []];
    if ((chirpSettings()['stripe_secret_key'] ?? '') === '') {
        $res['error'] = 'Stripe isn’t connected yet. Paste your Stripe key in Settings and keys.';
        return $res;
    }
    try {
        foreach (opsStripeList('subscriptions', ['status' => 'all']) as $s) {
            $it = $s['items']['data'][0] ?? [];
            $price = $it['price'] ?? [];
            $qty = (int) ($it['quantity'] ?? 1);
            $res['subs'][$s['id']] = [
                'id' => $s['id'],
                'customer' => is_array($s['customer']) ? $s['customer']['id'] : (string) $s['customer'],
                'status' => (string) $s['status'],
                'interval' => (string) ($price['recurring']['interval'] ?? 'month'),
                'amount' => (int) ($price['unit_amount'] ?? 0) * $qty,
                'qty' => $qty,
                'cancel_at_end' => !empty($s['cancel_at_period_end']),
                'period_end' => (int) ($s['current_period_end'] ?? $it['current_period_end'] ?? 0),
                'trial_end' => (int) ($s['trial_end'] ?? 0),
                'created' => (int) $s['created'],
                'canceled_at' => (int) ($s['canceled_at'] ?? 0),
                'ended_at' => (int) ($s['ended_at'] ?? 0),
                'cancel_reason' => (string) ($s['cancellation_details']['feedback'] ?? ''),
                'cancel_comment' => mb_substr((string) ($s['cancellation_details']['comment'] ?? ''), 0, 300),
            ];
        }
        foreach (opsStripeList('charges', []) as $c) {
            $res['charges'][] = [
                'id' => $c['id'],
                'created' => (int) $c['created'],
                'amount' => (int) $c['amount'],
                'refunded' => (int) ($c['amount_refunded'] ?? 0),
                'status' => (string) $c['status'],
                'paid' => !empty($c['paid']),
                'customer' => is_array($c['customer'] ?? null) ? $c['customer']['id'] : (string) ($c['customer'] ?? ''),
                'email' => (string) ($c['billing_details']['email'] ?? $c['receipt_email'] ?? ''),
                'description' => (string) ($c['description'] ?? ''),
                'pi' => (string) ($c['payment_intent'] ?? ''),
                'fail' => (string) ($c['failure_message'] ?? ''),
            ];
        }
        // Refunds and disputes (bank chargebacks) for Money > At a glance, the daily email and alerts.
        // A missing permission on a restricted key only hides these two lists.
        try {
            foreach (opsStripeList('refunds', [], 300) as $r) {
                $res['refunds'][] = ['id' => $r['id'], 'created' => (int) $r['created'], 'amount' => (int) $r['amount'], 'status' => (string) ($r['status'] ?? ''), 'reason' => (string) ($r['reason'] ?? ''), 'charge' => is_array($r['charge'] ?? null) ? $r['charge']['id'] : (string) ($r['charge'] ?? '')];
            }
            foreach (opsStripeList('disputes', [], 200) as $d) {
                $res['disputes'][] = ['id' => $d['id'], 'created' => (int) $d['created'], 'amount' => (int) $d['amount'], 'status' => (string) $d['status'], 'reason' => (string) ($d['reason'] ?? ''), 'due' => (int) ($d['evidence_details']['due_by'] ?? 0), 'charge' => is_array($d['charge'] ?? null) ? $d['charge']['id'] : (string) ($d['charge'] ?? '')];
            }
        } catch (Throwable $e) {
            $res['extras_error'] = true;
        }
        $res['ok'] = true;
        @file_put_contents($f, json_encode($res), LOCK_EX);
        @chmod($f, 0600);
    } catch (Throwable $e) {
        $res['error'] = 'Stripe didn’t answer, or rejected the saved key. Check the key in Settings and keys.';
    }
    return $res;
}

/** Stripe customer id => who they are on Chirp. */
function opsCustomerMap(): array
{
    $m = [];
    try {
        foreach (chirpDb()->query('SELECT id, email, customer FROM users WHERE customer IS NOT NULL') as $u) $m[$u['customer']] = ['kind' => 'Membership', 'who' => $u['email'], 'user' => (int) $u['id']];
        foreach (giftDb()->query('SELECT kind, email, group_name, customer FROM sponsors WHERE customer IS NOT NULL') as $s) {
            $m[$s['customer']] = ['kind' => $s['kind'] === 'gift' ? 'Gift' : 'Group codes', 'who' => $s['email'] . ($s['group_name'] ? ' (' . $s['group_name'] . ')' : ''), 'user' => 0];
        }
    } catch (Throwable $e) {}
    return $m;
}

/** All member accounts with a plain-words status. */
function opsMembers(array $stripe): array
{
    try {
        $rows = giftDb()->query('SELECT u.*, s.kind AS sp_kind, s.group_name AS sp_group, s.name AS sp_name, s.email AS sp_email FROM users u LEFT JOIN seats t ON t.id = u.seat_id LEFT JOIN sponsors s ON s.id = t.sponsor_id ORDER BY u.id DESC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
    $subs = $stripe['subs'] ?? [];
    $out = [];
    foreach ($rows as $u) {
        $sub = $subs[$u['subscription'] ?? ''] ?? null;
        $comp = chirpIsComp($u['email']);
        $covered = !empty($u['seat_id']) && $u['sp_kind'];
        $st = (string) $u['status'];
        if ($sub) $st = $sub['status'];
        $label = match (true) {
            $comp => 'Free tester',
            $st === 'trialing' => 'Free trial',
            $st === 'active' => 'Paying',
            $st === 'past_due' || $st === 'unpaid' => 'Payment failed',
            $st === 'canceled' || $st === 'incomplete_expired' => 'Cancelled',
            $covered => $u['sp_kind'] === 'gift' ? 'Gift' : 'Group code',
            default => 'Didn’t finish sign-up',
        };
        if ($covered && !$comp && !in_array($st, ['trialing', 'active', 'past_due'], true)) $label = $u['sp_kind'] === 'gift' ? 'Gift' : 'Group code';
        $note = '';
        if ($label === 'Free trial') $note = 'Trial ends ' . opsDate((int) ($sub['trial_end'] ?? $u['trial_end']), 'M j');
        if ($sub && $sub['cancel_at_end'] && in_array($st, ['trialing', 'active'], true)) $note = 'Cancelled, access ends ' . opsDate($sub['period_end'], 'M j');
        if ($label === 'Paying' && $sub && !$sub['cancel_at_end']) $note = 'Renews ' . opsDate($sub['period_end'], 'M j');
        if ($comp && function_exists('reviewHasAccess') && reviewHasAccess((string) $u['email'])) $note = 'Review program until ' . reviewShortDate(reviewDates((string) (reviewFindByEmail((string) $u['email'])['start'] ?? ''))['end']);
        if ($comp && is_file(__DIR__ . '/freemonth-lib.php')) { require_once __DIR__ . '/freemonth-lib.php'; if (fmHasAccess((string) $u['email'])) $note = 'Free-month code until ' . fmShort(fmEnd((string) (fmByEmail((string) $u['email'])['start'] ?? ''))); }
        if ($covered) $note = trim($note . ' ' . ($u['sp_kind'] === 'gift' ? 'Paid by ' . $u['sp_email'] : 'Code from ' . ($u['sp_group'] ?: $u['sp_name'])));
        $out[] = [
            'id' => (int) $u['id'],
            'email' => $u['email'],
            'label' => $label,
            'note' => $note,
            'plan' => $u['plan'] === 'yearly' ? 'Yearly' : ($u['plan'] === 'monthly' ? 'Monthly' : ''),
            'joined' => (int) $u['created_at'],
            'customer' => (string) $u['customer'],
            'subscription' => (string) $u['subscription'],
            'stripe_status' => $st,
            'cancel_at_end' => (bool) ($sub['cancel_at_end'] ?? false),
            'comp' => $comp,
        ];
    }
    return $out;
}

function opsCount(array $members, string $label): int { return count(array_filter($members, fn($m) => $m['label'] === $label)); }

/** Monthly income from active subscriptions, as a monthly figure (yearly / 12). */
function opsMrr(array $stripe): int
{
    $t = 0;
    foreach ($stripe['subs'] ?? [] as $s) {
        if (!in_array($s['status'], ['active', 'past_due'], true) || $s['cancel_at_end']) continue;
        $t += $s['interval'] === 'year' ? intdiv($s['amount'], 12) : $s['amount'];
    }
    return $t;
}

/** Money by calendar month (Pacific): [ym => [gross, refunds, count, failed]]. */
function opsMonthly(array $stripe): array
{
    $m = [];
    foreach ($stripe['charges'] ?? [] as $c) {
        $k = opsDate($c['created'], 'Y-m');
        $m[$k] ??= ['gross' => 0, 'refunds' => 0, 'count' => 0, 'failed' => 0];
        if ($c['paid'] && $c['status'] === 'succeeded') { $m[$k]['gross'] += $c['amount']; $m[$k]['count']++; $m[$k]['refunds'] += $c['refunded']; }
        elseif ($c['status'] === 'failed') $m[$k]['failed']++;
    }
    krsort($m);
    return $m;
}

/** Plain words for Stripe's cancellation feedback codes. */
const OPS_CANCEL_REASONS = [
    'too_expensive' => 'Too expensive', 'missing_features' => 'Missing something they need', 'switched_service' => 'Switched to something else',
    'unused' => 'Not using it enough', 'customer_service' => 'Unhappy with support', 'too_complex' => 'Too hard to use',
    'low_quality' => 'Quality wasn’t right', 'other' => 'Other reason',
];
const OPS_DISPUTE_OPEN = ['warning_needs_response', 'needs_response'];

/**
 * Refunds, disputes and cancellations over the last $days days, in plain words:
 * the "at a glance" view so the owner rarely needs to open Stripe.
 */
function opsGlance(array $st, int $days = 30): array
{
    $since = time() - $days * 86400;
    $who = opsCustomerMap();
    $chargeWho = [];
    foreach ($st['charges'] ?? [] as $c) $chargeWho[$c['id']] = $who[$c['customer']]['who'] ?? $c['email'];
    $out = ['days' => $days, 'refunds' => [], 'refund_total' => 0, 'disputes_open' => [], 'disputes_recent' => [], 'cancels' => [],
        'trials_ended' => 0, 'trials_paid' => 0, 'paying_now' => 0, 'paying_lost' => 0, 'churn_pct' => null, 'extras_ok' => empty($st['extras_error'])];
    foreach ($st['refunds'] ?? [] as $r) {
        if ($r['created'] < $since || $r['status'] === 'failed' || $r['status'] === 'canceled') continue;
        $out['refunds'][] = $r + ['who' => $chargeWho[$r['charge']] ?? ''];
        $out['refund_total'] += $r['amount'];
    }
    foreach ($st['disputes'] ?? [] as $d) {
        $d['who'] = $chargeWho[$d['charge']] ?? '';
        if (in_array($d['status'], OPS_DISPUTE_OPEN, true)) $out['disputes_open'][] = $d;
        elseif ($d['created'] >= time() - 90 * 86400) $out['disputes_recent'][] = $d;
    }
    foreach ($st['subs'] ?? [] as $s) {
        $trialOver = $s['trial_end'] && $s['trial_end'] <= time();
        $ended = $s['status'] === 'canceled' ? ($s['ended_at'] ?: $s['canceled_at']) : 0;
        // Did this plan ever get past its free trial and get paid for?
        $wasPaying = !$s['trial_end'] || ($ended ? $ended > $s['trial_end'] + 3600 : $trialOver);
        if (in_array($s['status'], ['active', 'past_due'], true)) $out['paying_now']++;
        if ($s['trial_end'] >= $since && $trialOver) {
            $out['trials_ended']++;
            if ($wasPaying && $s['status'] !== 'incomplete_expired') $out['trials_paid']++;
        }
        if ($s['canceled_at'] >= $since && ($s['status'] === 'canceled' || $s['cancel_at_end'])) {
            $out['cancels'][] = [
                'who' => $who[$s['customer']]['who'] ?? '',
                'kind' => $who[$s['customer']]['kind'] ?? 'Membership',
                'when' => $s['canceled_at'],
                'plan' => $s['interval'] === 'year' ? 'Yearly' : 'Monthly',
                'stage' => $wasPaying ? 'Paying' : 'In free trial',
                'access_ends' => $s['status'] === 'canceled' ? $ended : $s['period_end'],
                'reason' => OPS_CANCEL_REASONS[$s['cancel_reason']] ?? '',
                'comment' => $s['cancel_comment'],
            ];
            if ($wasPaying && $s['status'] === 'canceled' && $ended >= $since) $out['paying_lost']++;
        }
    }
    usort($out['cancels'], fn($a, $b) => $b['when'] <=> $a['when']);
    usort($out['disputes_open'], fn($a, $b) => $a['due'] <=> $b['due']);
    $base = $out['paying_now'] + $out['paying_lost'];
    if ($base > 0) $out['churn_pct'] = round(100 * $out['paying_lost'] / $base, 1);
    return $out;
}

/** A Stripe dispute reason in plain words. */
function opsDisputeReason(string $r): string
{
    return ['fraudulent' => 'They say they didn’t make the payment', 'subscription_canceled' => 'They say they had cancelled', 'product_unacceptable' => 'They weren’t happy with Chirp',
        'product_not_received' => 'They say they didn’t get access', 'duplicate' => 'They say they were charged twice', 'credit_not_processed' => 'They say a refund never arrived',
        'unrecognized' => 'They don’t recognize the charge', 'general' => 'General complaint'][$r] ?? 'Other reason';
}

function opsPlusOrgs(): array
{
    if (!defined('CHIRP_PLUS')) define('CHIRP_PLUS', true);
    try {
        $a = require __DIR__ . '/plus-assets.php';
        $d = json_decode((string) ($a['orgs'] ?? ''), true);
        return is_array($d) ? $d : [];
    } catch (Throwable $e) {
        return [];
    }
}

/** Partner (Chirp+ / Pro+) apps with participant counts from chirp-data/plus/{org}.json. */
function opsPartners(): array
{
    $out = [];
    $week = (new DateTime('-7 days', opsTz()))->format('Y-m-d');
    foreach (opsPlusOrgs() as $id => $o) {
        $f = chirpDataDir() . '/plus/' . preg_replace('/[^a-z0-9-]/', '', (string) $id) . '.json';
        $d = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        $real = array_filter($d['participants'] ?? [], fn($p) => empty($p['sample']) && empty($p['demo']));
        $joined = count(array_filter($real, fn($p) => !empty($p['joined'])));
        $active = count(array_filter($real, fn($p) => ($p['lastSeen'] ?? '') >= $week));
        $mins = 0;
        foreach ($real as $p) foreach ($p['days'] ?? [] as $day) $mins += (int) (($day['seconds'] ?? 0) / 60);
        $out[] = ['id' => (string) $id, 'name' => (string) ($o['name'] ?? $id), 'parent' => (string) ($o['parent'] ?? ''), 'place' => (string) ($o['place'] ?? ''), 'demo' => !empty($o['demo']), 'added' => count($real), 'joined' => $joined, 'active7' => $active, 'minutes' => $mins];
    }
    return $out;
}

function opsSponsors(): array
{
    try {
        return giftDb()->query('SELECT s.*, (SELECT COUNT(*) FROM seats WHERE sponsor_id = s.id) AS codes, (SELECT COUNT(*) FROM seats WHERE sponsor_id = s.id AND user_id IS NOT NULL) AS joined FROM sponsors s WHERE s.status = "ready" ORDER BY s.id DESC')->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function opsClinicians(): array
{
    try {
        require_once __DIR__ . '/share-lib.php';
        $since = (new DateTime('-7 days', opsTz()))->format('Y-m-d');
        $st = shareDb()->prepare('SELECT v.id, v.kind, v.email, v.name, v.org, v.created_at,
            (SELECT COUNT(*) FROM share_links l WHERE l.viewer_id = v.id) AS clients,
            (SELECT COUNT(DISTINCT u.member_id) FROM share_links l JOIN share_usage u ON u.member_id = l.member_id WHERE l.viewer_id = v.id AND u.day >= ?) AS active7
            FROM share_viewers v ORDER BY v.id DESC');
        $st->execute([$since]);
        return $st->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

function opsPressOpen(): int
{
    if (!function_exists('pressList')) return 0;
    try { return count(array_filter(pressList(), fn($r) => in_array($r['status'] ?? 'new', ['new', 'editing'], true))); } catch (Throwable $e) { return 0; }
}

/** Day-by-day activity for the last $n days (Pacific). */
function opsDaily(int $n = 60): array
{
    $tz = opsTz();
    $from = (new DateTime('now', $tz))->modify('-' . ($n - 1) . ' days')->format('Y-m-d');
    $to = (new DateTime('now', $tz))->format('Y-m-d');
    $metrics = chirpReadMetrics($from, $to);
    $rows = [];
    for ($d = new DateTime($from, $tz); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) {
        $k = $d->format('Y-m-d');
        $rows[$k] = ['date' => $k, 'signups' => 0, 'gifts' => 0, 'groups' => 0, 'codes_used' => 0, 'payments' => 0, 'revenue' => 0, 'refunds' => 0,
            'active_devices' => (int) ($metrics[$k]['dau'] ?? 0), 'new_devices' => (int) ($metrics[$k]['new_device'] ?? 0), 'chats' => (int) ($metrics[$k]['chat_start'] ?? 0), 'safety_alerts' => (int) (($metrics[$k]['chat_risk:urgent'] ?? 0) + ($metrics[$k]['chat_ai_risk:urgent'] ?? 0))];
    }
    $day = fn(int $ts) => opsDate($ts, 'Y-m-d');
    try {
        foreach (chirpDb()->query('SELECT created_at FROM users') as $u) { $k = $day((int) $u['created_at']); if (isset($rows[$k])) $rows[$k]['signups']++; }
        foreach (giftDb()->query('SELECT kind, created_at FROM sponsors WHERE status = "ready"') as $s) { $k = $day((int) $s['created_at']); if (isset($rows[$k])) $rows[$k][$s['kind'] === 'gift' ? 'gifts' : 'groups']++; }
        foreach (giftDb()->query('SELECT redeemed_at FROM seats WHERE redeemed_at IS NOT NULL') as $s) { $k = $day((int) $s['redeemed_at']); if (isset($rows[$k])) $rows[$k]['codes_used']++; }
    } catch (Throwable $e) {}
    foreach (opsStripe()['charges'] ?? [] as $c) {
        $k = $day($c['created']);
        if (!isset($rows[$k]) || !$c['paid'] || $c['status'] !== 'succeeded') continue;
        $rows[$k]['payments']++;
        $rows[$k]['revenue'] += $c['amount'];
        $rows[$k]['refunds'] += $c['refunded'];
    }
    return array_reverse(array_values($rows));
}

// ------------------------------------------------------------------ the spreadsheet feed

function opsSheetToken(bool $create = false): string
{
    $s = chirpLocalSettings();
    $t = (string) ($s['sheet_token'] ?? '');
    if ($t === '' && $create) {
        $t = bin2hex(random_bytes(20));
        $s['sheet_token'] = $t;
        chirpSaveLocalSettings($s);
    }
    return $t;
}

function opsSheetUrl(string $tab, string $token): string
{
    return 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com') . '/admin?sheet=' . $tab . '&k=' . $token;
}

/** Rows for one spreadsheet tab (first row = headings). */
function opsSheetRows(string $tab): array
{
    $money = fn(int $c) => number_format($c / 100, 2, '.', '');
    $d = fn(?int $ts) => $ts ? opsDate($ts, 'Y-m-d') : '';
    switch ($tab) {
        case 'summary':
            $st = opsStripe();
            $m = opsMembers($st);
            $month = opsMonthly($st)[opsDate(time(), 'Y-m')] ?? ['gross' => 0, 'refunds' => 0, 'count' => 0, 'failed' => 0];
            $sp = opsSponsors();
            $partners = opsPartners();
            $keyDays = opsDaysUntil(opsKeyExpires());
            $ai = chirpCheckAnthropicKey(chirpAnthropicKey());
            $daily = opsDaily(7);
            $sum = fn(string $k) => array_sum(array_column($daily, $k));
            return [
                ['Item', 'Value', 'Notes'],
                ['Updated', (new DateTime('now', opsTz()))->format('D M j, g:i a'), 'Pacific time. Google refreshes this about once an hour.'],
                ['Paying members', opsCount($m, 'Paying'), 'Monthly and yearly plans being charged'],
                ['In free trial', opsCount($m, 'Free trial'), '14-day trials with a card on file'],
                ['Payment failed', opsCount($m, 'Payment failed'), 'Stripe is retrying; access continues for now'],
                ['Using a gift', opsCount($m, 'Gift'), 'Someone else pays'],
                ['Using a group code', opsCount($m, 'Group code'), 'A counselor, program or partner pays'],
                ['Free testers', opsCount($m, 'Free tester'), 'Emails on the free list in Settings'],
                ['Cancelled', opsCount($m, 'Cancelled'), ''],
                ['Started sign-up, didn’t finish', opsCount($m, 'Didn’t finish sign-up'), 'Good people to follow up with'],
                ['Monthly recurring income (USD)', $money(opsMrr($st)), 'Active plans; yearly counted as 1/12 a month'],
                ['Collected this month (USD)', $money($month['gross']), $month['count'] . ($month['count'] === 1 ? ' payment' : ' payments')],
                ['Refunded this month (USD)', $money($month['refunds']), ''],
                ['Failed payments this month', $month['failed'], ''],
                ['Gifts given', count(array_filter($sp, fn($s) => $s['kind'] === 'gift')), ''],
                ['Group code buyers', count(array_filter($sp, fn($s) => $s['kind'] !== 'gift')), 'Card-paying groups and invoiced partners'],
                ['Partner apps', count($partners), implode(', ', array_column($partners, 'name'))],
                ['Chirp Pro clinician accounts', count(opsClinicians()), ''],
                ['Sign-ups, last 7 days', $sum('signups'), ''],
                ['Chats, last 7 days', $sum('chats'), ''],
                ['Active devices, last 7 days (sum of daily)', $sum('active_devices'), ''],
                ['Safety alerts, last 7 days', $sum('safety_alerts'), 'Crisis card shown in chat'],
                ['Open press requests', opsPressOpen(), ''],
                ['Claude key', $ai === 'ok' ? 'Working' : ($ai === 'rejected' ? 'REJECTED: chat is down' : 'Could not check'), 'Expires ' . opsKeyExpires() . ' (' . $keyDays . ' days)'],
                ['Stripe', $st['ok'] ? 'Connected' : 'Not connected', $st['error']],
            ];
        case 'daily':
            $rows = [['Date', 'New accounts', 'Gifts bought', 'Group code buyers', 'Codes used', 'Payments', 'Collected (USD)', 'Refunded (USD)', 'Active devices', 'New devices', 'Chats', 'Safety alerts']];
            foreach (opsDaily(90) as $r) $rows[] = [$r['date'], $r['signups'], $r['gifts'], $r['groups'], $r['codes_used'], $r['payments'], $money($r['revenue']), $money($r['refunds']), $r['active_devices'], $r['new_devices'], $r['chats'], $r['safety_alerts']];
            return $rows;
        case 'members':
            $rows = [['Email', 'Status', 'Details', 'Plan', 'Joined', 'Stripe customer']];
            foreach (opsMembers(opsStripe()) as $m) $rows[] = [$m['email'], $m['label'], $m['note'], $m['plan'], $d($m['joined']), $m['customer']];
            return $rows;
        case 'transactions':
            $who = opsCustomerMap();
            $rows = [['Date', 'Amount (USD)', 'Refunded (USD)', 'Result', 'Type', 'Who', 'Stripe payment']];
            foreach (opsStripe()['charges'] ?? [] as $c) {
                $w = $who[$c['customer']] ?? ['kind' => 'Other', 'who' => $c['email']];
                $rows[] = [opsDate($c['created'], 'Y-m-d H:i'), $money($c['amount']), $money($c['refunded']), $c['status'] === 'succeeded' ? ($c['refunded'] >= $c['amount'] ? 'Refunded' : ($c['refunded'] ? 'Part refunded' : 'Paid')) : 'Failed', $w['kind'], $w['who'], $c['pi'] ?: $c['id']];
            }
            return $rows;
        case 'monthly':
            $rows = [['Month', 'Collected (USD)', 'Refunded (USD)', 'Net (USD)', 'Payments', 'Failed payments']];
            foreach (opsMonthly(opsStripe()) as $k => $v) $rows[] = [$k, $money($v['gross']), $money($v['refunds']), $money($v['gross'] - $v['refunds']), $v['count'], $v['failed']];
            return $rows;
        case 'gifts':
            $rows = [['Started', 'Type', 'Billing contact', 'Email', 'For', 'Plan', 'Codes', 'Joined', 'Billing status']];
            foreach (opsSponsors() as $s) $rows[] = [$d((int) $s['created_at']), ['gift' => 'Gift', 'group' => 'Group (card)', 'invoice' => 'Partner (invoice)'][$s['kind']] ?? $s['kind'], $s['name'], $s['email'], $s['kind'] === 'gift' ? ($s['recipient_name'] ?: 'one person') : $s['group_name'], $s['kind'] === 'invoice' ? 'Invoice' : ($s['plan'] === 'yearly' ? 'Yearly' : 'Monthly'), (int) $s['codes'], (int) $s['joined'], $s['kind'] === 'invoice' ? 'Invoice' : ($s['sub_status'] ?: 'Not started')];
            return $rows;
        case 'review':
            require_once __DIR__ . '/review-lib.php';
            return reviewSheetRows();
        case 'freemonth':
            require_once __DIR__ . '/freemonth-lib.php';
            return fmRows();
        case 'printables':
            require_once __DIR__ . '/printables-lib.php';
            return printablesSheetRows();
        case 'partners':
            $rows = [['Partner app', 'Organization', 'Place', 'Preview only', 'Participants added', 'Joined', 'Active last 7 days', 'Minutes practiced (120 days)']];
            foreach (opsPartners() as $p) $rows[] = [$p['name'], $p['parent'], $p['place'], $p['demo'] ? 'Yes' : 'No', $p['added'], $p['joined'], $p['active7'], $p['minutes']];
            foreach (opsSponsors() as $s) if ($s['kind'] === 'invoice') $rows[] = [$s['group_name'] . ' (group codes)', $s['name'], '', 'No', (int) $s['codes'], (int) $s['joined'], '', ''];
            return $rows;
        case 'pro':
            $rows = [['Name', 'Organization', 'Email', 'Type', 'Created', 'Linked clients', 'Clients active last 7 days']];
            foreach (opsClinicians() as $v) $rows[] = [$v['name'], $v['org'], $v['email'], $v['kind'] === 'plus' ? 'Partner staff' : 'Chirp Pro', $d((int) $v['created_at']), (int) $v['clients'], (int) $v['active7']];
            return $rows;
    }
    return [['Unknown tab']];
}

/** Public CSV for Google Sheets IMPORTDATA, guarded by the secret link. */
function opsServeSheet(string $tab, string $key): never
{
    $token = opsSheetToken();
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    if ($token === '' || !hash_equals($token, $key) || !isset(OPS_SHEET_TABS[$tab]) || chirpThrottle('sheet', 120)) {
        http_response_code(403);
        header('Content-Type: text/plain');
        echo 'This spreadsheet link is not valid. Get the current one from Chirp Internal > Business spreadsheet.';
        exit;
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: inline; filename="chirp-' . $tab . '.csv"');
    $out = fopen('php://output', 'w');
    foreach (opsSheetRows($tab) as $r) fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) && !is_numeric($v) ? "'" . $v : $v, $r));
    exit;
}

/** Download every tab as CSV files in one zip. */
function opsSheetZip(): never
{
    $tmp = tempnam(sys_get_temp_dir(), 'chirpx');
    $z = new ZipArchive();
    $z->open($tmp, ZipArchive::OVERWRITE);
    foreach (OPS_SHEET_TABS as $tab => $name) {
        $h = fopen('php://temp', 'w+');
        foreach (opsSheetRows($tab) as $r) fputcsv($h, $r);
        rewind($h);
        $z->addFromString('chirp-' . $tab . '.csv', (string) stream_get_contents($h));
    }
    $z->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="chirp-business-' . (new DateTime('now', opsTz()))->format('Y-m-d') . '.zip"');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

// ------------------------------------------------------------------ actions

function opsPost(): string
{
    $do = (string) ($_POST['do'] ?? '');
    $sure = ($_POST['sure'] ?? '') === '1';
    if ($do === 'ops_refresh') { opsForget(); return 'Fresh numbers loaded from Stripe.'; }
    if ($do === 'ops_sheet_new') {
        $s = chirpLocalSettings();
        $s['sheet_token'] = bin2hex(random_bytes(20));
        chirpSaveLocalSettings($s);
        return 'Made a new secret key. Copy it and paste it into the Setup tab of your spreadsheet; the old key no longer works.';
    }
    if (in_array($do, ['ops_pro_approve', 'ops_pro_pause', 'ops_pro_resume', 'ops_pro_setup', 'ops_pro_trial'], true)) {
        require_once __DIR__ . '/pro-account.php';
        $id = (int) ($_POST['viewer'] ?? 0);
        $v = proAcctGet($id);
        if (!$v) return 'That clinician wasn’t found.';
        switch ($do) {
            case 'ops_pro_approve':
                return proAcctApprove($id, (string) ($_POST['billing'] ?? 'card'));
            case 'ops_pro_pause':
                proAcctSet($id, ['status' => 'paused']);
                return "Paused {$v['name']}. They can sign in but can’t consult or see clients until you resume.";
            case 'ops_pro_resume':
                proAcctSet($id, ['status' => 'approved']);
                return "{$v['name']} is back on.";
            case 'ops_pro_trial':
                $end = max(time(), (int) $v['trial_end']) + 14 * 86400;
                proAcctSet($id, ['trial_end' => $end]);
                return "Added 14 days to {$v['name']}’s trial. It now ends " . opsDate($end, 'M j') . '.';
            case 'ops_pro_setup':
                $set = [];
                foreach (['call', 'walk', 'billing'] as $k) if (!empty($_POST['s_' . $k])) $set[$k] = 1;
                proAcctSet($id, ['setup' => json_encode($set), 'admin_note' => mb_substr(trim((string) ($_POST['admin_note'] ?? '')), 0, 2000)]);
                return "Saved setup notes for {$v['name']}.";
        }
    }
    if (in_array($do, ['ops_prog_approve', 'ops_prog_decline', 'ops_prog_survey_skip'], true)) {
        require_once __DIR__ . '/pro-account.php';
        $id = (int) ($_POST['viewer'] ?? 0);
        $v = proAcctGet($id);
        if (!$v) return 'That clinician wasn’t found.';
        if ($do === 'ops_prog_approve') return progApprove($id);
        if ($do === 'ops_prog_decline') return progDecline($id, !empty($_POST['send']));
        progDb()->prepare('UPDATE share_viewers SET survey_due = ? WHERE id = ?')->execute([time() + 14 * 86400, $id]);
        return "Gave {$v['name']} two more weeks for the survey.";
    }
    if ($do === 'ops_prog_remind') {
        require_once __DIR__ . '/pro-account.php';
        $n = progReminders(true);
        return $n ? "Sent {$n} reminder email" . ($n === 1 ? '' : 's') . '.' : 'Nobody needs a reminder right now.';
    }
    if ($do === 'ops_pro_remove') {
        if (!$sure) return 'Tick “Yes, I’m sure” first.';
        require_once __DIR__ . '/share-lib.php';
        $id = (int) ($_POST['viewer'] ?? 0);
        shareDb()->prepare('DELETE FROM share_links WHERE viewer_id = ?')->execute([$id]);
        shareDb()->prepare('DELETE FROM share_viewers WHERE id = ?')->execute([$id]);
        return 'Removed that clinician account and its client links.';
    }
    $id = (int) ($_POST['member'] ?? 0);
    $st = chirpDb()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) return 'That member wasn’t found.';
    $email = $u['email'];
    try {
        switch ($do) {
            case 'ops_tester_on':
            case 'ops_tester_off':
                $s = chirpLocalSettings();
                $list = array_values(array_filter((array) ($s['comp_emails'] ?? []), fn($e) => chirpNormEmail($e) !== chirpNormEmail($email)));
                if ($do === 'ops_tester_on') $list[] = chirpNormEmail($email);
                $s['comp_emails'] = $list;
                chirpSaveLocalSettings($s);
                return $do === 'ops_tester_on' ? "$email now has free access." : "$email is off the free list.";
            case 'ops_cancel_end':
            case 'ops_resume':
                if (!$u['subscription']) return "$email has no plan to change.";
                chirpStripe('POST', 'subscriptions/' . $u['subscription'], ['cancel_at_period_end' => $do === 'ops_cancel_end' ? 'true' : 'false']);
                chirpRefreshSubscription($u);
                opsForget();
                return $do === 'ops_cancel_end' ? "Cancelled {$email}’s plan. They keep access until the end of the time they’ve paid for, and won’t be charged again." : "{$email}’s plan will renew again as normal.";
            case 'ops_cancel_now':
                if (!$sure) return 'Tick “Yes, I’m sure” first.';
                if (!$u['subscription']) return "$email has no plan to cancel.";
                chirpStripe('DELETE', 'subscriptions/' . $u['subscription']);
                chirpRefreshSubscription($u);
                opsForget();
                return "Ended {$email}’s plan right now. Access stops today. No refund was made; use Refund if one is owed.";
            case 'ops_refund':
                if (!$sure) return 'Tick “Yes, I’m sure” first.';
                if (!$u['customer']) return "$email has never paid, so there’s nothing to refund.";
                $c = chirpStripe('GET', 'charges', ['customer' => $u['customer'], 'limit' => 5]);
                foreach ($c['data'] ?? [] as $ch) {
                    if (!empty($ch['paid']) && ($ch['status'] ?? '') === 'succeeded' && (int) $ch['amount_refunded'] < (int) $ch['amount']) {
                        chirpStripe('POST', 'refunds', ['charge' => $ch['id'], 'reason' => 'requested_by_customer']);
                        opsForget();
                        return 'Refunded ' . opsMoney((int) $ch['amount'] - (int) $ch['amount_refunded']) . " to $email (payment of " . opsDate((int) $ch['created']) . '). Stripe emails them a receipt. If they shouldn’t be charged again, cancel the plan too.';
                    }
                }
                return "No payment from $email is left to refund.";
            case 'ops_delete':
                if (!$sure) return 'Tick “Yes, I’m sure” first.';
                if (in_array($u['status'], ['trialing', 'active', 'past_due'], true)) return "Cancel {$email}’s plan with “End now” first, then delete the account.";
                $db = chirpDb();
                $db->prepare('DELETE FROM sessions WHERE user_id = ?')->execute([$id]);
                $db->prepare('DELETE FROM resets WHERE user_id = ?')->execute([$id]);
                try {
                    require_once __DIR__ . '/share-lib.php';
                    foreach (['share_links', 'share_usage', 'share_codes'] as $t) shareDb()->prepare("DELETE FROM $t WHERE member_id = ?")->execute([$id]);
                } catch (Throwable $e) {}
                $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                return "Deleted {$email}’s Chirp account. Their Stripe receipts stay in Stripe, as tax records require.";
        }
    } catch (Throwable $e) {
        return 'Stripe didn’t accept that change. Try again, or do it in Stripe directly.';
    }
    return '';
}

// ------------------------------------------------------------------ views

function opsTile(string $label, $value, string $sub = '', string $tone = ''): string
{
    return '<div class="card' . ($tone ? ' tone-' . $tone : '') . '"><div class="k">' . opsH($label) . '</div><div class="big">' . opsH((string) $value) . '</div>' . ($sub !== '' ? '<div class="sub">' . opsH($sub) . '</div>' : '') . '</div>';
}

function opsForm(string $do, string $label, string $extra = '', string $cls = 'btn sm ghost', bool $confirm = false): string
{
    $o = '<form method="post" class="opsf"><input type="hidden" name="csrf" value="' . opsH($_SESSION['csrf'] ?? '') . '"><input type="hidden" name="do" value="' . opsH($do) . '">' . $extra;
    if ($confirm) $o .= '<label class="sure"><input type="checkbox" name="sure" value="1" required> Yes, I’m sure</label>';
    return $o . '<button class="' . $cls . '">' . opsH($label) . '</button></form>';
}

function opsNotice(): string
{
    $n = (string) ($GLOBALS['hubNotice'] ?? '');
    return $n !== '' ? '<div class="okmsg" role="status">' . opsH($n) . '</div>' : '';
}

function opsView(string $view): string
{
    return match ($view) {
        'home' => opsHome(),
        'members' => opsMembersView(),
        'money' => opsMoneyView(),
        'pro' => opsProView(),
        'partners' => opsPartnersView(),
        'sheet' => opsSheetView(),
        'settings' => opsSettingsView(),
        'links' => opsLinksView(),
        'manual' => opsManualView(),
        default => '',
    };
}

function opsHome(): string
{
    $st = opsStripe();
    $m = opsMembers($st);
    $month = opsMonthly($st)[opsDate(time(), 'Y-m')] ?? ['gross' => 0, 'refunds' => 0, 'count' => 0, 'failed' => 0];
    $sp = opsSponsors();
    $partners = opsPartners();
    $clin = opsClinicians();
    $daily = opsDaily(7);
    $sum = fn(string $k) => array_sum(array_column($daily, $k));
    $keyDays = opsDaysUntil(opsKeyExpires());
    $ai = chirpCheckAnthropicKey(chirpAnthropicKey());

    $todo = [];
    if ($ai === 'rejected') $todo[] = ['urgent', 'Chat is down: Claude is rejecting the key.', 'Get a new key at console.anthropic.com and paste it in Settings and keys.', 'settings'];
    elseif ($keyDays <= 14) $todo[] = [$keyDays <= 3 ? 'urgent' : 'warn', 'The Claude key expires in ' . max(0, $keyDays) . ' day' . ($keyDays === 1 ? '' : 's') . ' (' . (new DateTime(opsKeyExpires()))->format('M j') . ').', 'Make a new key now and paste it in Settings and keys, so chat never stops.', 'settings'];
    if (function_exists('supportCounts')) {
        $sc = supportCounts();
        if ($sc['urgent']) $todo[] = ['urgent', $sc['urgent'] . ' support ' . ($sc['urgent'] === 1 ? 'request mentions' : 'requests mention') . ' safety.', 'Reply first with the crisis answer: 988, HOME to 741741, or 911.', 'inbox'];
        elseif ($sc['new']) $todo[] = ['warn', $sc['new'] . ' new support ' . ($sc['new'] === 1 ? 'request' : 'requests') . ' to answer.', 'Open each one, pick a ready answer or write your own, and send.', 'inbox'];
    }
    if (is_file(__DIR__ . '/pro-account.php')) {
        require_once __DIR__ . '/pro-account.php';
        $pp = proPendingCount();
        if ($pp) $todo[] = ['warn', $pp . ' Chirp Pro ' . ($pp === 1 ? 'clinician is' : 'clinicians are') . ' waiting for setup.', 'Email or call them, walk them through Chirp Pro, then press Approve.', 'pro'];
    }
    if (!$st['ok']) $todo[] = ['urgent', 'Stripe isn’t connected.', 'Sign-ups and payments need it. Paste your Stripe key in Settings and keys.', 'settings'];
    $failed = opsCount($m, 'Payment failed');
    if ($failed) $todo[] = ['warn', $failed . ' member' . ($failed === 1 ? '’s' : 's’') . ' payment failed.', 'Stripe retries for you. If someone writes in, send the “update your card” answer from Support answers.', 'members'];
    $disp = count(array_filter($st['disputes'] ?? [], fn($d) => in_array($d['status'], OPS_DISPUTE_OPEN, true)));
    if ($disp) $todo[] = ['urgent', $disp . ' bank dispute' . ($disp === 1 ? ' needs' : 's need') . ' an answer.', 'Someone asked their bank to reverse a payment. Answer in Stripe before the deadline, or the bank decides for them.', 'money'];
    $soon = 0;
    foreach ($st['subs'] ?? [] as $s) if ($s['status'] === 'trialing' && !$s['cancel_at_end'] && $s['trial_end'] > time() && $s['trial_end'] < time() + 3 * 86400) $soon++;
    if ($soon) $todo[] = ['info', $soon . ' free trial' . ($soon === 1 ? ' turns into a paid plan' : 's turn into paid plans') . ' in the next 3 days.', 'Nothing to do unless someone asks. Stripe charges them automatically.', 'members'];
    $press = opsPressOpen();
    if ($press) $todo[] = ['warn', $press . ' press request' . ($press === 1 ? ' is' : 's are') . ' waiting.', 'Read the draft, edit it if needed, and send it from support@playchirp.com.', 'press'];
    $alerts = $sum('safety_alerts');
    if ($alerts) $todo[] = ['info', $alerts . ' chat' . ($alerts === 1 ? '' : 's') . ' showed the crisis card this week.', 'Chirp handled it in the moment (988, text HOME to 741741, 911). Chats are never saved, so there is nobody to contact.', 'numbers'];
    $now = new DateTime('now', opsTz());
    if ($now->format('m-d') >= '12-15' || $now->format('d') >= '22') $todo[] = ['info', 'Time to plan next month’s Facebook and LinkedIn posts.', 'Facebook schedules up to 29 days ahead. Ask Claude to load the next batch.', 'social'];
    if (!$todo) $todo[] = ['ok', 'Nothing needs you right now.', 'Chat, payments and sign-ups are all working.', ''];

    $o = hubIntro('Overview', 'Everything about Chirp on one page: who’s a member, the money coming in, partners, and anything that needs you today. Numbers from Stripe refresh every 10 minutes.', opsForm('ops_refresh', '↻ Refresh now'));
    $o .= opsNotice();
    $o .= '<h2>Needs your attention</h2><div class="todo">';
    foreach ($todo as [$tone, $title, $what, $link]) {
        $o .= '<div class="todo-i ' . $tone . '"><b>' . opsH($title) . '</b><span>' . opsH($what) . '</span>' . ($link ? '<a href="/admin?view=' . $link . '">Open ' . opsH(HUB_VIEWS[$link][1] ?? '') . ' →</a>' : '') . '</div>';
    }
    $o .= '</div>';
    $o .= '<h2>Members</h2><div class="grid">'
        . opsTile('Paying', opsCount($m, 'Paying'), 'monthly and yearly plans', 'mint')
        . opsTile('In free trial', opsCount($m, 'Free trial'), 'card on file, 14 days', 'sky')
        . opsTile('Gift or group code', opsCount($m, 'Gift') + opsCount($m, 'Group code'), 'someone else pays', 'lilac')
        . opsTile('Free testers', opsCount($m, 'Free tester'), 'on your free list', 'yellow')
        . opsTile('Cancelled', opsCount($m, 'Cancelled'), 'past members')
        . opsTile('Didn’t finish sign-up', opsCount($m, 'Didn’t finish sign-up'), 'made an account, no plan')
        . '</div>';
    $o .= '<h2>Money</h2><div class="grid">'
        . opsTile('Monthly recurring', opsMoney(opsMrr($st)), 'active plans, yearly ÷ 12', 'mint')
        . opsTile('Collected this month', opsMoney($month['gross']), $month['count'] . ($month['count'] === 1 ? ' payment' : ' payments'), 'mint')
        . opsTile('Refunded this month', opsMoney($month['refunds']), $month['failed'] . ($month['failed'] === 1 ? ' failed payment' : ' failed payments'))
        . opsTile('Gifts given', count(array_filter($sp, fn($s) => $s['kind'] === 'gift')), 'one person each', 'blush')
        . opsTile('Group code buyers', count(array_filter($sp, fn($s) => $s['kind'] !== 'gift')), array_sum(array_map(fn($s) => $s['kind'] !== 'gift' ? (int) $s['joined'] : 0, $sp)) . ' people covered', 'blush')
        . '</div>';
    $o .= '<h2>Last 7 days</h2><div class="grid">'
        . opsTile('New accounts', $sum('signups'), 'made an account')
        . opsTile('Chats', $sum('chats'), 'conversations started')
        . opsTile('Active devices', $sum('active_devices'), 'daily totals added up')
        . opsTile('Chirp Pro clinicians', count($clin), array_sum(array_column($clin, 'clients')) . ' linked clients')
        . opsTile('Partner apps', count($partners), array_sum(array_column($partners, 'joined')) . ' participants joined')
        . opsTile('Claude key', $ai === 'ok' ? 'Working' : ($ai === 'rejected' ? 'Rejected' : 'Unknown'), 'expires ' . (new DateTime(opsKeyExpires()))->format('M j, Y'), $ai === 'ok' ? 'mint' : 'blush')
        . '</div>';
    if ($st['error']) $o .= '<p class="note">' . opsH($st['error']) . '</p>';
    return $o;
}

function opsMembersView(): string
{
    $st = opsStripe();
    $m = opsMembers($st);
    $q = strtolower(trim((string) ($_GET['q'] ?? '')));
    if ($q !== '') $m = array_values(array_filter($m, fn($x) => str_contains(strtolower((string) $x['email']), $q)));
    $labels = ['Paying', 'Free trial', 'Payment failed', 'Gift', 'Group code', 'Free tester', 'Cancelled', 'Didn’t finish sign-up'];
    $o = hubIntro('Members', 'Everyone with a Chirp account. Search by email, then open a person to cancel, refund, give free access or delete their account. Chirp never stores chats, so there is nothing else to see.', hubSearch('Search by email or status'));
    $o .= opsNotice();
    $o .= '<div class="chips">';
    foreach ($labels as $l) $o .= '<span class="chip">' . opsH($l) . ' <b>' . opsCount($m, $l) . '</b></span>';
    $o .= '</div>';
    if ($q !== '') $o .= '<p class="sub">Showing accounts matching “' . opsH($q) . '”. <a href="/admin?view=members">Show everyone</a></p>';
    if ($q === '') $o .= opsWatchSection();
    if (!$m) return $o . '<div class="card" style="margin-top:16px"><p>' . ($q !== '' ? 'No account with that email.' : 'No member accounts yet.') . '</p></div>';
    $o .= '<div class="mlist">';
    foreach ($m as $x) {
        $tone = ['Paying' => 'ok', 'Free trial' => 'info', 'Payment failed' => 'urgent', 'Cancelled' => 'muted', 'Didn’t finish sign-up' => 'muted'][$x['label']] ?? 'warn';
        $hid = '<input type="hidden" name="member" value="' . $x['id'] . '">';
        $acts = '';
        if (in_array($x['stripe_status'], ['trialing', 'active', 'past_due'], true)) {
            $acts .= $x['cancel_at_end'] ? opsForm('ops_resume', 'Undo cancel', $hid) : opsForm('ops_cancel_end', 'Cancel at end of paid time', $hid);
            $acts .= opsForm('ops_cancel_now', 'End plan now', $hid, 'btn sm ghost', true);
        }
        if ($x['customer']) $acts .= opsForm('ops_refund', 'Refund last payment', $hid, 'btn sm ghost', true);
        $acts .= $x['comp'] ? opsForm('ops_tester_off', 'Remove free access', $hid) : opsForm('ops_tester_on', 'Give free access', $hid);
        if (!in_array($x['stripe_status'], ['trialing', 'active', 'past_due'], true)) $acts .= opsForm('ops_delete', 'Delete account', $hid, 'btn sm danger', true);
        if ($x['customer']) $acts .= '<a class="btn sm ghost" href="https://dashboard.stripe.com/customers/' . opsH($x['customer']) . '" target="_blank" rel="noopener">Open in Stripe ↗</a>';
        $o .= '<details class="card item mrow"><summary><span class="pill ' . $tone . '">' . opsH($x['label']) . '</span><b class="em">' . opsH($x['email']) . '</b><span class="sub">' . opsH(trim($x['plan'] . ' · joined ' . opsDate($x['joined'], 'M j, Y'), ' ·')) . ($x['note'] ? ' · ' . opsH($x['note']) : '') . '</span></summary><div class="acts">' . $acts . '</div></details>';
    }
    $o .= '</div><p class="note">“Cancel at end of paid time” is the normal way to cancel: no more charges, and access lasts until the period they paid for ends. Use “End plan now” only for safety reasons (for example someone under 13). Refunds go back to the card in 5 to 10 days.</p>';
    return $o;
}

function opsMoneyView(): string
{
    $st = opsStripe();
    $who = opsCustomerMap();
    $mon = opsMonthly($st);
    $o = hubIntro('Money', 'Payments from Stripe: what came in, refunds, and failed charges, newest first. Members pay $4.99 a month or $49.99 a year after a 14-day trial; gifts and group codes are charged per person.', '<div class="row">' . opsForm('ops_refresh', '↻ Refresh now') . '<a class="btn ghost sm" href="https://dashboard.stripe.com/payments" target="_blank" rel="noopener">Open Stripe ↗</a></div>');
    $o .= opsNotice();
    if (!$st['ok']) return $o . '<div class="err">' . opsH($st['error']) . '</div>';
    $o .= '<div class="grid">' . opsTile('Monthly recurring', opsMoney(opsMrr($st)), 'active plans, yearly ÷ 12', 'mint');
    $thisM = $mon[opsDate(time(), 'Y-m')] ?? ['gross' => 0, 'refunds' => 0, 'count' => 0, 'failed' => 0];
    $o .= opsTile('Collected this month', opsMoney($thisM['gross']), $thisM['count'] . ($thisM['count'] === 1 ? ' payment' : ' payments'), 'mint') . opsTile('Refunded this month', opsMoney($thisM['refunds'])) . opsTile('Failed this month', $thisM['failed'], 'Stripe retries automatically') . '</div>';
    $o .= opsGlanceSection(opsGlance($st));
    $o .= '<h2>By month</h2><div class="tablewrap"><table><thead><tr><th>Month</th><th>Collected</th><th>Refunded</th><th>Net</th><th>Payments</th><th>Failed</th></tr></thead><tbody>';
    foreach ($mon as $k => $v) $o .= '<tr><td>' . opsH((new DateTime($k . '-01'))->format('F Y')) . '</td><td>' . opsMoney($v['gross']) . '</td><td>' . opsMoney($v['refunds']) . '</td><td><b>' . opsMoney($v['gross'] - $v['refunds']) . '</b></td><td>' . $v['count'] . '</td><td>' . $v['failed'] . '</td></tr>';
    if (!$mon) $o .= '<tr><td colspan="6">No payments yet. Trials turn into the first payments 14 days after people join.</td></tr>';
    $o .= '</tbody></table></div><h2>Every payment</h2><div class="tablewrap"><table><thead><tr><th>When</th><th>Amount</th><th>Result</th><th>Type</th><th>Who</th><th></th></tr></thead><tbody>';
    foreach (array_slice($st['charges'], 0, 300) as $c) {
        $w = $who[$c['customer']] ?? ['kind' => 'Other', 'who' => $c['email']];
        $res = $c['status'] === 'succeeded' ? ($c['refunded'] >= $c['amount'] ? 'Refunded' : ($c['refunded'] ? 'Part refunded' : 'Paid')) : 'Failed';
        $o .= '<tr><td>' . opsDate($c['created'], 'M j, g:i a') . '</td><td>' . opsMoney($c['amount']) . '</td><td><span class="pill ' . ($res === 'Paid' ? 'ok' : ($res === 'Failed' ? 'urgent' : 'muted')) . '">' . $res . '</span>' . ($c['fail'] ? '<br><span class="sub">' . opsH($c['fail']) . '</span>' : '') . '</td><td>' . opsH($w['kind']) . '</td><td>' . opsH($w['who']) . '</td><td><a href="https://dashboard.stripe.com/payments/' . opsH($c['pi'] ?: $c['id']) . '" target="_blank" rel="noopener">Stripe ↗</a></td></tr>';
    }
    if (!$st['charges']) $o .= '<tr><td colspan="6">No payments yet.</td></tr>';
    return $o . '</tbody></table></div><p class="note">Updated ' . opsDate((int) $st['fetched'], 'M j, g:i a') . ' Pacific. Payouts to your bank, fees and tax forms are in Stripe under Balances and Reports.</p>';
}

/** Money > At a glance: refunds, disputes and cancellations, so Stripe rarely needs opening. */
function opsGlanceSection(array $g): string
{
    $o = '<h2>At a glance: last ' . $g['days'] . ' days</h2>';
    if (!$g['extras_ok']) $o .= '<p class="note">Stripe didn’t share refunds and disputes with the saved key. If you use a restricted key, give it read access to Refunds and Disputes in Stripe.</p>';
    $trialRate = $g['trials_ended'] ? round(100 * $g['trials_paid'] / $g['trials_ended']) . '%' : '–';
    $o .= '<div class="grid">'
        . opsTile('Disputes to answer', count($g['disputes_open']), count($g['disputes_open']) ? 'answer by the date shown below' : 'none open', count($g['disputes_open']) ? 'blush' : 'mint')
        . opsTile('Refunds', count($g['refunds']), opsMoney($g['refund_total']) . ' given back')
        . opsTile('Cancellations', count($g['cancels']), $g['paying_lost'] . ' paying plan' . ($g['paying_lost'] === 1 ? '' : 's') . ' ended')
        . opsTile('Paying plans lost', $g['churn_pct'] === null ? '–' : $g['churn_pct'] . '%', 'of paying plans (called churn)')
        . opsTile('Trials that became paid', $trialRate, $g['trials_paid'] . ' of ' . $g['trials_ended'] . ' trials that ended', 'sky')
        . '</div>';
    if ($g['disputes_open']) {
        $o .= '<div class="err" role="alert" style="margin-top:12px"><b>A bank dispute needs an answer.</b> When someone asks their bank to reverse a payment, Stripe holds the money until you reply. Open it in Stripe, add what you know (sign-up date, trial, their emails), and submit before the date shown. If you don’t answer, the bank decides for them.</div>';
        $o .= '<div class="tablewrap"><table><thead><tr><th>Answer by</th><th>Amount</th><th>Who</th><th>Why</th><th></th></tr></thead><tbody>';
        foreach ($g['disputes_open'] as $d) $o .= '<tr><td><b>' . opsH(opsDate($d['due'], 'M j, g:i a')) . '</b></td><td>' . opsMoney($d['amount']) . '</td><td>' . opsH($d['who']) . '</td><td>' . opsH(opsDisputeReason($d['reason'])) . '</td><td><a href="https://dashboard.stripe.com/disputes/' . opsH($d['id']) . '" target="_blank" rel="noopener">Answer in Stripe ↗</a></td></tr>';
        $o .= '</tbody></table></div>';
    }
    $o .= '<div class="glance2"><div class="card"><div class="k">Cancellations</div>';
    if (!$g['cancels']) $o .= '<p class="sub">Nobody cancelled in the last ' . $g['days'] . ' days.</p>';
    foreach (array_slice($g['cancels'], 0, 12) as $c) {
        $o .= '<div class="gl-i"><b>' . opsH($c['who'] ?: 'Someone') . '</b><span class="sub">' . opsH($c['plan'] . ' · ' . $c['stage'] . ' · cancelled ' . opsDate($c['when'], 'M j') . ($c['access_ends'] > time() ? ' · access until ' . opsDate($c['access_ends'], 'M j') : '')) . '</span>'
            . ($c['reason'] !== '' || $c['comment'] !== '' ? '<span class="gl-why">“' . opsH(trim($c['reason'] . ($c['comment'] !== '' ? ($c['reason'] !== '' ? '. ' : '') . 'They wrote: ' . $c['comment'] : ''))) . '”</span>' : '') . '</div>';
    }
    $o .= '</div><div class="card"><div class="k">Refunds</div>';
    if (!$g['refunds']) $o .= '<p class="sub">No refunds in the last ' . $g['days'] . ' days.</p>';
    foreach (array_slice($g['refunds'], 0, 12) as $r) {
        $o .= '<div class="gl-i"><b>' . opsMoney($r['amount']) . ' to ' . opsH($r['who'] ?: 'a customer') . '</b><span class="sub">' . opsH(opsDate($r['created'], 'M j') . ($r['status'] === 'pending' ? ' · on its way' : '') . ($r['reason'] === 'duplicate' ? ' · charged twice' : ($r['reason'] === 'fraudulent' ? ' · fraud' : ''))) . '</span></div>';
    }
    if ($g['disputes_recent']) {
        $o .= '<div class="k" style="margin-top:14px">Closed disputes (90 days)</div>';
        foreach ($g['disputes_recent'] as $d) $o .= '<div class="gl-i"><b>' . opsMoney($d['amount']) . ' · ' . opsH(['won' => 'You won', 'lost' => 'Bank sided with them', 'warning_closed' => 'Closed', 'under_review' => 'Bank is reviewing', 'warning_under_review' => 'Bank is reviewing'][$d['status']] ?? $d['status']) . '</b><span class="sub">' . opsH($d['who'] . ' · ' . opsDate($d['created'], 'M j')) . '</span></div>';
    }
    $o .= '</div></div><p class="note">“Paying plans lost” counts plans that had been paid for and ended in the last ' . $g['days'] . ' days, out of all paying plans. Cancelling during the free trial isn’t counted there; it shows in “Trials that became paid”. Reasons appear when people pick one while cancelling.</p>';
    return $o;
}

function opsProView(): string
{
    require_once __DIR__ . '/pro-account.php';
    $all = proAcctList();
    $waiting = array_values(array_filter($all, fn($v) => $v['status'] === 'requested' && (int) $v['program'] !== 1));
    $working = array_values(array_filter($all, fn($v) => $v['status'] !== 'requested' && $v['status'] !== 'declined'));
    $o = hubIntro('Chirp Pro clinicians', 'Therapists, counselors and clinics using Chirp Pro. You set up each one before they consult, link clients or pay.', '<div class="row"><a class="btn sm" href="/pro" target="_blank" rel="noopener">Open the Chirp Pro page ↗</a><a class="btn ghost sm" href="/pro?do=selftest" target="_blank" rel="noopener">Check Pro is working ↗</a></div>');
    $o .= opsNotice();
    $trials = count(array_filter($working, fn($v) => proAcctState($v) === 'trial'));
    $paying = count(array_filter($working, fn($v) => proAcctState($v) === 'active' && $v['billing'] !== 'comp'));
    $o .= '<div class="grid">' . opsTile('Waiting for setup', count($waiting), 'New requests', count($waiting) ? 'blush' : '') . opsTile('In free trial', $trials) . opsTile('Paying', $paying, 'Card or invoice') . opsTile('Linked clients', array_sum(array_map(fn($v) => (int) $v['clients'], $all))) . '</div>';
    $o .= '<div class="card tone-yellow" style="margin:16px 0"><h3>How onboarding works</h3><ol><li>A clinician requests setup on playchirp.com/pro. You get an email, and they get a “we’ll be in touch” email.</li><li>Book a short setup call and walk them through Chirp Pro. Tick the steps below as you go.</li><li>Press <b>Approve</b> and choose how they pay. Their 14-day trial starts and the welcome email goes out.</li><li>Card: they choose monthly or yearly inside Chirp Pro and aren’t charged until the trial ends. Invoice (5+ clinicians): you send the invoice. Free: no billing.</li></ol></div>';
    $pr = PRO_PRACTICE_LABELS;
    $card = function (array $v) use ($pr): string {
        $state = proAcctState($v);
        $setup = json_decode((string) $v['setup'], true) ?: [];
        $hid = '<input type="hidden" name="viewer" value="' . (int) $v['id'] . '">';
        if ($state === 'program' || $state === 'survey' || ((int) $v['program'] === 1 && $state === 'ended' && $v['billing'] === 'program')) return opsProgCard($v, $state);
        $tag = ['requested' => 'Waiting for setup', 'paused' => 'Paused', 'trial' => 'Trial, ' . proAcctTrialDays($v) . ' days left', 'active' => $v['billing'] === 'comp' ? 'Free' : ($v['billing'] === 'invoice' ? 'Invoice' : 'Paying by card'), 'ended' => 'Trial ended, no plan'][$state];
        $tone = ['requested' => 'blush', 'paused' => 'yellow', 'trial' => 'sky', 'active' => 'mint', 'ended' => 'yellow'][$state];
        $o = '<article class="card tone-' . $tone . '" style="margin:12px 0"><div class="top"><h3>' . opsH($v['name']) . '</h3><span class="tag">' . opsH($tag) . '</span></div>';
        $o .= '<p class="sub">' . opsH(implode(' · ', array_filter([$v['role'], $v['org'], $pr[$v['practice']] ?? '', (int) $v['seats'] . ' clinician' . ((int) $v['seats'] === 1 ? '' : 's')]))) . '</p>';
        $o .= '<p><a href="mailto:' . opsH($v['email']) . '?subject=' . rawurlencode('Setting up Chirp Pro') . '">' . opsH($v['email']) . '</a>' . ($v['phone'] ? ' · <a href="tel:' . opsH(preg_replace('/[^0-9+]/', '', $v['phone'])) . '">' . opsH($v['phone']) . '</a>' : '') . ' · requested ' . opsDate((int) $v['created_at'], 'M j') . '</p>';
        if ($v['note'] !== '') $o .= '<p class="sub">“' . opsH($v['note']) . '”</p>';
        if ($state !== 'requested') $o .= '<p class="sub">Clients linked: <b>' . (int) $v['clients'] . '</b> · practicing this week: <b>' . (int) $v['active7'] . '</b> · consult messages: <b>' . (int) $v['msgs'] . '</b> · last signed in: <b>' . ($v['last_seen'] ? opsDate((int) $v['last_seen'], 'M j') : 'not yet') . '</b></p>';
        $chk = fn($k, $l) => '<label class="sure"><input type="checkbox" name="s_' . $k . '" value="1"' . (!empty($setup[$k]) ? ' checked' : '') . '> ' . $l . '</label>';
        $o .= '<details><summary><b>Setup checklist and notes</b></summary><form method="post" class="opsf" style="display:grid;gap:6px;margin-top:8px"><input type="hidden" name="csrf" value="' . opsH($_SESSION['csrf'] ?? '') . '"><input type="hidden" name="do" value="ops_pro_setup">' . $hid
            . $chk('call', 'Setup call done') . $chk('walk', 'Walked through consult, plan and My clients') . $chk('billing', 'Billing agreed')
            . '<span class="sure">' . ((int) $v['clients'] > 0 ? '✓ First client linked' : '○ First client not linked yet') . '</span>'
            . '<textarea class="field" name="admin_note" rows="2" placeholder="Private notes, only you see these">' . opsH($v['admin_note']) . '</textarea><button class="btn sm ghost">Save</button></form></details>';
        $o .= '<div class="row" style="margin-top:8px;gap:8px;flex-wrap:wrap">';
        if ($state === 'requested' || $state === 'paused') {
            $sel = '<select class="field" name="billing" style="width:auto"><option value="card"' . ($v['billing'] === 'card' ? ' selected' : '') . '>Pays by card</option><option value="invoice"' . ($v['billing'] === 'invoice' ? ' selected' : '') . '>Invoice (clinic)</option><option value="comp"' . ($v['billing'] === 'comp' ? ' selected' : '') . '>Free</option></select>';
            $o .= $state === 'requested' ? opsForm('ops_pro_approve', 'Approve and start trial', $hid . $sel, 'btn sm') : opsForm('ops_pro_resume', 'Resume', $hid, 'btn sm');
        } else {
            $o .= opsForm('ops_pro_pause', 'Pause', $hid);
            if (in_array($state, ['trial', 'ended'], true)) $o .= opsForm('ops_pro_trial', 'Add 14 trial days', $hid);
        }
        $o .= opsForm('ops_pro_remove', 'Remove', $hid, 'btn sm danger', true) . '</div></article>';
        return $o;
    };
    $o .= opsProgSection($all);
    $o .= '<h2>Waiting for setup</h2>';
    $o .= $waiting ? implode('', array_map($card, $waiting)) : '<p class="sub">No new requests right now.</p>';
    $o .= '<h2>Clinicians</h2>';
    $o .= $working ? implode('', array_map($card, $working)) : '<p class="sub">No approved clinicians yet.</p>';
    return $o;
}

/** Clinician Program: applications to review, members, survey results. */
function opsProgSection(array $all): string
{
    $apps = array_values(array_filter($all, fn($v) => (int) $v['program'] === 1 && $v['status'] === 'requested'));
    $members = array_values(array_filter($all, fn($v) => (int) $v['program'] === 1 && in_array($v['status'], ['approved', 'paused'], true)));
    $declined = array_values(array_filter($all, fn($v) => (int) $v['program'] === 1 && $v['status'] === 'declined'));
    $done = array_values(array_filter($members, fn($v) => !empty($v['survey_at'])));
    $due = array_values(array_filter($members, fn($v) => progSurveyDue($v)));
    $o = '<h2>Clinician Program</h2><p class="sub">A free year of Chirp Pro for vetted clinicians, with a survey at two months. Public page: <a href="/clinicians" target="_blank" rel="noopener">playchirp.com/clinicians ↗</a>. There are no codes: you approve every place here. Applications from the Chirp for Education, Chirp Frontline and Chirp Campus pages (<a href="/programs" target="_blank" rel="noopener">playchirp.com/programs ↗</a>) land here too, marked with their program.</p>';
    $o .= '<div class="grid">' . opsTile('Applications to review', count($apps), 'Read, check license, decide', count($apps) ? 'blush' : '') . opsTile('In the program', count($members)) . opsTile('Surveys due', count($due), 'Reminders go out by themselves', count($due) ? 'yellow' : '') . opsTile('Surveys back', count($done)) . '</div>';
    $o .= '<div class="card tone-yellow" style="margin:16px 0"><h3>How to review an application</h3><ol><li>Look at the fit and any warnings. They come from the answers, so treat them as hints, not verdicts.</li><li>Press <b>Check license</b> and confirm the name and number on the state lookup. Open their website or profile.</li><li><b>Approve free year</b> sends the welcome email and starts the 12 months. <b>Decline</b> can send a kind note offering a regular trial.</li></ol></div>';
    $card = function (array $v): string {
        $a = json_decode((string) $v['app'], true) ?: [];
        $flags = json_decode((string) $v['flags'], true) ?: [];
        $fit = (string) ($a['fit'] ?? 'check');
        $tone = ['strong' => 'mint', 'check' => 'sky', 'weak' => 'blush'][$fit] ?? 'sky';
        $hid = '<input type="hidden" name="viewer" value="' . (int) $v['id'] . '">';
        $site = (string) ($a['website'] ?? '');
        $href = $site !== '' ? (preg_match('~^https?://~i', $site) ? $site : 'https://' . $site) : '';
        $look = 'https://www.google.com/search?q=' . rawurlencode(trim(($a['state'] ?? '') . ' license lookup ' . ($a['license'] ?? '') . ' ' . $v['name']));
        $o = '<article class="card tone-' . $tone . '" style="margin:12px 0"><div class="top"><h3>' . opsH($v['name']) . (!empty($a['creds']) ? ', ' . opsH($a['creds']) : '') . '</h3><span class="tag">' . opsH(PROG_FIT_LABELS[$fit] ?? '') . ' · ' . (int) $v['score'] . '</span></div>';
        if (!empty($a['track'])) $o .= '<p><span class="tag">' . opsH(progTrackName($a)) . '</span></p>';
        $o .= '<p class="sub">' . opsH(PROG_ROLES[$a['role'] ?? '']['0'] ?? '') . ' · ' . opsH(PROG_DBT[$a['dbt'] ?? ''][0] ?? '') . '</p>';
        $o .= '<p class="sub">' . opsH(implode(' · ', array_filter([$v['org'], PROG_SETTINGS[$a['setting'] ?? ''][0] ?? '', isset(PROG_LOAD[$a['load'] ?? '']) ? PROG_LOAD[$a['load']] . ' people a month' : '']))) . '</p>';
        $o .= '<p>License: <b>' . opsH(($a['license'] ?? '') ?: 'none given') . '</b>' . (!empty($a['state']) ? ' (' . opsH($a['state']) . ')' : '') . (!empty($a['supervisor']) ? ' · Supervisor: ' . opsH($a['supervisor']) : '') . '</p>';
        $o .= '<p><a href="mailto:' . opsH($v['email']) . '?subject=' . rawurlencode('Your Chirp Pro Clinician Program application') . '">' . opsH($v['email']) . '</a>' . ($href ? ' · <a href="' . opsH($href) . '" target="_blank" rel="noopener noreferrer">' . opsH($site) . ' ↗</a>' : '') . ' · applied ' . opsDate((int) $v['created_at'], 'M j') . (!empty($a['heard']) ? ' · heard via ' . opsH($a['heard']) : '') . '</p>';
        $o .= '<p class="sub">“' . opsH((string) ($a['plan'] ?? $v['note'])) . '”</p>';
        if ($flags) $o .= '<ul class="sub">' . implode('', array_map(fn($f) => '<li>⚠️ ' . opsH($f) . '</li>', $flags)) . '</ul>';
        else $o .= '<p class="sub">✓ No warning flags.</p>';
        $o .= '<div class="row" style="margin-top:8px;gap:8px;flex-wrap:wrap"><a class="btn sm ghost" href="' . opsH($look) . '" target="_blank" rel="noopener noreferrer">Check license ↗</a>'
            . opsForm('ops_prog_approve', 'Approve free year', $hid, 'btn sm')
            . opsForm('ops_prog_decline', 'Decline', $hid . '<label class="sure"><input type="checkbox" name="send" value="1" checked> Send a kind note</label>')
            . opsForm('ops_pro_remove', 'Remove', $hid, 'btn sm danger', true) . '</div></article>';
        return $o;
    };
    $o .= '<h3 style="margin-top:12px">Applications to review</h3>' . ($apps ? implode('', array_map($card, $apps)) : '<p class="sub">No new applications right now.</p>');
    if ($due) $o .= '<div class="row" style="margin:8px 0">' . opsForm('ops_prog_remind', 'Send survey reminders now', '', 'btn sm ghost') . '</div>';
    if ($done) $o .= opsProgSurveys($done);
    if ($declined) $o .= '<details style="margin:10px 0"><summary><b>Declined (' . count($declined) . ')</b></summary><ul class="sub">' . implode('', array_map(fn($v) => '<li>' . opsH($v['name']) . ' · ' . opsH($v['email']) . ' · ' . opsDate((int) $v['created_at'], 'M j') . '</li>', $declined)) . '</ul></details>';
    return $o;
}

/** A program member in the Clinicians list. */
function opsProgCard(array $v, string $state): string
{
    $hid = '<input type="hidden" name="viewer" value="' . (int) $v['id'] . '">';
    $tag = $state === 'survey' ? 'Program · survey overdue' : ($state === 'ended' ? 'Program year ended' : 'Program · free until ' . opsDate((int) $v['program_end'], 'M j, Y'));
    $tone = $state === 'survey' ? 'yellow' : 'lilac';
    $o = '<article class="card tone-' . $tone . '" style="margin:12px 0"><div class="top"><h3>' . opsH($v['name']) . '</h3><span class="tag">' . opsH($tag) . '</span></div>';
    $o .= '<p class="sub">' . opsH(implode(' · ', array_filter([$v['role'], $v['org']]))) . '</p>';
    $o .= '<p><a href="mailto:' . opsH($v['email']) . '">' . opsH($v['email']) . '</a> · approved ' . ($v['approved_at'] ? opsDate((int) $v['approved_at'], 'M j') : '-') . ' · survey ' . (!empty($v['survey_at']) ? '<b>sent ' . opsDate((int) $v['survey_at'], 'M j') . '</b>' : 'due ' . opsDate((int) $v['survey_due'], 'M j')) . '</p>';
    $u = progUsageSummary($v, 30);
    $last = max((int) $u['last'], (int) $v['last_seen']);
    $o .= '<p class="sub">Clients linked: <b>' . (int) $v['clients'] . '</b> · practicing this week: <b>' . (int) $v['active7'] . '</b> · last signed in: <b>' . ($last ? opsDate($last, 'M j, g:i a') : 'not yet') . '</b></p>';
    $o .= '<p class="sub">Last 30 days: <b>' . $u['signins'] . '</b> sign-ins · active on <b>' . $u['days'] . '</b> days · <b>' . $u['msgs'] . '</b> consult messages · about <b>' . $u['mins'] . '</b> min in Chirp Pro · <b>' . $u['all_signins'] . '</b> sign-ins in all</p>';
    $o .= opsUsageStrip(array_map(fn($x) => ['on' => ($x['m'] ?? 0) || ($x['t'] ?? 0) || ($x['s'] ?? 0), 'tip' => (int) ($x['m'] ?? 0) . ' messages, ' . (int) round(($x['t'] ?? 0) / 60) . ' min'], $u['by_day']));
    foreach (progUsageFlags($v) as $f) $o .= '<p class="sub">⚠️ ' . opsH($f) . '</p>';
    $o .= '<div class="row" style="margin-top:8px;gap:8px;flex-wrap:wrap">';
    $o .= $v['status'] === 'paused' ? opsForm('ops_pro_resume', 'Resume', $hid, 'btn sm') : opsForm('ops_pro_pause', 'Pause', $hid);
    if (empty($v['survey_at'])) $o .= opsForm('ops_prog_survey_skip', 'Give 2 more weeks for the survey', $hid);
    $o .= opsForm('ops_pro_remove', 'Remove', $hid, 'btn sm danger', true) . '</div></article>';
    return $o;
}

/** 28 small squares, one per day, filled on days the person used Chirp. $days: ['Y-m-d' => ['on'=>bool,'tip'=>string]]. */
function opsUsageStrip(array $days): string
{
    $o = '<div class="ustrip" aria-label="Days used in the last 4 weeks">';
    for ($i = 27; $i >= 0; $i--) {
        $d = gmdate('Y-m-d', time() - $i * 86400);
        $x = $days[$d] ?? null;
        $on = $x && $x['on'];
        $o .= '<span class="' . ($on ? 'on' : '') . '" title="' . opsH(gmdate('M j', time() - $i * 86400) . ($on ? ': ' . $x['tip'] : ': not used')) . '"></span>';
    }
    static $css = false;
    if ($css) return $o . '</div>';
    $css = true;
    return $o . '</div><style>.ustrip{display:flex;gap:3px;margin:6px 0 2px}.ustrip span{width:12px;height:12px;border-radius:3px;background:#e7e2d8}.ustrip span.on{background:#2f7d5b}</style>';
}

/** Free access members (testers, judges, reviewers): how much they use Chirp. Counts only, never chats. */
function opsWatchSection(): string
{
    require_once __DIR__ . '/watch-lib.php';
    $rows = watchList();
    if (!$rows) return '';
    $o = '<h3 style="margin-top:16px">Free access use</h3><p class="sub">Sign-ins, days used, chat messages and rough time for everyone on the Free access list. Chirp never shows what anyone typed. Add a note after an email in Settings and keys (for example “judge@site.org | Reviewer: Webby”) and reviewers and judges are listed first.</p>';
    foreach (['reviewer' => 'Reviewers and judges', 'tester' => 'Testers and other free access'] as $g => $label) {
        $list = array_values(array_filter($rows, fn($r) => $r['group'] === $g));
        if (!$list) continue;
        $o .= '<h4 style="margin:12px 0 4px">' . opsH($label) . ' (' . count($list) . ')</h4>';
        foreach ($list as $r) {
            $state = !$r['user'] ? 'Hasn’t joined yet' : ($r['last_seen'] ? 'Last used ' . opsDate($r['last_seen'], 'M j, g:i a') : 'Joined, not used yet');
            $o .= '<div class="card" style="margin:6px 0;padding:10px 14px"><p><b>' . opsH($r['email']) . '</b>' . ($r['note'] !== '' ? ' · ' . opsH($r['note']) : '') . ' · <span class="sub">' . opsH($state) . '</span></p>';
            if ($r['user']) {
                $o .= '<p class="sub">This week: active <b>' . $r['week']['days'] . '</b> days · <b>' . $r['week']['chats'] . '</b> chat messages · about <b>' . $r['week']['mins'] . '</b> min. Since they joined: <b>' . $r['signins'] . '</b> sign-ins · <b>' . $r['days'] . '</b> days · <b>' . $r['chats'] . '</b> messages · about <b>' . $r['mins'] . '</b> min.</p>';
                $o .= opsUsageStrip(array_map(fn($x) => ['on' => true, 'tip' => $x['chats'] . ' messages, ' . $x['mins'] . ' min'], $r['by_day']));
            } else {
                $o .= '<p class="sub">They can join at playchirp.com/join with this email and go straight in.</p>';
            }
            $o .= '</div>';
        }
    }
    return $o;
}

/** Survey results: averages, then every answer. */
function opsProgSurveys(array $done): string
{
    $rows = array_map(fn($v) => ['v' => $v, 's' => json_decode((string) $v['survey'], true) ?: []], $done);
    $avg = fn(string $k) => round(array_sum(array_map(fn($r) => (float) ($r['s'][$k] ?? 0), $rows)) / max(1, count($rows)), 1);
    $n = count($rows);
    $prom = count(array_filter($rows, fn($r) => ($r['s']['nps'] ?? 0) >= 9));
    $det = count(array_filter($rows, fn($r) => ($r['s']['nps'] ?? 10) <= 6));
    $nps = (int) round(($prom - $det) / max(1, $n) * 100);
    $pay = count(array_filter($rows, fn($r) => in_array($r['s']['next'] ?? '', ['pay', 'org'], true)));
    $o = '<h3 style="margin-top:16px">Survey results</h3><div class="grid">' . opsTile('Useful for their work', $avg('useful') . ' / 5') . opsTile('Faithful to DBT', $avg('faithful') . ' / 5') . opsTile('Recommend score', $nps, 'From −100 to 100') . opsTile('Likely to pay', $pay . ' of ' . $n, 'Themselves or their clinic') . '</div>';
    foreach ($rows as $r) {
        $s = $r['s'];
        $v = $r['v'];
        $line = fn($l, $t) => $t !== '' && $t !== null ? '<p><b>' . opsH($l) . ':</b> ' . opsH((string) $t) . '</p>' : '';
        $o .= '<details class="card" style="margin:8px 0"><summary><b>' . opsH($v['name']) . '</b> · ' . opsDate((int) $v['survey_at'], 'M j') . ' · useful ' . (int) ($s['useful'] ?? 0) . '/5 · recommend ' . (int) ($s['nps'] ?? 0) . '/10</summary>'
            . $line('How often', PROG_SURVEY_OFTEN[$s['often'] ?? ''] ?? '') . $line('Used', implode(', ', (array) ($s['used'] ?? []))) . $line('Faithful to DBT', ($s['faithful'] ?? '') . '/5')
            . $line('Clients using Chirp', PROG_SURVEY_CLIENTS[$s['clients'] ?? ''] ?? '') . $line('Helped most', $s['best'] ?? '') . $line('Would make it essential', $s['essential'] ?? '')
            . $line('Concerns', $s['concerns'] ?? '') . $line('After the free year', PROG_SURVEY_NEXT[$s['next'] ?? ''] ?? '') . $line('Fair price', PROG_SURVEY_PRICE[$s['price'] ?? ''] ?? '')
            . $line('Quote permission', PROG_SURVEY_QUOTE[$s['quote_ok'] ?? ''] ?? 'Not answered') . $line('Quote', $s['quote'] ?? '') . '</details>';
    }
    return $o;
}

function opsPartnersView(): string
{
    $p = opsPartners();
    $inv = array_filter(opsSponsors(), fn($s) => $s['kind'] === 'invoice');
    $o = hubIntro('Partners', 'Organizations that bring Chirp to their people. Chirp+ is the app with the partner’s logo and contacts. A Chirp Pro+ partner also gets Chirp Pro for their staff, who see each participant’s time and skills, never chats.', (function_exists('opsNotice') ? '' : '') . '<div class="row"><a class="btn sm" href="/plus" target="_blank" rel="noopener">Partner overview page ↗</a><a class="btn ghost sm" href="/admin?view=gifts">Group codes →</a></div>');
    if (is_file(__DIR__ . '/partners-lib.php')) { require_once __DIR__ . '/partners-lib.php'; $o .= pipeView(); }
    $o .= '<h2>Partner apps</h2><div class="cards">';
    foreach ($p as $x) {
        $o .= '<article class="card tone-blush"><div class="top"><h3>' . opsH($x['name']) . '</h3><span class="tag">' . ($x['demo'] ? 'Preview example' : 'Live partner') . '</span></div><p class="sub">' . opsH(trim($x['parent'] . ', ' . $x['place'], ', ')) . '</p>'
            . '<div class="grid mini">' . opsTile('Added', $x['added']) . opsTile('Joined', $x['joined']) . opsTile('Active 7 days', $x['active7']) . opsTile('Minutes', $x['minutes']) . '</div>'
            . '<div class="row"><a class="btn sm" href="/plus/' . opsH($x['id']) . '" target="_blank" rel="noopener">Participant app ↗</a><a class="btn ghost sm" href="/plus/' . opsH($x['id']) . '?view=manage" target="_blank" rel="noopener">Staff dashboard ↗</a></div></article>';
    }
    if (!$p) $o .= '<div class="card"><p>No partner apps yet.</p></div>';
    $o .= '</div>';
    if ($p && $p[0]['demo']) $o .= '<p class="note">The Way Out is a working example made to show The Salvation Army. Its numbers include sample people until a partner agreement is signed and real participants join.</p>';
    $o .= '<h2>Partners paying by invoice</h2><div class="tablewrap"><table><thead><tr><th>Partner</th><th>Contact</th><th>Codes</th><th>Joined</th><th>Since</th></tr></thead><tbody>';
    foreach ($inv as $s) $o .= '<tr><td>' . opsH($s['group_name']) . '</td><td>' . opsH($s['name']) . '<br><span class="sub">' . opsH($s['email']) . '</span></td><td>' . (int) $s['codes'] . '</td><td>' . (int) $s['joined'] . '</td><td>' . opsDate((int) $s['created_at'], 'M j, Y') . '</td></tr>';
    if (!$inv) $o .= '<tr><td colspan="5">None yet. Set one up at the bottom of Gifts and group codes.</td></tr>';
    $o .= '</tbody></table></div>';
    $o .= '<h2>Prices to quote</h2><div class="tablewrap"><table><thead><tr><th>What</th><th>Price</th><th>Notes</th></tr></thead><tbody>'
        . '<tr><td>Chirp+ (partner-branded app)</td><td>$199 / $399 / $799 a month</td><td>Up to 50 / 150 / 400 active participants; 400+ custom. $500 setup, waived on yearly. Yearly = 2 months free. No pilots or free trials.</td></tr>'
        . '<tr><td>Chirp Pro+ partner</td><td>$249 / $499 / $999 a month</td><td>Chirp+ plus 5 / 15 / 40 Chirp Pro staff seats; extra staff $14.99 each.</td></tr>'
        . '<tr><td>Chirp Pro (one clinician)</td><td>$19.99 a month or $199 a year</td><td>14-day trial. Centers with 5+ seats: $14.99 a seat a month.</td></tr>'
        . '<tr><td>Group codes</td><td>$4.99 a month or $49.99 a year per person</td><td>Charged only for people who join; no trial.</td></tr>'
        . '<tr><td>Health plans</td><td>$5.50 per member a month</td><td>Member benefit only. Not insurance billing, Medicare or Medi-Cal.</td></tr>'
        . '</tbody></table></div>';
    $o .= '<h2>Partner paperwork</h2><div class="row"><a class="btn ghost sm" href="/plus?doc=onboarding" target="_blank" rel="noopener">Onboarding guide (PDF) ↗</a><a class="btn ghost sm" href="/plus?doc=agreement" target="_blank" rel="noopener">Partner agreement draft (PDF) ↗</a></div><p class="note">Every Chirp Pro, Chirp+ and Chirp Pro+ partner signs the partner agreement first. The draft still needs your lawyer’s review.</p>';
    return $o;
}

function opsSheetView(): string
{
    $t = opsSheetToken(true);
    $ls = chirpLocalSettings();
    $sheet = (string) ($ls['sheet_url'] ?? '');
    $o = hubIntro('Business spreadsheet', 'Your Google Sheet pulls these numbers from playchirp.com by itself, about once an hour. Nothing to copy by hand, and no extra service to pay for.', '<div class="row">' . ($sheet ? '<a class="btn" href="' . opsH($sheet) . '" target="_blank" rel="noopener">Open my spreadsheet ↗</a>' : '') . (class_exists('ZipArchive') ? '<a class="btn ghost" href="/admin?sheetzip=1">⬇ Download all as CSV</a>' : '') . '</div>');
    $o .= opsNotice();
    $o .= '<div class="card tone-yellow" style="margin:16px 0"><h3>How it works</h3><ol><li>Each tab of your Google Sheet has one formula in cell A1 that reads a private link on playchirp.com.</li><li>Google re-reads the link about every hour, so the sheet always shows the latest members, payments, gifts and partners.</li><li>The link has a secret key in it. Keep it private. If it ever leaks, press “Make a new secret link” below and paste the new key into the Setup tab.</li></ol></div>';
    $o .= '<h2>Your secret key</h2><div class="card tone-mint"><p>Your Google Sheet has a <b>Setup</b> tab. Paste this key into its yellow box (cell B3) and every tab fills in by itself.</p>' . hubCopy($t, 'Copy key') . '</div>';
    $o .= '<h2>Formulas for each tab</h2><p class="sub">Only needed if you build a new sheet from scratch: put one formula in cell A1 of an empty tab.</p><div class="cards">';
    foreach (OPS_SHEET_TABS as $tab => $name) {
        $o .= '<article class="card item"><div class="top"><h3>' . opsH($name) . '</h3><a class="tag" href="' . opsH(opsSheetUrl($tab, $t)) . '" target="_blank" rel="noopener">Preview ↗</a></div>' . hubCopy('=IMPORTDATA("' . opsSheetUrl($tab, $t) . '")', 'Copy formula') . '</article>';
    }
    $o .= '</div><h2>Keep it private</h2>' . opsForm('ops_sheet_new', 'Make a new secret link', '', 'btn ghost', true);
    return $o;
}

function opsSettingsView(): string
{
    $ls = chirpLocalSettings();
    $stripeOk = false;
    $stripeState = 'Not connected yet';
    try {
        chirpStripe('GET', 'products/' . CHIRP_PRODUCT);
        $stripeOk = true;
        $stripeState = 'Connected';
    } catch (Throwable $e) {
        if ($e->getMessage() === 'stripe_error') $stripeState = 'Key saved, but Stripe rejected it. Paste a new key.';
    }
    $ai = chirpCheckAnthropicKey(chirpAnthropicKey());
    $exp = opsKeyExpires();
    $days = opsDaysUntil($exp);
    $o = hubIntro('Settings and keys', 'The keys that make Chirp work, and who gets free access. Everything here is saved privately on your server, never in a file you need to edit.');
    if (($_GET['saved'] ?? '') === '1') $o .= '<div class="okmsg" role="status">Saved.</div>';
    if (!empty($GLOBALS['settingsNotice'])) $o .= '<div class="err">' . opsH($GLOBALS['settingsNotice']) . '</div>';
    $o .= '<form method="post" class="cards settings"><input type="hidden" name="csrf" value="' . opsH($_SESSION['csrf'] ?? '') . '"><input type="hidden" name="do" value="settings">';
    $o .= '<article class="card ' . ($ai === 'ok' ? 'tone-mint' : 'urgent') . '"><h3>Claude (chat, Chirp Pro, partner apps, press drafts)</h3><p>' . ($ai === 'ok' ? '<b class="good">✓ The key works.</b>' : ($ai === 'rejected' ? '<b class="bad">✗ Claude is rejecting the key, so chat can’t answer. Paste a new key.</b>' : '<b>Couldn’t check the key right now.</b>')) . ' It expires on <b>' . opsH((new DateTime($exp))->format('F j, Y')) . '</b> (' . ($days >= 0 ? $days . ' days from now' : 'already passed') . ').</p>'
        . '<label><b>Paste a new Claude API key</b> <span class="sub">(starts with sk-ant-; leave empty to keep the current one)</span><input class="field" type="password" name="anthropic_key" autocomplete="off" placeholder="sk-ant-…"></label>'
        . '<label><b>When the new key expires</b> <span class="sub">(shown in the Claude Console when you make the key)</span><input class="field" type="date" name="anthropic_key_expires" value="' . opsH($exp) . '"></label></article>';
    $o .= '<article class="card ' . ($stripeOk ? 'tone-mint' : 'urgent') . '"><h3>Stripe (payments)</h3><p>' . ($stripeOk ? '<b class="good">✓ ' : '<b class="bad">') . opsH($stripeState) . '</b></p>'
        . '<label><b>Paste your Stripe secret key</b> <span class="sub">(starts with sk_live_ or rk_live_' . ($stripeOk ? '; leave empty to keep the current one' : '') . ')</span><input class="field" type="password" name="stripe_key" autocomplete="off" placeholder="rk_live_…"></label></article>';
    $o .= '<article class="card tone-yellow"><h3>Free access (testers)</h3><p class="sub">People on this list use every part of Chirp without paying. One email per line. To label someone, add a note after a bar, like “judge@site.org | Reviewer: Webby”. Their use shows in Members.</p><textarea class="field" name="comp_emails" rows="6">' . opsH(implode("\n", array_map(fn($e) => $e . (!empty($ls['comp_notes'][$e]) ? ' | ' . $ls['comp_notes'][$e] : ''), (array) ($ls['comp_emails'] ?? [])))) . '</textarea></article>';
    $o .= '<article class="card tone-sky"><h3>Your business spreadsheet</h3><p class="sub">Paste the web address of your Google Sheet so the Open button on Business spreadsheet takes you straight to it.</p><input class="field" type="url" name="sheet_url" value="' . opsH((string) ($ls['sheet_url'] ?? '')) . '" placeholder="https://docs.google.com/spreadsheets/…"></article>';
    $o .= '<div><button class="btn">Save settings</button></div></form>';
    $o .= '<p class="note">Admin password forgotten? Ask Claude to reset it. You’ll then pick a new one the next time you open playchirp.com/admin.</p>';
    return $o;
}

// ----- Operations manual: kept in chirp-data/manual (above public_html), shown only after admin sign-in.
const OPS_MANUAL_FILES = [
    'read' => ['manual.html', 'text/html; charset=utf-8', ''],
    'pdf' => ['Chirp-Operations-Manual.pdf', 'application/pdf', 'Chirp-Operations-Manual.pdf'],
    'access' => ['Chirp-Access-Sheet-PRIVATE.pdf', 'application/pdf', 'Chirp-Access-Sheet-PRIVATE.pdf'],
];

function opsManualPath(string $k): string { return chirpDataDir() . '/manual/' . OPS_MANUAL_FILES[$k][0]; }

function opsServeManual(string $k): never
{
    if (!isset(OPS_MANUAL_FILES[$k]) || !is_file(opsManualPath($k))) { http_response_code(404); echo 'Not found'; exit; }
    [, $type, $dl] = OPS_MANUAL_FILES[$k];
    header('Content-Type: ' . $type);
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    if ($k === 'read') {
        // The manual is one self-contained page: inline styles, embedded fonts and pictures, no scripts.
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data: https://playchirp.com; font-src data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
    } else {
        header('Content-Disposition: ' . (($_GET['dl'] ?? '') === '1' ? 'attachment' : 'inline') . '; filename="' . $dl . '"');
    }
    header('Content-Length: ' . filesize(opsManualPath($k)));
    readfile(opsManualPath($k));
    exit;
}

/** Save uploaded manual files into chirp-data/manual (never inside public_html). */
function opsManualUpload(): string
{
    $f = $_FILES['files'] ?? null;
    if (!$f || !is_array($f['name'])) return 'Choose at least one file.';
    $dir = chirpDataDir() . '/manual';
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $saved = [];
    foreach ($f['name'] as $i => $name) {
        if (($f['error'][$i] ?? 1) !== UPLOAD_ERR_OK) continue;
        $n = strtolower((string) $name);
        $tmp = (string) $f['tmp_name'][$i];
        $head = (string) file_get_contents($tmp, false, null, 0, 64);
        $k = str_ends_with($n, '.html') && stripos($head, '<!doctype html') !== false ? 'read'
            : (str_starts_with($head, '%PDF') ? (str_contains($n, 'access') ? 'access' : (str_contains($n, 'manual') ? 'pdf' : '')) : '');
        if ($k === '' || filesize($tmp) > 25 * 1024 * 1024) continue;
        if (move_uploaded_file($tmp, opsManualPath($k))) { @chmod(opsManualPath($k), 0640); $saved[] = ['read' => 'online manual', 'pdf' => 'manual PDF', 'access' => 'Access Sheet'][$k]; }
    }
    return $saved ? 'Saved: ' . implode(', ', $saved) . '.' : 'Those files weren’t recognized. Choose the manual web page (.html) or the PDFs.';
}

function opsManualView(): string
{
    $o = hubIntro('Operations manual', 'Your guide to running Chirp: every product line, every Chirp Internal screen, money, support, partners, marketing and routines. Only you can see it, after signing in here.');
    $o .= opsNotice();
    $has = fn($k) => is_file(opsManualPath($k));
    $when = $has('pdf') ? opsDate((int) filemtime(opsManualPath('pdf')), 'F j, Y') : '';
    $o .= '<div class="grid">';
    $o .= '<div class="card tone-lilac"><div class="k">Read online</div><h3>Chirp Operations Manual</h3><p>Works on your phone and computer, with the same colors, diagrams and checklists as the printout.' . ($when ? ' Updated ' . hubH($when) . '.' : '') . '</p>'
        . ($has('read') ? '<a class="btn" href="/admin?manual=read">📘 Open the manual</a>' : '<p class="note">The online copy isn’t uploaded yet.</p>') . '</div>';
    $o .= '<div class="card"><div class="k">Print</div><h3>Printable PDF</h3><p>Letter size, 23 pages with page numbers. Print in color so the product colors and callouts show.</p>'
        . ($has('pdf') ? '<a class="btn ghost" href="/admin?manual=pdf">Open PDF</a> <a class="btn ghost" href="/admin?manual=pdf&amp;dl=1">Download</a>' : '<p class="note">Not uploaded yet.</p>') . '</div>';
    $o .= '<div class="card tone-blush"><div class="k">Private</div><h3>Access Sheet</h3><p>Preview passwords and codes. Keep the printout somewhere safe and never share or post it.</p>'
        . ($has('access') ? '<a class="btn ghost" href="/admin?manual=access">Open Access Sheet</a>' : '<p class="note">Not uploaded yet.</p>') . '</div>';
    $o .= '</div>';
    $o .= '<div class="card" style="margin-top:16px"><div class="k">New edition</div><h3>Add or update the manual files</h3><p>Choose the manual files from your computer (Chirp Operations Manual web page, the manual PDF and the Access Sheet PDF). You can pick all three at once.</p>'
        . '<form method="post" enctype="multipart/form-data" class="row" style="align-items:flex-end"><input type="hidden" name="csrf" value="' . hubH($_SESSION['csrf'] ?? '') . '"><input type="hidden" name="do" value="manual_upload">'
        . '<input class="field" style="flex:1;min-width:240px" type="file" name="files[]" multiple accept=".html,.pdf" required><button class="btn">Upload</button></form></div>';
    $o .= '<p class="note">Secret keys and your admin password are never in the manual. You manage them in <a href="/admin?view=settings">Settings and keys</a>.</p>';
    return $o;
}

function opsLinksView(): string
{
    $rows = [
        ['Running Chirp', [
            ['Chirp Internal (this dashboard)', 'https://playchirp.com/admin', 'Members, money, partners, social posts, press, support answers'],
            ['Stripe', 'https://dashboard.stripe.com', 'Payments, payouts to your bank, refunds, receipts, tax forms'],
            ['Claude Console', 'https://console.anthropic.com', 'Make a new Claude key; see what chat costs'],
            ['SiteGround', 'https://my.siteground.com', 'Hosting, email accounts, backups. Claude does the file work for you'],
            ['GitHub (the app’s code)', 'https://github.com/lisacast/chirp', 'Every version of the site is saved here'],
        ]],
        ['The public site', [
            ['Chirp app and home page', 'https://playchirp.com', 'Members sign in and practice here'],
            ['Gift Chirp', 'https://playchirp.com/gift', 'One person pays for another'],
            ['Group codes', 'https://playchirp.com/groups', 'Counselors and programs pay for their people'],
            ['Press page (password dbt)', 'https://playchirp.com/press', 'Journalists request articles and download the kit'],
            ['Ambassador kit', 'https://playchirp.com/ambassadors/', 'Free posts and PDFs for community sharers'],
            ['User guide', 'https://playchirp.com/guide', 'How to use Chirp, for members'],
        ]],
        ['Private previews', [
            ['Chirp Pro', 'https://playchirp.com/pro', 'Password WiseMind-Pro-2026'],
            ['Chirp+ / Pro+ partner page', 'https://playchirp.com/plus', 'Password ChirpPlus-2026'],
            ['The Way Out example', 'https://playchirp.com/plus/wayout', 'Participant code WAYOUT-DEMO; staff password WayOut-Manager-2026'],
        ]],
        ['Marketing', [
            ['Facebook Page (Chirp DBT App)', 'https://www.facebook.com/profile.php?id=61596803533286', 'Posts and Reels'],
            ['Meta Business Suite', 'https://business.facebook.com', 'Schedule Facebook posts up to 29 days ahead'],
            ['Your LinkedIn', 'https://www.linkedin.com/in/lisap', 'Posts, carousels and groups'],
            ['Google Search Console', 'https://search.google.com/search-console', 'How Chirp shows up on Google'],
            ['Bing Webmaster Tools', 'https://www.bing.com/webmasters', 'How Chirp shows up on Bing and Copilot'],
        ]],
    ];
    $o = hubIntro('Where things live', 'Every place Chirp’s business happens, with what you do there. Bookmark this page.');
    foreach ($rows as [$title, $items]) {
        $o .= '<h2>' . opsH($title) . '</h2><div class="tablewrap"><table><tbody>';
        foreach ($items as [$name, $url, $what]) $o .= '<tr><td style="width:34%"><a href="' . opsH($url) . '" target="_blank" rel="noopener"><b>' . opsH($name) . '</b> ↗</a></td><td>' . opsH($what) . '</td></tr>';
        $o .= '</tbody></table></div>';
    }
    $o .= '<h2>Email addresses</h2><div class="tablewrap"><table><tbody><tr><td style="width:34%"><b>support@playchirp.com</b></td><td>Member questions, billing, press replies. Sends welcome and reset emails.</td></tr><tr><td><b>partners@playchirp.com</b></td><td>Partners, clinicians and health plans.</td></tr></tbody></table></div>';
    return $o;
}

function opsCss(): string
{
    return '.navh{font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--soft);padding:14px 12px 4px}
.todo{display:grid;gap:10px}.todo-i{display:flex;flex-wrap:wrap;gap:4px 14px;align-items:baseline;background:#fff;border:1px solid var(--hair);border-left:6px solid #4b8bff;border-radius:14px;padding:12px 16px}
.todo-i b{flex:1 1 280px}.todo-i span{flex:2 1 320px;color:var(--soft);font-size:14.5px}.todo-i a{font-weight:800;font-size:14px;white-space:nowrap}
.todo-i.urgent{border-left-color:var(--coral-ink);background:#fff7f9}.todo-i.warn{border-left-color:var(--yellow);background:var(--p-yellow)}.todo-i.ok{border-left-color:var(--green)}
.pill{display:inline-block;border-radius:999px;padding:2px 10px;font-size:12.5px;font-weight:800;background:var(--p-yellow);white-space:nowrap}
.pill.ok{background:var(--p-mint);color:var(--green-ink)}.pill.info{background:var(--p-sky);color:#1d4fb8}.pill.urgent{background:#ffeaf1;color:var(--coral-ink)}.pill.muted{background:var(--field);color:var(--soft)}
.mlist{display:grid;gap:8px;margin-top:16px}.mrow{display:block;padding:12px 16px;border-radius:16px}.mrow summary{display:flex;flex-wrap:wrap;gap:6px 12px;align-items:center;cursor:pointer;list-style:none}.mrow summary::-webkit-details-marker{display:none}
.mrow .em{font-size:15.5px;word-break:break-all}.mrow .sub{font-size:13.5px}
.acts{display:flex;flex-wrap:wrap;gap:8px;padding-top:10px;border-top:1px solid var(--hair)}
.opsf{display:inline-flex;align-items:center;gap:8px;margin:0}.sure{font-size:13px;font-weight:700;display:inline-flex;gap:4px;align-items:center;color:var(--soft)}
.btn.danger{background:#fff;color:var(--coral-ink);box-shadow:inset 0 0 0 2px var(--coral-ink)}
.okmsg{background:var(--p-mint);border:2px solid var(--green);padding:10px 14px;border-radius:12px;font-weight:700;margin:12px 0}
.grid.mini{grid-template-columns:repeat(4,minmax(0,1fr));gap:8px}.grid.mini .card{padding:10px;border-radius:14px;gap:2px}.grid.mini .big{font-size:22px}
.todo .todo-i.warn{font-weight:400;font-size:inherit;color:inherit;border:1px solid var(--hair);border-left:6px solid var(--yellow);padding:12px 16px;border-radius:14px;margin:0}.todo .todo-i.warn b{font-weight:800}.grid .card .sub{overflow-wrap:anywhere}
.glance2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:14px}.gl-i{display:flex;flex-direction:column;gap:1px;padding:8px 0;border-top:1px solid var(--hair)}.gl-i:first-of-type{border-top:0}.gl-i .sub{font-size:13.5px}.gl-why{font-size:14px;font-style:italic;color:var(--ink)}
.qr{display:flex;flex-wrap:wrap;gap:6px;margin:6px 0 8px}.qr button{border:1.5px solid var(--hair);background:#fff;border-radius:999px;padding:5px 12px;font:inherit;font-size:13.5px;font-weight:700;cursor:pointer;color:var(--ink)}.qr button:hover,.qr button.on{background:var(--p-yellow);border-color:var(--yellow)}
.mailprev{border:1px solid var(--hair);border-radius:16px;overflow:hidden;background:#fffdf7}.codewrap .copy pre{max-height:260px;overflow:auto;font:12.5px/1.35 ui-monospace,Menlo,Consolas,monospace;white-space:pre}
.settings{grid-template-columns:repeat(auto-fill,minmax(380px,1fr))}.settings .field{margin-bottom:4px}.good{color:var(--green-ink)}.bad{color:var(--coral-ink)}
@media (max-width:860px){.navh{display:none}main .grid{grid-template-columns:repeat(2,minmax(0,1fr))}main .grid .big{font-size:26px}.glance2{grid-template-columns:minmax(0,1fr)}.grid.mini{grid-template-columns:repeat(2,minmax(0,1fr))}.settings{grid-template-columns:minmax(0,1fr)}}
';
}
