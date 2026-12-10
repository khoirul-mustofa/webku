# 06 — Security Plan

## Prioritas
1. Authentication, password/session security, MFA admin bila tersedia.
2. Server-side authorization dan role/permission.
3. Input validation, output encoding, SQL/command injection prevention.
4. CSRF, XSS, SSRF, upload security, rate limiting.
5. Secret management, secure configuration, dependency updates.
6. Payment webhook verification, idempotency, auditability.
7. Logging, alerting, backup, incident response.

## Minimum controls
- Least privilege dan deny by default.
- TLS untuk koneksi publik.
- Secret tidak disimpan dalam Git.
- Admin routes dilindungi di backend.
- Audit perubahan penting.
- Backup terenkripsi dan uji restore berkala.
- Staging terpisah dari production.
- Security review untuk perubahan auth, payment, license, dan upload.

## Incident
Isolasi dampak, rotasi secret yang terpapar, simpan bukti relevan, nilai data terdampak, pulihkan layanan, dan dokumentasikan tindakan. Jangan melakukan penghapusan bukti/log.
