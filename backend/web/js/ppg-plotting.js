(() => {
    const select2 = window.jQuery?.fn?.select2;
    if (!select2) return;
    const staff = document.querySelector('[data-ppg-staff]');
    if (staff) {
        const group = staff.querySelector('#kelompok_id');
        const fields = [...staff.querySelectorAll('[data-ppg-pengampu]')];
        for (const field of fields) {
            field.disabled = !group.value;
            jQuery(field).select2({
                width: '100%',
                placeholder: 'Cari nama jamaah',
                allowClear: true,
                ajax: {
                    url: staff.dataset.ppgStaff,
                    dataType: 'json',
                    delay: 250,
                    data: ({ term, page }) => ({ term, page, kelompok: group.value }),
                },
            });
        }
        group.addEventListener('change', () => {
            for (const field of fields) {
                field.disabled = !group.value;
                field.replaceChildren(new Option('', ''));
                jQuery(field).val(null).trigger('change');
            }
        });
    }
    const members = document.querySelector('[data-ppg-members]');
    if (members) {
        jQuery(members).select2({
            width: '100%',
            placeholder: 'Cari dan pilih nama jamaah',
            ajax: { url: members.dataset.ppgMembers, dataType: 'json', delay: 250 },
            maximumSelectionLength: 250,
        });
    }
})();
