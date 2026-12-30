<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Master Outlet & Jadwal Kunjungan (panel admin). $officeId null = SUPER_ADMIN. */
class Admin_visit_model extends CI_Model
{
    public function outlets(?int $officeId, bool $activeOnly = false): array
    {
        $this->db->select('o.*, f.name AS office_name')->from('outlets o')
            ->join('offices f', 'f.id = o.office_id')->order_by('o.name', 'ASC');
        if ($officeId) $this->db->where('o.office_id', $officeId);
        if ($activeOnly) $this->db->where('o.status', 'ACTIVE');
        return $this->db->get()->result_array();
    }

    public function outlet(int $id)
    {
        return $this->db->where('id', $id)->get('outlets')->row_array();
    }

    public function outletCodeExists(string $code, int $exceptId): bool
    {
        return $this->db->where('code', $code)->where('id !=', $exceptId)->count_all_results('outlets') > 0;
    }

    public function saveOutlet(int $id, array $data): void
    {
        if ($id > 0) {
            $data['updated_at'] = now_datetime();
            $this->db->where('id', $id)->update('outlets', $data);
        } else {
            $data['created_at'] = now_datetime();
            $this->db->insert('outlets', $data);
        }
    }

    public function deleteOutlet(int $id): bool
    {
        if ($this->db->where('outlet_id', $id)->count_all_results('outlet_visits') > 0) return false;
        $this->db->where('id', $id)->delete('outlets');
        return true;
    }

    /** Sales & sopir aktif. */
    public function visitors(?int $officeId): array
    {
        $this->db->select('id, name, employee_code, role, office_id')->from('employees')
            ->where_in('role', array('SALES', 'DRIVER'))->where('status', 'ACTIVE')->order_by('name', 'ASC');
        if ($officeId) $this->db->where('office_id', $officeId);
        return $this->db->get()->result_array();
    }

    public function visits(?int $officeId, string $from, string $to): array
    {
        $this->db->select('v.*, e.name AS employee_name, e.role, o.name AS outlet_name, o.code AS outlet_code, f.timezone AS office_timezone')
            ->from('outlet_visits v')
            ->join('employees e', 'e.id = v.employee_id')
            ->join('outlets o', 'o.id = v.outlet_id')
            ->join('offices f', 'f.id = e.office_id')
            ->where('v.visit_date >=', $from)->where('v.visit_date <=', $to)
            ->order_by('v.visit_date', 'DESC')->order_by('e.name', 'ASC');
        if ($officeId) $this->db->where('e.office_id', $officeId);
        return $this->db->get()->result_array();
    }

    public function visit(int $id)
    {
        return $this->db->select('v.*, e.office_id')->from('outlet_visits v')
            ->join('employees e', 'e.id = v.employee_id')->where('v.id', $id)->get()->row_array();
    }

    public function visitExists(int $employeeId, int $outletId, string $date): bool
    {
        return $this->db->where('employee_id', $employeeId)->where('outlet_id', $outletId)
            ->where('visit_date', $date)->count_all_results('outlet_visits') > 0;
    }

    /** Disisipkan sekaligus dalam satu transaksi. */
    public function insertVisits(array $rows): bool
    {
        if (!$rows) return true;
        $this->db->trans_start();
        $this->db->insert_batch('outlet_visits', $rows);
        $this->db->trans_complete();
        return $this->db->trans_status();
    }

    /** Hanya jadwal yang belum di-check-in yang boleh dihapus. */
    public function deleteVisit(int $id): bool
    {
        $this->db->where('id', $id)->where('check_in_time IS NULL', null, false)->delete('outlet_visits');
        return $this->db->affected_rows() === 1;
    }

    /** Admin menutup kunjungan yang lupa/tidak bisa di-check-out. */
    public function forceCheckOut(int $id, string $time): bool
    {
        $this->db->where('id', $id)->where('active_employee_id IS NOT NULL', null, false)->update('outlet_visits', array(
            'active_employee_id' => null,
            'check_out_time'     => $time,
            'result_notes'       => 'Ditutup oleh admin',
            'updated_at'         => $time,
        ));
        return $this->db->affected_rows() === 1;
    }
}
