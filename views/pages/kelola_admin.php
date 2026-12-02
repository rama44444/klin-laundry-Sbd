<?php
// Pengelolaan akun admin dan penugasan cabangnya (owner).

// Data admin yang diubah (?edit=ID): users digabung dengan admin_cabang
$edit = db_row("SELECT u.id_user, u.nama, u.email, u.status_akun, ac.id_cabang
                FROM users u
                LEFT JOIN admin_cabang ac ON ac.id_user = u.id_user
                WHERE u.id_user = ? AND u.role = 'admin'", [id_ok($_GET['edit'] ?? '')]);

$semua_cabang = db_all('SELECT id_cabang, nama_cabang, status FROM cabang ORDER BY nama_cabang');

// Daftar admin beserta cabangnya (LEFT JOIN: admin yang belum ditugaskan tetap tampil)
$daftar = db_all("SELECT u.id_user, u.nama, u.email, u.status_akun, c.nama_cabang, c.status status_cabang
                  FROM users u
                  LEFT JOIN admin_cabang ac ON ac.id_user = u.id_user
                  LEFT JOIN cabang c ON c.id_cabang = ac.id_cabang
                  WHERE u.role = 'admin'
                  ORDER BY u.nama");
staff_start($u, 'kelola_admin', 'Kelola Admin', ''); ?>

<div class="mb-6">
  <h1 class="text-2xl sm:text-3xl font-semibold">Kelola admin &amp; penugasan cabang</h1>
  <p class="text-ink-500 text-sm mt-2">Setiap admin ditugaskan ke satu cabang dan hanya dapat mengakses data cabang itu.</p>
</div>

<div class="grid xl:grid-cols-3 gap-5">
<section class="card p-4 sm:p-5 md:max-w-xl xl:max-w-none self-start">
  <h2 class="font-bold mb-4"><?= $edit ? 'Ubah admin' : 'Tambah admin' ?></h2>
  <?php if (!$semua_cabang): ?>
    <p class="text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded p-3">Buat cabang terlebih dahulu.</p>
  <?php else: ?>
  <form method="post" class="space-y-3" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_admin">
    <input type="hidden" name="id" value="<?= $edit ? e($edit['id_user']) : '' ?>">
    <label class="block text-sm font-semibold">Nama<input class="field mt-1" name="nama" required maxlength="100" value="<?= e($edit['nama'] ?? '') ?>"></label>
    <label class="block text-sm font-semibold">Email (untuk login)<input class="field mt-1" type="email" name="email" required maxlength="150" value="<?= e($edit['email'] ?? '') ?>"></label>
    <label class="block text-sm font-semibold"><?= $edit ? 'Kata sandi baru (kosongkan jika tidak diubah)' : 'Kata sandi (min. 8 karakter)' ?><input class="field mt-1" type="password" name="password" minlength="8" autocomplete="new-password" <?= $edit ? '' : 'required' ?>></label>
    <label class="block text-sm font-semibold">Cabang
      <select class="field mt-1" name="id_cabang" required>
        <option value="">Pilih cabang</option>
        <?php foreach ($semua_cabang as $c): ?>
          <option value="<?= e($c['id_cabang']) ?>" <?= ($edit['id_cabang'] ?? '') === $c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?><?= $c['status'] === 'aktif' ? '' : ' (nonaktif)' ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label class="block text-sm font-semibold">Status akun<?= status_select('status_akun', $edit['status_akun'] ?? 'aktif') ?></label>
    <button class="btn btn-primary w-full">Simpan admin</button>
    <?php if ($edit): ?><a class="btn btn-soft w-full" href="<?= e(url('kelola_admin')) ?>">Batal</a><?php endif; ?>
  </form>
  <?php endif; ?>
</section>

<section class="card xl:col-span-2">
  <div class="table-wrap tw-stack">
    <table class="w-full rtable">
      <thead><tr><th>Admin</th><th>Cabang</th><th>Status akun</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($daftar as $a): ?>
        <tr>
          <td data-label="Admin"><b><?= e($a['nama']) ?></b><div class="text-xs text-ink-500"><?= e($a['email']) ?></div></td>
          <td data-label="Cabang">
            <?php if ($a['nama_cabang']): ?>
              <?= e($a['nama_cabang']) ?><?= $a['status_cabang'] === 'aktif' ? '' : ' <span class="text-xs text-rose-600">(nonaktif)</span>' ?>
            <?php else: ?>
              <span class="text-rose-600 text-sm">Belum ditugaskan</span>
            <?php endif; ?>
          </td>
          <td data-label="Status akun" class="nw"><span class="pill <?= $a['status_akun'] === 'aktif' ? 'st-aktif' : 'st-nonaktif' ?>"><?= e(ucfirst($a['status_akun'])) ?></span></td>
          <td data-label="Aksi">
            <div class="flex flex-wrap gap-2 md:flex-nowrap">
              <a class="btn btn-soft text-xs" href="<?= e(url('kelola_admin', ['edit' => $a['id_user']])) ?>">Ubah</a>
              <?php status_toggle_form('toggle_admin', $a['id_user'], $a['status_akun']); ?>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daftar): ?><tr class="empty-row"><td colspan="4">Belum ada akun admin.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
</div>

<?php staff_end();
