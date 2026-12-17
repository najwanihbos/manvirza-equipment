# Rencana Arsitektur & Implementasi — MANVIRZA Equipment

## 1. Daftar Fitur MVP (15 Modul Terintegrasi)
1. **Authentication & Account Recovery:** Registrasi pelanggan, login satu pintu (pelanggan & internal), logout, lupa/reset password, proteksi session & CSRF.
2. **Role-Based Access Control (RBAC):** 11 role sesuai PRD dengan matriks permission granular di backend dan navigasi dinamis.
3. **Company Profile & SOP:** Halaman profil Manvirza, syarat & ketentuan penyewaan resmi, kontak, serta manajemen profil perusahaan oleh Admin.
4. **Equipment Catalog & Categories:** Katalog dinamis dari database dengan pencarian kata kunci, filter kategori, filter rentang tanggal ketersediaan, pengurutan harga, dan pagination.
5. **Equipment Detail & Availability Engine:** Galeri foto, spesifikasi teknis, kelengkapan paket, pengecekan sisa unit fisik real-time berdasarkan periode sewa, dan estimasi biaya otomatis.
6. **Rental Cart & Checkout:** Keranjang berbasis session/database, stepper kuantitas tervalidasi stok, pilihan pembayaran Penuh vs DP 50%, opsi Equipment Guard (bila wajib/dipilih), penguncian transaksi atomik dengan `booking_code` unik (`MVZ-YYYYMMDD-XXX`).
7. **Transaction & Payment Verification:** Halaman pembayaran, instruksi transfer bank (salin rekening), upload bukti bayar (JPG/PNG/PDF <= 2MB), antrean verifikasi admin/tim operasional (Verifikasi Lunas / Tolak dengan alasan).
8. **Customer Dashboard & Rental History:** Ringkasan pesanan aktif, tracker progres 4 tahap, daftar riwayat penyewaan dengan filter/pagination, dan halaman detail transaksi / invoice.
9. **Inventory & Physical Unit Management:** Pemisahan master katalog (`equipment`) dan unit fisik berseri (`equipment_units` dengan `asset_code`), status 6 state (`tersedia`, `dipesan`, `sedang_disewa`, `dalam_pemeriksaan`, `rusak`, `dalam_perbaikan`), penonaktifan aman (cegah hapus jika sedang disewa), dan `inventory_logs`.
10. **Rental Handover & Return Operations:** Alokasi `asset_code` unit fisik, pencatatan alat keluar (`rental_records`), pencatatan pengembalian aktual (`return_records`), deteksi otomatis keterlambatan & kalkulasi denda overtime (`25%/50%/100%`) dan denda pelunasan.
11. **Technician Maintenance & Inspection:** Penanganan unit bermasalah/rusak dari pengembalian, pencatatan perbaikan, dan pengembalian status unit ke `tersedia`.
12. **AI Assistant & Knowledge Base:** Antarmuka chat interaktif yang menanyakan `knowledge_base` + katalog alat + pricelist + SOP di database MySQL secara deterministik/berbasis skor relevansi lokal (tanpa ketergantungan API berbayar eksternal), menyertakan kartu tautan alat, menolak halusinasi jika info tidak ada, serta eskalasi langsung ke WhatsApp Manvirza.
13. **Promotion Management:** CRUD promosi oleh Marketing/Admin dengan filter periode otomatis (`start_date` s/d `end_date`).
14. **Operational Reporting:** Dashboard KPI real-time serta laporan peminjaman, pengembalian, kondisi unit, dan transaksi dengan filter tanggal & kategori + versi cetak.
15. **User & Role Management:** Manajemen akun pengguna internal & pelanggan oleh Administrator.

---

## 2. Skema Database MySQL (`manvirza_equipment`, Charset `utf8mb4`)

### ERD Teks (20 Entitas + Pengaturan)
```text
roles (1) ──< role_permissions >── (1) permissions
roles (1) ──< users (N)

categories (1) ──< equipment (N)
equipment (1) ──< equipment_images (N)
equipment (1) ──< equipment_units (N)
equipment_units (1) ──< maintenance (N) >── users (technician_id)
equipment_units (1) ──< inventory_logs (N) >── users (user_id)

users (1) ──< bookings (N)
promotions (1) ──< bookings (N, nullable)
bookings (1) ──< booking_details (N) >── (1) equipment
booking_details (N) >── (0..1) equipment_units (allocated_unit_id)

bookings (1) ──< payments (N)
bookings (1) ──< rental_records (1) >── users (staff_id)
rental_records (1) ──< return_records (1) >── users (staff_id)

users (1) ──< ai_conversations (N) ──< ai_messages (N)
knowledge_base (standalone + access_status: public | restricted)
reports (saved report logs >── users created_by)
company_settings (key-value profil perusahaan & rekening bank)
```

