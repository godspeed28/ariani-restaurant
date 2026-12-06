<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('add_ad.php');
}
csrf_verify();

$id = (int) ($_POST['id'] ?? 0);
$status = (int) (($_POST['status'] ?? 0) == 1); // 1 = aktif, 0 = nonaktif
$st = $conn->prepare("UPDATE ads SET is_active = ? WHERE id = ?");
$st->bind_param('ii', $status, $id);
$st->execute()
    ? flash_set('ok', $status ? 'Iklan diaktifkan.' : 'Iklan dinonaktifkan.')
    : flash_set('err', 'Status iklan gagal diperbarui.');
go('add_ad.php');