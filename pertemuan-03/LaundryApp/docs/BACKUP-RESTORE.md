# Uji Backup dan Restore (Pertemuan 7)

1. Backup database aktif:
   ```
   php artisan db:backup
   ```
   Di Laragon (Windows) bila `mysqldump` tidak ada di PATH:
   ```
   php artisan db:backup --binary="C:\laragon\bin\mysql\mysql-8.x\bin\mysqldump.exe"
   ```
   Hasil: `storage/app/backups/laundry_app_YYYYMMDD_HHMMSS.sql`.
2. Buat database staging kosong:
   ```sql
   CREATE DATABASE laundry_staging CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Restore ke staging:
   ```
   php artisan db:restore storage/app/backups/laundry_app_XXXX.sql laundry_staging --binary="...\mysql.exe"
   ```
4. Verifikasi: bandingkan jumlah baris tabel utama di `laundry_app` dan `laundry_staging`
   ```sql
   SELECT (SELECT COUNT(*) FROM orders) o, (SELECT COUNT(*) FROM payments) p, (SELECT COUNT(*) FROM users) u;
   ```
   Arahkan `.env` staging ke `laundry_staging`, login, dan cek data order.
5. Catat hasil (tanggal, ukuran file, hasil verifikasi) di laporan UAT.
