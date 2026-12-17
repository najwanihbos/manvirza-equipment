# DESIGN BRIEF — MANVIRZA EQUIPMENT
**Digital Equipment Rental & Management Platform**  
**Mitra:** Manvirza Media Sinema (Sleman, D.I. Yogyakarta)  
**Target Stack:** Google Stitch → Slicing Antigravity (PHP, HTML, CSS, JS, MySQL)  
**Dokumen Acuan:** PRD MANVIRZA Equipment (MVP – Full System) & Aset Logo Resmi (`#1E2E3A` / `#E3E6E5`)

---

## 1. Design Principles (3 Aturan Wajib UI)

### Prinsip 1: *Availability-First Clarity* (Kejelasan Ketersediaan Sebelum Komitmen)
Dalam penyewaan alat produksi, ketakutan terbesar penyewa (mahasiswa maupun PH) adalah memesan alat yang ternyata bentrok jadwal di hari-H produksi. **Aturan wajib:** Setiap elemen yang menampilkan peralatan (kartu katalog, halaman detail, keranjang, hingga tabel admin) wajib memprioritaskan status ketersediaan berbasis tanggal dan jumlah unit fisik yang tersisa secara eksplisit—bukan sekadar label "Tersedia/Kosong" statis. Harga sewa dan tombol aksi utama tidak boleh terpisah dari indikator stok/periode sewa.

### Prinsip 2: *Dual-Speed Ergonomics* (Satu Bahasa Visual, Dua Kecepatan Kerja)
Platform ini melayani dua kutub pengguna yang kontras: **Pelanggan (Raka)** yang butuh eksplorasi visual meyakinkan dan checkout cepat, serta **Tim Internal/Gudang (Dimas)** yang butuh kepadatan data tinggi untuk mencatat puluhan `asset_code`, serah terima, dan inspeksi kerusakan tanpa banyak klik. **Aturan wajib:** Halaman publik menggunakan ritme editorial yang lega dan visual-led, sedangkan Dashboard Internal menggunakan *high-density operational layout* dengan hierarki tabular yang ketat, shortcut filter status, dan aksi 1–2 klik—namun keduanya tetap berbagi token warna, tipografi, dan komponen status yang identik agar transisi kognitif nol.

### Prinsip 3: *Zero-Ambiguity State & Auditability* (Status Tunggal yang Tegas & Terlacak)
PRD menuntut pemisahan data jenis alat (`equipment`) dan unit fisik (`equipment_units`), serta alur 10 tahap dari booking hingga pengembalian/perbaikan. **Aturan wajib:** Tidak boleh ada status yang ambigu atau hanya dibedakan oleh warna saja. Setiap status pembayaran (5 state), status unit inventaris (6 state), dan status booking wajib menggunakan kombinasi **warna semantik + ikon/indikator + label teks baku**, serta menampilkan jejak waktu/aktor (*audit trail*) pada tampilan internal untuk mencegah kesalahan serah terima atau penghapusan alat yang sedang disewa.

---

## 2. Visual Direction

### Mood & Karakter
**"Precision Cinema Utility"** — Perpaduan antara ketegasan teknis peralatan sinema profesional (bodi kamera matte-black, cincin fokus logam, flight-case abu-abu) dengan kejelasan sistem operasional modern yang bersih dan dapat dipercaya.  
- **Mengapa bukan tema "toko online biasa" atau "neon gaming/cyberpunk"?** Manvirza menyewakan aset bernilai puluhan hingga ratusan juta rupiah kepada mahasiswa, kru produksi, hingga Production House. Tampilan yang terlalu "ramai/playful" menurunkan persepsi profesionalisme, sedangkan tampilan serba gelap (*full dark mode* di semua halaman) akan melelahkan mata staff gudang dan admin yang bekerja berjam-jam membaca tabel transaksi dan laporan.
- **Solusi:** **Light-First Operational Canvas** (`#F8FAFC` / `#FFFFFF`) sebagai fondasi utama agar foto produk tetap kontras dan tabel admin mudah dipindai, dipadukan dengan **Deep Cinema Slate** (`#1E2E3A`—diambil langsung dari logo biru-abu resmi Manvirza) pada *header/hero showcase*, navigasi utama, dan area fokus AI Assistant.

### Referensi Visual
1. **ShareGrid / LensRentals** — Cara menyajikan *equipment card* dengan tarif harian yang jelas, filter kategori teknis (Camera, Lens, Lighting, Audio, Grip), serta *date-range availability checker* sebelum masuk keranjang.
2. **ARRI / Sony Cine Product Pages** — Penggunaan ruang kosong yang terstruktur, tabel spesifikasi teknis yang rapi dengan angka monospace, dan pencahayaan visual yang serius.
3. **Linear / Stripe Dashboard** — Untuk sisi Admin & Gudang: tabel padat namun bernapas, *status pill* yang konsisten, *command-style search*, dan *slide-over detail drawer* agar staff tidak kehilangan konteks daftar saat memeriksa satu pesanan.

