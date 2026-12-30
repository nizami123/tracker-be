<?php
// Small local helper so each menu item below stays a one-liner.
if (!function_exists('at_nav_link')) {
    function at_nav_link(string $key, string $active, string $url, string $icon, string $label): void
    {
        $isActive = ($active === $key) ? ' active' : '';
        echo '<li><a href="' . site_url($url) . '" class="nav-link' . $isActive . '">'
            . '<i class="bi ' . $icon . '"></i><span>' . $label . '</span></a></li>';
    }
}
$active = $activeMenu ?? '';

// Grup menu: judul => array(ikon, daftar item [key, url, ikon, label]).
$groups = array(
    'Master Data' => array('bi-database', array(
        array('master_kantor', 'admin/offices', 'bi-building', 'Kantor'),
        array('master_karyawan', 'admin/employees', 'bi-people', 'Karyawan'),
        array('master_outlet', 'admin/outlets', 'bi-shop', 'Outlet'),
        array('master_kendaraan', 'admin/vehicles', 'bi-truck', 'Kendaraan'),
        array('master_admin', 'admin/admin_users', 'bi-shield-lock', 'User Admin'),
        array('master_libur', 'admin/holidays', 'bi-calendar-x', 'Hari Libur'),
        array('master_shift', 'admin/shifts', 'bi-clock', 'Master Shift'),
    )),
    'Absensi' => array('bi-calendar-check', array(
        array('jadwal_shift', 'admin/shift_schedules', 'bi-calendar-week', 'Jadwal Shift'),
        array('history_absensi', 'admin/attendances', 'bi-calendar-check', 'History Absensi'),
        array('tracking_karyawan', 'admin/attendance_tracking', 'bi-geo-alt', 'Tracking Karyawan'),
    )),
    'Kunjungan' => array('bi-pin-map', array(
        array('jadwal_kunjungan', 'admin/visit_schedules', 'bi-pin-map', 'Jadwal Kunjungan'),
    )),
    'Pengajuan' => array('bi-file-earmark-text', array(
        array('pengajuan', 'admin/requests?status=PENDING', 'bi-file-earmark-text', 'Pengajuan'),
        array('riwayat_pengajuan', 'admin/requests', 'bi-clock-history', 'Riwayat Pengajuan'),
    )),
    'Pengiriman Kendaraan' => array('bi-truck', array(
        array('history_pengiriman', 'admin/deliveries', 'bi-truck-front', 'History Pengiriman'),
        array('tracking_kendaraan', 'admin/delivery_tracking', 'bi-signpost-2', 'Tracking Kendaraan'),
    )),
    'Laporan' => array('bi-bar-chart', array(
        array('laporan_absensi', 'admin/reports/attendance', 'bi-bar-chart', 'Laporan Absensi'),
        array('laporan_kalender_absensi', 'admin/reports/attendance_calendar', 'bi-calendar3-week', 'Kalender Absensi'),
        array('laporan_pengajuan', 'admin/reports/requests', 'bi-bar-chart', 'Laporan Pengajuan'),
        array('laporan_pengiriman', 'admin/reports/deliveries', 'bi-bar-chart', 'Laporan Pengiriman'),
        array('laporan_kunjungan', 'admin/visit_reports', 'bi-bar-chart', 'Laporan Kunjungan'),
    )),
);
?>
<style>
/* Ditaruh di sini agar tidak tergantung cache admin.css. */
.at-sidebar .at-menu, .at-sidebar .at-submenu { list-style: none; margin: 0; padding: 0; width: 100%; }
.at-sidebar .at-menu li { width: 100%; }
.at-sidebar .at-menu .nav-link { display: flex; align-items: center; gap: 12px; padding: 11px 16px; margin: 5px 12px; font-size: 14px; border-radius: 10px; text-decoration: none; }
.at-sidebar .at-menu .nav-link i { font-size: 16px; width: 20px; text-align: center; }
.at-sidebar .at-menu-toggle { width: calc(100% - 24px) !important; border: 0; background: transparent; text-align: left; }
.at-sidebar .at-menu .at-menu-caret { margin-left: auto; font-size: 12px; transition: transform .2s; }
.at-sidebar .at-menu-toggle.collapsed .at-menu-caret { transform: rotate(-90deg); }
.at-sidebar .at-submenu .nav-link { padding-left: 34px; font-size: 13.5px; }
</style>
<div class="offcanvas-lg offcanvas-start at-sidebar" tabindex="-1" id="atSidebar" aria-labelledby="atSidebarLabel">
    <div class="offcanvas-header d-lg-none border-bottom">
        <h6 class="offcanvas-title" id="atSidebarLabel">Menu</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#atSidebar"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column p-0">
        <nav class="py-2">
            <ul class="at-menu" id="atMenu">
                <?php at_nav_link('dashboard', $active, 'admin/dashboard', 'bi-speedometer2', 'Dashboard'); ?>
                <?php at_nav_link('monitoring_aktif', $active, 'admin/monitoring', 'bi-broadcast', 'Tracking Aktif'); ?>

                <?php $no = 0; foreach ($groups as $title => [$icon, $items]): $no++; $open = in_array($active, array_column($items, 0), true); ?>
                    <li>
                        <button type="button" class="nav-link at-menu-toggle<?= $open ? '' : ' collapsed' ?>" data-bs-toggle="collapse" data-bs-target="#atGroup<?= $no ?>" aria-expanded="<?= $open ? 'true' : 'false' ?>">
                            <i class="bi <?= $icon ?>"></i><span><?= $title ?></span><i class="bi bi-chevron-down at-menu-caret"></i>
                        </button>
                        <ul class="at-submenu collapse<?= $open ? ' show' : '' ?>" id="atGroup<?= $no ?>" data-bs-parent="#atMenu">
                            <?php foreach ($items as [$key, $url, $itemIcon, $label]) at_nav_link($key, $active, $url, $itemIcon, $label); ?>
                        </ul>
                    </li>
                <?php endforeach; ?>

                <?php at_nav_link('profil', $active, 'admin/profile', 'bi-person-circle', 'Profil'); ?>
                <li>
                    <a href="<?= site_url('admin/auth/logout') ?>" class="nav-link text-danger">
                        <i class="bi bi-box-arrow-right"></i><span>Logout</span>
                    </a>
                </li>
            </ul>
        </nav>

        <div class="mt-auto p-3">
            <div class="at-card p-3 text-center" style="background: var(--at-primary-light); border:none;">
                <div class="fw-bold" style="color: var(--at-primary); font-size: 12.5px;">
                    <?php if (($admin['role'] ?? '') === 'SUPER_ADMIN'): ?>
                        <i class="bi bi-globe-asia-australia me-1"></i>Akses: Semua Kantor
                    <?php else: ?>
                        <i class="bi bi-building me-1"></i>Akses: Kantor Sendiri
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="at-main">
    <div class="at-content">