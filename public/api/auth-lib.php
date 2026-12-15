<?php
// Chirp accounts: email + password, a Stripe subscription with a 14-day trial.
// Accounts live in chirp-data/accounts.sqlite ABOVE public_html. We store only
// the email, a password hash, the Stripe customer and subscription ids and the
// subscription status. Never chats, moods or anything else personal.

declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';

const CHIRP_PRODUCT = 'prod_Vj8r2ZqPdFkn1e';
const CHIRP_PLANS = [
    'monthly' => ['amount' => 499, 'interval' => 'month'],
    'yearly' => ['amount' => 4999, 'interval' => 'year'],
];
const CHIRP_TRIAL_DAYS = 14;
const CHIRP_COOKIE = 'chirp_s';
const CHIRP_SESSION_DAYS = 60;
const CHIRP_RECHECK_SECONDS = 6 * 3600; // re-read the subscription from Stripe at most every 6 hours

function chirpSettings(): array
{
    static $s = null;
    if ($s !== null) return $s;
    $s = [];
    foreach ([dirname(__DIR__, 2), dirname(__DIR__, 3)] as $dir) {
        $file = $dir . '/playchirp-config.php';
        if (is_file($file)) {
            $v = require $file;
            $s = is_array($v) ? $v : [];
            break;
        }
    }
    // Settings saved from the /admin page win over playchirp-config.php.
    $local = chirpLocalSettings();
    if (!empty($local['stripe_secret_key'])) $s['stripe_secret_key'] = $local['stripe_secret_key'];
    if (isset($local['comp_emails'])) $s['comp_emails'] = array_merge((array) ($s['comp_emails'] ?? []), (array) $local['comp_emails']);
    return $s;
}

/** Settings saved from the admin page, in chirp-data/settings.php (above public_html, not web-readable). */
function chirpLocalSettings(): array
{
    $f = chirpDataDir() . '/settings.php';
    if (!is_file($f)) return [];
    $v = include $f;
    return is_array($v) ? $v : [];
}

function chirpSaveLocalSettings(array $v): void
{
    $f = chirpDataDir() . '/settings.php';
    file_put_contents($f, "<?php\n// Saved from playchirp.com/admin. Do not share.\nreturn " . var_export($v, true) . ";\n", LOCK_EX);
    @chmod($f, 0600);
    if (function_exists('opcache_invalidate')) @opcache_invalidate($f, true);
}

function chirpDb(): PDO
{
    static $db = null;
    if ($db) return $db;
    $db = new PDO('sqlite:' . chirpDataDir() . '/accounts.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA journal_mode = WAL');
    $db->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT UNIQUE NOT NULL,
        pass TEXT NOT NULL,
        plan TEXT,
        customer TEXT,
        subscription TEXT,
        status TEXT NOT NULL DEFAULT "pending",
        trial_end INTEGER,
        checked_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS sessions (
        token TEXT PRIMARY KEY,
        user_id INTEGER NOT NULL,
        expires INTEGER NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS resets (
        token TEXT PRIMARY KEY,
        user_id INTEGER NOT NULL,
        expires INTEGER NOT NULL
    )');
    return $db;
}

function chirpNormEmail(string $e): string
{
    return strtolower(trim($e));
}

/** Emails given access without a subscription (testers), from playchirp-config.php 'comp_emails'. */
function chirpIsComp(string $email): bool
{
    $list = array_map('chirpNormEmail', (array) (chirpSettings()['comp_emails'] ?? []));
    if (in_array(chirpNormEmail($email), $list, true)) return true;
    // Mental Health Professional Review Program: free for their three months (review-lib.php).
    if (is_file(__DIR__ . '/review-lib.php')) { require_once __DIR__ . '/review-lib.php'; if (reviewHasAccess($email)) return true; }
    // Free-month codes: free for their one month (freemonth-lib.php).
    if (is_file(__DIR__ . '/freemonth-lib.php')) { require_once __DIR__ . '/freemonth-lib.php'; if (fmHasAccess($email)) return true; }
    return false;
}

function chirpHasAccess(array $u): bool
{
    if (chirpIsComp($u['email'])) return true;
    if (in_array($u['status'], ['trialing', 'active', 'past_due'], true)) return true;
    // Covered by someone else: a Gift Chirp or a group/partner seat (see gift-lib.php).
    if (!empty($u['seat_id'])) {
        require_once __DIR__ . '/gift-lib.php';
        $s = giftSponsorForUser($u);
        return $s !== null && giftSponsorCovers($s);
    }
    return false;
}

// ----- Sessions -----

function chirpStartSession(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    $expires = time() + CHIRP_SESSION_DAYS * 86400;
    chirpDb()->prepare('INSERT INTO sessions (token, user_id, expires) VALUES (?, ?, ?)')
        ->execute([hash('sha256', $token), $userId, $expires]);
    chirpDb()->prepare('DELETE FROM sessions WHERE expires < ?')->execute([time()]);
    setcookie(CHIRP_COOKIE, $token, [
        'expires' => $expires,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    // Free access members: count the sign-in for Chirp Internal (counts only, never content).
    $st = chirpDb()->prepare('SELECT id, email FROM users WHERE id = ?');
    $st->execute([$userId]);
    if ($u = $st->fetch()) { require_once __DIR__ . '/watch-lib.php'; watchHit($u, 'signin'); }
}

function chirpEndSession(): void
{
    $t = $_COOKIE[CHIRP_COOKIE] ?? '';
    if ($t !== '') chirpDb()->prepare('DELETE FROM sessions WHERE token = ?')->execute([hash('sha256', $t)]);
    setcookie(CHIRP_COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
}

/** The signed-in user, with the subscription status refreshed when it's stale. */
function chirpCurrentUser(bool $refresh = true): ?array
{
    $t = $_COOKIE[CHIRP_COOKIE] ?? '';
    if ($t === '' || !preg_match('/^[a-f0-9]{64}$/', $t)) return null;
    $st = chirpDb()->prepare('SELECT u.* FROM sessions s JOIN users u ON u.id = s.user_id WHERE s.token = ? AND s.expires > ?');
    $st->execute([hash('sha256', $t), time()]);
    $u = $st->fetch();
    if (!$u) return null;
    if ($refresh && $u['subscription'] && time() - (int) $u['checked_at'] > CHIRP_RECHECK_SECONDS) {
        $u = chirpRefreshSubscription($u);
    }
    if (chirpIsComp((string) $u['email'])) { require_once __DIR__ . '/watch-lib.php'; watchHit($u, 'seen'); }
    return $u;
}

// ----- Stripe -----

function chirpStripe(string $method, string $path, array $params = []): array
{
    $key = chirpSettings()['stripe_secret_key'] ?? '';
    if ($key === '') throw new RuntimeException('stripe_not_configured');
    // CHIRP_STRIPE_TEST_BASE points at a local fake Stripe in tests only; it is never set on the live server.
    $base = (PHP_SAPI === 'cli-server' && getenv('CHIRP_STRIPE_TEST_BASE')) ? (string) getenv('CHIRP_STRIPE_TEST_BASE') : 'https://api.stripe.com/v1/';
    $url = $base . ltrim($path, '/');
    $ch = curl_init();
    $body = http_build_query($params);
    if ($method === 'GET' && $body !== '') $url .= '?' . $body;
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $key . ':',
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => ['Stripe-Version: 2024-06-20'],
    ]);
    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data) || $code >= 400) {
        error_log('Chirp Stripe error ' . $code . ': ' . substr((string) $raw, 0, 300));
        throw new RuntimeException('stripe_error');
    }
    return $data;
}

