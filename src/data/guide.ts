// Chirp help guide (knowledge base) at /guide and /guide/<slug>.
//
// KEEP THIS CURRENT. Each article lists the source files it describes in `sources`.
// `node scripts/guide-check.mjs` lists articles (and Terms / Privacy) whose sources changed
// after their `checked` date, so whoever changes the app updates the guide in the same change.
// Screenshots and animations live in public/guide/ and are made by scripts/guide-media/
// (see docs/help-guide.md). After you re-check an article, update its `checked` date.

export type GuideMedia =
  | { kind: "shot"; src: string; alt: string; caption?: string }
  | { kind: "anim"; src: string; alt: string; caption?: string };

export interface GuideArticle {
  slug: string;
  group: GuideGroupId;
  icon: string;
  title: string;
  /** One line shown on the hub and in search results. */
  summary: string;
  intro: string;
  steps?: string[];
  /** Extra short paragraphs, each with an optional bold lead-in. */
  more?: { lead?: string; text: string }[];
  tips?: string[];
  media: GuideMedia[];
  links?: { href: string; label: string }[];
  related?: string[];
  /** Extra words people might search for. */
  keywords?: string;
  sources: string[];
  checked: string; // YYYY-MM-DD the article was last checked against the app
}

export type GuideGroupId = "start" | "talk" | "practice" | "safety" | "account" | "pros";

export const GUIDE_GROUPS: { id: GuideGroupId; title: string; icon: string; tint: string; blurb: string }[] = [
  { id: "start", title: "Getting started", icon: "🐣", tint: "#FFF8DC", blurb: "Sign up, log in and find your way around." },
  { id: "talk", title: "Talking with Chirp", icon: "💬", tint: "#F1EAFF", blurb: "Talk things through and practice hard conversations." },
  { id: "practice", title: "Practicing skills", icon: "🛠️", tint: "#E6F7EE", blurb: "Tools, skill cards, chain analysis, meditations and more." },
  { id: "safety", title: "Help and privacy", icon: "🛟", tint: "#FFEAF1", blurb: "Get help fast, and know what stays private." },
  { id: "account", title: "Your membership", icon: "⭐", tint: "#E8F1FF", blurb: "Plans, gifts, codes, sharing and settings." },
  { id: "pros", title: "Counselors and programs", icon: "🤝", tint: "#FDF1E7", blurb: "Chirp for people who support others." },
];

const C = "2026-12-07";

