<?php
require_once __DIR__ . '/_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_user'])) {
    csrf_verify();
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = in_array($_POST['role'] ?? '', ['admin', 'user'], true) ? $_POST['role'] : 'user';
    $error = null;

    if (!preg_match('/^[a-zA-Z0-9]{3,15}$/', $username)) {
        $error = 'Username harus 3-15 karakter dan hanya berisi huruf dan angka.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        $st = $conn->prepare("SELECT username FROM users WHERE username = ? OR email = ? LIMIT 1");
        $st->bind_param('ss', $username, $email);
        $st->execute();
        if ($dup = $st->get_result()->fetch_assoc()) {
            $error = ($dup['username'] === $username) ? 'Username sudah terdaftar.' : 'Email sudah terdaftar.';
        }
    }

    if ($error) {
        flash_set('err', $error);
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $st = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $st->bind_param('ssss', $username, $email, $hash, $role);
        $st->execute() ? flash_set('ok', 'Pengguna berhasil ditambahkan.') : flash_set('err', 'Pengguna gagal ditambahkan.');
    }
    go('users.php');
}

$users = $conn->query("SELECT username, email, role FROM users ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

admin_header('Users', 'users');
?>
<div class="page-head">
    <div>
        <h2>Pengguna</h2>
        <p>Tambah akun admin atau pelanggan baru.</p>
    </div>
</div>

<section class="panel narrow">
    <h3>Tambah pengguna</h3>
    <p class="sub-title">Password disimpan dalam bentuk terenkripsi.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="tambah_user" value="1">
        <div class="grid-2">
            <div class="field"><label for="username">Nama pengguna</label><input type="text" id="username" name="username" class="input" placeholder="3-15 huruf atau angka" required></div>
            <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" class="input" placeholder="nama@email.com" required></div>
            <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" class="input" minlength="6" autocomplete="new-password" required></div>
            <div class="field">
                <label for="role">Peran</label>
                <select id="role" name="role" class="input"><option value="user">User</option><option value="admin">Admin</option></select>
            </div>
        </div>
        <div class="form-actions"><button type="submit" class="btn-x primary"><i class="fas fa-plus"></i> Tambah pengguna</button></div>
    </form>
</section>

<section class="panel">
    <div class="toolbar"><h3 style="margin:0">Daftar pengguna</h3><span class="count"><?= count($users) ?> akun</span></div>
    <div class="table-responsive">
        <table class="tbl">
            <thead><tr><th>No</th><th>Nama</th><th>Email</th><th>Peran</th></tr></thead>
            <tbody>
                <?php foreach ($users as $i => $u): ?>
                    <tr>
                        <td class="num"><?= $i + 1 ?></td>
                        <td class="strong"><?= e($u['username']) ?></td>
                        <td><?= e($u['email']) ?></td>
                        <td><span class="pill <?= $u['role'] === 'admin' ? 'b-warn' : 'b-mute' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_footer();