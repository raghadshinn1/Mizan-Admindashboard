@extends('layouts.app')

@section('title', 'Mizan — Clear accounting for your business')

@section('content')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600&display=swap" rel="stylesheet">

<style>
.ttl-root{--ttl-sans:"Inter Tight","Inter",ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;position:relative;min-height:var(--ttl-h);background:var(--ttl-page);color:var(--ttl-ink);font-family:var(--ttl-sans);font-size:15px;line-height:1.55;-webkit-font-smoothing:antialiased;overflow-x:clip;isolation:isolate}
.ttl-root *,.ttl-root *::before,.ttl-root *::after{box-sizing:border-box}
.ttl-root :where(button){font:inherit;color:inherit;background:none;border:0;padding:0;cursor:pointer}
.ttl-root :where(input){font:inherit;color:inherit}
.ttl-root :where(a){color:inherit;text-decoration:none}
.ttl-root :where(h1,h2,h3,p,ul,dl,dd){margin:0;padding:0}
.ttl-root :where(ul){list-style:none}
.ttl-root :where(button,a,input,[tabindex]):focus-visible{outline:2px solid var(--ttl-gold);outline-offset:2px;border-radius:6px}
.ttl-svg{display:block;max-width:none;flex:none}
.ttl-sentinel{position:absolute;top:0;left:0;width:1px;height:24px;pointer-events:none}
.ttl-wrap{width:100%;max-width:1200px;margin:0 auto;padding:0 24px;position:relative}
.ttl-gold{color:var(--ttl-gold)}
.ttl-h1{font-size:clamp(42px,7.2vw,92px);line-height:1;letter-spacing:-.04em;font-weight:400;text-align:center}
.ttl-h2{font-size:clamp(30px,4.4vw,52px);line-height:1.04;letter-spacing:-.035em;font-weight:400}
.ttl-h3{font-size:18px;line-height:1.25;letter-spacing:-.01em;font-weight:500}
.ttl-k{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--ttl-muted)}
.ttl-fine{font-size:12px;line-height:1.5;color:var(--ttl-muted)}
.ttl-mask{display:inline-block;overflow:hidden;vertical-align:top;padding-bottom:.08em;margin-bottom:-.08em}
.ttl-hero-word{display:inline-block;will-change:transform}

