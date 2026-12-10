<?php
// Printable Partners: a public page of up to 100 printable shops and sites (playchirp.com/printables/).
// Shops send a square icon, a short sentence and a link with the form on that page. Nothing appears
// until the owner approves it in Chirp Internal > Printable partners. Data lives in chirp-data/printables/
// (above public_html): list.json plus one 144x144 PNG per shop in icons/ (shown at 72x72, sharp on phones).
// Approved icons are served by the page itself (?icon=ID), so nothing is written into public_html.
declare(strict_types=1);
require_once __DIR__ . '/metrics-lib.php';
require_once __DIR__ . '/site-footer.php';
require_once __DIR__ . '/pitch-lib.php';
if (is_file(__DIR__ . '/og-lib.php')) require_once __DIR__ . '/og-lib.php';

const PRINTABLES_PRICING = ['free' => 'Free', 'paid' => 'Paid', 'both' => 'Free and paid'];
const PRINTABLES_MAX = 100;           // spots on the page
const PRINTABLES_SENTENCE = 120;      // characters
const PRINTABLES_ICON_PX = 144;       // stored size (shown at 72x72)
const PRINTABLES_MAX_BYTES = 3145728; // 3 MB upload limit
const PRINTABLES_URL = 'https://playchirp.com/printables/';

function printablesDir(): string
{
    $d = chirpDataDir() . '/printables';
    if (!is_dir($d . '/icons')) @mkdir($d . '/icons', 0750, true);
    return $d;
}
function printablesValidId(string $id): bool { return (bool) preg_match('/^\d{8}-[a-f0-9]{8}$/', $id); }

