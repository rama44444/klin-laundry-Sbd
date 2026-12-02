<?php
// Transaksi / POS.
// Admin cabang: form transaksi baru + riwayat transaksi cabangnya. Owner: hanya riwayat (lihat saja).

$owner = is_owner($u);
[$dari, $sampai] = ambil_periode();

// Filter dari form pencarian
$filter = [
  'status' => (string)($_GET['status'] ?? ''),
  'bayar' => (string)($_GET['bayar'] ?? ''),
  'q' => trim((string)($_GET['q'] ?? '')),
];

// Urutan hanya bisa dipilih owner (pilihan ada di URUTAN_TRANSAKSI, models/transaksi.php)
$sort = $_GET['sort'] ?? '';
$urutan = ($owner && is_string($sort) && isset(URUTAN_TRANSAKSI[$sort])) ? $sort : 'date_desc';

// Pagination: 25 transaksi per halaman
$halaman = max(1, (int)($_GET['hal'] ?? 1));
$per_halaman = 25;
[$daftar, $jumlah] = ambil_transaksi($sc, $dari, $sampai, $filter, $per_halaman, ($halaman - 1) * $per_halaman, $urutan);
$jumlah_halaman = max(1, (int)ceil($jumlah / $per_halaman));

// Parameter yang dibawa ke halaman berikutnya (link pagination) dan tersimpan di form filter
$parameter = array_filter([
  'cabang' => ($owner && $sc !== '') ? $sc : null,
  'dari' => $dari,
  'sampai' => $sampai,
  'status' => $filter['status'],
  'bayar' => $filter['bayar'],
  'q' => $filter['q'],
  'sort' => $urutan !== 'date_desc' ? $urutan : null,
]);

staff_start($u, 'transaksi', 'Transaksi', $sc); ?>

<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-semibold"><?= $owner ? 'Transaksi' : 'Transaksi &amp; POS' ?></h1>
  <p class="text-ink-500 text-sm mt-2"><?= $owner ? 'Riwayat transaksi lintas cabang (hanya lihat).' : 'Terima cucian baru, perbarui status, dan catat pembayaran untuk cabang ' . e($u['nama_cabang']) . '.' ?></p>
</div>

<div class="space-y-5">
<?php if (!$owner):
  $pelanggan = db_all('SELECT id_pelanggan, nama_pelanggan, no_hp FROM pelanggan WHERE id_cabang = ? ORDER BY nama_pelanggan', [(string)$u['id_cabang']]);
  $layanan = layanan_aktif(); ?>

