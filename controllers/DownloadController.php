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
$tahun_dl = isset($_GET['tahun_dl']) ? intval($_GET['tahun_dl']) : date('Y');
$bulan_dl = isset($_GET['bulan_dl']) ? intval($_GET['bulan_dl']) : null;
$instansi_id_dl = isset($_GET['instansi_dl']) ? intval($_GET['instansi_dl']) : null;
$format = isset($_GET['download']) ? $_GET['download'] : 'excel'; // Default ke excel

// Ambil data survei berdasarkan filter
// Method ini sekarang hanya mengembalikan: id, institution_id, created_at, nilai, grade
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

    // Judul di atas tabel
    $sheet->setCellValue('A1', 'Data Survei IKM MPP Kota Bandung' . $filterText);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1')->getAlignment()->setHorizontal('left');

    // Header tabel: Responden | Waktu Survei | Q1 | Q2 | ... | Q9
    $headers = ['Responden', 'Waktu Survei'];
    for ($i = 1; $i <= 9; $i++) {
        $headers[] = 'Q' . $i;
    }

    // Use PhpSpreadsheet's Coordinate helper for column letters
    if (!function_exists('colLetter')) {
        function colLetter($colIdx) {
            // 1-based index
            $letters = '';
            while ($colIdx > 0) {
                $colIdx--;
                $letters = chr(65 + ($colIdx % 26)) . $letters;
                $colIdx = intval($colIdx / 26);
            }
            return $letters;
        }
    }

    // Kelompokkan data per instansi
    $groupedData = [];
    foreach ($data as $survey) {
        $institutionId = $survey['institution_id'];
        if (!isset($groupedData[$institutionId])) {
            $groupedData[$institutionId] = [];
        }
        $groupedData[$institutionId][] = $survey;
    }

    $currentRow = 3; // Mulai dari baris 3 (setelah judul dan spasi)

    // Iterasi per instansi
    foreach ($groupedData as $institutionId => $surveys) {
        if (!isset($institutions[$institutionId])) {
            continue; // Skip jika instansi tidak ditemukan
        }

        $institutionName = $institutions[$institutionId];
        
        // Header instansi
        $sheet->setCellValue('A' . $currentRow, 'INSTANSI: ' . $institutionName);
        $sheet->getStyle('A' . $currentRow)->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A' . $currentRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('E6E6FA');
        $sheet->mergeCells('A' . $currentRow . ':' . colLetter(count($headers)) . $currentRow);
        $currentRow++;

        // Header tabel untuk instansi ini
        foreach ($headers as $idx => $header) {
            $col = colLetter($idx + 1);
            $sheet->setCellValue($col . $currentRow, $header);
            $sheet->getStyle($col . $currentRow)->getFont()->setBold(true);
            $sheet->getStyle($col . $currentRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('F0F0F0');
        }
        $currentRow++;

        // Data survei untuk instansi ini
        $no = 1;
        foreach ($surveys as $survey) {
            $sheet->setCellValue('A' . $currentRow, $no++);
            // Kolom waktu survei
            $sheet->setCellValue('B' . $currentRow, date('d/m/Y H:i:s', strtotime($survey['created_at'])));
            $answers = method_exists('Survey', 'getRawAnswers') ? Survey::getRawAnswers($survey['id']) : [];
            for ($i = 1; $i <= 9; $i++) {
                $col = colLetter($i + 2); // Q1=col 3=C, Q2=col 4=D, ...
                $sheet->setCellValue($col . $currentRow, isset($answers[$i]) ? $answers[$i] : '');
            }
            $currentRow++;
        }

        // Tambah spasi antar instansi
        $currentRow += 2;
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
    $options->set('isRemoteEnabled', true);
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

    // Kelompokkan data per instansi
    $groupedData = [];
    foreach ($data as $survey) {
        $institutionId = $survey['institution_id'];
        if (!isset($groupedData[$institutionId])) {
            $groupedData[$institutionId] = [];
        }
        $groupedData[$institutionId][] = $survey;
    }

    // Konten HTML untuk PDF
    $html = '<!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Laporan Jawaban Survei IKM</title>
        <style>
            body { font-family: sans-serif; font-size: 10pt; }
            h1 { text-align: center; margin-bottom: 20px; font-size: 14pt; }
            .institution-header { 
                background-color: #E6E6FA; 
                padding: 8px; 
                margin: 15px 0 10px 0; 
                font-weight: bold; 
                font-size: 11pt;
                border-left: 4px solid #4B0082;
            }
            table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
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
        <h1>Data Jawaban Survei IKM MPP Kota Bandung' . $filterText . '</h1>';

    // Iterasi per instansi
    foreach ($groupedData as $institutionId => $surveys) {
        if (!isset($institutions[$institutionId])) {
            continue; // Skip jika instansi tidak ditemukan
        }

        $institutionName = $institutions[$institutionId];
        
        // Header instansi
        $html .= '<div class="institution-header">INSTANSI: ' . htmlspecialchars($institutionName) . '</div>';
        
        // Tabel untuk instansi ini
        $html .= '<table>
            <thead>
                <tr>
                    <th>Responden</th>
                    <th>Waktu Survei</th>';
        for ($i = 1; $i <= 9; $i++) {
            $html .= '<th>Q' . $i . '</th>';
        }
        $html .= '</tr>
            </thead>
            <tbody>';

        $no = 1;
        foreach ($surveys as $survey) {
            $html .= '<tr>';
            $html .= '<td>' . $no++ . '</td>';
            // Kolom waktu survei
            $html .= '<td>' . date('d/m/Y H:i:s', strtotime($survey['created_at'])) . '</td>';
            // Ambil jawaban mentah per unsur dari Survey::getRawAnswers($survey['id'])
            if (method_exists('Survey', 'getRawAnswers')) {
                $answers = Survey::getRawAnswers($survey['id']);
            } else {
                $answers = [];
            }
            for ($i = 1; $i <= 9; $i++) {
                $html .= '<td>' . (isset($answers[$i]) ? htmlspecialchars($answers[$i]) : '') . '</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody>
        </table>';
    }

    $html .= '<script type="text/php">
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
    $dompdf->setPaper('A4', 'landscape');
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
    header('Location: ../index.php?page=dashboard&sub=instansi&msg=error_format');
    exit;
}