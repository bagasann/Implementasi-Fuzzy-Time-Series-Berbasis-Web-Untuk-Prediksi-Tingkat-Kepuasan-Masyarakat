<?php
require_once __DIR__ . '/../../models/Survey.php';
session_start();
$instansi_id = $_SESSION['user']['institution_id'];
$survei = Survey::getByInstitution($instansi_id);
$type = isset($_GET['type']) ? $_GET['type'] : 'excel';
if ($type === 'excel') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="data_survei.csv"');
    echo "No,Tanggal,Jawaban\n";
    $no=1;
    foreach($survei as $row) {
        echo $no++ . ',"' . $row['created_at'] . '","' . $row['answers'] . "\n";
    }
    exit;
} else if ($type === 'pdf') {
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="data_survei.pdf"');
    // PDF sederhana (teks), bisa dikembangkan dengan FPDF
    echo "%PDF-1.4\n";
    echo "1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n";
    echo "2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n";
    echo "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 612 792]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n";
    $content = "Data Survei Instansi\n\nNo  Tanggal         Jawaban\n";
    $no=1;
    foreach($survei as $row) {
        $content .= $no++ . '  ' . $row['created_at'] . '  ' . $row['answers'] . "\n";
    }
    $len = strlen($content);
    echo "4 0 obj<</Length $len>>stream\n$content\nendstream\nendobj\n";
    echo "5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\n";
    echo "xref\n0 6\n0000000000 65535 f \n0000000010 00000 n \n0000000079 00000 n \n0000000178 00000 n \n0000000331 00000 n \n0000000500 00000 n \ntrailer<</Size 6/Root 1 0 R>>\nstartxref\n600\n%%EOF";
    exit;
} 