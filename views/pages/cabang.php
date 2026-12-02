<?php
// Halaman publik: detail satu cabang aktif.

$id = id_ok($_GET['id'] ?? '');
$cabang = db_row("SELECT * FROM cabang WHERE id_cabang = ? AND status = 'aktif'", [$id]);
if (!$cabang) fail(404, 'Cabang tidak ditemukan atau sedang tidak aktif.');
$cabang_lain = db_all("SELECT id_cabang, nama_cabang FROM cabang WHERE status = 'aktif' AND id_cabang <> ? ORDER BY nama_cabang", [$id]);
pub_start($cabang['nama_cabang'], 'home', $u); ?>

<a href="?p=home#cabang" class="link text-sm">&larr; Semua cabang</a>

<section class="card mt-5 mb-10 overflow-hidden">
  <div class="p-5 sm:p-6 md:p-8 pb-0 md:pb-0">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <h1 class="text-3xl sm:text-4xl font-semibold min-w-0 break-words">Cabang <?= e($cabang['nama_cabang']) ?></h1>
      <span class="code-tag"><?= e($cabang['kode_cabang']) ?></span>
    </div>
  </div>
  <dl class="grid sm:grid-cols-3 mt-6 text-sm border-t border-ink-200 divide-y sm:divide-y-0 sm:divide-x divide-ink-200">
    <div class="p-5 sm:p-6">
      <dt class="eyebrow">Alamat</dt>
      <dd class="font-semibold mt-1 break-words"><?= e($cabang['alamat'] ?: 'Belum tersedia') ?></dd>
      <?php if ($cabang['alamat']): ?>
        <a class="link inline-block py-2 text-xs" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode($cabang['alamat']) ?>">Buka di peta</a>
      <?php endif; ?>
    </div>
    <div class="p-5 sm:p-6">
      <dt class="eyebrow">Jam operasional</dt>
      <dd class="font-semibold mt-1"><?= $cabang['jam_buka'] && $cabang['jam_tutup'] ? e(jam($cabang['jam_buka'])) . ' - ' . e(jam($cabang['jam_tutup'])) . ' WIB' : 'Belum tersedia' ?></dd>
    </div>
    <div class="p-5 sm:p-6">
      <dt class="eyebrow">Kontak</dt>
      <dd class="font-semibold mt-1">
        <?php if ($cabang['no_hp']): ?>
          <a class="link" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $cabang['no_hp'])) ?>"><?= e($cabang['no_hp']) ?></a>
        <?php else: ?>Belum tersedia<?php endif; ?>
      </dd>
    </div>
  </dl>
</section>

<h2 class="text-2xl font-semibold mb-4">Daftar paket dan harga</h2>
<?php price_table(layanan_aktif()); ?>

<?php if ($cabang_lain): ?>
  <div class="mt-10">
    <div class="eyebrow mb-2">Cabang lain</div>
    <div class="flex flex-wrap gap-2">
      <?php foreach ($cabang_lain as $o): ?>
        <a class="btn btn-soft text-sm" href="<?= e(url('cabang', ['id' => $o['id_cabang']])) ?>"><?= e($o['nama_cabang']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php pub_end();
