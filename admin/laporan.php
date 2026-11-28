<?php
require __DIR__ . '/../includes/functions.php';
require_staff();
$bln = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$sql = "SELECT 'Peminjaman' layanan, u.nama, a.nama_alat item, p.status, p.created_at tgl FROM peminjaman p JOIN users u USING(id_user) JOIN alat a USING(id_alat) WHERE DATE_FORMAT(p.created_at,'%Y-%m')=?
 UNION ALL SELECT 'Jadwal Kelas', u.nama, CONCAT(l.nama_lab,' - ',j.mata_kuliah), j.status, j.created_at FROM jadwal_kelas j JOIN users u USING(id_user) JOIN laboratorium l USING(id_lab) WHERE DATE_FORMAT(j.created_at,'%Y-%m')=?
 UNION ALL SELECT 'Analisis', u.nama, CONCAT(a.nama_alat,' - ',s.jenis_uji), s.status, s.created_at FROM layanan_analisis s JOIN users u USING(id_user) JOIN alat a USING(id_alat) WHERE DATE_FORMAT(s.created_at,'%Y-%m')=?
 ORDER BY tgl";
$rows = db_all($sql, 'sss', [$bln, $bln, $bln]);
if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="laporan-' . $bln . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); fputcsv($o, ['Layanan', 'Pemohon', 'Item', 'Status', 'Tanggal']);
    foreach ($rows as $r) fputcsv($o, [$r['layanan'], $r['nama'], $r['item'], $r['status'], $r['tgl']]);
    exit;
}
$judul = 'Laporan'; $layout = 'admin'; require __DIR__ . '/../includes/header.php';

$cntPinjam = 0;
$cntJadwal = 0;
$cntAnalisis = 0;
foreach ($rows as $r) {
    if ($r['layanan'] === 'Peminjaman') $cntPinjam++;
    elseif ($r['layanan'] === 'Jadwal Kelas') $cntJadwal++;
    elseif ($r['layanan'] === 'Analisis') $cntAnalisis++;
}
?>

<style>
.lap-banner{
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
.lap-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.lap-top{
  position:relative;
  z-index:2;
}
.lap-top h2{
  margin:0;
  color:#fff;
  font-size:clamp(20px,2.5vw,27px);
  font-weight:800;
}
.lap-top p{
  margin:4px 0 0;
  font-size:13px;
  color:rgba(255,255,255,.86);
}

.lap-bar{
  opacity:0;
  transform:translateY(10px);
  animation:lapFadeUp .45s cubic-bezier(.22, 1, .36, 1) forwards;
}
.lap-bar input,
.lap-bar .btn{
  border-radius:10px;
  transition:transform .16s ease, box-shadow .16s ease, border-color .16s ease;
}
.lap-bar input:focus{
  outline:none;
  border-color:var(--br, #2563eb);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--br, #2563eb) 16%, transparent);
}
.lap-bar .btn:hover{
  transform:translateY(-2px);
}

.lap-kpis{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(150px,1fr));
  gap:12px;
  margin-bottom:16px;
}
.lap-kpi{
  background:var(--sf, #fff);
  border:1px solid var(--ln, #e5e7eb);
  border-radius:14px;
  padding:13px 15px;
  opacity:0;
  transform:translateY(10px);
  animation:lapFadeUp .45s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--kpi-delay, 0ms);
  transition:transform .2s ease, box-shadow .2s ease, border-color .2s ease;
}
.lap-kpi:hover{
  transform:translateY(-3px);
  border-color:#93c5fd;
  box-shadow:0 10px 22px rgba(15,23,42,.07);
}
.lap-kpi-lbl{font-size:12px;color:var(--mu, #6b7280);margin-bottom:4px}
.lap-kpi-val{font-size:21px;font-weight:800;line-height:1.2}

.lap-table-card{
  border-radius:18px;
  overflow:hidden;
  opacity:0;
  transform:translateY(12px);
  animation:lapFadeUp .5s cubic-bezier(.22, 1, .36, 1) .12s forwards;
}
.lap-table-card table tr.lap-row{
  opacity:0;
  transform:translateX(-10px);
  animation:lapRowIn .44s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--row-delay, 0ms);
  transition:background-color .18s ease, transform .18s ease;
}
.lap-table-card table tr.lap-row:hover{
  background-color:rgba(59,130,246,.05);
  transform:translateX(3px);
}
@keyframes lapFadeUp{
  to{opacity:1;transform:translateY(0)}
}
@keyframes lapRowIn{
  to{opacity:1;transform:translateX(0)}
}

@media print{
  .lap-canvas, .lap-bar, .no-print{display:none !important}
  .lap-banner{background:#0f294a !important;box-shadow:none !important}
  .lap-kpi, .lap-table-card, .lap-table-card table tr.lap-row{
    opacity:1 !important;
    transform:none !important;
    animation:none !important;
  }
}

@media (prefers-reduced-motion: reduce){
  .lap-canvas, .lap-bar, .lap-kpi, .lap-table-card, .lap-table-card table tr.lap-row{
    animation:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="lap-banner" id="lapBanner">
  <canvas class="lap-canvas" id="lapConstellation" aria-hidden="true"></canvas>
  <div class="lap-top">
    <h2>Laporan Layanan</h2>
    <p>Rekapitulasi transaksi peminjaman alat, jadwal kelas, dan layanan analisis per bulan.</p>
  </div>
</div>

<form class="bar lap-bar" method="get">
  <input type="month" name="bulan" value="<?= e($bln) ?>">
  <button class="btn">Tampilkan</button>
  <a class="btn gh" href="?bulan=<?= e($bln) ?>&csv=1">⬇ Ekspor CSV</a>
  <a class="btn gh" href="#" onclick="window.print();return false">🖨 Cetak</a>
</form>

<div class="lap-kpis">
  <div class="lap-kpi" style="--kpi-delay:40ms">
    <div class="lap-kpi-lbl">Total Transaksi</div>
    <div class="lap-kpi-val"><?= count($rows) ?></div>
  </div>
  <div class="lap-kpi" style="--kpi-delay:90ms">
    <div class="lap-kpi-lbl">Peminjaman Alat</div>
    <div class="lap-kpi-val"><?= $cntPinjam ?></div>
  </div>
  <div class="lap-kpi" style="--kpi-delay:140ms">
    <div class="lap-kpi-lbl">Jadwal Kelas</div>
    <div class="lap-kpi-val"><?= $cntJadwal ?></div>
  </div>
  <div class="lap-kpi" style="--kpi-delay:190ms">
    <div class="lap-kpi-lbl">Layanan Analisis</div>
    <div class="lap-kpi-val"><?= $cntAnalisis ?></div>
  </div>
</div>

<div class="card tw lap-table-card">
  <h3 style="margin-bottom:10px">Rekap <?= e($bln) ?> · <?= count($rows) ?> transaksi</h3>
  <table>
    <tr><th>Layanan</th><th>Pemohon</th><th>Item</th><th>Status</th><th>Tanggal</th></tr>
    <?php foreach ($rows as $idx => $r): ?>
      <tr class="lap-row" style="--row-delay:<?= min($idx, 12) * 45 ?>ms">
        <td><?= e($r['layanan']) ?></td>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['item']) ?></td>
        <td><?= badge($r['status']) ?></td>
        <td><?= tgl($r['tgl']) ?></td>
      </tr>
    <?php endforeach; if (!$rows) echo '<tr><td colspan="5">Tidak ada transaksi pada bulan ini.</td></tr>'; ?>
  </table>
</div>

<script>
(function() {
  const canvas = document.getElementById('lapConstellation');
  const box = document.getElementById('lapBanner');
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