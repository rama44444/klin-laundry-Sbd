<?php
// Dashboard. Tampilan admin cabang (data cabangnya sendiri) berbeda dengan owner (ringkasan semua cabang).
// Variabel dari index.php: $u = user yang login, $sc = cabang yang dipilih.

$owner = is_owner($u);
[$dari, $sampai] = $owner ? ambil_periode() : [null, null];
$s = hitung_ringkasan($sc, $dari, $sampai);
staff_start($u, 'dashboard', 'Dashboard', $sc);

if (!$owner):
  [$terbaru] = ambil_transaksi($sc, $dari, $sampai, [], 6, 0); // 6 transaksi terbaru cabang ini
?>
<!-- ================= Dashboard admin cabang ================= -->
<div class="flex flex-wrap items-end justify-between gap-4 mb-6">
  <div class="min-w-0">
    <div class="eyebrow">Anda mengelola cabang</div>
    <h1 class="text-3xl md:text-4xl font-semibold mt-1"><?= e($u['nama_cabang']) ?> <span class="code-tag align-middle ml-1"><?= e($u['kode_cabang']) ?></span></h1>
    <p class="text-sm text-ink-500 mt-2 break-words">
      <?= e($u['alamat'] ?: 'Alamat belum diisi') ?><?= $u['jam_buka'] && $u['jam_tutup'] ? ' · Buka ' . e(jam($u['jam_buka'])) . '-' . e(jam($u['jam_tutup'])) : '' ?>
    </p>
  </div>
  <a href="<?= e(url('transaksi')) ?>" class="btn btn-accent w-full sm:w-auto">+ Transaksi baru</a>
</div>

<div class="stats stats-4 mb-6">
  <?php
  stat_card('Transaksi hari ini', number_format((int)$s['hari_ini']), 'brand', 'Total ' . number_format((int)$s['total_tx']) . ' transaksi');
  stat_card('Sedang diproses', number_format((int)$s['proses']), 'amber', number_format((int)$s['selesai']) . ' selesai, belum diambil');
  stat_card('Pendapatan lunas', rupiah($s['lunas']), 'green', 'Cabang ini, semua periode');
  stat_card('Piutang', rupiah($s['piutang']), 'rust', number_format((int)$s['pelanggan']) . ' pelanggan cabang');
  ?>
</div>

<section class="card">
  <div class="p-4 sm:p-5 flex items-center justify-between gap-3">
    <div class="min-w-0"><h2 class="font-bold">Transaksi terbaru</h2><p class="text-xs text-ink-500 mt-1"><?= e($u['nama_cabang']) ?></p></div>
    <a class="link text-sm shrink-0" href="<?= e(url('transaksi')) ?>">Lihat semua</a>
  </div>
  <?php tx_table($terbaru, $u, false); ?>
</section>

<?php else:
  // ================= Dashboard owner =================
  $cabang_dipilih = $sc !== '' ? db_row('SELECT nama_cabang FROM cabang WHERE id_cabang = ?', [$sc]) : null;
  $ringkasan_cabang = db_row("SELECT COUNT(*) total, COALESCE(SUM(status = 'aktif'), 0) aktif FROM cabang");

  // Parameter yang ikut terbawa di link kartu statistik (cabang dan periode yang sedang dipilih)
  $parameter_rincian = array_filter(['cabang' => $sc !== '' ? $sc : null, 'dari' => $dari, 'sampai' => $sampai]);
  $parameter_pelanggan = $sc !== '' ? ['cabang' => $sc] : [];

  $per_cabang = ringkasan_per_cabang($dari, $sampai);
  $terbesar = 1.0; // pendapatan lunas tertinggi, dipakai untuk panjang batang perbandingan
  foreach ($per_cabang as $x) $terbesar = max($terbesar, (float)$x['lunas']);
