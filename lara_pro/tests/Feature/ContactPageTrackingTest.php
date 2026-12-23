<?php

use App\Models\ContactFormSession;
use App\Models\ContactMessage;
use App\Models\Lead;
use App\Support\ContactAttribution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

const DESKTOP_UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15';
const PHONE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148';

beforeEach(function () {
    config(['contact.turnstile.enabled' => false, 'contact.delivery.enabled' => false]);
    Cache::flush();
    $this->withHeader('User-Agent', DESKTOP_UA);
});

/** Send the session cookie back, as a browser would, so requests share one visit. */
function keepSession($test): void
{
    $test->withCookie(config('session.cookie'), session()->getId());
}

function openContactForm($test): ContactFormSession
{
    $test->get(route('contact.show'))->assertOk();
    keepSession($test);

    return ContactFormSession::query()->latest('id')->firstOrFail();
}

function validEnquiry(array $overrides = []): array
{
    return array_merge([
        'name' => 'Tunde Bello',
        'email' => 'tunde@example.test',
        'topic' => config('contact.topics')[0],
        'biggest_challenge' => 'Our website loses customers at checkout.',
        'problem_duration' => 'Six months',
        'previous_attempts' => 'A freelancer tried to fix it.',
        'contact_context' => Crypt::encryptString(json_encode(['issued_at' => now()->subSeconds(5)->timestamp, 'nonce' => Str::random(32)])),
    ], $overrides);
}

function insightsAdmin(): array
{
    return [config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true, 'admin_role' => 'admin'];
}

it('records where a contact form visit came from', function () {
    $this->withHeader('Referer', 'https://www.google.com/search?q=web+agency+lagos')
        ->get('/about?utm_source=google&utm_medium=cpc&utm_campaign=december-web')->assertOk();
    keepSession($this);

    $session = openContactForm($this);

    expect($session->landing_path)->toBe('/about?utm_source=google&utm_medium=cpc&utm_campaign=december-web')
        ->and($session->referrer)->toStartWith('https://www.google.com/')
        ->and($session->entry_path)->toBe('/about')
        ->and($session->utm_campaign)->toBe('december-web')
        ->and($session->device)->toBe('Desktop')
        ->and($session->source())->toBe(['Google', 'Paid campaign']);

    // Every fresh view of the page is its own visit, and the form carries that visit's id.
    $response = $this->get(route('contact.show'));
    $latest = ContactFormSession::query()->latest('id')->first();

    expect($latest->uuid)->not->toBe($session->uuid);
    $response->assertSee('name="form_session" value="'.$latest->uuid.'"', false)->assertSee('contact-tracking.js', false);
});

it('does not track admins, bots or the thank-you view', function () {
    $this->withSession(insightsAdmin())->get(route('contact.show'))->assertOk()->assertDontSee('contact-tracking.js', false);
    $this->withSession([])->withHeader('User-Agent', 'Googlebot/2.1 (+http://www.google.com/bot.html)')->get(route('contact.show'))->assertOk();
    $this->withHeader('User-Agent', DESKTOP_UA)->withSession(['contact_success' => 'Thanks'])->get(route('contact.show'))->assertOk();

    expect(ContactFormSession::query()->count())->toBe(0);
});

it('merges progress reports so they only move forward', function () {
    $session = openContactForm($this);
    $token = csrf_token();

    $this->post(route('contact.track'), ['_token' => $token, 'id' => $session->uuid, 'started' => 1, 'section' => 3, 'last_field' => 'problem_duration',
        'completed' => ['name', 'email', 'topic'], 'errors' => ['email' => 2], 'seconds' => 95])->assertNoContent();

    // A late, older snapshot must not undo anything; unknown field names are refused outright.
    $this->post(route('contact.track'), ['_token' => $token, 'id' => $session->uuid, 'started' => 1, 'section' => 1, 'completed' => ['name'], 'errors' => ['email' => 1], 'seconds' => 10])->assertNoContent();
    $this->post(route('contact.track'), ['_token' => $token, 'id' => $session->uuid, 'last_field' => 'password', 'completed' => ['card_number']])->assertNoContent();

    $session->refresh();

    expect($session->started_at)->not->toBeNull()
        ->and($session->furthest_section)->toBe(3)
        ->and($session->last_field)->toBe('problem_duration')
        ->and($session->fields_completed)->toBe(['name', 'email', 'topic'])
        ->and($session->error_counts)->toBe(['email' => 2])
        ->and($session->seconds_on_form)->toBe(95);
});

it('ignores progress reports from another browser session', function () {
    $session = openContactForm($this);

    $this->withCookie(config('session.cookie'), 'someone-else')
        ->post(route('contact.track'), ['id' => $session->uuid, 'started' => 1, 'section' => 4, '_token' => csrf_token()]);

    expect($session->refresh()->started_at)->toBeNull();
});

it('records rejected answers and links the sent enquiry to its visit', function () {
    $session = openContactForm($this);

    $this->post(route('contact.store'), validEnquiry(['form_session' => $session->uuid, 'email' => 'not-an-email', 'problem_duration' => '']))
        ->assertSessionHasErrors(['email', 'problem_duration']);

    expect($session->refresh()->error_counts)->toBe(['email' => 1, 'problem_duration' => 1])
        ->and($session->submit_attempts)->toBe(1);

    // The form shown again after the error keeps the same visit.
    $this->get(route('contact.show'))->assertSee('value="'.$session->uuid.'"', false);
    expect(ContactFormSession::query()->count())->toBe(1);

    $this->post(route('contact.store'), validEnquiry(['form_session' => $session->uuid]))->assertSessionHasNoErrors();

    $session->refresh();
    $message = ContactMessage::query()->sole();

    expect($session->submitted_at)->not->toBeNull()
        ->and($session->contact_message_id)->toBe($message->id)
        ->and(Lead::query()->sole()->contact_message_id)->toBe($message->id);
});

