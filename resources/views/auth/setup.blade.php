<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>First-time setup — Mizan</title>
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
        <p class="auth-eyebrow">ONE-TIME SETUP</p>
        <h1>Create your admin account</h1>
        <p class="auth-intro">
            This protected setup is available only until the first user is created.
            @if ($company)
                It will be linked to <strong>{{ $company->name }}</strong>.
            @else
                Your company and starter chart of accounts will be created with your account.
            @endif
        </p>

        @if ($errors->any())
            <div class="auth-errors" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('setup.store') }}" class="auth-form">
            @csrf
            <label>Your name
                <span class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm0 1c-2.67 0-5 1.34-5 3v1h10v-1c0-1.66-2.33-3-5-3z"/></svg>
                    <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
                </span>
            </label>
            <label>Company name
                <span class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M2 14V3.5L8 1v13H2zm7 0V6h5v8H9zM4 5h1v1H4V5zm0 2h1v1H4V7zm0 2h1v1H4V9zm6-1h1v1h-1V8zm2 0h1v1h-1V8zm-2 2h1v1h-1v-1zm2 0h1v1h-1v-1z"/></svg>
                    <input name="company_name" value="{{ old('company_name', $company?->name) }}" maxlength="150" required @if ($company) readonly @endif>
                </span>
            </label>
            <label>Admin email
                <span class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M13.106 7.222c0-2.967-2.249-5.032-5.482-5.032-3.35 0-5.646 2.318-5.646 5.702 0 3.493 2.235 5.708 5.762 5.708.862 0 1.689-.123 2.304-.335v-.862c-.43.199-1.354.328-2.29.328-2.926 0-4.813-1.88-4.813-4.798 0-2.844 1.921-4.881 4.594-4.881 2.735 0 4.608 1.688 4.608 4.156 0 1.682-.554 2.769-1.416 2.769-.492 0-.772-.28-.772-.76V5.206H8.923v.834h-.11c-.266-.595-.881-.964-1.6-.964-1.4 0-2.378 1.162-2.378 2.823 0 1.737.957 2.906 2.379 2.906.8 0 1.415-.39 1.709-1.087h.11c.081.67.703 1.148 1.503 1.148 1.572 0 2.57-1.415 2.57-3.643zm-7.177.704c0-1.197.54-1.907 1.456-1.907.93 0 1.524.738 1.524 1.907S8.308 9.84 7.371 9.84c-.895 0-1.442-.725-1.442-1.914z"/></svg>
                    <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="190" required>
                </span>
            </label>
            <label>Password <small>At least 12 characters</small>
                <span class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2zm3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/></svg>
                    <input type="password" name="password" autocomplete="new-password" minlength="12" required>
                </span>
            </label>
            <label>Confirm password
                <span class="auth-input-wrap">
                    <svg class="auth-input-icon" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2zm3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/></svg>
                    <input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
                </span>
            </label>
            <button type="submit">Create admin account</button>
        </form>
    </section>
</main>
</body>
</html>
