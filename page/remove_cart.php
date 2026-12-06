<?php
require_once __DIR__ . '/../includes/bootstrap.php';

require_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id_produk = (int) ($_POST['id_produk'] ?? 0);
    unset($_SESSION['keranjang'][$id_produk]);
}

go('add_cart.php');
