<?php
// No sales pitches or solicitations through playchirp.com forms.
// Every public form (Contact, Request setup on /plus and program pages, /press) runs the
// message through pitchCheck() first. A pitch is never emailed and never reaches the
// Support inbox or Partners list; it is kept in a short "Blocked" log (chirp-data/pitch-blocked.json)
// that the owner can look over in Chirp Internal > Support inbox and let through if it was real.
// Never blocked: Chirp members, and anything that mentions safety (crisis words).
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';

// Strong signs: one of these is enough. Matched on lowercased text.
const PITCH_STRONG = [
    '/\bseo\b/', '/search engine optimi[sz]/', '/\b(first|1st|top) page of (google|bing|search)/', '/\btop of (google|search results)/',
    '/\b(top|target|your) keywords?\b/', '/\bkeyword rank/', '/\brank(ing)? (higher|on google|your (site|website|app|brand))/', '/\bback ?links?\b/',
    '/\bguest (post|article)s?\b/', '/\bsponsored (post|article|content)/', '/\blink (building|insertion|exchange)/', '/\bdomain authority\b/',
    '/\b(website|web|app|ui\/?ux|logo|graphic) (re)?design (services|agency|company|team)/', '/\bredesign (of )?your (website|site|app)/',
    '/\b(app|software|web|website|mobile) development (services|agency|company|team|partner)/', '/\b(offshore|outsourc)/',
    '/\blead gen(eration)?\b/', '/\b(qualified|targeted|b2b|warm) leads\b/', '/\bappointment setting\b/', '/\bvirtual assistants?\b/',
    '/\b(digital|social media|email|content|influencer|growth|performance) marketing (services|agency|company|team|campaign)/',
    '/\b(our|my) (marketing|seo|design|web|dev(elopment)?|growth|creative|digital|advertising|ad|branding|pr) agency\b/', '/\bmarketing agency\b/',
    '/\b(grow|boost|increase|skyrocket|double|triple) your (business|brand|sales|revenue|traffic|ranking|rankings|followers|downloads|installs|reach|visibility|online presence)/',
    '/\b(more|increase|boost) (organic )?(traffic|downloads|installs|followers|sign ?ups) (to|for) your/', '/\bpeople search for your\b/',
    '/\bfree (seo |website |site |marketing |design )?(audit|mockup)\b/', '/\bfree (seo|website|site|marketing) (analysis|report|consultation|quote)\b/',
    '/\bapp store optimi[sz]ation\b/', '/\b(merchant cash advance|business (loan|funding|line of credit)|working capital)\b/', '/\b(crypto|bitcoin|forex|nft)\b/',
    '/\b(buy|purchase) (followers|likes|reviews|views)\b/', '/\bpress release distribution\b/', '/\bget featured (in|on) (forbes|top|leading)/',
    '/\breply (with )?["“]?(stop|no|remove)["”]?( to| if)/', '/\bnot interested\?? (just )?(reply|let me know)/',
    '/\bwe (are|\'re) (a|an) (leading|top|award[- ]winning|full[- ]service) (agency|company|firm|team|provider)/', '/\b(dear|hello|hi) (sir|madam|sir\/madam|website owner|business owner|site owner|team member)\b/',
];
// Weaker signs: these only count when several show up together (or with a link).
const PITCH_WEAK = [
    '/\byour (brand|business|company|website|site|online presence)\b/', '/\b(reach|visibility|exposure|traffic|conversions?|roi)\b/', '/\bour (services|team|company|clients|portfolio|rates|pricing|packages?)\b/',
    '/\bwe (can|could) (help|have|get|build|create|design|develop|deliver)\b/', '/\b(quick|short|brief|15[- ]min(ute)?|10[- ]min(ute)?) (call|chat|meeting|zoom)\b/', '/\b(affordable|cheap|discount|special offer|limited time|best price)\b/',
    '/\bwithin (24|48|72) hours\b/', '/\b(clients|businesses|companies) like yours?\b/', '/\bwant to see\b/', '/\bproposal\b/',
    '/\b(marketing|promotion|advertis|campaign|influencer|monetiz)/', '/\b(hire|hiring) (us|me)\b/', '/\bcase stud(y|ies)\b/', '/\bguarantee/',
];
// Free email services: blocking one sender here never blocks the whole domain.
const PITCH_FREE_MAIL = ['gmail.com', 'googlemail.com', 'yahoo.com', 'ymail.com', 'hotmail.com', 'outlook.com', 'live.com', 'msn.com', 'aol.com', 'icloud.com', 'me.com', 'mac.com', 'proton.me', 'protonmail.com', 'gmx.com', 'mail.com', 'comcast.net', 'att.net', 'sbcglobal.net', 'verizon.net', 'cox.net', 'charter.net'];

