<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>First-time setup — Mizan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}?v={{ filemtime(public_path('css/brand.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
</head>
<body>
<main class="auth-shell">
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
                <input name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required>
            </label>
            <label>Company name
                <input name="company_name" value="{{ old('company_name', $company?->name) }}" maxlength="150" required @if ($company) readonly @endif>
            </label>
            <label>Admin email
                <input type="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="190" required>
            </label>
            <label>Password <small>At least 12 characters</small>
                <input type="password" name="password" autocomplete="new-password" minlength="12" required>
            </label>
            <label>Confirm password
                <input type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
            </label>
            <button type="submit">Create admin account</button>
        </form>
    </section>
</main>
</body>
</html>
