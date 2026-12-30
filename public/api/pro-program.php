<?php
// Chirp Pro Clinician Program (owner, 2026-12-04): vetted mental health professionals get
// Chirp Pro free for one year. In return they fill in a short survey after two months.
// Public page: playchirp.com/clinicians (public/clinicians/index.php -> pro.php?page=program).
//
// Rules from the owner:
//  - There are NO promo codes or free codes, anywhere. Every place is an application that
//    Chirp Support (the owner) reads and approves in Chirp Internal > Chirp Pro clinicians.
//  - A short application screens out less credible applicants. DBT clinics and DBT-trained
//    therapists are the ideal fit. Each application gets a fit score and warning flags.
//  - The consult chat is included. A few valuable areas unlock only with a paid plan.
//  - Safeguards against misuse: one account per license, a daily consult limit, a 2-client
//    cap on My clients, shared-login flags, owner pause, and the survey requirement.
//
// Accounts are share_viewers rows (kind 'pro') with billing = 'program'. Not reachable directly.
declare(strict_types=1);
require_once __DIR__ . '/pro-account.php';

const PROG_DAYS = 365;          // free year
const PROG_SURVEY_DAYS = 60;    // survey due two months after approval
const PROG_SURVEY_GRACE = 14;   // days after the due date before the workspace waits for the survey
const PROG_DAILY_MSGS = 40;     // consult messages a day while on the free program
const PROG_CLIENT_LIMIT = 2;    // linked clients while on the free program
const PROG_URL = 'https://playchirp.com/clinicians';

// Owner (2026-12-04): a professional license is NOT needed. Chirp Pro is for anyone connected with
// a group they feel will benefit from Chirp. DBT clinics and therapists are still the ideal fit.
// Credibility comes from the group, organization and website; a license only adds points.
const PROG_ROLES = [ // value => [label, eligible, points]
    'licensed' => ['Licensed therapist or counselor (LCSW, LMFT, LPC, LMHC or similar)', true, 3],
    'psychologist' => ['Psychologist', true, 3],
    'prescriber' => ['Psychiatrist or psychiatric nurse practitioner', true, 3],
    'associate' => ['Pre-licensed clinician working under supervision', true, 2],
    'skills' => ['DBT skills group leader or facilitator', true, 2],
    'counselor' => ['School, college or university counselor or advisor', true, 2],
    'staff' => ['Program staff at a clinic, agency, school or nonprofit', true, 2],
    'leader' => ['Leader of a support, recovery, youth, family or community group', true, 1],
    'coach' => ['Coach or peer supporter who works with a group', true, 1],
    // Added for the Education, Frontline and Campus programs (owner 2026-12-04).
    'teacher' => ['Teacher, coach or school staff who supports students', true, 2],
    'responder' => ['Officer, firefighter, EMT, dispatcher or peer support member', true, 2],
    'outreach' => ['Shelter, housing or street outreach staff', true, 2],
    'other' => ['I don’t work with a group right now', false, 0],
];
const PROG_DBT = [
    'certified' => ['DBT-Linehan Board certified, or intensively trained with a DBT team', 3],
    'formal' => ['Completed a formal DBT training course', 2],
    'informal' => ['Use DBT skills, mostly self-taught or from workshops', 1],
    'new' => ['New to DBT', 0],
];
const PROG_SETTINGS = [
    'dbt' => ['A DBT program or DBT clinic', 2],
    'private' => ['Private or group practice', 1],
    'school' => ['School or college counseling', 1],
    'iop' => ['Intensive outpatient, partial hospital or residential', 1],
    'agency' => ['Community agency or nonprofit', 1],
    'college' => ['College or university program', 1],
    'family' => ['Family, parenting or youth program', 1],
    'recovery' => ['Recovery or support group', 1],
    'community' => ['Faith or community group', 1],
    'k12' => ['Middle or high school', 1],
    'frontline' => ['Police, fire, EMS or dispatch', 1],
    'shelter' => ['Shelter, housing or outreach program', 1],
];
// Which page an application came from (programs-site.php). '' = the Clinician Program at /clinicians.
const PROG_TRACK_NAMES = ['' => 'Chirp Pro Clinician Program', 'education' => 'Chirp for Education', 'frontline' => 'Chirp Frontline', 'campus' => 'Chirp Campus'];
function progTrackName(array $a): string { return PROG_TRACK_NAMES[(string) ($a['track'] ?? '')] ?? PROG_TRACK_NAMES['']; }
/** Same, with "the" for the Clinician Program, for use mid-sentence. */
function progTrackThe(array $a): string { $n = progTrackName($a); return ($n === PROG_TRACK_NAMES[''] ? 'the ' : '') . $n; }
const PROG_LOAD = ['1-5' => '1 to 5', '6-15' => '6 to 15', '16-40' => '16 to 40', '40+' => 'More than 40'];
const PROG_LICENSED = ['licensed', 'psychologist', 'prescriber'];
const PROG_FREE_MAIL = ['gmail.com', 'googlemail.com', 'yahoo.com', 'ymail.com', 'hotmail.com', 'outlook.com', 'live.com', 'msn.com', 'aol.com', 'icloud.com', 'me.com', 'mac.com', 'proton.me', 'protonmail.com', 'gmx.com', 'mail.com', 'zoho.com', 'yandex.com', 'comcast.net', 'att.net', 'verizon.net', 'sbcglobal.net'];
const PROG_THROWAWAY = ['mailinator.com', 'guerrillamail.com', 'tempmail.com', 'temp-mail.org', '10minutemail.com', 'yopmail.com', 'trashmail.com', 'sharklasers.com', 'getnada.com', 'dispostable.com', 'maildrop.cc', 'throwawaymail.com', 'fakeinbox.com'];
const PROG_DIRECTORIES = ['psychologytoday.com', 'therapyden.com', 'goodtherapy.org', 'zencare.co', 'headway.co', 'alma.com', 'helloalma.com', 'growtherapy.com', 'linkedin.com', 'behavioraltech.org', 'dbt-lbc.org', 'npiregistry.cms.hhs.gov', 'npino.com'];

