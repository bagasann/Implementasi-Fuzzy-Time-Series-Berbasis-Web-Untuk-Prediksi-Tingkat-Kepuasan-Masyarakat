<?php
// models/Survey.php

require_once __DIR__ . '/../config/db.php';

class Survey {

    // Ambil jawaban mentah per unsur (Q1-Q9) untuk 1 survei
    public static function getRawAnswers($survey_id) {
        global $conn;
        $answers = array_fill(1, 9, ''); // Default kosong untuk Q1-Q9
        $stmt = $conn->prepare("SELECT indicator_id, answer FROM survey_results WHERE survey_id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $survey_id);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $idx = (int)$row['indicator_id'];
                if ($idx >= 1 && $idx <= 9) {
                    $answers[$idx] = $row['answer'];
                }
            }
            $stmt->close();
        }
        return $answers;
    }
    // ...existing code...

    // Fungsi untuk menghitung grade Fuzzy 
    public static function fuzzyGrade($nilai) {
        $rendah = ($nilai <= 2.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? (2.10 - $nilai) / 0.10 : 0);
        $sedang = ($nilai >= 2.10 && $nilai <= 3.00) ? 1 : (($nilai > 2.00 && $nilai < 2.10) ? ($nilai - 2.00) / 0.10 : (($nilai > 3.00 && $nilai < 3.10) ? (3.10 - $nilai) / 0.10 : 0));
        $tinggi = ($nilai >= 3.10) ? 1 : (($nilai > 3.00 && $nilai < 3.10) ? ($nilai - 3.00) / 0.10 : 0);
        $max = max($rendah, $sedang, $tinggi);
        if ($max == $tinggi) return 'A';
        if ($max == $sedang) return 'B';
        return 'C';
    }

    public static function create($institution_id, $answers) {
        global $conn;
        $conn->begin_transaction();
        try {
            // Hitung nilai IKM (rata-rata dari semua jawaban)
            $total_answer = 0;
            foreach ($answers as $answer) {
                $total_answer += $answer;
            }
            $nilai = $total_answer / count($answers);

            // Tentukan grade berdasarkan nilai IKM menggunakan fungsi fuzzyGrade
            $grade = self::fuzzyGrade($nilai);

            $stmt = $conn->prepare("INSERT INTO surveys (institution_id, nilai, grade) VALUES (?, ?, ?)");
            if (!$stmt) {
                throw new mysqli_sql_exception('Prepare failed (create survey): ' . $conn->error);
            }
            $stmt->bind_param("ids", $institution_id, $nilai, $grade);
            $stmt->execute();
            $survey_id = $stmt->insert_id;
            $stmt->close();

            // Simpan hasil detail survei
                $stmt_result = $conn->prepare("INSERT INTO survey_results (survey_id, indicator_id, answer) VALUES (?, ?, ?)");
            if (!$stmt_result) {
                throw new mysqli_sql_exception('Prepare failed (create survey results): ' . $conn->error);
            }
                foreach ($answers as $indicator_id => $answer) {
                    $stmt_result->bind_param("iii", $survey_id, $indicator_id, $answer);
                $stmt_result->execute();
            }
            $stmt_result->close();

            $conn->commit();
            return true;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            error_log("Error creating survey: " . $e->getMessage());
            return false;
        }
    }

    public static function getAllSurveysFiltered($year = null, $month = null, $institutionId = null) {
        global $conn;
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

        $sql = "SELECT
                    surveys.id,
                    surveys.institution_id,
                    surveys.created_at,
                    surveys.nilai,
                    surveys.grade
                FROM surveys
                WHERE $where_clause
                ORDER BY surveys.institution_id ASC, surveys.created_at DESC";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Prepare failed (getAllSurveysFiltered): " . $conn->error);
            return [];
        }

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

    // saveSurvey ini sepertinya duplikasi dari create, saya sarankan pakai create saja
    // public static function saveSurvey($data, $institution_id = 1) { ... }

    public static function getAdminStats() {
        global $conn;
        $stats = [
            'total_survei' => 0,
            'total_instansi' => 0,
            'responden_hari_ini' => 0
        ];

        $stmt = $conn->prepare("SELECT COUNT(*) as jml FROM surveys");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_survei'] = $result->fetch_assoc()['jml'] ?? 0;
        $stmt->close();

        $stmt = $conn->prepare("SELECT COUNT(*) as jml FROM institutions");
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_instansi'] = $result->fetch_assoc()['jml'] ?? 0;
        $stmt->close();

        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT COUNT(*) as jml FROM surveys WHERE DATE(created_at) = ?");
        $stmt->bind_param('s', $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['responden_hari_ini'] = $result->fetch_assoc()['jml'] ?? 0;
        $stmt->close();

        return $stats;
    }

    public static function getRekapPerInstansi() {
        global $conn;
        $data = [];
        $stmt = $conn->prepare("SELECT institutions.name, COUNT(surveys.id) as jumlah FROM institutions LEFT JOIN surveys ON surveys.institution_id = institutions.id GROUP BY institutions.id");
        if (!$stmt) {
            error_log("Prepare failed (getRekapPerInstansi): " . $conn->error);
            return [];
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }

    public static function getSurveiPerBulan($tahun, $instansi_id = null) {
        global $conn;
        $data = [];
        $sql = "SELECT MONTH(created_at) as bulan, COUNT(*) as jumlah FROM surveys WHERE YEAR(created_at) = ?";
        $types = "i";
        $params = [$tahun];
        
        if ($instansi_id) {
            $sql .= " AND institution_id = ?";
            $types .= "i";
            $params[] = $instansi_id;
        }
        $sql .= " GROUP BY bulan";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Prepare failed (getSurveiPerBulan): " . $conn->error);
            return [];
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $data[(int)$row['bulan']] = (int)$row['jumlah'];
        }
        $stmt->close();
        return $data;
    }

    public static function getSurveiPerInstansi($tahun, $bulan = null, $instansi_id = null) {
        global $conn;
        $data = [];
        $sql = "SELECT institution_id, COUNT(*) as jumlah FROM surveys WHERE YEAR(created_at) = ?";
        $types = "i";
        $params = [$tahun];
        
        if ($bulan) {
            $sql .= " AND MONTH(created_at) = ?";
            $types .= "i";
            $params[] = $bulan;
        }
        if ($instansi_id) {
            $sql .= " AND institution_id = ?";
            $types .= "i";
            $params[] = $instansi_id;
        }
        $sql .= " GROUP BY institution_id";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Prepare failed (getSurveiPerInstansi): " . $conn->error);
            return [];
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $data[$row['institution_id']] = (int)$row['jumlah'];
        }
        $stmt->close();
        return $data;
    }

    public static function getIKMPerInstansi($tahun, $bulan = null) {
        global $conn;
        $data = [];
        $sql = "SELECT institution_id, AVG(survey_results.answer) as nilai_ikm FROM surveys JOIN survey_results ON surveys.id = survey_results.survey_id WHERE YEAR(surveys.created_at) = ?";
        $types = "i";
        $params = [$tahun];

        if ($bulan) {
            $sql .= " AND MONTH(surveys.created_at) = ?";
            $types .= "i";
            $params[] = $bulan;
        }
        $sql .= " GROUP BY institution_id";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Prepare failed (getIKMPerInstansi): " . $conn->error);
            return [];
        }
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $data[$row['institution_id']] = round($row['nilai_ikm'],2);
        }
        $stmt->close();
        return $data;
    }

    public static function getByInstitution($institution_id) {
        global $conn;
        $data = [];
        // Perhatikan penggunaan GROUP_CONCAT, jika datanya terlalu besar bisa masalah
        $stmt = $conn->prepare("SELECT s.id, s.created_at, s.nilai, s.grade, GROUP_CONCAT(CONCAT('Q',sr.question_id,':',sr.answer) ORDER BY sr.question_id SEPARATOR ', ') as answers FROM surveys s JOIN survey_results sr ON s.id=sr.survey_id WHERE s.institution_id=? GROUP BY s.id ORDER BY s.created_at DESC");
        if (!$stmt) {
            error_log("Prepare failed (getByInstitution): " . $conn->error);
            return [];
        }
        $stmt->bind_param('i', $institution_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }

    public static function getOperatorStats($institution_id) {
        global $conn;
        $stats = [
            'total_survei' => 0,
            'responden_hari_ini' => 0
        ];

        // Total survei untuk instansi ini
        $stmt = $conn->prepare("SELECT COUNT(*) as jml FROM surveys WHERE institution_id = ?");
        if (!$stmt) {
            error_log("Prepare failed (getOperatorStats total_survei): " . $conn->error);
            return $stats;
        }
        $stmt->bind_param('i', $institution_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['total_survei'] = $result->fetch_assoc()['jml'] ?? 0;
        $stmt->close();

        // Responden hari ini untuk instansi ini
        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT COUNT(*) as jml FROM surveys WHERE institution_id = ? AND DATE(created_at) = ?");
        if (!$stmt) {
            error_log("Prepare failed (getOperatorStats responden_hari_ini): " . $conn->error);
            return $stats;
        }
        $stmt->bind_param('is', $institution_id, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $stats['responden_hari_ini'] = $result->fetch_assoc()['jml'] ?? 0;
        $stmt->close();

        return $stats;
    }

    // Fungsi getRekapHarian ini sepertinya untuk rekap per tanggal, bukan per jam hari ini
    // Jika Anda ingin rekap per jam hari ini, fungsi ini perlu disesuaikan.
    public static function getRekapHarian($institution_id) {
        global $conn;
        $data = [];
        $stmt = $conn->prepare(
            "SELECT DATE(created_at) as tanggal, COUNT(*) as jumlah
             FROM surveys
             WHERE institution_id = ?
             GROUP BY DATE(created_at)
             ORDER BY tanggal DESC"
        );
        if (!$stmt) {
            error_log("Prepare failed (getRekapHarian): " . $conn->error);
            return [];
        }
        $stmt->bind_param('i', $institution_id);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }
}