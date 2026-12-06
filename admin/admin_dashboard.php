<?php
require_once __DIR__ . '/_layout.php';

$roles = [];
$counts = [];
foreach ($conn->query("SELECT role, COUNT(*) AS c FROM users GROUP BY role") as $r) {
    $roles[] = ucfirst($r['role']);
    $counts[] = (int) $r['c'];
}

$total_users = (int) $conn->query("SELECT COUNT(*) AS c FROM users WHERE role = 'user'")->fetch_assoc()['c'];

$total_revenue = (float) ($conn->query("SELECT SUM(total_harga) AS t FROM sales_report WHERE MONTH(tanggal_transaksi) = MONTH(CURRENT_DATE) AND YEAR(tanggal_transaksi) = YEAR(CURRENT_DATE) AND stat != 'Dibatalkan' AND status_pembayaran NOT IN ('Belum bayar','Kedaluwarsa')")->fetch_assoc()['t'] ?? 0);

$total_orders = (int) $conn->query("SELECT COUNT(*) AS c FROM sales_report WHERE DATE(tanggal_transaksi) = CURRENT_DATE")->fetch_assoc()['c'];

$bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$bulan_ini = $bulan[(int) date('n') - 1] . ' ' . date('Y');

admin_header('Dashboard', 'dashboard', ['chart' => true]);
?>
<div class="page-head">
    <div>
        <h2>Ringkasan <?= e($bulan_ini) ?></h2>
        <p>Pantau pendapatan, pesanan, dan pengguna restoran Anda.</p>
    </div>
</div>

<section class="summary">
    <div class="revenue">
        <div class="label">Pendapatan bulan ini</div>
        <div class="value"><small>Rp</small><span id="totalRevenue">0</span></div>
        <div class="note">Tidak termasuk pesanan dibatalkan, belum bayar, dan kedaluwarsa.</div>
    </div>
    <div class="stats">
        <div class="stat">
            <div class="label"><i class="fas fa-box"></i> Pesanan hari ini</div>
            <div class="value" id="totalOrders">0</div>
        </div>
        <div class="stat">
            <div class="label"><i class="fas fa-users"></i> Pengguna terdaftar</div>
            <div class="value" id="totalUsers">0</div>
        </div>
    </div>
</section>

<section class="charts">
    <div class="panel">
        <h3>Penjualan per produk</h3>
        <p class="sub-title">Total nilai penjualan tiap menu.</p>
        <div class="chart-box"><canvas id="salesChart"></canvas></div>
    </div>
    <div class="panel">
        <h3>Komposisi akun</h3>
        <p class="sub-title">Jumlah akun berdasarkan peran.</p>
        <div class="chart-box"><canvas id="userChart"></canvas></div>
    </div>
</section>
<?php
ob_start(); ?>
function animateNumber(el, end, duration) {
    const start = performance.now();
    (function tick(now) {
        const p = Math.min((now - start) / duration, 1);
        el.textContent = fmt(Math.floor(end * (1 - Math.pow(1 - p, 3))));
        if (p < 1) requestAnimationFrame(tick);
    })(start);
}
const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const run = (id, val) => reduce ? document.getElementById(id).textContent = fmt(val) : animateNumber(document.getElementById(id), val, 1200);
run('totalRevenue', <?= json_encode($total_revenue) ?>);
run('totalOrders', <?= json_encode($total_orders) ?>);
run('totalUsers', <?= json_encode($total_users) ?>);

new Chart(document.getElementById('userChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($roles) ?>,
        datasets: [{ data: <?= json_encode($counts) ?>, backgroundColor: ['#ff7f00', '#1c2024', '#9aa3ad', '#ffc27a'], borderWidth: 3, borderColor: '#fff' }]
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, padding: 18 } } } }
});

fetch('get_sales_data.php')
    .then(r => r.json())
    .then(data => {
        new Chart(document.getElementById('salesChart'), {
            type: 'bar',
            data: {
                labels: data.map(i => i.nama_produk),
                datasets: [{ data: data.map(i => i.total_harga), backgroundColor: '#ff7f00', hoverBackgroundColor: '#e66d00', borderRadius: 6, maxBarThickness: 44 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1c2024', padding: 10, displayColors: false, callbacks: { label: c => 'Rp ' + fmt(c.parsed.y) } } },
                scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#eceeeb' }, border: { display: false }, ticks: { callback: v => 'Rp ' + fmt(v) } } }
            }
        });
    })
    .catch(err => console.error('Gagal memuat data penjualan:', err));
<?php admin_footer(ob_get_clean());