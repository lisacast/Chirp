<?php
// Chirp Pro accounts after launch (Dec 2026): each clinician has their own login
// (share_viewers, kind 'pro'). Onboarding gate set by the owner:
//   requested -> Chirp Support sets them up and approves -> 14-day trial -> plan (card or invoice).
// Nobody can consult, link clients or pay until approved.
// Not reachable directly (api/.htaccess allowlist); used by pro.php and ops-lib.php.
declare(strict_types=1);
require_once __DIR__ . '/share-lib.php';
require_once __DIR__ . '/pro-program.php';

const PRO_TRIAL_DAYS = 14;
const PRO_PRICES = [ // cents; approved by the owner on 2026-12-03
    'monthly' => ['amount' => 1999, 'interval' => 'month', 'label' => '$19.99 a month'],
    'yearly' => ['amount' => 19900, 'interval' => 'year', 'label' => '$199 a year'],
];
const PRO_SEAT_MONTHLY = 1499; // 5 or more clinicians, by invoice
const PRO_SUPPORT_EMAIL = 'support@playchirp.com';

/** Add the launch columns once (existing preview accounts become approved with a fresh trial). */
function proAcctDb(): PDO
{
    static $ok = false;
    $db = shareDb();
    if ($ok) return $db;
    $cols = array_column($db->query('PRAGMA table_info(share_viewers)')->fetchAll(), 'name');
    if (!in_array('status', $cols, true)) {
        foreach ([
            'status TEXT NOT NULL DEFAULT "requested"', 'role TEXT NOT NULL DEFAULT ""', 'practice TEXT NOT NULL DEFAULT ""',
            'seats INTEGER NOT NULL DEFAULT 1', 'phone TEXT NOT NULL DEFAULT ""', 'note TEXT NOT NULL DEFAULT ""',
            'admin_note TEXT NOT NULL DEFAULT ""', 'setup TEXT NOT NULL DEFAULT "{}"', 'approved_at INTEGER', 'trial_end INTEGER',
            'billing TEXT NOT NULL DEFAULT "card"', 'customer TEXT', 'subscription TEXT', 'sub_status TEXT NOT NULL DEFAULT ""',
            'checked_at INTEGER NOT NULL DEFAULT 0', 'last_seen INTEGER', 'msgs INTEGER NOT NULL DEFAULT 0',
        ] as $c) $db->exec('ALTER TABLE share_viewers ADD COLUMN ' . $c);
        $db->prepare("UPDATE share_viewers SET status = 'approved', approved_at = ?, trial_end = ? WHERE kind = 'pro'")
            ->execute([time(), time() + PRO_TRIAL_DAYS * 86400]);
    }
    $ok = true;
    progDb(); // Clinician Program columns (pro-program.php)
    return $db;
}

function proAcctGet(int $id): ?array
{
    $st = proAcctDb()->prepare("SELECT * FROM share_viewers WHERE id = ? AND kind = 'pro'");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

/** The signed-in clinician (any status), or null. */
function proAcctCurrent(): ?array
{
    proAcctDb();
    $v = shareCurrentViewer('pro');
    if (!$v) return null;
    if ((int) ($v['last_seen'] ?? 0) < time() - 300) proAcctDb()->prepare('UPDATE share_viewers SET last_seen = ? WHERE id = ?')->execute([time(), $v['id']]);
    return proAcctRefresh($v);
}

/** Check a card subscription with Stripe at most every 6 hours. */
function proAcctRefresh(array $v): array
{
    if (empty($v['subscription']) || time() - (int) $v['checked_at'] < 6 * 3600) return $v;
    try {
        $s = chirpStripe('GET', 'subscriptions/' . rawurlencode((string) $v['subscription']));
        proAcctDb()->prepare('UPDATE share_viewers SET sub_status = ?, checked_at = ? WHERE id = ?')->execute([(string) ($s['status'] ?? ''), time(), $v['id']]);
        $v['sub_status'] = (string) ($s['status'] ?? '');
    } catch (\Throwable $e) {
        error_log('Chirp Pro sub check: ' . $e->getMessage());
    }
    return $v;
}

/**
 * Where this clinician stands:
 *  requested | paused | trial | active | ended (trial over, no plan yet)
 */
function proAcctState(array $v): string
{
    $s = (string) ($v['status'] ?? 'requested');
    if ($s === 'requested' || $s === 'paused' || $s === 'declined') return $s;
    if (in_array($v['billing'], ['comp', 'invoice'], true)) return 'active';
    if (in_array($v['sub_status'] ?? '', ['active', 'trialing', 'past_due'], true)) return 'active';
    if ($v['billing'] === 'program') return progState($v); // Clinician Program: program | survey | ended
    if ((int) ($v['trial_end'] ?? 0) > time()) return 'trial';
    return 'ended';
}

function proAcctCanWork(array $v): bool
{
    return in_array(proAcctState($v), ['trial', 'active', 'program'], true);
}

function proAcctTrialDays(array $v): int
{
    return max(0, (int) ceil(((int) ($v['trial_end'] ?? 0) - time()) / 86400));
}

/** A request from the public page. Returns [viewer|null, error]. */
function proAcctRequest(array $in): array
{
    proAcctDb();
    $practice = (string) ($in['practice'] ?? '');
    if (!in_array($practice, ['solo', 'group', 'clinic', 'school', 'program', 'other'], true)) return [null, 'Please choose the kind of practice.'];
    [$v, $err] = shareViewerCreate('pro', (string) ($in['email'] ?? ''), (string) ($in['password'] ?? ''), (string) ($in['name'] ?? ''), (string) ($in['org'] ?? ''));
    if (!$v) return [null, $err];
    $seats = max(1, min(500, (int) ($in['seats'] ?? 1)));
    $clean = fn($k, $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($in[$k] ?? '')) ?? ''), 0, $n);
    proAcctDb()->prepare("UPDATE share_viewers SET status = 'requested', role = ?, practice = ?, seats = ?, phone = ?, note = ?, billing = ? WHERE id = ?")
        ->execute([$clean('role', 80), $practice, $seats, $clean('phone', 40), mb_substr(trim((string) ($in['note'] ?? '')), 0, 1500), $seats >= 5 ? 'invoice' : 'card', $v['id']]);
    $v = proAcctGet((int) $v['id']);
    proAcctNotify($v);
    return [$v, ''];
}

