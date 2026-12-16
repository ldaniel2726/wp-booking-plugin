(() => {
    function attach(form) {
        const { service, date, time } = form.elements;
        const submit = form.querySelector('[type=submit]');
        const status = form.querySelector('[data-slot-status]');
        const retry = form.querySelector('[data-retry]');
        let request;

        function reset(message) {
            time.replaceChildren(new Option(message, ''));
            time.disabled = true;
            submit.disabled = true;
            status.textContent = message;
        }

        async function load() {
            if (request) request.abort();
            retry.hidden = true;
            if (!service.value || !date.value || !date.validity.valid) {
                reset('Válasszon szolgáltatást és dátumot.');
                return;
            }
            reset('Időpontok betöltése…');
            const controller = new AbortController();
            request = controller;
            try {
                const response = await fetch(booking_plugin_ajax_object.ajax_url, {
                    method: 'POST',
                    signal: controller.signal,
                    body: new URLSearchParams({
                        action: 'get_available_time_slots', service: service.value, date: date.value
                    })
                });
                const result = await response.json();
                if (controller.signal.aborted) return;
                if (!response.ok || !result.success || !Array.isArray(result.data)) throw new Error();
                if (!result.data.length) {
                    reset('Erre a napra nincs szabad időpont.');
                    return;
                }
                time.replaceChildren(new Option('Válasszon időpontot', ''));
                for (const slot of result.data) time.add(new Option(slot, slot));
                time.disabled = false;
                status.textContent = result.data.length + ' szabad időpont.';
            } catch {
                if (controller.signal.aborted) return;
                reset('Az időpontok betöltése nem sikerült.');
                retry.hidden = false;
            }
        }

        service.addEventListener('change', load);
        date.addEventListener('change', load);
        retry.addEventListener('click', load);
        time.addEventListener('change', () => {
            submit.disabled = !time.value;
            status.textContent = time.value
                ? service.selectedOptions[0].text + ' · ' + date.value + ' · ' + time.value
                : 'Válasszon időpontot.';
        });
        form.addEventListener('submit', event => {
            if (time.disabled || !time.value || submit.disabled) {
                event.preventDefault();
                return;
            }
            submit.disabled = true;
            status.textContent = 'Foglalás elküldése…';
        });
        window.addEventListener('pageshow', event => { if (event.persisted) load(); });
        load();
    }

    document.querySelectorAll('form[data-bp-form]').forEach(attach);
})();
