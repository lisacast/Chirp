"use client";

import { useEffect, useRef, useState } from "react";
import Shell from "@/components/Shell";
import Flashcard from "@/components/Flashcard";
import Mascot from "@/components/Mascot";
import RolePlayPicker from "@/components/RolePlayPicker";
import CrisisCard from "@/components/CrisisCard";
import { ArrowRightIcon, SendIcon } from "@/components/Icons";
import { getSkill, getModule, SKILLS } from "@/data/skills";
import { checkMessage, crisisTopics, maxRisk, type CrisisTopic } from "@/lib/crisis";
import { loadProfile, logToday, todaysMood } from "@/lib/profile";
import { isOn } from "@/lib/features";
import TalkSwitch, { TalkStart, getTalk, syncTalkDefault, useTalk } from "@/components/TalkSwitch";
import { skillLabel, type Talk } from "@/lib/talk";
import type { ChatMessage, ChatResponse } from "@/lib/types";

const STORE = "playchirp.chat.v1";
const MAX_INPUT = 512;

function greeting(): ChatMessage {
  const p = loadProfile();
  const mood = todaysMood(p);
  const hi = p.nickname ? `Hi ${p.nickname}! ` : "Hi there! ";
  return {
    role: "assistant",
    content: mood
      ? `${hi}I'm Chirp. I see you're feeling ${mood} today. Want to tell me a little about what's going on?`
      : `${hi}I'm Chirp, your skills buddy. How are you feeling today?`,
    quickReplies: mood
      ? undefined
      : ["Pretty good", "Stressed out", "Not great"],
  };
}

