@extends('layouts.app')

@section('title', 'Mizan — Books that balance')

@section('content')
<style>
html{scroll-behavior:smooth}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}}

.mz{--ink:var(--mizan-ink,#445662);--blue:var(--mizan-blue,#8FA4B0);--fig:var(--mizan-accent,#5A4155);--orchid:var(--mizan-accent-soft,#B07A9C);--orchid-l:var(--mizan-accent-light,#D3A8C4);--fig-d:var(--mizan-accent-deep,#7B5A70);--paper:var(--mizan-paper,#EFEAD9);--mist:var(--mizan-paper-soft,#DCE5EA);--card:var(--mizan-surface,#F8F5EA);--muted:var(--mizan-muted,#5A6872);--line:var(--mizan-line,#D8D0BA);--timber:var(--mizan-timber,#9D836C);--night:var(--mizan-night,#1E2830);--night-2:var(--mizan-night-surface,#26323B);--night-line:var(--mizan-night-line,#445662);--night-muted:var(--mizan-night-muted,#A9B5BC);--text:#27313a;--good:#3f8a6b;--bad:#b4485a;
  position:relative;background:var(--paper);color:var(--text);font-family:var(--mizan-font,"Plus Jakarta Sans","Segoe UI",system-ui,sans-serif);font-size:16px;line-height:1.6;-webkit-font-smoothing:antialiased;overflow-x:clip}
.mz *,.mz *::before,.mz *::after{box-sizing:border-box}
.mz h1,.mz h2,.mz h3,.mz p,.mz ul,.mz dl,.mz dd{margin:0;padding:0}
.mz ul{list-style:none}
.mz a{color:inherit;text-decoration:none}
.mz button{font:inherit;color:inherit;background:none;border:0;padding:0;cursor:pointer}
.mz input{font:inherit;color:inherit}
.mz :focus-visible{outline:3px solid var(--orchid);outline-offset:3px;border-radius:8px}
.mz-wrap{width:100%;max-width:1200px;margin:0 auto;padding:0 24px;position:relative}
.mz-sec{position:relative;padding:112px 0;scroll-margin-top:68px}
.mz-mist{background:var(--mist)}
.mz-dark{background:var(--night);color:#eef0ec}
.mz-i{width:16px;height:16px;flex:none;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

/* type */
.mz-h1{font-size:clamp(40px,5.8vw,76px);line-height:1.02;letter-spacing:-.045em;font-weight:800}
.mz-h2{font-size:clamp(30px,4vw,50px);line-height:1.08;letter-spacing:-.04em;font-weight:800}
.mz-h1 em,.mz-h2 em{font-style:normal;background:linear-gradient(100deg,var(--fig),var(--orchid));-webkit-background-clip:text;background-clip:text;color:transparent}
.mz-dark .mz-h2 em{background:linear-gradient(100deg,var(--orchid-l),#fff);-webkit-background-clip:text;background-clip:text}
.mz-label{display:inline-flex;align-items:center;gap:10px;font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--orchid)}
.mz-label::before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor;animation:mz-ping 2.4s ease-out infinite}
@keyframes mz-ping{0%{box-shadow:0 0 0 0 rgba(176,122,156,.6)}80%,100%{box-shadow:0 0 0 9px transparent}}
.mz-head{max-width:720px;margin-bottom:56px;display:flex;flex-direction:column;gap:16px}
.mz-head p,.mz-lead{font-size:17px;color:var(--muted);max-width:560px}
.mz-dark .mz-lead,.mz-dark .mz-head p{color:var(--night-muted)}
.mz-fine{font-size:12px;line-height:1.5;color:var(--muted)}
.mz-dark .mz-fine{color:var(--night-muted)}

/* buttons */
.mz-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;height:48px;padding:0 24px;border-radius:999px;font-size:15px;font-weight:700;white-space:nowrap;transition:transform .25s,box-shadow .25s,background-color .25s,opacity .2s}
.mz-btn:hover:not(:disabled){transform:translateY(-2px)}
.mz-btn:active:not(:disabled){transform:scale(.98)}
.mz-btn:disabled{opacity:.45;cursor:not-allowed}
.mz-btn-sm{height:38px;padding:0 16px;font-size:13px}
.mz-btn-fig{background:var(--fig);color:#f6efe4;box-shadow:0 16px 30px -18px var(--fig)}
.mz-btn-fig:hover:not(:disabled){box-shadow:0 20px 34px -16px var(--fig)}
.mz-btn-ghost{border:1px solid var(--line);background:var(--card);color:var(--text)}
.mz-btn-light{background:var(--paper);color:var(--fig)}
.mz-link{font-size:13px;font-weight:600;color:var(--muted);text-decoration:underline;text-underline-offset:3px}
.mz-link:hover{color:var(--text)}

/* nav */
.mz-nav{position:sticky;top:0;z-index:50;transition:background-color .3s,box-shadow .3s}
.mz-nav.is-scrolled{background:color-mix(in srgb,var(--paper) 84%,transparent);backdrop-filter:saturate(1.4) blur(14px);-webkit-backdrop-filter:saturate(1.4) blur(14px);box-shadow:0 1px 0 var(--line)}
.mz-nav-in{position:relative;max-width:1200px;margin:0 auto;height:68px;padding:0 24px;display:flex;align-items:center;gap:24px}
.mz-brand{display:inline-flex;align-items:center;gap:10px;font-size:18px;font-weight:800;letter-spacing:-.03em}
.mz-links{position:absolute;left:50%;transform:translateX(-50%);display:flex;justify-content:center;gap:2px}
.mz-links a{padding:8px 12px;border-radius:10px;font-size:14px;font-weight:600;color:var(--muted);transition:color .2s,background-color .2s}
.mz-links a:hover{color:var(--text);background:rgba(68,86,98,.07)}
.mz-nav-end{margin-left:auto;display:flex;align-items:center;gap:14px}
.mz-quiet{font-size:14px;font-weight:600;color:var(--muted)}
.mz-quiet:hover{color:var(--text)}
.mz-burger{display:none;width:40px;height:40px;place-items:center;border-radius:10px}
.mz-sheet{display:none}

/* hero */
.mz-hero{position:relative;padding:48px 0 96px;overflow:clip}
.mz-hero::before{content:"";position:absolute;right:-12%;top:-18%;width:760px;height:760px;background:radial-gradient(closest-side,rgba(211,168,196,.6),transparent 70%);pointer-events:none}
.mz-hero::after{content:"";position:absolute;left:-14%;bottom:-30%;width:680px;height:680px;background:radial-gradient(closest-side,rgba(143,164,176,.45),transparent 70%);pointer-events:none}
.mz-rules{position:absolute;inset:0;background:repeating-linear-gradient(180deg,transparent 0 35px,rgba(68,86,98,.09) 35px 36px);-webkit-mask-image:linear-gradient(180deg,#000 30%,transparent 95%);mask-image:linear-gradient(180deg,#000 30%,transparent 95%);pointer-events:none}
.mz-rules::before{content:"";position:absolute;top:0;bottom:0;left:max(24px,calc(50% - 600px));width:5px;border-left:1px solid rgba(176,122,156,.35);border-right:1px solid rgba(176,122,156,.35)}
.mz-hero-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.08fr);gap:32px;align-items:center}
.mz-hero-copy{display:flex;flex-direction:column;align-items:flex-start;gap:24px}
.mz-pill{display:inline-flex;align-items:center;gap:8px;padding:7px 14px;border-radius:999px;background:var(--card);border:1px solid var(--line);font-size:13px;font-weight:600;color:var(--muted)}
.mz-pill i{width:8px;height:8px;border-radius:50%;background:var(--good);box-shadow:0 0 0 4px rgba(63,138,107,.18)}
.mz-hero-copy .mz-lead{font-size:18px;max-width:500px}
.mz-ctas{display:flex;flex-wrap:wrap;gap:12px}
.mz-trust{display:flex;flex-wrap:wrap;gap:8px 22px;margin-top:4px;font-size:13.5px;font-weight:600;color:var(--muted)}
.mz-trust li{display:inline-flex;align-items:center;gap:8px}
.mz-trust .mz-i{color:var(--good)}

/* hero 3D stage */
.mz-stage{position:relative;height:560px;perspective:1500px}
.mz-sway{position:absolute;inset:0;transform-style:preserve-3d;animation:mz-sway 9s ease-in-out infinite}
@keyframes mz-sway{0%,100%{transform:rotateY(-5deg) rotateX(2deg)}50%{transform:rotateY(5deg) rotateX(-2deg)}}
.mz-scene{position:absolute;inset:0;transform-style:preserve-3d;transform:rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg));transition:transform .3s ease-out}
.mz-hc{position:absolute;transform-style:preserve-3d;transform:translateZ(var(--z,0px)) rotateY(var(--ry2,0deg)) rotateZ(var(--rz,0deg));translate:0 calc(var(--sp,0) * var(--par,0px))}
.mz-hc-inv{left:2%;top:80px;width:min(300px,62%)}
.mz-hc-je{right:0;top:215px;width:min(292px,62%)}
.mz-hc-vat{left:0;bottom:8px;width:min(236px,52%)}
.mz-hc-aud{right:3%;top:8px;width:min(256px,58%)}
.mz-hc-coin{left:8%;top:6px}
.mz-doc{position:relative;padding:18px 16px 14px;border-radius:16px;background:var(--card);border:1px solid var(--line);box-shadow:0 36px 60px -34px rgba(68,86,98,.6),0 1px 0 #fff inset;font-size:12px;font-variant-numeric:tabular-nums}
.mz-doc::before{content:"";position:absolute;left:0;right:0;top:0;height:5px;border-radius:16px 16px 0 0;background:linear-gradient(90deg,var(--fig),var(--orchid))}
.mz-float{animation:mz-float var(--fd,7s) ease-in-out infinite;animation-delay:var(--fo,0s)}
@keyframes mz-float{0%,100%{translate:0 0}50%{translate:0 -12px}}
.mz-in{opacity:0;scale:.9;transition:opacity .8s,scale .9s cubic-bezier(.2,.8,.2,1);transition-delay:calc(var(--o,0) * .13s + .15s)}
.ready .mz-in{opacity:1;scale:1}
.mz-doc-h{display:flex;justify-content:space-between;align-items:center;gap:10px;margin:2px 0 10px}
.mz-doc-h b{font-size:13px}
.mz-k{font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.mz-party{font-size:13px;font-weight:700;margin-bottom:8px}
.mz-li{display:flex;justify-content:space-between;gap:12px;padding:6px 0;border-top:1px dashed var(--line)}
.mz-li span{color:var(--muted)}
.mz-tot{font-size:14px;font-weight:800;border-top:2px solid var(--text);margin-top:2px;padding-top:8px}
.mz-tot span{color:var(--text)}
.mz-doc-f{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-top:10px}
.mz-chip{display:inline-flex;align-items:center;gap:5px;padding:3px 9px;border-radius:99px;font-size:10.5px;font-weight:700;background:var(--mist);color:var(--ink)}
.mz-chip.ok{background:rgba(63,138,107,.14);color:var(--good)}
.mz-chip.warn{background:rgba(157,131,108,.22);color:#7a5f45}
.mz-chip.bad{background:rgba(180,72,90,.14);color:var(--bad)}
.mz-lockt{display:inline-flex;align-items:center;gap:5px;font-size:10.5px;font-weight:700;color:var(--muted)}
.mz-jr{display:grid;grid-template-columns:30px minmax(0,1fr) auto;gap:8px;align-items:center;padding:7px 0;border-top:1px dashed var(--line)}
.mz-dc{display:inline-grid;place-items:center;height:20px;border-radius:6px;font-size:10px;font-weight:800;background:var(--mist);color:var(--ink)}
.mz-dc.cr{background:rgba(176,122,156,.2);color:var(--fig)}
.mz-bal-row{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:8px;padding-top:9px;border-top:2px solid var(--text);font-weight:700}
.mz-meter{height:7px;border-radius:99px;background:var(--mist);overflow:hidden;margin:8px 0 6px}
.mz-meter i{display:block;height:100%;width:68%;border-radius:99px;background:linear-gradient(90deg,var(--blue),var(--fig))}
.mz-big{font-size:22px;font-weight:800;letter-spacing:-.02em}
.mz-toast{display:flex;gap:10px;align-items:center;padding:12px 14px;border-radius:14px;background:var(--night);color:#eef0ec;font-size:12px;box-shadow:0 30px 50px -28px rgba(30,40,48,.8)}
.mz-toast .mz-ic2{display:grid;place-items:center;width:30px;height:30px;border-radius:9px;background:rgba(176,122,156,.25);color:var(--orchid-l);flex:none}
.mz-toast small{display:block;color:var(--night-muted);font-size:11px}
.mz-coin{position:relative;width:62px;height:62px;transform-style:preserve-3d;animation:mz-spin 6s linear infinite}
.mz-coin i{position:absolute;inset:0;display:grid;place-items:center;border-radius:50%;font-style:normal;font-weight:800;font-size:15px;color:#4a3626;backface-visibility:hidden;background:radial-gradient(circle at 30% 28%,#f6e3b8,#c9a068 65%,#8d6c40);box-shadow:inset 0 0 0 4px rgba(255,255,255,.28),0 14px 20px -10px rgba(90,65,85,.6)}
.mz-coin i.b{transform:rotateY(180deg)}
@keyframes mz-spin{to{transform:rotateY(360deg)}}

/* marquee */
.mz-marq{background:var(--fig);color:#f3e9ee;overflow:hidden;padding:15px 0}
.mz-marq-t{display:flex;width:max-content;gap:28px;animation:mz-marq 46s linear infinite;font-size:14px;font-weight:700;letter-spacing:.02em}
.mz-marq-t i{font-style:normal;color:var(--orchid-l)}
@keyframes mz-marq{to{transform:translateX(-50%)}}

/* balance section */
.mz-bal{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:56px;align-items:center}
.mz-bal-l{display:flex;flex-direction:column;gap:20px}
.mz-jb{position:relative;margin-top:8px;padding:20px;border-radius:20px;background:var(--card);color:var(--text);box-shadow:0 40px 70px -40px rgba(0,0,0,.8);font-variant-numeric:tabular-nums}
.mz-jb::before{content:"";position:absolute;left:0;right:0;top:0;height:5px;border-radius:20px 20px 0 0;background:linear-gradient(90deg,var(--fig),var(--orchid))}
.mz-jb-h{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;margin:4px 0 14px}
.mz-jb-h b{display:block;font-size:17px}
.mz-net{display:flex;flex-direction:column;gap:4px;font-size:11px;font-weight:700;color:var(--muted)}
.mz-net input,.mz-jr input{width:130px;height:38px;padding:0 10px;border-radius:10px;border:1px solid var(--line);background:#fff;text-align:right;font-weight:700;transition:border-color .2s,box-shadow .2s}
.mz-net input:focus,.mz-jr input:focus{outline:0;border-color:var(--fig);box-shadow:0 0 0 3px rgba(176,122,156,.25)}
.mz-jb .mz-jr{grid-template-columns:34px minmax(0,1fr) auto;font-size:14px;font-weight:600}
.mz-jb input[readonly]{background:var(--mist);color:var(--muted)}
.mz-jb-tot{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:14px 0 10px;padding-top:12px;border-top:2px solid var(--text)}
.mz-jb-tot small{display:block;font-size:11px;font-weight:700;color:var(--muted)}
.mz-jb-tot b{font-size:15px}
#jbDiff.bad{color:var(--bad)}
#jbDiff.good{color:var(--good)}
.mz-jb-msg{min-height:44px;padding:10px 12px;border-radius:12px;font-size:13px;font-weight:600;background:rgba(63,138,107,.12);color:var(--good);transition:background-color .3s,color .3s}
.mz-jb-msg.bad{background:rgba(180,72,90,.12);color:var(--bad)}
.mz-jb-act{display:flex;justify-content:flex-end;gap:10px;margin-top:12px}
.mz-jb-stamp{position:absolute;right:22px;top:52px;padding:6px 14px;border:3px solid var(--good);border-radius:8px;color:var(--good);font-weight:800;letter-spacing:.14em;transform:rotate(-12deg) scale(2.4);opacity:0;pointer-events:none;transition:transform .5s cubic-bezier(.3,1.6,.5,1),opacity .3s}
.mz-jb-stamp.on{transform:rotate(-12deg) scale(1);opacity:.9}

/* 3D scale */
.mz-scale{position:relative;height:540px;display:grid;place-items:center;perspective:1400px}
.mz-scale::before{content:"";position:absolute;width:420px;height:420px;border-radius:50%;background:radial-gradient(closest-side,rgba(176,122,156,.32),transparent 72%)}
.mz-sc{position:relative;width:420px;height:440px;transform-style:preserve-3d;transform:rotateX(var(--rx,0deg)) rotateY(var(--ry,0deg));transition:transform .3s ease-out}
.mz-sc-base{position:absolute;left:50%;bottom:14px;width:200px;height:30px;margin-left:-100px;border-radius:50%/45%;background:linear-gradient(180deg,#d9c3a8,#8d7560);box-shadow:0 26px 30px -12px rgba(0,0,0,.6);transform:translateZ(-14px)}
.mz-sc-post{position:absolute;left:50%;top:70px;bottom:34px;width:18px;margin-left:-9px;border-radius:9px;background:linear-gradient(90deg,#8d7560,#e4d0b6 45%,#8d7560)}
.mz-sc-knob{position:absolute;left:50%;top:70px;width:30px;height:30px;margin:-15px 0 0 -15px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#f6e3b8,#b88c54);transform:translateZ(40px);box-shadow:0 0 0 0 rgba(63,138,107,0);transition:box-shadow .5s}
.mz-sc[data-ok] .mz-sc-knob{box-shadow:0 0 0 8px rgba(63,138,107,.35),0 0 30px 6px rgba(63,138,107,.55)}
.mz-beam{position:absolute;left:50%;top:70px;width:340px;height:12px;margin:-6px 0 0 -170px;border-radius:6px;background:linear-gradient(180deg,#f0dfc8,#9d836c);box-shadow:0 10px 14px -6px rgba(0,0,0,.5);transform:translateZ(26px) rotateZ(calc(var(--tilt,0) * -1deg));transition:transform 1.1s cubic-bezier(.34,1.56,.64,1)}
.mz-hang{position:absolute;top:6px;width:0;height:0;transform-origin:50% 0;transform:rotateZ(calc(var(--tilt,0) * 1deg));transition:transform 1.1s cubic-bezier(.34,1.56,.64,1)}
.mz-hang.l{left:12px}
.mz-hang.r{right:12px}
.mz-str{position:absolute;left:-60px;top:0;width:120px;height:110px;fill:none;stroke:#cdb99f;stroke-width:1.6}
.mz-pan{position:absolute;left:-70px;top:104px;width:140px;height:16px;border-radius:0 0 70px 70px/0 0 22px 22px;background:linear-gradient(180deg,#f0dfc8,#9d836c);box-shadow:0 12px 14px -6px rgba(0,0,0,.55)}
.mz-cs-wrap{position:absolute;left:-30px;top:104px;width:60px;display:flex;flex-direction:column-reverse;align-items:center;transform:translateY(-100%)}
.mz-cs{display:block;width:56px;height:8px;margin-top:-2px;border-radius:50%;background:linear-gradient(180deg,#f6e3b8,#b88c54);border:1px solid rgba(0,0,0,.25);animation:mz-pop .35s cubic-bezier(.3,1.6,.5,1) both}
@keyframes mz-pop{from{transform:translateY(-16px) scale(.6);opacity:0}}
.mz-pan-l{position:absolute;left:-60px;top:128px;width:120px;text-align:center;font-variant-numeric:tabular-nums}
.mz-pan-l small{display:block;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--night-muted)}
.mz-pan-l b{font-size:14px}
.mz-sc-badge{position:absolute;left:50%;bottom:-6px;transform:translateX(-50%);padding:7px 16px;border-radius:99px;font-size:13px;font-weight:700;background:rgba(63,138,107,.2);color:#7fd3ae;transition:background-color .3s,color .3s;white-space:nowrap}
.mz-sc-badge.bad{background:rgba(180,72,90,.22);color:#f0a1af}

/* flow */
.mz-flow{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,.8fr);gap:48px;align-items:start}
.mz-fstage{position:relative;height:540px;perspective:1600px}
.mz-fscene{position:absolute;inset:0;transform-style:preserve-3d;transform:rotateX(var(--rx,7deg)) rotateY(var(--ry,-10deg));transition:transform .3s ease-out}
.mz-fdoc{position:absolute;width:min(300px,50%);transition:opacity .6s,transform .9s cubic-bezier(.2,.9,.2,1)}
#fInv{left:0;top:0;transform:translateZ(0)}
#fJe,#fRev{opacity:0;pointer-events:none}
#fJe{left:min(310px,50%);top:96px;transform:translateZ(260px) rotateX(55deg) scale(.9)}
#fRev{left:min(150px,24%);top:300px;transform:translateZ(300px) rotateX(55deg) scale(.9)}
#fJe.on{opacity:1;transform:translateZ(70px) rotateY(-6deg)}
#fRev.on{opacity:1;transform:translateZ(130px) rotateY(-4deg)}
#fInv[data-state="voided"]{filter:saturate(.5)}
.mz-fdoc.shake{animation:mz-shake .45s}
@keyframes mz-shake{20%{translate:-8px 0}40%{translate:8px 0}60%{translate:-5px 0}80%{translate:5px 0}}
.mz-stamp{position:absolute;right:14px;bottom:44px;padding:5px 12px;border:3px solid var(--good);border-radius:8px;color:var(--good);font-weight:800;letter-spacing:.12em;transform:rotate(-14deg) scale(2.6);opacity:0;pointer-events:none;transition:transform .5s cubic-bezier(.3,1.6,.5,1),opacity .3s}
.mz-stamp.on{transform:rotate(-14deg) scale(1);opacity:.92}
.mz-stamp.void{border-color:var(--bad);color:var(--bad)}
.mz-lockrow{display:none;align-items:center;gap:6px;margin-top:8px;font-size:11px;font-weight:700;color:var(--good)}
#fInv:not([data-state="pending"]) .mz-lockrow{display:flex}
.mz-file{display:flex;align-items:center;gap:6px;margin-top:8px;font-size:11px;color:var(--muted)}
.mz-ctl{display:flex;flex-direction:column;gap:14px;margin-top:20px;padding:18px;border-radius:18px;background:var(--card);border:1px solid var(--line)}
.mz-ctl-g{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.mz-ctl-g>small{min-width:92px;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)}
.mz-who{display:inline-flex;align-items:center;gap:10px;padding:6px 14px 6px 6px;border-radius:999px;border:1px solid var(--line);background:#fff;transition:transform .2s,box-shadow .2s,opacity .2s}
.mz-who:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 12px 20px -14px rgba(68,86,98,.6)}
.mz-who:disabled{opacity:.4;cursor:not-allowed}
.mz-who i{display:grid;place-items:center;width:30px;height:30px;border-radius:50%;font-style:normal;font-weight:800;font-size:13px;color:#fff;background:var(--fig)}
.mz-who[data-who="laith"] i{background:var(--ink)}
.mz-who[data-who="omar"] i{background:var(--timber)}
.mz-who span{display:flex;flex-direction:column;line-height:1.15;font-size:13px;font-weight:700;text-align:left}
.mz-who small{font-size:11px;font-weight:500;color:var(--muted)}
.mz-log{padding:20px;border-radius:20px;background:var(--night);color:#e9ece8;box-shadow:0 40px 70px -44px rgba(30,40,48,.9)}
.mz-log-h{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
.mz-live{display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:700;color:#7fd3ae}
.mz-live i{width:6px;height:6px;border-radius:50%;background:currentColor;animation:mz-blink 1.8s ease-in-out infinite}
@keyframes mz-blink{50%{opacity:.25}}
.mz-log ul{display:flex;flex-direction:column;gap:8px;min-height:360px}
.mz-log li{display:grid;grid-template-columns:42px minmax(0,1fr);gap:10px;padding:10px 12px;border-radius:12px;background:var(--night-2);border-left:3px solid var(--blue);font-size:12.5px}
.mz-log li.ok{border-left-color:#4fb08a}
.mz-log li.block{border-left-color:#d4687b}
.mz-log time{font-variant-numeric:tabular-nums;color:var(--night-muted);font-size:11.5px}
.mz-log li b{display:block;font-size:12.5px}
.mz-log li span{color:var(--night-muted)}
.mz-log li[data-new]{animation:mz-slide .5s cubic-bezier(.2,.8,.2,1)}
@keyframes mz-slide{from{opacity:0;transform:translateX(24px)}}
.mz-log .mz-fine{margin-top:14px}

/* aging */
.mz-aging{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:48px;align-items:center}
.mz-aging-l{display:flex;flex-direction:column;gap:20px}
.mz-legend{display:flex;flex-direction:column;gap:8px;margin-top:8px}
.mz-legend li{display:grid;grid-template-columns:14px minmax(0,1fr) auto 54px;gap:12px;align-items:center;padding:12px 14px;border-radius:12px;background:var(--card);border:1px solid var(--line);font-size:14px;font-weight:600;font-variant-numeric:tabular-nums;transition:transform .25s,box-shadow .25s}
.mz-legend li:hover{transform:translateX(6px);box-shadow:0 14px 24px -18px rgba(68,86,98,.6)}
.mz-legend i{width:12px;height:12px;border-radius:4px;background:var(--c)}
.mz-legend em{font-style:normal;text-align:right;color:var(--muted);font-size:13px}
.mz-iso{position:relative;height:470px;display:grid;place-items:center;perspective:1400px}
.mz-ground{position:relative;width:392px;height:64px;transform-style:preserve-3d;transform:translateY(80px) rotateX(62deg) rotateZ(45deg)}
.mz-ground::before{content:"";position:absolute;left:-56px;top:-56px;width:504px;height:176px;border-radius:14px;background:repeating-linear-gradient(90deg,rgba(68,86,98,.14) 0 1px,transparent 1px 28px),repeating-linear-gradient(180deg,rgba(68,86,98,.14) 0 1px,transparent 1px 28px),rgba(255,255,255,.4);transform:translateZ(-1px)}
.mz-box{--h:0px;--hot:1;position:absolute;top:0;left:calc(var(--x) * 109px);width:64px;height:64px;transform-style:preserve-3d}
.mz-box i{position:absolute;display:block;background:var(--c);filter:brightness(calc(var(--fb) * var(--hot)));transition:transform 1.2s cubic-bezier(.2,.8,.2,1),height 1.2s cubic-bezier(.2,.8,.2,1),width 1.2s cubic-bezier(.2,.8,.2,1),filter .25s}
.mz-box .t{--fb:1.14;left:0;top:0;width:64px;height:64px;transform:translateZ(var(--h))}
.mz-box .f{--fb:1;left:0;top:64px;width:64px;height:var(--h);transform-origin:top;transform:rotateX(90deg)}
.mz-box .r{--fb:.76;left:64px;top:0;width:var(--h);height:64px;transform-origin:left;transform:rotateY(-90deg)}
.mz-box.hot{--hot:1.22}

/* features */
.mz-feats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px}
.mz-fcw{perspective:1000px}
.mz-tilt{position:relative;height:100%;padding:28px;border-radius:22px;background:var(--card);border:1px solid var(--line);box-shadow:0 28px 46px -36px rgba(68,86,98,.6);transform-style:preserve-3d;transform:rotateX(var(--tx,0deg)) rotateY(var(--ty,0deg));transition:transform .25s ease-out,box-shadow .3s}
.mz-tilt:hover{box-shadow:0 40px 60px -34px rgba(90,65,85,.5)}
.mz-tilt::after{content:"";position:absolute;inset:0;border-radius:inherit;background:radial-gradient(280px circle at var(--gx,50%) var(--gy,0%),rgba(255,255,255,.6),transparent 60%);opacity:0;transition:opacity .3s;pointer-events:none}
.mz-tilt:hover::after{opacity:1}
.mz-ic{display:grid;place-items:center;width:48px;height:48px;border-radius:15px;background:linear-gradient(140deg,var(--fig),var(--orchid));color:#fff;transform:translateZ(40px);box-shadow:0 18px 24px -12px rgba(90,65,85,.65)}
.mz-ic .mz-i{width:22px;height:22px}
.mz-tilt h3{margin:20px 0 8px;font-size:19px;letter-spacing:-.02em;transform:translateZ(24px)}
.mz-tilt p{font-size:14.5px;color:var(--muted);transform:translateZ(12px)}
.mz-code{display:inline-block;margin-top:16px;padding:7px 11px;border-radius:10px;background:var(--mist);font:600 12px ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;color:var(--ink);transform:translateZ(30px)}

/* pricing */
.mz-price{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:56px;align-items:center}
.mz-pcard{position:relative;padding:34px;border-radius:26px;background:var(--card);color:var(--text);box-shadow:0 50px 80px -44px rgba(0,0,0,.9);transform-style:preserve-3d;transform:rotateX(var(--tx,0deg)) rotateY(var(--ty,0deg));transition:transform .25s ease-out}
.mz-pcard::after{content:"";position:absolute;inset:0;border-radius:inherit;background:radial-gradient(320px circle at var(--gx,50%) var(--gy,0%),rgba(255,255,255,.6),transparent 60%);opacity:0;transition:opacity .3s;pointer-events:none}
.mz-pcard:hover::after{opacity:1}
.mz-pnum{display:flex;align-items:baseline;gap:10px;transform:translateZ(36px)}
.mz-pnum b{font-size:clamp(48px,6vw,72px);line-height:1;letter-spacing:-.05em;font-weight:800}
.mz-pnum span{color:var(--muted);font-weight:600}
.mz-pl{margin:22px 0;display:flex;flex-direction:column;gap:12px;transform:translateZ(18px)}
.mz-pl li{display:flex;gap:12px;align-items:flex-start;font-size:14.5px;font-weight:600}
.mz-pl .mz-i{margin-top:3px;color:var(--good);width:18px;height:18px}
.mz-pcard .mz-btn{width:100%;transform:translateZ(26px)}
.mz-price-copy{display:flex;flex-direction:column;gap:18px}

/* faq */
.mz-faq{display:grid;grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr);gap:56px}
.mz-faq-l{display:flex;flex-direction:column;gap:16px}
.mz-faq-list{border-top:1px solid var(--line)}
.mz-faq-list li{border-bottom:1px solid var(--line)}
.mz-faq-list button{display:flex;justify-content:space-between;align-items:center;gap:20px;width:100%;padding:20px 0;text-align:left;font-size:16px;font-weight:700;transition:color .2s}
.mz-faq-list button:hover{color:var(--fig)}
.mz-plus{display:grid;place-items:center;flex:none;width:30px;height:30px;border-radius:50%;background:var(--card);border:1px solid var(--line);transition:transform .45s cubic-bezier(.2,.8,.2,1),background-color .3s}
.mz-plus[data-open]{transform:rotate(135deg);background:var(--fig);color:#fff}
.mz-collapse{display:grid;grid-template-rows:0fr;transition:grid-template-rows .5s cubic-bezier(.2,.8,.2,1)}
.mz-collapse[data-open]{grid-template-rows:1fr}
.mz-collapse>div{overflow:hidden;min-height:0}
.mz-collapse p{padding:0 48px 22px 0;color:var(--muted);font-size:15px}

/* cta */
.mz-cta-sec{padding:40px 0 112px}
.mz-cta{position:relative;overflow:hidden;border-radius:30px;min-height:380px;display:flex;align-items:center;background:linear-gradient(120deg,var(--fig),var(--fig-d) 55%,var(--ink));color:#f6efe4}
.mz-blob{position:absolute;border-radius:50%;filter:blur(54px);pointer-events:none;animation:mz-drift 14s ease-in-out infinite alternate}
.mz-blob.a{width:480px;height:480px;left:-120px;top:-180px;background:var(--orchid)}
.mz-blob.b{width:420px;height:420px;right:-80px;bottom:-200px;background:var(--blue);animation-delay:-5s}
@keyframes mz-drift{to{transform:translate(60px,40px) scale(1.12)}}
.mz-cta-in{position:relative;display:flex;flex-direction:column;gap:18px;padding:56px;max-width:640px}
.mz-cta-in p{color:rgba(246,239,228,.82);max-width:440px}
.mz-cta-in .mz-h2{color:#fff}
.mz-cta-in .mz-h2 em{background:linear-gradient(100deg,var(--orchid-l),#fff);-webkit-background-clip:text;background-clip:text}
.mz-form{display:flex;flex-wrap:wrap;gap:10px;margin-top:6px}
.mz-form input{height:48px;min-width:240px;flex:1;padding:0 20px;border-radius:999px;border:1px solid rgba(255,255,255,.3);background:rgba(255,255,255,.14);color:#fff;font-size:15px;transition:background-color .2s,border-color .2s}
.mz-form input::placeholder{color:rgba(255,255,255,.65)}
.mz-form input:focus{outline:0;background:rgba(255,255,255,.22);border-color:#fff}
.mz-msg{font-size:13.5px;font-weight:600;min-height:20px}
.mz-msg.bad{color:#ffc9d2}
.mz-msg.ok{color:#c9f2de}
.mz-cta-art{position:absolute;right:6%;top:50%;width:300px;height:300px;margin-top:-150px;perspective:900px;pointer-events:none}
.mz-cta-art .mz-doc{position:absolute;left:30px;top:70px;width:220px;color:var(--text);transform:rotateY(-18deg) rotateX(8deg) rotateZ(4deg);animation:mz-float 6s ease-in-out infinite}

/* footer */
.mz-foot{position:relative;padding:72px 0 0;border-top:1px solid var(--line);overflow:hidden}
.mz-foot-grid{display:grid;grid-template-columns:1.4fr repeat(3,1fr);gap:24px;align-items:start}
.mz-foot-col{display:flex;flex-direction:column;gap:8px;font-size:14px}
.mz-foot-col b{margin-bottom:6px}
.mz-foot-col a{width:max-content;color:var(--muted);transition:color .2s}
.mz-foot-col a:hover{color:var(--text)}
.mz-foot-bar{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-top:56px;padding:18px 0;border-top:1px solid var(--line);font-size:13px;color:var(--muted)}

/* reveal */
[data-rev]{opacity:0;transform:translateY(30px);transition:opacity .8s,transform .9s cubic-bezier(.2,.8,.2,1);transition-delay:calc(var(--i,0) * 80ms)}
[data-rev].in{opacity:1;transform:none}

/* responsive */
@media (max-width:1000px){
  .mz-links{display:none}
  .mz-burger{display:grid}
  .mz-sheet{display:flex;flex-direction:column;position:absolute;left:12px;right:12px;top:calc(100% + 4px);padding:8px;border-radius:16px;background:var(--card);border:1px solid var(--line);box-shadow:0 30px 60px -30px rgba(68,86,98,.5);opacity:0;visibility:hidden;transform:translateY(-8px);transition:opacity .25s,transform .35s,visibility .25s}
  .mz-sheet.open{opacity:1;visibility:visible;transform:none}
  .mz-sheet a{padding:14px 12px;border-radius:10px;font-weight:600}
  .mz-sheet a:hover{background:var(--paper)}
  .mz-nav-in{position:relative}
  .mz-sec{padding:80px 0}
  .mz-hero-grid,.mz-bal,.mz-flow,.mz-aging,.mz-price,.mz-faq{grid-template-columns:1fr;gap:40px}
  .mz-feats{grid-template-columns:repeat(2,minmax(0,1fr))}
  .mz-foot-grid{grid-template-columns:1fr 1fr}
  .mz-cta-art{display:none}
}
@media (max-width:640px){
  .mz-wrap{padding:0 18px}
  .mz-hero{padding-top:28px}
  .mz-stage{height:500px}
  .mz-feats{grid-template-columns:1fr}
  .mz-quiet{display:none}
  .mz-sc{scale:.82}
  .mz-scale{height:470px}
  .mz-fstage{height:auto;perspective:none}
  .mz-fscene{position:relative;inset:auto;display:flex;flex-direction:column;gap:14px;transform:none}
  .mz-fdoc{position:relative;left:auto!important;top:auto!important;width:100%}
  #fJe,#fRev{display:none}
  #fJe.on,#fRev.on{display:block;transform:none}
  .mz-iso{height:420px;scale:.8}
  .mz-legend li{grid-template-columns:14px minmax(0,1fr) auto}
  .mz-legend em{display:none}
  .mz-jb-tot{grid-template-columns:1fr}
  .mz-cta-in{padding:32px 22px}
  .mz-ctl-g>small{min-width:100%}
}
@media (prefers-reduced-motion:reduce){
  .mz *,.mz *::before,.mz *::after{animation-duration:.001ms!important;animation-iteration-count:1!important;transition-duration:.001ms!important;transition-delay:0ms!important}
  [data-rev]{opacity:1;transform:none}
  .mz-in{opacity:1;scale:1}
}
</style>

@php
    $logo = '<svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true"><rect x="1.5" y="1.5" width="29" height="29" rx="9" fill="var(--fig)"/><path d="M8.5 22V11l7.5 7.5L23.5 11v11" fill="none" stroke="#f6efe4" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/><circle cx="16" cy="8" r="1.7" fill="var(--orchid-l)"/></svg>';

    $marquee = ['Sequential journal entries', '16% sales tax', 'Maker–checker approvals', 'Audit log', 'Locked amounts', 'Reversing entries', 'Period lock', 'Receivables aging', 'AI invoice capture'];

    $features = [
        ['M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01', 'Sequential journal', 'Every entry is numbered in order with no gaps. Voiding posts a reversing entry, so nothing is ever deleted.', 'JE-0127 → JE-0128 → JE-0129'],
        ['M19 5L5 19M7.5 9a1.5 1.5 0 100-3 1.5 1.5 0 000 3zM16.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z', 'Jordanian sales tax', '16% is calculated on every invoice, and the tax period locks once it is filed. Only an Admin can reopen it, with a reason.', '1,000.000 + 160.000 = 1,160.000'],
        ['M12 3l7 3v6c0 4.4-3 7.7-7 9-4-1.3-7-4.6-7-9V6zM9 12l2 2 4-4', 'Segregation of duties', 'Whoever uploads an invoice cannot approve it, and anything over JOD 5,000 needs an Admin.', 'uploader ≠ approver'],
        ['M7 11V8a5 5 0 0110 0v3M5 11h14v10H5z', 'Locked amounts', 'Once approved, amounts are locked. A correction needs a written reason that goes straight into the log.', 'correction → reason required'],
        ['M12 7v5l3 2M12 3a9 9 0 100 18 9 9 0 000-18z', 'Audit log', 'Who did what, when and why, saved on every change. Entries are only ever added, never edited.', 'who · what · when · why'],
        ['M4 8V5a1 1 0 011-1h3M16 4h3a1 1 0 011 1v3M20 16v3a1 1 0 01-1 1h-3M8 20H5a1 1 0 01-1-1v-3M8 12h8', 'AI invoice capture', 'Upload a PDF or a photo and the invoice form is pre-filled. A person still reviews and approves it.', 'upload → review → approve'],
    ];

    $aging = [['Current', 48200, 'var(--blue)'], ['1–30 days', 26000, 'var(--orchid)'], ['31–60 days', 12000, 'var(--timber)'], ['60+ days', 6400, 'var(--fig)']];
    $agingTotal = array_sum(array_column($aging, 1));
    $agingMax = max(array_column($aging, 1));
    $agingOld = round((12000 + 6400) / $agingTotal * 100, 1);

    $included = ['Unlimited invoices, customers and suppliers', 'Sales tax tracking at 16%', 'Approval workflow with segregation of duties', 'Sequential journal and general ledger', 'Receivables, aging and customer statements', 'Full audit log and exports'];

    $faq = [
        ['Does Mizan handle Jordanian sales tax?', 'Yes. Sales tax is set to 16% by default and tracked on every invoice, with a dedicated sales tax view so the return is ready when you are.'],
        ['Who can approve an invoice?', 'Whoever uploads an invoice cannot approve it. Anything over JOD 5,000 needs an admin, so no single person controls an entry from start to finish.'],
        ['What happens after an invoice is approved?', 'Amounts lock. Any correction needs a written reason and is saved in the audit log, with a reversing entry instead of an edit.'],
        ['Are journal entries numbered in order?', 'Every entry is sequential with no gaps. Voiding an entry posts a reversing entry, so the ledger always tells the full story.'],
        ['Can I follow what customers owe me?', 'Receivables, partial payments and customer statements live in one place, with aging so you can see what is overdue.'],
        ['Is my data kept private?', 'Each company has its own books, and every action is tied to a user in the audit log. Reach out if you need details for your auditors.'],
    ];
@endphp

<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="mz-lock" viewBox="0 0 24 24"><path d="M7 11V8a5 5 0 0110 0v3M5 11h14v10H5z"/></symbol>
    <symbol id="mz-check" viewBox="0 0 24 24"><path d="M5 12.5l4.2 4.2L19 7"/></symbol>
    <symbol id="mz-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
    <symbol id="mz-file" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5"/></symbol>
    <symbol id="mz-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="mz-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
</svg>

<div class="mz" id="top">

<!-- ================= nav ================= -->
<header class="mz-nav" id="nav">
    <div class="mz-nav-in">
        <a href="#top" class="mz-brand">{!! $logo !!}<span>Mizan</span></a>
        <nav class="mz-links" aria-label="Primary">
            <a href="#balance">Balance</a>
            <a href="#flow">Workflow</a>
            <a href="#aging">Receivables</a>
            <a href="#features">Features</a>
            <a href="#pricing">Pricing</a>
            <a href="#faq">FAQ</a>
        </nav>
        <div class="mz-nav-end">
            @auth
                <a href="{{ route('dashboard') }}" class="mz-quiet">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="mz-quiet">Sign in</a>
            @endauth
            <a href="{{ route('setup') }}" class="mz-btn mz-btn-fig mz-btn-sm">Try it now</a>
            <button type="button" class="mz-burger" id="burger" aria-label="Open menu" aria-expanded="false" aria-controls="sheet"><svg class="mz-i" width="22" height="22"><use href="#mz-menu"/></svg></button>
        </div>
        <div class="mz-sheet" id="sheet">
            <a href="#balance">Balance</a><a href="#flow">Workflow</a><a href="#aging">Receivables</a><a href="#features">Features</a><a href="#pricing">Pricing</a><a href="#faq">FAQ</a>
            @auth <a href="{{ route('dashboard') }}">Dashboard</a> @else <a href="{{ route('login') }}">Sign in</a> @endauth
        </div>
    </div>
</header>

<!-- ================= hero ================= -->
<section class="mz-hero">
    <span class="mz-rules" aria-hidden="true"></span>
    <div class="mz-wrap mz-hero-grid">
        <div class="mz-hero-copy">
            <span class="mz-pill" data-rev><i></i>Built for Jordanian businesses · 16% sales tax</span>
            <h1 class="mz-h1" data-rev style="--i:1">Books that <em>balance,</em> every single time.</h1>
            <p class="mz-lead" data-rev style="--i:2">Mizan is accounting for Jordanian businesses: invoices with 16% sales tax, a journal where debit must equal credit, and an approval trail nobody can quietly edit.</p>
            <div class="mz-ctas" data-rev style="--i:3">
                <a class="mz-btn mz-btn-fig" href="{{ route('setup') }}">Try it now <svg class="mz-i"><use href="#mz-arrow"/></svg></a>
                <a class="mz-btn mz-btn-ghost" href="#balance">Break an entry</a>
            </div>
            <ul class="mz-trust" data-rev style="--i:4">
                <li><svg class="mz-i"><use href="#mz-check"/></svg>16% sales tax built in</li>
                <li><svg class="mz-i"><use href="#mz-check"/></svg>Two-person approvals</li>
                <li><svg class="mz-i"><use href="#mz-check"/></svg>Full audit log</li>
            </ul>
        </div>

        <div class="mz-stage" id="stage" aria-hidden="true">
            <div class="mz-sway"><div class="mz-scene" id="scene">

                <div class="mz-hc mz-hc-coin" style="--z:170px;--par:-90px">
                    <div class="mz-coin"><i>JD</i><i class="b">16%</i></div>
                </div>

                <div class="mz-hc mz-hc-inv" style="--z:40px;--par:-26px;--ry2:-8deg;--rz:-2deg">
                    <article class="mz-doc mz-in mz-float" style="--o:1;--fd:7s">
                        <div class="mz-doc-h"><span class="mz-k">Sales invoice</span><b>INV-1048</b></div>
                        <p class="mz-party">Al Nour Trading</p>
                        <div class="mz-li"><span>Consulting, November</span><b>800.000</b></div>
                        <div class="mz-li"><span>Software licence</span><b>200.000</b></div>
                        <div class="mz-li"><span>Subtotal</span><b>1,000.000</b></div>
                        <div class="mz-li"><span>Sales tax 16%</span><b>160.000</b></div>
                        <div class="mz-li mz-tot"><span>Total JOD</span><b>1,160.000</b></div>
                        <div class="mz-doc-f"><span class="mz-chip ok"><svg class="mz-i" width="11" height="11"><use href="#mz-check"/></svg>Approved</span><span class="mz-lockt"><svg class="mz-i" width="12" height="12"><use href="#mz-lock"/></svg>Locked</span></div>
                    </article>
                </div>

                <div class="mz-hc mz-hc-je" style="--z:120px;--par:-60px;--ry2:-8deg;--rz:2deg">
                    <article class="mz-doc mz-in mz-float" style="--o:2;--fd:8s;--fo:-2s">
                        <div class="mz-doc-h"><span class="mz-k">Journal entry</span><b>JE-0127</b></div>
                        <div class="mz-jr"><span class="mz-dc">Dr</span><span>Accounts receivable</span><b>1,160.000</b></div>
                        <div class="mz-jr"><span class="mz-dc cr">Cr</span><span>Sales revenue</span><b>1,000.000</b></div>
                        <div class="mz-jr"><span class="mz-dc cr">Cr</span><span>Sales tax payable</span><b>160.000</b></div>
                        <div class="mz-bal-row"><span>Debit = Credit</span><span class="mz-chip ok"><svg class="mz-i" width="11" height="11"><use href="#mz-check"/></svg>Balanced</span></div>
                    </article>
                </div>

                <div class="mz-hc mz-hc-vat" style="--z:20px;--par:24px;--ry2:6deg;--rz:-1deg">
                    <article class="mz-doc mz-in mz-float" style="--o:3;--fd:9s;--fo:-4s">
                        <span class="mz-k">Sales tax this period</span>
                        <div class="mz-big">JOD 4,820.000</div>
                        <div class="mz-meter"><i></i></div>
                        <span class="mz-chip warn">Period open</span>
                    </article>
                </div>

                <div class="mz-hc mz-hc-aud" style="--z:170px;--par:-44px;--ry2:-10deg">
                    <div class="mz-toast mz-in mz-float" style="--o:4;--fd:6s;--fo:-1s">
                        <span class="mz-ic2"><svg class="mz-i"><use href="#mz-lock"/></svg></span>
                        <span>Omar (Admin) approved INV-1048<small>Saved to the audit log</small></span>
                    </div>
                </div>

            </div></div>
        </div>
    </div>
</section>

<div class="mz-marq" aria-hidden="true">
    <div class="mz-marq-t">
        @for ($k = 0; $k < 2; $k++)
            @foreach ($marquee as $m)<span>{{ $m }}</span><i>✦</i>@endforeach
        @endfor
    </div>
</div>

<!-- ================= balance ================= -->
<section class="mz-sec mz-dark" id="balance">
    <div class="mz-wrap mz-bal">
        <div class="mz-bal-l">
            <span class="mz-label" data-rev>The balance</span>
            <h2 class="mz-h2" data-rev style="--i:1">Debit must equal credit. <em>Try breaking it.</em></h2>
            <p class="mz-lead" data-rev style="--i:2">Change any amount in this journal entry. The scale tips the moment debit and credit stop matching, and an unbalanced entry can't be posted.</p>

            <div class="mz-jb" id="jb" data-rev style="--i:3">
                <div class="mz-jb-h">
                    <div><span class="mz-k">Journal entry</span><b id="jbNo">JE-0130</b></div>
                    <label class="mz-net"><span>Invoice net (JOD)</span><input id="jbNet" inputmode="decimal" autocomplete="off" value="1,000.000"></label>
                </div>
                <div class="mz-jr"><span class="mz-dc">Dr</span><span>Accounts receivable</span><input data-line="0" inputmode="decimal" autocomplete="off" aria-label="Accounts receivable, debit"></div>
                <div class="mz-jr"><span class="mz-dc cr">Cr</span><span>Sales revenue</span><input data-line="1" inputmode="decimal" autocomplete="off" aria-label="Sales revenue, credit"></div>
                <div class="mz-jr"><span class="mz-dc cr">Cr</span><span>Sales tax payable (16%)</span><input data-line="2" inputmode="decimal" autocomplete="off" aria-label="Sales tax payable, credit"></div>
                <div class="mz-jb-tot">
                    <div><small>Total debit</small><b id="jbDr"></b></div>
                    <div><small>Total credit</small><b id="jbCr"></b></div>
                    <div><small>Difference</small><b id="jbDiff"></b></div>
                </div>
                <p class="mz-jb-msg" id="jbMsg" role="status"></p>
                <div class="mz-jb-act">
                    <button type="button" class="mz-btn mz-btn-ghost mz-btn-sm" id="jbReset">Auto-balance</button>
                    <button type="button" class="mz-btn mz-btn-fig mz-btn-sm" id="jbPost">Post entry</button>
                </div>
                <span class="mz-jb-stamp" id="jbStamp">POSTED</span>
            </div>
        </div>

        <div class="mz-scale" id="scale" aria-hidden="true">
            <div class="mz-sc" id="sc" style="--tilt:0">
                <div class="mz-sc-base"></div>
                <div class="mz-sc-post"></div>
                <div class="mz-sc-knob"></div>
                <div class="mz-beam">
                    <div class="mz-hang l">
                        <svg class="mz-str" viewBox="0 0 120 110"><path d="M60 0L8 106M60 0L112 106"/></svg>
                        <div class="mz-cs-wrap" id="coinsL"></div>
                        <div class="mz-pan"></div>
                        <div class="mz-pan-l"><small>Debit</small><b id="panL"></b></div>
                    </div>
                    <div class="mz-hang r">
                        <svg class="mz-str" viewBox="0 0 120 110"><path d="M60 0L8 106M60 0L112 106"/></svg>
                        <div class="mz-cs-wrap" id="coinsR"></div>
                        <div class="mz-pan"></div>
                        <div class="mz-pan-l"><small>Credit</small><b id="panR"></b></div>
                    </div>
                </div>
            </div>
            <span class="mz-sc-badge" id="scBadge">Balanced</span>
        </div>
    </div>
</section>

<!-- ================= workflow ================= -->
<section class="mz-sec" id="flow">
    <div class="mz-wrap">
        <div class="mz-head" data-rev>
            <span class="mz-label">Workflow</span>
            <h2 class="mz-h2">From upload to ledger, with the rules <em>built in.</em></h2>
            <p>Play the approval flow. Try approving as the person who uploaded the invoice, then as an Admin, then try to change a posted amount.</p>
        </div>

        <div class="mz-flow">
            <div>
                <div class="mz-fstage" id="fstage">
                    <div class="mz-fscene" id="fscene">

                        <article class="mz-doc mz-fdoc" id="fInv" data-state="pending">
                            <div class="mz-doc-h"><span class="mz-k">Supplier invoice</span><b>INV-1052</b></div>
                            <p class="mz-party">Horizon Supplies</p>
                            <div class="mz-li"><span>Steel supplies</span><b>6,400.000</b></div>
                            <div class="mz-li"><span>Sales tax 16%</span><b>1,024.000</b></div>
                            <div class="mz-li mz-tot"><span>Total JOD</span><b>7,424.000</b></div>
                            <div class="mz-file"><svg class="mz-i" width="13" height="13"><use href="#mz-file"/></svg>invoice-1052.pdf · uploaded by Sara</div>
                            <div class="mz-doc-f"><span class="mz-chip warn" id="fChip">Pending review</span></div>
                            <div class="mz-lockrow"><svg class="mz-i" width="13" height="13"><use href="#mz-lock"/></svg>Amounts locked</div>
                            <span class="mz-stamp" id="fStamp">APPROVED</span>
                        </article>

                        <article class="mz-doc mz-fdoc" id="fJe">
                            <div class="mz-doc-h"><span class="mz-k">Journal entry</span><b>JE-0128</b></div>
                            <div class="mz-jr"><span class="mz-dc">Dr</span><span>Purchases</span><b>6,400.000</b></div>
                            <div class="mz-jr"><span class="mz-dc">Dr</span><span>Input sales tax</span><b>1,024.000</b></div>
                            <div class="mz-jr"><span class="mz-dc cr">Cr</span><span>Accounts payable</span><b>7,424.000</b></div>
                            <div class="mz-bal-row"><span>Debit = Credit</span><span class="mz-chip ok" id="fJeChip">Posted</span></div>
                        </article>

                        <article class="mz-doc mz-fdoc" id="fRev">
                            <div class="mz-doc-h"><span class="mz-k">Reversing entry</span><b>JE-0129</b></div>
                            <div class="mz-jr"><span class="mz-dc">Dr</span><span>Accounts payable</span><b>7,424.000</b></div>
                            <div class="mz-jr"><span class="mz-dc cr">Cr</span><span>Purchases</span><b>6,400.000</b></div>
                            <div class="mz-jr"><span class="mz-dc cr">Cr</span><span>Input sales tax</span><b>1,024.000</b></div>
                            <div class="mz-bal-row"><span>Reverses JE-0128</span><span class="mz-chip bad">Nothing deleted</span></div>
                        </article>

                    </div>
                </div>

                <div class="mz-ctl" data-rev>
                    <div class="mz-ctl-g">
                        <small>Approve as</small>
                        <button type="button" class="mz-who" data-who="sara"><i>S</i><span>Sara<small>Uploaded it</small></span></button>
                        <button type="button" class="mz-who" data-who="laith"><i>L</i><span>Laith<small>Accountant</small></span></button>
                        <button type="button" class="mz-who" data-who="omar"><i>O</i><span>Omar<small>Admin</small></span></button>
                    </div>
                    <div class="mz-ctl-g">
                        <small>After posting</small>
                        <button type="button" class="mz-btn mz-btn-ghost mz-btn-sm" data-do="edit">Try editing the amount</button>
                        <button type="button" class="mz-btn mz-btn-ghost mz-btn-sm" data-do="void">Void invoice</button>
                        <button type="button" class="mz-link" data-do="reset">Start over</button>
                    </div>
                </div>
            </div>

            <aside class="mz-log" data-rev style="--i:2">
                <div class="mz-log-h"><b>Audit log</b><span class="mz-live"><i></i>Append-only</span></div>
                <ul id="logList" aria-live="polite"></ul>
                <p class="mz-fine">Illustrative demo. In Mizan every entry is tied to a real user and can't be edited or deleted.</p>
            </aside>
        </div>
    </div>
</section>

<!-- ================= receivables (3D bars) ================= -->
<section class="mz-sec mz-mist" id="aging">
    <div class="mz-wrap mz-aging">
        <div class="mz-aging-l">
            <span class="mz-label" data-rev>Receivables</span>
            <h2 class="mz-h2" data-rev style="--i:1">See who owes you, and <em>for how long.</em></h2>
            <p class="mz-lead" data-rev style="--i:2">Receivables are grouped by age, so overdue money never hides. {{ $agingOld }}% of this example is more than 30 days old. Hover a row to lift its column.</p>
            <ul class="mz-legend" id="legend">
                @foreach ($aging as $i => $a)
                    <li data-bar="{{ $i }}" style="--c:{{ $a[2] }}" data-rev>
                        <i></i><span>{{ $a[0] }}</span><b>JOD {{ number_format($a[1], 3) }}</b><em>{{ number_format($a[1] / $agingTotal * 100, 1) }}%</em>
                    </li>
                @endforeach
            </ul>
            <p class="mz-fine">Illustrative figures. Mizan builds this from your own invoices and payments.</p>
        </div>
        <div class="mz-iso" id="iso" aria-hidden="true">
            <div class="mz-ground">
                @foreach ($aging as $i => $a)
                    <div class="mz-box" style="--x:{{ $i }};--c:{{ $a[2] }}" data-h="{{ max(24, round($a[1] / $agingMax * 210)) }}"><i class="t"></i><i class="f"></i><i class="r"></i></div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<!-- ================= features ================= -->
<section class="mz-sec" id="features">
    <div class="mz-wrap">
        <div class="mz-head" data-rev>
            <span class="mz-label">Features</span>
            <h2 class="mz-h2">Controls an auditor <em>actually trusts.</em></h2>
            <p>Every rule is enforced by the system, not left to good habits.</p>
        </div>
        <div class="mz-feats">
            @foreach ($features as $i => $f)
                <div class="mz-fcw" data-rev style="--i:{{ $i % 3 }}">
                    <article class="mz-tilt">
                        <span class="mz-ic"><svg class="mz-i" viewBox="0 0 24 24"><path d="{{ $f[0] }}"/></svg></span>
                        <h3>{{ $f[1] }}</h3>
                        <p>{{ $f[2] }}</p>
                        <span class="mz-code">{{ $f[3] }}</span>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- ================= pricing ================= -->
<section class="mz-sec mz-dark" id="pricing">
    <div class="mz-wrap mz-price">
        <div class="mz-price-copy">
            <span class="mz-label" data-rev>Pricing</span>
            <h2 class="mz-h2" data-rev style="--i:1">One simple price, <em>per company.</em></h2>
            <p class="mz-lead" data-rev style="--i:2">Everything you need to keep clean, auditable books. AI invoice capture is offered at what it costs us to run, and quoted before you opt in.</p>
            <p class="mz-fine" data-rev style="--i:3">Prices on this page are placeholders until you set your own.</p>
        </div>
        <div data-rev style="--i:2;perspective:1100px">
            <article class="mz-pcard mz-tilt-p" id="pcard">
                <div class="mz-pnum"><b>JOD 29</b><span>a month</span></div>
                <ul class="mz-pl">
                    @foreach ($included as $item)
                        <li><svg class="mz-i"><use href="#mz-check"/></svg>{{ $item }}</li>
                    @endforeach
                </ul>
                <a class="mz-btn mz-btn-fig" href="{{ route('setup') }}">Start for free <svg class="mz-i"><use href="#mz-arrow"/></svg></a>
            </article>
        </div>
    </div>
</section>

<!-- ================= faq ================= -->
<section class="mz-sec" id="faq">
    <div class="mz-wrap mz-faq">
        <div class="mz-faq-l" data-rev>
            <span class="mz-label">FAQ</span>
            <h2 class="mz-h2">Everything you need to <em>know.</em></h2>
            <p class="mz-fine">Anything else? Write to <a href="mailto:raghadshinn1312@gmail.com" style="text-decoration:underline;text-underline-offset:3px">raghadshinn1312@gmail.com</a></p>
        </div>
        <ul class="mz-faq-list" id="faqList">
            @foreach ($faq as $i => $f)
                <li data-rev style="--i:{{ $i }}">
                    <button type="button" aria-expanded="false"><span>{{ $f[0] }}</span><span class="mz-plus"><svg class="mz-i"><use href="#mz-plus"/></svg></span></button>
                    <div class="mz-collapse"><div><p>{{ $f[1] }}</p></div></div>
                </li>
            @endforeach
        </ul>
    </div>
</section>

<!-- ================= cta ================= -->
<section class="mz-cta-sec" id="get-started">
    <div class="mz-wrap">
        <div class="mz-cta" data-rev>
            <span class="mz-blob a" aria-hidden="true"></span>
            <span class="mz-blob b" aria-hidden="true"></span>
            <div class="mz-cta-in">
                <h2 class="mz-h2">Take control of your <em>books</em> today.</h2>
                <p>Start with Mizan: no paperwork, no complexity. Leave your work email and we will follow up, or jump straight in.</p>
                <form class="mz-form" id="ctaForm" method="POST" action="{{ route('subscribe') }}" novalidate>
                    @csrf
                    <input type="email" name="email" id="ctaEmail" placeholder="you@company.com" aria-label="Work email" autocomplete="email">
                    <button type="submit" class="mz-btn mz-btn-light">Talk to us</button>
                    <a class="mz-btn mz-btn-ghost" style="background:transparent;color:#fff;border-color:rgba(255,255,255,.4)" href="{{ route('setup') }}">Start for free</a>
                </form>
                <p class="mz-msg" id="ctaMsg" role="status"></p>
            </div>
            <div class="mz-cta-art" aria-hidden="true">
                <article class="mz-doc">
                    <div class="mz-doc-h"><span class="mz-k">Journal entry</span><b>JE-0001</b></div>
                    <div class="mz-jr"><span class="mz-dc">Dr</span><span>Cash</span><b>10,000.000</b></div>
                    <div class="mz-jr"><span class="mz-dc cr">Cr</span><span>Capital</span><b>10,000.000</b></div>
                    <div class="mz-bal-row"><span>Opening balance</span><span class="mz-chip ok">Balanced</span></div>
                </article>
            </div>
        </div>
    </div>
</section>

<!-- ================= footer ================= -->
<footer class="mz-foot">
    <div class="mz-wrap">
        <div class="mz-foot-grid">
            <a href="#top" class="mz-brand">{!! $logo !!}<span>Mizan</span></a>
            <div class="mz-foot-col"><b>Product</b><a href="#balance">Balance</a><a href="#flow">Workflow</a><a href="#features">Features</a><a href="#pricing">Pricing</a></div>
            <div class="mz-foot-col"><b>Get started</b><a href="{{ route('setup') }}">Try it now</a>@auth <a href="{{ route('dashboard') }}">Dashboard</a> @else <a href="{{ route('login') }}">Sign in</a> @endauth<a href="#faq">FAQ</a></div>
            <div class="mz-foot-col"><b>Contact</b><a href="mailto:raghadshinn1312@gmail.com">Email</a><a href="https://github.com/raghadshinn1">GitHub</a></div>
        </div>
        <div class="mz-foot-bar"><span>© {{ date('Y') }} Mizan. All rights reserved.</span><span>Terms · Privacy</span></div>
    </div>
</footer>

</div>

<script>
(function () {
    var root = document.getElementById('top');
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function $(s, r) { return (r || root).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || root).querySelectorAll(s)); }
    function clamp(v, a, b) { return Math.min(b, Math.max(a, v)); }
    function r3(n) { return Math.round(n * 1000) / 1000; }
    function fmt(n) { return n.toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 }); }
    function num(s) { var v = parseFloat(String(s).replace(/,/g, '')); return isFinite(v) ? Math.max(0, v) : 0; }
    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

    /* ---------- nav, scroll, hero parallax ---------- */
    var nav = $('#nav'), stage = $('#stage'), burger = $('#burger'), sheet = $('#sheet'), ticking = false;
    function frame() {
        ticking = false;
        var y = window.scrollY;
        nav.classList.toggle('is-scrolled', y > 8);
        if (!reduced) stage.style.setProperty('--sp', clamp(y / Math.max(window.innerHeight, 1), 0, 1).toFixed(3));
    }
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }, { passive: true });
    frame();
    burger.addEventListener('click', function () {
        var open = sheet.classList.toggle('open');
        burger.setAttribute('aria-expanded', open);
    });
    sheet.addEventListener('click', function (e) { if (e.target.closest('a')) { sheet.classList.remove('open'); burger.setAttribute('aria-expanded', 'false'); } });
    requestAnimationFrame(function () { root.classList.add('ready'); });

    /* ---------- reveal on scroll ---------- */
    function seen(el, cb, margin) {
        if (!('IntersectionObserver' in window)) { cb(); return; }
        var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { io.disconnect(); cb(); } }, { rootMargin: margin || '0px 0px -10% 0px' });
        io.observe(el);
    }
    $$('[data-rev]').forEach(function (el) { seen(el, function () { el.classList.add('in'); }, '0px 0px -6% 0px'); });

    /* ---------- 3D pointer tilt ---------- */
    function tiltHost(host, scene, ryMax, rxMax) {
        if (reduced) return;
        host.addEventListener('pointermove', function (e) {
            var b = host.getBoundingClientRect(), px = (e.clientX - b.left) / b.width - 0.5, py = (e.clientY - b.top) / b.height - 0.5;
            scene.style.setProperty('--ry', (px * ryMax).toFixed(2) + 'deg');
            scene.style.setProperty('--rx', (-py * rxMax).toFixed(2) + 'deg');
        });
        host.addEventListener('pointerleave', function () { scene.style.removeProperty('--ry'); scene.style.removeProperty('--rx'); });
    }
    tiltHost($('.mz-hero'), $('#scene'), 16, 10);
    tiltHost($('#scale'), $('#sc'), 22, 10);
    tiltHost($('#fstage'), $('#fscene'), 14, 8);

    function tiltCard(c, max) {
        if (reduced) return;
        c.addEventListener('pointermove', function (e) {
            var b = c.getBoundingClientRect(), x = (e.clientX - b.left) / b.width, y = (e.clientY - b.top) / b.height;
            c.style.setProperty('--ty', ((x - 0.5) * max).toFixed(2) + 'deg');
            c.style.setProperty('--tx', ((0.5 - y) * max).toFixed(2) + 'deg');
            c.style.setProperty('--gx', (x * 100).toFixed(1) + '%');
            c.style.setProperty('--gy', (y * 100).toFixed(1) + '%');
        });
        c.addEventListener('pointerleave', function () { c.style.setProperty('--ty', '0deg'); c.style.setProperty('--tx', '0deg'); });
    }
    $$('.mz-tilt').forEach(function (c) { tiltCard(c, 14); });
    tiltCard($('#pcard'), 10);

    /* ---------- journal entry + 3D scale ---------- */
    var JB = { net: 1000, lines: [1160, 1000, 160], posted: false, no: 130 };
    var jbIn = $$('[data-line]'), netIn = $('#jbNet'), sc = $('#sc'), coinsL = $('#coinsL'), coinsR = $('#coinsR');
    function setCoins(el, n) {
        while (el.children.length > n) el.removeChild(el.lastChild);
        while (el.children.length < n) { var c = document.createElement('i'); c.className = 'mz-cs'; el.appendChild(c); }
    }
    function jbAuto() { var n = JB.net; JB.lines = [r3(n * 1.16), r3(n), r3(n * 0.16)]; }
    function jbFill() { jbIn.forEach(function (inp, i) { inp.value = fmt(JB.lines[i]); }); }
    function jbRender() {
        var dr = JB.lines[0], cr = r3(JB.lines[1] + JB.lines[2]), diff = r3(dr - cr), ok = Math.abs(diff) < 0.0005, max = Math.max(dr, cr, 1);
        var tilt = ok ? 0 : (diff > 0 ? 1 : -1) * clamp(Math.max(3, Math.abs(diff) / max * 90), 3, 16);
        $('#jbNo').textContent = 'JE-' + String(JB.no).padStart(4, '0');
        $('#jbDr').textContent = fmt(dr);
        $('#jbCr').textContent = fmt(cr);
        var d = $('#jbDiff');
        d.textContent = fmt(Math.abs(diff));
        d.className = ok ? 'good' : 'bad';
        $('#panL').textContent = fmt(dr);
        $('#panR').textContent = fmt(cr);
        sc.style.setProperty('--tilt', tilt.toFixed(2));
        if (ok) sc.setAttribute('data-ok', ''); else sc.removeAttribute('data-ok');
        setCoins(coinsL, clamp(Math.round(dr / 150), 0, 12));
        setCoins(coinsR, clamp(Math.round(cr / 150), 0, 12));
        var badge = $('#scBadge'), msg = $('#jbMsg');
        badge.textContent = ok ? 'Balanced' : (diff > 0 ? 'Too much debit' : 'Too much credit');
        badge.className = 'mz-sc-badge' + (ok ? '' : ' bad');
        msg.className = 'mz-jb-msg' + (ok && !JB.posted ? '' : (JB.posted ? '' : ' bad'));
        msg.textContent = JB.posted ? 'Posted as JE-' + String(JB.no).padStart(4, '0') + '. Amounts are now locked; a correction needs a written reason.'
            : ok ? 'Balanced. Debit equals credit, so this entry is ready to post.'
            : 'Out of balance by JOD ' + fmt(Math.abs(diff)) + '. Posting is blocked until debit equals credit.';
        $('#jbPost').disabled = !ok || JB.posted;
        $('#jbReset').textContent = JB.posted ? 'New entry' : 'Auto-balance';
        $('#jbStamp').classList.toggle('on', JB.posted);
        jbIn.concat([netIn]).forEach(function (i) { i.readOnly = JB.posted; });
    }
    netIn.addEventListener('input', function () { JB.net = num(netIn.value); jbAuto(); jbFill(); jbRender(); });
    netIn.addEventListener('blur', function () { netIn.value = fmt(JB.net); });
    jbIn.forEach(function (inp, i) {
        inp.addEventListener('input', function () { JB.lines[i] = num(inp.value); jbRender(); });
        inp.addEventListener('blur', function () { inp.value = fmt(JB.lines[i]); });
    });
    $('#jbReset').addEventListener('click', function () {
        if (JB.posted) { JB.posted = false; JB.no++; }
        jbAuto(); jbFill(); netIn.value = fmt(JB.net); jbRender();
    });
    $('#jbPost').addEventListener('click', function () { JB.posted = true; jbRender(); });
    jbAuto(); jbFill(); jbRender();

    /* ---------- approval workflow + audit log ---------- */
    var F = { state: 'pending', t: 9 * 60 + 12, log: [] };
    var fInv = $('#fInv'), fJe = $('#fJe'), fRev = $('#fRev'), stamp = $('#fStamp'), chip = $('#fChip'), logEl = $('#logList');
    function hhmm(t) { var h = Math.floor(t / 60), m = t % 60; return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m; }
    function addLog(kind, who, text) {
        F.t += 2;
        F.log.unshift({ k: kind, t: hhmm(F.t), w: who, x: text });
        F.log = F.log.slice(0, 7);
        logEl.innerHTML = F.log.map(function (l, i) {
            return '<li class="' + l.k + '"' + (i === 0 ? ' data-new' : '') + '><time>' + l.t + '</time><div><b>' + esc(l.w) + '</b><span>' + esc(l.x) + '</span></div></li>';
        }).join('');
    }
    function shake() { fInv.classList.remove('shake'); void fInv.offsetWidth; fInv.classList.add('shake'); }
    function fRender() {
        fInv.setAttribute('data-state', F.state);
        fJe.classList.toggle('on', F.state !== 'pending');
        fRev.classList.toggle('on', F.state === 'voided');
        stamp.className = 'mz-stamp' + (F.state === 'pending' ? '' : ' on') + (F.state === 'voided' ? ' void' : '');
        stamp.textContent = F.state === 'voided' ? 'VOID' : 'APPROVED';
        chip.className = 'mz-chip ' + (F.state === 'pending' ? 'warn' : F.state === 'posted' ? 'ok' : 'bad');
        chip.textContent = F.state === 'pending' ? 'Pending review' : F.state === 'posted' ? 'Approved · locked' : 'Voided';
        $('#fJeChip').textContent = F.state === 'voided' ? 'Reversed' : 'Posted';
        $$('[data-who]').forEach(function (b) { b.disabled = F.state !== 'pending'; });
        $$('[data-do="edit"],[data-do="void"]').forEach(function (b) { b.disabled = F.state !== 'posted'; });
    }
    function reset() {
        F.state = 'pending'; F.t = 9 * 60 + 12; F.log = [];
        addLog('info', 'Sara (Accountant)', 'Uploaded INV-1052 · JOD 7,424.000 · invoice-1052.pdf');
        fRender();
    }
    $$('[data-who]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (F.state !== 'pending') return;
            var w = b.getAttribute('data-who');
            if (w === 'sara') { addLog('block', 'Sara', 'Tried to approve INV-1052. Blocked: whoever uploads an invoice cannot approve it.'); shake(); }
            else if (w === 'laith') { addLog('block', 'Laith (Accountant)', 'Tried to approve INV-1052. Blocked: invoices over JOD 5,000 need an Admin.'); shake(); }
            else {
                F.state = 'posted';
                addLog('ok', 'Omar (Admin)', 'Approved INV-1052. Amounts are now locked.');
                addLog('ok', 'System', 'Posted JE-0128. Debit 7,424.000 equals credit 7,424.000.');
            }
            fRender();
        });
    });
    $$('[data-do]').forEach(function (b) {
        b.addEventListener('click', function () {
            var d = b.getAttribute('data-do');
            if (d === 'reset') { reset(); return; }
            if (d === 'edit' && F.state === 'posted') { addLog('block', 'Laith (Accountant)', 'Tried to change the amount on INV-1052. Blocked: amounts are locked, a correction needs a written reason.'); shake(); }
            if (d === 'void' && F.state === 'posted') {
                F.state = 'voided';
                addLog('info', 'Omar (Admin)', 'Voided INV-1052 and wrote the reason in the log.');
                addLog('ok', 'System', 'Posted reversing entry JE-0129. JE-0128 stays in the ledger.');
            }
            fRender();
        });
    });
    reset();

    /* ---------- 3D receivables bars ---------- */
    var iso = $('#iso'), boxes = $$('.mz-box', iso);
    seen(iso, function () {
        boxes.forEach(function (b, i) {
            setTimeout(function () { b.style.setProperty('--h', b.getAttribute('data-h') + 'px'); }, reduced ? 0 : 200 + i * 160);
        });
    }, '0px 0px -20% 0px');
    $$('[data-bar]').forEach(function (li) {
        var b = boxes[+li.getAttribute('data-bar')];
        li.addEventListener('mouseenter', function () { b.classList.add('hot'); });
        li.addEventListener('mouseleave', function () { b.classList.remove('hot'); });
    });

    /* ---------- faq ---------- */
    var items = $$('#faqList li');
    items.forEach(function (li) {
        li.querySelector('button').addEventListener('click', function () {
            var open = li.querySelector('.mz-collapse').hasAttribute('data-open');
            items.forEach(function (o) {
                o.querySelector('.mz-collapse').removeAttribute('data-open');
                o.querySelector('.mz-plus').removeAttribute('data-open');
                o.querySelector('button').setAttribute('aria-expanded', 'false');
            });
            if (!open) {
                li.querySelector('.mz-collapse').setAttribute('data-open', '');
                li.querySelector('.mz-plus').setAttribute('data-open', '');
                li.querySelector('button').setAttribute('aria-expanded', 'true');
            }
        });
    });

    /* ---------- cta form ---------- */
    var form = $('#ctaForm'), input = $('#ctaEmail'), msg = $('#ctaMsg');
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(input.value.trim())) {
            msg.className = 'mz-msg bad'; msg.textContent = 'Enter a work email like name@company.com.'; input.focus(); return;
        }
        var btn = form.querySelector('button[type=submit]'), label = btn.textContent;
        btn.disabled = true; btn.textContent = 'Sending…'; msg.textContent = '';
        var token = form.querySelector('input[name=_token]');
        fetch(form.action, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.value : '' } })
            .then(function (r) { return r.ok || r.redirected; })
            .catch(function () { return false; })
            .then(function (ok) {
                if (!ok) { btn.disabled = false; btn.textContent = label; msg.className = 'mz-msg bad'; msg.textContent = "That didn't go through. Try again in a moment."; return; }
                var mail = input.value.trim();
                form.hidden = true;
                msg.className = 'mz-msg ok';
                msg.textContent = 'Thanks. We will follow up at ' + mail + '.';
            });
    });
})();
</script>
@endsection