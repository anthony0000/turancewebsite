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
    .ppi-status { display: inline-flex; align-items: center; gap: 7px; padding: 6px 10px; border-radius: 999px; background: #faf6ec; color: #8a6414; font-size: 13px; font-weight: 800; }
    .ppi-status::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .ppi-status--paid { background: #e9f8f0; color: #157347; }
    .ppi-empty { padding: 48px 24px; text-align: center; }
    .ppi-empty h3 { margin: 0 0 7px; }
    .ppi-empty p { margin: 0 auto 18px; max-width: 500px; color: var(--muted); }
    .ppi-form-layout { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(300px, .6fr); gap: 18px; align-items: start; }
    .ppi-stack { display: grid; gap: 18px; }
    .ppi-card { padding: clamp(18px, 2vw, 27px); }
    .ppi-card-head { display: flex; justify-content: space-between; gap: 18px; margin-bottom: 20px; }
    .ppi-card-head h3 { margin: 3px 0 0; font-size: 20px; }
    .ppi-card-head p { margin: 5px 0 0; color: var(--muted); }
    .ppi-step { width: 34px; height: 34px; border-radius: 50%; display: grid; place-items: center; flex: 0 0 auto; background: #eadfc6; color: #8a6414; font-weight: 800; }
    .ppi-grid-2, .ppi-grid-3 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .ppi-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .ppi-field-wide { grid-column: 1 / -1; }
    .ppi-live-card { position: sticky; top: 110px; overflow: hidden; }
    .ppi-live-top { padding: 24px; background: #17150f; color: white; }
    .ppi-live-top span { color: #b8892b; font-size: 13px; letter-spacing: .12em; text-transform: uppercase; }
    .ppi-live-top strong { display: block; margin-top: 7px; font-size: 22px; }
    .ppi-live-body { padding: 22px; }
    .ppi-live-row { display: flex; justify-content: space-between; gap: 18px; padding: 11px 0; border-bottom: 1px solid var(--line); }
    .ppi-live-row span { color: var(--muted); }
    .ppi-live-row strong { text-align: right; }
    .ppi-live-total { margin: 16px -22px -22px; padding: 22px; background: #faf6ec; }
    .ppi-live-total strong { display: block; margin-top: 4px; color: #b8892b; font-size: 31px; }
    .ppi-progress-note { margin-top: 10px; padding: 11px 13px; border-radius: 10px; background: #fbf9f4; color: var(--muted); font-size: 14px; line-height: 1.5; }
    .ppi-errors { padding: 16px 20px; border: 1px solid #f1b7b7; background: #fff4f4; color: #8e2525; border-radius: 14px; }
    .ppi-errors strong { display: block; margin-bottom: 7px; }
    .ppi-errors ul { margin: 0; padding-left: 18px; }
    .ppi-detail-grid { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(290px, .55fr); gap: 20px; align-items: start; }
    .ppi-document-stage { padding: clamp(10px, 2vw, 24px); overflow: auto; background: #ece6d9; }
    .ppi-document-frame { min-width: 760px; max-width: 900px; margin: 0 auto; box-shadow: 0 18px 50px rgba(25, 30, 43, .12); }
    .ppi-meta { display: grid; gap: 0; }
    .ppi-meta-row { display: flex; justify-content: space-between; gap: 18px; padding: 12px 0; border-bottom: 1px solid var(--line); }
    .ppi-meta-row span { color: var(--muted); }
    .ppi-meta-row strong { text-align: right; }
    .ppi-paid-note { padding: 14px; border-radius: 12px; background: #eaf8f0; color: #16633f; line-height: 1.5; }
    .ppi-payment-form { display: grid; gap: 12px; }
    .ppi-record-card { scroll-margin-top: 90px; }
    .ppi-balance { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; margin: 0 0 10px; }
    .ppi-balance div { padding: 10px; border: 1px solid var(--line); border-radius: 10px; background: #fcfaf5; }
    .ppi-balance dt { color: var(--muted); font-size: 12px; font-weight: 700; }
    .ppi-balance dd { margin: 4px 0 0; font-size: 15px; font-weight: 800; overflow-wrap: anywhere; }
    .ppi-balance .ppi-balance__due { border-color: rgba(184, 137, 43, .35); background: #faf6ec; }
    .ppi-balance-track { height: 6px; margin-bottom: 16px; overflow: hidden; border-radius: 999px; background: #f1ece2; }
    .ppi-balance-track span { display: block; height: 100%; border-radius: inherit; background: #157347; }
    .ppi-record-form { padding-top: 4px; }
    .ppi-record-form small { color: var(--muted); font-size: 12px; line-height: 1.45; }
    .ppi-record-form [data-record-type-hint]:empty { display: none; }
    .ppi-record-form [data-record-type-hint] { color: #8a6414; font-weight: 700; }
    .ppi-record-row { display: grid; grid-template-columns: minmax(0, 1fr) 86px; gap: 10px; }
    .ppi-record-currency input { text-transform: uppercase; }
    .ppi-record-hint { margin: 0; color: var(--muted); font-size: 13px; }
    .ppi-optional { color: var(--muted); font-size: 12px; font-weight: 400; }
    .ppi-record-more { border: 1px solid var(--line); border-radius: 10px; background: #fff; }
    .ppi-record-more > summary { padding: 10px 12px; color: #4a4438; font-size: 13px; font-weight: 700; cursor: pointer; }
    .ppi-record-more[open] > summary { border-bottom: 1px solid var(--line); }
    .ppi-record-more > .field, .ppi-record-more > form { margin: 12px; }
    .ppi-mark-paid { margin-top: 14px; background: #fcfaf5; }
    .ppi-quick-pay { display: inline-flex; align-items: center; min-height: 30px; padding: 0 10px; border: 1px solid rgba(184, 137, 43, .35); border-radius: 8px; background: #faf6ec; color: #8a6414 !important; font-size: 12px; font-weight: 800; white-space: nowrap; }
    .ppi-quick-pay:hover { background: #f3e9cf; }
    .ppi-row-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; }
    .ppi-receipt-grid { display: grid; grid-template-columns: minmax(300px, .8fr) minmax(0, 1.2fr); gap: 18px; align-items: start; }
    .ppi-upload-note { padding: 13px 15px; border: 1px solid #d9e7df; border-radius: 12px; background: #fbf9f4; color: #38604b; font-size: 14px; line-height: 1.55; }
    .ppi-file-input { padding: 13px; border: 1px dashed #d9cfbc; border-radius: 12px; background: #fbf9f4; }
    .ppi-receipt-list { display: grid; gap: 11px; }
    .ppi-receipt-item { padding: 15px; border: 1px solid var(--line); border-radius: 13px; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; align-items: center; }
    .ppi-receipt-item h4 { margin: 0 0 5px; font-size: 15px; }
    .ppi-receipt-item p { margin: 0; color: var(--muted); font-size: 14px; line-height: 1.55; }
    .ppi-receipt-item .ppi-actions { justify-content: flex-end; }
    .ppi-secure-badge { display: inline-flex; align-items: center; gap: 7px; color: #24633f; font-size: 13px; font-weight: 800; }
    .ppi-secure-badge::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #2f9d60; box-shadow: 0 0 0 4px #e7f6ed; }
    .ppi-invoice-identity { display: flex; align-items: center; gap: 11px; min-width: 230px; }
    .ppi-invoice-icon { display: grid; width: 35px; height: 35px; flex: 0 0 auto; place-items: center; border-radius: 10px; background: #faf6ec; color: #b8892b; }
    .ppi-invoice-icon svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
    .ppi-progress-cell { min-width: 112px; }
    .ppi-progress-cell > div:first-child { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
    .ppi-progress-cell span { color: var(--muted); font-size: 12px; }
    .ppi-progress-track { height: 4px; margin-top: 8px; overflow: hidden; border-radius: 999px; background: #f1ece2; }
    .ppi-progress-track span { display: block; height: 100%; border-radius: inherit; background: #b8892b; }
    .ppi-amount-primary, .ppi-date-primary { color: var(--text); font-size: 14px; white-space: nowrap; }
    .ppi-date-primary { font-size: 14px; }
    .ppi-row-action { display: grid !important; width: 34px; height: 34px; place-items: center; border: 1px solid var(--line); border-radius: 9px; background: #fff; color: #4a4438 !important; transition: border-color .16s ease, background .16s ease, color .16s ease; }
    .ppi-row-action:hover { border-color: #b8892b; background: #faf6ec; color: #8a6414 !important; }
    .ppi-row-action svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    body.is-admin .ppi-dashboard { gap: 18px; }
    body.is-admin .ppi-dashboard-header { display: flex; align-items: flex-end; justify-content: space-between; gap: 28px; padding: 5px 2px 21px; border-bottom: 1px solid #ece6d9; }
    body.is-admin .ppi-dashboard-header h2 { margin: 5px 0 6px; color: #17150f; font-family: var(--font-display); font-size: clamp(28px, 3vw, 38px); font-weight: 600; letter-spacing: -.045em; line-height: 1.05; }
    body.is-admin .ppi-dashboard-header p { max-width: 680px; margin: 0; color: #6f6757; font-size: 14px; line-height: 1.55; }
    body.is-admin .ppi-dashboard-header__actions { flex: 0 0 auto; }
    body.is-admin .ppi-dashboard-header__actions a { min-height: 40px; padding-inline: 15px; border-radius: 8px; }
    body.is-admin .ppi-dashboard-header__actions svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    body.is-admin .ppi-summary-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    body.is-admin .admin-main .ppi-summary-card.panel { position: relative; min-height: 132px; padding: 18px; overflow: hidden; border-color: #ece6d9; border-radius: 11px; background: #fff; box-shadow: 0 1px 1px rgba(23, 21, 15, .02); }
    body.is-admin .admin-main .ppi-summary-card--collected.panel { border-color: #d9cfbc; background: #faf6ec; }
    .ppi-summary-card__top { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .ppi-summary-card__top > span:first-child { color: #6f6757; font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
    .ppi-summary-icon { display: grid; width: 31px; height: 31px; place-items: center; border-radius: 8px; background: #f1ece2; color: #6f6757; }
    .ppi-summary-icon--amber { background: #faf6ec; color: #b8892b; }
    .ppi-summary-icon--green { background: #e9f6ef; color: #217a4e; }
    .ppi-summary-icon svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
    body.is-admin .ppi-summary-card > strong { display: block; margin-top: 11px; overflow: hidden; color: #17150f; font-size: clamp(22px, 2vw, 29px); font-weight: 600; letter-spacing: -.035em; line-height: 1; text-overflow: ellipsis; white-space: nowrap; }
    .ppi-summary-card__foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 12px; color: #6f6757; font-size: 12px; }
    .ppi-summary-card__foot b { color: #4a4438; font-weight: 600; }
    .ppi-summary-progress { height: 3px; margin: 11px -18px -18px; overflow: hidden; background: #ece6d9; }
    .ppi-summary-progress span { display: block; height: 100%; border-radius: 999px; background: #2e9161; }
    body.is-admin .admin-main .ppi-register.panel { overflow: hidden; border-color: #ece6d9; border-radius: 11px; background: #fff; }
    .ppi-register__head { display: flex; align-items: center; justify-content: space-between; gap: 18px; padding: 18px 20px 14px; }
    .ppi-register__head h3 { margin: 3px 0 0; color: #17150f; font-size: 18px; letter-spacing: -.02em; }
    .ppi-register__count { padding: 5px 9px; border-radius: 999px; background: #f1ece2; color: #6f6757; font-size: 12px; font-weight: 700; }
    .ppi-filter-bar { display: grid; grid-template-columns: minmax(260px, 1fr) minmax(150px, .25fr) minmax(210px, .42fr) auto auto; gap: 10px; padding: 13px 20px; border-top: 1px solid #f1ece2; border-bottom: 1px solid #ece6d9; background: #fbf9f4; }
    .ppi-filter-search, .ppi-filter-select { position: relative; }
    .ppi-filter-search svg { position: absolute; top: 50%; left: 12px; width: 16px; height: 16px; transform: translateY(-50%); fill: none; stroke: #6f6757; stroke-width: 1.8; stroke-linecap: round; }
    body.is-admin .ppi-filter-bar input, body.is-admin .ppi-filter-bar select { width: 100%; min-height: 39px; border: 1px solid #ece6d9; border-radius: 7px; background-color: #fff; color: #17150f; font-size: 13px; }
    body.is-admin .ppi-filter-bar input { padding-left: 38px; }
    body.is-admin .ppi-filter-bar input:focus, body.is-admin .ppi-filter-bar select:focus { border-color: #b8892b; box-shadow: 0 0 0 3px rgba(201, 163, 76, .1); }
    body.is-admin .ppi-filter-bar .button { min-height: 39px; padding-inline: 17px; border-radius: 7px; }
    .ppi-clear-filter { display: inline-flex; min-height: 39px; align-items: center; padding-inline: 7px; color: #6f6757; font-size: 13px; font-weight: 650; text-decoration: none; }
    .ppi-clear-filter:hover { color: #8a6414; }
    .sr-only { position: absolute !important; width: 1px !important; height: 1px !important; padding: 0 !important; margin: -1px !important; overflow: hidden !important; clip: rect(0, 0, 0, 0) !important; white-space: nowrap !important; border: 0 !important; }
    .ppi-register-table th { padding: 11px 18px; background: #fff; color: #6f6757; font-size: 11px; }
    .ppi-register-table td { padding: 16px 18px; }
    .ppi-register-table tbody tr { transition: background .15s ease; }
    .ppi-register-table tbody tr:hover { background: #faf6ec; }
    .ppi-register-table .ppi-status { border: 1px solid rgba(148,102,0,.11); }
    .ppi-register-table .ppi-status--paid { border-color: rgba(21,115,71,.11); }
    body.is-admin .ppi-invoice-topbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 28px; padding: 4px 2px 20px; border-bottom: 1px solid #ece6d9; }
    .ppi-invoice-heading { min-width: 0; }
    .ppi-invoice-heading__eyebrow { display: flex; align-items: center; gap: 10px; }
    .ppi-invoice-heading__eyebrow .ppi-status { padding: 4px 8px; font-size: 12px; }
    body.is-admin .ppi-invoice-heading h2 { margin: 8px 0 7px; color: #17150f; font-family: var(--font-display); font-size: clamp(26px, 3vw, 36px); font-weight: 600; letter-spacing: -.045em; line-height: 1.05; }
    .ppi-invoice-heading__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; color: #6f6757; font-size: 13px; }
    .ppi-invoice-heading__meta i { width: 3px; height: 3px; border-radius: 50%; background: #d9cfbc; }
    body.is-admin .ppi-invoice-topbar__actions { flex: 0 0 auto; gap: 8px; }
    body.is-admin .ppi-invoice-topbar__actions .button, body.is-admin .ppi-invoice-topbar__actions .ghost-button { min-height: 38px; padding-inline: 13px; border-radius: 7px; }
    .ppi-invoice-topbar__actions svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .ppi-back-link { display: inline-flex; min-height: 38px; align-items: center; padding-inline: 5px; color: #6f6757; font-size: 13px; font-weight: 650; text-decoration: none; }
    .ppi-back-link:hover { color: #8a6414; }
    body.is-admin .admin-main .ppi-receipt-workspace.panel { overflow: hidden; border-color: #ece6d9; border-radius: 11px; background: #fff; }
    .ppi-receipt-workspace__head { display: flex; align-items: flex-start; justify-content: space-between; gap: 18px; padding: 20px; border-bottom: 1px solid #f1ece2; }
    .ppi-receipt-workspace__head h3 { margin: 4px 0 5px; color: #17150f; font-size: 19px; letter-spacing: -.025em; }
    .ppi-receipt-workspace__head p { margin: 0; color: #6f6757; font-size: 13px; }
    .ppi-receipt-count { padding: 5px 9px; border-radius: 999px; background: #f1ece2; color: #6f6757; font-size: 12px; font-weight: 700; white-space: nowrap; }
    .ppi-proof-list { display: grid; }
    .ppi-proof-row { display: grid; grid-template-columns: 38px minmax(0, 1fr) minmax(135px, auto) auto; gap: 14px; align-items: center; padding: 16px 20px; border-bottom: 1px solid #f1ece2; }
    .ppi-proof-row:hover { background: #faf6ec; }
    .ppi-proof-icon { display: grid; width: 36px; height: 36px; flex: 0 0 auto; place-items: center; border-radius: 9px; background: #faf6ec; color: #b8892b; }
    .ppi-proof-icon svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
    .ppi-proof-row__main { min-width: 0; }
    .ppi-proof-row__main h4, .ppi-receipt-empty h4 { margin: 0; color: #17150f; font-size: 14px; font-weight: 650; }
    .ppi-proof-row__main p { margin: 4px 0 0; color: #6f6757; font-size: 13px; }
    .ppi-proof-row__main small { display: block; margin-top: 4px; overflow: hidden; color: #6f6757; font-size: 12px; text-overflow: ellipsis; white-space: nowrap; }
    .ppi-proof-row__amount { color: #17150f; font-size: 14px; text-align: right; white-space: nowrap; }
    body.is-admin .ppi-proof-row__actions { flex-wrap: nowrap; gap: 7px; }
    body.is-admin .ppi-proof-row__actions .ghost-button { min-height: 34px; padding-inline: 11px; border-radius: 7px; font-size: 13px; }
    .ppi-receipt-empty { display: flex; align-items: center; gap: 13px; padding: 22px 20px; border-bottom: 1px solid #f1ece2; }
    .ppi-receipt-empty p { margin: 4px 0 0; color: #6f6757; font-size: 13px; }
    .ppi-receipt-compose { background: #fbf9f4; }
    .ppi-receipt-compose > summary { display: grid; grid-template-columns: minmax(0, 1fr) auto 18px; gap: 14px; align-items: center; padding: 15px 20px; cursor: pointer; list-style: none; }
    .ppi-receipt-compose > summary::-webkit-details-marker { display: none; }
    .ppi-receipt-compose > summary > span { display: inline-flex; align-items: center; gap: 9px; color: #17150f; font-size: 13px; font-weight: 650; }
    .ppi-receipt-compose > summary > span b { display: grid; width: 23px; height: 23px; place-items: center; border-radius: 6px; background: #17150f; color: #fff; font-size: 16px; font-weight: 400; }
    .ppi-receipt-compose > summary small { color: #6f6757; font-size: 12px; }
    .ppi-receipt-compose > summary svg { width: 16px; height: 16px; fill: none; stroke: #6f6757; stroke-width: 1.8; transition: transform .16s ease; }
    .ppi-receipt-compose[open] > summary svg { transform: rotate(180deg); }
    .ppi-receipt-compose__body { padding: 20px; border-top: 1px solid #ece6d9; background: #fff; }
    .ppi-receipt-form-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; }
    .ppi-receipt-form-span-2 { grid-column: span 2; }
    .ppi-receipt-form-grid .field label span { color: #6f6757; font-weight: 400; }
    body.is-admin .ppi-receipt-form-grid input, body.is-admin .ppi-receipt-form-grid select, body.is-admin .ppi-receipt-form-grid textarea { border-color: #ece6d9; border-radius: 7px; background: #fbf9f4; }
    body.is-admin .ppi-receipt-form-grid .ppi-file-input { min-height: 44px; padding: 6px; border-style: solid; }
    .ppi-file-input::file-selector-button { height: 30px; margin-right: 10px; padding: 0 11px; border: 0; border-radius: 5px; background: #ece6d9; color: #17150f; cursor: pointer; font-size: 13px; font-weight: 650; }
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
