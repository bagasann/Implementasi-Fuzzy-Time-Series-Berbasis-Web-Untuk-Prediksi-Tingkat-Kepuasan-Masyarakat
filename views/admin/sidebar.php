<?php
// views/admin/sidebar.php
// FILE INI HANYA BERISI KONTEN SIDEBAR
$page = isset($_GET['sub']) ? $_GET['sub'] : 'dashboard'; // Mengambil 'sub' dari URL untuk highlight menu
function activeMenu($menu, $page) { return $menu == $page ? 'sidebar-active' : ''; }
?>

<div class="sidebar-admin" id="adminSidebar">
    
    <div class="sidebar-admin-header">
        <img src="assets/images/admin-logo.jpg" alt="Admin Logo" class="admin-logo">
        <div class="admin-panel-title">ADMIN PANEL</div>
    </div>
   
    <nav class="sidebar-nav">
        <a href="index.php?page=dashboard&sub=dashboard" class="<?=activeMenu('dashboard',$page)?>"><i class="fa fa-tachometer-alt"></i> <span>Dashboard</span></a>
        <a href="index.php?page=dashboard&sub=ikm" class="<?=activeMenu('ikm',$page)?>"><i class="fa fa-chart-bar"></i> <span>Hasil IKM</span></a>
        <a href="index.php?page=dashboard&sub=instansi" class="<?=activeMenu('instansi',$page)?>"><i class="fa fa-building"></i> <span>Data Survei</span></a>
        <a href="index.php?page=dashboard&sub=operator" class="<?=activeMenu('operator',$page)?>"><i class="fa fa-user-cog"></i> <span>Kelola Petugas Loket</span></a>
        <a href="index.php?page=dashboard&sub=unsur" class="<?=activeMenu('unsur',$page)?>"><i class="fa fa-list-alt"></i> <span>Unsur IKM</span></a>
        <a href="index.php?page=dashboard&sub=fuzzy" class="<?=activeMenu('fuzzy',$page)?>"><i class="fa fa-brain"></i> <span>Prediksi IKM</span></a>
        <a href="index.php?page=dashboard&sub=upload_survey" class="<?=activeMenu('upload_survey',$page)?>"><i class="fa fa-file-excel"></i> <span>Upload Data Survei</span></a>
    </nav>
     <button class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>
    <a href="index.php?page=logout" class="sidebar-logout" id="logoutBtn"><i class="fa fa-sign-out-alt"></i> <span>Logout</span></a>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Yakin ingin logout?',
                text: 'Anda akan keluar dari sesi admin.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Logout',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = logoutBtn.getAttribute('href');
                }
            });
        });
    }
});
</script>
</div>