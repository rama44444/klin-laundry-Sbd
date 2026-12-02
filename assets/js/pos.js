// Form transaksi baru (admin cabang):
//  - menambah/menghapus baris layanan
//  - menghitung total dan estimasi selesai secara langsung
//  - menampilkan isian pelanggan baru
// Harga dan estimasi dibaca dari atribut data-price dan data-days pada <option> layanan.
// Perhitungan resmi dilakukan di server (actions/transaksi.php); skrip ini hanya untuk tampilan.

const MAKS_BARIS = 15;

const daftarBaris = document.getElementById('lines');
const cetakanBaris = document.getElementById('lineTpl');
const tampilTotal = document.getElementById('totalPreview');
const tampilEstimasi = document.getElementById('estimatePreview');

// Menghitung total harga dan estimasi hari terlama dari semua baris layanan
function hitungTotal() {
  let total = 0;
  let hariTerlama = 0;

  daftarBaris.querySelectorAll('.line').forEach(function (baris) {
    const layanan = baris.querySelector('select').selectedOptions[0];
    const berat = parseFloat(baris.querySelector('input').value || 0);

    if (layanan && layanan.value && berat > 0) {
      total += Math.round(parseFloat(layanan.dataset.price) * berat * 100) / 100;
      hariTerlama = Math.max(hariTerlama, parseInt(layanan.dataset.days || 0));
    }
  });

  tampilTotal.textContent = 'Rp ' + Math.round(total).toLocaleString('id-ID');
  tampilEstimasi.textContent = hariTerlama ? 'Estimasi selesai ' + hariTerlama + ' hari' : '';
}

// Menambah satu baris layanan dengan menyalin cetakan <template>
function tambahBaris() {
  daftarBaris.appendChild(cetakanBaris.content.firstElementChild.cloneNode(true));
  hitungTotal();
}

document.getElementById('addLine').addEventListener('click', function () {
  if (daftarBaris.children.length < MAKS_BARIS) tambahBaris();
});

// Hitung ulang setiap kali layanan atau berat diubah
daftarBaris.addEventListener('input', hitungTotal);
daftarBaris.addEventListener('change', hitungTotal);

// Tombol "Hapus" pada baris (minimal harus tersisa 1 baris)
daftarBaris.addEventListener('click', function (event) {
  const tombolHapus = event.target.closest('.rm');
  if (tombolHapus && daftarBaris.children.length > 1) {
    tombolHapus.closest('.line').remove();
    hitungTotal();
  }
});

// Memilih "+ Pelanggan baru" menampilkan isian nama, nomor HP, dan alamat
const pilihPelanggan = document.getElementById('custSel');
const kotakPelangganBaru = document.getElementById('newCust');

pilihPelanggan.addEventListener('change', function () {
  const pelangganBaru = pilihPelanggan.value === 'baru';
  kotakPelangganBaru.classList.toggle('hidden', !pelangganBaru);

  // Nama dan nomor HP wajib diisi untuk pelanggan baru (alamat boleh kosong)
  kotakPelangganBaru.querySelectorAll('input').forEach(function (isian, urutan) {
    isian.required = pelangganBaru && urutan < 2;
  });
});

// Mulai dengan satu baris layanan
tambahBaris();
