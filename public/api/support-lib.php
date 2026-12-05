<?php
// Support inbox: every help request in one place, with a simple status (New, In progress, Done).
// Requests come from the public form at playchirp.com/contact (public_html/contact/index.php)
// or are added by hand from the support@ mailbox. Each one is a small JSON file in
// chirp-data/support/ (above public_html). Replies are sent from support@playchirp.com.
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';
require_once __DIR__ . '/auth-lib.php';
require_once __DIR__ . '/site-footer.php';
require_once __DIR__ . '/pitch-lib.php';

const SUPPORT_STATUS = ['new' => 'New', 'progress' => 'In progress', 'done' => 'Done'];
const SUPPORT_TOPICS = [
    'account' => 'Logging in or my account',
    'billing' => 'Billing, trial or canceling',
    'gift' => 'Gift or group code',
    'app' => 'Something isn’t working',
    'idea' => 'An idea or feedback',
    'partner' => 'Partnering with Chirp',
    'other' => 'Something else',
];
// Words that may mean someone is in danger. These requests are marked Urgent and go to the top.
const SUPPORT_CRISIS_WORDS = ['suicid', 'kill myself', 'end my life', 'want to die', 'hurt myself', 'self harm', 'self-harm', 'cutting myself', 'overdose', 'not safe', 'abuse', 'abusing me', 'hurting me'];

