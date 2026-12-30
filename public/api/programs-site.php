<?php
// Chirp programs (owner 2026-12-04): /families, /education, /frontline, /work, /campus and the
// /programs overview. Each folder's index.php sets page=audience and requires pro.php, like /clinicians.
// Two ways in, both reusing what exists:
//  - Free year of Chirp Pro (Education, Frontline, Campus): the Clinician Program application with a
//    track, posted to /pro do=apply. Lands in Chirp Internal > Chirp Pro clinicians, approved by hand.
//  - Request setup for organizations (all five): posted to /pro do=prequest, lands in the partner
//    pipeline (Chirp Internal > Partners) and the partners@ inbox. Billing uses group codes or /plus prices.
// Never show promo or free codes here.
declare(strict_types=1);
defined('CHIRP_PRO') || exit;
require_once __DIR__ . '/programs-content.php';
require_once __DIR__ . '/og-lib.php';
require_once __DIR__ . '/offer-lib.php';

function apH(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }

function apUrl(string $key): string { return 'https://playchirp.com/' . ($key === 'hub' ? 'programs' : $key); }

function apHead(string $title, string $desc, string $key): string
{
    // These pages only mention Chirp's own free trial, so show the length on offer today.
    // Started here, never at the top of the file: pro.php loads this file on Chirp Pro pages too, and Pro's trial stays 14 days.
    ob_start(fn(string $html): string => chirpTrialText($html));
    $v = PRO_VERSION;
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header_remove('X-Robots-Tag');
    $img = $key === 'hub' ? 'chirp-og-programs.png' : 'chirp-og-' . $key . '.png';
    $url = apUrl($key);
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
        . '<meta name="theme-color" content="#ffffff"><title>' . apH($title) . '</title><meta name="description" content="' . apH($desc) . '">'
        . chirpOgTags($url, $title, $desc, $img, $title) . '<link rel="canonical" href="' . apH($url) . '">'
        . '<link rel="icon" href="/icon-192.png?v=3">'
        . '<link rel="preload" href="/fonts/baloo2.woff2" as="font" type="font/woff2" crossorigin><link rel="preload" href="/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>'
        . '<link rel="stylesheet" href="/pro?asset=css&amp;v=' . $v . '"><link rel="stylesheet" href="/pro?asset=sitecss&amp;v=' . $v . '"></head>';
}

