<?php if (($layout ?? 'public') === 'admin'): ?>
 </div>
</div>
<?php else: ?>
<style>
.lab-footer {
  position: relative;
  overflow: hidden;
  margin-top: 28px;
  background:
    radial-gradient(circle at 88% 18%, rgba(56, 189, 248, .18), transparent 40%),
    linear-gradient(140deg, #090e1a 0%, #0f172a 58%, #0c233b 100%);
  color: #e2e8f0;
  font-size: 13px;
  border-top: 3px solid #2563eb;
}

.lab-footer-canvas {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  z-index: 1;
  pointer-events: none;
}

.lab-footer-inner {
  position: relative;
  z-index: 2;
  max-width: 1060px;
  margin: 0 auto;
  padding: 28px 20px 24px;
  display: grid;
  grid-template-columns: 1.3fr 0.85fr 0.95fr 1.15fr;
  gap: 20px 24px;
  align-items: start;
}

.lab-footer-col {
  opacity: 0;
  transform: translateY(10px);
  animation: labFootIn .48s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay: var(--ft-delay, 0ms);
}

@keyframes labFootIn {
  to { opacity: 1; transform: translateY(0); }
}

.lab-footer-brand-top {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 8px;
}

.lab-footer-logo {
  width: 42px;
  height: 42px;
  padding: 4px;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid rgba(148, 163, 184, .35);
  box-shadow: 0 4px 12px rgba(2, 6, 23, .28);
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  transition: transform .2s ease, box-shadow .2s ease;
}

.lab-footer-brand-top:hover .lab-footer-logo {
  transform: translateY(-2px) scale(1.04);
  box-shadow: 0 8px 18px rgba(2, 6, 23, .38);
}

.lab-footer-logo img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  display: block;
}

.lab-footer-brand-name {
  font-weight: 800;
  font-size: 12px;
  line-height: 1.25;
  text-transform: uppercase;
  letter-spacing: .3px;
  color: #f8fafc;
}

.lab-footer-desc {
  margin: 0;
  max-width: 255px;
  font-size: 12px;
  line-height: 1.5;
  color: #94a3b8;
}

.lab-footer-col h4 {
  margin: 0 0 11px;
  padding-bottom: 6px;
  font-size: 12.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .05em;
  color: #f8fafc;
  border-bottom: 1px solid rgba(148, 163, 184, .18);
}

