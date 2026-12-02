# Klin Laundry OS

Sistem informasi laundry multi-cabang berbasis web. Proyek ini dikembangkan sebagai tugas akhir mata kuliah **Sistem Basis Data**.

## Identitas Proyek

| Keterangan | Detail |
|---|---|
| Anggota 1 | Audi Putri Cressya — 2517052029 |
| Anggota 2 | Ramadian Pasesa — 2517052034 |
| Mata kuliah | Sistem Basis Data |
| Dosen pengampu | Dr. Aristoteles, S.Si., M.Si. |
| Dosen pengampu | Sandi Badiwibowo Atim, M.Kom. |
| Tahun | 2026 |

## 1. Deskripsi Sistem

Klin Laundry OS mengelola operasional usaha laundry kiloan yang memiliki lebih dari satu cabang. Sistem mencakup pencatatan pelanggan, transaksi (nota), pembayaran dan piutang, serta pelaporan.

Data seluruh cabang disimpan dalam satu basis data terpusat. Hak akses pengguna dibatasi berdasarkan peran dan penugasan cabang.

### Peran Pengguna

| Peran | Hak akses |
|---|---|
| Publik (tanpa login) | Melihat daftar cabang aktif, jam operasional, kontak, dan daftar harga. |
| Admin cabang | Mengelola pelanggan, membuat transaksi, memperbarui status laundry, dan mencatat pembayaran pada cabang penugasannya. |
| Owner | Memantau seluruh cabang melalui dashboard, transaksi, pelanggan, pembayaran, dan laporan; serta mengelola cabang, akun admin, layanan, dan harga. |

### Fitur Utama

- Manajemen cabang, akun admin, dan penugasan admin ke cabang.
- Manajemen layanan dan harga per kilogram.
- Transaksi dengan beberapa layanan per nota, nomor nota otomatis per cabang, dan cetak nota.
- Pembayaran tunai, transfer, dan QRIS; pelunasan serta pemantauan piutang.
- Dashboard dan laporan berdasarkan cabang, layanan, metode pembayaran, dan tanggal dengan filter periode.

## 2. Teknologi

| Komponen | Teknologi |
|---|---|
| Bahasa pemrograman | PHP 8 (akses basis data menggunakan PDO) |
| Basis data | MySQL 8 / MariaDB (InnoDB) |
| Antarmuka | HTML, Tailwind CSS (dibundel secara lokal), JavaScript |
| Aplikasi web | Manifest PWA (`manifest.json`) |

## 3. Perancangan Basis Data

Basis data `londry_sbd1` terdiri dari **8 tabel**. Skema lengkap beserta data contoh tersedia pada berkas `database/londry_sbd1.sql`.