function apTop(string $key, string $btn = ''): string
{
    $nav = '';
    foreach (AP_PROGRAMS as $k => $p) {
        $label = ['families' => 'Families', 'education' => 'Education', 'frontline' => 'Frontline', 'work' => 'Work', 'campus' => 'Campus'][$k];
        $nav .= '<a href="/' . $k . '"' . ($k === $key ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    }
    return '<header class="lp-top"><a class="brand" href="/" aria-label="Chirp home"><img src="/mascot-128.png" alt="" width="34" height="34"><span class="word">Chirp</span></a>'
        . '<nav class="lp-nav ap-nav" aria-label="Chirp programs"><a href="/programs"' . ($key === 'hub' ? ' aria-current="page"' : '') . '>All programs</a>' . $nav . '</nav>'
        . '<div class="lp-acts">' . $btn . '</div></header>';
}

/** Program chooser shown on phones (the top nav is hidden there). */
function apPhoneNav(string $key): string
{
    $o = '<nav class="ap-chips" aria-label="Other Chirp programs">';
    foreach (AP_PROGRAMS as $k => $p) if ($k !== $key) $o .= '<a href="/' . $k . '">' . apH($p['emoji'] . ' ' . $p['name']) . '</a>';
    return $o . '</nav>';
}

function apFoot(): string
{
    require_once __DIR__ . '/site-footer.php';
    return chirpSiteFooter('link') . proTidyScript();
}

function apList(array $items): string
{
    return '<ul>' . implode('', array_map(fn($i) => '<li>' . apH($i) . '</li>', $items)) . '</ul>';
}

/** A finished-state card (thank you, not eligible). */
function apStatus(string $key, string $emoji, string $title, string $body): never
{
    $p = AP_PROGRAMS[$key] ?? null;
    echo apHead(($p['name'] ?? 'Chirp programs') . ': thank you', 'Thank you for your interest in Chirp.', $key);
    echo '<body class="lp ap ap-' . apH($p['tone'] ?? 'hub') . '">' . apTop($key) . '<main><section class="lp-sec"><div class="lp-wrap lp-status"><div class="card lp-stat-card">'
        . ($emoji !== '' ? '<span class="tile t-sand" aria-hidden="true">' . $emoji . '</span>' : '') . '<h1>' . apH($title) . '</h1>' . $body . '</div></div></section></main>' . apFoot() . '</body></html>';
    exit;
}

/**
 * A program page. $which says which form an error belongs to ('apply' or 'request').
 * $mode: '' | 'sent' (request saved) | 'ineligible' | 'thanks' (bot trap).
 */
function apPage(string $key, string $error = '', array $form = [], string $mode = '', string $which = ''): never
{
    header('Content-Type: text/html; charset=utf-8');
    if ($key === 'hub' || !isset(AP_PROGRAMS[$key])) apHub();
    $p = AP_PROGRAMS[$key];
    if ($mode === 'thanks') apStatus($key, '', 'Thank you', '<p class="lead">We’ll be in touch.</p>');
    if ($mode === 'sent') {
        apStatus($key, '💌', 'Thank you, we’ve got it', '<p class="lead">We’ll reply within one business day to set up a short call. Nothing to pay, and no commitment.</p>'
            . '<p class="lead">In the meantime, you’re welcome to <a href="/start/">see how Chirp works</a> or write to <a href="mailto:support@playchirp.com">support@playchirp.com</a>.</p>');
    }
    if ($mode === 'ineligible') {
        apStatus($key, '💛', 'Thank you for your interest', '<p class="lead">The free year is for people who support a group of students, residents, colleagues or clients, because we ask each person to judge Chirp Pro against real work. Your application wasn’t sent, and nothing was saved.</p>'
            . '<p class="lead">You’re very welcome to try <a href="/join/">Chirp for yourself</a> with a 14-day free trial.</p>');
    }
    $btn = isset($p['top']) ? '<a class="btn btn-primary btn-sm" href="' . apH($p['top'][0]) . '">' . apH($p['top'][1]) . '</a>' : ($p['apply'] ? '<a class="btn btn-primary btn-sm" href="#apply">Apply</a>' : '<a class="btn btn-primary btn-sm" href="' . apH($p['cta'][0]) . '">' . ($key === 'families' ? 'Give Chirp' : 'Talk to us') . '</a>');
    echo apHead($p['name'] . ': ' . $p['title'], $p['meta'], $key);
    echo '<body class="lp ap ap-' . apH($p['tone']) . '">' . apTop($key, $btn) . '<main>';

    [$mh, $me, $ai, $tags] = $p['mock'];
    $tagHtml = implode('', array_map(fn($t) => '<span>' . apH($t) . '</span>', $tags));
    echo '<section class="lp-hero ap-hero"><div class="lp-wrap lp-hero-in"><div>'
        . '<p class="kicker">' . apH($p['emoji'] . ' ' . $p['kicker']) . '</p><h1>' . apH($p['title']) . '</h1>'
        . '<p class="lead">' . apH($p['lead']) . '</p>'
        . '<div class="lp-cta"><a class="btn btn-primary" href="' . apH($p['cta'][0]) . '">' . apH($p['cta'][1]) . '</a><a class="btn btn-secondary" href="' . apH($p['cta2'][0]) . '">' . apH($p['cta2'][1]) . '</a></div>'
        . '<p class="xs soft">' . apH($p['note']) . '</p></div>'
        . '<div class="lp-shot" aria-hidden="true"><div class="lp-mock"><div class="lp-mock-h"><span class="dot"></span><b>' . apH($mh) . '</b></div>'
        . '<div class="lp-b me">' . apH($me) . '</div><div class="lp-b ai">' . $ai . '</div><div class="lp-tags">' . $tagHtml . '</div></div></div>'
        . '</div></section>';

    if (isset($p['uses'])) {
        echo '<section class="lp-sec ap-uses" id="uses"><div class="lp-wrap"><h2>Two ways Chirp helps</h2><div class="lp-grid2">';
        foreach ($p['uses'] as $i => [$em, $k, $h, $t]) echo '<div class="lp-card"><p class="kicker"><span aria-hidden="true">' . $em . '</span> ' . ($i + 1) . '. ' . apH($k) . '</p><h3>' . apH($h) . '</h3><p>' . apH($t) . '</p></div>';
        echo '</div></div></section>';
    }
    echo '<section class="lp-sec lp-why" id="moments"><div class="lp-wrap"><h2>' . apH($p['moments_h']) . '</h2><p class="lp-sub">' . apH($p['moments_sub']) . '</p><div class="lp-grid3 ap-moments">';
    foreach ($p['moments'] as [$em, $h, $t]) echo '<div class="lp-card"><span class="em" aria-hidden="true">' . $em . '</span><h3>' . apH($h) . '</h3><p>' . apH($t) . '</p></div>';
    echo '</div></div></section>';

    echo '<section class="lp-sec"><div class="lp-wrap"><h2>' . apH($p['how_h']) . '</h2><ol class="lp-steps ap-steps">';
    foreach ($p['how'] as $i => [$h, $t]) echo '<li><span class="n">' . ($i + 1) . '</span><div><h3>' . apH($h) . '</h3><p>' . apH($t) . '</p></div></li>';
    echo '</ol></div></section>';

    echo '<section class="lp-sec lp-who" id="cost"><div class="lp-wrap"><h2>' . apH($p['offer_h']) . '</h2><div class="lp-grid2">';
    foreach ($p['offer'] as [$tone, $h, $items, $cta]) {
        echo '<div class="lp-card ' . $tone . '"><h3>' . apH($h) . '</h3>' . apList($items) . '<p class="ap-card-cta"><a class="btn btn-secondary btn-sm" href="' . apH($cta[0]) . '">' . apH($cta[1]) . '</a></p></div>';
    }
    echo '</div><p class="lp-note">' . apH($p['offer_note']) . '</p></div></section>';

    $faq = '<section class="lp-sec lp-faq"><div class="lp-wrap"><h2>Questions people ask</h2>';
    foreach ($p['faq'] as [$q, $a]) $faq .= '<details><summary>' . apH($q) . '</summary><p>' . apH($a) . '</p></details>';
    $faq .= '</div></section>';
    // Pages for individuals first (Campus): questions come before the staff section that closes the page.
    if (isset($p['staff'])) {
        echo $faq;
        [$sh, $ssub, $scards] = $p['staff'];
        echo '<section class="lp-sec ap-staff" id="college"><div class="lp-wrap"><p class="kicker">For staff and campus leaders</p><h2>' . apH($sh) . '</h2><p class="lp-sub">' . apH($ssub) . '</p><div class="lp-grid3">';
        foreach ($scards as [$h, $t]) echo '<div class="lp-card"><h3>' . apH($h) . '</h3><p>' . apH($t) . '</p></div>';
        echo '</div><p class="lp-cta"><a class="btn btn-primary" href="#apply">Apply for a free year</a><a class="btn btn-secondary" href="#school">Ask about covering students</a></p></div></section>';
    }
    if ($p['apply']) echo apApplyForm($key, $p, $which === 'apply' ? $error : '', $which === 'apply' ? $form : []);
    echo apRequestForm($key, $p, $which === 'request' ? $error : '', $which === 'request' ? $form : []);
    if (!isset($p['staff'])) echo $faq;
    echo '<section class="lp-sec ap-more"><div class="lp-wrap"><h2>Other Chirp programs</h2>' . apPhoneNav($key) . '</div></section>';
    echo '</main>' . apFoot() . '</body></html>';
    exit;
}

/** Free year application (same machinery as the Clinician Program, with a track). */
function apApplyForm(string $key, array $p, string $error, array $form): string
{
    [$track, $h, $sub, $roles, $settings, $groupPh, $planPh] = $p['apply'];
    $f = fn(string $k) => apH((string) ($form[$k] ?? ''));
    $chk = fn(string $k) => !empty($form[$k]) ? ' checked' : '';
    $opts = function (array $keys, array $list, string $name) use ($form): string {
        $o = '<option value="">Choose one</option>';
        foreach ($keys as $k) if (isset($list[$k])) $o .= '<option value="' . apH($k) . '"' . ((string) ($form[$name] ?? '') === $k ? ' selected' : '') . '>' . apH($list[$k][0]) . '</option>';
        return $o;
    };
    $roleOpts = $opts($roles, PROG_ROLES, 'prole');
    $setOpts = $opts($settings, PROG_SETTINGS, 'setting');
    $dbtOpts = $opts(array_keys(PROG_DBT), PROG_DBT, 'dbt');
    $loadOpts = '<option value="">Choose one</option>';
    foreach (PROG_LOAD as $k => $l) $loadOpts .= '<option value="' . apH($k) . '"' . ((string) ($form['load'] ?? '') === $k ? ' selected' : '') . '>' . apH($l) . '</option>';
    $err = $error !== '' ? '<p class="lp-err" role="alert">' . apH($error) . '</p>' : '';
    $tok = progFormToken();
    $lim = PROG_CLIENT_LIMIT;
    $daily = PROG_DAILY_MSGS;
    $who = ['education' => 'students', 'frontline' => 'the people you serve', 'campus' => 'students'][$track] ?? 'people';
    return <<<HTML
<section class="lp-sec lp-req" id="apply"><div class="lp-wrap lp-req-in">
  <div>
    <h2>{$h}</h2>
    <p>{$sub}</p>
    <ul class="lp-checks"><li>Free for 12 months, no card</li><li>No professional license needed</li><li>One short survey after two months</li><li>Your own login, just for you</li></ul>
    <p class="xs soft">During the free year you can have up to {$daily} planning messages a day and link up to {$lim} people who choose to share their progress. A paid plan removes both limits.</p>
    <p class="xs soft">Already applied? <a href="/pro?page=signin">Sign in</a> to see where things stand. Chirp Pro is a planning aid, not therapy or a crisis service, and you make every decision about {$who}.</p>
  </div>
  <form class="card lp-form" method="post" action="/pro#apply">
    <input type="hidden" name="do" value="apply"><input type="hidden" name="track" value="{$track}"><input type="hidden" name="t" value="{$tok}">
    <div class="hp" aria-hidden="true"><label for="a-hp">Leave this empty</label><input id="a-hp" name="company_site" tabindex="-1" autocomplete="off"></div>
    {$err}
    <div class="two"><div><label class="label" for="a-name">Your name</label><input class="field" id="a-name" name="name" maxlength="80" required autocomplete="name" value="{$f('name')}"></div>
    <div><label class="label" for="a-role">Your role</label><select class="field" id="a-role" name="prole" required>{$roleOpts}</select></div></div>
    <div class="two"><div><label class="label" for="a-org">School, team, program or organization</label><input class="field" id="a-org" name="org" maxlength="120" required autocomplete="organization" value="{$f('org')}"></div>
    <div><label class="label" for="a-web">Its website, or your work profile</label><input class="field" id="a-web" name="website" maxlength="200" required value="{$f('website')}" placeholder="Website or LinkedIn"></div></div>
    <div class="two"><div><label class="label" for="a-set">Where you work</label><select class="field" id="a-set" name="setting" required>{$setOpts}</select></div>
    <div><label class="label" for="a-load">How many people do you support?</label><select class="field" id="a-load" name="load" required>{$loadOpts}</select></div></div>
    <div><label class="label" for="a-group">Tell us about the people you support</label><textarea class="field" id="a-group" name="group" rows="2" maxlength="600" required placeholder="{$groupPh}">{$f('group')}</textarea></div>
    <div><label class="label" for="a-dbt">Your experience with DBT skills</label><select class="field" id="a-dbt" name="dbt" required>{$dbtOpts}</select><span class="xs soft">New to them is completely fine.</span></div>
    <div><label class="label" for="a-plan">How would you use Chirp Pro in the next two months?</label><textarea class="field" id="a-plan" name="plan" rows="3" maxlength="1200" required placeholder="{$planPh}">{$f('plan')}</textarea></div>
    <div class="two"><div><label class="label" for="a-email">Work email</label><input class="field" id="a-email" name="email" type="email" required autocomplete="email" value="{$f('email')}"></div>
    <div><label class="label" for="a-pw">Choose a password</label><input class="field" id="a-pw" name="password" type="password" minlength="10" required autocomplete="new-password"><span class="xs soft">At least 10 characters.</span></div></div>
    <div><label class="label" for="a-heard">How did you hear about Chirp? <span class="soft">(optional)</span></label><input class="field" id="a-heard" name="heard" maxlength="120" value="{$f('heard')}"></div>
    <label class="lp-agree"><input type="checkbox" name="survey" value="1" required{$chk('survey')}> <span>I’ll complete a short survey (about 10 minutes) two months after I’m approved.</span></label>
    <label class="lp-agree"><input type="checkbox" name="own" value="1" required{$chk('own')}> <span>This account is for me only. Colleagues can apply for their own place.</span></label>
    <label class="lp-agree"><input type="checkbox" name="nophi" value="1" required{$chk('nophi')}> <span>I won’t enter names or anything that could identify a person I support.</span></label>
    <label class="lp-agree"><input type="checkbox" name="agree" value="1" required{$chk('agree')}> <span>I agree to the <a href="/clinicians#terms" target="_blank" rel="noopener">program terms</a>, the <a href="/terms/" target="_blank" rel="noopener">Terms</a> and the <a href="/privacy/" target="_blank" rel="noopener">Privacy Policy</a>.</span></label>
    <button type="submit" class="btn btn-primary btn-block">Send my application</button>
  </form>
</div></section>
HTML;
}

/** Organization request: lands in the partner pipeline (Chirp Internal > Partners). */
function apRequestForm(string $key, array $p, string $error, array $form): string
{
    [$h, $sub, $types, $product, $peopleLabel] = $p['request'];
    $f = fn(string $k) => apH((string) ($form[$k] ?? ''));
    $typeOpts = '';
    foreach ($types as $k => $l) $typeOpts .= '<option value="' . apH($k) . '"' . ((string) ($form['type'] ?? '') === $k ? ' selected' : '') . '>' . apH($l) . '</option>';
    $err = $error !== '' ? '<p class="lp-err" role="alert">' . apH($error) . '</p>' : '';
    $id = ['families' => 'groups', 'education' => 'school', 'frontline' => 'team', 'work' => 'team', 'campus' => 'school'][$key];
    $orgLabel = ['families' => 'Program or organization', 'education' => 'School, district or program', 'frontline' => 'Department, agency or program', 'work' => 'Company or organization', 'campus' => 'College, university or program'][$key];
    $roleLabel = $key === 'work' ? 'Your role (for example: HR lead)' : 'Your role';
    $tone = $p['apply'] ? '' : ' lp-req';
    return <<<HTML
<section class="lp-sec ap-req{$tone}" id="{$id}"><div class="lp-wrap lp-req-in">
  <div>
    <h2>{$h}</h2>
    <p>{$sub}</p>
    <ul class="lp-checks"><li>A short call with Chirp Support</li><li>We set everything up with you first</li><li>Nothing to pay until you’re ready to launch</li><li>Start with one group, grow when it works</li></ul>
    <p class="xs soft">Prefer email? Write to <a href="mailto:partners@playchirp.com">partners@playchirp.com</a>.</p>
  </div>
  <form class="card lp-form" method="post" action="/pro#{$id}">
    <input type="hidden" name="do" value="prequest"><input type="hidden" name="program" value="{$key}"><input type="hidden" name="product" value="{$product}">
    <div class="hp" aria-hidden="true"><label for="r-hp-{$key}">Leave this empty</label><input id="r-hp-{$key}" name="website" tabindex="-1" autocomplete="off"></div>
    {$err}
    <div class="two"><div><label class="label" for="r-name">Your name</label><input class="field" id="r-name" name="name" maxlength="80" required autocomplete="name" value="{$f('name')}"></div>
    <div><label class="label" for="r-role">{$roleLabel}</label><input class="field" id="r-role" name="role" maxlength="80" value="{$f('role')}"></div></div>
    <div class="two"><div><label class="label" for="r-org">{$orgLabel}</label><input class="field" id="r-org" name="org" maxlength="120" required autocomplete="organization" value="{$f('org')}"></div>
    <div><label class="label" for="r-type">What kind?</label><select class="field" id="r-type" name="type">{$typeOpts}</select></div></div>
    <div class="two"><div><label class="label" for="r-email">Email</label><input class="field" id="r-email" name="email" type="email" required autocomplete="email" value="{$f('email')}"></div>
    <div><label class="label" for="r-city">City and state <span class="soft">(optional)</span></label><input class="field" id="r-city" name="city" maxlength="80" value="{$f('city')}"></div></div>
    <div class="two"><div><label class="label" for="r-people">{$peopleLabel}</label><input class="field" id="r-people" name="people" type="number" min="0" max="1000000" inputmode="numeric" value="{$f('people')}"></div>
    <div><label class="label" for="r-phone">Phone <span class="soft">(optional)</span></label><input class="field" id="r-phone" name="phone" maxlength="40" autocomplete="tel" value="{$f('phone')}"></div></div>
    <div><label class="label" for="r-msg">What would you like Chirp to help with? <span class="soft">(optional)</span></label><textarea class="field" id="r-msg" name="message" rows="3" maxlength="1000">{$f('message')}</textarea></div>
    <p class="soft small">Please, no sales pitches or offers of services (SEO, marketing, design, development and the like). Chirp doesn’t accept solicitations, and those messages are blocked.</p>
    <button type="submit" class="btn btn-primary btn-block">Send</button>
  </form>
</div></section>
HTML;
}

/** POST do=prequest from any program page. */
function apHandleRequest(array $in): never
{
    $key = (string) ($in['program'] ?? '');
    if (!isset(AP_PROGRAMS[$key])) { header('Location: /programs', true, 303); exit; }
    if (!empty($in['website'])) apPage($key, '', [], 'thanks');
    require_once __DIR__ . '/partners-lib.php';
    $allowed = AP_PROGRAMS[$key]['request'][2];
    if (!isset($allowed[(string) ($in['type'] ?? '')])) $in['type'] = array_key_first($allowed);
    $in['source'] = AP_PROGRAMS[$key]['name'] . ' page';
    try {
        $err = pipeRequest($in);
    } catch (\Throwable $e) {
        error_log('Chirp program request: ' . $e->getMessage());
        $err = 'Something went wrong on our side. Please try again, or email partners@playchirp.com.';
    }
    if ($err !== '') apPage($key, $err, $in, '', 'request');
    chirpCount(['prog_req_' . $key => 1]);
    apPage($key, '', [], 'sent');
}

/** Errors from the free-year application send people back to the page they applied from. */
function apBack(array $form, string $error, string $mode = ''): never
{
    $track = (string) ($form['track'] ?? '');
    if (isset(AP_TRACKS[$track])) apPage($track, $error, $form, $mode, 'apply');
    progPublicPage($error, $form, $mode);
}

/** playchirp.com/programs: every program on one page. */
function apHub(): never
{
    echo apHead('Chirp programs: skills for families, schools, frontline teams, workplaces and campuses', 'Chirp programs bring everyday skills for big feelings and hard conversations to families, schools, first responders and shelters, workplaces and colleges.', 'hub');
    echo '<body class="lp ap ap-hub">' . apTop('hub', '<a class="btn btn-primary btn-sm" href="/join/">Try Chirp</a>') . '<main>';
    echo '<section class="lp-hero ap-hero"><div class="lp-wrap ap-hub-in"><p class="kicker">Chirp programs</p><h1>Everyday skills for the people you care about</h1>'
        . '<p class="lead">Chirp helps people 13 and up handle big feelings and hard conversations, one small step at a time. These programs bring it to the places where those moments happen: at home, at school, on the job and on campus.</p></div></section>';
    echo '<section class="lp-sec"><div class="lp-wrap"><div class="ap-hub-grid">';
    foreach (AP_PROGRAMS as $k => $p) {
        echo '<a class="lp-card ap-hub-card ap-' . apH($p['tone']) . '" href="/' . $k . '"><span class="em" aria-hidden="true">' . $p['emoji'] . '</span><h2>' . apH($p['name']) . '</h2><p>' . apH($p['card']) . '</p><span class="ap-go">See ' . apH($p['name']) . ' →</span></a>';
    }
    echo '</div></div></section>';
    echo '<section class="lp-sec lp-who"><div class="lp-wrap"><h2>Also from Chirp</h2><div class="lp-grid3">'
        . '<a class="lp-card t-sky ap-link" href="/pro"><h3>Chirp Pro</h3><p>For therapists, counselors and anyone who supports a group: plan skills, rehearse and see practice between sessions.</p></a>'
        . '<a class="lp-card t-sand ap-link" href="/clinicians"><h3>Clinician Program</h3><p>A free year of Chirp Pro for people who help groups practice skills, with one survey at two months.</p></a>'
        . '<a class="lp-card t-sand ap-link" href="/plus"><h3>Partner with Chirp</h3><p>For programs and agencies: your own Chirp, a staff dashboard and one simple monthly price.</p></a>'
        . '</div><p class="lp-note">Chirp is a skills practice app for ages 13 and up. It isn’t therapy or a medical service. In a crisis, call or text 988.</p></div></section>';
    echo '</main>' . apFoot() . '</body></html>';
    exit;
}
