(() => {
    const section = document.querySelector('[data-ppg-details]');
    const template = section?.querySelector('[data-ppg-template]');
    if (!template) return;

    const quran = JSON.parse(section.dataset.ppgQuran);
    const container = section.querySelector('[data-ppg-rows]');
    const add = section.querySelector('[data-ppg-add]');
    let index = container.children.length;

    function setAyatMax(panel) {
        const start = panel.querySelector('[data-ppg-surat="mulai"]');
        const end = panel.querySelector('[data-ppg-surat="sampai"]') || start;
        panel.querySelector('[data-ppg-ayat="mulai"]').max = quran.ayat[start.value] || 286;
        panel.querySelector('[data-ppg-ayat="sampai"]').max = quran.ayat[end.value] || 286;
    }

    function showFields(row) {
        const kind = row.querySelector('[data-ppg-kind]').value;
        const quranSelected = kind === 'AL_QURAN';
        const mode = row.querySelector('[data-ppg-mode]').value;
        const tilawaty = kind === 'TILAWATY';
        const hadis = ['KUMPULAN_HADIS', 'KUTUBUS_SITTAH'].includes(kind);
        const panels = {
            quran: quranSelected,
            juz: quranSelected && mode === 'JUZ',
            surat: quranSelected && mode === 'SURAT',
            tilawaty,
            hadis,
            halaman: tilawaty || hadis,
            keterangan: kind !== '',
        };

        for (const panel of row.querySelectorAll('[data-ppg-panel]')) {
            panel.hidden = panel.disabled = !panels[panel.dataset.ppgPanel];
        }
        row.querySelector('[data-ppg-text]').required = kind === 'RINCIAN';
        if (quranSelected && mode) setAyatMax(row.querySelector('[data-ppg-panel="' + mode.toLowerCase() + '"]'));
    }

    function fillJuz(input, panel) {
        const side = input.dataset.ppgJuz;
        const boundary = quran.juz[input.value]?.[side === 'mulai' ? 'start' : 'end'];
        panel.querySelector('[data-ppg-surat="' + side + '"]').value = boundary?.[0] ?? '';
        panel.querySelector('[data-ppg-ayat="' + side + '"]').value = boundary?.[1] ?? '';

        const end = panel.querySelector('[data-ppg-juz="sampai"]');
        if (side === 'mulai' && boundary && (!end.value || Number(end.value) < Number(input.value))) {
            end.value = input.value;
            fillJuz(end, panel);
        }
        setAyatMax(panel);
    }

    for (const row of container.children) showFields(row);
    add.disabled = container.children.length >= 60;
    add.addEventListener('click', () => {
        if (container.children.length >= 60) return;
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index++)));
        const row = container.lastElementChild;
        showFields(row);
        row.querySelector('[data-ppg-kind]').focus();
        add.disabled = container.children.length >= 60;
    });
    container.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ppg-remove]');
        if (!button) return;
        button.closest('[data-ppg-detail]').remove();
        add.disabled = false;
        add.focus();
    });
    container.addEventListener('change', (event) => {
        const input = event.target;
        const row = input.closest('[data-ppg-detail]');
        if (input.matches('[data-ppg-kind], [data-ppg-mode]')) {
            showFields(row);
        } else if (input.matches('[data-ppg-juz]')) {
            fillJuz(input, input.closest('[data-ppg-panel]'));
        } else if (input.matches('[data-ppg-surat]')) {
            const panel = input.closest('[data-ppg-panel]');
            if (panel.dataset.ppgPanel === 'surat' && !panel.dataset.ppgLegacySurat) {
                const count = quran.ayat[input.value];
                panel.querySelector('[data-ppg-ayat="mulai"]').value = count ? 1 : '';
                panel.querySelector('[data-ppg-ayat="sampai"]').value = count ?? '';
            }
            setAyatMax(panel);
        }
    });
})();
