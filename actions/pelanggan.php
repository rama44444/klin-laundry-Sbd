<?php
// Aksi data pelanggan.

// Menambah pelanggan pada cabang admin (INSERT ke tabel pelanggan).
function act_add_customer($user) {
  $cabang = (string)$user['id_cabang'];
  $nama = post_str('nama', 100);
  $alamat = post_str('alamat', 255);
  if (mb_strlen($nama) < 2) throw new UserError('Nama pelanggan minimal 2 karakter.');
  $hp = phone_ok(post_str('no_hp', 20), 15);

  // Nomor HP harus unik per cabang
  if (db_value('SELECT 1 FROM pelanggan WHERE no_hp = ? AND id_cabang = ?', [$hp, $cabang])) {
    throw new UserError('Nomor HP ini sudah terdaftar di cabang Anda.');
  }

  db_transaction(function () use ($nama, $hp, $alamat, $cabang) {
    // Baris cabang dikunci (FOR UPDATE) agar pembuatan ID tidak bentrok pada akses bersamaan
    db_value('SELECT id_cabang FROM cabang WHERE id_cabang = ? FOR UPDATE', [$cabang]);
    db_query('INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, alamat, id_cabang) VALUES (?, ?, ?, ?, ?)',
      [buat_id('pelanggan', 'id_pelanggan', 'PLG', 4), $nama, $hp, $alamat ?: null, $cabang]);
  });
  flash('Pelanggan berhasil ditambahkan.');
}

// Menetapkan cabang bagi pelanggan yang id_cabang-nya masih NULL (UPDATE).
function act_assign_customer() {
  $id = id_ok($_POST['id_pelanggan'] ?? '');
  $cabang = id_ok($_POST['id_cabang'] ?? '');
  if (!db_value('SELECT 1 FROM cabang WHERE id_cabang = ?', [$cabang])) throw new UserError('Pilih cabang yang valid.');

  // Kondisi id_cabang IS NULL memastikan pelanggan yang sudah memiliki cabang tidak diubah
  $jumlah_berubah = db_query('UPDATE pelanggan SET id_cabang = ? WHERE id_pelanggan = ? AND id_cabang IS NULL', [$cabang, $id])->rowCount();
  if (!$jumlah_berubah) throw new UserError('Pelanggan tidak ditemukan atau sudah memiliki cabang.');
  flash('Pelanggan ditetapkan ke cabang.');
}
