@extends('layouts.master')
@section('minimal_page', 'true')
@section('body_class', 'tn-page')
@section('theme_color', '#07070a')
@push('styles')
<x-obsidian.head />
<link rel="stylesheet" href="{{ asset('/assets/css/obsidian-pages.css') }}?v=1.1">
@endpush
@push('scripts')
<script src="{{ asset('/assets/js/obsidian.js') }}?v=1.1" defer></script>
@endpush
@section('content')
@php
    $serviceKey = \Illuminate\Support\Str::after((string) request()->route()->getName(), 'services.');
    $service = config('service-pages.'.$serviceKey);
    abort_unless($service, 404);
    // The number is the icon shown while hovering the row; see icons in obsidian.js.
    $related = collect(['web' => 1, 'mobile' => 2, 'saas' => 3, 'branding' => 4])->except($serviceKey);
@endphp
<a class="tn-skip ed-skip" href="#main-content">Skip to content</a>
<div class="tn-home" id="top" style="--accent:{{ $service['accent'] }}" data-site>
    <x-obsidian.header />

    <main id="main-content" tabindex="-1">
        <section class="tn-detail-hero" aria-labelledby="service-title">
            <div class="tn-detail-hero__glow" aria-hidden="true"></div>
            <span class="tn-detail-hero__word" aria-hidden="true">{{ $service['hero_word'] }}</span>
            <div class="tn-wrap tn-detail-hero__grid">
                <div>
                    <nav class="tn-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><a href="{{ route('service.show') }}">Services</a><span aria-hidden="true">/</span><span aria-current="page">{{ $service['name'] }}</span></nav>
                    <h1 id="service-title" data-reveal>{{ $service['title'] }}</h1>
                    <p class="tn-detail-hero__lead" data-reveal>{{ $service['lead'] }}</p>
                    @if (! empty($service['hero_disciplines']))
                    <ul class="tn-tags" aria-label="Branding capabilities" data-reveal>@foreach ($service['hero_disciplines'] as $discipline)<li>{{ $discipline }}</li>@endforeach</ul>
                    @endif
                    <div class="tn-actions" data-reveal>
                        <a class="tn-button" href="{{ route('contact.show', ['service' => $serviceKey]) }}" data-conversion="service_hero_quote">Get a project estimate <span aria-hidden="true">↗</span></a>
                        <a class="tn-link" href="#approach">Explore our approach <span aria-hidden="true">↓</span></a>
                    </div>
                    <dl class="tn-detail-hero__meta" data-reveal><div><dt>Typical engagement</dt><dd>{{ $service['engagement'] }}</dd></div><div><dt>Designed for</dt><dd>{{ $service['fit'] }}</dd></div></dl>
                </div>
                <x-obsidian.service-visual :service="$service" :eager="true" class="tn-detail-hero__visual" data-reveal />
            </div>
        </section>

        <section class="tn-overview" id="approach" aria-labelledby="overview-title">
            <div class="tn-wrap">
                <p class="tn-label">The opportunity</p>
                <h2 id="overview-title" data-manifesto>{{ $service['overview_title'] }}</h2>
                <div class="tn-overview__grid">
                    <div data-reveal>@foreach ($service['overview'] as $paragraph)<p>{{ $paragraph }}</p>@endforeach</div>
                    <ul data-reveal>@foreach ($service['highlights'] as $highlight)<li>{{ $highlight }}</li>@endforeach</ul>
                </div>
            </div>
        </section>

        <x-obsidian.steps :steps="$service['process']" label="How we work" title="A disciplined path to a confident outcome."
            copy="Every engagement is shaped around the problem, but the work stays visible, collaborative and grounded in clear decisions." />

        <section class="tn-deliverables" aria-labelledby="deliverables-title">
            <div class="tn-wrap tn-deliverables__grid">
                <div class="tn-deliverables__lead">
                    <p class="tn-label" data-reveal>What comes together</p>
                    <h2 id="deliverables-title" data-reveal>A complete system, <span class="tn-gold">not loose parts.</span></h2>
                    <p data-reveal>The final scope is tailored to the engagement. These are the capabilities most commonly brought together for {{ $service['name'] === 'SaaS Development' ? 'SaaS development' : strtolower($service['name']) }}.</p>
                </div>
                <ul>@foreach ($service['deliverables'] as $deliverable)<li data-reveal><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $deliverable }}</li>@endforeach</ul>
            </div>
        </section>

        <section class="tn-services tn-services--related" aria-labelledby="related-title">
            <div class="tn-glow" aria-hidden="true"></div>
            <div class="tn-wrap">
                <div class="tn-section-head">
                    <div><p class="tn-label" data-reveal>Connected capabilities</p><h2 id="related-title" data-reveal>Explore the rest of our expertise.</h2></div>
                    <a class="tn-link" href="{{ route('service.show') }}" data-reveal>View all services <span aria-hidden="true">↗</span></a>
                </div>
                <div class="tn-services__list">
                    @foreach ($related as $key => $icon)
                    <a class="tn-service" href="{{ route('services.'.$key) }}" data-peek-icon="{{ $icon }}" data-reveal><span class="tn-service__number" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ config('service-pages.'.$key.'.name') }}</h3><span class="tn-service__detail">{{ config('service-pages.'.$key.'.title') }}</span><span class="tn-service__arrow" aria-hidden="true">↗</span></a>
                    @endforeach
                </div>
            </div>
        </section>

        <x-obsidian.faq :faqs="$service['faqs']" :ask="true" />

        <x-obsidian.contact label="Start a conversation" title="Ready to shape" accent="this properly?" conversion="service_bottom_quote" :parameters="['service' => $serviceKey]"
            copy="Tell us where the opportunity is, what is getting in the way and what a strong result should make possible." />
    </main>
</div>
@endsection
