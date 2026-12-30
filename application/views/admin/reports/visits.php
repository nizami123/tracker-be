<div class="mb-3">
    <h4 class="fw-bold mb-0">Laporan Kunjungan</h4>
    <p class="text-gray small mb-0">Default periode: bulan berjalan. Klik nama untuk melihat satu karyawan saja.</p>
</div>

<div class="at-card p-3 mb-3">
    <form method="get" action="<?= site_url('admin/visit_reports') ?>" class="row g-3 align-items-end">
        <div class="col-6 col-md-3"><label class="form-label small fw-bold">Tanggal</label><input type="date" class="form-control" name="date_from" value="<?= html_escape($filters['date_from']) ?>"></div>
        <div class="col-6 col-md-3"><label class="form-label small fw-bold">Sampai Tanggal</label><input type="date" class="form-control" name="date_to" value="<?= html_escape($filters['date_to']) ?>"></div>
        <?php if ($isSuperAdmin): ?>
        <div class="col-6 col-md-3"><label class="form-label small fw-bold">Kantor</label>
            <select class="form-select" name="office_id"><option value="">Semua</option>
                <?php foreach ($offices as $o): ?><option value="<?= (int) $o['id'] ?>" <?= $filters['office_id'] == $o['id'] ? 'selected' : '' ?>><?= html_escape($o['name']) ?></option><?php endforeach; ?>
            </select></div>
        <?php endif; ?>
        <div class="col-6 col-md-3"><label class="form-label small fw-bold">Karyawan</label>
            <select class="form-select" name="employee_id"><option value="">Semua</option>
                <?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>" <?= $filters['employee_id'] == $e['id'] ? 'selected' : '' ?>><?= html_escape($e['name']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="col-12 d-flex gap-2 flex-wrap">
            <button type="submit" class="btn btn-at-primary"><i class="bi bi-search me-1"></i>Tampilkan</button>
            <a href="<?= site_url('admin/visit_reports') ?>" class="btn btn-outline-secondary">Reset</a>
            <?php $query = html_escape(http_build_query($filters)); ?>
            <a href="<?= site_url('admin/visit_reports/export_summary') . '?' . $query ?>" class="btn btn-outline-at-primary ms-auto">Excel Rekap</a>
            <a href="<?= site_url('admin/visit_reports/export_detail') . '?' . $query ?>" class="btn btn-outline-at-primary">Excel Detail</a>
            <a href="<?= site_url('admin/visit_reports/export_pdf') . '?' . $query ?>" target="_blank" class="btn btn-outline-at-primary">PDF</a>
        </div>
    </form>
</div>

<div class="at-card">
    <?php $this->load->view('admin/reports/visit_tables', array('summary' => $summary, 'rows' => $rows, 'linkQuery' => $filters)); ?>
</div>
