-- SIPUSLENTERA (Lentera Pustaka) - impor lewat phpMyAdmin (XAMPP) atau: mysql -u root < database.sql
-- Model: daftar/login gratis. Setiap peminjaman buku berbayar (biaya sewa). Setelah bayar -> QR verifikasi.
CREATE DATABASE IF NOT EXISTS sipuslentera CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sipuslentera;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS qr_token;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS keanggotaan;
DROP TABLE IF EXISTS paket_keanggotaan;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS anggota;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE anggota (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode_anggota VARCHAR(20) UNIQUE,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(20),
  alamat TEXT,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Akun login. role 'admin' mengelola data; role 'user' meminjam buku atas nama anggotanya.
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','user') NOT NULL DEFAULT 'user',
  anggota_id INT UNSIGNED NULL,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (anggota_id) REFERENCES anggota(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE buku (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kategori_id INT UNSIGNED NOT NULL,
  judul VARCHAR(200) NOT NULL,
  penulis VARCHAR(120) NOT NULL,
  penerbit VARCHAR(120),
  tahun SMALLINT UNSIGNED,
  stok_total INT NOT NULL DEFAULT 1,
  stok_tersedia INT NOT NULL DEFAULT 1,
  lokasi_rak VARCHAR(30),
  kondisi ENUM('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  harga_sewa DECIMAL(12,2) NOT NULL DEFAULT 5000,
  gambar VARCHAR(255) NULL, -- nama file sampul di uploads/buku/ (NULL = belum ada gambar)
  aktif TINYINT(1) NOT NULL DEFAULT 1, -- 1 = tampil, 0 = diarsipkan (disembunyikan, riwayat tetap ada)
  FOREIGN KEY (kategori_id) REFERENCES kategori(id),
  INDEX idx_judul (judul)
) ENGINE=InnoDB;

-- Status: menunggu_bayar (stok ditahan, ada batas waktu) -> dipinjam (sudah bayar, ada QR) -> selesai | batal.
-- petugas_id = admin yang menerima pengembalian. token = isi QR verifikasi (terbit setelah bayar).
CREATE TABLE peminjaman (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  anggota_id INT UNSIGNED NOT NULL,
  buku_id INT UNSIGNED NOT NULL,
  petugas_id INT UNSIGNED NULL,
  biaya_sewa DECIMAL(12,2) NOT NULL,
  tgl_pinjam DATE NULL,
  jatuh_tempo DATE NULL,
  tgl_kembali DATE NULL,
  denda INT NOT NULL DEFAULT 0,
  status ENUM('menunggu_bayar','dipinjam','selesai','batal') NOT NULL DEFAULT 'menunggu_bayar',
  batas_bayar DATETIME NULL,
  token CHAR(32) NULL UNIQUE,
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (anggota_id) REFERENCES anggota(id),
  FOREIGN KEY (buku_id) REFERENCES buku(id),
  FOREIGN KEY (petugas_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- jenis: sewa (biaya pinjam) atau denda. metode NULL = denda belum dibayar.
-- Pembayaran sewa disimulasikan langsung berhasil begitu pengguna menekan Bayar.
CREATE TABLE pembayaran (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode_bayar VARCHAR(24) NOT NULL UNIQUE,
  anggota_id INT UNSIGNED NOT NULL,
  peminjaman_id INT UNSIGNED NOT NULL,
  jenis ENUM('sewa','denda') NOT NULL,
  metode ENUM('tunai','transfer','ewallet') NULL,
  jumlah DECIMAL(12,2) NOT NULL,
  status ENUM('belum_bayar','berhasil') NOT NULL DEFAULT 'belum_bayar',
  dibuat_pada TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dibayar_pada DATETIME NULL,
  FOREIGN KEY (anggota_id) REFERENCES anggota(id),
  FOREIGN KEY (peminjaman_id) REFERENCES peminjaman(id)
) ENGINE=InnoDB;

-- ===== Data awal. Password semua akun: admin123 =====
-- Urutan kategori menentukan id: Novel=1, Buku Pelajaran=2, Komik=3, Buku Anak=4
INSERT INTO kategori (nama) VALUES ('Novel'), ('Buku Pelajaran'), ('Komik'), ('Buku Anak');

-- 20 buku (5 per kategori). Penerbit dan tahun dikosongkan, bisa diisi lewat Kelola Buku > Edit.
-- id 1-5 Buku Pelajaran, 6-10 Buku Anak, 11-15 Komik, 16-20 Novel.
INSERT INTO buku (kategori_id, judul, penulis, penerbit, tahun, stok_total, stok_tersedia, lokasi_rak, kondisi, harga_sewa) VALUES
(2, 'Mathematics for Computer Science', 'Eric Lehman, F. Thomson Leighton & Albert Meyer', NULL, NULL, 3, 3, 'B-01', 'baik', 4000),
(2, 'Introduction to Algorithms', 'Thomas H. Cormen dkk.', NULL, NULL, 3, 3, 'B-02', 'baik', 4000),
(2, 'Campbell Biology', 'Lisa Urry dkk.', NULL, NULL, 3, 3, 'B-03', 'baik', 4000),
(2, 'University Physics', 'Hugh D. Young & Roger A. Freedman', NULL, NULL, 3, 3, 'B-04', 'baik', 4000),
(2, 'Psychology', 'David G. Myers', NULL, NULL, 3, 3, 'B-05', 'baik', 4000),

(4, 'The Little Prince', 'Antoine de Saint-Exupéry', NULL, NULL, 3, 3, 'D-01', 'baik', 2000),
(4, 'Charlotte''s Web', 'E.B. White', NULL, NULL, 3, 3, 'D-02', 'baik', 2000),
(4, 'Matilda', 'Roald Dahl', NULL, NULL, 3, 3, 'D-03', 'baik', 2000),
(4, 'The Very Hungry Caterpillar', 'Eric Carle', NULL, NULL, 3, 3, 'D-04', 'baik', 2000),
(4, 'Where the Wild Things Are', 'Maurice Sendak', NULL, NULL, 3, 3, 'D-05', 'baik', 2000),

(3, 'Watchmen', 'Alan Moore & Dave Gibbons', NULL, NULL, 3, 3, 'C-01', 'baik', 3000),
(3, 'Maus', 'Art Spiegelman', NULL, NULL, 3, 3, 'C-02', 'baik', 3000),
(3, 'Berserk', 'Kentaro Miura', NULL, NULL, 3, 3, 'C-03', 'baik', 3000),
(3, 'Monster', 'Naoki Urasawa', NULL, NULL, 3, 3, 'C-04', 'baik', 3000),
(3, 'V for Vendetta', 'Alan Moore & David Lloyd', NULL, NULL, 3, 3, 'C-05', 'baik', 3000),

(1, 'Crime and Punishment', 'Fyodor Dostoevsky', NULL, NULL, 3, 2, 'A-01', 'baik', 5000),
(1, '1984', 'George Orwell', NULL, NULL, 3, 3, 'A-02', 'baik', 5000),
(1, 'The Stranger', 'Albert Camus', NULL, NULL, 3, 3, 'A-03', 'rusak ringan', 5000),
(1, 'One Hundred Years of Solitude', 'Gabriel García Márquez', NULL, NULL, 3, 3, 'A-04', 'baik', 5000),
(1, 'The Metamorphosis', 'Franz Kafka', NULL, NULL, 3, 3, 'A-05', 'baik', 5000);

INSERT INTO anggota (kode_anggota, nama, telepon, alamat) VALUES
('LA-0001', 'Budi Santoso', '081234567801', 'Jl. Diponegoro 10, Salatiga'),
('LA-0002', 'Siti Rahayu',  '081234567802', 'Jl. Osamaliki 5, Salatiga');

INSERT INTO users (nama, email, password, role, anggota_id) VALUES
('Pemilik Lentera', 'admin@lentera.test', '$2b$10$ODEeOtefgEB9k09p6f2zKuxybHPzY8po4DZ17/btnq6q18kkYk6Lu', 'admin', NULL),
('Budi Santoso',    'user@lentera.test',  '$2b$10$ODEeOtefgEB9k09p6f2zKuxybHPzY8po4DZ17/btnq6q18kkYk6Lu', 'user',  1),
('Siti Rahayu',     'siti@lentera.test',  '$2b$10$ODEeOtefgEB9k09p6f2zKuxybHPzY8po4DZ17/btnq6q18kkYk6Lu', 'user',  2);

-- Budi: 1 pinjaman aktif yang sudah dibayar (Crime and Punishment, ada QR).
-- Siti: pinjaman Watchmen selesai terlambat dengan denda belum dibayar.
INSERT INTO peminjaman (anggota_id, buku_id, petugas_id, biaya_sewa, tgl_pinjam, jatuh_tempo, tgl_kembali, denda, status, token) VALUES
(1, 16, NULL, 5000, DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL, 0, 'dipinjam', 'd3a0b1c2d3e4f5061728394a5b6c7d8e'),
(2, 11, 1, 3000, DATE_SUB(CURDATE(), INTERVAL 14 DAY), DATE_SUB(CURDATE(), INTERVAL 7 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY), 3000, 'selesai', 'f1e2d3c4b5a60718293a4b5c6d7e8f90');

INSERT INTO pembayaran (kode_bayar, anggota_id, peminjaman_id, jenis, metode, jumlah, status, dibayar_pada) VALUES
('PAY-DEMO-0001', 1, 1, 'sewa', 'tunai', 5000, 'berhasil', DATE_SUB(NOW(), INTERVAL 2 DAY)),
('PAY-DEMO-0002', 2, 2, 'sewa', 'ewallet', 3000, 'berhasil', DATE_SUB(NOW(), INTERVAL 14 DAY));
INSERT INTO pembayaran (kode_bayar, anggota_id, peminjaman_id, jenis, metode, jumlah, status)
VALUES ('PAY-DEMO-0003', 2, 2, 'denda', NULL, 3000, 'belum_bayar');