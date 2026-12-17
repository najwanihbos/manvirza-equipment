# Ringkasan Knowledge Base — MANVIRZA Equipment

Dokumen ini merangkum seluruh aturan bisnis, entitas data, alur proses, istilah baku, validasi, dan matriks hak akses berdasarkan sumber knowledge base resmi proyek:
1. `Dokumen tanpa judul.md` / `stitch_comprehensive_product_design_brief/dokumen_tanpa_judul_3f006f.md` (Product Requirement Document / PRD MVP – Full System)
2. `Pricelist MFE October 2026.pdf` (Pricelist Resmi, Paket, S&K Sewa, Keterlambatan, dan Guard Fee)
3. `stitch_comprehensive_product_design_brief/design_brief_manvirza_equipment.md` & `manvirza_equipment_design_system.md` (Aturan Konsistensi UI & Konten)

---

## 1. Profil Perusahaan & Kontak Resmi
- **Nama Platform:** MANVIRZA Equipment (di bawah naungan **Manvirza Media Sinema / Manvirza Group**)
- **Alamat (PRD):** Jl. Srikandi No. 9, RT.06/RW.09, Kragilan, Sinduadi, Kec. Mlati, Kabupaten Sleman, Daerah Istimewa Yogyakarta 55597, Indonesia.
- **Alamat (Pricelist Oct 2026):** Jombor Lor, No. 43A, Sinduadi, Kec. Mlati, Kab. Sleman, D.I. Yogyakarta, Indonesia (55284). *(Catatan konfirmasi dicatat di `pertanyaan-terbuka.md`)*
- **Telepon / WhatsApp:** `+62 815-3333-8083`
- **Instagram:** `@manvirzaequipment`
- **YouTube:** `Manvirza Broadcast Indonesia`

---

## 2. Istilah Baku Sistem
| Istilah | Definisi Operasional |
| :--- | :--- |
| **Peralatan / Alat** (`equipment`) | Jenis/model katalog peralatan atau paket produksi yang memiliki tarif sewa harian, spesifikasi, kategori, dan foto. |
| **Unit / Unit Fisik** (`equipment_units`) | Barang fisik individual yang memiliki `asset_code` unik (mis. `CAM-FX3-01`), kondisi fisik, dan status ketersediaan tersendiri. Satu jenis alat dapat memiliki banyak unit fisik. |
| **Kode Booking** (`booking_code`) | Referensi unik transaksi penyewaan dengan format `MVZ-YYYYMMDD-XXX` (mis. `MVZ-20261202-041`). |
| **Penyewaan** | Keseluruhan siklus sewa dari pemilihan jadwal, penguncian stok, pembayaran, serah terima keluar, hingga pengembalian dan inspeksi. |
| **Guard / Equipment Guard** | Pengawal alat wajib dari Manvirza untuk paket sinema/lighting tertentu dengan tarif `Rp 300.000 / hari`. |
| **Knowledge Base (KB)** | Kumpulan dokumen resmi (Profil, Pricelist, Katalog, Manual, SOP, FAQ, Layanan) sebagai satu-satunya sumber jawaban AI Assistant. |

---

## 3. Aturan Bisnis Utama (PRD + Pricelist Oct 2026)

### 3.1 Kebijakan Waktu & Durasi Sewa
- Perhitungan sewa standar berbasis **harian** (`00.00 WIB` s/d `23.59 WIB` per tanggal).
- Durasi sewa minimal 1 hari; tanggal selesai tidak boleh lebih awal dari tanggal mulai.
- Pengambilan alat paling awal pukul **15.00 WIB** (bila unit siap), dan paling lambat pukul **01.00 WIB** (keterlambatan akibat penyewa sebelumnya dikonfirmasi oleh staff).

### 3.2 Syarat Penyewaan (S&K)
1. Penyewa wajib menyerahkan **Jaminan Identitas** (KTP / SIM / NPWP / Paspor).
2. Alat dan penyewa wajib difoto saat serah terima di gudang.
3. Penyewa mengisi formulir pemesanan dan menyetujui syarat & ketentuan yang berlaku.
4. Paket tertentu bertanda `*Wajib Menggunakan Guard` memerlukan tambahan **Equipment Guard** (`Rp 300.000 / hari`).

