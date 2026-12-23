@extends('admin.layouts.app')

@section('title', 'Site previews | Admin')

@php
    $timezone = config('app.timezone');
    $defaultExpiry = now()->addDays(7)->format('Y-m-d\TH:i');
    $minExpiry = now()->addMinutes(5)->format('Y-m-d\TH:i');
    $expiryPresets = [
        '24 hours' => now()->addDay()->format('Y-m-d\TH:i'),
        '7 days' => $defaultExpiry,
        '30 days' => now()->addDays(30)->format('Y-m-d\TH:i'),
    ];
    $activeTab = old('proposal_id') !== null && $canProposals ? 'proposal' : 'package';
    [$activePreviews, $inactivePreviews] = $previews->partition->isActive();
    $statusLabels = ['active' => 'Active', 'revoked' => 'Revoked', 'expired' => 'Expired', 'limit' => 'Limit reached'];
@endphp

@section('content')
    <section class="panel hero-banner">
        <div>
            <p>Share an interactive website build or a proposal through a link that expires, caps how many times it opens, and can be revoked at any moment. Opening a link yourself while signed in never uses up an open.</p>
        </div>
        <div class="hero-callout" data-sp-stats>
            <div class="callout-card"><span class="metric-label">Active links</span><strong>{{ number_format($stats['active']) }}</strong><p>Live and accepting opens.</p></div>
            <div class="callout-card"><span class="metric-label">Client opens</span><strong>{{ number_format($stats['opens']) }}</strong><p>Across every link created.</p></div>
        </div>
    </section>

    <div class="alert alert-danger sp-error" role="alert" data-sp-message @unless ($errors->any()) hidden @endunless>{{ $errors->first() }}</div>

    <div class="sp-layout">
        <section class="panel panel-padded sp-create" aria-labelledby="sp-create-title">
            <div class="panel-head">
                <span class="eyebrow">New link</span>
                <h2 id="sp-create-title">Create a preview link</h2>
            </div>

            @if ($canProposals)
                <div class="sp-tabs" role="tablist" aria-label="Preview source">
                    <button type="button" role="tab" id="sp-tab-package" aria-controls="sp-panel-package" aria-selected="{{ $activeTab === 'package' ? 'true' : 'false' }}" data-sp-tab="package">Website ZIP</button>
                    <button type="button" role="tab" id="sp-tab-proposal" aria-controls="sp-panel-proposal" aria-selected="{{ $activeTab === 'proposal' ? 'true' : 'false' }}" data-sp-tab="proposal">Proposal</button>
                </div>
            @endif

            <form id="sp-panel-package" class="sp-form" role="tabpanel" aria-labelledby="sp-tab-package" method="post" action="{{ route('admin.site-previews.store') }}" enctype="multipart/form-data" data-sp-ajax @if ($activeTab !== 'package') hidden @endif>
                @csrf
                <div class="field">
                    <label for="sp-title">Preview title</label>
                    <input id="sp-title" type="text" name="title" value="{{ old('title') }}" maxlength="150" required placeholder="Homepage redesign, round 2">
                </div>
                <div class="field">
                    <label for="sp-client">Client or recipient <span class="sp-optional">optional</span></label>
                    <input id="sp-client" type="text" name="client_name" value="{{ old('client_name') }}" maxlength="150" placeholder="Shown in the watermark">
                </div>

                <label class="sp-drop" data-sp-drop>
                    <input type="file" name="package" accept=".zip,application/zip" required data-sp-file>
                    <span class="sp-drop__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 15V4M7.5 8.5 12 4l4.5 4.5"/><path d="M4 15v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/></svg></span>
                    <span class="sp-drop__title" data-sp-file-name>Choose or drop a website ZIP</span>
                    <span class="sp-drop__hint">Up to 50 MB · must contain <code>index.html</code></span>
                </label>

                @include('admin.site-previews.partials.limits', ['prefix' => 'pkg'])

                <button class="button sp-submit" type="submit">Create share link</button>
                <div class="sp-upload-progress" data-sp-progress hidden><div data-sp-progress-bar></div></div>
                <p class="sp-field-hint" data-sp-progress-label role="status" aria-live="polite"></p>

                <details class="sp-tips">
                    <summary>How to package a site</summary>
                    <ul>
                        <li>Zip the built output folder (for Vite, <code>dist/</code>). A single wrapper folder is fine, and macOS Finder ZIPs work as-is.</li>
                        <li>Use relative asset paths. For Vite, set <code>base: './'</code> before building.</li>
                        <li>HTML, CSS, JS, images, SVG, fonts, audio and video are served. Source maps and other files are skipped.</li>
                        <li>The site runs sandboxed: network requests, forms and third-party assets are blocked.</li>
                        <li>Limits: 300 files, 10 MB per file, 100 MB unpacked.</li>
                    </ul>
                </details>
            </form>

            @if ($canProposals)
                <form id="sp-panel-proposal" class="sp-form" role="tabpanel" aria-labelledby="sp-tab-proposal" method="post" action="{{ route('admin.site-previews.proposal.store') }}" @if ($activeTab !== 'proposal') hidden @endif>
                    @csrf
                    <div class="field">
                        <label for="sp-proposal">Proposal</label>
                        <select id="sp-proposal" name="proposal_id" required>
                            <option value="">Select a proposal</option>
                            @foreach ($proposals as $proposal)
                                <option value="{{ $proposal->id }}" @selected((string) old('proposal_id') === (string) $proposal->id)>{{ $proposal->proposal_number }} · {{ $proposal->title }}{{ ($proposal->client_company ?: $proposal->client_name) ? ' — '.($proposal->client_company ?: $proposal->client_name) : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    @include('admin.site-previews.partials.limits', ['prefix' => 'prop'])

                    <p class="sp-note">Creating the first limited link for a proposal permanently closes its older unrestricted <code>/p/…</code> link.</p>

                    <button class="button sp-submit" type="submit">Create proposal link</button>
                </form>
            @endif
        </section>

        <section class="panel panel-padded sp-links" aria-labelledby="sp-list-title" data-sp-links>
            <div class="panel-head">
                <span class="eyebrow">Links</span>
                <h2 id="sp-list-title">Preview links</h2>
                <p>Revoking a link or reaching its expiry ends access straight away, including for anyone already viewing.</p>
            </div>

            @if ($previews->isEmpty())
                <div class="sp-empty">
                    <span class="sp-empty__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18"/></svg></span>
                    <h3>No preview links yet</h3>
                    <p>Upload a website ZIP or pick a proposal to create the first client link.</p>
                </div>
            @endif

            @foreach (['Active' => $activePreviews, 'Inactive' => $inactivePreviews] as $group => $items)
                @continue($items->isEmpty())
                <h3 class="sp-group">{{ $group }} <span>{{ $items->count() }}</span></h3>
                <div class="sp-list">
                    @foreach ($items as $preview)
                        @php
                            $status = $preview->status();
                            $url = route('site-previews.show', $preview->share_token);
                            $usage = $preview->max_views > 0 ? min(100, round($preview->view_count / $preview->max_views * 100)) : 100;
                            $canOpen = $preview->isAvailable();
                        @endphp
                        <article class="sp-item sp-item--{{ $status }}">
                            <div class="sp-item__head">
                                <span class="sp-item__type" aria-hidden="true">
                                    @if ($preview->proposal_id)
                                        <svg viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h4"/></svg>
                                    @else
                                        <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M8 13l-2 2 2 2M16 13l2 2-2 2"/></svg>
                                    @endif
                                </span>
                                <div class="sp-item__title">
                                    <h4>{{ $preview->title }}</h4>
                                    <p>{{ $preview->proposal_id ? 'Proposal' : 'Website' }} · {{ $preview->client_name ?: 'No recipient set' }}</p>
                                </div>
                                <span class="status-pill sp-status sp-status--{{ $status }}">{{ $statusLabels[$status] }}</span>
                            </div>

                            <div class="sp-item__meta">
                                <div class="sp-meter" role="img" aria-label="{{ $preview->view_count }} of {{ $preview->max_views }} opens used">
                                    <span style="width: {{ $usage }}%"></span>
                                </div>
                                <span><strong>{{ number_format($preview->view_count) }}</strong> / {{ number_format($preview->max_views) }} opens</span>
                                <span title="{{ $preview->expires_at->format('M j, Y g:i A').' '.$timezone }}" @if (! $preview->revoked_at && $preview->expires_at->isFuture()) data-sp-expires-at="{{ $preview->expires_at->getTimestamp() }}" @endif>
                                    {{ $preview->revoked_at ? 'Revoked '.$preview->revoked_at->diffForHumans() : ($preview->expires_at->isPast() ? 'Expired '.$preview->expires_at->diffForHumans() : 'Expires in …') }}
                                </span>
                            </div>

                            @if ($canOpen)
                                <div class="sp-url">
                                    <input type="text" value="{{ $url }}" readonly aria-label="Share link for {{ $preview->title }}" data-sp-url>
                                    <button type="button" class="ghost-button" data-sp-copy="{{ $url }}">Copy</button>
                                    <a class="ghost-button" href="{{ $url }}" target="_blank" rel="noopener noreferrer" title="Opens without using a client open">Open</a>
                                </div>
                            @endif

                            <details class="sp-edit">
                                <summary class="sp-text-button">Edit details</summary>
                                <form class="sp-form sp-edit__form" method="post" action="{{ route('admin.site-previews.update', $preview) }}" data-sp-ajax>
                                    @csrf
                                    @method('PATCH')
                                    <div class="field">
                                        <label for="sp-edit-title-{{ $preview->id }}">Preview title</label>
                                        <input id="sp-edit-title-{{ $preview->id }}" type="text" name="title" value="{{ $preview->title }}" maxlength="150" required>
                                    </div>
                                    <div class="field">
                                        <label for="sp-edit-client-{{ $preview->id }}">Client or recipient <span class="sp-optional">optional</span></label>
                                        <input id="sp-edit-client-{{ $preview->id }}" type="text" name="client_name" value="{{ $preview->client_name }}" maxlength="150">
                                    </div>
                                    <div class="sp-row">
                                        <div class="field">
                                            <label for="sp-edit-views-{{ $preview->id }}">Max opens</label>
                                            <input id="sp-edit-views-{{ $preview->id }}" type="number" name="max_views" value="{{ $preview->max_views }}" min="1" max="100000" required inputmode="numeric">
                                        </div>
                                        <div class="field">
                                            <label for="sp-edit-expires-{{ $preview->id }}">Expires</label>
                                            <input id="sp-edit-expires-{{ $preview->id }}" type="datetime-local" name="expires_at" value="{{ $preview->expires_at->format('Y-m-d\TH:i') }}" min="{{ now()->format('Y-m-d\TH:i') }}" required>
                                        </div>
                                    </div>
                                    <p class="sp-field-hint">Times are in {{ $timezone }}. Changing a limit or expiry affects the existing link immediately.</p>
                                    <button class="button" type="submit">Save changes</button>
                                </form>
                            </details>

                            <div class="sp-item__actions">
                                <span class="sp-item__created">Created {{ $preview->created_at?->format('M j, Y') }}</span>
                                <div>
                                    @if (! $preview->revoked_at && ! $preview->expires_at->isPast())
                                        <form method="post" action="{{ route('admin.site-previews.revoke', $preview) }}" data-sp-confirm="Revoke “{{ $preview->title }}”? Anyone viewing it will lose access immediately.">
                                            @csrf
                                            <button type="submit" class="sp-text-button sp-text-button--danger">Revoke</button>
                                        </form>
                                    @endif
                                    @unless ($preview->proposal_id)
                                        <form method="post" action="{{ route('admin.site-previews.destroy', $preview) }}" data-sp-confirm="Delete “{{ $preview->title }}” and its uploaded files? This cannot be undone.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="sp-text-button">Delete</button>
                                        </form>
                                    @endunless
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endforeach
        </section>
    </div>

    <script>
        (() => {
            const updateCountdowns = () => {
                document.querySelectorAll('[data-sp-expires-at]').forEach((label) => {
                    const secondsLeft = Math.max(0, Math.ceil((Number(label.dataset.spExpiresAt) * 1000 - Date.now()) / 1000));
                    if (secondsLeft === 0) {
                        label.textContent = 'Expired';
                        return;
                    }
                    const days = Math.floor(secondsLeft / 86400);
                    const hours = Math.floor(secondsLeft % 86400 / 3600);
                    const minutes = Math.floor(secondsLeft % 3600 / 60);
                    const seconds = secondsLeft % 60;
                    label.textContent = `Expires in ${days ? `${days}d ` : ''}${hours}h ${minutes}m ${seconds}s`;
                });
            };
            updateCountdowns();
            setInterval(updateCountdowns, 1000);

            const message = document.querySelector('[data-sp-message]');
            const showMessage = (text, isError = false) => {
                message.textContent = text;
                message.hidden = false;
                message.setAttribute('role', isError ? 'alert' : 'status');
                message.classList.toggle('alert-danger', isError);
                message.classList.toggle('alert-success', !isError);
                message.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            };
            const refreshLinks = async () => {
                const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, cache: 'no-store' });
                if (!response.ok) throw new Error('Could not refresh the preview links.');
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                for (const selector of ['[data-sp-stats]', '[data-sp-links]']) {
                    const current = document.querySelector(selector);
                    const fresh = page.querySelector(selector);
                    if (!current || !fresh) throw new Error('Could not refresh the preview links.');
                    current.replaceWith(fresh);
                }
            };
            const tabs = document.querySelectorAll('[data-sp-tab]');
            tabs.forEach((tab) => tab.addEventListener('click', () => {
                tabs.forEach((other) => {
                    const selected = other === tab;
                    other.setAttribute('aria-selected', String(selected));
                    document.getElementById(other.getAttribute('aria-controls')).hidden = !selected;
                });
            }));

            document.addEventListener('click', async (event) => {
                const chip = event.target.closest('[data-sp-preset]');
                if (chip) {
                    const input = document.getElementById(chip.dataset.spTarget);
                    input.value = chip.dataset.spPreset;
                    chip.parentElement.querySelectorAll('[data-sp-preset]').forEach((other) => other.setAttribute('aria-pressed', String(other === chip)));
                }

                const button = event.target.closest('[data-sp-copy]');
                if (!button) return;
                try {
                    await navigator.clipboard.writeText(button.dataset.spCopy);
                    button.textContent = 'Copied';
                } catch (_) {
                    button.closest('.sp-url').querySelector('[data-sp-url]').select();
                    button.textContent = 'Press ⌘C';
                }
                setTimeout(() => { button.textContent = 'Copy'; }, 1800);
            });

            const drop = document.querySelector('[data-sp-drop]');
            const input = drop?.querySelector('[data-sp-file]');
            if (drop) {
                const label = drop.querySelector('[data-sp-file-name]');
                const original = label.textContent;
                const show = () => {
                    const file = input.files[0];
                    label.textContent = file ? `${file.name} · ${(file.size / 1048576).toFixed(1)} MB` : original;
                    drop.classList.toggle('has-file', Boolean(file));
                };
                input.addEventListener('change', show);
                ['dragenter', 'dragover'].forEach((type) => drop.addEventListener(type, (event) => { event.preventDefault(); drop.classList.add('is-dragging'); }));
                ['dragleave', 'drop'].forEach((type) => drop.addEventListener(type, () => drop.classList.remove('is-dragging')));
                drop.addEventListener('drop', (event) => {
                    event.preventDefault();
                    if (event.dataTransfer.files.length) {
                        input.files = event.dataTransfer.files;
                        show();
                    }
                });
            }

            document.addEventListener('submit', (event) => {
                const form = event.target;
                if (form.matches('[data-sp-confirm]') && !window.confirm(form.dataset.spConfirm)) {
                    event.preventDefault();
                    return;
                }
                if (!form.matches('[data-sp-ajax]')) return;
                event.preventDefault();
                if (!form.reportValidity()) return;

                const submit = form.querySelector('[type="submit"]');
                const originalLabel = submit.textContent;
                const progress = form.querySelector('[data-sp-progress]');
                const bar = form.querySelector('[data-sp-progress-bar]');
                const progressLabel = form.querySelector('[data-sp-progress-label]');
                submit.disabled = true;
                submit.textContent = 'Saving…';
                message.hidden = true;
                if (progress) progress.hidden = false;
                if (progressLabel) progressLabel.textContent = 'Uploading…';

                const request = new XMLHttpRequest();
                request.open(form.method.toUpperCase(), form.action);
                request.setRequestHeader('Accept', 'application/json');
                request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                if (progress) request.upload.addEventListener('progress', (upload) => {
                    if (!upload.lengthComputable) return;
                    const percent = Math.round(upload.loaded / upload.total * 100);
                    bar.style.width = `${percent}%`;
                    progressLabel.textContent = percent === 100 ? 'Processing ZIP…' : `Uploading… ${percent}%`;
                });
                request.addEventListener('load', async () => {
                    let result = {};
                    try { result = JSON.parse(request.responseText); } catch (_) {}
                    try {
                        if (request.status < 200 || request.status >= 300) {
                            const firstError = Object.values(result.errors || {})[0];
                            throw new Error(firstError?.[0] || result.message || 'The preview could not be saved.');
                        }
                        try {
                            await refreshLinks();
                        } catch (_) {
                            showMessage((result.message || 'Preview saved.') + ' Reload this page to see the latest links.');
                            return;
                        }
                        if (form.id === 'sp-panel-package') {
                            form.reset();
                            input.dispatchEvent(new Event('change'));
                        }
                        showMessage(result.message || 'Preview saved.');
                    } catch (error) {
                        showMessage(error.message, true);
                    } finally {
                        submit.disabled = false;
                        submit.textContent = originalLabel;
                        if (progress) progress.hidden = true;
                        if (bar) bar.style.width = '0%';
                        if (progressLabel) progressLabel.textContent = '';
                    }
                });
                request.addEventListener('error', () => {
                    showMessage('The connection failed. Please try again.', true);
                    submit.disabled = false;
                    submit.textContent = originalLabel;
                    if (progress) progress.hidden = true;
                });
                request.send(new FormData(form));
            });
        })();
    </script>
