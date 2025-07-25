<?php
if (session_status() == PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../models/User.php';
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Queue.php';
require_once __DIR__ . '/../../models/Institution.php';
$instansi_id = $_SESSION['user']['institution_id'];
$instansi_nama = Institution::getNameById($instansi_id);
$stat = Survey::getOperatorStats($instansi_id);
$rekap = Survey::getRekapHarian($instansi_id);
$antrian = Queue::getAntrian($instansi_id);
$active_menu = 'dashboard';
include __DIR__ . '/sidebar.php';
$jumlah_antrian = count($antrian);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Petugas - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fa; margin:0; }
        .main-content { margin-left:220px; padding:36px 36px 36px 36px; }
        .dashboard-cards { display:flex; gap:30px; margin-bottom:32px; }
        .dashboard-cards > div { background:#fff; border-radius:10px; box-shadow:0 2px 12px rgba(0,0,0,0.06); padding:24px 36px; min-width:180px; display:flex; flex-direction:column; align-items:center; }
        .dashboard-cards i { font-size:2.2em; margin-bottom:10px; }
        .antrian-table { background:#fff; border-radius:10px; box-shadow:0 2px 12px rgba(0,0,0,0.06); margin-bottom:32px; }
        .antrian-table table { width:100%; border-collapse:collapse; }
        .antrian-table th, .antrian-table td { padding:12px 8px; text-align:center; }
        .antrian-table th { background:#357ae8; color:#fff; }
        .antrian-table tr:nth-child(even) { background:#f4f6fa; }
        .antrian-table td .btn { padding:7px 18px; border-radius:6px; font-size:1em; }
        .antrian-table td .btn-success { background:#28a745; color:#fff; border:none; }
        .antrian-table td .btn-success:hover { background:#218838; }
        .antrian-table td .fa-check { color:#28a745; }
        .antrian-table td .fa-clock { color:#ffc107; }
        @media (max-width: 900px) { .main-content { margin-left:0; padding:18px 2vw; } .dashboard-cards { flex-direction:column; gap:18px; } }
        .dashboard-cards > div { box-shadow:0 2px 12px rgba(53,122,232,0.08); border:1px solid #e3eafc; }
        .antrian-table { border:1px solid #e3eafc; }
        .antrian-table th { background:#2563c7; }
        .antrian-table td { background:#fff; }
        .antrian-table tr:nth-child(even) td { background:#f4f6fa; }
        .antrian-table td .btn-success { background:#28a745; color:#fff; border:none; box-shadow:0 2px 8px rgba(40,167,69,0.08); }
        .antrian-table td .btn-success:hover { background:#218838; }
    </style>
</head>
<body>
    <div class="main-content">
        <h2 style="color:#357ae8;">Dashboard Petugas Loket</h2>
        <div class="dashboard-cards">
            <div><i class="fa fa-list-alt"></i><b>Total Survei</b><br><span style="font-size:2em; color:#357ae8;"><?=$stat['total_survei']?></span></div>
            <div><i class="fa fa-users"></i><b>Responden Hari Ini</b><br><span style="font-size:2em; color:#28a745;"><?=$stat['responden_hari_ini']?></span></div>
            <div><i class="fa fa-ticket-alt"></i><b>Antrian Hari Ini</b><br><span style="font-size:2em; color:#ff9800;"><?=$jumlah_antrian?></span></div>
        </div>
        <div class="antrian-table">
            <h3 style="margin:0 0 12px 0; color:#285bb5;"><i class="fa fa-ticket-alt"></i> Antrian Hari Ini</h3>
            <table border="0">
                <tr>
                    <th>No Antrian</th><th>Status</th><th>Aksi</th>
            </tr>
                <?php $firstBelumSelesai = false; foreach($antrian as $row): ?>
                <tr>
                    <td style="font-size:1.3em;font-weight:bold; color:#357ae8;">A<?=str_pad($row['no_antrian'],3,'0',STR_PAD_LEFT)?></td>
                    <td>
                        <?php if($row['status']==='belum_selesai'){ ?>
                            <i class="fa fa-clock"></i> Belum Selesai
                        <?php } else { ?>
                            <i class="fa fa-check"></i> Selesai
                        <?php } ?>
                    </td>
                    <td>
                        <?php if(!$firstBelumSelesai && $row['status']==='belum_selesai') { $firstBelumSelesai=true; ?>
                            <a href="/analisis_skm/controllers/QueueController.php?action=selesai&id=<?=$row['id']?>" class="btn btn-success" style="min-width:90px;" onclick="return confirm('Tandai antrian ini selesai?')"><i class="fa fa-check"></i> Selesai</a>
                        <?php } else { ?>
                            -
                        <?php } ?>
                    </td>
            </tr>
            <?php endforeach; ?>
        </table>
        </div>
        <div style="margin-top:40px;color:#888;font-size:0.98em;">Selamat datang, <b><?=htmlspecialchars($_SESSION['user']['name'])?></b>! Anda login sebagai petugas instansi <b><?=htmlspecialchars($instansi_nama)?></b>.</div>
    </div>
</body>
</html> 