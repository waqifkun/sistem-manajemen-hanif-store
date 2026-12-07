# Sistem Manajemen Toko — Hanif Official Store

Aplikasi web manajemen inventaris, penjualan multi-saluran (*Toko Fisik / Offline* dan *Shopee / Online*), serta pelacakan pengiriman berbasis **PHP Native** dan **PostgreSQL**. Proyek ini dikembangkan untuk mengatasi masalah *stock mismatch* antarsaluran penjualan, memudahkan pelacakan tempat penyimpanan barang (`Storage` & `Tempat Bersih`), serta memisahkan hak akses operasional antara **Owner** dan **Pekerja**.

---

## Tech Stack

- **Backend**: PHP 8+ (ekstensi `pgsql` / `pg_connect`)
- **Database**: PostgreSQL 15+ (dengan *Trigger* & *Row-Level Locking*)
- **Frontend**: HTML5, Bootstrap 5.3.3 (lokal di `assets/`), dan Custom CSS tema Biru & Putih (`style.css`)

---

## Struktur Direktori

```text
hanif_store/
├── assets/
│   ├── bootstrap.min.css        # Bootstrap 5.3.3 CSS (lokal / offline-ready)
│   └── bootstrap.bundle.min.js  # Bootstrap 5.3.3 JS Bundle (lokal)
├── owner/
│   └── index.php                # Portal Owner (akses penuh, master data & laporan)
├── pekerja/
│   └── index.php                # Portal Pekerja (operasional harian tanpa omzet/hapus)
├── database.sql                 # DDL 8 tabel, index, trigger stok & data contoh
├── db.php                       # Koneksi PostgreSQL, helper query & auth/RBAC
├── index.php                    # Halaman login & redirect sesuai role
├── logout.php                   # Penghapusan session & logout
├── style.css                    # Tema biru-putih kustom di atas Bootstrap 5
└── README.md                    # Dokumentasi sistem & panduan instalasi
```

---

## Arsitektur Basis Data (8 Tabel)

Basis data `hanif_official_store` dirancang hingga bentuk normal ketiga (**3NF**) dengan **8 tabel utama**:

1. **`TOKO`** — Data saluran toko fisik (`Offline`) dan toko online (`Shopee`) secara *disjoint*.
2. **`STAFF`** — Data pemilik (`Jabatan = 'Owner'`) dan pekerja (`Kasir`, `Admin Shopee`, `Pengemas`), lengkap dengan `Username` & `Password` (*bcrypt*).
3. **`PEMASOK`** — Data supplier/konveksi penyedia barang.
4. **`PRODUK`** — Katalog produk, harga, stok, serta atribut `Tempat` (`'Storage'` atau `'Tempat Bersih'`).
5. **`PELANGGAN`** — Data pelanggan *Offline* (walk-in) dan *Online* (`Username` Shopee).
6. **`PESANAN`** — Header transaksi *Offline* dan *Online*, termasuk `MetodePembayaran`, `StatusPesanan` (`Pending`, `Diproses`, `Selesai`, `Batal`), dan `TotalHarga`.
7. **`DETAILPESANAN`** — Rincian item per pesanan (`Jumlah`, `HargaSatuan`, `SubTotal`).
8. **`PENGIRIMAN`** — Data ekspedisi (`Kurir`, `NoResi`, `AlamatTujuan`, `StatusKirim`) untuk pesanan *Online*.

### Sinkronisasi Stok Otomatis
- **Trigger PostgreSQL (`trg_detailpesanan_stok` / `fn_update_stok()`)**: Setiap `INSERT`, `UPDATE`, atau `DELETE` pada `DETAILPESANAN` otomatis mengurangi/mengembalikan `PRODUK.Stok`.
- **Concurrency Control**: Penambahan/penghapusan item pada aplikasi menggunakan transaksi database dan `SELECT ... FOR UPDATE` untuk mencegah stok minus saat akses bersamaan.

---

## Pembagian Hak Akses (RBAC)

