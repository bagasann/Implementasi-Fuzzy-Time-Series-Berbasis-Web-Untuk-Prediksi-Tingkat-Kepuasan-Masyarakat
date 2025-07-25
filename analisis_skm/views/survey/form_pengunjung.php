<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
echo "DEBUG: sebelum require Institution.php<br>";
require_once __DIR__ . '/../../models/Institution.php';
echo "DEBUG: setelah require Institution.php<br>";
global $conn;
if (!$conn) {
    die('Koneksi database gagal di form_pengunjung: ' . mysqli_connect_error());
}
$institutions = Institution::getAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Survei Pengunjung - MPP Kota Bandung</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fa; margin:0; }
        .survey-container {
            background: #fff;
            padding: 36px 32px 28px 32px;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.09);
            max-width: 900px;
            margin: 48px auto 0 auto;
        }
        .survey-container h2 {
            color: #357ae8;
            margin-bottom: 18px;
            text-align: center;
        }
        .survey-form {
            margin-top: 18px;
        }
        .survey-form .form-row {
            display: flex;
            gap: 18px;
            flex-wrap: wrap;
        }
        .survey-form .form-group {
            flex: 1 1 220px;
            min-width: 220px;
            margin-bottom: 16px;
        }
        .survey-form label {
            font-weight: 500;
            color: #222;
            margin-bottom: 2px;
            display: block;
        }
        .survey-form input, .survey-form select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #d0d7e2;
            border-radius: 7px;
            font-size: 1em;
            background: #f8fbff;
        }
        .survey-questions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }
        .survey-question {
            background: #fff;
            border: 1px solid #e3eafc;
            border-radius: 8px;
            padding: 18px 18px 10px 18px;
            margin-bottom: 0;
            box-shadow: 0 2px 8px rgba(53,122,232,0.04);
        }
        .survey-question label {
            font-size: 1.13em;
            font-weight: 600;
            margin-bottom: 10px;
            color: #222;
            display: block;
        }
        .radio-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-top: 8px;
        }
        .radio-inline {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: normal;
            font-size: 1em;
            background: none;
        }
        .survey-form button {
            width: 100%;
            padding: 14px;
            background: #357ae8;
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            margin-top: 18px;
            transition: background 0.2s;
        }
        .survey-form button:hover {
            background: #1E90FF;
        }
        @media (max-width: 1000px) {
            .survey-container { width: 98vw; padding: 18px 2vw; }
            .survey-questions { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="survey-container">
        <h2><i class="fa fa-clipboard-list"></i> Survei Pengunjung</h2>
        <form class="survey-form" method="post" action="../../controllers/SurveyController.php?action=submit_pengunjung">
            <div class="form-row">
                <div class="form-group">
                    <label for="institution_id">Instansi Tujuan</label>
                    <select name="institution_id" id="institution_id" required>
                        <option value="">Pilih Instansi</option>
                        <?php foreach($institutions as $ins): ?>
                            <option value="<?=$ins['id']?>"><?=htmlspecialchars($ins['name'])?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="gender">Jenis Kelamin</label>
                    <select name="gender" id="gender" required>
                        <option value="">-Pilih-</option>
                        <option value="Laki-laki">Laki-laki</option>
                        <option value="Perempuan">Perempuan</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="age">Umur</label>
                    <input type="number" name="age" id="age" placeholder="Umur" min="1" required>
                </div>
                <div class="form-group">
                    <label for="education">Pendidikan</label>
                    <select name="education" id="education" required>
                        <option value="">-Pilih-</option>
                        <option value="SD">SD</option>
                        <option value="SMP">SMP</option>
                        <option value="SMA/SMK">SMA/SMK</option>
                        <option value="D3/S1/S2/S3">D3/S1/S2/S3</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="job">Pekerjaan</label>
                    <select name="job" id="job" required>
                        <option value="">-Pilih-</option>
                        <option value="Pelajar/Mahasiswa">Pelajar/Mahasiswa</option>
                        <option value="PNS/TNI/Polri">PNS/TNI/Polri</option>
                        <option value="Pegawai Swasta">Pegawai Swasta</option>
                        <option value="Wiraswasta">Wiraswasta</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>
            </div>
            <div class="survey-questions">
                <div class="survey-question">
                    <label>1. Bagaimana Persyaratan pelayanan yang baru saja anda terima:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q1" value="4.00" required> Sangat Mudah</label>
                        <label class="radio-inline"><input type="radio" name="q1" value="3.00"> Mudah</label>
                        <label class="radio-inline"><input type="radio" name="q1" value="2.00"> Sulit</label>
                        <label class="radio-inline"><input type="radio" name="q1" value="1.00"> Sangat Sulit</label>
                    </div>
                </div>
                <div class="survey-question">
                    <label>2. Bagaimana Sistem, Mekanisme, dan Prosedur pelayanan yang baru saja anda terima:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q2" value="4.00" required> Sangat Mudah</label>
                        <label class="radio-inline"><input type="radio" name="q2" value="3.00"> Mudah</label>
                        <label class="radio-inline"><input type="radio" name="q2" value="2.00"> Sulit</label>
                        <label class="radio-inline"><input type="radio" name="q2" value="1.00"> Sangat Sulit</label>
                    </div>
                </div>
                <div class="survey-question">
                    <label>3. Bagaimana kecepatan waktu Penyelesaian pelayanannya:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q3" value="4.00" required> Sangat Cepat</label>
                        <label class="radio-inline"><input type="radio" name="q3" value="3.00"> Cepat</label>
                        <label class="radio-inline"><input type="radio" name="q3" value="2.00"> Lambat</label>
                        <label class="radio-inline"><input type="radio" name="q3" value="1.00"> Sangat Lambat</label>
                    </div>
                </div>
                <div class="survey-question">
                    <label>4. Bagaimana Kesesuaian Biaya/Tarif pelayanannya:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q4" value="4.00" required> Sangat Sesuai</label>
                        <label class="radio-inline"><input type="radio" name="q4" value="3.00"> Sesuai</label>
                        <label class="radio-inline"><input type="radio" name="q4" value="2.00"> Tidak Sesuai</label>
                        <label class="radio-inline"><input type="radio" name="q4" value="1.00"> Sangat Tidak Sesuai</label>
                    </div>
                </div>
                <div class="survey-question">
                    <label>5. Bagaimana produk hasil pelayanan yang diterima, apakah sesuai dengan ketentuan yang telah ditetapkan:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q5" value="4.00" required> Sangat Sesuai</label>
                        <label class="radio-inline"><input type="radio" name="q5" value="3.00"> Sesuai</label>
                        <label class="radio-inline"><input type="radio" name="q5" value="2.00"> Tidak Sesuai</label>
                        <label class="radio-inline"><input type="radio" name="q5" value="1.00"> Sangat Tidak Sesuai</label>
                    </div>
                </div>
                <div class="survey-question">
                    <label>6. Bagaimana Kompetensi Pelaksana pelayanannya:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q6" value="4.00" required> Sangat Baik</label>
                        <label class="radio-inline"><input type="radio" name="q6" value="3.00"> Baik</label>
                        <label class="radio-inline"><input type="radio" name="q6" value="2.00"> Tidak Baik</label>
                        <label class="radio-inline"><input type="radio" name="q6" value="1.00"> Sangat Tidak Baik</label>
                    </div>
                </div>
                <div class="survey-question">
                    <label>7. Bagaimana Perilaku Pelaksana dalam pelayanannya:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q7" value="4.00" required> Sangat Baik</label>
                        <label class="radio-inline"><input type="radio" name="q7" value="3.00"> Baik</label>
                        <label class="radio-inline"><input type="radio" name="q7" value="2.00"> Tidak Baik</label>
                        <label class="radio-inline"><input type="radio" name="q7" value="1.00"> Sangat Tidak Baik</label>
                    </div>
                </div>
                <div class="survey-question">
                    <label>8. Bagaimana Penanganan Pengaduan, Saran dan Masukan pelayanan Mal Pelayanan Publik:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q8" value="4.00" required> Sangat Baik</label>
                        <label class="radio-inline"><input type="radio" name="q8" value="3.00"> Baik</label>
                        <label class="radio-inline"><input type="radio" name="q8" value="2.00"> Tidak Baik</label>
                        <label class="radio-inline"><input type="radio" name="q8" value="1.00"> Sangat Tidak Baik</label>
                    </div>
                </div>
                <div class="survey-question">
                    <label>9. Bagaimana Sarana dan prasarana pelayanan Mal Pelayanan Publik:</label>
                    <div class="radio-group">
                        <label class="radio-inline"><input type="radio" name="q9" value="4.00" required> Sangat Lengkap</label>
                        <label class="radio-inline"><input type="radio" name="q9" value="3.00"> Lengkap</label>
                        <label class="radio-inline"><input type="radio" name="q9" value="2.00"> Tidak Lengkap</label>
                        <label class="radio-inline"><input type="radio" name="q9" value="1.00"> Sangat Tidak Lengkap</label>
                    </div>
                </div>
            </div>
            <button type="submit"><i class="fa fa-paper-plane"></i> Kirim Survei</button>
        </form>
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