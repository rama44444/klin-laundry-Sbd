<?php
// Autentikasi dan otorisasi: login, logout, pembuatan akun owner pertama, dan pembatasan akses berdasarkan role dan cabang.
// Role: super_admin (owner, akses seluruh cabang) dan admin (akses cabang pada tabel admin_cabang).

function do_logout() {
  $_SESSION = [];
  session_destroy();
  session_start();
  session_regenerate_id(true);
}

// Mengambil data pengguna yang sedang login dari database (bukan dari session),
// sehingga perubahan status akun, role, atau cabang langsung berlaku. Null jika belum login.
function user_login() {
  if (empty($_SESSION['uid'])) return null;

  // Sesi berakhir jika melewati batas waktu tanpa aktivitas
  if (time() - (int)($_SESSION['last'] ?? 0) > IDLE_LIMIT) { do_logout(); return null; }
  $_SESSION['last'] = time();

  // users -> admin_cabang -> cabang (LEFT JOIN karena owner tidak memiliki penugasan cabang)
  $user = db_row("SELECT u.id_user, u.nama, u.email, u.role, u.status_akun,
                         ac.id_cabang, c.kode_cabang, c.nama_cabang, c.alamat, c.jam_buka, c.jam_tutup, c.status AS status_cabang
                  FROM users u
                  LEFT JOIN admin_cabang ac ON ac.id_user = u.id_user
                  LEFT JOIN cabang c ON c.id_cabang = ac.id_cabang
                  WHERE u.id_user = ?", [(string)$_SESSION['uid']]);

  if (!$user || $user['status_akun'] !== 'aktif' || !in_array($user['role'], ['super_admin', 'admin'], true)) {
    do_logout();
    return null;
  }
  return $user;
}

// Memastikan pengguna sudah login; admin wajib memiliki cabang aktif.
function wajib_staf($user) {
  if (!$user) go('?p=login');
  if ($user['role'] === 'admin' && (empty($user['id_cabang']) || $user['status_cabang'] !== 'aktif')) {
    fail(403, 'Akun admin Anda belum terhubung ke cabang yang aktif. Hubungi owner untuk penugasan cabang.',
      '<form method="post" class="mt-5">' . csrf_field() . '<input type="hidden" name="action" value="logout"><button class="btn btn-primary">Keluar</button></form>');
  }
  return $user;
}

function is_owner($user) { return $user['role'] === 'super_admin'; }

// Menentukan cabang yang datanya ditampilkan.
// Admin: cabang penugasannya. Owner: cabang pada parameter ?cabang, atau '' untuk seluruh cabang.
function pilih_cabang($user) {
  if (!is_owner($user)) return (string)$user['id_cabang'];
  $id = id_ok($_GET['cabang'] ?? '');
  return ($id !== '' && db_value('SELECT 1 FROM cabang WHERE id_cabang = ?', [$id])) ? $id : '';
}

function proses_login() {
  $email = strtolower(trim((string)($_POST['email'] ?? '')));
  $password = (string)($_POST['password'] ?? '');

  // Pembatasan percobaan: 5 kegagalan berturut-turut mengunci login selama 60 detik
  if (($_SESSION['lock'] ?? 0) > time()) {
    flash('Terlalu banyak percobaan. Coba lagi dalam beberapa saat.', 'err');
    go('?p=login');
  }

  $user = $email !== '' ? db_row('SELECT id_user, password_hash, role, status_akun FROM users WHERE email = ?', [$email]) : null;

  // Verifikasi kata sandi terhadap hash yang tersimpan
  if (!$user || !password_verify($password, $user['password_hash'])) {
    $_SESSION['fails'] = (int)($_SESSION['fails'] ?? 0) + 1;
    if ($_SESSION['fails'] >= 5) { $_SESSION['lock'] = time() + 60; $_SESSION['fails'] = 0; }
    flash('Email atau kata sandi salah.', 'err');
    go('?p=login');
  }

  if ($user['status_akun'] !== 'aktif' || !in_array($user['role'], ['super_admin', 'admin'], true)) {
    flash('Akun ini tidak dapat digunakan untuk masuk. Hubungi owner.', 'err');
    go('?p=login');
  }

  session_regenerate_id(true);
  $_SESSION['uid'] = (string)$user['id_user'];
  $_SESSION['last'] = time();
  $_SESSION['fails'] = 0;
  unset($_SESSION['csrf']);
  go(url('dashboard'));
}

// Membuat akun owner pertama (hanya dapat dilakukan selama belum ada owner).
function proses_setup() {
  if (db_value("SELECT COUNT(*) FROM users WHERE role = 'super_admin'") > 0) fail(403, 'Akun owner sudah dibuat.');

  $nama = trim((string)($_POST['nama'] ?? ''));
  $email = strtolower(trim((string)($_POST['email'] ?? '')));
  $password = (string)($_POST['password'] ?? '');
  $password2 = (string)($_POST['password2'] ?? '');

  try {
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) throw new UserError('Nama harus 2-100 karakter.');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) throw new UserError('Format email tidak valid.');
    if (strlen($password) < 8) throw new UserError('Kata sandi minimal 8 karakter.');
    if ($password !== $password2) throw new UserError('Konfirmasi kata sandi tidak cocok.');
    if (db_value('SELECT 1 FROM users WHERE email = ?', [$email])) throw new UserError('Email sudah dipakai akun lain.');

    db_transaction(function () use ($nama, $email, $password) {
      $id = buat_id('users', 'id_user', 'USR', 4);
      db_query("INSERT INTO users (id_user, nama, email, password_hash, role, status_akun) VALUES (?, ?, ?, ?, 'super_admin', 'aktif')",
        [$id, $nama, $email, password_hash($password, PASSWORD_DEFAULT)]);
    });
  } catch (UserError $x) {
    flash($x->getMessage(), 'err');
    go('?p=setup');
  }

  flash('Akun owner dibuat. Silakan masuk.');
  go('?p=login');
}
