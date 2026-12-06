<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('add_ad.php');
}
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$old = query('SELECT image_url FROM ads WHERE id = ?', 'i', [$id])[0]['image_url'] ?? null;

$st = $conn->prepare("DELETE FROM ads WHERE id = ?");
$st->bind_param('i', $id);
if ($st->execute()) {
    remove_image($old);
    flash_set('ok', 'Iklan berhasil dihapus.');
} else {
    flash_set('err', 'Iklan gagal dihapus.');
}
go('add_ad.php');
