-- =====================================================================
--  Database  : londry_sbd1  (Klin Laundry OS - laundry multi-cabang)
--  Pemasangan: impor file ini ke database kosong. Nama database harus sesuai
--  dengan nilai 'name' pada config/config.php.
--
--  RELASI ANTAR TABEL (1 = satu, N = banyak)
--
--    users 1 ---- 1 admin_cabang N ---- 1 cabang      (admin ditugaskan ke satu cabang)
--    cabang 1 ---- N pelanggan                        (pelanggan terdaftar di satu cabang)
--    cabang 1 ---- N transaksi
--    pelanggan 1 ---- N transaksi
--    transaksi 1 ---- N detail_transaksi N ---- 1 layanan   (satu nota bisa berisi banyak layanan)
--    transaksi 1 ---- 1 pembayaran
--
--  Semua primary key bertipe teks berprefix: USR-0001, CBG-0001, TRX-000001, dst.
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- users : akun yang bisa login (owner = super_admin, admin cabang = admin)
-- Nilai role 'pelanggan' disiapkan untuk pengembangan lanjutan, belum dipakai aplikasi.
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id_user       VARCHAR(20)  NOT NULL,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,   -- hash kata sandi (password_hash PHP)
  role          ENUM('super_admin','admin','pelanggan') NOT NULL DEFAULT 'pelanggan',
  status_akun   ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- cabang : data cabang laundry
-- ---------------------------------------------------------------------
CREATE TABLE cabang (
  id_cabang   VARCHAR(20)  NOT NULL,
  kode_cabang VARCHAR(20)  NOT NULL,     -- dipakai sebagai awalan nomor nota, mis. KDN-01
  nama_cabang VARCHAR(100) NOT NULL,
  alamat      VARCHAR(255) DEFAULT NULL,
  no_hp       VARCHAR(20)  DEFAULT NULL,
  jam_buka    TIME         DEFAULT NULL,
  jam_tutup   TIME         DEFAULT NULL,
  status      ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cabang),
  UNIQUE KEY uq_cabang_kode (kode_cabang)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- admin_cabang : penugasan admin ke cabang
-- id_user bersifat UNIQUE: satu admin hanya ditugaskan pada satu cabang.
-- ---------------------------------------------------------------------
CREATE TABLE admin_cabang (
  id_admin_cabang VARCHAR(20) NOT NULL,
  id_user         VARCHAR(20) NOT NULL,
  id_cabang       VARCHAR(20) NOT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_admin_cabang),
  UNIQUE KEY uq_admin_cabang_user (id_user),
  KEY idx_admin_cabang_cabang (id_cabang),
  CONSTRAINT fk_admin_cabang_user   FOREIGN KEY (id_user)   REFERENCES users (id_user)     ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_admin_cabang_cabang FOREIGN KEY (id_cabang) REFERENCES cabang (id_cabang) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- layanan : daftar layanan dan harga per kg (berlaku untuk semua cabang)