it('still saves the enquiry when the tracking id is missing or bogus', function () {
    $this->post(route('contact.store'), validEnquiry(['form_session' => 'not-a-uuid']))->assertSessionHasNoErrors();

    expect(ContactMessage::query()->count())->toBe(1);
});

it('names sources people recognise', function (?string $utmSource, ?string $utmMedium, ?string $referrer, array $expected) {
    expect(ContactAttribution::describe($utmSource, $utmMedium, $referrer))->toBe($expected);
})->with([
    'chatgpt tag' => ['chatgpt.com', null, null, ['ChatGPT', 'AI assistant']],
    'newsletter' => ['mailchimp', 'email', null, ['Mailchimp', 'Email']],
    'facebook ad' => ['facebook', 'paid_social', null, ['Facebook', 'Paid campaign']],
    'google search' => [null, null, 'https://www.google.com.ng/', ['Google', 'Search']],
    'mobile facebook' => [null, null, 'https://m.facebook.com/story', ['Facebook', 'Social']],
    'organic linkedin post' => ['linkedin', 'social', null, ['LinkedIn', 'Social']],
    'linkedin short link' => [null, null, 'https://lnkd.in/abc', ['LinkedIn', 'Social']],
    'twitter t.co' => [null, null, 'https://t.co/xyz', ['X (Twitter)', 'Social']],
    'other site' => [null, null, 'https://www.clutch.co/profile', ['clutch.co', 'Referral']],
    'not t.co' => [null, null, 'https://trust.co/', ['trust.co', 'Referral']],
    'direct' => [null, null, null, ['Direct', 'Direct']],
]);

it('reports the funnel, drop-off, friction and sources', function () {
    $base = ['device' => 'Desktop', 'is_bot' => false];
    $make = fn (array $attributes) => ContactFormSession::query()->create(['uuid' => (string) Str::uuid(), ...$base, ...$attributes]);
    $message = ContactMessage::query()->create(['name' => 'Ada Obi', 'email' => 'ada@example.test', 'topic' => 'Web Development', 'message' => '']);
    $lead = Lead::fromContactMessage($message);

    $make(['utm_source' => 'chatgpt.com', 'started_at' => now()->subMinutes(10), 'furthest_section' => 4, 'submit_attempts' => 1,
        'error_counts' => ['email' => 1], 'submitted_at' => now()->subMinutes(6), 'contact_message_id' => $message->id, 'entry_path' => '/single/web']);
    $abandoned = $make(['referrer' => 'https://www.google.com/', 'started_at' => now()->subHours(3), 'furthest_section' => 3, 'last_field' => 'previous_attempts',
        'error_counts' => ['previous_attempts' => 2], 'seconds_on_form' => 140, 'device' => 'Mobile']);
    $abandoned->forceFill(['updated_at' => now()->subHours(3)])->save();
    $make([]);
    $make(['is_bot' => true, 'started_at' => now()]);

    $response = $this->withSession(insightsAdmin())->get(route('admin.contact-insights.index'))->assertOk();

    $response->assertSeeInOrder(['Contact page views', '3', 'Started the form', '67%', 'Enquiries sent', '1'], false)
        ->assertSee('What they have tried')        // where people stop, and the rejected question
        ->assertSee('ChatGPT')->assertSee('AI assistant')
        ->assertSee('/single/web')
        ->assertSee('4m 00s')                        // time to send
        ->assertSee(route('admin.pipeline.show', $lead), false);
});

it('shows how a website lead found the site on the lead page', function () {
    $message = ContactMessage::query()->create(['name' => 'Ada', 'email' => 'ada@example.test', 'topic' => 'Web', 'message' => '']);
    ContactFormSession::query()->create(['uuid' => (string) Str::uuid(), 'device' => 'Mobile', 'utm_source' => 'instagram', 'utm_campaign' => 'launch',
        'landing_path' => '/', 'entry_path' => '/service', 'contact_message_id' => $message->id, 'started_at' => now()->subMinutes(3), 'submitted_at' => now()]);
    $lead = Lead::fromContactMessage($message);

    $this->withSession(insightsAdmin())->get(route('admin.pipeline.show', $lead))
        ->assertOk()
        ->assertSee('How they found us')
        ->assertSee('Instagram · Social')
        ->assertSee('/service')
        ->assertSee('3m 00s');
});

it('limits the report to staff who can see activity', function () {
    $staff = [config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true, 'admin_role' => 'subaccount'];

    $this->withSession([...$staff, 'admin_permissions' => ['invoices']])->get(route('admin.contact-insights.index'))->assertForbidden();
    $this->withSession([...$staff, 'admin_permissions' => ['activity']])->get(route('admin.contact-insights.index'))->assertOk();
});

it('explains the form tracking in the privacy policy', function () {
    $this->get(route('privacy.show'))->assertSee('how far through the form it got')->assertSee('Global Privacy Control');
});
