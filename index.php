<?php
session_start(); // Pastikan session selalu dimulai di awal setiap request

require_once __DIR__ . '/vendor/autoload.php'; // Pastikan Composer autoload ada jika Anda menggunakannya

// --- Pengaturan Error Reporting (untuk debugging) ---
// Pastikan ini MATI (set ke 0) saat di lingkungan produksi (live server)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- Pengalihan Otomatis Jika User Sudah Login ---
// Jika user sudah login DAN mencoba akses tanpa parameter page, atau parameter page adalah 'login' tanpa tambahan,
// alihkan ke dashboard. Ini mencegah user login mengakses halaman login lagi.
if (
    isset($_SESSION['user']) &&
    (
        !isset($_GET['page']) ||
        $_GET['page'] == '' ||
        ($_GET['page'] == 'login' && count($_GET) == 1) // Hanya 'login', bukan 'login?error=...'
    )
) {
    header('Location: index.php?page=dashboard');
    exit;
}

// --- Logika Routing Utama ---
// Mengambil parameter 'page' dari URL. Default ke 'home' jika tidak ada.
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

switch ($page) {
    case 'login':
        // Halaman login untuk otentikasi user
        require 'views/auth/login.php';
        break;

    case 'register':
        // Halaman registrasi user umum (pengunjung)
        require 'views/auth/register.php';
        break;

    case 'register_petugas':
        // Halaman registrasi petugas (mungkin hanya bisa diakses admin)
        require 'views/auth/register_petugas.php';
        break;

    case 'logout':
        // Logika logout user
        require 'controllers/AuthController.php'; // Asumsi Anda punya AuthController
        $auth = new AuthController();
        $auth->logout();
        break;
    
    case 'dashboard':
        // Halaman dashboard (memerlukan user sudah login)
        if (!isset($_SESSION['user'])) {
            header('Location: index.php?page=login'); // Alihkan ke login jika belum login
            exit;
        }
        $role = $_SESSION['user']['role'];
        if ($role == 'admin') {
            // Jika role adalah admin, muat dashboard admin utama yang akan menangani sub-routing
            require 'views/admin/dashboard.php';
        } else if ($role == 'operator') {
            // Jika role adalah operator, muat dashboard operator
            require 'views/operator/dashboard.php'; // Asumsi Anda punya views/operator/dashboard.php
        } else {
            // Role tidak dikenal atau tidak punya akses dashboard
            header('Location: index.php?page=login&error=unauthorized');
            exit;
        }
        break;
    
    // --- Routing untuk Halaman Publik/Pengunjung ---
    // Halaman masyarakat (ambil antrian, survei, terima kasih) dihapus

    case 'cetak_antrian':
        // Halaman untuk menampilkan struk antrian yang bisa dicetak
        // File views/cetak_antrian.php harus berada di folder views/
        require 'views/cetak_antrian.php';
        break;

    default:
        // Halaman default yang ditampilkan jika parameter 'page' tidak ditemukan atau tidak ada
        require 'views/auth/login.php'; // Asumsi Anda punya views/landing.php
}
?>