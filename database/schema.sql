-- Skema database Aryani GO (instalasi baru).
-- Dibuat dari kode aplikasi; bandingkan dengan database lama Anda sebelum dipakai.
-- Untuk database yang SUDAH berjalan, pakai database/migrations/001_checkout_midtrans.sql.
-- Kompatibel dengan MariaDB (XAMPP) dan MySQL 5.7+.

CREATE DATABASE IF NOT EXISTS db_resto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_resto;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(100) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('admin','user') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS menu (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    nama     VARCHAR(100) NOT NULL,
    harga    INT NOT NULL DEFAULT 0,
    gambar   VARCHAR(255) NOT NULL,
    kategori VARCHAR(30)  NOT NULL DEFAULT 'Makanan',
    stok     INT NOT NULL DEFAULT 0,
    KEY idx_menu_kategori (kategori)
) ENGINE=InnoDB;

-- Satu baris per menu dalam pesanan. Baris dengan order_code yang sama = satu pesanan.
CREATE TABLE IF NOT EXISTS sales_report (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    order_code         VARCHAR(40) NULL,
    user_id            INT NULL,
    menu_id            INT NULL,
    nama_penerima      VARCHAR(100) NOT NULL,
    telepon            VARCHAR(20)  NOT NULL,
    alamat             TEXT NOT NULL,
    nama_produk        VARCHAR(100) NOT NULL,
    kuantitas          INT NOT NULL,
    total_harga        DECIMAL(12,2) NOT NULL,          -- harga x kuantitas, tanpa ongkir
    gross_amount       INT NULL,                         -- total seluruh pesanan termasuk ongkir
    metode_pembayaran  VARCHAR(100) NOT NULL,
    stat               VARCHAR(30) NOT NULL DEFAULT 'Sedang Diproses',
    status_pembayaran  VARCHAR(30) NOT NULL DEFAULT 'Belum bayar',
    snap_token         VARCHAR(100) NULL,
    tanggal_transaksi  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delete_at          DATETIME NULL,
    KEY idx_sales_order_code (order_code),
    KEY idx_sales_user (user_id),
    KEY idx_sales_tanggal (tanggal_transaksi)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    message    TEXT NOT NULL,
    status     VARCHAR(10) NOT NULL DEFAULT 'unread',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_notif_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ads (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    title     VARCHAR(150) NOT NULL,
    content   TEXT NOT NULL,
    image_url VARCHAR(255) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    end_date  DATETIME NOT NULL
) ENGINE=InnoDB;

-- Pembatasan percobaan login/daftar/lupa password (anti brute force)
CREATE TABLE IF NOT EXISTS throttle (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    bucket     VARCHAR(40) NOT NULL,
    ip         VARCHAR(45) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY idx_throttle (bucket, ip, created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_resets (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at    DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_reset_token (token_hash),
    KEY idx_reset_user (user_id)
) ENGINE=InnoDB;

-- Admin pertama dibuat lewat: php database/create_admin.php <username> <email> <password>
