/*
 * Contact form progress tracking.
 *
 * Reports how far a visitor gets through the form, the last field they touched, and which
 * fields the browser rejected, so the team can see where enquiries are lost. It sends field
 * NAMES only, never what anyone types. Nothing is sent when the visitor chose "Essential only"
 * in the cookie prompt or their browser signals Global Privacy Control.
 */
(() => {
    const form = document.getElementById('project-enquiry-form');
    const endpoint = form?.dataset.trackUrl;
    const id = form?.elements.form_session?.value;
    const token = form?.elements._token?.value;
    if (!form || !endpoint || !id || !token) return;

    // Must match ContactFormSession::FIELDS on the server, which rejects anything else.
    const tracked = new Set(['name', 'email', 'topic', 'promo_code', 'biggest_challenge', 'problem_duration', 'previous_attempts', 'message']);
    const groups = Array.from(form.querySelectorAll('.tn-form__group'));

    const state = { started: false, section: 0, lastField: null, completed: new Set(), errors: {}, attempts: 0, startedAt: 0 };
    let dirty = false;
    let lastSentSection = 0;

    const allowed = () => {
        if (navigator.globalPrivacyControl === true) return false;
        try {
            return localStorage.getItem('turance-cookie-choice-v1') !== 'essential';
        } catch (_) {
            return true;
        }
    };

    const fieldName = (element) => (element && tracked.has(element.name) ? element.name : null);
    const sectionOf = (element) => groups.findIndex((group) => group.contains(element)) + 1;

    const send = () => {
        if (!dirty || !allowed()) return;
        dirty = false;
        lastSentSection = state.section;

        const body = new FormData();
        body.append('_token', token);
        body.append('id', id);
        body.append('started', state.started ? '1' : '0');
        body.append('section', String(state.section));
        if (state.lastField) body.append('last_field', state.lastField);
        state.completed.forEach((name) => body.append('completed[]', name));
        Object.entries(state.errors).forEach(([name, count]) => body.append(`errors[${name}]`, String(count)));
        body.append('attempts', String(state.attempts));
        if (state.startedAt) body.append('seconds', String(Math.min(7200, Math.round((Date.now() - state.startedAt) / 1000))));

        if (!(navigator.sendBeacon && navigator.sendBeacon(endpoint, body))) {
            fetch(endpoint, { method: 'POST', body, keepalive: true, credentials: 'same-origin' }).catch(() => {});
        }
    };

    const touch = (element) => {
        const name = fieldName(element);
        if (!name) return;
        const firstTouch = !state.started;
        if (firstTouch) {
            state.started = true;
            state.startedAt = Date.now();
        }
        state.lastField = name;
        state.section = Math.max(state.section, sectionOf(element));
        dirty = true;
        // Report the moment the form is started and each time a new section is reached;
        // everything else waits for the next send.
        if (firstTouch || state.section > lastSentSection) send();
    };

    const settle = (element) => {
        const name = fieldName(element);
        if (!name) return;
        const filled = element.type === 'radio'
            ? Boolean(form.querySelector(`input[name="${name}"]:checked`))
            : element.value.trim() !== '';
        // validity.valid, not checkValidity(): the latter fires "invalid" and would count as an error.
        if (filled && element.validity.valid) state.completed.add(name);
        else state.completed.delete(name);
        dirty = true;
    };

    form.addEventListener('focusin', (event) => touch(event.target));
    form.addEventListener('change', (event) => { touch(event.target); settle(event.target); });
    form.addEventListener('focusout', (event) => settle(event.target));

    // The browser fires "invalid" for each field it refuses when someone tries to send. Other
    // scripts can fire it too (any checkValidity() call), so only count it during a send press,
    // and each field once per press.
    let rejectedThisPress = null;
    form.addEventListener('invalid', (event) => {
        const name = fieldName(event.target);
        if (!name || !rejectedThisPress || rejectedThisPress.has(name)) return;
        rejectedThisPress.add(name);
        state.errors[name] = (state.errors[name] || 0) + 1;
        dirty = true;
    }, true);

    // Count the click, not the submit event: a form the browser rejects never fires "submit".
    form.querySelector('button[type="submit"]')?.addEventListener('click', () => {
        rejectedThisPress = new Set();
        setTimeout(() => { rejectedThisPress = null; }, 0);
        state.attempts += 1;
        state.section = Math.max(state.section, groups.length);
        if (!state.started) {
            state.started = true;
            state.startedAt = Date.now();
        }
        dirty = true;
        // Wait for the browser's own validation (and its "invalid" events) before reporting.
        setTimeout(send, 0);
    });

    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') send(); });
    window.addEventListener('pagehide', send);
})();
