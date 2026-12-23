@extends('admin.layouts.app')

@section('title', $lead->displayName().' | Sales pipeline | Admin')

@php
    $money = fn ($value) => \App\Models\Lead::money($value);
    $state = $lead->followUpState();
    $whatsapp = $lead->whatsappNumber();
    $enquiry = $lead->contactMessage;
    $isDue = in_array($state, ['today', 'overdue'], true);
    $suggestedDate = now()->addDays(3)->toDateString();
    $followUpChoice = old('follow_up', $lead->isOpen() && ($isDue || ! $lead->next_follow_up_on) ? 'date' : 'keep');
    $stageOptions = \App\Models\Lead::STAGES;
    // Won fills every step; lost shows none, since the deal stopped somewhere we don't record.
    $reachedIndex = match ($lead->stage) {
        'won' => count(\App\Models\Lead::OPEN_STAGES),
        'lost' => -1,
        default => (int) array_search($lead->stage, \App\Models\Lead::OPEN_STAGES, true),
    };
@endphp

@section('content')
    <section class="panel hero-banner pl-lead-head">
        <div>
            <a class="pl-back" href="{{ route('admin.pipeline.index') }}">← Pipeline</a>
            <h2>{{ $lead->displayName() }}</h2>
            <p class="pl-lead-sub">
                <span class="status-pill pl-stage pl-stage--{{ $lead->stage }}">{{ $lead->stageLabel() }}</span>
                @if ($lead->company)<span>{{ $lead->name }}</span>@endif
                <span>{{ $lead->value ? $money($lead->value) : 'No value set' }}</span>
                <span>{{ $lead->sourceLabel() }}</span>
                @if ($state)<span class="pl-when-text pl-when-text--{{ $state }}">{{ $lead->followUpLabel() }}</span>@endif
            </p>
            <div class="hero-actions">
                @if ($lead->email)<a class="ghost-button" href="mailto:{{ $lead->email }}">Email {{ $lead->email }}</a>@endif
                @if ($whatsapp)<a class="ghost-button" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">WhatsApp</a>@endif
                @if ($lead->phone)<a class="ghost-button" href="tel:{{ preg_replace('/[^\d+]/', '', $lead->phone) }}">Call {{ $lead->phone }}</a>@endif
                @if ($canProposals && $lead->isOpen())<a class="ghost-button" href="{{ route('admin.proposals.index') }}">Write a proposal</a>@endif
                @if ($canInvoices && $lead->stage !== 'lost')<a class="ghost-button" href="{{ route('admin.quotes.create') }}">Create an invoice</a>@endif
            </div>
        </div>
    </section>

    <div class="pl-lead">
        <div class="pl-lead__main">
            @if ($lead->isOpen())
                <section class="panel panel-padded" id="log" aria-labelledby="pl-log-title">
                    <div class="panel-head">
                        <span class="eyebrow">Log</span>
                        <h2 id="pl-log-title">Record an update</h2>
                        <p>Note a call, email or meeting and set when to follow up next. Logging any contact with a new lead moves it to Contacted.</p>
                    </div>
                    <form class="pl-form" method="post" action="{{ route('admin.pipeline.notes.store', $lead) }}">
                        @csrf
                        <div class="pl-kinds" role="radiogroup" aria-label="Type of update">
                            @foreach (\App\Models\LeadNote::KINDS as $key => $label)
                                <label><input type="radio" name="kind" value="{{ $key }}" @checked(old('kind', 'call') === $key)> <span>{{ $label }}</span></label>
                            @endforeach
                        </div>
                        <div class="field">
                            <label for="pl-body">What happened</label>
                            <textarea id="pl-body" name="body" rows="4" maxlength="5000" required placeholder="Spoke with them about scope and timing. They want a quote by Friday.">{{ old('body') }}</textarea>
                        </div>
                        <div class="pl-follow" data-pl-follow>
                            <div class="field">
                                <label for="pl-follow-choice">Next follow-up</label>
                                <select id="pl-follow-choice" name="follow_up" data-pl-follow-choice>
                                    <option value="keep" @selected($followUpChoice === 'keep')>Keep {{ $lead->next_follow_up_on ? $lead->next_follow_up_on->format('D, M j') : 'with no date' }}</option>
                                    <option value="date" @selected($followUpChoice === 'date')>Set a date</option>
                                    <option value="clear" @selected($followUpChoice === 'clear')>No further follow-up</option>
                                </select>
                            </div>
                            <div class="field" data-pl-follow-date @if ($followUpChoice !== 'date') hidden @endif>
                                <label for="pl-follow-date">Date</label>
                                <input id="pl-follow-date" type="date" name="next_follow_up_on" value="{{ old('next_follow_up_on', $suggestedDate) }}" min="{{ now()->toDateString() }}">
                                <div class="pl-chips">
                                    @foreach (['Tomorrow' => 1, '3 days' => 3, '1 week' => 7, '2 weeks' => 14] as $label => $days)
                                        <button type="button" data-pl-date="{{ now()->addDays($days)->toDateString() }}">{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div><button class="button" type="submit">Save update</button></div>
                    </form>
                </section>
            @endif

            <section class="panel panel-padded" aria-labelledby="pl-history-title">
                <div class="panel-head">
                    <span class="eyebrow">Timeline</span>
                    <h2 id="pl-history-title">History</h2>
                </div>
                @if ($lead->notes->isEmpty())
                    <p class="pl-muted">Nothing logged yet.</p>
                @else
                    <ol class="pl-timeline">
                        @foreach ($lead->notes as $note)
                            <li class="pl-timeline__item{{ $note->kind === 'system' ? ' pl-timeline__item--system' : '' }}">
                                <div class="pl-timeline__meta">
                                    @if ($note->kind !== 'system')<strong>{{ $note->kindLabel() }}</strong>@endif
                                    <span>{{ $note->user?->name ? $note->user->name.' · ' : '' }}<time datetime="{{ $note->created_at?->toIso8601String() }}" title="{{ $note->created_at?->format('M j, Y g:i A') }}">{{ $note->created_at?->diffForHumans() }}</time></span>
                                </div>
                                <p>{!! nl2br(e($note->body)) !!}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <aside class="pl-lead__side">
            <section class="panel panel-padded" aria-labelledby="pl-stage-title">
                <div class="panel-head">
                    <span class="eyebrow">Stage</span>
                    <h2 id="pl-stage-title">Where this deal stands</h2>
                </div>
                <ol class="pl-steps" aria-label="Pipeline stages">
                    @foreach (\App\Models\Lead::OPEN_STAGES as $index => $stage)
                        <li class="{{ $index <= $reachedIndex ? 'is-reached' : '' }}{{ $lead->stage === $stage ? ' is-current' : '' }}">{{ $stageOptions[$stage]['label'] }}</li>
                    @endforeach
                </ol>
                <form class="pl-form" method="post" action="{{ route('admin.pipeline.stage', $lead) }}" data-pl-stage-form>
                    @csrf
                    @method('PATCH')
                    <div class="field">
                        <label for="pl-stage">Move to</label>
                        <select id="pl-stage" name="stage" data-pl-stage-select>
                            @foreach ($stageOptions as $key => $meta)
                                <option value="{{ $key }}" @selected(old('stage', $lead->stage) === $key)>{{ $meta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field" data-pl-lost @if (old('stage', $lead->stage) !== 'lost') hidden @endif>
                        <label for="pl-lost">Why was it lost? <span class="pl-optional">optional</span></label>
                        <input id="pl-lost" type="text" name="lost_reason" value="{{ old('lost_reason', $lead->lost_reason) }}" maxlength="255" list="pl-lost-reasons" placeholder="Budget, timing, chose another agency…">
                        <datalist id="pl-lost-reasons">
                            @foreach (['Budget too small', 'Timing not right', 'Chose another agency', 'Went quiet', 'Not a fit for us', 'Doing it in-house'] as $reason)<option value="{{ $reason }}">@endforeach
                        </datalist>
                    </div>
                    <p class="pl-hint">Marking a deal as won adds them to your clients.</p>
                    <div><button class="button" type="submit">Update stage</button></div>
                </form>
                @if ($lead->client)
                    <p class="pl-client">Client record: <strong>{{ $lead->client->company ?: $lead->client->name }}</strong></p>
                @endif
            </section>

            <section class="panel panel-padded" aria-labelledby="pl-details-title">
                <div class="panel-head">
                    <span class="eyebrow">Details</span>
                    <h2 id="pl-details-title">Lead details</h2>
                </div>
                <form class="pl-form" method="post" action="{{ route('admin.pipeline.update', $lead) }}">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="pl-d-name">Contact name</label>
                        <input id="pl-d-name" type="text" name="name" value="{{ old('name', $lead->name) }}" maxlength="150" required>
                    </div>
                    <div class="field">
                        <label for="pl-d-company">Company</label>
                        <input id="pl-d-company" type="text" name="company" value="{{ old('company', $lead->company) }}" maxlength="150">
                    </div>
                    <div class="pl-row">
                        <div class="field">
                            <label for="pl-d-email">Email</label>
                            <input id="pl-d-email" type="email" name="email" value="{{ old('email', $lead->email) }}" maxlength="191">
                        </div>
                        <div class="field">
                            <label for="pl-d-phone">Phone</label>
                            <input id="pl-d-phone" type="tel" name="phone" value="{{ old('phone', $lead->phone) }}" maxlength="50">
                        </div>
                    </div>
                    <div class="pl-row">
                        <div class="field">
                            <label for="pl-d-value">Value ({{ $currency }})</label>
                            <input id="pl-d-value" type="number" name="value" value="{{ old('value', $lead->value !== null ? (float) $lead->value : '') }}" min="0" step="any" inputmode="decimal">
                        </div>
                        <div class="field">
                            <label for="pl-d-source">Came from</label>
                            <select id="pl-d-source" name="source">
                                @foreach (\App\Models\Lead::SOURCES as $key => $label)
                                    <option value="{{ $key }}" @selected(old('source', $lead->source) === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="pl-d-service">What they need</label>
                        <input id="pl-d-service" type="text" name="service" value="{{ old('service', $lead->service) }}" maxlength="150" list="pl-d-topics">
                        <datalist id="pl-d-topics">@foreach (config('contact.topics', []) as $topic)<option value="{{ $topic }}">@endforeach</datalist>
                    </div>
                    <div class="pl-row">
                        <div class="field">
                            <label for="pl-d-follow">Follow up on</label>
                            <input id="pl-d-follow" type="date" name="next_follow_up_on" value="{{ old('next_follow_up_on', $lead->next_follow_up_on?->toDateString()) }}">
                        </div>
                        <div class="field">
                            <label for="pl-d-owner">Owner</label>
                            <select id="pl-d-owner" name="owner_id">
                                <option value="">Unassigned</option>
                                @foreach ($owners as $owner)
                                    <option value="{{ $owner->id }}" @selected((string) old('owner_id', $lead->owner_id) === (string) $owner->id)>{{ $owner->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="pl-d-summary">Notes</label>
                        <textarea id="pl-d-summary" name="summary" rows="4" maxlength="5000">{{ old('summary', $lead->summary) }}</textarea>
                    </div>
                    <div><button class="button" type="submit">Save details</button></div>
                </form>
            </section>

            @if ($enquiry)
                <section class="panel panel-padded" aria-labelledby="pl-enquiry-title">
                    <div class="panel-head">
                        <span class="eyebrow">Website enquiry</span>
                        <h2 id="pl-enquiry-title">What they told us</h2>
                        <p>Sent {{ $enquiry->created_at?->format('M j, Y \a\t g:i A') }}.</p>
                    </div>
                    <dl class="pl-answers">
                        @foreach ([
                            'Service' => $enquiry->topic,
                            'Biggest challenge' => $enquiry->biggest_challenge,
                            'How long it has been a problem' => $enquiry->problem_duration,
                            'What they have tried' => $enquiry->previous_attempts,
                            'Message' => $enquiry->message,
                            'Promo code' => $enquiry->promo_code ? $enquiry->promo_code.($enquiry->promo_discount_percent ? ' ('.rtrim(rtrim((string) $enquiry->promo_discount_percent, '0'), '.').'% off)' : '') : null,
                        ] as $question => $answer)
                            @continue(blank($answer))
                            <div><dt>{{ $question }}</dt><dd>{!! nl2br(e($answer)) !!}</dd></div>
                        @endforeach
                    </dl>
                    @if ($journey = $enquiry->formSession)
                        @php
                            [$journeySource, $journeyChannel] = $journey->source();
                            $rejected = collect($journey->error_counts ?? [])->keys()->map(fn ($field) => \App\Models\ContactFormSession::fieldLabel($field));
                        @endphp
                        <h3 class="pl-subhead">How they found us</h3>
                        <dl class="pl-answers">
                            @foreach ([
                                'Source' => $journeySource === $journeyChannel ? $journeySource : $journeySource.' · '.$journeyChannel,
                                'Campaign' => collect([$journey->utm_campaign, $journey->utm_medium, $journey->utm_content])->filter()->implode(' · '),
                                'First page on the site' => $journey->landing_path,
                                'Page before the contact form' => $journey->entry_path ?: 'Went straight to the contact page',
                                'Device' => $journey->device,
                                'Time to fill in the form' => $journey->secondsToSubmit() !== null ? \App\Models\ContactFormSession::durationLabel($journey->secondsToSubmit()) : null,
                                'Answers the form rejected first' => $rejected->implode(', '),
                            ] as $question => $answer)
                                @continue(blank($answer))
                                <div><dt>{{ $question }}</dt><dd class="pl-break">{{ $answer }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                </section>
            @endif

            <form class="pl-delete" method="post" action="{{ route('admin.pipeline.destroy', $lead) }}" data-pl-confirm="Remove {{ $lead->displayName() }} and its history from the pipeline? The original website enquiry is kept.">
                @csrf
                @method('DELETE')
                <button class="pl-text-button pl-text-button--danger" type="submit">Remove from pipeline</button>
            </form>
        </aside>
    </div>

    <script>
        (() => {
            const follow = document.querySelector('[data-pl-follow]');
            if (follow) {
                const choice = follow.querySelector('[data-pl-follow-choice]');
                const dateField = follow.querySelector('[data-pl-follow-date]');
                const dateInput = dateField.querySelector('input');
                const sync = () => {
                    dateField.hidden = choice.value !== 'date';
                    dateInput.required = choice.value === 'date';
                };
                choice.addEventListener('change', sync);
                sync();
                dateField.addEventListener('click', (event) => {
                    const chip = event.target.closest('[data-pl-date]');
                    if (!chip) return;
                    dateInput.value = chip.dataset.plDate;
                    dateField.querySelectorAll('[data-pl-date]').forEach((other) => other.setAttribute('aria-pressed', String(other === chip)));
                });
            }

            const stageSelect = document.querySelector('[data-pl-stage-select]');
            const lostField = document.querySelector('[data-pl-lost]');
            stageSelect?.addEventListener('change', () => { lostField.hidden = stageSelect.value !== 'lost'; });

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (form.matches('[data-pl-confirm]') && !window.confirm(form.dataset.plConfirm)) event.preventDefault();
            });
        })();
    </script>
@endsection

@push('styles')
<style>
@layer admin-base {
    .pl-optional { color: var(--icon); font-weight: 500; }
    .pl-muted { margin: 0; color: var(--muted); font-size: 14px; }
    .pl-hint { margin: 0; color: var(--muted); font-size: 13px; }
    .pl-text-button { padding: 0; border: 0; background: none; color: var(--gold-ink); font: 600 13px/1.4 var(--font-sans); cursor: pointer; }
    .pl-text-button--danger { color: var(--danger); }

    .pl-back { display: inline-block; margin-bottom: 8px; color: var(--muted); font-size: 13px; font-weight: 600; }
    .pl-back:hover { color: var(--gold-ink); }
    .pl-lead-sub { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; margin: 8px 0 0; color: var(--muted); font-size: 14px; }
    .pl-lead-sub > span:not(.status-pill) + span::before { content: "·"; margin-right: 14px; color: var(--icon); }
    .pl-when-text { font-weight: 600; }
    .pl-when-text--today { color: var(--warn-ink); }
    .pl-when-text--overdue { color: var(--danger); }

    .pl-lead { display: grid; grid-template-columns: minmax(0, 1fr) minmax(320px, 420px); gap: 24px; align-items: start; margin-top: 24px; }
    .pl-lead__main, .pl-lead__side { display: grid; gap: 24px; min-width: 0; }

    .pl-form { display: grid; gap: 14px; }
    .pl-form .field { display: grid; margin: 0; }
    .pl-form .field[hidden] { display: none; }
    .pl-form .field :is(input, select, textarea) { width: 100%; }
    .pl-form textarea { resize: vertical; }
    .pl-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; }

    .pl-kinds { display: flex; flex-wrap: wrap; gap: 6px; }
    .pl-kinds label { position: relative; margin: 0; cursor: pointer; }
    .pl-kinds input { position: absolute; opacity: 0; pointer-events: none; }
    .pl-kinds span { display: inline-block; padding: 6px 12px; border: 1px solid var(--line-strong); border-radius: 99px; background: var(--card); color: var(--soft); font-size: 13px; font-weight: 600; }
    .pl-kinds input:checked + span { border-color: var(--solid); background: var(--solid); color: #FFFFFF; }
    .pl-kinds input:focus-visible + span { outline: 2px solid var(--gold); outline-offset: 2px; }

    .pl-follow { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 12px; align-items: start; }
    .pl-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .pl-chips button { padding: 4px 10px; border: 1px solid var(--line); border-radius: 99px; background: var(--card); color: var(--soft); font: 600 12px/1.4 var(--font-sans); cursor: pointer; }
    .pl-chips button:hover, .pl-chips button[aria-pressed="true"] { border-color: var(--sand); background: var(--tint); color: var(--gold-ink); }

    .pl-timeline { margin: 0; padding: 0; list-style: none; }
    .pl-timeline__item { position: relative; padding: 0 0 18px 20px; border-left: 1px solid var(--line); margin-left: 4px; }
    .pl-timeline__item:last-child { padding-bottom: 0; border-left-color: transparent; }
    .pl-timeline__item::before { content: ""; position: absolute; top: 5px; left: -5px; width: 9px; height: 9px; border-radius: 50%; background: var(--gold); box-shadow: 0 0 0 3px var(--card); }
    .pl-timeline__item--system::before { background: var(--line-strong); }
    .pl-timeline__meta { display: flex; flex-wrap: wrap; gap: 4px 10px; align-items: baseline; }
    .pl-timeline__meta strong { color: var(--ink); font-size: 14px; font-weight: 700; }
    .pl-timeline__meta span { color: var(--muted); font-size: 12px; }
    .pl-timeline__item p { margin: 4px 0 0; color: var(--soft); font-size: 14px; line-height: 1.55; overflow-wrap: anywhere; }
    .pl-timeline__item--system p { margin-top: 0; color: var(--muted); font-size: 13px; }

    .pl-steps { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 4px; margin: 0 0 18px; padding: 0; list-style: none; }
    .pl-steps li { padding-top: 8px; border-top: 3px solid var(--line); color: var(--icon); font-size: 11px; font-weight: 600; line-height: 1.3; }
    .pl-steps li.is-reached { border-top-color: var(--gold); color: var(--soft); }
    .pl-steps li.is-current { color: var(--ink); }
    .pl-client { margin: 14px 0 0; padding-top: 14px; border-top: 1px solid var(--line-soft); color: var(--muted); font-size: 13px; }
    .pl-client strong { color: var(--ink); }

    .pl-answers { display: grid; gap: 0; margin: 0; }
    .pl-answers div { padding: 12px 0; border-bottom: 1px solid var(--line-soft); }
    .pl-answers div:first-child { padding-top: 0; }
    .pl-answers div:last-child { padding-bottom: 0; border-bottom: 0; }
    .pl-answers dt { color: var(--muted); font-size: 13px; font-weight: 500; }
    .pl-answers dd { margin: 2px 0 0; color: var(--ink); font-size: 14px; line-height: 1.55; overflow-wrap: anywhere; }

    .pl-subhead { margin: 22px 0 12px; padding-top: 18px; border-top: 1px solid var(--line); font-size: 14px; font-weight: 700; }
    .pl-break { overflow-wrap: anywhere; }
    .pl-delete { text-align: center; }

    @media (max-width: 1100px) {
        .pl-lead { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 640px) {
        .pl-row, .pl-follow { grid-template-columns: minmax(0, 1fr); }
    }
}

/* Unlayered, like admin-classic.css, because these deliberately adjust its shared parts. */
.is-admin .admin-main .pl-lead-head .status-pill.pl-stage--won { background: var(--success-bg); color: var(--success); }
.is-admin .admin-main .pl-lead-head .status-pill.pl-stage--lost { background: var(--danger-bg); color: var(--danger); }
.is-admin .admin-main .pl-lead-head .status-pill:is(.pl-stage--proposal, .pl-stage--negotiation) { background: var(--warn-bg); color: var(--warn-ink); }
</style>
@endpush
