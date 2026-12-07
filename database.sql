-- ============================================================================
-- SISTEM MANAJEMEN TOKO HANIF OFFICIAL STORE
-- Versi 8 Tabel (Ringkas, Single-Table, Disjoint, MetodePembayaran di PESANAN)
-- ============================================================================
-- CARA MENJALANKAN:
-- 1. Jika database 'hanif_official_store' belum ada, jalankan dulu di database 'postgres':
--    CREATE DATABASE hanif_official_store;
-- 2. Koneksikan DBeaver / pgAdmin ke database 'hanif_official_store',
--    lalu jalankan query di bawah ini.
--    (Jika pakai DBeaver dan error di fungsi trigger, blok bagian FUNCTION & TRIGGER
--     lalu jalankan dengan Cmd+Enter.)
-- ============================================================================

-- Hapus tabel lama (termasuk 7 tabel yang sudah digabung) agar bersih
DROP TABLE IF EXISTS PENGIRIMAN CASCADE;
DROP TABLE IF EXISTS PEMBAYARAN CASCADE;
DROP TABLE IF EXISTS DETAILPESANAN CASCADE;
DROP TABLE IF EXISTS PESANANONLINE CASCADE;
DROP TABLE IF EXISTS PESANANOFFLINE CASCADE;
DROP TABLE IF EXISTS PESANAN CASCADE;
DROP TABLE IF EXISTS PELANGGANONLINE CASCADE;
DROP TABLE IF EXISTS PELANGGANOFFLINE CASCADE;
DROP TABLE IF EXISTS PELANGGAN CASCADE;
DROP TABLE IF EXISTS PRODUK CASCADE;
DROP TABLE IF EXISTS PEMASOK CASCADE;
DROP TABLE IF EXISTS LOKASIPENYIMPANAN CASCADE;
DROP TABLE IF EXISTS STAFF CASCADE;
DROP TABLE IF EXISTS TOKOONLINE CASCADE;
DROP TABLE IF EXISTS TOKOOFFLINE CASCADE;
DROP TABLE IF EXISTS TOKO CASCADE;
DROP TABLE IF EXISTS OWNER CASCADE;

-- ============================================================================
-- 1. CREATE TABLE (8 TABEL)
-- ============================================================================

CREATE TABLE TOKO (
    TokoID VARCHAR(10) NOT NULL,
    NamaToko VARCHAR(100) NOT NULL,
    Alamat VARCHAR(200) NOT NULL,
    TipeToko VARCHAR(20) NOT NULL,
    JamOperasional VARCHAR(50),
    Platform VARCHAR(50),
    URLToko VARCHAR(150),
    CONSTRAINT PK_Toko PRIMARY KEY (TokoID),
    CONSTRAINT UQ_Toko_URL UNIQUE (URLToko),
    CONSTRAINT CHK_TipeToko CHECK (TipeToko IN ('Offline', 'Online'))
);

