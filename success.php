<?php
/* =====================================================================
   WARPER OFFICIAL - success.php
   Halaman ini dituju setelah pengguna menyelesaikan/membatalkan
   pembayaran di halaman Duitku (returnUrl).
   PENTING: Status pembayaran yang ditampilkan di sini HANYA dibaca dari
   DATABASE (yang diperbarui oleh callback.php), BUKAN dari parameter
   URL. Parameter URL (resultCode) bisa diubah manual oleh pengguna,
   jadi tidak boleh dijadikan acuan status pembayaran yang sebenarnya.
   ===================================================================== */

require_once __DIR__ . '/config.php';

$merchantOrderId = $_GET['merchantOrderId'] ?? '';
$order = null;
$items = [];

if ($merchantOrderId !== '') {
    $pdo = getDbConnection();

    $stmt = $pdo->prepare('SELECT * FROM orders WHERE merchant_order_id = ? LIMIT 1');
    $stmt->execute([$merchantOrderId]);
    $order = $stmt->fetch();

    if ($order) {
        $stmtItems = $pdo->prepare('SELECT product_name, price, quantity FROM order_items WHERE order_id = ?');
        $stmtItems->execute([$order['id']]);
        $items = $stmtItems->fetchAll();
    }
}

function rupiah($angka) {
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

$statusLabel = 'Menunggu Pembayaran';
$statusClass = 'pending';
if ($order) {
    if ($order['payment_status'] === 'success') {
        $statusLabel = 'Pembayaran Berhasil';
        $statusClass = 'success';
    } elseif ($order['payment_status'] === 'failed') {
        $statusLabel = 'Pembayaran Gagal';
        $statusClass = 'failed';
    } elseif ($order['payment_status'] === 'expired') {
        $statusLabel = 'Pembayaran Kedaluwarsa';
        $statusClass = 'failed';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Status Pembayaran - WARPER OFFICIAL</title>
<link rel="stylesheet" href="style.css">
<style>
  .status-page{ max-width: 560px; margin: 60px auto; padding: 0 20px; text-align:center; }
  .status-badge{ display:inline-block; padding: 10px 24px; border-radius: 999px; font-weight:700; margin-bottom: 20px; }
  .status-badge.success{ background: rgba(46,204,113,0.15); color:#2ecc71; }
  .status-badge.pending{ background: rgba(255,193,7,0.15); color:#ffc107; }
  .status-badge.failed{ background: rgba(255,91,91,0.15); color:#ff5b5b; }
  .status-box{ background: var(--color-surface); border:1px solid var(--color-border); border-radius: var(--radius); padding: 24px; text-align:left; margin-bottom: 24px; }
  .status-box p{ margin-bottom: 10px; font-size: 0.95rem; }
  .status-box .order-table{ width:100%; margin-top: 12px; }
</style>
</head>
<body>
<div class="status-page">
  <span class="status-badge <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>

  <?php if ($order): ?>
    <div class="status-box">
      <p><strong>Nomor Transaksi:</strong> <?php echo htmlspecialchars($order['merchant_order_id']); ?></p>
      <p><strong>Nama Pelanggan:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
      <p><strong>Total Pembayaran:</strong> <?php echo rupiah($order['total']); ?></p>
      <p><strong>Status:</strong> <?php echo $statusLabel; ?></p>

      <?php if (count($items) > 0): ?>
        <table class="order-table">
          <thead><tr><th>Produk</th><th>Harga</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?php echo htmlspecialchars($it['product_name']); ?> x<?php echo (int) $it['quantity']; ?></td>
                <td><?php echo rupiah($it['price'] * $it['quantity']); ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <?php if ($order['payment_status'] === 'pending'): ?>
      <p style="color:var(--color-text-muted); margin-bottom:20px;">
        Status pembayaran belum final. Halaman ini akan menampilkan status terbaru
        setelah Duitku mengonfirmasi pembayaran ke server kami.
      </p>
    <?php endif; ?>
  <?php else: ?>
    <p style="color:var(--color-text-muted); margin-bottom:24px;">
      Data transaksi tidak ditemukan.
    </p>
  <?php endif; ?>

  <a href="index.html" class="btn btn-primary">Kembali ke Beranda</a>
</div>
</body>
</html>
