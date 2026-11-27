<?php
$judul = 'Beranda';
require __DIR__ . '/includes/header.php';

$n_lab  = (int) db_val('SELECT COUNT(*) FROM laboratorium');
$n_alat = (int) db_val('SELECT COALESCE(SUM(jumlah),0) FROM alat');
$n_user = (int) db_val("SELECT COUNT(*) FROM users WHERE role NOT IN ('admin','petugas')");
$n_dok  = (int) db_val('SELECT COUNT(*) FROM dokumen');

$jadwal = db_all("
    SELECT j.*, l.nama_lab, u.nama
    FROM jadwal_kelas j
    JOIN laboratorium l USING(id_lab)
    JOIN users u USING(id_user)
    WHERE j.status = 'disetujui' AND j.tanggal >= CURDATE()
    ORDER BY j.tanggal, j.jam_mulai
    LIMIT 5
");

$alat = db_all('SELECT * FROM alat ORDER BY id_alat LIMIT 6');
$dok  = db_all('SELECT * FROM dokumen ORDER BY created_at DESC LIMIT 4');

$currentUser = function_exists('user') ? user() : null;
$ctaHref     = $currentUser ? url('user/dashboard.php') : url('auth/register.php');
$ctaText     = $currentUser ? 'Masuk ke Dashboard →' : 'Ajukan Layanan →';
$heroBgUrl   = url('assets/img/hero-lab.jpg');
?>

<style>
  /* Banner Carousel Interaktif & Bergerak */
  .hero-carousel {
    position: relative;
    overflow: hidden;
    border-radius: 24px;
    box-shadow: 0 20px 48px rgba(15, 23, 42, .16);
    background: #0f294a;
  }
  .hero-constellation {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    pointer-events: none;
  }
  .hero-track {
    position: relative;
    z-index: 2;
    display: flex;
    transition: transform .65s cubic-bezier(.22, 1, .36, 1);
    will-change: transform;
  }
  .hero-slide {
    position: relative;
    min-width: 100%;
    padding: 32px 54px 48px;
    box-sizing: border-box;
    color: #fff;
    overflow: hidden;
    background-image: var(--hero-bg);
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
  }
  .hero-slide::before {
    content: "";
    position: absolute;
    inset: 0;
    z-index: 0;
    pointer-events: none;
  }
  .hero-slide.s1::before {
    background:
      radial-gradient(circle at 86% 20%, rgba(56, 189, 248, .22), transparent 38%),
      linear-gradient(125deg, rgba(10, 29, 54, .78) 0%, rgba(15, 52, 96, .68) 55%, rgba(14, 116, 144, .66) 100%);
  }
  .hero-slide.s2::before {
    background:
      radial-gradient(circle at 84% 22%, rgba(250, 204, 21, .18), transparent 38%),
      linear-gradient(125deg, rgba(9, 27, 52, .80) 0%, rgba(17, 48, 92, .70) 55%, rgba(29, 78, 216, .66) 100%);
  }
  .hero-slide.s3::before {
    background:
      radial-gradient(circle at 86% 20%, rgba(52, 211, 153, .20), transparent 38%),
      linear-gradient(125deg, rgba(7, 34, 42, .80) 0%, rgba(15, 62, 78, .70) 55%, rgba(13, 148, 136, .66) 100%);
  }

  .hero-orb {
    position: absolute;
    border-radius: 999px;
    pointer-events: none;
    filter: blur(2px);
    animation: heroFloat 6s ease-in-out infinite;
    z-index: 1;
  }
  .hero-orb.o1 {
    width: 170px;
    height: 170px;
    right: 6%;
    top: -40px;
    background: rgba(255, 255, 255, .07);
  }
  .hero-orb.o2 {
    width: 110px;
    height: 110px;
    left: 38%;
    bottom: -35px;
    background: rgba(250, 204, 21, .12);
    animation-delay: -2.5s;
  }
  @keyframes heroFloat {
    0%, 100% { transform: translateY(0px) scale(1); }
    50% { transform: translateY(-10px) scale(1.04); }
  }

  .hero-slide-grid {
    position: relative;
    z-index: 2;
    display: grid;
    grid-template-columns: minmax(0, 1.35fr) minmax(270px, .85fr);
    gap: 24px;
    align-items: center;
  }
  .hero-slide.is-active .hero-anim {
    animation: slideFadeUp .55s cubic-bezier(.22, 1, .36, 1) both;
  }
  .hero-slide.is-active .hero-anim.d2 { animation-delay: .08s; }
  .hero-slide.is-active .hero-anim.d3 { animation-delay: .16s; }
  @keyframes slideFadeUp {
    from { opacity: 0; transform: translateY(14px); }
    to { opacity: 1; transform: translateY(0); }
  }

  .lab-kicker {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 14px;
    border-radius: 999px;
    background: #facc15;
    color: #0f172a;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: .04em;
    margin-bottom: 12px;
    animation: pillPulse 2.8s ease-in-out infinite;
  }
  @keyframes pillPulse {
    0%, 100% { box-shadow: 0 0 0 0 rgba(250, 204, 21, .45); }
    50% { box-shadow: 0 0 0 8px rgba(250, 204, 21, 0); }
  }

  .hero-slide h1 {
    margin: 0 0 10px;
    font-size: clamp(25px, 3.5vw, 38px);
    line-height: 1.12;
    font-weight: 800;
    color: #fff;
  }
  .hero-slide p.lead {
    margin: 0 0 18px;
    font-size: 14.5px;
    line-height: 1.6;
    color: rgba(255, 255, 255, .92);
    max-width: 620px;
  }
  .lab-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
  }
  .lab-pill-cta {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 999px;
    background: #fff;
    color: #0f294a;
    font-weight: 800;
    font-size: 13.5px;
    text-decoration: none;
    box-shadow: 0 8px 20px rgba(2, 6, 23, .2);
    transition: transform .18s ease;
  }
  .lab-pill-cta:hover { transform: translateY(-2px); }
  .lab-ghost-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 10px 16px;
    border-radius: 999px;
    background: rgba(255, 255, 255, .14);
    border: 1px solid rgba(255, 255, 255, .28);
    color: #fff;
    font-weight: 700;
    font-size: 13px;
    text-decoration: none;
    transition: background .18s ease;
  }
  .lab-ghost-link:hover { background: rgba(255, 255, 255, .24); }

  .lab-panel {
    background: rgba(255, 255, 255, .97);
    color: #0f172a;
    border-radius: 20px;
    padding: 18px;
    box-shadow: 0 18px 38px rgba(2, 6, 23, .25);
    animation: panelBob 4.8s ease-in-out infinite;
  }
  @keyframes panelBob {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-6px); }
  }
  .lab-panel-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-bottom: 12px;
    margin-bottom: 12px;
    border-bottom: 1px solid #e2e8f0;
  }
  .lab-panel-top strong { font-size: 14px; }
  .lab-panel-badge {
    font-size: 11px;
    font-weight: 800;
    padding: 4px 10px;
    border-radius: 999px;
    background: #dbeafe;
    color: #1d4ed8;
  }
  .lab-stat-2x2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }
  .lab-stat-box {
    padding: 12px;
    border-radius: 14px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    transition: transform .16s ease, border-color .16s ease;
  }
  .lab-stat-box:hover {
    transform: translateY(-2px);
    border-color: #93c5fd;
  }
  .lab-stat-box b {
    display: block;
    font-size: 20px;
    color: #0f294a;
  }
  .lab-stat-box small {
    display: block;
    font-size: 11.5px;
    color: #64748b;
    margin-top: 2px;
  }
  .lab-panel-foot {
    margin-top: 12px;
    padding-top: 10px;
    border-top: 1px dashed #cbd5e1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 12px;
    color: #334155;
    font-weight: 700;
  }

  .hero-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 3;
    width: 38px;
    height: 38px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, .32);
    background: rgba(15, 23, 42, .38);
    backdrop-filter: blur(6px);
    color: #fff;
    font-size: 20px;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background .18s ease, transform .18s ease;
  }
  .hero-arrow:hover {
    background: rgba(15, 23, 42, .65);
    transform: translateY(-50%) scale(1.06);
  }
  .hero-arrow.prev { left: 12px; }
  .hero-arrow.next { right: 12px; }

  .hero-dots {
    position: absolute;
    left: 50%;
    bottom: 14px;
    transform: translateX(-50%);
    z-index: 3;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 11px;
    border-radius: 999px;
    background: rgba(15, 23, 42, .35);
    backdrop-filter: blur(6px);
  }
  .hero-dot {
    width: 8px;
    height: 8px;
    padding: 0;
    border: 0;
    border-radius: 999px;
    background: rgba(255, 255, 255, .48);
    cursor: pointer;
    transition: width .25s ease, background .25s ease;
  }
  .hero-dot.is-active {
    width: 22px;
    background: #facc15;
  }

  /* Strip Marquee Bergerak Halus */
  .lab-ticker {
    margin-top: 12px;
    overflow: hidden;
    border-radius: 999px;
    border: 1px solid rgba(148, 163, 184, .28);
    background: rgba(59, 130, 246, .07);
    padding: 8px 0;
  }
  .lab-ticker-track {
    display: flex;
    width: max-content;
    animation: tickerMove 26s linear infinite;
  }
  .lab-ticker:hover .lab-ticker-track {
    animation-play-state: paused;
  }
  .lab-ticker-item {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 0 22px;
    font-size: 12.5px;
    font-weight: 600;
    white-space: nowrap;
  }
  .lab-ticker-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #2563eb;
  }
  @keyframes tickerMove {
    0% { transform: translateX(0); }
    100% { transform: translateX(-50%); }
  }

  /* Animasi Scroll Reveal & Interaksi Kartu */
  .rv {
    opacity: 0;
    transform: translateY(18px);
    transition: opacity .55s cubic-bezier(.22, 1, .36, 1), transform .55s cubic-bezier(.22, 1, .36, 1);
  }
  .rv.is-visible {
    opacity: 1;
    transform: translateY(0);
  }

  .card.svc,
  .card.tool-card {
    transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
  }
  .card.svc:hover,
  .card.tool-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 14px 30px rgba(15, 23, 42, .09);
  }
  .card.svc:hover .ic {
    transform: scale(1.08) rotate(-3deg);
  }
  .ic {
    font-size: 24px;
    line-height: 1;
    margin-bottom: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: rgba(59, 130, 246, .1);
    transition: transform .22s ease;
  }
  .tool-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid rgba(148, 163, 184, .2);
  }
  .stock-bar {
    height: 6px;
    border-radius: 999px;
    background: rgba(148, 163, 184, .22);
    overflow: hidden;
    margin-top: 8px;
  }
  .stock-bar > span {
    display: block;
    width: 0;
    height: 100%;
    border-radius: 999px;
    background: currentColor;
    transition: width .85s cubic-bezier(.22, 1, .36, 1);
  }
  .rv.is-visible .stock-bar > span {
    width: var(--target-w, 100%);
  }
  .step-num {
    display: inline-block;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: .06em;
    opacity: .65;
    margin-bottom: 6px;
  }
  .empty-box {
    text-align: center;
    padding: 28px 18px;
    opacity: .8;
  }
  .cta {
    border-radius: 20px;
  }

  @media (prefers-reduced-motion: reduce) {
    .hero-constellation, .hero-orb, .lab-kicker, .lab-panel, .lab-ticker-track {
      animation: none !important;
    }
    .rv {
      opacity: 1 !important;
      transform: none !important;
      transition: none !important;
    }
    .stock-bar > span {
      width: var(--target-w, 100%) !important;
      transition: none !important;
    }
  }

  @media (max-width: 860px) {
    .hero-slide {
      padding: 24px 18px 46px;
    }
    .hero-slide-grid {
      grid-template-columns: 1fr;
    }
    .hero-arrow {
      width: 32px;
      height: 32px;
      font-size: 17px;
    }
    .hero-arrow.prev { left: 6px; }
    .hero-arrow.next { right: 6px; }
  }
