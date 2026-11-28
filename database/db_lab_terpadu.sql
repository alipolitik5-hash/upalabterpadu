-- Database: db_lab_terpadu | UPA Laboratorium Terpadu Universitas Teuku Umar
-- Impor lewat phpMyAdmin (tab Import). Akun demo: admin@utu.ac.id / admin123 ; mahasiswa@utu.ac.id / user123
CREATE DATABASE IF NOT EXISTS db_lab_terpadu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_lab_terpadu;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS log_aktivitas, dokumen, layanan_analisis, pengembalian, peminjaman, alat, jadwal_kelas, laboratorium, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users(
 id_user INT AUTO_INCREMENT PRIMARY KEY,
 nama VARCHAR(100) NOT NULL,
 nim_nip VARCHAR(30) DEFAULT NULL,
 email VARCHAR(100) NOT NULL UNIQUE,
 no_hp VARCHAR(20) DEFAULT NULL,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','petugas','dosen','mahasiswa','asisten','peneliti') NOT NULL DEFAULT 'mahasiswa',
 status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE laboratorium(
 id_lab INT AUTO_INCREMENT PRIMARY KEY,
 nama_lab VARCHAR(100) NOT NULL,
 bidang VARCHAR(60) NOT NULL,
 kapasitas INT NOT NULL DEFAULT 20,
 lokasi VARCHAR(100) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE jadwal_kelas(
 id_jadwal INT AUTO_INCREMENT PRIMARY KEY,
 id_lab INT NOT NULL,
 id_user INT NOT NULL,
 mata_kuliah VARCHAR(120) NOT NULL,
 tanggal DATE NOT NULL,
 jam_mulai TIME NOT NULL,
 jam_selesai TIME NOT NULL,
 status ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
 catatan VARCHAR(255) DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_lab) REFERENCES laboratorium(id_lab) ON DELETE CASCADE,
 FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE alat(
 id_alat INT AUTO_INCREMENT PRIMARY KEY,
 id_lab INT DEFAULT NULL,
 nama_alat VARCHAR(120) NOT NULL,
 kategori VARCHAR(60) DEFAULT NULL,
 jenis ENUM('umum','analisis') NOT NULL DEFAULT 'umum',
 jumlah INT NOT NULL DEFAULT 1,
 jumlah_tersedia INT NOT NULL DEFAULT 1,
 kondisi ENUM('baik','rusak ringan','perawatan') NOT NULL DEFAULT 'baik',
 keterangan VARCHAR(255) DEFAULT NULL,
 FOREIGN KEY (id_lab) REFERENCES laboratorium(id_lab) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE peminjaman(
 id_pinjam INT AUTO_INCREMENT PRIMARY KEY,
 id_user INT NOT NULL,
 id_alat INT NOT NULL,
 jumlah INT NOT NULL DEFAULT 1,
 tgl_pinjam DATE NOT NULL,
 tgl_rencana_kembali DATE NOT NULL,
 keperluan VARCHAR(255) DEFAULT NULL,
 status ENUM('menunggu','disetujui','dipinjam','selesai','ditolak') NOT NULL DEFAULT 'menunggu',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
 FOREIGN KEY (id_alat) REFERENCES alat(id_alat) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pengembalian(
 id_kembali INT AUTO_INCREMENT PRIMARY KEY,
 id_pinjam INT NOT NULL,
 tgl_kembali DATE NOT NULL,
 kondisi ENUM('baik','rusak ringan','rusak berat','hilang') NOT NULL DEFAULT 'baik',
 denda INT NOT NULL DEFAULT 0,
 diterima_oleh INT DEFAULT NULL,
 catatan VARCHAR(255) DEFAULT NULL,
 FOREIGN KEY (id_pinjam) REFERENCES peminjaman(id_pinjam) ON DELETE CASCADE,
 FOREIGN KEY (diterima_oleh) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE layanan_analisis(
 id_analisis INT AUTO_INCREMENT PRIMARY KEY,
 id_user INT NOT NULL,
 id_alat INT NOT NULL,
 jenis_uji VARCHAR(120) NOT NULL,
 jumlah_sampel INT NOT NULL DEFAULT 1,
 tgl_diminta DATE NOT NULL,
 keterangan VARCHAR(255) DEFAULT NULL,
 status ENUM('menunggu','disetujui','diproses','selesai','ditolak') NOT NULL DEFAULT 'menunggu',
 catatan VARCHAR(255) DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
 FOREIGN KEY (id_alat) REFERENCES alat(id_alat) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE dokumen(
 id_dok INT AUTO_INCREMENT PRIMARY KEY,
 judul VARCHAR(150) NOT NULL,
 kategori ENUM('SOP','POB','Panduan','Rencana Kerja','Lainnya') NOT NULL DEFAULT 'Panduan',
 file_path VARCHAR(255) NOT NULL,
 uploaded_by INT DEFAULT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (uploaded_by) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE log_aktivitas(
 id_log INT AUTO_INCREMENT PRIMARY KEY,
 id_user INT DEFAULT NULL,
 aksi VARCHAR(60) NOT NULL,
 keterangan VARCHAR(255) DEFAULT NULL,
 waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

-- DATA AWAL
INSERT INTO users(nama,nim_nip,email,no_hp,password_hash,role) VALUES
('Administrator UPA Lab','198001012010011001','admin@utu.ac.id','081200000001','$2y$10$yXQ3K3AAlr6pURCpz9K7jetXiQpRNc9fBcQOhqU1.9RtwiecgOdke','admin'),
('Mahasiswa Demo','2405903040046','mahasiswa@utu.ac.id','081200000002','$2y$10$XNOhcdVbWVafCEkmv8inHOgonIwwVNaNSnO8HVcUjl07ty3v/291q','mahasiswa');
INSERT INTO laboratorium(nama_lab,bidang,kapasitas,lokasi) VALUES
('Lab Biologi','Pertanian',30,'Gedung Lab Terpadu Lt.1'),
('Lab Kimia','Pertanian',30,'Gedung Lab Terpadu Lt.1'),
('Lab Fisika','Sains Dasar',30,'Gedung Lab Terpadu Lt.2'),
('Lab Perikanan','Kelautan',25,'Gedung Lab Terpadu Lt.2'),
('Lab Instrumen','Analisis',10,'Gedung Lab Terpadu Lt.3');
INSERT INTO alat(id_lab,nama_alat,kategori,jenis,jumlah,jumlah_tersedia,kondisi,keterangan) VALUES
(5,'GC-MS','Spektrometri','analisis',1,1,'baik','Analisis senyawa'),
(5,'FTIR','Spektroskopi','analisis',1,1,'baik','Spektroskopi inframerah'),
(2,'Rotary Evaporator','Pemisahan','umum',3,3,'baik','Penguapan pelarut'),
(1,'Mikroskop Biologi','Optik','umum',20,20,'baik','Mikroskop binokuler'),
(3,'Paket Praktikum Fisika Dasar','Fisika','umum',10,10,'baik','Set alat praktikum'),
(2,'Timbangan Analitik','Pengukuran','umum',5,5,'baik','Ketelitian 0,0001 g');
INSERT INTO jadwal_kelas(id_lab,id_user,mata_kuliah,tanggal,jam_mulai,jam_selesai,status) VALUES
(1,1,'Praktikum Mikrobiologi',CURDATE(),'08:00','10:00','disetujui'),
(2,1,'Praktikum Kimia Dasar',CURDATE(),'10:30','12:30','disetujui');
INSERT INTO dokumen(judul,kategori,file_path,uploaded_by) VALUES
('Contoh SOP Penggunaan Laboratorium','SOP','uploads/dokumen/contoh.txt',1);
