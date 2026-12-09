# Pertemuan 4 — Produksi
- Tabel `item_status_histories`; enum `ItemStatus` memuat aturan transisi (Ready hanya dari QC).
- Status hanya berubah lewat `ChangeItemStatus` (mencatat histori). `SyncOrderStatus`: semua item ready → order ready.
- Halaman produksi: tab Antrean / QC / Siap Diambil; penyerahan (`HandoverOrder`) mensyaratkan lunas atau disetujui sebagai piutang.
- Uji: `ProductionTest`, `Unit/ItemStatusTest`.