export default function ChatPage() {
  const [messages, setMessages] = useState<ChatMessage[]>([]);
  const [input, setInput] = useState("");
  const [busy, setBusy] = useState(false);
  const [openSkill, setOpenSkill] = useState<{
    id: string;
    list: string[];
  } | null>(null);
  const endRef = useRef<HTMLDivElement>(null);
  const [picker, setPicker] = useState(false);
  const [roleplay, setRoleplay] = useState(true);
  const inputRef = useRef<HTMLInputElement>(null);
  const pendingQ = useRef<string | null>(null);
  const [talk] = useTalk();

  useEffect(() => {
    let q = new URLSearchParams(location.search).get("q");
    try {
      const pre = sessionStorage.getItem("playchirp.prefill");
      if (pre) {
        q = pre;
        sessionStorage.removeItem("playchirp.prefill");
      }
    } catch {}
    if (new URLSearchParams(location.search).get("mode") === "practice") {
      setPicker(true);
      history.replaceState(null, "", "/chat/");
    }
    setRoleplay(isOn(loadProfile(), "roleplay"));
    syncTalkDefault();
    if (q) {
      pendingQ.current = q.slice(0, MAX_INPUT);
      history.replaceState(null, "", "/chat/");
    }
    try {
      const saved = sessionStorage.getItem(STORE);
      if (saved) {
        setMessages(JSON.parse(saved));
        return;
      }
    } catch {}
    setMessages([greeting()]);
  }, []);

  useEffect(() => {
    try {
      if (messages.length)
        sessionStorage.setItem(STORE, JSON.stringify(messages));
    } catch {}
    endRef.current?.scrollIntoView({ behavior: "smooth", block: "end" });
    if (messages.length && pendingQ.current && !busy) {
      const q = pendingQ.current;
      pendingQ.current = null;
      send(q);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [messages, busy]);

  async function send(text: string) {
    const content = text.trim().slice(0, MAX_INPUT);
    if (!content || busy) return;
    const localRisk = checkMessage(content);
    // Topics from everything the person has said in this chat, so the right help lines show.
    const topics = [...new Set([...messages.filter((m) => m.role === "user").map((m) => m.content), content].flatMap(crisisTopics))] as CrisisTopic[];
    const userMsg: ChatMessage = { role: "user", content, risk: localRisk };
    const next = [...messages, userMsg];
    setMessages(next);
    setInput("");
    setBusy(true);
    logToday("chat");

    try {
      const res = await fetch("/api/chat.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          messages: next.map(({ role, content }) => ({ role, content })),
          mood: todaysMood(loadProfile()),
          talk: getTalk(),
        }),
      });
      if (res.status === 401 && localRisk !== "urgent") {
        location.href = "/login/?renew=1";
        return;
      }
      const data = (await res.json()) as ChatResponse;
      if (!res.ok || !data.reply) throw new Error("bad response");
      setMessages((m) => [
        ...m,
        {
          role: "assistant",
          content: data.reply,
          skillIds: data.skillIds,
          quickReplies: data.quickReplies,
          risk: maxRisk(localRisk, data.risk),
          topics,
        },
      ]);
    } catch {
      setMessages((m) => [
        ...m,
        {
          role: "assistant",
          content:
            localRisk === "urgent"
              ? "I'm really glad you told me. You deserve support from a real person right now. Please reach out to one of the people below."
              : "Oops, I couldn't connect just now. Please try again in a moment.",
          risk: localRisk,
          topics,
        },
      ]);
    } finally {
      setBusy(false);
    }
  }

  function closeCard() {
    setOpenSkill(null);
    setMessages((m) => [
      ...m,
      {
        role: "assistant",
        content: "Hey, great job. What would you like to practice next?",
      },
    ]);
  }

  function nextCard() {
    if (!openSkill) return;
    const { id, list } = openSkill;
    const i = list.indexOf(id);
    if (i >= 0 && i < list.length - 1) {
      setOpenSkill({ id: list[i + 1], list });
      return;
    }
    // Past the suggested cards: continue through the same module.
    const skill = getSkill(id)!;
    const mod = SKILLS.filter((s) => s.module === skill.module);
    const j = mod.findIndex((s) => s.id === id);
    setOpenSkill({ id: mod[(j + 1) % mod.length].id, list });
  }

  // Switching how Chirp talks mid-chat: say so, and the next reply follows the new style.
  function talkChanged(t: Talk) {
    if (!messages.some((m) => m.role === "user")) return;
    setMessages((m) => [
      ...m,
      {
        role: "assistant",
        content: t === "dbt" ? "Got it! From now on I'll use DBT terms and skill names, so you can learn them as we go." : "Got it! From now on I'll keep it in everyday words, no therapy terms.",
      },
    ]);
  }

  function clearChat() {
    try {
      sessionStorage.removeItem(STORE);
    } catch {}
    setMessages([greeting()]);
  }

  const last = messages[messages.length - 1];
  const card = openSkill ? getSkill(openSkill.id) : undefined;
  const fresh = !messages.some((m) => m.role === "user");
  const urgentSeen = messages.some((m) => m.risk === "urgent");
  const suggested = [...new Set(messages.flatMap((m) => m.skillIds ?? []))].slice(-4).reverse();

  const ideas = ["Explain that more simply", "Give me an example", "Which skill fits this?", "Let's practice it together"];

  const aside = (
    <>
      <section className="card p-5" data-help="chat-help" aria-labelledby="chat-help-h">
        <h2 id="chat-help-h" className="flex items-center gap-2 font-extrabold">
          <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-p-lilac text-lg" aria-hidden>
            ✨
          </span>
          Help while you chat
        </h2>
        <p className="mt-3 text-xs font-bold text-soft">Skills Chirp suggested</p>
        {suggested.length === 0 ? (
          <p className="mt-1 text-sm text-soft">Skills Chirp suggests will show up here, ready to open.</p>
        ) : (
          <ul className="mt-2 space-y-2">
            {suggested.map((id) => {
              const s = getSkill(id);
              if (!s) return null;
              return (
                <li key={id}>
                  <button onClick={() => setOpenSkill({ id, list: suggested })} className="flex w-full items-center gap-2 rounded-xl bg-p-lilac px-3 py-2.5 text-left text-sm font-bold hover:ring-2 hover:ring-purple">
                    <span className="h-2.5 w-2.5 shrink-0 rounded-full" style={{ background: getModule(s.module).color }} />
                    <span className="flex-1">{skillLabel(s, talk)}</span>
                    <ArrowRightIcon className="h-4 w-4" />
                  </button>
                </li>
              );
            })}
          </ul>
        )}
        <p className="mt-4 text-xs font-bold text-soft">Things you can ask</p>
        <div className="mt-2 flex flex-wrap gap-2">
          {ideas.map((q) => (
            <button key={q} onClick={() => send(q)} disabled={busy} className="chip h-9 border border-hair bg-white px-3 text-sm hover:bg-page">
              {q}
            </button>
          ))}
        </div>
      </section>
      <section className="rounded-[20px] border border-[#ffc2d1] bg-p-blush p-5">
        <p className="font-extrabold">Need a real person?</p>
        <p className="mt-1 text-sm text-soft">Chirp is an AI guide, not a therapist. Free help is open any time.</p>
        <a href="tel:988" className="btn btn-dark mt-3 !min-h-10 text-sm">
          Call or text 988
        </a>
        <a href="/help" className="btn btn-secondary mt-2 !min-h-10 text-sm">
          More ways to get help
        </a>
      </section>
    </>
  );

  return (
    <Shell fill aside={aside}>
      <div className="flex items-center gap-3 border-b border-hair pb-3">
        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-p-yellow sm:h-12 sm:w-12">
          <Mascot size={34} />
        </span>
        <div className="min-w-0 flex-1">
          <h1 className="font-display text-xl font-extrabold leading-tight">Chirp</h1>
          <p className="hidden text-xs font-semibold text-soft sm:block">{busy ? "thinking…" : "New chat every visit · nothing is saved"}</p>
        </div>
        {roleplay && (
          <button onClick={() => setPicker(true)} className="chip hidden h-9 border border-hair bg-white px-3.5 text-sm sm:inline-flex">
            🎭 Practice a talk
          </button>
        )}
        <TalkSwitch variant="compact" onChange={talkChanged} />
        <button onClick={clearChat} className="chip h-9 border border-hair bg-white px-3 text-sm">
          Start over
        </button>
      </div>

      {urgentSeen && (
        <div role="alert" className="mt-3 flex flex-wrap items-center gap-2 rounded-[18px] bg-coral-ink px-4 py-3 text-white">
          <p className="flex-1 text-sm font-bold">Help from a real person is open right now, free and 24/7.</p>
          <a href="tel:988" className="chip h-9 bg-white px-3.5 text-sm text-coral-ink">Call 988</a>
          <a href="sms:988" className="chip h-9 bg-white px-3.5 text-sm text-coral-ink">Text 988</a>
          <a href="tel:911" className="chip h-9 bg-white px-3.5 text-sm text-coral-ink">911</a>
        </div>
      )}

      <div className="sr-only" role="status" aria-live="polite" aria-atomic="true">
        {busy ? "Chirp is typing." : last?.role === "assistant" && messages.length > 1 ? `Chirp says: ${last.content}` : ""}
      </div>
      <div className="flex-1 space-y-4 overflow-y-auto py-4" role="log" aria-label="Conversation with Chirp">
        {fresh && (
          <div className="pb-2 pt-2 text-center" data-help="chat-start">
            <span className="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-p-lilac">
              <Mascot size={80} />
            </span>
            <h2 className="mt-3 font-display text-2xl font-extrabold">How would you like to start?</h2>
            <p className="text-sm text-soft">Talk something through, or practice a hard conversation.</p>
            <TalkStart />
            <p className="mx-auto mt-3 flex max-w-md items-start gap-2 rounded-[16px] bg-p-mint px-3.5 py-2.5 text-left text-sm">
              <span aria-hidden>🔒</span>
              <span>
                <b>Every chat starts fresh.</b> We don&apos;t save personal data, so Chirp won&apos;t remember this talk next time. It disappears when you close Chirp or tap Start over.
              </span>
            </p>
            <div className={`mt-4 grid gap-3 text-left ${roleplay ? "sm:grid-cols-2" : ""}`}>
              <button onClick={() => inputRef.current?.focus()} className="flex flex-col rounded-[22px] bg-p-lilac p-4 text-left hover:ring-2 hover:ring-purple">
                <span className="flex items-start justify-between">
                  <span className="text-4xl" aria-hidden>
                    💬
                  </span>
                  <span className="flex h-9 w-9 items-center justify-center rounded-full bg-white">
                    <ArrowRightIcon className="h-5 w-5" />
                  </span>
                </span>
                <span className="mt-2 font-display text-lg font-extrabold">Talk it through</span>
                <span className="text-sm text-soft">Tell Chirp what&apos;s going on. It listens and suggests skills that fit.</span>
                <span className="mt-2 flex flex-wrap gap-1.5">
                  <span className="chip bg-white">Feelings</span>
                  <span className="chip bg-white">Stress</span>
                  <span className="chip bg-white">Ideas</span>
                </span>
              </button>
              {roleplay && (
                <button onClick={() => setPicker(true)} className="flex flex-col rounded-[22px] bg-p-yellow p-4 text-left hover:ring-2 hover:ring-yellow">
                  <span className="flex items-start justify-between">
                    <Mascot size={48} costume="cap" />
                    <span className="flex h-9 w-9 items-center justify-center rounded-full bg-white">
                      <ArrowRightIcon className="h-5 w-5" />
                    </span>
                  </span>
                  <span className="mt-2 font-display text-lg font-extrabold">Practice a conversation</span>
                  <span className="text-sm text-soft">{talk === "dbt" ? "Chirp plays the other person so you can rehearse with DBT skills." : "Chirp plays the other person so you can rehearse what to say."}</span>
                  <span className="mt-2 flex flex-wrap gap-1.5">
                    <span className="chip bg-white">Role-play</span>
                    <span className="chip bg-white">{talk === "dbt" ? "DEAR MAN" : "Asking"}</span>
                    <span className="chip bg-white">Boundaries</span>
                  </span>
                </button>
              )}
            </div>
          </div>
        )}

        {messages.map((m, i) => (
          <div key={i} className="space-y-2">
            {m.role === "assistant" ? (
              <div className="flex items-end gap-2">
                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-p-yellow">
                  <Mascot size={28} />
                </span>
                <div className="max-w-[85%] whitespace-pre-wrap rounded-[20px] rounded-bl-md bg-[#F2F1ED] px-4 py-3"><span className="sr-only">Chirp said: </span>{m.content}</div>
              </div>
            ) : (
              <div className="flex justify-end">
                <div className="max-w-[85%] whitespace-pre-wrap rounded-[20px] rounded-br-md bg-[#FFF1B3] px-4 py-3"><span className="sr-only">You said: </span>{m.content}</div>
              </div>
            )}

            {m.skillIds && m.skillIds.length > 0 && (
              <div className="flex flex-wrap gap-2 pl-11">
                {m.skillIds.map((id) => {
                  const s = getSkill(id);
                  if (!s) return null;
                  return (
                    <button key={id} onClick={() => setOpenSkill({ id, list: m.skillIds! })} className="flex items-center gap-2 rounded-full border border-hair bg-white py-1.5 pl-2 pr-3.5 text-sm font-bold hover:border-purple">
                      <span className="flex h-6 w-6 items-center justify-center rounded-full text-xs text-white" style={{ background: getModule(s.module).color }} aria-hidden>
                        🃏
                      </span>
                      {skillLabel(s, talk)}
                    </button>
                  );
                })}
              </div>
            )}

            {m.risk && m.risk !== "none" && m.role === "assistant" && (
              <div className="pl-11">
                <CrisisCard risk={m.risk} topics={m.topics} compact={m.risk !== "urgent"} />
              </div>
            )}
          </div>
        ))}

        {busy && (
          <div className="flex items-end gap-2" aria-hidden="true">
            <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-p-yellow">
              <Mascot size={28} />
            </span>
            <span className="rounded-[20px] rounded-bl-md bg-[#F2F1ED] px-4 py-3 font-bold tracking-widest text-soft">• • •</span>
          </div>
        )}

        {!busy && last?.role === "assistant" && last.quickReplies && last.quickReplies.length > 0 && (
          <div className="flex flex-wrap justify-end gap-2" role="group" aria-label="Quick replies">
            {last.quickReplies.map((q) => (
              <button key={q} onClick={() => send(q)} className="chip h-10 border border-purple bg-white px-4 text-sm text-purple hover:bg-p-lilac">
                {q}
              </button>
            ))}
          </div>
        )}
        <div ref={endRef} />
      </div>

      <form
        onSubmit={(e) => {
          e.preventDefault();
          send(input);
        }}
        data-help="chat-input"
        className="flex items-center gap-2 rounded-[20px] border border-hair bg-field py-1.5 pl-4 pr-1.5"
      >
        <label htmlFor="chat-input" className="sr-only">
          Message Chirp
        </label>
        <input
          ref={inputRef}
          id="chat-input"
          value={input}
          onChange={(e) => setInput(e.target.value)}
          maxLength={MAX_INPUT}
          placeholder="Tell Chirp anything…"
          autoComplete="off"
          className="min-w-0 flex-1 bg-transparent py-2.5 outline-none placeholder:text-soft"
        />
        <button type="submit" disabled={busy || !input.trim()} aria-label="Send" className="flex h-11 w-11 items-center justify-center rounded-full bg-yellow disabled:opacity-40">
          <SendIcon className="h-5 w-5" />
        </button>
      </form>
      <p className="pb-[max(env(safe-area-inset-bottom),0.5rem)] pt-2 text-center text-xs text-soft">Chirp is an AI guide, not a therapist. In crisis, call or text 988.</p>

      {picker && (
        <RolePlayPicker
          talk={talk}
          onClose={() => setPicker(false)}
          onStart={(prompt) => {
            setPicker(false);
            send(prompt);
          }}
        />
      )}

      {card && (
        <div className="fixed inset-0 z-[60] flex items-center justify-center bg-ink/50 p-4" role="dialog" aria-modal="true" aria-label={card.name} onKeyDown={(e) => e.key === "Escape" && closeCard()}>
          <div className="w-full max-w-md">
            <Flashcard skill={card} onBack={closeCard} onNext={nextCard} talk={talk} />
          </div>
        </div>
      )}
    </Shell>
  );
}
