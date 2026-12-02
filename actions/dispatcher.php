<?php
// Penghubung aksi form (POST): memeriksa hak akses berdasarkan role, memanggil fungsi act_* yang sesuai,
// lalu mengarahkan kembali ke halaman asal. Hasil proses disampaikan melalui flash().

function handle_action($aksi, $user) {
  $aksi_admin = ['add_customer', 'add_transaction', 'set_status', 'pay'];
  $aksi_owner = ['save_cabang', 'toggle_cabang', 'save_admin', 'toggle_admin', 'save_layanan', 'toggle_layanan', 'assign_customer'];

  if (in_array($aksi, $aksi_admin, true)) {
    if ($user['role'] !== 'admin') fail(403, 'Aksi operasional cabang hanya untuk akun admin cabang.');
  } elseif (in_array($aksi, $aksi_owner, true)) {
    if (!is_owner($user)) fail(403, 'Aksi ini hanya untuk owner.');
  } else {
    fail(400, 'Aksi tidak dikenal.');
  }

  $kembali = '?p=home'; // halaman tujuan setelah aksi selesai
  try {
    switch ($aksi) {
      // --- admin cabang ---
      case 'add_customer':
        $kembali = url('pelanggan');
        act_add_customer($user);
        break;
      case 'add_transaction':
        $kembali = url('transaksi');
        act_add_transaction($user);
        break;
      case 'set_status':
        $kembali = url('transaksi');
        act_set_status($user);
        break;
      case 'pay':
        $kembali = url(in_array($_POST['back'] ?? '', ['transaksi', 'pembayaran'], true) ? $_POST['back'] : 'pembayaran');
        act_pay($user);
        break;

      // --- owner ---
      case 'save_cabang':
        $kembali = url('kelola_cabang');
        act_save_cabang();
        break;
      case 'toggle_cabang':
        $kembali = url('kelola_cabang');
        act_toggle_cabang();
        break;
      case 'save_admin':
        $kembali = url('kelola_admin');
        act_save_admin();
        break;
      case 'toggle_admin':
        $kembali = url('kelola_admin');
        act_toggle_admin();
        break;
      case 'save_layanan':
        $kembali = url('kelola_layanan');
        act_save_layanan();
        break;
      case 'toggle_layanan':
        $kembali = url('kelola_layanan');
        act_toggle_layanan();
        break;
      case 'assign_customer':
        $kembali = url('pelanggan');
        act_assign_customer();
        break;
    }
  } catch (UserError $x) {
    flash($x->getMessage(), 'err');
  } catch (PDOException $x) {
    // SQLSTATE 23000: pelanggaran constraint (UNIQUE / FOREIGN KEY)
    if ($x->getCode() === '23000') flash('Data bentrok dengan data yang sudah ada (duplikat atau masih dipakai data lain).', 'err');
    else throw $x;
  }
  go($kembali);
}
