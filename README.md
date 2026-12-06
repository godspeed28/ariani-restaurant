# Aryani GO

Aplikasi pemesanan makanan Rumah Makan Aryani (PHP + MySQL/MariaDB, tanpa framework).

## Menjalankan

1. Taruh folder ini di `htdocs` (XAMPP), mis. `htdocs/aryani`.
2. Buat database:
   - **Instalasi baru:** impor `database/schema.sql`.
   - **Database lama:** cadangkan dulu, lalu jalankan `database/migrations/001_checkout_midtrans.sql`.
3. Salin `config/config.local.example.php` menjadi `config/config.local.php`, isi sesuai lingkungan Anda
   (atau pakai environment variable, lihat `.env.example`).
4. Buat admin: `php database/create_admin.php admin admin@contoh.com PasswordKuat123`
5. Buka `http://localhost/aryani/post_logout.php` (pelanggan) atau `/admin/login_admin.php` (admin).

## Midtrans

1. Isi `server_key` dan `client_key` (mulai dari Sandbox) di `config/config.local.php`.
2. Di Dashboard Midtrans > Settings > Payment > **Payment Notification URL**, isi
   `https://domain-anda/page/midtrans_notification.php`.
   Di komputer lokal, URL itu harus bisa diakses dari internet (mis. dengan ngrok).
3. Status "Sudah bayar" hanya berubah lewat webhook yang signature-nya valid, bukan lewat redirect browser.
   Jika pembayaran masuk setelah pesanan dibatalkan, kejadiannya dicatat di `storage/midtrans.log` untuk di-refund manual.

Jika kunci Midtrans kosong, opsi pembayaran online otomatis nonaktif dan pelanggan hanya bisa memilih COD.

## Struktur

```
config/       pengaturan (config.php, config.local.php tidak ikut git)
includes/     bootstrap (session, DB, CSRF, helper), menu, orders, midtrans, mail
page/         halaman pelanggan: menu, keranjang, checkout, bayar, webhook
admin/        panel admin
database/     schema.sql, migrasi, create_admin.php
storage/      log dan email uji (tidak bisa dibuka dari browser)
```

Semua halaman cukup memuat `functions.php` (atau `includes/bootstrap.php` untuk yang ringan).

## Catatan

- Satu pesanan = beberapa baris `sales_report` dengan `order_code` yang sama. Pesanan lama tanpa `order_code` tetap tampil.
- Stok dikurangi saat pesanan dibuat (dalam transaksi database) dan dikembalikan saat pesanan dibatalkan.
- Reset password: di lingkungan lokal, isi email ditulis ke `storage/mail.log`. Di server produksi pastikan `mail()` terkonfigurasi
  (atau ganti `includes/mail.php` dengan SMTP).
- Data menu sekarang disimpan apa adanya dan di-escape saat ditampilkan. Menu lama yang tersimpan dengan entitas HTML
  (mis. `&amp;`) mungkin tampil tidak wajar; edit ulang namanya sekali.