function progH(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/** The program columns, added once. */
function progDb(): PDO
{
    static $ok = false;
    $db = proAcctDb();
    if ($ok) return $db;
    $cols = array_column($db->query('PRAGMA table_info(share_viewers)')->fetchAll(), 'name');
    if (!in_array('program', $cols, true)) {
        foreach ([
            'program INTEGER NOT NULL DEFAULT 0', 'app TEXT NOT NULL DEFAULT "{}"', 'score INTEGER NOT NULL DEFAULT 0', 'flags TEXT NOT NULL DEFAULT "[]"',
            'license_key TEXT NOT NULL DEFAULT ""', 'program_end INTEGER', 'survey_due INTEGER', 'survey_at INTEGER', 'survey TEXT NOT NULL DEFAULT ""',
            'reminded_at INTEGER', 'end_notice_at INTEGER', 'day TEXT NOT NULL DEFAULT ""', 'day_msgs INTEGER NOT NULL DEFAULT 0',
            'cap_hits INTEGER NOT NULL DEFAULT 0', 'devices TEXT NOT NULL DEFAULT "{}"',
        ] as $c) $db->exec('ALTER TABLE share_viewers ADD COLUMN ' . $c);
    }
    if (!in_array('usage', $cols, true)) { // sign-in and usage tracking (owner, 2026-12-04)
        $db->exec('ALTER TABLE share_viewers ADD COLUMN usage TEXT NOT NULL DEFAULT "{}"');
        $db->exec('ALTER TABLE share_viewers ADD COLUMN signins INTEGER NOT NULL DEFAULT 0');
        $db->exec('ALTER TABLE share_viewers ADD COLUMN last_signin INTEGER');
    }
    if (!in_array('review_ask_at', $cols, true)) { // honest-review invitation when the free year ends (owner, 2026-12-30)
        $db->exec('ALTER TABLE share_viewers ADD COLUMN review_ask_at INTEGER');
    }
    $ok = true;
    return $db;
}

/** On the free program and not paying: the upgrade-only areas stay locked. */
function progLimited(?array $v): bool
{
    return $v !== null && ($v['billing'] ?? '') === 'program';
}

function progIp(): string
{
    $fwd = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    return $fwd !== '' ? trim(explode(',', $fwd)[0]) : (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

/** A one-way fingerprint (never the raw address), so we can spot repeats without keeping IPs. */
function progHash(string $s): string
{
    return substr(hash_hmac('sha256', $s, shareViewerSecret()), 0, 16);
}

function progDomain(string $url): string
{
    $u = trim($url);
    if ($u === '') return '';
    if (!preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
    $h = strtolower((string) parse_url($u, PHP_URL_HOST));
    return preg_replace('/^www\./', '', $h) ?? '';
}

/** Same organization? (ignores subdomains: mail.clinic.org vs clinic.org) */
function progSameOrg(string $a, string $b): bool
{
    if ($a === '' || $b === '') return false;
    $base = fn($d) => implode('.', array_slice(explode('.', $d), -2));
    return $base($a) === $base($b);
}

/**
 * Score an application. Returns [score, flags[], fit].
 * fit: strong (11+), check (7 to 10), weak (under 7). Flags are plain sentences for the owner.
 */
function progScreen(array $a): array
{
    $score = 0;
    $flags = [];
    $score += PROG_ROLES[$a['role']][2] ?? 0;
    $score += PROG_DBT[$a['dbt']][1] ?? 0;
    $score += PROG_SETTINGS[$a['setting']][1] ?? 0;
    if ($a['license'] !== '' && $a['state'] !== '') $score += 2;
    elseif (in_array($a['role'], PROG_LICENSED, true)) $flags[] = 'Says they’re licensed, but gave no license number.';
    if (trim((string) ($a['org'] ?? '')) !== '') $score += 1;
    else $flags[] = 'No group or organization named.';
    if ($a['role'] === 'associate' && $a['supervisor'] === '') $flags[] = 'Pre-licensed, but no supervisor named.';
    $mail = substr(strrchr($a['email'], '@') ?: '', 1);
    $site = progDomain($a['website']);
    if (in_array($mail, PROG_THROWAWAY, true)) { $score -= 5; $flags[] = 'Throwaway email address (' . $mail . ').'; }
    elseif (in_array($mail, PROG_FREE_MAIL, true)) $flags[] = 'Personal email (' . $mail . '), not a practice address.';
    else $score += 2;
    if ($site === '') { $score -= 1; $flags[] = 'No website or profile for the group or organization.'; }
    else {
        $score += 1;
        $dir = false;
        foreach (PROG_DIRECTORIES as $d) if ($site === $d || str_ends_with($site, '.' . $d)) $dir = true;
        if ($dir) $score += 1;
        elseif (progSameOrg($site, $mail)) $score += 2;
        elseif (!in_array($mail, PROG_FREE_MAIL, true)) $flags[] = 'Email domain doesn’t match the website.';
    }
    $len = mb_strlen($a['plan']);
    if (mb_strlen($a['group'] ?? '') >= 60) $score += 1;
    if ($len >= 120) $score += 1;
    elseif ($len < 40) $flags[] = 'Very short answer about how they’d use Chirp Pro.';
    if (preg_match('~https?://|www\.~i', $a['plan'])) $flags[] = 'Put a link in the “how would you use it” answer (common in spam).';
    // One free year per license, and repeat applications from the same connection.
    $db = progDb();
    if ($a['license'] !== '') {
        $st = $db->prepare("SELECT name FROM share_viewers WHERE kind = 'pro' AND license_key = ? LIMIT 1");
        $st->execute([progLicenseKey($a['state'], $a['license'])]);
        if ($n = $st->fetchColumn()) { $score -= 5; $flags[] = 'This license number is already on another account (' . $n . ').'; }
    }
    $st = $db->prepare("SELECT COUNT(*) FROM share_viewers WHERE kind = 'pro' AND program = 1 AND created_at > ? AND json_extract(app, '$.ip') = ?");
    try {
        $st->execute([time() - 30 * 86400, progHash(progIp())]);
        if ((int) $st->fetchColumn() > 0) $flags[] = 'Another application came from the same internet connection in the last 30 days.';
    } catch (\Throwable) {
    }
    $fit = $score >= 11 ? 'strong' : ($score >= 7 ? 'check' : 'weak');
    return [$score, $flags, $fit];
}

function progLicenseKey(string $state, string $num): string
{
    $n = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $num) ?? '');
    return $n; // number only, so "CA" and "California" match (a rare cross-state clash is only a flag)
}

/**
 * A program application from the public page.
 * Returns ['ok' => viewer] | ['error' => message] | ['ineligible' => true].
 */
function progApply(array $in): array
{
    progDb();
    $c = fn(string $k, int $n) => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($in[$k] ?? '')) ?? ''), 0, $n);
    $a = [
        'role' => (string) ($in['prole'] ?? ''), 'creds' => $c('creds', 60), 'license' => $c('license', 40), 'state' => $c('lstate', 40),
        'supervisor' => $c('supervisor', 120), 'website' => $c('website', 200), 'dbt' => (string) ($in['dbt'] ?? ''),
        'setting' => (string) ($in['setting'] ?? ''), 'load' => (string) ($in['load'] ?? ''),
        'plan' => mb_substr(trim((string) ($in['plan'] ?? '')), 0, 1200), 'email' => chirpNormEmail((string) ($in['email'] ?? '')),
        'heard' => $c('heard', 120), 'group' => mb_substr(trim((string) ($in['group'] ?? '')), 0, 600),
        'track' => isset(PROG_TRACK_NAMES[(string) ($in['track'] ?? '')]) ? (string) $in['track'] : '',
    ];
    $a['org'] = $c('org', 120);
    if (!isset(PROG_ROLES[$a['role']])) return ['error' => 'Please choose your role.'];
    if (!PROG_ROLES[$a['role']][1]) return ['ineligible' => true];
    if (!isset(PROG_DBT[$a['dbt']])) return ['error' => 'Please tell us about your DBT training.'];
    if (!isset(PROG_SETTINGS[$a['setting']])) return ['error' => 'Please choose where you use DBT skills.'];
    if (!isset(PROG_LOAD[$a['load']])) return ['error' => 'Please choose roughly how many people you teach DBT skills to.'];
    if ($a['org'] === '') return ['error' => 'Please add the name of the group, program or organization you work with.'];
    if ($a['license'] !== '' && $a['state'] === '') return ['error' => 'Please add the state or country that issued your license, or leave the license number empty.'];
    if ($a['role'] === 'associate' && $a['supervisor'] === '') return ['error' => 'Please add your clinical supervisor’s name.'];
    if ($a['website'] === '') return ['error' => 'Please add a website for your group or organization, or a professional profile such as LinkedIn.'];
    if (mb_strlen($a['group']) < 10) return ['error' => 'Please tell us a little about the group you work with.'];
    if (mb_strlen($a['plan']) < 20) return ['error' => 'Please tell us in a sentence or two how you’d use Chirp Pro.'];
    foreach (['survey' => 'Please agree to the two-month survey. It’s the one thing we ask in return.', 'own' => 'Please confirm the account is for you only.', 'nophi' => 'Please confirm you won’t enter client names or identifying details.', 'agree' => 'Please agree to the program terms, the Terms and the Privacy Policy.'] as $k => $msg) {
        if (empty($in[$k])) return ['error' => $msg];
    }
    [$score, $flags, $fit] = progScreen($a);
    $a['ip'] = progHash(progIp());
    $a['ua'] = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160);
    $a['fit'] = $fit;
    $name = $c('name', 80);
    [$v, $err] = shareViewerCreate('pro', $a['email'], (string) ($in['password'] ?? ''), $name, $a['org']);
    if (!$v) return ['error' => $err];
    $practice = ['dbt' => 'clinic', 'private' => 'solo', 'school' => 'school', 'iop' => 'clinic', 'agency' => 'program', 'college' => 'school', 'family' => 'program', 'recovery' => 'program', 'community' => 'program', 'k12' => 'school', 'frontline' => 'program', 'shelter' => 'program'][$a['setting']] ?? 'other';
    $role = trim(($a['creds'] !== '' ? $a['creds'] . ', ' : '') . PROG_ROLES[$a['role']][0]);
    progDb()->prepare("UPDATE share_viewers SET status = 'requested', billing = 'program', program = 1, role = ?, practice = ?, seats = 1, note = ?, app = ?, score = ?, flags = ?, license_key = ? WHERE id = ?")
        ->execute([mb_substr($role, 0, 80), $practice, $a['plan'], json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $score, json_encode($flags, JSON_UNESCAPED_UNICODE), progLicenseKey($a['state'], $a['license']), $v['id']]);
    $v = proAcctGet((int) $v['id']);
    progNotifyNew($v, $a, $score, $flags, $fit);
    return ['ok' => $v];
}