export const GUIDE: GuideArticle[] = [
  // ---------- Getting started ----------
  {
    slug: "start-your-free-trial",
    group: "start",
    icon: "🐣",
    title: "Start your free trial",
    summary: "Pick a plan, make your account and try Chirp free for 14 days.",
    intro: "Every new member gets 14 days free. You add a payment method to start, and nothing is charged if you cancel before the trial ends.",
    steps: [
      "Go to playchirp.com and tap Start free trial, or open playchirp.com/join.",
      "Choose Monthly ($4.99 a month) or Yearly ($49.99 a year).",
      "Type your email and a password of at least 8 characters. A nickname is optional, and it stays on your device.",
      "Tick the boxes: you're 13 or older, the person paying is 18 or older, and you agree to the Terms and Privacy Policy.",
      "Tap Continue to secure checkout. Stripe handles the payment details, then you land on your Today page.",
    ],
    more: [
      { lead: "A welcome email", text: "arrives right after you join, from Chirp Support. It confirms your plan, the day your trial ends and how to cancel." },
      { lead: "Under 18?", text: "You can use Chirp from age 13, but the person who pays must be 18 or older. A parent, guardian or other adult can enter their card at checkout, or give you Chirp as a gift." },
      { lead: "Had a trial before?", text: "Returning members start a paid plan straight away, since the free trial is for first-timers." },
    ],
    media: [{ kind: "shot", src: "join", alt: "The Start your 14-day free trial page with Monthly and Yearly plans and the account form" }],
    links: [{ href: "/join/", label: "Start your free trial" }],
    related: ["log-in-and-passwords", "change-or-cancel", "find-your-way-around"],
    keywords: "sign up join register trial price cost subscribe account create",
    sources: ["src/app/join/page.tsx", "src/components/PlanPicker.tsx", "public/api/account.php"],
    checked: C,
  },
  {
    slug: "log-in-and-passwords",
    group: "start",
    icon: "🔑",
    title: "Log in, or reset a forgotten password",
    summary: "How to log in on any device, and what to do if you forget your password.",
    intro: "Chirp works in your web browser on any phone, tablet or computer. Log in with the email and password you used to join.",
    steps: [
      "Open playchirp.com and tap Log in at the top.",
      "Type your email and password, then tap Log in.",
      "Forgot it? Tap Forgot your password?, type your email and tap Send reset link.",
      "Open the email from Chirp Support within one hour and choose a new password. Check your spam folder if it doesn't show up.",
    ],
    more: [
      { text: "If there's no Chirp account under the email you typed, we'll email you to say so, with a link to join." },
      { text: "If your membership has ended, the login page offers Restart your membership, which takes you to secure checkout and then straight back in." },
    ],
    media: [
      { kind: "shot", src: "login", alt: "The Welcome back log in page", caption: "Log in" },
      { kind: "shot", src: "login-reset", alt: "The Choose a new password page", caption: "Choose a new password" },
    ],
    links: [{ href: "/login/", label: "Log in" }],
    related: ["home-screen-shortcut", "start-your-free-trial", "contact-support"],
    keywords: "sign in login password forgot reset locked out email",
    sources: ["src/app/login/page.tsx", "public/api/account.php"],
    checked: "2026-12-30",
  },
  {
    slug: "home-screen-shortcut",
    group: "start",
    icon: "📱",
    title: "Add a Chirp shortcut to your home screen",
    summary: "One tap from your phone's home screen to the Chirp website.",
    intro: "Chirp isn't an app you download from an app store. A home screen shortcut simply opens the Chirp website, where you log in. It takes about 10 seconds.",
    steps: [
      "iPhone: open playchirp.com in Safari, tap Share (the square with an arrow pointing up), then Add to Home Screen, then Add.",
      "Android: open playchirp.com in Chrome, tap the ⋮ menu in the top corner, then Add to Home screen.",
      "Tap the new Chirp bird icon any time to open Chirp.",
    ],
    more: [{ text: "Chirp shows these steps on your Today page the first time (tap Show me how), and they're always under Home screen shortcut in All features." }],
    media: [{ kind: "shot", src: "home-shortcut", alt: "The Add a Chirp shortcut card on Today with the steps showing" }],
    related: ["find-your-way-around", "log-in-and-passwords"],
    keywords: "install app icon iphone android home screen bookmark download",
    sources: ["src/components/AddToHomeScreen.tsx", "src/app/settings/page.tsx"],
    checked: C,
  },
  {
    slug: "find-your-way-around",
    group: "start",
    icon: "🧭",
    title: "Find your way around Chirp",
    summary: "Today, the tab bar, the menu and where everything lives.",
    intro: "On a phone, the main tabs are along the bottom and everything else is under Menu. On a computer, the same menu sits on the left.",
    steps: [
      "Today is your home page: a mood check-in, an Ask Chirp box, quick starts and today's small plan.",
      "Tools has more than 100 short, hands-on exercises. Most take under five minutes.",
      "Ask (the yellow bird in the middle) opens a chat with Chirp.",
      "Skills is the library of skill cards, with the steps for each skill.",
      "Menu holds Learn, Meditate, Progress, All features and Get help.",
    ],
    more: [
      { lead: "Help is always at the top.", text: "The Help button opens free crisis lines, and the exit button next to it leaves Chirp right away." },
      { lead: "Want a tour?", text: "Turn on Helper tips in All features, under You. A short tip then explains each screen, one step at a time." },
    ],
    media: [
      { kind: "anim", src: "anim-around", alt: "Tapping from Today to Tools, Skills and then the Menu on a phone" },
      { kind: "shot", src: "desktop-today", alt: "Chirp's Today page on a computer, with the menu on the left" , caption: "On a computer" },
    ],
    related: ["talk-it-through", "quick-tools", "features-and-helper-tips"],
    keywords: "menu navigation tabs today where is layout tour",
    sources: ["src/components/Shell.tsx", "src/app/lobby/page.tsx", "src/components/Helper.tsx"],
    checked: C,
  },
  {
    slug: "plain-talk-or-dbt-terms",
    group: "start",
    icon: "🗣️",
    title: "Plain talk or DBT terms",
    summary: "Choose whether Chirp uses plain talk or DBT skill names.",
    intro: "Chirp uses plain talk unless you choose otherwise: simple, friendly words with no therapy terms. DBT terms means Chirp uses skill names like TIPP and DEAR MAN, which helps if you're learning DBT or your counselor uses those names.",
    steps: [
      "Right after you sign up, Chirp asks once: Plain talk or DBT terms. Tap the i next to each to see an example, then Save. Not now keeps plain talk.",
      "Change it any time with the Plain | DBT switch at the top of the chat.",
      "Or open All features and pick under How Chirp talks.",
    ],
    more: [{ text: "Your choice is saved on your device. If a counselor you share with suggests a setting, you'll see Suggested by next to it. Your own choice always wins." }],
    media: [
      { kind: "shot", src: "talk-welcome", alt: "The How should Chirp chat with you? question with Plain talk and DBT terms", caption: "Asked once, after you sign up" },
      { kind: "anim", src: "anim-talk-switch", alt: "Tapping DBT, then Plain, at the top of the chat", caption: "Switch any time in the chat" },
    ],
    related: ["talk-it-through", "features-and-helper-tips"],
    keywords: "words language therapy terms dbt names plain everyday simple",
    sources: ["src/components/TalkSwitch.tsx", "src/lib/talk.ts", "src/app/settings/page.tsx"],
    checked: C,
  },

  // ---------- Talking with Chirp ----------
  {
    slug: "talk-it-through",
    group: "talk",
    icon: "💬",
    title: "Talk something through with Chirp",
    summary: "Tell Chirp what's going on and get a skill that fits the moment.",
    intro: "Chirp listens, asks a question or two, and suggests a skill that fits what's happening right now. Type the way you'd text a friend.",
    steps: [
      "Tap Ask (the yellow bird), or type in the Ask Chirp box on Today.",
      "Pick Talk it through, then say what's going on in your own words.",
      "Read Chirp's reply. Tap a quick reply under it to answer fast, or type your own.",
      "Tap a suggested skill to open its card and steps. Tap ← Chat to come back.",
      "Tap Start over any time for a clean slate.",
    ],
    tips: [
      "Say how strong a feeling is, from 0 to 10. It helps Chirp pick the right kind of skill.",
      "Stuck for words? Try one of the starters on Today, like \"I'm stressed and can't switch off\".",
      "Chirp sticks to feelings, stress, relationships and skills. It isn't a search engine or homework helper.",
    ],
    more: [{ lead: "Every chat starts fresh.", text: "Your chat stays in this browser tab and disappears when you close it or tap Start over, so Chirp won't remember it next time." }],
    media: [{ kind: "anim", src: "anim-talk", alt: "Typing \"I'm stressed and can't switch off\" and getting a reply with suggested skills" }],
    related: ["practice-a-conversation", "skill-cards", "plain-talk-or-dbt-terms"],
    keywords: "chat ask talk message ai coach reply conversation",
    sources: ["src/app/chat/page.tsx", "src/lib/prompt.ts", "public/api/chat.php"],
    checked: C,
  },
  {
    slug: "practice-a-conversation",
    group: "talk",
    icon: "🎭",
    title: "Practice a hard conversation",
    summary: "Rehearse what to say, with Chirp playing the other person.",
    intro: "Got a tough talk coming up? Chirp plays the other person so you can try out what to say first, and coaches you as you go.",
    steps: [
      "Open the chat and tap Practice a conversation, or Practice a talk on Today.",
      "Choose a scenario, such as Say no to a friend or Ask a boss or coach.",
      "Choose a character: how the other person acts, from easygoing to pushing back.",
      "Tap Start, then reply the way you would in real life.",
      "Say \"stop\" any time to step out and get coaching on what worked and what to try next.",
    ],
    media: [{ kind: "anim", src: "anim-roleplay", alt: "Picking Say no to a friend, choosing a character and starting the practice talk" }],
    related: ["talk-it-through", "skill-cards"],
    keywords: "role play roleplay rehearse practice talk boundary say no apologize dear man",
    sources: ["src/components/RolePlayPicker.tsx", "src/app/chat/page.tsx"],
    checked: C,
  },

  // ---------- Practicing skills ----------
  {
    slug: "quick-tools",
    group: "practice",
    icon: "🌬️",
    title: "Use a quick tool",
    summary: "Breathing, grounding and other short exercises that take a few minutes.",
    intro: "Tools are short, hands-on exercises you do right on the screen, like a breathing pacer, a grounding timer or a step-by-step worksheet.",
    steps: [
      "Tap Tools at the bottom of the screen.",
      "Filter by area (like Distress tolerance) or by kind (like Breathe or Timers), or search for a word such as sleep or anger.",
      "Tap a tool and follow along. You can stop any time.",
    ],
    tips: ["Try one on a calm day, so it feels familiar when a hard moment comes.", "Calm down now on Today opens a one-minute breathing tool."],
    media: [
      { kind: "anim", src: "anim-breathe", alt: "The Calm breath tool, with a dial guiding breathe in and breathe out" },
      { kind: "shot", src: "tools", alt: "The Tools library with search and filters", caption: "The Tools library" },
    ],
    related: ["chain-analysis", "skill-cards", "meditations"],
    keywords: "breathing breathe calm down grounding exercises timer anxiety panic",
    sources: ["src/app/tools/page.tsx", "src/data/tools.ts", "src/components/ToolPlayer.tsx", "src/components/BreathScene.tsx"],
    checked: C,
  },
  {
    slug: "skill-cards",
    group: "practice",
    icon: "🃏",
    title: "Open and flip a skill card",
    summary: "Each card explains one skill in plain words, with steps to follow.",
    intro: "Skill cards cover core skills from all four DBT areas: mindfulness, getting through hard moments, working with feelings, and dealing with other people.",
    steps: [
      "Tap Skills at the bottom, then pick an area or scroll the list.",
      "Tap a card to open it, then tap it again to flip it for the steps.",
      "Tap I practiced this when you've tried it. It fills a square on your bingo card.",
      "Tap the heart to save it to your coping kit, or Practice this with Chirp to try it together.",
    ],
    media: [
      { kind: "anim", src: "anim-flip", alt: "Flipping a skill card to see its steps and marking it practiced" },
      { kind: "shot", src: "skills", alt: "The Skills library with areas and cards", caption: "The Skills library" },
    ],
    related: ["print-cue-cards", "progress-and-bingo", "quick-tools"],
    keywords: "flashcard card skills library wise mind tipp dear man coping kit favorite heart",
    sources: ["src/app/skills/page.tsx", "src/app/skills/[id]/page.tsx", "src/components/Flashcard.tsx", "src/data/skills.ts"],
    checked: C,
  },
  {
    slug: "chain-analysis",
    group: "practice",
    icon: "🔗",
    title: "Do a chain analysis",
    summary: "Trace what happened, link by link, and find where a skill could help.",
    intro: "When something keeps happening that you wish didn't, a chain analysis helps you see how it unfolded, so you can spot the place to do something different next time.",
    steps: [
      "Open Chain analysis from Today, or find it in Tools.",
      "Start with what you did, or almost did.",
      "Then what set it off, what made you more vulnerable that day, and each thought, feeling, body sensation and urge in between.",
      "Add what happened after, then pick where a skill could help and how you'll repair things.",
      "Finish with a plan for next time. Tap Copy my chain to keep it, for example to bring to a counselor.",
    ],
    more: [{ text: "Nothing you type in a chain analysis is saved or sent anywhere. Take your time." }],
    media: [{ kind: "anim", src: "anim-chain", alt: "Filling in the first steps of a chain analysis" }],
    related: ["talk-it-through", "skill-cards"],
    keywords: "behavior chain analysis worksheet why did i regret trigger",
    sources: ["src/components/ChainAnalysis.tsx"],
    checked: C,
  },
  {
    slug: "mood-check-in",
    group: "practice",
    icon: "😊",
    title: "Check in with your mood",
    summary: "A 10-second check-in that helps Chirp meet you where you are.",
    intro: "Picking a mood each day helps Chirp suggest something that fits, and builds a picture of your week on your Progress page.",
    steps: [
      "On Today, tap How are you feeling?",
      "Pick the mood that fits best right now, then tap Use my mood.",
      "Changed your mind? Tap change next to your mood on Today.",
    ],
    more: [{ text: "Moods are saved only on your device. Nobody else sees them, even if you share your progress." }],
    media: [{ kind: "anim", src: "anim-mood", alt: "Picking Stressed and tapping Use my mood" }],
    related: ["progress-and-bingo", "talk-it-through"],
    keywords: "mood feeling check in emotion today",
    sources: ["src/app/mood/page.tsx", "src/app/lobby/page.tsx"],
    checked: C,
  },
  {
    slug: "meditations",
    group: "practice",
    icon: "🌙",
    title: "Follow a guided meditation",
    summary: "Short meditations you read at your own pace, with nature photos.",
    intro: "Each meditation shows one gentle line at a time, with quiet time in between. There's no audio, so you can use them anywhere.",
    steps: [
      "Open Menu, then Meditate.",
      "Filter by Calm, Focus or Hard moments, and tap one.",
      "Tap Begin. The next line appears on its own, or tap Next or Pause to set your own pace.",
    ],
    media: [{ kind: "shot", src: "meditate", alt: "The Meditate page with photo cards for each meditation" }],
    related: ["joy-and-mindful-moments", "quick-tools"],
    keywords: "meditation meditate mindfulness relax sleep calm focus",
    sources: ["src/app/meditate/page.tsx"],
    checked: C,
  },
  {
    slug: "joy-and-mindful-moments",
    group: "practice",
    icon: "☀️",
    title: "Find small joys and mindful moments",
    summary: "Joy finder ideas and simple timed exercises.",
    intro: "Small pleasant moments add up. The Joy finder offers one idea at a time, and Mindful exercises are simple timers you can follow along with.",
    steps: [
      "Open Tips and practices from the menu at the top of the website (or playchirp.com/practice), then tap Joy finder or Mindful exercises.",
      "Joy finder: tap Show me another until something sounds good. Why this helps explains the idea behind it.",
      "Mindful exercises: pick one, like 3-Minute Grounding, and tap Start.",
    ],
    media: [
      { kind: "shot", src: "joy", alt: "The Joy finder showing one idea", caption: "Joy finder" },
      { kind: "shot", src: "mindful", alt: "The list of mindful exercises with Start buttons", caption: "Mindful exercises" },
    ],
    related: ["meditations", "quick-tools"],
    keywords: "joy happy activities pleasant events mindful timer grounding",
    sources: ["src/app/joy/page.tsx", "src/app/mindful/page.tsx"],
    checked: C,
  },
  {
    slug: "progress-and-bingo",
    group: "practice",
    icon: "🏆",
    title: "Track your progress and skills bingo",
    summary: "Streaks, badges, your practice calendar and the bingo card.",
    intro: "Your Progress page shows the skills you've practiced, your day streak, meditations and articles, and a calendar of active days.",
    steps: [
      "Open Menu, then Progress.",
      "On the bingo card, tap a square to open that skill, then tap I practiced this on the back of the card.",
      "Five in a row, in any direction, is a bingo.",
    ],
    more: [{ text: "Progress is saved on this device only. If you clear your browser data or switch devices, it starts fresh." }],
    media: [{ kind: "shot", src: "progress", alt: "The Your progress page with stat tiles and a practice calendar" }],
    related: ["skill-cards", "share-your-progress"],
    keywords: "progress streak badges bingo stats calendar",
    sources: ["src/app/progress/page.tsx", "src/lib/rewards.ts", "src/lib/profile.ts"],
    checked: C,
  },
  {
    slug: "print-cue-cards",
    group: "practice",
    icon: "🖨️",
    title: "Print skill cue cards",
    summary: "Pocket-sized cards to keep in a bag or wallet, or on the fridge.",
    intro: "Cue cards put a skill's steps on paper, four cards to a page with dashed lines to cut along.",
    steps: [
      "Open Skills and tap Print cue cards, or Print this cue card on any skill.",
      "Pick all cards, one area, or single cards.",
      "Tap Print. Card stock works best.",
    ],
    media: [{ kind: "shot", src: "print-cards", alt: "The Print cue cards page with area filters and a preview" }],
    related: ["skill-cards"],
    keywords: "print printable cards paper pdf",
    sources: ["src/app/skills/print/page.tsx"],
    checked: C,
  },
  {
    slug: "articles-and-tips",
    group: "practice",
    icon: "📚",
    title: "Read articles and tips",
    summary: "Free plain-language articles for hard moments and guides to DBT skills, open to everyone.",
    intro: "Articles cover everyday moments, like calming down fast, overthinking at night or being left on read, plus guides to every DBT skill. Each starts with a short answer and lists its sources. Tips and practices has small habits that make hard days easier. Both are free to read and share, even without an account.",
    steps: ["Open Menu, then Learn, or Articles at the top of the website.", "Tap an article to read it. The short answer at the top gives you the main idea in a few lines.", "Use the share buttons to send it to someone."],
    media: [
      { kind: "shot", src: "learn", alt: "The Articles page", caption: "Articles" },
      { kind: "shot", src: "practice-tips", alt: "The Tips and practices page", caption: "Tips and practices" },
    ],
    links: [
      { href: "/learn/", label: "Articles" },
      { href: "/practice/", label: "Tips and practices" },
    ],
    related: ["skill-cards", "meditations"],
    keywords: "learn read articles what is dbt guides tips share",
    sources: ["src/app/learn/page.tsx", "src/app/practice/page.tsx"],
    checked: C,
  },

  // ---------- Help and privacy ----------
  {
    slug: "get-help-fast",
    group: "safety",
    icon: "🛟",
    title: "Get help fast",
    summary: "Free crisis lines open 24/7, and the quick exit button.",
    intro: "Chirp is an AI guide, not a person, and it can't send help. If you're not safe, reach a real person right now.",
    steps: [
      "Tap Help at the top of any page.",
      "Call 911 if you or someone else is in danger right now.",
      "Call or text 988 any time, free and confidential. Or text HOME to 741741.",
      "Scroll down for lines for specific needs, and a finder with quick steps for what you're feeling.",
    ],
    more: [
      { lead: "Quick exit:", text: "the button next to Help clears this visit's chat and takes you straight to another website." },
      { text: "If you mention being unsafe in a chat, Chirp shows these contacts right there too." },
    ],
    media: [{ kind: "shot", src: "help", alt: "The Get help now page with 911, 988 and other crisis lines" }],
    links: [{ href: "/help/", label: "Get help now" }],
    related: ["whats-private", "talk-it-through"],
    keywords: "crisis emergency 988 suicide 911 hotline unsafe exit help now",
    sources: ["src/app/help/page.tsx", "src/lib/crisis.ts", "src/components/CrisisCard.tsx"],
    checked: C,
  },
  {
    slug: "whats-private",
    group: "safety",
    icon: "🔒",
    title: "What's private in Chirp",
    summary: "What's saved, where, and who can see it, in plain words.",
    intro: "Chirp is built to need as little about you as possible.",
    steps: [
      "Your chats are never saved. Each one starts fresh and disappears when you close the tab or tap Start over.",
      "Your moods, progress, nickname and settings are saved only in this browser, on your device.",
      "Your account holds your email, your plan and your membership status. Payments go through Stripe.",
      "There are no ads and no outside trackers. Chirp counts visits with its own simple totals.",
      "Nothing is shared with a counselor or program unless you choose to share your progress, and even then, never your chats.",
    ],
    tips: ["Please don't type your full name, address, phone number or school into a chat. Chirp doesn't need them.", "On a shared device, use a private window, or clear your browser data when you're done."],
    media: [{ kind: "shot", src: "chat-start", alt: "The chat start screen with the note Every chat starts fresh" }],
    links: [{ href: "/privacy/", label: "Read the full Privacy Policy" }],
    related: ["share-your-progress", "get-help-fast"],
    keywords: "privacy private data saved delete safe secure who can see",
    sources: ["src/app/privacy/page.tsx", "src/app/chat/page.tsx"],
    checked: C,
  },

  // ---------- Your membership ----------
  {
    slug: "change-or-cancel",
    group: "account",
    icon: "💳",
    title: "Change your plan or cancel",
    summary: "Switch between monthly and yearly, update your card, or cancel.",
    intro: "Chirp is $4.99 a month or $49.99 a year. You can change or cancel any time, right from Chirp.",
    steps: [
      "Open Menu, then All features, and scroll to Membership.",
      "Tap Manage plan, payment or cancel. A secure Stripe page opens.",
      "Switch plans, update your card, see receipts, or cancel there.",
    ],
    more: [
      { text: "If you cancel, you keep Chirp until the end of the time you've already paid for. Cancel during your free trial and you won't be charged at all." },
      { lead: "Someone else pays for your Chirp?", text: "Membership shows who it's from, and they look after the plan. You can always start a membership of your own later." },
    ],
    media: [{ kind: "shot", src: "settings-membership", alt: "The Membership section with Manage plan, payment or cancel" }],
    related: ["start-your-free-trial", "contact-support"],
    keywords: "cancel refund billing plan upgrade yearly monthly card payment receipt stripe subscription",
    sources: ["src/app/settings/page.tsx", "public/api/account.php"],
    checked: C,
  },
  {
    slug: "give-chirp-as-a-gift",
    group: "account",
    icon: "🎁",
    title: "Give Chirp as a gift",
    summary: "Give someone 13 or older a Chirp of their own.",
    intro: "Gift Chirp gives one person the full app, a friendly guide for stress and big feelings, in a space that's all their own.",
    steps: [
      "Open playchirp.com/gift and tap Give Chirp to someone.",
      "Choose monthly or yearly, save your card and add a personal note if you like. Nothing is charged today.",
      "We can email the gift with your note, or you can hand over a printed gift card.",
      "Their Chirp starts the day they open it, so it's ready whenever they are. The first payment is that day too.",
    ],
    more: [{ text: "You need to be 18 or older to buy a gift, and the person you give it to needs to be 13 or older." }],
    media: [{ kind: "shot", src: "gift", alt: "The Gift Chirp page: Give someone skills for big feelings" }],
    links: [{ href: "/gift/", label: "Gift Chirp" }],
    related: ["open-a-code", "change-or-cancel"],
    keywords: "gift present give someone buy for friend family",
    sources: ["src/app/gift/page.tsx", "src/components/CoverBuy.tsx", "public/api/gift.php"],
    checked: C,
  },
  {
    slug: "open-a-code",
    group: "account",
    icon: "🎟️",
    title: "Open a gift or group code",
    summary: "Got a Chirp code from someone, a counselor or a program? Start here.",
    intro: "Codes look like CHIRP-AB12-CD34. They come from a gift, or from a counselor, school, program or workplace that offers Chirp.",
    steps: [
      "Go to playchirp.com/redeem.",
      "Type your code and tap Open it.",
      "Make your account with your email and a password, tick the 13 or older box, and you're in. No card needed.",
    ],
    more: [{ text: "Whoever gave you the code only sees that it was opened, never your chats or how you use Chirp. Some programs offer progress sharing, and it's always your choice." }],
    media: [{ kind: "shot", src: "redeem", alt: "The Open your Chirp code page" }],
    links: [{ href: "/redeem/", label: "Open a code" }],
    related: ["give-chirp-as-a-gift", "share-your-progress"],
    keywords: "code redeem voucher gift group sponsor school program employer",
    sources: ["src/app/redeem/page.tsx", "public/api/gift.php"],
    checked: C,
  },
  {
    slug: "share-your-progress",
    group: "account",
    icon: "📈",
    title: "Share your progress with a counselor",
    summary: "Let a counselor or program see your practice, never your chats.",
    intro: "If you work with a counselor, DBT group or program, you can let them see how your practice is going, so your sessions can build on it.",
    steps: [
      "Open Menu, then All features, and scroll to Share my progress.",
      "Tap Get a sharing code.",
      "Give the code to your counselor or program leader. It works once and expires after 24 hours.",
      "Stop sharing any time in the same place.",
    ],
    more: [
      { lead: "What they see:", text: "the minutes you spent in Chirp each day, and the skills you completed." },
      { lead: "What stays private:", text: "your chats with Chirp, moods, notes and anything you type." },
    ],
    media: [{ kind: "anim", src: "anim-share", alt: "Tapping Get a sharing code and seeing a one-time code" }],
    related: ["whats-private", "progress-and-bingo", "for-counselors-and-programs"],
    keywords: "share therapist counselor clinician program progress code link",
    sources: ["src/components/ShareProgress.tsx", "src/lib/share.ts", "public/api/progress.php"],
    checked: C,
  },
  {
    slug: "features-and-helper-tips",
    group: "account",
    icon: "⚙️",
    title: "Turn features on or off, and helper tips",
    summary: "Keep Chirp simple by hiding what you don't use.",
    intro: "All features is where you shape Chirp to suit you. Turning something off only hides it. Nothing is deleted.",
    steps: [
      "Open Menu, then All features.",
      "Use the switches to show or hide Meditate, Learn, Progress, practice conversations, the daily reflection, the Joy finder and mindful timers.",
      "Under You, change your nickname or turn on Helper tips for a short tour of each screen.",
    ],
    media: [
      { kind: "shot", src: "settings-features", alt: "All features with switches for each section", caption: "Feature switches" },
      { kind: "shot", src: "settings-you", alt: "The You section with nickname and Helper tips", caption: "Nickname and Helper tips" },
    ],
    related: ["plain-talk-or-dbt-terms", "find-your-way-around"],
    keywords: "settings preferences switch hide nickname name helper tips tour",
    sources: ["src/app/settings/page.tsx", "src/lib/features.ts", "src/components/Helper.tsx"],
    checked: C,
  },
  {
    slug: "contact-support",
    group: "account",
    icon: "✉️",
    title: "Contact Chirp Support",
    summary: "Questions, billing or something not working? We're here.",
    intro: "Write in any time with a question, a billing issue or something that isn't working, and we'll get back to you.",
    steps: [
      "Use the contact form at playchirp.com/contact, or email support@playchirp.com.",
      "Tell us the email you joined with and what happened. A screenshot helps.",
      "For billing, include the date and amount of the charge.",
    ],
    more: [{ lead: "In crisis?", text: "Support isn't a crisis service. Call or text 988, or call 911 in an emergency." }],
    media: [],
    links: [
      { href: "/contact/", label: "Contact form" },
      { href: "/faq/", label: "Frequently asked questions" },
    ],
    related: ["change-or-cancel", "log-in-and-passwords"],
    keywords: "contact support email help problem bug question billing",
    sources: ["public/contact/index.php", "public/api/support-lib.php"],
    checked: C,
  },

  // ---------- Counselors and programs ----------
  {
    slug: "for-counselors-and-programs",
    group: "pros",
    icon: "🤝",
    title: "Chirp for counselors, groups and programs",
    summary: "Chirp Pro, free program years, group codes and partners.",
    intro: "Chirp has ways for people who support others to bring Chirp to their clients, students, teams or communities.",
    more: [
      { lead: "Chirp Pro", text: "is for counselors, clinicians and group leaders. It suggests practice for each person you support, and shows time and skills for anyone who chooses to share, never their conversations." },
      { lead: "Free program year:", text: "approved clinicians, educators, campus staff and frontline teams can apply for a free year of Chirp Pro." },
      { lead: "Group codes", text: "let a counselor, school, program or workplace give Chirp to the people they serve, paying only for people who join." },
      { lead: "Partners", text: "can offer a version of Chirp with their own name on it." },
    ],
    media: [],
    links: [
      { href: "/pro", label: "Chirp Pro" },
      { href: "/clinicians", label: "Free year for clinicians" },
      { href: "/programs", label: "Programs for families, schools, campuses, work and frontline teams" },
      { href: "/groups/", label: "Group codes" },
      { href: "/plus", label: "Partner with Chirp" },
    ],
    related: ["share-your-progress", "open-a-code"],
    keywords: "therapist clinician counselor pro partner program school employer group business",
    sources: ["public/api/pro-site.php", "public/api/programs-content.php", "src/app/groups/page.tsx"],
    checked: C,
  },
];

