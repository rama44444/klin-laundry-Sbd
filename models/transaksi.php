<?php
// Query transaksi yang digunakan bersama oleh dashboard, daftar transaksi, dan laporan.
//
// Total tagihan tidak disimpan pada tabel transaksi, melainkan dihitung dari detail_transaksi.
// JOIN_TOTAL menggabungkan transaksi (alias t) dengan hasil subquery SUM(subtotal) per transaksi (alias d)
// dan pembayaran (alias b). LEFT JOIN digunakan agar transaksi tanpa detail/pembayaran tetap tercakup.
const JOIN_TOTAL = ' LEFT JOIN (SELECT id_transaksi, SUM(subtotal) total FROM detail_transaksi GROUP BY id_transaksi) d ON d.id_transaksi = t.id_transaksi
                     LEFT JOIN pembayaran b ON b.id_transaksi = t.id_transaksi';

// Ekspresi agregat yang digunakan bersama JOIN_TOTAL:
// lunas   = jumlah pembayaran berstatus lunas
// piutang = total tagihan yang belum lunas (transaksi tanpa data pembayaran dihitung belum lunas)
const SQL_LUNAS = "COALESCE(SUM(CASE WHEN b.status_bayar = 'lunas' THEN b.total_bayar ELSE 0 END), 0)";
const SQL_PIUTANG = "COALESCE(SUM(CASE WHEN COALESCE(b.status_bayar, 'belum lunas') <> 'lunas' THEN d.total ELSE 0 END), 0)";

// Opsi pengurutan daftar transaksi (khusus owner): kunci => [label, klausa ORDER BY]
const URUTAN_TRANSAKSI = [
  'date_desc'     => ['Tanggal: terbaru',    't.tgl_masuk DESC, t.id_transaksi DESC'],
  'date_asc'      => ['Tanggal: terlama',    't.tgl_masuk ASC, t.id_transaksi ASC'],
  'customer_asc'  => ['Pelanggan: A–Z',      'p.nama_pelanggan ASC, t.tgl_masuk DESC'],
  'customer_desc' => ['Pelanggan: Z–A',      'p.nama_pelanggan DESC, t.tgl_masuk DESC'],
  'branch_asc'    => ['Cabang: A–Z',         'c.nama_cabang ASC, t.tgl_masuk DESC'],
  'branch_desc'   => ['Cabang: Z–A',         'c.nama_cabang DESC, t.tgl_masuk DESC'],
  'total_desc'    => ['Total: terbesar',     'COALESCE(d.total, 0) DESC, t.tgl_masuk DESC'],
  'total_asc'     => ['Total: terkecil',     'COALESCE(d.total, 0) ASC, t.tgl_masuk DESC'],
];

// Menyusun kondisi WHERE tambahan berdasarkan cabang dan rentang tanggal masuk.
// Mengembalikan [potongan SQL, parameter]; disambungkan setelah "WHERE 1=1".
// $cabang kosong = seluruh cabang; $dari/$sampai kosong = tanpa batas.
function filter_transaksi($cabang, $dari, $sampai) {
  $sql = ''; $nilai = [];
  if ($cabang !== '') { $sql .= ' AND t.id_cabang = ?';   $nilai[] = $cabang; }
  if ($dari)          { $sql .= ' AND t.tgl_masuk >= ?';  $nilai[] = $dari; }
  if ($sampai)        { $sql .= ' AND t.tgl_masuk <= ?';  $nilai[] = $sampai; }
  return [$sql, $nilai];
}

