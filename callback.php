<?php
/* =====================================================================
   WARPER OFFICIAL - callback.php
   Menerima callback (webhook) dari Duitku setelah pelanggan melakukan
   pembayaran. Status transaksi HANYA boleh diperbarui melalui file ini,
   BUKAN melalui success.php, karena callback ini sudah diverifikasi
   dengan signature dari Duitku.
   Referensi: https://docs.duitku.com/pop/en/ (bagian Callback)
   ===================================================================== */

require_once __DIR__ . '/config.php';

// Duitku mengirim callback sebagai application/x-www-form-urlencoded (POST biasa)
$merchantCode    = $_POST['merchantCode'] ?? null;
$amount          = $_POST['amount'] ?? null;
$merchantOrderId = $_POST['merchantOrderId'] ?? null;
$productDetail   = $_POST['productDetail'] ?? null;
$resultCode      = $_POST['resultCode'] ?? null;
$reference       = $_POST['reference'] ?? null;
$signature       = $_POST['signature'] ?? null;

// -----------------------------------------------------------------
// 1. VALIDASI PARAMETER WAJIB
// -----------------------------------------------------------------
if (empty($merchantCode) || empty($amount) || empty($merchantOrderId) || empty($signature)) {
    http_response_code(400);
    die('Bad Parameter');
}

// -----------------------------------------------------------------
// 2. VERIFIKASI SIGNATURE
// Formula resmi Duitku: MD5(merchantCode + amount + merchantOrderId + apiKey)
// -----------------------------------------------------------------
$calcSignature = md5($merchantCode . $amount . $merchantOrderId . DUITKU_API_KEY);

if (!hash_equals($calcSignature, $signature)) {
    http_response_code(400);
    die('Bad Signature');
}

// Pastikan merchant code sesuai dengan konfigurasi kita
if ($merchantCode !== DUITKU_MERCHANT_CODE) {
    http_response_code(400);
    die('Invalid Merchant Code');
}

// -----------------------------------------------------------------
// 3. AMBIL ORDER DARI DATABASE & VERIFIKASI NOMINAL
// -----------------------------------------------------------------
$pdo = getDbConnection();

$stmt = $pdo->prepare('SELECT * FROM orders WHERE merchant_order_id = ? LIMIT 1');
$stmt->execute([$merchantOrderId]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    die('Order Not Found');
}

// Cegah manipulasi nominal: total di database harus sama dengan amount dari callback
if ((int) $order['total'] !== (int) $amount) {
    http_response_code(400);
    die('Amount Mismatch');
}

// -----------------------------------------------------------------
// 4. CEGAH TRANSAKSI DIPROSES DUA KALI
// -----------------------------------------------------------------
if ($order['payment_status'] === 'success') {
    // Callback duplikat, transaksi sudah pernah diproses. Balas OK saja.
    http_response_code(200);
    die('OK - Already Processed');
}

// -----------------------------------------------------------------
// 5. PERBARUI STATUS PEMBAYARAN
// resultCode: 00 = Success, 01/02 = Failed
// -----------------------------------------------------------------
$newStatus = ($resultCode === '00') ? 'success' : 'failed';

$stmt = $pdo->prepare('UPDATE orders SET payment_status = ?, duitku_reference = ? WHERE id = ?');
$stmt->execute([$newStatus, $reference, $order['id']]);

// -----------------------------------------------------------------
// 6. KURANGI STOK PRODUK HANYA JIKA PEMBAYARAN SUKSES
// -----------------------------------------------------------------
if ($newStatus === 'success') {
    $stmtItems = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
    $stmtItems->execute([$order['id']]);
    $orderItems = $stmtItems->fetchAll();

    foreach ($orderItems as $oi) {
        $stmtStock = $pdo->prepare(
            'UPDATE products SET stock = GREATEST(stock - ?, 0),
             status = CASE WHEN stock - ? <= 0 THEN "habis" ELSE status END
             WHERE id = ?'
        );
        $stmtStock->execute([$oi['quantity'], $oi['quantity'], $oi['product_id']]);
    }
}

// Duitku hanya perlu respons HTTP 200 untuk menandai callback diterima
http_response_code(200);
echo 'OK';
