-- Migrasi untuk database db_resto yang SUDAH ada.
-- Cadangkan database dulu (mysqldump db_resto > backup.sql).
-- Memakai "ADD COLUMN IF NOT EXISTS": didukung MariaDB (XAMPP). Di MySQL biasa,
-- hapus "IF NOT EXISTS" dan jalankan satu per satu, lewati kolom yang sudah ada.

USE db_resto;

ALTER TABLE sales_report
    ADD COLUMN IF NOT EXISTS order_code   VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS menu_id      INT NULL,
    ADD COLUMN IF NOT EXISTS gross_amount INT NULL,
    ADD COLUMN IF NOT EXISTS snap_token   VARCHAR(100) NULL;

ALTER TABLE sales_report ADD INDEX idx_sales_order_code (order_code);

-- Isi menu_id untuk pesanan lama berdasarkan nama menu, supaya pembatalan bisa mengembalikan stok
UPDATE sales_report s
JOIN menu m ON m.nama = s.nama_produk
SET s.menu_id = m.id
WHERE s.menu_id IS NULL;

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
