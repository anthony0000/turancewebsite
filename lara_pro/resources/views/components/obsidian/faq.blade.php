@use('App\Support\Locales')
@props(['faqs', 'ask' => false])

<section class="tn-faq" id="faq" aria-labelledby="faq-title">
    <div class="tn-wrap tn-faq__grid">
        <div class="tn-faq__lead">
            <p class="tn-label" data-reveal>{{ __('Before we begin') }}</p>
            <h2 id="faq-title" data-reveal>{{ Locales::rich('Good to [know.]') }}</h2>
            @if ($ask)<a class="tn-link" href="{{ Locales::route('contact.show') }}" data-reveal>{{ __('Ask another question') }} <span aria-hidden="true">↗</span></a>@endif
        </div>
        <div data-reveal>@foreach ($faqs as $faq)<details name="faq"><summary>{{ $faq['question'] }}<span aria-hidden="true"></span></summary><p>{{ $faq['answer'] }}</p></details>@endforeach</div>
    </div>
</section>
