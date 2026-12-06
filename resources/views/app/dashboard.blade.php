@extends('layouts.dash')

@section('title', 'Dashboard')
@section('pageclass', 'bare')
@section('bare', '1')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/dashboard-main.css') }}?v={{ filemtime(public_path('css/dashboard-main.css')) }}">
@endpush

@section('content')
@php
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

        return '<svg class="spark ' . $class . '" viewBox="0 0 200 50" preserveAspectRatio="none" aria-hidden="true">'
             . '<path class="area" d="' . $line . ' L200,50 L0,50Z"/><path class="ln" d="' . $line . '"/></svg>';
    };
    $maxRevenue = max(array_column($months, 1));
    $chartMax = max(20000, ceil($maxRevenue / 20000) * 20000);
    $chartStep = $chartMax / 3;
    $currentMonthName = $today->format('M');
    $periodStatus = $currentPeriod ? ucfirst($currentPeriod->status) : 'Not configured';
    $insight = $overdueCount > 0
        ? "{$overdueCount} sales invoice(s) are overdue, with " . $currency . ' ' . number_format($receivables, 3) . ' in total outstanding receivables.'
        : 'No sales invoices are currently overdue. Receivables: ' . $currency . ' ' . number_format($receivables, 3) . '.';
@endphp

<div class="dd">
    <div class="dtop">
        <div>
            <p class="hi">Welcome, {{ auth()->user()->name }}</p>
            <h1>Here's what's happening with your business today.</h1>
        </div>
        <div class="dctl">
            <span class="sel"><svg class="icon" aria-hidden="true"><use href="#icon-calendar"></use></svg>{{ $periodLabel }}</span>
            <a class="bell" href="{{ route('sales') }}" aria-label="{{ $overdueCount }} overdue invoices">
                <svg class="icon" aria-hidden="true"><use href="#icon-bell"></use></svg>@if ($overdueCount > 0)<b>{{ $overdueCount }}</b>@endif
            </a>
        </div>
    </div>

    <div class="row r4">
        @foreach ($kpis as $k)
            <div class="dc kp">
                <div class="kh"><span>{{ $k[0] }}</span><i class="ic"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $k[2] }}"></use></svg></i></div>
                <h2>{{ $currency }} <span>{{ number_format((float) $k[1], 3) }}</span></h2>
                <p class="{{ $k[4] }}">{{ $k[3] }}</p>
                {!! $spark($k[5], $k[6]) !!}
            </div>
        @endforeach
    </div>

    <div class="row r2">
        {{-- From Uiverse.io by themrsami - https://uiverse.io/themrsami/lovely-yak-39
        MIT License, Copyright (c) themrsami (themrsami) --}}
        <div class="dc analytics-card" aria-labelledby="analyticsTitle">
            <div class="analytics-glow" aria-hidden="true"></div>
            <div class="analytics-content">
                <div class="analytics-head">
                    <div class="analytics-title">
                        <span class="analytics-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8-8 8-4-4-6 6"/>
                            </svg>
                        </span>
                        <div><h3 id="analyticsTitle">Financial analytics</h3><small>{{ $today->year }} to date</small></div>
                    </div>
                    <span class="analytics-live"><i></i>Live</span>
                </div>

                <div class="analytics-metrics">
                    <div class="analytics-metric">
                        <p>Total revenue</p>
                        <strong>{{ $currency }} {{ number_format($revTotal, 3) }}</strong>
                        <span>Posted this year</span>
                    </div>
                    <div class="analytics-metric">
                        <p>Open receivables</p>
                        <strong>{{ $currency }} {{ number_format($receivables, 3) }}</strong>
                        <span>{{ $overdueCount }} overdue invoices</span>
                    </div>
                </div>

                <div class="analytics-chart" role="img" aria-label="Revenue chart for the last seven months">
                    @foreach (array_slice($months, -7) as $index => $month)
                        @php $height = $chartMax > 0 ? max(0, min(100, $month[1] / $chartMax * 100)) : 0; @endphp
                        <div class="analytics-bar" style="--bar-height:{{ $height }}%;--i:{{ $index }}">
                            <span></span>
                        </div>
                    @endforeach
                </div>
                <div class="analytics-months">
                    @foreach (array_slice($months, -7) as $month)<span>{{ $month[0] }}</span>@endforeach
                </div>

                <div class="analytics-footer">
                    <span>Last 7 months
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m7 10 5 5 5-5"/></svg>
                    </span>
                    <a class="analytics-button" href="{{ route('reports') }}">View details
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m9 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </div>

        <div class="dc">
            <div class="ch"><h3>Expense Breakdown</h3><span class="sel">This month</span></div>
            <div class="brk">
                <div class="donut" style="--g:conic-gradient({{ $conic }})">
                    <div class="dm"><b>{{ $currency }} {{ number_format($catTotal, 3) }}</b><small>Posted expenses</small></div>
                </div>
                @if (count($cats))
                    <ul class="lg">
                        @foreach ($cats as $category)
                            <li>
                                <i style="background:{{ $category[2] }}"></i><span>{{ $category[0] }}</span>
                                <b>{{ $currency }} {{ number_format($category[1], 3) }}</b>
                                <em>{{ number_format($category[1] / $catTotal * 100, 1) }}%</em>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mut">No posted expenses this month.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="row r3">
        <div class="dc">
            <div class="ch"><h3>Recent Transactions</h3><a class="va" href="{{ route('payments') }}">View All</a></div>
            <ul class="tx">
                @forelse ($tx as $transaction)
                    <li>
                        <i class="ti"><svg class="icon" aria-hidden="true"><use href="#icon-{{ $transaction[0] }}"></use></svg></i>
                        <div><b>{{ $transaction[1] }}</b><small>{{ $transaction[2] }}</small></div>
                        <div class="ta">
                            <b class="{{ str_starts_with($transaction[3], '+') ? 'up' : 'down' }}">{{ $transaction[3] }}</b>
                            <small class="{{ $txClass[$transaction[4]] }}">{{ $transaction[4] }}</small>
                        </div>
                    </li>
                @empty
                    <li class="mut">No payments have been recorded yet.</li>
                @endforelse
            </ul>
        </div>

        <div class="dc">
            <div class="ch"><h3>Cash Balance Trend</h3><span class="sel">This month</span></div>
            <h2 class="big">{{ $currency }} {{ number_format($cashBalance, 3) }}</h2>
            <p class="mut sm">Posted balance in cash and bank account</p>
            <div class="cf">
                <div class="yax"><span>Balance</span><span>↕</span><span>↕</span><span>Start</span></div>
                <div class="cfp">
                    <svg viewBox="0 0 300 150" preserveAspectRatio="none" aria-hidden="true">
                        <path class="area" d="{{ $flowLine }} L300,150 L0,150Z"/><path class="ln" d="{{ $flowLine }}"/>
                    </svg>
                    <span class="pin" style="top:{{ $lastTop }}%"></span>
                    <span class="bub" style="top:{{ $lastTop }}%">{{ $currency }} {{ number_format($cashBalance, 3) }}</span>
                </div>
            </div>
            <div class="cfx">@foreach ($flowLabels as $label)<span>{{ $label }}</span>@endforeach</div>
        </div>

        <div class="dc">
            <div class="ch"><h3>At a glance</h3><a class="va" href="{{ route('reports') }}">Reports</a></div>
            <div class="goal">
                <i class="ti"><svg class="icon" aria-hidden="true"><use href="#icon-receipt"></use></svg></i>
                <div class="gb"><div class="gt"><span>Open receivables</span><b>{{ $currency }} {{ number_format($receivables, 3) }}</b></div></div>
            </div>
            <div class="goal">
                <i class="ti"><svg class="icon" aria-hidden="true"><use href="#icon-clock"></use></svg></i>
                <div class="gb"><div class="gt"><span>Overdue invoices</span><b>{{ $overdueCount }}</b></div></div>
            </div>
            <div class="goal">
                <i class="ti"><svg class="icon" aria-hidden="true"><use href="#icon-calendar"></use></svg></i>
                <div class="gb"><div class="gt"><span>Current fiscal period</span><b>{{ $periodStatus }}</b></div></div>
            </div>
        </div>
    </div>

    <div class="dc insight">
        <div>
            <h3>Financial Overview</h3>
            <p>{{ $insight }}</p>
        </div>
        <div class="deco" aria-hidden="true"><i style="--b:30%"></i><i style="--b:46%"></i><i style="--b:62%"></i><i style="--b:78%"></i><i style="--b:94%"></i><em>↗</em></div>
        <div class="ins-act">
            <a class="btn" href="{{ route('reports') }}">View Detailed Report</a>
            <small>Updated {{ $periodLabel }}</small>
        </div>
    </div>
</div>
@endsection
