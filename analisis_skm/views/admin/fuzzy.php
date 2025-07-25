<?php
require_once __DIR__ . '/../../config/db.php';
function chen_predict($data, $buffer = 0.2) {
    if (count($data) < 3) return null; // butuh minimal 3 data
    $n = count($data);
    $Dmin = min($data);
    $Dmax = max($data);
    $D1 = $D2 = $buffer;
    $Umin = $Dmin - $D1;
    $Umax = $Dmax + $D2;
    $K = ceil(1 + 3.3 * log10($n));
    $R = $Umax - $Umin;
    $I = $R / $K;
    $intervals = [];
    $midpoints = [];
    for ($i = 0; $i < $K; $i++) {
        $a = $Umin + $i * $I;
        $b = $a + $I;
        $intervals[] = [$a, $b];
        $midpoints[] = ($a + $b) / 2;
    }
    // Fuzzifikasi
    $fuzzy = [];
    foreach ($data as $v) {
        foreach ($intervals as $idx => $intv) {
            if ($v >= $intv[0] && $v < $intv[1] || ($idx == $K-1 && $v == $intv[1])) {
                $fuzzy[] = $idx;
                break;
            }
        }
    }
    // FLR & FLRG
    $FLR = [];
    $FLRG = [];
    for ($t = 0; $t < $n-1; $t++) {
        $FLR[] = [$fuzzy[$t], $fuzzy[$t+1]];
        $FLRG[$fuzzy[$t]][] = $fuzzy[$t+1];
    }
    // Prediksi bulan berikutnya
    $last_state = $fuzzy[$n-1];
    $group = isset($FLRG[$last_state]) ? $FLRG[$last_state] : [];
    if (count($group) == 0) {
        $pred = $midpoints[$last_state];
    } elseif (count($group) == 1) {
        $pred = $midpoints[$group[0]];
    } else {
        $sum = 0;
        foreach ($group as $g) $sum += $midpoints[$g];
        $pred = $sum / count($group);
    }
    return round($pred, 2);
}
function fuzzy_grade($nilai) {
    $rendah = ($nilai <= 2.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? (2.10-$nilai)/0.10 : 0);
    $sedang = ($nilai >= 2.10 && $nilai <= 3.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? ($nilai-2.00)/0.10 : (($nilai > 3.00 && $nilai < 3.10) ? (3.10-$nilai)/0.10 : 0));
    $tinggi = ($nilai >= 3.10) ? 1 : (($nilai > 3.00 && $nilai < 3.10) ? ($nilai-3.00)/0.10 : 0);
    $max = max($rendah, $sedang, $tinggi);
    if ($max == $tinggi) return 'A';
    if ($max == $sedang) return 'B';
    return 'C';
}
// Ambil data historis nilai survei per bulan
global $conn;
$rows = $conn->query("SELECT YEAR(created_at) as tahun, MONTH(created_at) as bulan, AVG(nilai) as avg_nilai FROM surveys GROUP BY tahun, bulan ORDER BY tahun, bulan");
$history = [];
$labels = [];
while($row = $rows->fetch_assoc()) {
    $history[] = floatval($row['avg_nilai']);
    $labels[] = $row['tahun'].'-'.str_pad($row['bulan'],2,'0',STR_PAD_LEFT);
}
$prediksi = chen_predict($history);
$pred_grade = $prediksi !== null ? fuzzy_grade($prediksi) : '-';
// Info bulan berikutnya
date_default_timezone_set('Asia/Jakarta');
$next_bulan = '-';
if (count($labels) > 0) {
    $last = explode('-', $labels[count($labels)-1]);
    $y = intval($last[0]);
    $m = intval($last[1]);
    $m++;
    if ($m > 12) { $m = 1; $y++; }
    $next_bulan = date('F', mktime(0,0,0,$m,1)).' '.$y;
}
// Data historis 3 bulan terakhir
function get_last_n($arr, $n) { return array_slice($arr, -$n); }
$last3 = get_last_n($history, 3);
$last3labels = get_last_n($labels, 3);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Prediksi IKM (Fuzzy) - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .content-wrapper {
            max-width: 95%;
            margin-left: 0;
            margin-right: auto;
        }
        .prediksi-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 16px rgba(53,122,232,0.09);
            width: 100%;
            padding: 32px 28px 28px 28px;
            text-align: center;
            border: 2px solid #357ae8;
            margin-bottom: 24px;
        }
        .prediksi-title {
            color: #357ae8;
            font-size: 1.3em;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .prediksi-nilai {
            font-size: 2.6em;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 8px;
        }
        .prediksi-grade {
            font-size: 2.2em;
            font-weight: bold;
            color: #ffc107;
            margin-bottom: 12px;
        }
        .prediksi-bulan {
            font-size: 1.1em;
            color: #357ae8;
            margin-bottom: 8px;
        }
        .prediksi-explain {
            color: #444;
            font-size: 1.08em;
            margin-bottom: 0;
        }
        .history-table {
            margin: 30px auto 0 auto;
            background: #f8fbff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(53,122,232,0.04);
            width: 100%;
            max-width: 420px;
            padding: 18px 18px 10px 18px;
        }
        .history-table table {
            width: 100%;
            border-collapse: collapse;
        }
        .history-table th, .history-table td {
            padding: 8px 6px;
            text-align: center;
        }
        .history-table th {
            background: #357ae8;
            color: #fff;
            font-weight: bold;
        }
        .history-table tr:nth-child(even) td {
            background: #eaf2fb;
        }
    </style>
</head>
<body>
    <div class="admin-main">
        <div class="content-container">
            <h2 style="color:#357ae8;margin-bottom:18px;">Prediksi IKM Bulan Berikutnya</h2>
            
            <div class="table-container" style="padding:30px;text-align:center;">
                <div class="prediksi-title">Prediksi IKM untuk Bulan <?=$next_bulan?></div>
                <div class="prediksi-nilai"><?=$prediksi!==null?$prediksi:'-';?></div>
                <div class="prediksi-grade">Grade: <?=$pred_grade?></div>
                <div style="margin:20px 0;color:#357ae8;">Berdasarkan data 3 bulan terakhir:</div>
                
                <div style="max-width:420px;margin:0 auto;">
                    <table style="width:100%;border-collapse:collapse;background:#f8fbff;border-radius:10px;">
                        <tr>
                            <th style="background:#357ae8;color:#fff;padding:12px; border-right:1px solidrgb(214, 232, 53);">Bulan</th>
                            <th style="background:#357ae8;color:#fff;padding:12px;">Nilai Rata-rata</th>
                        </tr>
                        <?php foreach($last3 as $i=>$v): ?>
                        <tr>
                            <td style="padding:10px;text-align:center; border-bottom:1px solid #357ae8;"><?=$last3labels[$i]?></td>
                            <td style="padding:10px;text-align:center; border-bottom:1px solid #357ae8;"><?=$v?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

                <div style="margin-top:30px;color:#444;line-height:1.6;">
                    Prediksi IKM untuk <b><?=$next_bulan?></b> dihitung menggunakan metode Fuzzy Time Series Chen berdasarkan tren 3 bulan terakhir.<br>
                    Grade prediksi ditentukan dengan aturan fuzzy: <b>A</b> (Tinggi), <b>B</b> (Sedang), <b>C</b> (Rendah).<br>
                    Nilai prediksi dapat digunakan sebagai acuan perbaikan layanan bulan depan.
                </div>
            </div>
        </div>
    </div>
</body>
</html> 