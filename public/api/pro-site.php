<?php
// Chirp Pro public pages (launched Dec 2026): the sales page with cost wizard and
// setup request form, the sign-in page, the "we'll set you up" status page and the
// public guide. Included by pro.php only.
declare(strict_types=1);
defined('CHIRP_PRO') || exit;
require_once __DIR__ . '/og-lib.php';

/** <head> for public pages: indexable, with a description and the site stylesheet. */
function proSiteHead(string $title, string $desc, bool $index = true, string $url = 'https://playchirp.com/pro'): string
{
    $v = PRO_VERSION;
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self' https://checkout.stripe.com https://billing.stripe.com; base-uri 'none'; frame-ancestors 'none'");
    if ($index) header_remove('X-Robots-Tag');
    $d = htmlspecialchars($desc);
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
        . ($index ? '' : '<meta name="robots" content="noindex, nofollow">')
        . '<meta name="theme-color" content="#ffffff"><title>' . htmlspecialchars($title) . '</title>'
        . '<meta name="description" content="' . $d . '">'
        . ($index ? chirpOgTags($url, $title, $desc, 'chirp-og-pro.png', 'Chirp Pro: help clients practice the DBT skills you teach') . '<link rel="canonical" href="' . htmlspecialchars($url) . '">' : '')
        . '<link rel="icon" href="/icon-192.png?v=3">'
        . '<link rel="preload" href="/fonts/baloo2.woff2" as="font" type="font/woff2" crossorigin><link rel="preload" href="/fonts/figtree.woff2" as="font" type="font/woff2" crossorigin>'
        . '<link rel="stylesheet" href="/pro?asset=css&amp;v=' . $v . '"><link rel="stylesheet" href="/pro?asset=sitecss&amp;v=' . $v . '"></head>';
}

function proSiteTop(string $right = ''): string
{
    $right = $right !== '' ? $right : '<a class="btn btn-secondary btn-sm" href="/pro?page=signin">Sign in</a><a class="btn btn-primary btn-sm hide-sm" href="#request">Request setup</a>';
    return '<header class="lp-top"><a class="brand" href="/pro" aria-label="Chirp Pro home"><img src="/mascot-128.png" alt="" width="34" height="34"><span class="word">Chirp</span><span class="pro-tag">PRO</span></a>'
        . '<nav class="lp-nav" aria-label="Chirp Pro"><a href="/pro#features">Features</a><a href="/pro#pricing">Pricing</a><a href="/pro#how">How setup works</a><a href="/pro?page=guide">Guide</a></nav>'
        . '<div class="lp-acts">' . $right . '</div></header>';
}

function proSiteFoot(): string
{
    require_once __DIR__ . '/site-footer.php';
    return chirpSiteFooter('link');
}

