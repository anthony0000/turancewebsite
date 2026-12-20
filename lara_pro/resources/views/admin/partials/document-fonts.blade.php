@php
    $urbanistFontFiles = \App\Support\DocumentTypography::urbanistFontFiles();
@endphp

{{-- The file:// source serves the PDF renderers (dompdf and headless Chrome), which read
     from disk. A browser refuses file:// fonts on a web page and moves on to the web
     copy, so previews, and the admin page around them, keep Urbanist. --}}
@foreach ($urbanistFontFiles as $font)
    @font-face {
        font-family: 'Urbanist';
        src: url('{{ \App\Support\DocumentTypography::urbanistFontUrl($font['file']) }}') format('truetype'),
            url('{{ \App\Support\DocumentTypography::urbanistWebUrl($font['file']) }}') format('truetype');
        font-style: normal;
        font-weight: {{ $font['weight'] }};
        font-display: swap;
    }
@endforeach
