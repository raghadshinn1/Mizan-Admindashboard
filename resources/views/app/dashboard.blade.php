@extends('layouts.dash')

@section('title', 'Dashboard')
@section('pageclass', 'bare')
@section('bare', '1')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/dashboard-main.css') }}?v={{ filemtime(public_path('css/dashboard-main.css')) }}">
@endpush

@section('content')
@php
    // Mini area chart for the KPI cards
    $spark = function (array $values, string $class = '') {
        $values = count($values) > 0 ? $values : [0];
        $min = min($values);
        $max = max($values);
        $lastIndex = count($values) - 1;
        $points = [];
        foreach ($values as $index => $value) {
            $x = $lastIndex === 0 ? 100 : round($index / $lastIndex * 200, 1);
            $ratio = $max === $min ? 0.5 : ($value - $min) / ($max - $min);
            $points[] = $x . ',' . round(46 - $ratio * 38, 1);
        }
        $line = 'M' . implode(' L', $points);

        return '<svg class="dd-spark ' . $class . '" viewBox="0 0 200 50" preserveAspectRatio="none" aria-hidden="true">'
             . '<path class="area" d="' . $line . ' L200,50 L0,50Z"/><path class="ln" d="' . $line . '"/></svg>';
    };

    // 12345.678 -> "12,345" + dimmed ".678"
    $money = function ($value) {
        [$int, $dec] = explode('.', number_format((float) $value, 3));
        return e($int) . '<span class="dd-dec">.' . e($dec) . '</span>';
    };

    // 20000 -> 20k , 1500000 -> 1.5M
    $short = function ($value) {
        $value = (float) $value;
        if ($value >= 1000000) {
            return rtrim(rtrim(number_format($value / 1000000, 1), '0'), '.') . 'M';
        }
        if ($value >= 1000) {
            return rtrim(rtrim(number_format($value / 1000, 1), '0'), '.') . 'k';
        }
        return number_format($value, 0);
    };

    $chartMonths = array_slice($months, -12);
    $maxRevenue = count($months) ? max(array_column($months, 1)) : 0;
    $chartMax = max(20000, ceil($maxRevenue / 20000) * 20000);
    $chartStep = $chartMax / 3;
    $currentMonthName = $today->format('M');
    $periodStatus = $currentPeriod ? ucfirst($currentPeriod->status) : 'Not configured';
    $firstName = explode(' ', trim(auth()->user()->name))[0];
    $insight = $overdueCount > 0
        ? "{$overdueCount} sales invoice(s) are overdue, with " . $currency . ' ' . number_format($receivables, 3) . ' in total outstanding receivables.'
        : 'No sales invoices are currently overdue. Receivables: ' . $currency . ' ' . number_format($receivables, 3) . '.';
@endphp

