<?php
// Data penjualan per produk (JSON) untuk grafik dashboard. Hanya untuk admin.
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json; charset=utf-8');

$result = $conn->query("SELECT nama_produk, SUM(total_harga) AS total_harga
    FROM sales_report
    WHERE stat != 'Dibatalkan' AND status_pembayaran NOT IN ('Belum bayar', 'Kedaluwarsa')
    GROUP BY nama_produk
    ORDER BY total_harga DESC");

if (!$result) {
    http_response_code(500);
    echo json_encode(['error' => 'Gagal mengambil data penjualan.']);
    exit;
}

echo json_encode($result->fetch_all(MYSQLI_ASSOC));