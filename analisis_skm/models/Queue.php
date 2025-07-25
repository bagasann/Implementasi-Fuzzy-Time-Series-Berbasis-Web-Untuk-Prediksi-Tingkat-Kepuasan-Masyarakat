<?php
require_once __DIR__ . '/../config/db.php';
class Queue {
    // Tambah antrian baru
    public static function addQueue($institution_id, $name) {
        global $conn;
        $today = date('Y-m-d');
        // Ambil nomor antrian terakhir hari ini untuk instansi
        $stmt = $conn->prepare("SELECT MAX(no_antrian) as max_no FROM queues WHERE institution_id=? AND DATE(created_at)=?");
        $stmt->bind_param('is', $institution_id, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $max_no = 0;
        if ($row = $result->fetch_assoc()) {
            $max_no = (int)$row['max_no'];
        }
        $no_antrian = $max_no + 1;
        // Insert antrian baru
        if ($name === null) $name = '';
        $stmt = $conn->prepare("INSERT INTO queues (institution_id, name, no_antrian, status, created_at) VALUES (?, ?, ?, 'belum_selesai', NOW())");
        if (!$stmt) {
            die('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param('isi', $institution_id, $name, $no_antrian);
        $stmt->execute();
        return $no_antrian;
    }
    // Ambil daftar antrian hari ini untuk instansi
    public static function getTodayQueuesByInstansi($institution_id) {
        global $conn;
        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT * FROM queues WHERE institution_id=? AND DATE(created_at)=? ORDER BY no_antrian ASC");
        $stmt->bind_param('is', $institution_id, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) $data[] = $row;
        return $data;
    }
    // Ambil nomor antrian terakhir hari ini untuk instansi
    public static function getLastQueueNumber($institution_id) {
        global $conn;
        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT MAX(no_antrian) as max_no FROM queues WHERE institution_id=? AND DATE(created_at)=?");
        $stmt->bind_param('is', $institution_id, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            return (int)$row['max_no'];
        }
        return 0;
    }
    public static function updateStatus($queue_id, $status = 'selesai') {
        global $conn;
        $stmt = $conn->prepare("UPDATE queues SET status=? WHERE id=?");
        $stmt->bind_param('si', $status, $queue_id);
        $stmt->execute();
        return $stmt->affected_rows > 0;
    }
    public static function getAntrian($institution_id) {
        global $conn;
        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT * FROM queues WHERE institution_id=? AND DATE(created_at)=? ORDER BY no_antrian ASC");
        $stmt->bind_param('is', $institution_id, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) $data[] = $row;
        return $data;
    }
} 