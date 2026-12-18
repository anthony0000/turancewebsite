@extends('admin.layouts.app')

@section('title', 'Sign in | Turance Technologies Admin Workspace')

@push('styles')
    <style>
        @include('admin.auth.partials.styles')
    </style>
@endpush

@section('content')
    @php($studio = config('luxury-quotes.brand.studio_name', 'Turance Technologies'))
    <div class="auth-page" data-auth-page>
        <div class="auth-grid" data-component="auth-layout">
            <section class="auth-visual-panel" aria-label="{{ $studio }} admin workspace">
                <picture class="auth-visual-photo" aria-hidden="true">
                    <source
                        type="image/webp"
                        srcset="{{ asset('/assets/img/auth/workspace-team-800.webp') }} 800w, {{ asset('/assets/img/auth/workspace-team-1440.webp') }} 1440w"
                        sizes="(max-width: 860px) 100vw, 52vw"
                    >
                    <img
                        class="auth-visual-image"
                        src="{{ asset('/assets/img/auth/workspace-team.jpg') }}"
                        alt=""
                        width="1800"
                        height="1013"
                        decoding="async"
                    >
                </picture>
                <span class="auth-visual-overlay" aria-hidden="true"></span>
                <span class="auth-visual-glow" aria-hidden="true"></span>

                <div class="auth-visual-top">
                    <a class="auth-logo" href="{{ route('home') }}" aria-label="{{ $studio }} home">
                        <img src="{{ asset('/assets/img/logo/logo.png') }}" width="694" height="178" alt="">
                        <span aria-hidden="true"><b>TUR<i>A</i>NCE</b><small>TECHNOLOGIES</small></span>
                    </a>
                    <a class="auth-back" href="{{ route('home') }}"><span aria-hidden="true">←</span> Back to website</a>
                </div>

                <div class="auth-visual-copy">
                    <p class="auth-label">Admin workspace</p>
                    <p class="auth-visual-title">Keep the work <span class="auth-gold">moving.</span></p>
                    <p class="auth-visual-lead">Projects, proposals, invoices and the team behind them, in one considered place.</p>
                </div>

                <p class="auth-visual-foot">&copy; {{ now()->year }} {{ $studio }} &middot; Abuja, Nigeria</p>
            </section>

            <section class="auth-card" aria-labelledby="login-title">
                <div class="auth-card__inner">
                    <div class="auth-card-head">
                        <p class="auth-label auth-label--dark">Secure sign in</p>
                        <h1 id="login-title">Welcome back.</h1>
                        <p>Sign in with your workspace account to continue.</p>
                    </div>

                    @if (! $configured)
                        <div class="auth-alert auth-config-alert" role="alert">
                            <strong>Admin access is not configured.</strong>
                            <span>Set the workspace credentials before using this area.</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="auth-alert alert-danger" id="auth-error" role="alert" tabindex="-1">
                            <strong>We couldn’t sign you in.</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.store') }}" class="auth-form" data-auth-form>
                        @csrf

                        <div class="auth-field">
                            <label class="auth-field__label" for="email">Email address</label>
                            <div class="auth-input-shell">
                                <span class="auth-input-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24">
                                        <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                        <path d="m4 7 8 6 8-6"></path>
                                    </svg>
                                </span>
                                <input
                                    class="auth-input"
                                    id="email"
                                    type="email"
                                    name="email"
                                    value="{{ old('email') }}"
                                    placeholder="name@turancetechnologies.com"
                                    autocomplete="username"
                                    inputmode="email"
                                    autocapitalize="none"
                                    spellcheck="false"
                                    aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                    @if ($errors->has('email')) aria-describedby="auth-error" @endif
                                    @if (! $errors->has('email') && ! old('email')) autofocus @endif
                                    required
                                >
                            </div>
                        </div>

                        <div class="auth-field">
                            <div class="auth-field__row">
                                <label class="auth-field__label" for="password">Password</label>
                                <a class="auth-text-link" href="mailto:{{ config('luxury-quotes.brand.contact_email', 'hello@turancetechnologies.com') }}?subject={{ rawurlencode('Admin Workspace password reset') }}">Forgot password?</a>
                            </div>
                            <div class="auth-input-shell">
                                <span class="auth-input-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24">
                                        <rect x="5" y="10" width="14" height="10" rx="2"></rect>
                                        <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                                    </svg>
                                </span>
                                <input
                                    class="auth-input auth-input--password"
                                    id="password"
                                    type="password"
                                    name="password"
                                    autocomplete="current-password"
                                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                    @if ($errors->has('password')) aria-describedby="auth-error" @endif
                                    required
                                >
                                <button class="auth-password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2.5 12s3.2-5 9.5-5 9.5 5 9.5 5-3.2 5-9.5 5-9.5-5-9.5-5Z"></path>
                                        <circle cx="12" cy="12" r="2.5"></circle>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <label class="auth-check" for="remember">
                            <input id="remember" type="checkbox" name="remember" value="1" @checked(old('remember'))>
                            <span>Remember me on this device</span>
                        </label>

                        <button class="auth-button" type="submit" data-auth-submit>
                            <span data-auth-submit-label>Sign in</span>
                            <svg class="auth-button__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M14 7l5 5-5 5"></path></svg>
                            <span class="auth-button__spinner" aria-hidden="true"></span>
                        </button>
                    </form>

                    <p class="auth-support-note">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 3 5 6v5c0 4.5 3 8.4 7 10 4-1.6 7-5.5 7-10V6z"></path>
                            <path d="m9 12 2 2 4-4"></path>
                        </svg>
                        <span>Protected access. Sign-in is limited to 3 attempts per minute.</span>
                    </p>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('[data-auth-form]');
            const submitButton = document.querySelector('[data-auth-submit]');
            const submitLabel = document.querySelector('[data-auth-submit-label]');
            const passwordToggle = document.querySelector('[data-password-toggle]');
            const password = document.getElementById('password');
            const authError = document.getElementById('auth-error');

            passwordToggle?.addEventListener('click', () => {
                if (!password) {
                    return;
                }

                const isVisible = password.type === 'text';
                password.type = isVisible ? 'password' : 'text';
                passwordToggle.setAttribute('aria-pressed', String(!isVisible));
                passwordToggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
            });

            form?.addEventListener('submit', () => {
                if (!form.checkValidity() || !submitButton) {
                    return;
                }

                submitButton.disabled = true;
                submitButton.setAttribute('aria-busy', 'true');
                form.classList.add('is-submitting');

                if (submitLabel) {
                    submitLabel.textContent = 'Signing in…';
                }
            });

            if (authError) {
                window.requestAnimationFrame(() => authError.focus());
            }

            window.addEventListener('pageshow', (event) => {
                if (!event.persisted || !form || !submitButton) {
                    return;
                }

                submitButton.disabled = false;
                submitButton.removeAttribute('aria-busy');
                form.classList.remove('is-submitting');

                if (submitLabel) {
                    submitLabel.textContent = 'Sign in';
                }
            });
        })();
    </script>
@endpush
