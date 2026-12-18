@php
    $isHome = request()->routeIs('home');
    $isServices = request()->routeIs('service.show', 'services.*');
    $isContact = request()->routeIs('contact.show');
    $home = $isHome ? '' : route('home');
    $links = [
        ['label' => 'Work', 'href' => $home.'#work', 'current' => request()->routeIs('work.show')],
        ['label' => 'About', 'href' => route('about.show'), 'current' => request()->routeIs('about.show')],
        ['label' => 'Services', 'href' => $isHome ? '#services' : route('service.show'), 'current' => $isServices],
        ['label' => 'Approach', 'href' => $home.'#approach', 'current' => false],
        ['label' => 'Pricing', 'href' => $isHome ? '#pricing' : (request()->routeIs('service.show') ? '' : route('service.show')).'#service-pricing', 'current' => false],
    ];
@endphp
<div class="tn-cursor-ring" data-cursor-ring aria-hidden="true"></div>
<div class="tn-cursor-dot" data-cursor-dot aria-hidden="true"></div>
<div class="tn-peek" data-peek aria-hidden="true"></div>

{{-- public-menu.js looks for .ed-header to close the menu on wide screens. --}}
<header class="tn-header ed-header" data-header>
    <div class="tn-wrap">
        <a class="tn-logo" href="{{ route('home') }}" aria-label="Turance Technologies home">
            <img src="{{ asset('/assets/img/logo/logo.png') }}" width="694" height="178" alt="" decoding="async">
            <span><b>TUR<i>A</i>NCE</b><small>TECHNOLOGIES</small></span>
        </a>
        <nav class="tn-nav" aria-label="Primary navigation">@foreach ($links as $link)<a href="{{ $link['href'] }}" @if ($link['current']) aria-current="page" @endif>{{ $link['label'] }}</a>@endforeach</nav>
        <a class="tn-pill" href="{{ $isContact ? '#project-enquiry-form' : route('contact.show') }}" data-conversion="header_contact">Start a project</a>
        <button class="tn-menu" type="button" aria-label="Open navigation menu" aria-controls="tt-mobile-navigation" aria-expanded="false" data-menu-open><span></span><span></span></button>
    </div>
</header>
<x-home.mobile-navigation />
