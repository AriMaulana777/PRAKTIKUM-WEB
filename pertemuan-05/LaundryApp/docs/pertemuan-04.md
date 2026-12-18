# Pertemuan 4 — Catatan

## Yang sudah selesai
- Tabel `item_status_histories` (audit perubahan status item) + kolom `service_categories.production_stages` (JSON)
- `ItemStatusService` sebagai satu-satunya pintu transisi status
- `ProductionController`: papan produksi (kanban), detail per order, advance, regress, handover
- Auto: semua item ready → order ready; ada item bergerak → in_process
- Papan produksi: kolom per tahap, kartu per item
- Detail produksi: progress bar, timeline histori, tombol advance/regress (catatan wajib saat regress)
- `orders.show` menampilkan panel Status Produksi

## Aturan kunci
- Transisi hanya boleh maju 1 atau mundur 1 langkah (mengikuti tahap kategori layanan).
- Regress wajib catatan.
- Order completed/cancelled tidak ditimpa dan itemnya tidak bisa diubah.
- Handover hanya saat status order = ready.

## Penyesuaian terhadap modul (karena proyek sudah memuat P5–P8)
- View memakai Bootstrap (bukan Tailwind/Alpine); modal regress memakai Bootstrap modal.
- Handover memanggil `HandoverOrder`: selain ready, order harus **lunas** atau diserahkan sebagai piutang oleh role berhak (verifikasi dari P5). Tes modul `test_handover_marks_order_completed` karena itu membayar dulu.
- Role `kasir` diberi `production.update` (modul: owner, admin_cabang, kasir, operator).
- Bila semua item kembali ke `received`, order kembali `received` (modul: tetap `in_process`).
- Audit log dicatat saat item ready atau dimundurkan (fitur P7).
- Kode lama dihapus: enum `ItemStatus` (+ status `problem`), `ChangeItemStatus`, `SyncOrderStatus`, komponen Livewire `Production\Board`.

## Upgrade dari versi sebelumnya
```
php artisan migrate
php artisan db:seed --class=ServiceCategorySeeder
```
Item lama berstatus `problem` atau tahap yang tidak ada di alur kategorinya hanya bisa dikembalikan ke `received`; periksa manual bila ada data demo.

## TODO pertemuan berikutnya
- Pembayaran/sesi kas sudah ada (P5); lanjutkan sesuai modul berikutnya.
