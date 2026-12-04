<?php
// Support inbox: every help request in one place, with a simple status (New, In progress, Done).
// Requests come from the public form at playchirp.com/contact (public_html/contact/index.php)
// or are added by hand from the support@ mailbox. Each one is a small JSON file in
// chirp-data/support/ (above public_html). Replies are sent from support@playchirp.com.
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';
require_once __DIR__ . '/auth-lib.php';
require_once __DIR__ . '/site-footer.php';

const SUPPORT_STATUS = ['new' => 'New', 'progress' => 'In progress', 'done' => 'Done'];
const SUPPORT_TOPICS = [
    'account' => 'Logging in or my account',
    'billing' => 'Billing, trial or cancelling',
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
    $s = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    return @mail($to, $s, $body, $headers, '-f support@playchirp.com') || @mail($to, $s, $body, $headers);
}

/** Ready replies from Support answers, flattened: [key => [question, reply]]. */
function supportTemplates(): array
{
    $out = [];
    foreach ((function_exists('hubContent') ? hubContent() : [])['support'] ?? [] as $g) {
        foreach ($g['items'] ?? [] as $i => $it) $out[substr(md5($g['group'] . $it['q']), 0, 8)] = [$g['group'] . ': ' . $it['q'], (string) $it['reply']];
    }
    return $out;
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
    $r = supportLoad((string) ($_POST['id'] ?? ''));
    if (!$r) return 'That request wasn’t found.';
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
        $text = trim((string) ($_POST['reply'] ?? ''));
        $tpl = supportTemplates()[(string) ($_POST['tpl'] ?? '')][1] ?? '';
        if ($text === '' && $tpl !== '') $text = $tpl;
        if ($text === '') return 'Write a reply or pick a ready answer first.';
        if ($r['name'] !== '') $text = preg_replace('/^Hi,/', 'Hi ' . $r['name'] . ',', $text, 1);
        if (!filter_var($r['email'], FILTER_VALIDATE_EMAIL)) return 'This request has no email address to reply to.';
        $subject = 'Re: ' . (SUPPORT_TOPICS[$r['topic']] ?? 'Your message to Chirp');
        $quoted = "\n\n---\nYou wrote:\n> " . str_replace("\n", "\n> ", $r['message']);
        if (!supportMail($r['email'], $subject, $text . $quoted)) return 'The server didn’t accept the email. Try again in a minute.';
        $r['log'][] = ['t' => time(), 'kind' => 'reply', 'text' => $text];
        $keep = !empty($_POST['keep']);
        $r['status'] = $keep ? 'progress' : 'done';
        $r['log'][] = ['t' => time(), 'kind' => 'status', 'text' => 'Marked ' . SUPPORT_STATUS[$r['status']]];
        supportSave($r);
        return 'Reply sent to ' . $r['email'] . ($keep ? '. The request stays In progress.' : ' and the request is marked Done.');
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
    $tplOpts = '<option value="">Pick a ready answer (optional)</option>';
    foreach ($tpls as $k => [$q]) $tplOpts .= '<option value="' . $k . '">' . $h($q) . '</option>';
    $shown = 0;
    foreach ($all as $r) {
        if ($tab === 'open' && $r['status'] === 'done') continue;
        if ($tab === 'done' && $r['status'] !== 'done') continue;
        $shown++;
        $pill = !empty($r['urgent']) && $r['status'] !== 'done' ? ['urgent', 'Urgent'] : [['new' => 'warn', 'progress' => 'info', 'done' => 'ok'][$r['status']], SUPPORT_STATUS[$r['status']]];
        $mem = supportMember($r['email']);
        $when = function_exists('opsDate') ? opsDate((int) $r['created'], 'M j, g:i a') : date('M j, g:i a', (int) $r['created']);
        $id = '<input type="hidden" name="id" value="' . $h($r['id']) . '">';
        $o .= '<details class="card item mrow"' . ($r['status'] === 'new' && $shown <= 3 ? ' open' : '') . '><summary><span class="pill ' . $pill[0] . '">' . $h($pill[1]) . '</span><b class="em">' . $h($r['name'] !== '' ? $r['name'] : $r['email']) . '</b><span class="sub">' . $h(SUPPORT_TOPICS[$r['topic']] ?? '') . ' · ' . $h($when) . ($r['assignee'] !== '' ? ' · ' . $h($r['assignee']) : '') . '</span></summary>';
        $o .= '<div style="padding:4px 2px 2px">';
        $o .= '<p class="sub" style="margin:6px 0">' . $h($r['email']) . ' · ' . ($r['source'] === 'form' ? 'Contact form' : 'Added from email') . ' · '
            . ($mem ? '<a href="' . $h($mem[1]) . '">' . $h($mem[0]) . ' → open in Members</a>' : 'Not a member account') . '</p>';
        $o .= '<blockquote style="margin:8px 0 12px;padding:12px 14px;background:var(--page);border-left:4px solid var(--ink);border-radius:10px;white-space:pre-wrap">' . $h($r['message']) . '</blockquote>';
        foreach ($r['log'] as $l) {
            $o .= '<div class="sub" style="margin:4px 0">' . (function_exists('opsDate') ? $h(opsDate((int) $l['t'], 'M j, g:i a')) : '') . ' · ' . ['reply' => '✉️ Reply sent', 'note' => '📝 Note', 'status' => '•'][$l['kind']] . ' ' . ($l['kind'] === 'status' ? $h($l['text']) : '</div><div style="white-space:pre-wrap;margin:0 0 8px;padding:8px 12px;border:1px solid var(--hair);border-radius:10px">' . $h($l['text'])) . '</div>';
        }
        // reply
        $o .= '<form method="post" style="margin-top:12px">' . $csrf . $id . '<input type="hidden" name="do" value="support_reply">'
            . '<label>Reply by email<select class="field" name="tpl">' . (!empty($r['urgent']) ? preg_replace('~<option value="([a-f0-9]{8})">(Crisis[^<]*)~', '<option value="$1" selected>$2', $tplOpts, 1) : $tplOpts) . '</select></label>'
            . '<textarea class="field" name="reply" rows="5" placeholder="Write your reply, or leave this empty to send the ready answer you picked. “Hi,” becomes “Hi ' . $h($r['name'] ?: 'name') . ',” automatically."></textarea>'
            . '<div class="row" style="align-items:center;gap:12px;flex-wrap:wrap"><button class="btn">Send reply</button><label style="display:flex;gap:6px;align-items:center;font-weight:600"><input type="checkbox" name="keep" value="1"> Keep it In progress</label></div></form>';
        // status, assignee, note
        $o .= '<form method="post" class="row" style="margin-top:12px;align-items:flex-end;gap:10px;flex-wrap:wrap">' . $csrf . $id . '<input type="hidden" name="do" value="support_update">'
            . '<label>Status<select class="field" name="status">';
        foreach (SUPPORT_STATUS as $k => $l) $o .= '<option value="' . $k . '"' . ($k === $r['status'] ? ' selected' : '') . '>' . $h($l) . '</option>';
        $o .= '</select></label><label>Who’s on it<input class="field" name="assignee" value="' . $h($r['assignee']) . '" placeholder="Lisa"></label>'
            . '<label style="flex:1;min-width:220px">Private note<input class="field" name="note" placeholder="Only you see this"></label><button class="btn ghost">Save</button></form>';
        $o .= '</div></details>';
    }
    if ($shown === 0) $o .= '<div class="card" style="margin-top:12px"><p>' . ($tab === 'done' ? 'Nothing answered yet.' : 'You’re all caught up. 🎉') . '</p></div>';

    $topics = '';
    foreach (SUPPORT_TOPICS as $k => $l) $topics .= '<option value="' . $k . '">' . $h($l) . '</option>';
    $o .= '<div class="card" id="add" style="margin-top:20px"><div class="k">From the support@ mailbox</div><h3>Add a request that came by email</h3><p class="sub">Paste who wrote and what they said, so every request is tracked in one place.</p>'
        . '<form method="post">' . $csrf . '<input type="hidden" name="do" value="support_add">'
        . '<div class="row" style="gap:10px;flex-wrap:wrap"><label style="flex:1;min-width:180px">Their name<input class="field" name="name"></label><label style="flex:1;min-width:220px">Their email<input class="field" type="email" name="email" required></label><label style="flex:1;min-width:200px">Topic<select class="field" name="topic">' . $topics . '</select></label></div>'
        . '<label>Their message<textarea class="field" name="message" rows="4" required></textarea></label><button class="btn">Add to inbox</button></form></div>';
    return $o;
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
    $err = ''; $done = false; $urgent = false;
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));
        if (($_POST['website'] ?? '') !== '') { $done = true; } // bots fill the hidden field
        elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Please enter an email address we can reply to.';
        elseif (mb_strlen($v['message']) < 5) $err = 'Please tell us a little about what you need.';
        elseif (chirpThrottle('contact', 4) || count(array_filter(glob(supportDir() . '/*.json') ?: [], fn($f) => filemtime($f) > time() - 3600)) > 60) $err = 'Too many messages right now. Please wait a few minutes, or email support@playchirp.com.';
        else {
            $r = supportCreate('form', $v['name'], $v['email'], $v['topic'], $v['message']);
            $urgent = !empty($r['urgent']);
            $base = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com');
            supportMail('support@playchirp.com', ($urgent ? 'URGENT ' : '') . 'New support request: ' . (SUPPORT_TOPICS[$r['topic']] ?? ''), "From: {$r['name']} <{$r['email']}>\n\n{$r['message']}\n\nAnswer it in Chirp Internal: {$base}/admin?view=inbox");
            $done = true;
        }
    }
    $topics = '';
    foreach (SUPPORT_TOPICS as $k => $l) $topics .= '<option value="' . $k . '"' . ($k === $v['topic'] ? ' selected' : '') . '>' . $h($l) . '</option>';
    $crisis = '<div class="crisis"><b>In crisis or not safe right now?</b> Please don’t wait for an email. Call or text <b>988</b>, text <b>HOME</b> to <b>741741</b>, or call <b>911</b>. Chirp is a skills app, not a crisis service.</div>';
    $body = $done
        ? ($urgent ? $crisis : '') . '<div class="ok"><h2>Thanks, we got your message.</h2><p>A real person at Chirp reads every message and will reply by email from support@playchirp.com. If you don’t see it, check your spam folder.</p><p><a class="btn" href="/">Back to Chirp</a></p></div>'
        : $crisis . ($err ? '<p class="bad" role="alert">' . $h($err) . '</p>' : '')
            . '<form method="post" novalidate><label>Your name <span class="opt">(optional)</span><input name="name" maxlength="80" value="' . $h($v['name']) . '" autocomplete="name"></label>'
            . '<label>Your email<input type="email" name="email" required maxlength="200" value="' . $h($v['email']) . '" autocomplete="email"></label>'
            . '<label>What’s it about?<select name="topic">' . $topics . '</select></label>'
            . '<label>How can we help?<textarea name="message" rows="6" required maxlength="5000">' . $h($v['message']) . '</textarea></label>'
            . '<div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'
            . '<p class="small">Please don’t include private health details. We only use your email to reply.</p>'
            . '<button class="btn">Send message</button></form>';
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
