<?php
// Nota transaksi (bisa dicetak).
// Data nota diambil dari 5 tabel: transaksi, pelanggan, cabang, pembayaran, dan (rincian) detail_transaksi + layanan.

$id = id_ok($_GET['id'] ?? '');

// Admin hanya boleh membuka nota cabangnya sendiri; owner boleh semua nota
$syarat_cabang = is_owner($u) ? '' : ' AND t.id_cabang = ?';
$nilai = is_owner($u) ? [$id] : [$id, (string)$u['id_cabang']];

$nota = db_row("SELECT t.*, p.nama_pelanggan, p.no_hp AS hp_pelanggan, p.alamat AS alamat_pelanggan,
                       c.nama_cabang, c.kode_cabang, c.alamat AS alamat_cabang, c.no_hp AS hp_cabang,
                       b.status_bayar, b.metode_bayar, b.tgl_bayar, b.total_bayar
                FROM transaksi t
                JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
                LEFT JOIN cabang c ON c.id_cabang = t.id_cabang
                LEFT JOIN pembayaran b ON b.id_transaksi = t.id_transaksi
                WHERE t.id_transaksi = ?" . $syarat_cabang, $nilai);
if (!$nota) fail(404, 'Nota tidak ditemukan.');

// Rincian layanan pada nota ini
$items = db_all('SELECT dt.*, l.nama_layanan
                 FROM detail_transaksi dt
                 JOIN layanan l ON l.id_layanan = dt.id_layanan
                 WHERE dt.id_transaksi = ?
                 ORDER BY dt.id_detail', [$id]);
$total = 0.0;
foreach ($items as $item) $total += (float)$item['subtotal'];

staff_start($u, 'nota', 'Nota', $sc); ?>

<div class="hide-print mb-5 flex flex-wrap items-center justify-between gap-3">
  <a href="<?= e(url('transaksi', (is_owner($u) && $nota['id_cabang']) ? ['cabang' => $nota['id_cabang']] : [])) ?>" class="link text-sm">&larr; Kembali ke transaksi</a>
  <button onclick="window.print()" class="btn btn-primary">Cetak nota</button>
</div>

<section class="print-area receipt card max-w-3xl mx-auto p-4 sm:p-6 md:p-9">
  <div class="flex flex-wrap justify-between gap-3 border-b border-dashed border-ink-300 pb-5">
    <div class="min-w-0 break-words">
      <h1 class="display text-2xl font-semibold">Klin Laundry OS</h1>
      <p class="text-sm text-ink-500">Cabang <?= e($nota['nama_cabang'] ?: '-') ?><?= $nota['kode_cabang'] ? ' (' . e($nota['kode_cabang']) . ')' : '' ?></p>
      <p class="text-xs text-ink-400"><?= e($nota['alamat_cabang']) ?><?= $nota['hp_cabang'] ? ' · ' . e($nota['hp_cabang']) : '' ?></p>
    </div>
    <div class="sm:text-right">
      <div class="text-xs text-ink-500">Nomor nota</div>
      <div class="display text-xl font-semibold text-brand-700 num"><?= e($nota['kode_nota'] ?: '#' . $nota['id_transaksi']) ?></div>
    </div>
  </div>

  <div class="grid sm:grid-cols-2 gap-4 py-5 border-b border-dashed border-ink-300">
    <div>
      <div class="text-xs text-ink-500 mb-1">Pelanggan</div>
      <div class="font-bold"><?= e($nota['nama_pelanggan']) ?></div>
      <div class="text-sm text-ink-500"><?= e($nota['hp_pelanggan']) ?></div>
      <div class="text-sm text-ink-500"><?= e($nota['alamat_pelanggan']) ?></div>
    </div>
    <div class="sm:text-right text-sm">
      <div class="text-xs text-ink-500">Tanggal masuk</div>
      <div class="font-semibold"><?= tgl($nota['tgl_masuk']) ?></div>
      <div class="text-xs text-ink-500 mt-2">Estimasi selesai</div>
      <div class="font-semibold"><?= tgl($nota['tgl_estimasi']) ?></div>
      <?php if ($nota['tgl_selesai']): ?>
        <div class="text-xs text-ink-500 mt-2">Selesai</div>
        <div class="font-semibold"><?= tgl($nota['tgl_selesai']) ?></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="table-wrap">
    <table class="w-full">
      <thead><tr><th>Layanan</th><th>Berat</th><th>Harga / kg</th><th>Subtotal</th></tr></thead>
      <tbody>
      <?php foreach ($items as $item): ?>
        <tr>
          <td class="font-semibold break-words min-w-[7.5rem]"><?= e($item['nama_layanan']) ?></td>
          <td class="nw"><?= number_format((float)$item['berat'], 2, ',', '.') ?> kg</td>
          <td class="nw"><?= rupiah($item['harga_satuan']) ?></td>
          <td class="font-bold nw"><?= rupiah($item['subtotal']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="flex flex-wrap justify-between items-center gap-x-3 gap-y-1 py-5 border-b border-dashed border-ink-300">
    <span class="font-bold">Total tagihan</span>
    <span class="display text-2xl sm:text-3xl font-semibold break-words num"><?= rupiah($total) ?></span>
  </div>

  <div class="flex flex-wrap gap-x-6 gap-y-2 pt-4 text-sm">
    <div class="flex items-center gap-2">Status laundry: <?= pill_status((string)$nota['status_laundry']) ?></div>
    <div class="flex flex-wrap items-center gap-2">Pembayaran: <?= pill_bayar((string)($nota['status_bayar'] ?: 'belum lunas')) ?>
      <span><?= $nota['metode_bayar'] ? e(strtoupper($nota['metode_bayar'])) : '' ?><?= $nota['tgl_bayar'] ? ' · ' . tgl($nota['tgl_bayar']) : '' ?></span>
    </div>
  </div>

  <?php if ($nota['catatan']): ?><p class="text-sm text-ink-600 mt-3">Catatan: <?= e($nota['catatan']) ?></p><?php endif; ?>
  <p class="text-center text-xs text-ink-400 mt-8">Terima kasih telah menggunakan layanan Klin Laundry.</p>
</section>

<?php staff_end();
