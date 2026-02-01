<?php
// views/admin/unsur.php
// FILE INI HANYA BERISI KONTEN UNTUK DASBOR ADMIN, BUKAN STRUKTUR HTML LENGKAP

// Pastikan koneksi database dan models tersedia.
// Path ini relatif dari lokasi file ini (views/admin/) ke folder models/ dan config/
require_once __DIR__ . '/../../config/db.php'; // Penting: koneksi database
require_once __DIR__ . '/../../models/Survey.php';
require_once __DIR__ . '/../../models/Institution.php';
require_once __DIR__ . '/../../models/User.php';

// Default 9 unsur IKM
$unsur_default = [
    'Bagaimana Persyaratan pelayanan yang baru saja anda terima:',
    'Bagaimana Sistem, Mekanisme, dan Prosedur pelayanan yang baru saja anda terima:',
    'Bagaimana kecepatan waktu Penyelesaian pelayanannya:',
    'Bagaimana Kesesuaian Biaya/Tarif pelayanannya:',
    'Bagaimana produk hasil pelayanan yang diterima, apakah sesuai dengan ketentuan yang telah ditetapkan:',
    'Bagaimana Kompetensi Pelaksana pelayanannya:',
    'Bagaimana Perilaku Pelaksana dalam pelayanannya:',
    'Bagaimana Penanganan Pengaduan, Saran dan Masukan pelayanan Mal Pelayanan Publik:',
    'Bagaimana Sarana dan prasarana pelayanan Mal Pelayanan Publik:'
];

$msg = ''; // Pesan notifikasi untuk pengguna (sukses/gagal/error)

// Aktifkan display error untuk debugging. Hapus atau set 'Off' saat di production.
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- LOGIKA UTAMA CONTROLLER (Proses POST dulu, kemudian GET) ---

// 1. Proses Permintaan POST (Tambah atau Edit Unsur)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    global $conn; // Pastikan $conn tersedia

    if (isset($_POST['add_unsur'])) { // Form Tambah Unsur disubmit
        $name = trim($_POST['name']);
        if ($name) {
            $stmt = $conn->prepare('INSERT INTO indicators (name) VALUES (?)');
            $stmt->bind_param('s', $name);
            if ($stmt->execute()) {
                $_SESSION['msg_unsur'] = '<div class="alert alert-success">Unsur berhasil ditambahkan!</div>';
                header('Location: ?page=dashboard&sub=unsur');
                exit();
            } else {
                $_SESSION['msg_unsur'] = '<div class="alert alert-danger">Gagal menambah unsur. Error: ' . $stmt->error . '</div>';
                header('Location: ?page=dashboard&sub=unsur'); // Redirect agar pesan tampil
                exit();
            }
        } else {
             $_SESSION['msg_unsur'] = '<div class="alert alert-danger">Nama unsur tidak boleh kosong.</div>';
             header('Location: ?page=dashboard&sub=unsur'); // Redirect agar pesan tampil
             exit();
        }
    } elseif (isset($_POST['update_unsur'])) { // Form Edit Unsur disubmit
        $id = (int)$_POST['edit_id'];
        $name = trim($_POST['edit_name']);
        if ($name) {
            $stmt = $conn->prepare('UPDATE indicators SET name=? WHERE id=?');
            $stmt->bind_param('si', $name, $id);
            if ($stmt->execute()) {
                $_SESSION['msg_unsur'] = '<div class="alert alert-success">Unsur berhasil diperbarui!</div>';
                header('Location: ?page=dashboard&sub=unsur');
                exit();
            } else {
                $_SESSION['msg_unsur'] = '<div class="alert alert-danger">Gagal memperbarui unsur. Error: ' . $stmt->error . '</div>';
                header('Location: ?page=dashboard&sub=unsur');
                exit();
            }
        } else {
            $_SESSION['msg_unsur'] = '<div class="alert alert-danger">Nama unsur tidak boleh kosong.</div>';
            header('Location: ?page=dashboard&sub=unsur');
            exit();
        }
    }
}

// Ambil pesan dari session jika ada (setelah redirect POST)
if (isset($_SESSION['msg_unsur'])) {
    $msg = $_SESSION['msg_unsur'];
    unset($_SESSION['msg_unsur']); // Hapus pesan setelah ditampilkan
}

