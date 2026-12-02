<?php
// Klin Laundry OS - sistem informasi laundry multi-cabang.
// Basis data: londry_sbd1 (skema pada database/londry_sbd1.sql).
//
// Front controller: seluruh halaman diakses melalui index.php?p=<halaman>.
//   Publik       : home, cabang, harga
//   Admin cabang : dashboard, transaksi, nota, pelanggan, pembayaran, laporan
//   Owner        : seluruh halaman admin ditambah kelola_cabang, kelola_admin, kelola_layanan

define('APP_ROOT', __DIR__);
$config = require APP_ROOT . '/config/config.php';

// Memuat semua file fungsi
$files = [
  'core/database.php', 'core/helpers.php', 'core/auth.php',
  'models/transaksi.php', 'models/layanan.php',
  'actions/dispatcher.php', 'actions/pelanggan.php', 'actions/transaksi.php',
  'actions/cabang.php', 'actions/layanan.php', 'actions/admin.php',
  'views/layout/head.php', 'views/layout/public.php', 'views/layout/staff.php', 'views/layout/auth.php',
  'views/components/ui.php', 'views/components/forms.php', 'views/components/tables.php',
];
foreach ($files as $file) require APP_ROOT . '/' . $file;

// Zona waktu, session, dan penangan exception
date_default_timezone_set('Asia/Jakarta');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_name('klin_sess');
session_start();
set_exception_handler('app_exception_handler');

db_connect($config);

// ---------- Permintaan POST (aksi form) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $aksi = (string)($_POST['action'] ?? '');
  if ($aksi === 'login') proses_login();
  elseif ($aksi === 'setup') proses_setup();
  elseif ($aksi === 'logout') { do_logout(); flash('Anda telah keluar.'); go('?p=home'); }
  else handle_action($aksi, wajib_staf(user_login()));
  exit;
}

// ---------- Permintaan GET (menampilkan halaman) ----------
$u = user_login(); // pengguna yang login (null jika belum login)
$p = (string)($_GET['p'] ?? '');
if ($p === '') $p = $u ? 'dashboard' : 'home';

$halaman_publik = ['home', 'cabang', 'harga'];
$halaman_admin = ['dashboard', 'transaksi', 'nota', 'pelanggan', 'pembayaran', 'laporan'];
$halaman_owner = ['kelola_cabang', 'kelola_admin', 'kelola_layanan'];

if ($p === 'login' || $p === 'setup') {
  if ($u) go(url('dashboard'));
  require APP_ROOT . "/views/pages/$p.php";
} elseif (in_array($p, $halaman_publik, true)) {
  require APP_ROOT . "/views/pages/$p.php";
} elseif (in_array($p, $halaman_admin, true) || in_array($p, $halaman_owner, true)) {
  $u = wajib_staf($u);
  if (in_array($p, $halaman_owner, true) && !is_owner($u)) fail(403, 'Halaman ini hanya untuk owner.');
  $sc = pilih_cabang($u); // cabang yang datanya ditampilkan ('' = semua cabang, khusus owner)
  require APP_ROOT . "/views/pages/$p.php";
} else {
  fail(404, 'Halaman tidak ditemukan.');
}
