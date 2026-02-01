<?php
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Institution.php';
session_start();
$instansi_id = $_SESSION['user']['institution_id'];
$survei = Survey::getByInstitution($instansi_id);
$active_menu = 'kelola_survei';
include __DIR__ . '/sidebar.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Data Survei - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fa; margin:0; }
        .main-content { margin-left:220px; padding:36px 36px 36px 36px; }
        .survei-table { background:#fff; border-radius:10px; box-shadow:0 2px 12px rgba(0,0,0,0.06); margin-bottom:32px; border:1px solid #e3eafc; }
        .survei-table table { width:100%; border-collapse:collapse; }
        .survei-table th, .survei-table td { padding:12px 8px; text-align:center; }
        .survei-table th { background:#357ae8; color:#fff; }
        .survei-table tr:nth-child(even) td { background:#f4f6fa; }
        .survei-table td { background:#fff; }
        .download-btns { margin-top:24px; display:flex; gap:18px; }
        .download-btns a { padding:10px 24px; border-radius:7px; font-size:1em; text-decoration:none; font-weight:bold; display:inline-block; }
        .download-btns .btn-pdf { background:#e53935; color:#fff; }
        .download-btns .btn-pdf:hover { background:#b71c1c; }
        .download-btns .btn-excel { background:#43a047; color:#fff; }
        .download-btns .btn-excel:hover { background:#2e7031; }
        h2 { color:#357ae8; }
        @media (max-width: 900px) { .main-content { margin-left:0; padding:18px 2vw; } }
    </style>
</head>
<body>
    <div class="main-content">
        <h2><i class="fa fa-list-alt"></i> Kelola Data Survei</h2>
        <div class="survei-table">
            <table>
                <tr>
                    <th>No</th><th>Tanggal</th><th>Jawaban</th><th>Nilai</th><th>Grade</th>
                </tr>
                <?php $no=1; foreach($survei as $row): ?>
                <tr>
                    <td><?=$no++?></td>
                    <td><?=htmlspecialchars($row['created_at'])?></td>
                    <td><?=htmlspecialchars($row['answers'])?></td>
                    <td><?=isset($row['nilai']) ? number_format($row['nilai'],2) : '-'?></td>
                    <td><?=isset($row['grade']) ? htmlspecialchars($row['grade']) : '-'?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <div class="download-btns">
            <a href="../../controllers/operator/download_survey_data.php?action=export_pdf" class="btn-pdf"><i class="fa fa-file-pdf"></i> Download PDF</a>
            <a href="../../controllers/operator/download_survey_data.php?action=export_excel" class="btn-excel"><i class="fa fa-file-excel"></i> Download Excel</a>
        </div>
    </div>
</body>
</html> 