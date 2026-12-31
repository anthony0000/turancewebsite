@use('App\Support\Locales')
@extends('layouts.master')
@section('minimal_page', 'true')
@section('body_class', 'tn-page')
@section('theme_color', '#07070a')
@section('seo_description', __('Turance Technologies designs and builds thoughtful websites, digital products, mobile applications and software for ambitious teams.'))
@push('styles')
<x-obsidian.head :intro="true" />
@endpush
@push('scripts')
<script src="{{ asset('/assets/js/obsidian.js') }}?v=1.3" defer></script>
@endpush
@section('content')
@php
    $projects = Locales::config('portfolio.projects');
    $work = [
        $projects['tailorsmind'],
        $projects['3hjobs'],
        ['name' => '36 Plus One', 'category' => __('Live website'), 'description' => __('A live web presence designed and built by Turance.'), 'url' => 'https://www.36plusone.org/', 'accent' => '#d08a3c'],
        ['name' => 'KiddoVista', 'category' => __('UK website'), 'description' => __('A live UK site designed and built by Turance.'), 'url' => 'https://kiddovista.co.uk/', 'accent' => '#9a4fc4', 'image' => 'assets/img/project/kiddovista-desktop.webp', 'image_alt' => __('KiddoVista live website homepage'), 'mobile' => 'assets/img/project/kiddovista-phone.webp'],
        ['name' => 'IHcPro Store', 'category' => __('E-commerce'), 'description' => __('An online store for IHcPro, live in the UK.'), 'url' => 'https://shop.ihcpro.co.uk/', 'accent' => '#3aa36b', 'logo' => 'assets/img/partners/ihcpro.webp'],
    ];
    $services = [
        ['name' => __('Digital product design'), 'detail' => __('Research, experience and interface'), 'route' => 'service.show'],
        ['name' => __('Websites & platforms'), 'detail' => __('Digital presence and web applications'), 'route' => 'services.web'],
        ['name' => __('Mobile applications'), 'detail' => __('iOS, Android and cross-platform'), 'route' => 'services.mobile'],
        ['name' => __('Custom software & automation'), 'detail' => __('Systems, integrations and workflows'), 'route' => 'services.saas'],
        ['name' => __('Branding & identity'), 'detail' => __('Positioning and visual systems'), 'route' => 'services.branding'],
    ];
    $steps = [
        ['name' => __('Discover'), 'detail' => __('Understand the people, the challenge and the opportunity.')],
        ['name' => __('Define'), 'detail' => __('Give the work a clear direction and practical scope.')],
        ['name' => __('Design'), 'detail' => __('Shape a useful, considered experience.')],
        ['name' => __('Develop'), 'detail' => __('Build, test and refine the product.')],
        ['name' => __('Deliver'), 'detail' => __('Launch carefully and keep improving.')],
    ];
    $testimonials = [
        ['quote' => __('Turance delivered a clean, scalable platform on time. Deployment was smooth and our team was impressed with the code quality.'), 'name' => 'Oluwafemi Oluwole', 'company' => 'Oracode Limited'],
        ['quote' => __('Their design and execution turned our idea into a product customers actually use. Communication was clear every step of the way.'), 'name' => 'Joy Ugoyah', 'company' => 'Stavmia Technologies'],
        ['quote' => __('Professional and responsive. The new site improved lead quality and made our listings easier to manage.'), 'name' => 'Chirdan John', 'company' => 'Homafella Realty'],
    ];
    $ringRepeats = max(2, (int) round(42 / (mb_strwidth(__('Start your project')) + 3)));
    $partnerNames = ['Rex Insurance', '3Hjobs', 'IHcPro', 'KiddoVista', 'Million Dollars Photography', 'TailorsMind', '36 Plus One'];
    $partnerLogos = [
        ['logo' => 'assets/img/partners/rex-insurance.svg', 'shape' => 'wide'],
        ['logo' => 'assets/img/partners/3hjobs.png', 'shape' => 'square', 'name' => '3Hjobs'],
        ['logo' => 'assets/img/partners/ihcpro.webp', 'shape' => 'wide'],
        ['logo' => 'assets/img/partners/kiddovista.png', 'shape' => 'wide'],
        ['logo' => 'assets/img/partners/million-dollars-photography.png', 'shape' => 'tall'],
    ];
    $plans = Locales::config('pricing.plans', []);
    // "|" separates the two lines and [brackets] mark the gold words; each part animates on its own.
    $heroTitle = __('Digital products,|built to [lead.]');
    $heroGap = str_contains($heroTitle, ' ') ? ' ' : '';
    $heroLines = array_map(fn (string $line) => array_map(fn (string $part) => [
        'gold' => str_starts_with($part, '['),
        'text' => trim($part, '[] '),
        'after' => str_ends_with($part, ' ') ? ' ' : '',
    ], preg_split('/(\[[^\]]+\])/', $line, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY)), explode('|', $heroTitle));
    // The word at :things changes every few seconds, so the sentence must work with each of them.
    $heroLede = __("We design and build :things for ambitious teams, with care from first sketch to launch\u{A0}and\u{A0}beyond.");
    $heroThings = [__('websites'), __('mobile apps'), __('custom software'), __('SaaS platforms'), __('brand identities')];
    $anniversaryPromo = app(\App\Support\AnniversaryPromotion::class)->current();
    $promoIsActive = $anniversaryPromo['is_active'];
    $planPrice = fn (array $plan) => $promoIsActive ? $plan['price'] * (1 - $anniversaryPromo['discount_percent'] / 100) : $plan['price'];
    $contactParameters = $promoIsActive ? ['promo' => $anniversaryPromo['code']] : [];