### Apa yang Wajib Dihindari
- **Gradien dekoratif warna-warni / glassmorphism berlebihan:** Mengganggu keterbacaan angka harga, kode aset, dan badge ketersediaan.
- **Kartu produk dengan informasi menumpuk:** Jangan menaruh deskripsi panjang, 5 badge sekaligus, dan rating palsu di *catalog card*. Cukup foto, kategori, nama alat, harga/hari, dan indikator unit tersedia.
- **Placeholder foto generik atau aspek rasio acak:** Semua foto alat harus berada dalam kontainer rasio konsisten (`4:3` untuk katalog, `1:1` untuk thumbnail tabel/keranjang) dengan latar belakang netral terang (`#F1F5F9`) agar siluet alat kamera/lighting terlihat bersih.
- **Chatbot mengambang yang menutupi tombol CTA checkout di mobile:** AI Assistant tidak boleh menghalangi *sticky booking bar* pada layar kecil.

---

## 3. Design Tokens

### 3.1 Palet Warna & Justifikasi

| Token | Hex | Peran & Alasan Pemilihan |
| :--- | :--- | :--- |
| `--brand-primary` | `#1E2E3A` | **Deep Cinema Slate.** Diambil langsung dari warna logo resmi *Manvirza Media Sinema (Blue)*. Memberi kesan kokoh, sinematik, dan berwibawa tanpa sekeras hitam murni (`#000000`). Dipakai untuk navbar, footer, hero showcase, dan logo varian gelap. |
| `--brand-primary-hover` | `#2B4152` | State hover/interaksi pada elemen berlatar `--brand-primary`. |
| `--brand-accent` | `#D97706` | **Tungsten Amber.** Terinspirasi dari indikator lampu *recording/tally* dan suhu warna lampu tungsten 3200K di set film. Kontras tinggi terhadap `#1E2E3A` maupun `#FFFFFF`. Dipakai **hemat** hanya untuk CTA primer ("Sewa Sekarang", "Ajukan Pemesanan", "Bayar") dan sorotan promo aktif. |
| `--brand-accent-hover` | `#B45309` | State hover/pressed untuk CTA primer agar tetap memenuhi kontras teks putih >= 4.5:1. |
| `--brand-secondary` | `#0284C7` | **Optical Cobalt.** Dipakai untuk tautan teks, *focus ring*, tab aktif, dan penanda fitur AI Assistant agar terpisah secara visual dari aksi transaksi (Amber). |
| `--bg-canvas` | `#F8FAFC` | Latar belakang utama halaman publik & dashboard. Lebih lembut daripada putih murni untuk mengurangi *eye strain* staff operasional. |
| `--bg-surface` | `#FFFFFF` | Permukaan kartu katalog, modal, tabel data, dan panel form. |
| `--bg-surface-muted` | `#F1F5F9` | Latar kotak foto alat, zebra-stripe halus, dan input disabled. |
| `--bg-dark-showcase` | `#0F172A` | Latar khusus *hero banner* beranda, seksi promo sinema, dan container logo versi abu-abu (`#E3E6E5`). |
| `--text-primary` | `#0F172A` | Teks judul dan isi utama (rasio kontras ~17:1 di atas `#FFFFFF`). |
| `--text-secondary` | `#475569` | Label metadata, subjudul, deskripsi sekunder (kontras ~7.5:1 di atas `#FFFFFF`). |
| `--text-muted` | `#64748B` | Placeholder & caption non-kritis (kontras ~4.7:1 di atas `#FFFFFF`, tetap lolos WCAG AA). |
| `--border-subtle` | `#E2E8F0` | Garis pemisah kartu, tabel, dan divider layout. |
| `--border-strong` | `#CBD5E1` | Border input form saat default agar batas input terlihat jelas. |

**Warna Semantik Status (Wajib untuk 5 Status Pembayaran & 6 Status Inventaris):**
- **Success / Tersedia / Berhasil:** Text `#065F46`, Bg `#ECFDF5`, Border `#A7F3D0`
- **Warning / Menunggu Verifikasi / Dipesan / Dalam Pemeriksaan:** Text `#92400E`, Bg `#FFFBEB`, Border `#FDE68A`
- **Info / Sedang Disewa / Dalam Perbaikan:** Text `#1E40AF`, Bg `#EFF6FF`, Border `#BFDBFE`
- **Danger / Rusak / Gagal / Terlambat:** Text `#991B1B`, Bg `#FEF2F2`, Border `#FECACA`
- **Neutral / Nonaktif / Dibatalkan:** Text `#334155`, Bg `#F1F5F9`, Border `#CBD5E1`

### 3.2 Tipografi & Justifikasi

- **Font Display & Headings:** `Plus Jakarta Sans` (Weights: 600, 700)  
  *Alasan:* Memiliki proporsi geometris modern yang selaras dengan karakter huruf tebal-membulat pada logo **MANVIRZA**, namun tetap sangat tajam untuk judul katalog berbahasa Indonesia dan Inggris (*camera gear terms*).
