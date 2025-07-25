<?php
// views/admin/operator.php

// --- Bagian PHP Controller Logika ---

// Pastikan koneksi database dan models tersedia
// Path ini relatif dari lokasi file ini (views/admin/) ke folder models/ dan config/
// Kita perlu naik dua level (../../) untuk mencapai root aplikasi (analisis_skm/)
require_once __DIR__ . '/../../config/db.php';     // Koneksi database Anda
require_once __DIR__ . '/../../models/User.php';     // Model User
require_once __DIR__ . '/../../models/Institution.php'; // Model Institution

// --- Inisialisasi Variabel yang akan digunakan di View ---
$msg = ''; // Pesan notifikasi untuk pengguna (sukses/gagal)
$operators = []; // Array untuk menyimpan daftar operator
$instansis = []; // Array untuk menyimpan daftar instansi (untuk dropdown)
$edit_row = null; // Objek atau array untuk menyimpan data operator yang akan diedit

// Aktifkan display error untuk debugging. Hapus atau set 'Off' saat di production.
error_reporting(E_ALL);
ini_set('display_errors', 1);


// --- Ambil Data Instansi (Dibutuhkan untuk Form Tambah/Edit) ---
$instansis = Institution::getAll();


// --- LOGIKA UTAMA CONTROLLER (Langsung di dalam file view ini) ---

// 1. Tangani Permintaan POST (Tambah atau Edit Operator)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_operator'])) { // Form Tambah Operator disubmit
        $name = htmlspecialchars($_POST['name']);
        $nip = htmlspecialchars($_POST['nip']);
        $alamat = htmlspecialchars($_POST['alamat']);
        $no_hp = htmlspecialchars($_POST['no_hp']);
        $username = htmlspecialchars($_POST['username']);
        $password = $_POST['password']; // Password akan di-hash di model
        $institution_id = (int)$_POST['institution_id'];

        if (User::insertOperator($name, $nip, $alamat, $no_hp, $username, $password, $institution_id)) {
            $msg = '<p style="color:green;">Operator <strong>' . $name . '</strong> berhasil ditambahkan!</p>';
            // Redirect ke halaman yang sama dengan URL routing yang benar
            header('Location: ?page=dashboard&sub=operator');
            exit();
        } else {
            $msg = '<p style="color:red;">Gagal menambahkan operator. Username mungkin sudah ada atau terjadi kesalahan lain.</p>';
        }

    } elseif (isset($_POST['update_operator'])) { // Form Edit Operator disubmit
        $id = (int)$_POST['operator_id']; // ID operator yang diedit
        $name = htmlspecialchars($_POST['edit_name']);
        $nip = htmlspecialchars($_POST['edit_nip']);
        $alamat = htmlspecialchars($_POST['edit_alamat']);
        $no_hp = htmlspecialchars($_POST['edit_no_hp']);
        $username = htmlspecialchars($_POST['edit_username']);
        $password = $_POST['edit_password']; // Ini bisa kosong jika password tidak diubah
        $institution_id = (int)$_POST['edit_institution_id'];

        if (User::updateOperator($id, $name, $nip, $alamat, $no_hp, $username, $password, $institution_id)) {
            $msg = '<p style="color:green;">Operator <strong>' . $name . '</strong> berhasil diperbarui!</p>';
            // Redirect ke halaman yang sama dengan URL routing yang benar
            header('Location: ?page=dashboard&sub=operator');
            exit();
        } else {
            $msg = '<p style="color:red;">Gagal memperbarui operator.</p>';
        }
    }
}

// 2. Tangani Permintaan GET (Menampilkan Form Edit atau Menghapus Operator)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['edit'])) { // Link Edit diklik
        $id_to_edit = (int)$_GET['edit'];
        $edit_row = User::getOperatorById($id_to_edit); // Ambil data operator yang akan diedit
        if (!$edit_row) {
            $msg = '<p style="color:red;">Data operator yang ingin diedit tidak ditemukan.</p>';
        }

    } elseif (isset($_GET['hapus'])) { // Link Hapus diklik
        // Tambahan debug untuk memastikan blok ini terpanggil
        // echo "DEBUG: Masuk ke blok hapus. ID: " . (int)$_GET['hapus'] . "<br>";
        $id_to_delete = (int)$_GET['hapus'];

        if (User::deleteOperator($id_to_delete)) {
            $msg = '<p style="color:green;">Operator berhasil dihapus!</p>';
            // Redirect ke halaman yang sama dengan URL routing yang benar
            header('Location: ?page=dashboard&sub=operator');
            exit();
        } else {
            $msg = '<p style="color:red;">Gagal menghapus operator.</p>';
            // Tambahan debug jika deleteOperator mengembalikan false
            // global $conn;
            // $msg .= '<p style="color:red;">Error MySQL: ' . $conn->error . '</p>';
        }
    }
}