</style>

<div class="hero-carousel" id="labHeroCarousel" aria-roledescription="carousel">
  <canvas class="hero-constellation" id="labConstellationCanvas" aria-hidden="true"></canvas>

  <div class="hero-track" id="labHeroTrack">

    <!-- Slide 1 -->
    <div class="hero-slide s1 is-active" style="--hero-bg:url('<?= e($heroBgUrl) ?>')">
      <span class="hero-orb o1" aria-hidden="true"></span>
      <span class="hero-orb o2" aria-hidden="true"></span>
      <div class="hero-slide-grid">
        <div>
          <span class="lab-kicker hero-anim">SATU PORTAL UNTUK SEMUA LAYANAN LAB</span>
          <h1 class="hero-anim d2">UPA LABORATORIUM TERPADU</h1>
          <p class="lead hero-anim d3">
            Mudah diakses, praktis digunakan, dan siap mendukung jadwal praktikum, pendaftaran riset,
            peminjaman alat, hingga layanan analisis laboratorium secara terdokumentasi.
          </p>

          <div class="lab-actions hero-anim d3">
            <a class="lab-pill-cta" href="<?= $ctaHref ?>"><?= e($ctaText) ?></a>
            <a class="lab-ghost-link" href="<?= url('jadwal.php') ?>">Lihat Jadwal</a>
            <a class="lab-ghost-link" href="<?= url('alat.php') ?>">Katalog Alat</a>
          </div>
        </div>

        <div class="lab-panel">
          <div class="lab-panel-top">
            <strong>Ringkasan Fasilitas</strong>
            <span class="lab-panel-badge">REAL-TIME</span>
          </div>
          <div class="lab-stat-2x2">
            <div class="lab-stat-box">
              <b><?= number_format($n_lab) ?></b>
              <small>Laboratorium</small>
            </div>
            <div class="lab-stat-box">
              <b><?= number_format($n_alat) ?></b>
              <small>Unit Alat</small>
            </div>
            <div class="lab-stat-box">
              <b><?= number_format($n_user) ?></b>
              <small>Pengguna Aktif</small>
            </div>
            <div class="lab-stat-box">
              <b><?= number_format($n_dok) ?></b>
              <small>Dokumen &amp; SOP</small>
            </div>
          </div>
          <div class="lab-panel-foot">
            <span>Akses Cepat Layanan</span>
            <a href="<?= url('alat.php') ?>" style="color:#1d4ed8;text-decoration:none">Cek Stok →</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Slide 2 -->
    <div class="hero-slide s2" style="--hero-bg:url('<?= e($heroBgUrl) ?>')">
      <span class="hero-orb o1" aria-hidden="true"></span>
      <span class="hero-orb o2" aria-hidden="true"></span>
      <div class="hero-slide-grid">
        <div>
          <span class="lab-kicker hero-anim">JADWAL &amp; PEMINJAMAN ALAT</span>
          <h1 class="hero-anim d2">CEK SLOT &amp; PINJAM LEBIH CEPAT</h1>
          <p class="lead hero-anim d3">
            Pantau jadwal pemakaian ruang laboratorium yang sudah disetujui dan ajukan peminjaman alat
            praktikum atau riset dengan status yang terpantau.
          </p>
          <div class="lab-actions hero-anim d3">
            <a class="lab-pill-cta" href="<?= url('user/pinjam.php') ?>">Ajukan Peminjaman →</a>
            <a class="lab-ghost-link" href="<?= url('user/jadwal_ajukan.php') ?>">Ajukan Jadwal Kelas</a>
            <a class="lab-ghost-link" href="<?= url('jadwal.php') ?>">Jadwal Terdekat</a>
          </div>
        </div>
        <div class="lab-panel">
          <div class="lab-panel-top">
            <strong>Status Singkat</strong>
            <span class="lab-panel-badge">TERJADWAL</span>
          </div>
          <div class="lab-stat-2x2">
            <div class="lab-stat-box">
              <b><?= count($jadwal) ?></b>
              <small>Jadwal Terdekat</small>
            </div>
            <div class="lab-stat-box">
              <b><?= number_format($n_alat) ?></b>
              <small>Total Unit Alat</small>
            </div>
            <div class="lab-stat-box">
              <b><?= number_format($n_lab) ?></b>
              <small>Ruang Lab</small>
            </div>
            <div class="lab-stat-box">
              <b>Online</b>
              <small>Alur Verifikasi</small>
            </div>
          </div>
          <div class="lab-panel-foot">
            <span>Hindari Bentrok Ruang</span>
            <a href="<?= url('jadwal.php') ?>" style="color:#1d4ed8;text-decoration:none">Buka Jadwal →</a>
          </div>
        </div>
      </div>
    </div>

    <!-- Slide 3 -->
    <div class="hero-slide s3" style="--hero-bg:url('<?= e($heroBgUrl) ?>')">
      <span class="hero-orb o1" aria-hidden="true"></span>
      <span class="hero-orb o2" aria-hidden="true"></span>
      <div class="hero-slide-grid">
        <div>
          <span class="lab-kicker hero-anim">LAYANAN ANALISIS &amp; DOKUMEN</span>
          <h1 class="hero-anim d2">UJI SAMPEL &amp; PANDUAN RESMI</h1>
          <p class="lead hero-anim d3">
            Ajukan layanan pengujian sampel pada instrumen laboratorium serta unduh SOP dan formulir
            panduan resmi langsung dari satu tempat.
          </p>
          <div class="lab-actions hero-anim d3">
            <a class="lab-pill-cta" href="<?= url('user/analisis.php') ?>">Ajukan Analisis →</a>
            <a class="lab-ghost-link" href="<?= url('dokumen.php') ?>">Lihat Dokumen &amp; SOP</a>
          </div>
        </div>
        <div class="lab-panel">
          <div class="lab-panel-top">
            <strong>Pusat Informasi</strong>
            <span class="lab-panel-badge">TERDOKUMENTASI</span>
          </div>
          <div class="lab-stat-2x2">
            <div class="lab-stat-box">
              <b><?= number_format($n_dok) ?></b>
              <small>Dokumen &amp; SOP</small>
            </div>
            <div class="lab-stat-box">
              <b><?= number_format($n_user) ?></b>
              <small>Pengguna Aktif</small>
            </div>
            <div class="lab-stat-box">
              <b>4 Langkah</b>
              <small>Alur Pengajuan</small>
            </div>
            <div class="lab-stat-box">
              <b>24/7</b>
              <small>Akses Portal</small>
            </div>
          </div>
          <div class="lab-panel-foot">
            <span>Unduh Panduan</span>
            <a href="<?= url('dokumen.php') ?>" style="color:#0f766e;text-decoration:none">Semua Dokumen →</a>
          </div>
        </div>
      </div>
    </div>

  </div>

  <button type="button" class="hero-arrow prev" id="btnHeroPrev" aria-label="Slide sebelumnya">‹</button>
  <button type="button" class="hero-arrow next" id="btnHeroNext" aria-label="Slide berikutnya">›</button>

  <div class="hero-dots" id="labHeroDots" role="tablist" aria-label="Pilih slide banner">
    <button type="button" class="hero-dot is-active" data-slide="0" aria-label="Slide 1"></button>
    <button type="button" class="hero-dot" data-slide="1" aria-label="Slide 2"></button>
    <button type="button" class="hero-dot" data-slide="2" aria-label="Slide 3"></button>
  </div>
