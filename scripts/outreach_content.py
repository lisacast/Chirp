"""Snippets, podcast clip scripts and the Community Ambassador kit.

Read by scripts/hub-content.py. Rules: the product is "Chirp"; light, warm, plain
voice; never knock therapists, DBT training, workbooks or other apps; no clinical
or partner claims; Chirp is an educational skills app, not a medical service;
Chirp doesn't sell printables; every snippet points to playchirp.com.
"""

URL = "https://www.playchirp.com"

# ------------------------------------------------------------------ Snippets
# (group, title, where it fits, text)
SNIPPETS = [
    # The owner's own wording first
    ("Quick recommendations", "The classic", "Comments, DMs, group replies",
     "You might want to try the DBT app, 'Chirp'. It's not a mood tracker, nor a diary. You tell the app what's up and how you're feeling and Chirp talks you through it and which skills might be best, right at that moment. See " + URL + "."),
    ("Quick recommendations", "Short and sweet", "Comments, texts",
     "Have you tried Chirp? It's a DBT skills app where you just say what's going on, and it walks you through a skill that fits, right then. Free for 14 days at " + URL + "."),
    ("Quick recommendations", "From one skills learner to another", "Group replies, Reddit-style threads",
     "Something that's helped me practice: Chirp, a DBT skills app. Instead of scrolling a library, you tell it what's happening in your own words and it suggests a skill and talks you through it step by step. " + URL),
    ("Quick recommendations", "When someone asks for app ideas", "Group replies, forums",
     "If you're looking for a DBT app, take a look at Chirp. It isn't a tracker or a journal. It's more like a skills coach in your pocket: you say what's up, it helps you pick a skill and practice it in the moment. " + URL),

    # Common struggles
    ("Common struggles", "I know the skills, I just forget them", "Comments, group replies",
     "So relatable. Knowing the skills and remembering them mid-meltdown are two different things. Chirp is a DBT app built for exactly that moment: you type what's going on and it reminds you which skill fits and walks you through it. " + URL),
    ("Common struggles", "2 a.m. and nobody's awake", "Comments, DMs",
     "Those late-night spirals are the worst. Chirp is a DBT skills app that's there at 2 a.m. too. Tell it what's up and it helps you calm your body and pick a next step. (If you're ever in danger, please call or text 988.) " + URL),
    ("Common struggles", "About to send that text", "Comments, group replies",
     "Before you hit send: Chirp is a DBT app that can talk you through the urge in about a minute, while the text is still in drafts. It helps you check the facts and decide what you actually want to say. " + URL),
    ("Common struggles", "Feelings go from 0 to 100", "Comments, group replies",
     "When feelings spike that fast, a quick body-based skill can help more than thinking it through. Chirp has 100+ short tools like paced breathing, cold water and grounding, and it suggests one that fits what you're feeling. " + URL),
    ("Common struggles", "Chain analysis feels overwhelming", "Group replies",
     "Chain analysis on paper can feel like a lot. Chirp turns it into a guided conversation, one link at a time, and helps you spot where a skill could change things next time. Kind, no judgment. " + URL),
    ("Common struggles", "Hard conversation coming up", "Comments, DMs",
     "If you're dreading that conversation, you can rehearse it first. Chirp is a DBT skills app that plays the other person so you can practice DEAR MAN before the real thing. " + URL),
    ("Common struggles", "Between therapy sessions", "Comments, group replies",
     "A week between sessions can feel long. Chirp is a DBT skills app that helps you practice what you're learning in therapy, right when real life happens, so you have more to bring back to your therapist. " + URL),
    ("Common struggles", "Can't afford a skills group right now", "Comments, group replies",
     "That's so hard, and you're not alone. Free options first: a local library often has DBT workbooks, and 988 is free anytime you're in crisis. If an app helps, Chirp is $4.99 a month with a 14-day free trial and walks you through DBT skills step by step. " + URL),

    # How Chirp is different (never knocking other tools)
    ("How Chirp is different", "Not a tracker, not a diary", "Comments, group replies",
     "Trackers and diary cards are great for spotting patterns. Chirp does something different: it helps in the moment itself. You tell it what's going on, and it walks you through a skill that fits, right then. " + URL),
    ("How Chirp is different", "Not another library to scroll", "Comments, group replies",
     "Most skills apps give you a library to browse, which is useful for learning. Chirp works the other way around: you say what's happening in your own words, and it brings the right skill to you. " + URL),
    ("How Chirp is different", "Works with your workbook", "Group replies",
     "Keep your workbook! Chirp works alongside it. Think of the workbook as where you learn the skill and Chirp as the coach that helps you use it when the moment shows up. " + URL),
    ("How Chirp is different", "Private by design", "Comments, DMs",
     "If privacy matters to you, Chirp is worth a look. Every chat starts fresh and is never saved, and there are no ads. It's a DBT skills app made for ages 13 and up. " + URL),
    ("How Chirp is different", "Not therapy, and says so", "Group replies",
     "Chirp is upfront that it's an educational skills app, not therapy or a medical service. It's there to help you practice DBT skills in daily life, alongside whatever support you already have. " + URL),

    # For specific people
    ("For specific people", "For parents of teens", "Parent groups, comments",
     "For parents of teens learning DBT: Chirp is a skills app for ages 13 and up. Chats are never saved, there are no ads, and there's a Get help now button on every page. Your teen can practice skills in the moment, in their own words. " + URL),
    ("For specific people", "For therapists and counselors", "LinkedIn, clinician groups",
     "For clinicians: Chirp is a DBT skills app clients can use between sessions. It offers in-the-moment skill coaching, guided chain analysis and practice for hard conversations. It's an educational tool, not treatment, so it fits alongside your care. " + URL),
    ("For specific people", "For people in recovery", "Recovery groups, comments",
     "Cravings and big feelings often show up together. Chirp is a DBT skills app that helps you ride out an urge in the moment with quick tools and step-by-step skills, any time of day. It works alongside your program and your people. " + URL),
    ("For specific people", "For college students", "Campus groups, comments",
     "Exam stress, roommate drama, homesick at midnight? Chirp is a DBT skills app that helps you calm down and figure out a next step in about a minute. Free for 14 days. " + URL),
]

