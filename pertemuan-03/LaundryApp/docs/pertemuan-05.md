# Pertemuan 5 — Pembayaran dan Sesi Kas
- Tabel `payments` (idempotency_key unik), `cash_sessions`.
- `RecordPayment`: kunci baris order (`lockForUpdate`), validasi nominal ≤ sisa, status unpaid/partial/paid, retry dengan kunci sama tidak membuat pembayaran ganda.
- Pembayaran tunai wajib punya sesi kas terbuka. Tutup kas: kas sistem = kas awal + penerimaan tunai; selisih dicatat.
- Uji: `PaymentTest`.
