(() => {
    const $ = window.jQuery;
    if (!$?.fn?.select2) return;

    const fields = [...document.querySelectorAll('[data-taaruf-calon]')];
    for (const field of fields) {
        const counterpart = fields.find((candidate) => candidate !== field);
        let nextOffset = 0;
        $(field).select2({
            width: '100%',
            placeholder: 'Cari nama atau kelompok',
            allowClear: true,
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
})();
