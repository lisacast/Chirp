<?php
// Gift Chirp and sponsored seats.
//
// A "sponsor" pays for someone else's Chirp:
//   kind 'gift'    one person gives Chirp to one person (one code)
//   kind 'group'   a clinician, program or partner pays for the people they hand codes to
//   kind 'invoice' a partner billed outside Stripe (by invoice), set up in Chirp Internal
//
// The sponsor is the billing contact. Their email is the Stripe customer, so every
// receipt, failed-payment notice and renewal reminder goes to them. The member who
// uses Chirp never has a Stripe customer of their own, so they only ever hear from
// Chirp about the app itself.
//
// Money flow: at checkout the sponsor only saves a card (no charge). Billing starts
// when a code is redeemed. A gift is billed from the day it is opened (no free trial,
// owner 2026-12-03: a trial on a gift confused people). A group pays per person who
// has joined (quantity = joined seats), also with no trial.
//
// Sponsors manage everything from a private link (/sponsor/#k=TOKEN). We store only
// a hash of that token. Sponsors see each seat's own label and join date, never the
// member's email, chats, moods or progress.

declare(strict_types=1);
require_once __DIR__ . '/auth-lib.php';

const GIFT_MAX_SEATS = 500;
const GIFT_LIVE_STATUSES = ['trialing', 'active', 'past_due'];

function giftDb(): PDO
{
    static $ready = false;
    $db = chirpDb();
    if ($ready) return $db;
    $db->exec('CREATE TABLE IF NOT EXISTS sponsors (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        kind TEXT NOT NULL,
        plan TEXT NOT NULL DEFAULT "monthly",
        name TEXT NOT NULL,
        email TEXT NOT NULL,
        group_name TEXT,
        recipient_email TEXT,
        recipient_name TEXT,
        message TEXT,
        seats_max INTEGER NOT NULL DEFAULT 1,
        customer TEXT,
        payment_method TEXT,
        subscription TEXT,
        sub_item TEXT,
        sub_status TEXT,
        status TEXT NOT NULL DEFAULT "pending",
        manage_hash TEXT NOT NULL,
        checked_at INTEGER NOT NULL DEFAULT 0,
        created_at INTEGER NOT NULL
    )');
    $db->exec('CREATE TABLE IF NOT EXISTS seats (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        sponsor_id INTEGER NOT NULL,
        code TEXT UNIQUE NOT NULL,
        label TEXT,
        user_id INTEGER,
        redeemed_at INTEGER,
        created_at INTEGER NOT NULL
    )');
    $cols = array_column($db->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    if (!in_array('seat_id', $cols, true)) $db->exec('ALTER TABLE users ADD COLUMN seat_id INTEGER');
    $ready = true;
    return $db;
}

function giftNewCode(): string
{
    $abc = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O, 1/I/L
    for ($try = 0; $try < 20; $try++) {
        $c = 'CHIRP-';
        for ($i = 0; $i < 8; $i++) {
            if ($i === 4) $c .= '-';
            $c .= $abc[random_int(0, strlen($abc) - 1)];
        }
        $st = giftDb()->prepare('SELECT 1 FROM seats WHERE code = ?');
        $st->execute([$c]);
        if (!$st->fetch()) return $c;
    }
    throw new RuntimeException('code_space');
}

function giftNormCode(string $c): string
{
    $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $c) ?? '');
    if (str_starts_with($c, 'CHIRP')) $c = substr($c, 5);
    if (strlen($c) !== 8) return '';
    return 'CHIRP-' . substr($c, 0, 4) . '-' . substr($c, 4, 4);
}

function giftAddSeats(int $sponsorId, int $n): void
{
    $ins = giftDb()->prepare('INSERT INTO seats (sponsor_id, code, created_at) VALUES (?, ?, ?)');
    for ($i = 0; $i < $n; $i++) $ins->execute([$sponsorId, giftNewCode(), time()]);
}

