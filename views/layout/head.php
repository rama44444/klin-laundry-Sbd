<?php
// Kerangka <head> HTML dan pesan flash.

function html_head($judul) { ?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= e($judul) ?></title>
  <link rel="stylesheet" href="assets/css/tailwind.min.css">
  <link rel="stylesheet" href="assets/css/app.css">
  <!-- PWA: manifest dan ikon aplikasi -->
  <link rel="manifest" href="manifest.json">
  <meta name="theme-color" content="#0d2b2a">
</head>
<body>
<?php }

// Menampilkan pesan flash (sukses/gagal) yang disimpan oleh flash(), lalu menghapusnya.
function show_flash() {
  if (empty($_SESSION['flash'])) return;
  [$pesan, $jenis] = $_SESSION['flash'];
  unset($_SESSION['flash']);
  $warna = $jenis === 'err' ? 'bg-rose-50 border-rose-200 text-rose-800' : 'bg-brand-50 border-brand-200 text-brand-800';
  echo '<div role="status" class="mb-5 rounded border-l-4 border p-3 text-sm font-medium ' . $warna . '">' . e($pesan) . '</div>';
}
