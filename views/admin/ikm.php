<?php
// views/admin/ikm.php

// --- Pastikan Session Dimulai di file utama (misal: index.php atau dashboard.php)
// session_start(); // Jangan panggil di sini jika sudah ada di file utama

// --- Bagian PHP Controller/Logika Data ---

// Pastikan koneksi database dan models tersedia
// Path ini relatif dari lokasi file ini (views/admin/) ke folder models/ dan config/
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Institution.php';

// Aktifkan display error untuk debugging. Hapus atau set 'Off' saat di production.
error_reporting(E_ALL);
ini_set('display_errors', 1);
// ini_set('log_errors', 1); // Aktifkan ini jika ingin log ke file
// ini_set('error_log', __DIR__ . '/ikm_error_log.log'); // Sesuaikan path jika perlu

// Inisialisasi variabel filter
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : null;

// Ambil daftar instansi (untuk masa depan, jika dibutuhkan filter per instansi)
$instansis = [];
if (isset($conn)) { // Pastikan $conn ada sebelum digunakan
    $res = $conn->query("SELECT id, name FROM institutions ORDER BY name");
    if ($res) {
        while($row = $res->fetch_assoc()) {
            $instansis[$row['id']] = $row['name'];
        }
    } else {
        error_log("Error fetching institutions: " . $conn->error);
    }
} else {
    error_log("Koneksi database (\$conn) tidak tersedia di ikm.php.");
}


// Default 9 unsur IKM (fallback jika database indikator kosong)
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

// Ambil unsur IKM dari database
$unsur_db = [];
if (isset($conn)) {
    $resu = $conn->query("SELECT id, name FROM indicators ORDER BY id"); // Ambil juga ID
    if ($resu) {
        while($row = $resu->fetch_assoc()) {
            $unsur_db[$row['id']] = $row['name']; // Simpan dengan ID sebagai kunci
        }
    } else {
        error_log("Error fetching indicators: " . $conn->error);
    }
}
$unsur = count($unsur_db) > 0 ? $unsur_db : array_combine(range(1, count($unsur_default)), $unsur_default); // Pastikan ID sesuai untuk default


// Kondisi WHERE untuk query berdasarkan tahun dan bulan
$where_clause = "WHERE YEAR(s.created_at) = '" . (isset($conn) ? $conn->real_escape_string($tahun) : $tahun) . "'";
if ($bulan) {
    $where_clause .= " AND MONTH(s.created_at) = " . intval($bulan);
}

// Ambil rata-rata per unsur dari survey_results
$avg_unsur = [];
$jml_unsur = []; // Jumlah responden per unsur

// Loop berdasarkan ID indikator yang ada di $unsur (baik dari DB atau default)
foreach ($unsur as $id_indikator => $nama_indikator) {
    if (isset($conn)) {
        // Query untuk mengambil rata-rata jawaban untuk setiap indikator/unsur
        $q_avg = $conn->query("SELECT AVG(sr.answer) as avg_answer, COUNT(sr.answer) as jml_answer
                                FROM survey_results sr
                                JOIN surveys s ON sr.survey_id = s.id
                                WHERE sr.indicator_id = " . intval($id_indikator) . " AND YEAR(s.created_at) = '" . $conn->real_escape_string($tahun) . "'" .
                                ($bulan ? " AND MONTH(s.created_at) = " . intval($bulan) : ""));
        
        if ($q_avg) {
            $row_avg = $q_avg->fetch_assoc();
            $avg_unsur[$id_indikator] = $row_avg['avg_answer'] ? round($row_avg['avg_answer'], 2) : 0;
            $jml_unsur[$id_indikator] = $row_avg['jml_answer'];
        } else {
            error_log("Error fetching average for indicator ID $id_indikator: " . $conn->error);
            $avg_unsur[$id_indikator] = 0;
            $jml_unsur[$id_indikator] = 0;
        }
    } else {
        $avg_unsur[$id_indikator] = 0;
        $jml_unsur[$id_indikator] = 0;
    }
}

// Ambil rata-rata nilai survei keseluruhan dan grade dari kolom surveys.nilai
$avg_overall = 0;
$grade_overall = '-';

$where_summary_overall = "WHERE YEAR(created_at) = '" . (isset($conn) ? $conn->real_escape_string($tahun) : $tahun) . "'";
if ($bulan) {
    $where_summary_overall .= " AND MONTH(created_at) = " . intval($bulan);
}

if (isset($conn)) {
    $q_overall_avg = $conn->query("SELECT AVG(nilai) as avg_nilai FROM surveys $where_summary_overall");
    if ($q_overall_avg) {
        $row_overall_avg = $q_overall_avg->fetch_assoc();
        $avg_overall = $row_overall_avg['avg_nilai'] ? round($row_overall_avg['avg_nilai'], 2) : 0;
    } else {
        error_log("Error fetching overall average: " . $conn->error);
    }

    $q_overall_grade = $conn->query("SELECT grade, COUNT(*) as jml FROM surveys $where_summary_overall GROUP BY grade ORDER BY jml DESC LIMIT 1");
    if ($q_overall_grade && $row_overall_grade = $q_overall_grade->fetch_assoc()) {
        $grade_overall = $row_overall_grade['grade'] ? $row_overall_grade['grade'] : '-';
    } else {
        error_log("Error fetching overall grade: " . $conn->error);
    }
}


