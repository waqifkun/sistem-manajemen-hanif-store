<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require '../db.php';
require_role('pekerja', '../');

$me = current_user();

// Hanya halaman operasional yang diizinkan untuk Pekerja
$ALLOWED_PAGES = ['dashboard', 'produk', 'pelanggan', 'pesanan', 'pengiriman'];
$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? '';
$idParam = $_GET['id'] ?? '';

if (!in_array($page, $ALLOWED_PAGES, true)) {
    set_flash('error', 'Akses ditolak: halaman tersebut khusus Owner.');
    redirect_to('?page=dashboard');
}

// Konfigurasi edit terbatas untuk Pengiriman
$EDITABLE_TX = [
    'pengiriman' => [
        'table' => 'pengiriman',
        'pk' => 'pengirimanid',
        'label' => 'Pengiriman',
        'search' => ['pg.pengirimanid', 'pg.pesananid', 'pg.kurir', 'pg.noresi', 'pg.alamattujuan', 'pg.statuskirim', 'pl.nama'],
        'fields' => [
            ['name' => 'pengirimanid', 'label' => 'ID Pengiriman', 'type' => 'text', 'readonly' => true],
            ['name' => 'pesananid', 'label' => 'ID Pesanan', 'type' => 'text', 'readonly' => true],
            ['name' => 'kurir', 'label' => 'Kurir / Ekspedisi', 'type' => 'text', 'required' => true],
            ['name' => 'noresi', 'label' => 'Nomor Resi', 'type' => 'text', 'required' => true],
            ['name' => 'alamattujuan', 'label' => 'Alamat Tujuan', 'type' => 'text', 'required' => true],
            ['name' => 'statuskirim', 'label' => 'Status Kirim', 'type' => 'select', 'required' => true, 'options' => ['Dikemas', 'Dikirim', 'Diterima']],
        ],
    ],
];

