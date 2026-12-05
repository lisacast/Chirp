#!/usr/bin/env python3
"""Source for the owner hub at playchirp.com/admin (Social, Newsletters, Articles, Support, Facebook).

Edit the text here, then run:  python3 scripts/hub-content.py
It writes public/api/hub-content.php, which public/api/admin.php reads.
Rules: the product is "Chirp"; benefit-led, light and helpful; no clinical or
partner claims; $4.99/mo or $49.99/yr with a 14-day free trial; support@playchirp.com.
"""
import json
import pathlib

SITE = "playchirp.com"
TRIAL = "Try every part of Chirp free for 14 days at playchirp.com."

# ---------------------------------------------------------------- Social posts
social = [
    # Invitations (first four were drafted in the project chat on Dec 1, 2026)
    ("Invitations", "Rough day", "Facebook, Instagram, Threads", "01",
     "Rough day? Chirp helps you find the right DBT skill right when you need it, whether that's calming down, working through a hard moment, or practicing a tough conversation.\n\nTry it free for 14 days at playchirp.com 🐦"),
    ("Invitations", "No manual", "Facebook, Instagram, LinkedIn", "07",
     "Feelings don't come with a manual. Chirp gives you a pocket coach for the moments that matter, with core DBT skills and more than 100 quick tools ready on your phone.\n\nStart your free trial at playchirp.com"),
    ("Invitations", "Between sessions", "Facebook, Instagram, LinkedIn", "05",
     "Learning DBT in therapy? Keep practicing between sessions with Chirp. It's short, kind, and there whenever you need it, even at 2 a.m.\n\nplaychirp.com"),
    ("Invitations", "One breath, one skill", "Instagram, Threads, Facebook", "08",
     "Take one breath, then one skill, then one small win. Chirp makes practicing emotional skills feel doable, one day at a time.\n\nFree for 14 days at playchirp.com 💛"),
    ("Invitations", "Pocket coach", "Instagram, Threads", "03",
     "Your feelings move fast. Your skills can too. 🐦\n\nChirp puts calming tools, skill cards and a kind chat coach in your pocket, so the right skill is there when the moment hits.\n\nTry it free for 14 days at playchirp.com"),
    ("Invitations", "Less than a coffee", "Facebook, Instagram", "10",
     "Skills practice for less than a coffee a month. ☕\n\nChirp is $4.99 a month or $49.99 a year, and every part of it is free for your first 14 days. Cancel anytime, right from your account.\n\nStart at playchirp.com"),
    ("Invitations", "Built for teens and up", "Facebook, Instagram", "09",
     "Made for ages 13 and up, with no ads and chats that are never saved. Chirp is a private place to practice the skills that help you handle big feelings.\n\nSee how it works at playchirp.com"),
    ("Invitations", "For therapists", "LinkedIn, Facebook", "06",
     "Therapists, your clients can practice DBT skills between sessions with Chirp. It turns worksheets into short, phone-friendly practice: daily check-ins, skill cards, guided chain analysis and role-play for hard conversations.\n\nChirp is an educational skills app, not a treatment, so it fits alongside the care you already give. Take a look at playchirp.com"),

    # Skill tips (teach something useful, then invite)
    ("Skill tips", "TIPP: cool down fast", "Instagram, Facebook, Threads", "03",
     "Skill of the week: TIPP 🧊\n\nWhen a feeling spikes, try the T: splash cold water on your face or hold something cold for 30 seconds. It's one of the fastest ways to bring your body back down.\n\nChirp walks you through all four steps of TIPP, plus 100+ other quick tools. Free for 14 days at playchirp.com"),
    ("Skill tips", "Check the Facts", "Instagram, Facebook, Threads", "02",
     "Skill of the week: Check the Facts 🔎\n\nAsk yourself three things: What actually happened? What story am I telling myself about it? Does my feeling fit the facts, or the story?\n\nPractice it with Chirp the next time your mind starts to spiral. playchirp.com"),
    ("Skill tips", "Opposite Action", "Instagram, Facebook, Threads", "07",
     "Skill of the week: Opposite Action 🔄\n\nWhen a feeling pushes you toward something that won't help, do the opposite. Want to hide? Text a friend. Want to snap? Speak softly and step back.\n\nChirp helps you find the opposite action that fits your moment. playchirp.com"),
    ("Skill tips", "DEAR MAN", "Instagram, Facebook, LinkedIn", "05",
     "Skill of the week: DEAR MAN 🤝\n\nDescribe the situation. Express how you feel. Assert what you need. Reinforce why it helps both of you. Then stay Mindful, Appear confident and be ready to Negotiate.\n\nRehearse your next hard conversation with Chirp before you have it for real. playchirp.com"),
    ("Skill tips", "Wise Mind", "Instagram, Facebook, Threads", "07",
     "Skill of the week: Wise Mind 🦉\n\nWise Mind is the place where what you feel and what you know meet. Take one slow breath and ask yourself: what would my wisest self do next?\n\nChirp has a short guided practice for finding it, any time. playchirp.com"),
    ("Skill tips", "5-4-3-2-1 grounding", "Instagram, Threads, Facebook", "03",
     "Feeling overwhelmed? Try 5-4-3-2-1 ✋\n\nName 5 things you see, 4 you can touch, 3 you hear, 2 you smell and 1 you taste. It gently pulls your attention back to right now.\n\nIt's one of more than 100 quick tools in Chirp. Free for 14 days at playchirp.com"),

    # Relatable moments
    ("Relatable moments", "Left on read", "Instagram, Threads, TikTok", "02",
     "Left on read all day and your brain is writing a whole story about it? 😩\n\nChirp helps you Check the Facts before you spiral, in about a minute.\n\nplaychirp.com"),
    ("Relatable moments", "The text you can't unsend", "Instagram, Threads, Facebook", "04",
     "Ever sent a text you wish you could unsend? Chirp's chain analysis helps you see what led up to it, link by link, so next time you can pause first.\n\nTry it free for 14 days at playchirp.com"),
    ("Relatable moments", "Before the big talk", "Instagram, Facebook, Threads", "05",
     "Need to ask for more time, say no to a friend, or talk to a parent? Practice it with Chirp first. It plays the other person, so the real talk feels a lot less scary.\n\nplaychirp.com"),
    ("Relatable moments", "Sunday scaries", "Instagram, Threads, Facebook", "06",
     "Sunday night and your mind is already at Monday? Chirp builds you a short plan for the day, shaped by how you actually feel.\n\nOne check-in, one tool, one skill. Start free at playchirp.com"),

    # Trust and privacy
    ("Trust and privacy", "Chats never saved", "Facebook, Instagram, LinkedIn", "09",
     "Every chat with Chirp starts fresh. Your messages are never saved, so you can be honest and then get on with your day. 🔒\n\nNo ads, ages 13+, and a clear path to real help if you ever need it.\n\nplaychirp.com"),
    ("Trust and privacy", "Help is always one tap away", "Facebook, Instagram", "",
     "Chirp is a skills app, and we take safety seriously. Every page has a Get help now button with crisis lines, including 988 (call or text) and Crisis Text Line (text HOME to 741741).\n\nIf you're struggling right now, please reach out to them. You don't have to handle it alone. 💛"),
]

