<?php
// Redirect ke ambil antrian setelah 10 detik
echo '<meta http-equiv="refresh" content="10;url=/analisis_skm/views/ambil_antrian_pengunjung.php">';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Terima Kasih - Survei Pengunjung</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fa; margin:0; }
        .thanks-container {
            background: #fff;
            padding: 48px 32px 36px 32px;
            border-radius: 14px;
            box-shadow: 0 2px 16px rgba(53,122,232,0.09);
            max-width: 480px;
            margin: 70px auto 0 auto;
            text-align: center;
        }
        .thanks-container h1 {
            color: #357ae8;
            font-size: 2.2em;
            margin-bottom: 18px;
        }
        .thanks-container .icon {
            font-size: 3.5em;
            color: #28a745;
            margin-bottom: 18px;
        }
        .thanks-container p {
            color: #444;
            font-size: 1.15em;
            margin-bottom: 18px;
        }
        .thanks-container .redirect {
            color: #888;
            font-size: 1em;
            margin-top: 18px;
        }
        .thanks-container a {
            color: #357ae8;
            text-decoration: underline;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="thanks-container">
        <div class="icon"><i class="fa fa-check-circle"></i></div>
        <h1>Terima Kasih!</h1>
        <p>Terima kasih atas kunjungan dan survei Anda.<br>
        Survei Anda membantu kami dalam meningkatkan kualitas pelayanan.</p>
        <div class="redirect">Anda akan diarahkan kembali ke halaman ambil antrian dalam <span id="countdown">10</span> detik.<br>
        Atau <a href="/analisis_skm/views/ambil_antrian_pengunjung.php">klik di sini</a> untuk kembali sekarang.</div>
    </div>
    <script>
    let seconds = 10;
    setInterval(function() {
        seconds--;
        if (seconds >= 0) document.getElementById('countdown').textContent = seconds;
    }, 1000);
    </script>
</body>
</html> 