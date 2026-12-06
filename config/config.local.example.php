<?php
// Salin file ini menjadi config.local.php lalu isi sesuai lingkungan Anda.
// config.local.php ada di .gitignore, jadi kunci rahasia tidak ikut ter-commit.
return [
    'env' => 'local',
    'db' => [
        'host' => 'localhost',
        'user' => 'root',
        'pass' => '',
        'name' => 'db_resto',
    ],
    'midtrans' => [
        'server_key'    => 'SB-Mid-server-xxxxxxxx',
        'client_key'    => 'SB-Mid-client-xxxxxxxx',
        'is_production' => false,
    ],
    'shipping_fee' => 7000,
    'base_url'     => 'http://localhost/aryani',
];
