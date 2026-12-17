# Inventarisasi Halaman & Layar Desain Stitch — MANVIRZA Equipment

Inventarisasi lengkap seluruh folder desain di `stitch_comprehensive_product_design_brief/` beserta pemetaannya ke halaman implementasi PHP yang terintegrasi.

---

## 1. Daftar Layar di Folder Desain Stitch (`stitch_comprehensive_product_design_brief/`)

| No. | Folder Desain | Varian | Fungsi Utama | Komponen UI | Data yang Ditampilkan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | `homepage_desktop` & `homepage_mobile` | Desktop & Mobile | Beranda publik, showcase Manvirza, cek ketersediaan cepat, promo, kategori, alat unggulan, alur sewa, CTA AI Assistant | Sticky Topbar + Badge Keranjang, Hero Obsidian + Form Availability Bar, Active Promo Strip, Category Cards (4), Featured Equipment Cards (`4:3` + StatusBadge), 4-Step How-to-Rent, AI Banner, Official Footer (Mobile: hamburger drawer) | Profil ringkas Sleman, promo aktif + tanggal akhir, jumlah unit siap sewa per kategori, peralatan unggulan + harga/hari + status stok, kontak resmi |
| 2 | `equipment_catalog_desktop` & `equipment_catalog_mobile` | Desktop & Mobile | Katalog lengkap peralatan dengan filter tanggal sewa, kata kunci, kategori, pengurutan, dan ketersediaan real-time | Availability Filter Bar (search, start/end date, sort, Terapkan), Sidebar Filter Kategori + Checkbox "Hanya unit tersedia" (Mobile: category chips + tombol Filter Drawer), Grid Kartu Alat (`4:3`), Pagination | Total peralatan, jumlah unit per kategori, status stok per tanggal (`Tersedia (X unit)`, `Sisa 1 unit`, `Sedang Disewa`), harga sewa/hari |
| 3 | `equipment_detail_desktop` & `equipment_detail_mobile` | Desktop & Mobile | Detail produk, galeri foto, cek stok pada tanggal terpilih, pemilihan jumlah unit, estimasi biaya, tabel spesifikasi, tombol Tanya AI | Breadcrumb, Galeri Foto `4:3` + Thumbnails, StatusBadge, Date Picker, Qty Stepper, Estimasi Biaya Dinamis, Tombol Primer `+ Keranjang`, Tombol `Tanya AI`, Tabel Spesifikasi 2-Kolom (Mobile: Sticky Bottom Action Bar) | Nama alat, kategori, deskripsi, kelengkapan paket, tarif sewa, sisa unit tersedia pada tanggal terpilih, tabel spesifikasi teknis & kode kategori |
| 4 | `rental_cart_checkout_desktop` & `rental_cart_checkout_mobile` | Desktop & Mobile | Review keranjang, ubah jadwal & qty, pengisian data penyewa/produksi, perhitungan diskon promo, penguncian stok & buat pesanan | Task-Flow Header (Step 1/2), Card Periode Penyewaan + Status Ketersediaan, List Item Keranjang (`1:1`/`4:3` thumb, stepper, hapus), Form Data Penyewa (Nama, WA, Catatan, Opsi Bayar DP/Lunas & Guard), Sticky Ringkasan Biaya (Mobile: Sticky Bottom CTA) | Durasi hari, daftar item + subtotal per item, promo aktif/diskon, total pembayaran, peringatan penguncian stok |
| 5 | `payment_upload_proof_desktop` & `payment_upload_proof_mobile` | Desktop & Mobile | Halaman pembayaran per `booking_code`, instruksi transfer bank, tombol salin rekening, dropzone unggah bukti bayar | Task-Flow Header (Step 2/2), Kartu Kode Booking (`Red Hat Mono`) + StatusBadge (5 state), Total Tagihan, Kartu Bank BCA + Tombol Salin Rekening, File Dropzone (`JPG/PNG/PDF <= 2MB`) + Preview, Tombol Primer `Kirim Bukti Pembayaran` (Mobile: Sticky Bottom CTA) | Kode booking, jadwal sewa, status pembayaran, total tagihan (DP/Lunas), nomor rekening resmi Manvirza, nama file/status bukti |
| 6 | `login_register_desktop` & `login_register_mobile` | Desktop & Mobile | Pintu autentikasi tunggal pelanggan & staff internal (Masuk, Daftar Akun pelanggan, Lupa Password) | Centered Auth Card, Logo Resmi Slate-Blue, Tab Switcher (`Masuk` / `Daftar Akun`), Form Input (`Email`, `Password`, `Nama`, `No. HP`, `Tipe Akun`), Tautan `Lupa password?`, Tombol Primer Amber | Form kredensial, pesan validasi/error, daftar akun demo (opsional helper terarah untuk uji coba) |
| 7 | `customer_dashboard_history_desktop` & `customer_dashboard_history_mobile` | Desktop & Mobile | Workspace pelanggan: ringkasan pesanan aktif, progress 4 langkah, tabel riwayat penyewaan | Logged-in Topbar + User Avatar Pill, 3 KPI Cards (Aktif, Menunggu Verifikasi, Selesai), Active Order Highlight + 4-Step Progress Tracker, Tabel Riwayat Penyewaan (Mobile: Stacked Order Cards) | Nama user, `booking_code`, ringkasan alat, rentang tanggal, status pesanan & pembayaran, total tagihan, aksi ke detail/bayar |
| 8 | `ai_assistant_desktop` | Desktop (Responsif Mobile) | Asisten digital tanya-jawab spesifikasi, harga, SOP, dan syarat sewa berbasis Knowledge Base resmi + eskalasi WhatsApp | Topbar Publik, AI Context Header (`Brand Slate` + Status Indicator), Conversation Thread (`aria-live="polite"`), Rich Equipment Reference Card di dalam bubble AI, Honest Fallback WhatsApp Card, Quick Prompt Chips, Chat Input Form | Riwayat tanya jawab user & AI, kartu referensi alat + ketersediaan stok, tautan WhatsApp `+62 815-3333-8083` |
| 9 | `admin_warehouse_console_desktop` & `warehouse_operations_mobile` | Desktop & Mobile | Konsol operasional internal berbasis RBAC: overview KPI, verifikasi bayar, alokasi unit fisik (`asset_code`), serah terima, pengembalian, inspeksi teknisi, laporan | Dark Slate Fixed Sidebar (`240px`) + Role Badge + Badge Counter, Topbar + Search `booking_code`/`asset_code`, 4 KPI Cards (Unit Tersedia, Sedang Disewa, Perlu Verifikasi, Terlambat), Filter Tabs Status, Operational Queue DataTable (Mobile: Stacked Warehouse Cards), Right Inspection/Handover Slide-Over Panel | Jumlah unit fisik per status, antrean pesanan masuk, bukti transfer, dropdown alokasi `asset_code`, status terlambat (`bg-light-error-container/30`), form aksi verifikasi/serah terima/kembali |
| 10 | `style_guide_manvirza_equipment` | Referensi Sistem Desain | Dokumentasi visual resmi token warna, logo varian terang/gelap, badge status baku, skala tipografi, radius, spacing, dan varian tombol | Swatch Grid, Typography Specimen, StatusBadge Showcase, Control Variants | Nilai hex token, font (`Plus Jakarta Sans`, `Instrument Sans`, `Red Hat Mono`), rasio kontras WCAG AA |

