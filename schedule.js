(function () {
    'use strict';

    document.querySelectorAll('.nuv-booking-ui').forEach(panel => {
        const toast = panel.querySelector('.nuv-toast');
        if (toast) {
            document.body.append(toast);
            window.setTimeout(() => toast.remove(), 5000);
        }
        if (!panel.classList.contains('nuv-dashboard') && panel.dataset.demo !== '1') return;
        const group = document.createElement('div');
        group.className = 'nuv-palette';
        group.setAttribute('role', 'group');
        group.setAttribute('aria-label', nuvBookingText.palette);
        ['Daisy', 'Lotus', 'Sky', 'Leaf'].forEach(name => {
            const button = document.createElement('button');
            button.type = 'button';
            button.title = nuvBookingText[name];
            button.dataset.color = name.toLowerCase();
            button.setAttribute('aria-label', nuvBookingText[name]);
            button.setAttribute('aria-pressed', String(name.toLowerCase() === (panel.dataset.palette || 'daisy')));
            button.addEventListener('click', () => {
                panel.dataset.palette = button.dataset.color;
                group.querySelectorAll('button').forEach(item =>
                    item.setAttribute('aria-pressed', String(item === button)));
            });
            group.append(button);
        });
        const host = panel.querySelector('.nuv-db-palette-host');
        if (host) {
            host.append(group);
            panel.addEventListener('click', event => {
                const open = event.target.closest('[data-drawer]');
                if (open) {
                    const dialog = document.getElementById(open.dataset.drawer);
                    if (dialog && panel.contains(dialog)) dialog.showModal();
                    return;
                }
                const dialog = event.target.closest('dialog');
                if (dialog && (event.target.closest('[data-close]') || event.target === dialog)) {
                    if (event.target === dialog && event.clientX >= dialog.getBoundingClientRect().left) return;
                    dialog.close();
                }
            });
            panel.addEventListener('change', event => {
                const select = event.target.closest('select.nuv-db-service');
                if (select && select.form.elements.action.value === 'nuvsb_tour_slot') {
                    select.form.elements.capacity.value = select.selectedOptions[0].dataset.capacity;
                }
            });
            return;
        }
        panel.prepend(group);
    });

    document.querySelectorAll('.nuv-visitor form.nuv-schedule').forEach(form => {
        const panel = form.closest('.nuv-visitor');
        const part = id => panel.querySelector('[data-v="' + id + '"]');
        const select = form.elements.slot;
        const guests = form.elements.guests;
        const limit = Number(guests.max);
        const empty = part('s-d').textContent;
        const days = new Map();
        const dateButtons = new Map();
        const timeButtons = new Map();
        let day = '';
        const labels = nuvBookingText;
        for (const item of select.options) {
            if (!item.value) continue;
            const key = item.dataset.key;
            if (!days.has(key)) days.set(key, []);
            days.get(key).push(item);
        }
        function node(tag, text) {
            const el = document.createElement(tag);
            if (text !== undefined) el.textContent = text;
            return el;
        }
        function choice(kind, callback) {
            const button = node('button');
            button.type = 'button';
            button.className = 'nuv-v-' + kind;
            button.addEventListener('click', callback);
            return button;
        }
        function remaining(n) {
            return n === 1 ? labels.oneLeft : n === 2 ? labels.twoLeft : labels.available.replace('%d', n);
        }
        function updateGuests() {
            const value = Number(guests.value);
            part('gm').disabled = value <= 1;
            part('gp').disabled = value >= Number(guests.max);
            part('s-g').textContent = guests.value || '—';
        }
        function selectSlot(value) {
            select.value = value;
            const slot = select.selectedOptions[0];
            guests.max = value ? Math.min(limit, Number(slot.dataset.count)) : limit;
            if (Number(guests.value) > Number(guests.max)) guests.value = guests.max;
            for (const [id, button] of timeButtons) button.setAttribute('aria-pressed', String(id === value));
            part('s-t').textContent = value ? slot.dataset.time : empty;
            part('s-t').classList.toggle('nuv-v-empty', !value);
            part('sm').classList.remove('nuv-v-on');
            select.dispatchEvent(new Event('change', { bubbles: true }));
            updateGuests();
        }
        function chooseDay(key, initial) {
            day = key;
            const slots = days.get(day);
            part('times').replaceChildren();
            part('times').hidden = false;
            form.querySelector('[data-time-head]').hidden = false;
            for (const [id, button] of dateButtons) button.setAttribute('aria-pressed', String(id === key));
            part('s-d').textContent = slots[0].dataset.date;
            part('s-d').classList.remove('nuv-v-empty');
            timeButtons.clear();
            for (const item of slots) {
                const info = item.dataset;
                const button = choice('time', () => selectSlot(item.value));
                const heading = node('b', info.time);
                heading.prepend(form.querySelector('.nuv-v-note svg').cloneNode(true));
                const bar = node('div');
                bar.className = 'nuv-v-bar';
                const fill = node('i');
                fill.style.width = Math.round(100 * (1 - Number(info.count) / Number(info.capacity))) + '%';
                bar.append(fill);
                button.append(heading, node('small', remaining(Number(info.count))), bar);
                timeButtons.set(item.value, button);
                part('times').append(button);
            }
            selectSlot(initial || (slots.length === 1 ? slots[0].value : ''));
        }
        for (const [key, items] of days) {
            const first = items[0].dataset;
            const button = choice('date', () => chooseDay(key));
            const n = items.reduce((sum, item) => sum + Number(item.dataset.count), 0);
            const badge = node('span', remaining(n));
            if (n <= 2) badge.className = 'nuv-v-low';
            button.append(node('small', first.weekday), node('b', first.day), node('small', first.month), badge);
            button.setAttribute('aria-pressed', 'false');
            dateButtons.set(key, button);
            part('dates').append(button);
        }
        const restored = select.selectedOptions[0];
        part('times').hidden = true;
        if (restored && restored.value) chooseDay(restored.dataset.key, restored.value);
        else if (days.size === 1) chooseDay(days.keys().next().value);
        form.querySelector('[data-native]').hidden = true;
        select.required = false;
        for (const [id, delta] of [['gm', -1], ['gp', 1]]) {
            part(id).addEventListener('click', () => {
                guests.value = Math.max(1, Math.min(Number(guests.max), (Number(guests.value) || 1) + delta));
                guests.dispatchEvent(new Event('input', { bubbles: true }));
            });
        }
        guests.addEventListener('input', updateGuests);
        updateGuests();
        const country = form.elements.phone_region;
        const refreshCountry = () => {
            for (const option of country.options) {
                if (!option.dataset.full) option.dataset.full = option.textContent;
                option.textContent = option.selected ? option.dataset.label : option.dataset.full;
            }
        };
        refreshCountry();
        country.addEventListener('change', refreshCountry);
        form.addEventListener('submit', event => {
            if (select.value) return;
            event.preventDefault();
            part('sm').textContent = labels.selectTime;
            part('sm').classList.add('nuv-v-on');
            (day ? part('times') : part('dates')).querySelector('button').focus();
        });
    });
})();
