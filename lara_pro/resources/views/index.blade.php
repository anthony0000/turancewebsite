@extends('layouts.master')
@section('minimal_page', 'true')
@section('body_class', 'tn-page')
@section('theme_color', '#07070a')
@section('seo_description', 'Turance Technologies designs and builds thoughtful websites, digital products, mobile applications and software for ambitious teams.')
@push('styles')
<x-obsidian.head :intro="true" />
@endpush
@push('scripts')
<script src="{{ asset('/assets/js/obsidian.js') }}?v=1.2" defer></script>
@endpush
@section('content')
@php
    $projects = config('portfolio.projects');
    $work = [
        $projects['tailorsmind'],
        $projects['3hjobs'],
        ['name' => '36 Plus One', 'category' => 'Live website', 'description' => 'A live web presence designed and built by Turance.', 'url' => 'https://www.36plusone.org/', 'accent' => '#d08a3c'],
        ['name' => 'KiddoVista', 'category' => 'UK website', 'description' => 'A live UK site designed and built by Turance.', 'url' => 'https://kiddovista.co.uk/', 'accent' => '#9a4fc4', 'image' => 'assets/img/project/kiddovista-desktop.webp', 'image_alt' => 'KiddoVista live website homepage', 'mobile' => 'assets/img/project/kiddovista-phone.webp'],
        ['name' => 'IHcPro Store', 'category' => 'E-commerce', 'description' => 'An online store for IHcPro, live in the UK.', 'url' => 'https://shop.ihcpro.co.uk/', 'accent' => '#3aa36b', 'logo' => 'assets/img/partners/ihcpro.webp'],
    ];
    $services = [
        ['name' => 'Digital product design', 'detail' => 'Research, experience and interface', 'route' => 'service.show'],
        ['name' => 'Websites & platforms', 'detail' => 'Digital presence and web applications', 'route' => 'services.web'],
        ['name' => 'Mobile applications', 'detail' => 'iOS, Android and cross-platform', 'route' => 'services.mobile'],
        ['name' => 'Custom software & automation', 'detail' => 'Systems, integrations and workflows', 'route' => 'services.saas'],
        ['name' => 'Branding & identity', 'detail' => 'Positioning and visual systems', 'route' => 'services.branding'],
    ];
    $steps = [
        ['name' => 'Discover', 'detail' => 'Understand the people, the challenge and the opportunity.'],
        ['name' => 'Define', 'detail' => 'Give the work a clear direction and practical scope.'],
        ['name' => 'Design', 'detail' => 'Shape a useful, considered experience.'],
        ['name' => 'Develop', 'detail' => 'Build, test and refine the product.'],
        ['name' => 'Deliver', 'detail' => 'Launch carefully and keep improving.'],
    ];
    $testimonials = [
        ['quote' => 'Turance delivered a clean, scalable platform on time. Deployment was smooth and our team was impressed with the code quality.', 'name' => 'Oluwafemi Oluwole', 'company' => 'Oracode Limited'],
        ['quote' => 'Their design and execution turned our idea into a product customers actually use. Communication was clear every step of the way.', 'name' => 'Joy Ugoyah', 'company' => 'Stavmia Technologies'],
        ['quote' => 'Professional and responsive. The new site improved lead quality and made our listings easier to manage.', 'name' => 'Chirdan John', 'company' => 'Homafella Realty'],
    ];
    $partnerNames = ['Rex Insurance', '3Hjobs', 'IHcPro', 'KiddoVista', 'Million Dollars Photography', 'TailorsMind', '36 Plus One'];
    $partnerLogos = [
        ['logo' => 'assets/img/partners/rex-insurance.svg', 'shape' => 'wide'],
        ['logo' => 'assets/img/partners/3hjobs.png', 'shape' => 'square', 'name' => '3Hjobs'],
        ['logo' => 'assets/img/partners/ihcpro.webp', 'shape' => 'wide'],
        ['logo' => 'assets/img/partners/kiddovista.png', 'shape' => 'wide'],
        ['logo' => 'assets/img/partners/million-dollars-photography.png', 'shape' => 'tall'],
    ];
    $plans = config('pricing.plans', []);
    $anniversaryPromo = app(\App\Support\AnniversaryPromotion::class)->current();
    $promoIsActive = $anniversaryPromo['is_active'];
    $planPrice = fn (array $plan) => $promoIsActive ? $plan['price'] * (1 - $anniversaryPromo['discount_percent'] / 100) : $plan['price'];
    $contactParameters = $promoIsActive ? ['promo' => $anniversaryPromo['code']] : [];
