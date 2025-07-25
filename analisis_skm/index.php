<?php
session_start();
require_once __DIR__ . '/vendor/autoload.php'; 
// Jika user sudah login, langsung ke dashboard
if (
    isset($_SESSION['user']) &&
    (
        !isset($_GET['page']) ||
        $_GET['page'] == '' ||
        ($_GET['page'] == 'login' && count($_GET) == 1)
    )
) {
    header('Location: index.php?page=dashboard');
    exit;
}

// Jika belum login dan tidak ada page, tampilkan login
if (!isset($_SESSION['user']) && (!isset($_GET['page']) || $_GET['page'] == '' || $_GET['page'] == 'login')) {
    require 'views/auth/login.php';
    exit;
}

$page = isset($_GET['page']) ? $_GET['page'] : 'home';

switch ($page) {
    case 'login':
        require 'views/auth/login.php';
        break;
    case 'register':
        require 'views/auth/register.php';
        break;
    case 'register_petugas':
        require 'views/auth/register_petugas.php';
        break;
    case 'logout':
        require 'controllers/AuthController.php';
        $auth = new AuthController();
        $auth->logout();
        break;
    case 'dashboard':
        if (!isset($_SESSION['user'])) header('Location: index.php');
        $role = $_SESSION['user']['role'];
        if ($role == 'admin') {
            // HANYA MEMUAT LAYOUT UTAMA DASHBOARD ADMIN
            // Logika switch ($sub) DIPINDAHKAN ke views/admin/dashboard.php
            require 'views/admin/dashboard.php';
        } else if ($role == 'operator') {
            require 'views/operator/dashboard.php';
        }
        break;
    
    
        case 'survey':
        require 'views/survey/form.php';
        break;
    case 'ambil_antrian':
        require 'views/ambil_antrian.php';
        break;
    default:
        require 'views/landing.php';
} 