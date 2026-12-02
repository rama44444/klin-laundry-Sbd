<?php
// Query layanan.

// Layanan berstatus aktif (halaman publik dan form transaksi).
function layanan_aktif() {
  return db_all("SELECT * FROM layanan WHERE status = 'aktif' ORDER BY nama_layanan");
}
