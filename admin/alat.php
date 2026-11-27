<?php
require __DIR__ . '/../includes/functions.php';
require_staff();

$kategoriList = [
    'Mikroskopi',
    'Analisis Kimia',
    'Analisis Fisika',
    'Peralatan Kontrol Suhu',
    'Preparasi Sampel',
    'Analisis Biologi',
    'Lainnya',
];

function upload_gambar_alat(array $file, ?string $lama = null): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'nama' => $lama];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'pesan' => 'Gagal mengunggah file gambar.'];
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        return ['ok' => false, 'pesan' => 'Ukuran gambar maksimal 4 MB.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allow = ['jpg', 'jpeg', 'png', 'webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) finfo_close($finfo);
    $mimes = ['image/jpeg', 'image/png', 'image/webp'];

    if (!in_array($ext, $allow, true) || !in_array($mime, $mimes, true)) {
        return ['ok' => false, 'pesan' => 'Format gambar harus JPG, PNG, atau WEBP.'];
    }

    $dir = __DIR__ . '/../uploads/alat';
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        return ['ok' => false, 'pesan' => 'Folder uploads/alat tidak dapat dibuat.'];
    }

    $namaBaru = 'alat_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $namaBaru)) {
        return ['ok' => false, 'pesan' => 'Gagal menyimpan file gambar ke server.'];
    }

    if ($lama && is_file($dir . '/' . $lama)) {
        @unlink($dir . '/' . $lama);
    }
    return ['ok' => true, 'nama' => $namaBaru];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['hapus'])) {
        $idHapus = (int)$_POST['hapus'];
        $rowHapus = db_one('SELECT gambar FROM alat WHERE id_alat=?', 'i', [$idHapus]);
        try {
            db_exec('DELETE FROM alat WHERE id_alat=?', 'i', [$idHapus]);
            if (!empty($rowHapus['gambar'])) {
                $pathHapus = __DIR__ . '/../uploads/alat/' . $rowHapus['gambar'];
                if (is_file($pathHapus)) @unlink($pathHapus);
            }
            log_aksi('hapus_alat', '#' . $idHapus);
            flash('Alat dihapus.');
        } catch (mysqli_sql_exception $ex) {
            flash('Alat tidak dapat dihapus.', 'err');
        }
        redirect('admin/alat.php');
    }

    $id = (int)($_POST['id_alat'] ?? 0);
    $nama = trim($_POST['nama_alat'] ?? '');
    $katInput = trim($_POST['kategori'] ?? '');
    $kategori = in_array($katInput, $kategoriList, true) ? $katInput : 'Lainnya';
    $jml = max(0, (int)$_POST['jumlah']);
    $lab = (int)$_POST['id_lab'] ?: null;
    $jenis = $_POST['jenis'] === 'analisis' ? 'analisis' : 'umum';
    $kond = in_array($_POST['kondisi'], ['baik', 'rusak ringan', 'perawatan'], true) ? $_POST['kondisi'] : 'baik';

    if (!$nama) {
        flash('Nama alat wajib diisi.', 'err');
        redirect('admin/alat.php');
    }

    $existing = $id ? db_one('SELECT gambar FROM alat WHERE id_alat=?', 'i', [$id]) : null;
    $up = upload_gambar_alat($_FILES['gambar'] ?? [], $existing['gambar'] ?? null);
    if (!$up['ok']) {
        flash($up['pesan'], 'err');
        redirect('admin/alat.php' . ($id ? '?edit=' . $id : ''));
    }
    $gambar = $up['nama'];

    if ($id) {
        $dipinjam = db_val("SELECT COALESCE(SUM(jumlah),0) FROM peminjaman WHERE id_alat=? AND status='dipinjam'", 'i', [$id]);
        db_exec('UPDATE alat SET id_lab=?,nama_alat=?,kategori=?,jenis=?,jumlah=?,jumlah_tersedia=?,kondisi=?,keterangan=?,gambar=? WHERE id_alat=?', 'isssiisssi',
            [$lab, $nama, $kategori, $jenis, $jml, max(0, $jml - $dipinjam), $kond, trim($_POST['keterangan']), $gambar, $id]);
        flash('Alat diperbarui.');
    } else {
        db_exec('INSERT INTO alat(id_lab,nama_alat,kategori,jenis,jumlah,jumlah_tersedia,kondisi,keterangan,gambar) VALUES(?,?,?,?,?,?,?,?,?)', 'isssiisss',
            [$lab, $nama, $kategori, $jenis, $jml, $jml, $kond, trim($_POST['keterangan']), $gambar]);
        flash('Alat ditambahkan.');
    }
    log_aksi('simpan_alat', $nama);
    redirect('admin/alat.php');
}

