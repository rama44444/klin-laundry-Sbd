<?php
// Aksi pengelolaan cabang (owner).

// Menambah cabang (INSERT) atau memperbarui cabang (UPDATE), bergantung pada ada tidaknya id.
function act_save_cabang() {
  $id = id_ok($_POST['id'] ?? '');
  $nama = post_str('nama_cabang', 100);
  $alamat = post_str('alamat', 255);
  $hp = post_str('no_hp', 20);
  $buka = time_ok(post_str('jam_buka', 5));
  $tutup = time_ok(post_str('jam_tutup', 5));
  $status = $_POST['status'] ?? 'aktif';

  if (mb_strlen($nama) < 2) throw new UserError('Nama cabang minimal 2 karakter.');
  if (!in_array($status, ['aktif', 'nonaktif'], true)) throw new UserError('Status tidak valid.');
  if ($hp !== '') $hp = phone_ok($hp, 20);
  if ($buka && $tutup && $tutup <= $buka) throw new UserError('Jam tutup harus setelah jam buka.');

  if ($id !== '') {
    // Pembaruan: kode_cabang tidak diubah karena digunakan pada nomor nota
    if (!db_value('SELECT 1 FROM cabang WHERE id_cabang = ?', [$id])) throw new UserError('Cabang tidak ditemukan.');
    db_query('UPDATE cabang SET nama_cabang = ?, alamat = ?, no_hp = ?, jam_buka = ?, jam_tutup = ?, status = ? WHERE id_cabang = ?',
      [$nama, $alamat ?: null, $hp ?: null, $buka, $tutup, $status, $id]);
    flash('Cabang diperbarui.');
  } else {
    // Cabang baru: kode_cabang harus unik
    $kode = strtoupper(post_str('kode_cabang', 20));
    if (!preg_match('/^[A-Z0-9][A-Z0-9\-]{1,19}$/', $kode)) throw new UserError('Kode cabang hanya huruf/angka/tanda hubung (2-20 karakter), contoh: RJB-02.');
    if (db_value('SELECT 1 FROM cabang WHERE kode_cabang = ?', [$kode])) throw new UserError('Kode cabang sudah dipakai.');

    db_transaction(function () use ($kode, $nama, $alamat, $hp, $buka, $tutup, $status) {
      db_query('INSERT INTO cabang (id_cabang, kode_cabang, nama_cabang, alamat, no_hp, jam_buka, jam_tutup, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [buat_id('cabang', 'id_cabang', 'CBG', 4), $kode, $nama, $alamat ?: null, $hp ?: null, $buka, $tutup, $status]);
    });
    flash('Cabang ditambahkan.');
  }
}

// Mengubah status aktif/nonaktif cabang. Data tidak dihapus agar riwayat transaksi tetap terjaga.
function act_toggle_cabang() {
  $id = id_ok($_POST['id'] ?? '');
  if (!db_value('SELECT 1 FROM cabang WHERE id_cabang = ?', [$id])) throw new UserError('Data tidak ditemukan.');
  db_query("UPDATE cabang SET status = IF(status = 'aktif', 'nonaktif', 'aktif') WHERE id_cabang = ?", [$id]);
  flash('Status diperbarui.');
}