function supportDir(): string
{
    $d = chirpDataDir() . '/support';
    if (!is_dir($d)) @mkdir($d, 0750, true);
    return $d;
}
function supportValidId(string $id): bool { return (bool) preg_match('/^\d{8}-[a-f0-9]{8}$/', $id); }
function supportLoad(string $id): ?array
{
    if (!supportValidId($id)) return null;
    $f = supportDir() . '/' . $id . '.json';
    $r = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    return is_array($r) ? $r : null;
}
function supportSave(array $r): void
{
    $r['updated'] = time();
    file_put_contents(supportDir() . '/' . $r['id'] . '.json', json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}
function supportList(): array
{
    $out = [];
    foreach (glob(supportDir() . '/*.json') ?: [] as $f) {
        $r = json_decode((string) file_get_contents($f), true);
        if (is_array($r) && isset($r['id'])) $out[] = $r;
    }
    // Urgent first, then New, In progress, Done; newest first inside each.
    usort($out, fn($a, $b) => [($a['status'] === 'done') ? 1 : 0, empty($a['urgent']) ? 1 : 0, $a['status'] === 'new' ? 0 : 1, -$a['created']]
        <=> [($b['status'] === 'done') ? 1 : 0, empty($b['urgent']) ? 1 : 0, $b['status'] === 'new' ? 0 : 1, -$b['created']]);
    return $out;
}
function supportCounts(): array
{
    $c = ['new' => 0, 'progress' => 0, 'done' => 0, 'urgent' => 0];
    foreach (supportList() as $r) { $c[$r['status']] = ($c[$r['status']] ?? 0) + 1; if (!empty($r['urgent']) && $r['status'] !== 'done') $c['urgent']++; }
    return $c;
}
function supportIsUrgent(string $text): bool
{
    $t = mb_strtolower($text);
    foreach (SUPPORT_CRISIS_WORDS as $w) if (str_contains($t, $w)) return true;
    return false;
}

/** Create a request. $source is 'form' or 'email'. */
function supportCreate(string $source, string $name, string $email, string $topic, string $message): array
{
    $r = [
        'id' => date('Ymd') . '-' . bin2hex(random_bytes(4)),
        'created' => time(),
        'source' => $source,
        'name' => mb_substr(trim(strip_tags($name)), 0, 80),
        'email' => mb_substr(strtolower(trim($email)), 0, 200),
        'topic' => isset(SUPPORT_TOPICS[$topic]) ? $topic : 'other',
        'message' => mb_substr(trim($message), 0, 5000),
        'status' => 'new',
        'assignee' => '',
        'urgent' => supportIsUrgent($message),
        'log' => [],
    ];
    supportSave($r);
    return $r;
}

/** Is this email a Chirp member? Returns [label, link] or null. */
function supportMember(string $email): ?array
{
    if ($email === '') return null;
    try {
        $st = chirpDb()->prepare('SELECT id, status, plan FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();
    } catch (Throwable $e) { return null; }
    if (!$u) return null;
    $label = ['trialing' => 'Member, free trial', 'active' => 'Member, paying', 'past_due' => 'Member, payment failed', 'sponsored' => 'Member, gift or group code', 'canceled' => 'Past member'][$u['status'] ?? ''] ?? 'Has an account';
    return [$label, '/admin?view=members&q=' . rawurlencode($email)];
}

function supportMail(string $to, string $subject, string $body): bool
{
    $headers = "From: Chirp Support <support@playchirp.com>\r\nReply-To: support@playchirp.com\r\nContent-Type: text/plain; charset=utf-8";
    if (getenv('CHIRP_MAIL_LOG')) { file_put_contents((string) getenv('CHIRP_MAIL_LOG'), json_encode(['to' => $to, 'subject' => $subject, 'text' => $body]) . "\n", FILE_APPEND); return true; } // local tests only
    $s = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    return @mail($to, $s, $body, $headers, '-f support@playchirp.com') || @mail($to, $s, $body, $headers);
}

// One-tap replies shown above the reply box: [question in Support answers => button label].
const SUPPORT_QUICK = [
    'I was charged and didn\'t expect it' => 'Unexpected charge',
    'Can I get a refund?' => 'Refund',
    'How do I cancel?' => 'Cancel',
    'How do I update my card?' => 'Update card',
    'I forgot my password' => 'Password',
    'Is Chirp therapy?' => 'Is this therapy?',
    'Is Chirp right for my age?' => 'Age: 13+ to use, 18+ to buy',
    'Someone writes to support in crisis' => 'Crisis',
];

function supportTplKey(string $group, string $q): string { return substr(md5($group . $q), 0, 8); }

/** Wording the owner saved over a ready answer from the inbox: [key => reply]. */
function supportOverrides(): array
{
    $f = chirpDataDir() . '/support-replies.json';
    $v = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    return is_array($v) ? $v : [];
}

/** Support answers groups with the owner's saved wording applied (also used by the Support answers page). */
function supportGroups(): array
{
    $over = supportOverrides();
    $groups = (function_exists('hubContent') ? hubContent() : [])['support'] ?? [];
    foreach ($groups as &$g) foreach ($g['items'] as &$it) {
        $k = supportTplKey($g['group'], $it['q']);
        if (isset($over[$k])) { $it['reply'] = $over[$k]; $it['edited'] = true; }
    }
    return $groups;
}

/** Ready replies from Support answers, flattened: [key => [question, reply, short question]]. */
function supportTemplates(): array
{
    $out = [];
    foreach (supportGroups() as $g) {
        foreach ($g['items'] ?? [] as $it) $out[supportTplKey($g['group'], $it['q'])] = [$g['group'] . ': ' . $it['q'], (string) $it['reply'], (string) $it['q']];
    }
    return $out;
}

/** "Hi there," becomes "Hi Sam," using the first word of the name they gave. */
function supportGreet(string $text, string $name): string
{
    $first = trim((string) preg_split('/\s+/', trim($name))[0]);
    if ($first === '' || mb_strlen($first) > 30) return $text;
    return preg_replace('/^Hi( there)?,/u', 'Hi ' . $first . ',', $text, 1);
}

// ---------- Chirp Internal ----------

function supportAdminPost(): string
{
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'support_add') {
        $email = trim((string) ($_POST['email'] ?? ''));
        $msg = trim((string) ($_POST['message'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $msg === '') return 'Add the person’s email and their message.';
        $r = supportCreate('email', (string) ($_POST['name'] ?? ''), $email, (string) ($_POST['topic'] ?? 'other'), $msg);
        return 'Added to the inbox' . ($r['urgent'] ? '. It mentions safety, so it’s marked Urgent.' : '.');
    }
    if ($do === 'support_pitch_allow') {
        // A message the filter stopped was real: put it in the inbox (or Partners) and stop blocking that sender.
        $d = pitchData();
        foreach ($d['log'] as $i => $l) {
            if (($l['id'] ?? '') !== (string) ($_POST['pid'] ?? '')) continue;
            unset($d['senders'][$l['email']], $d['senders']['@' . pitchDomain($l['email'])]);
            array_splice($d['log'], $i, 1);
            pitchSaveData($d);
            $topic = (string) ($l['extra']['topic'] ?? ($l['form'] === 'Contact form' ? 'other' : 'partner'));
            $extra = '';
            foreach (($l['extra'] ?? []) as $k => $x) if ($k !== 'topic' && $x !== '') $extra .= "\n" . ucfirst($k) . ': ' . $x;
            supportCreate('form', $l['name'], $l['email'], $topic, ($l['form'] !== 'Contact form' ? "(Sent from the {$l['form']})" . $extra . "\n\n" : '') . $l['text']);
            return 'Moved to the inbox. Messages from ' . $l['email'] . ' will come through from now on.';
        }
        return 'That blocked message wasn’t found.';
    }
    if ($do === 'support_pitch_clear') {
        $d = pitchData(); $d['log'] = []; pitchSaveData($d);
        return 'Blocked list cleared. Senders you blocked stay blocked.';
    }
    $r = supportLoad((string) ($_POST['id'] ?? ''));
    if (!$r) return 'That request wasn’t found.';
    if ($do === 'support_pitch') {
        // Owner marks a request as a sales pitch: block the sender, take it out of the inbox.
        $what = pitchBlockSender($r['email']);
        pitchLog('Contact form', $r['name'], $r['email'], 'You marked it as a sales pitch', $r['message'], ['topic' => $r['topic']]);
        @unlink(supportDir() . '/' . $r['id'] . '.json');
        return 'Removed from the inbox' . ($what !== '' ? ' and blocked ' . $what . '.' : '.') . ' Future messages from them won’t reach you.';
    }
    $note = trim((string) ($_POST['note'] ?? ''));
    if ($do === 'support_update') {
        $st = (string) ($_POST['status'] ?? $r['status']);
        if (isset(SUPPORT_STATUS[$st]) && $st !== $r['status']) { $r['log'][] = ['t' => time(), 'kind' => 'status', 'text' => 'Marked ' . SUPPORT_STATUS[$st]]; $r['status'] = $st; }
        $who = mb_substr(trim((string) ($_POST['assignee'] ?? '')), 0, 40);
        if ($who !== $r['assignee']) { $r['assignee'] = $who; $r['log'][] = ['t' => time(), 'kind' => 'status', 'text' => $who === '' ? 'Unassigned' : "Assigned to {$who}"]; }
        if ($note !== '') $r['log'][] = ['t' => time(), 'kind' => 'note', 'text' => mb_substr($note, 0, 3000)];
        supportSave($r);
        return 'Saved.';
    }
    if ($do === 'support_reply') {
        $text = trim(str_replace("\r\n", "\n", (string) ($_POST['reply'] ?? '')));
        $tplKey = (string) ($_POST['tpl'] ?? '');
        $tpl = supportTemplates()[$tplKey][1] ?? '';
        if ($text === '' && $tpl !== '') $text = $tpl;
        if ($text === '') return 'Write a reply or pick a ready answer first.';
        $text = supportGreet($text, $r['name']);
        // "Save this wording": the edited reply becomes the ready answer next time (greeting put back to "Hi there,").
        $saved = !empty($_POST['save_tpl']) && $tpl !== '';
        if (!filter_var($r['email'], FILTER_VALIDATE_EMAIL)) return 'This request has no email address to reply to.';
        $subject = 'Re: ' . (SUPPORT_TOPICS[$r['topic']] ?? 'Your message to Chirp');
        $quoted = "\n\n---\nYou wrote:\n> " . str_replace("\n", "\n> ", $r['message']);
        if (!supportMail($r['email'], $subject, $text . $quoted)) return 'The server didn’t accept the email. Try again in a minute.';
        if ($saved) {
            $over = supportOverrides();
            $over[$tplKey] = preg_replace('/^Hi [^,\n]{1,40},/u', 'Hi there,', $text, 1);
            file_put_contents(chirpDataDir() . '/support-replies.json', json_encode($over, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        }
        $r['log'][] = ['t' => time(), 'kind' => 'reply', 'text' => $text];
        $keep = !empty($_POST['keep']);
        $r['status'] = $keep ? 'progress' : 'done';
        $r['log'][] = ['t' => time(), 'kind' => 'status', 'text' => 'Marked ' . SUPPORT_STATUS[$r['status']]];
        supportSave($r);
        return 'Reply sent to ' . $r['email'] . ($keep ? '. The request stays In progress.' : ' and the request is marked Done.') . ($saved ? ' Your wording is now the ready answer.' : '');
    }
    return '';
}

function supportAdminView(string $notice): string
{
    $h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $csrf = '<input type="hidden" name="csrf" value="' . $h($_SESSION['csrf'] ?? '') . '">';
    $all = supportList();
    $c = supportCounts();
    $tab = (string) ($_GET['tab'] ?? 'open');
    $o = hubIntro('Support inbox', 'Every help request in one place. Open one, reply with a ready answer or your own words, and it moves to Done. Requests come from the Contact form on playchirp.com/contact, and you can add ones that arrive at support@ by email.');
    if ($notice !== '') $o .= '<div class="okmsg" role="status">' . $h($notice) . '</div>';
    if ($c['urgent']) $o .= '<div class="err" role="alert"><b>' . $c['urgent'] . ' urgent ' . ($c['urgent'] === 1 ? 'request mentions' : 'requests mention') . ' safety.</b> Reply first with the crisis answer (call or text 988, text HOME to 741741, or 911). Chirp is not a crisis service.</div>';
    $o .= '<div class="grid">'
        . '<div class="card tone-blush"><div class="k">New</div><div class="big">' . $c['new'] . '</div><div class="sub">not opened yet</div></div>'
        . '<div class="card tone-yellow"><div class="k">In progress</div><div class="big">' . $c['progress'] . '</div><div class="sub">waiting on you or them</div></div>'
        . '<div class="card tone-mint"><div class="k">Done</div><div class="big">' . $c['done'] . '</div><div class="sub">answered</div></div></div>';
    $o .= '<div class="chips" style="margin-top:14px">';
    foreach (['open' => 'To do (' . ($c['new'] + $c['progress']) . ')', 'done' => 'Done (' . $c['done'] . ')', 'all' => 'All'] as $k => $l) {
        $o .= '<a class="chip" href="/admin?view=inbox&amp;tab=' . $k . '"' . ($k === $tab ? ' style="background:#14121f;color:#fff"' : '') . '>' . $h($l) . '</a>';
    }
    $o .= '<a class="chip" href="#add">＋ Add a request from email</a><a class="chip" href="https://playchirp.com/contact/" target="_blank" rel="noopener">Contact form ↗</a></div>';

    $tpls = supportTemplates();
    $tplOpts = '<option value="">All ready answers…</option>';
    foreach ($tpls as $k => [$q]) $tplOpts .= '<option value="' . $k . '">' . $h($q) . '</option>';
    $quick = [];
    foreach ($tpls as $k => $t) if (isset(SUPPORT_QUICK[$t[2]])) $quick[$k] = SUPPORT_QUICK[$t[2]];
    uksort($quick, fn($a, $b) => array_search($tpls[$a][2], array_keys(SUPPORT_QUICK), true) <=> array_search($tpls[$b][2], array_keys(SUPPORT_QUICK), true));
    $shown = 0;
    foreach ($all as $r) {
        if ($tab === 'open' && $r['status'] === 'done') continue;
        if ($tab === 'done' && $r['status'] !== 'done') continue;
        $shown++;
        $pill = !empty($r['urgent']) && $r['status'] !== 'done' ? ['urgent', 'Urgent'] : [['new' => 'warn', 'progress' => 'info', 'done' => 'ok'][$r['status']], SUPPORT_STATUS[$r['status']]];
        $mem = supportMember($r['email']);
        $when = function_exists('opsDate') ? opsDate((int) $r['created'], 'M j, g:i a') : date('M j, g:i a', (int) $r['created']);
        $id = '<input type="hidden" name="id" value="' . $h($r['id']) . '">';
        $looks = ($r['status'] !== 'done' && empty($r['urgent']) && !$mem) ? pitchCheck($r['message'], $r['email'], false) : '';
        $o .= '<details class="card item mrow"' . ($r['status'] === 'new' && $shown <= 3 ? ' open' : '') . '><summary><span class="pill ' . $pill[0] . '">' . $h($pill[1]) . '</span>' . ($looks !== '' ? '<span class="pill warn">Looks like a sales pitch</span>' : '') . '<b class="em">' . $h($r['name'] !== '' ? $r['name'] : $r['email']) . '</b><span class="sub">' . $h(SUPPORT_TOPICS[$r['topic']] ?? '') . ' · ' . $h($when) . ($r['assignee'] !== '' ? ' · ' . $h($r['assignee']) : '') . '</span></summary>';
        $o .= '<div style="padding:4px 2px 2px">';
        $o .= '<p class="sub" style="margin:6px 0">' . $h($r['email']) . ' · ' . ($r['source'] === 'form' ? 'Contact form' : 'Added from email') . ' · '
            . ($mem ? '<a href="' . $h($mem[1]) . '">' . $h($mem[0]) . ' → open in Members</a>' : 'Not a member account') . '</p>';
        $o .= '<blockquote style="margin:8px 0 12px;padding:12px 14px;background:var(--page);border-left:4px solid var(--ink);border-radius:10px;white-space:pre-wrap">' . $h($r['message']) . '</blockquote>';
        foreach ($r['log'] as $l) {
            $o .= '<div class="sub" style="margin:4px 0">' . (function_exists('opsDate') ? $h(opsDate((int) $l['t'], 'M j, g:i a')) : '') . ' · ' . ['reply' => '✉️ Reply sent', 'note' => '📝 Note', 'status' => '•'][$l['kind']] . ' ' . ($l['kind'] === 'status' ? $h($l['text']) : '</div><div style="white-space:pre-wrap;margin:0 0 8px;padding:8px 12px;border:1px solid var(--hair);border-radius:10px">' . $h($l['text'])) . '</div>';
        }
        // reply
        $crisisKey = '';
        foreach ($tpls as $k => $t) if (str_starts_with($t[0], 'Crisis') && $t[2] === 'Someone writes to support in crisis') $crisisKey = $k;
        $pre = !empty($r['urgent']) && $crisisKey !== '' ? $crisisKey : '';
        $qr = '';
        foreach ($quick as $k => $label) $qr .= '<button type="button" data-tpl="' . $k . '"' . ($k === $pre ? ' class="on"' : '') . '>' . $h($label) . '</button>';
        $o .= '<form method="post" class="replyf" style="margin-top:12px" data-name="' . $h($r['name']) . '">' . $csrf . $id . '<input type="hidden" name="do" value="support_reply">'
            . '<div class="k" style="margin-bottom:2px">Reply by email · tap a ready answer, then change anything you like</div><div class="qr">' . $qr . '</div>'
            . '<select class="field" name="tpl" aria-label="All ready answers">' . ($pre !== '' ? str_replace('<option value="' . $pre . '">', '<option value="' . $pre . '" selected>', $tplOpts) : $tplOpts) . '</select>'
            . '<textarea class="field" name="reply" rows="9" placeholder="Write your reply, or tap a ready answer above to fill this in.">' . ($pre !== '' ? $h(supportGreet($tpls[$pre][1], $r['name'])) : '') . '</textarea>'
            . '<div class="row" style="align-items:center;gap:12px;flex-wrap:wrap"><button class="btn">Send reply</button><label style="display:flex;gap:6px;align-items:center;font-weight:600"><input type="checkbox" name="keep" value="1"> Keep it In progress</label>'
            . '<label class="savetpl" style="display:flex;gap:6px;align-items:center;font-weight:600" hidden><input type="checkbox" name="save_tpl" value="1"> Save my changes as the ready answer</label></div></form>';
        // status, assignee, note
        $o .= '<form method="post" class="row" style="margin-top:12px;align-items:flex-end;gap:10px;flex-wrap:wrap">' . $csrf . $id . '<input type="hidden" name="do" value="support_update">'
            . '<label>Status<select class="field" name="status">';
        foreach (SUPPORT_STATUS as $k => $l) $o .= '<option value="' . $k . '"' . ($k === $r['status'] ? ' selected' : '') . '>' . $h($l) . '</option>';
        $o .= '</select></label><label>Who’s on it<input class="field" name="assignee" value="' . $h($r['assignee']) . '" placeholder="Lisa"></label>'
            . '<label style="flex:1;min-width:220px">Private note<input class="field" name="note" placeholder="Only you see this"></label><button class="btn ghost">Save</button></form>';
        $o .= '<form method="post" style="margin-top:10px">' . $csrf . $id . '<input type="hidden" name="do" value="support_pitch"><button class="btn ghost sm" title="Takes it out of the inbox and blocks this sender">🚫 Sales pitch: remove and block sender</button></form>';
        $o .= '</div></details>';
    }
    if ($shown === 0) $o .= '<div class="card" style="margin-top:12px"><p>' . ($tab === 'done' ? 'Nothing answered yet.' : 'You’re all caught up. 🎉') . '</p></div>';

    $o .= supportBlockedView($h, $csrf);
    $o .= supportReplyScript($tpls);
    $topics = '';
    foreach (SUPPORT_TOPICS as $k => $l) $topics .= '<option value="' . $k . '">' . $h($l) . '</option>';
    $o .= '<div class="card" id="add" style="margin-top:20px"><div class="k">From the support@ mailbox</div><h3>Add a request that came by email</h3><p class="sub">Paste who wrote and what they said, so every request is tracked in one place.</p>'
        . '<form method="post">' . $csrf . '<input type="hidden" name="do" value="support_add">'
        . '<div class="row" style="gap:10px;flex-wrap:wrap"><label style="flex:1;min-width:180px">Their name<input class="field" name="name"></label><label style="flex:1;min-width:220px">Their email<input class="field" type="email" name="email" required></label><label style="flex:1;min-width:200px">Topic<select class="field" name="topic">' . $topics . '</select></label></div>'
        . '<label>Their message<textarea class="field" name="message" rows="4" required></textarea></label><button class="btn">Add to inbox</button></form></div>';
    return $o;
}

/** Messages the no-sales-pitch filter stopped, with a way to let a real one through. */
function supportBlockedView(callable $h, string $csrf): string
{
    $d = pitchData();
    $log = $d['log'];
    $recent = count(array_filter($log, fn($l) => (int) $l['t'] > time() - 30 * 86400));
    $o = '<details class="card" id="blocked" style="margin-top:20px"><summary><b>🚫 Blocked sales pitches</b> <span class="sub">' . $recent . ' in the last 30 days · ' . count($d['senders']) . ' blocked senders</span></summary>'
        . '<p class="sub" style="margin:8px 0 12px">The Contact, Request setup and Press forms don’t accept sales pitches or service offers (SEO, marketing, design, development, leads and the like). Those never reach your email or this inbox; they wait here for a while in case one was real. Members and anyone mentioning safety are never blocked.</p>';
    if (!$log) $o .= '<p>Nothing blocked yet.</p>';
    foreach (array_slice($log, 0, 40) as $l) {
        $when = function_exists('opsDate') ? opsDate((int) $l['t'], 'M j, g:i a') : date('M j, g:i a', (int) $l['t']);
        $o .= '<div style="border-top:1px solid var(--hair);padding:10px 0"><div><b>' . $h($l['name'] !== '' ? $l['name'] : $l['email']) . '</b> <span class="sub">' . $h($l['email']) . ' · ' . $h($l['form']) . ' · ' . $h($when) . ' · ' . $h($l['reason']) . '</span></div>'
            . '<div class="sub" style="white-space:pre-wrap;margin:4px 0 6px">' . $h(mb_strimwidth($l['text'], 0, 400, '…')) . '</div>'
            . '<form method="post">' . $csrf . '<input type="hidden" name="do" value="support_pitch_allow"><input type="hidden" name="pid" value="' . $h($l['id']) . '"><button class="btn ghost sm">Not a pitch, move it to the inbox</button></form></div>';
    }
    if ($log) $o .= '<form method="post" style="margin-top:10px">' . $csrf . '<input type="hidden" name="do" value="support_pitch_clear"><button class="btn ghost sm">Clear this list</button></form>';
    return $o . '</details>';
}

/** Fills the reply box when a ready answer is tapped, so it can be edited before sending. */
function supportReplyScript(array $tpls): string
{
    $data = [];
    foreach ($tpls as $k => $t) $data[$k] = $t[1];
    $nonce = (string) ($GLOBALS['cspNonce'] ?? '');
    return '<script type="application/json" id="tpl-data">' . str_replace('</', '<\\/', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '</script>'
        . '<script nonce="' . htmlspecialchars($nonce, ENT_QUOTES) . '">(function(){
var T=JSON.parse(document.getElementById("tpl-data").textContent);
function greet(t,n){var f=(n||"").trim().split(/\\s+/)[0];return f&&f.length<31?t.replace(/^Hi( there)?,/,"Hi "+f+","):t}
function fill(form,k){var ta=form.querySelector("textarea[name=reply]");if(!T[k])return;
 if(ta.value.trim()&&ta.dataset.auto!==ta.value&&!confirm("Replace what you wrote with this ready answer?"))return;
 ta.value=greet(T[k],form.dataset.name);ta.dataset.auto=ta.value;form.querySelector("select[name=tpl]").value=k;
 form.querySelectorAll(".qr button").forEach(function(b){b.classList.toggle("on",b.dataset.tpl===k)});
 var s=form.querySelector(".savetpl");if(s){s.hidden=true;s.querySelector("input").checked=false}ta.focus();ta.setSelectionRange(0,0);ta.scrollTop=0}
document.querySelectorAll("form.replyf").forEach(function(form){
 var ta=form.querySelector("textarea[name=reply]");if(ta.value)ta.dataset.auto=ta.value;
 form.querySelectorAll(".qr button").forEach(function(b){b.addEventListener("click",function(){fill(form,b.dataset.tpl)})});
 form.querySelector("select[name=tpl]").addEventListener("change",function(e){if(e.target.value)fill(form,e.target.value)});
 ta.addEventListener("input",function(){var s=form.querySelector(".savetpl");if(s)s.hidden=!(form.querySelector("select[name=tpl]").value&&ta.dataset.auto&&ta.value!==ta.dataset.auto)});
});})();</script>';
}

// ---------- Public contact form (playchirp.com/contact) ----------

function supportContactPage(): never
{
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; script-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    $h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $v = ['name' => '', 'email' => '', 'topic' => 'account', 'message' => ''];
    $err = ''; $done = false; $urgent = false; $blocked = false;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));
        if (($_POST['website'] ?? '') !== '') { $done = true; } // bots fill the hidden field
        elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Please enter an email address we can reply to.';
        elseif (mb_strlen($v['message']) < 5) $err = 'Please tell us a little about what you need.';
        elseif (chirpThrottle('contact', 4) || count(array_filter(glob(supportDir() . '/*.json') ?: [], fn($f) => filemtime($f) > time() - 3600)) > 60) $err = 'Too many messages right now. Please wait a few minutes, or email support@playchirp.com.';
        elseif (($why = pitchCheck($v['message'] . "\n" . $v['name'], $v['email'], supportIsUrgent($v['message']))) !== '') {
            // Sales pitches and solicitations: not emailed, not in the inbox. Kept in the Blocked list in Chirp Internal.
            pitchLog('Contact form', $v['name'], $v['email'], $why, $v['message'], ['topic' => $v['topic']]);
            $blocked = true;
        }
        else {
            $r = supportCreate('form', $v['name'], $v['email'], $v['topic'], $v['message']);
            $urgent = !empty($r['urgent']);
            $base = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com');
            if ($urgent && is_file(__DIR__ . '/alerts-lib.php')) {
                // Safety words: an urgent alert with what to do (Chirp Internal > Daily email and alerts).
                require_once __DIR__ . '/alerts-lib.php';
                alertsSafety($r);
            } else {
                supportMail('support@playchirp.com', ($urgent ? 'URGENT ' : '') . 'New support request: ' . (SUPPORT_TOPICS[$r['topic']] ?? ''), "From: {$r['name']} <{$r['email']}>\n\n{$r['message']}\n\nAnswer it in Chirp Internal: {$base}/admin?view=inbox");
            }
            $done = true;
        }
    }
    $topics = '';
    foreach (SUPPORT_TOPICS as $k => $l) $topics .= '<option value="' . $k . '"' . ($k === $v['topic'] ? ' selected' : '') . '>' . $h($l) . '</option>';
    $crisis = '<div class="crisis"><b>In crisis or not safe right now?</b> Please don’t wait for an email. Call or text <b>988</b>, text <b>HOME</b> to <b>741741</b>, or call <b>911</b>. Chirp is a skills app, not a crisis service.</div>';
    $body = $blocked
        ? '<div class="ok"><h2>This message wasn’t sent</h2><p>' . $h(pitchBlockedMessage()) . '</p><p><a class="btn" href="/">Back to Chirp</a></p></div>'
        : ($done
        ? ($urgent ? $crisis : '') . '<div class="ok"><h2>Thanks, we got your message.</h2><p>A real person at Chirp reads every message and will reply by email from support@playchirp.com. If you don’t see it, check your spam folder.</p><p><a class="btn" href="/">Back to Chirp</a></p></div>'
        : $crisis . ($err ? '<p class="bad" role="alert">' . $h($err) . '</p>' : '')
            . '<form method="post" novalidate><label>Your name <span class="opt">(optional)</span><input name="name" maxlength="80" value="' . $h($v['name']) . '" autocomplete="name"></label>'
            . '<label>Your email<input type="email" name="email" required maxlength="200" value="' . $h($v['email']) . '" autocomplete="email"></label>'
            . '<label>What’s it about?<select name="topic">' . $topics . '</select></label>'
            . '<label>How can we help?<textarea name="message" rows="6" required maxlength="5000">' . $h($v['message']) . '</textarea></label>'
            . '<div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'
            . '<p class="small">Please don’t include private health details. We only use your email to reply.</p>'
            . '<p class="small nopitch">' . $h(pitchNote()) . '</p>'
            . '<button class="btn">Send message</button></form>');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Contact Chirp</title><meta name="description" content="Questions about Chirp, your account or billing? Send us a message and a real person will reply."><link rel="icon" href="/chirp-icon-v3.ico"><style>'
        . '*{box-sizing:border-box}body{margin:0;background:#FBF6EC;color:#14121F;font:16px/1.55 Figtree,"Segoe UI",system-ui,sans-serif}main{max-width:560px;margin:0 auto;padding:20px 16px 48px}'
        . '.top{display:flex;align-items:center;gap:8px;font-weight:800;font-size:22px;color:#14121F;text-decoration:none;margin-bottom:18px}h1{font-size:30px;line-height:1.15;margin:0 0 8px}.lead{margin:0 0 18px;color:#3D3A48}'
        . '.card{background:#fff;border:1px solid #EFE6D4;border-radius:20px;padding:20px}label{display:block;font-weight:700;margin:0 0 14px}.opt{font-weight:400;color:#625F6E}'
        . 'input,select,textarea{display:block;width:100%;margin-top:6px;font:inherit;padding:12px 14px;border:2px solid #14121F;border-radius:12px;background:#fff}textarea{resize:vertical}'
        . '.btn{display:inline-block;background:#FFCD05;color:#14121F;font-weight:800;border:0;border-radius:999px;padding:13px 26px;font-size:16px;text-decoration:none;cursor:pointer}'
        . '.crisis{background:#FFEDE8;border:2px solid #B3230C;border-radius:14px;padding:12px 14px;margin:0 0 18px;font-size:15px}.bad{color:#B3230C;font-weight:700}.small{font-size:14px;color:#625F6E}.hp{position:absolute;left:-9999px}'
        . '.ok h2{margin:0 0 6px}.links{margin-top:18px;font-size:15px}.links a{color:#14121F;font-weight:700;margin-right:14px;white-space:nowrap}</style></head><body><main>'
        . '<a class="top" href="/"><img src="/mascot-128.png" width="34" height="34" alt="">Chirp</a>'
        . '<h1>Contact us</h1><p class="lead">Questions about your account, billing, a gift or group code, or the app? Send a message and a real person will reply by email.</p>'
        . '<div class="card">' . $body . '</div>'
        . '<p class="links">Quick answers: <a href="/faq/">FAQ</a><a href="/guide/">How to use Chirp</a><a href="/help/">Help right now</a></p></main>' . chirpSiteFooter('inline') . '</body></html>';
    exit;
}
