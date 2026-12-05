<?php
// Partner pipeline: every organization Chirp is talking to, from first contact to live.
//
// Stored in chirp-data/partners-pipeline.json (outside the web folder). Requests from the public
// "Request setup" form on /plus land here as "New request". The owner moves each partner along
// in Chirp Internal → Partners. A partner is only set up for billing and inviting their people
// once it reaches "Approved to launch" (owner 2026-12-03: Chirp Support sets everything up first).
//
// Activity: opening a partner's private demo, its team guide or its staff dashboard is logged
// here (time and what was opened, nothing about who), so the owner can follow a pitch.
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';

const PIPE_STAGES = [
    'new'      => ['New request', '#E3F0FF'],
    'talking'  => ['Talking', '#FFF3C4'],
    'demo'     => ['Demo shared', '#FFF3C4'],
    'agreement'=> ['Agreement sent', '#FFE3D6'],
    'signed'   => ['Agreement signed', '#E7F7EE'],
    'setup'    => ['Setting up', '#E7F7EE'],
    'approved' => ['Approved to launch', '#C9F0D9'],
    'live'     => ['Live', '#B5E8C9'],
    'paused'   => ['Not now', '#EEEEEE'],
];
const PIPE_TYPES = ['therapist' => 'Therapist or small practice', 'clinic' => 'Clinic or counseling center', 'program' => 'Program or agency', 'group' => 'Small group', 'school' => 'School or college', 'health' => 'Health plan',
    // Program pages (owner 2026-12-04): /families, /education, /frontline, /work, /campus
    'family' => 'Family program or parenting group', 'k12' => 'School or district', 'college' => 'College or university',
    'frontline' => 'Police, fire, EMS or dispatch', 'shelter' => 'Shelter, housing or outreach program', 'employer' => 'Employer or workplace',
    'other' => 'Something else'];
const PIPE_PRODUCTS = ['pro' => 'Chirp Pro', 'plus' => 'Chirp+', 'proplus' => 'Chirp Pro+ partner', 'codes' => 'Group codes', 'work' => 'Chirp for Work (team codes, totals only)', 'unsure' => 'Not sure yet'];
// Setup steps Chirp Support finishes before a partner pays or invites anyone.
const PIPE_STEPS = ['call' => 'Intro call', 'agreement' => 'Partner agreement signed', 'details' => 'Logo, stages, goals and contacts received', 'built' => 'App built and checked by partner', 'training' => 'Staff training done', 'billing' => 'Billing set up'];

function pipeFile(): string { return chirpDataDir() . '/partners-pipeline.json'; }

/** Read the pipeline, seeding The Salvation Army on first use. */
function pipeLoad(): array
{
    $f = pipeFile();
    $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    if (!is_array($d)) $d = ['partners' => []];
    if (empty($d['seeded'])) {
        $d['seeded'] = 1;
        $d['partners']['salvation-army-way-out'] = [
            'id' => 'salvation-army-way-out', 'org' => 'The Salvation Army: The Way Out', 'city' => 'San Francisco, CA',
            'type' => 'program', 'product' => 'proplus', 'stage' => 'demo', 'contact' => 'June Sargent', 'title' => 'The Way Out program',
            'email' => '', 'phone' => '', 'people' => '', 'staff' => '', 'demo' => 'wayout', 'source' => 'Added by Lisa',
            'next' => 'Pitch Chirp Pro+ to June Sargent: share the private demo and team guide', 'nextDate' => '',
            'steps' => [], 'created' => time(), 'updated' => time(),
            'notes' => [['at' => time(), 'text' => 'Private demo built for The Way Out (their stages and goals, staff dashboard, Why Chirp for recovery page). Not public. Team guide at /plus/wayout?view=guide.']],
        ];
        pipeSave($d);
    }
    return $d;
}

