<?php
// views/operator/dashboard.php

if (session_status() == PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'operator' || !isset($_SESSION['user']['institution_id'])) {
    header('Location: ../../index.php?page=login');
    exit;
}

require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Survey.php';
// Queue dihapus, tidak perlu require
require_once __DIR__ . '/../../models/Institution.php';

$instansi_id = $_SESSION['user']['institution_id'];
$instansi_nama = Institution::getNameById($instansi_id);

$stat = Survey::getOperatorStats($instansi_id);
// Queue sudah dihapus, variabel antrian dan jumlah_antrian tidak digunakan lagi

$active_menu = 'dashboard';
// Sidebar is now included as a layout component
// include __DIR__ . '/sidebar.php'; // This line will be moved to a layout file
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Petugas - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="../../assets/css/operator_styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php include __DIR__ . '/sidebar.php'; // Include sidebar here ?>
    <div class="main-content">
    <h2 style="color:#357ae8; text-align:center; margin-top:32px; margin-bottom:24px;">Ringkasan Data <?= htmlspecialchars($instansi_nama ?? '') ?></h2>
        <div style="display:flex; justify-content:center; align-items:stretch; gap:36px; margin-top:32px; margin-bottom:0; flex-wrap:wrap;">
            <div style="background:#fff; border-radius:18px; box-shadow:0 4px 24px rgba(53,122,232,0.09); padding:36px 38px 32px 38px; min-width:260px; max-width:340px; min-height:180px; display:flex; flex-direction:column; align-items:center; justify-content:center; width:100%;">
                <i class="fa fa-list-alt" style="font-size:2.1em; color:#357ae8; margin-bottom:10px;"></i>
                <b style="font-size:1.13em; color:#234; margin-bottom:8px;">Total Survei</b>
                <span style="font-size:2.3em; color:#357ae8; font-weight:800; letter-spacing:1px;"> <?= htmlspecialchars($stat['total_survei'] ?? '0') ?> </span>
            </div>
            <?php
            // Prediksi IKM instansi bulan depan (hanya 1 card instansi user, tanpa breakdown unsur)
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
            $filter_bulan = 3;
            $current_month = date('n');
            $current_year = date('Y');
            $next_month = $current_month + 1;
            $next_year = $current_year;
            if ($next_month > 12) { $next_month = 1; $next_year = $current_year + 1; }
            $history = [];
            for ($i = $filter_bulan; $i >= 1; $i--) {
                $m = $next_month - $i;
                $y = $next_year;
                if ($m <= 0) { $m += 12; $y -= 1; }
                $q = $conn->prepare("SELECT AVG(nilai) as avg_nilai FROM surveys WHERE institution_id = ? AND YEAR(created_at) = ? AND MONTH(created_at) = ?");
                $q->bind_param('iii', $instansi_id, $y, $m);
                $q->execute();
                $res = $q->get_result();
                $row = $res->fetch_assoc();
                $history[] = $row['avg_nilai'] ? (float)$row['avg_nilai'] : 0;
                $q->close();
            }
            $pred = chen_predict($history);
            $grade = $pred !== null ? fuzzy_grade($pred) : '-';
            $badgeColor = '#888';
            if ($grade === 'A') $badgeColor = '#2e7d32';
            elseif ($grade === 'B') $badgeColor = '#f9a825';
            elseif ($grade === 'C') $badgeColor = '#c62828';
            ?>
            <div style="background:#fff; border-radius:18px; box-shadow:0 4px 24px rgba(53,122,232,0.09); padding:36px 38px 32px 38px; min-width:260px; max-width:340px; min-height:180px; display:flex; flex-direction:column; align-items:center; justify-content:center; width:100%;">
                <div style="font-weight:600; color:#234; margin-bottom:10px; font-size:1.08em; line-height:1.2; text-align:center; letter-spacing:0.2px;">Prediksi IKM Instansi Anda</div>
                <div style='font-size:0.98em; color:#357ae8; margin-bottom:12px; text-align:center;'>Bulan <b><?= date('F Y', mktime(0,0,0,$next_month,1,$next_year)) ?></b></div>
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                    <span style="display:inline-block; font-size:1.15em; font-weight:700; background:<?= $badgeColor ?>; color:#fff; border-radius:8px; padding:2px 16px; min-width:36px; text-align:center; letter-spacing:1px;">
                        <?= htmlspecialchars($grade) ?>
                    </span>
                </div>
                <div style="font-size:2.3em; color:#222; font-weight:800; margin-bottom:2px; letter-spacing:0.5px; line-height:1;"> <?= $pred !== null ? htmlspecialchars($pred) : '-' ?> </div>
                <div style="font-size:0.98em; color:#357ae8; font-weight:500; margin-bottom:6px;">Nilai Prediksi IKM</div>
                <div style="font-size:0.95em; color:#888; margin-top:2px; text-align:center;">Berdasarkan tren <b>3 bulan terakhir</b></div>
            </div>
            <?php
            // Data tren IKM 12 bulan terakhir
            $ikm_labels = [];
            $ikm_data = [];
            $bulan_ini = date('n');
            $tahun_ini = date('Y');
            for ($i = 11; $i >= 0; $i--) {
                $m = $bulan_ini - $i;
                $y = $tahun_ini;
                if ($m <= 0) { $m += 12; $y -= 1; }
                $ikm_labels[] = date('M y', mktime(0,0,0,$m,1,$y));
                $q = $conn->prepare("SELECT AVG(nilai) as avg_nilai FROM surveys WHERE institution_id = ? AND YEAR(created_at) = ? AND MONTH(created_at) = ?");
                $q->bind_param('iii', $instansi_id, $y, $m);
                $q->execute();
                $res = $q->get_result();
                $row = $res->fetch_assoc();
                $ikm_data[] = $row['avg_nilai'] ? round((float)$row['avg_nilai'],2) : null;
                $q->close();
            }
            ?>
        </div>

        <!-- Grafik tren IKM full-width di bawah cards -->
        <div style="margin:48px auto 0 auto; background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(53,122,232,0.07); padding:32px 32px 24px 32px; max-width:900px; min-width:320px;">
            <div style="font-weight:600; color:#357ae8; font-size:1.08em; margin-bottom:18px; text-align:center; letter-spacing:0.2px;">Tren IKM Instansi Anda <span style='font-weight:400;'>(12 Bulan Terakhir)</span></div>
            <canvas id="ikmTrendChart" height="90"></canvas>
        </div>

        <div style="margin:48px auto 0 auto; text-align:center; color:#357ae8; font-size:1.15em; font-weight:500; max-width:600px;">
            Anda login sebagai petugas di instansi <b><?= htmlspecialchars($instansi_nama ?? '') ?></b>.
        </div>
    </div>
</body>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Data tren IKM dari PHP
const ikmLabels = <?= json_encode($ikm_labels) ?>;
const ikmData = <?= json_encode($ikm_data) ?>;
const ctx = document.getElementById('ikmTrendChart').getContext('2d');
const ikmChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: ikmLabels,
        datasets: [{
            label: 'Nilai IKM',
            data: ikmData,
            borderColor: '#357ae8',
            backgroundColor: 'rgba(53,122,232,0.10)',
            fill: true,
            tension: 0.25,
            pointRadius: 4,
            pointBackgroundColor: '#357ae8',
            pointBorderColor: '#fff',
            pointHoverRadius: 6,
            spanGaps: true
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: { enabled: true }
        },
        scales: {
            y: {
                beginAtZero: true,
                min: 0,
                max: 4,
                ticks: { stepSize: 1 }
            }
        }
    }
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.btn-selesai').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var href = btn.getAttribute('href');
            Swal.fire({
                title: 'Tandai antrian ini selesai?',
                text: 'Antrian akan ditandai selesai.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Selesai',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            });
        });
    });
});
</script>
</html>