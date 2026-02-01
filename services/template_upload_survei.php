<?php
// services/template_upload_survei.php
// Endpoint: Menghasilkan file template Excel untuk upload survei

declare(strict_types=1);

session_start();
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ../index.php?page=login');
    exit;
}


require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../models/Institution.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;


$institutions = Institution::getAll();

$questions = [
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

$spreadsheet = new Spreadsheet();

// Sheet 1: Instansi
$sheet1 = $spreadsheet->getActiveSheet();
$sheet1->setTitle('Instansi');
$sheet1->setCellValue('A1', 'Kode Instansi');
$sheet1->setCellValue('B1', 'Nama Instansi');
foreach ($institutions as $i => $ins) {
    $sheet1->setCellValue('A'.($i+2), $ins['id']);
    $sheet1->setCellValue('B'.($i+2), $ins['name']);
}
$sheet1->getStyle('A1:B1')->getFont()->setBold(true);

// Sheet 2: SurveyResponses
$sheet2 = $spreadsheet->createSheet();
$sheet2->setTitle('SurveyResponses');
$headers = [
    'response_id', 'instansi_code', 'tanggal_survei', 'jam',
    'jenis_kelamin', 'umur', 'pendidikan', 'pekerjaan'
];
for ($i=1; $i<=9; $i++) {
    $headers[] = 'q'.$i;
}
foreach ($headers as $i => $header) {
    $colIndex = $i + 1; // 1-based
    $colString = Coordinate::stringFromColumnIndex($colIndex) . '1';
    $sheet2->setCellValue($colString, $header);
}
// Contoh baris
$sheet2->setCellValue('A2', ''); // response_id
$sheet2->setCellValue('B2', $institutions[0]['id'] ?? ''); // instansi_code
$sheet2->setCellValue('C2', '2025-01-18'); // tanggal_survei
$sheet2->setCellValue('D2', '09:30'); // jam
$sheet2->setCellValue('E2', 'Laki-laki'); // jenis_kelamin
$sheet2->setCellValue('F2', 32); // umur
$sheet2->setCellValue('G2', 'S1'); // pendidikan
$sheet2->setCellValue('H2', 'PNS'); // pekerjaan
$sheet2->setCellValue('I2', 4); // q1
$sheet2->setCellValue('J2', 3); // q2
$sheet2->setCellValue('K2', 2); // q3
$sheet2->setCellValue('L2', 1); // q4
$sheet2->setCellValue('M2', 4); // q5
$sheet2->setCellValue('N2', 3); // q6
$sheet2->setCellValue('O2', 2); // q7
$sheet2->setCellValue('P2', 1); // q8
$sheet2->setCellValue('Q2', 4); // q9
$sheet2->getStyle('A1:Q1')->getFont()->setBold(true);

// Output
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="template_upload_survei.xlsx"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;