@endphp
<a class="tn-skip ed-skip" href="#main-content">{{ __('Skip to content') }}</a>
<div class="tn-home" id="top" data-site>
    <div class="tn-loader" data-loader aria-hidden="true"><span data-loader-count>0</span><small>{{ __('Excellence, delivered') }}</small><i data-loader-bar></i></div>
    <x-obsidian.header />

    <main id="main-content" tabindex="-1">
        <section class="tn-hero" aria-labelledby="hero-title">
            <canvas class="tn-hero__silk" data-silk aria-hidden="true"></canvas>
            <div class="tn-hero__vignette" aria-hidden="true"></div>
            <div class="tn-wrap tn-hero__content" data-hero-content>
                <p class="tn-label"><span class="tn-label__motto">{{ __('Excellence, delivered.') }}</span><span class="tn-label__sep" aria-hidden="true"></span><span>{{ __('Creative technology company, Abuja') }}</span></p>
                <h1 id="hero-title" aria-label="{{ strtr($heroTitle, ['|' => $heroGap, '[' => '', ']' => '']) }}">@foreach ($heroLines as $line)<span class="tn-line" data-depth="{{ $loop->first ? 10 : 22 }}">@foreach ($line as $part)<span @class(['tn-line__gold' => $part['gold']]) data-split>{{ $part['text'] }}</span>{{ $part['after'] }}@endforeach</span>@endforeach</h1>
                <div class="tn-hero__row">
                    <p class="tn-hero__lede">{{ \Illuminate\Support\Str::before($heroLede, ':things') }}<span class="tn-visually-hidden">{{ __('websites, mobile apps, custom software, SaaS platforms and brand identities') }}</span><span class="tn-slot" aria-hidden="true"><span data-slot="{{ json_encode($heroThings, JSON_UNESCAPED_UNICODE) }}">{{ $heroThings[0] }}</span></span> <br>{{ trim(\Illuminate\Support\Str::after($heroLede, ':things')) }}</p>
                    <div class="tn-hero__actions">
                        <a class="tn-hero__link" href="#work">{{ __('See selected work') }} <span aria-hidden="true">↓</span></a>
                        <a class="tn-hero__link tn-hero__link--quiet" href="#pricing">{{ __('View pricing') }}</a>
                    </div>
                    <a class="tn-ring" href="{{ Locales::route('contact.show') }}" data-conversion="hero_project" data-magnet>
                        <span class="tn-visually-hidden">{{ __('Start your project') }}</span>
                        <svg viewBox="0 0 200 200" aria-hidden="true"><defs><path id="tn-ring-path" d="M100,100 m-74,0 a74,74 0 1,1 148,0 a74,74 0 1,1 -148,0"/></defs><text><textPath href="#tn-ring-path" textLength="458">{{ str_repeat(mb_strtoupper(__('Start your project')).' ✦ ', $ringRepeats) }}</textPath></text></svg>
                        <span class="tn-ring__arrow" aria-hidden="true">↗</span>
                    </a>
                </div>
            </div>
            <div class="tn-wrap tn-hero__meta">
                <p class="tn-hero__trust"><span class="tn-hero__trust-dot" aria-hidden="true"></span><span>{{ Locales::rich('Trusted by teams at [Rex Insurance], [IHcPro] and [KiddoVista]', '<strong>') }}</span></p>
                <span class="tn-hero__clock" data-clock="{{ __('Abuja') }}" aria-hidden="true">{{ __('Abuja') }}</span>
                <span class="tn-hero__cue" aria-hidden="true">{{ __('Scroll to explore') }}</span>
            </div>
        </section>

        @if ($promoIsActive)
        <aside class="tn-promo" aria-label="{{ __('Current anniversary offer') }}"><span>{{ __(':years years of Turance · :percent% anniversary offer', ['years' => $anniversaryPromo['years'], 'percent' => $anniversaryPromo['discount_percent'] + 0]) }}</span><a href="{{ Locales::route('contact.show', $contactParameters) }}" data-conversion="anniversary_offer">{{ __('Explore the offer') }} <span aria-hidden="true">↗</span></a></aside>
        @endif

        <section class="tn-manifesto" id="about" aria-labelledby="about-title">
            <div class="tn-manifesto__orb" aria-hidden="true"></div>
            <div class="tn-wrap">
                <h2 class="tn-label" id="about-title">{{ __('Everything considered') }}</h2>
                <p class="tn-manifesto__copy" data-manifesto>{{ Locales::rich('We turn complex challenges into [beautifully simple] digital experiences. [Thoughtful] in design. [Precise] in execution. No clutter, no complexity for its own sake. Just [clarity, craft] and technology working together, so every interaction earns its place.', '<span data-gold>') }}</p>
                <ul class="tn-facts">
                    <li data-reveal><b class="tn-gold">{{ count($work) }}</b><span>{{ __('live products in the world') }}</span></li>
                    <li data-reveal><b class="tn-gold">2</b><span>{{ __('countries with live work, Nigeria and the UK') }}</span></li>
                    <li data-reveal><b class="tn-gold">2–12</b><span>{{ __('weeks for a typical build') }}</span></li>
                    @if ($plans)
                    <li data-reveal><b class="tn-gold">{{ Locales::price($planPrice($plans[0])) }}</b><span>{{ __('starting price, published openly') }}</span></li>
                    @endif
                </ul>
            </div>
        </section>

        <section class="tn-work" id="work" aria-labelledby="work-title" data-work>
            <div class="tn-work__pin" data-work-pin>
                <div class="tn-wrap tn-work__head">
                    <div><p class="tn-label">{{ __('Selected work') }}</p><h2 id="work-title">{{ Locales::rich('Made to [matter.]') }}</h2></div>
                    <p>{{ __('Live products, in real use. Keep scrolling to move through the work.') }}</p>
                </div>
                <div class="tn-work__track" data-work-track>
                    @foreach ($work as $project)
                    @php($isCaseStudy = isset($project['slug']))
                    @php($hasScreens = isset($project['image'], $project['mobile']))
                    <a class="tn-card" href="{{ $isCaseStudy ? Locales::route('work.show', ['slug' => $project['slug']]) : $project['url'] }}" @unless ($isCaseStudy) target="_blank" rel="noopener noreferrer" @endunless style="--accent:{{ $project['accent'] }}" data-work-card>
                        <div class="tn-card__panel">
                            <span class="tn-card__index" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <div class="tn-card__stage">
                                @if ($hasScreens)
                                <div class="tn-screen"><div class="tn-screen__bar" aria-hidden="true"><i></i><i></i><i></i></div><img src="{{ asset($project['image']) }}" alt="{{ $project['image_alt'] }}" width="1440" height="1800" loading="lazy" decoding="async"></div>
                                <div class="tn-phone"><img src="{{ asset($project['mobile']) }}" alt="" width="480" height="780" loading="lazy" decoding="async"></div>
                                @else
                                <div class="tn-screen tn-screen--plate" aria-hidden="true"><div class="tn-screen__bar"><i></i><i></i><i></i></div><div class="tn-screen__plate">@isset($project['logo'])<img src="{{ asset($project['logo']) }}" alt="" loading="lazy" decoding="async">@else<span>{{ $project['name'] }}</span>@endisset</div></div>
                                @endif
                            </div>
                            <div class="tn-card__meta">
                                <div><h3>{{ $project['name'] }}</h3><p>{{ $project['description'] }}</p></div>
                                <span class="tn-card__tag">{{ $project['category'] }} <span aria-hidden="true">↗</span></span>
                            </div>
                        </div>
                    </a>
                    @endforeach
                </div>
                <div class="tn-wrap"><div class="tn-work__progress" aria-hidden="true"><i data-work-progress></i></div></div>
            </div>
        </section>

        <section class="tn-partners" id="partners" aria-label="{{ __('Clients and partners') }}">
            <ul class="tn-visually-hidden">@foreach ($partnerNames as $partner)<li>{{ $partner }}</li>@endforeach</ul>
            <div class="tn-marquee" aria-hidden="true"><div class="tn-marquee__track">@for ($copy = 0; $copy < 2; $copy++)@foreach ($partnerNames as $partner)<span>{{ $partner }}</span><em>✦</em>@endforeach @endfor</div></div>
            <div class="tn-marquee tn-marquee--logos" aria-hidden="true"><div class="tn-marquee__track">@for ($copy = 0; $copy < 4; $copy++)@foreach ($partnerLogos as $partner)<span class="tn-partner tn-partner--{{ $partner['shape'] }}"><img src="{{ asset($partner['logo']) }}" alt="" decoding="async">{{ $partner['name'] ?? '' }}</span>@endforeach @endfor</div></div>
            <div class="tn-wrap"><button class="tn-pause" type="button" data-pause data-resume-label="{{ __('Resume motion') }}" hidden>{{ __('Pause motion') }}</button></div>
        </section>

        <section class="tn-services" id="services" aria-labelledby="services-title">
            <div class="tn-glow" aria-hidden="true"></div>
            <div class="tn-wrap">
                <p class="tn-label" data-reveal>{{ __('What we bring to life') }}</p>
                <h2 id="services-title" data-reveal>{{ Locales::rich('From first idea|to [finished product.]') }}</h2>
                <div class="tn-services__list">
                    @foreach ($services as $service)
                    <a class="tn-service" href="{{ Locales::route($service['route']) }}" data-peek-icon="{{ $loop->index }}" data-reveal><span class="tn-service__number" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $service['name'] }}</h3><span class="tn-service__detail">{{ $service['detail'] }}</span><span class="tn-service__arrow" aria-hidden="true">↗</span></a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="tn-approach" id="approach" aria-labelledby="approach-title">
            <div class="tn-wrap tn-approach__grid">
                <div class="tn-approach__lead">
                    <p class="tn-label">{{ __('Our approach') }}</p>
                    <h2 id="approach-title">{{ __('Clarity from beginning to beyond launch.') }}</h2>
                    <div class="tn-approach__counter" aria-hidden="true"><b class="tn-gold" data-step-number>01</b><span data-step-name>{{ $steps[0]['name'] }}</span></div>
                </div>
                <ol class="tn-approach__steps">
                    @foreach ($steps as $step)
                    <li data-step><h3>{{ $step['name'] }}</h3><p>{{ $step['detail'] }}</p></li>
                    @endforeach
                </ol>
            </div>
        </section>

        <x-obsidian.pricing id="pricing" />

        <section class="tn-quotes" id="testimonials" aria-labelledby="testimonials-title" data-quotes>
            <span id="perspectives" class="tn-anchor" aria-hidden="true"></span><span id="insights" class="tn-anchor" aria-hidden="true"></span>
            <div class="tn-glow" aria-hidden="true"></div>
            <div class="tn-wrap">
                <h2 class="tn-label" id="testimonials-title">{{ __('In their words') }}</h2>
                <span class="tn-quotes__mark tn-gold" aria-hidden="true">“</span>
                <div class="tn-quotes__stage">
                    @foreach ($testimonials as $testimonial)
                    <figure data-quote>
                        <blockquote><p>{{ $testimonial['quote'] }}</p></blockquote>
                        <figcaption><span class="tn-quotes__initials" aria-hidden="true">{{ collect(explode(' ', $testimonial['name']))->map(fn ($part) => $part[0])->implode('') }}</span><span><strong>{{ $testimonial['name'] }}</strong>{{ $testimonial['company'] }}</span></figcaption>
                    </figure>
                    @endforeach
                </div>
                <div class="tn-quotes__nav" data-quote-nav hidden><button type="button" aria-label="{{ __('Previous testimonial') }}" data-quote-previous>←</button><span class="tn-quotes__bar" aria-hidden="true"><i data-quote-bar></i></span><button type="button" aria-label="{{ __('Next testimonial') }}" data-quote-next>→</button></div>
            </div>
        </section>

        <x-obsidian.faq :faqs="Locales::config('seo.home_faqs', [])" />

        <x-obsidian.contact :label="__('Have a project in mind?')" :title="Locales::rich('Something|[remarkable.]')" conversion="final_project"
            :copy="__('Good ideas deserve to become great experiences. Tell us what you are building, and we will come back with a clear scope, timeline and next step.')">
            <aside class="tn-contact__notice" aria-label="{{ __('Proposal confidentiality') }}">{{ Locales::link('Proposal materials are confidential. Please review our [proposal and design rights terms] before sharing materials.', Locales::route('terms.show').'#proposal-design-rights') }}</aside>
        </x-obsidian.contact>
    </main>
</div>
@endsection
