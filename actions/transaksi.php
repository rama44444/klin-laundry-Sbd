<?php
// Aksi transaksi: membuat nota, mengubah status laundry, dan mencatat pembayaran.

// Membaca baris layanan dari form (layanan[] dan berat[]) dan menghitung subtotal tiap baris.
// Mengembalikan [daftar item, estimasi hari terlama, total tagihan].
function baca_item_transaksi() {
  $daftar_layanan = (array)($_POST['layanan'] ?? []);
  $daftar_berat = (array)($_POST['berat'] ?? []);
  $items = [];
  $hari_terlama = 0;
  $total = 0.0;

  foreach ($daftar_layanan as $i => $id_layanan) {
    $id_layanan = id_ok($id_layanan);
    $berat = (float)str_replace(',', '.', (string)($daftar_berat[$i] ?? 0));
    if ($id_layanan === '' && $berat <= 0) continue; // abaikan baris kosong

    if ($berat < 0.1 || $berat > 999.99) throw new UserError('Berat tiap layanan harus antara 0,1 dan 999,99 kg.');

    // Harga selalu diambil dari database, bukan dari form
    $layanan = db_row("SELECT id_layanan, harga_per_kg, estimasi_hari FROM layanan WHERE id_layanan = ? AND status = 'aktif'", [$id_layanan]);
    if (!$layanan) throw new UserError('Ada layanan yang tidak tersedia.');

    $subtotal = round($berat * (float)$layanan['harga_per_kg'], 2);
    $items[] = [$id_layanan, round($berat, 2), $layanan['harga_per_kg'], $subtotal];
    $total += $subtotal;
    $hari_terlama = max($hari_terlama, (int)$layanan['estimasi_hari']);
  }

  if (!$items || count($items) > 15) throw new UserError('Tambahkan 1-15 baris layanan.');
  return [$items, $hari_terlama, $total];
}

// Membuat transaksi baru. Satu nota menyimpan data ke tiga tabel:
//   transaksi -> detail_transaksi (satu baris per layanan) -> pembayaran
// Seluruh proses berjalan dalam satu transaksi database (atomik).
function act_add_transaction($user) {
  $cabang = (string)$user['id_cabang'];

  // 1) Pelanggan: memilih pelanggan yang ada atau mendaftarkan pelanggan baru bersama transaksi
  $id_pelanggan = '';
  $pelanggan_baru = null;
  if (($_POST['id_pelanggan'] ?? '') === 'baru') {
    $nama = post_str('nama_baru', 100);
    if (mb_strlen($nama) < 2) throw new UserError('Nama pelanggan baru minimal 2 karakter.');
    $pelanggan_baru = [$nama, phone_ok(post_str('hp_baru', 20), 15), post_str('alamat_baru', 255)];
  } else {
    $id_pelanggan = id_ok($_POST['id_pelanggan'] ?? '');
    if ($id_pelanggan === '' || !db_value('SELECT 1 FROM pelanggan WHERE id_pelanggan = ? AND id_cabang = ?', [$id_pelanggan, $cabang])) {
      throw new UserError('Pelanggan tidak ditemukan di cabang Anda.');
    }
  }

  // 2) Validasi metode, status pembayaran, catatan, dan baris layanan
  $metode = $_POST['metode'] ?? '';
  $status_bayar = $_POST['status_bayar'] ?? '';
  if (!in_array($metode, ['tunai', 'transfer', 'qris'], true)) throw new UserError('Metode pembayaran tidak valid.');
  if (!in_array($status_bayar, ['lunas', 'belum lunas'], true)) throw new UserError('Status pembayaran tidak valid.');
  $catatan = post_str('catatan', 1000);
  [$items, $hari_terlama, $total] = baca_item_transaksi();

  // 3) Simpan ke database
  $id_transaksi = db_transaction(function () use ($cabang, $id_pelanggan, $pelanggan_baru, $items, $metode, $status_bayar, $catatan, $hari_terlama, $total) {
    // Jika nomor HP sudah terdaftar pada cabang ini, gunakan pelanggan yang ada (mencegah duplikasi)
    if ($pelanggan_baru) {
      $id_pelanggan = (string)db_value('SELECT id_pelanggan FROM pelanggan WHERE no_hp = ? AND id_cabang = ? LIMIT 1', [$pelanggan_baru[1], $cabang]);
    }

    // Kunci baris cabang agar nomor nota tidak bentrok pada pembuatan bersamaan
    $kode_cabang = db_value("SELECT kode_cabang FROM cabang WHERE id_cabang = ? AND status = 'aktif' FOR UPDATE", [$cabang]);
    if (!$kode_cabang) throw new UserError('Cabang tidak aktif.');

    if ($pelanggan_baru && $id_pelanggan === '') {
      $id_pelanggan = buat_id('pelanggan', 'id_pelanggan', 'PLG', 4);
      db_query('INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat, id_cabang) VALUES (?, ?, ?, ?, ?)',
        [$id_pelanggan, $pelanggan_baru[0], $pelanggan_baru[1], $pelanggan_baru[2] ?: null, $cabang]);
    }

    // Nomor nota: <kode cabang>-<nomor urut per cabang>, mis. KDN-01-000012
    $nomor_terakhir = (int)db_value("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(kode_nota, '-', -1) AS UNSIGNED)), 0) FROM transaksi WHERE id_cabang = ?", [$cabang]);
    $kode_nota = sprintf('%s-%06d', $kode_cabang, $nomor_terakhir + 1);

    $hari_ini = date('Y-m-d');
    $id_transaksi = buat_id('transaksi', 'id_transaksi', 'TRX', 6);

    // a) tabel transaksi
    db_query("INSERT INTO transaksi (id_transaksi, id_pelanggan, tgl_masuk, status_laundry, id_cabang, kode_nota, tgl_estimasi, catatan, sumber_pesanan)
              VALUES (?, ?, ?, 'proses', ?, ?, ?, ?, 'admin')",
      [$id_transaksi, $id_pelanggan, $hari_ini, $cabang, $kode_nota, date('Y-m-d', strtotime("+$hari_terlama days")), $catatan ?: null]);

    // b) tabel detail_transaksi: satu baris per layanan
    foreach ($items as $item) {
      db_query('INSERT INTO detail_transaksi (id_detail, id_transaksi, id_layanan, berat, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?, ?)',
        [buat_id('detail_transaksi', 'id_detail', 'DTL', 6), $id_transaksi, $item[0], $item[1], $item[2], $item[3]]);
    }

    // c) tabel pembayaran (tgl_bayar terisi hanya jika langsung lunas)
    db_query('INSERT INTO pembayaran (id_pembayaran, id_transaksi, tgl_bayar, total_bayar, metode_bayar, status_bayar) VALUES (?, ?, ?, ?, ?, ?)',
      [buat_id('pembayaran', 'id_pembayaran', 'BYR', 6), $id_transaksi, $status_bayar === 'lunas' ? $hari_ini : null, round($total, 2), $metode, $status_bayar]);

    return $id_transaksi;
  });

  flash('Transaksi berhasil dibuat.');
  go(url('nota', ['id' => $id_transaksi]));
}

