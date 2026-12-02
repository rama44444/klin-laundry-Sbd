<?php
// Aksi pengelolaan layanan & harga (owner).

// Menambah (INSERT) atau memperbarui (UPDATE) layanan.
function act_save_layanan() {
  $id = id_ok($_POST['id'] ?? '');
  $nama = post_str('nama_layanan', 100);
  $harga = (float)str_replace(',', '.', (string)($_POST['harga_per_kg'] ?? 0));
  $estimasi = (int)($_POST['estimasi_hari'] ?? 0);
  $status = $_POST['status'] ?? 'aktif';

  if (mb_strlen($nama) < 2) throw new UserError('Nama layanan minimal 2 karakter.');
  if ($harga < 1 || $harga > 99999999) throw new UserError('Harga per kg tidak valid.');
  if ($estimasi < 1 || $estimasi > 60) throw new UserError('Estimasi 1-60 hari.');
  if (!in_array($status, ['aktif', 'nonaktif'], true)) throw new UserError('Status tidak valid.');

  if ($id !== '') {
    if (!db_value('SELECT 1 FROM layanan WHERE id_layanan = ?', [$id])) throw new UserError('Layanan tidak ditemukan.');
    db_query('UPDATE layanan SET nama_layanan = ?, harga_per_kg = ?, estimasi_hari = ?, status = ? WHERE id_layanan = ?',
      [$nama, round($harga, 2), $estimasi, $status, $id]);
    flash('Layanan diperbarui. Transaksi lama tetap memakai harga saat transaksi dibuat.');
  } else {
    db_transaction(function () use ($nama, $harga, $estimasi, $status) {
      db_query('INSERT INTO layanan (id_layanan, nama_layanan, harga_per_kg, estimasi_hari, status) VALUES (?, ?, ?, ?, ?)',
        [buat_id('layanan', 'id_layanan', 'LYN', 4), $nama, round($harga, 2), $estimasi, $status]);
    });
    flash('Layanan ditambahkan.');
  }
}

// Mengubah status aktif/nonaktif layanan (layanan nonaktif tidak dapat dipilih pada transaksi baru).
function act_toggle_layanan() {
  $id = id_ok($_POST['id'] ?? '');
  if (!db_value('SELECT 1 FROM layanan WHERE id_layanan = ?', [$id])) throw new UserError('Data tidak ditemukan.');
  db_query("UPDATE layanan SET status = IF(status = 'aktif', 'nonaktif', 'aktif') WHERE id_layanan = ?", [$id]);
  flash('Status diperbarui.');
}
