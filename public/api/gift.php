<?php
// Gift Chirp and group seats. See gift-lib.php for how billing works.
//   POST ?action=buy      {kind, plan, name, email, adult, terms, ...}  -> {url} (Stripe checkout, card saved, no charge)
//   GET  ?action=return&session_id=...                                  -> redirect to the private sponsor page
//   POST ?action=check    {code}                                        -> {ok, kind, from, message}
//   POST ?action=redeem   {code, email, password, age13, terms, share?} -> {ok, next}  (share: groups only, time + skills)
//   POST ?action=manage   {k}                                           -> sponsor page data
//   POST ?action=label    {k, seat, label}
//   POST ?action=more     {k, n}                                        (groups)
//   POST ?action=release  {k, seat}                                     (groups: the person loses access, seat gets a new code)
//   POST ?action=newcode  {k, seat}                                     (unused code -> fresh code)
//   POST ?action=send     {k, email}                                    (gift: email it to the recipient now)
//   POST ?action=billing  {k}                                           -> {url} (Stripe portal for the sponsor)
//   POST ?action=lostlink {email}                                       -> always {ok}; emails a fresh private link

declare(strict_types=1);
require_once __DIR__ . '/gift-lib.php';

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$in = [];
if ($method === 'POST') {
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && parse_url($origin, PHP_URL_HOST) !== ($_SERVER['HTTP_HOST'] ?? '')) chirpJson(['error' => 'Bad origin'], 403);
} elseif ($action !== 'return') {
    chirpJson(['error' => 'POST only'], 405);
}

try {
    giftDb();
} catch (Throwable $e) {
    error_log('Chirp gift DB error: ' . $e->getMessage());
    chirpJson(['error' => 'Gifts are not available right now. Please try again soon.'], 503);
}

function giftLimit(string $kind, int $max): void
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'x';
    $file = sys_get_temp_dir() . '/chirp-gift-' . $kind . '-' . hash('sha256', $ip);
    $now = time();
    $hits = is_file($file) ? array_filter(array_map('intval', explode(',', (string) @file_get_contents($file))), fn($t) => $now - $t < 900) : [];
    $hits[] = $now;
    @file_put_contents($file, implode(',', $hits), LOCK_EX);
    if (count($hits) > $max) chirpJson(['error' => 'Too many tries. Please wait a few minutes and try again.'], 429);
}

function clean(mixed $v, int $max): string
{
    $s = trim(preg_replace('/\s+/u', ' ', (string) $v) ?? '');
    return mb_substr(strip_tags($s), 0, $max);
}

function sponsorFromInput(array $in): array
{
    $s = giftSponsorByToken((string) ($in['k'] ?? ''));
    if (!$s || $s['status'] === 'pending') chirpJson(['error' => 'That link isn\'t working. Ask for a fresh one below.'], 404);
    return $s;
}

function seatOf(array $s, mixed $seatId): array
{
    $st = giftDb()->prepare('SELECT * FROM seats WHERE id = ? AND sponsor_id = ?');
    $st->execute([(int) $seatId, $s['id']]);
    $seat = $st->fetch();
    if (!$seat) chirpJson(['error' => 'We couldn\'t find that code.'], 404);
    return $seat;
}

function managePayload(array $s): array
{
    $s = giftRefresh($s);
    $seats = [];
    foreach (giftSeats((int) $s['id']) as $r) {
        $seats[] = [
            'id' => (int) $r['id'],
            'code' => $r['code'],
            'label' => (string) $r['label'],
            'joined' => $r['user_id'] ? (int) $r['redeemed_at'] : null,
            // Groups only, and only when the member chose to share: time and skills, never chats.
            'usage' => $r['user_id'] && $s['kind'] !== 'gift' ? giftSeatUsage($s, (int) $r['user_id']) : null,
        ];
    }
    return [
        'kind' => $s['kind'],
        'plan' => $s['plan'],
        'name' => $s['name'],
        'email' => $s['email'],
        'groupName' => (string) $s['group_name'],
        'recipientName' => (string) $s['recipient_name'],
        'recipientEmail' => (string) $s['recipient_email'],
        'message' => (string) $s['message'],
        'billing' => $s['kind'] === 'invoice' ? 'invoice' : ($s['sub_status'] ?: 'waiting'),
        'canPortal' => (bool) $s['customer'],
        'seats' => $seats,
    ];
}

