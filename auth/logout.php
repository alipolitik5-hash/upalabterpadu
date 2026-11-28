<?php
require __DIR__ . '/../includes/functions.php';

$currentUser = user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['batal_logout'])) {
        $fallback = $currentUser ? (is_staff() ? 'admin/index.php' : 'user/dashboard.php') : 'index.php';
        $back = trim((string)($_POST['back_to'] ?? ''));
        if ($back === '' || str_contains($back, '://') || str_starts_with($back, '//')) {
            $back = $fallback;
        }
        redirect(ltrim($back, '/'));
    }

    if (isset($_POST['konfirmasi_logout'])) {
        if ($currentUser) {
            log_aksi('logout', $currentUser['email']);
        }
        $_SESSION = [];
        session_destroy();
        session_start();
        flash('Anda telah keluar.');
        redirect('index.php');
    }
}

$backTarget = $currentUser ? (is_staff() ? 'admin/index.php' : 'user/dashboard.php') : 'index.php';
$judul = 'Konfirmasi Keluar';
require __DIR__ . '/../includes/header.php';
?>

<style>
.lo-wrap{
  position:relative;
  min-height:calc(100vh - 200px);
  display:flex;
  align-items:center;
  justify-content:center;
  padding:28px 14px;
  overflow:hidden;
  border-radius:22px;
  background:
    radial-gradient(circle at 86% 18%, rgba(56, 189, 248, .22), transparent 38%),
    radial-gradient(circle at 14% 88%, rgba(239, 68, 68, .16), transparent 42%),
    linear-gradient(130deg, #0f294a 0%, #164e87 56%, #0e7490 100%);
  box-shadow:0 18px 44px rgba(15, 23, 42, .14);
}
.lo-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.lo-card{
  position:relative;
  z-index:2;
  width:100%;
  max-width:430px;
  margin:0 auto;
  padding:26px 28px;
  border-radius:20px;
  border:1px solid var(--ln, #e5e7eb);
  background:var(--sf, #fff);
  box-shadow:0 22px 50px rgba(2, 6, 23, .28);
  overflow:hidden;
  opacity:0;
  transform:translateY(16px);
  animation:loCardIn .5s cubic-bezier(.22, 1, .36, 1) forwards;
}
@keyframes loCardIn{
  to{
    opacity:1;
    transform:translateY(0);
  }
}
.lo-card::before{
  content:"";
  position:absolute;
  inset:0 0 auto 0;
  height:4px;
  background:linear-gradient(90deg, #ef4444, var(--br, #2563eb));
}
.lo-badge{
  display:inline-flex;
  align-items:center;
  gap:7px;
  padding:4px 11px;
  border-radius:999px;
  font-size:11.5px;
  font-weight:700;
  color:#b91c1c;
  background:rgba(239, 68, 68, .1);
  border:1px solid rgba(239, 68, 68, .22);
  margin-bottom:10px;
}
.lo-dot{
  width:7px;
  height:7px;
  border-radius:50%;
  background:#ef4444;
  animation:loPulse 2.2s ease-in-out infinite;
}
@keyframes loPulse{
  0%, 100%{transform:scale(1);opacity:1}
  50%{transform:scale(1.25);opacity:.75}
}
.lo-head h2{
  margin:0 0 6px;
  font-size:22px;
  letter-spacing:-.015em;
}
.lo-head p{
  margin:0;
  color:var(--mu, #6b7280);
  font-size:13.5px;
  line-height:1.5;
}
.lo-user-box{
  margin:16px 0 20px;
  padding:12px 14px;
  border-radius:13px;
  background:#f8fafc;
  border:1px solid #e2e8f0;
  font-size:13px;
  color:#334155;
}
.lo-user-box b{
  display:block;
  color:#0f172a;
  font-size:14px;
}
.lo-actions{
  display:flex;
  gap:10px;
  align-items:center;
}
.lo-actions .btn{
  flex:1;
  justify-content:center;
  text-align:center;
  border-radius:12px;
  padding:10.5px 14px;
  font-weight:700;
  cursor:pointer;
  transition:transform .16s ease, box-shadow .16s ease, filter .16s ease;
}
.lo-actions .btn:hover{
  transform:translateY(-2px);
}
.lo-btn-danger{
  background:#dc2626 !important;
  color:#fff !important;
  border-color:#dc2626 !important;
  box-shadow:0 8px 18px rgba(220, 38, 38, .25);
}
.lo-btn-danger:hover{
  filter:brightness(1.05);
}

@media (prefers-reduced-motion: reduce){
  .lo-canvas, .lo-card, .lo-dot{
    animation:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="lo-wrap" id="loWrap">
  <canvas class="lo-canvas" id="loConstellation" aria-hidden="true"></canvas>

  <div class="card form lo-card">
    <div class="lo-head">
      <span class="lo-badge"><span class="lo-dot"></span>Konfirmasi Sesi</span>
      <h2>Keluar dari Akun?</h2>
      <p>Apakah Anda yakin ingin mengakhiri sesi akun saat ini?</p>
    </div>

    <?php if ($currentUser): ?>
      <div class="lo-user-box">
        <b><?= e($currentUser['nama'] ?? 'Pengguna') ?></b>
        <span><?= e($currentUser['email'] ?? '') ?></span>
      </div>
    <?php endif; ?>

    <form method="post" class="lo-actions">
      <?= csrf_field() ?>
      <input type="hidden" name="back_to" value="<?= e($backTarget) ?>">
      <button type="submit" name="batal_logout" value="1" class="btn gh">Batal</button>
      <button type="submit" name="konfirmasi_logout" value="1" class="btn lo-btn-danger">Ya, Keluar</button>
    </form>
  </div>
</div>

<script>
(function() {
  const canvas = document.getElementById('loConstellation');
  const wrap = document.getElementById('loWrap');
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

    const n = Math.max(16, Math.min(38, Math.floor((w * h) / 15000)));
    pts = Array.from({ length: n }, (_, i) => ({
      x: Math.random() * w,
      y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.5,
      vy: (Math.random() - 0.5) * 0.5,
      r: i % 6 === 0 ? 3 : 1.7,
      gold: i % 7 === 0
    }));
  }

  function tick() {
    ctx.clearRect(0, 0, w, h);
    const maxD = 140;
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