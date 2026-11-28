<?php
// Konfigurasi koneksi MySQL (XAMPP / Laragon default)
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'db_lab_terpadu';

// Ubah sesuai nama folder proyek di htdocs. Isi '' jika proyek berada di root.
define('BASE_URL', '');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    die('Koneksi database gagal. Pastikan MySQL aktif dan database db_lab_terpadu sudah diimpor.');
}
date_default_timezone_set('Asia/Jakarta');
