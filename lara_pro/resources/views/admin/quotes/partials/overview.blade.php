@php
    $canSee = fn (string $permission): bool => \App\Support\AdminAccess::can($permission);
    $trend = $dailyOverview['trend'];
    $trendDays = $dailyOverview['days'];
    $trendPoints = $trend['series']['visits']['points'];
    $trendTotal = $dailyOverview['totals']['visits'];
    $trendPeak = $dailyOverview['peak'];
    $day = fn (string $label): string => preg_replace('/ 0(\d)$/', ' $1', $label);
    $firstDay = $day($trendDays[0]['full_label']);
    $middleDay = $day($trendDays[intdiv(count($trendDays) - 1, 2)]['full_label']);
    $lastDay = $day($trendDays[count($trendDays) - 1]['full_label']);
    $rangeName = $dashboardPeriodDays >= 90 ? 'Daily website visits, last '.['90' => '3 months', '180' => '6 months', '365' => 'year'][(string) $dashboardPeriodDays] : "Website visits, {$firstDay} to {$lastDay}";

    $createTiles = array_values(array_filter([
        ['invoices', 'Invoice', route('admin.quotes.create'), '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/>'],
        ['proposals', 'Proposal', route('admin.proposals.index'), '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/>'],
        ['invoices', 'Project payment', route('admin.project-payments.create'), '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/>'],
        ['staff-contracts', 'Staff contract', route('admin.staff-contracts.create'), '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/>'],
    ], fn (array $tile): bool => $canSee($tile[0])));
@endphp

