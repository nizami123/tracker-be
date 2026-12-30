<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Input Kendala (server error / gangguan lain) oleh admin.
 *
 * Admin memilih jenis (Absen Masuk / Absen Pulang) dan kantor yang terdampak, lalu SEMUA
 * karyawan aktif (EMPLOYEE/DRIVER) di kantor-kantor itu dicatat otomatis:
 * absen masuk jam 07:50, atau absen pulang jam 17:00.
 *
 * Aturan per karyawan:
 *   - jam yang sama (masuk/pulang) sudah terisi -> DILEWATI (tidak ditimpa)
 *   - sedang cuti/izin yang sudah APPROVED     -> DILEWATI
 *   - ada baris absensi tapi jam itu kosong    -> UPDATE jam itu saja
 *   - belum ada baris absensi                   -> INSERT baris baru (jam itu saja)
 * Baris yang dibuat/diubah ditandai attendances.incident_id.
 */
class Admin_incident_model extends CI_Model
{
    private const ROLES = array('EMPLOYEE', 'DRIVER', 'SALES');

    /** Jam otomatis yang dicatat untuk semua karyawan, menurut jenis kendala. */
    public const TIMES = array('CHECK_IN' => '07:50:00', 'CHECK_OUT' => '17:00:00');

    /** True bila migration_incident.sql sudah dijalankan. */
    public function tablesReady(): bool
    {
        return $this->db->table_exists('incidents')
            && $this->db->table_exists('incident_offices')
            && $this->db->field_exists('incident_id', 'attendances')
            && $this->db->field_exists('type', 'incidents');
    }

    /** Jumlah karyawan aktif per kantor: array(office_id => jumlah). */
    public function employeeCountsByOffice(?int $officeId): array
    {
        $this->db->select('office_id, COUNT(*) as total', false)
            ->from('employees')
            ->where_in('role', self::ROLES)
            ->where('status', 'ACTIVE')
            ->group_by('office_id');
        if ($officeId) $this->db->where('office_id', $officeId);

        $out = array();
        foreach ($this->db->get()->result_array() as $r) {
            $out[(int) $r['office_id']] = (int) $r['total'];
        }
        return $out;
    }

    /**
     * Kantor AKTIF dari daftar id. ADMIN_KANTOR ($scope) hanya boleh kantornya sendiri.
     * Id yang tidak ditemukan / nonaktif / di luar akses tidak ikut dikembalikan.
     */
    public function getOfficesByIds(array $ids, ?int $scope): array
    {
        if (empty($ids)) return array();
        $this->db->from('offices')->where_in('id', $ids)->where('status', 'ACTIVE');
        if ($scope) $this->db->where('id', $scope);
        return $this->db->get()->result_array();
    }

