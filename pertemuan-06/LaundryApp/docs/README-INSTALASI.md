# Laundry App — Versi Blade + Livewire + Bootstrap (Pertemuan 1–8, sudah diuji)

Stack: **Laravel 13 · Blade · Livewire 4 · Bootstrap 5 · MySQL · Breeze (autentikasi)**.
Seluruh test (116 test, 596 assertion) lulus, dan alur login → halaman Livewire → pembaruan komponen (HTTP) sudah dicoba lewat server sungguhan.

## Cara pasang
1. **Tutup** `php artisan serve`. Nyalakan Laragon (**Start All**) agar MySQL aktif.
2. Ekstrak `LaundryApp-livewire.zip` ke `C:\laragon\www\LaundryApp` dan pilih **Replace / Timpa semua**.
3. Jalankan skrip pembersih file lama (menghapus berkas versi Tailwind yang sudah tidak dipakai):
   ```
   powershell -ExecutionPolicy Bypass -File HAPUS-FILE-LAMA.ps1
   ```
4. Pasang Livewire (butuh internet, sekali saja):
   ```
   composer require livewire/livewire
   ```
5. Buat ulang database dan jalankan:
   ```
   php artisan migrate:fresh --seed
   php artisan serve
   ```
6. Buka http://127.0.0.1:8000 dan login `owner@laundry.test` / `password`.

Opsional: `php artisan test`. Tampilan Bootstrap sudah dibangun di `public/build`, sehingga `npm install` dan `npm run build` hanya diperlukan bila Anda mengubah file di `resources/sass` atau `resources/js`.

## Arsitektur: full Livewire
**Sebagian besar halaman adalah komponen Livewire** (`app/Livewire`): pelanggan, master data (cabang, kategori, layanan, harga cabang,
metode bayar), order/POS, detail order, produksi, pembayaran, sesi kas, komplain (dengan unggah foto), pengguna, dan audit log.
Sesuai modul, **dashboard, laporan, dan papan produksi memakai Controller + Service + Blade** (`DashboardController`, `ReportController`, `ProductionController`).
Controller hanya dipakai untuk hal yang bukan halaman: ganti cabang, simpan order (`POST /orders`) dan nota cetak (`orders/{id}/print`), foto komplain privat, ekspor CSV,
serta login/logout bawaan Breeze (halaman login memakai Blade + Bootstrap).
Bisnis logika tetap di `app/Actions` dan `app/Services`, sehingga komponen tipis dan mudah diuji (`Livewire::test(...)`).
Setiap aksi Livewire memeriksa izin (Gate/Policy) dan cabang aktif di server pada setiap klik, bukan hanya saat halaman dibuka.

## Peta fitur per pertemuan
| P | Fitur | File utama |
|---|-------|-----------|
| 1 | Auth, role, cabang, branch scope | `BranchContext`, `SetActiveBranch`, `User` |
| 2 | Master data (cabang, kategori, layanan, harga cabang, metode bayar), pelanggan | `PricingService`, `BranchManagement/ServiceCategory/Service/BranchPrice/PaymentMethod/CustomerController` |
| 3 | Order/POS, snapshot harga, nomor nota, nota 58mm | `OrderController`, `Actions/Orders/CreateOrder`, `OrderNumberGenerator`, `orders/print` |
| 4 | Produksi, status item, QC, siap diambil, penyerahan | `ItemStatusService`, `ProductionController`, `HandoverOrder` |
| 5 | Pembayaran (DP/pelunasan), idempotensi, sesi kas | `RecordPayment`, `CashSessionService` |
| 6 | Dashboard cabang/owner, laporan, ekspor CSV | `ReportService`, `ReportController`, `DashboardController` |
| 7 | Policy/Gate, audit log, komplain, user, backup, test | `config/permissions.php`, `AuditLogger`, `ComplaintController`, `db:backup` |
| 8 | Staging, UAT, dokumentasi | `docs/UAT.md`, `docs/DEPLOYMENT.md`, `docs/ERD.md` |

## Keputusan desain (dari perbandingan Modul, Blueprint, dan Analisis)
- Nama tabel/kolom bahasa Inggris (mengikuti Modul dan Blueprint).
- Uang = integer rupiah (`unsignedBigInteger`); kuantitas `decimal(12,3)`.
- Nomor nota `LDR-{KODE CABANG}-{YYYYMMDD}-{6 digit}` per cabang per hari, memakai `order_sequences` + `lockForUpdate` di `OrderNumberGenerator` (bukan `COUNT(*)+1`).
- Status item mengikuti Modul: received, washing, drying, ironing, finishing, quality_check, ready, problem.
- Harga pusat = `services.base_price`; harga cabang (`branch_service_prices`) menimpa selama periode efektif.
  Baris harga cabang berstatus **nonaktif** berarti layanan *tidak ditawarkan* di cabang itu.
- Blade + Livewire + Bootstrap (sesuai modul); API/Sanctum (Blueprint) tidak termasuk MVP.
- Cabang ketiga **Balikpapan (BPN)**, role **keuangan**, dan akun `admin.bpn` sudah ditambahkan (penugasan Pertemuan 1).
- Pembatalan order yang sudah ada pembayaran ditolak (refund termasuk pengembangan lanjutan).
- Aturan "sepatu/karpet wajib foto kondisi awal" (Analisis) belum diwajibkan karena tidak ada di Modul MVP; mudah ditambahkan di `CreateOrder`.

## Git
Pertemuan saling bergantung (permission, audit log), sehingga paket ini paling mudah di-commit sekaligus:
```
git checkout -b pertemuan-02-08
git add .
git commit -m "P02-P08: master data, order, produksi, pembayaran, laporan, keamanan, UAT"
git checkout main
git merge pertemuan-02-08
```
Jika dosen meminta commit per pertemuan, pecah dengan `git add <folder/file>` sesuai tabel di atas.
