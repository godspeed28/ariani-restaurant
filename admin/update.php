<?php
require_once __DIR__ . '/_layout.php';

$id = (int) ($_GET['id'] ?? 0);
$found = query("SELECT * FROM menu WHERE id = $id");
$menu = $found[0] ?? null;

if (!$menu) {
    flash_set('err', 'Menu tidak ditemukan.');
    go('product.php');
}

if (isset($_POST['submit'])) {
    csrf_verify();
    ubah($_POST) > 0
        ? flash_set('ok', 'Menu berhasil diperbarui.')
        : flash_set('err', 'Menu gagal diperbarui. Tidak ada perubahan atau data tidak valid.');
    go('product.php');
}

admin_header('Edit menu', 'product');
require __DIR__ . '/_product_form.php';
admin_footer();