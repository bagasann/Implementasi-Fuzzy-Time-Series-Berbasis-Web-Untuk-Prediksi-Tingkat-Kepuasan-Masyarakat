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
        
        /* Password field styling */
        .password-container {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .password-container input[type="password"],
        .password-container input[type="text"] {
            width: 100%;
            padding: 8px 35px 8px 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
            position: relative;
        }
        
        .password-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #666;
            font-size: 14px;
            padding: 0;
            width: 16px;
            height: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
        }
        
        .password-toggle:hover {
            color: #333;
        }
        
        .password-toggle:focus {
            outline: none;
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
            <input type="text" name="name" placeholder="Nama Lengkap" required style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; width: 100%; box-sizing: border-box;"><br>
            <input type="text" name="username" placeholder="Username" required style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; width: 100%; box-sizing: border-box;"><br>
            <div class="password-container">
                <input type="password" name="password" id="password" placeholder="Password" required>
                <button type="button" class="password-toggle" onclick="togglePassword('password')">
                    <i class="fas fa-eye" id="password-icon"></i>
                </button>
            </div><br>
            <div class="password-container">
                <input type="password" name="password2" id="password2" placeholder="Konfirmasi Password" required>
                <button type="button" class="password-toggle" onclick="togglePassword('password2')">
                    <i class="fas fa-eye" id="password2-icon"></i>
                </button>
            </div><br>
            <button type="submit" style="padding: 8px 16px; background: #357ae8; color: #fff; border: none; border-radius: 4px; font-size: 14px; cursor: pointer; width: 100%;">Register</button>
        </form>
        <p style="margin-top:20px;">Sudah punya akun? <a href="index.php?page=login">Login</a></p>
    </div>
    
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
        
        // Tambahkan event listener untuk Enter key
        document.addEventListener('DOMContentLoaded', function() {
            const passwordField = document.getElementById('password');
            const password2Field = document.getElementById('password2');
            const usernameField = document.querySelector('input[name="username"]');
            
            // Handle Enter key pada field password
            passwordField.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    password2Field.focus();
                }
            });
            
            // Handle Enter key pada field konfirmasi password
            password2Field.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    document.querySelector('form').submit();
                }
            });
            
            // Handle Enter key pada field username
            usernameField.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    passwordField.focus();
                }
            });
        });
    </script>
    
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