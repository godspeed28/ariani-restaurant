<?php
require_once __DIR__ . '/_layout.php';

$keyword = trim($_GET['q'] ?? '');
$rows = $keyword !== '' ? cari($keyword) : $conn->query("SELECT * FROM menu ORDER BY id");
if ($rows instanceof mysqli_result) {
    $rows = $rows->fetch_all(MYSQLI_ASSOC);
}
$stok = $conn->query("SELECT nama, stok FROM menu ORDER BY nama")->fetch_all(MYSQLI_ASSOC);

$kategori = ['Makanan' => '🍔', 'Minuman' => '🥤', 'Camilan' => '🍪'];

admin_header('Product', 'product', ['chart' => true]);
?>
<div class="page-head">
    <div>
        <h2>Menu</h2>
        <p>Kelola daftar menu, harga, dan stok.</p>
    </div>
    <a href="add_product.php" class="btn-x primary"><i class="fas fa-plus"></i> Tambah menu</a>
</div>

<section class="panel">
    <h3>Stok per menu</h3>
    <p class="sub-title">Batang merah menandakan stok di bawah 10.</p>
    <div class="chart-box" style="height:260px"><canvas id="stokChart"></canvas></div>
</section>

<section class="panel">
    <form method="get" class="toolbar">
        <div class="search">
            <i class="fas fa-magnifying-glass"></i>
            <input type="search" name="q" class="input" value="<?= e($keyword) ?>" placeholder="Cari nama menu" autocomplete="off" aria-label="Cari menu">
        </div>
        <button type="submit" class="btn-x">Cari</button>
        <?php if ($keyword !== ''): ?><a href="product.php" class="btn-x">Reset</a><?php endif; ?>
        <span class="count"><?= count($rows) ?> menu</span>
    </form>

    <div class="table-responsive">
        <table class="tbl">
            <thead><tr><th>No</th><th>Gambar</th><th>Menu</th><th>Kategori</th><th>Harga</th><th>Stok</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($rows as $i => $m): ?>
                    <tr class="mid">
                        <td class="num"><?= $i + 1 ?></td>
                        <td><img class="thumb" src="../img/<?= e($m['gambar']) ?>" alt="<?= e($m['nama']) ?>"></td>
                        <td class="strong"><?= e($m['nama']) ?></td>
                        <td><?= isset($kategori[$m['kategori']]) ? $kategori[$m['kategori']] . ' ' . e($m['kategori']) : '<span class="meta">Belum ada</span>' ?></td>
                        <td class="price"><?= rupiah($m['harga']) ?></td>
                        <td><span class="pill <?= (int) $m['stok'] < 10 ? 'b-bad' : 'b-ok' ?>"><?= (int) $m['stok'] ?></span></td>
                        <td class="actions">
                            <a href="update.php?id=<?= (int) $m['id'] ?>" class="btn-x sm"><i class="fas fa-pen"></i> Edit</a>
                            <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Hapus menu ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                <button type="submit" class="btn-x sm danger"><i class="fas fa-trash"></i> Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$rows): ?><div class="empty">Belum ada menu yang cocok. <a href="add_product.php">Tambah menu baru</a>.</div><?php endif; ?>
    </div>
</section>
<?php
ob_start(); ?>
const data = <?= json_encode($stok) ?>;
new Chart(document.getElementById('stokChart'), {
    type: 'bar',
    data: {
        labels: data.map(d => d.nama),
        datasets: [{ data: data.map(d => +d.stok), backgroundColor: data.map(d => +d.stok < 10 ? '#d64545' : '#ff7f00'), borderRadius: 6, maxBarThickness: 40 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1c2024', displayColors: false, callbacks: { label: c => 'Stok: ' + c.parsed.y } } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#eceeeb' }, border: { display: false } } }
    }
});
<?php admin_footer(ob_get_clean());