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
- Frontend: semua halaman memakai Vue.js 3 rilis terbaru + Inertia (`Inertia::render`), Composition API `<script setup>`, komponen di `resources/js/Pages|Layouts|Components`. Jangan membuat halaman Blade baru. `v-html` hanya untuk HTML yang sudah disanitasi/di-escape server.
