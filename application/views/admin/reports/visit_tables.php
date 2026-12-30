<?php /* Dipakai bersama oleh halaman laporan dan versi cetak. */ ?>
<h6 class="fw-bold p-3 mb-0">Rekap per Karyawan</h6>
<div class="table-responsive">
    <table class="table table-at table-hover align-middle w-100">
        <thead><tr><th>Karyawan</th><th>Jenis</th><th>Kantor</th><th>Dijadwalkan</th><th>Selesai</th><th>Belum Check Out</th><th>Belum Dikunjungi</th><th>Dikunjungi</th><th>Total Durasi</th></tr></thead>
        <tbody>
            <?php if (empty($summary)): ?><tr><td colspan="9" class="text-center text-gray py-4">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
            <?php foreach ($summary as $s): ?>
                <tr>
                    <td>
                        <?php if (!empty($linkQuery)): ?>
                            <a href="<?= site_url('admin/visit_reports') . '?' . html_escape(http_build_query(array_merge($linkQuery, array('employee_id' => $s['employee_id'])))) ?>"><?= html_escape($s['employee_name']) ?></a>
                        <?php else: ?><?= html_escape($s['employee_name']) ?><?php endif; ?>
                    </td>
                    <td><?= $s['role_label'] ?></td>
                    <td><?= html_escape($s['office_name']) ?></td>
                    <td><?= $s['planned'] ?></td>
                    <td><?= $s['done'] ?></td>
                    <td><?= $s['open'] ?></td>
                    <td><?= $s['missed'] ?></td>
                    <td><?= $s['percent'] ?>%</td>
                    <td><?= intdiv($s['minutes'], 60) ?> j <?= $s['minutes'] % 60 ?> m</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h6 class="fw-bold p-3 mb-0">Detail Kunjungan</h6>
<div class="table-responsive">
    <table class="table table-at table-hover align-middle w-100">
        <thead><tr><th>Tanggal</th><th>Karyawan</th><th>Outlet</th><th>Check In</th><th>Check Out</th><th>Durasi</th><th>Status</th><th>Catatan Hasil</th></tr></thead>
        <tbody>
            <?php if (empty($rows)): ?><tr><td colspan="8" class="text-center text-gray py-4">Tidak ada data pada periode ini.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): $tz = office_tz_label($r['office_timezone'] ?? null); ?>
                <tr>
                    <td><?= html_escape($r['visit_date']) ?></td>
                    <td><?= html_escape($r['employee_name']) ?></td>
                    <td><?= html_escape($r['outlet_code'] . ' - ' . $r['outlet_name']) ?></td>
                    <td><?= $r['check_in_time'] ? substr($r['check_in_time'], 11, 5) . ' ' . $tz : '-' ?></td>
                    <td><?= $r['check_out_time'] ? substr($r['check_out_time'], 11, 5) . ' ' . $tz : '-' ?></td>
                    <td><?= $r['duration'] !== null ? $r['duration'] . ' m' : '-' ?></td>
                    <td><?= $r['status_label'] ?></td>
                    <td><?= html_escape($r['result_notes'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
