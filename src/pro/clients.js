// Chirp Pro "My clients": the clinician's own account, plus clients who chose to share
// their progress (time spent and skills completed per day). Never chats, moods or notes.
(() => {
  "use strict";
  const root = document.getElementById("clientsApp");
  if (!root) return;
  const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  const st = { me: null, clients: [], skills: {}, mods: {}, open: null, tab: "login", err: "", busy: false, loaded: false };

  fetch("/pro?asset=skills", { credentials: "same-origin" }).then((r) => r.json()).then((d) => {
    d.skills.forEach((s) => (st.skills[s.id] = s));
    d.modules.forEach((m) => (st.mods[m.id] = m));
    if (st.loaded) render();
  }).catch(() => {});

  async function api(body) {
    st.busy = true;
    try {
      const r = await fetch("/pro?do=clients", { method: "POST", credentials: "same-origin", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body) });
      if (r.status === 401) { location.replace("/pro"); return null; }
      const d = await r.json().catch(() => ({}));
      if (d.error) { st.err = d.error; return null; }
      st.err = "";
      if ("me" in d) st.me = d.me;
      if (d.clients) st.clients = d.clients;
      return d;
    } catch {
      st.err = "You seem to be offline. Please try again.";
      return null;
    } finally {
      st.busy = false;
      st.loaded = true;
    }
  }

  // ---------- dates (the member's own day keys, YYYY-MM-DD)
  const key = (d) => d.toISOString().slice(0, 10);
  function lastDays(n) {
    const out = [];
    for (let i = n - 1; i >= 0; i--) { const d = new Date(Date.now() - i * 86400000); out.push(key(d)); }
    return out;
  }
  const mins = (s) => Math.round((s || 0) / 60);
  const fmtMins = (m) => (m >= 60 ? `${Math.floor(m / 60)} h ${m % 60} min` : `${m} min`);
  const dow = (k) => new Date(k + "T12:00:00Z").toLocaleDateString(undefined, { weekday: "short" }).slice(0, 2);
  const since = (t) => new Date(t * 1000).toLocaleDateString(undefined, { month: "short", day: "numeric", year: "numeric" });

  function summary(c, n) {
    const days = lastDays(n);
    let secs = 0, active = 0;
    const counts = {};
    for (const d of days) {
      const r = c.days[d];
      if (!r) continue;
      secs += r.seconds;
      if (r.seconds >= 60 || r.skills.length) active++;
      r.skills.forEach((id) => (counts[id] = (counts[id] || 0) + 1));
    }
    const last = Object.keys(c.days).sort().pop();
    return { days, secs, active, counts, last };
  }
  function bars(c, days, cls) {
    const max = Math.max(15 * 60, ...days.map((d) => c.days[d]?.seconds || 0));
    return `<div class="bars ${cls}" data-max="${max}">${days.map((d) => {
      const s = c.days[d]?.seconds || 0, k = c.days[d]?.skills.length || 0;
      return `<span class="bar" title="${esc(d)}: ${mins(s)} min, ${k} skill${k === 1 ? "" : "s"}"><i data-h="${Math.round((s / max) * 100)}"></i>${cls === "week" ? `<b>${esc(dow(d))}</b>` : ""}</span>`;
    }).join("")}</div>`;
  }
  function skillPills(counts) {
    const ids = Object.keys(counts).sort((a, b) => counts[b] - counts[a]);
    if (!ids.length) return `<p class="small soft">No skills completed in this period yet.</p>`;
    return `<div class="skill-pills">${ids.map((id) => {
      const s = st.skills[id];
      return `<span class="spill" data-mod="${esc(s?.module || "")}"><span class="dot" aria-hidden="true"></span><span class="open">${esc(s?.name || id.replace(/-/g, " ").replace(/^./, (x) => x.toUpperCase()))}</span>${counts[id] > 1 ? `<span class="cnt">×${counts[id]}</span>` : ""}</span>`;
    }).join("")}</div>`;
  }

  // ---------- views
  function signInView() {
    const login = st.tab === "login";
    return `<div class="cl-auth card">
      <div class="seg" role="tablist"><button type="button" role="tab" data-ctab="login" aria-selected="${login}">Sign in</button><button type="button" role="tab" data-ctab="signup" aria-selected="${!login}">Create your clinician account</button></div>
      <p class="small soft">Each clinician has their own login, so client lists stay separate.</p>
      <form id="clAuth" class="form-grid" autocomplete="on">
        ${login ? "" : `<div><label class="label" for="cl-name">Your name, as clients will see it</label><input class="field" id="cl-name" name="name" maxlength="80" placeholder="For example: Dr. Rivera" required></div>
        <div><label class="label" for="cl-org">Practice or program (optional)</label><input class="field" id="cl-org" name="org" maxlength="120" placeholder="For example: Riverside DBT Center"></div>`}
        <div><label class="label" for="cl-email">Work email</label><input class="field" id="cl-email" name="email" type="email" autocomplete="email" required></div>
        <div><label class="label" for="cl-pass">Password</label><input class="field" id="cl-pass" name="password" type="password" minlength="${login ? 1 : 10}" autocomplete="${login ? "current-password" : "new-password"}" required>${login ? "" : `<span class="help">At least 10 characters.</span>`}</div>
        ${st.err ? `<p class="phi-warn" role="alert">${esc(st.err)}</p>` : ""}
        <button type="submit" class="btn btn-primary">${login ? "Sign in" : "Create account"}</button>
      </form></div>
      ${howItWorks()}`;
  }
  function howItWorks() {
    return `<div class="sh"><span class="tile t-sky" aria-hidden="true">🔗</span><div><h2>How clients share with you</h2><p>The client decides, and can stop any time.</p></div></div>
      <ol class="cl-steps"><li><b>Your client opens Chirp,</b> then Settings, then “Share my progress”, and taps “Get a sharing code”.</li>
      <li><b>They give you the 6-letter code.</b> It works once and lasts 24 hours.</li>
      <li><b>You type it in here</b> with a private label, such as initials. Never use full names.</li>
      <li><b>You see time and skills only,</b> from the day they linked. Chats, moods and notes are never shared.</li></ol>
      <p class="help" style="margin-top:10px">Want to cover Chirp for your clients? <a href="/groups/" target="_blank" rel="noopener">Buy Chirp codes for your group</a>. You handle billing and pay only for people who join.</p>`;
  }
  function clientCard(c) {
    const w = summary(c, 7), m = summary(c, 28);
    const open = st.open === c.id;
    return `<article class="cl-card card" data-cid="${c.id}">
      <div class="cl-top"><span class="tile t-mint" aria-hidden="true">${esc(((c.label || "").match(/[A-Za-z0-9]/g) || ["?"]).slice(0, 2).join("").toUpperCase())}</span>
        <div class="cl-who"><h3>${esc(c.label || "Client")}</h3><p class="xs soft">Sharing since ${esc(since(c.since))}${w.last ? ` · last active ${esc(new Date(w.last + "T12:00:00Z").toLocaleDateString(undefined, { month: "short", day: "numeric" }))}` : " · no activity yet"}</p></div></div>
      <div class="cl-stats"><div><b>${fmtMins(mins(w.secs))}</b><span>this week</span></div><div><b>${w.active} of 7</b><span>days practiced</span></div><div><b>${Object.values(w.counts).reduce((a, b) => a + b, 0)}</b><span>skills completed</span></div></div>
      ${bars(c, w.days, "week")}
      <p class="kicker">Skills completed this week</p>${skillPills(w.counts)}
      ${open ? `<div class="cl-more"><p class="kicker">Last 4 weeks · ${fmtMins(mins(m.secs))} · ${m.active} active days</p>${bars(c, m.days, "month")}<p class="kicker">Skills completed in 4 weeks</p>${skillPills(m.counts)}
        <div class="cl-edit"><label class="label" for="lbl-${c.id}">Private label</label><div class="row-in"><input class="field" id="lbl-${c.id}" maxlength="40" value="${esc(c.label)}"><button type="button" class="btn btn-secondary btn-sm" data-relabel="${c.id}">Save</button></div>
        <button type="button" class="btn btn-secondary btn-sm danger-btn" data-unlink="${c.id}">Stop viewing this client</button></div></div>` : ""}
      <button type="button" class="linkish" data-toggle="${c.id}">${open ? "Show less" : "Show 4 weeks, rename or remove"}</button>
    </article>`;
  }
  // Default settings for every linked client. Clients still see the choice and can switch.
  // Clinician Program (free year): defaults and a full caseload unlock with a paid plan.
  const PROGRAM = Number(document.body.dataset.program || 0);
  function upgradeNote(what) {
    return `<p class="note t-sand"><span><b>${esc(what)}</b> Choose a plan on the Start page to unlock it. Your free year covers everything else.</span></p>`;
  }
  function defaultsView() {
    if (PROGRAM) return `<div class="sh"><span class="tile t-lav" aria-hidden="true">⚙️</span><div><h2>Default settings</h2><p>For every client who shares with you.</p></div></div>${upgradeNote("Default settings come with a paid plan.")}`;
    const cur = (st.me.prefs && st.me.prefs.talk) || "";
    const opts = [
      ["", "Let each client choose", "Chirp asks them once, right after they sign up."],
      ["everyday", "Everyday words", "Plain, friendly talk, no therapy terms."],
      ["dbt", "DBT terms", "Skill names like TIPP and DEAR MAN, so clients learn them."],
    ];
    return `<div class="sh"><span class="tile t-lav" aria-hidden="true">⚙️</span><div><h2>Default settings</h2><p>For every client who shares with you. They can still change it.</p></div></div>
      <section class="card cl-defaults" aria-labelledby="cl-def-h"><h3 id="cl-def-h">How Chirp talks with your clients</h3>
      <div class="talkopts" role="group" aria-labelledby="cl-def-h">${opts.map(([id, label, desc]) => `<button type="button" class="talkopt" aria-pressed="${cur === id}" data-deftalk="${id}"><span class="dot" aria-hidden="true"></span><span><b>${esc(label)}</b><small>${esc(desc)}</small></span></button>`).join("")}</div>
      <p class="help">Clients see “Suggested by ${esc(st.me.name || "your clinician")}” the first time they chat. Chirp Pro also uses this for your scripts and handouts.</p></section>`;
  }
  function listView() {
    const me = st.me;
    return `<div class="cl-me card"><span class="tile t-sand" aria-hidden="true">🩺</span><div><b>${esc(me.name)}</b><span class="xs soft">${esc([me.org, me.email].filter(Boolean).join(" · "))}</span></div><button type="button" class="btn btn-secondary btn-sm" data-cl-out>Sign out of my account</button></div>
      ${defaultsView()}
      <div class="sh"><span class="tile t-mint" aria-hidden="true">➕</span><div><h2>Add a client</h2><p>Ask them for the code from Chirp: Settings, then Share my progress.</p></div></div>
      <form id="clAdd" class="cl-add card" autocomplete="off">
        <div><label class="label" for="cl-code">Client’s 6-letter code</label><input class="field code" id="cl-code" maxlength="9" placeholder="KT7MRA" required></div>
        <div><label class="label" for="cl-label">Private label</label><input class="field" id="cl-label" maxlength="40" placeholder="Initials or a group, like J.R. · Tuesday group"><span class="help">Only you see this. Please don’t use full names.</span></div>
        ${st.err ? `<p class="phi-warn" role="alert">${esc(st.err)}</p>` : ""}
        <button type="submit" class="btn btn-primary">Link client</button>
        ${PROGRAM ? `<p class="help">Your free year includes up to ${PROGRAM} linked clients. A paid plan adds your whole caseload.</p>` : ""}
      </form>
      <div class="sh"><span class="tile t-sky" aria-hidden="true">📈</span><div><h2>Clients sharing with you</h2><p>${st.clients.length ? `${st.clients.length} linked. Times are active minutes in Chirp.` : "No clients yet."}</p></div></div>
      ${st.clients.length ? `<div class="cl-list">${st.clients.map(clientCard).join("")}</div>` : `<div class="empty-box"><p><b>No clients are sharing yet.</b> When a client gives you their code, add it above and their progress appears here.</p></div>${howItWorks()}`}
      <p class="note t-mint mt1"><span aria-hidden="true">🔒</span><span><b>What you can see:</b> active time and completed skills, from the day the client linked. <b>Never shared:</b> chats, moods, notes or anything they type. Clients can stop sharing at any time, which removes their data.</span></p>`;
  }
  function render() {
    root.innerHTML = st.me ? listView() : signInView();
    root.querySelectorAll(".bars").forEach((b) => b.querySelectorAll("i").forEach((i) => (i.style.height = Math.max(+i.dataset.h, 3) + "%")));
  }

  // ---------- events
  root.addEventListener("click", async (e) => {
    const t = e.target;
    const tab = t.closest("[data-ctab]");
    if (tab) { st.tab = tab.dataset.ctab; st.err = ""; render(); return; }
    const tog = t.closest("[data-toggle]");
    if (tog) { st.open = st.open === +tog.dataset.toggle ? null : +tog.dataset.toggle; render(); return; }
    const rl = t.closest("[data-relabel]");
    if (rl) { await api({ act: "relabel", id: +rl.dataset.relabel, label: document.getElementById("lbl-" + rl.dataset.relabel).value }); render(); return; }
    const ul = t.closest("[data-unlink]");
    if (ul) {
      if (!confirm("Stop viewing this client? Their shared progress is removed from your list. They can share again with a new code.")) return;
      await api({ act: "unlink", id: +ul.dataset.unlink }); st.open = null; render(); return;
    }
    const dt = t.closest("[data-deftalk]");
    if (dt) {
      const talk = dt.dataset.deftalk;
      const d = await api({ act: "prefs", prefs: talk ? { talk } : {} });
      render();
      if (d) document.dispatchEvent(new CustomEvent("pro:defaults", { detail: st.me.prefs || {} }));
      document.querySelector(`[data-deftalk="${talk}"]`)?.focus();
      return;
    }
    if (t.closest("[data-cl-out]")) { await api({ act: "logout" }); location.href = "/pro"; }
  });
  root.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (st.busy) return;
    const f = e.target;
    if (f.id === "clAuth") {
      const body = { act: st.tab, email: f.email.value, password: f.password.value };
      if (st.tab === "signup") { body.name = f.name.value; body.org = f.org.value; }
      await api(body);
      render();
    }
    if (f.id === "clAdd") {
      const label = f.querySelector("#cl-label").value;
      if (/\b[A-Z][a-z]+\s+[A-Z][a-z]+\b/.test(label) && !confirm("That label looks like a full name. Labels should be initials or a group name. Keep it anyway?")) return;
      const ok = await api({ act: "redeem", code: f.querySelector("#cl-code").value, label });
      render();
      if (ok) document.querySelector(".cl-list")?.lastElementChild?.scrollIntoView({ block: "center", behavior: "smooth" });
    }
  });

  // Load when the view opens (and refresh each time it's opened).
  const watch = () => { if (document.body.dataset.view === "clients") api({ act: "me" }).then(render); };
  // Signed-in clinician's defaults also set the starting wording in Consult.
  api({ act: "me" }).then(() => { if (st.me && st.me.prefs) document.dispatchEvent(new CustomEvent("pro:defaults", { detail: st.me.prefs })); });
  new MutationObserver(watch).observe(document.body, { attributes: true, attributeFilter: ["data-view"] });
  watch();
})();
