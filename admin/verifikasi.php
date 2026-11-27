<?php
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/jadwal_form.php';
require_staff();

$t = $_GET['t'] ?? 'pinjam';
if (!in_array($t, ['pinjam', 'jadwal', 'analisis'], true)) {
    $t = 'pinjam';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $aksi = trim((string)($_POST['aksi'] ?? ''));
    $tipe = trim((string)($_POST['tipe'] ?? $t));
    if (!in_array($tipe, ['pinjam', 'jadwal', 'analisis'], true)) {
        $tipe = 'pinjam';
    }
    $msg = 'Aksi tidak dikenali.';

    global $conn;
    $conn->begin_transaction();
    try {
        if ($id <= 0) {
            throw new RuntimeException('ID tidak valid.');
        }

        if ($aksi === 'hapus') {
            if ($tipe === 'pinjam') {
                $p = db_one('SELECT * FROM peminjaman WHERE id_pinjam=? FOR UPDATE', 'i', [$id]);
                if ($p) {
                    if (($p['status'] ?? '') === 'dipinjam') {
                        db_exec(
                            'UPDATE alat SET jumlah_tersedia = jumlah_tersedia + ? WHERE id_alat=?',
                            'ii',
                            [(int)$p['jumlah'], (int)$p['id_alat']]
                        );
                    }
                    db_exec('DELETE FROM pengembalian WHERE id_pinjam=?', 'i', [$id]);
                    db_exec('DELETE FROM peminjaman WHERE id_pinjam=?', 'i', [$id]);
                    $msg = 'Data peminjaman dihapus.';
                } else {
                    $msg = 'Data peminjaman tidak ditemukan.';
                }
            } elseif ($tipe === 'jadwal') {
                $j = db_one('SELECT id_jadwal FROM jadwal_kelas WHERE id_jadwal=?', 'i', [$id]);
                if ($j) {
                    db_exec('DELETE FROM jadwal_kelas WHERE id_jadwal=?', 'i', [$id]);
                    $msg = 'Data jadwal dihapus.';
                } else {
                    $msg = 'Data jadwal tidak ditemukan.';
                }
            } elseif ($tipe === 'analisis') {
                $s = db_one('SELECT id_analisis FROM layanan_analisis WHERE id_analisis=?', 'i', [$id]);
                if ($s) {
                    db_exec('DELETE FROM layanan_analisis WHERE id_analisis=?', 'i', [$id]);
                    $msg = 'Data layanan analisis dihapus.';
                } else {
                    $msg = 'Data analisis tidak ditemukan.';
                }
            }
            log_aksi('hapus_' . $tipe, '#' . $id);
        } elseif ($tipe === 'pinjam') {
            $p = db_one('SELECT * FROM peminjaman WHERE id_pinjam=? FOR UPDATE', 'i', [$id]);
            if ($p) {
                if ($aksi === 'setujui' && $p['status'] === 'menunggu') {
                    db_exec("UPDATE peminjaman SET status='disetujui' WHERE id_pinjam=?", 'i', [$id]);
                    $msg = 'Peminjaman disetujui.';
                } elseif ($aksi === 'tolak' && in_array($p['status'], ['menunggu', 'disetujui'], true)) {
                    db_exec("UPDATE peminjaman SET status='ditolak' WHERE id_pinjam=?", 'i', [$id]);
                    $msg = 'Peminjaman ditolak.';
                } elseif ($aksi === 'ambil' && $p['status'] === 'disetujui') {
                    $ok = db_exec(
                        'UPDATE alat SET jumlah_tersedia=jumlah_tersedia-? WHERE id_alat=? AND jumlah_tersedia>=?',
                        'iii',
                        [$p['jumlah'], $p['id_alat'], $p['jumlah']]
                    );
                    if ($ok) {
                        db_exec("UPDATE peminjaman SET status='dipinjam' WHERE id_pinjam=?", 'i', [$id]);
                        $msg = 'Alat diserahkan ke peminjam.';
                    } else {
                        $msg = 'Stok tidak mencukupi.';
                    }
                } elseif ($aksi === 'kembali' && $p['status'] === 'dipinjam') {
                    $kond = in_array($_POST['kondisi'] ?? '', ['baik', 'rusak ringan', 'rusak berat', 'hilang'], true)
                        ? $_POST['kondisi']
                        : 'baik';
                    $denda = max(0, (int)($_POST['denda'] ?? 0));
                    db_exec(
                        'INSERT INTO pengembalian(id_pinjam,tgl_kembali,kondisi,denda,diterima_oleh) VALUES(?,CURDATE(),?,?,?)',
                        'isii',
                        [$id, $kond, $denda, user()['id_user']]
                    );
                    if ($kond !== 'hilang') {
                        db_exec(
                            'UPDATE alat SET jumlah_tersedia=jumlah_tersedia+? WHERE id_alat=?',
                            'ii',
                            [$p['jumlah'], $p['id_alat']]
                        );
                    }
                    db_exec("UPDATE peminjaman SET status='selesai' WHERE id_pinjam=?", 'i', [$id]);
                    $msg = 'Pengembalian dicatat.';
                }
            }
            log_aksi('verifikasi_' . $tipe, "$aksi #$id");
        } elseif ($tipe === 'jadwal') {
            $j = db_one('SELECT * FROM jadwal_kelas WHERE id_jadwal=?', 'i', [$id]);
            if ($j) {
                if ($aksi === 'setujui' && $j['status'] === 'menunggu') {
                    $b = db_val(
                        "SELECT COUNT(*) FROM jadwal_kelas WHERE id_lab=? AND tanggal=? AND status='disetujui' AND id_jadwal<>? AND jam_mulai<? AND jam_selesai>?",
                        'isiss',
                        [$j['id_lab'], $j['tanggal'], $id, $j['jam_selesai'], $j['jam_mulai']]
                    );
                    if ($b) {
                        $msg = 'Bentrok dengan jadwal yang sudah disetujui.';
                    } else {
                        db_exec("UPDATE jadwal_kelas SET status='disetujui' WHERE id_jadwal=?", 'i', [$id]);
                        $msg = 'Jadwal disetujui.';
                    }
                } elseif ($aksi === 'tolak') {
                    db_exec("UPDATE jadwal_kelas SET status='ditolak' WHERE id_jadwal=?", 'i', [$id]);
                    $msg = 'Jadwal ditolak.';
                }
            }
            log_aksi('verifikasi_' . $tipe, "$aksi #$id");
        } elseif ($tipe === 'analisis') {
            $map = ['setujui' => 'disetujui', 'proses' => 'diproses', 'selesai' => 'selesai', 'tolak' => 'ditolak'];
            if (isset($map[$aksi])) {
                db_exec(
                    'UPDATE layanan_analisis SET status=?, catatan=? WHERE id_analisis=?',
                    'ssi',
                    [$map[$aksi], trim($_POST['catatan'] ?? ''), $id]
                );
                $msg = 'Status analisis diperbarui.';
            }
            log_aksi('verifikasi_' . $tipe, "$aksi #$id");
        }

        $conn->commit();
    } catch (Throwable $ex) {
        $conn->rollback();
        $msg = 'Terjadi kesalahan, aksi dibatalkan.';
    }

    flash($msg);
    redirect('admin/verifikasi.php?t=' . $tipe);
}

