<?php
// Konfigurasi koneksi PostgreSQL (sesuaikan password jika berbeda)
$host = 'localhost';
$port = '5432';
$dbname = 'hanif_official_store';
$user = 'postgres';
$password = '123'; // <-- Ganti dengan password PostgreSQL kamu jika berbeda

$conn = @pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password");
if (!$conn) {
    $err = error_get_last();
    $detail = $err['message'] ?? 'Pastikan PostgreSQL sudah berjalan dan database hanif_official_store sudah dibuat.';
    die(
        '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Koneksi Database Gagal</title>' .
        '<style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#0f172a;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}' .
        '.box{max-width:540px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:28px;box-shadow:0 4px 20px rgba(0,0,0,.06);}' .
        'h2{margin:0 0 10px;color:#b91c1c;font-size:20px;}p{margin:0 0 12px;line-height:1.5;font-size:14px;color:#334155;}' .
        'code{background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:13px;}</style></head><body>' .
        '<div class="box"><h2>Koneksi ke PostgreSQL Gagal</h2>' .
        '<p>Tidak dapat terhubung ke database <code>' . htmlspecialchars($dbname, ENT_QUOTES, 'UTF-8') . '</code> di <code>' . htmlspecialchars("$host:$port", ENT_QUOTES, 'UTF-8') . '</code>.</p>' .
        '<p>Cek pengaturan <code>$password</code> di <code>db.php</code>, pastikan service PostgreSQL aktif, dan <code>database.sql</code> sudah dijalankan.</p>' .
        '<p style="color:#64748b;font-size:12px;">Detail: ' . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') . '</p></div></body></html>'
    );
}

pg_set_client_encoding($conn, 'UTF8');

/**
 * Eksekusi query parameterized. Mengembalikan resource/result atau false.
 */
function q(string $sql, array $params = [])
{
    global $conn;
    $norm = [];
    foreach ($params as $p) {
        $norm[] = ($p === '') ? null : $p;
    }
    return @pg_query_params($conn, $sql, $norm);
}

/**
 * Ambil semua baris hasil query sebagai array asosiatif (keys lowercase).
 */
function rows(string $sql, array $params = []): array
{
    $res = q($sql, $params);
    if (!$res) {
        return [];
    }
    $data = pg_fetch_all($res);
    return $data === false ? [] : $data;
}

/**
 * Ambil satu baris pertama hasil query, atau null jika kosong.
 */
function one(string $sql, array $params = []): ?array
{
    $res = q($sql, $params);
    if (!$res) {
        return null;
    }
    $row = pg_fetch_assoc($res);
    return $row === false ? null : $row;
}

/**
 * Escape string untuk output HTML yang aman.
 */
