import Link from "next/link";
import Shell from "@/components/Shell";
import DailySignup from "@/components/DailySignup";
import MemberLink from "@/components/MemberLink";
import { TrialText } from "@/components/Offer";
import PageHeader from "@/components/PageHeader";
import { ART } from "@/data/art";
import { faqGraph, ldJson, pageMeta } from "@/lib/seo";

export const metadata = pageMeta(
  "/faq",
  "DBT skills app FAQ: how Chirp works",
  "Answers about Chirp, the DBT skills app for ages 13+: which skills you can practice, chain analysis, privacy, price ($4.99 a month after a 14-day free trial) and crisis help.",
);

const FAQ = [
  {
    q: "What is a DBT skills app?",
    a: "A DBT skills app helps you learn and practice the skills from Dialectical Behavior Therapy: mindfulness, distress tolerance, emotion regulation and interpersonal effectiveness. Chirp is a DBT skills app with a friendly coach you can talk to, so you get a skill that fits what is happening right now, plus tools to practice it.",
  },
  {
    q: "Which DBT skills can I practice in Chirp?",
    a: "All four DBT skill areas. Chirp has skill cards for core skills such as Wise Mind, TIPP, STOP-style pausing, Self-Soothe, Radical Acceptance, Check the Facts, Opposite Action, PLEASE and DEAR MAN, along with more than 100 short interactive tools, guided meditations and printable cue cards.",
  },
  {
    q: "Can Chirp help me with a chain analysis?",
    a: "Yes. Chirp walks you through a behavior chain analysis one step at a time: what made you vulnerable, what set things off, each thought, feeling, body sensation and urge along the way, and what happened after. Then it suggests skills that could break the chain next time. Nothing you type in the chain analysis is saved.",
  },
  {
    q: "Does Chirp work on iPhone and Android?",
    a: "Yes. Chirp runs in the web browser on any phone, tablet or computer, so there is nothing to download from an app store. You log in at playchirp.com. For one-tap access, add a Chirp shortcut to your phone's home screen. It opens the Chirp website, where you log in.",
  },
  {
    q: "What is Chirp?",
    a: "Chirp is a friendly AI guide that helps you practice skills for handling emotions, stress and relationships. The skills come from Dialectical Behavior Therapy (DBT), a well-researched approach developed by Dr. Marsha Linehan.",
  },
  {
    q: "Is Chirp a therapist?",
    a: "No. Chirp is not a medical app. Chirp is a practice buddy, not a therapist, doctor or emergency service. It can't diagnose anything or give medical advice. If you're working with a counselor, Chirp can help you practice between sessions.",
  },
  {
    q: "How much does Chirp cost?",
    a: "Chirp is $4.99 a month or $49.99 a year. Every new member starts with a 14-day free trial. You add a payment method to start, and you won't be charged if you cancel before the trial ends.",
  },
  {
    q: "Can I pay for someone else's Chirp?",
    a: "Yes. With Gift Chirp you can give one person the full Chirp app, a friendly guide for stress and big feelings, in a space that's all their own. Nothing is charged until they open it. Start at playchirp.com/gift.",
  },
  {
    q: "Can a counselor or program pay for its clients or group members?",
    a: "Yes. Counselors, DBT programs and community groups can buy codes and hand one to each person they serve. They pay only for people who join. See playchirp.com/groups.",
  },
  {
    q: "How do I cancel?",
    a: "Open Settings, then Membership, and tap \"Manage plan, payment or cancel\". You keep access until the end of the period you've paid for.",
  },
  {
    q: "Can Chirp answer anything I ask?",
    a: "Chirp sticks to what it does best: feelings, stress, relationships and DBT skills. It isn't a search engine or homework helper, so it will kindly steer back to how you're doing.",
  },
  {
    q: "Who is Chirp for?",
    a: "Chirp is for anyone 13 or older who wants to get better at handling big feelings, tough moments and tricky conversations. It isn't available to children under 13. Anyone 13 or older can use Chirp, but the person who pays must be 18 or older, so a parent, guardian or other adult can pay for a teen or give Chirp as a gift.",
  },
  {
    q: "Is my chat private?",
    a: "There are no ads and no third-party trackers, and your account holds only your email and membership. Every chat starts fresh: it stays in this browser tab and is cleared when you close it or tap Start over. Messages are sent securely to our AI service provider only to create Chirp's reply, and we don't keep them. We don't ask for your name, school or contact details, and you shouldn't share them. See our Privacy Policy for details.",
  },
  {
    q: "What if I'm in crisis?",
    a: "Tap the yellow Help button at the top of any page. It has crisis lines and a \"right now\" finder with quick steps for what you're feeling. You can call or text 988, text HOME to 741741, or call 911 if you're in immediate danger. If you mention being unsafe, Chirp will show these contacts too.",
  },
  {
    q: "What are the flashcards?",
    a: "When Chirp suggests a skill, tap it to open a flashcard. Tap to flip it over for the steps. Use ← Chat to go back to the conversation, or Next → to see another skill.",
  },
  {
    q: "What does the exit button do?",
    a: "The Exit button at the top of every page clears this visit's chat and quickly takes you to a different website.",
  },
  {
    q: "How do the meditations work?",
    a: "Open Meditate and tap a meditation, then Begin. Each one shows one gentle line at a time, with quiet time in between. The next line appears on its own, or you can tap Next or Pause to go at your own pace.",
  },
  {
    q: "What is skills bingo?",
    a: "Your Progress page has a 5 by 5 bingo card of DBT skills. Each time you mark a skill as practiced (on the back of its flashcard, or by finishing a matching meditation), its square fills in. Get five in a row, in any direction, for a bingo.",
  },
  {
    q: "Can I get daily inspiration by email?",
    a: "Yes, and it's free. Sign up at playchirp.com/daily and confirm your email address. Each morning you'll get one short email with a kind thought and a small thing to practice. You don't need a Chirp account, and every email has a link to stop.",
  },
  {
    q: "What is my coping kit?",
    a: "Tap the heart on any skill card to save it to your coping kit. Your saved skills show up on your Progress page so your go-to skills are always one tap away.",
  },
  {
    q: "Where are my progress and moods saved?",
    a: "Only on your device, in this browser. Chirp never sees them. If you clear your browser data or switch devices, they start fresh.",
  },
  {
    q: "Does Chirp count visitors?",
    a: "Yes, in simple totals. Our own server keeps simple daily totals, like how many devices visited or how many meditations were finished, so we can improve Chirp. These counts never include your name, messages, IP address or any ID, and no third-party analytics are used. If you sign up, the kinds of pages you looked at on that visit, like \"articles\", are saved with your account so we can learn which pages help. If your browser sends a Global Privacy Control signal, nothing is counted.",
  },
];

