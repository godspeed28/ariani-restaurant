<?php
require_once __DIR__ . '/_layout.php';

if (isset($_POST['submit'])) {
    csrf_verify();
    $err = menu_create($_POST, $_FILES['gambar'] ?? []);
    $err ? flash_set('err', $err) : flash_set('ok', 'Menu berhasil ditambahkan.');
    go('product.php');
}

$menu = null;
admin_header('Tambah menu', 'product');
require __DIR__ . '/_product_form.php';
admin_footer();
