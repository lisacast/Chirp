<?php
// Mental Health Professional Review Program: the words. Emails, the monthly feedback forms and the
// program terms. Logic lives in review-lib.php. Placeholders: {first} {email} {start} {end} {form} {base}.
// Not advertised on the website: the owner enrolls each person herself (owner, 2026-12-15).
declare(strict_types=1);

return [
    'name' => 'Mental Health Professional Review Program',

    // ------------------------------------------------------------------ emails
    // when: 'approve' = the moment the owner lets them in; 'm1'/'m2' = one and two months after the start;
    // 'week' = seven days before the end; 'end' = the last day. form = which feedback form the email links to.
    'emails' => [
        'terms' => [
            'label' => 'Terms (sent when someone shows interest)',
            'subject' => 'The Mental Health Professional Review Program: terms to read first',
            'body' => "Hi {first},\n\n"
                . "Thank you for your interest in the Mental Health Professional Review Program. We’d love to have your honest eyes on Chirp.\n\n"
                . "Here’s how it works. You get a free Chirp account for three months and use it the way anyone would, for yourself. At the end of each month we send you a short feedback form, and we ask for frank answers.\n\n"
                . "Before we can add you, please read the program terms below. If you’re happy with them, just reply to this email with “I agree” and your full name. We’ll confirm by email when your place is ready, along with simple steps to get started.\n\n"
                . "{terms}\n\n"
                . "If you have any questions, reply here and I’ll get back to you.\n\n"
                . "Thank you,\nLisa, Chirp Support",
        ],
        1 => [
            'label' => '1. Welcome and how to start',
            'when' => 'approve',
            'subject' => 'You’re in: welcome to the Mental Health Professional Review Program',
            'body' => "Hi {first},\n\n"
                . "You’re in, and thank you. Your free Chirp account runs from {start} to {end}.\n\n"
                . "GETTING STARTED (about five minutes)\n"
                . "1. Go to {base}/join/ and sign up with this email address ({email}). Choose your own password. No card is needed.\n"
                . "2. Chirp asks once how you’d like it to talk: plain talk (everyday words) or DBT terms. Pick either one. You can switch any time in Settings.\n"
                . "3. Start a chat about something real but small from your week, then try the skill it suggests.\n\n"
                . "HOW TO USE IT\n"
                . "Please use Chirp for yourself, the way any member would. A few minutes, a few times a week, is plenty. Try it on a stressful day as well as a calm one, and try a few different parts: the chat, the skill cards, the quick calm-down tools and the chain analysis tool.\n\n"
                . "WHAT WE’D LOVE YOUR FEEDBACK ON\n"
                . "- Does Chirp teach skills accurately and safely, in a way that fits DBT?\n"
                . "- Is the language clear and kind? Does anything feel off, preachy or confusing?\n"
                . "- How well does the chat understand what you mean?\n"
                . "- Is it easy to use on your phone?\n"
                . "- What’s missing, and what would make you recommend it (or not)?\n\n"
                . "At the end of each month we’ll email you a short feedback form. It takes about 10 minutes. Frank answers help us most, including the critical ones.\n\n"
                . "A quick reminder: Chirp is an educational skills app, not therapy or a medical service. Please don’t enter anything that could identify a client.\n\n"
                . "If anything gets in your way, just reply to this email.\n\n"
                . "Thank you,\nLisa, Chirp Support",
        ],
        2 => [
            'label' => '2. End of month one, with feedback form',
            'when' => 'm1', 'form' => 1,
            'subject' => 'One month in: how is Chirp working for you?',
            'body' => "Hi {first},\n\n"
                . "You’ve had Chirp for a month now. Thank you for giving it a real try.\n\n"
                . "Here’s your first feedback form. It takes about 10 minutes:\n{form}\n\n"
                . "Please be honest about what surprised you, what frustrated you and what you skipped. “I didn’t use it much” is useful too, and we’d love to know why.\n\n"
                . "For month two, try something you haven’t yet: a skill you don’t usually reach for, the chain analysis tool after a tough moment, or the other way Chirp can talk (plain talk or DBT terms, in Settings).\n\n"
                . "Thank you,\nLisa, Chirp Support",
        ],
        3 => [
            'label' => '3. End of month two, with feedback form',
            'when' => 'm2', 'form' => 2,
            'subject' => 'Two months in: your second feedback form',
            'body' => "Hi {first},\n\n"
                . "Two months down, one to go. Here’s your second feedback form:\n{form}\n\n"
                . "A few questions repeat so we can see what changed for you, and a few are new, like how you’d describe Chirp to a colleague and who you think it would help most.\n\n"
                . "As you go into the last month, keep a note of anything you’d want fixed before you’d feel good recommending Chirp. That’s exactly what we want to hear.\n\n"
                . "Thank you,\nLisa, Chirp Support",
        ],
        4 => [
            'label' => '4. One week before the end, with final form',
            'when' => 'week', 'form' => 3,
            'subject' => 'One week left: your final feedback form',
            'body' => "Hi {first},\n\n"
                . "Your free review account ends on {end}, one week from now. Here’s your final feedback form, which also asks for your overall view:\n{form}\n\n"
                . "WHAT HAPPENS NEXT\n"
                . "After {end}, Chirp will ask you to choose a plan if you’d like to keep using it: $4.99 a month or $49.99 a year. Nothing is charged unless you choose a plan, and you can stop at any time.\n\n"
                . "Thank you for all your time and care these past three months.\n\n"
                . "Lisa, Chirp Support",
        ],
        5 => [
            'label' => '5. Thank you, on the last day',
            'when' => 'end',
            'subject' => 'Thank you for reviewing Chirp',
            'body' => "Hi {first},\n\n"
                . "Your three months in the Mental Health Professional Review Program end today, and we’re truly grateful you spent them with Chirp.\n\n"
                . "If you have any last comments, big or small, just reply to this email. We read every word. We may follow up with you about your feedback in the coming weeks.\n\n"
                . "Thank you so much for advocating for DBT, and for helping more people find skills that make hard days a little easier.\n\n"
                . "If you’d like to keep using Chirp, sign in at {base}/join/ and choose monthly ($4.99) or yearly ($49.99).\n\n"
                . "With thanks,\nLisa, Chirp Support",
        ],
    ],

    // ------------------------------------------------------------------ feedback forms
    // type: choice (one), checks (several), scale (rows rated 1-5), nps (0-10), text (long), line (short).
    'forms' => [
        1 => ['title' => 'Month one feedback', 'intro' => 'About 10 minutes. Frank answers help us most, including the critical ones.'],
        2 => ['title' => 'Month two feedback', 'intro' => 'Some questions repeat so we can see what changed, and a few are new.'],
        3 => ['title' => 'Final feedback', 'intro' => 'Your overall view after three months. Thank you for being so generous with your time.'],
    ],
    'questions' => [
        ['k' => 'often', 'forms' => [1, 2, 3], 'type' => 'choice', 'q' => 'About how often did you use Chirp this month?',
            'opts' => ['Not at all', 'Once or twice', 'About once a week', 'A few times a week', 'Most days']],
        ['k' => 'used', 'forms' => [1, 2, 3], 'type' => 'checks', 'q' => 'Which parts did you use? Pick all that apply.',
            'opts' => ['Chat (talking something through)', 'Skill cards', 'Quick calm-down tools', 'Chain analysis', 'Practicing a hard conversation', 'Plain talk', 'DBT terms', 'Something else']],
        ['k' => 'rate', 'forms' => [1, 2, 3], 'type' => 'scale', 'q' => 'How would you rate Chirp on each of these? (1 = poor, 5 = excellent)',
            'rows' => ['acc' => 'Skills are taught accurately and fit DBT', 'lang' => 'Language is clear, warm and not preachy', 'understand' => 'The chat understood what I meant', 'safe' => 'It felt safe and appropriate', 'easy' => 'Easy to use on my phone']],
        ['k' => 'best', 'forms' => [1, 2, 3], 'type' => 'text', 'q' => 'What worked best for you this month?'],
        ['k' => 'worst', 'forms' => [1, 2, 3], 'type' => 'text', 'q' => 'What didn’t work, felt off or was confusing? Please be frank.'],
        ['k' => 'wrong', 'forms' => [1, 2, 3], 'type' => 'text', 'q' => 'Was there a moment Chirp got something wrong or said something you wouldn’t say? What happened?'],
        ['k' => 'missing', 'forms' => [1, 2, 3], 'type' => 'text', 'q' => 'What’s missing that you expected or would want?'],
        ['k' => 'describe', 'forms' => [2, 3], 'type' => 'line', 'q' => 'How would you describe Chirp to a colleague in one sentence?'],
        ['k' => 'who', 'forms' => [2, 3], 'type' => 'text', 'q' => 'Who do you think Chirp would help most? Is there anyone it isn’t right for?'],
        ['k' => 'nps', 'forms' => [3], 'type' => 'nps', 'q' => 'How likely are you to recommend Chirp to someone who wants to practice DBT skills? (0 = not at all, 10 = very likely)'],
        ['k' => 'suggest', 'forms' => [3], 'type' => 'choice', 'q' => 'Would you feel comfortable suggesting Chirp to people who can’t easily get DBT?',
            'opts' => ['Yes', 'Maybe, with some changes', 'No']],
        ['k' => 'fixfirst', 'forms' => [3], 'type' => 'text', 'q' => 'If we could change one thing before you’d recommend Chirp, what should it be?'],
        ['k' => 'keep', 'forms' => [3], 'type' => 'choice', 'q' => 'Will you keep using Chirp yourself?',
            'opts' => ['Yes', 'Maybe', 'No']],
        ['k' => 'quote', 'forms' => [3], 'type' => 'choice', 'q' => 'May we quote something you wrote here?',
            'opts' => ['Yes, with my first name and role', 'Yes, without my name', 'No, please don’t quote me']],
        ['k' => 'talk', 'forms' => [3], 'type' => 'choice', 'q' => 'Would you be open to a short follow-up conversation about your feedback?',
            'opts' => ['Yes', 'Maybe later', 'No thanks']],
        ['k' => 'other', 'forms' => [1, 2, 3], 'type' => 'text', 'q' => 'Anything else you’d like us to know?', 'optional' => true],
    ],

    // ------------------------------------------------------------------ terms
    // Draft: have a lawyer read these before relying on them.
    'terms_title' => 'Mental Health Professional Review Program Terms',
    'terms' => [
        ['The program', 'The Mental Health Professional Review Program (the “Program”) is run by NewPath Innovations, the maker of Chirp (“Chirp”, “we”, “us”). Places are by invitation only. Taking part gives you free use of a standard Chirp account for three months (the “Review Period”) in exchange for your honest feedback. We may change, pause or end the Program at any time.'],
        ['Who can take part', 'You must be 18 or older and work in, or be training for, a mental health or related helping role. The details you give us about yourself must be true. Your place is personal to you and can’t be shared, sold or transferred.'],
        ['Your account', 'Your free access starts on the date we confirm by email and ends three months later. During that time you agree to the Chirp Terms of Use and Privacy Policy at playchirp.com/terms and playchirp.com/privacy, which also apply to your account. When the Review Period ends, your free access stops. You can keep using Chirp by choosing a monthly or yearly plan. Nothing is charged unless you choose one.'],
        ['Personal use only', 'You use Chirp for yourself, as any member would. Don’t use your review account to deliver care, and never enter information that could identify a client, patient or anyone else (including names, dates or health details). Chirp is an educational skills app. It is not therapy, a medical device or a crisis service, and the Program doesn’t create a professional, clinical or employment relationship between you and us.'],
        ['Your feedback', 'We ask for honest, good-faith feedback, including criticism. You agree that we may use, copy, change and build on your feedback for any purpose, without payment or credit to you, now and in the future. We’ll only quote you publicly, or use your name, with your permission, and only in the way you’ve agreed to. Your feedback is your own opinion and not on behalf of your employer.'],
        ['Confidential information', 'You may see features, plans, prices or other information that isn’t public yet. Please keep that confidential and don’t share screenshots, recordings or descriptions of anything not yet public without our written permission. This doesn’t cover information that is already public.'],
        ['Our property', 'Chirp, including its content, skills material, design, software, name and logo, belongs to us. You may not copy, resell, reverse engineer or build a competing product from it, or use it to train another AI system.'],
        ['No payment and no endorsement', 'The free account is the only thing you receive. You’re not our employee, agent or contractor, and you can’t make promises or statements on our behalf. You won’t suggest that Chirp endorses you, and we won’t suggest that you endorse Chirp, unless we both agree in writing.'],
        ['Leaving the Program', 'You can leave at any time by replying to any Program email. We can end your place at any time, for example if these terms aren’t followed. Sections on feedback, confidential information, our property and liability continue after you leave.'],
        ['No warranties', 'Chirp is provided “as is” and “as available”. We don’t promise it will be error-free, always available or suitable for any particular purpose.'],
        ['Limit of liability', 'To the fullest extent the law allows, NewPath Innovations is not liable for any indirect, incidental, special or consequential losses arising from the Program or your use of Chirp, and our total liability to you is limited to $50.'],
        ['General', 'These terms are governed by the laws of the State of California, and any dispute will be handled in the courts of Sacramento County, California. They are the whole agreement about the Program and replace anything said before. If one part can’t be enforced, the rest still applies. We may update these terms and will tell you by email; continuing in the Program means you accept the update.'],
        ['Agreeing', 'You agree to these terms by replying to our email with “I agree” and your full name. Questions: support@playchirp.com. NewPath Innovations, 8282 Calvine Road #1080, Sacramento, CA 95828.'],
    ],
];
