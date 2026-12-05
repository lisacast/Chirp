// "How Chirp talks" lever: flips from DBT terms to Everyday words.
// window.chirpLever(section, t, opts) adds a full-screen scene from t to t + len (default 4.8s).
// opts: { bg, hook:[l1,l2], label, pairs:[[dbt, everyday], ...], cap, flips:[seconds after t], len, accent }
(function () {
  const css = `
.lv{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:200px 72px 260px;text-align:center}
.lv .lvhook{font-family:var(--disp);font-weight:800;font-size:96px;line-height:1;letter-spacing:-.015em}
.lv .lvhook span{display:block;white-space:nowrap}.lv .lvhook span+span{color:var(--lvacc,var(--purple))}
.lv .lvlab{margin-top:80px;font-weight:800;font-size:34px;letter-spacing:.1em;text-transform:uppercase;color:var(--soft)}
.lv .trk{position:relative;margin-top:26px;width:940px;height:190px;border-radius:999px;background:#fff;border:4px solid var(--ink);display:grid;grid-template-columns:1fr 1fr;align-items:center;box-shadow:0 24px 60px rgba(20,18,31,.14)}
.lv .trk b{position:relative;z-index:2;font-family:var(--disp);font-weight:800;font-size:58px}
.lv .hand{position:absolute;z-index:3;top:95px;left:70%;font-size:120px;line-height:1;font-family:'Noto Color Emoji';opacity:0}
.lv .knob{position:absolute;top:10px;bottom:10px;left:10px;width:calc(50% - 10px);border-radius:999px;background:var(--ink)}
.lv .knob i{position:absolute;right:-6px;top:50%;width:0;height:0}
.lv .bub{position:relative;margin-top:90px;width:940px;height:300px}
.lv .bub div{position:absolute;inset:0;background:#fff;border:3px solid var(--hair);border-radius:44px;border-bottom-left-radius:12px;display:flex;align-items:center;gap:26px;padding:0 44px;text-align:left;font-size:52px;font-weight:700;line-height:1.2}
.lv .bub img{width:96px;flex:none}
.lv .bub div span{text-wrap:balance}
.lv .bub div small{display:block;font-size:26px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--soft);margin-bottom:8px}
.lv .lvcap{margin-top:70px;font-size:44px;line-height:1.3;font-weight:700;color:var(--ink);text-wrap:balance;max-width:900px}
@keyframes lvin{from{opacity:0;transform:translateY(40px)}to{opacity:1;transform:none}}
@keyframes lvfade{from{opacity:0}to{opacity:1}}
@keyframes lvgone{from{opacity:1}to{opacity:0}}
@keyframes lvslideup{from{transform:translateY(100%)}to{transform:none}}
@keyframes lvR{from{left:10px}to{left:50%}}
@keyframes lvL{from{left:50%}to{left:10px}}
@keyframes lvW{from{color:var(--ink)}to{color:#fff}}
@keyframes lvK{from{color:#fff}to{color:var(--ink)}}
@keyframes lvtapR{0%{left:22%;opacity:1;transform:none}60%{left:68%;transform:none}80%{transform:scale(.85)}100%{left:68%;opacity:1;transform:none}}
@keyframes lvtapL{0%{left:68%;opacity:1;transform:none}60%{left:22%;transform:none}80%{transform:scale(.85)}100%{left:22%;opacity:1;transform:none}}
@keyframes lvhin{from{opacity:0}to{opacity:1}}
@keyframes lvwob{0%,100%{transform:none}40%{transform:scale(1.04)}}`;
  const st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);
  const A = (el, s) => { el.style.animation = el.style.animation ? el.style.animation + ', ' + s : s; };
  const ease = 'cubic-bezier(.2,.8,.3,1)';
  window.chirpLever = function (sec, t, o) {
    const len = o.len || 4.8, flips = o.flips || [1.9];
    const s = document.createElement('div'); s.className = 'lv'; s.style.background = o.bg || 'var(--p-yellow)';
    if (o.accent) s.style.setProperty('--lvacc', o.accent);
    s.innerHTML = `<div class="lvhook"><span>${o.hook[0]}</span><span>${o.hook[1]}</span></div>
      <div class="lvlab">${o.label || 'How Chirp talks'}</div>
      <div class="trk"><div class="knob"></div><span class="hand">👆</span><b class="bd">DBT terms</b><b class="be">Everyday words</b></div>
      <div class="bub"></div><div class="lvcap">${o.cap}</div>`;
    const brand = sec.querySelector('.brand'); sec.insertBefore(s, o.before || null); if (brand && !o.before) sec.appendChild(brand);
    A(s, `lvslideup .5s ${ease} ${t}s both`);
    s.querySelectorAll('.lvhook span').forEach((l, i) => A(l, `lvin .45s ${ease} ${t + .3 + i * .35}s both`));
    const trk = s.querySelector('.trk'), knob = s.querySelector('.knob'), bd = s.querySelector('.bd'), be = s.querySelector('.be');
    A(s.querySelector('.lvlab'), `lvfade .4s ${t + .9}s both`); A(trk, `lvin .45s ${ease} ${t + .9}s both`);
    bd.style.color = '#fff';
    // knob starts on DBT (left); each flip toggles
    let side = 'L'; const hand = s.querySelector('.hand'); hand.style.left = '22%';
    flips.forEach(f => {
      const at = t + f;
      A(hand, `${side === 'L' ? 'lvtapR' : 'lvtapL'} .7s ease-in-out ${at - .55}s forwards`);
      if (side === 'L') { A(knob, `lvR .3s ${ease} ${at}s forwards`); A(bd, `lvK .15s ${at}s forwards`); A(be, `lvW .15s ${at + .12}s forwards`); side = 'R'; }
      else { A(knob, `lvL .3s ${ease} ${at}s forwards`); A(be, `lvK .15s ${at}s forwards`); A(bd, `lvW .15s ${at + .12}s forwards`); side = 'L'; }
      A(trk, `lvwob .35s ease-out ${at}s 1`);
    });
    // bubbles: one per state, swap at each flip
    const bub = s.querySelector('.bub');
    const mk = (txt, tag) => { const d = document.createElement('div'); d.innerHTML = `<img src="mascot.png"><span><small>${tag}</small>${txt}</span>`; bub.appendChild(d); return d; };
    const states = [0, ...flips];
    states.forEach((f, i) => {
      const pair = o.pairs[Math.min(i, o.pairs.length - 1)];
      const isDbt = i % 2 === 0;
      const d = mk(isDbt ? pair[0] : pair[1], isDbt ? 'With DBT terms' : 'With everyday words');
      const tin = i === 0 ? t + 1.3 : t + f + .1;
      A(d, `${i === 0 ? 'lvin .45s ' + ease : 'lvfade .25s'} ${tin}s both`);
      if (i < states.length - 1) A(d, `lvgone .15s ${t + states[i + 1]}s forwards`);
    });
    A(s.querySelector('.lvcap'), `lvin .45s ${ease} ${t + flips[flips.length - 1] + .7}s both`);
    return t + len;
  };
})();
