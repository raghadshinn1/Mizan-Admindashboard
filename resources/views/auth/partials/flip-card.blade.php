@php
    $adminMode = $isAdminLogin ?? false;
    $startOnRegister = ($showRegister ?? false) && ! $adminMode;
@endphp
<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $startOnRegister ? 'Register your company' : 'Sign in' }} - Mizan</title>
    <link rel="stylesheet" href="{{ asset('css/mizan-flip-auth.css') }}">
</head>
<body>
<main class="auth-stage">
    <div class="ambient ambient-one"></div>
    <div class="ambient ambient-two"></div>

    <div class="page-heading">
        <a class="wordmark" href="{{ route('home') }}" aria-label="Mizan home"><span>m</span>MIZAN</a>
        <p>Your next chapter. Better balanced.</p>
    </div>

    <div class="card-scene">
        <div class="flip-card {{ $startOnRegister ? 'is-flipped' : '' }}" id="auth-card">
            <section class="card-face card-front" id="login-face" aria-labelledby="login-title" @if ($startOnRegister) inert aria-hidden="true" @endif>
                <div class="card-topline">
                    <span class="mini-brand">MIZAN / ACCESS</span>
                    <span class="card-type">{{ $adminMode ? 'OWNER PORTAL' : 'BUSINESS' }}</span>
                </div>

                <div class="chip-row">
                    <div class="chip" aria-hidden="true"></div>
                    <div class="contactless" aria-hidden="true">)))</div>
                </div>

                <div class="face-heading">
                    <span class="eyebrow">YOUR FINANCIAL WORKSPACE</span>
                    <h1 id="login-title" tabindex="-1">{{ $adminMode ? 'Admin sign in' : 'Welcome back.' }}</h1>
                    <p>One workspace. Every number in balance.</p>
                </div>

                @if (! $startOnRegister && $errors->any())
                    <div class="message message-error" role="alert">{{ $errors->first() }}</div>
                @endif

                @if (! $startOnRegister && session('status'))
                    <div class="message" role="status">{{ session('status') }}</div>
                @endif

                <form method="POST" action="{{ $adminMode ? route('admin.login.store') : route('login.store') }}" class="auth-form">
                    @csrf
                    <label class="field">
                        <span>Email address</span>
                        <input type="email" name="email" value="{{ $startOnRegister ? '' : old('email') }}" placeholder="you@company.com" autocomplete="username" required>
                    </label>
                    <label class="field">
                        <span>Password</span>
                        <span class="password-wrap">
                            <input id="login-password" type="password" name="password" placeholder="Enter your password" autocomplete="current-password" required>
                            <button class="password-toggle" type="button" aria-controls="login-password" aria-label="Show password" aria-pressed="false">Show</button>
                        </span>
                    </label>
                    <label class="checkbox-line">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        Keep me signed in
                    </label>
                    <button class="primary-button" type="submit"><span>Sign in</span><span aria-hidden="true">↗</span></button>
                </form>

                @unless ($adminMode)
                    <p class="switch-line">New to Mizan? <button class="text-button" type="button" data-flip="register">Register your company ↻</button></p>
                @endunless

                @if (! ($hasUsers ?? true))
                    <p class="switch-line">First time here? <a href="{{ route('setup') }}">Set up your admin account</a></p>
                @endif

                <div class="card-footer">
                    <div><span>CARDHOLDER</span><strong>YOUR BUSINESS</strong></div>
                    <div class="card-emblem" aria-hidden="true"><i></i><i></i></div>
                </div>
            </section>

            @unless ($adminMode)
                <section class="card-face card-back" id="register-face" aria-labelledby="register-title" @unless ($startOnRegister) inert aria-hidden="true" @endunless>
                    <div class="magnetic-strip" aria-hidden="true"></div>
                    <div class="card-topline">
                        <span class="mini-brand">MIZAN / MEMBERSHIP</span>
                        <span class="card-type">COMPANY APPLICATION</span>
                    </div>

                    <div class="face-heading">
                        <span class="eyebrow">BUILT FOR YOUR BUSINESS</span>
                        <h1 id="register-title" tabindex="-1">Make it official.</h1>
                        <p>Register your company. Access starts after approval.</p>
                    </div>

                    @if ($startOnRegister && session('status'))
                        <div class="message" role="status">{{ session('status') }}</div>
                    @endif

                    @if ($startOnRegister && $errors->any())
                        <div class="message message-error" role="alert">
                            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('company.register.store') }}" class="auth-form">
                        @csrf
                        <div class="form-grid">
                            <label class="field full"><span>Company name</span><input name="company_name" value="{{ old('company_name') }}" placeholder="Your company name" maxlength="150" autocomplete="organization" required></label>
                            <label class="field"><span>Country</span><input name="country" value="{{ old('country') }}" placeholder="Country" maxlength="100" autocomplete="country-name" required></label>
                            <label class="field">
                                <span>Industry</span>
                                <select name="industry" required>
                                    <option value="">Select industry</option>
                                    @foreach (['Trading', 'Services', 'Manufacturing', 'Technology', 'Other'] as $industry)
                                        <option value="{{ $industry }}" @selected(old('industry') === $industry)>{{ $industry }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="field"><span>Your full name</span><input name="contact_name" value="{{ old('contact_name') }}" placeholder="Full name" maxlength="120" autocomplete="name" required></label>
                            <label class="field"><span>Job title</span><input name="job_title" value="{{ old('job_title') }}" placeholder="Owner / Director" maxlength="100" autocomplete="organization-title" required></label>
                            <label class="field"><span>Work email</span><input type="email" name="email" value="{{ $startOnRegister ? old('email') : '' }}" placeholder="you@company.com" maxlength="190" autocomplete="email" required></label>
                            <label class="field"><span>Phone number</span><input type="tel" name="phone" value="{{ old('phone') }}" placeholder="+962 ..." maxlength="40" autocomplete="tel" required></label>
                            <label class="field full"><span>What does your company need? <small>Optional</small></span><textarea name="notes" maxlength="2000" placeholder="Tell us a little about your business...">{{ old('notes') }}</textarea></label>
                        </div>

                        <label class="checkbox-line"><input type="checkbox" name="authorized" value="1" @checked(old('authorized')) required>I am authorized to apply on behalf of this company.</label>
                        <label class="checkbox-line"><input type="checkbox" name="terms" value="1" @checked(old('terms')) required>I agree to the <a href="{{ route('terms') }}">Terms</a> and <a href="{{ route('privacy') }}">Privacy Policy</a>.</label>
                        <button class="primary-button" type="submit"><span>Submit application</span><span aria-hidden="true">↗</span></button>
                        <p class="approval-note">Applications are reviewed by the platform owner.</p>
                    </form>

                    <p class="switch-line">Already approved? <button class="text-button" type="button" data-flip="login">Back to sign in ↻</button></p>
                </section>
            @endunless
        </div>
    </div>

    <p class="page-footer">MIZAN - CLARITY IN EVERY NUMBER.</p>
</main>

<script>
(() => {
    const card = document.getElementById('auth-card');
    const front = document.getElementById('login-face');
    const back = document.getElementById('register-face');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let focusTimer;

    function fitCard() {
        const active = card.classList.contains('is-flipped') && back ? back : front;
        card.style.height = `${active.offsetHeight}px`;
    }

    function flip(toRegister) {
        if (!back) return;
        clearTimeout(focusTimer);
        if (document.activeElement instanceof HTMLElement) document.activeElement.blur();

        card.classList.toggle('is-flipped', toRegister);
        front.inert = toRegister;
        back.inert = !toRegister;
        front.setAttribute('aria-hidden', String(toRegister));
        back.setAttribute('aria-hidden', String(!toRegister));
        fitCard();

        focusTimer = setTimeout(() => {
            const heading = document.getElementById(toRegister ? 'register-title' : 'login-title');
            if (heading) heading.focus({ preventScroll: true });
        }, reducedMotion.matches ? 0 : 720);
    }

    document.querySelectorAll('[data-flip]').forEach(button => {
        button.addEventListener('click', () => flip(button.dataset.flip === 'register'));
    });

    document.querySelectorAll('.password-toggle').forEach(button => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('aria-controls'));
            const showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';
            button.textContent = showing ? 'Hide' : 'Show';
            button.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
            button.setAttribute('aria-pressed', String(showing));
        });
    });

    if ('ResizeObserver' in window) {
        const observer = new ResizeObserver(fitCard);
        observer.observe(front);
        if (back) observer.observe(back);
    }
    window.addEventListener('resize', fitCard);
    window.addEventListener('load', fitCard);
    fitCard();
})();
</script>
</body>
</html>