function progMail(string $to, string $subject, array $lines, string $replyTo = PRO_SUPPORT_EMAIL): bool
{
    $h = "From: Chirp Support <" . PRO_SUPPORT_EMAIL . ">\r\nReply-To: " . str_replace(["\r", "\n"], '', $replyTo) . "\r\nContent-Type: text/plain; charset=utf-8";
    $s = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $body = implode("\n", $lines);
    return @mail($to, $s, $body, $h, '-f ' . PRO_SUPPORT_EMAIL) || @mail($to, $s, $body, $h);
}

function progFirst(array $v): string
{
    return trim(explode(' ', preg_replace('/^(dr|mr|mrs|ms|mx)\.?\s+/i', '', (string) $v['name']) ?? '')[0] ?? '') ?: 'there';
}

const PROG_FIT_LABELS = ['strong' => 'Strong fit', 'check' => 'Check carefully', 'weak' => 'Likely not a fit'];

/** Tell Chirp Support about a new application, and thank the applicant. */
function progNotifyNew(array $v, array $a, int $score, array $flags, string $fit): void
{
    $lines = [
        'New ' . progTrackName($a) . ' application (free year of Chirp Pro)',
        '',
        'Fit: ' . PROG_FIT_LABELS[$fit] . ' (score ' . $score . ')',
        $flags ? "Check:\n- " . implode("\n- ", $flags) : 'No warning flags.',
        '',
        'Name: ' . $v['name'] . ($a['creds'] ? ', ' . $a['creds'] : ''),
        'Role: ' . PROG_ROLES[$a['role']][0],
        'License (optional): ' . ($a['license'] ?: '-') . ' (' . ($a['state'] ?: '-') . ')' . ($a['supervisor'] ? ' · Supervisor: ' . $a['supervisor'] : ''),
        'Group or organization: ' . ($v['org'] ?: '-') . ' · ' . PROG_SETTINGS[$a['setting']][0],
        'About the group: ' . ($a['group'] ?: '-'),
        'Website: ' . $a['website'],
        'DBT training: ' . PROG_DBT[$a['dbt']][0],
        'People taught DBT skills each month: ' . PROG_LOAD[$a['load']],
        'Email: ' . $v['email'],
        '',
        'How they’d use it: ' . $a['plan'],
        '',
        'Approve or decline in Chirp Internal: https://playchirp.com/admin?view=pro',
    ];
    progMail(PRO_SUPPORT_EMAIL, ($a['track'] ?? '') !== '' ? progTrackName($a) . ' application: ' . $v['name'] : 'Clinician program application: ' . $v['name'], $lines, (string) $v['email']);
    progMail((string) $v['email'], 'We got your ' . progTrackName($a) . ' application', [
        'Hi ' . progFirst($v) . ',',
        '',
        'Thank you for applying for a free year of Chirp Pro through ' . progTrackThe($a) . '. We’ll get back to you within three business days.',
        '',
        'While you wait, you can sign in at https://playchirp.com/pro with the email and password you just chose, and read the Chirp Pro guide.',
        '',
        'If you’re accepted, your free year starts the day I approve your account. The one thing I ask in return is a short survey after two months.',
        '',
        'Lisa, Chirp Support',
        '',
        'Chirp Pro is a planning aid for clinicians, not a medical device or crisis service.',
    ]);
}