</div>

<div class="lab-ticker" aria-label="Informasi layanan laboratorium">
  <div class="lab-ticker-track">
    <span class="lab-ticker-item"><span class="lab-ticker-dot"></span>Penjadwalan Kelas &amp; Praktikum Terintegrasi</span>
    <span class="lab-ticker-item"><span class="lab-ticker-dot"></span>Peminjaman &amp; Pengembalian Alat Real-Time</span>
    <span class="lab-ticker-item"><span class="lab-ticker-dot"></span>Layanan Analisis Sampel &amp; Instrumen Lab</span>
    <span class="lab-ticker-item"><span class="lab-ticker-dot"></span>Akses SOP &amp; Dokumen Resmi Kapan Saja</span>
    <span class="lab-ticker-item"><span class="lab-ticker-dot"></span>Penjadwalan Kelas &amp; Praktikum Terintegrasi</span>
    <span class="lab-ticker-item"><span class="lab-ticker-dot"></span>Peminjaman &amp; Pengembalian Alat Real-Time</span>
    <span class="lab-ticker-item"><span class="lab-ticker-dot"></span>Layanan Analisis Sampel &amp; Instrumen Lab</span>
    <span class="lab-ticker-item"><span class="lab-ticker-dot"></span>Akses SOP &amp; Dokumen Resmi Kapan Saja</span>
  </div>
