<?php
/* =====================================================================
   WARPER OFFICIAL - config.php
   File konfigurasi utama. Isi semua bagian bertanda "GANTI DI SINI"
   sebelum website digunakan.
   ===================================================================== */

// -----------------------------------------------------------------
// 1. KONFIGURASI DATABASE
// GANTI DI SINI sesuai data hosting/server Anda.
// -----------------------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'warper_official');
define('DB_USER', 'root');              // GANTI DI SINI - username database
define('DB_PASS', '');                  // GANTI DI SINI - password database

// -----------------------------------------------------------------
// 2. KONFIGURASI DUITKU
// Didapat dari Dashboard Duitku > Project > Integration Settings.
// GANTI DI SINI dengan Merchant Code dan API Key Anda.
// -----------------------------------------------------------------
define('DUITKU_MERCHANT_CODE', 'YOUR_DUITKU_MERCHANT_CODE'); // GANTI DI SINI
define('DUITKU_API_KEY', 'YOUR_DUITKU_API_KEY');             // GANTI DI SINI

// Environment: 'sandbox' untuk pengujian, 'production' untuk live.
// GANTI DI SINI menjadi 'production' setelah website siap dan Merchant
// Code/API Key production sudah diisi di atas.
define('DUITKU_ENV', 'sandbox');

// Base URL API Duitku otomatis menyesuaikan environment di atas.
// Sumber: dokumentasi resmi Duitku (docs.duitku.com/pop/en/).
if (DUITKU_ENV === 'production') {
    define('DUITKU_BASE_URL', 'https://api-prod.duitku.com/api/merchant');
} else {
    define('DUITKU_BASE_URL', 'https://api-sandbox.duitku.com/api/merchant');
}
define('DUITKU_CREATE_INVOICE_URL', DUITKU_BASE_URL . '/createInvoice');

// -----------------------------------------------------------------
// 3. KONFIGURASI URL WEBSITE
// GANTI DI SINI dengan domain website Anda yang sebenarnya (harus HTTPS
// saat production karena Duitku mengirim callback ke URL ini).
// -----------------------------------------------------------------
define('SITE_URL', 'https://domainanda.com'); // GANTI DI SINI, tanpa tanda "/" di akhir
define('CALLBACK_URL', SITE_URL . '/callback.php');
define('RETURN_URL', SITE_URL . '/success.php');

// -----------------------------------------------------------------
// 4. KONFIGURASI TOKO
// -----------------------------------------------------------------
define('STORE_NAME', 'WARPER OFFICIAL');
define('FEE_PERCENT', 10);        // Fee/Pajak dalam persen, harus SAMA dengan CONFIG.FEE_PERCENT di script.js
define('MAX_QTY_PER_PRODUCT', 1); // Maksimal jumlah per produk per transaksi
define('EXPIRY_PERIOD_MINUTES', 60); // Batas waktu pembayaran sebelum transaksi kedaluwarsa

// -----------------------------------------------------------------
// KONEKSI DATABASE (PDO)
// Fungsi ini dipakai oleh payment.php dan callback.php.
// -----------------------------------------------------------------
function getDbConnection() {
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        // Jangan tampilkan detail error database ke publik
        http_response_code(500);
        die(json_encode(['success' => false, 'message' => 'Koneksi database gagal.']));
    }
}
