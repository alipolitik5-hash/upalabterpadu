<?php
require __DIR__ . '/../includes/functions.php';
require_staff();
$judul = 'Dashboard Pengelola'; $layout = 'admin';
require __DIR__ . '/../includes/header.php';

$menunggu = (int)db_val("SELECT (SELECT COUNT(*) FROM peminjaman WHERE status='menunggu')+(SELECT COUNT(*) FROM jadwal_kelas WHERE status='menunggu')+(SELECT COUNT(*) FROM layanan_analisis WHERE status='menunggu')");
$dipinjam = (int)db_val("SELECT COALESCE(SUM(jumlah),0) FROM peminjaman WHERE status='dipinjam'");
$hari_ini = (int)db_val("SELECT COUNT(*) FROM jadwal_kelas WHERE tanggal=CURDATE() AND status='disetujui'");
$analisis = (int)db_val("SELECT COUNT(*) FROM layanan_analisis WHERE status IN ('menunggu','disetujui','diproses')");

$pending = db_all("SELECT 'Peminjaman' l, u.nama, a.nama_alat item, p.created_at FROM peminjaman p JOIN users u USING(id_user) JOIN alat a USING(id_alat) WHERE p.status='menunggu'
 UNION ALL SELECT 'Jadwal', u.nama, CONCAT(lb.nama_lab,' · ',j.mata_kuliah), j.created_at FROM jadwal_kelas j JOIN users u USING(id_user) JOIN laboratorium lb USING(id_lab) WHERE j.status='menunggu'
 UNION ALL SELECT 'Analisis', u.nama, CONCAT(a.nama_alat,' · ',s.jenis_uji), s.created_at FROM layanan_analisis s JOIN users u USING(id_user) JOIN alat a USING(id_alat) WHERE s.status='menunggu'
 ORDER BY created_at DESC LIMIT 6");

$bulan = db_all("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) c FROM (SELECT created_at FROM peminjaman UNION ALL SELECT created_at FROM jadwal_kelas UNION ALL SELECT created_at FROM layanan_analisis) x
 WHERE created_at>=DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym ORDER BY ym");
$maks = max(1, ...array_column($bulan ?: [['c' => 1]], 'c'));
$total6Bln = array_sum(array_column($bulan ?: [], 'c'));

$telat = db_all("SELECT p.*, a.nama_alat, u.nama FROM peminjaman p JOIN alat a USING(id_alat) JOIN users u USING(id_user) WHERE p.status='dipinjam' AND p.tgl_rencana_kembali<=DATE_ADD(CURDATE(), INTERVAL 2 DAY) ORDER BY p.tgl_rencana_kembali LIMIT 5");
$log = db_all('SELECT l.*, u.nama FROM log_aktivitas l LEFT JOIN users u USING(id_user) ORDER BY waktu DESC LIMIT 6');

$layananPill = [
    'Peminjaman' => 'p-ok',
    'Jadwal'     => 'p-wa',
    'Analisis'   => 'p-er',
];
?>
<style>
.dash-hero{
  position:relative;
  overflow:hidden;
  color:#fff;
  background:
    radial-gradient(circle at 88% 20%, rgba(56, 189, 248, .24), transparent 38%),
    linear-gradient(125deg, #0f294a 0%, #164e87 55%, #0e7490 100%);
  border:1px solid rgba(255,255,255,.14);
  border-radius:22px;
  padding:22px 26px;
  margin-bottom:18px;
  box-shadow:0 16px 36px rgba(15, 23, 42, .14);
}
.dash-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.dash-hero-inner{
  position:relative;
  z-index:2;
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:14px;
  flex-wrap:wrap;
}
.dash-hero h2{margin:0;color:#fff;font-size:clamp(21px,2.6vw,28px);font-weight:800}
.dash-hero p{margin:5px 0 0;color:rgba(255,255,255,.88);font-size:13.5px}
.dash-date{
  display:inline-flex;
  align-items:center;
  gap:6px;
  font-size:12px;
  font-weight:700;
  color:#fef08a;
  background:rgba(255,255,255,.14);
  border:1px solid rgba(255,255,255,.22);
  padding:4px 11px;
  border-radius:99px;
  margin-bottom:8px;
}
.dash-hero .btn{
  border-radius:99px;
  font-weight:700;
  transition:transform .18s ease, box-shadow .18s ease;
}
.dash-hero .btn:hover{
  transform:translateY(-2px);
  box-shadow:0 10px 20px rgba(2,6,23,.25);
}

.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(195px,1fr));gap:14px;margin-bottom:18px}
.kpi-box{
  position:relative;
  overflow:hidden;
  border-radius:16px;
  opacity:0;
  transform:translateY(12px);
  animation:admKpiIn .45s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--kpi-delay, 0ms);
  transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease;
}
.kpi-box:hover{
  transform:translateY(-4px);
  border-color:var(--br2);
  box-shadow:0 12px 24px rgba(15,23,42,.08);
}
@keyframes admKpiIn{
  to{opacity:1;transform:translateY(0)}
}
.kpi-box::before{content:"";position:absolute;inset:0 0 auto 0;height:4px;background:var(--kpi-c,var(--br))}
.kpi-head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px}
.kpi-head span{color:var(--mu);font-size:13px;font-weight:600}
.kpi-ico{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;font-size:16px;background:color-mix(in srgb,var(--kpi-c,var(--br)) 14%,transparent);transition:transform .2s ease}
.kpi-box:hover .kpi-ico{transform:scale(1.08) rotate(-4deg)}
.kpi-box b{font-size:30px;line-height:1.1;display:block}
.kpi-sub{font-size:12px;color:var(--mu);margin-top:6px;display:block}

