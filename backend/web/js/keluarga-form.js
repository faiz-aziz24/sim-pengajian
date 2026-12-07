(() => {
    const main = document.querySelector('#jamaah-form');
    const dialog = document.querySelector('#keluarga-dialog');
    if (!main || !dialog?.showModal) return;

    const form = dialog.querySelector('form');
    const number = main.elements.keluarga_baru_no_kk;
    const address = main.elements.keluarga_baru_alamat;
    const choice = main.elements.keluarga_id;
    const open = main.querySelector('[data-family-open]');
    const clear = main.querySelector('[data-family-clear]');
    const summary = main.querySelector('[data-family-summary]');

    const update = () => {
        open.textContent = number.value ? 'Edit KK Baru' : 'Tambah KK';
        summary.textContent = number.value ? 'KK baru · ' + number.value : '';
        clear.hidden = !number.value;
    };
    const remove = () => {
        number.value = '';
        address.value = '';
        update();
    };

    open.addEventListener('click', () => {
        form.elements.no_kk.value = number.value;
        form.elements.alamat.value = address.value;
        dialog.showModal();
    });
    clear.addEventListener('click', remove);
    choice.addEventListener('change', remove);
    dialog.querySelector('[data-family-close]').addEventListener('click', () => dialog.close());
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!form.elements.no_kk.value.trim()) {
            form.elements.no_kk.value = '';
            form.elements.no_kk.reportValidity();
            return;
        }
        number.value = form.elements.no_kk.value.trim();
        address.value = form.elements.alamat.value.trim();
        choice.value = '';
        update();
        dialog.close();
    });
    update();
})();