- **Font Body & UI:** `Inter` (Weights: 400, 500, 600)  
  *Alasan:* Standar keterbacaan tinggi untuk antarmuka padat informasi (tabel admin, form checkout, daftar spesifikasi, dan percakapan AI Assistant).
- **Font Monospace:** `JetBrains Mono` (Weights: 400, 500)  
  *Alasan:* Wajib dipakai untuk `booking_code` (mis. `MVZ-20261202-041`), `asset_code` unit fisik (`CAM-FX3-02`), nominal harga (`Rp 350.000`), tanggal sewa, dan durasi agar angka sejajar lurus (*tabular-nums*) saat dibandingkan di tabel maupun invoice.

**Skala Tipografi (Base 16px / `1rem`):**
- `display-lg`: `2.5rem` (40px) / line-height `1.15` / tracking `-0.02em` — Hero Headline
- `h1`: `1.875rem` (30px) / line-height `1.2` / tracking `-0.015em` — Judul Halaman
- `h2`: `1.375rem` (22px) / line-height `1.3` — Judul Seksi / Modal
- `h3`: `1.125rem` (18px) / line-height `1.35` — Nama Alat di Detail / Card Title
- `body-md`: `0.9375rem` (15px) / line-height `1.55` — Teks utama & deskripsi
- `body-sm`: `0.8125rem` (13px) / line-height `1.45` — Tabel admin, metadata, helper text
- `caption`: `0.75rem` (12px) / line-height `1.35` — Badge status, label kecil

### 3.3 Spacing, Radius & Elevation

- **Spacing Scale (Base 4px):** `4px` (`space-1`), `8px` (`space-2`), `12px` (`space-3`), `16px` (`space-4`), `24px` (`space-6`), `32px` (`space-8`), `48px` (`space-12`), `64px` (`space-16`).
  - Padding dalam kartu katalog: `16px`. Padding panel/tabel admin: `20px–24px`. Jarak antar seksi publik: `48px–64px`.
- **Border Radius:**
  - `radius-sm`: `6px` (Input, badge status, tombol kecil, thumbnail)
  - `radius-md`: `10px` (Kartu peralatan, panel tabel, dropdown)
  - `radius-lg`: `14px` (Modal, drawer, kartu promo, bubble chat AI)
  - `radius-full`: `9999px` (Avatar, pill filter kategori)
- **Shadow (Halus, berbasis border):**
  - `shadow-xs`: `0 1px 2px rgba(15, 23, 42, 0.05)` — Kartu default & input
  - `shadow-md`: `0 4px 12px rgba(15, 23, 42, 0.08)` — Hover kartu katalog & dropdown
  - `shadow-lg`: `0 12px 32px rgba(15, 23, 42, 0.14)` — Modal, Sticky Checkout Drawer, AI Panel

---

## 4. Screen Inventory (Lengkap Sesuai PRD & RBAC)

Untuk menjaga efisiensi pengembangan PHP/MySQL tanpa menduplikasi halaman untuk 10 role, arsitektur layar dibagi menjadi **3 zona** dengan hak akses berbasis *permission* (bukan 10 aplikasi terpisah):

### Zona A: Halaman Publik & Eksplorasi (8 Screen)
1. **Homepage (`/`):** Pintu masuk utama; menampilkan value proposition Manvirza, promo aktif, kategori populer (Kamera, Lensa, Lighting, Audio, Grip), peralatan unggulan, cara sewa ringkas, dan akses cepat AI Assistant.
2. **Equipment Catalog (`/catalog`):** Daftar seluruh peralatan dengan *live search*, filter kategori, filter rentang tanggal ketersediaan, dan pengurutan harga.
3. **Equipment Detail (`/catalog/:id`):** Galeri foto alat, spesifikasi teknis, harga sewa, jumlah unit tersedia untuk tanggal terpilih, rekomendasi paket/aksesori, dan tombol tambah ke keranjang.
4. **Promotion Page (`/promotions`):** Daftar promo aktif yang dikelola Marketing (promo yang sudah berakhir otomatis disembunyikan sesuai FR-90).
5. **AI Assistant Page (`/assistant`):** Antarmuka percakapan penuh untuk tanya jawab spesifikasi, pricelist, SOP penyewaan, dan panduan troubleshooting berbasis Knowledge Base Manvirza.
6. **About Us & Services (`/about`):** Profil resmi Manvirza Media Sinema, alur layanan, SOP ringkas, dan portofolio/kredibilitas studio.
7. **Contact & Location (`/contact`):** Alamat Sleman, peta lokasi, jam operasional, nomor telepon/WhatsApp (`+62 815-3333-8083`), dan Instagram (`@manvirzaequipment`).
8. **Auth — Login, Register & Reset Password (`/login`, `/register`, `/forgot-password`):** Autentikasi pelanggan & staff (satu pintu login dengan redirect otomatis sesuai role).