function pipeSave(array $d): void
{
    $f = pipeFile();
    $tmp = $f . '.' . bin2hex(random_bytes(4));
    file_put_contents($tmp, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod($tmp, 0640);
    rename($tmp, $f);
}

/** Run a change under a lock so two saves never clash. */
function pipeUpdate(callable $fn): mixed
{
    $lock = fopen(pipeFile() . '.lock', 'c');
    flock($lock, LOCK_EX);
    try {
        $d = pipeLoad();
        $out = $fn($d);
        pipeSave($d);
        return $out;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function pipeClean(mixed $v, int $max): string
{
    $v = trim(preg_replace('/\s+/u', ' ', (string) $v) ?? '');
    return mb_substr($v, 0, $max);
}

/** Log that a partner's private demo was opened (what and when only). */
function pipeActivity(string $demoOrg, string $what): void
{
    // The owner's own visits (signed in to Chirp Internal in this browser) don't count.
    if (isset($_COOKIE['chirp_admin'])) return;
    try {
        pipeUpdate(function (array &$d) use ($demoOrg, $what) {
            foreach ($d['partners'] as &$p) {
                if (($p['demo'] ?? '') !== $demoOrg) continue;
                foreach (array_slice($p['activity'] ?? [], 0, 5) as $a) if ($a['what'] === $what && time() - (int) $a['at'] < 1800) continue 2; // one entry per half hour
                $p['activity'] = array_slice(array_merge([['at' => time(), 'what' => $what]], $p['activity'] ?? []), 0, 60);
            }
        });
    } catch (Throwable $e) {
        // Never break the demo over a log line.
    }
}

/** Public "Request setup" form on /plus. Returns an error message, or '' when saved. */
function pipeRequest(array $in): string
{
    if (!empty($in['website'])) return ''; // honeypot: bots fill every field
    if (chirpThrottle('partnerreq', 4)) return 'Please wait a minute and try again.';
    $name = pipeClean($in['name'] ?? '', 80);
    $org = pipeClean($in['org'] ?? '', 120);
    $email = strtolower(pipeClean($in['email'] ?? '', 160));
    if ($name === '' || $org === '') return 'Please add your name and your organization or group.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Please enter a valid email address so we can reach you.';
    $type = array_key_exists((string) ($in['type'] ?? ''), PIPE_TYPES) ? (string) $in['type'] : 'other';
    $product = array_key_exists((string) ($in['product'] ?? ''), PIPE_PRODUCTS) ? (string) $in['product'] : 'unsure';
    $p = [
        'id' => 'r' . date('ymd') . '-' . bin2hex(random_bytes(3)), 'org' => $org, 'city' => pipeClean($in['city'] ?? '', 80),
        'type' => $type, 'product' => $product, 'stage' => 'new', 'contact' => $name, 'title' => pipeClean($in['role'] ?? '', 80),
        'email' => $email, 'phone' => pipeClean($in['phone'] ?? '', 40), 'people' => pipeClean($in['people'] ?? '', 12), 'staff' => pipeClean($in['staff'] ?? '', 12),
        'demo' => '', 'source' => pipeClean($in['source'] ?? '', 60) ?: 'Request setup form', 'next' => 'Reply within one business day to book an intro call', 'nextDate' => date('Y-m-d', time() + 86400),
        'steps' => [], 'created' => time(), 'updated' => time(), 'notes' => [],
    ];
    $msg = pipeClean($in['message'] ?? '', 1000);
    // No sales pitches or service offers: these never reach Partners or partners@ (kept in Chirp Internal > Support inbox > Blocked).
    require_once __DIR__ . '/pitch-lib.php';
    if (($why = pitchCheck($msg . "\n" . $org . "\n" . $p['title'], $email, false, true)) !== '') {
        pitchLog($p['source'], $name, $email, $why, $msg, ['org' => $org, 'role' => $p['title'], 'phone' => $p['phone']]);
        return pitchBlockedMessage('partners@playchirp.com');
    }
    if ($msg !== '') $p['notes'][] = ['at' => time(), 'text' => 'They wrote: ' . $msg];
    pipeUpdate(function (array &$d) use ($p) { $d['partners'][$p['id']] = $p; });
    chirpCount(['partner_request' => 1]);
    $body = "New setup request from " . ($p['source'] === 'Request setup form' ? 'playchirp.com/plus' : 'the ' . $p['source']) . "\n\n"
        . "Organization: {$p['org']}" . ($p['city'] ? " ({$p['city']})" : '') . "\nType: " . PIPE_TYPES[$type] . "\nInterested in: " . PIPE_PRODUCTS[$product]
        . "\nContact: {$p['contact']}" . ($p['title'] ? ", {$p['title']}" : '') . "\nEmail: {$p['email']}" . ($p['phone'] ? "\nPhone: {$p['phone']}" : '')
        . "\nPeople served: " . ($p['people'] ?: 'not given') . "\nStaff: " . ($p['staff'] ?: 'not given') . ($msg !== '' ? "\n\nMessage:\n$msg" : '')
        . "\n\nOpen Chirp Internal → Partners to follow up: https://playchirp.com/admin?view=partners\n";
    @mail('partners@playchirp.com', '=?UTF-8?B?' . base64_encode(($p['source'] === 'Request setup form' ? 'Partner request: ' : $p['source'] . ' request: ') . $p['org']) . '?=', $body, "From: Chirp Support <support@playchirp.com>\r\nReply-To: {$p['email']}\r\nContent-Type: text/plain; charset=utf-8");
    return '';
}

// ------------------------------------------------------------------ Chirp Internal

function pipeH(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function pipeCsrf(): string { return '<input type="hidden" name="csrf" value="' . pipeH($_SESSION['csrf'] ?? '') . '">'; }

/** Admin POST actions (do=pipe_*). Returns a notice. */
function pipePost(): string
{
    $do = (string) ($_POST['do'] ?? '');
    $id = (string) ($_POST['id'] ?? '');
    return pipeUpdate(function (array &$d) use ($do, $id): string {
        if ($do === 'pipe_add') {
            $org = pipeClean($_POST['org'] ?? '', 120);
            if ($org === '') return 'Add the organization’s name first.';
            $nid = 'p' . date('ymd') . '-' . bin2hex(random_bytes(3));
            $d['partners'][$nid] = ['id' => $nid, 'org' => $org, 'city' => pipeClean($_POST['city'] ?? '', 80), 'type' => array_key_exists((string) ($_POST['type'] ?? ''), PIPE_TYPES) ? $_POST['type'] : 'other',
                'product' => 'unsure', 'stage' => 'talking', 'contact' => pipeClean($_POST['contact'] ?? '', 80), 'title' => '', 'email' => strtolower(pipeClean($_POST['email'] ?? '', 160)), 'phone' => '',
                'people' => '', 'staff' => '', 'demo' => '', 'source' => 'Added by Lisa', 'next' => pipeClean($_POST['next'] ?? '', 200), 'nextDate' => '', 'steps' => [], 'created' => time(), 'updated' => time(), 'notes' => []];
            return 'Added ' . $org . '.';
        }
        if (!isset($d['partners'][$id])) return 'That partner wasn’t found.';
        $p = &$d['partners'][$id];
        $p['updated'] = time();
        switch ($do) {
            case 'pipe_save':
                foreach (['org' => 120, 'city' => 80, 'contact' => 80, 'title' => 80, 'email' => 160, 'phone' => 40, 'people' => 12, 'staff' => 12, 'next' => 200] as $k => $max) if (isset($_POST[$k])) $p[$k] = pipeClean($_POST[$k], $max);
                if (isset($_POST['nextDate'])) $p['nextDate'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_POST['nextDate']) ? $_POST['nextDate'] : '';
                if (isset(PIPE_STAGES[$_POST['stage'] ?? ''])) {
                    $new = (string) $_POST['stage'];
                    if ($new === 'approved' || $new === 'live') {
                        $missing = array_diff(array_keys(PIPE_STEPS), array_keys(array_filter((array) ($_POST['steps'] ?? []))));
                        if ($missing && ($_POST['sure'] ?? '') !== '1') return 'Before approving, tick every setup step (or tick “Approve anyway”). Still open: ' . implode(', ', array_map(fn($k) => PIPE_STEPS[$k], $missing)) . '.';
                    }
                    if ($new !== $p['stage']) $p['notes'][] = ['at' => time(), 'text' => 'Moved to ' . PIPE_STAGES[$new][0] . '.'];
                    $p['stage'] = $new;
                }
                if (isset(PIPE_PRODUCTS[$_POST['product'] ?? ''])) $p['product'] = (string) $_POST['product'];
                $p['steps'] = [];
                foreach (array_keys(PIPE_STEPS) as $k) if (!empty($_POST['steps'][$k])) $p['steps'][$k] = 1;
                $note = pipeClean($_POST['note'] ?? '', 1000);
                if ($note !== '') $p['notes'][] = ['at' => time(), 'text' => $note];
                return 'Saved ' . $p['org'] . '.';
            case 'pipe_delete':
                if (($_POST['sure'] ?? '') !== '1') return 'Tick “Yes, I’m sure” first.';
                $name = $p['org'];
                unset($d['partners'][$id]);
                return 'Removed ' . $name . ' from the list.';
        }
        return 'Nothing changed.';
    });
}

function pipeWhen(int $t): string
{
    $tz = new DateTimeZone('America/Los_Angeles');
    return (new DateTime('@' . $t))->setTimezone($tz)->format('M j, g:i a');
}

/** The pipeline board shown at the top of Chirp Internal → Partners. */
function pipeView(): string
{
    $d = pipeLoad();
    $list = array_values($d['partners']);
    $order = array_flip(array_keys(PIPE_STAGES));
    usort($list, fn($a, $b) => [$order[$a['stage']] ?? 99, -($a['updated'] ?? 0)] <=> [$order[$b['stage']] ?? 99, -($b['updated'] ?? 0)]);
    $counts = array_count_values(array_column($list, 'stage'));
    $o = '<h2>Partner pipeline</h2><p class="sub">Everyone you’re talking to, from first request to live. Requests from the “Request setup” form on playchirp.com/plus and the program pages (Families, Education, Frontline, Work, Campus) arrive here as New request and in the partners@ inbox. Nobody pays or invites their people until you move them to Approved to launch.</p>';
    $o .= '<div class="row" style="flex-wrap:wrap;gap:6px;margin:8px 0 14px">';
    foreach (PIPE_STAGES as $k => [$label, $bg]) $o .= '<span class="tag" style="background:' . $bg . ';color:#14121F">' . pipeH($label) . ': ' . (int) ($counts[$k] ?? 0) . '</span>';
    $o .= '</div><div class="cards">';
    foreach ($list as $p) {
        [$stageLabel, $bg] = PIPE_STAGES[$p['stage']] ?? ['?', '#eee'];
        $done = count(array_intersect(array_keys(PIPE_STEPS), array_keys((array) $p['steps'])));
        $act = $p['activity'] ?? [];
        $o .= '<article class="card item" style="border-top:6px solid ' . $bg . '"><div class="top"><h3>' . pipeH($p['org']) . '</h3><span class="tag" style="background:' . $bg . ';color:#14121F">' . pipeH($stageLabel) . '</span></div>'
            . '<p class="sub">' . pipeH(trim(($p['contact'] ? $p['contact'] . ($p['title'] ? ', ' . $p['title'] : '') : 'No contact yet') . ' · ' . (PIPE_TYPES[$p['type']] ?? '') . ($p['city'] ? ' · ' . $p['city'] : ''))) . '</p>'
            . '<p><b>Next:</b> ' . pipeH($p['next'] ?: 'Add a next step') . ($p['nextDate'] ? ' <span class="sub">by ' . pipeH(date('M j', strtotime($p['nextDate']))) . '</span>' : '') . '</p>'
            . '<p class="sub">' . (!empty($p['source']) && !in_array($p['source'], ['Request setup form', 'Added by Lisa'], true) ? 'From the ' . pipeH($p['source']) . ' · ' : '') . 'Setup ' . $done . ' of ' . count(PIPE_STEPS) . ' done · ' . pipeH(PIPE_PRODUCTS[$p['product']] ?? '') . ($p['email'] ? ' · <a href="mailto:' . pipeH($p['email']) . '">' . pipeH($p['email']) . '</a>' : '') . '</p>';
        if (!empty($p['demo'])) {
            $o .= '<p class="sub"><b>Private demo:</b> opened ' . count($act) . ' time' . (count($act) === 1 ? '' : 's') . ($act ? ', last ' . pipeH(pipeWhen((int) $act[0]['at'])) . ' (' . pipeH($act[0]['what']) . ')' : ' so far') . '. <a href="/plus/' . pipeH($p['demo']) . '?view=guide" target="_blank" rel="noopener">Team guide ↗</a></p>';
        }
        // Edit form
        $o .= '<details><summary class="btn sm ghost" style="display:inline-block;margin-top:6px">Update</summary><form method="post" action="/admin?view=partners" class="opsf" style="display:grid;gap:8px;margin-top:10px">' . pipeCsrf()
            . '<input type="hidden" name="do" value="pipe_save"><input type="hidden" name="id" value="' . pipeH($p['id']) . '">'
            . '<label>Stage <select class="field" name="stage">';
        foreach (PIPE_STAGES as $k => [$label]) $o .= '<option value="' . $k . '"' . ($k === $p['stage'] ? ' selected' : '') . '>' . pipeH($label) . '</option>';
        $o .= '</select></label><label>Interested in <select class="field" name="product">';
        foreach (PIPE_PRODUCTS as $k => $label) $o .= '<option value="' . $k . '"' . ($k === $p['product'] ? ' selected' : '') . '>' . pipeH($label) . '</option>';
        $o .= '</select></label>';
        foreach (['contact' => 'Contact', 'title' => 'Their role', 'email' => 'Email', 'phone' => 'Phone', 'city' => 'City', 'people' => 'People served', 'staff' => 'Staff'] as $k => $label) $o .= '<label>' . $label . ' <input class="field" name="' . $k . '" value="' . pipeH($p[$k] ?? '') . '"></label>';
        $o .= '<label>Next step <input class="field" name="next" value="' . pipeH($p['next']) . '"></label><label>By <input class="field" type="date" name="nextDate" value="' . pipeH($p['nextDate']) . '"></label>'
            . '<fieldset style="border:0;padding:0"><b>Setup checklist</b> <span class="sub">(all done before they pay or invite people)</span>';
        foreach (PIPE_STEPS as $k => $label) $o .= '<label style="display:block"><input type="checkbox" name="steps[' . $k . ']" value="1"' . (!empty($p['steps'][$k]) ? ' checked' : '') . '> ' . pipeH($label) . '</label>';
        $o .= '<label style="display:block"><input type="checkbox" name="sure" value="1"> Approve anyway, even with steps open</label></fieldset>'
            . '<label>Add a note <textarea class="field" name="note" rows="2" placeholder="What happened, what they said"></textarea></label><button class="btn sm">Save</button></form>';
        if ($p['notes']) {
            $o .= '<ul class="sub" style="margin:10px 0 0;padding-left:18px">';
            foreach (array_reverse(array_slice($p['notes'], -8)) as $n) $o .= '<li>' . pipeH(pipeWhen((int) $n['at'])) . ': ' . pipeH($n['text']) . '</li>';
            $o .= '</ul>';
        }
        if ($act) {
            $o .= '<p class="sub" style="margin-top:8px"><b>Demo activity</b></p><ul class="sub" style="margin:0;padding-left:18px">';
            foreach (array_slice($act, 0, 6) as $a) $o .= '<li>' . pipeH(pipeWhen((int) $a['at'])) . ': ' . pipeH($a['what']) . '</li>';
            $o .= '</ul>';
        }
        $o .= '<form method="post" action="/admin?view=partners" class="opsf" style="margin-top:10px">' . pipeCsrf() . '<input type="hidden" name="do" value="pipe_delete"><input type="hidden" name="id" value="' . pipeH($p['id']) . '"><label class="sure"><input type="checkbox" name="sure" value="1" required> Yes, I’m sure</label> <button class="btn sm ghost">Remove from list</button></form></details></article>';
    }
    $o .= '</div>';
    $o .= '<details class="card" style="margin:14px 0"><summary><b>Add someone you’re talking to</b></summary><form method="post" action="/admin?view=partners" class="opsf" style="display:grid;gap:8px;margin-top:10px">' . pipeCsrf() . '<input type="hidden" name="do" value="pipe_add">'
        . '<label>Organization <input class="field" name="org" required></label><label>Contact <input class="field" name="contact"></label><label>Email <input class="field" name="email" type="email"></label><label>City <input class="field" name="city"></label>'
        . '<label>Type <select class="field" name="type">';
    foreach (PIPE_TYPES as $k => $label) $o .= '<option value="' . $k . '">' . pipeH($label) . '</option>';
    $o .= '</select></label><label>Next step <input class="field" name="next"></label><button class="btn sm">Add</button></form></details>';
    return $o;
}
