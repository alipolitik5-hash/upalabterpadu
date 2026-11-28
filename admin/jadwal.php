<?php
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/jadwal_form.php';
require_staff();

$err = '';
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;

function jadwal_has_pj_column(): bool {
    static $hasCol = null;
    if ($hasCol !== null) return $hasCol;
    try {
        $cols = db_all("SHOW COLUMNS FROM jadwal_kelas LIKE 'penanggung_jawab'");
        $hasCol = !empty($cols);
    } catch (Throwable $ex) {
        $hasCol = false;
    }
    return $hasCol;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['hapus'])) {
        $idHapus = (int)$_POST['hapus'];
        db_exec('DELETE FROM jadwal_kelas WHERE id_jadwal=?', 'i', [$idHapus]);
        log_aksi('hapus_jadwal', '#' . $idHapus);
        flash('Jadwal dihapus.');
        redirect('admin/jadwal.php');
    }

    $idPost = (int)($_POST['id_jadwal'] ?? 0);
    $penanggungJawab = trim((string)($_POST['penanggung_jawab'] ?? ''));
    $ref = new ReflectionFunction('simpan_jadwal');

    if ($idPost > 0) {
        if ($ref->getNumberOfParameters() >= 3) {
            $err = simpan_jadwal(user()['id_user'], 'disetujui', $idPost);
        } else {
            $idLab = (int)($_POST['id_lab'] ?? 0);
            $tanggal = trim($_POST['tanggal'] ?? '');
            $jamMulai = trim($_POST['jam_mulai'] ?? '');
            $jamSelesai = trim($_POST['jam_selesai'] ?? '');
            $mataKuliah = trim($_POST['mata_kuliah'] ?? '');
            $keterangan = trim($_POST['keterangan'] ?? '');

            if ($idLab <= 0 || !$tanggal || !$jamMulai || !$jamSelesai || !$mataKuliah) {
                $err = 'Lengkapi laboratorium, tanggal, jam mulai, jam selesai, dan mata kuliah/kegiatan.';
            } elseif ($jamSelesai <= $jamMulai) {
                $err = 'Jam selesai harus lebih besar dari jam mulai.';
            } else {
                $bentrok = db_val(
                    "SELECT COUNT(*) FROM jadwal_kelas WHERE id_lab=? AND tanggal=? AND id_jadwal<>? AND status<>'ditolak' AND (? < jam_selesai AND ? > jam_mulai)",
                    'isisss',
                    [$idLab, $tanggal, $idPost, $jamMulai, $jamSelesai]
                );
                if ((int)$bentrok > 0) {
                    $err = 'Jadwal bentrok dengan sesi lain pada laboratorium dan tanggal yang sama.';
                } else {
                    try {
                        db_exec(
                            'UPDATE jadwal_kelas SET id_lab=?, tanggal=?, jam_mulai=?, jam_selesai=?, mata_kuliah=?, keterangan=? WHERE id_jadwal=?',
                            'isssssi',
                            [$idLab, $tanggal, $jamMulai, $jamSelesai, $mataKuliah, $keterangan, $idPost]
                        );
                    } catch (mysqli_sql_exception $ex) {
                        db_exec(
                            'UPDATE jadwal_kelas SET id_lab=?, tanggal=?, jam_mulai=?, jam_selesai=?, mata_kuliah=? WHERE id_jadwal=?',
                            'issssi',
                            [$idLab, $tanggal, $jamMulai, $jamSelesai, $mataKuliah, $idPost]
                        );
                    }
                }
            }
        }

        if (!$err && jadwal_has_pj_column()) {
            try {
                db_exec('UPDATE jadwal_kelas SET penanggung_jawab=? WHERE id_jadwal=?', 'si', [$penanggungJawab, $idPost]);
            } catch (Throwable $ex) {}
        }

        if (!$err) {
            log_aksi('ubah_jadwal', '#' . $idPost);
            flash('Jadwal diperbarui.');
            redirect('admin/jadwal.php');
        }
        $editId = $idPost;
    } else {
        $err = simpan_jadwal(user()['id_user'], 'disetujui');
        if (!$err && $penanggungJawab !== '' && jadwal_has_pj_column()) {
            try {
                $idLabBaru = (int)($_POST['id_lab'] ?? 0);
                $tglBaru = trim((string)($_POST['tanggal'] ?? ''));
                $mulaiBaru = trim((string)($_POST['jam_mulai'] ?? ''));
                $selesaiBaru = trim((string)($_POST['jam_selesai'] ?? ''));
                $mkBaru = trim((string)($_POST['mata_kuliah'] ?? ''));
                $lastRow = db_one(
                    'SELECT id_jadwal FROM jadwal_kelas WHERE id_lab=? AND tanggal=? AND jam_mulai=? AND jam_selesai=? AND mata_kuliah=? ORDER BY id_jadwal DESC LIMIT 1',
                    'issss',
                    [$idLabBaru, $tglBaru, $mulaiBaru, $selesaiBaru, $mkBaru]
                );
                if ($lastRow && !empty($lastRow['id_jadwal'])) {
                    db_exec(
                        'UPDATE jadwal_kelas SET penanggung_jawab=? WHERE id_jadwal=?',
                        'si',
                        [$penanggungJawab, (int)$lastRow['id_jadwal']]
                    );
                }
            } catch (Throwable $ex) {}
        }

        if (!$err) {
            log_aksi('tambah_jadwal', trim($_POST['mata_kuliah'] ?? ''));
            flash('Jadwal ditambahkan.');
            redirect('admin/jadwal.php');
        }
    }
}