export const guideBySlug = (slug: string) => GUIDE.find((a) => a.slug === slug);

// Terms of Use and Privacy Policy: re-read these whenever any watched file changes,
// and whenever a rule, price, plan, program or data practice changes (even with no code).
export const POLICY_CHECKS: { name: string; page: string; checked: string; watch: string[] }[] = [
  {
    name: "Terms of Use",
    page: "src/app/terms/page.tsx",
    checked: C,
    watch: [
      "src/app/join/page.tsx",
      "src/components/PlanPicker.tsx",
      "src/components/CoverBuy.tsx",
      "src/app/redeem/page.tsx",
      "public/api/account.php",
      "public/api/gift.php",
      "public/api/gift-lib.php",
      "public/api/pro-program.php",
      "public/api/programs-content.php",
      "public/api/pro-site.php",
    ],
  },
  {
    name: "Privacy Policy",
    page: "src/app/privacy/page.tsx",
    checked: C,
    watch: [
      "src/lib/track.ts",
      "public/chirp-t.js",
      "public/api/track.php",
      "public/api/metrics-lib.php",
      "public/api/watch-lib.php",
      "public/api/chat.php",
      "public/api/account.php",
      "public/api/progress.php",
      "public/api/gift.php",
      "public/api/support-lib.php",
      "public/api/pro-program.php",
      "public/api/welcome-lib.php",
      "src/lib/profile.ts",
      "src/components/ShareProgress.tsx",
    ],
  },
];
