<?php
require_once __DIR__ . '/_layout.php';

if (isset($_POST['submit'])) {
    csrf_verify();
    tambah($_POST) > 0
        ? flash_set('ok', 'Menu berhasil ditambahkan.')
        : flash_set('err', 'Menu gagal ditambahkan. Periksa data dan gambar.');
    go('product.php');
}

$menu = null;
admin_header('Tambah menu', 'product');
require __DIR__ . '/_product_form.php';
admin_footer();