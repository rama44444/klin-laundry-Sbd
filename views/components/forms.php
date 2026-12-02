<?php
// Komponen formulir yang dipakai di banyak halaman.

function logout_form() {
  return '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="action" value="logout"><button class="btn btn-soft text-sm py-2">Keluar</button></form>';
}

// Form filter periode (dari - sampai) dengan tombol "Bulan ini" dan "Semua periode".
function period_form($halaman, $sc, $dari, $sampai) {
  // Pilihan cabang owner dipertahankan pada tautan
  $cabang = ($sc !== '' && isset($_GET['cabang'])) ? ['cabang' => $sc] : [];
  $link_bulan_ini = url($halaman, $cabang + ['dari' => date('Y-m-01'), 'sampai' => date('Y-m-d')]);
  $link_semua = url($halaman, $cabang);
  ?>
<form method="get" class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-end hide-print">
  <input type="hidden" name="p" value="<?= e($halaman) ?>">
  <?php if ($cabang): ?><input type="hidden" name="cabang" value="<?= e($sc) ?>"><?php endif; ?>
  <label class="min-w-0 text-xs font-semibold text-ink-500">Dari<input class="field mt-1 text-sm" type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label class="min-w-0 text-xs font-semibold text-ink-500">Sampai<input class="field mt-1 text-sm" type="date" name="sampai" value="<?= e($sampai) ?>"></label>
  <div class="col-span-2 flex flex-wrap gap-2 sm:contents">
    <button class="btn btn-primary flex-1 text-sm sm:flex-none">Terapkan</button>
    <a class="btn btn-soft flex-1 text-sm sm:flex-none" href="<?= e($link_bulan_ini) ?>">Bulan ini</a>
    <a class="btn btn-soft flex-1 text-sm sm:flex-none" href="<?= e($link_semua) ?>">Semua periode</a>
  </div>
</form>
<?php }

// Tombol aktifkan / nonaktifkan (dengan konfirmasi). $aksi = nama aksi POST, mis. 'toggle_cabang'
function status_toggle_form($aksi, $id, $status) {
  $status_baru = $status === 'aktif' ? 'nonaktif' : 'aktif'; ?>
<form method="post" onsubmit="return confirm('Ubah status menjadi <?= $status_baru ?>?')">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="<?= e($aksi) ?>">
  <input type="hidden" name="id" value="<?= e($id) ?>">
  <button class="btn <?= $status === 'aktif' ? 'btn-warn' : 'btn-ok' ?> text-xs"><?= $status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
</form>
<?php }

// Pilihan Aktif / Nonaktif untuk form
function status_select($nama, $nilai_sekarang) {
  return '<select class="field mt-1" name="' . e($nama) . '">'
       . '<option value="aktif"' . ($nilai_sekarang === 'aktif' ? ' selected' : '') . '>Aktif</option>'
       . '<option value="nonaktif"' . ($nilai_sekarang === 'nonaktif' ? ' selected' : '') . '>Nonaktif</option>'
       . '</select>';
}

// Daftar <option> layanan untuk form transaksi. data-price & data-days dibaca oleh assets/js/pos.js
function service_options($layanan) {
  $html = '<option value="">Pilih layanan</option>';
  foreach ($layanan as $s) {
    $html .= '<option value="' . e($s['id_layanan']) . '" data-price="' . e($s['harga_per_kg']) . '" data-days="' . (int)$s['estimasi_hari'] . '">'
           . e($s['nama_layanan']) . ' - ' . rupiah($s['harga_per_kg']) . '/kg</option>';
  }
  return $html;
}
