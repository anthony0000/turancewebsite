@use('App\Support\Locales')
@props(['embedded' => false])
@php($homeAnchor = fn (string $anchor) => Locales::routeIs('home') ? '#'.$anchor : Locales::route('home').'#'.$anchor)

<footer class="ed-footer{{ $embedded ? '' : ' ed-footer--standalone' }}">
    <div class="ed-footer__brand">
        <a class="ed-footer__wordmark" href="{{ $homeAnchor('top') }}">TURANCE<small>TECHNOLOGIES</small></a>
        <span>{{ __(config('seo.tagline', 'Excellence Delivered')) }}</span>
    </div>
    <div class="ed-footer__right">
        <nav aria-label="{{ __('Footer navigation') }}">
            <a href="{{ Locales::route('about.show') }}">{{ __('About') }}</a>
            <a href="{{ $homeAnchor('work') }}">{{ __('Work') }}</a>
            <a href="{{ $homeAnchor('services') }}">{{ __('Services') }}</a>
            <a href="{{ Locales::route('contact.show') }}">{{ __('Contact') }}</a>
        </nav>
        <small>&copy; {{ date('Y') }} Turance Technologies</small>
    </div>
    <div class="ed-footer__utility">
        <a href="{{ Locales::route('privacy.show') }}">{{ __('Privacy') }}</a>
        <a href="{{ Locales::route('terms.show') }}">{{ __('Terms') }}</a>
        <button type="button" data-cookie-preferences>{{ __('Cookie preferences') }}</button>
    </div>
</footer>