?>
<!-- ================= Dashboard owner ================= -->
<div class="flex flex-wrap items-start justify-between gap-4 mb-6">
  <div class="min-w-0">
    <?php if ($cabang_dipilih): ?>
      <a href="<?= e(url('dashboard', array_filter(['dari' => $dari, 'sampai' => $sampai]))) ?>" class="link text-sm">&larr; Kembali ke semua cabang</a>
      <h1 class="text-3xl md:text-4xl font-semibold mt-1">Detail cabang <?= e($cabang_dipilih['nama_cabang']) ?></h1>
    <?php else: ?>
      <h1 class="text-3xl md:text-4xl font-semibold">Ringkasan seluruh cabang</h1>
    <?php endif; ?>
    <p class="text-sm text-ink-500 mt-1">Periode: <?= $dari || $sampai ? e(tgl($dari)) . ' s.d. ' . e($sampai ? tgl($sampai) : 'sekarang') : 'semua periode' ?> (berdasarkan tanggal masuk transaksi)</p>
  </div>
  <?php period_form('dashboard', $sc, $dari, $sampai); ?>
</div>

<div class="eyebrow mb-2">Usaha</div>
<div class="stats stats-4 mb-6">
  <?php
  stat_link(url('kelola_cabang'), 'Total cabang', number_format((int)$ringkasan_cabang['total']), 'brand', (int)$ringkasan_cabang['aktif'] . ' aktif');
  stat_link(url('pelanggan', $parameter_pelanggan), 'Total pelanggan', number_format((int)$s['pelanggan']));
  stat_link(url('transaksi', $parameter_rincian), 'Total transaksi', number_format((int)$s['total_tx']), '', 'Omzet ' . rupiah($s['omzet']));
  stat_link(url('pembayaran', $parameter_rincian + ['bayar' => 'lunas']), 'Pendapatan lunas', rupiah($s['lunas']), 'green');
  ?>
</div>

<div class="eyebrow mb-2">Antrean cucian</div>
<div class="stats stats-4 mb-6">
  <?php
  stat_link(url('transaksi', $parameter_rincian + ['status' => 'proses']), 'Dalam proses', number_format((int)$s['proses']), 'amber');
  stat_link(url('transaksi', $parameter_rincian + ['status' => 'selesai']), 'Selesai (belum diambil)', number_format((int)$s['selesai']), 'brand');
  stat_link(url('transaksi', $parameter_rincian + ['status' => 'diambil']), 'Sudah diambil', number_format((int)$s['diambil']));
  stat_link(url('pembayaran', $parameter_rincian + ['bayar' => 'belum lunas']), 'Piutang (belum lunas)', rupiah($s['piutang']), 'rust');
  ?>
</div>

<section class="card mb-6">
  <div class="p-5"><h2 class="font-bold">Performa per cabang</h2><p class="text-xs text-ink-500 mt-1">Pilih nama cabang untuk melihat datanya.</p></div>
  <div class="table-wrap tw-stack">
    <table class="w-full rtable">
      <thead><tr><th>Cabang</th><th>Transaksi</th><th>Pendapatan lunas</th><th style="min-width:160px">Perbandingan</th><th>Piutang</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($per_cabang as $x): ?>
        <tr class="<?= $x['id_cabang'] === $sc ? 'bg-brand-50' : '' ?>">
          <td data-label="Cabang">
            <a class="link" href="<?= e(url('dashboard', array_filter(['cabang' => $x['id_cabang'], 'dari' => $dari, 'sampai' => $sampai]))) ?>"><?= e($x['nama_cabang']) ?></a>
            <span class="text-xs text-ink-400"><?= e($x['kode_cabang']) ?></span>
          </td>
          <td data-label="Transaksi" class="nw"><?= number_format((int)$x['jml']) ?></td>
          <td data-label="Pendapatan lunas" class="font-bold nw"><?= rupiah($x['lunas']) ?></td>
          <td data-label="Perbandingan">
            <div class="h-2 w-40 max-w-full rounded-full bg-ink-100 overflow-hidden"><div class="h-full bg-brand-600 rounded-full" style="width:<?= round((float)$x['lunas'] / $terbesar * 100) ?>%"></div></div>
          </td>
          <td data-label="Piutang" class="nw"><?= rupiah($x['piutang']) ?></td>
          <td data-label="Status" class="nw"><span class="pill <?= $x['status'] === 'aktif' ? 'st-aktif' : 'st-nonaktif' ?>"><?= e(ucfirst($x['status'])) ?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif;

staff_end();
