# 08 — Performance & Scalability

## Frontend
Optimasi image, font, CSS/JS, lazy loading yang tepat, caching asset, dan minimalkan layout shift. Halaman Vue di-code-split per halaman (`import.meta.glob` di `resources/js/app.js`); kirim props seperlunya (lewat Resource/array terpilih, bukan model utuh) dan pertimbangkan deferred props Inertia untuk data yang tidak kritis bagi SEO.

## Backend/database
Pagination, query profiling, index berbasis workload, hindari N+1, batasi payload, dan pindahkan pekerjaan berat ke queue bila sesuai.

## Cache
Tetapkan cache key, TTL, invalidation, dan batas data sensitif. Jangan menggunakan cache sebagai sumber kebenaran transaksi.

## Operasional
Gunakan metrik latency, error rate, throughput, resource saturation, queue lag, dan database health. Tetapkan target/SLO setelah baseline terukur. Jangan mengklaim kapasitas traffic tanpa load test.
