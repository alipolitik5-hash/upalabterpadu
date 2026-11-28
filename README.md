# Sistem Informasi Layanan Laboratorium – UPA Lab Terpadu UTU

PHP native + MySQL (mysqli, prepared statement). Empat layanan: penjadwalan kelas, pendaftaran, peminjaman & pengembalian, alat analisis.

## Instalasi (XAMPP / Laragon)
1. Salin folder `lab-terpadu` ke `C:\xampp\htdocs\` (atau `www` di Laragon).
2. Jalankan Apache dan MySQL, lalu buka `http://localhost/phpmyadmin`.
3. Tab **Import** → pilih `database/db_lab_terpadu.sql` → Go. Database `db_lab_terpadu` terbentuk otomatis.
4. Cek `config/koneksi.php` (host, user, password, dan `BASE_URL`).
5. Buka `http://localhost/lab-terpadu/`.

## Akun demo
- Admin: `admin@utu.ac.id` / `admin123`
- Mahasiswa: `mahasiswa@utu.ac.id` / `user123`
Ganti kata sandi sebelum dipakai sungguhan.

## Struktur
- `index.php, jadwal.php, alat.php, dokumen.php` – halaman publik
- `auth/` – login, daftar, keluar
- `user/` – dashboard, pinjam alat, ajukan jadwal, permintaan analisis
- `admin/` – dashboard, verifikasi, jadwal, alat, pengguna, dokumen, laporan (CSV/cetak)
- `database/db_lab_terpadu.sql` – skema 9 tabel + data awal
- `uploads/` – berkas dokumen (eksekusi PHP diblokir lewat .htaccess)

## Keamanan
password_hash/verify, prepared statement, token CSRF, pembatasan akses per peran, validasi unggahan, log aktivitas.