/** All entries (waiting, live and declined). */
function printablesAll(): array
{
    $f = printablesDir() . '/list.json';
    if (!is_file($f) && is_file(__DIR__ . '/printables-seed.php')) printablesImportSeed();
    $v = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    return is_array($v) ? $v : [];
}
/** First run only: puts the shops the owner chose (printables-seed.php) on the page. No emails are sent. */
function printablesImportSeed(): void
{
    $seed = (array) (include __DIR__ . '/printables-seed.php');
    $all = [];
    foreach (array_values($seed) as $i => $s) {
        $png = base64_decode((string) ($s['png'] ?? ''), true);
        if (!$png || empty($s['shop']) || empty($s['url'])) continue;
        $id = date('Ymd') . '-' . bin2hex(random_bytes(4));
        file_put_contents(printablesIconPath($id), $png, LOCK_EX);
        $all[] = ['id' => $id, 'created' => time(), 'updated' => time(), 'status' => 'live', 'pos' => $i + 1,
            'shop' => (string) $s['shop'], 'name' => '', 'email' => '', 'url' => (string) $s['url'], 'sentence' => (string) $s['sentence'],
            'comments' => 'Added by Chirp when the page opened (chosen by Lisa).', 'log' => [['t' => time(), 'text' => 'Added by Chirp when the page opened']]];
    }
    printablesSaveAll($all);
}
function printablesSaveAll(array $all): void
{
    file_put_contents(printablesDir() . '/list.json', json_encode(array_values($all), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}
/** Shops on the page, in page order. */
function printablesLive(): array
{
    $live = array_values(array_filter(printablesAll(), fn($p) => ($p['status'] ?? '') === 'live'));
    usort($live, fn($a, $b) => ((int) ($a['pos'] ?? 0)) <=> ((int) ($b['pos'] ?? 0)));
    return $live;
}
function printablesCounts(): array
{
    $c = ['waiting' => 0, 'live' => 0, 'declined' => 0];
    foreach (printablesAll() as $p) $c[$p['status']] = ($c[$p['status']] ?? 0) + 1;
    return $c;
}
function printablesIconPath(string $id): string { return printablesDir() . '/icons/' . $id . '.png'; }

/** Normalise a shop link: https only, no spaces, at most 300 characters. Returns '' when it isn't usable. */
function printablesCleanUrl(string $u): string
{
    $u = trim($u);
    if ($u !== '' && !preg_match('~^https?://~i', $u)) $u = 'https://' . $u;
    $u = preg_replace('~^http://~i', 'https://', $u);
    if (mb_strlen($u) > 300 || !filter_var($u, FILTER_VALIDATE_URL)) return '';
    $host = strtolower((string) parse_url($u, PHP_URL_HOST));
    if ($host === '' || !str_contains($host, '.') || str_ends_with($host, 'playchirp.com')) return '';
    return $u;
}
function printablesHost(string $u): string { return preg_replace('/^www\./', '', strtolower((string) parse_url($u, PHP_URL_HOST))); }

/**
 * Turns an uploaded image into a square 144x144 PNG (centre-cropped). Re-drawing the image also strips
 * anything hidden in the file. Returns [png bytes, ''] or ['', reason].
 */
function printablesMakeIcon(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return ['', 'Please add your square icon.'];
    if (($file['error'] ?? 1) === UPLOAD_ERR_INI_SIZE || ($file['error'] ?? 1) === UPLOAD_ERR_FORM_SIZE || (int) ($file['size'] ?? 0) > PRINTABLES_MAX_BYTES) return ['', 'That image is too big. Please use one under 3 MB.'];
    if (($file['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name']) && !getenv('CHIRP_TEST_UPLOADS')) return ['', 'The image didn’t upload. Please try again.'];
    $raw = (string) file_get_contents((string) $file['tmp_name']);
    $info = @getimagesizefromstring($raw);
    if (!$info || !in_array($info[2] ?? 0, [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) return ['', 'Please use a PNG, JPG or WebP image.'];
    [$w, $h] = $info;
    if ($w < 72 || $h < 72) return ['', 'Your icon needs to be at least 72 × 72 pixels.'];
    if ($w > 6000 || $h > 6000) return ['', 'That image is very large. Please use one under 6000 pixels on each side.'];
    if (max($w, $h) / min($w, $h) > 1.25) return ['', 'Your icon should be square (or very close), so it isn’t cut off. Please crop it and try again.'];
    if (!function_exists('imagecreatefromstring')) {
        // No image tools on the server: keep a PNG as sent (only PNGs, so the type is always right).
        return ($info[2] === IMAGETYPE_PNG) ? [$raw, ''] : ['', 'Please send your icon as a PNG.'];
    }
    $src = @imagecreatefromstring($raw);
    if (!$src) return ['', 'We couldn’t read that image. Please try a PNG or JPG.'];
    $side = min($w, $h);
    $out = imagecreatetruecolor(PRINTABLES_ICON_PX, PRINTABLES_ICON_PX);
    imagealphablending($out, false);
    imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
    imagecopyresampled($out, $src, 0, 0, (int) (($w - $side) / 2), (int) (($h - $side) / 2), PRINTABLES_ICON_PX, PRINTABLES_ICON_PX, $side, $side);
    ob_start();
    imagepng($out, null, 9);
    $png = (string) ob_get_clean();
    imagedestroy($src);
    imagedestroy($out);
    return $png !== '' ? [$png, ''] : ['', 'We couldn’t read that image. Please try a PNG or JPG.'];
}

function printablesMail(string $to, string $subject, string $body): bool
{
    if (function_exists('supportMail')) return supportMail($to, $subject, $body);
    $headers = "From: Chirp Support <support@playchirp.com>\r\nReply-To: support@playchirp.com\r\nContent-Type: text/plain; charset=utf-8";
    if (getenv('CHIRP_MAIL_LOG')) { file_put_contents((string) getenv('CHIRP_MAIL_LOG'), json_encode(['to' => $to, 'subject' => $subject, 'text' => $body]) . "\n", FILE_APPEND); return true; }
    $s = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    return @mail($to, $s, $body, $headers, '-f support@playchirp.com') || @mail($to, $s, $body, $headers);
}
function printablesFirst(string $name): string
{
    $f = trim((string) preg_split('/\s+/', trim($name))[0]);
    return ($f !== '' && mb_strlen($f) <= 30) ? $f : 'there';
}

// ---------- Public page (playchirp.com/printables/) ----------

/** Serves one approved icon. */
function printablesServeIcon(string $id): never
{
    $f = printablesIconPath($id);
    $ok = false;
    if (printablesValidId($id) && is_file($f)) foreach (printablesAll() as $p) if ($p['id'] === $id && $p['status'] === 'live') $ok = true;
    if (!$ok) { http_response_code(404); header('Cache-Control: no-store'); exit('Not found'); }
    header('Content-Type: image/png');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    header('Content-Length: ' . filesize($f));
    readfile($f);
    exit;
}

function printablesPage(): never
{
    if (isset($_GET['icon'])) printablesServeIcon((string) $_GET['icon']);
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    $nonce = base64_encode(random_bytes(12));
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' blob: data:; font-src 'self'; script-src 'nonce-$nonce'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    $h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $v = ['shop' => '', 'name' => '', 'email' => '', 'url' => '', 'sentence' => '', 'comments' => '', 'pricing' => ''];
    $err = ''; $done = false; $blocked = false;
    $live = printablesLive();
    $full = count($live) >= PRINTABLES_MAX;

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        foreach ($v as $k => $_) $v[$k] = trim(str_replace("\r\n", "\n", (string) ($_POST[$k] ?? '')));
        $v['sentence'] = preg_replace('/\s+/u', ' ', $v['sentence']);
        $url = printablesCleanUrl($v['url']);
        $waiting = array_filter(printablesAll(), fn($p) => $p['status'] === 'waiting');
        if (($_POST['website'] ?? '') !== '') { $done = true; } // bots fill the hidden field
        elseif (chirpThrottle('printables', 3)) $err = 'Please wait a minute and try again.';
        elseif (count($waiting) >= 300) $err = 'We have a lot of requests to look at right now. Please try again in a few days.';
        elseif ($v['shop'] === '' || mb_strlen($v['shop']) > 60) $err = 'Please add your shop’s name (up to 60 characters).';
        elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Please add an email address, so we can tell you when you’re on the page.';
        elseif ($url === '') $err = 'Please add the full link to your shop, like https://yourshop.com.';
        elseif (mb_strlen($v['sentence']) < 10) $err = 'Please add one short sentence about your printables.';
        elseif (mb_strlen($v['sentence']) > PRINTABLES_SENTENCE) $err = 'Please keep your sentence to ' . PRINTABLES_SENTENCE . ' characters or fewer.';
        elseif (!isset(PRINTABLES_PRICING[$v['pricing']])) $err = 'Please tell us whether your printables are free, paid or both.';
        elseif (empty($_POST['agree'])) $err = 'Please tick the box to confirm the shop and icon are yours to share.';
        else {
            $host = printablesHost($url);
            foreach (printablesAll() as $p) {
                if (in_array($p['status'], ['waiting', 'live'], true) && (printablesHost($p['url']) === $host && !in_array($host, ['etsy.com', 'teacherspayteachers.com', 'shopify.com', 'gumroad.com', 'payhip.com', 'creativemarket.com', 'ko-fi.com'], true) || rtrim($p['url'], '/') === rtrim($url, '/'))) {
                    $err = $p['status'] === 'live' ? 'This shop is already on the page. To change your listing, email support@playchirp.com.' : 'We already have a request for this shop, and it’s waiting for review. You’ll hear from us by email.';
                }
            }
            if ($err === '') {
                [$png, $why] = printablesMakeIcon($_FILES['icon'] ?? []);
                if ($why !== '') $err = $why;
                elseif (($pitch = pitchCheck($v['comments'] . "\n" . $v['shop'], $v['email'], false, true)) !== '') {
                    // Service offers (SEO, backlinks and the like) never reach the owner. Kept in the Blocked list.
                    pitchLog('Printable partners form', $v['name'], $v['email'], $pitch, $v['comments'], ['shop' => $v['shop'], 'link' => $url, 'sentence' => $v['sentence']]);
                    $blocked = true;
                } else {
                    $p = [
                        'id' => date('Ymd') . '-' . bin2hex(random_bytes(4)),
                        'created' => time(), 'updated' => time(), 'status' => 'waiting', 'pos' => 0,
                        'shop' => mb_substr(strip_tags($v['shop']), 0, 60),
                        'name' => mb_substr(strip_tags($v['name']), 0, 80),
                        'email' => mb_substr(strtolower($v['email']), 0, 200),
                        'url' => $url,
                        'sentence' => mb_substr(strip_tags($v['sentence']), 0, PRINTABLES_SENTENCE),
                        'comments' => mb_substr(strip_tags($v['comments']), 0, 2000),
                        'pricing' => $v['pricing'],
                        'log' => [],
                    ];
                    file_put_contents(printablesIconPath($p['id']), $png, LOCK_EX);
                    $all = printablesAll();
                    $all[] = $p;
                    printablesSaveAll($all);
                    if (function_exists('chirpCount')) chirpCount(['printables_request' => 1]);
                    $base = 'https://' . ($_SERVER['HTTP_HOST'] ?? 'playchirp.com');
                    printablesMail('support@playchirp.com', 'New Printable Partner request: ' . $p['shop'],
                        "{$p['shop']} would like to be a Printable Partner.\n\nSentence: {$p['sentence']}\nShop: {$p['url']}\nPrintables: " . PRINTABLES_PRICING[$p['pricing']] . "\nFrom: " . ($p['name'] !== '' ? $p['name'] . ' ' : '') . "<{$p['email']}>\n" . ($p['comments'] !== '' ? "Comments: {$p['comments']}\n" : '') . "\nSee the icon and approve or decline it in Chirp Internal: {$base}/admin?view=printables");
                    printablesMail($p['email'], 'We got your Printable Partner request',
                        'Hi ' . printablesFirst($p['name']) . ",\n\nThanks for sending {$p['shop']} to be a Printable Partner on Chirp. We’ll email you as soon as your shop is on the page.\n\nIf you need to change anything in the meantime, just reply to this email.\n\nLisa, Chirp Support\nhttps://playchirp.com/printables/");
                    $done = true;
                }
            }
        }
    }

    // Partner grid
    $grid = '';
    foreach ($live as $p) {
        $grid .= '<li class="pp"><a href="' . $h($p['url']) . '" target="_blank" rel="noopener">'
            . '<img src="/printables/?icon=' . $h($p['id']) . '&amp;v=' . (int) ($p['updated'] ?? 0) . '" width="72" height="72" alt="" loading="lazy">'
            . '<span class="pt"><b>' . $h($p['shop']) . '</b><span>' . $h($p['sentence']) . '</span><span class="go">Visit shop <span aria-hidden="true">↗</span></span></span></a></li>';
    }
    $n = count($live);
    $spots = PRINTABLES_MAX - $n;
    $gridBlock = $n
        ? '<p class="count"><b>' . $n . '</b> of ' . PRINTABLES_MAX . ' spots filled' . ($spots > 0 ? ' · ' . $spots . ' still open' : '') . '</p><ul class="grid">' . $grid . '</ul>'
        : '<div class="empty"><img src="/mascot-128.png" width="64" height="64" alt=""><div><b>The first shops are being added now.</b><span>All ' . PRINTABLES_MAX . ' spots are open. If you make printables, we’d love to hear from you.</span><a class="btn sm" href="#join">Join as a partner</a></div></div>';

    // Join form
    if ($blocked) {
        $form = '<div class="ok"><h3>This request wasn’t sent</h3><p>' . $h(pitchBlockedMessage()) . '</p></div>';
    } elseif ($done) {
        $form = '<div class="ok" role="status"><h3>Thank you! Your request is in.</h3><p>We’ll email you as soon as your shop is on the page. If you don’t see our email, check your spam folder.</p><p><a class="btn" href="/printables/">Back to Printable Partners</a></p></div>';
    } elseif ($full) {
        $form = '<div class="ok"><h3>All 100 spots are filled for now</h3><p>Thank you for your interest. When a spot opens up, we’ll share it here. You can also email support@playchirp.com to be told first.</p></div>';
    } else {
        $form = ($err !== '' ? '<p class="bad" role="alert">' . $h($err) . '</p>' : '')
            . '<form method="post" enctype="multipart/form-data" id="ppform">'
            . '<input type="hidden" name="MAX_FILE_SIZE" value="' . PRINTABLES_MAX_BYTES . '">'
            . '<div class="two"><label>Shop name<input name="shop" required maxlength="60" value="' . $h($v['shop']) . '" autocomplete="organization"></label>'
            . '<label>Link to your shop<input name="url" type="url" required maxlength="300" placeholder="https://" value="' . $h($v['url']) . '" inputmode="url"></label></div>'
            . '<label>One short sentence about your printables<input name="sentence" id="pps" required maxlength="' . PRINTABLES_SENTENCE . '" value="' . $h($v['sentence']) . '" placeholder="Calm-down cards, mood journals and planners for busy weeks.">'
            . '<span class="hint"><span id="ppn">' . (PRINTABLES_SENTENCE - mb_strlen($v['sentence'])) . '</span> characters left</span></label>'
            . '<fieldset class="price"><legend>Are your printables free, paid or both?</legend><div class="opts">' . implode('', array_map(fn($k, $l) => '<label><input type="radio" name="pricing" value="' . $k . '"' . ($v['pricing'] === $k ? ' checked' : '') . ' required> ' . $l . '</label>', array_keys(PRINTABLES_PRICING), ['Free', 'Paid', 'Both'])) . '</div></fieldset>'
            . '<div class="iconrow"><div class="prev" aria-hidden="true"><img id="ppimg" alt="" width="72" height="72" hidden><span id="ppph">72 × 72</span></div>'
            . '<label class="file">Square icon or logo<input type="file" name="icon" id="ppfile" accept="image/png,image/jpeg,image/webp" required><span class="hint">PNG, JPG or WebP, square, at least 72 × 72 pixels (144 × 144 or larger looks sharpest), up to 3 MB.</span></label></div>'
            . '<div class="two"><label>Your name <span class="opt">(optional)</span><input name="name" maxlength="80" value="' . $h($v['name']) . '" autocomplete="name"></label>'
            . '<label>Your email<input type="email" name="email" required maxlength="200" value="' . $h($v['email']) . '" autocomplete="email"><span class="hint">Only to tell you when you’re on the page. Never shown.</span></label></div>'
            . '<label>Anything else you’d like us to know? <span class="opt">(optional)</span><textarea name="comments" rows="3" maxlength="2000">' . $h($v['comments']) . '</textarea></label>'
            . '<div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>'
            . '<label class="check"><input type="checkbox" name="agree" value="1"' . (!empty($_POST['agree']) ? ' checked' : '') . ' required><span>This is my shop, the icon is mine to share, and Chirp may show the icon, name, sentence and link on this page.</span></label>'
            . '<button class="btn">Send for review</button>'
            . '<p class="small">' . $h(pitchNote()) . '</p></form>';
    }

    $desc = 'Printable shops we love: planners, journals, calm-down cards and worksheets for everyday life. We’re seeking 100 DBT printables partners to feature, free.';
    $og = function_exists('chirpOgTags') ? chirpOgTags(PRINTABLES_URL, 'Printable Partners · Chirp', $desc, is_file(dirname(__DIR__) . '/og/chirp-og-printables.png') ? 'chirp-og-printables.png' : 'chirp-og.png', 'Chirp Printable Partners') : '';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Printable Partners · Chirp</title><meta name="description" content="' . $h($desc) . '"><link rel="canonical" href="' . PRINTABLES_URL . '">'
        . '<link rel="icon" href="/chirp-icon-v3.ico"><link rel="preload" href="/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>' . $og
        . '<style>' . printablesCss() . '</style></head><body>'
        . '<header class="bar"><div class="in"><a class="brand" href="/"><img src="/mascot-128.png" width="32" height="32" alt="">Chirp</a><a class="barlink" href="#join">Join as a partner</a></div></header>'
        . '<main>'
        . '<section class="hero"><p class="eyebrow">Printable Partners</p><h1>Printables that make everyday life a little easier</h1>'
        . '<p class="lead">Some of the best support comes on paper. These talented shops make planners, journals, calm-down cards and worksheets that help with the same things Chirp does: calmer days, kinder self-talk and steadier routines.</p>'
        . '<div class="seek"><p><b>We’re seeking ' . PRINTABLES_MAX . ' DBT printables partners to feature on our website.</b> If you make DBT worksheets, skill cards, diary cards or planners, we’d love to add your shop to this page, free of charge.</p><a class="btn sm" href="#join">Join as a partner</a></div></section>'
        . '<section class="list" aria-label="Printable partner shops">' . $gridBlock . '<p class="note">Printable Partners are independent shops. Chirp isn’t paid to list them and doesn’t sell their products.</p></section>'
        . '<section class="join" id="join"><div class="joinhead"><h2>Make DBT printables? Join us.</h2>'
        . '<p>Get a free spot on this page with your icon, one sentence and a link to your shop. We have room for ' . PRINTABLES_MAX . ' DBT printables shops in all.</p>'
        . '<ul class="looks"><li><b>Your own work,</b> kind and useful in daily life</li><li><b>Right for ages 13 and up,</b> with no medical or therapy claims</li><li><b>Free, always.</b> No fees and no catch</li></ul></div>'
        . '<div class="card">' . $form . '</div></section>'
        . '</main>' . chirpSiteFooter('inline')
        . '<script nonce="' . $nonce . '">' . printablesJs() . '</script></body></html>';
    exit;
}

function printablesCss(): string
{
    return '@font-face{font-family:Figtree;src:url(/fonts/figtree.woff2) format("woff2");font-weight:300 900;font-display:swap}'
        . '*{box-sizing:border-box}body{margin:0;background:#FBF6EC;color:#14121F;font:16px/1.35 Figtree,"Segoe UI",system-ui,sans-serif}'
        . 'h1,h2,h3{line-height:1.2;text-wrap:balance;margin:0}p,li{text-wrap:pretty}a{color:inherit}'
        . '.bar{position:sticky;top:0;z-index:5;background:#FBF6EC;border-bottom:1px solid #EFE6D4}.bar .in{max-width:1040px;margin:0 auto;padding:10px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px}'
        . '.brand{display:flex;align-items:center;gap:8px;font-weight:800;font-size:21px;text-decoration:none}.barlink{font-weight:700;font-size:15px;text-decoration:none;border:2px solid #14121F;border-radius:999px;padding:7px 14px;background:#fff}'
        . 'main{max-width:1040px;margin:0 auto;padding:0 16px 48px}'
        . '.hero{padding:28px 0 8px;max-width:760px}.eyebrow{display:inline-block;margin:0 0 10px;font-weight:800;font-size:13px;letter-spacing:.06em;text-transform:uppercase;color:#8A4B08;background:#FFE9A8;border-radius:8px;padding:4px 10px}'
        . 'h1{font-size:clamp(28px,5vw,42px);margin-bottom:12px}.lead{font-size:18px;color:#3D3A48;margin:0}'
        . '.seek{display:flex;gap:16px;align-items:center;margin-top:18px;padding:14px 18px;background:#FFF6D6;border:2px solid #F2C94C;border-radius:14px}.seek p{margin:0;font-size:16px;color:#3D3A48}.seek b{color:#14121F}.seek .btn{flex:none}@media (max-width:640px){.seek{flex-direction:column;align-items:flex-start}}'
        . '.list{margin-top:22px}.count{margin:0 0 12px;color:#3D3A48;font-size:15px}.count b{color:#14121F}'
        . '.grid{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:12px}'
        . '.pp a{display:flex;gap:14px;align-items:flex-start;background:#fff;border:1px solid #EFE6D4;border-radius:16px;padding:14px;text-decoration:none;height:100%;transition:border-color .15s,transform .15s}'
        . '.pp a:hover,.pp a:focus-visible{border-color:#14121F;transform:translateY(-1px)}.pp img{width:72px;height:72px;flex:0 0 72px;border-radius:12px;object-fit:cover;background:#F4EEE2}'
        . '.pt{display:flex;flex-direction:column;gap:3px;min-width:0}.pt b{font-size:17px;overflow-wrap:anywhere}.pt>span{color:#3D3A48;font-size:15px}.pt .go{color:#14121F;font-weight:700;font-size:14px;margin-top:2px}'
        . '.empty{display:flex;gap:16px;align-items:center;background:#fff;border:2px dashed #E2D6BE;border-radius:18px;padding:18px}.empty div{display:flex;flex-direction:column;gap:6px;align-items:flex-start}.empty span{color:#3D3A48}'
        . '.note{font-size:14px;color:#625F6E;margin:14px 0 0}'
        . '.join{margin-top:36px;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.35fr);gap:24px;align-items:start}'
        . '.joinhead h2{font-size:clamp(24px,3.6vw,32px);margin-bottom:10px}.joinhead p{margin:0 0 14px;color:#3D3A48;font-size:17px}'
        . '.looks{list-style:none;margin:0;padding:0;display:grid;gap:8px}.looks li{background:#EAF4FF;border-radius:12px;padding:10px 12px;font-size:15px}.looks li:nth-child(2){background:#EAF7EE}.looks li:nth-child(3){background:#FFF4D6}'
        . '.card{background:#fff;border:1px solid #EFE6D4;border-radius:20px;padding:20px}'
        . 'label{display:block;font-weight:700;margin:0 0 14px}.opt{font-weight:400;color:#625F6E}.hint{display:block;font-weight:400;font-size:13px;color:#625F6E;margin-top:4px}'
        . 'input,textarea{display:block;width:100%;margin-top:6px;font:inherit;padding:11px 13px;border:2px solid #14121F;border-radius:12px;background:#fff}textarea{resize:vertical}'
        . 'input[type=file]{padding:9px;border-style:dashed}.two{display:grid;grid-template-columns:1fr 1fr;gap:0 12px}'
        . '.iconrow{display:flex;gap:14px;align-items:flex-start}.iconrow .file{flex:1}.prev{flex:0 0 72px;width:72px;height:72px;margin-top:26px;border-radius:12px;background:#F4EEE2;border:2px dashed #E2D6BE;display:grid;place-items:center;font-size:11px;color:#625F6E;overflow:hidden}.prev img{width:72px;height:72px;object-fit:cover}'
        . '.price{border:0;padding:0;margin:0 0 14px}.price legend{font-weight:700;padding:0;margin:0 0 6px}.price .opts{display:flex;gap:10px;flex-wrap:wrap}.price label{display:flex;align-items:center;gap:8px;margin:0;font-weight:600;border:2px solid #14121F;border-radius:12px;padding:9px 16px;cursor:pointer}.price label:has(input:checked){background:#FFF4D6}.price input{width:18px;height:18px;margin:0}.check{display:flex;gap:10px;align-items:flex-start;font-weight:600;font-size:15px}.check input{width:20px;height:20px;margin:1px 0 0;flex:0 0 20px}'
        . '.btn{display:inline-block;background:#FFCD05;color:#14121F;font-weight:800;border:0;border-radius:999px;padding:13px 26px;font-size:16px;text-decoration:none;cursor:pointer}.btn.sm{padding:9px 16px;font-size:15px}'
        . '.bad{color:#B3230C;font-weight:700;margin:0 0 12px}.small{font-size:13px;color:#625F6E;margin:12px 0 0}.hp{position:absolute;left:-9999px}.ok h3{font-size:22px;margin-bottom:8px}.ok p{margin:0 0 10px}'
        . '@media (max-width:760px){.join{grid-template-columns:1fr}.two{grid-template-columns:1fr}.grid{grid-template-columns:1fr}.lead{font-size:17px}.hero{padding-top:20px}}';
}

function printablesJs(): string
{
    return '(function(){var s=document.getElementById("pps"),n=document.getElementById("ppn");'
        . 'if(s&&n){var u=function(){n.textContent=' . PRINTABLES_SENTENCE . '-s.value.length};s.addEventListener("input",u);u()}'
        . 'var f=document.getElementById("ppfile"),i=document.getElementById("ppimg"),p=document.getElementById("ppph");'
        . 'if(f&&i){f.addEventListener("change",function(){var x=f.files&&f.files[0];if(!x){i.hidden=true;p.hidden=false;return}'
        . 'i.src=URL.createObjectURL(x);i.hidden=false;p.hidden=true})}})();';
}

// ---------- Chirp Internal (Printable partners) ----------

function printablesFind(array $all, string $id): ?int
{
    foreach ($all as $i => $p) if (($p['id'] ?? '') === $id) return $i;
    return null;
}

function printablesAdminPost(): string
{
    $do = (string) ($_POST['do'] ?? '');
    $all = printablesAll();
    $i = printablesFind($all, (string) ($_POST['id'] ?? ''));
    if ($i === null) return 'That shop wasn’t found.';
    $p = &$all[$i];
    $now = time();
    if (in_array($do, ['printables_save', 'printables_approve'], true)) {
        // Owner may tidy the name, sentence or link before approving.
        $shop = trim((string) ($_POST['shop'] ?? $p['shop']));
        $sentence = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['sentence'] ?? $p['sentence'])));
        $url = printablesCleanUrl((string) ($_POST['url'] ?? $p['url']));
        if ($shop === '' || $sentence === '' || $url === '') return 'The shop name, sentence and a working link are all needed.';
        $p['shop'] = mb_substr(strip_tags($shop), 0, 60);
        $p['sentence'] = mb_substr(strip_tags($sentence), 0, PRINTABLES_SENTENCE);
        $p['url'] = $url;
        if (isset($_POST['pricing'])) $p['pricing'] = isset(PRINTABLES_PRICING[$_POST['pricing']]) ? (string) $_POST['pricing'] : '';
        $p['updated'] = $now;
    }
    if ($do === 'printables_save') { printablesSaveAll($all); return 'Saved.'; }
    if ($do === 'printables_approve') {
        if (count(printablesLive()) >= PRINTABLES_MAX && $p['status'] !== 'live') return 'All ' . PRINTABLES_MAX . ' spots are filled. Take a shop off the page first.';
        $max = 0;
        foreach ($all as $q) if (($q['status'] ?? '') === 'live') $max = max($max, (int) ($q['pos'] ?? 0));
        $wasLive = $p['status'] === 'live';
        $p['status'] = 'live';
        if (!$wasLive) $p['pos'] = $max + 1;
        $p['log'][] = ['t' => $now, 'text' => 'Approved and put on the page'];
        printablesSaveAll($all);
        $sent = false;
        if (!$wasLive && filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
            $sent = printablesMail($p['email'], 'You’re on Chirp’s Printable Partners page',
                'Hi ' . printablesFirst($p['name']) . ",\n\nGood news: {$p['shop']} is now on Chirp’s Printable Partners page:\n" . PRINTABLES_URL . "\n\nThank you for making things that help people with their everyday lives. If you’d like to, you’re welcome to link to the page from your shop or website, so more people can find both of us.\n\nIf anything on your listing needs changing, just reply to this email.\n\nLisa, Chirp Support");
        }
        return $p['shop'] . ' is on the page' . ($sent ? ', and we emailed ' . $p['email'] . ' to let them know.' : '.');
    }
    if ($do === 'printables_decline') {
        $p['status'] = 'declined';
        $p['log'][] = ['t' => $now, 'text' => 'Declined'];
        printablesSaveAll($all);
        $note = trim((string) ($_POST['note'] ?? ''));
        if (!empty($_POST['tell']) && filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
            printablesMail($p['email'], 'About your Printable Partner request',
                'Hi ' . printablesFirst($p['name']) . ",\n\nThank you for sending {$p['shop']} to be a Printable Partner. We aren’t able to add your shop to the page right now." . ($note !== '' ? "\n\n" . mb_substr($note, 0, 1500) : '') . "\n\nWe really appreciate you thinking of Chirp, and we wish you all the best with your shop.\n\nLisa, Chirp Support");
            return 'Declined, and we emailed ' . $p['email'] . '.';
        }
        return 'Declined. No email was sent.';
    }
    if ($do === 'printables_remove') {
        $p['status'] = 'declined';
        $p['log'][] = ['t' => $now, 'text' => 'Taken off the page'];
        printablesSaveAll($all);
        return $p['shop'] . ' was taken off the page. It’s kept under Declined in case you want it back.';
    }
    if ($do === 'printables_restore') {
        $p['status'] = 'waiting';
        $p['log'][] = ['t' => $now, 'text' => 'Moved back to Waiting'];
        printablesSaveAll($all);
        return $p['shop'] . ' is back in Waiting for review.';
    }
    if ($do === 'printables_delete') {
        array_splice($all, $i, 1);
        printablesSaveAll($all);
        @unlink(printablesIconPath((string) ($_POST['id'] ?? '')));
        return 'Deleted for good.';
    }
    if ($do === 'printables_move') {
        $live = printablesLive();
        $ids = array_column($live, 'id');
        $k = array_search($p['id'], $ids, true);
        $j = $k + (($_POST['dir'] ?? '') === 'up' ? -1 : 1);
        if ($k === false || $j < 0 || $j >= count($ids)) return '';
        [$ids[$k], $ids[$j]] = [$ids[$j], $ids[$k]];
        foreach ($all as &$q) { $pos = array_search($q['id'], $ids, true); if ($pos !== false) $q['pos'] = $pos + 1; }
        unset($q);
        printablesSaveAll($all);
        return 'Order saved.';
    }
    return '';
}

