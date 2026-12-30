<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/MY_Admin_Controller.php';

/** Laporan kunjungan outlet per karyawan (Sales & Sopir). */
class Visit_reports extends MY_Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Admin_visit_model');
        $this->load->model('Admin_office_model');
        $this->load->helper('export');
    }

    private function filters(): array
    {
        $from = (string) $this->input->get('date_from');
        $to = (string) $this->input->get('date_to');
        return array(
            'date_from'   => valid_date_string($from) ? $from : date('Y-m-01'),
            'date_to'     => valid_date_string($to) ? $to : date('Y-m-d'),
            // ADMIN_KANTOR selalu dikunci ke kantornya, apa pun isi URL.
            'office_id'   => $this->officeScope() ?: (int) $this->input->get('office_id'),
            'employee_id' => (int) $this->input->get('employee_id'),
        );
    }

    private function data(array $f): array
    {
        return $this->Admin_visit_model->report($f['date_from'], $f['date_to'], $f['office_id'] ?: null, $f['employee_id'] ?: null);
    }

    public function index()
    {
        $f = $this->filters();
        $this->render('admin/reports/visits', array_merge($this->data($f), array(
            'activeMenu' => 'laporan_kunjungan',
            'pageTitle'  => 'Laporan Kunjungan',
            'filters'    => $f,
            'offices'    => $this->Admin_office_model->getAll(),
            'employees'  => $this->Admin_visit_model->reportEmployees($this->officeScope()),
        )));
    }

    public function export_summary()
    {
        $f = $this->filters();
        export_excel(
            'rekap_kunjungan_' . $f['date_from'] . '_' . $f['date_to'],
            array('Karyawan', 'Kode', 'Jenis', 'Kantor', 'Dijadwalkan', 'Selesai', 'Belum Check Out', 'Belum Dikunjungi', 'Dikunjungi (%)', 'Total Durasi (menit)'),
            $this->data($f)['summary'],
            array('employee_name', 'employee_code', 'role_label', 'office_name', 'planned', 'done', 'open', 'missed', 'percent', 'minutes')
        );
    }

    public function export_detail()
    {
        $f = $this->filters();
        $time = function ($value, $row) {
            return $value ? substr($value, 11, 5) . ' ' . office_tz_label($row['office_timezone'] ?? null) : '-';
        };
        export_excel(
            'detail_kunjungan_' . $f['date_from'] . '_' . $f['date_to'],
            array('Tanggal', 'Karyawan', 'Kode', 'Kode Outlet', 'Outlet', 'Check In', 'Jarak Masuk (m)', 'Check Out', 'Jarak Keluar (m)', 'Durasi (menit)', 'Status', 'Catatan Hasil'),
            $this->data($f)['rows'],
            array(
                'visit_date', 'employee_name', 'employee_code', 'outlet_code', 'outlet_name',
                function ($r) use ($time) { return $time($r['check_in_time'], $r); },
                function ($r) { return $r['check_in_distance'] !== null ? round($r['check_in_distance']) : '-'; },
                function ($r) use ($time) { return $time($r['check_out_time'], $r); },
                function ($r) { return $r['check_out_distance'] !== null ? round($r['check_out_distance']) : '-'; },
                function ($r) { return $r['duration'] !== null ? $r['duration'] : '-'; },
                'status_label', 'result_notes',
            )
        );
    }

    public function export_pdf()
    {
        $f = $this->filters();
        $this->load->view('admin/reports/print_visits', array_merge($this->data($f), array('filters' => $f)));
    }
}
