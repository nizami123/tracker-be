<div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0">Master Outlet</h4>
        <p class="text-gray small mb-0">Outlet tujuan kunjungan Sales &amp; Sopir. Radius dipakai untuk validasi check in/out.</p>
    </div>
    <button class="btn btn-at-primary" id="btnAdd"><i class="bi bi-plus-lg me-1"></i>Tambah Outlet</button>
</div>
<div class="at-card"><div class="table-responsive">
    <table class="table table-at table-hover align-middle w-100" id="tblOutlets">
        <thead><tr><th>Kode</th><th>Nama</th><th>Alamat</th><th>Kantor</th><th>Radius</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody></tbody>
    </table>
</div></div>

<div class="modal fade" id="outletModal" tabindex="-1"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <form id="outletForm">
        <div class="modal-header"><h5 class="modal-title">Data Outlet</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div id="outletError" class="alert alert-danger py-2 small d-none"></div>
            <input type="hidden" name="id">
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label small fw-bold">Kode *</label><input class="form-control" name="code" required></div>
                <div class="col-md-8"><label class="form-label small fw-bold">Nama Outlet *</label><input class="form-control" name="name" required></div>
                <div class="col-12"><label class="form-label small fw-bold">Alamat</label><textarea class="form-control" name="address" rows="2"></textarea></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Nama Kontak</label><input class="form-control" name="contact_name"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Telepon</label><input class="form-control" name="phone"></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Kantor *</label>
                    <select class="form-select" name="office_id" required>
                        <?php foreach ($offices as $o): ?><option value="<?= (int) $o['id'] ?>"><?= html_escape($o['name']) ?></option><?php endforeach; ?>
                    </select></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Radius (m) *</label><input type="number" class="form-control" name="radius" value="100" min="10" required></div>
                <div class="col-md-3"><label class="form-label small fw-bold">Status</label>
                    <select class="form-select" name="status"><option value="ACTIVE">Aktif</option><option value="INACTIVE">Nonaktif</option></select></div>
                <div class="col-12"><p class="text-gray small mb-2">Klik peta atau isi koordinat langsung.</p><div id="outletMap" class="at-map-sm"></div></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Latitude *</label><input class="form-control" name="latitude" required></div>
                <div class="col-md-6"><label class="form-label small fw-bold">Longitude *</label><input class="form-control" name="longitude" required></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-at-primary">Simpan</button></div>
    </form>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('outletModal');
    const modal = new bootstrap.Modal(modalEl);
    const form = document.getElementById('outletForm');
    const errorBox = document.getElementById('outletError');
    const esc = s => $('<div>').text(s ?? '').html();
    let map, marker;

    const table = $('#tblOutlets').DataTable({
        ajax: { url: ADMIN_BASE_URL + 'admin/outlets/list_data', dataSrc: 'data' },
        columns: [
            { data: 'code', render: esc },
            { data: 'name', render: esc },
            { data: 'address', render: d => esc(d || '-') },
            { data: 'office_name', render: esc },
            { data: 'radius', render: d => d + ' m' },
            { data: 'status', render: s => `<span class="badge-at ${s === 'ACTIVE' ? 'badge-at-green' : 'badge-at-gray'}">${s === 'ACTIVE' ? 'Aktif' : 'Nonaktif'}</span>` },
            { data: null, orderable: false, className: 'text-end', render: () =>
                '<button class="btn btn-sm btn-outline-secondary btn-edit"><i class="bi bi-pencil"></i></button> <button class="btn btn-sm btn-outline-danger btn-delete"><i class="bi bi-trash"></i></button>' }
        ],
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.11/i18n/id.json' }
    });

    modalEl.addEventListener('shown.bs.modal', function () {
        const lat = parseFloat(form.latitude.value), lng = parseFloat(form.longitude.value);
        const point = isNaN(lat) || isNaN(lng) ? [-7.257472, 112.752090] : [lat, lng];
        if (map) map.remove();
        map = L.map('outletMap').setView(point, 15);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
        marker = L.marker(point).addTo(map);
        map.on('click', e => {
            marker.setLatLng(e.latlng);
            form.latitude.value = e.latlng.lat.toFixed(7);
            form.longitude.value = e.latlng.lng.toFixed(7);
        });
    });

    document.getElementById('btnAdd').addEventListener('click', function () {
        form.reset(); form.elements.id.value = ''; errorBox.classList.add('d-none'); modal.show();
    });

    $('#tblOutlets tbody').on('click', '.btn-edit', function () {
        const row = table.row($(this).closest('tr')).data();
        form.reset(); errorBox.classList.add('d-none');
        ['id', 'code', 'name', 'address', 'contact_name', 'phone', 'office_id', 'radius', 'status', 'latitude', 'longitude']
            .forEach(k => form.elements[k].value = row[k] ?? '');
        modal.show();
    });

    $('#tblOutlets tbody').on('click', '.btn-delete', function () {
        const row = table.row($(this).closest('tr')).data();
        if (!confirm('Hapus outlet ' + row.name + '?')) return;
        fetch(ADMIN_BASE_URL + 'admin/outlets/delete/' + row.id, { method: 'POST' }).then(r => r.json())
            .then(res => res.success ? table.ajax.reload(null, false) : alert(res.message));
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        fetch(ADMIN_BASE_URL + 'admin/outlets/save', { method: 'POST', body: new FormData(form) }).then(r => r.json())
            .then(res => {
                if (res.success) { modal.hide(); table.ajax.reload(null, false); return; }
                errorBox.textContent = res.message; errorBox.classList.remove('d-none');
            });
    });
});
</script>