### Zona B: Customer Workspace (6 Screen)
9. **Customer Dashboard (`/account`):** Ringkasan pesanan aktif (menunggu bayar, sedang disewa, jadwal pengembalian terdekat) & pintasan cepat.
10. **Rental Cart (`/cart`):** Daftar alat yang dipilih, pengaturan kuantitas unit, pemilih tanggal mulai–selesai sewa, pengecekan stok real-time per periode, dan estimasi total biaya.
11. **Checkout & Order Confirmation (`/checkout`):** Konfirmasi data penyewa, catatan produksi, ringkasan biaya final, dan pembuatan `booking_code`.
12. **Payment & Upload Proof (`/payment/:booking_code`):** Informasi metode pembayaran, nominal tagihan, unggah bukti transfer manual, serta status verifikasi pembayaran.
13. **Rental History & Transaction Detail (`/account/orders`, `/account/orders/:code`):** Daftar riwayat sewa, status transaksi, rincian alat, status pengembalian, dan bukti/invoice pembayaran.
14. **Profile & Account Settings (`/account/profile`):** Pengaturan nama, nomor HP/WhatsApp, dan ubah password.

### Zona C: Internal Operations Console (11 Screen Modular Berbasis RBAC)
*Seluruh role internal (Administrator, Pengelola Alat, Staff Gudang, Teknisi, Supervisor Gudang, Tim Operasional, Customer Relationship, Marketing) masuk ke konsol yang sama, namun sidebar & aksi tombol menyesuaikan `role_permissions`.*
15. **Admin Overview Dashboard (`/admin`):** KPI operasional real-time (alat tersedia vs disewa, pesanan baru menunggu konfirmasi, pembayaran menunggu verifikasi, pengembalian jatuh tempo/terlambat hari ini).
16. **Booking & Transaction Management (`/admin/bookings`):** Daftar semua pemesanan masuk, filter status, detail pesanan, dan pembaruan status transaksi.
17. **Payment Verification (`/admin/payments`):** Antrean verifikasi bukti transfer manual (Setujui / Tolak dengan alasan) + sinkronisasi status pesanan.
18. **Rental Handover & Return (`/admin/rentals`):** Pencatatan serah terima alat keluar (mengikat `asset_code` unit fisik ke pesanan) dan pencatatan pengembalian aktual + penanda keterlambatan.
19. **Catalog & Category Management (`/admin/catalog`):** CRUD jenis peralatan (`equipment`), unggah foto, spesifikasi, harga sewa, dan manajemen kategori.
20. **Inventory & Unit Tracking (`/admin/inventory`):** Manajemen unit fisik (`equipment_units`), kode aset unik, status 6 kondisi, serta log riwayat pergerakan (`inventory_logs`).
21. **Maintenance & Technician Check (`/admin/maintenance`):** Antrean alat berstatus *Dalam Pemeriksaan* / *Rusak* / *Dalam Perbaikan* bagi Teknisi untuk memperbarui catatan kerusakan dan kelayakan sewa kembali.
22. **Promotion Management (`/admin/promotions`):** CRUD promo & penjadwalan `start_date`–`end_date` (khusus Marketing & Admin).
23. **AI Knowledge Base Management (`/admin/knowledge-base`):** Unggah dan kelola dokumen resmi (Pricelist, SOP, Manual, FAQ), status indexing, serta pengaturan hak akses dokumen rahasia (FR-73–75).
24. **Operational Reports (`/admin/reports`):** Laporan peminjaman, pengembalian, kondisi alat, dan rekap transaksi dengan filter rentang tanggal & kategori.
25. **User, Role & System Settings (`/admin/users`, `/admin/settings`):** CRUD akun, assignment role & permission, serta pembaruan profil perusahaan Manvirza.

---

## 5. User Flow (Langkah demi Langkah Journey Utama)

### Journey 1: Penyewaan Alat oleh Pelanggan (Discovery → Paid Booking)
1. **Masuk & Eksplorasi:** Pelanggan membuka Homepage atau langsung ke `/catalog`.
2. **Filter Ketersediaan:** Pelanggan memilih tanggal mulai & selesai sewa di *Availability Bar* + kategori (mis. *Kamera*). Sistem menyaring alat yang unit fisiknya tersedia pada rentang tanggal tersebut.
3. **Inspeksi Alat:** Pelanggan klik kartu alat → masuk `/catalog/:id`, membaca spesifikasi, melihat sisa unit tersedia, lalu klik **"Tambah ke Keranjang"**. (Bisa mengulang untuk menambah lensa/lighting).
4. **Review Keranjang (`/cart`):** Pelanggan menyesuaikan jumlah unit. Jika belum login, saat klik **"Lanjut ke Checkout"**, sistem mengarahkan ke `/login` lalu otomatis kembali ke `/checkout`.
5. **Konfirmasi & Penguncian Stok (`/checkout`):** Pelanggan mengisi/memverifikasi data pemesan dan klik **"Buat Pesanan"**. Sistem melakukan *availability lock* (mencegah *double booking* bersamaan), membuat `booking_code`, dan mengarahkan ke halaman pembayaran.
6. **Pembayaran (`/payment/:code`):** Pelanggan memilih metode bayar, mengunggah file bukti transfer (JPG/PNG/PDF maks 2MB), lalu klik **"Kirim Bukti Pembayaran"**. Status berubah menjadi *Menunggu Verifikasi*.
7. **Pantau Status:** Pelanggan diarahkan ke `/account/orders/:code` untuk memantau hingga admin memverifikasi pembayaran dan status berubah menjadi *Berhasil / Siap Diambil*.

