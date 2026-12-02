<?php
// Pengelolaan cabang (owner): tambah, ubah, aktif/nonaktifkan.

// Mode ubah: dengan parameter ?edit=ID, form diisi data cabang tersebut
$edit = db_row('SELECT * FROM cabang WHERE id_cabang = ?', [id_ok($_GET['edit'] ?? '')]);

// Subquery berkorelasi: jumlah admin dan jumlah transaksi per cabang
$daftar = db_all('SELECT c.*,
                         (SELECT COUNT(*) FROM admin_cabang ac WHERE ac.id_cabang = c.id_cabang) n_admin,
                         (SELECT COUNT(*) FROM transaksi t WHERE t.id_cabang = c.id_cabang) n_tx
                  FROM cabang c
                  ORDER BY c.nama_cabang');
staff_start($u, 'kelola_cabang', 'Kelola Cabang', ''); ?>

<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-semibold">Kelola cabang</h1>
  <p class="text-ink-500 text-sm mt-2">Cabang nonaktif tidak tampil di halaman publik dan admin-nya tidak dapat masuk ke panel operasional. Data transaksinya tetap tersimpan.</p>
</div>

<div class="grid xl:grid-cols-3 gap-5">
<section class="card p-4 sm:p-5 md:max-w-xl xl:max-w-none self-start">
  <h2 class="font-bold mb-4"><?= $edit ? 'Ubah cabang' : 'Tambah cabang' ?></h2>
  <form method="post" class="space-y-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_cabang">
    <input type="hidden" name="id" value="<?= $edit ? e($edit['id_cabang']) : '' ?>">
    <label class="block text-sm font-semibold">Kode cabang<input class="field mt-1" name="kode_cabang" maxlength="20" value="<?= e($edit['kode_cabang'] ?? '') ?>" <?= $edit ? 'readonly' : 'required placeholder="RJB-02"' ?>></label>
    <?php if ($edit): ?><p class="text-xs text-ink-500 -mt-2">Kode tidak dapat diubah karena dipakai pada nomor nota.</p><?php endif; ?>
    <label class="block text-sm font-semibold">Nama cabang<input class="field mt-1" name="nama_cabang" required maxlength="100" value="<?= e($edit['nama_cabang'] ?? '') ?>"></label>
    <label class="block text-sm font-semibold">Alamat<textarea class="field mt-1" name="alamat" rows="2" maxlength="255"><?= e($edit['alamat'] ?? '') ?></textarea></label>
    <label class="block text-sm font-semibold">No. HP cabang<input class="field mt-1" name="no_hp" maxlength="20" inputmode="tel" value="<?= e($edit['no_hp'] ?? '') ?>"></label>
    <div class="grid grid-cols-2 gap-3">
      <label class="block text-sm font-semibold">Jam buka<input class="field mt-1" type="time" name="jam_buka" value="<?= e(jam($edit['jam_buka'] ?? null)) ?>"></label>
      <label class="block text-sm font-semibold">Jam tutup<input class="field mt-1" type="time" name="jam_tutup" value="<?= e(jam($edit['jam_tutup'] ?? null)) ?>"></label>
    </div>
    <label class="block text-sm font-semibold">Status<?= status_select('status', $edit['status'] ?? 'aktif') ?></label>
    <button class="btn btn-primary w-full">Simpan cabang</button>
    <?php if ($edit): ?><a class="btn btn-soft w-full" href="<?= e(url('kelola_cabang')) ?>">Batal</a><?php endif; ?>
  </form>
</section>

<section class="card xl:col-span-2">
  <div class="table-wrap tw-stack">
    <table class="w-full rtable">
      <thead><tr><th>Cabang</th><th>Jam</th><th>Admin</th><th>Transaksi</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($daftar as $c): ?>
        <tr>
          <td data-label="Cabang">
            <b><?= e($c['nama_cabang']) ?></b> <span class="text-xs text-ink-400"><?= e($c['kode_cabang']) ?></span>
            <div class="text-xs text-ink-500 mt-1"><?= e($c['alamat'] ?: '-') ?></div>
          </td>
          <td data-label="Jam" class="nw"><?= $c['jam_buka'] && $c['jam_tutup'] ? e(jam($c['jam_buka'])) . '-' . e(jam($c['jam_tutup'])) : '-' ?></td>
          <td data-label="Admin" class="nw"><?= (int)$c['n_admin'] ?></td>
          <td data-label="Transaksi" class="nw"><?= (int)$c['n_tx'] ?></td>
          <td data-label="Status" class="nw"><span class="pill <?= $c['status'] === 'aktif' ? 'st-aktif' : 'st-nonaktif' ?>"><?= e(ucfirst($c['status'])) ?></span></td>
          <td data-label="Aksi">
            <div class="flex flex-wrap gap-2 md:flex-nowrap">
              <a class="btn btn-soft text-xs" href="<?= e(url('kelola_cabang', ['edit' => $c['id_cabang']])) ?>">Ubah</a>
              <a class="btn btn-soft text-xs" href="<?= e(url('dashboard', ['cabang' => $c['id_cabang']])) ?>">Detail</a>
              <?php status_toggle_form('toggle_cabang', $c['id_cabang'], $c['status']); ?>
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