<div class="dd">

    {{-- Header --}}
    <header class="dd-top">
        <div>
            <p class="dd-eyebrow">{{ $today->format('l, d M Y') }}</p>
            <h1>Welcome back, {{ $firstName }}</h1>
        </div>
        <div class="dd-ctl">
            <span class="dd-chip"><svg class="icon" aria-hidden="true"><use href="#icon-calendar"></use></svg>{{ $periodLabel }}</span>
            <a class="dd-bell" href="{{ route('sales') }}" aria-label="{{ $overdueCount }} overdue invoices">
                <svg class="icon" aria-hidden="true"><use href="#icon-bell"></use></svg>
                @if ($overdueCount > 0)<b>{{ $overdueCount }}</b>@endif
            </a>
        </div>
    </header>

    {{-- KPIs --}}
    <section class="dd-kpis" aria-label="Key figures">
        @foreach ($kpis as $k)
            <article class="dd-card dd-kpi">
                <div class="dd-kpi-head">
                    <span>{{ $k[0] }}</span>
                    <i class="dd-ico"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $k[2] }}"></use></svg></i>
                </div>
                <h2><small class="dd-cur">{{ $currency }}</small>{!! $money($k[1]) !!}</h2>
                <p class="dd-delta {{ $k[4] }}">{{ $k[3] }}</p>
                {!! $spark($k[5], $k[6]) !!}
            </article>
        @endforeach
    </section>

    {{-- Revenue + Expenses --}}
    <section class="dd-split">
        <article class="dd-card dd-rev" aria-labelledby="ddRevTitle">
            <div class="dd-ch">
                <div>
                    <h3 id="ddRevTitle">Revenue overview</h3>
                    <small>{{ $today->year }} to date</small>
                </div>
                <span class="dd-live"><i></i>Live</span>
            </div>

            <div class="dd-stats">
                <div class="dd-stat">
                    <p>Total revenue</p>
                    <strong>{{ $currency }} {!! $money($revTotal) !!}</strong>
                    <span class="mut">Posted this year</span>
                </div>
                <div class="dd-stat">
                    <p>Open receivables</p>
                    <strong>{{ $currency }} {!! $money($receivables) !!}</strong>
                    <span class="{{ $overdueCount > 0 ? 'down' : 'up' }}">{{ $overdueCount }} overdue invoices</span>
                </div>
            </div>

            <div class="dd-chart">
                <div class="dd-yaxis" aria-hidden="true">
                    @for ($i = 3; $i >= 0; $i--)<span>{{ $short($chartStep * $i) }}</span>@endfor
                </div>
                <div class="dd-plot">
                    <div class="dd-bars">
                        @foreach ($chartMonths as $index => $month)
                            @php $height = $chartMax > 0 ? max(0, min(100, $month[1] / $chartMax * 100)) : 0; @endphp
                            <div class="dd-bar {{ $month[0] === $currentMonthName ? 'now' : '' }}"
                                 style="--h:{{ round($height, 1) }}%;--i:{{ $index }}"
                                 tabindex="0" role="img"
                                 aria-label="{{ $month[0] }}: {{ $currency }} {{ number_format($month[1], 3) }}">
                                <span class="dd-tip"><b>{{ $currency }} {{ number_format($month[1], 3) }}</b>{{ $month[0] }}</span>
                                <i></i>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="dd-xaxis" aria-hidden="true">
                @foreach ($chartMonths as $month)<span>{{ $month[0] }}</span>@endforeach
            </div>

            <div class="dd-foot">
                <span>Last {{ count($chartMonths) }} months</span>
                <a class="dd-link" href="{{ route('reports') }}">View details</a>
            </div>
        </article>

        <article class="dd-card">
            <div class="dd-ch">
                <h3>Expense breakdown</h3>
                <span class="dd-tag">This month</span>
            </div>
            <div class="dd-donut-wrap">
                <div class="dd-donut" style="--g:conic-gradient({{ $conic }})" role="img" aria-label="Expense breakdown chart">
                    <div class="dd-dm"><b>{{ $currency }} {{ number_format($catTotal, 3) }}</b><small>Posted expenses</small></div>
                </div>
            </div>
            @if (count($cats))
                <ul class="dd-lg">
                    @foreach ($cats as $category)
                        <li>
                            <i style="background:{{ $category[2] }}"></i>
                            <span>{{ $category[0] }}</span>
                            <b>{{ $currency }} {{ number_format($category[1], 3) }}</b>
                            <em>{{ number_format($category[1] / $catTotal * 100, 1) }}%</em>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mut dd-empty">No posted expenses this month.</p>
            @endif
        </article>
    </section>

    {{-- Transactions + Cash + Glance --}}
    <section class="dd-trio">
        <article class="dd-card">
            <div class="dd-ch">
                <h3>Recent transactions</h3>
                <a class="dd-link" href="{{ route('payments') }}">View all</a>
            </div>
            <ul class="dd-tx">
                @forelse ($tx as $transaction)
                    <li>
                        <i class="dd-ico"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $transaction[0] }}"></use></svg></i>
                        <div><b>{{ $transaction[1] }}</b><small>{{ $transaction[2] }}</small></div>
                        <div class="dd-ta">
                            <b class="{{ str_starts_with($transaction[3], '+') ? 'up' : 'down' }}">{{ $transaction[3] }}</b>
                            <small class="{{ $txClass[$transaction[4]] }}">{{ $transaction[4] }}</small>
                        </div>
                    </li>
                @empty
                    <li class="mut dd-empty">No payments have been recorded yet.</li>
                @endforelse
            </ul>
        </article>

        <article class="dd-card">
            <div class="dd-ch">
                <h3>Cash balance trend</h3>
                <span class="dd-tag">This month</span>
            </div>
            <h2 class="dd-big">{{ $currency }} {!! $money($cashBalance) !!}</h2>
            <p class="mut dd-sub">Posted balance in cash and bank accounts</p>
            <div class="dd-cashplot">
                <svg viewBox="0 0 300 150" preserveAspectRatio="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="ddCash" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="currentColor" stop-opacity=".32"/>
                            <stop offset="1" stop-color="currentColor" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path class="area" d="{{ $flowLine }} L300,150 L0,150Z"/>
                    <path class="ln" d="{{ $flowLine }}"/>
                </svg>
                <span class="dd-pin" style="top:{{ $lastTop }}%"></span>
            </div>
            <div class="dd-cfx">@foreach ($flowLabels as $label)<span>{{ $label }}</span>@endforeach</div>
        </article>

        <article class="dd-card">
            <div class="dd-ch">
                <h3>At a glance</h3>
                <a class="dd-link" href="{{ route('reports') }}">Reports</a>
            </div>
            <ul class="dd-glance">
                <li>
                    <i class="dd-ico"><svg class="icon" aria-hidden="true"><use href="#icon-receipt"></use></svg></i>
                    <span>Open receivables</span>
                    <b>{{ $currency }} {{ number_format($receivables, 3) }}</b>
                </li>
                <li>
                    <i class="dd-ico"><svg class="icon" aria-hidden="true"><use href="#icon-clock"></use></svg></i>
                    <span>Overdue invoices</span>
                    <b class="{{ $overdueCount > 0 ? 'down' : 'up' }}">{{ $overdueCount }}</b>
                </li>
                <li>
                    <i class="dd-ico"><svg class="icon" aria-hidden="true"><use href="#icon-calendar"></use></svg></i>
                    <span>Fiscal period</span>
                    <b class="dd-pill">{{ $periodStatus }}</b>
                </li>
            </ul>
        </article>
    </section>

    {{-- Insight banner --}}
    <section class="dd-card dd-banner">
        <div>
            <span class="dd-banner-tag">Financial overview</span>
            <h3>Where your business stands</h3>
            <p>{{ $insight }}</p>
        </div>
        <div class="dd-banner-act">
            <a class="dd-btn" href="{{ route('reports') }}">
                View detailed report
                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
            </a>
            <small>Updated {{ $periodLabel }}</small>
        </div>
    </section>

</div>
@endsection