// ============================================================================
// HANDLER POST
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postPage = $_POST['page'] ?? $page;
    $postAction = $_POST['action'] ?? '';

    if (!in_array($postPage, ['pesanan', 'pengiriman'], true)) {
        set_flash('error', 'Akses ditolak: aksi ini khusus Owner.');
        redirect_to('?page=dashboard');
    }

    if (isset($EDITABLE_TX[$postPage])) {
        if ($postAction !== 'save' || ($_POST['mode'] ?? '') !== 'edit') {
            set_flash('error', 'Akses ditolak.');
            redirect_to('?page=' . $postPage);
        }
        $cfg = $EDITABLE_TX[$postPage];
        $tbl = $cfg['table'];
        $pk = $cfg['pk'];
        $origId = trim($_POST['orig_id'] ?? '');

        $setParts = [];
        $params = [];
        $idx = 1;
        foreach ($cfg['fields'] as $f) {
            if (!empty($f['readonly'])) {
                continue;
            }
            $fname = $f['name'];
            $setParts[] = $fname . ' = $' . $idx;
            $params[] = trim((string)($_POST[$fname] ?? ''));
            $idx++;
        }
        $params[] = $origId;
        $sql = "UPDATE $tbl SET " . implode(', ', $setParts) . " WHERE $pk = $" . $idx;
        if (q($sql, $params)) {
            set_flash('success', $cfg['label'] . " ($origId) berhasil diperbarui.");
            redirect_to('?page=' . $postPage);
        } else {
            set_flash('error', friendly_pg_error(pg_last_error($conn)));
            redirect_to('?page=' . $postPage . '&action=edit&id=' . urlencode($origId));
        }
    }

    if ($postPage === 'pesanan') {
        if ($postAction === 'delete') {
            set_flash('error', 'Akses ditolak: hanya Owner yang dapat menghapus pesanan.');
            redirect_to('?page=pesanan');
        }

        if ($postAction === 'create') {
            $pesananid = trim($_POST['pesananid'] ?? '');
            $tipepesanan = trim($_POST['tipepesanan'] ?? 'Online');
            $tokoid = ($tipepesanan === 'Offline') ? 'TKO001' : 'TKO002';
            $staffid = $me['staffid']; // Otomatis dari pekerja yang sedang login
            $tanggal = trim($_POST['tanggalpesanan'] ?? '');
            $status = trim($_POST['statuspesanan'] ?? 'Pending');

            $pelMode = trim($_POST['pelanggan_mode'] ?? 'existing');
            $pelangganid = trim($_POST['pelangganid'] ?? '');
            $pelNama = trim($_POST['pel_nama'] ?? '');
            $pelTelp = trim($_POST['pel_notelp'] ?? '');
            $pelAlamat = trim($_POST['pel_alamat'] ?? '');
            $pelUsername = trim($_POST['pel_username'] ?? '');

            $nomornota = trim($_POST['nomornota'] ?? '');
            $platform = 'Shopee';
            $kodeonline = trim($_POST['kodepesananonline'] ?? '');

            $prodIds = $_POST['produk_id'] ?? [];
            $jumlahs = $_POST['jumlah'] ?? [];

            $metodepembayaran = trim($_POST['metodepembayaran'] ?? 'Cash');

            $kurir = trim($_POST['kurir'] ?? '');
            $noresi = trim($_POST['noresi'] ?? '');
            $alamattujuan = trim($_POST['alamattujuan'] ?? '');
            $statuskirim = trim($_POST['statuskirim'] ?? 'Dikemas');

            if (!in_array($tipepesanan, ['Offline', 'Online'], true)) {
                set_flash('error', 'Tipe pesanan tidak valid.');
                redirect_to('?page=pesanan&action=add');
            }
            if ($pelMode === 'existing' && $pelangganid === '') {
                set_flash('error', 'Pilih pelanggan terdaftar terlebih dahulu.');
                redirect_to('?page=pesanan&action=add');
            }
            if ($pelMode === 'new') {
                if ($pelNama === '' || $pelTelp === '' || $pelAlamat === '') {
                    set_flash('error', 'Nama, No. Telp, dan Alamat pelanggan baru wajib diisi.');
                    redirect_to('?page=pesanan&action=add');
                }
                if ($tipepesanan === 'Online' && $pelUsername === '') {
                    set_flash('error', 'Username Shopee wajib diisi untuk pelanggan baru Online.');
                    redirect_to('?page=pesanan&action=add');
                }
            }
            if ($tipepesanan === 'Offline' && $nomornota === '') {
                set_flash('error', 'Nomor Nota Kasir wajib diisi untuk Pesanan Offline.');
                redirect_to('?page=pesanan&action=add');
            }
            if ($tipepesanan === 'Online' && $kodeonline === '') {
                set_flash('error', 'Kode Pesanan Shopee wajib diisi.');
                redirect_to('?page=pesanan&action=add');
            }
            if ($tipepesanan === 'Online' && ($kurir === '' || $noresi === '' || $alamattujuan === '' || $statuskirim === '')) {
                set_flash('error', 'Pesanan Online (Shopee) wajib menyertakan data Pengiriman lengkap.');
                redirect_to('?page=pesanan&action=add');
            }

            $itemsMap = [];
            for ($i = 0; $i < count($prodIds); $i++) {
                $pid = trim((string)($prodIds[$i] ?? ''));
                $qty = (int)($jumlahs[$i] ?? 0);
                if ($pid !== '' && $qty > 0) {
                    $itemsMap[$pid] = ($itemsMap[$pid] ?? 0) + $qty;
                }
            }
            if (empty($itemsMap)) {
                set_flash('error', 'Masukkan minimal 1 item produk dengan jumlah lebih dari 0.');
                redirect_to('?page=pesanan&action=add');
            }

            pg_query($conn, 'BEGIN');
            $ok = true;
            $errMsg = '';

            if ($pelMode === 'walkin') {
                $pelangganid = 'PLG000';
                if (!one("SELECT pelangganid FROM pelanggan WHERE pelangganid = 'PLG000'")) {
                    if (!q("INSERT INTO pelanggan (pelangganid, nama, notelp, alamat, tipepelanggan, username) VALUES ('PLG000', 'Pelanggan Umum (Walk-in)', '-', 'Toko Fisik', 'Offline', NULL)")) {
                        $ok = false;
                        $errMsg = friendly_pg_error(pg_last_error($conn));
                    }
                }
            } elseif ($pelMode === 'new') {
                $pelangganid = next_id('pelanggan', 'pelangganid', 'PLG');
                $insUsername = $tipepesanan === 'Online' ? $pelUsername : '';
                if (!q(
                    "INSERT INTO pelanggan (pelangganid, nama, notelp, alamat, tipepelanggan, username) VALUES ($1,$2,$3,$4,$5,$6)",
                    [$pelangganid, $pelNama, $pelTelp, $pelAlamat, $tipepesanan, $insUsername]
                )) {
                    $ok = false;
                    $errMsg = friendly_pg_error(pg_last_error($conn));
                }
            }

            $insNota = $tipepesanan === 'Offline' ? $nomornota : '';
            $insPlatform = $tipepesanan === 'Online' ? $platform : '';
            $insKodeOnl = $tipepesanan === 'Online' ? $kodeonline : '';
            if ($ok && !q(
                "INSERT INTO pesanan (pesananid, pelangganid, tokoid, staffid, tanggalpesanan, tipepesanan, nomornota, platformpemesanan, kodepesananonline, metodepembayaran, statuspesanan, totalharga) VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,0)",
                [$pesananid, $pelangganid, $tokoid, $staffid, $tanggal, $tipepesanan, $insNota, $insPlatform, $insKodeOnl, $metodepembayaran, $status]
            )) {
                $ok = false;
                $errMsg = friendly_pg_error(pg_last_error($conn));
            }

            if ($ok) {
                foreach ($itemsMap as $pid => $qty) {
                    $prod = one("SELECT namaproduk, harga, stok FROM produk WHERE produkid = $1 FOR UPDATE", [$pid]);
                    if (!$prod) {
                        $ok = false;
                        $errMsg = 'Produk ' . $pid . ' tidak ditemukan.';
                        break;
                    }
                    $stokTersedia = (int)$prod['stok'];
                    if ($stokTersedia < $qty) {
                        $ok = false;
                        $errMsg = "Stok {$prod['namaproduk']} tidak cukup (tersisa: $stokTersedia, diminta: $qty).";
                        break;
                    }
                    $dtlId = next_id('detailpesanan', 'detailpesananid', 'DTL');
                    $harga = (float)$prod['harga'];
                    $sub = $harga * $qty;
                    if (!q(
                        "INSERT INTO detailpesanan (detailpesananid, pesananid, produkid, jumlah, hargasatuan, subtotal) VALUES ($1,$2,$3,$4,$5,$6)",
                        [$dtlId, $pesananid, $pid, $qty, $harga, $sub]
                    )) {
                        $ok = false;
                        $errMsg = friendly_pg_error(pg_last_error($conn));
                        break;
                    }
                }
            }

            $totalHarga = 0.0;
            if ($ok) {
                if (!q("UPDATE pesanan SET totalharga = (SELECT COALESCE(SUM(subtotal),0) FROM detailpesanan WHERE pesananid = $1) WHERE pesananid = $1", [$pesananid])) {
                    $ok = false;
                    $errMsg = friendly_pg_error(pg_last_error($conn));
                } else {
                    $psRow = one("SELECT totalharga FROM pesanan WHERE pesananid = $1", [$pesananid]);
                    $totalHarga = (float)($psRow['totalharga'] ?? 0);
                    if ($totalHarga <= 0) {
                        $ok = false;
                        $errMsg = 'Total harga pesanan harus lebih dari 0.';
                    }
                }
            }

            if ($ok && $tipepesanan === 'Online') {
                $krmId = next_id('pengiriman', 'pengirimanid', 'KRM');
                if (!q(
                    "INSERT INTO pengiriman (pengirimanid, pesananid, kurir, noresi, alamattujuan, statuskirim) VALUES ($1,$2,$3,$4,$5,$6)",
                    [$krmId, $pesananid, $kurir, $noresi, $alamattujuan, $statuskirim]
                )) {
                    $ok = false;
                    $errMsg = friendly_pg_error(pg_last_error($conn));
                }
            }

            if ($ok) {
                pg_query($conn, 'COMMIT');
                set_flash('success', "Pesanan $pesananid berhasil dibuat oleh {$me['nama']} dan stok produk otomatis berkurang.");
                redirect_to('?page=pesanan&view=' . urlencode($pesananid));
            } else {
                pg_query($conn, 'ROLLBACK');
                set_flash('error', $errMsg);
                redirect_to('?page=pesanan&action=add');
            }
        }

        if ($postAction === 'quick_status') {
            $pesananid = trim($_POST['pesananid'] ?? '');
            $status = trim($_POST['statuspesanan'] ?? '');
            if (q("UPDATE pesanan SET statuspesanan=$1 WHERE pesananid=$2", [$status, $pesananid])) {
                set_flash('success', "Status pesanan $pesananid diubah menjadi $status.");
            } else {
                set_flash('error', friendly_pg_error(pg_last_error($conn)));
            }
            redirect_to('?page=pesanan&view=' . urlencode($pesananid));
        }

        if ($postAction === 'add_item') {
            $pesananid = trim($_POST['pesananid'] ?? '');
            $produkid = trim($_POST['produkid'] ?? '');
            $jumlah = (int)($_POST['jumlah'] ?? 0);
            if ($produkid === '' || $jumlah <= 0) {
                set_flash('error', 'Pilih produk dan masukkan jumlah > 0.');
                redirect_to('?page=pesanan&view=' . urlencode($pesananid));
            }

            pg_query($conn, 'BEGIN');
            $ok = true;
            $errMsg = '';
            $prod = one("SELECT namaproduk, harga, stok FROM produk WHERE produkid = $1 FOR UPDATE", [$produkid]);
            if (!$prod) {
                $ok = false;
                $errMsg = 'Produk tidak ditemukan.';
            } elseif ((int)$prod['stok'] < $jumlah) {
                $ok = false;
                $errMsg = "Stok {$prod['namaproduk']} tidak cukup (tersisa: {$prod['stok']}, diminta: $jumlah).";
            }
            if ($ok) {
                $dtlId = next_id('detailpesanan', 'detailpesananid', 'DTL');
                $harga = (float)$prod['harga'];
                $sub = $harga * $jumlah;
                if (!q("INSERT INTO detailpesanan (detailpesananid, pesananid, produkid, jumlah, hargasatuan, subtotal) VALUES ($1,$2,$3,$4,$5,$6)", [$dtlId, $pesananid, $produkid, $jumlah, $harga, $sub])) {
                    $ok = false;
                    $errMsg = friendly_pg_error(pg_last_error($conn));
                }
            }
            if ($ok) {
                q("UPDATE pesanan SET totalharga = (SELECT COALESCE(SUM(subtotal),0) FROM detailpesanan WHERE pesananid=$1) WHERE pesananid=$1", [$pesananid]);
            }
            if ($ok) {
                pg_query($conn, 'COMMIT');
                set_flash('success', 'Item ditambahkan & stok otomatis berkurang.');
            } else {
                pg_query($conn, 'ROLLBACK');
                set_flash('error', $errMsg);
            }
            redirect_to('?page=pesanan&view=' . urlencode($pesananid));
        }

        if ($postAction === 'delete_item') {
            $pesananid = trim($_POST['pesananid'] ?? '');
            $dtlId = trim($_POST['detailpesananid'] ?? '');
            pg_query($conn, 'BEGIN');
            $ok = true;
            $errMsg = '';
            if (!q("DELETE FROM detailpesanan WHERE detailpesananid=$1 AND pesananid=$2", [$dtlId, $pesananid])) {
                $ok = false;
                $errMsg = friendly_pg_error(pg_last_error($conn));
            }
            if ($ok) {
                q("UPDATE pesanan SET totalharga = (SELECT COALESCE(SUM(subtotal),0) FROM detailpesanan WHERE pesananid=$1) WHERE pesananid=$1", [$pesananid]);
            }
            if ($ok) {
                pg_query($conn, 'COMMIT');
                set_flash('success', 'Item dihapus & stok otomatis dikembalikan.');
            } else {
                pg_query($conn, 'ROLLBACK');
                set_flash('error', $errMsg);
            }
            redirect_to('?page=pesanan&view=' . urlencode($pesananid));
        }
    }
}