.adm-panel{
  border-radius:18px;
  opacity:0;
  transform:translateY(14px);
  animation:admPanelIn .5s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--panel-delay, 80ms);
}
@keyframes admPanelIn{
  to{opacity:1;transform:translateY(0)}
}
.card-hd{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:12px;flex-wrap:wrap}
.card-hd h3{margin:0;font-size:16px}
.card-sub{font-size:12px;color:var(--mu);font-weight:600}

.adm-panel table tr.adm-row{
  opacity:0;
  transform:translateX(-8px);
  animation:admRowIn .42s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--row-delay, 0ms);
  transition:background-color .18s ease, transform .18s ease;
}
.adm-panel table tr.adm-row:hover{
  background-color:rgba(59,130,246,.05);
  transform:translateX(3px);
}
@keyframes admRowIn{
  to{opacity:1;transform:translateX(0)}
}

.bar-wrap{display:flex;align-items:flex-end;gap:10px;height:185px;margin-top:14px;padding:24px 6px 24px;border-bottom:1px solid var(--ln)}
.bar-col{flex:1;height:100%;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;position:relative}
.bar-fill{width:100%;max-width:44px;border-radius:10px 10px 4px 4px;background:linear-gradient(180deg,var(--br2),var(--br));min-height:6px;transition:height .65s cubic-bezier(.22, 1, .36, 1),filter .18s ease;position:relative}
.bar-col:hover .bar-fill{filter:brightness(1.1)}
.bar-val{position:absolute;top:-20px;left:50%;transform:translateX(-50%);font-size:11px;font-weight:700;color:var(--tx)}
.bar-lbl{position:absolute;bottom:-22px;font-size:11px;font-weight:600;color:var(--mu)}

.mini-item{
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:12px;
  padding:10px 6px;
  border-radius:10px;
  border-bottom:1px solid var(--ln);
  opacity:0;
  transform:translateX(-8px);
  animation:admRowIn .42s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--item-delay, 0ms);
  transition:background-color .18s ease, transform .18s ease;
}
.mini-item:hover{
  background-color:rgba(59,130,246,.05);
  transform:translateX(3px);
}
.mini-item:last-child{border-bottom:0}
.mini-main{min-width:0}
.mini-title{display:block;font-weight:600;font-size:13.5px}
.mini-meta{display:block;font-size:12px;color:var(--mu)}
.empty-note{color:var(--mu);font-size:13px;padding:12px 0;text-align:center}

