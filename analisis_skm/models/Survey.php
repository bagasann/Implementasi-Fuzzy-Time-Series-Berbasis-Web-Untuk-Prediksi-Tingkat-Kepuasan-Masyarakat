<?php
require_once __DIR__ . '/../config/db.php';
class Survey {

    public static function getAllSurveysFiltered($year = null, $month = null, $institutionId = null) {
        global $conn; // Mengakses koneksi database global
        $data = [];

        $where_conditions = ["1=1"];
        $params = [];
        $types = "";

        if ($year) {
            $where_conditions[] = "YEAR(surveys.created_at) = ?";
            $params[] = $year;
            $types .= "i";
        }
        if ($month) {
            $where_conditions[] = "MONTH(surveys.created_at) = ?";
            $params[] = $month;
            $types .= "i";
        }
        if ($institutionId) {
            $where_conditions[] = "surveys.institution_id = ?";
            $params[] = $institutionId;
            $types .= "i";
        }

        $where_clause = implode(" AND ", $where_conditions);

        // Ambil semua kolom yang relevan
        $sql = "SELECT
                    surveys.id,
                    surveys.institution_id,
                    surveys.created_at,
                    surveys.service_type,
                    surveys.satisfaction_level,
                    surveys.feedback,
                    surveys.identity_number
                FROM surveys
                WHERE $where_clause
                ORDER BY surveys.created_at DESC";

        $stmt = $conn->prepare($sql);

        if ($types) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }

        $stmt->close();
        return $data;
    }
    public static function saveSurvey($data, $institution_id = 1) {
        global $conn;
        $conn->query("INSERT INTO surveys (institution_id) VALUES ($institution_id)");
        $survey_id = $conn->insert_id;
        $total = 0;
        $count = 0;
        file_put_contents(__DIR__.'/../debug_survey.txt', "DATA: ".print_r($data,1)."\n", FILE_APPEND);
        foreach ($data as $q => $ans) {
            if (strpos($q, 'q') !== 0) continue; // hanya proses field q1, q2, dst
            $question_id = (int)substr($q, 1); // q1 -> 1, q2 -> 2
            $stmt = $conn->prepare('INSERT INTO survey_results (survey_id, question_id, answer) VALUES (?, ?, ?)');
            $stmt->bind_param('iii', $survey_id, $question_id, $ans);
            $ok = $stmt->execute();
            file_put_contents(__DIR__.'/../debug_survey.txt', "INSERT: survey_id=$survey_id, question_id=$question_id, ans=$ans, OK=".($ok?1:0).", ERR={$stmt->error}\n", FILE_APPEND);
            $total += (float)$ans;
            $count++;
        }
        // Hitung rata-rata nilai survei
        $nilai = $count > 0 ? round($total / $count, 2) : 0;
        // Fuzzy grade
        $grade = 'C';
        if ($nilai >= 3.10) {
            $grade = 'A';
        } else if ($nilai >= 2.10) {
            $grade = 'B';
        } // else tetap C
        // Update surveys dengan nilai dan grade
        $stmt = $conn->prepare('UPDATE surveys SET nilai=?, grade=? WHERE id=?');
        $stmt->bind_param('dsi', $nilai, $grade, $survey_id);
        $stmt->execute();
        return true;
    }

    public static function getAdminStats() {
        global $conn;
        // Total survei
        $total_survei = $conn->query("SELECT COUNT(*) as jml FROM surveys")->fetch_assoc()['jml'];
        // Total instansi
        $total_instansi = $conn->query("SELECT COUNT(*) as jml FROM institutions")->fetch_assoc()['jml'];
        // Responden hari ini
        $today = date('Y-m-d');
        $responden_hari_ini = $conn->query("SELECT COUNT(*) as jml FROM surveys WHERE DATE(created_at) = '$today'")->fetch_assoc()['jml'];
        return [
            'total_survei' => $total_survei,
            'total_instansi' => $total_instansi,
            'responden_hari_ini' => $responden_hari_ini
        ];
    }

    public static function getRekapPerInstansi() {
        global $conn;
        $data = [];
        $q = $conn->query("SELECT institutions.name, COUNT(surveys.id) as jumlah
                           FROM institutions
                           LEFT JOIN surveys ON surveys.institution_id = institutions.id
                           GROUP BY institutions.id");
        while ($row = $q->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }

    public static function getSurveiPerBulan($tahun, $instansi_id = null) {
        global $conn;
        $data = [];
        $where = "WHERE YEAR(created_at) = '".$conn->real_escape_string($tahun)."'";
        if ($instansi_id) $where .= " AND institution_id = ".intval($instansi_id);
        $q = $conn->query("SELECT MONTH(created_at) as bulan, COUNT(*) as jumlah FROM surveys $where GROUP BY bulan");
        while ($row = $q->fetch_assoc()) {
            $data[(int)$row['bulan']] = (int)$row['jumlah'];
        }
        return $data;
    }

    public static function getSurveiPerInstansi($tahun, $bulan = null, $instansi_id = null) {
        global $conn;
        $data = [];
        $where = "WHERE YEAR(created_at) = '".$conn->real_escape_string($tahun)."'";
        if ($bulan) $where .= " AND MONTH(created_at) = ".intval($bulan);
        if ($instansi_id) $where .= " AND institution_id = ".intval($instansi_id);
        $q = $conn->query("SELECT institution_id, COUNT(*) as jumlah FROM surveys $where GROUP BY institution_id");
        while ($row = $q->fetch_assoc()) {
            $data[$row['institution_id']] = (int)$row['jumlah'];
        }
        return $data;
    }

    public static function getIKMPerInstansi($tahun, $bulan = null) {
        global $conn;
        $data = [];
        $where = "WHERE YEAR(surveys.created_at) = '".$conn->real_escape_string($tahun)."'";
        if ($bulan) $where .= " AND MONTH(surveys.created_at) = ".intval($bulan);
        $q = $conn->query("SELECT institution_id, AVG(answer) as nilai_ikm FROM surveys JOIN survey_results ON surveys.id = survey_results.survey_id $where GROUP BY institution_id");
        while ($row = $q->fetch_assoc()) {
            $data[$row['institution_id']] = round($row['nilai_ikm'],2);
        }
        return $data;
    }

    public static function getByInstitution($institution_id) {
        global $conn;
        $data = [];
        $q = $conn->query("SELECT s.id, s.created_at, s.nilai, s.grade, GROUP_CONCAT(CONCAT('Q',sr.question_id,':',sr.answer) ORDER BY sr.question_id SEPARATOR ', ') as answers FROM surveys s JOIN survey_results sr ON s.id=sr.survey_id WHERE s.institution_id=".intval($institution_id)." GROUP BY s.id ORDER BY s.created_at DESC");
        while ($row = $q->fetch_assoc()) $data[] = $row;
        return $data;
    }

    public static function getOperatorStats($institution_id) {
        global $conn;
        $total_survei = $conn->query("SELECT COUNT(*) as jml FROM surveys WHERE institution_id = ".intval($institution_id))->fetch_assoc()['jml'];
        $today = date('Y-m-d');
        $responden_hari_ini = $conn->query("SELECT COUNT(*) as jml FROM surveys WHERE institution_id = ".intval($institution_id)." AND DATE(created_at) = '$today'")->fetch_assoc()['jml'];
        return [
            'total_survei' => $total_survei,
            'responden_hari_ini' => $responden_hari_ini
        ];
    }

    public static function getRekapHarian($institution_id) {
        global $conn;
        $data = [];
        $q = $conn->query(
            "SELECT DATE(created_at) as tanggal, COUNT(*) as jumlah
             FROM surveys
             WHERE institution_id = ".intval($institution_id)."
             GROUP BY DATE(created_at)
             ORDER BY tanggal DESC"
        );
        while ($row = $q->fetch_assoc()) $data[] = $row;
        return $data;
    }
} 