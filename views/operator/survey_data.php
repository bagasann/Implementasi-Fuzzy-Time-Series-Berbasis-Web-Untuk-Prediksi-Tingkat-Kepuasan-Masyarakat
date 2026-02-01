<?php
// Pastikan session sudah dimulai
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Periksa apakah user sudah login dan role-nya adalah 'operator'
// Serta pastikan 'institution_id' ada di sesi
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'operator' || !isset($_SESSION['user']['institution_id'])) {
    // Redirect ke halaman login jika tidak memenuhi syarat
    header('Location: ../../index.php?page=login'); // Sesuaikan dengan jalur login Anda
    exit;
}

// Setelah ini, kita yakin $_SESSION['user'] ada dan isinya benar
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Institution.php';
require_once __DIR__ . '/../../config/db.php';

$user_id = $_SESSION['user']['id'];
$institution_id = $_SESSION['user']['institution_id'];
$active_menu = 'survey_data';

// Ambil data instansi petugas
$institution_name = Institution::getNameById($institution_id);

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
// Pastikan $conn adalah objek mysqli yang valid dari db.php
if (isset($conn) && $conn instanceof mysqli) {
    $resu = $conn->query("SELECT * FROM indicators ORDER BY id");
    if ($resu) {
        while ($row = $resu->fetch_assoc()) {
            $unsur[] = $row['name'];
        }
    }
}
// Jika tabel indicators kosong atau tidak terjangkau, gunakan unsur default
if (empty($unsur)) $unsur = $unsur_default;

// Ambil rata-rata per unsur untuk instansi petugas
// Pastikan $conn adalah objek mysqli yang valid
$where = "WHERE YEAR(surveys.created_at) = '" . (isset($conn) ? $conn->real_escape_string($tahun) : $tahun) . "' AND surveys.institution_id = " . intval($institution_id);
if ($bulan) $where .= " AND MONTH(surveys.created_at) = " . intval($bulan);

$avg_unsur = [];
$jml_unsur = [];
for ($i = 1; $i <= count($unsur); $i++) { // Sesuaikan loop dengan jumlah unsur yang sebenarnya
    $q = null;
    if (isset($conn) && $conn instanceof mysqli) {
        $q = $conn->query("SELECT AVG(survey_results.answer) as avg, COUNT(*) as jml FROM surveys JOIN survey_results ON surveys.id=survey_results.survey_id $where AND survey_results.indicator_id=$i");
    }
    
    $row = ['avg' => 0, 'jml' => 0]; // Default value
    if ($q && $q->num_rows > 0) {
        $row = $q->fetch_assoc();
    }
    $avg_unsur[$i] = $row['avg'] ? round($row['avg'], 2) : 0;
    $jml_unsur[$i] = $row['jml'];
}

// Ambil rata-rata nilai survei dari kolom surveys.nilai
$avg_overall = 0;
$grade_overall = '-';
$q = null;
if (isset($conn) && $conn instanceof mysqli) {
    $q = $conn->query("SELECT AVG(nilai) as avg_nilai FROM surveys $where");
}
if ($q && $row = $q->fetch_assoc()) {
    $avg_overall = $row['avg_nilai'] ? round($row['avg_nilai'], 2) : 0;
}

// Ambil grade keseluruhan (mayoritas grade)
$qg = null;
if (isset($conn) && $conn instanceof mysqli) {
    $qg = $conn->query("SELECT grade, COUNT(*) as jml FROM surveys $where GROUP BY grade ORDER BY jml DESC LIMIT 1");
}
if ($qg && $rowg = $qg->fetch_assoc()) {
    $grade_overall = $rowg['grade'] ? $rowg['grade'] : '-';
}

// Hitung total survei sesuai filter tahun/bulan untuk instansi petugas
$total_survei = 0;
$q_total = null;
if (isset($conn) && $conn instanceof mysqli) {
    $q_total = $conn->query("SELECT COUNT(*) as jml FROM surveys $where");
}
if ($q_total && $row = $q_total->fetch_assoc()) $total_survei = $row['jml'];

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
    <link rel="stylesheet" href="../../assets/css/operator_styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-chart-bar"></i> Kelola Data Survei</h1>
            <p>Data survei untuk instansi: <strong><?= htmlspecialchars($institution_name) ?></strong></p>
        </div>

        <div class="filter-group-container">
            <div class="filter-box">
                <div class="filter-label-text">Filter Data:</div>
                <form method="get" action="" class="filter-form-inline">
                    <label for="tahun-filter">Tahun:</label>
                    <input type="number" id="tahun-filter" name="tahun" value="<?= htmlspecialchars($tahun) ?>" min="2020" max="<?= date('Y') ?>">
                    
                    <label for="bulan-filter">Bulan:</label>
                    <select id="bulan-filter" name="bulan">
                        <option value="">Semua</option>
                        <?php for($b=1; $b<=12; $b++): ?>
                            <option value="<?= $b ?>" <?= $bulan == $b ? 'selected' : '' ?>>
                                <?= date('F', mktime(0,0,0,$b,1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter Data Survei</button>
                </form>
            </div>
            
            <div class="filter-box">
                <div class="filter-label-text">Download Data Survei:</div>
                <form method="get" action="../../controllers/operator/download_survey_data.php" target="_blank" class="filter-form-inline">
                    <label for="tahun-download">Tahun:</label>
                    <input type="number" id="tahun-download" name="tahun" value="<?= htmlspecialchars($tahun) ?>" min="2020" max="<?= date('Y') ?>">
                    
                    <label for="bulan-download">Bulan:</label>
                    <select id="bulan-download" name="bulan">
                        <option value="">Semua</option>
                        <?php for($b=1; $b<=12; $b++): ?>
                            <option value="<?= $b ?>" <?= ($bulan !== null && $bulan == $b) ? 'selected' : '' ?>>
                                <?= date('F', mktime(0,0,0,$b,1)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <button type="submit" name="action" value="export_excel" class="btn btn-success"><i class="fa fa-file-excel"></i> Download Excel</button>
                    <button type="submit" name="action" value="export_pdf" class="btn btn-danger"><i class="fa fa-file-pdf"></i> Download PDF</button>
                </form>
            </div>
        </div>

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
                <td class="center"><?=isset($avg_unsur[$i+1]) ? $avg_unsur[$i+1] : '0'?></td>
                <td class="center"><strong><?= fuzzy_grade(isset($avg_unsur[$i+1]) ? $avg_unsur[$i+1] : 0) ?></strong></td>
            </tr>
            <?php endfor; ?>
        </table>
    </div>
</body>
</html>