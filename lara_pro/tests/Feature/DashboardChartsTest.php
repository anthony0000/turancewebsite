<?php

use App\Models\ContactMessage;
use App\Models\Lead;
use App\Models\LuxuryQuote;
use App\Models\PageVisit;
use App\Models\Project;
use App\Models\ProjectPaymentInvoice;
use App\Models\ProjectPaymentReceipt;
use App\Models\Task;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\DashboardCharts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Carbon::setTestNow('2026-12-23 12:00:00');
    config(['app.url' => 'https://www.studio.test']);
});

afterEach(fn () => Carbon::setTestNow());

function chartSession(string $role = AdminAccess::ROLE_ADMIN, array $permissions = []): array
{
    $user = User::factory()->create(['role' => $role, 'permissions' => $permissions, 'is_active' => true]);

    return [
        config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated') => true,
        'admin_user_id' => $user->id,
        'admin_user_name' => $user->name,
        'admin_role' => $role,
        'admin_permissions' => $permissions,
        'luxury_quote_admin_email' => $user->email,
    ];
}

function chart(array $charts, string $key): array
{
    return collect($charts)->firstWhere('key', $key);
}

function chartQuote(float $amount, string $createdAt, string $category = 'Website'): void
{
    static $number = 0;
    $number++;
    LuxuryQuote::query()->forceCreate([
        'quote_number' => 'TT-CHART-'.$number, 'template' => 'obsidian', 'project_category' => $category,
        'company_name' => 'Client '.$number, 'recipient_name' => 'Nora', 'project_title' => 'Work',
        'executive_summary' => 'Summary', 'investment_amount' => $amount, 'timeline' => '4 weeks', 'valid_until' => '2027-01-31', 'scope_items' => [], 'outcomes' => [], 'milestones' => [],
        'created_at' => $createdAt, 'updated_at' => $createdAt,
    ]);
}

function chartPayment(Project $project, array $attributes): ProjectPaymentInvoice
{
    static $number = 0;
    $number++;

    return ProjectPaymentInvoice::query()->create($attributes + [
        'project_id' => $project->id, 'invoice_number' => 'TT-PAY-'.$number, 'status' => 'unpaid',
        'issue_date' => '2026-12-01', 'client_company' => 'Harbor', 'client_name' => 'Ada',
        'project_title' => 'Portal', 'description' => 'Work', 'payment_description' => 'Milestone',
        'currency' => 'USD', 'local_currency' => 'NGN', 'contract_value' => 1000, 'completion_percentage' => 100,
        'subtotal_amount' => 1000, 'tax_rate' => 0, 'tax_amount' => 0, 'total_amount' => 1000, 'exchange_rate' => 1400,
    ]);
}

it('totals invoices into calendar months and leaves quiet months empty', function () {
    chartQuote(300, '2026-12-31 00:00:00');
    chartQuote(200, '2026-12-01 00:00:00');
    chartQuote(150, '2026-01-01 00:00:00', 'Branding');
    chartQuote(999, '2025-12-31 23:59:59');

    $charts = app(DashboardCharts::class)->insights();
    $months = chart($charts, 'invoiced-by-month');

    expect($months['rows'])->toHaveCount(12)
        ->and($months['rows'][0]['full'])->toBe('January 2026')
        ->and($months['rows'][0]['values'])->toBe([150.0])
        ->and($months['rows'][5]['values'])->toBe([0.0])
        ->and($months['rows'][11]['values'])->toBe([500.0])
        ->and($months['rows'][11]['detail'])->toBe('2 invoices')
        ->and($months['figure'])->toBe('$650');

    expect(chart($charts, 'value-by-category')['rows'][0])->toMatchArray(['label' => 'Website', 'text' => '$1,499']);
});

it('reports the open pipeline, decided deals and lead sources', function () {
    foreach ([['new', 100, null], ['proposal', 400, null], ['proposal', 500, null], ['won', 700, '2026-12-02'], ['lost', 50, '2026-11-30']] as [$stage, $value, $closed]) {
        Lead::query()->create(['name' => 'Ada', 'source' => 'referral', 'stage' => $stage, 'value' => $value, 'closed_at' => $closed]);
    }

    $charts = app(DashboardCharts::class)->pipeline();
    $stages = collect(chart($charts, 'pipeline-by-stage')['rows'])->keyBy('label');
    $decided = chart($charts, 'won-and-lost')['rows'];

    expect($stages->keys()->all())->toBe(['New', 'Contacted', 'Qualified', 'Proposal sent', 'Negotiating'])
        ->and($stages['Proposal sent'])->toMatchArray(['text' => '$900', 'share' => '90%', 'detail' => '2 leads'])
        ->and($decided[5]['values'])->toBe([1.0, 0.0])
        ->and($decided[4]['values'])->toBe([0.0, 1.0])
        ->and(chart($charts, 'lead-sources')['rows'][0])->toMatchArray(['label' => 'Referral', 'text' => '5', 'detail' => '1 won']);
});

