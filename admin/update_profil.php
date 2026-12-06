<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('profil.php');
}
csrf_verify();

$username = trim($_POST['username'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? ''; // tidak di-strip: karakter apa pun boleh dipakai di password

// Ambil id admin yang sedang login
$st = $conn->prepare("SELECT id FROM users WHERE username = ? AND role = 'admin'");
$st->bind_param('s', $_SESSION['username']);
$st->execute();
$me = $st->get_result()->fetch_assoc();
if (!$me) {
    go('../post_logout.php');
}
$id = (int) $me['id'];

$error = null;
if (!preg_match('/^[a-zA-Z0-9]{3,15}$/', $username)) {
    $error = 'Nama harus 3-15 karakter dan hanya berisi huruf dan angka.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $error = 'Email tidak valid.';
} elseif ($password !== '' && strlen($password) < 6) {
    $error = 'Password baru minimal 6 karakter.';
} else {
    $st = $conn->prepare("SELECT username FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1");
    $st->bind_param('ssi', $username, $email, $id);
    $st->execute();
    if ($dup = $st->get_result()->fetch_assoc()) {
        $error = ($dup['username'] === $username) ? 'Nama sudah dipakai akun lain.' : 'Email sudah dipakai akun lain.';
    }
}

if ($error) {
    flash_set('err', $error);
    go('profil.php');
}

if ($password !== '') {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $st = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ? WHERE id = ?");
    $st->bind_param('sssi', $username, $email, $hash, $id);
} else {
    $st = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
    $st->bind_param('ssi', $username, $email, $id);
}

if ($st->execute()) {
    $_SESSION['username'] = $username;
    $_SESSION['email'] = $email;
    flash_set('ok', 'Profil berhasil diperbarui.');
} else {
    flash_set('err', 'Profil gagal diperbarui.');
}
go('profil.php');