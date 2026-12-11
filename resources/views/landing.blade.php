:root {
    color-scheme: dark;
    --gold: #e6cb95;
    --gold-deep: #b28c4b;
    --ink: #f5f3ed;
    --muted: #aaa9a7;
    --line: rgba(255,255,255,.1);
    --bg: #090b10;
}
* { box-sizing: border-box; }
html { scroll-behavior: smooth; scroll-padding-top: 80px; }
body {
    margin: 0; background: var(--bg); color: var(--ink);
    font-family: Inter, ui-sans-serif, system-ui, -apple-system, sans-serif;
    -webkit-font-smoothing: antialiased; line-height: 1.6;
}
a { color: inherit; text-decoration: none; }
h1, h2, h3 { margin: 0; font-weight: 500; letter-spacing: -.04em; line-height: 1.08; }
h1 { font-size: clamp(38px, 6.4vw, 72px); }
h2 { font-size: clamp(28px, 4.2vw, 46px); }
h3 { font-size: 19px; letter-spacing: -.02em; }
p { margin: 0; }
em { font-style: normal; color: var(--gold); }
:focus-visible { outline: 2px solid var(--gold); outline-offset: 4px; }

.eyebrow { color: var(--gold); font-size: 11px; font-weight: 600; letter-spacing: .22em; margin-bottom: 18px; }
.lead { color: var(--muted); font-size: 17px; max-width: 520px; margin-top: 22px; }
.fine { color: #8c8b88; font-size: 12px; margin-top: 16px; }

/* buttons */
.btn-gold, .btn-ghost {
    display: inline-flex; align-items: center; gap: 8px; border-radius: 10px;
    padding: 10px 16px; font-size: 13px; font-weight: 600; transition: filter .2s, transform .2s, border-color .2s;
}
.btn-gold { color: #292316; background: linear-gradient(110deg, #e5c890, #f1dfb9); border: 1px solid #f4dfb3; }
.btn-gold:hover { filter: brightness(1.08); transform: translateY(-1px); }
.btn-ghost { border: 1px solid var(--line); color: var(--ink); }
.btn-ghost:hover { border-color: var(--gold); }
.big { padding: 14px 22px; font-size: 14px; }
.cta-row { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 32px; }
.cta-row.center { justify-content: center; }

/* nav */
.nav {
    position: fixed; inset: 0 0 auto; z-index: 50; display: flex; align-items: center;
    justify-content: space-between; padding: 14px clamp(18px, 4vw, 48px);
    transition: background .3s, border-color .3s; border-bottom: 1px solid transparent;
}
.nav.scrolled { background: rgba(9,11,16,.82); backdrop-filter: blur(14px); border-color: var(--line); }
.brand { display: inline-flex; align-items: center; gap: 10px; color: var(--gold); }
.brand b { font-size: 30px; font-weight: 800; line-height: 1; }
.brand span { color: var(--ink); font-size: 15px; letter-spacing: .24em; }
.nav-links { display: flex; align-items: center; gap: 24px; font-size: 13px; color: #cfcdc8; }
.nav-links > a:not(.btn-gold):not(.btn-ghost):hover { color: var(--gold); }
.nav-toggle { display: none; background: none; border: 1px solid var(--line); color: var(--ink); border-radius: 8px; padding: 7px 12px; font: inherit; font-size: 12px; }

/* hero */
.hero {
    position: relative; isolation: hidden; overflow: hidden; min-height: 100svh;
    display: grid; grid-template-columns: 1.05fr .95fr; gap: 40px; align-items: center;
    padding: 130px clamp(18px, 6vw, 90px) 80px;
    background: radial-gradient(ellipse at 50% 0, #24252c 0, transparent 62%), linear-gradient(145deg, #101218, #080a0e);
}
.glow { position: absolute; z-index: -1; width: 420px; height: 420px; border-radius: 50%; filter: blur(100px); opacity: .13; }
.g1 { background: #d6ae67; top: 18%; left: -160px; }
.g2 { background: #5b6fbb; bottom: 0; right: -140px; }

.card-scene { perspective: 1800px; display: grid; place-items: center; }
.ledger-card {
    width: min(100%, 470px); aspect-ratio: 1.58; padding: 26px 28px; border-radius: 24px;
    border: 1px solid rgba(230,203,149,.28); transform-style: preserve-3d;
    transition: transform .25s ease-out; will-change: transform;
    background:
        radial-gradient(ellipse at 100% 0, rgba(230,203,149,.16), transparent 52%),
        repeating-linear-gradient(125deg, transparent 0 24px, rgba(255,255,255,.012) 24px 25px),
        linear-gradient(125deg, #292a2e, #15161a 55%, #202126);
    box-shadow: 0 40px 90px rgba(0,0,0,.55), inset 0 1px rgba(255,255,255,.09);
    display: flex; flex-direction: column; animation: float 6s ease-in-out infinite;
}
@keyframes float { 50% { translate: 0 -10px; } }
.lc-top { display: flex; justify-content: space-between; align-items: center; }
.mini { font-size: 11px; letter-spacing: .18em; font-weight: 700; color: var(--gold); }
.tag { font-size: 9px; letter-spacing: .16em; padding: 3px 9px; border: 1px solid rgba(230,203,149,.4); border-radius: 99px; color: var(--gold); }
.lc-chip {
    width: 44px; height: 34px; border-radius: 7px; border: 1px solid #ba995c; margin-top: 18px;
    background:
        linear-gradient(90deg, transparent 32%, #917443 33% 35%, transparent 36% 64%, #917443 65% 67%, transparent 68%),
        linear-gradient(0deg, transparent 32%, #917443 33% 35%, transparent 36% 64%, #917443 65% 67%, transparent 68%),
        linear-gradient(125deg, #d4b476, #f0dcad, #b28c4b);
}
.lc-label { margin-top: 16px; font-size: 9px; letter-spacing: .2em; color: #96938c; }
.lc-amount { font-size: clamp(22px, 4vw, 32px); letter-spacing: -.03em; margin-top: 4px; }
.lc-bars { display: flex; align-items: flex-end; gap: 7px; height: 42px; margin-top: auto; }
.lc-bars i { flex: 1; height: var(--h); border-radius: 3px 3px 0 0; background: linear-gradient(180deg, var(--gold), rgba(230,203,149,.15)); }
.lc-foot { display: flex; justify-content: space-between; gap: 10px; margin-top: 14px; padding-top: 12px; border-top: 1px solid rgba(255,255,255,.07); }
.lc-foot div { display: grid; gap: 3px; }
.lc-foot span { font-size: 8px; letter-spacing: .15em; color: #96938c; }
.lc-foot strong { font-size: 10px; letter-spacing: .1em; font-weight: 500; }

/* marquee */
.strip { border-block: 1px solid var(--line); background: #0b0d12; overflow: hidden; }
.marquee { padding: 18px 0; }
.track { display: flex; width: max-content; gap: 48px; animation: slide 36s linear infinite; padding-left: 48px; }
.track span { font-size: 11px; letter-spacing: .22em; color: #8d8b86; white-space: nowrap; }
.track span::after { content: "◆"; margin-left: 48px; color: var(--gold-deep); }
@keyframes slide { to { transform: translateX(-50%); } }

/* sections */
.section { padding: clamp(70px, 10vw, 130px) clamp(18px, 6vw, 90px); max-width: 1280px; margin: auto; }
.section.narrow { max-width: 820px; }
.head { margin-bottom: 48px; max-width: 720px; }
.grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; }
.tile {
    padding: 28px; border-radius: 20px; border: 1px solid var(--line);
    background: linear-gradient(140deg, rgba(255,255,255,.04), rgba(255,255,255,.01));
    transition: border-color .3s, transform .3s;
}
.tile:hover { border-color: rgba(230,203,149,.4); transform: translateY(-4px); }
.num { display: block; color: var(--gold); font-size: 12px; letter-spacing: .2em; margin-bottom: 36px; }
.tile p { color: var(--muted); font-size: 14px; margin-top: 10px; }

.split { display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: start; }
.split .head { margin: 0; }
.checks { list-style: none; margin: 0; padding: 0; display: grid; gap: 12px; }
.checks li {
    padding: 16px 18px 16px 46px; position: relative; border: 1px solid var(--line);
    border-radius: 14px; color: #cfcdc8; font-size: 14px; background: rgba(0,0,0,.18);
}
.checks li::before { content: "✓"; position: absolute; left: 18px; color: var(--gold); font-weight: 700; }
.checks b { color: var(--ink); font-weight: 600; }

.steps { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; }
.steps li { padding: 26px; border-top: 1px solid rgba(230,203,149,.35); }
.steps span {
    display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%;
    border: 1px solid var(--gold); color: var(--gold); font-size: 13px; margin-bottom: 22px;
}
.steps p { color: var(--muted); font-size: 14px; margin-top: 8px; }

details { border-bottom: 1px solid var(--line); padding: 20px 0; }
summary { cursor: pointer; font-size: 17px; list-style: none; display: flex; justify-content: space-between; }
summary::-webkit-details-marker { display: none; }
summary::after { content: "+"; color: var(--gold); font-size: 22px; line-height: 1; transition: transform .25s; }
details[open] summary::after { transform: rotate(45deg); }
details p { color: var(--muted); font-size: 14px; margin-top: 12px; max-width: 640px; }

.final {
    text-align: center; margin: 0 clamp(18px, 6vw, 90px) 90px; padding: clamp(50px, 9vw, 100px) 24px;
    border: 1px solid rgba(230,203,149,.25); border-radius: 28px;
    background: radial-gradient(ellipse at 50% 0, rgba(230,203,149,.14), transparent 60%), linear-gradient(125deg, #202126, #121317);
}
.foot {
    display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;
    padding: 28px clamp(18px, 6vw, 90px); border-top: 1px solid var(--line); font-size: 12px; color: #7f8086;
}

/* reveal */
.reveal { opacity: 0; transform: translateY(26px); transition: opacity .8s ease, transform .8s cubic-bezier(.2,.7,.15,1); }
.reveal.in { opacity: 1; transform: none; }

/* responsive */
@media (max-width: 960px) {
    .hero { grid-template-columns: 1fr; padding-top: 110px; text-align: left; }
    .grid { grid-template-columns: 1fr 1fr; }
    .split { grid-template-columns: 1fr; gap: 32px; }
    .steps { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 720px) {
    .nav-toggle { display: block; }
    .nav-links {
        position: absolute; top: 100%; left: 12px; right: 12px; flex-direction: column; align-items: stretch;
        gap: 4px; padding: 14px; border: 1px solid var(--line); border-radius: 16px;
        background: rgba(12,14,19,.97); display: none;
    }
    .nav-links.open { display: flex; }
    .nav-links a { padding: 10px 8px; }
    .nav-links .btn-gold, .nav-links .btn-ghost { justify-content: center; }
    .grid, .steps { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after { animation: none !important; transition: none !important; scroll-behavior: auto !important; }
    .reveal { opacity: 1; transform: none; }
}