switch ($action) {
    case 'buy':
        giftLimit('buy', 10);
        $kind = ($in['kind'] ?? '') === 'group' ? 'group' : 'gift';
        $plan = ($in['plan'] ?? '') === 'yearly' ? 'yearly' : 'monthly';
        $name = clean($in['name'] ?? '', 60);
        $email = chirpNormEmail((string) ($in['email'] ?? ''));
        if ($name === '') chirpJson(['error' => $kind === 'gift' ? 'Please add your name so they know who the gift is from.' : 'Please add your name.'], 400);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200) chirpJson(['error' => 'Please enter a valid email address for billing.'], 400);
        if (($in['adult'] ?? false) !== true) chirpJson(['error' => 'The person paying needs to be 18 or older.'], 400);
        if (($in['terms'] ?? false) !== true) chirpJson(['error' => 'Please agree to the Terms of Use and Privacy Policy.'], 400);
        $recipEmail = '';
        $recipName = '';
        $message = '';
        $groupName = '';
        $seatsN = 1;
        if ($kind === 'gift') {
            if (($in['teen'] ?? false) !== true) chirpJson(['error' => 'Chirp is for people 13 and older, so please confirm the person you\'re giving it to is 13 or older.'], 400);
            $recipName = clean($in['recipientName'] ?? '', 40);
            $recipEmail = chirpNormEmail((string) ($in['recipientEmail'] ?? ''));
            if ($recipEmail !== '' && !filter_var($recipEmail, FILTER_VALIDATE_EMAIL)) chirpJson(['error' => 'Please check their email address, or leave it empty and give them the code yourself.'], 400);
            if ($recipEmail === $email) chirpJson(['error' => 'That\'s your own email. For yourself, start a regular membership instead.'], 400);
            $message = mb_substr(trim(strip_tags((string) ($in['message'] ?? ''))), 0, 400);
        } else {
            if (($in['teen'] ?? false) !== true) chirpJson(['error' => 'Please confirm everyone you give a code to is 13 or older and that you can pay for this group.'], 400);
            $groupName = clean($in['groupName'] ?? '', 60);
            $seatsN = (int) ($in['seats'] ?? 0);
            if ($seatsN < 1 || $seatsN > GIFT_MAX_SEATS) chirpJson(['error' => 'Please choose between 1 and ' . GIFT_MAX_SEATS . ' codes.'], 400);
        }
        $token = bin2hex(random_bytes(24));
        giftDb()->prepare('INSERT INTO sponsors (kind, plan, name, email, group_name, recipient_email, recipient_name, message, seats_max, manage_hash, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$kind, $plan, $name, $email, $groupName, $recipEmail, $recipName, $message, $seatsN, hash('sha256', $token), time()]);
        $sid = (int) giftDb()->lastInsertId();
        try {
            $cus = chirpStripe('POST', 'customers', [
                'email' => $email,
                'name' => $kind === 'group' && $groupName !== '' ? $groupName : $name,
                'description' => $kind === 'gift' ? 'Gift Chirp giver (billing contact)' : 'Chirp group sponsor (billing contact)',
                'metadata' => ['app' => 'chirp', 'role' => $kind === 'gift' ? 'gift_giver' : 'group_sponsor', 'sponsor_id' => (string) $sid],
            ]);
            giftDb()->prepare('UPDATE sponsors SET customer = ? WHERE id = ?')->execute([$cus['id'], $sid]);
            // Keep the token for the return trip without putting it in Stripe: a short-lived file in the data folder.
            @file_put_contents(chirpDataDir() . '/gift-pending-' . $sid . '.txt', $token, LOCK_EX);
            $co = chirpStripe('POST', 'checkout/sessions', [
                'mode' => 'setup',
                'customer' => $cus['id'],
                'payment_method_types' => ['card'],
                'client_reference_id' => (string) $sid,
                'metadata' => ['app' => 'chirp', 'kind' => $kind, 'sponsor_id' => (string) $sid],
                'setup_intent_data' => ['metadata' => ['app' => 'chirp', 'kind' => $kind, 'sponsor_id' => (string) $sid]],
                'success_url' => giftBase() . '/api/gift.php?action=return&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => giftBase() . ($kind === 'group' ? '/groups/' : '/gift/') . '?canceled=1',
            ]);
            chirpCount(['gift_start' => 1, 'gift_kind:' . $kind => 1]);
            chirpJson(['url' => (string) $co['url']]);
        } catch (Throwable $e) {
            chirpJson(['error' => $e->getMessage() === 'stripe_not_configured'
                ? 'Gifts open very soon. Please check back shortly.'
                : 'We couldn\'t reach our payment service. Please try again in a moment.'], 503);
        }

    case 'return':
        $sid = (string) ($_GET['session_id'] ?? '');
        if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $sid)) { header('Location: /gift/'); exit; }
        try {
            $co = chirpStripe('GET', 'checkout/sessions/' . $sid, ['expand' => ['setup_intent']]);
        } catch (Throwable $e) {
            header('Location: /gift/?error=checkout');
            exit;
        }
        $s = giftSponsor((int) ($co['client_reference_id'] ?? 0));
        $pmRaw = $co['setup_intent']['payment_method'] ?? null;
        $pm = is_array($pmRaw) ? ($pmRaw['id'] ?? null) : $pmRaw;
        if (!$s || ($co['status'] ?? '') !== 'complete' || !$pm || ($co['customer'] ?? '') !== $s['customer']) {
            header('Location: /gift/?canceled=1');
            exit;
        }
        $tokenFile = chirpDataDir() . '/gift-pending-' . $s['id'] . '.txt';
        $token = is_file($tokenFile) ? trim((string) file_get_contents($tokenFile)) : '';
        if ($s['status'] === 'pending') {
            try {
                chirpStripe('POST', 'customers/' . $s['customer'], ['invoice_settings' => ['default_payment_method' => $pm]]);
            } catch (Throwable $e) {
                error_log('Chirp gift: could not set default card for sponsor ' . $s['id']);
            }
            giftDb()->prepare('UPDATE sponsors SET payment_method = ?, status = "ready" WHERE id = ?')->execute([$pm, $s['id']]);
            giftAddSeats((int) $s['id'], (int) $s['seats_max']);
            $s = giftSponsor((int) $s['id']);
            if ($token === '') {
                // Token file lost: issue a new private link.
                $token = bin2hex(random_bytes(24));
                giftDb()->prepare('UPDATE sponsors SET manage_hash = ? WHERE id = ?')->execute([hash('sha256', $token), $s['id']]);
            }
            giftMailSponsor($s, $token);
            if ($s['kind'] === 'gift' && $s['recipient_email'] !== '') {
                giftMailRecipient($s, $s['recipient_email'], giftSeats((int) $s['id'])[0]['code']);
            }
            chirpCount(['gift_done' => 1, 'gift_done:' . $s['kind'] => 1]);
        }
        @unlink($tokenFile);
        if ($token === '') { header('Location: /sponsor/?lost=1'); exit; }
        header('Location: /sponsor/?new=1#k=' . $token);
        exit;

    case 'check':
        giftLimit('check', 30);
        $code = giftNormCode((string) ($in['code'] ?? ''));
        $st = giftDb()->prepare('SELECT * FROM seats WHERE code = ?');
        $st->execute([$code]);
        $seat = $code !== '' ? $st->fetch() : null;
        $s = $seat ? giftSponsor((int) $seat['sponsor_id']) : null;
        if (!$seat || !$s || $s['status'] !== 'ready') chirpJson(['error' => 'That code doesn\'t look right. Please check it and try again.'], 404);
        if ($seat['user_id']) chirpJson(['error' => 'That code has already been used. If it was you, just log in.'], 409);
        chirpJson([
            'ok' => true,
            'code' => $code,
            'kind' => $s['kind'] === 'gift' ? 'gift' : 'group',
            'from' => $s['kind'] === 'gift' ? $s['name'] : ($s['group_name'] ?: $s['name']),
            'name' => $s['kind'] === 'gift' ? (string) $s['recipient_name'] : '',
            'message' => $s['kind'] === 'gift' ? (string) $s['message'] : '',
            'canShare' => $s['kind'] !== 'gift' && empty($s['totals_only']),
        ]);

    case 'redeem':
        giftLimit('redeem', 12);
        $code = giftNormCode((string) ($in['code'] ?? ''));
        $email = chirpNormEmail((string) ($in['email'] ?? ''));
        $pass = (string) ($in['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200) chirpJson(['error' => 'Please enter a valid email address.'], 400);
        if (strlen($pass) < 8 || strlen($pass) > 200) chirpJson(['error' => 'Please use a password with at least 8 characters.'], 400);
        if (($in['age13'] ?? false) !== true) chirpJson(['error' => 'Chirp is for people 13 and older.'], 400);
        if (($in['terms'] ?? false) !== true) chirpJson(['error' => 'Please agree to the Terms of Use and Privacy Policy.'], 400);
        $db = giftDb();
        $st = $db->prepare('SELECT * FROM seats WHERE code = ?');
        $st->execute([$code]);
        $seat = $code !== '' ? $st->fetch() : null;
        $s = $seat ? giftSponsor((int) $seat['sponsor_id']) : null;
        if (!$seat || !$s || $s['status'] !== 'ready') chirpJson(['error' => 'That code doesn\'t look right. Please check it and try again.'], 404);
        if ($seat['user_id']) chirpJson(['error' => 'That code has already been used. If it was you, just log in.'], 409);
        if ($email === $s['email'] && $s['kind'] === 'gift') chirpJson(['error' => 'This gift is for someone else. Please pass the code to them.'], 400);

        $st = $db->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u) {
            if (!password_verify($pass, $u['pass'])) chirpJson(['error' => 'That email already has a Chirp account. Use its password to add this code to it.'], 409);
            if (!empty($u['seat_id'])) {
                $cur = giftSponsorForUser($u);
                if ($cur && giftSponsorCovers($cur)) chirpJson(['error' => 'Your account is already covered by a gift or group. Please pass this code to someone else.'], 409);
            }
        } else {
            $db->prepare('INSERT INTO users (email, pass, plan, status, created_at) VALUES (?, ?, NULL, "sponsored", ?)')
                ->execute([$email, password_hash($pass, PASSWORD_DEFAULT), time()]);
            $st->execute([$email]);
            $u = $st->fetch();
        }
        // Claim the seat first (only one person can win a race for it).
        $claim = $db->prepare('UPDATE seats SET user_id = ?, redeemed_at = ? WHERE id = ? AND user_id IS NULL');
        $claim->execute([$u['id'], time(), $seat['id']]);
        if ($claim->rowCount() !== 1) chirpJson(['error' => 'That code has already been used. If it was you, just log in.'], 409);
        try {
            $s = giftBillOneMore($s);
        } catch (Throwable $e) {
            $db->prepare('UPDATE seats SET user_id = NULL, redeemed_at = NULL WHERE id = ?')->execute([$seat['id']]);
            error_log('Chirp gift: billing failed on redeem for sponsor ' . $s['id'] . ': ' . $e->getMessage());
            chirpJson(['error' => 'We couldn\'t start this membership right now. Please try again in a few minutes, or ask the person who gave you the code to check with support@playchirp.com.'], 503);
        }
        if (!giftSponsorCovers($s)) {
            // The payer's card was declined (subscription incomplete): don't hand out access.
            $db->prepare('UPDATE seats SET user_id = NULL, redeemed_at = NULL WHERE id = ?')->execute([$seat['id']]);
            if ($s['kind'] === 'group') { try { giftSetQuantity($s, giftJoinedCount((int) $s['id'])); } catch (Throwable $e) {} }
            chirpJson(['error' => 'The payment for this code didn\'t go through. Please ask the person who gave it to you to update their card, then try again.'], 402);
        }
        if (!empty($u['seat_id']) && (int) $u['seat_id'] !== (int) $seat['id']) {
            // Their old gift or group ended: free that old seat.
            $db->prepare('UPDATE seats SET user_id = NULL, redeemed_at = NULL WHERE id = ? AND user_id = ?')->execute([$u['seat_id'], $u['id']]);
        }
        $db->prepare('UPDATE users SET seat_id = ? WHERE id = ?')->execute([$seat['id'], $u['id']]);
        if ($s['kind'] !== 'gift' && ($in['share'] ?? false) === true) {
            try { giftShareStart($s, (int) $u['id'], (string) $seat['label']); } catch (Throwable $e) { error_log('Chirp gift: share link failed: ' . $e->getMessage()); }
        }
        chirpCount(['gift_redeem' => 1, 'gift_redeem:' . $s['kind'] => 1]);
        require_once __DIR__ . '/welcome-lib.php';
        welcomeSend($email, 'gift_member', ['email' => $email, 'name' => $s['kind'] === 'gift' ? (string) $s['recipient_name'] : '', 'from' => $s['kind'] === 'gift' ? (string) $s['name'] : (string) ($s['group_name'] ?: $s['name'])]);
        chirpStartSession((int) $u['id']);
        $own = in_array($u['status'], ['trialing', 'active', 'past_due'], true) && $u['customer'];
        chirpJson(['ok' => true, 'next' => $own ? '/settings/?covered=1' : '/lobby/?welcome=1', 'ownBilling' => (bool) $own]);

    case 'manage':
        giftLimit('manage', 60);
        chirpJson(managePayload(sponsorFromInput($in)));

    case 'label':
        $s = sponsorFromInput($in);
        $seat = seatOf($s, $in['seat'] ?? 0);
        giftDb()->prepare('UPDATE seats SET label = ? WHERE id = ?')->execute([clean($in['label'] ?? '', 40), $seat['id']]);
        if ($seat['user_id'] && ($link = giftShareLinkId($s, (int) $seat['user_id']))) {
            require_once __DIR__ . '/share-lib.php';
            shareRelabel(giftShareViewer($s), $link, clean($in['label'] ?? '', 40));
        }
        chirpJson(managePayload($s));

    case 'more':
        $s = sponsorFromInput($in);
        if ($s['kind'] === 'gift') chirpJson(['error' => 'A gift has one code. To give Chirp to someone else, start a new gift.'], 400);
        $n = (int) ($in['n'] ?? 0);
        $have = count(giftSeats((int) $s['id']));
        if ($n < 1 || $have + $n > GIFT_MAX_SEATS) chirpJson(['error' => 'You can have up to ' . GIFT_MAX_SEATS . ' codes. Email partners@playchirp.com for more.'], 400);
        giftAddSeats((int) $s['id'], $n);
        giftDb()->prepare('UPDATE sponsors SET seats_max = ? WHERE id = ?')->execute([$have + $n, $s['id']]);
        chirpJson(managePayload(giftSponsor((int) $s['id'])));

    case 'release':
        $s = sponsorFromInput($in);
        if ($s['kind'] === 'gift') chirpJson(['error' => 'To end a gift, use Billing to cancel it.'], 400);
        $seat = seatOf($s, $in['seat'] ?? 0);
        if (!$seat['user_id']) chirpJson(managePayload($s));
        try { giftShareStop($s, (int) $seat['user_id']); } catch (Throwable $e) {}
        giftDb()->prepare('UPDATE users SET seat_id = NULL WHERE id = ? AND seat_id = ?')->execute([$seat['user_id'], $seat['id']]);
        giftDb()->prepare('UPDATE seats SET user_id = NULL, redeemed_at = NULL, label = NULL, code = ? WHERE id = ?')->execute([giftNewCode(), $seat['id']]);
        try {
            $s = giftSetQuantity($s, giftJoinedCount((int) $s['id']));
        } catch (Throwable $e) {
            error_log('Chirp gift: could not lower quantity for sponsor ' . $s['id']);
        }
        chirpJson(managePayload(giftSponsor((int) $s['id'])));

    case 'newcode':
        $s = sponsorFromInput($in);
        $seat = seatOf($s, $in['seat'] ?? 0);
        if ($seat['user_id']) chirpJson(['error' => 'This code is already in use.'], 409);
        giftDb()->prepare('UPDATE seats SET code = ? WHERE id = ? AND user_id IS NULL')->execute([giftNewCode(), $seat['id']]);
        chirpJson(managePayload($s));

    case 'send':
        giftLimit('send', 10);
        $s = sponsorFromInput($in);
        if ($s['kind'] !== 'gift') chirpJson(['error' => 'Only gifts can be emailed from here.'], 400);
        $to = chirpNormEmail((string) ($in['email'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) chirpJson(['error' => 'Please enter a valid email address.'], 400);
        $seat = giftSeats((int) $s['id'])[0] ?? null;
        if (!$seat || $seat['user_id']) chirpJson(['error' => 'This gift has already been opened.'], 409);
        giftDb()->prepare('UPDATE sponsors SET recipient_email = ? WHERE id = ?')->execute([$to, $s['id']]);
        giftMailRecipient($s, $to, $seat['code']);
        chirpJson(['ok' => true] + managePayload(giftSponsor((int) $s['id'])));

    case 'billing':
        $s = sponsorFromInput($in);
        if (!$s['customer']) chirpJson(['error' => 'This group is billed by invoice. Email partners@playchirp.com with billing questions.'], 400);
        try {
            $p = chirpStripe('POST', 'billing_portal/sessions', ['customer' => $s['customer'], 'return_url' => giftBase() . '/sponsor/']);
            giftDb()->prepare('UPDATE sponsors SET checked_at = 0 WHERE id = ?')->execute([$s['id']]);
            chirpJson(['url' => $p['url']]);
        } catch (Throwable $e) {
            chirpJson(['error' => 'Billing is unavailable right now. Email support@playchirp.com and we\'ll help.'], 503);
        }

    case 'lostlink':
        giftLimit('lostlink', 5);
        $email = chirpNormEmail((string) ($in['email'] ?? ''));
        $st = giftDb()->prepare('SELECT * FROM sponsors WHERE email = ? AND status = "ready"');
        $st->execute([$email]);
        foreach ($st->fetchAll() as $s) {
            $token = bin2hex(random_bytes(24));
            giftDb()->prepare('UPDATE sponsors SET manage_hash = ? WHERE id = ?')->execute([hash('sha256', $token), $s['id']]);
            $what = $s['kind'] === 'gift' ? 'gift' . ($s['recipient_name'] ? ' for ' . $s['recipient_name'] : '') : 'group' . ($s['group_name'] ? ' ' . $s['group_name'] : '');
            giftMail($s['email'], 'Your private Chirp ' . ($s['kind'] === 'gift' ? 'gift' : 'group') . ' link', "Hi {$s['name']},\n\nHere's a fresh private link for your Chirp {$what}. Your old link no longer works.\n\n" . giftManageUrl($token) . "\n\nIf you didn't ask for this, you can ignore it, but please use the new link from now on.\n\nChirp\nhttps://playchirp.com");
        }
        chirpJson(['ok' => true]);

    default:
        chirpJson(['error' => 'Unknown action'], 404);
}