/** The public sales page. $form keeps what someone typed if the request needs fixing. */
function proPublicPage(string $error = '', array $form = []): never
{
    header('Content-Type: text/html; charset=utf-8');
    $f = fn(string $k) => htmlspecialchars((string) ($form[$k] ?? ''));
    $sel = fn(string $k, string $v) => (($form[$k] ?? '') === $v ? ' selected' : '');
    $practices = '';
    foreach (PRO_PRACTICE_LABELS as $k => $l) $practices .= '<option value="' . $k . '"' . $sel('practice', $k) . '>' . $l . '</option>';
    $err = $error !== '' ? '<p class="lp-err" role="alert">' . htmlspecialchars($error) . '</p>' : '';
    echo proSiteHead('Chirp Pro: DBT skills planning for therapists and clinics', 'Chirp Pro helps therapists and clinics choose DBT skills, rehearse, and hand clients a practice plan, then see the minutes and skills clients practice between sessions. Never their chats.');
    echo '<body class="lp">' . proSiteTop() . <<<HTML
<main>
<section class="lp-hero"><div class="lp-wrap lp-hero-in">
  <div>
    <p class="kicker">For therapists, counselors, group leaders and programs</p>
    <h1>Help clients practice DBT skills between sessions, and see that it’s working</h1>
    <p class="lead">Chirp Pro is your skills planning partner. Describe who you’re helping, choose skills together with Chirp, print a practice plan, then see how much your clients practiced and which skills they used. Never their chats.</p>
    <p class="lp-nolic"><b>No professional license needed.</b> Chirp Pro is for anyone connected with a group they feel will benefit from Chirp, from DBT therapists to school counselors, group leaders, coaches and program staff.</p>
    <div class="lp-cta"><a class="btn btn-primary" href="#request">Request setup</a><a class="btn btn-secondary" href="#pricing">See pricing</a></div>
    <p class="xs soft">Every practice is set up personally by Chirp Support. Your 14-day free trial starts after setup. Nothing to pay today.</p>
  </div>
  <div class="lp-shot" aria-hidden="true">
    <div class="lp-mock">
      <div class="lp-mock-h"><span class="dot"></span><b>Consult</b><span class="pill">Recommend skills</span></div>
      <div class="lp-b me">A 15-year-old in my skills group gets flooded after fights at home. What should she practice this week?</div>
      <div class="lp-b ai"><b>Try TIPP</b> when it hits a 7 out of 10, then <b>STOP</b> before reaching for her phone. One calm-evening rehearsal of TIPP each day this week.</div>
      <div class="lp-tags"><span>TIPP</span><span>STOP</span><span class="add">+ Add to plan</span></div>
      <div class="lp-mini"><span>J.R.</span><span class="bars"><i class="h2"></i><i class="h4"></i><i class="h3"></i><i class="h6"></i><i class="h1"></i><i class="h5"></i><i class="h4"></i></span><span>1 h 46 min this week</span></div>
    </div>
  </div>
</div></section>

<section class="lp-sec lp-why"><div class="lp-wrap">
  <h2>Why therapists use Chirp Pro</h2>
  <div class="lp-grid3">
    <div class="lp-card t-sky"><span class="em" aria-hidden="true">⏱️</span><h3>Plans in minutes</h3><p>Go from “what should she practice?” to a clear handout with room to write, before the session ends.</p></div>
    <div class="lp-card t-mint"><span class="em" aria-hidden="true">📈</span><h3>See practice, not guesses</h3><p>Clients who choose to share show you their minutes and the skills they completed each day, so you start sessions with facts.</p></div>
    <div class="lp-card t-sand"><span class="em" aria-hidden="true">🤝</span><h3>Support between sessions</h3><p>Your clients practice in Chirp, a friendly DBT skills app for ages 13 and up, with the skills you chose together.</p></div>
  </div>
</div></section>

<section class="lp-sec" id="features"><div class="lp-wrap">
  <h2>Everything in Chirp Pro</h2>
  <p class="lp-sub">Built on standard DBT skills, in plain language. You stay the clinician; Chirp offers options and reasoning.</p>
  <div class="lp-feats">
    <div><span class="tile t-sky" aria-hidden="true">👤</span><h3>Client sketch</h3><p>Age group, setting, stage of DBT and what you’re working on, with no names. Chirp tailors every answer to it.</p></div>
    <div><span class="tile t-mint" aria-hidden="true">💬</span><h3>Five consult modes</h3><p>Recommend skills, walk a behavior chain, rehearse with a role-played client, build a week’s plan, or explain a skill simply.</p></div>
    <div><span class="tile t-sand" aria-hidden="true">📝</span><h3>Printable practice plans</h3><p>Skill diagrams, lined writing space, a seven-day log and a review page. Print, save as PDF or email from your own app.</p></div>
    <div><span class="tile t-lav" aria-hidden="true">📊</span><h3>My clients</h3><p>Clients link with a one-time code they make in Chirp. You see minutes per day, days practiced and skills completed, never chats, moods or notes.</p></div>
    <div><span class="tile t-sage" aria-hidden="true">🗣️</span><h3>Everyday words or DBT terms</h3><p>Choose how Chirp words scripts and handouts for each client, and set a default for clients who share with you.</p></div>
    <div><span class="tile t-blush" aria-hidden="true">🎓</span><h3>Training scenarios</h3><p>Made-up clients for onboarding new staff and practicing skills coaching, with no real client information.</p></div>
    <div><span class="tile t-mint" aria-hidden="true">🔒</span><h3>Nothing saved</h3><p>Consults live only in the open tab and clear when you sign out, start again or step away for 30 minutes.</p></div>
    <div><span class="tile t-sky" aria-hidden="true">🛟</span><h3>Safety first</h3><p>Risk mentions get a clear safety note pointing to your protocol, your team and 988. Chirp never assesses risk.</p></div>
  </div>
</div></section>

<section class="lp-sec lp-who"><div class="lp-wrap">
  <h2>Made for practices of every size</h2>
  <div class="lp-grid3">
    <div class="lp-card"><h3>Solo therapists</h3><p>One login, your own clients, simple monthly or yearly billing. Ideal if you teach DBT skills one to one.</p></div>
    <div class="lp-card"><h3>Small groups and skills groups</h3><p>Two or three clinicians, or one leader with a weekly skills group. Small groups are welcome, and setup is the same.</p></div>
    <div class="lp-card"><h3>Clinics and DBT centers</h3><p>Five or more clinicians get a lower seat price and one invoice. We set up every clinician with you before anyone pays.</p></div>
  </div>
  <p class="lp-note">Support a group that could benefit from Chirp? You can <a href="/clinicians">apply for the Chirp Pro Clinician Program</a>, a free year of Chirp Pro in return for your honest feedback. No license needed.</p>
  <p class="lp-note">Running a program, agency or community organization that wants its own branded app and a staff dashboard? See <a href="/plus">Chirp for organizations</a>.</p>
</div></section>

<section class="lp-sec lp-price" id="pricing"><div class="lp-wrap">
  <h2>Simple pricing</h2>
  <p class="lp-sub">Every plan includes all features and a 14-day free trial that starts after your setup call.</p>
  <div class="lp-plans">
    <div class="lp-plan"><h3>Chirp Pro</h3><p class="big">$19.99<span> a month per clinician</span></p><p class="soft">or $199 a year, about two months free</p><ul><li>For 1 to 4 clinicians</li><li>Pay by card after your trial</li><li>Cancel any time</li></ul></div>
    <div class="lp-plan hl"><h3>Clinics, 5+ clinicians</h3><p class="big">$14.99<span> a month per clinician</span></p><p class="soft">billed monthly by invoice</p><ul><li>One invoice for the whole team</li><li>Every clinician set up with you</li><li>Add or remove seats any month</li></ul></div>
    <div class="lp-plan"><h3>Cover your clients (optional)</h3><p class="big">$4.99<span> a month per client</span></p><p class="soft">or $49.99 a year, only for clients who join</p><ul><li>Group codes so clients pay nothing</li><li>Clients can also use their own Chirp</li><li>Unused codes cost nothing</li></ul></div>
  </div>

  <div class="lp-wiz card" id="wizard">
    <div class="lp-wiz-in">
      <h3>Cost wizard</h3>
      <p class="soft">Answer three questions to see your cost. It’s an estimate, and we confirm it with you at setup.</p>
      <div class="lp-q"><label class="label" for="w-n">How many clinicians will use Chirp Pro?</label>
        <div class="lp-step"><button type="button" class="btn btn-secondary btn-sm" data-w="-1" aria-label="One fewer clinician">−</button><input class="field" id="w-n" type="number" min="1" max="500" value="1" inputmode="numeric"><button type="button" class="btn btn-secondary btn-sm" data-w="1" aria-label="One more clinician">+</button></div></div>
      <fieldset class="lp-q"><legend class="label">How would you like to pay?</legend>
        <div class="seg"><label><input type="radio" name="w-bill" value="month" checked><span>Monthly</span></label><label><input type="radio" name="w-bill" value="year"><span>Yearly</span></label></div></fieldset>
      <div class="lp-q"><label class="label" for="w-c">How many clients would you like to cover? <span class="soft">(optional)</span></label>
        <input class="field" id="w-c" type="number" min="0" max="5000" value="0" inputmode="numeric"><span class="xs soft">Covered clients get Chirp free through group codes. You pay only for those who join.</span></div>
    </div>
    <div class="lp-wiz-out" aria-live="polite" id="w-out">
      <p class="xs soft">Your estimate</p>
      <p class="big" id="w-total">$19.99</p>
      <p id="w-per" class="soft">a month</p>
      <ul class="lp-lines" id="w-lines"></ul>
      <p class="xs" id="w-hint"></p>
      <a class="btn btn-primary btn-block" href="#request" id="w-go">Request setup with this plan</a>
    </div>
  </div>
</div></section>

<section class="lp-sec" id="how"><div class="lp-wrap">
  <h2>How Chirp Pro works in your practice</h2>
  <p class="lp-sub">We set up every practice by hand, so you never pay for something that isn’t working for you.</p>
  <ol class="lp-steps">
    <li><span class="n">1</span><div><h3>Request setup</h3><p>Tell us about your practice below. It takes two minutes, and you choose your own login now.</p></div></li>
    <li><span class="n">2</span><div><h3>A short setup call with Chirp Support</h3><p>About 20 minutes. We walk through Chirp Pro together, set your client word style, and plan how clients will join.</p></div></li>
    <li><span class="n">3</span><div><h3>Your 14-day free trial starts</h3><p>Try consults and practice plans with real cases, using general terms only. Nothing about clients is saved.</p></div></li>
    <li><span class="n">4</span><div><h3>Invite your first clients</h3><p>Clients open Chirp, go to Settings, then Share my progress, and give you a one-time code. You type it into My clients with their initials.</p></div></li>
    <li><span class="n">5</span><div><h3>Choose your plan when you’re ready</h3><p>Solo and small practices pay by card. Clinics with five or more clinicians get one invoice. You can stop any time.</p></div></li>
  </ol>
  <div class="lp-grid2">
    <div class="lp-card t-mint"><h3>A typical week with Chirp Pro</h3><ul><li><b>In session:</b> sketch the client, pick two skills, print the plan.</li><li><b>Between sessions:</b> the client practices in Chirp at home, at school or at work.</li><li><b>Before the next session:</b> open My clients to see minutes and skills, then review the plan together.</li></ul></div>
    <div class="lp-card t-sand"><h3>What clients share, and what they don’t</h3><ul><li><b>Shared, only if the client chooses:</b> minutes active each day and skills completed.</li><li><b>Never shared:</b> chats with Chirp, moods, diary cards, notes or anything typed.</li><li>Clients can stop sharing at any time in Settings.</li></ul></div>
  </div>
  <p class="lp-note">Want every detail first? Read the <a href="/pro?page=guide">full Chirp Pro guide</a>, including clinical guidance and what Chirp Pro is and isn’t.</p>
</div></section>

<section class="lp-sec lp-faq"><div class="lp-wrap">
  <h2>Questions people ask</h2>
  <details><summary>Do I need to be a licensed therapist?</summary><p>No. Chirp Pro is for anyone connected with a group they feel will benefit from Chirp: therapists, counselors, DBT skills trainers, group leaders, coaches, teachers and program staff. DBT clinics and therapists use it most, and everyone is welcome.</p></details>
  <details><summary>Is Chirp Pro a medical device or a replacement for DBT training?</summary><p>No. Chirp Pro is a planning aid that suggests standard DBT skills in its own words. You make every clinical decision. Use it alongside your training, supervision and your agency’s protocols.</p></details>
  <details><summary>Do I enter client names or health records?</summary><p>No. Describe clients in general terms only, like “a 15-year-old in a skills group”. Chirp warns you about names, emails, phone numbers and dates, and consults are never saved. Linked clients appear under a private label you choose, such as initials.</p></details>
  <details><summary>Do my clients need to pay for Chirp?</summary><p>Clients need a Chirp membership to practice and share progress. They can join on their own, or you can cover them with group codes, paying only for clients who join. Chirp runs in any phone or computer browser, so there’s nothing for clients to download.</p></details>
  <details><summary>Can clients under 18 use it?</summary><p>Chirp is for ages 13 and up. Chirp Pro uses school, friendship and family examples for teens, and you keep your usual consent and confidentiality agreements with families.</p></details>
  <details><summary>How is the AI used?</summary><p>Your message and sketch are sent to Claude, the AI made by Anthropic, to write the reply. Our server passes them along without keeping a copy, and they aren’t used to train models.</p></details>
  <details><summary>What if it isn’t right for my practice?</summary><p>You won’t pay anything during setup or your 14-day trial. Card plans can be canceled any time, and clinic invoices are month to month.</p></details>
</div></section>

<section class="lp-sec lp-req" id="request"><div class="lp-wrap lp-req-in">
  <div>
    <h2>Request setup</h2>
    <p>Lisa from Chirp Support will be in touch within one business day to book your setup call. Your free trial starts after that call, and nobody pays or links clients before it.</p>
    <ul class="lp-checks"><li>You choose your login now</li><li>Personal setup for you or your whole team</li><li>No payment details needed today</li></ul>
    <p class="xs soft">Already requested? <a href="/pro?page=signin">Sign in</a> to see where things stand.</p>
  </div>
  <form class="card lp-form" method="post" action="/pro" id="reqForm" novalidate>
    <input type="hidden" name="do" value="request">
    {$err}
    <div class="two"><div><label class="label" for="r-name">Your name, as clients will see it</label><input class="field" id="r-name" name="name" maxlength="80" required autocomplete="name" value="{$f('name')}" placeholder="For example: Dr. Rivera"></div>
    <div><label class="label" for="r-role">Your role</label><input class="field" id="r-role" name="role" maxlength="80" value="{$f('role')}" placeholder="For example: LCSW, group leader, school counselor"></div></div>
    <div class="two"><div><label class="label" for="r-org">Practice or organization</label><input class="field" id="r-org" name="org" maxlength="120" autocomplete="organization" value="{$f('org')}" placeholder="Optional for solo practices"></div>
    <div><label class="label" for="r-practice">Kind of practice</label><select class="field" id="r-practice" name="practice" required><option value="">Choose one</option>{$practices}</select></div></div>
    <div class="two"><div><label class="label" for="r-seats">How many clinicians?</label><input class="field" id="r-seats" name="seats" type="number" min="1" max="500" value="{$f('seats')}" placeholder="1" inputmode="numeric"></div>
    <div><label class="label" for="r-phone">Phone <span class="soft">(optional, for the setup call)</span></label><input class="field" id="r-phone" name="phone" maxlength="40" autocomplete="tel" value="{$f('phone')}"></div></div>
    <div><label class="label" for="r-email">Work email</label><input class="field" id="r-email" name="email" type="email" required autocomplete="email" value="{$f('email')}"></div>
    <div><label class="label" for="r-pw">Choose a password</label><input class="field" id="r-pw" name="password" type="password" minlength="10" required autocomplete="new-password"><span class="xs soft">At least 10 characters. You’ll use it to sign in to Chirp Pro.</span></div>
    <div><label class="label" for="r-note">Anything we should know? <span class="soft">(optional)</span></label><textarea class="field" id="r-note" name="note" rows="3" maxlength="1500" placeholder="Who you work with, best times for a call, questions">{$f('note')}</textarea></div>
    <label class="lp-agree"><input type="checkbox" name="agree" value="1" required> <span>I support a group (as a clinician, counselor, group leader, coach or program staff member), and I agree to the <a href="/terms/" target="_blank" rel="noopener">Terms</a> and <a href="/privacy/" target="_blank" rel="noopener">Privacy Policy</a>.</span></label>
    <button type="submit" class="btn btn-primary btn-block">Request setup</button>
  </form>
</div></section>
</main>
HTML;
    echo proSiteFoot() . proTidyScript() . '<script src="/pro?asset=site&amp;v=' . PRO_VERSION . '"></script></body></html>';
    exit;
}

