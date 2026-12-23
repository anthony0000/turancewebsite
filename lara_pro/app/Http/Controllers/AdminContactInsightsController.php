<?php

namespace App\Http\Controllers;

use App\Models\ContactFormSession;
use App\Models\Lead;
use App\Support\AdminAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

/**
 * The contact page funnel: who opened the form, how far they got, where they stopped,
 * which questions tripped them up, and which sources turn into enquiries.
 */
class AdminContactInsightsController extends Controller
{
    private const PERIODS = [7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '1 year'];

    public function index(Request $request): View
    {
        $period = (int) ($request->validate(['period' => ['nullable', Rule::in(array_keys(self::PERIODS))]])['period'] ?? 30);
        $ready = Schema::hasTable('contact_form_sessions');
        $start = today()->subDays($period - 1);

        $sessions = $ready ? $this->sessionsBetween($start, now()) : collect();
        $previous = $ready ? $this->sessionsBetween($start->copy()->subDays($period), $start->copy()->subSecond()) : collect();

        return view('admin.contact-insights.index', [
            'ready' => $ready,
            'period' => $period,
            'periods' => self::PERIODS,
            'summary' => $this->summary($sessions),
            'previousSummary' => $this->summary($previous),
            'funnel' => $this->funnel($sessions),
            'dropOff' => $this->dropOff($sessions),
            'fieldErrors' => $this->fieldErrors($sessions),
            'sources' => $this->breakdown($sessions, fn (ContactFormSession $s): string => $s->source()[0], 12, withChannel: true),
            'channels' => $this->breakdown($sessions, fn (ContactFormSession $s): string => $s->source()[1], 10),
            'campaigns' => $this->breakdown($sessions->filter(fn (ContactFormSession $s): bool => filled($s->utm_campaign)), fn (ContactFormSession $s): string => (string) $s->utm_campaign, 10),
            'entryPages' => $this->breakdown($sessions, fn (ContactFormSession $s): string => $s->entry_path ?: 'Arrived on the contact page', 10),
            'devices' => $this->breakdown($sessions, fn (ContactFormSession $s): string => $s->device, 5),
            'recent' => $this->recent($sessions),
            'canPipeline' => AdminAccess::can('pipeline'),
        ]);
    }

    private function sessionsBetween($from, $to): Collection
    {
        return ContactFormSession::query()->human()
            ->whereBetween('created_at', [$from, $to])
            ->get(['id', 'referrer', 'entry_path', 'utm_source', 'utm_medium', 'utm_campaign', 'device', 'started_at', 'furthest_section',
                'last_field', 'fields_completed', 'error_counts', 'submit_attempts', 'seconds_on_form', 'submitted_at', 'contact_message_id', 'created_at', 'updated_at']);
    }

    /** @return array<string, int|float|null> */
    private function summary(Collection $sessions): array
    {
        $views = $sessions->count();
        $started = $sessions->whereNotNull('started_at')->count();
        $sent = $sessions->whereNotNull('submitted_at')->count();

        return [
            'views' => $views,
            'started' => $started,
            'sent' => $sent,
            'abandoned' => $this->abandoned($sessions)->count(),
            'startRate' => $this->rate($started, $views),
            'completionRate' => $this->rate($sent, $started),
            'conversionRate' => $this->rate($sent, $views),
            'medianToSend' => $this->median($sessions->map->secondsToSubmit()->filter(fn ($s) => $s !== null)),
            'medianBeforeLeaving' => $this->median($this->abandoned($sessions)->pluck('seconds_on_form')->filter()),
        ];
    }

    /** @return list<array{label: string, count: int, share: ?float, lost: int}> */
    private function funnel(Collection $sessions): array
    {
        $steps = [
            'Opened the contact page' => fn () => true,
            'Started the form' => fn (ContactFormSession $s) => $s->started_at !== null,
            'Reached “Your project”' => fn (ContactFormSession $s) => $s->submitted_at || $s->furthest_section >= 2,
            'Reached “Your challenge”' => fn (ContactFormSession $s) => $s->submitted_at || $s->furthest_section >= 3,
            'Pressed send' => fn (ContactFormSession $s) => $s->submitted_at || $s->submit_attempts > 0,
            'Enquiry sent' => fn (ContactFormSession $s) => $s->submitted_at !== null,
        ];

        $views = max(1, $sessions->count());
        $previous = null;

        return collect($steps)->map(function (callable $test, string $label) use ($sessions, $views, &$previous): array {
            $count = $sessions->filter($test)->count();
            $row = ['label' => $label, 'count' => $count, 'share' => $sessions->isEmpty() ? null : $count / $views * 100, 'lost' => $previous === null ? 0 : max(0, $previous - $count)];
            $previous = $count;

            return $row;
        })->values()->all();
    }

