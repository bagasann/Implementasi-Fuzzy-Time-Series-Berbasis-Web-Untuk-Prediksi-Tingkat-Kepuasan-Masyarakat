<?php
// controllers/operator/download_survey_data.php

// PENTING: Mulai output buffering segera di awal script
ob_start();

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Institution.php';

session_start();

// Tambahkan use statements ini:
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Dompdf\Dompdf;
use Dompdf\Options;

// --- Validasi Sesi Operator ---
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'operator' || !isset($_SESSION['user']['institution_id'])) {
    // Jika tidak valid, bersihkan buffer dan redirect
    ob_end_clean();
    header('Location: ../../index.php?page=login');
    exit;
}

$institution_id = $_SESSION['user']['institution_id'];
$tahun = isset($_GET['tahun']) ? (($_GET['tahun'] === '' ? null : intval($_GET['tahun']))) : null;
$bulan = isset($_GET['bulan']) ? (($_GET['bulan'] === '' ? null : intval($_GET['bulan']))) : null;
$action = isset($_GET['action']) ? $_GET['action'] : ''; // 'export_excel' atau 'export_pdf'

// --- Ambil Nama Instansi ---
$institution_name = "Instansi Tidak Dikenal";
global $conn; // Pastikan $conn tersedia dari db.php
if (isset($conn) && $conn instanceof mysqli) {
    $stmt_instansi = $conn->prepare("SELECT name FROM institutions WHERE id = ?");
    if ($stmt_instansi) {
        $stmt_instansi->bind_param('i', $institution_id);
        $stmt_instansi->execute();
        $result_instansi = $stmt_instansi->get_result();
        if ($row_instansi = $result_instansi->fetch_assoc()) {
            $institution_name = $row_instansi['name'];
        }
        $stmt_instansi->close();
    }
}

// --- Ambil Data Survei per Unsur (sesuai filter) ---
$where_parts = ["surveys.institution_id = " . intval($institution_id)];
if (!is_null($tahun)) $where_parts[] = "YEAR(surveys.created_at) = " . (isset($conn) ? $conn->real_escape_string($tahun) : $tahun);
if (!is_null($bulan)) $where_parts[] = "MONTH(surveys.created_at) = " . intval($bulan);
$where_clause = "WHERE " . implode(' AND ', $where_parts);

// Ambil unsur IKM
$unsur_default = [
    'Bagaimana Persyaratan pelayanan yang baru saja anda terima:',
    'Bagaimana Sistem, Mekanisme, dan Prosedur pelayanan yang baru saja anda terima:',
    'Bagaimana kecepatan waktu Penyelesaian pelayanannya:',
    'Bagaimana Kesesuaian Biaya/Tarif pelayanannya:',
    'Bagaimana produk hasil pelayanan yang diterima, apakah sesuai dengan ketentuan yang telah ditetapkan:',
    'Bagaimana Kompetensi Pelaksana pelayanannya:',
    'Bagaimana Perilaku Pelaksana dalam pelayanannya:',
    'Bagaimana Penanganan Pengaduan, Saran dan Masukan pelayanan Mal Pelayanan Publik:',
    'Bagaimana Sarana dan prasarana pelayanan Mal Pelayanan Publik:'
];

$unsur = [];
if (isset($conn) && $conn instanceof mysqli) {
    $resu = $conn->query("SELECT * FROM indicators ORDER BY id");
    if ($resu) {
        while ($row = $resu->fetch_assoc()) $unsur[] = $row['name'];
    }
}
if(empty($unsur)) $unsur = $unsur_default;

// Ambil rata-rata per unsur
$avg_unsur = [];
for($i=1;$i<=count($unsur);$i++) {
    $q = null;
    if (isset($conn) && $conn instanceof mysqli) {
        $q = $conn->query("SELECT AVG(survey_results.answer) as avg, COUNT(*) as jml FROM surveys JOIN survey_results ON surveys.id=survey_results.survey_id $where_clause AND survey_results.indicator_id=$i");
    }
    $row = ['avg' => 0, 'jml' => 0];
    if ($q && $q->num_rows > 0) {
        $row = $q->fetch_assoc();
    }
    $avg_unsur[$i] = $row['avg'] ? round($row['avg'],2) : 0;
}

// Data detail survei tidak lagi diperlukan untuk unduhan, jadi tidak perlu diambil

// --- Fuzzy Mamdani (dari kode Anda) ---
function fuzzy_grade($nilai) {
    $rendah = ($nilai <= 2.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? (2.10-$nilai)/0.10 : 0);
    $sedang = ($nilai >= 2.10 && $nilai <= 3.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? ($nilai-2.00)/0.10 : (($nilai > 3.00 && $nilai < 3.10) ? (3.10-$nilai)/0.10 : 0));
    $tinggi = ($nilai >= 3.10) ? 1 : (($nilai > 3.00 && $nilai < 3.10) ? ($nilai-3.00)/0.10 : 0);
    $max = max($rendah, $sedang, $tinggi);
    if ($max == $tinggi) return 'A';
    if ($max == $sedang) return 'B';
    return 'C';
}



