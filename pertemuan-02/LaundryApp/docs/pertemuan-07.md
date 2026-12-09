# Pertemuan 7 — Keamanan, Audit, Komplain, Pengujian
- `config/permissions.php` + Gate/Policy (`OrderPolicy`, `ComplaintPolicy`); route dilindungi `can:<izin>`.
- `audit_logs` + `AuditLogger`: harga, diskon, pembatalan, pembayaran, status penting, cetak ulang nota, kas, pengguna, komplain.
- Komplain: foto opsional (validasi MIME & maks 2 MB, disimpan di disk privat, dibuka lewat route berotorisasi).
- Manajemen pengguna (owner): role, cabang, aktif/nonaktif. Login user nonaktif ditolak di form login.
- Backup/restore: `php artisan db:backup`, `php artisan db:restore` (lihat `docs/BACKUP-RESTORE.md`).
- Uji: `SecurityTest` dan seluruh test lain.
