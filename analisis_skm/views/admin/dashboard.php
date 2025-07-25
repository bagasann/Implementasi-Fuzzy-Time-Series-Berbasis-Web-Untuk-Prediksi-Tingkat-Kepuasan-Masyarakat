<?php
// views/admin/dashboard.php

// Pastikan user sudah login dan memiliki role admin.
// Anda perlu menambahkan logika autentikasi dan otorisasi di sini.
// Contoh sederhana:
// session_start();
// if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
//     header('Location: login.php'); // Redirect ke halaman login jika tidak terautentikasi/otorisasi
//     exit();
// }

// Ambil parameter 'sub' dari URL untuk menentukan halaman yang akan dimuat
$sub = $_GET['sub'] ?? 'dashboard'; // Default ke 'dashboard' jika parameter 'sub' tidak ada
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main">
        <?php
        // Logika Routing untuk Sub-Halaman
        if ($sub == 'dashboard') {
            // Ini adalah konten default untuk dashboard
            // Anda bisa memuat file terpisah untuk konten dashboard yang lebih kompleks
            ?>
            <div class="content-container" style="padding-left: 100px">
                <h2>Selamat Datang di Dashboard Admin</h2>
                <p>Ini adalah halaman utama dashboard Anda. Pilih menu di sidebar untuk mengelola data.</p>
                <div style="padding: 20px; background: #fff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                    <h3>Statistik Singkat</h3>
                    <p>Total Survei: (data dari model)</p>
                    <p>Responden Hari Ini: (data dari model)</p>
                    <p>Total Instansi: (data dari model)</p>
                </div>
            </div>
            <?php
        } elseif ($sub == 'ikm') {
            // Contoh untuk halaman IKM
            include __DIR__ . '/ikm.php';
        } elseif ($sub == 'instansi') {
            // Contoh untuk halaman manajemen instansi
            include __DIR__ . '/instansi.php';
        } elseif ($sub == 'operator') {
            // Memuat halaman manajemen operator
            include __DIR__ . '/operator.php';
        } elseif ($sub == 'unsur') {
            // Memuat halaman manajemen unsur IKM
            include __DIR__ . '/unsur.php';
        }
        // Tambahkan kondisi elseif untuk sub-halaman lain jika ada
        // Contoh:
        // elseif ($sub == 'laporan') {
        //     include __DIR__ . '/laporan.php';
        // }
        // elseif ($sub == 'pengaturan') {
        //     include __DIR__ . '/pengaturan.php';
        // }
        ?>
    </div>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> SKM MPP Kota Bandung. All rights reserved.</p>
    </footer>
<script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const adminSidebar = document.getElementById('adminSidebar');
            const adminMain = document.querySelector('.admin-main');

            if (sidebarToggle && adminSidebar && adminMain) {
                sidebarToggle.addEventListener('click', function() {
                    adminSidebar.classList.toggle('collapsed');
                    adminMain.classList.toggle('collapsed');

                    // Opsional: Simpan status sidebar di localStorage
                    // if (adminSidebar.classList.contains('collapsed')) {
                    //     localStorage.setItem('sidebarCollapsed', 'true');
                    // } else {
                    //     localStorage.removeItem('sidebarCollapsed');
                    // }
                });

                // Opsional: Memuat status sidebar dari localStorage saat halaman dimuat
                // if (localStorage.getItem('sidebarCollapsed') === 'true') {
                //     adminSidebar.classList.add('collapsed');
                //     adminMain.classList.add('collapsed');
                // }
            }
        });
    </script>
</body>
</html>