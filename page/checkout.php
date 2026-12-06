<?php
require_once __DIR__ . '/../functions.php';

require_user();

$keranjang = cart_get();
if (!$keranjang) {
    flash_set('info', 'Keranjang belanja kosong.');
    go('menu.php');
}

// Harga dan stok selalu diambil ulang dari database, bukan dari sesi
$rows = [];
$total = 0;
$jumlah_item = 0;
$masalah = [];

foreach ($keranjang as $id_produk => $item) {
    $produk = find_menu($id_produk);
    if (!$produk) {
        $masalah[] = $item['nama'] . ' sudah tidak tersedia.';
        continue;
    }
    $kuantitas = (int) $item['kuantitas'];
    if ($kuantitas > (int) $produk['stok']) {
        $masalah[] = $produk['nama'] . ': stok tersisa ' . (int) $produk['stok'] . ', di keranjang ' . $kuantitas . '.';
        continue;
    }
    $harga_produk = (float) $produk['harga'];
    $total_harga = $harga_produk * $kuantitas;
    $total += $total_harga;
    $jumlah_item += $kuantitas;
    $rows[] = ['nama' => $produk['nama'], 'harga' => $harga_produk, 'kuantitas' => $kuantitas, 'total' => $total_harga];
}

if ($masalah) {
    flash_set('err', 'Periksa keranjang Anda. ' . implode(' ', $masalah));
    go('add_cart.php');
}

$ongkir = shipping_fee();
$total_semua = $total + $ongkir;
$flash = flash_get();
$pakai_midtrans = midtrans_enabled();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Aryani GO</title>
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
            <a class="back" href="add_cart.php"><i class="bi bi-arrow-left"></i> Keranjang</a>
        </div>
    </header>

    <main class="wrap">
        <?php if ($flash): ?><div class="notice <?= h($flash[0]); ?>" role="status"><?= h($flash[1]); ?></div><?php endif; ?>
        <div class="page-head">
            <div>
                <h1>Checkout</h1>
                <p>Isi data pengiriman, lalu pilih cara bayar.</p>
            </div>
            <ol class="steps" aria-label="Langkah pemesanan">
                <li class="done"><span>Keranjang</span></li>
                <li class="current" aria-current="step"><span>Detail pesanan</span></li>
                <li><span>Pembayaran</span></li>
            </ol>
        </div>

        <div class="layout">
            <form action="proses_checkout.php" method="POST" class="panel form-panel" id="formCheckout">
                <?= csrf_field(); ?>
                <fieldset class="fsec">
                    <legend>Penerima</legend>
                    <div class="field">
                        <label for="nama_penerima">Nama penerima</label>
                        <input type="text" id="nama_penerima" name="nama_penerima" placeholder="Nama lengkap" autocomplete="name" required>
                    </div>
                    <div class="field">
                        <label for="telepon">Nomor telepon</label>
                        <input type="tel" id="telepon" name="telepon" placeholder="08xxxxxxxxxx" inputmode="tel" pattern="[0-9+ \-]{9,16}" autocomplete="tel" required>
                    </div>
                </fieldset>

                <fieldset class="fsec">
                    <legend>Alamat pengiriman</legend>
                    <div class="field">
                        <label for="alamat">Alamat lengkap</label>
                        <textarea id="alamat" name="alamat" rows="4" placeholder="Jalan, nomor rumah, RT/RW, patokan" autocomplete="street-address" required></textarea>
                    </div>
                </fieldset>

                <fieldset class="fsec">
                    <legend>Metode pembayaran</legend>
                    <div class="pay-grid">
                        <div class="pay">
                            <input type="radio" id="pay_cod" name="metode_pembayaran" value="cod" required>
                            <label class="opt" for="pay_cod">
                                <i class="bi bi-cash-coin"></i>
                                <strong>Bayar di tempat (COD)</strong>
                                <span>Bayar tunai saat pesanan tiba.</span>
                            </label>
                        </div>
                        <div class="pay">
                            <input type="radio" id="pay_midtrans" name="metode_pembayaran" value="midtrans"<?= $pakai_midtrans ? '' : ' disabled'; ?>>
                            <label class="opt" for="pay_midtrans">
                                <i class="bi bi-phone"></i>
                                <strong>Pembayaran fleksibel</strong>
                                <span><?= $pakai_midtrans ? 'E-wallet, kartu, transfer bank, atau QRIS.' : 'Belum diaktifkan oleh restoran.'; ?></span>
                            </label>
                        </div>
                    </div>
                </fieldset>

                <button id="bayarButton" type="submit" class="btn btn-primary">
                    <i class="bi bi-check2-circle"></i> Konfirmasi pembelian
                </button>
            </form>

            <aside class="receipt-wrap" aria-label="Rincian pesanan">
                <div class="receipt">
                    <div class="r-head">
                        <img src="../img/garpu.jpg" alt="">
                        <div>
                            <b>Aryani GO</b>
                            <small>Rincian pesanan, <?= $jumlah_item; ?> item</small>
                        </div>
                    </div>

                    <ul class="r-items">
                        <?php foreach ($rows as $r): ?>
                            <li>
                                <span class="n"><?= $r['kuantitas']; ?>&times; <?= $r['nama']; ?></span>
                                <span class="p"><?= rp_fmt($r['total']); ?></span>
                                <?php if ($r['kuantitas'] > 1): ?>
                                    <span class="u"><?= rp_fmt($r['harga']); ?> per porsi</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div class="r-sum">
                        <div class="sum-row"><span>Subtotal</span><b><?= rp_fmt($total); ?></b></div>
                        <div class="sum-row"><span>Biaya pengiriman</span><b><?= rp_fmt($ongkir); ?></b></div>
                        <div class="sum-total">
                            <span>Total pembayaran</span>
                            <strong><?= rp_fmt($total_semua); ?></strong>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <p class="foot"><i class="bi bi-emoji-smile-fill"></i>Terima kasih telah berbelanja di Aryani GO</p>

    <script>
        // Cegah pesanan terkirim dua kali jika tombol ditekan berulang
        (function () {
            var form = document.getElementById('formCheckout');
            var btn = document.getElementById('bayarButton');
            var label = btn.innerHTML;
            form.addEventListener('submit', function () {
                setTimeout(function () {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Memproses pesanan...';
                }, 0);
            });
            window.addEventListener('pageshow', function (e) {
                if (e.persisted) { btn.disabled = false; btn.innerHTML = label; }
            });
        })();
    </script>
</body>

</html>