$flash = get_flash();
$navItems = [
    'Utama' => [
        'dashboard' => 'Dashboard',
    ],
    'Info Toko' => [
        'produk' => 'Cek Stok Produk',
        'pelanggan' => 'Data Pelanggan',
    ],
    'Transaksi Harian' => [
        'pesanan' => 'Pesanan',
        'pengiriman' => 'Pengiriman',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pekerja — Hanif Official Store</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand">
      <h1>Hanif Official Store</h1>
      <span>Portal Pekerja (Operasional)</span>
    </div>
    <div class="user-box">
      <div class="user-name"><?= e($me['nama']) ?></div>
      <div class="user-role"><?= e($me['jabatan']) ?> (<?= e($me['staffid']) ?>)</div>
      <a class="logout-link" href="../logout.php">Logout &rarr;</a>
    </div>
    <?php foreach ($navItems as $group => $links): ?>
      <div>
        <div class="nav-group-title"><?= e($group) ?></div>
        <?php foreach ($links as $key => $title): ?>
          <a class="nav-link <?= $page === $key ? 'active' : '' ?>" href="?page=<?= e($key) ?>"><?= e($title) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </aside>

  <main class="main">
    <?php if ($flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
        <?= e($flash['msg']) ?>
      </div>
    <?php endif; ?>

<?php
if ($page === 'dashboard') {
    $totProduk = one("SELECT COUNT(*) AS cnt FROM produk");
    $totPelanggan = one("SELECT COUNT(*) AS cnt FROM pelanggan");
    $pesananSemua = one("SELECT COUNT(*) AS cnt FROM pesanan");
    $pesananPending = one("SELECT COUNT(*) AS cnt FROM pesanan WHERE statuspesanan IN ('Pending', 'Diproses')");
    $statusCounts = rows("SELECT statuspesanan, COUNT(*) AS jumlah FROM pesanan GROUP BY statuspesanan ORDER BY statuspesanan");
    $stokKritis = rows("SELECT p.produkid, p.namaproduk, p.stok, p.tempat FROM produk p WHERE p.stok <= 10 ORDER BY p.stok ASC, p.produkid ASC");
    $latestOrders = rows("SELECT ps.pesananid, ps.tanggalpesanan, ps.tipepesanan, pl.nama AS namapelanggan, ps.statuspesanan, ps.totalharga FROM pesanan ps JOIN pelanggan pl ON ps.pelangganid=pl.pelangganid ORDER BY ps.tanggalpesanan DESC, ps.pesananid DESC LIMIT 5");
    ?>
    <div class="topbar">
      <h2>Dashboard Operasional (<?= e($me['jabatan']) ?>)</h2>
      <a href="?page=pesanan&action=add" class="btn btn-primary">+ Buat Pesanan Baru</a>
    </div>

    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-label">Total Produk</div>
        <div class="stat-value"><?= e($totProduk['cnt'] ?? 0) ?></div>
        <div class="stat-sub">Storage &amp; Tempat Bersih</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Pelanggan</div>
        <div class="stat-value"><?= e($totPelanggan['cnt'] ?? 0) ?></div>
        <div class="stat-sub">Toko Fisik &amp; Shopee</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Perlu Diproses</div>
        <div class="stat-value"><?= e($pesananPending['cnt'] ?? 0) ?></div>
        <div class="stat-sub">Dari total <?= e($pesananSemua['cnt'] ?? 0) ?> pesanan</div>
      </div>
    </div>

    <div class="card">
      <h3>Jumlah Pesanan per Status</h3>
      <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <?php foreach ($statusCounts as $sc): ?>
          <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:10px 16px;display:flex;align-items:center;gap:10px;">
            <?= status_badge($sc['statuspesanan']) ?>
            <strong><?= e($sc['jumlah']) ?> pesanan</strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <h3>Stok Produk Hampir Habis (&le; 10) / Kosong</h3>
        <?php if (empty($stokKritis)): ?>
          <p class="empty-msg">Semua stok produk aman (&gt; 10).</p>
        <?php else: ?>
          <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Produk</th><th>Tempat</th><th>Stok</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($stokKritis as $sk): ?><tr>
              <td><?= e($sk['produkid']) ?></td>
              <td><?= e($sk['namaproduk']) ?></td>
              <td><?= e($sk['tempat']) ?></td>
              <td class="num"><strong><?= e($sk['stok']) ?></strong></td>
              <td><?= (int)$sk['stok'] === 0 ? status_badge('Habis') : status_badge('Hampir Habis') ?></td>
            </tr><?php endforeach; ?></tbody>
          </table></div>
        <?php endif; ?>
      </div>

      <div class="card">
        <h3>5 Pesanan Terbaru</h3>
        <div class="table-wrap"><table>
          <thead><tr><th>ID</th><th>Saluran</th><th>Pelanggan</th><th>Status</th><th>Total</th><th></th></tr></thead>
          <tbody><?php foreach ($latestOrders as $lo): ?><tr>
            <td><?= e($lo['pesananid']) ?></td>
            <td><?= status_badge($lo['tipepesanan']) ?></td>
            <td><?= e($lo['namapelanggan']) ?></td>
            <td><?= status_badge($lo['statuspesanan']) ?></td>
            <td class="num"><?= e(rupiah($lo['totalharga'])) ?></td>
            <td><a class="btn btn-sm" href="?page=pesanan&view=<?= e($lo['pesananid']) ?>">Detail</a></td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      </div>
    </div>
<?php
} elseif ($page === 'produk') {
    $qSearch = trim($_GET['q'] ?? '');
    $stokFilter = trim($_GET['stok_filter'] ?? 'semua');
    $where = [];
    $params = [];
    $pIdx = 1;
    if ($qSearch !== '') {
        $where[] = "(p.produkid ILIKE $$pIdx OR p.namaproduk ILIKE $$pIdx OR p.tempat ILIKE $$pIdx)";
        $params[] = '%' . $qSearch . '%';
        $pIdx++;
    }
    if ($stokFilter === 'hampir_habis') {
        $where[] = 'p.stok > 0 AND p.stok <= 10';
    } elseif ($stokFilter === 'kosong') {
        $where[] = 'p.stok = 0';
    }
    $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
    $list = rows("SELECT p.*, pm.namapemasok FROM produk p JOIN pemasok pm ON p.pemasokid=pm.pemasokid $whereSql ORDER BY p.produkid", $params);
    ?>
    <div class="topbar"><h2>Cek Stok Produk (Read-Only)</h2></div>
    <div class="card">
      <div class="toolbar">
        <form class="filter-form" method="get">
          <input type="hidden" name="page" value="produk">
          <input type="text" name="q" placeholder="Cari produk atau tempat..." value="<?= e($qSearch) ?>">
          <select name="stok_filter">
            <option value="semua" <?= $stokFilter === 'semua' ? 'selected' : '' ?>>Semua Stok</option>
            <option value="hampir_habis" <?= $stokFilter === 'hampir_habis' ? 'selected' : '' ?>>Hampir Habis (1-10)</option>
            <option value="kosong" <?= $stokFilter === 'kosong' ? 'selected' : '' ?>>Kosong (0)</option>
          </select>
          <button type="submit" class="btn">Cari</button>
          <?php if ($qSearch !== '' || $stokFilter !== 'semua'): ?><a href="?page=produk" class="btn">Reset</a><?php endif; ?>
        </form>
        <span style="color:var(--muted);font-size:12.5px;">Total: <?= count($list) ?> produk</span>
      </div>
      <div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>Nama Produk</th><th>Tempat</th><th>Pemasok</th><th>Harga</th><th>Stok</th></tr></thead>
        <tbody><?php foreach ($list as $r): ?><tr>
          <td><strong><?= e($r['produkid']) ?></strong></td>
          <td><?= e($r['namaproduk']) ?></td>
          <td><?= e($r['tempat']) ?></td>
          <td><?= e($r['namapemasok']) ?></td>
          <td class="num"><?= e(rupiah($r['harga'])) ?></td>
          <td>
            <?= e($r['stok']) ?>
            <?php if ((int)$r['stok'] === 0): ?><?= status_badge('Habis') ?><?php elseif ((int)$r['stok'] <= 10): ?><?= status_badge('Hampir Habis') ?><?php endif; ?>
          </td>
        </tr><?php endforeach; ?></tbody>
      </table></div>
    </div>
    <?php

} elseif ($page === 'pelanggan') {
    $qSearch = trim($_GET['q'] ?? '');
    $params = [];
    $whereSql = '';
    if ($qSearch !== '') {
        $whereSql = "WHERE pelangganid ILIKE $1 OR nama ILIKE $1 OR notelp ILIKE $1 OR alamat ILIKE $1 OR tipepelanggan ILIKE $1 OR username ILIKE $1";
        $params[] = '%' . $qSearch . '%';
    }
    $list = rows("SELECT * FROM pelanggan $whereSql ORDER BY pelangganid", $params);
    ?>
    <div class="topbar"><h2>Data Pelanggan (Read-Only)</h2></div>
    <div class="card">
      <div class="toolbar">
        <form class="filter-form" method="get">
          <input type="hidden" name="page" value="pelanggan">
          <input type="text" name="q" placeholder="Cari pelanggan atau username..." value="<?= e($qSearch) ?>">
          <button type="submit" class="btn">Cari</button>
          <?php if ($qSearch !== ''): ?><a href="?page=pelanggan" class="btn">Reset</a><?php endif; ?>
        </form>
        <span style="color:var(--muted);font-size:12.5px;">Total: <?= count($list) ?> pelanggan</span>
      </div>
      <div class="table-wrap"><table>
        <thead><tr><th>ID</th><th>Nama</th><th>No. Telp</th><th>Alamat</th><th>Tipe</th><th>Identitas Saluran</th><th>Riwayat</th></tr></thead>
        <tbody><?php foreach ($list as $r): ?><tr>
          <td><strong><?= e($r['pelangganid']) ?></strong></td>
          <td><?= e($r['nama']) ?></td>
          <td><?= e($r['notelp']) ?></td>
          <td><?= e($r['alamat']) ?></td>
          <td><?= status_badge($r['tipepelanggan']) ?></td>
          <td>
            <?php if ($r['tipepelanggan'] === 'Online' && !empty($r['username'])): ?>
              <code><?= e($r['username']) ?></code>
            <?php else: ?>
              <span style="color:var(--muted);">-</span>
            <?php endif; ?>
          </td>
          <td><a class="btn btn-sm" href="?page=pesanan&pelanggan=<?= e($r['pelangganid']) ?>">Lihat Pesanan</a></td>
        </tr><?php endforeach; ?></tbody>
      </table></div>
    </div>
    <?php

} elseif (isset($EDITABLE_TX[$page])) {
    $cfg = $EDITABLE_TX[$page];
    $tbl = $cfg['table'];
    $pk = $cfg['pk'];

    if ($action === 'edit') {
        $row = one("SELECT * FROM $tbl WHERE $pk = $1", [$idParam]);
        if (!$row) {
            echo '<div class="alert alert-error">Data tidak ditemukan.</div>';
        } else {
            ?>
            <div class="topbar"><h2>Update <?= e($cfg['label']) ?>: <?= e($row[$pk]) ?></h2><a href="?page=<?= e($page) ?>" class="btn">&larr; Kembali</a></div>
            <div class="card">
              <form method="post" action="?page=<?= e($page) ?>">
                <input type="hidden" name="page" value="<?= e($page) ?>"><input type="hidden" name="action" value="save">
                <input type="hidden" name="mode" value="edit"><input type="hidden" name="orig_id" value="<?= e($row[$pk]) ?>">
                <div class="form-grid">
                  <?php foreach ($cfg['fields'] as $f):
                    $fname = $f['name'];
                    $val = $row[$fname] ?? '';
                    $ro = !empty($f['readonly']) ? 'readonly' : '';
                    $req = !empty($f['required']) ? 'required' : '';
                  ?>
                    <div class="form-field">
                      <label><?= e($f['label']) ?></label>
                      <?php if ($f['type'] === 'select'): ?>
                        <select name="<?= e($fname) ?>" <?= $req ?>>
                          <?php foreach ($f['options'] as $opt): ?><option value="<?= e($opt) ?>" <?= (string)$val === (string)$opt ? 'selected' : '' ?>><?= e($opt) ?></option><?php endforeach; ?>
                        </select>
                      <?php else: ?>
                        <input type="<?= e($f['type']) ?>" name="<?= e($fname) ?>" value="<?= e($val) ?>" <?= $ro ?> <?= $req ?>>
                      <?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>
                <div style="margin-top:18px;display:flex;gap:10px;"><button type="submit" class="btn btn-primary">Simpan</button><a href="?page=<?= e($page) ?>" class="btn">Batal</a></div>
              </form>
            </div>
            <?php
        }
    } else {
        $qSearch = trim($_GET['q'] ?? '');
        $params = [];
        $whereSql = '';
        if ($qSearch !== '') {
            $likes = [];
            foreach ($cfg['search'] as $scol) {
                $likes[] = "CAST($scol AS TEXT) ILIKE $1";
            }
            $whereSql = 'WHERE (' . implode(' OR ', $likes) . ')';
            $params[] = '%' . $qSearch . '%';
        }
        $list = rows("SELECT pg.*, pl.nama AS namapelanggan FROM pengiriman pg JOIN pesanan ps ON pg.pesananid=ps.pesananid JOIN pelanggan pl ON ps.pelangganid=pl.pelangganid $whereSql ORDER BY pg.pengirimanid DESC", $params);
        ?>
        <div class="topbar"><h2>Data <?= e($cfg['label']) ?></h2></div>
        <div class="card">
          <div class="toolbar">
            <form class="filter-form" method="get">
              <input type="hidden" name="page" value="<?= e($page) ?>">
              <input type="text" name="q" placeholder="Cari <?= e(strtolower($cfg['label'])) ?>..." value="<?= e($qSearch) ?>">
              <button type="submit" class="btn">Cari</button>
              <?php if ($qSearch !== ''): ?><a href="?page=<?= e($page) ?>" class="btn">Reset</a><?php endif; ?>
            </form>
            <span style="color:var(--muted);font-size:12.5px;">Total: <?= count($list) ?> data</span>
          </div>
          <div class="table-wrap"><table>
            <thead><tr>
              <th>ID</th><th>Pesanan</th><th>Pelanggan</th><th>Kurir</th><th>No. Resi</th><th>Tujuan</th><th>Status</th><th>Aksi</th>
            </tr></thead>
            <tbody><?php foreach ($list as $r): ?><tr>
              <td><strong><?= e($r['pengirimanid']) ?></strong></td>
              <td><a href="?page=pesanan&view=<?= e($r['pesananid']) ?>"><?= e($r['pesananid']) ?></a></td>
              <td><?= e($r['namapelanggan']) ?></td>
              <td><?= e($r['kurir']) ?></td>
              <td><?= e($r['noresi']) ?></td>
              <td><?= e($r['alamattujuan']) ?></td>
              <td><?= status_badge($r['statuskirim']) ?></td>
              <td><a class="btn btn-sm" href="?page=<?= e($page) ?>&action=edit&id=<?= e($r[$pk]) ?>">Update</a></td>
            </tr><?php endforeach; ?></tbody>
          </table></div>
        </div>
        <?php
    }

} elseif ($page === 'pesanan') {
    $viewId = trim($_GET['view'] ?? '');
    if ($viewId !== '') {
        $ps = one("SELECT ps.*, pl.nama AS namapelanggan, t.namatoko, s.nama AS namastaff, s.jabatan FROM pesanan ps JOIN pelanggan pl ON ps.pelangganid=pl.pelangganid JOIN toko t ON ps.tokoid=t.tokoid JOIN staff s ON ps.staffid=s.staffid WHERE ps.pesananid=$1", [$viewId]);
        if (!$ps) {
            echo '<div class="alert alert-error">Pesanan tidak ditemukan.</div><a href="?page=pesanan" class="btn">Kembali</a>';
        } else {
            $details = rows("SELECT dp.*, pr.namaproduk FROM detailpesanan dp JOIN produk pr ON dp.produkid=pr.produkid WHERE dp.pesananid=$1 ORDER BY dp.detailpesananid", [$viewId]);
            $kirim = one("SELECT * FROM pengiriman WHERE pesananid=$1", [$viewId]);
            $produkList = rows("SELECT produkid, namaproduk, harga, stok FROM produk ORDER BY namaproduk");
            ?>
            <div class="topbar">
              <h2>Detail Pesanan: <?= e($ps['pesananid']) ?></h2>
              <a href="?page=pesanan" class="btn">&larr; Semua Pesanan</a>
            </div>
            <div class="grid-2">
              <div class="card">
                <h3>Informasi Pesanan</h3>
                <table class="kv-table">
                  <tr><td>ID Pesanan</td><td><strong><?= e($ps['pesananid']) ?></strong></td></tr>
                  <tr><td>Saluran</td><td><?= status_badge($ps['tipepesanan']) ?></td></tr>
                  <tr><td>Tanggal</td><td><?= e($ps['tanggalpesanan']) ?></td></tr>
                  <tr><td>Pelanggan</td><td><?= e($ps['namapelanggan']) ?> (<?= e($ps['pelangganid']) ?>)</td></tr>
                  <tr><td>Staff Penanggung Jawab</td><td><?= e($ps['namastaff']) ?> — <?= e($ps['jabatan']) ?></td></tr>
                  <tr><td>Total Harga</td><td><strong><?= e(rupiah($ps['totalharga'])) ?></strong></td></tr>
                  <tr><td>Metode Pembayaran</td><td><strong><?= e($ps['metodepembayaran']) ?></strong></td></tr>
                  <tr>
                    <td>Status Pesanan</td>
                    <td>
                      <form method="post" action="?page=pesanan" style="display:flex;gap:8px;align-items:center;">
                        <input type="hidden" name="page" value="pesanan"><input type="hidden" name="action" value="quick_status"><input type="hidden" name="pesananid" value="<?= e($ps['pesananid']) ?>">
                        <select name="statuspesanan"><?php foreach (['Pending', 'Diproses', 'Selesai', 'Batal'] as $st): ?><option value="<?= $st ?>" <?= $ps['statuspesanan'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select>
                        <button type="submit" class="btn btn-primary btn-sm">Update Status</button>
                      </form>
                    </td>
                  </tr>
                </table>
              </div>
              <div class="card">
                <h3>Detail Saluran &amp; Pengiriman</h3>
                <?php if ($ps['tipepesanan'] === 'Offline'): ?>
                  <div style="margin-bottom:10px;"><?= status_badge('Offline') ?> &nbsp;Nomor Nota: <strong><?= e($ps['nomornota'] ?? '-') ?></strong></div>
                <?php else: ?>
                  <div style="margin-bottom:10px;"><?= status_badge('Online') ?> &nbsp;Shopee Kode: <strong><?= e($ps['kodepesananonline'] ?? '-') ?></strong></div>
                <?php endif; ?>
                <hr style="border:none;border-top:1px solid var(--border);margin:14px 0;">
                <?php if ($kirim): ?>
                  <p style="margin:8px 0 0;"><strong>Pengiriman (<?= e($kirim['pengirimanid']) ?>):</strong> <?= e($kirim['kurir']) ?> (Resi: <?= e($kirim['noresi']) ?>) &bull; <?= status_badge($kirim['statuskirim']) ?> <a href="?page=pengiriman&action=edit&id=<?= e($kirim['pengirimanid']) ?>" style="margin-left:6px;font-size:12px;">Update</a></p>
                <?php elseif ($ps['tipepesanan'] === 'Offline'): ?>
                  <p class="empty-msg" style="font-size:12.5px;">Pesanan Offline langsung ditangani kasir tanpa pengiriman.</p>
                <?php endif; ?>
              </div>
            </div>
            <div class="card">
              <h3>Item Produk dalam Pesanan</h3>
              <div class="table-wrap"><table>
                <thead><tr><th>ID Detail</th><th>Produk</th><th>Harga Satuan</th><th>Jumlah</th><th>Subtotal</th><th>Aksi</th></tr></thead>
                <tbody><?php foreach ($details as $d): ?><tr>
                  <td><?= e($d['detailpesananid']) ?></td>
                  <td><?= e($d['namaproduk']) ?> (<?= e($d['produkid']) ?>)</td>
                  <td class="num"><?= e(rupiah($d['hargasatuan'])) ?></td>
                  <td class="num"><?= e($d['jumlah']) ?></td>
                  <td class="num"><strong><?= e(rupiah($d['subtotal'])) ?></strong></td>
                  <td>
                    <form method="post" action="?page=pesanan" onsubmit="return confirm('Hapus item ini? Stok produk akan dikembalikan.');">
                      <input type="hidden" name="page" value="pesanan"><input type="hidden" name="action" value="delete_item">
                      <input type="hidden" name="pesananid" value="<?= e($ps['pesananid']) ?>"><input type="hidden" name="detailpesananid" value="<?= e($d['detailpesananid']) ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                    </form>
                  </td>
                </tr><?php endforeach; ?></tbody>
              </table></div>
              <div class="sub-box">
                <h4>+ Tambah Item ke Pesanan (Cek &amp; Lock Stok Otomatis)</h4>
                <form method="post" action="?page=pesanan" class="filter-form">
                  <input type="hidden" name="page" value="pesanan"><input type="hidden" name="action" value="add_item"><input type="hidden" name="pesananid" value="<?= e($ps['pesananid']) ?>">
                  <select name="produkid" required style="min-width:280px;">
                    <option value="">-- Pilih Produk --</option>
                    <?php foreach ($produkList as $pr): ?><option value="<?= e($pr['produkid']) ?>"><?= e($pr['namaproduk']) ?> — <?= e(rupiah($pr['harga'])) ?> (Stok: <?= e($pr['stok']) ?>)</option><?php endforeach; ?>
                  </select>
                  <input type="number" name="jumlah" min="1" value="1" required style="width:90px;">
                  <button type="submit" class="btn btn-primary">Tambah Item</button>
                </form>
              </div>
            </div>
            <?php
        }
    } elseif ($action === 'add') {
        $nextPsn = next_id('pesanan', 'pesananid', 'PSN');
        $pelanggans = rows("SELECT pelangganid, nama, tipepelanggan FROM pelanggan WHERE pelangganid <> 'PLG000' ORDER BY pelangganid");
        $produks = rows("SELECT produkid, namaproduk, harga, stok FROM produk ORDER BY namaproduk");
        $defaultTipe = strtolower($me['jabatan']) === 'kasir' ? 'Offline' : 'Online';
        ?>
        <div class="topbar"><h2>Buat Pesanan Baru (Stok Terpusat)</h2><a href="?page=pesanan" class="btn">&larr; Kembali</a></div>
        <div class="card">
          <form method="post" action="?page=pesanan">
            <input type="hidden" name="page" value="pesanan"><input type="hidden" name="action" value="create">
            <h3>1. Informasi Header Pesanan</h3>
            <div class="form-grid">
              <div class="form-field"><label>ID Pesanan</label><input type="text" name="pesananid" value="<?= e($nextPsn) ?>" required></div>
              <div class="form-field">
                <label>Saluran Pesanan (Toko Otomatis)</label>
                <select name="tipepesanan" id="tipepesanan" onchange="togglePesananSub()" required>
                  <option value="Online" <?= $defaultTipe === 'Online' ? 'selected' : '' ?>>Online (Shopee &rarr; TKO002)</option>
                  <option value="Offline" <?= $defaultTipe === 'Offline' ? 'selected' : '' ?>>Offline (Kasir Toko &rarr; TKO001)</option>
                </select>
              </div>
              <div class="form-field">
                <label>Staff Penanggung Jawab (Otomatis)</label>
                <input type="text" value="<?= e($me['nama'] . ' (' . $me['jabatan'] . ')') ?>" readonly>
              </div>
              <div class="form-field"><label>Tanggal Pesanan</label><input type="date" name="tanggalpesanan" value="<?= e(date('Y-m-d')) ?>" required></div>
              <div class="form-field">
                <label>Status Pesanan</label>
                <select name="statuspesanan" required>
                  <option value="Pending">Pending</option><option value="Diproses">Diproses</option><option value="Selesai">Selesai</option><option value="Batal">Batal</option>
                </select>
              </div>
            </div>
            <div class="sub-box">
              <h4>2. Data Pelanggan</h4>
              <div class="form-grid">
                <div class="form-field">
                  <label>Mode Pelanggan</label>
                  <select name="pelanggan_mode" id="pelanggan_mode" onchange="togglePelangganMode()" required>
                    <option value="<?= $defaultTipe === 'Offline' ? 'walkin' : 'existing' ?>">
                      <?= $defaultTipe === 'Offline' ? 'Pelanggan Umum / Walk-in (Kasir)' : 'Pilih Pelanggan Terdaftar' ?>
                    </option>
                    <?php if ($defaultTipe === 'Offline'): ?>
                      <option value="existing">Pilih Pelanggan Terdaftar</option>
                    <?php else: ?>
                      <option value="walkin">Pelanggan Umum / Walk-in (Kasir)</option>
                    <?php endif; ?>
                    <option value="new">Pelanggan Baru (Input Langsung)</option>
                  </select>
                </div>
                <div class="form-field" id="wrap_pel_existing">
                  <label>Pelanggan Terdaftar</label>
                  <select name="pelangganid" id="in_pelangganid">
                    <option value="">-- Pilih Pelanggan --</option>
                    <?php foreach ($pelanggans as $pl): ?><option value="<?= e($pl['pelangganid']) ?>"><?= e($pl['nama']) ?> (<?= e($pl['tipepelanggan']) ?>)</option><?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div id="wrap_pel_new" style="display:none;margin-top:12px;">
                <div class="form-grid">
                  <div class="form-field"><label>Nama Pelanggan Baru</label><input type="text" id="in_pel_nama" name="pel_nama"></div>
                  <div class="form-field"><label>No. Telepon</label><input type="text" id="in_pel_notelp" name="pel_notelp"></div>
                  <div class="form-field"><label>Alamat</label><input type="text" id="in_pel_alamat" name="pel_alamat"></div>
                  <div class="form-field" id="wrap_pel_new_onl2"><label>Username Shopee</label><input type="text" id="in_pel_username" name="pel_username"></div>
                </div>
              </div>
            </div>
            <div class="sub-box" id="box_psn_offline"><h4>3. Detail Pesanan Offline</h4><div class="form-grid"><div class="form-field"><label>Nomor Nota Kasir</label><input type="text" id="in_nota" name="nomornota"></div></div></div>
            <div class="sub-box" id="box_psn_online"><h4>3. Detail Pesanan Shopee</h4><div class="form-grid"><div class="form-field"><label>Kode Pesanan Shopee</label><input type="text" id="in_kode" name="kodepesananonline"></div></div></div>
            <div class="sub-box">
              <h4>4. Item Produk (Cek Stok Real-Time &amp; Row Lock)</h4>
              <div class="table-wrap"><table>
                <thead><tr><th>#</th><th>Produk</th><th style="width:130px;">Jumlah</th></tr></thead>
                <tbody><?php for ($i = 1; $i <= 5; $i++): ?><tr>
                  <td><?= $i ?></td>
                  <td><select name="produk_id[]" style="width:100%;" <?= $i === 1 ? 'required' : '' ?>>
                    <option value="">-- <?= $i === 1 ? 'Pilih Produk (Wajib min 1)' : 'Opsional' ?> --</option>
                    <?php foreach ($produks as $pr): ?><option value="<?= e($pr['produkid']) ?>"><?= e($pr['namaproduk']) ?> — <?= e(rupiah($pr['harga'])) ?> (Stok: <?= e($pr['stok']) ?>)</option><?php endforeach; ?>
                  </select></td>
                  <td><input type="number" name="jumlah[]" min="1" value="<?= $i === 1 ? '1' : '' ?>" style="width:100%;" <?= $i === 1 ? 'required' : '' ?>></td>
                </tr><?php endfor; ?></tbody>
              </table></div>
            </div>
            <div class="grid-2" style="margin-top:14px;">
              <div class="sub-box" style="margin-top:0;"><h4>5. Pembayaran</h4><div class="form-grid">
                <div class="form-field"><label>Metode Pembayaran</label><select name="metodepembayaran" required><option value="Cash">Cash</option><option value="QRIS">QRIS</option><option value="Transfer Bank">Transfer Bank</option><option value="Virtual Account">Virtual Account</option><option value="Debit Card">Debit Card</option></select></div>
              </div></div>
              <div class="sub-box" id="box_psn_kirim" style="margin-top:0;"><h4>6. Pengiriman Shopee</h4><div class="form-grid">
                <div class="form-field"><label>Kurir</label><input type="text" id="in_kurir" name="kurir"></div>
                <div class="form-field"><label>Nomor Resi</label><input type="text" id="in_resi" name="noresi"></div>
                <div class="form-field"><label>Alamat Tujuan</label><input type="text" id="in_tujuan" name="alamattujuan"></div>
                <div class="form-field"><label>Status Kirim</label><select id="in_skirim" name="statuskirim"><option value="Dikemas">Dikemas</option><option value="Dikirim">Dikirim</option><option value="Diterima">Diterima</option></select></div>
              </div></div>
            </div>
            <div style="margin-top:20px;display:flex;gap:10px;"><button type="submit" class="btn btn-primary">Simpan Pesanan</button><a href="?page=pesanan" class="btn">Batal</a></div>
          </form>
        </div>
        <script>
        function togglePelangganMode() {
          var mode = document.getElementById('pelanggan_mode').value;
          var isOnl = (document.getElementById('tipepesanan').value === 'Online');
          document.getElementById('wrap_pel_existing').style.display = (mode === 'existing') ? 'block' : 'none';
          document.getElementById('wrap_pel_new').style.display = (mode === 'new') ? 'block' : 'none';
          document.getElementById('in_pelangganid').required = (mode === 'existing');
          document.getElementById('in_pel_nama').required = (mode === 'new');
          document.getElementById('in_pel_notelp').required = (mode === 'new');
          document.getElementById('in_pel_alamat').required = (mode === 'new');
          document.getElementById('wrap_pel_new_onl2').style.display = (isOnl) ? 'block' : 'none';
          document.getElementById('in_pel_username').required = (mode === 'new' && isOnl);
        }
        function togglePesananSub() {
          var v = document.getElementById('tipepesanan').value;
          var isOff = (v === 'Offline'), isOnl = (v === 'Online');
          document.getElementById('box_psn_offline').style.display = isOff ? 'block' : 'none';
          document.getElementById('box_psn_online').style.display = isOnl ? 'block' : 'none';
          document.getElementById('box_psn_kirim').style.display = isOnl ? 'block' : 'none';
          document.getElementById('in_nota').required = isOff;
          document.getElementById('in_kode').required = isOnl;
          document.getElementById('in_kurir').required = isOnl;
          document.getElementById('in_resi').required = isOnl;
          document.getElementById('in_tujuan').required = isOnl;
          togglePelangganMode();
        }
        togglePesananSub();
        </script>
        <?php
    } else {
        $qSearch = trim($_GET['q'] ?? '');
        $fStatus = trim($_GET['status'] ?? '');
        $fTipe = trim($_GET['tipe'] ?? '');
        $fPel = trim($_GET['pelanggan'] ?? '');
        $where = [];
        $params = [];
        $idx = 1;
        if ($qSearch !== '') { $where[] = "(ps.pesananid ILIKE $$idx OR pl.nama ILIKE $$idx)"; $params[] = '%' . $qSearch . '%'; $idx++; }
        if ($fStatus !== '') { $where[] = "ps.statuspesanan = $$idx"; $params[] = $fStatus; $idx++; }
        if ($fTipe !== '') { $where[] = "ps.tipepesanan = $$idx"; $params[] = $fTipe; $idx++; }
        if ($fPel !== '') { $where[] = "ps.pelangganid = $$idx"; $params[] = $fPel; $idx++; }
        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);
        $list = rows("SELECT ps.*, pl.nama AS namapelanggan, s.nama AS namastaff FROM pesanan ps JOIN pelanggan pl ON ps.pelangganid=pl.pelangganid JOIN staff s ON ps.staffid=s.staffid $whereSql ORDER BY ps.tanggalpesanan DESC, ps.pesananid DESC", $params);
        $pelOpts = rows("SELECT pelangganid, nama FROM pelanggan ORDER BY nama");
        ?>
        <div class="topbar"><h2>Data Pesanan</h2><a href="?page=pesanan&action=add" class="btn btn-primary">+ Buat Pesanan Baru</a></div>
        <div class="card">
          <div class="toolbar"><form class="filter-form" method="get">
            <input type="hidden" name="page" value="pesanan">
            <input type="text" name="q" placeholder="Cari ID pesanan / pelanggan..." value="<?= e($qSearch) ?>">
            <select name="tipe"><option value="">Semua Saluran</option><option value="Offline" <?= $fTipe === 'Offline' ? 'selected' : '' ?>>Offline</option><option value="Online" <?= $fTipe === 'Online' ? 'selected' : '' ?>>Online (Shopee)</option></select>
            <select name="status"><option value="">Semua Status</option><?php foreach (['Pending', 'Diproses', 'Selesai', 'Batal'] as $st): ?><option value="<?= $st ?>" <?= $fStatus === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select>
            <select name="pelanggan"><option value="">Semua Pelanggan</option><?php foreach ($pelOpts as $po): ?><option value="<?= e($po['pelangganid']) ?>" <?= $fPel === $po['pelangganid'] ? 'selected' : '' ?>><?= e($po['nama']) ?></option><?php endforeach; ?></select>
            <button type="submit" class="btn">Filter</button>
            <?php if ($qSearch !== '' || $fStatus !== '' || $fTipe !== '' || $fPel !== ''): ?><a href="?page=pesanan" class="btn">Reset</a><?php endif; ?>
          </form></div>
          <div class="table-wrap"><table>
            <thead><tr><th>ID</th><th>Tanggal</th><th>Pelanggan</th><th>Staff</th><th>Saluran</th><th>Status</th><th>Total</th><th>Metode Bayar</th><th>Aksi</th></tr></thead>
            <tbody><?php foreach ($list as $r): ?><tr>
              <td><strong><?= e($r['pesananid']) ?></strong></td>
              <td><?= e($r['tanggalpesanan']) ?></td>
              <td><?= e($r['namapelanggan']) ?></td>
              <td><?= e($r['namastaff']) ?></td>
              <td><?= status_badge($r['tipepesanan']) ?></td>
              <td><?= status_badge($r['statuspesanan']) ?></td>
              <td class="num"><?= e(rupiah($r['totalharga'])) ?></td>
              <td><?= e($r['metodepembayaran']) ?></td>
              <td><a class="btn btn-primary btn-sm" href="?page=pesanan&view=<?= e($r['pesananid']) ?>">Detail</a></td>
            </tr><?php endforeach; ?></tbody>
          </table></div>
        </div>
        <?php
    }
}
?>
  </main>
</div>
  <script src="../assets/bootstrap.bundle.min.js"></script>
</body>
</html>
