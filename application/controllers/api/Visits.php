<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/MY_Controller.php';

/**
 * Kunjungan outlet — khusus role SALES & DRIVER. Berdiri sendiri, tidak
 * menyentuh absensi, tracking, maupun pengiriman kendaraan.
 */
class Visits extends MY_Controller
{
    private function requireVisitor(): array
    {
        $employee = $this->require_auth();
        if (!in_array($employee['role'], array('SALES', 'DRIVER'), true)) {
            $this->json_response(array('success' => false, 'message' => 'Fitur kunjungan hanya untuk Sales dan Sopir'), 403);
            $this->output->_display();
            exit;
        }
        $this->load->model('Visit_model');
        return $employee;
    }

    /** GET /api/visits/today */
    public function today()
    {
        $employee = $this->requireVisitor();
        $today = today_date(employee_timezone($employee));
        $this->json_response($this->Visit_model->getForEmployee((int) $employee['id'], $today), 200);
    }

    /** POST /api/visits/check-in {visit_id, latitude, longitude} */
    public function check_in()
    {
        $this->process(false);
    }

    /** POST /api/visits/check-out {visit_id, latitude, longitude, notes} */
    public function check_out()
    {
        $this->process(true);
    }

    private function process(bool $isCheckOut)
    {
        $employee = $this->requireVisitor();
        $employeeId = (int) $employee['id'];
        $body = $this->json_input();
        $tz = employee_timezone($employee);

        $visitId = (int) ($body['visit_id'] ?? 0);
        $lat = $body['latitude'] ?? null;
        $lng = $body['longitude'] ?? null;
        if ($visitId <= 0 || !is_numeric($lat) || !is_numeric($lng)) {
            return $this->reply(false, 'Data tidak lengkap', 422);
        }

        $visit = $this->Visit_model->getOwned($visitId, $employeeId);
        if (!$visit) return $this->reply(false, 'Jadwal kunjungan tidak ditemukan', 404);

        if ($isCheckOut) {
            if (empty($visit['check_in_time']) || !empty($visit['check_out_time'])) {
                return $this->reply(false, 'Kunjungan ini tidak sedang check-in', 409);
            }
        } else {
            if (!empty($visit['check_in_time'])) return $this->reply(false, 'Outlet ini sudah di-check-in', 409);
            $open = $this->Visit_model->getOpen($employeeId);
            if ($open) return $this->reply(false, 'Check out dulu dari ' . $open['outlet_name'], 409);
            if ($visit['visit_date'] !== today_date($tz)) return $this->reply(false, 'Jadwal ini bukan untuk hari ini', 422);
            if ($visit['outlet_status'] !== 'ACTIVE') return $this->reply(false, 'Outlet sudah nonaktif', 422);
        }

        // Jarak selalu dihitung di server, sama seperti absensi.
        $distance = round(distance_meters((float) $lat, (float) $lng, (float) $visit['latitude'], (float) $visit['longitude']), 2);
        if ($distance > (int) $visit['radius']) {
            return $this->reply(false, 'Di luar radius outlet: ' . round($distance) . ' m (maksimal ' . $visit['radius'] . ' m)', 200);
        }

        $now = now_datetime($tz);
        $prefix = $isCheckOut ? 'check_out_' : 'check_in_';
        $data = array(
            $prefix . 'time'      => $now,
            $prefix . 'latitude'  => (float) $lat,
            $prefix . 'longitude' => (float) $lng,
            $prefix . 'distance'  => $distance,
            'updated_at'          => $now,
        );

        if ($isCheckOut) {
            $notes = trim((string) ($body['notes'] ?? ''));
            $data['result_notes'] = $notes === '' ? null : mb_substr($notes, 0, 500);
            $ok = $this->Visit_model->checkOut($visitId, $employeeId, $data);
        } else {
            $ok = $this->Visit_model->checkIn($visitId, $employeeId, $data);
        }

        if (!$ok) return $this->reply(false, 'Status kunjungan sudah berubah, muat ulang daftar', 409);
        return $this->reply(true, $isCheckOut ? 'Check out berhasil' : 'Check in berhasil', 200);
    }

    private function reply(bool $success, string $message, int $code)
    {
        $this->json_response(array('success' => $success, 'message' => $message), $code);
    }
}
