-- =============================================================================
-- Seed Data MANVIRZA Equipment (Pricelist MFE October 2026 + PRD)
-- Password semua akun demo: Manvirza123!
-- =============================================================================

SET NAMES utf8mb4;

USE `manvirza_equipment`;

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE `ai_messages`;
TRUNCATE TABLE `ai_conversations`;
TRUNCATE TABLE `knowledge_base`;
TRUNCATE TABLE `reports`;
TRUNCATE TABLE `inventory_logs`;
TRUNCATE TABLE `maintenance`;
TRUNCATE TABLE `return_records`;
TRUNCATE TABLE `rental_records`;
TRUNCATE TABLE `payments`;
TRUNCATE TABLE `booking_unit_allocations`;
TRUNCATE TABLE `booking_details`;
TRUNCATE TABLE `bookings`;
TRUNCATE TABLE `promotions`;
TRUNCATE TABLE `equipment_images`;
TRUNCATE TABLE `equipment_units`;
TRUNCATE TABLE `equipment`;
TRUNCATE TABLE `categories`;
TRUNCATE TABLE `users`;
TRUNCATE TABLE `role_permissions`;
TRUNCATE TABLE `permissions`;
TRUNCATE TABLE `roles`;
TRUNCATE TABLE `company_settings`;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- 1. Roles (11 Role sesuai PRD)
-- -----------------------------------------------------------------------------
INSERT INTO `roles` (`id`, `role_slug`, `role_name`, `is_internal`, `description`) VALUES
(1, 'pelanggan_mahasiswa', 'Pelanggan / Mahasiswa', 0, 'Mahasiswa atau pembuat film independen yang menyewa peralatan.'),
(2, 'kru_produksi', 'Kru Produksi', 0, 'Kru produksi profesional (DOP, Gaffer, Soundman) yang menyewa alat.'),
(3, 'production_house', 'Production House / Umum', 0, 'Perusahaan atau rumah produksi dengan kebutuhan paket kamera & lighting.'),
(4, 'administrator', 'Administrator', 1, 'Pengelola penuh akun, role, konfigurasi sistem, dan seluruh modul operasional.'),
(5, 'pengelola_alat', 'Pengelola Alat', 1, 'Mengelola katalog peralatan, spesifikasi, harga sewa, dan stok unit.'),
(6, 'staff_gudang', 'Staff Gudang', 1, 'Mencatat serah terima keluar, pengembalian alat, dan kondisi fisik awal.'),
(7, 'teknisi', 'Teknisi', 1, 'Memeriksa kelayakan unit kembali, menangani perbaikan dan maintenance.'),
(8, 'supervisor_gudang', 'Supervisor Gudang', 1, 'Memantau inventaris, persetujuan operasional, dan laporan gudang.'),
(9, 'tim_operasional', 'Tim Operasional', 1, 'Memantau pesanan masuk, jadwal sewa, dan verifikasi pembayaran.'),
(10, 'customer_relationship', 'Customer Relationship', 1, 'Mengelola informasi pelanggan, pemantauan pesanan, dan pelayanan.'),
(11, 'marketing', 'Marketing', 1, 'Mengelola profil layanan dan promosi aktif.');

-- -----------------------------------------------------------------------------
-- 2. Permissions & Role-Permissions Matrix
-- -----------------------------------------------------------------------------
INSERT INTO `permissions` (`id`, `permission_name`, `description`) VALUES
(1, 'customer.book', 'Membuat pesanan, upload bukti bayar, lihat riwayat pribadi'),
(2, 'admin.access', 'Masuk ke Konsol Operasional Internal'),
(3, 'bookings.view', 'Melihat daftar dan detail seluruh pemesanan'),
(4, 'bookings.manage', 'Mengubah status atau membatalkan pemesanan'),
(5, 'payments.view', 'Melihat antrean pembayaran dan bukti transfer'),
(6, 'payments.verify', 'Memverifikasi atau menolak bukti pembayaran'),
(7, 'rentals.manage', 'Mencatat serah terima alat keluar dan pengembalian'),
(8, 'catalog.view', 'Melihat manajemen katalog & kategori'),
(9, 'catalog.manage', 'Tambah, ubah, dan nonaktifkan data katalog peralatan'),
(10, 'inventory.view', 'Melihat daftar unit fisik dan log inventaris'),
(11, 'inventory.manage', 'Tambah, ubah unit fisik dan status ketersediaan'),
(12, 'maintenance.view', 'Melihat antrean inspeksi dan perbaikan alat'),
(13, 'maintenance.manage', 'Memperbarui status perbaikan dan kelayakan alat'),
(14, 'promotions.manage', 'Membuat dan memperbarui promosi'),
(15, 'kb.manage', 'Mengelola dokumen Knowledge Base AI (termasuk restricted)'),
(16, 'reports.view', 'Melihat dan mencetak laporan operasional'),
(17, 'users.manage', 'Mengelola akun pengguna dan role'),
(18, 'settings.manage', 'Mengelola profil dan pengaturan perusahaan');

-- Customer roles (1,2,3)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1,1),(2,1),(3,1);

-- Administrator (4): all permissions
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(4,1),(4,2),(4,3),(4,4),(4,5),(4,6),(4,7),(4,8),(4,9),(4,10),(4,11),(4,12),(4,13),(4,14),(4,15),(4,16),(4,17),(4,18);

-- Pengelola Alat (5)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(5,2),(5,8),(5,9),(5,10),(5,11),(5,12),(5,15),(5,16);

-- Staff Gudang (6)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(6,2),(6,3),(6,7),(6,10),(6,11),(6,12),(6,16);

-- Teknisi (7)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(7,2),(7,10),(7,12),(7,13),(7,15);

-- Supervisor Gudang (8)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(8,2),(8,3),(8,4),(8,5),(8,6),(8,7),(8,8),(8,10),(8,11),(8,12),(8,16);

-- Tim Operasional (9)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(9,2),(9,3),(9,4),(9,5),(9,6),(9,7),(9,15),(9,16);

-- Customer Relationship (10)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(10,2),(10,3),(10,5),(10,15),(10,16);

-- Marketing (11)
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(11,2),(11,8),(11,14),(11,15);

