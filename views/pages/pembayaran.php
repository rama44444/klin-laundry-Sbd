<?php
// Pembayaran & piutang. Piutang = total tagihan transaksi yang belum lunas.

$owner = is_owner($u);
[$dari, $sampai] = ambil_periode();
$status_bayar = (string)($_GET['bayar'] ?? '');

$s = hitung_ringkasan($sc, $dari, $sampai);
$per_metode = pendapatan_per_metode($sc, $dari, $sampai);
[$daftar] = ambil_transaksi($sc, $dari, $sampai, ['bayar' => $status_bayar], 100, 0);

$terbesar = 1.0; // nominal metode terbesar, dipakai untuk panjang batang perbandingan
foreach ($per_metode as $m) $terbesar = max($terbesar, (float)$m['nominal']);

staff_start($u, 'pembayaran', 'Pembayaran', $sc); ?>

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div class="min-w-0">
    <h1 class="text-2xl sm:text-3xl font-semibold">Pembayaran &amp; piutang</h1>
    <p class="text-ink-500 text-sm mt-2">Piutang adalah total tagihan transaksi yang belum lunas.</p>
  </div>
  <?php period_form('pembayaran', $sc, $dari, $sampai); ?>
</div>

<div class="stats mb-5">
  <?php stat_card('Pendapatan lunas', rupiah($s['lunas']), 'green'); stat_card('Piutang', rupiah($s['piutang']), 'rust'); ?>
</div>

<div class="payment-layout <?= $owner ? 'payment-layout-owner' : 'grid xl:grid-cols-3' ?> gap-5">
  <section class="payment-methods card p-4 sm:p-5 self-start">
    <div class="payment-section-heading">
      <h2 class="font-bold">Pendapatan per metode</h2>
      <p class="text-xs text-ink-500 mt-1">Jumlah pembayaran lunas pada periode terpilih.</p>
    </div>
    <?php foreach ($per_metode as $m): ?>
      <div class="payment-method mb-4">
        <div class="flex justify-between gap-3 text-sm mb-2">
          <span><?= e(strtoupper($m['metode_bayar'])) ?> <span class="text-ink-400">(<?= (int)$m['n'] ?>)</span></span>
          <b><?= rupiah($m['nominal']) ?></b>
        </div>
        <div class="h-2 rounded-full bg-ink-100 overflow-hidden"><div class="h-full rounded-full bg-brand-600" style="width:<?= round((float)$m['nominal'] / $terbesar * 100) ?>%"></div></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$per_metode): ?><p class="text-sm text-ink-400">Belum ada pembayaran lunas pada periode ini.</p><?php endif; ?>
  </section>

  <section class="payment-bills card <?= $owner ? '' : 'xl:col-span-2' ?>">
    <div class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="font-bold">Daftar tagihan</h2>
        <?php if ($owner): ?><p class="text-xs text-ink-500 mt-1">Transaksi dari cabang sesuai pilihan filter.</p><?php endif; ?>
      </div>
      <form method="get" class="flex w-full gap-2 sm:w-auto">
        <input type="hidden" name="p" value="pembayaran">
        <?php foreach (['cabang', 'dari', 'sampai'] as $k) if (isset($_GET[$k]) && $_GET[$k] !== '' && ($k !== 'cabang' || $owner)) echo '<input type="hidden" name="' . $k . '" value="' . e($_GET[$k]) . '">'; ?>
        <select name="bayar" class="field text-sm" aria-label="Status pembayaran">
          <option value="">Semua</option>
          <option value="belum lunas" <?= $status_bayar === 'belum lunas' ? 'selected' : '' ?>>Belum lunas</option>
          <option value="lunas" <?= $status_bayar === 'lunas' ? 'selected' : '' ?>>Lunas</option>
        </select>
        <button class="btn btn-soft text-sm">Filter</button>
      </form>
    </div>
    <?php tx_table($daftar, $u, !$owner, 'pembayaran'); ?>
  </section>
</div>

<?php staff_end();
