# PBI-14 — Kelola Progres Penanganan

**Penanggung jawab:** Muhammad Fachri Fathurrahman  
**Status:** Implementasi tersedia; audit dan hardening lokal selesai  
**Cakupan:** Pencatatan status dan uraian progres, riwayat, otorisasi, dan sinkronisasi status penugasan. Unggah bukti terkait progres dicatat dalam PBI-15.

## Hasil audit dan pembaruan

- Progres hanya dapat dicatat oleh Admin, Pengelola Fasilitas, atau Petugas Tindak Lanjut yang ditugaskan dan akunnya aktif.
- Status laporan harus tetap **Dalam Tindak Lanjut** dan penugasan tidak boleh dibatalkan.
- Pemeriksaan FormRequest tetap memberi umpan balik sebelum proses penyimpanan. Saat menyimpan, akun/role, laporan, dan penugasan dibaca ulang serta dikunci dalam satu transaksi agar perubahan status atau kewenangan bersamaan tidak melewati pemeriksaan.
- Status progres **Selesai** menandai penugasan selesai dan menutup form progres berikutnya. Admin tetap mengonfirmasi status laporan atau meminta pengerjaan ulang melalui PBI-13.
- Bukti PBI-15 masih dapat ditambahkan ke progres yang sudah ada setelah penugasan selesai, selama laporan belum dikonfirmasi selesai. Ini memungkinkan petugas melampirkan dokumentasi akhir tanpa membuka kembali pencatatan progres.
- Riwayat ditampilkan terbaru dahulu dengan urutan pemecah seri yang stabil; relasi role aktor dimuat bersama untuk menghindari query berulang saat merender riwayat.
- PBI-15 memeriksa ulang status laporan/penugasan dan kepemilikan progres di dalam transaksi. Ekstensi nama file divalidasi dan nama file tersimpan memakai ekstensi hasil deteksi isi file, bukan ekstensi kiriman pengguna.
- Penyelesaian PBI-13 menggunakan `Report::changeStatus()`. `VerificationController` masih melakukan transisi status secara langsung; tidak diubah dalam audit ini karena berada di luar cakupan PBI 13–15.

## Verifikasi

| Suite | Hasil |
|---|---:|
| `FollowUpAssignmentTest` (PBI-13) | 38 lulus, 132 assertions |
| `FollowUpProgressTest` (PBI-14) | 13 lulus, 38 assertions |
| `FollowUpEvidenceTest` (PBI-15) | 24 lulus, 76 assertions |
| Gabungan tiga suite | 75 lulus, 246 assertions |

Tes browser Dusk belum dijalankan. Perubahan audit ini masih lokal dan belum di-stage, di-commit, atau di-push.
