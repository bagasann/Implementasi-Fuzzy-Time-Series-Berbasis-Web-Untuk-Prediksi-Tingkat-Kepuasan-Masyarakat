<?php

require_once __DIR__ . '/../../config/db.php'; 

$sub = $_GET['sub'] ?? 'dashboard'; 

$totalSurveys = 0; 
$todayRespondents = 0; 
$totalInstitutions = 0; 
$todaySurveyList = []; // NEW: Array untuk menyimpan daftar survei hari ini
                // Removed misplaced </div> tag
    try {
        // 1. Query untuk mendapatkan jumlah total survei
        $queryTotalSurveys = "SELECT COUNT(id) AS total_surveys FROM surveys";
        $resultTotalSurveys = mysqli_query($conn, $queryTotalSurveys); 
        if ($resultTotalSurveys) {
            $rowTotalSurveys = mysqli_fetch_assoc($resultTotalSurveys); 
            $totalSurveys = $rowTotalSurveys['total_surveys'];
        } 

        // 2. Query untuk mendapatkan jumlah responden hari ini
        $todayDate = date('Y-m-d'); 
        $queryTodayRespondents = "SELECT COUNT(id) AS today_respondents FROM surveys WHERE DATE(created_at) = '$todayDate'";
        $resultTodayRespondents = mysqli_query($conn, $queryTodayRespondents);
        if ($resultTodayRespondents) {
            $rowTodayRespondents = mysqli_fetch_assoc($resultTodayRespondents);
            $todayRespondents = $rowTodayRespondents['today_respondents'];
        } 

        // 3. Query untuk mendapatkan jumlah total instansi
        $queryTotalInstitutions = "SELECT COUNT(id) AS total_institutions FROM institutions";
        $resultTotalInstitutions = mysqli_query($conn, $queryTotalInstitutions);
        if ($resultTotalInstitutions) {
            $rowTotalInstitutions = mysqli_fetch_assoc($resultTotalInstitutions);
            $totalInstitutions = $rowTotalInstitutions['total_institutions'];
        } 

        // ...existing code...

    } catch (Throwable $e) { 
    }

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php
        switch ($sub) {
            case 'ikm':
                echo 'IKM Keseluruhan - SKM MPP Kota Bandung';
                break;
            case 'instansi':
                echo 'Data Survei - SKM MPP Kota Bandung';
                break;
            case 'operator':
                echo 'Manajemen Operator - SKM MPP Kota Bandung';
                break;
            case 'unsur':
                echo 'Unsur IKM - SKM MPP Kota Bandung';
                break;
            case 'fuzzy':
                echo 'Prediksi IKM - SKM MPP Kota Bandung';
                break;
            case 'upload_survey':
                echo 'Upload Survei - SKM MPP Kota Bandung';
                break;
            default:
                echo 'Dashboard Admin - SKM MPP Kota Bandung';
        }
        ?>
    </title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main">
        
        <?php
        if ($sub == 'dashboard') {
            ?>
            <div class="content-container">
                <img src="assets/images/mpp-removebg-preview.png" alt="logo" style="width: 10%; height: auto; display: block; margin: 0 auto;">
                
                <div class="avg-summary"> 
                    <div class="dashboard-cards-grid">
                        
                        <div class="dashboard-card-item card-blue" >
                            <div class="dashboard-card-label" style="color: white;">Total Survei</div>
                            <div class="dashboard-card-value" style="color: white;"><?php echo $totalSurveys; ?></div>
                        </div>

                        

                        <div class="dashboard-card-item card-yellow" >
                            <div class="dashboard-card-label">Total Instansi</div>
                            <div class="dashboard-card-value"><?php echo $totalInstitutions; ?></div>
                        </div>




                    </div>

                <!-- TABEL DAFTAR UPLOAD SURVEI TERBARU DIHAPUS SESUAI PERMINTAAN -->

                <!-- HIGHLIGHT INSTANSI -->
                <?php
                require_once __DIR__ . '/../../models/Survey.php';
                require_once __DIR__ . '/../../models/Institution.php';
                $rekap = Survey::getRekapPerInstansi();
                $tahun = date('Y');
                $ikmPerInstansi = Survey::getIKMPerInstansi($tahun);
                $maxJumlah = 0; $maxInstansi = '-';
                $minIKM = null; $maxIKM = null; $instansiMaxIKM = '-'; $instansiMinIKM = '-';
                foreach ($rekap as $row) {
                    if ($row['jumlah'] > $maxJumlah) {
                        $maxJumlah = $row['jumlah'];
                        $maxInstansi = $row['name'];
                    }
                }
                foreach ($ikmPerInstansi as $id => $ikm) {
                    if ($maxIKM === null || $ikm > $maxIKM) {
                        $maxIKM = $ikm;
                        $instansiMaxIKM = Institution::getNameById($id);
                    }
                    if ($minIKM === null || $ikm < $minIKM) {
                        $minIKM = $ikm;
                        $instansiMinIKM = Institution::getNameById($id);
                    }
                }
                ?>
                <div class="dashboard-section" style="margin-top:36px; display:flex; flex-wrap:wrap; justify-content:center; align-items:stretch; gap:28px;">
                    <div class="highlight-box" style="flex:1 1 300px; min-width:260px; max-width:350px; background:linear-gradient(120deg,#e3f2fd 70%,#bbdefb); box-shadow:0 2px 12px #e3e3e3; padding:28px 24px 24px 24px; border-radius:16px; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; min-height:180px;">
                        <div style="font-size:1.13em; color:#1976d2; font-weight:700; letter-spacing:0.01em; margin-bottom:8px; text-align:center; width:100%;">Instansi dengan Survei Terbanyak</div>
                        <div style="font-size:2.1em; font-weight:bold; color:#1976d2; text-shadow:0 1px 0 #fff; margin-bottom:6px; text-align:center; width:100%;"> <?php echo $maxInstansi; ?> </div>
                        <div style="font-size:1.18em; color:#333; text-align:center; width:100%;">Jumlah: <b><?php echo $maxJumlah; ?></b></div>
                    </div>
                    <div class="highlight-box" style="flex:1 1 300px; min-width:260px; max-width:350px; background:linear-gradient(120deg,#fffde7 70%,#fff9c4); box-shadow:0 2px 12px #e3e3e3; padding:28px 24px 24px 24px; border-radius:16px; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; min-height:180px;">
                        <div style="font-size:1.13em; color:#fbc02d; font-weight:700; letter-spacing:0.01em; margin-bottom:8px; text-align:center; width:100%;">Instansi dengan IKM Tertinggi</div>
                        <div style="font-size:2.1em; font-weight:bold; color:#fbc02d; text-shadow:0 1px 0 #fff; margin-bottom:6px; text-align:center; width:100%;"> <?php echo $instansiMaxIKM; ?> </div>
                        <div style="font-size:1.18em; color:#333; text-align:center; width:100%;">IKM: <b><?php echo $maxIKM !== null ? $maxIKM : '-'; ?></b></div>
                    </div>
                    <div class="highlight-box" style="flex:1 1 300px; min-width:260px; max-width:350px; background:linear-gradient(120deg,#ffebee 70%,#ffcdd2); box-shadow:0 2px 12px #e3e3e3; padding:28px 24px 24px 24px; border-radius:16px; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; min-height:180px;">
                        <div style="font-size:1.13em; color:#d32f2f; font-weight:700; letter-spacing:0.01em; margin-bottom:8px; text-align:center; width:100%;">Instansi dengan IKM Terendah</div>
                        <div style="font-size:2.1em; font-weight:bold; color:#d32f2f; text-shadow:0 1px 0 #fff; margin-bottom:6px; text-align:center; width:100%;"> <?php echo $instansiMinIKM; ?> </div>
                        <div style="font-size:1.18em; color:#333; text-align:center; width:100%;">IKM: <b><?php echo $minIKM !== null ? $minIKM : '-'; ?></b></div>
                    </div>
                </div>

            
            <?php
        } elseif ($sub == 'ikm') {
            include __DIR__ . '/ikm.php';
        } elseif ($sub == 'instansi') {
            include __DIR__ . '/instansi.php';
        } elseif ($sub == 'operator') {
            include __DIR__ . '/operator.php';
        } elseif ($sub == 'unsur') {
            include __DIR__ . '/unsur.php';
           } elseif ($sub == 'fuzzy') {
            include __DIR__ . '/fuzzy.php';
        } elseif ($sub == 'upload_survey') {
            include __DIR__ . '/upload_survey.php';
        }
        ?>
    </div>


    <footer>
        <p style="text-align:center; margin:18px 0 8px 0; color:#888; font-size:0.98em; letter-spacing:0.01em;">&copy; <?php echo date('Y'); ?> SKM MPP Kota Bandung. All rights reserved.</p>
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
                });
            }
        });
    </script>
</body>
</html>