/** Owner approves a program place: free year starts now, survey due in two months. */
function progApprove(int $id): string
{
    $v = proAcctGet($id);
    if (!$v) return 'That clinician wasn’t found.';
    $now = time();
    $end = $now + PROG_DAYS * 86400;
    $due = $now + PROG_SURVEY_DAYS * 86400;
    progDb()->prepare("UPDATE share_viewers SET status = 'approved', billing = 'program', program = 1, approved_at = COALESCE(approved_at, ?), program_end = ?, survey_due = ?, trial_end = NULL WHERE id = ?")
        ->execute([$now, $end, $due, $id]);
    $a = json_decode((string) ($v['app'] ?? ''), true) ?: [];
    $pn = progTrackName($a);
    $tr = ($a['track'] ?? '') !== '';
    $first = $tr
        ? ['1. Describe a situation in general terms: who, where and what tends to happen (never names).', '2. Ask Chirp what to say and do, or role-play the conversation first.', '3. Add two skills to a practice plan and print the simple handout.']
        : ['1. Sketch a client in general terms: age group, setting and what you’re working on (no names).', '2. Ask Chirp to recommend skills, walk a behavior chain or role-play a hard moment.', '3. Add two skills to a practice plan and print the handout.'];
    progMail((string) $v['email'], 'Welcome to ' . ($tr ? $pn : 'the Chirp Pro Clinician Program'), [
        'Hi ' . progFirst($v) . ',',
        '',
        'You’re in. Your free year of Chirp Pro starts today and runs until ' . date('F j, Y', $end) . '. There’s nothing to pay and no card on file.',
        '',
        'Sign in at https://playchirp.com/pro with the email and password you chose.',
        '',
        'A good first ten minutes:',
        ...$first,
        '',
        'What’s included: the planning chat with all five modes, practice plans and handouts, the skills library, and up to ' . PROG_CLIENT_LIMIT . ' linked people who choose to share their progress.',
        'A paid plan adds everyone you support, default settings for people who share with you, training scenarios for staff, and no daily limit.',
        '',
        'The one thing I ask: a short survey around ' . date('F j', $due) . ' (about 10 minutes). Chirp Pro will remind you, and your honest answers shape what we build next.',
        '',
        'Please keep your login to yourself. Colleagues are welcome to apply for their own place at ' . ($tr ? 'https://playchirp.com/' . $a['track'] : PROG_URL) . '.',
        '',
        'Questions or ideas? Just reply to this email.',
        '',
        'Lisa, Chirp Support',
        '',
        'Chirp Pro is a planning aid, not therapy, a medical device or a crisis service.',
    ]);
    return "Approved {$v['name']} for " . ($tr ? $pn : 'the Clinician Program') . '. Free until ' . date('M j, Y', $end) . ', survey due ' . date('M j', $due) . '. A welcome email is on its way.';
}