// Membaca periode dari parameter ?dari dan ?sampai. Mengembalikan [dari, sampai].
function ambil_periode() {
  $dari = valid_date($_GET['dari'] ?? null);
  $sampai = valid_date($_GET['sampai'] ?? null);
  if ($dari && $sampai && $dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
  return [$dari, $sampai];
}

// Ringkasan untuk dashboard dan laporan: jumlah transaksi per status, omzet, pendapatan lunas, piutang, dan jumlah pelanggan.
function hitung_ringkasan($cabang, $dari = null, $sampai = null) {
  [$syarat, $nilai] = filter_transaksi($cabang, $dari, $sampai);
  $hasil = db_row("SELECT COUNT(*) total_tx,
                          COALESCE(SUM(t.status_laundry = 'proses'), 0) proses,
                          COALESCE(SUM(t.status_laundry = 'selesai'), 0) selesai,
                          COALESCE(SUM(t.status_laundry = 'diambil'), 0) diambil,
                          COALESCE(SUM(t.tgl_masuk = ?), 0) hari_ini,
                          " . SQL_LUNAS . " lunas,
                          " . SQL_PIUTANG . " piutang,
                          COALESCE(SUM(d.total), 0) omzet
                   FROM transaksi t" . JOIN_TOTAL . "
                   WHERE 1=1" . $syarat, array_merge([date('Y-m-d')], $nilai));

  $hasil['pelanggan'] = (int)($cabang !== ''
    ? db_value('SELECT COUNT(*) FROM pelanggan WHERE id_cabang = ?', [$cabang])
    : db_value('SELECT COUNT(*) FROM pelanggan'));
  return $hasil;
}

// Daftar transaksi beserta jumlah total baris (untuk pagination). Mengembalikan [daftar, jumlah].
// $filter: status (proses/selesai/diambil), bayar (lunas/belum lunas), q (nomor nota atau nama pelanggan).
function ambil_transaksi($cabang, $dari, $sampai, $filter = [], $batas = 25, $mulai = 0, $urutan = 'date_desc') {
  [$syarat, $nilai] = filter_transaksi($cabang, $dari, $sampai);

  if (!empty($filter['status']) && in_array($filter['status'], ['proses', 'selesai', 'diambil'], true)) {
    $syarat .= ' AND t.status_laundry = ?';
    $nilai[] = $filter['status'];
  }
  if (!empty($filter['bayar']) && in_array($filter['bayar'], ['lunas', 'belum lunas'], true)) {
    $syarat .= " AND COALESCE(b.status_bayar, 'belum lunas') = ?";
    $nilai[] = $filter['bayar'];
  }
  if (!empty($filter['q'])) {
    $syarat .= ' AND (t.kode_nota LIKE ? OR p.nama_pelanggan LIKE ?)';
    $nilai[] = '%' . $filter['q'] . '%';
    $nilai[] = '%' . $filter['q'] . '%';
  }

  $dari_tabel = ' FROM transaksi t
                  JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
                  LEFT JOIN cabang c ON c.id_cabang = t.id_cabang' . JOIN_TOTAL . ' WHERE 1=1' . $syarat;

  // Klausa ORDER BY hanya diambil dari URUTAN_TRANSAKSI, bukan dari masukan pengguna.
  $order_by = (URUTAN_TRANSAKSI[$urutan] ?? URUTAN_TRANSAKSI['date_desc'])[1];

  $jumlah = (int)db_value('SELECT COUNT(*)' . $dari_tabel, $nilai);
  $daftar = db_all("SELECT t.id_transaksi, t.kode_nota, t.tgl_masuk, t.tgl_estimasi, t.tgl_selesai, t.status_laundry, t.id_cabang,
                           c.nama_cabang, c.kode_cabang, p.nama_pelanggan, p.no_hp,
                           COALESCE(d.total, 0) total,
                           COALESCE(b.status_bayar, 'belum lunas') status_bayar, b.metode_bayar, b.tgl_bayar"
                   . $dari_tabel . ' ORDER BY ' . $order_by . ' LIMIT ' . max(1, (int)$batas) . ' OFFSET ' . max(0, (int)$mulai), $nilai);
  return [$daftar, $jumlah];
}

// Memastikan transaksi berada pada cabang admin yang sedang login.
function cek_transaksi($user, $id) {
  if (!db_value('SELECT 1 FROM transaksi WHERE id_transaksi = ? AND id_cabang = ?', [$id, (string)$user['id_cabang']])) {
    throw new UserError('Transaksi tidak ditemukan di cabang Anda.');
  }
}

// Rekap per cabang untuk dashboard dan laporan owner. LEFT JOIN dari cabang sehingga cabang tanpa transaksi tetap tampil.
function ringkasan_per_cabang($dari, $sampai) {
  [$syarat, $nilai] = filter_transaksi('', $dari, $sampai); // kondisi tanggal saja
  return db_all("SELECT c.id_cabang, c.kode_cabang, c.nama_cabang, c.status,
                        COUNT(t.id_transaksi) jml,
                        COALESCE(SUM(d.total), 0) omzet,
                        " . SQL_LUNAS . " lunas,
                        " . SQL_PIUTANG . " piutang
                 FROM cabang c
                 LEFT JOIN transaksi t ON t.id_cabang = c.id_cabang" . $syarat . JOIN_TOTAL . "
                 GROUP BY c.id_cabang, c.kode_cabang, c.nama_cabang, c.status
                 ORDER BY lunas DESC, c.nama_cabang", $nilai);
}

// Pendapatan dari pembayaran lunas per metode (tunai/transfer/qris).
function pendapatan_per_metode($cabang, $dari, $sampai) {
  [$syarat, $nilai] = filter_transaksi($cabang, $dari, $sampai);
  return db_all("SELECT b.metode_bayar, COUNT(*) n, SUM(b.total_bayar) nominal
                 FROM pembayaran b
                 JOIN transaksi t ON t.id_transaksi = b.id_transaksi
                 WHERE b.status_bayar = 'lunas'" . $syarat . "
                 GROUP BY b.metode_bayar
                 ORDER BY nominal DESC", $nilai);
}
