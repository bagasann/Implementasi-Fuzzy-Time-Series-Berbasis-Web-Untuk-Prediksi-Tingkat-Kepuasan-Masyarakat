<?php
$no = isset($_GET['no']) ? $_GET['no'] : '';
$instansi = isset($_GET['instansi']) ? $_GET['instansi'] : '';
$tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('d-m-Y');
$loket = isset($_GET['loket']) ? intval($_GET['loket']) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Antrian</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fff; }
        .cetak-box {
            width: 320px;
            margin: 40px auto;
            border: 2px dashed #357ae8;
            border-radius: 12px;
            padding: 32px 18px;
            text-align: center;
        }
        .cetak-box h1 {
            font-size: 3em;
            color: #357ae8;
            margin-bottom: 10px;
        }
        .cetak-box .instansi {
            font-size: 1.2em;
            margin-bottom: 8px;
            color: #222;
        }
        .cetak-box .loket {
            font-size: 1.1em;
            color: #285bb5;
            margin-bottom: 8px;
        }
        .cetak-box .tanggal {
            font-size: 1em;
            color: #888;
        }
        @media print {
            body { background: #fff; }
            .cetak-box { box-shadow: none; border: none; }
        }
    </style>
</head>
<body onload="window.print()">
    <div class="cetak-box">
        <div class="instansi"><b><?=htmlspecialchars($instansi)?></b></div>
        <h1><?=htmlspecialchars($no)?></h1>
        <div class="loket">Loket: <?=htmlspecialchars($loket)?></div>
        <div class="tanggal">Tanggal: <?=htmlspecialchars($tanggal)?></div>
        <div style="margin-top:18px;font-size:0.95em;color:#357ae8;">Terima kasih telah mengambil antrian.<br>Silakan menunggu panggilan.</div>
    </div>
</body>
</html> 