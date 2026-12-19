# Pertemuan 5 — Pembayaran, DP, Pelunasan, dan Sesi Kas

## Yang sudah selesai
- Tabel `payments`, `cash_sessions`, `payment_sequences`
- `PaymentNumberGenerator` (PAY-{KODE}-{YYYYMMDD}-{000001})
- `PaymentService`: `recordPayment` (lockForUpdate, idempotency, anti-overpayment), `refreshPaymentStatus`
- `CashSessionService`: `openSession`, `closeSession`, `requireOpenSession`, `summary`
- Halaman Sesi Kas: buka/tutup, selisih, total tunai, non-tunai, jumlah transaksi (tantangan bonus)
- Serah terima wajib lunas
- `PaymentFlowTest` (9 skenario)

## Aturan kunci
- Status bayar dihitung dari jumlah pembayaran sukses.
- Hanya tunai yang butuh dan terkait sesi kas.
- Hanya pemilik sesi yang boleh menutup.
- Opsi serah terima sebagai piutang dihapus.

## Penyesuaian terhadap modul
- Halaman memakai Livewire + Bootstrap; `PaymentController`, `CashSessionController`, dan `StorePaymentRequest` diganti komponen `Payments\Form` dan `Cash\Manager`.
- URL Sesi Kas: `/cash` (modul: `/cash-sessions`).
- Nama kolom: `cashier_id`, `opening_cash`, `system_cash`, `physical_cash`, `difference` (modul: `kasir_id`, `opening_balance`, `expected_balance`, `actual_balance`, `difference_amount`).
- Status pembayaran sukses disimpan sebagai `posted` (konstanta `Payment::STATUS_SUCCESS`).

## Menjalankan
```
php artisan migrate
php artisan test --filter=PaymentFlowTest
php artisan test
```
