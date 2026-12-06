<?php
require_once __DIR__ . '/../functions.php';

require_user();

// Filter kategori (opsional)
$kategori_aktif = (string) ($_GET['kategori'] ?? '');
if (!in_array($kategori_aktif, MENU_KATEGORI, true)) {
    $kategori_aktif = '';
}
$menu = $kategori_aktif !== ''
    ? query('SELECT * FROM menu WHERE kategori = ? ORDER BY id DESC', 's', [$kategori_aktif])
    : query('SELECT * FROM menu ORDER BY id DESC');

$user_pesanan = orders_for_user((int) $_SESSION['user_id']);
$total_items = cart_count();

// Notifikasi singkat (dari proses checkout, batal, hapus, atau redirect Midtrans)
$flash = flash_get();
if (!$flash && !empty($_GET['transaction_status'])) {
    $flash = in_array($_GET['transaction_status'], ['settlement', 'capture'], true)
        ? ['ok', 'Pembayaran diterima. Status pesanan akan diperbarui sebentar lagi.']
        : ['info', 'Menunggu pembayaran. Selesaikan pembayaran melalui menu Pesanan.'];
}

// Iklan / promo yang masih aktif
$ads = query('SELECT * FROM ads WHERE is_active = 1 AND end_date > NOW()');