$judul = 'Jadwal Kelas';
$layout = 'admin';
require __DIR__ . '/../includes/header.php';

$editRow = $editId > 0 ? db_one('SELECT * FROM jadwal_kelas WHERE id_jadwal=?', 'i', [$editId]) : null;
$modalTerbukaAwal = (bool)$editRow || $err !== '';
$rows = db_all('SELECT j.*, l.nama_lab, u.nama FROM jadwal_kelas j JOIN laboratorium l USING(id_lab) JOIN users u USING(id_user) ORDER BY j.tanggal DESC, j.jam_mulai LIMIT 100');
$totalJadwal = count($rows);
$hariIniCount = 0;
$todayStr = date('Y-m-d');
foreach ($rows as $r) {
    if (($r['tanggal'] ?? '') === $todayStr) {
        $hariIniCount++;
    }
}

$pjDefault = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['penanggung_jawab'])) {
    $pjDefault = trim((string)$_POST['penanggung_jawab']);
} elseif ($editRow && isset($editRow['penanggung_jawab'])) {
    $pjDefault = trim((string)$editRow['penanggung_jawab']);
}

function durasi_singkat(string $mulai, string $selesai): string {
    $t1 = strtotime($mulai);
    $t2 = strtotime($selesai);
    if (!$t1 || !$t2 || $t2 <= $t1) return '';
    $menit = (int)round(($t2 - $t1) / 60);
    $jam = intdiv($menit, 60);
    $sisa = $menit % 60;
    if ($jam > 0 && $sisa > 0) return $jam . 'j ' . $sisa . 'm';
    if ($jam > 0) return $jam . ' jam';
    return $sisa . ' mnt';
}
?>
<style>
.jd-banner{
  position:relative;
  overflow:hidden;
  color:#fff;
  background:
    radial-gradient(circle at 88% 20%, rgba(56, 189, 248, .24), transparent 38%),
    linear-gradient(125deg, #0f294a 0%, #164e87 55%, #0e7490 100%);
  border:1px solid rgba(255,255,255,.14);
  border-radius:22px;
  padding:20px 24px;
  margin-bottom:18px;
  display:flex;
  flex-direction:column;
  gap:12px;
  box-shadow:0 16px 36px rgba(15, 23, 42, .14);
}
.jd-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.jd-banner-top{
  position:relative;
  z-index:2;
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:12px;
  flex-wrap:wrap;
}
.jd-banner-top h2{margin:0;color:#fff;font-size:clamp(21px,2.5vw,27px);font-weight:800}
.jd-banner-sub{
  position:relative;
  z-index:2;
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:12px;
  flex-wrap:wrap;
}
.jd-banner-sub p{margin:0;color:rgba(255,255,255,.88);font-size:13.5px}
.jd-clock{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:6px 13px;
  border-radius:99px;
  background:var(--sf);
  border:1px solid color-mix(in srgb,var(--br) 35%,var(--ln));
  font-size:12px;
  font-weight:700;
  color:var(--tx);
  box-shadow:0 4px 12px rgba(2,6,23,.18);
  flex-shrink:0;
}
.jd-clock-dot{width:8px;height:8px;border-radius:50%;background:var(--ok);animation:jdPulse 1.8s infinite}
@keyframes jdPulse{0%,100%{box-shadow:0 0 0 0 color-mix(in srgb,var(--ok) 55%,transparent)}50%{box-shadow:0 0 0 6px transparent}}
.jd-clock-time{font-variant-numeric:tabular-nums;color:var(--br);letter-spacing:.02em}
.jd-badges{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.jd-chip{
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 12px;
  border-radius:99px;
  background:var(--sf);
  border:1px solid var(--ln);
  color:var(--tx);
  font-size:12px;
  font-weight:700;
  transition:transform .16s ease;
}
.jd-chip:hover{transform:translateY(-1px)}
.jd-chip b{color:var(--br)}
.jd-open-btn{
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 14px;
  border-radius:99px;
  font-weight:700;
  cursor:pointer;
  transition:transform .18s ease, box-shadow .18s ease;
}
.jd-open-btn:hover{
  transform:translateY(-2px);
  box-shadow:0 8px 18px rgba(2,6,23,.25);
}

.jd-table-card{border-radius:18px;overflow:hidden}
.jd-table th{white-space:nowrap}
tr.jd-row{
  opacity:0;
  transform:translateX(-10px);
  animation:jdRowIn .44s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--row-delay, 0ms);
  transition:background-color .18s ease, transform .18s ease;
}
tr.jd-row:hover{
  background-color:rgba(59,130,246,.05);
  transform:translateX(3px);
}
@keyframes jdRowIn{
  to{opacity:1;transform:translateX(0)}
}
.jd-row.is-editing{background:color-mix(in srgb,var(--br) 8%,transparent)}
.jd-time-box{display:inline-flex;flex-direction:column;gap:3px}
.jd-time{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;font-variant-numeric:tabular-nums;color:var(--br);background:linear-gradient(90deg,color-mix(in srgb,var(--br) 14%,transparent),color-mix(in srgb,var(--br2) 10%,transparent));border:1px solid color-mix(in srgb,var(--br) 24%,transparent);padding:4px 9px;border-radius:9px;white-space:nowrap}
.jd-time-sub{display:inline-flex;align-items:center;gap:5px;font-size:10.5px;font-weight:600;color:var(--mu);padding-left:2px}
.jd-state-live{color:var(--ok);font-weight:700}
.jd-state-live::before{content:"";display:inline-block;width:6px;height:6px;border-radius:50%;background:var(--ok);margin-right:4px;animation:jdPulse 1.6s infinite}
.jd-state-upcoming{color:var(--br2,var(--br));font-weight:700}
.jd-state-done{color:var(--mu)}
.jd-course{font-weight:700;font-size:13.5px;display:block}
.jd-pic{font-size:12px;color:var(--mu)}
.jd-aksi{display:flex;gap:6px;align-items:center;flex-wrap:nowrap}
.jd-aksi .btn{transition:transform .16s ease}
.jd-aksi .btn:hover{transform:translateY(-1px)}

.jd-popup-backdrop{position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.58);backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;padding:18px;overflow-y:auto}
.jd-popup-backdrop.is-open{display:flex}
.jd-popup-card{position:relative;width:100%;max-width:480px;max-height:calc(100vh - 36px);overflow-y:auto;border-radius:20px;border:1px solid var(--ln);border-top:4px solid var(--br);background:var(--sf);color:var(--tx);padding:20px 22px;box-shadow:0 26px 64px rgba(2,6,23,.35);animation:jdPopIn .2s cubic-bezier(.16,1,.3,1)}
@keyframes jdPopIn{
  from{opacity:0;transform:translateY(12px) scale(.97)}
  to{opacity:1;transform:translateY(0) scale(1)}
}
.jd-form-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:14px}
.jd-form-head h3{margin:0;font-size:17px}
.jd-form-head p{margin:3px 0 0;font-size:12.5px;color:var(--mu)}
.jd-head-right{display:flex;align-items:center;gap:6px;flex-shrink:0}
.jd-live-tag{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;font-weight:700;color:var(--ok);background:#14a37f1c;padding:4px 10px;border-radius:99px}
.jd-live-tag::before{content:"";width:7px;height:7px;border-radius:50%;background:var(--ok);box-shadow:0 0 0 3px #14a37f33}
.jd-edit-tag{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;font-weight:700;color:#b45309;background:rgba(245,158,11,.16);padding:4px 10px;border-radius:99px}
.jd-close-btn{border:1px solid var(--ln);background:var(--bg);color:var(--tx);border-radius:99px;width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;cursor:pointer;line-height:1;transition:transform .16s ease,color .16s ease,border-color .16s ease}
.jd-close-btn:hover{border-color:var(--br);color:var(--br);transform:rotate(90deg)}

.jd-pj-box{
  display:block !important;
  width:100% !important;
  max-width:100% !important;
  min-width:0 !important;
  grid-column:1 / -1 !important;
  flex:1 1 100% !important;
  margin-top:12px !important;
  margin-bottom:4px !important;
  box-sizing:border-box !important;
}
.jd-pj-box label{
  display:block !important;
  width:100% !important;
  font-size:12px;
  font-weight:700;
  color:var(--tx);
  margin-bottom:5px;
}
.jd-pj-box input{
  display:block !important;
  width:100% !important;
  max-width:100% !important;
  min-width:0 !important;
  box-sizing:border-box !important;
  padding:9px 12px !important;
  margin:0 !important;
  border-radius:10px;
  border:1px solid var(--ln);
  background:var(--bg);
  color:var(--tx);
  font:inherit;
  font-size:13px;
  transition:border-color .16s ease, box-shadow .16s ease, transform .16s ease;
}
.jd-pj-box input:focus{
  outline:none;
  border-color:var(--br);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--br) 16%, transparent);
  transform:translateY(-1px);
}

.jd-presets{margin-bottom:12px}
.jd-presets-lbl{display:flex;justify-content:space-between;align-items:center;font-size:11.5px;font-weight:700;color:var(--mu);text-transform:uppercase;letter-spacing:.04em;margin-bottom:6px}
.jd-dur-pill{font-variant-numeric:tabular-nums;text-transform:none;letter-spacing:0;background:color-mix(in srgb,var(--br) 12%,var(--sf));color:var(--br);padding:2px 8px;border-radius:99px;font-size:11px}
.jd-preset-row{display:flex;gap:6px;flex-wrap:wrap}
.jd-preset-btn{border:1px solid var(--ln);background:var(--bg);color:var(--tx);border-radius:99px;padding:5px 11px;font-size:11.5px;font-weight:600;font-variant-numeric:tabular-nums;cursor:pointer;transition:transform .15s ease,border-color .15s ease,background-color .15s ease,color .15s ease}
.jd-preset-btn:hover,.jd-preset-btn.is-active{border-color:var(--br);background:color-mix(in srgb,var(--br) 14%,var(--sf));color:var(--br);transform:translateY(-1px)}
.jd-preview{margin-top:14px;padding:12px 14px;border-radius:14px;background:color-mix(in srgb,var(--br2) 7%,var(--bg));border:1px dashed color-mix(in srgb,var(--br2) 45%,var(--ln));transition:border-color .18s ease}
.jd-preview-top{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:11px;font-weight:700;color:var(--mu);text-transform:uppercase;letter-spacing:.04em;margin-bottom:4px}
.jd-preview-dur{color:var(--br);font-variant-numeric:tabular-nums}
.jd-preview-title{font-size:13.5px;font-weight:700;color:var(--tx)}
.jd-preview-sub{font-size:12px;color:var(--mu);margin-top:2px;font-variant-numeric:tabular-nums}

.jd-actions-bar{
  display:flex !important;
  justify-content:flex-end !important;
  align-items:center !important;
  gap:10px !important;
  width:100% !important;
  grid-column:1 / -1 !important;
  flex:1 1 100% !important;
  margin-top:12px !important;
  margin-bottom:2px !important;
}
.jd-popup-card .jd-actions-bar button,
.jd-popup-card .jd-actions-bar input[type="submit"],
.jd-popup-card .jd-actions-bar a.btn{
  width:auto !important;
  min-width:110px;
  height:36px !important;
  margin:0 !important;
  padding:0 16px !important;
  border-radius:10px !important;
  font-size:13px !important;
  font-weight:700 !important;
  line-height:36px !important;
  display:inline-flex !important;
  align-items:center !important;
  justify-content:center !important;
  text-decoration:none !important;
  box-sizing:border-box !important;
  flex:0 0 auto !important;
  transition:transform .16s ease, box-shadow .16s ease !important;
}
.jd-popup-card .jd-actions-bar button:hover,
.jd-popup-card .jd-actions-bar input[type="submit"]:hover,
.jd-popup-card .jd-actions-bar a.btn:hover{
  transform:translateY(-2px) !important;
}
.jd-empty{text-align:center;padding:24px 12px;color:var(--mu)}

@media (prefers-reduced-motion: reduce){
  .jd-canvas, .jd-clock-dot, .jd-state-live::before, tr.jd-row, .jd-popup-card, .jd-close-btn{
    animation:none !important;
    transition:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="jd-banner" id="jdBanner">
 <canvas class="jd-canvas" id="jdConstellation" aria-hidden="true"></canvas>
 <div class="jd-banner-top">
  <h2>Jadwal Kelas Laboratorium</h2>
  <div class="jd-clock" title="Waktu saat ini">
   <span class="jd-clock-dot"></span>
   <span>Jam</span>
   <span class="jd-clock-time" id="jdLiveClock"><?= date('H:i:s') ?></span>
  </div>
 </div>
 <div class="jd-banner-sub">
  <p>Kelola jadwal praktikum dan penggunaan ruang lab. Jadwal yang diinput pengelola otomatis berstatus <strong>Disetujui</strong>.</p>
  <div class="jd-badges">
   <span class="jd-chip">Hari Ini: <b><?= $hariIniCount ?></b></span>
   <span class="jd-chip">Tercatat: <b><?= $totalJadwal ?></b></span>
   <button type="button" class="btn sm jd-open-btn" id="btnBukaPopupJadwal">+ Tambah Jadwal</button>
  </div>
 </div>
</div>

<div class="card tw jd-table-card">
 <table class="jd-table">
  <tr>
   <th>Tanggal</th>
   <th>Waktu</th>
   <th>Lab</th>
   <th>Kegiatan</th>
   <th>Status</th>
   <th>Aksi</th>
  </tr>
  <?php foreach ($rows as $idx => $r):
    $dur = durasi_singkat($r['jam_mulai'], $r['jam_selesai']);
    $isEditing = $editRow && ((int)$editRow['id_jadwal'] === (int)$r['id_jadwal']);
    $pjTampil = trim((string)($r['penanggung_jawab'] ?? ''));
    $namaTampil = $pjTampil !== '' ? $pjTampil : ($r['nama'] ?? '');
  ?>
   <tr class="jd-row <?= $isEditing ? 'is-editing' : '' ?>"
       style="--row-delay:<?= min($idx, 12) * 45 ?>ms"
       data-tgl="<?= e($r['tanggal']) ?>"
       data-mulai="<?= e(substr($r['jam_mulai'], 0, 5)) ?>"
       data-selesai="<?= e(substr($r['jam_selesai'], 0, 5)) ?>">
    <td><strong><?= tgl($r['tanggal']) ?></strong></td>
    <td>
     <div class="jd-time-box">
      <span class="jd-time"><?= jam($r['jam_mulai']) ?>–<?= jam($r['jam_selesai']) ?></span>
      <span class="jd-time-sub">
       <?php if ($dur): ?><span><?= e($dur) ?></span><span>·</span><?php endif; ?>
       <span class="jd-state-label"></span>
      </span>
     </div>
    </td>
    <td><?= e($r['nama_lab']) ?></td>
    <td>
     <span class="jd-course"><?= e($r['mata_kuliah']) ?></span>
     <span class="jd-pic"><?= e($namaTampil) ?></span>
    </td>
    <td><?= badge($r['status']) ?></td>
    <td>
     <div class="jd-aksi">
      <a class="btn gh sm" href="?edit=<?= (int)$r['id_jadwal'] ?>">Ubah</a>
      <form method="post" class="inl">
       <?= csrf_field() ?>
       <button class="btn sm er" name="hapus" value="<?= (int)$r['id_jadwal'] ?>" data-confirm="Hapus jadwal ini?">Hapus</button>
      </form>
     </div>
    </td>
   </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?>
   <tr><td colspan="6" class="jd-empty">Belum ada jadwal kelas yang tercatat.</td></tr>
  <?php endif; ?>
 </table>
</div>

<div class="jd-popup-backdrop <?= $modalTerbukaAwal ? 'is-open' : '' ?>" id="jdPopupModal" role="dialog" aria-modal="true" aria-labelledby="jdPopupTitle">
 <div class="jd-popup-card" id="jdFormBox">
  <div class="jd-form-head">
   <div>
    <h3 id="jdPopupTitle"><?= $editRow ? 'Ubah Jadwal #' . (int)$editRow['id_jadwal'] : 'Tambah Jadwal Baru' ?></h3>
    <p><?= $editRow ? 'Perbarui detail sesi lab lalu simpan perubahan.' : 'Isi detail sesi lab lalu simpan ke agenda.' ?></p>
   </div>
   <div class="jd-head-right">
    <?php if ($editRow): ?>
     <span class="jd-edit-tag">Mode Ubah</span>
    <?php else: ?>
     <span class="jd-live-tag">Auto-Setujui</span>
    <?php endif; ?>
    <button type="button" class="jd-close-btn" id="btnTutupPopupJadwal" title="Tutup" aria-label="Tutup">&times;</button>
   </div>
  </div>

  <?php if ($err): ?>
   <div class="flash err"><?= e($err) ?></div>
  <?php endif; ?>

  <div class="jd-presets">
   <span class="jd-presets-lbl">
    <span>Isi Cepat Hari & Sesi</span>
    <span class="jd-dur-pill" id="jdDurBadge">Durasi: -</span>
   </span>
   <div class="jd-preset-row">
    <button type="button" class="jd-preset-btn" data-day="today">Hari Ini</button>
    <button type="button" class="jd-preset-btn" data-day="tomorrow">Besok</button>
    <button type="button" class="jd-preset-btn" data-start="08:00" data-end="10:30">08:00–10:30</button>
    <button type="button" class="jd-preset-btn" data-start="10:30" data-end="13:00">10:30–13:00</button>
    <button type="button" class="jd-preset-btn" data-start="13:30" data-end="16:00">13:30–16:00</button>
   </div>
  </div>

  <div id="jdFormWrap">
   <?php form_jadwal($editRow); ?>
  </div>

  <div class="jd-pj-box" id="jdPjFieldBox">
   <label for="jdPenanggungJawab">Nama Penanggung Jawab</label>
   <input type="text" id="jdPenanggungJawab" name="penanggung_jawab" value="<?= e($pjDefault) ?>" placeholder="Contoh: Nama Dosen / Asisten Lab">
  </div>

  <div class="jd-preview" id="jdPreview">
   <div class="jd-preview-top">
    <span><?= $editRow ? 'Pratinjau Perubahan' : 'Pratinjau Jadwal' ?></span>
    <span class="jd-preview-dur" id="pvDur"></span>
   </div>
   <div class="jd-preview-title" id="pvTitle">Mata Kuliah / Kegiatan Praktikum</div>
   <div class="jd-preview-sub" id="pvMeta">Pilih laboratorium, tanggal, dan jam</div>
  </div>
 </div>
</div>

<script>
(function() {
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 0. Animasi Titik & Garis Penghubung pada Banner Jadwal
  const canvas = document.getElementById('jdConstellation');
  const boxBanner = document.getElementById('jdBanner');
  if (canvas && boxBanner && !reduceMotion) {
    const ctx = canvas.getContext('2d');
    let cw = 0, ch = 0, pts = [];

    function resizeBanner() {
      const r = boxBanner.getBoundingClientRect();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      cw = Math.max(1, Math.floor(r.width));
      ch = Math.max(1, Math.floor(r.height));
      canvas.width = Math.floor(cw * dpr);
      canvas.height = Math.floor(ch * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      const n = Math.max(14, Math.min(30, Math.floor((cw * ch) / 14000)));
      pts = Array.from({ length: n }, (_, i) => ({
        x: Math.random() * cw,
        y: Math.random() * ch,
        vx: (Math.random() - 0.5) * 0.5,
        vy: (Math.random() - 0.5) * 0.5,
        r: i % 6 === 0 ? 3 : 1.6,
        gold: i % 7 === 0
      }));
    }

    function tickBanner() {
      ctx.clearRect(0, 0, cw, ch);
      const maxD = 135;
      for (let i = 0; i < pts.length; i++) {
        const a = pts[i];
        a.x += a.vx;
        a.y += a.vy;
        if (a.x <= 0 || a.x >= cw) a.vx *= -1;
        if (a.y <= 0 || a.y >= ch) a.vy *= -1;

        for (let j = i + 1; j < pts.length; j++) {
          const b = pts[j];
          const d = Math.hypot(a.x - b.x, a.y - b.y);
          if (d < maxD) {
            ctx.beginPath();
            ctx.strokeStyle = `rgba(224, 242, 254, ${((1 - d / maxD) * 0.32).toFixed(3)})`;
            ctx.lineWidth = 1;
            ctx.moveTo(a.x, a.y);
            ctx.lineTo(b.x, b.y);
            ctx.stroke();
          }
        }
        ctx.beginPath();
        ctx.arc(a.x, a.y, a.r, 0, Math.PI * 2);
        ctx.fillStyle = a.gold ? 'rgba(254, 240, 138, 0.9)' : 'rgba(224, 242, 254, 0.78)';
        ctx.fill();
      }
      requestAnimationFrame(tickBanner);
    }

    window.addEventListener('resize', resizeBanner);
    resizeBanner();
    requestAnimationFrame(tickBanner);
  }

  const popup = document.getElementById('jdPopupModal');
  const openBtn = document.getElementById('btnBukaPopupJadwal');
  const closeBtn = document.getElementById('btnTutupPopupJadwal');

  function setModalVisible(show) {
    if (!popup) return;
    popup.classList.toggle('is-open', show);
    popup.style.display = show ? 'flex' : 'none';
    document.body.style.overflow = show ? 'hidden' : '';
    if (show) {
      const firstField = popup.querySelector('input:not([type="hidden"]), select, textarea');
      if (firstField) {
        setTimeout(() => firstField.focus({ preventScroll: true }), 30);
      }
    }
  }

  setModalVisible(<?= $modalTerbukaAwal ? 'true' : 'false' ?>);

  if (openBtn) {
    openBtn.addEventListener('click', function(e) {
      e.preventDefault();
      setModalVisible(true);
    });
  }
  if (closeBtn) {
    closeBtn.addEventListener('click', function(e) {
      e.preventDefault();
      setModalVisible(false);
    });
  }
  if (popup) {
    popup.addEventListener('click', function(e) {
      if (e.target === popup) setModalVisible(false);
    });
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && popup && popup.style.display === 'flex') {
      setModalVisible(false);
    }
  });

  const clockEl = document.getElementById('jdLiveClock');
  const rows = Array.from(document.querySelectorAll('.jd-row'));

  function pad2(n) {
    return String(n).padStart(2, '0');
  }

  function updateClockAndStates() {
    const now = new Date();
    if (clockEl) {
      clockEl.textContent = `${pad2(now.getHours())}:${pad2(now.getMinutes())}:${pad2(now.getSeconds())}`;
    }
    const today = `${now.getFullYear()}-${pad2(now.getMonth() + 1)}-${pad2(now.getDate())}`;
    const nowHm = `${pad2(now.getHours())}:${pad2(now.getMinutes())}`;

    rows.forEach((tr) => {
      const label = tr.querySelector('.jd-state-label');
      if (!label) return;
      const tglVal = tr.dataset.tgl || '';
      const mulai = tr.dataset.mulai || '';
      const selesai = tr.dataset.selesai || '';
      label.classList.remove('jd-state-live', 'jd-state-upcoming', 'jd-state-done');

      if (!tglVal || !mulai) {
        label.textContent = '';
        return;
      }
      if (tglVal < today || (tglVal === today && selesai && nowHm > selesai)) {
        label.textContent = 'Selesai';
        label.classList.add('jd-state-done');
      } else if (tglVal === today && nowHm >= mulai && (!selesai || nowHm <= selesai)) {
        label.textContent = 'Berlangsung';
        label.classList.add('jd-state-live');
      } else {
        label.textContent = tglVal === today ? 'Akan Datang' : 'Terjadwal';
        label.classList.add('jd-state-upcoming');
      }
    });
  }

  updateClockAndStates();
  setInterval(updateClockAndStates, 1000);

  const box = document.getElementById('jdFormBox');
  const formWrap = document.getElementById('jdFormWrap');
  const pjBox = document.getElementById('jdPjFieldBox');
  const pjInput = document.getElementById('jdPenanggungJawab');
  const previewBox = document.getElementById('jdPreview');
  const form = box ? box.querySelector('form') : null;
  if (!form) return;

  if (form.id && pjInput) {
    pjInput.setAttribute('form', form.id);
  }

  const submitBtn = box ? box.querySelector('button[type="submit"], input[type="submit"]') : null;
  let actionsBar = box ? box.querySelector('.jd-actions-bar') : null;
  if (submitBtn && !actionsBar) {
    actionsBar = document.createElement('div');
    actionsBar.className = 'jd-actions-bar';
  }

  if (submitBtn && actionsBar) {
    submitBtn.className = 'btn jd-submit';
    if (submitBtn.tagName === 'BUTTON') {
      submitBtn.textContent = <?= $editRow ? "'Simpan Perubahan'" : "'Simpan'" ?>;
    } else if (submitBtn.tagName === 'INPUT') {
      submitBtn.value = <?= $editRow ? "'Simpan Perubahan'" : "'Simpan'" ?>;
    }

    actionsBar.innerHTML = '';

    <?php if ($editRow): ?>
    const cancelLink = document.createElement('a');
    cancelLink.href = '<?= url('admin/jadwal.php') ?>';
    cancelLink.className = 'btn gh jd-cancel-btn';
    cancelLink.textContent = 'Batal';
    actionsBar.appendChild(cancelLink);
    <?php endif; ?>

    actionsBar.appendChild(submitBtn);
  }

  const editData = <?= $editRow ? json_encode([
    'id_jadwal' => (int)$editRow['id_jadwal'],
    'id_lab' => (string)($editRow['id_lab'] ?? ''),
    'tanggal' => (string)($editRow['tanggal'] ?? ''),
    'jam_mulai' => substr((string)($editRow['jam_mulai'] ?? ''), 0, 5),
    'jam_selesai' => substr((string)($editRow['jam_selesai'] ?? ''), 0, 5),
    'mata_kuliah' => (string)($editRow['mata_kuliah'] ?? ''),
    'keterangan' => (string)($editRow['keterangan'] ?? ''),
  ], JSON_UNESCAPED_UNICODE) : 'null' ?>;

  const dateInput = form.querySelector('input[type="date"], input[name*="tanggal"]');
  const timeInputs = Array.from(form.querySelectorAll('input[type="time"], input[name*="jam"]'));
  const startInput = form.querySelector('input[name*="mulai"]') || timeInputs[0] || null;
  const endInput = form.querySelector('input[name*="selesai"]') || timeInputs[1] || null;
  const labSelect = form.querySelector('select[name*="lab"]');
  const textInputs = Array.from(form.querySelectorAll('input[type="text"], textarea')).filter((el) => el !== pjInput);
  const courseInput = form.querySelector('input[name*="kuliah"], input[name*="kegiatan"], input[name*="matkul"]') || textInputs[0] || null;
  const noteInput = form.querySelector('input[name*="keterangan"], textarea[name*="keterangan"]') || (textInputs.length > 1 ? textInputs[textInputs.length - 1] : null);

  if (pjBox) {
    const anchorTimeField = endInput || startInput;
    if (anchorTimeField && formWrap && formWrap.contains(anchorTimeField)) {
      const fieldWrapper = anchorTimeField.closest('.row, .grid, .form-row, .field, .form-group, div');
      if (fieldWrapper && fieldWrapper !== formWrap && fieldWrapper !== form && formWrap.contains(fieldWrapper)) {
        fieldWrapper.insertAdjacentElement('afterend', pjBox);
      } else {
        anchorTimeField.insertAdjacentElement('afterend', pjBox);
      }
    } else if (previewBox && previewBox.parentNode) {
      previewBox.parentNode.insertBefore(pjBox, previewBox);
    }

    if (actionsBar) {
      pjBox.insertAdjacentElement('afterend', actionsBar);
    }
  }

  if (editData) {
    let hid = form.querySelector('input[name="id_jadwal"]');
    if (!hid) {
      hid = document.createElement('input');
      hid.type = 'hidden';
      hid.name = 'id_jadwal';
      form.prepend(hid);
    }
    hid.value = editData.id_jadwal;
    if (labSelect && editData.id_lab) labSelect.value = editData.id_lab;
    if (dateInput && editData.tanggal && !dateInput.value) dateInput.value = editData.tanggal;
    if (startInput && editData.jam_mulai && !startInput.value) startInput.value = editData.jam_mulai;
    if (endInput && editData.jam_selesai && !endInput.value) endInput.value = editData.jam_selesai;
    if (courseInput && editData.mata_kuliah && !courseInput.value) courseInput.value = editData.mata_kuliah;
    if (noteInput && editData.keterangan && !noteInput.value) noteInput.value = editData.keterangan;
  }

  const pvTitle = document.getElementById('pvTitle');
  const pvMeta = document.getElementById('pvMeta');
  const pvDur = document.getElementById('pvDur');
  const durBadge = document.getElementById('jdDurBadge');
  const presetBtns = box ? Array.from(box.querySelectorAll('.jd-preset-btn')) : [];

  function fmtDateLocal(offsetDays) {
    const d = new Date();
    d.setDate(d.getDate() + offsetDays);
    return `${d.getFullYear()}-${pad2(d.getMonth() + 1)}-${pad2(d.getDate())}`;
  }

  function calcDurationText(startVal, endVal) {
    if (!startVal || !endVal) return '';
    const [sh, sm] = startVal.split(':').map(Number);
    const [eh, em] = endVal.split(':').map(Number);
    if ([sh, sm, eh, em].some(Number.isNaN)) return '';
    const diff = (eh * 60 + em) - (sh * 60 + sm);
    if (diff <= 0) return 'Jam selesai < mulai';
    const j = Math.floor(diff / 60);
    const m = diff % 60;
    if (j > 0 && m > 0) return `${j} jam ${m} menit`;
    if (j > 0) return `${j} jam`;
    return `${m} menit`;
  }

  function syncActivePresets() {
    const today = fmtDateLocal(0);
    const tomorrow = fmtDateLocal(1);
    const dVal = dateInput ? dateInput.value : '';
    const sVal = startInput ? startInput.value : '';
    const eVal = endInput ? endInput.value : '';

    presetBtns.forEach((btn) => {
      let active = false;
      if (btn.dataset.day === 'today') active = dVal === today;
      else if (btn.dataset.day === 'tomorrow') active = dVal === tomorrow;
      else if (btn.dataset.start && btn.dataset.end) {
        active = sVal === btn.dataset.start && eVal === btn.dataset.end;
      }
      btn.classList.toggle('is-active', active);
    });
  }

  function refreshPreview() {
    const mk = (courseInput && courseInput.value.trim()) ? courseInput.value.trim() : 'Mata Kuliah / Kegiatan Praktikum';
    const pj = (pjInput && pjInput.value.trim()) ? ` · PJ: ${pjInput.value.trim()}` : '';
    const labName = (labSelect && labSelect.selectedIndex >= 0 && labSelect.options[labSelect.selectedIndex].value !== '0')
      ? labSelect.options[labSelect.selectedIndex].text.trim()
      : 'Laboratorium belum dipilih';
    const tglVal = (dateInput && dateInput.value) ? dateInput.value : 'Tanggal belum dipilih';
    const sVal = startInput ? startInput.value : '';
    const eVal = endInput ? endInput.value : '';
    const jamStr = (sVal && eVal) ? `${sVal}–${eVal}` : (sVal || 'Jam belum diatur');
    const durText = calcDurationText(sVal, eVal);

    if (pvTitle) pvTitle.textContent = mk;
    if (pvMeta) pvMeta.textContent = `${labName} · ${tglVal} · ${jamStr}${pj}`;
    if (pvDur) pvDur.textContent = durText;
    if (durBadge) durBadge.textContent = durText ? `Durasi: ${durText}` : 'Durasi: -';
    syncActivePresets();
  }

  presetBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      if (btn.dataset.day === 'today' && dateInput) {
        dateInput.value = fmtDateLocal(0);
        dateInput.dispatchEvent(new Event('change', { bubbles: true }));
      } else if (btn.dataset.day === 'tomorrow' && dateInput) {
        dateInput.value = fmtDateLocal(1);
        dateInput.dispatchEvent(new Event('change', { bubbles: true }));
      }
      if (btn.dataset.start && startInput) {
        startInput.value = btn.dataset.start;
        startInput.dispatchEvent(new Event('change', { bubbles: true }));
      }
      if (btn.dataset.end && endInput) {
        endInput.value = btn.dataset.end;
        endInput.dispatchEvent(new Event('change', { bubbles: true }));
      }
      refreshPreview();
    });
  });

  form.addEventListener('input', refreshPreview);
  form.addEventListener('change', refreshPreview);
  if (pjInput) {
    pjInput.addEventListener('input', refreshPreview);
  }
  refreshPreview();
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>