### Ringkasan Tabel Kunci
- `roles`, `permissions`, `role_permissions`, `users` (`id`, `name`, `email`, `password`, `phone`, `identity_number`, `role_id`, `status`, `reset_token`, `created_at`)
- `categories` (`id`, `category_name`, `slug`, `icon`, `description`)
- `equipment` (`id`, `category_id`, `code_prefix`, `name`, `slug`, `description`, `specifications` JSON/text, `included_items`, `price_per_day`, `requires_guard`, `is_featured`, `status` [`aktif`|`nonaktif`])
- `equipment_units` (`id`, `equipment_id`, `asset_code` UNIQUE, `condition_status` [`baik`|`cukup`|`rusak_ringan`|`rusak_berat`], `availability_status` [`tersedia`|`dipesan`|`sedang_disewa`|`dalam_pemeriksaan`|`rusak`|`dalam_perbaikan`], `notes`)
- `equipment_images` (`id`, `equipment_id`, `image_path`, `is_primary`, `sort_order`)
- `promotions` (`id`, `title`, `code`, `description`, `discount_percent`, `start_date`, `end_date`, `status` [`aktif`|`nonaktif`])
- `bookings` (`id`, `booking_code` UNIQUE, `user_id`, `customer_name`, `customer_phone`, `start_date`, `end_date`, `duration_days`, `subtotal`, `discount_amount`, `guard_fee`, `total_price`, `payment_plan` [`full`|`dp_50`], `promotion_id`, `notes`, `status` [`menunggu_pembayaran`|`menunggu_verifikasi`|`dikonfirmasi`|`sedang_disewa`|`terlambat`|`selesai`|`dibatalkan`])
- `booking_details` (`id`, `booking_id`, `equipment_id`, `quantity`, `rental_price`, `subtotal`)
- `booking_unit_allocations` (`id`, `booking_detail_id`, `equipment_unit_id`) — Mengikat beberapa `asset_code` bila `quantity > 1`
- `payments` (`id`, `booking_id`, `payment_method`, `payment_type` [`dp`|`pelunasan`|`full`], `amount`, `payment_date`, `payment_status` [`belum_dibayar`|`menunggu_verifikasi`|`berhasil`|`gagal`|`dikembalikan`], `proof_path`, `rejection_reason`, `verified_by`, `verified_at`)
- `rental_records` (`id`, `booking_id`, `staff_id`, `pickup_date`, `identity_guarantee_type`, `identity_guarantee_note`, `handover_photo_path`, `status`, `notes`)
- `return_records` (`id`, `rental_id`, `staff_id`, `actual_return_date`, `is_late`, `late_hours`, `late_fee`, `condition_summary` [`baik`|`bermasalah`], `condition_notes`)
- `maintenance` (`id`, `equipment_unit_id`, `reported_by`, `technician_id`, `issue_description`, `repair_cost`, `repair_status` [`antrean`|`dalam_pemeriksaan`|`dalam_perbaikan`|`selesai`|`rusak_permanen`], `updated_at`)
- `inventory_logs` (`id`, `equipment_unit_id`, `user_id`, `activity`, `activity_date`, `notes`)
- `ai_conversations`, `ai_messages`, `knowledge_base`, `reports`, `company_settings`

---

