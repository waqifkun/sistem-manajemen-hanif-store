<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require '../db.php';
require_role('owner', '../');

$me = current_user();

$ENTITIES = [
    'staff' => [
        'table' => 'staff',
        'pk' => 'staffid',
        'label' => 'Staff',
        'prefix' => 'STF',
        'search' => ['s.staffid', 's.nama', 's.jabatan', 's.notelp', 's.username', 't.namatoko'],
        'fields' => [
            ['name' => 'staffid', 'label' => 'ID Staff', 'type' => 'text', 'required' => true],
            ['name' => 'tokoid', 'label' => 'Toko', 'type' => 'select', 'required' => true, 'fk_sql' => "SELECT tokoid AS val, namatoko || ' (' || tipetoko || ')' AS lbl FROM toko ORDER BY tokoid"],
            ['name' => 'nama', 'label' => 'Nama Lengkap', 'type' => 'text', 'required' => true],
            ['name' => 'jabatan', 'label' => 'Jabatan', 'type' => 'select', 'required' => true, 'options' => ['Owner', 'Admin Shopee', 'Kasir', 'Pengemas']],
            ['name' => 'notelp', 'label' => 'No. Telepon', 'type' => 'text', 'required' => true],
            ['name' => 'username', 'label' => 'Username Login (Opsional)', 'type' => 'text', 'required' => false],
            ['name' => 'password', 'label' => 'Password Login (Kosongkan jika tidak ubah)', 'type' => 'password', 'required' => false],
        ],
    ],
    'pemasok' => [
        'table' => 'pemasok',
        'pk' => 'pemasokid',
        'label' => 'Pemasok',
        'prefix' => 'PMS',
        'search' => ['pemasokid', 'namapemasok', 'alamat', 'notelp'],
        'fields' => [
            ['name' => 'pemasokid', 'label' => 'ID Pemasok', 'type' => 'text', 'required' => true],
            ['name' => 'namapemasok', 'label' => 'Nama Pemasok', 'type' => 'text', 'required' => true],
            ['name' => 'alamat', 'label' => 'Alamat', 'type' => 'text', 'required' => true],
            ['name' => 'notelp', 'label' => 'No. Telepon', 'type' => 'text', 'required' => true],
        ],
    ],
    'produk' => [
        'table' => 'produk',
        'pk' => 'produkid',
        'label' => 'Produk',
        'prefix' => 'PRD',
        'search' => ['p.produkid', 'p.namaproduk', 't.namatoko', 'p.tempat', 'pm.namapemasok'],
        'fields' => [
            ['name' => 'produkid', 'label' => 'ID Produk', 'type' => 'text', 'required' => true],
            ['name' => 'pemasokid', 'label' => 'Pemasok', 'type' => 'select', 'required' => true, 'fk_sql' => "SELECT pemasokid AS val, namapemasok AS lbl FROM pemasok ORDER BY pemasokid"],
            ['name' => 'tokoid', 'label' => 'Toko Penjual', 'type' => 'select', 'required' => true, 'fk_sql' => "SELECT tokoid AS val, namatoko || ' (' || tipetoko || ')' AS lbl FROM toko ORDER BY tokoid"],
            ['name' => 'namaproduk', 'label' => 'Nama Produk', 'type' => 'text', 'required' => true],
            ['name' => 'harga', 'label' => 'Harga Satuan (Rp)', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => '0.01'],
            ['name' => 'stok', 'label' => 'Stok Tersedia', 'type' => 'number', 'required' => true, 'min' => 0],
            ['name' => 'tempat', 'label' => 'Tempat Penyimpanan', 'type' => 'select', 'required' => true, 'options' => ['Storage', 'Tempat Bersih']],
        ],
    ],
    'pengiriman' => [
        'table' => 'pengiriman',
        'pk' => 'pengirimanid',
        'label' => 'Pengiriman',
        'prefix' => 'KRM',
        'search' => ['pg.pengirimanid', 'pg.pesananid', 'pg.kurir', 'pg.noresi', 'pg.alamattujuan', 'pg.statuskirim', 'pl.nama'],
        'fields' => [
            ['name' => 'pengirimanid', 'label' => 'ID Pengiriman', 'type' => 'text', 'required' => true],
            ['name' => 'pesananid', 'label' => 'Pesanan', 'type' => 'select', 'required' => true, 'fk_sql' => "SELECT ps.pesananid AS val, ps.pesananid || ' - ' || pl.nama AS lbl FROM pesanan ps JOIN pelanggan pl ON ps.pelangganid=pl.pelangganid ORDER BY ps.pesananid"],
            ['name' => 'kurir', 'label' => 'Kurir / Ekspedisi', 'type' => 'text', 'required' => true],
            ['name' => 'noresi', 'label' => 'Nomor Resi', 'type' => 'text', 'required' => true],
            ['name' => 'alamattujuan', 'label' => 'Alamat Tujuan', 'type' => 'text', 'required' => true],
            ['name' => 'statuskirim', 'label' => 'Status Kirim', 'type' => 'select', 'required' => true, 'options' => ['Dikemas', 'Dikirim', 'Diterima']],
        ],
    ],
];

$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? '';
$idParam = $_GET['id'] ?? '';

