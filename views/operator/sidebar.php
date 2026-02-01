<aside class="sidebar">
    <div class="sidebar-logo">
        <img src="../../assets/images/capture.png" alt="Logo MPP" style="height:120px;display:block;margin:0 auto 12px auto;">
    </div>
    <nav>
        <ul>
            <li><a href="/analisis_skm/views/operator/dashboard.php" class="<?= (isset($active_menu) && $active_menu=='dashboard') ? 'active' : '' ?>"><i class="fa fa-home"></i> Dashboard</a></li>
            <li><a href="/analisis_skm/views/operator/survey_data.php" class="<?= (isset($active_menu) && $active_menu=='survey_data') ? 'active' : '' ?>"><i class="fa fa-chart-bar"></i> Kelola Data Survei</a></li>
            <li><a href="/analisis_skm/index.php?page=logout" id="logoutBtn"><i class="fa fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>
</aside>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var logoutBtn = document.getElementById('logoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Yakin ingin logout?',
                text: 'Anda akan keluar dari sesi operator.',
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
</aside>