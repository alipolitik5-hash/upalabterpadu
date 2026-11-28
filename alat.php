<?php
$judul = 'Katalog Alat';
require __DIR__ . '/includes/header.php';

$q     = trim((string)($_GET['q'] ?? ''));
$jenis = (string)($_GET['jenis'] ?? '');

$sql = 'SELECT a.*, l.nama_lab FROM alat a LEFT JOIN laboratorium l USING(id_lab) WHERE a.nama_alat LIKE ?';
$par = ['%' . $q . '%'];
$ty  = 's';

if (in_array($jenis, ['umum', 'analisis'], true)) {
    $sql   .= ' AND a.jenis=?';
    $par[]  = $jenis;
    $ty    .= 's';
}

$rows = db_all($sql . ' ORDER BY a.nama_alat', $ty, $par);

$totalHasil    = count($rows);
$totalUmum     = 0;
$totalAnalisis = 0;
foreach ($rows as $r) {
    if (($r['jenis'] ?? '') === 'analisis') {
        $totalAnalisis++;
    } else {
        $totalUmum++;
    }
}
?>

<style>
  .katalog-wrap {
    --k-primary: #2563eb;
    --k-primary-soft: #eff6ff;
    --k-border: #e2e8f0;
    --k-muted: #64748b;
  }

  .katalog-hero {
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

  .katalog-canvas {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    pointer-events: none;
  }

  .katalog-head {
    position: relative;
    z-index: 2;
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 14px;
  }

  .katalog-head h2 {
    margin: 0;
    color: #fff;
    font-size: clamp(20px, 2.6vw, 28px);
    font-weight: 800;
  }

  .katalog-head p {
    margin: 4px 0 0;
    color: rgba(255, 255, 255, .88);
    font-size: 13.5px;
  }

  .katalog-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  .k-stat-chip {
    background: rgba(255, 255, 255, .95);
    border: 1px solid rgba(255, 255, 255, .4);
    border-radius: 999px;
    padding: 6px 12px;
    font-size: 12.5px;
    color: #475569;
    box-shadow: 0 6px 16px rgba(2, 6, 23, .14);
    transition: transform .18s ease;
  }

  .k-stat-chip:hover {
    transform: translateY(-2px);
  }

  .k-stat-chip b {
    color: #0f172a;
  }

  .katalog-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    background: #fff;
    border: 1px solid var(--k-border);
    border-radius: 16px;
    padding: 12px;
    margin-bottom: 20px;
    transition: box-shadow .2s ease;
  }

  .katalog-bar:focus-within {
    box-shadow: 0 10px 24px rgba(15, 23, 42, .06);
  }

  .katalog-bar input,
  .katalog-bar select {
    flex: 1 1 190px;
    padding: 9px 13px;
    border-radius: 11px;
    border: 1px solid var(--k-border);
    font: inherit;
    font-size: 14px;
    background: #f8fafc;
    outline: none;
    transition: border-color .15s ease, background .15s ease, transform .15s ease;
  }

  .katalog-bar input:focus,
  .katalog-bar select:focus {
    border-color: var(--k-primary);
    background: #fff;
    transform: translateY(-1px);
  }

  .katalog-bar .btn {
    transition: transform .18s ease, box-shadow .18s ease;
  }

  .katalog-bar .btn:hover {
    transform: translateY(-2px);
  }

  .alat-card {
    display: flex;
    flex-direction: column;
    border-radius: 18px;
    border: 1px solid var(--k-border);
    background: #fff;
    overflow: hidden;
    opacity: 0;
    transform: translateY(16px);
    animation: alatCardIn .48s cubic-bezier(.22, 1, .36, 1) forwards;
    animation-delay: var(--card-delay, 0ms);
    transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
  }

  @keyframes alatCardIn {
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .alat-card:hover {
    transform: translateY(-5px);
    border-color: #93c5fd;
    box-shadow: 0 14px 30px rgba(15, 23, 42, .09);
  }

  .alat-media {
    position: relative;
    height: 190px;
    padding: 12px;
    background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
    border-bottom: 1px solid #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
  }

  .alat-card .card-img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    display: block;
    transition: transform .28s ease;
  }

  .alat-card:hover .card-img {
    transform: scale(1.04);
  }

  .alat-card .card-img-empty {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 42px;
    transition: transform .25s ease;
  }

  .alat-card:hover .card-img-empty {
    transform: scale(1.1) rotate(-3deg);
  }

  .alat-body {
    padding: 16px 18px 18px;
    display: flex;
    flex-direction: column;
    flex: 1;
  }

  .alat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }

  .lab-badge {
    font-size: 11.5px;
    font-weight: 600;
    color: var(--k-muted);
    background: #f1f5f9;
    padding: 4px 9px;
    border-radius: 8px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 165px;
  }

  .alat-body h3 {
    margin: 10px 0 6px;
    font-size: 16.5px;
    line-height: 1.35;
  }

  .alat-desc {
    margin: 0;
    font-size: 13.5px;
    line-height: 1.55;
    color: var(--k-muted);
    display: -webkit-box;
    -webkit-line-clamp: 2;
    line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  .stok-box {
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
  }

  .stok-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 12.5px;
    margin-bottom: 7px;
  }

  .stok-track {
    height: 6px;
    border-radius: 999px;
    background: #e2e8f0;
    overflow: hidden;
  }

  .stok-fill {
    width: var(--stok-w, 100%);
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #2563eb, #0ea5e9);
    animation: stokGrow .85s cubic-bezier(.22, 1, .36, 1) both;
    animation-delay: var(--card-delay, 0ms);
  }

  @keyframes stokGrow {
    from { width: 0; }
    to { width: var(--stok-w, 100%); }
  }

  .stok-fill.habis {
    background: #ef4444;
  }

  .alat-actions {
    margin-top: auto;
    padding-top: 14px;
    display: flex;
    gap: 8px;
    align-items: center;
  }

  .alat-actions .btn {
    flex: 1;
    text-align: center;
    transition: transform .16s ease, box-shadow .16s ease;
  }

  .alat-actions .btn:not(:disabled):hover {
    transform: translateY(-2px);
  }

  .alat-empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 36px 20px;
    background: #fff;
    border: 1px dashed #cbd5e1;
    border-radius: 18px;
    color: var(--k-muted);
    animation: alatCardIn .35s ease forwards;
  }

  .detail-modal {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, .55);
    backdrop-filter: blur(3px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    z-index: 999;
    opacity: 0;
    visibility: hidden;
    transition: opacity .22s ease, visibility .22s ease;
  }

  .detail-modal.open {
    opacity: 1;
    visibility: visible;
  }

  .detail-box {
    width: 100%;
    max-width: 480px;
    background: #fff;
    border-radius: 20px;
    padding: 22px;
    box-shadow: 0 24px 60px rgba(15, 23, 42, .24);
    transform: translateY(14px) scale(.97);
    transition: transform .24s cubic-bezier(.22, 1, .36, 1);
  }

  .detail-modal.open .detail-box {
    transform: translateY(0) scale(1);
  }

  @media (prefers-reduced-motion: reduce) {
    .katalog-canvas, .alat-card, .stok-fill, .detail-modal, .detail-box {
      animation: none !important;
      transition: none !important;
      opacity: 1 !important;
      transform: none !important;
    }
  }
