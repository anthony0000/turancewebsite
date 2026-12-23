@push('styles')
    <style>
@layer admin-base {
        .credential-workspace { padding: 24px; border: 1px solid light-dark(#ece6d9, #322D27); border-radius: 16px; background: light-dark(#fff, #1E1A15); box-shadow: 0 12px 32px light-dark(rgba(23, 21, 15, .055), rgba(0, 0, 0, 0.14)); }
        .credential-workspace__header { display: flex; align-items: center; justify-content: space-between; gap: 28px; }
        .credential-workspace__intro { max-width: 650px; }
        .credential-workspace__intro h2 { margin: 5px 0 0; color: var(--text); font-size: clamp(22px, 2.4vw, 29px); letter-spacing: -.035em; }
        .credential-workspace__intro p { margin: 7px 0 0; color: var(--muted); font-size: 13px; line-height: 1.6; }
        .credential-workspace__actions { display: flex; flex: 0 0 auto; align-items: center; gap: 9px; }
        .credential-workspace__count { display: grid; min-width: 72px; padding-right: 16px; border-right: 1px solid var(--line-soft); text-align: right; }
        .credential-workspace__count strong { color: var(--text); font-size: 20px; line-height: 1; }
        .credential-workspace__count span { margin-top: 4px; color: var(--muted); font-size: 11px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; }
        .credential-add-button, .credential-export-button { display: inline-flex; align-items: center; gap: 7px; }
        .credential-add-button svg, .credential-export-button svg { width: 15px; height: 15px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.8; }
        .credential-workspace__notice { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 11px; margin: 22px 0 18px; padding: 12px 14px; border: 1px solid light-dark(#eadfc6, #373226); border-radius: 10px; background: light-dark(#faf6ec, #25211C); }
        .credential-workspace__notice > span { display: grid; width: 32px; height: 32px; place-items: center; border-radius: 9px; background: light-dark(#eadfc6, #332D20); color: light-dark(#8a6414, #E3BA71); }
        .credential-workspace__notice svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.7; }
        .credential-workspace__notice div { display: grid; gap: 2px; }
        .credential-workspace__notice strong { color: light-dark(#17150f, #F6EDE2); font-size: 13px; }
        .credential-workspace__notice small { color: light-dark(#6f6757, #A79F94); font-size: 12px; }
        .credential-workspace__notice i { padding: 5px 8px; border-radius: 999px; background: light-dark(rgba(255, 255, 255, .8), rgba(29, 26, 22, 0.8)); color: light-dark(#8a6414, #E3BA71); font-size: 11px; font-style: normal; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }

        .credential-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .credential-workspace .credential-card { display: flex; min-width: 0; min-height: 300px; flex-direction: column; padding: 18px; border: 1px solid light-dark(#ece6d9, #322D27); border-radius: 13px; background: light-dark(#fff, #1E1A15); box-shadow: 0 6px 18px light-dark(rgba(23, 21, 15, .04), rgba(0, 0, 0, 0.1)); transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease; }
        .credential-workspace .credential-card:hover { border-color: light-dark(#d9c08a, #4F4327); box-shadow: 0 12px 26px light-dark(rgba(23, 21, 15, .075), rgba(0, 0, 0, 0.2)); transform: translateY(-1px); }
        .credential-card__header { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .credential-card__identity { display: flex; min-width: 0; align-items: center; gap: 11px; }
        .credential-card__marker { display: grid; width: 40px; height: 40px; flex: 0 0 40px; place-items: center; border-radius: 11px; background: light-dark(#faf6ec, #25211C); color: light-dark(#8a6414, #E3BA71); font-size: 14px; font-weight: 800; }
        .credential-card__identity > div { min-width: 0; }
        .credential-card__identity span:not(.credential-card__marker) { display: block; overflow: hidden; color: var(--muted); font-size: 11px; font-weight: 800; letter-spacing: .09em; text-overflow: ellipsis; text-transform: uppercase; white-space: nowrap; }
        .credential-card__identity h3 { margin: 3px 0 0; overflow: hidden; color: var(--text); font-size: 15px; letter-spacing: -.015em; text-overflow: ellipsis; white-space: nowrap; }
        .credential-card__details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin: 18px 0 0; padding-top: 15px; border-top: 1px solid light-dark(#f1ece2, #302B24); }
        .credential-card__details dt, .credential-secret span { margin-bottom: 5px; color: var(--muted); font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
        .credential-card__details dd { min-width: 0; margin: 0; overflow: hidden; color: light-dark(#4a4438, #CEC6BB); font-size: 13px; text-overflow: ellipsis; white-space: nowrap; }
        .credential-card__username { display: flex; align-items: center; gap: 6px; }
        .credential-card__username [data-credential-username] { min-width: 0; overflow: hidden; text-overflow: ellipsis; }
        .credential-card__username .credential-text-button { flex: 0 0 auto; }
        .credential-card__details a { display: inline-flex; max-width: 100%; align-items: center; gap: 5px; overflow: hidden; color: light-dark(#8a6414, #E3BA71); text-decoration: none; text-overflow: ellipsis; white-space: nowrap; }
        .credential-card__details a svg { width: 12px; height: 12px; flex: 0 0 12px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.7; }
        .credential-card__empty { color: light-dark(#6f6757, #A79F94); }
        .credential-secret { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-top: 15px; padding: 11px 12px; border: 1px solid light-dark(#ece6d9, #322D27); border-radius: 9px; background: light-dark(#fbf9f4, #231F1A); }
        .credential-secret > div:first-child { display: grid; min-width: 0; }
        .credential-secret span { margin-bottom: 2px; }
        .credential-secret code { overflow: hidden; color: light-dark(#17150f, #F6EDE2); font-size: 13px; letter-spacing: .07em; text-overflow: ellipsis; white-space: nowrap; }
        .credential-secret__actions { display: flex; flex: 0 0 auto; align-items: center; gap: 5px; }
        .credential-text-button { padding: 5px 7px; border: 0; border-radius: 6px; background: light-dark(#fff, #1E1A15); color: light-dark(#8a6414, #E3BA71); cursor: pointer; font: inherit; font-size: 11px; font-weight: 800; }
        .credential-text-button:hover { background: light-dark(#eadfc6, #332D20); }
        .credential-card__notes { margin: 12px 0 0; padding-left: 10px; border-left: 2px solid light-dark(#d9c08a, #4F4327); color: var(--muted); font-size: 12px; line-height: 1.55; white-space: pre-line; }
        .credential-card__footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-top: auto; padding-top: 15px; }
        .credential-card__footer form { margin: 0; }
        .credential-edit { position: relative; }
        .credential-edit > summary, .credential-remove-button { border: 0; background: transparent; cursor: pointer; font: inherit; font-size: 12px; font-weight: 750; list-style: none; }
        .credential-edit > summary { color: light-dark(#4a4438, #CEC6BB); }
        .credential-edit > summary::-webkit-details-marker { display: none; }
        .credential-edit > summary:hover { color: light-dark(#8a6414, #E3BA71); }
        .credential-remove-button { padding: 0; color: light-dark(#b33c35, #FDA79C); }
        .credential-edit__form { position: absolute; z-index: 10; bottom: calc(100% + 8px); left: 0; display: grid; width: min(440px, calc(100vw - 80px)); max-height: min(630px, 72vh); gap: 9px; overflow-y: auto; padding: 16px; border: 1px solid light-dark(#ece6d9, #322D27); border-radius: 11px; background: light-dark(#fff, #1E1A15); box-shadow: 0 20px 50px light-dark(rgba(23, 21, 15, .18), rgba(0, 0, 0, 0.47)); }

        .credential-create__form label, .credential-edit__form label { display: grid; gap: 6px; color: light-dark(#4a4438, #CEC6BB); font-size: 12px; font-weight: 750; }
        .credential-create__form label span { color: var(--muted); font-weight: 500; }
        .credential-create__form input, .credential-create__form textarea, .credential-edit__form input, .credential-edit__form textarea { width: 100%; min-height: 43px; padding: 10px 11px; border: 1px solid light-dark(#ece6d9, #322D27); border-radius: 8px; background: light-dark(#fbf9f4, #231F1A); color: var(--text); font: inherit; font-size: 13px; transition: border-color .16s ease, box-shadow .16s ease, background .16s ease; }
        .credential-create__form textarea, .credential-edit__form textarea { min-height: 88px; resize: vertical; }
        .credential-create__form input:focus, .credential-create__form textarea:focus, .credential-edit__form input:focus, .credential-edit__form textarea:focus { border-color: #b8892b; background: light-dark(#fff, #1E1A15); box-shadow: 0 0 0 3px rgba(189, 138, 32, .12); outline: none; }
        .credential-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .credential-form-grid__wide { grid-column: 1 / -1; }
        .credential-form-errors { margin-top: 14px; padding: 11px 13px; border: 1px solid rgba(185, 74, 61, .22); border-radius: 8px; background: rgba(185, 74, 61, .06); color: var(--danger); font-size: 12px; }
        .credential-form-errors ul { margin: 5px 0 0; padding-left: 18px; }

        .credential-empty { display: grid; min-height: 320px; place-items: center; align-content: center; padding: 35px; border: 1px dashed light-dark(#ece6d9, #322D27); border-radius: 13px; background: light-dark(#fbf9f4, #231F1A); text-align: center; }
        .credential-empty__icon { display: grid; width: 54px; height: 54px; margin-bottom: 13px; place-items: center; border-radius: 15px; background: light-dark(#faf6ec, #25211C); color: light-dark(#8a6414, #E3BA71); }
        .credential-empty__icon svg { width: 25px; height: 25px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-linejoin: round; stroke-width: 1.6; }
        .credential-empty h3 { margin: 5px 0 0; color: var(--text); font-size: 19px; }
        .credential-empty p { max-width: 480px; margin: 8px 0 17px; color: var(--muted); font-size: 13px; line-height: 1.6; }

        .credential-modal[hidden] { display: none !important; }
        .credential-modal { position: fixed; z-index: 1200; inset: 0; display: grid; padding: 24px; place-items: center; }
        .credential-modal__backdrop { position: absolute; inset: 0; background: light-dark(rgba(14, 18, 24, .7), rgba(0, 0, 0, 0.72)); opacity: 0; backdrop-filter: blur(4px); transition: opacity .18s ease; }
        .credential-modal__dialog { position: relative; width: min(720px, 100%); max-height: min(780px, calc(100vh - 48px)); overflow-y: auto; border: 1px solid rgba(255, 255, 255, .7); border-radius: 16px; background: light-dark(#fff, #1E1A15); box-shadow: 0 28px 80px light-dark(rgba(6, 9, 14, .32), rgba(0, 0, 0, 0.6)); opacity: 0; transform: translateY(14px) scale(.985); transition: opacity .18s ease, transform .18s ease; }
        .credential-modal.is-open .credential-modal__backdrop, .credential-modal.is-open .credential-modal__dialog { opacity: 1; }
        .credential-modal.is-open .credential-modal__dialog { transform: translateY(0) scale(1); }
        .credential-modal__header { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; padding: 23px 24px 19px; border-bottom: 1px solid light-dark(#f1ece2, #302B24); }
        .credential-modal__header h2 { margin: 5px 0 0; color: var(--text); font-size: 23px; letter-spacing: -.025em; }
        .credential-modal__header p { margin: 6px 0 0; color: var(--muted); font-size: 13px; line-height: 1.55; }
        .credential-modal__close { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border: 1px solid light-dark(#ece6d9, #322D27); border-radius: 9px; background: light-dark(#fbf9f4, #231F1A); color: light-dark(#4a4438, #CEC6BB); cursor: pointer; }
        .credential-modal__close:hover { background: light-dark(#faf6ec, #25211C); color: light-dark(#8a6414, #E3BA71); }
        .credential-modal__close svg { width: 17px; height: 17px; fill: none; stroke: currentColor; stroke-linecap: round; stroke-width: 1.8; }
        .credential-modal .credential-create__form { padding: 22px 24px 24px; }
        .credential-modal__footer { display: flex; align-items: center; justify-content: flex-end; gap: 9px; margin-top: 18px; padding-top: 17px; border-top: 1px solid light-dark(#f1ece2, #302B24); }
        body.credential-modal-open { overflow: hidden; }

        @media (max-width: 1050px) {
            .credential-grid { grid-template-columns: 1fr; }
            .credential-workspace .credential-card { min-height: 0; }
        }
        @media (max-width: 760px) {
            .credential-workspace { padding: 18px; }
            .credential-workspace__header { align-items: flex-start; flex-direction: column; }
            .credential-workspace__actions { width: 100%; flex-wrap: wrap; }
            .credential-workspace__count { margin-right: auto; text-align: left; }
            .credential-workspace__notice { grid-template-columns: auto minmax(0, 1fr); }
            .credential-workspace__notice i { display: none; }
        }
        @media (max-width: 560px) {
            .credential-workspace__actions .ghost-button, .credential-workspace__actions .button { flex: 1 1 auto; justify-content: center; }
            .credential-workspace__count { width: 100%; padding: 0 0 10px; border-right: 0; border-bottom: 1px solid var(--line-soft); }
            .credential-card__header { align-items: flex-start; }
            .credential-card__details, .credential-form-grid { grid-template-columns: 1fr; }
            .credential-form-grid__wide { grid-column: auto; }
            .credential-secret { align-items: flex-start; flex-direction: column; }
            .credential-modal { padding: 10px; }
            .credential-modal__dialog { max-height: calc(100vh - 20px); border-radius: 13px; }
            .credential-modal__header, .credential-modal .credential-create__form { padding: 18px; }
            .credential-modal__footer { align-items: stretch; flex-direction: column-reverse; }
            .credential-modal__footer .button, .credential-modal__footer .ghost-button { width: 100%; justify-content: center; }
        }
    }
</style>
@endpush

@push('scripts')
    <script>
        const copyCredentialText = async (value) => {
            if (navigator.clipboard?.writeText) {
                try {
                    await navigator.clipboard.writeText(value);
                    return;
                } catch {
                    // Try the selection-based fallback when clipboard access is denied.
                }
            }

            const input = document.createElement('textarea');
            const previousFocus = document.activeElement;
            input.value = value;
            input.setAttribute('readonly', '');
            input.style.cssText = 'position:fixed;left:-9999px;top:0;';
            document.body.appendChild(input);
            input.select();
            try {
                if (!document.execCommand('copy')) throw new Error('Clipboard unavailable');
            } finally {
                input.remove();
                previousFocus?.focus();
            }
        };

        const showCredentialCopyResult = (button, success) => {
            button.textContent = success ? 'Copied' : 'Copy failed';
            window.setTimeout(() => { button.textContent = 'Copy'; }, 1600);
        };

        document.querySelectorAll('[data-credential-card]').forEach((card) => {
            const revealButton = card.querySelector('[data-credential-reveal]');
            const copyButton = card.querySelector('[data-credential-copy]');
            const usernameCopyButton = card.querySelector('[data-credential-username-copy]');
            const username = card.querySelector('[data-credential-username]');
            const secret = card.querySelector('[data-credential-secret]');
            const maskedValue = '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022';
            let revealedValue = null;

            revealButton?.addEventListener('click', async () => {
                if (revealedValue !== null) {
                    revealedValue = null;
                    secret.textContent = maskedValue;
                    revealButton.textContent = 'Reveal';
                    copyButton.hidden = true;
                    return;
                }

                revealButton.disabled = true;
                revealButton.textContent = 'Revealing...';

                try {
                    const response = await fetch(revealButton.dataset.url, {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    });
                    if (!response.ok) throw new Error('Unable to reveal this credential.');
                    const payload = await response.json();
                    revealedValue = payload.secret;
                    secret.textContent = revealedValue;
                    revealButton.textContent = 'Hide';
                    copyButton.hidden = false;
                } catch (error) {
                    revealButton.textContent = 'Try again';
                } finally {
                    revealButton.disabled = false;
                }
            });

            copyButton?.addEventListener('click', async () => {
                if (revealedValue === null) return;
                try {
                    await copyCredentialText(revealedValue);
                    showCredentialCopyResult(copyButton, true);
                } catch {
                    showCredentialCopyResult(copyButton, false);
                }
            });

            usernameCopyButton?.addEventListener('click', async () => {
                if (!username) return;
                try {
                    await copyCredentialText(username.textContent);
                    showCredentialCopyResult(usernameCopyButton, true);
                } catch {
                    showCredentialCopyResult(usernameCopyButton, false);
                }
            });
        });

        (() => {
            const modal = document.querySelector('[data-credential-modal]');
            if (!modal) return;

            const dialog = modal.querySelector('[role="dialog"]');
            const focusableSelector = 'button:not([disabled]), a[href], input:not([disabled]), textarea:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])';
            let previouslyFocused = null;
            let closeTimer = null;

            const openModal = () => {
                window.clearTimeout(closeTimer);
                previouslyFocused = document.activeElement;
                modal.hidden = false;
                document.body.classList.add('credential-modal-open');
                window.requestAnimationFrame(() => {
                    modal.classList.add('is-open');
                    const firstInput = modal.querySelector('input:not([type="hidden"])');
                    (firstInput || dialog).focus();
                });
            };

            const closeModal = () => {
                modal.classList.remove('is-open');
                document.body.classList.remove('credential-modal-open');
                closeTimer = window.setTimeout(() => {
                    modal.hidden = true;
                    previouslyFocused?.focus();
                }, 180);
            };

            document.querySelectorAll('[data-credential-modal-open]').forEach((button) => button.addEventListener('click', openModal));
            modal.querySelectorAll('[data-credential-modal-close]').forEach((button) => button.addEventListener('click', closeModal));

            modal.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeModal();
                    return;
                }
                if (event.key !== 'Tab') return;
                const focusable = [...modal.querySelectorAll(focusableSelector)];
                if (!focusable.length) return;
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            });

            if (modal.hasAttribute('data-open-on-load')) openModal();
        })();
    </script>
@endpush
