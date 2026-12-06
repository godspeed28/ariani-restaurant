<?php
require_once __DIR__ . '/_layout.php';

$daftar_stat = ORDER_STAT;
$daftar_bayar = PAY_STAT;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $id = (int) ($_POST['id_pesanan'] ?? 0);
    $msg = null;

    if (isset($_POST['update_status'])) {
        // Pembatalan mengembalikan stok; mengaktifkan kembali pesanan batal mengurangi stok lagi
        $conn->begin_transaction();
        $msg = order_line_set_stat($id, (string) ($_POST['status'] ?? ''));
        $msg ? $conn->rollback() : $conn->commit();

        if (!$msg && ($_POST['status'] ?? '') === 'Dibatalkan') {
            $row = $conn->query('SELECT order_code, metode_pembayaran, status_pembayaran FROM sales_report WHERE id = ' . $id)->fetch_assoc();
            if ($row && !empty($row['order_code']) && strpos((string) $row['metode_pembayaran'], 'Midtrans') === 0 && $row['status_pembayaran'] === 'Belum bayar') {
                midtrans_cancel($row['order_code']);
            }
        }
    } elseif (isset($_POST['update_status_pembayaran']) && in_array($_POST['status_pembayaran'] ?? '', $daftar_bayar, true)) {
        $bayar = $_POST['status_pembayaran'];
        $st = $conn->prepare("UPDATE sales_report SET status_pembayaran = ? WHERE id = ?");
        $st->bind_param('si', $bayar, $id);
        if (!$st->execute()) {
            $msg = 'Status gagal diperbarui. Coba lagi.';
        }
    } else {
        $msg = 'Permintaan tidak valid.';
    }

    $msg ? flash_set('err', $msg) : flash_set('ok', 'Status berhasil diperbarui.');
    go('orders.php');
}

$all = $conn->query("SELECT s.*, u.email FROM sales_report s LEFT JOIN users u ON u.id = s.user_id ORDER BY s.id DESC")->fetch_all(MYSQLI_ASSOC);

$revenue = [];
foreach ($all as $p) {
    if ($p['stat'] === 'Dibatalkan' || in_array($p['status_pembayaran'], ['Belum bayar', 'Kedaluwarsa'], true)) continue;
    $d = date('Y-m-d', strtotime($p['tanggal_transaksi']));
    $revenue[$d] = ($revenue[$d] ?? 0) + $p['total_harga'];
}
ksort($revenue);

function badge_stat($s) {
    return match ($s) {
        'Sedang Diproses' => ['b-warn', 'fa-hourglass-half'],
        'Sedang Diantar' => ['b-info', 'fa-truck'],
        'Selesai' => ['b-ok', 'fa-circle-check'],
        default => ['b-bad', 'fa-circle-xmark'],
    };
}
function badge_bayar($s) {
    return match ($s) {
        'Sudah bayar' => ['b-ok', 'fa-circle-check'],
        'Belum bayar' => ['b-warn', 'fa-hourglass-half'],
        default => ['b-bad', 'fa-circle-xmark'],
    };
}

admin_header('Orders', 'orders', ['chart' => true]);
?>
<div class="page-head">
    <div>
        <h2>Pesanan</h2>
        <p>Kelola status pengiriman dan pembayaran setiap pesanan.</p>
    </div>
</div>

<section class="panel">
    <h3>Pendapatan harian</h3>
    <p class="sub-title">Tidak termasuk pesanan dibatalkan, belum bayar, dan kedaluwarsa.</p>
    <div class="chart-box"><canvas id="revenueChart"></canvas></div>
</section>

