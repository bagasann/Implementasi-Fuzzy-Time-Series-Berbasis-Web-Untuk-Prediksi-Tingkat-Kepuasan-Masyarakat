<?php
require_once __DIR__ . '/../models/User.php';

class AuthController {
    public function login($username, $password) {
        $user = User::findByUsername($username);
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user'] = $user;
            header('Location: index.php?page=dashboard');
            exit;
        } else {
            return 'Username atau password salah';
        }
    }
    public function logout() {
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
    public function registerOperator($name, $nip, $alamat, $no_hp, $username, $password, $password2, $institution_id) {
        if ($password !== $password2) {
            return 'Konfirmasi password tidak cocok';
        }
        if (User::findByUsername($username)) {
            return 'Username sudah terdaftar';
        }
        $result = User::insertOperator($name, $nip, $alamat, $no_hp, $username, $password, $institution_id);
        if ($result) {
            return true;
        } else {
            return 'Gagal menyimpan data';
        }
    }
} 