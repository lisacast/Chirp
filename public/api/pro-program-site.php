<?php
// Chirp Pro Clinician Program pages: the public page with its short application
// (playchirp.com/clinicians), the "we're reading your application" card, the two-month
// survey and the program box inside Chirp Pro. Included by pro.php only.
// Never show a promo code or free code here: places are approved by hand.
declare(strict_types=1);
defined('CHIRP_PRO') || exit;

/** Signed timestamp so the form must be open a few seconds before it is sent (stops simple bots). */
function progFormToken(): string
{
    $t = (string) time();
    return $t . '.' . progHash('form' . $t);
}

/**
 * The public program page. $mode: '' (page + form), 'ineligible' (kind redirect), 'thanks' (bot trap).
 */
function progPublicPage(string $error = '', array $form = [], string $mode = ''): never
{
    header('Content-Type: text/html; charset=utf-8');
    $f = fn(string $k) => progH((string) ($form[$k] ?? ''));
    $opts = function (array $list, string $k) use ($form): string {
        $o = '<option value="">Choose one</option>';
        foreach ($list as $val => $l) $o .= '<option value="' . progH((string) $val) . '"' . ((string) ($form[$k] ?? '') === (string) $val ? ' selected' : '') . '>' . progH(is_array($l) ? $l[0] : $l) . '</option>';
        return $o;
    };
    $chk = fn(string $k) => !empty($form[$k]) ? ' checked' : '';
    $err = $error !== '' ? '<p class="lp-err" role="alert">' . progH($error) . '</p>' : '';
    echo proSiteHead('Chirp Pro Clinician Program: a free year for people who help groups practice DBT skills', 'Therapists, counselors, group leaders and program staff can apply for a free year of Chirp Pro, the DBT skills planning partner. No professional license needed. In return, one honest survey after two months.', true, PROG_URL);
    $top = proSiteTop('<a class="btn btn-secondary btn-sm" href="/pro?page=signin">Sign in</a><a class="btn btn-primary btn-sm hide-sm" href="#apply">Apply</a>');
    echo '<body class="lp">' . $top . '<main>';
    if ($mode === 'ineligible') {
        echo '<section class="lp-sec"><div class="lp-wrap lp-status"><div class="card lp-stat-card"><span class="tile t-sand" aria-hidden="true">💛</span><h1>Thank you for your interest</h1>'
            . '<p class="lead">Chirp Pro is for people who support a group, because we ask each one to judge it against real work with that group. Your application wasn’t sent, and nothing was saved.</p>'
            . '<p class="lead">You’re very welcome to try <a href="/">Chirp for yourself</a> with a 14-day free trial. And if you start working with a group later, we’d love to hear from you.</p></div></div></section></main>'
            . proSiteFoot() . proTidyScript() . '</body></html>';
        exit;
    }
    if ($mode === 'thanks') {
        echo '<section class="lp-sec"><div class="lp-wrap lp-status"><div class="card lp-stat-card"><h1>Thank you</h1><p class="lead">We’ll be in touch.</p></div></div></section></main>' . proSiteFoot() . '</body></html>';
        exit;
    }
    $tok = progFormToken();
    $roles = $opts(PROG_ROLES, 'prole');
    $dbt = $opts(PROG_DBT, 'dbt');
    $settings = $opts(PROG_SETTINGS, 'setting');
    $load = $opts(PROG_LOAD, 'load');
    $lim = PROG_CLIENT_LIMIT;
    $daily = PROG_DAILY_MSGS;
    echo <<<HTML
<section class="lp-hero"><div class="lp-wrap lp-hero-in">
  <div>
    <p class="kicker">Chirp Pro Clinician Program</p>
    <h1>A free year of Chirp Pro for people who help others practice DBT skills</h1>
    <p class="lead">Use Chirp Pro with your group for a year, at no cost. In return, we ask for one thing: a short, honest survey after two months, so we build what you actually need.</p>
    <p class="lp-nolic"><b>No professional license needed.</b> Chirp Pro is for anyone connected with a group they feel will benefit from Chirp: therapists, counselors, group leaders, coaches and program staff.</p>
    <div class="lp-cta"><a class="btn btn-primary" href="#apply">Apply in about 3 minutes</a><a class="btn btn-secondary" href="/pro">What Chirp Pro does</a></div>
    <p class="xs soft">Places are limited, and Lisa from Chirp Support reads every application herself. No card, no codes, nothing to pay.</p>
  </div>
  <div class="lp-shot" aria-hidden="true">
    <div class="lp-mock">
      <div class="lp-mock-h"><span class="dot"></span><b>Clinician Program</b><span class="pill">12 months free</span></div>
      <div class="lp-b me">My adult skills group keeps skipping diary cards. What could make practice stick this week?</div>
      <div class="lp-b ai">Try a <b>one-minute check-in</b> after each skill, and pair it with something they already do daily. Then add <b>PLEASE</b> as a gentle start.</div>
      <div class="lp-tags"><span>Check the facts</span><span>PLEASE</span><span class="add">+ Add to plan</span></div>
    </div>
  </div>
</div></section>

<section class="lp-sec"><div class="lp-wrap">
  <h2>What’s included, and what a paid plan adds</h2>
  <p class="lp-sub">The consult chat is fully yours for the year. A few extras stay with the paid plan, so you can see the difference for yourself.</p>
  <div class="lp-grid2">
    <div class="lp-card t-mint"><h3>Free for your program year</h3><ul>
      <li><b>Consult chat</b> with all five modes: recommend skills, walk a chain, role-play, plan a week, explain a skill</li>
      <li><b>Practice plans</b> and printable handouts with skill pictures and a 7-day log</li>
      <li><b>Skills library</b> and resources, in DBT terms or plain words</li>
      <li><b>My clients</b> for up to {$lim} clients who choose to share their minutes and skills</li>
      <li>Up to {$daily} consult messages a day, plenty for a full caseload</li>
    </ul></div>
    <div class="lp-card t-sand"><h3>Unlock with a paid plan</h3><ul>
      <li><b>Your whole caseload</b> in My clients, with no client limit</li>
      <li><b>Default settings</b> for every client who shares with you, like DBT terms or plain talk</li>
      <li><b>Training scenarios</b> for onboarding staff and practicing skills coaching</li>
      <li><b>No daily limit</b> on consult messages</li>
      <li>Upgrade any time from inside Chirp Pro: $19.99 a month or $199 a year</li>
    </ul></div>
  </div>
</div></section>

<section class="lp-sec lp-who"><div class="lp-wrap">
  <h2>Who the program is for</h2>
  <p class="lp-sub">Anyone connected with a group that could benefit from Chirp. A license is welcome but never required.</p>
  <div class="lp-grid3">
    <div class="lp-card t-sky"><span class="em" aria-hidden="true">🧭</span><h3>DBT clinics and therapists</h3><p>DBT teams, skills groups and therapists who teach DBT skills. Our ideal fit, and each person applies for their own place.</p></div>
    <div class="lp-card t-mint"><span class="em" aria-hidden="true">🎓</span><h3>Schools, colleges and youth programs</h3><p>Counselors, advisors and staff supporting students, young people and families.</p></div>
    <div class="lp-card t-sand"><span class="em" aria-hidden="true">🤝</span><h3>Group leaders and programs</h3><p>Support, recovery, peer and community groups, and the agencies and nonprofits that run them.</p></div>
  </div>
  <p class="lp-note">The program isn’t a fit if you don’t work with a group yet, or if you hope to resell access. You’re welcome to try <a href="/">Chirp for yourself</a> instead.</p>
</div></section>

<section class="lp-sec"><div class="lp-wrap">
  <h2>How it works</h2>
  <ol class="lp-steps">
    <li><span class="n">1</span><div><h3>Apply</h3><p>A short form about you, the group you work with and how you’d use Chirp Pro. You choose your login as you apply.</p></div></li>
    <li><span class="n">2</span><div><h3>We check and reply</h3><p>Within three business days. We look up your group or organization before approving, so every place goes to someone real.</p></div></li>
    <li><span class="n">3</span><div><h3>Your free year begins</h3><p>Sign in, sketch a client in general terms, and ask Chirp for skills that fit. Keep client details general, always.</p></div></li>
    <li><span class="n">4</span><div><h3>Survey at two months</h3><p>About 10 minutes, right inside Chirp Pro. We send a reminder, and it keeps your place for the rest of the year.</p></div></li>
    <li><span class="n">5</span><div><h3>Month twelve</h3><p>Choose a plan to keep going, or simply stop. No card was ever on file, so nothing charges by surprise.</p></div></li>
  </ol>
</div></section>

<section class="lp-sec lp-req" id="apply"><div class="lp-wrap lp-req-in">
  <div>
    <h2>Apply for a place</h2>
    <p>It takes about three minutes. We use what you share only to confirm who you are and the group you work with, and we never share it.</p>
    <ul class="lp-checks"><li>No professional license needed</li><li>Free for 12 months, no card</li><li>One short survey after two months</li><li>Your own login, just for you</li></ul>
    <p class="xs soft">Already applied? <a href="/pro?page=signin">Sign in</a> to see where things stand.</p>
    <p class="xs soft">Chirp Pro is a planning aid. It isn’t therapy, a medical device or a crisis service, and you make every decision about your group.</p>
  </div>
  <form class="card lp-form" method="post" action="/pro" id="applyForm">
    <input type="hidden" name="do" value="apply"><input type="hidden" name="t" value="{$tok}">
    <div class="hp" aria-hidden="true"><label for="a-hp">Leave this empty</label><input id="a-hp" name="company_site" tabindex="-1" autocomplete="off"></div>
    {$err}
    <div class="two"><div><label class="label" for="a-name">Your name, as clients will see it</label><input class="field" id="a-name" name="name" maxlength="80" required autocomplete="name" value="{$f('name')}" placeholder="For example: Dr. Rivera"></div>
    <div><label class="label" for="a-creds">Credentials</label><input class="field" id="a-creds" name="creds" maxlength="60" value="{$f('creds')}" placeholder="For example: LCSW, PhD, LPC-A"></div></div>
    <div><label class="label" for="a-role">Your role</label><select class="field" id="a-role" name="prole" required>{$roles}</select></div>
    <div class="two"><div><label class="label" for="a-org">Group, program or organization</label><input class="field" id="a-org" name="org" maxlength="120" required autocomplete="organization" value="{$f('org')}"></div>
    <div><label class="label" for="a-web">Its website, or your professional profile</label><input class="field" id="a-web" name="website" maxlength="200" required value="{$f('website')}" placeholder="Website, LinkedIn or Psychology Today"></div></div>
    <div><label class="label" for="a-group">Tell us about the group you work with</label><textarea class="field" id="a-group" name="group" rows="2" maxlength="600" required placeholder="For example: a weekly support group for first-year college students">{$f('group')}</textarea></div>
    <div class="two"><div><label class="label" for="a-lic">License number <span class="soft">(optional)</span></label><input class="field" id="a-lic" name="license" maxlength="40" value="{$f('license')}" placeholder="Only if you have one"></div>
    <div><label class="label" for="a-state">Issued by <span class="soft">(if licensed)</span></label><input class="field" id="a-state" name="lstate" maxlength="40" value="{$f('lstate')}" placeholder="For example: California"></div></div>
    <div><label class="label" for="a-sup">Clinical supervisor <span class="soft">(pre-licensed clinicians only)</span></label><input class="field" id="a-sup" name="supervisor" maxlength="120" value="{$f('supervisor')}"></div>
    <div class="two"><div><label class="label" for="a-dbt">Your DBT background</label><select class="field" id="a-dbt" name="dbt" required>{$dbt}</select></div>
    <div><label class="label" for="a-set">Where you use DBT skills</label><select class="field" id="a-set" name="setting" required>{$settings}</select></div></div>
    <div><label class="label" for="a-load">About how many people are in the groups you support?</label><select class="field" id="a-load" name="load" required>{$load}</select></div>
    <div><label class="label" for="a-plan">How would you use Chirp Pro in the next two months?</label><textarea class="field" id="a-plan" name="plan" rows="3" maxlength="1200" required placeholder="For example: planning a skill for each week of my group, and practicing how to coach it">{$f('plan')}</textarea></div>
    <div><label class="label" for="a-email">Email</label><input class="field" id="a-email" name="email" type="email" required autocomplete="email" value="{$f('email')}"><span class="xs soft">An email from your group or organization helps us approve you faster.</span></div>
    <div><label class="label" for="a-pw">Choose a password</label><input class="field" id="a-pw" name="password" type="password" minlength="10" required autocomplete="new-password"><span class="xs soft">At least 10 characters. You’ll use it to sign in to Chirp Pro.</span></div>
    <div><label class="label" for="a-heard">How did you hear about the program? <span class="soft">(optional)</span></label><input class="field" id="a-heard" name="heard" maxlength="120" value="{$f('heard')}"></div>
    <label class="lp-agree"><input type="checkbox" name="survey" value="1" required{$chk('survey')}> <span>I’ll complete a short survey (about 10 minutes) two months after I’m approved.</span></label>
    <label class="lp-agree"><input type="checkbox" name="own" value="1" required{$chk('own')}> <span>This account is for me only. I won’t share my login. Colleagues can apply for their own place.</span></label>
    <label class="lp-agree"><input type="checkbox" name="nophi" value="1" required{$chk('nophi')}> <span>I won’t enter client names or anything that could identify a client.</span></label>
    <label class="lp-agree"><input type="checkbox" name="agree" value="1" required{$chk('agree')}> <span>I agree to the program terms below, the <a href="/terms/" target="_blank" rel="noopener">Terms</a> and the <a href="/privacy/" target="_blank" rel="noopener">Privacy Policy</a>.</span></label>
    <button type="submit" class="btn btn-primary btn-block">Send my application</button>
  </form>
</div></section>

<section class="lp-sec lp-faq"><div class="lp-wrap">
  <h2>Questions people ask</h2>
  <details><summary>Do I need a professional license?</summary><p>No. Chirp Pro is for anyone connected with a group they feel will benefit from Chirp, from therapists and counselors to group leaders, coaches and program staff. If you are licensed, adding your number helps us approve you faster.</p></details>
  <details><summary>Is it really free for a whole year?</summary><p>Yes. Your program year starts the day we approve you and lasts 12 months. There’s no card on file, so nothing can charge you by surprise.</p></details>
  <details><summary>What happens if I don’t fill in the survey?</summary><p>We send a reminder when it’s due and another a week later. If it still isn’t done two weeks after the due date, Chirp Pro opens to the survey first. Send it, and everything picks up right where you left it.</p></details>
  <details><summary>Can my whole team join?</summary><p>Yes, and DBT teams are our favorite applicants. Each person applies for their own place, because every login belongs to one person. If you’d rather set up the whole team on a paid plan, <a href="/pro#request">request setup</a> and we’ll talk it through.</p></details>
  <details><summary>How do you decide who gets a place?</summary><p>Places are limited, so we look at the group you work with, your organization and its website before approving. DBT clinics and therapists are the ideal fit, and every kind of group is welcome to apply.</p></details>
  <details><summary>Do my clients need to pay for Chirp?</summary><p>Clients practice in Chirp, the member app, which has its own 14-day free trial. They decide whether to share their minutes and skills with you, and they can stop sharing at any time. Their chats are never shared.</p></details>
  <details><summary>Is Chirp Pro therapy or a medical tool?</summary><p>No. Chirp Pro is a planning aid that suggests standard DBT skills, out of more than 60, in its own words. You make every decision about your group, alongside your training and your organization’s guidelines.</p></details>
</div></section>

<section class="lp-sec"><div class="lp-wrap">
  <details class="lp-terms" id="terms"><summary><b>Program terms</b></summary>
  <ul>
    <li>One place per person. No professional license is needed. Places are approved by Chirp Support and limited in number. There are no codes, and places can’t be transferred, sold or shared.</li>
    <li>Your free year starts on the day of approval and ends 12 months later. Nothing is charged automatically when it ends.</li>
    <li>You agree to complete one short survey two months after approval. If it’s more than two weeks overdue, Chirp Pro asks for it before you continue.</li>
    <li>During the program, consult messages are limited to {$daily} a day and My clients to {$lim} linked clients. A paid plan removes these limits.</li>
    <li>Describe clients in general terms only. Never enter names, contact details, dates of birth or other identifying details.</li>
    <li>We may pause or end a place that is shared, misused or used for something other than supporting your group, and we’ll always email you first to talk it through.</li>
    <li>To keep places fair, we see when you sign in and how much you use Chirp Pro (counts and minutes only). We never see what you type.</li>
    <li>With your permission only, we may quote your survey answers. You choose whether your name is included.</li>
    <li>The Chirp <a href="/terms/">Terms</a> and <a href="/privacy/">Privacy Policy</a> apply. We may change or close the program for new applicants at any time; places already approved keep their full year.</li>
  </ul></details>
</div></section>
</main>
HTML;
    echo proSiteFoot() . proTidyScript() . '</body></html>';
    exit;
}