-- -----------------------------------------------------------------------------
-- 3. Users (11 Akun Demo - Password: Manvirza123!)
-- -----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `name`, `email`, `password`, `phone`, `institution`, `role_id`, `status`) VALUES
(1, 'Raka Pratama', 'raka@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081234567890', 'ISI Yogyakarta (Mahasiswa Film)', 1, 'aktif'),
(2, 'Nadia Kusuma', 'nadia@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081398765432', 'Freelance DOP Yogyakarta', 2, 'aktif'),
(3, 'Studio Lensa Jogja', 'ph@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081122334455', 'PT Lensa Sinema Nusantara', 3, 'aktif'),
(4, 'Arif Wijaya (Admin)', 'admin@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081533338083', 'Manvirza Media Sinema', 4, 'aktif'),
(5, 'Bima Santoso', 'pengelola@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081500001001', 'Manvirza Media Sinema', 5, 'aktif'),
(6, 'Dimas Prasetyo', 'gudang@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081500001002', 'Manvirza Media Sinema', 6, 'aktif'),
(7, 'Teguh Kurniawan', 'teknisi@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081500001003', 'Manvirza Media Sinema', 7, 'aktif'),
(8, 'Hendra Saputra', 'supervisor@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081500001004', 'Manvirza Media Sinema', 8, 'aktif'),
(9, 'Sinta Maharani', 'operasional@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081500001005', 'Manvirza Media Sinema', 9, 'aktif'),
(10, 'Dina Lestari', 'cr@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081500001006', 'Manvirza Media Sinema', 10, 'aktif'),
(11, 'Fajar Nugroho', 'marketing@manvirza.demo', '$2y$12$l5RUjNyVOEm.7pkgOp6l.u9HB78z67NyqYh4FuKlQsDJdDHwpSM8.', '081500001007', 'Manvirza Media Sinema', 11, 'aktif');

-- -----------------------------------------------------------------------------
-- 4. Company Settings
-- -----------------------------------------------------------------------------
INSERT INTO `company_settings` (`setting_key`, `setting_value`) VALUES
('company_name', 'Manvirza Media Sinema'),
('brand_name', 'MANVIRZA Equipment'),
('address_primary', 'Jl. Srikandi No. 9, RT.06/RW.09, Kragilan, Sinduadi, Kec. Mlati, Kabupaten Sleman, D.I. Yogyakarta 55597'),
('address_warehouse', 'Jombor Lor, No. 43A, Sinduadi, Kec. Mlati, Kab. Sleman, D.I. Yogyakarta 55284'),
('phone_whatsapp', '+62 815-3333-8083'),
('whatsapp_digits', '6281533338083'),
('instagram', '@manvirzaequipment'),
('youtube', 'Manvirza Broadcast Indonesia'),
('bank_name', 'Bank BCA'),
('bank_account_number', '8465-0921-4401'),
('bank_account_holder', 'PT Manvirza Media Sinema'),
('operational_hours', 'Pengambilan 15.00 – 01.00 WIB | Sewa terhitung 00.00 – 23.59 WIB/hari');

-- -----------------------------------------------------------------------------
-- 5. Categories
-- -----------------------------------------------------------------------------
INSERT INTO `categories` (`id`, `category_name`, `slug`, `icon`, `description`, `sort_order`) VALUES
(1, 'Kamera Sinema', 'kamera-sinema', 'videocam', 'Kamera mirrorless dan cinema line Sony serta paket set produksi.', 1),
(2, 'Lensa', 'lensa', 'camera', 'Lensa Sony G-Master II, Sigma Art, dan Cinema Prime Dzofilm Vespid.', 2),
(3, 'Lighting & Grip', 'lighting-grip', 'wb_incandescent', 'Lampu LED Aputure, Godox, modifier, C-Stand, butterfly & paket lighting.', 3),
(4, 'Audio Produksi', 'audio-produksi', 'mic', 'Shotgun mic, wireless clip-on Sennheiser/Saramonic, boomset & field recorder.', 4),
(5, 'Stabilizer & Rig', 'stabilizer-rig', 'photo_camera_front', 'Gimbal DJI Ronin, kamera rig set, follow focus, dan slider dolly.', 5),
(6, 'Monitor & Sender', 'monitor-sender', 'monitor', 'Monitor perekam Atomos/Video Device, director monitor 28", dan video sender.', 6),
(7, 'Drone & Armada', 'drone-armada', 'flight', 'Drone aerial DJI series dan armada logistik Granmax Box + Driver.', 7),
(8, 'Generator & Support', 'generator-support', 'bolt', 'Genset produksi silent/open, HT komunikasi, baterai V-Mount & aksesoris.', 8);

