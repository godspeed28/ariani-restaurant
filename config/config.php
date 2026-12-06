<?php
/**
 * Konfigurasi aplikasi.
 *
 * Nilai bawaan ada di sini. Untuk menimpa, buat config/config.local.php
 * (tidak ikut git) atau set environment variable (lihat .env.example).
 */

function config(string $key, $default = null)
{
    static $cfg = null;

    if ($cfg === null) {
        $cfg = [
            'env'          => 'local',        // local | production
            'base_path'    => null,           // null = deteksi otomatis, contoh: '/aryani'
            'base_url'     => '',             // untuk tautan di email, contoh: https://aryani.test
            'shipping_fee' => 7000,
            'db' => [
                'host' => 'localhost',
                'user' => 'root',
                'pass' => '',
                'name' => 'db_resto',
            ],
            'midtrans' => [
                'server_key'    => '',
                'client_key'    => '',
                'is_production' => false,
            ],
            'mail' => [
                'from' => 'no-reply@localhost',
            ],
        ];

        $local = __DIR__ . '/config.local.php';
        if (is_file($local)) {
            $cfg = array_replace_recursive($cfg, (array) require $local);
        }

        $env = [
            'APP_ENV'             => ['env'],
            'BASE_PATH'           => ['base_path'],
            'BASE_URL'            => ['base_url'],
            'SHIPPING_FEE'        => ['shipping_fee'],
            'DB_HOST'             => ['db', 'host'],
            'DB_USER'             => ['db', 'user'],
            'DB_PASS'             => ['db', 'pass'],
            'DB_NAME'             => ['db', 'name'],
            'MIDTRANS_SERVER_KEY' => ['midtrans', 'server_key'],
            'MIDTRANS_CLIENT_KEY' => ['midtrans', 'client_key'],
            'MIDTRANS_PRODUCTION' => ['midtrans', 'is_production'],
            'MAIL_FROM'           => ['mail', 'from'],
        ];
        foreach ($env as $name => $path) {
            $v = getenv($name);
            if ($v === false || $v === '') {
                continue;
            }
            if ($name === 'MIDTRANS_PRODUCTION') {
                $v = in_array(strtolower($v), ['1', 'true', 'yes'], true);
            } elseif ($name === 'SHIPPING_FEE') {
                $v = (int) $v;
            }
            if (count($path) === 1) {
                $cfg[$path[0]] = $v;
            } else {
                $cfg[$path[0]][$path[1]] = $v;
            }
        }
    }

    $value = $cfg;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}
