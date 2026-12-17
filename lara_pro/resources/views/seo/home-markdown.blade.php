# Turance Technologies

> {{ config('seo.default.description') }}

Turance Technologies is a creative technology company based in {{ config('seo.address.city') }}, Nigeria. We design and build websites, mobile applications, SaaS platforms, custom software and brand identities.

## Services

@foreach (config('seo.service_items') as $service)
- [{{ $service['name'] }}]({{ rtrim(config('seo.site_url'), '/') }}{{ route($service['route'], [], false) }}): {{ $service['description'] }}
@endforeach

## How we work

1. Discover the business, audience and opportunity.
2. Define priorities and a practical scope.
3. Design and develop the product.
4. Test, launch and improve it.

## Contact

- [Start a project]({{ rtrim(config('seo.site_url'), '/') }}{{ route('contact.show', [], false) }})
- Email: {{ config('seo.email') }}
- WhatsApp: {{ config('seo.whatsapp_url') }}
- Studio: {{ config('seo.address.city') }}, {{ config('seo.address.region') }}, Nigeria

## Company and legal

- [About Turance]({{ rtrim(config('seo.site_url'), '/') }}{{ route('about.show', [], false) }})
- [Privacy policy]({{ rtrim(config('seo.site_url'), '/') }}{{ route('privacy.show', [], false) }})
- [Terms of use]({{ rtrim(config('seo.site_url'), '/') }}{{ route('terms.show', [], false) }})
- [Agent index]({{ rtrim(config('seo.site_url'), '/') }}/llms.txt)