.lab-footer-links {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.lab-footer-links a {
  display: inline-block;
  color: #cbd5e1;
  text-decoration: none;
  font-size: 12.5px;
  line-height: 1.4;
  transition: color .16s ease, transform .16s ease;
}

.lab-footer-links a:hover {
  color: #60a5fa;
  transform: translateX(3px);
}

.lab-footer-contact {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  flex-direction: column;
  gap: 7px;
  font-size: 12px;
  line-height: 1.42;
  color: #cbd5e1;
}

.lab-footer-contact li {
  display: flex;
  align-items: flex-start;
  gap: 7px;
  transition: transform .16s ease, color .16s ease;
}

.lab-footer-contact li:hover {
  transform: translateX(2px);
  color: #f8fafc;
}

.lab-footer-copy {
  position: relative;
  z-index: 2;
  background: rgba(9, 14, 26, .88);
  border-top: 1px solid rgba(148, 163, 184, .12);
  padding: 10px 20px;
  font-size: 11.5px;
  color: #94a3b8;
}

.lab-footer-copy-inner {
  max-width: 1060px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

@media (max-width: 860px) {
  .lab-footer-inner {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    padding: 24px 18px 20px;
  }
}

@media (max-width: 560px) {
  .lab-footer-inner {
    grid-template-columns: 1fr;
    gap: 16px;
    padding: 20px 16px 18px;
  }
  .lab-footer-copy-inner {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (prefers-reduced-motion: reduce) {
  .lab-footer-canvas, .lab-footer-col, .lab-footer-logo, .lab-footer-links a, .lab-footer-contact li {
    animation: none !important;
    transition: none !important;
    opacity: 1 !important;
    transform: none !important;
  }
}
</style>
<footer class="lab-footer" id="labFooter">
  <canvas class="lab-footer-canvas" id="labFooterConstellation" aria-hidden="true"></canvas>
  <div class="lab-footer-inner">
    <div class="lab-footer-col" style="--ft-delay: 40ms">
      <div class="lab-footer-brand-top">
        <div class="lab-footer-logo">
          <img src="<?= url('assets/img/logo-utu.jpg') ?>" alt="Logo Universitas Teuku Umar">
        </div>
        <div class="lab-footer-brand-name">
          UPA LABORATORIUM TERPADU<br>UNIVERSITAS TEUKU UMAR
        </div>
      </div>
      <p class="lab-footer-desc">
        Pusat layanan praktikum, penelitian, peminjaman alat, dan analisis laboratorium berbasis digital.
      </p>
    </div>

    <div class="lab-footer-col" style="--ft-delay: 90ms">
      <h4>Link Cepat</h4>
      <ul class="lab-footer-links">
        <li><a href="<?= url('index.php') ?>">Beranda</a></li>
        <li><a href="<?= url('jadwal.php') ?>">Jadwal</a></li>
        <li><a href="<?= url('alat.php') ?>">Katalog Alat</a></li>
        <li><a href="<?= url('dokumen.php') ?>">Dokumen</a></li>
        <li><a href="<?= url('auth/login.php') ?>">Masuk</a></li>
      </ul>
    </div>

    <div class="lab-footer-col" style="--ft-delay: 140ms">
      <h4>Layanan Digital</h4>
      <ul class="lab-footer-links">
        <li><a href="<?= url('user/jadwal_ajukan.php') ?>">Penjadwalan Kelas</a></li>
        <li><a href="<?= url('user/pinjam.php') ?>">Peminjaman Alat</a></li>
        <li><a href="<?= url('user/analisis.php') ?>">Alat Analisis</a></li>
        <li><a href="<?= url('user/dashboard.php') ?>">Layanan</a></li>
      </ul>
    </div>

    <div class="lab-footer-col" style="--ft-delay: 190ms">
      <h4>Kontak</h4>
      <ul class="lab-footer-contact">
        <li><span>📍</span><span>Universitas Teuku Umar, Aceh Barat</span></li>
        <li><span>🕒</span><span>Senin - Jumat : 08.00 - 16.45 WIB</span></li>
        <li><span>✉️</span><span>labterpadu@utu.ac.id</span></li>
      </ul>
    </div>
  </div>

  <div class="lab-footer-copy">
    <div class="lab-footer-copy-inner">
      <span>&copy; <?= date('Y') ?> UPA Laboratorium Terpadu Universitas Teuku Umar.</span>
      <span>Meureubo, Aceh Barat</span>
    </div>
  </div>
</footer>
<script>
(function() {
  const canvas = document.getElementById('labFooterConstellation');
  const box = document.getElementById('labFooter');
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

    const n = Math.max(14, Math.min(32, Math.floor((w * h) / 15000)));
    pts = Array.from({ length: n }, (_, i) => ({
      x: Math.random() * w,
      y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.45,
      vy: (Math.random() - 0.5) * 0.45,
      r: i % 6 === 0 ? 2.8 : 1.5,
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
          ctx.strokeStyle = `rgba(186, 230, 253, ${((1 - d / maxD) * 0.24).toFixed(3)})`;
          ctx.lineWidth = 1;
          ctx.moveTo(a.x, a.y);
          ctx.lineTo(b.x, b.y);
          ctx.stroke();
        }
      }
      ctx.beginPath();
      ctx.arc(a.x, a.y, a.r, 0, Math.PI * 2);
      ctx.fillStyle = a.gold ? 'rgba(254, 240, 138, 0.85)' : 'rgba(186, 230, 253, 0.72)';
      ctx.fill();
    }
    requestAnimationFrame(tick);
  }

  window.addEventListener('resize', resize);
  resize();
  requestAnimationFrame(tick);
})();
</script>
</div>
<?php endif; ?>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>