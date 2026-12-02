<?php
// Daftar pelanggan. Admin cabang bisa menambah pelanggan; owner bisa menetapkan cabang untuk pelanggan lama yang belum punya cabang.

$owner = is_owner($u);
$kata_kunci = trim((string)($_GET['q'] ?? ''));

// Syarat pencarian: cabang (kalau dipilih) dan kata kunci nama / nomor HP
$syarat = ''; $nilai = [];
if ($sc !== '') { $syarat .= ' AND p.id_cabang = ?'; $nilai[] = $sc; }
if ($kata_kunci !== '') { $syarat .= ' AND (p.nama_pelanggan LIKE ? OR p.no_hp LIKE ?)'; $nilai[] = "%$kata_kunci%"; $nilai[] = "%$kata_kunci%"; }

// jumlah_order = banyaknya transaksi tiap pelanggan (LEFT JOIN agar pelanggan tanpa transaksi tetap tampil)
$daftar = db_all("SELECT p.id_pelanggan, p.nama_pelanggan, p.no_hp, p.alamat, p.id_cabang, c.nama_cabang, COUNT(t.id_transaksi) jumlah_order
                  FROM pelanggan p
                  LEFT JOIN cabang c ON c.id_cabang = p.id_cabang
                  LEFT JOIN transaksi t ON t.id_pelanggan = p.id_pelanggan
                  WHERE 1=1" . $syarat . "
                  GROUP BY p.id_pelanggan, p.nama_pelanggan, p.no_hp, p.alamat, p.id_cabang, c.nama_cabang
                  ORDER BY p.id_pelanggan DESC
                  LIMIT 300", $nilai);
$semua_cabang = $owner ? db_all('SELECT id_cabang, nama_cabang FROM cabang ORDER BY nama_cabang') : [];

staff_start($u, 'pelanggan', 'Pelanggan', $sc); ?>

<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-semibold">Pelanggan</h1>
  <p class="text-ink-500 text-sm mt-2"><?= $owner ? 'Direktori pelanggan lintas cabang.' : 'Pelanggan cabang ' . e($u['nama_cabang']) . '.' ?></p>
</div>

<div class="grid xl:grid-cols-3 gap-5">
<?php if (!$owner): ?>
<section class="card p-4 sm:p-5 md:max-w-xl xl:max-w-none self-start">
  <h2 class="font-bold mb-4">Tambah pelanggan</h2>
  <form method="post" class="space-y-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_customer">
    <label class="block text-sm font-semibold">Nama lengkap<input class="field mt-1" name="nama" required maxlength="100"></label>
    <label class="block text-sm font-semibold">Nomor HP / WhatsApp<input class="field mt-1" name="no_hp" required maxlength="20" inputmode="tel" placeholder="08xxxxxxxxxx"></label>
    <label class="block text-sm font-semibold">Alamat (opsional)<textarea class="field mt-1" name="alamat" rows="3" maxlength="255"></textarea></label>
    <button class="btn btn-primary w-full">Simpan pelanggan</button>
  </form>
</section>
<?php endif; ?>

<section class="card <?= $owner ? 'xl:col-span-3' : 'xl:col-span-2' ?>">
  <div class="p-4 sm:p-5">
    <h2 class="font-bold">Daftar pelanggan <span class="text-ink-400 font-normal text-sm">(<?= count($daftar) ?>)</span></h2>
    <form method="get" class="flex gap-2 mt-3">
      <input type="hidden" name="p" value="pelanggan">
      <?php if ($owner && $sc !== ''): ?><input type="hidden" name="cabang" value="<?= e($sc) ?>"><?php endif; ?>
      <input class="field min-w-0 flex-1 text-sm sm:max-w-[280px] sm:flex-none" name="q" value="<?= e($kata_kunci) ?>" placeholder="Cari nama atau nomor HP" aria-label="Cari pelanggan">
      <button class="btn btn-soft text-sm">Cari</button>
    </form>
  </div>

  <div class="table-wrap tw-stack">
    <table class="w-full rtable">
      <thead>
        <tr><th>Nama</th><th>Nomor HP</th><th>Alamat</th><?php if ($owner): ?><th>Cabang</th><?php endif; ?><th>Order</th><th>Kontak</th></tr>
      </thead>
      <tbody>
      <?php foreach ($daftar as $c): ?>
        <tr>
          <td data-label="Nama" class="font-bold"><?= e($c['nama_pelanggan']) ?></td>
          <td data-label="Nomor HP" class="nw"><?= e($c['no_hp']) ?></td>
          <td data-label="Alamat"><?= e($c['alamat'] ?: '-') ?></td>
          <?php if ($owner): ?>
          <td data-label="Cabang">
            <?php if ($c['id_cabang']): echo e($c['nama_cabang']); else: ?>
              <!-- Pelanggan lama yang belum punya cabang: owner menetapkannya di sini -->
              <form method="post" class="flex flex-wrap gap-1 md:flex-nowrap">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="assign_customer">
                <input type="hidden" name="id_pelanggan" value="<?= e($c['id_pelanggan']) ?>">
                <select name="id_cabang" class="field text-xs py-2" aria-label="Tetapkan cabang" required>
                  <option value="">Belum ada cabang</option>
                  <?php foreach ($semua_cabang as $cb): ?><option value="<?= e($cb['id_cabang']) ?>"><?= e($cb['nama_cabang']) ?></option><?php endforeach; ?>
                </select>
                <button class="btn btn-soft text-xs">Tetapkan</button>
              </form>
            <?php endif; ?>
          </td>
          <?php endif; ?>
          <td data-label="Order" class="nw"><span class="code-tag"><?= (int)$c['jumlah_order'] ?>x</span></td>
          <td data-label="Kontak" class="nw"><a target="_blank" rel="noopener" class="btn btn-soft text-xs" href="https://wa.me/<?= e(preg_replace('/\D/', '', $c['no_hp'])) ?>">WhatsApp</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daftar): ?><tr class="empty-row"><td colspan="6">Belum ada pelanggan.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
</div>

<?php staff_end();
