document.querySelectorAll('[data-hospital-clock]').forEach((clock) => {
    const serverTime = Date.parse(clock.dateTime);
    if (!Number.isFinite(serverTime)) return;

    const pageTime = performance.now();
    const options = { timeZone: clock.dataset.hospitalClock };
    const date = new Intl.DateTimeFormat('en-GB', { ...options, weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
    const time = new Intl.DateTimeFormat('en-NG', {
        ...options, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23', timeZoneName: 'short',
    });
    const calendar = new Intl.DateTimeFormat('en-GB', { ...options, year: 'numeric', month: '2-digit', day: '2-digit' });
    const limits = document.querySelectorAll('[data-clock-min-days], [data-clock-max-days]');
    let calendarDay;

    const tick = () => {
        const now = new Date(serverTime + performance.now() - pageTime);
        clock.dateTime = now.toISOString();
        clock.textContent = `${date.format(now)} · ${time.format(now)}`;
        const parts = Object.fromEntries(calendar.formatToParts(now).map(({ type, value }) => [type, value]));
        const day = `${parts.year}-${parts.month}-${parts.day}`;
        if (day === calendarDay) return;

        const offset = (days) => {
            const limit = new Date(`${day}T00:00:00Z`);
            limit.setUTCDate(limit.getUTCDate() + Number(days));
            return limit.toISOString().slice(0, 10);
        };
        limits.forEach((input) => {
            if (input.dataset.clockMinDays !== undefined) input.min = offset(input.dataset.clockMinDays);
            if (input.dataset.clockMaxDays !== undefined) input.max = offset(input.dataset.clockMaxDays);
            if (calendarDay && input.matches('[data-date]') && input.value && !input.validity.valid) {
                input.dispatchEvent(new Event('input'));
            }
        });
        calendarDay = day;
    };
    tick();
    setInterval(tick, 1000);
    document.addEventListener('visibilitychange', tick);
});

document.querySelectorAll('[data-report-range]').forEach((form) => {
    const from = form.elements.from;
    const to = form.elements.to;
    const update = () => { to.min = from.value; };
    from.addEventListener('input', update);
    update();
});

document.querySelectorAll('[data-menu]').forEach((button) => {
    const navigation = document.getElementById(button.getAttribute('aria-controls'));
    const label = button.querySelector('[data-menu-label]');
    const setExpanded = (expanded) => {
        button.setAttribute('aria-expanded', String(expanded));
        navigation.classList.toggle('open', expanded);
        if (label) label.textContent = expanded ? 'Close' : 'Menu';
    };
    button.addEventListener('click', () => setExpanded(button.getAttribute('aria-expanded') !== 'true'));
    navigation.parentElement.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
            setExpanded(false);
            button.focus();
        }
    });
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        const action = show ? 'Hide' : 'Show';
        input.type = show ? 'text' : 'password';
        button.textContent = action;
        button.setAttribute('aria-label', `${action} ${button.dataset.label}`);
    });
});

document.querySelectorAll('[data-booking]').forEach((form) => {
    const department = form.querySelector('[data-department]');
    const doctor = form.querySelector('[data-doctor]');
    const date = form.querySelector('[data-date]');
    const time = form.querySelector('[data-time]');
    const status = form.querySelector('[data-slot-status]');
    const doctors = doctor ? [...doctor.options].slice(1) : [];
    let pending;
    let selected = time.dataset.selected;

    function filterDoctors() {
        if (!doctor || !department) return;
        const previous = doctor.value;
        doctor.replaceChildren(new Option('Choose a doctor', ''), ...doctors.filter((option) => option.dataset.department === department.value));
        doctor.value = [...doctor.options].some((option) => option.value === previous) ? previous : '';
    }

    async function availability() {
        pending?.abort();
        const endpoint = doctor?.selectedOptions[0]?.dataset.slots || form.dataset.slots;
        time.replaceChildren(new Option('Choose a time', ''));
        time.disabled = true;
        if (doctor && doctors.length === 0) {
            status.textContent = 'No doctors are currently available for booking.';
            return;
        }
        if (!endpoint || !date.value) {
            status.textContent = doctor ? 'Choose a doctor and date to see available times.' : 'Choose a date to see available times.';
            return;
        }
        if (!date.validity.valid) {
            status.textContent = 'Choose an appointment date within the booking window.';
            return;
        }
        const controller = new AbortController();
        pending = controller;
        status.textContent = 'Checking available times…';
        try {
            const url = new URL(endpoint, window.location.href);
            url.searchParams.set('date', date.value);
            const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Availability request failed');
            const slots = await response.json();
            if (controller.signal.aborted) return;
            slots.forEach((slot) => time.add(new Option(slot, slot)));
            time.disabled = slots.length === 0;
            status.textContent = slots.length ? `Available times (${form.dataset.timezone}).` : 'No appointments are available on this date.';
            if (slots.includes(selected)) time.value = selected;
            selected = '';
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'Availability could not be loaded. Change the date to try again.';
        }
    }

    form.querySelectorAll('[data-continue]').forEach((link) => {
        link.addEventListener('click', () => {
            const url = new URL(link.href);
            url.searchParams.set('booking', '1');
            const options = { department: department?.value, doctor: doctor?.value, date: date.value, time: time.value };
            Object.entries(options).forEach(([key, value]) => {
                if (value) url.searchParams.set(key, value);
                else url.searchParams.delete(key);
            });
            link.href = url.href;
        });
    });

    department?.addEventListener('change', () => { filterDoctors(); availability(); });
    doctor?.addEventListener('change', availability);
    date.addEventListener('input', availability);
    filterDoctors();
    availability();
});

document.querySelectorAll('[data-items]').forEach((wrapper) => {
    const list = wrapper.querySelector('[data-item-list]');
    const template = wrapper.querySelector('template');
    const button = wrapper.querySelector('[data-add-item]');
    let index = Number(wrapper.dataset.nextIndex);
    button.addEventListener('click', () => {
        if (list.children.length >= Number(wrapper.dataset.limit)) return;
        const item = template.content.cloneNode(true);
        item.querySelectorAll('[name]').forEach((field) => { field.name = field.name.replace('__INDEX__', index); });
        list.append(item);
        index += 1;
        list.lastElementChild.querySelector('input')?.focus();
    });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-item]');
        if (button && list.children.length > 1) button.closest('[data-item]').remove();
    });
});

document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

document.querySelectorAll('[data-staff-role]').forEach((select) => {
    const form = select.closest('form');
    const update = () => {
        form.querySelectorAll('[data-staff-fields]').forEach((group) => {
            group.hidden = !group.dataset.staffFields.split(' ').includes(select.value);
            group.querySelectorAll('input,select,textarea').forEach((field) => { field.disabled = group.hidden; });
        });
    };
    select.addEventListener('change', update);
    update();
});
