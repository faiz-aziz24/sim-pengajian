(() => {
    const form = document.querySelector('[data-territory-form]');
    if (!form) return;

    const level = form.querySelector('[data-territory-scope]');
    const members = form.querySelector('select[data-source]');
    const participantRoles = form.querySelector('select[data-participant-roles]');
    const location = form.querySelector('select[data-location-filter]');
    const [locationPrompt, ...locationOptions] = location ? Array.from(location.options) : [];
    const hint = form.querySelector('[data-directory-hint]');
    const roleType = form.elements.role_type;
    const scopesByRole = form.dataset.roleScopes ? JSON.parse(form.dataset.roleScopes) : null;
    const label = members?.multiple ? 'peserta' : 'akun jamaah';
    const regions = Array.from(form.querySelectorAll('[data-territory-level]'));
    const fields = regions.map(region => region.querySelector('select'));
    const participants = members && $.fn.select2 ? $(members) : null;
    let selection = null;
    let pendingRequest;

    const territory = () => {
        const depth = regions.findIndex(region => region.dataset.territoryLevel === level.value);
        const data = { [level.name]: level.value };
        fields.slice(0, depth + 1).forEach(field => { data[field.name] = field.value; });
        const key = JSON.stringify(data);
        if (roleType) data.role_type = roleType.value;
        const complete = level.value === 'GLOBAL' || (depth >= 0 && fields.slice(0, depth + 1).every(field => field.value));
        return { depth, data, key, ready: complete && (!roleType || Boolean(roleType.value)) };
    };

    if (members && !participants) {
        hint.textContent = 'Pencarian jamaah gagal dimuat. Muat ulang halaman.';
    }

    participants?.select2({
        width: '100%',
        placeholder: `Cari dan pilih ${label}`,
        closeOnSelect: !members.multiple,
        language: {
            noResults: () => 'Tidak ada jamaah yang cocok.',
            searching: () => 'Mencari…',
            loadingMore: () => 'Memuat jamaah lainnya…',
            errorLoading: () => 'Jamaah gagal dimuat. Coba lagi.',
        },
        ajax: {
            url: members.dataset.source,
            dataType: 'json',
            delay: 200,
            data: params => ({
                ...territory().data,
                ...(participantRoles ? { role_types: Array.from(participantRoles.selectedOptions, option => option.value) } : {}),
                term: params.term || '',
                page: params.page || 1,
            }),
            transport: (params, success, failure) => {
                pendingRequest = $.ajax(params);
                pendingRequest.then(success, failure);
                return pendingRequest;
            },
        },
    });

    if (participants && participantRoles) {
        $(participantRoles).select2({
            width: '100%',
            placeholder: 'Semua peran operator',
            closeOnSelect: false,
        }).on('change', () => {
            participants.select2('close');
            pendingRequest?.abort();
        });
    }

    const refreshTerritory = () => {
        if (scopesByRole) {
            const allowed = scopesByRole[roleType.value] ?? [];
            for (const option of level.options) {
                option.disabled = Boolean(option.value) && !allowed.includes(option.value);
            }
            if (!allowed.includes(level.value)) level.value = allowed.length === 1 ? allowed[0] : '';
        }
        const { depth, key, ready, data } = territory();
        regions.forEach((region, index) => {
            const visible = index <= depth;
            region.hidden = !visible;
            fields[index].required = visible;
            fields[index].disabled = !visible || (index > 0 && !fields[index - 1].value);
        });
        if (location) {
            const selected = location.value;
            const field = fields[depth]?.name;
            const attribute = field ? 'data-' + field.replaceAll('_', '-') : '';
            const matches = ready && field
                ? locationOptions.filter(option => option.getAttribute(attribute) === data[field]) : [];
            if (!ready) {
                locationPrompt.textContent = 'Lengkapi wilayah pengajian terlebih dahulu';
            } else if (!matches.length) {
                locationPrompt.textContent = 'Belum ada masjid di wilayah ini';
            } else {
                locationPrompt.textContent = 'Pilih lokasi masjid';
            }
            location.replaceChildren(locationPrompt, ...matches);
            location.disabled = !ready;
            location.value = matches.some(option => option.value === selected) ? selected : '';
        }
        if (!participants) return;
        if (selection !== null && selection !== key) {
            participants.select2('close');
            pendingRequest?.abort();
            members.replaceChildren(...(members.multiple ? [] : [new Option('', '')]));
            participants.trigger('change');
        }
        selection = key;
        participants.prop('disabled', !ready);
        hint.textContent = ready
            ? (participantRoles ? 'Cari nama operator, username, atau Kelompok.' : 'Cari nama jamaah, username, atau Kelompok.')
            : `Lengkapi cakupan wilayah untuk mencari ${label}.`;
    };

    form.addEventListener('change', event => {
        if (event.target === level || event.target === roleType || fields.includes(event.target)) refreshTerritory();
    });
    if (participants && form.elements.peserta_json) {
        form.addEventListener('submit', () => {
            form.elements.peserta_json.value = JSON.stringify(Array.from(members.selectedOptions, option => option.value));
            members.removeAttribute('name');
        });
    }
    refreshTerritory();
})();
