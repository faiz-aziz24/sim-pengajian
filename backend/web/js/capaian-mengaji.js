(() => {
    const root = document.querySelector('[data-mengaji]');
    if (!root) return;

    const search = root.querySelector('[data-mengaji-search]');
    const list = root.querySelector('[data-mengaji-list]');
    const current = list?.querySelector('[data-mengaji-current]');
    if (search && list) {
        const noResults = root.querySelector('[data-mengaji-no-results]');
        search.addEventListener('input', () => {
            const term = search.value.trim().toLocaleLowerCase('id-ID');
            let visible = 0;
            for (const link of list.children) {
                const label = link.querySelector('[data-mengaji-search-text]').textContent;
                const matches = label.toLocaleLowerCase('id-ID').includes(term);
                link.hidden = !matches;
                if (matches) visible++;
            }
            noResults.hidden = visible > 0;
            list.scrollTop = 0;
        });
        if (current) {
            list.scrollTop = Math.max(0, current.offsetTop - list.firstElementChild.offsetTop - list.clientHeight / 2);
        }
    }

    const form = root.querySelector('[data-mengaji-form]');
    if (!form) return;

    const buttons = form.querySelector('[data-mengaji-buttons]');
    const status = root.querySelector('[data-mengaji-status]');
    const progress = root.querySelector('[data-mengaji-progress]');
    const sidebarPercentage = current?.querySelector('[data-mengaji-list-percent]');
    const percent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
    let saving = false;

    form.addEventListener('submit', async (event) => {
        const button = event.submitter;
        if (!button?.matches('[data-mengaji-number]')) return;
        event.preventDefault();
        if (saving) return;

        const number = button.dataset.mengajiNumber;
        const payload = new FormData(form);
        payload.set(button.name, button.value);
        saving = true;
        buttons.setAttribute('aria-busy', 'true');
        status.textContent = 'Menyimpan…';
        status.classList.remove('text-danger');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: payload,
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            });
            if (!response.ok || response.redirected) throw Error('Gagal menyimpan capaian.');
            const updated = await response.json();
            buttons.innerHTML = updated.html;
            progress.max = updated.total;
            progress.value = updated.done;
            const label = percent.format(updated.percentage) + '%';
            root.querySelector('[data-mengaji-count]').textContent = updated.done + ' dari ' + updated.total;
            root.querySelector('[data-mengaji-percent]').textContent = label;
            if (sidebarPercentage) sidebarPercentage.textContent = label;
            status.textContent = 'Capaian disimpan.';
            (buttons.querySelector('[data-mengaji-number="' + number + '"]')
                || buttons.querySelector('[data-mengaji-number]') || status).focus();
        } catch {
            status.textContent = 'Capaian belum dapat dikonfirmasi. Muat ulang untuk memeriksa status atau coba lagi.';
            status.classList.add('text-danger');
        } finally {
            saving = false;
            buttons.removeAttribute('aria-busy');
        }
    });
})();
