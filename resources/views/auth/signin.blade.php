@extends('layouts.base', ['subtitle' => 'Login'])

{{-- the login page always uses its own light design, whatever the saved app theme --}}
@section('lite', '1')

@section('html-attribute')
    data-bs-theme="light"
@endsection

@section('body-attribuet')
    class="ss-login-body"
@endsection

@section('content')
    <style>
        /* always light, even if the user last chose dark mode before signing out.
           Same warm-grey canvas and white cards as the rest of the system — calm, no decoration. */
        html:has(body.ss-login-body), html body.ss-login-body { background-color: #EEEEEB !important; color-scheme: light; }
        .ss-login-body {
            margin: 0; min-height: 100vh; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; -webkit-font-smoothing: antialiased;
            color: #16161A;
            background: radial-gradient(70% 55% at 50% 0%, #F8F8F6 0%, rgba(248, 248, 246, 0) 70%), #EEEEEB;
        }
        .ss-login { min-height: 100vh; min-height: 100svh; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 40px 24px 28px; }

        /* one rounded shell: form on the left, graphite brand panel on the right */
        .ss-shell {
            width: 100%; max-width: 980px; min-height: min(600px, calc(100dvh - 120px)); display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            background: #FFFFFF; border-radius: 22px; overflow: hidden;
            border: 1px solid rgba(28, 26, 22, .07);
            box-shadow: 0 1px 2px rgba(28, 26, 22, .04), 0 30px 60px -36px rgba(28, 26, 22, .30);
            animation: ssRise .4s cubic-bezier(.2,.8,.2,1) both;
        }
        @keyframes ssRise { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }

        .ss-login-card { display: flex; flex-direction: column; justify-content: center; padding: 56px 48px; }
        .ss-form-inner { width: 100%; max-width: 360px; margin: 0 auto; }
        .ss-login-logo { display: block; height: 38px; width: auto; max-width: 180px; margin: 0 0 32px; object-fit: contain; }
        .ss-login-title { font-weight: 600; font-size: 26px; letter-spacing: -.025em; color: #16161A; margin: 0; line-height: 1.25; }
        .ss-login-sub { color: #8B8B93; font-size: 14px; margin: 8px 0 30px; }

        /* brand panel — same graphite as the sidebar; quiet concentric rings, no glow */
        .ss-brand {
            position: relative; overflow: hidden; isolation: isolate; color: #fff; display: flex; flex-direction: column; justify-content: flex-end;
            padding: 44px 44px 40px; margin: 10px; border-radius: 16px;
            background: linear-gradient(160deg, #22232B 0%, #17181F 55%, #111217 100%);
        }
        .ss-brand::before, .ss-brand::after, .ss-ring {
            content: ""; position: absolute; border-radius: 50%; z-index: -1; pointer-events: none;
            border: 1px solid rgba(255, 255, 255, .08);
        }
        .ss-brand::before { width: 520px; height: 520px; right: -200px; top: -170px;
            background: radial-gradient(closest-side, rgba(255, 255, 255, .045), transparent 70%); }
        .ss-brand::after { width: 360px; height: 360px; right: -120px; top: -90px; border-color: rgba(255, 255, 255, .10); }
        .ss-ring.r1 { width: 680px; height: 680px; right: -280px; top: -250px; border-color: rgba(255, 255, 255, .05); }
        .ss-ring.r2 { width: 220px; height: 220px; right: -50px; top: -20px; border-color: rgba(232, 96, 28, .45); }
        .ss-brand-copy h3 { font-size: 28px; line-height: 1.25; font-weight: 600; letter-spacing: -.02em; margin: 0 0 18px; color: #fff; }
        .ss-brand-note { display: inline-flex; align-items: center; gap: 8px; margin: 0; font-size: 12.5px; color: rgba(255, 255, 255, .55); }
        .ss-brand-note .ui-icon { color: rgba(255, 255, 255, .55); flex: none; }

        /* fields: label above the box, like every other form in the system */
        .ss-field { margin-bottom: 18px; }
        .ss-label { display: block; font-size: 13px; font-weight: 500; color: #48484F; margin: 0 0 7px; }
        .ss-label i { color: #D4383D; font-style: normal; margin-left: 2px; }
        .ss-input { color-scheme: light; position: relative; border: 1px solid rgba(28, 26, 22, .14); border-radius: 10px; background: #fff; transition: border-color .15s ease; }
        .ss-input:focus-within { border-color: #8B8B93; }
        /* browser autofill (saved email / password): keep the box white with dark text in every browser */
        html body.ss-login-body .ss-input input { color: #16161A; -webkit-text-fill-color: #16161A; }
        html body.ss-login-body .ss-input input::placeholder { color: #B5B5BB; -webkit-text-fill-color: #B5B5BB; opacity: 1; }
        html body.ss-login-body .ss-input input:-webkit-autofill, html body.ss-login-body .ss-input input:-webkit-autofill:hover, html body.ss-login-body .ss-input input:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #fff inset !important; box-shadow: 0 0 0 1000px #fff inset !important;
            -webkit-text-fill-color: #16161A !important; caret-color: #16161A; transition: background-color 9999s ease-out 0s; }
        html body.ss-login-body .ss-input input:autofill {
            background-color: #fff !important; background-image: none !important; filter: none !important;
            box-shadow: 0 0 0 1000px #fff inset !important; color: #16161A !important; }
        .ss-input > .ui-icon { position: absolute; right: 14px; top: 50%; transform: translateY(-50%); color: #A0A0A7; pointer-events: none; }
        .ss-input input {
            display: block; width: 100%; height: 46px; border: 0; border-radius: 10px; padding: 0 46px 0 14px;
            font-size: 15px; color: #16161A; background: transparent; outline: 0; color-scheme: light;
        }
        .ss-input input::placeholder { color: #B5B5BB; }
        .ss-input.has-error { border-color: #D4383D; }
        .ss-eye { position: absolute; right: 5px; top: 50%; transform: translateY(-50%); width: 36px; height: 36px; border: 0; background: transparent;
            color: #A0A0A7; border-radius: 8px; display: flex; align-items: center; justify-content: center; cursor: pointer; }
        .ss-eye:hover, .ss-eye:focus-visible { color: #48484F; outline: 0; }
        .ss-error { display: flex; align-items: center; gap: 6px; color: #C23B3B; font-size: 12.5px; margin-top: 6px; }

        .ss-alert { display: flex; gap: 10px; align-items: flex-start; background: #FDF3F3; border: 1px solid rgba(212,56,61,.22); color: #B23030; border-radius: 10px; padding: 11px 13px; font-size: 13.5px; line-height: 1.4; margin-bottom: 20px; }
        .ss-alert .ui-icon { flex: none; margin-top: 1px; }

        .ss-row { display: flex; align-items: center; justify-content: space-between; margin: -2px 0 22px; }
        .ss-check { display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; color: #48484F; cursor: pointer; user-select: none; }
        .ss-check input { width: 16px; height: 16px; margin: 0; accent-color: #16161A; cursor: pointer; }

        .ss-btn { width: 100%; height: 46px; border: 0; border-radius: 10px; color: #fff; font-size: 15px; font-weight: 600; letter-spacing: -.005em;
            background: #E8601C; box-shadow: 0 1px 2px rgba(150, 50, 0, .18);
            display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; transition: background-color .15s ease, opacity .12s ease; }
        .ss-btn:hover { background: #D4540F; }
        .ss-btn:focus-visible { outline: 2px solid #16161A; outline-offset: 2px; }
        .ss-btn:disabled { opacity: .8; cursor: progress; }
        .ss-spin { width: 18px; height: 18px; border: 2.5px solid rgba(255,255,255,.4); border-top-color: #fff; border-radius: 50%; animation: ssSpin .8s linear infinite; display: none; }
        .ss-btn.loading .ss-spin { display: inline-block; }
        @keyframes ssSpin { to { transform: rotate(360deg); } }
        .ss-help { text-align: center; font-size: 13px; color: #8B8B93; margin: 20px 0 0; }
        .ss-help strong { color: #48484F; font-weight: 600; }
        .ss-foot { margin-top: 24px; font-size: 12.5px; color: #8B8B93; display: flex; flex-wrap: wrap; justify-content: center; gap: 4px 10px; align-items: center; }
        .ss-foot span + span::before { content: "·"; margin-right: 10px; opacity: .7; }

        /* laptops: a little tighter */
        @media (max-width: 1100px) {
            .ss-shell { max-width: 900px; }
            .ss-login-card { padding: 48px 40px; }
            .ss-brand { padding: 36px 34px 32px; }
            .ss-brand-copy h3 { font-size: 23px; }
        }
        /* tablets / phones: the brand panel steps aside, the form becomes the single centred card */
        @media (max-width: 860px) {
            /* vertically centred on every phone; on a screen too short for it (or with the keyboard open)
               the auto margins collapse and it simply starts at the top and scrolls — never cut off */
            .ss-login { justify-content: flex-start; }
            .ss-shell { margin-top: auto; }
            .ss-foot { margin-bottom: auto; }
            .ss-shell { grid-template-columns: 1fr; max-width: 420px; min-height: 0; border-radius: 18px; }
            .ss-brand { display: none; }
            .ss-login-card { padding: 36px 32px 30px; }
            .ss-login-logo { margin: 0 auto 24px; }
            .ss-login-title, .ss-login-sub { text-align: center; }
            .ss-login-sub { margin-bottom: 26px; }
        }
        @media (max-width: 520px) {
            .ss-login { padding: 24px 16px calc(20px + env(safe-area-inset-bottom)); }
            .ss-shell { border-radius: 16px; }
            .ss-login-card { padding: 28px 20px 24px; }
            .ss-login-logo { height: 34px; margin-bottom: 20px; }
            .ss-login-title { font-size: 21px; }
            .ss-login-sub { margin-bottom: 24px; }
        }
        /* short screens (laptops at 125–150% scaling, small browser windows): compact so it all fits */
        @media (min-width: 861px) and (max-height: 780px) {
            .ss-login { padding: 20px 24px 16px; }
            .ss-shell { border-radius: 18px; }
            .ss-login-card { padding: 32px 44px; }
            .ss-brand { margin: 8px; padding: 32px 34px 30px; border-radius: 13px; }
            .ss-brand-copy h3 { font-size: 23px; margin-bottom: 14px; }
            .ss-login-logo { height: 32px; margin-bottom: 22px; }
            .ss-login-title { font-size: 22px; }
            .ss-login-sub { font-size: 13.5px; margin: 6px 0 20px; }
            .ss-field { margin-bottom: 14px; }
            .ss-label { margin-bottom: 6px; }
            .ss-input input, .ss-btn { height: 42px; }
            .ss-row { margin-bottom: 18px; }
            .ss-help { margin-top: 14px; }
            .ss-foot { margin-top: 14px; }
        }
        @media (max-height: 560px) { .ss-login { justify-content: flex-start; } }
        /* small phones (iPhone SE size): a little tighter so the whole card fits without scrolling */
        @media (max-width: 520px) and (max-height: 640px) {
            .ss-login { padding-top: 14px; padding-bottom: calc(12px + env(safe-area-inset-bottom)); }
            .ss-login-card { padding: 22px 18px 18px; }
            .ss-login-logo { height: 30px; margin-bottom: 14px; }
            .ss-login-title { font-size: 20px; }
            .ss-login-sub { margin: 4px 0 18px; }
            .ss-field { margin-bottom: 14px; }
            .ss-input input, .ss-btn { height: 44px; }
            .ss-row { margin-bottom: 16px; }
            .ss-help { margin-top: 14px; }
            .ss-foot { margin-top: 14px; }
        }
        @media (prefers-reduced-motion: reduce) { .ss-shell { animation: none; } }
    </style>

    <div class="ss-login">
      <div class="ss-shell">
        {{-- Sign-in form --}}
        <main class="ss-login-card">
          <div class="ss-form-inner">
                <img src="{{ asset('images/switch-logo-dark.png') }}" alt="Switch Smarter" class="ss-login-logo">

                <h2 class="ss-login-title">Welcome to SWITCH</h2>
                <p class="ss-login-sub">Sign in to your maintenance workspace</p>

                @if ($errors->any())
                    <div class="ss-alert" role="alert">
                        <x-ui-icon name="alert" size="18" stroke="2" />
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" id="loginForm" novalidate>
                    @csrf

                    <div class="ss-field">
                        <label class="ss-label" for="email">Email address<i>*</i></label>
                        <div class="ss-input {{ $errors->has('email') ? 'has-error' : '' }}">
                            <x-ui-icon name="mail" size="18" />
                            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="you@company.com"
                                autocomplete="username" inputmode="email" required autofocus>
                        </div>
                    </div>

                    <div class="ss-field">
                        <label class="ss-label" for="password">Password<i>*</i></label>
                        <div class="ss-input {{ $errors->has('password') ? 'has-error' : '' }}">
                            <input type="password" id="password" name="password" placeholder="Enter your password"
                                autocomplete="current-password" required>
                            <button type="button" class="ss-eye" id="togglePassword" aria-label="Show password">
                                <x-ui-icon name="eye" size="18" class="eye-open" />
                                <x-ui-icon name="eye-off" size="18" class="eye-closed d-none" />
                            </button>
                        </div>
                        @error('password')
                            <div class="ss-error">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="ss-row">
                        <label class="ss-check">
                            <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                            Remember me
                        </label>
                    </div>

                    <button type="submit" class="ss-btn" id="loginBtn">
                        <span class="ss-spin"></span>
                        <span class="label">Sign in</span>
                    </button>
                </form>
                <p class="ss-help">Having trouble? <strong>Contact your administrator</strong></p>
          </div>
        </main>

        {{-- Brand panel (hidden on tablets / phones) --}}
        <aside class="ss-brand" aria-hidden="true">
            <span class="ss-ring r1"></span><span class="ss-ring r2"></span>
            <div class="ss-brand-copy">
                <h3>Smarter Maintenance,<br>Better Operations.</h3>
                <p class="ss-brand-note">
                    <x-ui-icon name="lock" size="14" stroke="2" />
                    Authorised users only. Access is monitored.
                </p>
            </div>
        </aside>
      </div>
        <footer class="ss-foot"><span>&copy; {{ date('Y') }} SWITCH CMMS</span></footer>
    </div>

    <script>
        // show / hide password
        document.getElementById('togglePassword').addEventListener('click', function() {
            const input = document.getElementById('password');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            this.querySelector('.eye-open').classList.toggle('d-none', show);
            this.querySelector('.eye-closed').classList.toggle('d-none', !show);
            this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        });

        // prevent double submits and show progress
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                this.reportValidity();
                return;
            }
            const btn = document.getElementById('loginBtn');
            btn.disabled = true;
            btn.classList.add('loading');
            btn.querySelector('.label').textContent = 'Signing in…';
        });
    </script>
@endsection
