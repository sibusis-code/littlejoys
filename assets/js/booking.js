/*
 * Booking form (frontend only).
 * Calculates the total, 40% deposit or full payment, validates input, then shows the
 * bank details and a pre-filled WhatsApp message with the booking reference.
 *
 * Backend phase: replace showConfirmation() with a POST to booking-submit.php,
 * which stores the booking in MySQL and returns the reference.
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
        curls: $('curls'),
        date: $('date'),
        time: $('time'),
        parentName: $('parentName'),
        phone: $('phone'),
        childName: $('childName'),
        childAge: $('childAge'),
        email: $('email'),
        notes: $('notes'),
        agree: $('agree'),
        lines: $('summaryLines'),
        total: $('sumTotal'),
        deposit: $('sumDeposit'),
        balance: $('sumBalance'),
        modal: $('confirmModal'),
    };

    const beadsAddOn = data.addOns.find((a) => a.id === 'beads') || { price: 0 };
    const curlsAddOn = data.addOns.find((a) => a.id === 'curls') || { price: 0 };

    const rand = (n) => 'R' + Math.round(n).toLocaleString('en-ZA').replace(/,/g, ' ');
    const pad = (n) => String(n).padStart(2, '0');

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
                group, name: style.name, length,
                lengthLabel: length ? data.lengths[length] : null,
                price: length ? style.prices[length] : null,
                prices: style.prices,
            };
        }
        const list = group === 'other' ? data.other : data.barber;
        const svc = list.find((s) => s.id === id);
        if (!svc) return null;
        return { group, name: svc.name, price: svc.price };
    }

    function allowsAddOns(sel) {
        return sel && (sel.group === 'hair' || /freehand/i.test(sel.name));
    }

    /* ---------- Summary ---------- */
    function calculate() {
        const sel = getSelection();
        const lines = [];
        let total = 0;

        if (sel) {
            const label = sel.lengthLabel ? `${sel.name} (${sel.lengthLabel})` : sel.name;
            if (sel.price != null) {
                lines.push([label, rand(sel.price)]);
                total += sel.price;
            } else {
                lines.push([label, 'choose length']);
            }

            if (allowsAddOns(sel)) {
                const packs = parseInt(el.beads.value, 10) || 0;
                if (packs > 0) {
                    lines.push([`Beads × ${packs}`, rand(packs * beadsAddOn.price)]);
                    total += packs * beadsAddOn.price;
                }
                if (el.curls.checked) {
                    lines.push(['Add curls', rand(curlsAddOn.price)]);
                    total += curlsAddOn.price;
                }
            }
        }

        const deposit = Math.ceil((total * data.deposit) / 100);
        const payInput = form.querySelector('input[name="payment"]:checked');
        const full = payInput && payInput.value === 'full';
        const due = full ? total : deposit;
        return { sel, lines, total, deposit, full, due, balance: total - due };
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

        const addOns = allowsAddOns(sel);
        el.addOnFields.hidden = !addOns;
        if (!addOns) {
            el.beads.value = '0';
            el.curls.checked = false;
        }
        clearError('service');
        renderSummary();
    }

    /* ---------- Date & time ---------- */
    function toISO(d) {
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    }

    const today = new Date();
    const maxDate = new Date();
    maxDate.setDate(today.getDate() + 90);
    el.date.min = toISO(today);
    el.date.max = toISO(maxDate);

    function buildTimes() {
        const value = el.date.value;
        el.time.innerHTML = '';
        if (!value) {
            el.time.disabled = true;
            el.time.appendChild(new Option('Pick a date first', ''));
            return;
        }
        const [y, m, d] = value.split('-').map(Number);
        const day = new Date(y, m - 1, d);
        const hours = data.hours[day.getDay()];
        if (!hours) {
            el.time.disabled = true;
            el.time.appendChild(new Option('Closed on this day', ''));
            return;
        }

        const toMin = (t) => { const [h, mm] = t.split(':').map(Number); return h * 60 + mm; };
        let start = toMin(hours.open);
        const last = toMin(hours.lastStart);

        // Same-day bookings: only slots at least 1 hour from now
        if (value === toISO(new Date())) {
            const now = new Date();
            const earliest = now.getHours() * 60 + now.getMinutes() + 60;
            while (start < earliest) start += 30;
        }

        el.time.appendChild(new Option('Select a time…', ''));
        let count = 0;
        for (let t = start; t <= last; t += 30) {
            const label = `${pad(Math.floor(t / 60))}:${pad(t % 60)}`;
            el.time.appendChild(new Option(label, label));
            count++;
        }
        if (!count) {
            el.time.innerHTML = '';
            el.time.appendChild(new Option('No slots left today', ''));
            el.time.disabled = true;
            return;
        }
        el.time.disabled = false;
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

    function normalisePhone(v) {
        let digits = v.replace(/\D/g, '');
        if (digits.startsWith('27')) digits = '0' + digits.slice(2);
        return digits;
    }

    function validate() {
        let ok = true;
        const fail = (id, msg) => { setError(id, msg); ok = false; };
        ['service', 'length', 'date', 'time', 'parentName', 'phone', 'childName', 'email', 'agree'].forEach(clearError);

        const sel = getSelection();
        if (!sel) fail('service', 'Please choose a service.');
        else if (sel.group === 'hair' && !sel.length) fail('length', 'Please choose a length.');

        if (!el.date.value) fail('date', 'Please choose a date.');
        else if (el.date.value < el.date.min) fail('date', 'Please choose a date from today onwards.');
        if (!el.time.value) fail('time', 'Please choose a time.');

        if (el.parentName.value.trim().length < 2) fail('parentName', 'Please enter your name.');
        if (!/^0[6-8]\d{8}$/.test(normalisePhone(el.phone.value))) fail('phone', 'Enter a valid SA cellphone number, e.g. 082 123 4567.');
        if (el.childName.value.trim().length < 2) fail('childName', "Please enter your child's name.");
        if (el.email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.email.value)) fail('email', 'Please enter a valid email address.');
        if (!el.agree.checked) fail('agree', 'Please confirm you understand the payment terms.');

        if (!ok) {
            const first = form.querySelector('.error:not(:empty)');
            if (first) first.closest('.field, fieldset').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
        return ok;
    }

    /* ---------- Confirmation ---------- */
    function makeRef(childName) {
        const d = new Date();
        const initials = childName.trim().split(/\s+/).map((w) => w[0]).join('').slice(0, 2).toUpperCase() || 'LJ';
        const rnd = Math.floor(100 + Math.random() * 900);
        return `LJ${pad(d.getDate())}${pad(d.getMonth() + 1)}${initials}${rnd}`;
    }

    function formatDate(iso) {
        const [y, m, d] = iso.split('-').map(Number);
        return new Date(y, m - 1, d).toLocaleDateString('en-ZA', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    }

    let lastFocus = null;

    function showConfirmation() {
        const c = calculate();
        const ref = makeRef(el.childName.value);
        const when = `${formatDate(el.date.value)} at ${el.time.value}`;

        $('confirmRef').textContent = ref;
        document.querySelectorAll('.ref-inline').forEach((n) => { n.textContent = ref; });
        $('confirmDeposit').textContent = rand(c.due);
        $('confirmDueLabel').textContent = c.full ? 'Pay in full' : `Pay ${data.deposit}% deposit`;
        $('confirmDueAmount').textContent = rand(c.due);

        const list = $('confirmLines');
        list.innerHTML = '';
        c.lines.forEach(([l, v]) => list.appendChild(lineItem(l, v)));
        list.appendChild(lineItem('When', when));
        list.appendChild(lineItem('Child', el.childName.value.trim() + (el.childAge.value ? ` (${el.childAge.value})` : '')));
        list.appendChild(lineItem('Total', rand(c.total)));

        const msg = [
            'Hi Little Joys, I would like to book:',
            '',
            `Reference: ${ref}`,
            ...c.lines.map(([l, v]) => `• ${l}: ${v}`),
            `Date: ${when}`,
            `Child: ${el.childName.value.trim()}${el.childAge.value ? ' (age ' + el.childAge.value + ')' : ''}`,
            `Parent: ${el.parentName.value.trim()}`,
            `Cell: ${el.phone.value.trim()}`,
            el.email.value ? `Email: ${el.email.value.trim()}` : null,
            el.notes.value.trim() ? `Notes: ${el.notes.value.trim()}` : null,
            '',
            `Total: ${rand(c.total)}`,
            c.full ? `Paying: full amount ${rand(c.due)}` : `Paying: ${data.deposit}% deposit ${rand(c.due)} (balance ${rand(c.balance)} at the salon)`,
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
    el.beads.addEventListener('change', renderSummary);
    form.querySelectorAll('input[name="payment"]').forEach((r) => r.addEventListener('change', renderSummary));
    el.curls.addEventListener('change', renderSummary);
    el.date.addEventListener('change', () => { clearError('date'); buildTimes(); });
    el.time.addEventListener('change', () => clearError('time'));
    ['parentName', 'phone', 'childName', 'email'].forEach((id) => $(id).addEventListener('input', () => clearError(id)));
    el.agree.addEventListener('change', () => clearError('agree'));

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        if (validate()) showConfirmation();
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
    buildTimes();
})();
