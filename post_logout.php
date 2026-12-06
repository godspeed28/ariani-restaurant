<?php
require 'functions.php';
session_start();

// cek cookie
if (isset($_COOKIE['id']) && isset($_COOKIE['key'])) {
    $id = intval($_COOKIE['id']);
    $key = $_COOKIE['key'];

    // ambil username berdasarkan id (prepared statement)
    $stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    // cek cookie dan username
    if ($row && hash_equals(hash('sha256', $row['username']), (string) $key)) {
        $_SESSION['role'] = true;
    }
}

// Cegah pengguna yang sudah login mengakses halaman ini
if (isset($_SESSION['role']) && !empty($_SESSION['role'])) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
        header('Location: admin/admin_dashboard.php');
        exit();
    } else {
        header('Location: index.php');
        exit();
    }
}

// Cegah caching halaman
header("Cache-Control: no-cache, must-revalidate");
header("Expires: 0");
header("Pragma: no-cache");

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aryani GO - Selamat datang</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/jpeg" href="img/garpu.jpg" />
    <link rel="stylesheet" href="css/auth.css">
</head>

<body>
    <main class="auth">
        <aside class="auth-art">
            <img src="img/header2.jpg" alt="">
            <a class="brand" href="post_logout.php"><img src="img/garpu.jpg" alt=""><span>Aryani GO</span></a>
            <div class="art-copy">
                <h2>Hangatkan harimu di Rumah Makan Aryani</h2>
                <p>Sajian hangat dan lezat, siap diantar ke rumahmu.</p>
            </div>
        </aside>

        <section class="auth-panel">
            <div class="auth-box">
                <h1>Selamat datang!</h1>
                <p class="sub">Masuk atau buat akun untuk mulai memesan.</p>

                <div class="choices">
                    <a href="login.php" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Masuk</a>
                    <a href="signup.php" class="btn btn-ghost"><i class="bi bi-person-plus"></i> Daftar akun baru</a>
                </div>

                <p class="admin-link"><a href="admin/login_admin.php"><i class="bi bi-person-gear"></i> Masuk sebagai admin</a></p>
            </div>
        </section>
    </main>
</body>

</html>