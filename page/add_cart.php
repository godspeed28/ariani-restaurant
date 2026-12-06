<?php
require_once __DIR__ . '/../functions.php';

require_user();

// Tambah produk ke keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id_produk = (int) ($_POST['id_produk'] ?? 0);
    $kuantitas = max(1, (int) ($_POST['kuantitas'] ?? 1));

    $produk = find_menu($id_produk);
    if (!$produk) {
        flash_set('err', 'Produk tidak ditemukan.');
        go('menu.php');
    }

    $stok = (int) $produk['stok'];
    if ($stok < 1) {
        flash_set('err', 'Stok ' . $produk['nama'] . ' sedang habis.');
        go('menu.php');
    }

    $keranjang = cart_get();
    $sudah_ada = (int) ($keranjang[$id_produk]['kuantitas'] ?? 0);

    // Jumlah di keranjang tidak boleh melebihi stok
    $kuantitas_baru = min($sudah_ada + $kuantitas, $stok);
    if ($sudah_ada + $kuantitas > $stok) {
        flash_set('info', 'Jumlah ' . $produk['nama'] . ' disesuaikan dengan stok yang tersedia (' . $stok . ').');
    }

    $_SESSION['keranjang'][$id_produk] = [
        'nama' => $produk['nama'],
        'harga' => $produk['harga'],
        'kuantitas' => $kuantitas_baru,
    ];

    // Cegah produk tertambah dua kali saat halaman di-refresh
    go('add_cart.php');
}

$keranjang = cart_get();
$grand_total = cart_subtotal();
$jumlah_item = cart_count();
$ongkir = shipping_fee();
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - Aryani GO</title>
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
            <a class="brand" href="menu.php">
                <img src="../img/garpu.jpg" alt="">
                <span>Aryani GO</span>
            </a>
            <a class="back" href="menu.php"><i class="bi bi-arrow-left"></i> Menu</a>
        </div>
    </header>

    <main class="wrap">
        <?php if ($flash): ?><div class="notice <?= h($flash[0]); ?>" role="status"><?= h($flash[1]); ?></div><?php endif; ?>
        <div class="page-head">
            <div>
                <h1>Keranjang</h1>
                <?php if ($jumlah_item > 0): ?>
                    <p><?= $jumlah_item; ?> item siap dipesan</p>
                <?php endif; ?>
            </div>
            <ol class="steps" aria-label="Langkah pemesanan">
                <li class="current" aria-current="step"><span>Keranjang</span></li>
                <li><span>Detail pesanan</span></li>
                <li><span>Pembayaran</span></li>
            </ol>
        </div>

        <?php if ($jumlah_item > 0): ?>
            <div class="layout">
                <section class="panel" aria-label="Isi keranjang">
                    <?php foreach ($keranjang as $id => $item):
                        if (!is_array($item)) continue;
                        $total_harga = $item['harga'] * $item['kuantitas'];
                    ?>
                        <article class="cart-row">
                            <div class="cart-info">
                                <h2 class="item-name"><?= h($item['nama']); ?></h2>
                                <p class="item-unit"><?= rp_fmt($item['harga']); ?> per porsi</p>
                            </div>
                            <div class="qty" aria-label="Jumlah <?= (int) $item['kuantitas']; ?>">&times; <?= (int) $item['kuantitas']; ?></div>
                            <div class="line-total"><?= rp_fmt($total_harga); ?></div>
                            <form method="post" action="remove_cart.php">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="id_produk" value="<?= (int) $id; ?>">
                                <button type="submit" class="remove" aria-label="Hapus <?= h($item['nama']); ?> dari keranjang">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </section>

                <aside class="panel summary" aria-label="Ringkasan belanja">
                    <h2>Ringkasan</h2>
                    <div class="sum-row"><span>Subtotal</span><b><?= rp_fmt($grand_total); ?></b></div>
                    <div class="sum-row"><span>Ongkos kirim</span><b><?= rp_fmt($ongkir); ?></b></div>
                    <div class="sum-total">
                        <span>Total</span>
                        <strong><?= rp_fmt($grand_total + $ongkir); ?></strong>
                    </div>
                    <a href="checkout.php" class="btn btn-primary"><i class="bi bi-bag-check"></i> Lanjut ke checkout</a>
                    <a href="menu.php" class="btn btn-ghost">Tambah menu lain</a>
                    <p class="note">Ongkos kirim sama untuk semua pesanan.</p>
                </aside>
            </div>
        <?php else: ?>
            <section class="panel empty" style="margin-bottom:56px">
                <div class="icon"><i class="bi bi-basket3"></i></div>
                <h2>Keranjangmu masih kosong</h2>
                <p>Pilih menu favoritmu, nanti muncul di sini.</p>
                <a href="menu.php" class="btn btn-primary">Lihat menu</a>
            </section>
        <?php endif; ?>
    </main>
</body>

</html>