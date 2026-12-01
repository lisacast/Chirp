import Link from "next/link";
import Shell from "@/components/Shell";
import Mascot from "@/components/Mascot";
import { ldJson, pageMeta, PERSON } from "@/lib/seo";

export const metadata = pageMeta(
  "/about",
  "About Chirp and founder Lisa Davis",
  "Why Lisa Davis and NewPath Innovations built Chirp, a DBT skills app, and the four DBT skill areas at its heart: mindfulness, distress tolerance, emotion regulation and relationships.",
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

          <div className="mt-6 space-y-4 text-[1.08rem] leading-relaxed">
            <p>Hi, I&apos;m Lisa Davis.</p>
            <p>
              I&apos;ve spent my career building technology for one reason: to help people feel better and live fuller lives. I run NewPath Innovations, a digital therapeutics company that creates apps for mental and behavioral health. Of everything we&apos;ve made, Chirp is the one closest to my heart.
            </p>
            <p>
              Here&apos;s what I kept seeing. The hardest moments in life rarely happen in a therapist&apos;s office. They happen at 2 a.m. when your thoughts won&apos;t stop. They happen in the hallway after a friend says something that cuts deep, or in the car right after a fight with someone you love. Those are the moments when the skills that could help feel furthest away.
            </p>
            <p>
              DBT gives people real, practical skills for those moments. I&apos;ve watched those skills change lives. But knowing a skill and reaching for it when your heart is pounding are two very different things. I wanted to close that gap. I wanted something that shows up for you right when you need it, listens without judging, and gently walks you through what to do next.
            </p>
            <p className="font-display text-[1.35rem] font-extrabold leading-snug text-ink">
              So in 2016, we started building Chirp. We&apos;ve never stopped.
            </p>
            <p>
              Early on, Dr. Marsha Linehan, who created DBT, saw our first prototypes and encouraged us to keep going. I&apos;ll never forget that. It reminded me why the work mattered and how much care it deserved.
            </p>
            <p>
              Since then, a large team of designers, developers and mental health specialists has poured love and passion into Chirp, testing, listening, rebuilding and refining it again and again. We understand DBT deeply and we honor it. Our job has been to carry it into today&apos;s world, so it fits the way people actually live, talk and ask for help now.
            </p>
            <p>
              Chirp is here for you in whatever way you need. If you&apos;re in therapy, it helps you practice between sessions so the skills really stick. If you&apos;re on your own, it&apos;s a patient guide that lets you learn at your own pace. And in the tough moments, it meets you where you are with the skill you need right then.
            </p>
            <p>
              If you take one thing from me, let it be this: struggling doesn&apos;t mean you&apos;re broken. It means you&apos;re human. Skills can be learned. Feelings can be survived. Small steps, taken again and again, can change a life. I&apos;ve believed that my whole career, and I believe it about you.
            </p>
            <p>Thank you for letting Chirp be part of your journey.</p>
          </div>

          <footer className="mt-8 flex items-center gap-3 border-t border-white/70 pt-6">
            <img src="/photos/lisa-davis-sm.webp" alt="" width={48} height={48} className="h-12 w-12 rounded-full object-cover" />
            <div>
              <p className="font-display text-2xl font-extrabold italic leading-none">Lisa Davis</p>
              <p className="mt-1 text-sm text-soft">NewPath Innovations, the team behind Chirp</p>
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
