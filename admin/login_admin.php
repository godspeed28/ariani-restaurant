<?php
require_once __DIR__ . '/../functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store, must-revalidate');

if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin_dashboard.php');
    exit();
}

$error = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Batasi percobaan: 5 kali gagal, tunggu 60 detik
    if (($_SESSION['lock_until'] ?? 0) > time()) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam satu menit.';
    } else {
        $st = $conn->prepare("SELECT id, username, email, password FROM users WHERE username = ? AND role = 'admin' LIMIT 1");
        $st->bind_param('s', $username);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();

        if ($row && password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['email'] = $row['email'];
            $_SESSION['role'] = 'admin';
            unset($_SESSION['gagal'], $_SESSION['lock_until']);
            header('Location: admin_dashboard.php');
            exit();
        }

        $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
        if ($_SESSION['gagal'] >= 5) {
            $_SESSION['lock_until'] = time() + 60;
            $_SESSION['gagal'] = 0;
        }
        $error = 'Username atau password salah.';
    }
}
function h($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Admin - Aryani GO</title>
    <link rel="shortcut icon" type="image/png" href="../img/garpu.jpg" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --ink: #1c2024; --muted: #6b7480; --line: #e3e6e3; --brand: #ff7f00; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: var(--ink); font-family: 'Plus Jakarta Sans', system-ui, sans-serif; position: relative; overflow: hidden; }
        body::before { content: ""; position: fixed; right: -120px; bottom: -160px; width: 440px; height: 440px; border-radius: 50%; border: 72px solid var(--brand); opacity: .9; }
        .card { position: relative; z-index: 1; width: 100%; max-width: 400px; background: #fff; border-radius: 20px; padding: 36px 32px; }
        .logo { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
        .logo img { width: 44px; height: 44px; border-radius: 50%; object-fit: cover; }
        .logo strong { font-size: 1.1rem; font-weight: 800; color: var(--ink); }
        h1 { font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; margin: 0 0 4px; color: var(--ink); }
        p { margin: 0 0 24px; color: var(--muted); font-size: .9rem; }
        label { display: block; font-size: .85rem; font-weight: 600; margin-bottom: 6px; color: var(--ink); }
        input { width: 100%; border: 1px solid var(--line); border-radius: 10px; padding: 11px 14px; font: inherit; font-size: .95rem; margin-bottom: 16px; }
        input:focus { outline: 2px solid var(--brand); border-color: var(--brand); }
        button { width: 100%; border: 0; border-radius: 10px; padding: 12px; background: var(--brand); color: #fff; font: inherit; font-weight: 700; font-size: .95rem; cursor: pointer; }
        button:hover { background: #e66d00; }
        button:focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
        .error { background: #fde7e7; color: #b42323; border-radius: 10px; padding: 10px 14px; font-size: .85rem; font-weight: 600; margin-bottom: 16px; }
    </style>
</head>

<body>
    <main class="card">
        <div class="logo"><img src="../img/garpu.jpg" alt="Logo Aryani GO"><strong>Aryani GO</strong></div>
        <h1>Masuk sebagai admin</h1>
        <p>Gunakan username dan password admin Anda.</p>
        <?php if ($error): ?><div class="error" role="alert"><?= h($error) ?></div><?php endif; ?>
        <form method="post" autocomplete="on">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" value="<?= h($username) ?>" autocomplete="username" required autofocus>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>
            <button type="submit">Masuk</button>
        </form>
    </main>
</body>

</html>