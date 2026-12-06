<?php
/**
 * Integrasi Midtrans Snap lewat cURL (tanpa Composer).
 * Dokumentasi: https://docs.midtrans.com
 */

function midtrans_enabled(): bool
{
    return config('midtrans.server_key') !== '' && config('midtrans.client_key') !== '' && function_exists('curl_init');
}

function midtrans_host(string $kind): string
{
    $prod = (bool) config('midtrans.is_production');
    if ($kind === 'api') {
        return $prod ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }
    return $prod ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
}

function midtrans_snap_js(): string
{
    return midtrans_host('snap') . '/snap/snap.js';
}

/** @return array [kode_http, data_json] */
function midtrans_request(string $method, string $url, ?array $body = null): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(config('midtrans.server_key') . ':'),
        ],
    ];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
    }
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [$code, is_string($raw) ? (json_decode($raw, true) ?: []) : []];
}

/**
 * Buat transaksi Snap dan simpan tokennya di setiap baris pesanan.
 * @throws RuntimeException jika Midtrans menolak
 */
function midtrans_create_snap(string $code, int $gross, array $items, array $buyer): string
{
    $payload = [
        'transaction_details' => ['order_id' => $code, 'gross_amount' => $gross],
        'item_details'        => $items,
        'customer_details'    => ['first_name' => mb_substr($buyer['nama'], 0, 50), 'phone' => $buyer['telepon']],
        'expiry'              => ['unit' => 'minutes', 'duration' => 60],
        'callbacks'           => ['finish' => absolute_url('page/menu.php')],
    ];
    [$http, $res] = midtrans_request('POST', midtrans_host('snap') . '/snap/v1/transactions', $payload);

    if ($http < 200 || $http >= 300 || empty($res['token'])) {
        app_log('midtrans.log', "snap gagal order=$code http=$http " . json_encode($res));
        throw new RuntimeException('Midtrans menolak transaksi.');
    }

    $st = db()->prepare('UPDATE sales_report SET snap_token = ? WHERE order_code = ?');
    $st->bind_param('ss', $res['token'], $code);
    $st->execute();
    $st->close();

    return $res['token'];
}

/** Batalkan transaksi di Midtrans (best effort, supaya pesanan yang dibatalkan tidak bisa dibayar). */
function midtrans_cancel(string $code): void
{
    if (!midtrans_enabled()) {
        return;
    }
    [$http, $res] = midtrans_request('POST', midtrans_host('api') . '/v2/' . rawurlencode($code) . '/cancel');
    if ($http >= 500) {
        app_log('midtrans.log', "cancel gagal order=$code http=$http " . json_encode($res));
    }
}

/** Validasi signature_key pada notifikasi webhook. */
function midtrans_signature_valid(array $n): bool
{
    foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $k) {
        if (!isset($n[$k]) || !is_scalar($n[$k])) {
            return false;
        }
    }
    $expected = hash('sha512', $n['order_id'] . $n['status_code'] . $n['gross_amount'] . config('midtrans.server_key'));
    return hash_equals($expected, (string) $n['signature_key']);
}
