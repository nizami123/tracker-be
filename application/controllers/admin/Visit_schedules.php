<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/MY_Admin_Controller.php';

/** Jadwal & riwayat kunjungan Sales/Sopir. Input perorangan maupun massal. */
class Visit_schedules extends MY_Admin_Controller
{
    const MAX_ROWS = 5000;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Admin_visit_model');
    }

    public function index()
    {
        $this->render('admin/visit_schedules/index', array(
            'activeMenu' => 'jadwal_kunjungan',
            'pageTitle'  => 'Jadwal Kunjungan',
            'visitors'   => $this->Admin_visit_model->visitors($this->officeScope()),
            'outlets'    => $this->Admin_visit_model->outlets($this->officeScope(), true),
        ));
    }

    public function list_data()
    {
        $from = (string) $this->input->get('from');
        $to = (string) $this->input->get('to');
        if (!valid_date_string($from) || !valid_date_string($to)) $from = $to = today_date();
        $this->json(array('data' => $this->Admin_visit_model->visits($this->officeScope(), $from, $to)));
    }

    /** Semua sales terpilih x semua outlet terpilih x semua tanggal yang cocok. */
    public function save()
    {
        $from = (string) $this->input->post('date_from');
        $to = (string) $this->input->post('date_to');
        $days = array_map('intval', (array) $this->input->post('days')); // 1=Senin .. 7=Minggu
        $employeeIds = array_unique(array_map('intval', (array) $this->input->post('employee_ids')));
        $outletIds = array_unique(array_map('intval', (array) $this->input->post('outlet_ids')));
        $notes = mb_substr(trim((string) $this->input->post('notes')), 0, 255);

        if (!valid_date_string($from) || !valid_date_string($to) || $to < $from) return $this->fail('Rentang tanggal tidak valid');
        if ((strtotime($to) - strtotime($from)) / 86400 > 92) return $this->fail('Rentang tanggal maksimal 3 bulan');
        if (!$employeeIds || !$outletIds || !$days) return $this->fail('Pilih hari, minimal 1 sales/sopir, dan 1 outlet');

        // Id dari browser tidak dipercaya: cocokkan dengan daftar yang boleh dikelola admin ini.
        $visitors = array_column($this->Admin_visit_model->visitors($this->officeScope()), 'office_id', 'id');
        $outlets = array_column($this->Admin_visit_model->outlets($this->officeScope(), true), 'office_id', 'id');
        foreach ($employeeIds as $e) if (!isset($visitors[$e])) return $this->fail('Ada sales/sopir yang tidak valid');
        foreach ($outletIds as $o) if (!isset($outlets[$o])) return $this->fail('Ada outlet yang tidak valid');

        $rows = array();
        $skipped = 0;
        for ($d = new DateTime($from); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) {
            if (!in_array((int) $d->format('N'), $days, true)) continue;
            $date = $d->format('Y-m-d');
            foreach ($employeeIds as $e) {
                foreach ($outletIds as $o) {
                    if ($this->Admin_visit_model->visitExists($e, $o, $date)) { $skipped++; continue; }
                    $rows[] = array(
                        'employee_id' => $e, 'outlet_id' => $o, 'visit_date' => $date,
                        'notes' => $notes ?: null, 'created_by' => (int) $this->adminUser['id'], 'created_at' => now_datetime(),
                    );
                    if (count($rows) > self::MAX_ROWS) return $this->fail('Terlalu banyak jadwal sekaligus (maksimal ' . self::MAX_ROWS . ')');
                }
            }
        }

        if (!$this->Admin_visit_model->insertVisits($rows)) return $this->fail('Gagal menyimpan jadwal', 500);
        $this->json(array('success' => true, 'message' => count($rows) . ' jadwal ditambahkan, ' . $skipped . ' dilewati karena sudah ada'));
    }

    public function delete($id)
    {
        $visit = $this->owned($id);
        if (!$visit) return $this->fail('Jadwal tidak ditemukan', 404);
        if (!$this->Admin_visit_model->deleteVisit((int) $id)) return $this->fail('Jadwal yang sudah di-check-in tidak bisa dihapus', 409);
        $this->json(array('success' => true));
    }

    public function force_checkout($id)
    {
        $visit = $this->owned($id);
        if (!$visit) return $this->fail('Jadwal tidak ditemukan', 404);
        $tz = employee_timezone(array('office_id' => $visit['office_id']));
        if (!$this->Admin_visit_model->forceCheckOut((int) $id, now_datetime($tz))) return $this->fail('Kunjungan tidak sedang check-in', 409);
        $this->json(array('success' => true));
    }

    private function owned($id)
    {
        if ($this->input->method() !== 'post') return null;
        $visit = $this->Admin_visit_model->visit((int) $id);
        if (!$visit || ($this->officeScope() && (int) $visit['office_id'] !== $this->officeScope())) return null;
        return $visit;
    }

    private function fail(string $message, int $code = 422)
    {
        $this->json(array('success' => false, 'message' => $message), $code);
    }
}
