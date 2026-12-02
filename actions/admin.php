<?php
// Aksi pengelolaan akun admin cabang (owner).
// Satu admin direpresentasikan oleh satu baris pada users (role 'admin') dan satu baris pada admin_cabang (penugasan cabang).

// Menambah atau memperbarui admin beserta penugasan cabangnya.
function act_save_admin() {
  $id = id_ok($_POST['id'] ?? '');
  $nama = post_str('nama', 100);
  $email = strtolower(post_str('email', 150));
  $password = (string)($_POST['password'] ?? '');
  $cabang = id_ok($_POST['id_cabang'] ?? '');
  $status = $_POST['status_akun'] ?? 'aktif';

  if (mb_strlen($nama) < 2) throw new UserError('Nama minimal 2 karakter.');
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new UserError('Format email tidak valid.');
  if (!in_array($status, ['aktif', 'nonaktif'], true)) throw new UserError('Status tidak valid.');
  if (!db_value('SELECT 1 FROM cabang WHERE id_cabang = ?', [$cabang])) throw new UserError('Pilih cabang yang valid.');
  if ($id === '' && strlen($password) < 8) throw new UserError('Kata sandi minimal 8 karakter.');
  if ($id !== '' && $password !== '' && strlen($password) < 8) throw new UserError('Kata sandi baru minimal 8 karakter.');
  if (db_value('SELECT 1 FROM users WHERE email = ? AND id_user <> ?', [$email, $id])) throw new UserError('Email sudah dipakai akun lain.');

  db_transaction(function () use ($id, $nama, $email, $password, $cabang, $status) {
    // 1) tabel users
    if ($id !== '') {
      if (!db_value("SELECT 1 FROM users WHERE id_user = ? AND role = 'admin'", [$id])) throw new UserError('Akun admin tidak ditemukan.');
      db_query('UPDATE users SET nama = ?, email = ?, status_akun = ? WHERE id_user = ?', [$nama, $email, $status, $id]);
      if ($password !== '') { // kata sandi diperbarui hanya jika diisi
        db_query('UPDATE users SET password_hash = ? WHERE id_user = ?', [password_hash($password, PASSWORD_DEFAULT), $id]);
      }
    } else {
      $id = buat_id('users', 'id_user', 'USR', 4);
      db_query("INSERT INTO users (id_user, nama, email, password_hash, role, status_akun) VALUES (?, ?, ?, ?, 'admin', ?)",
        [$id, $nama, $email, password_hash($password, PASSWORD_DEFAULT), $status]);
    }

    // 2) tabel admin_cabang: memperbarui penugasan yang ada atau membuat penugasan baru
    if (db_value('SELECT 1 FROM admin_cabang WHERE id_user = ?', [$id])) {
      db_query('UPDATE admin_cabang SET id_cabang = ? WHERE id_user = ?', [$cabang, $id]);
    } else {
      db_query('INSERT INTO admin_cabang (id_admin_cabang, id_user, id_cabang) VALUES (?, ?, ?)',
        [buat_id('admin_cabang', 'id_admin_cabang', 'ADC', 4), $id, $cabang]);
    }
  });
  flash('Akun admin disimpan.');
}

// Mengubah status aktif/nonaktif akun admin (akun nonaktif tidak dapat login).
function act_toggle_admin() {
  $id = id_ok($_POST['id'] ?? '');
  if (!db_value("SELECT 1 FROM users WHERE id_user = ? AND role = 'admin'", [$id])) throw new UserError('Akun admin tidak ditemukan.');
  db_query("UPDATE users SET status_akun = IF(status_akun = 'aktif', 'nonaktif', 'aktif') WHERE id_user = ?", [$id]);
  flash('Status akun diperbarui.');
}
