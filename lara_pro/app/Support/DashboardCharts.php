<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\Lead;
use App\Models\LuxuryQuote;
use App\Models\PageVisit;
use App\Models\ProjectPaymentInvoice;
use App\Models\ProjectPaymentReceipt;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Data for the admin dashboard charts, in the shape admin/partials/chart.blade.php draws.
 * Every figure is read from saved records: an empty period stays empty.
 */
final class DashboardCharts
{
    /** @return list<array<string, mixed>> */
    public function overview(): array
    {
        return array_values(array_filter([
            $this->invoicedByMonth(),
            AdminAccess::can('pipeline') ? $this->pipelineByStage(route('admin.pipeline.index')) : null,
            AdminAccess::can('activity') ? $this->visitSources() : null,
        ]));
    }

    /** @return list<array<string, mixed>> */
    public function activity(): array
    {
        return array_values(array_filter([$this->busyHours(), $this->enquiriesByMonth()]));
    }

    /** @return list<array<string, mixed>> */
    public function insights(): array
    {
        return array_values(array_filter([
            $this->invoicedByMonth(),
            $this->valueByCategory(),
            $this->enquiryTopics(),
        ]));
    }

    /** @return list<array<string, mixed>> */
    public function pipeline(): array
    {
        return [$this->pipelineByStage(), $this->decidedByMonth(), $this->leadSources()];
    }

    /**
     * @param  Collection<int, Task>  $tasks  Tasks already narrowed by the page's filters.
     * @return list<array<string, mixed>>
     */
    public function projects(Collection $tasks): array
    {
        return [$this->taskFlow($tasks), $this->dueAhead($tasks), $this->workload($tasks)];
    }

    /**
     * @param  Collection<int, Task>  $tasks  Tasks already narrowed by the page's filters.
     * @return list<array<string, mixed>>
     */
    public function projectReports(Collection $tasks): array
    {
        return [$this->hoursByProject($tasks), $this->completedByMember($tasks)];
    }

    /** @return list<array<string, mixed>> */
    public function payments(): array
    {
        $currencies = ProjectPaymentInvoice::query()->select('currency')->selectRaw('COUNT(*) as total')
            ->groupBy('currency')->orderByDesc('total')->orderBy('currency')->pluck('total', 'currency');

        if ($currencies->isEmpty()) {
            return [];
        }

        // Amounts in different currencies cannot share an axis, so chart the one used most.
        $currency = (string) $currencies->keys()->first();
        $others = (int) $currencies->skip(1)->sum();
        $scope = $others > 0
            ? "{$currency} only. {$others} ".Str::plural('invoice', $others).' in other currencies not shown.'
            : null;
        $symbol = (new ProjectPaymentInvoice)->currencySymbol($currency);
        $money = fn (float $value): string => $symbol.number_format($value, fmod($value, 1.0) === 0.0 ? 0 : 2);

        $invoices = ProjectPaymentInvoice::query()->where('currency', $currency)->withReceivedTotal()->get();

        return [
            $this->invoicedAndCollected($invoices, $currency, $money, $symbol, $scope),
            $this->stillToCollect($invoices, $money, $scope),
        ];
    }

    private function invoicedByMonth(): ?array
    {
        if (! Schema::hasTable('luxury_quotes')) {
            return null;
        }

        $start = $this->monthStart(12);
        $days = $this->perDay(LuxuryQuote::query()->where('created_at', '>=', $start), 'created_at', 'COALESCE(SUM(investment_amount), 0)');
        $counts = $this->perDay(LuxuryQuote::query()->where('created_at', '>=', $start), 'created_at');
        $values = $this->intoMonths($days, $start, 12);
        $invoices = $this->intoMonths($counts, $start, 12);
        $money = fn (float $value): string => '$'.number_format($value);

        return $this->columns(
            key: 'invoiced-by-month',
            title: 'Invoiced by month',
            note: 'Value of invoices created, last 12 months',
            series: [['name' => 'Invoiced', 'tone' => 'gold']],
            rows: $this->monthRows($start, 12, fn (string $month): array => [$values[$month]], fn (string $month): string => $this->count((int) $invoices[$month], 'invoice')),
            format: $money,
            figure: $money(array_sum($values)),
            empty: 'Invoice totals appear here once an invoice is saved.',
            unit: '$',
        );
    }

