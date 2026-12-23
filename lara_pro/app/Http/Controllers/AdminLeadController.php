<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\Lead;
use App\Models\LeadNote;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\DashboardCharts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * The sales pipeline: every website enquiry and hand-entered lead, the stage it has
 * reached, what it is worth, and when someone next needs to get back to it.
 */
class AdminLeadController extends Controller
{
    private const CLOSED_LIMIT = 50;

    public function index(Request $request): View
    {
        $term = mb_substr(trim((string) $request->query('q')), 0, 80);
        $closedView = $request->query('closed') === 'lost' ? 'lost' : 'won';

        $open = $this->search(Lead::query()->open(), $term)
            ->with('owner:id,name')
            ->orderByRaw('next_follow_up_on is null')
            ->orderBy('next_follow_up_on')
            ->latest('id')
            ->get();

        $today = now()->startOfDay();
        $due = $open->filter(fn (Lead $lead): bool => $lead->next_follow_up_on !== null && $lead->next_follow_up_on->lte($today));

        $since = now()->subDays(90);
        $wonRecently = Lead::query()->where('stage', 'won')->where('closed_at', '>=', $since);
        $wonCount = (clone $wonRecently)->count();
        $lostCount = Lead::query()->where('stage', 'lost')->where('closed_at', '>=', $since)->count();

        return view('admin.pipeline.index', [
            'term' => $term,
            'columns' => collect(Lead::OPEN_STAGES)->mapWithKeys(fn (string $stage): array => [
                $stage => $open->where('stage', $stage)->values(),
            ]),
            'due' => $due->sortBy('next_follow_up_on')->values(),
            'closedView' => $closedView,
            'closed' => $this->search(Lead::query()->where('stage', $closedView), $term)
                ->with('client:id,name,company')
                ->latest('closed_at')
                ->limit(self::CLOSED_LIMIT)
                ->get(),
            'stats' => [
                'openCount' => $term === '' ? $open->count() : Lead::query()->open()->count(),
                'openValue' => (float) Lead::query()->open()->sum('value'),
                'forecast' => $this->weightedForecast(),
                'wonValue' => (float) (clone $wonRecently)->sum('value'),
                'wonCount' => $wonCount,
                'winRate' => $wonCount + $lostCount > 0 ? (int) round($wonCount / ($wonCount + $lostCount) * 100) : null,
            ],
            'charts' => app(DashboardCharts::class)->pipeline(),
            'unimportedCount' => $this->unimportedEnquiries()->count(),
            'owners' => $this->owners(),
            'currency' => Lead::currency(),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->to(route('admin.pipeline.index').'#new-lead');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateDetails($request);
        $data['stage'] = 'new';
        $data['next_follow_up_on'] ??= now()->toDateString();

        $lead = Lead::query()->create($data);
        $this->log($lead, 'Lead added from '.Str::lower($lead->sourceLabel()).'.');

        return redirect()->route('admin.pipeline.show', $lead)->with('status', $lead->displayName().' is in the pipeline.');
    }

    public function show(Lead $lead): View
    {
        $lead->load(['notes.user:id,name', 'contactMessage.formSession', 'client', 'owner:id,name']);

        return view('admin.pipeline.show', [
            'lead' => $lead,
            'owners' => $this->owners(),
            'currency' => Lead::currency(),
            'canProposals' => AdminAccess::can('proposals'),
            'canInvoices' => AdminAccess::can('invoices'),
        ]);
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $lead->update($this->validateDetails($request));

        return redirect()->route('admin.pipeline.show', $lead)->with('status', 'Lead details saved.');
    }

    public function updateStage(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(array_keys(Lead::STAGES))],
            'lost_reason' => ['nullable', 'string', 'max:255'],
            'redirect' => ['nullable', Rule::in(['board'])],
        ]);

        $from = $lead->stage;
        $to = $data['stage'];
        $back = ($data['redirect'] ?? null) === 'board'
            ? redirect()->to(url()->previous(route('admin.pipeline.index')))
            : redirect()->route('admin.pipeline.show', $lead);

        if ($from === $to && $to !== 'lost') {
            return $back;
        }

        $status = DB::transaction(function () use ($lead, $from, $to, $data): string {
            $attributes = ['stage' => $to];

            if (in_array($to, Lead::OPEN_STAGES, true)) {
                $attributes['closed_at'] = null;
                $attributes['lost_reason'] = null;
            } elseif ($from !== $to) {
                $attributes['closed_at'] = now();
                // Nothing left to chase once a deal is decided.
                $attributes['next_follow_up_on'] = null;
            }

            if ($to === 'lost') {
                $attributes['lost_reason'] = filled($data['lost_reason'] ?? null) ? trim($data['lost_reason']) : null;
            }

            $lead->update($attributes);

            if ($from === $to) {
                return 'Lost reason saved.';
            }

            $message = 'Moved from '.(Lead::STAGES[$from]['label'] ?? $from).' to '.$lead->stageLabel().'.';

            if ($to === 'lost' && $lead->lost_reason) {
                $message .= ' Reason: '.$lead->lost_reason;
            }

            if ($to === 'won') {
                $client = $this->clientFor($lead);
                $message .= ' Saved to clients as '.($client->company ?: $client->name).'.';
            }

            $this->log($lead, $message);

            return $to === 'won'
                ? 'Deal won with '.$lead->displayName().'. They are now on your client list.'
                : $lead->displayName().' moved to '.$lead->stageLabel().'.';
        });

