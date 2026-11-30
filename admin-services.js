(function () {
    'use strict';
    const cfg = window.nuvServices;
    const form = document.querySelector('[data-nuvs]');
    if (!cfg || !form) return;
    const S = cfg.s;
    form.classList.add('nuvs-js');
    const $ = (sel, root) => (root || form).querySelector(sel);
    const $$ = (sel, root) => Array.from((root || form).querySelectorAll(sel));
    const el = (tag, attrs, children) => {
        const node = document.createElement(tag);
        Object.keys(attrs || {}).forEach(k => {
            if (k === 'text') node.textContent = attrs[k];
            else if (k.slice(0, 2) === 'on') node.addEventListener(k.slice(2), attrs[k]);
            else node.setAttribute(k, attrs[k]);
        });
        (children || []).forEach(c => node.append(c));
        return node;
    };
    const today = form.dataset.today;
    const errorBox = $('[data-error]');
    const fail = (message, tab) => { errorBox.textContent = message; if (tab) show(tab); };

    /* ---------- tabs ---------- */
    const tabs = $$('.nuvs-tab'), panels = $$('.nuvs-panel');
    function show(id) {
        tabs.forEach(t => { const on = t.dataset.tab === id; t.classList.toggle('is-on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
        panels.forEach(p => { p.hidden = p.dataset.panel !== id; });
        try { window.history.replaceState(null, '', '#' + id); } catch (e) { /* ignore */ }
        if (id === 'calendar') renderCalendar();
        if (id === 'emails') renderMail();
    }
    tabs.forEach(t => t.addEventListener('click', () => show(t.dataset.tab)));

    $$('[data-copy]').forEach(btn => btn.addEventListener('click', () => {
        if (navigator.clipboard) navigator.clipboard.writeText(btn.dataset.copy);
        const old = btn.textContent;
        btn.textContent = S.copied;
        setTimeout(() => { btn.textContent = old; }, 1400);
    }));

    /* ---------- extra form fields ---------- */
    const RESERVED = Array.isArray(cfg.reserved) ? cfg.reserved : [];
    const rawFields = $('[data-raw="custom"]'), fieldBox = $('[data-fields]');
    let fields = rawFields.value.split(/\r?\n/).filter(l => l.trim()).map(l => {
        const p = l.split('|').map(x => x.trim());
        return { key: p[0], label: p[1] || '', type: p[2] || 'text', choices: p[3] || '', auto: false };
    });
    const slug = s => {
        let k = s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/['’]/g, '').replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
        if (!/^[a-z]/.test(k)) k = 'f_' + k;
        return k.slice(0, 28).replace(/_+$/, '') || 'field';
    };
    function assignKeys() {
        const used = new Set(RESERVED);
        fields.forEach(f => { if (!f.auto && f.key) used.add(f.key); });
        fields.forEach(f => {
            if (!f.auto && f.key) return;
            const base = slug(f.label || 'field');
            let k = base, n = 2;
            while (used.has(k)) k = base + '_' + (n++);
            f.key = k; used.add(k);
        });
    }
    const clean = s => String(s).replace(/\|/g, ' ').replace(/\s+/g, ' ').trim();
    function fieldProblem() {
        for (const f of fields) {
            if (!clean(f.label)) return S.needLabel;
            if (f.type === 'select' && !f.choices.split(',').some(c => clean(c))) return S.needChoices;
        }
        return '';
    }
    function syncFields() {
        assignKeys();
        rawFields.value = fields.filter(f => clean(f.label)).map(f => {
            const parts = [f.key, clean(f.label), f.type];
            if (f.type === 'select') parts.push(Array.from(new Set(f.choices.split(',').map(clean).filter(Boolean))).join(', '));
            return parts.join(' | ');
        }).join('\n');
    }
    function renderFields() {
        fieldBox.replaceChildren();
        if (!fields.length) fieldBox.append(el('p', { class: 'nuvs-help', text: S.noFields }));
        fields.forEach((f, i) => {
            const type = el('select', { 'aria-label': S.fieldType, onchange: e => { f.type = e.target.value; syncFields(); renderFields(); } },
                [['text', S.typeText], ['date', S.typeDate], ['checkbox', S.typeCheckbox], ['select', S.typeSelect]].map(o => {
                    const opt = el('option', { value: o[0], text: o[1] }); if (o[0] === f.type) opt.selected = true; return opt;
                }));
            const row = el('div', { class: 'nuvs-row' }, [
                el('input', { 'aria-label': S.fieldLabel, placeholder: S.fieldLabel, maxlength: '60', value: f.label, oninput: e => { f.label = e.target.value; syncFields(); } }),
                type,
                el('button', { type: 'button', class: 'nuvs-link is-danger', text: S.remove, onclick: () => { fields.splice(i, 1); syncFields(); renderFields(); } })
            ]);
            if (f.type === 'select') {
                row.append(el('input', { class: 'nuvs-wide', 'aria-label': S.choices, placeholder: S.choices, value: f.choices, oninput: e => { f.choices = e.target.value; syncFields(); } }));
            }
            fieldBox.append(row);
        });
        fieldBox.append(el('button', { type: 'button', class: 'nuvs-btn is-ghost is-small', text: '＋ ' + S.addField, onclick: () => {
            if (fields.length >= 20) return;
            fields.push({ key: '', label: '', type: 'text', choices: '', auto: true }); renderFields();
            const inputs = $$('.nuvs-row input', fieldBox); if (inputs.length) inputs[inputs.length - 1].focus();
        } }));
    }
    renderFields();

    /* ---------- date ranges (terms + closures) ---------- */
    const ranges = {};
    function mountRanges(name) {
        const raw = $('[data-raw="' + name + '"]'), box = $('[data-ranges="' + name + '"]');
        const rows = raw.value.split(/\r?\n/).map(l => l.trim()).filter(Boolean).map(l => {
            const p = l.split('..').map(x => x.trim());
            return { from: p[0] || '', to: p[1] || '' };
        });
        const state = { rows, raw, box };
        ranges[name] = state;
        const valid = r => /^\d{4}-\d{2}-\d{2}$/.test(r.from) && (!r.to || (/^\d{4}-\d{2}-\d{2}$/.test(r.to) && r.to >= r.from));
        state.valid = valid;
        state.sync = () => {
            raw.value = rows.filter(valid).map(r => r.to && r.to !== r.from ? r.from + '..' + r.to : r.from).join('\n');
            renderCalendar();
        };
        state.render = () => {
            box.replaceChildren();
            if (!rows.length) box.append(el('p', { class: 'nuvs-help', text: S.noPeriods }));
            rows.forEach((r, i) => {
                const msg = el('span', { class: 'nuvs-error', text: valid(r) || !r.from ? '' : S.badRange });
                const line = el('div', { class: 'nuvs-row is-dates' }, [
                    el('label', {}, [el('span', { text: S.from }), el('input', { type: 'date', value: r.from, onchange: e => { r.from = e.target.value; msg.textContent = valid(r) ? '' : S.badRange; state.sync(); } })]),
                    el('label', {}, [el('span', { text: S.to }), el('input', { type: 'date', value: r.to, onchange: e => { r.to = e.target.value; msg.textContent = valid(r) ? '' : S.badRange; state.sync(); } })]),
                    el('button', { type: 'button', class: 'nuvs-link is-danger', text: S.remove, onclick: () => { rows.splice(i, 1); state.sync(); state.render(); } }),
                    msg
                ]);
                box.append(line);
            });
            const tools = el('div', { class: 'nuvs-tools' }, [
                el('button', { type: 'button', class: 'nuvs-btn is-ghost is-small', text: '＋ ' + S.addPeriod, onclick: () => { rows.push({ from: '', to: '' }); state.render(); const d = $$('input[type=date]', box); d[d.length - 2].focus(); } })
            ]);
            if (name === 'holidays') {
                tools.append(el('button', { type: 'button', class: 'nuvs-btn is-ghost is-small', text: S.addXmas, onclick: () => {
                    let y = Number(today.slice(0, 4));
                    if (today > (y + 1) + '-01-03') y += 1;
                    const from = y + '-12-19', to = (y + 1) + '-01-03';
                    if (!rows.some(r => r.from === from)) rows.push({ from, to });
                    state.sync(); state.render();
                } }));
            }
            box.append(tools);
        };
        state.render();
    }
    mountRanges('terms'); mountRanges('holidays');
    const inRanges = (day, list) => list.some(r => r.from <= day && day <= (r.to || r.from));

    /* ---------- calendar preview ---------- */
    const calBox = $('[data-calendar]');
    let monthOffset = 0;
    function renderCalendar() {
        const terms = ranges.terms.rows.filter(ranges.terms.valid), holidays = ranges.holidays.rows.filter(ranges.holidays.valid);
        const base = new Date(Number(today.slice(0, 4)), Number(today.slice(5, 7)) - 1 + monthOffset, 1);
        const y = base.getFullYear(), m = base.getMonth();
        const first = (new Date(y, m, 1).getDay() + 6) % 7, days = new Date(y, m + 1, 0).getDate();
        const loc = cfg.locale;
        const title = new Intl.DateTimeFormat(loc, { month: 'long', year: 'numeric' }).format(base);
        const grid = el('div', { class: 'nuvs-cal' });
        for (let i = 0; i < 7; i++) grid.append(el('b', { text: new Intl.DateTimeFormat(loc, { weekday: 'short' }).format(new Date(2024, 0, 1 + i)) }));
        for (let i = 0; i < first; i++) grid.append(el('span', { class: 'is-blank' }));
        for (let d = 1; d <= days; d++) {
            const key = y + '-' + String(m + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
            const closed = inRanges(key, holidays), outside = terms.length && !inRanges(key, terms);
            grid.append(el('span', { class: 'nuvs-day' + (closed ? ' is-closed' : outside ? ' is-outside' : '') + (key < today ? ' is-past' : ''), text: String(d) }));
        }
        calBox.replaceChildren(
            el('div', { class: 'nuvs-calnav' }, [
                el('button', { type: 'button', class: 'nuvs-btn is-ghost is-small', 'aria-label': S.prev, text: '‹', onclick: () => { monthOffset--; renderCalendar(); } }),
                el('strong', { text: title }),
                el('button', { type: 'button', class: 'nuvs-btn is-ghost is-small', 'aria-label': S.next, text: '›', onclick: () => { monthOffset++; renderCalendar(); } })
            ]), grid,
            el('p', { class: 'nuvs-legend' }, [el('span', { class: 'nuvs-day', text: ' ' }), document.createTextNode(S.legendOpen + '  '), el('span', { class: 'nuvs-day is-closed', text: ' ' }), document.createTextNode(S.legendClosed + '  '), el('span', { class: 'nuvs-day is-outside', text: ' ' }), document.createTextNode(S.legendOutside)])
        );
    }

    /* ---------- email preview ---------- */
    const mailBox = $('[data-preview]'), mailFields = $$('[data-mail]');
    let lastMail = mailFields[0];
    const sampleDate = new Date(); sampleDate.setDate(sampleDate.getDate() + 7); sampleDate.setHours(10, 0, 0, 0);
    function renderMail() {
        const when = new Intl.DateTimeFormat(cfg.locale, { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }).format(sampleDate) + ' (' + cfg.zone + ')';
        const text = (lastMail ? lastMail.value : '').trim();
        const filled = text.split('{name}').join(S.sample).split('{appointment}').join(when).split('{guests}').join('2').split('{school}').join(cfg.business);
        mailBox.replaceChildren(
            el('div', { class: 'nuvs-mail-head', text: cfg.business || '🌼' }),
            el('div', { class: 'nuvs-mail-body' }, [el('p', { text: filled || S.previewEmpty, class: filled ? '' : 'is-empty' })])
        );
    }
    mailFields.forEach(t => {
        t.addEventListener('focus', () => { lastMail = t; renderMail(); });
        t.addEventListener('input', renderMail);
    });
    $$('[data-token]').forEach(btn => btn.addEventListener('click', () => {
        const t = lastMail; if (!t) return;
        const a = t.selectionStart || 0, b = t.selectionEnd || 0;
        t.value = t.value.slice(0, a) + btn.dataset.token + t.value.slice(b);
        t.focus(); t.setSelectionRange(a + btn.dataset.token.length, a + btn.dataset.token.length);
        renderMail();
    }));

    /* ---------- submit ---------- */
    form.addEventListener('submit', event => {
        errorBox.textContent = '';
        const name = form.elements.namedItem('title');
        if (!name.value.trim()) { event.preventDefault(); fail(S.needName, 'basics'); name.focus(); return; }
        const problem = fieldProblem();
        if (problem) { event.preventDefault(); fail(problem, 'form'); return; }
        for (const key of ['terms', 'holidays']) {
            if (ranges[key].rows.some(r => (r.from || r.to) && !ranges[key].valid(r))) { event.preventDefault(); fail(S.badRange, 'calendar'); return; }
        }
        syncFields(); ranges.terms.sync(); ranges.holidays.sync();
    });

    const start = window.location.hash.slice(1);
    show(['basics', 'form', 'calendar', 'emails'].indexOf(start) > -1 ? start : 'basics');
})();
