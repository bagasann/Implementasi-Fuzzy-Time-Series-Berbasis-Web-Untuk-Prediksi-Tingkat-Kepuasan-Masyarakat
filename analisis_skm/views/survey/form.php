<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../controllers/SurveyController.php';
    $survey = new SurveyController();
    $survey->submitSurvey($_POST);
    echo '<div style="background:#d4edda;color:#155724;padding:10px;border-radius:6px;margin-bottom:20px;">Terima kasih, survei Anda telah terkirim!</div>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Survei Kepuasan Masyarakat - MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="main-header">
        <h1>Survei Kepuasan Masyarakat</h1>
        <h2>Mal Pelayanan Publik Kota Bandung</h2>
    </header>
    <main style="padding:30px;max-width:600px;margin:auto;">
        <form method="post" action="">
            <p>Silakan isi survei berikut:</p>
            <label>1. Bagaimana pendapat Anda tentang pelayanan?</label><br>
            <select name="q1" required>
                <option value="">Pilih</option>
                <option value="1.00">Tidak Puas</option>
                <option value="2.00">Kurang Puas</option>
                <option value="3.00">Puas</option>
                <option value="4.00">Sangat Puas</option>
            </select><br><br>
            <label>2. Bagaimana kebersihan ruang pelayanan?</label><br>
            <select name="q2" required>
                <option value="">Pilih</option>
                <option value="1.00">Tidak Puas</option>
                <option value="2.00">Kurang Puas</option>
                <option value="3.00">Puas</option>
                <option value="4.00">Sangat Puas</option>
            </select><br><br>
            <button type="submit">Kirim Survei</button>
        </form>
    </main>
</body>
</html> 