</div>

<section class="rv">
  <div class="st">
    <div>
      <h2>Empat Layanan Utama</h2>
      <p>Seluruh kebutuhan laboratorium terkelola dalam satu alur terintegrasi.</p>
    </div>
  </div>

  <div class="g4">
    <a class="card svc rv" href="<?= url('user/jadwal_ajukan.php') ?>">
      <div class="ic">📅</div>
      <h3>Penjadwalan Kelas</h3>
      <p>Cek slot kosong dan ajukan pemakaian ruang praktikum tanpa bentrok jadwal.</p>
    </a>
    <a class="card svc rv" href="<?= url('auth/register.php') ?>">
      <div class="ic">📝</div>
      <h3>Pendaftaran Layanan</h3>
      <p>Registrasi akun dan pengajuan akses kegiatan akademik maupun penelitian.</p>
    </a>
    <a class="card svc rv" href="<?= url('user/pinjam.php') ?>">
      <div class="ic">🔁</div>
      <h3>Peminjaman &amp; Pengembalian</h3>
      <p>Ajukan peminjaman alat, pantau status persetujuan, dan lihat riwayatnya.</p>
    </a>
    <a class="card svc rv" href="<?= url('user/analisis.php') ?>">
      <div class="ic">🧪</div>
      <h3>Alat Analisis</h3>
      <p>Pengajuan uji sampel pada GC-MS, FTIR, dan instrumen analisis lainnya.</p>
    </a>
  </div>
