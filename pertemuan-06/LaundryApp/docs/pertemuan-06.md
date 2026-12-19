# Pertemuan 6 — Laporan dan Dashboard

Mengikuti `6_Module_Praktek_Laundry.docx`. Struktur modul (Service + Controller + Blade) dipertahankan; kolom, konstanta,
nama route, dan tampilan disesuaikan dengan proyek (Bootstrap, `Payment::STATUS_SUCCESS = 'posted'`, `payment_status` berupa enum).

## Yang sudah selesai
- Migration `add_report_indexes_to_orders_and_payments`: `idx_orders_report (branch_id, received_at, status)` dan
  `idx_payments_report (branch_id, paid_at, status)`.
- `ReportService`: `salesByPeriod`, `byService`, `byPaymentMethod`, `byBranch`, `receivables`.
- `DashboardService`: `branchSummary`, `ownerSummary`. Dashboard dan laporan memakai definisi angka yang sama.
- `DashboardController`: owner mendapat dashboard konsolidasi, role lain dashboard cabang.
- `ReportController`: 5 laporan + ekspor CSV (`/reports/{type}/export`, anti CSV-injection).
- Views: `dashboard/{owner,branch}`, `reports/{_filters,index,sales,by-service,by-payment-method,by-branch,receivables}`.
- Filter tanggal `from`/`to` konsisten (default bulan berjalan, dipakai bersama lewat trait `ParsesDateRange`).
  Tanggal terbalik ditukar; tanggal tidak valid memakai default (tidak error 500).
- Dashboard owner: rentang cepat *Hari ini / 7 hari / Bulan ini*.
- Test: `ReportScopeTest` (25 kasus: scope cabang, akurasi total, akses by-branch, piutang, filter tanggal, CSV, dashboard).

## Definisi omzet (konfirmasikan ke pemilik)
- **Omzet (akrual)** = `SUM(orders.total_amount)` berdasarkan `received_at`, status bukan `cancelled`.
- **Kas masuk** = `SUM(payments.amount)` berdasarkan `paid_at`, status `posted`.
- **Piutang** = `total_amount` dikurangi pembayaran `posted`, untuk order aktif (bukan `cancelled`/`completed`).
- **Rata-rata order** = omzet / jumlah order (akrual).
- Laporan per layanan memakai nama master `services.name` saat ini (rename master ikut mengubah laporan lama).

## Aturan akses
- **Non-owner**: laporan *dipaksa* ke cabang aktif; parameter `branch_id` di URL diabaikan.
- **Owner**: boleh memilih cabang lewat `branch_id` (tanpa pilihan = cabang aktif); konsolidasi lewat `/reports/by-branch`.
- `/reports/by-branch` (dan ekspornya): **hanya owner** (403 untuk role lain).
- Izin `reports.view` membuka 4 laporan cabang; `reports.export` untuk CSV. Operator tidak punya akses laporan.

## Perubahan terhadap versi sebelumnya (sebelum modul 6 diterapkan)
- Rute laporan kini bernama sesuai modul: `sales`, `by-service`, `by-payment-method`, `by-branch`, `receivables`
  (sebelumnya `/reports/{type}` dengan komponen Livewire).
- Kasir kini boleh membuka laporan per layanan dan piutang cabangnya (sebelumnya hanya penjualan/pembayaran harian hari ini).
- Admin cabang tidak lagi bisa membuka laporan per cabang (khusus owner) dan tidak lagi mendapat respons 403 saat mengubah
  `branch_id`; datanya tetap terkunci ke cabangnya.
- Dashboard dipisah: owner (konsolidasi, rentang tanggal) dan cabang (hari ini). Angka omzet/sesi kas disembunyikan bagi role
  tanpa izin `reports.view` / `cash.manage`.

## TODO pertemuan berikutnya
- Policy dan audit log (lihat `pertemuan-07.md`), komplain/klaim, refund, feature test menyeluruh.
