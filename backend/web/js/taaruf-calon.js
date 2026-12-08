(() => {
    const $ = window.jQuery;
    if (!$?.fn?.select2) return;

    const fields = [...document.querySelectorAll('[data-taaruf-calon]')];
    const panel = document.querySelector('[data-taaruf-panel]');
    for (const field of fields) {
        const counterpart = fields.find((candidate) => candidate !== field);
        let nextOffset = 0;
        $(field).select2({
            width: '100%',
            placeholder: 'Cari nama atau kelompok',
            allowClear: true,
            templateResult: (option) => option.kecocokan ? `${option.text} · ${option.kecocokan}` : option.text,
            ajax: {
                url: field.dataset.taarufCalon,
                dataType: 'json',
                delay: 250,
                data: ({ term, page }) => ({
                    term: term ?? '',
                    offset: page > 1 ? nextOffset : 0,
                    pasangan: counterpart?.value ?? '',
                }),
                processResults: (data) => {
                    nextOffset = data.nextOffset;
                    return data;
                },
            },
            language: {
                searching: () => 'Mencari calon…',
                noResults: () => 'Calon tidak ditemukan',
                errorLoading: () => 'Daftar calon gagal dimuat',
                loadingMore: () => 'Memuat calon lainnya…',
            },
        });
        $(counterpart).on('change', () => {
            nextOffset = 0;
            $(field).select2('close');
        });
    }

    if (!panel) return;
    const rows = panel.querySelector('tbody');
    const more = panel.querySelector('[data-taaruf-more]');
    const status = panel.querySelector('[data-taaruf-panel-status]');
    const heading = panel.querySelector('[data-taaruf-list-title]');
    let anchor = fields.find((field) => field.value);
    let activeRequest;

    async function load(append) {
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        const url = new URL(panel.dataset.source, window.location.href);
        url.searchParams.set('offset', append ? more.dataset.taarufMore : '0');
        if (anchor) {
            url.searchParams.set('pasangan', anchor.value);
            const partnerGender = fields.find((field) => field !== anchor).dataset.gender;
            url.searchParams.set('gender', partnerGender);
        }
        heading.textContent = anchor ? 'Calon Pasangan' : 'Daftar Calon';
        more.disabled = true;
        if (!append) {
            rows.replaceChildren();
            more.dataset.taarufMore = '';
            more.hidden = true;
        }
        status.textContent = 'Memuat calon…';
        status.hidden = false;
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok) throw Error();
            const page = await response.json();
            if (activeRequest !== request) return;
            rows.insertAdjacentHTML('beforeend', page.html);
            more.dataset.taarufMore = page.nextOffset ?? '';
            more.hidden = page.nextOffset === null;
            more.textContent = 'Muat Calon Berikutnya';
            status.textContent = 'Belum ada calon yang tersedia.';
            status.hidden = rows.children.length > 0;
        } catch {
            if (!request.signal.aborted) {
                status.textContent = 'Daftar calon belum dapat dimuat.';
                more.textContent = 'Muat Ulang Daftar';
                more.hidden = false;
            }
        } finally {
            if (activeRequest === request) more.disabled = false;
        }
    }

    $(fields).on('change', (event) => {
        const oldAnchor = anchor;
        if (!anchor?.value) anchor = fields.find((field) => field.value);
        if (anchor !== oldAnchor || anchor === event.target) load(false);
    });
    more.addEventListener('click', () => load(more.dataset.taarufMore !== ''));
    rows.addEventListener('click', (event) => {
        const button = event.target.closest('[data-taaruf-pick]');
        if (!button) return;
        const field = fields.find((select) => select.dataset.gender === button.dataset.gender);
        const counterpart = fields.find((select) => select !== field);
        const id = button.dataset.taarufPick;
        if (![...field.options].some((option) => option.value === id)) {
            field.add(new Option(button.dataset.label, id));
        }
        $(field).val(id).trigger('change');
        if (!counterpart.value) $(counterpart).select2('open');
    });
})();
