<?php
// playchirp.com/health-plans/ : information for health plans, counties, employers and care teams.
// Public (so emails can link to it), not linked from the site, hidden from search engines.
// Honest by design: Chirp has no clinical trial yet and no health plan partnerships yet. Keep it that way
// until both are true. Every number on this page has a numbered source in $refs.
declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-cache');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
$mail = 'partners@playchirp.com';
$mailto = 'mailto:' . $mail . '?subject=' . rawurlencode('Chirp for our members');

$refs = [
    1 => ['HRSA National Center for Health Workforce Analysis. State of the Behavioral Health Workforce, 2025. December 2025.', 'https://bhw.hrsa.gov/sites/default/files/bureau-health-workforce/data-research/Behavioral-Health-Workforce-Brief-2025.pdf'],
    2 => ['KFF. Mental Health Care Health Professional Shortage Areas (HPSAs), HRSA data as of December 31, 2025.', 'https://www.kff.org/mental-health/state-indicator/mental-health-care-health-professional-shortage-areas-hpsas/'],
    3 => ['Linardon J, Torous J, Firth J, et al. Current evidence on the efficacy of mental health smartphone apps for symptoms of depression and anxiety: a meta-analysis of 176 randomized controlled trials. World Psychiatry. 2024;23(1):139-149.', 'https://pmc.ncbi.nlm.nih.gov/articles/PMC10785982/'],
    4 => ['Kazantzis N, Whittington C, Dattilio F. Meta-analysis of homework effects in cognitive and behavioral therapy: a replication and extension. Clinical Psychology: Science and Practice. 2010;17(2):144-156.', 'https://pubmed.ncbi.nlm.nih.gov/?term=Kazantzis+Whittington+Dattilio+homework+meta-analysis+2010'],
    5 => ['Neacsiu AD, Rizvi SL, Linehan MM. Dialectical behavior therapy skills use as a mediator and outcome of treatment for borderline personality disorder. Behaviour Research and Therapy. 2010;48(9):832-839.', 'https://doi.org/10.1016/j.brat.2010.05.017'],
    6 => ['Neacsiu AD, Eberle JW, Kramer R, Wiesmann T, Linehan MM. Dialectical behavior therapy skills for transdiagnostic emotion dysregulation: a pilot randomized controlled trial. Behaviour Research and Therapy. 2014;59:40-51.', 'https://doi.org/10.1016/j.brat.2014.05.005'],
    7 => ['McCauley E, Berk MS, Asarnow JR, et al. Efficacy of dialectical behavior therapy for adolescents at high risk for suicide: a randomized clinical trial. JAMA Psychiatry. 2018;75(8):777-785.', 'https://doi.org/10.1001/jamapsychiatry.2018.1109'],
    8 => ['Linardon J, Anderson C, McClure Z, et al. A dialectical behavior therapy skills training smartphone app for recurrent binge eating: a randomized clinical trial. Psychological Medicine. 2024;54(16):4646-4657.', 'https://doi.org/10.1017/S0033291724002800'],
    9 => ['California Department of Health Care Services. Behavioral Health Virtual Services Platform: BrightLife Kids and Soluna (CYBHI). Updated 2026.', 'https://www.dhcs.ca.gov/CYBHI/Pages/BHVS-Platform.aspx'],
];
$c = fn(int ...$n) => '<sup class="cite">' . implode(', ', array_map(fn($i) => '<a href="#ref' . $i . '">' . $i . '</a>', $n)) . '</sup>';
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Chirp for health plans and care teams</title>
<meta name="description" content="Chirp is a self-guided DBT skills practice app for ages 13 and up. Information for health plans, counties, employers and care teams.">
<link rel="icon" href="/chirp-icon-v3.ico" sizes="any"><link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3">
<style>
@font-face{font-family:"Baloo 2";font-weight:600 800;font-display:swap;src:url(/fonts/baloo2.woff2) format("woff2")}
:root{--ink:#14121f;--soft:#57536a;--page:#f7f6f2;--hair:#e6e3dc;--navy:#001c38;--teal:#0b7a75;--purple:#6a2fe0;--coral:#c8321e;--sun:#fed35d;--mint:#e3f5ec;--sky:#e6efff;--lilac:#efe7ff;--blush:#ffe9ee;--cream:#fff6d8;--field:#faf9f6}
*{box-sizing:border-box}html{scroll-behavior:smooth;scroll-padding-top:70px}
body{margin:0;font:16px/1.45 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--page);color:var(--ink);-webkit-font-smoothing:antialiased}
h1,h2,h3{font-family:"Baloo 2",system-ui,sans-serif;font-weight:800;letter-spacing:-.01em;text-wrap:balance;margin:0}
p,li,dd{text-wrap:pretty}.lead,.sub,.stat p,.card p{text-wrap:pretty}
a{color:var(--purple)}
.wrap{max-width:1120px;margin:0 auto;padding:0 16px}
.bar{position:sticky;top:0;z-index:5;background:var(--navy);color:#fff}
.bar .wrap{display:flex;align-items:center;gap:14px;height:56px}
.brand{display:flex;align-items:center;gap:8px;color:#fff;text-decoration:none;font:800 22px "Baloo 2",system-ui,sans-serif}.brand img{width:32px;height:32px}
.bar nav{display:flex;gap:4px;overflow-x:auto;scrollbar-width:none;margin-left:auto}.bar nav::-webkit-scrollbar{display:none}
.bar nav a{color:#dfe7f2;text-decoration:none;font-weight:700;font-size:14px;padding:7px 11px;border-radius:999px;white-space:nowrap}.bar nav a:hover{background:rgba(255,255,255,.12);color:#fff}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--sun);color:var(--ink);border:0;border-radius:999px;padding:11px 20px;font:800 15.5px system-ui,sans-serif;text-decoration:none;white-space:nowrap}
.btn.ghost{background:#fff;box-shadow:inset 0 0 0 2px var(--ink)}.btn.sm{padding:7px 14px;font-size:14px}
.btn:focus-visible,a:focus-visible{outline:3px solid var(--purple);outline-offset:2px}
.hero{display:grid;grid-template-columns:1.25fr 1fr;gap:22px;align-items:start;padding:26px 0 6px}
.k{font-size:12.5px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--teal)}
h1{font-size:clamp(30px,4.6vw,46px);line-height:1.06;margin:6px 0 10px}
.lead{font-size:18px;margin:0 0 16px;color:#2b2838}
.cta{display:flex;gap:10px;flex-wrap:wrap}
.card{background:#fff;border:1px solid var(--hair);border-radius:20px;padding:16px 18px}
.glance{background:var(--navy);color:#fff;border:0}.glance h2{font-size:21px;margin-bottom:6px}
.glance dl{margin:0;display:grid;grid-template-columns:104px 1fr;gap:0}.glance dt,.glance dd{margin:0;padding:6px 0;border-top:1px solid rgba(255,255,255,.14);font-size:14.5px}
.glance dt{font-size:11.5px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--sun);padding-top:8px}
.glance dt:first-of-type,.glance dd:first-of-type{border-top:0}
section{margin:30px 0 0}.sh{max-width:800px;margin-bottom:12px}.sh h2{font-size:clamp(24px,3vw,30px);line-height:1.1;margin:4px 0 4px}.sub{margin:0;color:var(--soft)}
.tag{display:inline-block;font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;padding:3px 10px;border-radius:999px;color:#fff}
.t-coral{background:var(--coral)}.t-teal{background:var(--teal)}.t-purple{background:var(--purple)}.t-navy{background:var(--navy)}
.stats{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr))}
.stat{background:#fff;border:1px solid var(--hair);border-top:6px solid var(--coral);border-radius:18px;padding:14px 16px}
.stat b{display:block;font:800 36px/1 "Baloo 2",system-ui,sans-serif;color:var(--coral)}.stat p{margin:6px 0 0;font-size:15px}
.g4{grid-template-columns:repeat(auto-fit,minmax(min(100%,420px),1fr))!important}
.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr))}
.tile{border-radius:18px;padding:16px 18px;border:0}.tile h3{font-size:19px;line-height:1.2;margin-bottom:4px}.tile p{margin:0;font-size:15px}
.tile .chirp{margin-top:8px;padding-top:8px;border-top:1px dashed rgba(20,18,31,.18);font-weight:650}
.mint{background:var(--mint)}.sky{background:var(--sky)}.lilac{background:var(--lilac)}.blush{background:var(--blush)}.cream{background:var(--cream)}
.honest{display:flex;gap:14px;align-items:flex-start;background:var(--cream);border:2px solid #e8c34a;border-radius:18px;padding:14px 16px;margin-bottom:12px}
.honest .i{font-size:26px;line-height:1}.honest p{margin:0}
.models{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(min(100%,245px),1fr))}
.model{background:#fff;border:1px solid var(--hair);border-radius:18px;padding:16px;display:flex;flex-direction:column;gap:6px}
.model h3{font-size:20px}.model p{margin:0;font-size:15px}.model .who{font-size:13.5px;color:var(--soft);font-weight:700}
.m1{border-top:6px solid var(--sun)}.m2{border-top:6px solid var(--purple)}.m3{border-top:6px solid var(--teal)}.m4{border-top:6px solid var(--navy)}
.pay{display:grid;gap:10px}.pay .row{display:grid;grid-template-columns:200px 1fr;gap:14px;background:#fff;border:1px solid var(--hair);border-radius:16px;padding:12px 16px}
.pay .row b{font-size:15.5px}.pay .row p{margin:0;font-size:15px}
.when{display:inline-block;margin-left:8px;font-size:12.5px;font-weight:800;color:var(--teal)}
.checks{list-style:none;margin:0;padding:0;display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr))}
.checks li{background:#fff;border:1px solid var(--hair);border-radius:14px;padding:10px 14px 10px 42px;position:relative;font-size:15px}
.checks li::before{content:"✓";position:absolute;left:14px;top:9px;width:20px;height:20px;border-radius:50%;background:var(--teal);color:#fff;font-size:12px;font-weight:900;display:grid;place-items:center}
.contact{display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap;background:var(--navy);color:#fff;border-radius:20px;padding:18px 20px;margin-top:30px}
.contact h2{font-size:24px}.contact p{margin:4px 0 0;color:#dfe7f2}.contact .who{display:flex;gap:12px;align-items:center}.contact img{width:56px;height:56px;border-radius:50%;object-fit:cover;border:2px solid var(--sun)}
.refs{font-size:13.5px;color:var(--soft);padding-left:22px;margin:0}.refs li{margin:5px 0}.refs a{word-break:break-word}
.cite{font-size:11px;font-weight:800;margin-left:1px}.cite a{text-decoration:none}
footer{margin-top:26px;border-top:1px solid var(--hair);padding:14px 0 34px;font-size:13.5px;color:var(--soft)}footer p{margin:3px 0}
@media (max-width:860px){.hero{grid-template-columns:1fr}.pay .row{grid-template-columns:1fr;gap:2px}.bar nav{display:none}.bar .btn{margin-left:auto}}
@media print{.bar,.cta{display:none}body{background:#fff}}
</style></head><body>
<header class="bar"><div class="wrap"><a class="brand" href="/"><img src="/mascot-128.png" alt="" width="32" height="32">Chirp</a>
<nav aria-label="On this page"><a href="#gap">The gap</a><a href="#staff">Care teams</a><a href="#independence">Independence</a><a href="#evidence">Evidence</a><a href="#ways">Ways to offer</a><a href="#paying">Paying for it</a><a href="#privacy">Privacy</a></nav>
<a class="btn sm" href="<?= $h($mailto) ?>">Talk with us</a></div></header>

<main class="wrap">
<div class="hero">
  <div>
    <div class="k">For health plans, counties, employers and care teams</div>
    <h1>DBT skills your members can practice on their own, at any hour</h1>
    <p class="lead">Chirp is a self-guided app for learning and practicing Dialectical Behavior Therapy (DBT) skills, for ages 13 and up. Members get help in the hard moment itself, between visits and on waitlists, while your care teams spend their time where people need them most.</p>
    <div class="cta"><a class="btn" href="<?= $h($mailto) ?>">Ask for a live demo</a><a class="btn ghost" href="#evidence">See the evidence</a></div>
  </div>
  <div class="card glance"><h2>Chirp at a glance</h2><dl>
    <dt>What</dt><dd>A DBT skills practice app with a friendly AI guide, built on Claude by Anthropic</dd>
    <dt>Skills</dt><dd>26 DBT skill cards across all four modules, 100+ short tools, chain analysis and role-play practice</dd>
    <dt>Who</dt><dd>Ages 13 and up, on any phone or computer, with no download needed</dd>
    <dt>Privacy</dt><dd>Chats are never saved. No ads, no trackers, and no data sales</dd>
    <dt>Safety</dt><dd>Crisis support on every screen: 988, text HOME to 741741, and 911</dd>
    <dt>Status</dt><dd>Live at playchirp.com. Not a medical device and not a replacement for treatment</dd>
  </dl></div>
</div>

<section id="gap"><div class="sh"><span class="tag t-coral">The gap</span><h2>There aren’t enough clinicians for the hours between visits</h2><p class="sub">Most of life happens outside an appointment. The workforce shortage means many people wait weeks for a first visit, and then go days between sessions with nothing to practice on.</p></div>
<div class="stats">
  <div class="stat"><b>137M</b><p>Americans, about 40%, live in a federal mental health professional shortage area.<?= $c(1) ?></p></div>
  <div class="stat"><b>~100,000</b><p>psychologists short nationally by 2038, plus a similar gap in mental health counselors.<?= $c(1) ?></p></div>
  <div class="stat"><b>23%</b><p>of the need for mental health clinicians is met in California’s shortage areas, home to 11.5 million people.<?= $c(2) ?></p></div>
</div></section>

<section id="staff"><div class="sh"><span class="tag t-teal">Care teams</span><h2>How Chirp takes pressure off your staff</h2><p class="sub">Chirp doesn’t replace clinicians. It gives members a useful, safe place to start and to keep practicing, so visits can go further.</p></div>
<div class="grid g4">
  <div class="tile mint"><h3>A self-guided first step</h3><p>Across 176 randomized trials, mental health apps reduced depression and anxiety symptoms compared with control groups, with the largest effects from skills-based approaches.<?= $c(3) ?></p><p class="chirp">Members can start Chirp the same day, while they wait for care or alongside it.</p></div>
  <div class="tile sky"><h3>Practice between visits</h3><p>People who practice skills between sessions get better results. A review of 23 studies found a clear link between practice and improvement.<?= $c(4) ?></p><p class="chirp">Chirp turns a session’s lesson into practice members can do tonight, with prompts in plain words.</p></div>
  <div class="tile lilac"><h3>Faster planning for staff</h3><p>With Chirp Pro, a clinician, peer worker or care manager describes a situation without names and gets suggested skills, a practice plan and a printable handout.</p><p class="chirp">Less time building homework, and more time with people.</p></div>
  <div class="tile cream"><h3>No integration project</h3><p>Members join with a code your team hands out. There is no member file to send, no EHR connection to build and no IT ticket to wait on.</p><p class="chirp">Launch with a flyer, a text message or a line in your member newsletter.</p></div>
</div></section>

<section id="independence"><div class="sh"><span class="tag t-purple">Independence</span><h2>Skills people own and can use without a clinician in the room</h2><p class="sub">DBT was designed so people learn concrete skills they can use on their own. The research shows that using those skills is what drives change.</p></div>
<div class="grid g4">
  <div class="tile lilac"><h3>Skills use is the engine</h3><p>In three randomized trials, people in DBT used three times more skills, and that skills use fully explained their drop in suicide attempts and depression.<?= $c(5) ?></p></div>
  <div class="tile sky"><h3>Skills training on its own works</h3><p>For adults with depression or anxiety and strong emotional swings, DBT skills training alone cut emotion dysregulation and anxiety more than a support group did.<?= $c(6) ?></p></div>
  <div class="tile mint"><h3>Proven with teens</h3><p>DBT is a well-established treatment for adolescents with self-harm, reducing suicide attempts and self-injury in a multi-site randomized trial.<?= $c(7) ?></p></div>
  <div class="tile blush"><h3>DBT skills on a phone</h3><p>In a randomized trial with 576 adults, a DBT skills app reduced binge eating compared with a waitlist, showing that skills can be taught well at scale.<?= $c(8) ?></p></div>
</div></section>

<section id="evidence"><div class="sh"><span class="tag t-navy">Evidence</span><h2>Our evidence, stated plainly</h2></div>
<div class="honest"><span class="i" aria-hidden="true">🔎</span><p><b>Chirp itself has not been tested in a clinical trial yet.</b> The studies on this page are about DBT skills and digital self-help, the approaches Chirp is built on. We want to measure Chirp’s own results with our first partners, and we welcome an independent evaluation.</p></div>
<div class="grid">
  <div class="tile cream"><h3>What we can report from day one</h3><p>Anonymous totals: members who joined, active days, skills practiced, tools used and return visits. Partners see time spent and skills completed, never conversations.</p></div>
  <div class="tile mint"><h3>What we would measure with you</h3><p>Standard check-ins such as PHQ-9, GAD-7 and an emotion regulation scale at the start and at 90 days, with each member’s consent, shared with you only as group results.</p></div>
  <div class="tile sky"><h3>What we are building toward</h3><p>An independent outcomes study with a research partner, so Chirp’s results can be judged on their own and not only on the research behind DBT.</p></div>
</div></section>

<section id="ways"><div class="sh"><span class="tag t-teal">Ways to offer Chirp</span><h2>Four ways to bring Chirp to your members and staff</h2><p class="sub">Pick one or combine them. Every partner signs a simple partner agreement, with no long-term contract.</p></div>
<div class="models">
  <div class="model m1"><span class="who">For members</span><h3>Chirp</h3><p>Full Chirp accounts paid by you. Members redeem a code and never see a bill. You pay only for people who join.</p></div>
  <div class="model m2"><span class="who">Your brand, our skills</span><h3>Chirp+</h3><p>A co-branded version with your logo, your phone numbers and your programs inside the app, always powered by Chirp.</p></div>
  <div class="model m3"><span class="who">For care teams</span><h3>Chirp Pro</h3><p>For clinicians, peer workers and care managers. Suggests skills, builds practice plans and handouts, and shows linked members’ time and skills.</p></div>
  <div class="model m4"><span class="who">The full program</span><h3>Chirp Pro+</h3><p>Chirp+ for members and Chirp Pro for staff, with one dashboard and simple flat monthly pricing.</p></div>
</div></section>

<section id="paying"><div class="sh"><span class="tag t-coral">Paying for it</span><h2>How plans and programs usually pay for a skills app</h2><p class="sub">Chirp is offered as a self-care and education resource. It is not billed as a medical service, so it fits the budgets that already pay for wellness and self-care tools.</p></div>
<div class="pay">
  <div class="row"><b>Member benefit</b><p>Many health plans already give members free self-care apps as part of their benefits. Chirp can be offered the same way, as a no-cost extra for members.</p></div>
  <div class="row"><b>Medi-Cal and public programs</b><p>California already funds free digital behavioral health apps for families statewide, used by more than 500,000 people.<?= $c(9) ?> Medi-Cal plans and counties can offer Chirp through community and prevention funds.</p></div>
  <div class="row"><b>Medicare Advantage</b><p>Plans can include extra benefits beyond Original Medicare, such as wellness programs, and Chirp can be one of them for older adults and caregivers.</p></div>
  <div class="row"><b>Employers and unions</b><p>Offered alongside an employee assistance program as a self-help resource for employees and their teens.</p></div>
  <div class="row"><b>Outcomes-based contracts</b><p>Once we measure results together, part of the fee can depend on agreed outcomes, such as engagement and symptom check-ins.<span class="when">As our data grows</span></p></div>
</div></section>

<section id="privacy"><div class="sh"><span class="tag t-navy">Privacy and safety</span><h2>Privacy and safety, built in from the start</h2></div>
<ul class="checks">
  <li>Chats are never saved. Each conversation starts fresh and disappears when it ends.</li>
  <li>No ads, no third-party trackers, and member data is never sold or shared for marketing.</li>
  <li>Code-based joining, so no member list or health information has to change hands.</li>
  <li>Built for ages 13 and up and COPPA compliant, with an age check before anyone starts.</li>
  <li>Crisis lines on every screen, plus a safety check on every message that can show 988 right away.</li>
  <li>Staff and partners see time spent and skills completed, only when a member chooses to share.</li>
</ul></section>

<div class="contact"><div class="who"><img src="/photos/lisa-davis-sm.webp" alt="Lisa Davis" width="56" height="56"><div><h2>Let’s talk about your members</h2><p>Lisa Davis, founder of Chirp. I’ll show you Chirp live and answer every question.</p></div></div><a class="btn" href="<?= $h($mailto) ?>"><?= $h($mail) ?></a></div>

<section id="sources"><div class="sh"><h2>Sources</h2></div><ol class="refs">
<?php foreach ($refs as $i => [$t, $u]): ?><li id="ref<?= $i ?>"><?= $h($t) ?> <a href="<?= $h($u) ?>" rel="noopener" target="_blank"><?= $h(preg_replace('#^https?://(www\.)?#', '', $u)) ?></a></li>
<?php endforeach; ?></ol></section>

<footer><p>Chirp is an educational skills app from NewPath Innovations. It is not therapy, not a medical device and not a replacement for professional care. In a crisis, call or text 988 in the US, or text HOME to 741741.</p><p>© <?= date('Y') ?> NewPath Innovations, 8282 Calvine Road #1080, Sacramento, CA 95828 · <a href="/terms/">Terms</a> · <a href="/privacy/">Privacy</a></p></footer>
</main>
</body></html>
