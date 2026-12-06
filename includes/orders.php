<?php
/**
 * Logika pesanan: membuat pesanan, mengubah status, dan menjaga stok tetap konsisten.
 * Satu pesanan = beberapa baris di sales_report dengan order_code yang sama.
 */

const ORDER_STAT = ['Sedang Diproses', 'Sedang Diantar', 'Selesai', 'Dibatalkan'];
const PAY_STAT = ['Belum bayar', 'Sudah bayar', 'Kedaluwarsa'];
const PAY_COD = 'COD';
const PAY_MIDTRANS = 'Midtrans(E-Wallet, Kartu Kredit/Debit, Transfer Bank, QRIS)';

class OrderException extends RuntimeException
{
}

function app_log(string $file, string $message): void
{
    $dir = ROOT_PATH . '/storage';
    if (is_dir($dir) && is_writable($dir)) {
        @file_put_contents($dir . '/' . $file, '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}

function order_generate_code(): string
{
    return 'ARY-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function notify_admin(string $message): void
{
    $st = db()->prepare("INSERT INTO notifications (message, status, created_at) VALUES (?, 'unread', NOW())");
    if ($st) {
        $st->bind_param('s', $message);
        $st->execute();
        $st->close();
    }
}

/**
 * Buat pesanan dari keranjang. Stok dikunci dan dikurangi dalam satu transaksi.
 *
 * @param array $buyer  nama, telepon, alamat
 * @return array code, subtotal, fee, gross, items (untuk Midtrans)
 * @throws OrderException bila stok tidak cukup atau menu sudah tidak ada
 */
function order_create(int $userId, array $cart, array $buyer, string $method): array
{
    $conn = db();
    ksort($cart); // urutan tetap untuk mencegah deadlock
    $conn->begin_transaction();

    try {
        $lines = [];
        $subtotal = 0;

        foreach ($cart as $menuId => $item) {
            $st = $conn->prepare('SELECT id, nama, harga, stok FROM menu WHERE id = ? FOR UPDATE');
            $st->bind_param('i', $menuId);
            $st->execute();
            $p = $st->get_result()->fetch_assoc();
            $st->close();

            if (!$p) {
                throw new OrderException('Ada menu di keranjang yang sudah tidak tersedia. Silakan periksa kembali.');
            }
            $qty = (int) $item['kuantitas'];
            if ($qty < 1) {
                continue;
            }
            if ($qty > (int) $p['stok']) {
                throw new OrderException('Stok "' . $p['nama'] . '" tidak cukup. Tersisa ' . (int) $p['stok'] . ' porsi.');
            }

            $price = (int) round((float) $p['harga']);
            $lines[] = ['id' => (int) $p['id'], 'nama' => $p['nama'], 'price' => $price, 'qty' => $qty, 'total' => $price * $qty];
            $subtotal += $price * $qty;
        }

        if (!$lines) {
            throw new OrderException('Keranjang kosong.');
        }

        $fee = shipping_fee();
        $gross = $subtotal + $fee;
        $code = order_generate_code();

        $ins = $conn->prepare(
            "INSERT INTO sales_report
                (order_code, user_id, menu_id, nama_penerima, telepon, alamat, nama_produk, kuantitas,
                 total_harga, gross_amount, metode_pembayaran, stat, status_pembayaran, tanggal_transaksi)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Sedang Diproses', 'Belum bayar', NOW())"
        );
        $dec = $conn->prepare('UPDATE menu SET stok = stok - ? WHERE id = ? AND stok >= ?');

        foreach ($lines as $l) {
            $total = (float) $l['total'];
            $ins->bind_param(
                'siissssidis',
                $code, $userId, $l['id'], $buyer['nama'], $buyer['telepon'], $buyer['alamat'],
                $l['nama'], $l['qty'], $total, $gross, $method
            );
            if (!$ins->execute()) {
                throw new RuntimeException('Gagal menyimpan pesanan.');
            }
            $dec->bind_param('iii', $l['qty'], $l['id'], $l['qty']);
            $dec->execute();
            if ($dec->affected_rows < 1) {
                throw new OrderException('Stok "' . $l['nama'] . '" baru saja habis. Silakan periksa kembali.');
            }
        }
        $ins->close();
        $dec->close();

        $conn->commit();
    } catch (Throwable $ex) {
        $conn->rollback();
        throw $ex;
    }

    notify_admin('Pesanan baru ' . $code . ' dari ' . $buyer['nama'] . ' (' . count($lines) . ' menu, ' . rupiah($gross) . ', ' . $method . ')');

    $items = [];
    foreach ($lines as $l) {
        $items[] = ['id' => (string) $l['id'], 'price' => $l['price'], 'quantity' => $l['qty'], 'name' => mb_substr($l['nama'], 0, 50)];
    }
    if ($fee > 0) {
        $items[] = ['id' => 'ONGKIR', 'price' => $fee, 'quantity' => 1, 'name' => 'Ongkos kirim'];
    }

    return ['code' => $code, 'subtotal' => $subtotal, 'fee' => $fee, 'gross' => $gross, 'items' => $items];
}

/** Tambah (+) atau kurangi (-) stok menu sesuai baris pesanan. */
function order_stock_adjust(array $line, int $delta): bool
{
    $conn = db();
    $qty = abs($delta);

    if ($delta > 0) {
        if (!empty($line['menu_id'])) {
            $st = $conn->prepare('UPDATE menu SET stok = stok + ? WHERE id = ?');
            $st->bind_param('ii', $qty, $line['menu_id']);
        } else {
            $st = $conn->prepare('UPDATE menu SET stok = stok + ? WHERE nama = ?');
            $st->bind_param('is', $qty, $line['nama_produk']);
        }
        $st->execute();
        $st->close();
        return true; // menu yang sudah dihapus tidak menggagalkan pembatalan
    }

    if (!empty($line['menu_id'])) {
        $st = $conn->prepare('UPDATE menu SET stok = stok - ? WHERE id = ? AND stok >= ?');
        $st->bind_param('iii', $qty, $line['menu_id'], $qty);
    } else {
        $st = $conn->prepare('UPDATE menu SET stok = stok - ? WHERE nama = ? AND stok >= ?');
        $st->bind_param('isi', $qty, $line['nama_produk'], $qty);
    }
    $st->execute();
    $ok = $st->affected_rows > 0;
    $st->close();
    return $ok;
}

/**
 * Ubah status pengiriman satu baris pesanan dan sesuaikan stok.
 * Harus dipanggil di dalam transaksi milik pemanggil.
 *
 * @return string|null pesan error, atau null jika berhasil
 */
function order_line_set_stat(int $id, string $new): ?string
{
    if (!in_array($new, ORDER_STAT, true)) {
        return 'Status tidak valid.';
    }
    $conn = db();
    $st = $conn->prepare('SELECT id, menu_id, nama_produk, kuantitas, stat FROM sales_report WHERE id = ? FOR UPDATE');
    $st->bind_param('i', $id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$row) {
        return 'Pesanan tidak ditemukan.';
    }
    if ($row['stat'] === $new) {
        return null;
    }

    $qty = (int) $row['kuantitas'];
    if ($row['stat'] !== 'Dibatalkan' && $new === 'Dibatalkan') {
        order_stock_adjust($row, $qty);
    } elseif ($row['stat'] === 'Dibatalkan' && $new !== 'Dibatalkan') {
        if (!order_stock_adjust($row, -$qty)) {
            return 'Stok "' . $row['nama_produk'] . '" tidak cukup untuk mengaktifkan kembali pesanan ini.';
        }
    }

    $up = $conn->prepare('UPDATE sales_report SET stat = ? WHERE id = ?');
    $up->bind_param('si', $new, $id);
    $up->execute();
    $up->close();
    return null;
}

/**
 * Batalkan semua baris milik satu pesanan (stok dikembalikan).
 *
 * @param int[]       $ids        id baris sales_report
 * @param string|null $payStatus  jika diisi, status bayar baris yang belum dibayar ikut diubah
 */
function order_cancel(array $ids, ?string $payStatus = null): ?string
{
    $ids = array_values(array_filter(array_map('intval', $ids)));
    if (!$ids) {
        return 'Pesanan tidak ditemukan.';
    }
    $conn = db();
    $conn->begin_transaction();
    try {
        foreach ($ids as $id) {
            $err = order_line_set_stat($id, 'Dibatalkan');
            if ($err) {
                throw new OrderException($err);
            }
            if ($payStatus !== null && in_array($payStatus, PAY_STAT, true)) {
                $up = $conn->prepare("UPDATE sales_report SET status_pembayaran = ? WHERE id = ? AND status_pembayaran = 'Belum bayar'");
                $up->bind_param('si', $payStatus, $id);
                $up->execute();
                $up->close();
            }
        }
        $conn->commit();
    } catch (Throwable $ex) {
        $conn->rollback();
        return $ex instanceof OrderException ? $ex->getMessage() : 'Pesanan gagal dibatalkan.';
    }
    return null;
}

function order_ids_by_code(string $code): array
{
    $ids = [];
    foreach (query('SELECT id FROM sales_report WHERE order_code = ?', 's', [$code]) as $r) {
        $ids[] = (int) $r['id'];
    }
    return $ids;
}

/** Tandai lunas (dipanggil webhook Midtrans). Idempoten. */
function order_mark_paid(string $code): bool
{
    $st = db()->prepare("UPDATE sales_report SET status_pembayaran = 'Sudah bayar'
                         WHERE order_code = ? AND status_pembayaran = 'Belum bayar' AND stat != 'Dibatalkan'");
    $st->bind_param('s', $code);
    $st->execute();
    $changed = $st->affected_rows > 0;
    $st->close();
    if ($changed) {
        notify_admin('Pembayaran pesanan ' . $code . ' sudah diterima.');
    }
    return $changed;
}

function order_expected_gross(string $code): ?int
{
    $rows = query('SELECT gross_amount FROM sales_report WHERE order_code = ? LIMIT 1', 's', [$code]);
    return $rows ? (int) $rows[0]['gross_amount'] : null;
}

/**
 * Pesanan milik satu pengguna, dikelompokkan per order_code.
 * Baris lama tanpa order_code tampil sebagai pesanan sendiri.
 */
function orders_for_user(int $userId): array
{
    $rows = query(
        'SELECT * FROM sales_report WHERE user_id = ? AND delete_at IS NULL ORDER BY id DESC',
        'i',
        [$userId]
    );
    $groups = [];
    foreach ($rows as $r) {
        $key = !empty($r['order_code']) ? $r['order_code'] : 'row' . $r['id'];
        if (!isset($groups[$key])) {
            $groups[$key] = [
                'key' => $key,
                'code' => $r['order_code'] ?? null,
                'lines' => [],
                'total' => 0.0,
                'stat' => $r['stat'],
                'bayar' => $r['status_pembayaran'],
                'metode' => $r['metode_pembayaran'],
                'tanggal' => $r['tanggal_transaksi'],
                'penerima' => $r['nama_penerima'],
                'alamat' => $r['alamat'],
                'snap_token' => $r['snap_token'] ?? null,
            ];
        }
        $groups[$key]['lines'][] = $r;
        $groups[$key]['total'] += (float) $r['total_harga'];
    }
    return array_values($groups);
}

function order_group_cancellable(array $g): bool
{
    return $g['stat'] === 'Sedang Diproses' && $g['bayar'] === 'Belum bayar';
}

function order_group_payable(array $g): bool
{
    return !empty($g['code'])
        && strpos((string) $g['metode'], 'Midtrans') === 0
        && $g['bayar'] === 'Belum bayar'
        && $g['stat'] !== 'Dibatalkan';
}

function order_group_deletable(array $g): bool
{
    return $g['stat'] === 'Selesai' || $g['stat'] === 'Dibatalkan' || $g['bayar'] === 'Kedaluwarsa';
}
