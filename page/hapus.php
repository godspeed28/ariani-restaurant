<?php
/** Sembunyikan pesanan yang sudah selesai/dibatalkan dari riwayat pelanggan (soft delete). */
require_once __DIR__ . '/../functions.php';

require_user();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('menu.php');
}
csrf_verify();

$userId = (int) $_SESSION['user_id'];
$key = (string) ($_POST['key'] ?? '');

if (strpos($key, 'row') === 0) {
    $st = db()->prepare("UPDATE sales_report SET delete_at = NOW()
        WHERE id = ? AND user_id = ? AND (stat IN ('Selesai','Dibatalkan') OR status_pembayaran = 'Kedaluwarsa')");
    $id = (int) substr($key, 3);
    $st->bind_param('ii', $id, $userId);
} else {
    $st = db()->prepare("UPDATE sales_report SET delete_at = NOW()
        WHERE order_code = ? AND user_id = ? AND (stat IN ('Selesai','Dibatalkan') OR status_pembayaran = 'Kedaluwarsa')");
    $st->bind_param('si', $key, $userId);
}
$st->execute();

$st->affected_rows > 0
    ? flash_set('ok', 'Pesanan berhasil dihapus dari riwayat.')
    : flash_set('err', 'Pesanan gagal dihapus. Coba lagi.');

go('menu.php');
