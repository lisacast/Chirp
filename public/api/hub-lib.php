<?php
// Owner hub for playchirp.com/admin: social posts, images and videos, newsletters,
// articles, support answers, leads and the Facebook Page guide.
// Included by admin.php only after the admin has signed in. Content lives in
// hub-content.php (edit scripts/hub-content.py) and media in hub-files/.
declare(strict_types=1);

const HUB_VIEWS = [
    'home'     => ['🏠', 'Overview', 'Today at a glance'],
    'members'  => ['👥', 'Members', 'Accounts, cancels, refunds'],
    'money'    => ['💵', 'Money', 'Payments from Stripe'],
    'gifts'    => ['🎟️', 'Gifts and group codes', 'Who pays for whom'],
    'outreach' => ['📇', 'Leads and outreach', 'Everyone to reach, one place'],
    'payers'   => ['🏥', 'Health plan outreach', 'Leads, drafts and conversations'],
    'partners' => ['🏛️', 'Partners', 'Chirp+ and Pro+ apps'],
    'pro'      => ['🩺', 'Chirp Pro clinicians', 'Therapist accounts'],
    'review'   => ['📝', 'Review program', 'Professionals reviewing Chirp'],
    'numbers'  => ['📊', 'Numbers', 'Visits, sign-ups and use'],
    'sheet'    => ['📗', 'Business spreadsheet', 'Your auto-updating sheet'],
    'inbox'    => ['📥', 'Support inbox', 'Requests to answer'],
    'support'  => ['🛟', 'Support answers', 'Replies and fixes'],
    'alerts'   => ['🔔', 'Daily email and alerts', 'Morning summary, urgent alerts'],
    'press'    => ['🗞️', 'Press kit', 'For journalists and clinicians'],
    'social'   => ['💬', 'Social posts', 'Ready-to-post captions'],
    'giftcampaign' => ['🎁', 'Gift Chirp campaign', 'December posts and images'],
    'media'    => ['🖼️', 'Images and videos', 'Squares and Reels to download'],
    'email'    => ['✉️', 'Newsletters', 'Emails for members'],
    'daily'    => ['🌤️', 'Daily inspiration', 'The morning email people sign up for'],
    'articles' => ['📰', 'Articles', 'Facebook and LinkedIn'],
    'snippets' => ['🎙️', 'Snippets and audio', 'Quick replies and podcast clips'],
    'ambassadors' => ['🤝', 'Ambassador kit', 'For community sharers'],
    'printables' => ['🖨️', 'Printable partners', 'Shops to approve for the page'],
    'facebook' => ['📣', 'Facebook Page', 'Set it up and post weekly'],
    'leads'    => ['🔎', 'Leads', 'People asking for a DBT app'],
    'settings' => ['🔑', 'Settings and keys', 'Claude, Stripe, testers'],
    'manual'   => ['📘', 'Operations manual', 'Read online or print'],
    'welcome'  => ['💌', 'Welcome emails', 'What new people get from you'],
    'links'    => ['🧭', 'Where things live', 'Every login and link'],
];
// Headings shown above these menu items.
// Views reachable by link but left out of the menu (health plan leads now live in Leads and outreach).
const HUB_HIDDEN = ['payers'];
const HUB_SECTIONS = ['home' => 'Run the business', 'inbox' => 'Help people', 'social' => 'Marketing', 'settings' => 'Setup'];


function hubDir(): string { return __DIR__ . '/hub-files'; }

function hubContent(): array {
    static $c = null;
    if ($c === null) $c = (@include __DIR__ . '/hub-content.php') ?: [];
    return $c;
}

function hubFileUrl(string $name, bool $download = false): string {
    return '/admin?file=' . rawurlencode($name) . ($download ? '&dl=1' : '');
}

