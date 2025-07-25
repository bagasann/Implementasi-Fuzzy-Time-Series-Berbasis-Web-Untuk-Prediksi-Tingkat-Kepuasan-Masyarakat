# Analisis Survei Kepuasan Masyarakat (SKM) MPP Kota Bandung

Aplikasi ini digunakan untuk analisis survei kepuasan masyarakat di Mal Pelayanan Publik (MPP) Kota Bandung menggunakan metode fuzzy logic. Dibangun dengan PHP Native dan MySQL.

## Struktur Folder

- `assets/` : CSS, JS, gambar, ikon
- `config/` : Koneksi database
- `controllers/` : Logika aplikasi
- `models/` : Query database
- `views/` : Halaman HTML (template)
- `uploads/` : File hasil export
- `index.php` : Routing utama

## Fitur Utama
- Login multi-role (admin, operator, masyarakat)
- Dashboard admin & operator (statistik, grafik, download data)
- Form survei masyarakat (akses QR code)
- Manajemen indikator, pertanyaan, operator
- Antrian layanan per instansi
- Export PDF/Excel
- Fuzzy logic untuk analisis survei

## Setup
1. Import file SQL di `database/analisis_skm.sql` ke MySQL
2. Atur koneksi database di `config/db.php`
3. Jalankan di XAMPP (htdocs)

---

## Daftar Instansi
1. ATR/BPN
2. BANK BANDUNG
3. BANK BJB
4. BAPENDA JABAR
5. BAPENDA KOTA BANDUNG
6. BBPOM BANDUNG
7. BNN KOTA BANDUNG
8. BPJS KESEHATAN
9. BPJS KETENAGAKERJAAN
10. CS MPP KOTA BANDUNG
11. DICIPTABINTAR KOTA BANDUNG
12. DINAS KESEHATAN KOTA BANDUNG
13. DISDAGIN KOTA BANDUNG
14. DISDUKCAPIL KOTA BANDUNG
15. DISKOMINFO KOTA BANDUNG
16. DISNAKER KOTA BANDUNG
17. DLH KOTA BANDUNG
18. DPMPTSP KOTA BANDUNG
19. KADIN KOTA BANDUNG
20. KANTOR IMIGRASI KELAS I TPI BANDUNG
21. KANTOR KEMENTRIAN AGAMA KOTA BANDUNG
22. KEMENKUM
23. KPPBC TMP A BANDUNG
24. LAYANAN PENGADAAN SECARA ELEKTRONIK(LPSE)
25. PENGADILAN AGAMA BANDUNG
26. PERUMDA TIRTAWENING KOTA BANDUNG
27. POLRESTABES KOTA BANDUNG
28. PT PLN
29. PT POS BANDUNG 