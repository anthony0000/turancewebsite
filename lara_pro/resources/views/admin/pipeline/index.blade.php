@extends('admin.layouts.app')

@section('title', 'Sales pipeline | Admin')

@php
    $money = fn ($value) => \App\Models\Lead::money($value);
    $openTotal = $columns->sum(fn ($leads) => $leads->count());
    $topics = config('contact.topics', []);
@endphp

@section('content')
    <section class="panel hero-banner">
        <div>
            <p>Every website enquiry lands here automatically. Add leads from referrals, calls and meetings too, set when to get back to each one, and move them along until the deal is won or lost.</p>
        </div>
        <div class="hero-callout pl-stats">
            <div class="callout-card"><span class="metric-label">Open pipeline</span><strong>{{ $money($stats['openValue']) }}</strong><p>{{ number_format($stats['openCount']) }} open {{ \Illuminate\Support\Str::plural('lead', $stats['openCount']) }}.</p></div>
            <div class="callout-card"><span class="metric-label">Weighted forecast</span><strong>{{ $money($stats['forecast']) }}</strong><p>Each deal counted by how far it has got.</p></div>
            <div class="callout-card"><span class="metric-label">Won, last 90 days</span><strong>{{ $money($stats['wonValue']) }}</strong><p>{{ number_format($stats['wonCount']) }} {{ \Illuminate\Support\Str::plural('deal', $stats['wonCount']) }} closed.</p></div>
            <div class="callout-card"><span class="metric-label">Win rate, last 90 days</span><strong>{{ $stats['winRate'] === null ? '—' : $stats['winRate'].'%' }}</strong><p>{{ $stats['winRate'] === null ? 'Shows once a deal is won or lost.' : 'Of the deals decided.' }}</p></div>
        </div>
    </section>

    @if ($unimportedCount > 0)
        <div class="pl-import">
            <p><strong>{{ number_format($unimportedCount) }} earlier website {{ \Illuminate\Support\Str::plural('enquiry', $unimportedCount) }}</strong> arrived before the pipeline existed and {{ $unimportedCount === 1 ? 'is' : 'are' }} not in it yet.</p>
            <form method="post" action="{{ route('admin.pipeline.import') }}">
                @csrf
                <button class="ghost-button" type="submit">Add {{ $unimportedCount === 1 ? 'it' : 'them' }} to the pipeline</button>
            </form>
        </div>
    @endif

    <div class="pl-top">
        <section class="panel panel-padded" aria-labelledby="pl-due-title">
            <div class="panel-head">
                <span class="eyebrow">Today</span>
                <h2 id="pl-due-title">Follow-ups due</h2>
                <p>Leads whose follow-up date is today or has passed. Log what happened on the lead, or push the date back.</p>
            </div>

            @if ($due->isEmpty())
                <div class="pl-empty">
                    <h3>You’re up to date</h3>
                    <p>{{ $openTotal > 0 ? 'No follow-ups are due. The board below shows when each open lead is next due.' : 'New website enquiries will appear here on the day they arrive.' }}</p>
                </div>
            @else
                <ul class="pl-due">
                    @foreach ($due as $lead)
                        <li class="pl-due__row pl-due__row--{{ $lead->followUpState() }}">
                            <a class="pl-due__name" href="{{ route('admin.pipeline.show', $lead) }}">
                                <strong>{{ $lead->displayName() }}</strong>
                                <span>{{ collect([$lead->company ? $lead->name : null, $lead->stageLabel(), $lead->value ? $money($lead->value) : null])->filter()->implode(' · ') }}</span>
                            </a>
                            <span class="pl-due__when">{{ $lead->followUpLabel() }}</span>
                            <div class="pl-due__actions">
                                <a class="ghost-button" href="{{ route('admin.pipeline.show', $lead) }}#log">Log update</a>
                                <form method="post" action="{{ route('admin.pipeline.snooze', $lead) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="days" value="3">
                                    <button class="pl-text-button" type="submit" title="Move the follow-up three days from today">+3 days</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel panel-padded pl-new" id="new-lead" aria-labelledby="pl-new-title">
            <div class="panel-head">
                <span class="eyebrow">New lead</span>
                <h2 id="pl-new-title">Add a lead</h2>
                <p>For anyone who didn’t come through the website form.</p>
            </div>
            <form class="pl-form" method="post" action="{{ route('admin.pipeline.store') }}">
                @csrf
                <div class="pl-row">
                    <div class="field">
                        <label for="pl-name">Contact name</label>
                        <input id="pl-name" type="text" name="name" value="{{ old('name') }}" maxlength="150" required>
                    </div>
                    <div class="field">
                        <label for="pl-company">Company <span class="pl-optional">optional</span></label>
                        <input id="pl-company" type="text" name="company" value="{{ old('company') }}" maxlength="150">
                    </div>
                </div>
                <div class="pl-row">
                    <div class="field">
                        <label for="pl-email">Email <span class="pl-optional">optional</span></label>
                        <input id="pl-email" type="email" name="email" value="{{ old('email') }}" maxlength="191">
                    </div>
                    <div class="field">
                        <label for="pl-phone">Phone <span class="pl-optional">optional</span></label>
                        <input id="pl-phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="50">
                    </div>
                </div>
                <div class="pl-row">
                    <div class="field">
                        <label for="pl-source">Came from</label>
                        <select id="pl-source" name="source" required>
                            @foreach (\App\Models\Lead::SOURCES as $key => $label)
                                @continue($key === 'website')
                                <option value="{{ $key }}" @selected(old('source', 'referral') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="pl-value">Value ({{ $currency }}) <span class="pl-optional">optional</span></label>
                        <input id="pl-value" type="number" name="value" value="{{ old('value') }}" min="0" step="any" inputmode="decimal">
                    </div>
                </div>
                <div class="field">
                    <label for="pl-service">What they need <span class="pl-optional">optional</span></label>
                    <input id="pl-service" type="text" name="service" value="{{ old('service') }}" maxlength="150" list="pl-topics" placeholder="Website, mobile app, branding…">
                    <datalist id="pl-topics">@foreach ($topics as $topic)<option value="{{ $topic }}">@endforeach</datalist>
                </div>
                <div class="field">
                    <label for="pl-summary">Notes <span class="pl-optional">optional</span></label>
                    <textarea id="pl-summary" name="summary" rows="3" maxlength="5000" placeholder="Who referred them, budget, timing…">{{ old('summary') }}</textarea>
                </div>
                <div class="pl-row">
                    <div class="field">
                        <label for="pl-follow">First follow-up</label>
                        <input id="pl-follow" type="date" name="next_follow_up_on" value="{{ old('next_follow_up_on', now()->toDateString()) }}">
                    </div>
                    <div class="field">
                        <label for="pl-owner">Owner <span class="pl-optional">optional</span></label>
                        <select id="pl-owner" name="owner_id">
                            <option value="">Unassigned</option>
                            @foreach ($owners as $owner)
                                <option value="{{ $owner->id }}" @selected((string) old('owner_id') === (string) $owner->id)>{{ $owner->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button class="button" type="submit">Add to pipeline</button>
            </form>
        </section>
    </div>

    @include('admin.partials.charts')

    <section class="pl-board-wrap" aria-labelledby="pl-board-title">
        <div class="pl-board-head">
            <div>
                <h2 id="pl-board-title">Open deals</h2>
                <p>{{ $term !== '' ? number_format($openTotal).' open '.\Illuminate\Support\Str::plural('lead', $openTotal).' match “'.$term.'”.' : 'Change a lead’s stage from its card, or open it to log calls and notes.' }}</p>
            </div>
            <form class="pl-search" method="get" action="{{ route('admin.pipeline.index') }}" role="search">
                <input type="search" name="q" value="{{ $term }}" placeholder="Search name, company, email…" aria-label="Search leads">
                @if ($closedView === 'lost')<input type="hidden" name="closed" value="lost">@endif
                <button class="ghost-button" type="submit">Search</button>
                @if ($term !== '')<a class="pl-text-button" href="{{ route('admin.pipeline.index') }}">Clear</a>@endif
            </form>
        </div>

        <div class="pl-board">
            @foreach ($columns as $stage => $leads)
                <div class="pl-col" aria-label="{{ \App\Models\Lead::STAGES[$stage]['label'] }}">
                    <div class="pl-col__head">
                        <h3>{{ \App\Models\Lead::STAGES[$stage]['label'] }} <span>{{ $leads->count() }}</span></h3>
                        <small>{{ $leads->sum('value') > 0 ? $money($leads->sum('value')) : '' }}</small>
                    </div>
                    @forelse ($leads as $lead)
                        @php $state = $lead->followUpState(); @endphp
                        <article class="pl-card">
                            <a class="pl-card__link" href="{{ route('admin.pipeline.show', $lead) }}">
                                <strong>{{ $lead->displayName() }}</strong>
                                @if ($lead->company || $lead->service)
                                    <span>{{ collect([$lead->company ? $lead->name : null, $lead->service])->filter()->implode(' · ') }}</span>
                                @endif
                            </a>
                            <div class="pl-card__meta">
                                <span class="pl-card__value">{{ $lead->value ? $money($lead->value) : 'No value yet' }}</span>
                                @if ($state)
                                    <span class="pl-when pl-when--{{ $state }}">{{ $state === 'upcoming' ? $lead->next_follow_up_on->format('M j') : ($state === 'today' ? 'Today' : 'Overdue') }}</span>
                                @endif
                            </div>
                            <form class="pl-card__stage" method="post" action="{{ route('admin.pipeline.stage', $lead) }}" data-pl-stage>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="redirect" value="board">
                                <input type="hidden" name="lost_reason" value="">
                                <label class="pl-visually-hidden" for="pl-stage-{{ $lead->id }}">Stage for {{ $lead->displayName() }}</label>
                                <select id="pl-stage-{{ $lead->id }}" name="stage">
                                    @foreach (\App\Models\Lead::STAGES as $key => $meta)
                                        <option value="{{ $key }}" @selected($lead->stage === $key)>{{ in_array($key, ['won', 'lost'], true) ? 'Mark as '.strtolower($meta['label']) : $meta['label'] }}</option>
                                    @endforeach
                                </select>
                                <noscript><button class="pl-text-button" type="submit">Move</button></noscript>
                            </form>
                        </article>
                    @empty
                        <p class="pl-col__empty">None</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>

    <section class="panel panel-padded pl-closed" aria-labelledby="pl-closed-title">
        <div class="pl-closed__head">
            <div class="panel-head">
                <span class="eyebrow">History</span>
                <h2 id="pl-closed-title">Decided deals</h2>
            </div>
            <nav class="pl-tabs" aria-label="Decided deals">
                @foreach (['won' => 'Won', 'lost' => 'Lost'] as $key => $label)
                    <a href="{{ route('admin.pipeline.index', array_filter(['closed' => $key === 'lost' ? 'lost' : null, 'q' => $term ?: null])) }}#pl-closed-title" @if ($closedView === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        @if ($closed->isEmpty())
            <p class="pl-muted">{{ $closedView === 'won' ? 'Won deals will be listed here, and each one is added to your clients.' : 'Lost deals and the reasons you give will be listed here, so you can spot patterns.' }}</p>
        @else
            <div class="table-wrap">
                <table class="quote-table">
                    <thead>
                        <tr>
                            <th scope="col">Lead</th>
                            <th scope="col">Value</th>
                            <th scope="col">{{ $closedView === 'won' ? 'Won' : 'Lost' }}</th>
                            <th scope="col">{{ $closedView === 'won' ? 'Client record' : 'Reason' }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($closed as $lead)
                            <tr>
                                <td><a class="pl-table-lead" href="{{ route('admin.pipeline.show', $lead) }}"><strong>{{ $lead->displayName() }}</strong><small>{{ $lead->sourceLabel() }}</small></a></td>
                                <td>{{ $lead->value ? $money($lead->value) : '—' }}</td>
                                <td>{{ $lead->closed_at?->format('M j, Y') ?? '—' }}</td>
                                <td>{{ $closedView === 'won' ? ($lead->client ? ($lead->client->company ?: $lead->client->name) : '—') : ($lead->lost_reason ?: 'No reason given') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <script>
        (() => {
            document.querySelectorAll('[data-pl-stage] select').forEach((select) => {
                const original = select.value;
                select.addEventListener('change', () => {
                    const form = select.form;
                    if (select.value === 'lost') {
                        const reason = window.prompt('Why was this deal lost? (optional; it helps you spot patterns)');
                        if (reason === null) {
                            select.value = original;
                            return;
                        }
                        form.elements.lost_reason.value = reason;
                    }
                    select.disabled = true;
                    // A disabled field is not sent, so carry its value in a hidden one.
                    const carry = document.createElement('input');
                    carry.type = 'hidden';
                    carry.name = 'stage';
                    carry.value = select.value;
                    form.appendChild(carry);
                    form.submit();
                });
            });
        })();
    </script>
@endsection

@push('styles')
<style>
@layer admin-base {
    .pl-visually-hidden { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .pl-optional { color: var(--icon); font-weight: 500; }
    .pl-muted { margin: 0; color: var(--muted); font-size: 14px; }
    .pl-text-button { padding: 0; border: 0; background: none; color: var(--gold-ink); font: 600 13px/1.4 var(--font-sans); cursor: pointer; text-decoration: none; }
    .pl-text-button:hover { color: light-dark(#5E440C, #DCBE89); }

    .pl-import { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 24px; margin-top: 24px; padding: 14px 18px; border: 1px solid var(--tint-line); border-radius: var(--radius-lg); background: var(--warn-bg); }
    .pl-import p { margin: 0; color: var(--warn-ink); font-size: 14px; }
    .pl-import strong { color: var(--ink); }

    .pl-top { display: grid; grid-template-columns: minmax(0, 1fr) minmax(320px, 420px); gap: 24px; align-items: start; margin-top: 24px; }

    .pl-empty { padding: 20px; border: 1px dashed var(--line-strong); border-radius: var(--radius-md); }
    .pl-empty h3 { margin: 0; font-size: 15px; }
    .pl-empty p { margin: 4px 0 0; color: var(--muted); font-size: 13px; }

    .pl-due { margin: 0; padding: 0; list-style: none; }
    .pl-due__row { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: center; gap: 16px; padding: 12px 0; border-bottom: 1px solid var(--line-soft); }
    .pl-due__row:first-child { padding-top: 0; }
    .pl-due__row:last-child { padding-bottom: 0; border-bottom: 0; }
    .pl-due__name { display: grid; gap: 2px; min-width: 0; }
    .pl-due__name strong { overflow: hidden; color: var(--ink); font-size: 15px; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
    .pl-due__name:hover strong { color: var(--gold-ink); }
    .pl-due__name span { overflow: hidden; color: var(--muted); font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
    .pl-due__when { color: var(--warn-ink); font-size: 13px; font-weight: 600; white-space: nowrap; }
    .pl-due__row--overdue .pl-due__when { color: var(--danger); }
    .pl-due__actions { display: flex; align-items: center; gap: 14px; }

    .pl-new { scroll-margin-top: 24px; }
    .pl-form { display: grid; gap: 14px; }
    .pl-form .field { display: grid; margin: 0; }
    .pl-form .field :is(input, select, textarea) { width: 100%; }
    .pl-form textarea { resize: vertical; }
    .pl-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; }

    .pl-board-wrap { margin-top: 32px; }
    .pl-board-head { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 12px 24px; margin-bottom: 16px; }
    .pl-board-head h2 { margin: 0; font-size: 17px; font-weight: 700; }
    .pl-board-head p { margin: 4px 0 0; color: var(--muted); font-size: 13px; }
    .pl-search { display: flex; align-items: center; gap: 8px; }
    .pl-search input { width: 260px; min-width: 0; }
    .pl-search .ghost-button { flex: none; white-space: nowrap; }

    .pl-board { position: relative; display: grid; grid-template-columns: repeat(5, minmax(200px, 1fr)); gap: 12px; overflow-x: auto; padding-bottom: 6px; }
    .pl-col { display: flex; flex-direction: column; gap: 8px; min-width: 0; padding: 12px; border: 1px solid var(--line-soft); border-radius: var(--radius-lg); background: var(--tint); }
    .pl-col__head { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; padding: 2px 2px 6px; }
    .pl-col__head h3 { margin: 0; font-size: 13px; font-weight: 700; }
    .pl-col__head h3 span { margin-left: 4px; color: var(--icon); font-weight: 600; }
    .pl-col__head small { color: var(--muted); font-size: 12px; font-weight: 600; }
    .pl-col__empty { margin: 0; padding: 14px 4px; color: var(--icon); font-size: 13px; text-align: center; }

    .pl-card { display: grid; gap: 10px; padding: 12px; border: 1px solid var(--line); border-radius: var(--radius-md); background: var(--card); box-shadow: var(--shadow); }
    .pl-card__link { display: grid; gap: 2px; min-width: 0; }
    .pl-card__link strong { color: var(--ink); font-size: 14px; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere; }
    .pl-card__link:hover strong { color: var(--gold-ink); }
    .pl-card__link span { color: var(--muted); font-size: 12px; line-height: 1.4; }
    .pl-card__meta { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .pl-card__value { color: var(--soft); font-size: 13px; font-weight: 600; }
    .pl-when { padding: 2px 7px; border-radius: 6px; background: light-dark(#F1EEE8, #292520); color: var(--soft); font-size: 11px; font-weight: 700; white-space: nowrap; }
    .pl-when--today { background: var(--warn-bg); color: var(--warn-ink); }
    .pl-when--overdue { background: var(--danger-bg); color: var(--danger); }

    .pl-closed { margin-top: 32px; }
    .pl-closed__head { display: flex; flex-wrap: wrap; align-items: start; justify-content: space-between; gap: 12px; }
    .pl-tabs { display: flex; gap: 4px; padding: 4px; border-radius: var(--radius-md); background: var(--bg); }
    .pl-tabs a { padding: 6px 14px; border-radius: var(--radius-sm); color: var(--muted); font-size: 13px; font-weight: 700; }
    .pl-tabs a[aria-current="page"] { background: var(--card); box-shadow: 0 1px 3px light-dark(rgba(23, 21, 15, .12), rgba(0, 0, 0, 0.31)); color: var(--ink); }
    .pl-table-lead { display: grid; gap: 2px; }
    .pl-table-lead small { color: var(--muted); font-size: 12px; }
    .pl-table-lead:hover strong { color: var(--gold-ink); }

    @media (max-width: 1100px) {
        .pl-top { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 640px) {
        .pl-row { grid-template-columns: minmax(0, 1fr); }
        .pl-due__row { grid-template-columns: minmax(0, 1fr); gap: 6px; }
        .pl-search { width: 100%; }
        .pl-search input { flex: 1; width: auto; }
    }
}

/* Unlayered, like admin-classic.css, because these deliberately adjust its shared parts. */
/* On wide screens, a basis wide enough that the figures take their own row under the introduction.
   Kept out of narrow screens, where the header becomes a column and a basis would set its height. */
@media (min-width: 1101px) {
    .is-admin .admin-main .hero-callout.pl-stats { flex-basis: 720px; grid-template-columns: repeat(4, minmax(0, 1fr)); }
}
.is-admin .admin-main .pl-due__actions .ghost-button { min-height: 34px; padding: 6px 12px; font-size: 13px; }
.is-admin .admin-main .pl-new:target { box-shadow: 0 0 0 2px var(--sand); }
.is-admin .admin-main .pl-card .pl-card__stage select:not([multiple]) { width: 100%; min-height: 32px; padding-top: 5px; padding-bottom: 5px; background-color: var(--tint); color: var(--soft); font-size: 12px; font-weight: 600; }
</style>
@endpush
