<?php
require_once __DIR__ . '/../models/User.php';

class AuthController {
    public function login($username, $password) {
        $user = User::findByUsername($username);
        if ($user && password_verify($password, $user['password'])) {
            // Gate operator login by approval_status if the column exists
            if (isset($user['role']) && $user['role'] === 'operator') {
                // Jika kolom approval_status ada dan belum approved, tolak login
                if (array_key_exists('approval_status', $user) && $user['approval_status'] !== 'approved') {
                    return 'Akun Anda belum disetujui admin. Status saat ini: ' . ($user['approval_status'] ?: 'pending');
                }
            }

            $_SESSION['user'] = $user;

            if ($user['role'] === 'admin') {
                header('Location: index.php?page=dashboard');
            } elseif ($user['role'] === 'operator') {
                header('Location: views/operator/dashboard.php');
            } else {
                header('Location: index.php?page=dashboard');
            }
            exit;
        } else {
            return 'Username atau password salah';
        }
    }
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['user']);
        session_destroy();
        header('Location: index.php?page=login');
        exit;
    }
    public function registerAdmin($name, $username, $password, $password2) {
        if ($password !== $password2) {
            return 'Konfirmasi password tidak cocok';
        }
        if (User::findByUsername($username)) {
            return 'Username sudah terdaftar';
        }
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $result = User::insertAdmin($name, $username, $hash);
        if ($result) {
            return true;
        } else {
            return 'Gagal menyimpan data';
        }
    }
    public function registerOperator($name, $nip, $alamat, $no_hp, $username, $password, $password2, $institution_id, $id_card_path = null, $id_card_type = null) {
        if ($password !== $password2) {
            return 'Konfirmasi password tidak cocok';
        }
        if (User::findByUsername($username)) {
            return 'Username sudah terdaftar';
        }
        // Masukkan sebagai operator dengan status pending dan simpan path kartu identitas jika ada
        $result = User::insertOperatorWithMeta(
            $name,
            $nip,
            $alamat,
            $no_hp,
            $username,
            $password, // raw password, model akan hash
            $institution_id,
            'pending',
            $id_card_path,
            $id_card_type
        );
        if ($result) {
            return true;
        } else {
            return 'Gagal menyimpan data';
        }
    }
}