<div class="ov" id="dashboard-overview">
    <section class="ov-card ov-hero ov-rise" aria-label="Commercial value">
        <div class="ov-hero__main">
            <span class="ov-hero__label">Commercial value</span>
            <div class="ov-hero__figure">
                <strong>${{ number_format($totalPipeline, 0) }}</strong>
                <span>{{ $quoteCount > 0 ? 'in the pipeline across '.number_format($quoteCount).' '.Str::plural('invoice', $quoteCount) : 'Your first invoice starts the pipeline' }}</span>
            </div>
            @if ($clientShares !== [])
                <div class="ov-share ov-grow" aria-hidden="true">
                    @foreach ($clientShares as $share)
                        <span class="ov-share--{{ $share['tone'] }}" style="flex-grow: {{ round($share['total'], 2) }}"></span>
                    @endforeach
                </div>
                <ul class="ov-legend">
                    @foreach ($clientShares as $share)
                        <li><i class="ov-share--{{ $share['tone'] }}" aria-hidden="true"></i>{{ $share['label'] }} <strong>${{ number_format($share['total'], 0) }}</strong></li>
                    @endforeach
                </ul>
            @else
                <a class="ov-link" href="{{ route('admin.quotes.create') }}">Create an invoice →</a>
            @endif
        </div>
        <div class="ov-stats">
            <div class="ov-stat"><span>Visits this month</span><strong>{{ $visitTrackingReady ? number_format($visitsThisMonth) : '—' }}</strong></div>
            <div class="ov-stat"><span>All-time visits</span><strong>{{ $visitTrackingReady ? number_format($visitCount) : '—' }}</strong></div>
            <div class="ov-stat"><span>Average invoice</span><strong>${{ number_format($averageQuoteValue, 0) }}</strong></div>
            @if ($messagesThisMonth > 0)
                <div class="ov-stat"><span>New leads this month</span><strong>{{ number_format($messagesThisMonth) }}</strong></div>
            @else
                <div class="ov-stat ov-stat--empty">
                    <span>New leads</span>
                    @if ($canSee('promotion'))
                        <a href="{{ route('admin.quotes.promotion') }}">None this month. Promote a service →</a>
                    @else
                        <b>None this month.</b>
                    @endif
                </div>
            @endif
        </div>
    </section>

    <div class="ov-row">
        <section class="ov-card ov-trend ov-rise" id="activity-trend" data-overview-trend>
            <div class="ov-card__head">
                <div>
                    <h2>Activity trend</h2>
                    <p>{{ $rangeName }}</p>
                </div>
                <nav class="ov-range" aria-label="Date range">
                    @foreach ($dashboardPeriods as $periodDays => $periodLabel)
                        <a class="{{ $dashboardPeriodDays === $periodDays ? 'active' : '' }}" href="{{ route('admin.quotes.index', ['period' => $periodDays]) }}" @if ($dashboardPeriodDays === $periodDays) aria-current="true" @endif>{{ $periodLabel }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="ov-plot" data-plot tabindex="0" role="img"
                aria-label="{{ $rangeName }}: {{ number_format($trendTotal) }} visits in total{{ $trendPeak ? ', highest on '.$day($trendPeak['full_label']).' with '.number_format($trendPeak['visits']) : '' }}."
                data-points="{{ json_encode(array_map(fn (array $point): array => [round($point['x'] / $trend['width'] * 100, 3), round($point['y'] / $trend['height'] * 100, 3), $day($point['label']), $point['value']], $trendPoints)) }}">
                <svg viewBox="0 0 {{ $trend['width'] }} {{ $trend['height'] }}" preserveAspectRatio="none" aria-hidden="true">
                    <defs><linearGradient id="ov-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#B8892B" stop-opacity=".22"/><stop offset="1" stop-color="#B8892B" stop-opacity="0"/></linearGradient></defs>
                    @foreach ($trend['ticks'] as $tick)
                        <line x1="0" y1="{{ $tick['y'] }}" x2="{{ $trend['width'] }}" y2="{{ $tick['y'] }}" style="stroke: var({{ $loop->last ? '--line' : '--line-soft' }})" vector-effect="non-scaling-stroke"/>
                    @endforeach
                    <path d="{{ $trend['series']['visits']['area'] }}" fill="url(#ov-fill)"/>
                    <path class="ov-draw" d="{{ $trend['series']['visits']['path'] }}" fill="none" stroke="#B8892B" stroke-width="2.5" stroke-linejoin="round" vector-effect="non-scaling-stroke" pathLength="1"/>
                </svg>
                @if (count($trendPoints) <= 31)
                    @foreach ($trendPoints as $point)
                        <i class="ov-dot" style="left: {{ round($point['x'] / $trend['width'] * 100, 3) }}%; top: {{ round($point['y'] / $trend['height'] * 100, 3) }}%"></i>
                    @endforeach
                @endif
                <i class="ov-dot ov-dot--on" data-plot-dot hidden></i>
                <span class="ov-tip" data-plot-tip hidden></span>
                @if ($trendTotal === 0)
                    <p class="ov-plot__empty">{{ $visitTrackingReady ? 'No visits recorded in this period yet.' : 'Visits appear here once tracking is set up.' }}</p>
                @endif
            </div>
            <div class="ov-axis" aria-hidden="true"><span>{{ $firstDay }}</span><span>{{ $middleDay }}</span><span>{{ $lastDay }}</span></div>

            <dl class="ov-facts">
                <div><dt>Visits</dt><dd>{{ number_format($trendTotal) }}</dd></div>
                <div><dt>Daily average</dt><dd>{{ number_format($trendTotal / max(1, count($trendDays)), 0) }}</dd></div>
                <div><dt>Best day</dt><dd>{{ $trendPeak ? $day($trendPeak['full_label']).' · '.number_format($trendPeak['visits']) : '—' }}</dd></div>
            </dl>
        </section>

        @if ($createTiles !== [])
            <section class="ov-card ov-create ov-rise">
                <h2>Create</h2>
                <div class="ov-tiles">
                    @foreach ($createTiles as [, $label, $url, $icon])
                        <a class="ov-tile{{ $loop->first ? ' ov-tile--ink' : '' }}" href="{{ $url }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg>
                            <span>{{ $label }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @include('admin.partials.charts')

    <div class="ov-row ov-row--top">
        <section class="ov-card ov-invoices ov-rise">
            <div class="ov-card__head">
                <h2>Recent invoices</h2>
                @if ($canSee('archive'))<a class="ov-link" href="{{ route('admin.quotes.archive') }}">View all →</a>@endif
            </div>
            @if ($quotes->isNotEmpty())
                <div class="ov-scroll">
                    <table class="ov-table">
                        <thead><tr><th scope="col">Client</th><th scope="col">Date</th><th scope="col">Amount</th><th scope="col">Status</th></tr></thead>
                        <tbody>
                            @foreach ($quotes->take(5) as $quote)
                                @php
                                    $client = $quote->company_name ?: $quote->recipient_name ?: 'Private client';
                                    $monogram = collect(preg_split('/\s+/', trim($client)))->filter()->take(2)->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                                @endphp
                                <tr>
                                    <th scope="row">
                                        <a class="ov-client" href="{{ route('admin.quotes.show', $quote) }}">
                                            <span class="ov-client__mark{{ $loop->first ? ' ov-client__mark--gold' : '' }}" aria-hidden="true">{{ $monogram }}</span>
                                            <span><strong>{{ $client }}</strong><small>{{ $quote->quote_number }}{{ $quote->project_title ? ' · '.$quote->project_title : '' }}</small></span>
                                        </a>
                                    </th>
                                    <td>{{ optional($quote->created_at)->format('M j, Y') }}</td>
                                    <td>${{ number_format((float) $quote->investment_amount, 0) }}</td>
                                    <td><span class="ov-pill">Issued</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="ov-empty"><strong>Your first invoice will appear here.</strong><a class="ov-link" href="{{ route('admin.quotes.create') }}">Create an invoice →</a></div>
            @endif
        </section>

        @if ($canSee('projects'))
            <section class="ov-card ov-projects ov-rise">
                <div class="ov-card__head">
                    <h2>Active projects</h2>
                    <a class="ov-link" href="{{ route('admin.project-management.projects') }}">View all →</a>
                </div>
                @foreach ($activeProjects->take(3) as $project)
                    @php($progress = max(0, min(100, (int) $project->progress_percentage)))
                    <a class="ov-project" href="{{ route('admin.project-management.projects.show', $project) }}">
                        <svg viewBox="0 0 64 64" role="img" aria-label="{{ $progress }} percent complete">
                            <circle cx="32" cy="32" r="26"/>
                            <circle class="ov-project__arc" cx="32" cy="32" r="26" pathLength="100" stroke-dasharray="{{ $progress }} 100" transform="rotate(-90 32 32)"@if ($progress === 0) style="stroke: none"@endif/>
                            <text x="32" y="37" text-anchor="middle">{{ $progress }}%</text>
                        </svg>
                        <span>
                            <strong>{{ $project->name }}</strong>
                            <small>{{ $project->client_company ?: $project->client_name ?: 'Internal project' }}</small>
                            @if ($progress === 100)
                                <em class="is-ready">Ready to hand over</em>
                            @else
                                <em>{{ Str::headline($project->status) }}{{ $project->ends_on ? ' · due '.$project->ends_on->format('M j') : '' }}</em>
                            @endif
                        </span>
                    </a>
                @endforeach
                @if (\App\Support\AdminAccess::isFullAdmin())
                    <a class="ov-start" href="{{ route('admin.project-management.projects.create') }}">+ Start a new project</a>
                @elseif ($activeProjects->isEmpty())
                    <div class="ov-empty"><strong>No active projects yet.</strong></div>
                @endif
            </section>
        @endif
    </div>
</div>

@push('scripts')
    <script>
        (() => {
            const bindPlot = (plot) => {
                const points = JSON.parse(plot.dataset.points || '[]');
                const dot = plot.querySelector('[data-plot-dot]');
                const tip = plot.querySelector('[data-plot-tip]');
                let current = points.length - 1;
                if (!points.length) return;

                const show = (index) => {
                    current = Math.max(0, Math.min(points.length - 1, index));
                    const [x, y, label, value] = points[current];
                    dot.style.left = `${x}%`;
                    dot.style.top = `${y}%`;
                    tip.textContent = `${label} · ${value.toLocaleString()} ${value === 1 ? 'visit' : 'visits'}`;
                    tip.hidden = dot.hidden = false;
                    // Keep the label inside the card at either end, and below the point near the top.
                    const half = tip.offsetWidth / 2;
                    const centre = plot.clientWidth * x / 100;
                    tip.style.left = `${Math.max(half, Math.min(plot.clientWidth - half, centre))}px`;
                    const height = plot.clientHeight * y / 100;
                    tip.style.top = height < 52 ? `${height + 14}px` : `${height - tip.offsetHeight - 12}px`;
                };
                const hide = () => { tip.hidden = dot.hidden = true; };

                plot.addEventListener('pointermove', (event) => {
                    const box = plot.getBoundingClientRect();
                    show(Math.round((event.clientX - box.left) / box.width * (points.length - 1)));
                });
                plot.addEventListener('pointerleave', hide);
                plot.addEventListener('focus', () => { if (plot.matches(':focus-visible')) show(current); });
                plot.addEventListener('blur', hide);
                plot.addEventListener('keydown', (event) => {
                    const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
                    if (!step) return;
                    event.preventDefault();
                    show(current + step);
                });
            };

            const bindCard = (card) => {
                const plot = card.querySelector('[data-plot]');
                if (plot) bindPlot(plot);

                // Swap only this card, so changing the range keeps your place on the page.
                card.querySelectorAll('.ov-range a').forEach((link) => link.addEventListener('click', async (event) => {
                    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button) return;
                    event.preventDefault();
                    card.setAttribute('aria-busy', 'true');
                    try {
                        const response = await fetch(link.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                        const next = page.querySelector('[data-overview-trend]');
                        if (!response.ok || !next) throw new Error('missing card');
                        next.classList.remove('ov-rise');
                        card.replaceWith(next);
                        bindCard(next);
                        history.replaceState(null, '', link.href);
                        next.querySelector('.ov-range .active')?.focus({ preventScroll: true });
                    } catch (_) {
                        window.location.assign(link.href);
                    }
                }));
            };

            document.querySelectorAll('[data-overview-trend]').forEach(bindCard);
        })();
    </script>
@endpush
