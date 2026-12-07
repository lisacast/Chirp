// Wrap each post's mock-up in .main and scale it to fill the space above the footer.
window.__fit = function (sel, maxZoom) {
  document.querySelectorAll(sel).forEach(post => {
    const kids = [...post.children].filter(c => c.tagName !== 'STYLE');
    let i = kids.findIndex(c => c.tagName === 'H1' || c.querySelector('h1')) + 1;
    while (kids[i] && kids[i].matches('p.sub')) i++;
    const foot = post.querySelector('.foot');
    const main = document.createElement('div'); main.className = 'main';
    post.insertBefore(main, kids[i]);
    for (let k = i; k < kids.length && kids[k] !== foot; k++) main.appendChild(kids[k]);
    main.querySelectorAll(':scope > *').forEach(c => { c.style.marginTop = c === main.firstElementChild ? '0' : c.style.marginTop; });
    const top = main.getBoundingClientRect().top - post.getBoundingClientRect().top;
    const avail = (foot.getBoundingClientRect().top - post.getBoundingClientRect().top) - top - 60;
    const w = post.clientWidth - 144;
    main.style.width = w + 'px';
    let z = 1, H = 0;
    for (let lo = 0.6, hi = maxZoom, it = 0; it < 14; it++) {
      z = (lo + hi) / 2; main.style.zoom = z; main.style.width = (w / z) + 'px';
      H = main.getBoundingClientRect().height;
      if (H > avail) hi = z; else lo = z;
      if (it === 13) { z = lo; main.style.zoom = z; main.style.width = (w / z) + 'px'; H = main.getBoundingClientRect().height; }
    }
    main.style.marginTop = ((avail - H) / 2 + 34) + 'px';
  });
};
