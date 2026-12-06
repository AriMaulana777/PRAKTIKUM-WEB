# Kesesuaian dengan Modul Praktikum Laundry (MVP 8 pertemuan)

Legenda: ✔ sesuai dan sudah diuji otomatis · ◐ sesuai, tetapi pembuktiannya manual/di luar kode · ✖ belum.

## 1. Modul MVP yang wajib selesai
| # | Modul | Status | Bukti |
|---|---|:-:|---|
| 1 | Login, role, user, cabang, branch scope | ✔ | `BranchScopeTest`, `BranchAccessMiddlewareTest`, `SecurityTest` |
| 2 | Master data: cabang, layanan, kategori layanan, harga cabang, metode bayar | ✔ | `MasterDataTest` |
| 3 | Pelanggan | ✔ | `MasterDataTest` (cari via HP, HP unik) |
| 4 | Order/POS: item, harga otomatis, snapshot, nomor nota, cetak nota | ✔ | `OrderTest` |
| 5 | Produksi: status item, histori, antrean, QC, siap diambil | ✔ | `ProductionTest`, `Unit/ItemStatusTest` |
| 6 | Pembayaran: tunai/transfer/QRIS, DP, pelunasan, status, sesi kas | ✔ | `PaymentTest`, `CashSessionTest` |
| 7 | Laporan: harian, per cabang, per layanan, per metode bayar, piutang | ✔ | `ReportScopeTest` |
| 8 | Dashboard owner dan dashboard cabang | ✔ | `SmokeTest`, `ReportScopeTest` |
| 9 | Audit log dasar | ✔ | `SecurityTest`, `OrderTest`, `PaymentTest` |
| 10 | Pengujian branch scope, order, pembayaran, dan UAT | ◐ | 96 test otomatis; form UAT siap (`docs/UAT.md`), hasilnya diisi saat UAT |

## 2. Stack yang disarankan
Laravel 13 ✔ · PHP 8.3+ ✔ · MySQL ✔ · Blade + **Livewire** + **Bootstrap** ✔ · Breeze ✔ · nota thermal 58 mm (dan 80 mm) ✔ · Git ◐ (commit dilakukan Anda).

## 3. Definition of Done tiap pertemuan
| Kriteria | Status |
|---|:-:|
| Migration berjalan tanpa error | ✔ (`migrate:fresh --seed` diuji) |
| Model, route, controller/Livewire, view tersedia | ✔ |
| Validasi server-side | ✔ |
| Minimal 1 feature test atau manual test terdokumentasi | ✔ |
| Commit Git dengan pesan jelas | ◐ (lihat `docs/README-INSTALASI.md`) |
| Tidak ada data cabang lain yang bisa diakses dengan menebak URL | ✔ (`EnsureBranchAccess` + Policy + scope query) — pengecualian disengaja: data **pelanggan** bersifat global |

## 4. Rincian per pertemuan
**P1** Auth, role, cabang, branch scope: tabel `branches`, `roles`, `users` (+role_id, is_active), `user_branch` ✔ · seeder 3 cabang, 5 role, akun demo ✔ ·
middleware **`EnsureBranchAccess` dan `SetActiveBranch`** ✔ (semua route aplikasi memakai keduanya) · layout sidebar + cabang aktif + menu lengkap ✔ ·
uji: user cabang A membuka order cabang B → 403 ✔ · penugasan (3 cabang, peran keuangan, admin cabang ketiga) ✔.

**P2** Tabel `customers`, `service_categories`, `services`, `branch_service_prices`, `payment_methods` dengan semua kolom pada modul ✔ ·
seed kategori/layanan/harga ✔ · CRUD cabang, kategori, layanan, harga cabang, pelanggan, metode bayar ✔ · `PricingService::priceFor()` ✔ · uji harga cabang menimpa pusat ✔.

**P3** `orders`, `order_items` (semua kolom modul) ✔ · nomor nota dengan row lock, bukan `COUNT(*)+1` ✔ · form multi-item, harga dari server, snapshot ✔ ·
`DB::transaction()` ✔ · daftar, detail, nota 58 mm dengan stylesheet cetak ✔ · uji: multi-item, harga master berubah, layanan nonaktif/tidak tersedia di cabang, qty negatif ✔.

**P4** `item_status_histories` ✔ · 8 status item ✔ · antrean per cabang dengan filter status & tanggal ✔ · perubahan status lewat action (bukan update langsung) ✔ ·
semua item ready → order ready ✔ · QC dan penyerahan (order completed) ✔.

**P5** `payments` (idempotency_key unik) dan `cash_sessions` ✔ · sisa tagihan dengan `lockForUpdate()` ✔ · unpaid/partial/paid ✔ · retry tidak ganda ✔ · buka/tutup kas + selisih ✔.

**P6** Dashboard cabang dan owner ✔ · penjualan harian/mingguan/bulanan, per layanan, per cabang, per metode bayar, piutang ✔ · branch scope di semua query laporan ✔ · filter tanggal/cabang + CSV ✔.

**P7** `audit_logs` (semua kolom modul) ✔ · audit untuk perubahan harga, diskon, pembatalan, pembayaran, status penting ✔ ·
izin `orders.view/create/cancel`, `payments.create`, `reports.export`, `users.manage` ✔ · komplain (+foto opsional) ✔ ·
5 feature test yang disebut modul ✔ · validasi upload (MIME, ukuran), disimpan privat ✔ · perintah backup/restore ◐ (lihat bagian 5).

**P8** Panduan staging (`APP_DEBUG=false`, user DB hak minimum, migrate+seed) ✔ dokumen · uji printer 58/80 mm ◐ manual ·
skenario UAT ✔ dokumen · ERD MVP, daftar user demo, manual singkat, laporan UAT, daftar bug ✔ dokumen · demo 10–15 menit ◐ oleh mahasiswa.

## 5. Yang tidak dapat saya buktikan dari lingkungan pengembangan ini
1. `php artisan db:backup` / `db:restore` memerlukan MySQL + `mysqldump`; kodenya ada, tetapi belum dijalankan terhadap MySQL Anda. Jalankan sesuai `docs/BACKUP-RESTORE.md` dan catat hasilnya di laporan UAT.
2. Cetak di printer thermal fisik (lebar kertas, karakter Indonesia).
3. Deploy ke server staging dan pengisian hasil UAT.
4. Commit Git per pertemuan (paket ini saling bergantung sehingga disarankan satu commit besar, atau dipecah manual).
5. Modul P8 langkah 2 menyebut `php artisan storage:link`; aplikasi ini menyimpan foto komplain di disk **privat**, sehingga `storage:link` tidak diperlukan.

## 6. Penyesuaian nama terhadap modul (isi sama, nama berbeda)
Kolom memakai bahasa Inggris: `kasir_id→cashier_id`, `buka/tutup→opened_at/closed_at`, `kas_awal/kas_sistem/kas_fisik/selisih→opening_cash/system_cash/physical_cash/difference`, `deskripsi→description`, `resolusi→resolution`.
Tabel tambahan di luar daftar modul: `number_sequences` (penomoran aman race-condition). Role tambahan: `keuangan` (penugasan P1).