<!-- ================= Form transaksi baru (baris layanan ditambah lewat assets/js/pos.js) ================= -->
<section class="card tx-form-card p-4 sm:p-5 self-start">
  <h2 class="font-bold mb-1">Transaksi baru</h2>
  <p class="text-xs text-ink-500 mb-4">Satu nota bisa berisi beberapa layanan.</p>

  <?php if (!$layanan): ?>
    <p class="text-sm rounded bg-amber-50 border border-amber-200 text-amber-900 p-3">Belum ada layanan aktif. Hubungi owner.</p>
  <?php else: ?>
  <form method="post" class="tx-form space-y-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_transaction">

    <label class="tx-customer block text-sm font-semibold">Pelanggan
      <select id="custSel" class="field mt-1" name="id_pelanggan" required>
        <option value="">Pilih pelanggan</option>
        <option value="baru">+ Pelanggan baru</option>
        <?php foreach ($pelanggan as $c): ?>
          <option value="<?= e($c['id_pelanggan']) ?>"><?= e($c['nama_pelanggan']) ?> (<?= e($c['no_hp']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </label>

    <!-- Isian pelanggan baru (muncul kalau memilih "+ Pelanggan baru") -->
    <div id="newCust" class="hidden rounded border border-brand-200 bg-brand-50 p-3 space-y-2">
      <div class="tx-newcust-note text-xs text-brand-800">Pelanggan baru akan disimpan otomatis bersama transaksi ini.</div>
      <input class="field text-sm" name="nama_baru" maxlength="100" placeholder="Nama lengkap" aria-label="Nama pelanggan baru">
      <input class="field text-sm" name="hp_baru" maxlength="20" inputmode="tel" placeholder="Nomor HP / WhatsApp" aria-label="Nomor HP pelanggan baru">
      <input class="field text-sm" name="alamat_baru" maxlength="255" placeholder="Alamat (opsional)" aria-label="Alamat pelanggan baru">
    </div>

    <div class="tx-form-section eyebrow pt-1">Layanan &amp; berat</div>
    <div id="lines" class="space-y-3"></div>
    <!-- Cetakan satu baris layanan, disalin oleh pos.js -->
    <template id="lineTpl">
      <div class="line rounded border border-ink-200 p-3 space-y-2">
        <select class="field text-sm" name="layanan[]" required aria-label="Layanan"><?= service_options($layanan) ?></select>
        <div class="flex gap-2">
          <input class="field text-sm" name="berat[]" type="number" min="0.1" max="999.99" step="0.01" value="1" required aria-label="Berat (kg)">
          <button type="button" class="rm btn btn-warn text-xs" aria-label="Hapus baris">Hapus</button>
        </div>
      </div>
    </template>
    <button type="button" id="addLine" class="btn btn-soft text-sm w-full">+ Tambah layanan</button>

    <div class="total-box"><div class="lbl">Total</div><div id="totalPreview">Rp 0</div><div id="estimatePreview"></div></div>

    <div class="grid grid-cols-2 gap-3">
      <label class="block text-sm font-semibold">Metode
        <select class="field mt-1" name="metode"><option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="qris">QRIS</option></select>
      </label>
      <label class="block text-sm font-semibold">Pembayaran
        <select class="field mt-1" name="status_bayar"><option value="belum lunas">Belum lunas</option><option value="lunas">Lunas</option></select>
      </label>
    </div>
    <label class="block text-sm font-semibold">Catatan (opsional)<textarea class="field mt-1" name="catatan" rows="2" maxlength="1000"></textarea></label>
    <button class="btn btn-primary w-full">Simpan transaksi</button>
  </form>
  <script src="assets/js/pos.js"></script>
  <?php endif; ?>
</section>
<?php endif; ?>

<!-- ================= Riwayat transaksi ================= -->
<section class="card">
  <div class="p-4 sm:p-5">
    <h2 class="font-bold">Riwayat transaksi <span class="text-ink-400 font-normal text-sm">(<?= number_format($jumlah) ?>)</span></h2>

    <form method="get" class="grid grid-cols-2 gap-2 mt-3 sm:flex sm:flex-wrap">
      <input type="hidden" name="p" value="transaksi">
      <?php foreach (['cabang', 'dari', 'sampai'] as $k) if (isset($parameter[$k])) echo '<input type="hidden" name="' . $k . '" value="' . e($parameter[$k]) . '">'; ?>
      <input class="field col-span-2 text-sm sm:col-auto sm:max-w-[220px]" name="q" value="<?= e($filter['q']) ?>" placeholder="Cari nota / pelanggan" aria-label="Cari">
      <select class="field text-sm sm:max-w-[160px]" name="status" aria-label="Status laundry">
        <option value="">Semua status</option>
        <?php foreach (['proses', 'selesai', 'diambil'] as $st): ?>
          <option value="<?= $st ?>" <?= $filter['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
      <select class="field text-sm sm:max-w-[160px]" name="bayar" aria-label="Pembayaran">
        <option value="">Semua pembayaran</option>
        <option value="lunas" <?= $filter['bayar'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
        <option value="belum lunas" <?= $filter['bayar'] === 'belum lunas' ? 'selected' : '' ?>>Belum lunas</option>
      </select>
      <?php if ($owner): ?>
        <label class="sr-only" for="txSort">Urutkan transaksi</label>
        <select id="txSort" class="field col-span-2 text-sm sm:col-auto sm:max-w-[220px]" name="sort" aria-label="Urutkan transaksi">
          <?php foreach (URUTAN_TRANSAKSI as $kunci => $pilihan): ?>
            <option value="<?= $kunci ?>" <?= $urutan === $kunci ? 'selected' : '' ?>><?= e($pilihan[0]) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <button class="btn btn-soft col-span-2 text-sm sm:col-auto">Filter</button>
    </form>
  </div>

  <?php tx_table($daftar, $u, !$owner, 'transaksi'); ?>

  <?php if ($jumlah_halaman > 1): ?>
  <div class="p-4 flex flex-wrap items-center justify-between gap-3 text-sm">
    <span class="text-ink-500">Halaman <?= $halaman ?> dari <?= $jumlah_halaman ?></span>
    <div class="flex gap-2">
      <?php if ($halaman > 1): ?><a class="btn btn-soft text-xs" href="<?= e(url('transaksi', $parameter + ['hal' => $halaman - 1])) ?>">Sebelumnya</a><?php endif; ?>
      <?php if ($halaman < $jumlah_halaman): ?><a class="btn btn-soft text-xs" href="<?= e(url('transaksi', $parameter + ['hal' => $halaman + 1])) ?>">Berikutnya</a><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>
</section>
</div>

<?php staff_end();
