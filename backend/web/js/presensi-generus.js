(() => {
    const form = document.querySelector('#jadwal-pengajian');
    const section = form?.querySelector('[data-generus-selection]');
    if (!section) return;

    const type = form.elements.jenis_agenda;
    const jenjang = section.querySelector('#jenjang-generus');
    const field = section.querySelector('select[data-options]');
    const $ = window.jQuery;
    const picker = $?.fn?.select2 ? $(field) : null;
    const levels = ['DAERAH', 'DESA', 'KELOMPOK'];
    const names = ['daerah_id', 'desa_id', 'kelompok_id'];
    let pending;

    const territory = () => {
        const level = form.elements.tingkat.value;
        const depth = levels.indexOf(level);
        if (depth < 0) return null;
        const result = { tingkat: level };
        for (const name of names.slice(0, depth + 1)) {
            result[name] = form.elements[name].value;
            if (!result[name]) return null;
        }
        return result;
    };
    let previous = JSON.stringify(territory());

    if (picker) {
        $(jenjang).select2({
            width: '100%',
            placeholder: 'Semua jenjang',
            closeOnSelect: false,
        }).on('change', refresh);
    }

    picker?.select2({
        width: '100%',
        placeholder: 'Cari nama Generus',
        closeOnSelect: false,
        ajax: {
            url: field.dataset.options,
            dataType: 'json',
            delay: 200,
            data: ({ term, page }) => ({
                ...territory(),
                jenjang: Array.from(jenjang.selectedOptions, option => option.value),
                term: term || '',
                page: page || 1,
            }),
            transport: (params, success, failure) => {
                if (!params.data.tingkat) {
                    success({ results: [], pagination: { more: false } });
                    return;
                }
                pending = $.ajax(params);
                pending.then(success, failure);
                return pending;
            },
        },
        language: {
            noResults: () => 'Tidak ada Generus yang cocok di kelas PPG aktif.',
            searching: () => 'Mencari peserta…',
            errorLoading: () => 'Daftar Generus gagal dimuat.',
        },
    });

    function refresh() {
        const active = type.value === 'GENERUS';
        const scope = territory();
        section.hidden = !active;
        field.required = active;
        field.disabled = !active || !scope;
        jenjang.disabled = field.disabled;
        const key = JSON.stringify(scope);
        if (key !== previous) {
            field.replaceChildren();
            picker?.trigger('change');
            previous = key;
        }
        picker?.select2('close');
        pending?.abort();
    }

    form.addEventListener('change', (event) => {
        if (event.target === type || (!picker && event.target === jenjang)
            || event.target.name === 'tingkat' || names.includes(event.target.name)) refresh();
    });
    form.addEventListener('submit', () => {
        if (type.value !== 'GENERUS') return;
        form.elements.peserta_generus_json.value = JSON.stringify([...field.selectedOptions].map(option => option.value));
        field.removeAttribute('name');
    });
    refresh();
})();
