<?php
// Owner hub: Press kit page (playchirp.com/admin?view=press) and the exclusive-article
// requests that come in from playchirp.com/press. Included by admin.php after sign-in.
declare(strict_types=1);
require_once __DIR__ . '/press-lib.php';

/** Handles the owner's edits to a request. Returns a notice, or redirects. */
function hubPressPost(): string {
    $id = (string) ($_POST['id'] ?? '');
    $r = pressLoad($id);
    if (!$r) return 'That request could not be found.';
    $do = (string) ($_POST['do'] ?? '');
    if ($do === 'press_save') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $body = trim(str_replace("\r\n", "\n", (string) ($_POST['body'] ?? '')));
        if ($title !== '' || $body !== '') {
            $r['article'] = ['title' => mb_substr($title, 0, 300), 'dek' => mb_substr(trim((string) ($_POST['dek'] ?? '')), 0, 600), 'body' => mb_substr($body, 0, 40000)];
        }
        $st = (string) ($_POST['status'] ?? 'new');
        $r['status'] = isset(PRESS_STATUSES[$st]) ? $st : 'new';
        $r['owner_notes'] = mb_substr(trim((string) ($_POST['owner_notes'] ?? '')), 0, 4000);
        if ($r['status'] === 'sent' && empty($r['sent'])) $r['sent'] = gmdate('c');
        $r['updated'] = gmdate('c');
        pressSave($r);
        header('Location: /admin?view=press&req=' . $id . '&saved=1', true, 303);
        exit;
    }
    if ($do === 'press_gen') {
        @set_time_limit(300);
        try {
            $r['article'] = pressGenerate($r);
            $r['error'] = '';
            $r['updated'] = gmdate('c');
            pressSave($r);
        } catch (\Throwable $e) {
            error_log('Chirp press draft error: ' . $e->getMessage());
            return 'The draft could not be written just now. Please try again in a minute.';
        }
        header('Location: /admin?view=press&req=' . $id . '&drafted=1', true, 303);
        exit;
    }
    return '';
}

function hubPressDownload(string $id): never {
    $r = pressLoad($id);
    if (!$r || empty($r['article'])) { http_response_code(404); exit('Not found'); }
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($r['outlet'])), '-') ?: 'outlet';
    header_remove('Content-Security-Policy');
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="chirp-article-for-' . substr($slug, 0, 40) . '.txt"');
    echo pressFullText($r);
    exit;
}

function hubPressArticleDownload(string $slug): never {
    foreach (hubContent()['press']['articles'] ?? [] as $a) {
        if ($a['slug'] === $slug) {
            header_remove('Content-Security-Policy');
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="chirp-article-' . $slug . '.txt"');
            echo $a['full'];
            exit;
        }
    }
    http_response_code(404);
    exit('Not found');
}