function e($s): string
{
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka ke Rupiah Indonesia.
 */
function rupiah($n): string
{
    return 'Rp ' . number_format((float)($n ?? 0), 0, ',', '.');
}

/**
 * Generate ID berikutnya berdasarkan pola PREFIX + angka (misal PSN009).
 */
function next_id(string $table, string $col, string $prefix, int $pad = 3): string
{
    if (!preg_match('/^[a-z0-9_]+$/i', $table) || !preg_match('/^[a-z0-9_]+$/i', $col)) {
        return $prefix . str_pad('1', $pad, '0', STR_PAD_LEFT);
    }
    $pattern = '^' . preg_quote($prefix, '/') . '[0-9]+$';
    $startPos = strlen($prefix) + 1;
    $sql = "SELECT COALESCE(MAX(CAST(SUBSTRING($col FROM $startPos) AS INTEGER)), 0) AS max_num
            FROM $table
            WHERE $col ~ $1";
    $row = one($sql, [$pattern]);
    $next = ((int)($row['max_num'] ?? 0)) + 1;
    return $prefix . str_pad((string)$next, $pad, '0', STR_PAD_LEFT);
}

/**
 * Ubah pesan error PostgreSQL menjadi pesan yang ramah dibaca pengguna.
 */
function friendly_pg_error(string $raw): string
{
    if ($raw === '') {
        return 'Terjadi kesalahan pada database.';
    }
    if (stripos($raw, 'chk_stok') !== false) {
        return 'Stok tidak cukup untuk transaksi ini (stok tidak boleh kurang dari 0).';
    }
    if (stripos($raw, 'foreign key') !== false && (stripos($raw, 'still referenced') !== false || stripos($raw, 'update or delete') !== false)) {
        return 'Data masih dipakai tabel lain, tidak bisa dihapus.';
    }
    if (stripos($raw, 'foreign key') !== false) {
        return 'Referensi data induk tidak ditemukan atau tidak valid.';
    }
    if (stripos($raw, 'duplicate key') !== false || stripos($raw, 'unique constraint') !== false) {
        return 'Data duplikat: ID atau nilai unik sudah terdaftar.';
    }
    if (stripos($raw, 'check constraint') !== false) {
        return 'Nilai input melanggar aturan validasi (CHECK constraint): ' . $raw;
    }
    if (stripos($raw, 'not-null') !== false || stripos($raw, 'null value') !== false) {
        return 'Semua kolom wajib harus diisi.';
    }
    return 'Kesalahan database: ' . $raw;
}

// ============================================================================
// HELPER SESSION, FLASH, & AUTHENTICATION
// ============================================================================

function set_flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function redirect_to(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_owner(): bool
{
    $u = current_user();
    return $u !== null && strtolower((string)($u['jabatan'] ?? '')) === 'owner';
}

function require_login(string $basePath = '../'): void
{
    if (!current_user()) {
        set_flash('error', 'Silakan login terlebih dahulu.');
        redirect_to($basePath . 'index.php');
    }
}

function require_role(string $role, string $basePath = '../'): void
{
    require_login($basePath);
    if ($role === 'owner' && !is_owner()) {
        set_flash('error', 'Akses ditolak: halaman ini khusus Owner.');
        redirect_to($basePath . 'pekerja/index.php');
    }
    if ($role === 'pekerja' && is_owner()) {
        redirect_to($basePath . 'owner/index.php');
    }
}

// ============================================================================
// HELPER UI (Badge & Tabel Laporan)
// ============================================================================

function status_badge(string $val): string
{
    $v = strtolower(trim($val));
    $cls = 'badge-neutral';
    if (in_array($v, ['selesai', 'lunas', 'diterima', 'owner'], true)) {
        $cls = 'badge-success';
    } elseif (in_array($v, ['diproses', 'dikirim', 'online', 'admin shopee'], true)) {
        $cls = 'badge-info';
    } elseif (in_array($v, ['pending', 'dikemas', 'hampir habis'], true)) {
        $cls = 'badge-warning';
    } elseif (in_array($v, ['batal', 'gagal', 'habis'], true)) {
        $cls = 'badge-danger';
    } elseif (in_array($v, ['offline', 'kasir'], true)) {
        $cls = 'badge-purple';
    }
    return '<span class="badge ' . $cls . '">' . e($val) . '</span>';
}

function render_table(array $data, string $emptyMsg = 'Belum ada data.'): void
{
    if (empty($data)) {
        echo '<p class="empty-msg">' . e($emptyMsg) . '</p>';
        return;
    }
    $headers = array_keys($data[0]);
    echo '<div class="table-wrap"><table><thead><tr>';
    foreach ($headers as $h) {
        echo '<th>' . e($h) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($data as $row) {
        echo '<tr>';
        foreach ($headers as $h) {
            $val = $row[$h] ?? '';
            if (stripos($h, 'status') !== false && $val !== '') {
                echo '<td>' . status_badge((string)$val) . '</td>';
            } elseif ((stripos($h, '(rp)') !== false || stripos($h, 'total harga') !== false || stripos($h, 'subtotal') !== false || $h === 'Harga' || stripos($h, 'jumlah bayar') !== false) && is_numeric($val)) {
                echo '<td class="num">' . e(rupiah($val)) . '</td>';
            } else {
                echo '<td>' . e($val) . '</td>';
            }
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
