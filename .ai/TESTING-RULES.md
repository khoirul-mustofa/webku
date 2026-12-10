# Testing Rules

- Uji perilaku, bukan detail implementasi yang rapuh.
- Bug fix harus memiliki regression test bila layak.
- Uji validasi gagal, authorization gagal, empty state, dan error state.
- Payment: uji webhook valid/invalid, duplikat, retry, out-of-order, amount/currency mismatch, dan replay.
- Database: uji migration dari kondisi yang didukung dan rollback bila relevan.
- Jangan mock semua lapisan sehingga integrasi penting tidak pernah diuji.
- Catat test yang tidak dijalankan beserta alasannya.
