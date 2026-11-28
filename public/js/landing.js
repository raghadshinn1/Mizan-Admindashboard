(() => {
  const $ = s => document.querySelector(s);
  const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

  const h1 = $('#h1');
  if (h1) {
    h1.innerHTML = h1.textContent.trim().split(' ')
      .map((w, i) => `<span style="animation-delay:${0.08 * i}s">${w}</span>`).join(' ');
  }

  const io = new IntersectionObserver(es => es.forEach(e => {
    if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
  }), { threshold: 0.15 });
  document.querySelectorAll('.rv').forEach(el => io.observe(el));

  setTimeout(() => document.querySelectorAll('#chart i').forEach((b, i) =>
    setTimeout(() => b.style.setProperty('--g', 1), i * 90)), 900);

  const tabs = $('#tabs');
  if (tabs) {
    tabs.addEventListener('click', e => {
      const b = e.target.closest('.tab'); if (!b) return;
      document.querySelectorAll('.tab').forEach(x => x.setAttribute('aria-selected', x === b));
      document.querySelectorAll('.panel').forEach((p, i) => p.classList.toggle('on', i == b.dataset.i));
    });
  }

  const mizanWord = $('#mizanWord');
  const mizanPillars = [...document.querySelectorAll('#mizanPillars .mizan-pillar')];
  const convergeSec = $('#converge');
  let mizanChars = [];

  if (mizanWord) {
    const word = (mizanWord.dataset.word || 'MIZAN').trim();
    mizanWord.innerHTML = word.split('').map(ch => `<span class="mizan-char">${ch}</span>`).join('');
    mizanChars = [...mizanWord.querySelectorAll('.mizan-char')];
  }

  const nav = $('#nav'), menuToggle = $('#menuToggle'), navLinks = $('#navLinks'),
        dash = $('#dash'), showcase = $('#showcase'), hz = $('#hz'), trk = $('#trk'),
        why = $('#whyin'), w1 = $('#w1'), w2 = $('#w2'),
        wt = [...document.querySelectorAll('#wt>div')],
        mob = $('#mobin'), mobs = $('#mobs'), ph = $('#ph');

  if (menuToggle && navLinks) {
    menuToggle.addEventListener('click', () => {
      const open = !navLinks.classList.contains('open');
      navLinks.classList.toggle('open', open);
      menuToggle.setAttribute('aria-expanded', String(open));
      menuToggle.setAttribute('aria-label', open ? 'Close navigation menu' : 'Open navigation menu');
    });
    navLinks.querySelectorAll('a').forEach(link => link.addEventListener('click', () => {
      navLinks.classList.remove('open');
      menuToggle.setAttribute('aria-expanded', 'false');
      menuToggle.setAttribute('aria-label', 'Open navigation menu');
    }));
  }

  const prog = el => {
    const r = el.getBoundingClientRect();
    return clamp(-r.top / (r.height - innerHeight));
  };

  function tick() {
    const y = scrollY, vh = innerHeight;
    if (nav) nav.classList.toggle('stuck', y > 40);

    if (reduceMotion) {
      if (dash) dash.style.transform = 'none';
      mizanChars.forEach(el => { el.style.transform = 'none'; });
      mizanPillars.forEach(card => { card.style.transform = 'none'; });
      if (w1) w1.style.transform = 'none';
      if (w2) w2.style.transform = 'translateY(320px)';
      if (mobs) mobs.classList.add('go');
      return;
    }

    if (dash && showcase) {
      const p = prog(showcase);
      const driftX = innerWidth <= 760 ? Math.min(innerWidth * 0.03, 24) : Math.min(innerWidth * 0.13, 180);
      const dropY = innerWidth <= 760 ? Math.min(vh * 0.1, 64) : Math.min(vh * 0.18, 140);
      dash.style.transform = `translate3d(${driftX * p}px,${dropY * p}px,0)`;
    }

    if (convergeSec && mizanChars.length) {
      const c = prog(convergeSec);
      const spread = clamp(1 - c * 1.45);
      const mid = (mizanChars.length - 1) / 2;

      mizanChars.forEach((el, idx) => {
        const offset = idx - mid;
        const x = offset * 65 * spread;
        const rotY = offset * 28 * spread;
        const scale = 1.15 - spread * 0.25;
        el.style.transform = `translate3d(${x}px,0,0) rotateY(${rotY}deg) scale(${scale})`;
      });

      const pMid = (mizanPillars.length - 1) / 2;
      mizanPillars.forEach((card, idx) => {
        const pOffset = idx - pMid;
        const px = pOffset * 85 * spread;
        const py = Math.abs(pOffset) * 26 * spread;
        const pScale = 1 - spread * 0.12;
        card.style.transform = `translate3d(${px}px,${py}px,0) scale(${pScale})`;
      });
    }

    if (why && w1 && w2) {
      const a = prog(why);
      w1.style.transform = `translateY(${a * -40}px) rotate(${-4 + a * 4}deg) scale(${1 - a * 0.04})`;
      const b = clamp(a * 2);
      w2.style.transform = `translateY(${(1 - b) * 320}px) rotate(${3 - b * 3}deg)`;
      wt.forEach((t, i) => t.classList.toggle('on', i === (a > 0.5 ? 1 : 0)));
    }

    if (hz && trk) {
      const h = prog(hz), dist = trk.scrollWidth - innerWidth + 48;
      trk.style.transform = `translateX(${-h * dist}px)`;
    }

    if (mob && mobs && ph) {
      const m = prog(mob), mm = clamp(m * 3);
      ph.style.transform = `translateY(${(1 - mm) * 160}px) rotate(${(1 - mm) * -8}deg) scale(${0.85 + 0.15 * mm})`;
      mobs.classList.toggle('go', m > 0.45);
    }
  }

  let busy = false;
  addEventListener('scroll', () => {
    if (!busy) { busy = true; requestAnimationFrame(() => { tick(); busy = false; }); }
  }, { passive: true });
  addEventListener('resize', tick);
  tick();
})();