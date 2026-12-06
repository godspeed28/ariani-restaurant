<?php
require_once __DIR__ . '/_layout.php';

$rows = $conn->query("SELECT * FROM sales_report WHERE stat != 'Dibatalkan' AND status_pembayaran NOT IN ('Belum bayar', 'Kedaluwarsa') ORDER BY tanggal_transaksi DESC")->fetch_all(MYSQLI_ASSOC);

$per_produk = [];
$total = 0;
$item = 0;
foreach ($rows as $r) {
    $per_produk[$r['nama_produk']] = ($per_produk[$r['nama_produk']] ?? 0) + (int) $r['kuantitas'];
    $total += (float) $r['total_harga'];
    $item += (int) $r['kuantitas'];
}
arsort($per_produk);

admin_header('Sales Reports', 'reports', ['chart' => true]);
?>
<div class="page-head">
    <div>
        <h2>Laporan penjualan</h2>
        <p>Hanya pesanan yang sudah dibayar dan tidak dibatalkan.</p>
    </div>
</div>

<section class="summary">
    <div class="revenue">
        <div class="label">Total pendapatan</div>
        <div class="value"><small>Rp</small><?= number_format($total, 0, ',', '.') ?></div>
        <div class="note">Dari seluruh transaksi yang tercatat.</div>
    </div>
    <div class="stats">
        <div class="stat"><div class="label"><i class="fas fa-receipt"></i> Transaksi</div><div class="value"><?= number_format(count($rows), 0, ',', '.') ?></div></div>
        <div class="stat"><div class="label"><i class="fas fa-bowl-food"></i> Porsi terjual</div><div class="value"><?= number_format($item, 0, ',', '.') ?></div></div>
    </div>
</section>

<section class="panel">
    <h3>Porsi terjual per menu</h3>
    <p class="sub-title">Diurutkan dari yang paling laris.</p>
    <div class="chart-box"><canvas id="qtyChart"></canvas></div>
</section>

<section class="panel">
    <h3>Rincian transaksi</h3>
    <div class="table-responsive">
        <table class="tbl">
            <thead><tr><th>No</th><th>Tanggal</th><th>Penerima</th><th>Menu</th><th>Jumlah</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($rows as $i => $r): ?>
                    <tr>
                        <td class="num"><?= $i + 1 ?></td>
                        <td><?= e($r['tanggal_transaksi']) ?></td>
                        <td><span class="strong"><?= e($r['nama_penerima']) ?></span><span class="meta"><?= e($r['alamat']) ?></span></td>
                        <td><?= e($r['nama_produk']) ?></td>
                        <td><?= (int) $r['kuantitas'] ?></td>
                        <td class="price"><?= rupiah($r['total_harga']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (!$rows): ?><div class="empty">Belum ada transaksi yang selesai dibayar.</div><?php endif; ?>
    </div>
</section>
<?php
ob_start(); ?>
new Chart(document.getElementById('qtyChart'), {
    type: 'bar',
    data: { labels: <?= json_encode(array_keys($per_produk)) ?>, datasets: [{ data: <?= json_encode(array_values($per_produk)) ?>, backgroundColor: '#ff7f00', borderRadius: 6, maxBarThickness: 44 }] },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1c2024', displayColors: false, callbacks: { label: c => c.parsed.y + ' porsi' } } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#eceeeb' }, border: { display: false }, ticks: { precision: 0 } } }
    }
});
<?php admin_footer(ob_get_clean());