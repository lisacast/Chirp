<?php
// Chirp Internal: Snippets and podcast clips, plus the Community Ambassador kit.
// Included by admin.php after sign-in. Text lives in scripts/outreach_content.py.
declare(strict_types=1);

const OUTREACH_AUDIO_EXT = ['mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'wav' => 'audio/wav', 'aac' => 'audio/aac'];

/** The owner's recording for one clip, if uploaded: hub-files/audio-<slug>.<ext>. */
function outreachAudioFile(string $slug): ?string {
    foreach (array_keys(OUTREACH_AUDIO_EXT) as $ext) {
        $name = 'audio-' . $slug . '.' . $ext;
        if (is_file(hubDir() . '/' . $name)) return $name;
    }
    return null;
}

/** Saves or removes the owner's recording for a clip. Returns a notice. */
function outreachAudioPost(): string {
    $slug = (string) ($_POST['slug'] ?? '');
    $clip = null;
    foreach (hubContent()['audio'] ?? [] as $a) if ($a['slug'] === $slug) $clip = $a;
    if (!$clip) return 'That clip wasn’t found. Please refresh the page and try again.';
    if (($_POST['do'] ?? '') === 'audio_remove') {
        foreach (array_keys(OUTREACH_AUDIO_EXT) as $ext) @unlink(hubDir() . '/audio-' . $slug . '.' . $ext);
        return 'Removed the recording for “' . $clip['title'] . '”.';
    }
    $f = $_FILES['audio'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return 'Choose an audio file first.';
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return 'That file is too big for the server. Try saving it as an MP3, which is much smaller.';
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return 'The upload didn’t finish. Please try again.';
    $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
    if (!isset(OUTREACH_AUDIO_EXT[$ext])) return 'Please upload an MP3, M4A, WAV or AAC file. Phone voice memos are usually M4A, which works.';
    if ($f['size'] > 80 * 1024 * 1024) return 'That file is over 80 MB. Try saving it as an MP3.';
    foreach (array_keys(OUTREACH_AUDIO_EXT) as $e) @unlink(hubDir() . '/audio-' . $slug . '.' . $e);
    if (!move_uploaded_file($f['tmp_name'], hubDir() . '/audio-' . $slug . '.' . $ext)) return 'The server couldn’t save that file. Please try again.';
    return 'Saved your recording for “' . $clip['title'] . '”. You can play and download it below.';
}

function outreachSlug(string $s): string { return strtolower(trim(preg_replace('/\W+/', '-', $s), '-')); }

function outreachSnippetsView(string $notice, string $csrf): string {
    $c = hubContent();
    $o = hubIntro('Snippets and podcast clips', 'Short replies to paste into comments, groups and DMs, plus scripts for audio clips you can record and offer to podcasts.', hubSearch('Search snippets'));
    if ($notice !== '') $o .= '<div class="notice" role="status">' . hubH($notice) . '</div>';
    $groups = [];
    foreach ($c['snippets'] ?? [] as $s) $groups[$s['group']][] = $s;
    $o .= '<div class="chips">';
    foreach ($groups as $g => $items) $o .= '<a class="chip" href="#' . outreachSlug($g) . '">' . hubH($g) . ' <b>' . count($items) . '</b></a>';
    $o .= '<a class="chip" href="#podcast-clips">Podcast clips <b>' . count($c['audio'] ?? []) . '</b></a></div>';
    $tones = ['lilac', 'sky', 'mint', 'blush', 'yellow'];
    $i = 0;
    foreach ($groups as $g => $items) {
        $o .= '<h2 id="' . outreachSlug($g) . '">' . hubH($g) . '</h2><div class="cards">';
        foreach ($items as $s) {
            $o .= '<article class="card item tone-' . $tones[$i % 5] . '"><div class="top"><h3>' . hubH($s['title']) . '</h3><span class="tag">' . hubH($s['where']) . '</span></div>' . hubCopy($s['text'], 'Copy snippet') . '</article>';
        }
        $o .= '</div>';
        $i++;
    }

    $o .= '<h2 id="podcast-clips">Podcast clips</h2><p class="sub">Record each script in your own voice. A phone voice memo in a quiet room with soft furnishings works well. Then upload it here, and it’s ready to send to hosts.</p><div class="cards clips">';
    foreach ($c['audio'] ?? [] as $n => $a) {
        $file = outreachAudioFile($a['slug']);
        $o .= '<article class="card item clip"><div class="top"><h3>' . ($n + 1) . '. ' . hubH($a['title']) . '</h3><span class="tag">' . hubH($a['minutes']) . '</span></div>'
            . '<p class="use"><b>Best for:</b> ' . hubH($a['use']) . '</p>';
        if ($file) {
            $o .= '<div class="rec"><audio controls preload="none" src="' . hubFileUrl($file) . '"></audio><div class="row"><a class="btn sm" href="' . hubFileUrl($file, true) . '">⬇ Download recording</a>'
                . '<form method="post"><input type="hidden" name="csrf" value="' . hubH($csrf) . '"><input type="hidden" name="do" value="audio_remove"><input type="hidden" name="slug" value="' . hubH($a['slug']) . '"><button class="btn sm ghost">Remove</button></form></div></div>';
        } else {
            $o .= '<div class="rec empty"><span class="mic" aria-hidden="true">🎙️</span><span><b>Not recorded yet.</b> Your recording will play here once you upload it.</span></div>';
        }
        $o .= '<form class="up" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="' . hubH($csrf) . '"><input type="hidden" name="do" value="audio_upload"><input type="hidden" name="slug" value="' . hubH($a['slug']) . '">'
            . '<label class="sub">' . ($file ? 'Replace it with a new take' : 'Upload your recording') . ' (MP3, M4A, WAV or AAC)<input type="file" name="audio" accept="audio/*,.m4a,.mp3,.wav,.aac" required></label><button class="btn sm">Upload</button></form>'
            . '<details><summary>Read the script</summary>' . hubCopy($a['script'], 'Copy script', 'tall') . '</details></article>';
    }
    return $o . '</div>';
}

function outreachAmbassadorView(): string {
    $k = hubContent()['ambassador'] ?? [];
    $o = hubIntro('Ambassador kit', 'A free kit for people who want to share Chirp in their communities, like DBT Facebook groups, clinics, campus groups and recovery circles. Send them the link below.',
        '<div class="row"><a class="btn" href="/ambassadors/" target="_blank" rel="noopener">Open the kit ↗</a></div>');
    $o .= '<div class="cards"><article class="card tone-yellow"><h3>Link to share</h3>' . hubCopyLine('Kit page', 'https://playchirp.com/ambassadors/')
        . '<p class="sub">The page is free to open with no password, and it’s hidden from search engines. It has the posts, images, Reels and printables below, ready to download.</p><h3>Free printables</h3><div class="row"><a class="btn sm ghost" href="' . hubFileUrl('chirp-pocket-skills.pdf') . '" target="_blank" rel="noopener">Four skills for hard moments (PDF)</a><a class="btn sm ghost" href="' . hubFileUrl('chirp-at-a-glance.pdf') . '" target="_blank" rel="noopener">Chirp at a glance flyer (PDF)</a></div></article>'
        . '<article class="card"><h3>Invite message</h3>' . hubCopy("Hi! I saw how much you support people learning DBT in your group, and I'd love to share something your members might find helpful.\n\nChirp is a DBT skills app. It isn't a tracker or a diary: you tell it what's going on in your own words, and it walks you through a skill that fits, right in the moment.\n\nWe put together a free kit with ready-to-post captions, images, short Reels and two free printables (a one-page guide to four quick skills, and a flyer). Use any of it, any time:\nhttps://playchirp.com/ambassadors/\n\nIf you'd like a free account to try Chirp yourself first, just reply and I'll set one up.\n\nThank you for everything you do for your community.\nLisa Davis, creator of Chirp", 'Copy invite') . '</article></div>';
    $o .= '<h2>What’s in the kit</h2><div class="cards">'
        . '<article class="card tone-lilac"><h3>' . count($k['posts'] ?? []) . ' ready-to-post captions</h3><p class="sub">Introductions, skill tips, a privacy answer, a free resources roundup and Reel captions.</p></article>'
        . '<article class="card tone-sky"><h3>' . count($k['images'] ?? []) . ' images and ' . count($k['videos'] ?? []) . ' Reels</h3><p class="sub">Square images for feeds and silent vertical videos with the words on screen.</p></article>'
        . '<article class="card tone-mint"><h3>' . count($k['printables'] ?? []) . ' free printables</h3><p class="sub">Free to print and share. Chirp doesn’t sell printables, so these are a thank-you to communities.</p></article>'
        . '<article class="card tone-blush"><h3>Sharing guidelines</h3><p class="sub">Simple do’s and don’ts so posts stay kind, honest and clear that Chirp isn’t therapy.</p></article></div>';
    return $o;
}

/** Media library: 24 articles from the owner's title list, grouped, each collapsed with Copy and Download. */
function outreachMediaLibrary(): string {
    $groups = [];
    foreach (hubContent()['media_library'] ?? [] as $a) $groups[$a['group']][] = $a;
    if (!$groups) return '';
    $o = '<h2 id="library">Media library</h2><p class="sub">Articles about Chirp’s features, the research behind its skills and the people it helps, with sources. Open one to read it, then copy it or download it. Each ends with the About Chirp paragraph and your press contact.</p>';
    $tones = ['ready' => 'lilac', 'launch' => 'yellow', 'partner' => 'blush'];
    foreach ($groups as $g => $items) {
        $o .= '<h3 class="libhead">' . hubH($g) . ' <span class="tag">' . count($items) . '</span></h3><div class="lib">';
        foreach ($items as $a) {
            $o .= '<details class="card item libitem tone-' . $tones[$a['status']] . '"><summary><span class="lt">' . hubH($a['title']) . '</span><span class="ld">' . hubH($a['dek']) . '</span></summary>'
                . ($a['note'] !== '' ? '<p class="warn">' . hubH($a['note']) . '</p>' : '')
                . hubCopy($a['full'], 'Copy article', 'tall') . '<div class="row"><a class="btn sm ghost" href="/admin?mediaart=' . hubH($a['slug']) . '">⬇ Download .txt</a><span class="sub">About ' . (int) round($a['words'] / 10) * 10 . ' words</span></div></details>';
        }
        $o .= '</div>';
    }
    return $o;
}

function outreachMediaDownload(string $slug): never {
    foreach (hubContent()['media_library'] ?? [] as $a) {
        if ($a['slug'] === $slug) {
            header_remove('Content-Security-Policy');
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="chirp-' . $slug . '.txt"');
            echo $a['full'];
            exit;
        }
    }
    http_response_code(404);
    exit('Not found');
}

function outreachCss(): string {
    return '.notice{background:var(--p-mint);border:1px solid #bfe8d2;border-radius:14px;padding:10px 14px;margin:12px 0;font-weight:700;color:var(--green-ink)}'
        . '.clips{grid-template-columns:repeat(auto-fill,minmax(min(100%,420px),1fr))}.clip .use{margin:0;font-size:14.5px;color:var(--soft);text-wrap:pretty}'
        . '.rec{display:flex;flex-direction:column;gap:8px}.rec audio{width:100%}.rec.empty{flex-direction:row;align-items:center;gap:10px;background:var(--field);border:2px dashed var(--hair);border-radius:14px;padding:12px 14px;font-size:14.5px}.rec .mic{font-size:24px}'
        . '.up{display:flex;flex-wrap:wrap;align-items:flex-end;gap:8px}.up label{display:flex;flex-direction:column;gap:4px;flex:1;min-width:200px;font-size:13.5px}.up input[type=file]{font:14px Figtree,system-ui,sans-serif}'
        . '.libhead{display:flex;align-items:center;gap:8px;font-size:18px;margin:18px 0 8px}.lib{display:grid;gap:10px}.libitem{gap:10px}.libitem summary{cursor:pointer;list-style:none;display:flex;flex-direction:column;gap:2px}.libitem summary::-webkit-details-marker{display:none}.libitem summary .lt{font-weight:800;font-size:16.5px;text-wrap:balance}.libitem summary .lt:before{content:"▸ ";color:var(--purple)}.libitem[open] summary .lt:before{content:"▾ "}.libitem summary .ld{font-size:14.5px;color:var(--soft);text-wrap:pretty}.libitem[open] summary{margin-bottom:10px}.warn{margin:0;background:#fff3c4;border:1px solid #f2d36b;border-radius:12px;padding:8px 12px;font-weight:800;font-size:14px;color:#6b4e00}.libitem .row{align-items:center}'
        . '.clip details summary{cursor:pointer;font-weight:800;color:var(--purple-deep)}.clip details[open] summary{margin-bottom:8px}';
}
