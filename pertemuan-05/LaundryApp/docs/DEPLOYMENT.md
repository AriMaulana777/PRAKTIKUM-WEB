# Deployment Staging (Pertemuan 8)

## Persiapan
- [ ] `.env`: `APP_ENV=staging`, `APP_DEBUG=false`, `APP_URL` benar, `APP_KEY` terisi (`php artisan key:generate`), `APP_TIMEZONE=Asia/Makassar`.
- [ ] Database staging dibuat; user DB berhak minimum (SELECT/INSERT/UPDATE/DELETE/CREATE/ALTER/INDEX pada DB itu saja), bukan `root`.
- [ ] `composer install --no-dev --optimize-autoloader` dan `npm ci && npm run build`.
- [ ] Folder `storage` dan `bootstrap/cache` dapat ditulis web server.

## Jalankan
```
php artisan migrate:fresh --seed     # hanya untuk staging/demo!
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
Foto komplain disimpan privat (`storage/app/private`), **tidak** memerlukan `storage:link`.

## Setelah deploy
- [ ] Ganti password semua akun demo bila staging dapat diakses publik.
- [ ] Uji cetak nota 58mm dan 80mm: tidak terpotong, karakter Indonesia benar, margin printer sesuai.
- [ ] Jalankan `php artisan test` di lingkungan pengembangan sebelum deploy.
- [ ] Jalankan uji backup/restore (`docs/BACKUP-RESTORE.md`).
