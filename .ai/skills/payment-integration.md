# Skill: Payment Integration

Baca `docs/09-XENDIT-PAYMENT-FLOW.md`. Backend membuat transaksi dan menentukan nominal dari database. Simpan external reference unik. Verifikasi webhook sesuai mekanisme resmi provider. Proses callback idempotent dan tahan retry/out-of-order. Validasi amount, currency, reference, status, dan merchant context. Jangan percaya redirect frontend. Catat audit trail tanpa secret. Uji mismatch, duplikasi, replay, timeout, dan reconciliation.