-- -----------------------------------------------------------------------------
-- 6. Equipment (Data autentik Pricelist MFE October 2026)
-- -----------------------------------------------------------------------------
INSERT INTO `equipment` (`id`, `category_id`, `code_prefix`, `name`, `slug`, `subtitle`, `description`, `specifications`, `included_items`, `price_per_day`, `replacement_value`, `requires_guard`, `is_featured`, `is_coming_soon`, `status`) VALUES
(1, 1, 'CAM-FX3', 'Sony FX3 Full-Frame Cinema', 'sony-fx3-full-frame', 'Sony E-Mount · Cinema Line', 'Kamera sinema full-frame ringkas dengan sensor 10.2MP Exmor R, perekaman 4K 120fps 10-bit 4:2:2, dan dual base ISO 800/12800.', '{"Sensor":"Full-Frame 35mm Exmor R","Resolusi Video":"4K UHD hingga 120fps 10-bit","Mount Lensa":"Sony E-Mount","Media Rekam":"2x CF-Express Type-A 80GB","Baterai":"3x NP-FZ100 + Charger"}', 'Camera Cage, Memory CFA 80GB (2), NP-FZ100 (3), Charger', 650000.00, 62000000.00, 0, 1, 0, 'aktif'),
(2, 1, 'CAM-FX6', 'Sony FX6 Cinema Line', 'sony-fx6-cinema', 'Sony E-Mount · Built-in Variable ND', 'Kamera sinema profesional dengan Variable ND elektronik internal, output 12G-SDI, dan baterai V-Mount untuk produksi film dan iklan.', '{"Sensor":"Full-Frame 10.2MP Exmor R","ND Filter":"Electronic Variable ND 1/4-1/128","Output":"12G-SDI & HDMI","Baterai":"2x V-Mount BP-95Wh + Charger"}', 'Camera Cage, Memory CFA 80GB (2), V-Mount BP-95Wh (2), Charger', 1000000.00, 98000000.00, 0, 1, 0, 'aktif'),
(3, 1, 'CAM-FX30', 'Sony FX30 Super 35', 'sony-fx30-super35', 'Sony E-Mount · APS-C Cinema', 'Kamera sinema Super 35mm 4K oversampled dari 6K, cocok untuk produksi dokumenter, company profile, dan tugas akhir mahasiswa.', '{"Sensor":"APS-C / Super 35mm 20.1MP","Resolusi Video":"4K 120fps 10-bit","Mount Lensa":"Sony E-Mount","Baterai":"3x NP-FZ100 + Charger"}', 'Cage, Memory CFA 80GB, NP-FZ100 (3), Charger', 450000.00, 32000000.00, 0, 0, 0, 'aktif'),
(4, 1, 'CAM-A7IV', 'Sony A7 IV Hybrid Full-Frame', 'sony-a7-iv', '33MP Full-Frame · 4K 60p', 'Kamera hybrid foto dan video beresolusi 33MP dengan warna S-Cinetone dan autofocus Real-Time Eye AF yang presisi.', '{"Sensor":"33MP Full-Frame Exmor R","Video":"4K 60fps 10-bit 4:2:2","Mount Lensa":"Sony E-Mount","Baterai":"3x NP-FZ100"}', 'Memory, NP-FZ100 (3), Charger', 450000.00, 38000000.00, 0, 0, 0, 'aktif'),
(5, 1, 'SET-FX3Z', 'Sony FX3 Set (GM Zoom II + Monitor)', 'sony-fx3-set-gm-zoom', 'Paket Produksi Lengkap · Wajib Guard', 'Paket kamera lengkap siap syuting berisi Sony FX3, 3 lensa Sony GM II Zoom (16-35, 24-70, 70-200), Video Sender Acsoon, Monitor 5" & 7", dan V-Mount.', '{"Kamera":"Sony FX3 + Rig Support","Lensa":"Sony GM 16-35, 24-70, 70-200 f/2.8 II","Monitoring":"Monitor 5 inch + Recording Monitor 7 inch","Video Sender":"Acsoon Cineview 2:1"}', 'Full Rig Support, 3x GM II Zoom, Acsoon Cineview, 4x V-Mount', 1500000.00, 185000000.00, 1, 0, 0, 'aktif'),

(6, 2, 'LNS-GM2470', 'Sony GM II 24-70mm f/2.8', 'sony-gm-ii-24-70', 'Sony E-Mount · G-Master II', 'Lensa zoom standar flagship paling ringan dan tajam di kelasnya untuk produksi sinema maupun dokumenter.', '{"Focal Length":"24-70mm","Aperture":"f/2.8 konstan","Filter Thread":"82mm","Mount":"Sony E-Mount"}', 'Lensa, Lens Hood, Front & Rear Cap, Pouch', 300000.00, 34000000.00, 0, 1, 0, 'aktif'),
(7, 2, 'LNS-GM70200', 'Sony GM II 70-200mm f/2.8', 'sony-gm-ii-70-200', 'Sony E-Mount · Telephoto', 'Lensa telephoto G-Master generasi II dengan stabilisasi OSS dan fokus cepat untuk wawancara maupun event panggung.', '{"Focal Length":"70-200mm","Aperture":"f/2.8 konstan","Filter Thread":"77mm","Mount":"Sony E-Mount"}', 'Lensa, Tripod Collar, Hood, Hard Case', 350000.00, 42000000.00, 0, 0, 0, 'aktif'),
(8, 2, 'LNS-SIG2470', 'Tamron / Sigma 28-75mm f/2.8', 'tamron-sigma-28-75', 'Sony E-Mount · Versatile Zoom', 'Lensa zoom harian berbukaan f/2.8 yang ringkas dan ekonomis untuk liputan maupun gimbal.', '{"Focal Length":"28-75mm","Aperture":"f/2.8","Mount":"Sony E-Mount"}', 'Lensa, Hood, UV Filter', 200000.00, 14000000.00, 0, 0, 0, 'aktif'),
(9, 2, 'LNS-SIGART', 'Sigma Art 35mm / 50mm / 85mm f/1.4', 'sigma-art-prime', 'Sony E-Mount · Prime f/1.4', 'Lensa prime bukaan besar f/1.4 dengan karakter bokeh sinematik dan ketajaman tinggi.', '{"Focal Length":"35mm / 50mm / 85mm (pilih varian)","Aperture":"f/1.4","Mount":"Sony E-Mount"}', 'Lensa Prime Sigma Art, Hood, Case', 150000.00, 13000000.00, 0, 0, 0, 'aktif'),
(10, 2, 'LNS-VESPID', 'Dzofilm Vespid Prime Package (4 Lensa)', 'dzofilm-vespid-prime-pack', 'PL / E-Mount · Cine T2.1 · Wajib Guard', 'Paket 4 lensa sinema manual (21mm, 35mm, 50mm, 75mm T/2.1) dalam flight case untuk produksi fiksi dan komersial.', '{"Focal Length":"21mm, 35mm, 50mm, 75mm","Aperture":"T/2.1","Mount":"PL Mount / EF (Adaptor PL-E tersedia)"}', '4x Vespid Prime, Hard Flight Case (Exclude Guard)', 1200000.00, 95000000.00, 1, 0, 0, 'aktif'),

