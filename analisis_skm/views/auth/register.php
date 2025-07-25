<?php
require_once __DIR__ . '/../../controllers/AuthController.php';
$error = '';
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new AuthController();
    $result = $auth->registerAdmin($_POST['name'], $_POST['username'], $_POST['password'], $_POST['password2']);
    if ($result === true) {
        $success = true;
        header('Refresh:2; url=index.php?page=login');
    } else {
        $error = $result;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Admin - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .register-container {
            background: #fff;
            padding: 32px 28px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.08);
            width: 340px;
            text-align: center;
            margin: 40px auto 0 auto;
        }
    </style>
</head>
<body class="login-bg">
    <div class="register-container">
        <div style="display:flex;justify-content:center;align-items:center;gap:24px;margin-bottom:18px;">
            <img src="assets/images/logo-mpp.png" alt="Logo MPP" style="height:70px;">
            <img src="assets/images/bandung.png" alt="Kota Bandung" style="height:60px;">
        </div>
        <h2>Register Admin</h2>
        <?php if ($error) echo '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">'.$error.'</div>'; ?>
        <?php if ($success) echo '<div style="background:#d4edda;color:#155724;padding:10px;border-radius:6px;margin-bottom:20px;">Registrasi berhasil! Redirect ke login...</div>'; ?>
        <form method="post" action="index.php?page=register">
            <input type="text" name="name" placeholder="Nama Lengkap" required><br>
            <input type="text" name="username" placeholder="Username" required><br>
            <input type="password" name="password" placeholder="Password" required><br>
            <input type="password" name="password2" placeholder="Konfirmasi Password" required><br>
            <button type="submit">Register</button>
        </form>
        <p style="margin-top:20px;">Sudah punya akun? <a href="index.php?page=login">Login</a></p>
    </div>
    <footer class="footer-flex fixed-bottom">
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