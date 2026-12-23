/* Shared admin authentication surface: a dark brand panel (matching the public site)
 * beside a light form panel (matching the admin workspace it leads into).
 * Keep this partial free of page-specific selectors so future recovery or invitation
 * screens can reuse it. These rules are unlayered, so they win over the admin-base layer. */
@font-face {
    font-family: "Turance Display";
    src: url("{{ asset('/assets/fonts/HelveticaNeueThin.otf') }}") format("opentype");
    font-style: normal;
    font-weight: 200;
    font-display: swap;
}

:root {
    --auth-ink: light-dark(#17150F, #F6EDE2);
    --auth-soft: light-dark(#4A4438, #CEC6BB);
    --auth-muted: light-dark(#6F6757, #A79F94);
    --auth-line: light-dark(#E6DFD0, #37322B);
    --auth-surface: light-dark(#FBF9F4, #161311);
    --auth-field: light-dark(#FFFFFF, #1E1A15);
    --auth-gold: #B8892B;
    --auth-gold-strong: light-dark(#8A6414, #E3BA71);
    --auth-danger: light-dark(#A33B2E, #FDA899);
    --auth-danger-bg: light-dark(#FBEAE6, #3B211C);
    --auth-warn-bg: light-dark(#FBF1DA, #37291A);
    --auth-warn-ink: light-dark(#7A5810, #E1BB7A);
    --auth-night: #07070A;
    --auth-night-ink: #F6F1E7;
    --auth-night-muted: #A7A196;
    --auth-champagne-1: #F6E3B8;
    --auth-champagne-2: #D8B273;
    --auth-champagne-3: #9B7238;
    --auth-display: "Turance Display", "Urbanist", Arial, sans-serif;
    --auth-font: "Urbanist", "Aptos", "Segoe UI Variable Text", "Segoe UI", ui-sans-serif, system-ui, sans-serif;
    --auth-ease: cubic-bezier(.19, 1, .22, 1);
}

/* Layout resets for the admin shell */
body.is-auth {
    min-height: 100dvh;
    margin: 0;
    overflow-x: hidden;
    background: var(--auth-surface);
    color: var(--auth-ink);
    font-family: var(--auth-font);
}
body.is-auth .admin-shell--auth,
body.is-auth .admin-workspace,
body.is-auth .admin-main {
    display: block;
    width: 100%;
    max-width: none;
    min-height: 100dvh;
    margin: 0;
    padding: 0;
}
body.is-auth .admin-main { position: relative; }
/* The older admin redesign still decorates the auth body and grid; switch that off. */
body.is-auth::before,
body.is-auth::after { content: none; display: none; }

/* Flash messages rendered by the admin layout */
body.is-auth .admin-alert-stack {
    position: fixed;
    z-index: 20;
    top: 20px;
    left: 50%;
    width: min(calc(100% - 40px), 520px);
    margin: 0;
    transform: translateX(-50%);
}
body.is-auth .admin-alert-stack .alert {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin: 0;
    padding: 13px 14px;
    border: 1px solid var(--auth-line);
    border-radius: 12px;
    background: light-dark(rgba(255, 255, 255, .97), rgba(29, 26, 22, 0.97));
    color: var(--auth-ink);
    box-shadow: 0 16px 36px light-dark(rgba(23, 21, 15, .14), rgba(0, 0, 0, 0.36));
    font-size: 14px;
    line-height: 1.45;
}
body.is-auth .admin-alert-stack .alert-success { border-color: rgba(35, 102, 58, .28); }
body.is-auth .admin-alert-stack :is(.alert-warning, .alert-danger) { border-color: rgba(163, 59, 46, .28); }
body.is-auth .admin-alert-close {
    flex: 0 0 auto;
    margin: -3px -3px 0 auto;
    padding: 2px 4px;
    border: 0;
    background: transparent;
    color: var(--auth-muted);
    font-size: 20px;
    line-height: 1;
}
body.is-auth .admin-alert-close:is(:hover, :focus-visible) { color: var(--auth-ink); }

/* Page grid */
body.is-auth .auth-page { width: 100%; min-height: 100dvh; }
body.is-auth .auth-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.08fr) minmax(460px, 1fr);
    gap: 0;
    width: 100%;
    max-width: none;
    min-height: 100dvh;
    margin: 0;
    overflow: hidden;
    border: 0;
    border-radius: 0;
    box-shadow: none;
}
body.is-auth .auth-visual-panel { order: 0; border-radius: 0; }
body.is-auth .auth-card { order: 1; }

/* Brand panel */
body.is-auth .auth-visual-panel {
    position: relative;
    isolation: isolate;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 40px;
    min-height: 100dvh;
    padding: clamp(28px, 3.6vw, 52px) clamp(28px, 4.4vw, 68px);
    overflow: hidden;
    background: var(--auth-night);
    color: var(--auth-night-ink);
}
body.is-auth .auth-visual-photo,
body.is-auth .auth-visual-overlay,
body.is-auth .auth-visual-glow { position: absolute; z-index: -1; pointer-events: none; }
body.is-auth .auth-visual-photo { inset: 0; }
body.is-auth .auth-visual-image {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: 40% 30%;
    filter: grayscale(1) sepia(.28) brightness(.48) contrast(1.08);
    transform: scale(1.04);
    animation: auth-drift 24s ease-in-out infinite alternate;
}
body.is-auth .auth-visual-overlay {
    inset: 0;
    background:
        linear-gradient(180deg, rgba(7, 7, 10, .78) 0%, rgba(7, 7, 10, .25) 34%, rgba(7, 7, 10, .45) 58%, rgba(7, 7, 10, .96) 100%),
        linear-gradient(90deg, rgba(7, 7, 10, .55), transparent 70%);
}
body.is-auth .auth-visual-glow {
    right: -18%;
    bottom: -30%;
    width: 80%;
    aspect-ratio: 1;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(216, 178, 115, .32), rgba(155, 114, 56, .1) 45%, transparent 70%);
    filter: blur(20px);
}

body.is-auth .auth-visual-top { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
body.is-auth .auth-logo { display: flex; align-items: center; gap: 14px; color: inherit; text-decoration: none; }
body.is-auth .auth-logo img { display: block; width: 82px; height: auto; }
body.is-auth .auth-logo span { display: grid; gap: 6px; line-height: 1; }
body.is-auth .auth-logo b { font: 200 22px/1 var(--auth-display); letter-spacing: .14em; }
body.is-auth .auth-logo b i { color: var(--auth-champagne-2); font-style: normal; }
body.is-auth .auth-logo small { color: var(--auth-night-muted); font-size: 8.5px; letter-spacing: .48em; }
body.is-auth .auth-back {
    padding: 9px 16px;
    border: 1px solid rgba(255, 255, 255, .22);
    border-radius: 99px;
    background: rgba(7, 7, 10, .3);
    color: var(--auth-night-ink);
    font-size: 14px;
    text-decoration: none;
    white-space: nowrap;
    -webkit-backdrop-filter: blur(8px);
    backdrop-filter: blur(8px);
    transition: border-color .3s, color .3s;
}
body.is-auth .auth-back:is(:hover, :focus-visible) { border-color: var(--auth-champagne-2); color: var(--auth-champagne-1); }

body.is-auth .auth-label {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 0;
    color: var(--auth-champagne-2);
    font-size: 14px;
    font-weight: 500;
    letter-spacing: .02em;
}
body.is-auth .auth-label::before { content: ""; width: 28px; height: 1px; background: currentColor; }
body.is-auth .auth-label--dark { color: var(--auth-gold-strong); }
body.is-auth .auth-visual-copy { max-width: 620px; animation: auth-rise .9s var(--auth-ease) both; }
body.is-auth .auth-visual-title {
    margin: 22px 0 22px;
    padding-bottom: .06em;
    font: 200 clamp(52px, 6.4vw, 104px)/.96 var(--auth-display);
    letter-spacing: -.045em;
    text-wrap: balance;
}
body.is-auth .auth-gold {
    margin-right: -.09em;
    padding-right: .09em;
    background: linear-gradient(90deg, var(--auth-champagne-1), var(--auth-champagne-2) 45%, var(--auth-champagne-3) 75%, var(--auth-champagne-1));
    background-size: 200% 100%;
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    animation: auth-sheen 6s linear infinite;
}
body.is-auth .auth-visual-lead { max-width: 440px; margin: 0; color: #D6CFC2; font-size: 18px; line-height: 1.5; }
body.is-auth .auth-visual-foot { margin: 0; color: var(--auth-night-muted); font-size: 13px; }

/* Form panel */
body.is-auth .auth-card {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 0;
    min-height: 100dvh;
    padding: clamp(36px, 6vh, 72px) clamp(28px, 5vw, 80px);
    border: 0;
    border-radius: 0;
    background: var(--auth-surface);
    box-shadow: none;
}
body.is-auth .auth-card::before { display: none; }
body.is-auth .auth-card__inner { width: min(100%, 420px); animation: auth-rise .8s var(--auth-ease) .08s both; }
body.is-auth .auth-card-head { margin-bottom: 32px; }
body.is-auth .auth-card-head h1 {
    margin: 18px 0 10px;
    color: var(--auth-ink);
    font: 200 clamp(46px, 4.4vw, 60px)/1 var(--auth-display);
    letter-spacing: -.045em;
}
body.is-auth .auth-card-head p:last-child { margin: 0; color: var(--auth-muted); font-size: 16px; line-height: 1.5; }

body.is-auth .auth-alert {
    display: grid;
    gap: 4px;
    margin: 0 0 22px;
    padding: 14px 16px;
    border: 1px solid;
    border-radius: 12px;
    font-size: 14px;
    line-height: 1.45;
}
body.is-auth .auth-alert:focus { outline: none; }
body.is-auth .auth-alert:focus-visible { outline: 2px solid var(--auth-gold); outline-offset: 3px; }
body.is-auth .auth-alert strong { font-weight: 600; }
body.is-auth .auth-alert ul { margin: 0; padding-left: 18px; }
body.is-auth .auth-alert.alert-danger { border-color: rgba(163, 59, 46, .3); background: var(--auth-danger-bg); color: var(--auth-danger); }
body.is-auth .auth-config-alert { border-color: rgba(122, 88, 16, .25); background: var(--auth-warn-bg); color: var(--auth-warn-ink); }

body.is-auth .auth-form { display: grid; gap: 22px; }
body.is-auth .auth-field { display: grid; gap: 9px; min-width: 0; }
body.is-auth .auth-field__row { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; }
body.is-auth .auth-field__label { color: var(--auth-ink); font-size: 14px; font-weight: 600; }
body.is-auth .auth-input-shell { position: relative; display: flex; align-items: center; }
body.is-auth .auth-input-icon {
    position: absolute;
    left: 16px;
    display: grid;
    place-items: center;
    width: 20px;
    height: 20px;
    color: light-dark(#8F8676, #999186);
    pointer-events: none;
    transition: color .2s;
}
body.is-auth .auth-input-icon svg,
body.is-auth .auth-password-toggle svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
body.is-auth .auth-input {
    width: 100%;
    min-width: 0;
    height: 54px;
    margin: 0;
    padding: 0 16px 0 48px;
    border: 1px solid var(--auth-line);
    border-radius: 14px;
    background: var(--auth-field);
    box-shadow: 0 1px 2px light-dark(rgba(23, 21, 15, .04), rgba(0, 0, 0, 0.1));
    color: var(--auth-ink);
    font: 500 16px/1.2 var(--auth-font);
    transition: border-color .2s, box-shadow .2s;
}
body.is-auth .auth-input--password { padding-right: 54px; }
body.is-auth .auth-input::placeholder { color: #B3AA99; font-weight: 400; }
body.is-auth .auth-input:hover { border-color: light-dark(#D3C8B3, #464039); }
body.is-auth .auth-input:focus { border-color: var(--auth-gold); outline: none; box-shadow: 0 0 0 4px rgba(184, 137, 43, .16); }
body.is-auth .auth-input-shell:focus-within .auth-input-icon { color: var(--auth-gold-strong); }
body.is-auth .auth-input[aria-invalid="true"] { border-color: var(--auth-danger); }
body.is-auth .auth-input[aria-invalid="true"]:focus { box-shadow: 0 0 0 4px rgba(163, 59, 46, .14); }
body.is-auth .auth-input:-webkit-autofill { -webkit-text-fill-color: var(--auth-ink); -webkit-box-shadow: 0 0 0 60px light-dark(#FFFDF6, #201C17) inset; }
body.is-auth .auth-password-toggle {
    position: absolute;
    right: 7px;
    display: grid;
    place-items: center;
    width: 40px;
    height: 40px;
    padding: 0;
    border: 0;
    border-radius: 10px;
    background: transparent;
    color: light-dark(#8F8676, #999186);
    cursor: pointer;
    transition: background-color .2s, color .2s;
}
body.is-auth .auth-password-toggle:hover { background: light-dark(#F3EEE3, #292520); color: var(--auth-ink); }
body.is-auth .auth-password-toggle[aria-pressed="true"] { color: var(--auth-gold-strong); }
body.is-auth .auth-password-toggle:focus-visible { outline: 2px solid var(--auth-gold); outline-offset: 1px; }

body.is-auth .auth-text-link {
    color: var(--auth-gold-strong);
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    border-bottom: 1px solid transparent;
    transition: border-color .2s, color .2s;
}
body.is-auth .auth-text-link:is(:hover, :focus-visible) { border-color: currentColor; color: var(--auth-ink); }

body.is-auth .auth-check {
    display: inline-flex;
    align-items: center;
    gap: 11px;
    justify-self: start;
    color: var(--auth-soft);
    font-size: 15px;
    cursor: pointer;
}
body.is-auth .auth-check input {
    flex: none;
    width: 20px;
    height: 20px;
    margin: 0;
    border: 1px solid light-dark(#CFC5B1, #47423B);
    border-radius: 6px;
    background: var(--auth-field);
    accent-color: var(--auth-ink);
    cursor: pointer;
}
body.is-auth .auth-check input:focus-visible { outline: 2px solid var(--auth-gold); outline-offset: 2px; }

body.is-auth .auth-button {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    width: 100%;
    height: 56px;
    margin-top: 4px;
    padding: 0 24px;
    border: 0;
    border-radius: 99px;
    background: var(--auth-ink);
    box-shadow: 0 14px 30px -16px light-dark(rgba(23, 21, 15, .6), rgba(0, 0, 0, 0.6));
    color: light-dark(#FFFFFF, #17150F);
    font: 600 16px/1 var(--auth-font);
    cursor: pointer;
    transition: background-color .25s, transform .25s, box-shadow .25s;
}
body.is-auth .auth-button:hover { background: light-dark(#2A261C, #FBF4E6); transform: translateY(-1px); box-shadow: 0 18px 34px -16px light-dark(rgba(23, 21, 15, .7), rgba(0, 0, 0, 0.6)); }
body.is-auth .auth-button:focus-visible { outline: 2px solid var(--auth-gold); outline-offset: 3px; }
body.is-auth .auth-button__arrow { width: 18px; height: 18px; fill: none; stroke: var(--auth-champagne-2); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; transition: transform .35s var(--auth-ease); }
body.is-auth .auth-button:hover .auth-button__arrow { transform: translateX(4px); }
body.is-auth .auth-button__spinner {
    display: none;
    width: 18px;
    height: 18px;
    border: 2px solid rgba(255, 255, 255, .3);
    border-top-color: var(--auth-champagne-2);
    border-radius: 50%;
    animation: auth-spin .7s linear infinite;
}
body.is-auth .auth-button[aria-busy="true"] { cursor: progress; transform: none; }
body.is-auth .auth-button[aria-busy="true"] .auth-button__arrow { display: none; }
body.is-auth .auth-button[aria-busy="true"] .auth-button__spinner { display: block; }

body.is-auth .auth-support-note {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    margin: 28px 0 0;
    padding-top: 22px;
    border-top: 1px solid var(--auth-line);
    color: var(--auth-muted);
    font-size: 13px;
    line-height: 1.5;
}
body.is-auth .auth-support-note svg { flex: none; width: 18px; height: 18px; fill: none; stroke: var(--auth-gold); stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }

@keyframes auth-rise { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }
@keyframes auth-drift { from { transform: scale(1.04); } to { transform: scale(1.1) translate(-1.5%, -1%); } }
@keyframes auth-sheen { to { background-position: 200% 0; } }
@keyframes auth-spin { to { transform: rotate(360deg); } }

/* Tablet: narrower brand panel */
@media (max-width: 1100px) {
    body.is-auth .auth-grid { grid-template-columns: minmax(0, 1fr) minmax(420px, 1fr); }
    body.is-auth .auth-visual-lead { font-size: 16px; }
}

/* Phone: the brand panel becomes a slim header so the form sits above the fold */
@media (max-width: 860px) {
    body.is-auth .auth-grid { display: flex; flex-direction: column; }
    body.is-auth .auth-visual-panel { min-height: 0; gap: 26px; padding: 18px 20px 26px; }
    body.is-auth .auth-visual-image { object-position: 50% 25%; }
    body.is-auth .auth-logo img { width: 60px; }
    body.is-auth .auth-logo b { font-size: 17px; }
    body.is-auth .auth-logo small { font-size: 7px; }
    body.is-auth .auth-back { padding: 7px 13px; font-size: 13px; }
    body.is-auth .auth-visual-title { margin: 12px 0 0; font-size: clamp(34px, 9vw, 48px); }
    body.is-auth .auth-visual-lead,
    body.is-auth .auth-visual-foot { display: none; }
    body.is-auth .auth-card { flex: 1; align-items: flex-start; min-height: 0; padding: 30px 20px 40px; }
    body.is-auth .auth-card-head { margin-bottom: 24px; }
    body.is-auth .auth-card-head h1 { margin-top: 14px; font-size: 42px; }
    body.is-auth .auth-form { gap: 18px; }
}
/* Very narrow phones: the back link keeps its text for screen readers but shows only the arrow */
@media (max-width: 380px) {
    body.is-auth .auth-back { display: grid; place-items: center; width: 38px; height: 38px; padding: 0; font-size: 0; }
    body.is-auth .auth-back span { font-size: 16px; }
}

@media (prefers-reduced-motion: reduce) {
    body.is-auth .auth-visual-image,
    body.is-auth .auth-gold,
    body.is-auth .auth-visual-copy,
    body.is-auth .auth-card__inner { animation: none; }
    body.is-auth .auth-button__spinner { animation-duration: 1.6s; }
    body.is-auth * { transition-duration: .01ms !important; }
}