// Export Excel: Data mentah per responden (Q1-Q9) untuk instansi operator
function generateExcelOperatorData($institution_id, $institution_name, $tahun, $bulan) {
    if (ob_get_level()) ob_end_clean();
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $filter_text = '';
    if (!is_null($bulan)) $filter_text .= ' Bulan: ' . date('F', mktime(0, 0, 0, $bulan, 1));
    if (!is_null($tahun)) $filter_text .= ' Tahun: ' . $tahun;



    // Header: Responden | Waktu Survei | Q1-Q9
    $headers = ['Responden', 'Waktu Survei'];
    for ($i = 1; $i <= 9; $i++) $headers[] = 'Q' . $i;
    if (!function_exists('colLetter')) {
        function colLetter($colIdx) {
            $letters = '';
            while ($colIdx > 0) {
                $colIdx--;
                $letters = chr(65 + ($colIdx % 26)) . $letters;
                $colIdx = intval($colIdx / 26);
            }
            return $letters;
        }
    }
    foreach ($headers as $idx => $header) {
        $col = colLetter($idx + 1);
        $sheet->setCellValue($col . '1', $header);
        $sheet->getStyle($col . '1')->getFont()->setBold(true);
    }

    // Ambil data survei untuk instansi ini (per tahun/bulan)
    $whereConditions = ["institution_id = $institution_id"];
    if (!is_null($tahun)) $whereConditions[] = "YEAR(created_at) = $tahun";
    if (!is_null($bulan)) $whereConditions[] = "MONTH(created_at) = $bulan";
    $where = "WHERE " . implode(' AND ', $whereConditions);
    global $conn;
    $sql = "SELECT id, created_at FROM surveys $where ORDER BY created_at ASC";
    $result = $conn->query($sql);
    $rowNum = 2;
    $no = 1;
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $sheet->setCellValue('A' . $rowNum, $no++);
            // Kolom waktu survei
            $sheet->setCellValue('B' . $rowNum, date('d/m/Y H:i:s', strtotime($row['created_at'])));
            $answers = method_exists('Survey', 'getRawAnswers') ? Survey::getRawAnswers($row['id']) : [];
            for ($i = 1; $i <= 9; $i++) {
                $col = colLetter($i + 2); // Q1=col C, Q2=col D, ...
                $sheet->setCellValue($col . $rowNum, isset($answers[$i]) ? $answers[$i] : '');
            }
            $rowNum++;
        }
    }

    foreach (range('A', $sheet->getHighestColumn()) as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="data_survei_ikm_' . str_replace(' ', '_', $institution_name) . '_' . date('Ymd_His') . '.xlsx"');
    header('Cache-Control: max-age=0');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}


// Export PDF: Data mentah per responden (Q1-Q9) untuk instansi operator
function generatePdfOperatorData($institution_id, $institution_name, $tahun, $bulan) {
    if (ob_get_level()) ob_end_clean();
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $dompdf = new Dompdf($options);

    $filter_text = '';
    if (!is_null($bulan)) $filter_text .= ' Bulan: ' . date('F', mktime(0, 0, 0, $bulan, 1));
    if (!is_null($tahun)) $filter_text .= ' Tahun: ' . $tahun;

    $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Data Survei IKM</title><style>body{font-family:sans-serif;font-size:10pt;}h1{text-align:center;margin-bottom:20px;font-size:14pt;}table{width:100%;border-collapse:collapse;margin-bottom:20px;}th,td{border:1px solid #ccc;padding:8px;text-align:left;}th{background-color:#f2f2f2;}</style></head><body>';
    $html .= '<h1>Data Survei IKM ' . htmlspecialchars($institution_name ?? '') . $filter_text . '</h1>';
    $html .= '<table><thead><tr><th>Responden</th><th>Waktu Survei</th>';
    for ($i = 1; $i <= 9; $i++) $html .= '<th>Q' . $i . '</th>';
    $html .= '</tr></thead><tbody>';

    global $conn;
    $whereConditions = ["institution_id = $institution_id"];
    if (!is_null($tahun)) $whereConditions[] = "YEAR(created_at) = $tahun";
    if (!is_null($bulan)) $whereConditions[] = "MONTH(created_at) = $bulan";
    $where = "WHERE " . implode(' AND ', $whereConditions);
    $sql = "SELECT id, created_at FROM surveys $where ORDER BY created_at ASC";
    $result = $conn->query($sql);
    $no = 1;
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $html .= '<tr><td>' . $no++ . '</td>';
            // Kolom waktu survei
            $html .= '<td>' . date('d/m/Y H:i:s', strtotime($row['created_at'])) . '</td>';
            $answers = method_exists('Survey', 'getRawAnswers') ? Survey::getRawAnswers($row['id']) : [];
            for ($i = 1; $i <= 9; $i++) {
                $html .= '<td>' . (isset($answers[$i]) ? $answers[$i] : '') . '</td>';
            }
            $html .= '</tr>';
        }
    }
    $html .= '</tbody></table>';
    $html .= '<script type="text/php">if ( isset($pdf) ) { $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}"; $font = $fontMetrics->get_font("sans-serif", "normal"); $size = 8; $y = $pdf->get_height() - 24; $x = $pdf->get_width() - 15 - $fontMetrics->get_text_width($text, $font, $size); $pdf->page_text($x, $y, $text, $font, $size); }</script>';
    $html .= '</body></html>';

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream('data_survei_ikm_' . str_replace(' ', '_', $institution_name) . '_' . date('Ymd_His') . '.pdf', ['Attachment' => true]);
    exit;
}

// --- LOGIKA UTAMA DOWNLOAD ---
if ($action === 'export_excel') {
    generateExcelOperatorData($institution_id, $institution_name, $tahun, $bulan);
} elseif ($action === 'export_pdf') {
    generatePdfOperatorData($institution_id, $institution_name, $tahun, $bulan);
} else {
    ob_end_clean();
    header('Location: ../../views/operator/survey_data.php?msg=error_format');
    exit;
}