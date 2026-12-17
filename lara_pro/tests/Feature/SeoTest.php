<?php

it('renders page specific seo metadata on public pages', function () {
    $services = [
        '/single/web' => 'Web Design Company in Abuja, Nigeria | Turance',
        '/single/mobile' => 'Mobile App Development Company | Turance',
        '/single/saas' => 'SaaS Product Development Company | Turance',
        '/single/branding' => 'Branding &amp; Identity Design Agency | Turance',
    ];

    foreach ($services as $url => $title) {
        $this->get($url)
            ->assertOk()
            ->assertSee($title, false)
            ->assertSee('<link rel="canonical" href="https://turancetechnologies.com'.$url.'">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type": "Service"', false)
            ->assertSee('"@type": "FAQPage"', false)
            ->assertSee('"@type": "BreadcrumbList"', false)
            ->assertSee('tn-detail-hero', false)
            ->assertSee('tn-header', false)
            ->assertSee('ed-footer', false)
            ->assertDontSee('wt-breadcrumb', false);
    }
});

it('presents a search focused homepage with direct conversion paths', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('hello@turancetechnologies.com')
        ->assertDontSee('support@turancetechnologies.com')
        ->assertSee('<title>Web Design &amp; Software Development Agency | Turance</title>', false)
        ->assertDontSee('&amp;amp;', false)
        ->assertSee('Excellence Delivered')
        ->assertSee('Start your project')
        ->assertSee('data-conversion="hero_project"', false)
        ->assertSee('tn-contact__notice', false)
        ->assertSee('Proposal materials are confidential.')
        ->assertSee(route('terms.show', absolute: false).'#proposal-design-rights', false)
        ->assertSee('https://wa.me/2348061209440', false)
        ->assertSee('WhatsApp')
        ->assertDontSee('data-mobile-sales-bar', false)
        ->assertDontSee('Call us')
        ->assertSee('"@type": "FAQPage"', false);
});

it('prefills a valid service topic on the quote form', function () {
    $this->get('/contact?service=saas')
        ->assertOk()
        ->assertSee('<option value="SaaS Platform Development" selected>', false)
        ->assertSee('<link rel="canonical" href="https://turancetechnologies.com/contact">', false);
});

it('keeps quote links free of the contact form fragment', function () {
    foreach (['/', '/service', '/single/web', '/privacy'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertDontSee('#contact-form', false);
    }
});

it('publishes crawler discovery files', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>https://turancetechnologies.com/</loc>', false)
        ->assertSee('<loc>https://turancetechnologies.com/contact</loc>', false);

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Sitemap: https://turancetechnologies.com/sitemap.xml', false)
        ->assertSee('Disallow: /admin/', false);

    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee('Premium website design and development', false);
});

it('keeps legacy duplicate urls out of the index', function () {
    $this->get('/index.html')->assertRedirect('/');
    $this->get('/contact.html')->assertRedirect('/contact');
    $this->get('/index4.html')->assertRedirect('/single/branding');
    $this->get('/about.html')->assertRedirect('/#about');
    $this->get('/pricing.html')->assertRedirect('/service#service-pricing');
    $this->get('/portfolio.html')->assertRedirect('/#work');
    $this->get('/faq.html')->assertRedirect('/#faq');
});

it('does not expose missing static template pages in public navigation', function () {
    $this->get('/single/branding')
        ->assertOk()
        ->assertDontSee('.html', false);
});

it('links every detailed service from the home page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('services.web', absolute: false), false)
        ->assertSee(route('services.mobile', absolute: false), false)
        ->assertSee(route('services.saas', absolute: false), false)
        ->assertSee(route('services.branding', absolute: false), false)
        ->assertSee('36 Plus One')
        ->assertSee('https://www.36plusone.org/', false)
        ->assertSee('KiddoVista')
        ->assertSee('https://kiddovista.co.uk/', false)
        ->assertSee('IHcPro Store')
        ->assertSee('https://shop.ihcpro.co.uk/', false)
        ->assertSee('TailorsMind')
        ->assertSee('3Hjobs')
        ->assertSee(route('work.show', ['slug' => 'tailorsmind'], absolute: false), false)
        ->assertSee(route('work.show', ['slug' => '3hjobs'], absolute: false), false)
        ->assertDontSee('/assets/img/project/36plusone-live.webp', false);
});

it('shows the same starting prices on the home page and services overview', function () {
    $home = $this->get('/')->assertOk()->assertSee('id="pricing"', false);
    $services = $this->get('/service')->assertOk();

    expect(config('pricing.plans'))->toHaveCount(3);

    foreach (config('pricing.plans') as $plan) {
        $home->assertSee($plan['name'])->assertSee('$'.number_format($plan['price']));
        $services->assertSee($plan['name'])->assertSee('$'.number_format($plan['price']));
    }
});

