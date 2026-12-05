<?php
// Words for Chirp Internal > Leads and outreach: stages, programs and the email each lead starts with.
// Edit freely. {hi}, {hook}, {org} and {sign} are filled in for each lead.
declare(strict_types=1);

const LEAD_STAGES = [
    'new'       => ['To contact', '#fff1c2'],
    'contacted' => ['Contacted', '#e3f0ff'],
    'replied'   => ['Replied', '#efe6ff'],
    'meeting'   => ['Call or meeting', '#dff5e8'],
    'won'       => ['Said yes', '#b9ebcd'],
    'notnow'    => ['Not now', '#eeede9'],
    'dnc'       => ['Do not contact', '#f6d9df'],
];

// Contact check: how sure we are about the email or contact route.
const LEAD_CHECKS = [
    'verified'    => ['Checked on their site', '#c9f0da', 'Email or phone confirmed on the organization’s own website.'],
    'fixed'       => ['Corrected', '#c9f0da', 'Your list had an old or wrong detail. It’s been replaced with what their website shows.'],
    'form'        => ['Use their form', '#e3f0ff', 'No email is published. Use their contact form, phone or LinkedIn.'],
    'unconfirmed' => ['Couldn’t confirm', '#fff1c2', 'The email couldn’t be found on a public page. Check it before sending.'],
    'problem'     => ['Problem', '#ffd9e0', 'The email is missing, broken or out of date. See the note.'],
    'nocontact'   => ['Needs a contact', '#fff1c2', 'Name only. Find the right person first.'],
    'unchecked'   => ['Not checked yet', '#eeede9', 'From a bought or pasted list. Glance at their website before sending.'],
];

// Program: label, short label, page, who signs, default first line.
const LEAD_PROGRAMS = [
    'clinicians' => ['Clinician Program: free year of Chirp Pro', 'Clinician Program', 'playchirp.com/clinicians', 'support', 'I came across your DBT work{in} and wanted to reach out.'],
    'expert'     => ['DBT expert: ask for feedback', 'Expert feedback', 'playchirp.com/clinicians', 'support', 'Your work has shaped how so many people learn these skills.'],
    'partner'    => ['Partner with Chirp (Chirp+ and Pro+)', 'Partner', 'playchirp.com/plus', 'partners', 'I’m reaching out because your clients learn coping skills with you, and most of the practice happens after they leave the room.'],
    'plans'      => ['Health plan member benefit', 'Health plan', 'playchirp.com/health-plans', 'partners', ''],
    'work'       => ['Chirp for Work (staff)', 'Chirp for Work', 'playchirp.com/work', 'partners', 'People who care for others all day rarely get much care themselves.'],
    'families'   => ['Chirp for Families', 'Families', 'playchirp.com/families', 'support', ''],
    'education'  => ['Chirp for Education', 'Education', 'playchirp.com/education', 'support', ''],
    'frontline'  => ['Chirp Frontline', 'Frontline', 'playchirp.com/frontline', 'support', ''],
    'campus'     => ['Chirp Campus', 'Campus', 'playchirp.com/campus', 'support', ''],
    'awareness'  => ['Spread the word (associations, agencies)', 'Spread the word', 'playchirp.com', 'support', 'I’m reaching out because {org} connects so many people who care about mental health.'],
];

const LEAD_SIGN = [
    'support'  => "Lisa, Chirp Support\nsupport@playchirp.com",
    'partners' => "Lisa, Chirp Support\npartners@playchirp.com",
];

// Business emails need a postal address (US CAN-SPAM rule). Kept small, at the very end.
const LEAD_FOOTER = "Chirp, 8282 Calvine Road #1080, Sacramento, CA 95828";

