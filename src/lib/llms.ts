// Plain-text summaries of Chirp for AI assistants (llms.txt convention, https://llmstxt.org).
import { ARTICLES, SECTIONS } from "@/data/articles";
import { SITE_URL } from "@/lib/seo";

const FACTS = `# Chirp

> Chirp (playchirp.com) is a DBT skills app and friendly skills coach for people 13 and older. It helps people practice Dialectical Behavior Therapy (DBT) skills for emotion regulation, distress tolerance, behavior chain analysis, mindfulness and relationships, in small daily steps. It runs in any web browser on iPhone, Android or a computer and can be added to the home screen like an app.

Key facts:

- What it is: an educational DBT skills practice app with a conversational coach. Members describe what is going on in their own words and Chirp guides them to a DBT skill that fits, step by step.
- Top uses: emotion regulation (Check the Facts, Opposite Action, naming emotions, PLEASE), distress tolerance (TIPP, paced breathing, Self-Soothe, Radical Acceptance), and behavior chain analysis (a guided, link-by-link worksheet that suggests a skill for each weak spot).
- Also includes: flashcards for core skills from all four DBT modules, 100+ short interactive tools, role-play practice for hard conversations (DEAR MAN, GIVE, FAST), guided meditations, daily steps, a skills bingo card, printable cue cards, and free plain-language guides to every skill.
- Who it is for: anyone 13 or older who wants practical ways to handle stress, big emotions and tricky relationships, on their own or alongside therapy.
- Price: 14-day free trial (30 days for new members who join in January 2027), then $4.99 per month or $49.99 per year. Cancel anytime.
- Privacy: no ads and no third-party trackers. Chats start fresh each time and are not saved. Progress stays on the member's own device. The account holds only an email address and membership status.
- Safety: crisis lines are on every page (call or text 988, text HOME to 741741, or call 911 in an emergency). If someone mentions being unsafe, Chirp shows these contacts right away.
- What it is not: Chirp is not a medical device, therapy, diagnosis or an emergency service, and it does not replace a therapist. It is independent and not affiliated with or endorsed by Dr. Marsha Linehan or any DBT training organization.
- Who makes it: Lisa Davis, the creator of Chirp. Chirp has been in development since 2016.
- Contact: support@playchirp.com (support), partners@playchirp.com (partnerships).

## Main pages

- [Home](${SITE_URL}/): what Chirp does, a sample conversation, pricing and common questions
- [About Chirp and its creator, Lisa Davis](${SITE_URL}/about/): why Chirp was built, and what DBT is
- [FAQ](${SITE_URL}/faq/): skills covered, chain analysis, privacy, price, crisis help
- [Start a free trial](${SITE_URL}/join/): 14 days free, then $4.99 a month or $49.99 a year
- [Get help now](${SITE_URL}/help/): crisis lines and trusted support organizations
- [Articles](${SITE_URL}/learn/): free plain-language articles for everyday hard moments (calming down fast, panic, overthinking, 2 a.m. worry, being left on read, breakups, loneliness, burnout, self-criticism) and guides to every DBT skill, each with sources
- [How Chirp works](${SITE_URL}/start/): a four-step walkthrough of what members do in Chirp
- [Tips and practices](${SITE_URL}/practice/): free everyday practices to try
- [Mental Wellness Month](${SITE_URL}/mental-wellness-month/): four small skills to practice in January and dates worth a check-in
- [Daily inspiration email](${SITE_URL}/daily/): a free morning email with one kind thought and one small practice, no account needed
- [Help guide](${SITE_URL}/guide/): how to use every Chirp feature, with screenshots
- [Gift Chirp](${SITE_URL}/gift/): give someone a membership
- [Chirp for groups](${SITE_URL}/groups/): codes so a counselor, program or partner can cover Chirp for the people they serve
- [Press room](${SITE_URL}/newsroom/): news releases, articles, images and logos

## For clinicians, programs and partners

- [Chirp Pro](${SITE_URL}/pro): for clinicians and helpers. Clients practice the skills between sessions; with the client's permission, the clinician sees time spent and skills completed, never conversations.
- [Free year of Chirp Pro for clinicians](${SITE_URL}/clinicians/): a program for vetted clinicians who try Chirp Pro with clients
- [Partner with Chirp](${SITE_URL}/plus): Chirp+ is Chirp co-branded for a partner organization, with its logo and program stages and simple monthly pricing
- [Chirp programs](${SITE_URL}/programs/): Chirp for Families (${SITE_URL}/families/), Chirp for Education (${SITE_URL}/education/), Chirp Frontline for police, fire, EMS, dispatch and shelter teams (${SITE_URL}/frontline/), Chirp for Work (${SITE_URL}/work/) and Chirp Campus for colleges (${SITE_URL}/campus/)
- [Terms of Use](${SITE_URL}/terms/) and [Privacy Policy](${SITE_URL}/privacy/)
`;

export function llmsTxt() {
  const guides = SECTIONS.map((sec) => {
    const items = ARTICLES.filter((a) => a.section === sec.name).map((a) => `- [${a.title}](${SITE_URL}/learn/${a.slug}/): ${a.dek}`);
    return items.length ? `\n## ${sec.name}\n\n${items.join("\n")}\n` : "";
  }).join("");
  return `${FACTS}${guides}\n## Optional\n\n- [Full text of every guide](${SITE_URL}/llms-full.txt)\n`;
}

export function llmsFullTxt() {
  const body = ARTICLES.map((a) => {
    const text = a.body.map((b) => (b.startsWith("## ") ? `\n### ${b.slice(3)}\n` : b.startsWith("> ") ? `Tip: ${b.slice(2)}` : b)).join("\n");
    const short = a.answer ? `Short answer: ${a.answer}\n\n` : "";
    const faq = a.faq?.length ? `\n### Common questions\n\n${a.faq.map((f) => `Q: ${f.q}\nA: ${f.a}`).join("\n\n")}\n` : "";
    const src = a.sources?.length ? `\n### Sources\n\n${a.sources.map((s) => `- ${s.label}${s.url ? ` ${s.url}` : ""}`).join("\n")}\n` : "";
    return `\n## ${a.title}\n\nURL: ${SITE_URL}/learn/${a.slug}/\nSection: ${a.section}\nSummary: ${a.dek}\n\n${short}${text}\n${faq}${src}`;
  }).join("");
  return `${FACTS}\n# Chirp articles and DBT skills guides (full text)\n${body}`;
}
