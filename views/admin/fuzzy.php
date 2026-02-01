<?php
require_once __DIR__ . '/../../config/db.php';
global $conn;

// Fuzzy prediction helpers
function chen_predict($data, $buffer = 0.2) {
    if (count($data) < 3) return null;
    $n = count($data);
    $Dmin = min($data); $Dmax = max($data);
    $D1 = $D2 = $buffer;
    $Umin = $Dmin - $D1; $Umax = $Dmax + $D2;
    $K = ceil(1 + 3.3 * log10($n));
    $R = $Umax - $Umin;
    $I = ($K > 0) ? $R / $K : 0;
    $intervals = [];
    $midpoints = [];
    if ($I <= 0) {
        $intervals[] = [$Umin, $Umax];
        $midpoints[] = ($Umin + $Umax) / 2;
        $K = 1;
    } else {
        for ($i = 0; $i < $K; $i++) {
            $a = $Umin + $i * $I;
            $b = $a + $I;
            $intervals[] = [$a, $b];
            $midpoints[] = ($a + $b) / 2;
        }
    }
    $fuzzy = [];
    foreach ($data as $v) {
        $assigned = false;
        foreach ($intervals as $idx => $intv) {
            if (($v >= $intv[0] && $v < $intv[1]) || ($idx == $K - 1 && $v == $intv[1])) {
                $fuzzy[] = $idx; $assigned = true; break;
            }
        }
        if (!$assigned) { $fuzzy[] = $K - 1; }
    }
    $FLRG = [];
    for ($t = 0; $t < $n - 1; $t++) {
        $FLRG[$fuzzy[$t]][] = $fuzzy[$t+1];
    }
    $last_state = $fuzzy[$n-1];
    $group = isset($FLRG[$last_state]) ? $FLRG[$last_state] : [];
    if (empty($group)) {
        $pred = isset($midpoints[$last_state]) ? $midpoints[$last_state] : $Dmax;
    } elseif (count($group) == 1) {
        $pred = $midpoints[$group[0]];
    } else {
        $sum = 0; foreach ($group as $g) { $sum += $midpoints[$g]; }
        $pred = $sum / count($group);
    }
    return round($pred, 2);
}
function fuzzy_grade($nilai) {
    $nilai = is_numeric($nilai) ? (float)$nilai : 0;
    $rendah = ($nilai <= 2.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? (2.10 - $nilai) / 0.10 : 0);
    $sedang = ($nilai >= 2.10 && $nilai <= 3.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? ($nilai - 2.00) / 0.10 : (($nilai > 3.00 && $nilai < 3.10) ? (3.10 - $nilai) / 0.10 : 0));
    $tinggi = ($nilai >= 3.10) ? 1 : (($nilai > 3.00 && $nilai < 3.10) ? ($nilai - 3.00) / 0.10 : 0);
    if ($rendah == 0 && $sedang == 0 && $tinggi == 0) return '-';
    $max = max($rendah, $sedang, $tinggi);
    if ($max == $tinggi && $tinggi > 0) return 'A';
    if ($max == $sedang && $sedang > 0) return 'B';
    if ($max == $rendah && $rendah > 0) return 'C';
    return '-';
}


// --- Filter jumlah bulan historis ---
$bulan_opsi = [3, 6, 12];
$filter_bulan = isset($_GET['bulan_histori']) && in_array((int)$_GET['bulan_histori'], $bulan_opsi) ? (int)$_GET['bulan_histori'] : 3;

// --- Prediksi untuk bulan berikutnya ---
date_default_timezone_set('Asia/Jakarta');
$current_month = date('n');
$current_year = date('Y');
$next_month = $current_month + 1;
$next_year = $current_year;
if ($next_month > 12) { $next_month = 1; $next_year = $current_year + 1; }
$next_bulan = date('F Y', mktime(0, 0, 0, $next_month, 1, $next_year));

