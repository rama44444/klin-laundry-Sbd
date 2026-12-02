<?php
// Halaman pembuatan akun owner pertama (hanya muncul selama belum ada owner).

if ((int)db_value("SELECT COUNT(*) FROM users WHERE role = 'super_admin'") > 0) {
  fail(403, 'Akun owner sudah dibuat. Gunakan halaman Login Staf.');
}

auth_card('Buat akun owner', 'Hanya tersedia sekali, selama belum ada owner.', function () { ?>
  <form method="post" class="space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="setup">
    <label class="block text-sm font-semibold">Nama<input class="field mt-1" name="nama" required maxlength="100"></label>
    <label class="block text-sm font-semibold">Email<input class="field mt-1" type="email" name="email" required maxlength="150" autocomplete="username"></label>
    <label class="block text-sm font-semibold">Kata sandi (min. 8 karakter)<input class="field mt-1" type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label class="block text-sm font-semibold">Ulangi kata sandi<input class="field mt-1" type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
    <button class="btn btn-primary w-full">Buat akun owner</button>
  </form>
<?php });
