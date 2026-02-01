<?php
require_once __DIR__ . '/../../controllers/AuthController.php';
require_once __DIR__ . '/../../models/Institution.php';
require_once __DIR__ . '/../../config/db.php';
$error = '';
$success = false;
$institutions = Institution::getAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController();
    // Validasi unggahan kartu identitas
    $id_card_path = null;
    $id_card_type = isset($_POST['id_card_type']) ? $_POST['id_card_type'] : null;
    if (!in_array($id_card_type, ['karpeg','non_pemerintahan'])) {
        $error = 'Jenis kartu tidak valid.';
    }
    if (!$error) {
        if (!isset($_FILES['id_card_file']) || $_FILES['id_card_file']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Silakan unggah foto/scan kartu identitas (KARPEG/Kartu Pegawai).';
        } else {
            $allowed_ext = ['jpg','jpeg','png','pdf'];
            $max_size = 2 * 1024 * 1024; // 2MB
            $filename = $_FILES['id_card_file']['name'];
            $filesize = $_FILES['id_card_file']['size'];
            $tmp_name = $_FILES['id_card_file']['tmp_name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_ext)) {
                $error = 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau PDF.';
            } elseif ($filesize > $max_size) {
                $error = 'Ukuran file maksimal 2MB.';
            } else {
                $upload_dir = __DIR__ . '/../../uploads/id_cards/';
                if (!is_dir($upload_dir)) {
                    @mkdir($upload_dir, 0777, true);
                }
                $safe_name = time() . '_' . preg_replace('/[^A-Za-z0-9_\.-]/', '_', $filename);
                $full_path = $upload_dir . $safe_name;
                if (!move_uploaded_file($tmp_name, $full_path)) {
                    $error = 'Gagal menyimpan file kartu. Coba lagi.';
                } else {
                    $id_card_path = 'uploads/id_cards/' . $safe_name;
                }
            }
        }
    }
    if (!$error) {
        $result = $auth->registerOperator(
            $_POST['name'],
            $_POST['nip'],
            $_POST['alamat'],
            $_POST['no_hp'],
            $_POST['username'],
            $_POST['password'],
            $_POST['password2'],
            $_POST['institution_id'],
            $id_card_path,
            $id_card_type
        );
        if ($result === true) {
            $success = true;
            header('Refresh:2; url=index.php?page=login');
        } else {
            $error = $result;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Petugas Loket - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f4f6fa; }
        .register-container {
            background: #fff;
            padding: 36px 32px 28px 32px;
            border-radius: 12px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.09);
            width: 400px;
            text-align: center;
            margin: 48px auto 0 auto;
        }
        .register-container h2 {
            color: #357ae8;
            margin-bottom: 18px;
        }
        .register-container form {
            margin-top: 18px;
        }
        .register-container input, .register-container select {
            width: 100%;
            padding: 11px 12px;
            margin: 8px 0 16px 0;
            border: 1px solid #d0d7e2;
            border-radius: 7px;
            font-size: 1em;
            background: #f8fbff;
        }
        .register-container button {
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
        .register-container button:hover {
            background: #1E90FF;
        }
        .register-container label {
            float: left;
            font-weight: 500;
            color: #222;
            margin-bottom: 2px;
        }
        .register-container .form-group {
            margin-bottom: 10px;
            text-align: left;
        }
        .register-container .info {
            color: #888;
            font-size: 0.95em;
            margin-bottom: 10px;
        }
        @media (max-width: 500px) {
            .register-container { width: 98vw; padding: 18px 4vw; }
        }

        /* --- PERBAIKAN UNTUK ICON MATA --- */
        .password-container {
            position: relative;
            margin-bottom: 16px;
        }
        
        .password-container input {
            width: 107%;
            padding: 11px 40px 11px 12px;
            margin: 8px 0 16px 0;
            border: 1px solid #d0d7e2;
            border-radius: 7px;
            font-size: 1em;
            background: #f8fbff;
            box-sizing: border-box;
            display: block;
        }

        .password-toggle {
            position: absolute;
            left: 400px;
            top: 70%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #888;
            font-size: 1.1em;
        }

        .password-toggle:hover {
            color: #357ae8;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div style="display:flex;justify-content:center;align-items:center;gap:18px;margin-bottom:18px;">
            <img src="assets/images/bandung.png" alt="Kota Bandung" style="height:50px;">
            <img src="assets/images/mpp.png" alt="Logo MPP" style="height:60px;">
        </div>
        <h2>Registrasi Petugas Loket</h2>
        <div class="info">Silakan isi data petugas loket dengan benar.</div>
        <?php if ($error) echo '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">'.$error.'</div>'; ?>
        <?php if ($success) echo '<div style="background:#d4edda;color:#155724;padding:10px;border-radius:6px;margin-bottom:20px;">Registrasi berhasil! Redirect ke login...</div>'; ?>
        <form method="post" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label for="name">Nama Lengkap</label>
                <input type="text" name="name" id="name" placeholder="Nama Lengkap" required>
            </div>
            <div class="form-group">
                <label for="nip">NIP</label>
                <input type="text" name="nip" id="nip" placeholder="NIP" required>
            </div>
            <div class="form-group">
                <label for="alamat">Alamat</label>
                <input type="text" name="alamat" id="alamat" placeholder="Alamat" required>
            </div>
            <div class="form-group">
                <label for="no_hp">No. HP</label>
                <input type="text" name="no_hp" id="no_hp" placeholder="Nomor HP" required>
            </div>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" name="username" id="username" placeholder="Username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-container">
                    <input type="password" name="password" id="reg_password" placeholder="Password" required>
                    <span class="password-toggle" onclick="togglePassword('reg_password')">
                        <i class="fas fa-eye" id="reg_password-icon"></i>
                    </span>
                </div>
            </div>
            <div class="form-group">
                <label for="password2">Konfirmasi Password</label>
                <div class="password-container">
                    <input type="password" name="password2" id="reg_password2" placeholder="Konfirmasi Password" required>
                    <span class="password-toggle" onclick="togglePassword('reg_password2')">
                        <i class="fas fa-eye" id="reg_password2-icon"></i>
                    </span>
                </div>
            </div>
            <div class="form-group">
                <label for="institution_id">Asal Instansi</label>
                <select name="institution_id" id="institution_id" required>
                    <option value="">Pilih Instansi</option>
                    <?php foreach($institutions as $ins): ?>
                        <option value="<?=$ins['id']?>"><?=htmlspecialchars($ins['name'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="id_card_type">Jenis Kartu Identitas</label>
                <select name="id_card_type" id="id_card_type" required>
                    <option value="">Pilih Jenis Kartu</option>
                    <option value="karpeg">Kartu Pegawai Negeri Sipil (KARPEG)</option>
                    <option value="non_pemerintahan">Kartu Pegawai (Non Pemerintahan)</option>
                </select>
            </div>
            <div class="form-group">
                <label for="id_card_file">Unggah Foto/Scan Kartu</label>
                <input type="file" name="id_card_file" id="id_card_file" accept=".jpg,.jpeg,.png,.pdf" required>
                <div class="info">Format: JPG, JPEG, PNG, atau PDF. Maks 2MB.</div>
            </div>
            <button type="submit">Daftar Petugas Loket</button>
        </form>
        <p style="margin-top:20px;">Sudah punya akun? <a href="index.php?page=login">Login</a></p>
    </div>
    <footer class="footer-flex fixed-bottom">
        <div class="footer-col">
            <span class="footer-icon"><i class="fa fa-map-marker-alt"></i></span>
            <a href="https://maps.google.com/?q=Jl.+Cianjur+No.+34" target="_blank" style="color:inherit;text-decoration:underline;">Jl. Cianjur No. 34</a>
        </div>
        <div class="footer-col">
            <span class="footer-icon"><i class="fa fa-mobile-alt"></i></span>
            <a href="https://wa.me/6282127274022" target="_blank" style="color:inherit;text-decoration:underline;">0821-2727-4022</a>
        </div>
        <div class="footer-col"><span class="footer-icon"><i class="fa fa-clock"></i></span>Sen - Jum: 9:00 - 15:00</div>
        <div class="footer-col footer-socmed">
            <a href="https://web.facebook.com/dpmptsp.bdg" title="Facebook" target="_blank"><i class="fab fa-facebook"></i></a>
            <a href="https://www.instagram.com/dpmptsp.bdg/" title="Instagram" target="_blank"><i class="fab fa-instagram"></i></a>
            <a href="https://www.youtube.com/channel/UCwzPaQuOYqD00fPA2iQoujg/featured" title="YouTube" target="_blank"><i class="fab fa-youtube"></i></a>
            <a href="https://x.com/dpmptsp_bdg" title="Twitter/X" target="_blank"><i class="fab fa-twitter"></i></a>
        </div>
    </footer>
    <script>
        function togglePassword(fieldId) {
            const passwordField = document.getElementById(fieldId);
            const passwordIcon = document.getElementById(fieldId + '-icon');
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                passwordIcon.className = 'fas fa-eye-slash';
                passwordIcon.title = 'Sembunyikan password';
            } else {
                passwordField.type = 'password';
                passwordIcon.className = 'fas fa-eye';
                passwordIcon.title = 'Tampilkan password';
            }
        }
    </script>
</body>
</html>