function giftSponsor(int $id): ?array
{
    $st = giftDb()->prepare('SELECT * FROM sponsors WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function giftSponsorByToken(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) return null;
    $st = giftDb()->prepare('SELECT * FROM sponsors WHERE manage_hash = ?');
    $st->execute([hash('sha256', $token)]);
    return $st->fetch() ?: null;
}

function giftSeats(int $sponsorId): array
{
    $st = giftDb()->prepare('SELECT * FROM seats WHERE sponsor_id = ? ORDER BY id');
    $st->execute([$sponsorId]);
    return $st->fetchAll();
}

function giftJoinedCount(int $sponsorId): int
{
    $st = giftDb()->prepare('SELECT COUNT(*) FROM seats WHERE sponsor_id = ? AND user_id IS NOT NULL');
    $st->execute([$sponsorId]);
    return (int) $st->fetchColumn();
}

function giftBase(): string
{
    return 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com');
}

function giftManageUrl(string $token): string
{
    return giftBase() . '/sponsor/#k=' . $token;
}

function giftRedeemUrl(string $code): string
{
    return giftBase() . '/redeem/?code=' . rawurlencode($code);
}

// ----- Stripe: subscriptions billed to the sponsor -----

function giftPriceData(string $plan): array
{
    $p = CHIRP_PLANS[$plan] ?? CHIRP_PLANS['monthly'];
    return [
        'currency' => 'usd',
        'product' => CHIRP_PRODUCT,
        'unit_amount' => $p['amount'],
        'recurring' => ['interval' => $p['interval']],
    ];
}

function giftSaveSub(int $sponsorId, array $sub): array
{
    $item = $sub['items']['data'][0]['id'] ?? null;
    giftDb()->prepare('UPDATE sponsors SET subscription = ?, sub_item = COALESCE(?, sub_item), sub_status = ?, checked_at = ? WHERE id = ?')
        ->execute([$sub['id'], $item, $sub['status'], time(), $sponsorId]);
    return giftSponsor($sponsorId) ?? [];
}

/** Start or grow the sponsor's subscription after a code is redeemed. */
function giftBillOneMore(array $s): array
{
    if ($s['kind'] === 'invoice') return $s;
    $live = $s['subscription'] && in_array($s['sub_status'], GIFT_LIVE_STATUSES, true);
    if ($live && $s['kind'] === 'gift') return $s; // the gift is already running
    if ($live) return giftSetQuantity($s, giftJoinedCount((int) $s['id']));
    $params = [
        'customer' => $s['customer'],
        'items' => [['price_data' => giftPriceData($s['plan']), 'quantity' => $s['kind'] === 'group' ? max(1, giftJoinedCount((int) $s['id'])) : 1]],
        'metadata' => ['app' => 'chirp', 'kind' => $s['kind'], 'sponsor_id' => (string) $s['id'], 'plan' => $s['plan']],
        'payment_behavior' => 'allow_incomplete',
    ];
    if ($s['payment_method']) $params['default_payment_method'] = $s['payment_method'];
    return giftSaveSub((int) $s['id'], chirpStripe('POST', 'subscriptions', $params));
}

/** Keep a group's subscription quantity equal to the people who have joined. */
function giftSetQuantity(array $s, int $qty): array
{
    if ($s['kind'] !== 'group' || !$s['subscription']) return $s;
    if ($qty <= 0) {
        try {
            chirpStripe('DELETE', 'subscriptions/' . $s['subscription'], ['prorate' => 'true']);
        } catch (Throwable $e) {
            error_log('Chirp gift: could not cancel empty group subscription ' . $s['subscription']);
        }
        giftDb()->prepare('UPDATE sponsors SET subscription = NULL, sub_item = NULL, sub_status = NULL WHERE id = ?')->execute([$s['id']]);
        return giftSponsor((int) $s['id']) ?? $s;
    }
    if (!$s['sub_item']) $s = giftRefresh($s, true);
    $sub = chirpStripe('POST', 'subscriptions/' . $s['subscription'], [
        'items' => [['id' => $s['sub_item'], 'quantity' => $qty]],
        'proration_behavior' => 'create_prorations',
    ]);
    return giftSaveSub((int) $s['id'], $sub);
}

function giftRefresh(array $s, bool $force = false): array
{
    if (!$s['subscription'] || (!$force && time() - (int) $s['checked_at'] < CHIRP_RECHECK_SECONDS)) return $s;
    try {
        return giftSaveSub((int) $s['id'], chirpStripe('GET', 'subscriptions/' . $s['subscription']));
    } catch (Throwable $e) {
        return $s; // Stripe unreachable: keep the last known status
    }
}

/** Does this sponsor currently cover the people it gave codes to? */
function giftSponsorCovers(array $s): bool
{
    if ($s['status'] !== 'ready') return false;
    if ($s['kind'] === 'invoice') return true;
    return $s['subscription'] && in_array($s['sub_status'], GIFT_LIVE_STATUSES, true);
}

/** The sponsor behind a member's seat, refreshed when stale; null if none. */
function giftSponsorForUser(array $u): ?array
{
    if (empty($u['seat_id'])) return null;
    $st = giftDb()->prepare('SELECT sponsor_id FROM seats WHERE id = ? AND user_id = ?');
    $st->execute([$u['seat_id'], $u['id']]);
    $sid = $st->fetchColumn();
    if (!$sid) return null;
    $s = giftSponsor((int) $sid);
    return $s ? giftRefresh($s) : null;
}

/** What a member may see about who covers them. Never billing details. */
function giftPublicSponsor(array $s): array
{
    return [
        'kind' => $s['kind'] === 'gift' ? 'gift' : 'group',
        'from' => $s['kind'] === 'gift' ? $s['name'] : ($s['group_name'] ?: $s['name']),
        'active' => giftSponsorCovers($s),
        'canShare' => $s['kind'] !== 'gift',
    ];
}

// ----- Email (plain text, from support@) -----

function giftMail(string $to, string $subject, string $body): void
{
    $headers = "From: Chirp <support@playchirp.com>\r\nReply-To: support@playchirp.com\r\nContent-Type: text/plain; charset=utf-8";
    @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}

/** To the sponsor: the billing contact. */
function giftMailSponsor(array $s, string $token): void
{
    $plan = $s['plan'] === 'yearly' ? '$49.99 a year' : '$4.99 a month';
    $seats = giftSeats((int) $s['id']);
    if ($s['kind'] === 'gift') {
        $code = $seats[0]['code'] ?? '';
        $who = $s['recipient_name'] ? $s['recipient_name'] : 'the person you\'re giving it to';
        $body = "Hi {$s['name']},\n\nThank you for giving Chirp. Your gift is ready.\n\nGift code: {$code}\nRedeem link: " . giftRedeemUrl($code) . "\n\n"
            . "How billing works\nYou're the billing contact, so receipts and any billing emails come to you, not to {$who}. Your card isn't charged until the gift is opened. From that day it's {$plan} until you cancel.\n\n"
            . "Your private gift page\nSend or print the gift, change your card, or cancel anytime here. Please keep this link to yourself:\n" . giftManageUrl($token) . "\n\n"
            . "You'll never see their chats, moods or progress. Chirp keeps that private.\n\nQuestions? Just reply to this email.\n\nChirp\nhttps://playchirp.com";
        giftMail($s['email'], 'Your Chirp gift is ready', $body);
    } else {
        $n = count($seats);
        $body = "Hi {$s['name']},\n\nYour Chirp group" . ($s['group_name'] ? " for {$s['group_name']}" : '') . " is ready with {$n} codes.\n\n"
            . "How billing works\nYou're the billing contact, so receipts and billing emails come to you. Your members never get a bill. You pay {$plan} for each person who has joined with a code, and nothing for codes nobody has used.\n\n"
            . "Your private group page\nSee and print your codes, label them, add more, free up a seat or update billing here. Please keep this link to yourself:\n" . giftManageUrl($token) . "\n\n"
            . "Chirp never shows you anyone's chats, moods, progress or email address.\n\nQuestions? Just reply to this email.\n\nChirp\nhttps://playchirp.com";
        giftMail($s['email'], 'Your Chirp group is ready', $body);
    }
}

/** To the gift recipient: app-only, nothing about money. */
function giftMailRecipient(array $s, string $to, string $code): void
{
    $name = $s['recipient_name'] ? "Hi {$s['recipient_name']},\n\n" : "Hi,\n\n";
    $msg = trim((string) $s['message']);
    $body = $name . "{$s['name']} gave you Chirp, a friendly guide for practicing DBT skills for stress, big feelings and relationships.\n\n"
        . ($msg !== '' ? "A note from {$s['name']}:\n\"{$msg}\"\n\n" : '')
        . "Your gift code: {$code}\nOpen your gift: " . giftRedeemUrl($code) . "\n\n"
        . "It's all taken care of, so there's nothing to pay. Chirp is for people 13 and older, and your chats are never saved. {$s['name']} won't see what you write or practice.\n\n"
        . "Chirp\nhttps://playchirp.com";
    giftMail($to, "{$s['name']} gave you Chirp 🎁", $body);
}

// ----- Chirp Internal (admin): gifts, groups and invoiced partners -----

function giftAdminPost(): string
{
    $do = (string) ($_POST['do'] ?? '');
    if ($do !== 'gift_invoice') return '';
    $name = trim(strip_tags((string) ($_POST['name'] ?? '')));
    $group = trim(strip_tags((string) ($_POST['group'] ?? '')));
    $email = chirpNormEmail((string) ($_POST['email'] ?? ''));
    $n = (int) ($_POST['seats'] ?? 0);
    if ($group === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $n < 1 || $n > GIFT_MAX_SEATS) {
        return 'Please fill in the partner name, a billing email and between 1 and ' . GIFT_MAX_SEATS . ' codes.';
    }
    $token = bin2hex(random_bytes(24));
    giftDb()->prepare('INSERT INTO sponsors (kind, plan, name, email, group_name, seats_max, status, manage_hash, created_at) VALUES ("invoice", "monthly", ?, ?, ?, ?, "ready", ?, ?)')
        ->execute([mb_substr($name !== '' ? $name : $group, 0, 60), $email, mb_substr($group, 0, 60), $n, hash('sha256', $token), time()]);
    giftAddSeats((int) giftDb()->lastInsertId(), $n);
    $GLOBALS['giftNewLink'] = giftManageUrl($token);
    return '';
}

function giftAdminView(string $notice): string
{
    $o = hubIntro('Gifts and group codes', 'Two separate ways someone else pays: a gift for one person, and group codes for counselors, programs and partners. The person who pays is the billing contact and gets every receipt. The people using Chirp never get a bill.');
    if ($notice !== '') $o .= '<div class="err">' . hubH($notice) . '</div>';
    if (!empty($GLOBALS['giftNewLink'])) {
        $o .= '<div class="card tone-mint"><h3>Partner group made</h3><p>Send this private link to the partner’s contact. It shows their codes and who has joined, and it only appears once here, so copy it now.</p>' . hubCopy((string) $GLOBALS['giftNewLink'], 'Copy private link') . '</div>';
    }
    try {
        $rows = giftDb()->query('SELECT s.*, (SELECT COUNT(*) FROM seats WHERE sponsor_id = s.id) AS codes, (SELECT COUNT(*) FROM seats WHERE sponsor_id = s.id AND user_id IS NOT NULL) AS joined FROM sponsors s WHERE s.status = "ready" ORDER BY s.id DESC LIMIT 300')->fetchAll();
    } catch (Throwable $e) {
        $rows = [];
    }
    $t = ['gift' => [0, 0], 'group' => [0, 0], 'invoice' => [0, 0]];
    foreach ($rows as $r) { $t[$r['kind']][0]++; $t[$r['kind']][1] += (int) $r['joined']; }
    $o .= '<div class="grid">';
    foreach ([['Gifts given', $t['gift'][0], $t['gift'][1] . ' opened so far'], ['Paid groups', $t['group'][0], $t['group'][1] . ' people covered'], ['Invoiced partners', $t['invoice'][0], $t['invoice'][1] . ' people covered']] as [$l, $v, $s]) {
        $o .= '<div class="card"><div class="k">' . hubH($l) . '</div><div class="big">' . (int) $v . '</div><div class="sub">' . hubH($s) . '</div></div>';
    }
    $o .= '</div>';
    $kinds = ['gift' => 'Gift', 'group' => 'Card', 'invoice' => 'Invoice'];
    foreach ([['Gifts (one person each)', ['gift']], ['Group codes (counselors, programs and partners)', ['group', 'invoice']]] as [$title, $want]) {
        $o .= '<h2>' . hubH($title) . '</h2><div class="tablewrap"><table><thead><tr><th>Started</th><th>Pays by</th><th>Billing contact</th><th>For</th><th>Plan</th><th>Joined</th><th>Billing</th></tr></thead><tbody>';
        $n = 0;
        foreach ($rows as $r) {
            if (!in_array($r['kind'], $want, true)) continue;
            $n++;
            $for = $r['kind'] === 'gift' ? ($r['recipient_name'] ?: ($r['recipient_email'] ? 'by email' : 'code to hand over')) : $r['group_name'];
            $o .= '<tr><td>' . date('M j', (int) $r['created_at']) . '</td><td>' . $kinds[$r['kind']] . '</td><td>' . hubH($r['name']) . '<br><span class="sub">' . hubH($r['email']) . '</span></td><td>' . hubH((string) $for) . '</td><td>' . ($r['kind'] === 'invoice' ? '—' : ($r['plan'] === 'yearly' ? '$49.99/yr' : '$4.99/mo')) . '</td><td>' . (int) $r['joined'] . ' of ' . (int) $r['codes'] . '</td><td>' . hubH($r['kind'] === 'invoice' ? 'Invoice' : ($r['sub_status'] ?: 'Not started')) . '</td></tr>';
        }
        if (!$n) $o .= '<tr><td colspan="7">None yet.</td></tr>';
        $o .= '</tbody></table></div>';
    }
    $o .= '<h2>Posts about group codes</h2><p class="sub">For counselors, DBT programs and community groups. These point to playchirp.com/groups, kept separate from the Gift Chirp campaign.</p><div class="cards">';
    foreach ([
        ['LinkedIn', 'chirp-groups-linkedin.png', "Clinicians and program leaders: you can now cover Chirp for the people you serve.\n\nBuy codes and hand one to each client or group member as they sign up. You handle billing, and they practice DBT skills between sessions with no bills of their own. You pay only for people who join, and you can free up a seat anytime.\n\nPrivacy stays intact: you see whether a code has been used and when, never anyone's chats, moods or progress.\n\nChirp is an educational skills app for ages 13 and up, not therapy or a crisis service.\n\nplaychirp.com/groups\n\n#DBT #MentalHealth #Counseling #BehavioralHealth #DigitalHealth"],
        ['Facebook', 'chirp-groups-square.png', "Counselors, DBT programs and community groups: cover Chirp for the people you serve. Hand one code to each person, pay only for people who join, and never see anyone's chats. playchirp.com/groups"],
    ] as $i => [$where, $img, $text]) {
        $o .= '<article class="card item tone-' . ['sky', 'mint'][$i] . '"><div class="top"><h3>' . hubH($where) . '</h3><span class="tag">Group codes</span></div>' . hubCopy($text, 'Copy post')
            . '<a class="pair" href="' . hubFileUrl($img, true) . '" title="Download the matching image"><img src="' . hubFileUrl(preg_replace('/\.png$/', '.jpg', $img)) . '" alt="" loading="lazy" style="object-fit:cover"><span>Matching image ⬇</span></a></article>';
    }
    $o .= '</div>';
    $o .= '<h2>Set up a partner you invoice yourself</h2><div class="card"><p class="sub">For a partner that pays you by invoice under a signed partner agreement, not by card. Chirp makes their codes and a private page, and their people use Chirp for as long as the group exists. Card-paying groups sign up themselves at playchirp.com/groups.</p>'
        . '<form method="post"><input type="hidden" name="csrf" value="' . hubH($_SESSION['csrf'] ?? '') . '"><input type="hidden" name="do" value="gift_invoice">'
        . '<label>Partner name members will see<input class="field" name="group" required maxlength="60" placeholder="The Way Out"></label>'
        . '<label>Contact person<input class="field" name="name" maxlength="60" placeholder="Program manager"></label>'
        . '<label>Billing contact email<input class="field" type="email" name="email" required></label>'
        . '<label>How many codes<input class="field" type="number" name="seats" min="1" max="' . GIFT_MAX_SEATS . '" value="25" required></label>'
        . '<button class="btn">Make codes and a private link</button></form></div>';
    return $o;
}

// ----- Chirp Internal: the Gift Chirp campaign (December 2026) -----

const GIFT_CAMPAIGN_POSTS = [
    'Facebook' => [
        ['Dec 8', 'chirp-gift-facebook-portrait.png', 'Feed post (tall image fills more of the screen)', "Looking for a gift that helps all year? 🎁\n\nWith Gift Chirp, you pay for someone's Chirp and they simply use it. Chirp is a friendly guide for practicing DBT skills for stress, big feelings and relationships.\n\nNothing is charged until they open it. Every bill and receipt comes to you, never to them, and their chats stay private.\n\nFor anyone 13 and up: playchirp.com/gift"],
        ['Dec 11', 'chirp-gift-square-02.png', 'Feed post', "How a Chirp gift works:\n1. Save your card. Nothing is charged today.\n2. Email it or print a gift card with your own note.\n3. They open it and start practicing. Billing starts that day and always goes to you.\n\nplaychirp.com/gift"],
        ['Dec 15', 'chirp-gift-square-03.png', 'Feed post', "Print it and tuck it in a card, or email it on the day you choose. Your private gift page makes a printable gift card with their code, so it's easy to give in person. 🐦🎁\n\nplaychirp.com/gift"],
        ['Dec 18', 'chirp-gift-square-04.png', 'Feed post', "Paying for Chirp never lets you see someone's chats, moods or progress. Chats start fresh every time and are never saved, so their practice stays theirs.\n\nYou cover the bill. They get a private place to practice skills.\n\nplaychirp.com/gift"],
        ['Dec 21', 'chirp-gift-square-01.png', 'Feed post', "Still need a gift for the person who feels everything? Give them Chirp: skills for big feelings, any time, with nothing for them to pay.\n\nplaychirp.com/gift"],
        ['Dec 22 to 24', 'chirp-gift-story.png', 'Story (also works on Instagram Stories)', "Last-minute gift idea: Chirp, a friendly guide for DBT skills. Nothing is charged until they open it. Add a link sticker to playchirp.com/gift."],
    ],
    'LinkedIn' => [
        ['Dec 9', 'chirp-gift-linkedin.png', 'Post for your network', "Looking for a meaningful gift this December? Gift Chirp lets you pay for one person's Chirp, a friendly guide for practicing DBT skills for stress, big feelings and relationships.\n\nThey simply use it. Nothing is charged until they open it, every bill comes to you, and you never see their chats or progress.\n\nFor anyone 13 and up: playchirp.com/gift\n\n#MentalHealth #DBT #GiftIdeas"],
        ['Dec 16', 'chirp-gift-square-04.png', 'Post for your own network', "This December we added Gift Chirp: someone can pay for another person's Chirp, and the person using it never sees a bill.\n\nWe built it around one rule. Paying for Chirp never buys a view into someone's practice. The giver is the billing contact, the member gets app messages only, and chats are never saved.\n\nIf there's someone in your life who could use a few more skills for big feelings this season: playchirp.com/gift\n\n#DigitalHealth #MentalHealth #DBT"],
    ],
    'Instagram' => [
        ['Any day', 'chirp-gift-square-01.png', 'Square post (reuse any of the five squares)', "Give someone skills for big feelings. 🎁 You pay, they practice, and every bill comes to you. Link in bio: playchirp.com/gift\n\n#GiftIdeas #MentalHealthMatters #DBTSkills #CopingSkills #SelfCare"],
    ],
];

function giftCampaignView(): string
{
    $o = hubIntro('Gift Chirp campaign', 'December 2026 posts for Facebook, LinkedIn and Instagram about giving Chirp to one person, each with its image. Tap Copy, paste into your post, and download the matching image. Everything points to playchirp.com/gift.');
    $o .= '<div class="card tone-yellow"><h3>The rules every post keeps</h3><ul><li>Gifts are billed from the day they are opened. There is no free trial on gifts.</li><li>Bills and receipts go only to the person who pays. The person using Chirp never sees a bill.</li><li>Payers never see chats, moods or progress. Chirp is for ages 13 and up and is not therapy or a crisis service.</li><li>Gift Chirp is for one person at a time. Counselors and programs covering several people use group codes at playchirp.com/groups, which has its own posts under Gifts and group codes.</li><li>The homepage banner switches itself off on January 1, 2027. The /gift page stays up all year.</li></ul></div>';
    $o .= '<div class="chips">';
    foreach (array_keys(GIFT_CAMPAIGN_POSTS) as $g) $o .= '<a class="chip" href="#' . strtolower($g) . '">' . hubH($g) . ' <b>' . count(GIFT_CAMPAIGN_POSTS[$g]) . '</b></a>';
    $o .= '<a class="chip" href="#all-images">All images</a></div>';
    $tones = ['lilac', 'sky', 'mint', 'blush', 'yellow'];
    $i = 0;
    foreach (GIFT_CAMPAIGN_POSTS as $g => $posts) {
        $o .= '<h2 id="' . strtolower($g) . '">' . hubH($g) . '</h2><div class="cards">';
        foreach ($posts as [$when, $img, $what, $text]) {
            $jpg = preg_replace('/\.png$/', '.jpg', $img);
            $o .= '<article class="card item tone-' . $tones[$i++ % 5] . '"><div class="top"><h3>' . hubH($when) . '</h3><span class="tag">' . hubH($what) . '</span></div>'
                . hubCopy($text, 'Copy post')
                . '<a class="pair" href="' . hubFileUrl($img, true) . '" title="Download the matching image"><img src="' . hubFileUrl($jpg) . '" alt="" loading="lazy" style="object-fit:cover"><span>Matching image ⬇</span></a></article>';
        }
        $o .= '</div>';
    }
    $sizes = [
        'chirp-gift-facebook-portrait.png' => 'Facebook and Instagram feed, 1080 x 1350',
        'chirp-gift-linkedin.png' => 'LinkedIn, 1200 x 627',
        'chirp-gift-story.png' => 'Stories, 1080 x 1920',
        'chirp-gift-square-01.png' => 'Square 1, 1080 x 1080',
        'chirp-gift-square-02.png' => 'Square 2, how a gift works',
        'chirp-gift-square-03.png' => 'Square 3, printable gift card',
        'chirp-gift-square-04.png' => 'Square 4, privacy promise',
    ];
    $o .= '<h2 id="all-images">All images</h2><div class="media imgs">';
    foreach ($sizes as $img => $title) {
        $jpg = preg_replace('/\.png$/', '.jpg', $img);
        $o .= '<article class="card item"><a href="' . hubFileUrl($img) . '" target="_blank" rel="noopener"><img src="' . hubFileUrl($jpg) . '" alt="' . hubH($title) . '" loading="lazy"></a><div class="top"><h3>' . hubH($title) . '</h3><a class="btn sm" href="' . hubFileUrl($img, true) . '">⬇ Download</a></div></article>';
    }
    return $o . '</div>';
}

// ----- Group dashboard: progress sharing with the group's sponsor -----
//
// A member covered by a group or partner can choose to share the same two things
// Chirp Pro clinicians see (active minutes per day, skills completed), never chats,
// moods, notes or anything typed. It reuses Chirp Pro's sharing (share-lib.php): each
// group gets a hidden "viewer" that can't sign in, and the member's link to it shows
// in their Settings under Share my progress, where they can stop at any time.

function giftShareViewer(array $s): int
{
    require_once __DIR__ . '/share-lib.php';
    $db = shareDb();
    $email = 'group-' . (int) $s['id'] . '@sponsor.playchirp.invalid';
    $st = $db->prepare('SELECT id FROM share_viewers WHERE email = ?');
    $st->execute([$email]);
    $id = $st->fetchColumn();
    if ($id) return (int) $id;
    $db->prepare('INSERT INTO share_viewers (kind, email, pass, name, org, created_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute(['group', $email, '!', mb_substr((string) ($s['group_name'] ?: $s['name']), 0, 60), '', time()]);
    return (int) $db->lastInsertId();
}

function giftShareLinkId(array $s, int $userId): ?int
{
    require_once __DIR__ . '/share-lib.php';
    $st = shareDb()->prepare('SELECT id FROM share_links WHERE member_id = ? AND viewer_id = ?');
    $st->execute([$userId, giftShareViewer($s)]);
    $id = $st->fetchColumn();
    return $id ? (int) $id : null;
}

/** The member chose to share with their group. Only for groups, never gifts. */
function giftShareStart(array $s, int $userId, string $label): void
{
    if ($s['kind'] === 'gift') return;
    require_once __DIR__ . '/share-lib.php';
    shareDb()->prepare('INSERT OR IGNORE INTO share_links (member_id, viewer_id, label, created_at) VALUES (?, ?, ?, ?)')
        ->execute([$userId, giftShareViewer($s), mb_substr($label, 0, 40), time()]);
}

/** Seat freed or code ended: stop sharing with that group and delete what it could see. */
function giftShareStop(array $s, int $userId): void
{
    require_once __DIR__ . '/share-lib.php';
    shareDb()->prepare('DELETE FROM share_links WHERE member_id = ? AND viewer_id = ?')->execute([$userId, giftShareViewer($s)]);
    shareCleanup($userId);
}

/**
 * Usage for one joined seat, from the day sharing started, for the last 14 days:
 * null when the member isn't sharing.
 */
function giftSeatUsage(array $s, int $userId): ?array
{
    require_once __DIR__ . '/share-lib.php';
    $db = shareDb();
    $st = $db->prepare('SELECT created_at FROM share_links WHERE member_id = ? AND viewer_id = ?');
    $st->execute([$userId, giftShareViewer($s)]);
    $since = $st->fetchColumn();
    if ($since === false) return null;
    $from = max(gmdate('Y-m-d', time() - 13 * 86400), gmdate('Y-m-d', (int) $since));
    $u = $db->prepare('SELECT day, seconds, skills FROM share_usage WHERE member_id = ? AND day >= ? ORDER BY day');
    $u->execute([$userId, $from]);
    $byDay = [];
    foreach ($u->fetchAll() as $r) $byDay[$r['day']] = $r;
    $days = [];
    $week = 0;
    $skills = [];
    $last = null;
    for ($i = 13; $i >= 0; $i--) {
        $d = gmdate('Y-m-d', time() - $i * 86400);
        $secs = (int) ($byDay[$d]['seconds'] ?? 0);
        $list = isset($byDay[$d]) ? (json_decode((string) $byDay[$d]['skills'], true) ?: []) : [];
        $days[] = (int) round($secs / 60);
        if ($i < 7) $week += $secs;
        foreach ($list as $k) $skills[$k] = ($skills[$k] ?? 0) + 1;
        if ($secs > 0 || $list) $last = $d;
    }
    arsort($skills);
    return [
        'since' => (int) $since,
        'days' => $days,
        'minutesWeek' => (int) round($week / 60),
        'skillsDone' => array_sum($skills),
        'skills' => array_slice(array_map(fn($k, $n) => ['id' => $k, 'n' => $n], array_keys($skills), $skills), 0, 6),
        'lastActive' => $last,
    ];
}