(11, 3, 'LGT-AP300', 'Aputure LS 300d II LED', 'aputure-ls-300d-ii', '5600K Daylight · Bowens Mount', 'Lampu LED COB daylight bertenaga tinggi dengan kontrol DMX/Sidus Link, sudah termasuk C-Stand, Overlength, dan Sand Bag.', '{"Suhu Warna":"5600K Daylight","Daya":"350W COB LED","Mount Modifier":"Bowens","Kelengkapan":"C-Stand, Overlength, Sand Bag"}', 'Unit Lampu + Control Box, C-Stand, Overlength, Sand Bag', 300000.00, 17500000.00, 0, 1, 0, 'aktif'),
(12, 3, 'LGT-AP600', 'Aputure LS 600d Pro LED', 'aputure-ls-600d-pro', '600W Weather-Resistant COB', 'Lampu studio daya besar setara HMI untuk penerangan eksterior siang hari atau key light produksi film.', '{"Suhu Warna":"5600K Daylight","Daya":"720W Max","Proteksi":"Weather-Resistant IP54","Kelengkapan":"C-Stand, Overlength, Sand Bag"}', 'Lamp Head 600d Pro, Control Box, C-Stand, Overlength, Sand Bag', 450000.00, 32000000.00, 0, 0, 0, 'aktif'),
(13, 3, 'LGT-ST1200', 'Aputure Storm 1200x', 'aputure-storm-1200x', 'Bi-Color 1200W · Wajib Guard', 'Lampu sinema bi-color 1200W dengan mesin cahaya BLAIR, sudah termasuk Hi-Boy stand, overlength, dan sand bag.', '{"Daya":"1200W BLAIR Engine","Suhu Warna":"2500K – 10000K Bi-Color","Stand":"Hi-Boy Stand"}', 'Storm 1200x, Hi-Boy, Overlength, Sand Bag (Exclude Guard)', 800000.00, 68000000.00, 1, 0, 0, 'aktif'),
(14, 3, 'LGT-AM100', 'Aputure Amaran 100d', 'aputure-amaran-100d', '100W Compact Daylight', 'Lampu COB ringkas dan ringan untuk wawancara, konten YouTube, dan produksi skala kecil.', '{"Daya":"100W","Suhu Warna":"5600K","Kelengkapan":"C-Stand, Overlength, Sand Bag"}', 'Amaran 100d, C-Stand, Overlength, Sand Bag', 100000.00, 4500000.00, 0, 0, 0, 'aktif'),
(15, 3, 'LGT-PKGA', 'Lighting Set Package A (60% OFF)', 'lighting-set-package-a', 'Full Lighting & Grip · Wajib Guard', 'Paket lighting terintegrasi berisi Aputure LS 600d Pro, LS 300d II, Storm 80c K3, Godox TL60 K4, 10 C-Stand, Frame, dan Apple Box.', '{"Isi Utama":"600d Pro, 300d II, Storm 80c K3, TL60 K4","Modifier":"Fresnel F2, Lantern 90, Lightdome II, Trace Frame","Grip":"10x C-Stand, 10x Sand Bag, Apple Box K9"}', 'Paket Lengkap Sesuai Pricelist (Exclude Guard)', 1250000.00, 160000000.00, 1, 0, 0, 'aktif'),

(16, 4, 'AUD-MKH416', 'Boomset A (Rode NTG4+ & Zoom H6)', 'boomset-a-ntg4-h6', 'Shotgun + Blimp + Recorder', 'Paket rekam audio lapangan siap pakai berisi mikrofon shotgun Rode NTG4+, Blimp BY-WS1000, Boompole, kabel XLR, dan recorder Zoom H6.', '{"Mikrofon":"Rode NTG4+ Shotgun","Recorder":"Zoom H6 (4-Track)","Aksesoris":"Blimp BY-WS1000 + Boompole + XLR"}', 'Rode NTG4+, Blimp, Boompole, Kabel XLR, Zoom H6', 280000.00, 15000000.00, 0, 1, 0, 'aktif'),
(17, 4, 'AUD-ZOOMF8', 'Zoom F8N Multi-Track Field Recorder', 'zoom-f8n-recorder', '8-Channel 32-Bit / Timecode', 'Field recorder profesional 8 input XLR dengan dual SD card, V-Mount power, soundbag, dan harness untuk produksi film.', '{"Input":"8x XLR/TRS Combo","Timecode":"Built-in Precision TC","Power":"V-Mount Battery"}', 'SD Card, V-Mount Battery, Soundbag, Harness', 325000.00, 22000000.00, 0, 0, 0, 'aktif'),
(18, 4, 'AUD-EW100', 'Sennheiser EW100 G4 Wireless', 'sennheiser-ew100-g4', 'UHF Clip-On + Bodypack Belt', 'Sistem mikrofon nirkabel UHF andalan produksi TV dan film dengan kejernihan suara stabil dan jangkauan jauh.', '{"Frekuensi":"UHF Pro","Kelengkapan":"TX, RX, Mic Lavalier, Bodypack Belt"}', 'Transmitter, Receiver, Lavalier Mic, Bodypack Belt', 120000.00, 11500000.00, 0, 0, 0, 'aktif'),

(19, 5, 'STB-RS4', 'DJI Ronin RS4 Gimbal', 'dji-ronin-rs4', '3-Axis Stabilizer · Carbon', 'Gimbal 3-axis generasi terbaru dengan mode vertikal native dan kestabilan tinggi untuk setup kamera mirrorless hingga FX3.', '{"Payload":"Hingga 3kg / 4.5kg","Fitur":"Native Vertical Shooting, LiDAR Ready"}', 'Gimbal RS4, Battery Grip, Quick Release, Case', 500000.00, 14000000.00, 0, 1, 0, 'aktif'),
(20, 5, 'RIG-A', 'Camera Rig A (Shoulder + Follow Focus)', 'camera-rig-a', 'Cage + Monitor 5" + Video Sender', 'Paket rig kamera lengkap dengan Acsoon Cineview 2:1, Monitor 5", Mattebox 4x5.65, VND K&F 82mm, Manual Follow Focus, dan 4x V-Mount.', '{"Support":"Top Handle, Base Plate, 15mm Rod, Follow Focus","Video Sender":"Acsoon Cineview 2:1","Baterai":"4x V-Mount + 2x NP-F"}', 'Full Rig A Sesuai Pricelist (Cage Sony/Universal)', 800000.00, 48000000.00, 0, 0, 0, 'aktif'),

