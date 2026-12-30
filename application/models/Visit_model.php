<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Kunjungan outlet dari sisi aplikasi (Sales & Sopir). */
class Visit_model extends CI_Model
{
    private function baseQuery()
    {
        return $this->db->select('v.id, v.outlet_id, v.visit_date, v.notes, v.check_in_time, v.check_out_time, v.result_notes,
                o.code AS outlet_code, o.name AS outlet_name, o.address AS outlet_address,
                o.latitude, o.longitude, o.radius, o.status AS outlet_status')
            ->from('outlet_visits v')
            ->join('outlets o', 'o.id = v.outlet_id');
    }

    /** Jadwal hari ini, ditambah kunjungan yang belum check-out dari hari sebelumnya. */
    public function getForEmployee(int $employeeId, string $today): array
    {
        return $this->baseQuery()
            ->where('v.employee_id', $employeeId)
            ->group_start()
                ->where('v.visit_date', $today)
                ->or_where('v.active_employee_id', $employeeId)
            ->group_end()
            ->order_by('v.visit_date', 'ASC')->order_by('o.name', 'ASC')
            ->get()->result_array();
    }

    public function getOwned(int $visitId, int $employeeId)
    {
        return $this->baseQuery()
            ->where('v.id', $visitId)->where('v.employee_id', $employeeId)
            ->get()->row_array();
    }

    public function getOpen(int $employeeId)
    {
        return $this->baseQuery()->where('v.active_employee_id', $employeeId)->get()->row_array();
    }

    /** false bila sudah check-in, atau ada kunjungan lain yang masih terbuka (unique key). */
    public function checkIn(int $visitId, int $employeeId, array $data): bool
    {
        $data['active_employee_id'] = $employeeId;
        $debug = $this->db->db_debug;
        $this->db->db_debug = FALSE; // duplikat key ditangani sebagai false, bukan halaman error
        $ok = $this->db->where('id', $visitId)->where('employee_id', $employeeId)
            ->where('check_in_time IS NULL', null, false)
            ->update('outlet_visits', $data);
        $affected = $ok ? $this->db->affected_rows() : 0;
        $this->db->db_debug = $debug;
        return $affected === 1;
    }

    public function checkOut(int $visitId, int $employeeId, array $data): bool
    {
        $data['active_employee_id'] = null;
        $this->db->where('id', $visitId)->where('active_employee_id', $employeeId)->update('outlet_visits', $data);
        return $this->db->affected_rows() === 1;
    }
}
