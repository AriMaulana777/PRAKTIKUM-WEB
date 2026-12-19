# UAT — Laundry App MVP

Penguji: ____________  Tanggal: ____________  Versi/commit: ____________

| No | Skenario | Langkah ringkas | Hasil diharapkan | Lulus? | Catatan |
|---|---|---|---|:-:|---|
| 1 | Login aktif | Login kasir.bjm | Masuk dashboard, cabang BJM tampil | ☐ | |
| 2 | Login nonaktif | Nonaktifkan user di menu Pengguna → login | Ditolak "Akun Anda dinonaktifkan." | ☐ | |
| 3 | Branch scope URL | Login kasir.bjm, buka `/orders/{id order SMD}` | 403 Forbidden | ☐ | |
| 4 | Branch scope switch | kasir.bjm POST `/branch/switch` ke SMD | 403 | ☐ | |
| 5 | Order multi-item | Buat order 3 kg Cuci Setrika + 2 Kemeja | Total Rp 54.000 (3 kg x 8.000 + 2 kemeja x 15.000), nota `LDR-BJM-…` | ☐ | |
| 6 | Validasi order | Qty negatif/0/di bawah minimum | Ditolak dengan pesan | ☐ | |
| 7 | Harga cabang | Order Cuci Setrika di SMD | Harga Rp 8.800/kg | ☐ | |
| 8 | Snapshot harga | Ubah harga pusat → buka order lama | Order lama tidak berubah | ☐ | |
| 9 | Produksi sampai ready | Next → sampai QC → Siap (semua item) | Order otomatis "Siap Diambil" | ☐ | |
| 10 | Wajib QC | Coba item Diterima → Siap | Ditolak | ☐ | |
| 11 | DP & pelunasan | Bayar sebagian lalu sisa | Partial → Paid | ☐ | |
| 12 | Retry pembayaran | Klik simpan dua kali / kirim ulang | Hanya 1 pembayaran | ☐ | |
| 13 | Tunai tanpa sesi kas | Bayar tunai tanpa buka kas | Ditolak | ☐ | |
| 14 | Tutup kas | Tutup sesi dengan kas fisik berbeda | Selisih tercatat | ☐ | |
| 15 | Penyerahan | Serahkan order lunas | Status Selesai | ☐ | |
| 16 | Laporan per cabang | admin.bjm buka `/reports/by-branch`, lalu `/reports/sales?branch_id=<SMD>` | by-branch 403; sales tetap menampilkan data cabangnya (BJM) | ☐ | |
| 17 | Konsolidasi owner | Owner buka dashboard dan `/reports/by-branch` | Semua cabang tampil; total sama dengan jumlah per cabang | ☐ | |
| 18 | Audit perubahan | Ubah harga, beri diskon, batalkan order | Tercatat di Audit Log | ☐ | |
| 19 | Komplain & upload | Catat komplain dengan foto PNG; coba file .php | PNG diterima, .php ditolak | ☐ | |
| 20 | Hak akses | Operator buka `/payments` dan `/users` | 403 | ☐ | |
| 21 | Cetak nota | Cetak nota 58mm (80mm menyusul di Pertemuan 8) | Tidak terpotong | ☐ | |
| 22 | Kelola cabang & kategori | Owner tambah cabang baru dan nonaktifkan kategori (Master Data) | Cabang tersimpan; layanan di kategori nonaktif tidak bisa dipesan | ☐ | |
| 23 | Backup/restore | Jalankan `db:backup` + `db:restore` ke staging | Data identik | ☐ | |

## Ringkasan
Lulus: ___ / 23   Gagal: ___   Kesimpulan: ☐ Siap demo  ☐ Perlu perbaikan

## Daftar bug
| ID | Skenario | Deskripsi | Tingkat (Kritis/Sedang/Ringan) | Status |
|---|---|---|---|---|
| | | | | |
