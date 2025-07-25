<aside class="sidebar">
    <div class="sidebar-logo">
        <img src="../assets/images/logo-mpp.png" alt="Logo MPP" style="height:48px;display:block;margin:0 auto 12px auto;">
    </div>
    <nav>
        <ul>
            <li><a href="/analisis_skm/views/operator/dashboard.php" class="<?= (isset($active_menu) && $active_menu=='dashboard') ? 'active' : '' ?>"><i class="fa fa-home"></i> Dashboard</a></li>
            <li><a href="/analisis_skm/views/operator/survey_data.php" class="<?= (isset($active_menu) && $active_menu=='survey_data') ? 'active' : '' ?>"><i class="fa fa-chart-bar"></i> Kelola Data Survei</a></li>
            <li><a href="/analisis_skm/index.php?page=logout"><i class="fa fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </nav>
    <style>
        .sidebar { width:220px; background:#357ae8; color:#fff; min-height:100vh; position:fixed; left:0; top:0; box-shadow:2px 0 8px rgba(0,0,0,0.06); }
        .sidebar-logo { text-align:center; padding:24px 0 12px 0; }
        .sidebar nav ul { list-style:none; padding:0; margin:0; }
        .sidebar nav ul li { margin:0; }
        .sidebar nav ul li a { display:flex; align-items:center; gap:12px; color:#fff; text-decoration:none; padding:14px 24px; font-size:1.08em; transition:background 0.2s; border-left:4px solid transparent; }
        .sidebar nav ul li a.active { background:#285bb5; font-weight:bold; border-left:4px solid #ffc107; }
        .sidebar nav ul li a:hover { background:#285bb5; }
        .sidebar i { font-size:1.2em; }
        @media (max-width: 700px) { .sidebar { width:100vw; min-height:auto; position:relative; } }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</aside> 