</section>

<section class="rv">
  <div class="st">
    <div>
      <h2>Jadwal Pemakaian Terdekat</h2>
      <p>Jadwal praktikum dan kegiatan yang telah disetujui secara real-time.</p>
    </div>
    <a class="btn gh sm" href="<?= url('jadwal.php') ?>">Lihat semua</a>
  </div>

  <div class="card tw">
    <table>
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Waktu</th>
          <th>Laboratorium</th>
          <th>Kegiatan</th>
          <th>Penanggung Jawab</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($jadwal as $j): ?>
          <tr>
            <td><strong><?= e(tgl($j['tanggal'])) ?></strong></td>
            <td><span class="pill"><?= e(jam($j['jam_mulai'])) ?> – <?= e(jam($j['jam_selesai'])) ?></span></td>
            <td><?= e($j['nama_lab']) ?></td>
            <td><?= e($j['mata_kuliah']) ?></td>
            <td><?= e($j['nama']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$jadwal): ?>
          <tr>
            <td colspan="5" class="empty-box">Belum ada jadwal pemakaian terdekat yang disetujui.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="rv">
  <div class="st">
    <div>
      <h2>Katalog Alat</h2>
      <p>Pantau ketersediaan unit sebelum mengajukan peminjaman.</p>
    </div>
    <a class="btn gh sm" href="<?= url('alat.php') ?>">Katalog lengkap</a>
  </div>

  <div class="g3">
    <?php foreach ($alat as $a): ?>
      <?php
        $total    = max(1, (int) $a['jumlah']);
        $tersedia = max(0, (int) $a['jumlah_tersedia']);
        $persen   = (int) round(min(100, ($tersedia / $total) * 100));
        $ready    = $tersedia > 0;
      ?>
      <div class="card tool-card rv">
        <h3><?= e($a['nama_alat']) ?></h3>
        <p><?= e($a['keterangan'] ?: 'Instrumen/peralatan laboratorium siap dicek detail spesifikasinya.') ?></p>

        <div class="stock-bar" aria-hidden="true">
          <span style="--target-w:<?= $persen ?>%"></span>
        </div>

        <div class="tool-meta">
          <?= $ready ? badge('disetujui') : badge('ditolak') ?>
          <small>Tersedia <strong><?= $tersedia ?></strong> / <?= (int) $a['jumlah'] ?> unit (<?= $persen ?>%)</small>
        </div>
      </div>
    <?php endforeach; ?>

    <?php if (!$alat): ?>
      <div class="card empty-box" style="grid-column:1/-1">
        Belum ada data alat yang terdaftar di katalog.
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="rv">
  <div class="st">
    <div>
      <h2>Alur Layanan</h2>
      <p>Empat langkah sederhana dari pengajuan hingga pencatatan riwayat.</p>
    </div>
  </div>

  <div class="steps">
    <div class="card rv">
      <span class="step-num">LANGKAH 01</span>
      <h3>Daftar &amp; Masuk</h3>
      <p>Gunakan akun dosen, mahasiswa, asisten lab, atau peneliti.</p>
    </div>
    <div class="card rv">
      <span class="step-num">LANGKAH 02</span>
      <h3>Pilih Layanan</h3>
      <p>Tentukan jadwal kelas, peminjaman alat, atau layanan analisis.</p>
    </div>
    <div class="card rv">
      <span class="step-num">LANGKAH 03</span>
      <h3>Verifikasi Pengelola</h3>
      <p>Tim pengelola meninjau ketersediaan dan kelayakan permohonan.</p>
    </div>
    <div class="card rv">
      <span class="step-num">LANGKAH 04</span>
      <h3>Ambil &amp; Kembalikan</h3>
      <p>Proses penggunaan dan pengembalian tercatat otomatis di riwayat.</p>
    </div>
  </div>
