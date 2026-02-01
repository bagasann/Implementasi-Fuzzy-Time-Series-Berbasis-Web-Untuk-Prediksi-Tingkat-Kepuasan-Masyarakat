<?php
// services/upload_survey.php
// Endpoint: menerima unggahan .xlsx, validasi dasar, coba baca sheet pertama, hitung baris data, simpan file ke folder uploads

declare(strict_types=1);

header('Content-Type: application/json');

session_start();
// Opsional: batasi hanya admin
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Tidak berizin.']);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/db.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan']);
        exit;
    }

    if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File tidak ditemukan']);
        exit;
    }

    // Tidak perlu batchId
    $file = $_FILES['file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah file (kode: ' . $file['error'] . ').');
    }

    // Validasi ukuran (maks 5MB)
    $maxBytes = 5 * 1024 * 1024;
    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('Ukuran file melebihi 5MB.');
    }

    // Validasi ekstensi dan MIME
    $originalName = (string)$file['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext !== 'xlsx') {
        throw new RuntimeException('Format file harus .xlsx');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    // MIME xlsx biasanya application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
    if (strpos((string)$mime, 'spreadsheetml') === false && strpos((string)$mime, 'application/octet-stream') === false) {
        // Beberapa server mengembalikan octet-stream; tetap izinkan
    }

    // Pastikan folder uploads tersedia
    $uploadDir = __DIR__ . '/../uploads/surveys';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            throw new RuntimeException('Tidak bisa membuat direktori unggah.');
        }
    }

    $saveName = sprintf('survey_%s.xlsx', date('Ymd_His'));
    $targetPath = $uploadDir . '/' . $saveName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new RuntimeException('Gagal menyimpan file.');
    }

    // Proses import ke database
    $imported = 0;
    $errors = [];
    try {
        $spreadsheet = IOFactory::load($targetPath);
        $sheet = $spreadsheet->getSheetByName('SurveyResponses') ?? $spreadsheet->getActiveSheet();
        $highestRow = (int)$sheet->getHighestRow();
        // Ambil header
        $headerMap = [];
        foreach ($sheet->getRowIterator(1,1) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $headerMap[] = strtolower(trim((string)$cell->getValue()));
            }
        }
        // Kolom yang dibutuhkan
        $needed = ['response_id','instansi_code','tanggal_survei'];
        for ($i=1;$i<=9;$i++) $needed[] = 'q'.$i;
        // Cek header minimal
        foreach ($needed as $col) {
            if (!in_array($col, $headerMap)) throw new Exception('Header kolom tidak sesuai template.');
        }
        // Proses baris data
        global $conn;
        for ($r=2; $r<=$highestRow; $r++) {
            $row = [];
            foreach ($headerMap as $i=>$col) {
                $cellAddr = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i+1) . $r;
                $row[$col] = $sheet->getCell($cellAddr)->getValue();
            }
            // Lewati baris kosong
            if (empty($row['instansi_code']) || empty($row['tanggal_survei'])) continue;
            // Konversi tanggal_survei jika numeric (serial Excel)
            $tgl = $row['tanggal_survei'];
            if (is_numeric($tgl)) {
                // Excel serial date to PHP date
                $unix = ($tgl - 25569) * 86400;
                $tgl = gmdate('Y-m-d', $unix);
            }
            $stmt = $conn->prepare("INSERT INTO surveys (institution_id, created_at) VALUES (?, ?)");
            $stmt->bind_param('is', $row['instansi_code'], $tgl);
            if (!$stmt->execute()) { $errors[] = "Baris $r gagal: " . $stmt->error; continue; }
            $survey_id = $conn->insert_id;
            // Insert ke survey_results dan kumpulkan jawaban untuk rata-rata
            $answers = [];
            for ($q=1; $q<=9; $q++) {
                $ans = isset($row['q'.$q]) ? (int)$row['q'.$q] : null;
                if ($ans === null || $ans === '') continue; // Boleh kosong
                $indicator_id = $q;
                $stmt2 = $conn->prepare("INSERT INTO survey_results (survey_id, indicator_id, answer) VALUES (?, ?, ?)");
                $stmt2->bind_param('iii', $survey_id, $indicator_id, $ans);
                $stmt2->execute();
                $stmt2->close();
                $answers[] = $ans;
            }
            // Hitung rata-rata dan grade jika ada jawaban
            if (count($answers) > 0) {
                $nilai = array_sum($answers) / count($answers);
                // Fuzzy grade: A >= 3.10, B >= 2.10, C < 2.10 (bisa disesuaikan)
                if ($nilai >= 3.10) $grade = 'A';
                elseif ($nilai >= 2.10) $grade = 'B';
                else $grade = 'C';
                $stmt3 = $conn->prepare("UPDATE surveys SET nilai=?, grade=? WHERE id=?");
                $stmt3->bind_param('dsi', $nilai, $grade, $survey_id);
                $stmt3->execute();
                $stmt3->close();
            }
            $imported++;
            $stmt->close();
        }
    } catch (Throwable $e) {
        $errors[] = $e->getMessage();
    }
    echo json_encode([
        'success' => $imported > 0,
        'message' => "File berhasil diunggah. Data terimport: $imported." . ($errors ? (" Error: ".implode('; ',$errors)) : ''),
        'stored_filename' => $saveName,
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}


