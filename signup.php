<?php
require_once __DIR__ . '/functions.php';

redirect_if_logged_in();

header('Cache-Control: no-store, must-revalidate');

$errors = [];
$username = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman, lalu coba lagi.';
    } elseif (throttle_blocked('signup', 5, 3600)) {
        $errors[] = 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi nanti.';
    } else {
        if (!preg_match('/^[a-zA-Z0-9]{3,15}$/', $username)) {
            $errors[] = 'Username harus 3-15 karakter dan hanya berisi huruf dan angka.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $errors[] = 'Format email tidak valid.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Password minimal 6 karakter.';
        }

        if (!$errors) {
            $stmt = $conn->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
            $stmt->bind_param('ss', $username, $email);
            $stmt->execute();
            $dupU = $dupE = false;
            foreach ($stmt->get_result() as $row) {
                $dupU = $dupU || strcasecmp($row['username'], $username) === 0;
                $dupE = $dupE || strcasecmp($row['email'], $email) === 0;
            }
            if ($dupU) {
                $errors[] = 'Username sudah terdaftar. Pilih username lain.';
            }
            if ($dupE) {
                $errors[] = 'Email sudah terdaftar. Gunakan email lain.';
            }
        }

        if (!$errors) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'user')");
            $stmt->bind_param('sss', $username, $email, $hash);

            if ($stmt->execute()) {
                throttle_hit('signup');
                $_SESSION['flash_auth'] = 'Akun berhasil dibuat. Silakan masuk.';
                go(url('login.php'));
            }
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
                            <?php foreach ($errors as $msg): ?><li><?= h($msg); ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="signup.php">
                    <?= csrf_field(); ?>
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
                            <input type="password" id="password" name="password" placeholder="Buat password" minlength="6" autocomplete="new-password" required>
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