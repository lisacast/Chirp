<?php
// Shared view helpers for the press pages: /press (password protected kit and request form)
// and /newsroom (public press room). No output on its own.
declare(strict_types=1);

// One section of ready-to-use documents (press releases or articles) with read, copy and download.
function pressDocs(callable $h, string $id, string $title, string $intro, array $docs, string $kind, string $base = '/press'): string {
    $o = '<section id="' . $id . '" class="sec"><div class="sechead"><h2>' . $h($title) . '</h2><p class="sub">' . $h($intro) . '</p></div><div class="docs">';
    foreach ($docs as $d) {
        $src = '';
        if (!empty($d['sources'])) {
            $src = '<h4>Sources</h4><ol class="src">';
            foreach ($d['sources'] as $x) $src .= '<li>' . $h($x) . '</li>';
            $src .= '</ol>';
        }
        $o .= '<article class="card doc"><div class="kind">' . $h($kind) . (!empty($d['date']) ? ' · ' . $h($d['date']) : '') . '</div><h3>' . $h($d['title']) . '</h3><p class="dek">' . $h($d['dek']) . '</p>'
            . '<details><summary>Read it here</summary><div class="body">' . pressFormat($h, $d['body']) . $src . '</div></details>'
            . '<div class="row"><button class="btn sm" type="button" data-copy="' . $h($d['slug']) . '">Copy text</button><a class="btn sm ghost" href="' . $base . '?dl=' . $h($d['slug']) . '">Download .txt</a></div>'
            . '<textarea hidden id="t-' . $h($d['slug']) . '">' . $h($d['full']) . '</textarea></article>';
    }
    return $o . '</div></section>';
}

// Turns the plain-text body into simple HTML: **Subhead**, *italic note*, and • bullet lines.
// Logos as visible previews: tap to open full size, with a separate Download button.
function pressLogos(callable $h, array $logos, string $base): string {
    if (!$logos) return '';
    $o = '<h3 class="logohead">Logos and banner</h3><div class="logogrid">';
    foreach ($logos as $l) {
        $u = $base . '?img=' . rawurlencode($l['file']);
        $dark = str_contains($l['file'], 'white') ? ' dark' : '';
        $o .= '<figure class="logo"><a class="lthumb' . $dark . '" href="' . $h($u) . '" target="_blank" rel="noopener"><img src="' . $h($u) . '" alt="' . $h($l['title']) . '" loading="lazy"></a>'
            . '<figcaption><b>' . $h($l['title']) . '</b><span class="row"><a class="btn sm ghost" href="' . $h($u) . '" target="_blank" rel="noopener">View</a><a class="btn sm" href="' . $h($u . '&save=1') . '">Download</a></span></figcaption></figure>';
    }
    return $o . '</div>';
}

function pressFormat(callable $h, string $body): string {
    $out = '';
    foreach (preg_split("/\n{2,}/", trim($body)) as $para) {
        $lines = explode("\n", $para);
        if (preg_match('/^\*\*(.+)\*\*$/', $para, $m)) { $out .= '<h4>' . $h($m[1]) . '</h4>'; continue; }
        if (preg_match('/^\*(.+)\*$/s', $para, $m)) { $out .= '<p class="note">' . $h($m[1]) . '</p>'; continue; }
        $bul = array_filter($lines, fn($l) => str_starts_with($l, '• '));
        if ($bul) {
            foreach ($lines as $l) if (!str_starts_with($l, '• ')) $out .= '<p>' . $h($l) . '</p>';
            $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . $h(substr($l, strlen('• '))) . '</li>', $bul)) . '</ul>';
            continue;
        }
        $out .= '<p>' . $h($para) . '</p>';
    }
    return $out;
}

function pressAllDocs(): array {
    $p = pressContent();
    $all = [];
    foreach (array_merge($p['releases'] ?? [], $p['features'] ?? []) as $d) $all[$d['slug']] = $d;
    return $all;
}

function pressTextDownload(string $slug, ?array $docs = null): never {
    $d = ($docs ?? pressAllDocs())[$slug] ?? null;
    if (!$d) { http_response_code(404); exit('Not found'); }
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="chirp-' . preg_replace('/[^a-z0-9-]/', '', $slug) . '.txt"');
    echo $d['full'];
    exit;
}

function pressImage(string $file, bool $save): never {
    $p = pressContent();
    $ok = array_merge(array_column($p['media'] ?? [], 'file'), array_column($p['logos'] ?? [], 'file'));
    $path = __DIR__ . '/hub-files/' . basename($file);
    if (!in_array($file, $ok, true) || !is_file($path)) { http_response_code(404); exit('Not found'); }
    header('Content-Type: ' . (str_ends_with($file, '.jpg') ? 'image/jpeg' : 'image/png'));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    if ($save) header('Content-Disposition: attachment; filename="' . basename($file) . '"');
    readfile($path);
    exit;
}