(21, 6, 'MON-NINJAV', 'Atomos Ninja V Monitor Recorder', 'atomos-ninja-v', '5" 1000-nit HDR · ProRes', 'Monitor perekam eksternal 5 inci 1000-nit yang mendukung perekaman Apple ProRes melalui HDMI.', '{"Layar":"5 inch 1000-nit HDR","Input":"HDMI 2.0","Baterai":"NP-F Battery + Charger"}', 'Monitor Ninja V, NP-F Battery + Charger, HDMI Cable', 300000.00, 12000000.00, 0, 0, 0, 'aktif'),
(22, 6, 'SND-ACCSOON', 'Accsoon Cineview Video Sender', 'accsoon-cineview-sender', 'Dual-Band Wireless TX/RX', 'Pemancar video nirkabel dual-band 2.4GHz + 5GHz dengan latensi rendah untuk monitor sutradara dan klien.', '{"Koneksi":"Dual-Band 2.4G/5GHz","Jarak":"Hingga 350m","Output":"HDMI & SDI / App Monitoring"}', 'Unit TX/RX, NP-F Battery + Charger, HDMI Cable', 300000.00, 9500000.00, 0, 0, 0, 'aktif'),

(23, 7, 'DRN-MINI4', 'DJI Mini 4 Pro / Mavic 2S', 'dji-mini-4-pro', '4K HDR Aerial Drone', 'Paket drone aerial ringkas dengan 3 baterai cerdas, remote controller, dan kartu memori siap terbang.', '{"Resolusi":"4K 60fps HDR","Baterai":"3x Intelligent Flight Battery","Catatan":"Opsi Pilot Jogja Rp 300rb/hari"}', 'Drone, Battery (3), Charger, Memory, Remote Control', 1000000.00, 21000000.00, 0, 0, 0, 'aktif'),
(24, 7, 'VEH-GRANMAX', 'Granmax Box + Driver (Armada)', 'granmax-box-driver', 'Logistik Pengangkutan Alat', 'Kendaraan operasional Granmax Box beserta pengemudi untuk pengangkutan peralatan produksi di area Yogyakarta (Luar Jogja +Rp 100.000/hari).', '{"Kapasitas":"Full Lighting & Camera Production Set","Area":"Yogyakarta (Luar Jogja +Rp 100.000/diem)"}', 'Unit Granmax Box + Driver', 350000.00, 180000000.00, 0, 0, 0, 'aktif');

-- -----------------------------------------------------------------------------
-- 7. Equipment Images (Aset lokal /assets/img/equipment/)
-- -----------------------------------------------------------------------------
INSERT INTO `equipment_images` (`equipment_id`, `image_path`, `alt_text`, `is_primary`, `sort_order`) VALUES
(1, 'assets/img/equipment/cam-fx3.svg', 'Sony FX3 Full-Frame Cinema', 1, 1),
(1, 'assets/img/equipment/rig-set.svg', 'Sony FX3 dalam konfigurasi Rig', 0, 2),
(2, 'assets/img/equipment/cam-fx6.svg', 'Sony FX6 Cinema Line', 1, 1),
(3, 'assets/img/equipment/cam-fx30.svg', 'Sony FX30 Super 35', 1, 1),
(4, 'assets/img/equipment/cam-a7iv.svg', 'Sony A7 IV Hybrid Full-Frame', 1, 1),
(5, 'assets/img/equipment/rig-set.svg', 'Sony FX3 Set GM Zoom II', 1, 1),
(6, 'assets/img/equipment/lens-gm-zoom.svg', 'Sony GM II 24-70mm f/2.8', 1, 1),
(7, 'assets/img/equipment/lens-gm-zoom.svg', 'Sony GM II 70-200mm f/2.8', 1, 1),
(8, 'assets/img/equipment/lens-sigma.svg', 'Tamron / Sigma 28-75mm f/2.8', 1, 1),
(9, 'assets/img/equipment/lens-sigma.svg', 'Sigma Art Prime f/1.4', 1, 1),
(10, 'assets/img/equipment/lens-vespid.svg', 'Dzofilm Vespid Prime Package', 1, 1),
(11, 'assets/img/equipment/light-aputure300.svg', 'Aputure LS 300d II LED', 1, 1),
(12, 'assets/img/equipment/light-aputure300.svg', 'Aputure LS 600d Pro LED', 1, 1),
(13, 'assets/img/equipment/light-storm1200.svg', 'Aputure Storm 1200x', 1, 1),
(14, 'assets/img/equipment/light-amaran.svg', 'Aputure Amaran 100d', 1, 1),
(15, 'assets/img/equipment/light-set.svg', 'Lighting Set Package A', 1, 1),
(16, 'assets/img/equipment/audio-mkh416.svg', 'Boomset A Rode NTG4+ & Zoom H6', 1, 1),
(17, 'assets/img/equipment/audio-zoomf6.svg', 'Zoom F8N Field Recorder', 1, 1),
(18, 'assets/img/equipment/audio-ew100.svg', 'Sennheiser EW100 G4 Wireless', 1, 1),
(19, 'assets/img/equipment/stab-rs4.svg', 'DJI Ronin RS4 Gimbal', 1, 1),
(20, 'assets/img/equipment/rig-set.svg', 'Camera Rig A', 1, 1),
(21, 'assets/img/equipment/mon-atomos.svg', 'Atomos Ninja V Monitor Recorder', 1, 1),
(22, 'assets/img/equipment/sender-cineview.svg', 'Accsoon Cineview Video Sender', 1, 1),
(23, 'assets/img/equipment/drone-mavic.svg', 'DJI Mini 4 Pro Drone', 1, 1),
(24, 'assets/img/equipment/vehicle-granmax.svg', 'Granmax Box + Driver', 1, 1);