// ============================================================================
// HANDLER POST
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postPage = $_POST['page'] ?? $page;
    $postAction = $_POST['action'] ?? '';

    if (isset($ENTITIES[$postPage])) {
        $cfg = $ENTITIES[$postPage];
        $tbl = $cfg['table'];
        $pk = $cfg['pk'];

        if ($postAction === 'delete') {
            $delId = trim($_POST['id'] ?? '');
            if ($postPage === 'staff' && $delId === $me['staffid']) {
                set_flash('error', 'Tidak bisa menghapus akun yang sedang login.');
                redirect_to('?page=staff');
            }
            $res = q("DELETE FROM $tbl WHERE $pk = $1", [$delId]);
            if ($res) {
                set_flash('success', $cfg['label'] . " ($delId) berhasil dihapus.");
            } else {
                set_flash('error', friendly_pg_error(pg_last_error($conn)));
            }
            redirect_to('?page=' . $postPage);
        }

        if ($postAction === 'save') {
            $mode = $_POST['mode'] ?? 'add';
            if ($mode === 'add' && $postPage === 'pengiriman') {
                set_flash('error', 'Penambahan ' . $cfg['label'] . ' dilakukan otomatis melalui form Pesanan.');
                redirect_to('?page=' . $postPage);
            }
            $origId = trim($_POST['orig_id'] ?? '');

            if ($mode === 'edit') {
                $setParts = [];
                $params = [];
                $idx = 1;
                foreach ($cfg['fields'] as $f) {
                    $fname = $f['name'];
                    if ($fname === $pk) {
                        continue;
                    }
                    $val = trim((string)($_POST[$fname] ?? ''));
                    if ($postPage === 'staff' && $fname === 'password') {
                        if ($val === '') {
                            continue; // jangan timpa password lama kalau kosong
                        }
                        $val = password_hash($val, PASSWORD_BCRYPT);
                    }
                    $setParts[] = $fname . ' = $' . $idx;
                    $params[] = $val;
                    $idx++;
                }
                $params[] = $origId;
                $sql = "UPDATE $tbl SET " . implode(', ', $setParts) . " WHERE $pk = $" . $idx;
                $res = q($sql, $params);
                if ($res) {
                    set_flash('success', $cfg['label'] . " ($origId) berhasil diperbarui.");
                    redirect_to('?page=' . $postPage);
                } else {
                    set_flash('error', friendly_pg_error(pg_last_error($conn)));
                    redirect_to('?page=' . $postPage . '&action=edit&id=' . urlencode($origId));
                }
            } else {
                $cols = [];
                $vals = [];
                $placeholders = [];
                foreach ($cfg['fields'] as $i => $f) {
                    $fname = $f['name'];
                    $val = trim((string)($_POST[$fname] ?? ''));
                    if ($postPage === 'staff' && $fname === 'password' && $val !== '') {
                        $val = password_hash($val, PASSWORD_BCRYPT);
                    }
                    $cols[] = $fname;
                    $vals[] = $val;
                    $placeholders[] = '$' . ($i + 1);
                }
                $sql = "INSERT INTO $tbl (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $res = q($sql, $vals);
                if ($res) {
                    set_flash('success', $cfg['label'] . ' baru berhasil ditambahkan.');
                    redirect_to('?page=' . $postPage);
                } else {
                    set_flash('error', friendly_pg_error(pg_last_error($conn)));
                    redirect_to('?page=' . $postPage . '&action=add');
                }
            }
        }
    }

    if ($postPage === 'toko') {
        if ($postAction === 'delete') {
            $delId = trim($_POST['id'] ?? '');
            $res = q("DELETE FROM toko WHERE tokoid = $1", [$delId]);
            set_flash($res ? 'success' : 'error', $res ? "Toko ($delId) berhasil dihapus." : friendly_pg_error(pg_last_error($conn)));
            redirect_to('?page=toko');
        }
        if ($postAction === 'save') {
            $mode = $_POST['mode'] ?? 'add';
            $origId = trim($_POST['orig_id'] ?? '');
            $tokoid = $mode === 'edit' ? $origId : trim($_POST['tokoid'] ?? '');
            $namatoko = trim($_POST['namatoko'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');
            $tipetoko = trim($_POST['tipetoko'] ?? '');
            $jam = $tipetoko === 'Offline' ? trim($_POST['jamoperasional'] ?? '') : '';
            $platform = $tipetoko === 'Online' ? 'Shopee' : '';
            $url = $tipetoko === 'Online' ? trim($_POST['urltoko'] ?? '') : '';

            $r = $mode === 'edit'
                ? q("UPDATE toko SET namatoko=$1, alamat=$2, tipetoko=$3, jamoperasional=$4, platform=$5, urltoko=$6 WHERE tokoid=$7", [$namatoko, $alamat, $tipetoko, $jam, $platform, $url, $tokoid])
                : q("INSERT INTO toko (tokoid, namatoko, alamat, tipetoko, jamoperasional, platform, urltoko) VALUES ($1,$2,$3,$4,$5,$6,$7)", [$tokoid, $namatoko, $alamat, $tipetoko, $jam, $platform, $url]);
            if ($r) {
                set_flash('success', "Data toko ($tokoid) berhasil disimpan.");
                redirect_to('?page=toko');
            } else {
                set_flash('error', friendly_pg_error(pg_last_error($conn)));
                redirect_to('?page=toko&action=' . ($mode === 'edit' ? 'edit&id=' . urlencode($origId) : 'add'));
            }
        }
    }

    if ($postPage === 'pelanggan') {
        set_flash('error', 'Penambahan pelanggan baru dilakukan langsung melalui form Buat Pesanan.');
        redirect_to('?page=pelanggan');
    }

    if ($postPage === 'pesanan') {
        if ($postAction === 'delete') {
            $delId = trim($_POST['id'] ?? '');
            $res = q("DELETE FROM pesanan WHERE pesananid = $1", [$delId]);
            set_flash($res ? 'success' : 'error', $res ? "Pesanan ($delId) dihapus dan stok produk otomatis dikembalikan." : friendly_pg_error(pg_last_error($conn)));
            redirect_to('?page=pesanan');
        }

        if ($postAction === 'create') {
            $pesananid = trim($_POST['pesananid'] ?? '');
            $tipepesanan = trim($_POST['tipepesanan'] ?? 'Online');
            $tokoid = ($tipepesanan === 'Offline') ? 'TKO001' : 'TKO002';
            $staffid = trim($_POST['staffid'] ?? $me['staffid']);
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
                set_flash('success', "Pesanan $pesananid berhasil dibuat dan stok produk telah diperbarui.");
                redirect_to('?page=pesanan&view=' . urlencode($pesananid));
            } else {
                pg_query($conn, 'ROLLBACK');
                set_flash('error', $errMsg);
                redirect_to('?page=pesanan&action=add');
            }
        }

        if ($postAction === 'update_header') {
            $pesananid = trim($_POST['orig_id'] ?? '');
            $pelangganid = trim($_POST['pelangganid'] ?? '');
            $tokoid = trim($_POST['tokoid'] ?? '');
            $staffid = trim($_POST['staffid'] ?? '');
            $tanggal = trim($_POST['tanggalpesanan'] ?? '');
            $tipepesanan = trim($_POST['tipepesanan'] ?? 'Online');
            $status = trim($_POST['statuspesanan'] ?? '');
            $nomornota = trim($_POST['nomornota'] ?? '');
            $kodeonline = trim($_POST['kodepesananonline'] ?? '');

            $metodepembayaran = trim($_POST['metodepembayaran'] ?? 'Cash');
            $updNota = $tipepesanan === 'Offline' ? $nomornota : '';
            $updPlatform = $tipepesanan === 'Online' ? 'Shopee' : '';
            $updKodeOnl = $tipepesanan === 'Online' ? $kodeonline : '';

            if (q(
                "UPDATE pesanan SET pelangganid=$1, tokoid=$2, staffid=$3, tanggalpesanan=$4, tipepesanan=$5, nomornota=$6, platformpemesanan=$7, kodepesananonline=$8, metodepembayaran=$9, statuspesanan=$10 WHERE pesananid=$11",
                [$pelangganid, $tokoid, $staffid, $tanggal, $tipepesanan, $updNota, $updPlatform, $updKodeOnl, $metodepembayaran, $status, $pesananid]
            )) {
                set_flash('success', "Pesanan $pesananid berhasil diperbarui.");
                redirect_to('?page=pesanan&view=' . urlencode($pesananid));
            } else {
                set_flash('error', friendly_pg_error(pg_last_error($conn)));
                redirect_to('?page=pesanan&action=edit&id=' . urlencode($pesananid));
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
    'Master Data (Owner)' => [
        'staff' => 'Staff & Akun',
        'pemasok' => 'Pemasok',
        'produk' => 'Produk',
        'pelanggan' => 'Pelanggan',
    ],
    'Transaksi' => [
        'pesanan' => 'Pesanan',
        'pengiriman' => 'Pengiriman',
    ],
    'Analitik' => [
        'laporan' => 'Laporan Omzet & Stok',
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Owner — Hanif Official Store</title>
<link rel="stylesheet" href="../assets/bootstrap.min.css">
<link rel="stylesheet" href="../style.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand">
      <h1>Hanif Official Store</h1>
      <span>Portal Owner (Akses Penuh)</span>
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
    $pesananBulanIni = one("SELECT COUNT(*) AS cnt FROM pesanan WHERE DATE_TRUNC('month', tanggalpesanan) = DATE_TRUNC('month', CURRENT_DATE)");
    $pesananSemua = one("SELECT COUNT(*) AS cnt FROM pesanan");
    $pendapatan = one("SELECT COALESCE(SUM(totalharga), 0) AS total FROM pesanan WHERE statuspesanan = 'Selesai'");
    $statusCounts = rows("SELECT statuspesanan, COUNT(*) AS jumlah FROM pesanan GROUP BY statuspesanan ORDER BY statuspesanan");
    $stokKritis = rows("SELECT p.produkid, p.namaproduk, p.stok, p.tempat FROM produk p WHERE p.stok <= 10 ORDER BY p.stok ASC, p.produkid ASC");
    $latestOrders = rows("SELECT ps.pesananid, ps.tanggalpesanan, ps.tipepesanan, pl.nama AS namapelanggan, ps.statuspesanan, ps.totalharga FROM pesanan ps JOIN pelanggan pl ON ps.pelangganid=pl.pelangganid ORDER BY ps.tanggalpesanan DESC, ps.pesananid DESC LIMIT 5");
    ?>
    <div class="topbar">
      <h2>Dashboard Owner</h2>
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
        <div class="stat-label">Pesanan Bulan Ini</div>
        <div class="stat-value"><?= e($pesananBulanIni['cnt'] ?? 0) ?></div>
        <div class="stat-sub">Total seluruh pesanan: <?= e($pesananSemua['cnt'] ?? 0) ?></div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Total Pendapatan (Selesai)</div>
        <div class="stat-value"><?= e(rupiah($pendapatan['total'] ?? 0)) ?></div>
        <div class="stat-sub">Akumulasi pesanan Selesai</div>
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
          <div class="table-wrap">
            <table>
              <thead><tr><th>ID</th><th>Produk</th><th>Tempat</th><th>Stok</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($stokKritis as $sk): ?>
                  <tr>
                    <td><?= e($sk['produkid']) ?></td>
                    <td><?= e($sk['namaproduk']) ?></td>
                    <td><?= e($sk['tempat']) ?></td>
                    <td class="num"><strong><?= e($sk['stok']) ?></strong></td>
                    <td><?= (int)$sk['stok'] === 0 ? status_badge('Habis') : status_badge('Hampir Habis') ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <h3>5 Pesanan Terbaru</h3>
        <div class="table-wrap">
          <table>
            <thead><tr><th>ID</th><th>Saluran</th><th>Pelanggan</th><th>Status</th><th>Total</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($latestOrders as $lo): ?>
                <tr>
                  <td><?= e($lo['pesananid']) ?></td>
                  <td><?= status_badge($lo['tipepesanan']) ?></td>
                  <td><?= e($lo['namapelanggan']) ?></td>
                  <td><?= status_badge($lo['statuspesanan']) ?></td>
                  <td class="num"><?= e(rupiah($lo['totalharga'])) ?></td>
                  <td><a class="btn btn-sm" href="?page=pesanan&view=<?= e($lo['pesananid']) ?>">Detail</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
<?php
} elseif (isset($ENTITIES[$page])) {
    $cfg = $ENTITIES[$page];
    $tbl = $cfg['table'];
    $pk = $cfg['pk'];

    if (($action === 'add' && $page !== 'pengiriman') || $action === 'edit') {
        $isEdit = ($action === 'edit');
        $row = $isEdit ? one("SELECT * FROM $tbl WHERE $pk = $1", [$idParam]) : null;
        $defaultId = $isEdit ? ($row[$pk] ?? '') : next_id($tbl, $pk, $cfg['prefix']);
        ?>
        <div class="topbar">
          <h2><?= $isEdit ? 'Edit ' : 'Tambah ' ?><?= e($cfg['label']) ?></h2>
          <a href="?page=<?= e($page) ?>" class="btn">&larr; Kembali</a>
        </div>
        <div class="card">
          <form method="post" action="?page=<?= e($page) ?>">
            <input type="hidden" name="page" value="<?= e($page) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="mode" value="<?= $isEdit ? 'edit' : 'add' ?>">
            <input type="hidden" name="orig_id" value="<?= e($row[$pk] ?? '') ?>">
            <div class="form-grid">
              <?php foreach ($cfg['fields'] as $f):
                $fname = $f['name'];
                if ($page === 'staff' && $fname === 'password') {
                    $val = '';
                } else {
                    $val = $isEdit ? ($row[$fname] ?? '') : ($fname === $pk ? $defaultId : ($f['type'] === 'date' ? date('Y-m-d') : ''));
                }
                $readonly = ($isEdit && $fname === $pk) ? 'readonly' : '';
                $req = !empty($f['required']) ? 'required' : '';
              ?>
                <div class="form-field">
                  <label for="f_<?= e($fname) ?>"><?= e($f['label']) ?></label>
                  <?php if ($f['type'] === 'select'): ?>
                    <select id="f_<?= e($fname) ?>" name="<?= e($fname) ?>" <?= $req ?>>
                      <option value="">-- Pilih <?= e($f['label']) ?> --</option>
                      <?php if (!empty($f['options'])): ?>
                        <?php foreach ($f['options'] as $opt): ?>
                          <option value="<?= e($opt) ?>" <?= (string)$val === (string)$opt ? 'selected' : '' ?>><?= e($opt) ?></option>
                        <?php endforeach; ?>
                      <?php elseif (!empty($f['fk_sql'])): ?>
                        <?php foreach (rows($f['fk_sql']) as $fkOpt): ?>
                          <option value="<?= e($fkOpt['val']) ?>" <?= (string)$val === (string)$fkOpt['val'] ? 'selected' : '' ?>><?= e($fkOpt['lbl']) ?> (<?= e($fkOpt['val']) ?>)</option>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </select>
                  <?php else: ?>
                    <input
                      id="f_<?= e($fname) ?>"
                      type="<?= e($f['type']) ?>"
                      name="<?= e($fname) ?>"
                      value="<?= e($val) ?>"
                      <?= isset($f['min']) ? 'min="' . e($f['min']) . '"' : '' ?>
                      <?= isset($f['step']) ? 'step="' . e($f['step']) . '"' : '' ?>
                      <?= $readonly ?>
                      <?= $req ?>
                    >
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
            <div style="margin-top:18px;display:flex;gap:10px;">
              <button type="submit" class="btn btn-primary">Simpan</button>
              <a href="?page=<?= e($page) ?>" class="btn">Batal</a>
            </div>
          </form>
        </div>
        <?php
    } else {
        $qSearch = trim($_GET['q'] ?? '');
        $stokFilter = trim($_GET['stok_filter'] ?? 'semua');
        $where = [];
        $params = [];
        $pIdx = 1;
        if ($qSearch !== '') {
            $likes = [];
            foreach ($cfg['search'] as $scol) {
                $likes[] = "CAST($scol AS TEXT) ILIKE $" . $pIdx;
            }
            $where[] = '(' . implode(' OR ', $likes) . ')';
            $params[] = '%' . $qSearch . '%';
            $pIdx++;
        }
        if ($page === 'produk') {
            if ($stokFilter === 'hampir_habis') {
                $where[] = 'p.stok > 0 AND p.stok <= 10';
            } elseif ($stokFilter === 'kosong') {
                $where[] = 'p.stok = 0';
            }
        }
        $whereSql = empty($where) ? '' : 'WHERE ' . implode(' AND ', $where);

        if ($page === 'staff') {
            $list = rows("SELECT s.*, t.namatoko FROM staff s JOIN toko t ON s.tokoid=t.tokoid $whereSql ORDER BY s.staffid", $params);
        } elseif ($page === 'produk') {
            $list = rows("SELECT p.*, t.namatoko, pm.namapemasok FROM produk p JOIN toko t ON p.tokoid=t.tokoid JOIN pemasok pm ON p.pemasokid=pm.pemasokid $whereSql ORDER BY p.produkid", $params);
        } elseif ($page === 'pengiriman') {
            $list = rows("SELECT pg.*, pl.nama AS namapelanggan FROM pengiriman pg JOIN pesanan ps ON pg.pesananid=ps.pesananid JOIN pelanggan pl ON ps.pelangganid=pl.pelangganid $whereSql ORDER BY pg.pengirimanid DESC", $params);
        } else {
            $list = rows("SELECT * FROM $tbl $whereSql ORDER BY $pk", $params);
        }
        ?>
        <div class="topbar">
          <h2>Data <?= e($cfg['label']) ?></h2>
          <?php if ($page !== 'pengiriman'): ?>
            <a href="?page=<?= e($page) ?>&action=add" class="btn btn-primary">+ Tambah <?= e($cfg['label']) ?></a>
          <?php endif; ?>
        </div>
        <div class="card">
          <div class="toolbar">
            <form class="filter-form" method="get">
              <input type="hidden" name="page" value="<?= e($page) ?>">
              <input type="text" name="q" placeholder="Cari <?= e(strtolower($cfg['label'])) ?>..." value="<?= e($qSearch) ?>">
              <?php if ($page === 'produk'): ?>
                <select name="stok_filter">
                  <option value="semua" <?= $stokFilter === 'semua' ? 'selected' : '' ?>>Semua Stok</option>
                  <option value="hampir_habis" <?= $stokFilter === 'hampir_habis' ? 'selected' : '' ?>>Hampir Habis (1-10)</option>
                  <option value="kosong" <?= $stokFilter === 'kosong' ? 'selected' : '' ?>>Kosong (0)</option>
                </select>
              <?php endif; ?>
              <button type="submit" class="btn">Cari</button>
              <?php if ($qSearch !== '' || ($page === 'produk' && $stokFilter !== 'semua')): ?>
                <a href="?page=<?= e($page) ?>" class="btn">Reset</a>
              <?php endif; ?>
            </form>
            <span style="color:var(--muted);font-size:12.5px;">Total: <?= count($list) ?> data</span>
          </div>

          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <?php if ($page === 'staff'): ?>
                    <th>ID</th><th>Nama</th><th>Jabatan</th><th>Toko</th><th>No. Telepon</th><th>Username</th>
                  <?php elseif ($page === 'pemasok'): ?>
                    <th>ID</th><th>Nama Pemasok</th><th>Alamat</th><th>No. Telepon</th>
                  <?php elseif ($page === 'produk'): ?>
                    <th>ID</th><th>Nama Produk</th><th>Pemasok</th><th>Toko</th><th>Tempat</th><th>Harga</th><th>Stok</th>
                  <?php elseif ($page === 'pengiriman'): ?>
                    <th>ID</th><th>Pesanan</th><th>Pelanggan</th><th>Kurir</th><th>No. Resi</th><th>Tujuan</th><th>Status</th>
                  <?php endif; ?>
                  <th>Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($list as $r): ?>
                  <tr>
                    <?php if ($page === 'staff'): ?>
                      <td><strong><?= e($r['staffid']) ?></strong></td>
                      <td><?= e($r['nama']) ?></td>
                      <td><?= status_badge($r['jabatan']) ?></td>
                      <td><?= e($r['namatoko']) ?></td>
                      <td><?= e($r['notelp']) ?></td>
                      <td><?= !empty($r['username']) ? '<code>' . e($r['username']) . '</code>' : '<span style="color:var(--muted);">-</span>' ?></td>
                    <?php elseif ($page === 'pemasok'): ?>
                      <td><strong><?= e($r['pemasokid']) ?></strong></td>
                      <td><?= e($r['namapemasok']) ?></td>
                      <td><?= e($r['alamat']) ?></td>
                      <td><?= e($r['notelp']) ?></td>
                    <?php elseif ($page === 'produk'): ?>
                      <td><strong><?= e($r['produkid']) ?></strong></td>
                      <td><?= e($r['namaproduk']) ?></td>
                      <td><?= e($r['namapemasok']) ?></td>
                      <td><?= e($r['namatoko']) ?></td>
                      <td><?= e($r['tempat']) ?></td>
                      <td class="num"><?= e(rupiah($r['harga'])) ?></td>
                      <td>
                        <?= e($r['stok']) ?>
                        <?php if ((int)$r['stok'] === 0): ?>
                          <?= status_badge('Habis') ?>
                        <?php elseif ((int)$r['stok'] <= 10): ?>
                          <?= status_badge('Hampir Habis') ?>
                        <?php endif; ?>
                      </td>
                    <?php elseif ($page === 'pengiriman'): ?>
                      <td><strong><?= e($r['pengirimanid']) ?></strong></td>
                      <td><a href="?page=pesanan&view=<?= e($r['pesananid']) ?>"><?= e($r['pesananid']) ?></a></td>
                      <td><?= e($r['namapelanggan']) ?></td>
                      <td><?= e($r['kurir']) ?></td>
                      <td><?= e($r['noresi']) ?></td>
                      <td><?= e($r['alamattujuan']) ?></td>
                      <td><?= status_badge($r['statuskirim']) ?></td>
                    <?php endif; ?>
                    <td class="actions">
                      <a class="btn btn-sm" href="?page=<?= e($page) ?>&action=edit&id=<?= e($r[$pk]) ?>">Edit</a>
                      <?php if ($page !== 'pengiriman'): ?>
                        <form method="post" action="?page=<?= e($page) ?>" onsubmit="return confirm('Yakin hapus data <?= e($r[$pk]) ?>?');">
                          <input type="hidden" name="page" value="<?= e($page) ?>">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="id" value="<?= e($r[$pk]) ?>">
                          <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
        <?php
    }

} elseif ($page === 'toko') {
    if ($action === 'add' || $action === 'edit') {
        $isEdit = ($action === 'edit');
        $row = $isEdit ? one("SELECT * FROM toko WHERE tokoid=$1", [$idParam]) : null;
        $defaultId = $isEdit ? ($row['tokoid'] ?? '') : next_id('toko', 'tokoid', 'TKO');
        $curTipe = $row['tipetoko'] ?? 'Offline';
        ?>
        <div class="topbar">
          <h2><?= $isEdit ? 'Edit Toko' : 'Tambah Toko Baru' ?></h2>
          <a href="?page=toko" class="btn">&larr; Kembali</a>
        </div>
        <div class="card">
          <form method="post" action="?page=toko">
            <input type="hidden" name="page" value="toko">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="mode" value="<?= $isEdit ? 'edit' : 'add' ?>">
            <input type="hidden" name="orig_id" value="<?= e($row['tokoid'] ?? '') ?>">
            <div class="form-grid">
              <div class="form-field"><label>ID Toko</label><input type="text" name="tokoid" value="<?= e($defaultId) ?>" <?= $isEdit ? 'readonly' : 'required' ?>></div>
              <div class="form-field"><label>Nama Toko</label><input type="text" name="namatoko" value="<?= e($row['namatoko'] ?? '') ?>" required></div>
              <div class="form-field"><label>Alamat</label><input type="text" name="alamat" value="<?= e($row['alamat'] ?? '') ?>" required></div>
              <div class="form-field">
                <label>Tipe Toko</label>
                <select name="tipetoko" id="tipetoko" onchange="toggleTokoSub()" required>
                  <option value="Offline" <?= $curTipe === 'Offline' ? 'selected' : '' ?>>Offline (Toko Fisik)</option>
                  <option value="Online" <?= $curTipe === 'Online' ? 'selected' : '' ?>>Online (Shopee)</option>
                </select>
              </div>
            </div>
            <div class="sub-box" id="box_toko_offline">
              <h4>Detail Toko Offline</h4>
              <div class="form-grid"><div class="form-field"><label>Jam Operasional</label><input type="text" id="in_jam" name="jamoperasional" value="<?= e($row['jamoperasional'] ?? '') ?>"></div></div>
            </div>
            <div class="sub-box" id="box_toko_online">
              <h4>Detail Toko Online (Shopee)</h4>
              <div class="form-grid"><div class="form-field"><label>URL Toko Shopee</label><input type="text" id="in_url" name="urltoko" value="<?= e($row['urltoko'] ?? '') ?>"></div></div>
            </div>
            <div style="margin-top:18px;display:flex;gap:10px;">
              <button type="submit" class="btn btn-primary">Simpan</button>
              <a href="?page=toko" class="btn">Batal</a>
            </div>
          </form>
        </div>
        <script>
        function toggleTokoSub() {
          var v = document.getElementById('tipetoko').value;
          document.getElementById('box_toko_offline').style.display = (v === 'Offline') ? 'block' : 'none';
          document.getElementById('box_toko_online').style.display = (v === 'Online') ? 'block' : 'none';
          document.getElementById('in_jam').required = (v === 'Offline');
          document.getElementById('in_url').required = (v === 'Online');
        }
        toggleTokoSub();
        </script>
        <?php
    } else {
        $list = rows("SELECT * FROM toko ORDER BY tokoid");
        ?>
        <div class="topbar"><h2>Data Toko</h2><a href="?page=toko&action=add" class="btn btn-primary">+ Tambah Toko</a></div>
        <div class="card"><div class="table-wrap"><table>
          <thead><tr><th>ID</th><th>Nama Toko</th><th>Alamat</th><th>Tipe</th><th>Info Saluran</th><th>Aksi</th></tr></thead>
          <tbody><?php foreach ($list as $r): ?><tr>
            <td><strong><?= e($r['tokoid']) ?></strong></td><td><?= e($r['namatoko']) ?></td><td><?= e($r['alamat']) ?></td><td><?= status_badge($r['tipetoko']) ?></td>
            <td><?= !empty($r['jamoperasional']) ? e($r['jamoperasional']) : e(($r['platform'] ?? '') . ' ' . ($r['urltoko'] ?? '')) ?></td>
            <td class="actions"><a class="btn btn-sm" href="?page=toko&action=edit&id=<?= e($r['tokoid']) ?>">Edit</a></td>
          </tr><?php endforeach; ?></tbody>
        </table></div></div>
        <?php
    }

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
    <div class="topbar"><h2>Data Pelanggan</h2></div>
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
      <div class="table-wrap">
        <table>
          <thead><tr><th>ID</th><th>Nama</th><th>No. Telp</th><th>Alamat</th><th>Tipe</th><th>Identitas Saluran</th><th>Riwayat</th></tr></thead>
          <tbody>
            <?php foreach ($list as $r): ?>
              <tr>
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
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php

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
              <div style="display:flex;gap:8px;">
                <a href="?page=pesanan&action=edit&id=<?= e($ps['pesananid']) ?>" class="btn">Edit Header</a>
                <a href="?page=pesanan" class="btn">&larr; Semua Pesanan</a>
              </div>
            </div>
            <div class="grid-2">
              <div class="card">
                <h3>Informasi Pesanan</h3>
                <table class="kv-table">
                  <tr><td>ID Pesanan</td><td><strong><?= e($ps['pesananid']) ?></strong></td></tr>
                  <tr><td>Saluran</td><td><?= status_badge($ps['tipepesanan']) ?></td></tr>
                  <tr><td>Tanggal</td><td><?= e($ps['tanggalpesanan']) ?></td></tr>
                  <tr><td>Pelanggan</td><td><?= e($ps['namapelanggan']) ?> (<?= e($ps['pelangganid']) ?>)</td></tr>
                  <tr><td>Toko</td><td><?= e($ps['namatoko']) ?></td></tr>
                  <tr><td>Staff Penanggung Jawab</td><td><?= e($ps['namastaff']) ?> — <?= e($ps['jabatan']) ?></td></tr>
                  <tr><td>Total Harga</td><td><strong><?= e(rupiah($ps['totalharga'])) ?></strong></td></tr>
                  <tr><td>Metode Pembayaran</td><td><strong><?= e($ps['metodepembayaran']) ?></strong></td></tr>
                  <tr>
                    <td>Status Pesanan</td>
                    <td>
                      <form method="post" action="?page=pesanan" style="display:flex;gap:8px;align-items:center;">
                        <input type="hidden" name="page" value="pesanan">
                        <input type="hidden" name="action" value="quick_status">
                        <input type="hidden" name="pesananid" value="<?= e($ps['pesananid']) ?>">
                        <select name="statuspesanan">
                          <?php foreach (['Pending', 'Diproses', 'Selesai', 'Batal'] as $st): ?>
                            <option value="<?= $st ?>" <?= $ps['statuspesanan'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                          <?php endforeach; ?>
                        </select>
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
                  <p style="margin:8px 0 0;"><strong>Pengiriman (<?= e($kirim['pengirimanid']) ?>):</strong> <?= e($kirim['kurir']) ?> (Resi: <?= e($kirim['noresi']) ?>) &bull; <?= status_badge($kirim['statuskirim']) ?> <a href="?page=pengiriman&action=edit&id=<?= e($kirim['pengirimanid']) ?>" style="margin-left:6px;font-size:12px;">Edit</a></p>
                <?php elseif ($ps['tipepesanan'] === 'Online'): ?>
                  <p class="empty-msg">Belum ada catatan pengiriman.</p>
                <?php else: ?>
                  <p class="empty-msg" style="font-size:12.5px;">Pesanan Offline langsung ditangani kasir tanpa pengiriman.</p>
                <?php endif; ?>
              </div>
            </div>
            <div class="card">
              <h3>Item Produk dalam Pesanan</h3>
              <div class="table-wrap"><table>
                <thead><tr><th>ID Detail</th><th>Produk</th><th>Harga Satuan</th><th>Jumlah</th><th>Subtotal</th><th>Aksi</th></tr></thead>
                <tbody>
                  <?php foreach ($details as $d): ?><tr>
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
                  </tr><?php endforeach; ?>
                </tbody>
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
        $staffs = rows("SELECT staffid, nama, jabatan FROM staff ORDER BY staffid");
        $produks = rows("SELECT produkid, namaproduk, harga, stok FROM produk ORDER BY namaproduk");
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
                  <option value="Online" selected>Online (Shopee &rarr; TKO002)</option>
                  <option value="Offline">Offline (Kasir Toko &rarr; TKO001)</option>
                </select>
              </div>
              <div class="form-field">
                <label>Staff Penanggung Jawab</label>
                <select name="staffid" required>
                  <?php foreach ($staffs as $s): ?>
                    <option value="<?= e($s['staffid']) ?>" <?= $s['staffid'] === $me['staffid'] ? 'selected' : '' ?>><?= e($s['nama']) ?> (<?= e($s['jabatan']) ?>)</option>
                  <?php endforeach; ?>
                </select>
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
                    <option value="existing">Pilih Pelanggan Terdaftar</option>
                    <option value="new">Pelanggan Baru (Input Langsung)</option>
                    <option value="walkin">Pelanggan Umum / Walk-in (Kasir)</option>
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
                <div class="form-field"><label>Metode Pembayaran</label><select name="metodepembayaran" required><option value="QRIS">QRIS</option><option value="Cash">Cash</option><option value="Transfer Bank">Transfer Bank</option><option value="Virtual Account">Virtual Account</option><option value="Debit Card">Debit Card</option></select></div>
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
    } elseif ($action === 'edit') {
        $ps = one("SELECT * FROM pesanan WHERE pesananid=$1", [$idParam]);
        if (!$ps) {
            echo '<div class="alert alert-error">Pesanan tidak ditemukan.</div>';
        } else {
            $pelanggans = rows("SELECT pelangganid, nama FROM pelanggan ORDER BY pelangganid");
            $tokos = rows("SELECT tokoid, namatoko FROM toko ORDER BY tokoid");
            $staffs = rows("SELECT staffid, nama FROM staff ORDER BY staffid");
            $curTipe = $ps['tipepesanan'] ?? 'Online';
            ?>
            <div class="topbar"><h2>Edit Header Pesanan: <?= e($ps['pesananid']) ?></h2><a href="?page=pesanan&view=<?= e($ps['pesananid']) ?>" class="btn">&larr; Kembali</a></div>
            <div class="card">
              <form method="post" action="?page=pesanan">
                <input type="hidden" name="page" value="pesanan"><input type="hidden" name="action" value="update_header"><input type="hidden" name="orig_id" value="<?= e($ps['pesananid']) ?>">
                <div class="form-grid">
                  <div class="form-field"><label>ID Pesanan</label><input type="text" value="<?= e($ps['pesananid']) ?>" readonly></div>
                  <div class="form-field"><label>Saluran</label><select name="tipepesanan" id="edit_tipepesanan" onchange="toggleEditPesananSub()" required><option value="Online" <?= $curTipe === 'Online' ? 'selected' : '' ?>>Online (Shopee)</option><option value="Offline" <?= $curTipe === 'Offline' ? 'selected' : '' ?>>Offline (Kasir Toko)</option></select></div>
                  <div class="form-field"><label>Pelanggan</label><select name="pelangganid" required><?php foreach ($pelanggans as $pl): ?><option value="<?= e($pl['pelangganid']) ?>" <?= $ps['pelangganid'] === $pl['pelangganid'] ? 'selected' : '' ?>><?= e($pl['nama']) ?></option><?php endforeach; ?></select></div>
                  <div class="form-field"><label>Toko</label><select name="tokoid" required><?php foreach ($tokos as $t): ?><option value="<?= e($t['tokoid']) ?>" <?= $ps['tokoid'] === $t['tokoid'] ? 'selected' : '' ?>><?= e($t['namatoko']) ?></option><?php endforeach; ?></select></div>
                  <div class="form-field"><label>Staff</label><select name="staffid" required><?php foreach ($staffs as $s): ?><option value="<?= e($s['staffid']) ?>" <?= $ps['staffid'] === $s['staffid'] ? 'selected' : '' ?>><?= e($s['nama']) ?></option><?php endforeach; ?></select></div>
                  <div class="form-field"><label>Tanggal</label><input type="date" name="tanggalpesanan" value="<?= e($ps['tanggalpesanan']) ?>" required></div>
                  <div class="form-field"><label>Metode Pembayaran</label><select name="metodepembayaran" required><?php foreach (['Cash', 'QRIS', 'Transfer Bank', 'Virtual Account', 'Debit Card'] as $mp): ?><option value="<?= $mp ?>" <?= ($ps['metodepembayaran'] ?? '') === $mp ? 'selected' : '' ?>><?= $mp ?></option><?php endforeach; ?></select></div>
                  <div class="form-field"><label>Status</label><select name="statuspesanan" required><?php foreach (['Pending', 'Diproses', 'Selesai', 'Batal'] as $st): ?><option value="<?= $st ?>" <?= $ps['statuspesanan'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="sub-box" id="edit_box_off"><h4>Detail Pesanan Offline</h4><div class="form-grid"><div class="form-field"><label>Nomor Nota Kasir</label><input type="text" id="edit_in_nota" name="nomornota" value="<?= e($ps['nomornota'] ?? '') ?>"></div></div></div>
                <div class="sub-box" id="edit_box_onl"><h4>Detail Pesanan Shopee</h4><div class="form-grid"><div class="form-field"><label>Kode Pesanan Shopee</label><input type="text" id="edit_in_kode" name="kodepesananonline" value="<?= e($ps['kodepesananonline'] ?? '') ?>"></div></div></div>
                <div style="margin-top:18px;display:flex;gap:10px;"><button type="submit" class="btn btn-primary">Simpan Perubahan</button><a href="?page=pesanan&view=<?= e($ps['pesananid']) ?>" class="btn">Batal</a></div>
              </form>
            </div>
            <script>
            function toggleEditPesananSub() {
              var isOff = (document.getElementById('edit_tipepesanan').value === 'Offline');
              document.getElementById('edit_box_off').style.display = isOff ? 'block' : 'none';
              document.getElementById('edit_box_onl').style.display = isOff ? 'none' : 'block';
              document.getElementById('edit_in_nota').required = isOff;
              document.getElementById('edit_in_kode').required = !isOff;
            }
            toggleEditPesananSub();
            </script>
            <?php
        }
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
        $list = rows("SELECT ps.*, pl.nama AS namapelanggan, t.namatoko, s.nama AS namastaff FROM pesanan ps JOIN pelanggan pl ON ps.pelangganid=pl.pelangganid JOIN toko t ON ps.tokoid=t.tokoid JOIN staff s ON ps.staffid=s.staffid $whereSql ORDER BY ps.tanggalpesanan DESC, ps.pesananid DESC", $params);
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
              <td class="actions">
                <a class="btn btn-primary btn-sm" href="?page=pesanan&view=<?= e($r['pesananid']) ?>">Detail</a>
                <a class="btn btn-sm" href="?page=pesanan&action=edit&id=<?= e($r['pesananid']) ?>">Edit</a>
                <form method="post" action="?page=pesanan" onsubmit="return confirm('Hapus pesanan <?= e($r['pesananid']) ?>? Stok produk akan dikembalikan.');">
                  <input type="hidden" name="page" value="pesanan"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($r['pesananid']) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            </tr><?php endforeach; ?></tbody>
          </table></div>
        </div>
        <?php
    }

} elseif ($page === 'laporan') {
    $lap1 = rows('SELECT p.ProdukID AS "ID Produk", p.NamaProduk AS "Nama Produk", TO_CHAR(p.Harga, \'Rp FM999,999,999\') AS "Harga Satuan", p.Stok AS "Sisa Stok", p.Tempat AS "Tempat", pm.NamaPemasok AS "Pemasok" FROM PRODUK p JOIN PEMASOK pm ON p.PemasokID=pm.PemasokID ORDER BY p.Stok ASC');
    $lap2 = rows('SELECT t.TipeToko AS "Saluran Penjualan", t.NamaToko AS "Nama Toko", COUNT(ps.PesananID) AS "Jumlah Transaksi Selesai", SUM(ps.TotalHarga) AS "Total Omzet (Rp)", ROUND(AVG(ps.TotalHarga)::NUMERIC, 2) AS "Rata-Rata Nilai Pesanan (Rp)" FROM TOKO t JOIN PESANAN ps ON t.TokoID=ps.TokoID WHERE ps.StatusPesanan=\'Selesai\' GROUP BY t.TipeToko, t.NamaToko ORDER BY "Total Omzet (Rp)" DESC');
    $lap3 = rows('SELECT pr.ProdukID AS "ID Produk", pr.NamaProduk AS "Nama Produk", pm.NamaPemasok AS "Pemasok", SUM(dp.Jumlah) AS "Total Terjual (Pcs)", SUM(dp.SubTotal) AS "Total Pendapatan Produk (Rp)" FROM DETAILPESANAN dp JOIN PRODUK pr ON dp.ProdukID=pr.ProdukID JOIN PEMASOK pm ON pr.PemasokID=pm.PemasokID GROUP BY pr.ProdukID, pr.NamaProduk, pm.NamaPemasok ORDER BY "Total Terjual (Pcs)" DESC');
    $lap4 = rows('SELECT ps.PesananID AS "ID Pesanan", ps.KodePesananOnline AS "Kode Invoice Shopee", pl.Nama AS "Nama Pembeli", pg.Kurir AS "Ekspedisi", pg.NoResi AS "Nomor Resi", pg.AlamatTujuan AS "Tujuan Pengiriman", pg.StatusKirim AS "Status Kirim" FROM PESANAN ps JOIN PELANGGAN pl ON ps.PelangganID=pl.PelangganID JOIN PENGIRIMAN pg ON ps.PesananID=pg.PesananID WHERE ps.TipePesanan=\'Online\' ORDER BY ps.TanggalPesanan DESC');
    ?>
    <div class="topbar"><h2>Laporan Operasional &amp; Omzet (Owner)</h2></div>
    <div class="card"><h3>1. Inventaris Produk &amp; Tempat Penyimpanan</h3><?php render_table($lap1); ?></div>
    <div class="card"><h3>2. Perbandingan Omzet Toko Fisik vs Shopee (Selesai)</h3><?php render_table($lap2); ?></div>
    <div class="card"><h3>3. Produk Terlaris &amp; Pendapatan per Produk</h3><?php render_table($lap3); ?></div>
    <div class="card"><h3>4. Pelacakan Pengiriman Pesanan Shopee</h3><?php render_table($lap4); ?></div>
<?php
} else {
    echo '<div class="alert alert-error">Halaman tidak ditemukan.</div>';
}
?>
  </main>
</div>
  <script src="../assets/bootstrap.bundle.min.js"></script>
</body>
</html>
