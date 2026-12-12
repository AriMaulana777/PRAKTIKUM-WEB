# Pertemuan 3 — Catatan

## Yang sudah selesai
- Tabel: order_sequences, orders, order_items (dengan snapshot harga)
- Model: Order, OrderItem, OrderSequence (+ relasi di Customer/Branch)
- Service: OrderNumberGenerator (row lock, format LDR-{KODE}-{YYYYMMDD}-{000001})
- Controller: OrderController (index, create, store, show, print)
- Form Request: StoreOrderRequest
- Halaman: daftar order, form order, detail, cetak nota 58mm
- Validasi server: minimum_quantity, quantity_step, service aktif
- Pembuatan order dalam DB::transaction()
- Feature test: OrderCreationTest (7 kasus)

## Aturan kunci
- Harga dihitung server, bukan browser.
- Snapshot tersimpan di order_items (nama, unit, harga).
- Akses order dibatasi branch scope.

## TODO pertemuan berikutnya
- Status item & antrean produksi (P4)
- Pembayaran DP/pelunasan (P5)

## Penyesuaian terhadap contoh kode modul
- Halaman daftar, form, dan detail order memakai Livewire + Bootstrap (stack yang disepakati), bukan Blade + Alpine.js. Route `orders.index/create/show` dilayani komponen
  Livewire; `orders.store` (POST) dan `orders.print` dilayani `OrderController` seperti di modul, sehingga `OrderCreationTest` modul berjalan apa adanya.
- Logika pembuatan order berada di `App\Actions\Orders\CreateOrder` (dipakai `POST /orders` dan form Livewire) agar aturannya satu tempat.
  Galat bisnis pada `POST /orders` tetap berupa HTTP 422 seperti `abort(422, ...)` di modul; pada form Livewire tampil sebagai pesan di bawah kolom.
- Layanan pada kategori yang nonaktif ikut ditolak (modul hanya memeriksa `services.is_active`).
- Pesan minimum diperbaiki: modul menulis nama layanan dua kali ("Minimum X untuk X adalah ..."); di sini menjadi "Jumlah minimum untuk X adalah ...".
- Tabel `orders` sama persis dengan modul 3. Tiga kolom tambahan (`paid_amount`, `cancelled_at`, `cancel_reason`) untuk fitur Pertemuan 5 dan 7 ada di migration terpisah
  `add_extended_columns_to_orders_table`; tabel `item_status_histories` (P4) dan `number_sequences` (penomoran pembayaran P5) juga di migration terpisah.
- Model `Order`/`OrderItem` memuat konstanta dan method modul, ditambah cast enum untuk `status`/`payment_status` (nilai di database tetap string yang sama; status "Diproses" bernilai `in_process`).
- Fitur di luar modul 3 yang sudah ada di proyek ini: pembayaran, produksi, komplain, pembatalan, penyerahan (Pertemuan 4–7). Cetak ulang berlabel "SALINAN" dan nota 80 mm dari versi sebelumnya dihapus agar halaman cetak sama persis dengan modul.