it('counts arrivals from outside the site and leaves bots out', function () {
    $visit = fn (?string $referrer, string $agent = 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0', string $at = '2026-12-21 09:30:00') => PageVisit::query()->forceCreate([
        'path' => '/', 'route_name' => 'home', 'page_group' => 'Home', 'session_id' => 'a', 'user_agent' => $agent,
        'referrer' => $referrer, 'created_at' => $at, 'updated_at' => $at,
    ]);
    $visit('https://www.google.com/');
    $visit('https://google.com.ng/search?q=x');
    $visit(null);
    $visit('https://studio.test/contact');
    $visit('https://google.com/', 'Googlebot/2.1');

    $this->withSession(chartSession());
    $this->get(route('admin.quotes.index'))->assertOk()->assertViewHas('charts', function (array $charts): bool {
        $rows = collect(chart($charts, 'visit-sources')['rows'])->pluck('text', 'label');

        return $rows->all() === ['Google' => '2', 'Direct or unknown' => '1'];
    });

    $heat = chart(app(DashboardCharts::class)->activity(), 'busy-hours');
    expect($heat['rows'][0]['values'][4])->toBe(4)->and($heat['figure'])->toBe('Mon 08:00–10:00');
});

it('charts one currency and counts payments with and without receipts once', function () {
    $project = Project::query()->create(['project_number' => 'PAY', 'name' => 'Portal', 'status' => 'active']);
    $partPaid = chartPayment($project, []);
    $paid = chartPayment($project, ['status' => 'paid', 'paid_at' => '2026-11-10', 'issue_date' => '2026-11-01']);
    chartPayment($project, ['currency' => 'EUR']);

    foreach ([[$partPaid, 250, '2026-12-05'], [$paid, 400, '2026-11-08']] as [$invoice, $amount, $day]) {
        ProjectPaymentReceipt::query()->forceCreate([
            'project_id' => $project->id, 'project_payment_invoice_id' => $invoice->id, 'payment_type' => 'project_part_payment',
            'amount' => $amount, 'currency' => 'USD', 'paid_on' => $day, 'receipt_path' => 'x.pdf', 'receipt_original_name' => 'x.pdf',
        ]);
    }

    $charts = app(DashboardCharts::class)->payments();
    $months = chart($charts, 'invoiced-and-collected');

    expect($months['rows'][10]['values'])->toBe([1000.0, 1000.0])
        ->and($months['rows'][11]['values'])->toBe([250.0, 1000.0])
        ->and($months['note'])->toContain('USD only. 1 invoice in other currencies not shown.')
        ->and(chart($charts, 'still-to-collect')['rows'][0])->toMatchArray(['label' => 'Harbor', 'text' => '$750']);
});

it('follows the project filters and groups tasks by due date', function () {
    $session = chartSession();
    $projects = collect(['ONE', 'TWO'])->map(fn (string $key) => Project::query()->create(['project_number' => $key, 'name' => $key, 'status' => 'active']));
    foreach (['2026-12-20', '2026-12-23', '2026-12-27', '2026-12-28', '2027-02-01', null] as $index => $due) {
        Task::query()->create(['project_id' => $projects[0]->id, 'task_number' => $index + 1, 'title' => 'Task', 'type' => 'task', 'status' => 'to_do', 'priority' => 'medium', 'due_on' => $due]);
    }
    Task::query()->create(['project_id' => $projects[1]->id, 'task_number' => 1, 'title' => 'Done', 'type' => 'task', 'status' => 'completed', 'priority' => 'medium', 'completed_at' => now()]);

    $this->withSession($session)->get(route('admin.project-management.dashboard', ['project_id' => $projects[0]->id]))
        ->assertOk()->assertSee('What is due')
        ->assertViewHas('charts', fn (array $charts): bool => collect(chart($charts, 'due-ahead')['rows'])->pluck('text', 'label')->all() === [
            'Overdue' => '1', 'This week' => '2', 'Next week' => '1', 'Later' => '1', 'No date' => '1',
        ] && end(chart($charts, 'task-flow')['rows'])['values'] === [0, 6]);

    $this->withSession($session)->get(route('admin.project-management.reports'))->assertOk()->assertSee('Completed by team member');
});

it('shows honest empty states and hides charts staff have no access to', function () {
    $this->withSession(chartSession());
    foreach (['admin.quotes.index', 'admin.quotes.activity', 'admin.quotes.insights', 'admin.pipeline.index', 'admin.project-payments.index', 'admin.project-management.dashboard'] as $route) {
        $this->get(route($route))->assertOk();
    }
    $this->get(route('admin.quotes.index'))->assertSee('Invoice totals appear here once an invoice is saved.');

    $this->flushSession();
    $this->withSession(chartSession(AdminAccess::ROLE_SUBACCOUNT, ['invoices']))->get(route('admin.quotes.index'))
        ->assertOk()->assertSee('Invoiced by month')->assertDontSee('Open pipeline by stage')->assertDontSee('Where visits come from');
});

it('escapes names in charts and folds a long tail into one row', function () {
    foreach (range(1, 8) as $index) {
        ContactMessage::query()->create(['name' => 'A', 'email' => 'a@example.test', 'topic' => $index === 1 ? '<script>x</script>' : 'Topic '.$index, 'message' => '']);
    }

    expect(chart(app(DashboardCharts::class)->insights(), 'enquiry-topics')['rows'])->toHaveCount(6);
    $this->withSession(chartSession())->get(route('admin.quotes.insights'))->assertOk()
        ->assertSee('Everything else')->assertDontSee('<script>x</script>', false);
});
