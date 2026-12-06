<?php
// Buat akun admin dari terminal:
//   php database/create_admin.php <username> <email> <password>
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Hanya bisa dijalankan dari terminal.');
}

require_once __DIR__ . '/../includes/bootstrap.php';

[$script, $username, $email, $password] = array_pad($argv, 4, null);

if (!$username || !$email || !$password) {
    exit("Pemakaian: php database/create_admin.php <username> <email> <password>\n");
}
if (!preg_match('/^[a-zA-Z0-9]{3,15}$/', $username) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    exit("Username 3-15 huruf/angka, email valid, password minimal 8 karakter.\n");
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$st = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, 'admin')");
$st->bind_param('sss', $username, $email, $hash);

echo $st->execute() ? "Admin '$username' berhasil dibuat.\n" : "Gagal: " . $conn->error . "\n";
