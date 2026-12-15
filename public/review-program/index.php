<?php
// playchirp.com/review-program : the Mental Health Professional Review Program.
// Linked from the site footer only (owner, 2026-12-15), not the main menu. People ask to join with the
// five-question form (owner, 2026-12-15); requests land in Chirp Internal > Review program as Interested.
declare(strict_types=1);
require_once __DIR__ . '/../api/site-footer.php';
require_once __DIR__ . '/../api/auth-lib.php';
require_once __DIR__ . '/../api/review-lib.php';
$apply = reviewApplyHandle();
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; script-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
$title = 'Mental Health Professional Review Program · Chirp';
$desc = 'Mental health professionals: use Chirp, a DBT skills app, free for three months and share your honest feedback. Places are limited: ask to join today.';
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $title . '</title>'
    . '<meta name="description" content="' . $desc . '"><link rel="canonical" href="https://playchirp.com/review-program/"><link rel="icon" href="/chirp-icon-v3.ico">'
    . '<meta property="og:title" content="Join the Mental Health Professional Review Program"><meta property="og:description" content="' . $desc . '"><meta property="og:image" content="https://playchirp.com/og/chirp-og-review-program.png"><meta property="og:url" content="https://playchirp.com/review-program/"><meta name="twitter:card" content="summary_large_image">'
    . '<style>*{box-sizing:border-box}body{margin:0;background:#FBF6EC;color:#14121F;font:16px/1.4 Figtree,"Segoe UI",system-ui,sans-serif}'
    . 'header{background:#FBF6EC;border-bottom:1px solid #EFE6D4}header a{display:flex;align-items:center;gap:8px;font-weight:800;font-size:22px;color:#14121F;text-decoration:none;max-width:760px;margin:0 auto;padding:12px 16px}'
    . 'main{max-width:760px;margin:0 auto;padding:26px 16px 48px}.k{font-size:13px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#0B5E37;margin:0 0 8px}'
    . 'h1{font-size:clamp(28px,6vw,40px);line-height:1.15;margin:0 0 10px}.lead{font-size:18px;color:#3D3A48;margin:0 0 20px;max-width:620px}'
    . '.card{background:#fff;border:1px solid #EFE6D4;border-radius:20px;padding:20px;margin:0 0 14px}h2{font-size:20px;line-height:1.2;margin:0 0 10px}'
    . 'ul.ticks{list-style:none;margin:0;padding:0;display:grid;gap:10px}ul.ticks li{display:flex;gap:12px;align-items:flex-start}ul.ticks b.t{flex:none;width:26px;height:26px;border-radius:7px;background:#0B5E37;color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:15px}'
    . '.ask{background:#FFF4C2;border:0}.f{display:grid;gap:12px;margin-top:12px}.f label{display:grid;gap:5px;font-weight:700;font-size:15px}.f input,.f select{font:inherit;font-weight:400;width:100%;padding:11px 13px;border:2px solid #14121F;border-radius:12px;background:#fff;color:#14121F}.f input:focus,.f select:focus{outline:3px solid #0B5E37;outline-offset:1px}.f label,.ask p{text-wrap:balance}.hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}.btn{justify-self:start;background:#14121F;color:#fff;font:inherit;font-weight:800;border:0;border-radius:12px;padding:13px 24px;cursor:pointer}.err{background:#FFEDE8;border-radius:12px;padding:10px 12px;font-weight:700}.small{font-size:14px;color:#625F6E}p{margin:0 0 10px}p,li span,h1,.lead{text-wrap:pretty}</style></head><body>'
    . '<header><a href="/"><img src="/mascot-128.png" width="34" height="34" alt="">Chirp</a></header><main>'
    . '<p class="k">For mental health professionals</p><h1>Join the Mental Health Professional Review Program</h1>'
    . '<p class="lead">Use Chirp, our DBT skills app, free for three months, and tell us honestly what you think. Your feedback shapes how Chirp teaches skills to the people who need them most.</p>'
    . '<section class="card"><h2>What you get, and what we ask</h2><ul class="ticks">'
    . '<li><b class="t">✓</b><span>A free Chirp account for three months. Use it for yourself, the way any member would.</span></li>'
    . '<li><b class="t">✓</b><span>A short, frank feedback form at the end of each month, about 10 minutes each.</span></li>'
    . '<li><b class="t">✓</b><span>A chance to help more people practice DBT skills in everyday life, including people who can’t easily get to DBT.</span></li></ul></section>'
    . '<section class="card"><h2>Who it’s for</h2><p>Therapists, counselors, social workers, psychologists, peer support specialists and others who work in mental health or a related helping role. You don’t need to be a DBT specialist.</p></section>'
    . '<section class="card"><h2>How to join</h2><p>Places are limited, and not every request can be offered a place. Tell us a little about you and your work below. If it’s a good fit, we’ll email you the program terms. You’re in once you agree to them and we confirm your start date.</p></section>'
    . reviewApplyHtml($apply)
    . '<p class="small">Chirp is an educational skills app for ages 13 and up. It is not therapy, a medical service or a crisis service. Questions? Email support@playchirp.com. After three months you can keep using Chirp on a monthly or yearly plan if you’d like to.</p>'
    . '</main>' . chirpSiteFooter('inline') . '</body></html>';