const PRO_PRACTICE_LABELS = [
    'solo' => 'Solo practice', 'group' => 'Small group practice', 'clinic' => 'Clinic or DBT center',
    'school' => 'School or college counseling', 'program' => 'Program or agency', 'other' => 'Something else',
];

/** Email Chirp Support about a new request, and thank the clinician. */
function proAcctNotify(array $v): void
{
    $lines = [
        'New Chirp Pro setup request',
        '',
        'Name: ' . $v['name'],
        'Role: ' . $v['role'],
        'Practice: ' . ($v['org'] ?: '-') . ' (' . (PRO_PRACTICE_LABELS[$v['practice']] ?? $v['practice']) . ')',
        'Clinicians: ' . $v['seats'],
        'Email: ' . $v['email'],
        'Phone: ' . ($v['phone'] ?: '-'),
        '',
        'Note: ' . ($v['note'] ?: '-'),
        '',
        'Approve or follow up in Chirp Internal: https://playchirp.com/admin?view=pro',
    ];
    $h = "From: Chirp Support <" . PRO_SUPPORT_EMAIL . ">\r\nReply-To: " . str_replace(["\r", "\n"], '', $v['email']) . "\r\nContent-Type: text/plain; charset=utf-8";
    @mail(PRO_SUPPORT_EMAIL, '=?UTF-8?B?' . base64_encode('Chirp Pro request: ' . $v['name']) . '?=', implode("\n", $lines), $h, '-f ' . PRO_SUPPORT_EMAIL);
    $first = trim(explode(' ', preg_replace('/^(dr|mr|mrs|ms|mx)\.?\s+/i', '', $v['name']) ?? '')[0] ?? '');
    $thanks = [
        'Hi ' . ($first ?: 'there') . ',',
        '',
        'Thanks for asking to set up Chirp Pro. I set up every practice personally, so I’ll be in touch within one business day to find a time that suits you.',
        '',
        'What happens next:',
        '1. A short setup call (about 20 minutes): we walk through Chirp Pro together and set it up for how you work.',
        '2. Your 14-day free trial starts when we finish. There’s nothing to pay until then.',
        '3. When you’re ready, link your first client. They make a sharing code in Chirp under Settings, then Share my progress.',
        '',
        'You can sign in any time at https://playchirp.com/pro to read the guide while you wait.',
        '',
        'Lisa, Chirp Support',
        '',
        'Chirp Pro is a planning aid for clinicians, not a medical device or crisis service.',
    ];
    $h2 = "From: Chirp Support <" . PRO_SUPPORT_EMAIL . ">\r\nReply-To: " . PRO_SUPPORT_EMAIL . "\r\nContent-Type: text/plain; charset=utf-8";
    @mail($v['email'], '=?UTF-8?B?' . base64_encode('We got your Chirp Pro request') . '?=', implode("\n", $thanks), $h2, '-f ' . PRO_SUPPORT_EMAIL);
}

/** Owner approves: trial starts now, welcome email goes out. */
function proAcctApprove(int $id, string $billing): string
{
    $v = proAcctGet($id);
    if (!$v) return 'That clinician wasn’t found.';
    if (!in_array($billing, ['card', 'invoice', 'comp'], true)) $billing = 'card';
    $trialEnd = $v['trial_end'] && (int) $v['trial_end'] > time() ? (int) $v['trial_end'] : time() + PRO_TRIAL_DAYS * 86400;
    proAcctDb()->prepare("UPDATE share_viewers SET status = 'approved', billing = ?, approved_at = COALESCE(approved_at, ?), trial_end = ? WHERE id = ?")
        ->execute([$billing, time(), $trialEnd, $id]);
    if ($v['status'] === 'requested') {
        require_once __DIR__ . '/welcome-lib.php';
        welcomeSend((string) $v['email'], 'pro', ['name' => (string) $v['name'], 'email' => (string) $v['email'], 'org' => (string) $v['org']]);
    }
    $how = ['card' => 'They choose a plan by card before the trial ends.', 'invoice' => 'Billed by invoice.', 'comp' => 'Free, no billing.'][$billing];
    return "Approved {$v['name']}. Their 14-day trial runs until " . date('M j', $trialEnd) . ". {$how} A welcome email is on its way.";
}

