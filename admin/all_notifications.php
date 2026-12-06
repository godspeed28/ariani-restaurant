<?php
require_once __DIR__ . '/_layout.php';

$all = $conn->query("SELECT * FROM notifications ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);

admin_header('Notifikasi', '');
?>
<div class="page-head"><div><h2>Semua notifikasi</h2><p>Riwayat pemberitahuan terbaru di atas.</p></div></div>

<section class="panel">
    <?php if (!$all): ?>
        <div class="empty">Belum ada notifikasi.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="tbl">
                <thead><tr><th>Pesan</th><th>Waktu</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($all as $n): ?>
                        <tr>
                            <td><?= e(html_entity_decode($n['message'])) ?></td>
                            <td style="white-space:nowrap"><?= e($n['created_at']) ?></td>
                            <td><span class="pill <?= $n['status'] === 'unread' ? 'b-warn' : 'b-ok' ?>"><?= $n['status'] === 'unread' ? 'Belum dibaca' : 'Sudah dibaca' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php admin_footer();