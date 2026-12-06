<?php
require_once __DIR__ . '/_layout.php';

$st = $conn->prepare("SELECT username, email, role FROM users WHERE username = ? AND role = 'admin'");
$st->bind_param('s', $_SESSION['username']);
$st->execute();
$admin = $st->get_result()->fetch_assoc();

if (!$admin) {
    flash_set('err', 'Akun admin tidak ditemukan. Silakan masuk kembali.');
    go('../post_logout.php');
}

admin_header('Profil', '');
?>
<div class="page-head"><div><h2>Profil admin</h2><p>Lihat dan ubah data akun Anda.</p></div></div>

<section class="panel narrow">
    <h3>Informasi akun</h3>
    <table class="tbl" style="margin-top:12px">
        <tr><th style="width:120px">Nama</th><td class="strong"><?= e($admin['username']) ?></td></tr>
        <tr><th>Email</th><td><?= e($admin['email']) ?></td></tr>
        <tr><th>Peran</th><td><span class="pill b-warn"><?= e(ucfirst($admin['role'])) ?></span></td></tr>
    </table>
</section>

<section class="panel narrow">
    <h3>Edit profil</h3>
    <p class="sub-title">Kosongkan password jika tidak ingin menggantinya.</p>
    <form action="update_profil.php" method="post">
        <?= csrf_field() ?>
        <div class="field"><label for="username">Nama</label><input type="text" id="username" name="username" class="input" value="<?= e($admin['username']) ?>" required></div>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" class="input" value="<?= e($admin['email']) ?>" required></div>
        <div class="field"><label for="password">Password baru</label><input type="password" id="password" name="password" class="input" minlength="6" autocomplete="new-password"></div>
        <div class="form-actions"><button type="submit" class="btn-x primary"><i class="fas fa-floppy-disk"></i> Simpan perubahan</button></div>
    </form>
</section>
<?php admin_footer();