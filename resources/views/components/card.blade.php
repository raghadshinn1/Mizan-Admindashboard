@props(['title' => null])

<section class="card">
    @if ($title)
        <h2 class="card-title">{{ $title }}</h2>
    @endif
    <div class="card-content">
        {{ $slot }}
    </div>
</section>

{{-- Legacy landing markup retained below is intentionally not rendered.
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
/* ============ MIZAN LANDING (scoped under .mz) ============ */
.mz{
    --bg:#071a19; --bg2:#0b2523; --card:rgba(245,218,191,.045); --line:rgba(245,218,191,.12);
    --tx:#f7efe6; --mut:#a9b8b3;
    --bordo:#6C151E; --green:#0F3D3A; --cream:#F5DABF;
    --g1:#F5DABF; --g2:#d9566a; --g3:#2fa597;
    --grad:linear-gradient(110deg,#F5DABF 0%,#e8788a 40%,#3cc4b2 75%,#F5DABF 100%);
    background:var(--bg); color:var(--tx); font-family:'Plus Jakarta Sans',system-ui,sans-serif;
    position:relative; overflow-x:clip; line-height:1.6; -webkit-font-smoothing:antialiased;
    scroll-behavior:smooth;
}
.mz *,.mz *::before,.mz *::after{box-sizing:border-box}
.mz h1,.mz h2,.mz h3,.mz h4,.mz p{margin:0}
.mz a{color:inherit;text-decoration:none}
.mz section{padding:0}
.mz .wrap{width:min(1180px,92%);margin:0 auto}
.mz .icon{width:24px;height:24px;stroke:currentColor;stroke-width:1.7;fill:none;stroke-linecap:round;stroke-linejoin:round}
.mz [id]{scroll-margin-top:90px}

/* ---------- aurora background ---------- */
.mz .aurora{position:fixed;inset:0;z-index:0;pointer-events:none;overflow:hidden}
.mz .aurora i{position:absolute;border-radius:50%;filter:blur(110px);opacity:.55;will-change:transform}
.mz .aurora i:nth-child(1){width:620px;height:620px;background:var(--bordo);top:-180px;left:-120px;animation:mzf1 22s ease-in-out infinite alternate}
.mz .aurora i:nth-child(2){width:560px;height:560px;background:#14766c;top:20%;right:-180px;animation:mzf2 26s ease-in-out infinite alternate}
.mz .aurora i:nth-child(3){width:480px;height:480px;background:#b88a5e;opacity:.28;bottom:-160px;left:25%;animation:mzf3 30s ease-in-out infinite alternate}
.mz .grid-bg{position:fixed;inset:0;z-index:0;pointer-events:none;opacity:.5;
    background-image:linear-gradient(var(--line) 1px,transparent 1px),linear-gradient(90deg,var(--line) 1px,transparent 1px);
    background-size:64px 64px;mask-image:radial-gradient(ellipse at 50% 20%,#000 20%,transparent 70%);
    -webkit-mask-image:radial-gradient(ellipse at 50% 20%,#000 20%,transparent 70%)}
@keyframes mzf1{to{transform:translate(160px,120px) scale(1.15)}}
@keyframes mzf2{to{transform:translate(-200px,160px) scale(.9)}}
@keyframes mzf3{to{transform:translate(180px,-140px) scale(1.2)}}
.mz main,.mz nav,.mz footer,.mz .marq,.mz .cta{position:relative;z-index:1}

/* ---------- buttons / common ---------- */
.mz .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 24px;border:0;border-radius:999px;cursor:pointer;
    font:600 15px/1 inherit;font-family:inherit;color:#1a0b0e;background:var(--cream);position:relative;overflow:hidden;
    transition:transform .3s,box-shadow .3s}
.mz .btn::after{content:"";position:absolute;inset:0;background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.7) 50%,transparent 70%);
    transform:translateX(-120%);transition:transform .6s}
.mz .btn:hover{transform:translateY(-2px);box-shadow:0 10px 40px -8px rgba(245,218,191,.55)}
.mz .btn:hover::after{transform:translateX(120%)}
.mz .btn.light{background:#fff}
.mz .tag{display:inline-block;padding:6px 16px;border:1px solid var(--line);border-radius:999px;background:var(--card);
    font-size:13px;font-weight:600;letter-spacing:.04em;color:var(--cream);backdrop-filter:blur(8px)}
.mz .head{text-align:center;max-width:700px;margin:0 auto 56px}
.mz .head h2,.mz h2.big-h{font-size:clamp(30px,4.4vw,52px);line-height:1.12;font-weight:800;letter-spacing:-.03em;margin:18px 0 14px}
.mz .head p{color:var(--mut);font-size:18px}
.mz .gt{background:var(--grad);background-size:250% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:mzgrad 8s linear infinite}
@keyframes mzgrad{to{background-position:-250% 0}}

/* reveal */
.mz .rv{opacity:0;transform:translateY(34px);filter:blur(6px);
    transition:opacity .9s cubic-bezier(.2,.7,.2,1),transform .9s cubic-bezier(.2,.7,.2,1),filter .9s;transition-delay:var(--d,0s)}
.mz .rv.in{opacity:1;transform:none;filter:none}

/* ---------- nav ---------- */
.mz nav{position:fixed;top:16px;left:0;right:0;z-index:50;transition:top .4s}
.mz nav .wrap{display:flex;align-items:center;justify-content:space-between;gap:20px;padding:10px 12px 10px 22px;border:1px solid transparent;
    border-radius:999px;transition:background .4s,border-color .4s,backdrop-filter .4s,box-shadow .4s}
.mz nav.scrolled .wrap{background:rgba(7,26,25,.65);border-color:var(--line);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);
    box-shadow:0 10px 40px -12px rgba(0,0,0,.6)}
.mz .logo{display:flex;align-items:center;gap:10px;font-weight:800;font-size:21px;letter-spacing:-.02em}
.mz .logo i{width:22px;height:22px;border-radius:7px;background:conic-gradient(from 200deg,var(--cream),var(--g2),var(--g3),var(--cream));animation:mzspin 9s linear infinite}
@keyframes mzspin{to{transform:rotate(360deg)}}
.mz .links{display:flex;gap:6px}
.mz .links a{padding:8px 16px;border-radius:999px;font-size:15px;font-weight:500;color:var(--mut);transition:color .25s,background .25s}
.mz .links a:hover{color:var(--tx);background:var(--card)}
.mz .menu-toggle{display:none;width:42px;height:42px;border:1px solid var(--line);border-radius:12px;background:var(--card);cursor:pointer;position:relative}
.mz .menu-toggle-line{position:absolute;left:11px;right:11px;height:2px;background:var(--tx);border-radius:2px;transition:transform .3s,opacity .3s}
.mz .menu-toggle-line--one{top:14px}.mz .menu-toggle-line--two{top:20px}.mz .menu-toggle-line--three{top:26px}
.mz .menu-toggle[aria-expanded=true] .menu-toggle-line--one{transform:translateY(6px) rotate(45deg)}
.mz .menu-toggle[aria-expanded=true] .menu-toggle-line--two{opacity:0}
.mz .menu-toggle[aria-expanded=true] .menu-toggle-line--three{transform:translateY(-6px) rotate(-45deg)}

/* ---------- hero ---------- */
.mz .hero{position:relative;padding:160px 0 90px;min-height:100vh;display:flex;align-items:center;overflow:hidden}
.mz .hero-video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.18;mix-blend-mode:screen}
.mz .hero-overlay{position:absolute;inset:0;background:radial-gradient(ellipse at 50% 0,transparent,var(--bg) 75%)}
.mz .hero-content{position:relative;display:grid;grid-template-columns:1.05fr 1fr;gap:56px;align-items:center}
.mz .hero-kicker{display:inline-flex;align-items:center;gap:10px;padding:7px 16px 7px 10px;border:1px solid var(--line);border-radius:999px;background:var(--card);
    font-size:14px;font-weight:600;color:var(--cream);backdrop-filter:blur(8px)}
.mz .hero-kicker i{width:8px;height:8px;border-radius:50%;background:#3cc4b2;box-shadow:0 0 0 0 rgba(60,196,178,.6);animation:mzpulse 2s infinite}
@keyframes mzpulse{70%{box-shadow:0 0 0 10px transparent}100%{box-shadow:0 0 0 0 transparent}}
.mz h1{font-size:clamp(40px,6vw,78px);line-height:1.04;font-weight:800;letter-spacing:-.04em;margin:22px 0 20px}
.mz .sub{font-size:19px;color:var(--mut);max-width:520px}
.mz .hero-form{display:flex;gap:8px;margin-top:34px;max-width:520px;padding:7px;border:1px solid var(--line);border-radius:999px;background:var(--card);backdrop-filter:blur(14px);
    transition:border-color .3s,box-shadow .3s}
.mz .hero-form:focus-within{border-color:rgba(245,218,191,.5);box-shadow:0 0 0 6px rgba(245,218,191,.08)}
.mz .hero-form input{flex:1;min-width:0;background:transparent;border:0;outline:0;padding:0 18px;color:var(--tx);font:500 15px inherit;font-family:inherit}
.mz .hero-form input::placeholder{color:#7f918c}
.mz .ok{min-height:22px;margin-top:10px;padding-left:18px;font-size:14px;color:#6fe0cf}
.mz .ok .err{color:#ff8b9a}
.mz .hero-secondary{display:inline-flex;gap:8px;margin-top:8px;padding-left:18px;font-weight:600;color:var(--cream);transition:gap .3s}
.mz .hero-secondary:hover{gap:14px}
.mz .hero-note{margin-top:26px;padding-left:18px;font-size:14px;color:var(--mut);display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.mz .hero-note span{padding:3px 10px;border:1px solid var(--line);border-radius:999px;font-size:12px;color:var(--cream)}

.mz .hero-visual{position:relative;perspective:1200px}
.mz .hero-orbit{position:absolute;border:1px dashed var(--line);border-radius:50%;left:50%;top:50%;translate:-50% -50%}
.mz .hero-orbit-one{width:115%;aspect-ratio:1;animation:mzspin 60s linear infinite}
.mz .hero-orbit-two{width:80%;aspect-ratio:1;animation:mzspin 40s linear infinite reverse}
.mz .hero-product{position:relative;border:1px solid var(--line);border-radius:24px;background:linear-gradient(160deg,rgba(245,218,191,.09),rgba(245,218,191,.02));
    backdrop-filter:blur(18px);box-shadow:0 40px 90px -30px rgba(0,0,0,.8),inset 0 1px 0 rgba(255,255,255,.1);
    transform:rotateY(calc(var(--ry,0) * 1deg)) rotateX(calc(var(--rx,0) * 1deg));transition:transform .25s ease-out;
    animation:mzfloat 7s ease-in-out infinite}
@keyframes mzfloat{50%{translate:0 -14px}}
.mz .hero-product-top{display:flex;justify-content:space-between;padding:14px 18px;border-bottom:1px solid var(--line);font-size:13px;color:var(--mut)}
.mz .hero-product-brand{display:flex;align-items:center;gap:8px;font-weight:700;color:var(--tx)}
.mz .hero-product-brand i{width:12px;height:12px;border-radius:4px;background:var(--cream)}
.mz .hero-product-body{display:grid;grid-template-columns:120px 1fr}
.mz .hero-product-side{padding:16px 12px;border-right:1px solid var(--line);display:flex;flex-direction:column;gap:4px}
.mz .hero-product-side span{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:10px;font-size:13px;color:var(--mut)}
.mz .hero-product-side span i{width:8px;height:8px;border-radius:3px;background:currentColor;opacity:.5}
.mz .hero-product-side .active{background:rgba(245,218,191,.12);color:var(--cream)}
.mz .hero-product-main{padding:18px;display:flex;flex-direction:column;gap:14px;min-width:0}
.mz .hero-product-heading{display:flex;justify-content:space-between;align-items:center}
.mz .hero-product-heading small{font-size:10px;letter-spacing:.1em;color:var(--mut)}
.mz .hero-product-heading h2{font-size:18px;font-weight:700}
.mz .hero-product-heading b{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;background:var(--cream);color:#1a0b0e}
.mz .hero-stats{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.mz .hero-stats>div,.mz .hero-chart,.mz .hero-invoices{padding:12px;border:1px solid var(--line);border-radius:14px;background:rgba(0,0,0,.18)}
.mz .hero-stats small,.mz .hero-chart small{display:block;font-size:11px;color:var(--mut)}
.mz .hero-stats strong,.mz .hero-chart strong{font-size:16px;font-weight:700;display:block}
.mz .hero-stats em{font-style:normal;font-size:11px;color:#6fe0cf}.mz .hero-stats em.quiet{color:var(--mut)}
.mz .hero-chart-head{display:flex;justify-content:space-between;font-size:11px;color:var(--mut)}
.mz .hero-chart-grid{display:flex;align-items:flex-end;gap:8px;height:90px;margin:10px 0 6px}
.mz .hero-chart-grid span{flex:1;height:var(--bar);border-radius:6px 6px 2px 2px;background:linear-gradient(to top,var(--bordo),var(--cream));
    transform-origin:bottom;animation:mzbar 1.2s cubic-bezier(.2,.8,.2,1) both}
.mz .hero-chart-grid span:nth-child(2){animation-delay:.1s}.mz .hero-chart-grid span:nth-child(3){animation-delay:.2s}
.mz .hero-chart-grid span:nth-child(4){animation-delay:.3s}.mz .hero-chart-grid span:nth-child(5){animation-delay:.4s}
.mz .hero-chart-grid span:nth-child(6){animation-delay:.5s}.mz .hero-chart-grid span:nth-child(7){animation-delay:.6s}
@keyframes mzbar{from{transform:scaleY(0)}}
.mz .hero-chart-labels{display:flex;justify-content:space-between;font-size:10px;color:var(--mut)}
.mz .hero-invoices{display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center;font-size:12px;color:var(--mut)}
.mz .hero-invoices b{color:var(--tx);font-weight:600}.mz .hero-invoices small{margin-left:4px;color:#6fe0cf;font-weight:600}
.mz .hero-float{position:absolute;left:-28px;bottom:36px;display:flex;gap:12px;align-items:center;padding:12px 18px 12px 12px;border:1px solid var(--line);border-radius:16px;
    background:rgba(7,26,25,.75);backdrop-filter:blur(16px);box-shadow:0 20px 50px -15px #000;animation:mzfloat 6s ease-in-out infinite reverse}
.mz .hero-float-check{width:34px;height:34px;border-radius:50%;display:grid;place-items:center;background:#3cc4b2;color:#04201d;font-weight:800}
.mz .hero-float small{display:block;font-size:11px;color:var(--mut)}.mz .hero-float b{font-size:14px}

/* ---------- pinned sections ---------- */
.mz .pin{position:relative;height:300vh}
.mz .pin>.stick{position:sticky;top:0;height:100vh;display:flex;align-items:center;overflow:hidden}
.mz .showcase-scroll{height:260vh}
.mz .stage{width:min(1180px,92%);margin:0 auto;text-align:center}
.mz .showcase-copy h2{font-size:clamp(30px,4.4vw,52px);font-weight:800;letter-spacing:-.03em;margin:16px 0 10px}
.mz .showcase-copy p{color:var(--mut);font-size:18px}
.mz .dash{margin:36px auto 0;max-width:900px;border:1px solid var(--line);border-radius:22px;overflow:hidden;
    background:linear-gradient(160deg,rgba(245,218,191,.1),rgba(245,218,191,.02));backdrop-filter:blur(14px);
    box-shadow:0 60px 120px -40px rgba(217,86,106,.35),inset 0 1px 0 rgba(255,255,255,.1);
    transform:perspective(1400px) rotateX(calc(26deg * (1 - var(--p,1)))) scale(calc(.84 + .16 * var(--p,1)));transform-origin:50% 0;will-change:transform}
.mz .dash .bar{display:flex;gap:7px;padding:13px 16px;border-bottom:1px solid var(--line)}
.mz .dash .bar b{width:11px;height:11px;border-radius:50%;background:var(--line)}
.mz .dash .bar b:first-child{background:#d9566a}.mz .dash .bar b:nth-child(2){background:#e9c27a}.mz .dash .bar b:nth-child(3){background:#3cc4b2}
.mz .dgrid{display:grid;grid-template-columns:170px 1fr;text-align:left}
.mz .side{padding:18px 12px;border-right:1px solid var(--line);display:flex;flex-direction:column;gap:4px}
.mz .side div{padding:9px 12px;border-radius:10px;font-size:14px;color:var(--mut)}
.mz .side .on{background:rgba(245,218,191,.12);color:var(--cream)}
.mz .kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;padding:18px}
.mz .kpi{padding:16px;border:1px solid var(--line);border-radius:14px;background:rgba(0,0,0,.16);text-align:left}
.mz .kpi small{color:var(--mut);font-size:12px}.mz .kpi h4{font-size:22px;font-weight:700;margin-top:4px}
.mz .chart{grid-column:1/-1;display:flex;align-items:flex-end;gap:14px;height:170px;padding:16px;border:1px solid var(--line);border-radius:14px;background:rgba(0,0,0,.16)}
.mz .chart i{flex:1;height:var(--h);border-radius:8px 8px 3px 3px;background:linear-gradient(to top,var(--bordo),var(--g2) 60%,var(--cream));
    transform:scaleY(calc(.08 + .92 * var(--p,1)));transform-origin:bottom}

/* ---------- marquee ---------- */
.mz .marq{overflow:hidden;padding:26px 0;border-block:1px solid var(--line);background:rgba(0,0,0,.15);
    mask-image:linear-gradient(90deg,transparent,#000 12%,#000 88%,transparent);-webkit-mask-image:linear-gradient(90deg,transparent,#000 12%,#000 88%,transparent)}
.mz .marq>div{display:flex;gap:14px;width:max-content;animation:mzmarq 40s linear infinite}
.mz .marq:hover>div,.mz .tm:hover .row{animation-play-state:paused}
.mz .marq span{padding:9px 20px;border:1px solid var(--line);border-radius:999px;background:var(--card);color:var(--mut);font-weight:500;white-space:nowrap}
@keyframes mzmarq{to{transform:translateX(-50%)}}

/* ---------- features ---------- */
.mz #features{padding:130px 0 100px}
.mz .fgrid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
.mz .fc{--x:50%;--y:50%;position:relative;padding:30px;border:1px solid var(--line);border-radius:22px;background:var(--card);overflow:hidden;
    transition:transform .4s,border-color .4s}
.mz .fc::before{content:"";position:absolute;inset:0;background:radial-gradient(360px circle at var(--x) var(--y),rgba(245,218,191,.16),transparent 60%);opacity:0;transition:opacity .4s}
.mz .fc:hover{transform:translateY(-6px);border-color:rgba(245,218,191,.35)}
.mz .fc:hover::before{opacity:1}
.mz .fc>*{position:relative}
.mz .ico{width:52px;height:52px;border-radius:15px;display:grid;place-items:center;margin-bottom:22px;color:var(--cream);
    background:linear-gradient(145deg,rgba(108,21,30,.7),rgba(15,61,58,.7));border:1px solid var(--line);transition:transform .5s}
.mz .fc:hover .ico,.mz .hc:hover .ico{transform:rotate(-8deg) scale(1.1)}
.mz .fc h3{font-size:20px;font-weight:700;margin-bottom:8px}.mz .fc p{color:var(--mut);font-size:15px}

/* ---------- converge ---------- */
.mz .mizan-converge-inner{text-align:center}
.mz .mizan-word{display:flex;justify-content:center;gap:clamp(2px,1vw,14px);margin:20px 0 14px;font-size:clamp(64px,17vw,230px);font-weight:800;letter-spacing:-.05em;line-height:1}
.mz .mizan-word span{display:inline-block;background:var(--grad);background-size:300% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;will-change:transform,opacity}
.mz .mizan-converge-sub{max-width:560px;margin:0 auto 40px;color:var(--mut);font-size:18px}
.mz .mizan-pillars{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;max-width:880px;margin:0 auto}
.mz .mizan-pillar{padding:20px;border:1px solid var(--line);border-radius:18px;background:var(--card);backdrop-filter:blur(10px);
    opacity:0;transform:translateY(30px) scale(.95);transition:all .7s cubic-bezier(.2,.7,.2,1)}
.mz .mizan-pillars.in .mizan-pillar{opacity:1;transform:none}
.mz .mizan-pillars.in .mizan-pillar:nth-child(2){transition-delay:.12s}.mz .mizan-pillars.in .mizan-pillar:nth-child(3){transition-delay:.24s}.mz .mizan-pillars.in .mizan-pillar:nth-child(4){transition-delay:.36s}
.mz .mizan-badge{display:block;font-size:13px;font-weight:700;color:var(--g2);margin-bottom:6px}

/* ---------- why ---------- */
.mz .why .head{margin-bottom:44px}
.mz .wcols{display:grid;grid-template-columns:1fr 1.1fr;gap:56px;align-items:center}
.mz .wtext>div{padding:22px 24px;border-left:2px solid var(--line);opacity:.4;transition:all .5s}
.mz .wtext>div.on{opacity:1;border-color:var(--cream);background:linear-gradient(90deg,rgba(245,218,191,.08),transparent)}
.mz .wtext h3{font-size:24px;font-weight:700;margin-bottom:6px}.mz .wtext p{color:var(--mut)}
.mz .wimgs{position:relative;height:320px}
.mz .wimg{position:absolute;inset:0;padding:28px;border:1px solid var(--line);border-radius:24px;background:linear-gradient(160deg,rgba(245,218,191,.1),rgba(245,218,191,.02));
    backdrop-filter:blur(14px);opacity:0;transform:translateY(40px) scale(.94);transition:all .7s cubic-bezier(.2,.7,.2,1)}
.mz .wimg.on{opacity:1;transform:none}
.mz .pill{display:inline-block;padding:5px 14px;border-radius:999px;background:rgba(245,218,191,.14);color:var(--cream);font-size:12px;font-weight:700}
.mz .wimg h4{font-size:23px;margin:16px 0 22px;line-height:1.25}
.mz .rows{display:grid;gap:10px}
.mz .rows span{display:flex;justify-content:space-between;padding:13px 16px;border:1px solid var(--line);border-radius:12px;background:rgba(0,0,0,.18);font-size:14px;color:var(--mut)}
.mz .rows b{color:#6fe0cf;font-weight:600}

/* ---------- tools (horizontal scroll) ---------- */
.mz .hz{position:relative}
.mz .hzs{position:sticky;top:0;height:100vh;display:flex;flex-direction:column;justify-content:center;overflow:hidden}
.mz .hzs .head{margin-bottom:36px}
.mz .track{display:flex;gap:20px;padding:0 6vw;width:max-content;will-change:transform}
.mz .hc{width:min(380px,80vw);min-height:300px;padding:30px;display:flex;flex-direction:column;justify-content:space-between;border:1px solid var(--line);border-radius:26px;
    background:linear-gradient(160deg,rgba(245,218,191,.08),rgba(245,218,191,.015));transition:border-color .4s,transform .4s}
.mz .hc:hover{border-color:rgba(245,218,191,.4);transform:translateY(-8px)}
.mz .hc h3{font-size:22px;font-weight:700;margin-bottom:8px}.mz .hc p{color:var(--mut);font-size:15px}
.mz .big{font-size:56px;font-weight:800;letter-spacing:-.04em;background:var(--grad);-webkit-background-clip:text;background-clip:text;color:transparent}

/* ---------- mobile ---------- */
.mz .mobs{width:min(1100px,92%);margin:0 auto;display:grid;grid-template-columns:1fr 1fr;gap:60px;align-items:center}
.mz .mobs h2{font-size:clamp(30px,4vw,50px);font-weight:800;letter-spacing:-.03em;line-height:1.12;margin-bottom:16px}
.mz .mobs p{color:var(--mut);font-size:18px;margin-bottom:28px}
.mz .phone{width:290px;margin:0 auto;padding:46px 16px 20px;border:1px solid rgba(245,218,191,.3);border-radius:42px;background:linear-gradient(170deg,#0f2f2c,#071a19);
    box-shadow:0 50px 100px -30px rgba(217,86,106,.4),inset 0 0 0 6px #04100f;position:relative;display:grid;gap:12px;
    transform:translateY(calc(60px * (1 - var(--p,1)))) rotate(calc(6deg * (1 - var(--p,1))))}
.mz .phone .n{position:absolute;top:14px;left:50%;translate:-50%;width:90px;height:22px;border-radius:99px;background:#000}
.mz .inv{display:flex;justify-content:space-between;align-items:center;padding:14px;border:1px solid var(--line);border-radius:16px;background:var(--card);font-size:13px;color:var(--mut);line-height:1.4}
.mz .inv b{display:block;color:var(--tx);font-size:14px}
.mz .chk{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;border:1px solid var(--line);color:transparent;transition:all .5s cubic-bezier(.3,1.6,.5,1)}
.mz .inv.done{border-color:rgba(60,196,178,.5)}
.mz .inv.done .chk{background:#3cc4b2;color:#04201d;border-color:#3cc4b2;transform:scale(1.15) rotate(360deg)}

/* ---------- how ---------- */
.mz #how{padding:130px 0 90px}
.mz .tabs{display:flex;justify-content:center;gap:6px;flex-wrap:wrap;width:max-content;max-width:100%;margin:0 auto 30px;padding:6px;border:1px solid var(--line);border-radius:999px;background:var(--card)}
.mz .tab{padding:10px 22px;border:0;border-radius:999px;background:transparent;color:var(--mut);font:600 15px inherit;font-family:inherit;cursor:pointer;transition:all .3s}
.mz .tab[aria-selected=true]{background:var(--cream);color:#1a0b0e}
.mz .panel{display:none;max-width:760px;margin:0 auto;padding:34px;border:1px solid var(--line);border-radius:24px;background:var(--card);text-align:center}
.mz .panel.on{display:block;animation:mzin .6s cubic-bezier(.2,.7,.2,1)}
@keyframes mzin{from{opacity:0;transform:translateY(20px)}}
.mz .panel p{font-size:19px;margin-bottom:22px}
.mz .pv{display:grid;gap:10px;text-align:left}
.mz .pv span{display:flex;justify-content:space-between;padding:13px 16px;border:1px solid var(--line);border-radius:12px;background:rgba(0,0,0,.18);font-size:14px;color:var(--mut)}
.mz .pv b{color:var(--cream)}

/* ---------- testimonials ---------- */
.mz .tm{overflow:hidden;padding:10px 0 100px;mask-image:linear-gradient(90deg,transparent,#000 10%,#000 90%,transparent);-webkit-mask-image:linear-gradient(90deg,transparent,#000 10%,#000 90%,transparent)}
.mz .tm .row{display:flex;gap:18px;width:max-content;animation:mzmarq 70s linear infinite}
.mz .tc{width:340px;padding:26px;border:1px solid var(--line);border-radius:22px;background:var(--card);backdrop-filter:blur(8px)}
.mz .tc em{display:block;font-style:normal;font-size:16px;margin-bottom:16px}.mz .tc small{color:var(--mut)}

/* ---------- CTA ---------- */
.mz .cta{margin:0 auto 100px;width:min(1180px,92%);padding:90px 30px 0;text-align:center;border:1px solid var(--line);border-radius:36px;overflow:hidden;
    background:radial-gradient(ellipse at 50% 0,rgba(108,21,30,.65),transparent 70%),var(--card)}
.mz .cta h2{font-size:clamp(30px,4.6vw,56px);font-weight:800;letter-spacing:-.03em;line-height:1.1;max-width:760px;margin:0 auto 14px}
.mz .cta>p{color:var(--mut);font-size:18px;margin-bottom:30px}
.mz .cta .dash{margin-top:56px;max-width:620px;border-bottom:0;border-radius:20px 20px 0 0;transform:none}
.mz .cta .kpis{padding:18px 18px 8px}

/* ---------- footer ---------- */
.mz footer{padding:60px 0 34px;border-top:1px solid var(--line);background:rgba(0,0,0,.2)}
.mz .fgr{display:grid;grid-template-columns:2fr 1fr 1fr;gap:40px}
.mz .fdesc{color:var(--mut);margin-top:14px;max-width:320px}
.mz .fgr h4{font-size:14px;color:var(--cream);margin-bottom:14px}
.mz .fgr div>a:not(.logo){display:block;color:var(--mut);padding:4px 0;transition:color .2s,transform .2s}
.mz .fgr div>a:not(.logo):hover{color:var(--tx);transform:translateX(4px)}
.mz .cp{margin-top:44px;padding-top:22px;border-top:1px solid var(--line);color:var(--mut);font-size:14px;text-align:center}

/* ---------- responsive ---------- */
@media (max-width:900px){
    .mz .menu-toggle{display:block}
    .mz nav .wrap{flex-wrap:wrap}
    .mz nav .wrap>.btn{display:none}
    .mz .links{display:none;order:5;width:100%;flex-direction:column;padding:10px 0}
    .mz .links.open{display:flex}
    .mz nav .wrap{background:rgba(7,26,25,.75);border-color:var(--line);backdrop-filter:blur(18px);border-radius:26px}
    .mz .hero-content,.mz .wcols,.mz .mobs{grid-template-columns:1fr}
    .mz .hero{padding-top:130px}
    .mz .fgrid{grid-template-columns:1fr 1fr}
    .mz .pin,.mz .showcase-scroll{height:auto}
    .mz .pin>.stick,.mz .hzs{position:static;height:auto;padding:80px 0}
    .mz .wtext>div{opacity:1}
    .mz .wimgs{height:auto;display:grid;gap:14px}
    .mz .wimg{position:static;opacity:1;transform:none}
    .mz .track{width:auto;overflow-x:auto;padding-bottom:16px}
    .mz .mizan-pillars{grid-template-columns:1fr 1fr}
    .mz .fgr{grid-template-columns:1fr 1fr}
}
@media (max-width:600px){
    .mz .fgrid{grid-template-columns:1fr}
    .mz .dgrid{grid-template-columns:1fr}.mz .side{display:none}
    .mz .kpis{grid-template-columns:1fr}
    .mz .hero-product-body{grid-template-columns:1fr}.mz .hero-product-side{display:none}
    .mz .hero-float{left:8px}
}
@media (prefers-reduced-motion:reduce){
    .mz *,.mz *::before,.mz *::after{animation:none!important;transition:none!important}
    .mz .rv{opacity:1;transform:none;filter:none}
}
</style>

<div class="mz" id="mz">
<div class="aurora" aria-hidden="true"><i></i><i></i><i></i></div>
<div class="grid-bg" aria-hidden="true"></div>

<nav id="nav">
    <div class="wrap">
        <a class="logo" href="#top"><i></i>Mizan</a>
        <div class="links" id="navLinks">
            <a href="#features">Features</a>
            <a href="#why">Why Mizan</a>
            <a href="#explore">Tools</a>
            <a href="#how">How it works</a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard</a>
            @else
                <a href="{{ route('login') }}">Sign in</a>
            @endauth
        </div>
        <button class="menu-toggle" id="menuToggle" type="button" aria-controls="navLinks" aria-expanded="false" aria-label="Open navigation menu">
            <span class="menu-toggle-line menu-toggle-line--one" aria-hidden="true"></span>
            <span class="menu-toggle-line menu-toggle-line--two" aria-hidden="true"></span>
            <span class="menu-toggle-line menu-toggle-line--three" aria-hidden="true"></span>
        </button>
        <a class="btn" href="{{ route('setup') }}">Try it now</a>
    </div>
</nav>

<main>
<header class="hero" id="top">
    @if (is_file(public_path('videos/mizan-hero.mp4')))
        <video class="hero-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true">
            <source src="{{ asset('videos/mizan-hero.mp4') }}" type="video/mp4">
        </video>
    @endif
    <div class="hero-overlay"></div>
    <div class="wrap hero-content">
        <div class="hero-copy">
            <span class="hero-kicker rv"><i></i> Accounting, made clear</span>
            <h1 class="rv" style="--d:.1s">Clear books. <span class="gt">Ordered entries.</span> Faster decisions.</h1>
            <p class="sub rv" style="--d:.2s">A calmer way to run your finances. Keep sales, expenses, and Jordanian tax in one clear view.</p>

            <form class="hero-form rv" style="--d:.3s" method="POST" action="{{ route('subscribe') }}">
                @csrf
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="Your work email" aria-label="Email address">
                <button class="btn" type="submit">Request a follow-up</button>
            </form>
            <div class="ok" role="status">
                @if (session('ok')) {{ session('ok') }} @endif
                @error('email') <span class="err">{{ $message }}</span> @enderror
            </div>
            <a class="hero-secondary rv" style="--d:.4s" href="#showcase">Explore the dashboard <span aria-hidden="true">&rarr;</span></a>
            <p class="hero-note rv" style="--d:.5s">Made for Jordanian businesses <span>JOD</span><span>16% sales tax</span></p>
        </div>

        <div class="hero-visual rv" style="--d:.3s" id="heroVisual" aria-hidden="true">
            <div class="hero-orbit hero-orbit-one"></div>
            <div class="hero-orbit hero-orbit-two"></div>
            <div class="hero-product">
                <div class="hero-product-top">
                    <span class="hero-product-brand"><i></i>Mizan</span>
                    <span class="hero-product-period">This month</span>
                </div>
                <div class="hero-product-body">
                    <aside class="hero-product-side">
                        <span class="active"><i></i>Overview</span>
                        <span><i></i>Sales</span>
                        <span><i></i>Expenses</span>
                        <span><i></i>Reports</span>
                    </aside>
                    <div class="hero-product-main">
                        <div class="hero-product-heading"><div><small>MONDAY, NOVEMBER 23</small><h2>Good morning</h2></div><b>+</b></div>
                        <div class="hero-stats">
                            <div><small>Total revenue</small><strong>JOD 48,250</strong><em>+12.8%</em></div>
                            <div><small>Unpaid invoices</small><strong>JOD 6,840</strong><em class="quiet">4 awaiting</em></div>
                        </div>
                        <div class="hero-chart">
                            <div class="hero-chart-head"><div><small>Cash flow</small><strong>JOD 32,480</strong></div><span>Last 7 months</span></div>
                            <div class="hero-chart-grid">
                                <span style="--bar:42%"></span><span style="--bar:58%"></span><span style="--bar:48%"></span><span style="--bar:72%"></span><span style="--bar:62%"></span><span style="--bar:86%"></span><span style="--bar:100%"></span>
                            </div>
                            <div class="hero-chart-labels"><span>May</span><span>Jun</span><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span><span>Nov</span></div>
                        </div>
                        <div class="hero-invoices"><span>Recent activity</span><b>INV-1048 <small>Paid</small></b><b>INV-1047 <small>Review</small></b></div>
                    </div>
                </div>
            </div>
            <div class="hero-float"><span class="hero-float-check">&#10003;</span><span><small>Books are balanced</small><b>Everything looks good</b></span></div>
        </div>
    </div>
</header>

<section class="showcase-scroll pin" id="showcase" data-pin="showcase">
    <div class="stick">
        <div class="stage">
            <div class="showcase-copy">
                <span class="tag">Dashboard</span>
                <h2>Every number, <span class="gt">in its place.</span></h2>
                <p>Track sales, receivables, and tax in one clear view, then decide what to do next.</p>
            </div>
            <div class="dash" id="dash">
                <div class="bar"><b></b><b></b><b></b></div>
                <div class="dgrid">
                    <div class="side"><div class="on">Dashboard</div><div>Sales</div><div>Purchases</div><div>Journal</div><div>Sales tax</div></div>
                    <div class="kpis">
                        <div class="kpi"><small>Sales this month</small><h4>JOD 48,250</h4></div>
                        <div class="kpi"><small>Receivables due</small><h4>JOD 12,400</h4></div>
                        <div class="kpi"><small>Sales tax 16%</small><h4>JOD 6,120</h4></div>
                        <div class="chart" id="chart">
                            @foreach ([40, 62, 48, 80, 58, 92, 70] as $h)
                                <i style="--h:{{ $h }}%"></i>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="marq" aria-hidden="true">
    <div>
        @for ($i = 0; $i < 2; $i++)
            @foreach ($chips as $chip) <span>{{ $chip }}</span> @endforeach
        @endfor
    </div>
</div>

<section id="features">
    <div class="wrap">
        <div class="head rv">
            <span class="tag">Features</span>
            <h2>Accounting that is simple, <span class="gt">accurate and reliable</span></h2>
            <p>Everything your business needs to keep its books clean for auditors and tax authorities.</p>
        </div>
        <div class="fgrid">
            @foreach ($features as $i => $f)
                <div class="fc rv" style="--d:{{ ($i % 3) * 0.1 }}s">
                    <div class="ico"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $f[0] }}"></use></svg></div>
                    <h3>{{ $f[1] }}</h3>
                    <p>{{ $f[2] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="mizan-converge pin" id="converge" data-pin="converge">
    <div class="stick">
        <div class="wrap mizan-converge-inner">
            <span class="tag">Built for precision</span>
            <div class="mizan-word" id="mizanWord" data-word="MIZAN" aria-label="Mizan"></div>
            <p class="mizan-converge-sub">Every entry aligns as you scroll—from AI capture to balanced ledgers and aging clarity.</p>

            <div class="mizan-pillars" id="mizanPillars">
                <div class="mizan-pillar"><span class="mizan-badge">01</span><strong>AI Capture</strong></div>
                <div class="mizan-pillar"><span class="mizan-badge">02</span><strong>Approval</strong></div>
                <div class="mizan-pillar"><span class="mizan-badge">03</span><strong>Journal</strong></div>
                <div class="mizan-pillar"><span class="mizan-badge">04</span><strong>Aging</strong></div>
            </div>
        </div>
    </div>
</section>

<section class="why pin" id="why" data-pin="why" style="height:240vh">
    <div class="stick">
        <div class="wrap" style="width:min(1180px,92%)">
            <div class="head"><span class="tag">Why Mizan</span><h2>Controls built in, <span class="gt">not left to trust</span></h2></div>
            <div class="wcols">
                <div class="wtext" id="wt">
                    <div class="on"><h3>Simple and secure</h3><p>Amounts lock after approval. Any correction needs a written reason and is saved in the audit log.</p></div>
                    <div><h3>Track, collect, save</h3><p>Follow receivables, partial payments and customer statements from one place.</p></div>
                </div>
                <div class="wimgs">
                    <div class="wimg on" id="w1">
                        <span class="pill">Segregation of duties</span>
                        <h4>Whoever uploads an invoice can't approve it</h4>
                        <div class="rows"><span>Invoice INV-0042<b>Awaiting approval</b></span><span>Over JOD 5,000<b>Admin only</b></span></div>
                    </div>
                    <div class="wimg" id="w2">
                        <span class="pill">General ledger</span>
                        <h4>Sequential entries, no gaps</h4>
                        <div class="rows"><span>JE-0108<b>Posted</b></span><span>Void<b>Reversing entry</b></span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="explore">
    <div class="hz" id="hz" data-pin="hz">
        <div class="hzs">
            <div class="wrap" style="width:100%">
                <div class="head"><span class="tag">Tools</span><h2>Powerful tools for <span class="gt">smarter accounting</span></h2><p>From invoice review to the tax return, everything is ready.</p></div>
            </div>
            <div class="track" id="trk">
                @foreach ($tools as $t)
                    <div class="hc">
                        <div><div class="ico"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $t[0] }}"></use></svg></div><h3>{{ $t[1] }}</h3><p>{{ $t[2] }}</p></div>
                        <div class="big">{{ $t[3] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="mob pin" data-pin="mob" style="height:240vh">
    <div class="stick">
        <div class="mobs" id="mobs">
            <div>
                <h2>Approve invoices <span class="gt">from anywhere</span></h2>
                <p>Review pending invoices and approve them from your phone, with every step saved in the audit log.</p>
                <a class="btn" href="{{ route('setup') }}">Try it now</a>
            </div>
            <div class="phone" id="ph">
                <div class="n"></div>
                <div class="inv"><div><b>INV-0041</b>Al Nour Trading</div><div class="chk">✓</div></div>
                <div class="inv"><div><b>INV-0042</b>Horizon Co.</div><div class="chk">✓</div></div>
                <div class="inv"><div><b>INV-0043</b>Pioneers Bookstore</div><div class="chk">✓</div></div>
            </div>
        </div>
    </div>
</section>

<section id="how">
    <div class="wrap">
        <div class="head rv"><span class="tag">How it works</span><h2>Get started in <span class="gt">minutes, not weeks</span></h2></div>
        <div class="tabs rv" role="tablist" id="tabs">
            @foreach ($tabs as $i => $t)
                <button class="tab" role="tab" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" data-i="{{ $i }}">{{ $t[0] }}</button>
            @endforeach
        </div>
        @foreach ($tabs as $i => $t)
            <div class="panel {{ $i === 0 ? 'on' : '' }}" role="tabpanel">
                <p>{{ $t[1] }}</p>
                <div class="pv">
                    @foreach ($t[2] as $r) <span>{{ $r[0] }}<b>{{ $r[1] }}</b></span> @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>

<section style="padding-top:20px">
    <div class="wrap"><div class="head rv"><h2>What users say about <span class="gt">Mizan</span></h2></div></div>
    <div class="tm">
        <div class="row">
            @for ($i = 0; $i < 3; $i++)
                @foreach ($reviews as $r)
                    <div class="tc"><em>"{{ $r[0] }}"</em><small>— {{ $r[1] }}</small></div>
                @endforeach
            @endfor
        </div>
    </div>
</section>

<div class="cta" id="start">
    <h2 class="rv">Take control of your <span class="gt">company's books</span> today</h2>
    <p class="rv">Start with Mizan: no paperwork, no complexity.</p>
    <a class="btn light rv" href="{{ route('setup') }}">Start for free</a>
    <div class="dash">
        <div class="bar"><b></b><b></b><b></b></div>
        <div class="kpis">
            <div class="kpi"><small>Sales</small><h4>48,250</h4></div>
            <div class="kpi"><small>Expenses</small><h4>31,900</h4></div>
            <div class="kpi"><small>Net profit</small><h4>16,350</h4></div>
        </div>
    </div>
</div>
</main>

<footer>
    <div class="wrap">
        <div class="fgr">
            <div><a class="logo" href="#top"><i></i>Mizan</a><p class="fdesc">Accounting software for small and medium businesses in Jordan.</p></div>
            <div><h4>Company</h4><a href="#features">Features</a><a href="#why">Why Mizan</a><a href="#explore">Tools</a></div>
            <div><h4>Contact</h4><a href="mailto:raghadshinn1312@gmail.com">Email</a><a href="https://github.com/raghadshinn1">GitHub</a></div>
        </div>
        <div class="cp">© {{ date('Y') }} Mizan. All rights reserved.</div>
    </div>
</footer>
</div>

<script>
(function () {
    var root = document.getElementById('mz');
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var clamp = function (v, a, b) { return Math.min(b === undefined ? 1 : b, Math.max(a === undefined ? 0 : a, v)); };
    var desk = window.matchMedia('(min-width: 901px)');
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // progress (0..1) of a pinned section while it is stuck
    function prog(el) {
        if (!desk.matches || reduce) { return 1; }
        var r = el.getBoundingClientRect();
        return clamp(-r.top / Math.max(1, r.height - window.innerHeight));
    }
    function ease(t) { return 1 - Math.pow(1 - t, 3); }

    /* ---- nav ---- */
    var nav = $('#nav');
    var menuBtn = $('#menuToggle');
    var links = $('#navLinks');
    menuBtn.addEventListener('click', function () {
        var open = menuBtn.getAttribute('aria-expanded') === 'true';
        menuBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
        links.classList.toggle('open', !open);
    });
    $$('a', links).forEach(function (a) {
        a.addEventListener('click', function () {
            menuBtn.setAttribute('aria-expanded', 'false');
            links.classList.remove('open');
        });
    });

    /* ---- reveal on scroll ---- */
    var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (e) {
            if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
        });
    }, { threshold: 0.15 });
    $$('.rv').forEach(function (el) { io.observe(el); });

    /* ---- feature card spotlight ---- */
    $$('.fc').forEach(function (card) {
        card.addEventListener('mousemove', function (e) {
            var r = card.getBoundingClientRect();
            card.style.setProperty('--x', (e.clientX - r.left) + 'px');
            card.style.setProperty('--y', (e.clientY - r.top) + 'px');
        });
    });

    /* ---- hero 3D tilt ---- */
    var hv = $('#heroVisual');
    var hp = $('.hero-product');
    if (hv && hp && !reduce) {
        hv.addEventListener('mousemove', function (e) {
            var r = hv.getBoundingClientRect();
            var x = (e.clientX - r.left) / r.width - 0.5;
            var y = (e.clientY - r.top) / r.height - 0.5;
            hp.style.setProperty('--ry', (x * 12).toFixed(2));
            hp.style.setProperty('--rx', (-y * 10).toFixed(2));
        });
        hv.addEventListener('mouseleave', function () {
            hp.style.setProperty('--ry', 0);
            hp.style.setProperty('--rx', 0);
        });
    }

    /* ---- MIZAN letters ---- */
    var word = $('#mizanWord');
    var letters = [];
    if (word) {
        word.dataset.word.split('').forEach(function (ch, i) {
            var s = document.createElement('span');
            s.textContent = ch;
            s.dataset.x = ((i % 2 ? 1 : -1) * (120 + i * 70)).toString();
            s.dataset.y = ((i % 3 - 1) * 160).toString();
            s.dataset.r = ((i % 2 ? 1 : -1) * (25 + i * 8)).toString();
            word.appendChild(s);
            letters.push(s);
        });
    }

    /* ---- tabs ---- */
    var tabs = $$('.tab');
    var panels = $$('.panel');
    tabs.forEach(function (t) {
        t.addEventListener('click', function () {
            var i = +t.dataset.i;
            tabs.forEach(function (x, k) { x.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
            panels.forEach(function (p, k) { p.classList.toggle('on', k === i); });
        });
    });

    /* ---- horizontal scroll sizing ---- */
    var hz = $('#hz');
    var trk = $('#trk');
    function sizeHz() {
        if (!hz) { return; }
        if (!desk.matches) { hz.style.height = 'auto'; trk.style.transform = ''; return; }
        hz.style.height = (trk.scrollWidth - window.innerWidth + window.innerHeight + 80) + 'px';
    }

    /* ---- scroll driven updates ---- */
    var ticking = false;
    function update() {
        ticking = false;
        nav.classList.toggle('scrolled', window.scrollY > 30);

        var showcase = $('[data-pin=showcase]');
        var q = ease(clamp(prog(showcase) * 1.7));
        $('#dash').style.setProperty('--p', q);

        var conv = $('[data-pin=converge]');
        var pc = prog(conv);
        letters.forEach(function (s, i) {
            var t = ease(clamp(pc * 2 - i * 0.12));
            var k = 1 - t;
            s.style.transform = 'translate(' + (s.dataset.x * k) + 'px,' + (s.dataset.y * k) + 'px) rotate(' + (s.dataset.r * k) + 'deg)';
            s.style.opacity = t;
        });
        $('#mizanPillars').classList.toggle('in', pc > 0.5);

        var why = $('[data-pin=why]');
        var idx = prog(why) < 0.5 ? 0 : 1;
        if (desk.matches) {
            $$('#wt > div').forEach(function (d, i) { d.classList.toggle('on', i === idx); });
            $('#w1').classList.toggle('on', idx === 0);
            $('#w2').classList.toggle('on', idx === 1);
        }

        if (hz && desk.matches) {
            var ph = clamp(-hz.getBoundingClientRect().top / Math.max(1, hz.offsetHeight - window.innerHeight));
            trk.style.transform = 'translate3d(' + (-ph * (trk.scrollWidth - window.innerWidth + 60)) + 'px,0,0)';
        }

        var mob = $('[data-pin=mob]');
        var pm = prog(mob);
        $('#ph').style.setProperty('--p', ease(clamp(pm * 3)));
        $$('.inv', $('#ph')).forEach(function (el, i) {
            el.classList.toggle('done', pm > 0.35 + i * 0.18);
        });
    }
    function onScroll() {
        if (!ticking) { ticking = true; requestAnimationFrame(update); }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', function () { sizeHz(); onScroll(); });
    window.addEventListener('load', function () { sizeHz(); update(); });
    sizeHz();
    update();
})();
</script>
--}}