// Memperbarui status laundry (proses, selesai, diambil) pada tabel transaksi.
function act_set_status($user) {
  $id = id_ok($_POST['id'] ?? '');
  $status = $_POST['status'] ?? '';
  if (!in_array($status, ['proses', 'selesai', 'diambil'], true)) throw new UserError('Status tidak valid.');
  cek_transaksi($user, $id);

  if ($status === 'proses') {
    // Kembali ke proses: tgl_selesai dikosongkan
    db_query('UPDATE transaksi SET status_laundry = ?, tgl_selesai = NULL WHERE id_transaksi = ?', [$status, $id]);
  } else {
    // tgl_selesai diisi tanggal hari ini bila belum terisi
    db_query('UPDATE transaksi SET status_laundry = ?, tgl_selesai = COALESCE(tgl_selesai, ?) WHERE id_transaksi = ?', [$status, date('Y-m-d'), $id]);
  }
  flash('Status laundry diperbarui.');
}

// Mencatat pelunasan transaksi (UPDATE atau INSERT pada tabel pembayaran).
function act_pay($user) {
  $id = id_ok($_POST['id'] ?? '');
  $metode = $_POST['metode'] ?? 'tunai';
  if (!in_array($metode, ['tunai', 'transfer', 'qris'], true)) throw new UserError('Metode pembayaran tidak valid.');

  db_transaction(function () use ($user, $id, $metode) {
    // Kunci baris transaksi (FOR UPDATE) untuk mencegah pelunasan ganda
    if (!db_value('SELECT id_transaksi FROM transaksi WHERE id_transaksi = ? AND id_cabang = ? FOR UPDATE', [$id, (string)$user['id_cabang']])) {
      throw new UserError('Transaksi tidak ditemukan di cabang Anda.');
    }

    // Nominal pembayaran = jumlah seluruh subtotal pada nota
    $total = (float)db_value('SELECT COALESCE(SUM(subtotal), 0) FROM detail_transaksi WHERE id_transaksi = ?', [$id]);
    if ($total <= 0) throw new UserError('Transaksi tanpa rincian layanan tidak dapat dilunasi.');

    $pembayaran = db_row('SELECT id_pembayaran, status_bayar FROM pembayaran WHERE id_transaksi = ?', [$id]);
    if ($pembayaran && $pembayaran['status_bayar'] === 'lunas') throw new UserError('Transaksi ini sudah lunas.');

    if ($pembayaran) {
      db_query("UPDATE pembayaran SET total_bayar = ?, tgl_bayar = ?, metode_bayar = ?, status_bayar = 'lunas' WHERE id_pembayaran = ?",
        [$total, date('Y-m-d'), $metode, $pembayaran['id_pembayaran']]);
    } else {
      db_query("INSERT INTO pembayaran (id_pembayaran, id_transaksi, tgl_bayar, total_bayar, metode_bayar, status_bayar) VALUES (?, ?, ?, ?, ?, 'lunas')",
        [buat_id('pembayaran', 'id_pembayaran', 'BYR', 6), $id, date('Y-m-d'), $total, $metode]);
    }
  });
  flash('Pembayaran dicatat lunas.');
}
