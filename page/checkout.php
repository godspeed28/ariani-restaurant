<?php

require '../functions.php';

session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
    header('Location: ../post_logout.php');
    exit();
}

if (empty($_SESSION['keranjang'])) {
    echo "<script>alert('Keranjang belanja kosong.'); window.location.href = 'menu.php';</script>";
    exit;
}

function rp_fmt($angka)
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "db_resto";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$keranjang = $_SESSION['keranjang'];
$stok_kurang = [];

// Periksa stok produk
foreach ($keranjang as $id_produk => $item) {
    $sql = "SELECT stok FROM menu WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id_produk);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $produk = $result->fetch_assoc();
        $stok_tersedia = intval($produk['stok']);

        if ($item['kuantitas'] > $stok_tersedia) {
            $stok_kurang[] = [
                'nama' => $item['nama'],
                'kuantitas_diminta' => $item['kuantitas'],
                'stok_tersedia' => $stok_tersedia,
            ];
        }
    }
}

if (!empty($stok_kurang)) {
    unset($_SESSION['keranjang']);
    echo "<script>alert('Beberapa produk melebihi stok yang tersedia. Mohon periksa kembali.');
    window.location.href = 'menu.php';</script>";
    $conn->close();
    exit;
}

// Ambil harga terbaru dari database untuk setiap item
$rows = [];
$total = 0;
$jumlah_item = 0;

foreach ($keranjang as $id_produk => $item) {
    $sql = "SELECT * FROM menu WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id_produk);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $produk = $result->fetch_assoc();
        $harga_produk = (float) $produk['harga'];
        $kuantitas = (int) $item['kuantitas'];
        $total_harga = $harga_produk * $kuantitas;
        $total += $total_harga;
        $jumlah_item += $kuantitas;

        $rows[] = [
            'nama' => htmlspecialchars($produk['nama']),
            'harga' => $harga_produk,
            'kuantitas' => $kuantitas,
            'total' => $total_harga,
        ];
    }
}

if (empty($rows)) {
    echo "<script>alert('Produk di keranjang sudah tidak tersedia.'); window.location.href = 'menu.php';</script>";
    $conn->close();
    exit;
}

$ongkir = 7000;
$total_semua = $total + $ongkir;
$_SESSION['total_pembayaran'] = $total_semua;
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
                <fieldset class="fsec">
                    <legend>Penerima</legend>
                    <div class="field">
                        <label for="nama_penerima">Nama penerima</label>
                        <input type="text" id="nama_penerima" name="nama_penerima" placeholder="Nama lengkap" autocomplete="name" required>
                    </div>
                    <div class="field">
                        <label for="telepon">Nomor telepon</label>
                        <input type="tel" id="telepon" name="telepon" placeholder="08xxxxxxxxxx" inputmode="tel" autocomplete="tel" required>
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
                            <input type="radio" id="pay_cod" name="metode_pembayaran" value="COD" required>
                            <label class="opt" for="pay_cod">
                                <i class="bi bi-cash-coin"></i>
                                <strong>Bayar di tempat (COD)</strong>
                                <span>Bayar tunai saat pesanan tiba.</span>
                            </label>
                        </div>
                        <div class="pay">
                            <input type="radio" id="pay_midtrans" name="metode_pembayaran" value="Midtrans(E-Wallet, Kartu Kredit/Debit, Transfer Bank, QRIS)">
                            <label class="opt" for="pay_midtrans">
                                <i class="bi bi-phone"></i>
                                <strong>Pembayaran fleksibel</strong>
                                <span>E-wallet, kartu, transfer bank, atau QRIS.</span>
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
<?php
$conn->close();
?>