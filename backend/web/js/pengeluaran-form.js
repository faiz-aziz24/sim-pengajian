(() => {
    const dialog = document.querySelector('[data-expense-dialog]');
    let loading;
    let trigger;
    let saving = false;

    document.addEventListener('change', (event) => {
        const level = event.target.closest('[data-expense-form] select[name="tingkat_wilayah"]');
        if (!level) return;

        const form = level.form;
        form.querySelector('#wilayah-kas').value = level.selectedOptions[0]?.dataset.wilayah || '';
        const pos = form.elements.pos_infaq_id;
        const previous = pos.value;
        const options = Object.entries(JSON.parse(form.dataset.positions)[level.value] || {});
        const placeholder = options.length || !level.value ? 'Pilih pos' : 'Belum ada pos untuk tingkat kas ini';
        pos.replaceChildren(new Option(placeholder, ''), ...options.map(([id, label]) => new Option(label, id)));
        if (options.some(([id]) => id === previous)) pos.value = previous;
    });

    if (!dialog?.showModal) return;

    const content = dialog.querySelector('[data-expense-content]');
    const title = dialog.querySelector('#expense-dialog-title');
    const close = dialog.querySelector('[data-expense-close]');
    const success = document.querySelector('[data-expense-success]');
    const table = document.querySelector('[data-admin-table]');

    const modalUrl = (href) => {
        const url = new URL(href, location.href);
        url.searchParams.set('modal', '1');
        return url;
    };

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('a[data-expense-open]');
        if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        if (dialog.open) return;

        trigger = link;
        const request = new AbortController();
        loading = request;
        title.textContent = 'Pengeluaran Kas';
        content.innerHTML = '<p class="card-body mb-0" role="status">Memuat formulir…</p>';
        success.hidden = true;
        dialog.showModal();
        try {
            const response = await fetch(modalUrl(link.href), { signal: request.signal });
            if (response.redirected) {
                location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error();
            const template = document.createElement('template');
            template.innerHTML = await response.text();
            const form = template.content.querySelector('[data-expense-form]');
            if (!form) throw new Error();
            if (request.signal.aborted) return;
            title.textContent = form.dataset.title;
            content.replaceChildren(template.content);
            form.querySelector('select[name="tingkat_wilayah"], select[name="pos_infaq_id"]')?.focus();
        } catch (error) {
            if (!request.signal.aborted) {
                content.innerHTML = '<p class="card-body mb-0" role="alert">Formulir gagal dimuat. Tutup dan coba lagi.</p>';
            }
        }
    });

    dialog.addEventListener('click', (event) => {
        if (!saving && event.target.closest('[data-expense-close]')) dialog.close();
    });
    dialog.addEventListener('cancel', (event) => {
        if (saving) event.preventDefault();
    });
    dialog.addEventListener('close', () => {
        loading?.abort();
        content.replaceChildren();
        trigger?.focus();
    });

    dialog.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-expense-form]');
        if (!form) return;
        event.preventDefault();
        if (saving) return;
        const submit = form.querySelector('[type="submit"]');
        const cancel = form.querySelector('[data-expense-close]');
        const feedback = form.querySelector('[data-expense-error]');
        saving = close.disabled = submit.disabled = cancel.disabled = true;
        feedback.hidden = true;
        try {
            const response = await fetch(modalUrl(form.action), {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });
            if (response.redirected) {
                location.assign(response.url);
                return;
            }
            if (response.status === 422) throw new Error((await response.json()).message);
            if (!response.ok) throw new Error();
            const json = await response.json();

            success.textContent = json.message;
            success.hidden = false;
            trigger = document.querySelector('a[data-expense-open]') || trigger;
            dialog.close();
            if (window.DataTable?.isDataTable(table)) {
                new DataTable.Api(table).ajax.reload(null, false);
            }
        } catch (error) {
            feedback.textContent = error.message || 'Pengeluaran gagal disimpan. Periksa sesi dan coba lagi.';
            feedback.hidden = false;
            feedback.focus();
        } finally {
            saving = close.disabled = submit.disabled = cancel.disabled = false;
        }
    });
})();
