(() => {
    const form = document.querySelector('[data-ppg-matrix]');
    const submit = form?.querySelector('button[type="submit"]');
    if (!submit) return;

    const fields = [...form.querySelectorAll('[data-ppg-member]')];
    const feedback = form.querySelector('[data-ppg-status]');
    const changed = new Set();
    let saving = false;
    const value = (raw) => raw === '' ? null : Number(raw);

    form.addEventListener('change', (event) => {
        const field = event.target.closest('[data-ppg-member]');
        if (!field) return;
        if (field.value === field.dataset.ppgOriginal) changed.delete(field);
        else changed.add(field);
        submit.disabled = saving || changed.size === 0;
        feedback.className = 'text-secondary';
        feedback.textContent = changed.size ? `${changed.size} perubahan belum disimpan.` : '';
    });

    window.addEventListener('beforeunload', (event) => {
        if (changed.size) event.preventDefault();
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (saving || !changed.size) return;

        saving = submit.disabled = true;
        for (const field of fields) field.disabled = true;
        feedback.className = 'text-secondary';
        feedback.textContent = 'Menyimpan…';
        const cells = [...changed];
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': yii.getCsrfToken(), Accept: 'application/json' },
                body: JSON.stringify({ perubahan: cells.map((field) => ({
                    anggota: field.dataset.ppgMember,
                    butir: field.dataset.ppgItem,
                    awal: value(field.dataset.ppgOriginal),
                    nilai: value(field.value),
                })) }),
            });
            if (response.redirected) throw new Error('Sesi telah berakhir. Masuk kembali sebelum menyimpan.');
            const result = response.headers.get('Content-Type')?.includes('application/json') ? await response.json() : {};
            if (!response.ok || !result.message) throw new Error(result.message || 'Matriks gagal disimpan.');

            for (const field of cells) field.dataset.ppgOriginal = field.value;
            changed.clear();
            feedback.className = 'text-success';
            feedback.textContent = result.message;
        } catch (error) {
            feedback.className = 'text-danger';
            feedback.textContent = error.message || 'Jaringan terputus. Perubahan masih tersedia pada matriks ini.';
        } finally {
            for (const field of fields) field.disabled = false;
            saving = false;
            submit.disabled = changed.size === 0;
        }
    });
})();
