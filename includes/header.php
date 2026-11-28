<?php
require_once __DIR__ . '/functions.php';
$layout = $layout ?? 'public';
$judul  = $judul ?? 'UPA Laboratorium Terpadu';
$cur    = basename($_SERVER['SCRIPT_NAME']);
$u      = user();
$flash  = flash();

function ico3d(string $name, int $size = 18): string {
    $s = "width:{$size}px;height:{$size}px;flex-shrink:0";
    $icons = [
        'logo_utu' => '<img src="'.e(url('assets/img/logo-utu.jpg')).'" alt="Logo UTU" style="'.$s.';object-fit:contain;border-radius:6px">',
        'microscope' => '<svg viewBox="0 0 32 32" style="'.$s.'" fill="none" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="g1" x1="6" y1="4" x2="26" y2="28" gradientUnits="userSpaceOnUse"><stop stop-color="#93C5FD"/><stop offset="0.5" stop-color="#2589F5"/><stop offset="1" stop-color="#0B4AA6"/></linearGradient><linearGradient id="g2" x1="6" y1="24" x2="26" y2="29" gradientUnits="userSpaceOnUse"><stop stop-color="#60A5FA"/><stop offset="1" stop-color="#0A3575"/></linearGradient></defs><rect x="6" y="24" width="20" height="4.5" rx="2.25" fill="url(#g2)"/><path d="M18 6.5L22.5 9L17 18.5L12.5 16L18 6.5Z" fill="url(#g1)"/><rect x="16.5" y="4" width="7" height="3.2" rx="1.6" transform="rotate(30 16.5 4)" fill="#F5A524"/><path d="M10 20H19" stroke="#F5A524" stroke-width="2.4" stroke-linecap="round"/><path d="M19 10.5C23.2 11.8 25.5 15.8 24.5 20.2L23.5 24" stroke="#DBEAFE" stroke-width="2.6" stroke-linecap="round"/></svg>',
        'dash' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><rect x="3" y="12" width="4" height="8" rx="1.5" fill="#60A5FA"/><rect x="10" y="5" width="4" height="15" rx="1.5" fill="#38BDF8"/><rect x="17" y="9" width="4" height="11" rx="1.5" fill="#F5A524"/><path d="M3 12H7V20H3V12Z" fill="#fff" fill-opacity=".22"/></svg>',
        'check' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><circle cx="12" cy="12" r="9.5" fill="#10B981"/><path d="M7.5 12.2L10.5 15.2L16.5 9.2" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M5 8.5A8.5 8.5 0 0 1 19 8.5" stroke="#fff" stroke-opacity=".35" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'cal' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><rect x="3" y="5" width="18" height="16" rx="3.5" fill="#2589F5"/><path d="M3 9.5H21V17.5C21 19.4 19.4 21 17.5 21H6.5C4.6 21 3 19.4 3 17.5V9.5Z" fill="#EFF6FF"/><rect x="7" y="12" width="3.5" height="3" rx=".8" fill="#2589F5"/><rect x="13.5" y="12" width="3.5" height="3" rx=".8" fill="#F5A524"/><rect x="7" y="2.5" width="2.2" height="4.5" rx="1.1" fill="#F5A524"/><rect x="14.8" y="2.5" width="2.2" height="4.5" rx="1.1" fill="#F5A524"/></svg>',
        'box' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><path d="M12 2.8L20.5 7.4V16.6L12 21.2L3.5 16.6V7.4L12 2.8Z" fill="#38BDF8"/><path d="M12 12L20.5 7.4V16.6L12 21.2V12Z" fill="#1D4ED8"/><path d="M12 12L3.5 7.4L12 2.8L20.5 7.4L12 12Z" fill="#93C5FD"/><path d="M8 5.2L16.5 9.8" stroke="#F5A524" stroke-width="2" stroke-linecap="round"/></svg>',
        'users' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><circle cx="9.5" cy="8.5" r="3.5" fill="#60A5FA"/><path d="M3.5 18.5C3.5 15.5 6.2 13.5 9.5 13.5C12.8 13.5 15.5 15.5 15.5 18.5V19.5H3.5V18.5Z" fill="#2589F5"/><circle cx="16.5" cy="9.5" r="2.7" fill="#FBBF24"/><path d="M15 14.2C17.8 14.5 20.5 16 20.5 18.5V19.5H15.8" stroke="#F5A524" stroke-width="2" stroke-linecap="round"/></svg>',
        'folder' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><path d="M2.8 6.5C2.8 5.1 3.9 4 5.3 4H9.8L11.8 6.5H18.7C20.1 6.5 21.2 7.6 21.2 9V10.5H2.8V6.5Z" fill="#F59E0B"/><path d="M2.8 9.2H21.2V17.5C21.2 18.9 20.1 20 18.7 20H5.3C3.9 20 2.8 18.9 2.8 17.5V9.2Z" fill="#FBBF24"/></svg>',
        'doc' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><path d="M6 3.5C6 2.7 6.7 2 7.5 2H14.5L19 6.5V20.5C19 21.3 18.3 22 17.5 22H7.5C6.7 22 6 21.3 6 20.5V3.5Z" fill="#EFF6FF"/><path d="M14.5 2L19 6.5H15.5C14.9 6.5 14.5 6.1 14.5 5.5V2Z" fill="#60A5FA"/><path d="M9 11H16M9 15H16M9 18.5H13" stroke="#2589F5" stroke-width="1.8" stroke-linecap="round"/></svg>',
        'globe' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><circle cx="12" cy="12" r="9.5" fill="#1D4ED8"/><ellipse cx="12" cy="12" rx="4.5" ry="9.5" stroke="#93C5FD" stroke-width="1.6"/><path d="M3 12H21M4.5 7.5H19.5M4.5 16.5H19.5" stroke="#93C5FD" stroke-width="1.5" stroke-linecap="round"/></svg>',
        'logout' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><path d="M10 4H6.5C5.1 4 4 5.1 4 6.5V17.5C4 18.9 5.1 20 6.5 20H10" stroke="#F87171" stroke-width="2.2" stroke-linecap="round"/><path d="M15 8L19.5 12L15 16M19 12H9.5" stroke="#FB7185" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'user' => '<svg viewBox="0 0 24 24" style="'.$s.'" fill="none"><circle cx="12" cy="8" r="4" fill="#38BDF8"/><path d="M4.5 19.5C4.5 16.2 7.9 14 12 14C16.1 14 19.5 16.2 19.5 19.5V20.5H4.5V19.5Z" fill="#2589F5"/></svg>',
    ];
    return $icons[$name] ?? '';
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> | UPA Lab Terpadu UTU</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<?php if ($layout === 'admin'):
  $menu = [
      'index.php'     => ['dash',   'Dashboard'],
      'verifikasi.php'=> ['check',  'Verifikasi'],
      'jadwal.php'    => ['cal',    'Jadwal Kelas'],
      'alat.php'      => ['box',    'Data Alat'],
      'pengguna.php'  => ['users',  'Pengguna'],
      'dokumen.php'   => ['folder', 'Dokumen'],
      'laporan.php'   => ['doc',    'Laporan'],
  ]; ?>
<div class="adm">
 <aside class="side">
  <div class="logo"><i class="ico-3d"><?= ico3d('logo_utu', 28) ?></i><div>Panel Pengelola<small>UPA Lab Terpadu</small></div></div>
  <?php foreach ($menu as $file => $m): ?>
   <a href="<?= url('admin/' . $file) ?>" class="<?= $cur === $file ? 'on' : '' ?>"><?= ico3d($m[0], 18) ?> <?= $m[1] ?></a>
  <?php endforeach; ?>
  <a href="<?= url('index.php') ?>"><?= ico3d('globe', 18) ?> Lihat Website</a>
  <a href="<?= url('auth/logout.php') ?>"><?= ico3d('logout', 18) ?> Keluar</a>
 </aside>
 <div class="main">
<?php else: ?>
<div class="wrap">
 <div class="nav">
  <a class="logo" href="<?= url('index.php') ?>"><i class="ico-3d"><?= ico3d('logo_utu', 28) ?></i><div>UPA Laboratorium Terpadu<small>Universitas Teuku Umar</small></div></a>
  <ul>
   <li><a href="<?= url('index.php') ?>">Beranda</a></li>
   <li><a href="<?= url('jadwal.php') ?>">Jadwal</a></li>
   <li><a href="<?= url('alat.php') ?>">Alat</a></li>
   <li><a href="<?= url('dokumen.php') ?>">Dokumen</a></li>
  </ul>
  <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
  <?php if ($u): ?>
   <a class="btn gh" href="<?= url(is_staff() ? 'admin/index.php' : 'user/dashboard.php') ?>" style="display:inline-flex;align-items:center;gap:6px"><?= ico3d('user', 16) ?> <?= e(explode(' ', $u['nama'])[0]) ?></a>
   <a class="btn" href="<?= url('auth/logout.php') ?>">Keluar</a>
  <?php else: ?>
   <a class="btn gh" href="<?= url('auth/register.php') ?>">Daftar</a>
   <a class="btn" href="<?= url('auth/login.php') ?>">Masuk</a>
  <?php endif; ?>
  </div>
 </div>
<?php endif; ?>
<?php if ($flash): ?><div class="flash <?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>