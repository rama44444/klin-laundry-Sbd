<?php
// Laporan operasional (bisa dicetak). Menampilkan rekap per cabang (owner), per layanan, per metode bayar, dan per tanggal.

$owner = is_owner($u);
[$dari, $sampai] = ambil_periode();
$s = hitung_ringkasan($sc, $dari, $sampai);
[$syarat, $nilai] = filter_transaksi($sc, $dari, $sampai);

// Rekap per layanan: detail_transaksi -> transaksi (untuk filter cabang/tanggal) -> layanan (untuk nama)
$per_layanan = db_all("SELECT l.nama_layanan, COUNT(*) item, SUM(dt.berat) kg, SUM(dt.subtotal) omzet
                       FROM detail_transaksi dt
                       JOIN transaksi t ON t.id_transaksi = dt.id_transaksi
                       JOIN layanan l ON l.id_layanan = dt.id_layanan
                       WHERE 1=1" . $syarat . "
                       GROUP BY l.id_layanan, l.nama_layanan
                       ORDER BY omzet DESC", $nilai);

$per_metode = pendapatan_per_metode($sc, $dari, $sampai);

// Rekap per tanggal masuk (maksimal 62 tanggal terakhir)
$per_hari = db_all("SELECT t.tgl_masuk, COUNT(*) jml, COALESCE(SUM(d.total), 0) omzet, " . SQL_LUNAS . " lunas
                    FROM transaksi t" . JOIN_TOTAL . "
                    WHERE 1=1" . $syarat . "
                    GROUP BY t.tgl_masuk
                    ORDER BY t.tgl_masuk DESC
                    LIMIT 62", $nilai);

// Rekap per cabang hanya untuk owner yang sedang melihat semua cabang
$per_cabang = ($owner && $sc === '') ? ringkasan_per_cabang($dari, $sampai) : [];

if ($owner) $nama_cabang = $sc !== '' ? db_value('SELECT nama_cabang FROM cabang WHERE id_cabang = ?', [$sc]) : 'Semua cabang';
else $nama_cabang = $u['nama_cabang'];

staff_start($u, 'laporan', 'Laporan', $sc); ?>

<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
  <div class="min-w-0">
    <h1 class="text-2xl sm:text-3xl font-semibold">Laporan operasional</h1>
    <p class="text-ink-500 text-sm mt-2">Cabang: <b><?= e($nama_cabang) ?></b> · Periode: <?= $dari || $sampai ? e(tgl($dari)) . ' s.d. ' . e($sampai ? tgl($sampai) : 'sekarang') : 'semua periode' ?></p>
  </div>
  <div class="flex w-full flex-wrap gap-2 items-end sm:w-auto">
    <?php period_form('laporan', $sc, $dari, $sampai); ?>
    <button onclick="window.print()" class="btn btn-primary w-full text-sm hide-print sm:w-auto">Cetak</button>
  </div>
</div>

<div class="stats stats-4 mb-6">
  <?php
  stat_card('Jumlah transaksi', number_format((int)$s['total_tx']), 'brand', number_format((int)$s['proses']) . ' proses · ' . number_format((int)$s['selesai']) . ' selesai · ' . number_format((int)$s['diambil']) . ' diambil');
  stat_card('Omzet (total tagihan)', rupiah($s['omzet']));
  stat_card('Pendapatan lunas', rupiah($s['lunas']), 'green');
  stat_card('Piutang', rupiah($s['piutang']), 'rust');
  ?>
</div>

<?php if ($per_cabang): ?>
<section class="card mb-5">
  <div class="p-4 sm:p-5"><h2 class="font-bold">Per cabang</h2></div>
  <div class="table-wrap tw-stack">
    <table class="w-full rtable">
      <thead><tr><th>Cabang</th><th>Transaksi</th><th>Omzet</th><th>Lunas</th><th>Piutang</th></tr></thead>
      <tbody>
      <?php foreach ($per_cabang as $x): ?>
        <tr>
          <td data-label="Cabang" class="font-bold"><?= e($x['nama_cabang']) ?></td>
          <td data-label="Transaksi" class="nw"><?= (int)$x['jml'] ?></td>
          <td data-label="Omzet" class="nw"><?= rupiah($x['omzet']) ?></td>
          <td data-label="Lunas" class="nw"><?= rupiah($x['lunas']) ?></td>
          <td data-label="Piutang" class="nw"><?= rupiah($x['piutang']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<div class="grid lg:grid-cols-2 gap-5 mb-5">
  <section class="card">
    <div class="p-5"><h2 class="font-bold">Per layanan</h2></div>
    <div class="table-wrap">
      <table class="w-full">
        <thead><tr><th>Layanan</th><th>Baris</th><th>Berat</th><th>Omzet</th></tr></thead>
        <tbody>
        <?php foreach ($per_layanan as $x): ?>
          <tr>
            <td class="font-semibold break-words min-w-[7.5rem]"><?= e($x['nama_layanan']) ?></td>
            <td class="nw"><?= (int)$x['item'] ?></td>
            <td class="nw"><?= number_format((float)$x['kg'], 2, ',', '.') ?> kg</td>
            <td class="nw"><?= rupiah($x['omzet']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$per_layanan): ?><tr class="empty-row"><td colspan="4">Tidak ada data.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <div class="p-5"><h2 class="font-bold">Pendapatan lunas per metode</h2></div>
    <div class="table-wrap">
      <table class="w-full">
        <thead><tr><th>Metode</th><th>Transaksi</th><th>Nominal</th></tr></thead>
        <tbody>
        <?php foreach ($per_metode as $x): ?>
          <tr>
            <td class="font-semibold nw"><?= e(strtoupper($x['metode_bayar'])) ?></td>
            <td class="nw"><?= (int)$x['n'] ?></td>
            <td class="nw"><?= rupiah($x['nominal']) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$per_metode): ?><tr class="empty-row"><td colspan="3">Tidak ada data.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>

<section class="card">
  <div class="p-5"><h2 class="font-bold">Per tanggal masuk</h2><p class="text-xs text-ink-500 mt-1">Maksimal 62 tanggal terakhir pada periode terpilih.</p></div>
  <div class="table-wrap">
    <table class="w-full">
      <thead><tr><th>Tanggal</th><th>Transaksi</th><th>Omzet</th><th>Lunas</th></tr></thead>
      <tbody>
      <?php foreach ($per_hari as $x): ?>
        <tr>
          <td class="nw"><?= tgl($x['tgl_masuk']) ?></td>
          <td class="nw"><?= (int)$x['jml'] ?></td>
          <td class="nw"><?= rupiah($x['omzet']) ?></td>
          <td class="nw"><?= rupiah($x['lunas']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$per_hari): ?><tr class="empty-row"><td colspan="4">Tidak ada data.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php staff_end();