### Journey 2: Konsultasi AI Assistant & Eskalasi Manusia
1. **Akses AI:** Pelanggan mengklik ikon/menu **AI Assistant** (dari navbar atau tombol bantu di halaman detail alat).
2. **Ajukan Pertanyaan:** Pelanggan mengetik pertanyaan (mis. *"Apakah Sony FX3 sudah termasuk baterai dan kartu memori?"* atau *"Syarat sewa untuk mahasiswa apa saja?"*).
3. **Proses & Jawaban Berbasis KB:** AI mencari di `knowledge_base` Manvirza.
   - *Jika ditemukan:* AI menjawab ringkas beserta tautan ke halaman alat atau SOP terkait.
   - *Jika tidak ditemukan di KB (FR-74 & FR-75):* AI menyatakan dengan jujur bahwa informasi tidak tersedia di basis pengetahuan dan menampilkan tombol langsung **"Hubungi Tim Manvirza via WhatsApp"** (`+62 815-3333-8083`) dengan teks pertanyaan yang sudah terisi otomatis.

### Journey 3: Operasional Gudang — Serah Terima, Pengembalian & Inspeksi Teknisi
1. **Persiapan Order:** Staff Gudang membuka `/admin/rentals` → tab *Siap Diambil* (pesanan dengan pembayaran *Berhasil*).
2. **Serah Terima Keluar:** Staff membuka detail pesanan, memilih `asset_code` unit fisik spesifik yang diserahkan (mis. `CAM-FX3-01`), mencatat tanggal/jam ambil aktual, dan klik **"Konfirmasi Alat Keluar"**. Status unit otomatis berubah menjadi *Sedang Disewa* dan tercatat di `inventory_logs`.
3. **Pengembalian Alat:** Saat pelanggan mengembalikan barang, Staff membuka pesanan terkait di tab *Sedang Disewa*, mencatat `actual_return_date` (sistem otomatis menandai *Terlambat* jika melewati `end_date`), dan memilih kondisi awal:
   - *Baik:* Status unit menjadi *Dalam Pemeriksaan* (atau langsung *Tersedia* sesuai kebijakan), transaksi *Selesai*.
   - *Ada Masalah / Rusak:* Status unit otomatis terkunci menjadi *Rusak* / *Dalam Pemeriksaan* dan membuat tiket di `/admin/maintenance`.
4. **Tindak Lanjut Teknisi:** Teknisi membuka `/admin/maintenance`, memeriksa unit fisik, menulis `issue_description`, memperbarui `repair_status`. Setelah perbaikan selesai, Teknisi mengubah status unit kembali menjadi *Tersedia*.

### Journey 4: Verifikasi Pembayaran & Manajemen Promo (Admin / CR / Marketing)
1. **Verifikasi Pembayaran:** Admin/Tim Operasional membuka `/admin/payments`, memfilter status *Menunggu Verifikasi*, membuka modal pratinjau bukti transfer, mencocokkan nominal dengan total pesanan, lalu klik **"Verifikasi Lunas"** (atau **"Tolak"** dengan catatan alasan yang tampil di dashboard pelanggan).
2. **Publikasi Promo:** Marketing membuka `/admin/promotions`, membuat promo baru dengan judul, deskripsi, diskon, serta `start_date` dan `end_date`. Sistem otomatis menayangkan promo di Homepage & `/promotions` selama periode aktif, dan menyembunyikannya saat `end_date` terlewati.

---

## 6. Layout per Screen (Section, Hierarki, Primary Action & Komponen)

