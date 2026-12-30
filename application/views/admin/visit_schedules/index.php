<div class="mb-3">
    <h4 class="fw-bold mb-0">Jadwal Kunjungan</h4>
    <p class="text-gray small mb-0">Pilih satu atau banyak Sales/Sopir dan outlet. Tahan Ctrl/Cmd untuk memilih lebih dari satu.</p>
</div>

<div class="at-card p-3 mb-3">
    <form id="visitForm" class="row g-3">
        <div class="col-md-6">
            <label class="form-label small fw-bold">Sales / Sopir</label>
            <input type="search" class="form-control form-control-sm mb-1 js-filter" data-target="selEmployees" placeholder="Cari...">
            <select multiple size="8" class="form-select" name="employee_ids[]" id="selEmployees">
                <?php foreach ($visitors as $v): ?><option value="<?= (int) $v['id'] ?>"><?= html_escape($v['name'] . ' (' . ($v['role'] === 'DRIVER' ? 'Sopir' : 'Sales') . ')') ?></option><?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-link btn-sm p-0 js-all" data-target="selEmployees">Pilih semua</button>
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-bold">Outlet</label>
            <input type="search" class="form-control form-control-sm mb-1 js-filter" data-target="selOutlets" placeholder="Cari...">
            <select multiple size="8" class="form-select" name="outlet_ids[]" id="selOutlets">
                <?php foreach ($outlets as $o): ?><option value="<?= (int) $o['id'] ?>"><?= html_escape($o['code'] . ' - ' . $o['name']) ?></option><?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-link btn-sm p-0 js-all" data-target="selOutlets">Pilih semua</button>
        </div>
        <div class="col-md-3"><label class="form-label small fw-bold">Dari Tanggal</label><input type="date" class="form-control" name="date_from" value="<?= today_date() ?>" required></div>
        <div class="col-md-3"><label class="form-label small fw-bold">Sampai Tanggal</label><input type="date" class="form-control" name="date_to" value="<?= today_date() ?>" required></div>
        <div class="col-md-6">
            <label class="form-label small fw-bold d-block">Hari</label>
            <?php foreach (array(1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min') as $n => $label): ?>
                <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="days[]" value="<?= $n ?>" checked> <?= $label ?></label>
            <?php endforeach; ?>
        </div>
        <div class="col-md-9"><input class="form-control" name="notes" maxlength="255" placeholder="Catatan untuk kunjungan (opsional)"></div>
        <div class="col-md-3 d-grid"><button class="btn btn-at-primary" type="submit">Tambah Jadwal</button></div>
    </form>
</div>

<div class="at-card">
    <div class="d-flex gap-2 p-3 align-items-center flex-wrap">
        <span class="small fw-bold">Tampilkan</span>
        <input type="date" id="filterFrom" class="form-control form-control-sm w-auto" value="<?= today_date() ?>">
        <span>s/d</span>
        <input type="date" id="filterTo" class="form-control form-control-sm w-auto" value="<?= today_date() ?>">
    </div>
    <div class="table-responsive">
        <table class="table table-at table-hover align-middle w-100" id="tblVisits">
            <thead><tr><th>Tanggal</th><th>Nama</th><th>Outlet</th><th>Check In</th><th>Check Out</th><th>Status</th><th>Catatan Hasil</th><th class="text-end">Aksi</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const esc = s => $('<div>').text(s ?? '').html();
    const from = document.getElementById('filterFrom'), to = document.getElementById('filterTo');
    const time = (d, row) => d ? esc(d.substring(11, 16)) + ' ' + esc(row.office_timezone || 'WIB') : '-';
    const state = r => r.check_out_time ? ['Selesai', 'green'] : (r.check_in_time ? ['Sedang check in', 'blue'] : ['Belum', 'gray']);

    const table = $('#tblVisits').DataTable({
        ajax: { url: ADMIN_BASE_URL + 'admin/visit_schedules/list_data', data: d => { d.from = from.value; d.to = to.value; }, dataSrc: 'data' },
        order: [[0, 'desc']],
        columns: [
            { data: 'visit_date' },
            { data: 'employee_name', render: esc },
            { data: 'outlet_name', render: esc },
            { data: 'check_in_time', render: (d, t, r) => time(d, r) },
            { data: 'check_out_time', render: (d, t, r) => time(d, r) },
            { data: null, render: r => `<span class="badge-at badge-at-${state(r)[1]}">${state(r)[0]}</span>` },
            { data: 'result_notes', render: d => esc(d || '-') },
            { data: null, orderable: false, className: 'text-end', render: r => {
                if (!r.check_in_time) return '<button class="btn btn-sm btn-outline-danger btn-act" data-act="delete" title="Hapus"><i class="bi bi-trash"></i></button>';
                if (!r.check_out_time) return '<button class="btn btn-sm btn-outline-warning btn-act" data-act="force_checkout">Tutup paksa</button>';
                return '';
            } }
        ],
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.11/i18n/id.json' }
    });

    [from, to].forEach(el => el.addEventListener('change', () => table.ajax.reload()));

    document.querySelectorAll('.js-filter').forEach(input => input.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('#' + this.dataset.target + ' option').forEach(o => o.hidden = !o.text.toLowerCase().includes(q));
    }));
    // "Pilih semua" hanya memilih yang sedang tampil (sesuai pencarian).
    document.querySelectorAll('.js-all').forEach(btn => btn.addEventListener('click', function () {
        document.querySelectorAll('#' + this.dataset.target + ' option').forEach(o => o.selected = !o.hidden);
    }));

    document.getElementById('visitForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const button = this.querySelector('[type=submit]');
        button.disabled = true;
        fetch(ADMIN_BASE_URL + 'admin/visit_schedules/save', { method: 'POST', body: new FormData(this) })
            .then(r => r.json())
            .then(res => {
                alert(res.message);
                if (!res.success) return;
                from.value = this.date_from.value; to.value = this.date_to.value;
                table.ajax.reload();
            })
            .catch(() => alert('Gagal menyimpan jadwal'))
            .finally(() => button.disabled = false);
    });

    $('#tblVisits tbody').on('click', '.btn-act', function () {
        const row = table.row($(this).closest('tr')).data(), act = this.dataset.act;
        if (!confirm(act === 'delete' ? 'Hapus jadwal ini?' : 'Tutup paksa kunjungan ini?')) return;
        fetch(ADMIN_BASE_URL + 'admin/visit_schedules/' + act + '/' + row.id, { method: 'POST' }).then(r => r.json())
            .then(res => res.success ? table.ajax.reload(null, false) : alert(res.message));
    });
});
</script>
