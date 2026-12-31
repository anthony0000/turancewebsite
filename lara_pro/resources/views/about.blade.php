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
<a class="tn-skip ed-skip" href="#main-content">{{ __('Skip to content') }}</a>
<div class="tn-home" id="top" data-site>
    <x-obsidian.header />
    <main id="main-content" tabindex="-1">
        <section class="tn-hero tn-hero--page" aria-labelledby="about-title">
            <canvas class="tn-hero__silk" data-silk aria-hidden="true"></canvas>
            <div class="tn-hero__vignette" aria-hidden="true"></div>
            <div class="tn-wrap tn-hero__content" data-hero-content>
                <nav class="tn-breadcrumb" aria-label="{{ __('Breadcrumb') }}"><a href="{{ Locales::route('home') }}">{{ __('Home') }}</a><span aria-hidden="true">/</span><span aria-current="page">{{ __('About') }}</span></nav>
                <h1 id="about-title" data-reveal>{{ Locales::rich('Everything [considered.]') }}</h1>
                <div class="tn-hero__row"><p>{{ __('Turance Technologies is a creative technology company in Abuja. We turn complex challenges into clear, useful digital experiences through strategy, design and engineering.') }}</p></div>
            </div>
            <dl class="tn-wrap tn-hero__meta"><div><dt>{{ __('Head office') }}</dt><dd>{{ __('Abuja, Nigeria') }}</dd></div><div><dt>{{ __('Disciplines') }}</dt><dd>{{ __('Strategy, design, technology') }}</dd></div><div><dt>{{ __('Approach') }}</dt><dd>{{ __('From discovery to launch') }}</dd></div></dl>
        </section>
        <section class="tn-capabilities" aria-labelledby="about-work-title">
            <div class="tn-wrap">
                <div class="tn-section-head"><div><p class="tn-label">{{ __('What we do') }}</p><h2 id="about-work-title">{{ Locales::rich('Good ideas, [built to last.]') }}</h2></div><p>{{ __('Our work joins thoughtful design with precise execution, so every interaction has a purpose.') }}</p></div>
                <p>{{ __('We create websites, mobile applications, SaaS platforms, custom software and brand systems for organisations in Nigeria and worldwide.') }}</p>
                <a class="tn-button" href="{{ Locales::route('service.show') }}">{{ __('Explore our services') }} <span aria-hidden="true">↗</span></a>
            </div>
        </section>
        <x-obsidian.steps :steps="[
            ['name' => __('Discover'), 'copy' => __('Understand the people, challenge and opportunity.')],
            ['name' => __('Define'), 'copy' => __('Set direction, priorities and a practical scope.')],
            ['name' => __('Design'), 'copy' => __('Shape a useful and considered experience.')],
            ['name' => __('Develop'), 'copy' => __('Build, test and refine the product.')],
            ['name' => __('Deliver'), 'copy' => __('Launch carefully and keep improving.')],
        ]" :label="__('Our approach')" :title="__('Clarity from beginning to beyond launch.')" :copy="__('We keep decisions visible and give each engagement a clear path from first conversation to real-world use.')" />
        <x-obsidian.contact :label="__('Start a conversation')" :title="Locales::rich('Make it|[matter.]')" conversion="about_project" :copy="__('Tell us what you are building or improving. We will help shape the next practical step.')" />
    </main>
</div>
@endsection