### 3.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o| admin_cabang : "ditugaskan"
    cabang ||--o{ admin_cabang : "memiliki admin"
    cabang ||--o{ pelanggan : "mendaftarkan"
    cabang ||--o{ transaksi : "mencatat"
    pelanggan ||--o{ transaksi : "melakukan"
    transaksi ||--o{ detail_transaksi : "terdiri dari"
    layanan ||--o{ detail_transaksi : "digunakan pada"
    transaksi ||--o| pembayaran : "dibayar melalui"

    users {
        varchar id_user PK
        varchar email UK
        varchar password_hash
        enum role
        enum status_akun
    }

    cabang {
        varchar id_cabang PK
        varchar kode_cabang UK
        varchar nama_cabang
        time jam_buka
        time jam_tutup
        enum status
    }

    admin_cabang {
        varchar id_admin_cabang PK
        varchar id_user FK,UK
        varchar id_cabang FK
    }

    layanan {
        varchar id_layanan PK
        varchar nama_layanan
        decimal harga_per_kg
        tinyint estimasi_hari
        enum status
    }

    pelanggan {
        varchar id_pelanggan PK
        varchar nama_pelanggan
        varchar no_hp
        varchar id_cabang FK
        varchar id_user FK
    }

    transaksi {
        varchar id_transaksi PK
        varchar id_pelanggan FK
        varchar id_cabang FK
        varchar kode_nota UK
        date tgl_masuk
        date tgl_estimasi
        date tgl_selesai
        enum status_laundry
    }

    detail_transaksi {
        varchar id_detail PK
        varchar id_transaksi FK
        varchar id_layanan FK
        decimal berat
        decimal harga_satuan
        decimal subtotal
    }

    pembayaran {
        varchar id_pembayaran PK
        varchar id_transaksi FK,UK
        decimal total_bayar
        enum metode_bayar
        enum status_bayar
        date tgl_bayar
    }
```

### 3.2 Deskripsi Tabel dan Relasi

| Tabel | Fungsi | Relasi (foreign key) |
|---|---|---|
| `users` | Akun login (`super_admin` = owner, `admin` = admin cabang). | — |
| `cabang` | Menyimpan data cabang. | — |
| `admin_cabang` | Menyimpan penugasan admin ke cabang. | `id_user` → `users`, `id_cabang` → `cabang` |
| `layanan` | Menyimpan daftar layanan dan harga per kg. | — |
| `pelanggan` | Menyimpan data pelanggan per cabang. | `id_cabang` → `cabang`, `id_user` → `users` |
| `transaksi` | Satu baris merepresentasikan satu nota. | `id_pelanggan` → `pelanggan`, `id_cabang` → `cabang` |
| `detail_transaksi` | Menyimpan rincian layanan dalam nota. | `id_transaksi` → `transaksi`, `id_layanan` → `layanan` |
| `pembayaran` | Menyimpan pembayaran nota. | `id_transaksi` → `transaksi` |

**Kardinalitas penting:**

- **Admin–cabang:** `admin_cabang.id_user` bersifat `UNIQUE`, sehingga satu admin hanya ditugaskan pada satu cabang. Satu cabang dapat memiliki banyak admin.
- **Transaksi–layanan:** relasi *many-to-many* yang diuraikan melalui tabel asosiatif `detail_transaksi`.
- **Transaksi–pembayaran:** relasi *one-to-one* (`pembayaran.id_transaksi` bersifat `UNIQUE`).

### 3.3 Keputusan Desain

- **Primary key teks berprefix** (`CBG-0001`, `TRX-000001`, dan sebagainya) dibangkitkan oleh fungsi `buat_id()` di dalam transaksi basis data.
- **Total tagihan tidak disimpan** pada tabel `transaksi`. Nilainya dihitung dari `SUM(detail_transaksi.subtotal)` agar tidak terjadi inkonsistensi data.
- **`detail_transaksi.harga_satuan`** menyimpan harga saat transaksi dibuat, sehingga riwayat nota tidak berubah ketika harga pada tabel `layanan` diperbarui. `subtotal` dihitung dari `berat × harga_satuan`.
- **Penghapusan data dihindari.** Cabang, layanan, dan akun dinonaktifkan melalui kolom status agar riwayat transaksi tetap utuh. Aturan foreign key: `ON DELETE RESTRICT ON UPDATE CASCADE`, kecuali `pelanggan.id_user` yang menggunakan `ON DELETE SET NULL`.
- **Nomor nota** berformat `<kode_cabang>-<nomor urut per cabang>`, contoh `KDN-01-000012`.
- Kolom `users.role = 'pelanggan'`, `pelanggan.id_user`, dan `transaksi.sumber_pesanan` disiapkan untuk pengembangan pemesanan oleh pelanggan melalui website dan belum digunakan oleh aplikasi.

### 3.4 Integritas dan Pengendalian Akses Data

- **Transaksi basis data (ACID).** Pembuatan nota menyimpan data ke tiga tabel (`transaksi`, `detail_transaksi`, dan `pembayaran`) dalam satu transaksi. Seluruh data disimpan melalui `COMMIT` atau dibatalkan melalui `ROLLBACK`.
- **Penguncian baris.** `SELECT ... FOR UPDATE` pada baris cabang (pembuatan nomor nota dan ID) serta baris transaksi (pelunasan) digunakan untuk mencegah data ganda pada akses bersamaan.
- **Prepared statement.** Seluruh query menggunakan prepared statement untuk mencegah SQL injection.
- **Isolasi data antarcabang.** Setiap query admin dibatasi berdasarkan `id_cabang` penugasannya, sedangkan owner dapat melihat seluruh cabang.

## 4. Implementasi Query Utama

### 4.1 Menghitung Total Transaksi dan Status Pembayaran

Total per transaksi dan status pembayaran diperoleh dengan menggabungkan tabel `transaksi`, hasil agregasi `detail_transaksi`, dan tabel `pembayaran`.

```sql
SELECT t.id_transaksi,
       COALESCE(d.total, 0)                    AS total,
       COALESCE(b.status_bayar, 'belum lunas') AS status_bayar
FROM transaksi t
LEFT JOIN (
    SELECT id_transaksi, SUM(subtotal) AS total
    FROM detail_transaksi
    GROUP BY id_transaksi
) d ON d.id_transaksi = t.id_transaksi
LEFT JOIN pembayaran b ON b.id_transaksi = t.id_transaksi;
```

### 4.2 Rekap Pembayaran per Cabang

Query berikut menampilkan rekap per cabang, termasuk cabang yang belum memiliki transaksi.

```sql
SELECT c.nama_cabang,
       COUNT(t.id_transaksi) AS jml,
       COALESCE(
           SUM(
               CASE
                   WHEN b.status_bayar = 'lunas' THEN b.total_bayar
                   ELSE 0
               END
           ),
           0
       ) AS lunas
FROM cabang c
LEFT JOIN transaksi t ON t.id_cabang = c.id_cabang
LEFT JOIN pembayaran b ON b.id_transaksi = t.id_transaksi
GROUP BY c.id_cabang, c.nama_cabang
ORDER BY lunas DESC;
```

### 4.3 Lokasi Implementasi Query dan Proses

| Proses | Lokasi kode |
|---|---|
| Pembuatan nota (INSERT ke 3 tabel dalam satu transaksi) | `actions/transaksi.php` → `act_add_transaction()` |
| Pelunasan pembayaran | `actions/transaksi.php` → `act_pay()` |
| Pembangkitan primary key | `core/helpers.php` → `buat_id()` |
| Query ringkasan, daftar transaksi, rekap cabang, dan metode pembayaran | `models/transaksi.php` |
| Penugasan admin (`users` + `admin_cabang`) | `actions/admin.php` |
| Laporan per layanan dan per tanggal | `views/pages/laporan.php` |

## 5. Struktur Proyek

```text
index.php             Front controller (routing halaman dan aksi form)
config/
  config.php          Konfigurasi koneksi database
core/
  database.php        Koneksi PDO
  helpers.php         Utilitas dan validasi
  auth.php            Login dan hak akses
models/               Query bersama, seperti transaksi.php dan layanan.php
actions/              Proses data (INSERT/UPDATE) per entitas dan dispatcher
views/
  layout/             Layout halaman
  components/         Komponen antarmuka
  pages/              File halaman
assets/               CSS, JavaScript, dan ikon PWA
database/
  londry_sbd1.sql     Skema dan data contoh
manifest.json         Konfigurasi PWA
```

## 6. Instalasi dan Konfigurasi

### 6.1 Menjalankan di Lingkungan Lokal (XAMPP / Laragon)

1. Salin folder proyek ke direktori web server, misalnya `htdocs/laundry`.
2. Buat database kosong bernama `londry_sbd1`.
3. Impor berkas `database/londry_sbd1.sql` melalui phpMyAdmin.
4. Sesuaikan kredensial database pada `config/config.php` jika diperlukan.
5. Jalankan web server dan akses aplikasi melalui:

   `http://localhost/laundry/`

### 6.2 Menjalankan di Hosting

1. Buat database melalui panel hosting, lalu impor `londry_sbd1.sql`.
2. Isi `config/config.php` dengan host, nama database, pengguna, dan kata sandi dari panel hosting.
3. Unggah isi folder proyek ke direktori publik (tanpa `node_modules`).
4. Aktifkan HTTPS agar aplikasi dapat dipasang sebagai PWA.

### 6.3 Membuat Akun Owner

Akun owner pertama dibuat melalui halaman **Login Staf → Buat akun owner pertama**. Fitur ini tersedia selama belum ada akun owner.

### 6.4 Build CSS

Berkas Tailwind hanya perlu dibangun ulang ketika tampilan diubah:

```bash
npm install
npm run build:css
```

## 7. Batasan dan Pengembangan Lanjutan

- Aplikasi belum memiliki *service worker*, sehingga mode offline belum didukung.
- Pembangkitan ID menggunakan `MAX(...) + 1`. Pada pembuatan transaksi bersamaan antarcabang, tabrakan ID sangat kecil kemungkinannya dan ditangani dengan pesan kesalahan. Pendekatan `AUTO_INCREMENT` dapat dipertimbangkan.
- Pemesanan oleh pelanggan melalui website (kolom yang sudah disiapkan pada skema) belum diimplementasikan.
