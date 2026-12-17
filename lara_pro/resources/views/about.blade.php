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
<a class="tn-skip ed-skip" href="#main-content">Skip to content</a>
<div class="tn-home" id="top" data-site>
    <x-obsidian.header />
    <main id="main-content" tabindex="-1">
        <section class="tn-hero tn-hero--page" aria-labelledby="about-title">
            <canvas class="tn-hero__silk" data-silk aria-hidden="true"></canvas>
            <div class="tn-hero__vignette" aria-hidden="true"></div>
            <div class="tn-wrap tn-hero__content" data-hero-content>
                <nav class="tn-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span aria-current="page">About</span></nav>
                <h1 id="about-title" data-reveal>Everything <span class="tn-gold">considered.</span></h1>
                <div class="tn-hero__row"><p>Turance Technologies is a creative technology company in Abuja. We turn complex challenges into clear, useful digital experiences through strategy, design and engineering.</p></div>
            </div>
            <dl class="tn-wrap tn-hero__meta"><div><dt>Head office</dt><dd>Abuja, Nigeria</dd></div><div><dt>Disciplines</dt><dd>Strategy, design, technology</dd></div><div><dt>Approach</dt><dd>From discovery to launch</dd></div></dl>
        </section>
        <section class="tn-capabilities" aria-labelledby="about-work-title">
            <div class="tn-wrap">
                <div class="tn-section-head"><div><p class="tn-label">What we do</p><h2 id="about-work-title">Good ideas, <span class="tn-gold">built to last.</span></h2></div><p>Our work joins thoughtful design with precise execution, so every interaction has a purpose.</p></div>
                <p>We create websites, mobile applications, SaaS platforms, custom software and brand systems for organisations in Nigeria and worldwide.</p>
                <a class="tn-button" href="{{ route('service.show') }}">Explore our services <span aria-hidden="true">↗</span></a>
            </div>
        </section>
        <x-obsidian.steps :steps="[
            ['name' => 'Discover', 'copy' => 'Understand the people, challenge and opportunity.'],
            ['name' => 'Define', 'copy' => 'Set direction, priorities and a practical scope.'],
            ['name' => 'Design', 'copy' => 'Shape a useful and considered experience.'],
            ['name' => 'Develop', 'copy' => 'Build, test and refine the product.'],
            ['name' => 'Deliver', 'copy' => 'Launch carefully and keep improving.'],
        ]" label="Our approach" title="Clarity from beginning to beyond launch." copy="We keep decisions visible and give each engagement a clear path from first conversation to real-world use." />
        <x-obsidian.contact label="Start a conversation" title="Make it" accent="matter." conversion="about_project" copy="Tell us what you are building or improving. We will help shape the next practical step." />
    </main>
</div>
@endsection