-- -----------------------------------------------------------------------------
-- 8. Equipment Units (Unit Fisik Berseri dengan 6 Status PRD)
-- -----------------------------------------------------------------------------
INSERT INTO `equipment_units` (`id`, `equipment_id`, `asset_code`, `serial_number`, `condition_status`, `availability_status`, `notes`) VALUES
(1, 1, 'CAM-FX3-01', 'SN-FX3-202501', 'baik', 'tersedia', 'Unit utama terkalibrasi.'),
(2, 1, 'CAM-FX3-02', 'SN-FX3-202502', 'baik', 'dipesan', 'Dialokasikan untuk booking MVZ-20261202-039.'),
(3, 1, 'CAM-FX3-03', 'SN-FX3-202503', 'baik', 'tersedia', 'Unit cadangan siap sewa.'),
(4, 2, 'CAM-FX6-01', 'SN-FX6-202411', 'baik', 'tersedia', 'Kondisi prima.'),
(5, 2, 'CAM-FX6-02', 'SN-FX6-202412', 'baik', 'tersedia', 'Kondisi prima.'),
(6, 3, 'CAM-FX30-01', 'SN-FX30-202501', 'baik', 'tersedia', 'Siap sewa.'),
(7, 3, 'CAM-FX30-02', 'SN-FX30-202502', 'baik', 'tersedia', 'Siap sewa.'),
(8, 4, 'CAM-A7IV-01', 'SN-A74-202501', 'baik', 'tersedia', 'Siap sewa.'),
(9, 4, 'CAM-A7IV-02', 'SN-A74-202502', 'baik', 'tersedia', 'Siap sewa.'),
(10, 5, 'SET-FX3Z-01', 'SN-SETFX3-01', 'baik', 'tersedia', 'Paket lengkap terverifikasi.'),
(11, 6, 'LNS-GM2470-01', 'SN-GM24-001', 'baik', 'tersedia', 'Optik bersih.'),
(12, 6, 'LNS-GM2470-02', 'SN-GM24-002', 'baik', 'tersedia', 'Optik bersih.'),
(13, 6, 'LNS-GM2470-03', 'SN-GM24-003', 'baik', 'tersedia', 'Optik bersih.'),
(14, 7, 'LNS-GM70200-01', 'SN-GM70-001', 'baik', 'tersedia', 'Optik bersih.'),
(15, 8, 'LNS-SIG2875-01', 'SN-TM28-001', 'baik', 'tersedia', 'Siap sewa.'),
(16, 8, 'LNS-SIG2875-02', 'SN-TM28-002', 'baik', 'tersedia', 'Siap sewa.'),
(17, 9, 'LNS-SIGART-01', 'SN-SGA35-001', 'baik', 'tersedia', '35mm f/1.4.'),
(18, 9, 'LNS-SIGART-02', 'SN-SGA50-002', 'baik', 'tersedia', '50mm f/1.4.'),
(19, 10, 'LNS-VESPID-01', 'SN-VSP-SET01', 'baik', 'tersedia', 'Set 4 lensa T2.1 lengkap.'),
(20, 11, 'LGT-AP300-01', 'SN-300D-001', 'baik', 'tersedia', 'Siap sewa.'),
(21, 11, 'LGT-AP300-02', 'SN-300D-002', 'baik', 'sedang_disewa', 'Sedang disewa Studio Lensa Jogja (Overdue).'),
(22, 12, 'LGT-AP600-01', 'SN-600D-001', 'baik', 'tersedia', 'Siap sewa.'),
(23, 13, 'LGT-ST1200-01', 'SN-1200X-001', 'baik', 'tersedia', 'Wajib Guard.'),
(24, 14, 'LGT-AM100-01', 'SN-AM100-001', 'baik', 'tersedia', 'Siap sewa.'),
(25, 14, 'LGT-AM100-02', 'SN-AM100-002', 'baik', 'tersedia', 'Siap sewa.'),
(26, 15, 'LGT-PKGA-01', 'SN-LPKGA-001', 'baik', 'tersedia', 'Set lengkap siap.'),
(27, 16, 'AUD-BOOM-01', 'SN-BMA-001', 'baik', 'tersedia', 'Siap sewa.'),
(28, 16, 'AUD-BOOM-02', 'SN-BMA-002', 'baik', 'tersedia', 'Siap sewa.'),
(29, 16, 'AUD-BOOM-03', 'SN-BMA-003', 'baik', 'tersedia', 'Siap sewa.'),
(30, 17, 'AUD-F8N-01', 'SN-F8N-001', 'baik', 'tersedia', 'Siap sewa.'),
(31, 18, 'AUD-EW100-01', 'SN-EW100-001', 'baik', 'tersedia', 'Siap sewa.'),
(32, 18, 'AUD-EW100-02', 'SN-EW100-002', 'baik', 'tersedia', 'Siap sewa.'),
(33, 19, 'STB-RS4-01', 'SN-RS4-001', 'rusak_ringan', 'dalam_perbaikan', 'Kalibrasi motor roll axis oleh teknisi.'),
(34, 19, 'STB-RS4-02', 'SN-RS4-002', 'baik', 'tersedia', 'Siap sewa.'),
(35, 20, 'RIG-A-01', 'SN-RIGA-001', 'baik', 'tersedia', 'Siap sewa.'),
(36, 21, 'MON-NINJA-01', 'SN-NJV-001', 'baik', 'dalam_pemeriksaan', 'Baru kembali dari penyewaan, cek port HDMI.'),
(37, 21, 'MON-NINJA-02', 'SN-NJV-002', 'baik', 'tersedia', 'Siap sewa.'),
(38, 22, 'SND-ACCS-01', 'SN-ACC-001', 'baik', 'tersedia', 'Siap sewa.'),
(39, 23, 'DRN-MINI4-01', 'SN-M4P-001', 'baik', 'tersedia', 'Siap terbang.'),
(40, 24, 'VEH-GMX-01', 'AB-8841-MV', 'baik', 'tersedia', 'Armada siap jalan.');

-- -----------------------------------------------------------------------------
-- 9. Promotions (Aktif & Berakhir untuk uji FR-90)
-- -----------------------------------------------------------------------------
INSERT INTO `promotions` (`id`, `title`, `promo_code`, `description`, `discount_percent`, `min_days`, `target_segment`, `start_date`, `end_date`, `status`, `created_by`) VALUES
(1, 'Diskon 15% Paket Produksi Tugas Akhir Mahasiswa', 'MAHASISWA15', 'Potongan harga 15% untuk seluruh penyewaan kamera, lensa, lighting, dan audio bagi mahasiswa produksi media.', 15.00, 1, 'Mahasiswa / Tugas Akhir', '2026-10-01', '2026-12-31', 'aktif', 11),
(2, 'Promo Sewa Panjang Produksi 3+ Hari', 'PROD3DAYS', 'Diskon 10% otomatis untuk penyewaan minimal 3 hari bagi kru produksi & PH.', 10.00, 3, 'Kru & Production House', '2026-11-01', '2026-12-31', 'aktif', 11),
(3, 'Promo Ramadhan Cinema (Berakhir)', 'RAMADHAN20', 'Promo musiman yang sudah berakhir (harus tersembunyi di halaman publik sesuai FR-90).', 20.00, 2, 'Semua Pelanggan', '2026-03-01', '2026-04-15', 'aktif', 11);

