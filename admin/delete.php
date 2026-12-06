<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('product.php');
}
csrf_verify();

menu_delete((int) ($_POST['id'] ?? 0))
    ? flash_set('ok', 'Menu berhasil dihapus.')
    : flash_set('err', 'Menu gagal dihapus.');
go('product.php');
