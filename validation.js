(function () {
    'use strict';
    const cfg = window.nuvValidation;
    if (!cfg) return;
    const S = cfg.strings, R = cfg.rules, countries = cfg.countries;
    const byIso = {};
    countries.forEach(c => { byIso[c.iso] = c; });
    const typos = {
        'gmial.com': 'gmail.com', 'gmai.com': 'gmail.com', 'gamil.com': 'gmail.com', 'gmail.con': 'gmail.com', 'gmail.co': 'gmail.com',
        'hotmial.com': 'hotmail.com', 'hotmail.con': 'hotmail.com', 'hotmal.com': 'hotmail.com', 'outlok.com': 'outlook.com',
        'outlook.con': 'outlook.com', 'yaho.com': 'yahoo.com', 'yahoo.con': 'yahoo.com', 'iclod.com': 'icloud.com'
    };
    let uid = 0;

    function fmt(str) {
        const args = Array.prototype.slice.call(arguments, 1);
        let i = 0;
        return str.replace(/%(\d\$)?[sd]/g, () => String(args[i++]));
    }

    /* Mirrors nuvsb_tour_parse_phone() in validation.php */
    function parsePhone(input, selectedIso) {
        const rule = byIso[selectedIso];
        const raw = input.trim();
        if (!raw) return {empty:true};
        if (!rule) return {error:'code'};
        if (raw.length > 40 || !/^\+?[0-9 ().-]+$/.test(raw)) return {error:'chars'};
        let digits = raw.replace(/\D/g, '');
        const international = raw.startsWith('+') || digits.startsWith('00');
        if (international) {
            if (!raw.startsWith('+')) digits = digits.slice(2);
            if (!digits.startsWith(rule.code)) return {error:'code'};
            digits = digits.slice(rule.code.length);
        }
        const pattern = new RegExp('^(?:' + rule.pattern + ')$');
        if (!international && !pattern.test(digits) && rule.prefix) {
            const prefix = new RegExp('^(?:' + rule.prefix + ')');
            const match = digits.match(prefix);
            if (match && match[0]) digits = digits.replace(prefix, match.slice(1).some(v => v !== undefined) ? rule.transform : '');
        }
        if (rule.code.length + digits.length > 15 || !pattern.test(digits)) return {error:'length', iso:selectedIso};
        return {iso:selectedIso, national:digits, e164:'+' + rule.code + digits, pretty:'+' + rule.code + ' ' + (selectedIso === 'GB' && /^7\d{9}$/.test(digits) ? digits.slice(0, 4) + ' ' + digits.slice(4) : digits)};
    }

    const EMAIL = new RegExp('^(?:' + cfg.emailPattern + ')$');
    function checkEmail(value) {
        value = value.trim();
        if (!value) return { state: 'error', text: S.emailEmpty };
        if (value.length > 254 || value.indexOf('..') !== -1 || value.indexOf('@') > 64 || !/\.[a-z]{2,}$/i.test(value) || !EMAIL.test(value)) return { state: 'error', text: S.emailBad };
        const at = value.lastIndexOf('@'), domain = value.slice(at + 1).toLowerCase();
        if (typos[domain]) return { state: 'ok', suggest: value.slice(0, at + 1) + typos[domain] };
        return { state: 'ok' };
    }

    window.nuvVCore = { parsePhone: parsePhone, checkEmail: checkEmail };

    function mark(input, state, text) {
        const wrap = (input.closest('[data-nuv-field]') || input.closest('label')) || input.parentNode;
        wrap.classList.toggle('nuvv-error', state === 'error');
        wrap.classList.toggle('nuvv-valid', state === 'ok');
        input.setAttribute('aria-invalid', state === 'error' ? 'true' : 'false');
        let msg = wrap.querySelector(':scope > .nuvv-msg');
        if (!msg) {
            msg = document.createElement('span');
            msg.className = 'nuvv-msg';
            msg.id = 'nuvv-msg-' + (++uid);
            wrap.append(msg);
            input.setAttribute('aria-describedby', msg.id);
        }
        msg.replaceChildren();
        msg.hidden = !text;
        if (text) {
            msg.append(text);
            msg.dataset.type = state === 'error' ? 'error' : (state === 'warn' ? 'warn' : 'ok');
            msg.setAttribute('role', state === 'error' ? 'alert' : 'status');
        }
    }

    function setup(form) {
        form.noValidate = true;
        const field = n => form.elements.namedItem(n);
        const nameInput = field('name'), emailInput = field('email'), phoneInput = field('phone'), guestsInput = field('guests');
        const touched = new Set();
        const timers = new Map();
        let phoneSelect = null;

        const summary = document.createElement('p');
        summary.className = 'nuvv-summary';
        summary.setAttribute('role', 'alert');
        summary.hidden = true;
        form.prepend(summary);

        if (emailInput) { emailInput.setAttribute('autocapitalize', 'off'); emailInput.spellcheck = false; }

        if (phoneInput) {
            phoneSelect = field('phone_region');
            phoneSelect.className = 'nuvv-cc';
            phoneInput.setAttribute('inputmode', 'tel');
            phoneInput.setAttribute('autocomplete', 'tel-national');
            phoneInput.placeholder = S.phonePlaceholder;
            if (R.phoneRequired) {
                phoneInput.required = true;
                const label = phoneInput.closest('label');
                if (label && label.firstChild && label.firstChild.nodeType === 3) {
                    label.firstChild.nodeValue = label.firstChild.nodeValue.replace(/\s*\([^)]*\)\s*$/, '') + ' *';
                }
            }
            phoneSelect.addEventListener('change', () => { touched.add(phoneInput); check(phoneInput); });
        }

        const checks = {
            name: input => {
                const v = input.value.trim();
                return v.length >= 2 && v.length <= 100 && /\p{L}/u.test(v) ? { state: 'ok' } : { state: 'error', text: S.nameBad };
            },
            email: input => {
                const r = checkEmail(input.value);
                if (r.suggest) {
                    const node = document.createDocumentFragment();
                    node.append(fmt(S.emailSuggest, r.suggest) + ' ');
                    const use = document.createElement('button');
                    use.type = 'button';
                    use.textContent = S.useIt;
                    use.addEventListener('click', () => { input.value = r.suggest; check(input); input.focus(); });
                    node.append(use);
                    return { state: 'warn', text: node, valid: true };
                }
                return r;
            },
            phone: input => {
                const p = parsePhone(input.value, phoneSelect.value);
                if (p.empty) return R.phoneRequired ? { state: 'error', text: S.phoneRequired } : { state: '' };
                if (p.error === 'chars') return { state: 'error', text: S.phoneChars };
                if (p.error === 'code') return { state: 'error', text: S.phoneCode };
                if (p.error === 'length') {
                    const c = byIso[p.iso];
                    return { state: 'error', text: fmt(S.phoneLength, c.name, c.example) };
                }
                if (R.allowed.length && R.allowed.indexOf(p.iso) === -1) return { state: 'error', text: fmt(S.phoneCountry, byIso[p.iso].name) };
                if (phoneSelect.value !== p.iso && phoneSelect.querySelector('option[value="' + p.iso + '"]')) phoneSelect.value = p.iso;
                return { state: 'ok', text: byIso[p.iso].name + ' · ' + fmt(S.phonePreview, p.pretty) };
            },
            guests: input => {
                const n = Number(input.value);
                if (!Number.isInteger(n) || n < 1 || n > R.maxGuests) return { state: 'error', text: fmt(S.guestsBad, R.maxGuests) };
                const slot = field('slot'), choice = slot && slot.selectedOptions[0];
                const left = choice && choice.dataset.count ? Number(choice.dataset.count) : null;
                if (left !== null && n > left) return { state: 'error', text: fmt(S.guestsSlot, left) };
                return { state: 'ok' };
            }
        };

        function check(input) {
            const key = input.name;
            const r = checks[key](input);
            mark(input, r.state === 'warn' ? 'warn' : r.state, r.text || '');
            if (r.state === 'warn') (input.closest('[data-nuv-field]') || input.closest('label')).classList.add('nuvv-valid');
            return r.state === 'error' ? false : true;
        }

        [nameInput, emailInput, phoneInput, guestsInput].filter(Boolean).forEach(input => {
            input.addEventListener('blur', () => { touched.add(input); clearTimeout(timers.get(input)); check(input); });
            input.addEventListener('input', () => {
                if (input === phoneInput && /^(\+|00)/.test(input.value.trim())) {
                    const p = parsePhone(input.value, phoneSelect.value);
                    if (p.iso && phoneSelect.querySelector('option[value="' + p.iso + '"]')) phoneSelect.value = p.iso;
                }
                if (!input.value.trim() && !touched.has(input)) return;
                clearTimeout(timers.get(input));
                timers.set(input, setTimeout(() => { touched.add(input); check(input); }, 150));
            });
        });
        const slot = field('slot');
        if (slot && guestsInput) slot.addEventListener('change', () => { if (touched.has(guestsInput)) check(guestsInput); });

        form.querySelectorAll('input[type="checkbox"][required]').forEach(box => {
            box.addEventListener('change', () => mark(box, box.checked ? '' : 'error', box.checked ? '' : S.tick));
        });

        form.addEventListener('submit', event => {
            const bad = [];
            [nameInput, emailInput, phoneInput, guestsInput].filter(Boolean).forEach(input => {
                touched.add(input);
                if (!check(input)) bad.push(input);
            });
            form.querySelectorAll('input[type="checkbox"][required]').forEach(box => {
                if (!box.checked) { mark(box, 'error', S.tick); bad.push(box); }
            });
            if (bad.length) {
                event.preventDefault();
                summary.textContent = bad.length === 1 ? S.summaryOne : fmt(S.summaryMany, bad.length);
                summary.hidden = false;
                bad[0].focus();
            } else {
                summary.hidden = true;
                const p = phoneInput ? parsePhone(phoneInput.value, phoneSelect.value) : null;
                if (p && p.e164) phoneInput.value = p.e164;
            }
        }, true);

        /* Fallback: show what the server rejected after a redirect. */
        const params = new URLSearchParams(window.location.search);
        const errs = (params.get('nuvsb_errors') || '').split(',').filter(Boolean);
        const rule = params.get('nuvsb_rule');
        if (errs.length || rule) {
            errs.forEach(name => { const input = field(name); if (input) mark(input, 'error', S.serverField); });
            const ruleText = { notice: S.ruleNotice, advance: S.ruleAdvance, country: S.ruleCountry }[rule];
            if (ruleText) { summary.textContent = ruleText; summary.hidden = false; }
            params.delete('nuvsb_errors'); params.delete('nuvsb_rule');
            const query = params.toString();
            window.history.replaceState(null, '', window.location.pathname + (query ? '?' + query : '') + window.location.hash);
        }
    }

    document.querySelectorAll('form.nuv-schedule').forEach(setup);
})();