        return $back->with('status', $status);
    }

    public function storeNote(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(LeadNote::KINDS))],
            'body' => ['required', 'string', 'max:5000'],
            'follow_up' => ['nullable', Rule::in(['keep', 'clear', 'date'])],
            'next_follow_up_on' => ['nullable', 'required_if:follow_up,date', 'date'],
        ]);

        $lead->notes()->create([
            'kind' => $data['kind'],
            'body' => trim($data['body']),
            'user_id' => AdminAccess::currentUser()?->id,
        ]);

        $attributes = [];

        match ($data['follow_up'] ?? 'keep') {
            'date' => $attributes['next_follow_up_on'] = $data['next_follow_up_on'],
            'clear' => $attributes['next_follow_up_on'] = null,
            default => null,
        };

        // Talking to a new lead is what "contacted" means, so save a click.
        if ($lead->stage === 'new' && $data['kind'] !== 'note') {
            $attributes['stage'] = 'contacted';
            $this->log($lead, 'Moved from New to Contacted after the first '.Str::lower(LeadNote::KINDS[$data['kind']]).'.');
        }

        // touch() saves the changes above and marks the lead as recently worked.
        $lead->fill($attributes)->touch();

        return redirect()->route('admin.pipeline.show', $lead)->with('status', LeadNote::KINDS[$data['kind']].' logged.');
    }

    public function snooze(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate(['days' => ['required', 'integer', Rule::in([1, 3, 7, 14])]]);

        abort_unless($lead->isOpen(), 422);

        $lead->update(['next_follow_up_on' => now()->addDays((int) $data['days'])->toDateString()]);

        return redirect()->to(url()->previous(route('admin.pipeline.index')))
            ->with('status', 'Follow-up for '.$lead->displayName().' moved to '.$lead->next_follow_up_on->format('l, M j').'.');
    }

    public function destroy(Lead $lead): RedirectResponse
    {
        $name = $lead->displayName();
        $lead->delete();

        return redirect()->route('admin.pipeline.index')->with('status', $name.' was removed from the pipeline.');
    }

    public function importEnquiries(): RedirectResponse
    {
        $count = 0;

        $this->unimportedEnquiries()->orderBy('id')->chunkById(100, function (Collection $messages) use (&$count): void {
            foreach ($messages as $message) {
                Lead::fromContactMessage($message);
                $count++;
            }
        });

        return redirect()->route('admin.pipeline.index')
            ->with('status', $count === 0 ? 'Every website enquiry is already in the pipeline.' : 'Added '.$count.' earlier website '.Str::plural('enquiry', $count).' to New. Those from the last 30 days are due for a reply; close older ones you no longer need.');
    }

    /** @return array<string, mixed> */
    private function validateDetails(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['nullable', 'string', 'max:50'],
            'source' => ['required', Rule::in(array_keys(Lead::SOURCES))],
            'service' => ['nullable', 'string', 'max:150'],
            'value' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'next_follow_up_on' => ['nullable', 'date'],
            'summary' => ['nullable', 'string', 'max:5000'],
            'owner_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);

        return collect($data)
            ->map(fn ($value) => is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value)
            ->all();
    }

    private function search(Builder $query, string $term): Builder
    {
        if ($term === '') {
            return $query;
        }

        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($term)).'%';

        return $query->where(function (Builder $inner) use ($pattern): void {
            foreach (['name', 'company', 'email', 'phone', 'service'] as $column) {
                $inner->orWhereRaw('LOWER('.$column.") LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }

    private function weightedForecast(): float
    {
        return (float) Lead::query()->open()->whereNotNull('value')->get(['stage', 'value'])
            ->sum(fn (Lead $lead): float => (float) $lead->value * $lead->probability() / 100);
    }

    /** Reuse a client already on file with the same email, so repeat business stays on one record. */
    private function clientFor(Lead $lead): Client
    {
        if ($lead->client) {
            return $lead->client;
        }

        $client = $lead->email
            ? Client::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($lead->email)])->first()
            : null;

        $client ??= Client::query()->create([
            'name' => $lead->name,
            'company' => $lead->company,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'notes' => $lead->service ? 'Won through the sales pipeline: '.$lead->service.'.' : 'Won through the sales pipeline.',
        ]);

        $lead->update(['client_id' => $client->id]);
        $lead->setRelation('client', $client);

        return $client;
    }

    private function unimportedEnquiries(): Builder
    {
        return ContactMessage::query()->whereNotIn('id', Lead::query()->whereNotNull('contact_message_id')->select('contact_message_id'));
    }

    private function owners(): Collection
    {
        return User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
    }

    private function log(Lead $lead, string $message): void
    {
        $lead->notes()->create([
            'kind' => 'system',
            'body' => $message,
            'user_id' => AdminAccess::currentUser()?->id,
        ]);
    }
}
