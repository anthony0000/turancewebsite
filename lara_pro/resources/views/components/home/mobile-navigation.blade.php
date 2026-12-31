@use('App\Support\Locales')
@php
    $isHome = Locales::routeIs('home');
    $home = $isHome ? '' : Locales::route('home');
    // Same destinations and order as the desktop header, plus Contact.
    $links = [
        ['label' => __('Work'), 'href' => $home.'#work', 'current' => Locales::routeIs('work.show'), 'sales' => false],
        ['label' => __('About'), 'href' => Locales::route('about.show'), 'current' => Locales::routeIs('about.show'), 'sales' => false],
        ['label' => __('Services'), 'href' => $isHome ? '#services' : Locales::route('service.show'), 'current' => Locales::routeIs('service.show', 'services.*'), 'sales' => true],
        ['label' => __('Approach'), 'href' => $home.'#approach', 'current' => false, 'sales' => false],
        ['label' => __('Pricing'), 'href' => $isHome ? '#pricing' : Locales::route('service.show').'#service-pricing', 'current' => false, 'sales' => true],
        ['label' => __('Contact'), 'href' => Locales::route('contact.show'), 'current' => Locales::routeIs('contact.show'), 'sales' => true],
    ];
    $phone = preg_replace('/^(\+234)(\d{3})(\d{3})(\d{4})$/', '$1 $2 $3 $4', (string) config('seo.phone'));
@endphp

<div class="tn-drawer-backdrop" data-menu-backdrop></div>
<div class="tn-drawer-curtain" data-menu-curtain aria-hidden="true"></div>

<aside class="tn-drawer" id="tt-mobile-navigation" aria-hidden="true" aria-label="{{ __('Navigation menu') }}" data-mobile-navigation inert>
    <div class="tn-drawer__glow" aria-hidden="true"></div>

    <div class="tn-drawer__top">
        <a class="tn-drawer__brand" href="{{ Locales::route('home') }}" aria-label="{{ __('Turance Technologies home') }}">
            <img src="{{ asset('/assets/img/logo/logo.png') }}" width="694" height="178" alt="" decoding="async">
            <span aria-hidden="true"><b>TUR<i>A</i>NCE</b><small>TECHNOLOGIES</small></span>
        </a>
        <button class="tn-drawer__close" type="button" aria-label="{{ __('Close navigation menu') }}" data-menu-close>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </div>

    <nav class="tn-drawer__nav" aria-label="{{ __('Menu navigation') }}">
        @foreach ($links as $link)
        <a href="{{ $link['href'] }}" style="--i:{{ $loop->index }}" data-nav-link @if ($link['sales']) data-ai-sales @endif @if ($link['current']) aria-current="page" @endif>
            <span class="tn-drawer__index" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
            <span class="tn-drawer__label">{{ $link['label'] }}</span>
            <svg class="tn-drawer__arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M14 7l5 5-5 5" /></svg>
        </a>
        @endforeach
    </nav>

    <div class="tn-drawer__footer">
        <a class="tn-drawer__cta" href="{{ Locales::route('contact.show') }}" data-conversion="mobile_menu_quote">
            <span>{{ __('Start a project') }}</span>
            <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 15 15 5M7 5h8v8" /></svg>
        </a>
        <x-language-menu :inline="true" />
        <ul class="tn-drawer__channels" aria-label="{{ __('Contact details') }}">
            <li><span>{{ __('Email') }}</span><a href="mailto:{{ config('seo.email') }}">{{ config('seo.email') }}</a></li>
            <li><span>WhatsApp</span><a href="{{ config('seo.whatsapp_url') }}" target="_blank" rel="noopener noreferrer">{{ $phone }}</a></li>
            <li><span>{{ __('Studio') }}</span>{{ __('Abuja, Nigeria') }}</li>
        </ul>
    </div>
</aside>
