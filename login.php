<?php
session_start();  // Memulai session untuk login
require 'functions.php';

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

// Cegah caching halaman login
header("Cache-Control: no-cache, must-revalidate");
header("Expires: 0");
header("Pragma: no-cache");

if (!function_exists('h')) {
    function h($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

$error = '';
$username = '';

// Pesan sukses dari halaman daftar
$info = $_SESSION['flash_auth'] ?? '';
unset($_SESSION['flash_auth']);

// Proses login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Cari user (prepared statement, aman dari SQL injection)
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND role = 'user'");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = 'user';

            header('Location: index.php');
            exit();
        }
    }

    // Pesan sengaja sama agar tidak membocorkan username mana yang terdaftar
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Aryani GO</title>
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
                <p>Masuk untuk memesan menu favoritmu dan lacak pesanan.</p>
            </div>
        </aside>

        <section class="auth-panel">
            <div class="auth-box">
                <a class="back" href="post_logout.php"><i class="bi bi-arrow-left"></i> Kembali</a>
                <h1>Masuk</h1>
                <p class="sub">Masukkan username dan password Anda.</p>

                <?php if ($info): ?>
                    <div class="alert ok" role="status"><i class="bi bi-check-circle-fill"></i><span><?= h($info); ?></span></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><?= h($error); ?></span></div>
                <?php endif; ?>

                <form method="POST" action="login.php">
                    <div class="field">
                        <label for="username">Username</label>
                        <div class="control"><input type="text" id="username" name="username" value="<?= h($username); ?>" placeholder="Username Anda" autocomplete="username" required<?= $username === '' ? ' autofocus' : ''; ?>></div>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <div class="control has-btn">
                            <input type="password" id="password" name="password" placeholder="Password Anda" autocomplete="current-password" required<?= $username !== '' ? ' autofocus' : ''; ?>>
                            <button type="button" class="toggle-pw" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Masuk</button>
                </form>

                <p class="switch">Belum punya akun? <a href="signup.php">Daftar sekarang</a></p>
            </div>
        </section>
    </main>

    <script>
        document.querySelectorAll('.toggle-pw').forEach(function (b) {
            b.addEventListener('click', function () {
                var input = b.parentElement.querySelector('input');
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                b.setAttribute('aria-pressed', show);
                b.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
                b.firstElementChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        });
    </script>
</body>

</html>