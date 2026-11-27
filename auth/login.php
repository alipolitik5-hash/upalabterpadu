<?php
require __DIR__ . '/../includes/functions.php';
if (user()) redirect(is_staff() ? 'admin/index.php' : 'index.php');

$err = '';
$pwMsg = '';
$pwErr = '';
$bukaUbahSandi = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (isset($_POST['aksi_ubah_sandi'])) {
        $bukaUbahSandi = true;
        $emailPw = trim((string)($_POST['email_pw'] ?? ''));
        $sandiLama = (string)($_POST['password_lama'] ?? '');
        $sandiBaru = (string)($_POST['password_baru'] ?? '');
        $sandiKonfirm = (string)($_POST['password_konfirmasi'] ?? '');

        $target = $emailPw !== '' ? db_one('SELECT * FROM users WHERE email=?', 's', [$emailPw]) : null;

        if (!$target || ($target['status'] ?? '') !== 'aktif') {
            $pwErr = 'Email tidak terdaftar atau akun sedang nonaktif.';
        } elseif (!password_verify($sandiLama, (string)($target['password_hash'] ?? ''))) {
            $pwErr = 'Kata sandi lama tidak sesuai.';
        } elseif (mb_strlen($sandiBaru) < 6) {
            $pwErr = 'Kata sandi baru minimal 6 karakter.';
        } elseif ($sandiBaru !== $sandiKonfirm) {
            $pwErr = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $hashBaru = password_hash($sandiBaru, PASSWORD_DEFAULT);
            db_exec('UPDATE users SET password_hash=? WHERE id_user=?', 'si', [$hashBaru, (int)$target['id_user']]);
            log_aksi('ubah_sandi_login', $target['email']);
            $pwMsg = 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.';
            $bukaUbahSandi = false;
        }
    } else {
        $u = db_one('SELECT * FROM users WHERE email=?', 's', [trim((string)($_POST['email'] ?? ''))]);
        if ($u && $u['status'] === 'aktif' && password_verify((string)($_POST['password'] ?? ''), (string)$u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id_user' => $u['id_user'],
                'nama' => $u['nama'],
                'role' => $u['role'],
                'email' => $u['email'],
            ];
            log_aksi('login', $u['email']);
            redirect(is_staff() ? 'admin/index.php' : 'index.php');
        }
        $err = 'Email atau kata sandi salah, atau akun nonaktif.';
    }
}

