<?php
// Chirp account endpoints.
//   POST ?action=signup  {email, password, plan, age13, terms}  -> {url} (Stripe checkout)
//   GET  ?action=return&session_id=...                           -> redirect into the app
//   POST ?action=login   {email, password}                       -> {ok} or {needsPayment, url}
//   GET  ?action=me                                              -> account summary
//   POST ?action=logout
//   POST ?action=billing                                         -> {url} (Stripe customer portal)
//   POST ?action=forgot  {email}                                 -> always {ok}
//   POST ?action=reset   {token, password}                       -> {ok}

declare(strict_types=1);
require_once __DIR__ . '/auth-lib.php';

header('X-Content-Type-Options: nosniff');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$in = [];
if ($method === 'POST') {
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];
    // Same-site requests only.
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) chirpJson(['error' => 'Bad origin'], 403);
}

try {
    chirpDb();
} catch (Throwable $e) {
    error_log('Chirp accounts DB error: ' . $e->getMessage());
    chirpJson(['error' => 'Accounts are not available right now. Please try again soon.'], 503);
}

function limitAttempts(string $kind, int $max): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'x';
    $file = sys_get_temp_dir() . '/chirp-' . $kind . '-' . hash('sha256', $ip);
    $now = time();
    $hits = is_file($file) ? array_filter(array_map('intval', explode(',', (string) @file_get_contents($file))), fn($t) => $now - $t < 900) : [];
    $hits[] = $now;
    @file_put_contents($file, implode(',', $hits), LOCK_EX);
    if (count($hits) > $max) chirpJson(['error' => 'Too many tries. Please wait a few minutes and try again.'], 429);
}

function findUser(string $email): ?array
{
    $st = chirpDb()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([chirpNormEmail($email)]);
    return $st->fetch() ?: null;
}

/** Plain-text email from support@playchirp.com. Returns false (and logs) if the server refused it. */
function chirpMail(string $to, string $subject, string $body): bool
{
    $headers = "From: Chirp <support@playchirp.com>\r\nReply-To: support@playchirp.com\r\nContent-Type: text/plain; charset=utf-8";
    $ok = @mail($to, $subject, $body, $headers, '-f support@playchirp.com') || @mail($to, $subject, $body, $headers);
    if (!$ok) error_log('Chirp mail failed: ' . $subject);
    return $ok;
}

/** Welcome + membership confirmation after checkout: plan, price, trial end date and how to cancel. */
function chirpWelcomeEmail(array $u): bool
{
    $plan = ($u['plan'] ?? '') === 'yearly' ? 'yearly' : 'monthly';
    $price = $plan === 'yearly' ? '$49.99 a year' : '$4.99 a month';
    $host = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com');
    $trialing = ($u['status'] ?? '') === 'trialing' && !empty($u['trial_end']);
    $when = $trialing ? date('l, F j, Y', (int) $u['trial_end']) : '';
    $lines = [
        'Hi, and welcome to Chirp!',
        '',
        $trialing
            ? "Your 14-day free trial has started. You won't be charged today. Your first payment of {$price} is on {$when}, unless you cancel before then."
            : "Your Chirp membership is active at {$price}.",
        '',
        'Your plan: Chirp ' . ($plan === 'yearly' ? 'Yearly' : 'Monthly') . " ({$price}, renews automatically until you cancel)",
        'Your login: ' . $u['email'],
        '',
        'To cancel or change your plan anytime: open Chirp, go to Settings, and tap "Manage plan, payment or cancel":',
        $host . '/settings/',
        $trialing ? "Cancel before {$when} and you won't pay anything." : 'When you cancel, you keep Chirp until the end of the time you paid for.',
        '',
        'Three good ways to start:',
        '1. Tell Chirp what is going on, in your own words: ' . $host . '/chat/',
        '2. Try a one-minute calm-down tool: ' . $host . '/tools/',
        '3. Add Chirp to your home screen so it opens in one tap (Share, then Add to Home Screen on iPhone).',
        '',
        'Chirp is a skills app, not therapy or an emergency service. If you are ever in crisis, call or text 988, text HOME to 741741, or call 911.',
        '',
        'Questions? Just reply to this email.',
        '',
        'Chirp',
        $host,
        'NewPath Innovations, 8282 Calvine Road #1080, Sacramento, CA 95828',
    ];
    return chirpMail($u['email'], $trialing ? 'Welcome to Chirp: your free trial has started' : 'Welcome to Chirp: your membership is active', implode("\n", $lines));
}

