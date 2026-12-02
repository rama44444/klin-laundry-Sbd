<?php
// Halaman login staf (admin cabang & owner).

$belum_ada_owner = (int)db_value("SELECT COUNT(*) FROM users WHERE role = 'super_admin'") === 0;

auth_card('Login Staf', 'Khusus admin cabang dan owner.', function () use ($belum_ada_owner) { ?>
  <form method="post" class="space-y-4" autocomplete="on">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="login">
    <label class="block text-sm font-semibold">Email<input class="field mt-1" type="email" name="email" required maxlength="150" autocomplete="username" autofocus></label>
    <label class="block text-sm font-semibold">Kata sandi<input class="field mt-1" type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary w-full">Masuk</button>
  </form>
  <?php if ($belum_ada_owner): ?>
    <p class="text-sm mt-5 rounded bg-amber-50 border border-amber-200 text-amber-900 p-3">Belum ada akun owner. <a class="font-bold underline" href="?p=setup">Buat akun owner pertama</a>.</p>
  <?php endif;
});