// Fungsi Fuzzy Grade (tetap di sini karena merupakan logika komputasi)
function fuzzy_grade($nilai) {
    // Pastikan nilai adalah numerik
    $nilai = is_numeric($nilai) ? (float)$nilai : 0;

    // Fuzzifikasi: Rendah (1.00–2.00), Sedang (2.10–3.00), Tinggi (3.10–4.00)
    $rendah = ($nilai <= 2.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? (2.10 - $nilai) / 0.10 : 0);
    $sedang = ($nilai >= 2.10 && $nilai <= 3.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? ($nilai - 2.00) / 0.10 : (($nilai > 3.00 && $nilai < 3.10) ? (3.10 - $nilai) / 0.10 : 0));
    $tinggi = ($nilai >= 3.10) ? 1 : (($nilai > 3.00 && $nilai < 3.10) ? ($nilai - 3.00) / 0.10 : 0);
    
    // Perbaikan: Hindari masalah jika semua nilai 0 atau tidak ada data
    if ($rendah == 0 && $sedang == 0 && $tinggi == 0) {
        return '-'; // Tidak ada bobot, kembalikan grade default
    }

    $max = max($rendah, $sedang, $tinggi);

    // Defuzzifikasi
    if ($max == $tinggi && $tinggi > 0) return 'A';
    if ($max == $sedang && $sedang > 0) return 'B';
    if ($max == $rendah && $rendah > 0) return 'C';
    
    return '-'; // Fallback jika tidak ada yang cocok
}


// Hitung total survei sesuai filter tahun/bulan
$total_survei = 0;
if (isset($conn)) {
    $q_total = $conn->query("SELECT COUNT(*) as jml FROM surveys $where_summary_overall");
    if ($q_total && $row_total = $q_total->fetch_assoc()) {
        $total_survei = $row_total['jml'];
    } else {
        error_log("Error fetching total surveys: " . $conn->error);
    }
}

// Cek apakah semua nilai rata-rata unsur adalah nol untuk pesan "tidak ada data"
$all_zero_unsur = true;
foreach($avg_unsur as $v) {
    if ($v > 0) {
        $all_zero_unsur = false;
        break;
    }
}
?>

<div class="content-container">
    <h2>Indeks Kepuasan Masyarakat (IKM)</h2>
    
    <div class="filter-container">
        <form class="ikm-form" method="get" action="">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="sub" value="ikm">
            <label>Pilih Tahun: <input type="number" name="tahun" value="<?=$tahun?>" min="2020" max="<?=date('Y')?>" class="form-control"></label>
            <label>Pilih Bulan: 
                <select name="bulan" class="form-control">
                    <option value="">Semua</option>
                    <?php 
                    $months = [
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                    ];
                    foreach($months as $num => $name): ?>
                        <option value="<?=$num?>" <?=($bulan==$num?'selected':'')?>><?=$name?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-filter">Tampilkan</button>
        </form>
    </div>

    <div class="table-container">
        <table class="ikm-table">
            <thead>
                <tr>
                    <th class="no">No</th>
                    <th class="unsur">Unsur IKM</th>
                    <th class="avg center">Nilai Rata-rata</th>
                    <th class="grade center">Grade (Fuzzy)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $counter = 1;
                if($all_zero_unsur && $total_survei == 0): // Tidak ada data sama sekali
                ?>
                <tr>
                    <td colspan="4" class="center no-data-message">Tidak ada data survei untuk filter ini.</td>
                </tr>
                <?php elseif($all_zero_unsur && $total_survei > 0): // Ada survei tapi tidak ada data per unsur ?>
                <tr>
                    <td colspan="4" class="center no-data-message" style="color:#d39e00;background:#fffbe6;">Data survei ditemukan, namun belum ada data per unsur IKM.<br>Pastikan setiap survei mengisi seluruh unsur/indikator.</td>
                </tr>
                <?php else: ?>
                    <?php foreach($unsur as $id_indikator => $nama_indikator): ?>
                    <tr>
                        <td><?=$counter++?></td>
                        <td><?=htmlspecialchars($nama_indikator)?></td>
                        <td class="center"><?=$avg_unsur[$id_indikator] ?? 0?></td>
                        <td class="center"><b><?=fuzzy_grade($avg_unsur[$id_indikator] ?? 0)?></b></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="avg-summary">
        <h3>📊 Ringkasan IKM</h3>
        <div class="avg-summary-grid">
            <div class="avg-summary-item">
                <div class="avg-summary-label">Nilai Rata-rata Keseluruhan</div>
                <div class="avg-summary-value"><?=$avg_overall?></div>
            </div>
            <div class="avg-summary-item">
                <div class="avg-summary-label">Grade Keseluruhan (Fuzzy)</div>
                <div class="avg-summary-grade"><?=$grade_overall?></div>
            </div>
            <div class="avg-summary-item">
                <div class="avg-summary-label">Total Data Survei</div>
                <div class="avg-summary-value"><?=$total_survei?></div>
            </div>
        </div>
        <div class="avg-summary-period">
            Periode: <?=$bulan ? date('F Y', mktime(0,0,0,$bulan,1,$tahun)) : 'Tahun '.$tahun?>
        </div>
    </div>
</div>