/** Streams one file from hub-files/ (admin only). Supports Range so videos play on iPhone. */
function hubServeFile(string $name, bool $download): never {
    $name = basename($name);
    $path = hubDir() . '/' . $name;
    if (!preg_match('/^[a-z0-9][a-z0-9._-]*\.(png|jpg|mp4|md|woff2|pdf|mp3|m4a|wav|aac)$/', $name) || !is_file($path)) {
        http_response_code(404);
        exit('Not found');
    }
    $types = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'mp4' => 'video/mp4', 'md' => 'text/markdown; charset=utf-8', 'woff2' => 'font/woff2', 'pdf' => 'application/pdf', 'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'wav' => 'audio/wav', 'aac' => 'audio/aac'];
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $size = filesize($path);
    header_remove('Content-Security-Policy');
    header('Content-Type: ' . $types[$ext]);
    header('Cache-Control: private, max-age=86400');
    header('Accept-Ranges: bytes');
    if ($download) header('Content-Disposition: attachment; filename="' . $name . '"');
    $start = 0; $end = $size - 1;
    if (preg_match('/^bytes=(\d*)-(\d*)$/', (string) ($_SERVER['HTTP_RANGE'] ?? ''), $m)) {
        if ($m[1] === '' && $m[2] !== '') { $start = max(0, $size - (int) $m[2]); }
        else { $start = (int) $m[1]; if ($m[2] !== '') $end = min($end, (int) $m[2]); }
        if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
        http_response_code(206);
        header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: ' . ($end - $start + 1));
    $fh = fopen($path, 'rb');
    fseek($fh, $start);
    $left = $end - $start + 1;
    while ($left > 0 && !feof($fh)) {
        $chunk = fread($fh, (int) min(65536, $left));
        echo $chunk;
        $left -= strlen($chunk);
        flush();
    }
    exit;
}

/** Zips every square image or every video into one download. */
function hubServeZip(string $kind): never {
    $pattern = ['videos' => '/chirp-video-*.mp4', 'press' => '/press-*.{png,jpg}'][$kind] ?? '/{chirp-square-*,chirp-fb-post-*}.png';
    $files = glob(hubDir() . $pattern, GLOB_BRACE) ?: [];
    if (!$files || !class_exists('ZipArchive')) { http_response_code(404); exit('Not available'); }
    $tmp = tempnam(sys_get_temp_dir(), 'chirp');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    foreach ($files as $f) $zip->addFile($f, basename($f));
    $zip->close();
    header_remove('Content-Security-Policy');
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="chirp-' . (['videos' => 'videos', 'press' => 'press-logos-and-photo'][$kind] ?? 'images') . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}

function hubH(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

/** A block of copy-ready text with a Copy button. */
function hubCopy(string $text, string $label = 'Copy', string $cls = ''): string {
    static $n = 0;
    $id = 'c' . (++$n);
    return '<div class="copy ' . $cls . '"><pre id="' . $id . '">' . hubH($text) . '</pre>'
        . '<button type="button" class="btn" data-copy="' . $id . '">' . hubH($label) . '</button></div>';
}

function hubCopyLine(string $label, string $text): string {
    static $n = 0;
    $id = 'l' . (++$n);
    return '<div class="line"><span class="k">' . hubH($label) . '</span><span id="' . $id . '" class="val">' . hubH($text) . '</span>'
        . '<button type="button" class="btn sm" data-copy="' . $id . '">Copy</button></div>';
}

function hubIntro(string $title, string $sub, string $tools = ''): string {
    return '<div class="intro"><div><h1>' . hubH($title) . '</h1><p class="sub">' . $sub . '</p></div>' . $tools . '</div>';
}

function hubSearch(string $placeholder): string {
    return '<input type="search" class="search" data-filter placeholder="' . hubH($placeholder) . '" aria-label="Search this page">';
}

function hubImageFor(string $pair): string {
    if ($pair === '') return '';
    foreach (hubContent()['images'] ?? [] as $im) {
        if (str_starts_with($im['file'], 'chirp-square-' . $pair)) {
            $jpg = preg_replace('/\.png$/', '.jpg', $im['file']);
            return '<a class="pair" href="' . hubFileUrl($im['file'], true) . '" title="Download the matching image"><img src="' . hubFileUrl($jpg) . '" alt="" loading="lazy"><span>Matching image: ' . hubH($im['title']) . ' ⬇</span></a>';
        }
    }
    return '';
}

function hubView(string $view): string {
    $c = hubContent();
    if (function_exists('opsView') && in_array($view, ['home', 'members', 'money', 'partners', 'pro', 'sheet', 'settings', 'links', 'manual'], true)) return opsView($view);
    if ($view === 'inbox') { require_once __DIR__ . '/support-lib.php'; return supportAdminView((string) ($GLOBALS['hubNotice'] ?? '')); }
    if ($view === 'alerts') { require_once __DIR__ . '/alerts-lib.php'; return alertsAdminView((string) ($GLOBALS['hubNotice'] ?? '')); }
    if ($view === 'printables') { require_once __DIR__ . '/printables-lib.php'; return printablesAdminView((string) ($GLOBALS['hubNotice'] ?? '')); }
    if ($view === 'review') { require_once __DIR__ . '/review-lib.php'; return reviewAdminView((string) ($GLOBALS['hubNotice'] ?? '')); }
    if ($view === 'daily') { require_once __DIR__ . '/daily-lib.php'; return dailyAdminView((string) ($GLOBALS['hubNotice'] ?? '')); }
    if ($view === 'welcome') { require_once __DIR__ . '/welcome-lib.php'; return welcomeAdminView((string) ($GLOBALS['hubNotice'] ?? '')); }
    switch ($view) {
        case 'social':
            $o = hubIntro('Social posts', 'Captions written for Facebook, Instagram, Threads and LinkedIn. Tap Copy, paste it into your post, and add the matching image.', hubSearch('Search posts'));
            $groups = [];
            foreach ($c['social'] ?? [] as $p) $groups[$p['group']][] = $p;
            $o .= '<div class="chips">';
            foreach (array_keys($groups) as $g) $o .= '<a class="chip" href="#' . hubH(strtolower(str_replace(' ', '-', $g))) . '">' . hubH($g) . ' <b>' . count($groups[$g]) . '</b></a>';
            $o .= '<a class="chip" href="#hashtags">Hashtag sets</a></div>';
            $tones = ['lilac', 'sky', 'mint', 'blush', 'yellow'];
            $i = 0;
            foreach ($groups as $g => $posts) {
                $o .= '<h2 id="' . hubH(strtolower(str_replace(' ', '-', $g))) . '">' . hubH($g) . '</h2><div class="cards">';
                foreach ($posts as $p) {
                    $o .= '<article class="card item tone-' . $tones[$i % 5] . '"><div class="top"><h3>' . hubH($p['title']) . '</h3><span class="tag">' . hubH($p['where']) . '</span></div>'
                        . hubCopy($p['text'], 'Copy post') . hubImageFor($p['pair']) . '</article>';
                }
                $o .= '</div>';
                $i++;
            }
            $o .= '<h2 id="hashtags">Hashtag sets</h2><div class="cards">';
            foreach ($c['hashtags'] ?? [] as $hs) $o .= '<article class="card item"><h3>' . hubH($hs['title']) . '</h3>' . hubCopy($hs['text'], 'Copy hashtags') . '</article>';
            return $o . '</div>';

        case 'media':
            $tools = '<div class="row"><a class="btn" href="/admin?zip=images">⬇ All ' . count($c['images'] ?? []) . ' images</a><a class="btn ghost" href="/admin?zip=videos">⬇ All ' . count($c['videos'] ?? []) . ' videos</a></div>';
            $o = hubIntro('Images and videos', 'Feed images (square 1080 × 1080 and tall 1080 × 1350) and vertical videos (1080 × 1920) for Reels and Stories. The newest are at the top, and each one has a caption ready to copy.', class_exists('ZipArchive') ? $tools : '');
            $o .= '<h2>Vertical videos for Reels and Stories</h2><p class="sub">Silent, 12 to 25 seconds each. All the words are on screen, so they work with the sound off.</p><div class="media vids">';
            foreach ($c['videos'] ?? [] as $v) {
                $poster = preg_replace('/\.mp4$/', '.jpg', $v['file']);
                $o .= '<article class="card item"><video controls playsinline preload="none" poster="' . hubFileUrl($poster) . '" src="' . hubFileUrl($v['file']) . '"></video>'
                    . '<div class="top"><h3>' . hubH($v['title']) . '</h3><a class="btn sm" href="' . hubFileUrl($v['file'], true) . '">⬇ Download</a></div>' . hubCopy($v['caption'], 'Copy caption') . '</article>';
            }
            $o .= '</div><h2>Images for feeds</h2><div class="media imgs">';
            foreach ($c['images'] ?? [] as $im) {
                $jpg = preg_replace('/\.png$/', '.jpg', $im['file']);
                $o .= '<article class="card item"><a href="' . hubFileUrl($im['file']) . '" target="_blank" rel="noopener"><img src="' . hubFileUrl($jpg) . '" alt="' . hubH($im['title']) . '" loading="lazy"></a>'
                    . '<div class="top"><h3>' . hubH($im['title']) . '</h3><a class="btn sm" href="' . hubFileUrl($im['file'], true) . '">⬇ Download</a></div>' . hubCopy($im['caption'], 'Copy caption') . '</article>';
            }
            return $o . '</div>';

        case 'email':
            $o = hubIntro('Newsletters', 'Emails to send to members. Copy the subject, the preview line and the body into your email tool. Each one is signed by you and ends with the crisis lines.');
            foreach ($c['newsletters'] ?? [] as $i => $nl) {
                $o .= '<article class="card item wide tone-' . ['lilac', 'sky', 'mint', 'yellow'][$i % 4] . '"><div class="top"><h3>' . hubH($nl['title']) . '</h3><span class="tag">' . hubH($nl['when']) . '</span></div>'
                    . hubCopyLine('Subject', $nl['subject']) . hubCopyLine('Preview', $nl['preview']) . hubCopy($nl['body'], 'Copy email') . '</article>';
            }
            return $o;

        case 'articles':
            $o = hubIntro('Articles', 'Longer posts for a Facebook Page and for LinkedIn. The LinkedIn pieces are written in your voice as Chirp\'s creator.');
            foreach (['Facebook', 'LinkedIn'] as $plat) {
                $o .= '<h2>' . $plat . '</h2>';
                foreach ($c['articles'] ?? [] as $a) {
                    if ($a['platform'] !== $plat) continue;
                    $o .= '<article class="card item wide"><div class="top"><h3>' . hubH($a['title']) . '</h3><span class="tag">' . hubH($plat) . '</span></div>' . hubCopy($a['body'], 'Copy article', 'tall') . '</article>';
                }
            }
            return $o;

        case 'press':
            return hubPressView((string) ($GLOBALS['hubNotice'] ?? ''));

        case 'snippets':
            return outreachSnippetsView((string) ($GLOBALS['hubNotice'] ?? ''), (string) ($_SESSION['csrf'] ?? ''));

        case 'ambassadors':
            return outreachAmbassadorView();

        case 'support':
            require_once __DIR__ . '/support-lib.php';
            $c['support'] = supportGroups();
            $o = hubIntro('Support answers', 'Replies you can send from support@playchirp.com, plus the checks to do first. Search for a word like “cancel” or “password”.', hubSearch('Search answers'));
            $o .= '<div class="chips">';
            foreach ($c['support'] ?? [] as $g) $o .= '<a class="chip" href="#' . hubH(strtolower(preg_replace('/\W+/', '-', $g['group']))) . '">' . hubH($g['group']) . '</a>';
            $o .= '</div>';
            foreach ($c['support'] ?? [] as $g) {
                $o .= '<h2 id="' . hubH(strtolower(preg_replace('/\W+/', '-', $g['group']))) . '">' . hubH($g['group']) . '</h2><div class="cards">';
                foreach ($g['items'] as $it) {
                    $o .= '<article class="card item' . (str_contains($g['group'], 'Crisis') ? ' urgent' : '') . '"><h3>' . hubH($it['q']) . (!empty($it['edited']) ? ' <span class="pill">Your wording</span>' : '') . '</h3>' . hubCopy($it['reply'], 'Copy reply');
                    if ($it['steps']) {
                        $o .= '<div class="steps"><b>Before you reply</b><ul>';
                        foreach ($it['steps'] as $s) $o .= '<li>' . hubH($s) . '</li>';
                        $o .= '</ul></div>';
                    }
                    $o .= '</article>';
                }
                $o .= '</div>';
            }
            return $o;

        case 'giftcampaign':
            return giftCampaignView();

        case 'outreach':
            return leadsView((string) ($GLOBALS['hubNotice'] ?? ''), (string) ($_SESSION['csrf'] ?? ''));
        case 'payers':
            return payersView((string) ($GLOBALS['hubNotice'] ?? ''), (string) ($_SESSION['csrf'] ?? ''));
        case 'gifts':
            return giftAdminView((string) ($GLOBALS['hubNotice'] ?? ''));

        case 'leads':
            $md = (string) @file_get_contents(hubDir() . '/leads.md');
            $tools = '<div class="row"><a class="btn" href="' . hubFileUrl('leads.md', true) . '">⬇ Download the list</a></div>';
            return hubIntro('Leads', 'Places online where people are asking for a DBT app, gathered on December 1, 2026. Open each link to check it’s still active before you join in.', $tools)
                . '<div class="card prose">' . hubMarkdown($md) . '</div>';

        case 'facebook':
            $o = hubIntro('Facebook Page', 'How to set up a Chirp Page you can post to every week with text, images and Reels. It’s free, and it takes about 10 minutes.');
            $o .= '<div class="cards">';
            foreach ($c['facebook'] ?? [] as $i => $sec) {
                $o .= '<article class="card tone-' . ['yellow', 'lilac', 'mint', 'sky'][$i % 4] . '"><h3>' . hubH($sec['title']) . '</h3><ol>';
                foreach ($sec['steps'] as $s) $o .= '<li>' . hubLinkify(hubH($s)) . '</li>';
                $o .= '</ol></article>';
            }
            $o .= '</div><h2>Copy for the Page</h2><div class="cards"><article class="card">'
                . hubCopyLine('Page name', 'Chirp')
                . hubCopyLine('Username', 'playchirp')
                . hubCopyLine('Website', 'https://playchirp.com')
                . hubCopyLine('Email', 'support@playchirp.com')
                . '</article><article class="card"><h3>Bio</h3>' . hubCopy('Practice DBT skills right when you need them. Try every part of Chirp free for 14 days.', 'Copy bio')
                . '<h3>Longer “About” text</h3>' . hubCopy("Chirp helps you find the right DBT skill right when you need it. Tell Chirp what's going on, and it walks you through a skill that fits: calming down, working through a hard moment, or practicing a tough conversation.\n\nInside: skill cards for core skills in all four DBT modules, more than 100 quick tools, guided chain analysis and a daily plan shaped by how you feel. Every chat starts fresh and is never saved. For ages 13 and up.\n\n$4.99 a month or $49.99 a year, with a 14-day free trial.\n\nChirp is an educational skills app, not a medical service. In a crisis, call or text 988 (US) or text HOME to 741741.", 'Copy About text')
                . '</article></div>';
            return $o;
    }
    return '';
}

function hubLinkify(string $escaped): string {
    return preg_replace('~\b((?:business\.)?facebook\.com/[a-z/]*|business\.facebook\.com|playchirp\.com(?:/[a-z]+)?)~', '<a href="https://$1" target="_blank" rel="noopener">$1</a>', $escaped);
}

/** Small Markdown renderer for the leads file: headings, tables, lists, bold, links, rules. */
function hubMarkdown(string $md): string {
    $inline = function (string $s): string {
        $s = hubH($s);
        $s = preg_replace_callback('/\[([^\]]+)\]\((https?:\/\/[^)\s]+)\)/', fn($m) => '<a href="' . $m[2] . '" target="_blank" rel="noopener">' . $m[1] . '</a>', $s);
        $s = preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', $s);
        return $s;
    };
    $lines = preg_split('/\r?\n/', $md);
    $out = ''; $i = 0; $n = count($lines);
    while ($i < $n) {
        $l = $lines[$i];
        if (trim($l) === '') { $i++; continue; }
        if (preg_match('/^(#{1,3})\s+(.*)$/', $l, $m)) { $lv = strlen($m[1]) + 1; $out .= "<h$lv>" . $inline($m[2]) . "</h$lv>"; $i++; continue; }
        if (preg_match('/^-{3,}$/', trim($l))) { $out .= '<hr>'; $i++; continue; }
        if (str_starts_with(trim($l), '|')) {
            $rows = [];
            while ($i < $n && str_starts_with(trim($lines[$i]), '|')) { $rows[] = trim($lines[$i]); $i++; }
            $out .= '<div class="tablewrap"><table>';
            foreach ($rows as $r => $row) {
                if (preg_match('/^\|[\s|:-]+\|$/', $row)) continue;
                $cells = array_map('trim', explode('|', trim($row, '|')));
                $tag = $r === 0 ? 'th' : 'td';
                $out .= '<tr>' . implode('', array_map(fn($c) => "<$tag>" . $inline($c) . "</$tag>", $cells)) . '</tr>';
            }
            $out .= '</table></div>';
            continue;
        }
        if (preg_match('/^\s*[-*]\s+/', $l)) {
            $out .= '<ul>';
            while ($i < $n && preg_match('/^\s*[-*]\s+(.*)$/', $lines[$i], $m)) { $out .= '<li>' . $inline($m[1]) . '</li>'; $i++; }
            $out .= '</ul>';
            continue;
        }
        $p = [];
        while ($i < $n && trim($lines[$i]) !== '' && !preg_match('/^(#|\||\s*[-*]\s|-{3,})/', $lines[$i])) { $p[] = $lines[$i]; $i++; }
        if (!$p) { $p[] = $lines[$i]; $i++; }
        $out .= '<p>' . $inline(implode(' ', $p)) . '</p>';
    }
    return $out;
}

/** Shared page frame: side menu on wide screens, scrolling menu on phones. */
function hubShell(string $view, string $content, string $nonce): string {
    $nav = '';
    foreach (HUB_VIEWS as $k => [$icon, $label, $hint]) {
        if (in_array($k, HUB_HIDDEN, true) && $k !== $view) continue;
        if (isset(HUB_SECTIONS[$k])) $nav .= '<div class="navh">' . HUB_SECTIONS[$k] . '</div>';
        $nav .= '<a class="' . ($k === $view ? 'on' : '') . '" href="/admin?view=' . $k . '"><span class="ic">' . $icon . '</span><span><b>' . $label . '</b><small>' . $hint . '</small></span></a>';
    }
    return '<div class="app"><aside class="side"><a class="brand" href="/admin"><img src="/mascot-128.png" alt="" width="40" height="40"><span><b>Chirp</b><small>Internal</small></span></a>'
        . '<nav>' . $nav . '</nav><div class="out"><a href="/" target="_blank" rel="noopener">Open playchirp.com ↗</a><a href="/admin?logout=1">Sign out</a></div></aside>'
        . '<main>' . $content . '</main></div><div class="toast" id="toast" role="status" aria-live="polite"></div>' . hubScript($nonce);
}

function hubScript(string $nonce): string {
    return '<script nonce="' . $nonce . '">
(function(){
  var toast=document.getElementById("toast"),t;
  function say(m){toast.textContent=m;toast.classList.add("show");clearTimeout(t);t=setTimeout(function(){toast.classList.remove("show")},1800)}
  function fallback(text){var a=document.createElement("textarea");a.value=text;a.style.position="fixed";a.style.opacity="0";document.body.appendChild(a);a.select();try{document.execCommand("copy")}catch(e){}document.body.removeChild(a)}
  document.addEventListener("click",function(e){
    var b=e.target.closest("[data-copy]");if(!b)return;
    var el=document.getElementById(b.getAttribute("data-copy"));if(!el)return;
    var text=el.textContent,old=b.textContent;
    function done(){b.textContent="Copied ✓";b.classList.add("ok");say("Copied. Paste it wherever you like.");setTimeout(function(){b.textContent=old;b.classList.remove("ok")},1600)}
    if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(text).then(done,function(){fallback(text);done()})}else{fallback(text);done()}
  });
  var s=document.querySelector("[data-filter]");
  if(s)s.addEventListener("input",function(){
    var q=s.value.trim().toLowerCase();
    document.querySelectorAll(".item").forEach(function(c){c.hidden=q&&c.textContent.toLowerCase().indexOf(q)<0});
    document.querySelectorAll("main h2").forEach(function(h){var n=h.nextElementSibling;if(n&&n.classList.contains("cards"))h.hidden=n.querySelectorAll(".item:not([hidden])").length===0});
  });
})();
</script>';
}

function hubCss(): string {
    return (function_exists('hubPressCss') ? hubPressCss() : '') . (function_exists('outreachCss') ? outreachCss() : '') . (function_exists('opsCss') ? opsCss() : '') . (function_exists('payersCss') ? payersCss() : '') . (function_exists('leadsCss') ? leadsCss() : '') . '@font-face{font-family:"Baloo 2";font-weight:600 800;font-display:swap;src:url(/admin?file=baloo.woff2) format("woff2")}
@font-face{font-family:Figtree;font-weight:400 800;font-display:swap;src:url(/admin?file=figtree.woff2) format("woff2")}
:root{--ink:#14121f;--soft:#625f6e;--page:#f7f6f2;--hair:#ebe9e3;--purple:#7b3ff2;--purple-deep:#6a2fe0;--yellow:#ffcd05;--green:#1fb26b;--green-ink:#0f7a47;--coral-ink:#c81e4a;--p-yellow:#fff8dc;--p-lilac:#f1eaff;--p-blush:#ffeaf1;--p-sky:#e8f1ff;--p-mint:#e6f7ee;--field:#faf9f6}
*{box-sizing:border-box}[hidden]{display:none!important}html{scroll-behavior:smooth;scroll-padding-top:16px}
body{margin:0;font:16px/1.5 Figtree,system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--page);color:var(--ink);-webkit-font-smoothing:antialiased}
h1,h2,h3,.big,.brand b{font-family:"Baloo 2",Figtree,system-ui,sans-serif;font-weight:800;letter-spacing:-.01em;text-wrap:balance}
p,li,small,.sub,pre,td{text-wrap:pretty}
h1{font-size:34px;line-height:1.05;margin:0 0 6px}h2{font-size:24px;line-height:1.1;margin:34px 0 12px}h3{font-size:19px;line-height:1.2;margin:0}
a{color:var(--purple-deep)}
.sub{color:var(--soft);margin:0;max-width:68ch}
.app{display:grid;grid-template-columns:250px minmax(0,1fr);min-height:100vh}
.side{position:sticky;top:0;height:100vh;overflow:auto;background:#fff;border-right:1px solid var(--hair);padding:18px 14px;display:flex;flex-direction:column;gap:14px}
.brand{display:flex;align-items:center;gap:10px;text-decoration:none;color:var(--ink);padding:4px 8px}.brand b{display:block;font-size:24px;line-height:1}.brand small{color:var(--soft);font-weight:700;font-size:12px;letter-spacing:.08em;text-transform:uppercase}
.side nav{display:flex;flex-direction:column;gap:4px}
.side nav a{display:flex;align-items:center;gap:12px;padding:10px 12px;border-radius:14px;text-decoration:none;color:var(--ink)}
.side nav a b{display:block;font-size:15px}.side nav a small{display:block;color:var(--soft);font-size:12.5px;line-height:1.25}
.side nav a:hover{background:var(--field)}.side nav a.on{background:var(--p-lilac);box-shadow:inset 3px 0 0 var(--purple)}
.ic{width:36px;height:36px;border-radius:12px;background:var(--field);display:grid;place-items:center;font-size:18px;flex:none}.on .ic{background:#fff}
.out{margin-top:auto;display:flex;flex-direction:column;gap:6px;padding:10px 12px;font-size:14px;font-weight:700}.out a{color:var(--soft);text-decoration:none}.out a:hover{color:var(--ink)}
main{padding:28px 32px 80px;max-width:1240px;width:100%}
.intro{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:8px}
.row{display:flex;gap:8px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--yellow);color:var(--ink);border:0;border-radius:999px;padding:10px 18px;font:800 15px Figtree,system-ui,sans-serif;text-decoration:none;cursor:pointer;white-space:nowrap}
.btn:hover{filter:brightness(.96)}.btn.ghost{background:#fff;box-shadow:inset 0 0 0 2px var(--ink)}.btn.sm{padding:7px 14px;font-size:13.5px}.btn.ok{background:var(--green);color:#fff}
.btn:focus-visible,a:focus-visible,input:focus-visible{outline:3px solid var(--purple);outline-offset:2px}
.search{width:min(340px,100%);padding:11px 16px;border:2px solid var(--hair);border-radius:999px;font:inherit;background:#fff}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0 0}.chip{background:#fff;border:1px solid var(--hair);border-radius:999px;padding:7px 14px;text-decoration:none;color:var(--ink);font-weight:700;font-size:14px}.chip b{color:var(--purple)}.chip:hover{border-color:var(--purple)}
.cards{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(330px,1fr))}
.card{background:#fff;border:1px solid var(--hair);border-radius:22px;padding:18px;display:flex;flex-direction:column;gap:12px;min-width:0}
.card.wide{margin-bottom:16px}.card h2{margin:0;font-size:22px}.card>p{margin:0}
.tone-lilac{border-top:6px solid var(--purple)}.tone-sky{border-top:6px solid #4b8bff}.tone-mint{border-top:6px solid var(--green)}.tone-blush{border-top:6px solid #ff527b}.tone-yellow{border-top:6px solid var(--yellow)}
.card.urgent{border:2px solid var(--coral-ink);background:#fff7f9}
.top{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap}
.tag{background:var(--field);border:1px solid var(--hair);border-radius:999px;padding:3px 10px;font-size:12.5px;font-weight:700;color:var(--soft)}
.copy{display:flex;flex-direction:column;gap:10px}
.copy pre{margin:0;white-space:pre-wrap;word-wrap:break-word;font:15px/1.55 Figtree,system-ui,sans-serif;background:var(--field);border:1px solid var(--hair);border-radius:14px;padding:14px;max-height:340px;overflow:auto}
.copy.tall pre{max-height:520px}.copy .btn{align-self:flex-start}
.line{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:8px 0;border-bottom:1px solid var(--hair)}.line .k{font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--purple);width:76px;flex:none}.line .val{flex:1;min-width:180px;font-weight:600}
.pair{display:flex;align-items:center;gap:10px;text-decoration:none;color:var(--soft);font-size:13.5px;font-weight:700}.pair img{width:52px;height:52px;border-radius:10px;border:1px solid var(--hair)}.pair:hover span{color:var(--ink)}
.media{display:grid;gap:16px}.media.imgs{grid-template-columns:repeat(auto-fill,minmax(280px,1fr))}.media.vids{grid-template-columns:repeat(auto-fill,minmax(250px,1fr))}
.media img{width:100%;aspect-ratio:1;object-fit:cover;border-radius:14px;display:block;border:1px solid var(--hair)}
.media video{width:100%;aspect-ratio:9/16;border-radius:14px;background:var(--ink);display:block}
.steps{background:var(--p-yellow);border-radius:14px;padding:12px 14px;font-size:14.5px}.steps ul{margin:6px 0 0;padding-left:18px}.steps li{margin:3px 0}
ol{margin:0;padding-left:22px}ol li{margin:6px 0}
.prose{font-size:15px}.prose h2{margin-top:10px}.prose h3,.prose h4{font-family:"Baloo 2",Figtree,sans-serif;font-size:20px;margin:22px 0 6px}
.tablewrap{overflow:auto;border:1px solid var(--hair);border-radius:14px}table{border-collapse:collapse;width:100%;font-size:14px}th,td{text-align:left;vertical-align:top;padding:9px 10px;border-bottom:1px solid var(--hair)}th{background:var(--field);font-weight:800}
.toast{position:fixed;left:50%;bottom:22px;transform:translate(-50%,30px);opacity:0;background:var(--ink);color:#fff;padding:11px 18px;border-radius:999px;font-weight:700;transition:.2s;pointer-events:none;z-index:9}.toast.show{opacity:1;transform:translate(-50%,0)}
.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(180px,1fr))}.cols{display:grid;gap:16px;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));margin-top:20px}
.k{font-size:11.5px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--purple)}
.big{font-size:32px;line-height:1.1}
.bar{height:8px;background:var(--purple);border-radius:4px}
.cols table td:last-child{text-align:right;font-weight:700}
.err{background:#ffeaf1;border:2px solid var(--coral-ink);padding:10px;border-radius:12px;margin-bottom:12px}
.note{font-size:13.5px;color:var(--soft);margin-top:24px}
.field{width:100%;padding:12px;border:2px solid var(--hair);border-radius:12px;font:inherit;margin:6px 0 12px;background:var(--field)}
.ranges{display:flex;gap:6px;flex-wrap:wrap}.ranges a{padding:7px 13px;border-radius:999px;background:#fff;border:1px solid var(--hair);text-decoration:none;color:var(--ink);font-weight:700;font-size:14px}.ranges a.on{background:var(--ink);color:#fff;border-color:var(--ink)}
svg text{font:11px Figtree,system-ui;fill:var(--soft)}
form.login{max-width:400px;margin:max(16px,calc(50dvh - 300px)) auto 16px;padding:22px 24px}.login h1{margin:4px 0 6px;line-height:1.1}.login .sub{margin:0 0 10px;line-height:1.4}.login label{margin-top:8px}.login .field{margin:4px 0 6px}.login img{width:44px;height:44px}.login .btn{margin-top:6px}
form.login .btn{width:100%;padding:13px;font-size:16px}
@media (max-width:860px){
 .app{display:block}
 .side{position:sticky;top:0;z-index:5;height:auto;flex-direction:row;align-items:center;gap:8px;padding:10px 16px;border-right:0;border-bottom:1px solid var(--hair);overflow:visible}
 .brand{padding:0}.brand small,.brand b{display:none}.brand img{width:34px;height:34px}
 .side nav{flex-direction:row;overflow-x:auto;gap:6px;scrollbar-width:none;-webkit-overflow-scrolling:touch}.side nav::-webkit-scrollbar{display:none}
 .side nav a{flex:none;padding:7px 12px;border-radius:999px;background:var(--field)}.side nav a small,.side nav .ic{display:none}.side nav a b{font-size:14px;white-space:nowrap}
 .side nav a.on{background:var(--ink);color:#fff;box-shadow:none}
 .out{display:none}
 main{padding:20px 16px 70px}h1{font-size:28px}
 .cards,.media.imgs,.media.vids{grid-template-columns:minmax(0,1fr)}
 .media.vids video{max-height:70vh;width:auto;max-width:100%;margin:0 auto}
}';
}
