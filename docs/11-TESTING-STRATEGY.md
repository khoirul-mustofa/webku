# 11 — Testing Strategy

## Lapisan
Unit, integration, API/contract, end-to-end, security, accessibility, performance/load, dan smoke test.

## Area berisiko tinggi
Authentication/authorization, order lifecycle, Xendit webhook, license issuance/activation, admin actions, migrations, upload.

## Gate sebelum release
- Lint/format dan build lulus.
- Test relevan lulus.
- Tidak ada secret dalam diff.
- Migration ditinjau dan diuji.
- Acceptance criteria terpenuhi.
- Dokumentasi dan release notes diperbarui.
- Rollback/mitigasi diketahui.

Catat hasil aktual; jangan menyatakan lulus jika tidak dijalankan.
