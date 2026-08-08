<?php
/* =====================================================================
   WARPER OFFICIAL - payment.php
   Menerima data checkout dari script.js, memvalidasi, menghitung ulang
   harga dari DATABASE (bukan dari browser), menyimpan order, lalu
   membuat transaksi ke Duitku (Create Invoice API) dan mengembalikan
   payment URL resmi Duitku ke frontend.
   ===================================================================== */

header('Content-Type: application/json');
require_once __DIR__ . '/config.php';

function respond($success, $message, $extra = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

// Hanya menerima method POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    respond(false, 'Metode tidak diizinkan.');
}

// -----------------------------------------------------------------
// 1. AMBIL & VALIDASI INPUT
// -----------------------------------------------------------------
$rawInput = file_get_contents('php://input');
$input = json_decode($rawInput, true);

if (!$input || empty($input['customer']) || empty($input['items']) || !is_array($input['items'])) {
    respond(false, 'Data tidak lengkap.');
}

$customer = $input['customer'];
$items = $input['items'];

$name = trim($customer['name'] ?? '');
$whatsapp = trim($customer['whatsapp'] ?? '');
$email = trim($customer['email'] ?? '');
$notes = trim($customer['notes'] ?? '');

// Validasi nama
if (mb_strlen($name) < 3) {
    respond(false, 'Nama lengkap minimal 3 karakter.');
}

// Validasi nomor WhatsApp (format Indonesia)
$cleanedWa = preg_replace('/[\s-]/', '', $whatsapp);
if (!preg_match('/^(0|62)8[0-9]{8,13}$/', $cleanedWa)) {
    respond(false, 'Nomor WhatsApp tidak valid.');
}

// Validasi email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Format email tidak valid.');
}

if (count($items) === 0) {
    respond(false, 'Keranjang kosong.');
}

// -----------------------------------------------------------------
// 2. AMBIL HARGA ASLI DARI DATABASE (JANGAN PERCAYA HARGA DARI BROWSER)
// -----------------------------------------------------------------
$pdo = getDbConnection();

$orderItems = [];
$subtotal = 0;

foreach ($items as $item) {
    $productId = $item['id'] ?? '';
    $qty = isset($item['qty']) ? (int) $item['qty'] : 1;

    if ($qty < 1) { $qty = 1; }
    if ($qty > MAX_QTY_PER_PRODUCT) {
        respond(false, 'Produk ini maksimal dibeli ' . MAX_QTY_PER_PRODUCT . ' unit per transaksi.');
    }

    $stmt = $pdo->prepare('SELECT id, name, price, stock, status FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([$productId]);
    $product = $stmt->fetch();

    if (!$product) {
        respond(false, 'Produk tidak ditemukan: ' . htmlspecialchars($productId));
    }
    if ($product['status'] !== 'tersedia' || (int) $product['stock'] < $qty) {
        respond(false, 'Stok produk "' . $product['name'] . '" tidak mencukupi.');
    }

    $price = (float) $product['price'];
    $subtotal += $price * $qty;

    $orderItems[] = [
        'product_id'   => $product['id'],
        'product_name' => $product['name'],
        'price'        => $price,
        'quantity'     => $qty,
    ];
}

// -----------------------------------------------------------------
// 3. HITUNG FEE/PAJAK 10% & TOTAL DI SERVER
// -----------------------------------------------------------------
$fee = round($subtotal * (FEE_PERCENT / 100));
$total = $subtotal + $fee;

if ($total <= 0) {
    respond(false, 'Total pembayaran tidak valid.');
}

// -----------------------------------------------------------------
// 4. BUAT NOMOR ORDER UNIK & SIMPAN ORDER (STATUS: PENDING)
// -----------------------------------------------------------------
$merchantOrderId = 'WO' . date('YmdHis') . rand(100, 999);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO orders (merchant_order_id, customer_name, whatsapp, email, notes, subtotal, fee, total, payment_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending")'
    );
    $stmt->execute([$merchantOrderId, $name, $cleanedWa, $email, $notes, $subtotal, $fee, $total]);
    $orderId = $pdo->lastInsertId();

    $stmtItem = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($orderItems as $oi) {
        $stmtItem->execute([$orderId, $oi['product_id'], $oi['product_name'], $oi['price'], $oi['quantity']]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    respond(false, 'Gagal menyimpan pesanan. Silakan coba lagi.');
}

// -----------------------------------------------------------------
// 5. BUAT TRANSAKSI KE DUITKU (CREATE INVOICE API)
// Referensi: https://docs.duitku.com/pop/en/  (Create Invoice)
// Header signature: SHA256(merchantCode + timestamp + apiKey)
// -----------------------------------------------------------------
$timestamp = (string) round(microtime(true) * 1000); // milidetik
$signature = hash('sha256', DUITKU_MERCHANT_CODE . $timestamp . DUITKU_API_KEY);

$itemDetails = [];
foreach ($orderItems as $oi) {
    $itemDetails[] = [
        'name'     => $oi['product_name'],
        'price'    => (int) $oi['price'],
        'quantity' => (int) $oi['quantity'],
    ];
}
// Tambahkan baris fee/pajak sebagai item terpisah agar total item = total pembayaran
$itemDetails[] = [
    'name'     => 'Fee/Pajak (' . FEE_PERCENT . '%)',
    'price'    => (int) $fee,
    'quantity' => 1,
];

$payload = [
    'paymentAmount'    => (int) $total,
    'merchantOrderId'  => $merchantOrderId,
    'productDetails'   => 'Pembayaran pesanan ' . STORE_NAME . ' #' . $merchantOrderId,
    'email'            => $email,
    'phoneNumber'      => $cleanedWa,
    'customerVaName'   => $name,
    'itemDetails'      => $itemDetails,
    'customerDetail'   => [
        'firstName'   => $name,
        'email'       => $email,
        'phoneNumber' => $cleanedWa,
    ],
    'callbackUrl'      => CALLBACK_URL,
    'returnUrl'        => RETURN_URL,
    'expiryPeriod'     => EXPIRY_PERIOD_MINUTES,
];

$jsonPayload = json_encode($payload);

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => DUITKU_CREATE_INVOICE_URL,
    CURLOPT_CUSTOMREQUEST  => 'POST',
    CURLOPT_POSTFIELDS     => $jsonPayload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'Content-Length: ' . strlen($jsonPayload),
        'x-duitku-signature: ' . $signature,
        'x-duitku-timestamp: ' . $timestamp,
        'x-duitku-merchantcode: ' . DUITKU_MERCHANT_CODE,
    ],
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    respond(false, 'Gagal menghubungi server pembayaran Duitku.');
}

$result = json_decode($response, true);

if ($httpCode === 200 && !empty($result['paymentUrl'])) {
    // Simpan reference Duitku ke order
    $stmt = $pdo->prepare('UPDATE orders SET duitku_reference = ? WHERE id = ?');
    $stmt->execute([$result['reference'], $orderId]);

    respond(true, 'Transaksi berhasil dibuat.', [
        'paymentUrl'      => $result['paymentUrl'],
        'merchantOrderId' => $merchantOrderId,
        'reference'       => $result['reference'],
    ]);
} else {
    // Tandai order gagal agar tidak menggantung sebagai pending selamanya
    $stmt = $pdo->prepare('UPDATE orders SET payment_status = "failed" WHERE id = ?');
    $stmt->execute([$orderId]);

    $errMsg = $result['statusMessage'] ?? 'Gagal membuat transaksi pembayaran Duitku.';
    respond(false, $errMsg);
}