-- ---------------------------------------------------------------------
CREATE TABLE layanan (
  id_layanan    VARCHAR(20)   NOT NULL,
  nama_layanan  VARCHAR(100)  NOT NULL,
  harga_per_kg  DECIMAL(10,2) NOT NULL,
  estimasi_hari TINYINT       DEFAULT NULL,
  status        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (id_layanan)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- pelanggan : data pelanggan, terdaftar di satu cabang
-- id_cabang boleh NULL untuk data lama yang belum ditetapkan cabangnya.
-- id_user (akun login pelanggan) disiapkan untuk pengembangan lanjutan, belum dipakai aplikasi.
-- ---------------------------------------------------------------------
CREATE TABLE pelanggan (
  id_pelanggan   VARCHAR(20)  NOT NULL,
  nama_pelanggan VARCHAR(100) NOT NULL,
  no_hp          VARCHAR(15)  NOT NULL,
  alamat         VARCHAR(255) DEFAULT NULL,
  id_cabang      VARCHAR(20)  DEFAULT NULL,
  id_user        VARCHAR(20)  DEFAULT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pelanggan),
  UNIQUE KEY uq_pelanggan_user (id_user),
  KEY idx_pelanggan_cabang (id_cabang),
  CONSTRAINT fk_pelanggan_cabang FOREIGN KEY (id_cabang) REFERENCES cabang (id_cabang) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_pelanggan_user   FOREIGN KEY (id_user)   REFERENCES users (id_user)     ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- transaksi : satu baris = satu nota laundry
-- Total tagihan tidak disimpan; dihitung dari SUM(detail_transaksi.subtotal).
-- kode_nota berformat <kode_cabang>-<nomor urut>, mis. KDN-01-000001.
-- sumber_pesanan disiapkan untuk pesanan lewat website, saat ini selalu 'admin'.
-- ---------------------------------------------------------------------
CREATE TABLE transaksi (
  id_transaksi   VARCHAR(20) NOT NULL,
  id_pelanggan   VARCHAR(20) NOT NULL,
  tgl_masuk      DATE        NOT NULL,
  tgl_selesai    DATE        DEFAULT NULL,
  status_laundry ENUM('proses','selesai','diambil') DEFAULT 'proses',
  id_cabang      VARCHAR(20) DEFAULT NULL,
  kode_nota      VARCHAR(40) DEFAULT NULL,
  tgl_estimasi   DATE        DEFAULT NULL,
  catatan        TEXT,
  sumber_pesanan ENUM('admin','website') NOT NULL DEFAULT 'admin',
  PRIMARY KEY (id_transaksi),
  UNIQUE KEY uq_transaksi_kode_nota (kode_nota),
  KEY idx_transaksi_pelanggan (id_pelanggan),
  KEY idx_transaksi_cabang_tanggal (id_cabang, tgl_masuk),
  CONSTRAINT fk_transaksi_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_transaksi_cabang    FOREIGN KEY (id_cabang)    REFERENCES cabang (id_cabang)       ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- detail_transaksi : rincian layanan pada satu nota (relasi N-N transaksi <-> layanan)
-- harga_satuan adalah harga pada saat transaksi dibuat (riwayat tidak berubah ketika harga layanan diperbarui).
-- subtotal = berat x harga_satuan.
-- ---------------------------------------------------------------------
CREATE TABLE detail_transaksi (
  id_detail    VARCHAR(20)   NOT NULL,
  id_transaksi VARCHAR(20)   NOT NULL,
  id_layanan   VARCHAR(20)   NOT NULL,
  berat        DECIMAL(5,2)  NOT NULL,
  harga_satuan DECIMAL(10,2) NOT NULL,
  subtotal     DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id_detail),
  KEY idx_detail_transaksi (id_transaksi),
  KEY idx_detail_layanan (id_layanan),
  CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_detail_layanan   FOREIGN KEY (id_layanan)   REFERENCES layanan (id_layanan)     ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- pembayaran : satu transaksi paling banyak punya satu pembayaran
-- id_transaksi bersifat UNIQUE (relasi 1-1). tgl_bayar terisi setelah status_bayar = 'lunas'.
-- ---------------------------------------------------------------------
CREATE TABLE pembayaran (
  id_pembayaran VARCHAR(20)   NOT NULL,
  id_transaksi  VARCHAR(20)   NOT NULL,
  tgl_bayar     DATE          DEFAULT NULL,
  total_bayar   DECIMAL(12,2) NOT NULL,
  metode_bayar  ENUM('tunai','transfer','qris') NOT NULL,
  status_bayar  ENUM('belum lunas','lunas') DEFAULT 'belum lunas',
  PRIMARY KEY (id_pembayaran),
  UNIQUE KEY uq_pembayaran_transaksi (id_transaksi),
  CONSTRAINT fk_pembayaran_transaksi FOREIGN KEY (id_transaksi) REFERENCES transaksi (id_transaksi) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;


-- =====================================================================
--  DATA CONTOH (urutan insert mengikuti dependensi foreign key)
-- =====================================================================

-- users
INSERT INTO `users` (`id_user`, `nama`, `email`, `password_hash`, `role`, `status_akun`, `created_at`, `updated_at`) VALUES
('USR-0001', 'Ramadian', 'ramadian839@gmail.com', '$2y$10$iiUIYUgymxwDpjWwCcjL/uXE1dI.FNxSK7sOmOLxomCRxi4RgAa6e', 'super_admin', 'aktif', '2026-10-28 03:35:35', '2026-10-28 03:35:35'),
('USR-0002', 'admin1', 'admin1@gmail.com', '$2y$10$sN87S3488QmABAyYVKC20ufgRJsSVsQK8H6WWtF3wwP3rqYAtzIL6', 'admin', 'aktif', '2026-10-28 03:37:28', '2026-10-28 03:37:28'),
('USR-0003', 'admin2', 'admin2@gmail.com', '$2y$10$sN87S3488QmABAyYVKC20ufgRJsSVsQK8H6WWtF3wwP3rqYAtzIL6', 'admin', 'aktif', '2026-10-28 05:37:28', '2026-10-28 05:37:28');

-- cabang
INSERT INTO `cabang` (`id_cabang`, `kode_cabang`, `nama_cabang`, `alamat`, `no_hp`, `jam_buka`, `jam_tutup`, `status`, `created_at`, `updated_at`) VALUES
('CBG-0001', 'RJB-01', 'Rajabasa', 'Kecamatan Rajabasa, Bandar Lampung, Lampung', NULL, '08:00:00', '20:00:00', 'aktif', '2026-10-28 00:45:48', '2026-10-28 00:45:48'),
('CBG-0002', 'KML-01', 'Kemiling', 'Kecamatan Kemiling, Bandar Lampung, Lampung', NULL, '08:00:00', '20:00:00', 'aktif', '2026-10-28 00:45:48', '2026-10-28 00:45:48'),
('CBG-0003', 'KDN-01', 'Kedaton', 'Bandar Lampung', NULL, NULL, NULL, 'aktif', '2026-10-28 00:45:49', '2026-10-28 00:45:49');

-- admin_cabang
INSERT INTO `admin_cabang` (`id_admin_cabang`, `id_user`, `id_cabang`, `created_at`) VALUES
('ADC-0001', 'USR-0002', 'CBG-0003', '2026-10-28 03:37:28');

-- layanan
INSERT INTO `layanan` (`id_layanan`, `nama_layanan`, `harga_per_kg`, `estimasi_hari`, `status`) VALUES
('LYN-0001', 'Cuci Kering', '7000.00', 2, 'aktif'),
('LYN-0002', 'Cuci Setrika', '8000.00', 3, 'aktif'),
('LYN-0003', 'Setrika Saja', '5000.00', 2, 'aktif'),
('LYN-0004', 'Cuci Express', '12000.00', 1, 'aktif'),
('LYN-0005', 'Cuci Selimut', '15000.00', 3, 'aktif'),
('LYN-0006', 'Cuci Bed Cover', '20000.00', 4, 'aktif'),
('LYN-0007', 'Cuci Karpet', '18000.00', 5, 'aktif');

-- pelanggan
INSERT INTO `pelanggan` (`id_pelanggan`, `nama_pelanggan`, `no_hp`, `alamat`, `id_cabang`, `id_user`, `created_at`) VALUES
('PLG-0001', 'Budi Santoso', '081234567801', 'Jl. Kartini No. 12, Bandar Lampung', 'CBG-0003', NULL, '2026-10-28 00:45:49'),
('PLG-0002', 'Siti Aisyah', '081234567802', 'Jl. Raden Intan No. 5, Bandar Lampung', 'CBG-0003', NULL, '2026-10-28 00:45:49'),
('PLG-0003', 'Andi Pratama', '081234567803', 'Jl. Teuku Umar No. 20, Bandar Lampung', 'CBG-0003', NULL, '2026-10-28 00:45:49'),
('PLG-0004', 'Dewi Lestari', '081234567804', 'Jl. Zainal Abidin Pagar Alam No. 8, Bandar Lampung', 'CBG-0003', NULL, '2026-10-28 00:45:49'),
('PLG-0005', 'Rizky Ramadhan', '081234567805', 'Jl. Ratu Dibalau No. 15, Bandar Lampung', 'CBG-0003', NULL, '2026-10-28 00:45:49'),
('PLG-0006', 'Putri Maharani', '081234567806', 'Jl. Imam Bonjol No. 3, Bandar Lampung', 'CBG-0003', NULL, '2026-10-28 00:45:49'),
('PLG-0008', 'zisan', '0877626262', 'kedaton', 'CBG-0003', NULL, '2026-10-28 00:45:49'),
('PLG-0009', 'hanip', '089898989', 'teluk', NULL, NULL, '2026-10-28 00:45:49'),
('PLG-0010', 'Anip', '089999999999', 'Jl sultan agung', 'CBG-0003', NULL, '2026-10-28 03:43:46');

-- transaksi
INSERT INTO `transaksi` (`id_transaksi`, `id_pelanggan`, `tgl_masuk`, `tgl_selesai`, `status_laundry`, `id_cabang`, `kode_nota`, `tgl_estimasi`, `catatan`, `sumber_pesanan`) VALUES
('TRX-000001', 'PLG-0001', '2026-10-01', '2026-10-03', 'selesai', 'CBG-0003', 'KDN-01-000001', NULL, NULL, 'admin'),
('TRX-000002', 'PLG-0002', '2026-10-02', '2026-10-04', 'diambil', 'CBG-0003', 'KDN-01-000002', NULL, NULL, 'admin'),
('TRX-000003', 'PLG-0003', '2026-10-05', '2026-10-06', 'diambil', 'CBG-0003', 'KDN-01-000003', NULL, NULL, 'admin'),
('TRX-000004', 'PLG-0004', '2026-10-08', '2026-10-11', 'diambil', 'CBG-0003', 'KDN-01-000004', NULL, NULL, 'admin'),
('TRX-000005', 'PLG-0001', '2026-10-12', '2026-10-15', 'diambil', 'CBG-0003', 'KDN-01-000005', NULL, NULL, 'admin'),
('TRX-000006', 'PLG-0005', '2026-10-15', '2026-10-19', 'selesai', 'CBG-0003', 'KDN-01-000006', NULL, NULL, 'admin'),
('TRX-000007', 'PLG-0006', '2026-10-18', '2026-10-28', 'selesai', 'CBG-0003', 'KDN-01-000007', NULL, NULL, 'admin'),
('TRX-000008', 'PLG-0008', '2026-10-27', '2026-10-27', 'diambil', 'CBG-0003', 'KDN-01-000008', NULL, NULL, 'admin'),
('TRX-000009', 'PLG-0001', '2026-10-27', NULL, 'proses', 'CBG-0003', 'KDN-01-000009', NULL, NULL, 'admin'),
('TRX-000010', 'PLG-0004', '2026-10-27', '2026-10-27', 'selesai', 'CBG-0003', 'KDN-01-000010', NULL, NULL, 'admin'),
('TRX-000011', 'PLG-0010', '2026-10-28', NULL, 'proses', 'CBG-0003', 'KDN-01-000011', '2026-10-31', NULL, 'admin');

-- detail_transaksi
INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_layanan`, `berat`, `harga_satuan`, `subtotal`) VALUES
('DTL-000001', 'TRX-000001', 'LYN-0002', '3.50', '8000.00', '28000.00'),
('DTL-000002', 'TRX-000002', 'LYN-0001', '4.00', '6000.00', '24000.00'),
('DTL-000003', 'TRX-000003', 'LYN-0004', '2.50', '12000.00', '30000.00'),
('DTL-000004', 'TRX-000004', 'LYN-0005', '3.00', '15000.00', '45000.00'),
('DTL-000005', 'TRX-000005', 'LYN-0002', '5.00', '8000.00', '40000.00'),
('DTL-000006', 'TRX-000005', 'LYN-0003', '2.00', '5000.00', '10000.00'),
('DTL-000007', 'TRX-000006', 'LYN-0006', '2.00', '20000.00', '40000.00'),
('DTL-000008', 'TRX-000007', 'LYN-0001', '3.00', '6000.00', '18000.00'),
('DTL-000009', 'TRX-000007', 'LYN-0004', '1.50', '12000.00', '18000.00'),
('DTL-000010', 'TRX-000008', 'LYN-0003', '1.00', '5000.00', '5000.00'),
('DTL-000011', 'TRX-000008', 'LYN-0003', '1.00', '5000.00', '5000.00'),
('DTL-000012', 'TRX-000009', 'LYN-0001', '1.00', '7000.00', '7000.00'),
('DTL-000013', 'TRX-000009', 'LYN-0004', '1.00', '12000.00', '12000.00'),
('DTL-000014', 'TRX-000010', 'LYN-0002', '2.00', '8000.00', '16000.00'),
('DTL-000015', 'TRX-000010', 'LYN-0002', '3.00', '8000.00', '24000.00'),
('DTL-000016', 'TRX-000011', 'LYN-0002', '3.00', '8000.00', '24000.00');

-- pembayaran
INSERT INTO `pembayaran` (`id_pembayaran`, `id_transaksi`, `tgl_bayar`, `total_bayar`, `metode_bayar`, `status_bayar`) VALUES
('BYR-000001', 'TRX-000001', '2026-10-03', '28000.00', 'tunai', 'lunas'),
('BYR-000002', 'TRX-000002', '2026-10-04', '24000.00', 'transfer', 'lunas'),
('BYR-000003', 'TRX-000003', '2026-10-06', '30000.00', 'qris', 'lunas'),
('BYR-000004', 'TRX-000004', '2026-10-20', '45000.00', 'tunai', 'lunas'),
('BYR-000005', 'TRX-000005', '2026-10-15', '50000.00', 'transfer', 'lunas'),
('BYR-000006', 'TRX-000006', '2026-10-27', '40000.00', 'qris', 'lunas'),
('BYR-000007', 'TRX-000007', '2026-10-21', '36000.00', 'tunai', 'lunas'),
('BYR-000008', 'TRX-000008', '2026-10-27', '10000.00', 'qris', 'lunas'),
('BYR-000009', 'TRX-000009', '2026-10-27', '19000.00', 'qris', 'lunas'),
('BYR-000010', 'TRX-000010', '2026-10-27', '40000.00', 'qris', 'lunas'),
('BYR-000011', 'TRX-000011', '2026-10-28', '24000.00', 'qris', 'lunas');
