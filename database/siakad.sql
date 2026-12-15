-- SIAKAD - Skema + data DEMONSTRASI (bukan data resmi kampus). Impor via phpMyAdmin.
CREATE DATABASE IF NOT EXISTS siakad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siakad;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS notifikasi,data_kehadiran,audit_log,persetujuan_krs,nilai,detail_krs,krs,jadwal,kelas,prasyarat_mata_kuliah,mata_kuliah,mahasiswa,dosen,ruangan,tahun_akademik,program_studi,users,roles,pengaturan,bobot_nilai;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE roles(id TINYINT PRIMARY KEY, kode VARCHAR(20) UNIQUE NOT NULL, nama VARCHAR(50) NOT NULL);
CREATE TABLE users(id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) UNIQUE NOT NULL, password_hash VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL, role_id TINYINT NOT NULL, aktif TINYINT(1) DEFAULT 1, wajib_ganti_password TINYINT(1) DEFAULT 1,
  dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(role_id) REFERENCES roles(id));
CREATE TABLE program_studi(id INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(10) UNIQUE NOT NULL, nama VARCHAR(100) NOT NULL, jenjang VARCHAR(5) DEFAULT 'S1');
CREATE TABLE dosen(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT UNIQUE NULL, nidn VARCHAR(20) UNIQUE NOT NULL, nama VARCHAR(100) NOT NULL,
  email VARCHAR(100), prodi_id INT, is_dosen_pa TINYINT(1) DEFAULT 0, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY(prodi_id) REFERENCES program_studi(id));
CREATE TABLE mahasiswa(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT UNIQUE NULL, nim VARCHAR(20) UNIQUE NOT NULL, nama VARCHAR(100) NOT NULL,
  prodi_id INT NOT NULL, angkatan YEAR NOT NULL, dosen_pa_id INT NULL, status ENUM('aktif','cuti','lulus','nonaktif') DEFAULT 'aktif',
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY(prodi_id) REFERENCES program_studi(id), FOREIGN KEY(dosen_pa_id) REFERENCES dosen(id) ON DELETE SET NULL);
CREATE TABLE mata_kuliah(id INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(15) UNIQUE NOT NULL, nama VARCHAR(100) NOT NULL, sks TINYINT NOT NULL,
  semester_ke TINYINT NOT NULL, prodi_id INT NOT NULL, FOREIGN KEY(prodi_id) REFERENCES program_studi(id));
