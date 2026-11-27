<?php
require __DIR__ . '/../includes/functions.php';
require_staff();

$allowedRoles = ['admin', 'petugas', 'dosen', 'mahasiswa', 'asisten', 'peneliti'];
$allowedStatuses = ['aktif', 'nonaktif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $aksi = trim((string)($_POST['aksi'] ?? ''));

    if ($id <= 0) {
        flash('Data pengguna tidak valid.', 'err');
        redirect('admin/pengguna.php');
    }

    if (isset($_POST['hapus'])) {
        if ($id === (int)user()['id_user']) {
            flash('Tidak dapat menghapus akun sendiri.', 'err');
            redirect('admin/pengguna.php');
        }
        if (user()['role'] === 'admin') {
            try {
                db_exec('DELETE FROM users WHERE id_user=?', 'i', [$id]);
                log_aksi('hapus_pengguna', '#' . $id);
                flash('Pengguna dihapus.');
            } catch (mysqli_sql_exception $ex) {
                flash('Pengguna tidak dapat dihapus karena masih memiliki data terkait.', 'err');
            }
        } else {
            flash('Hanya admin yang dapat menghapus.', 'err');
        }
        redirect('admin/pengguna.php');
    }

    if ($aksi === 'ubah_sandi') {
        $sandiBaru = (string)($_POST['password_baru'] ?? '');
        $konfirmasiSandi = (string)($_POST['konfirmasi_password'] ?? '');

        if (strlen($sandiBaru) < 6) {
            flash('Kata sandi baru minimal 6 karakter.', 'err');
            redirect('admin/pengguna.php');
        }
        if ($sandiBaru !== $konfirmasiSandi) {
            flash('Konfirmasi kata sandi tidak cocok.', 'err');
            redirect('admin/pengguna.php');
        }

        $hash = password_hash($sandiBaru, PASSWORD_DEFAULT);
        db_exec('UPDATE users SET password=? WHERE id_user=?', 'si', [$hash, $id]);
        log_aksi('ubah_sandi_pengguna', '#' . $id);
        flash('Kata sandi pengguna berhasil diperbarui.');
        redirect('admin/pengguna.php');
    }

    if ($aksi === 'simpan_detail') {
        $nama = trim((string)($_POST['nama'] ?? ''));
        $nimNip = trim((string)($_POST['nim_nip'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $role = trim((string)($_POST['role'] ?? ''));
        $st = trim((string)($_POST['status'] ?? ''));

        if ($nama === '' || $email === '') {
            flash('Nama dan email wajib diisi.', 'err');
            redirect('admin/pengguna.php');
        }

        if ($id === (int)user()['id_user']) {
            db_exec('UPDATE users SET nama=?, nim_nip=?, email=? WHERE id_user=?', 'sssi', [$nama, $nimNip, $email, $id]);
            log_aksi('ubah_profil_sendiri', '#' . $id);
            flash('Profil akun Anda diperbarui.');
            redirect('admin/pengguna.php');
        }

        $izinRole = in_array($role, $allowedRoles, true) && (user()['role'] === 'admin' || !in_array($role, ['admin', 'petugas'], true));
        $izinStatus = in_array($st, $allowedStatuses, true);

        if ($izinRole && $izinStatus) {
            db_exec(
                'UPDATE users SET nama=?, nim_nip=?, email=?, role=?, status=? WHERE id_user=?',
                'sssssi',
                [$nama, $nimNip, $email, $role, $st, $id]
            );
            log_aksi('ubah_pengguna', "#$id $role/$st");
            flash('Data pengguna diperbarui.');
        } else {
            flash('Perubahan peran atau status tidak diizinkan.', 'err');
        }
        redirect('admin/pengguna.php');
    }

    // Kompatibilitas aksi simpan cepat peran & status dari baris tabel
    if ($id === (int)user()['id_user']) {
        flash('Tidak dapat mengubah akun sendiri.', 'err');
        redirect('admin/pengguna.php');
    }
    $role = trim((string)($_POST['role'] ?? ''));
    $st = trim((string)($_POST['status'] ?? ''));
    if (in_array($role, $allowedRoles, true) && in_array($st, $allowedStatuses, true) && (user()['role'] === 'admin' || !in_array($role, ['admin', 'petugas'], true))) {
        db_exec('UPDATE users SET role=?, status=? WHERE id_user=?', 'ssi', [$role, $st, $id]);
        log_aksi('ubah_pengguna', "#$id $role/$st");
        flash('Pengguna diperbarui.');
    } else {
        flash('Perubahan tidak diizinkan.', 'err');
    }
    redirect('admin/pengguna.php');
}

$judul = 'Pengguna';
$layout = 'admin';
require __DIR__ . '/../includes/header.php';
$rows = db_all('SELECT * FROM users ORDER BY created_at DESC');
$totalUser = count($rows);
$aktifUser = 0;
foreach ($rows as $item) {
    if (($item['status'] ?? '') === 'aktif') {
        $aktifUser++;
    }
}
?>
<style>
.pg-banner{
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
.pg-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.pg-head{
  position:relative;
  z-index:2;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  flex-wrap:wrap;
}
.pg-head h2{margin:0;color:#fff;font-size:clamp(20px,2.5vw,27px);font-weight:800}
.pg-head p{margin:4px 0 0;font-size:13px;color:rgba(255,255,255,.86)}
.pg-stats{display:flex;gap:8px;flex-wrap:wrap}
.pg-chip{
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 12px;
  border-radius:99px;
  font-size:12px;
  font-weight:700;
  background:var(--sf, #fff);
  color:var(--tx, #111827);
  border:1px solid var(--ln, #e5e7eb);
  transition:transform .16s ease;
}
.pg-chip:hover{transform:translateY(-1px)}
.pg-chip b{color:var(--br, #2563eb)}

.pg-table-card{border-radius:18px;overflow:hidden}
.pg-toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px}
.pg-toolbar input,.pg-toolbar select{
  margin:0;
  min-width:170px;
  transition:border-color .16s ease, box-shadow .16s ease, transform .16s ease;
}
.pg-toolbar input:focus,.pg-toolbar select:focus{
  outline:none;
  transform:translateY(-1px);
}
tr.baris-pengguna{
  opacity:0;
  transform:translateX(-10px);
  animation:pgRowIn .44s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--row-delay, 0ms);
  transition:background-color .18s ease, transform .18s ease;
}
tr.baris-pengguna:hover{
  background-color:rgba(59,130,246,.05);
  transform:translateX(3px);
}
@keyframes pgRowIn{
  to{opacity:1;transform:translateX(0)}
}
.pg-sub{font-size:12px;color:var(--mu, #6b7280)}
.pg-pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;text-transform:capitalize;background:rgba(59,130,246,.12);color:#2563eb}
.pg-aksi{display:flex;gap:6px;align-items:center;flex-wrap:nowrap}
.pg-aksi .btn{transition:transform .16s ease}
.pg-aksi .btn:hover{transform:translateY(-1px)}

/* Pop-up Modal Tengah */
.pg-popup-backdrop{
  position:fixed;
  inset:0;
  z-index:9999;
  background:rgba(15,23,42,.58);
  backdrop-filter:blur(4px);
  display:none;
  align-items:center;
  justify-content:center;
  padding:18px;
  overflow-y:auto;
}
.pg-popup-backdrop.is-open{display:flex}
.pg-popup-card{
  position:relative;
  width:100%;
  max-width:480px;
  max-height:calc(100vh - 36px);
  overflow-y:auto;
  border-radius:20px;
  border:1px solid var(--ln, #e5e7eb);
  border-top:4px solid var(--br, #2563eb);
  background:var(--sf, #fff);
  color:var(--tx, #111827);
  padding:20px 22px;
  box-shadow:0 26px 64px rgba(2,6,23,.35);
  animation:pgPopIn .2s cubic-bezier(.16,1,.3,1);
}
@keyframes pgPopIn{
  from{opacity:0;transform:translateY(12px) scale(.97)}
  to{opacity:1;transform:translateY(0) scale(1)}
}
.pg-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:12px}
.pg-modal-head h3{margin:0;font-size:17px}
.pg-modal-head p{margin:3px 0 0;font-size:12.5px;color:var(--mu, #6b7280)}
.pg-close-btn{border:1px solid var(--ln, #e5e7eb);background:var(--bg, #f9fafb);color:var(--tx, #111827);border-radius:999px;width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;cursor:pointer;line-height:1;flex-shrink:0;transition:transform .16s ease,color .16s ease,border-color .16s ease}
.pg-close-btn:hover{border-color:var(--br, #2563eb);color:var(--br, #2563eb);transform:rotate(90deg)}
.pg-tabs{display:flex;gap:6px;margin-bottom:14px;padding:4px;border-radius:12px;background:var(--bg, #f3f4f6);border:1px solid var(--ln, #e5e7eb)}
.pg-tab-btn{flex:1;border:0;background:transparent;color:var(--mu, #6b7280);padding:7px 10px;border-radius:9px;font-size:12.5px;font-weight:700;cursor:pointer;transition:background-color .16s ease,color .16s ease}
.pg-tab-btn.is-active{background:var(--sf, #fff);color:var(--br, #2563eb);box-shadow:0 2px 8px rgba(0,0,0,.06)}
.pg-pane{display:none}
.pg-pane.is-active{display:block}
.pg-popup-card input,.pg-popup-card select{
  border-radius:10px;
  transition:border-color .16s ease, box-shadow .16s ease, transform .16s ease;
}
.pg-popup-card input:focus,.pg-popup-card select:focus{
  outline:none;
  border-color:var(--br, #2563eb);
  box-shadow:0 0 0 3px color-mix(in srgb, var(--br, #2563eb) 16%, transparent);
  transform:translateY(-1px);
}
.pg-modal-footer{display:flex;justify-content:flex-end;gap:8px;margin-top:14px}
.pg-modal-footer .btn{transition:transform .16s ease}
.pg-modal-footer .btn:hover{transform:translateY(-1px)}
.pg-empty{text-align:center;padding:24px 12px;color:var(--mu, #6b7280)}

@media (prefers-reduced-motion: reduce){
  .pg-canvas, tr.baris-pengguna, .pg-popup-card, .pg-close-btn{
    animation:none !important;
    transition:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="pg-banner" id="pgBanner">
 <canvas class="pg-canvas" id="pgConstellation" aria-hidden="true"></canvas>
 <div class="pg-head">
  <div>
   <h2>Pengguna</h2>
   <p>Kelola akun, peran, status aktif, dan kata sandi pengguna sistem.</p>
  </div>
  <div class="pg-stats">
   <span class="pg-chip">Total: <b><?= $totalUser ?></b></span>
   <span class="pg-chip">Aktif: <b><?= $aktifUser ?></b></span>
  </div>
 </div>
</div>

<div class="card tw pg-table-card">
 <div class="pg-toolbar">
  <div style="display:flex;gap:8px;flex-wrap:wrap">
   <input type="search" id="cariPengguna" placeholder="Cari nama, NIM/NIP, atau email...">
   <select id="filterPeran">
    <option value="">Semua Peran</option>
    <?php foreach ($allowedRoles as $roleOpt): ?>
     <option value="<?= e($roleOpt) ?>"><?= e($roleOpt) ?></option>
    <?php endforeach; ?>
   </select>
  </div>
  <span class="pg-sub" id="infoPengguna"><?= $totalUser ?> pengguna</span>
 </div>

 <table id="tabelPengguna">
  <thead>
   <tr>
    <th>Nama</th>
    <th>NIM/NIP</th>
    <th>Email</th>
    <th>Peran</th>
    <th>Status</th>
    <th>Aksi</th>
   </tr>
  </thead>
  <tbody>
   <?php if (empty($rows)): ?>
    <tr><td colspan="6" class="pg-empty">Belum ada data pengguna.</td></tr>
   <?php else: ?>
    <?php foreach ($rows as $idx => $r):
      $searchBlob = strtolower(($r['nama'] ?? '') . ' ' . ($r['nim_nip'] ?? '') . ' ' . ($r['email'] ?? '') . ' ' . ($r['role'] ?? ''));
    ?>
    <tr class="baris-pengguna" style="--row-delay:<?= min($idx, 12) * 45 ?>ms" data-search="<?= e($searchBlob) ?>" data-role="<?= e(strtolower($r['role'] ?? '')) ?>">
     <td><strong><?= e($r['nama']) ?></strong></td>
     <td><?= e($r['nim_nip']) ?></td>
     <td><?= e($r['email']) ?></td>
     <td><span class="pg-pill"><?= e($r['role']) ?></span></td>
     <td><?= badge($r['status']) ?></td>
     <td>
      <div class="pg-aksi">
       <button
        type="button"
        class="btn gh sm btn-kelola-pengguna"
        data-tab="sandi"
        data-id="<?= (int)$r['id_user'] ?>"
        data-nama="<?= e($r['nama']) ?>"
        data-nim="<?= e($r['nim_nip']) ?>"
        data-email="<?= e($r['email']) ?>"
        data-role="<?= e($r['role']) ?>"
        data-status="<?= e($r['status']) ?>"
       >Ubah Sandi &amp; Lainnya</button>
       <form method="post" class="inl">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$r['id_user'] ?>">
        <button class="btn sm er" name="hapus" value="1" data-confirm="Hapus pengguna ini beserta riwayatnya?">Hapus</button>
       </form>
      </div>
     </td>
    </tr>
    <?php endforeach; ?>
   <?php endif; ?>
  </tbody>
 </table>
</div>

<!-- Pop-up Modal Tengah: Ubah Kata Sandi & Lainnya -->
<div class="pg-popup-backdrop" id="pgPopupModal" role="dialog" aria-modal="true" aria-labelledby="pgModalTitle">
 <div class="pg-popup-card">
  <div class="pg-modal-head">
   <div>
    <h3 id="pgModalTitle">Kelola Pengguna</h3>
    <p id="pgModalSub">Pilih pengaturan pengguna yang ingin diperbarui.</p>
   </div>
   <button type="button" class="pg-close-btn" id="btnTutupPopupPg" title="Tutup" aria-label="Tutup">&times;</button>
  </div>

  <div class="pg-tabs" role="tablist">
   <button type="button" class="pg-tab-btn is-active" data-target="paneSandi">Ubah Kata Sandi</button>
   <button type="button" class="pg-tab-btn" data-target="paneDetail">Profil, Peran &amp; Status</button>
  </div>

  <!-- Tab 1: Ubah Kata Sandi -->
  <div class="pg-pane is-active" id="paneSandi">
   <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="pgSandiId">
    <input type="hidden" name="aksi" value="ubah_sandi">

    <label>Kata sandi baru</label>
    <input type="password" name="password_baru" id="pgPasswordBaru" minlength="6" placeholder="Minimal 6 karakter" required>

    <label>Konfirmasi kata sandi baru</label>
    <input type="password" name="konfirmasi_password" id="pgKonfirmasiPassword" minlength="6" placeholder="Ulangi kata sandi baru" required>

    <div class="pg-modal-footer">
     <button type="button" class="btn gh btn-batal-pg">Batal</button>
     <button type="submit" class="btn">Simpan Kata Sandi</button>
    </div>
   </form>
  </div>

  <!-- Tab 2: Profil, Peran & Status -->
  <div class="pg-pane" id="paneDetail">
   <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" id="pgDetailId">
    <input type="hidden" name="aksi" value="simpan_detail">

    <label>Nama lengkap</label>
    <input type="text" name="nama" id="pgNama" required>

    <label>NIM / NIP</label>
    <input type="text" name="nim_nip" id="pgNimNip">

    <label>Email</label>
    <input type="email" name="email" id="pgEmail" required>

    <div class="row">
     <div>
      <label>Peran</label>
      <select name="role" id="pgRole">
       <?php foreach ($allowedRoles as $roleOpt): ?>
        <option value="<?= e($roleOpt) ?>"><?= e($roleOpt) ?></option>
       <?php endforeach; ?>
      </select>
     </div>
     <div>
      <label>Status</label>
      <select name="status" id="pgStatus">
       <?php foreach ($allowedStatuses as $stOpt): ?>
        <option value="<?= e($stOpt) ?>"><?= e($stOpt) ?></option>
       <?php endforeach; ?>
      </select>
     </div>
    </div>

    <div class="pg-modal-footer">
     <button type="button" class="btn gh btn-batal-pg">Batal</button>
     <button type="submit" class="btn">Simpan Perubahan</button>
    </div>
   </form>
  </div>
 </div>
</div>

<script>
(function() {
  // 0. Animasi Titik & Garis Penghubung pada Banner Pengguna
  const canvas = document.getElementById('pgConstellation');
  const box = document.getElementById('pgBanner');
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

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
  }

  // 1. Pop-up Modal Kelola Pengguna
  const popup = document.getElementById('pgPopupModal');
  const closeBtn = document.getElementById('btnTutupPopupPg');
  const cancelBtns = Array.from(document.querySelectorAll('.btn-batal-pg'));
  const openBtns = Array.from(document.querySelectorAll('.btn-kelola-pengguna'));
  const tabBtns = Array.from(document.querySelectorAll('.pg-tab-btn'));
  const panes = Array.from(document.querySelectorAll('.pg-pane'));

  const modalTitle = document.getElementById('pgModalTitle');
  const modalSub = document.getElementById('pgModalSub');
  const sandiId = document.getElementById('pgSandiId');
  const detailId = document.getElementById('pgDetailId');
  const passInput = document.getElementById('pgPasswordBaru');
  const confInput = document.getElementById('pgKonfirmasiPassword');
  const namaInput = document.getElementById('pgNama');
  const nimInput = document.getElementById('pgNimNip');
  const emailInput = document.getElementById('pgEmail');
  const roleSelect = document.getElementById('pgRole');
  const statusSelect = document.getElementById('pgStatus');

  function aktifkanTab(targetId) {
    tabBtns.forEach((btn) => btn.classList.toggle('is-active', btn.dataset.target === targetId));
    panes.forEach((pane) => pane.classList.toggle('is-active', pane.id === targetId));
    if (targetId === 'paneSandi' && passInput) {
      setTimeout(() => passInput.focus({ preventScroll: true }), 30);
    } else if (targetId === 'paneDetail' && namaInput) {
      setTimeout(() => namaInput.focus({ preventScroll: true }), 30);
    }
  }

  function bukaPopup(data, tabAwal) {
    if (!popup) return;
    if (sandiId) sandiId.value = data.id || '';
    if (detailId) detailId.value = data.id || '';
    if (passInput) passInput.value = '';
    if (confInput) confInput.value = '';
    if (namaInput) namaInput.value = data.nama || '';
    if (nimInput) nimInput.value = data.nim || '';
    if (emailInput) emailInput.value = data.email || '';
    if (roleSelect && data.role) roleSelect.value = data.role;
    if (statusSelect && data.status) statusSelect.value = data.status;

    if (modalTitle) modalTitle.textContent = data.nama ? 'Kelola: ' + data.nama : 'Kelola Pengguna';
    if (modalSub) modalSub.textContent = (data.email || '') + (data.role ? ' · ' + data.role : '');

    popup.classList.add('is-open');
    popup.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    aktifkanTab(tabAwal === 'detail' ? 'paneDetail' : 'paneSandi');
  }

  function tutupPopup() {
    if (!popup) return;
    popup.classList.remove('is-open');
    popup.style.display = 'none';
    document.body.style.overflow = '';
  }

  openBtns.forEach((btn) => {
    btn.addEventListener('click', function() {
      bukaPopup({
        id: this.dataset.id,
        nama: this.dataset.nama,
        nim: this.dataset.nim,
        email: this.dataset.email,
        role: this.dataset.role,
        status: this.dataset.status
      }, this.dataset.tab);
    });
  });

  tabBtns.forEach((btn) => {
    btn.addEventListener('click', function() {
      aktifkanTab(this.dataset.target);
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', tutupPopup);
  cancelBtns.forEach((btn) => btn.addEventListener('click', tutupPopup));
  if (popup) {
    popup.addEventListener('click', function(e) {
      if (e.target === popup) tutupPopup();
    });
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && popup && popup.style.display === 'flex') {
      tutupPopup();
    }
  });

  // 2. Pencarian & Filter Peran Tabel
  const cariInput = document.getElementById('cariPengguna');
  const peranSelect = document.getElementById('filterPeran');
  const barisList = Array.from(document.querySelectorAll('#tabelPengguna tbody tr.baris-pengguna'));
  const infoEl = document.getElementById('infoPengguna');

  function saring() {
    const q = (cariInput ? cariInput.value : '').trim().toLowerCase();
    const r = peranSelect ? peranSelect.value : '';
    let tampil = 0;
    barisList.forEach((tr) => {
      const cocokQ = !q || (tr.dataset.search || '').includes(q);
      const cocokR = !r || (tr.dataset.role || '') === r;
      const show = cocokQ && cocokR;
      tr.style.display = show ? '' : 'none';
      if (show) tampil++;
    });
    if (infoEl) infoEl.textContent = tampil + ' dari ' + barisList.length + ' pengguna';
  }

  if (cariInput) cariInput.addEventListener('input', saring);
  if (peranSelect) peranSelect.addEventListener('change', saring);
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>