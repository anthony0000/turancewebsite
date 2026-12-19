@extends('layouts.master')
@section('minimal_page', 'true')
@section('body_class', 'tn-page')
@section('theme_color', '#07070a')
@push('styles')
<x-obsidian.head />
<link rel="stylesheet" href="{{ asset('/assets/css/obsidian-pages.css') }}?v=1.2">
@endpush
@push('scripts')
<script src="{{ asset('/assets/js/obsidian.js') }}?v=1.2" defer></script>
@endpush
@section('content')
@php
    $services = [
        ['key' => 'web', 'route' => 'services.web', 'label' => 'Digital presence', 'outcome' => 'Credibility, conversion and a stronger first impression.', 'promise' => 'Websites that earn attention and action.'],
        ['key' => 'mobile', 'route' => 'services.mobile', 'label' => 'Mobile products', 'outcome' => 'Focused journeys people understand from the first tap.', 'promise' => 'Mobile products clear from the first tap.'],
        ['key' => 'saas', 'route' => 'services.saas', 'label' => 'Scalable platforms', 'outcome' => 'Connected workflows that create control and leverage.', 'promise' => 'Platforms that turn complexity into control.'],
        ['key' => 'branding', 'route' => 'services.branding', 'label' => 'Brand systems', 'outcome' => 'Recognition, clarity and consistency across every touchpoint.', 'promise' => 'Identity systems built for recognition.'],
    ];
    $process = [
        ['name' => 'Discover', 'copy' => 'Understand the business, audience, constraints and the outcome worth pursuing.'],
        ['name' => 'Define', 'copy' => 'Turn context into priorities, a focused scope and a delivery path everyone can see.'],
        ['name' => 'Design & build', 'copy' => 'Create, test and engineer the experience as one coherent product system.'],
        ['name' => 'Launch & improve', 'copy' => 'Deploy with care, measure real use and keep the strongest opportunities moving.'],
    ];
@endphp
<a class="tn-skip ed-skip" href="#main-content">Skip to content</a>
<div class="tn-home" id="top" data-site>
    <x-obsidian.header />

    <main id="main-content" tabindex="-1">
        <section class="tn-hero tn-hero--page" aria-labelledby="services-overview-title">
            <canvas class="tn-hero__silk" data-silk aria-hidden="true"></canvas>
            <div class="tn-hero__vignette" aria-hidden="true"></div>
            <div class="tn-wrap tn-hero__content" data-hero-content>
                <nav class="tn-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span aria-current="page">Services</span></nav>
                <h1 id="services-overview-title" data-reveal>Build what moves your business <span class="tn-gold">forward.</span></h1>
                <div class="tn-hero__row">
                    <p>From identity and websites to apps and platforms, we connect strategy, design and engineering around one outcome: lasting progress.</p>
                    <div class="tn-actions">
                        <a class="tn-button" href="{{ route('contact.show') }}" data-conversion="services_hero_quote">Get a project estimate <span aria-hidden="true">↗</span></a>
                        <a class="tn-link" href="#capabilities">Explore capabilities <span aria-hidden="true">↓</span></a>
                    </div>
                </div>
            </div>
            <dl class="tn-wrap tn-hero__meta"><div><dt>Core disciplines</dt><dd>{{ count($services) }}</dd></div><div><dt>Delivery</dt><dd>One integrated team</dd></div><div><dt>Coverage</dt><dd>Strategy to launch</dd></div></dl>
        </section>

        <section class="tn-capabilities" id="capabilities" aria-labelledby="capabilities-title">
            <div class="tn-wrap">
                <div class="tn-section-head">
                    <div><p class="tn-label" data-reveal>Core capabilities</p><h2 id="capabilities-title" data-reveal>Specialist depth, <span class="tn-gold">connected.</span></h2></div>
                    <p data-reveal>Engage one discipline or combine them into a complete brand and product delivery team.</p>
                </div>
                <div class="tn-capabilities__stack" data-stack>
                    @foreach ($services as $item)
                    @php($service = config('service-pages.'.$item['key']))
                    <article class="tn-capability" style="--accent:{{ $service['accent'] }}">
                        <div class="tn-capability__copy">
                            <p class="tn-capability__label"><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $item['label'] }}</p>
                            <h3>{{ $service['name'] }}</h3>
                            <p class="tn-capability__promise">{{ $item['promise'] }}</p>
                            <ul>@foreach ($service['highlights'] as $highlight)<li>{{ $highlight }}</li>@endforeach</ul>
                            <p class="tn-capability__outcome"><span>Built for</span>{{ $item['outcome'] }}</p>
                            <a class="tn-button tn-button--light" href="{{ route($item['route']) }}">Explore {{ $service['name'] }} <span aria-hidden="true">↗</span></a>
                        </div>
                        <x-obsidian.service-visual :service="$service" />
                    </article>
                    @endforeach
                </div>
            </div>
        </section>

        <x-obsidian.steps :steps="$process" label="How we work" title="Calm execution. Visible decisions."
            copy="No disconnected handoffs. The process adapts to the engagement while keeping priorities, progress and product quality clear." />

        <x-obsidian.pricing id="service-pricing" />

        <x-obsidian.faq :faqs="config('seo.services_faqs', [])" :ask="true" />

        <x-obsidian.contact label="Start a conversation" title="Bring us" accent="the ambition." conversion="services_bottom_quote"
            copy="We will help shape the right path. Tell us what you are building, improving or trying to solve. The first useful outcome is clarity." />
    </main>
</div>
@endsection
