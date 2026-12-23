<?php

use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

uses(RefreshDatabase::class);

function pipelineAdmin(): array
{
    return [
        config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true,
        'admin_role' => 'admin',
    ];
}

function pipelineLead(array $overrides = []): Lead
{
    return Lead::query()->create(array_merge([
        'name' => 'Ada Obi',
        'company' => 'Obi Foods',
        'email' => 'ada@obifoods.test',
        'phone' => '08031234567',
        'source' => 'referral',
        'stage' => 'new',
        'value' => 2500000,
        'next_follow_up_on' => now()->toDateString(),
    ], $overrides));
}

it('turns a website enquiry into a lead due today', function () {
    config(['contact.delivery.enabled' => false, 'contact.turnstile.enabled' => false]);
    Cache::flush();

    $this->post(route('contact.store'), [
        'name' => 'Tunde Bello',
        'email' => 'tunde@example.test',
        'topic' => config('contact.topics')[0],
        'biggest_challenge' => 'Our website loses customers at checkout.',
        'problem_duration' => 'Six months',
        'previous_attempts' => 'A freelancer tried to fix it.',
        'message' => 'Can we talk this week?',
        'contact_context' => Crypt::encryptString(json_encode(['issued_at' => now()->subSeconds(5)->timestamp, 'nonce' => str_repeat('a', 32)])),
    ])->assertSessionHasNoErrors();

    $message = ContactMessage::query()->sole();
    $lead = Lead::query()->sole();

    expect($lead->contact_message_id)->toBe($message->id)
        ->and($lead->name)->toBe('Tunde Bello')
        ->and($lead->stage)->toBe('new')
        ->and($lead->source)->toBe('website')
        ->and($lead->followUpState())->toBe('today')
        ->and($lead->notes()->count())->toBe(1);
});

it('never creates two leads for one enquiry', function () {
    $message = ContactMessage::query()->create([
        'name' => 'Ngozi', 'email' => 'ngozi@example.test', 'topic' => 'Website', 'message' => 'Hello',
        'biggest_challenge' => 'Slow site', 'problem_duration' => 'A year', 'previous_attempts' => 'None',
    ]);

    Lead::fromContactMessage($message);
    Lead::fromContactMessage($message);

    expect(Lead::query()->count())->toBe(1);
});

it('imports earlier enquiries without flagging old ones as due', function () {
    $recent = ContactMessage::query()->create(['name' => 'Recent', 'email' => 'r@example.test', 'topic' => 'Website', 'message' => '']);
    $old = ContactMessage::query()->create(['name' => 'Old', 'email' => 'o@example.test', 'topic' => 'Website', 'message' => '']);
    $old->forceFill(['created_at' => now()->subMonths(4)])->save();

    $this->withSession(pipelineAdmin())->get(route('admin.pipeline.index'))
        ->assertOk()
        ->assertSee('2 earlier website enquiries');

    $this->withSession(pipelineAdmin())->post(route('admin.pipeline.import'))->assertRedirect(route('admin.pipeline.index'));

    expect(Lead::query()->where('contact_message_id', $recent->id)->sole()->next_follow_up_on?->toDateString())->toBe($recent->created_at->toDateString())
        ->and(Lead::query()->where('contact_message_id', $old->id)->sole()->next_follow_up_on)->toBeNull();

    $this->withSession(pipelineAdmin())->get(route('admin.pipeline.index'))->assertDontSee('arrived before the pipeline existed');
});

it('shows the board, due follow-ups and headline figures', function () {
    config(['luxury-quotes.brand.currency' => 'USD']);
    pipelineLead(['name' => 'Due Person', 'company' => null, 'next_follow_up_on' => now()->subDays(2)->toDateString()]);
    pipelineLead(['name' => 'Later Person', 'company' => null, 'stage' => 'proposal', 'value' => 1000000, 'next_follow_up_on' => now()->addWeek()->toDateString()]);

    $response = $this->withSession(pipelineAdmin())->get(route('admin.pipeline.index'))->assertOk();

    $response->assertSee('Due Person')->assertSee('Overdue by 2 days')->assertSee('Later Person')
        ->assertSee('$3,500,000', false)   // open pipeline
        ->assertSee('$850,000', false);    // 10% of 2.5m + 60% of 1m
});

it('adds a lead by hand and logs where it came from', function () {
    $this->withSession(pipelineAdmin())->post(route('admin.pipeline.store'), [
        'name' => 'Kemi Ade',
        'company' => 'Ade Logistics',
        'source' => 'referral',
        'value' => '4000000',
        'email' => '',
    ])->assertRedirect();

    $lead = Lead::query()->sole();

    expect($lead->company)->toBe('Ade Logistics')
        ->and($lead->email)->toBeNull()
        ->and($lead->next_follow_up_on->isToday())->toBeTrue()
        ->and($lead->notes()->sole()->body)->toContain('referral');
});

