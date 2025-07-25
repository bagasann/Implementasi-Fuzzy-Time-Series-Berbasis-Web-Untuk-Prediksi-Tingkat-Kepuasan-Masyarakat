<?php
if (session_status() == PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Institution.php';
require_once __DIR__ . '/../../config/db.php';

$user_id = $_SESSION['user']['id'];
$institution_id = $_SESSION['user']['institution_id'];
$active_menu = 'survey_data';

// Ambil data instansi petugas
$institution_name = Institution::getNameById($institution_id);
include __DIR__ . '/sidebar.php';

$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : null;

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
$resu = $conn->query("SELECT * FROM indicators ORDER BY id");
while($row = $resu->fetch_assoc()) $unsur[] = $row['name'];
if(count($unsur)==0) $unsur = $unsur_default;

// Ambil rata-rata per unsur untuk instansi petugas
$where = "WHERE YEAR(surveys.created_at) = '".$conn->real_escape_string($tahun)."' AND surveys.institution_id = ".intval($institution_id);
if ($bulan) $where .= " AND MONTH(surveys.created_at) = ".intval($bulan);

$avg_unsur = [];
$jml_unsur = [];
for($i=1;$i<=9;$i++) {
    $q = $conn->query("SELECT AVG(survey_results.answer) as avg, COUNT(*) as jml FROM surveys JOIN survey_results ON surveys.id=survey_results.survey_id $where AND survey_results.question_id=$i");
    $row = $q->fetch_assoc();
    $avg_unsur[$i] = $row['avg'] ? round($row['avg'],2) : 0;
    $jml_unsur[$i] = $row['jml'];
}

// Ambil rata-rata nilai survei dari kolom surveys.nilai
$avg_overall = 0;
$grade_overall = '-';
$q = $conn->query("SELECT AVG(nilai) as avg_nilai FROM surveys $where");
if($row = $q->fetch_assoc()) {
    $avg_overall = $row['avg_nilai'] ? round($row['avg_nilai'],2) : 0;
}
// Ambil grade keseluruhan (mayoritas grade)
$qg = $conn->query("SELECT grade, COUNT(*) as jml FROM surveys $where GROUP BY grade ORDER BY jml DESC LIMIT 1");
if($rowg = $qg->fetch_assoc()) {
    $grade_overall = $rowg['grade'] ? $rowg['grade'] : '-';
}

// Hitung total survei sesuai filter tahun/bulan untuk instansi petugas
$total_survei = 0;
$q_total = $conn->query("SELECT COUNT(*) as jml FROM surveys $where");
if($row = $q_total->fetch_assoc()) $total_survei = $row['jml'];

// Ambil data survei detail untuk instansi petugas
$surveys_query = "SELECT surveys.*, 
                  GROUP_CONCAT(CONCAT(survey_results.question_id, ':', survey_results.answer) ORDER BY survey_results.question_id SEPARATOR '|') as answers
                  FROM surveys 
                  LEFT JOIN survey_results ON surveys.id = survey_results.survey_id 
                  WHERE surveys.institution_id = ? 
                  AND YEAR(surveys.created_at) = ?";
$params = [$institution_id, $tahun];
$types = "ii";

if ($bulan) {
    $surveys_query .= " AND MONTH(surveys.created_at) = ?";
    $params[] = $bulan;
    $types .= "i";
}

$surveys_query .= " GROUP BY surveys.id ORDER BY surveys.created_at DESC";

$surveys_stmt = $conn->prepare($surveys_query);
$surveys_stmt->bind_param($types, ...$params);
$surveys_stmt->execute();
$surveys_result = $surveys_stmt->get_result();

// Fuzzy Mamdani
function fuzzy_grade($nilai) {
    // Fuzzifikasi: Rendah (1.00–2.00), Sedang (2.10–3.00), Tinggi (3.10–4.00)
    $rendah = ($nilai <= 2.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? (2.10-$nilai)/0.10 : 0);
    $sedang = ($nilai >= 2.10 && $nilai <= 3.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? ($nilai-2.00)/0.10 : (($nilai > 3.00 && $nilai < 3.10) ? (3.10-$nilai)/0.10 : 0));
    $tinggi = ($nilai >= 3.10) ? 1 : (($nilai > 3.00 && $nilai < 3.10) ? ($nilai-3.00)/0.10 : 0);
    $max = max($rendah, $sedang, $tinggi);
    if ($max == $tinggi) return 'A';
    if ($max == $sedang) return 'B';
    return 'C';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kelola Data Survei - Operator Dashboard</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fa; margin:0; }
        .main-content { margin-left:220px; padding:36px 36px 36px 36px; }
        .page-header {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            margin-bottom: 20px;
        }
        .page-header h1 {
            margin: 0 0 10px 0;
            color: #357ae8;
            font-size: 1.8em;
        }
        .page-header p {
            margin: 0;
            color: #666;
        }
        .filter-form {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            margin-bottom: 20px;
        }
        .filter-form label {
            margin-right: 15px;
            font-weight: 500;
        }
        .filter-form input, .filter-form select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-right: 15px;
        }
        .filter-form button {
            background: #357ae8;
            color: #fff;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
        }
        #btn-excel {
            background: #28a745;
        }
        #btn-pdf {
            background: #dc3545;
        }
        .filter-form button:hover {
            background: #2563c7;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        .stat-card {
            background: #fff;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            text-align: center;
        }
        .stat-card h3 {
            margin: 0 0 10px 0;
            color: #357ae8;
            font-size: 1.1em;
        }
        .stat-card .value {
            font-size: 2em;
            font-weight: bold;
            color: #357ae8;
        }
        .stat-card .grade {
            font-size: 2.5em;
            font-weight: bold;
            color: #ffc107;
        }
        .ikm-table {
            width: 100%;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
            margin-bottom: 20px;
        }
        .ikm-table th {
            background: #357ae8;
            color: #fff;
            font-weight: bold;
            text-align: left;
            padding: 12px 15px;
        }
        .ikm-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        .ikm-table tr:last-child td {
            border-bottom: none;
        }
        .ikm-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .ikm-table .center {
            text-align: center;
        }
        .surveys-table {
            width: 100%;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            border-collapse: separate;
            border-spacing: 0;
            overflow: hidden;
        }
        .surveys-table th {
            background: #2c3e50;
            color: #fff;
            font-weight: bold;
            text-align: left;
            padding: 12px 15px;
        }
        .surveys-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        .surveys-table tr:last-child td {
            border-bottom: none;
        }
        .surveys-table tr:nth-child(even) {
            background: #f8f9fa;
        }
        .answers-cell {
            max-width: 300px;
            font-size: 0.9em;
        }
        .answer-item {
            display: inline-block;
            background: #e8f4fd;
            padding: 2px 6px;
            margin: 1px;
            border-radius: 3px;
            font-size: 0.8em;
        }
        @media (max-width: 900px) { 
            .main-content { margin-left:0; padding:18px 2vw; } 
            .stats-grid { grid-template-columns: 1fr; gap:18px; } 
        }
    </style>
