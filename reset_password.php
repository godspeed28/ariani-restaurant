<?php
require_once __DIR__ . '/functions.php';

redirect_if_logged_in();
header('Cache-Control: no-store, must-revalidate');

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$hash = hash('sha256', $token);
$error = '';

$rows = preg_match('/^[0-9a-f]{64}$/', $token)
    ? query('SELECT id, user_id FROM password_resets WHERE token_hash = ? AND expires_at > NOW() AND used_at IS NULL LIMIT 1', 's', [$hash])
    : [];
$reset = $rows[0] ?? null;

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (!csrf_valid()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman, lalu coba lagi.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama.';
    } else {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $uid = (int) $reset['user_id'];

        $conn->begin_transaction();
        $up = $conn->prepare('UPDATE users SET password = ? WHERE id = ?');
        $up->bind_param('si', $newHash, $uid);
        $up->execute();
        $conn->query('UPDATE password_resets SET used_at = NOW() WHERE user_id = ' . $uid);
        $conn->commit();

        $_SESSION['flash_auth'] = 'Password berhasil diubah. Silakan masuk dengan password baru.';
        go(url('login.php'));
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password baru - Aryani GO</title>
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
                <h2>Buat password baru</h2>
                <p>Pilih password yang kuat dan belum pernah Anda pakai.</p>
            </div>
        </aside>

        <section class="auth-panel">
            <div class="auth-box">
                <a class="back" href="login.php"><i class="bi bi-arrow-left"></i> Kembali ke halaman masuk</a>
                <h1>Password baru</h1>
                <?php if (!$reset): ?>
                    <div class="alert" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span>Tautan tidak valid atau sudah kedaluwarsa. <a href="forgot_password.php">Minta tautan baru</a>.</span></div>
                <?php else: ?>
                    <p class="sub">Masukkan password baru untuk akun Anda.</p>
                    <?php if ($error): ?>
                        <div class="alert" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span><?= h($error); ?></span></div>
                    <?php endif; ?>
                    <form method="POST" action="reset_password.php">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="token" value="<?= h($token); ?>">
                        <div class="field">
                            <label for="password">Password baru</label>
                            <div class="control"><input type="password" id="password" name="password" minlength="6" autocomplete="new-password" required autofocus></div>
                        </div>
                        <div class="field">
                            <label for="konfirmasi">Ulangi password</label>
                            <div class="control"><input type="password" id="konfirmasi" name="konfirmasi" minlength="6" autocomplete="new-password" required></div>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan password</button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    </main>
</body>

</html>
