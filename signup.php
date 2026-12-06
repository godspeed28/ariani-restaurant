<?php
require 'functions.php';
session_start();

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

if (!function_exists('h')) {
    function h($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

// Fungsi untuk mendeteksi elemen HTML dalam input
function containsHtmlTags($input)
{
    return preg_match('/<.*?>/', $input);
}

$errors = [];
$username = '';
$email = '';

// Proses sign up
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (containsHtmlTags($username) || containsHtmlTags($email) || containsHtmlTags($password)) {
        $errors[] = 'Input tidak boleh mengandung elemen HTML.';
    } else {
        if (preg_match("/[^a-zA-Z0-9]/", $username)) {
            $errors[] = 'Username hanya boleh berisi huruf dan angka.';
        }
        if (strlen($username) < 3 || strlen($username) > 15) {
            $errors[] = 'Username harus 3-15 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($password === '') {
            $errors[] = 'Password tidak boleh kosong.';
        }
    }

    if (!$errors) {
        // Cek apakah username atau email sudah ada (prepared statement)
        $stmt = $conn->prepare("SELECT username, email FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        $result_check = $stmt->get_result();

        while ($row = $result_check->fetch_assoc()) {
            if ($row['username'] === $username && !in_array('Username sudah terdaftar. Pilih username lain.', $errors)) {
                $errors[] = 'Username sudah terdaftar. Pilih username lain.';
            }
            if ($row['email'] === $email && !in_array('Email sudah terdaftar. Gunakan email lain.', $errors)) {
                $errors[] = 'Email sudah terdaftar. Gunakan email lain.';
            }
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $username, $email, $hash);

        if ($stmt->execute()) {
            $_SESSION['flash_auth'] = 'Akun berhasil dibuat. Silakan masuk.';
            header('Location: login.php');
            exit();
        } else {
            $errors[] = 'Pendaftaran gagal. Coba lagi beberapa saat lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Aryani GO</title>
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
            <img src="img/bg.png" alt="">
            <a class="brand" href="post_logout.php"><img src="img/garpu.jpg" alt=""><span>Aryani GO</span></a>
            <div class="art-copy">
                <h2>Daftar sekarang, nikmati sajian kami</h2>
                <p>Satu akun untuk memesan, membayar, dan melacak pesananmu.</p>
            </div>
        </aside>

        <section class="auth-panel">
            <div class="auth-box">
                <a class="back" href="post_logout.php"><i class="bi bi-arrow-left"></i> Kembali</a>
                <h1>Buat akun</h1>
                <p class="sub">Gratis dan hanya butuh satu menit.</p>

                <?php if ($errors): ?>
                    <div class="alert" role="alert">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <ul>
                            <?php foreach ($errors as $e): ?><li><?= h($e); ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="signup.php">
                    <div class="field">
                        <label for="username">Username</label>
                        <div class="control"><input type="text" id="username" name="username" value="<?= h($username); ?>" placeholder="Contoh: aryani21" minlength="3" maxlength="15" pattern="[A-Za-z0-9]{3,15}" autocomplete="username" required autofocus></div>
                        <span class="hint">3-15 karakter, hanya huruf dan angka.</span>
                    </div>
                    <div class="field">
                        <label for="email">Email</label>
                        <div class="control"><input type="email" id="email" name="email" value="<?= h($email); ?>" placeholder="nama@email.com" autocomplete="email" required></div>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <div class="control has-btn">
                            <input type="password" id="password" name="password" placeholder="Buat password" autocomplete="new-password" required>
                            <button type="button" class="toggle-pw" aria-label="Tampilkan password" aria-pressed="false"><i class="bi bi-eye"></i></button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Buat akun</button>
                </form>

                <p class="switch">Sudah punya akun? <a href="login.php">Masuk</a></p>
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