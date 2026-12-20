<?php

use App\Models\Proposal;
use App\Models\ProposalSection;
use App\Models\ProposalTemplate;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('creates, previews, and exports a premium proposal', function () {
    $sessionKey = config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated');
    $session = [
        $sessionKey => true,
        'luxury_quote_admin_email' => 'admin@example.com',
    ];

    $this
        ->withSession($session)
        ->get(route('admin.proposals.index'))
        ->assertOk()
        ->assertSee('Proposal Studio')
        ->assertSee('Corporate Green Proposal')
        ->assertSee('Always included in every export')
        ->assertSee('mandatory-proposal-protection', false);

    $template = ProposalTemplate::query()->where('slug', 'corporate-green')->firstOrFail();

    $payload = [
        'proposal_template_id' => $template->id,
        'status' => 'draft',
        'title' => 'Enterprise Growth Proposal',
        'client_name' => 'Nora Kelvin',
        'client_company' => 'Asterion Holdings',
        'prepared_by' => 'Turance Technologies',
        'company_name' => 'Turance Technologies',
        'company_slogan' => 'Excellence Delivered',
        'proposal_date' => now()->toDateString(),
        'reference_number' => 'PROP-TEST-001',
        'contact_email' => 'hello@example.com',
        'phone_number' => '+1 555 010 3344',
        'website' => 'https://example.com',
        'business_address' => '100 Boardroom Avenue',
        'currency' => 'USD',
        'primary_color' => '#143d32',
        'secondary_color' => '#0b241e',
        'accent_color' => '#8ccf5f',
        'font_family' => 'Aptos',
        'header_style' => 'Minimal bar',
        'footer_style' => 'Reference footer',
        'page_numbering' => '1',
        'sections_payload' => json_encode(config('proposals.sections')),
        'pricing_payload' => json_encode(config('proposals.pricing_items')),
        'timeline_payload' => json_encode(config('proposals.timeline')),
        'team_payload' => json_encode(config('proposals.team')),
    ];

    $response = $this
        ->withSession($session)
        ->post(route('admin.proposals.store'), $payload);

    $proposal = Proposal::query()->with(['sections', 'pricingItems', 'settings'])->first();

    expect($proposal)->not->toBeNull();
    expect($proposal->sections)->toHaveCount(count(config('proposals.sections')));
    expect((float) $proposal->tax_total)->toBe(862.5);
    expect((float) $proposal->grand_total)->toBe(12362.5);

    $response->assertRedirect(route('admin.proposals.show', $proposal));

    $this
        ->withSession($session)
        ->get(route('admin.proposals.show', $proposal))
        ->assertOk()
        ->assertSee('PDF Export')
        ->assertSee('data:image/png;base64,', false)
        ->assertSee('Turance Technologies logo')
        ->assertSee('Enterprise Growth Proposal')
        ->assertSee('RC No. 3646478')
        ->assertSee('Proposal use &amp; intellectual property', false)
        ->assertSee('Confidential / evaluation only')
        ->assertSee('No reuse or implementation');

    $pdfResponse = $this
        ->withSession($session)
        ->get(route('admin.proposals.pdf', $proposal));

    expect($pdfResponse->headers->get('content-type'))->toContain('application/pdf');
    expect(substr($pdfResponse->getContent(), 0, 4))->toBe('%PDF');
    expect(strlen($pdfResponse->getContent()))->toBeGreaterThan(1000);

    $pageCount = preg_match_all('/\/Type\s*\/Page\b/', $pdfResponse->getContent());
    expect($pageCount)->toBeGreaterThan(0)
        ->and($pageCount)->toBeGreaterThanOrEqual(count(config('proposals.sections')));

    $this
        ->get(route('proposals.share', $proposal->public_token))
        ->assertOk()
        ->assertSee('Enterprise Growth Proposal')
        ->assertSee('Proposal use &amp; intellectual property', false)
        ->assertSee('The Copyright Act, 2022 protects qualifying original expression');
});

it('embeds the default Turance logo when a proposal has no custom logo', function () {
    $proposal = new Proposal([
        'proposal_number' => 'TT-PROP-TEST',
        'theme_key' => 'gold',
        'title' => 'Test Proposal',
        'client_name' => 'Client',
        'client_company' => 'Client Company',
        'prepared_by' => 'Turance Technologies',
        'company_name' => 'Turance Technologies',
        'company_slogan' => 'Excellence Delivered',
        'proposal_date' => now(),
        'currency' => 'USD',
        'grand_total' => 0,
    ]);

    $proposal->setRelation('sections', new EloquentCollection([
        new ProposalSection([
            'type' => 'cover',
            'title' => 'Cover',
            'is_visible' => true,
            'sort_order' => 0,
        ]),
    ]));
    $proposal->setRelation('pricingItems', new EloquentCollection);
    $proposal->setRelation('timelines', new EloquentCollection);
    $proposal->setRelation('teamMembers', new EloquentCollection);
    $proposal->setRelation('settings', null);
    $proposal->setRelation('template', null);

    $html = view('admin.proposals.word', ['proposal' => $proposal])->render();

    expect($html)
        ->toContain('data:image/png;base64,')
        ->toContain('Turance Technologies logo')
        ->toContain('RC No. 3646478')
        ->toContain('Proposal use &amp; intellectual property')
        ->toContain('Confidential / evaluation only')
        ->toContain('No reuse or implementation');
});