| Screen | Struktur Section & Hierarki Visual | Primary Action | Komponen Utama |
| :--- | :--- | :--- | :--- |
| **Homepage** | 1. Top Navbar (Logo + Menu + Cart + Login)<br>2. Hero Showcase (Dark Slate `#0F172A`, Headline + Quick Date/Search Bar)<br>3. Active Promo Strip (jika ada promo aktif)<br>4. Category Grid (5–6 kategori utama)<br>5. Featured Equipment Grid (4–8 alat)<br>6. 4-Step How to Rent + CTA AI Assistant<br>7. Footer Resmi Manvirza | **"Cari Alat Tersedia"** / **"Jelajahi Katalog"** | `Navbar`, `HeroSearchBar`, `PromoBanner`, `CategoryCard`, `EquipmentCard`, `Footer` |
| **Equipment Catalog** | 1. Compact Header + Date-Range Availability Bar (sticky di atas)<br>2. Layout 2 Kolom: Sidebar Filter (260px: Kategori, Rentang Harga, Status) + Main Grid (3–4 kolom kartu alat) + Pagination | **"Cek Ketersediaan"** / **"+ Keranjang"** | `AvailabilityBar`, `FilterSidebar`, `EquipmentCard`, `Pagination`, `EmptyState` |
| **Equipment Detail** | 1. Breadcrumb<br>2. Split 2 Kolom: Kiri = Galeri Foto (`4:3` + thumbnails); Kanan = Nama, Kategori, Harga/hari, Date Picker + Cek Unit Tersedia, Qty Stepper, CTA Tambah ke Keranjang, Link Tanya AI<br>3. Tabs: Deskripsi & Spesifikasi Teknis (tabel 2 kolom) & Syarat Sewa<br>4. Alat Terkait | **"Tambah ke Keranjang"** (Tungsten Amber) | `ImageGallery`, `DateRangePicker`, `StockBadge`, `QtyStepper`, `SpecTable`, `EquipmentCard` |
| **Rental Cart & Checkout** | Layout 2 Kolom (70% Kiri / 30% Kanan):<br>- Kiri: Daftar item (foto, nama, `asset` info, stepper jumlah, hapus) + Form Data Pemesan & Catatan<br>- Kanan (Sticky): Ringkasan Biaya (Subtotal, durasi hari, estimasi total) + CTA Utama | **"Lanjut ke Checkout"** / **"Buat Pesanan"** | `CartItemRow`, `DateRangePicker`, `OrderSummaryCard`, `InlineAlert` |
| **Payment Page** | Single Centered Container (max-width `680px`):<br>1. Status Banner & Kode Booking (`JetBrains Mono`)<br>2. Rincian Total Tagihan + Salin Nomor Rekening/QRIS<br>3. Area Upload Bukti Transfer (Drag & Drop + Preview)<br>4. Riwayat Status Verifikasi | **"Kirim Bukti Pembayaran"** | `StatusBadge`, `CopyField`, `FileUploader`, `OrderSummaryMini` |
| **AI Assistant** | 1. Header Konteks (Logo AI + Indikator "Berbasis Knowledge Base Resmi Manvirza")<br>2. Area Percakapan (Bubble User di kanan, Bubble AI di kiri dengan sitasi dokumen sumber/link alat)<br>3. Quick Prompt Chips ("Cara sewa", "Paket kamera", "Lokasi")<br>4. Input Bar + Tombol Eskalasi WhatsApp | **"Kirim Pertanyaan"** | `ChatBubble`, `PromptChips`, `ChatInput`, `WhatsAppFallbackCard` |
| **Admin Overview** | Sidebar Kiri Tetap (240px, Dark Slate `#1E2E3A`) + Topbar (Role Badge & User Menu):<br>1. 4 KPI Cards (Total Unit, Sedang Disewa, Perlu Verifikasi, Jatuh Tempo/Terlambat)<br>2. 2 Panel Operasional: Antrean Pesanan & Pembayaran Terbaru + Alat Bermasalah/Maintenance | **"Verifikasi Sekarang"** / **"Proses Serah Terima"** | `AdminSidebar`, `KPICard`, `DataTable`, `StatusBadge`, `SlideOverDrawer` |
| **Inventory & Rental Mgmt** | 1. Header + Tombol Tambah/Catat<br>2. Filter Tabs Status + Search (`booking_code` / `asset_code`)<br>3. Full-width Operational DataTable dengan kolom aksi cepat<br>4. Slide-Over Drawer untuk detail unit, pilihan `asset_code`, & form inspeksi pengembalian | **"Tambah Alat"** / **"Catat Pengembalian"** | `FilterTabs`, `SearchInput`, `DataTable`, `AssetCodeSelector`, `InspectionModal` |

---

## 7. Component Library (Reusable Components, Variants & States)

1. **`Button`**
   - *Variants:* `primary` (Tungsten Amber `#D97706`), `secondary` (Deep Slate `#1E2E3A`), `outline` (Border `#CBD5E1`), `ghost`, `danger` (Merah untuk tolak/hapus).
   - *States:* `default`, `hover`, `active`, `focus-visible` (2px ring `#0284C7`), `disabled` (opacity 50%, cursor not-allowed), `loading` (spinner + label terkunci mencegah double-submit).
2. **`EquipmentCard`**
   - *Variants:* `catalog-grid` (vertikal), `compact-row` (horizontal untuk hasil AI/rekomendasi).
   - *States:* `available` (tombol aktif), `limited` (badge kuning "Sisa 1 unit"), `unavailable` (foto agak redup + badge merah "Tidak Tersedia di Tanggal Ini" + tombol nonaktif).
3. **`StatusBadge`**
   - *Variants:* `payment` (5 state PRD), `inventory` (6 state PRD), `booking` (Pending, Confirmed, Active, Overdue, Completed, Cancelled).
   - *Aturan:* Selalu memiliki dot/ikon + teks huruf kapital awal + warna semantik kontras AA.
