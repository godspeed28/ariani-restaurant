<?php
require_once __DIR__ . '/functions.php';

redirect_if_logged_in();
header('Cache-Control: no-store, must-revalidate');

$error = '';
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!csrf_valid()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman, lalu coba lagi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (throttle_blocked('forgot', 3, 3600)) {
        $error = 'Terlalu banyak permintaan. Coba lagi dalam satu jam.';
    } else {
        throttle_hit('forgot');

        $st = $conn->prepare("SELECT id, username FROM users WHERE email = ? AND role = 'user' LIMIT 1");
        $st->bind_param('s', $email);
        $st->execute();
        $user = $st->get_result()->fetch_assoc();

        if ($user) {
            // Token acak dikirim ke email; yang disimpan hanya hash-nya
            $token = bin2hex(random_bytes(32));
            $hash = hash('sha256', $token);
            $uid = (int) $user['id'];

            $conn->query('DELETE FROM password_resets WHERE user_id = ' . $uid);
            $ins = $conn->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
            $ins->bind_param('is', $uid, $hash);
            $ins->execute();

            $link = absolute_url('reset_password.php?token=' . $token);
            app_mail(
                $email,
                'Atur ulang password Aryani GO',
                "Halo {$user['username']},\n\nKlik tautan berikut untuk membuat password baru (berlaku 1 jam):\n$link\n\nJika Anda tidak meminta ini, abaikan email ini."
            );
        }
        // Pesan sama, ada atau tidak ada akunnya, agar email terdaftar tidak bocor
        $sent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa password - Aryani GO</title>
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
                <h2>Lupa password? Tenang saja</h2>
                <p>Kami kirim tautan untuk membuat password baru ke email Anda.</p>
            </div>
        </aside>

        <section class="auth-panel">
            <div class="auth-box">
                <a class="back" href="login.php"><i class="bi bi-arrow-left"></i> Kembali ke halaman masuk</a>
                <h1>Lupa password</h1>
                <p class="sub">Masukkan email akun Anda.</p>

                <?php if ($sent): ?>
                    <div class="alert ok" role="status"><i class="bi bi-check-circle-fill"></i><span>Jika email terdaftar, tautan pengaturan ulang password sudah dikirim. Periksa kotak masuk Anda.</span></div>
                <?php else: ?>
                    <?php if ($error): ?>
                        <div class="alert" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><?= h($error); ?></span></div>
                    <?php endif; ?>
                    <form method="POST" action="forgot_password.php">
                        <?= csrf_field(); ?>
                        <div class="field">
                            <label for="email">Email</label>
                            <div class="control"><input type="email" id="email" name="email" placeholder="nama@email.com" autocomplete="email" required autofocus></div>
                        </div>
                        <button type="submit" class="btn btn-primary">Kirim tautan</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>

</html>