# ------------------------------------------------- Images and videos (captions)
images = [
    ("chirp-fb-post-ask-chirp.png", "Ask Chirp: speaks fluent idk (Dec 3 post)",
     "You don't need the perfect words. 💬\n\nType \"idk, I'm just off\" and Chirp takes it from there. It asks a gentle question or two, then walks you through a DBT skill that fits the moment you're actually having.\n\nEvery chat starts fresh and is never saved, so you can say it messy.\n\nTry every part of Chirp free for 14 days at playchirp.com"),
    ("chirp-fb-post-cue-cards.png", "Printable cue cards (Dec 3 post)",
     "Pocket-sized DBT. ✂️\n\nPrint a cue card for any of Chirp's skill cards, four to a page. Keep STOP in your wallet, TIPP in your locker and DEAR MAN on the fridge for the next family negotiation.\n\nplaychirp.com"),
    ("chirp-fb-post-daily-reflection.png", "Daily reflection (Dec 3 post)",
     "Some days you don't need a whole lesson. You need one sentence that lands. 💭\n\nToday's, from Chirp: \"A feeling is information, not an instruction. Anger can tell you a line was crossed without telling you to cross one back.\"\n\nSave this one for the next time someone cuts in line at the coffee shop. ☕\n\nEvery day, Chirp's Today page gives you a short reflection like this, plus a quick tool to try right after reading it. There are 50 of them, all written by us.\n\nTry every part of Chirp free for 14 days at playchirp.com"),
    ("chirp-fb-post-tools-menu.png", "Quick tools menu (Dec 3 post)",
     "Table for one? 🍽️ Chirp's menu has 100+ quick tools, most ready in a few minutes. No reservation needed, and the kitchen never closes.\n\nplaychirp.com"),
    ("chirp-fb-post-mindful-timers.png", "Mindful timers (Dec 3 post)",
     "Love the idea of mindfulness, but secretly worried you'll be sitting there forever? 😅\n\nChirp's mindful exercises come with a timer: 2 minutes to distract, 3 minutes to ground yourself, or 5 minutes to find your Wise Mind. Simple steps on screen and a finish line you can see.\n\nTry every part of Chirp free for 14 days at playchirp.com"),
    ("chirp-fb-post-gift-socks.png", "Gift Chirp vs socks (Dec 3 post)",
     "Socks: worn twice, lost in the dryer by February. 🧦\nChirp: skills for big feelings they can use all year. 🐦\n\nWith Gift Chirp, you pay and they simply use it: core DBT skills, 100+ quick tools and a Joy finder for the blah days. Nothing is charged until they open it, every bill comes to you, and you never see their chats.\n\nFor anyone 13 and up: playchirp.com/gift"),
    ("chirp-square-01-how-it-works.png", "How it works in 3 steps",
     "Big feeling? Here's how Chirp helps you through it: check in, practice a skill that fits, and keep growing one small win at a time. 🐦\n\nTry it free for 14 days at playchirp.com"),
    ("chirp-square-02-left-on-read.png", "Left on read",
     "Left on read? Check the facts before you spiral. Chirp walks you through it in about a minute, and the worry usually drops fast. 🔎\n\nplaychirp.com"),
    ("chirp-square-03-calm-down.png", "Calm down in about a minute",
     "Calm your body down in about a minute. Box breathing, grounding, a cold reset and urge surfing are all ready in Chirp whenever you need one. 🌬️\n\nplaychirp.com"),
    ("chirp-square-04-chain-analysis.png", "Chain analysis",
     "Figure out what happened, one link at a time. Chirp's guided chain analysis turns a bad night into a plan for next time. 🔗\n\nTry it free for 14 days at playchirp.com"),
    ("chirp-square-06-daily-plan.png", "Your daily plan",
     "A short plan every day, shaped by how you feel. Check in, try a tool, practice one skill, and you're done. ✅\n\nStart free at playchirp.com"),
    ("chirp-square-07-skill-cards.png", "Skill cards",
     "Core DBT skills, each on a card you can flip: Wise Mind, TIPP, Opposite Action, DEAR MAN and more. Learn one in under a minute. 🃏\n\nplaychirp.com"),
    ("chirp-square-08-small-wins.png", "Small wins",
     "Small wins add up, one day at a time. Build a streak, earn badges and collect feathers as you practice. 🔥🪶\n\nTry it free for 14 days at playchirp.com"),
    ("chirp-square-09-privacy.png", "Your privacy",
     "Say what's on your mind. Every chat with Chirp starts fresh and is never saved, with no ads and a 13+ age check. 🔒\n\nplaychirp.com"),
    ("chirp-square-10-free-trial.png", "14 days free",
     "Try every part of Chirp free for 14 days. Then pick the plan that suits you: $4.99 a month or $49.99 a year, and cancel anytime from your account. 🐦\n\nplaychirp.com"),
]
videos = [
    ("chirp-video-16-everyday-words.mp4", "No DBT needed: the words switch (Reel, 18s)",
     "Never heard of DBT? Perfect. Start anyway. 🐦\n\nChirp talks in everyday words by default, like \"let's cool your body down fast.\" Curious about the real skill names, like TIPP and Wise Mind? Flip the switch to DBT terms, and flip it back whenever you like. Same skills either way.\n\nYou don't need to know DBT, or study it, to feel the difference.\n\nTry every part of Chirp free for 14 days at playchirp.com\n\n#DBTskills #MentalHealthSkills #CopingSkills #SelfCare #Chirp"),
    ("chirp-video-11-joy-finder.mp4", "Joy finder (Reel, 12s)",
     "Your brain at 9pm: \"one more scroll.\" 📱 Chirp's Joy finder: \"how about a blanket fort?\" 🏰\n\n150+ small ideas for a better ten minutes, one tap away.\n\nTry every part of Chirp free for 14 days at playchirp.com\n\n#JoyFinder #SelfCare #DBTskills #MentalHealthSkills #Chirp"),
    ("chirp-video-12-never-saved.mp4", "Chats never saved (Reel, 15s)",
     "Your group chat screenshots everything. The internet never forgets. Your mom definitely remembers 7th grade. 📸\n\nChirp doesn't. Every chat starts fresh and is never saved, so you can say the messy thing, practice a skill and get on with your day. 🔒 No ads. Ages 13+.\n\nTry every part of Chirp free for 14 days at playchirp.com\n\n#Privacy #DBT #DBTskills #MentalHealthSkills #Chirp"),
    ("chirp-video-13-read-meditation.mp4", "Meditation you can read (Reel, 19s)",
     "No headphones? No problem. 🤫\n\nChirp's 9 guided meditations are written, not spoken, so you can read them at your own pace on the bus, in a waiting room, or at 2am without waking anyone. Pick from 3 to 10 minutes, from Arrive to Sleep wind-down.\n\nTry every part of Chirp free for 14 days at playchirp.com\n\n#Meditation #Mindfulness #DBTskills #CalmDown #Chirp"),
    ("chirp-video-14-skills-bingo.mp4", "Skills bingo (Reel, 20s)",
     "Bingo night, but every square is a skill you actually used in real life. 🎯\n\nPaused before replying to that text? Stamp. Ate a real meal and got some sleep? Stamp. Said no without five \"sorry\"s? Stamp, and BINGO.\n\nChirp's skills bingo card has 24 DBT skills, and every line you finish is proof you're getting stronger at this.\n\nTry every part of Chirp free for 14 days at playchirp.com\n\n#SkillsBingo #DBT #DBTskills #SmallWins #Chirp"),
    ("chirp-video-15-practice-boundary.mp4", "Practice a hard talk (Reel, 25s)",
     "Your sister \"borrowed\" your hoodie. Again. 🙄\n\nBefore the real talk, rehearse it with Chirp. Pick the situation, pick how tough they'll be (easygoing, busy, or pushes back), and practice until the words come out the way you mean them. Chirp coaches you with DBT skills like DEAR MAN, GIVE and FAST.\n\nThe bird can take it. Your relationship will thank you. 🐦\n\nTry every part of Chirp free for 14 days at playchirp.com\n\n#DEARMAN #Boundaries #DBTskills #HealthyRelationships #Chirp"),
    ("chirp-video-1-left-on-read.mp4", "Left on read (Reel)",
     "Left on read all day? 😩 Watch Chirp walk through Check the Facts, and see the worry drop from a 7 to a 3.\n\nTry it free for 14 days at playchirp.com\n\n#DBT #DBTskills #CheckTheFacts #EmotionRegulation #MentalHealthSkills"),
    ("chirp-video-2-calm-down.mp4", "Calm down (Reel)",
     "Breathe along with us for 15 seconds. 🌬️ This is one of more than 100 quick calming tools in Chirp.\n\nFree for 14 days at playchirp.com\n\n#BoxBreathing #DistressTolerance #DBTskills #CalmDown #SelfCare"),
    ("chirp-video-3-chain-analysis.mp4", "Chain analysis (Reel)",
     "A bad night, broken down link by link. 🔗 Chirp's chain analysis helps you see what led to it and plan a different next time.\n\nplaychirp.com\n\n#ChainAnalysis #DBT #DBTskills #SelfReflection #MentalHealthSkills"),
    ("chirp-video-5-how-it-works.mp4", "How it works, with the words switch (Reel, 23s)",
     "Check in, try a skill, watch your streak grow. 🔥 That's Chirp: DBT skills practice that fits in your day, in everyday words. No DBT know-how needed.\n\nTry it free for 14 days at playchirp.com\n\n#DBT #DBTskills #EmotionalWellness #HabitBuilding #MentalHealthSkills"),
    ("chirp-video-pro-how-it-works.mp4", "Chirp Pro: how it works (for therapists, 32s)",
     "Plan skills practice in three steps: sketch your client (no names needed), make an example fit, then print or email a plan with room to write. 🩺\n\nNew: choose DBT terms or everyday words for each client. Your clients don't need to learn DBT words to practice the skills.\n\nChirp Pro is coming soon. playchirp.com\n\n#DBT #Therapists #MentalHealthTech #BetweenSessions"),
    ("chirp-video-plus-how-it-works.mp4", "Chirp+: how it works (for partners, 27s)",
     "Your program. Your clients' Chirp. 🐦 Chirp+ carries your logo, your stages and your goals, and every chat is never saved.\n\nNo DBT background needed: Chirp talks in everyday words, or DBT terms if your team prefers. Same skills either way.\n\nTo become a Chirp partner, email partners@playchirp.com\n\n#DBT #RecoverySupport #MentalHealthSkills #Chirp"),
]

