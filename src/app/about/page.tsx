import Link from "next/link";
import Shell from "@/components/Shell";
import DailySignup from "@/components/DailySignup";
import Mascot from "@/components/Mascot";
import { TrialDays } from "@/components/Offer";
import { ldJson, pageMeta, PERSON } from "@/lib/seo";
import ProductHuntBadge from "@/components/ProductHuntBadge";

export const metadata = pageMeta(
  "/about",
  "About Chirp and its creator, Lisa Davis",
  "Why Lisa Davis built Chirp, a DBT skills app, and the four DBT skill areas at its heart: mindfulness, distress tolerance, emotion regulation and relationships.",
);

const ABOUT_GRAPH = {
  "@context": "https://schema.org",
  "@type": "AboutPage",
  url: "https://playchirp.com/about/",
  name: "About Chirp",
  about: { "@id": "https://playchirp.com/#app" },
  mainEntity: PERSON,
};

const MODULES = [
  { tint: "#F1EAFF", ink: "#6B3FD4", art: "🧘", name: "Mindfulness", text: "Noticing what's happening right now, inside and around you, without judging it." },
  { tint: "#FFEAF1", ink: "#C0254F", art: "🌊", name: "Distress tolerance", text: "Getting through a crisis moment without making things worse." },
  { tint: "#FFF8DC", ink: "#8A6100", art: "💛", name: "Emotion regulation", text: "Understanding your feelings and turning down their intensity when they're too big." },
  { tint: "#E6F7EE", ink: "#1C7A4A", art: "🤝", name: "Interpersonal effectiveness", text: "Asking for what you need and saying no while keeping your relationships and self-respect." },
];


const LETTER = [
  "Hi, I’m Lisa Davis.",
  "I was six when I was first sent to therapy. I grew up around people I loved who were struggling with their mental health, and I got used to my feelings taking a back seat to whoever was having the hardest day. Even from the back seat, apparently, I managed to get loud enough for the grown-ups to call my behavior “too much.”",
  "That first appointment led to years of psychologists trying to help me, or trying to help my parents figure out how to help me. Somewhere along the way, I decided I wanted to skill up emotionally for my own sake. I wanted better relationships with the people I loved. I wanted a little peace in my own head, too.",
  "One of my psychologists suggested dialectical behavior therapy (DBT) and did the yearlong training. We learned the skills in order, one at a time, and it was some of the most valuable work I’ve ever done. Back in my everyday life, the hard part was remembering the right skill in the heat of the moment.",
  "In training, they tell you to practice, practice, practice. Practice when you’re only a little irritated. Practice on an ordinary Tuesday when you have time to fumble through a skill and try it again. Then one day, one day, when you really need it, a skill will kick in on its own. In my experience, that’s exactly what happens. I’ve caught myself using a skill before I even realized I’d reached for it.",
  "Practice takes time, and I leaned on everything I could find. My therapists were a huge part of it. So were DBT workbooks, skill apps, diary apps and flashcard decks, which all have real value for getting familiar with the skills, learning the theory, and understanding DBT deeply. What I still wanted was help in the moment itself, at 2 a.m. or right after a hard conversation.",
  "I kept thinking about the moments when I could still use some help. I wanted something I could open and say, “I’m furious and I’m about to send a text I’ll regret.” Something that would meet me right there, help me choose a skill, and walk me through it while the text was still in drafts.",
  "So in 2016, I started building Chirp with my team. We built it to work alongside therapy, workbooks and everything else you use, as an independent tool that’s in your pocket 24/7, ready to help in the moment. Of everything we’ve made, it’s the one closest to my heart.",
  "Early on, Dr. Marsha Linehan, who created DBT, saw our first prototypes and encouraged us to keep going. Hearing that from the person whose work had already helped me so much meant a great deal to us.",
  "Since then, our designers, developers, and mental health specialists have spent years listening to feedback, testing, and refining Chirp. We care about getting the skills right and making them easy to reach for in everyday life.",
  "You can use Chirp to practice between therapy sessions, learn at your own pace, or get help finding a skill in the middle of a hard moment. You can start by saying exactly what’s going on, in your own words.",
  "I think about that six-year-old sometimes. I wish I could tell her that she’d feel things deeply her whole life, and that she’d learn what to do when those feelings showed up. I built Chirp because I wanted more people to have that chance. I hope it helps you find a little of the peace I was looking for, too."
];