// 3. Ambil Semua Data Operator untuk Ditampilkan (Setelah semua operasi POST/GET selesai)
$operators = User::getAllOperators();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Operator Loket - SKM MPP Kota Bandung</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>
    <div style="text-align:center; padding: 10px; background-color: lightyellow; border: 1px solid yellow; margin-bottom: 20px;">
        DEBUG MESSAGE: <?php var_dump($msg); ?>
    </div>

    <div class="admin-main">
        <div class="content-container">
            <h2>Manajemen Operator</h2>
            <?=$msg?>
            <button class="btn" style="margin-bottom:18px;" onclick="document.getElementById('form-operator').style.display='block'">+ Tambah Operator</button>

            <div class="table-container" style="padding:15px;">
                <table style="width:100%;border-collapse:collapse;">
                    <tr style="background:#f4f6fa;">
                        <th style="padding:12px 15px;">No</th>
                        <th style="padding:12px 15px;">Nama</th>
                        <th style="padding:12px 15px;">Username</th>
                        <th style="padding:12px 15px;">Instansi</th>
                        <th style="padding:12px 15px;">Aksi</th>
                    </tr>
                    <?php $no=1; foreach($operators as $op): ?>
                    <tr>
                        <td style="padding:12px 15px;"><?=$no++?></td>
                        <td style="padding:12px 15px;"><?=htmlspecialchars($op['name'])?></td>
                        <td style="padding:12px 15px;"><?=htmlspecialchars($op['username'])?></td>
                        <td style="padding:12px 15px;"><?=htmlspecialchars($op['instansi'])?></td>
                        <td style="padding:12px 15px;">
                            <a href="?page=dashboard&sub=operator&edit=<?=$op['id']?>" class="btn btn-secondary">Edit</a>
                            <a href="?page=dashboard&sub=operator&hapus=<?=$op['id']?>" class="btn btn-secondary" onclick="return confirm('Hapus operator ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>

        <div id="form-operator" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.2);z-index:1000;align-items:center;justify-content:center;">
            <div style="background:#fff;padding:32px 32px 28px 32px;border-radius:14px;max-width:400px;margin:80px auto;box-shadow:0 2px 16px rgba(53,122,232,0.09);width:95%;">
                <h3 style="margin-top:0;margin-bottom:18px;font-size:1.25em;color:#357ae8;text-align:center;">Tambah Operator</h3>
                <form method="post" action="" style="display:flex;flex-direction:column;gap:13px;">
                    <input type="text" name="name" placeholder="Nama Lengkap" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="text" name="nip" placeholder="NIP" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="text" name="alamat" placeholder="Alamat" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="text" name="no_hp" placeholder="No HP" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="text" name="username" placeholder="Username" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="password" name="password" placeholder="Password" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <select name="institution_id" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                        <option value="">Pilih Instansi</option>
                        <?php foreach($instansis as $ins): ?>
                        <option value="<?=$ins['id']?>"><?=htmlspecialchars($ins['name'])?></option>
                        <?php endforeach; ?>
                    </select>
                    <div style="display:flex;gap:10px;margin-top:8px;">
                        <button type="submit" name="add_operator" class="btn" style="flex:1;background:#357ae8;">Simpan</button>
                        <button type="button" class="btn btn-secondary" style="flex:1;background:#ffc107;color:#222;" onclick="document.getElementById('form-operator').style.display='none'">Batal</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if($edit_row): ?>
        <div id="form-edit-operator" style="display:block;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.2);z-index:1000;align-items:center;justify-content:center;">
            <div style="background:#fff;padding:32px 32px 28px 32px;border-radius:14px;max-width:400px;margin:80px auto;box-shadow:0 2px 16px rgba(53,122,232,0.09);width:95%;">
                <h3 style="margin-top:0;margin-bottom:18px;font-size:1.25em;color:#357ae8;text-align:center;">Edit Operator</h3>
                <form method="post" action="" style="display:flex;flex-direction:column;gap:13px;">
                    <input type="hidden" name="update_operator" value="1">
                    <input type="hidden" name="operator_id" value="<?=$edit_row['id']?>">
                    <input type="text" name="edit_name" placeholder="Nama Lengkap" required value="<?=htmlspecialchars($edit_row['name'])?>" style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="text" name="edit_nip" placeholder="NIP" required value="<?=htmlspecialchars($edit_row['nip'])?>" style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="text" name="edit_alamat" placeholder="Alamat" required value="<?=htmlspecialchars($edit_row['alamat'])?>" style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="text" name="edit_no_hp" placeholder="No HP" required value="<?=htmlspecialchars($edit_row['no_hp'])?>" style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="text" name="edit_username" placeholder="Username" required value="<?=htmlspecialchars($edit_row['username'])?>" style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <input type="password" name="edit_password" placeholder="Password (isi jika ingin ganti)" style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                    <select name="edit_institution_id" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
                        <option value="">Pilih Instansi</option>
                        <?php foreach($instansis as $ins): ?>
                        <option value="<?=$ins['id']?>" <?=$edit_row['institution_id']==$ins['id']?'selected':''?>><?=htmlspecialchars($ins['name'])?></option>
                        <?php endforeach; ?>
                    </select>
                    <div style="display:flex;gap:10px;margin-top:8px;">
                        <button type="submit" class="btn" style="flex:1;background:#357ae8;">Update</button>
                        <a href="?page=dashboard&sub=operator" class="btn btn-secondary" style="flex:1;background:#ffc107;color:#222;text-align:center;line-height:36px;text-decoration:none;">Batal</a>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>