export default function FaqPage() {
  return (
    <Shell gated={false}>
      <script type="application/ld+json" dangerouslySetInnerHTML={ldJson(faqGraph(FAQ))} />
      <PageHeader art={ART.faq} title="Questions" kicker="The things people ask most about Chirp." />
      <div className="mt-5 space-y-2">
        {FAQ.map((f) => (
          <details
            key={f.q}
            className="card px-4 py-3"
          >
            <summary className="cursor-pointer font-semibold">{f.q}</summary>
            <p className="mt-2 text-ink"><TrialText>{f.a}</TrialText></p>
          </details>
        ))}
      </div>
      <p className="mt-6 text-muted">
        Other questions? Email{" "}
        <a
          className="font-semibold underline"
          href="mailto:support@playchirp.com"
        >
          support@playchirp.com
        </a>
        . Read our{" "}
        <Link className="font-semibold underline" href="/terms">
          Terms of Use
        </Link>{" "}
        and{" "}
        <Link className="font-semibold underline" href="/privacy">
          Privacy Policy
        </Link>
        .
      </p>
      <MemberLink href="/lobby/" className="btn btn-coral mt-6">
        I&apos;m ready now
      </MemberLink>
      <DailySignup source="faq" className="mt-10" />
    </Shell>
  );
}
