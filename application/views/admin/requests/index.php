<div class="mb-3 d-flex justify-content-between align-items-start flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-0"><?= html_escape($pageTitle) ?></h4>
        <p class="text-gray small mb-0">Kelola pengajuan terlambat, masuk, pulang, lembur, dan cuti/izin karyawan.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-outline-at-primary" id="btnIncidentHistory"><i class="bi bi-clock-history me-1"></i>Riwayat Kendala</button>
        <button class="btn btn-outline-at-primary" id="btnAddIncident"><i class="bi bi-exclamation-triangle me-1"></i>Input Kendala</button>
        <button class="btn btn-at-primary" id="btnAddOvertime"><i class="bi bi-moon-stars me-1"></i>Input Lembur Karyawan</button>
    </div>
</div>

<div class="at-card mb-3">
    <form id="filterForm" class="row g-3 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold">Tanggal</label>
            <input type="date" class="form-control" id="fDateFrom">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold">Sampai Tanggal</label>
            <input type="date" class="form-control" id="fDateTo">
        </div>
        <?php if ($isSuperAdmin): ?>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold">Kantor</label>
            <select class="form-select" id="fOffice">
                <option value="">Semua</option>
                <?php foreach ($offices as $o): ?><option value="<?= $o['id'] ?>"><?= html_escape($o['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold">Karyawan</label>
            <select class="form-select" id="fEmployee">
                <option value="">Semua</option>
                <?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>"><?= html_escape($e['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold">Jenis</label>
            <select class="form-select" id="fType">
                <option value="">Semua</option>
                <option value="LATE">Terlambat</option>
                <option value="CHECK_IN">Masuk</option>
                <option value="OUTSIDE_OFFICE">Absen Luar Kantor</option>
                <option value="CHECK_OUT">Pulang</option>
                <option value="OVERTIME">Lembur</option>
                <option value="LEAVE">Cuti/Izin</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-bold">Status</label>
            <select class="form-select" id="fStatus">
                <option value="">Semua</option>
                <option value="PENDING">Menunggu</option>
                <option value="APPROVED">Disetujui</option>
                <option value="REJECTED">Ditolak</option>
            </select>
        </div>
        <div class="col-12 d-flex gap-2">
            <button type="submit" class="btn btn-at-primary"><i class="bi bi-search me-1"></i>Cari</button>
            <button type="button" class="btn btn-outline-secondary" id="btnReset"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</button>
        </div>
    </form>
</div>

<div class="at-card">
    <div class="table-responsive">
        <table class="table table-at table-hover align-middle w-100" id="tblRequests">
            <thead>
                <tr>
                    <th>Diajukan</th>
                    <th>Karyawan</th>
                    <th>Kantor</th>
                    <th>Jenis</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Detail modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detail Pengajuan</h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="detailBody"><div class="text-center text-gray py-4">Memuat...</div></div>
            <div class="modal-footer" id="detailFooter"></div>
        </div>
    </div>
</div>

<!-- Input lembur oleh admin -->
<div class="modal fade" id="overtimeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="overtimeForm">
                <div class="modal-header">
                    <h5 class="modal-title">Input Lembur Karyawan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info small py-2">Lembur yang diinput admin langsung berstatus <strong>Disetujui</strong> dan tampil di kalender absensi &amp; history.</div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Karyawan *</label>
                        <select class="form-select" id="otEmployee" required>
                            <option value="">Pilih karyawan</option>
                            <?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>"><?= html_escape($e['name']) ?> (<?= html_escape($e['employee_code']) ?>)</option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tanggal *</label>
                        <input type="date" class="form-control" id="otDate" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jam Mulai *</label>
                            <input type="time" class="form-control" id="otStart" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jam Selesai *</label>
                            <input type="time" class="form-control" id="otEnd" required>
                        </div>
                    </div>
                    <div>
                        <label class="form-label small fw-bold">Keterangan</label>
                        <textarea class="form-control" id="otReason" rows="2" placeholder="Opsional, mis. penyelesaian laporan akhir bulan"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-at-primary">Simpan Lembur</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Input kendala oleh admin -->
<div class="modal fade" id="incidentModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <form id="incidentForm">
                <div class="modal-header">
                    <h5 class="modal-title">Input Kendala</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning small py-2">
                        Dipakai saat ada gangguan (mis. server error) sehingga karyawan tidak bisa absen.
                        <strong>Semua karyawan aktif</strong> di kantor yang dicentang akan langsung dicatat <strong>absen masuk/pulang</strong>
                        sesuai jenis yang dipilih (masuk 07:50 / pulang 17:00). Yang jamnya sudah terisi atau sedang cuti/izin dilewati.
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kendala *</label>
                        <input type="text" class="form-control" id="incTitle" maxlength="150" required placeholder="mis. Server error, karyawan tidak bisa absen masuk">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Tanggal *</label>
                            <input type="date" class="form-control" id="incDate" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Jenis *</label>
                            <select class="form-select" id="incType" required>
                                <option value="CHECK_IN">Absen Masuk</option>
                                <option value="CHECK_OUT">Absen Pulang</option>
                            </select>
                        </div>
                        <div class="col-12 small text-gray">Jam dicatat otomatis: <strong id="incTimeLabel">07:50</strong> untuk semua karyawan.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Keterangan</label>
                        <textarea class="form-control" id="incDesc" rows="2" placeholder="Opsional, detail kendala"></textarea>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold mb-0">Kantor yang Terdampak *</label>
                            <?php if (count($offices) > 1): ?>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="incOfficeAll">
                                <label class="form-check-label small" for="incOfficeAll">Pilih semua</label>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="border rounded p-2" style="max-height:240px; overflow:auto;">
                            <?php foreach ($offices as $o): $cnt = (int) ($officeEmployeeCounts[(int) $o['id']] ?? 0); ?>
                            <div class="form-check py-1">
                                <input class="form-check-input inc-office" type="checkbox" id="incOffice<?= (int) $o['id'] ?>" value="<?= (int) $o['id'] ?>" data-count="<?= $cnt ?>" <?= (($o['status'] ?? 'ACTIVE') !== 'ACTIVE') ? 'disabled' : (count($offices) === 1 ? 'checked' : '') ?>>
                                <label class="form-check-label" for="incOffice<?= (int) $o['id'] ?>">
                                    <?= html_escape($o['name']) ?>
                                    <span class="text-gray small">(<?= $cnt ?> karyawan<?= (($o['status'] ?? 'ACTIVE') !== 'ACTIVE') ? ', nonaktif' : '' ?>)</span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="small text-gray mt-1" id="incSummary"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-at-primary" id="incSubmit">Simpan &amp; Catat Absensi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Riwayat kendala -->
<div class="modal fade" id="incidentHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Riwayat Kendala</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-at table-hover align-middle w-100">
                        <thead>
                            <tr>
                                <th>Diinput</th>
                                <th>Kendala</th>
                                <th>Tanggal &amp; Jenis</th>
                                <th>Kantor</th>
                                <th class="text-end">Dicatat</th>
                                <th class="text-end">Dilewati</th>
                            </tr>
                        </thead>
                        <tbody id="incidentHistoryBody"><tr><td colspan="6" class="text-center text-gray py-4">Memuat...</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Reject reason modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="rejectForm">
                <div class="modal-header">
                    <h5 class="modal-title">Tolak Pengajuan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="rejectId">
                    <label class="form-label small fw-bold">Alasan Penolakan *</label>
                    <textarea class="form-control" id="rejectReason" rows="3" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Tolak Pengajuan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const defaultStatus = <?= json_encode($defaultStatus) ?>;
    document.getElementById('fStatus').value = defaultStatus;

    const detailModal = new bootstrap.Modal(document.getElementById('detailModal'));
    const rejectModal = new bootstrap.Modal(document.getElementById('rejectModal'));
    const overtimeModal = new bootstrap.Modal(document.getElementById('overtimeModal'));
    const incidentModal = new bootstrap.Modal(document.getElementById('incidentModal'));
    const incidentHistoryModal = new bootstrap.Modal(document.getElementById('incidentHistoryModal'));
    const todayStr = <?= json_encode(date('Y-m-d')) ?>;

    const typeLabels = { LATE: 'Terlambat', CHECK_IN: 'Pengajuan Masuk', CHECK_OUT: 'Pengajuan Pulang', LEAVE: 'Cuti/Izin', OUTSIDE_OFFICE: 'Absen Luar Kantor', OVERTIME: 'Lembur' };
    function statusBadge(s) {
        const map = { PENDING: ['Menunggu', 'badge-at-orange'], APPROVED: ['Disetujui', 'badge-at-green'], REJECTED: ['Ditolak', 'badge-at-red'] };
        const m = map[s] || [s, 'badge-at-gray'];
        return `<span class="badge-at ${m[1]}">${m[0]}</span>`;
    }
    function dateRangeText(row) {
        if (row.type === 'LEAVE') return `${row.start_date || '-'} s/d ${row.end_date || '-'}`;
        return row.date || '-';
    }

    const table = $('#tblRequests').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: ADMIN_BASE_URL + 'admin/requests/list_data',
            type: 'POST',
            data: function (d) {
                d.filter_date_from = document.getElementById('fDateFrom').value;
                d.filter_date_to = document.getElementById('fDateTo').value;
                d.filter_office_id = document.getElementById('fOffice')?.value || '';
                d.filter_employee_id = document.getElementById('fEmployee').value;
                d.filter_type = document.getElementById('fType').value;
                d.filter_status = document.getElementById('fStatus').value;
            }
        },
        order: [[0, 'desc']],
        columns: [
            { data: 'created_at', render: (d, t, row) => d ? d.substring(0, 16).replace('T', ' ') + ' ' + row.tz_label : '-' },
            { data: null, render: row => `${row.employee_name}<div class="text-gray" style="font-size:11px;">${row.employee_code}</div>` },
            { data: 'office_name' },
            { data: 'type', render: t => typeLabels[t] || t },
            { data: null, render: dateRangeText },
            { data: 'status', render: statusBadge },
            {
                data: null, orderable: false, className: 'text-end',
                render: row => `<button class="btn btn-sm btn-outline-at-primary btn-detail" data-id="${row.id}"><i class="bi bi-eye me-1"></i>Detail</button>`
            }
        ],
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.11/i18n/id.json' }
    });

    document.getElementById('filterForm').addEventListener('submit', function (e) { e.preventDefault(); table.ajax.reload(); });
    document.getElementById('btnReset').addEventListener('click', function () {
        document.getElementById('filterForm').reset();
        document.getElementById('fStatus').value = '';
        table.ajax.reload();
    });

    function isImage(filename) {
        return /\.(jpg|jpeg|png)$/i.test(filename || '');
    }

    function openDetail(id) {
        document.getElementById('detailBody').innerHTML = '<div class="text-center text-gray py-4">Memuat...</div>';
        document.getElementById('detailFooter').innerHTML = '';
        detailModal.show();

        fetch(ADMIN_BASE_URL + 'admin/requests/detail/' + id).then(r => r.json()).then(res => {
            if (!res.success) { document.getElementById('detailBody').innerHTML = `<p class="text-danger">${res.message}</p>`; return; }
            const r = res.data;
            const attachUrl = r.attachment ? REQUEST_ATTACHMENT_BASE_URL + encodeURIComponent(r.attachment) : null;

            let attachHtml = '<p class="text-gray small">Tidak ada lampiran.</p>';
            if (attachUrl) {
                attachHtml = isImage(r.attachment)
                    ? `<a href="${attachUrl}" target="_blank"><img src="${attachUrl}" class="img-fluid rounded border" style="max-height:280px;"></a>`
                    : `<a href="${attachUrl}" target="_blank" class="btn btn-outline-at-primary btn-sm"><i class="bi bi-file-earmark-arrow-down me-1"></i>Buka Lampiran</a>`;
            }

            document.getElementById('detailBody').innerHTML = `
                <div class="row g-2 small mb-3">
                    <div class="col-6"><span class="text-gray">Karyawan</span><div class="fw-bold">${r.employee_name} (${r.employee_code})</div></div>
                    <div class="col-6"><span class="text-gray">Kantor</span><div class="fw-bold">${r.office_name}</div></div>
                    <div class="col-6"><span class="text-gray">Jenis</span><div class="fw-bold">${typeLabels[r.type] || r.type}</div></div>
                    <div class="col-6"><span class="text-gray">Tanggal</span><div class="fw-bold">${dateRangeText(r)}</div></div>
                    ${r.type === 'OVERTIME'
                        ? (r.status === 'REJECTED'
                            ? `<div class="col-6"><span class="text-gray">Jam Lembur</span><div class="fw-bold">${(r.time || '-').substring(0, 5)} - ${(r.end_time || '-').substring(0, 5)} ${r.tz_label || ''}</div></div>`
                            : `<div class="col-12"><div class="p-2 rounded border bg-light">
                                  <div class="fw-bold mb-2"><i class="bi bi-pencil-square me-1"></i>Tanggal &amp; Jam Lembur <span class="text-gray fw-normal">(bisa diubah admin, ${r.tz_label || ''})</span></div>
                                  <div class="row g-2">
                                      <div class="col-12 col-md-4"><label class="form-label small mb-0">Tanggal</label><input type="date" class="form-control form-control-sm" id="editOtDate" value="${r.date || ''}"></div>
                                      <div class="col-6 col-md-4"><label class="form-label small mb-0">Jam Mulai</label><input type="time" class="form-control form-control-sm" id="editOtStart" value="${(r.time || '').substring(0, 5)}"></div>
                                      <div class="col-6 col-md-4"><label class="form-label small mb-0">Jam Selesai</label><input type="time" class="form-control form-control-sm" id="editOtEnd" value="${(r.end_time || '').substring(0, 5)}"></div>
                                  </div>
                              </div></div>`)
                        : (r.time ? `<div class="col-6"><span class="text-gray">Jam</span><div class="fw-bold">${r.time}</div></div>` : '')}
                    <div class="col-6"><span class="text-gray">Status</span><div>${statusBadge(r.status)}</div></div>
                </div>
                <div class="mb-3">
                    <span class="text-gray small">Keterangan</span>
                    <p class="mb-0">${r.reason}</p>
                </div>
                <div class="mb-2">
                    <span class="text-gray small">Lampiran</span>
                    <div class="mt-1">${attachHtml}</div>
                </div>
                ${r.status === 'REJECTED' && r.rejection_reason ? `<div class="alert alert-danger small py-2 mt-3"><strong>Alasan ditolak:</strong> ${r.rejection_reason}</div>` : ''}
                ${r.status !== 'PENDING' && r.approved_by_name ? `<p class="text-gray small mb-0">Diproses oleh ${r.approved_by_name} pada ${(r.approved_at || '').substring(0, 16).replace('T', ' ')} ${r.tz_label}</p>` : ''}
            `;

            const footer = document.getElementById('detailFooter');
            const isOvertime = r.type === 'OVERTIME';
            if (r.status === 'PENDING') {
                footer.innerHTML = `
                    <button class="btn btn-outline-danger" id="btnRejectFromDetail"><i class="bi bi-x-lg me-1"></i>Tolak</button>
                    ${isOvertime ? '<button class="btn btn-outline-at-primary" id="btnSaveOvertime"><i class="bi bi-save me-1"></i>Simpan Jam</button>' : ''}
                    <button class="btn btn-at-primary" id="btnApproveFromDetail"><i class="bi bi-check-lg me-1"></i>Setujui</button>
                `;
                document.getElementById('btnApproveFromDetail').addEventListener('click', () => approveRequest(r.id, isOvertime));
                if (isOvertime) document.getElementById('btnSaveOvertime').addEventListener('click', () => saveOvertime(r.id));
                document.getElementById('btnRejectFromDetail').addEventListener('click', () => {
                    detailModal.hide();
                    document.getElementById('rejectId').value = r.id;
                    document.getElementById('rejectReason').value = '';
                    rejectModal.show();
                });
            } else if (isOvertime && r.status === 'APPROVED') {
                footer.innerHTML = `<button class="btn btn-at-primary" id="btnSaveOvertime"><i class="bi bi-save me-1"></i>Simpan Perubahan Jam</button>`;
                document.getElementById('btnSaveOvertime').addEventListener('click', () => saveOvertime(r.id));
            } else {
                footer.innerHTML = '';
            }
        });
    }

    function overtimeEditData() {
        const fd = new FormData();
        fd.append('date', document.getElementById('editOtDate').value);
        fd.append('time', document.getElementById('editOtStart').value);
        fd.append('end_time', document.getElementById('editOtEnd').value);
        return fd;
    }

    function saveOvertime(id) {
        fetch(ADMIN_BASE_URL + 'admin/requests/update_overtime/' + id, { method: 'POST', body: overtimeEditData() })
            .then(r => r.json()).then(res => {
                alert(res.message);
                if (res.success) { detailModal.hide(); table.ajax.reload(null, false); }
            });
    }

    function approveRequest(id, isOvertime) {
        if (!confirm('Setujui pengajuan ini?')) return;
        // Lembur: jam yang tampil di form (termasuk yang diubah admin) ikut disimpan saat menyetujui.
        fetch(ADMIN_BASE_URL + 'admin/requests/approve/' + id, { method: 'POST', body: isOvertime ? overtimeEditData() : null })
            .then(r => r.json()).then(res => {
                if (res.success) { detailModal.hide(); table.ajax.reload(null, false); }
                else alert(res.message);
            });
    }

    document.getElementById('btnAddOvertime').addEventListener('click', () => {
        document.getElementById('overtimeForm').reset();
        document.getElementById('otDate').value = todayStr;
        overtimeModal.show();
    });
    document.getElementById('overtimeForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const fd = new FormData();
        fd.append('employee_id', document.getElementById('otEmployee').value);
        fd.append('date', document.getElementById('otDate').value);
        fd.append('time', document.getElementById('otStart').value);
        fd.append('end_time', document.getElementById('otEnd').value);
        fd.append('reason', document.getElementById('otReason').value);
        fetch(ADMIN_BASE_URL + 'admin/requests/create_overtime', { method: 'POST', body: fd })
            .then(r => r.json()).then(res => {
                alert(res.message);
                if (res.success) { overtimeModal.hide(); table.ajax.reload(null, false); }
            });
    });

    // ---------------- Input Kendala ----------------
    function escHtml(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    }
    const incOfficeBoxes = () => Array.from(document.querySelectorAll('.inc-office:not(:disabled)'));
    function updateIncidentSummary() {
        const checked = incOfficeBoxes().filter(cb => cb.checked);
        const total = checked.reduce((sum, cb) => sum + (parseInt(cb.dataset.count, 10) || 0), 0);
        document.getElementById('incSummary').textContent = checked.length
            ? `${checked.length} kantor dipilih, ${total} karyawan aktif akan dicatat absen ${INC_LABELS[document.getElementById('incType').value]}.`
            : 'Belum ada kantor yang dipilih.';
        const all = document.getElementById('incOfficeAll');
        if (all) all.checked = checked.length > 0 && checked.length === incOfficeBoxes().length;
    }
    incOfficeBoxes().forEach(cb => cb.addEventListener('change', updateIncidentSummary));
    const incAll = document.getElementById('incOfficeAll');
    if (incAll) incAll.addEventListener('change', function () {
        incOfficeBoxes().forEach(cb => { cb.checked = incAll.checked; });
        updateIncidentSummary();
    });

    const INC_TIMES = { CHECK_IN: '07:50', CHECK_OUT: '17:00' };
    const INC_LABELS = { CHECK_IN: 'masuk', CHECK_OUT: 'pulang' };
    function updateIncidentTime() {
        const t = document.getElementById('incType').value;
        document.getElementById('incTimeLabel').textContent = INC_TIMES[t];
        updateIncidentSummary();
    }
    document.getElementById('incType').addEventListener('change', updateIncidentTime);

    document.getElementById('btnAddIncident').addEventListener('click', () => {
        document.getElementById('incidentForm').reset();
        document.getElementById('incDate').value = todayStr;
        updateIncidentTime();
        updateIncidentSummary();
        incidentModal.show();
    });

    document.getElementById('incidentForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const checked = incOfficeBoxes().filter(cb => cb.checked);
        if (!checked.length) { alert('Pilih minimal satu kantor yang terdampak.'); return; }
        const total = checked.reduce((sum, cb) => sum + (parseInt(cb.dataset.count, 10) || 0), 0);
        const incT = document.getElementById('incType').value;
        if (!confirm(`Catat absen ${INC_LABELS[incT]} jam ${INC_TIMES[incT]} untuk ${total} karyawan di ${checked.length} kantor?\n\nTindakan ini langsung menyimpan data absensi.`)) return;

        const fd = new FormData();
        fd.append('title', document.getElementById('incTitle').value);
        fd.append('date', document.getElementById('incDate').value);
        fd.append('type', document.getElementById('incType').value);
        fd.append('description', document.getElementById('incDesc').value);
        checked.forEach(cb => fd.append('office_ids[]', cb.value));

        const btn = document.getElementById('incSubmit');
        btn.disabled = true;
        fetch(ADMIN_BASE_URL + 'admin/requests/create_incident', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                alert(res.message);
                if (res.success) incidentModal.hide();
            })
            .catch(() => alert('Gagal menghubungi server. Coba lagi.'))
            .finally(() => { btn.disabled = false; });
    });

    document.getElementById('btnIncidentHistory').addEventListener('click', () => {
        const body = document.getElementById('incidentHistoryBody');
        body.innerHTML = '<tr><td colspan="6" class="text-center text-gray py-4">Memuat...</td></tr>';
        incidentHistoryModal.show();
        fetch(ADMIN_BASE_URL + 'admin/requests/incident_list').then(r => r.json()).then(res => {
            if (res.ready === false) {
                body.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Fitur Kendala belum aktif: jalankan database/migration_incident.sql.</td></tr>';
                return;
            }
            if (!res.data.length) {
                body.innerHTML = '<tr><td colspan="6" class="text-center text-gray py-4">Belum ada kendala yang diinput.</td></tr>';
                return;
            }
            body.innerHTML = res.data.map(r => `
                <tr>
                    <td>${escHtml((r.created_at || '').substring(0, 16))}<div class="text-gray" style="font-size:11px;">${escHtml(r.created_by_name || '-')}</div></td>
                    <td><div class="fw-bold">${escHtml(r.title)}</div>${r.description ? `<div class="text-gray" style="font-size:11px;">${escHtml(r.description)}</div>` : ''}</td>
                    <td>${escHtml(r.incident_date)}<div class="text-gray" style="font-size:11px;">Absen ${r.type === 'CHECK_OUT' ? 'Pulang' : 'Masuk'} ${escHtml((r.check_in_time || '').substring(0, 5))}</div></td>
                    <td>${escHtml(r.office_names)}</td>
                    <td class="text-end">${escHtml(r.total_recorded)} / ${escHtml(r.total_employees)}</td>
                    <td class="text-end">${escHtml(r.total_skipped)}</td>
                </tr>`).join('');
        }).catch(() => {
            body.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Gagal memuat riwayat.</td></tr>';
        });
    });

    $('#tblRequests tbody').on('click', '.btn-detail', function () { openDetail($(this).data('id')); });

    document.getElementById('rejectForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const id = document.getElementById('rejectId').value;
        const fd = new FormData();
        fd.append('reason', document.getElementById('rejectReason').value);
        fetch(ADMIN_BASE_URL + 'admin/requests/reject/' + id, { method: 'POST', body: fd })
            .then(r => r.json()).then(res => {
                if (res.success) { rejectModal.hide(); table.ajax.reload(null, false); }
                else alert(res.message);
            });
    });
});
</script>
