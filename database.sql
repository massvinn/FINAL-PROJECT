-- Database aplikasi peminjaman alat laboratorium
-- Import lewat phpMyAdmin (tab Import) atau jalankan di tab SQL.

CREATE DATABASE IF NOT EXISTS peminjaman_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE peminjaman_lab;

DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS alat;
DROP TABLE IF EXISTS kategori_alat;
DROP TABLE IF EXISTS laboratorium;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;

CREATE TABLE roles (
  id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  nim_nip VARCHAR(30) DEFAULT NULL,
  no_hp VARCHAR(20) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role_id TINYINT UNSIGNED NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB;

CREATE TABLE laboratorium (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  lokasi VARCHAR(100) DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE kategori_alat (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE alat (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lab_id INT UNSIGNED NOT NULL,
  kategori_id INT UNSIGNED NOT NULL,
  kode_inventaris VARCHAR(40) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  stok_total INT UNSIGNED NOT NULL DEFAULT 1,
  stok_tersedia INT UNSIGNED NOT NULL DEFAULT 1,
  kondisi ENUM('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  CONSTRAINT fk_alat_lab FOREIGN KEY (lab_id) REFERENCES laboratorium(id),
  CONSTRAINT fk_alat_kategori FOREIGN KEY (kategori_id) REFERENCES kategori_alat(id)
) ENGINE=InnoDB;

CREATE TABLE peminjaman (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  peminjam_id INT UNSIGNED NOT NULL,
  petugas_id INT UNSIGNED DEFAULT NULL,
  alat_id INT UNSIGNED NOT NULL,
  jumlah INT UNSIGNED NOT NULL DEFAULT 1,
  tgl_pengajuan TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tgl_pinjam DATE NOT NULL,
  tgl_jatuh_tempo DATE NOT NULL,
  tujuan VARCHAR(255) NOT NULL,
  status ENUM('diajukan','disetujui','ditolak','dipinjam','selesai') NOT NULL DEFAULT 'diajukan',
  tgl_kembali DATE DEFAULT NULL,
  kondisi_kembali ENUM('baik','rusak ringan','rusak berat','hilang') DEFAULT NULL,
  denda DECIMAL(10,2) NOT NULL DEFAULT 0,
  catatan VARCHAR(255) DEFAULT NULL,
  CONSTRAINT fk_pinjam_peminjam FOREIGN KEY (peminjam_id) REFERENCES users(id),
  CONSTRAINT fk_pinjam_petugas FOREIGN KEY (petugas_id) REFERENCES users(id),
  CONSTRAINT fk_pinjam_alat FOREIGN KEY (alat_id) REFERENCES alat(id)
) ENGINE=InnoDB;

INSERT INTO roles (nama) VALUES ('admin'), ('laboran'), ('peminjam');

INSERT INTO laboratorium (nama, lokasi) VALUES
  ('Lab Fisika Dasar', 'Gedung A lantai 1'),
  ('Lab Kimia', 'Gedung B lantai 1'),
  ('Lab Elektronika', 'Gedung C lantai 2');

INSERT INTO kategori_alat (nama) VALUES
  ('Alat ukur'), ('Alat gelas'), ('Elektronika'), ('Optik');

INSERT INTO alat (lab_id, kategori_id, kode_inventaris, nama, stok_total, stok_tersedia, kondisi) VALUES
  (1, 1, 'FIS-001', 'Multimeter digital', 10, 10, 'baik'),
  (1, 1, 'FIS-002', 'Jangka sorong', 15, 15, 'baik'),
  (1, 4, 'FIS-003', 'Mikroskop binokuler', 6, 6, 'baik'),
  (2, 2, 'KIM-001', 'Gelas ukur 100 ml', 20, 20, 'baik'),
  (2, 1, 'KIM-002', 'Neraca analitik', 3, 3, 'baik'),
  (2, 3, 'KIM-003', 'Hot plate stirrer', 4, 4, 'baik'),
  (3, 3, 'ELK-001', 'Osiloskop digital', 5, 5, 'baik'),
  (3, 3, 'ELK-002', 'Catu daya DC', 8, 8, 'baik');

-- Akun awal dibuat lewat install.php (password di-hash oleh PHP).
