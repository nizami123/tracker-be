<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Pembaca & penulis .xlsx minimal TANPA library eksternal (proyek ini tidak
 * memiliki PhpSpreadsheet). Hanya butuh ekstensi PHP `zip` (ZipArchive) dan
 * `SimpleXML` — keduanya umum aktif di hosting PHP.
 *
 * Cakupan sengaja sempit (cukup untuk template/import jadwal shift):
 *  - xlsx_write(): sel teks, judul tebal berwarna, lebar kolom, freeze pane,
 *    dropdown (data validation) berupa daftar pendek.
 *  - xlsx_read(): membaca satu sheet ke array, mendukung shared string,
 *    inline string, angka, boolean, dan hasil formula (nilai cache).
 *
 * Bila suatu saat composer-require phpoffice/phpspreadsheet, cukup ganti dua
 * fungsi ini; controller hanya memanggil keduanya.
 */

if (!function_exists('xlsx_available')) {
    function xlsx_available(): bool
    {
        return class_exists('ZipArchive') && function_exists('simplexml_load_string');
    }
}

if (!function_exists('xlsx_col_letter')) {
    /** 0 -> A, 25 -> Z, 26 -> AA */
    function xlsx_col_letter(int $i): string
    {
        $s = '';
        $i++;
        while ($i > 0) {
            $m = ($i - 1) % 26;
            $s = chr(65 + $m) . $s;
            $i = intdiv($i - 1, 26);
        }
        return $s;
    }
}

if (!function_exists('xlsx_col_index')) {
    /** "A" -> 0, "AA" -> 26 dari referensi sel seperti "AB12". */
    function xlsx_col_index(string $ref): int
    {
        preg_match('/^([A-Z]+)/', strtoupper($ref), $m);
        $letters = $m[1] ?? 'A';
        $n = 0;
        for ($i = 0, $len = strlen($letters); $i < $len; $i++) {
            $n = $n * 26 + (ord($letters[$i]) - 64);
        }
        return $n - 1;
    }
}

if (!function_exists('xlsx_xml')) {
    function xlsx_xml(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('xlsx_write')) {
    /**
     * @param array $sheets list of:
     *   name       string  nama sheet (maks 31 karakter, tanpa : \ / ? * [ ])
     *   rows       array   list baris; tiap sel = string, atau array(string, styleId)
     *   widths     array   lebar kolom (karakter) per indeks kolom
     *   freeze     array   array(kolomDibekukan, barisDibekukan), mis. array(2, 1)
     *   header_row bool    baris 1 diberi gaya judul (style 1)
     *   cell_style int     style default sel lain (0 umum, 2 teks, 5 wrap)
     *   validation array   array('sqref' => 'C2:AG40', 'list' => array('P','S','OFF','-'))
     * Style: 0 umum | 1 judul (tebal putih di biru) | 2 teks rata tengah | 3 tebal | 4 judul tanggal akhir pekan (merah) | 5 wrap
     * @return string isi file .xlsx (biner) atau '' bila gagal
     */
    function xlsx_write(array $sheets): string
    {
        if (!xlsx_available() || empty($sheets)) return '';

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) return '';

        $ct = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $wbSheets = '';
        $wbRels = '';
        foreach ($sheets as $i => $_) {
            $n = $i + 1;
            $ct .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $name = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', (string) $sheets[$i]['name']);
            $wbSheets .= '<sheet name="' . xlsx_xml(mb_substr($name, 0, 31)) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            $wbRels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
        }
        $ct .= '</Types>';
        $wbRels .= '<Relationship Id="rId' . (count($sheets) + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $zip->addFromString('[Content_Types].xml', $ct);
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $wbSheets . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $wbRels . '</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3">'
            .   '<font><sz val="11"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            .   '<fill><patternFill patternType="none"/></fill>'
            .   '<fill><patternFill patternType="gray125"/></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FF1D4ED8"/><bgColor indexed="64"/></patternFill></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFD63939"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            .   '<border><left style="thin"><color rgb="FFD0D5DD"/></left><right style="thin"><color rgb="FFD0D5DD"/></right>'
            .   '<top style="thin"><color rgb="FFD0D5DD"/></top><bottom style="thin"><color rgb="FFD0D5DD"/></bottom><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .   '<xf numFmtId="49" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .   '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            .   '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .   '<xf numFmtId="49" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .   '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment wrapText="1" vertical="top"/></xf>'
            . '</cellXfs></styleSheet>');

        foreach ($sheets as $i => $sh) {
            $rows = $sh['rows'] ?? array();
            $cellStyle = (int) ($sh['cell_style'] ?? 0);
            $maxCol = 0;
            $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
               . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

            $x .= '<sheetViews><sheetView workbookViewId="0"' . ($i === 0 ? ' tabSelected="1"' : '') . '>';
            if (!empty($sh['freeze'])) {
                $xs = (int) $sh['freeze'][0]; $ys = (int) $sh['freeze'][1];
                $tl = xlsx_col_letter($xs) . ($ys + 1);
                $x .= '<pane' . ($xs ? ' xSplit="' . $xs . '"' : '') . ($ys ? ' ySplit="' . $ys . '"' : '')
                    . ' topLeftCell="' . $tl . '" activePane="' . ($xs && $ys ? 'bottomRight' : ($ys ? 'bottomLeft' : 'topRight')) . '" state="frozen"/>';
            }
            $x .= '</sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/>';

            if (!empty($sh['widths'])) {
                $x .= '<cols>';
                foreach ($sh['widths'] as $ci => $w) {
                    $x .= '<col min="' . ($ci + 1) . '" max="' . ($ci + 1) . '" width="' . (float) $w . '" customWidth="1"/>';
                }
                $x .= '</cols>';
            }

            $x .= '<sheetData>';
            foreach ($rows as $ri => $row) {
                $rn = $ri + 1;
                $x .= '<row r="' . $rn . '">';
                foreach ($row as $ci => $cell) {
                    $maxCol = max($maxCol, $ci);
                    $style = $cellStyle;
                    if (is_array($cell)) { $style = (int) $cell[1]; $cell = $cell[0]; }
                    elseif (!empty($sh['header_row']) && $ri === 0) { $style = 1; }
                    $cell = (string) $cell;
                    $ref = xlsx_col_letter($ci) . $rn;
                    if ($cell === '') {
                        $x .= '<c r="' . $ref . '" s="' . $style . '"/>';
                    } else {
                        $x .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . xlsx_xml($cell) . '</t></is></c>';
                    }
                }
                $x .= '</row>';
            }
            $x .= '</sheetData>';

            if (!empty($sh['validation']['list']) && !empty($sh['validation']['sqref'])) {
                $list = implode(',', $sh['validation']['list']);
                if (strlen($list) <= 250 && strpos($list, '"') === false) {
                    $x .= '<dataValidations count="1"><dataValidation type="list" allowBlank="1" showErrorMessage="1" errorStyle="warning"'
                        . ' errorTitle="Kode shift" error="Isi dengan kode shift, OFF, atau - (hapus)."'
                        . ' sqref="' . xlsx_xml($sh['validation']['sqref']) . '"><formula1>"' . xlsx_xml($list) . '"</formula1></dataValidation></dataValidations>';
                }
            }
            $x .= '</worksheet>';
            $zip->addFromString('xl/worksheets/sheet' . ($i + 1) . '.xml', $x);
        }

        $zip->close();
        $bin = (string) file_get_contents($tmp);
        @unlink($tmp);
        return $bin;
    }
}

