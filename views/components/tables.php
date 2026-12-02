<?php
// Komponen tabel: daftar harga dan daftar transaksi.

function price_table($layanan) { ?>
<div class="card table-wrap">
  <table class="w-full">
    <thead><tr><th>Layanan</th><th>Harga</th><th>Estimasi</th></tr></thead>
    <tbody>
    <?php foreach ($layanan as $s): ?>
      <tr>
        <td class="font-semibold break-words"><?= e($s['nama_layanan']) ?></td>
        <td class="display text-lg font-semibold text-ink-900 nw"><?= rupiah($s['harga_per_kg']) ?> <span class="text-xs font-medium text-ink-500">/ kg</span></td>
        <td class="nw"><?= $s['estimasi_hari'] ? e($s['estimasi_hari']) . ' hari' : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$layanan): ?><tr class="empty-row"><td colspan="3">Daftar layanan belum tersedia.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php }

// Tabel transaksi. $dengan_aksi = true untuk admin cabang (ubah status, Nota, Lunasi); owner hanya melihat.
// $kembali = halaman tujuan setelah pelunasan.
function tx_table($daftar, $user, $dengan_aksi, $kembali = 'transaksi') {
  $owner = is_owner($user); ?>
<div class="table-wrap tw-stack">
  <table class="w-full rtable">
    <thead>
      <tr>
        <th>No. Nota</th><th>Pelanggan</th><?php if ($owner): ?><th>Cabang</th><?php endif; ?>
        <th>Tgl masuk</th><th>Status laundry</th><th>Total</th><th>Pembayaran</th><?php if ($dengan_aksi): ?><th>Aksi</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($daftar as $t): ?>
      <tr>
        <td data-label="No. Nota" class="nw"><a class="link num" href="<?= e(url('nota', ['id' => $t['id_transaksi']])) ?>"><?= e($t['kode_nota'] ?: '#' . $t['id_transaksi']) ?></a></td>
        <td data-label="Pelanggan"><?= e($t['nama_pelanggan']) ?></td>
        <?php if ($owner): ?><td data-label="Cabang"><?= e($t['nama_cabang'] ?: '-') ?></td><?php endif; ?>
        <td data-label="Tgl masuk" class="nw"><?= tgl($t['tgl_masuk']) ?></td>

        <td data-label="Status laundry" class="nw">
          <?php if ($dengan_aksi): ?>
            <!-- Admin: status diubah melalui pilihan, form dikirim otomatis -->
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="set_status">
              <input type="hidden" name="id" value="<?= e($t['id_transaksi']) ?>">
              <label class="sr-only" for="st<?= e($t['id_transaksi']) ?>">Status</label>
              <select id="st<?= e($t['id_transaksi']) ?>" class="field st-sel st-<?= e($t['status_laundry']) ?> text-xs py-2" name="status" onchange="this.form.submit()">
                <?php foreach (['proses' => 'Proses', 'selesai' => 'Selesai', 'diambil' => 'Diambil'] as $nilai => $label): ?>
                  <option value="<?= $nilai ?>" <?= $t['status_laundry'] === $nilai ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          <?php else: echo pill_status($t['status_laundry']); endif; ?>
        </td>

        <td data-label="Total" class="font-bold nw"><?= rupiah($t['total']) ?></td>
        <td data-label="Pembayaran" class="nw"><?= pill_bayar($t['status_bayar']) ?></td>

        <?php if ($dengan_aksi): ?>
        <td data-label="Aksi">
          <div class="flex flex-wrap gap-2 items-center md:flex-nowrap">
            <a class="btn btn-soft text-xs" href="<?= e(url('nota', ['id' => $t['id_transaksi']])) ?>">Nota</a>
            <?php if ($t['status_bayar'] !== 'lunas'): ?>
              <form method="post" class="flex flex-wrap gap-1 md:flex-nowrap" onsubmit="return confirm('Tandai transaksi ini lunas?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="pay">
                <input type="hidden" name="id" value="<?= e($t['id_transaksi']) ?>">
                <input type="hidden" name="back" value="<?= e($kembali) ?>">
                <label class="sr-only" for="mt<?= e($t['id_transaksi']) ?>">Metode</label>
                <select id="mt<?= e($t['id_transaksi']) ?>" name="metode" class="field text-xs py-2">
                  <option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="qris">QRIS</option>
                </select>
                <button class="btn btn-ok text-xs">Lunasi</button>
              </form>
            <?php endif; ?>
          </div>
        </td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr class="empty-row"><td colspan="9">Belum ada transaksi.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php }
