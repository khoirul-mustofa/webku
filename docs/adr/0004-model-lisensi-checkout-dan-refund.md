# 0004: Model lisensi, akun pembeli, dan refund

- Status: **Accepted** (pemilik produk, 2026-12-11, menjawab pertanyaan RTD-001). Implementasi bertahap: akun pelanggan RTD-042, order dan payment RTD-043, penerbitan lisensi RTD-044, refund manual RTD-045; aktivasi menyusul.
- Tanggal / owner: 2026-12-11 / Claude Code (dicatat untuk Khoirul Mustofa)

## Context
PRD (`docs/01`) melarang mengasumsikan model lisensi, refund, guest checkout, dan aturan aktivasi sebelum diputuskan pemilik produk. Keputusan ini dibutuhkan sebelum akun pelanggan, checkout Xendit, dan penerbitan lisensi dibangun.

## Decision
1. **Model lisensi: sekali bayar + update 1 tahun.** Lisensi berlaku selamanya untuk versi yang dibeli; pembeli berhak atas update selama 1 tahun sejak pembelian. Setelah itu update bisa diperpanjang (harga dan alur perpanjangan diputuskan saat fitur dibangun).
2. **Batas aktivasi ditentukan per produk.** Admin mengisi batas aktivasi (perangkat/domain) di setiap produk; nilai kosong berarti tanpa batas.
3. **Pembeli wajib punya akun** yang emailnya sudah terverifikasi sebelum checkout. Tidak ada guest checkout. Riwayat order dan lisensi ada di halaman akun pembeli.
4. **Refund manual dalam 7 hari** sejak pembayaran. Pembeli mengajukan, admin memproses refund di Xendit, dan sistem mencabut lisensi terkait.

Belum diputuskan (tetap `Proposed` sampai dikonfirmasi): pajak (sementara harga dianggap final, tanpa PPN terpisah), mata uang (sementara hanya IDR, sesuai kolom `products.currency`), dan metode pembayaran yang diaktifkan di Xendit.

## Alternatives considered
- Sekali bayar seumur hidup: paling sederhana, tetapi tanpa pendapatan berulang.
- Berlangganan tahunan: butuh alur perpanjangan otomatis dan pengingat sejak awal.
- Guest checkout: konversi lebih tinggi, tetapi menambah alur klaim lisensi dan penggabungan akun.
- Tanpa refund atau refund 14 hari.

## Consequences
- Akun pelanggan memakai tabel `users` yang sama dengan staf (`role = null`), registrasi dan verifikasi email Fortify diaktifkan (RTD-042).
- Produk nantinya butuh kolom batas aktivasi; lisensi butuh tanggal akhir masa update dan status dicabut.
- Order butuh status `refunded` dan jejak audit refund; refund tidak otomatis dari sisi pembeli.