function printablesIconData(string $id): string
{
    $f = printablesIconPath($id);
    return is_file($f) ? 'data:image/png;base64,' . base64_encode((string) file_get_contents($f)) : '';
}

/** Every submission as spreadsheet rows (Google Sheet tab + CSV download). */
function printablesSheetRows(): array
{
    $status = ['waiting' => 'Waiting', 'live' => 'On the page', 'declined' => 'Declined'];
    $rows = [['Status', 'Shop', 'Link', 'Sentence', 'Free or paid', 'Name', 'Email', 'Comments', 'Sent', 'Last updated']];
    $all = printablesAll();
    usort($all, fn($a, $b) => strcmp((string) ($b['created'] ?? ''), (string) ($a['created'] ?? '')));
    $d = fn($t) => $t ? date('Y-m-d H:i', is_numeric($t) ? (int) $t : strtotime((string) $t)) : '';
    foreach ($all as $p) {
        $rows[] = [$status[$p['status'] ?? ''] ?? ($p['status'] ?? ''), $p['shop'] ?? '', $p['url'] ?? '', $p['sentence'] ?? '',
            PRINTABLES_PRICING[$p['pricing'] ?? ''] ?? '', $p['name'] ?? '', $p['email'] ?? '', $p['comments'] ?? '', $d($p['created'] ?? ''), $d($p['updated'] ?? '')];
    }
    return $rows;
}

