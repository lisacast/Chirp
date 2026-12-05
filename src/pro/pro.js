// Chirp Pro workspace. Everything lives in memory in this tab only: no localStorage,
// no cookies besides the sign-in cookie. Begin again, Sign out, 30 minutes idle or
// closing the tab clears it.
(() => {
  "use strict";
  const $ = (id) => document.getElementById(id);
  const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

  const MODES = [
    { id: "recommend", emoji: "🧭", label: "Recommend skills", hint: "Describe a situation your client keeps running into. Chirp suggests skills to practice, ranked, with why each one fits." },
    { id: "chain", emoji: "🔗", label: "Walk a chain", hint: "Describe the problem behavior and what happened before it. Chirp maps the chain with you, a link or two at a time." },
    { id: "rehearse", emoji: "🎭", label: "Rehearse", hint: "Name the skill you want to teach or coach. Chirp plays your client so you can practice, with coach notes along the way." },
    { id: "plan", emoji: "🗓️", label: "Practice plan", hint: "Chirp turns the skills in your plan into a realistic week of practice, with cues and a way to track it." },
    { id: "explain", emoji: "💡", label: "Explain it simply", hint: "Name a skill. Chirp writes plain words and an example that fit this person’s age and world." },
  ];
  // Examples copy into the message box. [Bracketed] parts are the bits to change.
  const EXAMPLES = {
    recommend: [
      "My [15-year-old] client gets flooded after [arguments with a parent], then [shuts down and texts friends until 2 AM]. Which skills should they practice this week?",
      "My client has strong [urges to self-harm] at [night], and knows [TIPP] but forgets it in the moment. What should we practice?",
      "Which skills fit someone who [avoids work] after [a hard message from their manager]?",
    ],
    chain: [
      "Walk a chain with me: my client [got a short text from their manager], [replayed it all evening], [slept badly] and [called in sick the next day].",
      "Help me map a chain for a client who [binged after a family dinner]. Start with vulnerabilities.",
    ],
    rehearse: [
      "Play a [skeptical 15-year-old] in my skills group while I teach [TIPP]. Push back like a real teen would.",
      "Play my client’s [parent] while I coach my client to use [DEAR MAN] to ask for [a later weekend curfew].",
    ],
    plan: [
      "Use the skills in my plan and make a one-week practice schedule for [a college student with exams this week].",
      "Turn my plan into [three short practices a day] that fit [a busy parent working night shifts].",
    ],
    explain: [
      "Explain [Radical Acceptance] to a [14-year-old] in words that won’t feel preachy.",
      "How do I explain [Check the Facts] without it feeling invalidating to [a client who feels dismissed]?",
    ],
  };
  const TARGETS = ["Emotional flooding", "Self-harm urges", "Suicidal thoughts", "Anger outbursts", "Conflict at home", "Relationship conflict", "Substance use", "Disordered eating", "Panic and worry", "Avoidance of school or work", "Impulsive spending", "Emptiness or numbness", "Shame and self-criticism", "Sleep problems", "Grief or loss"];

  // Ready-made practice scenarios (fictional, no real people) for trying Chirp Pro or training staff.
  const SCENARIOS = [
    { emoji: "🌊", tint: "t-sky", title: "Flooded after family fights", age: "13 to 17", setting: "Individual therapy", stage: "Learning skills, practicing sometimes", targets: ["Emotional flooding", "Conflict at home"], mode: "recommend", text: "A 15-year-old gets flooded after arguments with a parent, slams doors, then locks themselves in their room and texts friends until 2 AM. They say skills feel fake in the moment. What should they practice this week?" },
    { emoji: "🌙", tint: "t-lav", title: "Urges after a breakup", age: "18 to 25", setting: "Individual therapy", stage: "Knows skills, struggles to use them in the moment", targets: ["Self-harm urges", "Emptiness or numbness"], mode: "recommend", text: "A college student had a breakup two weeks ago. Urges to self-harm spike at night when they look at old photos. They know TIPP and STOP but forget them when urges hit. Help me plan what to practice." },
    { emoji: "📱", tint: "t-sand", title: "Skipped work after a text", age: "26 to 64", setting: "Individual therapy", stage: "Learning skills, practicing sometimes", targets: ["Avoidance of school or work", "Shame and self-criticism"], mode: "chain", text: "Walk a chain with me: my client got a short text from their manager, spent the evening replaying it, slept badly, and called in sick the next day. They feel ashamed and are worried about their job." },
    { emoji: "🙄", tint: "t-mint", title: "Teen who hates DBT homework", age: "13 to 17", setting: "Skills group", stage: "New to DBT skills", targets: ["Anger outbursts"], mode: "rehearse", text: "Play a 14-year-old in my skills group who rolls their eyes at homework and says breathing exercises are stupid. I want to practice orienting them to Opposite Action." },
    { emoji: "🗣️", tint: "t-sage", title: "Asking a parent for something", age: "13 to 17", setting: "Family or multifamily group", stage: "Learning skills, practicing sometimes", targets: ["Conflict at home"], mode: "rehearse", text: "Play my client's parent while I coach my 16-year-old client to use DEAR MAN to ask for a later curfew on weekends." },
    { emoji: "🏥", tint: "t-sky", title: "Drinking to cope after shifts", age: "26 to 64", setting: "Intensive outpatient or partial hospital", stage: "Knows skills, struggles to use them in the moment", targets: ["Substance use", "Sleep problems"], mode: "recommend", text: "A nurse in our IOP drinks most nights after long shifts to come down and sleep. They want to cut back. Which skills fit, and how do we build them into the end of a shift?" },
    { emoji: "📚", tint: "t-sand", title: "Panic before exams", age: "18 to 25", setting: "School or college counseling", stage: "New to DBT skills", targets: ["Panic and worry"], mode: "explain", text: "Explain paced breathing and Cope Ahead to a first-year student who panics before exams, in words that won't feel babyish." },
    { emoji: "🕊️", tint: "t-lav", title: "Grief and pulling away", age: "65 and older", setting: "Individual therapy", stage: "New to DBT skills", targets: ["Grief or loss", "Emptiness or numbness"], mode: "recommend", text: "A recently widowed client in their seventies has stopped seeing friends and says there's no point in plans anymore. Which skills could gently help, and how do I introduce them?" },
  ];

  const state = { talk: "dbt", talkOptions: [], view: "start", mode: "recommend", messages: [], plan: [], busy: false, skills: [], modules: [], orgs: [], byId: {}, modFilter: "" };

  // ---------- helpers
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  function md(text) {
    // Tiny safe markdown: headings, bullets, numbers, bold, italics, paragraphs.
    const lines = esc(text).split(/\n/);
    let html = "", list = null;
    const inline = (s) => s.replace(/\*\*(.+?)\*\*/g, "<strong>$1</strong>").replace(/(^|\W)\*(?!\s)(.+?)\*(?=\W|$)/g, "$1<em>$2</em>");
    const close = () => { if (list) { html += `</${list}>`; list = null; } };
    for (const raw of lines) {
      const l = raw.trim();
      let m;
      if (!l) { close(); continue; }
      if ((m = l.match(/^#{1,4}\s+(.*)/))) { close(); html += `<h4>${inline(m[1])}</h4>`; continue; }
      if ((m = l.match(/^[-•*]\s+(.*)/))) { if (list !== "ul") { close(); html += "<ul>"; list = "ul"; } html += `<li>${inline(m[1])}</li>`; continue; }
      if ((m = l.match(/^\d+[.)]\s+(.*)/))) { if (list !== "ol") { close(); html += "<ol>"; list = "ol"; } html += `<li>${inline(m[1])}</li>`; continue; }
      close();
      html += `<p>${inline(l)}</p>`;
    }
    close();
    return html;
  }
  function toast(msg, ms = 3200) {
    const t = $("toast");
    t.textContent = msg;
    t.hidden = false;
    clearTimeout(toast.t);
    toast.t = setTimeout(() => (t.hidden = true), ms);
  }
  // Owner's rule: no paragraph ends with a lonely one to three words. Glue the last four.
  // Short last lines are handled site-wide by the tidy-text runtime (src/lib/tidyText.ts).
  function glue() {}
  // Rough check for identifying details, before anything is sent.
  const PHI = [/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i, /\(?\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{4}/, /\b\d{3}-\d{2}-\d{4}\b/, /\b\d{1,2}[\/.-]\d{1,2}[\/.-](19|20)?\d{2}\b/, /\bname is\s+[A-Z][a-z]+/, /\b(DOB|date of birth|born on)\b/i, /\b\d{1,5}\s+\w+\s+(street|st|avenue|ave|road|rd|drive|dr|lane|ln)\b/i];
  const looksIdentifying = (s) => PHI.some((r) => r.test(s));
  function checkPhi() {
    const bad = looksIdentifying($("caseForm").notes.value) || looksIdentifying($("msg").value);
    $$("[data-phi]").forEach((el) => (el.hidden = !bad));
    return bad;
  }
  const mod = (id) => state.modules.find((m) => m.id === id) || {};
  const skillName = (id) => state.byId[id]?.name || "";
  // Words for this client: DBT terms (default) or everyday words. Shapes scripts and handouts.
  const clientName = (s) => (state.talk === "everyday" && s.plain) || s.name;
  function renderTalk() {
    $$("[data-talkgroup]").forEach((g) => {
      const full = g.dataset.talkgroup === "full";
      g.innerHTML = state.talkOptions.map((o) => full
        ? `<button type="button" class="talkopt" aria-pressed="${state.talk === o.id}" data-talk="${o.id}"><span class="dot" aria-hidden="true"></span><span><b>${esc(o.label)}</b><small>${esc(o.id === "dbt" ? "Skill names like TIPP and DEAR MAN, so your client learns the language of DBT." : "Plain, friendly wording with no therapy terms.")}</small><em>${esc(o.example)}</em></span></button>`
        : `<button type="button" aria-pressed="${state.talk === o.id}" data-talk="${o.id}" aria-label="Words for this client: ${esc(o.label)}" title="Words for this client: ${esc(o.label)}">${o.id === "dbt" ? "DBT" : "Everyday"}</button>`).join("");
    });
  }
  document.addEventListener("click", (e) => {
    const b = e.target.closest("[data-talk]");
    if (!b || state.talk === b.dataset.talk) return;
    state.talk = b.dataset.talk;
    renderTalk();
    renderAside();
    toast(state.talk === "dbt" ? "Scripts and handouts will use DBT terms." : "Scripts and handouts will use everyday words.");
  });

  // ---------- views
  function go(view) {
    state.view = view;
    document.body.dataset.view = view;
    $$(".view").forEach((v) => v.classList.toggle("on", v.dataset.view === view));
    $$("[data-go]").forEach((b) => {
      if (b.closest(".view")) return;
      if (b.dataset.go === view) b.setAttribute("aria-current", "page");
      else b.removeAttribute("aria-current");
    });
    $("menuSheet").hidden = true;
    $("menuBtn").setAttribute("aria-expanded", "false");
    renderSteps();
    renderAside();
    if (view === "consult") { renderTailored(); renderThread(); }
    if (view === "plan") renderPlan();
    window.scrollTo({ top: 0 });
    $("main").focus?.({ preventScroll: true });
    glue($("main"));
    glue($("aside"));
  }
  function renderSteps() {
    const sk = sketchFilled();
    const items = [
      { v: "client", s: "Client", l: "Client sketch", done: sk },
      { v: "consult", s: "Consult", l: "Consult with Chirp", done: state.messages.length > 0 },
      { v: "plan", s: "Plan", l: "Share a plan", done: state.plan.length > 0 },
    ];
    const html = items.map((x, i) => `<li><button type="button" data-go="${x.v}" class="${x.done ? "done" : ""}"${state.view === x.v ? ' aria-current="step"' : ""}><span class="n">${x.done && state.view !== x.v ? "✓" : i + 1}</span><span class="lbl-short">${x.s}</span><span class="lbl-long">${x.l}</span></button></li>`).join("");
    $$("[data-steps]").forEach((el) => (el.innerHTML = html));
  }

  // ---------- client sketch
  function chips(el, items, name) {
    el.innerHTML = items.map((t) => `<label class="pick"><input type="checkbox" name="${name}" value="${esc(t)}"><span>${esc(t)}</span></label>`).join("");
  }
  chips($("targetChips"), TARGETS, "targets");
  function sketch() {
    const f = $("caseForm");
    const pick = (n) => $$(`input[name=${n}]:checked`, f).map((i) => i.value);
    return { age: f.age.value, setting: f.setting.value, stage: f.stage.value, targets: pick("targets"), known: pick("known"), notes: f.notes.value };
  }
  function sketchFilled() {
    const s = sketch();
    return !!(s.age || s.setting || s.stage || s.targets.length || s.known.length || s.notes.trim());
  }
  $("caseForm").addEventListener("input", () => { checkPhi(); renderSteps(); renderAside(); });
  $("caseForm").addEventListener("change", () => { renderSteps(); renderAside(); });

  function sketchBits() {
    const s = sketch();
    const age = s.age ? `Age ${s.age}` : "";
    return [age, s.setting, s.stage, ...s.targets].filter(Boolean);
  }
  function renderTailored() {
    const bits = sketchBits();
    const el = $("tailored");
    el.classList.toggle("empty", !bits.length);
    el.innerHTML = bits.length
      ? `<b>Tailored to:</b>${bits.slice(0, 6).map((b) => `<span class="chip">${esc(b)}</span>`).join("")}${bits.length > 6 ? `<span class="chip">+${bits.length - 6} more</span>` : ""}<button type="button" data-go="client">Edit</button>`
      : `<span><b>No client sketch yet,</b> so ideas will be general. Adding one takes a minute.</span><button type="button" data-go="client">Add a sketch</button>`;
  }
  function renderAside() {
    const s = sketch();
    const rows = [["Age group", s.age], ["Setting", s.setting], ["DBT stage", s.stage], ["Working on", s.targets.join(", ")], ["Modules taught", s.known.join(", ")], ["Notes", s.notes.trim() ? "Added" : ""], ["Client wording", state.talk === "everyday" ? "Everyday words" : ""]].filter((r) => r[1]);
    $("asideSketch").innerHTML = rows.length ? rows.map(([k, v]) => `<li><b>${esc(k)}</b><span>${esc(v)}</span></li>`).join("") : `<li class="soft">Nothing yet. Chirp gives general ideas until you add a sketch, and reads it with every message.</li>`;
    $("asidePlan").innerHTML = state.plan.length ? state.plan.map((id) => `<li class="chip" data-mod="${esc(state.byId[id].module)}">${esc(skillName(id))}</li>`).join("") : `<li class="small soft">No skills yet. Tap “Add to plan” on any skill.</li>`;
    glue($("aside"));
    $$("[data-plan-count]").forEach((c) => { c.textContent = state.plan.length; c.dataset.n = state.plan.length; });
  }

  // ---------- scenarios
  // Clinician Program: one ping a minute while the tab is visible and used in the last 2 minutes,
  // so Chirp Support can see minutes used. Counts only, never what anyone types.
  if (document.body.dataset.track) {
    let lastUse = Date.now();
    ["pointerdown", "keydown", "scroll"].forEach((ev) => document.addEventListener(ev, () => { lastUse = Date.now(); }, { passive: true }));
    setInterval(() => {
      if (document.visibilityState === "visible" && Date.now() - lastUse < 120000) fetch("/pro?do=ping", { method: "POST", credentials: "same-origin" }).catch(() => {});
    }, 60000);
  }
  // Clinician Program (free year): training scenarios come with a paid plan.
  if (document.body.dataset.program) $("scenGrid").innerHTML = `<p class="note t-sand"><span><b>Training scenarios come with a paid plan.</b> Choose a plan in the box above to unlock eight made-up clients for trying Chirp Pro and training staff.</span></p>`;
  else $("scenGrid").innerHTML = SCENARIOS.map((sc, i) => `<button type="button" class="scen" data-scen="${i}"><span class="tile ${sc.tint}" aria-hidden="true">${sc.emoji}</span><span><strong>${esc(sc.title)}</strong><span class="meta">${esc(sc.age)} · ${esc(sc.setting)}</span><span class="mode">${esc(MODES.find((m) => m.id === sc.mode).label)}</span></span></button>`).join("");
  function loadScenario(sc) {
    const f = $("caseForm");
    f.reset();
    f.age.value = sc.age;
    f.setting.value = sc.setting;
    f.stage.value = sc.stage;
    $$("input[name=targets]", f).forEach((i) => (i.checked = sc.targets.includes(i.value)));
    f.notes.value = "Practice scenario (fictional): " + sc.title;
    setMode(sc.mode);
    go("consult");
    putInBox(sc.text, false);
    toast("Scenario loaded. Steps 1 and 2 are filled in. Read the message, edit it if you like, then press Send.", 5000);
  }

  // ---------- modes
  $("modes").innerHTML = MODES.map((m) => `<button type="button" role="radio" data-mode="${m.id}" aria-checked="${m.id === state.mode}"><span class="e" aria-hidden="true">${m.emoji}</span>${esc(m.label)}</button>`).join("");
  function setMode(id) {
    state.mode = id;
    $$("[data-mode]", $("modes")).forEach((x) => x.setAttribute("aria-checked", String(x.dataset.mode === id)));
    $("modeHint").textContent = MODES.find((m) => m.id === id).hint;
    $("modeHint").hidden = !state.messages.length;
    if (!state.messages.length) renderThread();
  }
  $("modes").addEventListener("click", (e) => {
    const b = e.target.closest("[data-mode]");
    if (!b) return;
    setMode(b.dataset.mode);
    if (state.messages.length) toast(`Switched to ${MODES.find((m) => m.id === state.mode).label}. Your next message uses this mode.`);
  });

  // ---------- message box
  const msg = $("msg");
  function grow() { msg.style.height = "auto"; msg.style.height = Math.min(msg.scrollHeight, 224) + "px"; }
  // CSP blocks inline style attributes but allows setting style from script.
  function putInBox(text, selectFirst = true) {
    const first = text.match(/\[([^\]]+)\]/);
    const start = first ? text.indexOf(first[0]) : -1;
    const clean = text.replace(/\[([^\]]+)\]/g, "$1");
    msg.value = clean;
    grow();
    $("composeHelp").hidden = false;
    $("composer").classList.add("flash");
    setTimeout(() => $("composer").classList.remove("flash"), 1600);
    msg.focus({ preventScroll: true });
    if (selectFirst && first) msg.setSelectionRange(start, start + first[1].length);
    else msg.setSelectionRange(clean.length, clean.length);
    $("composer").scrollIntoView({ block: "nearest", behavior: "smooth" });
    checkPhi();
  }
  msg.addEventListener("input", () => { grow(); checkPhi(); if (!msg.value) $("composeHelp").hidden = true; });
  msg.addEventListener("keydown", (e) => { if (e.key === "Enter" && !e.shiftKey && window.matchMedia("(min-width: 820px)").matches) { e.preventDefault(); send(); } });
  $("composer").addEventListener("submit", (e) => { e.preventDefault(); send(); });

  // ---------- thread
  function pill(id) {
    const s = state.byId[id];
    if (!s) return "";
    const inPlan = state.plan.includes(id);
    return `<span class="spill" data-mod="${esc(s.module)}"><span class="dot" aria-hidden="true"></span><button type="button" class="open" data-skill="${esc(id)}">${esc(s.name)}</button><button type="button" class="add" data-add="${esc(id)}" aria-pressed="${inPlan}" aria-label="${inPlan ? "Remove " + esc(s.name) + " from plan" : "Add " + esc(s.name) + " to plan"}">${inPlan ? "In plan ✓" : "+ Plan"}</button></span>`;
  }
  function renderThread() {
    const th = $("thread");
    $("copyNotes").hidden = !state.messages.length;
    $("modeHint").hidden = !state.messages.length;
    $("cStat").textContent = state.busy ? "Chirp is thinking…" : state.messages.length ? "Step 2 of 3 · this conversation clears when you leave" : "Step 2 of 3 · nothing is saved";
    if (!state.messages.length) {
      const m = MODES.find((x) => x.id === state.mode);
      th.innerHTML = `<div class="empty-state"><span class="av"><img src="/mascot-128.png" alt="" width="72" height="72"></span>
        <h2>${esc(m.emoji)} ${esc(m.label)}</h2><p>${esc(m.hint)}</p>
        <div class="examples"><p class="lbl">Tap an example to copy it into the box. Change the highlighted words to fit your client, then press Send.</p>
        ${EXAMPLES[state.mode].map((x) => `<button type="button" class="ex" data-ex="${esc(x)}"><span class="cp">Copy</span><span>${esc(x).replace(/\[([^\]]+)\]/g, "<mark>$1</mark>")}</span></button>`).join("")}</div></div>`;
      glue(th);
      return;
    }
    th.innerHTML = state.messages.map((m, i) => {
      if (m.role === "user") return `<div class="msg me"><div class="bubble"><span class="sr-only">You said: </span>${esc(m.shown || m.content)}</div></div>`;
      const meta = m.meta || {};
      const last = i === state.messages.length - 1;
      return `<div class="msg-block"><div class="msg ai"><span class="av">${meta.mode === "rehearse" ? "🎭" : '<img src="/mascot-128.png" alt="" width="28" height="28">'}</span>
        <div class="bubble"><p class="who">${meta.mode === "rehearse" ? "Your client (role-play)" : "Chirp Pro"}</p>${md(m.content)}</div></div>
        <div class="under">
        ${meta.risk ? `<div class="risk" role="alert">Risk mentioned. Follow your risk assessment and safety planning procedures and consult your team. If danger is imminent, call <a href="tel:911">911</a> or <a href="tel:988">988</a>.</div>` : ""}
        ${meta.coachNote ? `<div class="coach"><b>Coach note:</b> ${esc(meta.coachNote)}</div>` : ""}
        ${meta.skillIds && meta.skillIds.length ? `<div class="skill-pills">${meta.skillIds.map(pill).join("")}</div>` : ""}
        ${last && meta.nextSteps && meta.nextSteps.length ? `<div class="nexts"><p class="lbl">Ideas for your next message (tap to copy, then edit and send):</p><div class="row">${meta.nextSteps.map((s) => `<button type="button" data-ex="${esc(s)}">${esc(s)}</button>`).join("")}</div></div>` : ""}
        </div></div>`;
    }).join("") + (state.busy ? `<div class="msg ai" aria-hidden="true"><span class="av"><img src="/mascot-128.png" alt="" width="28" height="28"></span><div class="bubble typing">• • •</div></div>` : "");
    glue(th);
    th.lastElementChild?.scrollIntoView({ block: "end", behavior: "smooth" });
    // One short announcement for screen readers (VoiceOver, TalkBack) instead of re-reading the thread.
    const last = state.messages[state.messages.length - 1];
    $("say").textContent = state.busy ? "Chirp is thinking." : last && last.role !== "user" ? (last.meta?.mode === "rehearse" ? "Your client says: " : "Chirp Pro says: ") + String(last.content).replace(/\*\*/g, "") : "";
  }

  // ---------- consult notes (copied to the clinician's clipboard; we never keep them)
  function notesText() {
    const sk = sketch();
    const lines = ["Chirp Pro consult notes", new Date().toLocaleDateString(), ""];
    const about = [sk.age, sk.setting, sk.stage].filter(Boolean).join(", ");
    if (about) lines.push("Client: " + about);
    if (sk.targets.length) lines.push("Working on: " + sk.targets.join(", "));
    lines.push("");
    for (const m of state.messages) {
      lines.push((m.role === "user" ? "Me: " : m.meta && m.meta.mode === "rehearse" ? "Client (role-play): " : "Chirp Pro: ") + (m.shown || m.content).replace(/\*\*/g, "").replace(/^#{1,4}\s+/gm, ""));
      if (m.meta && m.meta.coachNote) lines.push("Coach note: " + m.meta.coachNote);
      lines.push("");
    }
    if (state.plan.length) lines.push("Practice plan: " + state.plan.map(skillName).filter(Boolean).join(", "));
    return lines.join("\n").trim();
  }
  async function copy(text, ok) {
    try { await navigator.clipboard.writeText(text); toast(ok); }
    catch { toast("Your browser blocked copying. Try Print or Email instead."); }
  }
  $("copyNotes").addEventListener("click", () => copy(notesText(), "Consult notes copied. Paste them into your own records."));

  // ---------- send
  const ERRORS = {
    daily_limit: "You’ve reached today’s consult limit for the Clinician Program. It resets tomorrow, or a paid plan on the Start page removes the limit. Your message is still in the box.",
    slow: "That was a lot of messages in a minute. Please wait a moment, then press Send again.",
    offline: "Chirp Pro can’t reach the AI right now. Your message is still in the box. Please try again in a few minutes.",
    auth: "Chirp Pro’s replies are paused for a short while. Your message is still in the box. Please try again later, or email support@playchirp.com if it keeps happening.",
    slow_ai: "Chirp took too long to answer. Your message is still in the box, so you can press Send again, or ask for a shorter answer.",
  };
  async function send() {
    const text = msg.value.trim();
    if (!text || state.busy) return;
    if (checkPhi()) { msg.focus(); return; }
    let content = text;
    if (state.mode === "plan" && state.plan.length) {
      const goal = $("planGoal").value.trim();
      content += `\n\n(Skills in my plan: ${state.plan.map(skillName).filter(Boolean).join(", ")}${goal ? `. Practice focus: ${goal}` : ""})`;
    }
    state.messages.push({ role: "user", content, shown: text });
    msg.value = "";
    grow();
    $("composeHelp").hidden = true;
    state.busy = true;
    $("sendBtn").disabled = true;
    renderThread();
    renderSteps();
    try {
      const r = await fetch("/pro?do=chat", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({ talk: state.talk, mode: state.mode, sketch: sketch(), messages: state.messages.map(({ role, content }) => ({ role, content })) }),
      });
      if (r.status === 401) { wipeAndLeave(); return; }
      const d = await r.json().catch(() => ({}));
      if (!r.ok || !d.reply) {
        state.messages.pop();
        msg.value = text;
        grow();
        toast(ERRORS[d.error] || "Chirp couldn’t answer just now. Your message is still in the box, so you can press Send again.", 6000);
      } else {
        state.messages.push({ role: "assistant", content: d.reply, meta: { mode: state.mode, skillIds: d.skillIds, coachNote: d.coachNote, nextSteps: d.nextSteps, risk: d.risk } });
        if (d.redacted) toast("We removed something that looked like contact details or a date before sending.");
      }
    } catch {
      state.messages.pop();
      msg.value = text;
      grow();
      toast("You seem to be offline. Your message is still in the box.");
    } finally {
      state.busy = false;
      $("sendBtn").disabled = false;
      renderThread();
      renderSteps();
    }
  }

  // ---------- skill pictures (simple SVG diagrams, also used on the handout)
  function wrap(text, max) {
    const words = text.split(/\s+/), out = [];
    let line = "";
    for (const w of words) {
      if ((line + " " + w).trim().length > max && line) { out.push(line); line = w; }
      else line = (line + " " + w).trim();
    }
    if (line) out.push(line);
    return out;
  }
  const svgText = (x, y, lines, size, weight = 600, anchor = "middle") => `<text x="${x}" y="${y}" font-family="Figtree, sans-serif" font-size="${size}" font-weight="${weight}" text-anchor="${anchor}" fill="#14121f">${lines.map((l, i) => `<tspan x="${x}" dy="${i ? size * 1.25 : 0}">${esc(l)}</tspan>`).join("")}</text>`;
  function acronym(s) {
    const m = s.name.match(/\b([A-Z]{3,})\b/);
    if (!m || m[1].length !== s.steps.length) return null;
    return m[1].split("").map((ch, i) => {
      const st = s.steps[i];
      const k = st.indexOf(":");
      const STOPW = /^(a|an|the|with|of|to|and|or|what|is|for|in|on|your|you|it)$/i;
      let label = k > 0 && k < 28 ? st.slice(0, k) : st.split(/[,.;(]/)[0].split(/\s+/).slice(0, 3).join(" ");
      const ws = label.split(" ");
      while (ws.length > 1 && STOPW.test(ws[ws.length - 1])) ws.pop();
      label = ws.join(" ");
      return { ch, label: label.replace(/^[A-Z]\s*[-=–]\s*/, "") };
    });
  }
  function skillViz(s) {
    const color = mod(s.module).color || "#0b7a75";
    if (s.id === "wise-mind") {
      return `<svg viewBox="0 0 600 230" role="img" aria-label="Wise Mind is where Emotion Mind and Reasonable Mind overlap">
        <circle cx="235" cy="115" r="100" fill="${color}" fill-opacity=".16" stroke="${color}" stroke-width="3"/>
        <circle cx="365" cy="115" r="100" fill="${color}" fill-opacity=".16" stroke="${color}" stroke-width="3"/>
        ${svgText(185, 110, ["Emotion", "Mind"], 20, 800)}${svgText(415, 110, ["Reasonable", "Mind"], 20, 800)}
        ${svgText(300, 108, ["Wise", "Mind"], 22, 800)}
        ${svgText(185, 165, ["feelings, urges"], 13)}${svgText(415, 165, ["facts, logic"], 13)}</svg>`;
    }
    const ac = acronym(s);
    if (ac) {
      const per = Math.min(ac.length, 4), rows = Math.ceil(ac.length / per), w = 600 / per, h = 104;
      return `<svg viewBox="0 0 600 ${rows * h}" role="img" aria-label="${esc(s.name)}: ${esc(ac.map((a) => a.ch + " " + a.label).join(", "))}">${ac.map((a, i) => {
        const x = (i % per) * w, y = Math.floor(i / per) * h;
        return `<rect x="${x + 6}" y="${y + 6}" width="${w - 12}" height="${h - 12}" rx="18" fill="#fff" stroke="${color}" stroke-width="2.5"/>
          <text x="${x + w / 2}" y="${y + 52}" font-family="'Baloo 2', sans-serif" font-size="44" font-weight="800" text-anchor="middle" fill="${color}">${esc(a.ch)}</text>
          ${svgText(x + w / 2, y + 76, wrap(a.label, Math.floor(w / 10.5)).slice(0, 2), 17, 700)}`;
      }).join("")}</svg>`;
    }
    // Steps path: numbered circles on a line, short step text underneath.
    const n = s.steps.length, per = Math.min(n, 4), rows = Math.ceil(n / per), w = 600 / per, h = 170;
    let out = `<svg viewBox="0 0 600 ${rows * h}" role="img" aria-label="${esc(s.name)} steps">`;
    for (let r = 0; r < rows; r++) {
      const count = Math.min(per, n - r * per), y = r * h + 36;
      if (count > 1) out += `<line x1="${w / 2}" y1="${y}" x2="${w * (count - 0.5)}" y2="${y}" stroke="${color}" stroke-width="4" stroke-dasharray="2 10" stroke-linecap="round"/>`;
      for (let c = 0; c < count; c++) {
        const i = r * per + c, x = w * (c + 0.5);
        const short = s.steps[i].replace(/\s*\(.*?\)\s*/g, " ").replace(/\.$/, "");
        out += `<circle cx="${x}" cy="${y}" r="26" fill="${color}"/><text x="${x}" y="${y + 9}" font-family="'Baloo 2', sans-serif" font-size="26" font-weight="800" text-anchor="middle" fill="#fff">${i + 1}</text>`;
        out += svgText(x, y + 56, wrap(short, Math.floor(w / 8.2)).slice(0, 5), 13.5, 600);
      }
    }
    return out + "</svg>";
  }

  // ---------- skill detail dialog
  function openSkill(id) {
    const s = state.byId[id];
    if (!s) return;
    const inPlan = state.plan.includes(id);
    const body = $("skillBody");
    body.dataset.mod = s.module;
    body.innerHTML = `<div class="top"><div><p class="kicker">${esc(mod(s.module).name || "")}</p><h2 id="skTitle">${esc(s.name)}</h2><p class="soft">${esc(s.tagline)}</p></div>
      <button type="button" class="round" data-close aria-label="Close">✕</button></div>
      <div class="viz">${skillViz(s)}</div><p>${esc(s.what)}</p><ol>${s.steps.map((x) => `<li>${esc(x)}</li>`).join("")}</ol>
      <div class="acts"><button type="button" class="btn btn-primary btn-sm" data-add="${esc(id)}" aria-pressed="${inPlan}">${inPlan ? "In plan ✓" : "Add to plan"}</button>
      <button type="button" class="btn btn-secondary btn-sm" data-teach="${esc(id)}">Ask how to teach it</button></div>`;
    $("skillModal").hidden = false;
    glue(body);
    body.querySelector("[data-close]").focus();
  }
  const closeSkill = () => ($("skillModal").hidden = true);
  $("skillModal").addEventListener("click", (e) => { if (e.target === $("skillModal") || e.target.closest("[data-close]")) closeSkill(); });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") { closeSkill(); $("menuSheet").hidden = true; } });

  // ---------- plan
  function togglePlan(id) {
    const i = state.plan.indexOf(id);
    if (i >= 0) state.plan.splice(i, 1);
    else { state.plan.push(id); toast(`${skillName(id) || "Skill"} added to your practice plan (step 3).`); }
    renderPlan();
    renderAside();
    renderSteps();
    if (state.view === "consult") renderThread();
    if (state.view === "skills") renderLibrary();
    if (!$("skillModal").hidden) openSkill(id);
  }
  function renderPlan() {
    const has = state.plan.length > 0;
    $("planEmpty").hidden = has;
    $("planMore").hidden = !has;
    $("planList").innerHTML = state.plan.map((id, i) => {
      const s = state.byId[id];
      return `<li data-mod="${esc(s.module)}"><span class="dot">${i + 1}</span><span><strong>${esc(s.name)}</strong><span class="tag">${esc(s.tagline)}</span></span>
        <span class="b">${i > 0 ? `<button type="button" data-up="${i}" aria-label="Move ${esc(s.name)} up">↑</button>` : ""}<button type="button" data-skill="${esc(id)}" aria-label="See ${esc(s.name)}">i</button><button type="button" data-add="${esc(id)}" aria-label="Remove ${esc(s.name)}">✕</button></span></li>`;
    }).join("");
  }
  $("planList").addEventListener("click", (e) => {
    const up = e.target.closest("[data-up]");
    if (!up) return;
    const i = +up.dataset.up;
    [state.plan[i - 1], state.plan[i]] = [state.plan[i], state.plan[i - 1]];
    renderPlan();
    renderAside();
  });
  function planText() {
    const goal = $("planGoal").value.trim();
    const out = ["My skills practice plan", ""];
    if (goal) out.push(`This week’s focus: ${goal}`, "");
    state.plan.forEach((id, i) => {
      const s = state.byId[id];
      out.push(`${i + 1}. ${s.name}: ${s.tagline}`, ...s.steps.map((x) => `   - ${x}`), "   When I’ll use it: ______________________", "");
    });
    out.push("Each day, write which skill you used, when, and how much it helped (0 to 10). Bring this to your next session.", "", "DBT skills developed by Marsha M. Linehan. Plan made with Chirp.");
    return out.join("\n");
  }
  $("copyPlan").addEventListener("click", () => copy(planText(), "Plan copied. Paste it wherever you keep notes."));
  $("emailPlan").addEventListener("click", () => {
    // Opens the clinician's own email app; nothing passes through Chirp.
    const url = "mailto:?subject=" + encodeURIComponent("Your skills practice plan") + "&body=" + encodeURIComponent(planText());
    window.location.href = url;
    toast("Opening your email app with the plan filled in. Add the recipient there.", 4500);
  });
  $("printPlan").addEventListener("click", () => {
    buildHandout();
    window.print();
  });
  function lines(label, h) { return `<p class="ps-q">${esc(label)}</p><div class="ps-box ${h}"></div>`; }
  function buildHandout() {
    const goal = $("planGoal").value.trim();
    const viz = $("optViz").checked, write = $("optWrite").checked, log = $("optLog").checked, review = $("optReview").checked;
    const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];
    const head = (title) => `<div class="ps-head"><img src="/mascot-128.png" alt="" width="40" height="40"><span class="t">${esc(title)}</span><span class="r">Week of ______________</span></div>`;
    let html = `<div class="ps-page">${head("My skills practice plan")}`;
    html += goal ? `<p class="ps-line"><b>This week’s focus:</b> ${esc(goal)}</p>` : `<div class="ps-line"><b>This week’s focus:</b><span class="u"></span></div><div class="ps-line"><span class="u"></span></div>`;
    html += `<div class="ps-line"><b>Why this matters to me:</b><span class="u"></span></div><div class="ps-line"><span class="u"></span></div>`;
    state.plan.forEach((id, i) => {
      const s = state.byId[id];
      html += `<section class="ps-skill" data-mod="${esc(s.module)}"><p class="mod">Skill ${i + 1}${state.talk === "everyday" ? "" : " · " + esc(mod(s.module).name || "")}</p><h2>${esc(clientName(s))}</h2>${clientName(s) !== s.name ? `<p class="dbtname">Skill name: ${esc(s.name)}</p>` : ""}<p class="tag">${esc(s.tagline)}</p>
        ${viz ? `<div class="ps-viz">${skillViz(s)}</div>` : ""}
        <p class="ps-q">Steps (tick each one when you try it)</p><ul class="ps-check">${s.steps.map((x) => `<li>${esc(x)}</li>`).join("")}</ul>
        ${write ? `<div class="ps-two"><div>${lines("When will I use it? (the moment, the place, the urge level)", "h3")}</div><div>${lines("What might get in the way, and what will I do then?", "h3")}</div></div>${lines("How will I remember to use it?", "h2")}` : ""}
      </section>`;
    });
    html += `<p class="ps-foot">If you are in danger or thinking about suicide, call or text 988, or call 911. DBT skills developed by Marsha M. Linehan. Practice plan made with Chirp (playchirp.com).</p></div>`;
    if (log) {
      html += `<div class="ps-page">${head("My 7-day practice log")}
        <p class="ps-line">In each box, circle Y if you used the skill that day, then write how much it helped from 0 (not at all) to 10 (a lot).</p>
        <table class="ps-log"><thead><tr><th>Skill</th>${days.map((d) => `<th>${d}</th>`).join("")}</tr></thead><tbody>
        ${state.plan.map((id) => `<tr><td>${esc(clientName(state.byId[id]))}</td>${days.map(() => `<td><span class="yn">Y / N</span>Helped: ___</td>`).join("")}</tr>`).join("")}
        <tr><td>Strongest feeling today (0 to 10)</td>${days.map(() => "<td></td>").join("")}</tr></tbody></table>
        <p class="ps-q">How much did it help? Use this scale:</p><div class="ps-scale">${Array.from({ length: 11 }, (_, i) => `<span>${i}${i === 0 ? "<br>not at all" : i === 10 ? "<br>a lot" : ""}</span>`).join("")}</div>
        ${lines("Notes: what happened, what I noticed, what I want to remember", "h4")}
        <p class="ps-foot">Bring this log to your next session. Made with Chirp (playchirp.com).</p></div>`;
    }
    if (review) {
      html += `<div class="ps-page">${head("Next session review")}
        ${lines("What worked this week?", "h4")}${lines("What got in the way?", "h4")}${lines("Which skill do I want more help with?", "h3")}${lines("Questions to bring to my next session", "h6")}
        <p class="ps-foot">Made with Chirp (playchirp.com). DBT skills developed by Marsha M. Linehan.</p></div>`;
    }
    $("printSheet").innerHTML = html;
  }

  // ---------- skills library
  function renderLibrary() {
    const q = ($("libSearch").value || "").toLowerCase().trim();
    const list = state.skills.filter((s) => (!state.modFilter || s.module === state.modFilter) && (!q || (s.name + " " + s.tagline + " " + s.what).toLowerCase().includes(q)));
    $("libGrid").innerHTML = list.map((s) => {
      const inPlan = state.plan.includes(s.id);
      return `<article class="sk" data-mod="${esc(s.module)}"><p class="band"><span class="dot" aria-hidden="true"></span>${esc(mod(s.module).name || "")}</p>
        <h3>${esc(s.name)}</h3><p class="tag">${esc(s.tagline)}</p>
        <div class="acts"><button type="button" class="ask" data-skill="${esc(s.id)}">See steps and picture</button><button type="button" class="add" data-add="${esc(s.id)}" aria-pressed="${inPlan}">${inPlan ? "In plan ✓" : "+ Plan"}</button></div></article>`;
    }).join("") || `<p class="soft">No skills match that search. Try a shorter word.</p>`;
  }
  $("libSearch").addEventListener("input", renderLibrary);
  function renderModTabs() {
    $("modTabs").innerHTML = [{ id: "", name: "All skills" }, ...state.modules].map((m) => `<button type="button" data-modf="${m.id}" ${m.id ? `data-mod="${m.id}"` : ""} aria-pressed="${state.modFilter === m.id}">${m.id ? '<span class="dot" aria-hidden="true"></span>' : ""}${esc(m.name)}</button>`).join("");
  }
  $("modTabs").addEventListener("click", (e) => {
    const b = e.target.closest("[data-modf]");
    if (!b) return;
    state.modFilter = b.dataset.modf;
    renderModTabs();
    renderLibrary();
  });

  // ---------- resources
  function renderOrgs() {
    $("orgs").innerHTML = state.orgs.map((o) => {
      const initials = o.name.replace(/^The /, "").split(/\s+/).filter((w) => /^[A-Z0-9]/.test(w)).map((w) => w[0]).join("").slice(0, 3);
      return `<a class="org" href="${esc(o.href)}" target="_blank" rel="noopener noreferrer"><span class="logo">${o.logo ? `<img src="${esc(o.logo)}" alt="" loading="lazy" data-ini="${esc(initials)}">` : esc(initials)}</span><span><b>${esc(o.name)}</b><span>${esc(o.detail)}</span></span></a>`;
    }).join("");
    $$("#orgs img").forEach((img) => img.addEventListener("error", () => { img.parentNode.textContent = img.dataset.ini; }));
  }

  // ---------- one click handler for the whole page
  document.addEventListener("click", (e) => {
    const t = e.target;
    const goB = t.closest("[data-go]");
    if (goB) { go(goB.dataset.go); return; }
    const ex = t.closest("[data-ex]");
    if (ex) { putInBox(ex.dataset.ex); return; }
    const add = t.closest("[data-add]");
    if (add) { togglePlan(add.dataset.add); return; }
    const sk = t.closest("[data-skill]");
    if (sk) { openSkill(sk.dataset.skill); return; }
    const teach = t.closest("[data-teach]");
    if (teach) { closeSkill(); setMode("explain"); go("consult"); putInBox(`Explain ${skillName(teach.dataset.teach)} to my client in words that fit [their age and world], with one example.`); return; }
    const scen = t.closest("[data-scen]");
    if (scen) { loadScenario(SCENARIOS[+scen.dataset.scen]); return; }
    if (t.closest("[data-again]")) { beginAgain(); return; }
    if (t.closest("[data-signout]")) { wipeAndLeave(); return; }
  });
  $("menuBtn").addEventListener("click", () => { $("menuSheet").hidden = false; $("menuBtn").setAttribute("aria-expanded", "true"); });
  $("menuClose").addEventListener("click", () => { $("menuSheet").hidden = true; $("menuBtn").setAttribute("aria-expanded", "false"); });
  $("menuSheet").addEventListener("click", (e) => { if (e.target === $("menuSheet")) $("menuSheet").hidden = true; });

  // ---------- clearing
  function wipe() {
    state.messages = [];
    state.plan = [];
    $("caseForm").reset();
    msg.value = "";
    grow();
    $("planGoal").value = "";
    $("printSheet").innerHTML = "";
    $("composeHelp").hidden = true;
    $$("[data-phi]").forEach((el) => (el.hidden = true));
    setMode("recommend");
    state.talk = state.defaultTalk || "dbt";
    renderTalk();
    renderPlan();
    renderLibrary();
    renderAside();
  }
  function beginAgain() {
    const any = state.messages.length || state.plan.length || sketchFilled();
    if (any && !confirm("Begin again? This clears the client sketch, the conversation and the plan.")) return;
    wipe();
    go("start");
    toast("All cleared. Ready to begin again.");
  }
  async function wipeAndLeave() {
    wipe();
    try { await fetch("/pro?do=logout", { method: "POST", credentials: "same-origin" }); } catch {}
    location.replace("/pro");
  }
  // Sign out automatically after 30 minutes without activity.
  let idle;
  const resetIdle = () => { clearTimeout(idle); idle = setTimeout(wipeAndLeave, 30 * 60 * 1000); };
  ["click", "keydown", "touchstart"].forEach((ev) => document.addEventListener(ev, resetIdle, { passive: true }));
  resetIdle();
  // Don't let the browser restore this page from its back/forward cache after sign out.
  window.addEventListener("pageshow", (e) => { if (e.persisted) location.reload(); });

  // The clinician's Default settings (My clients) pick the starting client wording.
  document.addEventListener("pro:defaults", (e) => {
    const t = e.detail && e.detail.talk;
    state.defaultTalk = t === "everyday" || t === "dbt" ? t : "";
    if (!state.messages.length) { state.talk = state.defaultTalk || "dbt"; renderTalk(); }
  });

  // ---------- start
  fetch("/pro?asset=skills", { credentials: "same-origin" }).then((r) => r.json()).then((d) => {
    state.modules = d.modules;
    state.skills = d.skills;
    state.orgs = d.orgs || [];
    d.skills.forEach((s) => (state.byId[s.id] = s));
    state.talkOptions = (d.talk && d.talk.options) || [];
    renderTalk();
    chips($("knownChips"), d.modules.map((m) => m.name), "known");
    $("skillCount").textContent = `${d.skills.length} DBT skills across ${d.modules.length} modules`;
    renderModTabs();
    renderLibrary();
    renderOrgs();
  }).catch(() => toast("Couldn’t load the skills list. Please refresh the page."));
  setMode("recommend");
  go("start");
})();