function chirpCheckoutUrl(array $u, string $plan): string
{
    $p = CHIRP_PLANS[$plan] ?? CHIRP_PLANS['monthly'];
    $base = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com');
    $params = [
        'mode' => 'subscription',
        'client_reference_id' => (string) $u['id'],
        'line_items' => [[
            'quantity' => 1,
            'price_data' => [
                'currency' => 'usd',
                'product' => CHIRP_PRODUCT,
                'unit_amount' => $p['amount'],
                'recurring' => ['interval' => $p['interval']],
            ],
        ]],
        'subscription_data' => ['trial_period_days' => CHIRP_TRIAL_DAYS, 'metadata' => ['app' => 'chirp', 'plan' => $plan]],
        'payment_method_collection' => 'always',
        'allow_promotion_codes' => 'true',
        'success_url' => $base . '/api/account.php?action=return&session_id={CHECKOUT_SESSION_ID}',
        'cancel_url' => $base . '/join/?canceled=1',
        'metadata' => ['app' => 'chirp'],
    ];
    if ($u['customer']) {
        // Returning member: no second free trial.
        $params['customer'] = $u['customer'];
        unset($params['subscription_data']['trial_period_days']);
    } else {
        // After the review program's free three months, the first plan starts without another trial.
        if (is_file(__DIR__ . '/review-lib.php')) { require_once __DIR__ . '/review-lib.php'; if (reviewWasReviewer((string) $u['email'])) unset($params['subscription_data']['trial_period_days']); }
        // Same after a free-month code.
        if (is_file(__DIR__ . '/freemonth-lib.php')) { require_once __DIR__ . '/freemonth-lib.php'; if (fmWasUsed((string) $u['email']) && !fmHasAccess((string) $u['email'])) unset($params['subscription_data']['trial_period_days']); }
        $params['customer_email'] = $u['email'];
    }
    $s = chirpStripe('POST', 'checkout/sessions', $params);
    return (string) $s['url'];
}

function chirpSaveSub(int $userId, array $sub): array
{
    chirpDb()->prepare('UPDATE users SET subscription = ?, customer = ?, status = ?, trial_end = ?, checked_at = ? WHERE id = ?')
        ->execute([$sub['id'], is_array($sub['customer']) ? $sub['customer']['id'] : $sub['customer'], $sub['status'], $sub['trial_end'] ?? null, time(), $userId]);
    $st = chirpDb()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$userId]);
    return $st->fetch();
}

function chirpRefreshSubscription(array $u): array
{
    try {
        if ($u['subscription']) {
            return chirpSaveSub((int) $u['id'], chirpStripe('GET', 'subscriptions/' . $u['subscription']));
        }
        if ($u['customer']) {
            $list = chirpStripe('GET', 'subscriptions', ['customer' => $u['customer'], 'status' => 'all', 'limit' => 1]);
            if (!empty($list['data'][0])) return chirpSaveSub((int) $u['id'], $list['data'][0]);
        }
    } catch (Throwable $e) {
        // Stripe unreachable: keep the last known status rather than locking people out.
    }
    return $u;
}

// ----- Responses -----

function chirpJson(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function chirpPublicUser(array $u): array
{
    $sponsor = null;
    if (!empty($u['seat_id'])) {
        require_once __DIR__ . '/gift-lib.php';
        $s = giftSponsorForUser($u);
        if ($s) $sponsor = giftPublicSponsor($s);
    }
    return [
        'signedIn' => true,
        'email' => $u['email'],
        'sponsor' => $sponsor,
        'ownBilling' => (bool) $u['customer'],
        'plan' => $u['plan'],
        'status' => chirpIsComp($u['email']) ? 'comp' : $u['status'],
        'access' => chirpHasAccess($u),
        'trialEnd' => $u['trial_end'] ? (int) $u['trial_end'] : null,
    ];
}
