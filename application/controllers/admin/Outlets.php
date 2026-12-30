<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/MY_Admin_Controller.php';

/** Master Outlet. ADMIN_KANTOR hanya mengelola outlet kantornya sendiri. */
class Outlets extends MY_Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Admin_visit_model');
    }

    public function index()
    {
        $this->load->model('Admin_office_model');
        $offices = $this->Admin_office_model->getAll();
        if ($this->officeScope()) {
            $offices = array_values(array_filter($offices, function ($o) { return (int) $o['id'] === $this->officeScope(); }));
        }
        $this->render('admin/outlets/index', array('activeMenu' => 'master_outlet', 'pageTitle' => 'Master Outlet', 'offices' => $offices));
    }

    public function list_data()
    {
        $this->json(array('data' => $this->Admin_visit_model->outlets($this->officeScope())));
    }

    private function allowed($outlet): bool
    {
        return $outlet && (!$this->officeScope() || (int) $outlet['office_id'] === $this->officeScope());
    }

    public function save()
    {
        $post = function ($k) { return trim((string) $this->input->post($k)); };
        $id = (int) $post('id');
        $officeId = (int) $post('office_id');
        $code = $post('code');
        $name = $post('name');
        $lat = $post('latitude');
        $lng = $post('longitude');

        if ($code === '' || $name === '' || $officeId <= 0) return $this->fail('Kantor, kode, dan nama wajib diisi');
        if (!is_numeric($lat) || !is_numeric($lng) || abs($lat) > 90 || abs($lng) > 180) return $this->fail('Koordinat tidak valid');
        if ($this->officeScope() && $officeId !== $this->officeScope()) return $this->fail('Hanya untuk kantor Anda sendiri', 403);
        if ($id > 0 && !$this->allowed($this->Admin_visit_model->outlet($id))) return $this->fail('Outlet tidak ditemukan', 404);
        if ($this->Admin_visit_model->outletCodeExists($code, $id)) return $this->fail('Kode outlet sudah dipakai');

        $radius = (int) $post('radius');
        $this->Admin_visit_model->saveOutlet($id, array(
            'office_id'    => $officeId,
            'code'         => $code,
            'name'         => $name,
            'address'      => $post('address') ?: null,
            'contact_name' => $post('contact_name') ?: null,
            'phone'        => $post('phone') ?: null,
            'latitude'     => (float) $lat,
            'longitude'    => (float) $lng,
            'radius'       => $radius > 0 ? $radius : 100,
            'status'       => $post('status') === 'INACTIVE' ? 'INACTIVE' : 'ACTIVE',
        ));
        $this->json(array('success' => true));
    }

    public function delete($id)
    {
        if ($this->input->method() !== 'post') return $this->fail('Metode tidak diizinkan', 405);
        if (!$this->allowed($this->Admin_visit_model->outlet((int) $id))) return $this->fail('Outlet tidak ditemukan', 404);
        if (!$this->Admin_visit_model->deleteOutlet((int) $id)) return $this->fail('Outlet sudah punya jadwal/riwayat kunjungan. Nonaktifkan saja.', 409);
        $this->json(array('success' => true));
    }

    private function fail(string $message, int $code = 422)
    {
        $this->json(array('success' => false, 'message' => $message), $code);
    }
}
