<?php
// Kerangka halaman publik (tanpa login): header di atas, footer di bawah.

function pub_start($judul, $aktif, $user) {
  html_head($judul . ' · Klin Laundry OS'); ?>
<header class="sm:sticky sm:top-0 z-20 bg-[#fffefb]/95 backdrop-blur border-b border-ink-200 px-4 sm:px-5 md:px-10 py-2 sm:py-3">
  <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
    <a href="?p=home" class="min-w-0"><?= logo('Informasi cabang & harga') ?></a>
    <nav class="pubnav flex w-full items-center justify-between gap-1 text-sm text-ink-600 sm:w-auto sm:justify-end sm:gap-2" aria-label="Menu publik">
      <a class="flex-1 py-3 text-center sm:flex-none sm:px-3 sm:py-2 <?= $aktif === 'home' ? 'on' : 'hover:text-brand-700' ?>" href="?p=home">Beranda</a>
      <a class="flex-1 py-3 text-center sm:flex-none sm:px-3 sm:py-2 <?= $aktif === 'harga' ? 'on' : 'hover:text-brand-700' ?>" href="?p=harga">Harga</a>
      <?php if ($user): ?>
        <a class="btn btn-primary flex-1 py-2 text-xs sm:flex-none sm:ml-2" href="?p=dashboard">Ke dashboard</a>
      <?php else: ?>
        <a class="btn btn-soft flex-1 py-2 text-xs sm:flex-none sm:ml-2" href="?p=login">Login Staf</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="max-w-6xl mx-auto p-4 sm:p-5 md:px-8 md:py-6"><?php show_flash();
}

function pub_end() { ?>
</main>
<footer class="mt-4 bg-brand-900 text-[#a9cbc6]">
  <div class="max-w-6xl mx-auto px-4 sm:px-5 md:px-8 py-8 flex flex-wrap items-center justify-between gap-4 text-sm">
    <div><?= logo('', true) ?></div>
    <div class="flex items-center gap-5">
      <a class="hover:text-white" href="?p=harga">Daftar harga</a>
      <a class="hover:text-white" href="?p=login">Login Staf</a>
      <span class="text-[#a9cbc6]">© <?= date('Y') ?> Klin Laundry OS</span>
    </div>
  </div>
</footer>
</body></html>
<?php }