/** Owner declines. The account is kept so the same person can’t re-apply under the same email. */
function progDecline(int $id, bool $email): string
{
    $v = proAcctGet($id);
    if (!$v) return 'That clinician wasn’t found.';
    progDb()->prepare("UPDATE share_viewers SET status = 'declined' WHERE id = ?")->execute([$id]);
    $pa = json_decode((string) ($v['app'] ?? ''), true) ?: [];
    $pn = progTrackName($pa);
    if ($email) progMail((string) $v['email'], 'Your ' . $pn . ' application', [
        'Hi ' . progFirst($v) . ',',
        '',
        'Thank you for applying to ' . progTrackThe($pa) . '. Places are limited, and this time we weren’t able to offer you one. We focus the program on groups, programs and practices we can verify.',
        '',
        'You’re still welcome to try Chirp Pro with a regular 14-day free trial. Just reply to this email and I’ll set it up for you.',
        '',
        'Lisa, Chirp Support',
    ]);
    return "Declined {$v['name']}" . ($email ? ' and sent a kind note.' : ' without an email.');
}

/**
 * Where a program account stands. Called from proAcctState for billing = 'program'.
 *   program (free year, working) | survey (survey overdue, workspace waits) | ended (year over)
 */
function progState(array $v): string
{
    $now = time();
    if ((int) ($v['program_end'] ?? 0) <= $now) return 'ended';
    if (empty($v['survey_at']) && (int) ($v['survey_due'] ?? 0) > 0 && (int) $v['survey_due'] + PROG_SURVEY_GRACE * 86400 < $now) return 'survey';
    return 'program';
}

