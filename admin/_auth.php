<?php
// Dipakai semua halaman admin: memuat aplikasi lalu memastikan yang masuk adalah admin.
// Fungsi bantu (e, rupiah, csrf_*, flash_*, go) ada di includes/bootstrap.php.
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();
