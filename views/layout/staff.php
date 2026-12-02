<?php
// Kerangka panel staf: sidebar, header atas, dan menu untuk layar kecil.

// Daftar menu: [nama halaman, teks menu]. Owner mendapat menu pengelolaan tambahan.
function staff_nav($user) {
  $menu = [
    ['dashboard', 'Dashboard'],
    ['transaksi', is_owner($user) ? 'Transaksi' : 'Transaksi / POS'],
    ['pelanggan', 'Pelanggan'],
    ['pembayaran', 'Pembayaran'],
    ['laporan', 'Laporan'],
  ];
  if (is_owner($user)) {
    $menu[] = ['kelola_cabang', 'Kelola Cabang'];
    $menu[] = ['kelola_admin', 'Kelola Admin'];
    $menu[] = ['kelola_layanan', 'Layanan & Harga'];
  }
  return $menu;
}

// $halaman = halaman yang sedang dibuka, $sc = cabang yang dipilih (owner)
function staff_start($user, $halaman, $judul, $sc) {
  html_head($judul . ' · Klin Laundry OS');
  $owner = is_owner($user);
  $keep = ($owner && $sc !== '') ? ['cabang' => $sc] : []; // owner: pilihan cabang dipertahankan pada tautan menu
  $menu = staff_nav($user);
  $menu_aktif = $halaman === 'nota' ? 'transaksi' : $halaman; // halaman nota termasuk menu Transaksi
  ?>
<div class="min-h-screen lg:flex">
<aside class="side hidden lg:flex w-64 lg:min-h-screen lg:fixed lg:inset-y-0 flex-col">
  <div class="side-brand"><?= logo($owner ? 'Panel Owner' : 'Panel Admin Cabang') ?></div>
  <nav class="px-4 pb-3" aria-label="Menu utama">
    <div class="nav-group" style="margin-top:8px"><?= $owner ? 'Pemantauan' : 'Operasional ' . e($user['nama_cabang']) ?></div>
    <?php foreach ($menu as $m): ?>
      <?php if ($owner && $m[0] === 'kelola_cabang'): ?><div class="nav-group">Pengelolaan</div><?php endif; ?>
      <a href="<?= e(url($m[0], $keep)) ?>" class="nav <?= $menu_aktif === $m[0] ? 'on' : '' ?>"><?= e($m[1]) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="mt-auto px-6 py-5 text-[11px] text-ink-500">© <?= date('Y') ?> Klin Laundry OS</div>
</aside>

<main class="main-area lg:ml-64 flex-1 min-w-0">
<header class="topbar hide-print px-5 md:px-8 py-3 flex flex-wrap items-center justify-between gap-3">
  <div>
    <div class="eyebrow"><?= e(role_label($user['role'])) ?></div>
    <?php if ($owner): ?>
      <div class="topbar-date text-sm text-ink-500"><?= date('d M Y') ?></div>
    <?php else: ?>
      <div class="font-semibold text-ink-900 mt-0.5 flex items-center gap-2">Cabang <?= e($user['nama_cabang']) ?> <span class="code-tag"><?= e($user['kode_cabang']) ?></span></div>
    <?php endif; ?>
  </div>

  <div class="flex items-center gap-3">
    <details class="mobile-menu lg:hidden hide-print">
      <summary class="btn btn-soft text-sm">Menu</summary>
      <nav class="mobile-menu-panel" aria-label="Menu seluler">
        <?php foreach ($menu as $m): ?>
          <a class="<?= $menu_aktif === $m[0] ? 'on' : '' ?>" href="<?= e(url($m[0], $keep)) ?>"><?= e($m[1]) ?></a>
        <?php endforeach; ?>
      </nav>
    </details>

    <?php if ($owner && in_array($halaman, ['dashboard', 'transaksi', 'pelanggan', 'pembayaran', 'laporan'], true)): ?>
      <!-- Pilihan cabang untuk owner -->
      <form method="get" class="flex items-center gap-2">
        <input type="hidden" name="p" value="<?= e($halaman) ?>">
        <?php foreach (['dari', 'sampai'] as $k) if (valid_date($_GET[$k] ?? null)) echo '<input type="hidden" name="' . $k . '" value="' . e($_GET[$k]) . '">'; ?>
        <label class="sr-only" for="selCabang">Pilih cabang</label>
        <select id="selCabang" name="cabang" class="field text-sm" onchange="this.form.submit()">
          <option value="">Semua cabang</option>
          <?php foreach (db_all('SELECT id_cabang, nama_cabang, status FROM cabang ORDER BY nama_cabang') as $b): ?>
            <option value="<?= e($b['id_cabang']) ?>" <?= $b['id_cabang'] === $sc ? 'selected' : '' ?>><?= e($b['nama_cabang']) ?><?= $b['status'] === 'aktif' ? '' : ' (nonaktif)' ?></option>
          <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-soft text-sm">Terapkan</button></noscript>
      </form>
    <?php endif; ?>

    <div class="text-right hidden sm:block leading-tight">
      <div class="text-sm font-semibold"><?= e($user['nama']) ?></div>
      <div class="text-xs text-ink-500"><?= e($user['email']) ?></div>
    </div>
    <?= logout_form() ?>
  </div>
</header>
<div class="p-5 md:p-8 max-w-[1500px] mx-auto"><?php show_flash();
}

function staff_end() { ?></div></main></div></body></html><?php }