.ttl-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:44px;padding:0 22px;border-radius:999px;font-size:14px;font-weight:500;white-space:nowrap;transition:transform .25s cubic-bezier(.2,.8,.2,1),background-color .25s,box-shadow .25s,opacity .2s}
.ttl-btn:hover{transform:translateY(-1px)}
.ttl-btn:active{transform:translateY(0) scale(.98)}
.ttl-btn:disabled{opacity:.6;cursor:default;transform:none}
.ttl-btn-sm{height:36px;padding:0 16px;font-size:13px}
.ttl-btn-dark{background:var(--ttl-accent);color:var(--ttl-accent-ink)}
.ttl-btn-dark:hover{box-shadow:0 10px 24px -12px var(--ttl-accent)}
.ttl-btn-lilac{background:var(--ttl-lilac);color:var(--ttl-lilac-ink)}
.ttl-btn-ghost{border:1px solid var(--ttl-rule);background:var(--ttl-paper)}
.ttl-btn-glass{background:rgba(255,255,255,.42);color:var(--ttl-ink);border:1px solid rgba(255,255,255,.6);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
.ttl-btn[data-busy]{opacity:.8}
.ttl-link{font-size:13px;text-decoration:underline;text-underline-offset:3px;color:var(--ttl-muted)}
.ttl-link:hover{color:var(--ttl-ink)}

/* nav */
.ttl-nav{position:sticky;top:0;z-index:40;transition:background-color .35s,box-shadow .35s,backdrop-filter .35s}
.ttl-nav[data-scrolled]{background:color-mix(in srgb,var(--ttl-page) 82%,transparent);backdrop-filter:saturate(1.4) blur(14px);-webkit-backdrop-filter:saturate(1.4) blur(14px);box-shadow:0 1px 0 var(--ttl-rule)}
.ttl-nav-in{max-width:1200px;margin:0 auto;padding:0 24px;height:64px;display:flex;align-items:center;gap:28px;position:relative}
.ttl-brand{display:inline-flex;align-items:center;gap:10px;font-weight:600;font-size:16px;letter-spacing:-.02em}
.ttl-nav-links{display:flex;align-items:center;gap:6px;flex:1}
.ttl-nav-link{display:inline-flex;align-items:center;gap:4px;padding:8px 10px;border-radius:8px;font-size:14px;color:var(--ttl-ink);opacity:.82;transition:opacity .2s,background-color .2s}
.ttl-nav-link:hover,.ttl-nav-link[aria-expanded="true"]{opacity:1;background:color-mix(in srgb,var(--ttl-ink) 5%,transparent)}
.ttl-caret{transition:transform .3s}
.ttl-nav-link[aria-expanded="true"] .ttl-caret{transform:rotate(180deg)}
.ttl-nav-end{display:flex;align-items:center;gap:8px;margin-left:auto}
.ttl-prod{position:relative}
.ttl-prod-panel{position:absolute;top:calc(100% + 8px);left:-12px;width:360px;padding:8px;border-radius:16px;background:var(--ttl-paper);border:1px solid var(--ttl-rule);box-shadow:0 30px 60px -30px rgba(16,41,45,.35);opacity:0;visibility:hidden;transform:translateY(-6px) scale(.98);transform-origin:20% 0;transition:opacity .25s,transform .35s cubic-bezier(.2,.8,.2,1),visibility .25s}
.ttl-prod-panel::before{content:"";position:absolute;left:0;right:0;top:-12px;height:12px}
.ttl-prod-panel[data-open]{opacity:1;visibility:visible;transform:none}
.ttl-prod-item{display:flex;gap:12px;padding:12px;border-radius:10px;transition:background-color .2s}
.ttl-prod-item:hover{background:var(--ttl-page)}
.ttl-prod-item b{display:block;font-weight:500;font-size:14px}
.ttl-prod-item small{display:block;font-size:12.5px;color:var(--ttl-muted);line-height:1.4}
.ttl-prod-ic{display:grid;place-items:center;width:36px;height:36px;border-radius:10px;background:var(--ttl-page);color:var(--ttl-gold);flex:none}
.ttl-burger{display:none;width:40px;height:40px;place-items:center;border-radius:10px}
.ttl-sheet{display:none}
.ttl-progress{position:absolute;left:0;right:0;bottom:0;height:2px;background:var(--ttl-gold);transform:scaleX(0);transform-origin:0 50%;opacity:.9}

/* hero */
.ttl-hero{position:relative;padding:72px 0 0}
.ttl-hero-glow{position:absolute;left:50%;top:260px;width:min(1100px,120vw);height:640px;transform:translateX(-50%);background:radial-gradient(closest-side,color-mix(in srgb,var(--ttl-lilac) 70%,transparent),transparent 72%);opacity:.65;pointer-events:none;z-index:-1}
.ttl-hero-grid{position:absolute;inset:0 0 auto 0;height:560px;background-image:linear-gradient(var(--ttl-rule) 1px,transparent 1px),linear-gradient(90deg,var(--ttl-rule) 1px,transparent 1px);background-size:64px 64px;background-position:center -1px;-webkit-mask-image:radial-gradient(ellipse 60% 70% at 50% 0%,#000 30%,transparent 75%);mask-image:radial-gradient(ellipse 60% 70% at 50% 0%,#000 30%,transparent 75%);opacity:.55;pointer-events:none;z-index:-1}
.ttl-hero-head{display:flex;flex-direction:column;align-items:center;text-align:center}
.ttl-hero-text{max-width:560px;margin-top:22px;font-size:17px;color:var(--ttl-muted)}
.ttl-hero-ctas{display:flex;gap:10px;margin-top:28px;flex-wrap:wrap;justify-content:center}
.ttl-device-wrap{position:relative;max-width:1080px;margin:64px auto 0;padding:0 24px;perspective:1800px}
.ttl-device{transform-origin:50% 100%;will-change:transform}
.ttl-device-bezel{border-radius:22px;padding:10px;background:linear-gradient(160deg,#1b1f22,#0b0d0e);box-shadow:0 1px 0 rgba(255,255,255,.08) inset,0 50px 100px -40px rgba(16,41,45,.55),0 20px 40px -30px rgba(16,41,45,.4)}
.ttl-floats{position:absolute;inset:0;z-index:3;pointer-events:none}
.ttl-float{position:absolute;right:-28px;top:-36px}
.ttl-float-2{right:auto;top:auto;left:-72px;bottom:26px}
.ttl-float-2 .ttl-flow{width:300px}
.ttl-float-in{will-change:transform}
.ttl-flow{pointer-events:auto;width:332px;padding:12px;border-radius:12px;background:var(--ttl-deep);color:var(--ttl-deep-ink);box-shadow:0 24px 50px -24px rgba(0,0,0,.55);border:1px solid rgba(255,255,255,.06);animation:ttl-flash .9s cubic-bezier(.2,.8,.2,1)}
.ttl-flow-top{display:flex;flex-wrap:wrap;align-items:baseline;gap:6px;font-size:12px;color:var(--ttl-deep-muted);margin-bottom:10px}
.ttl-flow-top b{color:var(--ttl-deep-ink);font-weight:500;font-variant-numeric:tabular-nums}
.ttl-flow-top em{font-style:normal;color:var(--ttl-gold)}
.ttl-flow-row{display:flex;align-items:center;gap:8px}
.ttl-flow-chip{display:inline-flex;align-items:center;gap:6px;flex:0 1 auto;min-width:0;padding:7px 9px;border-radius:8px;background:rgba(255,255,255,.07);font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ttl-flow-chip i{width:16px;height:16px;border-radius:5px;background:var(--ttl-gold);flex:none}
.ttl-flow-chip-b i{background:var(--ttl-lilac)}
.ttl-flow-arrow{color:var(--ttl-deep-muted)}
.ttl-flow-arrow path{fill:none;stroke:currentColor;stroke-width:1.5;stroke-linecap:round}
.ttl-flow-arrow path:first-child{stroke-dasharray:3 4;animation:ttl-dash 1s linear infinite}
@keyframes ttl-dash{to{stroke-dashoffset:-14}}
@keyframes ttl-flash{from{box-shadow:0 0 0 2px var(--ttl-gold),0 24px 50px -24px rgba(0,0,0,.55)}}

/* dashboard */
.ttl-dash{display:grid;grid-template-columns:208px 1fr;height:600px;border-radius:13px;overflow:hidden;background:#10212d;color:#edf5f2;font-size:13px;border:1px solid rgba(161,214,198,.12);box-shadow:0 32px 90px -44px rgba(5,14,20,.8)}
.ttl-dash .ttl-side{background:#0b1823;border-right-color:rgba(171,205,193,.11)}
.ttl-dash .ttl-side-brand,.ttl-dash .ttl-crumbs b,.ttl-dash .ttl-h3,.ttl-dash .ttl-total,.ttl-dash .ttl-recent-head b,.ttl-dash .ttl-break-head b{color:#f1f7f4}
.ttl-dash .ttl-side-label,.ttl-dash .ttl-side-item,.ttl-dash .ttl-side-acc,.ttl-dash .ttl-side-foot,.ttl-dash .ttl-crumbs,.ttl-dash .ttl-k,.ttl-dash .ttl-delta,.ttl-dash .ttl-acc-kind,.ttl-dash .ttl-recent-text,.ttl-dash .ttl-break-head span,.ttl-dash .ttl-led-date{color:#8ca6a8}
.ttl-dash .ttl-side-item[data-on],.ttl-dash .ttl-side-acc[data-on]{background:#7bdcb01a;color:#ccebe2;box-shadow:0 0 0 1px rgba(123,220,176,.13)}
.ttl-dash .ttl-main{background:linear-gradient(145deg,#10222e 0%,#122431 58%,#0e1d28 100%)}
.ttl-dash .ttl-crumbs{border-bottom-color:rgba(171,205,193,.1)}
.ttl-dash .ttl-live{background:rgba(123,220,176,.1);color:#79d9ae}
.ttl-dash .ttl-seg{background:#09151f;border-color:rgba(171,205,193,.12)}
.ttl-dash .ttl-seg button{color:#91aaa9}
.ttl-dash .ttl-seg button[aria-selected="true"]{background:#1b3440;color:#eff7f4;box-shadow:0 1px 2px rgba(0,0,0,.25)}
.ttl-dash .ttl-accs{grid-template-columns:repeat(3,1fr)}
.ttl-dash .ttl-acc{background:linear-gradient(145deg,rgba(50,75,83,.72),rgba(20,43,54,.88));border-color:rgba(167,205,192,.13);box-shadow:inset 0 1px 0 rgba(255,255,255,.025)}
.ttl-dash .ttl-acc:hover,.ttl-dash .ttl-acc[data-on]{border-color:rgba(123,220,176,.42);box-shadow:0 16px 30px -24px rgba(123,220,176,.35)}
.ttl-dash .ttl-acc-top{color:#a7bdba}
.ttl-dash .ttl-acc-bal{color:#f3faf7;font-size:20px}
.ttl-dash .ttl-recent,.ttl-dash .ttl-break{border-top:0}
.ttl-dash .ttl-recent-row{border-top-color:rgba(171,205,193,.08)}
.ttl-dash .ttl-led-amt{color:#b6cbc6}
.ttl-dash .ttl-led-amt[data-in]{color:#79d9ae}
.ttl-dash .ttl-spark-svg{height:90px}
.ttl-dash .ttl-spark-svg path[data-sp="line"]{stroke:#79d9ae}
.ttl-dash .ttl-spark-svg stop:first-child{stop-color:#79d9ae}
.ttl-dash .ttl-spark-svg stop:last-child{stop-color:#79d9ae}
.ttl-dash .ttl-break .ttl-bar span{height:11px;box-shadow:0 0 18px rgba(123,220,176,.08)}
.ttl-dash .ttl-recent-head .ttl-link{color:#79d9ae}
.ttl-dash-head{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:2px 0 14px}
.ttl-dash-greet small{display:block;font-size:8px;color:#78979a;letter-spacing:.08em}
.ttl-dash-greet h3{margin:3px 0 0;font-size:16px;font-weight:500;color:#edf7f3}
.ttl-dash-actions{display:flex;align-items:center;gap:7px}
.ttl-dash-actions button{display:grid;place-items:center;width:28px;height:28px;border:1px solid rgba(170,205,193,.12)!important;border-radius:7px;background:rgba(255,255,255,.035)!important;color:#b7cbc6!important;font-size:16px}
.ttl-dash-search{display:flex;align-items:center;width:190px;height:28px;padding:0 9px;border:1px solid rgba(170,205,193,.1);border-radius:7px;background:rgba(6,18,27,.35);color:#719194;font-size:12px}
.ttl-dash-search em{margin-left:6px;font-style:normal;color:#6f898b;font-size:9px}
.ttl-crumbs-ref{display:none}
.ttl-dash .ttl-view{padding-top:10px}
.ttl-ov-ref{align-items:flex-end!important}
.ttl-ov-ref>div:first-child{min-width:220px}
.ttl-total-ref{font-size:31px!important;margin-top:2px!important}
.ttl-dash .ttl-spark{max-width:290px}
.ttl-dash .ttl-spark-svg{height:78px}
.ttl-dash .ttl-accs-ref{gap:8px;margin-top:12px}
.ttl-dash .ttl-accs-ref .ttl-acc{min-height:92px;padding:10px;background:linear-gradient(145deg,rgba(45,78,86,.78),rgba(20,48,59,.92))}
.ttl-dash .ttl-accs-ref .ttl-acc-bal{font-size:17px}
.ttl-dash-mid{display:grid;grid-template-columns:1.15fr .85fr;gap:10px;margin-top:10px}
.ttl-dash .ttl-recent-ref{margin-top:0;min-height:150px;padding:11px;border:1px solid rgba(170,205,193,.1);border-radius:10px;background:rgba(8,22,31,.28)}
.ttl-dash .ttl-recent-row{grid-template-columns:48px 1fr auto;padding:6px 0;font-size:10px}
.ttl-dash .ttl-break-ref{margin-top:0!important;min-height:150px;padding:11px;border:1px solid rgba(170,205,193,.1);border-radius:10px;background:rgba(8,22,31,.28)}
.ttl-dash .ttl-break-ref .ttl-bar{margin-top:18px}
.ttl-dash .ttl-break-ref .ttl-legend{gap:4px 8px;margin-top:14px;font-size:9px}
.ttl-device-bezel{background:linear-gradient(145deg,#101d28,#071019)!important;border:1px solid rgba(184,220,206,.1)!important}
.ttl-flow{background:linear-gradient(145deg,#18313c,#10242f)!important;border-color:rgba(179,223,209,.1)!important}
.ttl-flow-chip{background:rgba(255,255,255,.06)!important}
.ttl-flow-chip i{background:#79d9ae!important}
.ttl-flow-chip-b i{background:#a8b8ef!important}
.ttl-side{background:color-mix(in srgb,var(--ttl-page) 70%,var(--ttl-paper));border-right:1px solid var(--ttl-rule);padding:16px 10px;display:flex;flex-direction:column;gap:2px;overflow:hidden}
.ttl-side-brand{display:flex;align-items:center;gap:8px;font-weight:600;font-size:12.5px;padding:2px 8px 14px}
.ttl-side-label{font-size:10.5px;letter-spacing:.07em;text-transform:uppercase;color:var(--ttl-muted);padding:12px 8px 6px}
.ttl-side-item,.ttl-side-acc{display:flex;align-items:center;gap:9px;width:100%;padding:7px 8px;border-radius:7px;text-align:left;color:var(--ttl-muted);transition:background-color .2s,color .2s}
.ttl-side-item:hover,.ttl-side-acc:hover{background:color-mix(in srgb,var(--ttl-ink) 5%,transparent);color:var(--ttl-ink)}
.ttl-side-item[data-on],.ttl-side-acc[data-on]{background:var(--ttl-paper);color:var(--ttl-ink);box-shadow:0 1px 2px rgba(16,41,45,.08),0 0 0 1px var(--ttl-rule)}
.ttl-side-acc i{width:8px;height:8px;border-radius:3px;flex:none}
.ttl-side-acc span{flex:1}
.ttl-side-acc small{font-variant-numeric:tabular-nums;font-size:11.5px}
.ttl-side-foot{margin-top:auto;display:flex;align-items:center;gap:9px;padding:7px 8px;color:var(--ttl-muted);font-size:12.5px}
.ttl-main{position:relative;padding:18px 26px;overflow:hidden;display:flex;flex-direction:column;min-width:0}
.ttl-crumbs{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--ttl-muted);padding-bottom:14px;border-bottom:1px solid var(--ttl-rule)}
.ttl-crumbs b{color:var(--ttl-ink);font-weight:500}
.ttl-live{margin-left:auto;display:inline-flex;align-items:center;gap:6px;padding:3px 9px;border-radius:999px;background:color-mix(in srgb,var(--ttl-good) 10%,transparent);color:var(--ttl-good);font-size:11px}
.ttl-live i{width:6px;height:6px;border-radius:50%;background:currentColor;animation:ttl-pulse 1.8s ease-in-out infinite}
@keyframes ttl-pulse{50%{opacity:.25}}
.ttl-tabs-sm{display:none}
.ttl-view{padding-top:18px;flex:1;min-height:0;display:flex;flex-direction:column;animation:ttl-in .55s cubic-bezier(.2,.8,.2,1)}
@keyframes ttl-in{from{opacity:0;transform:translateY(10px);filter:blur(4px)}}
.ttl-ov-head{display:flex;justify-content:space-between;gap:24px;align-items:flex-start}
.ttl-ov-head .ttl-k{margin-top:14px}
.ttl-total{font-size:clamp(26px,3.4vw,38px);letter-spacing:-.03em;font-variant-numeric:tabular-nums;line-height:1.15;margin-top:2px}
.ttl-delta{font-size:12px;color:var(--ttl-muted);margin-top:4px}
.ttl-delta span{color:var(--ttl-good);font-weight:500}
.ttl-spark{display:flex;flex-direction:column;align-items:flex-end;gap:10px;flex:1;max-width:320px}
.ttl-spark-svg{width:100%;height:84px}
.ttl-seg{display:inline-flex;padding:3px;border-radius:9px;background:var(--ttl-page);border:1px solid var(--ttl-rule)}
.ttl-seg button{padding:4px 10px;border-radius:6px;font-size:11.5px;color:var(--ttl-muted);transition:background-color .25s,color .25s,box-shadow .25s}
.ttl-seg button[aria-selected="true"]{background:var(--ttl-paper);color:var(--ttl-ink);box-shadow:0 1px 2px rgba(16,41,45,.12)}
.ttl-accs{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:18px}
.ttl-acc{display:flex;flex-direction:column;gap:3px;text-align:left;padding:12px;border-radius:10px;border:1px solid var(--ttl-rule);background:var(--ttl-paper);transition:border-color .25s,transform .3s cubic-bezier(.2,.8,.2,1),box-shadow .3s,opacity .3s}
.ttl-acc:hover{transform:translateY(-2px);border-color:color-mix(in srgb,var(--ttl-ink) 25%,transparent);box-shadow:0 14px 26px -18px rgba(16,41,45,.4)}
.ttl-acc[data-on]{border-color:var(--ttl-gold);box-shadow:0 0 0 3px color-mix(in srgb,var(--ttl-gold) 18%,transparent)}
.ttl-acc[data-dim]{opacity:.5}
.ttl-acc-top{display:flex;align-items:center;gap:7px;font-size:12px;color:var(--ttl-muted)}
.ttl-acc-top i{width:8px;height:8px;border-radius:3px}
.ttl-acc-go{margin-left:auto;opacity:0;transform:translateX(-4px);transition:opacity .25s,transform .25s}
.ttl-acc:hover .ttl-acc-go{opacity:1;transform:none}
.ttl-acc-bal{font-size:15px;font-variant-numeric:tabular-nums;letter-spacing:-.01em}
.ttl-acc-kind{font-size:11px;color:var(--ttl-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ttl-recent{margin-top:16px;display:flex;flex-direction:column}
.ttl-recent-head{display:flex;justify-content:space-between;align-items:center;padding-bottom:6px;font-size:12.5px}
.ttl-recent-head b{font-weight:500}
.ttl-recent-row{display:grid;grid-template-columns:56px 1fr auto;gap:12px;align-items:center;padding:7px 0;border-top:1px solid var(--ttl-rule);font-size:12px;animation:ttl-in .45s cubic-bezier(.2,.8,.2,1) both}
.ttl-recent-text{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ttl-break{margin-top:auto;padding-top:16px}
.ttl-break-head{display:flex;flex-direction:column;gap:2px;margin-bottom:10px}
.ttl-break-head b{font-weight:500;font-size:13px}
.ttl-break-head span{font-size:11.5px;color:var(--ttl-muted)}
.ttl-bar{position:relative;display:flex;gap:3px;height:12px}
.ttl-bar span{display:block;height:100%;border-radius:3px;min-width:3px;transition:opacity .3s,transform .3s;outline-offset:2px}
.ttl-bar span:hover,.ttl-bar span:focus-visible{transform:scaleY(1.35)}
.ttl-bar span[data-dim]{opacity:.3}
.ttl-bar-lg{height:16px}
.ttl-tip{position:absolute;bottom:calc(100% + 8px);transform:translateX(-50%);padding:5px 9px;border-radius:7px;background:var(--ttl-ink);color:var(--ttl-paper);font-size:11px;font-style:normal;white-space:nowrap;pointer-events:none;animation:ttl-in .25s}
.ttl-legend{display:flex;flex-wrap:wrap;gap:6px 16px;margin-top:10px;font-size:11.5px;color:var(--ttl-muted)}
.ttl-legend span{display:inline-flex;align-items:center;gap:6px}
.ttl-legend i{width:8px;height:8px;border-radius:3px}

.ttl-move .ttl-h3,.ttl-act .ttl-h3{margin-bottom:14px}
.ttl-form{display:flex;flex-direction:column;gap:12px;max-width:520px}
.ttl-pick{display:grid;grid-template-columns:1fr auto 1fr;gap:10px;align-items:center}
.ttl-pick-col{display:flex;flex-direction:column;gap:6px}
.ttl-pill{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 10px;border-radius:8px;border:1px solid var(--ttl-rule);font-size:12.5px;transition:border-color .2s,background-color .2s,box-shadow .2s}
.ttl-pill small{color:var(--ttl-muted);font-variant-numeric:tabular-nums}
.ttl-pill[aria-pressed="true"]{border-color:var(--ttl-ink);background:color-mix(in srgb,var(--ttl-gold) 8%,var(--ttl-paper));box-shadow:0 0 0 1px var(--ttl-ink) inset}
.ttl-swap{display:grid;place-items:center;width:32px;height:32px;margin-top:18px;border-radius:50%;border:1px solid var(--ttl-rule);transition:transform .4s cubic-bezier(.2,.8,.2,1)}
.ttl-swap:hover{transform:rotate(180deg)}
.ttl-field{display:flex;flex-direction:column;gap:6px}
.ttl-amt{display:flex;align-items:center;gap:4px;border-bottom:1px solid var(--ttl-rule);padding:2px 0 6px;transition:border-color .2s}
.ttl-amt:focus-within{border-color:var(--ttl-ink)}
.ttl-amt b{font-weight:400;font-size:26px;color:var(--ttl-muted)}
.ttl-amt input{border:0;outline:0;background:none;font-size:26px;letter-spacing:-.02em;width:100%;font-variant-numeric:tabular-nums;padding:0}
.ttl-chips{display:flex;gap:6px;flex-wrap:wrap}
.ttl-chips button{padding:5px 10px;border-radius:999px;background:var(--ttl-page);font-size:12px;border:1px solid var(--ttl-rule);transition:background-color .2s}
.ttl-chips button:hover{background:var(--ttl-paper)}
.ttl-memo{border:1px solid var(--ttl-rule);border-radius:8px;padding:8px 10px;font-size:12.5px;background:var(--ttl-paper);outline:0}
.ttl-memo:focus{border-color:var(--ttl-ink)}
.ttl-form .ttl-btn{align-self:flex-start;height:40px}
.ttl-err{font-size:12.5px;color:#b3412e}
.ttl-review{display:flex;flex-direction:column;gap:14px;max-width:460px;animation:ttl-in .5s cubic-bezier(.2,.8,.2,1)}
.ttl-route{display:flex;align-items:center;gap:12px;font-size:13px}
.ttl-route span{padding:6px 10px;border-radius:8px;background:var(--ttl-page);border:1px solid var(--ttl-rule)}
.ttl-route-line{color:var(--ttl-gold)}
.ttl-route-line path{stroke-dasharray:4 4;animation:ttl-dash .8s linear infinite}
.ttl-review-amt{font-size:34px;letter-spacing:-.03em;font-variant-numeric:tabular-nums}
.ttl-dl{display:flex;flex-direction:column;border-top:1px solid var(--ttl-rule)}
.ttl-dl div{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid var(--ttl-rule);font-size:12.5px}
.ttl-dl dt{color:var(--ttl-muted)}
.ttl-dl dd{font-variant-numeric:tabular-nums}
.ttl-row{display:flex;gap:8px}
.ttl-row .ttl-btn{height:40px}
.ttl-done{display:flex;align-items:center;flex-wrap:wrap;gap:10px;font-weight:500}
.ttl-done-ic{display:grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--ttl-good);color:#fff;animation:ttl-pop .5s cubic-bezier(.3,1.6,.5,1)}
@keyframes ttl-pop{from{transform:scale(.3);opacity:0}}
.ttl-act{display:flex;flex-direction:column;min-height:0;flex:1}
.ttl-act-head{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
.ttl-ledger{overflow:auto;flex:1;min-height:0;border-top:1px solid var(--ttl-rule);scrollbar-width:thin}
.ttl-ledger li{display:grid;grid-template-columns:64px 1fr auto 130px;align-items:center;gap:12px;padding:11px 2px;border-bottom:1px solid var(--ttl-rule);animation:ttl-in .45s cubic-bezier(.2,.8,.2,1) both}
.ttl-ledger li:nth-child(2){animation-delay:.04s}
.ttl-ledger li:nth-child(3){animation-delay:.08s}
.ttl-ledger li:nth-child(4){animation-delay:.12s}
.ttl-ledger li:nth-child(n+5){animation-delay:.16s}
.ttl-led-date{color:var(--ttl-muted);font-size:12px}
.ttl-led-text{display:flex;flex-direction:column;min-width:0}
.ttl-led-text small{color:var(--ttl-muted);font-size:11px}
.ttl-led-status{font-size:11px;padding:2px 8px;border-radius:999px;background:var(--ttl-page);color:var(--ttl-muted)}
.ttl-led-status[data-s="Settled"]{background:color-mix(in srgb,var(--ttl-good) 10%,transparent);color:var(--ttl-good)}
.ttl-led-status[data-s="Pending"]{background:color-mix(in srgb,var(--ttl-gold) 14%,transparent);color:var(--ttl-gold)}
.ttl-led-amt{text-align:right;font-variant-numeric:tabular-nums}
.ttl-led-amt[data-in]{color:var(--ttl-good)}
.ttl-led-empty{display:block!important;color:var(--ttl-muted);padding:20px 2px}

/* sections */
.ttl-sec{position:relative;padding:120px 0}
.ttl-split{display:grid;grid-template-columns:200px 1fr;gap:40px}
.ttl-label{display:flex;align-items:center;gap:10px;font-size:13px;color:var(--ttl-gold);height:max-content;padding-top:8px}
.ttl-label::before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor;box-shadow:0 0 0 0 currentColor;animation:ttl-ping 2.4s ease-out infinite}
@keyframes ttl-ping{0%{box-shadow:0 0 0 0 color-mix(in srgb,var(--ttl-gold) 50%,transparent)}80%,100%{box-shadow:0 0 0 8px transparent}}
.ttl-benefits{border-bottom:1px solid var(--ttl-rule)}
.ttl-benefits-text{font-size:clamp(22px,2.7vw,32px);line-height:1.3;letter-spacing:-.02em;max-width:820px}
.ttl-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin-top:80px;max-width:820px}
.ttl-stat{position:relative;display:flex;flex-direction:column;gap:6px;padding-top:18px}
.ttl-stat-rule{position:absolute;top:0;left:0;right:0;height:1px;background:var(--ttl-ink);opacity:.25;transform-origin:0 50%}
.ttl-stat b{font-size:clamp(40px,5vw,60px);font-weight:400;letter-spacing:-.04em;line-height:1;font-variant-numeric:tabular-nums}
.ttl-stat span:last-child{font-size:12.5px;color:var(--ttl-muted)}

/* features */
.ttl-feats{background:color-mix(in srgb,var(--ttl-page) 60%,var(--ttl-rule));}
.ttl-feat-label{margin-bottom:24px}
.ttl-feat-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:80px}
.ttl-stage-col{position:relative}
.ttl-stage{position:sticky;top:calc(50vh - 260px);height:520px;border-radius:14px;overflow:hidden;background:var(--ttl-paper);box-shadow:0 1px 0 var(--ttl-rule),0 40px 80px -50px rgba(16,41,45,.35);transition:background-color .7s}
.ttl-stage[data-scene="1"]{background:var(--ttl-deep)}
.ttl-stage-layer{position:absolute;inset:0;opacity:0;visibility:hidden;transform:translateY(24px) scale(.97);filter:blur(6px);transition:opacity .6s,transform .8s cubic-bezier(.2,.8,.2,1),filter .6s,visibility .6s}
.ttl-stage-layer[data-on]{opacity:1;visibility:visible;transform:none;filter:none}
.ttl-stage-count{position:absolute;left:18px;bottom:14px;font-size:11.5px;letter-spacing:.06em;color:var(--ttl-muted);font-variant-numeric:tabular-nums;transition:color .6s}
.ttl-stage[data-scene="1"] .ttl-stage-count{color:var(--ttl-deep-muted)}
.ttl-stage-count b{color:var(--ttl-gold);font-weight:500}
.ttl-feat-copy{display:flex;flex-direction:column}
.ttl-feat{min-height:72vh;display:flex;flex-direction:column;justify-content:center;gap:12px;opacity:.35;transition:opacity .5s}
.ttl-feat[data-on]{opacity:1}
.ttl-feat-n{font-size:12px;color:var(--ttl-gold);letter-spacing:.08em}
.ttl-feat-title{font-size:clamp(22px,2.4vw,28px);letter-spacing:-.02em;font-weight:400}
.ttl-feat p{color:var(--ttl-muted);max-width:420px}
.ttl-feat-inline{display:none}
.ttl-scene{position:absolute;inset:0;display:grid;place-items:center;padding:28px}

.ttl-setup-card{position:relative;width:min(400px,100%);padding:16px;border-radius:14px;background:var(--ttl-paper);border:1px solid var(--ttl-rule);box-shadow:0 24px 50px -30px rgba(16,41,45,.35)}
.ttl-setup-head{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px}
.ttl-setup-head span{display:flex;flex-direction:column}
.ttl-setup-head b{font-weight:500;font-size:14px}
.ttl-setup-head small{font-size:11.5px;color:var(--ttl-muted)}
.ttl-setup-list{display:flex;flex-direction:column;gap:6px}
.ttl-setup-list button{display:flex;align-items:center;gap:10px;width:100%;padding:10px;border-radius:10px;border:1px solid var(--ttl-rule);font-size:13px;text-align:left;transition:border-color .35s,background-color .35s}
.ttl-setup-list button[data-on]{border-color:color-mix(in srgb,var(--ttl-good) 35%,transparent);background:color-mix(in srgb,var(--ttl-good) 5%,var(--ttl-paper))}
.ttl-setup-ic{display:grid;place-items:center;width:28px;height:28px;border-radius:8px;background:var(--ttl-page);color:var(--ttl-gold);flex:none}
.ttl-tick{margin-left:auto;display:grid;place-items:center;width:22px;height:22px;border-radius:50%;border:1.5px solid var(--ttl-rule);color:transparent;transition:background-color .3s,border-color .3s,color .3s,transform .45s cubic-bezier(.3,1.6,.5,1)}
.ttl-setup-list button[data-on] .ttl-tick{background:var(--ttl-good);border-color:var(--ttl-good);color:#fff;transform:scale(1.08)}
.ttl-setup-list button[data-last]{border-style:dashed}
.ttl-setup-foot{display:flex;align-items:center;gap:10px;margin-top:12px;font-size:11.5px;color:var(--ttl-muted);font-variant-numeric:tabular-nums}
.ttl-meter{flex:1;height:4px;border-radius:2px;background:var(--ttl-page);overflow:hidden}
.ttl-meter i{display:block;height:100%;background:var(--ttl-good);border-radius:2px;transition:width .5s cubic-bezier(.2,.8,.2,1)}
.ttl-cursor{position:absolute;right:-30px;top:42%;transition:transform 1.1s cubic-bezier(.6,0,.2,1);pointer-events:none;filter:drop-shadow(0 4px 6px rgba(0,0,0,.2))}
.ttl-cursor[data-at]{transform:translate(-80px,82px)}
.ttl-cursor[data-click]{animation:ttl-click .35s .1s}
@keyframes ttl-click{50%{scale:.8}}

.ttl-scene-phone{overflow:hidden;color:var(--ttl-deep-ink)}
.ttl-bokeh{position:absolute;inset:-20%;background:radial-gradient(circle at 18% 30%,color-mix(in srgb,var(--ttl-gold) 55%,transparent) 0,transparent 18%),radial-gradient(circle at 82% 22%,color-mix(in srgb,var(--ttl-lilac) 40%,transparent) 0,transparent 14%),radial-gradient(circle at 70% 80%,color-mix(in srgb,var(--ttl-gold) 30%,transparent) 0,transparent 20%),radial-gradient(circle at 30% 85%,rgba(255,255,255,.12) 0,transparent 10%);filter:blur(18px);animation:ttl-drift 14s ease-in-out infinite alternate}
@keyframes ttl-drift{to{transform:translate(4%,-3%) scale(1.06)}}
.ttl-phone{position:relative;width:212px;height:420px;padding:9px;border-radius:38px;background:linear-gradient(150deg,#2b3134,#0c0e0f 60%);box-shadow:0 0 0 1px rgba(255,255,255,.08) inset,0 40px 70px -20px rgba(0,0,0,.65);transform:perspective(1100px) rotateY(-14deg) rotateX(6deg) rotateZ(4deg);transition:transform 1s cubic-bezier(.2,.8,.2,1)}
.ttl-stage-layer[data-on] .ttl-phone,.ttl-feat[data-on] .ttl-phone{transform:perspective(1100px) rotateY(-8deg) rotateX(4deg) rotateZ(2deg)}
.ttl-phone-screen{position:relative;height:100%;border-radius:30px;overflow:hidden;background:linear-gradient(180deg,color-mix(in srgb,var(--ttl-deep) 80%,#000),var(--ttl-deep));padding:16px 14px;display:flex;flex-direction:column;gap:8px}
.ttl-phone-status{display:flex;justify-content:space-between;align-items:center;font-size:10px;opacity:.8;margin-bottom:6px}
.ttl-phone-status i{width:46px;height:14px;border-radius:999px;background:#000;position:absolute;left:50%;top:10px;transform:translateX(-50%)}
.ttl-phone-k{font-size:9.5px;letter-spacing:.08em;text-transform:uppercase;color:var(--ttl-deep-muted);margin-top:8px}
.ttl-phone-bal{font-size:28px;letter-spacing:-.03em;font-variant-numeric:tabular-nums}
.ttl-phone-chart{width:100%;height:48px}
.ttl-phone-card{display:flex;flex-direction:column;padding:10px;border-radius:12px;background:rgba(255,255,255,.07);font-size:10.5px;color:var(--ttl-deep-muted)}
.ttl-phone-card b{font-size:15px;color:var(--ttl-deep-ink);font-weight:500;font-variant-numeric:tabular-nums}
.ttl-phone-btn{margin-top:auto;padding:11px;border-radius:12px;background:var(--ttl-gold);color:#fff;font-size:12px;font-weight:500;transition:transform .2s,filter .2s}
.ttl-phone-btn:hover{filter:brightness(1.08)}
.ttl-phone-btn:active{transform:scale(.97)}
.ttl-phone-sheet{position:absolute;left:6px;right:6px;bottom:6px;padding:10px 14px 16px;border-radius:24px;background:var(--ttl-paper);color:var(--ttl-ink);display:flex;flex-direction:column;gap:10px;transform:translateY(110%);transition:transform .55s cubic-bezier(.2,.9,.2,1);box-shadow:0 -10px 30px rgba(0,0,0,.3)}
.ttl-phone-sheet[data-open]{transform:none}
.ttl-phone-grip{width:34px;height:4px;border-radius:2px;background:var(--ttl-rule);margin:0 auto 4px}
.ttl-phone-sheet b{font-size:12.5px;font-weight:500}
.ttl-phone-amt{font-size:22px;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.ttl-phone-sheet button{padding:10px;border-radius:12px;background:var(--ttl-accent);color:var(--ttl-accent-ink);font-size:12px}
.ttl-phone-sent{display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;padding:4px 0}
.ttl-phone-sent small{font-size:11px;color:var(--ttl-muted)}
.ttl-phone-sent button{align-self:stretch;margin-top:6px}
.ttl-chipfloat{position:absolute;display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.14);backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);font-size:11.5px;color:var(--ttl-deep-ink);animation:ttl-bob 5s ease-in-out infinite;z-index:2}
.ttl-chipfloat svg{color:var(--ttl-gold)}
.ttl-chipfloat-a{left:6%;top:12%}
.ttl-chipfloat-b{right:6%;bottom:16%;animation-delay:-2.5s}
@keyframes ttl-bob{50%{transform:translateY(-8px)}}

.ttl-range{-webkit-appearance:none;appearance:none;width:100%;height:4px;border-radius:2px;background:linear-gradient(90deg,var(--ttl-gold) var(--ttl-fill,50%),var(--ttl-rule) var(--ttl-fill,50%));outline-offset:6px;cursor:pointer}
.ttl-range::-webkit-slider-thumb{-webkit-appearance:none;width:18px;height:18px;border-radius:50%;background:var(--ttl-paper);border:2px solid var(--ttl-gold);box-shadow:0 2px 6px rgba(0,0,0,.2);transition:transform .2s}
.ttl-range::-webkit-slider-thumb:hover{transform:scale(1.15)}
.ttl-range::-moz-range-thumb{width:16px;height:16px;border-radius:50%;background:var(--ttl-paper);border:2px solid var(--ttl-gold)}
.ttl-range-lg{height:6px;border-radius:3px}

.ttl-rep-card{position:relative;width:min(420px,100%);padding:18px;border-radius:14px;background:var(--ttl-paper);border:1px solid var(--ttl-rule);box-shadow:0 30px 60px -36px rgba(16,41,45,.4);z-index:1}
.ttl-rep-back{position:absolute;width:min(420px,80%);height:280px;transform:translate(46px,-34px) rotate(3deg);opacity:.6;z-index:0;box-shadow:none}
.ttl-stage-layer[data-on] .ttl-rep-back{animation:ttl-fan .9s .1s cubic-bezier(.2,.8,.2,1) both}
@keyframes ttl-fan{from{transform:translate(0,0) rotate(0)}}
.ttl-rep-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.ttl-rep-head b{font-weight:500}
.ttl-rep-total{font-size:28px;letter-spacing:-.03em;font-variant-numeric:tabular-nums;margin:2px 0 14px}
.ttl-rep-row{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:16px}
.ttl-rep-row div{display:flex;flex-direction:column;gap:2px;padding:8px;border-radius:8px;border:1px solid var(--ttl-rule);font-size:11px;color:var(--ttl-muted)}
.ttl-rep-row span{display:inline-flex;align-items:center;gap:5px}
.ttl-rep-row i{width:7px;height:7px;border-radius:2px}
.ttl-rep-row b{color:var(--ttl-ink);font-size:13px;font-weight:500;font-variant-numeric:tabular-nums}

/* coverage */
.ttl-cov{border-top:1px solid var(--ttl-rule)}
.ttl-cov-title{max-width:780px}
.ttl-cov-items{display:grid;grid-template-columns:repeat(4,1fr);gap:0;margin-top:56px;border-top:1px solid var(--ttl-rule)}
.ttl-cov-item{display:flex;flex-direction:column;gap:2px;padding:22px 20px 22px 0;font-size:13px}
.ttl-cov-item + .ttl-cov-item{padding-left:20px;border-left:1px solid var(--ttl-rule)}
.ttl-cov-item b{font-weight:500;margin-top:14px}
.ttl-cov-item small{color:var(--ttl-muted);font-size:12.5px}
.ttl-cov-ic{display:grid;place-items:center;width:40px;height:40px;border-radius:10px;border:1px solid var(--ttl-rule);color:var(--ttl-gold);background:var(--ttl-paper)}
.ttl-cov-calc{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.25fr);gap:48px;margin-top:48px;padding:32px;border-radius:16px;background:var(--ttl-paper);border:1px solid var(--ttl-rule)}
.ttl-cov-ctl{display:flex;flex-direction:column;gap:12px}
.ttl-cov-dep{font-size:clamp(36px,4.6vw,52px);letter-spacing:-.04em;line-height:1;font-variant-numeric:tabular-nums}
.ttl-cov-scale{display:flex;justify-content:space-between;font-size:11.5px;color:var(--ttl-muted)}
.ttl-cov-out{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:8px}
.ttl-cov-out div{padding:12px;border-radius:10px;background:var(--ttl-page)}
.ttl-cov-out dt{font-size:11px;color:var(--ttl-muted)}
.ttl-cov-out dd{font-size:20px;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
.ttl-cov-out div[data-over] dd{color:var(--ttl-gold)}
.ttl-dots-wrap{display:flex;flex-direction:column;justify-content:center;gap:14px}
.ttl-dots{display:grid;grid-template-columns:repeat(50,1fr);gap:4px;align-content:center}
.ttl-dots i{display:block;aspect-ratio:1;border-radius:50%;background:var(--ttl-page);border:1px solid var(--ttl-rule);transition:background-color .35s,border-color .35s,transform .35s}
.ttl-dots i[data-on]{background:var(--ttl-accent);border-color:var(--ttl-accent);transform:scale(.86)}

/* pricing */
.ttl-price{background:var(--ttl-deep);color:var(--ttl-deep-ink);overflow:hidden}
.ttl-price .ttl-label{color:var(--ttl-gold)}
.ttl-price-glow{position:absolute;right:-20%;top:-30%;width:900px;height:900px;border-radius:50%;background:radial-gradient(closest-side,color-mix(in srgb,var(--ttl-gold) 22%,transparent),transparent);pointer-events:none;animation:ttl-drift 16s ease-in-out infinite alternate}
.ttl-price-big{font-size:clamp(44px,6vw,76px);font-weight:400;letter-spacing:-.045em;line-height:1;color:var(--ttl-deep-muted)}
.ttl-price-big span{color:var(--ttl-deep-ink)}
.ttl-price-intro{margin-top:56px;font-size:13px;color:var(--ttl-deep-muted)}
.ttl-price-list{margin-top:16px;border-top:1px solid rgba(255,255,255,.12);max-width:820px}
.ttl-price-list > li{display:flex;align-items:center;gap:14px;padding:16px 0;border-bottom:1px solid rgba(255,255,255,.12);font-size:14.5px}
.ttl-price-check{color:var(--ttl-gold);fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.ttl-price-check path{stroke-dasharray:26}
.ttl-price-addon{flex-direction:column;align-items:stretch!important;gap:0!important}
.ttl-price-addon button{display:flex;align-items:center;gap:14px;text-align:left}
.ttl-price-addon p{padding:10px 0 2px 32px;color:var(--ttl-deep-muted);font-size:13.5px;max-width:620px}
.ttl-plus{display:grid;place-items:center;flex:none;transition:transform .45s cubic-bezier(.2,.8,.2,1)}
.ttl-plus[data-open]{transform:rotate(135deg)}
.ttl-price .ttl-plus{color:var(--ttl-gold)}
.ttl-collapse{display:grid;grid-template-rows:0fr;transition:grid-template-rows .5s cubic-bezier(.2,.8,.2,1)}
.ttl-collapse[data-open]{grid-template-rows:1fr}
.ttl-collapse > div{overflow:hidden;min-height:0}
.ttl-compare{margin-top:40px;max-width:820px;padding:22px;border-radius:14px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.1)}
.ttl-compare-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;font-size:13px;color:var(--ttl-deep-muted)}
.ttl-step{display:inline-flex;align-items:center;border:1px solid rgba(255,255,255,.18);border-radius:999px}
.ttl-step button{width:32px;height:30px;font-size:16px;color:var(--ttl-deep-ink)}
.ttl-step output{min-width:28px;text-align:center;color:var(--ttl-deep-ink);font-variant-numeric:tabular-nums}
.ttl-cbar{display:grid;grid-template-columns:140px 1fr 110px;align-items:center;gap:14px;padding:6px 0;font-size:12.5px;color:var(--ttl-deep-muted)}
.ttl-cbar i{display:block;height:10px;border-radius:5px;background:rgba(255,255,255,.22)}
.ttl-cbar b{text-align:right;font-weight:400;color:var(--ttl-deep-ink);font-variant-numeric:tabular-nums}
.ttl-cbar-us i{background:var(--ttl-gold)}
.ttl-price .ttl-fine{color:var(--ttl-deep-muted);margin-top:10px}
.ttl-price-note{margin-top:28px!important}

/* faq */
.ttl-faq-title{margin-bottom:48px}
.ttl-faq-list{border-top:1px solid var(--ttl-rule);max-width:860px}
.ttl-faq-list li{border-bottom:1px solid var(--ttl-rule)}
.ttl-faq-list button{display:flex;justify-content:space-between;align-items:center;gap:20px;width:100%;padding:18px 0;text-align:left;font-size:15px;transition:color .2s}
.ttl-faq-list button:hover{color:var(--ttl-gold)}
.ttl-faq-list p{padding:0 48px 20px 0;color:var(--ttl-muted);max-width:700px}
.ttl-faq-more{margin-top:20px}
.ttl-faq-more a{text-decoration:underline;text-underline-offset:3px;color:var(--ttl-ink)}

/* cta */
.ttl-cta-sec{padding-top:40px;padding-bottom:40px}
.ttl-cta{position:relative;overflow:hidden;border-radius:10px;min-height:360px;display:flex;align-items:center;background:linear-gradient(120deg,var(--ttl-glow-a),var(--ttl-glow-b) 55%,var(--ttl-glow-c));transform-origin:50% 100%}
.ttl-blob{position:absolute;border-radius:50%;filter:blur(50px);pointer-events:none;will-change:transform}
.ttl-blob-a{width:520px;height:520px;left:-120px;top:-180px;background:var(--ttl-glow-a)}
.ttl-blob-b{width:460px;height:460px;right:-80px;bottom:-200px;background:var(--ttl-glow-b)}
.ttl-blob-c{width:300px;height:300px;right:28%;top:-90px;background:rgba(255,255,255,.55)}
.ttl-grain{position:absolute;inset:0;opacity:.35;mix-blend-mode:soft-light;background-image:repeating-radial-gradient(circle at 17% 32%,rgba(0,0,0,.18) 0 1px,transparent 1px 3px),repeating-radial-gradient(circle at 73% 61%,rgba(255,255,255,.3) 0 1px,transparent 1px 4px);pointer-events:none}
.ttl-cta-in{position:relative;padding:48px;max-width:640px;display:flex;flex-direction:column;gap:16px}
.ttl-cta-in > p{color:color-mix(in srgb,var(--ttl-ink) 75%,transparent);max-width:420px}
.ttl-cta-row{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
.ttl-morph{position:relative;display:flex;align-items:center;height:48px;width:156px;border-radius:999px;background:var(--ttl-accent);color:var(--ttl-accent-ink);transition:width .6s cubic-bezier(.7,0,.2,1),background-color .45s,box-shadow .3s;overflow:hidden}
.ttl-morph[data-open]{width:min(380px,calc(100vw - 96px));background:var(--ttl-paper);box-shadow:0 0 0 1px var(--ttl-rule),0 16px 32px -20px rgba(16,41,45,.5)}
.ttl-morph[data-bad]{box-shadow:0 0 0 2px #b3412e;animation:ttl-shake .4s}
@keyframes ttl-shake{25%{transform:translateX(-5px)}75%{transform:translateX(5px)}}
.ttl-morph input{position:absolute;left:0;top:0;bottom:0;width:calc(100% - 52px);padding:0 0 0 20px;border:0;outline:0;background:none;color:var(--ttl-ink);font-size:14px;opacity:0;pointer-events:none;transition:opacity .3s}
.ttl-morph[data-open] input{opacity:1;pointer-events:auto;transition-delay:.3s}
.ttl-morph button{position:absolute;right:0;top:0;bottom:0;left:0;display:flex;align-items:center;justify-content:center;gap:8px;font-size:14px;font-weight:500;transition:left .6s cubic-bezier(.7,0,.2,1)}
.ttl-morph[data-open] button{left:calc(100% - 46px);right:4px;top:4px;bottom:4px;border-radius:50%;background:var(--ttl-accent);color:var(--ttl-accent-ink)}
.ttl-morph-label{transition:opacity .2s}
.ttl-morph[data-open] .ttl-morph-label{opacity:0;position:absolute;pointer-events:none}
.ttl-morph-go{display:grid;place-items:center}
.ttl-morph:not([data-open]) .ttl-morph-go{display:none}
.ttl-spin{width:16px;height:16px;border-radius:50%;border:2px solid currentColor;border-right-color:transparent;animation:ttl-rot .7s linear infinite}
@keyframes ttl-rot{to{transform:rotate(360deg)}}
.ttl-cta-done{display:flex;align-items:center;gap:10px;font-weight:500;margin-top:12px}
.ttl-btn-glass{height:48px}

.ttl-op-sec{padding-top:40px;padding-bottom:120px}
.ttl-op{position:relative;display:grid;grid-template-columns:1fr 340px;align-items:center;gap:40px;min-height:340px;padding:48px;border-radius:10px;background:var(--ttl-deep);color:var(--ttl-deep-ink);overflow:hidden}
.ttl-op .ttl-h2{font-size:clamp(26px,3.2vw,36px)}
.ttl-op-copy{display:flex;flex-direction:column;gap:16px;max-width:500px}
.ttl-op-copy p{color:var(--ttl-deep-muted)}
.ttl-link-arrow{display:inline-flex;align-items:center;gap:8px;font-size:14px;text-decoration:underline;text-underline-offset:4px;text-decoration-color:color-mix(in srgb,var(--ttl-deep-ink) 35%,transparent)}
.ttl-link-arrow svg{transition:transform .3s}
.ttl-link-arrow:hover svg{transform:translateX(4px)}
.ttl-op-art{display:grid;place-items:center}
.ttl-dial{width:300px;height:300px}

/* resources */
.ttl-res{padding-top:40px}
.ttl-res-title{font-size:clamp(24px,2.8vw,34px);max-width:760px;margin-bottom:40px}
.ttl-res-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}
.ttl-res-card{display:flex;flex-direction:column;border-radius:10px;overflow:hidden;background:var(--ttl-deep);color:var(--ttl-deep-ink);transition:translate .45s cubic-bezier(.2,.8,.2,1),box-shadow .45s}
.ttl-res-card:hover{translate:0 -6px;box-shadow:0 30px 50px -30px rgba(16,41,45,.6)}
.ttl-res-thumb{height:170px;overflow:hidden;background:var(--ttl-paper);position:relative}
.ttl-art{position:absolute;inset:0;transition:transform .8s cubic-bezier(.2,.8,.2,1)}
.ttl-res-card:hover .ttl-art{transform:scale(1.06)}
.ttl-art-dash{background:linear-gradient(160deg,var(--ttl-page),var(--ttl-paper));padding:18px 0 0 18px}
.ttl-art-win{position:relative;height:100%;border-radius:8px 0 0 0;background:var(--ttl-paper);border:1px solid var(--ttl-rule);box-shadow:0 10px 30px -20px rgba(0,0,0,.3);padding:10px 10px 10px 60px}
.ttl-art-win > i{position:absolute;top:8px;width:6px;height:6px;border-radius:50%;background:var(--ttl-rule)}
.ttl-art-win > i:nth-child(1){left:8px}
.ttl-art-win > i:nth-child(2){left:17px}
.ttl-art-win > i:nth-child(3){left:26px}
.ttl-art-side{position:absolute;left:0;top:20px;bottom:0;width:50px;border-right:1px solid var(--ttl-rule);background:repeating-linear-gradient(180deg,transparent 0 10px,var(--ttl-page) 10px 16px)}
.ttl-art-win b{display:block;font-size:15px;font-weight:400;letter-spacing:-.02em;margin:14px 0 10px;color:var(--ttl-ink)}
.ttl-art-bars{display:flex;gap:2px;height:7px}
.ttl-art-bars em:nth-child(1){background:var(--ttl-accent)}
.ttl-art-bars em:nth-child(2){background:var(--ttl-gold)}
.ttl-art-bars em:nth-child(3){background:var(--ttl-chart-c)}
.ttl-art-bars em{display:block;border-radius:2px}
.ttl-art-rows{display:block;height:60px;margin-top:12px;background:repeating-linear-gradient(180deg,var(--ttl-rule) 0 1px,transparent 1px 14px)}
.ttl-art-report{background:var(--ttl-page);display:grid;place-items:center}
.ttl-art-paper{width:150px;height:200px;margin-top:40px;padding:14px;background:var(--ttl-paper);box-shadow:0 10px 30px -14px rgba(0,0,0,.35);transform:rotate(-4deg);display:flex;flex-direction:column;gap:8px;color:var(--ttl-ink)}
.ttl-art-paper small{font-size:8px;letter-spacing:.1em;text-transform:uppercase;color:var(--ttl-gold)}
.ttl-art-paper b{font-size:13px;font-weight:500;line-height:1.1;letter-spacing:-.02em;text-transform:uppercase}
.ttl-art-paper svg{width:120px;height:60px;margin-top:auto}
.ttl-art-chart{background:var(--ttl-paper);padding:16px}
.ttl-art-chart svg{width:100%;height:100%}
.ttl-res-cap{display:flex;flex-direction:column;justify-content:space-between;gap:28px;padding:16px;flex:1}
.ttl-res-cap b{font-weight:400;font-size:14px;line-height:1.35}
.ttl-res-cap span{display:flex;justify-content:space-between;align-items:center;font-size:10.5px;letter-spacing:.1em;text-transform:uppercase;color:var(--ttl-deep-muted)}
.ttl-res-cap span svg{transition:transform .3s}
.ttl-res-card:hover .ttl-res-cap span svg{transform:translateX(4px);color:var(--ttl-gold)}

/* footer */
.ttl-foot{position:relative;padding:80px 0 0;border-top:1px solid var(--ttl-rule);overflow:hidden}
.ttl-foot-grid{display:grid;grid-template-columns:1.3fr repeat(5,1fr);gap:24px;align-items:start}
.ttl-foot-col{display:flex;flex-direction:column;gap:8px;font-size:13px}
.ttl-foot-col b{font-weight:500;margin-bottom:6px}
.ttl-foot-col a{color:var(--ttl-muted);transition:color .2s;width:max-content}
.ttl-foot-col a:hover{color:var(--ttl-ink)}
.ttl-foot-bar{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-top:64px;padding:18px 0;border-top:1px solid var(--ttl-rule);border-bottom:1px solid var(--ttl-rule);font-size:12px;color:var(--ttl-muted)}
.ttl-foot-legal-links{display:flex;flex-wrap:wrap;gap:16px}
.ttl-foot-legal-links a:hover{color:var(--ttl-ink)}
.ttl-social{display:flex;gap:8px}
.ttl-social a{display:grid;place-items:center;width:32px;height:32px;border-radius:50%;border:1px solid var(--ttl-rule);color:var(--ttl-ink);transition:background-color .2s,color .2s}
.ttl-social a:hover{background:var(--ttl-ink);color:var(--ttl-page)}
.ttl-legal{font-size:11px;line-height:1.6;color:var(--ttl-muted);margin-top:18px;max-width:980px}
.ttl-bigmark{display:flex;justify-content:center;margin-top:40px;font-size:clamp(80px,19vw,280px);line-height:.78;letter-spacing:-.06em;font-weight:500;color:transparent;-webkit-text-stroke:1px color-mix(in srgb,var(--ttl-ink) 22%,transparent);overflow:hidden;padding-top:.06em;user-select:none}
.ttl-bigmark span{display:inline-block;background:linear-gradient(180deg,color-mix(in srgb,var(--ttl-gold) 30%,transparent),transparent 85%);-webkit-background-clip:text;background-clip:text}

/* narrow */
@media (max-width:1080px){
.ttl-float{right:-8px}
.ttl-float-2{left:-8px}
.ttl-foot-grid{grid-template-columns:repeat(3,1fr)}
.ttl-foot-grid > .ttl-brand{grid-column:1 / -1}
}
@media (max-width:900px){
.ttl-nav-links{display:none}
.ttl-burger{display:grid}
.ttl-hide-sm{display:none}
.ttl-sheet{display:flex;flex-direction:column;position:absolute;left:12px;right:12px;top:calc(100% + 4px);padding:8px;border-radius:16px;background:var(--ttl-paper);border:1px solid var(--ttl-rule);box-shadow:0 30px 60px -30px rgba(16,41,45,.4);opacity:0;visibility:hidden;transform:translateY(-8px);transition:opacity .25s,transform .35s cubic-bezier(.2,.8,.2,1),visibility .25s}
.ttl-sheet[data-open]{opacity:1;visibility:visible;transform:none}
.ttl-sheet a{display:flex;justify-content:space-between;align-items:center;padding:14px 12px;border-radius:10px;font-size:15px}
.ttl-sheet a:hover{background:var(--ttl-page)}
.ttl-split{grid-template-columns:1fr;gap:20px}
.ttl-sec{padding:84px 0}
.ttl-floats{position:relative;inset:auto;display:flex;justify-content:center;flex-wrap:wrap;margin-top:18px;gap:10px}
.ttl-float,.ttl-float-2{position:relative;inset:auto}
.ttl-feat-grid{grid-template-columns:1fr;gap:0}
.ttl-stage-col{display:none}
.ttl-feat{min-height:0;opacity:1;padding:24px 0 48px}
.ttl-feat-inline{display:block;position:relative;height:420px;border-radius:14px;overflow:hidden;background:var(--ttl-paper);margin-bottom:12px}
.ttl-feat[data-feat="1"] .ttl-feat-inline{background:var(--ttl-deep)}
.ttl-cov-items{grid-template-columns:repeat(2,1fr)}
.ttl-cov-item:nth-child(3){padding-left:0;border-left:0}
.ttl-cov-calc{grid-template-columns:1fr;gap:28px;padding:22px}
.ttl-op{grid-template-columns:1fr;padding:32px}
.ttl-op-art{order:-1}
.ttl-res-grid{grid-template-columns:repeat(2,1fr)}
}
@media (max-width:720px){
.ttl-dash{grid-template-columns:1fr;height:auto;min-height:540px}
.ttl-side{display:none}
.ttl-main{padding:14px}
.ttl-tabs-sm{display:flex;gap:4px;margin-top:12px;padding:3px;border-radius:9px;background:var(--ttl-page);border:1px solid var(--ttl-rule)}
.ttl-tabs-sm button{flex:1;padding:6px 4px;border-radius:6px;font-size:12px;color:var(--ttl-muted)}
.ttl-tabs-sm button[aria-selected="true"]{background:var(--ttl-paper);color:var(--ttl-ink);box-shadow:0 1px 2px rgba(16,41,45,.12)}
.ttl-ov-head{flex-direction:column;gap:12px}
.ttl-spark{max-width:none;width:100%;align-items:stretch}
.ttl-spark .ttl-seg{align-self:flex-start}
.ttl-accs{grid-template-columns:1fr}
.ttl-acc{flex-direction:row;flex-wrap:wrap;align-items:center;gap:4px 12px}
.ttl-acc-top{flex:1}
.ttl-acc-kind{width:100%}
.ttl-pick{grid-template-columns:1fr}
.ttl-swap{margin:0 auto;transform:rotate(90deg)}
.ttl-ledger li{grid-template-columns:52px 1fr auto;font-size:12px}
.ttl-led-status{display:none}
.ttl-stats{grid-template-columns:1fr;gap:28px;margin-top:56px}
.ttl-cov-items{grid-template-columns:1fr}
.ttl-cov-item + .ttl-cov-item{padding-left:0;border-left:0;border-top:1px solid var(--ttl-rule)}
.ttl-cov-out{grid-template-columns:1fr 1fr}
.ttl-dots{grid-template-columns:repeat(25,1fr);gap:3px}
.ttl-cta-in{padding:28px}
.ttl-op{padding:24px}
.ttl-dial{width:240px;height:240px}
.ttl-res-grid{grid-template-columns:1fr}
.ttl-cbar{grid-template-columns:96px 1fr 88px;gap:8px}
.ttl-foot-grid{grid-template-columns:1fr 1fr}
.ttl-foot-bar{flex-direction:column;align-items:flex-start}
.ttl-flow{width:min(300px,calc(100vw - 48px))}
.ttl-device-wrap{padding:0 12px;margin-top:44px}
.ttl-device-bezel{padding:6px;border-radius:16px}
}

@media (prefers-reduced-motion:reduce){
.ttl-root *,.ttl-root *::before,.ttl-root *::after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important;transition-delay:0ms!important}
}

/* Mizan overrides */
@media (min-width:1081px){.ttl-foot-grid{grid-template-columns:1.3fr repeat(4,1fr)}}
.ttl-root .ttl-hero-text{max-width:600px}
.ttl-root .ttl-sec{padding-top:72px;padding-bottom:72px}
.ttl-root .ttl-benefits{padding-top:64px;padding-bottom:64px}
.ttl-root .ttl-cta-sec{padding-top:24px;padding-bottom:24px}
.ttl-root .ttl-op-sec{padding-top:24px;padding-bottom:48px}
.ttl-root .ttl-res{padding-top:24px;padding-bottom:48px}
.ttl-root .ttl-foot{padding-top:48px}
.ttl-root .ttl-foot-bar{margin-top:36px}
.ttl-root .ttl-bigmark{margin-top:24px}
@media (max-width:900px){
    .ttl-root .ttl-sec{padding-top:56px;padding-bottom:56px}
    .ttl-root .ttl-cta-sec{padding-top:16px;padding-bottom:16px}
    .ttl-root .ttl-op-sec{padding-top:16px;padding-bottom:36px}
    .ttl-root .ttl-res{padding-top:16px;padding-bottom:36px}
    .ttl-root .ttl-foot{padding-top:36px}
}
.ttl-nav{height:72px}
.ttl-nav-in{height:72px;padding-right:18px;padding-left:18px;font-family:"Inter Tight","Inter",ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
.ttl-nav[data-scrolled]{height:72px}
.ttl-brand{font-family:"Inter Tight","Inter",sans-serif;font-size:17px;font-weight:600;letter-spacing:-.025em}
.ttl-nav-links{position:absolute;top:50%;left:50%;justify-content:center;gap:2px;flex:none;transform:translate(-50%,-50%)}
.ttl-nav-link{font-family:"Inter Tight","Inter",sans-serif;font-size:14px;font-weight:500;letter-spacing:0}
.ttl-nav-links{min-width:0;max-width:520px}
.ttl-nav-end{position:relative;z-index:5;gap:10px;flex:none;pointer-events:auto}
.ttl-nav-end .ttl-btn{height:40px;border-radius:999px;font-family:"Inter Tight","Inter",sans-serif;font-size:13px;font-weight:600}
.ttl-login-public{display:inline-flex!important;position:relative;z-index:6;cursor:pointer;pointer-events:auto}
.ttl-h1,.ttl-h2,.ttl-h3,.ttl-benefits-text,.ttl-res-title,.ttl-cta-in h2,.ttl-op-copy h2{font-family:"Inter Tight","Inter",ui-sans-serif,system-ui,sans-serif}
.ttl-stage-count,.ttl-feat-n{display:none!important}
</style>

@php
    $faq = [
        ['Does Mizan handle Jordanian sales tax?', 'Yes. Sales tax is set to 16% by default and tracked on every invoice, with a dedicated sales tax view so the return is ready when you are.'],
        ['Who can approve an invoice?', 'Whoever uploads an invoice cannot approve it. Anything over JOD 5,000 needs an admin, so no single person controls an entry from start to finish.'],
        ['What happens after an invoice is approved?', 'Amounts lock. Any correction needs a written reason and is saved in the audit log, with a reversing entry instead of an edit.'],
        ['Are journal entries numbered in order?', 'Every entry is sequential with no gaps. Voiding an entry posts a reversing entry, so the ledger always tells the full story.'],
        ['Can I follow what customers owe me?', 'Receivables, partial payments and customer statements live in one place, with aging so you can see what is overdue.'],
        ['Is my data kept private?', 'Each company has its own books, and every action is tied to a user in the audit log. Reach out if you need details for your auditors.'],
    ];
    $resources = [
        ['Getting started with Mizan in five minutes', 'Guide', 'dashboard'],
        ['Understanding the 16% sales tax view', 'Article', 'report'],
        ['How invoice approval and audit logs work', 'Explainer', 'line'],
        ['A month-end close checklist for small teams', 'Checklist', 'multi'],
    ];
@endphp

<div class="ttl-root" id="ttl" data-sec="top"
     style="--ttl-h:100svh;--ttl-page:#faf3ea;--ttl-paper:#ffffff;--ttl-ink:#10302d;--ttl-muted:#6b7a76;--ttl-rule:#e8dccb;--ttl-deep:#0F3D3A;--ttl-deep-ink:#f7efe6;--ttl-deep-muted:#9bb3ad;--ttl-gold:#a9743a;--ttl-lilac:#F5DABF;--ttl-lilac-ink:#3a0d12;--ttl-accent:#6C151E;--ttl-accent-ink:#fbeee0;--ttl-good:#1f7a5c;--ttl-chart-c:#c08a4a;--ttl-glow-a:#F5DABF;--ttl-glow-b:#e7b9a0;--ttl-glow-c:#9fd1c4">
<span class="ttl-sentinel" aria-hidden="true"></span>

<!-- ============ nav ============ -->
<header class="ttl-nav" id="ttlNav">
    <div class="ttl-nav-in" id="navBox">
        <a href="#top" class="ttl-brand"><span data-logo="22"></span><span>Mizan</span></a>
        <nav class="ttl-nav-links" aria-label="Primary">
            <div class="ttl-prod" id="prod">
                <button type="button" class="ttl-nav-link" id="prodBtn" aria-expanded="false">Products <span data-ic="down" data-s="13" data-c="ttl-caret"></span></button>
                <div class="ttl-prod-panel" id="prodPanel">
                    <a href="#features" class="ttl-prod-item"><span class="ttl-prod-ic"><span data-ic="grid" data-s="17"></span></span><span><b>Sales and invoices</b><small>Create, approve and track every invoice.</small></span></a>
                    <a href="#coverage" class="ttl-prod-item"><span class="ttl-prod-ic"><span data-ic="vault" data-s="17"></span></span><span><b>Journal and ledger</b><small>Sequential entries with a full audit log.</small></span></a>
                    <a href="#benefits" class="ttl-prod-item"><span class="ttl-prod-ic"><span data-ic="swap" data-s="17"></span></span><span><b>Sales tax</b><small>16% tracked on every invoice.</small></span></a>
                </div>
            </div>
            <a href="#features" class="ttl-nav-link">Features</a>
            <a href="#coverage" class="ttl-nav-link">Controls</a>
            <a href="#pricing" class="ttl-nav-link">Pricing</a>
            <a href="#faq" class="ttl-nav-link">FAQ</a>
        </nav>
        <div class="ttl-nav-end">
            @auth
                <a href="{{ route('dashboard') }}" class="ttl-nav-link ttl-hide-sm">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="ttl-nav-link ttl-login-public" id="ttlSignIn">Sign in</a>
            @endauth
            <a href="{{ route('setup') }}" class="ttl-btn ttl-btn-dark ttl-btn-sm" id="ttlTryNow">Try it now</a>
            <button type="button" class="ttl-burger" id="burger" aria-label="Open menu" aria-expanded="false"></button>
        </div>
        <div class="ttl-sheet" id="sheet">
            <a href="#features">Features <span data-ic="arrow" data-s="15"></span></a>
            <a href="#coverage">Controls <span data-ic="arrow" data-s="15"></span></a>
            <a href="#pricing">Pricing <span data-ic="arrow" data-s="15"></span></a>
            <a href="#faq">FAQ <span data-ic="arrow" data-s="15"></span></a>
            @auth
                <a href="{{ route('dashboard') }}">Dashboard <span data-ic="arrow" data-s="15"></span></a>
            @else
                <a href="{{ route('login') }}" id="ttlMobileSignIn">Sign in <span data-ic="arrow" data-s="15"></span></a>
            @endauth
            <a href="{{ route('setup') }}" id="ttlMobileTryNow">Try it now <span data-ic="arrow" data-s="15"></span></a>
        </div>
    </div>
    <span class="ttl-progress" aria-hidden="true"></span>
</header>

<!-- ============ hero ============ -->
<section class="ttl-hero" data-sec="dashboard">
    <span class="ttl-hero-glow" aria-hidden="true"></span>
    <span class="ttl-hero-grid" aria-hidden="true"></span>
    <div class="ttl-wrap ttl-hero-head">
        <h1 class="ttl-h1" id="heroTitle"></h1>
        <p class="ttl-hero-text ttl-hero-fade">Run sales, expenses and Jordanian tax from one clear ledger. Invoices are approved, entries are sequential and every change is saved in the audit log.</p>
        <div class="ttl-hero-ctas ttl-hero-fade">
            <a class="ttl-btn ttl-btn-lilac" href="#features">See how it works</a>
            <a class="ttl-btn ttl-btn-dark" href="{{ route('setup') }}">Try it now</a>
        </div>
    </div>
    <div class="ttl-device-wrap">
        <div class="ttl-device">
            <div class="ttl-device-bezel"><div class="ttl-dash" id="dash"></div></div>
        </div>
        <div class="ttl-floats" aria-live="polite">
            <div class="ttl-float"><div class="ttl-float-in" id="flow1"></div></div>
            <div class="ttl-float ttl-float-2"><div class="ttl-float-in" id="flow2"></div></div>
        </div>
    </div>
</section>

<!-- ============ benefits ============ -->
<section class="ttl-sec ttl-benefits" data-sec="benefits">
    <div class="ttl-wrap ttl-split">
        <div class="ttl-label">Why Mizan</div>
        <div>
            <p class="ttl-benefits-text" id="benefitsText"></p>
            <div class="ttl-stats" id="stats"></div>
        </div>
    </div>
</section>

<!-- ============ features ============ -->
<section class="ttl-sec ttl-feats" data-sec="features">
    <div class="ttl-wrap">
        <div class="ttl-label ttl-feat-label">Features</div>
        <div class="ttl-feat-grid">
            <div class="ttl-stage-col">
                <div class="ttl-stage" id="stage" data-scene="0">
                    <div class="ttl-stage-layer" data-on="" data-layer="0"></div>
                    <div class="ttl-stage-layer" data-layer="1"></div>
                    <div class="ttl-stage-layer" data-layer="2"></div>
                </div>
            </div>
            <div class="ttl-feat-copy">
                <article class="ttl-feat" data-feat="0" data-on="">
                    <div class="ttl-feat-inline" data-inline="0"></div>
                    <h3 class="ttl-h3 ttl-feat-title">Set up your books in minutes</h3>
                    <p>Start with a ready chart of accounts, 16% sales tax and your bank accounts. Import customers and suppliers and you are posting entries the same day.</p>
                </article>
                <article class="ttl-feat" data-feat="1">
                    <div class="ttl-feat-inline" data-inline="1"></div>
                    <h3 class="ttl-h3 ttl-feat-title">Approve invoices from anywhere</h3>
                    <p>Review pending invoices on your phone and approve them in a batch, with every step saved in the audit log.</p>
                </article>
                <article class="ttl-feat" data-feat="2">
                    <div class="ttl-feat-inline" data-inline="2"></div>
                    <h3 class="ttl-h3 ttl-feat-title">Reports that always reconcile</h3>
                    <p>Group balances by account or by customer and watch the total stay the same, because every entry balances before it posts.</p>
                </article>
            </div>
        </div>
    </div>
</section>

<!-- ============ controls (calculator) ============ -->
<section class="ttl-sec ttl-cov" data-sec="coverage">
    <div class="ttl-wrap">
        <h2 class="ttl-h2 ttl-cov-title" id="covTitle" data-ttl-rise></h2>
        <div class="ttl-cov-items">
            <div class="ttl-cov-item" data-ttl-rise><span class="ttl-cov-ic"><span data-ic="network" data-s="20" data-st="1.4"></span></span><b>Audit log</b><small>Every change saved with who and why.</small></div>
            <div class="ttl-cov-item" data-ttl-rise><span class="ttl-cov-ic"><span data-ic="vault" data-s="20" data-st="1.4"></span></span><b>Locked after approval</b><small>Amounts cannot be edited quietly.</small></div>
            <div class="ttl-cov-item" data-ttl-rise><span class="ttl-cov-ic"><span data-ic="wire" data-s="20" data-st="1.4"></span></span><b>Segregation of duties</b><small>Uploader and approver are never the same.</small></div>
            <div class="ttl-cov-item" data-ttl-rise><span class="ttl-cov-ic"><span data-ic="shield" data-s="20" data-st="1.4"></span></span><b>Sequential entries</b><small>No gaps, reversing entries for voids.</small></div>
        </div>
        <div class="ttl-cov-calc" id="calc" data-ttl-rise>
            <div class="ttl-cov-ctl">
                <div class="ttl-k">Sales in a month</div>
                <div class="ttl-cov-dep" id="covDep"></div>
                <input type="range" class="ttl-range ttl-range-lg" id="covRange" min="0" max="1000" aria-label="Monthly sales">
                <div class="ttl-cov-scale"><span id="covMin"></span><span id="covMax"></span></div>
                <dl class="ttl-cov-out">
                    <div><dt>Sales tax (16%)</dt><dd id="covTax"></dd></div>
                    <div><dt>Invoices a month</dt><dd id="covInv"></dd></div>
                    <div><dt>Total with tax</dt><dd id="covTot"></dd></div>
                </dl>
                <p class="ttl-fine">Illustrative: based on an average invoice of JOD 850. Mizan tracks the real figures from your own invoices.</p>
            </div>
            <div class="ttl-dots-wrap">
                <div class="ttl-dots" id="dots" role="img" aria-label="Volume of monthly activity"></div>
                <p class="ttl-fine">Each dot is a slice of your monthly sales, all of it tracked and reconciled.</p>
            </div>
        </div>
    </div>
</section>

<!-- ============ pricing ============ -->
<section class="ttl-sec ttl-price" data-sec="pricing">
    <span class="ttl-price-glow" aria-hidden="true"></span>
    <div class="ttl-wrap ttl-split">
        <div class="ttl-label">Pricing</div>
        <div>
            <h2 class="ttl-price-big" data-ttl-rise><span>JOD 29</span> a month, per company</h2>
            <p class="ttl-price-intro" data-ttl-rise>One simple price that includes:</p>
            <ul class="ttl-price-list" id="priceList">
                @foreach (['Unlimited invoices, customers and suppliers', 'Sales tax tracking at 16%', 'Approval workflow with segregation of duties', 'Sequential journal and general ledger', 'Receivables, aging and customer statements', 'Full audit log and exports'] as $item)
                    <li data-ttl-rise><svg class="ttl-svg ttl-price-check" width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7"/></svg>{{ $item }}</li>
                @endforeach
                <li data-ttl-rise class="ttl-price-addon">
                    <button type="button" id="addonBtn" aria-expanded="false">
                        <span class="ttl-plus" id="addonPlus"><span data-ic="plus" data-s="16"></span></span>
                        AI invoice capture, offered at what it costs us to run
                    </button>
                    <div class="ttl-collapse" id="addonBox"><div><p>Upload a photo or PDF and let AI fill in the invoice for you. Every capture still goes through the normal approval, so nothing posts without a person signing off.</p></div></div>
                </li>
            </ul>
            <div class="ttl-compare" data-ttl-rise>
                <div class="ttl-compare-head">
                    <span>Companies you keep books for</span>
                    <div class="ttl-step">
                        <button type="button" id="nMinus" aria-label="Fewer">−</button>
                        <output id="nOut" aria-live="polite">3</output>
                        <button type="button" id="nPlus" aria-label="More">+</button>
                    </div>
                </div>
                <div class="ttl-cbar"><span>Spreadsheets and tools</span><i id="barA"></i><b id="valA"></b></div>
                <div class="ttl-cbar ttl-cbar-us"><span>Mizan</span><i id="barB"></i><b id="valB"></b></div>
                <p class="ttl-fine">Illustrative: time and tools for each company, against one flat price. The prices on this page are placeholders until you set your own.</p>
            </div>
            <p class="ttl-fine ttl-price-note">Pricing is per company. Add-ons are quoted before you opt in.</p>
        </div>
    </div>
</section>

<!-- ============ faq ============ -->
<section class="ttl-sec ttl-faq" data-sec="faq">
    <div class="ttl-wrap ttl-split">
        <div class="ttl-label">FAQ</div>
        <div>
            <h2 class="ttl-h2 ttl-faq-title" id="faqTitle" data-ttl-rise></h2>
            <ul class="ttl-faq-list" id="faqList">
                @foreach ($faq as $f)
                    <li data-ttl-rise>
                        <button type="button" aria-expanded="false"><span>{{ $f[0] }}</span><span class="ttl-plus"><span data-ic="plus" data-s="16"></span></span></button>
                        <div class="ttl-collapse"><div><p>{{ $f[1] }}</p></div></div>
                    </li>
                @endforeach
            </ul>
            <p class="ttl-fine ttl-faq-more">For any other questions, reach out to <a href="mailto:raghadshinn1312@gmail.com">raghadshinn1312@gmail.com</a></p>
        </div>
    </div>
</section>

<!-- ============ call to action ============ -->
<section class="ttl-sec ttl-cta-sec" data-sec="get-started">
    <div class="ttl-wrap">
        <div class="ttl-cta" id="ctaCard">
            <span class="ttl-blob ttl-blob-a" aria-hidden="true"></span>
            <span class="ttl-blob ttl-blob-b" aria-hidden="true"></span>
            <span class="ttl-blob ttl-blob-c" aria-hidden="true"></span>
            <span class="ttl-grain" aria-hidden="true"></span>
            <div class="ttl-cta-in">
                <h2 class="ttl-h2" id="ctaTitle"></h2>
                <p>Start with Mizan: no paperwork, no complexity. Leave your work email and we will follow up, or jump straight in.</p>
                <form class="ttl-cta-row" id="ctaForm" method="POST" action="{{ route('subscribe') }}" novalidate>
                    @csrf
                    <div class="ttl-morph" id="morph">
                        <input type="email" name="email" id="ctaEmail" placeholder="you@company.com" tabindex="-1" aria-label="Work email" autocomplete="email">
                        <button type="submit" id="ctaBtn"><span class="ttl-morph-label">Talk to us</span><span class="ttl-morph-go" id="ctaGo"></span></button>
                    </div>
                    <a class="ttl-btn ttl-btn-glass" href="{{ route('setup') }}">Start for free</a>
                </form>
                <div id="ctaMsg"></div>
            </div>
        </div>
    </div>
</section>

<!-- ============ operating card ============ -->
<section class="ttl-sec ttl-op-sec">
    <div class="ttl-wrap">
        <div class="ttl-op">
            <div class="ttl-op-copy">
                <h2 class="ttl-h2" id="opTitle"></h2>
                <p>Set up Mizan in a few minutes, add your first invoice and see your books balance. No paperwork and no minimums.</p>
                <a class="ttl-link-arrow" href="{{ route('setup') }}">Open your books <span data-ic="arrow" data-s="15"></span></a>
            </div>
            <div class="ttl-op-art" id="dial"></div>
        </div>
    </div>
</section>

<!-- ============ resources ============ -->
<section class="ttl-sec ttl-res" data-sec="resources">
    <div class="ttl-wrap">
        <h2 class="ttl-h2 ttl-res-title" id="resTitle" data-ttl-rise></h2>
        <div class="ttl-res-grid">
            @foreach ($resources as $i => $r)
                <a class="ttl-res-card" href="#">
                    <div class="ttl-res-thumb" data-art="{{ $r[2] }}" data-i="{{ $i }}"></div>
                    <div class="ttl-res-cap"><b>{{ $r[0] }}</b><span>{{ $r[1] }} <span data-ic="arrow" data-s="14"></span></span></div>
                </a>
            @endforeach
        </div>
    </div>
</section>

<!-- ============ footer ============ -->
<footer class="ttl-foot">
    <div class="ttl-wrap">
        <div class="ttl-foot-grid">
            <a href="#top" class="ttl-brand"><span data-logo="22"></span><span>Mizan</span></a>
            <div class="ttl-foot-col"><b>Product</b><a href="#features">Features</a><a href="#coverage">Controls</a><a href="#pricing">Pricing</a></div>
            <div class="ttl-foot-col"><b>Company</b><a href="#benefits">Why Mizan</a><a href="#faq">FAQ</a><a href="#resources">Resources</a></div>
            <div class="ttl-foot-col"><b>Get started</b><a href="{{ route('setup') }}">Try it now</a>
                @auth <a href="{{ route('dashboard') }}">Dashboard</a> @else <a href="{{ route('login') }}">Sign in</a> @endauth
            </div>
            <div class="ttl-foot-col"><b>Contact</b><a href="mailto:raghadshinn1312@gmail.com">Email</a><a href="https://github.com/raghadshinn1">GitHub</a></div>
        </div>
        <div class="ttl-foot-bar">
            <div class="ttl-foot-legal-links"><a href="#">Terms</a><a href="#">Privacy</a><span>© {{ date('Y') }} Mizan. All rights reserved.</span></div>
        </div>
    </div>
    <div class="ttl-bigmark" id="bigmark" aria-hidden="true"></div>
</footer>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script>
(function () {
    var root = document.getElementById('ttl');
    var signInLink = document.getElementById('ttlSignIn');
    var mobileSignInLink = document.getElementById('ttlMobileSignIn');
    var tryNowLink = document.getElementById('ttlTryNow');
    var mobileTryNowLink = document.getElementById('ttlMobileTryNow');
    function goTo(event, url) {
        event.preventDefault();
        window.location.assign(url);
    }
    if (signInLink) signInLink.addEventListener('click', function (event) { goTo(event, '{{ route("login") }}'); });
    if (mobileSignInLink) mobileSignInLink.addEventListener('click', function (event) { goTo(event, '{{ route("login") }}'); });
    if (tryNowLink) tryNowLink.addEventListener('click', function (event) { goTo(event, '{{ route("setup") }}'); });
    if (mobileTryNowLink) mobileTryNowLink.addEventListener('click', function (event) { goTo(event, '{{ route("setup") }}'); });
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function $(s, r) { return (r || root).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || root).querySelectorAll(s)); }
    function clamp(v, a, b) { return Math.min(b, Math.max(a, v)); }
    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

    /* ---------------- icons ---------------- */
    var I = {
        check: 'M5 12.5l4.2 4.2L19 7', plus: 'M12 5v14M5 12h14', arrow: 'M5 12h14M13 6l6 6-6 6', down: 'M6 9l6 6 6-6',
        close: 'M6 6l12 12M18 6L6 18', menu: 'M4 7h16M4 12h16M4 17h16',
        network: 'M12 3v4M12 17v4M3 12h4M17 12h4M12 9a3 3 0 100 6 3 3 0 000-6zM5.6 5.6l2.8 2.8M15.6 15.6l2.8 2.8M18.4 5.6l-2.8 2.8M8.4 15.6l-2.8 2.8',
        vault: 'M4 5h16v14H4zM8 19v2M16 19v2M12 9a3 3 0 100 6 3 3 0 000-6zM12 9v1M12 14v1M9 12h1M14 12h1',
        wire: 'M4 8h13l-3-3M20 16H7l3 3', shield: 'M12 3l7 3v6c0 4.4-3 7.7-7 9-4-1.3-7-4.6-7-9V6z M9 12l2 2 4-4',
        grid: 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z', swap: 'M7 4L3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7',
        list: 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01', doc: 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
        building: 'M4 21h16M6 21V10l6-5 6 5v11M10 21v-5h4v5'
    };
    function icon(d, size, stroke, cls) {
        return '<svg class="ttl-svg ' + (cls || '') + '" width="' + (size || 16) + '" height="' + (size || 16) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' + (stroke || 1.6) + '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' + d + '"/></svg>';
    }
    function logo(size) {
        return '<svg class="ttl-svg" width="' + size + '" height="' + size + '" viewBox="0 0 32 32" aria-hidden="true"><rect x="1.5" y="1.5" width="29" height="29" rx="8" fill="var(--ttl-accent)"/><path d="M8.5 22V11l7.5 7.5L23.5 11v11" fill="none" stroke="var(--ttl-page)" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/><circle cx="16" cy="8" r="1.6" fill="var(--ttl-gold)"/></svg>';
    }
    function paintIcons() {
        $$('[data-ic]').forEach(function (n) {
            var tmp = document.createElement('span');
            tmp.innerHTML = icon(I[n.getAttribute('data-ic')], +n.getAttribute('data-s') || 16, +n.getAttribute('data-st') || 1.6, n.getAttribute('data-c') || '');
            n.parentNode.replaceChild(tmp.firstChild, n);
        });
        $$('[data-logo]').forEach(function (n) { n.innerHTML = logo(+n.getAttribute('data-logo')); });
    }

    /* ---------------- helpers (money, text, numbers) ---------------- */
    function money(n, d) {
        d = d === undefined ? 2 : d;
        var s = Math.abs(n).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
        return (n < 0 ? '-' : '') + 'JOD ' + s;
    }
    function compact(n) {
        var a = Math.abs(n), sign = n < 0 ? '-' : '';
        function f(v, u) { var d = v >= 100 ? 0 : v >= 10 ? 1 : 2; return sign + 'JOD ' + parseFloat(v.toFixed(d)) + u; }
        if (a >= 1e9) return f(a / 1e9, 'B');
        if (a >= 1e6) return f(a / 1e6, 'M');
        if (a >= 1e3) return f(a / 1e3, 'K');
        return sign + 'JOD ' + Math.round(a);
    }
    function percentages(values) {
        var total = values.reduce(function (a, b) { return a + Math.max(0, b); }, 0);
        if (!total) return values.map(function () { return 0; });
        var raw = values.map(function (v) { return Math.max(0, v) / total * 100; });
        var out = raw.map(Math.floor);
        var left = 100 - out.reduce(function (a, b) { return a + b; }, 0);
        var order = raw.map(function (r, i) { return [r - Math.floor(r), i]; }).sort(function (a, b) { return b[0] - a[0] || a[1] - b[1]; });
        for (var k = 0; left > 0; k = (k + 1) % order.length, left--) out[order[k][1]]++;
        return out;
    }
    function mulberry(seed) {
        var a = seed >>> 0;
        return function () {
            a = (a + 0x6d2b79f5) >>> 0;
            var t = a;
            t = Math.imul(t ^ (t >>> 15), t | 1);
            t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
            return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
        };
    }
    function series(seed, n, vol, drift) {
        var r = mulberry(seed), out = [1];
        for (var i = 1; i < n; i++) out.push(out[i - 1] * (1 + drift + (r() - 0.5) * vol));
        var last = out[n - 1];
        return out.map(function (v) { return v / last; });
    }
    function sparkPath(values, w, h, pad) {
        pad = pad === undefined ? 4 : pad;
        var lo = Math.min.apply(null, values), hi = Math.max.apply(null, values), span = hi - lo || 1;
        var line = values.map(function (v, i) {
            return (i ? 'L' : 'M') + (i / (values.length - 1) * w).toFixed(1) + ' ' + (pad + (1 - (v - lo) / span) * (h - pad * 2)).toFixed(1);
        }).join('');
        return { line: line, area: line + 'L' + w + ' ' + h + 'L0 ' + h + 'Z' };
    }
    // *word* becomes the accent colour, \n breaks the line
    function marked(text, wordClass, mask) {
        var out = '';
        text.split('*').forEach(function (part, i) {
            part.split('\n').forEach(function (line, j) {
                if (j > 0) out += '<br>';
                line.split(/[ \t]+/).forEach(function (w) {
                    if (!w) return;
                    var cls = (wordClass || '') + (i % 2 ? ' ttl-gold' : '');
                    var span = '<span class="' + cls + '">' + esc(w) + '</span>';
                    out += (mask ? '<span class="ttl-mask"><span class="ttl-hero-word">' + span + '</span></span>' : span) + ' ';
                });
            });
        });
        return out;
    }
    function isEmail(s) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(s.trim()); }
    function parseAmount(s) { var v = parseFloat(s.replace(/[^0-9.]/g, '')); return isFinite(v) ? Math.round(v * 100) / 100 : 0; }
    function typedAmount(s) {
        var clean = s.replace(/[^0-9.]/g, ''), parts = clean.split('.'), int = parts.shift();
        var head = (int.replace(/^0+(?=\d)/, '') || (parts.length ? '0' : '')).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        return parts.length ? head + '.' + parts.join('').slice(0, 2) : head;
    }
    function seenOnce(el, cb) {
        if (!('IntersectionObserver' in window)) { cb(); return; }
        var io = new IntersectionObserver(function (es) {
            if (es[0].isIntersecting) { io.disconnect(); cb(); }
        }, { rootMargin: '0px 0px -12% 0px' });
        io.observe(el);
    }

    // tween an array of numbers and call apply(values) every frame
    var cur = {}, raf = {};
    function tw(key, target, ms, apply) {
        var start = cur[key] ? cur[key].slice() : target.map(function () { return 0; });
        cancelAnimationFrame(raf[key]);
        if (reduced) { cur[key] = target.slice(); apply(target); return; }
        var t0 = performance.now();
        function step(now) {
            var t = clamp((now - t0) / ms, 0, 1), e = 1 - Math.pow(1 - t, 3);
            var v = target.map(function (x, i) { var a = start[i] === undefined ? 0 : start[i]; return a + (x - a) * e; });
            cur[key] = v;
            apply(v);
            if (t < 1) raf[key] = requestAnimationFrame(step);
        }
        raf[key] = requestAnimationFrame(step);
    }
    function wait(ms) { return new Promise(function (ok) { setTimeout(ok, ms); }); }

    /* ---------------- data ---------------- */
    var COLORS = ['#6C151E', '#0F3D3A', '#c08a4a'];
    var accounts = [
        { id: 'ops', name: 'Operating', kind: 'Cash · Arab Bank', balance: 184520 },
        { id: 'tax', name: 'Tax reserve', kind: 'Set aside for 16% sales tax', balance: 42300 },
        { id: 'pay', name: 'Payroll', kind: 'Payroll account', balance: 61780 }
    ];
    var activity = [
        { id: 'a1', date: 'Dec 03', text: 'Invoice INV-1048 · Al Nour Trading', account: 'Operating', amount: 4200, status: 'Settled' },
        { id: 'a2', date: 'Dec 02', text: 'Supplier bill · Horizon Co.', account: 'Operating', amount: -1850, status: 'Pending' },
        { id: 'a3', date: 'Dec 01', text: 'Sales tax set-aside', account: 'Tax reserve', amount: 672, status: 'Settled' },
        { id: 'a4', date: 'Nov 28', text: 'Payroll · November', account: 'Payroll', amount: -18500, status: 'Settled' },
        { id: 'a5', date: 'Nov 25', text: 'Invoice INV-1044 · Pioneers Bookstore', account: 'Operating', amount: 3150, status: 'Scheduled' }
    ];
    var RANGES = [
        { label: '1M', seed: 11, vol: 0.022, drift: 0.0018, delta: '+2.4%', word: 'month' },
        { label: '3M', seed: 29, vol: 0.04, drift: 0.004, delta: '+7.9%', word: 'quarter' },
        { label: '1Y', seed: 53, vol: 0.06, drift: 0.011, delta: '+31.2%', word: 'year' }
    ];
    var RANGE_SERIES = RANGES.map(function (r) { return series(r.seed, 24, r.vol, r.drift); });
    var last = { amount: 8500, from: 'Operating', to: 'Tax reserve' };
    var scenes = [];

    function total() { return accounts.reduce(function (a, b) { return a + b.balance; }, 0); }
    function byId(id) { return accounts.filter(function (a) { return a.id === id; })[0]; }

    function applyTransfer(t) {
        var from = byId(t.from), to = byId(t.to);
        if (!from || !to) return { ok: false, error: 'Pick two accounts.' };
        if (from.id === to.id) return { ok: false, error: 'Pick two different accounts.' };
        if (!(t.amount > 0)) return { ok: false, error: 'Enter an amount.' };
        var cents = Math.round(t.amount * 100);
        if (cents > Math.round(from.balance * 100)) return { ok: false, error: "That's more than " + from.name + ' holds.' };
        return { ok: true, cents: cents };
    }

    /* ---------------- flow cards ---------------- */
    function flowCard(el, title, amount, note, from, to) {
        el.innerHTML = '<div class="ttl-flow"><div class="ttl-flow-top"><span>' + esc(title) + '</span><b>' + money(amount, 0) + '</b>' + (note ? '<em>' + esc(note) + '</em>' : '') + '</div>' +
            '<div class="ttl-flow-row"><span class="ttl-flow-chip"><i></i>' + esc(from) + '</span>' +
            '<svg class="ttl-svg ttl-flow-arrow" width="44" height="10" viewBox="0 0 44 10" aria-hidden="true"><path d="M1 5h38"/><path d="M35 1l4 4-4 4"/></svg>' +
            '<span class="ttl-flow-chip ttl-flow-chip-b"><i></i>' + esc(to) + '</span></div></div>';
    }
    function drawFlows() {
        flowCard($('#flow1'), 'Internal transfer', last.amount, '', last.from, last.to);
        flowCard($('#flow2'), 'Supplier payment', 12400, 'to supplier', 'Operating', 'Horizon Co.');
    }

    /* ---------------- dashboard ---------------- */
    var D = { view: 'overview', range: 0, focus: '', from: 'tax', to: 'ops', amount: '', memo: '', step: 'edit', err: '', filter: 'all', fresh: false };
    var dash = $('#dash');

    function renderDash() {
        var tot = total();
        var shares = percentages(accounts.map(function (a) { return a.balance; }));
        var navItems = [['overview', 'Overview', I.grid], ['move', 'Move money', I.swap], ['activity', 'Activity', I.list]];
        var h = '<aside class="ttl-side"><div class="ttl-side-brand">' + logo(18) + '<span>Mizan Books</span></div><div class="ttl-side-label">Books</div>';
        navItems.forEach(function (n) {
            h += '<button type="button" class="ttl-side-item" data-act="' + (n[0] === 'move' ? 'move' : 'view') + '" data-v="' + n[0] + '"' + (D.view === n[0] ? ' data-on' : '') + '>' + icon(n[2], 14) + n[1] + '</button>';
        });
        h += '<div class="ttl-side-label">Accounts</div>';
        accounts.forEach(function (a, i) {
            h += '<button type="button" class="ttl-side-acc" data-act="focus" data-id="' + a.id + '"' + (D.view === 'overview' && D.focus === a.id ? ' data-on' : '') + '><i style="background:' + COLORS[i % 3] + '"></i><span>' + esc(a.name) + '</span><small data-n="' + (i + 1) + '" data-f="compact"></small></button>';
        });
        h += '<div class="ttl-side-foot">' + icon(I.doc, 14) + ' Statements</div></aside>';
        h += '<div class="ttl-main"><div class="ttl-dash-head"><div class="ttl-dash-greet"><small>MONDAY, DECEMBER 6</small><h3>Good morning, Ines</h3></div><div class="ttl-dash-actions"><span class="ttl-dash-search">⌕ <em>Search accounts, invoices...</em></span><button type="button" aria-label="Notifications">◦</button><button type="button" aria-label="Add">+</button></div></div><div class="ttl-crumbs ttl-crumbs-ref"><span>Books</span><span aria-hidden="true">/</span><b>Amman Trade Co.</b><span class="ttl-live"><i></i> Live</span></div>';
        h += '<div class="ttl-tabs-sm" role="tablist">';
        navItems.forEach(function (n) {
            h += '<button type="button" role="tab" data-act="' + (n[0] === 'move' ? 'move' : 'view') + '" data-v="' + n[0] + '" aria-selected="' + (D.view === n[0]) + '">' + n[1] + '</button>';
        });
        h += '</div><div class="ttl-view"' + (D.fresh ? '' : ' style="animation:none"') + '>';
        if (D.view === 'overview') h += viewOverview(tot, shares);
        else if (D.view === 'move') h += viewMove();
        else h += viewActivity();
        h += '</div></div>';
        dash.innerHTML = h;
        D.fresh = false;
        afterRender(tot);
    }

    function viewOverview(tot, shares) {
        var r = RANGES[D.range];
        var h = '<div class="ttl-ov-head ttl-ov-ref"><div><div class="ttl-k">Overview</div><div class="ttl-total ttl-total-ref" data-n="0" data-f="money"></div>' +
            '<div class="ttl-delta"><span>' + r.delta + '</span> past ' + r.word + '</div></div>' +
            '<div class="ttl-spark"><div class="ttl-seg" role="tablist">';
        RANGES.forEach(function (x, i) { h += '<button type="button" role="tab" data-act="range" data-i="' + i + '" aria-selected="' + (D.range === i) + '">' + x.label + '</button>'; });
        h += '</div><svg class="ttl-svg ttl-spark-svg" viewBox="0 0 300 84" width="300" height="84" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="spg" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="var(--ttl-gold)" stop-opacity="0.28"/><stop offset="1" stop-color="var(--ttl-gold)" stop-opacity="0"/></linearGradient></defs>' +
            '<path data-sp="area" fill="url(#spg)"/><path data-sp="line" fill="none" stroke="var(--ttl-gold)" stroke-width="1.6" vector-effect="non-scaling-stroke"/></svg></div></div>';
        h += '<div class="ttl-accs ttl-accs-ref">';
        accounts.forEach(function (a, i) {
            h += '<button type="button" class="ttl-acc" data-act="move" data-id="' + a.id + '"' + (D.focus === a.id ? ' data-on' : '') + (D.focus && D.focus !== a.id ? ' data-dim' : '') + ' aria-label="Move money from ' + esc(a.name) + '">' +
                '<span class="ttl-acc-top"><i style="background:' + COLORS[i % 3] + '"></i>' + esc(a.name) + icon(I.arrow, 13, 1.6, 'ttl-acc-go') + '</span>' +
                '<span class="ttl-acc-bal" data-n="' + (i + 1) + '" data-f="money"></span><span class="ttl-acc-kind">' + esc(a.kind) + '</span></button>';
        });
        h += '</div><div class="ttl-dash-mid"><div class="ttl-recent ttl-recent-ref"><div class="ttl-recent-head"><b>Recent activity</b><button type="button" class="ttl-link" data-act="view" data-v="activity">View all</button></div>';
        activity.slice(0, 3).forEach(function (a) {
            h += '<div class="ttl-recent-row"><span class="ttl-led-date">' + esc(a.date) + '</span><span class="ttl-recent-text">' + esc(a.text) + '</span><span class="ttl-led-amt"' + (a.amount > 0 ? ' data-in' : '') + '>' + (a.amount > 0 ? '+' : '') + money(a.amount) + '</span></div>';
        });
        h += '</div><div class="ttl-break ttl-break-ref"><div class="ttl-break-head"><b>Cash breakdown</b><span>Balances held across accounts</span></div><div class="ttl-bar" id="bar">';
        accounts.forEach(function (a, i) {
            h += '<span tabindex="0" data-i="' + i + '" data-w="' + i + '"' + (D.focus && D.focus !== a.id ? ' data-dim' : '') + ' style="background:' + COLORS[i % 3] + '" aria-label="' + esc(a.name) + ' ' + shares[i] + '%"></span>';
        });
        h += '</div><div class="ttl-legend">';
        accounts.forEach(function (a, i) { h += '<span><i style="background:' + COLORS[i % 3] + '"></i>' + shares[i] + '% ' + esc(a.name) + '</span>'; });
        return h + '</div></div></div>';
    }

    function viewMove() {
        var from = byId(D.from), to = byId(D.to), amt = parseAmount(D.amount);
        var h = '<div class="ttl-move"><h3 class="ttl-h3">Move money</h3>';
        if (D.step === 'edit' || D.step === 'error') {
            h += '<form class="ttl-form" id="moveForm" novalidate><div class="ttl-pick"><div class="ttl-pick-col"><div class="ttl-k">From</div>';
            accounts.forEach(function (a) { h += '<button type="button" class="ttl-pill" data-act="pickFrom" data-id="' + a.id + '" aria-pressed="' + (D.from === a.id) + '">' + esc(a.name) + '<small>' + compact(a.balance) + '</small></button>'; });
            h += '</div><button type="button" class="ttl-swap" data-act="swap" aria-label="Swap accounts">' + icon(I.swap, 15) + '</button><div class="ttl-pick-col"><div class="ttl-k">To</div>';
            accounts.forEach(function (a) { h += '<button type="button" class="ttl-pill" data-act="pickTo" data-id="' + a.id + '" aria-pressed="' + (D.to === a.id) + '">' + esc(a.name) + '<small>' + compact(a.balance) + '</small></button>'; });
            h += '</div></div><label class="ttl-field"><span class="ttl-k">Amount</span><span class="ttl-amt"><b>JOD</b><input id="amtIn" inputmode="decimal" placeholder="0.00" value="' + esc(D.amount) + '"></span></label><div class="ttl-chips">';
            [2500, 10000, 50000].forEach(function (v) { h += '<button type="button" data-act="chip" data-v="' + v + '">' + compact(v) + '</button>'; });
            h += '<button type="button" data-act="max">Max</button></div><input class="ttl-memo" id="memoIn" placeholder="Memo (optional)" maxlength="60" value="' + esc(D.memo) + '">';
            if (D.err || D.step === 'error') h += '<p class="ttl-err" role="alert">' + esc(D.err || "The transfer didn't go through. Try again.") + '</p>';
            h += '<button type="submit" class="ttl-btn ttl-btn-dark">Review transfer ' + icon(I.arrow, 15) + '</button></form>';
        } else {
            h += '<div class="ttl-review" aria-live="polite"><div class="ttl-route"><span>' + esc(from.name) + '</span><svg class="ttl-svg ttl-route-line" width="80" height="12" viewBox="0 0 80 12" aria-hidden="true"><path d="M2 6h74M70 1l6 5-6 5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg><span>' + esc(to.name) + '</span></div>' +
                '<div class="ttl-review-amt">' + money(amt) + '</div><dl class="ttl-dl"><div><dt>Posts</dt><dd>Today, before 5pm</dd></div><div><dt>' + esc(from.name) + ' after</dt><dd>' + money(from.balance - (D.step === 'done' ? 0 : amt)) + '</dd></div>';
            if (D.memo.trim()) h += '<div><dt>Memo</dt><dd>' + esc(D.memo.trim()) + '</dd></div>';
            h += '</dl>';
            if (D.step === 'done') {
                h += '<div class="ttl-done"><span class="ttl-done-ic">' + icon(I.check, 16, 2.2) + '</span>Transfer complete<button type="button" class="ttl-link" data-act="reset">New transfer</button><button type="button" class="ttl-link" data-act="view" data-v="overview">See balances</button></div>';
            } else {
                var busy = D.step === 'sending';
                h += '<div class="ttl-row"><button type="button" class="ttl-btn ttl-btn-ghost" data-act="edit"' + (busy ? ' disabled' : '') + '>Edit</button><button type="button" class="ttl-btn ttl-btn-dark" data-act="confirm"' + (busy ? ' disabled data-busy' : '') + '>' + (busy ? 'Sending…' : 'Confirm transfer') + '</button></div>';
            }
            h += '</div>';
        }
        return h + '</div>';
    }

    function viewActivity() {
        var list = activity.filter(function (a) { return D.filter === 'all' ? true : D.filter === 'in' ? a.amount > 0 : a.amount < 0; });
        var h = '<div class="ttl-act"><div class="ttl-act-head"><h3 class="ttl-h3">Activity</h3><div class="ttl-seg" role="tablist">';
        [['all', 'All'], ['in', 'Incoming'], ['out', 'Outgoing']].forEach(function (f) { h += '<button type="button" role="tab" data-act="filter" data-v="' + f[0] + '" aria-selected="' + (D.filter === f[0]) + '">' + f[1] + '</button>'; });
        h += '</div></div><ul class="ttl-ledger">';
        list.forEach(function (a) {
            h += '<li><span class="ttl-led-date">' + esc(a.date) + '</span><span class="ttl-led-text">' + esc(a.text) + '<small>' + esc(a.account) + '</small></span><span class="ttl-led-status" data-s="' + a.status + '">' + a.status + '</span><span class="ttl-led-amt"' + (a.amount > 0 ? ' data-in' : '') + '>' + (a.amount > 0 ? '+' : '') + money(a.amount) + '</span></li>';
        });
        if (!list.length) h += '<li class="ttl-led-empty">Nothing here yet.</li>';
        return h + '</ul></div>';
    }

    function afterRender(tot) {
        if (D.view !== 'overview') return;
        var bal = [tot].concat(accounts.map(function (a) { return a.balance; }));
        var widths = accounts.map(function (a) { return tot ? a.balance / tot * 100 : 0; });
        function applyBal(v) {
            $$('[data-n]', dash).forEach(function (el) {
                var x = v[+el.getAttribute('data-n')];
                el.textContent = el.getAttribute('data-f') === 'compact' ? compact(x) : money(x);
            });
        }
        function applyW(v) { $$('[data-w]', dash).forEach(function (el) { el.style.width = v[+el.getAttribute('data-w')] + '%'; }); }
        function applySp(v) {
            var p = sparkPath(v, 300, 84);
            var a = $('[data-sp=area]', dash), l = $('[data-sp=line]', dash);
            if (a) a.setAttribute('d', p.area);
            if (l) l.setAttribute('d', p.line);
        }
        if (cur.bal) applyBal(cur.bal); else applyBal(bal.map(function () { return 0; }));
        if (cur.wid) applyW(cur.wid); else applyW(widths.map(function () { return 0; }));
        applySp(cur.spark || RANGE_SERIES[D.range]);
        tw('bal', bal, 900, applyBal);
        tw('wid', widths, 900, applyW);
        if (!cur.spark) cur.spark = RANGE_SERIES[D.range].slice();
        tw('spark', RANGE_SERIES[D.range], 700, applySp);
        var bar = $('#bar', dash);
        if (bar) {
            $$('span', bar).forEach(function (s) {
                s.addEventListener('mouseenter', function () { tip(+s.getAttribute('data-i')); });
                s.addEventListener('focus', function () { tip(+s.getAttribute('data-i')); });
                s.addEventListener('blur', function () { tip(-1); });
            });
            bar.addEventListener('mouseleave', function () { tip(-1); });
        }
    }
    function tip(i) {
        var bar = $('#bar', dash), old = $('.ttl-tip', dash);
        if (old) old.parentNode.removeChild(old);
        if (!bar || i < 0) return;
        var w = cur.wid || [], x = 0;
        for (var k = 0; k < i; k++) x += w[k] || 0;
        x += (w[i] || 0) / 2;
        var em = document.createElement('em');
        em.className = 'ttl-tip';
        em.style.left = clamp(x, 12, 88) + '%';
        em.textContent = accounts[i].name + ' · ' + compact(accounts[i].balance);
        bar.appendChild(em);
    }

    function startMove(id) {
        if (id) {
            D.from = id;
            if (id === D.to) D.to = accounts.filter(function (a) { return a.id !== id; })[0].id;
        }
        D.step = 'edit'; D.err = ''; D.view = 'move'; D.fresh = true;
        renderDash();
    }
    function swap() { var t = D.from; D.from = D.to; D.to = t; renderDash(); }

    function confirmTransfer() {
        D.step = 'sending'; renderDash();
        var amt = parseAmount(D.amount), from = byId(D.from), to = byId(D.to);
        wait(950).then(function () {
            var res = applyTransfer({ from: D.from, to: D.to, amount: amt });
            if (!res.ok) { D.step = 'error'; renderDash(); return; }
            from.balance = (Math.round(from.balance * 100) - res.cents) / 100;
            to.balance = (Math.round(to.balance * 100) + res.cents) / 100;
            var d = new Date(), date = d.toLocaleDateString('en-US', { month: 'short', day: '2-digit' }), memo = D.memo.trim() || 'Internal transfer';
            activity.unshift({ id: 'r' + d.getTime(), date: date, text: memo + ' ← ' + from.name, account: to.name, amount: amt, status: 'Settled' });
            activity.unshift({ id: 't' + d.getTime(), date: date, text: memo + ' → ' + to.name, account: from.name, amount: -amt, status: 'Settled' });
            last = { amount: amt, from: from.name, to: to.name };
            D.step = 'done';
            renderDash();
            drawFlows();
            scenes.forEach(function (s) { if (s.refresh) s.refresh(); });
        });
    }

    dash.addEventListener('click', function (e) {
        var b = e.target.closest('[data-act]');
        if (!b) return;
        var act = b.getAttribute('data-act'), id = b.getAttribute('data-id'), v = b.getAttribute('data-v');
        if (act === 'view') { D.view = v; D.fresh = true; renderDash(); }
        else if (act === 'move') startMove(id);
        else if (act === 'focus') { D.view = 'overview'; D.focus = D.focus === id ? '' : id; renderDash(); }
        else if (act === 'range') { D.range = +b.getAttribute('data-i'); renderDash(); }
        else if (act === 'filter') { D.filter = v; D.fresh = true; renderDash(); }
        else if (act === 'pickFrom') { if (id === D.to) swap(); else { D.from = id; renderDash(); } }
        else if (act === 'pickTo') { if (id === D.from) swap(); else { D.to = id; renderDash(); } }
        else if (act === 'swap') swap();
        else if (act === 'chip') { D.amount = typedAmount(v); renderDash(); }
        else if (act === 'max') { D.amount = typedAmount(byId(D.from).balance.toFixed(2)); renderDash(); }
        else if (act === 'edit') { D.step = 'edit'; renderDash(); }
        else if (act === 'confirm') confirmTransfer();
        else if (act === 'reset') { D.amount = ''; D.memo = ''; D.step = 'edit'; renderDash(); }
    });
    dash.addEventListener('input', function (e) {
        if (e.target.id === 'amtIn') { D.amount = typedAmount(e.target.value); e.target.value = D.amount; }
        if (e.target.id === 'memoIn') D.memo = e.target.value;
    });
    dash.addEventListener('submit', function (e) {
        e.preventDefault();
        var res = applyTransfer({ from: D.from, to: D.to, amount: parseAmount(D.amount) });
        if (!res.ok) { D.err = res.error; renderDash(); return; }
        D.err = ''; D.step = 'review'; renderDash();
    });

    /* ---------------- feature scenes ---------------- */
    function sceneSetup(el) {
        var items = ['Chart of accounts', 'Sales tax at 16%', 'Bank account link', 'Import customers and suppliers'];
        var ics = [I.doc, I.shield, I.building, I.swap];
        var done = reduced ? items.length : 0, off = [], timers = [];
        var h = '<div class="ttl-scene ttl-scene-setup"><div class="ttl-setup-card"><div class="ttl-setup-head"><span><b>New company</b><small>Amman Trade Co.</small></span><button type="button" class="ttl-btn ttl-btn-dark ttl-btn-sm" data-run>Add steps ' + icon(I.plus, 14) + '</button></div><ul class="ttl-setup-list">';
        items.forEach(function (t, i) {
            h += '<li><button type="button" data-i="' + i + '"' + (i === items.length - 1 ? ' data-last' : '') + '><span class="ttl-setup-ic">' + icon(ics[i], 15) + '</span>' + t + '<span class="ttl-tick">' + icon(I.check, 13, 2.4) + '</span></button></li>';
        });
        h += '</ul><div class="ttl-setup-foot"><span data-ready></span><span class="ttl-meter"><i data-meter></i></span><span data-time></span></div>' +
            '<svg class="ttl-svg ttl-cursor" width="22" height="22" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3l14 7.5-6.2 1.6L10 18.5z" fill="var(--ttl-ink)" stroke="var(--ttl-paper)" stroke-width="1.4" stroke-linejoin="round"/></svg></div></div>';
        el.innerHTML = h;
        var cursor = $('.ttl-cursor', el);
        function update() {
            var ready = 0;
            $$('.ttl-setup-list button', el).forEach(function (b, i) {
                var on = i < done && off.indexOf(i) < 0;
                if (on) ready++;
                if (on) b.setAttribute('data-on', ''); else b.removeAttribute('data-on');
            });
            $('[data-ready]', el).textContent = ready + ' of ' + items.length + ' ready';
            $('[data-meter]', el).style.width = (ready / items.length * 100) + '%';
            $('[data-time]', el).textContent = ready === items.length ? '3m 40s' : '…';
            if (done >= items.length - 1) cursor.setAttribute('data-at', 'last'); else cursor.removeAttribute('data-at');
            if (done >= items.length) cursor.setAttribute('data-click', ''); else cursor.removeAttribute('data-click');
        }
        function run() {
            timers.forEach(clearTimeout); timers = []; done = 0; off = []; update();
            items.forEach(function (_, i) { timers.push(setTimeout(function () { done = i + 1; update(); }, 520 + i * 560)); });
        }
        el.addEventListener('click', function (e) {
            if (e.target.closest('[data-run]')) { reduced ? (done = items.length, off = [], update()) : run(); return; }
            var b = e.target.closest('.ttl-setup-list button');
            if (!b) return;
            var i = +b.getAttribute('data-i');
            if (i < done) { var k = off.indexOf(i); if (k < 0) off.push(i); else off.splice(k, 1); update(); }
        });
        update();
        return { activate: function (on) { if (on) { reduced ? (done = items.length, update()) : run(); } } };
    }

    function scenePhone(el) {
        var n = 3, state = 'idle';
        el.innerHTML = '<div class="ttl-scene ttl-scene-phone"><span class="ttl-bokeh" aria-hidden="true"></span>' +
            '<div class="ttl-chipfloat ttl-chipfloat-a" aria-hidden="true">' + icon(I.check, 12, 2.4) + ' Invoice paid · JOD 4,200</div><div class="ttl-chipfloat ttl-chipfloat-b" aria-hidden="true">Sales tax due · Dec 28</div>' +
            '<div class="ttl-phone"><div class="ttl-phone-screen"><div class="ttl-phone-status"><span>9:41</span><i></i></div>' +
            '<div class="ttl-phone-k">Cash available</div><div class="ttl-phone-bal" data-bal></div>' +
            '<svg class="ttl-svg ttl-phone-chart" viewBox="0 0 180 48" width="180" height="48" preserveAspectRatio="none" aria-hidden="true"><path d="M0 40 C20 36 28 30 44 31 S70 18 88 22 118 8 136 12 164 4 180 6" fill="none" stroke="var(--ttl-gold)" stroke-width="1.8"/></svg>' +
            '<div class="ttl-phone-card"><span>Waiting for approval</span><b>JOD 6,840 · 4 invoices</b></div>' +
            '<button type="button" class="ttl-phone-btn" data-open>Approve invoices</button>' +
            '<div class="ttl-phone-sheet" data-sheet><div class="ttl-phone-grip"></div><div data-body></div></div></div></div></div>';
        var sheet = $('[data-sheet]', el), body = $('[data-body]', el), btn = $('[data-open]', el);
        function refresh() { $('[data-bal]', el).textContent = compact(accounts[0].balance); }
        function drawBody() {
            if (state === 'sent') {
                body.innerHTML = '<div class="ttl-phone-sent"><span class="ttl-done-ic">' + icon(I.check, 16, 2.4) + '</span><b>' + n + ' invoice' + (n > 1 ? 's' : '') + ' approved</b><small>Saved in the audit log</small><button type="button" data-close>Done</button></div>';
            } else {
                body.innerHTML = '<b>Batch approval</b><div class="ttl-phone-amt" data-amt>' + n + ' invoice' + (n > 1 ? 's' : '') + '</div><input type="range" min="1" max="4" value="' + n + '" aria-label="Invoices to approve" class="ttl-range" style="--ttl-fill:' + ((n - 1) / 3 * 100) + '%"><button type="button" data-send' + (state === 'sending' ? ' disabled' : '') + '>' + (state === 'sending' ? 'Approving…' : 'Approve now') + '</button>';
            }
            btn.textContent = state === 'sent' ? 'Approved ✓' : 'Approve invoices';
        }
        el.addEventListener('click', function (e) {
            if (e.target.closest('[data-open]')) sheet.setAttribute('data-open', '');
            if (e.target.closest('[data-close]')) sheet.removeAttribute('data-open');
            if (e.target.closest('[data-send]')) { state = 'sending'; drawBody(); setTimeout(function () { state = 'sent'; drawBody(); }, 900); }
        });
        el.addEventListener('input', function (e) {
            if (e.target.type !== 'range') return;
            n = +e.target.value;
            e.target.style.setProperty('--ttl-fill', ((n - 1) / 3 * 100) + '%');
            $('[data-amt]', el).textContent = n + ' invoice' + (n > 1 ? 's' : '');
        });
        drawBody(); refresh();
        return { refresh: refresh, activate: function (on) { if (!on) sheet.removeAttribute('data-open'); } };
    }

    var uid = 0;
    function sceneReport(el) {
        var key = 'rep' + (uid++), by = 'accounts', active = false;
        var CUST = [['Al Nour', 0.46], ['Horizon', 0.37], ['Others', 0.17]];
        el.innerHTML = '<div class="ttl-scene ttl-scene-report"><div class="ttl-rep-card ttl-rep-back" aria-hidden="true"></div><div class="ttl-rep-card">' +
            '<div class="ttl-rep-head"><b>Overview</b><div class="ttl-seg" role="tablist"><button type="button" role="tab" data-by="accounts" aria-selected="true">Accounts</button><button type="button" role="tab" data-by="customers" aria-selected="false">Customers</button></div></div>' +
            '<div class="ttl-k">Total balance</div><div class="ttl-rep-total" data-t></div><div class="ttl-rep-row" data-row></div>' +
            '<div class="ttl-break-head"><b>Cash breakdown</b><span data-sub>By account</span></div><div class="ttl-bar ttl-bar-lg" data-bar></div><div class="ttl-legend" data-leg></div></div></div>';
        function parts() {
            var tot = total();
            return by === 'accounts' ? accounts.map(function (a) { return { name: a.name, v: a.balance }; }) : CUST.map(function (c) { return { name: c[0], v: tot * c[1] }; });
        }
        function draw() {
            var p = parts(), pct = percentages(p.map(function (x) { return x.v; })), tot = total();
            $('[data-sub]', el).textContent = by === 'accounts' ? 'By account' : 'By customer';
            $$('[data-by]', el).forEach(function (b) { b.setAttribute('aria-selected', b.getAttribute('data-by') === by); });
            $('[data-row]', el).innerHTML = p.map(function (x, i) { return '<div><span><i style="background:' + COLORS[i % 3] + '"></i>' + esc(x.name) + '</span><b>' + compact(x.v) + '</b></div>'; }).join('');
            $('[data-bar]', el).innerHTML = p.map(function (x, i) { return '<span data-w="' + i + '" style="background:' + COLORS[i % 3] + '"></span>'; }).join('');
            $('[data-leg]', el).innerHTML = p.map(function (x, i) { return '<span><i style="background:' + COLORS[i % 3] + '"></i>' + pct[i] + '% ' + esc(x.name) + '</span>'; }).join('');
            tw(key + 'w', p.map(function (x) { return active && tot ? x.v / tot * 100 : 0; }), 1000, function (v) { $$('[data-w]', el).forEach(function (s) { s.style.width = v[+s.getAttribute('data-w')] + '%'; }); });
            tw(key + 't', [active ? tot : 0], 1400, function (v) { $('[data-t]', el).textContent = money(v[0]); });
        }
        el.addEventListener('click', function (e) {
            var b = e.target.closest('[data-by]');
            if (b) { by = b.getAttribute('data-by'); draw(); }
        });
        draw();
        return { refresh: draw, activate: function (on) { active = on; draw(); } };
    }

    function buildScenes() {
        var makers = [sceneSetup, scenePhone, sceneReport];
        $$('[data-layer]').forEach(function (l) { var i = +l.getAttribute('data-layer'); var s = makers[i](l); s.i = i; scenes.push(s); });
        $$('[data-inline]').forEach(function (l) { var i = +l.getAttribute('data-inline'); var s = makers[i](l); s.i = i; scenes.push(s); });
    }
    function setFeat(i) {
        $('#stage').setAttribute('data-scene', i);
        $$('[data-layer]').forEach(function (l) { if (+l.getAttribute('data-layer') === i) l.setAttribute('data-on', ''); else l.removeAttribute('data-on'); });
        $$('[data-feat]').forEach(function (f) { if (+f.getAttribute('data-feat') === i) f.setAttribute('data-on', ''); else f.removeAttribute('data-on'); });
        scenes.forEach(function (s) { if (s.activate) s.activate(s.i === i); });
    }

    /* ---------------- calculator ---------------- */
    function buildCalc() {
        var MIN = 10000, MAX = 1000000, DOTS = 500, sales = 120000, seen = false;
        var dots = $('#dots'), range = $('#covRange');
        var dh = '';
        for (var i = 0; i < DOTS; i++) dh += '<i style="transition-delay:' + (reduced ? 0 : Math.min(i, 400) * 1.4) + 'ms"></i>';
        dots.innerHTML = dh;
        var dotEls = $$('i', dots);
        $('#covMin').textContent = compact(MIN);
        $('#covMax').textContent = compact(MAX);
        function salesAt(t) {
            var v = MIN * Math.pow(MAX / MIN, clamp(t, 0, 1));
            var step = v >= 1e5 ? 1e4 : v >= 1e4 ? 5e3 : 1e3;
            return clamp(Math.round(v / step) * step, MIN, MAX);
        }
        function posOf(v) { return clamp(Math.log(clamp(v, MIN, MAX) / MIN) / Math.log(MAX / MIN), 0, 1); }
        function update() {
            var pos = posOf(sales);
            $('#covDep').textContent = compact(sales);
            range.value = Math.round(pos * 1000);
            range.style.setProperty('--ttl-fill', pos * 100 + '%');
            var s = seen ? sales : 0, lit = seen ? Math.round(pos * DOTS) : 0;
            tw('calc', [s * 0.16, s / 850, s * 1.16], 700, function (v) {
                $('#covTax').textContent = compact(v[0]);
                $('#covInv').textContent = Math.round(v[1]);
                $('#covTot').textContent = compact(v[2]);
            });
            dotEls.forEach(function (d, i) { if (i < lit) d.setAttribute('data-on', ''); else d.removeAttribute('data-on'); });
        }
        range.addEventListener('input', function () { sales = salesAt(+range.value / 1000); update(); });
        seenOnce($('#calc'), function () { seen = true; update(); });
        update();
    }

    /* ---------------- pricing ---------------- */
    function buildPricing() {
        var n = 3;
        function update() {
            $('#nOut').textContent = n;
            var a = n * 1500 + 2400, b = n * 29 * 12, top = Math.max(a, b);
            tw('priceBars', [a, b], 600, function (v) {
                $('#barA').style.width = (v[0] / top * 100) + '%';
                $('#barB').style.width = (v[1] / top * 100) + '%';
                $('#valA').textContent = money(v[0], 0) + '/yr';
                $('#valB').textContent = money(v[1], 0) + '/yr';
            });
        }
        $('#nMinus').addEventListener('click', function () { n = Math.max(1, n - 1); update(); });
        $('#nPlus').addEventListener('click', function () { n = Math.min(40, n + 1); update(); });
        $('#addonBtn').addEventListener('click', function () {
            var open = $('#addonBox').hasAttribute('data-open');
            if (open) { $('#addonBox').removeAttribute('data-open'); $('#addonPlus').removeAttribute('data-open'); }
            else { $('#addonBox').setAttribute('data-open', ''); $('#addonPlus').setAttribute('data-open', ''); }
            this.setAttribute('aria-expanded', !open);
        });
        update();
    }

    function buildFaq() {
        var items = $$('#faqList li');
        items.forEach(function (li) {
            li.querySelector('button').addEventListener('click', function () {
                var open = li.querySelector('.ttl-collapse').hasAttribute('data-open');
                items.forEach(function (o) {
                    o.querySelector('.ttl-collapse').removeAttribute('data-open');
                    o.querySelector('.ttl-plus').removeAttribute('data-open');
                    o.querySelector('button').setAttribute('aria-expanded', 'false');
                });
                if (!open) {
                    li.querySelector('.ttl-collapse').setAttribute('data-open', '');
                    li.querySelector('.ttl-plus').setAttribute('data-open', '');
                    li.querySelector('button').setAttribute('aria-expanded', 'true');
                }
            });
        });
    }

    /* ---------------- stats ---------------- */
    function buildStats() {
        var stats = [{ v: 16, s: '%', l: 'Sales tax tracked on every invoice' }, { v: 100, s: '%', l: 'Entries numbered in order, no gaps' }, { v: 5, s: ' min', l: 'To set up your books' }];
        var box = $('#stats');
        box.innerHTML = stats.map(function (s, i) { return '<div class="ttl-stat"><span class="ttl-stat-rule" aria-hidden="true"></span><b data-s="' + i + '">0' + s.s + '</b><span>' + s.l + '</span></div>'; }).join('');
        seenOnce(box, function () {
            tw('stats', stats.map(function (s) { return s.v; }), 1600, function (v) {
                $$('[data-s]', box).forEach(function (b, i) { b.textContent = Math.round(v[i]) + stats[i].s; });
            });
        });
    }

    /* ---------------- art, dial ---------------- */
    function buildArt() {
        $$('.ttl-res-thumb').forEach(function (el) {
            var art = el.getAttribute('data-art'), i = +el.getAttribute('data-i'), h = '';
            if (art === 'dashboard') {
                h = '<div class="ttl-art ttl-art-dash" aria-hidden="true"><div class="ttl-art-win"><i></i><i></i><i></i><span class="ttl-art-side"></span><b>JOD 288,600</b><span class="ttl-art-bars"><em style="width:30%"></em><em style="width:62%"></em><em style="width:8%"></em></span><span class="ttl-art-rows"></span></div></div>';
            } else if (art === 'report') {
                var bars = '';
                for (var k = 0; k < 12; k++) { var bh = 12 + ((k * 37) % 41); bars += '<rect x="' + (k * 10) + '" y="' + (60 - bh) + '" width="6" height="' + bh + '" fill="' + (k === 9 ? 'var(--ttl-gold)' : 'var(--ttl-ink)') + '" opacity="' + (k === 9 ? 1 : 0.18) + '"/>'; }
                h = '<div class="ttl-art ttl-art-report" aria-hidden="true"><div class="ttl-art-paper"><small>Guide · Tax</small><b>Sales tax<br>at 16%,<br>made clear</b><svg class="ttl-svg" viewBox="0 0 120 60" width="120" height="60">' + bars + '</svg></div></div>';
            } else {
                var lines = art === 'multi' ? 3 : 1, g = '';
                var strokes = ['var(--ttl-gold)', 'var(--ttl-ink)', 'var(--ttl-chart-c)'];
                for (var j = 0; j < lines; j++) {
                    var p = sparkPath(series(7 + i * 13 + j * 5, 24, 0.12, 0.03 - j * 0.012), 240, 140, 18 + j * 8);
                    g += (j === 0 ? '<path d="' + p.area + '" fill="url(#rg' + i + ')"/>' : '') + '<path d="' + p.line + '" fill="none" stroke="' + strokes[j] + '" stroke-width="1.8" vector-effect="non-scaling-stroke"/>';
                }
                h = '<div class="ttl-art ttl-art-chart" aria-hidden="true"><svg class="ttl-svg" viewBox="0 0 240 140" width="240" height="140" preserveAspectRatio="none"><defs><linearGradient id="rg' + i + '" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="var(--ttl-gold)" stop-opacity="0.25"/><stop offset="1" stop-color="var(--ttl-gold)" stop-opacity="0"/></linearGradient></defs>' +
                    [28, 56, 84, 112].map(function (y) { return '<line x1="0" x2="240" y1="' + y + '" y2="' + y + '" stroke="var(--ttl-rule)"/>'; }).join('') + g + '</svg></div>';
            }
            el.innerHTML = h;
        });
    }
    function buildDial() {
        var ticks = '';
        for (var i = 0; i < 72; i++) {
            var a = i / 72 * Math.PI * 2, long = i % 6 === 0, r1 = long ? 128 : 136;
            ticks += '<line x1="' + (160 + Math.cos(a) * r1) + '" y1="' + (160 + Math.sin(a) * r1) + '" x2="' + (160 + Math.cos(a) * 146) + '" y2="' + (160 + Math.sin(a) * 146) + '" stroke="var(--ttl-deep-ink)" stroke-opacity="' + (long ? 0.7 : 0.3) + '"/>';
        }
        $('#dial').innerHTML = '<svg class="ttl-svg ttl-dial" viewBox="0 0 320 320" width="320" height="320" aria-hidden="true"><circle cx="160" cy="160" r="152" fill="none" stroke="var(--ttl-deep-muted)" stroke-opacity="0.35"/><g class="ttl-dial-ticks">' + ticks + '</g>' +
            '<g class="ttl-dial-ring"><circle cx="160" cy="160" r="112" fill="none" stroke="var(--ttl-deep-muted)" stroke-opacity="0.4" stroke-dasharray="2 6"/><circle cx="160" cy="48" r="5" fill="var(--ttl-gold)"/><circle cx="272" cy="160" r="3" fill="var(--ttl-deep-ink)"/></g>' +
            '<circle cx="160" cy="160" r="88" fill="none" stroke="var(--ttl-deep-muted)" stroke-opacity="0.3"/><circle cx="160" cy="160" r="66" fill="var(--ttl-lilac)"/><circle cx="160" cy="160" r="44" fill="var(--ttl-deep)" fill-opacity="0.12"/>' +
            '<g transform="translate(136 134)" fill="none" stroke="var(--ttl-lilac-ink)" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"><path d="M4 44h40M8 44V22l16-12 16 12v22M18 44V32h12v12"/><circle cx="24" cy="22" r="3" fill="var(--ttl-gold)" stroke="none"/></g></svg>';
    }

    /* ---------------- nav ---------------- */
    function buildNav() {
        var nav = $('#ttlNav'), box = $('#navBox'), prod = $('#prod'), panel = $('#prodPanel'), pbtn = $('#prodBtn'), burger = $('#burger'), sheet = $('#sheet');
        burger.innerHTML = icon(I.menu, 18);
        function setProd(o) { if (o) panel.setAttribute('data-open', ''); else panel.removeAttribute('data-open'); pbtn.setAttribute('aria-expanded', o); }
        function setSheet(o) {
            if (o) sheet.setAttribute('data-open', ''); else sheet.removeAttribute('data-open');
            burger.setAttribute('aria-expanded', o);
            burger.innerHTML = icon(o ? I.close : I.menu, 18);
        }
        prod.addEventListener('mouseenter', function () { setProd(true); });
        prod.addEventListener('mouseleave', function () { setProd(false); });
        pbtn.addEventListener('click', function () { setProd(!panel.hasAttribute('data-open')); });
        burger.addEventListener('click', function () { setSheet(!sheet.hasAttribute('data-open')); });
        document.addEventListener('pointerdown', function (e) { if (!box.contains(e.target)) { setProd(false); setSheet(false); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setProd(false); setSheet(false); } });
        root.addEventListener('click', function (e) {
            var a = e.target.closest('a[href^="#"]');
            if (!a) return;
            e.preventDefault();
            setProd(false); setSheet(false);
            var id = a.getAttribute('href').slice(1);
            if (!id) return;
            var el = id === 'top' ? root : root.querySelector('[data-sec="' + id + '"]');
            if (!el) return;
            el.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
            if (id === 'get-started') openCta();
        });
        var sentinel = $('.ttl-sentinel');
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (es) {
                if (es[0].isIntersecting) nav.removeAttribute('data-scrolled'); else nav.setAttribute('data-scrolled', '');
            }).observe(sentinel);
        }
    }

    /* ---------------- call to action ---------------- */
    var ctaOpen = false;
    function openCta() {
        setCtaOpen(true);
        setTimeout(function () { $('#ctaEmail').focus({ preventScroll: true }); }, reduced ? 0 : 650);
    }
    function setCtaOpen(o) {
        ctaOpen = o;
        var m = $('#morph');
        if (o) m.setAttribute('data-open', ''); else m.removeAttribute('data-open');
        $('#ctaEmail').tabIndex = o ? 0 : -1;
    }
    function buildCta() {
        var form = $('#ctaForm'), input = $('#ctaEmail'), morph = $('#morph'), msg = $('#ctaMsg'), go = $('#ctaGo'), busy = false;
        go.innerHTML = icon(I.arrow, 16);
        function bad(text) {
            morph.setAttribute('data-bad', '');
            msg.innerHTML = '<p class="ttl-err" role="alert">' + text + '</p>';
        }
        input.addEventListener('input', function () { if (!busy) { morph.removeAttribute('data-bad'); msg.innerHTML = ''; } });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!ctaOpen) { setCtaOpen(true); setTimeout(function () { input.focus(); }, reduced ? 0 : 420); return; }
            if (!isEmail(input.value)) { bad('Enter a work email like name@company.com.'); input.focus(); return; }
            busy = true;
            go.innerHTML = '<span class="ttl-spin"></span>';
            var token = form.querySelector('input[name=_token]');
            var fd = new FormData(form);
            fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.value : '' } })
                .then(function (r) { return r.ok || r.redirected; })
                .catch(function () { return false; })
                .then(function (ok) {
                    busy = false;
                    go.innerHTML = icon(I.arrow, 16);
                    if (!ok) { bad("That didn't go through. Try again in a moment."); return; }
                    form.outerHTML = '<div class="ttl-cta-done" role="status"><span class="ttl-done-ic">' + icon(I.check, 16, 2.4) + '</span>Thanks. We will follow up at ' + esc(input.value.trim()) + '.</div>';
                    msg.innerHTML = '';
                });
        });
        if (window.gsap && !reduced) {
            var card = $('#ctaCard');
            var blobs = $$('.ttl-blob', card);
            var movers = blobs.map(function (b, i) {
                return { x: gsap.quickTo(b, 'x', { duration: 1.4 + i * 0.5, ease: 'power3.out' }), y: gsap.quickTo(b, 'y', { duration: 1.4 + i * 0.5, ease: 'power3.out' }) };
            });
            var k = [0.35, -0.25, 0.18];
            card.addEventListener('pointermove', function (e) {
                var r = card.getBoundingClientRect(), dx = e.clientX - r.left - r.width / 2, dy = e.clientY - r.top - r.height / 2;
                movers.forEach(function (m, i) { m.x(dx * k[i]); m.y(dy * k[i]); });
            });
        }
    }

    /* ---------------- scroll motion (GSAP + ScrollTrigger) ---------------- */
    function buildMotion() {
        if (!window.gsap || !window.ScrollTrigger) return;
        gsap.registerPlugin(ScrollTrigger);
        var q = function (s) { return $$(s); };
        var one = function (s) { return $(s); };
        var mm = gsap.matchMedia();
        mm.add({ motion: '(prefers-reduced-motion: no-preference)', wide: '(min-width: 900px)' }, function (ctx) {
            var wide = ctx.conditions.wide;
            if (!ctx.conditions.motion) return;

            gsap.fromTo(q('.ttl-progress'), { scaleX: 0 }, { scaleX: 1, ease: 'none', scrollTrigger: { trigger: root, start: 'top top', end: 'bottom bottom', scrub: 0.3 } });

            gsap.timeline({ defaults: { ease: 'power4.out' } })
                .from(q('.ttl-hero-word'), { yPercent: 118, rotate: 3, duration: 1.15, stagger: 0.055 })
                .from(q('.ttl-hero-fade'), { y: 18, autoAlpha: 0, duration: 0.9, stagger: 0.08 }, '-=0.8')
                .from(q('.ttl-device-wrap'), { y: 140, autoAlpha: 0, duration: 1.3 }, '-=0.75')
                .from(q('.ttl-float'), { x: 70, autoAlpha: 0, duration: 1.1, stagger: 0.14 }, '-=0.9');

            gsap.fromTo(one('.ttl-device'), { rotateX: wide ? 24 : 12, scale: wide ? 0.9 : 0.96, y: wide ? -10 : 0 },
                { rotateX: 0, scale: 1, y: 0, ease: 'none', scrollTrigger: { trigger: one('.ttl-device-wrap'), start: 'top 96%', end: wide ? 'top 18%' : 'top 40%', scrub: 0.7 } });
            if (wide) q('.ttl-float-in').forEach(function (el, i) {
                gsap.to(el, { y: -70 - i * 60, rotate: i ? 2 : -2, ease: 'none', scrollTrigger: { trigger: one('.ttl-hero'), start: 'top top', end: 'bottom top', scrub: true } });
            });
            gsap.to(q('.ttl-hero-glow'), { yPercent: 30, scale: 1.25, ease: 'none', scrollTrigger: { trigger: one('.ttl-hero'), start: 'top top', end: 'bottom top', scrub: true } });

            var words = q('.ttl-bword');
            if (words.length) gsap.fromTo(words, { opacity: 0.14 }, { opacity: 1, stagger: 0.05, ease: 'none', scrollTrigger: { trigger: one('.ttl-benefits-text'), start: 'top 82%', end: 'bottom 48%', scrub: true } });
            gsap.fromTo(q('.ttl-stat-rule'), { scaleX: 0 }, { scaleX: 1, duration: 1.2, ease: 'power3.inOut', stagger: 0.12, scrollTrigger: { trigger: one('.ttl-stats'), start: 'top 85%', once: true } });

            q('.ttl-stage, .ttl-feat-inline').forEach(function (el) {
                gsap.fromTo(el, { clipPath: 'inset(10% 8% 10% 8% round 36px)', scale: 0.96 },
                    { clipPath: 'inset(0% 0% 0% 0% round 14px)', scale: 1, ease: 'none', scrollTrigger: { trigger: el, start: 'top 92%', end: 'top 40%', scrub: 0.6 } });
            });

            var rise = q('[data-ttl-rise]');
            gsap.set(rise, { y: 34, autoAlpha: 0 });
            ScrollTrigger.batch(rise, { start: 'top 90%', once: true, onEnter: function (els) { gsap.to(els, { y: 0, autoAlpha: 1, duration: 0.95, ease: 'power3.out', stagger: 0.07, overwrite: true }); } });
            gsap.fromTo(q('.ttl-price-check path'), { strokeDashoffset: 26 }, { strokeDashoffset: 0, duration: 0.7, ease: 'power2.out', stagger: 0.15, scrollTrigger: { trigger: one('.ttl-price-list'), start: 'top 80%', once: true } });

            var ctaCard = one('.ttl-cta');
            gsap.fromTo(ctaCard, { scale: 0.9, borderRadius: 44 }, { scale: 1, borderRadius: 10, ease: 'none', scrollTrigger: { trigger: ctaCard, start: 'top 98%', end: 'top 45%', scrub: 0.6 } });
            var op = one('.ttl-op');
            gsap.to(q('.ttl-dial-ticks'), { rotation: 140, svgOrigin: '160 160', ease: 'none', scrollTrigger: { trigger: op, start: 'top bottom', end: 'bottom top', scrub: 0.5 } });
            gsap.to(q('.ttl-dial-ring'), { rotation: -220, svgOrigin: '160 160', ease: 'none', scrollTrigger: { trigger: op, start: 'top bottom', end: 'bottom top', scrub: 0.8 } });
            gsap.from(q('.ttl-res-card'), { y: 60, autoAlpha: 0, rotate: 1.5, duration: 1, ease: 'power3.out', stagger: 0.1, scrollTrigger: { trigger: one('.ttl-res-grid'), start: 'top 85%', once: true } });

            gsap.from(q('.ttl-bigmark span'), { yPercent: 105, ease: 'none', stagger: 0.04, scrollTrigger: { trigger: one('.ttl-bigmark'), start: 'top bottom', end: 'bottom bottom', scrub: 0.6 } });
        });
        var t = 0;
        if (window.ResizeObserver) new ResizeObserver(function () { clearTimeout(t); t = setTimeout(function () { ScrollTrigger.refresh(); }, 160); }).observe(root);
    }

    /* ---------------- start ---------------- */
    $('#heroTitle').innerHTML = marked('*Clear books,*\nordered entries,\nfaster decisions', '', true);
    $('#benefitsText').innerHTML = marked("Accounting is complicated, but it doesn't need to be scattered. With *Mizan,* record sales, expenses and Jordanian tax in one clear, auditable place.", 'ttl-bword');
    $('#covTitle').innerHTML = marked('Every dinar *accounted for,*\nwith 16% sales tax tracked automatically');
    $('#faqTitle').innerHTML = marked('Everything you\nneed to *know*');
    $('#ctaTitle').innerHTML = marked('Take control of\nyour *books* today');
    $('#opTitle').innerHTML = marked('Ready for\n*clear books?*');
    $('#resTitle').innerHTML = marked('*Helpful resources* to get you up and running\nwith accounting built for Jordan');
    $('#bigmark').innerHTML = 'Mizan'.split('').map(function (c) { return '<span>' + c + '</span>'; }).join('');

    paintIcons();
    drawFlows();
    renderDash();
    buildNav();
    buildScenes();
    buildCalc();
    buildPricing();
    buildFaq();
    buildStats();
    buildArt();
    buildDial();
    buildCta();
    paintIcons();
    setFeat(0);
    if ('IntersectionObserver' in window) {
        var fio = new IntersectionObserver(function (es) {
            es.forEach(function (e) { if (e.isIntersecting) setFeat(+e.target.getAttribute('data-feat')); });
        }, { rootMargin: '-45% 0px -45% 0px' });
        $$('[data-feat]').forEach(function (b) { fio.observe(b); });
    }
    window.addEventListener('load', buildMotion);
})();
</script>
@endsection