export default function AboutPage() {
  return (
    <Shell gated={false} hideNav width="wide">
      <script type="application/ld+json" dangerouslySetInnerHTML={ldJson(ABOUT_GRAPH)} />
      {/* Hero */}
      <section className="pb-12 pt-6 text-center sm:pt-10">
        <span className="chip border border-hair bg-white">About Chirp</span>
        <h1 className="mx-auto mt-4 max-w-3xl text-[2.4rem] leading-[1.05] sm:text-[3.6rem]">The right skill, right when you need it.</h1>
        <p className="mx-auto mt-4 max-w-2xl text-lg text-soft">
          Chirp turns DBT, one of the most researched approaches to big emotions, into a friendly guide in your pocket. Use it alongside therapy, on your own, or in the moment things get hard.
        </p>
      </section>

      {/* Why */}
      <section className="pb-14">
        <div className="grid gap-4 md:grid-cols-3">
          {[
            { tint: "#E8F1FF", t: "Alongside therapy", d: "Practice what you're learning between sessions, so skills stick when real life happens." },
            { tint: "#F1EAFF", t: "On your own", d: "Learn the skills step by step, at your own pace, with a guide that never gets impatient." },
            { tint: "#FFEAF1", t: "In the tough moments", d: "Tell Chirp what's going on and it meets you with the skill you need right then." },
          ].map((c) => (
            <div key={c.t} className="rounded-[26px] p-6" style={{ background: c.tint }}>
              <h2 className="font-display text-xl font-extrabold leading-tight">{c.t}</h2>
              <p className="mt-1 text-soft">{c.d}</p>
            </div>
          ))}
        </div>
        <p className="mx-auto mt-8 max-w-2xl text-center text-lg">
          Most skills apps hand you a library and leave you to search. Chirp was built to work the other way around: you say what&apos;s happening in your own words, and Chirp brings you the right skill and walks you through it.
        </p>
      </section>

      {/* A letter from Lisa */}
      <section className="pb-14">
        <article className="mx-auto max-w-3xl rounded-[32px] bg-p-sky p-6 sm:p-12">
          <header className="flex items-center gap-4 sm:gap-5">
            <img
              src="/photos/lisa-davis-sm.webp"
              alt="Lisa Davis, smiling, in a bright room with plants and books"
              width={400}
              height={400}
              className="h-20 w-20 shrink-0 rounded-full object-cover shadow-sm ring-4 ring-white sm:h-28 sm:w-28"
            />
            <div>
              <span className="chip bg-white">A letter from Lisa</span>
              <h2 className="mt-2 text-[1.8rem] leading-tight sm:text-[2.3rem]">Why I made Chirp</h2>
            </div>
          </header>

          <div className="mt-6 space-y-4 text-[1.08rem] leading-snug">
            {LETTER.map((t, i) => (
              <p key={i}>{t}</p>
            ))}
          </div>

          <footer className="mt-8 flex items-center gap-3 border-t border-white/70 pt-6">
            <img src="/photos/lisa-davis-sm.webp" alt="" width={48} height={48} className="h-12 w-12 rounded-full object-cover" />
            <div>
              <p className="font-display text-2xl font-extrabold italic leading-none">Lisa Davis</p>
              <p className="mt-1 text-sm text-soft">Creator of Chirp</p>
            </div>
          </footer>
        </article>
      </section>

      {/* What is DBT */}
      <section className="pb-14">
        <h2 className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">What is DBT?</h2>
        <div className="mx-auto mt-3 max-w-2xl space-y-3 text-center text-soft">
          <p>
            DBT stands for Dialectical Behavior Therapy. Psychologist Dr. Marsha Linehan developed it in the 1980s and 1990s to help people whose emotions feel intense, fast and hard to control. Today it is one of the most widely researched skill-based approaches in mental health, used with teens and adults around the world.
          </p>
          <p>
            &quot;Dialectical&quot; means holding two things that seem opposite at the same time. In DBT, that&apos;s <b className="text-ink">acceptance</b> (you&apos;re doing the best you can) and <b className="text-ink">change</b> (and you can learn new ways to cope). Its skills are grouped into four areas:
          </p>
        </div>
        <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {MODULES.map((m) => (
            <div key={m.name} className="flex flex-col rounded-[26px] p-6" style={{ background: m.tint }}>
              <span className="text-4xl" aria-hidden>
                {m.art}
              </span>
              <h3 className="mt-3 font-display text-xl font-extrabold leading-tight" style={{ color: m.ink }}>
                {m.name}
              </h3>
              <p className="mt-1 text-soft">{m.text}</p>
            </div>
          ))}
        </div>
      </section>

      <DailySignup source="about" className="mb-14" />

      {/* Fine print + CTA */}
      <section className="rounded-[32px] bg-p-lilac p-6 text-center sm:p-12">
        <Mascot size={100} className="mx-auto" />
        <h2 className="mt-3 text-[2rem] leading-tight sm:text-[2.4rem]">Try Chirp free for <TrialDays /> days.</h2>
        <div className="mx-auto mt-6 flex max-w-sm flex-col gap-3 sm:max-w-none sm:flex-row sm:justify-center">
          <Link href="/join" className="btn btn-primary sm:!w-auto sm:px-8">
            Start your free trial
          </Link>
          <Link href="/#demo" className="btn btn-secondary sm:!w-auto sm:px-8">
            See a conversation
          </Link>
        </div>
        <p className="mx-auto mt-6 max-w-2xl text-xs text-soft">
          Chirp is an educational skills app, not a medical service, therapy or an emergency service. Chirp is independent and is not affiliated with or endorsed by Dr. Marsha Linehan or any DBT training organization.
        </p>
        <ProductHuntBadge className="mt-5" />
      </section>
    </Shell>
  );
}
