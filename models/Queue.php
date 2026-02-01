<?php
// models/Queue.php

require_once __DIR__ . '/../config/db.php';

class Queue {
    // Tambah antrian baru
    public static function addQueue($institution_id) {
        global $conn;
        $today = date('Y-m-d');

        // Ambil nomor antrian terakhir hari ini untuk instansi
        $stmt_max = $conn->prepare("SELECT MAX(no_antrian) as max_no FROM queues WHERE institution_id=? AND DATE(created_at)=?");
        if (!$stmt_max) {
            error_log("Prepare failed (addQueue max_no): " . $conn->error);
            return false;
        }
        $stmt_max->bind_param('is', $institution_id, $today);
        $stmt_max->execute();
        $result_max = $stmt_max->get_result();
        $max_no = 0;
        if ($row = $result_max->fetch_assoc()) {
            $max_no = (int)$row['max_no'];
        }
        $stmt_max->close();

        $no_antrian = $max_no + 1;



        $stmt_insert = $conn->prepare("INSERT INTO queues (institution_id, no_antrian, status, created_at) VALUES (?, ?, 'belum_selesai', NOW())");
        if (!$stmt_insert) {
            error_log('Prepare failed (addQueue insert): ' . $conn->error);
            return false;
        }
        $stmt_insert->bind_param('ii', $institution_id, $no_antrian);
        $success = $stmt_insert->execute();
        $stmt_insert->close();
        
        return $success ? $no_antrian : false;
    }

    // Ambil daftar antrian hari ini untuk instansi
    public static function getAntrianTodayByInstitution($institution_id) {
        global $conn;
        $today = date('Y-m-d');

        // --- DEBUGGING LOG ---
        error_log("DEBUG: getAntrianTodayByInstitution called with institution_id: " . $institution_id . " and today's date: " . $today);
        // --- END DEBUGGING LOG ---

        $stmt = $conn->prepare("SELECT * FROM queues WHERE institution_id=? AND DATE(created_at)=? ORDER BY no_antrian ASC");
        if (!$stmt) {
            error_log("Prepare failed (getAntrianTodayByInstitution): " . $conn->error);
            return [];
        }
        $stmt->bind_param('is', $institution_id, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();

        // --- DEBUGGING LOG ---
        error_log("DEBUG: getAntrianTodayByInstitution found " . count($data) . " records for institution_id: " . $institution_id . " and date: " . $today);
        // --- END DEBUGGING LOG ---

        return $data;
    }

    // Ambil nomor antrian terakhir hari ini untuk instansi
    public static function getLastQueueNumber($institution_id) {
        global $conn;
        $today = date('Y-m-d');
        $stmt = $conn->prepare("SELECT MAX(no_antrian) as max_no FROM queues WHERE institution_id=? AND DATE(created_at)=?");
        if (!$stmt) {
            error_log("Prepare failed (getLastQueueNumber): " . $conn->error);
            return 0;
        }
        $stmt->bind_param('is', $institution_id, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $max_no = 0;
        if ($row = $result->fetch_assoc()) {
            $max_no = (int)$row['max_no'];
        }
        $stmt->close();
        return $max_no;
    }

    // Update status antrian
    public static function updateStatus($queue_id, $status = 'selesai') {
        global $conn;
        $stmt = $conn->prepare("UPDATE queues SET status=? WHERE id=?");
        if (!$stmt) {
            error_log("Prepare failed (updateStatus): " . $conn->error);
            return false;
        }
        $stmt->bind_param('si', $status, $queue_id);
        $stmt->execute();
        $success = $stmt->affected_rows > 0;
        $stmt->close();
        return $success;
    }

    // Perlu fungsi untuk mengambil antrian by ID jika ada di QueueController
    public static function getAntrianById($id) {
        global $conn;
        $stmt = $conn->prepare("SELECT * FROM queues WHERE id = ?");
        if (!$stmt) {
            error_log("Prepare failed (getAntrianById): " . $conn->error);
            return null;
        }
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $queue = $result->fetch_assoc();
        $stmt->close();
        return $queue;
    }
}