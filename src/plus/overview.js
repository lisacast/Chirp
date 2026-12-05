// Cost wizard on playchirp.com/plus (public). Prices match the partner pricing table on that page.
(function () {
  var f = document.getElementById("wiz");
  if (!f) return;
  var out = document.getElementById("wizout");
  var money = function (n) { return "$" + (Math.round(n * 100) / 100).toLocaleString("en-US", { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 }); };
  var num = function (name) { var v = parseInt(f.elements[name].value, 10); return isNaN(v) || v < 0 ? 0 : Math.min(v, 100000); };
  var TIERS = [
    { max: 50, name: "Small program", plus: 199, proplus: 249, staff: 5 },
    { max: 150, name: "Program", plus: 399, proplus: 499, staff: 15 },
    { max: 400, name: "Large program", plus: 799, proplus: 999, staff: 40 },
  ];

  function calc() {
    var type = f.elements.type.value;
    var people = num("people");
    var staff = num("staff");
    var pro = f.elements.pro.checked;
    var yearly = f.elements.billing.value === "year";
    var lines = [];
    var monthly = 0;
    var yearCost = 0; // what a yearly plan costs (two months free; listed yearly prices)
    var setup = 0;
    var plan = "";
    var product = "unsure";
    var note = "";

    if (type === "therapist" || type === "group") {
      // Chirp Pro seats for the people who support others, plus optional sponsored codes.
      var seats = type === "therapist" ? Math.max(1, staff) : staff;
      if (type === "group" && pro && seats === 0) seats = 1;
      if (type === "group" && !pro) seats = 0;
      if (type === "therapist" || pro) {
        var rate = seats >= 5 ? 14.99 : 19.99;
        if (seats > 0) { monthly += seats * rate; yearCost += seats * (seats >= 5 ? 149.9 : 199); lines.push(seats + " Chirp Pro seat" + (seats === 1 ? "" : "s") + " × " + money(rate) + " a month"); }
      }
      if (people > 0) { monthly += people * 4.99; yearCost += people * 49.99; lines.push(people + " sponsored Chirp membership" + (people === 1 ? "" : "s") + " × $4.99 a month (you pay, they just use the app)"); }
      plan = type === "therapist" ? "Chirp Pro" + (people ? " with sponsored codes" : "") : "Group codes" + (seats ? " with Chirp Pro" : "");
      product = type === "therapist" ? "pro" : "codes";
      note = type === "therapist"
        ? "Clients can also pay for their own Chirp membership, so sponsored codes are optional."
        : "No setup fee for group codes. A person only counts once they join with their code.";
    } else {
      var t = null;
      for (var i = 0; i < TIERS.length; i++) if (people <= TIERS[i].max) { t = TIERS[i]; break; }
      if (!t) {
        out.innerHTML = '<p class="kicker" style="color:var(--purple)">Your estimate</p><p class="big"><b>Let’s set a price together</b></p><p class="small">Over 400 participants gets a custom price, usually lower per person. Request setup below and we’ll reply within one business day.</p>';
        sync("proplus", people, staff);
        return;
      }
      if (pro) {
        monthly = t.proplus;
        lines.push("Chirp Pro+ partner, " + t.name.toLowerCase() + " (up to " + t.max + " participants, " + t.staff + " staff on Chirp Pro): " + money(t.proplus) + " a month");
        var extra = Math.max(0, staff - t.staff);
        if (extra) { monthly += extra * 14.99; lines.push(extra + " extra staff × $14.99 a month"); }
        plan = "Chirp Pro+ partner";
        product = "proplus";
      } else {
        monthly = t.plus;
        lines.push("Chirp+, " + t.name.toLowerCase() + " (up to " + t.max + " participants): " + money(t.plus) + " a month");
        plan = "Chirp+";
        product = "plus";
      }
      yearCost = monthly * 10;
      setup = yearly ? 0 : 500;
      lines.push(yearly ? "Setup: $0 (waived when you pay for a year)" : "One-time setup: $500 (waived on a yearly plan)");
      note = people > 0 ? "That’s about " + money(monthly / people) + " per participant a month." : "";
    }

    var year = yearly ? yearCost : monthly * 12;
    var head = yearly
      ? '<p class="big"><b>' + money(year) + "</b> a year</p><p class=\"small\">Two months free compared with paying monthly (" + money(monthly) + " a month).</p>"
      : '<p class="big"><b>' + money(monthly) + "</b> a month</p><p class=\"small\">First year about " + money(year + setup) + (setup ? ", including setup" : "") + ".</p>";
    out.innerHTML = '<p class="kicker" style="color:var(--purple)">Your estimate: ' + plan + "</p>" + head
      + '<ul class="small" style="padding-left:1.1rem;margin:8px 0">' + lines.map(function (l) { return "<li>" + l + "</li>"; }).join("") + "</ul>"
      + (note ? '<p class="small">' + note + "</p>" : "")
      + '<p class="small"><b>Nothing is billed yet.</b> Chirp Support sets everything up with you first, and billing starts only once you’ve checked it and we both agree you’re ready.</p>'
      + '<a class="btn btn-primary" href="#request">Request setup with this plan</a>';
    sync(product, people, staff);
  }

  // Carry the wizard's answers into the Request setup form.
  function sync(product, people, staff) {
    var r = document.getElementById("reqform");
    if (!r) return;
    r.elements.product.value = product;
    r.elements.type.value = f.elements.type.value;
    if (people) r.elements.people.value = people;
    if (staff) r.elements.staff.value = staff;
  }

  function shape() {
    var type = f.elements.type.value;
    var pl = document.getElementById("wiz-people-l");
    var sl = document.getElementById("wiz-staff-l");
    var pr = document.getElementById("wiz-pro-l");
    if (type === "therapist") { pl.textContent = "Clients you’d like to pay for (0 if they pay for themselves)"; sl.textContent = "Clinicians who need Chirp Pro"; pr.hidden = true; f.elements.pro.checked = true; }
    else if (type === "group") { if (shape.last !== "group") f.elements.pro.checked = false; pl.textContent = "People in your group you’d like to pay for"; sl.textContent = "Leaders who want Chirp Pro (optional)"; pr.hidden = false; pr.lastChild.textContent = " Leaders want Chirp Pro to plan practice"; }
    else { pl.textContent = "Participants using the app in a month"; sl.textContent = "Staff who will use Chirp Pro"; pr.hidden = false; pr.lastChild.textContent = " Staff want Chirp Pro too (Chirp Pro+ partner)"; }
    shape.last = type;
    calc();
  }

  f.addEventListener("input", calc);
  f.addEventListener("change", function (e) { if (e.target.name === "type") shape(); else calc(); });
  f.addEventListener("submit", function (e) { e.preventDefault(); calc(); });
  var noscript = document.getElementById("wiznojs");
  if (noscript) noscript.hidden = true;
  shape();
})();
