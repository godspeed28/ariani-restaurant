<?php
require_once __DIR__ . '/_layout.php';

$id = (int) ($_GET['id'] ?? 0);
$st = $conn->prepare("SELECT * FROM ads WHERE id = ?");
$st->bind_param('i', $id);
$st->execute();
$ad = $st->get_result()->fetch_assoc();

if (!$ad) {
    flash_set('err', 'Iklan tidak ditemukan.');
    go('add_ad.php');
}

if (isset($_POST['update'])) {
    csrf_verify();
    $title = trim($_POST['title'] ?? '') ?: $ad['title'];
    $content = trim($_POST['content'] ?? '') ?: $ad['content'];
    $ts = strtotime($_POST['end_date'] ?? '');
    $end_date = $ts ? date('Y-m-d H:i:s', $ts) : $ad['end_date'];
    $image = $ad['image_url'];

    if (!empty($_FILES['image_url']['name'])) {
        [$baru, $err] = save_uploaded_image($_FILES['image_url'], 5 * 1024 * 1024);
        if ($err) {
            flash_set('err', $err);
            go('edit_ad.php?id=' . $id);
        }
        $image = $baru;
    }

    // Disimpan apa adanya; di-escape saat ditampilkan (bukan saat disimpan)
    $st = $conn->prepare("UPDATE ads SET title = ?, content = ?, image_url = ?, end_date = ? WHERE id = ?");
    $st->bind_param('ssssi', $title, $content, $image, $end_date, $id);
    if ($st->execute()) {
        if ($image !== $ad['image_url']) {
            remove_image($ad['image_url']);
        }
        flash_set('ok', 'Iklan berhasil diperbarui.');
    } else {
        flash_set('err', 'Iklan gagal diperbarui.');
    }
    go('add_ad.php');
}

admin_header('Edit iklan', 'ads');
?>
<div class="page-head"><div><h2>Edit iklan</h2><p>Ubah isi, gambar, atau waktu berakhir iklan.</p></div></div>

<section class="panel narrow">
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="field"><label for="title">Judul iklan</label><input type="text" id="title" name="title" class="input" value="<?= e($ad['title']) ?>" required></div>
        <div class="field"><label for="content">Isi iklan</label><textarea id="content" name="content" class="input" rows="5" required><?= e($ad['content']) ?></textarea></div>
        <div class="field">
            <label for="image_url">Gambar</label>
            <?php if ($ad['image_url']): ?><img class="img-preview" style="margin:0 0 10px" src="../img/<?= e($ad['image_url']) ?>" alt="Gambar saat ini"><?php endif; ?>
            <input type="file" id="image_url" name="image_url" class="input" accept="image/*">
            <div class="hint">Kosongkan jika tidak ingin mengganti gambar.</div>
        </div>
        <div class="field"><label for="end_date">Berakhir pada</label><input type="datetime-local" id="end_date" name="end_date" class="input" value="<?= e(date('Y-m-d\TH:i', strtotime($ad['end_date']))) ?>" required></div>
        <div class="form-actions">
            <button type="submit" name="update" class="btn-x primary"><i class="fas fa-floppy-disk"></i> Simpan</button>
            <a href="add_ad.php" class="btn-x">Batal</a>
        </div>
    </form>
</section>
<?php admin_footer();