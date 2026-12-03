// Chirp Pro public page: cost wizard. Prices approved by the owner (Dec 2026).
(() => {
  const n = document.getElementById("w-n");
  if (!n) return;
  const c = document.getElementById("w-c");
  const money = (x) => "$" + x.toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, Math.round(Number(v) || 0)));
  function calc() {
    const seats = clamp(n.value, 1, 500);
    const clients = clamp(c.value, 0, 5000);
    const yearly = document.querySelector('input[name="w-bill"]:checked')?.value === "year";
    const clinic = seats >= 5;
    const lines = [];
    let pro;
    if (clinic) {
      pro = seats * 14.99 * (yearly ? 12 : 1);
      lines.push([`${seats} clinicians × $14.99 a month`, money(pro)]);
    } else {
      pro = seats * (yearly ? 199 : 19.99);
      lines.push([`${seats} clinician${seats > 1 ? "s" : ""} × ${yearly ? "$199 a year" : "$19.99 a month"}`, money(pro)]);
    }
    let cov = 0;
    if (clients) {
      cov = clients * (yearly ? 49.99 : 4.99);
      lines.push([`${clients} covered client${clients > 1 ? "s" : ""} × ${yearly ? "$49.99 a year" : "$4.99 a month"}`, money(cov)]);
    }
    const total = pro + cov;
    document.getElementById("w-total").textContent = money(total);
    document.getElementById("w-per").textContent = yearly ? "a year, or about " + money(total / 12) + " a month" : "a month, or " + money(total * 12) + " a year";
    const ul = document.getElementById("w-lines");
    ul.replaceChildren(...lines.map(([a, b]) => { const li = document.createElement("li"); const s1 = document.createElement("span"); s1.textContent = a; const s2 = document.createElement("b"); s2.textContent = b; li.append(s1, s2); return li; }));
    const hint = clinic
      ? "Clinic pricing applies from 5 clinicians, billed by invoice. Yearly invoices are 12 months at the seat price."
      : seats === 4
        ? "Add one more clinician and every seat drops to $14.99 a month."
        : yearly ? "Yearly saves about two months compared with paying monthly." : "Pay yearly to save about two months.";
    document.getElementById("w-hint").textContent = hint + (clients ? " Covered clients are only billed once they join." : "") + " Nothing is charged until after setup and your 14-day trial.";
    // Carry the answer into the request form.
    const seatsField = document.getElementById("r-seats");
    if (seatsField && !seatsField.dataset.touched) seatsField.value = String(seats);
    const practice = document.getElementById("r-practice");
    if (practice && !practice.dataset.touched) practice.value = seats >= 5 ? "clinic" : seats > 1 ? "group" : "solo";
    const note = document.getElementById("r-note");
    if (note && !note.dataset.touched) note.value = `Cost wizard: ${seats} clinician${seats > 1 ? "s" : ""}, ${yearly ? "yearly" : "monthly"}${clients ? `, covering about ${clients} client${clients > 1 ? "s" : ""}` : ""}.`;
  }
  document.querySelectorAll("[data-w]").forEach((b) => b.addEventListener("click", () => { n.value = String(clamp(Number(n.value) + Number(b.dataset.w), 1, 500)); calc(); }));
  [n, c].forEach((el) => el.addEventListener("input", calc));
  document.querySelectorAll('input[name="w-bill"]').forEach((r) => r.addEventListener("change", calc));
  ["r-seats", "r-practice", "r-note"].forEach((id) => document.getElementById(id)?.addEventListener("input", (e) => (e.target.dataset.touched = "1")));
  document.getElementById("r-practice")?.addEventListener("change", (e) => (e.target.dataset.touched = "1"));
  // Keep the wizard from overwriting what someone already typed after a form error.
  if (document.querySelector(".lp-err")) ["r-seats", "r-practice", "r-note"].forEach((id) => { const el = document.getElementById(id); if (el) el.dataset.touched = "1"; });
  calc();
})();
