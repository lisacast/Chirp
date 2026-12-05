// Chirp+ staff dashboard: add a participant (makes a one-time personal code), make a new code, remove.
(() => {
  "use strict";
  const BASE = JSON.parse(document.getElementById("mboot").textContent).base;
  const $ = (s, r = document) => r.querySelector(s);
  const esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
  const post = (d, body) => fetch(BASE + "?do=" + d, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify(body), credentials: "same-origin" }).then((r) => r.json()).catch(() => ({}));
  const showCode = (who, code) => {
    $("#codeout").innerHTML = `<div class="codebox" role="status"><p class="small">Personal code for <b>${esc(who)}</b>. Give it to them now. It is shown only once.</p>
      <p class="code">${esc(code)}</p><p class="small muted">They open ${esc(location.origin + BASE)}, type this code and tick the age box. Chirp then shares their time and skills with you, never their chats.</p>
      <button class="btn btn-outline btn-sm" id="copycode">Copy code</button> <button class="btn btn-outline btn-sm" id="reload">Done, refresh the list</button></div>`;
    $("#copycode").onclick = () => navigator.clipboard && navigator.clipboard.writeText(code).then(() => ($("#copycode").textContent = "Copied"));
    $("#reload").onclick = () => location.reload();
    $("#codeout").scrollIntoView({ behavior: "smooth", block: "center" });
  };
  $("#addform").onsubmit = async (e) => {
    e.preventDefault();
    const name = $("#pname").value.trim(); if (!name) return;
    const r = await post("m-add", { name });
    if (r.code) { showCode(name, r.code); $("#pname").value = ""; } else $("#codeout").innerHTML = `<p class="bad">That didn't work. Try again in a minute.</p>`;
  };
  const df = $("#defform");
  if (df) df.onsubmit = async (e) => {
    e.preventDefault();
    const show = [...df.querySelectorAll('input[name="show"]')];
    const defaults = { talk: (df.querySelector('input[name="talk"]:checked') || {}).value || "", phase: df.phase.value, hide: show.filter((c) => !c.checked).map((c) => c.value) };
    if (!show.some((c) => c.checked)) { $("#defsaved").textContent = "Keep at least one contact ticked."; return; }
    const r = await post("m-defaults", { defaults });
    $("#defsaved").textContent = r.ok ? "Saved. People see it the next time they open the app." : "That didn't save. Try again in a minute.";
  };
  document.addEventListener("click", async (e) => {
    const b = e.target.closest("[data-m]"); if (!b) return;
    e.preventDefault();
    if (b.dataset.m === "reset") { const r = await post("m-reset", { id: b.dataset.id }); if (r.code) showCode(b.closest(".prow").querySelector(".pn b").textContent, r.code); }
    if (b.dataset.m === "remove") {
      if (b.dataset.confirm !== "1") { b.dataset.confirm = "1"; b.textContent = "Tap again to remove " + b.dataset.name; return; }
      await post("m-remove", { id: b.dataset.id }); b.closest(".prow").remove();
    }
  });
})();
