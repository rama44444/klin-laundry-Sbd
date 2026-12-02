<?php
// Pengelolaan layanan & harga (owner). Berlaku untuk semua cabang.

$edit = db_row('SELECT * FROM layanan WHERE id_layanan = ?', [id_ok($_GET['edit'] ?? '')]);
$daftar = db_all('SELECT * FROM layanan ORDER BY status, nama_layanan');
staff_start($u, 'kelola_layanan', 'Layanan & Harga', ''); ?>

<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-semibold">Layanan &amp; harga</h1>
  <p class="text-ink-500 text-sm mt-2">Berlaku untuk semua cabang. Transaksi lama tidak berubah karena harga disimpan pada rincian transaksi.</p>
</div>

<div class="grid xl:grid-cols-3 gap-5">
<section class="card p-4 sm:p-5 md:max-w-xl xl:max-w-none self-start">
  <h2 class="font-bold mb-4"><?= $edit ? 'Ubah layanan' : 'Tambah layanan' ?></h2>
  <form method="post" class="space-y-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_layanan">
    <input type="hidden" name="id" value="<?= $edit ? e($edit['id_layanan']) : '' ?>">
    <label class="block text-sm font-semibold">Nama layanan<input class="field mt-1" name="nama_layanan" required maxlength="100" value="<?= e($edit['nama_layanan'] ?? '') ?>"></label>
    <label class="block text-sm font-semibold">Harga per kg (Rp)<input class="field mt-1" name="harga_per_kg" type="number" min="1" step="1" required value="<?= $edit ? e((int)$edit['harga_per_kg']) : '' ?>"></label>
    <label class="block text-sm font-semibold">Estimasi (hari)<input class="field mt-1" name="estimasi_hari" type="number" min="1" max="60" required value="<?= e($edit['estimasi_hari'] ?? 2) ?>"></label>
    <label class="block text-sm font-semibold">Status<?= status_select('status', $edit['status'] ?? 'aktif') ?></label>
    <button class="btn btn-primary w-full">Simpan layanan</button>
    <?php if ($edit): ?><a class="btn btn-soft w-full" href="<?= e(url('kelola_layanan')) ?>">Batal</a><?php endif; ?>
  </form>
</section>

<section class="card xl:col-span-2">
  <div class="table-wrap tw-stack">
    <table class="w-full rtable">
      <thead><tr><th>Layanan</th><th>Harga / kg</th><th>Estimasi</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($daftar as $s): ?>
        <tr>
          <td data-label="Layanan" class="font-bold"><?= e($s['nama_layanan']) ?></td>
          <td data-label="Harga / kg" class="nw"><?= rupiah($s['harga_per_kg']) ?></td>
          <td data-label="Estimasi" class="nw"><?= e($s['estimasi_hari'] ?: '-') ?> hari</td>
          <td data-label="Status" class="nw"><span class="pill <?= $s['status'] === 'aktif' ? 'st-aktif' : 'st-nonaktif' ?>"><?= e(ucfirst($s['status'])) ?></span></td>
          <td data-label="Aksi">
            <div class="flex flex-wrap gap-2 md:flex-nowrap">
              <a class="btn btn-soft text-xs" href="<?= e(url('kelola_layanan', ['edit' => $s['id_layanan']])) ?>">Ubah</a>
              <?php status_toggle_form('toggle_layanan', $s['id_layanan'], $s['status']); ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
</div>

<?php staff_end();