</head>
<body>
    <div class="main-content">
            <div class="page-header">
                <h1><i class="fas fa-chart-bar"></i> Kelola Data Survei</h1>
                <p>Data survei untuk instansi: <strong><?= htmlspecialchars($institution_name) ?></strong></p>
            </div>

            <!-- Filter Form -->
            <div class="filter-form">
                <form method="get" action="">
                    <label>Tahun: 
                        <input type="number" name="tahun" value="<?= $tahun ?>" min="2020" max="<?= date('Y') ?>">
                    </label>
                    <label>Bulan: 
                        <select name="bulan">
                            <option value="">Semua</option>
                            <?php for($b=1; $b<=12; $b++): ?>
                                <option value="<?= $b ?>" <?= $bulan == $b ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0,0,0,$b,1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <button type="submit"><i class="fas fa-filter"></i> Filter Data Survei</button>
                </form>
            </div>

            <!-- Download Filter Form -->
            <div class="filter-form" style="margin-top: 18px;">
                <form method="get" action="../../controllers/DownloadController.php" target="_blank">
                    <span style="font-weight:500;margin-right:16px;">Download Data Survei:</span>
                    <label>Tahun: 
                        <input type="number" name="tahun" value="<?= isset($_GET['tahun_download']) ? htmlspecialchars($_GET['tahun_download']) : date('Y') ?>" min="2020" max="<?= date('Y') ?>">
                    </label>
                    <label>Bulan: 
                        <select name="bulan">
                            <option value="">Semua</option>
                            <?php for($b=1; $b<=12; $b++): ?>
                                <option value="<?= $b ?>"> <?= date('F', mktime(0,0,0,$b,1)) ?> </option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <button type="submit" name="action" value="export_excel" class="btn-excel"id='btn-excel'><i class="fa fa-file-excel"></i> Download Excel</button>
                    <button type="submit" name="action" value="export_pdf" class="btn-pdf"id='btn-pdf'><i class="fa fa-file-pdf"></i> Download PDF</button>
                </form>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Survei</h3>
                    <div class="value"><?= $total_survei ?></div>
                </div>
                <div class="stat-card">
                    <h3>Rata-rata Nilai</h3>
                    <div class="value"><?= $avg_overall ?></div>
                </div>
                <div class="stat-card">
                    <h3>Grade (Fuzzy)</h3>
                    <div class="grade"><?= $grade_overall ?></div>
                </div>
                <div class="stat-card">
                    <h3>Periode</h3>
                    <div class="value"><?= $bulan ? date('F Y', mktime(0,0,0,$bulan,1,$tahun)) : 'Tahun '.$tahun ?></div>
                </div>
            </div>

            <!-- IKM Table -->
            <h2><i class="fas fa-table"></i> Hasil IKM per Unsur</h2>
            <table class="ikm-table">
                <tr>
                    <th>No</th>
                    <th>Unsur IKM</th>
                    <th class="center">Nilai Rata-rata</th>
                    <th class="center">Grade (Fuzzy)</th>
                </tr>
                <?php for($i=0; $i<count($unsur); $i++): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($unsur[$i]) ?></td>
                    <td class="center"><?=$avg_unsur[$i+1]?></td>
                    <td class="center"><strong><?= fuzzy_grade($avg_unsur[$i+1]) ?></strong></td>
                </tr>
                <?php endfor; ?>
            </table>
        </div>
    </div>
</body>
</html> 