@use('App\Support\Locales')
@extends('layouts.master')
@section('minimal_page', 'true')
@section('body_class', 'tn-page')
@section('theme_color', '#07070a')
@push('styles')
<x-obsidian.head />
<link rel="stylesheet" href="{{ asset('/assets/css/obsidian-pages.css') }}?v=1.2">
@endpush
@push('scripts')
<script src="{{ asset('/assets/js/obsidian.js') }}?v=1.3" defer></script>
@endpush
@section('content')
@php
    $services = [
        ['key' => 'web', 'route' => 'services.web', 'label' => __('Digital presence'), 'outcome' => __('Credibility, conversion and a stronger first impression.'), 'promise' => __('Websites that earn attention and action.')],
        ['key' => 'mobile', 'route' => 'services.mobile', 'label' => __('Mobile products'), 'outcome' => __('Focused journeys people understand from the first tap.'), 'promise' => __('Mobile products clear from the first tap.')],
        ['key' => 'saas', 'route' => 'services.saas', 'label' => __('Scalable platforms'), 'outcome' => __('Connected workflows that create control and leverage.'), 'promise' => __('Platforms that turn complexity into control.')],
        ['key' => 'branding', 'route' => 'services.branding', 'label' => __('Brand systems'), 'outcome' => __('Recognition, clarity and consistency across every touchpoint.'), 'promise' => __('Identity systems built for recognition.')],
    ];
    $process = [
        ['name' => __('Discover'), 'copy' => __('Understand the business, audience, constraints and the outcome worth pursuing.')],
        ['name' => __('Define'), 'copy' => __('Turn context into priorities, a focused scope and a delivery path everyone can see.')],
        ['name' => __('Design & build'), 'copy' => __('Create, test and engineer the experience as one coherent product system.')],
        ['name' => __('Launch & improve'), 'copy' => __('Deploy with care, measure real use and keep the strongest opportunities moving.')],
    ];
@endphp
<a class="tn-skip ed-skip" href="#main-content">{{ __('Skip to content') }}</a>
<div class="tn-home" id="top" data-site>
    <x-obsidian.header />

    <main id="main-content" tabindex="-1">
        <section class="tn-hero tn-hero--page" aria-labelledby="services-overview-title">
            <canvas class="tn-hero__silk" data-silk aria-hidden="true"></canvas>
            <div class="tn-hero__vignette" aria-hidden="true"></div>
            <div class="tn-wrap tn-hero__content" data-hero-content>
                <nav class="tn-breadcrumb" aria-label="{{ __('Breadcrumb') }}"><a href="{{ Locales::route('home') }}">{{ __('Home') }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ __('Services') }}</span></nav>
                <h1 id="services-overview-title" data-reveal>{{ Locales::rich('Build what moves your business [forward.]') }}</h1>
                <div class="tn-hero__row">
                    <p>{{ __('From identity and websites to apps and platforms, we connect strategy, design and engineering around one outcome: lasting progress.') }}</p>
                    <div class="tn-actions">
                        <a class="tn-button" href="{{ Locales::route('contact.show') }}" data-conversion="services_hero_quote">{{ __('Get a project estimate') }} <span aria-hidden="true">↗</span></a>
                        <a class="tn-link" href="#capabilities">{{ __('Explore capabilities') }} <span aria-hidden="true">↓</span></a>
                    </div>
                </div>
            </div>
            <dl class="tn-wrap tn-hero__meta"><div><dt>{{ __('Core disciplines') }}</dt><dd>{{ count($services) }}</dd></div><div><dt>{{ __('Delivery') }}</dt><dd>{{ __('One integrated team') }}</dd></div><div><dt>{{ __('Coverage') }}</dt><dd>{{ __('Strategy to launch') }}</dd></div></dl>
        </section>

        <section class="tn-capabilities" id="capabilities" aria-labelledby="capabilities-title">
            <div class="tn-wrap">
                <div class="tn-section-head">
                    <div><p class="tn-label" data-reveal>{{ __('Core capabilities') }}</p><h2 id="capabilities-title" data-reveal>{{ Locales::rich('Specialist depth, [connected.]') }}</h2></div>
                    <p data-reveal>{{ __('Engage one discipline or combine them into a complete brand and product delivery team.') }}</p>
                </div>
                <div class="tn-capabilities__stack" data-stack>
                    @foreach ($services as $item)
                    @php($service = Locales::config('service-pages.'.$item['key']))
                    <article class="tn-capability" style="--accent:{{ $service['accent'] }}">
                        <div class="tn-capability__copy">
                            <p class="tn-capability__label"><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $item['label'] }}</p>
                            <h3>{{ $service['name'] }}</h3>
                            <p class="tn-capability__promise">{{ $item['promise'] }}</p>
                            <ul>@foreach ($service['highlights'] as $highlight)<li>{{ $highlight }}</li>@endforeach</ul>
                            <p class="tn-capability__outcome"><span>{{ __('Built for') }}</span>{{ $item['outcome'] }}</p>
                            <a class="tn-button tn-button--light" href="{{ Locales::route($item['route']) }}">{{ __('Explore :service', ['service' => $service['name']]) }} <span aria-hidden="true">↗</span></a>
                        </div>
                        <x-obsidian.service-visual :service="$service" />
                    </article>
                    @endforeach
                </div>
            </div>
        </section>

        <x-obsidian.steps :steps="$process" :label="__('How we work')" :title="__('Calm execution. Visible decisions.')"
            :copy="__('No disconnected handoffs. The process adapts to the engagement while keeping priorities, progress and product quality clear.')" />

        <x-obsidian.pricing id="service-pricing" />

        <x-obsidian.faq :faqs="Locales::config('seo.services_faqs', [])" :ask="true" />

        <x-obsidian.contact :label="__('Start a conversation')" :title="Locales::rich('Bring us|[the ambition.]')" conversion="services_bottom_quote"
            :copy="__('We will help shape the right path. Tell us what you are building, improving or trying to solve. The first useful outcome is clarity.')" />
    </main>
</div>
@endsection