$judul = 'Masuk';
require __DIR__ . '/../includes/header.php';
?>
<style>
.lg-wrap{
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
.lg-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.lg-card{
  position:relative;
  z-index:2;
  width:100%;
  max-width:440px;
  margin:0 auto;
  padding:26px 28px;
  border-radius:20px;
  border:1px solid var(--ln, #e5e7eb);
  background:var(--sf, #fff);
  box-shadow:0 22px 50px rgba(2, 6, 23, .28);
  overflow:hidden;
  opacity:0;
  transform:translateY(16px);
  animation:lgCardIn .5s cubic-bezier(.22, 1, .36, 1) forwards;
}
@keyframes lgCardIn{
  to{
    opacity:1;
    transform:translateY(0);
  }
}
.lg-card::before{
  content:"";
  position:absolute;
  inset:0 0 auto 0;
  height:4px;
  background:linear-gradient(90deg, var(--br, #2563eb), var(--ok, #10b981));
}
.lg-badge{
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
.lg-badge-dot{
  width:7px;
  height:7px;
  border-radius:50%;
  background:var(--ok, #10b981);
  box-shadow:0 0 0 4px color-mix(in srgb, var(--ok, #10b981) 24%, transparent);
  animation:lgDotPulse 2.4s ease-in-out infinite;
}
@keyframes lgDotPulse{
  0%, 100%{transform:scale(1)}
  50%{transform:scale(1.22)}
}
.lg-head{
  margin-bottom:18px;
}
.lg-head h2{
  margin:0 0 6px;
  font-size:23px;
  letter-spacing:-.015em;
}
.lg-head p{
  margin:0;
  color:var(--mu, #6b7280);
  font-size:13.5px;
  line-height:1.45;
}
.lg-field{
  margin-bottom:14px;
}
.lg-field label{
  display:block;
  margin-bottom:6px;
  font-size:12.5px;
  font-weight:700;
  color:var(--tx, #111827);
}
.lg-card input{
  width:100%;
  box-sizing:border-box;
  margin:0;
  border-radius:11px;
  transition:border-color .16s ease, box-shadow .16s ease, background-color .16s ease, transform .16s ease;
}
.lg-card input:focus{
  outline:none;
  border-color:var(--br, #2563eb);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--br, #2563eb) 16%, transparent);
  transform:translateY(-1px);
}
.lg-pw-wrap{
  position:relative;
  display:flex;
  align-items:center;
}
.lg-pw-wrap input{
  padding-right:44px;
}
.lg-eye-btn{
  position:absolute;
  right:8px;
  width:32px;
  height:32px;
  border:0;
  background:transparent;
  color:var(--mu, #6b7280);
  display:inline-flex;
  align-items:center;
  justify-content:center;
  cursor:pointer;
  padding:0;
  border-radius:8px;
  transition:color .15s ease, background-color .15s ease, transform .15s ease;
}
.lg-eye-btn:hover{
  color:var(--br, #2563eb);
  background:color-mix(in srgb, var(--br, #2563eb) 9%, transparent);
  transform:scale(1.06);
}
.lg-eye-btn svg{
  width:18px;
  height:18px;
  display:block;
}
.lg-pass-foot{
  display:flex;
  justify-content:flex-end;
  margin-top:6px;
}
.lg-link-btn{
  background:none;
  border:none;
  padding:2px 4px;
  border-radius:6px;
  color:var(--br, #2563eb);
  font-size:12.5px;
  font-weight:700;
  cursor:pointer;
  transition:background-color .15s ease, transform .15s ease;
}
.lg-link-btn:hover{
  background:color-mix(in srgb, var(--br, #2563eb) 8%, transparent);
  text-decoration:underline;
  transform:translateX(-1px);
}
.lg-submit{
  width:100%;
  margin-top:6px;
  padding:10.5px 16px;
  border-radius:12px;
  font-weight:700;
  font-size:14px;
  cursor:pointer;
  box-shadow:0 8px 20px color-mix(in srgb, var(--br, #2563eb) 24%, transparent);
  transition:transform .16s ease, filter .16s ease, box-shadow .16s ease;
}
.lg-submit:hover{
  transform:translateY(-2px);
  filter:brightness(1.04);
  box-shadow:0 12px 24px color-mix(in srgb, var(--br, #2563eb) 32%, transparent);
}
.lg-submit:active{
  transform:translateY(0);
}
.lg-pw-box{
  margin-top:20px;
  padding:18px;
  border-radius:15px;
  background:linear-gradient(180deg, color-mix(in srgb, var(--br, #2563eb) 4%, var(--bg, #f8fafc)), color-mix(in srgb, var(--bg, #f8fafc) 82%, var(--sf, #fff)));
  border:1px solid color-mix(in srgb, var(--br, #2563eb) 22%, var(--ln, #e5e7eb));
  animation:lgFadeIn .24s cubic-bezier(.22, 1, .36, 1);
}
@keyframes lgFadeIn{
  from{opacity:0;transform:translateY(-6px)}
  to{opacity:1;transform:translateY(0)}
}
.lg-pw-head{
  margin-bottom:14px;
}
.lg-pw-head h3{
  margin:0 0 4px;
  font-size:15.5px;
}
.lg-pw-head p{
  margin:0;
  font-size:12.5px;
  color:var(--mu, #6b7280);
  line-height:1.45;
}
.lg-pw-actions{
  display:flex;
  gap:10px;
  align-items:center;
  margin-top:16px;
}
.lg-pw-actions .btn{
  flex:1;
  justify-content:center;
  border-radius:11px;
  transition:transform .16s ease;
}
.lg-pw-actions .btn:hover{
  transform:translateY(-1px);
}
.lg-footer-link{
  font-size:13px;
  color:var(--mu, #6b7280);
  margin:18px 0 0;
  padding-top:16px;
  border-top:1px solid var(--ln, #e5e7eb);
  text-align:center;
}
.lg-footer-link a{
  color:var(--br, #2563eb);
  font-weight:700;
  text-decoration:none;
}
.lg-footer-link a:hover{
  text-decoration:underline;
}

@media (prefers-reduced-motion: reduce){
  .lg-canvas, .lg-card, .lg-badge-dot, .lg-pw-box{
    animation:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="lg-wrap" id="lgWrap">
 <canvas class="lg-canvas" id="lgConstellation" aria-hidden="true"></canvas>

 <div class="card form lg-card">
  <div class="lg-head">
   <span class="lg-badge"><span class="lg-badge-dot"></span>UPA Lab Terpadu</span>
   <h2>Masuk</h2>
   <p>Gunakan akun terdaftar Anda untuk mengakses layanan laboratorium.</p>
  </div>

  <?php if ($err !== ''): ?>
   <div class="flash err" style="margin-bottom:14px"><?= e($err) ?></div>
  <?php endif; ?>
  <?php if ($pwMsg !== ''): ?>
   <div class="flash ok" style="margin-bottom:14px"><?= e($pwMsg) ?></div>
  <?php endif; ?>

  <form method="post" id="formMasuk">
   <?= csrf_field() ?>

   <div class="lg-field">
    <label for="lgEmail">Email</label>
    <input id="lgEmail" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@email.com" autocomplete="email" required>
   </div>

   <div class="lg-field">
    <label for="lgPassword">Kata sandi</label>
    <div class="lg-pw-wrap">
     <input id="lgPassword" type="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
     <button type="button" class="lg-eye-btn" data-target="lgPassword" aria-label="Lihat kata sandi" title="Lihat kata sandi">
      <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
       <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
       <circle cx="12" cy="12" r="3"></circle>
      </svg>
      <svg class="icon-eye-off" style="display:none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
       <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
       <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
       <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
       <line x1="1" y1="1" x2="23" y2="23"></line>
      </svg>
     </button>
    </div>
    <div class="lg-pass-foot">
     <button type="button" class="lg-link-btn" id="btnToggleUbahSandi">Ubah kata sandi?</button>
    </div>
   </div>

   <button type="submit" class="btn lg-submit">Masuk</button>
  </form>

  <div class="lg-pw-box" id="boxUbahSandi" style="<?= $bukaUbahSandi ? '' : 'display:none' ?>">
   <div class="lg-pw-head">
    <h3>Ubah Kata Sandi</h3>
    <p>Verifikasi email dan kata sandi lama untuk memperbarui kata sandi akun.</p>
   </div>

   <?php if ($pwErr !== ''): ?>
    <div class="flash err" style="margin-bottom:12px"><?= e($pwErr) ?></div>
   <?php endif; ?>

   <form method="post" id="formUbahSandi">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi_ubah_sandi" value="1">

    <div class="lg-field">
     <label for="pwEmail">Email akun</label>
     <input id="pwEmail" type="email" name="email_pw" value="<?= e($_POST['email_pw'] ?? ($_POST['email'] ?? '')) ?>" placeholder="nama@email.com" required>
    </div>

    <div class="lg-field">
     <label for="pwLama">Kata sandi lama</label>
     <div class="lg-pw-wrap">
      <input id="pwLama" type="password" name="password_lama" placeholder="Kata sandi saat ini" required>
      <button type="button" class="lg-eye-btn" data-target="pwLama" aria-label="Lihat kata sandi" title="Lihat kata sandi">
       <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
        <circle cx="12" cy="12" r="3"></circle>
       </svg>
       <svg class="icon-eye-off" style="display:none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
        <line x1="1" y1="1" x2="23" y2="23"></line>
       </svg>
      </button>
     </div>
    </div>

    <div class="lg-field">
     <label for="pwBaru">Kata sandi baru</label>
     <div class="lg-pw-wrap">
      <input id="pwBaru" type="password" name="password_baru" minlength="6" placeholder="Minimal 6 karakter" required>
      <button type="button" class="lg-eye-btn" data-target="pwBaru" aria-label="Lihat kata sandi" title="Lihat kata sandi">
       <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
        <circle cx="12" cy="12" r="3"></circle>
       </svg>
       <svg class="icon-eye-off" style="display:none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
        <line x1="1" y1="1" x2="23" y2="23"></line>
       </svg>
      </button>
     </div>
    </div>

    <div class="lg-field" style="margin-bottom:0">
     <label for="pwKonfirm">Konfirmasi kata sandi baru</label>
     <div class="lg-pw-wrap">
      <input id="pwKonfirm" type="password" name="password_konfirmasi" minlength="6" placeholder="Ulangi kata sandi baru" required>
      <button type="button" class="lg-eye-btn" data-target="pwKonfirm" aria-label="Lihat kata sandi" title="Lihat kata sandi">
       <svg class="icon-eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
        <circle cx="12" cy="12" r="3"></circle>
       </svg>
       <svg class="icon-eye-off" style="display:none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
        <line x1="1" y1="1" x2="23" y2="23"></line>
       </svg>
      </button>
     </div>
    </div>

    <div class="lg-pw-actions">
     <button type="submit" class="btn">Simpan Sandi Baru</button>
     <button type="button" class="btn gh" id="btnBatalUbahSandi">Tutup</button>
    </div>
   </form>
  </div>

  <p class="lg-footer-link">Belum punya akun? <a href="<?= url('auth/register.php') ?>">Daftar</a></p>
 </div>
</div>

<script>
(function() {
  // 0. Animasi Titik & Garis Penghubung pada Latar Login
  const canvas = document.getElementById('lgConstellation');
  const wrap = document.getElementById('lgWrap');
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (canvas && wrap && !reduceMotion) {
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
  }

  // 1. Toggle Lihat/Sembunyikan Kata Sandi
  document.querySelectorAll('.lg-eye-btn').forEach((btn) => {
    const eyeOpen = btn.querySelector('.icon-eye');
    const eyeOff = btn.querySelector('.icon-eye-off');

    btn.addEventListener('click', () => {
      const target = document.getElementById(btn.dataset.target);
      if (!target) return;
      const show = target.type === 'password';
      target.type = show ? 'text' : 'password';

      if (eyeOpen) eyeOpen.style.display = show ? 'none' : 'block';
      if (eyeOff) eyeOff.style.display = show ? 'block' : 'none';

      const label = show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi';
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', label);
    });
  });

  // 2. Toggle Form Ubah Kata Sandi & Validasi Konfirmasi
  const btnOpen = document.getElementById('btnToggleUbahSandi');
  const btnClose = document.getElementById('btnBatalUbahSandi');
  const box = document.getElementById('boxUbahSandi');
  const mainEmail = document.getElementById('lgEmail');
  const pwEmail = document.getElementById('pwEmail');
  const formPw = document.getElementById('formUbahSandi');
  const pwBaru = document.getElementById('pwBaru');
  const pwKonfirm = document.getElementById('pwKonfirm');

  if (btnOpen && box) {
    btnOpen.addEventListener('click', () => {
      const show = box.style.display === 'none';
      box.style.display = show ? '' : 'none';
      if (show) {
        if (pwEmail && mainEmail && !pwEmail.value.trim() && mainEmail.value.trim()) {
          pwEmail.value = mainEmail.value.trim();
        }
        if (pwEmail) pwEmail.focus();
      }
    });
  }

  if (btnClose && box) {
    btnClose.addEventListener('click', () => {
      box.style.display = 'none';
    });
  }

  if (formPw && pwBaru && pwKonfirm) {
    formPw.addEventListener('submit', (e) => {
      if (pwBaru.value !== pwKonfirm.value) {
        e.preventDefault();
        pwKonfirm.setCustomValidity('Konfirmasi kata sandi baru tidak cocok.');
        pwKonfirm.reportValidity();
      } else {
        pwKonfirm.setCustomValidity('');
      }
    });
    pwKonfirm.addEventListener('input', () => pwKonfirm.setCustomValidity(''));
  }
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>