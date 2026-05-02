-- ============================================================
--  SPK RESTOK MINIMARKET — Database MySQL
--  Import via phpMyAdmin atau jalankan di MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS spk_minimarket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE spk_minimarket;

-- ------------------------------------------------------------
-- Tabel: admin
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,          -- bcrypt hash
    nama_lengkap VARCHAR(100) NOT NULL,
    role        ENUM('admin','operator') DEFAULT 'admin',    mysql -u root -p spk_minimarket < database.sql    mysql -u root -p spk_minimarket < database.sql    mysql -u root -p spk_minimarket < database.sql    php -r "echo 'PHP working: ' . phpversion();"    php -r "echo 'PHP working: ' . phpversion();"
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default akun: username=admin | password=password
INSERT INTO admin (username, password, nama_lengkap, role) VALUES (
    'admin',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: password
    'Administrator',
    'admin'
);

-- Operator akun: username=operator | password=operator
INSERT INTO admin (username, password, nama_lengkap, role) VALUES (
    'operator',
    '$2y$10$Ht5JWnQ2M/uHuZvJZXwXZOkxFczPc9pN7F21WYvyUvPVWXYJSLj2C', -- password: operator
    'Operator',
    'operator'
);

-- Jika ingin password "admin123", jalankan ini di PHP dulu:
-- echo password_hash('admin123', PASSWORD_BCRYPT);
-- Lalu UPDATE admin SET password='<hash>' WHERE username='admin';

-- ------------------------------------------------------------
-- Tabel: kategori
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kategori (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    nama    VARCHAR(100) NOT NULL UNIQUE,
    urutan  INT DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO kategori (nama, urutan) VALUES
('Minuman', 1),
('Makanan Instan', 2),
('Snack & Camilan', 3),
('Kebutuhan Rumah Tangga', 4),
('Rokok', 5);

-- ------------------------------------------------------------
-- Tabel: produk
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS produk (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    kode            VARCHAR(10)  NOT NULL,
    nama            VARCHAR(150) NOT NULL,
    kategori_id     INT NOT NULL,
    c1_penjualan    DECIMAL(10,2) DEFAULT 0 COMMENT 'Unit terjual per hari (benefit)',
    c2_stok         DECIMAL(10,2) DEFAULT 0 COMMENT 'Stok tersisa (cost)',
    c3_margin       DECIMAL(5,2)  DEFAULT 0 COMMENT 'Margin keuntungan % (benefit)',
    c4_leadtime     DECIMAL(5,2)  DEFAULT 0 COMMENT 'Lead time supplier hari (cost)',
    c5_stockout     DECIMAL(10,2) DEFAULT 0 COMMENT 'Frekuensi stockout (benefit)',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO produk (kode, nama, kategori_id, c1_penjualan, c2_stok, c3_margin, c4_leadtime, c5_stockout) VALUES
('A1','Aqua 600ml',               1, 80, 3,  12, 1, 8),
('A2','Teh Botol 350ml',          1, 60, 12, 22, 3, 3),
('A3','Pocari Sweat 500ml',       1, 35, 7,  18, 2, 4),
('A4','Kopi Kapal Api Sachet',    1, 55, 5,  25, 2, 6),
('A1','Indomie Goreng',           2, 45, 8,  18, 2, 5),
('A2','Indomie Kuah Ayam',        2, 38, 15, 18, 2, 2),
('A3','Pop Mie Goreng',           2, 28, 20, 20, 3, 1),
('A4','Mie Sedaap Goreng',        2, 42, 6,  17, 2, 4),
('A1','Chitato 68g',              3, 30, 20, 28, 4, 1),
('A2','Taro Net 160g',            3, 22, 18, 26, 4, 1),
('A3','Biskuat Energi',           3, 25, 10, 22, 3, 2);

-- ------------------------------------------------------------
-- Tabel: bobot_kriteria
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bobot_kriteria (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    kode    VARCHAR(5)   NOT NULL UNIQUE,
    nama    VARCHAR(100) NOT NULL,
    tipe    ENUM('benefit','cost') NOT NULL,
    bobot   DECIMAL(5,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

INSERT INTO bobot_kriteria (kode, nama, tipe, bobot) VALUES
('C1', 'Tingkat Penjualan',    'benefit', 30),
('C2', 'Stok Tersisa',         'cost',    25),
('C3', 'Margin Keuntungan',    'benefit', 15),
('C4', 'Lead Time Supplier',   'cost',    15),
('C5', 'Frekuensi Stockout',   'benefit', 15);

-- ------------------------------------------------------------
-- Tabel: log_aktivitas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS log_aktivitas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT,
    aksi        VARCHAR(255) NOT NULL,
    keterangan  TEXT,
    ip_address  VARCHAR(45),
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE SET NULL
) ENGINE=InnoDB;