## 3. Struktur Folder Proyek (`c:\xampp\htdocs\manvirzaequipmentproject\`)
```text
manvirzaequipmentproject/
├── assets/
│   ├── css/app.css                # Compiled/custom styles & design tokens (plus local Tailwind fallback/config)
│   ├── js/
│   │   ├── tailwind-browser.js    # Local Tailwind CSS browser/play engine (agar jalan offline tanpa internet)
│   │   └── app.js                 # UI interactions: date validation, stepper, file dropzone, modals, drawers, copy, toast
│   ├── img/                       # Logo resmi Manvirza & SVG/PNG ilustrasi/foto peralatan lokal
│   └── uploads/                   # Bukti bayar, foto alat, dokumen KB (dengan validasi aman)
├── config/
│   ├── app.php                    # Konfigurasi aplikasi, base URL, batas upload, aturan denda/DP
│   └── database.php               # Koneksi PDO MySQL (mengambil kredensial dari config/.env.php)
├── includes/
│   ├── auth.php                   # Session aman, login/logout, CSRF, guard role & permission
│   ├── helper.php                 # Format Rupiah/tanggal ID, status badge renderer, availability checker, audit logger
│   ├── header.php                 # HTML head + Top Navigation publik/customer + toast container
│   ├── footer.php                 # Footer resmi Manvirza
│   └── admin_layout.php           # Shell konsol internal (Dark Slate sidebar modular sesuai RBAC + topbar)
├── modules/
│   ├── catalog/                   # Fungsi query katalog, detail, kalkulasi stok per rentang tanggal
│   ├── booking/                   # Logika keranjang, checkout atomik, perhitungan harga/DP/guard
│   ├── payment/                   # Upload bukti transfer, verifikasi/tolak pembayaran
│   ├── inventory/                 # CRUD peralatan, unit fisik, log inventaris
│   ├── rental/                    # Serah terima keluar, pengembalian, kalkulasi overtime & denda
│   ├── maintenance/               # Tiket inspeksi & perbaikan teknisi
│   ├── ai/                        # Mesin pencari Knowledge Base & generator jawaban terverifikasi + log percakapan
│   ├── promotion/                 # CRUD promosi & filter promo aktif
│   ├── report/                    # Agregasi KPI & laporan periode
│   └── user/                      # Manajemen user, role, permission, dan profil perusahaan
├── admin/                         # Endpoint Konsol Internal (index, bookings, payments, rentals, catalog, inventory, maintenance, promotions, knowledge-base, reports, users, settings)
├── account/                       # Endpoint Customer Workspace (index, orders, order-detail, profile)
├── database/
│   ├── schema.sql
│   └── seed.sql
├── docs/
│   ├── ringkasan-kb.md
│   ├── inventaris-halaman.md
│   ├── rencana.md
│   ├── pertanyaan-terbuka.md
│   └── laporan-pengujian.md
├── index.php                      # Homepage
├── catalog.php                    # Equipment Catalog
├── equipment.php                  # Equipment Detail
├── cart.php                       # Rental Cart & Checkout
├── payment.php                    # Payment & Upload Proof
├── promotions.php                 # Active Promotions
├── assistant.php                  # AI Assistant
├── about.php                      # About Us & SOP
├── contact.php                    # Contact & Location
├── login.php                      # Login & Register
├── forgot-password.php            # Reset Password
├── logout.php                     # Logout handler
└── README.md
```

---

## 4. Routing & Matriks Hak Akses per Role

### Routing Utama
- Publik: `/`, `/catalog.php`, `/equipment.php?id=...`, `/promotions.php`, `/assistant.php`, `/about.php`, `/contact.php`, `/login.php`, `/forgot-password.php`, `/cart.php`
- Customer Login (`pelanggan_mahasiswa`, `kru_produksi`, `production_house`, atau role apa pun yang melakukan sewa): `/cart.php` (checkout), `/payment.php?code=...`, `/account/index.php`, `/account/order.php?code=...`, `/account/profile.php`
- Konsol Internal (`/admin/*`): Memerlukan role internal dengan permission spesifik:

| Modul / Endpoint | Admin | Pengelola Alat | Staff Gudang | Teknisi | Supervisor Gudang | Tim Operasional | Customer Rel. | Marketing | Pelanggan (3 varian) |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| Katalog, Promo, AI Publik | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Cart, Checkout, Payment, Riwayat Pribadi | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| Admin Overview (`/admin/index.php`) | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ |
| Manajemen Pemesanan (`/admin/bookings.php`) | ✅ | ❌ | 👀 | ❌ | ✅ | ✅ | ✅ | ❌ | ❌ |
| Verifikasi Bayar (`/admin/payments.php`) | ✅ | ❌ | ❌ | ❌ | ✅ | ✅ | 👀 | ❌ | ❌ |
| Serah Terima & Kembali (`/admin/rentals.php`) | ✅ | ❌ | ✅ | ❌ | ✅ | 👀 | ❌ | ❌ | ❌ |
| Katalog & Kategori (`/admin/catalog.php`) | ✅ | ✅ | ❌ | ❌ | 👀 | ❌ | ❌ | 👀 | ❌ |
| Inventaris Unit Fisik (`/admin/inventory.php`) | ✅ | ✅ | ✅ | 👀 | ✅ | ❌ | ❌ | ❌ | ❌ |
| Inspeksi & Maintenance (`/admin/maintenance.php`) | ✅ | 👀 | 👀 | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Promosi (`/admin/promotions.php`) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ | ❌ |
| Knowledge Base AI (`/admin/knowledge-base.php`) | ✅ | ✅ | ❌ | 👀 | ❌ | ✅ | ✅ | ✅ | ❌ |
| Laporan (`/admin/reports.php`) | ✅ | 👀 | 👀 | ❌ | ✅ | ✅ | ✅ | ❌ | ❌ |
| User, Role & Settings (`/admin/users.php`, `settings.php`) | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |

*Keterangan: ✅ = Akses penuh (lihat & aksi sesuai tugas); 👀 = Lihat / monitoring; ❌ = Ditolak (HTTP 403).*

