@props(['label', 'title', 'accent', 'copy', 'conversion', 'parameters' => []])

<section class="tn-contact" id="contact" aria-labelledby="contact-title">
    <canvas class="tn-contact__aurora" data-aurora aria-hidden="true"></canvas>
    <div class="tn-wrap">
        <p class="tn-label">{{ $label }}</p>
        <h2 id="contact-title">{{ $title }}<br><span class="tn-gold">{{ $accent }}</span></h2>
        <div class="tn-contact__row">
            <p>{{ $copy }}</p>
            <a class="tn-disc" href="{{ route('contact.show', $parameters) }}" data-conversion="{{ $conversion }}" data-magnet><span>Start a<br>conversation <span aria-hidden="true">↗</span></span></a>
        </div>
        <div class="tn-contact__channels"><a href="mailto:{{ config('seo.email') }}">{{ config('seo.email') }}</a><a href="{{ config('seo.whatsapp_url') }}" target="_blank" rel="noopener noreferrer">WhatsApp {{ preg_replace('/^(\+234)(\d{3})(\d{3})(\d{4})$/', '$1 $2 $3 $4', config('seo.phone')) }}</a><span>Abuja, FCT, Nigeria</span></div>
        {{ $slot }}
    </div>
    <div class="tn-contact__giant" aria-hidden="true">TURANCE</div>
    <x-home.footer :embedded="true" />
</section>
