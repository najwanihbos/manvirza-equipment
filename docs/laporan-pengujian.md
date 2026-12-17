# Laporan Pengujian — MANVIRZA Equipment

**Tanggal Pengujian:** 16 Desember 2026  
**URL Target:** `http://localhost/manvirzaequipmentproject/`  
**Lingkungan:** XAMPP (Apache + PHP + MariaDB 10.11.16) & Google Chrome Headless

---

## 1. Ringkasan Lingkungan & Pemeriksaan Awal

| Pemeriksaan | Hasil | Detail |
| :--- | :---: | :--- |
| **Apache & MySQL XAMPP** | LULUS | Port `80` (Apache) dan `3306` (MariaDB 10.11.16) aktif (*Listen*) |
| **Import `schema.sql` & `seed.sql`** | LULUS | 22 tabel terbuat dengan `utf8mb4` tanpa error |
| **Lint Sintaks PHP (`php -l`)** | LULUS | 38 file `.php` diperiksa — **0 syntax error** |
| **Integritas Aset & Console Browser** | LULUS | 15 aset diperiksa — **0 error 404**; Chrome CDP console — **0 JS/resource error** |
| **Responsivitas (`1280x900` & `390x844`)** | LULUS | `overflow = False` pada desktop maupun mobile di halaman publik, katalog, dan konsol admin |

---

## 2. Tabel Skenario Pengujian End-to-End & Keamanan

| No. | Skenario Uji | Peran / Aktor | Hasil | Catatan Pengamatan |
| :---: | :--- | :--- | :---: | :--- |
| 1 | Akses seluruh halaman publik (`index`, `catalog`, `equipment`, `promotions`, `assistant`, `about`, `contact`, `login`, `forgot-password`, `cart`) | Publik | **LULUS** | Semua HTTP `200`, bebas PHP Warning/Notice/Fatal Error |
| 2 | Pencarian katalog, filter kategori & rentang tanggal | Publik | **LULUS** | Menampilkan sisa unit fisik sesuai rentang tanggal |
| 3 | Sembunyikan promo kedaluwarsa (FR-90) | Publik | **LULUS** | `MAHASISWA15` tampil, `RAMADHAN20` (kedaluwarsa) tersembunyi |
| 4 | Registrasi & login dengan email duplikat | Publik | **LULUS** | Ditolak dengan pesan *"Email sudah terdaftar"* |
| 5 | Login password salah | Publik | **LULUS** | Ditolak dengan pesan *"Email atau password tidak sesuai"* |
| 6 | Akses `/admin/` & `/account/` tanpa login | Publik | **LULUS** | Redirect otomatis `302` ke `login.php` |
| 7 | Akses `/admin/` oleh akun Pelanggan | Pelanggan (`raka@manvirza.demo`) | **LULUS** | Ditolak dengan HTTP `403` (*Akses Ditolak*) |
| 8 | Input tanggal selesai < tanggal mulai & qty > stok | Pelanggan | **LULUS** | Ditolak di client & server dengan pesan Bahasa Indonesia |
| 9 | Alur Booking E2E (Tambah ke keranjang → Checkout DP 50% + Promo `MAHASISWA15` → Simpan DB) | Pelanggan | **LULUS** | Booking code terbuat (`MVZ-YYYYMMDD-XXX`), stok terkunci, tersimpan di tabel `bookings` |
| 10 | Upload bukti transfer format `.txt` (Edge Case #20) | Pelanggan | **LULUS** | Ditolak dengan pesan *"Format file tidak didukung"* |
| 11 | Upload bukti transfer PNG valid | Pelanggan | **LULUS** | File tersimpan, status berubah ke `menunggu_verifikasi` |
| 12 | AI Assistant: pertanyaan katalog/pricelist & pertanyaan di luar KB | Publik / Pelanggan | **LULUS** | Menjawab Sony FX3 `Rp 650.000` dari KB & menampilkan fallback WhatsApp `+62 815-3333-8083` untuk jadwal khusus |
| 13 | Matriks RBAC: Marketing, Teknisi, Staff Gudang, Administrator | Multi-Role | **LULUS** | Akses sesuai modul diizinkan `200`, akses modul di luar peran ditolak `403` |
| 14 | Siklus 10 Tahap: Verifikasi Bayar (`operasional`) → Serah Terima Keluar (`gudang`) → Kembali Telat 30m + Bermasalah (`gudang`) → Perbaikan Selesai (`teknisi`) | Operasional, Gudang, Teknisi | **LULUS** | Denda telat 25% terhitung otomatis, tiket `maintenance` terbuat otomatis, unit kembali ke `tersedia` setelah teknisi menyelesaikan perbaikan |
| 15 | Nonaktifkan peralatan yang sedang disewa (Edge Case #14) | Pengelola Alat | **LULUS** | Ditolak dengan pesan *"Penonaktifan ditolak: Masih ada unit fisik alat ini yang sedang disewa atau dipesan"* |

---

## 3. Bukti Screenshot Browser (Desktop & Mobile)

### Desktop (`1280 × 900`)
- **Homepage Desktop:** [homepage_desktop.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/homepage_desktop.png)
- **Katalog Peralatan Desktop:** [catalog_desktop.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/catalog_desktop.png)
- **Detail Peralatan Desktop:** [equipment_detail_desktop.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/equipment_detail_desktop.png)
- **AI Assistant Desktop:** [assistant_desktop.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/assistant_desktop.png)
- **Login & Registrasi Desktop:** [login_desktop.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/login_desktop.png)
- **Konsol Admin & Gudang Desktop:** [admin_desktop.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/admin_desktop.png)

### Mobile (`390 × 844`)
- **Homepage Mobile:** [homepage_mobile.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/homepage_mobile.png)
- **Katalog Mobile:** [catalog_mobile.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/catalog_mobile.png)
- **Konsol Gudang Mobile:** [admin_mobile.png](file:///c:/xampp/htdocs/manvirzaequipmentproject/docs/screenshots/admin_mobile.png)
