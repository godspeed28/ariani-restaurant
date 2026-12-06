<?php
// Kerangka halaman admin: sidebar, topbar, notifikasi. Pakai admin_header() dan admin_footer().
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/../functions.php';

// Tandai satu notifikasi terbaca (POST + CSRF), lalu kembali ke halaman yang sama
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_as_read'])) {
    csrf_verify();
    $nid = (int) $_POST['mark_as_read'];
    $st = $conn->prepare("UPDATE notifications SET status = 'read' WHERE id = ?");
    $st->bind_param('i', $nid);
    $st->execute();
    go($_SERVER['REQUEST_URI']);
}

$notif_unread = (int) $conn->query("SELECT COUNT(*) AS c FROM notifications WHERE status = 'unread'")->fetch_assoc()['c'];
$notif_rows = $conn->query("SELECT * FROM notifications WHERE status = 'unread' ORDER BY created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);

function admin_header(string $title, string $active = '', array $opts = []): void
{
    global $notif_unread, $notif_rows;
    $GLOBALS['admin_opts'] = $opts;
    $link = fn($key, $href, $icon, $label) =>
        '<a href="' . $href . '"' . ($active === $key ? ' class="active"' : '') . '><i class="fas ' . $icon . '"></i> ' . $label . '</a>';
    ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - Aryani GO</title>
    <link rel="shortcut icon" type="image/png" href="../img/garpu.jpg" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="admin.css" rel="stylesheet">
    <?php if (!empty($opts['chart'])): ?><script src="https://cdn.jsdelivr.net/npm/chart.js"></script><?php endif; ?>
</head>

<body>
    <aside class="sidebar" id="sidebar">
        <div class="brand">
            <img src="../img/garpu.jpg" alt="Logo Aryani GO">
            <div><strong>Aryani GO</strong><span>Panel admin</span></div>
        </div>
        <nav class="nav-group">
            <?= $link('dashboard', 'admin_dashboard.php', 'fa-chart-pie', 'Dashboard') ?>
            <?= $link('orders', 'orders.php', 'fa-receipt', 'Orders') ?>
            <?= $link('users', 'users.php', 'fa-users', 'Users') ?>
            <?= $link('product', 'product.php', 'fa-utensils', 'Product') ?>
            <details <?= $active === 'reports' ? 'open' : '' ?>>
                <summary><i class="fas fa-file-invoice-dollar"></i> Reports</summary>
                <div class="sub"><?= $link('reports', 'sales_report.php', 'fa-chart-line', 'Sales Reports') ?></div>
            </details>
            <details <?= $active === 'ads' ? 'open' : '' ?>>
                <summary><i class="fas fa-gear"></i> Settings</summary>
                <div class="sub"><?= $link('ads', 'add_ad.php', 'fa-bullhorn', 'Ads') ?></div>
            </details>
        </nav>
        <div class="nav-foot nav-group"><a href="../logout.php"><i class="fas fa-right-from-bracket"></i> Logout</a></div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn menu-btn" onclick="toggleSidebar()" aria-label="Buka menu"><i class="fas fa-bars"></i></button>
            <h1><?= e($title) ?></h1>
            <div class="spacer"></div>
            <div class="dropdown">
                <button class="icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($notif_unread > 0): ?><span class="badge rounded-pill"><?= $notif_unread ?></span><?php endif; ?>
                </button>
                <div class="dropdown-menu dropdown-menu-end notif-menu">
                    <div class="head">Notifikasi baru</div>
                    <?php if (!$notif_rows): ?><div class="notif-empty">Tidak ada notifikasi baru.</div><?php endif; ?>
                    <?php foreach ($notif_rows as $n): ?>
                        <div class="notif-item">
                            <p class="text-truncate"><?= e(mb_strimwidth(html_entity_decode($n['message']), 0, 60, '...')) ?></p>
                            <small><?= e($n['created_at']) ?></small>
                            <form method="post" action="">
                                <?= csrf_field() ?>
                                <input type="hidden" name="mark_as_read" value="<?= (int) $n['id'] ?>">
                                <button type="submit" class="link-btn">Tandai sudah dibaca</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                    <div class="notif-foot"><a href="all_notifications.php" id="markAllRead">Lihat semua notifikasi</a></div>
                </div>
            </div>
            <a class="icon-btn" href="profil.php" aria-label="Profil"><i class="fas fa-user"></i></a>
        </header>

        <main class="page">
            <?php if ($f = flash_get()): ?>
                <div class="flash <?= $f[0] ?>" role="status"><?= e($f[1]) ?></div>
            <?php endif; ?>
<?php
}

function admin_footer(string $js = ''): void
{
    $chart = !empty($GLOBALS['admin_opts']['chart']);
    ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const CSRF = <?= json_encode(csrf_token()) ?>;
        const fmt = n => Number(n).toLocaleString('id-ID');

        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('open'); }
        document.addEventListener('click', e => {
            const sb = document.getElementById('sidebar');
            if (sb.classList.contains('open') && !sb.contains(e.target) && !e.target.closest('.menu-btn')) sb.classList.remove('open');
        });

        // Tandai semua notifikasi terbaca, lalu buka halaman notifikasi
        document.getElementById('markAllRead').addEventListener('click', function(e) {
            e.preventDefault();
            fetch('mark_all_read.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'csrf=' + encodeURIComponent(CSRF)
                })
                .then(r => r.json())
                .then(d => {
                    if (d.status === 'success') location.href = 'all_notifications.php';
                    else alert('Gagal menandai semua notifikasi: ' + d.message);
                })
                .catch(err => console.error('Error:', err));
        });
        <?php if ($chart): ?>
        Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
        Chart.defaults.color = '#6b7480';
        <?php endif; ?>
    </script>
    <?php if ($js !== ''): ?><script><?= $js ?></script><?php endif; ?>
</body>

</html>
<?php
}