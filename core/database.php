<?php
// Lapisan akses database (PDO).
// Seluruh query menggunakan prepared statement dengan parameter posisional (?),
// sehingga masukan pengguna tidak disisipkan langsung ke pernyataan SQL.

// Membuat koneksi PDO global. Dipanggil satu kali dari index.php.
function db_connect($cfg) {
  global $pdo;
  try {
    $pdo = new PDO("mysql:host={$cfg['host']};dbname={$cfg['name']};charset=utf8mb4", $cfg['user'], $cfg['pass'], [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // error SQL dilempar sebagai exception
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // hasil query berupa array berindeks nama kolom
      PDO::ATTR_EMULATE_PREPARES => false,                // pakai prepared statement asli MySQL
    ]);
  } catch (Exception $ex) {
    error_log('[KlinLaundry] DB: ' . $ex->getMessage());
    fail(503, 'Database belum tersambung. Import londry_sbd1.sql lalu periksa pengaturan koneksi pada config/config.php.');
  }
}

// Menjalankan query dan mengembalikan PDOStatement (INSERT, UPDATE, DELETE).
function db_query($sql, $params = []) {
  global $pdo;
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  return $stmt;
}

// Mengembalikan seluruh baris hasil SELECT.
function db_all($sql, $params = []) {
  return db_query($sql, $params)->fetchAll();
}

// Mengembalikan satu baris hasil SELECT, atau null jika tidak ada.
function db_row($sql, $params = []) {
  $row = db_query($sql, $params)->fetch();
  return $row ?: null;
}

// Mengembalikan satu nilai (kolom pertama baris pertama), atau null jika tidak ada.
// Digunakan untuk fungsi agregat (COUNT, SUM) dan pengecekan keberadaan data.
function db_value($sql, $params = []) {
  $value = db_query($sql, $params)->fetchColumn();
  return $value === false ? null : $value;
}

// Menjalankan sekumpulan query dalam satu transaksi database:
// COMMIT jika seluruhnya berhasil, ROLLBACK jika terjadi kesalahan.
function db_transaction($proses) {
  global $pdo;
  $pdo->beginTransaction();
  try {
    $hasil = $proses();
    $pdo->commit();
    return $hasil;
  } catch (Exception $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $ex;
  }
}
