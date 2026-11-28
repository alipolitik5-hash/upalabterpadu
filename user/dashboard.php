<?php
require __DIR__ . '/../includes/functions.php';
require_login();
$id = user()['id_user']; $judul = 'Dashboard Saya';
require __DIR__ . '/../includes/header.php';
$pinjam = db_all('SELECT p.*, a.nama_alat FROM peminjaman p JOIN alat a USING(id_alat) WHERE p.id_user=? ORDER BY p.created_at DESC', 'i', [$id]);
$jadwal = db_all('SELECT j.*, l.nama_lab FROM jadwal_kelas j JOIN laboratorium l USING(id_lab) WHERE j.id_user=? ORDER BY j.tanggal DESC', 'i', [$id]);
$anls   = db_all('SELECT s.*, a.nama_alat FROM layanan_analisis s JOIN alat a USING(id_alat) WHERE s.id_user=? ORDER BY s.created_at DESC', 'i', [$id]);
?>

<style>
  .dash-banner {
    position: relative;
    overflow: hidden;
    border-radius: 22px;
    padding: 24px 26px;
    margin-bottom: 18px;
    color: #fff;
    background:
      radial-gradient(circle at 88% 20%, rgba(56, 189, 248, .24), transparent 38%),
      linear-gradient(125deg, #0f294a 0%, #164e87 55%, #0e7490 100%);
    box-shadow: 0 16px 36px rgba(15, 23, 42, .14);
  }
  .dash-canvas {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    pointer-events: none;
  }
  .dash-banner-inner {
    position: relative;
    z-index: 2;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
  }
  .dash-banner h2 {
    margin: 0;
    font-size: clamp(21px, 2.7vw, 29px);
    color: #fff;
    font-weight: 800;
  }
  .dash-banner p {
    margin: 5px 0 0;
    font-size: 13.5px;
    color: rgba(255, 255, 255, .88);
  }
  .dash-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    align-items: center;
  }
  .dash-actions .btn {
    transition: transform .18s ease, box-shadow .18s ease;
  }
  .dash-actions .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(2, 6, 23, .22);
  }
  .dash-banner .btn.gh {
    background: rgba(255, 255, 255, .14);
    border-color: rgba(255, 255, 255, .28);
    color: #fff;
  }
  .dash-banner .btn.gh:hover {
    background: rgba(255, 255, 255, .24);
  }

  .dash-summary {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-top: 18px;
  }
  .dash-sum-card {
    background: rgba(255, 255, 255, .96);
    color: #0f172a;
    border-radius: 15px;
    padding: 13px 16px;
    box-shadow: 0 10px 24px rgba(2, 6, 23, .16);
    opacity: 0;
    transform: translateY(10px);
    animation: dashCardIn .45s cubic-bezier(.22, 1, .36, 1) forwards;
    animation-delay: var(--sum-delay, 0ms);
    transition: transform .2s ease, box-shadow .2s ease;
  }
  .dash-sum-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 28px rgba(2, 6, 23, .22);
  }
  .dash-sum-card b {
    display: block;
    font-size: 21px;
    color: #0f294a;
  }
  .dash-sum-card small {
    display: block;
    font-size: 12px;
    color: #64748b;
    margin-top: 2px;
  }
  @keyframes dashCardIn {
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .dash-sec-title {
    margin: 22px 0 10px;
    font-size: 17px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
  }
  .dash-table-card {
    overflow: hidden;
    border-radius: 18px;
  }
  .dash-table-card table tr.dash-row {
    opacity: 0;
    transform: translateX(-10px);
    animation: dashRowIn .45s cubic-bezier(.22, 1, .36, 1) forwards;
    animation-delay: var(--row-delay, 0ms);
    transition: background-color .18s ease, transform .18s ease;
  }
  .dash-table-card table tr.dash-row:hover {
    background-color: rgba(59, 130, 246, .06);
    transform: translateX(3px);
  }
  @keyframes dashRowIn {
    to {
      opacity: 1;
      transform: translateX(0);
    }
  }

  @media (max-width: 720px) {
    .dash-summary {
      grid-template-columns: 1fr;
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .dash-canvas, .dash-sum-card, .dash-table-card table tr.dash-row {
      animation: none !important;
      opacity: 1 !important;
      transform: none !important;
    }
  }
</style>

<section>
  <div class="dash-banner" id="dashBanner">
    <canvas class="dash-canvas" id="dashConstellation" aria-hidden="true"></canvas>

    <div class="dash-banner-inner">
      <div>
        <h2>Halo, <?= e(user()['nama']) ?> 👋</h2>
        <p>Riwayat dan status layanan Anda.</p>
      </div>
      <div class="dash-actions">
        <a class="btn" href="<?= url('user/pinjam.php') ?>">+ Pinjam Alat</a>
        <a class="btn gh" href="<?= url('user/jadwal_ajukan.php') ?>">+ Jadwal</a>
        <a class="btn gh" href="<?= url('user/analisis.php') ?>">+ Analisis</a>
      </div>
    </div>

    <div class="dash-summary">
      <div class="dash-sum-card" style="--sum-delay:60ms">
        <b><?= count($pinjam) ?></b>
        <small>Riwayat Peminjaman Alat</small>
      </div>
      <div class="dash-sum-card" style="--sum-delay:120ms">
        <b><?= count($jadwal) ?></b>
        <small>Pengajuan Jadwal Kelas</small>
      </div>
      <div class="dash-sum-card" style="--sum-delay:180ms">
        <b><?= count($anls) ?></b>
        <small>Permintaan Layanan Analisis</small>
      </div>
    </div>
  </div>

  <h3 class="dash-sec-title" style="margin-top:10px">🔁 Peminjaman</h3>
  <div class="card tw dash-table-card">
    <table>
      <tr><th>Alat</th><th>Jumlah</th><th>Pinjam</th><th>Kembali</th><th>Status</th></tr>
      <?php foreach ($pinjam as $idx => $p): ?>
        <tr class="dash-row" style="--row-delay:<?= min($idx, 12) * 50 ?>ms">
          <td><?= e($p['nama_alat']) ?></td>
          <td><?= $p['jumlah'] ?></td>
          <td><?= tgl($p['tgl_pinjam']) ?></td>
          <td><?= tgl($p['tgl_rencana_kembali']) ?></td>
          <td><?= badge($p['status']) ?></td>
        </tr>
      <?php endforeach; if (!$pinjam) echo '<tr><td colspan="5">Belum ada peminjaman.</td></tr>'; ?>
    </table>
  </div>

  <h3 class="dash-sec-title">📅 Jadwal Kelas</h3>
  <div class="card tw dash-table-card">
    <table>
      <tr><th>Lab</th><th>Kegiatan</th><th>Tanggal</th><th>Waktu</th><th>Status</th></tr>
      <?php foreach ($jadwal as $idx => $j): ?>
        <tr class="dash-row" style="--row-delay:<?= min($idx, 12) * 50 ?>ms">
          <td><?= e($j['nama_lab']) ?></td>
          <td><?= e($j['mata_kuliah']) ?></td>
          <td><?= tgl($j['tanggal']) ?></td>
          <td><?= jam($j['jam_mulai']) ?>–<?= jam($j['jam_selesai']) ?></td>
          <td><?= badge($j['status']) ?></td>
        </tr>
      <?php endforeach; if (!$jadwal) echo '<tr><td colspan="5">Belum ada pengajuan jadwal.</td></tr>'; ?>
    </table>
  </div>

  <h3 class="dash-sec-title">🧪 Layanan Analisis</h3>
  <div class="card tw dash-table-card">
    <table>
      <tr><th>Alat</th><th>Jenis uji</th><th>Sampel</th><th>Tanggal</th><th>Status</th><th>Catatan</th></tr>
      <?php foreach ($anls as $idx => $s): ?>
        <tr class="dash-row" style="--row-delay:<?= min($idx, 12) * 50 ?>ms">
          <td><?= e($s['nama_alat']) ?></td>
          <td><?= e($s['jenis_uji']) ?></td>
          <td><?= $s['jumlah_sampel'] ?></td>
          <td><?= tgl($s['tgl_diminta']) ?></td>
          <td><?= badge($s['status']) ?></td>
          <td><?= e($s['catatan']) ?></td>
        </tr>
      <?php endforeach; if (!$anls) echo '<tr><td colspan="6">Belum ada permintaan analisis.</td></tr>'; ?>
    </table>
  </div>
</section>

<script>
(function() {
  const canvas = document.getElementById('dashConstellation');
  const box = document.getElementById('dashBanner');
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
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>