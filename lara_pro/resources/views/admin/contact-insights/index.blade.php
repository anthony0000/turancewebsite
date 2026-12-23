@extends('admin.layouts.app')

@section('title', 'Contact page | Admin')

@php
    $pct = fn (?float $value) => $value === null ? '—' : (round($value) == $value || $value >= 10 ? number_format($value, 0) : number_format($value, 1)).'%';
    $duration = fn (?int $seconds) => \App\Models\ContactFormSession::durationLabel($seconds);
    $compare = function (string $key) use ($summary, $previousSummary, $period) {
        $now = $summary[$key];
        $before = $previousSummary[$key];
        if ($before === null || $before == 0 || $now === null) {
            return 'No figure for the previous '.$period.' days.';
        }
        $change = ($now - $before) / $before * 100;
        return (abs($change) < 0.5 ? 'Level with' : ($change > 0 ? 'Up '.number_format(abs($change), 0).'% on' : 'Down '.number_format(abs($change), 0).'% on')).' the previous '.$period.' days.';
    };
    $maxFunnel = max(1, $funnel[0]['count'] ?? 1);
@endphp

@section('content')
    <section class="panel hero-banner">
        <div>
            <p>How visitors use the contact form: where they came from, how far they got, the question they stopped at, and which answers the form rejected. Only field names are recorded, never what anyone types. Visits from bots and from signed-in admins are left out.</p>
        </div>
        <nav class="ci-periods" aria-label="Period">
            @foreach ($periods as $days => $label)
                <a href="{{ route('admin.contact-insights.index', ['period' => $days]) }}" @if ($period === $days) class="active" aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </section>

    @if (! $ready)
        <div class="ci-empty ci-gap">Contact tracking isn’t set up yet. Run the latest database migration to start recording.</div>
    @elseif ($summary['views'] === 0)
        <div class="ci-empty ci-gap">
            <h2>No contact form visits in the last {{ $period }} days</h2>
            <p>Figures appear here as soon as people open the contact page. Tracking began when this report was added, so earlier enquiries have no funnel data.</p>
        </div>
    @else
        <div class="ci-kpis ci-gap">
            <div class="ci-kpi"><span>Contact page views</span><strong>{{ number_format($summary['views']) }}</strong><small>{{ $compare('views') }}</small></div>
            <div class="ci-kpi"><span>Started the form</span><strong>{{ $pct($summary['startRate']) }}</strong><small>{{ number_format($summary['started']) }} of {{ number_format($summary['views']) }} views.</small></div>
            <div class="ci-kpi"><span>Enquiries sent</span><strong>{{ number_format($summary['sent']) }}</strong><small>{{ $pct($summary['conversionRate']) }} of views. {{ $compare('sent') }}</small></div>
            <div class="ci-kpi"><span>Typical time to send</span><strong>{{ $duration($summary['medianToSend']) }}</strong><small>Median, from first field to sent.</small></div>
        </div>

        <div class="ci-two ci-two--wide-first ci-gap">
            <section class="panel panel-padded" aria-labelledby="ci-funnel-title">
                <div class="panel-head">
                    <span class="eyebrow">Funnel</span>
                    <h2 id="ci-funnel-title">From opening the page to sending</h2>
                    <p>Each step as a share of everyone who opened the page. “Lost” is how many fell away since the step before.</p>
                </div>
                <ol class="ci-funnel">
                    @foreach ($funnel as $step)
                        <li title="{{ $step['label'] }}: {{ number_format($step['count']) }} ({{ $pct($step['share']) }} of views)">
                            <span class="ci-funnel__label">{{ $step['label'] }}</span>
                            <span class="ci-bar" aria-hidden="true"><span style="width: {{ max($step['count'] > 0 ? 1 : 0, $step['count'] / $maxFunnel * 100) }}%"></span></span>
                            <span class="ci-funnel__count"><strong>{{ number_format($step['count']) }}</strong> {{ $pct($step['share']) }}</span>
                            <span class="ci-funnel__lost">{{ $loop->first || $step['lost'] === 0 ? '' : '−'.number_format($step['lost']) }}</span>
                        </li>
                    @endforeach
                </ol>
                <p class="ci-note">{{ number_format($summary['completionRate'] ?? 0, 0) }}% of people who start the form send it.</p>
            </section>

            <section class="panel panel-padded" aria-labelledby="ci-drop-title">
                <div class="panel-head">
                    <span class="eyebrow">Drop-off</span>
                    <h2 id="ci-drop-title">Where people stop</h2>
                    <p>The last question touched by people who started the form and left without sending ({{ number_format($summary['abandoned']) }}). They usually leave after {{ $duration($summary['medianBeforeLeaving']) }}.</p>
                </div>
                @if ($dropOff === [])
                    <p class="ci-muted">Nobody has abandoned the form in this period.</p>
                @else
                    <ul class="ci-rank">
                        @foreach ($dropOff as $row)
                            <li title="{{ $row['label'] }}: {{ number_format($row['count']) }} people ({{ $pct($row['share']) }})">
                                <div><span>{{ $row['label'] }}</span><strong>{{ number_format($row['count']) }} <small>{{ $pct($row['share']) }}</small></strong></div>
                                <span class="ci-bar" aria-hidden="true"><span style="width: {{ $row['share'] }}%"></span></span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="panel panel-padded ci-gap" aria-labelledby="ci-errors-title">
            <div class="panel-head">
                <span class="eyebrow">Friction</span>
                <h2 id="ci-errors-title">Questions the form rejected</h2>
                <p>Fields the browser or server refused when someone pressed send: left empty, wrongly formatted or invalid. A low “still sent” share points to a question worth rewording.</p>
            </div>
            @if ($fieldErrors === [])
                <p class="ci-muted">No rejected answers in this period.</p>
            @else
                <div class="table-wrap ci-scroll">
                    <table class="quote-table ci-table ci-table--wide">
                        <thead><tr><th scope="col">Question</th><th scope="col">People affected</th><th scope="col">Times rejected</th><th scope="col">Still sent</th></tr></thead>
                        <tbody>
                            @foreach ($fieldErrors as $row)
                                <tr><td><strong>{{ $row['label'] }}</strong></td><td>{{ number_format($row['sessions']) }}</td><td>{{ number_format($row['errors']) }}</td><td>{{ $pct($row['recovered'] / max(1, $row['sessions']) * 100) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="panel panel-padded ci-gap" aria-labelledby="ci-sources-title">
            <div class="panel-head">
                <span class="eyebrow">Sources</span>
                <h2 id="ci-sources-title">Where enquiries come from</h2>
                <p>How each visitor first reached the site: campaign tags when the link had them, otherwise the site that sent them. “Direct” covers typed addresses, bookmarks and apps that hide where a visit came from.</p>
            </div>
            <div class="table-wrap ci-scroll">
                <table class="quote-table ci-table ci-table--wide">
                    <thead><tr><th scope="col">Source</th><th scope="col">Channel</th><th scope="col">Views</th><th scope="col">Started</th><th scope="col">Sent</th><th scope="col">Sent rate</th></tr></thead>
                    <tbody>
                        @foreach ($sources as $row)
                            <tr><td><strong>{{ $row['label'] }}</strong></td><td>{{ $row['channel'] }}</td><td>{{ number_format($row['views']) }}</td><td>{{ number_format($row['started']) }}</td><td>{{ number_format($row['sent']) }}</td><td>{{ $pct($row['rate']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <div class="ci-two ci-gap">
            @foreach ([
                ['Channels', 'By channel', 'Sources grouped by kind.', $channels, 'Channel'],
                ['Journey', 'Page before the contact page', 'The page visitors were on when they decided to get in touch.', $entryPages, 'Page'],
                ['Devices', 'By device', 'Worth checking if one device converts far worse than the others.', $devices, 'Device'],
                ['Campaigns', 'Tagged campaigns', 'Links carrying a utm_campaign tag, such as ads and newsletters.', $campaigns, 'Campaign'],
            ] as [$eyebrow, $title, $intro, $rows, $column])
                <section class="panel panel-padded" aria-label="{{ $title }}">
                    <div class="panel-head">
                        <span class="eyebrow">{{ $eyebrow }}</span>
                        <h2>{{ $title }}</h2>
                        <p>{{ $intro }}</p>
                    </div>
                    @if ($rows === [])
                        <p class="ci-muted">{{ $column === 'Campaign' ? 'No visits arrived through a tagged campaign link in this period. Add utm_source, utm_medium and utm_campaign to links in ads, emails and social posts to see them here.' : 'Nothing recorded yet.' }}</p>
                    @else
                        <div class="table-wrap ci-scroll">
                            <table class="quote-table ci-table">
                                <thead><tr><th scope="col">{{ $column }}</th><th scope="col">Views</th><th scope="col">Sent</th><th scope="col">Sent rate</th></tr></thead>
                                <tbody>
                                    @foreach ($rows as $row)
                                        <tr><td><strong class="ci-break">{{ $row['label'] }}</strong></td><td>{{ number_format($row['views']) }}</td><td>{{ number_format($row['sent']) }}</td><td>{{ $pct($row['rate']) }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>

        <section class="panel panel-padded ci-gap" aria-labelledby="ci-recent-title">
            <div class="panel-head">
                <span class="eyebrow">Latest</span>
                <h2 id="ci-recent-title">Recent enquiries and how they arrived</h2>
            </div>
            @if ($recent->isEmpty())
                <p class="ci-muted">No enquiries sent in this period.</p>
            @else
                <div class="table-wrap ci-scroll">
                    <table class="quote-table ci-table ci-table--wide">
                        <thead><tr><th scope="col">Enquiry</th><th scope="col">Source</th><th scope="col">Page before</th><th scope="col">Device</th><th scope="col">Time to send</th><th scope="col">Sent</th></tr></thead>
                        <tbody>
                            @foreach ($recent as ['session' => $s, 'lead' => $lead])
                                @php [$source, $channel] = $s->source(); @endphp
                                <tr>
                                    <td>
                                        @if ($canPipeline && $lead)
                                            <a class="ci-lead" href="{{ route('admin.pipeline.show', $lead) }}"><strong>{{ $s->contactMessage?->name ?? 'Enquiry' }}</strong><small>{{ $s->contactMessage?->topic }}</small></a>
                                        @else
                                            <span class="ci-lead"><strong>{{ $s->contactMessage?->name ?? 'Enquiry' }}</strong><small>{{ $s->contactMessage?->topic }}</small></span>
                                        @endif
                                    </td>
                                    <td>{{ $source }}<small class="ci-sub">{{ collect([$channel === $source ? null : $channel, $s->utm_campaign])->filter()->implode(' · ') }}</small></td>
                                    <td class="ci-break">{{ $s->entry_path ?: 'Arrived on the contact page' }}</td>
                                    <td>{{ $s->device }}</td>
                                    <td>{{ $duration($s->secondsToSubmit()) }}</td>
                                    <td>{{ $s->submitted_at->format('M j, g:i A') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
@endsection

@push('styles')
<style>
@layer admin-base {
    .ci-gap { margin-top: 24px; }
    .ci-muted { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.55; }
    .ci-note { margin: 16px 0 0; padding-top: 14px; border-top: 1px solid var(--line-soft); color: var(--muted); font-size: 13px; }
    .ci-empty { padding: 24px; border: 1px dashed var(--line-strong); border-radius: var(--radius-lg); color: var(--muted); font-size: 14px; }
    .ci-empty h2 { margin: 0 0 4px; font-size: 16px; }
    .ci-empty p { margin: 0; }

    .ci-periods { display: flex; gap: 4px; padding: 4px; border-radius: var(--radius-md); background: var(--side); }
    .ci-periods a { padding: 7px 12px; border-radius: var(--radius-sm); color: var(--muted); font-size: 13px; font-weight: 700; }
    .ci-periods a:hover { color: var(--ink); }
    .ci-periods a.active { background: var(--card); box-shadow: 0 1px 3px light-dark(rgba(23, 21, 15, .12), rgba(0, 0, 0, 0.31)); color: var(--ink); }

    .ci-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
    .ci-kpi { display: grid; gap: 4px; padding: 18px 20px; border: 1px solid var(--line); border-radius: var(--radius-lg); background: var(--card); box-shadow: var(--shadow); }
    .ci-kpi span { color: var(--muted); font-size: 13px; font-weight: 500; }
    .ci-kpi strong { color: var(--ink); font-size: 26px; font-weight: 700; letter-spacing: -.025em; line-height: 1.2; }
    .ci-kpi small { color: var(--muted); font-size: 12px; line-height: 1.45; }

    .ci-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; align-items: start; }
    .ci-two--wide-first { grid-template-columns: minmax(0, 7fr) minmax(0, 5fr); }
    .is-admin .admin-main .ci-scroll { overflow-x: auto; }

    /* One series, one hue: magnitude reads from length, the exact figure sits beside it. */
    .ci-bar { display: block; height: 8px; overflow: hidden; border-radius: 4px; background: light-dark(#EFE9DC, #2C2823); }
    .ci-bar > span { display: block; height: 100%; border-radius: 4px; background: var(--gold); }

    .ci-funnel { display: grid; gap: 14px; margin: 0; padding: 0; list-style: none; }
    .ci-funnel li { display: grid; grid-template-columns: 168px minmax(0, 1fr) 92px 40px; align-items: center; gap: 12px; }
    .ci-funnel li:hover .ci-bar > span { background: var(--gold-ink); }
    .ci-funnel__label { color: var(--soft); font-size: 13px; font-weight: 600; }
    .ci-funnel__count { color: var(--muted); font-size: 12px; text-align: right; white-space: nowrap; }
    .ci-funnel__count strong { margin-right: 4px; color: var(--ink); font-size: 14px; }
    .ci-funnel__lost { color: var(--danger); font-size: 12px; font-weight: 600; text-align: right; }

    .ci-rank { display: grid; gap: 14px; margin: 0; padding: 0; list-style: none; }
    .ci-rank li > div { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 6px; font-size: 13px; }
    .ci-rank li > div span { color: var(--soft); font-weight: 600; }
    .ci-rank li > div strong { color: var(--ink); white-space: nowrap; }
    .ci-rank li > div small { margin-left: 4px; color: var(--muted); font-weight: 500; }
    .ci-rank li:hover .ci-bar > span { background: var(--gold-ink); }

    .ci-table th:not(:first-child), .ci-table td:not(:first-child) { white-space: nowrap; }
    .ci-break, .ci-table td.ci-break { overflow-wrap: anywhere; white-space: normal; }
    .ci-lead { display: grid; gap: 2px; }
    .ci-lead small, .ci-sub { display: block; color: var(--muted); font-size: 12px; }
    a.ci-lead:hover strong { color: var(--gold-ink); }

    @media (max-width: 1100px) {
        .ci-two, .ci-two--wide-first { grid-template-columns: minmax(0, 1fr); }
        .ci-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 640px) {
        .ci-kpis { grid-template-columns: minmax(0, 1fr); }
        .ci-funnel li { grid-template-columns: minmax(0, 1fr) auto; gap: 6px 12px; }
        .ci-funnel .ci-bar { grid-column: 1 / -1; grid-row: 2; }
        .ci-funnel__lost { display: none; }
    }
}

/* Unlayered: the shared admin style gives every invoice-style table a 760px minimum, which
   forces the half-width tables here to scroll. Wide tables keep a minimum on phones only. */
body.is-admin .admin-main table.quote-table.ci-table { min-width: 0; }
@media (max-width: 640px) {
    body.is-admin .admin-main table.quote-table.ci-table--wide { min-width: 720px; }
}
</style>
@endpush