// --- Ambil unsur IKM ---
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
$unsur_db = [];
if (isset($conn)) {
    $resu = $conn->query("SELECT id, name FROM indicators ORDER BY id");
    if ($resu) {
        while($row = $resu->fetch_assoc()) {
            $unsur_db[$row['id']] = $row['name'];
        }
    }
}
$unsur = count($unsur_db) > 0 ? $unsur_db : array_combine(range(1, count($unsur_default)), $unsur_default);

// --- Prediksi per unsur ---
$prediksi_unsur = [];
$prediksi_grade_unsur = [];
foreach ($unsur as $id_indikator => $nama_indikator) {
    $history_unsur = [];
    for ($i = $filter_bulan; $i >= 1; $i--) {
        $m = $next_month - $i;
        $y = $next_year;
        if ($m <= 0) { $m += 12; $y -= 1; }
        $q = $conn->prepare("SELECT AVG(sr.answer) as avg_answer FROM survey_results sr JOIN surveys s ON sr.survey_id = s.id WHERE sr.indicator_id = ? AND YEAR(s.created_at) = ? AND MONTH(s.created_at) = ?");
        $q->bind_param('iii', $id_indikator, $y, $m);
        $q->execute();
        $res = $q->get_result();
        $row = $res->fetch_assoc();
        $history_unsur[] = $row['avg_answer'] ? (float)$row['avg_answer'] : 0;
        $q->close();
    }
    $pred = chen_predict($history_unsur);
    $prediksi_unsur[$id_indikator] = $pred;
    $prediksi_grade_unsur[$id_indikator] = $pred !== null ? fuzzy_grade($pred) : '-';
}

// --- Prediksi total IKM ---
$history_total = [];
for ($i = $filter_bulan; $i >= 1; $i--) {
    $m = $next_month - $i;
    $y = $next_year;
    if ($m <= 0) { $m += 12; $y -= 1; }
    $q = $conn->prepare("SELECT AVG(nilai) as avg_nilai FROM surveys WHERE YEAR(created_at) = ? AND MONTH(created_at) = ?");
    $q->bind_param('ii', $y, $m);
    $q->execute();
    $res = $q->get_result();
    $row = $res->fetch_assoc();
    $history_total[] = $row['avg_nilai'] ? (float)$row['avg_nilai'] : 0;
    $q->close();
}
$prediksi_total = chen_predict($history_total);
$prediksi_grade_total = $prediksi_total !== null ? fuzzy_grade($prediksi_total) : '-';