hashtags = [
    ("Everyday set", "#DBT #DBTskills #MentalHealthSkills #EmotionRegulation #Chirp"),
    ("Calm and coping", "#DistressTolerance #CopingSkills #Grounding #BreatheWithMe #SelfCare"),
    ("Relationships", "#DEARMAN #Communication #Boundaries #HealthyRelationships #DBTskills"),
    ("For clinicians (LinkedIn)", "#DBT #Therapists #MentalHealthTech #DigitalHealth #BetweenSessions"),
]

# ---------------------------------------------------------------- Newsletters
newsletters = [
    {
        "title": "Welcome to Chirp",
        "when": "Send to new members on day 1",
        "subject": "Welcome to Chirp! Here's the fastest way to start 🐦",
        "preview": "Three things to try in your first five minutes.",
        "body": """Hi there,

Welcome to Chirp! We're so glad you're here.

Chirp helps you find the right DBT skill right when you need it. Here are three things to try in your first five minutes:

1. Check in on Today. Pick how you feel, and Chirp builds you a short plan for the day.

2. Try a quick tool. Box breathing and 5-4-3-2-1 grounding each take about a minute and are great for big moments.

3. Ask Chirp. Tell it what's going on in your own words, and it'll walk you through a skill that fits. Every chat starts fresh and is never saved.

Handy tip: add a Chirp shortcut to your phone's home screen. It opens the Chirp website, where you log in. On iPhone, open playchirp.com in Safari, tap Share, then "Add to Home Screen." On Android, open it in Chrome, tap the ⋮ menu, then "Add to Home screen."

Your 14-day free trial includes every part of Chirp. You can manage or cancel your plan anytime under Settings.

Questions? Just reply to this email or write to support@playchirp.com, and a real person will help.

Happy practicing,
Lisa, Chirp Support
playchirp.com

If you're ever in crisis, call or text 988 (US), or text HOME to 741741. Chirp is an educational skills app, not a medical service."""
    },
    {
        "title": "Feature spotlight: chain analysis",
        "when": "Send in week 2",
        "subject": "Why did that happen? Chirp can help you find out 🔗",
        "preview": "Chain analysis turns a hard moment into a plan for next time.",
        "body": """Hi there,

Ever look back at a hard moment and wonder how you got there? That's exactly what chain analysis is for, and it's one of the skills people tell us is the most eye-opening.

Here's how it works in Chirp:

• Trigger: what happened right before? (Saw a group photo I wasn't in.)
• Thought: what went through your mind? ("Nobody wants me around.")
• Feeling: what did you feel, and how strongly? (Hurt and angry, about an 8.)
• Action: what did you do? (Sent a text I wish I could unsend.)
• Next time: where could a skill fit in? (Pause, then Check the Facts first.)

It takes about five minutes, and you finish with one clear thing to try next time. No judgment, just links in a chain that you can learn to break.

Try it now: open Chirp, go to Tools, and choose Chain analysis.

You've got this,
Lisa, Chirp Support
playchirp.com

If you're ever in crisis, call or text 988 (US), or text HOME to 741741. Chirp is an educational skills app, not a medical service."""
    },
    {
        "title": "Skills for a busy end of year",
        "when": "Send in mid-December",
        "subject": "5 quick skills for a busy end of the year",
        "preview": "Small, doable ways to stay steady when everything speeds up.",
        "body": """Hi there,

The end of the year can be busy, loud and a lot. Whatever these weeks look like for you, here are five quick skills to keep in your pocket:

1. TIPP for big spikes. Cold water on your face for 30 seconds helps your body settle fast.

2. Check the Facts before you react. What actually happened, and what story am I adding to it?

3. Opposite Action when you want to hide. Send one text, take one short walk, or say yes to one small plan.

4. DEAR MAN for asking. Need a break, more time or a quieter night? Rehearse the ask in Chirp first.

5. One small good thing. Each night, notice one moment that felt okay. Small wins add up.

Each of these lives in Chirp as a skill card or a quick tool, ready whenever you need it.

Take good care,
Lisa, Chirp Support
playchirp.com

If you're struggling, you're not alone. Call or text 988 (US), or text HOME to 741741. Chirp is an educational skills app, not a medical service."""
    },
    {
        "title": "Your trial ends soon",
        "when": "Send 3 days before the trial ends",
        "subject": "Your free Chirp trial ends in 3 days",
        "preview": "Keep your streak going, or change your plan in two taps.",
        "body": """Hi there,

Just a friendly heads-up: your 14-day free trial of Chirp ends in 3 days.

If you'd like to keep going, you don't need to do anything. Your plan continues automatically at the price you picked: $4.99 a month or $49.99 a year (that's about two months free).

Want to switch plans or cancel? Open Chirp, go to Settings, and tap "Manage plan, payment or cancel." It only takes a moment, and you won't be charged if you cancel before the trial ends.

Before your trial wraps up, here are three things worth trying if you haven't yet:
• Practice a talk: rehearse a hard conversation with Chirp playing the other person.
• Chain analysis: figure out what led to a tough moment, link by link.
• Skill cards: flip through core skills from all four DBT modules.

Questions? Reply here or write to support@playchirp.com.

Thanks for practicing with us,
Lisa, Chirp Support
playchirp.com"""
    },
]