-- -----------------------------------------------------------------------------
-- 10. Bookings, Payments, Rentals, Returns & Maintenance Demo
-- -----------------------------------------------------------------------------
INSERT INTO `bookings` (`id`, `booking_code`, `user_id`, `customer_name`, `customer_phone`, `start_date`, `end_date`, `duration_days`, `subtotal`, `discount_amount`, `guard_fee`, `total_price`, `payment_plan`, `promotion_id`, `notes`, `status`, `created_at`) VALUES
(1, 'MVZ-20261202-041', 1, 'Raka Pratama', '081234567890', '2026-12-05', '2026-12-07', 2, 1900000.00, 285000.00, 0.00, 1615000.00, 'full', 1, 'Syuting tugas akhir ISI di Sleman, ambil jam 16.00 WIB.', 'menunggu_verifikasi', '2026-12-02 10:15:00'),
(2, 'MVZ-20261202-039', 2, 'Nadia Kusuma', '081398765432', '2026-12-03', '2026-12-04', 1, 650000.00, 0.00, 0.00, 650000.00, 'full', NULL, 'Produksi profil UMKM Bantul.', 'siap_diambil', '2026-12-02 08:30:00'),
(3, 'MVZ-20261129-018', 3, 'Studio Lensa Jogja', '081122334455', '2026-11-29', '2026-12-01', 2, 600000.00, 0.00, 0.00, 600000.00, 'dp_50', NULL, 'Shooting iklan komersial malam.', 'terlambat', '2026-11-29 14:00:00'),
(4, 'MVZ-20261114-009', 1, 'Raka Pratama', '081234567890', '2026-11-14', '2026-11-16', 2, 1160000.00, 174000.00, 0.00, 986000.00, 'full', 1, 'Selesai tepat waktu dan aman.', 'selesai', '2026-11-14 09:00:00');

INSERT INTO `booking_details` (`id`, `booking_id`, `equipment_id`, `quantity`, `rental_price`, `subtotal`) VALUES
(1, 1, 1, 1, 650000.00, 1300000.00),
(2, 1, 6, 1, 300000.00, 600000.00),
(3, 2, 1, 1, 650000.00, 650000.00),
(4, 3, 11, 1, 300000.00, 600000.00),
(5, 4, 11, 1, 300000.00, 600000.00),
(6, 4, 16, 1, 280000.00, 560000.00);

INSERT INTO `booking_unit_allocations` (`booking_detail_id`, `equipment_unit_id`) VALUES
(3, 2),
(4, 21),
(5, 20),
(6, 27);

INSERT INTO `payments` (`id`, `booking_id`, `payment_method`, `payment_type`, `amount`, `payment_date`, `payment_status`, `proof_path`, `rejection_reason`, `verified_by`, `verified_at`) VALUES
(1, 1, 'Transfer Bank BCA', 'full', 1615000.00, '2026-12-02 10:25:00', 'menunggu_verifikasi', 'assets/uploads/proofs/sample_proof_bca.svg', NULL, NULL, NULL),
(2, 2, 'Transfer Bank BCA', 'full', 650000.00, '2026-12-02 08:40:00', 'berhasil', 'assets/uploads/proofs/sample_proof_bca.svg', NULL, 9, '2026-12-02 09:00:00'),
(3, 3, 'Transfer Bank BCA', 'dp', 300000.00, '2026-11-29 14:15:00', 'berhasil', 'assets/uploads/proofs/sample_proof_bca.svg', NULL, 4, '2026-11-29 14:30:00'),
(4, 4, 'Transfer Bank BCA', 'full', 986000.00, '2026-11-14 09:10:00', 'berhasil', 'assets/uploads/proofs/sample_proof_bca.svg', NULL, 4, '2026-11-14 09:20:00');

INSERT INTO `rental_records` (`id`, `booking_id`, `staff_id`, `pickup_date`, `expected_return_date`, `identity_guarantee_type`, `identity_guarantee_note`, `status`, `notes`) VALUES
(1, 3, 6, '2026-11-29 15:30:00', '2026-12-01 23:59:00', 'KTP', 'KTP a.n. Andrean (Studio Lensa Jogja)', 'terlambat', 'Sudah dicek fisik menyala normal saat keluar.'),
(2, 4, 6, '2026-11-14 15:15:00', '2026-11-16 23:59:00', 'KTP', 'KTM & KTP a.n. Raka Pratama', 'dikembalikan', 'Dikembalikan lengkap.');

INSERT INTO `return_records` (`id`, `rental_id`, `staff_id`, `actual_return_date`, `is_late`, `late_tier`, `late_fee`, `condition_summary`, `condition_notes`) VALUES
(1, 2, 6, '2026-11-16 22:30:00', 0, 'tepat_waktu', 0.00, 'baik', 'Lampu dan boomset kembali dalam kondisi baik dan lengkap.');

INSERT INTO `maintenance` (`id`, `equipment_unit_id`, `reported_by`, `technician_id`, `issue_description`, `repair_notes`, `repair_cost`, `repair_status`) VALUES
(1, 33, 6, 7, 'Motor roll axis bergetar saat membawa setup kamera > 2kg.', 'Kalibrasi ulang motor dan update firmware gimbal.', 150000.00, 'dalam_perbaikan'),
(2, 36, 6, 7, 'Pengecekan port HDMI In setelah pengembalian sewa sebelumnya.', 'Menunggu inspeksi pin HDMI.', 0.00, 'dalam_pemeriksaan');

INSERT INTO `inventory_logs` (`equipment_unit_id`, `user_id`, `activity`, `activity_date`, `notes`) VALUES
(2, 9, 'Alokasi Booking', '2026-12-02 09:00:00', 'Unit CAM-FX3-02 dialokasikan untuk MVZ-20261202-039'),
(21, 6, 'Serah Terima Keluar', '2026-11-29 15:30:00', 'Unit LGT-AP300-02 diserahkan ke Studio Lensa Jogja'),
(33, 7, 'Masuk Maintenance', '2026-11-30 11:00:00', 'STB-RS4-01 masuk perbaikan kalibrasi motor'),
(36, 6, 'Pengembalian Masuk', '2026-12-01 21:00:00', 'MON-NINJA-01 masuk antrean pemeriksaan teknisi');

