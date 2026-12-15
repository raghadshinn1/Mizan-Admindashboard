@extends('layouts.dash')

@section('title', 'Dashboard')
@section('sub', 'Company overview and recent activity')
@section('pageclass', 'dashboard-page')

@push('head')
<link rel="stylesheet" href="{{ asset('css/dashboard-main.css') }}?v={{ filemtime(public_path('css/dashboard-main.css')) }}">
@endpush

@section('content')
@php
    // ---- بدّليها ببيانات الـ Controller لاحقاً ----
    $company  = 'Al-Noor Trading';
    $balance  = 24093.00;
    $income   = 8293.00;
    $expenses = 305.00;
    $bankName = 'Cairo Amman Bank';
    $iban     = '4821';
    $bars = [18,22,14,26,20,30,24,16,28,22,34,26,20,38,30,24,42,28,22,36,30,46,34,28,52,40,62,74,66,58];
    $tx = [
        ['Al-Rawabi Foods',  '+ JOD 1,160.00', '02 Apr 25', 'INV-0412', 'in'],
        ['Zain Jordan',      '- JOD 58.00',    '02 Apr 25', 'EXP-0088', 'out'],
        ['Petra Stationery', '- JOD 79.58',    '01 Apr 25', 'BILL-0231','out'],
        ['Orange Jordan',    '+ JOD 2,340.00', '31 Mar 25', 'INV-0411', 'in'],
        ['Amman Logistics',  '- JOD 234.25',   '28 Mar 25', 'BILL-0230','out'],
        ['Hikma Pharma',     '+ JOD 910.00',   '27 Mar 25', 'INV-0410', 'in'],
    ];
    $team = [['Owner','Full access'],['Accountant','Reviews & approves'],['Auditor','Read-only']];
@endphp

<div class="vd">
  <div class="vd-grid">

    {{-- ===== Cards ===== --}}
    <section class="vd-cards" style="grid-area:cards">
      <h3 class="vd-title">Bank accounts <a href="{{ route('payments') }}" class="vd-link">See all</a></h3>
      <div class="vd-stack" id="cardStack">
        <div class="vd-bc vd-bc--3"></div>
        <div class="vd-bc vd-bc--2"></div>
        <div class="vd-bc vd-bc--1">
          <div class="vd-bc-top">
            <b>{{ $bankName }}</b>
            <span class="vd-mark"><i></i><i></i></span>
          </div>
          <div class="vd-chip"></div>
          <div class="vd-bc-num">1234 5678 9009 {{ $iban }}</div>
          <div class="vd-bc-bot"><span>{{ strtoupper($company) }}</span><span>JOD · VAT 16%</span></div>
        </div>
      </div>
    </section>

    {{-- ===== Income ===== --}}
    <section class="vd-card vd-sm" style="grid-area:inc">
      <header><div><h4>Your Income</h4><small>Current month</small></div>
        <a class="vd-ico" href="{{ route('sales') }}" aria-label="Open sales">{!! '<svg viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"/></svg>' !!}</a></header>
      <strong class="vd-num">JOD {{ number_format($income,2) }}</strong>
      <svg class="vd-spark" viewBox="0 0 200 60" preserveAspectRatio="none">
        <path class="vd-spark-line" d="M0,48 C20,46 30,40 50,38 S80,44 100,34 S130,16 150,24 S180,18 200,8"/>
        <circle cx="100" cy="34" r="3.5"/><circle cx="150" cy="24" r="3.5"/>
      </svg>
    </section>

    {{-- ===== Expenses ===== --}}
    <section class="vd-card vd-sm" style="grid-area:exp">
      <header><div><h4>Your Expenses</h4><small>Current month</small></div>
        <a class="vd-ico" href="{{ route('purchases') }}#exp" aria-label="Open expenses">{!! '<svg viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"/></svg>' !!}</a></header>
      <strong class="vd-num">JOD {{ number_format($expenses,2) }}</strong>
      <div class="vd-bars">
        @foreach($bars as $i => $h)
          <i style="height:{{ $h }}%" @class(['hot' => $i >= count($bars)-6])></i>
        @endforeach
      </div>
    </section>

    {{-- ===== Profile ===== --}}
    <section class="vd-card vd-profile" style="grid-area:prof">
      <header><h4>Company</h4>
        <a class="vd-ico" href="{{ route('profile') }}" aria-label="Open profile">{!! '<svg viewBox="0 0 24 24"><path d="M7 17 17 7M8 7h9v9"/></svg>' !!}</a></header>
      <div class="vd-avatar"><span>{{ strtoupper(substr($company,0,1)) }}</span></div>
      <h2>{{ $company }}</h2>
      <small>Total balance</small>
      <strong class="vd-big">JOD {{ number_format($balance,2) }}</strong>
    </section>

    {{-- ===== Statistic ===== --}}
    <section class="vd-card vd-stat" style="grid-area:stat">
      <header>
        <h4>Statistic</h4>
        <div class="vd-pills">
          <a class="vd-pill" href="{{ route('accounting') }}#coa">All accounts</a>
          <a class="vd-pill" href="{{ route('sales') }}">Category: Sales</a>
          <div class="vd-seg" id="range">
            <button data-r="week" class="on">This week</button>
            <button data-r="month">Month</button>
            <button data-r="year">Year</button>
          </div>
        </div>
      </header>
      <div class="vd-chart">
        <div class="vd-y"><span>10k</span><span>8k</span><span>6k</span><span>4k</span><span>2k</span><span>0</span></div>
        <div class="vd-plot" id="plot">
          <svg viewBox="0 0 640 220" preserveAspectRatio="none">
            <defs><linearGradient id="gl" x1="0" x2="1"><stop offset="0" stop-color="#8FA4B0"/><stop offset=".5" stop-color="#fff"/><stop offset="1" stop-color="#D3A8C4"/></linearGradient></defs>
            <path id="l3" class="vd-line l3"/><path id="l2" class="vd-line l2"/><path id="l1" class="vd-line l1"/>
          </svg>
          <div class="vd-tip" id="tip"><i></i><span><b>Peak</b><em id="tipv"></em></span></div>
          <span class="vd-dot" id="dot"></span>
        </div>
      </div>
      <div class="vd-x" id="xlab"></div>
      <div class="vd-legend"><span><i class="a"></i>Sales</span><span><i class="b"></i>Purchases</span><span><i class="c"></i>Net</span></div>
    </section>

    {{-- ===== Transactions ===== --}}
    <section class="vd-card vd-tx" style="grid-area:tx">
      <header><h4>Transactions</h4><a href="{{ route('accounting') }}#je" class="vd-link">See all</a></header>
      <ul>
        @foreach($tx as [$name,$amt,$date,$ref,$dir])
          <li>
            <span class="vd-ini {{ $dir }}">{{ substr($name,0,1) }}</span>
            <span class="vd-n">{{ $name }}</span>
            <span class="vd-a {{ $dir }}">{{ $amt }}</span>
            <span class="vd-d">{{ $date }}</span>
            <span class="vd-r">{{ $ref }}</span>
          </li>
        @endforeach
      </ul>
    </section>

    {{-- ===== Team ===== --}}
    <section class="vd-card vd-team" id="team" style="grid-area:team">
      <header><h4>Team members</h4>
        @if (auth()->user()->role === 'admin')
          <a href="{{ route('settings') }}#users" class="vd-switch">Manage users</a>
        @else
          <a href="#team" class="vd-switch">Team members</a>
        @endif
      </header>
      <div class="vd-people">
        @foreach($team as [$role,$desc])
          <div><span class="vd-pa p{{ $loop->index }}">{{ substr($role,0,1) }}</span><small>{{ $role }}</small></div>
        @endforeach
      </div>
    </section>

  </div>