    private function enquiriesByMonth(): ?array
    {
        if (! Schema::hasTable('contact_messages')) {
            return null;
        }

        $start = $this->monthStart(12);
        $months = $this->intoMonths($this->perDay(ContactMessage::query()->where('created_at', '>=', $start), 'created_at'), $start, 12);

        return $this->columns(
            key: 'enquiries-by-month',
            title: 'Enquiries by month',
            note: 'Contact form messages, last 12 months',
            series: [['name' => 'Enquiries', 'tone' => 'gold']],
            rows: $this->monthRows($start, 12, fn (string $month): array => [$months[$month]]),
            figure: number_format(array_sum($months)),
            empty: 'No enquiries in the last 12 months.',
        );
    }

    private function valueByCategory(): ?array
    {
        if (! Schema::hasTable('luxury_quotes')) {
            return null;
        }

        $rows = LuxuryQuote::query()->select('project_category')
            ->selectRaw('COALESCE(SUM(investment_amount), 0) as value, COUNT(*) as total')
            ->groupBy('project_category')->get()
            ->map(fn (LuxuryQuote $row): array => [
                'label' => $row->project_category ?: 'No category',
                'value' => (float) $row->value,
                'detail' => $this->count((int) $row->total, 'invoice'),
            ]);

        return $this->bars('value-by-category', 'Value by category', 'Invoice value, all time', $rows,
            'Categories appear once an invoice is saved.', fn (float $value): string => '$'.number_format($value));
    }

    private function enquiryTopics(): ?array
    {
        if (! Schema::hasTable('contact_messages')) {
            return null;
        }

        $rows = ContactMessage::query()->select('topic')->selectRaw('COUNT(*) as total')
            ->where('created_at', '>=', $this->monthStart(12))
            ->groupBy('topic')->get()
            ->map(fn (ContactMessage $row): array => ['label' => $row->topic ?: 'No topic given', 'value' => (int) $row->total]);

        return $this->bars('enquiry-topics', 'What people ask about', 'Contact form topics, last 12 months', $rows, 'No enquiries in the last 12 months.');
    }

    private function visitSources(): ?array
    {
        if (! Schema::hasTable('page_visits')) {
            return null;
        }

        $own = collect([request()->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)])
            ->filter()->map(fn (string $host): string => $this->bareHost($host))->unique()->all();
        $sources = [];

        $referrers = $this->peopleVisits(30)->select('referrer')->selectRaw('COUNT(*) as total')->groupBy('referrer')->toBase()->cursor();

        foreach ($referrers as $row) {
            $host = filled($row->referrer) ? parse_url((string) $row->referrer, PHP_URL_HOST) : null;

            // A click from one of our pages to another is not an arrival.
            if (is_string($host) && in_array($this->bareHost($host), $own, true)) {
                continue;
            }

            $label = is_string($host) && $host !== '' ? ContactAttribution::describe(null, null, (string) $row->referrer)[0] : 'Direct or unknown';
            $sources[$label] = ($sources[$label] ?? 0) + (int) $row->total;
        }

