<?php
// views/admin/operator.php

// --- Bagian PHP Controller Logika ---

// Pastikan koneksi database dan models tersedia
// Path ini relatif dari lokasi file ini (views/admin/) ke folder models/ dan config/
require_once __DIR__ . '/../../config/db.php';     // Koneksi database Anda
require_once __DIR__ . '/../../models/User.php';     // Model User
require_once __DIR__ . '/../../models/Institution.php'; // Model Institution

// CSS untuk password preview
echo '<style>
    .password-container {
        position: relative;
        display: inline-block;
        width: 100%;
    }
    
    .password-container input[type="password"],
    .password-container input[type="text"] {
        width: 100%;
        padding: 8px 35px 8px 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 14px;
        box-sizing: border-box;
        position: relative;
    }
    
    .password-toggle {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        color: #666;
        font-size: 14px;
        padding: 0;
        width: 16px;
        height: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 10;
    }
    
    .password-toggle:hover {
        color: #333;
    }
    
    .password-toggle:focus {
        outline: none;
    }
</style>';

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


// --- LOGIKA UTAMA CONTROLLER ---

// 1. Tangani Permintaan POST (Tambah atau Edit Operator)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    global $conn; // Pastikan $conn tersedia

    if (isset($_POST['add_operator'])) { // Form Tambah Operator disubmit
        $name = trim($_POST['name']);
        $nip = trim($_POST['nip']);
        $alamat = trim($_POST['alamat']);
        $no_hp = trim($_POST['no_hp']);
        $username = trim($_POST['username']);
        $password = $_POST['password']; // Password akan di-hash di model
        $institution_id = (int)$_POST['institution_id'];

        if (empty($name) || empty($username) || empty($password) || empty($institution_id)) {
            $_SESSION['msg_operator'] = '<div class="alert alert-danger">Semua field wajib diisi (kecuali password saat edit).</div>';
        } else {
            if (User::insertOperatorWithMeta($name, $nip, $alamat, $no_hp, $username, $password, $institution_id, 'approved', null, null)) {
                $_SESSION['msg_operator'] = '<div class="alert alert-success">Operator <strong>' . htmlspecialchars($name) . '</strong> berhasil ditambahkan!</div>';
            } else {
                $_SESSION['msg_operator'] = '<div class="alert alert-danger">Gagal menambahkan operator. Username mungkin sudah ada atau terjadi kesalahan lain.</div>';
            }
        }
        header('Location: ?page=dashboard&sub=operator');
        exit();

    } elseif (isset($_POST['update_operator'])) { // Form Edit Operator disubmit
        $id = (int)$_POST['operator_id']; // ID operator yang diedit
        $name = trim($_POST['edit_name']);
        $nip = trim($_POST['edit_nip']);
        $alamat = trim($_POST['edit_alamat']);
        $no_hp = trim($_POST['edit_no_hp']);
        $username = trim($_POST['edit_username']);
        $password = $_POST['edit_password']; // Ini bisa kosong jika password tidak diubah
        $institution_id = (int)$_POST['edit_institution_id'];

        if (empty($name) || empty($username) || empty($institution_id)) { // Password bisa kosong jika tidak diubah
             $_SESSION['msg_operator'] = '<div class="alert alert-danger">Nama, Username, dan Instansi tidak boleh kosong.</div>';
        } else {
            if (User::updateOperator($id, $name, $nip, $alamat, $no_hp, $username, $password, $institution_id)) {
                $_SESSION['msg_operator'] = '<div class="alert alert-success">Operator <strong>' . htmlspecialchars($name) . '</strong> berhasil diperbarui!</div>';
            } else {
                $_SESSION['msg_operator'] = '<div class="alert alert-danger">Gagal memperbarui operator. Username mungkin sudah ada atau terjadi kesalahan lain.</div>';
            }
        }
        header('Location: ?page=dashboard&sub=operator');
        exit();
    }
}

// Ambil pesan dari session jika ada (setelah redirect POST)
if (isset($_SESSION['msg_operator'])) {
    $msg = $_SESSION['msg_operator'];
    unset($_SESSION['msg_operator']); // Hapus pesan setelah ditampilkan
}


