CREATE DATABASE db_keuangan;
USE db_keuangan;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    is_active TINYINT(1) NOT NULL DEFAULT 1, -- Untuk mengaktifkan/menonaktifkan akun
    foto_profil VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE kategori (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    jenis ENUM('Pemasukan', 'Pengeluaran') NOT NULL,
    user_id INT NULL, 
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    kategori_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jenis ENUM('Pemasukan', 'Pengeluaran') NOT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    keterangan TEXT NULL,
    is_deleted TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE CASCADE
);

CREATE TABLE dana_darurat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    target_dana DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    dana_terkumpul DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE pengaturan_sistem (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_aplikasi VARCHAR(100) NOT NULL DEFAULT 'FinTrack',
    tema_warna VARCHAR(50) NOT NULL DEFAULT 'slate',
    target_dana_darurat_default DECIMAL(15,2) NOT NULL DEFAULT 5000000.00
);

CREATE TABLE log_aktivitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    aktivitas TEXT NOT NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT INTO users (username, password, role, is_active) VALUES 
('admin@gmail.com', '$2y$10$Qh/I/vQMg0OhKAXlcYaXjuXJhsPUyTYz22F5hu9mp0d9pHroo..tu', 'admin', 1),
('budiono@gmail.com', '$2y$10$itsHZm8V17edURF6g2afY./AXi4lmEBD5ekdbnpRsM7OudhL4.AZO', 'user', 1);

INSERT INTO kategori (nama_kategori, jenis, user_id) VALUES
('Gaji', 'Pemasukan', NULL),
('Bonus', 'Pemasukan', NULL),
('Makanan', 'Pengeluaran', NULL),
('Transportasi', 'Pengeluaran', NULL),
('Belanja', 'Pengeluaran', NULL),
('Lainnya', 'Pengeluaran', NULL),
('Lainnya', 'Pemasukan', NULL);