### 3.3 Pembayaran, DP & Pembatalan
- **Opsi Pembayaran:** Transfer Bank Manual dengan unggah bukti bayar (dan opsi QRIS/e-wallet sebagai slot informasi).
- **Uang Muka (DP) & Pelunasan (Pricelist hal. 50):**
  - Booking memerlukan minimal **DP 50%** (atau pembayaran penuh 100% sesuai pilihan pelanggan); sisa pelunasan maksimal dibayarkan saat pengembalian alat.
  - DP hangus jika terjadi pembatalan sepihak oleh penyewa.
- **Status Pembayaran Baku (5 State PRD):**
  1. `Belum dibayar`
  2. `Menunggu verifikasi`
  3. `Berhasil` (Lunas / Terverifikasi)
  4. `Gagal` (Ditolak admin dengan alasan)
  5. `Dikembalikan / refund`
- **Denda Pembatalan (Pricelist hal. 50):**
  - Pembatalan alat `H-7`: denda `25%` dari harga reguler; `Hari-H`: denda `50%` per item.
  - Pembatalan invoice yang sudah terbit: `25%`; `Hari-H`: `100%`.

### 3.4 Ketersediaan Stok & Anti-Double Booking
- Ketersediaan dihitung dari jumlah unit fisik (`equipment_units`) yang berstatus aktif/siap sewa dikurangi unit yang sudah terkunci pada rentang tanggal (`start_date` – `end_date`) oleh booking yang belum dibatalkan/selesai.
- Saat checkout dikonfirmasi (`Buat Pesanan`), sistem melakukan penguncian stok (transaksi database `BEGIN ... COMMIT` + lock baris) untuk mencegah *double booking* bersamaan (Edge Case #7) dan mencegah *double submit* (Edge Case #19).

### 3.5 Serah Terima, Pengembalian, Keterlambatan & Kerusakan
- **Status Inventaris Unit Fisik (6 State PRD):**
  1. `Tersedia`
  2. `Dipesan` (Dialokasikan ke booking terverifikasi)
  3. `Sedang disewa` (Sudah diserahkan ke penyewa)
  4. `Dalam pemeriksaan` (Baru kembali, menunggu cek teknisi/gudang)
  5. `Rusak` (Ada kerusakan saat kembali)
  6. `Dalam perbaikan` (Sedang ditangani teknisi)
- **Aturan Keterlambatan Pengembalian (Pricelist hal. 51):**
  - Terlambat `30 menit` (`00.30 WIB`): denda `25%` dari total tagihan.
  - Terlambat `2 jam` (`02.00 WIB`): denda `50%` dari total tagihan.
  - Terlambat `5 jam` (`05.00 WIB`) atau >1 hari: denda `100%` dari total tagihan (dan penanda *Terlambat* pada dashboard operasional).
- **Keterlambatan Pelunasan Pembayaran:** Denda `2% / hari` dari total tagihan setelah pengembalian alat ke gudang.
- **Kerusakan Alat:** Kerusakan di lokasi menjadi tanggung jawab penuh penyewa (biaya perbaikan atau penggantian sesuai nilai database MFED). Saat pengembalian bermasalah, status unit otomatis dikunci menjadi `Dalam pemeriksaan` atau `Rusak` dan dibuatkan tiket di modul *Maintenance*.
- **Penghapusan Alat (Edge Case #14):** Alat yang memiliki unit berstatus `Dipesan` atau `Sedang disewa` **tidak boleh dihapus permanen**; sistem hanya mengizinkan penonaktifan (`status = nonaktif`).

### 3.6 Promosi
- Tim Marketing / Admin dapat membuat promosi dengan `discount` (persentase atau nominal), `start_date`, `end_date`, dan `status`.
- Promosi yang sudah melewati `end_date` otomatis disembunyikan dari halaman pelanggan (FR-90).

### 3.7 AI Assistant & Knowledge Base
- AI Assistant menjawab berdasarkan basis pengetahuan resmi (`knowledge_base`, `equipment`, `promotions`, SOP & Pricelist).
- **Anti-Halusinasi (FR-74):** AI tidak boleh mengarang informasi yang tidak ditemukan dalam KB.
- **Eskalasi (FR-75):** Jika informasi tidak ditemukan di KB, AI menyatakan informasi belum tersedia dan menyediakan tombol/tautan menghubungi Tim Manvirza via WhatsApp (`+62 815-3333-8083`).
- Dokumen KB bertanda `restricted` / rahasia hanya dapat diakses role internal yang berwenang.

---

## 4. Entitas Data Utama (20 Entitas PRD)
1. `users` — Akun pengguna (pelanggan & internal)
2. `roles` — Daftar 11 peran pengguna
3. `permissions` — Daftar hak akses granular
4. `role_permissions` — Relasi role ↔ permission
5. `categories` — Kategori alat (Kamera, Lensa, Lighting, Audio, Grip/Rig, Stabilizer, Monitor, Drone, Pendukung)
6. `equipment` — Master jenis/paket alat, harga/hari, spesifikasi, status aktif
7. `equipment_units` — Unit fisik berseri (`asset_code`), kondisi, dan status 6 state
8. `equipment_images` — Galeri foto peralatan
9. `promotions` — Promo diskon beserta periode aktif
10. `bookings` — Header transaksi penyewaan (`booking_code`, tanggal, total, opsi DP/lunas, status)
11. `booking_details` — Rincian alat per booking (+ alokasi unit fisik)
12. `payments` — Catatan pembayaran, metode, nominal, status 5 state, bukti transfer
13. `rental_records` — Catatan serah terima keluar oleh staff gudang
14. `return_records` — Catatan pengembalian aktual, keterlambatan, denda, dan kondisi
15. `maintenance` — Tiket inspeksi & perbaikan alat oleh teknisi
16. `inventory_logs` — Audit trail pergerakan dan perubahan status unit fisik
17. `reports` — Arsip/parameter laporan operasional
18. `ai_conversations` — Sesi percakapan AI Assistant
19. `ai_messages` — Pesan percakapan user dan asisten
20. `knowledge_base` — Dokumen pengetahuan AI (kategori, konten, status akses & index)

---

## 5. Validasi & Keamanan Wajib
- **Password:** Disimpan dengan `password_hash()` (BCRYPT/ARGON2) dan diverifikasi dengan `password_verify()`.
- **Registrasi:** Tolak email duplikat dengan pesan jelas dalam Bahasa Indonesia.
- **Autentikasi & Session:** Regenerasi session ID saat login, redirect ke `/login` jika belum login, tolak HTTP 403 jika role tidak berwenang.
- **SQL Injection:** Seluruh query wajib menggunakan PDO prepared statements.
- **XSS & CSRF:** Seluruh output menggunakan `htmlspecialchars()`, seluruh form POST/state-changing dilindungi token CSRF.
- **Upload File:** Validasi tipe MIME & ekstensi (`jpg`, `jpeg`, `png`, `pdf` untuk bukti bayar; `jpg`, `jpeg`, `png`, `webp` untuk foto alat) serta ukuran maksimal `2 MB`.
- **Audit Trail:** Setiap perubahan stok, verifikasi pembayaran, serah terima, dan inspeksi wajib tercatat di `inventory_logs` / timestamp & aktor.

---

## 6. Hak Akses 11 Role (PRD Section 6.1)
1. **Pelanggan / Mahasiswa (`pelanggan_mahasiswa`)**: Katalog, detail, keranjang, booking, pembayaran, riwayat sendiri, profil, AI Assistant publik.
2. **Kru Produksi (`kru_produksi`)**: Sama seperti pelanggan dengan akses booking & riwayat produksi.
3. **Pelanggan Umum / Production House (`production_house`)**: Sama seperti pelanggan dengan kapasitas sewa paket/multi-alat.
4. **Administrator (`administrator`)**: Akses penuh seluruh modul, manajemen user & role, konfigurasi perusahaan, KB, laporan.
5. **Pengelola Alat (`pengelola_alat`)**: CRUD katalog, kategori, harga sewa, unit fisik, ketersediaan.
6. **Staff Gudang (`staff_gudang`)**: Daftar pesanan siap ambil, serah terima alat keluar, pengembalian alat masuk, update kondisi awal & `inventory_logs`.
7. **Teknisi (`teknisi`)**: Antrean pemeriksaan alat, tiket maintenance/perbaikan, pembaruan kelayakan unit ke `Tersedia` / `Rusak`.
8. **Supervisor Gudang (`supervisor_gudang`)**: Monitoring inventaris, approval/verifikasi pengawasan, laporan gudang & operasional.
9. **Tim Operasional (`tim_operasional`)**: Monitoring pesanan masuk, konfirmasi booking, koordinasi jadwal & verifikasi pembayaran.
10. **Customer Relationship (`customer_relationship`)**: Informasi pelanggan, pemantauan pesanan & status pembayaran, bantuan pelayanan.
11. **Marketing (`marketing`)**: Manajemen profil layanan & promosi aktif (`promotions`).

