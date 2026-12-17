@props(['id' => 'pricing'])

@php
    $plans = config('pricing.plans', []);
    $promo = app(\App\Support\AnniversaryPromotion::class)->current();
    $promoIsActive = $promo['is_active'];
    $contactParameters = $promoIsActive ? ['promo' => $promo['code']] : [];
@endphp
@if ($plans)
<section class="tn-pricing" id="{{ $id }}" aria-labelledby="pricing-title">
    <div class="tn-glow" aria-hidden="true"></div>
    <div class="tn-wrap">
        <p class="tn-label" data-reveal>Starting points</p>
        <h2 id="pricing-title" data-reveal>Clear investment, <span class="tn-gold">shaped to your scope.</span></h2>
        <div class="tn-pricing__grid">
            @foreach ($plans as $plan)
            @php($isFeatured = ! empty($plan['featured']))
            <article class="tn-plan{{ $isFeatured ? ' tn-plan--featured' : '' }}" data-reveal>
                @if ($isFeatured)<span class="tn-plan__badge">Most requested</span>@endif
                <h3>{{ $plan['name'] }}</h3>
                <p class="tn-plan__price"><small>Starting from @if ($promoIsActive)<del>${{ number_format($plan['price']) }}</del>@endif</small><b class="tn-gold">${{ number_format($promoIsActive ? $plan['price'] * (1 - $promo['discount_percent'] / 100) : $plan['price']) }}</b></p>
                <p class="tn-plan__fit">{{ $plan['fit'] }}</p>
                <ul>@foreach ($plan['items'] as $item)<li>{{ $item }}</li>@endforeach</ul>
                <p class="tn-plan__timeline">Typical timeline · {{ $plan['timeline'] }}</p>
                <a href="{{ route('contact.show', $contactParameters) }}" data-conversion="pricing_{{ \Illuminate\Support\Str::slug($plan['name'], '_') }}">Discuss this scope</a>
            </article>
            @endforeach
        </div>
        <p class="tn-pricing__note">@if ($promoIsActive){{ $promo['discount_percent'] + 0 }}% off for our {{ $promo['years'] }}-year anniversary. @endif These are starting prices, not fixed packages. Every proposal is shaped around scope, complexity, integrations and timeline.</p>
    </div>
</section>
@endif