/** Status card while an application waits for review. */
function progWaitingCard(array $v, string $first): string
{
    $when = date('F j', (int) $v['created_at']);
    return <<<HTML
<div class="card lp-stat-card">
  <span class="tile t-mint" aria-hidden="true">📬</span>
  <h1>Thanks, {$first}. Your application is in</h1>
  <p class="lead">We got your Clinician Program application on {$when}. Lisa from Chirp Support reads every one herself and will email you within three business days.</p>
  <ol class="lp-steps tight">
    <li class="done"><span class="n">✓</span><div><h3>Application sent</h3><p>Your login is ready. Keep it handy for when you’re approved.</p></div></li>
    <li><span class="n">2</span><div><h3>We check your group or organization</h3><p>It’s how we keep every place for someone real.</p></div></li>
    <li><span class="n">3</span><div><h3>Your free year begins</h3><p>Consults, practice plans and My clients open the day you’re approved.</p></div></li>
  </ol>
  <div class="lp-cta"><a class="btn btn-primary" href="/pro?page=guide">Read the Chirp Pro guide</a><a class="btn btn-secondary" href="mailto:support@playchirp.com?subject=Clinician%20Program">Email Chirp Support</a></div>
</div>
HTML;
}

/** The program box at the top of Start inside Chirp Pro. */
function progAppBox(array $v): string
{
    $end = date('F j, Y', (int) $v['program_end']);
    $o = '<p><b>Clinician Program: free until ' . progH($end) . '.</b> Thank you for helping shape Chirp Pro.</p>';
    if (progSurveyDue($v)) {
        $by = date('F j', (int) $v['survey_due'] + PROG_SURVEY_GRACE * 86400);
        $o .= '<p class="note t-sand mt1"><span><b>Your two-month survey is ready.</b> It takes about 10 minutes. Please send it by ' . progH($by) . ' to keep your place.</span></p><p class="mt1"><a class="btn btn-primary btn-sm" href="/pro?page=survey">Open the survey</a></p>';
    } elseif (empty($v['survey_at']) && !empty($v['survey_due'])) {
        $o .= '<p class="xs soft">Your short survey opens on ' . progH(date('F j', (int) $v['survey_due'])) . '. We’ll remind you.</p>';
    }
    $o .= '<details class="mt1"><summary><b>Unlock everything with a paid plan</b></summary><p class="xs soft mt1">Adds your whole caseload in My clients, default settings for clients, training scenarios and no daily limit. Paying ends the free year early, so upgrade only when the extras are worth it to you.</p>' . proPlanButtons($v) . '</details>';
    return $o;
}

