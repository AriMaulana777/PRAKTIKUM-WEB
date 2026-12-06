# Pertemuan 2 — Master Data, Harga Cabang, Pelanggan
- Tabel: `customers`, `service_categories`, `services`, `branch_service_prices`, `payment_methods`.
- Seeder: 4 kategori, 6 layanan, harga khusus SMD/BPN, 3 metode bayar, 3 pelanggan demo.
- `PricingService::priceFor($branchId, $serviceId)` → harga cabang yang berlaku, jika tidak ada pakai `base_price`.
- CRUD: **cabang**, **kategori layanan**, layanan, harga cabang, pelanggan, metode bayar (hanya owner yang mengelola master data; kode cabang tidak dapat diubah karena dipakai pada nomor nota).
- Uji: `MasterDataTest` (harga cabang B ≠ pusat, pencarian pelanggan via HP, hak akses, audit perubahan harga).