function progSurveyDue(array $v): bool
{
    return (int) ($v['program'] ?? 0) === 1 && empty($v['survey_at']) && (int) ($v['survey_due'] ?? 0) > 0 && (int) $v['survey_due'] <= time();
}

/** Daily consult limit for program accounts. Returns false when today’s limit is used up. */
function progAllowMessage(array $v): bool
{
    if (!progLimited($v)) return true;
    $today = gmdate('Y-m-d');
    $n = ($v['day'] ?? '') === $today ? (int) $v['day_msgs'] : 0;
    if ($n >= PROG_DAILY_MSGS) {
        if ($n === PROG_DAILY_MSGS) progDb()->prepare('UPDATE share_viewers SET cap_hits = cap_hits + 1, day_msgs = day_msgs + 1 WHERE id = ?')->execute([$v['id']]);
        return false;
    }
    progDb()->prepare('UPDATE share_viewers SET day = ?, day_msgs = ? WHERE id = ?')->execute([$today, $n + 1, $v['id']]);
    return true;
}

/** Remember which devices used the account today (fingerprints only), to spot shared logins. */
function progTouchDevice(array $v): void
{
    if ((int) ($v['program'] ?? 0) !== 1) return;
    $d = json_decode((string) ($v['devices'] ?? '{}'), true) ?: [];
    $today = gmdate('Y-m-d');
    $ip = progIp();
    $net = str_contains($ip, ':') ? implode(':', array_slice(explode(':', $ip), 0, 4)) : implode('.', array_slice(explode('.', $ip), 0, 3));
    $fp = progHash($net . '|' . (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $list = $d[$today] ?? [];
    if (in_array($fp, $list, true)) return;
    $list[] = $fp;
    $d[$today] = array_slice($list, 0, 20);
    $d = array_filter($d, fn($k) => $k >= gmdate('Y-m-d', time() - 7 * 86400), ARRAY_FILTER_USE_KEY);
    progDb()->prepare('UPDATE share_viewers SET devices = ? WHERE id = ?')->execute([json_encode($d), $v['id']]);
}

/**
 * Sign-in and usage tracking for program accounts, so the owner can monitor each free place.
 * Per day: s = sign-ins, m = consult messages, t = active seconds (a ping each minute while the
 * Chirp Pro tab is open and in use). Counts only, never what anyone types. Kept for 120 days.
 */
function progTrack(array $v, string $what, int $n = 1): void
{
    if ((int) ($v['program'] ?? 0) !== 1) return;
    $st = progDb()->prepare('SELECT usage FROM share_viewers WHERE id = ?');
    $st->execute([$v['id']]);
    $u = json_decode((string) $st->fetchColumn(), true) ?: [];
    $day = gmdate('Y-m-d');
    $u[$day][$what] = (int) ($u[$day][$what] ?? 0) + $n;
    if ($what === 't') $u[$day]['t'] = min(86400, $u[$day]['t']);
    $u = array_filter($u, fn($k) => $k >= gmdate('Y-m-d', time() - 120 * 86400), ARRAY_FILTER_USE_KEY);
    ksort($u);
    if ($what === 's') progDb()->prepare('UPDATE share_viewers SET usage = ?, signins = signins + 1, last_signin = ? WHERE id = ?')->execute([json_encode($u), time(), $v['id']]);
    else progDb()->prepare('UPDATE share_viewers SET usage = ? WHERE id = ?')->execute([json_encode($u), $v['id']]);
}

/** Totals for the owner: [signins, last sign-in, active days, messages, minutes] over $days days. */
function progUsageSummary(array $v, int $days = 30): array
{
    $u = json_decode((string) ($v['usage'] ?? '{}'), true) ?: [];
    $from = gmdate('Y-m-d', time() - $days * 86400);
    $s = $m = $t = $active = 0;
    foreach ($u as $d => $x) {
        if ($d < $from) continue;
        $s += (int) ($x['s'] ?? 0); $m += (int) ($x['m'] ?? 0); $t += (int) ($x['t'] ?? 0);
        if (($x['m'] ?? 0) || ($x['t'] ?? 0) || ($x['s'] ?? 0)) $active++;
    }
    return ['signins' => $s, 'all_signins' => (int) ($v['signins'] ?? 0), 'last' => (int) ($v['last_signin'] ?? 0), 'days' => $active, 'msgs' => $m, 'mins' => (int) round($t / 60), 'by_day' => $u];
}

/** Usage warnings for the owner (shared login, hitting the limit). */
function progUsageFlags(array $v): array
{
    $f = [];
    $d = json_decode((string) ($v['devices'] ?? '{}'), true) ?: [];
    $maxDay = $d ? max(array_map('count', $d)) : 0;
    $week = count(array_unique(array_merge([], ...array_values($d ?: [[]]))));
    if ($maxDay >= 4) $f[] = "Used from {$maxDay} different devices or places in one day. The login may be shared.";
    elseif ($week >= 6) $f[] = "Used from {$week} different devices or places this week. Worth a friendly check.";
    if ((int) ($v['cap_hits'] ?? 0) >= 3) $f[] = 'Reached the daily consult limit on ' . (int) $v['cap_hits'] . ' days.';
    return $f;
}

const PROG_SURVEY_USE = ['Recommend skills', 'Walk a behavior chain', 'Role-play a client', 'Build a practice plan', 'Explain a skill simply', 'Printed or emailed handouts', 'My clients (linked clients)', 'Skills library', 'Practice scenarios'];
const PROG_SURVEY_OFTEN = ['weekly' => 'Most weeks', 'monthly' => 'A few times a month', 'rarely' => 'Once or twice', 'never' => 'Not yet'];
const PROG_SURVEY_NEXT = ['pay' => 'Pay for Chirp Pro myself', 'org' => 'Ask my practice or clinic to pay', 'stop' => 'Probably stop using it', 'unsure' => 'Not sure yet'];
const PROG_SURVEY_PRICE = ['under10' => 'Under $10', '10-20' => '$10 to $20', '20-30' => '$20 to $30', '30+' => 'More than $30'];
const PROG_SURVEY_CLIENTS = ['several' => 'Yes, several', 'few' => 'Yes, one or two', 'no' => 'Not yet'];
const PROG_SURVEY_QUOTE = ['named' => 'Yes, with my name and credentials', 'anon' => 'Yes, without my name', 'no' => 'No, please keep it private'];

/** Save the two-month survey. Returns an error message, or '' when saved. */
function progSurveySave(array $v, array $in): string
{
    $pick = fn(string $k, array $opts) => isset($opts[(string) ($in[$k] ?? '')]) ? (string) $in[$k] : '';
    $num = fn(string $k, int $lo, int $hi) => isset($in[$k]) && $in[$k] !== '' && (int) $in[$k] >= $lo && (int) $in[$k] <= $hi ? (int) $in[$k] : null;
    $txt = fn(string $k) => mb_substr(trim((string) ($in[$k] ?? '')), 0, 2000);
    $s = [
        'often' => $pick('often', PROG_SURVEY_OFTEN),
        'used' => array_values(array_intersect(PROG_SURVEY_USE, (array) ($in['used'] ?? []))),
        'useful' => $num('useful', 1, 5), 'faithful' => $num('faithful', 1, 5), 'nps' => $num('nps', 0, 10),
        'clients' => $pick('clients', PROG_SURVEY_CLIENTS), 'next' => $pick('next', PROG_SURVEY_NEXT), 'price' => $pick('price', PROG_SURVEY_PRICE),
        'best' => $txt('best'), 'essential' => $txt('essential'), 'concerns' => $txt('concerns'),
        'quote_ok' => $pick('quote_ok', PROG_SURVEY_QUOTE), 'quote' => $txt('quote'),
    ];
    if ($s['often'] === '' || $s['useful'] === null || $s['faithful'] === null || $s['nps'] === null || $s['next'] === '' || $s['price'] === '' || $s['clients'] === '') return 'Please answer every question marked with a star.';
    if (mb_strlen($s['essential']) < 5) return 'Please tell us what would make Chirp Pro essential for you.';
    progDb()->prepare('UPDATE share_viewers SET survey = ?, survey_at = ? WHERE id = ?')->execute([json_encode($s, JSON_UNESCAPED_UNICODE), time(), $v['id']]);
    progMail(PRO_SUPPORT_EMAIL, 'Clinician program survey: ' . $v['name'], [
        $v['name'] . ' (' . $v['email'] . ') sent their two-month survey.',
        '',
        'Useful: ' . $s['useful'] . '/5 · Faithful to DBT: ' . $s['faithful'] . '/5 · Would recommend: ' . $s['nps'] . '/10',
        'After the free year: ' . PROG_SURVEY_NEXT[$s['next']] . ' · Fair price: ' . PROG_SURVEY_PRICE[$s['price']],
        '',
        'Read every answer in Chirp Internal: https://playchirp.com/admin?view=pro',
    ], (string) $v['email']);
    return '';
}

/**
 * Reminder emails: the survey (on the due date, and again a week later) and the end of the free year
 * (30 days before). Runs at most every 6 hours, from Chirp Pro page loads and the owner’s button.
 * Returns how many emails went out.
 */
function progReminders(bool $force = false): int
{
    $stamp = chirpDataDir() . '/pro-program-reminders.txt';
    if (!$force && is_file($stamp) && (int) @file_get_contents($stamp) > time() - 6 * 3600) return 0;
    @file_put_contents($stamp, (string) time());
    $db = progDb();
    $sent = 0;
    $now = time();
    $st = $db->prepare("SELECT * FROM share_viewers WHERE kind = 'pro' AND program = 1 AND status = 'approved' AND survey_at IS NULL AND survey_due <= ? AND (reminded_at IS NULL OR (reminded_at < ? AND reminded_at < survey_due + 6 * 86400))");
    $st->execute([$now, $now - 6 * 86400]);
    foreach ($st->fetchAll() as $v) {
        $late = !empty($v['reminded_at']);
        $by = date('F j', (int) $v['survey_due'] + PROG_SURVEY_GRACE * 86400);
        progMail((string) $v['email'], $late ? 'A quick reminder: your Chirp Pro survey' : 'Your two-month Chirp Pro survey is ready', [
            'Hi ' . progFirst($v) . ',',
            '',
            $late ? 'Just a gentle nudge about the two-month survey for the Chirp Pro Clinician Program.' : 'It’s been two months since you joined the Chirp Pro Clinician Program. Thank you for being part of it.',
            '',
            'The survey takes about 10 minutes. Sign in at https://playchirp.com/pro?page=survey and it opens right away.',
            '',
            'Please send it by ' . $by . ', so your free year carries on without a pause. What you tell me shapes what we build next, so honest answers help the most.',
            '',
            'Lisa, Chirp Support',
        ]);
        $db->prepare('UPDATE share_viewers SET reminded_at = ? WHERE id = ?')->execute([$now, $v['id']]);
        $sent++;
    }
    $st = $db->prepare("SELECT * FROM share_viewers WHERE kind = 'pro' AND program = 1 AND billing = 'program' AND status = 'approved' AND end_notice_at IS NULL AND program_end BETWEEN ? AND ?");
    $st->execute([$now, $now + 30 * 86400]);
    foreach ($st->fetchAll() as $v) {
        progMail((string) $v['email'], 'Your free year of Chirp Pro ends on ' . date('F j', (int) $v['program_end']), [
            'Hi ' . progFirst($v) . ',',
            '',
            'Your free year in the Chirp Pro Clinician Program ends on ' . date('F j, Y', (int) $v['program_end']) . '. Thank you for spending it with us.',
            '',
            'To keep going, sign in at https://playchirp.com/pro and choose monthly ($19.99) or yearly ($199). Your linked clients and settings stay just as they are.',
            '',
            'If your practice would rather pay by invoice, just reply and I’ll set that up.',
            '',
            'Lisa, Chirp Support',
        ]);
        $db->prepare('UPDATE share_viewers SET end_notice_at = ? WHERE id = ?')->execute([$now, $v['id']]);
        $sent++;
    }
    // When the year is over: thank everyone who was in the program and invite an honest review (owner, 2026-12-30).
    // Sent to every member whose year ended in the last 30 days, whether or not they kept going, so nobody is
    // picked for a likely good review (Trustpilot asks businesses to invite consistently). Nothing is offered for a
    // review, and they're asked to mention the free year so readers have the full picture.
    $st = $db->prepare("SELECT * FROM share_viewers WHERE kind = 'pro' AND program = 1 AND status = 'approved' AND review_ask_at IS NULL AND program_end BETWEEN ? AND ?");
    $st->execute([$now - 30 * 86400, $now]);
    foreach ($st->fetchAll() as $v) {
        progMail((string) $v['email'], 'Thank you for your year with Chirp Pro', [
            'Hi ' . progFirst($v) . ',',
            '',
            'Your free year in the Chirp Pro Clinician Program has come to an end. Thank you for being part of it and for helping us make Chirp better.',
            '',
            'If you have a few minutes, an honest review would mean a lot, whatever your experience was. Good, mixed or critical, it helps other people who teach DBT skills decide whether Chirp fits their work.',
            '',
            'Trustpilot: https://www.trustpilot.com/evaluate/playchirp.com',
            'Product Hunt: https://www.producthunt.com/products/chirp-7',
            '',
            'Please mention that you used Chirp Pro free for a year through the Clinician Program, so readers have the full picture. A review is completely optional, and nothing changes for your account either way.',
            '',
            'Lisa, Chirp Support',
        ]);
        $db->prepare('UPDATE share_viewers SET review_ask_at = ? WHERE id = ?')->execute([$now, $v['id']]);
        $sent++;
    }
    return $sent;
}
