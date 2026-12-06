<?php
require_once __DIR__ . '/_layout.php';

$id = (int) ($_GET['id'] ?? 0);
$menu = find_menu($id);

if (!$menu) {
    flash_set('err', 'Menu tidak ditemukan.');
    go('product.php');
}

if (isset($_POST['submit'])) {
    csrf_verify();
    $err = menu_update($id, $_POST, $_FILES['gambar'] ?? []);
    $err ? flash_set('err', $err) : flash_set('ok', 'Menu berhasil diperbarui.');
    go('product.php');
}

admin_header('Edit menu', 'product');
require __DIR__ . '/_product_form.php';
admin_footer();
