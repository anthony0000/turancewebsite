<style>
@layer admin-base {
    .ppi-page { width: 100%; max-width: none; margin: 0; display: grid; gap: 20px; }
    .ppi-hero { padding: clamp(22px, 3vw, 36px); display: flex; align-items: flex-end; justify-content: space-between; gap: 24px; overflow: hidden; position: relative; }
    .ppi-hero::after { content: ''; position: absolute; width: 260px; height: 260px; border-radius: 50%; right: -90px; top: -135px; background: radial-gradient(circle, rgba(197, 145, 22, .2), rgba(197, 145, 22, 0) 68%); pointer-events: none; }
    .ppi-hero h2 { margin: 5px 0 8px; max-width: 760px; font-size: clamp(25px, 3vw, 40px); line-height: 1.08; }
    .ppi-hero p { margin: 0; max-width: 720px; color: var(--muted); line-height: 1.65; }
    .ppi-actions { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; position: relative; z-index: 1; }
    .ppi-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .ppi-kpi { padding: 20px; }
    .ppi-kpi span { display: block; color: var(--muted); font-size: 13px; text-transform: uppercase; letter-spacing: .09em; }
    .ppi-kpi strong { display: block; margin-top: 9px; font-size: clamp(22px, 2vw, 31px); color: var(--text); }
    .ppi-toolbar { padding: 16px; }
    .ppi-filter-grid { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(150px, .35fr) minmax(190px, .5fr) auto; gap: 12px; align-items: end; }
    .ppi-table-wrap { overflow-x: auto; }
    .ppi-table { width: 100%; border-collapse: collapse; }
    .ppi-table th { padding: 13px 15px; border-bottom: 1px solid var(--line); color: var(--muted); font-size: 13px; text-align: left; text-transform: uppercase; letter-spacing: .08em; white-space: nowrap; }
    .ppi-table td { padding: 16px 15px; border-bottom: 1px solid var(--line); vertical-align: middle; }
    .ppi-table tr:last-child td { border-bottom: 0; }
    .ppi-table a { color: var(--text); font-weight: 700; text-decoration: none; }
    .ppi-table small { display: block; margin-top: 4px; color: var(--muted); }
    .ppi-status { display: inline-flex; align-items: center; gap: 7px; padding: 6px 10px; border-radius: 999px; background: light-dark(#faf6ec, #25211C); color: light-dark(#8a6414, #E3BA71); font-size: 13px; font-weight: 800; }
    .ppi-status::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .ppi-status--paid { background: light-dark(#e9f8f0, #26231D); color: light-dark(#157347, #82D7A5); }
    .ppi-empty { padding: 48px 24px; text-align: center; }
    .ppi-empty h3 { margin: 0 0 7px; }
    .ppi-empty p { margin: 0 auto 18px; max-width: 500px; color: var(--muted); }
    .ppi-form-layout { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(300px, .6fr); gap: 18px; align-items: start; }
    .ppi-stack { display: grid; gap: 18px; }
    .ppi-card { padding: clamp(18px, 2vw, 27px); }
    .ppi-card-head { display: flex; justify-content: space-between; gap: 18px; margin-bottom: 20px; }
    .ppi-card-head h3 { margin: 3px 0 0; font-size: 20px; }
    .ppi-card-head p { margin: 5px 0 0; color: var(--muted); }
    .ppi-step { width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; flex: 0 0 auto; background: light-dark(#eadfc6, #332D20); color: light-dark(#8a6414, #E3BA71); font-weight: 800; }
    .ppi-grid-2, .ppi-grid-3 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .ppi-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .ppi-field-wide { grid-column: 1 / -1; }
    .ppi-live-card { position: sticky; top: 110px; overflow: hidden; }
    .ppi-live-top { padding: 24px; background: light-dark(#17150f, #3A3328); color: white; }
    .ppi-live-top span { color: light-dark(#b8892b, #E5B663); font-size: 13px; letter-spacing: .12em; text-transform: uppercase; }
    .ppi-live-top strong { display: block; margin-top: 7px; font-size: 22px; }
    .ppi-live-body { padding: 22px; }
    .ppi-live-row { display: flex; justify-content: space-between; gap: 18px; padding: 11px 0; border-bottom: 1px solid var(--line); }
    .ppi-live-row span { color: var(--muted); }
    .ppi-live-row strong { text-align: right; }
    .ppi-live-total { margin: 16px -22px -22px; padding: 22px; background: light-dark(#faf6ec, #25211C); }
    .ppi-live-total strong { display: block; margin-top: 4px; color: light-dark(#b8892b, #E5B663); font-size: 31px; }
    .ppi-progress-note { margin-top: 10px; padding: 11px 13px; border-radius: 10px; background: light-dark(#fbf9f4, #231F1A); color: var(--muted); font-size: 14px; line-height: 1.5; }
    .ppi-errors { padding: 16px 20px; border: 1px solid light-dark(#f1b7b7, #553939); background: light-dark(#fff4f4, #25211C); color: light-dark(#8e2525, #FEA8A0); border-radius: 14px; }
    .ppi-errors strong { display: block; margin-bottom: 7px; }
    .ppi-errors ul { margin: 0; padding-left: 18px; }
    .ppi-detail-grid { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(290px, .55fr); gap: 20px; align-items: start; }
    .ppi-document-stage { padding: clamp(10px, 2vw, 24px); overflow: auto; background: light-dark(#ece6d9, #2D2A24); }
    .ppi-document-frame { min-width: 760px; max-width: 900px; margin: 0 auto; box-shadow: 0 18px 50px light-dark(rgba(25, 30, 43, .12), rgba(0, 0, 0, 0.31)); }
    .ppi-meta { display: grid; gap: 0; }
    .ppi-meta-row { display: flex; justify-content: space-between; gap: 18px; padding: 12px 0; border-bottom: 1px solid var(--line); }
    .ppi-meta-row span { color: var(--muted); }
    .ppi-meta-row strong { text-align: right; }
    .ppi-paid-note { padding: 14px; border-radius: 12px; background: light-dark(#eaf8f0, #26221D); color: light-dark(#16633f, #8DD5AB); line-height: 1.5; }
    .ppi-payment-form { display: grid; gap: 12px; }
    .ppi-record-card { scroll-margin-top: 90px; }
    .ppi-balance { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin: 0 0 10px; }
    .ppi-balance div { padding: 10px; border: 1px solid var(--line); border-radius: 10px; background: light-dark(#fcfaf5, #221E19); }
    .ppi-balance dt { color: var(--muted); font-size: 12px; font-weight: 700; }
    .ppi-balance dd { margin: 4px 0 0; font-size: 15px; font-weight: 800; overflow-wrap: anywhere; }
    .ppi-balance .ppi-balance__due { border-color: rgba(184, 137, 43, .35); background: light-dark(#faf6ec, #25211C); }
    .ppi-balance-track { height: 6px; margin-bottom: 16px; overflow: hidden; border-radius: 999px; background: light-dark(#f1ece2, #2A2621); }
    .ppi-balance-track span { display: block; height: 100%; border-radius: inherit; background: #157347; }
    .ppi-record-form { padding-top: 4px; }
    .ppi-record-form small { color: var(--muted); font-size: 12px; line-height: 1.45; }
    .ppi-record-form [data-record-type-hint]:empty { display: none; }
    .ppi-record-form [data-record-type-hint] { color: light-dark(#8a6414, #E3BA71); font-weight: 700; }
    .ppi-record-row { display: grid; grid-template-columns: minmax(0, 1fr) 86px; gap: 10px; }
    .ppi-record-currency input { text-transform: uppercase; }
    .ppi-record-hint { margin: 0; color: var(--muted); font-size: 13px; }
    .ppi-optional { color: var(--muted); font-size: 12px; font-weight: 400; }
    .ppi-record-more { border: 1px solid var(--line); border-radius: 10px; background: light-dark(#fff, #1E1A15); }
    .ppi-record-more > summary { padding: 10px 12px; color: light-dark(#4a4438, #CEC6BB); font-size: 13px; font-weight: 700; cursor: pointer; }
    .ppi-record-more[open] > summary { border-bottom: 1px solid var(--line); }
    .ppi-record-more > .field, .ppi-record-more > form { margin: 12px; }
    .ppi-mark-paid { margin-top: 14px; background: light-dark(#fcfaf5, #221E19); }
    .ppi-quick-pay { display: inline-flex; align-items: center; min-height: 30px; padding: 0 10px; border: 1px solid rgba(184, 137, 43, .35); border-radius: 8px; background: light-dark(#faf6ec, #25211C); color: light-dark(#8a6414, #E3BA71) !important; font-size: 12px; font-weight: 800; white-space: nowrap; }
    .ppi-quick-pay:hover { background: light-dark(#f3e9cf, #2F2A1C); }
    .ppi-row-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; }
    .ppi-receipt-grid { display: grid; grid-template-columns: minmax(300px, .8fr) minmax(0, 1.2fr); gap: 18px; align-items: start; }
    .ppi-upload-note { padding: 13px 15px; border: 1px solid light-dark(#d9e7df, #342F28); border-radius: 12px; background: light-dark(#fbf9f4, #231F1A); color: light-dark(#38604b, #A2CEB5); font-size: 14px; line-height: 1.55; }
    .ppi-file-input { padding: 13px; border: 1px dashed light-dark(#d9cfbc, #423D36); border-radius: 12px; background: light-dark(#fbf9f4, #231F1A); }
    .ppi-receipt-list { display: grid; gap: 11px; }
    .ppi-receipt-item { padding: 15px; border: 1px solid var(--line); border-radius: 13px; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center; }
    .ppi-receipt-item h4 { margin: 0 0 5px; font-size: 15px; }
    .ppi-receipt-item p { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.55; }
    .ppi-receipt-item .ppi-actions { justify-content: flex-end; }
    .ppi-secure-badge { display: inline-flex; align-items: center; gap: 7px; color: light-dark(#24633f, #94D3A9); font-size: 13px; font-weight: 800; }
    .ppi-secure-badge::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #2f9d60; box-shadow: 0 0 0 4px light-dark(#e7f6ed, #27241E); }
    .ppi-invoice-identity { display: flex; align-items: center; gap: 11px; min-width: 230px; }
    .ppi-invoice-icon { display: grid; width: 35px; height: 35px; flex: 0 0 auto; place-items: center; border-radius: 10px; background: light-dark(#faf6ec, #25211C); color: light-dark(#b8892b, #E5B663); }
    .ppi-invoice-icon svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
    .ppi-progress-cell { min-width: 112px; }
    .ppi-progress-cell > div:first-child { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
    .ppi-progress-cell span { color: var(--muted); font-size: 12px; }
    .ppi-progress-track { height: 4px; margin-top: 8px; overflow: hidden; border-radius: 999px; background: light-dark(#f1ece2, #2A2621); }
    .ppi-progress-track span { display: block; height: 100%; border-radius: inherit; background: #b8892b; }
    .ppi-amount-primary, .ppi-date-primary { color: var(--text); font-size: 14px; white-space: nowrap; }
    .ppi-date-primary { font-size: 14px; }
    .ppi-row-action { display: grid !important; width: 34px; height: 34px; place-items: center; border: 1px solid var(--line); border-radius: 9px; background: light-dark(#fff, #1E1A15); color: light-dark(#4a4438, #CEC6BB) !important; transition: border-color .16s ease, background .16s ease, color .16s ease; }
    .ppi-row-action:hover { border-color: #b8892b; background: light-dark(#faf6ec, #25211C); color: light-dark(#8a6414, #E3BA71) !important; }
    .ppi-row-action svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    body.is-admin .ppi-dashboard { gap: 18px; }
    body.is-admin .ppi-dashboard-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 28px; padding: 5px 2px 21px; border-bottom: 1px solid light-dark(#ece6d9, #322D27); }
    body.is-admin .ppi-dashboard-header h2 { margin: 5px 0 6px; color: light-dark(#17150f, #F6EDE2); font-family: var(--font-display); font-size: clamp(28px, 3vw, 38px); font-weight: 600; letter-spacing: -.045em; line-height: 1.05; }
    body.is-admin .ppi-dashboard-header p { max-width: 680px; margin: 0; color: light-dark(#6f6757, #A79F94); font-size: 14px; line-height: 1.55; }
    body.is-admin .ppi-dashboard-header__actions { flex: 0 0 auto; }
    body.is-admin .ppi-dashboard-header__actions a { min-height: 40px; padding-inline: 15px; border-radius: 8px; }
    body.is-admin .ppi-dashboard-header__actions svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    body.is-admin .ppi-summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    body.is-admin .admin-main .ppi-summary-card.panel { position: relative; min-height: 132px; padding: 18px; overflow: hidden; border-color: light-dark(#ece6d9, #322D27); border-radius: 11px; background: light-dark(#fff, #1E1A15); box-shadow: 0 1px 1px light-dark(rgba(23, 21, 15, .02), rgba(0, 0, 0, 0.05)); }
    body.is-admin .admin-main .ppi-summary-card--collected.panel { border-color: light-dark(#d9cfbc, #423D36); background: light-dark(#faf6ec, #25211C); }
    .ppi-summary-card__top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .ppi-summary-card__top > span:first-child { color: light-dark(#6f6757, #A79F94); font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
    .ppi-summary-icon { display: grid; width: 31px; height: 31px; place-items: center; border-radius: 8px; background: light-dark(#f1ece2, #2A2621); color: light-dark(#6f6757, #A79F94); }
    .ppi-summary-icon--amber { background: light-dark(#faf6ec, #25211C); color: light-dark(#b8892b, #E5B663); }
    .ppi-summary-icon--green { background: light-dark(#e9f6ef, #27231E); color: light-dark(#217a4e, #82D6A5); }
    .ppi-summary-icon svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
    body.is-admin .ppi-summary-card > strong { display: block; margin-top: 11px; overflow: hidden; color: light-dark(#17150f, #F6EDE2); font-size: clamp(22px, 2vw, 29px); font-weight: 600; letter-spacing: -.035em; line-height: 1; text-overflow: ellipsis; white-space: nowrap; }
    .ppi-summary-card__foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 12px; color: light-dark(#6f6757, #A79F94); font-size: 12px; }
    .ppi-summary-card__foot b { color: light-dark(#4a4438, #CEC6BB); font-weight: 600; }
    .ppi-summary-progress { height: 3px; margin: 11px -18px -18px; overflow: hidden; background: light-dark(#ece6d9, #2D2A24); }
    .ppi-summary-progress span { display: block; height: 100%; border-radius: 999px; background: #2e9161; }
    body.is-admin .admin-main .ppi-register.panel { overflow: hidden; border-color: light-dark(#ece6d9, #322D27); border-radius: 11px; background: light-dark(#fff, #1E1A15); }
    .ppi-register__head { display: flex; align-items: center; justify-content: space-between; gap: 18px; padding: 18px 20px 14px; }
    .ppi-register__head h3 { margin: 3px 0 0; color: light-dark(#17150f, #F6EDE2); font-size: 18px; letter-spacing: -.02em; }
    .ppi-register__count { padding: 5px 9px; border-radius: 999px; background: light-dark(#f1ece2, #2A2621); color: light-dark(#6f6757, #A79F94); font-size: 12px; font-weight: 700; }
    .ppi-filter-bar { display: grid; grid-template-columns: minmax(260px, 1fr) minmax(150px, .25fr) minmax(210px, .42fr) auto auto; gap: 10px; padding: 13px 20px; border-top: 1px solid light-dark(#f1ece2, #302B24); border-bottom: 1px solid light-dark(#ece6d9, #322D27); background: light-dark(#fbf9f4, #231F1A); }
    .ppi-filter-search, .ppi-filter-select { position: relative; }
    .ppi-filter-search svg { position: absolute; top: 50%; left: 12px; width: 16px; height: 16px; transform: translateY(-50%); fill: none; stroke: light-dark(#6f6757, #A79F94); stroke-width: 1.8; stroke-linecap: round; }
    body.is-admin .ppi-filter-bar input, body.is-admin .ppi-filter-bar select { width: 100%; min-height: 39px; border: 1px solid light-dark(#ece6d9, #322D27); border-radius: 7px; background-color: light-dark(#fff, #1E1A15); color: light-dark(#17150f, #F6EDE2); font-size: 13px; }
    body.is-admin .ppi-filter-bar input { padding-left: 38px; }
    body.is-admin .ppi-filter-bar input:focus, body.is-admin .ppi-filter-bar select:focus { border-color: #b8892b; box-shadow: 0 0 0 3px rgba(201, 163, 76, .1); }
    body.is-admin .ppi-filter-bar .button { min-height: 39px; padding-inline: 17px; border-radius: 7px; }
    .ppi-clear-filter { display: inline-flex; min-height: 39px; align-items: center; padding-inline: 7px; color: light-dark(#6f6757, #A79F94); font-size: 13px; font-weight: 650; text-decoration: none; }
    .ppi-clear-filter:hover { color: light-dark(#8a6414, #E3BA71); }
    .sr-only { position: absolute !important; width: 1px !important; height: 1px !important; padding: 0 !important; margin: -1px !important; overflow: hidden !important; clip: rect(0, 0, 0, 0) !important; white-space: nowrap !important; border: 0 !important; }
    .ppi-register-table th { padding: 11px 18px; background: light-dark(#fff, #1E1A15); color: light-dark(#6f6757, #A79F94); font-size: 11px; }
    .ppi-register-table td { padding: 16px 18px; }
    .ppi-register-table tbody tr { transition: background .15s ease; }
    .ppi-register-table tbody tr:hover { background: light-dark(#faf6ec, #25211C); }
    .ppi-register-table .ppi-status { border: 1px solid rgba(148,102,0,.11); }
    .ppi-register-table .ppi-status--paid { border-color: rgba(21,115,71,.11); }
    body.is-admin .ppi-invoice-topbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 28px; padding: 4px 2px 20px; border-bottom: 1px solid light-dark(#ece6d9, #322D27); }
    .ppi-invoice-heading { min-width: 0; }
    .ppi-invoice-heading__eyebrow { display: flex; align-items: center; gap: 10px; }
    .ppi-invoice-heading__eyebrow .ppi-status { padding: 4px 8px; font-size: 12px; }
    body.is-admin .ppi-invoice-heading h2 { margin: 8px 0 7px; color: light-dark(#17150f, #F6EDE2); font-family: var(--font-display); font-size: clamp(26px, 3vw, 36px); font-weight: 600; letter-spacing: -.045em; line-height: 1.05; }
    .ppi-invoice-heading__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; color: light-dark(#6f6757, #A79F94); font-size: 13px; }
    .ppi-invoice-heading__meta i { width: 3px; height: 3px; border-radius: 50%; background: light-dark(#d9cfbc, #3A3630); }
    body.is-admin .ppi-invoice-topbar__actions { flex: 0 0 auto; gap: 8px; }
    body.is-admin .ppi-invoice-topbar__actions .button, body.is-admin .ppi-invoice-topbar__actions .ghost-button { min-height: 38px; padding-inline: 13px; border-radius: 7px; }
    .ppi-invoice-topbar__actions svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .ppi-back-link { display: inline-flex; min-height: 38px; align-items: center; padding-inline: 5px; color: light-dark(#6f6757, #A79F94); font-size: 13px; font-weight: 650; text-decoration: none; }
    .ppi-back-link:hover { color: light-dark(#8a6414, #E3BA71); }
    body.is-admin .admin-main .ppi-receipt-workspace.panel { overflow: hidden; border-color: light-dark(#ece6d9, #322D27); border-radius: 11px; background: light-dark(#fff, #1E1A15); }
    .ppi-receipt-workspace__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; padding: 20px; border-bottom: 1px solid light-dark(#f1ece2, #302B24); }
    .ppi-receipt-workspace__head h3 { margin: 4px 0 5px; color: light-dark(#17150f, #F6EDE2); font-size: 19px; letter-spacing: -.025em; }
    .ppi-receipt-workspace__head p { margin: 0; color: light-dark(#6f6757, #A79F94); font-size: 13px; }
    .ppi-receipt-count { padding: 5px 9px; border-radius: 999px; background: light-dark(#f1ece2, #2A2621); color: light-dark(#6f6757, #A79F94); font-size: 12px; font-weight: 700; white-space: nowrap; }
    .ppi-proof-list { display: grid; }
    .ppi-proof-row { display: grid; grid-template-columns: 38px minmax(0, 1fr) minmax(135px, auto) auto; gap: 14px; align-items: center; padding: 16px 20px; border-bottom: 1px solid light-dark(#f1ece2, #302B24); }
    .ppi-proof-row:hover { background: light-dark(#faf6ec, #25211C); }
    .ppi-proof-icon { display: grid; width: 36px; height: 36px; flex: 0 0 auto; place-items: center; border-radius: 9px; background: light-dark(#faf6ec, #25211C); color: light-dark(#b8892b, #E5B663); }
    .ppi-proof-icon svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
    .ppi-proof-row__main { min-width: 0; }
    .ppi-proof-row__main h4, .ppi-receipt-empty h4 { margin: 0; color: light-dark(#17150f, #F6EDE2); font-size: 14px; font-weight: 650; }
    .ppi-proof-row__main p { margin: 4px 0 0; color: light-dark(#6f6757, #A79F94); font-size: 13px; }
    .ppi-proof-row__main small { display: block; margin-top: 4px; overflow: hidden; color: light-dark(#6f6757, #A79F94); font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
    .ppi-proof-row__amount { color: light-dark(#17150f, #F6EDE2); font-size: 14px; text-align: right; white-space: nowrap; }
    body.is-admin .ppi-proof-row__actions { flex-wrap: nowrap; gap: 7px; }
    body.is-admin .ppi-proof-row__actions .ghost-button { min-height: 34px; padding-inline: 11px; border-radius: 7px; font-size: 13px; }
    .ppi-receipt-empty { display: flex; align-items: center; gap: 13px; padding: 22px 20px; border-bottom: 1px solid light-dark(#f1ece2, #302B24); }
    .ppi-receipt-empty p { margin: 4px 0 0; color: light-dark(#6f6757, #A79F94); font-size: 13px; }
    .ppi-receipt-compose { background: light-dark(#fbf9f4, #231F1A); }
    .ppi-receipt-compose > summary { display: grid; grid-template-columns: minmax(0, 1fr) auto 18px; gap: 14px; align-items: center; padding: 15px 20px; cursor: pointer; list-style: none; }
    .ppi-receipt-compose > summary::-webkit-details-marker { display: none; }
    .ppi-receipt-compose > summary > span { display: inline-flex; align-items: center; gap: 9px; color: light-dark(#17150f, #F6EDE2); font-size: 13px; font-weight: 650; }
    .ppi-receipt-compose > summary > span b { display: grid; width: 23px; height: 23px; place-items: center; border-radius: 6px; background: light-dark(#17150f, #3A3328); color: #fff; font-size: 16px; font-weight: 400; }
    .ppi-receipt-compose > summary small { color: light-dark(#6f6757, #A79F94); font-size: 12px; }
    .ppi-receipt-compose > summary svg { width: 16px; height: 16px; fill: none; stroke: light-dark(#6f6757, #A79F94); stroke-width: 1.8; transition: transform .16s ease; }
    .ppi-receipt-compose[open] > summary svg { transform: rotate(180deg); }
    .ppi-receipt-compose__body { padding: 20px; border-top: 1px solid light-dark(#ece6d9, #322D27); background: light-dark(#fff, #1E1A15); }
    .ppi-receipt-form-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .ppi-receipt-form-span-2 { grid-column: span 2; }
    .ppi-receipt-form-grid .field label span { color: light-dark(#6f6757, #A79F94); font-weight: 400; }
    body.is-admin .ppi-receipt-form-grid input, body.is-admin .ppi-receipt-form-grid select, body.is-admin .ppi-receipt-form-grid textarea { border-color: light-dark(#ece6d9, #322D27); border-radius: 7px; background: light-dark(#fbf9f4, #231F1A); }
    body.is-admin .ppi-receipt-form-grid .ppi-file-input { min-height: 44px; padding: 6px; border-style: solid; }
    .ppi-file-input::file-selector-button { height: 30px; margin-right: 10px; padding: 0 11px; border: 0; border-radius: 5px; background: light-dark(#ece6d9, #2D2A24); color: light-dark(#17150f, #F6EDE2); cursor: pointer; font-size: 13px; font-weight: 650; }
    .ppi-receipt-submit { display: flex; justify-content: flex-end; padding-top: 4px; }
    body.is-admin .ppi-receipt-submit .button { min-height: 39px; border-radius: 7px; }
    @media (max-width: 1050px) {
        .ppi-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ppi-form-layout, .ppi-detail-grid, .ppi-receipt-grid { grid-template-columns: 1fr; }
        .ppi-live-card { position: static; }
        .ppi-filter-grid { grid-template-columns: 1fr 1fr; }
        body.is-admin .ppi-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ppi-filter-bar { grid-template-columns: minmax(240px, 1fr) minmax(140px, .4fr) minmax(190px, .6fr) auto; }
        .ppi-clear-filter { grid-column: 1 / -1; min-height: auto; padding: 0; }
        body.is-admin .ppi-invoice-topbar { align-items: flex-start; flex-direction: column; }
        .ppi-receipt-form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 680px) {
        .ppi-hero { align-items: flex-start; flex-direction: column; }
        .ppi-kpis, .ppi-grid-2, .ppi-grid-3, .ppi-filter-grid { grid-template-columns: 1fr; }
        .ppi-actions > * { width: 100%; justify-content: center; text-align: center; }
        .ppi-table th:nth-child(3), .ppi-table td:nth-child(3), .ppi-table th:nth-child(5), .ppi-table td:nth-child(5) { display: none; }
        .ppi-receipt-item { grid-template-columns: 1fr; }
        .ppi-receipt-item .ppi-actions { justify-content: flex-start; }
        body.is-admin .ppi-dashboard-header { align-items: flex-start; flex-direction: column; }
        body.is-admin .ppi-dashboard-header__actions { width: 100%; }
        body.is-admin .ppi-dashboard-header__actions > * { flex: 1; }
        body.is-admin .ppi-summary-grid { grid-template-columns: 1fr; }
        .ppi-filter-bar { grid-template-columns: 1fr; }
        body.is-admin .ppi-filter-bar .button { width: 100%; }
        body.is-admin .ppi-invoice-topbar__actions { width: 100%; }
        body.is-admin .ppi-invoice-topbar__actions .button, body.is-admin .ppi-invoice-topbar__actions .ghost-button { flex: 1; }
        .ppi-back-link { width: 100%; justify-content: center; }
        .ppi-proof-row { grid-template-columns: 38px minmax(0, 1fr); }
        .ppi-proof-row__amount { grid-column: 2; text-align: left; }
        .ppi-proof-row__actions { grid-column: 1 / -1; }
        .ppi-receipt-compose > summary { grid-template-columns: minmax(0, 1fr) 18px; }
        .ppi-receipt-compose > summary small { display: none; }
        .ppi-receipt-form-grid { grid-template-columns: 1fr; }
        .ppi-receipt-form-span-2 { grid-column: auto; }
    }
}
</style>
