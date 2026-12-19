<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <meta name="referrer" content="no-referrer">
    <title>{{ $preview->title }} · Private preview · Turance Technologies</title>
    <style>
        @font-face { font-family: Urbanist; src: url('{{ asset('assets/fonts/Urbanist-Regular.ttf') }}') format('truetype'); font-weight: 400; font-display: swap; }
        @font-face { font-family: Urbanist; src: url('{{ asset('assets/fonts/Urbanist-Medium.ttf') }}') format('truetype'); font-weight: 500 700; font-display: swap; }
        :root {
            --bg: #07070a; --raised: #101016; --ink: #f6f1e7; --muted: #a7a196; --line: rgba(255, 255, 255, .1);
            --gold-1: #f6e3b8; --gold-2: #d8b273; --gold-3: #9b7238;
            --bar: 60px;
            color-scheme: dark;
        }
        * { box-sizing: border-box; }
        html, body { height: 100%; margin: 0; }
        body { display: flex; flex-direction: column; background: var(--bg); color: var(--ink); font: 500 14px/1.4 Urbanist, system-ui, -apple-system, sans-serif; }

        .bar { display: flex; flex: none; align-items: center; gap: 20px; min-height: var(--bar); padding: 10px clamp(14px, 2.4vw, 28px); border-bottom: 1px solid var(--line); background: linear-gradient(180deg, var(--raised), var(--bg)); }
        .brand { display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; }
        .brand-logo { display: block; flex: none; width: 108px; height: auto; }
        .brand-text { min-width: 0; }
        .brand-text strong { display: block; overflow: hidden; font-size: 15px; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
        .brand-text span { display: block; overflow: hidden; color: var(--muted); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }

        .devices { display: flex; flex: none; gap: 2px; padding: 3px; border: 1px solid var(--line); border-radius: 11px; background: rgba(255, 255, 255, .03); }
        .devices button { display: grid; width: 38px; height: 32px; place-items: center; border: 0; border-radius: 8px; background: none; color: var(--muted); cursor: pointer; transition: background .2s, color .2s; }
        .devices button:hover { color: var(--ink); }
        .devices button[aria-pressed="true"] { background: rgba(216, 178, 115, .16); color: var(--gold-1); }
        .devices button:focus-visible { outline: 2px solid var(--gold-2); outline-offset: 1px; }
        .devices svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }

        .meta { display: flex; flex: 1; justify-content: flex-end; align-items: center; gap: 10px; min-width: 0; }
        .pill { display: inline-flex; align-items: center; gap: 7px; padding: 6px 11px; border: 1px solid var(--line); border-radius: 99px; color: var(--muted); font-size: 12px; white-space: nowrap; }
        .pill::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: #6fcf97; box-shadow: 0 0 0 3px rgba(111, 207, 151, .18); }
        .pill--admin { border-color: rgba(216, 178, 115, .35); color: var(--gold-1); }
        .pill--admin::before { background: var(--gold-2); box-shadow: 0 0 0 3px rgba(216, 178, 115, .2); }

        .brand-home { display: block; flex: none; border-radius: 6px; }
        .brand-home:focus-visible, .site-link:focus-visible { outline: 2px solid var(--gold-2); outline-offset: 3px; }
        .site-link { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid rgba(216, 178, 115, .35); border-radius: 99px; color: var(--gold-1); font-size: 12px; font-weight: 600; text-decoration: none; white-space: nowrap; transition: background .2s, border-color .2s; }
        .site-link:hover { border-color: var(--gold-2); background: rgba(216, 178, 115, .12); }
        .site-link svg { width: 14px; height: 14px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .site-link__short { display: none; }

        .stage { position: relative; display: grid; flex: 1; min-height: 0; place-items: stretch center; overflow: auto; background: radial-gradient(120% 80% at 50% 0%, #15151c, var(--bg)); }
        .frame { position: relative; width: 100%; height: 100%; transition: width .35s cubic-bezier(.19, 1, .22, 1), margin .35s cubic-bezier(.19, 1, .22, 1); }
        .stage[data-device="tablet"] .frame, .stage[data-device="mobile"] .frame { height: calc(100% - 48px); margin: 24px 0; overflow: hidden; border-radius: 22px; box-shadow: 0 0 0 1px var(--line), 0 30px 80px -20px rgba(0, 0, 0, .8); }
        .stage[data-device="tablet"] .frame { width: min(834px, calc(100% - 32px)); }
        .stage[data-device="mobile"] .frame { width: min(390px, calc(100% - 32px)); border-radius: 30px; }
        iframe { display: block; width: 100%; height: 100%; border: 0; background: #fff; }

        .watermark { position: absolute; inset: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); grid-auto-rows: 200px; align-items: center; overflow: hidden; pointer-events: none; user-select: none; }
        .watermark span { justify-self: center; transform: rotate(-24deg); color: rgba(20, 20, 24, .075); font-size: 15px; font-weight: 700; letter-spacing: .22em; text-shadow: 0 0 1px rgba(255, 255, 255, .25); text-transform: uppercase; white-space: nowrap; }

        @media (max-width: 760px) {
            .devices { display: none; }
            .bar { gap: 12px; }
            .meta .pill:not(.pill--admin) { display: none; }
            .site-link__long { display: none; }
            .site-link__short { display: inline; }
        }
    </style>
</head>
<body>
    <header class="bar">
        <div class="brand">
            <a class="brand-home" href="{{ url('/') }}" target="_blank" rel="noopener noreferrer" title="Open the Turance Technologies website"><img class="brand-logo" src="{{ asset('/assets/img/logo/logo-label.png') }}" width="686" height="207" alt="Turance Technologies website" decoding="async"></a>
            <div class="brand-text">
                <strong>{{ $preview->title }}</strong>
                <span>Private preview{{ $preview->client_name ? ' for '.$preview->client_name : '' }}</span>
            </div>
        </div>

        @unless ($preview->proposal_id)
            <div class="devices" role="group" aria-label="Preview size">
                <button type="button" data-device="desktop" aria-pressed="true" aria-label="Desktop" title="Desktop"><svg viewBox="0 0 24 24"><rect x="2.5" y="4" width="19" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg></button>
                <button type="button" data-device="tablet" aria-pressed="false" aria-label="Tablet" title="Tablet"><svg viewBox="0 0 24 24"><rect x="4.5" y="2.5" width="15" height="19" rx="2"/><path d="M11 18.5h2"/></svg></button>
                <button type="button" data-device="mobile" aria-pressed="false" aria-label="Mobile" title="Mobile"><svg viewBox="0 0 24 24"><rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/></svg></button>
            </div>
        @endunless

        <div class="meta">
            <a class="site-link" href="{{ url('/') }}" target="_blank" rel="noopener noreferrer">
                <span class="site-link__long">Visit Turance website</span><span class="site-link__short">Turance site</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
            </a>
            @if ($isAdminView)
                <span class="pill pill--admin" title="You are signed in as an admin, so this visit was not counted.">Admin view · not counted</span>
            @endif
            <span class="pill" title="{{ $preview->expires_at->format('M j, Y g:i A T') }}">
                <time datetime="{{ $preview->expires_at->toIso8601String() }}" data-preview-expiry="{{ $preview->expires_at->getTimestamp() }}">Expires in …</time>
            </span>
        </div>
    </header>

    <main class="stage" data-stage data-device="desktop">
        <div class="frame">
            <iframe title="{{ $preview->title }}" src="{{ $frameUrl }}" sandbox="allow-scripts" referrerpolicy="no-referrer" allow="fullscreen 'none'"></iframe>
            <div class="watermark" aria-hidden="true">
                @for ($i = 0; $i < 48; $i++)
                    <span>Turance preview · {{ $preview->client_name ?: $preview->title }}</span>
                @endfor
            </div>
        </div>
    </main>

    <script nonce="{{ $nonce }}">
        (() => {
            const expiry = document.querySelector('[data-preview-expiry]');
            const expiresAt = Number(expiry.dataset.previewExpiry) * 1000;
            const updateCountdown = () => {
                const secondsLeft = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                if (secondsLeft === 0) {
                    expiry.textContent = 'Expired';
                    return;
                }

                const days = Math.floor(secondsLeft / 86400);
                const hours = Math.floor(secondsLeft % 86400 / 3600);
                const minutes = Math.floor(secondsLeft % 3600 / 60);
                const seconds = secondsLeft % 60;
                expiry.textContent = `Expires in ${days ? `${days}d ` : ''}${hours}h ${minutes}m ${seconds}s`;
            };
            updateCountdown();
            setInterval(updateCountdown, 1000);

            const stage = document.querySelector('[data-stage]');
            const buttons = document.querySelectorAll('.devices button');
            buttons.forEach((button) => button.addEventListener('click', () => {
                stage.dataset.device = button.dataset.device;
                buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            }));
        })();
    </script>
</body>
</html>
