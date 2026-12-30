/* Chirp visit journey counts (first-party, anonymous, no cookies).
 * Counts how visits move through playchirp.com: where a visit starts, which pages it
 * sees, where it leaves, and whether it reaches the sign-up page. Each event only adds 1
 * to a daily total on Chirp's own server. Nothing identifies a person: no IDs, IP
 * addresses, names or emails are sent or stored. The visit's own state lives in this
 * browser tab only (sessionStorage) and ends when the tab closes or after 30 idle minutes.
 * Browsers that send Global Privacy Control are not counted.
 * Used by the Next pages (Shell calls window.chirpVisit) and the PHP pages (auto-runs).
 */
(function () {
  if (window.chirpVisit) return;
  var KEY = "chirp.visit.v1", IDLE = 30 * 60 * 1000, END = "/api/track.php";
  var APP = ["lobby", "chat", "tools", "skills", "meditate", "mood", "progress", "settings", "joy", "listen", "mindful"];
  var MAP = {
    "": "home", start: "how-it-works", faq: "faq", about: "about", learn: "articles", practice: "tips",
    guide: "guide", help: "help", join: "signup", login: "login", gift: "gift", sponsor: "gift", groups: "groups",
    redeem: "redeem", pro: "pro", plus: "plus", newsroom: "newsroom", press: "press", contact: "contact",
    terms: "legal", privacy: "legal", "health-plans": "health-plans", ambassadors: "ambassadors",
    clinicians: "clinicians", programs: "programs", families: "families", education: "education",
    frontline: "frontline", work: "work", campus: "campus"
  };

  function allowed() {
    if (navigator.globalPrivacyControl) return false;
    return location.hostname !== "localhost" || location.port === "8765";
  }

  function send(ev) {
    if (!allowed()) return;
    for (var i = 0; i < ev.length; i += 12) {
      var body = JSON.stringify({ e: ev.slice(i, i + 12) });
      try {
        if (navigator.sendBeacon) navigator.sendBeacon(END, new Blob([body], { type: "application/json" }));
        else fetch(END, { method: "POST", body: body, keepalive: true, headers: { "Content-Type": "application/json" } });
      } catch (e) {}
    }
  }

  function group(path) {
    var p = String(path || "/").toLowerCase().split("?")[0].replace(/\/index\.(html|php)$/, "");
    var s = p.split("/")[1] || "";
    if (APP.indexOf(s) >= 0) return "app";
    if (s === "learn" && p.replace(/\/+$/, "").split("/").length > 2) return "article";
    if (s === "newsroom" && /[?&]a=/.test(location.search)) return "article";
    return MAP.hasOwnProperty(s) ? MAP[s] : "other";
  }

  function source() {
    try {
      var u = new URLSearchParams(location.search).get("utm_source");
      if (u) return u.toLowerCase().replace(/[^a-z0-9.\-]/g, "").slice(0, 30) || "other";
      if (!document.referrer) return "direct";
      var h = new URL(document.referrer).hostname.replace(/^www\./, "").toLowerCase();
      if (h === location.hostname.replace(/^www\./, "")) return "direct";
      var rules = [
        [/(^|\.)google\./, "google"], [/(^|\.)bing\.com$/, "bing"], [/duckduckgo|yahoo|ecosia|brave\.com|startpage/, "other-search"],
        [/(^|\.)(facebook\.com|fb\.com|fb\.me|messenger\.com)$/, "facebook"], [/instagram\.com$/, "instagram"],
        [/(linkedin\.com|lnkd\.in)$/, "linkedin"], [/producthunt\.com$/, "producthunt"], [/(^|\.)(t\.co|x\.com|twitter\.com)$/, "x"],
        [/reddit\.com$/, "reddit"], [/youtube\.com|youtu\.be/, "youtube"], [/tiktok\.com$/, "tiktok"], [/pinterest\./, "pinterest"],
        [/(chatgpt\.com|openai\.com|perplexity\.ai|claude\.ai|gemini\.google\.com|copilot\.microsoft\.com)$/, "ai-assistant"],
        [/(mail\.|outlook\.|gmail)/, "email"]
      ];
      for (var i = 0; i < rules.length; i++) if (rules[i][0].test(h)) return rules[i][1];
      return h.replace(/[^a-z0-9.\-]/g, "").slice(0, 40) || "other";
    } catch (e) {
      return "direct";
    }
  }

  function device() {
    var w = window.innerWidth;
    return w < 640 ? "phone" : w < 1024 ? "tablet" : "desktop";
  }

  function load() {
    try { return JSON.parse(sessionStorage.getItem(KEY) || "null"); } catch (e) { return null; }
  }
  function save(v) {
    try { sessionStorage.setItem(KEY, JSON.stringify(v)); } catch (e) {}
  }

  /** Called on every page. member: true when a signed-in member is using the app. */
  function visit(path, member) {
    if (!allowed()) return;
    var now = Date.now(), g = group(path), ev = [];
    var full = String(path || "/") + (group(path) === "article" && /[?&]a=/.test(location.search) ? location.search : "");
    var v = load();
    if (!v || now - (v.t || 0) > IDLE) {
      v = { land: g, src: source(), dev: device(), seen: [], n: 0, last: "", lp: "", m: !!member || g === "app", exit: "" };
      if (!v.m) ev.push("v_start", "v_land:" + g, "v_src:" + v.src, "v_dev:" + v.dev);
    }
    if (v.exit) { if (!v.m) ev.push("v_back:" + v.exit); v.exit = ""; }
    if (member && !v.m) { v.m = true; ev.push("v_became_member"); }
    if (full === v.lp) { v.t = now; save(v); send(ev); return; } // reload of the same page
    if (!v.m) {
      if (v.seen.indexOf(g) < 0) {
        v.seen.push(g);
        ev.push("v_seen:" + g);
        if (g === "signup") {
          ev.push("v_signup_land:" + v.land, "v_signup_src:" + v.src, "v_signup_dev:" + v.dev);
          for (var i = 0; i < v.seen.length; i++) if (v.seen[i] !== "signup") ev.push("v_signup_seen:" + v.seen[i]);
        }
      }
      if (v.n === 1) ev.push("v_two");
      if (v.last && v.last !== g) ev.push("v_next:" + v.last + "." + g);
    }
    v.n++; v.last = g; v.lp = full; v.t = now;
    save(v);
    send(ev);
  }

  // Where visits end: when the tab is hidden or closed on a page. Undone if the visit continues.
  document.addEventListener("visibilitychange", function () {
    if (document.visibilityState !== "hidden") return;
    var v = load();
    if (!v || v.m || v.exit || !v.last) return;
    v.exit = v.last;
    save(v);
    send(["v_exit:" + v.last]);
  });

  // Clicks on any "start free trial" link (anything that goes to /join).
  document.addEventListener("click", function (e) {
    var a = e.target && e.target.closest ? e.target.closest("a[href]") : null;
    if (!a) return;
    var href = a.getAttribute("href") || "";
    if (!/^(https:\/\/(www\.)?playchirp\.com)?\/join(\/|\?|$)/.test(href)) return;
    var v = load();
    if (!v || v.m) return;
    var g = v.last || group(location.pathname);
    v.cta = v.cta || [];
    if (v.cta.indexOf(g) >= 0) return;
    v.cta.push(g);
    save(v);
    send(["v_cta:" + g]);
  }, true);

  /** What this visit has seen so far (sent with a sign-up so trials and paid can be linked to pages). */
  window.chirpVisitInfo = function () {
    var v = load();
    return v && !v.m ? { land: v.land, src: v.src, dev: v.dev, seen: v.seen.slice(0, 20) } : null;
  };
  window.chirpVisit = visit;

  // PHP pages: count this page now. Next pages call chirpVisit themselves after checking membership.
  if (document.currentScript && document.currentScript.getAttribute("data-auto") === "1") visit(location.pathname, false);
})();

