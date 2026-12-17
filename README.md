# MANVIRZA Equipment — Digital Equipment Rental & Management Platform

Platform web terintegrasi untuk penyewaan peralatan produksi sinema, broadcast, lighting, dan audio milik **Manvirza Media Sinema** (Sleman, D.I. Yogyakarta), dibangun dengan **PHP Native (PDO) + MySQL/MariaDB** di lingkungan **XAMPP** berdasarkan desain UI **Google Stitch** dan Knowledge Base **PRD + Pricelist MFE October 2026**.

---

## 1. Cara Instalasi di XAMPP (Langkah 1-2-3)

### Prasyarat
- XAMPP (Apache + PHP 8.x + MySQL/MariaDB) terpasang di Windows.
- Lokasi proyek berada di `C:\xampp\htdocs\manvirzaequipmentproject\`.

### Langkah 1 — Nyalakan Apache & MySQL di XAMPP
1. Buka **XAMPP Control Panel**.
2. Klik **Start** pada modul **Apache** dan **MySQL** hingga keduanya berstatus hijau (*Running*).

### Langkah 2 — Impor Database (`schema.sql` dan `seed.sql`)
Anda dapat mengimpor melalui **phpMyAdmin** (`http://localhost/phpmyadmin`) atau terminal XAMPP:
```powershell
C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 -e "source C:/xampp/htdocs/manvirzaequipmentproject/database/schema.sql; source C:/xampp/htdocs/manvirzaequipmentproject/database/seed.sql;"
```
*(Konfigurasi koneksi berada di `config/.env.php` dan `config/database.php` dengan default XAMPP: host `localhost`, user `root`, password kosong, database `manvirza_equipment`).*

### Langkah 3 — Akses Aplikasi di Browser
Buka browser dan kunjungi:
- **Halaman Publik / Storefront:** [http://localhost/manvirzaequipmentproject/](http://localhost/manvirzaequipmentproject/)
- **Login / Registrasi:** [http://localhost/manvirzaequipmentproject/login.php](http://localhost/manvirzaequipmentproject/login.php)

---

## 2. Akun Demo per Role (11 Role PRD)

Semua akun demo menggunakan password yang sama: **`Manvirza123!`**

| Role | Email | Area Akses Utama |
| :--- | :--- | :--- |
| **Pelanggan / Mahasiswa** | `raka@manvirza.demo` | Katalog, Keranjang, Checkout, Upload Bukti Bayar, Riwayat, AI Assistant |
| **Kru Produksi** | `nadia@manvirza.demo` | Katalog, Booking, Pembayaran, Riwayat Sewa |
| **Production House / Umum** | `ph@manvirza.demo` | Katalog, Paket Produksi, Booking, Pembayaran, Riwayat Sewa |
| **Administrator** | `admin@manvirza.demo` | Akses penuh seluruh modul konsol + Manajemen Pengguna/Role + Pengaturan Profil |
| **Pengelola Alat** | `pengelola@manvirza.demo` | CRUD Katalog & Kategori, Unggah Foto Alat, Manajemen Unit Fisik |
| **Staff Gudang** | `gudang@manvirza.demo` | Antrean Siap Ambil, Serah Terima Keluar (`asset_code` + Jaminan), Pencatatan Pengembalian & Denda |
| **Teknisi** | `teknisi@manvirza.demo` | Antrean Inspeksi & Tiket Maintenance, Pembaruan Kelayakan Unit |
| **Supervisor Gudang** | `supervisor@manvirza.demo` | Monitoring Inventaris, Verifikasi Pembayaran, Serah Terima, Laporan |
| **Tim Operasional** | `operasional@manvirza.demo` | Manajemen Pemesanan, Verifikasi Bukti Transfer, Laporan |
| **Customer Relationship** | `cr@manvirza.demo` | Pemantauan Pesanan Pelanggan, Pembayaran, Knowledge Base, Laporan |
| **Marketing** | `marketing@manvirza.demo` | Manajemen Promosi Aktif (otomatis sembunyi saat kedaluwarsa) & Katalog |

---

## 3. Daftar Fitur Utama (15 Modul MVP)
1. **Autentikasi & Pemulihan Akun:** Registrasi pelanggan, login satu pintu, logout, reset password (`forgot-password.php`), proteksi `password_hash`, regenerasi session ID, dan token CSRF.
2. **RBAC 11 Role:** Pembatasan akses di backend (`require_permission`) yang menolak akses ilegal dengan HTTP 403.
3. **Beranda & Profil Resmi Manvirza:** Showcase alat unggulan, kategori, promo aktif, alur sewa, S&K resmi (`about.php`), dan kontak (`contact.php`).
4. **Katalog & Cek Ketersediaan Berbasis Tanggal:** Pencarian kata kunci, filter multi-kategori, pengurutan harga, pagination, dan perhitungan sisa unit fisik yang bebas bentrok jadwal.
5. **Detail Alat & Kalkulator Biaya:** Galeri foto, tabel spesifikasi teknis, stepper jumlah unit, estimasi biaya otomatis, dan tombol Tanya AI.
6. **Keranjang & Checkout Atomik:** Penguncian stok dalam transaksi database (mencegah *double booking*), penerapan kode promo, opsi **Lunas 100% / DP 50%**, serta **Equipment Guard Fee (`Rp 300.000/hari`)**.
7. **Pembayaran & Verifikasi Manual:** Instruksi rekening BCA dengan tombol salin, drag-and-drop upload bukti transfer (`JPG/PNG/PDF <= 2MB`), serta verifikasi/tolak oleh admin.
8. **Dashboard & Riwayat Pelanggan:** Ringkasan KPI, tracker progres 4 tahap, riwayat pesanan, dan invoice siap cetak.
9. **Konsol Operasional Gudang & Serah Terima:** Pengikatan `asset_code` unit fisik, pencatatan jaminan identitas (`KTP/SIM/NPWP/Paspor`), pencatatan pengembalian, serta kalkulasi denda overtime (`25%/50%/100%`).
10. **Inspeksi Teknisi & Audit Log Inventaris:** Tiket maintenance otomatis saat pengembalian bermasalah, dan pencatatan seluruh pergerakan unit di `inventory_logs`.
11. **AI Assistant & Knowledge Base Lokal:** Tanya jawab spesifikasi, harga Pricelist Oct 2026, dan SOP secara offline dari tabel `knowledge_base` + stok real-time, dengan penolakan halusinasi dan tombol eskalasi WhatsApp Manvirza.
12. **Manajemen Promosi & Laporan Operasional:** Filter periode & kategori, cetak laporan, dan ekspor CSV.