---

## 2. Halaman Tambahan dari PRD & Design Brief yang Melengkapi Konsol & Publik
Agar seluruh 15 modul MVP di PRD berfungsi 100% tanpa halaman yatim (*dead links* pada navbar/sidebar), sistem juga mengimplementasikan layar-layar berikut dengan gaya visual identik dari Style Guide Stitch:

### A. Halaman Publik & Pelanggan
1. **Promo Aktif (`/promotions.php`):** Daftar promo aktif (`start_date <= TODAY <= end_date`), promo paket PriceList, otomatis menyembunyikan promo kedaluwarsa (FR-90).
2. **Tentang & SOP (`/about.php`):** Profil Manvirza Media Sinema, alur 10 tahap penyewaan, Syarat & Ketentuan resmi (Pricelist hal. 50–51), ketentuan denda & Guard Fee.
3. **Kontak & Lokasi (`/contact.php`):** Alamat operasional Sleman, jam layanan pengambilan (`15.00–01.00 WIB`), WhatsApp, Instagram, YouTube, dan formulir/pintasan bantuan.
4. **Detail Transaksi & Profil Pelanggan (`/account/order.php`, `/account/profile.php`):** Rincian unit fisik, breakdown denda/DP/pelunasan, cetak invoice HTML, serta ubah profil & password.
5. **Reset Password (`/forgot-password.php`):** Mekanisme pemulihan/pengaturan ulang password akun (FR-09).

### B. Halaman Modular Konsol Internal (`/admin/*.php` berbasis RBAC)
1. **Overview & Antrean (`/admin/index.php`)** — Sesuai persis `admin_warehouse_console_desktop`
2. **Manajemen Pemesanan (`/admin/bookings.php`)** — Semua booking, filter status, konfirmasi/pembatalan
3. **Verifikasi Pembayaran (`/admin/payments.php`)** — Antrean bukti transfer, pratinjau gambar/PDF, Verifikasi Lunas / Tolak + alasan
4. **Serah Terima & Pengembalian (`/admin/rentals.php`)** — Alokasi `asset_code`, catat keluar (`pickup_date`), catat kembali (`actual_return_date`), kalkulasi otomatis keterlambatan & denda
5. **Katalog & Kategori (`/admin/catalog.php`)** — CRUD jenis peralatan (`equipment`), kategori (`categories`), upload foto alat
6. **Inventaris Unit Fisik (`/admin/inventory.php`)** — CRUD unit berseri (`equipment_units`), status 6 state, dan log audit (`inventory_logs`)
7. **Inspeksi & Maintenance Teknisi (`/admin/maintenance.php`)** — Tiket alat *Dalam Pemeriksaan* / *Rusak* / *Dalam Perbaikan*, pembaruan kelayakan sewa
8. **Manajemen Promosi (`/admin/promotions.php`)** — CRUD promo oleh Marketing/Admin
9. **AI Knowledge Base (`/admin/knowledge-base.php`)** — CRUD dokumen KB, status akses (`public`/`restricted`), dan re-index
10. **Laporan Operasional (`/admin/reports.php`)** — Rekap transaksi, peminjaman, pengembalian, kondisi alat, filter rentang tanggal & kategori + cetak laporan
11. **Pengguna, Role & Pengaturan (`/admin/users.php`, `/admin/settings.php`)** — CRUD akun user, penugasan 11 role, profil perusahaan Manvirza

