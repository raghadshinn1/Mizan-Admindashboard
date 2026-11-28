<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in — Mizan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}?v={{ filemtime(public_path('css/brand.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
</head>
<body>
<main class="auth-shell">
    <section class="auth-card">
        <a class="auth-brand" href="{{ route('home') }}"><span>m</span>MIZAN</a>
        <p class="auth-eyebrow">YOUR FINANCIAL WORKSPACE</p>
        <h1>Welcome back</h1>
        <p class="auth-intro">Sign in to continue to your company workspace.</p>

        @if ($errors->any())
            <div class="auth-errors" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="auth-form">
            @csrf
            <label>Email address
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            </label>
            <label>Password
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <label class="auth-remember"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button type="submit">Sign in</button>
        </form>

        @if (! \App\Models\User::query()->exists())
            <p class="auth-foot">First time here? <a href="{{ route('setup') }}">Set up your admin account</a></p>
        @endif
    </section>
</main>
</body>
</html>
