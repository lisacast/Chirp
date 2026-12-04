import Link from "next/link";
import Shell from "@/components/Shell";
import MemberLink from "@/components/MemberLink";
import PageHeader, { SectionHeader } from "@/components/PageHeader";
import { ART } from "@/data/art";
import { pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/guide",
  "How to use Chirp: the complete user guide",
  "A plain-language guide to Chirp, the DBT skills app for ages 13+: talking with Chirp, tools, skills, chain analysis, getting help fast, privacy and membership.",
);

const SECTIONS: { id: string; icon: string; tint: string; title: string; body: React.ReactNode }[] = [
  {
    id: "what",
    icon: "🐦",
    tint: "#F1EAFF",
    title: "What Chirp is, and what it isn't",
    body: (
      <>
        <p>
          Chirp is a friendly AI guide that helps you practice skills for handling big feelings, stress and relationships. The skills come from Dialectical Behavior Therapy (DBT), an approach developed by Dr. Marsha Linehan. Chirp is for anyone 13 or older.
        </p>
        <div className="mt-4 grid gap-3 sm:grid-cols-2">
          <div className="rounded-[20px] bg-p-mint p-4">
            <p className="font-extrabold">Chirp is</p>
            <ul>
              <li>A practice buddy for DBT skills, any time of day</li>
              <li>Hands-on tools that take a few minutes each</li>
              <li>A private space: every chat starts fresh</li>
              <li>A good way to practice between counseling sessions</li>
            </ul>
          </div>
          <div className="rounded-[20px] bg-p-blush p-4">
            <p className="font-extrabold">Chirp isn&apos;t</p>
            <ul>
              <li>A therapist, doctor or emergency service</li>
              <li>A medical app: it can&apos;t diagnose or give medical advice</li>
              <li>A search engine or homework helper</li>
              <li>A replacement for the people who support you</li>
            </ul>
          </div>
        </div>
      </>
    ),
  },
  {
    id: "around",
    icon: "🧭",
    tint: "#E8F1FF",
    title: "Finding your way around",
    body: (
      <>
        <p>On a computer, the menu sits on the left. On a phone, the tabs are along the bottom and everything else is under Menu.</p>
        <ul>
          <li><b>Today</b> is your home page. It suggests a quick skill, a mood check-in and your streak.</li>
          <li><b>Ask Chirp</b> is where you talk things through. On a phone, it&apos;s the yellow bird in the middle of the tab bar.</li>
          <li><b>Tools</b> has more than 100 short, hands-on exercises, sorted by skill area. Most take under five minutes.</li>
          <li><b>Skills</b> is the library of skill cards. Each one explains the skill in plain words, with steps you can follow.</li>
          <li><b>Learn</b> has short guides, such as how to do a chain analysis.</li>
          <li><b>Meditate</b> has guided meditations you read at your own pace.</li>
          <li><b>Progress</b> shows your streak, badges and skills bingo card. It&apos;s saved only on your device.</li>
          <li><b>All features</b> lets you turn sections on or off. Turning one off hides it; nothing is deleted.</li>
        </ul>
      </>
    ),
  },
  {
    id: "talk",
    icon: "💬",
    tint: "#FFF8DC",
    title: "Talking with Chirp",
    body: (
      <>
        <p>Open Ask Chirp and type what&apos;s going on, in your own words. Chirp listens, asks a question or two, and suggests skills that fit the moment. Tap a suggested skill to see its card and steps.</p>
        <ul>
          <li><b>Talk it through</b> when you want help with a feeling, a stressful day or a decision.</li>
          <li><b>Practice a conversation</b> when you have a hard talk coming up. Chirp plays the other person so you can rehearse what to say, using skills such as DEAR MAN.</li>
          <li><b>Quick replies</b> appear under some answers. Tap one to answer fast, or type your own.</li>
          <li><b>Start over</b> clears the chat whenever you want a clean slate.</li>
        </ul>
        <p>
          <b>Plain talk or DBT terms.</b> Chirp uses <b>plain talk</b> unless you choose otherwise: simple, friendly words with no therapy terms, like &ldquo;Let&apos;s try something to calm your body down.&rdquo; <b>DBT terms</b> uses skill names like TIPP and DEAR MAN, which helps if you&apos;re learning DBT or your therapist wants you to know the terms: &ldquo;Let&apos;s try TIPP, a distress tolerance skill.&rdquo; Chirp asks once, right after you sign up, and saves your answer on your device. Change it any time with the Plain / DBT switch at the top of the chat, or under <b>How Chirp talks</b> in All features (Settings). If your clinician shares in Chirp Pro, they may suggest one, and you&apos;ll see &ldquo;Suggested by&rdquo; next to it. Your own choice always wins.
        </p>
        <p>Chirp sticks to feelings, stress, relationships and DBT skills. If you ask about something else, it will kindly steer back to how you&apos;re doing.</p>
      </>
    ),
  },
  {
    id: "practice",
    icon: "🛠️",
    tint: "#E6F7EE",
    title: "Practicing skills",
    body: (
      <>
        <p>Skills work best when you practice them on calm days, so they&apos;re ready when a hard moment comes. A good routine looks like this:</p>
        <ol>
          <li>Pick one skill from Today, Tools or the Skills library.</li>
          <li>Do it once now, even for a minute, so you know how it feels.</li>
          <li>Decide when you&apos;ll use it next: a time, a place or a feeling that will remind you.</li>
          <li>Afterwards, notice what helped. Your progress and bingo card fill in as you go.</li>
        </ol>
        <p>
          For a moment that keeps repeating, try a <MemberLink href="/tools/chain-analysis" className="font-bold text-purple underline">chain analysis</MemberLink>. It walks you link by link from what set things off to what happened after, then helps you choose a skill to break the chain next time.
        </p>
      </>
    ),
  },
  {
    id: "help",
    icon: "🛟",
    tint: "#FFEAF1",
    title: "Getting help fast",
    body: (
      <>
        <p>
          The <b>Help</b> button is at the top of every page. It lists free crisis lines that are open 24/7, plus a &quot;right now&quot; finder with quick steps for what you&apos;re feeling. You can call or text 988, text HOME to 741741, or call 911 if you&apos;re in immediate danger.
        </p>
        <p>
          <b>Quick exit</b> takes you straight to a search page and clears this visit&apos;s chat, if you need to leave Chirp fast. If you mention being unsafe, Chirp shows these contacts in the chat too.
        </p>
      </>
    ),
  },
  {
    id: "privacy",
    icon: "🔒",
    tint: "#E6F7EE",
    title: "Your privacy",
    body: (
      <ul>
        <li>Every chat starts fresh. It stays in this browser tab and is cleared when you close it or tap Start over.</li>
        <li>Messages go securely to our AI provider only to write Chirp&apos;s reply, and we don&apos;t keep them.</li>
        <li>There are no ads and no third-party trackers. Your account holds only your email and membership.</li>
        <li>Please don&apos;t share your full name, school, address or phone number in a chat. Chirp doesn&apos;t need them.</li>
        <li>
          Read the full <Link href="/privacy" className="font-bold text-purple underline">Privacy Policy</Link> for every detail.
        </li>
      </ul>
    ),
  },
  {
    id: "membership",
    icon: "⭐",
    tint: "#FFF8DC",
    title: "Membership",
    body: (
      <>
        <p>Chirp is $4.99 a month or $49.99 a year, and every new member starts with a 14-day free trial. You add a payment method to start, and you won&apos;t be charged if you cancel before the trial ends.</p>
        <p>To change or cancel your plan, open Settings, then Membership, and tap &quot;Manage plan, payment or cancel&quot;. You keep access until the end of the period you&apos;ve paid for.</p>
      </>
    ),
  },
  {
    id: "tips",
    icon: "💡",
    tint: "#E8F1FF",
    title: "Tips for getting the most out of Chirp",
    body: (
      <ul>
        <li>Add a Chirp shortcut to your phone&apos;s home screen. It opens the Chirp website, where you log in. Settings shows you how.</li>
        <li>Check in on Today once a day, even for a minute. Small, steady practice builds the habit.</li>
        <li>Tell Chirp how strong a feeling is, from 0 to 10. It helps Chirp pick a skill that fits.</li>
        <li>If you see a counselor, bring the skills you practiced to your next session.</li>
        <li>Questions? See the <Link href="/faq" className="font-bold text-purple underline">FAQ</Link> or write to support@playchirp.com.</li>
      </ul>
    ),
  },
];

