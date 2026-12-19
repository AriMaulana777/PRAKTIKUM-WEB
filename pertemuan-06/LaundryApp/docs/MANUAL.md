# Manual Singkat Laundry App

## Akun demo (password semua: `password`)
| Email | Role | Cabang |
|---|---|---|
| owner@laundry.test | owner | semua |
| admin.bjm@laundry.test | admin_cabang | BJM |
| admin.bpn@laundry.test | admin_cabang | BPN |
| kasir.bjm@laundry.test | kasir | BJM |
| kasir.smd@laundry.test | kasir | SMD |
| operator.bjm@laundry.test | operator | BJM |
| keuangan@laundry.test | keuangan | BJM |

## Alur harian
1. **Kasir** login → *Sesi Kas* → Buka sesi (isi kas awal).
2. *Buat Order Baru* → pilih pelanggan → tambah item → Simpan → *Cetak Nota* (58mm).
3. **Operator** buka *Papan Produksi* → klik **Next →** per item (tahap mengikuti jenis layanan: Cuci → … → QC → Siap); **← Prev** wajib catatan. Semua item siap → order otomatis *Siap Diambil*.
4. **Kasir** terima pembayaran di halaman order (*Bayar / DP*). DP → status "DP / Sebagian"; pelunasan → "Lunas".
5. Pelanggan mengambil cucian → tab *Siap Diambil* → *Serahkan* (order Selesai). Order wajib lunas sebelum diserahkan.
6. Akhir shift: *Sesi Kas* → Tutup (isi kas fisik) → selisih tercatat.
7. **Admin/Owner**: *Laporan*, *Dashboard*, *Audit Log*, *Pengguna & Role*, *Komplain*.

## Hak akses ringkas
| Menu | owner | admin | kasir | operator | keuangan |
|---|:-:|:-:|:-:|:-:|:-:|
| Master data: kategori, layanan, harga cabang, metode pembayaran | ✔ | ✔ | – | – | – |
| Cabang (kelola) | ✔ | – | – | – | – |
| Pelanggan (lihat/tambah/ubah) | ✔ | ✔ | ✔ | ✔ | ✔ |
| Order baru / lihat | ✔ | ✔ | ✔ | lihat | lihat |
| Batalkan order | ✔ | ✔ | – | – | – |
| Produksi (ubah status) | ✔ | ✔ | ✔ | ✔ | – |
| Pembayaran & kas | ✔ | ✔ | ✔ | – | ✔ |
| Laporan cabang (periode, layanan, metode bayar, piutang) | ✔ | ✔ | ✔ | – | ✔ |
| Ekspor CSV | ✔ | ✔ | – | – | ✔ |
| Laporan per cabang (konsolidasi) | ✔ | – | – | – | – |
| Komplain (kelola) | ✔ | ✔ | lihat | – | – |
| Pengguna / Audit | ✔ / ✔ | – / cabangnya | – | – | – |
