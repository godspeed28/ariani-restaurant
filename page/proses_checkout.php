<?php
/**
 * Memproses form checkout: validasi, buat pesanan (stok dikunci dan dikurangi
 * dalam satu transaksi), lalu arahkan ke COD atau ke pembayaran Midtrans.
 */
require_once __DIR__ . '/../functions.php';

require_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('checkout.php');
}
csrf_verify();

$keranjang = cart_get();
if (!$keranjang) {
    flash_set('info', 'Keranjang belanja kosong.');
    go('menu.php');
}

$nama = trim((string) ($_POST['nama_penerima'] ?? ''));
$telepon = preg_replace('/[\s\-]/', '', (string) ($_POST['telepon'] ?? ''));
$alamat = trim((string) ($_POST['alamat'] ?? ''));
$pilihan = (string) ($_POST['metode_pembayaran'] ?? '');

$error = null;
if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) {
    $error = 'Nama penerima harus 2-100 karakter.';
} elseif (!preg_match('/^(\+62|62|0)8[0-9]{7,12}$/', $telepon)) {
    $error = 'Nomor telepon tidak valid. Contoh: 081234567890.';
} elseif (mb_strlen($alamat) < 10 || mb_strlen($alamat) > 500) {
    $error = 'Alamat harus diisi lengkap (10-500 karakter).';
} elseif (!in_array($pilihan, ['cod', 'midtrans'], true)) {
    $error = 'Pilih metode pembayaran.';
} elseif ($pilihan === 'midtrans' && !midtrans_enabled()) {
    $error = 'Pembayaran online belum tersedia. Silakan pilih COD.';
}

if ($error) {
    flash_set('err', $error);
    go('checkout.php');
}

$metode = $pilihan === 'cod' ? PAY_COD : PAY_MIDTRANS;
$buyer = ['nama' => $nama, 'telepon' => $telepon, 'alamat' => $alamat];

try {
    $order = order_create((int) $_SESSION['user_id'], $keranjang, $buyer, $metode);
} catch (OrderException $ex) {
    flash_set('err', $ex->getMessage());
    go('add_cart.php');
} catch (Throwable $ex) {
    app_log('error.log', 'checkout gagal: ' . $ex->getMessage());
    flash_set('err', 'Pesanan gagal diproses. Silakan coba lagi.');
    go('checkout.php');
}

// Pesanan sudah tercatat: kosongkan keranjang agar tidak terkirim dua kali
unset($_SESSION['keranjang']);

if ($pilihan === 'cod') {
    flash_set('ok', 'Pesanan ' . $order['code'] . ' diterima. Siapkan uang tunai saat pesanan tiba.');
    go('menu.php');
}

try {
    midtrans_create_snap($order['code'], $order['gross'], $order['items'], $buyer);
} catch (Throwable $ex) {
    // Midtrans tidak bisa dihubungi: batalkan pesanan agar stok kembali
    order_cancel(order_ids_by_code($order['code']), 'Kedaluwarsa');
    $_SESSION['keranjang'] = $keranjang; // kembalikan keranjang agar pelanggan tidak mengulang dari awal
    flash_set('err', 'Pembayaran online sedang bermasalah. Pesanan dibatalkan, silakan coba lagi atau pilih COD.');
    go('add_cart.php');
}

go('bayar.php?order=' . urlencode($order['code']));