export default function GuidePage() {
  return (
    <Shell gated={false} width="medium">
      <PageHeader art={ART.faq} icon="📘" title="How to use Chirp" kicker="The complete guide, for people who like to read first" dek="Everything Chirp can do, how to find it, and how to get the most from it. It takes about six minutes to read." />
      <nav aria-label="On this page" className="mb-6 flex flex-wrap gap-2">
        {SECTIONS.map((s) => (
          <a key={s.id} href={`#${s.id}`} className="chip h-9 border border-hair bg-white px-3.5 text-sm hover:bg-page">
            {s.icon} {s.title.split(",")[0]}
          </a>
        ))}
      </nav>
      <div className="prose-chirp">
        {SECTIONS.map((s) => (
          <section key={s.id} id={s.id} className="mb-8 scroll-mt-20">
            <SectionHeader icon={s.icon} tint={s.tint} title={s.title} />
            {s.body}
          </section>
        ))}
      </div>
      <div className="rounded-[20px] border border-[#ffc2d1] bg-p-blush p-5">
        <p className="font-extrabold">In crisis right now?</p>
        <p className="mt-1 text-sm">Call or text 988, any time, or call 911 in an emergency. Chirp can wait.</p>
        <Link href="/help" className="btn btn-dark mt-3 !min-h-10 text-sm sm:w-auto">
          Get help now
        </Link>
      </div>
    </Shell>
  );
}
