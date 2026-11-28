<?php
// Dipakai bersama oleh pengguna dan admin. Mengembalikan pesan galat atau '' jika sukses.
function bentrok($lab, $tgl, $mulai, $selesai) {
    return db_val("SELECT COUNT(*) FROM jadwal_kelas WHERE id_lab=? AND tanggal=? AND status<>'ditolak' AND jam_mulai<? AND jam_selesai>?",
        'isss', [$lab, $tgl, $selesai, $mulai]) > 0;
}

function jadwal_has_keterangan(): bool {
    static $hasCol = null;
    if ($hasCol !== null) {
        return $hasCol;
    }
    $hasCol = false;
    try {
        $rows = db_all('SHOW COLUMNS FROM jadwal_kelas');
        foreach ($rows as $row) {
            if (($row['Field'] ?? '') === 'keterangan') {
                $hasCol = true;
                break;
            }
        }
    } catch (Throwable $ex) {
        $hasCol = false;
    }
    return $hasCol;
}

function simpan_jadwal($id_user, $status) {
    $lab = (int)($_POST['id_lab'] ?? 0);
    $mk = trim($_POST['mata_kuliah'] ?? '');
    $pj = trim($_POST['penanggung_jawab'] ?? '');
    $t = $_POST['tanggal'] ?? '';
    $m = $_POST['jam_mulai'] ?? '';
    $s = $_POST['jam_selesai'] ?? '';
    $ket = trim($_POST['keterangan'] ?? '');

    if (!$lab || !$mk || !$pj || !$t || !$m || !$s) return 'Semua kolom wajib diisi.';
    if ($s <= $m) return 'Jam selesai harus setelah jam mulai.';
    if ($t < date('Y-m-d')) return 'Tanggal tidak boleh di masa lalu.';
    if (bentrok($lab, $t, $m, $s)) return 'Jadwal bentrok dengan kegiatan lain di laboratorium tersebut.';

    if (jadwal_has_keterangan()) {
        db_exec(
            'INSERT INTO jadwal_kelas(id_lab,id_user,mata_kuliah,penanggung_jawab,tanggal,jam_mulai,jam_selesai,keterangan,status) VALUES(?,?,?,?,?,?,?,?,?)',
            'iisssssss',
            [$lab, $id_user, $mk, $pj, $t, $m, $s, $ket, $status]
        );
    } else {
        db_exec(
            'INSERT INTO jadwal_kelas(id_lab,id_user,mata_kuliah,penanggung_jawab,tanggal,jam_mulai,jam_selesai,status) VALUES(?,?,?,?,?,?,?,?)',
            'iissssss',
            [$lab, $id_user, $mk, $pj, $t, $m, $s, $status]
        );
    }

    log_aksi('tambah_jadwal', $mk . ' - ' . $pj);
    return '';
}

function form_jadwal() {
    $labs = db_all('SELECT * FROM laboratorium ORDER BY nama_lab');
    echo '<form method="post">' . csrf_field() . '<label>Laboratorium</label><select name="id_lab" required>';
    foreach ($labs as $l) echo '<option value="' . $l['id_lab'] . '">' . e($l['nama_lab']) . '</option>';
    echo '</select>
    <label>Mata kuliah / kegiatan</label><input name="mata_kuliah" required>
    <label>Nama Penanggung Jawab / Dosen</label><input name="penanggung_jawab" required>
    <div class="row"><div><label>Tanggal</label><input type="date" name="tanggal" min="' . date('Y-m-d') . '" required></div><div></div></div>
    <div class="row"><div><label>Jam mulai</label><input type="time" name="jam_mulai" required></div><div><label>Jam selesai</label><input type="time" name="jam_selesai" required></div></div>
    <label>Keterangan</label><textarea name="keterangan" rows="3" placeholder="Catatan praktikum, topik kegiatan, atau kebutuhan khusus (opsional)"></textarea>
    <button class="btn">Simpan</button></form>';
}