# Coding Standards

- Ikuti formatter, linter, naming, dan struktur yang sudah dipakai repository.
- Hindari duplikasi; abstraksi hanya bila mengurangi kompleksitas nyata.
- Pisahkan controller/handler dari business logic dan akses data.
- Validasi input di server dan gunakan parameterized query/ORM aman.
- Gunakan tipe eksplisit dan error handling yang konsisten.
- Jangan membocorkan stack trace, query, credential, atau data pribadi ke client.
- Gunakan pagination dan batas ukuran request/list.
- Buat operasi penting atomik dan aman terhadap retry.
- Tambahkan test pada perilaku baru dan bug yang diperbaiki.
- Jangan melakukan refactor unrelated dalam task fitur.
