<?php
// News releases that publish themselves. Each one stays hidden from /newsroom and /press until its
// 'publish' time (Pacific), then shows up on its own: nobody has to upload anything on the day.
// press-lib.php pressContent() adds the ones that are due. Loading this file prints nothing.
// Copy rules: see scripts/press_public.py. Only quote Lisa with quotes she has already published.
declare(strict_types=1);

return [
    // Shown at the end of the copy/download text.
    'contact' => 'Lisa Davis, news@playchirp.com',
    'boilerplate' => "About Chirp\nChirp is a mobile-friendly app for practicing Dialectical Behavior Therapy (DBT) skills, created by Lisa Davis. People tell Chirp what's going on in their own words, and it guides them to a skill that fits, from calming down in a hard moment to working through what led up to it. Chirp includes skill cards for core skills in all four DBT modules, more than 100 quick tools, guided chain analysis and a daily plan shaped by how you feel. It's for ages 13 and up and costs $4.99 a month or $49.99 a year. Every chat starts fresh and is never saved. Chirp is an educational skills app, not a medical service. Learn more at playchirp.com.",
    'releases' => [
        [
            'slug' => 'release-tools-for-2027',
            'publish' => '2027-01-01 05:59',
            'title' => 'Chirp opens 2027 with a 30-day free trial of its everyday skills app',
            'dek' => 'For January, Mental Wellness Month, new members get more than twice the usual time to try practical tools for stress, big feelings and hard conversations.',
            'body' => <<<'T'
SACRAMENTO, Calif., January 1, 2027 — Chirp, the skills app for big feelings and hard moments, is starting the new year with a longer free trial. People who join in January get 30 days to try every part of Chirp, up from the usual 14.

January is Mental Wellness Month, and a new year often starts with a list of things to fix. Chirp offers something more useful than a resolution: a set of tools to reach for when the year gets hard. People type what's going on in their own words, and Chirp suggests a skill that fits and walks them through it, usually in about a minute.

"Skills practice shouldn't be a luxury," said Lisa Davis, creator of Chirp. "That's why Chirp costs less than a coffee a month, with every feature included."

**Tools for 2027**

• For the moment stress spikes: more than 100 quick tools, from paced breathing to grounding, that work in a few minutes
• For the conversation you keep putting off: practice it with Chirp first, and choose how tough the other person will be
• For the day that went wrong: a guided look back that shows what led up to it and where next time could go differently
• For ordinary days: a mood check-in and a short daily plan, because skills practiced on calm days are easier to find on hard ones

The skills come from Dialectical Behavior Therapy (DBT), a well-researched approach that teaches mindfulness, distress tolerance, emotion regulation and interpersonal effectiveness. No DBT experience is needed. Chirp uses everyday words from the start, and people who are learning DBT can switch to the skill names.

**How the January trial works**

The 30-day trial is for new members who join from January 1 through January 31, 2027, Pacific time, and covers both the monthly and yearly plans. A card is needed to sign up, and nothing is charged until the trial ends. After that, Chirp is $4.99 a month or $49.99 a year. Members can cancel in Settings before the trial ends and pay nothing. Details are at playchirp.com/mental-wellness-month.

Chirp works in any phone or computer browser, so there is nothing to download. It is for ages 13 and up, and members must be 18 or older to purchase. Every chat starts fresh and is never saved, and there are no ads.

Chirp is an educational skills app, not a medical service, therapy or an emergency service. If you're in crisis, call or text 988 in the US, or text HOME to 741741.
T,
            'cta' => ['Ready to try it?', 'Join in January and your first 30 days are free. Tell Chirp what’s going on, and it walks you through a skill that fits.', '/join/', 'Start your free trial'],
        ],
        [
            'slug' => 'release-plain-talk',
            'publish' => '2027-01-08 05:59',
            'title' => 'Chirp teaches DBT coping skills in plain talk, with no therapy vocabulary needed',
            'dek' => 'Members choose everyday words or DBT terms, and can switch whenever they like. The skills stay the same.',
            'body' => <<<'T'
SACRAMENTO, Calif., January 8, 2027 — TIPP. DEAR MAN. Opposite Action. The skills taught in Dialectical Behavior Therapy (DBT) are practical and well studied, but their names can sound like a class you missed. Chirp, the app for practicing those skills, lets people choose how it talks with them: Plain talk or DBT terms.

Plain talk is the starting point for every member. Instead of asking someone to remember an acronym in the middle of a bad night, Chirp says what to do in ordinary words.

**The same skill, two ways to say it**

• "Cool your body down fast" is TIPP
• "Ask for what you need" is DEAR MAN
• "Pause before you act" is STOP
• "Does the feeling fit the facts?" is Check the Facts

People who are in a DBT program, or who want to learn the language, can choose DBT terms and see the skill names they would hear in a group. Chirp asks once, right after sign-up. Members can change their answer in Settings, or with a switch at the top of any chat.

"In DBT training they tell you to practice, practice, practice," said Lisa Davis, creator of Chirp. "Then one day a skill kicks in on its own. Chirp makes that everyday practice a little easier to keep up."

**Who it's for**

Plain talk is meant for people who have never heard of DBT, who can't get to a therapist or a skills group right now, or who simply want help with an ordinary hard moment: a text they regret, a tense dinner, a worry that shows up at 2 a.m. DBT terms suit people who are learning the skills with a professional and want their practice to match.

Either way, Chirp includes skill cards for core skills in all four DBT areas, more than 100 quick tools, practice for hard conversations and a short daily plan.

Chirp is for ages 13 and up and works in any phone or computer browser at playchirp.com. It costs $4.99 a month or $49.99 a year. New members who join by January 31, 2027 get a 30-day free trial, up from the usual 14. A card is needed to sign up, and members can cancel before the trial ends and pay nothing.

Chirp is an educational skills app, not a medical service, therapy or an emergency service. If you're in crisis, call or text 988 in the US, or text HOME to 741741.
T,
            'cta' => ['Try it in plain talk', 'Tell Chirp what’s going on in your own words. You can switch to DBT terms whenever you like.', '/join/', 'Start your free trial'],
        ],
        [
            'slug' => 'release-chirp-for-work',
            'publish' => '2027-01-15 05:59',
            'title' => 'Chirp for Work helps managers and teams handle the conversations they dread',
            'dek' => 'Employees rehearse hard talks privately before they have them. Employers pay only for the people who join, with no long-term contract.',
            'body' => <<<'T'
SACRAMENTO, Calif., January 15, 2027 — The third Monday in January is often called Blue Monday, a label that began as a publicity idea rather than a scientific finding. The hard moments people have at work are real all year. Chirp for Work gives managers and teams a private place to practice for them.

Feedback nobody wants to give. A meeting that goes sideways. A deadline that can't be met. With Chirp for Work, each person can type out the situation, get a simple skill that fits, and rehearse the conversation before it happens.

**For managers**

• Give clear, kind feedback, and stay calm if the other person pushes back
• Bring a tense meeting back to what matters
• Listen to a stressed employee, and know when to point to the company's employee assistance program (EAP)

**For everyone on the team**

• Ask for clarity, time or resources in a way that's easy to say yes to
• Say no to an extra project and keep the relationship strong
• Settle nerves before a big presentation, and notice burnout early

**Private for employees**

An employer sees how many people joined. It never sees what anyone said or how any one person uses Chirp. Chats start fresh each time and are never saved.

**Simple for employers**

Chirp for Work is $4.99 a month or $49.99 a year for each person who joins, and unused codes cost nothing. There is no long-term contract, so a company can start with one team and add more. Chirp Support sets it up after a short call, and employees join with a code in any phone or computer browser, with nothing to install.

HR and wellbeing leads can add Chirp Pro, a planning tool for preparing and role-playing hard conversations, for $19.99 a month, or $14.99 a month each for five or more.

Employers can see how it works and ask for a setup call at playchirp.com/work.

Chirp for Work is a skills practice app for adults and teens 13 and up. It is not therapy, an EAP or a performance tool, and it works alongside the benefits a company already offers. If you're in crisis, call or text 988 in the US, or text HOME to 741741.
T,
            'cta' => ['Bring Chirp to your team', 'Start with one team or the whole company. You pay only for the people who join.', '/work/#team', 'Talk to us about your team'],
        ],
        [
            'slug' => 'release-chirp-pro',
            'publish' => '2027-01-22 05:59',
            'title' => 'Chirp Pro gives therapists a practice plan before the session ends',
            'dek' => 'The planning tool suggests DBT skills, rehearses them and prints a plan. Clients who choose to share can show how much they practiced, never what they said.',
            'body' => <<<'T'
SACRAMENTO, Calif., January 22, 2027 — A session is almost over, and the client asks what to work on this week. Chirp Pro is built for that minute. Therapists, counselors, group leaders and program staff describe the situation in general terms, choose Dialectical Behavior Therapy (DBT) skills with Chirp's help, and print a practice plan with room to write.

"So much of DBT happens between sessions," said Lisa Davis, creator of Chirp. "Clinicians, programs and community groups do the hard work of teaching these skills. Chirp helps the people they serve practice them in the moment, and gives staff a simple, private view of that practice."

**What Chirp Pro does**

• Recommends skills that fit, with the reasoning behind each one
• Walks through a behavior chain
• Plays the client, so staff can rehearse skills coaching first
• Builds a week's practice plan to print, save as a PDF or email
• Words each plan in everyday language or DBT terms, whichever suits the client

**A clearer start to the next session**

Clients who practice in Chirp can choose to share two things: the minutes they were active each day and the skills they completed. Chats, moods, diary cards and notes are never shared, and clients can stop sharing at any time in Settings.

Chirp Pro never asks for client names, and consults are not saved. It offers options and reasoning, and the clinician makes every clinical decision.

**Pricing and setup**

Chirp Pro is $19.99 a month or $199 a year per clinician. Practices with five or more clinicians pay $14.99 a month each, on one invoice. No professional license is required. Chirp Support sets up each practice personally with a call of about 20 minutes, and a 14-day free trial starts after that call.

Clients need their own Chirp membership to practice and share. They can join on their own, or a practice can cover them for $4.99 a month or $49.99 a year per client, only for those who join.

Clinicians and programs can see how it works and request setup at playchirp.com/pro.

Chirp and Chirp Pro are educational and planning tools, not medical devices, therapy or an emergency service. They work alongside clinical training, supervision and an agency's own protocols. If you're in crisis, call or text 988 in the US, or text HOME to 741741.
T,
            'cta' => ['Set up Chirp Pro for your practice', 'It takes about two minutes to ask, and your 14-day free trial starts after a short setup call.', '/pro#request', 'Request setup'],
        ],
        [
            'slug' => 'release-gift-valentines',
            'publish' => '2027-01-29 05:59',
            'title' => 'This Valentine’s Day, Gift Chirp offers a kind of care that lasts past the flowers',
            'dek' => 'Friends, partners and parents can give someone a warm guide for hard days, with a personal note and a space that’s all their own.',
            'body' => <<<'T'
SACRAMENTO, Calif., January 29, 2027 — Flowers last about a week. With Valentine's Day two weeks away, Chirp is suggesting a gift for all the days that follow: a friendly guide someone can open when they're stressed, worried or working up to a hard conversation.

Gift Chirp gives one person all of Chirp. They can type what's going on in their own words and be walked through a calming skill, pick from more than 100 quick tools, practice a hard talk before the real one, or find a small good thing to do with the Joy finder. It all happens in a space that's all their own.

"The skills I learned in DBT changed my life," said Lisa Davis, creator of Chirp. "The hard part was never learning them. It was remembering them at 2 a.m., or right after a hard conversation. Chirp is the help I wanted in that moment."

**A gift for many kinds of love**

• A partner with a demanding job
• A friend getting through a breakup, a move or a big change
• A teenager, 13 or older, with a lot on their mind
• A parent or caregiver who looks after everyone else
• Someone far away, when a hug isn't possible

**How it works**

The giver picks a plan, writes a personal note, and either has Chirp email the gift or prints a gift card to hand over. Chirp opens in any phone or computer browser, with nothing to download, and it begins the day they open it.

Gift Chirp is $4.99 a month or $49.99 a year, and it's ready to send at playchirp.com/gift. Givers must be 18 or older, and Chirp is for people 13 and up.

Chirp is an educational skills app, not a medical service, therapy or an emergency service. If you're in crisis, call or text 988 in the US, or text HOME to 741741.
T,
            'cta' => ['Give Chirp to someone you love', 'Add a personal note, then send it by email or print a gift card to hand over.', '/gift/', 'Give Chirp'],
        ],
    ],
];
