@props(['service', 'eager' => false])

@php($loading = $eager ? 'eager' : 'lazy')
@if (! empty($service['screenshot']))
<div {{ $attributes->class('tn-visual tn-visual--screens') }}>
    <div class="tn-screen"><div class="tn-screen__bar" aria-hidden="true"><i></i><i></i><i></i></div><img src="{{ asset($service['image']) }}" alt="{{ $service['image_alt'] }}" width="1440" height="1800" loading="{{ $loading }}" decoding="async"></div>
    <div class="tn-phone"><img src="{{ asset($service['screenshot']) }}" alt="" width="480" height="780" loading="{{ $loading }}" decoding="async"></div>
</div>
@else
<div {{ $attributes->class('tn-visual') }}><img class="tn-visual__photo" src="{{ asset($service['image']) }}" alt="{{ $service['image_alt'] }}" loading="{{ $loading }}" decoding="async"></div>
@endif
