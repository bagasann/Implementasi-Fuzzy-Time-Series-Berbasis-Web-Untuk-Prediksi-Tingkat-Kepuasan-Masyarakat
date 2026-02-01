<!-- Pastikan SweetAlert2 tersedia -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php
// views/admin/upload_survey.php
?>

<style>
.upload-header {
    background: linear-gradient(90deg, #1E90FF 0%, #00bcd4 100%);
    color: #fff;
    padding: 24px 28px 18px 28px;
    border-radius: 12px 12px 0 0;
    margin-bottom: 0;
    box-shadow: 0 2px 8px rgba(30,144,255,0.07);
    display: flex;
    align-items: center;
    gap: 14px;
}
.upload-header i {
    font-size: 2.1em;
    opacity: 0.92;
}
.upload-card {
    background: #fff;
    border-radius: 0 0 12px 12px;
    box-shadow: 0 2px 12px rgba(30,144,255,0.07);
    padding: 28px 28px 22px 28px;
    margin-bottom: 18px;
    border: 1px solid #e0e7ef;
}
.upload-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 8px;
}
.upload-actions .btn {
    font-size: 1em;
    border-radius: 7px;
    padding: 9px 16px;
    border: none;
    transition: background 0.2s;
}
.btn-download {
    background: #6c757d;
    color: #fff;
}
.btn-download:hover {
    background: #495057;
}
.btn-info {
    background: #17a2b8;
    color: #fff;
}
.btn-info:hover {
    background: #138496;
}
.upload-form-label {
    font-weight: 600;
    margin-bottom: 7px;
    display: block;
}
.upload-form-input {
    width: 100%;
    padding: 11px;
    border: 1px solid #cfd8dc;
    border-radius: 7px;
    background: #f8fafc;
    margin-bottom: 12px;
    font-size: 1em;
}
.btn-upload {
    background: linear-gradient(90deg, #1E90FF 0%, #00bcd4 100%);
    color: #fff;
    font-weight: 600;
    border-radius: 7px;
    padding: 11px 22px;
    border: none;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-size: 1.08em;
    box-shadow: 0 1px 4px rgba(30,144,255,0.08);
    transition: background 0.2s;
}
.btn-upload:hover {
    background: linear-gradient(90deg, #1976d2 0%, #0097a7 100%);
}
.alert-success, .alert-error {
    margin-top: 18px;
    padding: 13px 18px;
    border-radius: 7px;
    font-size: 1em;
    font-weight: 500;
}
.alert-success {
    background: #e3f9e5;
    color: #2e7d32;
    border: 1px solid #b2dfdb;
}
.alert-error {
    background: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
}
@media (max-width: 600px) {
    .upload-header, .upload-card { padding: 16px 8px 12px 8px; }
}
</style>

<div class="content-container" style="max-width:540px;margin:0 auto;">
        <div class="upload-header">
                <i class="fa fa-file-excel"></i>
                <div>
                        <h2 style="margin:0;font-size:1.45em;font-weight:700;letter-spacing:0.01em;">Upload Data Survei</h2>
                        <div style="font-size:1em;opacity:0.93;font-weight:400;">Unggah file Excel (.xlsx) sesuai template. Banyak instansi dapat diinput dalam satu file menggunakan kolom <b>instansi_code</b>.</div>
                </div>
        </div>
        <div class="upload-card">
                <div class="upload-actions">
                        <a href="services/template_upload_survei.php" class="btn btn-download"><i class="fa fa-download"></i> Unduh Template</a>
                        <button id="helpFormatBtn" class="btn btn-info" type="button"><i class="fa fa-info-circle"></i> Petunjuk Format</button>
                </div>
                <form id="uploadForm" action="index.php?page=upload_survey" method="post" enctype="multipart/form-data">
                        <label for="file" class="upload-form-label">File Excel (.xlsx)</label>
                        <input type="file" id="file" name="file" accept=".xlsx" class="upload-form-input">
                        <button type="submit" class="btn-upload"><i class="fa fa-upload"></i> Upload</button>
                </form>
                <div id="uploadResult"></div>
        </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('uploadForm');
    const resultBox = document.getElementById('uploadResult');
    const helpBtn = document.getElementById('helpFormatBtn');

    if (helpBtn) {
        helpBtn.addEventListener('click', function() {
            Swal.fire({
                title: 'Format File',
                html: `
                    <div style="text-align:left">
                        <p><strong>Sheet1:</strong> Instansi</p>
                        <p><strong>Header:</strong> Kode Instansi, Nama Instansi</p>
                        <p><strong>Sheet2:</strong> SurveyResponses</p>
                        <p><strong>Header:</strong> response_id, instansi_code, tanggal_survei (YYYY-MM-DD), jenis_kelamin, umur, pendidikan, pekerjaan, q1, q2, q3, q4, q5, q6, q7, q8, q9</p>
                        <p><strong>Catatan:</strong> Tidak ada merge cell, hanya nilai (tanpa formula).</p>
                    </div>
                `,
                icon: 'info'
            });
        });
    }

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const fileInput = document.getElementById('file');
            if (!fileInput.files || fileInput.files.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'File belum dipilih',
                    text: 'Silakan pilih file Excel (.xlsx) terlebih dahulu sebelum mengupload.',
                });
                return;
            }
            const formData = new FormData(form);
            Swal.fire({
                title: 'Mengupload...',
                text: 'Mohon tunggu, file sedang diproses.',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            fetch('services/upload_survey.php', {
                method: 'POST',
                body: formData
            }).then(async (res) => {
                const contentType = res.headers.get('content-type') || '';
                if (!res.ok) {
                    throw new Error('Gagal mengunggah');
                }
                if (contentType.includes('application/json')) {
                    return res.json();
                }
                return { success: true, message: 'Upload berhasil' };
            }).then((data) => {
                Swal.close();
                if (data && data.success) {
                    resultBox.innerHTML = '';
                    document.getElementById('file').value = '';
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil',
                        text: data.message || 'Upload berhasil. Data diproses.'
                    });
                } else {
                    resultBox.innerHTML = `<div class="alert-error">${(data && data.message) || 'Terjadi kesalahan saat memproses file.'}</div>`;
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: (data && data.message) || 'Terjadi kesalahan saat memproses file.'
                    });
                }
            }).catch((err) => {
                Swal.close();
                resultBox.innerHTML = `<div class="alert-error">${err.message}</div>`;
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: err.message
                });
            });
        });
    }
});
</script>


