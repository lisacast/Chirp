<?php
// Chirp Internal > Numbers: plain-words figures, the visitor journey (visit -> sign-up page ->
// free trial -> paying) and "what's working / what's not" notes.
// Counts come from chirp-data/metrics-YYYY-MM.json (anonymous daily totals, see metrics-lib.php
// and /chirp-t.js); trials and payments come from the member database and Stripe.
declare(strict_types=1);

const NX_MIN = 10;          // fewest visits before a page or source gets a verdict
const NX_JOURNEY_START = '2026-12-04'; // the visit-journey counts began on this day

// Pages meant for something other than a member sign-up (clinicians, partners, press, help...).
const NX_OTHER_GOAL = ['pro', 'plus', 'press', 'newsroom', 'health-plans', 'ambassadors', 'contact', 'help', 'legal', 'login', 'app', 'signup', 'groups', 'redeem', 'gift', 'clinicians', 'programs', 'education', 'frontline', 'work', 'campus'];

const NX_GROUPS = [
    'home' => 'Home page', 'how-it-works' => 'How Chirp works', 'faq' => 'FAQ', 'about' => 'About',
    'articles' => 'Articles list', 'article' => 'Article pages', 'tips' => 'Tips', 'guide' => 'How to use Chirp',
    'help' => 'Help now', 'signup' => 'Sign-up page', 'login' => 'Log in', 'gift' => 'Gift Chirp',
    'groups' => 'Group codes', 'redeem' => 'Redeem a code', 'pro' => 'Chirp Pro', 'plus' => 'Partner with Chirp',
    'newsroom' => 'Newsroom', 'press' => 'Press kit', 'contact' => 'Contact', 'legal' => 'Terms or Privacy',
    'health-plans' => 'Health plans', 'ambassadors' => 'Ambassador kit',
    'clinicians' => 'Clinician Program', 'programs' => 'All Chirp programs', 'families' => 'Chirp for Families', 'education' => 'Chirp for Education',
    'frontline' => 'Chirp Frontline', 'work' => 'Chirp for Work', 'campus' => 'Chirp Campus', 'app' => 'Inside the app', 'other' => 'Other pages',
    'unknown' => 'Not recorded',
];
const NX_SOURCES = [
    'direct' => 'Typed the address or a bookmark', 'google' => 'Google', 'bing' => 'Bing', 'other-search' => 'Other search engines',
    'facebook' => 'Facebook', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'producthunt' => 'Product Hunt', 'x' => 'X (Twitter)',
    'reddit' => 'Reddit', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'pinterest' => 'Pinterest', 'ai-assistant' => 'AI assistants (ChatGPT, Claude...)',
    'email' => 'Email links', 'unknown' => 'Not recorded',
];

