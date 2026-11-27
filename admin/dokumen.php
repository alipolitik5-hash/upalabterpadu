<?php
require __DIR__ . '/../includes/functions.php';
require_staff();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (isset($_POST['hapus'])) {
        $d = db_one('SELECT * FROM dokumen WHERE id_dok=?', 'i', [(int)$_POST['hapus']]);
        if ($d) { $f = __DIR__ . '/../' . $d['file_path']; if (is_file($f) && strpos(realpath($f), realpath(__DIR__ . '/../uploads')) === 0) unlink($f); db_exec('DELETE FROM dokumen WHERE id_dok=?', 'i', [$d['id_dok']]); flash('Dokumen dihapus.'); }
        redirect('admin/dokumen.php');
    }
    $ext = strtolower(pathinfo($_FILES['file']['name'] ?? '', PATHINFO_EXTENSION));
    $kat = in_array($_POST['kategori'], ['SOP', 'POB', 'Panduan', 'Rencana Kerja', 'Lainnya'], true) ? $_POST['kategori'] : 'Lainnya';
    if (!trim($_POST['judul']) || ($_FILES['file']['error'] ?? 1) !== 0) flash('Judul dan berkas wajib diisi.', 'err');
    elseif (!in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'], true)) flash('Format berkas tidak diizinkan.', 'err');
    elseif ($_FILES['file']['size'] > 10 * 1024 * 1024) flash('Ukuran maksimal 10 MB.', 'err');
    else {
        $nama = bin2hex(random_bytes(8)) . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], __DIR__ . '/../uploads/dokumen/' . $nama)) {
            db_exec('INSERT INTO dokumen(judul,kategori,file_path,uploaded_by) VALUES(?,?,?,?)', 'sssi', [trim($_POST['judul']), $kat, 'uploads/dokumen/' . $nama, user()['id_user']]);
            log_aksi('upload_dokumen', trim($_POST['judul'])); flash('Dokumen diunggah.');
        } else flash('Gagal menyimpan berkas.', 'err');
    }
    redirect('admin/dokumen.php');
}
$judul = 'Dokumen'; $layout = 'admin'; require __DIR__ . '/../includes/header.php';
$rows = db_all('SELECT * FROM dokumen ORDER BY created_at DESC');
?>

<style>
.dok-banner{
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
.dok-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.dok-top{
  position:relative;
  z-index:2;
}
.dok-top h2{
  margin:0;
  color:#fff;
  font-size:clamp(20px,2.5vw,27px);
  font-weight:800;
}
.dok-top p{
  margin:4px 0 0;
  font-size:13px;
  color:rgba(255,255,255,.86);
}

.dok-table-card{
  border-radius:18px;
  overflow:hidden;
}
.dok-table-card table tr.dok-row{
  opacity:0;
  transform:translateX(-10px);
  animation:dokRowIn .44s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--row-delay, 0ms);
  transition:background-color .18s ease, transform .18s ease;
}
.dok-table-card table tr.dok-row:hover{
  background-color:rgba(59,130,246,.05);
  transform:translateX(3px);
}
@keyframes dokRowIn{
  to{opacity:1;transform:translateX(0)}
}
.dok-link{
  font-weight:600;
  text-decoration:none;
  transition:color .15s ease;
}
.dok-link:hover{
  text-decoration:underline;
}
.dok-pill{
  display:inline-block;
  padding:2px 9px;
  border-radius:999px;
  font-size:11px;
  font-weight:700;
  background:rgba(59,130,246,.1);
  color:#2563eb;
}

.dok-upload-card{
  position:relative;
  border-radius:18px;
  border-top:4px solid var(--br, #2563eb);
  opacity:0;
  transform:translateY(14px);
  animation:dokCardIn .5s cubic-bezier(.22, 1, .36, 1) forwards;
}
@keyframes dokCardIn{
  to{opacity:1;transform:translateY(0)}
}
.dok-upload-card h3{
  margin:0 0 12px;
}
.dok-upload-card input,
.dok-upload-card select{
  border-radius:10px;
  transition:border-color .16s ease, box-shadow .16s ease, transform .16s ease;
}
.dok-upload-card input:focus,
.dok-upload-card select:focus{
  outline:none;
  border-color:var(--br, #2563eb);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--br, #2563eb) 16%, transparent);
  transform:translateY(-1px);
}
.dok-upload-card .btn{
  margin-top:8px;
  border-radius:11px;
  font-weight:700;
  cursor:pointer;
  transition:transform .16s ease, box-shadow .16s ease, filter .16s ease;
}
.dok-upload-card .btn:hover{
  transform:translateY(-2px);
  filter:brightness(1.04);
  box-shadow:0 10px 20px color-mix(in srgb, var(--br, #2563eb) 25%, transparent);
}
.dok-upload-card .btn:active{
  transform:translateY(0);
}

@media (prefers-reduced-motion: reduce){
  .dok-canvas, .dok-table-card table tr.dok-row, .dok-upload-card{
    animation:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="dok-banner" id="dokBanner">
  <canvas class="dok-canvas" id="dokConstellation" aria-hidden="true"></canvas>
  <div class="dok-top">
    <h2>Dokumen &amp; Panduan</h2>
    <p>Kelola SOP, POB, panduan resmi, dan dokumen pendukung laboratorium.</p>
  </div>
</div>

<div class="two">
  <div class="card tw dok-table-card">
    <table>
      <tr><th>Judul</th><th>Kategori</th><th>Tanggal</th><th></th></tr>
      <?php foreach ($rows as $idx => $d): ?>
        <tr class="dok-row" style="--row-delay:<?= min($idx, 12) * 50 ?>ms">
          <td><a class="dok-link" href="<?= url($d['file_path']) ?>" target="_blank"><?= e($d['judul']) ?></a></td>
          <td><span class="dok-pill"><?= e($d['kategori']) ?></span></td>
          <td><?= tgl($d['created_at']) ?></td>
          <td><form method="post"><?= csrf_field() ?><button class="btn sm er" name="hapus" value="<?= $d['id_dok'] ?>" data-confirm="Hapus dokumen?">Hapus</button></form></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>

  <div class="card dok-upload-card">
    <h3>Unggah Dokumen</h3>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <label>Judul</label><input name="judul" required>
      <label>Kategori</label><select name="kategori"><option>SOP</option><option>POB</option><option>Panduan</option><option>Rencana Kerja</option><option>Lainnya</option></select>
      <label>Berkas (PDF/Office, maks 10 MB)</label><input type="file" name="file" required>
      <button class="btn">Unggah</button>
    </form>
  </div>
</div>

<script>
(function() {
  const canvas = document.getElementById('dokConstellation');
  const box = document.getElementById('dokBanner');
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!canvas || !box || reduceMotion) return;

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
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>