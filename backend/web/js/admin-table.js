(() => {
    const table = document.querySelector('[data-admin-table]');
    const status = document.querySelector('#admin-table-status');
    if (!table) return;

    if (!window.DataTable) {
        status.textContent = 'DataTables gagal dimuat. Muat ulang halaman.';
        return;
    }

    const columns = Array.from(table.querySelectorAll('[data-field]'), ({ dataset }) => (
        dataset.field === 'actions'
            ? { data: 'actions', orderable: false, searchable: false, className: 'text-nowrap' }
            : { data: dataset.field, defaultContent: '—', render: DataTable.render.text() }
    ));

    let latestDraw = 0;
    new DataTable(table, {
        serverSide: true,
        processing: true,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        orderMulti: false,
        order: table.dataset.orderDesc === undefined ? [[0, 'asc']] : [[Number(table.dataset.orderDesc), 'desc']],
        columns,
        ajax: async (request, draw) => {
            latestDraw = request.draw;
            const params = new URLSearchParams();
            const order = request.order[0];
            for (const key of ['draw', 'start', 'length']) params.set(key, request[key]);
            params.set('search[value]', request.search.value);
            if (order) {
                params.set('order[0][column]', order.column);
                params.set('order[0][dir]', order.dir);
            }

            const url = new URL(table.dataset.adminTable, window.location.href);
            for (const [name, value] of params) url.searchParams.set(name, value);
            try {
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error(String(response.status));
                const result = await response.json();
                if (!Array.isArray(result.data)) throw new Error('Respons tabel tidak valid');
                if (request.draw === latestDraw) status.hidden = true;
                draw(result);
            } catch {
                if (request.draw === latestDraw) {
                    status.textContent = 'Data gagal dimuat. Periksa sesi login dan muat ulang halaman.';
                    status.hidden = false;
                }
                draw({ draw: request.draw, data: [], recordsTotal: 0, recordsFiltered: 0 });
            }
        },
        language: {
            emptyTable: 'Belum ada data.',
            zeroRecords: 'Tidak ada data yang cocok.',
            processing: 'Memuat…',
            search: 'Cari',
            lengthMenu: 'Tampilkan _MENU_ baris',
            info: '_START_–_END_ dari _TOTAL_ data',
            infoEmpty: '0 data',
            infoFiltered: '(disaring dari _MAX_ data)',
            paginate: { first: '«', previous: '‹', next: '›', last: '»' },
        },
    });
})();
