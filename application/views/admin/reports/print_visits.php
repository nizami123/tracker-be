<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kunjungan</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 11px; color: #1a1a1a; padding: 24px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 5px 6px; text-align: left; }
        th { background: #f1f3f5; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()">Cetak / Simpan sebagai PDF</button></div>
    <h2>Laporan Kunjungan</h2>
    <p>Periode: <?= html_escape($filters['date_from']) ?> s/d <?= html_escape($filters['date_to']) ?></p>
    <?php $this->load->view('admin/reports/visit_tables', array('summary' => $summary, 'rows' => $rows, 'linkQuery' => null)); ?>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
