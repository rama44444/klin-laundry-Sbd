<?php
// Halaman publik: beranda (daftar cabang aktif dan ringkasan harga).

$branches = db_all("SELECT * FROM cabang WHERE status = 'aktif' ORDER BY nama_cabang");
$services = layanan_aktif();
pub_start('Beranda', 'home', $u); ?>

<section class="home-hero grid lg:grid-cols-[minmax(0,1fr)_minmax(0,24rem)] gap-5 lg:gap-6 items-stretch mb-8">
  <div class="home-copy">
    <div class="eyebrow">Laundry kiloan · <?= count($branches) ?> cabang aktif</div>
    <h1 class="text-3xl md:text-5xl font-semibold mt-3 max-w-xl break-words">Cabang terdekat, harga per kilo.</h1>
    <p class="mt-4 max-w-lg leading-relaxed">Lihat alamat, jam buka, dan kontak tiap cabang, lalu cek tarif dan estimasi pengerjaan setiap layanan.</p>
    <div class="flex flex-wrap gap-2 mt-6">
      <a href="#cabang" class="btn btn-primary w-full sm:w-auto">Pilih cabang <span aria-hidden="true">&darr;</span></a>
      <a href="?p=harga" class="btn btn-soft w-full sm:w-auto">Daftar harga lengkap</a>
    </div>
  </div>

  <aside class="home-price card p-4 sm:p-5" aria-label="Harga layanan">
    <div class="flex items-baseline justify-between gap-3">
      <h2 class="text-lg font-semibold">Harga per kg</h2>
      <a href="?p=harga" class="link text-sm">Semua harga</a>
    </div>
    <p class="text-xs text-ink-500 mt-0.5">Ditetapkan owner, sama di semua cabang.</p>
    <hr class="dash-rule my-3">
    <ul class="space-y-2.5">
      <?php foreach (array_slice($services, 0, 6) as $s): ?>
        <li>
          <div class="leader">
            <span class="font-medium break-words min-w-0"><?= e($s['nama_layanan']) ?></span>
            <span class="dots" aria-hidden="true"></span>
            <span class="display font-semibold nw num"><?= rupiah($s['harga_per_kg']) ?></span>
          </div>
          <div class="text-xs text-ink-500">Estimasi <?= e($s['estimasi_hari'] ?: '-') ?> hari</div>
        </li>
      <?php endforeach; ?>
      <?php if (!$services): ?><li class="text-sm text-ink-400">Daftar layanan belum tersedia.</li><?php endif; ?>
    </ul>
  </aside>
</section>

<section id="cabang" class="home-branches scroll-mt-24">
  <div class="home-branches-heading mb-3">
    <div class="eyebrow">Lokasi layanan</div>
    <h2 class="text-xl font-semibold mt-1">Pilih cabang</h2>
    <p class="text-ink-500 text-sm">Buka detail cabang untuk melihat alamat, jam operasional, kontak, dan harga.</p>
  </div>
  <?php if ($branches): ?>
    <div class="card overflow-hidden"><?php foreach ($branches as $b) branch_card($b); ?></div>
  <?php else: ?>
    <div class="card p-6 text-center text-ink-500">Belum ada cabang yang aktif saat ini.</div>
  <?php endif; ?>
</section>

<?php pub_end();
