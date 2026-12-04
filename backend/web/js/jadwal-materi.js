(() => {
    const form = document.querySelector('#jadwal-pengajian');
    if (!form) return;

    const list = form.querySelector('[data-material-list]');
    const template = form.querySelector('[data-material-template]');
    const add = form.querySelector('[data-add-material]');
    const empty = form.querySelector('[data-empty-materials]');
    const rows = () => Array.from(list.querySelectorAll('[data-material-row]'));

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
            row.querySelector('[data-material-number]').textContent = `Materi ${index + 1}`;
            row.querySelectorAll('[data-material-field]').forEach(field => {
                const name = field.dataset.materialField;
                field.name = `materi[${index}][${name}]`;
                if (field.type !== 'hidden') field.id = `materi-${index}-${name}`;
            });
            row.querySelectorAll('[data-material-label]').forEach(label => {
                label.htmlFor = `materi-${index}-${label.dataset.materialLabel}`;
            });
            showFields(row);
        });
    };

    add.addEventListener('click', () => {
        list.append(template.content.cloneNode(true));
        refresh();
        list.lastElementChild.querySelector('[data-material-field="jenis"]').focus();
    });

    list.addEventListener('change', event => {
        if (event.target.dataset.materialField === 'jenis') showFields(event.target.closest('[data-material-row]'));
    });

    list.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-material]');
        if (!button) return;
        const row = button.closest('[data-material-row]');
        const next = row.nextElementSibling || row.previousElementSibling;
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
