<?php
// Chirp Internal: Health plan outreach (admin.php?view=payers).
// Leads come from payers-content.php; what the owner changes (edited drafts, stages, notes, her own leads)
// is saved in chirp-data/payers.json above public_html. Exporting drafts downloads .eml files and moves
// those leads to Conversations. Nothing on this page ever sends email.
declare(strict_types=1);

const PAYER_STAGES = [
    'draft'    => ['To send', '#fff8dc'],
    'sent'     => ['Sent', '#e8f1ff'],
    'replied'  => ['Replied', '#f1eaff'],
    'meeting'  => ['Meeting set', '#e6f7ee'],
    'proposal' => ['Proposal out', '#e6f7ee'],
    'signed'   => ['Signed', '#c9f0da'],
    'notnow'   => ['Not now', '#f1f0ec'],
];
const PAYER_GUIDE_URL = 'https://claude.ai/artifact/WJP9GkDYnMJ4eco6pcq5Rh';

function payersFile(): string { return chirpDataDir() . '/payers.json'; }

function payersState(): array {
    $f = payersFile();
    $s = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
    return $s + ['leads' => [], 'custom' => []];
}

function payersSave(array $s): void {
    file_put_contents(payersFile(), json_encode($s, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    @chmod(payersFile(), 0600);
}

/** All leads, seed + owner-added, with the owner's saved changes applied. */
function payersAll(?array $state = null): array {
    $state ??= payersState();
    $seed = (@include __DIR__ . '/payers-content.php') ?: [];
    $out = [];
    foreach (array_merge($seed, array_values($state['custom'])) as $l) {
        $st = $state['leads'][$l['id']] ?? [];
        $l = array_merge(['program' => '', 'segment' => '', 'fit' => '', 'name' => '', 'title' => '', 'email_src' => '', 'confidence' => '', 'check' => '', 'why' => '', 'sources' => [], 'subject' => '', 'body' => ''], $l);
        foreach (['email', 'name', 'subject', 'body'] as $k) if (isset($st[$k])) $l[$k] = $st[$k];
        $l['stage'] = $st['stage'] ?? 'draft';
        $l['log'] = $st['log'] ?? [];
        $l['next'] = $st['next'] ?? '';
        $l['next_date'] = $st['next_date'] ?? '';
        $l['exported'] = $st['exported'] ?? '';
        $l['custom'] = isset($state['custom'][$l['id']]);
        $out[$l['id']] = $l;
    }
    return $out;
}

function payersToday(): string { return (new DateTime('now', new DateTimeZone('America/Los_Angeles')))->format('Y-m-d'); }

function payersPost(): string {
    $do = (string) ($_POST['do'] ?? '');
    $id = preg_replace('/[^a-z0-9-]/', '', (string) ($_POST['id'] ?? ''));
    $s = payersState();
    $all = payersAll($s);
    $t = fn($k, $max = 20000) => mb_substr(trim(str_replace("\r", '', (string) ($_POST[$k] ?? ''))), 0, $max);
    if ($do === 'payer_add') {
        $org = $t('org', 200); $email = $t('email', 200);
        if ($org === '') return 'Add the organization’s name.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'That email address doesn’t look right.';
        $nid = 'my-' . substr(preg_replace('/[^a-z0-9]+/', '-', strtolower($org)), 0, 30) . '-' . substr(bin2hex(random_bytes(3)), 0, 4);
        $s['custom'][$nid] = ['id' => $nid, 'org' => $org, 'program' => $t('program', 300), 'segment' => $t('segment', 80) ?: 'My lead', 'name' => $t('name', 200), 'title' => $t('title', 200), 'email' => $email,
            'why' => $t('why', 4000), 'check' => 'Added by you on ' . payersToday() . '.', 'subject' => $t('subject', 300), 'body' => $t('body')];
        $stage = $t('stage', 20);
        $s['leads'][$nid] = ['stage' => isset(PAYER_STAGES[$stage]) ? $stage : 'draft'];
        payersSave($s);
        return 'Added ' . $org . '.';
    }
    if (!isset($all[$id])) return 'That lead wasn’t found. Refresh the page and try again.';
    $cur = $s['leads'][$id] ?? [];
    switch ($do) {
        case 'payer_save':
            $email = $t('email', 200);
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return 'That email address doesn’t look right.';
            $cur['email'] = $email; $cur['name'] = $t('name', 200); $cur['subject'] = $t('subject', 300); $cur['body'] = $t('body');
            $msg = 'Draft saved.';
            break;
        case 'payer_drafted':
            $cur['stage'] = 'sent';
            $cur['exported'] = payersToday();
            $cur['log'][] = ['d' => payersToday(), 'n' => 'Drafted in my email and moved to Conversations.'];
            $msg = 'Moved to Conversations. Mark it Replied when you hear back.';
            break;
        case 'payer_track':
            $stage = $t('stage', 20);
            if (isset(PAYER_STAGES[$stage]) && $stage !== ($cur['stage'] ?? 'draft')) {
                $cur['log'][] = ['d' => payersToday(), 'n' => 'Stage: ' . PAYER_STAGES[$stage][0]];
                $cur['stage'] = $stage;
            }
            $note = $t('note', 4000);
            if ($note !== '') $cur['log'][] = ['d' => payersToday(), 'n' => $note];
            $cur['next'] = $t('next', 400);
            $nd = $t('next_date', 10);
            $cur['next_date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $nd) ? $nd : '';
            $msg = 'Saved.';
            break;
        case 'payer_restore':
            $cur['stage'] = 'draft';
            $cur['exported'] = '';
            $msg = 'Moved back to Drafts to send.';
            break;
        case 'payer_remove':
            if (!$all[$id]['custom']) return 'Only leads you added can be deleted. Use “Not now” for the others.';
            unset($s['custom'][$id], $cur);
            unset($s['leads'][$id]);
            payersSave($s);
            return 'Deleted.';
        default:
            return 'Unknown action.';
    }
    $s['leads'][$id] = $cur;
    payersSave($s);
    return $msg;
}

/** RFC 2047 header word for non-ASCII subjects and names. */
function payersHeader(string $v): string {
    if (!preg_match('/[^\x20-\x7e]/', $v)) return $v;
    $parts = []; $cur = '';
    foreach (mb_str_split($v) as $ch) { if (strlen($cur . $ch) > 42) { $parts[] = $cur; $cur = ''; } $cur .= $ch; }
    if ($cur !== '') $parts[] = $cur;
    return implode("\r\n ", array_map(fn($p) => '=?UTF-8?B?' . base64_encode($p) . '?=', $parts));
}

function payersHtmlBody(string $text): string {
    $e = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $e = preg_replace('#https?://[^\s<]+[^\s<.,;:!?)]#', '<a href="$0">$0</a>', $e);
    $paras = preg_split("/\n{2,}/", $e);
    return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#14121f">' . implode('', array_map(fn($p) => '<p style="margin:0 0 14px">' . nl2br($p) . '</p>', $paras)) . '</div>';
}

/** One unsent draft message (.eml). X-Unsent opens it as an editable draft in Outlook; no From, so the mail app uses the owner’s own account. */
function payersEml(array $l): string {
    $to = $l['email'];
    if ($l['name'] !== '' && !str_contains($l['name'], 'team') && !str_contains($l['name'], 'Commission') && !str_contains($l['name'], 'Services')) $to = payersHeader($l['name']) . ' <' . $l['email'] . '>';
    $b = 'chirp-' . bin2hex(random_bytes(8));
    $text = str_replace("\n", "\r\n", $l['body']);
    return "To: $to\r\nSubject: " . payersHeader($l['subject']) . "\r\nX-Unsent: 1\r\nMIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$b\"\r\n\r\n"
        . "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text)) . "\r\n"
        . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode(payersHtmlBody($l['body']))) . "\r\n--$b--\r\n";
}

/** Downloads the chosen drafts (one .eml, or a zip of them) and moves those leads to Conversations. */
function payersExport(array $ids): string {
    $s = payersState();
    $all = payersAll($s);
    $pick = [];
    foreach ($ids as $id) if (isset($all[$id]) && $all[$id]['stage'] === 'draft') $pick[] = $all[$id];
    if (!$pick) return 'Tick at least one draft to export.';
    foreach ($pick as $l) if ($l['email'] === '' || $l['subject'] === '') return 'Add an email address and subject to “' . $l['org'] . '” first.';
    if (count($pick) > 1 && !class_exists('ZipArchive')) return 'Your server can’t make zip files, so export one draft at a time.';
    $day = payersToday();
    foreach ($pick as $l) {
        $cur = $s['leads'][$l['id']] ?? [];
        $cur['stage'] = 'sent';
        $cur['exported'] = $day;
        $cur['log'][] = ['d' => $day, 'n' => 'Exported as an email draft.'];
        $s['leads'][$l['id']] = $cur;
    }
    payersSave($s);
    $slug = fn($l) => 'chirp-' . trim(substr(preg_replace('/[^a-z0-9]+/', '-', strtolower($l['org'] . ' ' . $l['id'])), 0, 60), '-') . '.eml';
    header('Cache-Control: no-store');
    if (count($pick) === 1) {
        header('Content-Type: message/rfc822');
        header('Content-Disposition: attachment; filename="' . $slug($pick[0]) . '"');
        echo payersEml($pick[0]);
        exit;
    }
    $tmp = tempnam(sys_get_temp_dir(), 'eml');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    foreach ($pick as $l) $zip->addFromString($slug($l), payersEml($l));
    $zip->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="chirp-email-drafts-' . $day . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}

function payersCsv(): never {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="chirp-health-plan-outreach-' . payersToday() . '.csv"');
    $o = fopen('php://output', 'w');
    fputcsv($o, ['organization', 'program', 'contact', 'email', 'stage', 'exported', 'next step', 'next date', 'history']);
    foreach (payersAll() as $l) fputcsv($o, [$l['org'], $l['program'], $l['name'], $l['email'], PAYER_STAGES[$l['stage']][0] ?? $l['stage'], $l['exported'], $l['next'], $l['next_date'], implode(' | ', array_map(fn($e) => $e['d'] . ': ' . $e['n'], $l['log']))]);
    exit;
}

function payersGmailUrl(array $l): string {
    return 'https://mail.google.com/mail/?view=cm&fs=1&to=' . rawurlencode($l['email']) . '&su=' . rawurlencode($l['subject']) . '&body=' . rawurlencode($l['body']);
}

function payersView(string $notice, string $csrf): string {
    $tab = (string) ($_GET['tab'] ?? 'drafts');
    if (!in_array($tab, ['drafts', 'talks', 'add', 'guide'], true)) $tab = 'drafts';
    $all = payersAll();
    $drafts = array_filter($all, fn($l) => $l['stage'] === 'draft');
    $talks = array_filter($all, fn($l) => $l['stage'] !== 'draft');
    $hid = fn($do, $id = '') => '<input type="hidden" name="csrf" value="' . hubH($csrf) . '"><input type="hidden" name="do" value="' . $do . '">' . ($id !== '' ? '<input type="hidden" name="id" value="' . hubH($id) . '">' : '');
    $o = hubIntro('Health plan outreach', 'Leads for health plans, plan-funded programs and counties, each with a checked contact, the reason it’s a good fit, and an email draft that links to <a href="/health-plans/" target="_blank" rel="noopener">playchirp.com/health-plans</a>. Nothing here sends email. You export drafts, edit them and send them yourself.', '<a class="btn ghost sm" href="/admin?view=payers&amp;csv=1">⬇ Spreadsheet (CSV)</a>');
    $o .= '<p class="pnote">These leads now live in <a href="/admin?view=outreach&amp;program=plans">Leads and outreach</a>, together with everyone else. This page stays for the pricing and talking points.</p>';
    if ($notice !== '') $o .= '<p class="pnote">' . hubH($notice) . '</p>';
    $tabs = ['drafts' => 'Drafts to send <b>' . count($drafts) . '</b>', 'talks' => 'Conversations <b>' . count($talks) . '</b>', 'add' => 'Add a lead', 'guide' => 'Pricing and talking points'];
    $o .= '<nav class="ptabs">';
    foreach ($tabs as $k => $l) $o .= '<a class="' . ($k === $tab ? 'on' : '') . '" href="/admin?view=payers&amp;tab=' . $k . '">' . $l . '</a>';
    $o .= '</nav>';

    if ($tab === 'drafts') {
        if (!$drafts) return $o . '<div class="card"><p>No drafts waiting. Every lead is in <a href="/admin?view=payers&amp;tab=talks">Conversations</a>. Ask Claude for more leads, or add your own.</p></div>';
        $o .= '<div class="steps"><b>How to use these drafts</b><ul><li>Read the research on each lead, then tidy the draft right here and tap Save.</li><li>Tick the drafts you want, then tap Export. You get one .eml file per email (in a zip if you pick more than one), and those leads move to Conversations.</li><li>Outlook opens an .eml file as a draft ready to edit. In Apple Mail, open it and choose Message › Send Again. Gmail can’t import files, so use “Open in Gmail” on the lead instead, then tap “I drafted it”.</li></ul></div>';
        $o .= '<form method="post" id="pexport" class="pbar">' . $hid('payer_export') . '<label class="pall"><input type="checkbox" data-pall> Select all</label><span class="sub" data-pcount>0 selected</span><button class="btn" type="submit">⬇ Export selected as email drafts</button></form>';
        foreach ($drafts as $l) $o .= payersLeadCard($l, $hid);
        return $o . payersScript();
    }
    if ($tab === 'talks') {
        if (!$talks) return $o . '<div class="card"><p>No conversations yet. When you export a draft or mark it drafted, it moves here so you can track replies, meetings and next steps.</p></div>';
        uasort($talks, fn($a, $b) => strcmp(($a['next_date'] ?: '9999') . $a['org'], ($b['next_date'] ?: '9999') . $b['org']));
        $o .= '<div class="pstages">';
        foreach (PAYER_STAGES as $k => [$lab, $bg]) if ($k !== 'draft') $o .= '<span style="background:' . $bg . '">' . hubH($lab) . ' <b>' . count(array_filter($talks, fn($l) => $l['stage'] === $k)) . '</b></span>';
        $o .= '</div>';
        foreach ($talks as $l) {
            [$lab, $bg] = PAYER_STAGES[$l['stage']] ?? ['?', '#eee'];
            $due = $l['next_date'] !== '' && $l['next_date'] <= payersToday();
            $o .= '<article class="card pt"><div class="top"><div><span class="pstage" style="background:' . $bg . '">' . hubH($lab) . '</span><h3>' . hubH($l['org']) . '</h3><p class="sub">' . hubH($l['program']) . '</p></div>'
                . '<div class="pwho"><b>' . hubH($l['name']) . '</b><a href="mailto:' . hubH($l['email']) . '">' . hubH($l['email']) . '</a></div></div>';
            if ($l['next'] !== '' || $l['next_date'] !== '') $o .= '<p class="pnext' . ($due ? ' due' : '') . '"><b>Next:</b> ' . hubH($l['next'] ?: 'Follow up') . ($l['next_date'] ? ' · ' . hubH($l['next_date']) . ($due ? ' (due)' : '') : '') . '</p>';
            if ($l['log']) {
                $o .= '<ul class="plog">';
                foreach (array_reverse($l['log']) as $e) $o .= '<li><time>' . hubH($e['d']) . '</time> ' . hubH($e['n']) . '</li>';
                $o .= '</ul>';
            }
            $o .= '<details><summary>Update this conversation</summary><form method="post" class="pform">' . $hid('payer_track', $l['id'])
                . '<label>Stage<select class="field" name="stage">';
            foreach (PAYER_STAGES as $k => [$sl]) if ($k !== 'draft') $o .= '<option value="' . $k . '"' . ($k === $l['stage'] ? ' selected' : '') . '>' . hubH($sl) . '</option>';
            $o .= '</select></label><label>What happened <span class="sub">(added to the history with today’s date)</span><textarea class="field" name="note" rows="3" placeholder="e.g. Vincent forwarded it to the program team; call booked for Jan 12"></textarea></label>'
                . '<div class="p2"><label>Next step<input class="field" name="next" value="' . hubH($l['next']) . '" placeholder="e.g. Send pricing for 5,000 members"></label><label>By<input class="field" type="date" name="next_date" value="' . hubH($l['next_date']) . '"></label></div>'
                . '<div class="row"><button class="btn sm">Save</button></div></form>'
                . '<div class="row" style="margin-top:8px"><form method="post">' . $hid('payer_restore', $l['id']) . '<button class="btn ghost sm">Move back to Drafts</button></form>'
                . ($l['custom'] ? '<form method="post">' . $hid('payer_remove', $l['id']) . '<button class="btn ghost sm">Delete this lead</button></form>' : '') . '</div>'
                . '<details class="pmore"><summary>Research and the email you sent</summary>' . payersResearch($l) . '<pre class="pmail">' . hubH("To: {$l['email']}\nSubject: {$l['subject']}\n\n{$l['body']}") . '</pre></details></details></article>';
        }
        return $o;
    }
    if ($tab === 'add') {
        $o .= '<form method="post" class="card pform">' . $hid('payer_add') . '<h2>Add a lead you found</h2><p class="sub">For a contact you met or were introduced to. It joins Drafts to send, or Conversations if you’ve already been talking.</p>'
            . '<div class="p2"><label>Organization<input class="field" name="org" required></label><label>Program or team<input class="field" name="program"></label></div>'
            . '<div class="p2"><label>Contact name<input class="field" name="name"></label><label>Their title<input class="field" name="title"></label></div>'
            . '<div class="p2"><label>Email<input class="field" type="email" name="email"></label><label>Stage<select class="field" name="stage"><option value="draft">To send</option><option value="sent">Sent</option><option value="replied">Replied</option><option value="meeting">Meeting set</option></select></label></div>'
            . '<label>Why it’s a good fit<textarea class="field" name="why" rows="3"></textarea></label>'
            . '<label>Email subject<input class="field" name="subject"></label><label>Email draft<textarea class="field" name="body" rows="8">Hi ,' . "\n\n\n\nA short overview with sources:\nhttps://playchirp.com/health-plans/\n\nThank you,\nLisa Davis\nCreator of Chirp\npartners@playchirp.com" . '</textarea></label>'
            . '<div class="row"><button class="btn">Add lead</button></div></form>';
        return $o;
    }
    // Pricing and talking points
    $o .= '<div class="cards pguide">'
        . '<div class="card tone-yellow"><span class="k">How plans offer Chirp</span><h3>A free member benefit</h3><p>The plan pays for Chirp from its wellness or member budget, the way Kaiser offers Calm and Headspace Care (formerly Ginger). Members join with a code and never see a bill. No insurance claims, billing codes or member data are involved.</p></div>'
        . '<div class="card tone-mint"><span class="k">Proposed price</span><h3>$5.50 per member a month</h3><p>For the members a plan gives access to: roughly midway between estimated business prices for Calm (about $3) and Ginger (about $8). Suggested ladder: $5.50 up to 5,000 members, $4.50 up to 25,000, custom above that. Yearly billing gets two months free. Co-branded Chirp+ adds the one-time $500 setup.</p></div>'
        . '<div class="card tone-sky"><span class="k">Why it doesn’t overlap</span><h3>Specialized, not another meditation app</h3><p>Calm is meditation and sleep. Ginger is coaching and therapy. Chirp teaches the specific DBT skills for intense emotions, urges and conflict, for ages 13 and up, at any hour.</p></div>'
        . '<div class="card tone-blush"><span class="k">Be upfront</span><h3>No trial yet, no partners yet</h3><p>Say Chirp hasn’t been tested in a trial and that a plan would be among the first partners. Avoid “treats”, “therapy” and “clinically proven”. Say “skills practice” and “built on DBT research”.</p></div>'
        . '</div><div class="card" style="margin-top:16px"><h2>The full guide</h2><p>Who buys Chirp and from which budget, how each version is priced, how the $5.50 was set (with sources), and answers to hard questions.</p><div class="row"><a class="btn" href="' . hubH(PAYER_GUIDE_URL) . '" target="_blank" rel="noopener">Open the guide ↗</a><a class="btn ghost" href="/health-plans/" target="_blank" rel="noopener">Open the health plan page ↗</a></div></div>';
    return $o;
}

function payersResearch(array $l): string {
    $src = '';
    foreach ($l['sources'] as [$t, $u]) $src .= '<li><a href="' . hubH($u) . '" target="_blank" rel="noopener">' . hubH($t) . '</a></li>';
    return '<div class="pres"><p><b>Why this lead.</b> ' . hubH($l['why']) . '</p>'
        . '<p><b>Contact check.</b> ' . hubH($l['check']) . ($l['email_src'] ? ' <a href="' . hubH($l['email_src']) . '" target="_blank" rel="noopener">Where the email is published ↗</a>' : '') . '</p>'
        . ($l['fit'] ? '<p><b>Best fit.</b> ' . hubH($l['fit']) . '</p>' : '')
        . ($src ? '<p><b>Sources</b></p><ul>' . $src . '</ul>' : '') . '</div>';
}

function payersLeadCard(array $l, callable $hid): string {
    $conf = ['High' => '#c9f0da', 'Medium' => '#fff1c2', 'Low' => '#ffe0e6'][$l['confidence']] ?? '#eee';
    return '<article class="card plead"><div class="top"><label class="ppick"><input type="checkbox" name="ids[]" value="' . hubH($l['id']) . '" form="pexport" data-pick><span><span class="tag">' . hubH($l['segment']) . '</span>'
        . ($l['confidence'] ? ' <span class="tag" style="background:' . $conf . '">Contact confidence: ' . hubH($l['confidence']) . '</span>' : '') . '<h3>' . hubH($l['org']) . '</h3><span class="sub">' . hubH($l['program']) . '</span></span></label>'
        . '<div class="pwho"><b>' . hubH($l['name']) . '</b><small>' . hubH($l['title']) . '</small><span>' . hubH($l['email']) . '</span></div></div>'
        . '<details><summary>Research: why this lead and how the contact was checked</summary>' . payersResearch($l) . '</details>'
        . '<form method="post" class="pform">' . $hid('payer_save', $l['id'])
        . '<div class="p2"><label>To (name)<input class="field" name="name" value="' . hubH($l['name']) . '"></label><label>To (email)<input class="field" type="email" name="email" value="' . hubH($l['email']) . '"></label></div>'
        . '<label>Subject<input class="field" name="subject" value="' . hubH($l['subject']) . '"></label>'
        . '<label>Email<textarea class="field" name="body" rows="9">' . hubH($l['body']) . '</textarea></label>'
        . '<div class="row"><button class="btn sm ghost">Save changes</button><a class="btn sm ghost" href="' . hubH(payersGmailUrl($l)) . '" target="_blank" rel="noopener">Open in Gmail ↗</a></div></form>'
        . '<form method="post" class="row">' . $hid('payer_drafted', $l['id']) . '<button class="btn sm ghost">I drafted it, move to Conversations</button></form></article>';
}

function payersScript(): string {
    $n = $GLOBALS['cspNonce'] ?? '';
    return '<script nonce="' . hubH($n) . '">(function(){var f=document.getElementById("pexport");if(!f)return;var c=document.querySelector("[data-pcount]"),a=document.querySelector("[data-pall]");
function picks(){return document.querySelectorAll("[data-pick]")}
function upd(){var n=0;picks().forEach(function(x){if(x.checked)n++});c.textContent=n+" selected"}
document.addEventListener("change",function(e){if(e.target.matches("[data-pick]"))upd();if(e.target===a){picks().forEach(function(x){x.checked=a.checked});upd()}});
f.addEventListener("submit",function(e){var n=0;picks().forEach(function(x){if(x.checked)n++});if(!n){e.preventDefault();c.textContent="Tick at least one draft first";return}setTimeout(function(){location.href="/admin?view=payers&tab=talks&exported="+n},2500)});})();</script>';
}

function payersCss(): string {
    return '.ptabs{display:flex;gap:6px;flex-wrap:wrap;margin:16px 0}.ptabs a{padding:8px 14px;border-radius:999px;background:#fff;border:1px solid var(--hair);text-decoration:none;color:var(--ink);font-weight:700;font-size:14px}.ptabs a b{color:var(--purple)}.ptabs a.on{background:var(--ink);color:#fff;border-color:var(--ink)}.ptabs a.on b{color:var(--yellow)}
.pnote{background:var(--p-mint);border-radius:12px;padding:10px 14px;font-weight:700;margin:12px 0}
.pbar{position:sticky;top:0;z-index:3;display:flex;gap:12px;align-items:center;flex-wrap:wrap;background:var(--page);padding:10px 0;margin:12px 0}.pall{font-weight:700;display:flex;gap:6px;align-items:center}
.plead,.pt{margin-bottom:14px}.plead h3,.pt h3{margin-top:6px}.ppick{display:flex;gap:12px;align-items:flex-start;cursor:pointer;flex:1;min-width:260px}.ppick input{width:22px;height:22px;margin-top:4px;flex:none}
.pwho{display:flex;flex-direction:column;align-items:flex-end;text-align:right;font-size:14px;gap:1px}.pwho small{color:var(--soft)}
details summary{cursor:pointer;font-weight:800;color:var(--purple-deep)}.pres{font-size:14.5px;background:var(--field);border-radius:12px;padding:10px 14px;margin-top:8px}.pres p{margin:0 0 8px}.pres ul{margin:0;padding-left:18px}
.pform label{display:block;font-weight:700;font-size:14px}.pform .field{margin:4px 0 10px}.pform textarea.field{font:15px/1.5 Figtree,system-ui,sans-serif}.p2{display:grid;grid-template-columns:1fr 1fr;gap:0 12px}
.pstages{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 14px}.pstages span,.pstage{display:inline-block;padding:4px 11px;border-radius:999px;font-size:13px;font-weight:700}
.pnext{margin:0;background:var(--p-sky);border-radius:10px;padding:8px 12px}.pnext.due{background:#ffeaf1;border:2px solid var(--coral-ink)}
.plog{margin:0;padding-left:0;list-style:none;font-size:14px}.plog li{padding:4px 0;border-bottom:1px solid var(--hair)}.plog time{font-weight:800;color:var(--soft);margin-right:6px}
.pmail{white-space:pre-wrap;font:14px/1.5 Figtree,system-ui,sans-serif;background:var(--field);border:1px solid var(--hair);border-radius:12px;padding:12px;margin-top:8px}.pmore{margin-top:10px}
.pguide .k{display:block}.pguide p{font-size:15px}
@media (max-width:860px){.p2{grid-template-columns:1fr}.pwho{align-items:flex-start;text-align:left}}';
}