@media (prefers-reduced-motion: reduce){
  .dash-canvas, .kpi-box, .adm-panel, .adm-panel table tr.adm-row, .mini-item, .bar-fill{
    animation:none !important;
    transition:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="dash-hero" id="admDashHero">
 <canvas class="dash-canvas" id="admDashConstellation" aria-hidden="true"></canvas>
 <div class="dash-hero-inner">
  <div>
   <span class="dash-date">📅 <?= date('l, d M Y') ?></span>
   <h2>Dashboard Pengelola</h2>
   <p>Ringkasan antrean verifikasi, peminjaman alat, jadwal laboratorium, dan layanan analisis.</p>
  </div>
  <a class="btn" href="<?= url('admin/verifikasi.php') ?>">Buka Verifikasi<?php if ($menunggu > 0): ?> (<?= $menunggu ?>)<?php endif; ?></a>
 </div>
</div>

<div class="kpi-grid">
 <div class="card kpi-box" style="--kpi-c:var(--wa);--kpi-delay:40ms">
  <div class="kpi-head"><span>Menunggu Verifikasi</span><div class="kpi-ico">⏳</div></div>
  <b><?= $menunggu ?></b>
  <span class="kpi-sub">Total pengajuan perlu ditinjau</span>
 </div>
 <div class="card kpi-box" style="--kpi-c:var(--br);--kpi-delay:90ms">
  <div class="kpi-head"><span>Alat Dipinjam</span><div class="kpi-ico">🔬</div></div>
  <b><?= $dipinjam ?></b>
  <span class="kpi-sub">Unit alat aktif di tangan peminjam</span>
 </div>
 <div class="card kpi-box" style="--kpi-c:var(--ok);--kpi-delay:140ms">
  <div class="kpi-head"><span>Jadwal Hari Ini</span><div class="kpi-ico">🗓️</div></div>
  <b><?= $hari_ini ?></b>
  <span class="kpi-sub">Kelas laboratorium disetujui</span>
 </div>
 <div class="card kpi-box" style="--kpi-c:var(--br2);--kpi-delay:190ms">
  <div class="kpi-head"><span>Analisis Aktif</span><div class="kpi-ico">🧪</div></div>
  <b><?= $analisis ?></b>
  <span class="kpi-sub">Menunggu, disetujui, atau diproses</span>
 </div>
</div>

<div class="two">
 <div class="card adm-panel" style="--panel-delay:120ms">
  <div class="card-hd">
   <h3>Pengajuan Masuk</h3>
   <span class="card-sub">6 terbaru</span>
  </div>
  <div class="tw">
   <table>
    <tr><th>Pemohon</th><th>Layanan</th><th>Item</th><th>Masuk</th></tr>
    <?php foreach ($pending as $idx => $p): $cls = $layananPill[$p['l']] ?? 'p-ok'; ?>
     <tr class="adm-row" style="--row-delay:<?= $idx * 50 ?>ms">
      <td><strong><?= e($p['nama']) ?></strong></td>
      <td><span class="pill <?= $cls ?>"><?= e($p['l']) ?></span></td>
      <td><?= e($p['item']) ?></td>
      <td><?= tgl($p['created_at']) ?></td>
     </tr>
    <?php endforeach; ?>
    <?php if (!$pending): ?>
     <tr><td colspan="4" class="empty-note">Tidak ada pengajuan menunggu verifikasi.</td></tr>
    <?php endif; ?>
   </table>
  </div>
 </div>

 <div class="card adm-panel" style="--panel-delay:180ms">
  <div class="card-hd">
   <h3>Layanan per Bulan</h3>
   <span class="card-sub">6 bulan · <?= $total6Bln ?> total</span>
  </div>
  <?php if ($bulan): ?>
   <div class="bar-wrap">
    <?php foreach ($bulan as $b): $pct = max(6, round($b['c'] / $maks * 100)); ?>
     <div class="bar-col">
      <div class="bar-fill" data-h="<?= $pct ?>" style="height:6%">
       <span class="bar-val"><?= (int)$b['c'] ?></span>
      </div>
      <span class="bar-lbl"><?= date('M', strtotime($b['ym'] . '-01')) ?></span>
     </div>
    <?php endforeach; ?>
   </div>
  <?php else: ?>
   <div class="empty-note">Belum ada data layanan dalam 6 bulan terakhir.</div>
  <?php endif; ?>
 </div>
</div>

<div class="two">
 <div class="card adm-panel" style="--panel-delay:220ms">
  <div class="card-hd">
   <h3>Pengembalian Jatuh Tempo</h3>
   <span class="card-sub">≤ 2 hari ke depan</span>
  </div>
  <ul class="mini">
   <?php foreach ($telat as $idx => $t): $late = $t['tgl_rencana_kembali'] < date('Y-m-d'); ?>
    <li class="mini-item" style="--item-delay:<?= $idx * 50 ?>ms">
     <div class="mini-main">
      <span class="mini-title"><?= e($t['nama_alat']) ?></span>
      <span class="mini-meta"><?= e($t['nama']) ?></span>
     </div>
     <span class="pill <?= $late ? 'p-er' : 'p-wa' ?>"><?= $late ? 'Terlambat' : 'Segera' ?> · <?= tgl($t['tgl_rencana_kembali']) ?></span>
    </li>
   <?php endforeach; ?>
   <?php if (!$telat): ?>
    <li class="empty-note">Tidak ada pengembalian yang mendekati jatuh tempo.</li>
   <?php endif; ?>
  </ul>
 </div>

 <div class="card adm-panel" style="--panel-delay:260ms">
  <div class="card-hd">
   <h3>Log Aktivitas</h3>
   <span class="card-sub">Aktivitas sistem</span>
  </div>
  <ul class="mini">
   <?php foreach ($log as $idx => $l): ?>
    <li class="mini-item" style="--item-delay:<?= $idx * 50 ?>ms">
     <div class="mini-main">
      <span class="mini-title"><?= e($l['nama'] ?? 'Sistem') ?></span>
      <span class="mini-meta"><?= e($l['aksi']) ?></span>
     </div>
     <span class="card-sub"><?= date('d/m H:i', strtotime($l['waktu'])) ?></span>
    </li>
   <?php endforeach; ?>
   <?php if (!$log): ?>
    <li class="empty-note">Belum ada log aktivitas.</li>
   <?php endif; ?>
  </ul>
 </div>
</div>

<script>
(function() {
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 0. Animasi Titik & Garis Penghubung pada Hero Pengelola
  const canvas = document.getElementById('admDashConstellation');
  const box = document.getElementById('admDashHero');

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

      const n = Math.max(14, Math.min(32, Math.floor((w * h) / 14000)));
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

  // 1. Animasi Tinggi Grafik Batang Bulanan
  const bars = Array.from(document.querySelectorAll('.bar-fill[data-h]'));
  if (bars.length) {
    requestAnimationFrame(() => {
      bars.forEach((bar) => {
        bar.style.height = (bar.dataset.h || 6) + '%';
      });
    });
  }
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>