</style>

<div class="katalog-wrap">
  <section>
    <div class="katalog-hero" id="katalogHero">
      <canvas class="katalog-canvas" id="katalogConstellation" aria-hidden="true"></canvas>
      <div class="katalog-head">
        <div>
          <h2>Katalog Alat Laboratorium</h2>
          <p>Alat umum dapat dipinjam langsung; alat analisis diajukan melalui layanan uji sampel.</p>
        </div>

        <div class="katalog-stats">
          <span class="k-stat-chip">Hasil: <b id="statHasil"><?= $totalHasil ?></b></span>
          <span class="k-stat-chip">Alat Umum: <b id="statUmum"><?= $totalUmum ?></b></span>
          <span class="k-stat-chip">Alat Analisis: <b id="statAnalisis"><?= $totalAnalisis ?></b></span>
        </div>
      </div>
    </div>

    <form class="bar katalog-bar" method="get" id="formFilterAlat">
      <input
        type="search"
        id="inputCariAlat"
        name="q"
        placeholder="Ketik nama alat, lab, atau keterangan..."
        value="<?= e($q) ?>"
        aria-label="Cari nama alat"
        autocomplete="off"
      >
      <select name="jenis" id="selectJenis" aria-label="Filter jenis alat">
        <option value="">Semua jenis</option>
        <option value="umum" <?= $jenis === 'umum' ? 'selected' : '' ?>>Alat umum</option>
        <option value="analisis" <?= $jenis === 'analisis' ? 'selected' : '' ?>>Alat analisis</option>
      </select>
      <button class="btn" type="submit">Cari</button>
      <button
        type="button"
        class="btn gh sm"
        id="btnResetLive"
        style="<?= ($q !== '' || $jenis !== '') ? '' : 'display:none' ?>"
      >
        Reset
      </button>
    </form>

    <div class="g3" id="katalogGrid">
      <?php foreach ($rows as $idx => $a): ?>
        <?php
          $namaFile   = basename((string)($a['gambar'] ?? ''));
          $adaGambar  = $namaFile !== '' && is_file(__DIR__ . '/uploads/alat/' . $namaFile);
          $imgUrl     = $adaGambar ? url('uploads/alat/' . rawurlencode($namaFile)) : '';
          $jenisRaw   = (($a['jenis'] ?? '') === 'analisis') ? 'analisis' : 'umum';
          $isAnalisis = ($jenisRaw === 'analisis');
          $totalUnit  = max(1, (int)($a['jumlah'] ?? 0));
          $tersedia   = max(0, (int)($a['jumlah_tersedia'] ?? 0));
          $persenStok = (int)round(min(100, ($tersedia / $totalUnit) * 100));
          $bisaPinjam = $isAnalisis || $tersedia > 0;
          $aksiHref   = url(($isAnalisis ? 'user/analisis.php?alat=' : 'user/pinjam.php?alat=') . (int)$a['id_alat']);
          $aksiLabel  = $isAnalisis ? 'Ajukan Analisis' : ($tersedia > 0 ? 'Pinjam Alat' : 'Stok Habis');
          $teksCari   = strtolower(trim(
              ($a['nama_alat'] ?? '') . ' ' .
              ($a['keterangan'] ?? '') . ' ' .
              ($a['nama_lab'] ?? '') . ' ' .
              $jenisRaw
          ));
          $delayMs    = min($idx, 12) * 55;
        ?>
        <div
          class="card alat-card"
          style="--card-delay:<?= $delayMs ?>ms"
          data-jenis="<?= $jenisRaw ?>"
          data-cari="<?= e($teksCari) ?>"
        >
          <div class="alat-media">
            <?php if ($adaGambar): ?>
              <img
                class="card-img"
                src="<?= $imgUrl ?>"
                alt="<?= e($a['nama_alat']) ?>"
                loading="lazy"
              >
            <?php else: ?>
              <div class="card-img-empty" aria-hidden="true"><?= $isAnalisis ? '🧪' : '🔬' ?></div>
            <?php endif; ?>
          </div>

          <div class="alat-body">
            <div class="alat-top">
              <span class="pill <?= $isAnalisis ? 'p-wa' : 'p-ok' ?>">
                <?= e(ucfirst((string)$a['jenis'])) ?>
              </span>
              <span class="lab-badge" title="<?= e($a['nama_lab'] ?? '-') ?>">
                <?= e($a['nama_lab'] ?? '-') ?>
              </span>
            </div>

            <h3><?= e($a['nama_alat']) ?></h3>
            <p class="alat-desc">
              <?= e($a['keterangan'] ?: 'Belum ada deskripsi rinci untuk alat ini.') ?>
            </p>

            <div class="stok-box">
              <div class="stok-row">
                <span>Tersedia <b><?= $tersedia ?></b> dari <?= (int)$a['jumlah'] ?></span>
                <?= badge($a['kondisi']) ?>
              </div>
              <div class="stok-track" aria-hidden="true">
                <div class="stok-fill <?= $tersedia <= 0 ? 'habis' : '' ?>" style="--stok-w:<?= $persenStok ?>%"></div>
              </div>
            </div>

            <div class="alat-actions">
              <button
                type="button"
                class="btn gh sm btn-detail-alat"
                data-nama="<?= e($a['nama_alat']) ?>"
                data-jenis="<?= e(ucfirst((string)$a['jenis'])) ?>"
                data-lab="<?= e($a['nama_lab'] ?? '-') ?>"
                data-ket="<?= e($a['keterangan'] ?: 'Tidak ada keterangan tambahan.') ?>"
                data-stok="<?= $tersedia ?> / <?= (int)$a['jumlah'] ?> unit"
                data-kondisi="<?= e((string)$a['kondisi']) ?>"
                data-href="<?= $aksiHref ?>"
                data-aksi="<?= e($aksiLabel) ?>"
                data-aktif="<?= $bisaPinjam ? '1' : '0' ?>"
              >
                Detail
              </button>

              <?php if ($bisaPinjam): ?>
                <a class="btn sm" href="<?= $aksiHref ?>"><?= e($aksiLabel) ?></a>
              <?php else: ?>
                <button type="button" class="btn sm" disabled style="opacity:.5;cursor:not-allowed">
                  Stok Habis
                </button>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>

      <div class="alat-empty-state" id="liveEmptyState" style="<?= $rows ? 'display:none' : '' ?>">
        <div style="font-size:32px;margin-bottom:8px">🔎</div>
        <p style="margin:0 0 12px" id="liveEmptyText">
          <?= $rows ? 'Tidak ada alat yang cocok dengan ketikan tersebut.' : 'Alat tidak ditemukan untuk pencarian saat ini.' ?>
        </p>
        <button type="button" class="btn gh sm" id="btnKosongkanCari">Tampilkan Semua Alat</button>
      </div>
    </div>
  </section>
