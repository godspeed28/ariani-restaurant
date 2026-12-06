<?php
/**
 * Akses data menu dan unggah gambar. Semua query memakai prepared statement.
 */

const MENU_KATEGORI = ['Makanan', 'Minuman', 'Camilan'];

/** Jalankan query dan kembalikan semua baris. Parameter opsional lewat prepared statement. */
function query(string $sql, string $types = '', array $params = []): array
{
    $conn = db();
    if ($params) {
        $st = $conn->prepare($sql);
        if (!$st) {
            return [];
        }
        $st->bind_param($types, ...$params);
        $st->execute();
        $res = $st->get_result();
        $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        $st->close();
        return $rows;
    }
    $res = $conn->query($sql);
    return $res instanceof mysqli_result ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function find_menu(int $id): ?array
{
    $rows = query('SELECT * FROM menu WHERE id = ?', 'i', [$id]);
    return $rows[0] ?? null;
}

function cari(string $keyword): array
{
    $like = '%' . $keyword . '%';
    return query(
        'SELECT * FROM menu WHERE nama LIKE ? OR kategori LIKE ? OR CAST(harga AS CHAR) LIKE ? ORDER BY id',
        'sss',
        [$like, $like, $like]
    );
}

/* ---------- Gambar ---------- */

/**
 * Simpan gambar unggahan ke folder img/.
 * @return array [nama_file|null, pesan_error|null]
 */
function save_uploaded_image(array $file, int $maxBytes = 2097152): array
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        return [null, 'Pilih gambar terlebih dahulu.'];
    }
    if ($error !== UPLOAD_ERR_OK) {
        return [null, 'Gambar gagal diunggah. Coba lagi.'];
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return [null, 'Ukuran gambar terlalu besar (maksimal ' . round($maxBytes / 1048576, 1) . ' MB).'];
    }

    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if ($info === false || !isset($types[$info[2]])) {
        return [null, 'File harus berupa gambar JPG, PNG, atau WEBP.'];
    }

    $name = bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], ROOT_PATH . '/img/' . $name)) {
        return [null, 'Gambar gagal disimpan di server.'];
    }
    return [$name, null];
}

function image_in_use(string $file): bool
{
    $a = query('SELECT 1 FROM menu WHERE gambar = ? LIMIT 1', 's', [$file]);
    $b = query('SELECT 1 FROM ads WHERE image_url = ? LIMIT 1', 's', [$file]);
    return $a || $b;
}

/** Hapus file gambar unggahan jika tidak dipakai lagi. Aset bawaan (logo, header) tidak pernah disentuh. */
function remove_image(?string $file): void
{
    if (!$file || !preg_match('/^[0-9a-f]{13,16}\.(jpg|jpeg|png|webp)$/', $file)) {
        return;
    }
    if (!image_in_use($file)) {
        $path = ROOT_PATH . '/img/' . $file;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/* ---------- CRUD menu ---------- */

function menu_validate(array $d): array
{
    $nama = trim((string) ($d['nama'] ?? ''));
    $kategori = (string) ($d['kategori'] ?? '');
    $harga = filter_var($d['harga'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $stok = filter_var($d['stok'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    if ($nama === '' || mb_strlen($nama) > 100) {
        return [null, 'Nama menu wajib diisi (maksimal 100 karakter).'];
    }
    if (!in_array($kategori, MENU_KATEGORI, true)) {
        return [null, 'Kategori tidak valid.'];
    }
    if ($harga === false) {
        return [null, 'Harga harus berupa angka 0 atau lebih.'];
    }
    if ($stok === false) {
        return [null, 'Stok harus berupa angka 0 atau lebih.'];
    }
    return [['nama' => $nama, 'kategori' => $kategori, 'harga' => $harga, 'stok' => $stok], null];
}

/** @return string|null pesan error, atau null jika berhasil */
function menu_create(array $post, array $file): ?string
{
    [$d, $err] = menu_validate($post);
    if ($err) {
        return $err;
    }
    [$gambar, $err] = save_uploaded_image($file);
    if ($err) {
        return $err;
    }

    $st = db()->prepare('INSERT INTO menu (nama, harga, gambar, kategori, stok) VALUES (?, ?, ?, ?, ?)');
    $st->bind_param('sissi', $d['nama'], $d['harga'], $gambar, $d['kategori'], $d['stok']);
    if (!$st->execute()) {
        remove_image($gambar);
        return 'Menu gagal disimpan.';
    }
    return null;
}

/** @return string|null pesan error, atau null jika berhasil */
function menu_update(int $id, array $post, array $file): ?string
{
    $current = find_menu($id);
    if (!$current) {
        return 'Menu tidak ditemukan.';
    }
    [$d, $err] = menu_validate($post);
    if ($err) {
        return $err;
    }

    $gambar = $current['gambar'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        [$baru, $err] = save_uploaded_image($file);
        if ($err) {
            return $err;
        }
        $gambar = $baru;
    }

    $st = db()->prepare('UPDATE menu SET nama = ?, harga = ?, gambar = ?, kategori = ?, stok = ? WHERE id = ?');
    $st->bind_param('sissii', $d['nama'], $d['harga'], $gambar, $d['kategori'], $d['stok'], $id);
    if (!$st->execute()) {
        if ($gambar !== $current['gambar']) {
            remove_image($gambar);
        }
        return 'Menu gagal diperbarui.';
    }
    if ($gambar !== $current['gambar']) {
        remove_image($current['gambar']);
    }
    return null;
}

function menu_delete(int $id): bool
{
    $current = find_menu($id);
    if (!$current) {
        return false;
    }
    $st = db()->prepare('DELETE FROM menu WHERE id = ?');
    $st->bind_param('i', $id);
    $ok = $st->execute() && $st->affected_rows > 0;
    if ($ok) {
        remove_image($current['gambar']);
    }
    return $ok;
}