function pressScript(): string {
    return '<script nonce="' . $GLOBALS['nonce'] . '">document.addEventListener("click",function(e){var b=e.target.closest("[data-copy]");if(!b)return;var t=document.getElementById("t-"+b.dataset.copy).value;navigator.clipboard.writeText(t).then(function(){var o=b.textContent;b.textContent="Copied ✓";setTimeout(function(){b.textContent=o},1800)})})</script>';
}

function pressFoot(): string {
    return '<footer><p class="ph"><a href="https://www.producthunt.com/products/chirp-7" target="_blank" rel="noopener noreferrer"><img src="/badges/product-hunt.svg" alt="Find Chirp on Product Hunt" width="250" height="54" loading="lazy"></a></p><p>Chirp is an educational skills app, not a medical service. If you’re in crisis, call or text 988 in the US, or text HOME to 741741.</p><p>© ' . date('Y') . ' NewPath Innovations · <a href="/terms/">Terms</a> · <a href="/privacy/">Privacy</a></p></footer>';
}

function pressCss(): string {
    return ':root{--ink:#14121f;--soft:#5d5a69;--page:#f7f6f2;--hair:#e7e4dc;--purple:#7b3ff2;--purple-deep:#6a2fe0;--yellow:#ffcd05;--lilac:#f1eaff;--field:#faf9f6;--coral:#c81e4a}
*{box-sizing:border-box}body{margin:0;font:17px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--page);color:var(--ink);-webkit-font-smoothing:antialiased}
h1,h2{line-height:1.1;letter-spacing:-.015em;text-wrap:balance;margin:0 0 12px}h1{font-size:clamp(32px,6vw,48px);font-weight:850}h2{font-size:24px;font-weight:800}p,li{text-wrap:pretty}a{color:var(--purple-deep)}
.bar{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;max-width:1080px;margin:0 auto}.brand{display:flex;align-items:center;gap:8px;text-decoration:none;color:var(--ink);font-size:22px}
main{max-width:1080px;margin:0 auto;padding:8px 16px 40px}
.top{display:grid;gap:20px;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);align-items:start;padding:18px 0 8px}.top .card{margin:0}.hero{padding:6px 0 0}.jump{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}.jump a{font-size:14px;font-weight:700;text-decoration:none;padding:6px 12px;border-radius:999px;background:#fff;border:1px solid var(--hair);color:var(--ink)}.jump a:hover{border-color:var(--purple)}.k{font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--purple);margin-bottom:8px}.lead{font-size:19px;max-width:62ch;margin:0;color:#2d2a3a}
.card{background:#fff;border:1px solid var(--hair);border-radius:22px;padding:22px;margin-bottom:16px}.card.tint{background:var(--lilac);border-color:#e1d4ff}
p,li,summary{text-wrap:pretty}h1,h2,h3,.lead,.dek,.sub,.ticks li,.fact span,.fact,footer p,label{text-wrap:balance}.offer h2{font-size:21px;margin-bottom:6px}.offer .ticks{margin-bottom:8px}.offer .ticks li{padding:5px 0 5px 30px;line-height:1.4;font-size:16px}.offer .ticks li:before{top:5px}.offer .sub{margin:0;font-size:14.5px}.sec{margin:34px 0 8px}.sechead{max-width:860px;margin-bottom:14px}.sechead h2{margin-bottom:6px}.sechead .sub{margin:0}.docs{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));align-items:start}.doc{margin:0;padding:20px}.kind{font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--purple);margin-bottom:6px}.doc h3{font-size:19px;line-height:1.25;margin:0 0 8px;text-wrap:balance}.dek{font-size:15px;line-height:1.45;color:var(--soft);margin:0 0 12px}details{border-top:1px solid var(--hair);padding-top:10px;margin-bottom:12px}summary{cursor:pointer;font-weight:700;color:var(--purple-deep);font-size:15px}.body{font-size:15.5px;line-height:1.55;padding-top:6px}.body p{margin:0 0 10px}.body h4{font-size:15px;margin:16px 0 6px}.body ul{margin:0 0 10px;padding-left:20px}.body li{margin-bottom:4px}.note{font-style:italic;color:var(--soft);font-size:14px}.src{font-size:13px;line-height:1.45;color:var(--soft);padding-left:22px;margin:0}.src li{margin-bottom:5px}.row{display:flex;flex-wrap:wrap;gap:8px}.shots{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr))}.shot{margin:0;background:#fff;border:1px solid var(--hair);border-radius:18px;overflow:hidden}.shot img{display:block;width:100%;height:auto;aspect-ratio:1}.shot figcaption{display:flex;flex-direction:column;gap:2px;padding:10px 14px 12px}.shot figcaption b{font-size:15px}.shot figcaption span{text-wrap:balance;font-size:13.5px;color:var(--soft);line-height:1.35}.shot .btn{align-self:flex-start;margin-top:8px;padding:6px 14px;font-size:14px}.logos{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:14px;font-size:15px}.logos b{margin-right:4px}.chip{font-size:14px;font-weight:700;text-decoration:none;padding:6px 12px;border-radius:999px;background:var(--lilac);color:var(--purple-deep)}.facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr));column-gap:28px}
.fact{display:grid;grid-template-columns:130px 1fr;gap:10px;padding:6px 0;border-bottom:1px solid var(--hair);font-size:14.5px;line-height:1.4}.fact b{font-size:12px;line-height:1.5;text-transform:uppercase;letter-spacing:.06em;color:var(--purple-deep)}
.ticks{list-style:none;padding:0;margin:0 0 14px}.ticks li{padding:8px 0 8px 30px;position:relative}.ticks li:before{content:"✓";position:absolute;left:0;top:7px;width:22px;height:22px;border-radius:50%;background:var(--yellow);display:grid;place-items:center;font-weight:900;font-size:13px}
.sub{color:var(--soft);margin:0 0 14px}.form{margin-top:28px}
label{display:block;font-weight:700;font-size:15px}.opt{font-weight:500;color:var(--soft)}
.field{display:block;width:100%;margin:6px 0 14px;padding:12px 14px;border:2px solid var(--hair);border-radius:12px;font:inherit;font-weight:400;background:var(--field);color:var(--ink)}.field:focus{outline:3px solid var(--purple);outline-offset:1px;border-color:transparent}
.two{display:grid;gap:0 14px;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr))}
.btn{display:inline-flex;align-items:center;justify-content:center;background:var(--yellow);color:var(--ink);border:0;border-radius:999px;padding:12px 22px;font:800 16px system-ui,sans-serif;text-decoration:none;cursor:pointer}.btn.big{width:100%;padding:15px;font-size:17px}.btn.ghost{background:#fff;box-shadow:inset 0 0 0 2px var(--ink)}.btn.sm{padding:8px 14px;font-size:14px}.btn:focus-visible{outline:3px solid var(--purple);outline-offset:2px}
.err{background:#ffeaf1;border:2px solid var(--coral);border-radius:12px;padding:12px;margin-bottom:14px;font-weight:600}
.hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.fine{font-size:13.5px;color:var(--soft);margin:10px 0 0;text-align:center}
.done{text-align:center;max-width:620px;margin:40px auto}.done p{margin:0 0 14px}
footer{max-width:1080px;margin:0 auto;padding:20px 16px 40px;font-size:13.5px;color:var(--soft);border-top:1px solid var(--hair)}footer p{margin:4px 0}footer .ph{margin:0 0 12px}footer .ph img{display:block}
.logohead{font-size:18px;margin:22px 0 10px}.logogrid{display:grid;gap:14px;grid-template-columns:repeat(auto-fill,minmax(min(100%,220px),1fr))}.logo{margin:0;background:#fff;border:1px solid var(--hair);border-radius:18px;overflow:hidden}.lthumb{display:grid;place-items:center;height:140px;padding:16px;background:#faf9f6;border-bottom:1px solid var(--hair)}.lthumb.dark{background:#6a2fe0}.lthumb img{max-width:100%;max-height:108px;object-fit:contain}.logo figcaption{display:flex;flex-direction:column;gap:8px;padding:10px 14px 12px}.logo figcaption b{font-size:15px}.logo .row{display:flex;gap:8px;flex-wrap:wrap}
.fact{grid-template-columns:minmax(150px,34%) minmax(0,1fr)!important;gap:14px!important}.fact b{text-wrap:wrap!important;overflow-wrap:normal;word-break:normal;hyphens:none}.fact span{min-width:0;text-wrap:pretty!important}.facts{display:block!important;columns:2 400px;column-gap:28px}.fact{break-inside:avoid}
@media (max-width:820px){.top{grid-template-columns:1fr}}@media (max-width:520px){.fact{grid-template-columns:1fr!important;gap:2px!important}.card{padding:18px}}';
}
