# 0007: Obfuscation file penjaga lisensi Web School

- Status: **Accepted** (pemilik produk, 2026-12-12: "yasudah tidak apa gunakan Obfuscation"; tool terpasang dan paket 3.0.1 diuji). Task RTD-070
- Tanggal / owner: 2026-12-12 / Claude Code

## Context
Web School dijual untuk dipasang sendiri (ADR 0006), jadi pembeli memegang seluruh kode PHP. Token lisensi tidak bisa dipalsukan (RS256), tetapi pemeriksaannya ada di kode pembeli: siapa pun yang paham PHP bisa mengedit `LicenseService` agar selalu menjawab "Pro aktif". Enkripsi sungguhan (ionCube, SourceGuardian) berbayar dan butuh loader di hosting. Pemilik produk memilih opsi gratis.

## Decision
- Paket rilis (`scripts/build-release.sh` di repo `web-school`) meng-obfuscate **hanya file penjaga lisensi**: `app/Services/LicenseService.php`, `app/Http/Middleware/VerifyLicense.php`, `app/Http/Middleware/LockAdminWithoutLicense.php`. Seluruh aplikasi tidak di-obfuscate karena Laravel bergantung pada nama class, method, properti, dan kolom yang tidak boleh berubah.
- Tool: **YAK Pro - Po** 3.x (MIT, https://github.com/pk-fr/yakpro-po) dengan PHP-Parser 5.x (BSD-3-Clause, sudah dipakai Laravel sebagai paket dev). Tool dipasang di mesin build, **bukan** dependency aplikasi, dan tidak ikut ke paket pembeli.
- Konfigurasi: nama class, method publik, properti, konstanta class, dan namespace **tidak** diacak (dipanggil Laravel dan kode lain); yang diacak nama variabel lokal, method/fungsi privat bila aman, komentar dihapus, dan urutan statement diacak. String literal **tidak** diacak, karena penanda watermark `__RAKITIDE_LICENSE__` harus tetap bisa ditemukan dan diganti RakitIde saat unduhan.
- Build gagal bila tool tidak ditemukan (tidak ada paket tanpa obfuscation yang lolos diam-diam). Kode di git tetap terbaca; hanya isi ZIP yang diacak.
- Paket hasil build diuji (aktivasi Lite/Pro ke RakitIde lokal dan `php -l`) sebelum diunggah.

## Consequences
- Mengedit pemeriksaan lisensi jauh lebih sulit dan lama, tetapi tidak mustahil: obfuscation menghambat, bukan mencegah. Watermark dan EULA (RTD-066) tetap jalur utama bila terjadi pembajakan.
- File yang diacak sedikit lebih lambat (pemeriksaan lisensi hanya sekali per request dan hasilnya di-cache).
- Debugging laporan error pembeli di file tersebut lebih sulit; rujuk ke kode di git dengan versi yang sama.
- Pilihan berikutnya bila pembajakan terbukti terjadi: ionCube untuk file yang sama, atau memindahkan fitur Pro tertentu ke server RakitIde.
