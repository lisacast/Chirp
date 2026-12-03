// Chirp Pro workspace. Everything lives in memory in this tab only: no localStorage,
// no cookies besides the sign-in cookie. Sign out, New case or closing the tab clears it.
(() => {
  "use strict";
  const $ = (id) => document.getElementById(id);
  const MODES = [
    { id: "recommend", label: "Recommend skills", hint: "Describe a situation your client keeps running into, and I’ll suggest skills to practice." },
    { id: "chain", label: "Walk a chain", hint: "Describe the problem behavior and what happened before it. We’ll map the chain and find where skills fit." },
    { id: "rehearse", label: "Rehearse", hint: "Tell me which skill you want to teach or coach. I’ll play your client so you can practice." },
    { id: "plan", label: "Practice plan", hint: "Name the skills you picked, or say “use my plan”, and I’ll build a realistic week of practice." },
    { id: "explain", label: "Explain it simply", hint: "Name a skill and I’ll give you plain words and an example that fit this person." },
  ];
  const TARGETS = ["Emotional flooding", "Self-harm urges", "Suicidal thoughts", "Anger outbursts", "Conflict at home", "Relationship conflict", "Substance use", "Disordered eating", "Panic and worry", "Avoidance of school or work", "Impulsive spending", "Emptiness or numbness", "Shame and self-criticism", "Sleep problems", "Grief or loss"];

  // Ready-made practice scenarios (fictional, no real people) for trying Chirp Pro or training staff.
  const SCENARIOS = [
    { title: "Flooded after family fights", age: "13 to 17", setting: "Individual therapy", stage: "Learning skills, practicing sometimes", targets: ["Emotional flooding", "Conflict at home"], mode: "recommend", text: "A 15-year-old gets flooded after arguments with a parent, slams doors, then locks themselves in their room and texts friends until 2 AM. They say skills feel fake in the moment. What should they practice this week?" },
    { title: "Urges after a breakup", age: "18 to 25", setting: "Individual therapy", stage: "Knows skills, struggles to use them in the moment", targets: ["Self-harm urges", "Emptiness or numbness"], mode: "recommend", text: "A college student had a breakup two weeks ago. Urges to self-harm spike at night when they look at old photos. They know TIPP and STOP but forget them when urges hit. Help me plan what to practice." },
    { title: "Skipped work after a text", age: "26 to 64", setting: "Individual therapy", stage: "Learning skills, practicing sometimes", targets: ["Avoidance of school or work", "Shame and self-criticism"], mode: "chain", text: "Walk a chain with me: my client got a short text from their manager, spent the evening replaying it, slept badly, and called in sick the next day. They feel ashamed and are worried about their job." },
    { title: "Teen who hates DBT homework", age: "13 to 17", setting: "Skills group", stage: "New to DBT skills", targets: ["Anger outbursts"], mode: "rehearse", text: "Play a 14-year-old in my skills group who rolls their eyes at homework and says breathing exercises are stupid. I want to practice orienting them to Opposite Action." },
    { title: "Asking a parent for something", age: "13 to 17", setting: "Family or multifamily group", stage: "Learning skills, practicing sometimes", targets: ["Conflict at home"], mode: "rehearse", text: "Play my client's parent while I coach my 16-year-old client to use DEAR MAN to ask for a later curfew on weekends." },
    { title: "Drinking to cope after shifts", age: "26 to 64", setting: "Intensive outpatient or partial hospital", stage: "Knows skills, struggles to use them in the moment", targets: ["Substance use", "Sleep problems"], mode: "recommend", text: "A nurse in our IOP drinks most nights after long shifts to come down and sleep. They want to cut back. Which skills fit, and how do we build them into the end of a shift?" },
    { title: "Panic before exams", age: "18 to 25", setting: "School or college counseling", stage: "New to DBT skills", targets: ["Panic and worry"], mode: "explain", text: "Explain paced breathing and Cope Ahead to a first-year student who panics before exams, in words that won't feel babyish." },
    { title: "Grief and pulling away", age: "65 and older", setting: "Individual therapy", stage: "New to DBT skills", targets: ["Grief or loss", "Emptiness or numbness"], mode: "recommend", text: "A recently widowed client in their seventies has stopped seeing friends and says there's no point in plans anymore. Which skills could gently help, and how do I introduce them?" },
  ];

  const state = { mode: "recommend", messages: [], plan: [], busy: false, skills: [], modules: [], byId: {} };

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
  function toast(msg) {
    const t = $("toast");
    t.textContent = msg;
    t.hidden = false;
    clearTimeout(toast.t);
    toast.t = setTimeout(() => (t.hidden = true), 2600);
  }
  // Rough check for identifying details, before anything is sent.
  const PHI = [/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i, /\(?\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{4}/, /\b\d{3}-\d{2}-\d{4}\b/, /\b\d{1,2}[\/.-]\d{1,2}[\/.-](19|20)?\d{2}\b/, /\bname is\s+[A-Z][a-z]+/, /\b(DOB|date of birth|born on)\b/i, /\b\d{1,5}\s+\w+\s+(street|st|avenue|ave|road|rd|drive|dr|lane|ln)\b/i];
  const looksIdentifying = (s) => PHI.some((r) => r.test(s));

  // ---------- tabs
  function setTab(tab) {
    document.body.dataset.tab = tab;
    document.querySelectorAll(".tabs [role=tab]").forEach((b) => b.setAttribute("aria-selected", String(b.dataset.tab === tab)));
    $("pane-library").hidden = tab !== "library";
    if (tab === "consult") $("msg").focus({ preventScroll: true });
  }
  document.querySelectorAll(".tabs [role=tab]").forEach((b) => b.addEventListener("click", () => setTab(b.dataset.tab)));

  // ---------- client sketch
  function chips(el, items, name) {
    el.innerHTML = items.map((t) => `<label class="chip"><input type="checkbox" name="${name}" value="${esc(t)}"><span>${esc(t)}</span></label>`).join("");
  }
  chips($("targetChips"), TARGETS, "targets");
  function sketch() {
    const f = $("caseForm");
    const pick = (n) => [...f.querySelectorAll(`input[name=${n}]:checked`)].map((i) => i.value);
    return { age: f.age.value, setting: f.setting.value, stage: f.stage.value, targets: pick("targets"), known: pick("known"), notes: f.notes.value };
  }
  $("caseForm").notes.addEventListener("input", (e) => $("phiWarn").hidden = !looksIdentifying(e.target.value) && !looksIdentifying($("msg").value));

  // ---------- modes
  $("modes").innerHTML = MODES.map((m) => `<button type="button" role="radio" data-mode="${m.id}" aria-checked="${m.id === state.mode}">${esc(m.label)}</button>`).join("");
  $("modes").addEventListener("click", (e) => {
    const b = e.target.closest("[data-mode]");
    if (!b) return;
    state.mode = b.dataset.mode;
    $("modes").querySelectorAll("[data-mode]").forEach((x) => x.setAttribute("aria-checked", String(x === b)));
    $("msg").placeholder = MODES.find((m) => m.id === state.mode).hint;
    if (!state.messages.length) renderThread();
    $("msg").focus();
  });

  // ---------- thread
  function skillCard(id, compact) {
    const s = state.byId[id];
    if (!s) return "";
    const mod = state.modules.find((m) => m.id === s.module) || {};
    const inPlan = state.plan.includes(id);
    return `<div class="skill-card${compact ? " compact" : ""}" data-mod="${esc(s.module)}">
      <div class="sc-mod">${esc(mod.name || "")}</div><div class="sc-name">${esc(s.name)}</div><div class="sc-tag">${esc(s.tagline)}</div>
      ${compact ? "" : `<p class="sc-what">${esc(s.what)}</p><ol class="sc-steps">${s.steps.map((x) => `<li>${esc(x)}</li>`).join("")}</ol>`}
      <button type="button" class="sc-add" data-add="${esc(id)}" aria-pressed="${inPlan}">${inPlan ? "In plan ✓" : "Add to plan"}</button></div>`;
  }
  function renderThread() {
    const th = $("thread");
    $("copyNotes").hidden = !state.messages.length;
    if (!state.messages.length) {
      const m = MODES.find((x) => x.id === state.mode);
      th.innerHTML = `<div class="empty"><h2>${esc(m.label)}</h2><p>${esc(m.hint)}</p>
        <p class="small">Filling in <button type="button" class="linkish" data-go="case">who you’re helping</button> first makes suggestions more specific. Use general terms only, with no names.</p>
        <div class="starter">${starters().map((s) => `<button type="button" class="next" data-say="${esc(s)}">${esc(s)}</button>`).join("")}</div></div>
        <div class="scenarios"><h3>Or try a practice scenario</h3><p class="small">Made-up clients for trying Chirp Pro or training staff. Picking one fills in the client sketch for you.</p>
        <div class="scen-grid">${SCENARIOS.map((sc, i) => `<button type="button" class="scen" data-scen="${i}"><span class="scen-mode">${esc(MODES.find((m) => m.id === sc.mode).label)}</span><strong>${esc(sc.title)}</strong><span>${esc(sc.age)} · ${esc(sc.setting)}</span></button>`).join("")}</div></div>`;
      return;
    }
    th.innerHTML = state.messages.map((m, i) => {
      if (m.role === "user") return `<div class="msg me"><div class="bubble">${esc(m.content).replace(/\n/g, "<br>")}</div></div>`;
      const meta = m.meta || {};
      return `<div class="msg ai"><div class="who">${meta.mode === "rehearse" ? "Client (role-play)" : "Chirp Pro"}</div>
        ${meta.risk ? `<div class="risk">Risk mentioned. Follow your risk assessment and safety planning procedures, and consult your team. If danger is imminent, call 911 or 988.</div>` : ""}
        <div class="bubble">${md(m.content)}</div>
        ${meta.coachNote ? `<div class="coach"><strong>Coach note:</strong> ${esc(meta.coachNote)}</div>` : ""}
        ${meta.skillIds && meta.skillIds.length ? `<div class="skill-row">${meta.skillIds.map((id) => skillCard(id, true)).join("")}</div>` : ""}
        ${i === state.messages.length - 1 && meta.nextSteps && meta.nextSteps.length ? `<div class="nexts">${meta.nextSteps.map((s) => `<button type="button" class="next" data-say="${esc(s)}">${esc(s)}</button>`).join("")}</div>` : ""}
      </div>`;
    }).join("") + (state.busy ? `<div class="msg ai"><div class="who">Chirp Pro</div><div class="bubble typing"><span></span><span></span><span></span></div></div>` : "");
    th.lastElementChild?.scrollIntoView({ block: "end", behavior: "smooth" });
  }
  function starters() {
    return {
      recommend: ["My teen client gets flooded after family arguments and shuts down", "Which skills fit someone with strong urges at night?"],
      chain: ["Help me map a chain for a client who skipped work after a hard text", "Start a chain analysis with me"],
      rehearse: ["Play a skeptical 15-year-old while I teach TIPP", "Play my client while I coach DEAR MAN for asking a parent"],
      plan: ["Use my plan and make it a one-week practice schedule"],
      explain: ["Explain Radical Acceptance to a 14-year-old", "How do I explain Check the Facts without it feeling invalidating?"],
    }[state.mode];
  }
  document.addEventListener("click", (e) => {
    const say = e.target.closest("[data-say]");
    if (say) { $("msg").value = say.dataset.say; send(); return; }
    const add = e.target.closest("[data-add]");
    if (add) { togglePlan(add.dataset.add); return; }
    const scen = e.target.closest("[data-scen]");
    if (scen) { loadScenario(SCENARIOS[+scen.dataset.scen]); return; }
    const go = e.target.closest("[data-go]");
    if (go) setTab(go.dataset.go);
  });

  function loadScenario(sc) {
    const f = $("caseForm");
    f.reset();
    f.age.value = sc.age;
    f.setting.value = sc.setting;
    f.stage.value = sc.stage;
    f.querySelectorAll("input[name=targets]").forEach((i) => (i.checked = sc.targets.includes(i.value)));
    f.notes.value = "Practice scenario (fictional): " + sc.title;
    $("modes").querySelector(`[data-mode="${sc.mode}"]`).click();
    $("msg").value = sc.text;
    send();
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
      lines.push((m.role === "user" ? "Me: " : m.meta && m.meta.mode === "rehearse" ? "Client (role-play): " : "Chirp Pro: ") + m.content.replace(/\*\*/g, "").replace(/^#{1,4}\s+/gm, ""));
      if (m.meta && m.meta.coachNote) lines.push("Coach note: " + m.meta.coachNote);
      lines.push("");
    }
    if (state.plan.length) lines.push("Practice plan: " + state.plan.map((id) => state.byId[id]?.name).filter(Boolean).join(", "));
    return lines.join("\n").trim();
  }
  $("copyNotes").addEventListener("click", async () => {
    try { await navigator.clipboard.writeText(notesText()); toast("Consult notes copied. Paste them into your own records."); }
    catch { toast("Your browser blocked copying. Select the text and copy it instead."); }
  });

  // ---------- send
  async function send() {
    const text = $("msg").value.trim();
    if (!text || state.busy) return;
    if (looksIdentifying(text)) { $("phiWarn").hidden = false; $("msg").focus(); return; }
    $("phiWarn").hidden = true;
    let content = text;
    if (state.mode === "plan" && state.plan.length && /plan/i.test(text)) {
      content += `\n\n(Skills in my plan: ${state.plan.map((id) => state.byId[id]?.name).filter(Boolean).join(", ")}${$("planGoal").value.trim() ? `. Practice focus: ${$("planGoal").value.trim()}` : ""})`;
    }
    state.messages.push({ role: "user", content });
    $("msg").value = "";
    state.busy = true;
    $("sendBtn").disabled = true;
    renderThread();
    try {
      const r = await fetch("/pro?do=chat", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "same-origin",
        body: JSON.stringify({ mode: state.mode, sketch: sketch(), messages: state.messages.map(({ role, content }) => ({ role, content })) }),
      });
      if (r.status === 401) { wipeAndLeave(); return; }
      const d = await r.json().catch(() => ({}));
      if (!r.ok || !d.reply) {
        const msg = d.error === "slow" ? "That was a lot of messages in a minute. Please wait a moment and send again." : d.error === "offline" ? "Chirp Pro can’t reach the AI right now. Please try again in a few minutes." : "Something went wrong on our side. Your message is still in the box, so you can send it again.";
        state.messages.pop();
        $("msg").value = text;
        toast(msg);
      } else {
        state.messages.push({ role: "assistant", content: d.reply, meta: { mode: state.mode, skillIds: d.skillIds, coachNote: d.coachNote, nextSteps: d.nextSteps, risk: d.risk } });
        if (d.redacted) toast("We removed something that looked like contact details or a date before sending.");
      }
    } catch {
      state.messages.pop();
      $("msg").value = text;
      toast("You seem to be offline. Your message is still in the box.");
    } finally {
      state.busy = false;
      $("sendBtn").disabled = false;
      renderThread();
    }
  }
  $("composer").addEventListener("submit", (e) => { e.preventDefault(); send(); });
  $("msg").addEventListener("keydown", (e) => { if (e.key === "Enter" && !e.shiftKey && window.matchMedia("(min-width: 760px)").matches) { e.preventDefault(); send(); } });
  $("msg").addEventListener("input", () => { if (!$("phiWarn").hidden && !looksIdentifying($("msg").value)) $("phiWarn").hidden = true; });

  // ---------- plan
  function togglePlan(id) {
    const i = state.plan.indexOf(id);
    if (i >= 0) state.plan.splice(i, 1);
    else { state.plan.push(id); toast(`${state.byId[id]?.name || "Skill"} added to the plan`); }
    renderPlan();
    renderThread();
    renderLibrary();
  }
  function renderPlan() {
    const has = state.plan.length > 0;
    $("planEmpty").hidden = has;
    $("planGoalWrap").hidden = !has;
    $("planActions").hidden = !has;
    $("planCountTab").textContent = state.plan.length;
    $("planList").innerHTML = state.plan.map((id, i) => {
      const s = state.byId[id];
      return `<li><div><strong>${esc(s.name)}</strong><span>${esc(s.tagline)}</span></div>
        <div class="pl-btns">${i > 0 ? `<button type="button" data-up="${i}" aria-label="Move up">↑</button>` : ""}<button type="button" data-add="${esc(id)}" aria-label="Remove ${esc(s.name)}">✕</button></div></li>`;
    }).join("");
  }
  $("planList").addEventListener("click", (e) => {
    const up = e.target.closest("[data-up]");
    if (!up) return;
    const i = +up.dataset.up;
    [state.plan[i - 1], state.plan[i]] = [state.plan[i], state.plan[i - 1]];
    renderPlan();
  });
  function planText() {
    const goal = $("planGoal").value.trim();
    return ["My skills practice plan", goal ? `This week’s focus: ${goal}` : "", "",
      ...state.plan.map((id, i) => { const s = state.byId[id]; return `${i + 1}. ${s.name}: ${s.tagline}\n${s.steps.map((x) => `   - ${x}`).join("\n")}`; }),
      "", "Track it: each day, note which skill you used, when, and how it went (0 to 10)."].filter((x, i, a) => x !== "" || a[i - 1] !== "").join("\n");
  }
  $("copyPlan").addEventListener("click", async () => {
    try { await navigator.clipboard.writeText(planText()); toast("Plan copied. Paste it wherever you keep notes."); }
    catch { toast("Your browser blocked copying. Try Print instead."); }
  });
  $("printPlan").addEventListener("click", () => {
    const goal = $("planGoal").value.trim();
    const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];
    $("printSheet").innerHTML = `<h1>My skills practice plan</h1>${goal ? `<p class="ps-goal"><strong>This week’s focus:</strong> ${esc(goal)}</p>` : ""}
      ${state.plan.map((id) => { const s = state.byId[id]; return `<section><h2>${esc(s.name)}</h2><p class="ps-tag">${esc(s.tagline)}</p><ol>${s.steps.map((x) => `<li>${esc(x)}</li>`).join("")}</ol></section>`; }).join("")}
      <h2>Practice log</h2><table><thead><tr><th>Skill</th>${days.map((d) => `<th>${d}</th>`).join("")}</tr></thead><tbody>${state.plan.map((id) => `<tr><td>${esc(state.byId[id].name)}</td>${days.map(() => "<td></td>").join("")}</tr>`).join("")}</tbody></table>
      <p class="ps-key">In each box, write how much the skill helped, from 0 (not at all) to 10 (a lot). Bring this to your next session.</p>
      <p class="ps-foot">DBT skills developed by Marsha M. Linehan. Practice plan made with Chirp.</p>`;
    window.print();
  });

  // ---------- library
  function renderLibrary() {
    const q = ($("libSearch").value || "").toLowerCase();
    $("libGrid").innerHTML = state.modules.map((m) => {
      const list = state.skills.filter((s) => s.module === m.id && (!q || (s.name + " " + s.tagline + " " + s.what).toLowerCase().includes(q)));
      if (!list.length) return "";
      return `<h3 data-mod="${esc(m.id)}">${esc(m.name)}</h3><div class="lib-cards">${list.map((s) => skillCard(s.id, false)).join("")}</div>`;
    }).join("") || `<p class="hint">No skills match that search. Try a shorter word.</p>`;
  }
  $("libSearch").addEventListener("input", renderLibrary);

  // ---------- clearing
  function wipe() {
    state.messages = [];
    state.plan = [];
    $("caseForm").reset();
    $("msg").value = "";
    $("planGoal").value = "";
    renderThread();
    renderPlan();
    renderLibrary();
  }
  async function wipeAndLeave() {
    wipe();
    try { await fetch("/pro?do=logout", { method: "POST", credentials: "same-origin" }); } catch {}
    location.replace("/pro");
  }
  $("signOut").addEventListener("click", wipeAndLeave);
  $("newCase").addEventListener("click", () => {
    if (state.messages.length && !confirm("Start a new case? This clears the client sketch, the conversation and the plan.")) return;
    wipe();
    toast("Cleared. Ready for a new case.");
  });
  // Sign out automatically after 30 minutes without activity.
  let idle;
  const resetIdle = () => { clearTimeout(idle); idle = setTimeout(wipeAndLeave, 30 * 60 * 1000); };
  ["click", "keydown", "touchstart"].forEach((ev) => document.addEventListener(ev, resetIdle, { passive: true }));
  resetIdle();
  // Don't let the browser restore this page from its back/forward cache after sign out.
  window.addEventListener("pageshow", (e) => { if (e.persisted) location.reload(); });

  // ---------- start
  fetch("/pro?asset=skills", { credentials: "same-origin" }).then((r) => r.json()).then((d) => {
    state.modules = d.modules;
    state.skills = d.skills;
    d.skills.forEach((s) => (state.byId[s.id] = s));
    chips($("knownChips"), d.modules.map((m) => m.name), "known");
    renderLibrary();
    renderThread();
  }).catch(() => toast("Couldn’t load the skills list. Please refresh the page."));
  setTab("consult");
  $("msg").placeholder = MODES[0].hint;
  renderPlan();
  renderThread();
})();