if (!function_exists('xlsx_read')) {
    /**
     * Membaca satu sheet .xlsx.
     * @param string $path    file .xlsx
     * @param string $prefer  nama sheet yang diutamakan; bila tidak ada -> sheet pertama
     * @return array array('rows' => array[nomorBaris(1-based)][indeksKolom(0-based)] => string)  atau array('error' => pesan)
     */
    function xlsx_read(string $path, string $prefer = ''): array
    {
        if (!xlsx_available()) return array('error' => 'Ekstensi PHP zip belum aktif di server (diperlukan untuk membaca Excel).');

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) return array('error' => 'File bukan Excel (.xlsx) yang valid.');

        // Perlindungan zip-bomb: total ukuran terdekompresi dibatasi.
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i);
            $total += (int) ($st['size'] ?? 0);
        }
        if ($total > 50 * 1024 * 1024) { $zip->close(); return array('error' => 'Isi file Excel terlalu besar.'); }

        $load = function (string $name) use ($zip) {
            $s = $zip->getFromName($name);
            if ($s === false) return null;
            $prev = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($s, 'SimpleXMLElement', LIBXML_NONET | LIBXML_COMPACT);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            return $xml ?: null;
        };

        $wb = $load('xl/workbook.xml');
        if (!$wb) { $zip->close(); return array('error' => 'File bukan Excel (.xlsx) yang valid (workbook tidak terbaca). Jika file berformat .xls lama, buka di Excel lalu Save As .xlsx.'); }

        // Peta rId -> target.
        $rels = array();
        $relXml = $load('xl/_rels/workbook.xml.rels');
        if ($relXml) {
            foreach ($relXml->Relationship as $r) {
                $t = (string) $r['Target'];
                $rels[(string) $r['Id']] = ltrim(strpos($t, '/') === 0 ? substr($t, 1) : 'xl/' . $t, '/');
            }
        }
        $target = null;
        $wb->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        foreach ($wb->sheets->sheet as $sheet) {
            $rid = (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if (!isset($rels[$rid])) continue;
            if ($target === null) $target = $rels[$rid];
            if ($prefer !== '' && strcasecmp((string) $sheet['name'], $prefer) === 0) { $target = $rels[$rid]; break; }
        }
        if ($target === null) { $zip->close(); return array('error' => 'Sheet tidak ditemukan di file Excel.'); }

        // Shared strings.
        $shared = array();
        $ss = $load('xl/sharedStrings.xml');
        if ($ss) {
            foreach ($ss->si as $si) {
                if (isset($si->t)) { $shared[] = (string) $si->t; continue; }
                $txt = '';
                foreach ($si->r as $run) $txt .= (string) $run->t;
                $shared[] = $txt;
            }
        }

        $sheetXml = $load($target);
        $zip->close();
        if (!$sheetXml) return array('error' => 'Isi sheet tidak terbaca.');

        $rows = array();
        $autoRow = 0;
        foreach ($sheetXml->sheetData->row as $row) {
            $autoRow++;
            $rn = isset($row['r']) ? (int) $row['r'] : $autoRow;
            $autoRow = $rn;
            $autoCol = -1;
            foreach ($row->c as $c) {
                $ci = isset($c['r']) ? xlsx_col_index((string) $c['r']) : $autoCol + 1;
                $autoCol = $ci;
                $t = (string) $c['t'];
                if ($t === 's')              $val = $shared[(int) $c->v] ?? '';
                elseif ($t === 'inlineStr')  { $val = isset($c->is->t) ? (string) $c->is->t : ''; if ($val === '' && isset($c->is->r)) { foreach ($c->is->r as $run) $val .= (string) $run->t; } }
                elseif ($t === 'b')          $val = ((string) $c->v) === '1' ? 'TRUE' : 'FALSE';
                else                         $val = isset($c->v) ? (string) $c->v : '';
                if ($val !== '') $rows[$rn][$ci] = $val;
            }
        }
        return array('rows' => $rows);
    }
}
