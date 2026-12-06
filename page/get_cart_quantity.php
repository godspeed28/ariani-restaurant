<?php
session_start();

$total_items = 0;

if (isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $item) {
        if (is_array($item)) {
            $total_items += (int) $item['kuantitas'];
        }
    }
}

header('Content-Type: text/plain; charset=utf-8');
echo $total_items;