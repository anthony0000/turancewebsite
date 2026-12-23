@extends('admin.layouts.app')

@section('title', ($builderProposal ? 'Edit Proposal' : 'Proposal Studio').' | Admin')

@section('content')
    @php
        use Illuminate\Support\Js;
        use Illuminate\Support\Str;

        $isEditing = filled($builderProposal);
        $builderId = $builderProposal?->id ? 'proposal-'.$builderProposal->id : 'proposal-new';
        $templateOptions = $templates->map(fn ($template) => [
            'id' => $template->id,
            'slug' => $template->slug,
            'name' => $template->name,
            'description' => $template->description,
            'category' => $template->category,
            'theme_key' => $template->theme_key,
            'palette' => $template->palette,
            'settings' => $template->settings,
        ])->values();
    @endphp

    <style>
@layer admin-base {
        .proposal-studio-hero {
            background: transparent;
        }

        .proposal-template-strip,
        .proposal-builder-shell,
        .proposal-dashboard-grid {
            display: grid;
            gap: 18px;
        }

        .proposal-template-strip {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }

        .proposal-template-card {
            position: relative;
            display: grid;
            gap: 14px;
            min-height: 236px;
            padding: 14px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: light-dark(rgba(255, 255, 255, 0.88), rgba(29, 26, 22, 0.88));
            cursor: pointer;
            transition: border-color 0.2s ease, transform 0.2s ease, background 0.2s ease;
        }

        .proposal-template-card:hover,
        .proposal-template-card.is-active {
            border-color: rgba(20, 61, 50, 0.42);
            background: light-dark(#ffffff, #1E1A15);
            transform: translateY(-2px);
        }

        .proposal-template-card input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .proposal-template-card strong {
            display: block;
            color: var(--text);
            font-size: 15px;
            line-height: 1.18;
        }

        .proposal-template-card span {
            display: block;
            margin-top: 5px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.45;
        }

        /* Thumbnails take each template's real palette, the same way the PDF cover does. */
        .template-mini-preview {
            --mini-cover: #143d32;
            --mini-cover-ink: #ffffff;
            --mini-highlight: #8ccf5f;
            --mini-accent: #8ccf5f;
            --mini-primary: #143d32;
            display: grid;
            grid-template-columns: 0.85fr 1fr;
            gap: 8px;
            min-height: 126px;
        }

        .template-mini-cover,
        .template-mini-pages {
            border: 1px solid light-dark(rgba(20, 20, 20, 0.1), rgba(243, 237, 224, 0.1));
            border-radius: 4px;
            overflow: hidden;
        }

        .template-mini-cover {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 10px;
            background: var(--mini-cover);
            color: var(--mini-cover-ink);
        }

        .template-mini-cover i {
            display: block;
            width: 34%;
            height: 34px;
            margin-left: auto;
            border-radius: 2px;
            background: linear-gradient(160deg, light-dark(rgba(0, 0, 0, 0.55), rgba(0, 0, 0, 0.72)), light-dark(rgba(0, 0, 0, 0.18), rgba(243, 237, 224, 0.18)));
        }

        .template-mini-cover b {
            display: block;
            font-size: 11px;
            font-weight: 900;
            line-height: 1.05;
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .template-mini-cover b em {
            display: block;
            color: var(--mini-highlight);
            font-style: normal;
            font-weight: 500;
        }

        .template-mini-pages {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 5px;
            padding: 7px;
            background: light-dark(#f6f7f8, #25211C);
        }

        .template-mini-page {
            min-height: 48px;
            padding: 6px;
            background: light-dark(#ffffff, #1E1A15);
        }

        .template-mini-line {
            display: block;
            height: 3px;
            margin-bottom: 4px;
            background: light-dark(rgba(20, 20, 20, 0.16), rgba(243, 237, 224, 0.16));
        }

        .template-mini-line.short {
            width: 58%;
        }

        .template-mini-line.title {
            width: 75%;
            height: 4px;
            background: var(--mini-primary);
            opacity: 0.85;
        }

        .template-mini-accent {
            display: block;
            width: 40%;
            height: 7px;
            margin-bottom: 6px;
            background: var(--mini-accent);
        }

        .proposal-dashboard-grid {
            grid-template-columns: minmax(0, 0.78fr) minmax(0, 1.22fr);
            align-items: start;
        }

        /* The builder fills one screen: each column scrolls on its own, so the
           page no longer grows by the height of every proposal page. */
        .proposal-builder-shell {
            grid-template-columns: 290px minmax(0, 1fr) 340px;
            align-items: stretch;
            height: calc(100vh - 40px);
            min-height: 620px;
            scroll-margin-top: 20px;
        }

        .proposal-builder-panel {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 0;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: light-dark(rgba(255, 255, 255, 0.92), rgba(29, 26, 22, 0.92));
        }

        .proposal-builder-panel .panel-head {
            margin: 0;
            padding: 18px;
            border-bottom: 1px solid var(--line);
        }

        .proposal-builder-panel-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 18px;
        }

        .proposal-section-list {
            display: grid;
            gap: 8px;
        }

        .proposal-section-item {
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr) auto;
            gap: 8px;
            align-items: center;
            padding: 9px;
            border: 1px solid rgba(184, 137, 43, 0.16);
            border-radius: 8px;
            background: rgba(184, 137, 43, 0.04);
            cursor: grab;
        }

        .proposal-section-item.is-active {
            border-color: rgba(20, 61, 50, 0.38);
            background: rgba(20, 61, 50, 0.07);
        }

        .proposal-section-item.is-hidden {
            opacity: 0.55;
        }

        .proposal-section-item--locked {
            margin-top: 8px;
            border-style: dashed;
            border-color: rgba(20, 61, 50, 0.3);
            background: rgba(20, 61, 50, 0.055);
            cursor: default;
        }

        .proposal-section-lock {
            padding: 5px 7px;
            border-radius: 999px;
            background: #143d32;
            color: #ffffff !important;
            font-size: 11px !important;
            font-weight: 800;
            letter-spacing: 0.05em;
        }

        .proposal-section-index {
            display: grid;
            place-items: center;
            width: 28px;
            height: 28px;
            background: #143d32;
            color: #ffffff;
            font-size: 12px;
            font-weight: 800;
        }

        .proposal-section-item strong {
            display: block;
            overflow: hidden;
            color: var(--text);
            font-size: 14px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .proposal-section-item span {
            display: block;
            color: var(--muted);
            font-size: 12px;
            text-transform: uppercase;
        }

        .proposal-icon-row {
            display: flex;
            gap: 4px;
        }

        .proposal-icon-button {
            display: inline-grid;
            place-items: center;
            width: 28px;
            height: 28px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: light-dark(#ffffff, #1E1A15);
            color: var(--text);
            cursor: pointer;
            font-size: 13px;
            font-weight: 800;
        }

        .proposal-form-grid,
        .proposal-micro-grid {
            display: grid;
            gap: 12px;
        }

        .proposal-form-grid {
            grid-template-columns: 1fr 1fr;
        }

        .proposal-field {
            display: grid;
            gap: 7px;
        }

        .proposal-field.full {
            grid-column: 1 / -1;
        }

        .proposal-field label {
            color: var(--muted);
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.09em;
            text-transform: uppercase;
        }

        .proposal-field input,
        .proposal-field select,
        .proposal-field textarea {
            width: 100%;
            min-height: 40px;
            padding: 9px 11px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: light-dark(rgba(255, 255, 255, 0.92), rgba(29, 26, 22, 0.92));
            color: var(--text);
        }

        .proposal-field textarea {
            min-height: 92px;
            resize: vertical;
        }

        .proposal-color-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
        }

        .proposal-color-row input[type="color"] {
            height: 42px;
            padding: 4px;
        }

        .proposal-builder-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            background: light-dark(rgba(255, 255, 255, 0.88), rgba(29, 26, 22, 0.88));
        }

        .proposal-builder-toolbar-group {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .proposal-preview-stage {
            flex: 1 1 auto;
            min-height: 0;
            padding: 24px;
            overflow: auto;
            overscroll-behavior: contain;
            background:
                linear-gradient(45deg, light-dark(rgba(20, 20, 20, 0.035), rgba(243, 237, 224, 0.035)) 25%, transparent 25%),
                linear-gradient(-45deg, light-dark(rgba(20, 20, 20, 0.035), rgba(243, 237, 224, 0.035)) 25%, transparent 25%),
                light-dark(#ece6d9, #2D2A24);
            background-size: 26px 26px;
        }

        .proposal-live-document {
            width: 820px;
            margin: 0 auto;
        }

        .proposal-zoom-group .ghost-button[aria-pressed="true"] {
            border-color: #b8892b;
            background: light-dark(#faf6ec, #25211C);
            color: light-dark(#8a6414, #E3BA71);
        }

        .proposal-page-count {
            align-self: center;
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
        }

        .live-page {
            scroll-margin-top: 16px;
            transition: outline-color 0.2s ease;
            outline: 3px solid transparent;
            outline-offset: 6px;
        }

        .live-page.is-selected {
            outline-color: rgba(184, 137, 43, 0.7);
        }

        .live-page {
            position: relative;
            min-height: 1060px;
            margin-bottom: 26px;
            padding: 60px 62px 98px;
            background: light-dark(#ffffff, #1E1A15);
            border: 1px solid light-dark(rgba(20, 20, 20, 0.08), rgba(243, 237, 224, 0.08));
            box-shadow: 0 18px 44px light-dark(rgba(16, 24, 40, 0.16), rgba(0, 0, 0, 0.42));
            color: light-dark(#171717, #F5ECE1);
            font-family: var(--proposal-font, Urbanist), Urbanist, sans-serif;
        }

        .live-page[contenteditable] {
            outline: none;
        }

        .live-cover {
            display: grid;
            grid-template-columns: 1.1fr 0.72fr;
            padding: 0;
            background: var(--proposal-cover-bg, var(--proposal-primary, #143d32));
            color: var(--proposal-cover-ink, #ffffff);
        }

        .live-cover-main {
            position: relative;
            min-height: 1060px;
            padding: 70px 62px;
        }

        .live-cover-year {
            display: block;
            margin-top: 58px;
            color: var(--proposal-cover-year, var(--proposal-accent, #8ccf5f));
            font-size: 30px;
            font-weight: 700;
        }

        .live-cover h1 {
            position: absolute;
            left: 62px;
            right: 62px;
            bottom: 238px;
            margin: 0;
            max-width: 500px;
            font-size: 48px;
            line-height: 1.04;
            text-transform: uppercase;
            word-break: normal;
        }

        .live-cover h1 span {
            display: block;
            color: var(--proposal-cover-highlight, var(--proposal-accent, #8ccf5f));
            font-weight: 500;
        }

        .live-cover-side {
            padding: 74px 52px 74px 0;
        }

        .live-cover-image {
            height: 500px;
            background:
                linear-gradient(140deg, rgba(255,255,255,0.16), transparent 45%),
                repeating-linear-gradient(90deg, light-dark(#111, #3A3328) 0 18px, light-dark(#2d2d2d, #4B4233) 18px 21px, light-dark(#050505, #3A3328) 21px 34px);
        }

        .live-cover-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .live-meta {
            position: absolute;
            left: 62px;
            right: 54px;
            bottom: 116px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            width: auto;
            font-size: 10px;
            line-height: 1.55;
        }

        .live-meta-item {
            min-width: 0;
        }

        .live-meta-item span {
            display: block;
            margin-bottom: 4px;
            color: var(--proposal-cover-muted, rgba(255, 255, 255, 0.66));
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
        }

        .live-meta-item strong,
        .live-meta-item small {
            display: block;
            overflow-wrap: break-word;
        }

        .live-meta-item small {
            margin-top: 2px;
            color: var(--proposal-cover-muted, rgba(255, 255, 255, 0.62));
        }

        .live-page-kicker,
        .live-eyebrow,
        .live-footer,
        .live-stat span,
        .live-toc-number {
            letter-spacing: 0.09em;
            text-transform: uppercase;
        }

        .live-page-kicker {
            display: block;
            margin-bottom: 38px;
            padding-bottom: 14px;
            border-bottom: 1px solid light-dark(rgba(20, 20, 20, 0.1), rgba(243, 237, 224, 0.1));
            color: light-dark(#667085, #B5C0D8);
            font-size: 10px;
            font-weight: 700;
        }

        .live-eyebrow {
            display: block;
            margin-bottom: 10px;
            color: var(--proposal-accent, #e8b51f);
            font-size: 11px;
            font-weight: 700;
        }

        .live-title {
            margin: 0 0 18px;
            max-width: 650px;
            color: var(--proposal-primary, light-dark(#111111, #F6EEE2));
            font-size: 40px;
            line-height: 1.08;
            font-weight: 700;
        }

        .live-body {
            max-width: 700px;
            color: light-dark(#5f6368, #ACA499);
            font-size: 15px;
            line-height: 1.7;
        }

        .live-section-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 210px;
            gap: 36px;
        }

        .live-aside {
            padding: 20px;
            border: 1px solid light-dark(rgba(20, 20, 20, 0.1), rgba(243, 237, 224, 0.1));
            background: var(--proposal-surface, light-dark(#f3f4f0, #26231D));
        }

        .live-stat-grid,
        .live-team-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-top: 32px;
        }

        .live-stat,
        .live-card,
        .live-timeline-item {
            border: 1px solid light-dark(rgba(20, 20, 20, 0.1), rgba(243, 237, 224, 0.1));
            background: var(--proposal-surface, light-dark(#f3f4f0, #26231D));
        }

        .live-stat {
            padding: 16px;
        }

        .live-stat strong {
            display: block;
            margin-top: 5px;
            color: var(--proposal-primary, light-dark(#111111, #F6EEE2));
            font-size: 24px;
        }

        .live-protection-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            margin-top: 20px;
        }

        .live-protection-clause {
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr);
            gap: 8px;
            padding: 12px;
            border: 1px solid light-dark(rgba(20, 20, 20, 0.1), rgba(243, 237, 224, 0.1));
            background: var(--proposal-surface, light-dark(#f3f4f0, #26231D));
        }

        .live-protection-clause > span {
            color: var(--proposal-accent, #e8b51f);
            font-size: 10px;
            font-weight: 700;
        }

        .live-protection-clause h3 {
            margin: 0 0 4px;
            color: var(--proposal-primary, light-dark(#111111, #F6EEE2));
            font-size: 12px;
        }

        .live-protection-clause p,
        .live-protection-note {
            margin: 0;
            color: light-dark(#667085, #B5C0D8);
            font-size: 10px;
            line-height: 1.45;
        }

        .live-protection-note {
            margin-top: 10px;
            padding: 10px 12px;
            border-left: 3px solid var(--proposal-accent, light-dark(#e8b51f, #534627));
            background: light-dark(rgba(20, 20, 20, 0.035), rgba(243, 237, 224, 0.035));
        }

        .live-toc {
            columns: 2;
            margin: 22px 0 0;
            padding: 0;
            list-style: none;
        }

        .live-toc li {
            display: grid;
            grid-template-columns: 44px 1fr;
            gap: 10px;
            break-inside: avoid;
            padding: 10px 0;
            border-bottom: 1px solid light-dark(rgba(20, 20, 20, 0.08), rgba(243, 237, 224, 0.08));
        }

        .live-toc-number {
            color: var(--proposal-accent, #e8b51f);
            font-weight: 700;
        }

        .live-table {
            width: 100%;
            margin-top: 22px;
            border-collapse: collapse;
            table-layout: fixed;
            border-top: 3px solid var(--proposal-accent, light-dark(#e8b51f, #534627));
        }

        .live-table th,
        .live-table td {
            padding: 11px 9px;
            border-bottom: 1px solid light-dark(rgba(20, 20, 20, 0.08), rgba(243, 237, 224, 0.08));
            text-align: left;
            vertical-align: top;
        }

        .live-table th {
            background: var(--proposal-surface, light-dark(#f3f4f0, #26231D));
            color: light-dark(#667085, #B5C0D8);
            font-size: 10px;
            text-transform: uppercase;
        }

        .live-service-cell strong,
        .live-service-description {
            display: block;
        }

        .live-service-description {
            margin-top: 5px;
            color: light-dark(#667085, #B5C0D8);
            font-size: 12px;
            line-height: 1.45;
        }

        .live-col-package {
            width: 15%;
        }

        .live-col-service {
            width: 52%;
        }

        .live-col-qty {
            width: 10%;
            text-align: center;
        }

        .live-col-total {
            width: 23%;
        }

        .live-table .amount {
            color: var(--proposal-primary, light-dark(#111111, #F6EEE2));
            font-weight: 700;
            text-align: right;
            white-space: nowrap;
        }

        .live-timeline {
            display: grid;
            gap: 10px;
            margin-top: 22px;
        }

        .live-timeline-item {
            padding: 16px 18px 16px 58px;
            position: relative;
        }

        .live-timeline-item b {
            position: absolute;
            left: 18px;
            top: 20px;
            display: grid;
            place-items: center;
            width: 28px;
            height: 28px;
            background: var(--proposal-accent, #e8b51f);
            color: light-dark(#111111, #F6EEE2);
        }

        .live-card {
            padding: 16px;
        }

        .live-card-avatar {
            display: grid;
            place-items: center;
            width: 54px;
            height: 54px;
            margin-bottom: 14px;
            border-radius: 50%;
            background: var(--proposal-primary, light-dark(#111111, #3A3328));
            color: #ffffff;
            font-weight: 700;
        }

        .live-footer {
            position: absolute;
            left: 62px;
            right: 62px;
            bottom: 34px;
            display: flex;
            justify-content: space-between;
            padding-top: 12px;
            border-top: 1px solid light-dark(rgba(20, 20, 20, 0.1), rgba(243, 237, 224, 0.1));
            color: light-dark(#667085, #B5C0D8);
            font-size: 10px;
            font-weight: 700;
        }

        .proposal-rows {
            display: grid;
            gap: 10px;
        }

        .proposal-data-row {
            display: grid;
            grid-template-columns: minmax(150px, 1fr) minmax(180px, 1.2fr) 74px 90px 78px 64px 32px;
            gap: 8px;
            align-items: start;
        }

        .proposal-timeline-row {
            grid-template-columns: minmax(130px, 0.8fr) minmax(190px, 1.2fr) 90px 110px 110px 84px 32px;
        }

        .proposal-team-row {
            grid-template-columns: minmax(120px, 0.8fr) minmax(120px, 0.8fr) minmax(190px, 1.2fr) minmax(150px, 1fr) 32px;
        }

        .proposal-data-row input,
        .proposal-data-row textarea,
        .proposal-data-row select {
            width: 100%;
            min-height: 36px;
            padding: 8px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: light-dark(#ffffff, #1E1A15);
            font-size: 13px;
        }

        .proposal-data-row textarea {
            min-height: 36px;
            resize: vertical;
        }

        .proposal-price-row {
            display: grid;
            gap: 8px;
            padding: 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: light-dark(#fffdf8, #201C17);
        }

        .proposal-price-row__head {
            display: grid;
            grid-template-columns: minmax(90px, 0.45fr) minmax(0, 1fr) 32px;
            gap: 8px;
        }

        .proposal-price-row__numbers {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr)) minmax(120px, 1.2fr);
            gap: 8px;
            align-items: end;
        }

        .proposal-price-row label,
        .proposal-price-row__total {
            display: grid;
            gap: 4px;
            color: var(--muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .proposal-price-row__total strong {
            min-height: 36px;
            padding: 8px 0;
            color: var(--text);
            font-size: 14px;
            letter-spacing: 0;
            text-align: right;
            text-transform: none;
        }

        .proposal-price-row input,
        .proposal-price-row textarea {
            width: 100%;
            min-height: 36px;
            padding: 8px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: light-dark(#ffffff, #1E1A15);
            color: var(--text);
            font-size: 13px;
            letter-spacing: 0;
            text-transform: none;
        }

        .proposal-price-row textarea { resize: vertical; }

        .proposal-pricing-summary {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 6px 16px;
            max-width: 340px;
            margin: 16px 0 0 auto;
            font-size: 13px;
        }

        .proposal-pricing-summary dt { color: var(--muted); }
        .proposal-pricing-summary dd { margin: 0; font-weight: 700; text-align: right; }
        .proposal-pricing-summary .is-grand { padding-top: 6px; border-top: 1px solid var(--line); color: var(--text); font-size: 15px; }

        .proposal-restore-banner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin: 0 0 12px;
            padding: 10px 12px;
            border: 1px solid rgba(184, 137, 43, 0.3);
            border-radius: 8px;
            background: light-dark(#faf6ec, #25211C);
            color: light-dark(#8a6414, #E3BA71);
            font-size: 13px;
            font-weight: 700;
        }

        .proposal-restore-banner[hidden] { display: none; }
        .proposal-restore-banner span { flex: 1 1 220px; }

        .proposal-archive-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-bottom: 14px;
        }

        .proposal-archive-filters input,
        .proposal-archive-filters select {
            min-height: 40px;
            padding: 8px 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: light-dark(#fff, #1E1A15);
            font-size: 13px;
        }

        .proposal-archive-filters input { flex: 1 1 260px; }
        .proposal-archive-clear { color: var(--muted); font-size: 13px; font-weight: 700; }
        .proposal-archive-pages { margin-top: 14px; }
        .proposal-pipeline-value { font-size: clamp(18px, 2vw, 26px) !important; overflow-wrap: anywhere; }

        .proposal-section-item .proposal-icon-row {
            grid-column: 2 / -1;
            flex-wrap: wrap;
        }

        .proposal-section-item .proposal-icon-button {
            width: 26px;
            height: 26px;
            padding: 0;
        }

        .proposal-icon-button svg {
            width: 14px;
            height: 14px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .proposal-icon-button:disabled { opacity: 0.35; cursor: default; }
        .proposal-icon-button:focus-visible { outline: 2px solid #b8892b; outline-offset: 1px; }

        .proposal-empty-state {
            padding: 20px;
            border: 1px dashed var(--line);
            border-radius: 8px;
            color: var(--muted);
            text-align: center;
        }

        @media (max-width: 1420px) {
            .proposal-template-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .proposal-builder-shell,
            .proposal-dashboard-grid {
                grid-template-columns: 1fr;
            }

            .proposal-builder-shell {
                height: auto;
            }

            .proposal-builder-panel-body {
                max-height: 70vh;
            }

            .proposal-preview-stage {
                height: 80vh;
                flex: none;
            }
        }

        @media (max-width: 760px) {
            .proposal-template-strip,
            .proposal-form-grid,
            .proposal-color-row {
                grid-template-columns: 1fr;
            }

            .proposal-data-row,
            .proposal-timeline-row,
            .proposal-team-row,
            .proposal-price-row__numbers {
                grid-template-columns: 1fr;
            }

            .proposal-preview-stage {
                padding: 12px;
            }

            .proposal-live-document {
                width: 720px;
            }
        }
    }
</style>

    <section class="dashboard-command proposal-studio-hero">
        <div class="dashboard-command-main">
            <span class="eyebrow">Proposal Studio</span>
            <h2>{{ $isEditing ? 'Refine the saved proposal.' : 'Create a client-ready proposal.' }}</h2>
            <p>Choose a template, edit the live document, and export when ready.</p>
            <div class="dashboard-command-actions">
                <a class="button" href="#proposal-builder">{{ $isEditing ? 'Continue' : 'Start' }}</a>
                @if ($builderProposal)
                    <a class="ghost-button" href="{{ route('admin.proposals.show', $builderProposal) }}">Open Preview</a>
                @endif
                <a class="ghost-button" href="#proposal-archive">Archive</a>
            </div>
        </div>

        <div class="dashboard-status-grid">
            <div class="status-card">
                <span class="metric-label">Saved Proposals</span>
                <strong>{{ number_format($proposalCount) }}</strong>
                <p>{{ number_format($statusCounts['accepted'] ?? 0) }} accepted · {{ number_format(($statusCounts['sent'] ?? 0) + ($statusCounts['viewed'] ?? 0)) }} awaiting reply</p>
            </div>
            <div class="status-card">
                <span class="metric-label">Pipeline Value</span>
                <strong class="proposal-pipeline-value">{{ $pipelineValue }}</strong>
                <p>Open and accepted proposals, by currency.</p>
            </div>
        </div>
    </section>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="panel panel-padded">
        <div class="panel-head">
            <span class="eyebrow">Templates</span>
            <h2>Choose a direction</h2>
            <p>Pick the visual structure before editing the live document.</p>
        </div>

        <div class="proposal-template-strip" data-template-list>
            @foreach ($templates as $template)
                <label class="proposal-template-card" data-template-card data-template-id="{{ $template->id }}">
                    <input type="radio" name="proposal_template_selector" value="{{ $template->id }}"
                        @checked((int) $builderState['proposal']['proposal_template_id'] === $template->id)>
                    @php
                        $miniPalette = $template->palette ?? [];
                        $miniDark = in_array($template->theme_key, ['green', 'dark'], true);
                        $miniPrimary = $miniPalette['primary'] ?? '#111111';
                        $miniAccent = $miniPalette['accent'] ?? '#e8b51f';
                    @endphp
                    <div class="template-mini-preview" data-theme="{{ $template->theme_key }}"
                        style="--mini-cover: {{ $miniDark ? $miniPrimary : $miniAccent }}; --mini-cover-ink: {{ $miniDark ? '#ffffff' : '#111111' }}; --mini-highlight: {{ $miniDark ? $miniAccent : '#ffffff' }}; --mini-accent: {{ $miniAccent }}; --mini-primary: {{ $miniPrimary }};">
                        <div class="template-mini-cover" aria-hidden="true">
                            <i></i>
                            <b><em>{{ Str::headline($template->theme_key) }}</em>Proposal</b>
                        </div>
                        <div class="template-mini-pages" aria-hidden="true">
                            <div class="template-mini-page">
                                <span class="template-mini-accent"></span>
                                <span class="template-mini-line title"></span>
                                <span class="template-mini-line short"></span>
                            </div>
                            <div class="template-mini-page">
                                <span class="template-mini-line title"></span>
                                <span class="template-mini-line"></span>
                                <span class="template-mini-accent"></span>
                            </div>
                            <div class="template-mini-page">
                                <span class="template-mini-line short"></span>
                                <span class="template-mini-line"></span>
                            </div>
                            <div class="template-mini-page">
                                <span class="template-mini-accent"></span>
                                <span class="template-mini-line short"></span>
                            </div>
                        </div>
                    </div>
                    <div>
                        <strong>{{ $template->name }}</strong>
                        <span>{{ $template->description }}</span>
                    </div>
                </label>
            @endforeach
        </div>
    </section>

    <form id="proposal-builder" method="POST"
        action="{{ $isEditing ? route('admin.proposals.update', $builderProposal) : route('admin.proposals.store') }}"
        enctype="multipart/form-data" data-proposal-builder data-builder-id="{{ $builderId }}"
        data-saved-at="{{ $builderProposal?->updated_at?->toIso8601String() }}" data-has-errors="{{ $errors->any() ? '1' : '0' }}">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <input type="hidden" name="proposal_template_id" data-field="proposal_template_id" value="{{ $builderState['proposal']['proposal_template_id'] }}">
        <input type="hidden" name="sections_payload" data-payload="sections">
        <input type="hidden" name="pricing_payload" data-payload="pricing">
        <input type="hidden" name="timeline_payload" data-payload="timeline">
        <input type="hidden" name="team_payload" data-payload="team">

        <div class="proposal-builder-shell">
            <aside class="proposal-builder-panel">
                <div class="panel-head">
                    <span class="eyebrow">Sections</span>
                    <h2 class="panel-title">Page stack</h2>
                </div>
                <div class="proposal-builder-panel-body">
                    <div class="proposal-section-list" data-section-list></div>
                    <div class="proposal-section-item proposal-section-item--locked" aria-label="Mandatory protected proposal section">
                        <span class="proposal-section-index">{{ str_pad((string) (count($builderState['sections']) + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <div>
                            <strong>{{ config('proposals.protection.title') }}</strong>
                            <span>Always included in every export</span>
                        </div>
                        <span class="proposal-section-lock">Locked</span>
                    </div>

                    <div class="proposal-field" style="margin-top: 14px;">
                        <label for="section-library">Add Section</label>
                        <select id="section-library" data-section-library></select>
                    </div>
                    <button type="button" class="button" style="width: 100%; margin-top: 10px;" data-add-section>Add Section</button>
                </div>
            </aside>

            <section class="proposal-builder-panel">
                <div class="proposal-builder-toolbar">
                    <div class="proposal-builder-toolbar-group proposal-zoom-group" role="group" aria-label="Preview zoom">
                        <button type="button" class="ghost-button" data-preview-zoom="fit" aria-pressed="true" title="Fit the page to the canvas width">Fit</button>
                        <button type="button" class="ghost-button" data-preview-zoom="100" aria-pressed="false">100%</button>
                        <button type="button" class="ghost-button" data-preview-zoom="75" aria-pressed="false">75%</button>
                        <span class="proposal-page-count" data-page-count aria-live="polite"></span>
                    </div>
                    <div class="proposal-builder-toolbar-group">
                        <span class="admin-pill" data-autosave-status>Ready</span>
                        <button type="button" class="ghost-button" data-ai-generate>Generate Draft</button>
                        <button type="button" class="button" data-ai-improve>Improve This Section</button>
                    </div>
                </div>

                <div class="proposal-restore-banner" data-restore-banner hidden role="status">
                    <span data-restore-message>Unsaved changes from an earlier session were found.</span>
                    <button type="button" class="button" data-restore-apply>Restore</button>
                    <button type="button" class="ghost-button" data-restore-discard>Discard</button>
                </div>

                <div class="proposal-preview-stage">
                    <div class="proposal-live-document" data-live-preview></div>
                </div>
            </section>

            <aside class="proposal-builder-panel">
                <div class="panel-head">
                    <span class="eyebrow">Setup and Style</span>
                    <h2 class="panel-title">Proposal details</h2>
                </div>
                <div class="proposal-builder-panel-body">
                    <div class="proposal-form-grid">
                        <div class="proposal-field full">
                            <label for="title">Proposal Title</label>
                            <input id="title" name="title" data-field="title" value="{{ $builderState['proposal']['title'] }}" required>
                        </div>
                        <div class="proposal-field">
                            <label for="client_name">Client Name</label>
                            <input id="client_name" name="client_name" data-field="client_name" value="{{ $builderState['proposal']['client_name'] }}">
                        </div>
                        <div class="proposal-field">
                            <label for="client_company">Client Company</label>
                            <input id="client_company" name="client_company" data-field="client_company" value="{{ $builderState['proposal']['client_company'] }}">
                        </div>
                        <div class="proposal-field">
                            <label for="prepared_by">Prepared By</label>
                            <input id="prepared_by" name="prepared_by" data-field="prepared_by" value="{{ $builderState['proposal']['prepared_by'] }}">
                        </div>
                        <div class="proposal-field">
                            <label for="company_name">Company Name</label>
                            <input id="company_name" name="company_name" data-field="company_name" value="{{ $builderState['proposal']['company_name'] }}" required>
                        </div>
                        <div class="proposal-field full">
                            <label for="company_slogan">Company Slogan</label>
                            <input id="company_slogan" name="company_slogan" data-field="company_slogan" value="{{ $builderState['proposal']['company_slogan'] }}">
                        </div>
                        <div class="proposal-field">
                            <label for="proposal_date">Proposal Date</label>
                            <input id="proposal_date" type="date" name="proposal_date" data-field="proposal_date" value="{{ $builderState['proposal']['proposal_date'] }}">
                        </div>
                        <div class="proposal-field">
                            <label for="reference_number">Reference</label>
                            <input id="reference_number" name="reference_number" data-field="reference_number" value="{{ $builderState['proposal']['reference_number'] }}">
                        </div>
                        <div class="proposal-field">
                            <label for="status">Status</label>
                            <select id="status" name="status" data-field="status">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}" @selected($builderState['proposal']['status'] === $status)>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="proposal-field">
                            <label for="currency">Currency</label>
                            <input id="currency" name="currency" data-field="currency" value="{{ $builderState['proposal']['currency'] }}">
                        </div>
                        <div class="proposal-field">
                            <label for="contact_email">Email</label>
                            <input id="contact_email" type="email" name="contact_email" data-field="contact_email" value="{{ $builderState['proposal']['contact_email'] }}">
                        </div>
                        <div class="proposal-field">
                            <label for="phone_number">Phone</label>
                            <input id="phone_number" name="phone_number" data-field="phone_number" value="{{ $builderState['proposal']['phone_number'] }}">
                        </div>
                        <div class="proposal-field full">
                            <label for="website">Website</label>
                            <input id="website" name="website" data-field="website" value="{{ $builderState['proposal']['website'] }}">
                        </div>
                        <div class="proposal-field full">
                            <label for="business_address">Business Address</label>
                            <textarea id="business_address" name="business_address" data-field="business_address">{{ $builderState['proposal']['business_address'] }}</textarea>
                        </div>
                    </div>

                    <div class="proposal-micro-grid" style="margin-top: 18px;">
                        <div class="proposal-color-row">
                            <div class="proposal-field">
                                <label for="primary_color">Primary</label>
                                <input id="primary_color" type="color" name="primary_color" data-setting="primary_color" value="{{ $builderState['settings']['primary_color'] }}">
                            </div>
                            <div class="proposal-field">
                                <label for="secondary_color">Secondary</label>
                                <input id="secondary_color" type="color" name="secondary_color" data-setting="secondary_color" value="{{ $builderState['settings']['secondary_color'] }}">
                            </div>
                            <div class="proposal-field">
                                <label for="accent_color">Accent</label>
                                <input id="accent_color" type="color" name="accent_color" data-setting="accent_color" value="{{ $builderState['settings']['accent_color'] }}">
                            </div>
                        </div>

                        <div class="proposal-form-grid">
                            <div class="proposal-field">
                                <label for="font_family">Font</label>
                                <select id="font_family" name="font_family" data-setting="font_family">
                                    @foreach (['Urbanist'] as $font)
                                        <option value="{{ $font }}" @selected($builderState['settings']['font_family'] === $font)>{{ $font }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="proposal-field">
                                <label for="watermark">Watermark</label>
                                <input id="watermark" name="watermark" data-setting="watermark" value="{{ $builderState['settings']['watermark'] }}">
                            </div>
                            <div class="proposal-field">
                                <label for="header_style">Header</label>
                                <select id="header_style" name="header_style" data-setting="header_style">
                                    @foreach (['Minimal bar', 'Editorial split', 'Clean masthead', 'Dark executive', 'Agency grid'] as $style)
                                        <option value="{{ $style }}" @selected($builderState['settings']['header_style'] === $style)>{{ $style }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="proposal-field">
                                <label for="footer_style">Footer</label>
                                <select id="footer_style" name="footer_style" data-setting="footer_style">
                                    @foreach (['Reference footer', 'Gold folio', 'Thin line', 'Luxury footer', 'Project folio'] as $style)
                                        <option value="{{ $style }}" @selected($builderState['settings']['footer_style'] === $style)>{{ $style }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <label class="proposal-field" style="display:flex;grid-template-columns:auto 1fr;align-items:center;gap:10px;">
                            <input type="checkbox" name="page_numbering" value="1" data-setting="page_numbering" @checked($builderState['settings']['page_numbering']) style="width:auto;min-height:auto;">
                            <span style="font-size:12px;color:var(--text);font-weight:700;">Page numbering</span>
                        </label>
                    </div>

                    <div class="proposal-form-grid" style="margin-top: 18px;">
                        <div class="proposal-field">
                            <label for="logo">Logo</label>
                            <input id="logo" type="file" name="logo" accept="image/*" data-asset="logo">
                        </div>
                        <div class="proposal-field">
                            <label for="cover_image">Cover Image</label>
                            <input id="cover_image" type="file" name="cover_image" accept="image/*" data-asset="cover_image">
                        </div>
                        <div class="proposal-field full">
                            <label for="background_image">Background Image</label>
                            <input id="background_image" type="file" name="background_image" accept="image/*" data-asset="background_image">
                        </div>
                    </div>

                    <div class="proposal-micro-grid" style="margin-top: 18px;">
                        <div class="panel-head" style="padding:0;border:0;margin-bottom:0;">
                            <span class="eyebrow">Selected Section</span>
                            <h2 class="panel-title" data-selected-section-label>Section</h2>
                        </div>
                        <div class="proposal-field">
                            <label for="section_title">Title</label>
                            <input id="section_title" data-section-field="title">
                        </div>
                        <div class="proposal-field">
                            <label for="section_eyebrow">Eyebrow</label>
                            <input id="section_eyebrow" data-section-field="eyebrow">
                        </div>
                        <div class="proposal-field">
                            <label for="section_layout">Layout</label>
                            <select id="section_layout" data-section-field="layout_style">
                                <option value="editorial">Editorial</option>
                                <option value="split">Split</option>
                                <option value="table">Table</option>
                                <option value="cards">Cards</option>
                            </select>
                        </div>
                        <div class="proposal-field">
                            <label for="section_body">Body</label>
                            <textarea id="section_body" data-section-field="body"></textarea>
                        </div>
                    </div>
                </div>
            </aside>
        </div>

        <div class="proposal-dashboard-grid" style="margin-top: 24px;">
            <section class="panel panel-padded">
                <div class="panel-head">
                    <span class="eyebrow">Pricing Table Builder</span>
                    <h2>Packages and service investment</h2>
                    <p>VAT is applied at {{ number_format((float) config('proposals.default_tax_rate', 7.5), 2) }}% by default. Adjust the rate per item when needed.</p>
                </div>
                <div class="proposal-rows" data-pricing-rows></div>
                <button type="button" class="ghost-button" style="margin-top: 12px;" data-add-pricing>Add Pricing Item</button>
                <dl class="proposal-pricing-summary" data-pricing-summary aria-live="polite"></dl>
            </section>

            <section class="panel panel-padded">
                <div class="panel-head">
                    <span class="eyebrow">Timeline and Team</span>
                    <h2>Milestones and delivery ownership</h2>
                </div>
                <div class="proposal-rows" data-timeline-rows></div>
                <button type="button" class="ghost-button" style="margin-top: 12px;" data-add-timeline>Add Milestone</button>

                <div class="proposal-rows" data-team-rows style="margin-top: 20px;"></div>
                <button type="button" class="ghost-button" style="margin-top: 12px;" data-add-team>Add Team Member</button>
            </section>
        </div>

        <section class="panel panel-padded" style="margin-top: 24px;">
            <div class="section-heading" style="margin:0;">
                <div>
                    <span class="eyebrow">Export</span>
                    <h2>{{ $isEditing ? 'Export proposal' : 'Save to unlock exports' }}</h2>
                    <p>PDF, Word, print, and share link options. Press <kbd>Ctrl</kbd>/<kbd>⌘</kbd> + <kbd>S</kbd> to save at any time.</p>
                </div>
                <div class="hero-actions" style="margin-top:0;">
                    <button type="submit" class="button">{{ $isEditing ? 'Save Proposal' : 'Generate Proposal' }}</button>
                    @if ($builderProposal)
                        <a class="ghost-button" href="{{ route('admin.proposals.pdf', $builderProposal) }}">PDF</a>
                        <a class="ghost-button" href="{{ route('admin.proposals.word', $builderProposal) }}">Word</a>
                        <a class="ghost-button" href="{{ route('admin.proposals.print', $builderProposal) }}">Print</a>
                        <a class="ghost-button" href="{{ route('proposals.share', $builderProposal->public_token) }}" target="_blank" rel="noopener">Share Link</a>
                    @endif
                </div>
            </div>
        </section>
    </form>

    <section class="panel panel-padded" id="proposal-archive">
        <div class="panel-head">
            <span class="eyebrow">Archive</span>
            <h2>Saved proposals</h2>
            <p>Edit, duplicate, export, or delete from one menu.</p>
        </div>

        <form class="proposal-archive-filters" method="GET" action="{{ $isEditing ? route('admin.proposals.edit', $builderProposal) : route('admin.proposals.index') }}#proposal-archive">
            <label class="sr-only" for="proposal-archive-search">Search proposals</label>
            <input id="proposal-archive-search" type="search" name="q" value="{{ $archiveFilters['q'] }}" placeholder="Search number, reference, title or client">
            <label class="sr-only" for="proposal-archive-status">Status</label>
            <select id="proposal-archive-status" name="status">
                <option value="">All statuses ({{ number_format($proposalCount) }})</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($archiveFilters['status'] === $status)>{{ ucfirst($status) }} ({{ number_format($statusCounts[$status] ?? 0) }})</option>
                @endforeach
            </select>
            <button class="ghost-button" type="submit">Filter</button>
            @if ($archiveFilters['q'] !== '' || $archiveFilters['status'])
                <a class="proposal-archive-clear" href="{{ $isEditing ? route('admin.proposals.edit', $builderProposal) : route('admin.proposals.index') }}#proposal-archive">Clear</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="quote-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Client</th>
                        <th>Template</th>
                        <th>Status</th>
                        <th>Value</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($proposals as $proposal)
                        <tr>
                            <td>
                                <strong>{{ $proposal->proposal_number }}</strong>
                                <span>{{ $proposal->reference_number }}</span>
                            </td>
                            <td>
                                <strong>{{ $proposal->client_company ?: $proposal->client_name ?: 'Client' }}</strong>
                                <span>{{ $proposal->title }}</span>
                            </td>
                            <td>
                                <strong>{{ $proposal->template?->name ?? 'Template' }}</strong>
                                <span>{{ Str::headline($proposal->theme_key) }}</span>
                            </td>
                            <td>
                                <strong>{{ ucfirst($proposal->status) }}</strong>
                                <span>Edited {{ optional($proposal->updated_at)->format('M d, Y') }}</span>
                            </td>
                            <td>
                                <strong>{{ $proposal->currency }} {{ number_format((float) $proposal->grand_total, 2) }}</strong>
                                <span>{{ optional($proposal->proposal_date)->format('M d, Y') }}</span>
                            </td>
                            <td>
                                <details class="action-menu">
                                    <summary>Actions</summary>
                                    <div class="action-menu-panel">
                                        <a href="{{ route('admin.proposals.show', $proposal) }}">Preview</a>
                                        <a href="{{ route('admin.proposals.edit', $proposal) }}">Edit</a>
                                        <a href="{{ route('admin.proposals.pdf', $proposal) }}">Download PDF</a>
                                        <form method="POST" action="{{ route('admin.proposals.duplicate', $proposal) }}">
                                            @csrf
                                            <button type="submit">Duplicate</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.proposals.destroy', $proposal) }}" onsubmit="return confirm('Delete this proposal?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit">Delete</button>
                                        </form>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                @if ($archiveFilters['q'] !== '' || $archiveFilters['status'])
                                    <strong>No proposals match these filters.</strong>
                                    <span>Try another search or clear the filters.</span>
                                @else
                                    <strong>No proposals created yet.</strong>
                                    <span>Generate the first proposal from the builder above.</span>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($proposals->hasPages())
            <div class="proposal-archive-pages">{{ $proposals->links() }}</div>
        @endif
    </section>

    <script>
        (() => {
            const form = document.querySelector('[data-proposal-builder]');

            if (!form) {
                return;
            }

            const templates = {{ Js::from($templateOptions) }};
            const defaults = {{ Js::from(config('proposals.sections', [])) }};
            const proposalProtection = {{ Js::from(config('proposals.protection', [])) }};
            const state = {{ Js::from($builderState) }};
            const csrfToken = @json(csrf_token());
            const aiUrl = @json(route('admin.proposals.ai.improve'));
            const selectedTemplateInput = form.querySelector('[data-field="proposal_template_id"]');
            const livePreview = form.querySelector('[data-live-preview]');
            const sectionList = form.querySelector('[data-section-list]');
            const sectionLibrary = form.querySelector('[data-section-library]');
            const autosaveStatus = form.querySelector('[data-autosave-status]');
            const selectedSectionLabel = form.querySelector('[data-selected-section-label]');
            const storageKey = `proposal-builder:${form.dataset.builderId}`;
            const previewStage = form.querySelector('.proposal-preview-stage');
            const pageCount = form.querySelector('[data-page-count]');
            const darkThemes = ['green', 'dark'];
            let previewZoom = 'fit';

            // CSS zoom scales layout too, so the canvas scrolls by the real page height.
            const applyZoom = () => {
                const stageWidth = previewStage.clientWidth - 48;
                const scale = previewZoom === 'fit'
                    ? Math.min(1, Math.max(0.35, stageWidth / 820))
                    : Number(previewZoom) / 100;
                livePreview.style.zoom = String(scale);
            };

            const isDarkColor = (hex) => {
                const value = String(hex || '').replace('#', '');
                if (!/^[0-9a-f]{6}$/i.test(value)) {
                    return false;
                }
                const [r, g, b] = [0, 2, 4].map((offset) => parseInt(value.slice(offset, offset + 2), 16) / 255);
                return (0.2126 * r) + (0.7152 * g) + (0.0722 * b) < 0.5;
            };

            const markSelectedPage = () => {
                livePreview.querySelectorAll('[data-preview-section]').forEach((page) => {
                    page.classList.toggle('is-selected', page.dataset.previewSection === selectedSectionId);
                });
            };

            const scrollToSelectedPage = () => {
                const page = livePreview.querySelector(`[data-preview-section="${CSS.escape(selectedSectionId || '')}"]`);
                if (!page) {
                    return;
                }
                const top = page.getBoundingClientRect().top - previewStage.getBoundingClientRect().top + previewStage.scrollTop - 16;
                previewStage.scrollTo({ top, behavior: 'smooth' });
            };
            let selectedSectionId = null;
            let dragSectionId = null;
            let autosaveTimer = null;
            let isDirty = false;
            let isSubmitting = false;
            const icons = {
                up: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 15 6-6 6 6"/></svg>',
                down: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>',
                hide: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>',
                show: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A17 17 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/></svg>',
                copy: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/></svg>',
                remove: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>',
            };

            const uid = () => `section-${Date.now()}-${Math.random().toString(16).slice(2)}`;
            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            })[char]);
            const money = (value) => `${state.proposal.currency || 'USD'} ${Number(value || 0).toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            })}`;

            state.sections = (state.sections || []).map((section) => ({
                id: section.id || uid(),
                type: section.type || 'custom',
                title: section.title || 'Proposal Section',
                eyebrow: section.eyebrow || '',
                body: section.body || '',
                payload: section.payload || {},
                layout_style: section.layout_style || 'editorial',
                is_visible: section.is_visible !== false,
            }));
            state.pricing = state.pricing || [];
            state.timeline = state.timeline || [];
            state.team = state.team || [];
            state.asset_urls = state.asset_urls || {};
            selectedSectionId = state.sections[0]?.id || null;

            defaults.forEach((section) => {
                const option = document.createElement('option');
                option.value = section.type;
                option.textContent = section.title;
                sectionLibrary.append(option);
            });

            const selectedSection = () => state.sections.find((section) => section.id === selectedSectionId) || state.sections[0];

            const collectSectionPayloads = () => {
                form.querySelector('[data-payload="sections"]').value = JSON.stringify(state.sections.map((section, index) => ({
                    type: section.type,
                    title: section.title,
                    eyebrow: section.eyebrow,
                    body: section.body,
                    payload: section.payload || {},
                    layout_style: section.layout_style || 'editorial',
                    is_visible: section.is_visible !== false,
                    sort_order: index,
                })));
                form.querySelector('[data-payload="pricing"]').value = JSON.stringify(state.pricing);
                form.querySelector('[data-payload="timeline"]').value = JSON.stringify(state.timeline);
                form.querySelector('[data-payload="team"]').value = JSON.stringify(state.team);
            };

            const scheduleAutosave = () => {
                window.clearTimeout(autosaveTimer);
                isDirty = true;
                autosaveStatus.textContent = 'Editing';
                autosaveTimer = window.setTimeout(() => {
                    collectSectionPayloads();
                    localStorage.setItem(storageKey, JSON.stringify({
                        proposal: state.proposal,
                        settings: state.settings,
                        sections: state.sections,
                        pricing: state.pricing,
                        timeline: state.timeline,
                        team: state.team,
                        saved_at: new Date().toISOString(),
                    }));
                    autosaveStatus.textContent = 'Autosaved locally';
                }, 500);
            };

            const lineTotal = (item) => {
                const base = Number(item.quantity || 0) * Number(item.unit_price || 0);
                const discount = Math.min(Number(item.discount || 0), base);
                return base - discount + (base - discount) * (Number(item.tax_rate || 0) / 100);
            };

            const renderPricingSummary = () => {
                const summary = form.querySelector('[data-pricing-summary]');
                const total = pricingTotals();
                summary.innerHTML = `
                    <dt>Subtotal</dt><dd>${escapeHtml(money(total.subtotal))}</dd>
                    <dt>Discount</dt><dd>${escapeHtml(money(total.discount))}</dd>
                    <dt>Tax / VAT</dt><dd>${escapeHtml(money(total.tax))}</dd>
                    <dt class="is-grand">Grand total</dt><dd class="is-grand">${escapeHtml(money(total.grand))}</dd>
                `;
                form.querySelectorAll('[data-line-total]').forEach((cell) => {
                    const item = state.pricing[Number(cell.dataset.lineTotal)];
                    if (item) cell.textContent = money(lineTotal(item));
                });
            };

            const syncFormState = () => {
                form.querySelectorAll('[data-field]').forEach((field) => {
                    if (field.name === 'proposal_template_id') {
                        return;
                    }
                    state.proposal[field.dataset.field] = field.value;
                });

                form.querySelectorAll('[data-setting]').forEach((field) => {
                    state.settings[field.dataset.setting] = field.type === 'checkbox' ? field.checked : field.value;
                });
            };

            const applyTemplate = (templateId, shouldApplyPalette = true) => {
                const template = templates.find((item) => Number(item.id) === Number(templateId));

                if (!template) {
                    return;
                }

                selectedTemplateInput.value = template.id;
                state.proposal.proposal_template_id = template.id;
                state.theme_key = template.theme_key;

                if (shouldApplyPalette) {
                    const palette = template.palette || {};
                    const templateSettings = template.settings || {};
                    const settingMap = {
                        primary_color: palette.primary || '#111111',
                        secondary_color: palette.secondary || '#f3f4f0',
                        accent_color: palette.accent || '#e8b51f',
                        font_family: templateSettings.font_family || state.settings.font_family,
                        header_style: templateSettings.header_style || state.settings.header_style,
                        footer_style: templateSettings.footer_style || state.settings.footer_style,
                    };

                    Object.entries(settingMap).forEach(([key, value]) => {
                        state.settings[key] = value;
                        const field = form.querySelector(`[data-setting="${key}"]`);
                        if (field) {
                            field.value = value;
                        }
                    });
                }

                document.querySelectorAll('[data-template-card]').forEach((card) => {
                    const active = Number(card.dataset.templateId) === Number(template.id);
                    card.classList.toggle('is-active', active);
                    card.querySelector('input').checked = active;
                });
            };

            const renderSectionList = () => {
                sectionList.innerHTML = '';

                state.sections.forEach((section, index) => {
                    const item = document.createElement('div');
                    item.className = `proposal-section-item ${section.id === selectedSectionId ? 'is-active' : ''} ${section.is_visible === false ? 'is-hidden' : ''}`;
                    item.draggable = true;
                    item.dataset.sectionId = section.id;
                    item.innerHTML = `
                        <span class="proposal-section-index">${String(index + 1).padStart(2, '0')}</span>
                        <button type="button" style="all:unset;min-width:0;cursor:pointer;" data-select-section="${section.id}">
                            <strong>${escapeHtml(section.title)}</strong>
                            <span>${escapeHtml(section.type.replaceAll('_', ' '))}</span>
                        </button>
                        <span class="proposal-icon-row">
                            <button type="button" class="proposal-icon-button" title="Move up" aria-label="Move ${escapeHtml(section.title)} up" data-move-section="${section.id}" data-direction="-1" ${index === 0 ? 'disabled' : ''}>${icons.up}</button>
                            <button type="button" class="proposal-icon-button" title="Move down" aria-label="Move ${escapeHtml(section.title)} down" data-move-section="${section.id}" data-direction="1" ${index === state.sections.length - 1 ? 'disabled' : ''}>${icons.down}</button>
                            <button type="button" class="proposal-icon-button" title="${section.is_visible === false ? 'Show in export' : 'Hide from export'}" aria-label="${section.is_visible === false ? 'Show' : 'Hide'} ${escapeHtml(section.title)}" data-toggle-section="${section.id}">${section.is_visible === false ? icons.show : icons.hide}</button>
                            <button type="button" class="proposal-icon-button" title="Duplicate" aria-label="Duplicate ${escapeHtml(section.title)}" data-duplicate-section="${section.id}">${icons.copy}</button>
                            <button type="button" class="proposal-icon-button" title="Remove" aria-label="Remove ${escapeHtml(section.title)}" data-remove-section="${section.id}" ${state.sections.length < 2 ? 'disabled' : ''}>${icons.remove}</button>
                        </span>
                    `;
                    sectionList.append(item);
                });
            };

            const renderSelectedSectionControls = () => {
                const section = selectedSection();

                if (!section) {
                    return;
                }

                selectedSectionLabel.textContent = section.title;
                form.querySelectorAll('[data-section-field]').forEach((field) => {
                    field.value = section[field.dataset.sectionField] ?? '';
                });
            };

            const renderPricingRows = () => {
                const wrap = form.querySelector('[data-pricing-rows]');
                wrap.innerHTML = '';

                state.pricing.forEach((item, index) => {
                    const row = document.createElement('div');
                    row.className = 'proposal-price-row';
                    row.innerHTML = `
                        <div class="proposal-price-row__head">
                            <label>Package<input value="${escapeHtml(item.package || 'Custom')}" data-pricing-field="package" data-index="${index}" maxlength="40"></label>
                            <label>Service<input value="${escapeHtml(item.service_name)}" placeholder="Service name" data-pricing-field="service_name" data-index="${index}"></label>
                            <button type="button" class="proposal-icon-button" style="align-self:end;" title="Remove item" aria-label="Remove ${escapeHtml(item.service_name || 'pricing item')}" data-remove-pricing="${index}">${icons.remove}</button>
                        </div>
                        <label>Description<textarea placeholder="What the client receives" data-pricing-field="description" data-index="${index}">${escapeHtml(item.description)}</textarea></label>
                        <div class="proposal-price-row__numbers">
                            <label>Qty<input type="number" min="0" step="0.01" value="${escapeHtml(item.quantity)}" data-pricing-field="quantity" data-index="${index}"></label>
                            <label>Unit price<input type="number" min="0" step="0.01" value="${escapeHtml(item.unit_price)}" data-pricing-field="unit_price" data-index="${index}"></label>
                            <label>Discount<input type="number" min="0" step="0.01" value="${escapeHtml(item.discount || 0)}" data-pricing-field="discount" data-index="${index}"></label>
                            <label>VAT %<input type="number" min="0" step="0.01" value="${escapeHtml(item.tax_rate ?? 7.5)}" data-pricing-field="tax_rate" data-index="${index}"></label>
                            <div class="proposal-price-row__total"><span>Line total</span><strong data-line-total="${index}">${escapeHtml(money(lineTotal(item)))}</strong></div>
                        </div>
                    `;
                    wrap.append(row);
                });
                renderPricingSummary();
            };

            const renderTimelineRows = () => {
                const wrap = form.querySelector('[data-timeline-rows]');
                wrap.innerHTML = '';

                state.timeline.forEach((item, index) => {
                    const row = document.createElement('div');
                    row.className = 'proposal-data-row proposal-timeline-row';
                    row.innerHTML = `
                        <input value="${escapeHtml(item.phase_title)}" placeholder="Phase" aria-label="Phase title" data-timeline-field="phase_title" data-index="${index}">
                        <textarea placeholder="Description" aria-label="Phase description" data-timeline-field="description" data-index="${index}">${escapeHtml(item.description)}</textarea>
                        <input value="${escapeHtml(item.duration || '')}" placeholder="Duration" aria-label="Duration" data-timeline-field="duration" data-index="${index}">
                        <input type="date" value="${escapeHtml(item.start_date || '')}" title="Start date" aria-label="Start date" data-timeline-field="start_date" data-index="${index}">
                        <input type="date" value="${escapeHtml(item.end_date || '')}" title="End date" aria-label="End date" data-timeline-field="end_date" data-index="${index}">
                        <input value="${escapeHtml(item.status || 'Planned')}" placeholder="Status" aria-label="Phase status" data-timeline-field="status" data-index="${index}">
                        <button type="button" class="proposal-icon-button" title="Remove milestone" aria-label="Remove ${escapeHtml(item.phase_title || 'milestone')}" data-remove-timeline="${index}">${icons.remove}</button>
                    `;
                    wrap.append(row);
                });
            };

            const renderTeamRows = () => {
                const wrap = form.querySelector('[data-team-rows]');
                wrap.innerHTML = '';

                state.team.forEach((item, index) => {
                    const row = document.createElement('div');
                    row.className = 'proposal-data-row proposal-team-row';
                    row.innerHTML = `
                        <input value="${escapeHtml(item.name)}" placeholder="Name" aria-label="Team member name" data-team-field="name" data-index="${index}">
                        <input value="${escapeHtml(item.role || '')}" placeholder="Role" aria-label="Role" data-team-field="role" data-index="${index}">
                        <textarea placeholder="Bio" aria-label="Short bio" data-team-field="bio" data-index="${index}">${escapeHtml(item.bio || '')}</textarea>
                        <input type="email" value="${escapeHtml(item.email || '')}" placeholder="Email" aria-label="Email" data-team-field="email" data-index="${index}">
                        <button type="button" class="proposal-icon-button" title="Remove team member" aria-label="Remove ${escapeHtml(item.name || 'team member')}" data-remove-team="${index}">${icons.remove}</button>
                    `;
                    wrap.append(row);
                });
            };

            const pricingTotals = () => state.pricing.reduce((totals, item) => {
                const base = Number(item.quantity || 0) * Number(item.unit_price || 0);
                const discount = Math.min(Number(item.discount || 0), base);
                const tax = (base - discount) * (Number(item.tax_rate || 0) / 100);
                totals.subtotal += base;
                totals.discount += discount;
                totals.tax += tax;
                totals.grand += base - discount + tax;
                return totals;
            }, { subtotal: 0, discount: 0, tax: 0, grand: 0 });

            const renderPreview = () => {
                syncFormState();
                livePreview.style.setProperty('--proposal-primary', state.settings.primary_color);
                livePreview.style.setProperty('--proposal-secondary', state.settings.secondary_color);
                livePreview.style.setProperty('--proposal-accent', state.settings.accent_color);
                livePreview.style.setProperty('--proposal-font', state.settings.font_family);

                // Match the PDF: dark themes keep a primary cover, light themes use the accent.
                const activeTemplate = templates.find((template) => Number(template.id) === Number(selectedTemplateInput.value));
                const darkCover = darkThemes.includes(activeTemplate?.theme_key);
                livePreview.style.setProperty('--proposal-cover-bg', darkCover ? state.settings.primary_color : state.settings.accent_color);
                livePreview.style.setProperty('--proposal-cover-ink', darkCover ? '#ffffff' : '#111111');
                livePreview.style.setProperty('--proposal-cover-year', darkCover ? state.settings.accent_color : '#111111');
                livePreview.style.setProperty('--proposal-cover-highlight', darkCover ? state.settings.accent_color : '#ffffff');
                livePreview.style.setProperty('--proposal-cover-muted', darkCover ? 'rgba(255, 255, 255, 0.66)' : 'rgba(0, 0, 0, 0.55)');
                // Cards, tables and asides sit under dark text, so a dark secondary colour gets a light tint.
                livePreview.style.setProperty('--proposal-surface', isDarkColor(state.settings.secondary_color) ? '#eef3e8' : state.settings.secondary_color);

                const visible = [
                    ...state.sections.filter((section) => section.is_visible !== false),
                    {
                        ...proposalProtection,
                        id: 'mandatory-proposal-protection',
                        is_visible: true,
                    },
                ];
                const total = pricingTotals();
                const companyRcNumber = @json(config('luxury-quotes.brand.rc_number', '3646478'));
                const contact = [state.proposal.contact_email, state.proposal.phone_number, state.proposal.website, `RC No. ${companyRcNumber}`].filter(Boolean).join(' / ');
                const coverImage = state.asset_urls.cover_image ? `<img src="${escapeHtml(state.asset_urls.cover_image)}" alt="">` : '';

                livePreview.innerHTML = visible.map((section, index) => {
                    if (section.type === 'cover') {
                        return `
                            <section class="live-page live-cover" data-preview-section="${section.id}">
                                <div class="live-cover-main">
                                    <span class="live-cover-year">${escapeHtml((state.proposal.proposal_date || new Date().toISOString()).slice(0, 4))}</span>
                                    <h1><span>${escapeHtml((state.proposal.title || 'Business Proposal').split(' ').slice(0, -1).join(' ') || 'Business')}</span>${escapeHtml((state.proposal.title || 'Proposal').split(' ').slice(-1)[0])}</h1>
                                    <div class="live-meta">
                                        <div class="live-meta-item">
                                            <span>Prepared for</span>
                                            <strong>${escapeHtml(state.proposal.client_company || state.proposal.client_name || 'Client')}</strong>
                                            <small>${escapeHtml(state.proposal.client_name || '')}</small>
                                        </div>
                                        <div class="live-meta-item">
                                            <span>Prepared by</span>
                                            <strong>${escapeHtml(state.proposal.prepared_by || state.proposal.company_name)}</strong>
                                            <small>${escapeHtml(state.proposal.company_name || '')} / RC No. ${escapeHtml(companyRcNumber)}</small>
                                        </div>
                                        <div class="live-meta-item">
                                            <span>Reference</span>
                                            <strong>${escapeHtml(state.proposal.reference_number || '')}</strong>
                                            <small>${escapeHtml(state.proposal.proposal_date || '')}</small>
                                        </div>
                                    </div>
                                    <div class="live-footer">${escapeHtml(contact)}<span>${escapeHtml(state.proposal.company_name)}</span></div>
                                </div>
                                <div class="live-cover-side"><div class="live-cover-image">${coverImage}</div></div>
                            </section>
                        `;
                    }

                    if (section.type === 'table_of_contents') {
                        return `
                            <section class="live-page" data-preview-section="${section.id}">
                                <span class="live-page-kicker">${escapeHtml(state.proposal.company_name)} / ${String(index + 1).padStart(2, '0')}</span>
                                <span class="live-eyebrow" contenteditable data-edit-section="${section.id}" data-edit-field="eyebrow">${escapeHtml(section.eyebrow)}</span>
                                <h2 class="live-title" contenteditable data-edit-section="${section.id}" data-edit-field="title">${escapeHtml(section.title)}</h2>
                                <ol class="live-toc">
                                    ${visible.map((toc, tocIndex) => `<li><span class="live-toc-number">${String(tocIndex + 1).padStart(2, '0')}</span><strong>${escapeHtml(toc.title)}</strong></li>`).join('')}
                                </ol>
                                <footer class="live-footer">${escapeHtml(contact)}<span>${escapeHtml(state.proposal.company_name)}</span></footer>
                            </section>
                        `;
                    }

                    if (section.type === 'pricing') {
                        return `
                            <section class="live-page" data-preview-section="${section.id}">
                                <span class="live-page-kicker">${escapeHtml(state.proposal.company_name)} / ${String(index + 1).padStart(2, '0')}</span>
                                <span class="live-eyebrow" contenteditable data-edit-section="${section.id}" data-edit-field="eyebrow">${escapeHtml(section.eyebrow)}</span>
                                <h2 class="live-title" contenteditable data-edit-section="${section.id}" data-edit-field="title">${escapeHtml(section.title)}</h2>
                                <p class="live-body" contenteditable data-edit-section="${section.id}" data-edit-field="body">${escapeHtml(section.body)}</p>
                                <table class="live-table">
                                    <thead><tr><th class="live-col-package">Package</th><th class="live-col-service">Service</th><th class="live-col-qty">Qty</th><th class="live-col-total amount">Total</th></tr></thead>
                                    <tbody>${state.pricing.map((item) => {
                                        const base = Number(item.quantity || 0) * Number(item.unit_price || 0);
                                        const discount = Math.min(Number(item.discount || 0), base);
                                        const tax = (base - discount) * (Number(item.tax_rate || 0) / 100);
                                        return `<tr><td class="live-col-package">${escapeHtml(item.package || 'Custom')}</td><td class="live-col-service live-service-cell"><strong>${escapeHtml(item.service_name)}</strong><span class="live-service-description">${escapeHtml(item.description || '')}</span></td><td class="live-col-qty">${escapeHtml(item.quantity || 1)}</td><td class="live-col-total amount">${money(base - discount + tax).replace(' ', '&nbsp;')}</td></tr>`;
                                    }).join('')}</tbody>
                                </table>
                                <table class="live-table" style="max-width:360px;margin-left:auto;"><tbody>
                                    <tr><td>Subtotal</td><td class="amount">${money(total.subtotal)}</td></tr>
                                    <tr><td>Discount</td><td class="amount">${money(total.discount)}</td></tr>
                                    <tr><td>Tax / VAT</td><td class="amount">${money(total.tax)}</td></tr>
                                    <tr><td><strong>Grand Total</strong></td><td class="amount">${money(total.grand)}</td></tr>
                                </tbody></table>
                                <footer class="live-footer">${escapeHtml(contact)}<span>${escapeHtml(state.proposal.company_name)}</span></footer>
                            </section>
                        `;
                    }

                    if (section.type === 'timeline' || section.type === 'work_process') {
                        return `
                            <section class="live-page" data-preview-section="${section.id}">
                                <span class="live-page-kicker">${escapeHtml(state.proposal.company_name)} / ${String(index + 1).padStart(2, '0')}</span>
                                <span class="live-eyebrow" contenteditable data-edit-section="${section.id}" data-edit-field="eyebrow">${escapeHtml(section.eyebrow)}</span>
                                <h2 class="live-title" contenteditable data-edit-section="${section.id}" data-edit-field="title">${escapeHtml(section.title)}</h2>
                                <p class="live-body" contenteditable data-edit-section="${section.id}" data-edit-field="body">${escapeHtml(section.body)}</p>
                                <div class="live-timeline">
                                    ${state.timeline.map((item, timelineIndex) => `<article class="live-timeline-item"><b>${timelineIndex + 1}</b><h3>${escapeHtml(item.phase_title)}</h3><p>${escapeHtml(item.description)}</p><small>${escapeHtml(item.duration || '')} / ${escapeHtml(item.status || 'Planned')}</small></article>`).join('')}
                                </div>
                                <footer class="live-footer">${escapeHtml(contact)}<span>${escapeHtml(state.proposal.company_name)}</span></footer>
                            </section>
                        `;
                    }

                    if (section.type === 'team') {
                        return `
                            <section class="live-page" data-preview-section="${section.id}">
                                <span class="live-page-kicker">${escapeHtml(state.proposal.company_name)} / ${String(index + 1).padStart(2, '0')}</span>
                                <span class="live-eyebrow" contenteditable data-edit-section="${section.id}" data-edit-field="eyebrow">${escapeHtml(section.eyebrow)}</span>
                                <h2 class="live-title" contenteditable data-edit-section="${section.id}" data-edit-field="title">${escapeHtml(section.title)}</h2>
                                <p class="live-body" contenteditable data-edit-section="${section.id}" data-edit-field="body">${escapeHtml(section.body)}</p>
                                <div class="live-team-grid">
                                    ${state.team.slice(0, 3).map((item) => `<article class="live-card"><span class="live-card-avatar">${escapeHtml((item.name || 'T').slice(0, 1).toUpperCase())}</span><h3>${escapeHtml(item.name)}</h3><strong>${escapeHtml(item.role || '')}</strong><p>${escapeHtml(item.bio || '')}</p></article>`).join('')}
                                </div>
                                <footer class="live-footer">${escapeHtml(contact)}<span>${escapeHtml(state.proposal.company_name)}</span></footer>
                            </section>
                        `;
                    }

                    if (section.type === 'proposal_protection') {
                        const clauses = section.payload?.clauses || [];

                        return `
                            <section class="live-page" data-preview-section="${section.id}">
                                <span class="live-page-kicker">${escapeHtml(state.proposal.company_name)} / ${String(index + 1).padStart(2, '0')}</span>
                                <span class="live-eyebrow">${escapeHtml(section.eyebrow)}</span>
                                <h2 class="live-title">${escapeHtml(section.title)}</h2>
                                <p class="live-body">${escapeHtml(section.body)}</p>
                                <div class="live-protection-grid">
                                    ${clauses.map((clause, clauseIndex) => `
                                        <article class="live-protection-clause">
                                            <span>${String(clauseIndex + 1).padStart(2, '0')}</span>
                                            <div>
                                                <h3>${escapeHtml(clause.title)}</h3>
                                                <p>${escapeHtml(clause.body)}</p>
                                            </div>
                                        </article>
                                    `).join('')}
                                </div>
                                <p class="live-protection-note">${escapeHtml(section.payload?.legal_note || '')}</p>
                                <footer class="live-footer">Confidential / evaluation only<span>${escapeHtml(state.proposal.company_name)}</span></footer>
                            </section>
                        `;
                    }

                    return `
                        <section class="live-page" data-preview-section="${section.id}">
                            <span class="live-page-kicker">${escapeHtml(state.proposal.company_name)} / ${String(index + 1).padStart(2, '0')}</span>
                            <div class="live-section-grid">
                                <main>
                                    <span class="live-eyebrow" contenteditable data-edit-section="${section.id}" data-edit-field="eyebrow">${escapeHtml(section.eyebrow)}</span>
                                    <h2 class="live-title" contenteditable data-edit-section="${section.id}" data-edit-field="title">${escapeHtml(section.title)}</h2>
                                    <p class="live-body" contenteditable data-edit-section="${section.id}" data-edit-field="body">${escapeHtml(section.body)}</p>
                                </main>
                                <aside class="live-aside"><strong>${String(index + 1).padStart(2, '0')}</strong><p>${escapeHtml(state.proposal.client_company || state.proposal.client_name || 'Client-ready proposal')}</p></aside>
                            </div>
                            <div class="live-stat-grid">
                                <div class="live-stat"><span>Focus</span><strong>01</strong><p>Clear direction.</p></div>
                                <div class="live-stat"><span>Value</span><strong>02</strong><p>Business impact.</p></div>
                                <div class="live-stat"><span>Delivery</span><strong>03</strong><p>Confident handoff.</p></div>
                            </div>
                            <footer class="live-footer">${escapeHtml(contact)}<span>${escapeHtml(state.proposal.company_name)}</span></footer>
                        </section>
                    `;
                }).join('');

                markSelectedPage();
                if (pageCount) {
                    pageCount.textContent = `${visible.length} ${visible.length === 1 ? 'page' : 'pages'}`;
                }
            };

            const renderAll = () => {
                syncFormState();
                renderSectionList();
                renderSelectedSectionControls();
                renderPricingRows();
                renderTimelineRows();
                renderTeamRows();
                renderPreview();
                collectSectionPayloads();
                scheduleAutosave();
            };

            document.querySelectorAll('[data-template-card]').forEach((card) => {
                card.addEventListener('click', () => {
                    applyTemplate(card.dataset.templateId, true);
                    renderAll();
                });
            });

            sectionList.addEventListener('dragstart', (event) => {
                dragSectionId = event.target.closest('[data-section-id]')?.dataset.sectionId;
            });

            sectionList.addEventListener('dragover', (event) => {
                event.preventDefault();
            });

            sectionList.addEventListener('drop', (event) => {
                event.preventDefault();
                const targetId = event.target.closest('[data-section-id]')?.dataset.sectionId;

                if (!dragSectionId || !targetId || dragSectionId === targetId) {
                    return;
                }

                const from = state.sections.findIndex((section) => section.id === dragSectionId);
                const to = state.sections.findIndex((section) => section.id === targetId);
                const [section] = state.sections.splice(from, 1);
                state.sections.splice(to, 0, section);
                renderAll();
            });

            sectionList.addEventListener('click', (event) => {
                const select = event.target.closest('[data-select-section]');
                const toggle = event.target.closest('[data-toggle-section]');
                const duplicate = event.target.closest('[data-duplicate-section]');
                const remove = event.target.closest('[data-remove-section]');
                const move = event.target.closest('[data-move-section]');

                if (!select && !toggle && !duplicate && !remove && !move) {
                    return;
                }

                if (move) {
                    const from = state.sections.findIndex((section) => section.id === move.dataset.moveSection);
                    const to = from + Number(move.dataset.direction);
                    if (from > -1 && to >= 0 && to < state.sections.length) {
                        const [section] = state.sections.splice(from, 1);
                        state.sections.splice(to, 0, section);
                        selectedSectionId = section.id;
                        renderAll();
                        sectionList.querySelector(`[data-move-section="${section.id}"][data-direction="${move.dataset.direction}"]:not(:disabled)`)?.focus();
                    }
                    return;
                }

                if (remove && !window.confirm('Remove this section from the proposal?')) {
                    return;
                }

                if (select) {
                    selectedSectionId = select.dataset.selectSection;
                }

                if (toggle) {
                    const section = state.sections.find((item) => item.id === toggle.dataset.toggleSection);
                    section.is_visible = section.is_visible === false;
                    selectedSectionId = section.id;
                }

                if (duplicate) {
                    const section = state.sections.find((item) => item.id === duplicate.dataset.duplicateSection);
                    const copy = { ...section, id: uid(), title: `${section.title} Copy` };
                    state.sections.splice(state.sections.indexOf(section) + 1, 0, copy);
                    selectedSectionId = copy.id;
                }

                if (remove && state.sections.length > 1) {
                    state.sections = state.sections.filter((item) => item.id !== remove.dataset.removeSection);
                    selectedSectionId = state.sections[0].id;
                }

                renderAll();
                if (select || duplicate) {
                    scrollToSelectedPage();
                }
            });

            form.querySelector('[data-add-section]').addEventListener('click', () => {
                const base = defaults.find((section) => section.type === sectionLibrary.value) || defaults[0];
                const section = { ...base, id: uid(), is_visible: true, layout_style: 'editorial', payload: {} };
                state.sections.push(section);
                selectedSectionId = section.id;
                renderAll();
                scrollToSelectedPage();
            });

            form.querySelectorAll('[data-field], [data-setting]').forEach((field) => {
                field.addEventListener('input', renderAll);
                field.addEventListener('change', renderAll);
            });

            form.querySelectorAll('[data-section-field]').forEach((field) => {
                field.addEventListener('input', () => {
                    const section = selectedSection();
                    section[field.dataset.sectionField] = field.value;
                    renderAll();
                });
            });

            livePreview.addEventListener('input', (event) => {
                const editable = event.target.closest('[data-edit-section]');
                if (!editable) {
                    return;
                }

                const section = state.sections.find((item) => item.id === editable.dataset.editSection);
                section[editable.dataset.editField] = editable.textContent.trim();
                selectedSectionId = section.id;
                renderSectionList();
                renderSelectedSectionControls();
                collectSectionPayloads();
                scheduleAutosave();
            });

            livePreview.addEventListener('click', (event) => {
                const page = event.target.closest('[data-preview-section]');
                if (!page || page.dataset.previewSection === selectedSectionId
                    || !state.sections.some((section) => section.id === page.dataset.previewSection)) {
                    return;
                }

                selectedSectionId = page.dataset.previewSection;
                renderSectionList();
                renderSelectedSectionControls();
                markSelectedPage();
                sectionList.querySelector('.proposal-section-item.is-active')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            });

            livePreview.addEventListener('focusin', (event) => {
                const editable = event.target.closest('[data-edit-section]');
                if (editable) {
                    selectedSectionId = editable.dataset.editSection;
                    renderSectionList();
                    renderSelectedSectionControls();
                    markSelectedPage();
                }
            });

            form.addEventListener('input', (event) => {
                const pricingField = event.target.closest('[data-pricing-field]');
                const timelineField = event.target.closest('[data-timeline-field]');
                const teamField = event.target.closest('[data-team-field]');

                if (pricingField) {
                    state.pricing[Number(pricingField.dataset.index)][pricingField.dataset.pricingField] = pricingField.value;
                    renderPricingSummary();
                    renderPreview();
                    collectSectionPayloads();
                    scheduleAutosave();
                }

                if (timelineField) {
                    state.timeline[Number(timelineField.dataset.index)][timelineField.dataset.timelineField] = timelineField.value;
                    renderPreview();
                    collectSectionPayloads();
                    scheduleAutosave();
                }

                if (teamField) {
                    state.team[Number(teamField.dataset.index)][teamField.dataset.teamField] = teamField.value;
                    renderPreview();
                    collectSectionPayloads();
                    scheduleAutosave();
                }
            });

            form.addEventListener('click', (event) => {
                const removePricing = event.target.closest('[data-remove-pricing]');
                const removeTimeline = event.target.closest('[data-remove-timeline]');
                const removeTeam = event.target.closest('[data-remove-team]');

                if (removePricing) {
                    state.pricing.splice(Number(removePricing.dataset.removePricing), 1);
                    renderAll();
                }

                if (removeTimeline) {
                    state.timeline.splice(Number(removeTimeline.dataset.removeTimeline), 1);
                    renderAll();
                }

                if (removeTeam) {
                    state.team.splice(Number(removeTeam.dataset.removeTeam), 1);
                    renderAll();
                }
            });

            form.querySelector('[data-add-pricing]').addEventListener('click', () => {
                state.pricing.push({ package: 'Custom', service_name: 'New service', description: '', quantity: 1, unit_price: 0, discount: 0, tax_rate: 7.5 });
                renderAll();
            });

            form.querySelector('[data-add-timeline]').addEventListener('click', () => {
                state.timeline.push({ phase_title: 'New phase', description: '', duration: '', start_date: '', end_date: '', deliverables: '', status: 'Planned' });
                renderAll();
            });

            form.querySelector('[data-add-team]').addEventListener('click', () => {
                state.team.push({ name: 'Team Member', role: 'Project Role', bio: '', email: '', social_link: '' });
                renderAll();
            });

            form.querySelectorAll('[data-asset]').forEach((input) => {
                input.addEventListener('change', () => {
                    const file = input.files?.[0];
                    if (!file) {
                        return;
                    }

                    const reader = new FileReader();
                    reader.addEventListener('load', () => {
                        state.asset_urls[input.dataset.asset] = reader.result;
                        renderPreview();
                    });
                    reader.readAsDataURL(file);
                });
            });

            form.querySelectorAll('[data-preview-zoom]').forEach((button) => {
                button.addEventListener('click', () => {
                    previewZoom = button.dataset.previewZoom;
                    form.querySelectorAll('[data-preview-zoom]').forEach((other) => {
                        other.setAttribute('aria-pressed', String(other === button));
                    });
                    applyZoom();
                });
            });
            new ResizeObserver(applyZoom).observe(previewStage);

            const runAi = async (mode) => {
                const section = selectedSection();
                if (!section) {
                    return;
                }

                if (mode === 'generate' && section.body.trim() !== ''
                    && !window.confirm(`Replace the current "${section.title}" text with a generated draft?`)) {
                    return;
                }

                autosaveStatus.textContent = 'Writing';

                let response;
                try {
                    response = await fetch(aiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        mode,
                        type: section.type,
                        title: section.title,
                        body: section.body,
                        proposal_title: state.proposal.title,
                        client_company: state.proposal.client_company,
                        company_name: state.proposal.company_name,
                    }),
                    });
                } catch (error) {
                    response = null;
                }

                if (!response?.ok) {
                    autosaveStatus.textContent = 'Writing assistant unavailable. Try again.';
                    return;
                }

                const data = await response.json();
                section.body = data.content || section.body;
                renderAll();
                autosaveStatus.textContent = mode === 'generate' ? 'Draft generated' : 'Section polished';
            };

            form.querySelector('[data-ai-generate]').addEventListener('click', () => runAi('generate'));
            form.querySelector('[data-ai-improve]').addEventListener('click', () => runAi('improve'));

            form.addEventListener('submit', () => {
                syncFormState();
                collectSectionPayloads();
                isSubmitting = true;
                window.clearTimeout(autosaveTimer);
                localStorage.removeItem(storageKey);
            });

            document.addEventListener('keydown', (event) => {
                if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 's') {
                    event.preventDefault();
                    form.requestSubmit();
                }
            });

            window.addEventListener('beforeunload', (event) => {
                if (isDirty && !isSubmitting) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            // Offer the local autosave back when it is newer than the stored proposal.
            const offerRestore = () => {
                const banner = form.querySelector('[data-restore-banner]');
                let saved = null;
                try {
                    saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
                } catch (error) {
                    localStorage.removeItem(storageKey);
                }

                // A failed save already reopened with the submitted content.
                if (!saved?.saved_at || form.dataset.hasErrors === '1') {
                    localStorage.removeItem(storageKey);
                    return;
                }

                const savedAt = new Date(saved.saved_at);
                const storedAt = form.dataset.savedAt ? new Date(form.dataset.savedAt) : null;
                if (storedAt && savedAt <= storedAt) {
                    localStorage.removeItem(storageKey);
                    return;
                }

                form.querySelector('[data-restore-message]').textContent =
                    `Unsaved changes from ${savedAt.toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })} were found on this device.`;
                banner.hidden = false;

                form.querySelector('[data-restore-apply]').addEventListener('click', () => {
                    Object.assign(state.proposal, saved.proposal || {});
                    Object.assign(state.settings, saved.settings || {});
                    ['sections', 'pricing', 'timeline', 'team'].forEach((key) => {
                        if (Array.isArray(saved[key])) state[key] = saved[key];
                    });
                    state.sections = state.sections.map((section) => ({ ...section, id: section.id || uid() }));
                    selectedSectionId = state.sections[0]?.id || null;

                    form.querySelectorAll('[data-field]').forEach((field) => {
                        if (field.name !== 'proposal_template_id' && state.proposal[field.dataset.field] !== undefined) {
                            field.value = state.proposal[field.dataset.field] ?? '';
                        }
                    });
                    form.querySelectorAll('[data-setting]').forEach((field) => {
                        const value = state.settings[field.dataset.setting];
                        if (field.type === 'checkbox') field.checked = Boolean(value);
                        else if (value !== undefined) field.value = value ?? '';
                    });
                    applyTemplate(state.proposal.proposal_template_id, false);
                    banner.hidden = true;
                    renderAll();
                    autosaveStatus.textContent = 'Restored. Save to keep these changes.';
                }, { once: true });

                form.querySelector('[data-restore-discard]').addEventListener('click', () => {
                    localStorage.removeItem(storageKey);
                    banner.hidden = true;
                }, { once: true });
            };

            applyTemplate(state.proposal.proposal_template_id, false);
            offerRestore();
            renderAll();
            // The first render only draws the page; it is not an edit to autosave.
            window.clearTimeout(autosaveTimer);
            isDirty = false;
            autosaveStatus.textContent = 'Ready';
        })();
    </script>
@endsection