switch ($action) {
    case 'me':
        $u = chirpCurrentUser();
        chirpJson($u ? chirpPublicUser($u) : ['signedIn' => false, 'access' => false]);

    case 'signup':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        limitAttempts('signup', 10);
        $email = chirpNormEmail((string) ($in['email'] ?? ''));
        $pass = (string) ($in['password'] ?? '');
        $plan = ($in['plan'] ?? '') === 'yearly' ? 'yearly' : 'monthly';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200) chirpJson(['error' => 'Please enter a valid email address.'], 400);
        if (strlen($pass) < 8 || strlen($pass) > 200) chirpJson(['error' => 'Please use a password with at least 8 characters.'], 400);
        if (($in['age13'] ?? false) !== true) chirpJson(['error' => 'Chirp is for people 13 and older.'], 400);
        if (($in['terms'] ?? false) !== true) chirpJson(['error' => 'Please agree to the Terms of Use and Privacy Policy.'], 400);

        $u = findUser($email);
        if ($u) {
            // Existing account: only continue if the password matches.
            if (!password_verify($pass, $u['pass'])) chirpJson(['error' => 'That email already has an account. Please log in instead.'], 409);
            $u = chirpRefreshSubscription($u);
            if (chirpHasAccess($u)) {
                chirpStartSession((int) $u['id']);
                chirpJson(['ok' => true, 'next' => '/lobby/']);
            }
            chirpDb()->prepare('UPDATE users SET plan = ? WHERE id = ?')->execute([$plan, $u['id']]);
        } else {
            chirpDb()->prepare('INSERT INTO users (email, pass, plan, status, created_at) VALUES (?, ?, ?, "pending", ?)')
                ->execute([$email, password_hash($pass, PASSWORD_DEFAULT), $plan, time()]);
            $u = findUser($email);
            chirpCount(['signup_start' => 1, 'signup_plan:' . $plan => 1]);
        }
        if (chirpIsComp($email)) {
            chirpStartSession((int) $u['id']);
            chirpJson(['ok' => true, 'next' => '/lobby/']);
        }
        try {
            chirpJson(['url' => chirpCheckoutUrl($u, $plan)]);
        } catch (Throwable $e) {
            chirpJson(['error' => $e->getMessage() === 'stripe_not_configured'
                ? 'Sign-ups open very soon. Please check back shortly.'
                : 'We couldn\'t reach our payment service. Please try again in a moment.'], 503);
        }

    case 'return':
        $sid = (string) ($_GET['session_id'] ?? '');
        if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sid)) { header('Location: /join/'); exit; }
        try {
            $s = chirpStripe('GET', 'checkout/sessions/' . $sid, ['expand' => ['subscription']]);
        } catch (Throwable $e) {
            header('Location: /login/?error=checkout');
            exit;
        }
        $uid = (int) ($s['client_reference_id'] ?? 0);
        $st = chirpDb()->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$uid]);
        $u = $st->fetch();
        if (!$u || ($s['status'] ?? '') !== 'complete' || !is_array($s['subscription'] ?? null)) {
            header('Location: /join/?canceled=1');
            exit;
        }
        $firstTime = empty($u['subscription']) || $u['subscription'] !== ($s['subscription']['id'] ?? '');
        $u = chirpSaveSub($uid, $s['subscription']);
        if ($firstTime) {
            chirpCount(['signup_done' => 1]);
            chirpWelcomeEmail($u);
        }
        chirpStartSession($uid);
        header('Location: /lobby/?welcome=1');
        exit;

    case 'login':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        limitAttempts('login', 15);
        $u = findUser((string) ($in['email'] ?? ''));
        if (!$u || !password_verify((string) ($in['password'] ?? ''), $u['pass'])) {
            chirpJson(['error' => 'That email and password don\'t match. Please try again.'], 401);
        }
        if (password_needs_rehash($u['pass'], PASSWORD_DEFAULT)) {
            chirpDb()->prepare('UPDATE users SET pass = ? WHERE id = ?')->execute([password_hash((string) $in['password'], PASSWORD_DEFAULT), $u['id']]);
        }
        $u = chirpRefreshSubscription($u);
        if (chirpHasAccess($u)) {
            chirpStartSession((int) $u['id']);
            chirpJson(['ok' => true]);
        }
        // Never finished checkout, or the subscription ended.
        try {
            chirpJson(['needsPayment' => true, 'url' => chirpCheckoutUrl($u, $u['plan'] ?: 'monthly'), 'status' => $u['status']]);
        } catch (Throwable $e) {
            chirpJson(['error' => 'Your membership isn\'t active. Please try again in a moment.'], 402);
        }

    case 'logout':
        chirpEndSession();
        chirpJson(['ok' => true]);

    case 'billing':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        $u = chirpCurrentUser(false);
        if (!$u || !$u['customer']) chirpJson(['error' => 'No billing account found.'], 404);
        try {
            $p = chirpStripe('POST', 'billing_portal/sessions', [
                'customer' => $u['customer'],
                'return_url' => 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com') . '/settings/',
            ]);
            chirpDb()->prepare('UPDATE users SET checked_at = 0 WHERE id = ?')->execute([$u['id']]);
            chirpJson(['url' => $p['url']]);
        } catch (Throwable $e) {
            chirpJson(['error' => 'Billing is unavailable right now. Email support@playchirp.com and we\'ll help.'], 503);
        }

    case 'forgot':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        limitAttempts('forgot', 5);
        $u = findUser((string) ($in['email'] ?? ''));
        if ($u) {
            $token = bin2hex(random_bytes(24));
            chirpDb()->prepare('INSERT INTO resets (token, user_id, expires) VALUES (?, ?, ?)')
                ->execute([hash('sha256', $token), $u['id'], time() + 3600]);
            $link = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com') . '/login/?reset=' . $token;
            $body = "Hi,\n\nWe got a request to reset the password for your Chirp account. To choose a new one, open this link within the next hour:\n\n{$link}\n\nDidn't ask for this? You can ignore this email, and your password stays the same.\n\nNeed a hand? Just reply to this email.\n\nChirp\nhttps://playchirp.com";
            chirpMail($u['email'], 'Reset your Chirp password', $body);
        }
        chirpJson(['ok' => true]);

    case 'reset':
        if ($method !== 'POST') chirpJson(['error' => 'POST only'], 405);
        limitAttempts('reset', 10);
        $token = (string) ($in['token'] ?? '');
        $pass = (string) ($in['password'] ?? '');
        if (strlen($pass) < 8) chirpJson(['error' => 'Please use a password with at least 8 characters.'], 400);
        $st = chirpDb()->prepare('SELECT user_id FROM resets WHERE token = ? AND expires > ?');
        $st->execute([hash('sha256', $token), time()]);
        $r = $st->fetch();
        if (!$r) chirpJson(['error' => 'That reset link has expired. Please ask for a new one.'], 400);
        chirpDb()->prepare('UPDATE users SET pass = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $r['user_id']]);
        chirpDb()->prepare('DELETE FROM resets WHERE user_id = ?')->execute([$r['user_id']]);
        chirpDb()->prepare('DELETE FROM sessions WHERE user_id = ?')->execute([$r['user_id']]);
        chirpJson(['ok' => true]);

    default:
        chirpJson(['error' => 'Unknown action'], 404);
}