# ---------------------------------------------------------------- Articles
articles = [
    {
        "platform": "Facebook",
        "title": "5 DBT skills you can try in under 5 minutes",
        "body": """5 DBT skills you can try in under 5 minutes 🐦

You don't need an hour to look after your mind. These five skills from Dialectical Behavior Therapy (DBT) each take just a few minutes, and they work in real life: on the bus, before a test, or right after a hard text.

1. TIPP (for big spikes)
When a feeling hits a 9 out of 10, start with your body. Splash cold water on your face or hold something cold for 30 seconds. Then slow your breathing so the out-breath is longer than the in-breath.

2. Check the Facts (for spirals)
Ask three questions: What actually happened? What story am I telling myself about it? Does my feeling fit the facts, or the story? It's amazing how often the story is the louder one.

3. Opposite Action (for urges that won't help)
Feel like hiding? Reach out to one person. Feel like yelling? Lower your voice and step back. Acting opposite to an unhelpful urge can shift the feeling itself.

4. 5-4-3-2-1 grounding (for overwhelm)
Name 5 things you see, 4 you can touch, 3 you hear, 2 you smell and 1 you taste. It brings you back to right now.

5. DEAR MAN (for asking for what you need)
Describe, Express, Assert, Reinforce, then stay Mindful, Appear confident and Negotiate. It's a simple script for hard conversations.

Want help remembering which skill fits which moment? That's exactly why we built Chirp. Tell Chirp what's going on, and it walks you through a skill that fits, with more than 100 quick tools and skill cards from all four DBT modules ready on your phone.

Try every part of Chirp free for 14 days at playchirp.com.

Chirp is an educational skills app, not a medical service. If you're in crisis, call or text 988 (US) or text HOME to 741741."""
    },
    {
        "platform": "Facebook",
        "title": "What is chain analysis, and why do people call it eye-opening?",
        "body": """What is chain analysis, and why do people call it eye-opening? 🔗

Most hard moments don't come out of nowhere. They're the end of a chain: something happens, a thought shows up, a feeling grows, and then we act. Chain analysis is a DBT skill for looking at each of those links, calmly and without judgment.

Here's a simple example:
• Trigger: saw a group photo I wasn't in.
• Thought: "Nobody wants me around."
• Feeling: hurt and angry, about an 8 out of 10.
• Action: sent a text I wish I could unsend.
• Next time: pause, then Check the Facts first.

Why it helps: once you can see the chain, you can spot the link where a skill would have made the biggest difference. Maybe it's the thought ("Is that really true?"), or maybe it's the moment the feeling hit an 8 and a cooling skill like TIPP would have helped.

The key is curiosity, not blame. You're not looking for what's wrong with you. You're looking for the place where next time can go differently.

Chirp has a guided chain analysis that walks you through each link in about five minutes, and you finish with one clear plan for next time.

Try it free for 14 days at playchirp.com.

Chirp is an educational skills app, not a medical service. If you're in crisis, call or text 988 (US) or text HOME to 741741."""
    },
    {
        "platform": "LinkedIn",
        "title": "Why skills need to show up in the hard moment",
        "body": """Why skills need to show up in the hard moment

By Lisa Davis, Creator of Chirp

DBT skills are some of the most practical tools I know for handling big emotions. But there's a catch that anyone who has learned them will recognize: the moment you need a skill most is the moment it's hardest to remember.

When a feeling spikes, the thinking part of the brain goes quiet. The handout is at home. The workbook is in a drawer. And the skill that would have helped is suddenly out of reach.

That gap between learning a skill and using it is what we set out to close with Chirp.

Chirp is a mobile app for practicing DBT skills, built around three everyday needs:

• Emotion regulation: noticing, naming and shifting difficult feelings.
• Distress tolerance: getting through intense moments without making them worse.
• Chain analysis: understanding what led to a hard moment so the next one can go differently.

A few choices guided how we built it:

Meet people in the moment. You tell Chirp what's happening in your own words, and it walks you through a skill that fits, in about a minute. More than 100 quick tools are ready for the hardest moments.

Make it affordable. Chirp is $4.99 a month or $49.99 a year, with a 14-day free trial. Skills practice shouldn't be a luxury.

Respect privacy. Every chat starts fresh and is never saved. There are no ads, and the app is for ages 13 and up.

Be clear about what it is. Chirp is an educational skills app, not a treatment or a replacement for care. Crisis lines are one tap away on every page.

If you work with teens or adults who are learning DBT, or you're learning it yourself, I'd love for you to take a look and tell me what you think.

playchirp.com

#DBT #MentalHealthTech #DigitalHealth #EmotionRegulation #Founder"""
    },
    {
        "platform": "LinkedIn",
        "title": "What people say they want from a DBT app",
        "body": """What people say they want from a DBT app

By Lisa Davis, Creator of Chirp

I spend a lot of time reading what people say publicly about DBT apps: in app store reviews, in online communities, and in threads where therapists ask what to recommend to clients. A few themes came up again and again.

1. "Everything I needed was behind a paywall."
Price is the most common complaint. Many people looking for DBT support are doing it because therapy is out of reach. That's why Chirp is $4.99 a month or $49.99 a year, with every feature included and a 14-day free trial.

2. "It's hard to remember skills when emotions run high."
People don't just want a library of skills. They want the right one at the right moment. Chirp starts with how you feel and walks you to a skill that fits.

3. "The AI felt generic."
People want a coach that responds to what they actually wrote, stays on their topic and doesn't nag. Chirp's chat is built around DBT skills and starts fresh every time.

4. "My clients won't do paper homework."
Therapists, especially those working with teens, say worksheets often go unfinished. Short, phone-friendly practice like daily check-ins, skill cards and guided chain analysis fits better into real life.

5. "Let me understand what happened."
Chain analysis comes up again and again as one of the most eye-opening skills, and people want a version that includes the full range of emotions, shame and guilt included.

We're building Chirp around these needs, and we'll keep listening. If you're a clinician, a parent, or someone practicing DBT, I'd genuinely like to hear what would make a skills app more useful to you.

Chirp is an educational skills app, not a medical service.

playchirp.com

#DBT #MentalHealth #DigitalHealth #ProductDesign #Therapists"""
    },
]

