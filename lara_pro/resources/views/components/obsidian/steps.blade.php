@props(['steps', 'label', 'title', 'copy', 'id' => 'process-title'])

<section class="tn-steps" aria-labelledby="{{ $id }}">
    <div class="tn-wrap">
        <div class="tn-section-head">
            <div><p class="tn-label" data-reveal>{{ $label }}</p><h2 id="{{ $id }}" data-reveal>{{ $title }}</h2></div>
            <p data-reveal>{{ $copy }}</p>
        </div>
        <ol class="tn-steps__list" style="--count:{{ count($steps) }}">
            @foreach ($steps as $step)
            <li data-reveal><span aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h3>{{ $step['name'] }}</h3><p>{{ $step['copy'] }}</p></li>
            @endforeach
        </ol>
    </div>
</section>
