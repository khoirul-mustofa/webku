# 02 — Technical Architecture

## Prinsip
- Ikuti stack yang sudah ada di repository. Jika repository masih kosong, buat ADR sebelum mengunci pilihan teknologi.
- Pisahkan domain content, identity, catalog, order, payment, license, dan administration.
- Backend menjadi sumber kebenaran untuk harga, order, payment, dan license.
- Gunakan relational database untuk data transaksional; cache/queue hanya sesuai kebutuhan terukur.
- Sediakan observability, backup, staging, dan prosedur rollback.

## Arsitektur logis
Client/browser → web/API application → domain services → database.
Integrasi eksternal (Xendit, email, storage) berada di boundary yang jelas. Webhook masuk melalui endpoint khusus, diverifikasi, lalu diproses secara idempotent.

## Skalabilitas
Mulai dari arsitektur sederhana yang dapat diukur. Pertimbangkan CDN, object storage, queue, cache, read optimization, dan horizontal scaling berdasarkan metrik, bukan asumsi.

## Keputusan
Catat pilihan stack, auth, database, queue, cache, hosting, storage, dan observability di ADR. Status pilihan yang belum disetujui adalah `Proposed`, bukan keputusan final.
