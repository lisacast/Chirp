
const $ = s => document.querySelector(s);
const anim = (el, ...a) => { el.style.animation = a.join(', '); };
const IN = (t, d = .5, k = 'pop') => `${k} ${d}s cubic-bezier(.2,.8,.3,1) ${t}s both`;
const OUT = (t, d = .4, k = 'out') => `${k} ${d}s ease-in ${t}s forwards`;
function brand(v) { const b = document.createElement('div'); b.className = 'brand'; b.innerHTML = '<div class="logo"><img src="mascot.png">Chirp</div>'; v.prepend(b); }
function end(v, t) {
  const e = $('#endtpl').content.firstElementChild.cloneNode(true); v.appendChild(e);
  anim(e, IN(t, .6, 'slideup'));
  anim(e.querySelector('.bird'), IN(t + .4, .6, 'popin'), `bob 1.8s ease-in-out ${t + 1}s infinite`);
  const kids = [...e.children].slice(1);
  kids.forEach((k, i) => anim(k, IN(t + .6 + i * .25)));
  anim(e.querySelector('.btn'), IN(t + 1.1), `pulse 1.2s ease-in-out ${t + 1.8}s infinite`);
}
function scene(el, tin, tout) { anim(el, IN(tin, .5, 'fade') + (tout ? ', ' + OUT(tout, .4, 'gone') : '')); }
function chat(box, msgs, t0, h) {
  const list = document.createElement('div'); list.className = 'msgs'; list.style.height = h + 'px'; box.appendChild(list);
  let t = t0;
  for (const m of msgs) {
    if (m.who === 'you') {
      const b = document.createElement('div'); b.className = 'bubble me'; b.innerHTML = m.text; list.appendChild(b);
      anim(b, IN(t, .45, 'grow2')); t += m.wait ?? 1.1;
    } else {
      const r = document.createElement('div'); r.className = 'brow';
      r.innerHTML = `<img src="mascot.png"><div class="bubble bot">${m.step ? `<div style="margin-bottom:10px"><span class="step">${m.step}</span></div>` : ''}${m.text}</div><div class="typing"><i></i><i></i><i></i></div>`;
      list.appendChild(r);
      anim(r, IN(t, .4, 'grow2'));
      anim(r.querySelector('.typing'), IN(t, .2, 'fade'), OUT(t + .8, .15, 'gone'));
      anim(r.querySelector('.bubble'), IN(t + .85, .35, 'fade'));
      t += .85 + (m.wait ?? 1.4);
    }
  }
  return t;
}
