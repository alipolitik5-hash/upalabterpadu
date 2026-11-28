<?php
require __DIR__ . '/../includes/functions.php';

$err = '';
$allowedRoles = ['mahasiswa', 'dosen', 'asisten', 'peneliti'];

$fakultasList = [
    'Fakultas Teknik',
    'Fakultas Ekonomi dan Bisnis',
    'Fakultas Pertanian',
    'Fakultas Perikanan dan Ilmu Kelautan',
    'Fakultas Kesehatan Masyarakat',
    'Fakultas Ilmu Sosial dan Ilmu Politik',
    'Lainnya',
];

$prodiByFakultas = [
    'Fakultas Teknik' => [
        'Teknologi Informasi',
        'Teknik Sipil',
        'Teknik Mesin',
        'Teknik Industri',
    ],
    'Fakultas Ekonomi dan Bisnis' => [
        'Manajemen',
        'Akuntansi',
        'Ekonomi Pembangunan',
    ],
    'Fakultas Pertanian' => [
        'Agroteknologi',
        'Agribisnis',
        'Teknologi Hasil Pertanian',
    ],
    'Fakultas Perikanan dan Ilmu Kelautan' => [
        'Ilmu Kelautan',
        'Sumberdaya Akuatik',
        'Perikanan',
    ],
    'Fakultas Kesehatan Masyarakat' => [
        'Kesehatan Masyarakat',
        'Gizi',
    ],
    'Fakultas Ilmu Sosial dan Ilmu Politik' => [
        'Ilmu Komunikasi',
        'Ilmu Administrasi Negara',
        'Sosiologi',
    ],
    'Lainnya' => [
        'Program Studi / Unit Lainnya',
    ],
];

function users_existing_columns(): array {
    static $cols = null;
    if ($cols !== null) {
        return $cols;
    }
    $cols = [];
    try {
        $rows = db_all('SHOW COLUMNS FROM users');
        foreach ($rows as $row) {
            if (!empty($row['Field'])) {
                $cols[] = (string)$row['Field'];
            }
        }
    } catch (Throwable $ex) {
        $cols = [];
    }
    return $cols;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $nama     = trim((string)($_POST['nama'] ?? ''));
    $nim      = trim((string)($_POST['nim_nip'] ?? ''));
    $email    = trim((string)($_POST['email'] ?? ''));
    $hp       = trim((string)($_POST['no_hp'] ?? ''));
    $role     = trim((string)($_POST['role'] ?? ''));
    $fakultas = trim((string)($_POST['fakultas'] ?? ''));
    $prodi    = trim((string)($_POST['prodi'] ?? ''));
    $pw       = (string)($_POST['password'] ?? '');
    $pw2      = (string)($_POST['password2'] ?? '');

    if ($nama === '') {
        $err = 'Nama lengkap wajib diisi.';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Masukkan alamat email yang valid.';
    } elseif (!in_array($role, $allowedRoles, true)) {
        $err = 'Peran pengguna tidak valid.';
    } elseif (strlen($pw) < 6) {
        $err = 'Kata sandi minimal 6 karakter.';
    } elseif ($pw !== $pw2) {
        $err = 'Konfirmasi kata sandi tidak sama.';
    } else {
        $cols = users_existing_columns();
        $fields = ['nama', 'nim_nip', 'email', 'no_hp', 'password_hash', 'role'];
        $types  = 'ssssss';
        $vals   = [$nama, $nim, $email, $hp, password_hash($pw, PASSWORD_DEFAULT), $role];

        $extraMap = [
            'fakultas'   => $fakultas,
            'prodi'      => $prodi,
            'prodi_unit' => $prodi,
        ];

        foreach ($extraMap as $colName => $colVal) {
            if ($colVal !== '' && in_array($colName, $cols, true) && !in_array($colName, $fields, true)) {
                $fields[] = $colName;
                $types   .= 's';
                $vals[]   = $colVal;
            }
        }

        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        $sql = 'INSERT INTO users(' . implode(', ', $fields) . ') VALUES(' . $placeholders . ')';

        try {
            db_exec($sql, $types, $vals);
            flash('Pendaftaran berhasil. Silakan masuk.');
            redirect('auth/login.php');
        } catch (mysqli_sql_exception $ex) {
            $err = 'Email sudah terdaftar. Gunakan email lain atau silakan masuk.';
        }
    }
}

