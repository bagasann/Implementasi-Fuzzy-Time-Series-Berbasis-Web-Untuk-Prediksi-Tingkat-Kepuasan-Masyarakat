<?php
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Institution.php';
require_once __DIR__ . '/../../config/db.php';
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');
$bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : null;
$res = $conn->query("SELECT * FROM institutions ORDER BY name");
$instansis = [];
while($row = $res->fetch_assoc()) $instansis[$row['id']] = $row['name'];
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
// Ambil rata-rata per unsur dari survey_results (bukan dari kolom surveys.nilai)
$where_unsur = "WHERE YEAR(surveys.created_at) = '".$conn->real_escape_string($tahun)."'";
if ($bulan) $where_unsur .= " AND MONTH(surveys.created_at) = ".intval($bulan);
$avg_unsur = [];
$jml_unsur = [];
for($i=1;$i<=9;$i++) {
    $q = $conn->query("SELECT AVG(answer) as avg, COUNT(*) as jml FROM surveys JOIN survey_results ON surveys.id=survey_results.survey_id $where_unsur AND survey_results.question_id=$i");
    $row = $q->fetch_assoc();
    $avg_unsur[$i] = $row['avg'] ? round($row['avg'],2) : 0;
    $jml_unsur[$i] = $row['jml'];
}
// Ambil rata-rata nilai survei dari kolom surveys.nilai
$where_summary = "WHERE YEAR(created_at) = '".$conn->real_escape_string($tahun)."'";
if ($bulan) $where_summary .= " AND MONTH(created_at) = ".intval($bulan);
$avg_overall = 0;
$grade_overall = '-';
$q = $conn->query("SELECT AVG(nilai) as avg_nilai FROM surveys $where_summary");
if($row = $q->fetch_assoc()) {
    $avg_overall = $row['avg_nilai'] ? round($row['avg_nilai'],2) : 0;
}
// Ambil grade keseluruhan (mayoritas grade)
$qg = $conn->query("SELECT grade, COUNT(*) as jml FROM surveys $where_summary GROUP BY grade ORDER BY jml DESC LIMIT 1");
if($rowg = $qg->fetch_assoc()) {
    $grade_overall = $rowg['grade'] ? $rowg['grade'] : '-';
}
// Fuzzy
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
// Hitung total survei sesuai filter tahun/bulan
$total_survei = 0;
$q_total = $conn->query("SELECT COUNT(*) as jml FROM surveys $where_summary");
if($row = $q_total->fetch_assoc()) $total_survei = $row['jml'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Hasil IKM - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
    .ikm-table-wrap {
        max-width: 95%;
        margin-left: 0;
        margin-right: auto;
    }
    .ikm-table { width: 100%; background: #fff; border-radius: 10px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); border-collapse: separate; border-spacing: 0; overflow: hidden; }
    .ikm-table th { background: #357ae8; color: #fff; font-weight: bold; text-align: left; padding: 12px 10px; }
    .ikm-table td { padding: 10px 8px; border-bottom: 1px solid #f0f0f0; }
    .ikm-table tr:last-child td { border-bottom: none; }
    .ikm-table td, .ikm-table th { text-align: left; }
    .ikm-table td.center, .ikm-table th.center { text-align: center; }
    .ikm-table th.grade { background: #ffc107; color: #222; }
    .ikm-table th.avg { background: #28a745; color: #fff; }
    .ikm-table th.unsur { background: #4f8cff; color: #fff; }
    .ikm-table th.no { background: #1E90FF; color: #fff; }
    .ikm-table tr:nth-child(even) { background: #f8fbff; }
    .ikm-form { margin-bottom: 24px; }
    .ikm-form button { background: #357ae8; color: #fff; border: none; padding: 7px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; }
    .ikm-form button:hover { background: #1E90FF; }
    .avg-summary { 
        background: #fff; 
        border-radius: 10px; 
        box-shadow: 0 2px 12px rgba(0,0,0,0.06); 
        padding: 20px; 
        margin-top: 20px; 
        max-width: 95%; 
        margin-left: 0; 
        margin-right: auto; 
    }
    .avg-summary h3 { 
        margin-top: 0; 
        margin-bottom: 15px; 
        color: #357ae8; 
        font-size: 1.2em; 
    }
    .avg-summary-grid { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
        gap: 15px; 
        margin-bottom: 15px; 
    }
    .avg-summary-item { 
        background: #f8fbff; 
        padding: 15px; 
        border-radius: 8px; 
        text-align: center; 
        border-left: 4px solid #4f8cff; 
    }
    .avg-summary-label { 
        font-size: 0.9em; 
        color: #666; 
        margin-bottom: 5px; 
    }
    .avg-summary-value { 
        font-size: 1.5em; 
        font-weight: bold; 
        color: #357ae8; 
    }
    .avg-summary-grade { 
        font-size: 2em; 
        font-weight: bold; 
        color: #ffc107; 
    }
    .avg-summary-period { 
        font-size: 0.9em; 
        color: #888; 
        text-align: center; 
        margin-top: 10px; 
    }
    </style>
</head>
<body>
    <div class="admin-main">
        <div class="content-container">
            <h2>Hasil IKM</h2>
            
            <div class="filter-container">
                <form class="ikm-form" method="get" action="">
                    <input type="hidden" name="page" value="dashboard">
                    <input type="hidden" name="sub" value="ikm">
                    <label>Pilih Tahun: <input type="number" name="tahun" value="<?=$tahun?>" min="2020" max="<?=date('Y')?>"></label>
                    <label style="margin-left:20px;">Pilih Bulan: 
                        <select name="bulan">
                            <option value="">Semua</option>
                            <?php for($b=1;$b<=12;$b++) echo '<option value="'.$b.'"'.($bulan==$b?' selected':'').'>'.date('F',mktime(0,0,0,$b,1)).'</option>'; ?>
                        </select>
                    </label>
                    <button type="submit">Tampilkan</button>
                </form>
            </div>

            <div class="table-container">
                <?php
                // Debug info filter (bisa dihapus nanti)
                // echo '<pre>Filter: Tahun=' . $tahun . ', Bulan=' . ($bulan ? $bulan : 'Semua') . "\n" . print_r($avg_unsur,1) . '</pre>';
                $all_zero = true;
                foreach($avg_unsur as $v) { if($v > 0) { $all_zero = false; break; } }
                ?>
                <table class="ikm-table" style="width:100%">
                    <tr>
                        <th class="no">No</th>
                        <th class="unsur">Unsur IKM</th>
                        <th class="avg center">Nilai Rata-rata</th>
                        <th class="grade center">Grade (Fuzzy)</th>
                    </tr>
                    <?php if($all_zero): ?>
                    <tr>
                        <td colspan="4" class="center" style="color:#888;font-style:italic;">Tidak ada data untuk filter ini.</td>
                    </tr>
                    <?php else: ?>
                    <?php for($i=0;$i<count($unsur);$i++): ?>
                    <tr>
                        <td><?=$i+1?></td>
                        <td><?=htmlspecialchars($unsur[$i])?></td>
                        <td class="center"><?=$avg_unsur[$i+1]?></td>
                        <td class="center"><b><?=fuzzy_grade($avg_unsur[$i+1])?></b></td>
                    </tr>
                    <?php endfor; ?>
                    <?php endif; ?>
                </table>
            </div>

            <div style="margin-top:18px;font-weight:bold;font-size:1.08em;color:#357ae8;">
                Total Data Survei: <?=$total_survei?>
            </div>

            <!-- Rata-rata Keseluruhan -->
            <div class="table-container" style="margin-top:30px;padding:20px; width: 1530px;">
                <h3 style="margin-top:0;color:#357ae8;">📊 Rata-rata Keseluruhan</h3>
                <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:15px;">
                    <div style="background:#f8fbff;padding:15px;border-radius:8px;text-align:center;">
                        <div style="color:#666;margin-bottom:5px;">Nilai Rata-rata</div>
                        <div style="font-size:1.5em;font-weight:bold;color:#357ae8;"><?=$avg_overall?></div>
                    </div>
                    <div style="background:#f8fbff;padding:15px;border-radius:8px;text-align:center;">
                        <div style="color:#666;margin-bottom:5px;">Grade (Fuzzy)</div>
                        <div style="font-size:2em;font-weight:bold;color:#ffc107;"><?=$grade_overall?></div>
                    </div>
                    <div style="background:#f8fbff;padding:15px;border-radius:8px;text-align:center;">
                        <div style="color:#666;margin-bottom:5px;">Total Survei</div>
                        <div style="font-size:1.5em;font-weight:bold;color:#357ae8;"><?=$total_survei?></div>
                    </div>
                </div>
                <div style="color:#888;text-align:center;margin-top:10px;">
                    Periode: <?=$bulan ? date('F Y', mktime(0,0,0,$bulan,1,$tahun)) : 'Tahun '.$tahun?>
                </div>
            </div>
        </div>
    </div>
</body>
</html> 