4. **`AvailabilityDatePicker`**
   - *Variants:* `inline-bar` (di Katalog), `card-widget` (di Detail Alat).
   - *States:* `empty` (belum pilih tanggal), `valid-range`, `invalid-range` (tanggal selesai < tanggal mulai ditolak langsung dengan pesan merah sesuai Edge Case #8).
5. **`DataTable` (Internal Console)**
   - *Variants:* `standard` (transaksi/laporan), `compact-dense` (daftar unit `asset_code`).
   - *States:* `loaded`, `loading-skeleton`, `empty-search`, `row-selected`, `overdue-highlight` (baris berlatar merah tipis `#FEF2F2` untuk pengembalian terlambat).
6. **`FileUploader` (Foto Alat & Bukti Bayar)**
   - *States:* `idle`, `drag-over`, `uploading` (progress bar), `preview` (nama file, ukuran, thumbnail, tombol ganti), `error-format` (menolak ekstensi/ukuran tidak valid sesuai Edge Case #20).
7. **`SlideOverDrawer` & `ModalDialog`**
   - *Penggunaan:* Drawer kanan (`480px–600px`) untuk memeriksa detail pesanan/bukti bayar tanpa meninggalkan tabel; Modal (`440px`) khusus konfirmasi destruktif (nonaktifkan alat, tolak pembayaran).
8. **`ToastNotification`**
   - *Variants:* `success`, `error`, `warning`, `info`. Muncul di kanan atas (`z-index` tertinggi), auto-dismiss 4 detik (kecuali error kritis yang butuh klik tutup).

---

## 8. State Matrix per Screen Kunci

| Screen | Empty State | Loading State | Error State | Success State | Offline / Gangguan Koneksi |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Equipment Catalog** | Ilustrasi ikon lensa + *"Tidak ada alat yang cocok dengan filter/tanggal ini"* + tombol **"Reset Filter"** | 8 buah *Skeleton Card* dengan rasio 4:3 yang sama agar layout tidak melompat (*zero CLS*) | Banner merah: *"Gagal memuat katalog dari server."* + tombol **"Muat Ulang"** | Grid terisi + badge jumlah hasil ditemukan | Banner persisten di atas: *"Koneksi terputus. Data ketersediaan mungkin tidak terbaru."* |
| **Equipment Detail & Cart** | Keranjang kosong: *"Keranjang sewamu masih kosong."* + tombol **"Lihat Katalog Alat"** | Skeleton area harga & indikator stok saat mengecek ketersediaan tanggal | Inline alert jika jumlah melebihi stok / tanggal tidak valid / race condition terkunci pengguna lain | Toast hijau *"Alat ditambahkan ke keranjang"* + angka badge keranjang di navbar bertambah | Tombol **"Buat Pesanan"** dinonaktifkan sementara + pesan *"Tidak dapat memproses pesanan saat offline."* (Edge Case #17) |
| **Payment Page** | Belum ada bukti diunggah: kotak dropzone ber-border putus-putus dengan panduan format (JPG/PNG/PDF maks 2MB) | Progress bar unggah + tombol terkunci (*"Mengunggah..."*) mencegah double-submit (Edge Case #19) | Pesan merah spesifik di bawah dropzone jika format/ukuran ditolak (Edge Case #20) atau gagal kirim | Banner hijau *"Bukti pembayaran diterima. Menunggu verifikasi admin."* + timestamp unggah | Pesan gangguan *"Unggahan gagal karena koneksi terputus. Transaksi belum dianggap lunas."* |
| **Admin Inventory & Rentals** | *"Belum ada pesanan masuk pada status ini"* / *"Belum ada unit fisik terdaftar"* | Baris *table skeleton* (6 baris) menjaga struktur kolom tetap stabil | Alert merah jika gagal menyimpan ke database / menolak penghapusan alat yang sedang disewa (Edge Case #14) | Toast konfirmasi + baris tabel langsung diperbarui statusnya + tercatat di `inventory_logs` | Banner peringatan *"Koneksi ke database/server terganggu. Perubahan terakhir belum tersimpan."* |
| **AI Assistant** | Welcome state dengan 3–4 *Quick Prompt Chips* untuk memulai percakapan | Indikator mengetik (*typing dots*) di dalam bubble AI kiri | Jika KB gagal/timeout: *"Maaf, asisten sedang mengalami gangguan."* + tombol WhatsApp Manvirza | Jawaban terformat rapi (poin/tabel mini) + kartu referensi alat terkait atau tombol WhatsApp jika info tidak ada di KB (Edge Case #15) | Input pesan dinonaktifkan dengan keterangan *"Anda sedang offline. Hubungkan internet untuk bertanya ke AI."* |

---

## 9. Responsive Behaviour

### Mobile (`< 768px`)
- **Navigasi Publik:** Topbar ringkas (Logo + Search Icon + Cart Badge + Hamburger Drawer).
- **Katalog:** Grid 1 kolom (atau 2 kolom kompak untuk card mini); Sidebar Filter berubah menjadi tombol **"Filter & Tanggal"** yang membuka *Bottom Sheet Drawer*.
- **Equipment Detail:** Galeri di atas, info & form di bawah; **Sticky Bottom Action Bar** (menampilkan harga total + tombol *"Tambah ke Keranjang"*) agar selalu terjangkau ibu jari.
- **AI Assistant:** Tombol/panel AI tidak boleh menutupi Sticky Bottom Bar di halaman Detail/Checkout; ditempatkan di menu navigasi atau *floating button* hanya pada halaman non-transaksi.
- **Admin & Gudang:** Sidebar disembunyikan ke dalam *Slide Drawer*. **Tabel operasional (pesanan & serah terima) berubah menjadi *Stacked Card List*** agar staff gudang yang mengecek barang sambil berdiri menggunakan HP tetap bisa membaca `booking_code`, `asset_code`, status, dan menekan tombol aksi tanpa *horizontal scroll* yang menyulitkan.

### Tablet (`768px – 1023px`)
- **Katalog:** Grid 2 kolom; Filter tampil sebagai *collapsible drawer* atau bar horizontal di atas.
- **Checkout & Detail:** Layout 2 kolom proporsional (`55% / 45%`).
- **Admin:** Sidebar dapat diciutkan (*icon-only rail* `72px`) untuk memberi ruang lebar bagi tabel data dengan scroll horizontal terkontrol pada kolom sekunder.

### Desktop (`>= 1024px`, max-width container `1280px` untuk Publik, `full-fluid` untuk Admin)
- **Katalog:** Sidebar filter kiri (`260px`) + Grid 3–4 kolom.
- **Checkout:** 2 kolom (`65%` form & item / `35%` sticky summary).
- **Admin:** Sidebar kiri tetap (`240px`) + Workspace utama + `SlideOverDrawer` di kanan untuk inspeksi cepat tanpa berpindah halaman.

---

## 10. Accessibility (WCAG 2.1 Level AA)

1. **Rasio Kontras:**
   - Seluruh teks utama (`#0F172A` di `#FFFFFF`) dan teks sekunder (`#475569` di `#FFFFFF`) memiliki rasio `> 7:1`.
   - Teks putih di atas `--brand-primary` (`#1E2E3A`) memiliki rasio `13.4:1`.
   - Teks putih di atas `--brand-accent` (`#D97706`) memiliki rasio `3.19:1` untuk teks normal jika terlalu terang—**keputusan tegas:** untuk tombol `--brand-accent`, gunakan teks gelap `#0F172A` **ATAU** gelapkan warna dasar tombol primer menjadi `#B45309` (rasio dengan putih = `5.02:1`, lolos AA). Kita menetapkan `#B45309` untuk latar tombol primer ber-teks putih (`#FFFFFF`) dan `#D97706` untuk aksen non-teks/border/ikon besar!
2. **Focus Order & Keyboard Navigation:**
   - Urutan `Tab` mengikuti alur visual kiri-ke-kanan, atas-ke-bawah.
   - Wajib menyediakan *"Skip to main content"* di baris pertama DOM.
   - Seluruh elemen interaktif wajib memiliki `:focus-visible` ring `2px solid #0284C7` dengan `outline-offset: 2px`.
   - Modal & Slide-Over Drawer wajib mengimplementasikan *focus trap* dan dapat ditutup dengan tombol `Esc`.
3. **Kebutuhan ARIA:**
   - **Ikon tanpa teks** (hapus item, tutup modal, menu hamburger): wajib `aria-label` yang deskriptif.
   - **Date Picker & Stepper:** Gunakan `aria-label` per tanggal/tombol tambah-kurang unit, serta `aria-invalid="true"` + `aria-describedby` yang terhubung ke pesan error validasi.
   - **Live Regions:** Perubahan jumlah keranjang, hasil filter katalog, status upload bukti bayar, dan balasan baru AI Assistant wajib dibungkus `aria-live="polite"` agar pembaca layar mengumumkan pembaruan tanpa memutus fokus pengguna.
   - **Navigasi & Status:** Gunakan `aria-current="page"` pada item menu aktif dan `role="status"` pada banner notifikasi.

---

## Catatan Keputusan Desain untuk Open Questions PRD

Agar tim pengembang (PHP/MySQL/Antigravity) memiliki patokan visual yang jelas pada MVP sebelum kebijakan final bisnis terkunci:
1. **Unit Sewa Default:** UI dirancang berbasis **tarif per hari** sebagai standar utama di kartu & date picker, namun komponen `PriceTag` mendukung label unit dinamis (`/ hari` atau `/ jam`) dari database.
2. **Pembayaran MVP:** Halaman `/payment` memprioritaskan **Transfer Bank Manual + Upload Bukti** (dengan tombol salin nomor rekening) dan blok opsi **QRIS/Payment Gateway** sebagai slot siap pakai.
3. **Pencegahan Double Submit & Race Condition:** Setiap tombol transaksi (`Buat Pesanan`, `Kirim Bukti`, `Konfirmasi Alat Keluar`) wajib langsung masuk ke state `loading` + disabled setelah 1 klik, selaras dengan Edge Case #7 dan #19 pada PRD.