$roleTerpilih = $_POST['role'] ?? 'mahasiswa';
if (!in_array($roleTerpilih, $allowedRoles, true)) {
    $roleTerpilih = 'mahasiswa';
}

$fakultasTerpilih = $_POST['fakultas'] ?? '';
$prodiTerpilih    = $_POST['prodi'] ?? '';

$judul = 'Daftar';
require __DIR__ . '/../includes/header.php';
?>
<style>
.reg-wrap{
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
.reg-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.reg-card{
  position:relative;
  z-index:2;
  width:100%;
  max-width:560px;
  margin:0 auto;
  padding:24px 26px;
  border-radius:18px;
  border:1px solid var(--ln, #e5e7eb);
  background:var(--sf, #fff);
  box-shadow:0 22px 50px rgba(2, 6, 23, .28);
  opacity:0;
  transform:translateY(16px);
  animation:regCardIn .5s cubic-bezier(.22, 1, .36, 1) forwards;
}
@keyframes regCardIn{
  to{
    opacity:1;
    transform:translateY(0);
  }
}
.reg-head{
  margin-bottom:18px;
  padding-bottom:12px;
  border-bottom:1px solid var(--ln, #e5e7eb);
}
.reg-badge{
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
.reg-badge-dot{
  width:7px;
  height:7px;
  border-radius:50%;
  background:var(--ok, #10b981);
  animation:regDotPulse 2.4s ease-in-out infinite;
}
@keyframes regDotPulse{
  0%, 100%{transform:scale(1)}
  50%{transform:scale(1.22)}
}
.reg-head h2{
  margin:0 0 6px;
  font-size:21px;
  letter-spacing:-.01em;
}
.reg-head p{
  margin:0;
  font-size:13.5px;
  color:var(--mu, #6b7280);
}
.reg-anim-item{
  opacity:0;
  transform:translateY(10px);
  animation:regItemIn .45s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--reg-delay, 0ms);
}
@keyframes regItemIn{
  to{
    opacity:1;
    transform:translateY(0);
  }
}
.reg-field{
  margin-bottom:14px;
}
.reg-field label{
  display:block;
  margin-bottom:6px;
  font-size:12.5px;
  font-weight:700;
  color:var(--tx, #111827);
}
.reg-card input,
.reg-card select{
  width:100%;
  box-sizing:border-box;
  margin:0;
  border-radius:10px;
  transition:border-color .16s ease, box-shadow .16s ease, transform .16s ease;
}
.reg-card input:focus,
.reg-card select:focus{
  outline:none;
  border-color:var(--br, #2563eb);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--br, #2563eb) 16%, transparent);
  transform:translateY(-1px);
}
.reg-pw-wrap{
  position:relative;
  display:flex;
  align-items:center;
}
.reg-pw-wrap input{
  padding-right:44px;
}
.reg-eye-btn{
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
.reg-eye-btn:hover{
  color:var(--br, #2563eb);
  background:color-mix(in srgb, var(--br, #2563eb) 9%, transparent);
  transform:scale(1.06);
}
.reg-eye-btn svg{
  width:18px;
  height:18px;
  display:block;
}
.reg-meta{
  margin-top:6px;
  min-height:18px;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:8px;
  font-size:11.5px;
  color:var(--mu, #6b7280);
}
.reg-bars{
  display:flex;
  gap:4px;
  flex:1;
  max-width:120px;
}
.reg-bars span{
  height:4px;
  flex:1;
  border-radius:999px;
  background:var(--ln, #e5e7eb);
  transition:background-color .22s ease, transform .22s ease;
}
.reg-submit{
  width:100%;
  margin-top:6px;
  padding:10px 16px;
  border-radius:11px;
  font-weight:700;
  font-size:14px;
  cursor:pointer;
  transition:transform .16s ease, box-shadow .16s ease, filter .16s ease;
}
.reg-submit:hover{
  transform:translateY(-2px);
  filter:brightness(1.04);
  box-shadow:0 10px 22px color-mix(in srgb, var(--br, #2563eb) 28%, transparent);
}
.reg-submit:active{
  transform:translateY(0);
}
.reg-foot{
  margin-top:16px;
  padding-top:14px;
  border-top:1px solid var(--ln, #e5e7eb);
  text-align:center;
  font-size:13px;
  color:var(--mu, #6b7280);
}
.reg-foot a{
  font-weight:700;
  text-decoration:none;
}
.reg-foot a:hover{
  text-decoration:underline;
}

@media (prefers-reduced-motion: reduce){
  .reg-canvas, .reg-card, .reg-badge-dot, .reg-anim-item{
    animation:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="reg-wrap" id="regWrap">
 <canvas class="reg-canvas" id="regConstellation" aria-hidden="true"></canvas>

 <div class="card reg-card">
  <div class="reg-head reg-anim-item" style="--reg-delay:40ms">
   <span class="reg-badge"><span class="reg-badge-dot"></span>Registrasi Akun</span>
   <h2>Pendaftaran Pengguna</h2>
   <p>Untuk dosen, mahasiswa, asisten praktikum, dan peneliti.</p>
  </div>

  <?php if ($err !== ''): ?>
   <div class="flash err reg-anim-item" style="--reg-delay:70ms"><?= e($err) ?></div>
  <?php endif; ?>

  <form method="post" id="formDaftar" novalidate>
   <?= csrf_field() ?>

   <div class="reg-field reg-anim-item" style="--reg-delay:90ms">
    <label for="regNama">Nama lengkap</label>
    <input id="regNama" name="nama" value="<?= e($_POST['nama'] ?? '') ?>" placeholder="Masukkan nama lengkap" required>
   </div>

   <div class="row reg-anim-item" style="--reg-delay:140ms">
    <div class="reg-field">
     <label for="regNim">NIM / NIP</label>
     <input id="regNim" name="nim_nip" value="<?= e($_POST['nim_nip'] ?? '') ?>" placeholder="Opsional">
    </div>
    <div class="reg-field">
     <label for="regHp">No. HP</label>
     <input id="regHp" type="tel" name="no_hp" value="<?= e($_POST['no_hp'] ?? '') ?>" placeholder="0812xxxxxxxx">
    </div>
   </div>

   <div class="reg-field reg-anim-item" style="--reg-delay:190ms">
    <label for="regEmail">Email</label>
    <input id="regEmail" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@email.com" required>
   </div>

   <div class="reg-field reg-anim-item" style="--reg-delay:215ms">
    <label for="regRole">Peran</label>
    <select id="regRole" name="role">
     <?php foreach ($allowedRoles as $rOpt): ?>
      <option value="<?= e($rOpt) ?>" <?= $roleTerpilih === $rOpt ? 'selected' : '' ?>><?= e(ucfirst($rOpt)) ?></option>
     <?php endforeach; ?>
    </select>
   </div>

   <div class="row reg-anim-item" style="--reg-delay:240ms">
    <div class="reg-field">
     <label for="regFakultas">Fakultas</label>
     <select id="regFakultas" name="fakultas">
      <option value="">Pilih Fakultas</option>
      <?php foreach ($fakultasList as $fakOpt): ?>
       <option value="<?= e($fakOpt) ?>" <?= $fakultasTerpilih === $fakOpt ? 'selected' : '' ?>><?= e($fakOpt) ?></option>
      <?php endforeach; ?>
     </select>
    </div>

    <div class="reg-field">
     <label for="regProdi">Program Studi</label>
     <select id="regProdi" name="prodi">
      <option value="">Pilih Program Studi</option>
      <?php
      $prodiCandidates = $prodiByFakultas[$fakultasTerpilih] ?? array_unique(array_merge(...array_values($prodiByFakultas)));
      foreach ($prodiCandidates as $prdOpt):
      ?>
       <option value="<?= e($prdOpt) ?>" <?= $prodiTerpilih === $prdOpt ? 'selected' : '' ?>><?= e($prdOpt) ?></option>
      <?php endforeach; ?>
     </select>
    </div>
   </div>

   <div class="row reg-anim-item" style="--reg-delay:290ms">
    <div class="reg-field">
     <label for="regPassword">Kata sandi</label>
     <div class="reg-pw-wrap">
      <input id="regPassword" type="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
      <button type="button" class="reg-eye-btn" data-target="regPassword" aria-label="Lihat kata sandi" title="Lihat kata sandi">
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
     <div class="reg-meta">
      <div class="reg-bars" id="regBars" aria-hidden="true">
       <span></span><span></span><span></span><span></span>
      </div>
      <span id="regStrengthText">Min. 6 karakter</span>
     </div>
    </div>

    <div class="reg-field">
     <label for="regPassword2">Ulangi kata sandi</label>
     <div class="reg-pw-wrap">
      <input id="regPassword2" type="password" name="password2" minlength="6" placeholder="Ketik ulang kata sandi" required>
      <button type="button" class="reg-eye-btn" data-target="regPassword2" aria-label="Lihat kata sandi" title="Lihat kata sandi">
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
     <div class="reg-meta">
      <span id="regMatchText"></span>
     </div>
    </div>
   </div>

   <div class="reg-anim-item" style="--reg-delay:340ms">
    <button type="submit" class="btn reg-submit">Daftar Akun</button>
   </div>

   <div class="reg-foot reg-anim-item" style="--reg-delay:380ms">
    Sudah punya akun? <a href="<?= url('auth/login.php') ?>">Masuk di sini</a>
   </div>
  </form>
 </div>
</div>

<script>
(function() {
  // 0. Animasi Titik & Garis Penghubung pada Latar Pendaftaran
  const canvas = document.getElementById('regConstellation');
  const wrap = document.getElementById('regWrap');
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

  // 0b. Sinkronisasi Pilihan Fakultas & Program Studi
  const prodiMap = <?= json_encode($prodiByFakultas, JSON_UNESCAPED_UNICODE) ?>;
  const allProdi = Array.from(new Set(Object.values(prodiMap).flat()));
  const fakSelect = document.getElementById('regFakultas');
  const prdSelect = document.getElementById('regProdi');

  function syncProdi(preserveValue) {
    if (!fakSelect || !prdSelect) return;
    const prev = preserveValue ? prdSelect.value : '';
    const list = prodiMap[fakSelect.value] || allProdi;

    prdSelect.innerHTML = '';
    const defOpt = document.createElement('option');
    defOpt.value = '';
    defOpt.textContent = 'Pilih Program Studi';
    prdSelect.appendChild(defOpt);

    list.forEach((p) => {
      const opt = document.createElement('option');
      opt.value = p;
      opt.textContent = p;
      if (p === prev) opt.selected = true;
      prdSelect.appendChild(opt);
    });
  }

  if (fakSelect && prdSelect) {
    fakSelect.addEventListener('change', () => syncProdi(false));
  }

  // 1. Toggle Lihat/Sembunyikan Kata Sandi
  document.querySelectorAll('.reg-eye-btn').forEach((btn) => {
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

  // 2. Indikator Kekuatan & Kecocokan Kata Sandi
  const pwInput = document.getElementById('regPassword');
  const pw2Input = document.getElementById('regPassword2');
  const bars = Array.from(document.querySelectorAll('#regBars span'));
  const strengthText = document.getElementById('regStrengthText');
  const matchText = document.getElementById('regMatchText');

  const levels = [
    { label: 'Lemah', color: '#ef4444' },
    { label: 'Cukup', color: '#f59e0b' },
    { label: 'Kuat', color: '#2563eb' },
    { label: 'Sangat Kuat', color: '#10b981' },
  ];

  function updateStrength() {
    if (!pwInput || !strengthText) return;
    const val = pwInput.value || '';

    let score = 0;
    if (val.length >= 6) score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val) || /[^A-Za-z0-9]/.test(val)) score++;

    const activeColor = score > 0 ? levels[score - 1].color : '';
    bars.forEach((bar, i) => {
      const lit = i < score;
      bar.style.background = lit ? activeColor : '';
      bar.style.transform = lit ? 'scaleY(1.25)' : 'scaleY(1)';
    });

    if (!val.length) {
      strengthText.textContent = 'Min. 6 karakter';
      strengthText.style.color = '';
    } else if (val.length < 6) {
      strengthText.textContent = 'Kurang dari 6 karakter';
      strengthText.style.color = '#ef4444';
    } else {
      const info = levels[score - 1];
      strengthText.textContent = info.label;
      strengthText.style.color = info.color;
    }
  }

  function updateMatch() {
    if (!pwInput || !pw2Input || !matchText) return;
    if (!pw2Input.value.length) {
      matchText.textContent = '';
      matchText.style.color = '';
      return;
    }
    const sama = pwInput.value === pw2Input.value;
    matchText.textContent = sama ? 'Kata sandi cocok' : 'Belum sama';
    matchText.style.color = sama ? '#10b981' : '#ef4444';
  }

  if (pwInput) {
    pwInput.addEventListener('input', () => {
      updateStrength();
      updateMatch();
    });
  }
  if (pw2Input) {
    pw2Input.addEventListener('input', updateMatch);
  }
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>