/** The two-month survey. $inline: print only the card (inside the status page). */
function progSurveyPage(array $v, string $error = '', array $form = [], bool $inline = false): void
{
    $radio = function (string $name, array $opts, bool $req = true) use ($form): string {
        $o = '<div class="sv-opts">';
        foreach ($opts as $k => $l) $o .= '<label><input type="radio" name="' . $name . '" value="' . progH((string) $k) . '"' . ((string) ($form[$name] ?? '') === (string) $k ? ' checked' : '') . ($req ? ' required' : '') . '> <span>' . progH((string) $l) . '</span></label>';
        return $o . '</div>';
    };
    $scale = function (string $name, int $lo, int $hi, string $left, string $right) use ($form): string {
        $o = '<div class="sv-scale" role="radiogroup">';
        for ($i = $lo; $i <= $hi; $i++) $o .= '<label><input type="radio" name="' . $name . '" value="' . $i . '"' . ((string) ($form[$name] ?? '') === (string) $i ? ' checked' : '') . ' required><span>' . $i . '</span></label>';
        return $o . '</div><p class="xs soft sv-ends"><span>' . progH($left) . '</span><span>' . progH($right) . '</span></p>';
    };
    $used = '<div class="sv-opts">';
    foreach (PROG_SURVEY_USE as $u) $used .= '<label><input type="checkbox" name="used[]" value="' . progH($u) . '"' . (in_array($u, (array) ($form['used'] ?? []), true) ? ' checked' : '') . '> <span>' . progH($u) . '</span></label>';
    $used .= '</div>';
    $t = fn(string $k) => progH((string) ($form[$k] ?? ''));
    $err = $error !== '' ? '<p class="lp-err" role="alert">' . progH($error) . '</p>' : '';
    $first = progH(progFirst($v));
    $lead = $inline
        ? 'Your free year is waiting just past this survey. It takes about 10 minutes, and everything picks up right where you left it.'
        : 'Thank you for two months with Chirp Pro. Ten honest minutes here shape what we build next. Questions with a star are required.';
    $card = '<form class="card lp-stat-card lp-form sv" method="post" action="/pro"><input type="hidden" name="do" value="survey">'
        . '<span class="tile t-mint" aria-hidden="true">📝</span><h1>' . ($inline ? 'One quick thing, ' . $first : 'Your two-month survey') . '</h1><p class="lead">' . $lead . '</p>' . $err
        . '<fieldset><legend class="label">How often have you used Chirp Pro? *</legend>' . $radio('often', PROG_SURVEY_OFTEN) . '</fieldset>'
        . '<fieldset><legend class="label">Which parts have you used?</legend>' . $used . '</fieldset>'
        . '<fieldset><legend class="label">How useful has Chirp Pro been for your work? *</legend>' . $scale('useful', 1, 5, '1 not useful', '5 very useful') . '</fieldset>'
        . '<fieldset><legend class="label">How faithful to DBT were its suggestions? *</legend>' . $scale('faithful', 1, 5, '1 often off-model', '5 spot on') . '</fieldset>'
        . '<fieldset><legend class="label">Have any clients used Chirp alongside your work? *</legend>' . $radio('clients', PROG_SURVEY_CLIENTS) . '</fieldset>'
        . '<div><label class="label" for="sv-best">What has helped you most?</label><textarea class="field" id="sv-best" name="best" rows="2" maxlength="2000">' . $t('best') . '</textarea></div>'
        . '<div><label class="label" for="sv-ess">What would make Chirp Pro essential for you? *</label><textarea class="field" id="sv-ess" name="essential" rows="3" maxlength="2000" required>' . $t('essential') . '</textarea></div>'
        . '<div><label class="label" for="sv-con">Did anything feel off-model, unsafe or wrong? Please tell us.</label><textarea class="field" id="sv-con" name="concerns" rows="2" maxlength="2000">' . $t('concerns') . '</textarea></div>'
        . '<fieldset><legend class="label">How likely are you to recommend Chirp Pro to a colleague? *</legend>' . $scale('nps', 0, 10, '0 not at all', '10 extremely likely') . '</fieldset>'
        . '<fieldset><legend class="label">When your free year ends, what will you most likely do? *</legend>' . $radio('next', PROG_SURVEY_NEXT) . '</fieldset>'
        . '<fieldset><legend class="label">What feels like a fair monthly price for one clinician? *</legend>' . $radio('price', PROG_SURVEY_PRICE) . '</fieldset>'
        . '<fieldset><legend class="label">May we quote what you wrote?</legend>' . $radio('quote_ok', PROG_SURVEY_QUOTE, false) . '</fieldset>'
        . '<div><label class="label" for="sv-q">A sentence we could quote <span class="soft">(optional)</span></label><textarea class="field" id="sv-q" name="quote" rows="2" maxlength="600">' . $t('quote') . '</textarea></div>'
        . '<button type="submit" class="btn btn-primary btn-block">Send my survey</button></form>';
    if ($inline) { echo $card; return; }
    header('Content-Type: text/html; charset=utf-8');
    echo proSiteHead('Chirp Pro survey', 'Your Chirp Pro Clinician Program survey.', false);
    $out = '<a class="btn btn-secondary btn-sm" href="/pro">Back to Chirp Pro</a>';
    echo '<body class="lp">' . proSiteTop($out) . '<main class="lp-sec"><div class="lp-wrap lp-status">' . $card . '</div></main>' . proSiteFoot() . proTidyScript() . '</body></html>';
    exit;
}
