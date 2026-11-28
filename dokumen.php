<?php
$judul = 'Dokumen & Panduan';
require __DIR__ . '/includes/header.php';
$rows = db_all('SELECT * FROM dokumen ORDER BY kategori, created_at DESC');
?>

<style>
  .dok-banner {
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
  .dok-canvas {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    pointer-events: none;
  }
  .dok-banner-inner {
    position: relative;
    z-index: 2;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
  }
  .dok-banner h2 {
    margin: 0;
    font-size: clamp(20px, 2.6vw, 28px);
    color: #fff;
    font-weight: 800;
  }
  .dok-banner p {
    margin: 4px 0 0;
    font-size: 13.5px;
    color: rgba(255, 255, 255, .88);
  }
  .dok-badge {
    padding: 7px 14px;
    border-radius: 999px;
    background: rgba(250, 204, 21, .95);
    color: #0f172a;
    font-size: 12px;
    font-weight: 800;
    animation: dokPulse 2.8s ease-in-out infinite;
  }
  @keyframes dokPulse {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-2px); }
  }

  .dok-table-card {
    overflow: hidden;
    border-radius: 18px;
  }
  .dok-table-card table tr.dok-row {
    opacity: 0;
    transform: translateX(-10px);
    animation: dokRowIn .45s cubic-bezier(.22, 1, .36, 1) forwards;
    animation-delay: var(--row-delay, 0ms);
    transition: background-color .18s ease, transform .18s ease;
  }
  .dok-table-card table tr.dok-row:hover {
    background-color: rgba(59, 130, 246, .06);
    transform: translateX(3px);
  }
  @keyframes dokRowIn {
    to {
      opacity: 1;
      transform: translateX(0);
    }
  }
  .dok-dl-btn {
    transition: transform .16s ease, box-shadow .16s ease;
  }
  .dok-dl-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(15, 23, 42, .14);
  }

  @media (prefers-reduced-motion: reduce) {
    .dok-canvas, .dok-badge, .dok-table-card table tr.dok-row {
      animation: none !important;
      opacity: 1 !important;
      transform: none !important;
    }
  }
</style>

<section>
  <div class="dok-banner" id="dokBanner">
    <canvas class="dok-canvas" id="dokConstellation" aria-hidden="true"></canvas>
    <div class="dok-banner-inner">
      <div>
        <h2>Dokumen &amp; Panduan</h2>
        <p>SOP, POB, panduan, dan rencana kerja UPA Laboratorium Terpadu.</p>
      </div>
      <span class="dok-badge"><?= count($rows) ?> Dokumen Tersedia</span>
    </div>
  </div>

  <div class="card tw dok-table-card">
    <table>
      <tr>
        <th>Judul</th>
        <th>Kategori</th>
        <th>Diunggah</th>
        <th></th>
      </tr>
      <?php foreach ($rows as $idx => $d): ?>
        <tr class="dok-row" style="--row-delay:<?= min($idx, 12) * 55 ?>ms">
          <td><?= e($d['judul']) ?></td>
          <td><span class="pill p-wa"><?= e($d['kategori']) ?></span></td>
          <td><?= tgl($d['created_at']) ?></td>
          <td>
            <a class="btn sm dok-dl-btn" href="<?= url($d['file_path']) ?>" target="_blank" rel="noopener noreferrer">Unduh</a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
        <tr><td colspan="4">Belum ada dokumen.</td></tr>
      <?php endif; ?>
    </table>
  </div>
</section>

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

<?php require __DIR__ . '/includes/footer.php'; ?>