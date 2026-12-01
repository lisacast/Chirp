import Link from "next/link";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";

export const metadata = {
  title: "About · Chirp",
  description: "Why Chirp was created, who builds it, and the DBT skills at its heart.",
};

const MODULES = [
  { tint: "#F1EAFF", ink: "#6B3FD4", art: "🧘", name: "Mindfulness", text: "Noticing what's happening right now, inside and around you, without judging it." },
  { tint: "#FFEAF1", ink: "#C0254F", art: "🌊", name: "Distress tolerance", text: "Getting through a crisis moment without making things worse." },
  { tint: "#FFF8DC", ink: "#8A6100", art: "💛", name: "Emotion regulation", text: "Understanding your feelings and turning down their intensity when they're too big." },
  { tint: "#E6F7EE", ink: "#1C7A4A", art: "🤝", name: "Interpersonal effectiveness", text: "Asking for what you need and saying no while keeping your relationships and self-respect." },
];

const TIMELINE = [
  { year: "2016", text: "Chirp begins as an idea: a pocket companion for practicing DBT skills between sessions and in hard moments." },
  { year: "Early prototypes", text: "Dr. Marsha Linehan, who developed DBT, saw early prototypes of Chirp and encouraged us to keep going." },
  { year: "Every year since", text: "Designers, developers and mental health specialists kept refining it, one round of feedback at a time." },
  { year: "Today", text: "Chirp uses modern AI to listen first, then guide you through the skill that fits what you're facing right now." },
];

export default function AboutPage() {
  return (
    <Shell gated={false} hideNav width="wide">
      {/* Hero */}
      <section className="pb-12 pt-6 text-center sm:pt-10">
        <span className="chip border border-hair bg-white">About Chirp</span>
        <h1 className="mx-auto mt-4 max-w-3xl text-[2.4rem] leading-[1.05] sm:text-[3.6rem]">Built with care since 2016.</h1>
        <p className="mx-auto mt-4 max-w-2xl text-lg text-soft">
          Chirp helps you learn and use DBT skills in the moments you need them. Use it alongside therapy, or on your own to learn, practice and get through tough moments.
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

      {/* Founder */}
      <section className="pb-14">
        <div className="grid items-center gap-8 rounded-[32px] bg-p-sky p-5 sm:p-10 md:grid-cols-[320px_1fr]">
          <picture>
            <source srcSet="/photos/lisa-davis-sm.webp 400w, /photos/lisa-davis.webp 800w" sizes="(min-width: 768px) 320px, 80vw" type="image/webp" />
            <img
              src="/photos/lisa-davis.webp"
              alt="Lisa Davis, smiling, in a bright room with plants and books"
              width={800}
              height={800}
              className="mx-auto aspect-square w-full max-w-[320px] rounded-[28px] object-cover shadow-sm"
            />
          </picture>
          <div>
            <span className="chip bg-white">Our story</span>
            <h2 className="mt-3 text-[2rem] leading-tight sm:text-[2.4rem]">Hi, I&apos;m Lisa Davis.</h2>
            <div className="mt-3 space-y-3 text-[1.05rem]">
              <p>
                I run NewPath Innovations, a digital therapeutics company that builds apps to improve mental and behavioral health. Chirp is the app closest to my heart.
              </p>
              <p>
                We started building Chirp in 2016 because DBT skills change lives, but they&apos;re hardest to reach in the exact moment you need them. We wanted something that could be there at 2 a.m., after a fight, or right before a hard conversation.
              </p>
              <p>
                Since then, a large team of designers, developers and mental health specialists has built and refined Chirp with love and passion. Early on, Dr. Marsha Linehan, who created DBT, saw our first prototypes and encouraged us to keep going. That meant the world to us.
              </p>
              <p>
                We understand and value DBT deeply. We honor it, and we&apos;ve built on it to meet the needs of today.
              </p>
            </div>
          </div>
        </div>
      </section>

      {/* Timeline */}
      <section className="mx-auto w-full max-w-3xl pb-14">
        <h2 className="text-center text-[2rem] leading-tight sm:text-[2.6rem]">How we got here</h2>
        <ol className="mt-8 space-y-3">
          {TIMELINE.map((s, i) => (
            <li key={s.year} className="card flex items-start gap-4 p-5">
              <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-p-lilac font-display font-extrabold text-purple">{i + 1}</span>
              <div>
                <h3 className="font-display text-lg font-extrabold">{s.year}</h3>
                <p className="text-soft">{s.text}</p>
              </div>
            </li>
          ))}
        </ol>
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

      {/* Fine print + CTA */}
      <section className="rounded-[32px] bg-p-lilac p-6 text-center sm:p-12">
        <Mascot size={100} className="mx-auto" />
        <h2 className="mt-3 text-[2rem] leading-tight sm:text-[2.4rem]">Try Chirp free for 14 days.</h2>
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
      </section>
    </Shell>
  );
}
