<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — Mizan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}?v={{ filemtime(public_path('css/brand.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
</head>
<body>
<main class="auth-shell">
    @if (is_file(public_path('videos/mizan-hero.mp4')))
        <video class="auth-video" autoplay muted loop playsinline preload="metadata" aria-hidden="true">
            <source src="{{ asset('videos/mizan-hero.mp4') }}" type="video/mp4">
        </video>
    @endif
    <div class="auth-overlay" aria-hidden="true"></div>
    <section class="auth-card">
        <a class="auth-brand" href="{{ route('home') }}"><span>m</span>MIZAN</a>
        <p class="auth-eyebrow">{{ ($isAdminLogin ?? false) ? 'ADMIN CONTROL CENTER' : 'YOUR FINANCIAL WORKSPACE' }}</p>
        <h1>{{ ($isAdminLogin ?? false) ? 'Admin sign in' : 'Welcome back' }}</h1>
        <p class="auth-intro">{{ ($isAdminLogin ?? false) ? 'This portal is for active company administrators and platform owners.' : 'Sign in to continue to your company workspace.' }}</p>

        @if ($errors->any())
            <div class="auth-errors" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ ($isAdminLogin ?? false) ? route('admin.login.store') : route('login.store') }}" class="auth-form">
            @csrf
            <label>Email address
                <span class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M13.106 7.222c0-2.967-2.249-5.032-5.482-5.032-3.35 0-5.646 2.318-5.646 5.702 0 3.493 2.235 5.708 5.762 5.708.862 0 1.689-.123 2.304-.335v-.862c-.43.199-1.354.328-2.29.328-2.926 0-4.813-1.88-4.813-4.798 0-2.844 1.921-4.881 4.594-4.881 2.735 0 4.608 1.688 4.608 4.156 0 1.682-.554 2.769-1.416 2.769-.492 0-.772-.28-.772-.76V5.206H8.923v.834h-.11c-.266-.595-.881-.964-1.6-.964-1.4 0-2.378 1.162-2.378 2.823 0 1.737.957 2.906 2.379 2.906.8 0 1.415-.39 1.709-1.087h.11c.081.67.703 1.148 1.503 1.148 1.572 0 2.57-1.415 2.57-3.643zm-7.177.704c0-1.197.54-1.907 1.456-1.907.93 0 1.524.738 1.524 1.907S8.308 9.84 7.371 9.84c-.895 0-1.442-.725-1.442-1.914z"/></svg>
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
                </span>
            </label>
            <label>Password
                <span class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2zm3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/></svg>
                    <input type="password" name="password" autocomplete="current-password" required>
                </span>
            </label>
            <label class="auth-remember"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button type="submit">Sign in</button>
        </form>

        @if (! ($hasUsers ?? false))
            <p class="auth-foot">First time here? <a href="{{ route('setup') }}">Set up your admin account</a></p>
        @endif
    </section>
</main>
</body>
</html>
