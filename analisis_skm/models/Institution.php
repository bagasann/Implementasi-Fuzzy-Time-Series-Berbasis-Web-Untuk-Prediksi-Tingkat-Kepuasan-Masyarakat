<?php
require_once __DIR__ . '/../config/db.php';

class Institution {
    public static function getAll() {
        global $conn;
        $data = [];
        $q = $conn->query("SELECT * FROM institutions ORDER BY name");
        while ($row = $q->fetch_assoc()) $data[] = $row;
        return $data;
    }

    public static function getNameById($id) {
        global $conn;
        $stmt = $conn->prepare("SELECT name FROM institutions WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) return $row['name'];
        return '';
    }
}