</div>

<div class="detail-modal" id="modalDetailAlat" role="dialog" aria-modal="true" aria-labelledby="mNamaAlat">
  <div class="detail-box">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
      <span class="pill p-ok" id="mJenisAlat">Umum</span>
      <button type="button" class="btn gh sm" id="tutupModalAlat">✕</button>
    </div>

    <h3 id="mNamaAlat" style="margin:12px 0 6px;font-size:20px"></h3>
    <p id="mKetAlat" style="margin:0 0 14px;color:var(--k-muted);line-height:1.6"></p>

    <div style="font-size:13.5px;background:#f8fafc;border:1px solid var(--k-border);border-radius:12px;padding:12px;display:grid;gap:6px">
      <div><b>Laboratorium:</b> <span id="mLabAlat"></span></div>
      <div><b>Ketersediaan:</b> <span id="mStokAlat"></span></div>
      <div><b>Kondisi:</b> <span id="mKondisiAlat"></span></div>
    </div>

    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px">
      <button type="button" class="btn gh sm" id="batalModalAlat">Tutup</button>
      <a class="btn sm" id="mAksiBtn" href="#">Ajukan</a>
    </div>
  </div>
</div>

<script>
(() => {
  // 0. Animasi Titik & Garis Penghubung pada Header Katalog
  const canvas = document.getElementById('katalogConstellation');
  const hero = document.getElementById('katalogHero');
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (canvas && hero && !reduceMotion) {
    const ctx = canvas.getContext('2d');
    let w = 0, h = 0, pts = [];

    function resize() {
      const r = hero.getBoundingClientRect();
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

  // 1. Live Filter & Pencarian
  const inputCari = document.getElementById('inputCariAlat');
  const selectJenis = document.getElementById('selectJenis');
  const btnResetLive = document.getElementById('btnResetLive');
  const btnKosongkanCari = document.getElementById('btnKosongkanCari');
  const cards = Array.from(document.querySelectorAll('#katalogGrid .alat-card'));
  const emptyState = document.getElementById('liveEmptyState');
  const statHasil = document.getElementById('statHasil');
  const statUmum = document.getElementById('statUmum');
  const statAnalisis = document.getElementById('statAnalisis');

  const filterLive = () => {
    const qVal = (inputCari ? inputCari.value : '').trim().toLowerCase();
    const jVal = (selectJenis ? selectJenis.value : '').trim().toLowerCase();

    let countTotal = 0;
    let countUmum = 0;
    let countAnalisis = 0;

    cards.forEach((card) => {
      const jenisCard = (card.dataset.jenis || '').toLowerCase();
      const teksCard = (card.dataset.cari || '').toLowerCase();

      const cocokJenis = !jVal || jenisCard === jVal;
      const cocokTeks = !qVal || teksCard.includes(qVal);
      const tampil = cocokJenis && cocokTeks;

      card.style.display = tampil ? '' : 'none';
      if (tampil) {
        countTotal++;
        if (jenisCard === 'analisis') countAnalisis++;
        else countUmum++;
      }
    });

    if (statHasil) statHasil.textContent = String(countTotal);
    if (statUmum) statUmum.textContent = String(countUmum);
    if (statAnalisis) statAnalisis.textContent = String(countAnalisis);

    if (emptyState) {
      emptyState.style.display = countTotal === 0 ? '' : 'none';
    }

    if (btnResetLive) {
      btnResetLive.style.display = (qVal !== '' || jVal !== '') ? '' : 'none';
    }
  };

  if (inputCari) {
    inputCari.addEventListener('input', filterLive);
  }
  if (selectJenis) {
    selectJenis.addEventListener('change', filterLive);
  }

  const resetFilter = () => {
    if (inputCari) inputCari.value = '';
    if (selectJenis) selectJenis.value = '';
    filterLive();
    if (window.location.search) {
      window.history.replaceState({}, '', window.location.pathname);
    }
  };

  if (btnResetLive) btnResetLive.addEventListener('click', resetFilter);
  if (btnKosongkanCari) btnKosongkanCari.addEventListener('click', resetFilter);

  // 2. Modal Detail Alat
  const modal = document.getElementById('modalDetailAlat');
  const tutup = document.getElementById('tutupModalAlat');
  const batal = document.getElementById('batalModalAlat');
  if (!modal) return;

  const closeModal = () => modal.classList.remove('open');

  document.querySelectorAll('.btn-detail-alat').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('mNamaAlat').textContent = btn.dataset.nama || '';
      document.getElementById('mJenisAlat').textContent = btn.dataset.jenis || '';
      document.getElementById('mLabAlat').textContent = btn.dataset.lab || '-';
      document.getElementById('mKetAlat').textContent = btn.dataset.ket || '';
      document.getElementById('mStokAlat').textContent = btn.dataset.stok || '';
      document.getElementById('mKondisiAlat').textContent = btn.dataset.kondisi || '';

      const aksiBtn = document.getElementById('mAksiBtn');
      aksiBtn.textContent = btn.dataset.aksi || 'Ajukan';
      aksiBtn.href = btn.dataset.href || '#';
      aksiBtn.style.display = btn.dataset.aktif === '1' ? '' : 'none';

      modal.classList.add('open');
    });
  });

  if (tutup) tutup.addEventListener('click', closeModal);
  if (batal) batal.addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
  });
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>