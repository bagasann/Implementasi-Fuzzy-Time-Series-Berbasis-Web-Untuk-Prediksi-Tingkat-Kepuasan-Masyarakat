<?php
// controllers/DownloadController.php

// Pastikan autoload.php dimuat agar library dapat digunakan
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/db.php'; // Pastikan koneksi DB tersedia
require_once __DIR__ . '/../models/Survey.php';
require_once __DIR__ . '/../models/Institution.php';

// Gunakan namespace PhpSpreadsheet
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;
use Dompdf\Options;

// Pastikan user sudah login dan memiliki role admin jika diperlukan
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    // Sesuaikan redirect sesuai alur login Anda
    header('Location: ../index.php?page=login');
    exit;
}

// Ambil parameter filter dari URL
$tahun_dl = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');
$bulan_dl = isset($_GET['bulan']) ? intval($_GET['bulan']) : null;
$instansi_id_dl = isset($_GET['instansi']) ? intval($_GET['instansi']) : null;
$format = isset($_GET['format']) ? $_GET['format'] : 'excel'; // Default ke excel

// Ambil data survei berdasarkan filter
// Anda mungkin perlu menyesuaikan metode ini di model Survey.php
// Pastikan Survey::getAllSurveysFiltered mengembalikan array data survei yang siap digunakan
$surveys = Survey::getAllSurveysFiltered($tahun_dl, $bulan_dl, $instansi_id_dl);

// Ambil daftar instansi untuk lookup nama
$institutions = [];
global $conn; // Pastikan $conn tersedia dari db.php
$res = $conn->query("SELECT id, name FROM institutions");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $institutions[$row['id']] = $row['name'];
    }
}

// === FUNGSI GENERATE EXCEL ===
function generateExcel($data, $institutions, $tahun, $bulan, $instansiId) {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    // Judul laporan
    $filterText = "";
    if ($instansiId && isset($institutions[$instansiId])) {
        $filterText .= " Instansi: " . $institutions[$instansiId];
    }
    if ($bulan) {
        $filterText .= " Bulan: " . date('F', mktime(0, 0, 0, $bulan, 1));
    }
    if ($tahun) {
        $filterText .= " Tahun: " . $tahun;
    }
    if (empty($filterText)) {
        $filterText = " (Semua Data)";
    } else {
        $filterText = " ($filterText)";
    }

    $sheet->setCellValue('A1', 'Data Survei IKM MPP Kota Bandung' . $filterText);
    $sheet->mergeCells('A1:G1'); // Merge sesuai jumlah kolom header Anda
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

    // Header tabel
    $headers = [
        'ID', 'Nama Instansi', 'Tanggal Survei', 'Jenis Layanan', 'Tingkat Kepuasan',
        'Kritik/Saran', 'NRP/NIP (Opsional)'
    ];
    $col = 'A';
    foreach ($headers as $header) {
        $sheet->setCellValue($col . '3', $header);
        $sheet->getStyle($col . '3')->getFont()->setBold(true);
        $col++;
    }

    // Data
    $rowNum = 4;
    foreach ($data as $survey) {
        $sheet->setCellValue('A' . $rowNum, $survey['id']);
        $sheet->setCellValue('B' . $rowNum, $institutions[$survey['institution_id']] ?? 'Tidak Diketahui');
        $sheet->setCellValue('C' . $rowNum, $survey['created_at']);
        $sheet->setCellValue('D' . $rowNum, $survey['service_type']);
        $sheet->setCellValue('E' . $rowNum, $survey['satisfaction_level']); // Sesuaikan jika ada terjemahan nilai
        $sheet->setCellValue('F' . $rowNum, $survey['feedback']);
        $sheet->setCellValue('G' . $rowNum, $survey['identity_number']);
        $rowNum++;
    }

    // Auto-size columns
    foreach (range('A', $sheet->getHighestColumn()) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Set header untuk download
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="data_survei_ikm_' . date('Ymd_His') . '.xlsx"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// === FUNGSI GENERATE PDF ===
function generatePdf($data, $institutions, $tahun, $bulan, $instansiId) {
    // Konfigurasi Dompdf
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true); // Penting jika ada gambar eksternal/CSS dari URL
    $dompdf = new Dompdf($options);

    // Filter text for PDF title
    $filterText = "";
    if ($instansiId && isset($institutions[$instansiId])) {
        $filterText .= " Instansi: " . $institutions[$instansiId];
    }
    if ($bulan) {
        $filterText .= " Bulan: " . date('F', mktime(0, 0, 0, $bulan, 1));
    }
    if ($tahun) {
        $filterText .= " Tahun: " . $tahun;
    }
    if (empty($filterText)) {
        $filterText = " (Semua Data)";
    } else {
        $filterText = " ($filterText)";
    }

    // Konten HTML untuk PDF
    $html = '<!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Laporan Survei IKM</title>
        <style>
            body { font-family: sans-serif; font-size: 10pt; }
            h1 { text-align: center; margin-bottom: 20px; font-size: 14pt; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; }
            .footer {
                position: fixed;
                bottom: 0;
                width: 100%;
                text-align: right;
                font-size: 8pt;
                color: #555;
            }
        </style>
    </head>
    <body>
        <h1>Data Survei IKM MPP Kota Bandung' . $filterText . '</h1>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Instansi</th>
                    <th>Tanggal</th>
                    <th>Layanan</th>
                    <th>Kepuasan</th>
                    <th>Kritik/Saran</th>
                    <th>NRP/NIP</th>
                </tr>
            </thead>
            <tbody>';

    foreach ($data as $survey) {
        $html .= '<tr>
                    <td>' . htmlspecialchars($survey['id']) . '</td>
                    <td>' . htmlspecialchars($institutions[$survey['institution_id']] ?? 'N/A') . '</td>
                    <td>' . htmlspecialchars($survey['created_at']) . '</td>
                    <td>' . htmlspecialchars($survey['service_type']) . '</td>
                    <td>' . htmlspecialchars($survey['satisfaction_level']) . '</td>
                    <td>' . htmlspecialchars($survey['feedback']) . '</td>
                    <td>' . htmlspecialchars($survey['identity_number']) . '</td>
                </tr>';
    }

    $html .= '</tbody>
        </table>
        <script type="text/php">
            if ( isset($pdf) ) {
                $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
                $font = $fontMetrics->get_font("sans-serif", "normal");
                $size = 8;
                $y = $pdf->get_height() - 24;
                $x = $pdf->get_width() - 15 - $fontMetrics->get_text_width($text, $font, $size);
                $pdf->page_text($x, $y, $text, $font, $size);
            }
        </script>
    </body>
    </html>';

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape'); // Atur ukuran kertas dan orientasi
    $dompdf->render();

    // Set header untuk download
    $dompdf->stream('data_survei_ikm_' . date('Ymd_His') . '.pdf', ['Attachment' => true]);
    exit;
}

// === LOGIKA UTAMA DOWNLOAD ===
if ($format === 'excel') {
    generateExcel($surveys, $institutions, $tahun_dl, $bulan_dl, $instansi_id_dl);
} elseif ($format === 'pdf') {
    generatePdf($surveys, $institutions, $tahun_dl, $bulan_dl, $instansi_id_dl);
} else {
    // Format tidak valid, redirect kembali atau tampilkan error
    header('Location: ../index.php?page=dashboard&sub=instansi&msg=error_format');
    exit;
}