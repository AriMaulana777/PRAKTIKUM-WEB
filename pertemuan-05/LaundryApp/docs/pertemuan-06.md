# Pertemuan 6 — Laporan dan Dashboard
- Dashboard cabang (order hari ini, proses, siap diambil, omzet, kas, belum lunas) dan dashboard owner (konsolidasi + perbandingan cabang + tren 7 hari).
- Laporan: penjualan harian/mingguan/bulanan, per layanan, per cabang, per metode bayar, piutang. Filter tanggal & cabang, ekspor CSV (anti CSV-injection).
- Branch scope: owner semua cabang; selain owner hanya cabang yang ditugaskan (cabang lain → 403). Kasir hanya laporan harian hari ini.
- Catatan: "omzet" = nilai order non-batal; "kas diterima" = pembayaran.
- Uji: `ReportScopeTest`.