@endphp
<a class="tn-skip ed-skip" href="#main-content">Skip to content</a>
<div class="tn-home" id="top" data-site>
    <div class="tn-loader" data-loader aria-hidden="true"><span data-loader-count>0</span><small>Excellence, delivered</small><i data-loader-bar></i></div>
    <x-obsidian.header />

    <main id="main-content" tabindex="-1">
        <section class="tn-hero" aria-labelledby="hero-title">
            <canvas class="tn-hero__silk" data-silk aria-hidden="true"></canvas>
            <div class="tn-hero__vignette" aria-hidden="true"></div>
            <div class="tn-wrap tn-hero__content" data-hero-content>
                <p class="tn-label"><span class="tn-label__motto">Excellence, delivered.</span><span class="tn-label__sep" aria-hidden="true"></span><span>Creative technology company, Abuja</span></p>
                <h1 id="hero-title" aria-label="Digital products, built to lead."><span class="tn-line" data-depth="10"><span data-split>Digital products,</span></span><span class="tn-line" data-depth="22"><span data-split>built to</span> <span class="tn-line__gold" data-split>lead.</span></span></h1>
                <div class="tn-hero__row">
                    <p class="tn-hero__lede">We design and build <span class="tn-visually-hidden">websites, mobile apps, custom software, SaaS platforms and brand identities</span><span class="tn-slot" aria-hidden="true"><span data-slot>websites</span></span> <br>for ambitious teams, with care from first sketch to launch&nbsp;and&nbsp;beyond.</p>
                    <div class="tn-hero__actions">
                        <a class="tn-hero__link" href="#work">See selected work <span aria-hidden="true">↓</span></a>
                        <a class="tn-hero__link tn-hero__link--quiet" href="#pricing">View pricing</a>
                    </div>
                    <a class="tn-ring" href="{{ route('contact.show') }}" data-conversion="hero_project" data-magnet>
                        <span class="tn-visually-hidden">Start your project</span>
                        <svg viewBox="0 0 200 200" aria-hidden="true"><defs><path id="tn-ring-path" d="M100,100 m-74,0 a74,74 0 1,1 148,0 a74,74 0 1,1 -148,0"/></defs><text><textPath href="#tn-ring-path" textLength="458">START YOUR PROJECT ✦ START YOUR PROJECT ✦</textPath></text></svg>
                        <span class="tn-ring__arrow" aria-hidden="true">↗</span>
                    </a>
                </div>
            </div>
            <div class="tn-wrap tn-hero__meta">
                <p class="tn-hero__trust"><span class="tn-hero__trust-dot" aria-hidden="true"></span><span>Trusted by teams at <strong>Rex Insurance</strong>, <strong>IHcPro</strong> and <strong>KiddoVista</strong></span></p>
                <span class="tn-hero__clock" data-clock aria-hidden="true">Abuja</span>
                <span class="tn-hero__cue" aria-hidden="true">Scroll to explore</span>
            </div>
        </section>

        @if ($promoIsActive)
        <aside class="tn-promo" aria-label="Current anniversary offer"><span>{{ $anniversaryPromo['years'] }} years of Turance · {{ $anniversaryPromo['discount_percent'] + 0 }}% anniversary offer</span><a href="{{ route('contact.show', $contactParameters) }}" data-conversion="anniversary_offer">Explore the offer <span aria-hidden="true">↗</span></a></aside>
        @endif

        <section class="tn-manifesto" id="about" aria-labelledby="about-title">
            <div class="tn-manifesto__orb" aria-hidden="true"></div>
            <div class="tn-wrap">
                <h2 class="tn-label" id="about-title">Everything considered</h2>
                <p class="tn-manifesto__copy" data-manifesto="beautifully simple Thoughtful Precise clarity, craft">We turn complex challenges into beautifully simple digital experiences. Thoughtful in design. Precise in execution. No clutter, no complexity for its own sake. Just clarity, craft and technology working together, so every interaction earns its place.</p>
                <ul class="tn-facts">
                    <li data-reveal><b class="tn-gold">{{ count($work) }}</b><span>live products in the world</span></li>
                    <li data-reveal><b class="tn-gold">2</b><span>countries with live work, Nigeria and the UK</span></li>
                    <li data-reveal><b class="tn-gold">2–12</b><span>weeks for a typical build</span></li>
                    @if ($plans)
                    <li data-reveal><b class="tn-gold">${{ number_format($planPrice($plans[0])) }}</b><span>starting price, published openly</span></li>
                    @endif
                </ul>
            </div>
        </section>

        <section class="tn-work" id="work" aria-labelledby="work-title" data-work>
            <div class="tn-work__pin" data-work-pin>
                <div class="tn-wrap tn-work__head">
                    <div><p class="tn-label">Selected work</p><h2 id="work-title">Made to <span class="tn-gold">matter.</span></h2></div>
                    <p>Live products, in real use. Keep scrolling to move through the work.</p>
                </div>
                <div class="tn-work__track" data-work-track>
                    @foreach ($work as $project)
                    @php($isCaseStudy = isset($project['slug']))
                    @php($hasScreens = isset($project['image'], $project['mobile']))
                    <a class="tn-card" href="{{ $isCaseStudy ? route('work.show', ['slug' => $project['slug']]) : $project['url'] }}" @unless ($isCaseStudy) target="_blank" rel="noopener noreferrer" @endunless style="--accent:{{ $project['accent'] }}" data-work-card>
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

        <section class="tn-partners" id="partners" aria-label="Clients and partners">
            <ul class="tn-visually-hidden">@foreach ($partnerNames as $partner)<li>{{ $partner }}</li>@endforeach</ul>
            <div class="tn-marquee" aria-hidden="true"><div class="tn-marquee__track">@for ($copy = 0; $copy < 2; $copy++)@foreach ($partnerNames as $partner)<span>{{ $partner }}</span><em>✦</em>@endforeach @endfor</div></div>
            <div class="tn-marquee tn-marquee--logos" aria-hidden="true"><div class="tn-marquee__track">@for ($copy = 0; $copy < 4; $copy++)@foreach ($partnerLogos as $partner)<span class="tn-partner tn-partner--{{ $partner['shape'] }}"><img src="{{ asset($partner['logo']) }}" alt="" decoding="async">{{ $partner['name'] ?? '' }}</span>@endforeach @endfor</div></div>
            <div class="tn-wrap"><button class="tn-pause" type="button" data-pause hidden>Pause motion</button></div>
        </section>

        <section class="tn-services" id="services" aria-labelledby="services-title">
            <div class="tn-glow" aria-hidden="true"></div>
            <div class="tn-wrap">
                <p class="tn-label" data-reveal>What we bring to life</p>
                <h2 id="services-title" data-reveal>From first idea<br>to <span class="tn-gold">finished product.</span></h2>
                <div class="tn-services__list">
                    @foreach ($services as $service)
                    <a class="tn-service" href="{{ route($service['route']) }}" data-peek-icon="{{ $loop->index }}" data-reveal><span class="tn-service__number" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $service['name'] }}</h3><span class="tn-service__detail">{{ $service['detail'] }}</span><span class="tn-service__arrow" aria-hidden="true">↗</span></a>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="tn-approach" id="approach" aria-labelledby="approach-title">
            <div class="tn-wrap tn-approach__grid">
                <div class="tn-approach__lead">
                    <p class="tn-label">Our approach</p>
                    <h2 id="approach-title">Clarity from beginning to beyond launch.</h2>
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
                <h2 class="tn-label" id="testimonials-title">In their words</h2>
                <span class="tn-quotes__mark tn-gold" aria-hidden="true">“</span>
                <div class="tn-quotes__stage">
                    @foreach ($testimonials as $testimonial)
                    <figure data-quote>
                        <blockquote><p>{{ $testimonial['quote'] }}</p></blockquote>
                        <figcaption><span class="tn-quotes__initials" aria-hidden="true">{{ collect(explode(' ', $testimonial['name']))->map(fn ($part) => $part[0])->implode('') }}</span><span><strong>{{ $testimonial['name'] }}</strong>{{ $testimonial['company'] }}</span></figcaption>
                    </figure>
                    @endforeach
                </div>
                <div class="tn-quotes__nav" data-quote-nav hidden><button type="button" aria-label="Previous testimonial" data-quote-previous>←</button><span class="tn-quotes__bar" aria-hidden="true"><i data-quote-bar></i></span><button type="button" aria-label="Next testimonial" data-quote-next>→</button></div>
            </div>
        </section>

        <x-obsidian.faq :faqs="config('seo.home_faqs', [])" />

        <x-obsidian.contact label="Have a project in mind?" title="Something" accent="remarkable." conversion="final_project"
            copy="Good ideas deserve to become great experiences. Tell us what you are building, and we will come back with a clear scope, timeline and next step.">
            <aside class="tn-contact__notice" aria-label="Proposal confidentiality">Proposal materials are confidential. Please review our <a href="{{ route('terms.show') }}#proposal-design-rights">proposal and design rights terms</a> before sharing materials.</aside>
        </x-obsidian.contact>
    </main>
</div>
@endsection