@endsection

@push('styles')
<style>
@layer admin-base {
    .sp-error { margin-top: 24px; }
    .sp-error[hidden], .sp-upload-progress[hidden] { display: none; }
    .sp-layout { display: grid; grid-template-columns: minmax(320px, 420px) minmax(0, 1fr); gap: 24px; align-items: start; margin-top: 24px; }
    .sp-create { position: sticky; top: 24px; }

    .sp-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; margin-bottom: 20px; padding: 4px; border-radius: 12px; background: var(--surface-soft); border: 1px solid var(--line-soft); }
    .sp-tabs button { min-height: 36px; border: 0; border-radius: 9px; background: transparent; color: var(--muted); font: 600 14px/1 var(--font-sans); cursor: pointer; transition: background .2s, color .2s, box-shadow .2s; }
    .sp-tabs button[aria-selected="true"] { background: var(--card); color: var(--ink); box-shadow: 0 1px 2px light-dark(rgba(23, 21, 15, .08), rgba(0, 0, 0, 0.21)), 0 0 0 1px var(--line); }
    .sp-tabs button:focus-visible { outline: 2px solid var(--gold); outline-offset: 1px; }

    .sp-form { display: grid; gap: 16px; }
    .sp-form[hidden] { display: none; }
    .sp-form .field { display: grid; margin: 0; }
    .sp-form .field input, .sp-form .field select { width: 100%; }
    .sp-optional { color: var(--icon); font-weight: 500; }
    .sp-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr); gap: 12px; }
    .sp-presets { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .sp-presets button { padding: 4px 10px; border: 1px solid var(--line); border-radius: 99px; background: var(--card); color: var(--soft); font: 600 12px/1.4 var(--font-sans); cursor: pointer; }
    .sp-presets button:hover, .sp-presets button[aria-pressed="true"] { border-color: var(--sand); background: var(--tint); color: var(--gold-ink); }
    .sp-field-hint { margin-top: 6px; color: var(--muted); font-size: 12px; line-height: 1.45; }

    .sp-drop { position: relative; display: grid; justify-items: center; gap: 4px; padding: 22px 16px; border: 1.5px dashed var(--sand); border-radius: 14px; background: var(--tint); text-align: center; cursor: pointer; transition: border-color .2s, background .2s; }
    .sp-drop:hover, .sp-drop.is-dragging { border-color: var(--gold); background: light-dark(#F6EED9, #292520); }
    .sp-drop.has-file { border-style: solid; border-color: var(--gold); }
    .is-admin .admin-main .sp-drop input[type="file"] { position: absolute; inset: 0; width: 100%; height: 100%; padding: 0; border: 0; opacity: 0; cursor: pointer; }
    .sp-drop:focus-within { outline: 2px solid var(--gold); outline-offset: 2px; }
    .sp-drop__icon { display: grid; width: 40px; height: 40px; place-items: center; margin-bottom: 4px; border-radius: 11px; background: var(--card); color: var(--gold-ink); box-shadow: 0 0 0 1px var(--tint-line); }
    .sp-drop__icon svg, .sp-item__type svg, .sp-empty__icon svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }
    .sp-drop__title { color: var(--ink); font-size: 14px; font-weight: 650; overflow-wrap: anywhere; }
    .sp-drop__hint { color: var(--muted); font-size: 12px; }
    .sp-submit { width: 100%; }
    .sp-upload-progress { height: 6px; overflow: hidden; border-radius: 99px; background: var(--line-soft); }
    .sp-upload-progress div { height: 100%; width: 0; border-radius: inherit; background: var(--gold); transition: width .2s; }

    .sp-tips { border-top: 1px solid var(--line-soft); padding-top: 14px; color: var(--muted); font-size: 13px; }
    .sp-tips summary { color: var(--soft); font-weight: 600; cursor: pointer; }
    .sp-tips ul { margin: 10px 0 0; padding-left: 18px; line-height: 1.55; }
    .sp-tips li + li { margin-top: 4px; }
    .sp-note { margin: 0; padding: 12px 14px; border-radius: 12px; background: var(--warn-bg); color: var(--warn-ink); font-size: 13px; line-height: 1.5; }
    .sp-form code, .sp-drop code, .sp-note code { padding: 1px 5px; border-radius: 5px; background: light-dark(rgba(23, 21, 15, .06), rgba(243, 237, 224, 0.06)); font-size: .92em; }

    .sp-group { display: flex; align-items: center; gap: 8px; margin: 22px 0 10px; color: var(--muted); font-size: 11px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
    .sp-links .panel-head + .sp-group { margin-top: 0; }
    .sp-group span { padding: 1px 7px; border-radius: 99px; background: var(--surface-soft); color: var(--soft); letter-spacing: 0; }
    .sp-list { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; }

    .sp-item { display: grid; grid-template-columns: minmax(0, 1fr); gap: 14px; padding: 18px; border: 1px solid var(--line); border-radius: 14px; background: var(--card); transition: border-color .2s, box-shadow .2s; }
    .sp-item:hover { border-color: var(--tint-line); box-shadow: var(--shadow); }
    .sp-item:not(.sp-item--active):not(.sp-item--limit) { background: light-dark(#FCFBF8, #211E18); }
    .sp-item:not(.sp-item--active):not(.sp-item--limit) :is(h4, .sp-item__type) { opacity: .6; }
    .sp-item__head { display: flex; align-items: center; gap: 12px; }
    .sp-item__type { display: grid; flex: none; width: 38px; height: 38px; place-items: center; border-radius: 11px; background: var(--primary-soft); color: var(--primary-strong); box-shadow: 0 0 0 1px var(--tint-line); }
    .sp-item__title { flex: 1; min-width: 0; }
    .sp-item__title h4 { margin: 0; overflow: hidden; color: var(--ink); font-size: 16px; font-weight: 650; text-overflow: ellipsis; white-space: nowrap; }
    .sp-item__title p { margin: 2px 0 0; color: var(--muted); font-size: 13px; }

    .sp-status::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }

    .sp-item__meta { display: grid; grid-template-columns: minmax(80px, 1fr) auto auto; align-items: center; gap: 16px; color: var(--muted); font-size: 13px; }
    .sp-item__meta strong { color: var(--ink); font-weight: 650; }
    .sp-meter { height: 6px; overflow: hidden; border-radius: 99px; background: var(--line-soft); }
    .sp-meter span { display: block; height: 100%; border-radius: inherit; background: linear-gradient(90deg, var(--gold-light), var(--gold)); }
    .sp-item--limit .sp-meter span { background: var(--warn-ink); }
    .sp-item:is(.sp-item--revoked, .sp-item--expired) .sp-meter span { background: var(--icon); }

    .sp-url { display: grid; grid-template-columns: minmax(0, 1fr) auto auto; gap: 8px; }
    .is-admin .admin-main .sp-url input { min-height: 38px; padding: 6px 12px; background: var(--surface-soft); color: var(--soft); font: 500 13px/1.3 ui-monospace, SFMono-Regular, Menlo, monospace; text-overflow: ellipsis; }
    .is-admin .admin-main .sp-url .ghost-button { min-height: 38px; padding: 6px 14px; font-size: 13px; }

    .sp-item__actions { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding-top: 12px; border-top: 1px solid var(--line-soft); }
    .sp-edit { border-top: 1px solid var(--line-soft); padding-top: 8px; }
    .sp-edit summary { display: inline-block; list-style: none; }
    .sp-edit summary::-webkit-details-marker { display: none; }
    .sp-edit__form { margin-top: 12px; padding: 16px; border-radius: 12px; background: var(--surface-soft); }
    .sp-item__actions > div { display: flex; gap: 4px; }
    .sp-item__created { color: var(--icon); font-size: 12px; }
    .sp-text-button { padding: 6px 10px; border: 0; border-radius: 8px; background: none; color: var(--muted); font: 600 13px/1.3 var(--font-sans); cursor: pointer; }
    .sp-text-button:hover { background: var(--surface-soft); color: var(--ink); }
    .sp-text-button--danger { color: var(--danger); }
    .sp-text-button--danger:hover { background: var(--danger-bg); color: var(--danger); }

    .sp-empty { display: grid; justify-items: center; gap: 6px; padding: 48px 20px; border: 1px dashed var(--line); border-radius: 14px; text-align: center; }
    .sp-empty__icon { display: grid; width: 44px; height: 44px; place-items: center; margin-bottom: 6px; border-radius: 12px; background: var(--tint); color: var(--gold-ink); }
    .sp-empty h3 { margin: 0; font-size: 16px; }
    .sp-empty p { margin: 0; color: var(--muted); font-size: 13px; }

    @media (max-width: 1080px) {
        .sp-layout { grid-template-columns: minmax(0, 1fr); }
        .sp-create { position: static; }
    }
    @media (max-width: 560px) {
        .sp-row { grid-template-columns: 1fr; }
        .sp-item__meta { grid-template-columns: minmax(0, 1fr) auto; }
        .sp-meter { grid-column: 1 / -1; }
        .sp-url { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        .sp-url input { grid-column: 1 / -1; }
        .sp-item__head { align-items: flex-start; }
        .sp-item__title h4 { white-space: normal; }
    }
}
/* Outside the layer and one class stronger than the shared .status-pill rule in admin-classic.css, which loads after this. */
.is-admin .admin-main .status-pill.sp-status--active { background: var(--success-bg); color: var(--success); }
.is-admin .admin-main .status-pill.sp-status--limit { background: var(--warn-bg); color: var(--warn-ink); }
.is-admin .admin-main .status-pill.sp-status--revoked { background: var(--danger-bg); color: var(--danger); }
</style>
@endpush
