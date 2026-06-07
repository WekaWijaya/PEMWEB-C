CREATE DATABASE IF NOT EXISTS db_antrian_layanan;
USE db_antrian_layanan;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS layanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_layanan VARCHAR(100) NOT NULL,
    deskripsi TEXT NOT NULL,
    durasi_menit INT NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS antrian (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    layanan_id INT NOT NULL,
    nomor_antrian VARCHAR(30) NOT NULL UNIQUE,
    keluhan TEXT NOT NULL,
    status ENUM('Menunggu', 'Diproses', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Menunggu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_antrian_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_antrian_layanan FOREIGN KEY (layanan_id) REFERENCES layanan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO users (nama, username, password, role)
VALUES
('Administrator', 'admin', '$2y$10$oZYkQIKT7nqGWBdZ2eOzSOcZZVbXQDy67SkHaiIVOvaXM/MBF8do2', 'admin'),
('User Demo', 'user', '$2y$10$T9EgL9b/mhQEfbPA99Xef.wrzhSzPeLon/77q5GmJ.RebQIyT4nZm', 'user');

INSERT INTO layanan (nama_layanan, deskripsi, durasi_menit, aktif)
VALUES
('Pendaftaran Baru', 'Layanan untuk pendaftaran antrian baru', 10, 1),
('Konsultasi', 'Layanan konsultasi dengan petugas', 15, 1),
('Pengambilan Dokumen', 'Layanan pengambilan dokumen atau berkas', 5, 1);