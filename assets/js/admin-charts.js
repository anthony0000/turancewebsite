/* Tooltips for the admin dashboard charts (admin/partials/charts.blade.php).
 * Everything a tooltip says is also in the chart's "View as table". */
(() => {
    const rows = document.querySelectorAll('[data-charts]');
    if (!rows.length) return;

    const tip = document.createElement('div');
    tip.className = 'ch-tip';
    tip.setAttribute('role', 'status');
    tip.hidden = true;
    document.body.append(tip);
    let current = null;

    const line = (tag, text, className) => {
        const element = document.createElement(tag);
        element.textContent = text;
        if (className) element.className = className;
        return element;
    };

    const show = (mark) => {
        if (mark === current) return;
        hide();
        const data = JSON.parse(mark.dataset.chMark);
        tip.replaceChildren(line('span', data.title, 'ch-tip__title'));
        data.rows.forEach(([value, name, tone]) => {
            const row = document.createElement('p');
            if (tone) row.append(line('i', '', `ch-tone--${tone}`));
            row.append(line('strong', value), line('span', name));
            tip.append(row);
        });
        if (data.detail) tip.append(line('span', data.detail, 'ch-tip__detail'));

        current = mark;
        mark.classList.add('is-on');
        tip.hidden = false;
        const box = mark.getBoundingClientRect();
        const left = box.left + box.width / 2 - tip.offsetWidth / 2;
        const above = box.top - tip.offsetHeight - 8;
        tip.style.left = `${Math.max(8, Math.min(document.documentElement.clientWidth - tip.offsetWidth - 8, left))}px`;
        tip.style.top = `${above > 8 ? above : box.bottom + 8}px`;
    };

    const hide = () => {
        current?.classList.remove('is-on');
        current = null;
        tip.hidden = true;
    };

    rows.forEach((row) => {
        row.addEventListener('pointerover', (event) => {
            const mark = event.target.closest('[data-ch-mark]');
            if (mark) show(mark); else hide();
        });
        row.addEventListener('pointerleave', hide);

        row.querySelectorAll('[data-ch-plot]').forEach((plot) => {
            const marks = [...plot.querySelectorAll('[data-ch-mark]')];
            let index = marks.length - 1;
            plot.addEventListener('focus', () => { if (plot.matches(':focus-visible')) show(marks[index]); });
            plot.addEventListener('blur', hide);
            plot.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') return hide();
                const next = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: marks.length - 1 }[event.key];
                if (next === undefined) return;
                event.preventDefault();
                index = Math.max(0, Math.min(marks.length - 1, next));
                show(marks[index]);
            });
        });
    });

    window.addEventListener('scroll', hide, { passive: true, capture: true });
})();
