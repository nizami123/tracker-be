<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'core/MY_Admin_Controller.php';

/**
 * Jadwal Shift — admin menentukan karyawan X pada tanggal Y masuk shift
 * apa (atau libur). Rotasi dilakukan dengan mengisi shift berbeda di
 * tanggal berbeda, baik per sel maupun massal memakai pola rotasi.
 *
 * Mendukung pengaturan per sel, massal/rotasi, dan import Excel (template
 * diunduh dari halaman ini). Halaman ini hanya menulis tabel `employee_shift_schedules`. Tidak ada
 * satu pun query ke tabel absensi, jadi membuat/mengubah jadwal tidak
 * mempengaruhi absen yang sudah berjalan.
 *
 * Otorisasi: ADMIN_KANTOR hanya bisa mengelola kantornya sendiri
 * (officeScope()); office_id dari request tidak pernah dipercaya untuk
 * ADMIN_KANTOR. Shift yang dipasang harus milik kantor karyawan itu.
 */
class Shift_schedules extends MY_Admin_Controller
{
    const MAX_RANGE_DAYS = 62;
    const MAX_BULK_CELLS = 5000;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Shift_model');
        $this->load->model('Admin_office_model');
    }

    public function index()
    {
        $offices = $this->isSuperAdmin()
            ? $this->Admin_office_model->getAll()
            : array($this->Admin_office_model->getById((int) $this->officeScope()));
        $offices = array_values(array_filter($offices));

        $this->render('admin/shift_schedules/index', array(
            'activeMenu'  => 'jadwal_shift',
            'pageTitle'   => 'Jadwal Shift',
            'tablesReady' => $this->Shift_model->tablesReady(),
            'offices'     => $offices,
            'defaultMonth'=> date('Y-m'),
        ));
    }

    /** GET AJAX — data grid satu kantor untuk satu bulan. */
    public function grid_data()
    {
        $officeId = $this->resolveOfficeId($this->input->get('office_id'));
        if (!$officeId) return $this->json(array('success' => false, 'message' => 'Kantor tidak valid'), 422);

        $month = (string) $this->input->get('month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return $this->json(array('success' => false, 'message' => 'Bulan tidak valid'), 422);
        }

        $first = $month . '-01';
        $daysInMonth = (int) date('t', strtotime($first));
        $last = $month . '-' . str_pad((string) $daysInMonth, 2, '0', STR_PAD_LEFT);

        $days = array();
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = $month . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
            $days[] = array('date' => $date, 'd' => $d, 'dow' => (int) date('w', strtotime($date)));
        }

        $this->json(array(
            'success'   => true,
            'days'      => $days,
            'employees' => $this->Shift_model->getScheduleEmployees($officeId),
            'shifts'    => $this->Shift_model->getShifts($officeId),
            'schedule'  => (object) $this->Shift_model->getOfficeSchedule($officeId, $first, $last),
        ));
    }

    /**
     * POST AJAX — ubah satu sel.
     * value: '' = hapus (kembali ke default), 'OFF' = libur, angka = id shift.
     */
    public function save_cell()
    {
        if (!$this->Shift_model->tablesReady()) return $this->notReady();

        $employeeId = (int) $this->input->post('employee_id');
        $date = (string) $this->input->post('date');
        $value = trim((string) $this->input->post('value'));

        if (!valid_date_string($date)) {
            return $this->json(array('success' => false, 'message' => 'Tanggal tidak valid'), 422);
        }

        $employee = $this->getManagedEmployee($employeeId);
        if (!$employee) {
            return $this->json(array('success' => false, 'message' => 'Karyawan tidak ditemukan atau tidak dapat diakses'), 403);
        }

        if ($value === '') {
            $this->Shift_model->clearSchedule($employeeId, $date);
            return $this->json(array('success' => true, 'message' => 'Jadwal dikosongkan'));
        }

        $shiftId = null;
        if ($value !== 'OFF') {
            $shiftId = $this->validShiftIdForOffice((int) $value, (int) $employee['office_id']);
            if ($shiftId === null) {
                return $this->json(array('success' => false, 'message' => 'Shift tidak valid untuk kantor karyawan ini'), 422);
            }
        }

        $this->Shift_model->setSchedule($employeeId, $date, $shiftId, (int) $this->adminUser['id']);
        $this->json(array('success' => true, 'message' => 'Jadwal tersimpan'));
    }

    /**
     * POST AJAX — pengaturan massal / pola rotasi.
     *
     * Pola = urutan langkah [shift (atau libur) x jumlah hari] yang
     * diulang terus sepanjang rentang tanggal. `stagger` menggeser awal
     * pola tiap karyawan sebanyak (urutan karyawan x stagger) hari, supaya
     * karyawan berada di shift berbeda pada saat yang sama (rotasi).
     * Contoh: pola [Pagi x7, Siang x7, Malam x7] dengan stagger 7 ->
     * karyawan 1 mulai Pagi, karyawan 2 mulai Siang, karyawan 3 mulai Malam.
     */
    public function bulk_save()
    {
        if (!$this->Shift_model->tablesReady()) return $this->notReady();

        $officeId = $this->resolveOfficeId($this->input->post('office_id'));
        if (!$officeId) return $this->json(array('success' => false, 'message' => 'Kantor tidak valid'), 422);

        $from = (string) $this->input->post('date_from');
        $to   = (string) $this->input->post('date_to');
        if (!valid_date_string($from) || !valid_date_string($to) || $to < $from) {
            return $this->json(array('success' => false, 'message' => 'Rentang tanggal tidak valid'), 422);
        }
        $dayCount = (int) ((strtotime($to) - strtotime($from)) / 86400) + 1;
        if ($dayCount > self::MAX_RANGE_DAYS) {
            return $this->json(array('success' => false, 'message' => 'Rentang tanggal maksimal ' . self::MAX_RANGE_DAYS . ' hari per proses'), 422);
        }

        // Karyawan: hanya yang benar-benar karyawan aktif kantor ini.
        $requestedIds = $this->input->post('employee_ids');
        $requestedIds = is_array($requestedIds) ? array_map('intval', $requestedIds) : array();
        $allowed = array();
        foreach ($this->Shift_model->getScheduleEmployees($officeId) as $e) $allowed[(int) $e['id']] = true;
        $employeeIds = array();
        foreach ($requestedIds as $id) {
            if (isset($allowed[$id]) && !in_array($id, $employeeIds, true)) $employeeIds[] = $id;
        }
        if (empty($employeeIds)) {
            return $this->json(array('success' => false, 'message' => 'Pilih minimal satu karyawan'), 422);
        }

        if ($dayCount * count($employeeIds) > self::MAX_BULK_CELLS) {
            return $this->json(array('success' => false, 'message' => 'Terlalu banyak data sekaligus. Kurangi jumlah karyawan atau rentang tanggal.'), 422);
        }

        // Pola.
        $patShift = $this->input->post('pattern_shift');
        $patDays  = $this->input->post('pattern_days');
        if (!is_array($patShift) || !is_array($patDays) || count($patShift) === 0 || count($patShift) !== count($patDays) || count($patShift) > 20) {
            return $this->json(array('success' => false, 'message' => 'Pola shift tidak valid'), 422);
        }
        $pattern = array();
        $cycleLen = 0;
        foreach ($patShift as $i => $sv) {
            $n = (int) $patDays[$i];
            if ($n < 1 || $n > 31) {
                return $this->json(array('success' => false, 'message' => 'Jumlah hari tiap langkah pola harus 1 - 31'), 422);
            }
            $sv = trim((string) $sv);
            if ($sv === 'OFF') {
                $shiftId = null;
            } else {
                $shiftId = $this->validShiftIdForOffice((int) $sv, $officeId);
                if ($shiftId === null) {
                    return $this->json(array('success' => false, 'message' => 'Ada shift pada pola yang tidak valid / nonaktif untuk kantor ini'), 422);
                }
            }
            $pattern[] = array('shift_id' => $shiftId, 'days' => $n);
            $cycleLen += $n;
        }

        $stagger = max(0, min(366, (int) $this->input->post('stagger')));
        $overwrite = $this->input->post('overwrite') === '1';

        $cells = array();
        foreach ($employeeIds as $idx => $employeeId) {
            for ($i = 0; $i < $dayCount; $i++) {
                $pos = ($i + $idx * $stagger) % $cycleLen;
                $shiftId = null;
                $acc = 0;
                foreach ($pattern as $step) {
                    $acc += $step['days'];
                    if ($pos < $acc) { $shiftId = $step['shift_id']; break; }
                }
                $date = date('Y-m-d', strtotime($from . ' +' . $i . ' day'));
                $cells[] = array($employeeId, $date, $shiftId);
            }
        }

        $written = $this->Shift_model->bulkSetSchedule($cells, $overwrite, (int) $this->adminUser['id']);

        $this->json(array(
            'success' => true,
            'message' => $written . ' jadwal tersimpan untuk ' . count($employeeIds) . ' karyawan (' . $from . ' s/d ' . $to . ')',
            'written' => $written,
        ));
    }

    // ------------------------------------------------------------
    // Import / Template (Excel .xlsx)
    // ------------------------------------------------------------

    const MAX_IMPORT_BYTES = 2097152; // 2 MB
    const MAX_IMPORT_DATES = 62;
    const MAX_IMPORT_ERRORS_SHOWN = 30;
    const IMPORT_SHEET = 'Jadwal';

    /**
     * GET — unduh template import (Excel) untuk satu kantor & satu bulan.
     * Sheet "Jadwal": baris = karyawan aktif kantor, kolom = tanggal, sudah
     * berisi jadwal yang ada saat ini (jadi bisa dipakai unduh -> edit -> import).
     * Sheet "Petunjuk": cara pengisian + daftar kode shift.
     */
    public function template()
    {
        $this->load->helper('xlsx');
        if (!xlsx_available()) { show_error('Ekstensi PHP zip belum aktif di server (diperlukan untuk membuat file Excel).', 500); return; }

        $officeId = $this->resolveOfficeId($this->input->get('office_id'));
        if (!$officeId) { show_error('Kantor tidak valid', 422); return; }

        $month = (string) $this->input->get('month');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');

        $first = $month . '-01';
        $daysInMonth = (int) date('t', strtotime($first));
        $last = $month . '-' . str_pad((string) $daysInMonth, 2, '0', STR_PAD_LEFT);

        $employees = $this->Shift_model->getScheduleEmployees($officeId);
        $shifts = $this->Shift_model->getShifts($officeId);
        $activeShifts = array();
        $shiftCode = array();
        foreach ($shifts as $s) {
            if ($s['status'] !== 'ACTIVE') continue;
            $activeShifts[] = $s;
            $shiftCode[(int) $s['id']] = $s['code'];
        }
        $schedule = $this->Shift_model->tablesReady()
            ? $this->Shift_model->getOfficeSchedule($officeId, $first, $last)
            : array();

        // --- Sheet "Jadwal" ---
        $dates = array();
        $header = array('kode_karyawan', 'nama');
        for ($d = 1; $d <= $daysInMonth; $d++) {
            $date = $month . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
            $dates[] = $date;
            // Akhir pekan (Minggu) diberi warna judul merah, hanya tampilan.
            $header[] = array($date, (int) date('w', strtotime($date)) === 0 ? 4 : 1);
        }
        $rows = array($header);
        foreach ($employees as $e) {
            $row = array(array((string) $e['employee_code'], 2), array((string) $e['name'], 0));
            foreach ($dates as $date) {
                $cell = $schedule[(int) $e['id']][$date] ?? null;
                if ($cell === null)                  $row[] = '';
                elseif ($cell['shift_id'] === null)  $row[] = 'OFF';
                else                                 $row[] = $shiftCode[(int) $cell['shift_id']] ?? '';
            }
            $rows[] = $row;
        }

        $widths = array(16, 26);
        for ($d = 0; $d < $daysInMonth; $d++) $widths[] = 11;

        $codes = array();
        foreach ($activeShifts as $s) $codes[] = $s['code'];
        $codes[] = 'OFF';
        $codes[] = '-';

        $lastRow = max(2, count($rows));
        $sheetJadwal = array(
            'name'       => self::IMPORT_SHEET,
            'rows'       => $rows,
            'widths'     => $widths,
            'freeze'     => array(2, 1),
            'cell_style' => 2,
            'validation' => array(
                'sqref' => 'C2:' . xlsx_col_letter(1 + $daysInMonth) . $lastRow,
                'list'  => $codes,
            ),
        );

        // --- Sheet "Petunjuk" ---
        $info = array(
            array(array('PETUNJUK PENGISIAN', 3)),
            array(array('1. Isi kotak tanggal pada sheet "Jadwal" dengan KODE SHIFT (lihat daftar di bawah) atau pilih dari dropdown.', 5)),
            array(array('2. OFF = libur.  Tanda - (strip) = hapus jadwal (kembali ke jam default).  Kotak KOSONG = tidak diubah.', 5)),
            array(array('3. Jangan ubah kolom kode_karyawan dan baris judul tanggal. Kolom nama hanya untuk membantu, tidak dibaca saat import.', 5)),
            array(array('4. Karyawan baru/nonaktif: hanya karyawan AKTIF kantor ini yang diterima; kode di luar itu akan ditolak.', 5)),
            array(array('5. Maksimal ' . self::MAX_IMPORT_DATES . ' kolom tanggal per file. Judul tanggal boleh YYYY-MM-DD, DD/MM/YYYY, atau sel tanggal Excel.', 5)),
            array(''),
            array(array('Kode', 3), array('Nama shift', 3), array('Jam', 3)),
        );
        foreach ($activeShifts as $s) {
            $info[] = array(array((string) $s['code'], 2), array((string) $s['name'], 0), array($s['start_time'] . ' - ' . $s['end_time'] . (!empty($s['crosses_midnight']) ? ' (lewat tengah malam)' : ''), 0));
        }
        $info[] = array(array('OFF', 2), array('Libur', 0), array('', 0));
        $sheetInfo = array('name' => 'Petunjuk', 'rows' => $info, 'widths' => array(14, 30, 34));

        $bin = xlsx_write(array($sheetJadwal, $sheetInfo));
        if ($bin === '') { show_error('Gagal membuat file Excel.', 500); return; }

        $office = $this->Admin_office_model->getById($officeId);
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) ($office['name'] ?? 'kantor')), '_'));
        $filename = 'template_jadwal_shift_' . ($slug !== '' ? $slug : $officeId) . '_' . $month . '.xlsx';

        $this->output
            ->set_header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->set_header('Content-Disposition: attachment; filename="' . $filename . '"')
            ->set_header('Content-Length: ' . strlen($bin))
            ->set_header('Pragma: no-cache')
            ->set_header('Expires: 0')
            ->set_output($bin);
    }

    /**
     * POST AJAX (multipart) — import jadwal dari file Excel (.xlsx).
     *
     * dry_run=1 : hanya memeriksa file dan mengembalikan ringkasan (tidak menulis apa pun).
     * dry_run=0 : menulis ke database. Atomik: bila ada SATU saja baris/sel tidak valid,
     *             seluruh file ditolak dan tidak ada yang tersimpan.
     * overwrite : 1 = timpa jadwal yang sudah ada (tanda - menghapus jadwal);
     *             0 = hanya isi sel yang masih kosong (tanda - diabaikan).
     */
    public function import_xlsx()
    {
        if (!$this->Shift_model->tablesReady()) return $this->notReady();

        $this->load->helper('xlsx');
        if (!xlsx_available()) {
            return $this->json(array('success' => false, 'message' => 'Ekstensi PHP zip belum aktif di server (diperlukan untuk membaca file Excel).'), 500);
        }

        $officeId = $this->resolveOfficeId($this->input->post('office_id'));
        if (!$officeId) return $this->json(array('success' => false, 'message' => 'Kantor tidak valid'), 422);

        $dryRun = $this->input->post('dry_run') !== '0';
        $overwrite = $this->input->post('overwrite') === '1';

        if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name']) || (int) $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            return $this->json(array('success' => false, 'message' => 'File belum dipilih atau gagal diunggah'), 422);
        }
        if ((int) $_FILES['file']['size'] > self::MAX_IMPORT_BYTES) {
            return $this->json(array('success' => false, 'message' => 'Ukuran file maksimal 2 MB'), 422);
        }
        $ext = strtolower(pathinfo((string) $_FILES['file']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'xlsx') {
            return $this->json(array('success' => false, 'message' => 'File harus berformat Excel .xlsx (gunakan template dari tombol "Template Import")'), 422);
        }

        $parsed = $this->parseImportFile((string) $_FILES['file']['tmp_name'], $officeId);
        if (!empty($parsed['errors'])) {
            $total = count($parsed['errors']);
            return $this->json(array(
                'success'     => false,
                'message'     => 'File tidak dapat diimport: ' . $total . ' masalah ditemukan. Perbaiki lalu unggah ulang (tidak ada data yang disimpan).',
                'errors'      => array_slice($parsed['errors'], 0, self::MAX_IMPORT_ERRORS_SHOWN),
                'errors_total'=> $total,
            ), 422);
        }

        $sets = $parsed['sets'];
        $clears = $overwrite ? $parsed['clears'] : array();
        if (empty($sets) && empty($clears)) {
            return $this->json(array('success' => false, 'message' => 'Tidak ada sel terisi di file ini (semua kotak kosong)'), 422);
        }

        if ($dryRun) {
            $existing = $this->Shift_model->getOfficeSchedule($officeId, $parsed['date_from'], $parsed['date_to']);
            $new = 0; $replace = 0;
            foreach ($sets as $c) {
                if (isset($existing[$c[0]][$c[1]])) $replace++; else $new++;
            }
            return $this->json(array(
                'success'  => true,
                'dry_run'  => true,
                'message'  => 'File valid dan siap diimport.',
                'summary'  => array(
                    'employees' => $parsed['employee_count'],
                    'date_from' => $parsed['date_from'],
                    'date_to'   => $parsed['date_to'],
                    'cells_set' => count($sets),
                    'cells_new' => $new,
                    'cells_replace' => $overwrite ? $replace : 0,
                    'cells_skipped' => $overwrite ? 0 : $replace,
                    'cells_clear'   => count($clears),
                    'clears_ignored'=> $overwrite ? 0 : count($parsed['clears']),
                ),
            ));
        }

        $res = $this->Shift_model->importSchedule($sets, $clears, $overwrite, (int) $this->adminUser['id']);
        if ($res === null) {
            return $this->json(array('success' => false, 'message' => 'Gagal menyimpan ke database. Tidak ada data yang diubah.'), 500);
        }

        $this->json(array(
            'success' => true,
            'dry_run' => false,
            'message' => $res['written'] . ' jadwal tersimpan' . ($res['cleared'] > 0 ? ', ' . $res['cleared'] . ' jadwal dihapus' : '')
                       . ' untuk ' . $parsed['employee_count'] . ' karyawan (' . $parsed['date_from'] . ' s/d ' . $parsed['date_to'] . ')',
            'written' => $res['written'],
            'cleared' => $res['cleared'],
        ));
    }

    /**
     * Membaca & memvalidasi file Excel. Tidak menulis apa pun.
     * Mengembalikan array: errors[], sets[[emp,date,shift|null]], clears[[emp,date]],
     * employee_count, date_from, date_to. Nomor "Baris" = nomor baris di Excel.
     */
    private function parseImportFile(string $path, int $officeId): array
    {
        $out = array('errors' => array(), 'sets' => array(), 'clears' => array(), 'employee_count' => 0, 'date_from' => null, 'date_to' => null);

        $book = xlsx_read($path, self::IMPORT_SHEET);
        if (isset($book['error'])) { $out['errors'][] = $book['error']; return $out; }
        $rows = $book['rows'];
        if (empty($rows)) { $out['errors'][] = 'Sheet kosong'; return $out; }
        ksort($rows);

        // Peta karyawan (hanya karyawan aktif kantor ini) & shift aktif kantor ini.
        $empByCode = array();
        foreach ($this->Shift_model->getScheduleEmployees($officeId) as $e) {
            $empByCode[self::normalizeCode((string) $e['employee_code'])] = (int) $e['id'];
        }
        $shiftByCode = array();
        foreach ($this->Shift_model->getShifts($officeId, true) as $s) {
            $shiftByCode[strtoupper(trim((string) $s['code']))] = (int) $s['id'];
        }

        $dateCols = array();   // indeks kolom => Y-m-d
        $codeCol = null;
        $headerFound = false;
        $seenCodes = array();
        $employeesUsed = array();
        $err = function (string $m) use (&$out) { $out['errors'][] = $m; };

        foreach ($rows as $lineNo => $row) {
            $firstVal = trim((string) reset($row));
            if ($firstVal !== '' && $firstVal[0] === '#') continue;   // baris catatan

            if (!$headerFound) {
                foreach ($row as $i => $cellText) {
                    $cellText = trim((string) $cellText);
                    $name = strtolower(preg_replace('/[\s\-]+/', '_', $cellText));
                    if ($codeCol === null && in_array($name, array('kode_karyawan', 'employee_code', 'kode', 'nik', 'nip'), true)) {
                        $codeCol = $i;
                        continue;
                    }
                    $d = self::normalizeHeaderCell($cellText);
                    if ($d === null && preg_match('/^\d{1,4}[-\/.]\d{1,2}[-\/.]\d{1,4}$/', $cellText)) {
                        $err('Baris ' . $lineNo . ': judul kolom "' . $cellText . '" bukan tanggal yang valid');
                    }
                    if ($d !== null) {
                        if (in_array($d, $dateCols, true)) $err('Baris ' . $lineNo . ': tanggal ' . $d . ' muncul lebih dari sekali di judul kolom');
                        else $dateCols[$i] = $d;
                    }
                }
                if ($codeCol === null) { $err('Baris judul harus punya kolom "kode_karyawan" (gunakan template dari tombol Template Import)'); break; }
                if (empty($dateCols)) { $err('Baris judul tidak memiliki kolom tanggal'); break; }
                if (count($dateCols) > self::MAX_IMPORT_DATES) { $err('Maksimal ' . self::MAX_IMPORT_DATES . ' kolom tanggal per file (ditemukan ' . count($dateCols) . ')'); break; }
                $headerFound = true;
                continue;
            }

            $first = trim((string) ($row[$codeCol] ?? ''));
            $code = self::normalizeCode($first);   // nol di depan diabaikan untuk kode angka (Excel sering membuangnya)
            if ($code === '') { $err('Baris ' . $lineNo . ': kode_karyawan kosong'); continue; }
            if (!isset($empByCode[$code])) {
                $err('Baris ' . $lineNo . ': kode karyawan "' . $first . '" tidak ditemukan / tidak aktif di kantor ini');
                continue;
            }
            if (isset($seenCodes[$code])) { $err('Baris ' . $lineNo . ': kode karyawan "' . $first . '" muncul lebih dari sekali (baris ' . $seenCodes[$code] . ')'); continue; }
            $seenCodes[$code] = $lineNo;
            $empId = $empByCode[$code];

            foreach ($dateCols as $i => $date) {
                $v = strtoupper(trim((string) ($row[$i] ?? '')));
                if ($v === '') continue;                      // kosong = tidak diubah

                if ($v === '-' || $v === 'HAPUS') {           // hapus jadwal
                    $out['clears'][] = array($empId, $date);
                } elseif ($v === 'OFF' || $v === 'LIBUR' || ($v === 'L' && !isset($shiftByCode['L']))) {
                    $out['sets'][] = array($empId, $date, null);
                } elseif (isset($shiftByCode[$v])) {
                    $out['sets'][] = array($empId, $date, $shiftByCode[$v]);
                } else {
                    $err('Baris ' . $lineNo . ' (' . $first . '), tanggal ' . $date . ': kode shift "' . trim((string) $row[$i]) . '" tidak dikenal / nonaktif di kantor ini');
                    if (count($out['errors']) > 500) break 2;
                    continue;
                }
                $employeesUsed[$empId] = true;
            }
        }

        if (!$headerFound && empty($out['errors'])) $err('Baris judul tidak ditemukan');

        if (empty($out['errors'])) {
            if (count($out['sets']) + count($out['clears']) > self::MAX_BULK_CELLS) {
                $err('Terlalu banyak data sekaligus (maksimal ' . self::MAX_BULK_CELLS . ' sel). Bagi file menjadi beberapa bagian.');
            }
            $dates = array_values($dateCols);
            sort($dates);
            $out['date_from'] = $dates[0];
            $out['date_to'] = $dates[count($dates) - 1];
            $out['employee_count'] = count($employeesUsed);
        }
        return $out;
    }

    /** Kunci pencocokan kode karyawan: huruf besar; kode yang seluruhnya angka dibandingkan tanpa nol di depan. */
    private static function normalizeCode(string $code): string
    {
        $code = strtoupper(trim($code));
        return ctype_digit($code) ? (ltrim($code, '0') === '' ? '0' : ltrim($code, '0')) : $code;
    }

    /**
     * Judul kolom tanggal: teks Y-m-d / d/m/Y, atau sel tanggal Excel (angka serial,
     * mis. 46357 = 2026-12-01). Hasil Y-m-d valid atau null.
     */
    private static function normalizeHeaderCell(string $s): ?string
    {
        if (preg_match('/^\d+(\.\d+)?$/', $s)) {
            $n = (float) $s;
            if ($n >= 36526 && $n <= 73050) {   // tahun 2000 - 2099
                return gmdate('Y-m-d', (int) round(($n - 25569) * 86400));
            }
            return null;
        }
        return self::normalizeHeaderDate($s);
    }

    /** Terima Y-m-d, Y/m/d, d/m/Y, d-m-Y, d.m.Y -> Y-m-d valid, selain itu null. (d/m/Y = kebiasaan Indonesia) */
    private static function normalizeHeaderDate(string $s): ?string
    {
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})$/', $s, $m)) {
            list(, $y, $mo, $d) = $m;
        } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $s, $m)) {
            list(, $d, $mo, $y) = $m;
        } else {
            return null;
        }
        if (!checkdate((int) $mo, (int) $d, (int) $y)) return null;
        return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }

    // ------------------------------------------------------------

    private function notReady()
    {
        return $this->json(array('success' => false, 'message' => 'Tabel shift belum dibuat. Jalankan SQL migrasi database/migrations/2026_11_05_shift_management.sql terlebih dahulu.'), 500);
    }

    /**
     * ADMIN_KANTOR -> selalu kantornya sendiri (input diabaikan).
     * SUPER_ADMIN  -> kantor dari input, harus ada.
     */
    private function resolveOfficeId($input): int
    {
        $scope = $this->officeScope();
        if ($scope) return $scope;
        $id = (int) $input;
        return ($id > 0 && $this->Admin_office_model->getById($id)) ? $id : 0;
    }

    /** Karyawan (EMPLOYEE/DRIVER, aktif) yang boleh dikelola admin ini, atau null. */
    private function getManagedEmployee(int $employeeId)
    {
        if ($employeeId <= 0) return null;
        $emp = $this->db->select('id, office_id, role, status')->where('id', $employeeId)->get('employees')->row_array();
        if (!$emp || !in_array($emp['role'], array('EMPLOYEE', 'DRIVER', 'SALES'), true) || $emp['status'] !== 'ACTIVE') return null;
        $scope = $this->officeScope();
        if ($scope !== null && (int) $emp['office_id'] !== $scope) return null;
        return $emp;
    }

    /** Mengembalikan $shiftId bila shift ACTIVE dan milik $officeId, selain itu null. */
    private function validShiftIdForOffice(int $shiftId, int $officeId): ?int
    {
        if ($shiftId <= 0) return null;
        $s = $this->Shift_model->getShiftById($shiftId);
        if (!$s || $s['status'] !== 'ACTIVE' || (int) $s['office_id'] !== $officeId) return null;
        return $shiftId;
    }
}