</section>

<section class="rv">
  <div class="st">
    <div>
      <h2>Dokumen &amp; Panduan</h2>
      <p>SOP, formulir, dan panduan resmi yang dapat langsung diunduh.</p>
    </div>
    <a class="btn gh sm" href="<?= url('dokumen.php') ?>">Semua dokumen</a>
  </div>

  <div class="g4">
    <?php foreach ($dok as $d): ?>
      <a class="card svc rv" href="<?= url($d['file_path']) ?>" target="_blank" rel="noopener noreferrer">
        <span class="pill p-wa"><?= e($d['kategori']) ?></span>
        <h3 style="margin-top:12px"><?= e($d['judul']) ?></h3>
        <small style="opacity:.7;display:block;margin-top:8px">Buka dokumen ↗</small>
      </a>
    <?php endforeach; ?>

    <?php if (!$dok): ?>
      <div class="card empty-box" style="grid-column:1/-1">
        Belum ada dokumen atau panduan yang dipublikasikan.
      </div>
    <?php endif; ?>
  </div>
</section>

<div class="cta rv">
  <div>
    <h2 style="font-size:24px;margin:0">
      <?= $currentUser ? 'Butuh pengajuan layanan baru hari ini?' : 'Siap menggunakan fasilitas laboratorium?' ?>
    </h2>
    <p style="margin:6px 0 0;opacity:.82">
      <?= $currentUser
          ? 'Kelola jadwal, peminjaman alat, dan status permohonan Anda langsung dari dashboard.'
          : 'Buat akun dan ajukan layanan pertama Anda secara online.' ?>
    </p>
  </div>
  <a class="btn ac" href="<?= $ctaHref ?>">
    <?= $currentUser ? 'Buka Dashboard' : 'Daftar Sekarang' ?>
  </a>