CREATE TABLE prasyarat_mata_kuliah(id INT AUTO_INCREMENT PRIMARY KEY, mk_id INT NOT NULL, mk_prasyarat_id INT NOT NULL, nilai_minimal CHAR(2) DEFAULT 'D',
  UNIQUE(mk_id,mk_prasyarat_id), FOREIGN KEY(mk_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE, FOREIGN KEY(mk_prasyarat_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE);
CREATE TABLE ruangan(id INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(15) UNIQUE NOT NULL, nama VARCHAR(50) NOT NULL, kapasitas INT DEFAULT 40);
CREATE TABLE tahun_akademik(id INT AUTO_INCREMENT PRIMARY KEY, tahun VARCHAR(9) NOT NULL, semester ENUM('Ganjil','Genap') NOT NULL, aktif TINYINT(1) DEFAULT 0, UNIQUE(tahun,semester));
CREATE TABLE kelas(id INT AUTO_INCREMENT PRIMARY KEY, mk_id INT NOT NULL, ta_id INT NOT NULL, nama_kelas VARCHAR(5) NOT NULL, kuota INT DEFAULT 40,
  UNIQUE(mk_id,ta_id,nama_kelas), FOREIGN KEY(mk_id) REFERENCES mata_kuliah(id), FOREIGN KEY(ta_id) REFERENCES tahun_akademik(id));
CREATE TABLE jadwal(id INT AUTO_INCREMENT PRIMARY KEY, kelas_id INT NOT NULL, dosen_id INT NOT NULL, ruangan_id INT NOT NULL,
  hari TINYINT NOT NULL COMMENT '1=Senin..6=Sabtu', jam_mulai TIME NOT NULL, jam_selesai TIME NOT NULL,
  FOREIGN KEY(kelas_id) REFERENCES kelas(id) ON DELETE CASCADE, FOREIGN KEY(dosen_id) REFERENCES dosen(id), FOREIGN KEY(ruangan_id) REFERENCES ruangan(id));
CREATE TABLE krs(id INT AUTO_INCREMENT PRIMARY KEY, mahasiswa_id INT NOT NULL, ta_id INT NOT NULL, status ENUM('draft','diajukan','disetujui','ditolak') DEFAULT 'draft',
  total_sks INT DEFAULT 0, UNIQUE(mahasiswa_id,ta_id), FOREIGN KEY(mahasiswa_id) REFERENCES mahasiswa(id), FOREIGN KEY(ta_id) REFERENCES tahun_akademik(id));
CREATE TABLE detail_krs(id INT AUTO_INCREMENT PRIMARY KEY, krs_id INT NOT NULL, kelas_id INT NOT NULL, UNIQUE(krs_id,kelas_id),
  FOREIGN KEY(krs_id) REFERENCES krs(id) ON DELETE CASCADE, FOREIGN KEY(kelas_id) REFERENCES kelas(id));
CREATE TABLE nilai(id INT AUTO_INCREMENT PRIMARY KEY, detail_krs_id INT UNIQUE NOT NULL, nilai_angka DECIMAL(5,2), nilai_huruf CHAR(2),
  diinput_oleh INT, diperbarui_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(detail_krs_id) REFERENCES detail_krs(id) ON DELETE CASCADE, FOREIGN KEY(diinput_oleh) REFERENCES users(id));
CREATE TABLE persetujuan_krs(id INT AUTO_INCREMENT PRIMARY KEY, krs_id INT NOT NULL, dosen_pa_id INT NOT NULL, keputusan ENUM('disetujui','ditolak') NOT NULL,
  komentar TEXT, waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(krs_id) REFERENCES krs(id) ON DELETE CASCADE, FOREIGN KEY(dosen_pa_id) REFERENCES dosen(id));
CREATE TABLE audit_log(id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, tabel VARCHAR(50) NOT NULL, record_id INT, aksi VARCHAR(20) NOT NULL,
  nilai_sebelum TEXT, nilai_sesudah TEXT, waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL);
CREATE TABLE data_kehadiran(id INT AUTO_INCREMENT PRIMARY KEY, jadwal_id INT NOT NULL, tanggal DATE NOT NULL, pertemuan_ke TINYINT, dosen_hadir TINYINT(1) DEFAULT 1,
  jumlah_mhs_hadir INT DEFAULT 0, FOREIGN KEY(jadwal_id) REFERENCES jadwal(id) ON DELETE CASCADE);
-- Aturan yang dapat dikonfigurasi (NILAI CONTOH, belum dikonfirmasi kebijakan resmi)
CREATE TABLE pengaturan(kunci VARCHAR(50) PRIMARY KEY, nilai VARCHAR(100) NOT NULL, keterangan VARCHAR(255), terkonfirmasi TINYINT(1) DEFAULT 0);
CREATE TABLE bobot_nilai(huruf CHAR(2) PRIMARY KEY, bobot DECIMAL(3,2) NOT NULL, batas_bawah DECIMAL(5,2) NOT NULL, lulus TINYINT(1) DEFAULT 1);

INSERT INTO pengaturan VALUES
('maks_sks_default','24','[CONTOH] Batas SKS per semester - belum dikonfirmasi kampus',0),
('ips_ambang_peringatan','2.00','[CONTOH] Ambang IPS untuk peringatan dini',0),
('penurunan_ips_peringatan','0.50','[CONTOH] Penurunan IPS yang ditandai',0);
INSERT INTO bobot_nilai VALUES('A',4.00,85,1),('B',3.00,70,1),('C',2.00,55,1),('D',1.00,40,1),('E',0.00,0,0);

INSERT INTO roles VALUES(1,'mahasiswa','Mahasiswa'),(2,'dosen','Dosen'),(3,'dosen_pa','Dosen Pembimbing Akademik'),(4,'admin','Admin Akademik'),(5,'kaprodi','Kaprodi');
-- Semua akun demo: password Demo#12345 (WAJIB diganti sebelum penggunaan nyata)
INSERT INTO users(username,password_hash,nama,role_id) VALUES
('mhs01','$2y$10$MqVd2vtWGtbB6MRf.uH3PedpiVRIcq0IPz4w6qjS3qzm28j5ghfK6','Mahasiswa Demo',1),('dosen01','$2y$10$MqVd2vtWGtbB6MRf.uH3PedpiVRIcq0IPz4w6qjS3qzm28j5ghfK6','Dosen Demo',2),('dosenpa01','$2y$10$MqVd2vtWGtbB6MRf.uH3PedpiVRIcq0IPz4w6qjS3qzm28j5ghfK6','Dosen PA Demo',3),('admin01','$2y$10$MqVd2vtWGtbB6MRf.uH3PedpiVRIcq0IPz4w6qjS3qzm28j5ghfK6','Admin Akademik Demo',4),('kaprodi01','$2y$10$MqVd2vtWGtbB6MRf.uH3PedpiVRIcq0IPz4w6qjS3qzm28j5ghfK6','Kaprodi Demo',5);
INSERT INTO program_studi(kode,nama) VALUES('TI','Teknik Informatika (Demo)');
INSERT INTO dosen(user_id,nidn,nama,prodi_id,is_dosen_pa) VALUES(2,'D0001','Dosen Demo',1,0),(3,'D0002','Dosen PA Demo',1,1),(5,'D0003','Kaprodi Demo',1,0);
INSERT INTO mahasiswa(user_id,nim,nama,prodi_id,angkatan,dosen_pa_id) VALUES(1,'M0001','Mahasiswa Demo',1,2024,2);
INSERT INTO tahun_akademik(tahun,semester,aktif) VALUES('2026/2027','Ganjil',1);

-- ===== Tambahan: notifikasi + data demonstrasi akademik (FIKTIF) =====
CREATE TABLE notifikasi(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,pesan VARCHAR(255) NOT NULL,dibaca TINYINT(1) DEFAULT 0,
  waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
INSERT INTO pengaturan VALUES('toleransi_tertinggal_sks','2','[CONTOH] Selisih SKS yang ditoleransi sebelum ditandai tertinggal',0);
UPDATE mahasiswa SET angkatan=2025 WHERE id=1;
INSERT INTO mahasiswa(user_id,nim,nama,prodi_id,angkatan,dosen_pa_id) VALUES(NULL,'M0002','Mahasiswa Demo 2',1,2025,2);
INSERT INTO tahun_akademik(tahun,semester,aktif) VALUES('2025/2026','Ganjil',0),('2025/2026','Genap',0);
INSERT INTO mata_kuliah(kode,nama,sks,semester_ke,prodi_id) VALUES
('TI101','Algoritma dan Pemrograman',3,1,1),('TI102','Matematika Diskrit',3,1,1),('TI201','Struktur Data',3,2,1),
('TI202','Basis Data',3,2,1),('TI301','Rekayasa Perangkat Lunak',3,3,1),('TI302','Pemrograman Web',3,3,1);
INSERT INTO prasyarat_mata_kuliah(mk_id,mk_prasyarat_id,nilai_minimal) VALUES(3,1,'D'),(5,3,'D'),(6,4,'B');
INSERT INTO ruangan(kode,nama,kapasitas) VALUES('R101','Ruang Kuliah 101',40),('LAB1','Laboratorium Komputer 1',30);
INSERT INTO kelas(mk_id,ta_id,nama_kelas,kuota) VALUES(1,2,'A',40),(2,2,'A',40),(3,3,'A',40),(4,3,'A',40),(5,1,'A',40),(6,1,'A',40),(4,1,'A',40),(2,1,'A',40);
INSERT INTO jadwal(kelas_id,dosen_id,ruangan_id,hari,jam_mulai,jam_selesai) VALUES
(1,1,1,1,'08:00','10:30'),(2,1,1,2,'08:00','10:30'),(3,1,1,3,'08:00','10:30'),(4,1,2,4,'08:00','10:30'),
(5,1,1,1,'08:00','10:30'),(6,2,2,1,'09:00','11:00'),(7,1,1,2,'08:00','10:30');
INSERT INTO krs(mahasiswa_id,ta_id,status,total_sks) VALUES(1,2,'disetujui',6),(1,3,'disetujui',6),(2,2,'disetujui',6),(2,3,'disetujui',6);
INSERT INTO detail_krs(krs_id,kelas_id) VALUES(1,1),(1,2),(2,3),(2,4),(3,1),(3,2),(4,3),(4,4);
INSERT INTO nilai(detail_krs_id,nilai_angka,nilai_huruf,diinput_oleh) VALUES(1,90,'A',2),(2,75,'B',2),(3,78,'B',2),(4,60,'C',2),(5,92,'A',2),(6,88,'A',2),(7,45,'D',2),(8,30,'E',2);
INSERT INTO data_kehadiran(jadwal_id,tanggal,pertemuan_ke,dosen_hadir,jumlah_mhs_hadir) VALUES
(1,'2025-09-01',1,1,2),(1,'2025-09-08',2,1,2),(1,'2025-09-15',3,0,0),(1,'2025-09-22',4,1,1),(3,'2026-03-04',1,1,2),(3,'2026-03-11',2,1,2);