        return $this->bars('visit-sources', 'Where visits come from', 'Arrivals from outside the site, last 30 days, bots left out',
            collect($sources)->map(fn (int $total, string $label): array => ['label' => $label, 'value' => $total])->values(),
            'No outside visits in the last 30 days.', link: [route('admin.visits.index'), 'Website visits']);
    }

    private function busyHours(): ?array
    {
        if (! Schema::hasTable('page_visits')) {
            return null;
        }

        $date = $this->dayExpression('created_at');
        $hour = match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%H', created_at) AS INTEGER)",
            'pgsql' => 'EXTRACT(HOUR FROM created_at)',
            'sqlsrv' => 'DATEPART(hour, created_at)',
            default => 'HOUR(created_at)',
        };
        $grid = array_fill(0, 7, array_fill(0, 12, 0));

        $slots = $this->peopleVisits(90)->selectRaw("$date as day, $hour as hour, COUNT(*) as total")
            ->groupByRaw("$date, $hour")->toBase()->cursor();

        foreach ($slots as $row) {
            $grid[Carbon::parse($row->day)->dayOfWeekIso - 1][intdiv((int) $row->hour, 2)] += (int) $row->total;
        }

        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $span = fn (int $slot): string => sprintf('%02d:00–%02d:00', $slot * 2, $slot * 2 + 2);
        $max = max(array_map('max', $grid));
        $peak = null;

        foreach ($grid as $day => $slots) {
            foreach ($slots as $slot => $total) {
                if ($max > 0 && $total === $max && $peak === null) {
                    $peak = Str::substr($days[$day], 0, 3).' '.$span($slot);
                }
            }
        }

        return [
            'type' => 'heat',
            'key' => 'busy-hours',
            'title' => 'When people visit',
            'note' => 'Page views by weekday and time (UTC), last 90 days, bots left out',
            'figure' => $peak,
            'figureLabel' => 'Busiest',
            'slots' => array_map($span, range(0, 11)),
            'rows' => array_map(fn (string $label, array $values): array => ['label' => $label, 'values' => $values], $days, $grid),
            'max' => $max,
            'isEmpty' => $max === 0,
            'empty' => 'No visits in the last 90 days.',
            'wide' => true,
        ];
    }

    private function pipelineByStage(?string $url = null): array
    {
        $totals = Lead::query()->open()->select('stage')->selectRaw('COUNT(*) as total, COALESCE(SUM(value), 0) as value')
            ->groupBy('stage')->toBase()->get()->keyBy('stage');

        $rows = collect(Lead::OPEN_STAGES)->map(fn (string $stage): array => [
            'label' => Lead::STAGES[$stage]['label'],
            'value' => (float) ($totals[$stage]->value ?? 0),
            'detail' => $this->count((int) ($totals[$stage]->total ?? 0), 'lead'),
        ]);

        return $this->bars('pipeline-by-stage', 'Open pipeline by stage', 'Value of open leads at each stage', $rows,
            $totals->isEmpty() ? 'No open leads yet.' : 'Add a value to your open leads to see where the money sits.',
            fn (float $value): string => Lead::money($value), ranked: false, link: $url ? [$url, 'Pipeline'] : null);
    }

    private function decidedByMonth(): array
    {
        $start = $this->monthStart(6);
        $decided = fn (string $stage): array => $this->intoMonths(
            $this->perDay(Lead::query()->where('stage', $stage)->where('closed_at', '>=', $start), 'closed_at'), $start, 6);
        $won = $decided('won');
        $lost = $decided('lost');

        return $this->columns(
            key: 'won-and-lost',
            title: 'Won and lost',
            note: 'Deals decided each month, last 6 months',
            series: [['name' => 'Won', 'tone' => 'gold'], ['name' => 'Lost', 'tone' => 'plain']],
            rows: $this->monthRows($start, 6, fn (string $month): array => [$won[$month], $lost[$month]]),
            empty: 'Shows once a deal is won or lost.',
        );
    }

    private function leadSources(): array
    {
        $rows = Lead::query()->select('source')
            ->selectRaw("COUNT(*) as total, SUM(CASE WHEN stage = 'won' THEN 1 ELSE 0 END) as won")
            ->where('created_at', '>=', $this->monthStart(12))
            ->groupBy('source')->toBase()->get()
            ->map(fn (object $row): array => [
                'label' => Lead::SOURCES[$row->source] ?? Str::headline((string) $row->source),
                'value' => (int) $row->total,
                'detail' => number_format((int) $row->won).' won',
            ]);

        return $this->bars('lead-sources', 'Where leads come from', 'Leads added, last 12 months', $rows, 'No leads in the last 12 months.');
    }

    /** @param Collection<int, Task> $tasks */
    private function taskFlow(Collection $tasks): array
    {
        $start = now()->startOfWeek(Carbon::MONDAY)->subWeeks(7);
        $rows = [];

        foreach (range(0, 7) as $offset) {
            $from = $start->copy()->addWeeks($offset);
            $to = $from->copy()->addWeek();
            $within = fn (?Carbon $date): bool => $date !== null && $date->gte($from) && $date->lt($to);
            $rows[] = [
                'label' => $from->format('M j'),
                'full' => 'Week of '.$from->format('j F Y'),
                'values' => [
                    $tasks->filter(fn (Task $task): bool => $within($task->completed_at))->count(),
                    $tasks->filter(fn (Task $task): bool => $within($task->created_at))->count(),
                ],
                'detail' => null,
            ];
        }

        return $this->columns(
            key: 'task-flow',
            title: 'Completed and added',
            note: 'Tasks per week, last 8 weeks',
            series: [['name' => 'Completed', 'tone' => 'gold'], ['name' => 'Added', 'tone' => 'plain']],
            rows: $rows,
            empty: 'No tasks added or completed in the last 8 weeks.',
        );
    }

    /** @param Collection<int, Task> $tasks */
    private function dueAhead(Collection $tasks): array
    {
        $open = $tasks->whereNull('completed_at');
        $today = today();
        $thisWeek = $today->copy()->endOfWeek(Carbon::SUNDAY);
        $nextWeek = $thisWeek->copy()->addWeek();
        $bucket = fn (Task $task): string => match (true) {
            $task->due_on === null => 'No date',
            $task->due_on->lt($today) => 'Overdue',
            $task->due_on->lte($thisWeek) => 'This week',
            $task->due_on->lte($nextWeek) => 'Next week',
            default => 'Later',
        };
        $counts = $open->countBy($bucket);

        $rows = collect(['Overdue', 'This week', 'Next week', 'Later', 'No date'])->map(fn (string $label): array => [
            'label' => $label,
            'value' => (int) ($counts[$label] ?? 0),
            'tone' => $label === 'Overdue' ? 'danger' : 'gold',
        ]);

        return $this->bars('due-ahead', 'What is due', 'Open tasks by due date', $rows, 'No open tasks in this view.', ranked: false);
    }

    /** @param Collection<int, Task> $tasks */
    private function workload(Collection $tasks): array
    {
        $rows = $tasks->whereNull('completed_at')->groupBy(fn (Task $task): string => (string) ($task->assignee_id ?? ''))
            ->map(function (Collection $group): array {
                $overdue = $group->filter(fn (Task $task): bool => $task->is_overdue)->count();
                $hours = round((float) $group->sum('estimated_hours'), 1);

                return [
                    'label' => $group->first()->assignee?->name ?? 'Unassigned',
                    'value' => $group->count(),
                    'detail' => collect([$overdue > 0 ? "{$overdue} overdue" : null, $hours > 0 ? "{$hours} estimated hours" : null])->filter()->implode(', ') ?: null,
                ];
            })->values();

        return $this->bars('workload', 'Team workload', 'Open tasks per person', $rows, 'No open tasks in this view.');
    }

    /** @param Collection<int, Task> $tasks */
    private function hoursByProject(Collection $tasks): array
    {
        $minutes = TimeEntry::query()->whereIn('task_id', $tasks->modelKeys() ?: [0])
            ->select('task_id')->selectRaw('SUM(minutes) as total')->groupBy('task_id')->pluck('total', 'task_id');

        $rows = $tasks->groupBy('project_id')->map(fn (Collection $group): array => [
            'label' => (string) $group->first()->project?->project_number,
            'full' => (string) $group->first()->project?->name,
            'values' => [
                round($group->sum(fn (Task $task): float => (float) ($minutes[$task->id] ?? 0)) / 60, 1),
                round((float) $group->sum('estimated_hours'), 1),
            ],
            'detail' => null,
        ])->filter(fn (array $row): bool => array_sum($row['values']) > 0)
            ->sortByDesc(fn (array $row): float => max($row['values']))->take(6)->values()->all();

        return $this->columns(
            key: 'hours-by-project',
            title: 'Logged against estimated hours',
            note: 'The six projects with the most hours in this view',
            series: [['name' => 'Logged', 'tone' => 'gold'], ['name' => 'Estimated', 'tone' => 'plain']],
            rows: $rows,
            format: fn (float $value): string => rtrim(rtrim(number_format($value, 1), '0'), '.').' h',
            empty: 'Add estimates or log time on tasks to compare them here.',
        );
    }

    /** @param Collection<int, Task> $tasks */
    private function completedByMember(Collection $tasks): array
    {
        $rows = $tasks->whereNotNull('completed_at')->groupBy(fn (Task $task): string => (string) ($task->assignee_id ?? ''))
            ->map(fn (Collection $group): array => ['label' => $group->first()->assignee?->name ?? 'Unassigned', 'value' => $group->count()])
            ->values();

        return $this->bars('completed-by-member', 'Completed by team member', 'Useful for workload conversations, not performance scoring.', $rows, 'No completed tasks in this view.');
    }

    /** @param Collection<int, ProjectPaymentInvoice> $invoices */
    private function invoicedAndCollected(Collection $invoices, string $currency, \Closure $money, string $symbol, ?string $scope): array
    {
        $start = $this->monthStart(12);
        $sum = fn (Collection $amounts): array => $this->intoMonths($amounts, $start, 12);

        $invoiced = $sum($invoices->groupBy(fn (ProjectPaymentInvoice $invoice): string => $invoice->issue_date->toDateString())
            ->map(fn (Collection $group): float => (float) $group->sum('total_amount')));

        $collected = $this->perDay(
            ProjectPaymentReceipt::query()->whereNotNull('project_payment_invoice_id')
                ->whereIn('payment_type', ProjectPaymentReceipt::CLIENT_PAYMENT_TYPES)
                ->where('currency', $currency)->where('paid_on', '>=', $start->toDateString()),
            'paid_on', 'SUM(amount)');

        // An invoice can be marked paid without a receipt: count what its receipts do not cover.
        foreach ($invoices->filter(fn (ProjectPaymentInvoice $invoice): bool => $invoice->isPaid()) as $invoice) {
            $day = $invoice->paid_at->toDateString();
            $collected[$day] = (float) ($collected[$day] ?? 0) + max(0, (float) $invoice->total_amount - $invoice->amountReceived());
        }

        $collected = $sum($collected);

        return $this->columns(
            key: 'invoiced-and-collected',
            title: 'Collected against invoiced',
            note: trim('By month, last 12 months. '.$scope),
            series: [['name' => 'Collected', 'tone' => 'gold'], ['name' => 'Invoiced', 'tone' => 'plain']],
            rows: $this->monthRows($start, 12, fn (string $month): array => [$collected[$month], $invoiced[$month]]),
            format: $money,
            empty: 'Nothing invoiced or collected in the last 12 months.',
            unit: $symbol,
        );
    }

    /** @param Collection<int, ProjectPaymentInvoice> $invoices */
    private function stillToCollect(Collection $invoices, \Closure $money, ?string $scope): array
    {
        $rows = $invoices->filter(fn (ProjectPaymentInvoice $invoice): bool => $invoice->amountOutstanding() > 0)
            ->groupBy(fn (ProjectPaymentInvoice $invoice): string => $invoice->client_company ?: $invoice->client_name ?: 'Unnamed client')
            ->map(fn (Collection $group, string $client): array => [
                'label' => $client,
                'value' => $group->sum(fn (ProjectPaymentInvoice $invoice): float => $invoice->amountOutstanding()),
                'detail' => $this->count($group->count(), 'open invoice'),
            ])->values();

        return $this->bars('still-to-collect', 'Still to collect', trim('By client, after part payments. '.$scope), $rows, 'Every invoice is settled.', $money);
    }

    /**
     * @param  list<array{name: string, tone: string}>  $series
     * @param  list<array{label: string, full: string, values: list<float|int>, detail: string|null}>  $rows
     */
    private function columns(string $key, string $title, string $note, array $series, array $rows, string $empty, ?\Closure $format = null, ?string $figure = null, string $unit = ''): array
    {
        $format ??= fn (float $value): string => number_format($value);
        $peak = $rows === [] ? 0 : max(array_map(fn (array $row): float => (float) max($row['values']), $rows));
        [$max, $step] = $this->scale($peak);

        return [
            'type' => 'columns',
            'key' => $key,
            'title' => $title,
            'note' => $note,
            'figure' => $peak > 0 ? $figure : null,
            'series' => $series,
            'rows' => array_map(fn (array $row): array => $row + ['texts' => array_map(fn ($value): string => $format((float) $value), $row['values'])], $rows),
            'max' => $max,
            'ticks' => array_map(fn (int $index): array => ['at' => $index * $step / $max * 100, 'text' => $unit.$this->tick($index * $step, $max)], range(0, (int) round($max / $step))),
            'isEmpty' => $peak <= 0,
            'empty' => $empty,
            'wide' => true,
        ];
    }

    /**
     * @param  Collection<int, array{label: string, value: float|int, detail?: string|null, tone?: string}>  $rows
     * @param  array{0: string, 1: string}|null  $link
     */
    private function bars(string $key, string $title, string $note, Collection $rows, string $empty, ?\Closure $format = null, bool $ranked = true, ?array $link = null): array
    {
        $format ??= fn (float $value): string => number_format($value);
        $total = (float) $rows->sum('value');

        if ($ranked) {
            $rows = $rows->filter(fn (array $row): bool => $row['value'] > 0)->sortByDesc('value')->values();

            // Six bars at most: the tail is still counted, as one row.
            if ($rows->count() > 6) {
                $tail = $rows->slice(5);
                $rows = $rows->take(5)->push([
                    'label' => 'Everything else',
                    'value' => $tail->sum('value'),
                    'detail' => $tail->count().' more',
                    'tone' => 'plain',
                ]);
            }
        }

        $max = max(1, (float) $rows->max('value'));

        return [
            'type' => 'bars',
            'key' => $key,
            'title' => $title,
            'note' => $note,
            'link' => $link,
            'rows' => $rows->map(fn (array $row): array => [
                'label' => $row['label'],
                'text' => $format((float) $row['value']),
                'width' => round($row['value'] / $max * 100, 2),
                'share' => $total > 0 ? round($row['value'] / $total * 100).'%' : '0%',
                'detail' => $row['detail'] ?? null,
                'tone' => $row['tone'] ?? 'gold',
            ])->values()->all(),
            'isEmpty' => $total <= 0,
            'empty' => $empty,
            'wide' => false,
        ];
    }

    private function peopleVisits(int $days): Builder
    {
        return app(VisitAnalytics::class)->query([
            'start' => now()->subDays($days - 1)->toDateString(),
            'end' => now()->toDateString(),
            'path' => '', 'page_group' => '', 'device' => '', 'traffic' => 'people',
        ]);
    }

    /** @return Collection<string, float> totals keyed by Y-m-d */
    private function perDay(Builder $query, string $column, string $aggregate = 'COUNT(*)'): Collection
    {
        $day = $this->dayExpression($column);

        return $query->selectRaw("$day as day, $aggregate as total")->groupByRaw($day)->toBase()->get()
            ->mapWithKeys(fn (object $row): array => [substr((string) $row->day, 0, 10) => (float) $row->total]);
    }

    private function dayExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlsrv' ? "CONVERT(date, $column)" : "DATE($column)";
    }

    /**
     * @param  Collection<string, float>  $days
     * @return array<string, float> every month in the range, keyed by Y-m
     */
    private function intoMonths(Collection $days, Carbon $start, int $months): array
    {
        $totals = [];

        foreach (range(0, $months - 1) as $offset) {
            $totals[$start->copy()->addMonths($offset)->format('Y-m')] = 0.0;
        }

        foreach ($days as $day => $total) {
            $month = substr((string) $day, 0, 7);

            if (isset($totals[$month])) {
                $totals[$month] += (float) $total;
            }
        }

        return $totals;
    }

    /** @return list<array{label: string, full: string, values: list<float|int>, detail: string|null}> */
    private function monthRows(Carbon $start, int $months, \Closure $values, ?\Closure $detail = null): array
    {
        return array_map(function (int $offset) use ($start, $values, $detail): array {
            $month = $start->copy()->addMonths($offset);
            $key = $month->format('Y-m');

            return ['label' => $month->format('M'), 'full' => $month->format('F Y'), 'values' => $values($key), 'detail' => $detail ? $detail($key) : null];
        }, range(0, $months - 1));
    }

    private function monthStart(int $months): Carbon
    {
        return now()->startOfMonth()->subMonths($months - 1);
    }

    /** @return array{0: float, 1: float} axis ceiling and step, on round numbers */
    private function scale(float $peak): array
    {
        if ($peak <= 4) {
            $max = max(1, (int) ceil($peak));

            return [(float) $max, 1.0];
        }

        $rough = $peak / 4;
        $power = 10 ** floor(log10($rough));
        $step = collect([1, 2, 2.5, 5, 10])->map(fn (float $factor): float => $factor * $power)
            ->first(fn (float $step): bool => $step >= $rough && ($step >= 10 || fmod($step, 1.0) === 0.0)) ?? 10 * $power;

        return [ceil($peak / $step) * $step, $step];
    }

    private function tick(float $value, float $max): string
    {
        [$divisor, $suffix] = match (true) {
            $max >= 1_000_000 => [1_000_000, 'M'],
            $max >= 10_000 => [1_000, 'K'],
            default => [1, ''],
        };

        return $value == 0.0 ? '0' : rtrim(rtrim(number_format($value / $divisor, 1), '0'), '.').$suffix;
    }

    private function bareHost(string $host): string
    {
        return Str::lower(preg_replace('/^www\./i', '', $host));
    }

    private function count(int $count, string $noun): string
    {
        return number_format($count).' '.Str::plural($noun, $count);
    }
}
