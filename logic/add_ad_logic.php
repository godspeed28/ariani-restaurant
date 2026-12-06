<?php
require_once __DIR__ . '/../functions.php';

/** @return string|null pesan hasil (untuk flash), atau null jika bukan POST */
function handleAdSubmission($conn)
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return null;
    }

    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $ts = strtotime($_POST['end_date'] ?? '');

    if ($title === '' || $content === '' || !$ts) {
        return 'Semua field harus diisi.';
    }
    $end_date = date('Y-m-d H:i:s', $ts);

    $imageUrl = null;
    if (!empty($_FILES['image']['name'])) {
        [$imageUrl, $err] = save_uploaded_image($_FILES['image'], 5 * 1024 * 1024);
        if ($err) {
            return $err;
        }
    }

    $st = $conn->prepare('INSERT INTO ads (title, content, image_url, end_date) VALUES (?, ?, ?, ?)');
    $st->bind_param('ssss', $title, $content, $imageUrl, $end_date);
    if ($st->execute()) {
        return 'Iklan berhasil ditambahkan!';
    }
    remove_image($imageUrl);
    return 'Gagal menambahkan iklan.';
}
