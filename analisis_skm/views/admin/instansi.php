<?php
// views/admin/instansi.php
// FILE INI HANYA BERISI KONTEN, BUKAN STRUKTUR HTML LENGKAP

// Pastikan session sudah dimulai di index.php atau dashboard.php
// if (session_status() === PHP_SESSION_NONE) {
//     session_start(); // Jika belum, tapi idealnya sudah di index.php
// }
// Autentikasi dan otorisasi sebaiknya sudah ditangani di index.php / dashboard.php
// Jika perlu validasi tambahan di sini:
// if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
//     header('Location: ../../index.php?page=login');
//     exit;
// }

// Pastikan koneksi database dan models tersedia.
// Path ini relatif dari lokasi file ini (views/admin/) ke folder models/ dan config/
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Institution.php';

// Filter untuk bar chart
$tahun_bar = isset($_GET['tahun_bar']) ? intval($_GET['tahun_bar']) : date('Y');
$bulan_bar = isset($_GET['bulan_bar']) ? intval($_GET['bulan_bar']) : null;
$instansi_id_bar = isset($_GET['instansi_bar']) ? intval($_GET['instansi_bar']) : null;

// Ambil semua instansi
global $conn; // Pastikan $conn tersedia dari db.php
$res = $conn->query("SELECT * FROM institutions ORDER BY name");
$instansis = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $instansis[$row['id']] = $row['name'];
    }
} else {
    // Handle error jika query gagal
    $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Error mengambil daftar instansi: ' . $conn->error . '</div>';
}


// Data survei per instansi (untuk bar chart)
// Pastikan Survey::getSurveiPerInstansi juga menggunakan $conn global atau dilewatkan
$rekap_instansi = Survey::getSurveiPerInstansi($tahun_bar, $bulan_bar, $instansi_id_bar);
$max_survei = 0;
foreach ($rekap_instansi as $jumlah) {
    if ($jumlah > $max_survei) $max_survei = $jumlah;
}
if ($max_survei == 0) $max_survei = 1; // Mencegah pembagian dengan nol

// Filter untuk download
$tahun_dl = isset($_GET['tahun_dl']) ? intval($_GET['tahun_dl']) : date('Y');
$bulan_dl = isset($_GET['bulan_dl']) ? intval($_GET['bulan_dl']) : null;
$instansi_id_dl = isset($_GET['instansi_dl']) ? intval($_GET['instansi_dl']) : null;

// Download handler sudah benar di index.php
// Hanya perlu memastikan form action mengarah ke sana atau ke controller yang tepat

// Menyesuaikan action form untuk download agar kembali ke index.php
// Dengan asumsi DownloadController.php akan dipanggil dari index.php atau terpisah
// Saat ini actionnya langsung ke controller/DownloadController.php yang baik-baik saja
// Jika Anda ingin ini melalui index.php, maka perlu sedikit penyesuaian:
// <form class="download-form" method="get" action="index.php">
//      <input type="hidden" name="page" value="dashboard">
//      <input type="hidden" name="sub" value="instansi">
//      <input type="hidden" name="download" value="excel/pdf"> // Nilai download diletakkan di sini
//      ...
// Kemudian di index.php perlu ada kondisi untuk menangani $_GET['download']
// Namun, pendekatan Anda saat ini dengan action langsung ke controller sudah umum dan valid.
?>

<div class="content-container">
    <h2 style="margin-bottom:18px;"><span style="font-size:1.2em;vertical-align:middle;">📊</span> Kelola Data Survei</h2>
    
    <div class="filter-container">
        <h5 style="margin-top:0;"><b>Filter Data yang Ingin Dilihat</b></h5>
        <form class="filter-form" method="get" action="index.php">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="sub" value="instansi">
            <label>
                Instansi:
                <select name="instansi_bar">
                    <option value="">Semua Instansi</option>
                    <?php foreach($instansis as $id=>$name): ?>
                    <option value="<?=$id?>" <?=$instansi_id_bar==$id?'selected':''?>><?=htmlspecialchars($name)?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Tahun:
                <input type="number" name="tahun_bar" value="<?=$tahun_bar?>" min="2020" max="<?=date('Y')?>">
            </label>
            <label>
                Bulan:
                <select name="bulan_bar">
                    <option value="">Semua Bulan</option>
                    <?php for($b=1;$b<=12;$b++): ?>
                    <option value="<?=$b?>" <?=$bulan_bar==$b?'selected':''?>><?=date('F',mktime(0,0,0,$b,1))?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <button type="submit" class="btn">Tampilkan</button>
        </form>
    </div>

    <div class="filter-container">
        <h5 style="margin-top:0;"><b>Download Data</b></h5>
        <form class="download-form" method="get" action="controllers/DownloadController.php" target="_blank">
            <input type="hidden" name="page" value="dashboard">
            <input type="hidden" name="sub" value="instansi">
            <label>
                Instansi:
                <select name="instansi_dl">
                    <option value="">Semua Instansi</option>
                    <?php foreach($instansis as $id=>$name): ?>
                    <option value="<?=$id?>" <?=$instansi_id_dl==$id?'selected':''?>><?=htmlspecialchars($name)?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Tahun:
                <input type="number" name="tahun_dl" value="<?=$tahun_dl?>" min="2020" max="<?=date('Y')?>">
            </label>
            <label>
                Bulan:
                <select name="bulan_dl">
                    <option value="">Semua Bulan</option>
                    <?php for($b=1;$b<=12;$b++): ?>
                    <option value="<?=$b?>" <?=$bulan_dl==$b?'selected':''?>><?=date('F',mktime(0,0,0,$b,1))?></option>
                    <?php endfor; ?>
                </select>
            </label>
            <div class="download-buttons">
                <button type="submit" name="download" value="excel" class="btn btn-success">Download Excel</button>
                <button type="submit" name="download" value="pdf" class="btn btn-danger">Download PDF</button>
            </div>
        </form>
        <small style="color: #666; margin-top: 10px; display: block;">
            Data akan diunduh sesuai filter di atas.
        </small>
    </div>

    <div class="table-container bar-chart-container"> <div class="bar-instansi-title">Jumlah Survei per Instansi (<?=($bulan_bar ? date('F',mktime(0,0,0,$bulan_bar,1)).' ' : '') . $tahun_bar?>)</div>
        <?php if (!empty($instansis) && !empty($rekap_instansi)): ?>
            <?php foreach($instansis as $id=>$name):
                // Filter hanya yang relevan jika ada instansi_id_bar
                if ($instansi_id_bar && $instansi_id_bar != $id) continue;
                $jumlah = isset($rekap_instansi[$id]) ? $rekap_instansi[$id] : 0; ?>
            <div class="bar-instansi-row">
                <div class="bar-instansi-label" title="<?=htmlspecialchars($name)?>"><?=htmlspecialchars($name)?></div>
                <div class="bar-instansi-bar">
                    <span class="bar-instansi-fill" style="width: <?=round(($jumlah/$max_survei)*100)?>%;"></span>
                </div>
                <div class="bar-instansi-value"><?=$jumlah?></div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="text-align: center; color: #888;">Tidak ada data survei yang tersedia untuk instansi atau filter yang dipilih.</p>
        <?php endif; ?>
    </div>
</div>