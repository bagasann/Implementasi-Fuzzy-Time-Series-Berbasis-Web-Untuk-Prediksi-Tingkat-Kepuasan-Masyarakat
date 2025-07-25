<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Download Hasil IKM - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="admin-main">
        <h2>Download Hasil IKM</h2>
        <form style="margin-bottom:24px;">
            <label>Pilih Instansi: <select name="instansi"><option>Semua Instansi</option><option>Instansi 1</option><option>Instansi 2</option></select></label>
            <label style="margin-left:20px;">Tahun: <input type="number" name="tahun" value="<?=date('Y')?>" min="2020" max="<?=date('Y')?>"></label>
            <label style="margin-left:20px;">Bulan: <select name="bulan">
                <option value="">Semua</option>
                <?php for($b=1;$b<=12;$b++) echo '<option value="'.$b.'">'.date('F',mktime(0,0,0,$b,1)).'</option>'; ?>
            </select></label>
            <button type="submit" class="btn">Download Excel</button>
            <button type="submit" class="btn btn-secondary">Download PDF</button>
        </form>
        <div style="margin:40px 0;text-align:center;">[ Placeholder hasil download ]</div>
    </div>
</body>
</html> 