const LEAD_TEMPLATES = [
    'clinicians' => ['A free year of Chirp Pro for your DBT team', "{hi}

I’m Lisa, the creator of Chirp, a DBT skills practice app for ages 13 and up. {hook}

Chirp Pro is the clinician side. It helps you choose skills for a client, walk through a behavior chain, rehearse a hard conversation and print a practice plan with room to write. Clients who choose to can share their practice minutes and the skills they used, never their chats.

I’m offering a free year of Chirp Pro to a small group of DBT clinicians. In return, I ask for a 10-minute survey after two months. Each clinician can apply for their own place here:
playchirp.com/clinicians

If a short call would help your team decide, just reply and we’ll find a time. And if it isn’t a fit, tell me and I won’t follow up.

{sign}"],
    'expert' => ['Would you take a look at a DBT skills practice app?', "{hi}

I’m Lisa, the creator of Chirp, a skills practice app built on DBT for ages 13 and up. {hook}

Chirp helps people practice skills between sessions, in plain words, at any hour. Chirp Pro helps clinicians plan that practice. It isn’t therapy and doesn’t try to be.

I’d be grateful for 15 minutes of your honest feedback, even if it’s only what you would change. If you’d like to look first, clinicians can try Chirp Pro free for a year at playchirp.com/clinicians.

Thank you for all you’ve given this field.

{sign}"],
    'partner' => ['Skills practice for your clients between sessions', "{hi}

I’m Lisa, the creator of Chirp, a DBT-based skills practice app for ages 13 and up. {hook}

Chirp gives each person a private place to practice skills for cravings, big feelings and hard conversations, at any hour, including after discharge. It runs in any phone or computer browser, so there’s nothing to download. Your staff can apply for a free year of Chirp Pro to plan skills practice, and clients who choose to can share their practice minutes and the skills they used with your team, never their chats.

For a whole program, I set everything up with you by hand, and nothing is billed until you approve it. You can see how it works here:
playchirp.com/plus

Would a 15-minute call be useful? If it isn’t a fit, just say so and I won’t follow up.

{sign}"],
    'plans' => ['Chirp as a member benefit', "{hi}

I’m Lisa, the creator of Chirp, a DBT-based skills practice app for ages 13 and up. {hook}

Health plans can offer Chirp as a member benefit, the way many offer meditation or coaching apps. Chirp is more specific: it teaches the skills for intense emotions, urges and conflict, at any hour, with no download needed.

A short overview with sources:
https://playchirp.com/health-plans/

Would a 20-minute call be useful? If it isn’t a fit, just say so and I won’t follow up.

{sign}"],
    'work' => ['A little support for your care team', "{hi}

I’m Lisa, the creator of Chirp, a skills app for staying steady in hard moments. {hook}

Care work brings a lot of hard moments: a family member who is upset, a long shift, a loss that stays with you on the drive home. Chirp for Work gives each person on your team simple skills for staying calm, listening well and asking for what they need, in plain words, at any hour.

Each person uses Chirp privately. Your organization sees how many people joined, never what anyone said. It’s $4.99 a month for each person who joins, with no long-term contract.

More here: playchirp.com/work

If it isn’t a fit, just let me know and I won’t follow up.

{sign}"],
    'families' => ['A calmer way through hard moments at home', "{hi}

I’m Lisa, the creator of Chirp. {hook}

Chirp for Families gives each person 13 and up their own place to practice simple skills for big feelings, and gives the whole family the same words for hard moments. It respects every kind of family, and there’s nothing to download.

If you work with families, I’d love to set up codes for the people you serve. It takes a short call, and nothing is due until you’re ready.

playchirp.com/families

{sign}"],
    'education' => ['A free year of Chirp Pro for your work with students', "{hi}

I’m Lisa, the creator of Chirp. {hook}

Chirp for Education gives school counselors, teachers and youth staff a free year of Chirp Pro to plan what to say in hard moments, practice the conversation first and print a simple handout. Students 13 and up can use Chirp themselves, and their chats always stay private.

No license needed and no card. I ask for a short survey after two months. You can apply here:
playchirp.com/education

{sign}"],
    'frontline' => ['For the people who show up first', "{hi}

I’m Lisa, the creator of Chirp. {hook}

Chirp Frontline helps responders, outreach workers and shelter staff stay steady when someone is yelling, scared or shutting down, and come back down after a hard call. For staff codes, your agency sees how many people joined, never what anyone said.

Peer support leads, trainers and shelter staff can apply for a free year of Chirp Pro. It sits alongside your training and peer support, never in place of them.

playchirp.com/frontline

{sign}"],
    'campus' => ['Skills for the years when everything changes at once', "{hi}

I’m Lisa, the creator of Chirp. {hook}

Chirp Campus gives students a skills app they can open at 2 a.m., in plain words, for loneliness, stress, roommates and big feelings, with nothing to download. Counselors, advisors and residence life staff can apply for a free year of Chirp Pro to plan hard conversations and make simple handouts.

Many campuses start with one residence hall, team or first-year program. Students choose whether to share their practice, and nobody at the school ever sees their chats.

playchirp.com/campus

{sign}"],
    'awareness' => ['A DBT skills practice app your members might find useful', "{hi}

I’m Lisa, the creator of Chirp, a skills practice app built on DBT for ages 13 and up. {hook}

Chirp helps people practice skills for big feelings, urges and hard conversations between appointments, in plain words, at any hour. For clinicians, Chirp Pro helps plan that practice, and I’m offering a free year to clinicians who agree to a short survey at two months.

If it seems useful to the people you serve, I’d be glad to send a short overview for a newsletter or resource list, or to hear what you would change.

playchirp.com
playchirp.com/clinicians

Thank you for your time.

{sign}"],
];