function hubPressView(string $notice = ''): string {
    $req = (string) ($_GET['req'] ?? '');
    if ($req !== '') return hubPressRequest($req, $notice);

    $p = hubContent()['press'] ?? [];
    $requests = pressList();
    $newCount = count(array_filter($requests, fn($r) => ($r['status'] ?? 'new') === 'new'));
    $tools = '<div class="row"><a class="btn" href="#requests">Requests' . ($newCount ? ' <b class="badge">' . $newCount . ' new</b>' : '') . '</a><a class="btn ghost" href="https://playchirp.com/press" target="_blank" rel="noopener">Public press page ↗</a></div>';
    $o = hubIntro('Press kit', 'Everything you need to share the Chirp story with journalists, bloggers and clinicians: ready-to-run articles, the facts, quotes, pitch emails and every image. Nothing here sends itself; copy or download what you like.', $tools);
    $o .= '<div class="chips"><a class="chip" href="#articles">Articles <b>' . count($p['articles'] ?? []) . '</b></a><a class="chip" href="#library">Media library <b>' . count(hubContent()['media_library'] ?? []) . '</b></a><a class="chip" href="#requests">Exclusive requests <b>' . count($requests) . '</b></a><a class="chip" href="#facts">Facts and boilerplate</a><a class="chip" href="#messages">Key messages and quotes</a><a class="chip" href="#pitches">Pitch emails</a><a class="chip" href="#assets">Logos, photos and media</a></div>';

    // Requests
    $o .= '<h2 id="requests">Exclusive article requests</h2><p class="sub">When someone fills in the form at <a href="https://playchirp.com/press" target="_blank" rel="noopener">playchirp.com/press</a>, a draft written just for them lands here and in your support@playchirp.com inbox. Open one to edit it, then copy it, download it or open an email to them.</p>';
    if (!$requests) {
        $o .= '<div class="card"><p class="sub">No requests yet. Share the link <b>playchirp.com/press</b> and its password with journalists, and requests will appear here.</p>' . hubCopyLine('Link', 'https://playchirp.com/press') . hubCopyLine('Password', 'dbt') . '</div>';
    } else {
        $o .= '<div class="tablewrap"><table><tr><th>Received</th><th>Outlet</th><th>From</th><th>Wants</th><th>Status</th><th></th></tr>';
        foreach ($requests as $r) {
            $when = (new DateTime($r['created']))->setTimezone(new DateTimeZone('America/Los_Angeles'))->format('M j, g:i a');
            $st = $r['status'] ?? 'new';
            $o .= '<tr><td>' . hubH($when) . '</td><td><b>' . hubH($r['outlet']) . '</b></td><td>' . hubH($r['name']) . '</td><td>' . hubH(PRESS_TYPES[$r['type']] ?? $r['type']) . '</td><td><span class="st st-' . hubH($st) . '">' . hubH(PRESS_STATUSES[$st] ?? $st) . '</span></td><td><a class="btn sm" href="/admin?view=press&amp;req=' . hubH($r['id']) . '">Open</a></td></tr>';
        }
        $o .= '</table></div>';
    }

    // Articles
    $o .= '<h2 id="articles">Ready-to-share articles</h2><p class="sub">' . hubH($p['usage'] ?? '') . ' Each one already ends with the About Chirp paragraph and your press contact.</p>';
    $tones = ['lilac', 'sky', 'mint', 'blush'];
    foreach ($p['articles'] ?? [] as $i => $a) {
        $o .= '<article class="card item wide tone-' . $tones[$i % 4] . '"><div class="top"><div><h3>' . hubH($a['title']) . '</h3><p class="sub">' . hubH($a['dek']) . '</p></div><span class="tag">' . hubH($a['audience']) . '</span></div>'
            . hubCopy($a['full'], 'Copy article', 'tall') . '<div class="row"><a class="btn sm ghost" href="/admin?pressart=' . hubH($a['slug']) . '">⬇ Download .txt</a></div></article>';
    }

    if (function_exists('outreachMediaLibrary')) $o .= outreachMediaLibrary();

    // Facts
    $o .= '<h2 id="facts">Facts and boilerplate</h2><div class="cards"><article class="card"><h3>Fact sheet</h3>';
    foreach ($p['facts'] ?? [] as $f) $o .= '<div class="fact"><span class="k">' . hubH($f['k']) . '</span><span>' . hubH($f['v']) . '</span></div>';
    $facts = implode("\n", array_map(fn($f) => $f['k'] . ': ' . $f['v'], $p['facts'] ?? []));
    $o .= hubCopy($facts, 'Copy fact sheet', 'hidden-pre') . '</article><article class="card"><h3>One line</h3>' . hubCopy($p['oneliner'] ?? '', 'Copy')
        . '<h3>Short boilerplate</h3>' . hubCopy($p['boilerplate_short'] ?? '', 'Copy')
        . '<h3>About Chirp (full)</h3>' . hubCopy($p['boilerplate'] ?? '', 'Copy') . '</article>'
        . '<article class="card"><h3>Your bio, short</h3>' . hubCopy($p['bio_short'] ?? '', 'Copy') . '<h3>Your bio, long</h3>' . hubCopy($p['bio_long'] ?? '', 'Copy') . '<h3>Contact line</h3>' . hubCopy($p['contact'] ?? '', 'Copy') . '</article></div>';

    // Messages, quotes, angles
    $o .= '<h2 id="messages">Key messages</h2><div class="cards">';
    foreach ($p['messages'] ?? [] as $m) $o .= '<article class="card item"><h3>' . hubH($m['title']) . '</h3>' . hubCopy($m['text'], 'Copy') . '</article>';
    $o .= '</div><h2>Quotes from you</h2><p class="sub">Written from your own story on the About page. Change any wording you like before you share them.</p><div class="cards">';
    foreach ($p['quotes'] ?? [] as $q) $o .= '<article class="card item">' . hubCopy($q, 'Copy quote') . '</article>';
    $o .= '</div><h2>Story angles</h2><div class="cards">';
    foreach ($p['angles'] ?? [] as $a) $o .= '<article class="card item"><div class="top"><h3>' . hubH($a['title']) . '</h3><span class="tag">' . hubH($a['for']) . '</span></div><p>' . hubH($a['text']) . '</p></article>';
    $o .= '</div>';

    // Pitches
    $o .= '<h2 id="pitches">Pitch emails</h2><p class="sub">Swap the words in [brackets] for their name and details, then send from your own inbox.</p><div class="cards">';
    foreach ($p['pitches'] ?? [] as $pi) $o .= '<article class="card item"><div class="top"><h3>' . hubH($pi['to']) . '</h3></div>' . hubCopyLine('Subject', $pi['subject']) . hubCopy($pi['body'], 'Copy email') . '</article>';
    $o .= '</div>';

    // Assets
    $zip = class_exists('ZipArchive') ? '<div class="row"><a class="btn" href="/admin?zip=press">⬇ Logos and photo</a><a class="btn ghost" href="/admin?zip=images">⬇ All 9 images</a><a class="btn ghost" href="/admin?zip=videos">⬇ All 4 videos</a></div>' : '';
    $o .= '<h2 id="assets">Logos, photos and media</h2><p class="sub">Free for press to use with coverage of Chirp. The square images and Reels with captions are on the <a href="/admin?view=media">Images and videos</a> page.</p>' . $zip . '<div class="media imgs press">';
    foreach ($p['assets'] ?? [] as $as) {
        $o .= '<article class="card item"><a href="' . hubFileUrl($as['file']) . '" target="_blank" rel="noopener" class="pv' . (str_contains($as['file'], 'white') ? ' dark' : '') . '"><img src="' . hubFileUrl($as['file']) . '" alt="' . hubH($as['title']) . '" loading="lazy"></a>'
            . '<div class="top"><div><h3>' . hubH($as['title']) . '</h3><p class="sub">' . hubH($as['note']) . '</p></div><a class="btn sm" href="' . hubFileUrl($as['file'], true) . '">⬇ Download</a></div></article>';
    }
    $o .= '</div><div class="cards" style="margin-top:16px"><article class="card tone-yellow"><h3>Chirp presentation</h3><p>The slide deck about Chirp, ready to share with partners, clinics and journalists.</p><div class="row"><a class="btn sm" href="' . hubH($p['deck'] ?? '') . '" target="_blank" rel="noopener">Open the deck ↗</a></div>' . hubCopyLine('Link', $p['deck'] ?? '') . '</article>'
        . '<article class="card tone-mint"><h3>Public press page</h3><p>Send journalists here for quick facts and to request an interview, images or an exclusive article. Share the password along with the link.</p>' . hubCopyLine('Link', 'https://playchirp.com/press') . hubCopyLine('Password', 'dbt') . '</article></div>';
    return $o;
}