function proSignInPage(string $error = '', string $email = ''): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo proSiteHead('Sign in to Chirp Pro', 'Sign in to Chirp Pro, DBT skills planning for therapists and clinics.', false);
    $e = $error !== '' ? '<p class="err" role="alert">' . htmlspecialchars($error) . '</p>' : '';
    $em = htmlspecialchars($email);
    echo '<body class="lp lock">' . proSiteTop('<a class="btn btn-primary btn-sm" href="/pro#request">Request setup</a>')
        . '<main class="lock-main"><div class="lock-card lp-signin"><div class="intro"><div class="hero"><span><img src="/mascot-128.png" alt="" width="76" height="76"></span></div>'
        . '<h1>Sign in to Chirp Pro</h1><p class="lead">Use the email and password you chose when you requested setup.</p></div><div class="act">' . $e
        . '<form method="post" action="/pro"><input type="hidden" name="do" value="signin">'
        . '<div><label class="label" for="s-email">Email</label><input class="field" id="s-email" name="email" type="email" required autocomplete="email" value="' . $em . '"' . ($em === '' ? ' autofocus' : '') . '></div>'
        . '<div><label class="label" for="s-pw">Password</label><input class="field" id="s-pw" name="password" type="password" required autocomplete="current-password"' . ($em !== '' ? ' autofocus' : '') . '></div>'
        . '<button type="submit" class="btn btn-primary btn-block">Sign in</button></form>'
        . '<p class="xs soft mt1">Forgot your password? Email <a href="mailto:support@playchirp.com?subject=Chirp%20Pro%20password">support@playchirp.com</a> from your work email and we’ll reset it.</p>'
        . '<p class="xs soft">New to Chirp Pro? <a href="/pro#request">Request setup</a>.</p>'
        . '</div></div></main>' . proTidyScript() . '</body></html>';
    exit;
}