    /**
     * Catat kendala + absen masuk semua karyawan di kantor terdampak, dalam SATU transaksi.
     *
     * @param array  $offices  baris tabel offices (hasil getOfficesByIds)
     * @param string $type     'CHECK_IN' (absen masuk, 07:50) atau 'CHECK_OUT' (absen pulang, 17:00)
     * @return array{ok:bool,message:string,incident_id?:int,total?:int,recorded?:int,skipped_already?:int,skipped_leave?:int}
     */
    public function apply(array $offices, string $date, string $type, string $title, string $description, int $adminId): array
    {
        $officeIds = array_map(fn($o) => (int) $o['id'], $offices);
        $officeById = array();
        foreach ($offices as $o) $officeById[(int) $o['id']] = $o;

        $isIn = ($type === 'CHECK_IN');
        $col = $isIn ? 'check_in' : 'check_out';
        $time = self::TIMES[$isIn ? 'CHECK_IN' : 'CHECK_OUT'];
        $stamp = $date . ' ' . $time;
        $adminNow = now_datetime();

        $this->db->trans_start();

        $this->db->insert('incidents', array(
            'title'         => $title,
            'type'          => $isIn ? 'CHECK_IN' : 'CHECK_OUT',
            'description'   => $description !== '' ? $description : null,
            'incident_date' => $date,
            'check_in_time' => $time,
            'created_by'    => $adminId,
            'created_at'    => $adminNow,
        ));
        $incidentId = (int) $this->db->insert_id();

        // Karyawan aktif di kantor terdampak.
        $employees = $this->db->select('id, office_id')
            ->from('employees')
            ->where_in('office_id', $officeIds)
            ->where_in('role', self::ROLES)
            ->where('status', 'ACTIVE')
            ->get()->result_array();
        $empIds = array_map(fn($e) => (int) $e['id'], $employees);

        // Absensi yang sudah ada pada tanggal itu.
        $existing = array();
        // Karyawan yang sedang cuti/izin (APPROVED) pada tanggal itu.
        $onLeave = array();
        if (!empty($empIds)) {
            foreach (array_chunk($empIds, 500) as $chunk) {
                $rows = $this->db->select('id, employee_id, check_in_time, check_out_time')
                    ->where_in('employee_id', $chunk)
                    ->where('attendance_date', $date)
                    ->get('attendances')->result_array();
                foreach ($rows as $r) $existing[(int) $r['employee_id']] = $r;

                $leaves = $this->db->select('employee_id')
                    ->where_in('employee_id', $chunk)
                    ->where('type', 'LEAVE')
                    ->where('status', 'APPROVED')
                    ->where('start_date <=', $date)
                    ->where('end_date >=', $date)
                    ->get('attendance_requests')->result_array();
                foreach ($leaves as $l) $onLeave[(int) $l['employee_id']] = true;
            }
        }

        $perOffice = array();
        foreach ($officeIds as $oid) {
            $perOffice[$oid] = array('total' => 0, 'recorded' => 0, 'skipped' => 0);
        }
        $recorded = 0;
        $skippedAlready = 0;
        $skippedLeave = 0;

        foreach ($employees as $e) {
            $empId = (int) $e['id'];
            $oid = (int) $e['office_id'];
            $perOffice[$oid]['total']++;

            if (!empty($onLeave[$empId])) {
                $skippedLeave++;
                $perOffice[$oid]['skipped']++;
                continue;
            }

            // created_at/updated_at memakai jam dinding zona kantor karyawan (WIB/WITA/WIT).
            $now = now_datetime(office_timezone($officeById[$oid]));

            if (isset($existing[$empId])) {
                $att = $existing[$empId];
                // Jam yang sama sudah terisi -> tidak ditimpa.
                if (!empty($att[$col . '_time'])) {
                    $skippedAlready++;
                    $perOffice[$oid]['skipped']++;
                    continue;
                }
                // Absen pulang tidak boleh lebih awal dari jam masuk yang sudah ada
                // (mis. shift malam yang masuk setelah 17:00) -> dilewati.
                if (!$isIn && !empty($att['check_in_time']) && strtotime($att['check_in_time']) > strtotime($stamp)) {
                    $skippedAlready++;
                    $perOffice[$oid]['skipped']++;
                    continue;
                }
                // incident_id lama (jika ada) dipertahankan.
                $this->db->query(
                    'UPDATE attendances SET ' . $col . '_time = ?, ' . $col . '_latitude = NULL, ' . $col . '_longitude = NULL, '
                    . $col . '_accuracy = NULL, ' . $col . '_distance = NULL, incident_id = COALESCE(incident_id, ?), updated_at = ? WHERE id = ?',
                    array($stamp, $incidentId, $now, (int) $att['id'])
                );
                $recorded++;
                $perOffice[$oid]['recorded']++;
                continue;
            }

            // Belum ada baris absensi -> buat baru berisi jam itu saja (sisi lain NULL).
            // INSERT IGNORE: kalau karyawan sempat absen sendiri di saat yang sama
            // (unique_employee_date), barisnya dilewati, bukan error.
            $this->db->query(
                'INSERT IGNORE INTO attendances (employee_id, office_id, attendance_date, ' . $col . '_time, status, incident_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                array($empId, $oid, $date, $stamp, 'PRESENT', $incidentId, $now, $now)
            );
            if ($this->db->affected_rows() > 0) {
                $recorded++;
                $perOffice[$oid]['recorded']++;
            } else {
                $skippedAlready++;
                $perOffice[$oid]['skipped']++;
            }
        }

        foreach ($perOffice as $oid => $c) {
            $this->db->insert('incident_offices', array(
                'incident_id'     => $incidentId,
                'office_id'       => $oid,
                'total_employees' => $c['total'],
                'total_recorded'  => $c['recorded'],
                'total_skipped'   => $c['skipped'],
            ));
        }

        $this->db->trans_complete();

        if ($this->db->trans_status() === false) {
            return array('ok' => false, 'message' => 'Gagal menyimpan ke database. Tidak ada absensi yang dicatat, coba lagi.');
        }

        return array(
            'ok'              => true,
            'message'         => 'ok',
            'incident_id'     => $incidentId,
            'total'           => count($employees),
            'recorded'        => $recorded,
            'skipped_already' => $skippedAlready,
            'skipped_leave'   => $skippedLeave,
        );
    }

    /** Riwayat kendala (terbaru dulu). ADMIN_KANTOR ($scope) hanya melihat bagian kantornya sendiri. */
    public function getHistory(?int $scope, int $limit = 100): array
    {
        $this->db->select("
                incidents.id, incidents.title, incidents.description, incidents.incident_date, incidents.type, incidents.check_in_time, incidents.created_at,
                creator.name as created_by_name,
                GROUP_CONCAT(offices.name ORDER BY offices.name SEPARATOR ', ') as office_names,
                SUM(incident_offices.total_employees) as total_employees,
                SUM(incident_offices.total_recorded) as total_recorded,
                SUM(incident_offices.total_skipped) as total_skipped
            ", false)
            ->from('incidents')
            ->join('incident_offices', 'incident_offices.incident_id = incidents.id')
            ->join('offices', 'offices.id = incident_offices.office_id')
            ->join('employees as creator', 'creator.id = incidents.created_by', 'left')
            ->group_by('incidents.id, creator.name')
            ->order_by('incidents.id', 'DESC')
            ->limit($limit);
        if ($scope) $this->db->where('incident_offices.office_id', $scope);
        return $this->db->get()->result_array();
    }
}
