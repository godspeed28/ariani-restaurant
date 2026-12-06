<?php

session_start();

require '../functions.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
    header('Location: ../post_logout.php');
    exit();
}

$id = intval($_GET['id'] ?? 0);
$berhasil = false;

if ($id > 0) {
    // Pastikan pesanan ini milik pengguna yang sedang login
    $milik_sendiri = true;
    if (isset($_SESSION['user_id'])) {
        $stmt = $conn->prepare("SELECT id FROM sales_report WHERE id = ? AND user_id = ?");
        $stmt->bind_param('ii', $id, $_SESSION['user_id']);
        $stmt->execute();
        $milik_sendiri = $stmt->get_result()->num_rows > 0;
    }

    if ($milik_sendiri && hapus_pesan($id) > 0) {
        $berhasil = true;
    }
}

// Pesan ditampilkan sebagai notifikasi di menu.php
$_SESSION['flash'] = $berhasil
    ? ['type' => 'ok', 'msg' => 'Pesanan berhasil dihapus dari riwayat.']
    : ['type' => 'bad', 'msg' => 'Pesanan gagal dihapus. Coba lagi.'];

header('Location: menu.php');
exit;