/** Signed in but not able to work yet: waiting for setup, paused, or trial over. */
function proStatusPage(array $v): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo proSiteHead('Chirp Pro', 'Your Chirp Pro account.', false);
    $state = proAcctState($v);
    $first = htmlspecialchars(trim(explode(' ', preg_replace('/^(dr|mr|mrs|ms|mx)\.?\s+/i', '', (string) $v['name']) ?? '')[0] ?? '') ?: 'there');
    $out = '<form method="post" action="/pro"><input type="hidden" name="do" value="signout"><button class="btn btn-secondary btn-sm" type="submit">Sign out</button></form>';
    echo '<body class="lp">' . proSiteTop($out) . '<main class="lp-sec"><div class="lp-wrap lp-status">';
    if ($state === 'requested' && (int) ($v['program'] ?? 0) === 1) {
        echo progWaitingCard($v, $first);
    } elseif ($state === 'requested') {
        $when = date('F j', (int) $v['created_at']);
        echo <<<HTML
<div class="card lp-stat-card">
  <span class="tile t-mint" aria-hidden="true">🗓️</span>
  <h1>Thanks, {$first}. We’ll set you up personally</h1>
  <p class="lead">We got your request on {$when}. Lisa from Chirp Support will email you within one business day to book a short setup call. Your 14-day free trial starts after that call.</p>
  <ol class="lp-steps tight">
    <li class="done"><span class="n">✓</span><div><h3>Request sent</h3><p>Your login is ready. Keep it handy for after setup.</p></div></li>
    <li><span class="n">2</span><div><h3>Setup call, about 20 minutes</h3><p>We walk through Chirp Pro together and plan how your clients will join.</p></div></li>
    <li><span class="n">3</span><div><h3>Free trial and first clients</h3><p>Consults, practice plans and My clients open as soon as we finish.</p></div></li>
  </ol>
  <div class="lp-cta"><a class="btn btn-primary" href="/pro?page=guide">Read the Chirp Pro guide</a><a class="btn btn-secondary" href="mailto:support@playchirp.com?subject=Chirp%20Pro%20setup">Email Chirp Support</a></div>
</div>
HTML;
    } elseif ($state === 'survey') {
        progSurveyPage($v, '', [], true);
    } elseif ($state === 'declined') {
        echo '<div class="card lp-stat-card"><span class="tile t-sand" aria-hidden="true">💛</span><h1>Thank you for applying</h1><p class="lead">We weren’t able to offer you a Clinician Program place this time. You’re still welcome to try Chirp Pro with a regular 14-day free trial. Email <a href="mailto:support@playchirp.com?subject=Chirp%20Pro%20trial">support@playchirp.com</a> and Lisa will set it up with you.</p></div>';
    } elseif ($state === 'paused') {
        echo '<div class="card lp-stat-card"><span class="tile t-sand" aria-hidden="true">⏸️</span><h1>Your Chirp Pro account is paused</h1><p class="lead">Chirp Support paused this account. Your linked clients are safe and will be here when it’s back on. Please email <a href="mailto:support@playchirp.com">support@playchirp.com</a> and we’ll sort it out with you.</p></div>';
    } else { // ended: trial over, no plan yet
        if (($v['billing'] ?? '') === 'program') echo '<div class="card lp-stat-card"><span class="tile t-sky" aria-hidden="true">✨</span><h1>Your free year has ended</h1><p class="lead">Thank you for being part of the Chirp Pro Clinician Program. Choose a plan to keep going. Your linked clients and settings are all still here.</p>' . proPlanButtons($v) . '</div>';
        else echo '<div class="card lp-stat-card"><span class="tile t-sky" aria-hidden="true">✨</span><h1>Your free trial has ended</h1><p class="lead">Choose a plan to keep using Chirp Pro. Your linked clients and settings are all still here.</p>' . proPlanButtons($v) . '</div>';
    }
    echo '</div></main>' . proSiteFoot() . proTidyScript() . '</body></html>';
    exit;
}

