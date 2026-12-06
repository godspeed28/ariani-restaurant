<?php
require_once __DIR__ . '/_auth.php';
require_once __DIR__ . '/../logic/add_ad_logic.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $message = handleAdSubmission($conn);
    if (is_string($message) && $message !== '') {
        flash_set('info', $message);
    }
}

require_once __DIR__ . '/_layout.php';

$ads = $conn->query("SELECT id, title, content, image_url, is_active, end_date FROM ads ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

admin_header('Ads', 'ads');
?>
<div class="page-head">
    <div>
        <h2>Iklan</h2>
        <p>Atur iklan yang tampil di halaman pelanggan.</p>
    </div>
</div>

<section class="panel narrow">
    <h3>Tambah iklan</h3>
    <p class="sub-title">Iklan otomatis berakhir pada tanggal yang Anda pilih.</p>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="field"><label for="title">Judul iklan</label><input type="text" id="title" name="title" class="input" placeholder="Contoh: Diskon akhir pekan" required></div>
        <div class="field"><label for="content">Isi iklan</label><textarea id="content" name="content" class="input" rows="4" placeholder="Tulis isi iklan" required></textarea></div>
        <div class="grid-2">
            <div class="field"><label for="image">Gambar</label><input type="file" id="image" name="image" class="input" accept="image/*"></div>
            <div class="field"><label for="end_date">Berakhir pada</label><input type="datetime-local" id="end_date" name="end_date" class="input" required></div>
        </div>
        <div class="form-actions"><button type="submit" class="btn-x primary"><i class="fas fa-plus"></i> Tambah iklan</button></div>
    </form>
</section>

<?php if (!$ads): ?>
    <div class="panel empty">Belum ada iklan. Tambahkan iklan pertama lewat formulir di atas.</div>
<?php else: ?>
    <div class="ads-grid">
        <?php foreach ($ads as $ad): ?>
            <article class="ad">
                <?php if (!empty($ad['image_url'])): ?><img src="../img/<?= e($ad['image_url']) ?>" alt="<?= e($ad['title']) ?>"><?php endif; ?>
                <div class="body">
                    <div><span class="pill <?= $ad['is_active'] ? 'b-ok' : 'b-mute' ?>"><?= $ad['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></div>
                    <h4><?= e($ad['title']) ?></h4>
                    <p><?= e($ad['content']) ?></p>
                    <div class="countdown" data-end="<?= e($ad['end_date']) ?>"></div>
                    <div class="row-actions">
                        <form method="post" action="toggle_ad.php" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
                            <input type="hidden" name="status" value="<?= $ad['is_active'] ? 0 : 1 ?>">
                            <button type="submit" class="btn-x sm"><?= $ad['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <a href="edit_ad.php?id=<?= (int) $ad['id'] ?>" class="btn-x sm"><i class="fas fa-pen"></i> Edit</a>
                        <form method="post" action="delete_ad.php" class="inline" onsubmit="return confirm('Hapus iklan ini?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $ad['id'] ?>">
                            <button type="submit" class="btn-x sm danger"><i class="fas fa-trash"></i> Hapus</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php
ob_start(); ?>
const els = [...document.querySelectorAll('.countdown')];
function tick() {
    const now = Date.now();
    els.forEach(el => {
        const d = new Date(el.dataset.end.replace(' ', 'T')).getTime() - now;
        if (isNaN(d)) { el.textContent = ''; return; }
        if (d < 0) { el.textContent = 'Iklan sudah berakhir'; return; }
        const h = Math.floor(d / 36e5), m = Math.floor(d % 36e5 / 6e4), s = Math.floor(d % 6e4 / 1e3);
        el.textContent = 'Berakhir dalam ' + Math.floor(h / 24) + ' hari ' + (h % 24) + ' jam ' + m + ' menit ' + s + ' detik';
    });
}
tick(); setInterval(tick, 1000);
<?php admin_footer(ob_get_clean());