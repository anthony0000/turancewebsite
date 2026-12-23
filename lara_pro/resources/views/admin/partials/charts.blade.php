{{-- A row of dashboard charts. $charts comes from App\Support\DashboardCharts. --}}
@if ($charts !== [])
<div class="ch-row" data-charts>
    @foreach ($charts as $chart)
        <section class="ch-card{{ ! empty($chart['link']) ? ' ch-card--linked' : '' }}{{ $chart['wide'] ? ' ch-card--wide' : '' }}" aria-labelledby="ch-{{ $chart['key'] }}">
            <header class="ch-head">
                <div>
                    <h2 id="ch-{{ $chart['key'] }}">{{ $chart['title'] }}</h2>
                    <p>{{ $chart['note'] }}</p>
                </div>
                @if (! empty($chart['figure']))
                    <span class="ch-figure"><small>{{ $chart['figureLabel'] ?? 'Total' }}</small>{{ $chart['figure'] }}</span>
                @endif
            </header>

            @if ($chart['isEmpty'])
                <p class="ch-empty">{{ $chart['empty'] }}</p>
            @elseif ($chart['type'] === 'columns')
                @if (count($chart['series']) > 1)
                    <ul class="ch-legend">
                        @foreach ($chart['series'] as $series)
                            <li><i class="ch-tone--{{ $series['tone'] }}" aria-hidden="true"></i>{{ $series['name'] }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="ch-columns{{ count($chart['rows']) > 6 ? ' ch-columns--many' : '' }}" data-ch-plot tabindex="0" role="group" aria-label="{{ $chart['title'] }}. Use the left and right arrow keys to read each value.">
                    <div class="ch-grid" aria-hidden="true">
                        @foreach ($chart['ticks'] as $tick)
                            <span style="bottom: {{ round($tick['at'], 3) }}%"><b>{{ $tick['text'] }}</b></span>
                        @endforeach
                    </div>
                    <div class="ch-groups" aria-hidden="true">
                        @foreach ($chart['rows'] as $row)
                            <div class="ch-group" data-ch-mark="{{ json_encode(['title' => $row['full'], 'rows' => array_map(fn (array $series, string $text): array => [$text, $series['name'], $series['tone']], $chart['series'], $row['texts']), 'detail' => $row['detail']]) }}">
                                <div class="ch-stand">
                                    @foreach ($chart['series'] as $index => $series)
                                        <span class="ch-column ch-tone--{{ $series['tone'] }}" style="height: {{ round($row['values'][$index] / $chart['max'] * 100, 3) }}%"></span>
                                    @endforeach
                                </div>
                                <small>{{ $row['label'] }}</small>
                            </div>
                        @endforeach
                    </div>
                </div>
            @elseif ($chart['type'] === 'bars')
                <ul class="ch-bars">
                    @foreach ($chart['rows'] as $row)
                        <li data-ch-mark="{{ json_encode(['title' => $row['label'], 'rows' => [[$row['text'], $row['share'].' of the total', $row['tone']]], 'detail' => $row['detail']]) }}">
                            <span class="ch-bars__label">{{ $row['label'] }}</span>
                            <strong>{{ $row['text'] }}</strong>
                            <span class="ch-track" aria-hidden="true"><i class="ch-tone--{{ $row['tone'] }}" style="width: {{ $row['width'] }}%"></i></span>
                        </li>
                    @endforeach
                </ul>
            @elseif ($chart['type'] === 'heat')
                <div class="ch-heat" data-ch-plot tabindex="0" role="group" aria-label="{{ $chart['title'] }}. Use the left and right arrow keys to read each value.">
                    @foreach ($chart['rows'] as $row)
                        <span class="ch-heat__day" aria-hidden="true">{{ Str::substr($row['label'], 0, 3) }}</span>
                        @foreach ($row['values'] as $slot => $value)
                            <i class="ch-cell" aria-hidden="true" style="--heat: {{ $value > 0 ? round(8 + $value / $chart['max'] * 92) : 0 }}%" data-ch-mark="{{ json_encode(['title' => $row['label'].', '.$chart['slots'][$slot], 'rows' => [[number_format($value), Str::plural('view', $value), null]], 'detail' => null]) }}"></i>
                        @endforeach
                    @endforeach
                    <span aria-hidden="true"></span>
                    @foreach ($chart['slots'] as $slot => $label)
                        <small aria-hidden="true">{{ Str::substr($label, 0, 2) }}</small>
                    @endforeach
                </div>
                <p class="ch-scale" aria-hidden="true">0 <i></i> {{ number_format($chart['max']) }} views</p>
            @endif

            @unless ($chart['isEmpty'])
                <details class="ch-data">
                    <summary>View as table</summary>
                    <div class="ch-data__scroll">
                        <table>
                            <caption class="sr-only">{{ $chart['title'] }}. {{ $chart['note'] }}</caption>
                            @if ($chart['type'] === 'columns')
                                <thead><tr><th scope="col">Period</th>@foreach ($chart['series'] as $series)<th scope="col">{{ $series['name'] }}</th>@endforeach</tr></thead>
                                <tbody>@foreach ($chart['rows'] as $row)<tr><th scope="row">{{ $row['full'] }}@if ($row['detail'])<small>{{ $row['detail'] }}</small>@endif</th>@foreach ($row['texts'] as $text)<td>{{ $text }}</td>@endforeach</tr>@endforeach</tbody>
                            @elseif ($chart['type'] === 'bars')
                                <thead><tr><th scope="col">Name</th><th scope="col">Value</th><th scope="col">Share</th></tr></thead>
                                <tbody>@foreach ($chart['rows'] as $row)<tr><th scope="row">{{ $row['label'] }}@if ($row['detail'])<small>{{ $row['detail'] }}</small>@endif</th><td>{{ $row['text'] }}</td><td>{{ $row['share'] }}</td></tr>@endforeach</tbody>
                            @else
                                <thead><tr><th scope="col">Day</th>@foreach ($chart['slots'] as $label)<th scope="col">{{ Str::substr($label, 0, 5) }}</th>@endforeach</tr></thead>
                                <tbody>@foreach ($chart['rows'] as $row)<tr><th scope="row">{{ $row['label'] }}</th>@foreach ($row['values'] as $value)<td>{{ number_format($value) }}</td>@endforeach</tr>@endforeach</tbody>
                            @endif
                        </table>
                    </div>
                </details>
            @endunless
            @if (! empty($chart['link']))
                <a class="ch-link" href="{{ $chart['link'][0] }}">{{ $chart['link'][1] }} →</a>
            @endif
        </section>
    @endforeach
</div>

@once
    @push('scripts')
        <script src="{{ asset('/assets/js/admin-charts.js') }}?v=1.0" defer></script>
    @endpush
@endonce
@endif