-- -----------------------------------------------------------------------------
-- 11. Knowledge Base AI Resmi Manvirza
-- -----------------------------------------------------------------------------
INSERT INTO `knowledge_base` (`id`, `document_name`, `category`, `keywords`, `content`, `access_status`, `indexed_status`, `updated_by`) VALUES
(1, 'Profil & Lokasi Resmi Manvirza Media Sinema', 'Profil', 'profil alamat lokasi kontak whatsapp instagram Sleman Jombor Kragilan jam buka', 'Manvirza Equipment adalah platform penyewaan peralatan produksi film & broadcast milik Manvirza Media Sinema (Manvirza Group) di Sleman, D.I. Yogyakarta. Alamat kantor: Jl. Srikandi No. 9, Kragilan, Sinduadi, Mlati, Sleman 55597 (Gudang Jombor Lor No. 43A, Sinduadi, Mlati 55284). Telepon/WhatsApp resmi: +62 815-3333-8083. Instagram: @manvirzaequipment. YouTube: Manvirza Broadcast Indonesia.', 'public', 'indexed', 4),
(2, 'SOP Jadwal Sewa, Pengambilan & Syarat Identitas', 'SOP', 'syarat sewa mahasiswa ktp sim jaminan pengambilan jam buka prosedur booking', 'Syarat Sewa Manvirza: (1) Jaminan Identitas asli berupa KTP / SIM / NPWP / Paspor. (2) Alat dan penyewa wajib difoto saat serah terima di gudang. (3) Mengisi formulir pemesanan online dan menyetujui S&K. Waktu Sewa: Terhitung 00.00 hingga 23.59 WIB per tanggal. Pengambilan paling awal pukul 15.00 WIB (jika alat siap) dan paling lambat pukul 01.00 WIB.', 'public', 'indexed', 4),
(3, 'Ketentuan Pembayaran, DP 50%, Pembatalan & Denda', 'SOP', 'pembayaran dp uang muka lunas transfer bca denda telat terlambat batal refund', 'Pembayaran dilakukan via Transfer Bank BCA (8465-0921-4401 a.n. PT Manvirza Media Sinema) dengan unggah bukti bayar. Pelanggan dapat memilih Bayar Lunas 100% atau DP 50% untuk mengunci booking (DP hangus bila batal). Pelunasan maksimal saat pengembalian; keterlambatan pembayaran kena denda 2%/hari. Denda keterlambatan pengembalian (Overtime): 30 menit (00.30 WIB) = 25% total tagihan, 2 jam (02.00 WIB) = 50% total tagihan, 5 jam (05.00 WIB) = 100% total tagihan. Pembatalan alat H-7 denda 25%, Hari-H denda 50%.', 'public', 'indexed', 4),
(4, 'Ketentuan Equipment Guard & Pengiriman Armada', 'Layanan', 'guard pengawal granmax mobil antar kirim luar jogja yogyakarta', 'Paket kamera set sinema (FX3 Set, FX6 Set, Dzofilm Vespid Set) dan lighting set besar (Storm 1200x, Lighting Package A/B/C) wajib menggunakan Equipment Guard dengan tarif Rp 300.000/hari (Camera Set Guard / Cinema Lens Guard / Lighting Guard / Additional Luar Jogja). Untuk pengantaran alat tersedia layanan Granmax Box Rp 250.000/hari atau Granmax Box + Driver Rp 350.000/hari (Luar Yogyakarta +Rp 100.000/diem).', 'public', 'indexed', 4),
(5, 'Pricelist Kamera, Lensa, Lighting & Audio (Oct 2026)', 'Pricelist', 'harga sewa pricelist kamera sony fx3 fx6 fx30 a7iv lensa gm aputure 300d 600d audio zoom sennheiser drone', 'Ringkasan Tarif Harian Resmi (Pricelist MFE Oct 2026): Sony FX3 Rp 650.000/hari (incl. Cage, 2x CFA 80GB, 3x NP-FZ100); Sony FX6 Rp 1.000.000/hari; Sony FX30 Rp 450.000/hari; Sony A7 IV Rp 450.000/hari; Sony GM II 24-70mm Rp 300.000/hari; Dzofilm Vespid Prime Pack Rp 1.200.000/hari; Aputure LS 300d II Rp 300.000/hari (incl. C-Stand, Overlength, Sand Bag); Aputure LS 600d Pro Rp 450.000/hari; Boomset A (NTG4+ & H6) Rp 280.000/hari; DJI Ronin RS4 Rp 500.000/hari; DJI Mini 4 Pro Rp 1.000.000/hari (Pilot Jogja Rp 300.000/hari).', 'public', 'indexed', 5),
(6, 'Panduan Penggunaan & Troubleshooting Dasar Kamera/Lighting', 'Manual', 'manual panduan troubleshooting baterai vmount overheat cahaya kelengkapan', 'Pastikan baterai NP-FZ100 atau V-Mount terpasang rapat sebelum menyalakan kamera Sony FX3/FX6. Untuk perekaman 4K 120fps pada Sony FX3, wajib menggunakan kartu memori CF-Express Type-A yang sudah disertakan dalam paket. Pada lampu Aputure 300d II/600d Pro, selalu pasang kabel pengunci Neutrik ke control box sebelum menghubungkan ke sumber listrik atau genset.', 'public', 'indexed', 7),
(7, 'SOP Internal Audit Kerusakan & Biaya Penggantian MFED (Rahasia)', 'SOP', 'internal rahasia mfed nilai ganti rugi kerusakan audit gudang', 'Dokumen Internal Khusus Staff/Admin: Setiap pengembalian wajib diperiksa sensor kamera, pin HDMI, konektor XLR, dan kelengkapan baterai. Jika terjadi kerusakan di lokasi, teknisi wajib membuat tiket maintenance dan melampirkan estimasi biaya perbaikan sesuai nilai database MFED.', 'restricted', 'indexed', 4);

