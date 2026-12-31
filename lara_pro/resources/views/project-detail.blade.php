@use('App\Support\Locales')
@extends('layouts.master')
@section('minimal_page', 'true')
@section('body_class', 'tn-page')
@section('theme_color', '#07070a')
@section('seo_title', __(':name — Selected work | Turance Technologies', ['name' => $project['name']]))
@section('seo_description', $project['description'])
@section('seo_canonical', Locales::route('work.show', ['slug' => $project['slug']]))
@section('seo_image', asset($project['image']))
@push('styles')
<x-obsidian.head />
<link rel="stylesheet" href="{{ asset('/assets/css/obsidian-pages.css') }}?v=1.2">
@endpush
@push('scripts')
<script src="{{ asset('/assets/js/obsidian.js') }}?v=1.3" defer></script>
@endpush
@section('content')
@php
    $projects = Locales::config('portfolio.projects');
    $slugs = array_keys($projects);
    $position = array_search($project['slug'], $slugs, true);
    $next = $projects[$slugs[($position + 1) % count($slugs)]];
    $domain = preg_replace('/^www\./', '', (string) parse_url($project['url'], PHP_URL_HOST));
@endphp
<a class="tn-skip ed-skip" href="#main-content">{{ __('Skip to content') }}</a>
<div class="tn-home" id="top" style="--accent:{{ $project['accent'] }}" data-site>
    <x-obsidian.header />

    <main id="main-content" tabindex="-1">
        <section class="tn-case-hero" aria-labelledby="case-title">
            <div class="tn-detail-hero__glow" aria-hidden="true"></div>
            <div class="tn-wrap">
                <nav class="tn-breadcrumb" aria-label="{{ __('Breadcrumb') }}"><a href="{{ Locales::route('home') }}">{{ __('Home') }}</a><span aria-hidden="true">/</span><a href="{{ Locales::route('home') }}#work">{{ __('Work') }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ $project['name'] }}</span></nav>
                <p class="tn-label tn-case-hero__label" data-reveal>{{ __('Case study :number', ['number' => $project['number']]) }} &middot; {{ $project['category'] }}</p>
                <h1 id="case-title" data-reveal>{{ $project['name'] }}</h1>
                <div class="tn-case-hero__row">
                    <p class="tn-detail-hero__lead" data-reveal>{{ $project['description'] }}</p>
                    <div class="tn-actions" data-reveal>
                        <a class="tn-button" href="{{ $project['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('Visit the live site') }} <span aria-hidden="true">↗</span></a>
                        <a class="tn-link" href="{{ Locales::route('contact.show') }}" data-conversion="case_hero_contact">{{ __('Start a similar project') }} <span aria-hidden="true">→</span></a>
                    </div>
                </div>
                <dl class="tn-detail-hero__meta tn-case-hero__meta" data-reveal>
                    <div><dt>{{ __('Sector') }}</dt><dd>{{ $project['category'] }}</dd></div>
                    <div><dt>{{ __('Our role') }}</dt><dd>{{ implode(', ', $project['disciplines']) }}</dd></div>
                    <div><dt>{{ __('Status') }}</dt><dd><span class="tn-case-live" aria-hidden="true"></span>{{ __('Live at :domain', ['domain' => $domain]) }}</dd></div>
                </dl>
            </div>
        </section>

        <section class="tn-case-showcase" aria-label="{{ __(':name on desktop and mobile', ['name' => $project['name']]) }}">
            <div class="tn-wrap">
                <figure class="tn-case-frame" data-reveal>
                    <div class="tn-case-frame__browser">
                        <div class="tn-screen__bar"><i></i><i></i><i></i><span>{{ $domain }}</span></div>
                        <div class="tn-case-frame__viewport"><img src="{{ asset($project['image']) }}" alt="{{ $project['image_alt'] }}" width="1440" height="1800" fetchpriority="high" decoding="async"></div>
                    </div>
                    <div class="tn-phone tn-case-frame__phone"><img src="{{ asset($project['mobile']) }}" alt="" width="480" height="780" decoding="async"></div>
                    <figcaption>{{ __(':name, live in real use.', ['name' => $project['name']]) }}<span class="tn-case-frame__hint"> {{ __('Hover to scroll the page.') }}</span></figcaption>
                </figure>
            </div>
        </section>

        <section class="tn-deliverables" aria-labelledby="role-title">
            <div class="tn-wrap tn-deliverables__grid">
                <div class="tn-deliverables__lead">
                    <p class="tn-label" data-reveal>{{ __('What we brought') }}</p>
                    <h2 id="role-title" data-reveal>{{ Locales::rich('Strategy to [shipped product.]') }}</h2>
                    <p data-reveal>{{ __('The disciplines we brought together to take :name from idea to a product people use every day.', ['name' => $project['name']]) }}</p>
                </div>
                <ul>@foreach ($project['disciplines'] as $discipline)<li data-reveal><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $discipline }}</li>@endforeach</ul>
            </div>
        </section>

        <section class="tn-case-next" aria-labelledby="next-title">
            <div class="tn-wrap">
                <p class="tn-label" data-reveal>{{ __('Next case study') }}</p>
                <a class="tn-case-next__link" href="{{ Locales::route('work.show', ['slug' => $next['slug']]) }}" style="--accent:{{ $next['accent'] }}" data-reveal>
                    <div class="tn-case-next__copy"><h2 id="next-title">{{ $next['name'] }}</h2><span>{{ $next['category'] }}</span></div>
                    <span class="tn-case-next__thumb" aria-hidden="true"><img src="{{ asset($next['image']) }}" alt="" width="1440" height="1800" loading="lazy" decoding="async"></span>
                    <span class="tn-case-next__arrow" aria-hidden="true">→</span>
                </a>
                <a class="tn-link" href="{{ Locales::route('home') }}#work" data-reveal>{{ __('All selected work') }} <span aria-hidden="true">↗</span></a>
            </div>
        </section>

        <x-obsidian.contact :label="__('Have a project in mind?')" :title="Locales::rich('Build something|[remarkable.]')" conversion="case_bottom_contact"
            :copy="__('Tell us what you are building or improving. We will help shape the next practical step.')" />
    </main>
</div>
@endsection