CREATE TABLE STAFF (
    StaffID VARCHAR(10) NOT NULL,
    TokoID VARCHAR(10) NOT NULL,
    Nama VARCHAR(100) NOT NULL,
    Jabatan VARCHAR(50) NOT NULL,
    NoTelp VARCHAR(20) NOT NULL,
    Username VARCHAR(50),
    Password VARCHAR(255),
    CONSTRAINT PK_Staff PRIMARY KEY (StaffID),
    CONSTRAINT UQ_Staff_Username UNIQUE (Username),
    CONSTRAINT FK_Staff_Toko FOREIGN KEY (TokoID) REFERENCES TOKO(TokoID)
        ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE PEMASOK (
    PemasokID VARCHAR(10) NOT NULL,
    NamaPemasok VARCHAR(100) NOT NULL,
    Alamat VARCHAR(200) NOT NULL,
    NoTelp VARCHAR(20) NOT NULL,
    CONSTRAINT PK_Pemasok PRIMARY KEY (PemasokID)
);

CREATE TABLE PRODUK (
    ProdukID VARCHAR(10) NOT NULL,
    PemasokID VARCHAR(10) NOT NULL,
    TokoID VARCHAR(10) NOT NULL,
    NamaProduk VARCHAR(100) NOT NULL,
    Harga NUMERIC(12, 2) NOT NULL,
    Stok INT NOT NULL DEFAULT 0,
    Tempat VARCHAR(30) NOT NULL,
    CONSTRAINT PK_Produk PRIMARY KEY (ProdukID),
    CONSTRAINT FK_Produk_Pemasok FOREIGN KEY (PemasokID) REFERENCES PEMASOK(PemasokID)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT FK_Produk_Toko FOREIGN KEY (TokoID) REFERENCES TOKO(TokoID)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT CHK_Harga CHECK (Harga >= 0),
    CONSTRAINT CHK_Stok CHECK (Stok >= 0),
    CONSTRAINT CHK_Tempat CHECK (Tempat IN ('Storage', 'Tempat Bersih'))
);

CREATE TABLE PELANGGAN (
    PelangganID VARCHAR(15) NOT NULL,
    Nama VARCHAR(100) NOT NULL,
    NoTelp VARCHAR(20) NOT NULL,
    Alamat VARCHAR(200) NOT NULL,
    TipePelanggan VARCHAR(20) NOT NULL,
    Username VARCHAR(50),
    CONSTRAINT PK_Pelanggan PRIMARY KEY (PelangganID),
    CONSTRAINT UQ_Pelanggan_Username UNIQUE (Username),
    CONSTRAINT CHK_TipePelanggan CHECK (TipePelanggan IN ('Offline', 'Online'))
);

CREATE TABLE PESANAN (
    PesananID VARCHAR(15) NOT NULL,
    PelangganID VARCHAR(15) NOT NULL,
    TokoID VARCHAR(10) NOT NULL,
    StaffID VARCHAR(10) NOT NULL,
    TanggalPesanan DATE NOT NULL,
    TipePesanan VARCHAR(20) NOT NULL,
    NomorNota VARCHAR(30),
    PlatformPemesanan VARCHAR(50),
    KodePesananOnline VARCHAR(50),
    MetodePembayaran VARCHAR(30) NOT NULL,
    StatusPesanan VARCHAR(20) NOT NULL DEFAULT 'Pending',
    TotalHarga NUMERIC(12, 2) NOT NULL DEFAULT 0.00,
    CONSTRAINT PK_Pesanan PRIMARY KEY (PesananID),
    CONSTRAINT UQ_Pesanan_NomorNota UNIQUE (NomorNota),
    CONSTRAINT UQ_Pesanan_KodeOnline UNIQUE (KodePesananOnline),
    CONSTRAINT FK_Pesanan_Pelanggan FOREIGN KEY (PelangganID) REFERENCES PELANGGAN(PelangganID)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT FK_Pesanan_Toko FOREIGN KEY (TokoID) REFERENCES TOKO(TokoID)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT FK_Pesanan_Staff FOREIGN KEY (StaffID) REFERENCES STAFF(StaffID)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT CHK_TipePesanan CHECK (TipePesanan IN ('Offline', 'Online')),
    CONSTRAINT CHK_StatusPesanan CHECK (StatusPesanan IN ('Pending', 'Diproses', 'Selesai', 'Batal')),
    CONSTRAINT CHK_TotalHarga CHECK (TotalHarga >= 0)
);

CREATE TABLE DETAILPESANAN (
    DetailPesananID VARCHAR(15) NOT NULL,
    PesananID VARCHAR(15) NOT NULL,
    ProdukID VARCHAR(10) NOT NULL,
    Jumlah INT NOT NULL,
    HargaSatuan NUMERIC(12, 2) NOT NULL,
    SubTotal NUMERIC(12, 2) NOT NULL,
    CONSTRAINT PK_DetailPesanan PRIMARY KEY (DetailPesananID),
    CONSTRAINT FK_Detail_Pesanan FOREIGN KEY (PesananID) REFERENCES PESANAN(PesananID)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT FK_Detail_Produk FOREIGN KEY (ProdukID) REFERENCES PRODUK(ProdukID)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT CHK_Jumlah CHECK (Jumlah > 0),
    CONSTRAINT CHK_HargaSatuan CHECK (HargaSatuan >= 0),
    CONSTRAINT CHK_SubTotal CHECK (SubTotal >= 0)
);

CREATE TABLE PENGIRIMAN (
    PengirimanID VARCHAR(15) NOT NULL,
    PesananID VARCHAR(15) NOT NULL,
    Kurir VARCHAR(50) NOT NULL,
    NoResi VARCHAR(50) NOT NULL,
    AlamatTujuan VARCHAR(200) NOT NULL,
    StatusKirim VARCHAR(20) NOT NULL,
    CONSTRAINT PK_Pengiriman PRIMARY KEY (PengirimanID),
    CONSTRAINT UQ_Pengiriman_Pesanan UNIQUE (PesananID),
    CONSTRAINT UQ_Pengiriman_NoResi UNIQUE (NoResi),
    CONSTRAINT FK_Pengiriman_Pesanan FOREIGN KEY (PesananID) REFERENCES PESANAN(PesananID)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT CHK_StatusKirim CHECK (StatusKirim IN ('Dikemas', 'Dikirim', 'Diterima'))
);

-- ============================================================================
-- 2. INDEX
-- ============================================================================

CREATE INDEX IDX_Produk_Nama ON PRODUK(NamaProduk);
CREATE INDEX IDX_Produk_Toko_Tempat ON PRODUK(TokoID, Tempat);
CREATE INDEX IDX_Pesanan_Tanggal_Status ON PESANAN(TanggalPesanan, StatusPesanan);
CREATE INDEX IDX_DetailPesanan_Produk ON DETAILPESANAN(ProdukID);

-- ============================================================================
-- 3. INSERT DATA CONTOH REALISTIS (1 TOKO OFFLINE + 1 SHOPEE)
-- ============================================================================

INSERT INTO TOKO (TokoID, NamaToko, Alamat, TipeToko, JamOperasional, Platform, URLToko) VALUES
('TKO001', 'Hanif Official Store (Toko Fisik)', 'Jl. Pajajaran No. 10, Bogor', 'Offline', '08:00 - 21:00 WIB', NULL, NULL),
('TKO002', 'Hanif Official Store (Shopee)', 'Jl. Pajajaran No. 10, Bogor', 'Online', NULL, 'Shopee', 'https://shopee.co.id/hanifofficialstore');

-- Password semua akun dummy di bawah adalah '123' (hash bcrypt)
INSERT INTO STAFF (StaffID, TokoID, Nama, Jabatan, NoTelp, Username, Password) VALUES
('STF000', 'TKO001', 'Hanif Pratama', 'Owner', '081122334455', 'owner', '$2y$10$jXHOJ2UK7pnd3TxaYKQn7OBhFywHn1Qg/.Q6aDd8dqVJdaAq7j1Gi'),
('STF001', 'TKO002', 'Rusdi', 'Admin Shopee', '085611112222', 'shopee', '$2y$10$jXHOJ2UK7pnd3TxaYKQn7OBhFywHn1Qg/.Q6aDd8dqVJdaAq7j1Gi'),
('STF002', 'TKO002', 'Azril', 'Pengemas', '085622223333', NULL, NULL),
('STF003', 'TKO001', 'Rehan', 'Kasir', '085633334444', 'kasir', '$2y$10$jXHOJ2UK7pnd3TxaYKQn7OBhFywHn1Qg/.Q6aDd8dqVJdaAq7j1Gi');

INSERT INTO PEMASOK (PemasokID, NamaPemasok, Alamat, NoTelp) VALUES
('ALX001', 'Alex Konveksi', 'Jl. Tekstil Raya No. 12, Bandung', '082111222333'),
('BZR777', 'Bhizer Garment', 'Jl. Konveksi Makmur No. 77, Tanah Abang', '082222333444');

INSERT INTO PRODUK (ProdukID, PemasokID, TokoID, NamaProduk, Harga, Stok, Tempat) VALUES
('CLN002', 'ALX001', 'TKO001', 'Celana Panjang Hitam', 65000.00, 45, 'Tempat Bersih'),
('KMJ001', 'ALX001', 'TKO002', 'Kemeja Hitam Lengan Pendek', 70000.00, 30, 'Storage'),
('KMJ002', 'ALX001', 'TKO002', 'Kemeja Hitam Lengan Panjang', 75000.00, 1, 'Storage'),
('CLN021', 'BZR777', 'TKO001', 'Celana Baggy', 85000.00, 8, 'Tempat Bersih'),
('SHRT74', 'BZR777', 'TKO001', 'Kaos Polos Hitam', 50000.00, 120, 'Tempat Bersih'),
('SHRT75', 'BZR777', 'TKO002', 'Kaos Polos Putih', 50000.00, 95, 'Storage');

INSERT INTO PELANGGAN (PelangganID, Nama, NoTelp, Alamat, TipePelanggan, Username) VALUES
('PLG000', 'Pelanggan Umum (Walk-in)', '-', 'Toko Fisik', 'Offline', NULL),
('PLG001', 'Budi Galaxy', '087822999811', 'Tangerang', 'Online', 'budbud'),
('PLG002', 'Andi Wijaya', '081299887766', 'Bogor Barat', 'Online', 'andiwjy'),
('PLG003', 'Siti Nurhaliza', '081388776655', 'Depok', 'Online', 'sitinur_id'),
('PLG004', 'Mr. Ironi', '086439908111', 'Bogor Tengah', 'Offline', NULL),
('PLG005', 'Fajar Sadboy', '081655443322', 'Cibinong, Bogor', 'Offline', NULL),
('PLG006', 'Lesti Kejora', '081744332211', 'Ciawi, Bogor', 'Offline', NULL);

INSERT INTO PESANAN (PesananID, PelangganID, TokoID, StaffID, TanggalPesanan, TipePesanan, NomorNota, PlatformPemesanan, KodePesananOnline, MetodePembayaran, StatusPesanan, TotalHarga) VALUES
('PSN001', 'PLG001', 'TKO002', 'STF001', '2025-11-02', 'Online', NULL, 'Shopee', 'SHP-251102-9981', 'QRIS', 'Diproses', 210000.00),
('PSN002', 'PLG004', 'TKO001', 'STF003', '2025-11-03', 'Offline', 'NOTA-20251103-001', NULL, NULL, 'Cash', 'Selesai', 235000.00),
('PSN003', 'PLG002', 'TKO002', 'STF001', '2025-11-04', 'Online', NULL, 'Shopee', 'SHP-251104-9982', 'Transfer Bank', 'Selesai', 140000.00),
('PSN004', 'PLG003', 'TKO002', 'STF002', '2025-11-05', 'Online', NULL, 'Shopee', 'SHP-251105-7712', 'Virtual Account', 'Pending', 150000.00),
('PSN005', 'PLG005', 'TKO001', 'STF003', '2025-11-06', 'Offline', 'NOTA-20251106-002', NULL, NULL, 'Cash', 'Selesai', 100000.00),
('PSN006', 'PLG006', 'TKO001', 'STF003', '2025-11-07', 'Offline', 'NOTA-20251107-003', NULL, NULL, 'QRIS', 'Selesai', 130000.00);

INSERT INTO DETAILPESANAN (DetailPesananID, PesananID, ProdukID, Jumlah, HargaSatuan, SubTotal) VALUES
('DTL001', 'PSN001', 'CLN002', 1, 65000.00, 65000.00),
('DTL002', 'PSN001', 'KMJ001', 1, 70000.00, 70000.00),
('DTL003', 'PSN001', 'KMJ002', 1, 75000.00, 75000.00),
('DTL004', 'PSN002', 'CLN021', 1, 85000.00, 85000.00),
('DTL005', 'PSN002', 'SHRT74', 3, 50000.00, 150000.00),
('DTL006', 'PSN003', 'KMJ001', 2, 70000.00, 140000.00),
('DTL007', 'PSN004', 'KMJ002', 2, 75000.00, 150000.00),
('DTL008', 'PSN005', 'SHRT75', 2, 50000.00, 100000.00),
('DTL009', 'PSN006', 'CLN002', 2, 65000.00, 130000.00);

INSERT INTO PENGIRIMAN (PengirimanID, PesananID, Kurir, NoResi, AlamatTujuan, StatusKirim) VALUES
('KRM001', 'PSN001', 'J&T Express', 'JP9988776601', 'Tangerang', 'Dikirim'),
('KRM002', 'PSN003', 'SiCepat', 'SC0011223344', 'Bogor Barat', 'Diterima'),
('KRM003', 'PSN004', 'JNE Reguler', 'JNE8877665544', 'Depok', 'Dikemas');

-- ============================================================================
-- 4. TRIGGER UPDATE STOK OTOMATIS (ANTI STOCK MISMATCH)
-- ============================================================================

CREATE OR REPLACE FUNCTION fn_update_stok()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        UPDATE PRODUK
        SET Stok = Stok - NEW.Jumlah
        WHERE ProdukID = NEW.ProdukID;
        RETURN NEW;
    ELSIF TG_OP = 'DELETE' THEN
        UPDATE PRODUK
        SET Stok = Stok + OLD.Jumlah
        WHERE ProdukID = OLD.ProdukID;
        RETURN OLD;
    ELSIF TG_OP = 'UPDATE' THEN
        UPDATE PRODUK
        SET Stok = Stok + OLD.Jumlah
        WHERE ProdukID = OLD.ProdukID;

        UPDATE PRODUK
        SET Stok = Stok - NEW.Jumlah
        WHERE ProdukID = NEW.ProdukID;
        RETURN NEW;
    END IF;
    RETURN NULL;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_detailpesanan_stok ON DETAILPESANAN;
CREATE TRIGGER trg_detailpesanan_stok
AFTER INSERT OR UPDATE OR DELETE ON DETAILPESANAN
FOR EACH ROW
EXECUTE FUNCTION fn_update_stok();
