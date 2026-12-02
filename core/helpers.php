<?php
// Fungsi bantu: format tampilan, navigasi, validasi masukan, pembuatan ID, perlindungan CSRF, dan penanganan error.

// ---------- Tampilan & navigasi ----------

// Escape karakter khusus HTML pada keluaran.
function e($teks) { return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8'); }

function rupiah($angka) { return 'Rp ' . number_format((float)$angka, 0, ',', '.'); }

function tgl($tanggal) { return $tanggal ? date('d/m/Y', strtotime($tanggal)) : '-'; }

function jam($waktu) { return $waktu ? substr($waktu, 0, 5) : ''; }

// Menyusun URL halaman, mis. url('transaksi', ['status' => 'proses']) menghasilkan ?p=transaksi&status=proses.
function url($halaman, $parameter = []) { return '?' . http_build_query(['p' => $halaman] + $parameter); }

function go($tujuan) { header('Location: ' . $tujuan); exit; }

// Menyimpan notifikasi pada session untuk ditampilkan satu kali pada halaman berikutnya.
function flash($pesan, $jenis = 'ok') { $_SESSION['flash'] = [$pesan, $jenis]; }

function role_label($role) { return $role === 'super_admin' ? 'Owner' : 'Admin Cabang'; }

// ---------- Validasi input ----------

// Exception untuk kesalahan validasi yang pesannya ditampilkan kepada pengguna. Ditangani pada actions/dispatcher.php.
class UserError extends Exception {}

// Memvalidasi format ID (mis. CBG-0001). Mengembalikan string kosong jika tidak valid.
function id_ok($nilai) {
  $nilai = is_string($nilai) ? trim($nilai) : '';
  return preg_match('/^[A-Z]{3}-[0-9]{4,8}$/', $nilai) ? $nilai : '';
}

function valid_date($teks) {
  if (!is_string($teks) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $teks, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return null;
  return $teks;
}

// Mengambil nilai teks dari POST (trim) dan memeriksa panjang maksimum.
function post_str($nama, $maks = 255) {
  $nilai = trim((string)($_POST[$nama] ?? ''));
  if (mb_strlen($nilai) > $maks) throw new UserError('Isian "' . $nama . '" terlalu panjang.');
  return $nilai;
}

function phone_ok($teks, $maksPanjang) {
  $teks = preg_replace('/[\s\-]/', '', $teks);
  if (!preg_match('/^\+?[0-9]{8,' . ($maksPanjang - 1) . '}$/', $teks)) throw new UserError('Nomor HP tidak valid (8-' . ($maksPanjang - 1) . ' digit).');
  return $teks;
}

// Mengonversi HH:MM menjadi HH:MM:00 (tipe TIME MySQL). Nilai kosong menghasilkan null.
function time_ok($teks) {
  if ($teks === '') return null;
  if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $teks)) throw new UserError('Format jam harus HH:MM.');
  return $teks . ':00';
}

// ---------- Pembuat ID ----------

// Menghasilkan primary key berikutnya berformat PREFIX-NNNN (mis. CBG-0004).
// Nomor diperoleh dari nilai numerik terbesar pada kolom tersebut ditambah 1.
// Dipanggil di dalam db_transaction(). Nama tabel dan kolom hanya berasal dari kode program, bukan dari masukan pengguna.
function buat_id($tabel, $kolom, $prefix, $lebar) {
  $terbesar = db_value("SELECT MAX(CAST(SUBSTRING($kolom, ?) AS UNSIGNED)) FROM $tabel WHERE $kolom LIKE ?",
    [strlen($prefix) + 2, $prefix . '-%']);
  return sprintf('%s-%0' . $lebar . 'd', $prefix, (int)$terbesar + 1);
}

// ---------- CSRF ----------
// Perlindungan CSRF: setiap form POST membawa token yang diverifikasi terhadap session.

function csrf() {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}

function csrf_field() { return '<input type="hidden" name="_csrf" value="' . e(csrf()) . '">'; }

function csrf_check() {
  $token = $_POST['_csrf'] ?? '';
  if (!is_string($token) || !hash_equals(csrf(), $token)) {
    fail(419, 'Sesi formulir tidak valid atau sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
  }
}

// ---------- Halaman error ----------

// Menampilkan halaman error dengan kode status HTTP, lalu menghentikan eksekusi.
function fail($kode, $pesan, $tambahan = '') {
  http_response_code($kode);
  html_head($kode . ' · Klin Laundry OS');
  echo '<div class="min-h-screen grid place-items-center p-6"><div class="card max-w-md w-full p-8 text-center">'
     . '<div class="display text-6xl font-semibold text-brand-700">' . $kode . '</div>'
     . '<p class="mt-3 text-ink-700">' . e($pesan) . '</p>' . $tambahan
     . '<a href="?p=home" class="btn btn-soft inline-block mt-5">Ke halaman utama</a></div></div></body></html>';
  exit;
}

// Penangan exception yang tidak tertangkap.
function app_exception_handler($ex) {
  error_log('[KlinLaundry] ' . $ex);
  http_response_code(500);
  echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;padding:2rem;max-width:32rem;margin:auto">'
     . '<h1>Terjadi kesalahan pada server</h1>'
     . '<p>Permintaan tidak dapat diproses. Pastikan londry_sbd1.sql sudah diimport.</p><p><a href="?p=home">Kembali</a></p>';
  if (DEBUG) echo '<pre style="white-space:pre-wrap;background:#fee;padding:1rem">' . e($ex->getMessage() . "\n" . $ex->getFile() . ':' . $ex->getLine()) . '</pre>';
  echo '</body>';
  exit;
}
