# 08 — Performance & Scalability

## Frontend
Optimasi image, font, CSS/JS, lazy loading yang tepat, caching asset, dan minimalkan layout shift.

## Backend/database
Pagination, query profiling, index berbasis workload, hindari N+1, batasi payload, dan pindahkan pekerjaan berat ke queue bila sesuai.

## Cache
Tetapkan cache key, TTL, invalidation, dan batas data sensitif. Jangan menggunakan cache sebagai sumber kebenaran transaksi.

## Operasional
Gunakan metrik latency, error rate, throughput, resource saturation, queue lag, dan database health. Tetapkan target/SLO setelah baseline terukur. Jangan mengklaim kapasitas traffic tanpa load test.