// 2. Proses Permintaan GET (Menghapus Unsur)
// Logika untuk GET 'edit' dihilangkan dari sini karena akan ditangani murni oleh JavaScript.
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    global $conn;

    if (isset($_GET['hapus'])) { // Link Hapus diklik
        $id_to_delete = intval($_GET['hapus']);
        
        // Cek apakah ada pertanyaan yang masih menggunakan unsur ini
        $check_q_result = $conn->query("SELECT COUNT(*) as jml FROM questions WHERE indicator_id = $id_to_delete");
        if ($check_q_result) {
            $check_q = $check_q_result->fetch_assoc();
            if ($check_q['jml'] > 0) {
                $_SESSION['msg_unsur'] = '<div class="alert alert-warning">Gagal menghapus unsur. Ada ' . $check_q['jml'] . ' pertanyaan yang masih menggunakan unsur ini. Harap hapus atau ubah pertanyaan terkait terlebih dahulu.</div>';
            } else {
                // Lanjutkan penghapusan jika tidak ada data terkait
                if ($conn->query("DELETE FROM indicators WHERE id=$id_to_delete")) {
                    $_SESSION['msg_unsur'] = '<div class="alert alert-success">Unsur berhasil dihapus!</div>';
                } else {
                    $_SESSION['msg_unsur'] = '<div class="alert alert-danger">Gagal menghapus unsur. Error: ' . $conn->error . '</div>';
                }
            }
        } else {
            $_SESSION['msg_unsur'] = '<div class="alert alert-danger">Error saat mengecek pertanyaan terkait: ' . $conn->error . '</div>';
        }
        header('Location: ?page=dashboard&sub=unsur'); // Selalu redirect setelah hapus
        exit();
    }
}

// 3. Ambil data dari tabel indicators untuk ditampilkan (Terakhir, setelah semua operasi CUD)
$unsur = [];
global $conn;
$res = $conn->query("SELECT * FROM indicators ORDER BY id");
if ($res) {
    while($row = $res->fetch_assoc()) {
        $unsur[] = $row;
    }
} else {
    $msg .= '<div class="alert alert-danger">Error mengambil data unsur: ' . $conn->error . '</div>';
}

// Jika belum ada data dari DB, tampilkan default
if (empty($unsur)) {
    foreach($unsur_default as $i => $u) {
        $unsur[] = ['id' => $i + 1, 'name' => $u]; // ID default ini hanya untuk tampilan, bukan untuk DB
    }
}
?>

<div class="content-container">
    <h2>Unsur IKM (Indikator Survei Berdasarkan permenpan no 14 tahun 2017)</h2>
    <?php if (!empty($msg)) echo $msg; ?>

    
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Pertanyaan Unsur IKM</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; ?>
                <?php if (!empty($unsur)): ?>
                    <?php foreach($unsur as $u): ?>
                    <tr>
                        <td><?=$no++?></td>
                        <td><?=htmlspecialchars($u['name'])?></td>
                        
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3" style="text-align: center;">Tidak ada unsur yang ditemukan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="form-unsur" class="form-modal" style="display: none;">
    <div class="form-modal-content">
        <h3>Tambah Unsur IKM</h3>
        <form method="post" action="">
            <input type="text" name="name" placeholder="Pertanyaan Unsur IKM" required>
            <div class="button-group">
                <button type="submit" class="btn" name="add_unsur">Simpan</button>
                <button type="button" class="btn btn-secondary" onclick="hideForm('form-unsur')">Batal</button>
            </div>
        </form>
    </div>
</div>

<div id="form-edit-unsur" class="form-modal" style="display: none;">
    <div class="form-modal-content">
        <h3>Edit Unsur IKM</h3>
        <form method="post" action="">
            <input type="hidden" name="edit_id" id="edit_id">
            <input type="text" name="edit_name" id="edit_name" placeholder="Pertanyaan Unsur IKM" required>
            <div class="button-group">
                <button type="submit" class="btn" name="update_unsur">Update</button>
                <button type="button" class="btn btn-secondary" onclick="hideForm('form-edit-unsur')">Batal</button>
            </div>
        </form>
    </div>
</div>

<script>
    // Fungsi untuk menampilkan form tambah
    function showAddForm() {
        document.getElementById('form-unsur').style.display = 'flex';
    }

    // Fungsi untuk menampilkan form edit dan mengisi data
    // Data unsur sekarang langsung diparsing dari atribut onclick
    function showEditForm(data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_name').value = data.name;
        document.getElementById('form-edit-unsur').style.display = 'flex';
    }

    // Fungsi untuk menyembunyikan form
    function hideForm(formId) {
        document.getElementById(formId).style.display = 'none';
        // Hapus parameter 'edit' dari URL jika ada, untuk membersihkan URL
        // Ini penting agar pop-up edit tidak muncul lagi jika halaman di-refresh setelah menekan "Batal"
        if (history.pushState) {
            const url = new URL(window.location.href);
            url.searchParams.delete('edit'); // Hapus parameter 'edit'
            history.pushState(null, '', url.toString());
        }
    }

    // Tidak ada lagi kode JavaScript yang akan mencoba menampilkan pop-up secara otomatis saat DOMContentLoaded
    // Pop-up hanya akan tampil ketika fungsi showAddForm() atau showEditForm() dipanggil
</script>