</div>

<script>
(function(){
  /* ---- 3D tilt للكروت ---- */
  const st = document.getElementById('cardStack');
  st.addEventListener('mousemove', e => {
    const r = st.getBoundingClientRect();
    const x = (e.clientX - r.left)/r.width - .5, y = (e.clientY - r.top)/r.height - .5;
    st.style.setProperty('--ry', (x*16)+'deg');
    st.style.setProperty('--rx', (-y*12)+'deg');
  });
  st.addEventListener('mouseleave', () => { st.style.setProperty('--ry','0deg'); st.style.setProperty('--rx','0deg'); });

  /* ---- الرسم البياني ---- */
  const D = {
    week:  {x:['Mon','Tue','Wed','Thu','Fri','Sat','Sun'], a:[40,62,48,70,56,82,66], b:[22,30,26,34,24,40,28], c:[26,44,30,52,38,66,50], k:['4k','6.2k','4.8k','7k','5.6k','8.2k','6.6k']},
    month: {x:['W1','W2','W3','W4','W5'], a:[50,64,58,78,70], b:[30,28,36,32,26], c:[34,48,40,62,56], k:['20k','25k','23k','31k','28k']},
    year:  {x:['Jan','Mar','May','Jul','Sep','Nov'], a:[44,52,60,56,74,84], b:[28,34,30,38,32,36], c:[30,38,46,40,60,72], k:['9k','11k','13k','12k','16k','18k']}
  };
  const W=640,H=220;
  const pts=(v)=>v.map((n,i)=>[i*(W/(v.length-1)), H-(n/100)*H*.9-8]);
  const smooth=(p)=>{let d=`M${p[0]}`;for(let i=0;i<p.length-1;i++){
    const p0=p[i-1]||p[i],p1=p[i],p2=p[i+1],p3=p[i+2]||p2;
    d+=`C${p1[0]+(p2[0]-p0[0])/6},${p1[1]+(p2[1]-p0[1])/6},${p2[0]-(p3[0]-p1[0])/6},${p2[1]-(p3[1]-p1[1])/6},${p2}`}return d};
  function draw(r){
    const s=D[r], a=pts(s.a), b=pts(s.b), c=pts(s.c);
    l1.setAttribute('d',smooth(a)); l2.setAttribute('d',smooth(b)); l3.setAttribute('d',smooth(c));
    xlab.innerHTML=s.x.map(t=>`<span>${t}</span>`).join('');
    const m=s.a.indexOf(Math.max(...s.a)), pt=a[m];
    const lx=(pt[0]/W*100)+'%', ly=(pt[1]/H*100)+'%';
    dot.style.left=lx; dot.style.top=ly; tip.style.left=lx; tip.style.top=ly;
    tipv.textContent='+ JOD '+s.k[m];
  }
  document.querySelectorAll('#range button').forEach(btn=>btn.onclick=()=>{
    document.querySelectorAll('#range button').forEach(x=>x.classList.remove('on'));
    btn.classList.add('on'); draw(btn.dataset.r);
  });
  draw('week');
})();
</script>
@endsection