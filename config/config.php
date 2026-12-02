<?php
// Konfigurasi aplikasi. Kredensial database dapat diatur di bawah
// atau melalui variabel lingkungan DB_HOST, DB_NAME, DB_USER, dan DB_PASS.

const DEBUG = false;      // true = tampilkan pesan error asli (hanya untuk lingkungan pengembangan)
const IDLE_LIMIT = 28800; // batas waktu sesi tanpa aktivitas: 8 jam (dalam detik)

// Pengaturan koneksi database
return [
  'host' => getenv('DB_HOST') ?: '127.0.0.1',
  'name' => getenv('DB_NAME') ?: 'londry_sbd1',
  'user' => getenv('DB_USER') ?: 'root',
  'pass' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
];