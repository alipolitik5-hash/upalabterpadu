<?php
$judul = 'Jadwal Laboratorium';
require __DIR__ . '/includes/header.php';
$lab  = (int)($_GET['lab'] ?? 0);
$sql  = "SELECT j.*, l.nama_lab, u.nama FROM jadwal_kelas j JOIN laboratorium l USING(id_lab) JOIN users u USING(id_user)
         WHERE j.status='disetujui' AND j.tanggal>=CURDATE()" . ($lab ? ' AND j.id_lab=?' : '') . ' ORDER BY j.tanggal, j.jam_mulai';
$rows = $lab ? db_all($sql, 'i', [$lab]) : db_all($sql);
$labs = db_all('SELECT * FROM laboratorium ORDER BY nama_lab');
?>

<style>
  .jdw-banner {
    position: relative;
    overflow: hidden;
    border-radius: 20px;
    padding: 22px 24px;
    margin-bottom: 16px;
    color: #fff;
    background:
      radial-gradient(circle at 88% 20%, rgba(56, 189, 248, .24), transparent 38%),
      linear-gradient(125deg, #0f294a 0%, #164e87 55%, #0e7490 100%);
    box-shadow: 0 14px 32px rgba(15, 23, 42, .12);
  }
  .jdw-canvas {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    pointer-events: none;
  }
  .jdw-banner-inner {
    position: relative;
    z-index: 2;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
  }
  .jdw-banner h2 {
    margin: 0;
    font-size: clamp(20px, 2.6vw, 28px);
    color: #fff;
    font-weight: 800;
  }
  .jdw-banner p {
    margin: 4px 0 0;
    font-size: 13.5px;
    color: rgba(255, 255, 255, .88);
  }
  .jdw-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }
  .jdw-count {
    padding: 7px 14px;
    border-radius: 999px;
    background: rgba(250, 204, 21, .95);
    color: #0f172a;
    font-size: 12px;
    font-weight: 800;
    animation: jdwPulse 2.8s ease-in-out infinite;
  }
  @keyframes jdwPulse {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-2px); }
  }
  .jdw-banner .btn.ac {
    transition: transform .18s ease, box-shadow .18s ease;
  }
  .jdw-banner .btn.ac:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(2, 6, 23, .25);
  }

  .jdw-bar {
    transition: transform .2s ease;
  }
  .jdw-bar select {
    transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
  }
  .jdw-bar select:hover,
  .jdw-bar select:focus {
    transform: translateY(-1px);
  }

  .jdw-table-card {
    overflow: hidden;
    border-radius: 18px;
  }
  .jdw-table-card table tr.jdw-row {
    opacity: 0;
    transform: translateX(-10px);
    animation: jdwRowIn .45s cubic-bezier(.22, 1, .36, 1) forwards;
    animation-delay: var(--row-delay, 0ms);
    transition: background-color .18s ease, transform .18s ease;
  }
  .jdw-table-card table tr.jdw-row:hover {
    background-color: rgba(59, 130, 246, .06);
    transform: translateX(3px);
  }
  @keyframes jdwRowIn {
    to {
      opacity: 1;
      transform: translateX(0);
    }
  }

  @media (prefers-reduced-motion: reduce) {
    .jdw-canvas, .jdw-count, .jdw-table-card table tr.jdw-row {
      animation: none !important;
      opacity: 1 !important;
      transform: none !important;
    }
  }
</style>

<section>
  <div class="jdw-banner" id="jdwBanner">
    <canvas class="jdw-canvas" id="jdwConstellation" aria-hidden="true"></canvas>
    <div class="jdw-banner-inner">
      <div>
        <h2>Jadwal Pemakaian Laboratorium</h2>
        <p>Jadwal yang sudah disetujui pengelola.</p>
      </div>
      <div class="jdw-right">
        <span class="jdw-count"><?= count($rows) ?> Jadwal Aktif</span>
        <a class="btn ac" href="<?= url('user/jadwal_ajukan.php') ?>">+ Ajukan Jadwal</a>
      </div>
    </div>
  </div>

  <form class="bar jdw-bar" method="get">
    <select name="lab" onchange="this.form.submit()">
      <option value="0">Semua laboratorium</option>
      <?php foreach ($labs as $l): ?>
        <option value="<?= $l['id_lab'] ?>" <?= $lab == $l['id_lab'] ? 'selected' : '' ?>><?= e($l['nama_lab']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>

  <div class="card tw jdw-table-card">
    <table>
      <tr>
        <th>Tanggal</th>
        <th>Waktu</th>
        <th>Laboratorium</th>
        <th>Kegiatan</th>
        <th>Penanggung jawab</th>
      </tr>
      <?php foreach ($rows as $idx => $j): ?>
        <tr class="jdw-row" style="--row-delay:<?= min($idx, 12) * 55 ?>ms">
          <td><?= tgl($j['tanggal']) ?></td>
          <td><?= jam($j['jam_mulai']) ?>–<?= jam($j['jam_selesai']) ?></td>
          <td><?= e($j['nama_lab']) ?></td>
          <td><?= e($j['mata_kuliah']) ?></td>
          <td><?= e($j['nama']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="5">Belum ada jadwal.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</section>

<script>
(function() {
  const canvas = document.getElementById('jdwConstellation');
  const box = document.getElementById('jdwBanner');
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

<?php require __DIR__ . '/includes/footer.php'; ?>