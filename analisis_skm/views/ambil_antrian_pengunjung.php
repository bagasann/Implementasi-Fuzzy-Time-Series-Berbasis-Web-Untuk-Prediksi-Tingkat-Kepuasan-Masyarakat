<?php
require_once __DIR__ . '/../models/Institution.php';
require_once __DIR__ . '/../models/Queue.php';
require_once __DIR__ . '/../config/db.php';
global $conn;
if (!$conn) {
    die('Koneksi database gagal di ambil_antrian_pengunjung: ' . mysqli_connect_error());
}

$error = '';
$success = false;
$no_antrian = null;
$instansi_nama = '';

$institutions = Institution::getAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $institution_id = intval($_POST['institution_id']);
    if (!$institution_id) {
        $error = 'Instansi harus dipilih.';
    } else {
        $no_antrian = Queue::addQueue($institution_id, null); // tanpa nama
        $success = true;
        foreach ($institutions as $ins) {
            if ($ins['id'] == $institution_id) {
                $instansi_nama = $ins['name'];
                break;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ambil Antrian Pengunjung - MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {background: #f4f6fa;
  display: flex;
  flex-direction: column;
  gap: 6rem;
}
        .antrian-container {
            background: #fff;
            padding: 36px 32px 28px 32px;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.09);
            width: 400px;
            text-align: center;
            margin: 48px auto 0 auto;
        
        }
        .antrian-container h2 {
            color: #357ae8;
            margin-bottom: 18px;
        }
        .antrian-container form {
            margin-top: 18px;
        }
        .antrian-container input, .antrian-container select {
            width: 100%;
            padding: 11px 12px;
            margin: 8px 0 16px 0;
            border: 1px solid #d0d7e2;
            border-radius: 7px;
            font-size: 1em;
            background: #f8fbff;
        }
        .antrian-container button {
            width: 100%;
            padding: 12px;
            background: #357ae8;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            margin-top: 8px;
            transition: background 0.2s;
        }
        .antrian-container button:hover {
            background: #1E90FF;
        }
        .antrian-container label {
            float: left;
            font-weight: 500;
            color: #222;
            margin-bottom: 2px;
        }
        .antrian-container .form-group {
            margin-bottom: 10px;
            text-align: left;
        }
        .antrian-container .info {
            color: #888;
            font-size: 0.95em;
            margin-bottom: 10px;
        }
        .antrian-container .no-antrian-box {
            background: #e3f2fd;
            color: #357ae8;
            font-size: 2.5em;
            font-weight: bold;
            border-radius: 10px;
            padding: 24px 0;
            margin: 24px 0 10px 0;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .antrian-container .success-msg {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
        }
        .antrian-container .error-msg {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 18px;
        }
        .antrian-container .survey-btn {
            width: 100%;
            padding: 12px;
            background: #fff;
            color: #357ae8;
            border: 2px solid #357ae8;
            border-radius: 7px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            margin-top: 8px;
            transition: background 0.2s, color 0.2s;
        }
        .antrian-container .survey-btn:hover {
            background: #357ae8;
            color: #fff;
        }
        @media (max-width: 500px) {
            .antrian-container { width: 98vw; padding: 18px 4vw; }
        }
    </style>
</head>
<body>
    <div class="antrian-container">
        <div style="display:flex;flex-direction:column;align-items:center;gap:8px;margin-bottom:18px;">
            <img src="assets/images/logo-mpp.png" alt="Logo MPP" style="height:60px; margin-bottom: 4px;">
            <img src="assets/images/bandung.png" alt="Kota Bandung" style="height:50px;">
        </div>
        <h2>Ambil Antrian Pengunjung</h2>
        <div class="info">Silakan pilih instansi untuk mengambil nomor antrian.</div>
        <?php if ($error) echo '<div class="error-msg">'.$error.'</div>'; ?>
        <?php if ($success): ?>
            <div class="success-msg">Berhasil mengambil antrian untuk <b><?=htmlspecialchars($instansi_nama)?></b></div>
            <div class="no-antrian-box">No. Antrian Anda:<br><?=str_pad($no_antrian, 3, '0', STR_PAD_LEFT)?></div>
            <div style="margin-top:18px;display:flex;flex-direction:column;gap:10px;">
                <a href="" style="color:#357ae8;text-decoration:underline;">Ambil Antrian Lagi</a>
                <a href="cetak_antrian.php?no=<?=urlencode(str_pad($no_antrian,3,'0',STR_PAD_LEFT))?>&instansi=<?=urlencode($instansi_nama)?>&tanggal=<?=urlencode(date('d-m-Y'))?>&loket=<?=$institution_id?>" target="_blank" style="background:#357ae8;color:#fff;padding:10px 0;border-radius:7px;text-decoration:none;font-weight:bold;">Cetak Antrian</a>
            </div>
        <?php else: ?>
        <form method="post" action="">
            <div class="form-group">
                <label for="institution_id">Instansi Tujuan</label>
                <select name="institution_id" id="institution_id" required>
                    <option value="">Pilih Instansi</option>
                    <?php foreach($institutions as $ins): ?>
                        <option value="<?=$ins['id']?>"><?=htmlspecialchars($ins['name'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit">Ambil Antrian</button>
        </form>
        <form method="get" action="survey/form_pengunjung.php">
            <button type="submit" class="survey-btn">Isi Survei</button>
        </form>
        <?php endif; ?>
    </div>
    <footer class="footer-flex fixed-bottom" style="background:#fff;box-shadow:0 -2px 8px rgba(0,0,0,0.06);padding:10px 0;display:flex;justify-content:center;align-items:center;gap:32px;flex-wrap:wrap;">
        <div class="footer-col"><span class="footer-icon"><i class="fa fa-map-marker-alt"></i></span>Jl. Cianjur No. 34</div>
        <div class="footer-col"><span class="footer-icon"><i class="fa fa-mobile-alt"></i></span>0821-2727-4022</div>
        <div class="footer-col"><span class="footer-icon"><i class="fa fa-clock"></i></span>Sen - Jum: 9:00 - 15:00</div>
        <div class="footer-col footer-socmed">
            <a href="#" title="Facebook"><i class="fab fa-facebook"></i></a>
            <a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
            <a href="#" title="YouTube"><i class="fab fa-youtube"></i></a>
            <a href="#" title="Twitter"><i class="fab fa-twitter"></i></a>
        </div>
    </footer>
</body>
</html> 