$judul = 'Data Alat';
$layout = 'admin';
require __DIR__ . '/../includes/header.php';

$edit = isset($_GET['edit']) ? db_one('SELECT * FROM alat WHERE id_alat=?', 'i', [(int)$_GET['edit']]) : null;
$modalTerbukaAwal = (bool)$edit;
$rows = db_all('SELECT a.*, l.nama_lab FROM alat a LEFT JOIN laboratorium l USING(id_lab) ORDER BY a.nama_alat');
$labs = db_all('SELECT * FROM laboratorium ORDER BY nama_lab');

$katTerpilih = $edit['kategori'] ?? 'Mikroskopi';
if (!in_array($katTerpilih, $kategoriList, true)) {
    $katTerpilih = 'Lainnya';
}

$totalJenis = count($rows);
$totalUnit = 0;
$totalTersedia = 0;
$perluPerhatian = 0;
foreach ($rows as $item) {
    $totalUnit += (int)$item['jumlah'];
    $totalTersedia += (int)$item['jumlah_tersedia'];
    if (($item['kondisi'] ?? 'baik') !== 'baik') {
        $perluPerhatian++;
    }
}
?>
<style>
.alat-banner{
  position:relative;
  overflow:hidden;
  border-radius:20px;
  padding:20px 24px;
  margin-bottom:16px;
  color:#fff;
  background:
    radial-gradient(circle at 88% 20%, rgba(56, 189, 248, .24), transparent 38%),
    linear-gradient(125deg, #0f294a 0%, #164e87 55%, #0e7490 100%);
  box-shadow:0 14px 32px rgba(15, 23, 42, .12);
}
.alat-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.alat-top-bar{
  position:relative;
  z-index:2;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  flex-wrap:wrap;
}
.alat-top-bar h2{margin:0;color:#fff;font-size:clamp(20px,2.5vw,27px);font-weight:800}
.alat-top-bar p{margin:4px 0 0;font-size:13px;color:rgba(255,255,255,.86)}
.alat-open-btn{
  display:inline-flex;
  align-items:center;
  gap:6px;
  border-radius:99px;
  font-weight:700;
  cursor:pointer;
  transition:transform .18s ease, box-shadow .18s ease;
}
.alat-open-btn:hover{
  transform:translateY(-2px);
  box-shadow:0 8px 18px rgba(2,6,23,.25);
}

.alat-kpis{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
  gap:12px;
  margin-bottom:16px;
}
.alat-kpi{
  background:var(--sf, #fff);
  border:1px solid var(--ln, #e5e7eb);
  border-radius:14px;
  padding:13px 15px;
  opacity:0;
  transform:translateY(10px);
  animation:alatKpiIn .45s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--kpi-delay, 0ms);
  transition:transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.alat-kpi:hover{
  transform:translateY(-3px);
  border-color:#93c5fd;
  box-shadow:0 10px 22px rgba(15,23,42,.07);
}
@keyframes alatKpiIn{
  to{opacity:1;transform:translateY(0)}
}
.alat-kpi-label{font-size:12px;color:var(--mu, #6b7280);margin-bottom:4px}
.alat-kpi-val{font-size:21px;font-weight:800;line-height:1.2}

.alat-table-card{border-radius:18px;overflow:hidden}
.alat-toolbar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin-bottom:14px}
.alat-filters{display:flex;flex-wrap:wrap;gap:8px;flex:1}
.alat-filters input,.alat-filters select{
  margin:0;
  min-width:170px;
  transition:border-color .16s ease, box-shadow .16s ease, transform .16s ease;
}
.alat-filters input:focus,.alat-filters select:focus{
  outline:none;
  transform:translateY(-1px);
}
.alat-item{display:flex;align-items:center;gap:12px}
.alat-thumb{
  width:46px;
  height:46px;
  border-radius:10px;
  object-fit:cover;
  border:1px solid var(--ln, #e5e7eb);
  flex-shrink:0;
  background:var(--bg, #f8fafc);
  transition:transform .2s ease;
}
tr.baris-alat{
  opacity:0;
  transform:translateX(-10px);
  animation:alatRowIn .44s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--row-delay, 0ms);
  transition:background-color .18s ease, transform .18s ease;
}
tr.baris-alat:hover{
  background-color:rgba(59,130,246,.05);
  transform:translateX(3px);
}
tr.baris-alat:hover .alat-thumb{
  transform:scale(1.06);
}
@keyframes alatRowIn{
  to{opacity:1;transform:translateX(0)}
}
.alat-thumb-empty{display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:600;color:var(--mu, #6b7280)}
.alat-meta{font-size:12px;color:var(--mu, #6b7280);margin-top:2px}
.alat-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:rgba(59,130,246,.1);color:#2563eb;text-transform:capitalize}
.alat-stok-num{font-weight:700}
.alat-stok-sub{display:block;font-size:11px;color:var(--mu, #6b7280)}
.alat-aksi{display:flex;gap:6px;align-items:center;justify-content:flex-end;flex-wrap:wrap}
.alat-aksi .btn{transition:transform .16s ease}
.alat-aksi .btn:hover{transform:translateY(-1px)}
.alat-empty{text-align:center;padding:28px 12px;color:var(--mu, #6b7280)}

/* Pop-up Modal Tengah */
.alat-popup-backdrop{
  position:fixed;
  inset:0;
  z-index:9999;
  background:rgba(15,23,42,.58);
  backdrop-filter:blur(4px);
  display:none;
  align-items:center;
  justify-content:center;
  padding:18px;
  overflow-y:auto;
}
.alat-popup-backdrop.is-open{
  display:flex;
}
.alat-popup-card{
  position:relative;
  width:100%;
  max-width:520px;
  max-height:calc(100vh - 36px);
  overflow-y:auto;
  border-radius:20px;
  border:1px solid var(--ln, #e5e7eb);
  border-top:4px solid var(--br, #2563eb);
  background:var(--sf, #fff);
  color:var(--tx, #111827);
  padding:20px 22px;
  box-shadow:0 26px 64px rgba(2,6,23,.35);
  animation:alatPopIn .2s cubic-bezier(.16,1,.3,1);
}
@keyframes alatPopIn{
  from{opacity:0;transform:translateY(12px) scale(.97)}
  to{opacity:1;transform:translateY(0) scale(1)}
}
.alat-form-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:14px}
.alat-form-head h3{margin:0;font-size:17px}
.alat-form-head p{margin:3px 0 0;font-size:12.5px;color:var(--mu, #6b7280)}
.alat-head-right{display:flex;align-items:center;gap:6px;flex-shrink:0}
.alat-badge-edit{font-size:11px;font-weight:600;padding:4px 10px;border-radius:999px;background:rgba(245,158,11,.15);color:#b45309}
.alat-close-btn{border:1px solid var(--ln, #e5e7eb);background:var(--bg, #f9fafb);color:var(--tx, #111827);border-radius:999px;width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;cursor:pointer;line-height:1;transition:transform .16s ease,color .16s ease,border-color .16s ease}
.alat-close-btn:hover{border-color:var(--br, #2563eb);color:var(--br, #2563eb);transform:rotate(90deg)}
.alat-preview-box{display:flex;align-items:center;gap:12px;margin-top:8px;padding:8px;border:1px dashed var(--ln, #d1d5db);border-radius:10px;background:var(--bg, #f9fafb)}
.alat-preview-box img{width:76px;height:58px;object-fit:cover;border-radius:8px;border:1px solid var(--ln, #e5e7eb)}

@media (prefers-reduced-motion: reduce){
  .alat-canvas, .alat-kpi, tr.baris-alat, .alat-popup-card, .alat-close-btn{
    animation:none !important;
    transition:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="alat-banner" id="alatBanner">
 <canvas class="alat-canvas" id="alatConstellation" aria-hidden="true"></canvas>
 <div class="alat-top-bar">
  <div>
   <h2>Data Alat</h2>
   <p>Kelola inventaris, stok, kondisi, dan gambar peralatan laboratorium.</p>
  </div>
  <button type="button" class="btn sm alat-open-btn" id="btnBukaPopupAlat">+ Tambah Alat</button>
 </div>
</div>

<div class="alat-kpis">
 <div class="alat-kpi" style="--kpi-delay:40ms">
  <div class="alat-kpi-label">Jenis Alat</div>
  <div class="alat-kpi-val"><?= $totalJenis ?></div>
 </div>
 <div class="alat-kpi" style="--kpi-delay:90ms">
  <div class="alat-kpi-label">Total Unit</div>
  <div class="alat-kpi-val"><?= $totalUnit ?></div>
 </div>
 <div class="alat-kpi" style="--kpi-delay:140ms">
  <div class="alat-kpi-label">Unit Tersedia</div>
  <div class="alat-kpi-val"><?= $totalTersedia ?></div>
 </div>
 <div class="alat-kpi" style="--kpi-delay:190ms">
  <div class="alat-kpi-label">Perlu Perhatian</div>
  <div class="alat-kpi-val"><?= $perluPerhatian ?></div>
 </div>
</div>

<div class="card tw alat-table-card">
 <div class="alat-toolbar">
  <div class="alat-filters">
   <input type="search" id="cariAlat" placeholder="Cari nama alat, lab, atau keterangan...">
   <select id="filterKategori">
    <option value="">Semua Kategori</option>
    <?php foreach ($kategoriList as $kat): ?>
     <option value="<?= e(strtolower($kat)) ?>"><?= e($kat) ?></option>
    <?php endforeach; ?>
   </select>
  </div>
  <span class="alat-meta" id="infoJumlahBaris"><?= $totalJenis ?> alat</span>
 </div>

 <table id="tabelAlat">
  <thead>
   <tr>
    <th>Alat</th>
    <th>Lab</th>
    <th>Jenis</th>
    <th>Stok</th>
    <th>Kondisi</th>
    <th>Aksi</th>
   </tr>
  </thead>
  <tbody>
   <?php if (empty($rows)): ?>
    <tr>
     <td colspan="6" class="alat-empty">Belum ada data alat. Klik tombol <strong>+ Tambah Alat</strong> di atas untuk menambahkan.</td>
    </tr>
   <?php else: ?>
    <?php foreach ($rows as $idx => $r):
      $tersedia = (int)$r['jumlah_tersedia'];
      $jumlah = (int)$r['jumlah'];
      $searchBlob = strtolower(
          ($r['nama_alat'] ?? '') . ' ' .
          ($r['kategori'] ?? '') . ' ' .
          ($r['nama_lab'] ?? '') . ' ' .
          ($r['keterangan'] ?? '')
      );
    ?>
    <tr class="baris-alat" style="--row-delay:<?= min($idx, 12) * 50 ?>ms" data-search="<?= e($searchBlob) ?>" data-kategori="<?= e(strtolower($r['kategori'] ?? 'lainnya')) ?>">
     <td>
      <div class="alat-item">
       <?php if (!empty($r['gambar'])): ?>
        <img class="alat-thumb" src="<?= url('uploads/alat/' . $r['gambar']) ?>" alt="<?= e($r['nama_alat']) ?>">
       <?php else: ?>
        <div class="alat-thumb alat-thumb-empty">IMG</div>
       <?php endif; ?>
       <div>
        <div><strong><?= e($r['nama_alat']) ?></strong></div>
        <div class="alat-meta">
         <?= e($r['kategori'] ?? 'Lainnya') ?>
         <?php if (!empty($r['keterangan'])): ?>
          · <?= e($r['keterangan']) ?>
         <?php endif; ?>
        </div>
       </div>
      </div>
     </td>
     <td><?= e($r['nama_lab'] ?? '-') ?></td>
     <td><span class="alat-pill"><?= e($r['jenis']) ?></span></td>
     <td>
      <span class="alat-stok-num"><?= $tersedia ?>/<?= $jumlah ?></span>
      <span class="alat-stok-sub"><?= $tersedia > 0 ? 'Tersedia' : 'Habis / Dipinjam' ?></span>
     </td>
     <td><?= badge($r['kondisi']) ?></td>
     <td>
      <div class="alat-aksi">
       <a class="btn gh sm" href="?edit=<?= (int)$r['id_alat'] ?>">Ubah</a>
       <form method="post" class="inl">
        <?= csrf_field() ?>
        <button class="btn sm er" name="hapus" value="<?= (int)$r['id_alat'] ?>" data-confirm="Hapus alat ini?">Hapus</button>
       </form>
      </div>
     </td>
    </tr>
    <?php endforeach; ?>
   <?php endif; ?>
  </tbody>
 </table>
</div>

<!-- Pop-up Modal Tengah -->
<div class="alat-popup-backdrop <?= $modalTerbukaAwal ? 'is-open' : '' ?>" id="alatPopupModal" role="dialog" aria-modal="true" aria-labelledby="alatPopupTitle">
 <div class="alat-popup-card" id="alatFormBox">
  <div class="alat-form-head">
   <div>
    <h3 id="alatPopupTitle"><?= $edit ? 'Ubah Alat #' . (int)$edit['id_alat'] : 'Tambah Alat' ?></h3>
    <p><?= $edit ? 'Perbarui data alat laboratorium lalu simpan perubahan.' : 'Lengkapi informasi alat laboratorium lalu simpan.' ?></p>
   </div>
   <div class="alat-head-right">
    <?php if ($edit): ?>
     <span class="alat-badge-edit">Mode Edit</span>
    <?php endif; ?>
    <button type="button" class="alat-close-btn" id="btnTutupPopupAlat" title="Tutup" aria-label="Tutup">&times;</button>
   </div>
  </div>

  <form method="post" enctype="multipart/form-data">
   <?= csrf_field() ?>
   <input type="hidden" name="id_alat" value="<?= (int)($edit['id_alat'] ?? 0) ?>">

   <label>Nama alat</label>
   <input name="nama_alat" id="inputNamaAlat" value="<?= e($edit['nama_alat'] ?? '') ?>" placeholder="Contoh: Mikroskop Binokuler" required>

   <label>Kategori</label>
   <select name="kategori">
    <?php foreach ($kategoriList as $kat): ?>
     <option value="<?= e($kat) ?>" <?= $katTerpilih === $kat ? 'selected' : '' ?>><?= e($kat) ?></option>
    <?php endforeach; ?>
   </select>

   <label>Laboratorium</label>
   <select name="id_lab">
    <option value="0">-</option>
    <?php foreach ($labs as $l): ?>
     <option value="<?= (int)$l['id_lab'] ?>" <?= ((int)($edit['id_lab'] ?? 0)) === (int)$l['id_lab'] ? 'selected' : '' ?>><?= e($l['nama_lab']) ?></option>
    <?php endforeach; ?>
   </select>

   <div class="row">
    <div>
     <label>Jenis</label>
     <select name="jenis">
      <option value="umum" <?= ($edit['jenis'] ?? '') === 'umum' ? 'selected' : '' ?>>umum</option>
      <option value="analisis" <?= ($edit['jenis'] ?? '') === 'analisis' ? 'selected' : '' ?>>analisis</option>
     </select>
    </div>
    <div>
     <label>Jumlah</label>
     <input type="number" name="jumlah" min="0" value="<?= (int)($edit['jumlah'] ?? 1) ?>">
    </div>
   </div>

   <label>Kondisi</label>
   <select name="kondisi">
    <?php foreach (['baik', 'rusak ringan', 'perawatan'] as $k): ?>
     <option value="<?= e($k) ?>" <?= ($edit['kondisi'] ?? '') === $k ? 'selected' : '' ?>><?= e($k) ?></option>
    <?php endforeach; ?>
   </select>

   <label>Gambar alat (JPG, PNG, WEBP · maks 4 MB)</label>
   <input type="file" name="gambar" id="inputGambarAlat" accept="image/jpeg,image/png,image/webp">

   <div class="alat-preview-box" id="boxPreviewAlat" style="<?= empty($edit['gambar']) ? 'display:none' : '' ?>">
    <img id="imgPreviewAlat" src="<?= !empty($edit['gambar']) ? url('uploads/alat/' . $edit['gambar']) : '' ?>" alt="Preview gambar alat">
    <div class="alat-meta" id="teksPreviewAlat">
     <?= !empty($edit['gambar']) ? 'Gambar saat ini: ' . e($edit['gambar']) : 'Pratinjau gambar terpilih' ?>
    </div>
   </div>

   <label>Keterangan</label>
   <input name="keterangan" value="<?= e($edit['keterangan'] ?? '') ?>" placeholder="Opsional, misalnya nomor seri atau catatan kalibrasi">

   <div class="alat-aksi" style="margin-top:14px">
    <?php if ($edit): ?>
     <a class="btn gh" href="<?= url('admin/alat.php') ?>">Batal</a>
    <?php else: ?>
     <button type="button" class="btn gh" id="btnBatalPopupAlat">Batal</button>
    <?php endif; ?>
    <button type="submit" class="btn"><?= $edit ? 'Simpan Perubahan' : 'Simpan' ?></button>
   </div>
  </form>
 </div>
</div>

<script>
(function() {
  // 0. Animasi Titik & Garis Penghubung pada Banner Admin Alat
  const canvas = document.getElementById('alatConstellation');
  const box = document.getElementById('alatBanner');
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (canvas && box && !reduceMotion) {
    const ctx = canvas.getContext('2d');
    let w = 0, h = 0, pts = [];

    function resize() {
      const r = box.getBoundingClientRect();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      w = Math.max(1, Math.floor(r.width));
      h = Math.max(1, Math.floor(r.height));
      canvas.width = Math.floor(w * dpr);
      canvas.height = Math.floor(h * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      const n = Math.max(12, Math.min(28, Math.floor((w * h) / 14000)));
      pts = Array.from({ length: n }, (_, i) => ({
        x: Math.random() * w,
        y: Math.random() * h,
        vx: (Math.random() - 0.5) * 0.5,
        vy: (Math.random() - 0.5) * 0.5,
        r: i % 6 === 0 ? 3 : 1.6,
        gold: i % 7 === 0
      }));
    }

    function tick() {
      ctx.clearRect(0, 0, w, h);
      const maxD = 135;
      for (let i = 0; i < pts.length; i++) {
        const a = pts[i];
        a.x += a.vx;
        a.y += a.vy;
        if (a.x <= 0 || a.x >= w) a.vx *= -1;
        if (a.y <= 0 || a.y >= h) a.vy *= -1;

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
      requestAnimationFrame(tick);
    }

    window.addEventListener('resize', resize);
    resize();
    requestAnimationFrame(tick);
  }

  // 1. Pop-up Modal Tambah / Ubah Alat
  const popup = document.getElementById('alatPopupModal');
  const openBtn = document.getElementById('btnBukaPopupAlat');
  const closeBtn = document.getElementById('btnTutupPopupAlat');
  const cancelBtn = document.getElementById('btnBatalPopupAlat');
  const namaInput = document.getElementById('inputNamaAlat');

  function setModalVisible(show) {
    if (!popup) return;
    popup.classList.toggle('is-open', show);
    popup.style.display = show ? 'flex' : 'none';
    document.body.style.overflow = show ? 'hidden' : '';
    if (show && namaInput) {
      setTimeout(() => namaInput.focus({ preventScroll: true }), 30);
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
  if (cancelBtn) {
    cancelBtn.addEventListener('click', function(e) {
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

  // 2. Pencarian & Filter Kategori Tabel
  const inputCari = document.getElementById('cariAlat');
  const selectKat = document.getElementById('filterKategori');
  const barisList = Array.from(document.querySelectorAll('#tabelAlat tbody tr.baris-alat'));
  const infoJumlah = document.getElementById('infoJumlahBaris');

  function saringTabel() {
    const q = (inputCari ? inputCari.value : '').trim().toLowerCase();
    const kat = selectKat ? selectKat.value : '';
    let tampil = 0;

    barisList.forEach((tr) => {
      const cocokQ = !q || (tr.dataset.search || '').includes(q);
      const cocokKat = !kat || (tr.dataset.kategori || '') === kat;
      const terlihat = cocokQ && cocokKat;
      tr.style.display = terlihat ? '' : 'none';
      if (terlihat) tampil++;
    });

    if (infoJumlah) {
      infoJumlah.textContent = tampil + ' dari ' + barisList.length + ' alat';
    }
  }

  if (inputCari) inputCari.addEventListener('input', saringTabel);
  if (selectKat) selectKat.addEventListener('change', saringTabel);

  // 3. Pratinjau Gambar Alat
  const inputFile = document.getElementById('inputGambarAlat');
  const boxPreview = document.getElementById('boxPreviewAlat');
  const imgPreview = document.getElementById('imgPreviewAlat');
  const teksPreview = document.getElementById('teksPreviewAlat');

  if (inputFile && boxPreview && imgPreview && teksPreview) {
    inputFile.addEventListener('change', function() {
      const file = this.files && this.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = function(e) {
        imgPreview.src = e.target.result;
        teksPreview.textContent = 'File baru: ' + file.name;
        boxPreview.style.display = 'flex';
      };
      reader.readAsDataURL(file);
    });
  }
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>