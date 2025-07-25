<?php
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../controllers/AuthController.php';
    $auth = new AuthController();
    $error = $auth->login($_POST['username'], $_POST['password']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .login-bg { min-height: 100vh; position: relative; }
        .login-container { z-index: 2; position: relative; }
        .footer-flex.fixed-bottom {
            position: fixed;
            left: 0; right: 0; bottom: 0;
            margin: 0;
            border-radius: 0;
            box-shadow: 0 -2px 12px rgba(0,0,0,0.04);
        }
    </style>
</head>
<body class="login-bg">
    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;">
        <div class="login-container">
            <div style="display:flex;justify-content:center;align-items:center;gap:24px;margin-bottom:18px;">
                <img src="assets/images/logo-mpp.png" alt="Logo MPP" style="height:90px;">
                <img src="assets/images/bandung.png" alt="Kota Bandung" style="height:80px;">
            </div>
            <h2>Login SKM MPP Kota Bandung</h2>
            <?php if ($error) echo '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">'.$error.'</div>'; ?>
            <form method="post" action="index.php?page=login">
                <input type="text" name="username" placeholder="Username" required><br>
                <input type="password" name="password" placeholder="Password" required><br>
                <button type="submit">Login</button>
            </form>
            <a href="index.php?page=register_petugas" style="display:block;margin-top:18px;background:#28a745;color:#fff;padding:10px 0;border-radius:6px;font-weight:bold;text-decoration:none;transition:background 0.2s;">Registrasi Petugas Loket</a>
        </div>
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