<section class="panel">
    <div class="toolbar">
        <div class="search">
            <i class="fas fa-magnifying-glass"></i>
            <input type="search" id="cari" class="input" placeholder="Cari produk, penerima, atau email" aria-label="Cari pesanan">
        </div>
        <select id="filterStat" class="input" aria-label="Filter status pengiriman">
            <option value="">Semua pengiriman</option>
            <?php foreach ($daftar_stat as $s): ?><option><?= e($s) ?></option><?php endforeach; ?>
        </select>
        <select id="filterBayar" class="input" aria-label="Filter status pembayaran">
            <option value="">Semua pembayaran</option>
            <?php foreach ($daftar_bayar as $s): ?><option><?= e($s) ?></option><?php endforeach; ?>
        </select>
        <span class="count" id="count"><?= count($all) ?> pesanan</span>
    </div>

    <div class="table-responsive">
        <table class="tbl" id="tabel">
            <thead>
                <tr><th>No</th><th>Pesanan</th><th>Penerima</th><th>Pembayaran</th><th>Pengiriman</th><th>Status bayar</th></tr>
            </thead>
            <tbody>
                <?php foreach ($all as $i => $p):
                    [$cs, $is] = badge_stat($p['stat']);
                    [$cb, $ib] = badge_bayar($p['status_pembayaran']);
                ?>
                    <tr data-stat="<?= e($p['stat']) ?>" data-bayar="<?= e($p['status_pembayaran']) ?>">
                        <td class="num"><?= $i + 1 ?></td>
                        <td><span class="strong"><?= e($p['nama_produk']) ?></span><span class="meta"><?= e($p['tanggal_transaksi']) ?></span></td>
                        <td class="addr">
                            <span class="strong"><?= e($p['nama_penerima']) ?></span>
                            <span class="meta"><?= e($p['telepon']) ?><?= $p['email'] ? ' · ' . e($p['email']) : '' ?></span>
                            <span class="meta"><?= e($p['alamat']) ?></span>
                        </td>
                        <td><span class="price"><?= rupiah($p['total_harga']) ?></span><span class="meta"><?= e($p['metode_pembayaran']) ?></span></td>
                        <td>
                            <span class="pill <?= $cs ?>"><i class="fa-solid <?= $is ?>"></i> <?= e($p['stat']) ?></span>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="update_status" value="1">
                                <select name="status" class="status-select" onchange="this.form.submit()" aria-label="Ubah status pengiriman">
                                    <?php foreach ($daftar_stat as $s): ?><option <?= $p['stat'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td>
                            <span class="pill <?= $cb ?>"><i class="fa-solid <?= $ib ?>"></i> <?= e($p['status_pembayaran']) ?></span>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id_pesanan" value="<?= (int) $p['id'] ?>">
                                <input type="hidden" name="update_status_pembayaran" value="1">
                                <select name="status_pembayaran" class="status-select" onchange="this.form.submit()" aria-label="Ubah status pembayaran">
                                    <?php foreach ($daftar_bayar as $s): ?><option <?= $p['status_pembayaran'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="empty" id="empty" hidden>Tidak ada pesanan yang cocok. Ubah kata kunci atau filter.</div>
    </div>
</section>
<?php
ob_start(); ?>
const rows = [...document.querySelectorAll('#tabel tbody tr')];
const cari = document.getElementById('cari'), fStat = document.getElementById('filterStat'), fBayar = document.getElementById('filterBayar');
function terapkan() {
    const q = cari.value.trim().toLowerCase();
    let n = 0;
    rows.forEach(r => {
        const ok = (!q || r.textContent.toLowerCase().includes(q)) && (!fStat.value || r.dataset.stat === fStat.value) && (!fBayar.value || r.dataset.bayar === fBayar.value);
        r.style.display = ok ? '' : 'none';
        if (ok) n++;
    });
    document.getElementById('count').textContent = n + ' pesanan';
    document.getElementById('empty').hidden = n > 0;
}
[cari, fStat, fBayar].forEach(el => el.addEventListener('input', terapkan));

new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode(array_keys($revenue)) ?>,
        datasets: [{ data: <?= json_encode(array_values($revenue)) ?>, borderColor: '#ff7f00', backgroundColor: 'rgba(255,127,0,.12)', fill: true, tension: .3, pointRadius: 3, pointBackgroundColor: '#ff7f00' }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1c2024', padding: 10, displayColors: false, callbacks: { label: c => 'Rp ' + fmt(c.parsed.y) } } },
        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#eceeeb' }, border: { display: false }, ticks: { callback: v => 'Rp ' + fmt(v) } } }
    }
});
<?php admin_footer(ob_get_clean());