/** The Facebook invitation, ready to copy (owner posts it on the Chirp Page). */
const PRINTABLES_FB_POST = "Do you make printables? We’d love to meet you. 💛\n\nSo many of you make printables that help: planners, mood journals, calm-down cards, worksheets and gentle reminders that get people through their days.\n\nSo we’re making a Printable Partners page on playchirp.com, with room for 100 printable shops and sites. Each partner gets a spot with their square icon, one sentence about what they make, and a link to their shop. It’s free, with no fees and no catch.\n\nIf that sounds like you, send us your shop here:\n👉 playchirp.com/printables\n\nAnd if you know a printable maker who would love this, please tag them or share this post. 🐦\n\n#printables #printableplanner #etsyshop #smallbusiness #mentalwellness #selfcare";

function printablesAdminView(string $notice): string
{
    $h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    $csrf = '<input type="hidden" name="csrf" value="' . $h($_SESSION['csrf'] ?? '') . '">';
    $c = printablesCounts();
    $tab = (string) ($_GET['tab'] ?? 'waiting');
    if (!in_array($tab, ['waiting', 'live', 'declined'], true)) $tab = 'waiting';
    $o = hubIntro('Printable partners', 'Printable shops ask to be listed on <a href="/printables/" target="_blank" rel="noopener">playchirp.com/printables</a>. Nothing goes on the page until you approve it here. When you approve a shop, Chirp emails them that they’re on the page.');
    if ($notice !== '') $o .= '<div class="okmsg" role="status">' . $h($notice) . '</div>';
    $o .= '<div class="grid">'
        . '<div class="card tone-yellow"><div class="k">Waiting for you</div><div class="big">' . $c['waiting'] . '</div><div class="sub">to approve or decline</div></div>'
        . '<div class="card tone-mint"><div class="k">On the page</div><div class="big">' . $c['live'] . '</div><div class="sub">of ' . PRINTABLES_MAX . ' spots</div></div>'
        . '<div class="card tone-blush"><div class="k">Declined or removed</div><div class="big">' . $c['declined'] . '</div><div class="sub">kept, not shown</div></div></div>';
    $o .= '<div class="chips" style="margin-top:14px">';
    foreach (['waiting' => 'Waiting (' . $c['waiting'] . ')', 'live' => 'On the page (' . $c['live'] . ')', 'declined' => 'Declined (' . $c['declined'] . ')'] as $k => $l) {
        $o .= '<a class="chip" href="/admin?view=printables&amp;tab=' . $k . '"' . ($k === $tab ? ' style="background:#14121f;color:#fff"' : '') . '>' . $h($l) . '</a>';
    }
    if (function_exists('opsSheetUrl') && isset(OPS_SHEET_TABS['printables'])) $o .= '<a class="chip" href="' . $h(opsSheetUrl('printables', opsSheetToken(true))) . '" download="chirp-printable-partners.csv">Download spreadsheet (CSV)</a>';
    $o .= '<a class="chip" href="#fbpost">Facebook invitation</a><a class="chip" href="/printables/" target="_blank" rel="noopener">Open the page ↗</a></div>';

    $list = $tab === 'live' ? printablesLive() : array_values(array_filter(printablesAll(), fn($p) => $p['status'] === $tab));
    if ($tab !== 'live') usort($list, fn($a, $b) => $b['created'] <=> $a['created']);
    foreach ($list as $idx => $p) {
        $id = '<input type="hidden" name="id" value="' . $h($p['id']) . '">';
        $when = function_exists('opsDate') ? opsDate((int) $p['created'], 'M j, g:i a') : date('M j, g:i a', (int) $p['created']);
        $o .= '<article class="card" style="margin-top:12px"><div style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap">'
            . '<img src="' . printablesIconData($p['id']) . '" width="72" height="72" alt="Icon for ' . $h($p['shop']) . '" style="border-radius:12px;border:1px solid var(--hair);flex:0 0 72px">'
            . '<div style="flex:1;min-width:220px"><h3 style="margin:0 0 4px">' . $h($p['shop']) . '</h3><div>' . $h($p['sentence']) . '</div>'
            . '<div class="sub" style="margin-top:6px"><b>Printables:</b> ' . $h(PRINTABLES_PRICING[$p['pricing'] ?? ''] ?? 'Not asked yet') . '</div>'
            . '<div class="sub"><a href="' . $h($p['url']) . '" target="_blank" rel="noopener noreferrer">' . $h($p['url']) . ' ↗</a></div>'
            . '<div class="sub">' . ($p['email'] !== '' ? $h(trim($p['name'] . ' <' . $p['email'] . '>')) . ' · sent ' . $h($when) : 'Added by Chirp · ' . $h($when)) . '</div></div></div>';
        if ($p['comments'] !== '') $o .= '<blockquote style="margin:10px 0 0;padding:10px 12px;background:var(--page);border-left:4px solid var(--ink);border-radius:10px;white-space:pre-wrap">' . $h($p['comments']) . '</blockquote>';
        if ($tab !== 'declined') {
            $o .= '<details style="margin-top:10px"><summary class="sub" style="cursor:pointer">Change the name, sentence, link or free/paid</summary><form method="post" style="margin-top:8px">' . $csrf . $id . '<input type="hidden" name="do" value="printables_save">'
                . '<label>Shop name<input class="field" name="shop" maxlength="60" value="' . $h($p['shop']) . '"></label>'
                . '<label>Sentence (up to ' . PRINTABLES_SENTENCE . ' characters)<input class="field" name="sentence" maxlength="' . PRINTABLES_SENTENCE . '" value="' . $h($p['sentence']) . '"></label>'
                . '<label>Shop link<input class="field" name="url" value="' . $h($p['url']) . '"></label>'
                . '<label>Free or paid<select class="field" name="pricing"><option value="">Not sure</option>' . implode('', array_map(fn($k, $l) => '<option value="' . $k . '"' . (($p['pricing'] ?? '') === $k ? ' selected' : '') . '>' . $l . '</option>', array_keys(PRINTABLES_PRICING), PRINTABLES_PRICING)) . '</select></label><button class="btn ghost sm">Save changes</button></form></details>';
        }
        $o .= '<div class="row" style="gap:8px;flex-wrap:wrap;margin-top:12px;align-items:center">';
        if ($tab === 'waiting') {
            $o .= '<form method="post">' . $csrf . $id . '<input type="hidden" name="do" value="printables_approve"><button class="btn">✓ Approve and put on the page</button></form>'
                . '<details><summary class="btn ghost" style="list-style:none;cursor:pointer">Decline…</summary><form method="post" style="margin-top:8px;max-width:520px">' . $csrf . $id . '<input type="hidden" name="do" value="printables_decline">'
                . '<label style="display:flex;gap:6px;align-items:center;font-weight:600"><input type="checkbox" name="tell" value="1" checked> Send them a kind “not right now” email</label>'
                . '<label>Add a line to that email <span class="sub">(optional)</span><input class="field" name="note" placeholder="For example: we’re only listing printables made for everyday life, not school subjects."></label><button class="btn ghost sm">Decline</button></form></details>';
        } elseif ($tab === 'live') {
            $o .= '<form method="post">' . $csrf . $id . '<input type="hidden" name="do" value="printables_move"><input type="hidden" name="dir" value="up"><button class="btn ghost sm"' . ($idx === 0 ? ' disabled' : '') . ' title="Move up">↑ Up</button></form>'
                . '<form method="post">' . $csrf . $id . '<input type="hidden" name="do" value="printables_move"><input type="hidden" name="dir" value="down"><button class="btn ghost sm"' . ($idx === count($list) - 1 ? ' disabled' : '') . ' title="Move down">↓ Down</button></form>'
                . '<form method="post">' . $csrf . $id . '<input type="hidden" name="do" value="printables_remove"><button class="btn ghost sm">Take off the page</button></form>';
        } else {
            $o .= '<form method="post">' . $csrf . $id . '<input type="hidden" name="do" value="printables_restore"><button class="btn ghost sm">Move back to Waiting</button></form>'
                . '<form method="post">' . $csrf . $id . '<input type="hidden" name="do" value="printables_delete"><button class="btn ghost sm">Delete for good</button></form>';
        }
        $o .= '</div></article>';
    }
    if (!$list) $o .= '<div class="card" style="margin-top:12px"><p>' . ['waiting' => 'Nothing waiting. New requests show up here, and you get an email at support@ for each one.', 'live' => 'No shops on the page yet. Approve one from Waiting and it appears right away.', 'declined' => 'Nothing declined.'][$tab] . '</p></div>';

    $o .= '<h2 id="fbpost" style="margin-top:28px">Facebook invitation</h2><p class="sub">Post this on the Chirp Facebook Page to invite printable makers. It works on Instagram and Threads too.</p>'
        . '<div class="cards"><article class="card item tone-yellow">' . hubCopy(PRINTABLES_FB_POST, 'Copy post') . '</article></div>';
    return $o;
}
