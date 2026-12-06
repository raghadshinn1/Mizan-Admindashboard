@extends('layouts.app')

@section('title', 'Mizan — Clear accounting for your business')

@section('content')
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

<header class="hero" id="top">
    @if (is_file(public_path('videos/mizan-hero.mp4')))
        <video class="hero-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true">
            <source src="{{ asset('videos/mizan-hero.mp4') }}" type="video/mp4">
        </video>
    @endif
    <div class="hero-overlay"></div>
    <div class="wrap hero-content">
        <div class="hero-copy">
            <span class="hero-kicker"><i></i> Accounting, made clear</span>
            <h1 id="h1">Clear books. Ordered entries. Faster decisions.</h1>
            <p class="sub">A calmer way to run your finances. Keep sales, expenses, and Jordanian tax in one clear view.</p>

            <form class="hero-form" method="POST" action="{{ route('subscribe') }}">
                @csrf
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="Your work email" aria-label="Email address">
                <button class="btn" type="submit">Request a follow-up</button>
            </form>
            <div class="ok" role="status">
                @if (session('ok')) {{ session('ok') }} @endif
                @error('email') <span class="err">{{ $message }}</span> @enderror
            </div>
            <a class="hero-secondary" href="#showcase">Explore the dashboard <span aria-hidden="true">&rarr;</span></a>
            <p class="hero-note">Made for Jordanian businesses <span>JOD</span><span>16% sales tax</span></p>
        </div>

        <div class="hero-visual" aria-hidden="true">
            <div class="hero-orbit hero-orbit-one"></div>
            <div class="hero-orbit hero-orbit-two"></div>
            <div class="hero-product">
                <div class="hero-product-top">
                    <span class="hero-product-brand"><i></i>Mizan</span>
                    <span class="hero-product-period">This month <b></b></span>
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

<section class="showcase-scroll" id="showcase">
    <div class="showcase-pin">
        <div class="stage">
            <div class="showcase-copy">
                <span class="tag">Dashboard</span>
                <h2>Every number, in its place.</h2>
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
            @foreach ($chips as $chip) <span>{{$chip }}</span> @endforeach
        @endfor
    </div>
</div>

<section id="features">
    <div class="wrap">
        <div class="head rv">
            <span class="tag">Features</span>
            <h2>Accounting that is simple, accurate and reliable</h2>
            <p>Everything your business needs to keep its books clean for auditors and tax authorities.</p>
        </div>
        <div class="fgrid">
            @foreach ($features as $i =>$f)
                <div class="fc rv" style="--d:{{ ($i % 3) * 0.1 }}s">
                    <div class="ico"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $f[0] }}"></use></svg></div>
                    <h3>{{ $f[1] }}</h3>
                    <p>{{ $f[2] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="mizan-converge" id="converge">
    <div class="mizan-converge-pin">
        <div class="wrap mizan-converge-inner">
            <span class="tag">Built for precision</span>
            <div class="mizan-word" id="mizanWord" data-word="MIZAN" aria-label="Mizan"></div>
            <p class="mizan-converge-sub">Every entry aligns as you scroll—from AI capture to balanced ledgers and aging clarity.</p>

            <div class="mizan-pillars" id="mizanPillars">
                <div class="mizan-pillar">
                    <span class="mizan-badge">01</span>
                    <strong>AI Capture</strong>
                </div>
                <div class="mizan-pillar">
                    <span class="mizan-badge">02</span>
                    <strong>Approval</strong>
                </div>
                <div class="mizan-pillar">
                    <span class="mizan-badge">03</span>
                    <strong>Journal</strong>
                </div>
                <div class="mizan-pillar">
                    <span class="mizan-badge">04</span>
                    <strong>Aging</strong>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="why" id="why">
    <div class="whyin" id="whyin">
        <div class="whystick">
            <div class="wrap">
                <div class="head"><span class="tag">Why Mizan</span><h2>Controls built in, not left to trust</h2></div>
                <div class="wcols">
                    <div class="wtext" id="wt">
                        <div class="on"><h3>Simple and secure</h3><p>Amounts lock after approval. Any correction needs a written reason and is saved in the audit log.</p></div>
                        <div><h3>Track, collect, save</h3><p>Follow receivables, partial payments and customer statements from one place.</p></div>
                    </div>
                    <div class="wimgs">
                        <div class="wimg" id="w1">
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
    </div>
</section>

<section id="explore" style="padding:0">
    <div class="hz" id="hz">
        <div class="hzs">
            <div class="wrap" style="width:100%">
                <div class="head"><span class="tag">Tools</span><h2>Powerful tools for smarter accounting</h2><p>From invoice review to the tax return, everything is ready.</p></div>
            </div>
            <div class="track" id="trk">
                @foreach ($tools as $t)
                    <div class="hc">
                        <div><div class="ico"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $t[0] }}"></use></svg></div><h3>{{ $t[1] }}</h3><p>{{$t[2] }}</p></div>
                        <div class="big">{{ $t[3] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="mob">
    <div class="mobin" id="mobin">
        <div class="mobs" id="mobs">
            <div>
                <h2>Approve invoices from anywhere</h2>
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
        <div class="head rv"><span class="tag">How it works</span><h2>Get started in minutes, not weeks</h2></div>
        <div class="tabs" role="tablist" id="tabs">
                @foreach ($tabs as $i => $t)
                <button class="tab" role="tab" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" data-i="{{ $i }}">{{ $t[0] }}</button>
            @endforeach
        </div>
        @foreach ($tabs as $i =>$t)
            <div class="panel {{ $i === 0 ? 'on' : '' }}" role="tabpanel">
                <p>{{ $t[1] }}</p>
                <div class="pv">
                    @foreach ($t[2] as $r) <span>{{ $r[0] }}<b>{{$r[1] }}</b></span> @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>

<section style="padding-top:20px">
    <div class="wrap"><div class="head rv"><h2>What users say about Mizan</h2></div></div>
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
    <h2 class="rv">Take control of your company's books today</h2>
    <p class="rv">Start with Mizan: no paperwork, no complexity.</p>
    <a class="btn light rv" href="{{ route('setup') }}">Start for free</a>
    <div class="dash">
        <div class="bar"><b></b><b></b><b></b></div>
        <div class="kpis">
            <div class="kpi"><small>Sales</small><h4>48,250</h4></div>
            <div class="kpi"><small>Expenses</small><h4>31,900</h4></div>
            <div class="kpi"><small>Net profit</small><h4>16,350</h4></div>
        </div><br>
    </div>
</div>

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
@endsection