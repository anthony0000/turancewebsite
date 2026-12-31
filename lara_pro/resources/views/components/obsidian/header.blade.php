@use('App\Support\Locales')
@php
    $isHome = Locales::routeIs('home');
    $isServices = Locales::routeIs('service.show', 'services.*');
    $isContact = Locales::routeIs('contact.show');
    $home = $isHome ? '' : Locales::route('home');
    $links = [
        ['label' => __('Work'), 'href' => $home.'#work', 'current' => Locales::routeIs('work.show')],
        ['label' => __('About'), 'href' => Locales::route('about.show'), 'current' => Locales::routeIs('about.show')],
        ['label' => __('Services'), 'href' => $isHome ? '#services' : Locales::route('service.show'), 'current' => $isServices],
        ['label' => __('Approach'), 'href' => $home.'#approach', 'current' => false],
        ['label' => __('Pricing'), 'href' => $isHome ? '#pricing' : (Locales::routeIs('service.show') ? '' : Locales::route('service.show')).'#service-pricing', 'current' => false],
    ];
@endphp
<div class="tn-cursor-ring" data-cursor-ring aria-hidden="true"></div>
<div class="tn-cursor-dot" data-cursor-dot aria-hidden="true"></div>
<div class="tn-peek" data-peek aria-hidden="true"></div>

{{-- public-menu.js looks for .ed-header to close the menu on wide screens. --}}
<header class="tn-header ed-header" data-header>
    <div class="tn-wrap">
        <a class="tn-logo" href="{{ Locales::route('home') }}" aria-label="{{ __('Turance Technologies home') }}">
            <img src="{{ asset('/assets/img/logo/logo.png') }}" width="694" height="178" alt="" decoding="async">
            <span><b>TUR<i>A</i>NCE</b><small>TECHNOLOGIES</small></span>
        </a>
        <nav class="tn-nav" aria-label="{{ __('Primary navigation') }}">@foreach ($links as $link)<a href="{{ $link['href'] }}" @if ($link['current']) aria-current="page" @endif>{{ $link['label'] }}</a>@endforeach</nav>
        <x-language-menu />
        <a class="tn-pill" href="{{ $isContact ? '#project-enquiry-form' : Locales::route('contact.show') }}" data-conversion="header_contact">{{ __('Start a project') }}</a>
        <button class="tn-menu" type="button" aria-label="{{ __('Open navigation menu') }}" aria-controls="tt-mobile-navigation" aria-expanded="false" data-close-label="{{ __('Close navigation menu') }}" data-menu-open><span></span><span></span></button>
    </div>
</header>
<x-home.mobile-navigation />