function hubPressRequest(string $id, string $notice): string {
    $r = pressLoad($id);
    if (!$r) return hubIntro('Request not found', 'It may have been removed. <a href="/admin?view=press#requests">Back to the press kit</a>.');
    $a = $r['article'] ?? null;
    $when = (new DateTime($r['created']))->setTimezone(new DateTimeZone('America/Los_Angeles'))->format('l, F j, Y \a\t g:i a');
    $o = '<p><a href="/admin?view=press#requests">← All requests</a></p>' . hubIntro(hubH($r['outlet']), hubH(PRESS_TYPES[$r['type']] ?? $r['type']) . ' · received ' . hubH($when) . ' Pacific');
    if (($_GET['saved'] ?? '') === '1') $o .= '<p class="ok-note">Saved.</p>';
    if (($_GET['drafted'] ?? '') === '1') $o .= '<p class="ok-note">A fresh draft is ready below.</p>';
    if ($notice) $o .= '<div class="err">' . hubH($notice) . '</div>';
    if (!empty($r['error']) && !$a) $o .= '<div class="err">' . hubH($r['error']) . '</div>';

    $o .= '<div class="cards"><article class="card"><h3>Who asked</h3>'
        . hubCopyLine('Name', $r['name']) . hubCopyLine('Email', $r['email'])
        . ($r['url'] ? '<div class="line"><span class="k">Website</span><a class="val" href="' . hubH($r['url']) . '" target="_blank" rel="noopener noreferrer">' . hubH($r['url']) . '</a></div>' : '')
        . '<div class="line"><span class="k">Role</span><span class="val">' . hubH($r['role']) . '</span></div>'
        . '<div class="line"><span class="k">Deadline</span><span class="val">' . hubH($r['deadline'] ?: 'Not given') . '</span></div></article>'
        . '<article class="card"><h3>What they want</h3><p><b>Audience:</b> ' . hubH($r['audience'] ?: 'Not given') . '</p><p><b>Topic:</b> ' . nl2br(hubH($r['topic'] ?: 'Not given')) . '</p>'
        . ($r['type'] === 'article' ? '<p><b>Length:</b> ' . hubH(PRESS_LENGTHS[$r['length']] ?? '') . '</p>' : '')
        . ($r['notes'] ? '<p><b>Notes:</b> ' . nl2br(hubH($r['notes'])) . '</p>' : '') . '</article></div>';

    $csrf = hubH($_SESSION['csrf'] ?? '');
    $full = pressFullText($r);
    $mailSubject = $a ? 'Your exclusive Chirp article: ' . $a['title'] : 'Chirp: your request';
    $mailBody = 'Hi ' . preg_split('/\s+/', $r['name'])[0] . ",\n\nThank you so much for your interest in Chirp. " . ($a ? "Here's the article written exclusively for " . $r['outlet'] . ". It hasn't been published anywhere else, and you're welcome to edit it to fit your style.\n\n" . $full : "\n") . "\n\nWarmly,\nLisa Davis\nFounder, Chirp · playchirp.com";
    $mailto = 'mailto:' . rawurlencode($r['email']) . '?subject=' . rawurlencode($mailSubject) . '&body=' . rawurlencode($mailBody);

    $o .= '<h2>' . ($a ? 'The article' : 'Your reply') . '</h2>';
    if ($a) {
        $o .= '<div class="row" style="margin-bottom:12px">' . '<a class="btn" href="' . hubH($mailto) . '">✉️ Open an email to ' . hubH(preg_split('/\s+/', $r['name'])[0]) . '</a>'
            . '<button type="button" class="btn ghost" data-copy="fulltext">Copy whole article</button><a class="btn ghost" href="/admin?pressdl=' . hubH($id) . '">⬇ Download .txt</a></div>'
            . '<p class="sub">The email opens in your own mail app with the article in it, so you can read it once more before you press Send. If your mail app cuts off long emails, use Copy and paste it in.</p>'
            . '<pre id="fulltext" hidden>' . hubH($full) . '</pre>';
    } else {
        $o .= '<div class="row" style="margin-bottom:12px"><a class="btn" href="' . hubH($mailto) . '">✉️ Open an email to ' . hubH(preg_split('/\s+/', $r['name'])[0]) . '</a></div>';
    }

    $o .= '<form method="post" class="card editor" action="/admin?view=press&amp;req=' . hubH($id) . '"><input type="hidden" name="csrf" value="' . $csrf . '"><input type="hidden" name="id" value="' . hubH($id) . '"><input type="hidden" name="do" value="press_save">';
    if ($a || $r['type'] === 'article') {
        $o .= '<label><b>Headline</b><input class="field" name="title" value="' . hubH($a['title'] ?? '') . '"></label>'
            . '<label><b>Subheading</b><textarea class="field" name="dek" rows="2">' . hubH($a['dek'] ?? '') . '</textarea></label>'
            . '<label><b>Article</b> <span class="sub">(the About Chirp paragraph and your contact line are added at the end automatically)</span><textarea class="field article" name="body" rows="28">' . hubH($a['body'] ?? '') . '</textarea></label>';
    }
    $o .= '<div class="two"><label><b>Status</b><select class="field" name="status">';
    foreach (PRESS_STATUSES as $k => $l) $o .= '<option value="' . $k . '"' . (($r['status'] ?? 'new') === $k ? ' selected' : '') . '>' . $l . '</option>';
    $o .= '</select></label><label><b>Private notes</b><input class="field" name="owner_notes" value="' . hubH($r['owner_notes'] ?? '') . '" placeholder="Only you see these"></label></div>'
        . '<div class="row"><button class="btn">Save changes</button></div></form>';
    if ($r['type'] === 'article' || $a) {
        $o .= '<form method="post" class="regen" action="/admin?view=press&amp;req=' . hubH($id) . '"><input type="hidden" name="csrf" value="' . $csrf . '"><input type="hidden" name="id" value="' . hubH($id) . '"><input type="hidden" name="do" value="press_gen">'
            . '<button class="btn ghost">' . ($a ? '↻ Write a fresh draft instead' : 'Write a draft') . '</button><span class="sub">' . ($a ? 'Replaces the article above with a new version. Takes about a minute.' : 'Takes about a minute.') . '</span></form>';
    }
    return $o;
}

function hubPressCss(): string {
    return '.badge{background:var(--ink);color:#fff;border-radius:999px;padding:1px 8px;font-size:12px;margin-left:4px}
.fact{display:grid;grid-template-columns:130px 1fr;gap:8px;padding:7px 0;border-bottom:1px solid var(--hair);font-size:14.5px}.fact .k{font-size:11px}
.copy.hidden-pre pre{display:none}
.st{border-radius:999px;padding:2px 10px;font-size:12.5px;font-weight:800;background:var(--field)}.st-new{background:var(--yellow)}.st-editing{background:var(--p-sky)}.st-sent{background:var(--p-mint);color:var(--green-ink)}.st-declined{color:var(--soft)}
.media.press img{object-fit:contain;background:var(--field);padding:10px}.media.press .pv.dark img{background:var(--ink)}
.ok-note{background:var(--p-mint);padding:10px 14px;border-radius:12px;font-weight:700}
.editor textarea.article{min-height:520px;font:15.5px/1.6 Figtree,system-ui,sans-serif}.editor label{display:block}
.two{display:grid;gap:0 14px;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr))}
.regen{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:12px}.regen .sub{margin:0}
select.field{appearance:auto}';
}
