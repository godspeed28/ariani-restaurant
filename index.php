<?php
require 'functions.php';
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'user') {
    header('Location: post_logout.php');
    exit();
}

if (!function_exists('h')) {
    function h($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

// Iklan / promo aktif
$ads = [];
$result = $conn->query("SELECT * FROM ads WHERE is_active = 1");
if ($result) {
    while ($a = $result->fetch_assoc()) $ads[] = $a;
}

// Nama pengguna untuk sapaan
if (isset($_COOKIE['id']) && isset($_COOKIE['key'])) {
    $nama_user = $_COOKIE['username'] ?? '';
} else {
    $nama_user = $_SESSION['username'] ?? '';
}

// Jumlah item di keranjang (untuk badge)
$total_items = 0;
if (isset($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $it) {
        if (is_array($it)) $total_items += (int) $it['kuantitas'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aryani GO - Rumah Makan Aryani</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="shortcut icon" type="image/jpeg" href="img/garpu.jpg" />
    <link rel="stylesheet" href="css/site.css">
</head>

<body>
    <header class="topbar">
        <div class="wrap topbar-in">
            <a class="brand" href="#header">
                <img src="img/garpu.jpg" alt="">
                <span>Aryani GO</span>
            </a>
            <button class="nav-toggle" type="button" id="navToggle" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="nav">
                <i class="bi bi-list"></i>
            </button>
            <nav class="nav" id="nav" aria-label="Navigasi utama">
                <a href="#header">Home</a>
                <a href="#services">Layanan</a>
                <a href="#aboutus">Tentang</a>
                <a href="#contact">Kontak</a>
                <a href="page/menu.php">Menu</a>
                <a href="page/add_cart.php" class="cart-link" aria-label="Keranjang">
                    <i class="bi bi-cart3"></i>
                    <span id="cart-quantity" class="cart-badge"<?= $total_items < 1 ? ' style="display:none"' : ''; ?>><?= $total_items; ?></span>
                </a>
                <a href="logout.php" class="logout" onclick="return confirm('Yakin ingin keluar?');" aria-label="Keluar">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </nav>
        </div>
    </header>

    <!-- Hero -->
    <section class="hero" id="header">
        <img src="img/header2.jpg" alt="">
        <div class="wrap hero-in">
            <?php if ($nama_user !== ''): ?>
                <p class="hello">Selamat datang, <?= h($nama_user); ?>!</p>
            <?php else: ?>
                <p class="hello">Selamat datang!</p>
            <?php endif; ?>
            <h1>Hangatkan harimu di Rumah Makan Aryani</h1>
            <p class="lead">Nikmati sajian hangat dan lezat yang selalu siap menemanimu kapan saja.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="page/menu.php"><i class="bi bi-bag-heart"></i> Pesan sekarang</a>
                <a class="btn btn-light" href="https://maps.app.goo.gl/gr8VaVu7KdCrywaL9" target="_blank" rel="noopener"><i class="bi bi-geo-alt"></i> Lihat lokasi</a>
            </div>
        </div>
    </section>

    <?php if ($ads): ?>
        <div class="wrap index-promo">
            <div class="promos">
                <?php foreach ($ads as $ad): ?>
                    <article class="promo" data-end="<?= h($ad['end_date']); ?>">
                        <img src="img/<?= h($ad['image_url']); ?>" alt="">
                        <div>
                            <h3><?= h($ad['title']); ?></h3>
                            <p><?= h($ad['content']); ?></p>
                            <span class="left" id="time-left-<?= (int) $ad['id']; ?>"><i class="bi bi-hourglass-split"></i> <span class="t">Menghitung...</span></span>
                        </div>
                        <div class="until">Berakhir<b><?= h($ad['end_date']); ?></b></div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Layanan -->
    <section class="section" id="services">
        <div class="wrap split">
            <div>
                <h2>Makan enak, porsi pas, dompet aman</h2>
                <p class="intro">Tiga alasan kenapa pelanggan kami balik lagi.</p>
            </div>
            <ul class="services">
                <li>
                    <span class="ico"><img src="img/wallet.svg" alt=""></span>
                    <div>
                        <h3>Harga bersahabat</h3>
                        <p>Porsi melimpah dengan harga yang ramah untuk mahasiswa yang ingin kenyang tanpa khawatir anggaran.</p>
                        <a href="page/menu.php">Cek harga <i class="bi bi-chevron-right"></i></a>
                    </div>
                </li>
                <li>
                    <span class="ico"><img src="img/food.svg" alt=""></span>
                    <div>
                        <h3>Menu andalan</h3>
                        <p>Dari mi instan, nasi telur, sampai lauk pauk khas yang bisa kamu padukan sesuka hati.</p>
                        <a href="page/menu.php">Lihat menu <i class="bi bi-chevron-right"></i></a>
                    </div>
                </li>
                <li>
                    <span class="ico"><img src="img/relax.svg" alt=""></span>
                    <div>
                        <h3>Santai dan nyaman</h3>
                        <p>Tempat yang pas untuk nongkrong sambil menikmati makanan lezat dalam suasana santai.</p>
                        <a href="https://maps.app.goo.gl/gr8VaVu7KdCrywaL9" target="_blank" rel="noopener">Kunjungi kami <i class="bi bi-chevron-right"></i></a>
                    </div>
                </li>
            </ul>
        </div>
    </section>

    <!-- Tentang -->
    <section class="section" id="aboutus" style="padding-top:0">
        <div class="wrap about">
            <div class="collage">
                <img src="img/warungmakan6.jpg" alt="Suasana Warung Makan Aryani" loading="lazy">
                <img src="img/warungmakan7.jpg" alt="Sudut warung makan" loading="lazy">
                <img src="img/warungmakan3.jpg" alt="Hidangan di Warung Makan Aryani" loading="lazy">
                <img src="img/warungmakan5.jpg" alt="Ruang makan Warung Makan Aryani" loading="lazy">
            </div>
            <div>
                <h2>Masakan rumahan dengan cita rasa khas</h2>
                <p>Warung Makan Aryani adalah usaha kuliner rumahan yang telah melayani pelanggan dengan cita rasa khas selama lebih dari 4 tahun. Didirikan dan dikelola oleh Ibu Imbangriana, warung kami menyajikan hidangan tradisional dengan bahan segar pilihan.</p>
                <p>Komitmen kami sederhana: pengalaman makan yang hangat, nyaman, dan penuh kelezatan, dari dapur kami ke meja atau pintu rumah Anda.</p>
                <div class="fact"><strong>4+</strong><span>tahun melayani pelanggan</span></div>
            </div>
        </div>
    </section>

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
            <div class="contact-art"><img src="img/contact.svg" alt=""></div>
        </div>
    </section>

    <footer class="footer">
        <div class="wrap footer-in">
            <p>&copy; 2025 AryaniGO.com</p>
            <a href="#header"><i class="bi bi-arrow-up-circle-fill"></i> Kembali ke atas</a>
        </div>
    </footer>

    <script>
        // Navigasi mobile
        (function () {
            var btn = document.getElementById('navToggle');
            var nav = document.getElementById('nav');
            btn.addEventListener('click', function () {
                var open = nav.classList.toggle('open');
                btn.setAttribute('aria-expanded', open);
            });
            nav.addEventListener('click', function (e) {
                if (e.target.closest('a')) nav.classList.remove('open');
            });
        })();

        // Tandai menu navigasi sesuai bagian yang sedang dilihat
        (function () {
            var links = document.querySelectorAll('.nav a[href^="#"]');
            var map = {};
            links.forEach(function (a) { map[a.getAttribute('href').slice(1)] = a; });
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting && map[en.target.id]) {
                        links.forEach(function (a) { a.classList.remove('active'); });
                        map[en.target.id].classList.add('active');
                    }
                });
            }, { threshold: 0.5 });
            Object.keys(map).forEach(function (id) {
                var s = document.getElementById(id);
                if (s) io.observe(s);
            });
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
            fetch('page/get_cart_quantity.php')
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