function proAcctSet(int $id, array $fields): void
{
    $ok = ['status', 'billing', 'admin_note', 'setup', 'trial_end'];
    $f = array_intersect_key($fields, array_flip($ok));
    if (!$f) return;
    $sql = implode(', ', array_map(fn($k) => "$k = ?", array_keys($f)));
    proAcctDb()->prepare("UPDATE share_viewers SET $sql WHERE id = ? AND kind = 'pro'")->execute([...array_values($f), $id]);
}

/** Every clinician, newest first, with activity for Chirp Internal. */
function proAcctList(): array
{
    proAcctDb();
    $since = gmdate('Y-m-d', time() - 7 * 86400);
    $st = proAcctDb()->prepare("SELECT v.*,
        (SELECT COUNT(*) FROM share_links l WHERE l.viewer_id = v.id) AS clients,
        (SELECT COUNT(DISTINCT u.member_id) FROM share_links l JOIN share_usage u ON u.member_id = l.member_id WHERE l.viewer_id = v.id AND u.day >= ?) AS active7
        FROM share_viewers v WHERE v.kind = 'pro' ORDER BY CASE v.status WHEN 'requested' THEN 0 WHEN 'declined' THEN 2 ELSE 1 END, v.id DESC");
    $st->execute([$since]);
    return $st->fetchAll();
}

function proPendingCount(): int
{
    try {
        return (int) proAcctDb()->query("SELECT COUNT(*) FROM share_viewers WHERE kind = 'pro' AND status = 'requested'")->fetchColumn();
    } catch (\Throwable) {
        return 0;
    }
}

function proAcctCountMessage(int $id): void
{
    proAcctDb()->prepare('UPDATE share_viewers SET msgs = msgs + 1 WHERE id = ?')->execute([$id]);
}

// ----------------------------------------------------------------- billing (after approval)

function proAcctCheckout(array $v, string $plan): string
{
    $p = PRO_PRICES[$plan] ?? PRO_PRICES['monthly'];
    $base = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com');
    $params = [
        'mode' => 'subscription',
        'client_reference_id' => 'pro-' . $v['id'],
        'line_items' => [[
            'quantity' => 1,
            'price_data' => [
                'currency' => 'usd',
                'product_data' => ['name' => 'Chirp Pro (one clinician)'],
                'unit_amount' => $p['amount'],
                'recurring' => ['interval' => $p['interval']],
            ],
        ]],
        'subscription_data' => ['metadata' => ['app' => 'chirp-pro', 'viewer' => (string) $v['id'], 'plan' => $plan]],
        'payment_method_collection' => 'always',
        'allow_promotion_codes' => 'true',
        'success_url' => $base . '/pro?do=paid&session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => $base . '/pro?plan=canceled',
        'metadata' => ['app' => 'chirp-pro', 'viewer' => (string) $v['id']],
    ];
    // Whatever is left of the free trial carries over, so nobody pays before it ends.
    $left = (int) ($v['trial_end'] ?? 0) - time();
    if ($left > 2 * 86400) $params['subscription_data']['trial_end'] = (string) (int) $v['trial_end'];
    if (!empty($v['customer'])) $params['customer'] = $v['customer'];
    else $params['customer_email'] = $v['email'];
    $s = chirpStripe('POST', 'checkout/sessions', $params);
    return (string) $s['url'];
}

/** Back from Stripe Checkout: save the subscription if the session belongs to this clinician. */
function proAcctPaid(array $v, string $sessionId): bool
{
    if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sessionId)) return false;
    $s = chirpStripe('GET', 'checkout/sessions/' . rawurlencode($sessionId));
    if (($s['client_reference_id'] ?? '') !== 'pro-' . $v['id'] || empty($s['subscription'])) return false;
    $sub = is_array($s['subscription']) ? $s['subscription']['id'] : (string) $s['subscription'];
    // A Clinician Program member who upgrades becomes a regular card customer (the survey still counts).
    proAcctDb()->prepare("UPDATE share_viewers SET customer = ?, subscription = ?, checked_at = 0, billing = 'card' WHERE id = ?")
        ->execute([(string) $s['customer'], $sub, $v['id']]);
    return true;
}

function proAcctPortal(array $v): string
{
    if (empty($v['customer'])) return '';
    $p = chirpStripe('POST', 'billing_portal/sessions', ['customer' => $v['customer'], 'return_url' => 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com') . '/pro']);
    return (string) ($p['url'] ?? '');
}