| Modul | Owner (`Jabatan = 'Owner'`) | Pekerja (`Kasir` / `Admin Shopee` / `Pengemas`) |
| :--- | :---: | :---: |
| **Dashboard Operasional** | ✅ (+ Total Pendapatan `Selesai`) | ✅ (Tanpa omzet/pendapatan) |
| **Toko, Staff & Pemasok** | ✅ Maintain & Query | ❌ Ditolak di server |
| **Produk & Stok (`Tempat`)** | ✅ Maintain & Query | ✅ Query Only (cek stok & tempat) |
| **Pelanggan** | ✅ Query & Riwayat | ✅ Query & Riwayat |
| **Pesanan & Detail** | ✅ Full CRUD | ✅ Buat, lihat, ubah status & kelola item *(tanpa edit header/hapus)* |
| **Pengiriman** | ✅ Query & Update Resi/Status | ✅ Query & Update Resi/Status |
| **Laporan (4 Jenis)** | ✅ Full Access | ❌ Ditolak di server |

### Fitur Keamanan
- **Password Hashing**: `password_hash(..., PASSWORD_BCRYPT)` & `password_verify()`.
- **Session Protection**: `session_regenerate_id(true)` setiap login berhasil & pengecekan `require_login()`.
- **Server-Side RBAC**: `require_role('owner' | 'pekerja')` + validasi halaman (`$ALLOWED_PAGES`) dan aksi `POST`.
- **Audit Trail**: `PESANAN.StaffID` otomatis terisi dari akun staff yang login di portal Pekerja.
- **Anti SQL Injection & XSS**: Seluruh query berparameter memakai `pg_query_params()` dan output HTML di-escape dengan `htmlspecialchars()`.

---

## Cara Instalasi & Menjalankan Secara Lokal

### 1. Prasyarat
- **PostgreSQL** (versi 15 atau lebih baru) + **DBeaver** / **pgAdmin** / `psql`
- **XAMPP** (Apache + PHP 8+) atau web server PHP lokal dengan ekstensi `pgsql` aktif

### 2. Setup Database PostgreSQL
1. Buat database baru bernama **`hanif_official_store`**:
   ```sql
   CREATE DATABASE hanif_official_store;
   ```
2. Konek ke database `hanif_official_store`, lalu jalankan seluruh isi file [`database.sql`](database.sql) (membuat 8 tabel, 4 index, fungsi trigger `fn_update_stok()`, trigger `trg_detailpesanan_stok`, dan data contoh).

### 3. Konfigurasi Koneksi PHP
Buka [`db.php`](db.php) dan sesuaikan kredensial PostgreSQL jika berbeda:
```php
$host = 'localhost';
$port = '5432';
$dbname = 'hanif_official_store';
$user = 'postgres';
$password = '123'; // Sesuaikan dengan password PostgreSQL Anda
```

> **Catatan XAMPP (macOS/Windows):** Pastikan ekstensi `extension=pgsql` aktif di `php.ini`, lalu restart Apache di XAMPP Control Panel.

### 4. Jalankan Aplikasi Web
1. Salin folder `hanif_store` ke direktori root web server Anda:
   - **macOS (XAMPP)**: `/Applications/XAMPP/xamppfiles/htdocs/hanif_store`
   - **Windows (XAMPP)**: `C:\xampp\htdocs\hanif_store`
   *(Atau jalankan langsung via PHP built-in server dari dalam folder `hanif_store`: `php -S localhost:8000`)*
2. Buka browser dan akses:
   ```text
   http://localhost/hanif_store/
   ```

---

## Akun Demo (Data Contoh `database.sql`)

| Role | Nama | Username | Password |
| :--- | :--- | :--- | :--- |
| **Owner** | Hanif Pratama | `owner` | `123` |
| **Pekerja — Kasir** | Rehan | `kasir` | `123` |
| **Pekerja — Admin Shopee** | Rusdi | `shopee` | `123` |

---

## Tim Penyusun

**Kelompok 10 — Paralel 4**  
Program Studi Ilmu Komputer, Sekolah Sains Data Matematika dan Informatika, **IPB University (2026)**
- Abid Rizqi Ananto Putro (`M0403251037`)
- Dewi Eka Leviana (`M0403251087`)
- Abdullah Waqif Lautsi (`M0403251170`)