it('moves a new lead to contacted when a call is logged and sets the next follow-up', function () {
    $lead = pipelineLead();
    $next = now()->addDays(3)->toDateString();

    $this->withSession(pipelineAdmin())->post(route('admin.pipeline.notes.store', $lead), [
        'kind' => 'call',
        'body' => 'Discussed scope.',
        'follow_up' => 'date',
        'next_follow_up_on' => $next,
    ])->assertRedirect(route('admin.pipeline.show', $lead));

    $lead->refresh();

    expect($lead->stage)->toBe('contacted')
        ->and($lead->next_follow_up_on->toDateString())->toBe($next)
        ->and($lead->notes()->where('kind', 'call')->sole()->body)->toBe('Discussed scope.');
});

it('turns a won deal into a client, reusing one with the same email', function () {
    $existing = Client::query()->create(['name' => 'Ada', 'email' => 'ADA@obifoods.test']);
    $lead = pipelineLead(['stage' => 'negotiation']);

    $this->withSession(pipelineAdmin())->patch(route('admin.pipeline.stage', $lead), ['stage' => 'won'])
        ->assertSessionHas('status');

    $lead->refresh();

    expect($lead->stage)->toBe('won')
        ->and($lead->client_id)->toBe($existing->id)
        ->and($lead->closed_at)->not->toBeNull()
        ->and($lead->next_follow_up_on)->toBeNull()
        ->and(Client::query()->count())->toBe(1);

    $fresh = pipelineLead(['email' => 'new@client.test', 'company' => 'New Co']);
    $this->withSession(pipelineAdmin())->patch(route('admin.pipeline.stage', $fresh), ['stage' => 'won']);

    expect($fresh->refresh()->client->company)->toBe('New Co');
});

it('records why a deal was lost and clears it when reopened', function () {
    $lead = pipelineLead(['stage' => 'proposal']);

    $this->withSession(pipelineAdmin())->patch(route('admin.pipeline.stage', $lead), ['stage' => 'lost', 'lost_reason' => 'Budget too small']);
    expect($lead->refresh()->lost_reason)->toBe('Budget too small');

    $this->withSession(pipelineAdmin())->get(route('admin.pipeline.index', ['closed' => 'lost']))->assertSee('Budget too small');

    $this->withSession(pipelineAdmin())->patch(route('admin.pipeline.stage', $lead), ['stage' => 'qualified']);
    $lead->refresh();

    expect($lead->stage)->toBe('qualified')->and($lead->lost_reason)->toBeNull()->and($lead->closed_at)->toBeNull();
});

it('snoozes a follow-up', function () {
    $lead = pipelineLead();

    $this->withSession(pipelineAdmin())->patch(route('admin.pipeline.snooze', $lead), ['days' => 3])->assertRedirect();

    expect($lead->refresh()->next_follow_up_on->toDateString())->toBe(now()->addDays(3)->toDateString());
});

it('shows a lead with its enquiry answers and a WhatsApp link', function () {
    $message = ContactMessage::query()->create([
        'name' => 'Ifeoma', 'email' => 'ife@example.test', 'topic' => 'Mobile app', 'message' => 'Call me',
        'biggest_challenge' => 'Customers cannot book on mobile', 'problem_duration' => 'A year', 'previous_attempts' => 'Nothing yet',
    ]);
    $lead = Lead::fromContactMessage($message);
    $lead->update(['phone' => '0803 123 4567']);

    $this->withSession(pipelineAdmin())->get(route('admin.pipeline.show', $lead))
        ->assertOk()
        ->assertSee('Customers cannot book on mobile')
        ->assertSee('https://wa.me/2348031234567', false);
});

it('finds leads in the workspace search', function () {
    $lead = pipelineLead();

    $this->withSession(pipelineAdmin())->getJson(route('admin.search', ['q' => 'obi foods']))
        ->assertOk()
        ->assertJsonFragment(['type' => 'Lead', 'url' => route('admin.pipeline.show', $lead)]);
});

it('limits the pipeline to staff with the pipeline permission', function () {
    $lead = pipelineLead();
    $staff = fn (array $permissions) => [
        config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true,
        'admin_role' => 'subaccount',
        'admin_permissions' => $permissions,
    ];

    $this->withSession($staff(['invoices']))->get(route('admin.pipeline.index'))->assertForbidden();
    $this->withSession($staff(['invoices']))->delete(route('admin.pipeline.destroy', $lead))->assertForbidden();
    $this->withSession($staff(['pipeline']))->get(route('admin.pipeline.show', $lead))->assertOk();
});

it('lets owners be assigned from active staff', function () {
    $owner = User::query()->create(['name' => 'Sales Lead', 'email' => 'sales@turance.test', 'password' => 'secret-password', 'role' => 'subaccount', 'is_active' => true]);
    $lead = pipelineLead();

    $this->withSession(pipelineAdmin())->put(route('admin.pipeline.update', $lead), [
        'name' => $lead->name,
        'source' => 'referral',
        'owner_id' => $owner->id,
    ])->assertRedirect(route('admin.pipeline.show', $lead));

    expect($lead->refresh()->owner_id)->toBe($owner->id);
});