/* Keep the guide disclosure consistent across Chirp's shared footer and chat. */
(function () {
  var disclosures = [
    [
      "Chirp is an educational skills app for ages 13 and up. It is not therapy or a medical service.",
      "Chirp is a guide, not therapy or a medical service. For ages 13 and up."
    ],
    [
      "Chirp is an AI guide, not a therapist.",
      "Chirp is a guide, not therapy."
    ]
  ];

  function updateDisclosures() {
    var selector = /^\/chat(?:\/|$)/.test(location.pathname)
      ? "footer p, main p.text-soft, section p.text-soft"
      : "footer p";

    document.querySelectorAll(selector).forEach(function (paragraph) {
      var first = paragraph.firstChild;
      if (!first || first.nodeType !== Node.TEXT_NODE) return;

      disclosures.forEach(function (copy) {
        if (first.nodeValue.startsWith(copy[0])) {
          first.nodeValue = first.nodeValue.replace(copy[0], copy[1]);
        }
      });
    });
  }

  function observeDisclosures() {
    var pending = false;
    new MutationObserver(function () {
      if (pending) return;
      pending = true;
      requestAnimationFrame(function () {
        pending = false;
        updateDisclosures();
      });
    }).observe(document.body, { childList: true, characterData: true, subtree: true });
    updateDisclosures();
  }

  if (document.readyState === "complete") {
    observeDisclosures();
  } else {
    window.addEventListener("load", observeDisclosures, { once: true });
  }
})();
