// Chirp Pro+ : the client-facing Chirp app, co-branded for an organization.
// One small single-page app, no libraries. Served only after sign-in by api/plus.php.
// Privacy, same as Chirp: chats live only in this page's memory and are never saved.
// Plan checkmarks and the person's own contacts are kept on this device only (localStorage).
(() => {
  "use strict";
  const BOOT = JSON.parse(document.getElementById("boot").textContent);
  window.chirpPlusBoot = BOOT; // read by track.js (the page body is redrawn below)
  const ORG = BOOT.org;
  const BASE = BOOT.base; // e.g. /plus/wayout
  const CAT = BOOT.skills;
  const MODS = Object.fromEntries(CAT.modules.map((m) => [m.id, m]));
  const SK = Object.fromEntries(CAT.skills.map((s) => [s.id, s]));
  const KEY = "chirpplus:" + ORG.id;
  const $ = (s, r = document) => r.querySelector(s);
  const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
  const NB = " ";

  // ---------------- device storage (plan + my people only) ----------------
  const load = () => { try { return JSON.parse(localStorage.getItem(KEY) || "{}"); } catch { return {}; } };
  // Staff Default settings: word style and starting stage, until the person picks their own.
  const DEF = ORG.defaults || {};
  let S = Object.assign({ phase: ORG.phases[0].id, done: {}, people: {}, name: "", talk: "everyday" }, load());
  if (!S.talkSet) S.talk = DEF.talk || "everyday";
  if (!S.phaseSet && DEF.phase && ORG.phases.some((p) => p.id === DEF.phase)) S.phase = DEF.phase;
  // How Chirp talks: everyday words (default) or DBT terms. Same wording as the main Chirp app.
  const TALK = BOOT.talk || { options: [], plain: {} };
  const skillName = (s) => (S.talk === "everyday" && TALK.plain[s.id]) || s.name;
  const talkSwitch = (full) => full
    ? `<div class="talkopts" role="group" aria-label="How Chirp talks">${TALK.options.map((o) => `<button class="talkopt" aria-pressed="${S.talk === o.id}" data-talk="${o.id}"><span class="dot" aria-hidden="true"></span><span><b>${esc(o.label)}</b><small>${esc(o.desc)}</small><em>${esc(o.example)}</em></span></button>`).join("")}</div>`
    : `<div class="talk" role="group" aria-label="How Chirp talks">${TALK.options.map((o) => `<button aria-pressed="${S.talk === o.id}" aria-label="${esc(o.label + ": " + o.desc)}" data-talk="${o.id}" title="${esc(o.desc)}">${o.id === "dbt" ? "DBT" : "Everyday"}</button>`).join("")}</div>`;
  // First chat: ask how Chirp should talk, until the person picks one.
  const talkStart = () => `<section class="talkstart" aria-labelledby="ts-h"><h3 id="ts-h">How should Chirp talk with you?</h3><div class="talkopts" role="group" aria-labelledby="ts-h">${TALK.options.map((o) => `<button class="talkopt" aria-pressed="${S.talk === o.id}" data-talk="${o.id}"><span class="dot" aria-hidden="true"></span><span><b>${esc(o.label)}</b><small>${esc(o.id === "dbt" ? "Names like TIPP and DEAR MAN." : "Plain talk, no therapy terms.")}</small>${DEF.talk === o.id ? `<em>Suggested by ${esc(ORG.name)}</em>` : ""}</span></button>`).join("")}</div><p class="muted small">Pick one, or just start typing. You can switch any time with the Everyday / DBT button at the top.</p></section>`;
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify(S)); } catch {} };
  const phase = () => ORG.phases.find((p) => p.id === S.phase) || ORG.phases[0];
  const phaseIdx = () => ORG.phases.indexOf(phase());
  const doneKey = (pid, i) => pid + ":" + i;
  const doneCount = (p = phase()) => p.goals.filter((_, i) => S.done[doneKey(p.id, i)]).length;

  // ---------------- icons ----------------
  const P = {
    home: '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/>',
    chat: '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12Z"/>',
    wind: '<path d="M3 8h10a3 3 0 1 0-3-3"/><path d="M3 12h15a3 3 0 1 1-3 3"/><path d="M3 16h6"/>',
    cards: '<rect x="8" y="3" width="12" height="16" rx="2.5"/><path d="M5 6.5v12A2.5 2.5 0 0 0 7.5 21H15"/>',
    flag: '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
    people: '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2c2.8.3 5 2.6 5 5.8"/>',
    life: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="m5.6 5.6 3.6 3.6M18.4 5.6l-3.6 3.6M5.6 18.4l3.6-3.6M18.4 18.4l-3.6-3.6"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/>',
    exit: '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l5-5-5-5M15 12H3"/>',
    menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
    close: '<path d="M6 6l12 12M18 6 6 18"/>',
    send: '<path d="M12 19V5M5 12l7-7 7 7"/>',
    arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    phone: '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
    text: '<path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',
    clipboard: '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12h6M9 16h4"/>',
    heart: '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/>',
    door: '<path d="M5 21V4a1 1 0 0 1 1-1h9l4 2v16"/><path d="M3 21h18M12 12h.01"/>',
    dove: '<path d="M4 14c4 0 6-2 8-6 1 3 3 5 8 5-2 4-6 7-12 7"/><path d="M12 8c0-2 1-4 3-5"/>',
    print: '<path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
    redo: '<path d="M4 12a8 8 0 1 0 2.3-5.7"/><path d="M4 4v5h5"/>',
    check: '<path d="m5 12 5 5 9-10"/>',
  };
  const ic = (n, cls = "i") => `<svg class="${cls}" viewBox="0 0 24 24" aria-hidden="true">${P[n] || ""}</svg>`;
  const bird = (s = 34) => `<img class="mascot" style="--s:${s}px" src="/mascot-${s > 64 ? 256 : 128}.png" alt="">`;
  const orgLogo = (h) => `<img class="orglogo" style="height:${h}px" src="${BASE}?asset=${esc(ORG.logo)}" alt="${esc(ORG.logoAlt || ORG.parent)}">`;
  const powered = '<span class="powered">powered by <img src="/mascot-128.png" alt=""><b>Chirp</b></span>';
  const telHref = (n) => "tel:" + String(n).replace(/[^\d+]/g, "");
  const smsHref = (n) => "sms:" + String(n).replace(/[^\d+]/g, "");

  // ---------------- text helpers ----------------
  // Owner's rule: never leave 1 to 3 words alone on the last line. Glue the last four words.
  // Short last lines are handled site-wide by the tidy-text runtime (src/lib/tidyText.ts).
  function glue() {}
  // Tiny, safe markdown: paragraphs, "- " bullets, **bold**.
  function md(t) {
    const inline = (s) => esc(s).replace(/\*\*(.+?)\*\*/g, "<b>$1</b>");
    const out = []; let list = null;
    for (const raw of String(t).split(/\n/)) {
      const line = raw.trim();
      const m = line.match(/^(?:[-*•]|\d+[.)])\s+(.*)$/);
      if (m) { if (!list) { list = []; } list.push("<li>" + inline(m[1]) + "</li>"); continue; }
      if (list) { out.push("<ul>" + list.join("") + "</ul>"); list = null; }
      if (line) out.push("<p>" + inline(line) + "</p>");
    }
    if (list) out.push("<ul>" + list.join("") + "</ul>");
    return out.join("");
  }
  let toastT;
  function toast(msg) {
    const el = $("#toast"); el.textContent = msg; el.hidden = false;
    clearTimeout(toastT); toastT = setTimeout(() => (el.hidden = true), 3200);
  }

  // ---------------- routes ----------------
  const NAV = [
    { r: "today", label: "Today", icon: "home" },
    { r: "ask", label: "Ask Chirp", icon: "chat", ask: true },
    { r: "plan", label: "My plan", icon: "flag" },
    { r: "tools", label: "Tools", icon: "wind" },
    { r: "skills", label: "Skills", icon: "cards" },
    { r: "people", label: "My people", icon: "people" },
    ...(ORG.why ? [{ r: "why", label: "Why Chirp for recovery", icon: "heart" }] : []),
    { r: "about", label: "About " + ORG.name, icon: "info" },
  ];
  const TABS = ["today", "plan", "ask", "tools"];
  const route = () => (location.hash.replace(/^#\/?/, "") || "today").split("/");

  function shell() {
    const navLink = (n) => `<a href="#${n.r}" data-r="${n.r}" class="${n.ask ? "ask" : ""}"><span class="ic">${ic(n.icon)}</span>${esc(n.label)}</a>`;
    document.body.innerHTML = `
<a href="#main" class="sr">Skip to content</a>
<header class="topbar"><div class="in">
  <div class="l"><a class="help-pill" href="#help">${ic("life")} Help</a></div>
  <a class="cobrand" href="#today" aria-label="${esc(ORG.name)} home">${orgLogo(34)}<span><span class="orgname">${esc(ORG.name)}</span><br>${powered}</span></a>
  <div class="r"><button class="circle-btn" data-act="exit" aria-label="Quick exit" title="Quick exit: leave this site fast">${ic("exit")}</button></div>
</div></header>
<div class="shell">
  <aside class="side" aria-label="Main menu">
    <a class="cobrand" href="#today" aria-label="${esc(ORG.name)} home">${orgLogo(76)}<span class="orgname">${esc(ORG.name)}</span>${powered}</a>
    <a class="card usercard" href="#plan" id="usercard"></a>
    <nav class="nav" aria-label="Main">${NAV.map(navLink).join("")}</nav>
    <div class="bottom nav">
      <a class="help" href="#help" data-r="help"><span class="ic">${ic("life")}</span>Get help now</a>
      <button data-act="exit"><span class="ic">${ic("exit")}</span>Quick exit</button>
    </div>
  </aside>
  <div class="mainwrap"><div class="cols">
    <main id="main" tabindex="-1"></main>
    <aside class="aside" id="aside" aria-label="More help"></aside>
  </div></div>
</div>
<div class="tabspace" aria-hidden="true"></div>
<nav class="tabbar" aria-label="Tabs"><ul>
  ${TABS.map((r) => { const n = NAV.find((x) => x.r === r); return r === "ask"
    ? `<li><a class="tab ask" href="#ask" data-r="ask"><span class="yb">${bird(30)}</span>Ask</a></li>`
    : `<li><a class="tab" href="#${r}" data-r="${r}">${ic(n.icon)}${esc(n.label.replace("My p", "P"))}</a></li>`; }).join("")}
  <li><button class="tab" data-act="menu" aria-haspopup="dialog">${ic("menu")}Menu</button></li>
</ul></nav>
<div id="layer"></div>
<div class="toast" id="toast" role="status" hidden></div>
<div id="printsheet" hidden></div>`;
    document.addEventListener("click", onClick);
  }

  function usercard() {
    const p = phase(), i = phaseIdx(), d = doneCount();
    $("#usercard").innerHTML = `<span class="av">${bird(32)}</span><span style="min-width:0;flex:1"><b>${esc(S.name || "Welcome")}</b><small>Stage ${i + 1} of ${ORG.phases.length}: ${esc(p.name)}</small>
      <span class="row" style="margin-top:6px;gap:6px"><span class="bar" style="flex:1"><span style="width:${(d / p.goals.length) * 100}%"></span></span><small>${d}/${p.goals.length}</small></span></span>`;
  }

  function render() {
    const [r, arg] = route();
    const views = { today: vToday, ask: vAsk, plan: vPlan, tools: vTools, tool: vTool, skills: vSkills, people: vPeople, help: vHelp, about: vAbout, why: vWhy };
    const view = views[r] || vToday;
    document.body.classList.toggle("chatmode", r === "ask");
    document.querySelectorAll("[data-r]").forEach((a) => a.toggleAttribute("aria-current", a.dataset.r === r || (r === "tool" && a.dataset.r === "tools")));
    document.querySelectorAll("[data-r][aria-current]").forEach((a) => a.setAttribute("aria-current", "page"));
    $("#layer").innerHTML = "";
    const m = $("#main"); const aside = $("#aside");
    const out = view(arg) || {};
    m.innerHTML = `<div class="inner${out.wide ? " wide" : ""}">${out.html || ""}</div>`;
    aside.innerHTML = out.aside || defaultAside();
    aside.hidden = r === "ask" && window.innerWidth < 1150;
    usercard();
    out.after && out.after(m);
    glue(m); glue(aside);
    if (r !== "ask") window.scrollTo(0, 0);
    document.title = (out.title ? out.title + " · " : "") + ORG.name + " · powered by Chirp";
  }

  const crisisBar = () => `<div class="crisisbar"><span>In crisis? Call or text <a href="tel:988">988</a>, or call 911 in an emergency.</span> <a class="btn btn-outline btn-sm" href="#help" style="color:var(--coral-ink)">Get help</a></div>`;
  const contactById = (id) => ORG.contacts.find((c) => c.id === id);
  function defaultAside() {
    const fd = contactById("front_desk") || ORG.contacts[0];
    return `<div class="card" style="padding:18px"><div class="row" style="gap:10px">${orgLogo(40)}<div><b style="font-family:var(--disp);font-size:1.1rem">Your program</b><br><small class="muted">${esc(ORG.parent)} · ${esc(ORG.place)}</small></div></div>
      <div class="stack" style="margin-top:12px">${contactRow(fd, true)}</div>
      <a class="btn btn-outline btn-sm full" style="margin-top:12px" href="#people">All my people</a></div>
      <div class="card" style="padding:18px;background:var(--p-blush);border-color:#ffc2d1"><h3 style="font-size:1.15rem">Need a real person?</h3><p class="muted small" style="margin-top:4px">Chirp is an AI skills guide, not a counselor. Free help is open any time.</p>
      <a class="btn btn-dark full" style="margin-top:12px" href="tel:988">Call or text 988</a><a class="btn btn-outline full" style="margin-top:8px" href="#help">More ways to get help</a></div>`;
  }

  // ---------------- contacts ----------------
  function contactRow(c, compact = false) {
    if (!c) return "";
    const acts = `<a class="btn btn-org btn-sm" href="${telHref(c.phone)}">${ic("phone")}<span>Call</span></a>${c.sms ? `<a class="btn btn-outline btn-sm" href="${smsHref(c.phone)}">${ic("text")}<span>Text</span></a>` : ""}`;
    return `<div class="contact"><span class="av">${ic(c.icon || "people")}</span><div class="who"><b>${esc(c.role)}${ORG.demo ? '<span class="sample">sample</span>' : ""}</b>
      <small>${esc(compact ? c.when : c.detail)}</small>${compact ? "" : `<small><b style="display:inline;font-weight:700;color:var(--ink)">${esc(c.phone)}</b> · ${esc(c.when)}</small>`}</div><div class="acts">${acts}</div></div>`;
  }
  function personalRow(pdef) {
    const p = S.people[pdef.id];
    if (p && p.phone) return `<div class="contact"><span class="av">${ic("heart")}</span><div class="who"><b>${esc(pdef.role)}: ${esc(p.name || "")}</b><small>${esc(p.phone)} · saved on this device only</small></div>
      <div class="acts"><a class="btn btn-org btn-sm" href="${telHref(p.phone)}">${ic("phone")}<span>Call</span></a><a class="btn btn-outline btn-sm" href="${smsHref(p.phone)}">${ic("text")}<span>Text</span></a></div></div>`;
    return `<div class="contact"><span class="av">${ic("heart")}</span><div class="who"><b>${esc(pdef.role)}</b><small>${esc(pdef.hint)}. Add their number so Chirp can offer it when you need them.</small></div>
      <div class="acts"><a class="btn btn-outline btn-sm" href="#people">Add</a></div></div>`;
  }

  // ---------------- Today ----------------
  function vToday() {
    const p = phase();
    const hr = new Date().getHours();
    const hello = hr < 5 ? "Up late?" : hr < 12 ? "Good morning" : hr < 18 ? "Good afternoon" : "Good evening";
    const skillsToday = p.skills.map((id) => SK[id]).filter(Boolean);
    const day = Math.floor(Date.now() / 864e5);
    const ts = skillsToday[day % skillsToday.length];
    const date = new Date().toLocaleDateString(undefined, { weekday: "long", month: "long", day: "numeric" });
    const goals = p.goals.slice(0, 3).map((g, i) => goalRow(p, i)).join("");
    const html = `
<section class="hero">
  <p class="date">${esc(date)}</p>
  <h1>${hello}${S.name ? ", " + esc(S.name) : ""}. How can I help today?</h1>
  <span class="bird">${bird(74)}</span>
  <form class="askbox" data-form="todayask"><input name="q" maxlength="500" placeholder="Tell Chirp what's going on" aria-label="Tell Chirp what's going on" autocomplete="off"><button class="sendbtn" aria-label="Send">${ic("send")}</button></form>
  <div class="chips">${ORG.quick.map((q) => `<button class="chip" data-send="${esc(q)}">${esc(q)}</button>`).join("")}</div>
</section>
<div class="helper"><span class="n">1</span><p><b>New here?</b> Type anything in the box above, or tap a button. Chirp listens, suggests a skill, and can connect you with your people at ${esc(ORG.name)}.</p></div>
<div class="stack" style="margin-top:14px">
  <a class="bigcard c-blush" href="#tool/wave"><span class="emo">🌊</span><span><b>Ride out a craving</b><small>A 3-minute guided wave. Most cravings pass if you wait them out.</small></span><span class="go">${ic("arrow")}</span></a>
  <button class="bigcard c-lilac" data-mode="chain"><span class="emo">🔗</span><span><b>Walk a chain</b><small>Trace what led to an urge or a slip, and find where a skill fits.</small></span><span class="go">${ic("arrow")}</span></button>
  <button class="bigcard c-sky" data-mode="talk"><span class="emo">🗣️</span><span><b>Practice a hard talk</b><small>Rehearse a call with family, a boss or staff before the real one.</small></span><span class="go">${ic("arrow")}</span></button>
</div>
<section class="section"><div class="row" style="justify-content:space-between"><h2>This week in my plan</h2><a class="small" style="font-weight:800;color:var(--org-deep)" href="#plan">See all ${p.goals.length}</a></div>
  <p class="sub">Stage ${phaseIdx() + 1}: ${esc(p.name)} at ${esc(p.where)}. Tick a goal when you've done it.</p>
  <ul class="goals">${goals}</ul></section>
${ts ? `<section class="section"><h2>Today's skill</h2><p class="sub">Picked from your plan for this stage of recovery.</p>${skillCard(ts, true)}</section>` : ""}
<section class="section"><h2>My people</h2><p class="sub">One tap to reach someone who can help.</p><div class="stack">
  ${ORG.personal.slice(0, 1).map(personalRow).join("")}${contactRow(contactById("case_manager"), true)}</div></section>
${crisisBar()}`;
    return { html, title: "Today" };
  }
  function goalRow(p, i) {
    const k = doneKey(p.id, i), on = !!S.done[k];
    return `<li class="goal${on ? " done" : ""}"><input type="checkbox" data-goal="${esc(k)}" ${on ? "checked" : ""} aria-label="Done: ${esc(p.goals[i])}"><span class="t">${esc(p.goals[i])}</span>
      <button class="btn btn-outline btn-sm ask" data-fill="${esc("Help me with this goal from my plan: " + p.goals[i])}">Ask Chirp</button></li>`;
  }
  function skillCard(s, big = false) {
    const m = MODS[s.module] || {};
    return `<button class="skill" style="--mc:${m.color}" data-skill="${esc(s.id)}"><span class="mod">${esc(m.name || "")}</span><b>${esc(s.name)}</b><small>${esc(big ? s.what : s.tagline)}</small></button>`;
  }

  // ---------------- My plan ----------------
  function vPlan() {
    const p = phase();
    const html = `
<div class="pagehead"><span class="ph-ic c-org">🧭</span><div><h1>My recovery plan</h1><p>Goals and skills for where you are in ${esc(ORG.name)}.</p></div></div>
<div class="helper"><span class="n">1</span><p><b>Pick where you are now.</b> Your goals and skills change with each stage. Your choice stays on this device only.</p></div>
<div class="path" role="group" aria-label="Stage of recovery">${ORG.phases.map((ph, i) => `<button class="phase" style="--pc:${ph.color}" data-phase="${ph.id}" aria-pressed="${ph.id === p.id}"><span class="num">${i + 1}</span><b>${esc(ph.name)}</b><small>${esc(ph.where)}</small></button>`).join("")}</div>
<section class="section"><h2>${esc(p.name)} goals</h2><p class="sub">${esc(p.short)} Your counselor or case manager may add to these.</p>
  <div class="helper"><span class="n">2</span><p><b>Tick a goal when you've done it.</b> Stuck on one? Tap Ask Chirp and it will help you take the first small step.</p></div>
  <ul class="goals">${p.goals.map((_, i) => goalRow(p, i)).join("")}</ul></section>
<section class="section"><h2>Skills for this stage</h2><p class="sub">Tap a skill to see the steps, then practice it with Chirp.</p>
  <div class="skillgrid">${p.skills.map((id) => SK[id] && skillCard(SK[id])).join("")}</div></section>
<section class="section"><h2>Share or print my plan</h2><p class="sub">Bring it to your next session or group. Nothing is sent unless you send it.</p>
  <div class="helper"><span class="n">3</span><p><b>Print</b> gives you a page with room to write how each day went. <b>Email</b> opens your own email app so you can choose who gets it.</p></div>
  <div class="row wrap"><button class="btn btn-primary" data-act="printplan">${ic("print")}Print my plan</button><button class="btn btn-outline" data-act="emailplan">${ic("mail")}Email my plan</button></div></section>
${crisisBar()}`;
    return { html, title: "My plan" };
  }
  function planText() {
    const p = phase();
    return `My recovery plan (${ORG.name})\nStage ${phaseIdx() + 1}: ${p.name}, ${p.where}\n\nGoals:\n` +
      p.goals.map((g, i) => `${S.done[doneKey(p.id, i)] ? "[x]" : "[ ]"} ${g}`).join("\n") +
      `\n\nSkills I'm practicing:\n` + p.skills.map((id) => SK[id] && `- ${SK[id].name}: ${SK[id].tagline}`).filter(Boolean).join("\n") +
      `\n\nMade with Chirp, the DBT skills app.`;
  }
  function printPlan() {
    const p = phase();
    const days = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];
    const skills = p.skills.slice(0, 4).map((id) => SK[id]).filter(Boolean);
    const sheet = $("#printsheet");
    sheet.innerHTML = `<style>
      @media print { body > *:not(#printsheet) { display: none !important; } #printsheet { display: block !important; } @page { margin: 12mm; } }
      #printsheet { font-family: var(--body); color: #14121f; }
      #printsheet h1 { font-size: 22pt; } #printsheet h2 { font-size: 14pt; margin: 14pt 0 6pt; }
      #printsheet .hd { display: flex; align-items: center; gap: 10pt; border-bottom: 2pt solid ${ORG.accent}; padding-bottom: 8pt; }
      #printsheet .hd img { height: 46pt; } #printsheet .hd .r { margin-left: auto; text-align: right; font-size: 9pt; color: #625f6e; }
      #printsheet table { width: 100%; border-collapse: collapse; } #printsheet td, #printsheet th { border: 1pt solid #bbb; padding: 4pt; font-size: 9.5pt; vertical-align: top; text-align: left; }
      #printsheet th { background: #f3f1ec; } #printsheet td.box { height: 34pt; width: 9%; }
      #printsheet .sk { display: grid; grid-template-columns: 1fr 1fr; gap: 8pt; } #printsheet .sk div { border: 1pt solid #bbb; border-left: 5pt solid var(--c); border-radius: 6pt; padding: 6pt 8pt; font-size: 9.5pt; }
      #printsheet .sk b { font-size: 11pt; } #printsheet ol { margin: 3pt 0 0; padding-left: 14pt; }
      #printsheet .lines div { border-bottom: 1pt solid #bbb; height: 22pt; } #printsheet .fine { font-size: 8pt; color: #625f6e; margin-top: 10pt; }
    </style>
    <div class="hd"><img src="${BASE}?asset=${esc(ORG.logo)}" alt=""><div><h1>My recovery plan</h1><div style="font-size:10pt">Stage ${phaseIdx() + 1}: ${esc(p.name)} · ${esc(p.where)}</div></div><div class="r">${esc(ORG.name)}<br>powered by Chirp</div></div>
    <h2>This week's goals: tick a box each day you worked on it</h2>
    <table><tr><th>Goal</th>${days.map((d) => `<th>${d}</th>`).join("")}</tr>${p.goals.map((g) => `<tr><td>${esc(g)}</td>${days.map(() => '<td class="box"></td>').join("")}</tr>`).join("")}</table>
    <h2>Skills I'm practicing, with the steps</h2>
    <div class="sk">${skills.map((s) => `<div style="--c:${(MODS[s.module] || {}).color}"><b>${esc(s.name)}</b>: ${esc(s.tagline)}<ol>${s.steps.slice(0, 4).map((x) => `<li>${esc(x)}</li>`).join("")}</ol></div>`).join("")}</div>
    <h2>Cravings this week: rate 0 (none) to 10 (strongest) and write the skill you used</h2>
    <table><tr><th style="width:14%">Day</th><th style="width:12%">Craving 0-10</th><th>What was happening</th><th>Skill I used and how it went</th></tr>${days.map((d) => `<tr><td>${d}</td><td class="box"></td><td></td><td></td></tr>`).join("")}</table>
    <h2>Notes and questions for my next session</h2><div class="lines"><div></div><div></div><div></div><div></div></div>
    <p class="fine">In crisis? Call or text 988. SAMHSA Helpline 1-800-662-4357. Emergency 911. DBT skills developed by Marsha M. Linehan. Chirp is a skills app, not medical care.</p>`;
    sheet.hidden = false;
    setTimeout(() => { window.print(); setTimeout(() => (sheet.hidden = true), 500); }, 60);
  }

  // ---------------- Skills ----------------
  let skillFilter = "all";
  function vSkills() {
    const mods = [{ id: "all", name: "All skills" }, { id: "plan", name: "In my plan" }, ...CAT.modules.slice().sort((a, b) => (a.id === "recovery" ? -1 : b.id === "recovery" ? 1 : 0))];
    const list = CAT.skills.filter((s) => skillFilter === "all" || (skillFilter === "plan" ? phase().skills.includes(s.id) : s.module === skillFilter));
    const html = `<div class="pagehead"><span class="ph-ic c-lilac">🃏</span><div><h1>Skills</h1><p>${CAT.skills.length} DBT skills, including ones made for recovery.</p></div></div>
      <div class="helper"><span class="n">1</span><p><b>Tap a skill card</b> to see its steps. Then tap Practice with Chirp to try it on something real in your life.</p></div>
      <div class="filters" role="group" aria-label="Filter skills">${mods.map((m) => `<button class="chip" data-filter="${m.id}" aria-pressed="${skillFilter === m.id}">${esc(m.name)}</button>`).join("")}</div>
      <div class="skillgrid three">${list.map((s) => skillCard(s)).join("")}</div>${crisisBar()}`;
    return { html, title: "Skills", wide: true };
  }
  function openSkill(id) {
    const s = SK[id]; if (!s) return;
    const m = MODS[s.module] || {};
    modal(`<div style="--mc:${m.color}"><p class="kicker" style="color:${m.color}">${esc(S.talk === "everyday" ? "Skill card" : m.name || "")}</p><h2 style="font-size:1.7rem;margin-top:2px">${esc(skillName(s))}</h2>${skillName(s) !== s.name ? `<p class="muted small" style="font-weight:700">Skill name: ${esc(s.name)}</p>` : ""}
      <p style="font-weight:700;margin-top:4px">${esc(s.tagline)}</p><p class="muted" style="margin-top:6px">${esc(s.what)}</p>
      <ol class="steps">${s.steps.map((x) => `<li><span>${esc(x)}</span></li>`).join("")}</ol>
      <div class="row wrap" style="margin-top:16px"><button class="btn btn-primary" data-fill="${esc(S.talk === "everyday" ? "I'd like to try \u201c" + skillName(s) + "\u201d on something going on in my life." : "I'd like to practice " + s.name + " on something going on in my life.")}">Practice with Chirp</button><button class="btn btn-outline" data-practiced="${esc(s.id)}">I practiced this</button><button class="btn btn-outline" data-act="closemodal">Close</button></div></div>`);
  }
  function modal(inner, menu = false) {
    $("#layer").innerHTML = `<div class="sheet-bg ${menu ? "menu" : "modal"}" data-act="closebg"><div class="sheet" role="dialog" aria-modal="true">${inner}</div></div>`;
    glue($("#layer"));
    const f = $("#layer button, #layer a"); f && f.focus();
  }

  // ---------------- My people ----------------
  function vPeople() {
    const html = `<div class="pagehead"><span class="ph-ic c-org">🤝</span><div><h1>My people</h1><p>Staff at ${esc(ORG.name)}, and the people you choose.</p></div></div>
      <div class="helper"><span class="n">1</span><p><b>Add your sponsor and a safe person.</b> When you tell Chirp "I need my sponsor", it shows their number right in the chat.</p></div>
      <section class="section"><h2>People I choose</h2><p class="sub">Saved on this device only. ${esc(ORG.name)} and Chirp never see them.</p>
      <form class="stack" data-form="people">${ORG.personal.map((d) => { const p = S.people[d.id] || {}; return `<div class="card" style="padding:14px"><b>${esc(d.role)}</b><p class="muted small">${esc(d.hint)}.</p>
        <div class="grid2" style="margin-top:8px"><div><label class="lbl small" for="n-${d.id}">Name</label><input class="field" id="n-${d.id}" name="${d.id}-name" value="${esc(p.name || "")}" maxlength="40" autocomplete="off"></div>
        <div><label class="lbl small" for="p-${d.id}">Phone</label><input class="field" id="p-${d.id}" name="${d.id}-phone" value="${esc(p.phone || "")}" maxlength="20" inputmode="tel" autocomplete="off"></div></div></div>`; }).join("")}
        <div class="row wrap"><button class="btn btn-primary">Save my people</button><button type="button" class="btn btn-outline" data-act="clearpeople">Remove from this device</button></div></form></section>
      <section class="section"><h2>${esc(ORG.name)} staff</h2><p class="sub">${ORG.demo ? "Sample numbers for this demo. Each program adds its real contacts at setup." : "Your program's contacts."}</p>
      <div class="stack">${ORG.contacts.map((c) => contactRow(c)).join("")}</div></section>${crisisBar()}`;
    return { html, title: "My people" };
  }

  // ---------------- Help ----------------
  const LINES = [
    { b: "Emergency", s: "Call now if anyone is in danger or may have overdosed.", h: "tel:911", a: "Call 911", badge: "911" },
    { b: "988 Suicide & Crisis Lifeline", s: "Call or text 988, any time. Free and confidential.", h: "tel:988", a: "Call 988", logo: "/logos/988.webp" },
    { b: "988 by text", s: "Text 988 to reach a trained counselor.", h: "sms:988", a: "Text 988", logo: "/logos/988.webp" },
    { b: "SAMHSA National Helpline", s: "Substance use help and treatment referral, 1-800-662-4357, 24/7.", h: "tel:18006624357", a: "Call SAMHSA", logo: "/logos/samhsa.svg" },
    { b: "Crisis Text Line", s: "Text HOME to 741741, any time of day or night.", h: "sms:741741?&body=HOME", a: "Text 741741", logo: "/logos/crisis-text-line.svg" },
    { b: "Poison Control", s: "If someone took too much of something, call 1-800-222-1222.", h: "tel:18002221222", a: "Call", logo: "/partner-logos/poison-control.svg" },
  ];
  const mark = (logo, badge, alt) => logo ? `<span class="mark"><img src="${esc(logo)}" alt="${esc(alt)} logo" loading="lazy"></span>` : `<span class="mark badge">${esc(badge || "")}</span>`;
  const lineRow = (l) => `<div class="line">${mark(l.logo, l.badge, l.b)}<div class="lt"><b>${esc(l.b)}</b><small>${esc(l.s)}</small></div><a class="btn" href="${l.h}">${esc(l.a)}</a></div>`;
  function vHelp() {
    const html = `<div class="pagehead"><span class="ph-ic c-blush">🛟</span><div><h1>Get help now</h1><p>Real people are ready to help, any time, for free.</p></div></div>
      <div class="crisis"><h2>You don't have to go through this alone.</h2><p style="margin:4px 0 12px">Trained counselors are free and open 24/7. If someone may have overdosed, call 911 and use naloxone if you have it.</p>
      <div class="stack">${LINES.map(lineRow).join("")}</div></div>
      <section class="section"><h2>Your program: ${esc(ORG.name)}</h2><p class="sub">${esc(ORG.parent)} staff who know you and your plan.</p>
      <div class="stack">${["front_desk", "counselor", "case_manager", "intake"].map((id) => contactRow(contactById(id))).join("")}${ORG.personal.map(personalRow).join("")}</div></section>
      <section class="section"><h2>Recovery support near you</h2><p class="sub">Meetings and trusted services. Chirp recommends these but is not affiliated with them.</p>
      <div class="stack">${ORG.resources.map((r) => `<div class="contact">${r.logo || r.badge ? mark(r.logo, r.badge, r.name) : `<span class="av">${ic("info")}</span>`}<div class="who"><b>${esc(r.name)}</b><small>${esc(r.detail)}</small></div>${r.href ? `<div class="acts"><a class="btn btn-outline btn-sm" href="${esc(r.href)}" ${r.href.startsWith("http") ? 'target="_blank" rel="noreferrer"' : ""}>${esc(r.action)}</a></div>` : ""}</div>`).join("")}</div></section>
      <p class="muted small" style="margin-top:18px">Chirp is a skills app, not a crisis service or medical care. ${esc(ORG.website.label)} has more about ${esc(ORG.name)}.</p>`;
    return { html, title: "Get help" };
  }

  // ---------------- Why Chirp for recovery (research, per org) ----------------
  function vWhy() {
    const W = ORG.why; if (!W) return vAbout();
    const cite = (ns) => `<sup class="cite">[${ns.map((n) => `<a href="#why" data-ref="${n}">${n}</a>`).join(", ")}]</sup>`;
    const text = (p) => esc(p).replace(/\s?\[(\d+(?:,\s*\d+)*)\]/g, (_, g) => "&#160;" + cite(g.split(/,\s*/)));
    const ph = Object.fromEntries(ORG.phases.map((p, i) => [p.id, { ...p, n: i + 1 }]));
    const html = `<div class="pagehead"><span class="ph-ic c-org">💛</span><div><h1>${esc(W.title)}</h1><p>${esc(W.lead)}</p></div></div>
      <div class="stack why">${W.points.map((pt) => `<div class="card whycard"><h2><span aria-hidden="true">${pt.emo}</span> ${esc(pt.h)}</h2><p>${text(pt.p)}</p><p class="inchirp"><b>In Chirp:</b> ${esc(pt.chirp)}</p></div>`).join("")}</div>
      <section class="section"><h2>${esc(W.stagesTitle)}</h2><div class="stack">${W.stages.map(([id, t]) => ph[id] ? `<div class="contact"><span class="av" style="background:${ph[id].color};color:#fff;font-weight:800">${ph[id].n}</span><div class="who"><b>${esc(ph[id].name)}</b><small>${esc(t)}</small></div></div>` : "").join("")}</div></section>
      <section class="section"><h2>Research</h2><p class="sub">${esc(W.honest)}</p><ol class="refs">${W.refs.map((r, i) => `<li id="ref${i + 1}">${esc(r.t)}${r.u ? ` <a href="${esc(r.u)}" target="_blank" rel="noreferrer">Read it</a>` : ""}</li>`).join("")}</ol></section>
      <p class="muted small" style="margin-top:14px">Chirp is an educational skills app. It is not treatment, medical care or a crisis service, and it works alongside ${esc(ORG.name)}.</p>`;
    return { html, title: W.title, after: (m) => m.addEventListener("click", (e) => { const a = e.target.closest("[data-ref]"); if (!a) return; e.preventDefault(); const li = $("#ref" + a.dataset.ref, m); li.scrollIntoView({ behavior: "smooth", block: "center" }); li.classList.add("flash"); setTimeout(() => li.classList.remove("flash"), 1600); }) };
  }

  // ---------------- About ----------------
  function vAbout() {
    const html = `<div class="pagehead"><span class="ph-ic c-org">${orgLogo(40)}</span><div><h1>About ${esc(ORG.name)}</h1><p>${esc(ORG.parent)} · ${esc(ORG.place)}</p></div></div>
      <p>${esc(ORG.name)} is a recovery-focused initiative of ${esc(ORG.parent)} in ${esc(ORG.place)}. It brings people from treatment on demand all the way to independent living and aftercare for life, through a Recovery System of Care.</p>
      <section class="section"><h2>Your path through the program</h2><p class="sub">Chirp's plan follows the same five stages.</p><div class="stack">
      ${ORG.phases.map((p, i) => `<div class="contact"><span class="av" style="background:${p.color};color:#fff;font-weight:800">${i + 1}</span><div class="who"><b>${esc(p.name)}</b><small>${esc(p.where)}. ${esc(p.short)}</small></div></div>`).join("")}</div></section>
      <section class="section"><h2>About Chirp, the skills guide inside</h2><p class="sub">Your program chose Chirp to give you support between groups and sessions.</p>
      <div class="grid2">
        <div class="card" style="padding:14px"><b>🧠 DBT skills, any hour</b><p class="muted small">Chirp teaches Dialectical Behavior Therapy skills for cravings, stress, emotions and relationships.</p></div>
        <div class="card" style="padding:14px"><b>🔒 Private by design</b><p class="muted small">Chats are never saved. Each chat starts fresh and is gone when you tap Begin again or close the page.</p></div>
        <div class="card" style="padding:14px"><b>🤝 Connected to your people</b><p class="muted small">When you need your sponsor or case manager, Chirp shows their number right in the chat.</p></div>
        <div class="card" style="padding:14px"><b>🩺 Not medical care</b><p class="muted small">Chirp is an AI skills guide, not a counselor, doctor or crisis line. It works alongside your program.</p></div>
      </div></section>
      <p class="muted small" style="margin-top:18px">For ages 13 and up. Made by NewPath Innovations. DBT was developed by Marsha M. Linehan. Learn more at <a href="${esc(ORG.website.href)}" target="_blank" rel="noreferrer">${esc(ORG.website.label)}</a>.</p>
      <section class="section"><h2>How Chirp talks</h2><p class="sub">Pick the words Chirp uses in chat. You can switch any time, here or at the top of the chat.</p>${talkSwitch(true)}</section>
      <div id="sharecard"></div>
      <div class="row wrap" style="margin-top:14px"><button class="btn btn-outline" data-act="cleardevice">Clear everything on this device</button><button class="btn btn-outline" data-act="signout">Sign out</button></div>`;
    return { html, title: "About" };
  }

  // ---------------- Tools ----------------
  const TOOLS = [
    { id: "wave", emo: "🌊", c: "c-blush", name: "Ride the wave", sub: "Surf a craving for 3 minutes", kind: "wave" },
    { id: "breathe", emo: "🫁", c: "c-sky", name: "Slow breathing", sub: "Breathe out longer to calm your body", kind: "breathe" },
    { id: "halt", emo: "✋", c: "c-yellow", name: "HALT check", sub: "Hungry, angry, lonely or tired?", kind: "halt" },
    { id: "stop", emo: "🛑", c: "c-lilac", name: "STOP before you act", sub: "Four steps to pause an urge", kind: "steps", skill: "stop", steps: [["Stop", "Freeze. Don't move toward the urge. Stay right where you are for a moment."], ["Take a step back", "Take one slow breath. Step away from the person, place or thing if you can."], ["Observe", "What's happening in your body, your thoughts and around you? Just notice."], ["Proceed mindfully", "Ask: what action fits my goals and my recovery? Do that one thing."]] },
    { id: "ground", emo: "🖐️", c: "c-mint", name: "5-4-3-2-1 grounding", sub: "Come back to right here, right now", kind: "steps", skill: "observe", steps: [["5 things you can see", "Look around slowly. Name five things you can see, out loud or in your head."], ["4 things you can touch", "Notice four things you can feel: your feet, the chair, your clothes, the air."], ["3 things you can hear", "Listen for three sounds, near and far. Let them come and go."], ["2 things you can smell", "Find two smells, or think of two smells you like."], ["1 thing you can taste", "Notice one taste, or take a sip of water and taste it fully."]] },
    { id: "proscons", emo: "⚖️", c: "c-org", name: "Pros and cons of using", sub: "Think it through before an urge wins", kind: "proscons", skill: "pros-cons" },
  ];
  function vTools() {
    const html = `<div class="pagehead"><span class="ph-ic c-sky">🧰</span><div><h1>Tools</h1><p>Short, hands-on exercises for hard moments.</p></div></div>
      <div class="helper"><span class="n">1</span><p><b>Craving right now?</b> Start with Ride the wave. Too wound up to think? Try Slow breathing first, then the others.</p></div>
      <div class="grid2">${TOOLS.map((t) => `<a class="bigcard ${t.c}" href="#tool/${t.id}"><span class="emo">${t.emo}</span><span><b>${esc(t.name)}</b><small>${esc(t.sub)}</small></span><span class="go">${ic("arrow")}</span></a>`).join("")}</div>${crisisBar()}`;
    return { html, title: "Tools" };
  }
  let timer = null;
  const stopTimer = () => { if (timer) { clearInterval(timer); timer = null; } };
  window.addEventListener("hashchange", stopTimer);
  function vTool(id) {
    const t = TOOLS.find((x) => x.id === id); if (!t) return vTools();
    const head = `<a class="small" href="#tools" style="font-weight:800">← All tools</a><div class="pagehead" style="margin-top:8px"><span class="ph-ic ${t.c}">${t.emo}</span><div><h1>${esc(t.name)}</h1><p>${esc(t.sub)}</p></div></div>`;
    const done = (what) => (window.dispatchEvent(new CustomEvent("chirp:done", { detail: { tool: t.id } })), `<div class="card" style="padding:16px;margin-top:14px;text-align:center"><h2 style="font-size:1.4rem">Nice work. ${what}</h2><p class="muted" style="margin-top:4px">Want to talk about what came up? Chirp can help you plan your next hour.</p>
      <div class="row wrap" style="justify-content:center;margin-top:12px"><button class="btn btn-primary" data-fill="${esc("I just finished the " + t.name + " tool. Can you help me plan my next hour?")}">Talk it through</button><a class="btn btn-outline" href="#tools">Back to tools</a></div></div>`);
    if (t.kind === "steps") {
      let i = 0;
      return { title: t.name, html: head + `<div id="tbox"></div>`, after: (m) => {
        const draw = () => {
          const box = $("#tbox", m);
          if (i >= t.steps.length) { box.innerHTML = done("You paused and took charge."); glue(box); return; }
          const [h, b] = t.steps[i];
          box.innerHTML = `<div class="card" style="padding:20px"><p class="kicker">Step ${i + 1} of ${t.steps.length}</p><h2 style="font-size:1.6rem;margin-top:4px">${esc(h)}</h2><p style="margin-top:8px;font-size:1.08rem">${esc(b)}</p>
            <div class="bar" style="margin-top:16px"><span style="width:${((i + 1) / t.steps.length) * 100}%"></span></div>
            <div class="row" style="margin-top:16px;justify-content:space-between">${i ? '<button class="btn btn-outline" data-step="-1">Back</button>' : "<span></span>"}<button class="btn btn-primary" data-step="1">${i === t.steps.length - 1 ? "Finish" : "Next step"}</button></div></div>`;
          glue(box);
          box.querySelectorAll("[data-step]").forEach((b2) => (b2.onclick = () => { i += +b2.dataset.step; draw(); }));
        };
        draw();
      } };
    }
    if (t.kind === "breathe") {
      return { title: t.name, html: head + `<div class="helper"><span class="n">1</span><p><b>Follow the circle.</b> Breathe in through your nose for 4 as it grows, and out slowly for 6 as it shrinks. Two minutes is enough.</p></div>
        <div class="card" style="padding:20px;text-align:center"><div class="pacer"><span class="ball" id="ball"></span><span class="lab" id="blab">Ready</span></div><p class="timer" id="btime">2:00</p>
        <button class="btn btn-primary" id="bgo">Start breathing</button></div><div id="bdone"></div>`, after: (m) => {
        $("#bgo", m).onclick = (e) => {
          e.target.hidden = true; let left = 120, phaseT = 0; const ball = $("#ball", m), lab = $("#blab", m);
          const tick = () => {
            const inhale = phaseT % 10 < 4; lab.textContent = inhale ? "Breathe in" : "Breathe out";
            ball.style.transitionDuration = (inhale ? 4 : 6) + "s"; ball.style.transform = inhale ? "scale(2.2)" : "scale(1)";
          };
          tick();
          timer = setInterval(() => { left--; phaseT++; if (phaseT % 10 === 0 || phaseT % 10 === 4) tick(); $("#btime", m).textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, "0")}`;
            if (left <= 0) { stopTimer(); lab.textContent = "Done"; $("#bdone", m).innerHTML = done("Your body just got the message to slow down."); glue(m); } }, 1000);
        };
      } };
    }
    if (t.kind === "wave") {
      const prompts = ["Notice where you feel the craving. Your chest, stomach, hands, mouth?", "Breathe slowly. You don't have to fight it or follow it. Just watch.", "Picture the craving as a wave. It's rising. Waves always peak.", "Stay on your board. Notice the urge change shape, even a little.", "It may be cresting now. Keep breathing out long and slow.", "Feel it start to fall. You rode it without acting on it."];
      let before = null;
      return { title: t.name, html: head + `<div class="helper"><span class="n">1</span><p><b>Rate your craving first</b>, from 0 (none) to 10 (strongest ever). Then ride it for 3 minutes and rate it again.</p></div>
        <div class="card" style="padding:18px" id="wbox"><b>How strong is the craving right now?</b><div class="dial" id="dial">${[...Array(11)].map((_, n) => `<button data-n="${n}" aria-pressed="false">${n}</button>`).join("")}</div></div>`, after: (m) => {
        const box = $("#wbox", m);
        const ride = () => {
          box.innerHTML = `<svg class="wave" viewBox="0 0 600 150" preserveAspectRatio="none" aria-hidden="true"><path id="wpath" fill="${ORG.accent}" opacity=".85"/></svg><p class="timer" id="wt">3:00</p><p id="wp" style="text-align:center;font-size:1.1rem;font-weight:600;min-height:3.2em">${esc(prompts[0])}</p>`;
          let left = 180; const path = $("#wpath", box);
          const draw = (tt) => { const k = 1 - left / 180; const amp = 70 * Math.sin(Math.PI * Math.min(1, k * 1.15)) + 8; let d = "M0 150"; for (let x = 0; x <= 600; x += 20) d += ` L${x} ${150 - amp - 10 * Math.sin(x / 45 + tt)}`; path.setAttribute("d", d + " L600 150 Z"); };
          let tt = 0; draw(0);
          timer = setInterval(() => { left--; tt += .6; draw(tt); $("#wt", box).textContent = `${Math.floor(left / 60)}:${String(left % 60).padStart(2, "0")}`; $("#wp", box).textContent = prompts[Math.min(prompts.length - 1, Math.floor((180 - left) / 30))];
            if (left <= 0) { stopTimer(); after(); } }, 1000);
        };
        const after = () => {
          box.innerHTML = `<b>How strong is it now?</b><div class="dial">${[...Array(11)].map((_, n) => `<button data-a="${n}">${n}</button>`).join("")}</div>`;
          box.querySelectorAll("[data-a]").forEach((b) => (b.onclick = () => {
            const a = +b.dataset.a; const diff = before - a;
            box.innerHTML = `<p style="font-size:1.1rem;font-weight:700">Before: ${before} · Now: ${a}</p><p class="muted" style="margin-top:4px">${diff > 0 ? `It dropped by ${diff}. That's the wave passing, and you rode it.` : "It's still strong, and that's okay. Ride another wave, call someone on your list, or talk it through with Chirp."}</p>
              <div class="row wrap" style="margin-top:12px"><button class="btn btn-outline" data-act="again">Ride another wave</button><a class="btn btn-outline" href="#people">Call my people</a></div>`;
            $("[data-act=again]", box).onclick = () => render();
            m.insertAdjacentHTML("beforeend", done(diff > 0 ? "The craving passed." : "You stayed with it.")); glue(m);
          }));
        };
        box.querySelectorAll("[data-n]").forEach((b) => (b.onclick = () => { before = +b.dataset.n; box.querySelectorAll("[data-n]").forEach((x) => x.setAttribute("aria-pressed", x === b)); setTimeout(ride, 250); }));
      } };
    }
    if (t.kind === "halt") {
      const H = [["Hungry", "Eat something small, like fruit, toast or a granola bar, and drink some water."], ["Angry", "Step away and breathe out slowly. Try STOP, or write down what made you angry."], ["Lonely", "Reach out to your sponsor, a peer or the alumni network. Go where people are."], ["Tired", "Rest, even 20 minutes. Low sleep makes cravings and moods stronger."]];
      return { title: t.name, html: head + `<div class="helper"><span class="n">1</span><p><b>Tap each one that's true right now.</b> Cravings hit harder when we're hungry, angry, lonely or tired. Fix what you can first.</p></div>
        <div class="grid2" id="halt">${H.map(([h], i) => `<button class="bigcard card" data-h="${i}" aria-pressed="false"><span class="emo">${["🍞", "😤", "🫂", "😴"][i]}</span><span><b>${h}</b><small>Tap if this is me right now</small></span></button>`).join("")}</div><div id="hout" style="margin-top:12px"></div>`, after: (m) => {
        const on = new Set();
        m.querySelectorAll("[data-h]").forEach((b) => (b.onclick = () => { const i = +b.dataset.h; on.has(i) ? on.delete(i) : on.add(i); b.setAttribute("aria-pressed", on.has(i)); b.style.borderColor = on.has(i) ? "var(--org)" : ""; b.style.background = on.has(i) ? "var(--org-soft)" : "";
          $("#hout", m).innerHTML = on.size ? `<div class="card" style="padding:16px"><b>What to do first</b><ul class="goals" style="margin-top:8px">${[...on].map((k) => `<li class="goal"><span class="t"><b>${H[k][0]}:</b> ${esc(H[k][1])}</span></li>`).join("")}</ul>${done("Taking care of your body is recovery too.")}</div>` : ""; glue(m); }));
      } };
    }
    if (t.kind === "proscons") {
      const Q = [["Pros of using", "What would using give me right now? Be honest."], ["Cons of using", "What would it cost me tomorrow, next week, next year?"], ["Pros of not using", "What do I keep or gain if I ride this out?"], ["Cons of not using", "What's hard about not using right now?"]];
      return { title: t.name, html: head + `<div class="helper"><span class="n">1</span><p><b>Fill in all four boxes</b>, even briefly. What you write stays on this page and is gone when you leave. Then read the cons of using out loud.</p></div>
        <div class="grid2">${Q.map(([h, s], i) => `<div class="card" style="padding:14px"><label class="lbl" for="pc${i}">${h}</label><p class="muted small" style="margin-bottom:6px">${s}</p><textarea class="field" id="pc${i}" rows="4" maxlength="500"></textarea></div>`).join("")}</div>
        <div class="row wrap" style="margin-top:12px"><button class="btn btn-primary" id="pcgo">Talk it through with Chirp</button><button class="btn btn-outline" data-act="printpage">${ic("print")}Print</button></div>`, after: (m) => {
        $("#pcgo", m).onclick = () => { const v = Q.map((q, i) => `${q[0]}: ${($("#pc" + i, m).value || "").trim() || "(blank)"}`).join("\n"); fillAsk("I did pros and cons about using. Help me think it through.\n" + v); };
      } };
    }
  }

  // ---------------- Ask Chirp (chat) ----------------
  // Chat lives only in memory. "Begin again" clears it.
  let chat = [];        // {role, content, extras?}
  let busy = false;
  let pending = "";     // text to drop in the composer when the chat opens
  const MODES = [
    { id: "talk-it", emo: "💬", c: "c-lilac", name: "Talk it through", sub: "Tell Chirp what's going on. It listens and suggests a skill.", text: "Something is on my mind: ", tip: "Finish the sentence in your own words, then tap send." },
    { id: "craving", emo: "🌊", c: "c-blush", name: "Get through a craving", sub: "Chirp helps you ride it out, step by step, right now.", text: "I'm having a craving right now. On a scale of 0 to 10 it's about a ", tip: "Add a number from 0 to 10 and anything else you want to say, then tap send." },
    { id: "chain", emo: "🔗", c: "c-mint", name: "Walk a chain", sub: "Look at what led to an urge or a slip, one link at a time.", text: "I want to understand what led up to this: ", tip: "Say what happened in a few words, like 'I almost used after a call with my brother'. Then tap send." },
    { id: "talk", emo: "🗣️", c: "c-sky", name: "Practice a hard talk", sub: "Chirp plays the other person so you can rehearse.", text: "Can you play my ", tip: "Say who Chirp should play and what you need to say, like 'Can you play my mom? I want to ask to see my kids.' Then tap send." },
  ];
  function vAsk() {
    const html = `
<div class="chathead"><span class="av">${bird(40)}</span><div><b>Chirp</b><small>Here for you · private, nothing saved</small></div>
  <div class="acts">${talkSwitch(false)}<button class="btn btn-outline btn-sm" data-act="begin">${ic("redo")}Begin again</button></div></div>
<h1 class="sr">Ask Chirp</h1><div class="sr" id="say" role="status" aria-live="polite" aria-atomic="true"></div><div class="thread" id="thread" role="log" aria-label="Conversation with Chirp"></div>
<form class="composer" data-form="chat"><div id="tip"></div><div class="box"><textarea id="msg" rows="1" maxlength="500" placeholder="Tell Chirp anything" aria-label="Message to Chirp"></textarea><button class="sendbtn" id="send" aria-label="Send">${ic("send")}</button></div>
<p class="hint">Press Enter to send, Shift + Enter for a new line. Chirp is an AI guide, not a counselor. In crisis, call or text 988.</p></form>`;
    const aside = `<div class="card" style="padding:18px"><h3 style="font-size:1.15rem">How Chirp works</h3><ol class="steps" style="--mc:var(--org)"><li><span>Tell Chirp what's happening, in your own words.</span></li><li><span>Chirp listens, asks one question at a time, and suggests a skill.</span></li><li><span>Tap a skill to see its steps. Ask for your people any time.</span></li><li><span>Use the Everyday / DBT switch at the top to choose plain words or DBT skill names.</span></li></ol>
      <p class="kicker" style="margin-top:14px">Things you can say</p><div class="quicks" style="margin-top:8px">${["I need my sponsor", "Call my case manager", "Explain that more simply", "Let's practice it together"].map((q) => `<button class="chip" data-send="${esc(q)}">${esc(q)}</button>`).join("")}</div></div>` + defaultAside().split('<div class="card" style="padding:18px;background')[0];
    return { html, aside, title: "Ask Chirp", after: (m) => { drawThread(); const ta = $("#msg", m); autoGrow(ta); if (pending) { ta.value = pending; pending = ""; } ta.focus(); ta.setSelectionRange(ta.value.length, ta.value.length); } };
  }
  function drawThread() {
    const th = $("#thread"); if (!th) return;
    if (!chat.length) {
      th.innerHTML = `<div class="start"><div class="bigbird">${bird(88)}</div><h2>How would you like to start?</h2><p class="muted">Pick one to get a starter sentence, change the words to fit you, then send.</p>
        ${S.talkSet ? "" : talkStart()}<div class="modes">${MODES.map((md2) => `<button class="mode ${md2.c}" data-startmode="${md2.id}"><span class="emo">${md2.emo}</span><b>${esc(md2.name)}</b><small>${esc(md2.sub)}</small><span class="go">${ic("arrow")}</span></button>`).join("")}</div>
        <div class="msg bot" style="margin-top:16px;text-align:left"><span class="bav">${bird(28)}</span><div class="bubble"><p>Hi${S.name ? " " + esc(S.name) : ""}, I'm Chirp. I'm here to help with cravings, hard feelings and tough conversations, any hour. What's going on?</p></div></div></div>`;
      glue(th); return;
    }
    th.innerHTML = chat.map((c, i) => c.role === "user"
      ? `<div class="msg me"><div class="bubble"><span class="sr">You said: </span>${esc(c.content)}</div></div>`
      : `<div class="msg bot"><span class="bav">${bird(28)}</span><div class="bubble"><span class="sr">Chirp said: </span>${md(c.content)}</div></div>${extrasHtml(c.extras, i === chat.length - 1)}`).join("")
      + (busy ? `<div class="msg bot" aria-hidden="true"><span class="bav">${bird(28)}</span><span class="typing"><i></i><i></i><i></i></span></div>` : "")
      + (lastError ? `<div class="err" role="alert"><span>${esc(lastError)}</span><button class="btn btn-dark btn-sm" data-act="retry">Try again</button></div>` : "");
    glue(th);
    th.scrollTop = th.scrollHeight;
    // One short announcement for screen readers (VoiceOver, TalkBack) instead of re-reading the thread.
    const say = $("#say"), lastMsg = chat[chat.length - 1];
    if (say) say.textContent = busy ? "Chirp is typing." : lastError ? lastError : lastMsg && lastMsg.role === "assistant" ? "Chirp says: " + lastMsg.content.replace(/\*\*/g, "") : "";
  }
  function extrasHtml(x, last) {
    if (!x) return "";
    let h = "";
    if (x.risk === "urgent") h += `<div class="crisis"><h2 style="font-size:1.1rem">Please reach a real person now</h2><div class="stack" style="margin-top:8px">${LINES.slice(0, 4).map(lineRow).join("")}${contactRow(contactById("front_desk"), true)}</div></div>`;
    if (x.contact) {
      const c = contactById(x.contact), pd = ORG.personal.find((p) => p.id === x.contact);
      if (c || pd) h += `<div class="contactcard"><p class="kicker" style="margin-bottom:6px">Reach out</p>${c ? contactRow(c, true) : personalRow(pd)}</div>`;
    }
    if (x.skillIds && x.skillIds.length) h += `<div class="row">${x.skillIds.map((id) => SK[id] ? `<button class="skillpill" style="--mc:${(MODS[SK[id].module] || {}).color}" data-skill="${id}">🃏 ${esc(skillName(SK[id]))}</button>` : "").join("")}</div>`;
    if (last && x.quick && x.quick.length && !busy) h += `<div class="quicks">${x.quick.map((q) => `<button class="chip" data-send="${esc(q)}">${esc(q)}</button>`).join("")}</div>`;
    return h ? `<div class="extras">${h}</div>` : "";
  }
  let lastError = "";
  function autoGrow(ta) {
    const fit = () => { ta.style.height = "auto"; ta.style.height = Math.min(160, ta.scrollHeight) + "px"; };
    ta.addEventListener("input", fit); fit();
    ta.addEventListener("keydown", (e) => { if (e.key === "Enter" && !e.shiftKey && !e.isComposing) { e.preventDefault(); sendFromBox(); } });
  }
  function fillAsk(text, tip) {
    pending = text; tipText = tip || "Change anything you like, then tap send.";
    if (route()[0] === "ask") { const ta = $("#msg"); ta.value = text; ta.dispatchEvent(new Event("input")); ta.focus(); showTip(); $("#layer").innerHTML = ""; }
    else location.hash = "#ask";
  }
  let tipText = "";
  function showTip() {
    const t = $("#tip"); if (!t) return;
    t.innerHTML = tipText ? `<div class="helper" style="margin:0 0 8px"><span class="n">2</span><p>${esc(tipText)}</p></div>` : "";
    tipText = "";
  }
  function sendFromBox() {
    const ta = $("#msg"); if (!ta) return;
    const v = ta.value.trim();
    if (!v) { toast("Type a message first, then tap send."); ta.focus(); return; }
    ta.value = ""; ta.dispatchEvent(new Event("input")); $("#tip").innerHTML = "";
    send(v);
  }
  function localContact(text) {
    if (/\b(sponsor)\b/i.test(text)) return "sponsor";
    if (/\bcase\s?(worker|manager)\b/i.test(text)) return "case_manager";
    if (/\bcounsel(or|lor)\b/i.test(text)) return "counselor";
    if (/\bchaplain|pastor|pray with\b/i.test(text)) return "chaplain";
    return "";
  }
  async function send(text) {
    if (busy) return;
    if (route()[0] !== "ask") { pending = ""; history.pushState(null, "", "#ask"); render(); }
    chat.push({ role: "user", content: text.slice(0, 500) });
    busy = true; lastError = ""; drawThread();
    try {
      const res = await fetch(BASE + "?do=chat", { method: "POST", headers: { "Content-Type": "application/json" }, credentials: "same-origin",
        body: JSON.stringify({ talk: S.talk, phase: S.phase, people: Object.fromEntries(ORG.personal.map((p) => [p.id, !!(S.people[p.id] && S.people[p.id].phone)])), messages: chat.map(({ role, content }) => ({ role, content })) }) });
      if (res.status === 401) { location.reload(); return; }
      const d = await res.json().catch(() => ({}));
      if (!res.ok || !d.reply) throw new Error(d.error || "x");
      const contact = d.contact && d.contact !== "none" ? d.contact : localContact(text);
      chat.push({ role: "assistant", content: d.reply, extras: { skillIds: d.skillIds || [], quick: d.quickReplies || [], risk: d.risk, contact } });
    } catch (e) {
      chat.pop();
      lastError = e && e.message === "slow" ? "That's a lot of messages at once. Take a breath and try again in a minute." : "Chirp couldn't answer just now. Your message is safe below, so you can try again.";
      retryText = text;
      const ta = $("#msg"); if (ta && !ta.value) { ta.value = text; ta.dispatchEvent(new Event("input")); }
      if (checkRiskLocal(text)) chat.push({ role: "assistant", content: BOOT.fallback, extras: { risk: "urgent" } });
    }
    busy = false; drawThread();
  }
  let retryText = "";
  const checkRiskLocal = (t) => BOOT.urgent.some((p) => { try { const m = p.match(/^\/(.*)\/(i?)$/); return new RegExp(m[1], m[2]).test(t); } catch { return false; } });

  // ---------------- events ----------------
  function onClick(e) {
    const tk = e.target.closest("[data-talk]");
    if (tk) {
      if (S.talk === tk.dataset.talk && S.talkSet) return;
      S.talk = tk.dataset.talk; S.talkSet = true; save();
      if (chat.some((c) => c.role === "user")) chat.push({ role: "assistant", content: S.talk === "dbt" ? "Got it! From now on I'll use DBT terms and skill names, so you can learn them as we go." : "Got it! From now on I'll keep it in everyday words, no therapy terms." });
      const scroll = window.scrollY; render(); window.scrollTo(0, scroll);
      toast(S.talk === "dbt" ? "Chirp will use DBT terms." : "Chirp will use everyday words.");
      return;
    }
    const t = e.target.closest("[data-act],[data-send],[data-fill],[data-mode],[data-startmode],[data-skill],[data-phase],[data-filter],[data-goal]");
    if (!t) return;
    if (t.matches("[data-goal]")) { S.done[t.dataset.goal] = t.checked; save(); t.closest(".goal").classList.toggle("done", t.checked); usercard(); if (t.checked) toast("Nice work. Goal ticked off."); return; }
    if (t.dataset.send) { e.preventDefault(); $("#layer").innerHTML = ""; send(t.dataset.send); return; }
    if (t.dataset.fill) { e.preventDefault(); fillAsk(t.dataset.fill); return; }
    if (t.dataset.mode) { const md2 = MODES.find((x) => x.id === t.dataset.mode); fillAsk(md2.text, md2.tip); return; }
    if (t.dataset.startmode) { const md2 = MODES.find((x) => x.id === t.dataset.startmode); fillAsk(md2.text, md2.tip); return; }
    if (t.dataset.skill) { openSkill(t.dataset.skill); return; }
    if (t.dataset.phase) { S.phase = t.dataset.phase; S.phaseSet = true; save(); render(); toast("Plan updated for " + phase().name + "."); return; }
    if (t.dataset.filter) { skillFilter = t.dataset.filter; render(); return; }
    const a = t.dataset.act;
    if (a === "exit") { chat = []; location.replace("https://www.google.com"); }
    else if (a === "menu") {
      modal(`<div class="row" style="justify-content:space-between;margin-bottom:12px"><b style="font-family:var(--disp);font-size:1.5rem">Menu</b><button class="circle-btn" data-act="closemodal" aria-label="Close menu">${ic("close")}</button></div>
        <div class="grid">${NAV.map((n) => `<a href="#${n.r}" ${route()[0] === n.r ? 'aria-current="page"' : ""}>${ic(n.icon)}${esc(n.label)}</a>`).join("")}<a href="#help" style="color:var(--coral-ink);border-color:#ffc2d1">${ic("life")}Get help</a></div>
        <div class="row" style="justify-content:center;margin-top:14px">${powered}</div>`, true);
    }
    else if (a === "closemodal" || (a === "closebg" && e.target === t)) $("#layer").innerHTML = "";
    else if (a === "begin") { if (chat.length && !confirmBox()) return; }
    else if (a === "retry") { lastError = ""; const ta = $("#msg"); const v = retryText; if (ta) { ta.value = ""; } send(v); }
    else if (a === "printplan") printPlan();
    else if (a === "printpage") window.print();
    else if (a === "emailplan") location.href = "mailto:?subject=" + encodeURIComponent("My recovery plan") + "&body=" + encodeURIComponent(planText());
    else if (a === "clearpeople") { S.people = {}; save(); render(); toast("Removed from this device."); }
    else if (a === "cleardevice") { try { localStorage.removeItem(KEY); } catch {} S = { phase: DEF.phase || ORG.phases[0].id, done: {}, people: {}, name: "", talk: DEF.talk || "everyday" }; chat = []; render(); toast("Everything on this device was cleared."); }
    else if (a === "signout") { chat = []; fetch(BASE + "?do=logout", { method: "POST" }).finally(() => location.replace(BASE)); }
    else if (a === "beginyes") { chat = []; lastError = ""; $("#layer").innerHTML = ""; drawThread(); const ta = $("#msg"); ta && (ta.value = "", ta.focus()); toast("Fresh start. Nothing from that chat was kept."); }
  }
  function confirmBox() {
    modal(`<h2 style="font-size:1.4rem">Begin again?</h2><p class="muted" style="margin-top:6px">This clears the whole conversation from this page. Chirp never saved it, so it can't be brought back.</p>
      <div class="row wrap" style="margin-top:14px"><button class="btn btn-primary" data-act="beginyes">Yes, begin again</button><button class="btn btn-outline" data-act="closemodal">Keep chatting</button></div>`);
    return false;
  }
  document.addEventListener("submit", (e) => {
    const f = e.target; e.preventDefault();
    if (f.dataset.form === "chat") sendFromBox();
    else if (f.dataset.form === "todayask") { const v = f.q.value.trim(); if (v) send(v); else { toast("Type what's going on, or tap a button below."); f.q.focus(); } }
    else if (f.dataset.form === "people") {
      for (const d of ORG.personal) { const n = f[d.id + "-name"].value.trim(), p = f[d.id + "-phone"].value.trim(); if (p || n) S.people[d.id] = { name: n, phone: p }; else delete S.people[d.id]; }
      save(); toast("Saved on this device."); render();
    }
  });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape") $("#layer").innerHTML = ""; });
  // Clear the chat after 30 minutes away, for privacy on shared devices.
  let idle; const bump = () => { clearTimeout(idle); idle = setTimeout(() => { chat = []; if (route()[0] === "ask") drawThread(); }, 30 * 60e3); };
  ["click", "keydown", "touchstart"].forEach((ev) => document.addEventListener(ev, bump, { passive: true })); bump();

  // ---------------- start ----------------
  const root = document.documentElement.style;
  root.setProperty("--org", ORG.accent); root.setProperty("--org-deep", ORG.accentDeep); root.setProperty("--org-soft", ORG.accentSoft);
  shell();
  window.addEventListener("hashchange", () => { render(); if (route()[0] === "ask") showTip(); });
  render();
})();