function pitchBlockFile(): string { return chirpDataDir() . '/pitch-blocked.json'; }

/** ['senders' => [email|domain => time], 'log' => [ ... newest first ]] */
function pitchData(): array
{
    $f = pitchBlockFile();
    $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    return is_array($d) ? $d + ['senders' => [], 'log' => []] : ['senders' => [], 'log' => []];
}
function pitchSaveData(array $d): void
{
    $d['log'] = array_slice($d['log'], 0, 300);
    @file_put_contents(pitchBlockFile(), json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function pitchDomain(string $email): string { $p = strrchr(strtolower(trim($email)), '@'); return $p === false ? '' : substr($p, 1); }

/** Is this a Chirp member? Members are never blocked. */
function pitchIsMember(string $email): bool
{
    if ($email === '') return false;
    try {
        $st = chirpDb()->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([strtolower(trim($email))]);
        return (bool) $st->fetchColumn();
    } catch (Throwable $e) { return false; }
}

/**
 * Returns '' when the message is fine, or a short reason when it is a sales pitch or solicitation.
 * $safety: true when the message mentions safety; those are always let through.
 * $strongOnly: partner and press forms, where words like "our clients" or "a quick call" are normal.
 */
function pitchCheck(string $text, string $email, bool $safety = false, bool $strongOnly = false): string
{
    if ($safety) return '';
    $email = strtolower(trim($email));
    $d = pitchData();
    if ($email !== '' && isset($d['senders'][$email])) return 'Sender you blocked';
    $dom = pitchDomain($email);
    if ($dom !== '' && isset($d['senders']['@' . $dom])) return 'Email domain you blocked';
    if (pitchIsMember($email)) return '';
    $t = mb_strtolower(preg_replace('/\s+/u', ' ', $text) ?? $text);
    foreach (PITCH_STRONG as $re) if (preg_match($re, $t, $m)) return 'Sales pitch (“' . trim($m[0]) . '”)';
    if ($strongOnly) return '';
    $weak = 0; $hits = [];
    foreach (PITCH_WEAK as $re) if (preg_match($re, $t, $m)) { $weak++; $hits[] = trim($m[0]); }
    $links = preg_match_all('~(https?://|www\.)~i', $text);
    $score = $weak + min($links, 2);
    if ($score >= 3) return 'Sales pitch (' . implode(', ', array_slice($hits, 0, 3)) . ($links ? ($hits ? ', ' : '') . 'link' : '') . ')';
    return '';
}

/** Keep a blocked message in the short log so a real one can be let through later. */
function pitchLog(string $form, string $name, string $email, string $reason, string $text, array $extra = []): void
{
    $d = pitchData();
    array_unshift($d['log'], [
        'id' => date('Ymd') . '-' . bin2hex(random_bytes(4)), 't' => time(), 'form' => $form,
        'name' => mb_substr(trim(strip_tags($name)), 0, 80), 'email' => mb_substr(strtolower(trim($email)), 0, 200),
        'reason' => mb_substr($reason, 0, 160), 'text' => mb_substr(trim($text), 0, 3000), 'extra' => $extra,
    ]);
    pitchSaveData($d);
    if (function_exists('chirpCount')) chirpCount(['pitch_blocked' => 1]);
}

/** Block a sender (and their company domain, unless it is a free email service). Returns what was blocked. */
function pitchBlockSender(string $email): string
{
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return '';
    $d = pitchData();
    $d['senders'][$email] = time();
    $dom = pitchDomain($email);
    $what = $email;
    if ($dom !== '' && !in_array($dom, PITCH_FREE_MAIL, true) && $dom !== 'playchirp.com') { $d['senders']['@' . $dom] = time(); $what = 'everyone at ' . $dom; }
    pitchSaveData($d);
    return $what;
}

/** The note shown on public forms. */
function pitchNote(): string
{
    return 'Please, no sales pitches or offers of services (SEO, marketing, design, development and the like). Chirp doesn’t accept solicitations, and those messages are blocked.';
}

/** What a blocked visitor sees. */
function pitchBlockedMessage(string $help = 'support@playchirp.com'): string
{
    return 'Chirp doesn’t accept sales pitches, service offers or other solicitations, so this message wasn’t sent. If you need help with Chirp itself, please tell us what’s going on with your account or the app, or email ' . $help . '.';
}
