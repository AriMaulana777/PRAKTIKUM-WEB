# Pertemuan 2 — Catatan

## Yang sudah selesai
- Tabel: service_categories, services, branch_service_prices, payment_methods, customers (lima migration, urut sesuai modul)
- Model + relasi (`ServiceCategory`, `Service`, `BranchServicePrice`, `PaymentMethod`, `Customer` + `scopeSearch`)
- Seeder: 4 kategori, 9 layanan, 2 harga cabang SMD, 5 metode bayar, 5 pelanggan
- PricingService (prioritas harga cabang > base_price): `priceFor()` dan `allForBranch()`
- CRUD lengkap untuk master data + pelanggan (tampilan Livewire + Bootstrap)
- Akses master data: owner/admin_cabang; pelanggan: semua role
- Sidebar menu master data
- Feature test PricingServiceTest (4 test) + MasterDataTest (uji manual 1-12 dan checklist)

## Catatan teknis
- Uang disimpan sebagai BIGINT integer rupiah.
- Harga cabang tidak boleh tumpang tindih untuk kombinasi cabang + layanan (ditolak sebagai galat validasi pada form).
- Pertemuan 3 menyimpan snapshot harga di order_items.

## Penyesuaian terhadap contoh kode modul
- Tampilan memakai Livewire (pilihan stack yang disepakati), bukan controller + Blade biasa. Nama route sama dengan `Route::resource(...)->except(['show'])`
  (`service-categories.*`, `services.*`, `branch-prices.*`, `payment-methods.*`, `customers.*`); simpan/ubah/hapus ditangani komponen sehingga tidak ada route POST/PUT/DELETE terpisah.
- "Error 422" pada harga tumpang tindih ditampilkan sebagai pesan validasi di form (setara).
- Pemeriksaan tumpang tindih memakai rumus irisan rentang penuh (modul hanya memeriksa dua kasus; rumus ini juga menolak rentang baru yang menelan harga lama).
- Hapus layanan/pelanggan/metode bayar yang sudah dipakai transaksi ditolak dengan pesan ramah (modul menyebut ini dicegah di Pertemuan 3).
- `PricingService::isAvailable()` ditambahkan untuk form order (layanan dan kategori harus aktif).
- Halaman detail pelanggan dan kelola Cabang (owner) adalah tambahan di luar modul 2; halaman detail pelanggan dihapus agar sesuai `except(['show'])`.