// 2. Tangani Permintaan GET (Menampilkan Form Edit atau Menghapus Operator)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['edit'])) { // Link Edit diklik
        $id_to_edit = (int)$_GET['edit'];
        $edit_row = User::getOperatorById($id_to_edit); // Ambil data operator yang akan diedit
        if (!$edit_row) {
            $_SESSION['msg_operator'] = '<div class="alert alert-danger">Data operator yang ingin diedit tidak ditemukan.</div>';
            header('Location: ?page=dashboard&sub=operator'); // Redirect jika ID tidak valid
            exit();
        }
        // Jika $edit_row ditemukan, PHP akan menyimpannya. JS akan membacanya untuk menampilkan modal.

    } elseif (isset($_GET['hapus'])) { // Link Hapus diklik
        $id_to_delete = (int)$_GET['hapus'];
        
        // Cek apakah operator ini memiliki survey_sessions terkait (jika ada relasi FK)
        // Ini adalah contoh, pastikan Anda memiliki tabel/relasi yang benar jika ingin mencegah penghapusan
        // global $conn;
        // $check_session_result = $conn->query("SELECT COUNT(*) as jml FROM survey_sessions WHERE user_id = $id_to_delete");
        // if ($check_session_result && $check_session_result->fetch_assoc()['jml'] > 0) {
        //     $_SESSION['msg_operator'] = '<div class="alert alert-warning">Gagal menghapus operator. Ada data survei terkait operator ini.</div>';
        // } else {
            if (User::deleteOperator($id_to_delete)) {
                $_SESSION['msg_operator'] = '<div class="alert alert-success">Operator berhasil dihapus!</div>';
            } else {
                $_SESSION['msg_operator'] = '<div class="alert alert-danger">Gagal menghapus operator. Error: ' . (isset($conn) ? $conn->error : 'Koneksi database error') . '</div>';
            }
        // }
        header('Location: ?page=dashboard&sub=operator');
        exit();
    } elseif (isset($_GET['approve'])) {
        $id_to_approve = (int)$_GET['approve'];
        if (User::setOperatorApproval($id_to_approve, 'approved')) {
            $_SESSION['msg_operator'] = '<div class="alert alert-success">Operator berhasil di-approve.</div>';
        } else {
            $_SESSION['msg_operator'] = '<div class="alert alert-danger">Gagal approve operator.</div>';
        }
        header('Location: ?page=dashboard&sub=operator');
        exit();
    }
}


// 3. Ambil Semua Data Operator untuk Ditampilkan (Setelah semua operasi POST/GET selesai)
$operators = User::getAllOperators();

?>

<div class="content-container">
    <h2>Manajemen Operator</h2>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <?php if (!empty($msg)): ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: <?= strpos($msg, 'alert-success') !== false ? "'success'" : (strpos($msg, 'alert-danger') !== false ? "'error'" : "'info'") ?>,
            title: <?= strpos($msg, 'alert-success') !== false ? "'Berhasil'" : (strpos($msg, 'alert-danger') !== false ? "'Gagal'" : "'Info'") ?>,
            html: <?= json_encode(strip_tags($msg)) ?>,
            timer: 2200,
            showConfirmButton: false
        });
    });
    </script>
    <?php endif; ?>
    
    <button class="btn" onclick="showAddForm()">Tambah Operator</button>

    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>NIP</th>
                    <th>Alamat</th>
                    <th>No HP</th>
                    <th>Username</th>
                    <th>Instansi</th>
                    <th>Status</th>
                    <th>Kartu</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; ?>
                <?php if (!empty($operators)): ?>
                    <?php foreach($operators as $op): ?>
                    <tr>
                        <td><?=$no++?></td>
                        <td><?=htmlspecialchars($op['name'])?></td>
                        <td><?=htmlspecialchars($op['nip'])?></td>
                        <td><?=htmlspecialchars($op['alamat'])?></td>
                        <td><?=htmlspecialchars($op['no_hp'])?></td>
                        <td><?=htmlspecialchars($op['username'])?></td>
                        <td><?=htmlspecialchars($op['instansi'])?></td>
                        <td><?= isset($op['approval_status']) ? htmlspecialchars($op['approval_status']) : 'n/a' ?></td>
                        <td>
                            <?php if (!empty($op['id_card_path'])): ?>
                                <a href="/analisis_skm/<?= htmlspecialchars($op['id_card_path']) ?>" target="_blank" class="btn btn-info" style="padding:4px 12px;font-size:13px;line-height:1.3;">Lihat Kartu</a>
                            <?php else: ?>
                                <span style="color:#aaa;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn btn-secondary" onclick="showEditForm(<?=htmlspecialchars(json_encode($op))?>)">Edit</button>
                            <a href="?page=dashboard&sub=operator&hapus=<?=$op['id']?>" class="btn btn-danger btn-hapus-operator" data-id="<?=$op['id']?>" data-nama="<?=htmlspecialchars($op['name'])?>">Hapus</a>
                            <?php if (isset($op['approval_status']) && $op['approval_status'] !== 'approved'): ?>
                                <a href="?page=dashboard&sub=operator&approve=<?=$op['id']?>" class="btn btn-success btn-approve-operator" data-id="<?=$op['id']?>" data-nama="<?=htmlspecialchars($op['name'])?>">Approve</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align: center;">Tidak ada operator yang ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="form-operator" class="form-modal" style="display: none;">
    <div class="form-modal-content">
        <h3>Tambah Operator</h3>
        <form method="post" action="">
            <input type="text" name="name" placeholder="Nama Lengkap" required>
            <input type="text" name="nip" placeholder="NIP">
            <input type="text" name="alamat" placeholder="Alamat">
            <input type="text" name="no_hp" placeholder="No HP">
            <input type="text" name="username" placeholder="Username" required>
            <div class="password-container">
                <input type="password" name="password" id="add_password" placeholder="Password" required>
                <button type="button" class="password-toggle" onclick="togglePassword('add_password')">
                    <i class="fas fa-eye" id="add_password-icon"></i>
                </button>
            </div>
            <select name="institution_id" required>
                <option value="">Pilih Instansi</option>
                <?php foreach($instansis as $ins): ?>
                <option value="<?=$ins['id']?>"><?=htmlspecialchars($ins['name'])?></option>
                <?php endforeach; ?>
            </select>
            <div class="button-group">
                <button type="submit" name="add_operator" class="btn">Simpan</button>
                <button type="button" class="btn btn-secondary" onclick="hideForm('form-operator')">Batal</button>
            </div>
        </form>
    </div>