</div>

<script>
(function() {
  // 0. Animasi Titik & Garis Penghubung (Constellation) pada Hero
  const canvas = document.getElementById('labConstellationCanvas');
  const heroBox = document.getElementById('labHeroCarousel');
  const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (canvas && heroBox && !reduceMotion) {
    const ctx = canvas.getContext('2d');
    let width = 0;
    let height = 0;
    let nodes = [];
    const pointer = { x: null, y: null };

    function resizeCanvas() {
      const rect = heroBox.getBoundingClientRect();
      const dpr = Math.min(window.devicePixelRatio || 1, 2);
      width = Math.max(1, Math.floor(rect.width));
      height = Math.max(1, Math.floor(rect.height));
      canvas.width = Math.floor(width * dpr);
      canvas.height = Math.floor(height * dpr);
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

      const count = Math.max(20, Math.min(46, Math.floor((width * height) / 14500)));
      nodes = Array.from({ length: count }, (_, idx) => ({
        x: Math.random() * width,
        y: Math.random() * height,
        vx: (Math.random() - 0.5) * 0.55,
        vy: (Math.random() - 0.5) * 0.55,
        r: idx % 7 === 0 ? 3.4 : (Math.random() * 1.6 + 1.4),
        accent: idx % 8 === 0
      }));
    }

    function stepConstellation() {
      ctx.clearRect(0, 0, width, height);
      const maxDist = Math.min(155, Math.max(105, width * 0.14));

      for (let i = 0; i < nodes.length; i++) {
        const a = nodes[i];
        a.x += a.vx;
        a.y += a.vy;

        if (a.x <= 0 || a.x >= width) a.vx *= -1;
        if (a.y <= 0 || a.y >= height) a.vy *= -1;

        for (let j = i + 1; j < nodes.length; j++) {
          const b = nodes[j];
          const dx = a.x - b.x;
          const dy = a.y - b.y;
          const dist = Math.hypot(dx, dy);
          if (dist < maxDist) {
            const alpha = (1 - dist / maxDist) * 0.34;
            ctx.beginPath();
            ctx.strokeStyle = `rgba(224, 242, 254, ${alpha.toFixed(3)})`;
            ctx.lineWidth = 1;
            ctx.moveTo(a.x, a.y);
            ctx.lineTo(b.x, b.y);
            ctx.stroke();
          }
        }

        if (pointer.x !== null && pointer.y !== null) {
          const mdx = a.x - pointer.x;
          const mdy = a.y - pointer.y;
          const mdist = Math.hypot(mdx, mdy);
          if (mdist < maxDist * 1.1) {
            const mAlpha = (1 - mdist / (maxDist * 1.1)) * 0.45;
            ctx.beginPath();
            ctx.strokeStyle = `rgba(250, 204, 21, ${mAlpha.toFixed(3)})`;
            ctx.lineWidth = 1.1;
            ctx.moveTo(a.x, a.y);
            ctx.lineTo(pointer.x, pointer.y);
            ctx.stroke();
          }
        }

        ctx.beginPath();
        ctx.arc(a.x, a.y, a.r, 0, Math.PI * 2);
        ctx.fillStyle = a.accent ? 'rgba(254, 240, 138, 0.9)' : 'rgba(224, 242, 254, 0.78)';
        ctx.fill();
      }

      requestAnimationFrame(stepConstellation);
    }

    heroBox.addEventListener('mousemove', (e) => {
      const r = heroBox.getBoundingClientRect();
      pointer.x = e.clientX - r.left;
      pointer.y = e.clientY - r.top;
    });
    heroBox.addEventListener('mouseleave', () => {
      pointer.x = null;
      pointer.y = null;
    });
    window.addEventListener('resize', resizeCanvas);

    resizeCanvas();
    requestAnimationFrame(stepConstellation);
  }

  // 1. Banner Carousel
  const carousel = document.getElementById('labHeroCarousel');
  const track = document.getElementById('labHeroTrack');
  if (carousel && track) {
    const slides = Array.from(track.querySelectorAll('.hero-slide'));
    const dots = Array.from(document.querySelectorAll('#labHeroDots .hero-dot'));
    const prevBtn = document.getElementById('btnHeroPrev');
    const nextBtn = document.getElementById('btnHeroNext');
    const total = slides.length;
    let index = 0;
    let timer = null;

    function goTo(nextIdx) {
      index = ((nextIdx % total) + total) % total;
      track.style.transform = `translate3d(-${index * 100}%, 0, 0)`;

      slides.forEach((slide, i) => {
        slide.classList.toggle('is-active', i === index);
      });
      dots.forEach((dot, i) => {
        dot.classList.toggle('is-active', i === index);
      });
    }

    function startAuto() {
      stopAuto();
      timer = setInterval(() => goTo(index + 1), 5500);
    }

    function stopAuto() {
      if (timer) {
        clearInterval(timer);
        timer = null;
      }
    }

    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        goTo(index - 1);
        startAuto();
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        goTo(index + 1);
        startAuto();
      });
    }

    dots.forEach((dot, i) => {
      dot.addEventListener('click', () => {
        goTo(i);
        startAuto();
      });
    });

    carousel.addEventListener('mouseenter', stopAuto);
    carousel.addEventListener('mouseleave', startAuto);

    let touchStartX = 0;
    carousel.addEventListener('touchstart', (e) => {
      touchStartX = e.changedTouches[0].clientX;
      stopAuto();
    }, { passive: true });

    carousel.addEventListener('touchend', (e) => {
      const diff = e.changedTouches[0].clientX - touchStartX;
      if (Math.abs(diff) > 45) {
        goTo(diff < 0 ? index + 1 : index - 1);
      }
      startAuto();
    }, { passive: true });

    startAuto();
  }

  // 2. Scroll Reveal untuk elemen beranda
  const revealEls = Array.from(document.querySelectorAll('.rv'));
  if ('IntersectionObserver' in window && revealEls.length) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });

    revealEls.forEach((el, idx) => {
      if (el.matches('.card')) {
        el.style.transitionDelay = `${(idx % 4) * 65}ms`;
      }
      observer.observe(el);
    });
  } else {
    revealEls.forEach((el) => el.classList.add('is-visible'));
  }
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>