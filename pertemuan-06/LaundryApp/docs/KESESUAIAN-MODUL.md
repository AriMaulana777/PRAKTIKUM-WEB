# Kesesuaian dengan Modul Praktikum Laundry (MVP 8 pertemuan)

Legenda: ✔ sesuai dan sudah diuji otomatis · ◐ sesuai, tetapi pembuktiannya manual/di luar kode · ✖ belum.

## 1. Modul MVP yang wajib selesai
| # | Modul | Status | Bukti |
|---|---|:-:|---|
| 1 | Login, role, user, cabang, branch scope | ✔ | `BranchScopeTest`, `BranchAccessMiddlewareTest`, `SecurityTest` |
| 2 | Master data: cabang, layanan, kategori layanan, harga cabang, metode bayar | ✔ | `MasterDataTest` |
| 3 | Pelanggan | ✔ | `MasterDataTest` (cari via HP, HP unik) |
| 4 | Order/POS: item, harga otomatis, snapshot, nomor nota, cetak nota | ✔ | `OrderTest` |
| 5 | Produksi: tahap per kategori, status item, histori, papan kanban, QC, siap diambil | ✔ | `ProductionWorkflowTest` (26 test) |
| 6 | Pembayaran: tunai/transfer/QRIS, DP, pelunasan, status, sesi kas | ✔ | `PaymentTest`, `CashSessionTest` |
| 7 | Laporan: harian, per cabang, per layanan, per metode bayar, piutang | ✔ | `ReportScopeTest` |
| 8 | Dashboard owner dan dashboard cabang | ✔ | `SmokeTest`, `ReportScopeTest` |
| 9 | Audit log dasar | ✔ | `SecurityTest`, `OrderTest`, `PaymentTest` |
| 10 | Pengujian branch scope, order, pembayaran, dan UAT | ◐ | 109 test otomatis; form UAT siap (`docs/UAT.md`), hasilnya diisi saat UAT |

## 2. Stack yang disarankan
Laravel 13 ✔ · PHP 8.3+ ✔ · MySQL ✔ · Blade + **Livewire** + **Bootstrap** ✔ · Breeze ✔ · nota thermal 58 mm ✔ (80 mm menyusul di Pertemuan 8) · Git ◐ (commit dilakukan Anda).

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

**P2** (mengikuti `2_Module_Praktek_Laundry.pdf`) Lima migration, model, dan seeder persis modul (4 kategori, 9 layanan, 2 harga SMD, 5 metode bayar, 5 pelanggan) ✔ · `PricingService::priceFor()` dan `allForBranch()` ✔ · CRUD kategori, layanan, harga cabang (tolak tumpang tindih), metode bayar, pelanggan ✔ ·
akses master data owner/admin_cabang, pelanggan semua role ✔ · `PricingServiceTest` (4 test) + 12 uji manual modul diotomatisasi di `MasterDataTest` ✔ · catatan penyesuaian: lihat `docs/pertemuan-02.md`.

**P3** (mengikuti `3_Module_Praktek_Laundry.pdf`) Tiga migration (`order_sequences`, `orders`, `order_items`), `OrderSequence`, `OrderNumberGenerator`, `StoreOrderRequest`, halaman cetak 58 mm, dan `OrderCreationTest` (7 test) persis kode modul ✔ · lima route order (`index`, `create`, `store`, `show`, `print`) ✔ · catatan penyesuaian: `docs/pertemuan-03.md`.

**P3 (versi sebelumnya, dirangkum)** `orders`, `order_items` (semua kolom modul) ✔ · nomor nota dengan row lock, bukan `COUNT(*)+1` ✔ · form multi-item, harga dari server, snapshot ✔ ·
`DB::transaction()` ✔ · daftar, detail, nota 58 mm dengan stylesheet cetak ✔ · uji: multi-item, harga master berubah, layanan nonaktif/tidak tersedia di cabang, qty negatif ✔.

**P4** (mengikuti `4_Module_Praktek_Laundry.docx`) Migration `production_stages` (JSON) pada `service_categories` + penyelarasan `item_status_histories` (kolom 30 karakter, indeks `idx_ish_item_date`) ✔ · `OrderItem` (konstanta status, `statusHistories()`), `ItemStatusHistory`, `ServiceCategory`, `ServiceCategorySeeder` (4 lini) ✔ ·
`ItemStatusService` satu-satunya pintu perubahan status (maju/mundur 1 tahap, histori, auto order `in_process`/`ready`, transaksi) ✔ · `ProductionController` + 5 route (`index`, `show`, `advance`, `regress`, `handover`) ✔ · papan kanban per tahap, detail dengan progress & riwayat, panel *Status Produksi* di detail order ✔ ·
catatan penyesuaian: `docs/pertemuan-04.md`.

**P5** (mengikuti `5_Module_Praktek_Laundry.docx`) disesuaikan; rincian di `docs/pertemuan-05.md`. Test setelah penyesuaian ini belum dijalankan.

**P6** (mengikuti `6_Module_Praktek_Laundry.docx`) Migration index komposit `idx_orders_report`/`idx_payments_report` ✔ · `ReportService` (5 laporan) dan `DashboardService` (cabang, owner) sebagai satu-satunya sumber angka ✔ · `DashboardController` (owner vs cabang) dan `ReportController` (5 laporan + CSV) + view Blade ✔ · branch scope ketat: non-owner terkunci cabang aktif (`branch_id` di URL diabaikan), `by-branch` hanya owner (403) ✔ · filter tanggal `from`/`to` default bulan berjalan ✔ · `ReportScopeTest` (25 kasus) ✔ · catatan penyesuaian: `docs/pertemuan-06.md`.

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
