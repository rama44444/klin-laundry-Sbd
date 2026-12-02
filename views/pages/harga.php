<?php
// Halaman publik: daftar harga.

$branches = db_all("SELECT id_cabang, nama_cabang FROM cabang WHERE status = 'aktif' ORDER BY nama_cabang");
pub_start('Daftar harga', 'harga', $u); ?>

<div class="eyebrow">Tarif</div>
<h1 class="text-3xl sm:text-4xl font-semibold mt-1">Daftar paket dan harga</h1>
<p class="text-ink-500 mt-3 mb-7 max-w-xl">Semua harga dalam Rupiah per kilogram. Estimasi dihitung dalam hari kerja pengerjaan.</p>

<?php price_table(layanan_aktif()); ?>

<?php if ($branches): ?>
  <div class="mt-10">
    <div class="eyebrow mb-2">Lihat cabang</div>
    <div class="flex flex-wrap gap-2">
      <?php foreach ($branches as $b): ?>
        <a class="btn btn-soft text-sm" href="<?= e(url('cabang', ['id' => $b['id_cabang']])) ?>"><?= e($b['nama_cabang']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php pub_end();
