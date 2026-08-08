-- =====================================================================
-- DATABASE: warper_official
-- Deskripsi : Struktur database untuk website WARPER OFFICIAL
-- Cara pakai: Import file ini melalui phpMyAdmin atau perintah:
--             mysql -u USER -p NAMA_DATABASE < database.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS warper_official
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE warper_official;

-- ---------------------------------------------------------------------
-- TABEL PRODUCTS
-- Menyimpan seluruh data produk. Harga di sini adalah SUMBER KEBENARAN
-- (source of truth) yang dipakai backend (payment.php) untuk menghitung
-- ulang harga. JANGAN pernah mempercayai harga yang dikirim dari browser.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
  id           VARCHAR(20)     NOT NULL PRIMARY KEY,
  name         VARCHAR(150)    NOT NULL,
  category     VARCHAR(50)     NOT NULL,
  price        DECIMAL(12,2)   NOT NULL,
  image        VARCHAR(255)    NOT NULL DEFAULT 'images/no-image.png',
  description  TEXT            NULL,
  stock        INT             NOT NULL DEFAULT 0,
  status       ENUM('tersedia','habis') NOT NULL DEFAULT 'tersedia',
  created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- TABEL ORDERS
-- Menyimpan data setiap transaksi/pesanan pelanggan.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
  id                 INT AUTO_INCREMENT PRIMARY KEY,
  merchant_order_id  VARCHAR(50)   NOT NULL UNIQUE,
  customer_name      VARCHAR(150)  NOT NULL,
  whatsapp           VARCHAR(30)   NOT NULL,
  email              VARCHAR(150)  NOT NULL,
  notes              TEXT          NULL,
  subtotal           DECIMAL(12,2) NOT NULL,
  fee                DECIMAL(12,2) NOT NULL,
  total              DECIMAL(12,2) NOT NULL,
  duitku_reference   VARCHAR(100)  NULL,
  payment_status     ENUM('pending','success','failed','expired') NOT NULL DEFAULT 'pending',
  created_at         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- TABEL ORDER_ITEMS
-- Menyimpan rincian produk pada setiap pesanan.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  order_id      INT           NOT NULL,
  product_id    VARCHAR(20)   NOT NULL,
  product_name  VARCHAR(150)  NOT NULL,
  price         DECIMAL(12,2) NOT NULL,
  quantity      INT           NOT NULL DEFAULT 1,
  CONSTRAINT fk_order_items_order
    FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- DATA CONTOH PRODUK (16 produk, 6 kategori)
-- ID produk di sini HARUS SAMA PERSIS dengan ID produk di script.js
-- supaya harga di frontend dan backend selalu sinkron.
-- ---------------------------------------------------------------------
INSERT INTO products (id, name, category, price, image, description, stock, status) VALUES
('P001', 'Gundam RX-78-2 Model Kit',        'hobi',    350000, 'images/p001.jpg', 'Model kit Gundam RX-78-2 skala 1/144, mudah dirakit tanpa lem.', 15, 'tersedia'),
('P002', 'Diecast Hot Wheels Premium',      'hobi',    150000, 'images/p002.jpg', 'Diecast premium skala 1:64 dengan detail cat original.', 20, 'tersedia'),
('P003', 'Cat Airbrush Set Hobi',           'hobi',    220000, 'images/p003.jpg', 'Set cat airbrush 6 warna untuk finishing model kit.', 10, 'tersedia'),
('P004', 'Action Figure Naruto Uzumaki',    'mainan',  275000, 'images/p004.jpg', 'Action figure Naruto Uzumaki tinggi 15cm, full articulation.', 8,  'tersedia'),
('P005', 'Mini Figure Chibi Anime',         'mainan',  85000,  'images/p005.jpg', 'Mini figure chibi karakter anime populer.', 25, 'tersedia'),
('P006', 'Puzzle 1000 Pcs Pemandangan',     'mainan',  120000, 'images/p006.jpg', 'Puzzle 1000 keping dengan gambar pemandangan alam.', 12, 'tersedia'),
('P007', 'Figure Koleksi One Piece Luffy',  'koleksi', 450000, 'images/p007.jpg', 'Figure koleksi Luffy edisi terbatas, box mulus.', 5,  'tersedia'),
('P008', 'Diecast Koleksi Mobil Klasik',    'koleksi', 320000, 'images/p008.jpg', 'Diecast mobil klasik untuk koleksi, skala 1:18.', 6,  'tersedia'),
('P009', 'Merchandise Poster Anime Set',    'koleksi', 60000,  'images/p009.jpg', 'Set poster anime resmi isi 5 lembar.', 30, 'tersedia'),
('P010', 'Keychain Aksesoris Gaming',       'aksesoris', 35000, 'images/p010.jpg', 'Gantungan kunci akrilik tema gaming.', 40, 'tersedia'),
('P011', 'Voucher Mobile Legends 500 Diamond', 'voucher', 125000, 'images/p011.jpg', 'Top up 500 Diamond Mobile Legends, proses otomatis.', 999, 'tersedia'),
('P012', 'Voucher Free Fire 720 Diamond',   'voucher', 110000, 'images/p012.jpg', 'Top up 720 Diamond Free Fire, proses otomatis.', 999, 'tersedia'),
('P013', 'Voucher PUBG Mobile 660 UC',      'voucher', 150000, 'images/p013.jpg', 'Top up 660 UC PUBG Mobile, proses otomatis.', 999, 'tersedia'),
('P014', 'Voucher Valorant Points 1000 VP', 'voucher', 145000, 'images/p014.jpg', 'Top up 1000 Valorant Points, proses otomatis.', 999, 'tersedia'),
('P015', 'Voucher Roblox 800 Robux',        'voucher', 135000, 'images/p015.jpg', 'Top up 800 Robux, proses otomatis.', 999, 'tersedia'),
('P016', 'Steam Wallet Code Rp100.000',     'digital', 100000, 'images/p016.jpg', 'Kode Steam Wallet senilai Rp100.000.', 999, 'tersedia');
