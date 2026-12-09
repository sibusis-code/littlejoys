/*
 * Booking form.
 * - Works out the total, deposit and estimated time from the service and extras.
 * - Online mode (database set up): shows which stylists are fully booked on the chosen date
 *   and their free times (api/availability.php), and saves the booking (api/book.php),
 *   which holds the stylist's time until the salon confirms or cancels it.
 * - Offline mode (no database, or the server can't be reached): same form, times from the
 *   opening hours, booking sent on WhatsApp only.
 * Either way the client gets the bank details and a pre-filled WhatsApp message.
 */
(function () {
    'use strict';

    const form = document.getElementById('bookingForm');
    const dataEl = document.getElementById('bookingData');
    if (!form || !dataEl) return; // not on this page

    let data;
    try {
        data = JSON.parse(dataEl.textContent);
    } catch (e) {
        return;
    }

    const $ = (id) => document.getElementById(id);
    const el = {
        service: $('service'),
        lengthField: $('lengthField'),
        addOnFields: $('addOnFields'),
        beads: $('beads'),
        date: $('date'),
        staffPicker: $('staffPicker'),
        time: $('time'),
        parentName: $('parentName'),
        phone: $('phone'),
        childName: $('childName'),
        childAge: $('childAge'),
        email: $('email'),
        notes: $('notes'),
        agree: $('agree'),
        website: $('website'),
        submit: $('submitBtn'),
        lines: $('summaryLines'),
        total: $('sumTotal'),
        deposit: $('sumDeposit'),
        balance: $('sumBalance'),
        modal: $('confirmModal'),
    };
    const extraBoxes = Array.from(form.querySelectorAll('[data-extra]'));

    const rand = (n) => 'R' + Math.round(n).toLocaleString('en-ZA').replace(/,/g, ' ');
    const pad = (n) => String(n).padStart(2, '0');
    const toMin = (t) => { const [h, m] = t.split(':').map(Number); return h * 60 + m; };
    const toTime = (m) => `${pad(Math.floor(m / 60))}:${pad(m % 60)}`;

    function durationLabel(minutes) {
        const h = Math.floor(minutes / 60);
        const m = minutes % 60;
        if (!h) return `${m} min`;
        if (!m) return h === 1 ? '1 hour' : `${h} hours`;
        return `${h}h${pad(m)}`;
    }

    /* ---------- Service lookup ---------- */
    function getSelection() {
        const value = el.service.value;
        if (!value) return null;
        const [group, id] = value.split(':');

        if (group === 'hair') {
            const style = data.hairstyles.find((s) => s.id === id);
            if (!style) return null;
            const lengthInput = form.querySelector('input[name="length"]:checked');
            const length = lengthInput ? lengthInput.value : null;
            return {
                group, id, name: style.name, length, role: 'stylist', extrasOk: true,
                lengthLabel: length ? data.lengths[length] : null,
                price: length ? style.prices[length] : null,
                prices: style.prices,
                minutes: style.minutes,
            };
        }
        const list = group === 'other' ? data.other : data.barber;
        const svc = list.find((s) => s.id === id);
        if (!svc) return null;
        return {
            group, id, name: svc.name, price: svc.price, minutes: svc.minutes,
            role: group === 'barber' ? 'barber' : 'stylist',
            extrasOk: !!svc.extras,
        };
    }

    function chosenExtras(sel) {
        if (!sel || !sel.extrasOk) return { beads: 0, ids: [] };
        return {
            beads: parseInt(el.beads.value, 10) || 0,
            ids: extraBoxes.filter((b) => b.checked).map((b) => b.value),
        };
    }

    /* ---------- Summary ---------- */
    function calculate() {
        const sel = getSelection();
        const lines = [];
        let total = 0;
        let minutes = 0;

        if (sel) {
            minutes = sel.minutes;
            const label = sel.lengthLabel ? `${sel.name} (${sel.lengthLabel})` : sel.name;
            if (sel.price != null) {
                lines.push([label, rand(sel.price)]);
                total += sel.price;
            } else {
                lines.push([label, 'choose length']);
            }

            const ex = chosenExtras(sel);
            data.addOns.forEach((a) => {
                if (a.qty) {
                    if (a.id === 'beads' && ex.beads > 0) {
                        lines.push([`${a.name} × ${ex.beads}`, rand(ex.beads * a.price)]);
                        total += ex.beads * a.price;
                        minutes += a.minutes;
                    }
                } else if (ex.ids.includes(a.id)) {
                    lines.push([a.name, rand(a.price)]);
                    total += a.price;
                    minutes += a.minutes;
                }
            });
        }

        const deposit = Math.ceil((total * data.deposit) / 100);
        const payInput = form.querySelector('input[name="payment"]:checked');
        const full = payInput && payInput.value === 'full';
        const due = full ? total : deposit;
        return { sel, lines, total, deposit, full, due, balance: total - due, minutes };
    }

    function renderSummary() {
        const c = calculate();
        el.lines.innerHTML = '';
        if (!c.lines.length) {
            const li = document.createElement('li');
            li.className = 'muted';
            li.textContent = 'Choose a service to see your total.';
            el.lines.appendChild(li);
        } else {
            c.lines.forEach(([label, value]) => el.lines.appendChild(lineItem(label, value)));
            el.lines.appendChild(lineItem('Estimated time', 'about ' + durationLabel(c.minutes)));
        }
        el.total.textContent = rand(c.total);
        el.deposit.textContent = rand(c.due);
        el.balance.textContent = rand(c.balance);
        const dueLabel = $('sumDueLabel');
        if (dueLabel) dueLabel.textContent = c.full ? 'Pay now (full amount)' : `Pay now (${data.deposit}% deposit)`;
        const pd = form.querySelector('[data-pay="deposit"]');
        const pf = form.querySelector('[data-pay="full"]');
        if (pd) pd.textContent = rand(c.deposit);
        if (pf) pf.textContent = rand(c.total);
    }

    function lineItem(label, value) {
        const li = document.createElement('li');
        const a = document.createElement('span');
        const b = document.createElement('span');
        a.textContent = label;
        b.textContent = value;
        li.append(a, b);
        return li;
    }

    /* ---------- Service change ---------- */
    function onServiceChange() {
        const sel = getSelection();
        const isHair = sel && sel.group === 'hair';

        el.lengthField.hidden = !isHair;
        if (isHair) {
            Object.entries(sel.prices).forEach(([key, price]) => {
                const tag = form.querySelector(`[data-length-price="${key}"]`);
                if (tag) tag.textContent = '· ' + rand(price);
            });
        } else {
            form.querySelectorAll('input[name="length"]').forEach((r) => { r.checked = false; });
        }

        const extrasOk = !!(sel && sel.extrasOk);
        el.addOnFields.hidden = !extrasOk;
        if (!extrasOk) {
            el.beads.value = '0';
            extraBoxes.forEach((b) => { b.checked = false; });
        }
        clearError('service');
        renderSummary();
        refreshAvailability();
    }

    /* ---------- Date, stylist & time ---------- */
    function toISO(d) {
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    const today = new Date();
    const maxDate = new Date();
    maxDate.setDate(today.getDate() + (data.maxDays || 90));
    el.date.min = toISO(today);
    el.date.max = toISO(maxDate);

    // Current availability: { role, closed, staff: [{ id, name, times: ['09:00', …], fullyBooked, live }] }
    let avail = null;
    let availRequest = 0;

    /** Start times from the opening hours alone (offline mode: bookings unknown) */
    function localTimes(dateISO, minutes) {
        const [y, m, d] = dateISO.split('-').map(Number);
        const hours = data.hours[new Date(y, m - 1, d).getDay()];
        if (!hours) return null; // closed
        const step = data.slotMinutes || 30;
        let start = toMin(hours[0]);
        const close = toMin(hours[1]);
        if (dateISO === toISO(new Date())) {
            const now = new Date();
            const earliest = now.getHours() * 60 + now.getMinutes() + (data.minNotice || 60);
            while (start < earliest) start += step;
        }
        const times = [];
        for (let t = start; t + minutes <= close; t += step) times.push(toTime(t));
        return times;
    }

    function localAvailability(sel, dateISO, minutes) {
        const times = localTimes(dateISO, minutes);
        return {
            role: sel.role,
            closed: times === null,
            staff: data.staff[sel.role].map((s) => ({ id: s.id, name: s.name, times: times || [], fullyBooked: false, live: false })),
        };
    }

    async function refreshAvailability() {
        const sel = getSelection();
        const dateISO = el.date.value;
        const request = ++availRequest;

        if (!sel || !dateISO) {
            avail = null;
            renderStaff(sel ? 'Choose a date to see who is available.' : 'Choose a service and date to see who is available.');
            return;
        }

        const { minutes } = calculate();
        if (!data.online) {
            avail = localAvailability(sel, dateISO, minutes);
            renderStaff();
            return;
        }

        renderStaff('Checking availability…');
        const ex = chosenExtras(sel);
        const params = new URLSearchParams({
            date: dateISO, service: `${sel.group}:${sel.id}`, length: sel.length || '',
            beads: String(ex.beads), extras: ex.ids.join(','),
        });
        try {
            const res = await fetch(`api/availability.php?${params}`, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            if (request !== availRequest) return; // a newer request is on its way
            if (json.enabled === false) {
                data.online = false;
                avail = localAvailability(sel, dateISO, minutes);
            } else if (json.error) {
                avail = null;
                renderStaff(json.error);
                return;
            } else {
                avail = {
                    role: json.role,
                    closed: json.closed,
                    staff: json.staff.map((s) => ({ ...s, live: true })),
                };
            }
        } catch (e) {
            if (request !== availRequest) return;
            avail = localAvailability(sel, dateISO, minutes); // can't reach the server: show opening hours
        }
        renderStaff();
    }

    function selectedStaff() {
        const r = el.staffPicker.querySelector('input[name="stylist"]:checked');
        return r ? r.value : '';
    }

    function renderStaff(message) {
        const previous = selectedStaff();
        el.staffPicker.innerHTML = '';

        if (message || !avail) {
            const p = document.createElement('p');
            p.className = 'muted';
            p.textContent = message || 'Choose a service and date to see who is available.';
            el.staffPicker.appendChild(p);
            renderTimes();
            return;
        }
        if (avail.closed) {
            const p = document.createElement('p');
            p.className = 'muted';
            p.textContent = "We're closed on this day. Please choose another date.";
            el.staffPicker.appendChild(p);
            renderTimes();
            return;
        }

        const cards = [];
        const free = avail.staff.filter((s) => !s.fullyBooked && s.times.length);
        if (avail.staff.length > 1) {
            const any = new Set(free.flatMap((s) => s.times));
            cards.push({
                id: 'any', name: 'Any available',
                status: free.length ? `${free.length} of ${avail.staff.length} stylists free` : 'Everyone is fully booked',
                full: !free.length,
            });
            if (!any.size) cards[0].full = true;
        }
        avail.staff.forEach((s) => {
            const full = s.fullyBooked || !s.times.length;
            let status;
            if (full) status = s.live ? 'Fully booked' : 'No times left';
            else if (s.live) status = `${s.times.length} time${s.times.length === 1 ? '' : 's'} free · from ${s.times[0]}`;
            else status = avail.role === 'barber' ? 'Our barber' : 'Stylist';
            cards.push({ id: s.id, name: s.name, status, full });
        });

        cards.forEach((c) => {
            const label = document.createElement('label');
            label.className = 'staff-card' + (c.full ? ' is-full' : '');
            const input = document.createElement('input');
            input.type = 'radio';
            input.name = 'stylist';
            input.value = c.id;
            input.disabled = c.full;
            const box = document.createElement('span');
            const name = document.createElement('strong');
            name.textContent = c.name;
            const status = document.createElement('small');
            status.textContent = c.status;
            box.append(name, status);
            label.append(input, box);
            el.staffPicker.appendChild(label);
            input.addEventListener('change', () => { clearError('stylist'); renderTimes(); });
        });

        // Keep the previous choice if it's still possible; otherwise preselect when there's one option
        const keep = el.staffPicker.querySelector(`input[value="${CSS.escape(previous)}"]:not(:disabled)`);
        const enabled = el.staffPicker.querySelectorAll('input:not(:disabled)');
        if (keep) keep.checked = true;
        else if (avail.staff.length === 1 && enabled.length === 1) enabled[0].checked = true;

        if (!enabled.length) {
            const p = document.createElement('p');
            p.className = 'staff-note';
            p.textContent = 'Fully booked on this day for this service. Please try another date.';
            el.staffPicker.appendChild(p);
        }
        renderTimes();
    }

    function renderTimes() {
        const previous = el.time.value;
        el.time.innerHTML = '';
        const staffId = selectedStaff();

        if (!avail || avail.closed || !staffId) {
            el.time.disabled = true;
            el.time.appendChild(new Option(avail && !avail.closed ? 'Choose a stylist first' : 'Pick a date first', ''));
            return;
        }

        let times;
        if (staffId === 'any') {
            times = Array.from(new Set(avail.staff.flatMap((s) => s.times))).sort();
        } else {
            const s = avail.staff.find((x) => x.id === staffId);
            times = s ? s.times : [];
        }
        if (!times.length) {
            el.time.disabled = true;
            el.time.appendChild(new Option('No times left on this day', ''));
            return;
        }
        el.time.appendChild(new Option('Select a time…', ''));
        const { minutes } = calculate();
        times.forEach((t) => el.time.appendChild(new Option(`${t} – ${toTime(toMin(t) + minutes)}`, t)));
        el.time.disabled = false;
        if (times.includes(previous)) el.time.value = previous;
    }

    /* ---------- Validation ---------- */
    function setError(id, msg) {
        const p = form.querySelector(`[data-error-for="${id}"]`);
        if (p) p.textContent = msg;
        const input = $(id);
        if (input) input.classList.add('invalid');
    }
    function clearError(id) {
        const p = form.querySelector(`[data-error-for="${id}"]`);
        if (p) p.textContent = '';
        const input = $(id);
        if (input) input.classList.remove('invalid');
    }
    function scrollToFirstError() {
        const first = form.querySelector('.error:not(:empty)');
        if (first) (first.closest('.field, fieldset') || first).scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function normalisePhone(v) {
        let digits = v.replace(/\D/g, '');
        if (digits.startsWith('27')) digits = '0' + digits.slice(2);
        return digits;
    }

    function validate() {
        let ok = true;
        const fail = (id, msg) => { setError(id, msg); ok = false; };
        ['service', 'length', 'date', 'stylist', 'time', 'parentName', 'phone', 'childName', 'email', 'agree', 'form'].forEach(clearError);

        const sel = getSelection();
        if (!sel) fail('service', 'Please choose a service.');
        else if (sel.group === 'hair' && !sel.length) fail('length', 'Please choose a length.');

        if (!el.date.value) fail('date', 'Please choose a date.');
        else if (el.date.value < el.date.min) fail('date', 'Please choose a date from today onwards.');
        if (el.date.value && sel && !selectedStaff()) fail('stylist', 'Please choose a stylist.');
        if (!el.time.value) fail('time', 'Please choose a time.');

        if (el.parentName.value.trim().length < 2) fail('parentName', 'Please enter your name.');
        if (!/^0[6-8]\d{8}$/.test(normalisePhone(el.phone.value))) fail('phone', 'Enter a valid SA cellphone number, e.g. 082 123 4567.');
        if (el.childName.value.trim().length < 2) fail('childName', "Please enter your child's name.");
        if (el.email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.email.value)) fail('email', 'Please enter a valid email address.');
        if (!el.agree.checked) fail('agree', 'Please confirm you understand the payment terms.');

        if (!ok) scrollToFirstError();
        return ok;
    }

    /* ---------- Submitting ---------- */
    function payload() {
        const sel = getSelection();
        const ex = chosenExtras(sel);
        const payInput = form.querySelector('input[name="payment"]:checked');
        return {
            service: `${sel.group}:${sel.id}`,
            length: sel.length || '',
            beads: ex.beads,
            extras: ex.ids,
            date: el.date.value,
            time: el.time.value,
            stylist: selectedStaff(),
            payment: payInput ? payInput.value : 'deposit',
            parent_name: el.parentName.value.trim(),
            phone: el.phone.value.trim(),
            child_name: el.childName.value.trim(),
            child_age: el.childAge.value,
            email: el.email.value.trim(),
            notes: el.notes.value.trim(),
            agree: el.agree.checked,
            website: el.website ? el.website.value : '',
        };
    }

    function staffName(id) {
        if (!avail) return '';
        const s = avail.staff.find((x) => x.id === id);
        return s ? s.name : '';
    }

    /** Booking without the database: everything stays in the browser and goes on WhatsApp */
    function confirmOffline() {
        const c = calculate();
        const id = selectedStaff();
        showConfirmation({
            ref: makeRef(el.childName.value),
            lines: c.lines,
            staff: id === 'any' ? 'Any available' : staffName(id),
            time: el.time.value,
            end: toTime(toMin(el.time.value) + c.minutes),
            minutes: c.minutes,
            total: c.total, due: c.due, balance: c.balance, full: c.full,
            held: false,
        });
    }

    async function submitBooking() {
        if (!data.online) {
            confirmOffline();
            return;
        }
        el.submit.disabled = true;
        const label = el.submit.textContent;
        el.submit.textContent = 'Sending…';
        try {
            const res = await fetch('api/book.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify(payload()),
            });
            const json = await res.json().catch(() => ({}));

            if (res.ok && json.ok) {
                showConfirmation({
                    ref: json.ref,
                    lines: json.lines.map(([l, v]) => [l, rand(v)]),
                    staff: json.staff,
                    time: json.time,
                    end: json.end,
                    minutes: json.minutes,
                    total: json.total, due: json.due, balance: json.balance, full: json.payment === 'full',
                    held: true,
                });
                refreshAvailability(); // their slot is now taken
                return;
            }
            if (json.enabled === false) {
                data.online = false;
                confirmOffline();
                return;
            }
            if (res.status === 409) refreshAvailability();
            setError(json.field || 'form', json.error || 'Something went wrong. Please try again or WhatsApp us.');
            scrollToFirstError();
        } catch (e) {
            setError('form', "We couldn't reach the booking system. Please check your connection and try again, or WhatsApp us.");
        } finally {
            el.submit.disabled = false;
            el.submit.textContent = label;
        }
    }

    /* ---------- Confirmation ---------- */
    function makeRef(childName) {
        const d = new Date();
        const initials = childName.trim().split(/\s+/).map((w) => (w.match(/[A-Za-z]/) || [''])[0]).join('').slice(0, 2).toUpperCase() || 'LJ';
        const rnd = Math.floor(100 + Math.random() * 900);
        return `LJ${pad(d.getDate())}${pad(d.getMonth() + 1)}${initials}${rnd}`;
    }

    function formatDate(iso) {
        const [y, m, d] = iso.split('-').map(Number);
        return new Date(y, m - 1, d).toLocaleDateString('en-ZA', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }

    let lastFocus = null;

    function showConfirmation(b) {
        const when = `${formatDate(el.date.value)} at ${b.time} (about ${durationLabel(b.minutes)}, until ±${b.end})`;

        $('confirmRef').textContent = b.ref;
        document.querySelectorAll('.ref-inline').forEach((n) => { n.textContent = b.ref; });
        $('confirmDeposit').textContent = rand(b.due);
        $('confirmDueLabel').textContent = b.full ? 'Pay in full' : `Pay ${data.deposit}% deposit`;
        $('confirmDueAmount').textContent = rand(b.due);

        const list = $('confirmLines');
        list.innerHTML = '';
        b.lines.forEach(([l, v]) => list.appendChild(lineItem(l, v)));
        if (b.staff) list.appendChild(lineItem('Stylist', b.staff));
        list.appendChild(lineItem('Date', formatDate(el.date.value)));
        list.appendChild(lineItem('Time', `${b.time} – ±${b.end} (about ${durationLabel(b.minutes)})`));
        list.appendChild(lineItem('Child', el.childName.value.trim() + (el.childAge.value ? ` (${el.childAge.value})` : '')));
        list.appendChild(lineItem('Total', rand(b.total)));

        const note = $('confirmNote');
        if (note) {
            note.hidden = !b.held;
            note.textContent = b.held ? `We're holding this time with ${b.staff} for you. It's confirmed once your payment reflects.` : '';
        }

        const msg = [
            'Hi Little Joys, I would like to book:',
            '',
            `Reference: ${b.ref}`,
            ...b.lines.map(([l, v]) => `• ${l}: ${v}`),
            b.staff ? `Stylist: ${b.staff}` : null,
            `Date: ${when}`,
            `Child: ${el.childName.value.trim()}${el.childAge.value ? ' (age ' + el.childAge.value + ')' : ''}`,
            `Parent: ${el.parentName.value.trim()}`,
            `Cell: ${el.phone.value.trim()}`,
            el.email.value ? `Email: ${el.email.value.trim()}` : null,
            el.notes.value.trim() ? `Notes: ${el.notes.value.trim()}` : null,
            '',
            `Total: ${rand(b.total)}`,
            b.full ? `Paying: full amount ${rand(b.due)}` : `Paying: ${data.deposit}% deposit ${rand(b.due)} (balance ${rand(b.balance)} at the salon)`,
            '',
            'I will attach my proof of payment.',
        ].filter((x) => x !== null).join('\n');

        $('confirmWhatsApp').href = `https://wa.me/${data.whatsapp}?text=${encodeURIComponent(msg)}`;

        lastFocus = document.activeElement;
        el.modal.hidden = false;
        document.body.classList.add('modal-open');
        const closeBtn = el.modal.querySelector('.modal-close');
        if (closeBtn) closeBtn.focus();
    }

    function closeModal() {
        el.modal.hidden = true;
        document.body.classList.remove('modal-open');
        if (lastFocus) lastFocus.focus();
    }

    /* ---------- Events ---------- */
    el.service.addEventListener('change', onServiceChange);
    form.querySelectorAll('input[name="length"]').forEach((r) => r.addEventListener('change', () => { clearError('length'); renderSummary(); }));
    const onExtrasChange = () => { renderSummary(); refreshAvailability(); };
    el.beads.addEventListener('change', onExtrasChange);
    extraBoxes.forEach((b) => b.addEventListener('change', onExtrasChange));
    form.querySelectorAll('input[name="payment"]').forEach((r) => r.addEventListener('change', renderSummary));
    el.date.addEventListener('change', () => { clearError('date'); refreshAvailability(); });
    el.time.addEventListener('change', () => clearError('time'));
    ['parentName', 'phone', 'childName', 'email'].forEach((id) => $(id).addEventListener('input', () => clearError(id)));
    el.agree.addEventListener('change', () => clearError('agree'));

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (validate()) submitBooking();
    });

    if (el.modal) {
        el.modal.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', closeModal));
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !el.modal.hidden) closeModal(); });
    }

    document.querySelectorAll('.copy-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const text = btn.getAttribute('data-copy') || '';
            const done = () => {
                btn.textContent = 'Copied';
                btn.classList.add('copied');
                setTimeout(() => { btn.textContent = 'Copy'; btn.classList.remove('copied'); }, 1800);
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(() => {});
            }
        });
    });

    // Pre-select a service from ?service=hair:knotless
    const pre = new URLSearchParams(window.location.search).get('service');
    if (pre && el.service.querySelector(`option[value="${CSS.escape(pre)}"]`)) {
        el.service.value = pre;
    }
    onServiceChange();
})();
