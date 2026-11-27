<?php
require __DIR__ . '/../includes/functions.php';
require_login();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $alat = db_one("SELECT * FROM alat WHERE id_alat=? AND jenis='umum' AND kondisi='baik'", 'i', [(int)$_POST['id_alat']]);
    $jml = (int)$_POST['jumlah']; $a = $_POST['tgl_pinjam'] ?? ''; $b = $_POST['tgl_kembali'] ?? '';
    if (!$alat) $err = 'Alat tidak valid.';
    elseif ($jml < 1 || $jml > $alat['jumlah_tersedia']) $err = 'Jumlah melebihi stok tersedia (' . $alat['jumlah_tersedia'] . ').';
    elseif (!$a || !$b || $b < $a || $a < date('Y-m-d')) $err = 'Tanggal tidak valid.';
    else {
        db_exec('INSERT INTO peminjaman(id_user,id_alat,jumlah,tgl_pinjam,tgl_rencana_kembali,keperluan) VALUES(?,?,?,?,?,?)', 'iiisss',
            [user()['id_user'], $alat['id_alat'], $jml, $a, $b, trim($_POST['keperluan'] ?? '')]);
        log_aksi('ajukan_pinjam', $alat['nama_alat']);
        flash('Pengajuan peminjaman terkirim, menunggu verifikasi.'); redirect('user/dashboard.php');
    }
}
$judul = 'Pinjam Alat'; require __DIR__ . '/../includes/header.php';
$list = db_all("SELECT * FROM alat WHERE jenis='umum' AND kondisi='baik' AND jumlah_tersedia>0 ORDER BY nama_alat");
$sel = (int)($_GET['alat'] ?? $_POST['id_alat'] ?? 0);
?>
<style>
.pj-wrap{
  position:relative;
  min-height:calc(100vh - 180px);
  display:flex;
  align-items:center;
  justify-content:center;
  padding:28px 14px;
  overflow:hidden;
  border-radius:22px;
  background:
    radial-gradient(circle at 86% 18%, rgba(56, 189, 248, .22), transparent 38%),
    radial-gradient(circle at 14% 88%, rgba(16, 185, 129, .18), transparent 42%),
    linear-gradient(130deg, #0f294a 0%, #164e87 56%, #0e7490 100%);
  box-shadow:0 18px 44px rgba(15, 23, 42, .14);
}
.pj-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.pj-card{
  position:relative;
  z-index:2;
  width:100%;
  margin:0 auto;
  overflow:hidden;
  border-radius:20px;
  border:1px solid var(--ln, #e5e7eb);
  background:var(--sf, #fff);
  box-shadow:0 22px 50px rgba(2, 6, 23, .28);
  opacity:0;
  transform:translateY(14px);
  animation:pjCardIn .48s cubic-bezier(.22, 1, .36, 1) forwards;
}
@keyframes pjCardIn{
  to{
    opacity:1;
    transform:translateY(0);
  }
}
.pj-card::before{
  content:"";
  position:absolute;
  inset:0 0 auto 0;
  height:4px;
  background:linear-gradient(90deg, var(--br, #2563eb), var(--ok, #10b981));
}
.pj-badge{
  display:inline-flex;
  align-items:center;
  gap:7px;
  padding:4px 11px;
  border-radius:999px;
  font-size:11.5px;
  font-weight:700;
  color:var(--br, #2563eb);
  background:color-mix(in srgb, var(--br, #2563eb) 11%, transparent);
  border:1px solid color-mix(in srgb, var(--br, #2563eb) 22%, transparent);
  margin-bottom:8px;
}
.pj-badge-dot{
  width:7px;
  height:7px;
  border-radius:50%;
  background:var(--ok, #10b981);
  animation:pjDotPulse 2.4s ease-in-out infinite;
}
@keyframes pjDotPulse{
  0%, 100%{transform:scale(1)}
  50%{transform:scale(1.22)}
}
.pj-card h2{
  margin:0 0 14px;
}
.pj-item{
  opacity:0;
  transform:translateY(10px);
  animation:pjItemIn .42s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--pj-delay, 0ms);
}
@keyframes pjItemIn{
  to{
    opacity:1;
    transform:translateY(0);
  }
}
.pj-card input,
.pj-card select,
.pj-card textarea{
  width:100%;
  box-sizing:border-box;
  border-radius:10px;
  transition:border-color .16s ease, box-shadow .16s ease, transform .16s ease;
}
.pj-card input:focus,
.pj-card select:focus,
.pj-card textarea:focus{
  outline:none;
  border-color:var(--br, #2563eb);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--br, #2563eb) 16%, transparent);
  transform:translateY(-1px);
}
.pj-submit{
  margin-top:8px;
  border-radius:11px;
  font-weight:700;
  cursor:pointer;
  transition:transform .16s ease, box-shadow .16s ease, filter .16s ease;
}
.pj-submit:hover{
  transform:translateY(-2px);
  filter:brightness(1.04);
  box-shadow:0 10px 20px color-mix(in srgb, var(--br, #2563eb) 26%, transparent);
}
.pj-submit:active{
  transform:translateY(0);
}
@media (prefers-reduced-motion: reduce){
  .pj-canvas, .pj-card, .pj-badge-dot, .pj-item{
    animation:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="pj-wrap" id="pjWrap">
 <canvas class="pj-canvas" id="pjConstellation" aria-hidden="true"></canvas>

 <div class="card form wide pj-card">
  <div class="pj-item" style="--pj-delay:40ms">
   <span class="pj-badge"><span class="pj-badge-dot"></span>Peminjaman Alat</span>
   <h2>Ajukan Peminjaman Alat</h2>
  </div>
  <?php if ($err): ?><div class="flash err pj-item" style="--pj-delay:70ms"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
   <?= csrf_field() ?>
   <div class="pj-item" style="--pj-delay:100ms">
    <label>Alat</label><select name="id_alat" required><?php foreach ($list as $a): ?><option value="<?= $a['id_alat'] ?>" <?= $sel == $a['id_alat'] ? 'selected' : '' ?>><?= e($a['nama_alat']) ?> (tersedia <?= $a['jumlah_tersedia'] ?>)</option><?php endforeach; ?></select>
   </div>
   <div class="pj-item" style="--pj-delay:150ms">
    <label>Jumlah</label><input type="number" name="jumlah" min="1" value="<?= e($_POST['jumlah'] ?? '1') ?>" required>
   </div>
   <div class="row pj-item" style="--pj-delay:200ms">
    <div><label>Tanggal pinjam</label><input type="date" name="tgl_pinjam" value="<?= e($_POST['tgl_pinjam'] ?? '') ?>" min="<?= date('Y-m-d') ?>" required></div>
    <div><label>Rencana kembali</label><input type="date" name="tgl_kembali" value="<?= e($_POST['tgl_kembali'] ?? '') ?>" min="<?= date('Y-m-d') ?>" required></div>
   </div>
   <div class="pj-item" style="--pj-delay:250ms">
    <label>Keperluan</label><textarea name="keperluan" rows="3"><?= e($_POST['keperluan'] ?? '') ?></textarea>
   </div>
   <div class="pj-item" style="--pj-delay:300ms">
    <button class="btn pj-submit">Kirim Pengajuan</button>
   </div>
  </form>
 </div>
</div>

<script>
(function() {
  const canvas = document.getElementById('pjConstellation');
  const wrap = document.getElementById('pjWrap');
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!canvas || !wrap || reduceMotion) return;

  const ctx = canvas.getContext('2d');
  let w = 0, h = 0, pts = [];

  function resize() {
    const r = wrap.getBoundingClientRect();
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = Math.max(1, Math.floor(r.width));
    h = Math.max(1, Math.floor(r.height));
    canvas.width = Math.floor(w * dpr);
    canvas.height = Math.floor(h * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const n = Math.max(18, Math.min(42, Math.floor((w * h) / 15000)));
    pts = Array.from({ length: n }, (_, i) => ({
      x: Math.random() * w,
      y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.52,
      vy: (Math.random() - 0.5) * 0.52,
      r: i % 6 === 0 ? 3.2 : 1.7,
      gold: i % 7 === 0
    }));
  }

  function tick() {
    ctx.clearRect(0, 0, w, h);
    const maxD = 145;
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
          ctx.strokeStyle = `rgba(224, 242, 254, ${((1 - d / maxD) * 0.34).toFixed(3)})`;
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