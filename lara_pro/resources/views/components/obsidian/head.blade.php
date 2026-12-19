@props(['intro' => false])

<script>
    (function (root) {
        if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        root.classList.add('tn-motion');
        @if ($intro)
        try { if (!location.hash && !sessionStorage.getItem('turance-intro')) root.classList.add('tn-intro'); } catch (_) {}
        @endif
        // If the page script never arrives, show everything instead of waiting for it.
        setTimeout(function () { if (!window.turanceSite) root.classList.remove('tn-motion', 'tn-intro'); }, 4000);
    })(document.documentElement);
</script>
<link rel="preload" as="font" type="font/ttf" crossorigin href="{{ asset('/assets/fonts/Urbanist-Regular.ttf') }}">
<link rel="stylesheet" href="{{ asset('/assets/css/obsidian.css') }}?v=1.2">