# ------------------------------------------------------------ Podcast clips
# Each: slug, title, minutes, best for, script. About 150 spoken words a minute.
AUDIO = [
    {
        "slug": "clip-1-meet-chirp",
        "title": "Meet Chirp, from its creator",
        "minutes": "About 2½ minutes",
        "use": "Opening a podcast interview, or as a guest spot when you can't be there live.",
        "script": """Hi, I'm Lisa Davis, creator of Chirp.

I want to tell you about the moment Chirp was made for.

You've learned some coping skills. Maybe in therapy, maybe from a workbook, maybe from a friend who swears by them. And then something happens. A text you didn't expect. A fight. A memory that hits out of nowhere. Your heart is pounding, and every skill you've ever learned is somewhere in a drawer in the back of your mind.

I know that moment well. I learned DBT, dialectical behavior therapy, in a yearlong skills training, and it was some of the most valuable work I've ever done. But back in my everyday life, the hard part wasn't learning the skills. It was remembering the right one in the heat of the moment.

So my team at NewPath Innovations and I built Chirp.

Chirp is a DBT skills app. It isn't a mood tracker and it isn't a diary. You open it and you tell it what's going on, in your own words. Something like, "I'm furious and I'm about to send a text I'll regret." Chirp meets you right there. It helps you pick a skill that fits, and it walks you through it, step by step, while that text is still in drafts.

Inside, there are skill cards for core skills in all four DBT modules, more than 100 quick tools for calming your body, a guided chain analysis for understanding what happened, and a short plan each day shaped by how you feel.

And privacy matters to us. Every chat starts fresh and is never saved. There are no ads. It's made for ages 13 and up.

Chirp is an educational skills app. It's not therapy and it's not a crisis service, and it's built to work alongside the support you already have.

If you'd like to try it, every part of Chirp is free for 14 days at playchirp.com. That's p-l-a-y, c-h-i-r-p, dot com.

Thanks for listening.""",
    },
    {
        "slug": "clip-2-skills-in-the-moment",
        "title": "Why skills need to show up in the moment",
        "minutes": "About 3 minutes",
        "use": "Shows about mental health, habits, parenting or education. Works as a short segment.",
        "script": """There's a phrase people use in DBT skills training: practice, practice, practice.

Practice when you're only a little irritated. Practice on an ordinary Tuesday, when you have time to fumble through a skill and try it again. The idea is that one day, when you really need it, the skill kicks in on its own.

And that's exactly what happened for me. I've caught myself using a skill before I even realized I'd reached for it.

But getting there takes a lot of reps. And the moments that matter most are usually the moments when it's hardest to remember what you learned. When emotions run high, the thinking part of us goes a bit offline. That's not a personal failing. It's how people are built.

So the question we asked when we built Chirp was simple: what if help showed up in the moment itself?

Here's how it works. You open Chirp and say what's happening. You don't need to know the name of a skill. You don't need to pick from a menu. You can just say, "My roommate ate my food again and I'm about to lose it," or "I can't stop thinking about what my friend said."

Chirp listens, asks a question or two if it needs to, and then suggests a skill that fits. Then it walks you through it, one short step at a time.

If your body is revved up, it might start with something physical, like slow breathing with a longer exhale, or cold water on your face. If your mind is spinning a story, it might help you check the facts. If you need to talk to someone, it can help you plan what to say, and even let you rehearse it.

Every rep counts. Each time you use a skill in a real moment, it gets a little easier to reach for next time.

Chirp doesn't replace a therapist, a group or a good workbook. Those are where a lot of deep learning happens. Chirp is the bridge between learning a skill and living it.

If that sounds useful for you or someone you love, you can try every part of Chirp free for 14 days at playchirp.com.""",
    },
    {
        "slug": "clip-3-ninety-second-reset",
        "title": "A 90-second reset listeners can do with you",
        "minutes": "About 3 minutes",
        "use": "A guided moment hosts love. Listeners do the practice along with you.",
        "script": """I'd love to try something with you right now. It takes about ninety seconds, and you can do it wherever you are. If you're driving, keep your eyes open and just follow the breathing.

This is a short reset, drawn from the kinds of skills taught in DBT.

First, let's notice your body. Wherever you're sitting or standing, feel your feet on the floor. Let your shoulders drop, just a little.

Now we'll breathe, with the out-breath a bit longer than the in-breath. A longer exhale is a simple way to help your body settle.

Breathe in through your nose for four. Two, three, four.
And out slowly through your mouth for six. Two, three, four, five, six.

Again. In for four. Two, three, four.
Out for six. Two, three, four, five, six.

One more. In. Two, three, four.
And out. Two, three, four, five, six.

Now let's bring your attention to right here, right now.

Look around and silently name five things you can see.
Four things you can feel, like your clothes or the chair under you.
Three things you can hear.
Two things you can smell, or two smells you like.
And one thing you can taste, or one slow sip of water if you have some.

Now take one more easy breath.

How do you feel? You don't need to feel perfect. A little steadier is a win.

What we just did combines paced breathing and a grounding exercise. They're simple, and they're two of more than 100 quick tools inside Chirp, the DBT skills app I founded. When a feeling spikes, you can open Chirp, tell it what's going on, and it'll suggest a tool like this and walk you through it.

You can try every part of Chirp free for 14 days at playchirp.com.

And if you're ever in crisis, please reach out right away. In the US, you can call or text 988, any time.""",
    },
    {
        "slug": "clip-4-privacy-first",
        "title": "Privacy first: why every chat starts fresh",
        "minutes": "About 2½ minutes",
        "use": "Tech, parenting and privacy-minded shows. Pairs well with questions about teens and apps.",
        "script": """When we built Chirp, one of the first decisions we made was about privacy.

People open Chirp at some of their hardest moments. They type things they might not say out loud to anyone. We wanted them to feel free to be completely honest.

So in Chirp, every chat starts fresh and is never saved. When you close a conversation, it's gone. There are no ads in Chirp, and we don't sell what people share.

That matters even more because Chirp is made for ages 13 and up. Parents ask me about this a lot, and I understand why. Teens deserve a private place to practice handling big feelings. Parents deserve to know that place isn't collecting their kid's secrets.

We also put a Get help now button on every page, with the 988 Suicide and Crisis Lifeline and the Crisis Text Line one tap away, because a skills app is not a crisis service, and we want people to get real help fast when they need it.

I think about it this way. If you were talking to a trusted friend at 2 a.m., you wouldn't want a recording running. You'd want them to listen, help you through it, and let it go. That's the feeling we wanted Chirp to have.

It also changes how people use it. When you know nothing is being saved, you stop editing yourself. You can say, "I'm so angry I want to scream," or "I feel like nobody likes me," and get straight to the part that helps: picking a skill and practicing it.

Privacy shouldn't be the price of getting support. If you'd like to see how it works, every part of Chirp is free for 14 days at playchirp.com.""",
    },
    {
        "slug": "clip-5-for-clinicians",
        "title": "For therapists: practice between sessions",
        "minutes": "About 2 minutes",
        "use": "Clinician podcasts, CE events and professional conferences.",
        "script": """If you're a therapist or counselor who teaches DBT skills, you already know the hardest part of the work often happens between sessions.

Your client learns a skill on Tuesday. On Friday night, something happens, and that skill needs to show up in real life. Sometimes it does. Sometimes the moment moves faster than the memory.

I'm Lisa Davis, creator of Chirp, and that gap is what we built Chirp to help with.

Chirp is a DBT skills app that people use in their own words. Your client opens it and says what's happening, and Chirp suggests a skill that fits and walks them through it, step by step. It includes all four DBT skill areas: mindfulness, distress tolerance, emotion regulation and interpersonal effectiveness.

A few things clinicians tell us they appreciate. There's a guided chain analysis, so clients can work through what led up to a hard moment and bring that to session. There's a role-play feature for practicing DEAR MAN and other conversations before the real one. And there are skill cards for core skills in all four DBT modules and more than 100 quick tools, all short enough to use in the moment.

Chirp is an educational skills app. It isn't treatment, and it's designed to work alongside the care you give, not instead of it. Every chat starts fresh and is never saved, and there's a Get help now button on every page.

If you'd like to look at it yourself before recommending it, email support@playchirp.com and we'll set you up with a free review account. Or visit playchirp.com to learn more.

Thank you for the work you do.""",
    },
]