// Label status pesanan: [ikon, warna]
$stat_map = [
    'Sedang Diproses' => ['hourglass-split', 'info'],
    'Sedang Diantar'  => ['truck', 'info'],
    'Selesai'         => ['check-circle-fill', 'ok'],
    'Dibatalkan'      => ['x-circle-fill', 'bad'],
];
$bayar_map = [
    'Belum bayar' => ['clock', 'warn'],
    'Sudah bayar' => ['check-circle-fill', 'ok'],
    'Kedaluwarsa' => ['exclamation-circle-fill', 'bad'],
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu - Aryani GO</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/jpeg" href="../img/garpu.jpg" />
    <link rel="stylesheet" href="../css/site.css">
</head>

<body>
    <header class="topbar">
        <div class="wrap topbar-in">
            <a class="brand" href="../index.php">
                <img src="../img/garpu.jpg" alt="">
                <span>Aryani GO</span>
            </a>
            <button class="nav-toggle" type="button" id="navToggle" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="nav">
                <i class="bi bi-list"></i>
            </button>
            <nav class="nav" id="nav" aria-label="Navigasi utama">
                <a href="../index.php">Home</a>
                <a href="menu.php" class="active" aria-current="page">Menu</a>
                <a href="#contact">Kontak</a>
                <button type="button" id="openOrders"><i class="bi bi-receipt"></i> Pesanan</button>
                <a href="add_cart.php" class="cart-link" aria-label="Keranjang">
                    <i class="bi bi-cart3"></i>
                    <span id="cart-quantity" class="cart-badge"<?= $total_items < 1 ? ' style="display:none"' : ''; ?>><?= $total_items; ?></span>
                </a>
                <a href="../logout.php" class="logout" onclick="return confirm('Yakin ingin keluar?');" aria-label="Keluar">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </nav>
        </div>
    </header>

    <main class="wrap" id="Menu">
        <div class="page-head">
            <div>
                <h1>Menu</h1>
                <p><?= count($menu); ?> menu siap dipesan</p>
            </div>
            <div class="search" role="search">
                <i class="bi bi-search"></i>
                <label for="search" class="sr-only">Cari menu</label>
                <input type="search" id="search" placeholder="Cari menu" autocomplete="off">
            </div>
        </div>

        <nav class="cats" aria-label="Kategori menu">
            <a href="menu.php"<?= $kategori_aktif === '' ? ' class="on" aria-current="true"' : ''; ?>>Semua</a>
            <?php foreach (MENU_KATEGORI as $k): ?>
                <a href="menu.php?kategori=<?= urlencode($k); ?>"<?= $kategori_aktif === $k ? ' class="on" aria-current="true"' : ''; ?>><?= h($k); ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($ads): ?>
            <div class="promos">
                <?php foreach ($ads as $ad): ?>
                    <article class="promo" data-end="<?= h($ad['end_date']); ?>">
                        <img src="../img/<?= h($ad['image_url']); ?>" alt="">
                        <div>
                            <h3><?= h($ad['title']); ?></h3>
                            <p><?= h($ad['content']); ?></p>
                            <span class="left" id="time-left-<?= (int) $ad['id']; ?>"><i class="bi bi-hourglass-split"></i> <span class="t">Menghitung...</span></span>
                        </div>
                        <div class="until">Berakhir<b><?= h($ad['end_date']); ?></b></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="menu-grid" aria-label="Daftar menu">
            <?php foreach ($menu as $row):
                $stok = (int) $row['stok'];
                $habis = $stok < 1;
            ?>
                <article class="dish<?= $habis ? ' sold-out' : ''; ?>" data-name="<?= h(strtolower($row['nama'])); ?>">
                    <div class="dish-photo">
                        <img src="../img/<?= h($row['gambar']); ?>" alt="<?= h($row['nama']); ?>" loading="lazy">
                        <?php if ($habis): ?>
                            <span class="stock out">Habis</span>
                        <?php elseif ($stok <= 5): ?>
                            <span class="stock low">Sisa <?= $stok; ?></span>
                        <?php else: ?>
                            <span class="stock">Stok <?= $stok; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="dish-body">
                        <h3><?= h($row['nama']); ?></h3>
                        <p class="price"><?= rp_fmt($row['harga']); ?></p>
                        <form action="add_cart.php" method="POST">
                            <?= csrf_field(); ?>
                            <input type="hidden" name="id_produk" value="<?= (int) $row['id']; ?>">
                            <div class="stepper">
                                <button type="button" data-step="-1" aria-label="Kurangi jumlah"<?= $habis ? ' disabled' : ''; ?>>&minus;</button>
                                <input type="number" name="kuantitas" value="1" min="1" max="<?= max(1, $stok); ?>" aria-label="Jumlah <?= h($row['nama']); ?>"<?= $habis ? ' disabled' : ''; ?>>
                                <button type="button" data-step="1" aria-label="Tambah jumlah"<?= $habis ? ' disabled' : ''; ?>>+</button>
                            </div>
                            <button type="submit" class="btn btn-primary"<?= $habis ? ' disabled' : ''; ?>><i class="bi bi-cart-plus"></i> Tambah</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
            <div class="no-result" id="noResult"><b>Menu tidak ditemukan</b>Coba kata kunci lain.</div>
        </section>
    </main>

    <!-- Riwayat pesanan -->
    <dialog id="modalPesanan" aria-labelledby="pesananLabel">
        <div class="dlg-head">
            <h2 id="pesananLabel">Pesanan Anda</h2>
            <button type="button" class="dlg-close" id="closeOrders" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="dlg-body">
            <?php if ($user_pesanan): ?>
                <?php foreach ($user_pesanan as $g):
                    [$s_icon, $s_cls] = $stat_map[$g['stat'] ?? ''] ?? ['circle', ''];
                    [$b_icon, $b_cls] = $bayar_map[$g['bayar'] ?? ''] ?? ['circle', ''];
                ?>
                    <article class="order" id="pesanan-<?= h($g['key']); ?>">
                        <div class="order-top">
                            <h3><?= $g['code'] ? h($g['code']) : h($g['lines'][0]['nama_produk']); ?></h3>
                            <span class="total"><?= rp_fmt($g['total']); ?></span>
                        </div>
                        <ul class="order-items">
                            <?php foreach ($g['lines'] as $l): ?>
                                <li><?= (int) $l['kuantitas']; ?>&times; <?= h($l['nama_produk']); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="chips">
                            <span class="chip <?= $s_cls; ?>"><i class="bi bi-<?= $s_icon; ?>"></i> <?= h($g['stat']); ?></span>
                            <span class="chip <?= $b_cls; ?>"><i class="bi bi-<?= $b_icon; ?>"></i> <?= h($g['bayar']); ?></span>
                        </div>
                        <dl>
                            <dt>Penerima</dt>
                            <dd><?= h($g['penerima']); ?></dd>
                            <dt>Alamat</dt>
                            <dd><?= h($g['alamat']); ?></dd>
                            <dt>Pembayaran</dt>
                            <dd><?= h($g['metode']); ?></dd>
                            <dt>Tanggal</dt>
                            <dd><?= h($g['tanggal']); ?></dd>
                        </dl>
                        <div class="order-actions">
                            <?php if (order_group_payable($g) && !empty($g['snap_token'])): ?>
                                <a class="order-pay" href="bayar.php?order=<?= urlencode($g['code']); ?>"><i class="bi bi-wallet2"></i> Bayar sekarang</a>
                            <?php endif; ?>
                            <?php if (order_group_cancellable($g)): ?>
                                <form method="post" action="batal.php" onsubmit="return confirm('Batalkan pesanan ini?');">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="key" value="<?= h($g['key']); ?>">
                                    <button type="submit" class="order-del"><i class="bi bi-x-circle"></i> Batalkan</button>
                                </form>
                            <?php endif; ?>
                            <?php if (order_group_deletable($g)): ?>
                                <form method="post" action="hapus.php" onsubmit="return confirm('Hapus pesanan ini dari riwayat?');">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="key" value="<?= h($g['key']); ?>">
                                    <button type="submit" class="order-del"><i class="bi bi-trash3"></i> Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
                <p class="dlg-note">Ongkos kirim: <?= rp_fmt(shipping_fee()); ?> per pesanan</p>
            <?php else: ?>
                <div class="dlg-empty"><i class="bi bi-receipt"></i>Anda belum memiliki pesanan.</div>
            <?php endif; ?>
        </div>
    </dialog>

    <!-- Kontak -->
    <section class="section contact" id="contact">
        <div class="wrap contact-grid">
            <div>
                <h2>Kontak kami</h2>
                <p class="intro">Ada pertanyaan soal pesanan? Hubungi kami lewat salah satu jalur ini.</p>
                <ul class="contact-list">
                    <li><span class="ico"><i class="bi bi-geo-alt"></i></span><div><small>Lokasi</small><span>Semarang Tengah, Pendirikan Kidul, Jl. Nakula 1 No. 32</span></div></li>
                    <li><span class="ico"><i class="bi bi-telephone"></i></span><div><small>Telepon</small><span>(+62) 812-3626-2924</span></div></li>
                    <li><span class="ico"><i class="bi bi-instagram"></i></span><div><small>Instagram</small><span>@warungmakanaryani</span></div></li>
                    <li><span class="ico"><i class="bi bi-envelope"></i></span><div><small>Email</small><span>warungmakanaryani@gmail.com</span></div></li>
                </ul>
            </div>
            <div class="contact-art"><img src="../img/contact.svg" alt=""></div>
        </div>
    </section>

    <footer class="footer">
        <div class="wrap footer-in">
            <p>&copy; 2025 AryaniGO.com</p>
            <a href="#Menu"><i class="bi bi-arrow-up-circle-fill"></i> Kembali ke atas</a>
        </div>
    </footer>

    <?php if ($flash): ?>
        <div class="toast <?= $flash[0] === 'ok' ? 'ok' : 'bad'; ?>" id="toast" role="status">
            <i class="bi bi-<?= $flash[0] === 'ok' ? 'check-circle-fill' : 'exclamation-circle-fill'; ?>"></i>
            <?= h($flash[1]); ?>
        </div>
        <script>setTimeout(function () { var t = document.getElementById('toast'); if (t) t.classList.add('hide'); }, 4000);</script>
    <?php endif; ?>

    <script>
        // Navigasi mobile
        (function () {
            var btn = document.getElementById('navToggle');
            var nav = document.getElementById('nav');
            btn.addEventListener('click', function () {
                var open = nav.classList.toggle('open');
                btn.setAttribute('aria-expanded', open);
            });
        })();

        // Pencarian menu
        (function () {
            var input = document.getElementById('search');
            var dishes = document.querySelectorAll('.dish');
            var empty = document.getElementById('noResult');
            input.addEventListener('input', function () {
                var q = this.value.trim().toLowerCase();
                var shown = 0;
                dishes.forEach(function (d) {
                    var ok = d.dataset.name.indexOf(q) !== -1;
                    d.style.display = ok ? '' : 'none';
                    if (ok) shown++;
                });
                empty.classList.toggle('show', shown === 0);
            });
        })();

        // Tombol jumlah (+ / -)
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-step]');
            if (!b) return;
            var input = b.parentElement.querySelector('input');
            var min = parseInt(input.min, 10) || 1;
            var max = parseInt(input.max, 10) || 1;
            var val = (parseInt(input.value, 10) || min) + parseInt(b.dataset.step, 10);
            input.value = Math.min(max, Math.max(min, val));
        });

        // Dialog pesanan
        (function () {
            var dlg = document.getElementById('modalPesanan');
            document.getElementById('openOrders').addEventListener('click', function () { dlg.showModal(); });
            document.getElementById('closeOrders').addEventListener('click', function () { dlg.close(); });
            dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
        })();

        // Hitung mundur promo
        (function () {
            document.querySelectorAll('.promo').forEach(function (el) {
                var end = new Date(el.dataset.end.replace(' ', 'T'));
                var out = el.querySelector('.t');
                function tick() {
                    var diff = end - new Date();
                    if (isNaN(diff)) { out.textContent = 'Segera berakhir'; return; }
                    if (diff <= 0) { out.textContent = 'Promo berakhir'; return; }
                    var d = Math.floor(diff / 864e5);
                    var j = Math.floor(diff % 864e5 / 36e5);
                    var m = Math.floor(diff % 36e5 / 6e4);
                    var s = Math.floor(diff % 6e4 / 1e3);
                    out.textContent = d + ' hari ' + j + ' jam ' + m + ' menit ' + s + ' detik lagi';
                    setTimeout(tick, 1000);
                }
                tick();
            });
        })();

        // Badge keranjang
        function updateCartQuantity() {
            fetch('get_cart_quantity.php')
                .then(function (r) { return r.text(); })
                .then(function (q) {
                    var badge = document.getElementById('cart-quantity');
                    q = q.trim();
                    if (q === '0' || q === '') {
                        badge.style.display = 'none';
                    } else {
                        badge.style.display = '';
                        badge.textContent = q;
                    }
                })
                .catch(function (err) { console.error('Error fetching cart quantity:', err); });
        }
        document.addEventListener('DOMContentLoaded', updateCartQuantity);
        window.addEventListener('pageshow', function (e) { if (e.persisted) updateCartQuantity(); });
    </script>
</body>

</html>