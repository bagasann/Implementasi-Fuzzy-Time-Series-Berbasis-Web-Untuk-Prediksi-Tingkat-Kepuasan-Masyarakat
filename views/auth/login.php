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
        
        /* Password field styling */
        .password-container {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        
        .password-container {
            position: relative;
            width: 100%;
        }
        .password-container input[type="password"],
        .password-container input[type="text"] {
            width: 100%;
            padding: 8px 30px 8px 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
            background: #fff;
        }
        .password-toggle {
            position: absolute;
            top: 50%;
            right: 6px;
            transform: translateY(-50%);
            background: none;
            border: none;
            padding: 0;
            margin: 0;
            cursor: pointer;
            color: #666;
            font-size: 18px;
            line-height: 1;
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .password-toggle:focus {
            outline: none;
        }
        .password-toggle i {
            pointer-events: none;
        }
        .password-toggle:hover {
            color: #333;
        }
    </style>
</head>
<body class="login-bg">
    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;">
        <div class="login-container">
            <div style="display:flex;justify-content:center;align-items:center;gap:24px;margin-bottom:18px;">
                <img src="assets/images/bandung.png" alt="Kota Bandung" style="height:80px;">
                <img src="assets/images/mpp.png" alt="Logo MPP" style="height:80px;">
            </div>
            <h2>Login SKM MPP Kota Bandung</h2>
            <?php if ($error) echo '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">'.$error.'</div>'; ?>
            <form method="post" action="index.php?page=login">
                <input type="text" name="username" placeholder="Username" required style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; width: 100%; box-sizing: border-box;"><br>
                <div class="password-container">
                    <input type="password" name="password" id="login_password" placeholder="Password" required autocomplete="current-password">
                        <span class="password-toggle" onclick="togglePassword('login_password')">
                            <i class="fas fa-eye" id="login_password-icon"></i>
                        </span>
                </div><br>
                <button type="submit" style="padding: 8px 16px; background: #357ae8; color: #fff; border: none; border-radius: 4px; font-size: 14px; cursor: pointer; width: 100%;">Login</button>
            </form>
            <a href="index.php?page=register_petugas" style="display:block;margin-top:18px;background:#28a745;color:#fff;padding:8px 0;border-radius:4px;font-weight:bold;text-decoration:none;transition:background 0.2s;font-size:14px;">Registrasi Petugas Loket</a>
        </div>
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
        // Fungsi toggle password preview (seperti di admin/operator.php)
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
            const passwordField = document.getElementById('login_password');
            const usernameField = document.querySelector('input[name="username"]');
            // Handle Enter key pada field password
            passwordField.addEventListener('keypress', function(e) {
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
</body>
</html> 