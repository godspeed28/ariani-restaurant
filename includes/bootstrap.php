<?php
/**
 * Titik masuk tunggal untuk semua halaman:
 * konfigurasi, session, koneksi database, dan fungsi bantu umum.
 * Aman di-include berkali-kali.
 */

if (defined('APP_BOOTSTRAPPED')) {
    return;
}
define('APP_BOOTSTRAPPED', true);
define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/config.php';

date_default_timezone_set('Asia/Jakarta');

if (config('env') === 'production') {
    ini_set('display_errors', '0');
}

/* ---------- Session ---------- */

if (!defined('APP_NO_SESSION') && session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/* ---------- Database ---------- */

function db(): mysqli
{
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $conn = @new mysqli(
            config('db.host'),
            config('db.user'),
            config('db.pass'),
            config('db.name')
        );
        if ($conn->connect_errno) {
            http_response_code(500);
            exit('Tidak dapat terhubung ke database. Periksa pengaturan di config/config.php.');
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

// Kode lama memakai variabel global $conn; tetap disediakan.
$conn = db();
$GLOBALS['conn'] = $conn;

/* ---------- Helper umum ---------- */

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

// Alias untuk halaman pelanggan
function h($v): string
{
    return e($v);
}

function rupiah($n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

// Format tanpa spasi, dipakai di halaman pelanggan
function rp_fmt($n): string
{
    return 'Rp' . number_format((float) $n, 0, ',', '.');
}

function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $cfg = config('base_path');
    if ($cfg !== null) {
        return $base = rtrim((string) $cfg, '/');
    }
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    $root = str_replace('\\', '/', ROOT_PATH);
    $base = ($docRoot !== '' && strpos($root, $docRoot) === 0) ? substr($root, strlen($docRoot)) : '';
    return $base;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function absolute_url(string $path = ''): string
{
    $root = rtrim((string) config('base_url'), '/');
    if ($root === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $root = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return $root . '/' . ltrim($path, '/');
}

function go(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_valid(): bool
{
    return hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''));
}

function csrf_verify(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman, lalu coba lagi.');
    }
}

/* ---------- Flash message ---------- */
// Bentuk: ['type' => 'ok'|'err'|'info', 'msg' => '...']

function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'] = [$type, $msg];
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($f) ? $f : null;
}

/* ---------- Autentikasi ---------- */

function require_user(): void
{
    if (($_SESSION['role'] ?? '') !== 'user' || empty($_SESSION['user_id'])) {
        go(url('post_logout.php'));
    }
}

function require_admin(): void
{
    if (($_SESSION['role'] ?? '') !== 'admin') {
        go(url('post_logout.php'));
    }
}

function redirect_if_logged_in(): void
{
    $role = $_SESSION['role'] ?? '';
    if ($role === 'admin') {
        go(url('admin/admin_dashboard.php'));
    }
    // Harus konsisten dengan require_user(), kalau tidak akan terjadi redirect berulang
    if ($role === 'user' && !empty($_SESSION['user_id'])) {
        go(url('index.php'));
    }
}

/* ---------- Pembatasan percobaan (anti brute force) ---------- */

function throttle_blocked(string $bucket, int $max = 5, int $windowSeconds = 300): bool
{
    $conn = db();
    $ip = client_ip();
    $since = date('Y-m-d H:i:s', time() - $windowSeconds);
    $st = $conn->prepare('SELECT COUNT(*) FROM throttle WHERE bucket = ? AND ip = ? AND created_at >= ?');
    if (!$st) {
        return false; // tabel belum dibuat: jangan blokir
    }
    $st->bind_param('sss', $bucket, $ip, $since);
    $st->execute();
    $st->bind_result($n);
    $st->fetch();
    $st->close();
    return $n >= $max;
}

function throttle_hit(string $bucket): void
{
    $conn = db();
    $ip = client_ip();
    $st = $conn->prepare('INSERT INTO throttle (bucket, ip, created_at) VALUES (?, ?, NOW())');
    if ($st) {
        $st->bind_param('ss', $bucket, $ip);
        $st->execute();
        $st->close();
    }
    // Bersihkan catatan lama sesekali
    if (random_int(1, 50) === 1) {
        $conn->query('DELETE FROM throttle WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    }
}

function throttle_clear(string $bucket): void
{
    $conn = db();
    $ip = client_ip();
    $st = $conn->prepare('DELETE FROM throttle WHERE bucket = ? AND ip = ?');
    if ($st) {
        $st->bind_param('ss', $bucket, $ip);
        $st->execute();
        $st->close();
    }
}

/* ---------- Keranjang ---------- */

function cart_get(): array
{
    $cart = $_SESSION['keranjang'] ?? [];
    if (!is_array($cart)) {
        return [];
    }
    $out = [];
    foreach ($cart as $id => $item) {
        if (is_array($item) && (int) ($item['kuantitas'] ?? 0) > 0) {
            $out[(int) $id] = $item;
        }
    }
    return $out;
}

function cart_count(): int
{
    $n = 0;
    foreach (cart_get() as $item) {
        $n += (int) $item['kuantitas'];
    }
    return $n;
}

function cart_subtotal(): float
{
    $t = 0.0;
    foreach (cart_get() as $item) {
        $t += (float) $item['harga'] * (int) $item['kuantitas'];
    }
    return $t;
}

function shipping_fee(): int
{
    return (int) config('shipping_fee', 7000);
}
