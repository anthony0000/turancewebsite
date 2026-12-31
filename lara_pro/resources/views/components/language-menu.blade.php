@use('App\Support\Locales')
@props(['inline' => false])

@php
    // Keep what the visitor already chose: a service picked for the quote form, or a promo code.
    $languages = Locales::alternates(array_filter(request()->only(['service', 'promo']), is_string(...)));
    $current = Locales::supported()[Locales::current()];
@endphp
@if ($languages && $inline)
<nav class="tn-languages" aria-label="{{ __('Language') }}">
    @foreach ($languages as $locale => $url)
    <a href="{{ $url }}" lang="{{ Locales::supported()[$locale]['hreflang'] }}" hreflang="{{ Locales::supported()[$locale]['hreflang'] }}" @if ($locale === Locales::current()) aria-current="true" @endif>{{ Locales::supported()[$locale]['name'] }}</a>
    @endforeach
</nav>
@elseif ($languages)
<details class="tn-language" data-language-menu>
    <summary aria-label="{{ __('Language') }}: {{ $current['name'] }}">{{ $current['short'] }}<svg viewBox="0 0 12 8" aria-hidden="true"><path d="m1 1.5 5 5 5-5" /></svg></summary>
    <ul>
        @foreach ($languages as $locale => $url)
        <li><a href="{{ $url }}" lang="{{ Locales::supported()[$locale]['hreflang'] }}" hreflang="{{ Locales::supported()[$locale]['hreflang'] }}" @if ($locale === Locales::current()) aria-current="true" @endif>{{ Locales::supported()[$locale]['name'] }}</a></li>
        @endforeach
    </ul>
</details>
@endif
