<?php
// controllers/SurveyController.php

// Pastikan path ke model Survey.php benar relatif dari lokasi file ini
require_once __DIR__ . '/../models/Survey.php';

class SurveyController {
    // Metode ini akan dipanggil oleh router untuk memproses data POST survei
    public function handleSubmitPengunjung() {
        // Cek apakah request adalah POST (data form dikirimkan)
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $_POST; // Ambil semua data dari POST

            // Validasi minimum: pastikan institution_id ada
            $institution_id = filter_input(INPUT_POST, 'institution_id', FILTER_VALIDATE_INT);

            if (!$institution_id) {
                // Jika institution_id tidak valid, redirect kembali ke form dengan pesan error
                header('Location: index.php?page=survey&error=invalid_institution');
                exit;
            }

            // Kumpulkan hanya jawaban pertanyaan (q1, q2, dst.)
            $questions = [];
            foreach ($data as $key => $val) {
                // Pastikan key dimulai dengan 'q' dan diikuti angka (misal q1, q2)
                if (strpos($key, 'q') === 0 && preg_match('/^q\d+$/', $key)) {
                    // Simpan jawaban dalam format yang diharapkan oleh Survey::create (question_id => answer_value)
                    $question_id = (int)substr($key, 1); // Extract number from 'q1' to get 1
                    $questions[$question_id] = (int)trim($val); // Cast to int
                }
            }

            // --- PERUBAHAN PENTING DI SINI ---
            // Panggil metode 'create' dari model Survey, bukan 'saveSurvey'
            // Metode create sekarang mengharapkan array asosiatif (question_id => answer) dan institution_id
            $success = Survey::create($institution_id, $questions);
            // --- AKHIR PERUBAHAN PENTING ---

            if ($success) {
                // Survei berhasil disimpan, redirect ke halaman utama atau dashboard
                header('Location: index.php');
                exit;
            } else {
                // Redirect kembali ke halaman utama dengan pesan error jika gagal menyimpan
                header('Location: index.php?error=submit_failed');
                exit;
            }
        } else {
            // Jika diakses secara langsung tanpa POST, redirect ke halaman survei
            header('Location: index.php?page=survey');
            exit;
        }
    }
}