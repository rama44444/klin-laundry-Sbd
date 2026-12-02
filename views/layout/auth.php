<?php
// Kerangka kartu login / setup.
// $isi = fungsi yang mencetak isi formulir.

function auth_card($judul, $sub, $isi) {
  html_head($judul . ' · Klin Laundry OS'); ?>
<div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
  <aside class="auth-aside hidden lg:flex flex-col justify-between bg-brand-900 p-10 xl:p-14">
    <a href="?p=home"><?= logo('', true) ?></a>
    <div class="auth-aside-copy max-w-sm">
      <div class="eyebrow">Panel staf</div>
      <p class="display text-3xl xl:text-4xl font-semibold mt-3 leading-tight">Nota, pelanggan, dan laporan cabang dalam satu tempat.</p>
      <p class="auth-aside-support text-sm mt-4">Akses dibedakan untuk admin cabang dan owner.</p>
    </div>
    <div class="auth-aside-footer text-xs">© <?= date('Y') ?> Klin Laundry OS</div>
  </aside>
  <div class="auth-content grid place-items-center p-5 sm:p-8">
    <div class="w-full max-w-md">
      <div class="mb-8 lg:hidden"><a href="?p=home"><?= logo() ?></a></div>
      <h1 class="text-3xl font-semibold"><?= e($judul) ?></h1>
      <p class="auth-description text-sm mt-1.5 mb-6"><?= e($sub) ?></p>
      <div class="auth-form card p-5 sm:p-7"><?php show_flash(); $isi(); ?></div>
      <p class="text-sm mt-6"><a class="link" href="?p=home">&larr; Kembali ke halaman publik</a></p>
    </div>
  </div>
</div>
</body></html>
<?php }