it('keeps every anchor that menus and redirects point to on the home page', function () {
    $response = $this->get('/')->assertOk();

    foreach (['top', 'about', 'work', 'services', 'insights', 'perspectives', 'testimonials', 'faq', 'contact'] as $anchor) {
        $response->assertSee('id="'.$anchor.'"', false);
    }
});

it('opens the featured project details without inventing project data', function () {
    foreach (['tailorsmind', '3hjobs'] as $slug) {
        $project = config('portfolio.projects')[$slug];
        $this->get(route('work.show', ['slug' => $slug]))
            ->assertOk()
            ->assertSee($project['name'])
            ->assertSee($project['url'], false)
            ->assertSee('<link rel="canonical" href="'.route('work.show', ['slug' => $slug]).'">', false);
    }

    $this->get('/work/unknown-project')->assertNotFound();
});

it('renders the services overview with the current public design system', function () {
    $this->get('/service')
        ->assertOk()
        ->assertSee('tn-hero--page', false)
        ->assertSee('tn-capability', false)
        ->assertSee('tn-header', false)
        ->assertSee('ed-footer', false)
        ->assertSee('id="service-pricing"', false)
        ->assertSee('data-mobile-sales-bar', false)
        ->assertSee('$500')
        ->assertSee('$2,500')
        ->assertSee('$6,500')
        ->assertSee('These are starting prices, not fixed packages.')
        ->assertDontSee('wt-header-area', false)
        ->assertDontSee('tt-service-hero', false);
});

it('renders linked privacy and terms pages with current public metadata', function () {
    $this->get('/privacy')
        ->assertOk()
        ->assertSee('Privacy Policy | Turance Technologies', false)
        ->assertSee('tt-legal-page', false)
        ->assertSee('tt-legal-hero__summary', false)
        ->assertSee('Document status')
        ->assertSee('Policy sections')
        ->assertSee('For privacy questions or requests, email hello@turancetechnologies.com.')
        ->assertDontSee('or write to , , .')
        ->assertSee(route('terms.show', absolute: false), false)
        ->assertSee('ed-footer', false);

    $this->get('/terms')
        ->assertOk()
        ->assertSee('Terms of Use | Turance Technologies', false)
        ->assertSee('tt-legal-page', false)
        ->assertSee('tt-legal-hero__summary', false)
        ->assertSee('tt-legal-warning', false)
        ->assertSee('Important use restriction')
        ->assertSee('Proposal materials are confidential.')
        ->assertSee('href="#proposal-design-rights"', false)
        ->assertSee('Proposals, concepts and design rights')
        ->assertDontSee('tt-legal-section--protected', false)
        ->assertSee('receiving or reviewing those materials grants no right to copy')
        ->assertSee('The Copyright Act, 2022 protects qualifying original expression rather than abstract ideas alone')
        ->assertSee(route('privacy.show', absolute: false), false)
        ->assertSee('ed-footer', false);

    $this->get('/privacy-policy')->assertRedirect('/privacy');
    $this->get('/terms-and-conditions')->assertRedirect('/terms');
});

it('uses the same editorial footer across public pages', function () {
    foreach (['/', '/work/tailorsmind', '/service', '/single/web', '/contact', '/privacy', '/terms'] as $url) {
        $response = $this->get($url)->assertOk();
        $html = $response->getContent();

        expect(substr_count($html, '<footer class="ed-footer'))->toBe(1);
        expect($html)->toContain('ed-footer__wordmark', 'ed-footer__utility', 'data-cookie-preferences');
        expect($html)->not->toContain('tt-footer__top');
    }
});

it('serves one self-hosted display face across public brand typography', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('/assets/fonts/HelveticaNeueThin.otf', false)
        ->assertSee('/assets/css/typography.css?v=1.5', false)
        ->assertSee('/assets/css/obsidian.css', false);

    $assetRoot = dirname(base_path()).DIRECTORY_SEPARATOR.'assets';
    $displayStylesheets = [
        'css/obsidian.css',
        'css/editorial-home.css',
        'css/editorial-public.css',
        'css/public-menu.css',
    ];

    foreach ($displayStylesheets as $stylesheet) {
        $css = file_get_contents($assetRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $stylesheet));

        expect($css)->toContain('"Turance Display"');
        expect($css)->not->toContain('"Helvetica Neue"', '"Urbanist Display"');
    }

    expect($assetRoot.DIRECTORY_SEPARATOR.'fonts'.DIRECTORY_SEPARATOR.'HelveticaNeueThin.otf')
        ->toBeFile();

    $homeCss = file_get_contents($assetRoot.DIRECTORY_SEPARATOR.'css'.DIRECTORY_SEPARATOR.'editorial-home.css');

    expect($homeCss)->toContain(
        '.ed-hero__title .ed-mask{display:block;overflow:hidden;position:relative;top:-.12em;padding:.12em 0 .09em;margin-bottom:-.12em}'
    );
});
