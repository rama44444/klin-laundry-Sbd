<?php
// Komponen tampilan kecil: label status, logo, kartu statistik, dan kartu cabang.

// Label warna untuk status laundry (proses / selesai / diambil)
function pill_status($status) {
  $kelas = in_array($status, ['proses', 'selesai', 'diambil'], true) ? 'st-' . $status : 'st-diambil';
  return '<span class="pill ' . $kelas . '">' . e(ucfirst($status)) . '</span>';
}

// Label warna untuk status pembayaran (lunas / belum lunas)
function pill_bayar($status) {
  return '<span class="pill ' . ($status === 'lunas' ? 'st-lunas' : 'st-belum') . '">' . e(ucfirst($status)) . '</span>';
}

function logo($sub = '', $gelap = false) {
  $warna_kotak = $gelap ? '#e0734a' : '#1f5f5b';
  $warna_ombak = $gelap ? '#fff' : '#f2b49c';
  $kelas_nama = $gelap ? 'text-white' : 'text-ink-900';
  $kelas_sub = $gelap ? 'text-[#a9cbc6]' : 'text-ink-500';
  $kelas_os = $gelap ? 'text-[#e0a58b]' : 'text-[#b5401f]';

  $ikon = '<svg class="shrink-0" width="36" height="36" viewBox="0 0 32 32" aria-hidden="true">'
        . '<rect width="32" height="32" rx="6" fill="' . $warna_kotak . '"/>'
        . '<circle cx="16" cy="16" r="9" fill="none" stroke="#fff" stroke-width="2"/>'
        . '<path d="M8.6 17.2c2.2-2.5 4.3 2.5 7.4 0s5.2 2.5 7.4 0" fill="none" stroke="' . $warna_ombak . '" stroke-width="2" stroke-linecap="round"/>'
        . '</svg>';

  return '<span class="flex items-center gap-3">' . $ikon . '<span class="leading-tight">'
       . '<span class="display block text-[17px] font-semibold ' . $kelas_nama . '">Klin Laundry '
       . '<span class="text-[10px] align-middle font-semibold tracking-widest ' . $kelas_os . '">OS</span></span>'
       . ($sub ? '<span class="hidden sm:block text-xs mt-0.5 ' . $kelas_sub . '">' . e($sub) . '</span>' : '')
       . '</span></span>';
}

// Kartu angka statistik. $warna: 'brand', 'amber', 'green', 'rust', atau kosong (abu-abu).
function stat_card($label, $nilai, $warna = '', $keterangan = '') { ?>
<div class="stat <?= $warna ? 'k-' . e($warna) : '' ?>">
  <div class="stat-l"><i></i><span class="min-w-0"><?= e($label) ?></span></div>
  <div class="stat-v"><?= e($nilai) ?></div>
  <?php if ($keterangan): ?><div class="stat-h"><?= e($keterangan) ?></div><?php endif; ?>
</div>
<?php }

// Sama seperti stat_card, tetapi bisa diklik menuju halaman rincian.
function stat_link($href, $label, $nilai, $warna = '', $keterangan = '') { ?>
<a class="stat-link" href="<?= e($href) ?>" aria-label="<?= e($label . ': ' . $nilai . '. Lihat rincian') ?>"><?php stat_card($label, $nilai, $warna, $keterangan); ?></a>
<?php }

// Satu baris cabang di halaman beranda
function branch_card($b) { ?>
<a href="<?= e(url('cabang', ['id' => $b['id_cabang']])) ?>" class="brow">
  <div><span class="code-tag"><?= e($b['kode_cabang']) ?></span></div>
  <div class="min-w-0">
    <div class="display text-lg font-semibold break-words"><?= e($b['nama_cabang']) ?></div>
    <p class="text-sm text-ink-500 break-words"><?= e($b['alamat'] ?: 'Alamat belum tersedia') ?></p>
  </div>
  <div class="text-sm">
    <span class="eyebrow block md:hidden">Jam buka</span>
    <?= $b['jam_buka'] && $b['jam_tutup'] ? e(jam($b['jam_buka'])) . ' – ' . e(jam($b['jam_tutup'])) . ' WIB' : '<span class="text-ink-400">Jam belum tersedia</span>' ?>
  </div>
  <div class="text-sm">
    <span class="eyebrow block md:hidden">Kontak</span>
    <?= $b['no_hp'] ? e($b['no_hp']) : '<span class="text-ink-400">Kontak belum tersedia</span>' ?>
  </div>
  <span class="go mt-2 text-sm font-semibold md:mt-0">Lihat detail &amp; harga &rarr;</span>
</a>
<?php }