# ------------------------------------------------------- Ambassador kit
AMBASSADOR = {
    "intro": "Thank you for sharing Chirp with your community. Everything here is free to use, copy, post and print. Chirp is a DBT skills app: you tell it what's going on in your own words, and it walks you through a skill that fits, right in the moment.",
    "facts": [
        ("What it is", "A DBT skills app that guides people to the right skill in the moment, then walks them through it."),
        ("What it isn't", "Not a mood tracker, not a diary, and not therapy or a crisis service."),
        ("Who it's for", "Ages 13 and up: people learning DBT, people in therapy, and anyone who wants better tools for big emotions."),
        ("Inside", "skill cards for core skills in all four DBT modules, 100+ quick tools, guided chain analysis, conversation practice and a daily plan."),
        ("Privacy", "Every chat starts fresh and is never saved. No ads."),
        ("Price", "$4.99 a month or $49.99 a year, with every feature free for the first 14 days."),
        ("Link", "playchirp.com"),
    ],
    "posts": [
        ("Introduce Chirp to your group", "Facebook groups, community boards",
         "Hi everyone! I wanted to share a tool some of you might find helpful between sessions or on hard days. Chirp is a DBT skills app, but it's not a tracker or a diary. You tell it what's going on in your own words, and it suggests a skill that fits and walks you through it, right then.\n\nIt's free for 14 days, then $4.99 a month. Chats are never saved and there are no ads.\n\nplaychirp.com\n\n(As always, if anyone is in crisis, please call or text 988.)"),
        ("Skill of the week: TIPP", "Facebook groups, Instagram",
         "Skill of the week: TIPP 🧊\n\nWhen a feeling spikes, change your body chemistry fast. Try cold water on your face for 30 seconds, a minute of fast movement, or slow breathing with a longer exhale.\n\nIf you'd like a guide in the moment, Chirp walks you through TIPP and 100+ other quick tools. playchirp.com"),
        ("Skill of the week: Check the Facts", "Facebook groups, Instagram",
         "Skill of the week: Check the Facts 🔎\n\nWhat actually happened? What story am I telling myself? Does my feeling fit the facts, or the story?\n\nChirp can talk you through these questions the next time your mind starts to spiral. playchirp.com"),
        ("Weekend check-in", "Facebook groups",
         "Weekend check-in 💛 What's one skill that helped you this week, even a little? Share below so others can borrow it.\n\nIf you want help picking a skill in the moment, Chirp is a DBT skills app that walks you through one. playchirp.com"),
        ("Privacy question answered", "Facebook groups, parent groups",
         "A few people asked whether Chirp keeps what you type. It doesn't: every chat starts fresh and is never saved, and there are no ads. It's made for ages 13 and up. playchirp.com"),
        ("Free resources roundup", "Facebook groups, newsletters",
         "Free DBT-friendly resources worth bookmarking:\n\n• 988 Suicide and Crisis Lifeline: call or text 988 (US)\n• Crisis Text Line: text HOME to 741741\n• Your local library: many carry DBT skills workbooks\n• A free printable pocket guide to four quick skills (link in comments)\n\nAnd if you'd like an app that walks you through skills in the moment, Chirp has a 14-day free trial at playchirp.com."),
        ("Reel caption: Left on read", "Instagram Reels, Facebook Reels, TikTok",
         "Left on read and spiraling? 😩 Chirp helps you Check the Facts in about a minute. DBT skills, right when you need them. playchirp.com #DBT #DBTskills #mentalhealth"),
        ("Reel caption: Calm down fast", "Instagram Reels, Facebook Reels, TikTok",
         "Heart racing? Try this: breathe in for 4, out for 6. Chirp has 100+ quick tools like this for the hardest moments. playchirp.com #DBT #copingskills #anxietyhelp"),
    ],
    "guidelines_do": [
        "Share your own honest experience, in your own words.",
        "Call Chirp a DBT skills app or a skills coach.",
        "Mention that it works alongside therapy, groups and workbooks.",
        "Keep the crisis line (call or text 988 in the US) in posts about hard moments.",
        "Use the images and Reels as they are, with the Chirp name and web address in view.",
    ],
    "guidelines_dont": [
        "Call Chirp therapy, treatment or a crisis service.",
        "Promise results, like \"it will fix your anxiety\".",
        "Say Chirp is endorsed by, or partnered with, any person or organization.",
        "Criticize therapists, groups, workbooks or other apps.",
        "Share anyone's personal story without their permission.",
    ],
    "images": [
        "chirp-square-01-how-it-works.png", "chirp-square-02-left-on-read.png", "chirp-square-03-calm-down.png",
        "chirp-square-04-chain-analysis.png", "chirp-square-07-skill-cards.png", "chirp-square-09-privacy.png",
    ],
    "videos": [
        "chirp-video-1-left-on-read.mp4", "chirp-video-2-calm-down.mp4",
        "chirp-video-3-chain-analysis.mp4", "chirp-video-5-how-it-works.mp4",
    ],
    "printables": [
        ("chirp-pocket-skills.pdf", "Four skills for hard moments", "A free one-page guide to TIPP, 5-4-3-2-1 grounding, Check the Facts and Opposite Action. Print it, post it or share it."),
        ("chirp-at-a-glance.pdf", "Chirp at a glance", "A one-page flyer for community boards, groups, clinics and events, explaining what Chirp is and how to try it."),
    ],
}