# ---------------------------------------------------------------- Support
support = [
    ("Sign-up and free trial", [
        {
            "q": "How does the free trial work?",
            "reply": """Hi there,

Thanks for trying Chirp! Your free trial lasts 14 days and includes every part of the app. We ask for a payment method when you sign up, but you won't be charged until the trial ends.

When the 14 days are up, your plan starts automatically: $4.99 a month or $49.99 a year, whichever you picked. If you'd like to cancel before then, open Chirp, go to Settings, and tap "Manage plan, payment or cancel." You won't be charged.

Happy practicing,
Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Trial is 14 days, set in Stripe Checkout. Card is collected up front.",
                      "People who had a trial before don't get a second one.",
                      "Check their status in Stripe: Customers, search by email."],
        },
        {
            "q": "I can't finish signing up",
            "reply": """Hi there,

Sorry about the trouble signing up! A few quick things usually fix it:

1. Make sure you've ticked all the boxes: you're 13 or older, the person paying is 18 or older, and you agree to the terms.
2. Use a password with at least 8 characters.
3. If you see "That email already has an account," tap Log in instead and use the same password.
4. If the payment page closed before you finished, just log in again and Chirp will take you back to it.

If none of that works, reply with the email you used and what you see on screen (a screenshot helps), and we'll sort it out.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Look up the email in Chirp Internal > Members, then Stripe.",
                      "Status 'pending' means checkout was never finished. Logging in sends them back to checkout.",
                      "If Stripe shows a declined card, ask them to try another card."],
        },
        {
            "q": "Is Chirp right for my age?",
            "reply": """Hi there,

Thanks for asking! Anyone 13 or older can use Chirp. The person who pays needs to be 18 or older, so a parent, guardian or another adult can sign up and pay for a teen, or give Chirp as a gift at playchirp.com/gift.

We can't offer accounts to anyone under 13. If you're looking for something for a younger child, their doctor or school counselor can suggest good options.

Warmly,
Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["13+ to use, 18+ to buy. The join page asks for both, and Gift Chirp asks the buyer to confirm they're 18+.",
                      "Never create an account for someone under 13 (COPPA). If you learn a member is under 13, use Members > End plan now, then Delete account."],
        },
    ]),
    ("Billing and cancelling", [
        {
            "q": "How do I cancel?",
            "reply": """Hi there,

You can cancel anytime, right from the app:

1. Open Chirp and log in.
2. Go to Settings.
3. Tap "Manage plan, payment or cancel."
4. Choose Cancel plan.

You'll keep access until the end of the time you've already paid for. If you're still in your free trial, you won't be charged at all.

Thanks for practicing with Chirp. You're always welcome back.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Settings button opens the Stripe customer portal.",
                      "If the button fails, cancel for them in Stripe: Customers > their email > Subscription > Cancel."],
        },
        {
            "q": "How do I switch between monthly and yearly?",
            "reply": """Hi there,

Happy to help! To switch plans, open Chirp, go to Settings, and tap "Manage plan, payment or cancel." From there you can change between monthly ($4.99) and yearly ($49.99, about two months free).

If you don't see the option, reply and let us know which plan you'd like, and we'll switch it for you.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["If the portal doesn't offer switching, change the subscription price in Stripe by hand."],
        },
        {
            "q": "I was charged and didn't expect it",
            "reply": """Hi there,

Thanks for reaching out, and sorry for the surprise. Chirp starts with a 14-day free trial, and the plan begins automatically when the trial ends unless it's cancelled first.

Could you reply with the email on your account and the date and amount of the charge? We'll look into it right away and make it right if something went wrong.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Find the payment in Stripe: Payments, search by email.",
                      "Our terms say payments are non-refundable except where the law requires, but you can choose to refund in Stripe (Payments > the charge > Refund) when it's fair, for example a forgotten trial charged within a day or two.",
                      "Always cancel the subscription too if they don't want to continue."],
        },
        {
            "q": "How do I update my card?",
            "reply": """Hi there,

You can update your card in a minute: open Chirp, go to Settings, tap "Manage plan, payment or cancel," and choose Update payment method. Payments are handled securely by Stripe, so we never see your full card number.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["If a renewal failed, Stripe retries automatically. Access returns once payment goes through."],
        },
        {
            "q": "Can I get a refund?",
            "reply": """Hi there,

Thanks for getting in touch. Could you reply with the email on your Chirp account and the date of the charge? Then we can take a look.

Chirp payments are usually non-refundable, but if something went wrong, like a charge right after a trial you meant to cancel, we'll do our best to make it right. Either way, we can cancel your plan so you're not charged again.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Find them in Chirp Internal > Members (search the email). Check Money for the charge.",
                      "Fair to refund: a trial charge within a day or two of renewal, a double charge, or a mistake on our side. Use Members > Refund last payment.",
                      "Always cancel the plan too if they don't want to continue (Cancel at end of paid time, or End plan now after a refund).",
                      "The Terms say payments are non-refundable except where the law requires, so a refund is your choice."],
        },
    ]),
    ("Logging in and passwords", [
        {
            "q": "I forgot my password",
            "reply": """Hi there,

No problem! On the log in page, tap "Forgot your password?" and enter your email. We'll send you a link to choose a new password. The link works for one hour.

If the email doesn't show up within a few minutes, please check your spam or promotions folder. Still nothing? Reply here and we'll help.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Reset emails come from the server. If several people say they never arrive, check SiteGround email sending and spam.",
                      "For safety, we never set or send passwords by email."],
        },
        {
            "q": "It says my membership isn't active",
            "reply": """Hi there,

Sorry about that! This usually means a payment didn't go through or the plan was cancelled. When you log in, Chirp should take you to a page where you can restart your membership.

If you think your plan should be active, reply with the email you signed up with, and we'll check it for you right away.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["In Stripe, check the subscription status (active, trialing, past_due or canceled).",
                      "Testers and friends can get free access: add their email in Chirp Internal > Settings and keys > Free access."],
        },
        {
            "q": "I keep getting logged out",
            "reply": """Hi there,

Thanks for letting us know. Chirp keeps you signed in with a small cookie, so it can log you out if your browser clears cookies or you're browsing in private mode.

Try these:
1. Use a regular (not private) browser window.
2. Add a Chirp shortcut to your home screen and open Chirp from there.
3. On iPhone, check Settings > Safari and make sure "Block All Cookies" is off.

If it still happens, tell us your phone and browser, and we'll take a look.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": [],
        },
    ]),
    ("Chirp shortcut on your home screen", [
        {
            "q": "How do I put Chirp on my home screen?",
            "reply": """Hi there,

Great idea! Chirp is a website, not an app you download. You can add a shortcut to your phone's home screen so it's one tap away. The shortcut opens the Chirp website, where you log in.

On iPhone or iPad:
1. Open playchirp.com in Safari.
2. Tap the Share button (the square with an arrow pointing up).
3. Tap "Add to Home Screen," then tap Add.

On Android:
1. Open playchirp.com in Chrome.
2. Tap the ⋮ menu in the top right corner.
3. Tap "Add to Home screen" and confirm.

The Chirp bird shows up on your home screen. Tap it any time to open Chirp and log in.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["On iPhone this only works in Safari, not inside Instagram, Facebook or other in-app browsers."],
        },
        {
            "q": "Is there an App Store or Google Play app?",
            "reply": """Hi there,

Not yet! Chirp is a website, so there's nothing to download or update. You log in at playchirp.com on any phone or computer. For one-tap access, add a Chirp shortcut to your home screen:

• iPhone: in Safari, tap Share, then "Add to Home Screen."
• Android: in Chrome, tap the ⋮ menu, then "Add to Home screen."

We'll share the news if Chirp comes to the app stores.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": [],
        },
    ]),
    ("Using the chat", [
        {
            "q": "Chirp isn't answering in the chat",
            "reply": """Hi there,

Sorry the chat isn't responding! A few quick fixes:

1. Check your internet connection and try again.
2. Refresh the page, or close and reopen Chirp.
3. Make sure you're logged in, since the chat is for members.

If it's still not working, reply with roughly when it happened and what you saw, and we'll look into it.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Check 'Chat replies' and errors on the Numbers page. A jump in errors means the AI key may have a problem.",
                      "The Claude key's expiry date is in Settings and keys. When it expires the chat stops until a new key is added. Chirp Internal warns you 2 weeks before.",
                      "If the Anthropic account runs out of credit, the chat also stops. Check the Anthropic console billing page."],
        },
        {
            "q": "Are my chats saved? Who can read them?",
            "reply": """Hi there,

Great question! Every chat with Chirp starts fresh and is never saved. We don't keep a copy of your messages, and they're never used for ads.

Chirp only keeps what you choose to save in the app, like your streak, badges and favorite skills. You can read more in our Privacy Policy at playchirp.com/privacy.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Usage numbers on the Numbers page are anonymous counts only."],
        },
        {
            "q": "Chirp's answer didn't feel right",
            "reply": """Hi there,

Thank you for telling us. Chirp is an AI skills coach, and sometimes it misses the mark. We'd love to make it better.

If you can, reply with roughly what you asked and what felt off (please leave out anything private). It helps us improve.

And if you ever need to talk to a person right away, you can call or text 988, or text HOME to 741741.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Chats aren't saved, so we can only go on what they tell us.",
                      "Share patterns with Claude so the chat instructions can be improved."],
        },
    ]),
    ("Crisis and safety", [
        {
            "q": "Someone writes to support in crisis",
            "reply": """Hi,

Thank you for reaching out. I'm really glad you did, and I'm sorry you're going through this.

Please contact people who can help you right now:
• Call or text 988 (Suicide & Crisis Lifeline, US), any time, free and confidential.
• Text HOME to 741741 (Crisis Text Line).
• If you or someone else is in danger, call 911.

You don't have to handle this alone. Chirp is a skills app and can't provide crisis care, but these lines have trained people ready to listen right now.

Please reach out to them now. We care about you.

Lisa, Chirp Support""",
            "steps": ["Reply right away with this message. Don't wait to look anything up.",
                      "If they mention immediate danger and give a location, call 911 for them.",
                      "Teens can also text TEEN to 839863 (Teen Line). LGBTQ+ young people: call 1-866-488-7386 or text START to 678-678 (Trevor Project).",
                      "Don't promise follow-up you can't give. Don't give clinical advice."],
        },
        {
            "q": "Is Chirp therapy?",
            "reply": """Hi there,

Thanks for asking! Chirp is an educational app for practicing DBT skills. It isn't therapy, medical care or a crisis service, and it doesn't diagnose or treat any condition.

Many people use Chirp alongside therapy to practice skills between sessions. If you're looking for a therapist, Psychology Today has a directory where you can search for DBT therapists near you.

If you're ever in crisis, call or text 988 (US), or text HOME to 741741.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": [],
        },
        {
            "q": "Where are the crisis lines in the app?",
            "reply": """Hi there,

Every page in Chirp has a "Get help now" button. It opens a list of crisis lines you can call or text right away, including:

• 988 Suicide & Crisis Lifeline: call or text 988
• Crisis Text Line: text HOME to 741741
• Teen Line: text TEEN to 839863
• Emergency: 911

There's also a "right now" finder on the Help page that points you to the best line for what you're facing.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": [],
        },
    ]),
    ("Account and privacy", [
        {
            "q": "Please delete my account",
            "reply": """Hi there,

Of course. We'll delete your Chirp account and the information tied to it. First, please make sure your plan is cancelled (Settings > "Manage plan, payment or cancel") so you're not charged again. Or just tell us and we'll cancel it for you.

We'll confirm by email once your account is deleted.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["In Chirp Internal > Members, search their email, press End plan now if they still have a plan, then Delete account.",
                      "Then reply to confirm it's done."],
        },
        {
            "q": "How do I change my email address?",
            "reply": """Hi there,

Happy to help! Please reply from the email currently on your account and tell us the new address you'd like to use. We'll update it and let you know when it's done.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["Update the email in Stripe (Customers) and ask Claude to update it in the accounts database."],
        },
    ]),
    ("Something isn't working", [
        {
            "q": "The app looks broken or won't load",
            "reply": """Hi there,

Sorry about that! These steps fix most display problems:

1. Refresh the page.
2. Close the browser tab (or the Chirp shortcut) and open it again.
3. Make sure your phone's browser is up to date.
4. Try playchirp.com in another browser.

If it's still not right, reply with your phone model, browser and a screenshot, and we'll fix it.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": ["If the whole site is blank right after an update, the SiteGround cache needs flushing. Ask Claude to do it."],
        },
        {
            "q": "My streak or progress disappeared",
            "reply": """Hi there,

Sorry to hear that! Chirp saves your streak, badges and favorites on your device, so they can reset if you clear your browser data, use private browsing, or switch to a different phone or browser.

To keep your progress safe, use the same phone and browser each time. A Chirp shortcut on your home screen helps with that. Your membership itself is safe and tied to your email.

Lisa, Chirp Support
support@playchirp.com""",
            "steps": [],
        },
    ]),
]

# ---------------------------------------------------------------- Facebook guide
facebook = [
    ("Make the Page (about 10 minutes)", [
        "Log in to your own Facebook account. Every business Page is run from a personal profile, and your personal details stay private.",
        "Go to facebook.com/pages/create.",
        "Page name: Chirp. Category: start typing \"App page\", then add \"Education\" as a second one.",
        "Bio: \"Practice DBT skills right when you need them. Try every part of Chirp free for 14 days.\"",
        "Profile picture: the bird app icon. Cover photo: the \"How it works\" square or one of your lake photos.",
        "Add the website playchirp.com, the email support@playchirp.com and the button \"Sign up\" linked to playchirp.com/join.",
        "Set the Page username to @playchirp, so the link is facebook.com/playchirp.",
    ]),
    ("Get ready to post every week", [
        "Open business.facebook.com (Meta Business Suite) and pick the Chirp Page. It's free.",
        "Connect Instagram there too if you want posts to go to both at once.",
        "Use Planner to schedule posts, photos and Reels ahead of time, about a month out.",
        "Everything to post is ready on this hub: copy the text from Social posts and download the matching image or video.",
    ]),
    ("A simple weekly rhythm", [
        "Monday: a skill tip (Skill tips group) with a square image.",
        "Wednesday: a Reel (Images and videos) with its caption.",
        "Friday: a relatable moment or an invitation post.",
        "Once a month: one of the longer Facebook articles.",
    ]),
    ("How Claude can help", [
        "Ask Claude for a month of posts any time, and they'll be added to this hub.",
        "When you're signed in to Meta Business Suite in your browser, Claude can schedule a month of posts for you in one go, with you approving the batch first.",
        "Claude can't post on its own with no one signed in. Facebook only allows automatic posting through an approved app, and that isn't worth the cost or setup right now.",
    ]),
]

import sys
sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
import press_content  # noqa: E402
import outreach_content as oc  # noqa: E402
import media_articles  # noqa: E402

data = {
    "social": [{"group": g, "title": t, "where": w, "pair": p, "text": x} for g, t, w, p, x in social],
    "images": [{"file": f, "title": t, "caption": c} for f, t, c in images],
    "videos": [{"file": f, "title": t, "caption": c} for f, t, c in videos],
    "hashtags": [{"title": t, "text": x} for t, x in hashtags],
    "newsletters": newsletters,
    "articles": articles,
    "support": [{"group": g, "items": items} for g, items in support],
    "facebook": [{"title": t, "steps": s} for t, s in facebook],
    "press": press_content.press(),
    "snippets": [{"group": g, "title": t, "where": w, "text": x} for g, t, w, x in oc.SNIPPETS],
    "audio": oc.AUDIO,
    "media_library": media_articles.media_articles(press_content.BOILERPLATE, press_content.CONTACT, press_content._plain),
    "ambassador": {**oc.AMBASSADOR, "facts": [list(f) for f in oc.AMBASSADOR["facts"]],
                   "posts": [{"title": t, "where": w, "text": x} for t, w, x in oc.AMBASSADOR["posts"]],
                   "printables": [{"file": f, "title": t, "note": n} for f, t, n in oc.AMBASSADOR["printables"]]},
}

out = pathlib.Path(__file__).resolve().parent.parent / "public/api/hub-content.php"
# Stored as PHP (not .json) because SiteGround's nginx serves static files directly,
# skipping .htaccess. A PHP file that only returns data prints nothing if requested.
_js = json.dumps(data, ensure_ascii=False, indent=1)
assert "\nCHIRP_HUB_JSON" not in _js
out.write_text("<?php\n// Generated by scripts/hub-content.py. Do not edit by hand.\nreturn json_decode(<<<'CHIRP_HUB_JSON'\n" + _js + "\nCHIRP_HUB_JSON, true);\n")
print("Wrote", out)