</div>

<div id="form-edit-operator" class="form-modal" style="display: none;">
    <div class="form-modal-content">
        <h3>Edit Operator</h3>
        <form method="post" action="">
            <input type="hidden" name="update_operator" value="1">
            <input type="hidden" name="operator_id" id="edit_operator_id">
            <input type="text" name="edit_name" id="edit_name" placeholder="Nama Lengkap" required>
            <input type="text" name="edit_nip" id="edit_nip" placeholder="NIP">
            <input type="text" name="edit_alamat" id="edit_alamat" placeholder="Alamat">
            <input type="text" name="edit_no_hp" id="edit_no_hp" placeholder="No HP">
            <input type="text" name="edit_username" id="edit_username" placeholder="Username" required>
            <div class="password-container">
                <input type="password" name="edit_password" id="edit_password" placeholder="Password (isi jika ingin ganti)">
                <button type="button" class="password-toggle" onclick="togglePassword('edit_password')">
                    <i class="fas fa-eye" id="edit_password-icon"></i>
                </button>
            </div>
            <select name="edit_institution_id" id="edit_institution_id" required>
                <option value="">Pilih Instansi</option>
                <?php foreach($instansis as $ins): ?>
                <option value="<?=$ins['id']?>"><?=htmlspecialchars($ins['name'])?></option>
                <?php endforeach; ?>
            </select>
            <div class="button-group">
                <button type="submit" class="btn">Update</button>
                <button type="button" class="btn btn-secondary" onclick="hideForm('form-edit-operator')">Batal</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Fungsi untuk toggle password visibility
    function togglePassword(fieldId) {
        const passwordField = document.getElementById(fieldId);
        const passwordIcon = document.getElementById(fieldId + '-icon');
        
        if (passwordField.type === 'password') {
            passwordField.type = 'text';
            passwordIcon.className = 'fas fa-eye-slash';
            passwordIcon.title = 'Sembunyikan password';
        } else {
            passwordField.type = 'password';
            passwordIcon.className = 'fas fa-eye';
            passwordIcon.title = 'Tampilkan password';
        }
    }
    
    // Fungsi untuk menampilkan form tambah
    function showAddForm() {
        document.getElementById('form-operator').style.display = 'flex';
        // Reset form tambah jika ada data sebelumnya
        document.getElementById('form-operator').querySelector('form').reset();
    }

    // Fungsi untuk menampilkan form edit dan mengisi data
    function showEditForm(data) {
        document.getElementById('edit_operator_id').value = data.id;
        document.getElementById('edit_name').value = data.name;
        document.getElementById('edit_nip').value = data.nip;
        document.getElementById('edit_alamat').value = data.alamat;
        document.getElementById('edit_no_hp').value = data.no_hp;
        document.getElementById('edit_username').value = data.username;
        document.getElementById('edit_institution_id').value = data.institution_id;
        document.getElementById('edit_password').value = ''; // Kosongkan password saat membuka form edit
        document.getElementById('form-edit-operator').style.display = 'flex';
    }

    // Fungsi untuk menyembunyikan form
    function hideForm(formId) {
        document.getElementById(formId).style.display = 'none';
        // Hapus parameter 'edit' dari URL jika ada, untuk membersihkan URL
        if (history.pushState) {
            const url = new URL(window.location.href);
            url.searchParams.delete('edit');
            history.pushState(null, '', url.toString());
        }
    }

    // Tangani tampilan form edit saat halaman dimuat jika ada parameter 'edit' di URL
    // Ini penting jika ada redirect setelah update gagal, atau refresh halaman edit.
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('edit')) {
            // Mengambil data dari variabel PHP $edit_row, yang sudah di-set jika 'edit' ada di GET.
            // Pastikan data $edit_row di-encode dengan benar oleh PHP agar JavaScript bisa membacanya.
            <?php if (isset($edit_row) && $edit_row): ?>
                showEditForm(<?=htmlspecialchars(json_encode($edit_row))?>);
            <?php endif; ?>
        }
    });

</script>

<!-- SweetAlert2 konfirmasi hapus operator -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.btn-hapus-operator').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            var href = btn.getAttribute('href');
            var nama = btn.getAttribute('data-nama') || 'operator ini';
            Swal.fire({
                title: 'Yakin hapus operator?',
                text: 'Operator ' + nama + ' akan dihapus. Tindakan ini tidak dapat dibatalkan!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = href;
                }
            });
        });
    });
});
</script>