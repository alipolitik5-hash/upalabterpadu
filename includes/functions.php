<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/koneksi.php';

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($p) { header('Location: ' . url($p)); exit; }
function user() { return $_SESSION['user'] ?? null; }
function is_staff() { return in_array(user()['role'] ?? '', ['admin', 'petugas'], true); }
function require_login() { if (!user()) redirect('auth/login.php'); }
function require_staff() { require_login(); if (!is_staff()) { http_response_code(403); die('Akses ditolak.'); } }

function flash($msg = null, $type = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419); die('Token keamanan tidak valid. Muat ulang halaman.');
    }
}

// --- Helper database (prepared statement) ---
function db_run($sql, $types = '', $params = []) {
    global $conn;
    $s = $conn->prepare($sql);
    if ($types !== '') $s->bind_param($types, ...$params);
    $s->execute();
    return $s;
}
function db_all($sql, $types = '', $params = []) { return db_run($sql, $types, $params)->get_result()->fetch_all(MYSQLI_ASSOC); }
function db_one($sql, $types = '', $params = []) { $r = db_all($sql, $types, $params); return $r[0] ?? null; }
function db_val($sql, $types = '', $params = []) { $r = db_one($sql, $types, $params); return $r ? array_values($r)[0] : 0; }
function db_exec($sql, $types = '', $params = []) { $s = db_run($sql, $types, $params); return $s->insert_id ?: $s->affected_rows; }

function log_aksi($aksi, $ket = '') {
    db_exec('INSERT INTO log_aktivitas(id_user,aksi,keterangan) VALUES(?,?,?)', 'iss', [user()['id_user'] ?? null, $aksi, $ket]);
}
function badge($s) {
    $ok = ['disetujui', 'dipinjam', 'selesai', 'aktif', 'baik', 'diproses'];
    $er = ['ditolak', 'nonaktif', 'perawatan', 'rusak ringan'];
    $c = in_array($s, $ok, true) ? 'p-ok' : (in_array($s, $er, true) ? 'p-er' : 'p-wa');
    return '<span class="pill ' . $c . '">' . e(ucfirst($s)) . '</span>';
}
function tgl($d) { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function jam($t) { return substr($t, 0, 5); }