<?php
// views/admin/unsur.php
// FILE INI HANYA BERISI KONTEN, BUKAN STRUKTUR HTML LENGKAP

// Pastikan koneksi database dan models tersedia.
// Path ini relatif dari lokasi file ini (views/admin/) ke folder models/ dan config/
require_once __DIR__ . '/../../config/db.php'; // Penting: koneksi database
require_once __DIR__ . '/../../models/Survey.php'; // Mungkin tidak semua model ini diperlukan di sini, tapi tidak masalah jika ada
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
$edit_row = null; // Variabel untuk menyimpan data unsur yang akan diedit

// Aktifkan display error untuk debugging. Hapus atau set 'Off' saat di production.
error_reporting(E_ALL);
ini_set('display_errors', 1);

// --- LOGIKA UTAMA CONTROLLER (Proses POST dulu, kemudian GET) ---

// 1. Proses Permintaan POST (Tambah atau Edit Unsur)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    global $conn; // Pastikan $conn tersedia untuk semua operasi POST

    if (isset($_POST['add_unsur'])) { // Form Tambah Unsur disubmit
        $name = trim($_POST['name']);
        if ($name) {
            $stmt = $conn->prepare('INSERT INTO indicators (name) VALUES (?)');
            $stmt->bind_param('s', $name);
            if ($stmt->execute()) {
                // REDIRECT setelah berhasil menambah
                header('Location: ?page=dashboard&sub=unsur');
                exit(); // PENTING: Hentikan eksekusi setelah redirect
            } else {
                $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Gagal menambah unsur. Error: ' . $stmt->error . '</div>';
            }
        } else {
             $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Nama unsur tidak boleh kosong.</div>';
        }
    } elseif (isset($_POST['update_unsur'])) { // Form Edit Unsur disubmit
        $id = (int)$_POST['edit_id']; // Ambil ID dari hidden input
        $name = trim($_POST['edit_name']);
        if ($name) {
            $stmt = $conn->prepare('UPDATE indicators SET name=? WHERE id=?');
            $stmt->bind_param('si', $name, $id);
            if ($stmt->execute()) {
                // REDIRECT setelah berhasil update
                header('Location: ?page=dashboard&sub=unsur');
                exit(); // PENTING: Hentikan eksekusi setelah redirect
            } else {
                $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Gagal update unsur. Error: ' . $stmt->error . '</div>';
            }
        } else {
            $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Nama unsur tidak boleh kosong.</div>';
        }
    }
}

// 2. Proses Permintaan GET (Menampilkan Form Edit atau Menghapus Unsur)
// Proses GET setelah POST selesai, agar redirect POST bisa langsung dieksekusi
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    global $conn; // Pastikan $conn tersedia untuk semua operasi GET

    if (isset($_GET['hapus'])) { // Link Hapus diklik
        $id_to_delete = intval($_GET['hapus']);
        
        // --- Logika untuk Opsi 3: Pencegahan dan Notifikasi ---
        $check_q_result = $conn->query("SELECT COUNT(*) as jml FROM questions WHERE indicator_id = $id_to_delete");
        if ($check_q_result) { // Pastikan query cek berhasil
            $check_q = $check_q_result->fetch_assoc();
            if ($check_q['jml'] > 0) {
                // Pesan notifikasi jika ada pertanyaan terkait
                $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Gagal menghapus unsur. Ada ' . $check_q['jml'] . ' pertanyaan yang masih menggunakan unsur ini. Harap hapus atau ubah pertanyaan terkait terlebih dahulu.</div>';
            } else {
                // Lanjutkan penghapusan jika tidak ada data terkait
                if ($conn->query("DELETE FROM indicators WHERE id=$id_to_delete")) {
                    $msg = '<div style="background:#d4edda;color:#155724;padding:10px;border-radius:6px;margin-bottom:20px;">Unsur berhasil dihapus!</div>';
                    header('Location: ?page=dashboard&sub=unsur'); // Refresh halaman untuk melihat perubahan
                    exit(); // Penting: Hentikan eksekusi
                } else {
                    // Ini akan menangani error lain selain foreign key constraint
                    $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Gagal menghapus unsur. Error: ' . $conn->error . '</div>';
                }
            }
        } else {
            $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Error saat mengecek pertanyaan terkait: ' . $conn->error . '</div>';
        }
        // --- Akhir Logika Opsi 3 ---

    } elseif (isset($_GET['edit'])) { // Link Edit diklik
        $edit_id = intval($_GET['edit']);
        $result = $conn->query("SELECT * FROM indicators WHERE id=$edit_id");
        if ($result && $result->num_rows > 0) {
            $edit_row = $result->fetch_assoc(); // Ambil data unsur yang akan diedit
        } else {
            $msg = '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Data unsur yang ingin diedit tidak ditemukan.</div>';
        }
    }
}