it('polishes section copy without adding writer instructions or repeating itself', function () {
    $session = [
        config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true,
        'luxury_quote_admin_email' => 'admin@example.com',
    ];
    $body = 'we will deliver the portal in three phases , each with a review point and a clear owner so decisions stay quick and well informed throughout the engagement';

    $polished = $this->withSession($session)
        ->postJson(route('admin.proposals.ai.improve'), ['mode' => 'improve', 'type' => 'scope_of_work', 'body' => $body])
        ->assertOk()
        ->json('content');

    expect($polished)->toStartWith('We will deliver the portal in three phases, each')
        ->toEndWith('engagement.')
        ->not->toContain('revised wording')
        ->not->toContain('The scope includes discovery');

    $again = $this->withSession($session)
        ->postJson(route('admin.proposals.ai.improve'), ['mode' => 'improve', 'type' => 'scope_of_work', 'body' => $polished])
        ->json('content');
    expect($again)->toBe($polished);
});

it('reopens the builder with the submitted content after a failed save', function () {
    $session = [
        config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true,
        'luxury_quote_admin_email' => 'admin@example.com',
    ];
    $this->withSession($session)->get(route('admin.proposals.index'))->assertOk();
    $template = ProposalTemplate::query()->firstOrFail();

    $this->withSession($session)
        ->from(route('admin.proposals.index'))
        ->post(route('admin.proposals.store'), [
            'proposal_template_id' => $template->id,
            'title' => '',
            'client_company' => 'Kept Client Ltd',
            'company_name' => 'Turance Technologies',
            'primary_color' => '#111111',
            'secondary_color' => '#f3f4f0',
            'accent_color' => '#e8b51f',
            'font_family' => 'Urbanist',
            'header_style' => 'Editorial split',
            'footer_style' => 'Gold folio',
            'sections_payload' => json_encode([['type' => 'custom', 'title' => 'Unsaved Custom Section', 'body' => 'Work in progress']]),
            'pricing_payload' => json_encode([['service_name' => 'Unsaved service line', 'quantity' => 2, 'unit_price' => 150, 'tax_rate' => 0]]),
        ])
        ->assertRedirect(route('admin.proposals.index'))
        ->assertSessionHasErrors('title');

    $this->withSession($session)
        ->get(route('admin.proposals.index'))
        ->assertOk()
        ->assertSee('Kept Client Ltd')
        ->assertSee('Unsaved Custom Section')
        ->assertSee('Unsaved service line');
});

it('searches and paginates the proposal archive and reports totals per currency', function () {
    $session = [
        config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true,
        'luxury_quote_admin_email' => 'admin@example.com',
    ];
    $this->withSession($session)->get(route('admin.proposals.index'))->assertOk();
    $template = ProposalTemplate::query()->firstOrFail();

    foreach (range(1, 14) as $number) {
        $this->travel(1)->minutes();
        Proposal::query()->create([
            'proposal_template_id' => $template->id,
            'proposal_number' => sprintf('TT-PROP-TEST-%03d', $number),
            'public_token' => Str::random(48),
            'status' => $number === 1 ? 'accepted' : 'draft',
            'theme_key' => $template->theme_key,
            'title' => $number === 1 ? 'Harbour Logistics Platform' : 'Proposal '.$number,
            'company_name' => 'Turance Technologies',
            'currency' => $number <= 2 ? 'NGN' : 'USD',
            'grand_total' => 100,
        ]);
    }

    $this->withSession($session)
        ->get(route('admin.proposals.index'))
        ->assertOk()
        ->assertSee('NGN 200 · USD 1,200')
        ->assertSee('TT-PROP-TEST-014')
        ->assertDontSee('TT-PROP-TEST-001')
        ->assertSee('archive=2', false);

    $this->withSession($session)
        ->get(route('admin.proposals.index', ['q' => 'Harbour']))
        ->assertOk()
        ->assertSee('TT-PROP-TEST-001')
        ->assertDontSee('TT-PROP-TEST-014');
});

it('fits the live preview to the canvas and colours template thumbnails from each palette', function () {
    $sessionKey = config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated');

    $response = $this
        ->withSession([$sessionKey => true, 'luxury_quote_admin_email' => 'admin@example.com'])
        ->get(route('admin.proposals.index'))
        ->assertOk()
        ->assertSee('data-preview-zoom="fit" aria-pressed="true"', false)
        ->assertSee('data-page-count', false)
        ->assertDontSee('zoom-90', false);

    // Dark themes keep a primary cover; light themes use the accent, as the PDF cover does.
    $response->assertSee('--mini-cover: #143d32', false);
    $response->assertSee('--mini-cover: #e8b51f', false);
    $response->assertSee('--mini-cover: #4ab3c7', false);
});
