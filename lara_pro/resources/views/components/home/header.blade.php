@use('App\Support\Locales')
@php($homeAnchor = fn (string $anchor) => Locales::routeIs('home') ? '#'.$anchor : Locales::route('home').'#'.$anchor)

<header class="tt-header" aria-label="{{ __('Primary header') }}">
    <a class="tt-header__brand" href="{{ Locales::route('home') }}" aria-label="{{ __('Turance Technologies home') }}">
        <img src="{{ asset('/assets/img/logo/logo.png') }}" width="694" height="178"
            alt="">
    </a>

    <nav class="tt-header__nav" aria-label="{{ __('Primary navigation') }}">
        <a href="{{ $homeAnchor('work') }}" data-nav-link>{{ __('Work') }}</a>
        <a href="{{ $homeAnchor('services') }}" data-nav-link data-ai-sales>{{ __('Services') }}</a>
        <a href="{{ $homeAnchor('about') }}" data-nav-link>{{ __('About') }}</a>
        <a href="{{ Locales::routeIs('home') ? '#contact' : Locales::route('contact.show') }}" data-nav-link data-ai-sales>{{ __('Contact') }}</a>
    </nav>

    <div class="tt-header__actions">
        <x-language-menu />

        <a class="tt-header__inquiries" href="{{ Locales::route('contact.show') }}"
            data-conversion="header_quote">
            <span>{{ __('Get a quote') }}</span>
            <svg viewBox="0 0 20 20" aria-hidden="true">
                <path d="M5 15 15 5M7 5h8v8" />
            </svg>
        </a>

        <button class="tt-menu-button" type="button" aria-label="{{ __('Open navigation menu') }}"
            aria-expanded="false" aria-controls="tt-mobile-navigation" data-close-label="{{ __('Close navigation menu') }}" data-menu-open data-magnetic>
            <span></span><span></span>
        </button>
    </div>

</header>
<x-home.mobile-navigation />
