<?php
/** Halaman pembayaran Midtrans Snap untuk satu pesanan milik pengguna. */
require_once __DIR__ . '/../functions.php';

require_user();

$code = (string) ($_GET['order'] ?? '');
$lines = $code === '' ? [] : query(
    'SELECT * FROM sales_report WHERE order_code = ? AND user_id = ? AND delete_at IS NULL',
    'si',
    [$code, (int) $_SESSION['user_id']]
);

if (!$lines) {
    flash_set('err', 'Pesanan tidak ditemukan.');
    go('menu.php');
}

$first = $lines[0];
if ($first['stat'] === 'Dibatalkan' || $first['status_pembayaran'] !== 'Belum bayar' || strpos((string) $first['metode_pembayaran'], 'Midtrans') !== 0) {
    flash_set('info', 'Pesanan ini tidak memerlukan pembayaran lagi.');
    go('menu.php');
}
if (!midtrans_enabled() || empty($first['snap_token'])) {
    flash_set('err', 'Sesi pembayaran tidak tersedia. Batalkan pesanan lalu pesan ulang.');
    go('menu.php');
}

$total = 0;
foreach ($lines as $l) {
    $total += (float) $l['total_harga'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - Aryani GO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/jpeg" href="../img/garpu.jpg" />
    <link rel="stylesheet" href="cart.css">
</head>

<body>
    <header class="topbar">
        <div class="wrap topbar-in">
            <a class="brand" href="menu.php"><img src="../img/garpu.jpg" alt=""><span>Aryani GO</span></a>
            <a class="back" href="menu.php"><i class="bi bi-arrow-left"></i> Menu</a>
        </div>
    </header>

    <main class="wrap">
        <div class="page-head">
            <div>
                <h1>Pembayaran</h1>
                <p>Pesanan <?= h($code); ?></p>
            </div>
            <ol class="steps" aria-label="Langkah pemesanan">
                <li class="done"><span>Keranjang</span></li>
                <li class="done"><span>Detail pesanan</span></li>
                <li class="current" aria-current="step"><span>Pembayaran</span></li>
            </ol>
        </div>

        <section class="panel summary" style="max-width:520px">
            <h2>Ringkasan</h2>
            <?php foreach ($lines as $l): ?>
                <div class="sum-row"><span><?= (int) $l['kuantitas']; ?>&times; <?= h($l['nama_produk']); ?></span><b><?= rp_fmt($l['total_harga']); ?></b></div>
            <?php endforeach; ?>
            <div class="sum-row"><span>Ongkos kirim</span><b><?= rp_fmt(shipping_fee()); ?></b></div>
            <div class="sum-total"><span>Total pembayaran</span><strong><?= rp_fmt($first['gross_amount']); ?></strong></div>
            <button type="button" id="payBtn" class="btn btn-primary"><i class="bi bi-wallet2"></i> Bayar sekarang</button>
            <a href="menu.php" class="btn btn-ghost">Bayar nanti</a>
            <p class="note">Selesaikan pembayaran dalam 60 menit. Pesanan yang tidak dibayar akan dibatalkan otomatis.</p>
        </section>
    </main>

    <script src="<?= h(midtrans_snap_js()); ?>" data-client-key="<?= h(config('midtrans.client_key')); ?>"></script>
    <script>
        (function () {
            var token = <?= json_encode($first['snap_token']); ?>;
            var btn = document.getElementById('payBtn');
            function pay() {
                window.snap.pay(token, {
                    onSuccess: function () { window.location = 'menu.php?transaction_status=settlement'; },
                    onPending: function () { window.location = 'menu.php?transaction_status=pending'; },
                    onError: function () { alert('Pembayaran gagal. Silakan coba lagi.'); },
                    onClose: function () { }
                });
            }
            btn.addEventListener('click', pay);
            window.addEventListener('load', pay);
        })();
    </script>
</body>

</html>
