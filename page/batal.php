<?php
/** Pelanggan membatalkan pesanan yang belum dibayar dan belum diproses. */
require_once __DIR__ . '/../functions.php';

require_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('menu.php');
}
csrf_verify();

$userId = (int) $_SESSION['user_id'];
$key = (string) ($_POST['key'] ?? '');

if (strpos($key, 'row') === 0) {
    $lines = query('SELECT id, stat, status_pembayaran, metode_pembayaran, order_code FROM sales_report WHERE id = ? AND user_id = ?', 'ii', [(int) substr($key, 3), $userId]);
} else {
    $lines = query('SELECT id, stat, status_pembayaran, metode_pembayaran, order_code FROM sales_report WHERE order_code = ? AND user_id = ?', 'si', [$key, $userId]);
}

if (!$lines) {
    flash_set('err', 'Pesanan tidak ditemukan.');
    go('menu.php');
}

$boleh = true;
foreach ($lines as $l) {
    if ($l['stat'] !== 'Sedang Diproses' || $l['status_pembayaran'] !== 'Belum bayar') {
        $boleh = false;
    }
}
if (!$boleh) {
    flash_set('err', 'Pesanan ini sudah tidak bisa dibatalkan. Hubungi kami untuk bantuan.');
    go('menu.php');
}

$err = order_cancel(array_column($lines, 'id'), 'Kedaluwarsa');
if ($err) {
    flash_set('err', $err);
    go('menu.php');
}

$first = $lines[0];
if (!empty($first['order_code']) && strpos((string) $first['metode_pembayaran'], 'Midtrans') === 0) {
    midtrans_cancel($first['order_code']); // supaya tidak bisa dibayar setelah dibatalkan
}
notify_admin('Pesanan ' . ($first['order_code'] ?: '#' . $first['id']) . ' dibatalkan oleh pelanggan.');

flash_set('ok', 'Pesanan dibatalkan.');
go('menu.php');