    /** Started but never sent, and quiet long enough that the visitor has clearly gone. */
    private function abandoned(Collection $sessions): Collection
    {
        $cutoff = now()->subMinutes(ContactFormSession::ABANDON_AFTER_MINUTES);

        return $sessions->filter(fn (ContactFormSession $s): bool => $s->started_at && ! $s->submitted_at && $s->updated_at->lt($cutoff));
    }

    /** @return list<array{field: string, label: string, count: int, share: float}> */
    private function dropOff(Collection $sessions): array
    {
        $abandoned = $this->abandoned($sessions);
        $total = max(1, $abandoned->count());

        return $abandoned->groupBy(fn (ContactFormSession $s): string => (string) $s->last_field)
            ->map(fn (Collection $group, string $field): array => [
                'field' => $field,
                'label' => ContactFormSession::fieldLabel($field ?: null),
                'count' => $group->count(),
                'share' => $group->count() / $total * 100,
            ])
            ->sortByDesc('count')->values()->all();
    }

    /** @return list<array{label: string, errors: int, sessions: int, recovered: int}> */
    private function fieldErrors(Collection $sessions): array
    {
        $rows = [];

        foreach ($sessions as $session) {
            foreach ($session->error_counts ?? [] as $field => $count) {
                if (! isset(ContactFormSession::FIELDS[$field]) || $count < 1) {
                    continue;
                }

                $rows[$field] ??= ['label' => ContactFormSession::fieldLabel($field), 'errors' => 0, 'sessions' => 0, 'recovered' => 0];
                $rows[$field]['errors'] += (int) $count;
                $rows[$field]['sessions']++;
                $rows[$field]['recovered'] += $session->submitted_at ? 1 : 0;
            }
        }

        return collect($rows)->sortByDesc('sessions')->values()->all();
    }

    /** @return list<array{label: string, channel?: string, views: int, started: int, sent: int, rate: ?float}> */
    private function breakdown(Collection $sessions, callable $key, int $limit, bool $withChannel = false): array
    {
        return $sessions->groupBy($key)
            ->map(function (Collection $group, string $label) use ($withChannel): array {
                $row = [
                    'label' => $label,
                    'views' => $group->count(),
                    'started' => $group->whereNotNull('started_at')->count(),
                    'sent' => $group->whereNotNull('submitted_at')->count(),
                ];
                $row['rate'] = $this->rate($row['sent'], $row['views']);

                if ($withChannel) {
                    $row['channel'] = $group->first()->source()[1];
                }

                return $row;
            })
            ->sortBy([['sent', 'desc'], ['views', 'desc']])
            ->take($limit)->values()->all();
    }

    private function recent(Collection $sessions): Collection
    {
        $sent = $sessions->whereNotNull('submitted_at')->sortByDesc('submitted_at')->take(10)->values();
        $sent->load('contactMessage:id,name,email,topic');
        $leads = Lead::query()->whereIn('contact_message_id', $sent->pluck('contact_message_id')->filter())->get(['id', 'contact_message_id', 'stage'])->keyBy('contact_message_id');

        return $sent->map(fn (ContactFormSession $s): array => [
            'session' => $s,
            'lead' => $leads->get($s->contact_message_id),
        ]);
    }

    private function rate(int $part, int $whole): ?float
    {
        return $whole > 0 ? $part / $whole * 100 : null;
    }

    private function median(Collection $values): ?int
    {
        $sorted = $values->map(fn ($v) => (int) $v)->sort()->values();
        $count = $sorted->count();

        if ($count === 0) {
            return null;
        }

        $middle = intdiv($count, 2);

        return $count % 2 ? $sorted[$middle] : (int) round(($sorted[$middle - 1] + $sorted[$middle]) / 2);
    }
}