// 3. Ambil data dari tabel indicators untuk ditampilkan (Terakhir, setelah semua operasi CUD)
$unsur = [];
global $conn; // Pastikan $conn tersedia
$res = $conn->query("SELECT * FROM indicators ORDER BY id");
if ($res) { // Pastikan query berhasil
    while($row = $res->fetch_assoc()) {
        $unsur[] = $row;
    }
} else {
    $msg .= '<div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:6px;margin-bottom:20px;">Error mengambil data unsur: ' . $conn->error . '</div>';
}

// Jika belum ada data dari DB, tampilkan default
if (count($unsur) == 0) {
    foreach($unsur_default as $i=>$u) {
        // ID default ini hanya untuk tampilan, bukan untuk DB
        $unsur[] = ['id'=>$i+1,'name'=>$u];
    }
}
?>

<div class="content-container" style="padding-left: 100px;">
    <h2>Manajemen Unsur IKM (Indikator Survei)</h2>
    <?php if (!empty($msg)) echo $msg; ?>

    <button class="btn" style="margin-bottom:18px;" onclick="document.getElementById('form-unsur').style.display='block'">+ Tambah Unsur</button>
    
    <div class="table-container" style="padding:15px;">
        <table style="width:100%; border-collapse:collapse;">
            <tr style="background:#f4f6fa;">
                <th style="padding:12px 15px;">No</th>
                <th style="padding:12px 15px;">Pertanyaan Unsur IKM</th>
                <th style="padding:12px 15px;">Aksi</th>
            </tr>
            <?php $no=1; foreach($unsur as $u): ?>
            <tr>
                <td style="padding:12px 15px;"><?=$no++?></td>
                <td style="padding:12px 15px;"><?=htmlspecialchars($u['name'])?></td>
                <td style="padding:12px 15px;">
                    <a href="?page=dashboard&sub=unsur&edit=<?=$u['id']?>" class="btn btn-secondary">Edit</a>
                    <a href="?page=dashboard&sub=unsur&hapus=<?=$u['id']?>" class="btn btn-secondary" onclick="return confirm('Hapus unsur ini?')">Hapus</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<div id="form-unsur" style="display:none;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.2);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#fff;padding:32px 32px 28px 32px;border-radius:14px;max-width:400px;margin:80px auto;box-shadow:0 2px 16px rgba(53,122,232,0.09);width:95%;">
        <h3 style="margin-top:0;margin-bottom:18px;font-size:1.25em;color:#357ae8;text-align:center;">Tambah Unsur IKM</h3>
        <form method="post" action="" style="display:flex;flex-direction:column;gap:13px;">
            <input type="text" name="name" placeholder="Pertanyaan Unsur IKM" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;">
            <div style="display:flex;gap:10px;margin-top:8px;">
                <button type="submit" class="btn" name="add_unsur" style="flex:1;background:#357ae8;">Simpan</button>
                <button type="button" class="btn btn-secondary" style="flex:1;background:#ffc107;color:#222;" onclick="document.getElementById('form-unsur').style.display='none'">Batal</button>
            </div>
        </form>
    </div>
</div>

<?php if(isset($edit_row) && $edit_row): // Pastikan $edit_row ada dan berisi data ?>
<div id="form-edit-unsur" style="display:block;position:fixed;top:0;left:0;width:100vw;height:100vh;background:rgba(0,0,0,0.2);z-index:1000;align-items:center;justify-content:center;">
    <div style="background:#fff;padding:32px 32px 28px 32px;border-radius:14px;max-width:400px;margin:80px auto;box-shadow:0 2px 16px rgba(53,122,232,0.09);width:95%;">
        <h3 style="margin-top:0;margin-bottom:18px;font-size:1.25em;color:#357ae8;text-align:center;">Edit Unsur IKM</h3>
        <form method="post" action="" style="display:flex;flex-direction:column;gap:13px;">
            <input type="hidden" name="edit_id" value="<?=htmlspecialchars($edit_row['id'])?>"> <input type="text" name="edit_name" placeholder="Pertanyaan Unsur IKM" value="<?=htmlspecialchars($edit_row['name'])?>" required style="padding:9px 12px;border:1px solid #ddd;border-radius:6px;"><br>
            <div style="display:flex;gap:10px;margin-top:8px;">
                <button type="submit" class="btn" name="update_unsur" style="flex:1;background:#357ae8;">Update</button>
                <a href="?page=dashboard&sub=unsur" class="btn btn-secondary" style="flex:1;background:#ffc107;color:#222;text-align:center;line-height:36px;text-decoration:none;">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>