/** Plan choice (card) or invoice note, used on the status page and in the app. */
function proPlanButtons(array $v): string
{
    if (($v['billing'] ?? '') === 'invoice') return '<p class="note t-mint mt1">Your practice is billed by invoice. Chirp Support will send it to you.</p>';
    $o = '<div class="lp-plan-btns">';
    foreach (PRO_PRICES as $k => $p) {
        $o .= '<form method="post" action="/pro"><input type="hidden" name="do" value="checkout"><input type="hidden" name="plan" value="' . $k . '"><button type="submit" class="btn ' . ($k === 'monthly' ? 'btn-primary' : 'btn-secondary') . '">' . ($k === 'monthly' ? 'Monthly, ' : 'Yearly, ') . $p['label'] . '</button></form>';
    }
    return $o . '</div><p class="xs soft mt1">Secure checkout by Stripe. ' . (proAcctTrialDays($v) > 2 ? 'You won’t be charged until your trial ends. ' : '') . 'Cancel any time.</p>';
}

/** The full guide, readable before signing up. */
function proPublicGuide(): never
{
    header('Content-Type: text/html; charset=utf-8');
    echo proSiteHead('Chirp Pro guide for therapists', 'How Chirp Pro works: getting started, the five consult modes, practice plans, linking clients, clinical guidance, risk and privacy.', true, 'https://playchirp.com/pro?page=guide');
    echo '<body class="lp">' . proSiteTop() . '<main class="lp-sec"><div class="lp-wrap lp-guide">' . proGuideHtml()
        . '<div class="lp-cta mt15"><a class="btn btn-primary" href="/pro#request">Request setup</a><a class="btn btn-secondary" href="/pro#pricing">See pricing</a></div></div></main>'
        . proSiteFoot() . proTidyScript() . '</body></html>';
    exit;
}