function tombol($tipe, $id, $aksi, $label, $cls = '') {
    return '<form method="post" class="inl">'
        . csrf_field()
        . '<input type="hidden" name="tipe" value="' . e($tipe) . '">'
        . '<input type="hidden" name="id" value="' . (int)$id . '">'
        . '<input type="hidden" name="aksi" value="' . e($aksi) . '">'
        . '<button class="btn sm ' . e($cls) . '">' . e($label) . '</button>'
        . '</form>';
}

function tombol_hapus($tipe, $id, $pesan = 'Hapus data ini?') {
    return '<form method="post" class="inl">'
        . csrf_field()
        . '<input type="hidden" name="tipe" value="' . e($tipe) . '">'
        . '<input type="hidden" name="id" value="' . (int)$id . '">'
        . '<input type="hidden" name="aksi" value="hapus">'
        . '<button class="btn sm er" data-confirm="' . e($pesan) . '">Hapus</button>'
        . '</form>';
}

$judul = 'Verifikasi Layanan';
$layout = 'admin';
require __DIR__ . '/../includes/header.php';

$rows = [];
if ($t === 'pinjam') {
    $rows = db_all(
        'SELECT p.*, a.nama_alat, a.kategori, u.nama, u.nim_nip, u.email '
        . 'FROM peminjaman p '
        . 'JOIN alat a USING(id_alat) '
        . 'JOIN users u USING(id_user) '
        . 'ORDER BY FIELD(p.status,"menunggu","disetujui","dipinjam","selesai","ditolak"), p.created_at DESC '
        . 'LIMIT 100'
    );
} elseif ($t === 'jadwal') {
    $rows = db_all(
        'SELECT j.*, l.nama_lab, u.nama, u.nim_nip '
        . 'FROM jadwal_kelas j '
        . 'JOIN laboratorium l USING(id_lab) '
        . 'JOIN users u USING(id_user) '
        . 'ORDER BY FIELD(j.status,"menunggu","disetujui","ditolak"), j.tanggal DESC, j.jam_mulai '
        . 'LIMIT 100'
    );
} else {
    $rows = db_all(
        'SELECT s.*, a.nama_alat, u.nama, u.nim_nip '
        . 'FROM layanan_analisis s '
        . 'JOIN alat a USING(id_alat) '
        . 'JOIN users u USING(id_user) '
        . 'ORDER BY FIELD(s.status,"menunggu","disetujui","diproses","selesai","ditolak"), s.created_at DESC '
        . 'LIMIT 100'
    );
}
?>
<style>
.vf-banner{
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
.vf-canvas{
  position:absolute;
  inset:0;
  width:100%;
  height:100%;
  z-index:1;
  pointer-events:none;
}
.vf-head{
  position:relative;
  z-index:2;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  flex-wrap:wrap;
}
.vf-head h2{margin:0;color:#fff;font-size:clamp(20px,2.5vw,27px);font-weight:800}
.vf-head p{margin:4px 0 0;font-size:13px;color:rgba(255,255,255,.86)}

.vf-table-card{border-radius:18px;overflow:hidden}
.vf-toolbar{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:14px}
.vf-filters{display:flex;gap:8px;flex-wrap:wrap;flex:1}
.vf-filters input,.vf-filters select{
  margin:0;
  min-width:170px;
  transition:border-color .16s ease, box-shadow .16s ease, transform .16s ease;
}
.vf-filters input:focus,.vf-filters select:focus{
  outline:none;
  transform:translateY(-1px);
}
.vf-count{font-size:12px;color:var(--mu, #6b7280);font-weight:600}
.vf-sub{font-size:12px;color:var(--mu, #6b7280);margin-top:2px;line-height:1.35}
.vf-ket{font-size:12px;color:var(--mu, #6b7280);margin-top:3px;font-style:italic}

tr.baris-vf{
  opacity:0;
  transform:translateX(-10px);
  animation:vfRowIn .44s cubic-bezier(.22, 1, .36, 1) forwards;
  animation-delay:var(--row-delay, 0ms);
  transition:background-color .18s ease, transform .18s ease;
}
tr.baris-vf:hover{
  background-color:rgba(59,130,246,.05);
  transform:translateX(3px);
}
@keyframes vfRowIn{
  to{opacity:1;transform:translateX(0)}
}

.vf-aksi{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
.vf-aksi .btn{transition:transform .16s ease}
.vf-aksi .btn:hover{transform:translateY(-1px)}
.vf-inline-form{display:inline-flex;gap:6px;align-items:center;flex-wrap:wrap}
.vf-inline-form input,.vf-inline-form select{margin:0;padding:5px 8px;font-size:12px;width:auto;min-width:95px}
.vf-empty{text-align:center;padding:24px 12px;color:var(--mu, #6b7280)}

/* Pop-up Modal Lihat Detail */
.vf-modal-backdrop{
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
.vf-modal-backdrop.is-open{display:flex}
.vf-modal-card{
  position:relative;
  width:100%;
  max-width:520px;
  max-height:calc(100vh - 36px);
  overflow-y:auto;
  border-radius:20px;
  border:1px solid var(--ln, #e5e7eb);
  border-top:4px solid var(--br, #2563eb);
  background:var(--sf, #fff);
  color:var(--tx, #111827);
  padding:20px 22px;
  box-shadow:0 26px 64px rgba(2,6,23,.35);
  animation:vfPopIn .2s cubic-bezier(.16,1,.3,1);
}
@keyframes vfPopIn{
  from{opacity:0;transform:translateY(12px) scale(.97)}
  to{opacity:1;transform:translateY(0) scale(1)}
}
.vf-modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:14px}
.vf-modal-head h3{margin:0;font-size:17px}
.vf-modal-head p{margin:3px 0 0;font-size:12.5px;color:var(--mu, #6b7280)}
.vf-close-btn{border:1px solid var(--ln, #e5e7eb);background:var(--bg, #f9fafb);color:var(--tx, #111827);border-radius:999px;width:30px;height:30px;display:inline-flex;align-items:center;justify-content:center;font-size:15px;font-weight:700;cursor:pointer;line-height:1;transition:transform .16s ease,color .16s ease,border-color .16s ease}
.vf-close-btn:hover{border-color:var(--br, #2563eb);color:var(--br, #2563eb);transform:rotate(90deg)}
.vf-detail-list{display:grid;gap:8px;margin-bottom:14px}
.vf-detail-row{display:grid;grid-template-columns:135px 1fr;gap:8px;padding:8px 10px;border-radius:10px;background:var(--bg, #f8fafc);border:1px solid var(--ln, #e5e7eb);font-size:12.5px}
.vf-detail-k{font-weight:700;color:var(--mu, #6b7280)}
.vf-detail-v{color:var(--tx, #111827);word-break:break-word}
.vf-modal-foot{display:flex;justify-content:flex-end;gap:8px}
@media (max-width:520px){.vf-detail-row{grid-template-columns:1fr;gap:2px}}

@media (prefers-reduced-motion: reduce){
  .vf-canvas, tr.baris-vf, .vf-modal-card, .vf-close-btn{
    animation:none !important;
    transition:none !important;
    opacity:1 !important;
    transform:none !important;
  }
}
</style>

<div class="vf-banner" id="vfBanner">
 <canvas class="vf-canvas" id="vfConstellation" aria-hidden="true"></canvas>
 <div class="vf-head">
  <div>
   <h2>Verifikasi Layanan</h2>
   <p>Tinjau, setujui, proses, atau tolak pengajuan peminjaman, jadwal, dan analisis.</p>
  </div>
 </div>
</div>

<div class="tabs">
 <a class="<?= $t === 'pinjam' ? 'on' : '' ?>" href="?t=pinjam">🔁 Peminjaman</a>
 <a class="<?= $t === 'jadwal' ? 'on' : '' ?>" href="?t=jadwal">📅 Jadwal</a>
 <a class="<?= $t === 'analisis' ? 'on' : '' ?>" href="?t=analisis">🧪 Analisis</a>
</div>

<div class="card tw vf-table-card">
 <div class="vf-toolbar">
  <div class="vf-filters">
   <input type="search" id="cariVerifikasi" placeholder="Cari pemohon, alat/lab, atau keterangan...">
   <select id="filterStatusVf">
    <option value="">Semua Status</option>
    <option value="menunggu">menunggu</option>
    <option value="disetujui">disetujui</option>
    <?php if ($t === 'pinjam'): ?>
     <option value="dipinjam">dipinjam</option>
    <?php elseif ($t === 'analisis'): ?>
     <option value="diproses">diproses</option>
    <?php endif; ?>
    <option value="selesai">selesai</option>
    <option value="ditolak">ditolak</option>
   </select>
  </div>
  <span class="vf-count" id="infoVerifikasi"><?= count($rows) ?> data</span>
 </div>

 <?php if ($t === 'pinjam'): ?>
  <table id="tabelVerifikasi">
   <thead>
    <tr>
     <th>Pemohon</th>
     <th>Alat &amp; Keterangan</th>
     <th>Jml</th>
     <th>Periode</th>
     <th>Status</th>
     <th>Aksi</th>
    </tr>
   </thead>
   <tbody>
    <?php if (!$rows): ?>
     <tr><td colspan="6" class="vf-empty">Tidak ada data peminjaman.</td></tr>
    <?php else: ?>
     <?php foreach ($rows as $idx => $r):
       $ketPinjam = trim((string)($r['keterangan'] ?? $r['keperluan'] ?? $r['catatan'] ?? ''));
       $blob = strtolower(($r['nama'] ?? '') . ' ' . ($r['nama_alat'] ?? '') . ' ' . $ketPinjam . ' ' . ($r['status'] ?? ''));
       $detailItems = [
           ['ID Peminjaman', '#' . (int)$r['id_pinjam']],
           ['Pemohon', (string)($r['nama'] ?? '-') . (!empty($r['nim_nip']) ? ' (' . $r['nim_nip'] . ')' : '')],
           ['Alat', (string)($r['nama_alat'] ?? '-') . (!empty($r['kategori']) ? ' · ' . $r['kategori'] : '')],
           ['Jumlah', (int)$r['jumlah'] . ' unit'],
           ['Periode', tgl($r['tgl_pinjam']) . ' → ' . tgl($r['tgl_rencana_kembali'])],
           ['Status', (string)($r['status'] ?? '-')],
           ['Keterangan', $ketPinjam !== '' ? $ketPinjam : '-'],
       ];
     ?>
     <tr class="baris-vf" style="--row-delay:<?= min($idx, 12) * 45 ?>ms" data-search="<?= e($blob) ?>" data-status="<?= e(strtolower($r['status'] ?? '')) ?>">
      <td>
       <div><strong><?= e($r['nama']) ?></strong></div>
       <?php if (!empty($r['nim_nip'])): ?>
        <div class="vf-sub"><?= e($r['nim_nip']) ?></div>
       <?php endif; ?>
      </td>
      <td>
       <div><strong><?= e($r['nama_alat']) ?></strong></div>
       <div class="vf-ket">Ket: <?= e($ketPinjam !== '' ? $ketPinjam : 'Tidak ada keterangan tambahan') ?></div>
      </td>
      <td><?= (int)$r['jumlah'] ?></td>
      <td><?= tgl($r['tgl_pinjam']) ?> → <?= tgl($r['tgl_rencana_kembali']) ?></td>
      <td><?= badge($r['status']) ?></td>
      <td>
       <div class="vf-aksi">
        <button type="button" class="btn gh sm btn-detail-vf" data-title="Detail Peminjaman #<?= (int)$r['id_pinjam'] ?>" data-sub="Informasi lengkap pengajuan peminjaman alat" data-items="<?= e(json_encode($detailItems, JSON_UNESCAPED_UNICODE)) ?>">Lihat Detail</button>
        <?php if ($r['status'] === 'menunggu'): ?>
         <?= tombol('pinjam', $r['id_pinjam'], 'setujui', 'Setujui') ?>
         <?= tombol('pinjam', $r['id_pinjam'], 'tolak', 'Tolak', 'er') ?>
        <?php elseif ($r['status'] === 'disetujui'): ?>
         <?= tombol('pinjam', $r['id_pinjam'], 'ambil', 'Serahkan alat') ?>
         <?= tombol('pinjam', $r['id_pinjam'], 'tolak', 'Batalkan', 'er') ?>
        <?php elseif ($r['status'] === 'dipinjam'): ?>
         <form method="post" class="vf-inline-form">
          <?= csrf_field() ?>
          <input type="hidden" name="tipe" value="pinjam">
          <input type="hidden" name="id" value="<?= (int)$r['id_pinjam'] ?>">
          <input type="hidden" name="aksi" value="kembali">
          <select name="kondisi">
           <option>baik</option>
           <option>rusak ringan</option>
           <option>rusak berat</option>
           <option>hilang</option>
          </select>
          <input type="number" name="denda" min="0" value="0" title="Denda (Rp)">
          <button class="btn sm">Kembalikan</button>
         </form>
        <?php endif; ?>
        <?= tombol_hapus('pinjam', $r['id_pinjam'], 'Hapus data peminjaman ini?') ?>
       </div>
      </td>
     </tr>
     <?php endforeach; ?>
    <?php endif; ?>
   </tbody>
  </table>

 <?php elseif ($t === 'jadwal'): ?>
  <table id="tabelVerifikasi">
   <thead>
    <tr>
     <th>Pemohon</th>
     <th>Lab</th>
     <th>Kegiatan &amp; Keterangan</th>
     <th>Waktu</th>
     <th>Status</th>
     <th>Aksi</th>
    </tr>
   </thead>
   <tbody>
    <?php if (!$rows): ?>
     <tr><td colspan="6" class="vf-empty">Tidak ada data jadwal.</td></tr>
    <?php else: ?>
     <?php foreach ($rows as $idx => $r):
       $pj = trim((string)($r['penanggung_jawab'] ?? ''));
       $ketJadwal = trim((string)($r['keterangan'] ?? ''));
       $infoKet = [];
       if ($pj !== '') $infoKet[] = 'PJ: ' . $pj;
       if ($ketJadwal !== '') $infoKet[] = $ketJadwal;
       $ketGabung = implode(' · ', $infoKet);
       $blob = strtolower(($r['nama'] ?? '') . ' ' . ($r['nama_lab'] ?? '') . ' ' . ($r['mata_kuliah'] ?? '') . ' ' . $ketGabung . ' ' . ($r['status'] ?? ''));
       $detailItems = [
           ['ID Jadwal', '#' . (int)$r['id_jadwal']],
           ['Pemohon', (string)($r['nama'] ?? '-')],
           ['Laboratorium', (string)($r['nama_lab'] ?? '-')],
           ['Kegiatan', (string)($r['mata_kuliah'] ?? '-')],
           ['Waktu', tgl($r['tanggal']) . ' ' . jam($r['jam_mulai']) . '–' . jam($r['jam_selesai'])],
           ['Penanggung Jawab', $pj !== '' ? $pj : '-'],
           ['Status', (string)($r['status'] ?? '-')],
           ['Keterangan', $ketJadwal !== '' ? $ketJadwal : '-'],
       ];
     ?>
     <tr class="baris-vf" style="--row-delay:<?= min($idx, 12) * 45 ?>ms" data-search="<?= e($blob) ?>" data-status="<?= e(strtolower($r['status'] ?? '')) ?>">
      <td>
       <div><strong><?= e($r['nama']) ?></strong></div>
       <?php if (!empty($r['nim_nip'])): ?>
        <div class="vf-sub"><?= e($r['nim_nip']) ?></div>
       <?php endif; ?>
      </td>
      <td><?= e($r['nama_lab']) ?></td>
      <td>
       <div><strong><?= e($r['mata_kuliah']) ?></strong></div>
       <div class="vf-ket">Ket: <?= e($ketGabung !== '' ? $ketGabung : 'Tidak ada keterangan tambahan') ?></div>
      </td>
      <td><?= tgl($r['tanggal']) ?> <?= jam($r['jam_mulai']) ?>–<?= jam($r['jam_selesai']) ?></td>
      <td><?= badge($r['status']) ?></td>
      <td>
       <div class="vf-aksi">
        <button type="button" class="btn gh sm btn-detail-vf" data-title="Detail Jadwal #<?= (int)$r['id_jadwal'] ?>" data-sub="Informasi lengkap jadwal penggunaan laboratorium" data-items="<?= e(json_encode($detailItems, JSON_UNESCAPED_UNICODE)) ?>">Lihat Detail</button>
        <?php if ($r['status'] === 'menunggu'): ?>
         <?= tombol('jadwal', $r['id_jadwal'], 'setujui', 'Setujui') ?>
         <?= tombol('jadwal', $r['id_jadwal'], 'tolak', 'Tolak', 'er') ?>
        <?php endif; ?>
        <?= tombol_hapus('jadwal', $r['id_jadwal'], 'Hapus data jadwal ini?') ?>
       </div>
      </td>
     </tr>
     <?php endforeach; ?>
    <?php endif; ?>
   </tbody>
  </table>

 <?php else: ?>
  <table id="tabelVerifikasi">
   <thead>
    <tr>
     <th>Pemohon</th>
     <th>Alat</th>
     <th>Uji / Sampel &amp; Keterangan</th>
     <th>Tanggal</th>
     <th>Status</th>
     <th>Aksi</th>
    </tr>
   </thead>
   <tbody>
    <?php if (!$rows): ?>
     <tr><td colspan="6" class="vf-empty">Tidak ada data layanan analisis.</td></tr>
    <?php else: ?>
     <?php foreach ($rows as $idx => $r):
       $catatan = trim((string)($r['catatan'] ?? ''));
       $ketAnalisis = trim((string)($r['keterangan'] ?? ''));
       $infoAnalisis = [];
       if ($ketAnalisis !== '') $infoAnalisis[] = $ketAnalisis;
       if ($catatan !== '') $infoAnalisis[] = 'Catatan: ' . $catatan;
       $ketGabung = implode(' · ', $infoAnalisis);
       $blob = strtolower(($r['nama'] ?? '') . ' ' . ($r['nama_alat'] ?? '') . ' ' . ($r['jenis_uji'] ?? '') . ' ' . $ketGabung . ' ' . ($r['status'] ?? ''));
       $detailItems = [
           ['ID Analisis', '#' . (int)$r['id_analisis']],
           ['Pemohon', (string)($r['nama'] ?? '-')],
           ['Alat', (string)($r['nama_alat'] ?? '-')],
           ['Jenis Uji', (string)($r['jenis_uji'] ?? '-')],
           ['Jumlah Sampel', (int)($r['jumlah_sampel'] ?? 0)],
           ['Tanggal Diminta', tgl($r['tgl_diminta'])],
           ['Status', (string)($r['status'] ?? '-')],
           ['Keterangan / Catatan', $ketGabung !== '' ? $ketGabung : '-'],
       ];
     ?>
     <tr class="baris-vf" style="--row-delay:<?= min($idx, 12) * 45 ?>ms" data-search="<?= e($blob) ?>" data-status="<?= e(strtolower($r['status'] ?? '')) ?>">
      <td>
       <div><strong><?= e($r['nama']) ?></strong></div>
       <?php if (!empty($r['nim_nip'])): ?>
        <div class="vf-sub"><?= e($r['nim_nip']) ?></div>
       <?php endif; ?>
      </td>
      <td><?= e($r['nama_alat']) ?></td>
      <td>
       <div><strong><?= e($r['jenis_uji']) ?></strong> (<?= (int)$r['jumlah_sampel'] ?>)</div>
       <div class="vf-ket">Ket: <?= e($ketGabung !== '' ? $ketGabung : 'Belum ada catatan/keterangan') ?></div>
      </td>
      <td><?= tgl($r['tgl_diminta']) ?></td>
      <td><?= badge($r['status']) ?></td>
      <td>
       <div class="vf-aksi">
        <button type="button" class="btn gh sm btn-detail-vf" data-title="Detail Analisis #<?= (int)$r['id_analisis'] ?>" data-sub="Informasi lengkap pengajuan layanan analisis" data-items="<?= e(json_encode($detailItems, JSON_UNESCAPED_UNICODE)) ?>">Lihat Detail</button>
        <?php if (!in_array($r['status'], ['selesai', 'ditolak'], true)): ?>
         <form method="post" class="vf-inline-form">
          <?= csrf_field() ?>
          <input type="hidden" name="tipe" value="analisis">
          <input type="hidden" name="id" value="<?= (int)$r['id_analisis'] ?>">
          <input name="catatan" placeholder="Catatan/hasil" value="<?= e($r['catatan']) ?>">
          <select name="aksi">
           <option value="setujui">Setujui</option>
           <option value="proses">Proses</option>
           <option value="selesai">Selesai</option>
           <option value="tolak">Tolak</option>
          </select>
          <button class="btn sm">Simpan</button>
         </form>
        <?php endif; ?>
        <?= tombol_hapus('analisis', $r['id_analisis'], 'Hapus data layanan analisis ini?') ?>
       </div>
      </td>
     </tr>
     <?php endforeach; ?>
    <?php endif; ?>
   </tbody>
  </table>
 <?php endif; ?>
</div>

<!-- Pop-up Modal Lihat Detail -->
<div class="vf-modal-backdrop" id="vfDetailModal" role="dialog" aria-modal="true" aria-labelledby="vfDetailTitle">
 <div class="vf-modal-card">
  <div class="vf-modal-head">
   <div>
    <h3 id="vfDetailTitle">Detail Data</h3>
    <p id="vfDetailSub">Rincian informasi data terpilih.</p>
   </div>
   <button type="button" class="vf-close-btn" id="btnTutupVfDetail" title="Tutup" aria-label="Tutup">&times;</button>
  </div>
  <div class="vf-detail-list" id="vfDetailBody"></div>
  <div class="vf-modal-foot">
   <button type="button" class="btn gh sm" id="btnOkVfDetail">Tutup</button>
  </div>
 </div>
</div>

<script>
(function() {
  // 0. Animasi Titik & Garis Penghubung pada Banner Verifikasi
  const canvas = document.getElementById('vfConstellation');
  const box = document.getElementById('vfBanner');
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

  // 1. Pencarian & Filter Status Tabel
  const cariInput = document.getElementById('cariVerifikasi');
  const statusSelect = document.getElementById('filterStatusVf');
  const barisList = Array.from(document.querySelectorAll('#tabelVerifikasi tbody tr.baris-vf'));
  const infoEl = document.getElementById('infoVerifikasi');

  function saring() {
    const q = (cariInput ? cariInput.value : '').trim().toLowerCase();
    const st = statusSelect ? statusSelect.value : '';
    let tampil = 0;

    barisList.forEach((tr) => {
      const cocokQ = !q || (tr.dataset.search || '').includes(q);
      const cocokSt = !st || (tr.dataset.status || '') === st;
      const show = cocokQ && cocokSt;
      tr.style.display = show ? '' : 'none';
      if (show) tampil++;
    });

    if (infoEl) {
      infoEl.textContent = tampil + ' dari ' + barisList.length + ' data';
    }
  }

  if (cariInput) cariInput.addEventListener('input', saring);
  if (statusSelect) statusSelect.addEventListener('change', saring);

  // 2. Pop-up Modal Lihat Detail
  const modal = document.getElementById('vfDetailModal');
  const titleEl = document.getElementById('vfDetailTitle');
  const subEl = document.getElementById('vfDetailSub');
  const bodyEl = document.getElementById('vfDetailBody');
  const closeBtn = document.getElementById('btnTutupVfDetail');
  const okBtn = document.getElementById('btnOkVfDetail');
  const detailBtns = Array.from(document.querySelectorAll('.btn-detail-vf'));

  function bukaDetail(btn) {
    if (!modal || !bodyEl) return;
    if (titleEl) titleEl.textContent = btn.dataset.title || 'Detail Data';
    if (subEl) subEl.textContent = btn.dataset.sub || 'Rincian informasi data terpilih.';

    let items = [];
    try {
      items = JSON.parse(btn.dataset.items || '[]');
    } catch (e) {
      items = [];
    }

    bodyEl.innerHTML = '';
    items.forEach((pair) => {
      const row = document.createElement('div');
      row.className = 'vf-detail-row';

      const k = document.createElement('div');
      k.className = 'vf-detail-k';
      k.textContent = pair[0] || '';

      const v = document.createElement('div');
      v.className = 'vf-detail-v';
      v.textContent = pair[1] || '-';

      row.appendChild(k);
      row.appendChild(v);
      bodyEl.appendChild(row);
    });

    modal.classList.add('is-open');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
  }

  function tutupDetail() {
    if (!modal) return;
    modal.classList.remove('is-open');
    modal.style.display = 'none';
    document.body.style.overflow = '';
  }

  detailBtns.forEach((btn) => {
    btn.addEventListener('click', function() {
      bukaDetail(this);
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', tutupDetail);
  if (okBtn) okBtn.addEventListener('click', tutupDetail);
  if (modal) {
    modal.addEventListener('click', function(e) {
      if (e.target === modal) tutupDetail();
    });
  }
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && modal && modal.style.display === 'flex') {
      tutupDetail();
    }
  });
})();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>