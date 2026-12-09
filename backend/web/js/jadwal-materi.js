(() => {
    const form = document.querySelector('#jadwal-pengajian');
    if (!form) return;

    const list = form.querySelector('[data-material-list]');
    const template = form.querySelector('[data-material-template]');
    const add = form.querySelector('[data-add-material]');
    const empty = form.querySelector('[data-empty-materials]');
    const rows = () => Array.from(list.querySelectorAll('[data-material-row]'));
    const $ = window.jQuery;
    const speakerField = row => row.querySelector('[data-material-field="pemateri_jamaah_id"]');
    const levels = ['daerah_id', 'desa_id', 'kelompok_id'];
    let rowNumber = 0;

    const speakerParams = row => {
        const level = form.elements.tingkat.value;
        const depth = ['DAERAH', 'DESA', 'KELOMPOK'].indexOf(level);
        if (depth < 0) return null;
        const payload = {
            tingkat: level,
            jenis: row.querySelector('[data-material-field="jenis"]').value,
            waktu_mulai: form.elements.waktu_mulai.value,
            waktu_selesai: form.elements.waktu_selesai.value,
        };
        if (!(Date.parse(payload.waktu_mulai) < Date.parse(payload.waktu_selesai))) return null;
        for (const field of levels.slice(0, depth + 1)) {
            payload[field] = form.elements[field].value;
            if (!payload[field]) return null;
        }
        return payload;
    };

    const configureSpeaker = row => {
        if (!$?.fn?.select2) return;
        const select = $(speakerField(row));
        if (select.data('select2')) return;
        select.select2({
            width: '100%',
            placeholder: 'Cari pemateri (opsional)',
            allowClear: true,
            language: {
                noResults: () => speakerParams(row) ? 'Pemateri yang tersedia tidak ditemukan.' : 'Lengkapi wilayah, waktu mulai, dan waktu selesai.',
                searching: () => 'Mencari pemateri…',
                errorLoading: () => 'Daftar pemateri belum bisa dimuat.',
            },
            ajax: {
                url: form.dataset.speakerOptions,
                dataType: 'json',
                delay: 200,
                data: params => ({ ...speakerParams(row), term: params.term || '', page: params.page || 1 }),
                transport: (params, success, failure) => {
                    if (!params.data.tingkat) {
                        success({ results: [], pagination: { more: false } });
                        return;
                    }
                    const request = $.ajax(params);
                    request.then(success, failure);
                    return request;
                },
            },
        });
    };

    const showFields = row => {
        const isQuran = row.querySelector('[data-material-field="jenis"]').value === 'ALQURAN';
        row.querySelectorAll('[data-quran-field]').forEach(field => {
            field.hidden = !isQuran;
            field.querySelector('input').disabled = !isQuran;
        });
    };

    const refresh = () => {
        const entries = rows();
        empty.hidden = entries.length > 0;
        entries.forEach((row, index) => {
            row.dataset.materialKey ??= String(++rowNumber);
            row.querySelector('[data-material-number]').textContent = `Materi ${index + 1}`;
            row.querySelectorAll('[data-material-field]').forEach(field => {
                const name = field.dataset.materialField;
                field.name = `materi[${index}][${name}]`;
                if (field.type !== 'hidden') field.id = `materi-${row.dataset.materialKey}-${name}`;
            });
            row.querySelectorAll('[data-material-label]').forEach(label => {
                label.htmlFor = `materi-${row.dataset.materialKey}-${label.dataset.materialLabel}`;
            });
            showFields(row);
            configureSpeaker(row);
        });
    };

    add.addEventListener('click', () => {
        list.append(template.content.cloneNode(true));
        refresh();
        list.lastElementChild.querySelector('[data-material-field="jenis"]').focus();
    });

    list.addEventListener('change', event => {
        if (event.target.dataset.materialField !== 'jenis') return;
        const row = event.target.closest('[data-material-row]');
        showFields(row);
        speakerField(row).value = '';
        if ($?.fn?.select2) $(speakerField(row)).trigger('change');
    });

    list.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-material]');
        if (!button) return;
        const row = button.closest('[data-material-row]');
        const next = row.nextElementSibling || row.previousElementSibling;
        if ($?.fn?.select2) $(speakerField(row)).select2('destroy');
        row.remove();
        refresh();
        (next?.querySelector('[data-material-field="jenis"]') || add).focus();
    });

    form.addEventListener('submit', () => {
        const materials = rows().map(row => {
            const fields = row.querySelectorAll('[data-material-field]');
            const entry = {};
            for (const field of fields) {
                if (!field.disabled) entry[field.dataset.materialField] = field.value;
                field.removeAttribute('name');
            }
            return entry;
        });
        form.elements.materi_json.value = JSON.stringify(materials);
    });

    refresh();
})();
