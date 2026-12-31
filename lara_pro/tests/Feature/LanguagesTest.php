<?php

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

$languages = ['fr' => ['fr', 'fr'], 'es' => ['es', 'es'], 'zh' => ['zh', 'zh-Hans']];
$pages = ['', '/about', '/service', '/single/web', '/single/mobile', '/single/saas', '/single/branding', '/contact', '/privacy', '/terms', '/work/tailorsmind'];

/** Every English string the public website shows: literals in its templates, and its config content. */
function publicWebsiteStrings(): array
{
    $strings = [config('seo.tagline'), config('contact.success_message'), ...config('contact.topics')];

    $files = [
        ...array_map(fn (string $view) => resource_path("views/$view.blade.php"), ['index', 'about', 'services-overview', 'service-detail', 'project-detail', 'legal-page', 'contact', 'layouts/master', 'components/language-menu']),
        ...glob(resource_path('views/components/obsidian/*.blade.php')),
        ...glob(resource_path('views/components/home/*.blade.php')),
        app_path('Http/Controllers/ContactController.php'),
    ];

    foreach ($files as $file) {
        preg_match_all('/(?:__|Locales::rich|Locales::link)\((\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")/', file_get_contents($file), $matches);

        foreach ($matches[1] as $literal) {
            $strings[] = $literal[0] === '"'
                ? preg_replace_callback('/\\\\u\{([0-9A-F]+)\}/i', fn ($code) => mb_chr(hexdec($code[1])), substr($literal, 1, -1))
                : stripslashes(substr($literal, 1, -1));
        }
    }

    $notText = ['route', 'parent_route', 'view', 'changefreq', 'priority', 'image', 'screenshot', 'url', 'slug', 'accent', 'number', 'price', 'featured', 'updated', 'target', 'id', 'visual_code'];
    $collect = function (mixed $value, string|int|null $key = null) use (&$collect, &$strings, $notText): void {
        if (is_array($value)) {
            foreach ($value as $childKey => $child) {
                $collect($child, $childKey);
            }
        } elseif (is_string($value) && ! in_array($key, $notText, true)) {
            $strings[] = $value;
        }
    };

    foreach (['seo.keywords', 'seo.default', 'seo.pages', 'seo.service_items', 'seo.home_faqs', 'seo.services_faqs', 'pricing.plans', 'legal'] as $key) {
        $collect(config($key));
    }
    // Left out: service fields no page shows, and a project's name and phone image.
    foreach (config('service-pages') as $service) {
        $collect(collect($service)->except(['eyebrow', 'visual_details'])->all());
    }
    foreach (config('portfolio.projects') as $project) {
        $collect(collect($project)->except(['name', 'mobile'])->all());
    }

    return array_values(array_unique($strings));
}

it('has a translation for every string on the public website', function (string $locale) {
    $lines = json_decode(file_get_contents(lang_path($locale.'.json')), true, flags: JSON_THROW_ON_ERROR);
    $strings = publicWebsiteStrings();

    expect(count($strings))->toBeGreaterThan(500);
    expect(array_values(array_filter($strings, fn (string $string) => blank($lines[$string] ?? null))))->toBe([]);
})->with(array_keys($languages));

it('keeps placeholders and markup intact in translations', function (string $locale) {
    foreach (json_decode(file_get_contents(lang_path($locale.'.json')), true) as $english => $translation) {
        preg_match_all('/:(?:years|percent|name|service|number|domain|things|code)/', $english, $placeholders);

        foreach ($placeholders[0] as $placeholder) {
            expect($translation)->toContain($placeholder);
        }

        expect(substr_count($translation, '['))->toBe(substr_count($english, '['))
            ->and(substr_count($translation, ']'))->toBe(substr_count($english, ']'));
    }
})->with(array_keys($languages));

it('serves every public page in every language', function (string $locale, string $htmlLang) use ($pages) {
    foreach ($pages as $page) {
        $html = $this->get("/$locale$page")->assertOk()->getContent();

        expect($html)
            ->toContain('<html lang="'.$htmlLang.'">')
            ->toContain('hreflang="en" href="https://turancetechnologies.com'.($page ?: '/').'"')
            ->toContain('hreflang="'.$htmlLang.'" href="https://turancetechnologies.com/'.$locale.$page.'"')
            ->toContain('hreflang="x-default" href="https://turancetechnologies.com'.($page ?: '/').'"')
            ->not->toContain('&amp;#039;')
            ->not->toContain('view=');
    }
})->with($languages);

it('keeps visitors in their language and offers the others for the same page', function () {
    $this->get('/fr/contact?service=saas&utm_source=x')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="https://turancetechnologies.com/fr/contact">', false)
        ->assertSee('href="/es/contact?service=saas"', false)
        ->assertSee('href="/contact?service=saas"', false)
        ->assertSee('value="SaaS Platform Development" required checked', false)
        ->assertSee(route('fr.about.show'), false)
        ->assertDontSee('href="'.route('about.show').'"', false);
});

it('keeps english at its original addresses after another language was viewed', function () {
    $this->get('/zh')->assertOk()->assertSee('数字产品');
    $this->get('/')->assertOk()->assertSee('<html lang="en">', false)->assertSee('Selected work')->assertDontSee('精选案例');
    $this->get('/de/about')->assertNotFound();
});

it('validates and confirms the contact form in the visitor language', function () {
    Mail::fake();
    config(['contact.turnstile.enabled' => false, 'contact.delivery.enabled' => true, 'contact.delivery.queue' => false, 'contact.security.minimum_form_seconds' => 0]);

    $context = $this->get('/fr/contact')->assertOk()->viewData('contactContext');

    $this->from('/fr/contact')->post('/fr/contact', ['contact_context' => $context])
        ->assertRedirect('/fr/contact')
        ->assertSessionHasErrors(['name' => "Le champ «\u{00A0}nom complet\u{00A0}» est obligatoire."]);

    $this->post('/fr/contact', [
        'name' => 'Awa Diop',
        'email' => 'awa@example.com',
        'topic' => 'Web Design',
        'biggest_challenge' => 'Notre site ne convertit pas assez.',
        'problem_duration' => 'Six mois',
        'previous_attempts' => 'Rien pour le moment',
        'contact_context' => $context,
    ])->assertRedirect(route('fr.contact.show'))
        ->assertSessionHas('contact_success', fn (string $message) => str_starts_with($message, 'Merci'));

    // The team still sees topics in English.
    expect(ContactMessage::query()->sole()->topic)->toBe('Web Design');
    Mail::assertSent(ContactMessageReceived::class);
});

it('lists every language in the sitemap', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>https://turancetechnologies.com/fr/about</loc>', false)
        ->assertSee('<loc>https://turancetechnologies.com/zh</loc>', false)
        ->assertSee('hreflang="zh-Hans" href="https://turancetechnologies.com/zh/about"', false);
});
