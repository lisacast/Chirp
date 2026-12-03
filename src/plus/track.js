// Chirp+ usage sharing, loaded after plus.js.
// When a participant signed in with a personal code from staff, their program can see:
// active minutes per day, which skills and tools they completed, their stage and how many goals
// they ticked. Never chats, never what they typed, never their saved people.
// Active time counts only while the page is visible and the person touched it in the last 2 minutes.
(() => {
  "use strict";
  const BOOT = window.chirpPlusBoot;
  const P = BOOT.participant || {};
  const ORG = BOOT.org;
  const BASE = BOOT.base;
  const KEY = "chirpplus:" + ORG.id;
  const $ = (s, r = document) => r.querySelector(s);
  const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
  let joined = !!P.joined, sharing = !!P.sharing, name = P.name || "";

  const post = (doName, body) => fetch(BASE + "?do=" + doName, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body || {}), credentials: "same-origin" })
    .then((r) => r.json().catch(() => ({})).then((j) => ({ status: r.status, ...j }))).catch(() => ({ status: 0 }));
  const toast = (msg) => { const el = $("#toast"); if (!el) return; el.textContent = msg; el.hidden = false; setTimeout(() => (el.hidden = true), 3200); };
  const state = () => { try { return JSON.parse(localStorage.getItem(KEY) || "{}"); } catch { return {}; } };
  const goalsTicked = () => Object.values(state().done || {}).filter(Boolean).length;

  // ---- active time
  let lastTouch = Date.now(), acc = 0, lastTick = Date.now();
  ["pointerdown", "keydown", "scroll", "touchstart"].forEach((e) => addEventListener(e, () => (lastTouch = Date.now()), { passive: true, capture: true }));
  setInterval(() => {
    const now = Date.now();
    if (document.visibilityState === "visible" && now - lastTouch < 120000) acc += Math.min(5, (now - lastTick) / 1000);
    lastTick = now;
  }, 5000);
  const send = (extra = {}) => {
    if (!joined) return;
    const sec = Math.min(90, Math.round(acc)); acc -= sec;
    const st = state();
    post("track", { sec, stage: st.phase || "", goals: goalsTicked(), ...extra }).then((r) => { if (r.status === 410) { joined = false; sharing = false; } });
  };
  setInterval(() => { if (acc >= 15) send(); }, 60000);
  addEventListener("visibilitychange", () => { if (document.visibilityState === "hidden" && acc >= 5) send(); });

  // ---- skills and tools completed
  addEventListener("chirp:done", (e) => send({ tool: e.detail && e.detail.tool }));
  document.addEventListener("click", (e) => {
    const b = e.target.closest("[data-practiced]");
    if (b) {
      b.disabled = true; b.textContent = "✓ Nice work";
      if (joined && sharing) send({ skill: b.dataset.practiced });
      toast(joined && sharing ? "Logged. Your program sees that you practiced this skill." : "Nice work practicing that skill.");
      return;
    }
    if (e.target.closest("[data-phase]")) setTimeout(() => send(), 50);
  });
  document.addEventListener("change", (e) => { if (e.target.matches("[data-goal]")) setTimeout(() => send(), 50); });

  // ---- "What your program sees" card on the About screen
  const card = () => {
    const el = $("#sharecard"); if (!el || el.dataset.done) return;
    el.dataset.done = "1";
    if (!joined) {
      el.innerHTML = `<section class="section"><div class="card sharecard"><h2>Got a personal code from staff?</h2><p class="muted small">With a personal code, ${esc(ORG.name)} can see how much time you spend in Chirp and which skills you practice. They never see your chats.</p>
        <form class="row wrap" id="joinform" style="margin-top:10px"><input class="field" id="joincode" placeholder="For example ABCD-2345" autocomplete="off" style="flex:1;min-width:170px" required><button class="btn btn-primary">Use my code</button></form>
        ${P.demo ? `<p class="small muted" style="margin-top:8px">Demo: use the code <b>${esc(P.demoCode)}</b>.</p>` : ""}<p class="small" id="joinmsg" role="status"></p></div></section>`;
      $("#joinform", el).onsubmit = async (ev) => {
        ev.preventDefault();
        const r = await post("join", { code: $("#joincode", el).value });
        if (r.ok) { joined = true; sharing = true; name = r.name; el.dataset.done = ""; card(); send(); toast("You're connected to " + ORG.name + "."); }
        else $("#joinmsg", el).textContent = r.status === 429 ? "Too many tries. Wait a minute and try again." : "That code didn't work. Check it with your case manager.";
      };
      return;
    }
    el.innerHTML = `<section class="section"><div class="card sharecard"><h2>What ${esc(ORG.name)} can see</h2>
      <p class="muted small">Signed in as <b>${esc(name)}</b>${/[.!?]$/.test(name) ? "" : "."} ${sharing ? "Staff can see:" : "You stopped sharing, so staff only see your name and stage."}</p>
      ${sharing ? `<ul class="seelist"><li class="yes">How many minutes you use Chirp each day</li><li class="yes">Which skills and tools you complete</li><li class="yes">Your stage and how many goals you ticked</li><li class="no">Never your chats or anything you type</li><li class="no">Never the people you saved</li></ul>` : ""}
      <div class="row wrap" style="margin-top:10px"><button class="btn btn-outline btn-sm" id="sharetoggle">${sharing ? "Stop sharing and delete my history" : "Start sharing again"}</button></div></div></section>`;
    $("#sharetoggle", el).onclick = async () => {
      const on = !sharing;
      const r = await post("share", { on });
      if (r.ok) { sharing = on; el.dataset.done = ""; card(); toast(on ? "Sharing is back on." : "Sharing is off and your history was deleted."); }
    };
  };
  new MutationObserver(card).observe(document.body, { childList: true, subtree: true });

  // ---- one-time welcome line after signing in with a personal code
  if (joined && sharing) {
    const seen = "chirpplus-welcomed:" + ORG.id;
    try { if (!localStorage.getItem(seen)) { localStorage.setItem(seen, "1"); setTimeout(() => toast(`Welcome, ${name}. ${ORG.name} sees your time and skills, never your chats.`), 800); } } catch {}
    send();
  }
})();