// --- Tampilkan ---
?>
<div class="content-container">
</div>
    <div class="ikm-header-container" style="margin-bottom:18px; padding:18px 20px; background:#f8f9fa; border-radius:8px; border:1px solid #e0e0e0;">
        <h2 style="margin-top:0;">Prediksi Indeks Kepuasan Masyarakat (IKM) Bulan <?= htmlspecialchars($next_bulan) ?></h2>
        <form method="get" style="margin-bottom:0;">
        <input type="hidden" name="page" value="dashboard">
        <input type="hidden" name="sub" value="fuzzy">
        <span style="display:inline-block; background:#e3f2fd; color:#1976d2; font-weight:600; border-radius:6px; padding:4px 12px 4px 10px; margin-right:8px; font-size:1em; vertical-align:middle;"><i class="fa fa-history" style="margin-right:6px;"></i>Berdasarkan Data Historis</span>
        <select name="bulan_histori" id="bulan_histori" onchange="this.form.submit()" style="padding:5px 12px; border-radius:6px; border:1px solid #b0bec5; font-size:1em; background:#fff; color:#1976d2; font-weight:600;">
            <?php foreach($bulan_opsi as $opsi): ?>
                <option value="<?= $opsi ?>" <?= $filter_bulan == $opsi ? 'selected' : '' ?>><?= $opsi ?> bulan terakhir</option>
            <?php endforeach; ?>
        </select>
        <noscript><button type="submit">Terapkan</button></noscript>
    </form>
    <div class="ikm-table-container" style="margin-bottom:24px; padding:18px 20px; background:#f8f9fa; border-radius:8px; border:1px solid #e0e0e0;">
        <table class="ikm-table" style="width:100%; border-collapse:collapse;">
            <thead>
                <tr>
                    <th class="no">No</th>
                    <th class="unsur">Unsur IKM</th>
                    <th class="avg center">Prediksi Nilai</th>
                    <th class="grade center">Grade (Fuzzy)</th>
                </tr>
            </thead>
            <tbody>
                <?php $counter = 1; $all_zero = true; foreach($prediksi_unsur as $id => $v) { if($v > 0) { $all_zero = false; break; } } ?>
                <?php if($all_zero): ?>
                <tr><td colspan="4" class="center no-data-message">Tidak ada data prediksi untuk unsur IKM bulan berikutnya.</td></tr>
                <?php else: ?>
                <?php $counter = 1; foreach($unsur as $id_indikator => $nama_indikator): ?>
                <tr>
                    <td><?= $counter++ ?></td>
                    <td><?= htmlspecialchars($nama_indikator) ?></td>
                    <td class="center"><?= $prediksi_unsur[$id_indikator] !== null ? htmlspecialchars($prediksi_unsur[$id_indikator]) : '-' ?></td>
                    <td class="center"><b><?= htmlspecialchars($prediksi_grade_unsur[$id_indikator]) ?></b></td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="avg-summary">
        <h3>📊 Ringkasan Prediksi IKM</h3>
        <div class="avg-summary-grid">
            <div class="avg-summary-item">
                <div class="avg-summary-label">Prediksi Nilai Rata-rata Keseluruhan</div>
                <div class="avg-summary-value"><?= $prediksi_total !== null ? htmlspecialchars($prediksi_total) : '-' ?></div>
            </div>
            <div class="avg-summary-item">
                <div class="avg-summary-label">Prediksi Grade Keseluruhan (Fuzzy)</div>
                <div class="avg-summary-grade"><?= htmlspecialchars($prediksi_grade_total) ?></div>
            </div>
        </div>

        <div class="avg-summary-period">
            Periode Prediksi: <?= htmlspecialchars($next_bulan) ?> (berdasarkan tren <?= $filter_bulan ?> bulan terakhir)
        </div>
        <div class="avg-summary-explanation" style="margin-top:10px; font-size:0.95em; color:#555;"></div>


        <!-- Prediksi IKM per Instansi (Badge List) -->
        <div class="ikm-instansi-badge-list" style="margin-top:32px; padding:18px 20px; background:#f8f9fa; border-radius:8px; border:1px solid #e0e0e0;">
            <h3 style="margin-top:0; margin-bottom:16px; color:#357ae8;">Prediksi IKM per Instansi</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(260px,1fr)); gap:20px; align-items:stretch;">
            <?php
                require_once __DIR__ . '/../../models/Institution.php';
                require_once __DIR__ . '/../../models/Survey.php';
                $daftar_instansi = Institution::getAll();
                $tahun_prediksi = $next_year;
                $bulan_prediksi = $next_month;
                foreach ($daftar_instansi as $instansi) {
                    $history = [];
                    for ($i = $filter_bulan; $i >= 1; $i--) {
                        $m = $bulan_prediksi - $i;
                        $y = $tahun_prediksi;
                        if ($m <= 0) { $m += 12; $y -= 1; }
                        $q = $conn->prepare("SELECT AVG(nilai) as avg_nilai FROM surveys WHERE institution_id = ? AND YEAR(created_at) = ? AND MONTH(created_at) = ?");
                        $q->bind_param('iii', $instansi['id'], $y, $m);
                        $q->execute();
                        $res = $q->get_result();
                        $row = $res->fetch_assoc();
                        $history[] = $row['avg_nilai'] ? (float)$row['avg_nilai'] : 0;
                        $q->close();
                    }
                    $pred = chen_predict($history);
                    $grade = $pred !== null ? fuzzy_grade($pred) : '-';
                    // Pilih warna badge
                    $badgeColor = '#888';
                    if ($grade === 'A') $badgeColor = '#2e7d32';
                    elseif ($grade === 'B') $badgeColor = '#f9a825';
                    elseif ($grade === 'C') $badgeColor = '#c62828';
            ?>
                <div style="background:#fff; border:1px solid #e0e0e0; border-radius:8px; padding:18px 18px 14px 18px; min-width:0; box-shadow:0 2px 8px rgba(53,122,232,0.04); display:flex; flex-direction:column; align-items:flex-start; height:120px; justify-content:space-between;">
                    <div style="font-weight:600; color:#357ae8; margin-bottom:6px; font-size:1.08em; line-height:1.2;"> <?= htmlspecialchars($instansi['name']) ?> </div>
                    <span style="display:inline-block; font-size:1.1em; font-weight:bold; background:<?= $badgeColor ?>; color:#fff; border-radius:16px; padding:3px 16px; margin-bottom:4px;"> <?= htmlspecialchars($grade) ?> </span>
                    <div style="font-size:0.98em; color:#444;">Prediksi IKM: <b><?= $pred !== null ? htmlspecialchars($pred) : '-' ?></b></div>
                </div>
            <?php } ?>
            </div>
        </div>

        <!-- Saran dan Tindakan per Unsur IKM -->
        <div class="ikm-action-container" style="margin-top:28px; padding:18px 20px; background:#f8f9fa; border-radius:8px; border:1px solid #e0e0e0;">
            <h4 style="margin-top:0; margin-bottom:12px; color:#333;">Saran & Tindakan Per Unsur IKM</h4>
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr style="background:#f1f1f1;">
                        <th style="padding:6px 8px; border:1px solid #e0e0e0;">Unsur IKM</th>
                        <th style="padding:6px 8px; border:1px solid #e0e0e0;">Prediksi Grade</th>
                        <th style="padding:6px 8px; border:1px solid #e0e0e0;">Saran / Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($unsur as $id_indikator => $nama_indikator): ?>
                    <?php $grade = $prediksi_grade_unsur[$id_indikator] ?? '-'; ?>
                    <tr>
                        <td style="padding:6px 8px; border:1px solid #e0e0e0; vertical-align:top;"> <?= htmlspecialchars($nama_indikator) ?> </td>
                        <td style="padding:6px 8px; border:1px solid #e0e0e0; text-align:center; font-weight:bold;"> <?= htmlspecialchars($grade) ?> </td>
                        <td style="padding:6px 8px; border:1px solid #e0e0e0;">
                            <?php if($grade === 'A'): ?>
                                <span style="color:#2e7d32;">Sudah sangat baik. <b>Pertahankan dan terus tingkatkan kualitas layanan.</b></span>
                            <?php elseif($grade === 'B'): ?>
                                <span style="color:#f9a825;">Cukup baik, namun <b>perlu perbaikan pada aspek terkait</b>. Lakukan evaluasi dan tindak lanjut untuk peningkatan mutu layanan.</span>
                            <?php elseif($grade === 'C'): ?>
                                <span style="color:#c62828;">Perlu perhatian serius. <b>Lakukan perbaikan segera</b> pada unsur ini, identifikasi penyebab utama dan susun rencana aksi perbaikan.</span>
                            <?php else: ?>
                                <span style="color:#888;">Tidak ada data prediksi.</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
            <b>Keterangan Grade:</b><br>
            <b>A</b>: Nilai &ge; 3.10<br>
            <b>B</b>: 2.10 &le; Nilai &lt; 3.10<br>
            <b>C</b>: Nilai &le; 2.00<br>
            </div>
        </div>
    </div>
</div>