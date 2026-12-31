@use('App\Support\Locales')
@extends('layouts.master')

@section('minimal_page', 'true')

@push('styles')
    <link rel="stylesheet" href="{{ asset('/assets/css/home-reference.css') }}?v=2.7">
    <link rel="stylesheet" href="{{ asset('/assets/css/home-sections.css') }}?v=2.4">
    <link rel="stylesheet" href="{{ asset('/assets/css/legal-reference.css') }}?v=1.3">
    <link rel="stylesheet" href="{{ asset('/assets/css/editorial-public.css') }}?v=2.1">
@endpush

@section('content')
    @php($warning = $legal['warning'] ?? null)

    <a class="tt-skip-link" href="#main-content">{{ __('Skip to main content') }}</a>

    <main class="tt-reference-home tt-legal-page" id="main-content">
        <x-home.header />

        <section class="tt-legal-hero" aria-labelledby="legal-title">
            <div class="tt-legal-hero__geometry" aria-hidden="true"><i></i><i></i><i></i><span>TT / {{ $legal['type'] }}</span></div>
            <div class="tt-section__inner tt-legal-hero__inner">
                <div class="tt-legal-hero__topline">
                    <nav class="tt-legal-breadcrumb" aria-label="{{ __('Breadcrumb') }}">
                        <a href="{{ Locales::route('home') }}">{{ __('Home') }}</a><span>/</span><span>{{ __('Legal') }}</span><span>/</span><span aria-current="page">{{ $legal['type'] }}</span>
                    </nav>
                    <span class="tt-legal-hero__document-label">{{ __('Turance policy document') }}</span>
                </div>

                <div class="tt-legal-hero__layout">
                    <div class="tt-legal-hero__copy">
                        <p class="tt-legal-kicker">{{ $legal['eyebrow'] }}</p>
                        <h1 id="legal-title">{{ $legal['title'] }}</h1>
                        <p class="tt-legal-hero__intro">{{ $legal['intro'] }}</p>
                    </div>

                    <aside class="tt-legal-hero__summary" aria-label="{{ __('Document information') }}">
                        <div class="tt-legal-hero__status">
                            <span>{{ __('Document status') }}</span>
                            <strong><i aria-hidden="true"></i>{{ __('Current') }}</strong>
                        </div>
                        <dl>
                            <div>
                                <dt>{{ __('Last updated') }}</dt>
                                <dd>{{ Locales::date($legal['updated']) }}</dd>
                            </div>
                            <div>
                                <dt>{{ __('Policy sections') }}</dt>
                                <dd>{{ str_pad(count($legal['sections']), 2, '0', STR_PAD_LEFT) }}</dd>
                            </div>
                        </dl>
                        <a href="#legal-section-1">{{ $legal['read_label'] }}
                            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 3v14M5 12l5 5 5-5" /></svg>
                        </a>
                    </aside>
                </div>
            </div>
        </section>

        @if ($warning)
            <section class="tt-legal-warning" aria-labelledby="legal-warning-title">
                <div class="tt-section__inner tt-legal-warning__inner">
                    <span class="tt-legal-warning__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5.1-3.4 8.6-8 10-4.6-1.4-8-4.9-8-10V6l8-3Z"/><path d="M9.5 12.2 11.2 14l3.6-4"/></svg>
                    </span>
                    <div>
                        <span class="tt-legal-warning__eyebrow">{{ $warning['eyebrow'] }}</span>
                        <h2 id="legal-warning-title">{{ $warning['title'] }}</h2>
                        <p>{{ $warning['body'] }}</p>
                    </div>
                    <a href="#{{ $warning['target'] }}">{{ $warning['link_label'] }}
                        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5" /></svg>
                    </a>
                </div>
            </section>
        @endif

        <section class="tt-legal-content tt-section" aria-label="{{ $legal['type'] }}">
            <div class="tt-section__inner tt-legal-content__inner">
                <aside class="tt-legal-index">
                    <span>{{ __('On this page') }}</span>
                    <ol>
                        @foreach ($legal['sections'] as $section)
                            @php($sectionId = $section['id'] ?? 'legal-section-'.$loop->iteration)
                            <li><a href="#{{ $sectionId }}">{{ $section['title'] }}</a></li>
                        @endforeach
                    </ol>
                </aside>
                <article class="tt-legal-article">
                    @unless (Locales::isDefault())
                        <p class="tt-legal-note tt-legal-note--translation">{{ Locales::link('This translation is provided for convenience. If it differs from the [English version], the English version applies.', Locales::alternates()['en']) }}</p>
                    @endunless
                    @foreach ($legal['sections'] as $section)
                        @php($sectionId = $section['id'] ?? 'legal-section-'.$loop->iteration)
                        <section id="{{ $sectionId }}" class="tt-legal-section" aria-labelledby="legal-section-title-{{ $loop->iteration }}">
                            <span class="tt-legal-section__number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div>
                                <h2 id="legal-section-title-{{ $loop->iteration }}">{{ $section['title'] }}</h2>
                                <p>{{ $section['body'] }}</p>
                            </div>
                        </section>
                    @endforeach
                    <p class="tt-legal-note">{{ __('This page is general website information, not a substitute for advice about your particular circumstances.') }}</p>
                </article>
            </div>
        </section>

        <section class="tt-legal-cta" aria-labelledby="legal-cta-title">
            <div class="tt-section__inner tt-legal-cta__inner">
                <div>
                    <span class="tt-section-heading__eyebrow"><i aria-hidden="true"></i>{{ __('Questions?') }}</span>
                    <h2 id="legal-cta-title">{{ __('Need to talk something through?') }}</h2>
                </div>
                <a class="tt-primary-button" href="{{ Locales::route('contact.show') }}">{{ __('Contact our team') }} <i aria-hidden="true"><svg viewBox="0 0 20 20"><path d="M4 10h12M11 5l5 5-5 5" /></svg></i></a>
            </div>
        </section>

        <x-home.footer />
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('/assets/js/home-reference.js') }}?v=2.7" defer></script>
@endpush
