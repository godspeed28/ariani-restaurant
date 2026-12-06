<?php
// Formulir menu, dipakai add_product.php ($menu = null) dan update.php ($menu = data menu).
$edit = !empty($menu);
?>
<div class="page-head"><div><h2><?= $edit ? 'Edit menu' : 'Tambah menu' ?></h2><p>Lengkapi data menu di bawah ini.</p></div></div>

<section class="panel narrow">
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <?php if ($edit): ?>
            <input type="hidden" name="id" value="<?= (int) $menu['id'] ?>">
            <input type="hidden" name="gambarLama" value="<?= e($menu['gambar']) ?>">
        <?php endif; ?>

        <div class="grid-2">
            <div class="field"><label for="nama">Nama menu</label><input type="text" id="nama" name="nama" class="input" value="<?= e($menu['nama'] ?? '') ?>" placeholder="Contoh: Nasi goreng" required></div>
            <div class="field">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="input" required>
                    <?php foreach (['Makanan', 'Minuman', 'Camilan'] as $k): ?>
                        <option <?= ($menu['kategori'] ?? '') === $k ? 'selected' : '' ?>><?= $k ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="harga">Harga (Rp)</label><input type="number" id="harga" name="harga" class="input" min="0" value="<?= e($menu['harga'] ?? '') ?>" placeholder="15000" required></div>
            <div class="field"><label for="stok">Stok</label><input type="number" id="stok" name="stok" class="input" min="0" value="<?= e($menu['stok'] ?? '') ?>" placeholder="20" required></div>
        </div>

        <div class="field">
            <label for="gambar">Gambar</label>
            <?php if ($edit): ?><img id="currentImage" class="img-preview" style="margin:0 0 10px" src="../img/<?= e($menu['gambar']) ?>" alt="Gambar saat ini"><?php endif; ?>
            <input type="file" id="gambar" name="gambar" class="input" accept="image/*" <?= $edit ? '' : 'required' ?> onchange="previewImage(event)">
            <?php if ($edit): ?><div class="hint">Kosongkan jika tidak ingin mengganti gambar.</div><?php endif; ?>
            <img id="preview" class="img-preview" alt="Pratinjau gambar baru" hidden>
        </div>

        <div class="form-actions">
            <button type="submit" name="submit" class="btn-x primary"><i class="fas fa-floppy-disk"></i> Simpan</button>
            <a href="product.php" class="btn-x">Batal</a>
        </div>
    </form>
</section>
<script>
function previewImage(e) {
    const p = document.getElementById('preview'), c = document.getElementById('currentImage'), f = e.target.files[0];
    if (f) { p.src = URL.createObjectURL(f); p.hidden = false; if (c) c.hidden = true; }
    else { p.hidden = true; if (c) c.hidden = false; }
}
</script>