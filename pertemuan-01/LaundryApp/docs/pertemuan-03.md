# Pertemuan 3 — Order/POS, Snapshot Harga, Nota
- Tabel: `orders`, `order_items`, `number_sequences`.
- `CreateOrder` (Action): server menghitung harga, validasi layanan aktif/tersedia di cabang, qty > 0, minimum & kelipatan, diskon ≤ subtotal; disimpan dalam `DB::transaction()`.
- Snapshot: `service_name_snapshot`, `unit_snapshot`, `unit_price` pada item.
- Nomor nota via `NumberSequenceService` (row lock). Nota thermal 58/80 mm dengan stylesheet cetak; cetak ulang diberi label SALINAN + audit.
- Uji: `OrderTest`.
