<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') — Mizan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}?v={{ filemtime(public_path('css/brand.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}">
    @stack('head')
</head>
<body>
@include('partials.icon-sprite')
<div class="shell">
    @include('partials.sidebar')
    <div class="main @yield('theme')">
        <header class="top">
            <button class="burger" id="burger" aria-label="Open menu" aria-controls="sidebar" aria-expanded="false"><svg class="icon" aria-hidden="true"><use href="#icon-menu"></use></svg></button>
            <input class="search" type="search" placeholder="Search invoices, customers, entries…" aria-label="Search">
            <div class="who">
                <button type="button" class="theme-toggle" id="themeToggle" aria-label="Switch color theme" title="Switch color theme"><span class="theme-icon" aria-hidden="true">◐</span></button>
                <div class="av">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                <div><b>{{ auth()->user()->name }}</b><small><a href="{{ route('profile') }}" style="color:inherit;text-decoration:underline;text-underline-offset:3px">My profile</a> · {{ auth()->user()->role === 'viewer' ? 'Financial Auditor' : ucfirst(auth()->user()->role) }}</small></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-btn" type="submit">Sign out</button>
                </form>
            </div>
        </header>
        <main class="page @yield('pageclass')">
            @hasSection('bare')
            @else
                <div class="ph">
                    <div><h1>@yield('title')</h1><p>@yield('sub')</p></div>
                    @yield('action')
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<div class="scrim" id="scrim"></div>
<script src="{{ asset('js/dashboard.js') }}?v={{ filemtime(public_path('js/dashboard.js')) }}" defer></script>
@stack('scripts')
</body>
</html>