@use('App\Support\Locales')
@extends('layouts.master')

@section('minimal_page', 'true')

@section('body_class', 'tn-page')
@section('theme_color', '#07070a')

@push('styles')
    <x-obsidian.head />
    <link rel="stylesheet" href="{{ asset('/assets/css/obsidian-pages.css') }}?v=1.2">
@endpush

@section('content')
    @php($topics = config('contact.topics', []))
    @php($anniversaryPromo = app(\App\Support\AnniversaryPromotion::class)->current())
    @php($turnstileRequired = (bool) config('contact.turnstile.enabled'))

    <a class="tn-skip ed-skip" href="#main-content">{{ __('Skip to content') }}</a>
    <div class="tn-home" id="top" data-site>
    <x-obsidian.header />

    <main id="main-content" tabindex="-1">
        <section class="tn-hero tn-hero--page tn-hero--contact" id="contact" aria-labelledby="contact-page-title">
            <canvas class="tn-hero__silk" data-silk aria-hidden="true"></canvas>
            <div class="tn-hero__vignette" aria-hidden="true"></div>
            <div class="tn-wrap tn-hero__content" data-hero-content>
                <nav class="tn-breadcrumb" aria-label="{{ __('Breadcrumb') }}"><a href="{{ Locales::route('home') }}">{{ __('Home') }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ __('Contact') }}</span></nav>
                <h1 id="contact-page-title" data-reveal>{{ Locales::rich('Get a clear [project estimate.]') }}</h1>
                <div class="tn-hero__row">
                    <p>{{ __('Tell us what you need to build or improve. We will review the opportunity and recommend a practical scope, timeline and next step.') }}</p>
                </div>
            </div>
            <dl class="tn-wrap tn-hero__meta">
                <div><dt>{{ __('Email') }}</dt><dd><a href="mailto:{{ config('seo.email') }}">{{ config('seo.email') }}</a></dd></div>
                <div><dt>WhatsApp</dt><dd><a href="{{ config('seo.whatsapp_url') }}" target="_blank" rel="noopener noreferrer">{{ preg_replace('/^(\+234)(\d{3})(\d{3})(\d{4})$/', '$1 $2 $3 $4', config('seo.phone')) }}</a></dd></div>
                <div><dt>{{ __('Head office') }}</dt><dd>{{ config('seo.address.city') }}, {{ config('seo.address.region') }}, {{ __('Nigeria') }}</dd></div>
            </dl>
        </section>

        <section class="tn-enquiry" id="contact-form" aria-label="{{ __('Project enquiry') }}">
            <div class="tn-wrap">
                    @if ($promoClaimed)
                        <div class="tn-enquiry__promo" role="status">
                            <strong>{{ __(':percent% anniversary discount applied.', ['percent' => $anniversaryPromo['discount_percent']]) }}</strong>
                            <span>{{ __('We will include the :years-year offer in your estimate.', ['years' => $anniversaryPromo['years']]) }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="tn-alert tn-alert--error" role="alert" tabindex="-1" data-form-alert>
                            <strong>{{ __('Please review the highlighted details.') }}</strong>
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('contact_success'))
                        <div class="tn-alert tn-alert--success" role="status" tabindex="-1" data-form-alert>
                            <span class="tn-alert__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" focusable="false"><path d="m6.5 12.5 3.5 3.5 7.5-8" /></svg>
                            </span>
                            <div>
                                <strong>{{ __('Thank you for reaching out.') }}</strong>
                                <p>{{ session('contact_success') }}</p>
                            </div>
                        </div>
                    @endif

                    <form class="tn-form" id="project-enquiry-form" action="{{ Locales::route('contact.store') }}" method="post"
                        data-turnstile-required="{{ $turnstileRequired ? 'true' : 'false' }}"
                        @if ($formSessionId ?? null) data-track-url="{{ Locales::route('contact.track') }}" @endif>
                        @csrf
                        <input type="hidden" name="contact_context" value="{{ $contactContext }}">
                        @if ($formSessionId ?? null)<input type="hidden" name="form_session" value="{{ $formSessionId }}">@endif
                        <div class="tn-form__trap" aria-hidden="true">
                            <label for="company-fax">{{ __('Leave this field empty') }}</label>
                            <input type="text" id="company-fax" name="company_fax" value=""
                                tabindex="-1" autocomplete="off">
                        </div>

                        <div class="tn-form__group" role="group" aria-labelledby="form-about">
                            <div class="tn-form__lead"><h2 id="form-about">{{ __('About you') }}</h2></div>
                            <div class="tn-form__fields">
                        <div class="tn-form__row">
                            <div class="tn-field {{ $errors->has('name') ? 'has-error' : '' }}">
                                <label for="name">{{ __('Full name') }}</label>
                                <input type="text" id="name" name="name" value="{{ old('name') }}"
                                    placeholder="{{ __('Your full name') }}" required autocomplete="name"
                                    @error('name') aria-invalid="true" @enderror aria-describedby="{{ $errors->has('name') ? 'name-error' : '' }}">
                                @error('name')<small id="name-error">{{ $message }}</small>@enderror
                            </div>

                            <div class="tn-field {{ $errors->has('email') ? 'has-error' : '' }}">
                                <label for="email">{{ __('Email address') }}</label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}"
                                    placeholder="{{ __('you@company.com') }}" required autocomplete="email"
                                    @error('email') aria-invalid="true" @enderror aria-describedby="{{ $errors->has('email') ? 'email-error' : '' }}">
                                @error('email')<small id="email-error">{{ $message }}</small>@enderror
                            </div>
                        </div>

                            </div>
                        </div>

                        <div class="tn-form__group" role="group" aria-labelledby="form-project">
                            <div class="tn-form__lead"><h2 id="form-project">{{ __('Your project') }}</h2></div>
                            <div class="tn-form__fields">
                        <div class="tn-field {{ $errors->has('topic') ? 'has-error' : '' }}">
                            <p class="tn-field__label" id="topic-label">{{ __('What would you like to discuss?') }}</p>
                            <div class="tn-choices" id="topic" role="radiogroup" aria-labelledby="topic-label"
                                @error('topic') aria-invalid="true" aria-describedby="topic-error" @enderror>
                                @foreach ($topics as $topic)
                                    <label><input type="radio" name="topic" value="{{ $topic }}" required @checked(old('topic', $selectedTopic) === $topic)><span>{{ __($topic) }}</span></label>
                                @endforeach
                            </div>
                            @error('topic')<small id="topic-error">{{ $message }}</small>@enderror
                        </div>

                        @if (! empty($anniversaryPromo['is_active']))
                            <div class="tn-field {{ $errors->has('promo_code') ? 'has-error' : '' }}">
                                <label for="promo_code">{{ __('Anniversary promo code') }} <span>{{ __('(optional)') }}</span></label>
                                <input type="text" id="promo_code" name="promo_code"
                                    value="{{ old('promo_code', request()->query('promo')) }}"
                                    placeholder="{{ $anniversaryPromo['code'] }}" maxlength="80"
                                    autocomplete="off"
                                    @error('promo_code') aria-invalid="true" @enderror aria-describedby="promo-code-guidance {{ $errors->has('promo_code') ? 'promo-code-error' : '' }}">
                                <span class="tn-field__guidance" id="promo-code-guidance">{{ __('Enter :code to request the :percent% anniversary discount.', ['code' => $anniversaryPromo['code'], 'percent' => $anniversaryPromo['discount_percent']]) }}</span>
                                @error('promo_code')<small id="promo-code-error">{{ $message }}</small>@enderror
                            </div>
                        @endif

                            </div>
                        </div>

                        <div class="tn-form__group" role="group" aria-labelledby="form-challenge">
                            <div class="tn-form__lead"><h2 id="form-challenge">{{ __('Your challenge') }}</h2><p>{{ __('Short answers are fine. They help us recommend the right scope.') }}</p></div>
                            <div class="tn-form__fields">
                        <div class="tn-field {{ $errors->has('biggest_challenge') ? 'has-error' : '' }}">
                            <label for="biggest_challenge">{{ __('What is the single biggest challenge in your business right now?') }}</label>
                            <textarea name="biggest_challenge" rows="2" id="biggest_challenge"
                                placeholder="{{ __('Tell us about the main problem you want to solve') }}" required maxlength="5000"
                                @error('biggest_challenge') aria-invalid="true" @enderror aria-describedby="{{ $errors->has('biggest_challenge') ? 'biggest-challenge-error' : '' }}">{{ old('biggest_challenge') }}</textarea>
                            @error('biggest_challenge')<small id="biggest-challenge-error">{{ $message }}</small>@enderror
                        </div>

                        <div class="tn-field {{ $errors->has('problem_duration') ? 'has-error' : '' }}">
                            <label for="problem_duration">{{ __('How long has the problem existed?') }}</label>
                            <input type="text" id="problem_duration" name="problem_duration"
                                value="{{ old('problem_duration') }}" placeholder="{{ __('For example, six months') }}" required maxlength="255"
                                @error('problem_duration') aria-invalid="true" @enderror aria-describedby="{{ $errors->has('problem_duration') ? 'problem-duration-error' : '' }}">
                            @error('problem_duration')<small id="problem-duration-error">{{ $message }}</small>@enderror
                        </div>

                        <div class="tn-field {{ $errors->has('previous_attempts') ? 'has-error' : '' }}">
                            <label for="previous_attempts">{{ __('What have you already tried that did not work?') }}</label>
                            <textarea name="previous_attempts" rows="2" id="previous_attempts"
                                placeholder="{{ __('If you have not tried anything yet, you can say so') }}" required maxlength="5000"
                                @error('previous_attempts') aria-invalid="true" @enderror aria-describedby="{{ $errors->has('previous_attempts') ? 'previous-attempts-error' : '' }}">{{ old('previous_attempts') }}</textarea>
                            @error('previous_attempts')<small id="previous-attempts-error">{{ $message }}</small>@enderror
                        </div>

                        <div class="tn-field {{ $errors->has('message') ? 'has-error' : '' }}">
                            <label for="message">{{ __('Additional project context') }} <span>{{ __('(optional)') }}</span></label>
                            <textarea name="message" rows="2" id="message" maxlength="5000"
                                placeholder="{{ __('Anything else we should know about your project?') }}"
                                @error('message') aria-invalid="true" @enderror aria-describedby="{{ $errors->has('message') ? 'message-error' : '' }}">{{ old('message') }}</textarea>
                            @error('message')<small id="message-error">{{ $message }}</small>@enderror
                        </div>

                            </div>
                        </div>

                        <div class="tn-form__group tn-form__group--submit">
                            <p class="tn-form__privacy">{{ __('By sending this form, you agree that we may use your details to respond to this enquiry.') }}</p>
                            <div class="tn-form__fields">
                        @if (config('contact.turnstile.enabled') && filled(config('contact.turnstile.site_key')))
                            <div class="tn-form__turnstile">
                                <div class="cf-turnstile" data-sitekey="{{ config('contact.turnstile.site_key') }}"
                                    data-theme="dark" data-response-field-name="cf-turnstile-response"
                                    data-callback="contactTurnstileSuccess"
                                    data-expired-callback="contactTurnstileExpired"
                                    data-error-callback="contactTurnstileError"
                                    data-timeout-callback="contactTurnstileExpired"></div>
                                @error('cf-turnstile-response')<small>{{ $message }}</small>@enderror
                            </div>
                        @endif

                            <button class="tn-button" type="submit" data-sending-label="{{ __('Sending enquiry') }}"
                                {{ $turnstileRequired ? 'disabled' : '' }}
                                aria-disabled="{{ $turnstileRequired ? 'true' : 'false' }}">
                                <span>{{ __('Request project estimate') }}</span>
                                <i aria-hidden="true">↗</i>
                            </button>
                            </div>
                        </div>
                    </form>
            </div>
        </section>

        <x-obsidian.steps id="contact-next-title" :label="__('What happens next')" :title="__('A straightforward first step.')"
            :copy="__('No lengthy sales process. We begin by understanding the context and deciding whether there is a strong fit.')"
            :steps="[
                ['name' => __('We review the brief'), 'copy' => __('Your goals, current position and the problem worth solving.')],
                ['name' => __('We arrange a conversation'), 'copy' => __('A focused discussion around scope, priorities and useful next steps.')],
                ['name' => __('We shape the engagement'), 'copy' => __('A clear recommendation covering approach, timing and commercial scope.')],
            ]" />

        <section class="tn-location" aria-labelledby="location-title">
            <div class="tn-wrap tn-location__grid">
                <div>
                    <p class="tn-label" data-reveal>{{ __('Abuja head office') }}</p>
                    <h2 id="location-title" data-reveal>{{ Locales::rich('Based in Nigeria. [Working without borders.]') }}</h2>
                    <address data-reveal>
                        {{ config('seo.address.street') }}<br>
                        {{ config('seo.address.city') }}, {{ config('seo.address.region') }}
                    </address>
                    <a class="tn-link" href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode(config('seo.address.street').', '.config('seo.address.city')) }}"
                        target="_blank" rel="noopener noreferrer" data-reveal>{{ __('Open in Google Maps') }} <span aria-hidden="true">↗</span></a>
                </div>
                <div class="tn-location__map" data-reveal>
                    <iframe title="{{ __('Turance Technologies location in Abuja') }}"
                        src="https://www.google.com/maps?q=No%203%20Ademola%20Adetokunbo%20crescent%2C%20Abuja&amp;output=embed"
                        width="800" height="560" loading="lazy" allowfullscreen
                        referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>
        </section>

        <div class="tn-contact__giant" aria-hidden="true">TURANCE</div>
        <x-home.footer :embedded="true" />
    </main>
    </div>
@endsection

@push('scripts')
    @if (config('contact.turnstile.enabled') && filled(config('contact.turnstile.site_key')))
        <script>
            window.contactTurnstileState = function (token) {
                const form = document.getElementById('project-enquiry-form');

                if (!form) {
                    return;
                }

                form.dataset.turnstileVerified = token ? 'true' : 'false';
                form.dataset.turnstileToken = token || '';
                form.dispatchEvent(new CustomEvent('contact-turnstile-state'));
            };

            window.contactTurnstileSuccess = function (token) {
                window.contactTurnstileState(token);
            };

            window.contactTurnstileExpired = function () {
                window.contactTurnstileState('');
            };

            window.contactTurnstileError = function () {
                window.contactTurnstileState('');
                return true;
            };
        </script>
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <script src="{{ asset('/assets/js/obsidian.js') }}?v=1.3" defer></script>
    <script src="{{ asset('/assets/js/contact-reference.js') }}?v=1.3.1" defer></script>
    @if ($formSessionId ?? null)
        <script src="{{ asset('/assets/js/contact-tracking.js') }}?v=1.0" defer></script>
    @endif
@endpush
