<?php
/**
 * Webhook Midtrans (HTTP Notification URL).
 * Daftarkan di Dashboard Midtrans > Settings > Payment > Notification URL:
 *   https://domain-anda/page/midtrans_notification.php
 *
 * Status pembayaran hanya berubah lewat notifikasi yang signature-nya valid,
 * bukan lewat redirect browser.
 */
define('APP_NO_SESSION', true);
require_once __DIR__ . '/../functions.php';

header('Content-Type: text/plain; charset=utf-8');

$n = json_decode((string) file_get_contents('php://input'), true);

if (!is_array($n) || !midtrans_signature_valid($n)) {
    http_response_code(403);
    exit('invalid signature');
}

$code = (string) $n['order_id'];
$status = (string) ($n['transaction_status'] ?? '');
$fraud = (string) ($n['fraud_status'] ?? 'accept');
$gross = (int) round((float) $n['gross_amount']);

$expected = order_expected_gross($code);
if ($expected === null) {
    // Mis. notifikasi uji dari dashboard Midtrans: balas 200 agar tidak dikirim ulang
    exit('ignored');
}
if ($gross !== $expected) {
    app_log('midtrans.log', "nominal tidak cocok order=$code diterima=$gross seharusnya=$expected");
    http_response_code(400);
    exit('amount mismatch');
}

if ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept')) {
    if (!order_mark_paid($code)) {
        // Sudah lunas, atau pesanan sudah dibatalkan sebelum uang masuk
        $dibatalkan = query("SELECT 1 FROM sales_report WHERE order_code = ? AND stat = 'Dibatalkan' LIMIT 1", 's', [$code]);
        if ($dibatalkan) {
            app_log('midtrans.log', "PERLU REFUND: pembayaran masuk untuk pesanan yang sudah dibatalkan order=$code");
        }
    }
} elseif (in_array($status, ['deny', 'cancel', 'expire', 'failure'], true)) {
    order_cancel(order_ids_by_code($code), 'Kedaluwarsa');
}
// 'pending' tidak mengubah apa pun

echo 'OK';