function nxH($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function nxN($n): string { return number_format((float) $n); }
function nxPct($a, $b): string { return $b > 0 ? round(100 * $a / $b) . '%' : '–'; }
function nxRate($a, $b): ?float { return $b > 0 ? $a / $b : null; }
function nxGroup(string $g): string { return NX_GROUPS[$g] ?? $g; }
function nxSource(string $s): string { return NX_SOURCES[$s] ?? $s; }

/** Sum every day's counters, and pull out "prefix:detail" keys. */
function nxTotals(array $days): array
{
    $t = [];
    foreach ($days as $c) foreach ($c as $k => $n) $t[$k] = ($t[$k] ?? 0) + $n;
    return $t;
}
function nxPrefix(array $t, string $p): array
{
    $o = [];
    foreach ($t as $k => $n) if (str_starts_with($k, $p . ':')) $o[substr($k, strlen($p) + 1)] = (int) $n;
    arsort($o);
    return $o;
}

/** Trials started in the range and whether they have paid, linked to the pages that visit saw. */
function nxTrials(string $from, string $to): array
{
    $out = ['ok' => false, 'error' => '', 'list' => []];
    if (!function_exists('opsStripe')) return $out;
    $stripe = opsStripe();
    if (!$stripe['ok']) { $out['error'] = $stripe['error']; return $out; }
    $paidCustomers = [];
    foreach ($stripe['charges'] as $c) if ($c['paid'] && $c['status'] === 'succeeded' && $c['amount'] > 0 && $c['refunded'] < $c['amount']) $paidCustomers[$c['customer']] = true;
    $src = chirpSignupSources();
    foreach (opsMembers($stripe) as $m) {
        if ($m['comp'] || $m['subscription'] === '' || !isset($stripe['subs'][$m['subscription']])) continue;
        $s = $stripe['subs'][$m['subscription']];
        $day = opsDate($s['created'], 'Y-m-d');
        if ($day < $from || $day > $to) continue;
        $v = $src[(string) $m['id']] ?? [];
        $out['list'][] = [
            'paid' => isset($paidCustomers[$m['customer']]),
            'running' => $s['status'] === 'trialing' && $s['trial_end'] > time(),
            'cancelled' => in_array($s['status'], ['canceled', 'incomplete_expired'], true) || $s['cancel_at_end'],
            'land' => $v['land'] ?? 'unknown', 'src' => $v['src'] ?? 'unknown', 'dev' => $v['dev'] ?? '', 'seen' => $v['seen'] ?? [],
        ];
    }
    $out['ok'] = true;
    return $out;
}

function nxCsv(array $days, string $from, string $to): never
{
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="chirp-numbers-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['date', 'metric', 'count']);
    foreach ($days as $d => $c) foreach ($c as $k => $n) fputcsv($out, [$d, $k, $n]);
    exit;
}

function nxCss(): string
{
    return '<style>
.nx{line-height:1.35}.nx p,.nx li,.nx td{line-height:1.35}.nx h2{margin:26px 0 4px;line-height:1.2}.nx h2+.sub{margin-bottom:10px}
.nx .lead{margin:2px 0 0}.nx .card{gap:6px;padding:14px 16px;border-radius:18px}
.nx .tiles{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(210px,1fr))}
.nx .tile .k{font-size:11px}.nx .tile .big{font-size:30px;line-height:1.05}.nx .tile .def{font-size:13.5px;color:var(--soft);text-wrap:pretty}
.nx .tile.web{border-top:5px solid #4b8bff}.nx .tile.trial{border-top:5px solid var(--yellow)}.nx .tile.pay{border-top:5px solid var(--green)}.nx .tile.mem{border-top:5px solid var(--purple)}.nx .tile.safe{border-top:5px solid #ff527b}.nx .tile.tech{border-top:5px solid var(--hair)}
.nx .funnel{display:flex;flex-direction:column;gap:2px}
.nx .step{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:2px 12px;align-items:end;padding:8px 0}
.nx .step b{font-size:15.5px}.nx .step .n{font:800 22px/1 "Baloo 2",Figtree,sans-serif;text-align:right}
.nx .step .def{grid-column:1/-1;font-size:13.5px;color:var(--soft)}
.nx .step .track{grid-column:1/-1;height:12px;background:var(--field);border-radius:6px;overflow:hidden}.nx .step .fill{height:100%;background:var(--c,#4b8bff);border-radius:6px;min-width:2px}
.nx .drop{font-size:13px;font-weight:700;color:var(--coral-ink);padding:0 0 0 10px;border-left:3px solid #ffc2d1;margin:0 0 0 4px}
.nx .drop.ok{color:var(--green-ink);border-color:#bfe9d2}
.nx .notes{display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(300px,1fr))}
.nx .notes ul{margin:0;padding-left:18px}.nx .notes li{margin:5px 0;font-size:14.5px}
.nx .good{border-top:5px solid var(--green)}.nx .bad{border-top:5px solid #ff527b}.nx .wait{background:var(--p-yellow)}
.nx table{font-size:13.5px}.nx th,.nx td{padding:7px 8px}.nx td.r,.nx th.r{text-align:right;white-space:nowrap}
.nx .tablewrap{border:0;border-radius:0}.nx .card>.tablewrap{margin:0 -4px}
.nx .v{display:inline-block;border-radius:999px;padding:1px 8px;font-size:12px;font-weight:800;white-space:nowrap}
.nx .v.up{background:var(--p-mint);color:var(--green-ink)}.nx .v.down{background:var(--p-blush);color:var(--coral-ink)}.nx .v.mid{background:var(--field);color:var(--soft)}
.nx .stack{display:grid;gap:12px}.nx .pair2{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(340px,1fr))}
.nx .barcell{min-width:120px;width:55%}.nx .lab{margin-right:4px}.nx small.pc{display:inline-block;min-width:3.2em;color:var(--soft);font-size:12px;margin-left:5px}.nx .bar{height:6px;margin-top:3px}
.nx dl{margin:0;display:grid;grid-template-columns:minmax(120px,190px) 1fr;gap:6px 14px;font-size:14px}.nx dt{font-weight:800}.nx dd{margin:0;color:var(--soft)}
.nx .hours{display:flex;align-items:flex-end;gap:3px;height:90px;margin-top:6px}.nx .hours div{flex:1;background:var(--purple);border-radius:3px 3px 0 0;min-height:2px}.nx .hlab{display:flex;justify-content:space-between;font-size:11.5px;color:var(--soft)}
.nx .legend{font-size:13px;color:var(--soft)}.nx .legend i{display:inline-block;width:10px;height:10px;border-radius:3px;margin:0 4px 0 10px;vertical-align:-1px}
@media (max-width:600px){.nx small.pc{display:block;margin:0;min-width:0}.nx .barcell{width:auto}.nx th,.nx td{padding:7px 5px}.nx table{font-size:13px}.nx .pair2,.nx .notes{grid-template-columns:1fr}.nx dl{grid-template-columns:1fr}.nx dd{margin-bottom:6px}.nx .tiles{grid-template-columns:1fr 1fr}.nx .tile .big{font-size:26px}.nx .barcell{min-width:90px}}
</style>';
}

function nxTile(string $cls, string $label, $value, string $def): string
{
    return '<div class="card tile ' . $cls . '"><div class="k">' . nxH($label) . '</div><div class="big">' . nxH($value) . '</div><div class="def">' . $def . '</div></div>';
}

/** A verdict chip comparing a rate with the site-wide average. */
function nxVerdict(?float $rate, ?float $avg, int $n): string
{
    if ($n < NX_MIN || $rate === null || !$avg) return '<span class="v mid">Too few</span>';
    if ($rate >= $avg * 1.3) return '<span class="v up">Better</span>';
    if ($rate <= $avg * 0.7) return '<span class="v down">Worse</span>';
    return '<span class="v mid">Average</span>';
}

/**
 * Table: rows of [label, base count, reached sign-up, trials, paid], with a verdict.
 * $avg = site-wide share of visits that reach the sign-up page.
 */
function nxJourneyTable(string $title, string $what, string $baseLabel, array $rows, ?float $avg, string $empty): string
{
    $o = '<div class="card"><h3>' . nxH($title) . '</h3><p class="sub" style="font-size:13.5px">' . $what . '</p>';
    if (!$rows) return $o . '<p class="sub">' . $empty . '</p></div>';
    $max = max(array_column($rows, 1)) ?: 1;
    $o .= '<div class="tablewrap"><table><tr><th>' . nxH($baseLabel) . '</th><th class="r">Visits</th><th class="r">To sign-up</th><th class="r">Trials</th><th class="r">Paid</th></tr>';
    foreach (array_slice($rows, 0, 14) as $r) {
        [$label, $n, $reach, $trials, $paid] = $r;
        $chip = !empty($r[5]) ? '<span class="v mid">Other goal</span>' : nxVerdict(nxRate($reach, $n), $avg, $n);
        $o .= '<tr><td class="barcell"><span class="lab">' . nxH($label) . '</span> ' . $chip . '<div class="bar" style="width:' . round(100 * $n / $max) . '%"></div></td><td class="r">' . nxN($n) . '</td><td class="r">' . nxN($reach) . '<small class="pc">' . nxPct($reach, $n) . '</small></td><td class="r">' . nxN($trials) . '</td><td class="r">' . ($paid === null ? '–' : nxN($paid)) . '</td></tr>';
    }
    return $o . '</table></div></div>';
}

function nxSimpleTable(string $title, string $what, array $rows, int $limit = 12, string $empty = 'Nothing counted yet in this period.', string $col = 'Count'): string
{
    $o = '<div class="card"><h3>' . nxH($title) . '</h3><p class="sub" style="font-size:13.5px">' . $what . '</p>';
    if (!$rows) return $o . '<p class="sub">' . $empty . '</p></div>';
    $max = max($rows) ?: 1;
    $o .= '<div class="tablewrap"><table><tr><th></th><th class="r">' . nxH($col) . '</th></tr>';
    foreach (array_slice($rows, 0, $limit, true) as $k => $n) {
        $o .= '<tr><td class="barcell">' . nxH($k) . '<div class="bar" style="width:' . round(100 * $n / $max) . '%"></div></td><td class="r">' . nxN($n) . '</td></tr>';
    }
    return $o . '</table></div></div>';
}

function numbersView(): string
{
    $range = (int) ($_GET['days'] ?? 30);
    if (!in_array($range, [7, 30, 90, 365], true)) $range = 30;
    $tz = new DateTimeZone('America/Los_Angeles');
    $to = (new DateTime('now', $tz))->format('Y-m-d');
    $from = (new DateTime('now', $tz))->modify('-' . ($range - 1) . ' days')->format('Y-m-d');
    $days = chirpReadMetrics($from, $to);
    if (($_GET['csv'] ?? '') === '1') nxCsv($days, $from, $to);
    $t = nxTotals($days);
    $g = fn(string $k) => (int) ($t[$k] ?? 0);
    $today = $days[$to] ?? [];

    // ---------- The visitor journey ----------
    $visits = $g('v_start');
    $two = $g('v_two');
    $seen = nxPrefix($t, 'v_seen');
    $reach = (int) ($seen['signup'] ?? 0);
    $accounts = $g('signup_start');
    $trialsCounted = $g('signup_done');
    $tr = nxTrials($from, $to);
    $trialList = $tr['list'];
    $trials = $tr['ok'] ? count($trialList) : $trialsCounted;
    $paid = count(array_filter($trialList, fn($x) => $x['paid']));
    $running = count(array_filter($trialList, fn($x) => $x['running'] && !$x['paid']));
    $ended = count(array_filter($trialList, fn($x) => !$x['running']));
    $avgReach = nxRate($reach, $visits);
    $journeyDays = array_filter(array_keys($days), fn($d) => isset($days[$d]['v_start']));
    $journeyFrom = $journeyDays ? min($journeyDays) : null;

    $paidBy = function (string $field) use ($trialList): array {
        $o = [];
        foreach ($trialList as $x) {
            $keys = $field === 'seen' ? $x['seen'] : [$x[$field]];
            foreach ($keys as $k) { $o[$k]['t'] = ($o[$k]['t'] ?? 0) + 1; if ($x['paid']) $o[$k]['p'] = ($o[$k]['p'] ?? 0) + 1; }
        }
        return $o;
    };

    $o = nxCss() . '<div class="nx">';
    $nav = '';
    foreach ([7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'] as $d => $l) $nav .= '<a class="' . ($d === $range ? 'on' : '') . '" href="/admin?view=numbers&days=' . $d . '">' . $l . '</a>';
    $nav .= '<a href="/admin?view=numbers&days=' . $range . '&csv=1">⬇ CSV</a>';
    $o .= '<div class="intro"><div><div class="k">' . nxH(date('M j', strtotime($from))) . ' to ' . nxH(date('M j, Y', strtotime($to))) . ' · Pacific time</div><h1>Numbers</h1>'
        . '<p class="sub lead">How people find Chirp, sign up and use it. Every figure says exactly what it counts. All counts are anonymous totals, with no names, emails, IP addresses or chat messages.</p></div><nav class="ranges">' . $nav . '</nav></div>';

    $aiState = chirpCheckAnthropicKey(chirpAnthropicKey());
    $o .= '<p class="sub" style="margin:8px 0 0"><b>Chat:</b> ' . ($aiState === 'ok' ? '<span style="color:#0f7a47;font-weight:800">✓ Claude key works</span>' : '<span style="color:#c8321e;font-weight:800">✗ Claude key needs attention</span> <a href="/admin?view=settings">Settings and keys →</a>') . '</p>';

    // ---------- 1. At a glance ----------
    $o .= '<h2>At a glance</h2><p class="sub">Two different groups of people: <b>visitors</b> are anyone on playchirp.com who isn’t signed in. <b>Members</b> are signed in and using the app.</p>';
    $o .= '<div class="tiles">';
    $o .= nxTile('web', 'Website visits', $journeyFrom ? nxN($visits) : '–', 'Visits to playchirp.com by people who weren’t signed in. One visit = one browser tab, until it closes or sits idle 30 minutes.' . ($journeyFrom && $journeyFrom > $from ? ' Counted since ' . date('M j', strtotime($journeyFrom)) . '.' : ''));
    $o .= nxTile('trial', 'Free trials started', nxN($trials), 'People who made an account and entered a card, which starts the free trial (14 days, or 30 if they joined in January 2027).' . ($tr['ok'] ? '' : ' (Stripe not reachable, so this is the site’s own count.)'));
    $o .= nxTile('pay', 'Trials that paid', $tr['ok'] ? nxN($paid) : '–', 'Of those trials, how many have been charged at least once. ' . (!$tr['ok'] ? 'Shows once Stripe is connected in Settings and keys.' : ($running ? nxN($running) . ' trial' . ($running === 1 ? ' is' : 's are') . ' still in the free trial, so this can still grow.' : 'None are still in the free trial.')));
    $o .= nxTile('mem', 'Members using Chirp today', nxN((int) ($today['m_day'] ?? 0)), 'Signed-in members who opened the app today (each phone or computer counts once).');
    $o .= '</div>';

    // ---------- 2. Journey ----------
    $o .= '<h2>From first visit to paying member</h2><p class="sub">Each step counts visits that got that far, so you can see where people stop.</p>';
    if (!$journeyFrom) {
        $o .= '<div class="card wait"><p><b>Visit journeys start counting on ' . date('M j', strtotime(NX_JOURNEY_START)) . '.</b> This section fills in as visitors arrive. Trials and payments below come from your member list and Stripe, so they already work.</p></div>';
    }
    $steps = [
        ['Visited playchirp.com', $visits, 'Visits by people who weren’t signed in.', '#4b8bff'],
        ['Looked at more than one page', $two, 'Didn’t leave after the first page.', '#4b8bff'],
        ['Opened the sign-up page', $reach, 'Reached playchirp.com/join, where you pick a plan.', '#7b3ff2'],
        ['Made an account', $accounts, 'Filled in the form and went on to the card step (new accounts only).', '#7b3ff2'],
        ['Started a free trial', $trials, 'Entered a card at Stripe. No charge until the trial ends.', '#e0b000'],
        ['Paid', $tr['ok'] ? $paid : null, 'Charged at least once after the trial (or chose to pay early).', '#1fb26b'],
    ];
    $top = max(1, $visits, $trials);
    $f = '<div class="card funnel">';
    $prev = null;
    foreach ($steps as $i => [$label, $n, $def, $c]) {
        if ($prev !== null && $prev[1] !== null && $n !== null && $prev[1] > 0) {
            $kept = $n / $prev[1];
            $f .= '<div class="drop' . ($kept >= 0.5 ? ' ok' : '') . '">' . ($kept >= 1 ? 'Everyone carried on' : round(100 * (1 - min(1, $kept))) . '% stopped here (' . nxN(max(0, $prev[1] - $n)) . ')') . '</div>';
        }
        $f .= '<div class="step" style="--c:' . $c . '"><b>' . ($i + 1) . '. ' . nxH($label) . '</b><span class="n">' . ($n === null ? '–' : nxN($n)) . '</span><div class="track"><div class="fill" style="width:' . ($n ? max(1, round(100 * $n / $top)) : 0) . '%"></div></div><div class="def">' . $def . '</div></div>';
        $prev = [$label, $n];
    }
    if ($tr['ok'] && $trials) $f .= '<p class="sub" style="font-size:13.5px;margin-top:6px">Of the ' . nxN($trials) . ' trials: ' . nxN($paid) . ' paid, ' . nxN($running) . ' still in their free trial, ' . nxN(max(0, $ended - $paid)) . ' ended without paying. Free testers, gifts and group codes are not counted here.</p>';
    if (!$tr['ok'] && $tr['error']) $f .= '<p class="sub" style="font-size:13.5px">' . nxH($tr['error']) . '</p>';
    $o .= $f . '</div>';

    // ---------- 3. What's working / what's not ----------
    [$good, $bad] = nxInsights($t, $visits, $two, $reach, $accounts, $trials, $paid, $ended, $avgReach, $tr['ok']);
    $o .= '<h2>What’s working and what’s not</h2><p class="sub">Written from the numbers above. A page or source needs ' . NX_MIN . '+ visits before it’s judged.</p><div class="notes">';
    $o .= '<div class="card good"><h3>Working</h3>' . ($good ? '<ul><li>' . implode('</li><li>', $good) . '</li></ul>' : '<p class="sub">Nothing stands out yet.</p>') . '</div>';
    $o .= '<div class="card bad"><h3>Not working yet</h3>' . ($bad ? '<ul><li>' . implode('</li><li>', $bad) . '</li></ul>' : '<p class="sub">Nothing stands out yet.</p>') . '</div></div>';

    // ---------- 4. Pages and sources ----------
    $o .= '<h2>Which pages and sources bring sign-ups</h2><p class="sub">“To sign-up” = visits that later opened the sign-up page. “Trials” and “Paid” are people who signed up after that visit. “Other goal” marks pages for clinicians, partners, press or help, which aren’t meant to lead to a member sign-up. “Better” or “Worse” compares with the whole site, where <b>' . ($avgReach === null ? '–' : round(100 * $avgReach) . '%') . '</b> of visits go to the sign-up page.</p>';
    $pb = $paidBy('land');
    $trialLand = nxPrefix($t, 'trial_land');
    $rows = [];
    foreach (nxPrefix($t, 'v_land') as $k => $n) $rows[] = [nxGroup($k), $n, $g('v_signup_land:' . $k), max((int) ($trialLand[$k] ?? 0), $pb[$k]['t'] ?? 0), $tr['ok'] ? (int) ($pb[$k]['p'] ?? 0) : null, in_array($k, NX_OTHER_GOAL, true)];
    $o .= '<div class="stack">' . nxJourneyTable('First page of the visit', 'The page people arrived on.', 'Arrived on', $rows, $avgReach, 'No visits counted yet.');
    $pb = $paidBy('src');
    $trialSrc = nxPrefix($t, 'trial_src');
    $rows = [];
    foreach (nxPrefix($t, 'v_src') as $k => $n) $rows[] = [nxSource($k), $n, $g('v_signup_src:' . $k), max((int) ($trialSrc[$k] ?? 0), $pb[$k]['t'] ?? 0), $tr['ok'] ? (int) ($pb[$k]['p'] ?? 0) : null];
    $o .= nxJourneyTable('Where visitors came from', 'The site or app that sent them, or “typed the address” when there was none.', 'Came from', $rows, $avgReach, 'No visits counted yet.') . '</div>';

    $pb = $paidBy('seen');
    $trialSeen = nxPrefix($t, 'trial_seen');
    $cta = nxPrefix($t, 'v_cta');
    $rows = [];
    foreach ($seen as $k => $n) if (!in_array($k, ['signup', 'app', 'login'], true)) $rows[] = [nxGroup($k), $n, $g('v_signup_seen:' . $k), max((int) ($trialSeen[$k] ?? 0), $pb[$k]['t'] ?? 0), $tr['ok'] ? (int) ($pb[$k]['p'] ?? 0) : null, in_array($k, NX_OTHER_GOAL, true)];
    $o .= '<div class="stack" style="margin-top:12px">' . nxJourneyTable('Pages that help people decide', 'Every page a visit looked at before the sign-up page, anywhere in the visit.', 'Looked at', $rows, $avgReach, 'No visits counted yet.');

    $exits = [];
    foreach (nxPrefix($t, 'v_exit') as $k => $n) {
        $left = max(0, $n - $g('v_back:' . $k));
        if ($left) $exits[$k] = $left;
    }
    arsort($exits);
    $ex = '<div class="card"><h3>Where visits end</h3><p class="sub" style="font-size:13.5px">The last page before the visitor closed the tab or went elsewhere. “Of visits” = share of visits that saw the page and ended there.</p>';
    if ($exits) {
        $ex .= '<div class="tablewrap"><table><tr><th>Left from</th><th class="r">Ended here</th><th class="r">Of visits</th><th class="r">Trial clicks</th></tr>';
        foreach (array_slice($exits, 0, 14, true) as $k => $n) $ex .= '<tr><td>' . nxH(nxGroup($k)) . '</td><td class="r">' . nxN($n) . '</td><td class="r">' . nxPct($n, (int) ($seen[$k] ?? 0)) . '</td><td class="r">' . nxN($cta[$k] ?? 0) . '</td></tr>';
        $ex .= '</table></div><p class="sub" style="font-size:12.5px">“Trial clicks” = visits that pressed a button or link to the sign-up page on that page.</p>';
    } else $ex .= '<p class="sub">No visits counted yet.</p>';
    $o .= '</div><div class="pair2" style="margin-top:12px">' . $ex . '</div>';

    // Next steps + devices
    $next = [];
    foreach (nxPrefix($t, 'v_next') as $k => $n) {
        [$a, $b] = array_pad(explode('.', $k, 2), 2, '');
        $next[nxGroup($a) . ' → ' . nxGroup($b)] = $n;
    }
    $dev = [];
    foreach (nxPrefix($t, 'v_dev') as $k => $n) $dev[] = [ucfirst($k), $n, $g('v_signup_dev:' . $k), $g('trial_dev:' . $k), null];
    $o .= nxSimpleTable('Most common next clicks', 'Where people went from one page to the next, within a visit.', $next, 12, 'No visits counted yet.', 'Times') . '</div>';
    $o .= '<div class="stack" style="margin-top:12px">' . nxJourneyTable('Phone, tablet or computer', 'Screen size at the start of the visit (phone = under 640 pixels wide).', 'Device', $dev, $avgReach, 'No visits counted yet.') . '</div>';

    // Other goals
    $goals = [
        ['Gift Chirp', [[(int) ($seen['gift'] ?? 0), 'visits saw the gift page'], [$g('gift_start'), 'went on to pay'], [$g('gift_done'), 'gifts paid']]],
        ['Chirp Pro', [[(int) ($seen['pro'] ?? 0), 'visits saw /pro'], [$g('pro_request'), 'sent “Request setup”'], [$g('pro_signin'), 'clinician sign-ins']]],
        ['Partners', [[(int) ($seen['plus'] ?? 0), 'visits saw /plus'], [$g('partner_request'), 'partner requests sent']]],
        ['Press', [[(int) ($seen['press'] ?? 0) + (int) ($seen['newsroom'] ?? 0), 'visits saw the newsroom or press kit'], [$g('press_request'), 'press requests sent']]],
    ];
    $gt = '<div class="card" style="margin-top:12px"><h3>Other goals</h3><p class="sub" style="font-size:13.5px">Not member sign-ups, but other things you want visitors to do.</p><div class="tablewrap"><table>';
    foreach ($goals as [$name, $parts]) {
        $gt .= '<tr><td><b>' . nxH($name) . '</b></td><td>' . implode(' <span style="color:var(--soft)">→</span> ', array_map(fn($p) => '<b>' . nxN($p[0]) . '</b> ' . nxH($p[1]), $parts)) . '</td></tr>';
    }
    $o .= $gt . '</table></div></div>';

    // ---------- 5. Members ----------
    $mon = (new DateTime('monday this week', $tz))->format('Y-m-d');
    $month1 = substr($to, 0, 7) . '-01';
    $wk = chirpReadMetrics($mon, $to);
    $mo = chirpReadMetrics($month1, $to);
    $sum = fn(array $d, string $k) => array_sum(array_map(fn($c) => (int) ($c[$k] ?? 0), $d));
    $hasMember = $sum($days, 'm_day') > 0;
    $o .= '<h2>Members using the app</h2><p class="sub">Only people who are signed in. Each phone or computer counts once, so one member on two devices counts twice.' . ($hasMember ? '' : ' Member counts start on ' . date('M j', strtotime(NX_JOURNEY_START)) . '.') . '</p><div class="tiles">';
    $o .= nxTile('mem', 'Today', nxN((int) ($today['m_day'] ?? 0)), 'Members who opened the app today.');
    $o .= nxTile('mem', 'This week', nxN($sum($wk, 'm_week')), 'Members who opened the app since Monday, ' . date('M j', strtotime($mon)) . '.');
    $o .= nxTile('mem', 'This month', nxN($sum($mo, 'm_month')), 'Members who opened the app since ' . date('M j', strtotime($month1)) . '.');
    $o .= nxTile('mem', 'Chats started', nxN($g('chat_start')), nxN($g('chat_msg')) . ' messages sent to Chirp in total. A chat = a new conversation with Ask Chirp.');
    $o .= nxTile('mem', 'Skills practiced', nxN(array_sum(nxPrefix($t, 'practiced'))), 'Times a member marked a skill card as practiced.');
    $o .= nxTile('mem', 'Meditations', nxN($g('listen_start_all')), $g('listen_start_all') ? 'Meditations started. ' . nxPct($g('listen_done_all'), $g('listen_start_all')) . ' were played to the end.' : 'Meditations started. None were started in this period.');
    $o .= nxTile('mem', 'Moods logged', nxN(array_sum(nxPrefix($t, 'mood'))), 'Times a member picked a mood in the mood check' . ($g('mood_skip') ? ' (' . nxN($g('mood_skip')) . ' skipped it).' : '.'));
    $o .= nxTile('safe', 'Safety alerts', nxN($g('chat_risk:urgent') + $g('chat_ai_risk:urgent')), 'Chats where Chirp showed the crisis card (988, text 741741, 911). ' . nxN($g('chat_risk:concern') + $g('chat_ai_risk:concern')) . ' more chats got a gentler check-in.');
    $o .= '</div>';

    // Daily chart
    $series = [];
    for ($d = new DateTime($from, $tz); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) {
        $k = $d->format('Y-m-d');
        $series[$k] = [(int) ($days[$k]['v_start'] ?? 0), (int) ($days[$k]['m_day'] ?? 0), (int) ($days[$k]['signup_done'] ?? 0)];
    }
    $W = 1000; $H = 150; $n = count($series); $bw = $W / max(1, $n);
    $mx = max(1, max(array_map(fn($v) => max($v), $series)));
    $svg = '<svg viewBox="0 0 ' . $W . ' ' . ($H + 22) . '" width="100%" role="img" aria-label="Daily visits, members using the app and trials">';
    $i = 0;
    foreach ($series as $day => [$a, $m, $tt]) {
        $x = $i * $bw; $w3 = max(1, $bw / 3 - 1);
        foreach ([[$a, '#4b8bff', 'website visits'], [$m, '#7b3ff2', 'members using the app'], [$tt, '#e0b000', 'free trials started']] as $j => [$val, $col, $lbl]) {
            $hh = $H * $val / $mx;
            $svg .= '<rect x="' . round($x + 1 + $j * ($w3 + 1), 1) . '" y="' . round($H - $hh, 1) . '" width="' . round($w3, 1) . '" height="' . round($hh, 1) . '" fill="' . $col . '"><title>' . $day . ': ' . $val . ' ' . $lbl . '</title></rect>';
        }
        if ($n <= 31 ? $i % max(1, intdiv($n, 7)) === 0 : $i % 30 === 0) $svg .= '<text x="' . round($x, 1) . '" y="' . ($H + 16) . '">' . date('M j', strtotime($day)) . '</text>';
        $i++;
    }
    $svg .= '</svg>';
    $o .= '<div class="card" style="margin-top:12px"><h3>Day by day</h3><p class="legend"><i style="background:#4b8bff"></i>Website visits<i style="background:#7b3ff2"></i>Members using the app<i style="background:#e0b000"></i>Free trials started</p>' . $svg . '</div>';

    // Details (empty lists are named in one line instead of showing empty cards)
    $nice = function (array $rows): array {
        $o = [];
        foreach ($rows as $k => $n) $o[ucfirst(str_replace(['-', '_'], ' ', (string) $k))] = $n;
        return $o;
    };
    $medRows = [];
    $listens = nxPrefix($t, 'listen_done');
    foreach (nxPrefix($t, 'listen_start') as $id => $s) $medRows[ucfirst(str_replace('-', ' ', $id)) . ' (' . nxPct($listens[$id] ?? 0, $s) . ' finished)'] = $s;
    $pages = [];
    foreach (nxPrefix($t, 'pv') as $path => $n) $pages[nxGroup(chirpPathGroup($path)) . '  ' . $path] = $n;
    $lists = [
        ['Skills marked practiced', 'Skill cards members marked as practiced.', $nice(nxPrefix($t, 'practiced'))],
        ['Skills Chirp suggested in chat', 'Skills Chirp named in its chat replies (up to 3 per reply).', $nice(nxPrefix($t, 'chat_skill'))],
        ['Moods members picked', 'From the mood check.', $nice(nxPrefix($t, 'mood'))],
        ['Meditations started', 'With the share that played to the end.', $medRows],
        ['Articles opened', 'Anyone who opened an article, members and visitors.', $nice(nxPrefix($t, 'article'))],
        ['Right-now finder picks', 'Choices on the Help now page.', $nice(nxPrefix($t, 'sos'))],
        ['Practices used', 'Breathing and other practices started.', $nice(nxPrefix($t, 'practice'))],
        ['Page views (everyone)', 'Every time a page of the app or main site opened, by members and visitors together. /pro, /plus and press pages are counted in the journey above.', $pages],
    ];
    $o .= '<h2>Details</h2><p class="sub">What members chose inside the app, plus page views for the whole site.</p><div class="cols" style="margin-top:0">';
    $none = [];
    foreach ($lists as [$title, $what, $rows]) {
        if (!$rows) { $none[] = $title; continue; }
        $o .= nxSimpleTable($title, $what, $rows, 12, '', $title === 'Page views (everyone)' ? 'Views' : 'Count');
    }
    $hours = [];
    for ($x = 0; $x < 24; $x++) $hours[$x] = (int) ($t['hour:' . $x] ?? 0);
    if (array_sum($hours)) {
        $hm = max($hours) ?: 1;
        $bars = '';
        foreach ($hours as $x => $n) $bars .= '<div style="height:' . max(2, round(100 * $n / $hm)) . '%" title="' . date('g a', mktime($x, 0)) . ': ' . $n . '"></div>';
        $busiest = array_search(max($hours), $hours, true);
        $o .= '<div class="card"><h3>Time of day</h3><p class="sub" style="font-size:13.5px">When browsers first opened Chirp each day, in each person’s own local time. Busiest: <b>' . date('g a', mktime($busiest, 0)) . ' to ' . date('g a', mktime(($busiest + 1) % 24, 0)) . '</b>.</p><div class="hours">' . $bars . '</div><div class="hlab"><span>12 am</span><span>6 am</span><span>12 pm</span><span>6 pm</span><span>11 pm</span></div></div>';
    } else $none[] = 'Time of day';
    $o .= '</div>';
    if ($none) $o .= '<p class="sub" style="font-size:13.5px;margin-top:8px">Nothing counted yet in this period for: ' . nxH(implode(', ', $none)) . '.</p>';

    // Whole site + behind the scenes
    $o .= '<h2>Whole site and behind the scenes</h2><div class="tiles">';
    $o .= nxTile('tech', 'Browsers today (everyone)', nxN((int) ($today['dau'] ?? 0)), 'Browsers that opened any app page today: visitors and members together. This was the old “Active today”.');
    $o .= nxTile('tech', 'New browsers', nxN($g('new_device')), 'Browsers that opened Chirp for the very first time in this period.');
    $o .= nxTile('tech', 'Came back another day', nxPct($g('retained_d7'), $g('new_device')), 'Of new browsers, the share seen again 7 or more days later.');
    $o .= nxTile('tech', 'Chat errors', nxN($g('chat_error')), 'Times a chat reply failed (for example Claude was busy). ' . nxN($g('chat_ok')) . ' replies worked.');
    $o .= nxTile('tech', 'AI use', nxN($g('tokens_in') + $g('tokens_out')), 'Tokens (pieces of words) sent to and from Claude for member chats. This drives the Claude bill.');
    $o .= '</div>';

    $o .= '<h2>Words used on this page</h2><div class="card"><dl>'
        . '<dt>Visit</dt><dd>One browser tab on playchirp.com, from the first page until the tab closes or sits idle for 30 minutes. A new tab is a new visit.</dd>'
        . '<dt>Visitor</dt><dd>Someone on playchirp.com who isn’t signed in. Members on their way to log in are visitors until they sign in.</dd>'
        . '<dt>Member</dt><dd>Someone signed in with a free trial, a paid plan, a gift, a group code or free tester access.</dd>'
        . '<dt>Browser or device</dt><dd>One web browser on one phone or computer. The same person on two devices counts twice; private windows and cleared browsers count again.</dd>'
        . '<dt>Sign-up page</dt><dd>playchirp.com/join, where people choose monthly or yearly and make an account.</dd>'
        . '<dt>Free trial</dt><dd>14 days free (30 for people who joined in January 2027) after entering a card at Stripe. Stripe charges when it ends unless they cancel.</dd>'
        . '<dt>Paid</dt><dd>Charged at least once, and not fully refunded.</dd>'
        . '<dt>Not counted</dt><dd>Browsers with Global Privacy Control turned on, and visitors who block scripts. Real numbers can be a little higher.</dd>'
        . '</dl></div>';
    $o .= '<p class="note">All counting happens on your own SiteGround server, with no outside analytics service and no added cost. Nothing personal is kept: no names, emails, IP addresses, cookies or chat messages. Sign-ups keep only the page names that visit saw (for example “FAQ”), so paid members can be traced back to the pages that helped.</p>';
    return $o . '</div>';
}

/** Plain-words notes. Returns [working[], notWorking[]] as HTML strings. */
function nxInsights(array $t, int $visits, int $two, int $reach, int $accounts, int $trials, int $paid, int $ended, ?float $avg, bool $stripeOk): array
{
    $good = []; $bad = [];
    $g = fn(string $k) => (int) ($t[$k] ?? 0);
    if ($visits < 30) {
        $bad[] = 'Only ' . nxN($visits) . ' counted visit' . ($visits === 1 ? '' : 's') . ' so far, which is too few to read much into. The notes get sharper after about 100 visits.';
    }
    if ($visits >= NX_MIN) {
        $bounce = 1 - $two / $visits;
        if ($bounce >= 0.6) $bad[] = '<b>' . round(100 * $bounce) . '% of visits leave after one page.</b> The first page people see may not say quickly enough what Chirp does and who it’s for.';
        elseif ($bounce <= 0.4) $good[] = '<b>' . round(100 * (1 - $bounce)) . '% of visits go on to a second page,</b> so first pages are doing their job.';
        $r = $reach / $visits;
        if ($r >= 0.15) $good[] = '<b>' . round(100 * $r) . '% of visits open the sign-up page.</b> That’s a strong share for a paid app.';
        elseif ($r < 0.05) $bad[] = '<b>Only ' . round(100 * $r) . '% of visits reach the sign-up page.</b> The “Start free trial” buttons may need to be easier to find, or the pages may need to answer more questions first.';
    }
    if ($reach >= NX_MIN) {
        $r = $accounts / $reach;
        if ($r < 0.3) $bad[] = '<b>' . round(100 * (1 - $r)) . '% of people who open the sign-up page don’t make an account.</b> Needing a card for the free trial is the most common reason people stop here; a line on the form about canceling in one tap may help.';
        elseif ($r >= 0.5) $good[] = '<b>' . round(100 * $r) . '% of people on the sign-up page make an account.</b> The form itself isn’t a problem.';
    }
    if ($accounts >= 5) {
        $r = $trials / $accounts;
        if ($r < 0.6) $bad[] = '<b>' . nxN($accounts - $trials) . ' of ' . nxN($accounts) . ' new accounts stopped at the card step.</b> They have an account but no trial. A short reminder email to these people could win some back.';
        elseif ($r >= 0.8) $good[] = '<b>Most people who make an account finish the card step</b> (' . round(100 * $r) . '%).';
    }
    if ($stripeOk && $ended >= 3) {
        $r = $paid / $ended;
        if ($r >= 0.5) $good[] = '<b>' . round(100 * $r) . '% of finished trials became paying members.</b> People who try Chirp tend to stay.';
        elseif ($r < 0.3) $bad[] = '<b>Only ' . nxN($paid) . ' of ' . nxN($ended) . ' finished trials paid.</b> People try Chirp but leave before it ends. Welcome emails that show one useful thing to try on day 3 and day 10 may help.';
    }
    // Pages, first pages and sources compared with the average.
    if ($avg) {
        foreach ([['v_seen', 'v_signup_seen', 'Visits that look at <b>%s</b>', 'nxGroup'], ['v_land', 'v_signup_land', 'Visits that start on <b>%s</b>', 'nxGroup'], ['v_src', 'v_signup_src', 'Visitors from <b>%s</b>', 'nxSource']] as [$base, $hit, $txt, $fn]) {
            $best = null; $worst = null;
            foreach (nxPrefix($t, $base) as $k => $n) {
                if ($n < NX_MIN || ($base !== 'v_src' && in_array($k, NX_OTHER_GOAL, true))) continue;
                $r = $g($hit . ':' . $k) / $n;
                if ($r >= $avg * 1.3 && (!$best || $r > $best[1])) $best = [$k, $r];
                if ($r <= $avg * 0.7 && (!$worst || $r < $worst[1])) $worst = [$k, $r];
            }
            if ($best) $good[] = sprintf($txt, nxH($fn($best[0]))) . ' go to the sign-up page ' . round(100 * $best[1]) . '% of the time, against ' . round(100 * $avg) . '% on average.';
            if ($worst) $bad[] = sprintf($txt, nxH($fn($worst[0]))) . ' go to the sign-up page only ' . round(100 * $worst[1]) . '% of the time (average ' . round(100 * $avg) . '%).';
        }
    }
    // The page where most visits end.
    $exits = [];
    foreach (nxPrefix($t, 'v_exit') as $k => $n) {
        $seen = $g('v_seen:' . $k);
        $left = max(0, $n - $g('v_back:' . $k));
        if ($seen >= NX_MIN && !in_array($k, NX_OTHER_GOAL, true)) $exits[$k] = $left / $seen;
    }
    if ($exits) {
        arsort($exits);
        $k = array_key_first($exits);
        if ($exits[$k] >= 0.6) $bad[] = '<b>' . nxH(nxGroup($k)) . ' is where most visits end:</b> ' . round(100 * $exits[$k]) . '% of visits that see it leave from there. A clear next step at the bottom (for example “Start free trial” or “See how it works”) may help.';
    }
    // Phone vs computer.
    $ph = $g('v_dev:phone'); $dk = $g('v_dev:desktop');
    if ($ph >= NX_MIN && $dk >= NX_MIN) {
        $rp = $g('v_signup_dev:phone') / $ph; $rd = $g('v_signup_dev:desktop') / $dk;
        if ($rp < $rd * 0.6) $bad[] = '<b>Phone visitors go to sign-up far less often</b> (' . round(100 * $rp) . '% vs ' . round(100 * $rd) . '% on computers). Worth checking the pages on a phone.';
        elseif ($rp >= $rd) $good[] = '<b>Phone visitors sign up as readily as computer visitors</b> (' . round(100 * $rp) . '% vs ' . round(100 * $rd) . '%).';
    }
    return [array_slice($good, 0, 6), array_slice($bad, 0, 6)];
}
