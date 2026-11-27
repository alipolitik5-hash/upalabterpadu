<?php
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/jadwal_form.php';
require_login();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $err = simpan_jadwal(user()['id_user'], 'menunggu');
    if (!$err) { flash('Pengajuan jadwal terkirim, menunggu verifikasi.'); redirect('user/dashboard.php'); }
}
$judul = 'Ajukan Jadwal'; require __DIR__ . '/../includes/header.php';
?>

<style>
.jadw-wrap{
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
.jadw-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.jadw-card{
  position:relative;
  z-index:2;
  width:100%;
  max-width:640px;
  margin:0 auto;
  padding:26px 28px;
  border-radius:20px;
  border:1px solid var(--ln, #e5e7eb);
  background:var(--sf, #fff);
  box-shadow:0 22px 50px rgba(2, 6, 23, .28);
  overflow:hidden;
  opacity:0;
  transform:translateY(16px);
  animation:jadwCardIn .5s cubic-bezier(.22, 1, .36, 1) forwards;
}
@keyframes jadwCardIn{
  to{
    opacity:1;
    transform:translateY(0);
  }
}
.jadw-card::before{
  content:"";
  position:absolute;
  inset:0 0 auto 0;
  height:4px;
  background:linear-gradient(90deg, var(--br, #2563eb), var(--ok, #10b981));
}
.jadw-badge{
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
  margin-bottom:10px;
}
.jadw-badge-dot{
  width:7px;
  height:7px;
  border-radius:50%;
  background:var(--ok, #10b981);
  box-shadow:0 0 0 4px color-mix(in srgb, var(--ok, #10b981) 24%, transparent);
  animation:jadwDotPulse 2.4s ease-in-out infinite;
}
@keyframes jadwDotPulse{
  0%, 100%{transform:scale(1)}
  50%{transform:scale(1.22)}
}
.jadw-head{
  margin-bottom:18px;
}
.jadw-head h2{
  margin:0 0 6px;
  font-size:23px;
  letter-spacing:-.015em;
}
.jadw-head p{
  margin:0;
  color:var(--mu, #6b7280);
  font-size:13.5px;
  line-height:1.45;
}
.jadw-card label{
  display:block;
  margin-bottom:6px;
  font-size:12.5px;
  font-weight:700;
  color:var(--tx, #111827);
}
.jadw-card input,
.jadw-card select,
.jadw-card textarea{
  width:100%;
  box-sizing:border-box;
  border-radius:11px;
  transition:border-color .16s ease, box-shadow .16s ease, background-color .16s ease, transform .16s ease;
}
.jadw-card input:focus,
.jadw-card select:focus,
.jadw-card textarea:focus{
  outline:none;
  border-color:var(--br, #2563eb);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--br, #2563eb) 16%, transparent);
  transform:translateY(-1px);
}
.jadw-card .btn{
  border-radius:12px;
  font-weight:700;
  cursor:pointer;
  box-shadow:0 8px 20px color-mix(in srgb, var(--br, #2563eb) 24%, transparent);
  transition:transform .16s ease, filter .16s ease, box-shadow .16s ease;
}
.jadw-card .btn:hover{
  transform:translateY(-2px);
  filter:brightness(1.04);
  box-shadow:0 12px 24px color-mix(in srgb, var(--br, #2563eb) 32%, transparent);
}
.jadw-card .btn:active{
  transform:translateY(0);
}

@media (prefers-reduced-motion: reduce){
  .jadw-canvas, .jadw-card, .jadw-badge-dot{
    animation:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="jadw-wrap" id="jadwWrap">
  <canvas class="jadw-canvas" id="jadwConstellation" aria-hidden="true"></canvas>

  <div class="card form wide jadw-card">
    <div class="jadw-head">
      <span class="jadw-badge"><span class="jadw-badge-dot"></span>UPA Lab Terpadu</span>
      <h2>Ajukan Penjadwalan Kelas</h2>
      <p>Sistem otomatis memeriksa bentrok jadwal.</p>
    </div>

    <?php if ($err): ?><div class="flash err" style="margin-bottom:14px"><?= e($err) ?></div><?php endif; ?>
    <?php form_jadwal(); ?>
  </div>
</div>

<script>
(function() {
  const canvas = document.getElementById('jadwConstellation');
  const wrap = document.getElementById('jadwWrap');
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