<?php
require_once __DIR__ . '/../config/db.php';
class User {
    public static function findByUsername($username) {
        global $conn;
        $stmt = $conn->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
    public static function insertAdmin($name, $username, $hash) {
        global $conn;
        $role = 'admin';
        $stmt = $conn->prepare('INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $name, $username, $hash, $role);
        return $stmt->execute();
    }
    public static function getAllOperators() {
        global $conn;
        $data = [];
        $q = $conn->query("SELECT users.*, institutions.name as instansi FROM users LEFT JOIN institutions ON users.institution_id = institutions.id WHERE role='operator'");
        while ($row = $q->fetch_assoc()) $data[] = $row;
        return $data;
    }
    public static function insertOperator($name, $nip, $alamat, $no_hp, $username, $password, $institution_id) {
        global $conn;
        $role = 'operator';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO users (name, nip, alamat, no_hp, username, password, role, institution_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssssi', $name, $nip, $alamat, $no_hp, $username, $hash, $role, $institution_id);
        return $stmt->execute();
    }

    public static function insertOperatorWithMeta($name, $nip, $alamat, $no_hp, $username, $password, $institution_id, $approval_status = 'pending', $id_card_path = null, $id_card_type = null) {
        global $conn;
        $role = 'operator';
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // Try with extended columns first
        $stmt = $conn->prepare('INSERT INTO users (name, nip, alamat, no_hp, username, password, role, institution_id, approval_status, id_card_path, id_card_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('sssssssisss', $name, $nip, $alamat, $no_hp, $username, $hash, $role, $institution_id, $approval_status, $id_card_path, $id_card_type);
            return $stmt->execute();
        }
        // Fallback for older schema without the extra columns
        error_log('insertOperatorWithMeta: extended columns not available, falling back. Error: ' . $conn->error);
        $stmt2 = $conn->prepare('INSERT INTO users (name, nip, alamat, no_hp, username, password, role, institution_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        if (!$stmt2) {
            error_log('Prepare failed (insertOperatorWithMeta fallback): ' . $conn->error);
            return false;
        }
        $stmt2->bind_param('sssssssi', $name, $nip, $alamat, $no_hp, $username, $hash, $role, $institution_id);
        return $stmt2->execute();
    }
    public static function updateOperator($id, $name, $nip, $alamat, $no_hp, $username, $password, $institution_id) {
        global $conn;
        if ($password && strlen($password) > 0) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('UPDATE users SET name=?, nip=?, alamat=?, no_hp=?, username=?, password=?, institution_id=? WHERE id=? AND role="operator"');
            $stmt->bind_param('ssssssii', $name, $nip, $alamat, $no_hp, $username, $hash, $institution_id, $id);
        } else {
            $stmt = $conn->prepare('UPDATE users SET name=?, nip=?, alamat=?, no_hp=?, username=?, institution_id=? WHERE id=? AND role="operator"');
            $stmt->bind_param('ssssiii', $name, $nip, $alamat, $no_hp, $username, $institution_id, $id);
        }
        return $stmt->execute();
    }
    public static function deleteOperator($id) {
    global $conn;
    $stmt = $conn->prepare('DELETE FROM users WHERE id=? AND role="operator"');

    if ($stmt === false) {
        // Ini akan menunjukkan error jika prepare query gagal (misal: syntax salah)
        error_log("Prepare statement failed: " . $conn->error);
        return false;
    }

    $stmt->bind_param('i', $id);
    $success = $stmt->execute();

    if ($success === false) {
        // Ini akan menangkap error eksekusi query (misal: foreign key constraint, permission)
        error_log("Execute statement failed for ID " . $id . ": " . $stmt->error);
    }

    // Tambahkan ini untuk melihat nilai kembalian langsung di browser (setelah mengaktifkan display_errors)
    echo "DEBUG: User::deleteOperator() returned "; var_dump($success);
    echo "DEBUG: Statement error: " . $stmt->error . "<br>";
    echo "DEBUG: Connection error: " . $conn->error . "<br>"; // Cek error koneksi juga

    return $success;
}
    public static function getOperatorById($id) {
        global $conn;
        $stmt = $conn->prepare('SELECT * FROM users WHERE id=? AND role="operator"');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public static function setOperatorApproval($id, $status) {
        global $conn;
        $stmt = $conn->prepare('UPDATE users SET approval_status=? WHERE id=? AND role="operator"');
        if (!$stmt) {
            error_log('Prepare failed (setOperatorApproval): ' . $conn->error);
            return false;
        }
        $stmt->bind_param('si', $status, $id);
        return $stmt->execute();
    }
} 