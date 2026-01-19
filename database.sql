-- --------------------------------------------------------
-- Database: `bogorior_kitchenset`
-- --------------------------------------------------------

CREATE DATABASE IF NOT EXISTS `bogorior_kitchenset` 
DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `bogorior_kitchenset`;

-- --------------------------------------------------------
-- Table structure for table `pelanggan`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `pelanggan` (
  `id_pelanggan` int NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `no_whatsapp` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `alamat` text,
  `tanggal_daftar` datetime DEFAULT CURRENT_TIMESTAMP,
  `status_pelanggan` enum('prospek','klien','selesai') DEFAULT 'prospek',
  `sumber` enum('website','instagram','facebook','tiktok','referensi','lainnya') DEFAULT 'website',
  `catatan` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pelanggan`),
  KEY `idx_status_pelanggan` (`status_pelanggan`),
  KEY `idx_sumber_pelanggan` (`sumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `konsultasi`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `konsultasi` (
  `id_konsultasi` int NOT NULL AUTO_INCREMENT,
  `id_pelanggan` int DEFAULT NULL,
  `nama_konsultan` varchar(100) DEFAULT NULL,
  `no_whatsapp` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `jenis_layanan` enum('custom','premium','renovasi','interior','konsultasi_desain') NOT NULL,
  `budget` enum('5-10','10-20','20-35','35-50','50+') NOT NULL,
  `ukuran_dapur` varchar(50) DEFAULT NULL,
  `alamat_lokasi` text,
  `pesan_kebutuhan` text,
  `tanggal_konsultasi` datetime DEFAULT CURRENT_TIMESTAMP,
  `status_konsultasi` enum('baru','diproses','dijadwalkan','selesai','dibatalkan') DEFAULT 'baru',
  `dihubungi` enum('ya','belum') DEFAULT 'belum',
  `jadwal_survey` datetime DEFAULT NULL,
  `catatan_admin` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_konsultasi`),
  KEY `fk_konsultasi_pelanggan` (`id_pelanggan`),
  KEY `idx_status_konsultasi` (`status_konsultasi`),
  CONSTRAINT `fk_konsultasi_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `project`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `project` (
  `id_project` int NOT NULL AUTO_INCREMENT,
  `id_pelanggan` int NOT NULL,
  `id_konsultasi` int DEFAULT NULL,
  `kode_project` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL, -- PERUBAHAN: NOT NULL
  `nama_project` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_project` enum('custom','premium','renovasi','interior','konsultasi_desain') COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori_desain` enum('minimalist','modern','classic','luxury','contemporary','industrial') COLLATE utf8mb4_unicode_ci NOT NULL,
  `luas_area` decimal(5,2) NOT NULL,
  `lokasi_project` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat_lengkap` text COLLATE utf8mb4_unicode_ci,
  `budget_project` decimal(12,2) NOT NULL,
  `biaya_actual` decimal(12,2) DEFAULT NULL,
  `durasi_pengerjaan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskripsi_project` text COLLATE utf8mb4_unicode_ci,
  `testimoni_client` text COLLATE utf8mb4_unicode_ci,
  `rating_project` int DEFAULT NULL CHECK (`rating_project` >= 1 AND `rating_project` <= 5),
  `status_project` enum('desain','approval_desain','produksi','pemasangan','finishing','selesai','garansi') COLLATE utf8mb4_unicode_ci DEFAULT 'desain',
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `tanggal_garansi` date DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_project`),
  UNIQUE KEY `uniq_kode_project` (`kode_project`), -- PERUBAHAN: UNIQUE KEY
  KEY `fk_project_pelanggan` (`id_pelanggan`),
  KEY `fk_project_konsultasi` (`id_konsultasi`),
  KEY `idx_status_project` (`status_project`),
  CONSTRAINT `fk_project_konsultasi` FOREIGN KEY (`id_konsultasi`) REFERENCES `konsultasi` (`id_konsultasi`) ON DELETE SET NULL,
  CONSTRAINT `fk_project_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `gallery_project`  
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `gallery_project` (
  `id_gallery` int NOT NULL AUTO_INCREMENT,
  `id_project` int NOT NULL,
  `jenis_foto` enum('sebelum','proses','sesudah','detail','desain','material') NOT NULL,
  `nama_file` varchar(255) NOT NULL,
  `url_foto` varchar(255) NOT NULL,
  `deskripsi_foto` varchar(200) DEFAULT NULL,
  `thumbnail` tinyint DEFAULT '0',
  `urutan` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_gallery`),
  KEY `fk_gallery_project` (`id_project`),
  CONSTRAINT `fk_gallery_project` FOREIGN KEY (`id_project`) REFERENCES `project` (`id_project`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `material_project`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `material_project` (
  `id_material` int NOT NULL AUTO_INCREMENT,
  `id_project` int NOT NULL,
  `nama_material` varchar(100) NOT NULL,
  `jenis_material` enum('kabinet','countertop','hardware','finishing','aksesoris') NOT NULL,
  `spesifikasi` text,
  `merk` varchar(50) DEFAULT NULL,
  `jumlah` int DEFAULT '1',
  `satuan` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_material`),
  KEY `fk_material_project` (`id_project`),
  CONSTRAINT `fk_material_project` FOREIGN KEY (`id_project`) REFERENCES `project` (`id_project`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `artikel`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `artikel` (
  `id_artikel` int NOT NULL AUTO_INCREMENT,
  `judul_artikel` varchar(200) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `konten` longtext NOT NULL,
  `excerpt` text,
  `gambar_utama` varchar(255) DEFAULT NULL,
  `kategori` enum('tips_panduan','desain_inspirasi','perawatan_maintenance','material_finishing','tren_terbaru','case_study') NOT NULL,
  `tags` text,
  `penulis` varchar(100) DEFAULT 'Admin Bogorior',
  `status_artikel` enum('draft','publish','featured','arsip') DEFAULT 'draft',
  `featured` tinyint DEFAULT '0',
  `tanggal_publish` date DEFAULT NULL,
  `views` int DEFAULT '0',
  `meta_title` varchar(200) DEFAULT NULL,
  `meta_description` varchar(300) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_artikel`),
  UNIQUE KEY `uniq_slug_artikel` (`slug`),
  KEY `idx_kategori_artikel` (`kategori`),
  KEY `idx_status_artikel` (`status_artikel`),
  KEY `idx_featured_artikel` (`featured`),
  KEY `idx_tanggal_publish` (`tanggal_publish`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `paket_layanan`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `paket_layanan` (
  `id_paket` int NOT NULL AUTO_INCREMENT,
  `nama_paket` varchar(100) NOT NULL,
  `slug_paket` varchar(100) NOT NULL,
  `jenis_layanan` enum('custom','premium','renovasi','interior') NOT NULL,
  `harga_mulai` decimal(12,2) NOT NULL,
  `deskripsi_singkat` text,
  `deskripsi_lengkap` text,
  `fitur` text,
  `spesifikasi` text,
  `gambar_paket` varchar(255) DEFAULT NULL,
  `popular` tinyint DEFAULT '0',
  `urutan` int DEFAULT '0',
  `aktif` tinyint DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_paket`),
  UNIQUE KEY `uniq_slug_paket` (`slug_paket`),
  KEY `idx_jenis_paket` (`jenis_layanan`),
  KEY `idx_popular_paket` (`popular`),
  KEY `idx_aktif_paket` (`aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `testimoni`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `testimoni` (
  `id_testimoni` int NOT NULL AUTO_INCREMENT,
  `id_project` int DEFAULT NULL,
  `nama_client` varchar(100) NOT NULL,
  `foto_client` varchar(255) DEFAULT NULL,
  `rating` int NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
  `testimoni` text NOT NULL,
  `jenis_project` varchar(50) DEFAULT NULL,
  `lokasi` varchar(100) DEFAULT NULL,
  `status_testimoni` enum('pending','approved','featured','arsip') DEFAULT 'pending',
  `featured` tinyint DEFAULT '0',
  `tanggal_testimoni` date DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_testimoni`),
  KEY `fk_testimoni_project` (`id_project`),
  KEY `idx_status_testimoni` (`status_testimoni`),
  KEY `idx_featured_testimoni` (`featured`),
  CONSTRAINT `fk_testimoni_project` FOREIGN KEY (`id_project`) REFERENCES `project` (`id_project`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `team`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `team` (
  `id_team` int NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `posisi` varchar(100) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `bio` text,
  `pengalaman` varchar(100) DEFAULT NULL,
  `keahlian` text,
  `email` varchar(100) DEFAULT NULL,
  `no_whatsapp` varchar(20) DEFAULT NULL,
  `urutan` int DEFAULT '0',
  `aktif` tinyint DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_team`),
  KEY `idx_aktif_team` (`aktif`),
  KEY `idx_urutan_team` (`urutan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `area_layanan`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `area_layanan` (
  `id_area` int NOT NULL AUTO_INCREMENT,
  `nama_area` varchar(100) NOT NULL,
  `jenis_area` enum('kota','kabupaten','sekitar','luar_kota') NOT NULL,
  `daftar_lokasi` text,
  `deskripsi` text,
  `aktif` tinyint DEFAULT '1',
  `urutan` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_area`),
  KEY `idx_jenis_area` (`jenis_area`),
  KEY `idx_aktif_area` (`aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `subscriber`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `subscriber` (
  `id_subscriber` int NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `status` enum('aktif','unsubscribe','bounced') DEFAULT 'aktif',
  `tanggal_subscribe` datetime DEFAULT CURRENT_TIMESTAMP,
  `terakhir_kirim` datetime DEFAULT NULL,
  `token_unsubscribe` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_subscriber`),
  UNIQUE KEY `uniq_email_subscriber` (`email`),
  UNIQUE KEY `uniq_token_subscriber` (`token_unsubscribe`),
  KEY `idx_status_subscriber` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `admin_users`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id_admin` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('super_admin','admin','desainer','marketing','cs') DEFAULT 'admin',
  `foto_profil` varchar(255) DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL,
  `alamat` text,
  `bio` text,
  `last_login` datetime DEFAULT NULL,
  `last_ip` varchar(45) DEFAULT NULL,
  `aktif` tinyint DEFAULT '1',
  `registration_key` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_admin`),
  UNIQUE KEY `uniq_username_admin` (`username`),
  UNIQUE KEY `uniq_email_admin` (`email`),
  UNIQUE KEY `uniq_key_admin` (`registration_key`),
  KEY `idx_role_admin` (`role`),
  KEY `idx_aktif_admin` (`aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel untuk menyimpan session admin  
CREATE TABLE IF NOT EXISTS `admin_sessions` (
  `id_session` int NOT NULL AUTO_INCREMENT,
  `admin_id` int NOT NULL,
  `token` varchar(128) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` datetime NOT NULL,
  `last_activity` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  PRIMARY KEY (`id_session`),
  UNIQUE KEY `uniq_token` (`token`),
  KEY `fk_sessions_admin` (`admin_id`),
  KEY `idx_token` (`token`),
  KEY `idx_expires_at` (`expires_at`),
  CONSTRAINT `fk_sessions_admin` FOREIGN KEY (`admin_id`) REFERENCES `admin_users` (`id_admin`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ✅ SOLUSI YANG BENAR & AMAN (LANGSUNG JALAN)

-- Karena kolom TERBUKTI belum ada, kamu AMAN jalankan ini:

ALTER TABLE admin_users
ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL,
ADD COLUMN reset_token_expires DATETIME DEFAULT NULL;

ALTER TABLE admin_users
ADD UNIQUE KEY uniq_reset_token (reset_token);

-- --------------------------------------------------------
-- Table structure for table `notifikasi_admin`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `notifikasi_admin` (
  `id_notifikasi` int NOT NULL AUTO_INCREMENT,
  `id_admin` int DEFAULT NULL,
  `tipe_notifikasi` enum('info','warning','success','danger') DEFAULT 'info',
  `judul` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `dibaca` tinyint DEFAULT '0',
  `dibaca_pada` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notifikasi`),
  KEY `fk_notifikasi_admin` (`id_admin`),
  KEY `idx_dibaca_notifikasi` (`dibaca`),
  KEY `idx_tipe_notifikasi` (`tipe_notifikasi`),
  CONSTRAINT `fk_notifikasi_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_users` (`id_admin`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `pengaturan_situs`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `pengaturan_situs` (
  `id_pengaturan` int NOT NULL AUTO_INCREMENT,
  `kategori` varchar(50) NOT NULL,
  `kunci` varchar(50) NOT NULL,
  `nilai` text,
  `tipe` enum('text','textarea','number','email','tel','url','boolean','json','select') DEFAULT 'text',
  `label` varchar(100) DEFAULT NULL,
  `placeholder` varchar(100) DEFAULT NULL,
  `opsi` text,
  `urutan` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengaturan`),
  UNIQUE KEY `uniq_kunci_pengaturan` (`kunci`),
  KEY `idx_kategori_pengaturan` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `halaman`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `halaman` (
  `id_halaman` int NOT NULL AUTO_INCREMENT,
  `judul_halaman` varchar(200) NOT NULL,
  `slug_halaman` varchar(100) NOT NULL,
  `konten` longtext,
  `jenis_halaman` enum('tentang','kontak','syarat_ketentuan','kebijakan_privasi','faq','lainnya') DEFAULT 'lainnya',
  `meta_title` varchar(200) DEFAULT NULL,
  `meta_description` text,
  `status_halaman` enum('draft','publish') DEFAULT 'publish',
  `urutan` int DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_halaman`),
  UNIQUE KEY `uniq_slug_halaman` (`slug_halaman`),
  KEY `idx_jenis_halaman` (`jenis_halaman`),
  KEY `idx_status_halaman` (`status_halaman`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `faq`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `faq` (
  `id_faq` int NOT NULL AUTO_INCREMENT,
  `pertanyaan` text NOT NULL,
  `jawaban` text NOT NULL,
  `kategori` enum('layanan','pembayaran','garansi','pemasangan','material','umum') DEFAULT 'umum',
  `urutan` int DEFAULT '0',
  `aktif` tinyint DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_faq`),
  KEY `idx_kategori_faq` (`kategori`),
  KEY `idx_aktif_faq` (`aktif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `aktivitas_admin`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `aktivitas_admin` (
  `id_aktivitas` int NOT NULL AUTO_INCREMENT,
  `id_admin` int DEFAULT NULL,
  `tipe_aktivitas` enum('login','logout','create','update','delete','export','import','backup') NOT NULL,
  `modul` varchar(50) NOT NULL,
  `deskripsi` text,
  `data_sebelum` json DEFAULT NULL,
  `data_sesudah` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_aktivitas`),
  KEY `fk_aktivitas_admin` (`id_admin`),
  KEY `idx_tipe_aktivitas` (`tipe_aktivitas`),
  KEY `idx_modul_aktivitas` (`modul`),
  KEY `idx_tanggal_aktivitas` (`created_at`),
  CONSTRAINT `fk_aktivitas_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin_users` (`id_admin`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `pesan_kontak`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `pesan_kontak` (
  `id_pesan` int NOT NULL AUTO_INCREMENT,
  `nama_pengirim` varchar(100) NOT NULL,
  `email_pengirim` varchar(100) NOT NULL,
  `no_whatsapp` varchar(20) DEFAULT NULL,
  `subjek` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `status_pesan` enum('baru','dibaca','dibalas','selesai') DEFAULT 'baru',
  `dibaca_pada` datetime DEFAULT NULL,
  `dibalas_pada` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pesan`),
  KEY `idx_status_pesan` (`status_pesan`),
  KEY `idx_tanggal_pesan` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- TRIGGER untuk kode project otomatis
-- --------------------------------------------------------

DELIMITER $$

DROP TRIGGER IF EXISTS `before_insert_project`;

CREATE TRIGGER `before_insert_project`
BEFORE INSERT ON `project`
FOR EACH ROW
BEGIN
    DECLARE tahun CHAR(4);
    DECLARE nomor_urut INT;
    
    SET tahun = YEAR(CURDATE());
    
    -- Mencari nomor urut terakhir dengan memaksa standarisasi collation agar tidak error LIKE
    SELECT IFNULL(MAX(CAST(SUBSTRING(kode_project, 8) AS UNSIGNED)), 0) + 1 
    INTO nomor_urut
    FROM `project` 
    WHERE kode_project COLLATE utf8mb4_unicode_ci LIKE CONCAT('KS', tahun, '-%') COLLATE utf8mb4_unicode_ci;
    
    -- Jika di tahun baru data kosong, nomor_urut akan otomatis kembali ke 1
    -- Format: KS2026-0001
    SET NEW.kode_project = CONCAT('KS', tahun, '-', LPAD(nomor_urut, 4, '0'));
END$$

DELIMITER ;

-- --------------------------------------------------------
-- INSERT DATA AWAL (DENGAN DATA LENGKAP UNTUK TESTING)
-- --------------------------------------------------------

-- Data Admin dengan registration key (Password: password)
INSERT INTO `admin_users` (`username`, `password`, `nama_lengkap`, `email`, `role`, `registration_key`, `aktif`, `whatsapp`, `alamat`, `bio`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator Utama', 'admin@bogorior.com', 'super_admin', 'BOGORIOR-ADMIN-KEY-2024', 1, '628977288600', 'Jl. Administrasi No. 1, Bogor', 'Super Administrator Bogorior KitchenSet'),
('desainer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmad Rizki', 'desainer@bogorior.com', 'desainer', 'BOGORIOR-DESIGNER-KEY-2024', 1, '628977288601', 'Jl. Desainer No. 2, Bogor', 'Lead Designer dengan 8+ tahun pengalaman'),
('marketing', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Wijaya', 'marketing@bogorior.com', 'marketing', 'BOGORIOR-MARKETING-KEY-2024', 1, '628977288602', 'Jl. Marketing No. 3, Bogor', 'Marketing Specialist Bogorior');

-- Data Pelanggan untuk testing
INSERT INTO `pelanggan` (`nama_lengkap`, `no_whatsapp`, `email`, `alamat`, `status_pelanggan`, `sumber`, `catatan`) VALUES
('Budi Santoso', '628123456789', 'budi@email.com', 'Jl. Merdeka No. 123, Bogor Utara', 'klien', 'website', 'Pelanggan tetap sejak 2023'),
('Sari Dewi', '628987654321', 'sari@email.com', 'Jl. Sudirman No. 45, Cibinong', 'prospek', 'instagram', 'Baru konsultasi kemarin'),
('Rudi Hartono', '628555666777', 'rudi@email.com', 'Jl. Gatot Subroto No. 67, Depok', 'klien', 'referensi', 'Referred by Budi Santoso'),
('Linda Wijaya', '628111222333', 'linda@email.com', 'Jl. Juanda No. 89, Bogor Selatan', 'selesai', 'facebook', 'Project sudah selesai dengan baik');

-- Data Konsultasi
INSERT INTO `konsultasi` (`id_pelanggan`, `nama_konsultan`, `no_whatsapp`, `email`, `jenis_layanan`, `budget`, `ukuran_dapur`, `alamat_lokasi`, `pesan_kebutuhan`, `status_konsultasi`, `dihubungi`) VALUES
(1, 'Budi Santoso', '628123456789', 'budi@email.com', 'custom', '20-35', '3x4 meter', 'Jl. Merdeka No. 123, Bogor Utara', 'Ingin kitchen set L-shaped dengan material kayu solid', 'diproses', 'ya'),
(2, 'Sari Dewi', '628987654321', 'sari@email.com', 'premium', '35-50', '4x5 meter', 'Jl. Sudirman No. 45, Cibinong', 'Mau kitchen set modern dengan countertop granit', 'baru', 'belum');

-- Data Project (dengan kode otomatis dari trigger)
INSERT INTO `project` (`id_pelanggan`, `id_konsultasi`, `nama_project`, `jenis_project`, `kategori_desain`, `luas_area`, `lokasi_project`, `alamat_lengkap`, `budget_project`, `biaya_actual`, `durasi_pengerjaan`, `deskripsi_project`, `status_project`, `tanggal_mulai`) VALUES
(1, 1, 'Kitchen Set Modern Minimalist', 'custom', 'minimalist', 25.50, 'Bogor Utara', 'Jl. Merdeka No. 123, RT 01/RW 02, Bogor Utara', 25000000.00, 24500000.00, '4 minggu', 'Kitchen set L-shaped dengan material HPL finishing matt', 'produksi', '2024-01-15'),
(3, NULL, 'Renovasi Dapur Lengkap', 'renovasi', 'modern', 35.20, 'Cibinong', 'Jl. Gatot Subroto No. 67, Cibinong', 45000000.00, 43000000.00, '6 minggu', 'Renovasi total dapur termasuk plumbing dan electrical', 'pemasangan', '2024-02-01'),
(4, NULL, 'Kitchen Set Premium Luxury', 'premium', 'luxury', 30.00, 'Depok', 'Jl. Juanda No. 89, Depok', 75000000.00, 72000000.00, '8 minggu', 'Kitchen set dengan material import dan hardware Germany', 'selesai', '2024-01-01');

-- Data Paket Layanan
INSERT INTO `paket_layanan` (`nama_paket`, `slug_paket`, `jenis_layanan`, `harga_mulai`, `deskripsi_singkat`, `fitur`, `popular`, `urutan`) VALUES
('Kitchen Set Custom', 'kitchen-set-custom', 'custom', 8500000.00, 'Desain sesuai keinginan dan kebutuhan ruang dapur Anda dengan material pilihan', 'Desain 3D Preview\nMaterial Multipleks dan HPL\nFree Konsultasi Desain\nGaransi 3 Tahun', 0, 1),
('Kitchen Set Premium', 'kitchen-set-premium', 'premium', 15000000.00, 'Kitchen set dengan material import dan finishing terbaik untuk hasil maksimal', 'Material Import (MDF, Particle Board)\nFinishing PVC dan acrylic\nHardware Germany (Blum, Hettich)\nGaransi 5 Tahun', 1, 2),
('Renovasi Dapur Lengkap', 'renovasi-dapur-lengkap', 'renovasi', 25000000.00, 'Transformasi total dapur Anda mulai dari desain, pembongkaran, hingga pemasangan', 'All-in Package\nTim Profesional Lengkap\nBersih-Bersih Setelah Pemasangan\nProject Management', 0, 3);

-- Data Team
INSERT INTO `team` (`nama_lengkap`, `posisi`, `bio`, `pengalaman`, `keahlian`, `email`, `no_whatsapp`, `urutan`) VALUES
('Ahmad Rizki', 'Lead Designer', '8+ tahun pengalaman dalam desain interior dan kitchen set. Spesialis dalam konsep modern dan minimalis.', '8+ tahun', 'Desain Modern & Minimalis, 3D Modeling, Space Optimization', 'ahmad@bogorior.com', '628977288601', 1),
('Sarah Wijaya', 'Project Manager', 'Mengawasi seluruh proses dari desain hingga instalasi untuk memastikan kualitas dan ketepatan waktu.', '6+ tahun', 'Project Management, Quality Control, Client Communication', 'sarah@bogorior.com', '628977288602', 2),
('Budi Santoso', 'Head Craftsman', '15+ tahun pengalaman dalam pengerjaan kayu dan furniture. Ahli dalam finishing dan detail craftsmanship.', '15+ tahun', 'Woodworking, Finishing, Installation, Quality Assurance', 'budi@bogorior.com', '628977288603', 3);

-- Data Area Layanan
INSERT INTO `area_layanan` (`nama_area`, `jenis_area`, `daftar_lokasi`, `aktif`, `urutan`) VALUES
('Bogor Kota', 'kota', 'Bogor Selatan, Bogor Utara, Bogor Timur, Bogor Barat, Tanah Sareal', 1, 1),
('Kabupaten Bogor', 'kabupaten', 'Cibinong, Citeureup, Gunung Putri, Cileungsi, Jonggol, Ciawi', 1, 2),
('Sekitar Bogor', 'sekitar', 'Depok, Ciampea, Dramaga, Megamendung, Cisarua, Sukaraja', 1, 3),
('Luar Kota', 'luar_kota', 'Jakarta, Tangerang, Bekasi, Bandung (konsultasi online)', 1, 4);

-- Data Pengaturan Situs
INSERT INTO `pengaturan_situs` (`kategori`, `kunci`, `nilai`, `tipe`, `label`, `urutan`) VALUES
('general', 'nama_perusahaan', 'Bogorior KitchenSet', 'text', 'Nama Perusahaan', 1),
('general', 'slogan', 'Spesialis Kitchen Set Custom & Premium', 'text', 'Slogan Perusahaan', 2),
('general', 'telepon', '628977288602', 'tel', 'Nomor Telepon', 3),
('general', 'whatsapp', '628977288602', 'tel', 'Nomor WhatsApp', 4),
('general', 'email', 'hello@bogorior.com', 'email', 'Email Perusahaan', 5),
('general', 'alamat', 'Jl. Contoh No. 123, Bogor, Jawa Barat', 'textarea', 'Alamat Perusahaan', 6),
('general', 'jam_operasional', 'Senin - Sabtu: 08:00 - 17:00', 'text', 'Jam Operasional', 7),
('general', 'tahun_berdiri', '2014', 'number', 'Tahun Berdiri', 8),

('social', 'instagram', 'https://instagram.com/bogorior', 'url', 'Instagram', 1),
('social', 'facebook', 'https://facebook.com/bogorior', 'url', 'Facebook', 2),
('social', 'tiktok', 'https://tiktok.com/@bogorior', 'url', 'TikTok', 3),
('social', 'youtube', 'https://youtube.com/bogorior', 'url', 'YouTube', 4),

('seo', 'meta_description', 'Bogorior KitchenSet - Spesialis kitchen set custom dan premium dengan pengalaman 10+ tahun di industri mebel.', 'textarea', 'Meta Description', 1),
('seo', 'meta_keywords', 'kitchen set, kitchen set bogor, kitchen set custom, kitchen set premium, renovasi dapur', 'text', 'Meta Keywords', 2),

('kontak', 'map_embed', '<iframe src="https://maps.google.com/maps?q=bogor&t=&z=13&ie=UTF8&iwloc=&output=embed" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>', 'textarea', 'Embed Google Maps', 1),
('kontak', 'koordinat_map', '-6.597147,106.806039', 'text', 'Koordinat Peta', 2),

('statistik', 'total_project', '500+', 'text', 'Total Project Selesai', 1),
('statistik', 'tahun_pengalaman', '10+', 'text', 'Tahun Pengalaman', 2),
('statistik', 'kepuasan_client', '98%', 'text', 'Kepuasan Client', 3),
('statistik', 'garansi', '5 Tahun', 'text', 'Garansi', 4),

('fitur', 'garansi_tahun', '5', 'number', 'Tahun Garansi', 1),
('fitur', 'proses_pengerjaan', '3-4', 'number', 'Minggu Pengerjaan', 2),
('fitur', 'free_survey', '1', 'boolean', 'Free Survey', 3),
('fitur', 'cicilan_bulan', '36', 'number', 'Bulan Cicilan 0%', 4);

-- Data FAQ
INSERT INTO `faq` (`pertanyaan`, `jawaban`, `kategori`, `urutan`) VALUES
('Berapa lama proses pengerjaan kitchen set?', 'Proses pengerjaan kitchen set biasanya membutuhkan waktu 3-4 minggu, tergantung kompleksitas desain dan ketersediaan material. Breakdown waktu: 1 minggu untuk desain & approval, 2-3 minggu produksi di workshop, 1-2 hari instalasi di lokasi.', 'layanan', 1),
('Apakah tersedia layanan survey gratis?', 'Ya, kami menyediakan layanan survey gratis ke lokasi untuk area Bogor dan sekitarnya. Survey meliputi pengukuran ruang, konsultasi kebutuhan, dan diskusi konsep desain. Untuk area luar Bogor, tersedia konsultasi online via video call.', 'layanan', 2),
('Bagaimana sistem pembayarannya?', 'Pembayaran dilakukan secara bertahap: 50% DP setelah approval desain, 40% sebelum instalasi, dan 10% setelah serah terima. Kami juga menerima pembayaran via transfer bank, kartu kredit (cicilan 0% tersedia), dan cash.', 'pembayaran', 1),
('Apakah ada garansi untuk kitchen set?', 'Ya, kami memberikan garansi 5 tahun untuk kitchen set premium dan 3 tahun untuk kitchen set custom. Garansi mencakup material dan pengerjaan. Kami juga menyediakan layanan after-sales untuk maintenance dan perbaikan.', 'garansi', 1),
('Bisa custom desain sesuai keinginan?', 'Tentu! Kami spesialis dalam kitchen set custom. Tim desainer kami akan membuat desain 3D sesuai konsep yang Anda inginkan. Anda bisa request revisi hingga puas dengan hasil desain sebelum produksi dimulai.', 'layanan', 3),
('Material apa saja yang digunakan?', 'Kami menggunakan material berkualitas: Multipleks MR Grade untuk custom, MDF waterproof untuk premium, HPL/PVC finishing, hardware Germany (Blum/Hettich), dan berbagai pilihan material countertop (granit, quartz, solid surface).', 'material', 1);

-- Data Halaman
INSERT INTO `halaman` (`judul_halaman`, `slug_halaman`, `konten`, `jenis_halaman`, `status_halaman`) VALUES
('Tentang Kami', 'tentang-kami', '<p>Bogorior KitchenSet hadir sebagai solusi terpercaya untuk kebutuhan kitchen set custom dan premium di wilayah Bogor dan sekitarnya. Dengan pengalaman lebih dari 10 tahun, kami telah membantu ratusan keluarga mewujudkan dapur impian mereka.</p>', 'tentang', 'publish'),
('Syarat dan Ketentuan', 'syarat-ketentuan', '<p>Syarat dan ketentuan layanan Bogorior KitchenSet...</p>', 'syarat_ketentuan', 'publish'),
('Kebijakan Privasi', 'kebijakan-privasi', '<p>Kebijakan privasi data pelanggan...</p>', 'kebijakan_privasi', 'publish');

-- Data Artikel Contoh
INSERT INTO `artikel` (`judul_artikel`, `slug`, `konten`, `excerpt`, `kategori`, `tags`, `penulis`, `status_artikel`, `featured`, `tanggal_publish`, `views`) VALUES
('7 Tips Memilih Kitchen Set yang Tepat untuk Rumah Anda', 'tips-memilih-kitchen-set-tepat', '<p>Panduan lengkap memilih kitchen set...</p>', 'Panduan lengkap untuk memilih kitchen set sesuai kebutuhan, budget, dan gaya hidup keluarga.', 'tips_panduan', 'tips,kitchen set,panduan', 'Admin Bogorior', 'publish', 1, '2024-01-15', 1250),
('10 Tren Desain Dapur Modern 2024', 'tren-desain-dapur-modern-2024', '<p>Eksplorasi tren terbaru dalam desain dapur modern...</p>', 'Eksplorasi tren terbaru dalam desain dapur modern. Dari smart storage hingga sustainable materials.', 'tren_terbaru', 'tren,desain,modern', 'Desainer', 'publish', 0, '2024-01-08', 2500);

-- Data Testimoni Contoh
INSERT INTO `testimoni` (`id_project`, `nama_client`, `rating`, `testimoni`, `jenis_project`, `lokasi`, `status_testimoni`, `featured`, `tanggal_testimoni`) VALUES
(3, 'Linda Wijaya', 5, 'Hasilnya melebihi ekspektasi! Desainnya sesuai banget dengan konsep yang saya inginkan. Timnya profesional dan rapih sekali pengerjaannya.', 'Kitchen Set Premium', 'Depok', 'approved', 1, '2024-01-10'),
(3, 'Budi Santoso', 5, 'Proses dari konsultasi sampai pemasangan sangat memuaskan. Garansi 5 tahun bikin tenang. Recommended banget untuk yang cari kitchen set berkualitas!', 'Renovasi Dapur', 'Cibinong', 'approved', 1, '2024-01-05');

-- --------------------------------------------------------
-- VIEW untuk dashboard
-- --------------------------------------------------------

CREATE VIEW `view_dashboard_stats` AS
SELECT 
    (SELECT COUNT(*) FROM pelanggan) as total_pelanggan,
    (SELECT COUNT(*) FROM konsultasi WHERE status_konsultasi = 'baru') as konsultasi_baru,
    (SELECT COUNT(*) FROM project) as total_project,
    (SELECT COUNT(*) FROM project WHERE status_project = 'selesai') as project_selesai,
    (SELECT COUNT(*) FROM project WHERE status_project IN ('desain', 'produksi', 'pemasangan')) as project_aktif,
    (SELECT COUNT(*) FROM artikel WHERE status_artikel = 'publish') as total_artikel,
    (SELECT COUNT(*) FROM testimoni WHERE status_testimoni = 'approved') as total_testimoni,
    (SELECT COUNT(*) FROM subscriber WHERE status = 'aktif') as total_subscriber;

CREATE VIEW `view_project_summary` AS
SELECT 
    p.*,
    pl.nama_lengkap as nama_pelanggan,
    pl.no_whatsapp as whatsapp_pelanggan,
    pl.email as email_pelanggan,
    DATEDIFF(p.tanggal_selesai, p.tanggal_mulai) as hari_pengerjaan
FROM project p
LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan;

CREATE VIEW `view_konsultasi_detail` AS
SELECT 
    k.*,
    p.nama_lengkap as nama_pelanggan,
    p.email as email_pelanggan,
    p.no_whatsapp as whatsapp_pelanggan,
    CASE 
        WHEN k.jenis_layanan = 'custom' THEN 'Kitchen Set Custom'
        WHEN k.jenis_layanan = 'premium' THEN 'Kitchen Set Premium'
        WHEN k.jenis_layanan = 'renovasi' THEN 'Renovasi Dapur'
        WHEN k.jenis_layanan = 'interior' THEN 'Interior Design'
        ELSE 'Konsultasi Desain'
    END as jenis_layanan_text,
    CASE 
        WHEN k.budget = '5-10' THEN 'Rp 5-10 Juta'
        WHEN k.budget = '10-20' THEN 'Rp 10-20 Juta'
        WHEN k.budget = '20-35' THEN 'Rp 20-35 Juta'
        WHEN k.budget = '35-50' THEN 'Rp 35-50 Juta'
        ELSE 'Rp 50+ Juta'
    END as budget_text
FROM konsultasi k
LEFT JOIN pelanggan p ON k.id_pelanggan = p.id_pelanggan;

-- --------------------------------------------------------
-- INDEX tambahan untuk performa
-- --------------------------------------------------------

CREATE INDEX `idx_pelanggan_tanggal` ON `pelanggan` (`tanggal_daftar`);
CREATE INDEX `idx_project_tanggal` ON `project` (`created_at`, `tanggal_mulai`, `tanggal_selesai`);
CREATE INDEX `idx_konsultasi_tanggal` ON `konsultasi` (`tanggal_konsultasi`);
CREATE INDEX `idx_artikel_tanggal` ON `artikel` (`tanggal_publish`, `created_at`);
CREATE INDEX `idx_testimoni_tanggal` ON `testimoni` (`tanggal_testimoni`);
CREATE INDEX `idx_aktivitas_admin_tanggal` ON `aktivitas_admin` (`created_at`);

-- --------------------------------------------------------
-- PROCEDURE untuk backup data
-- --------------------------------------------------------

DELIMITER $$

CREATE PROCEDURE `backup_daily_data`()
BEGIN
    -- Backup otomatis bisa ditambahkan di sini
    SELECT 'Backup procedure ready' as status;
END$$

DELIMITER ;

-- --------------------------------------------------------
-- Event untuk pembersihan data log
-- --------------------------------------------------------

DELIMITER $$

CREATE EVENT IF NOT EXISTS `cleanup_old_logs`
ON SCHEDULE EVERY 1 MONTH
STARTS CURRENT_TIMESTAMP + INTERVAL 1 DAY
DO
BEGIN
    -- Hapus log aktivitas yang lebih dari 6 bulan
    DELETE FROM aktivitas_admin 
    WHERE created_at < DATE_SUB(NOW(), INTERVAL 6 MONTH);
    
    -- Hapus pesan kontak yang sudah selesai lebih dari 1 tahun
    DELETE FROM pesan_kontak 
    WHERE status_pesan = 'selesai' 
    AND created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);
    
    -- Archive artikel yang tidak aktif lebih dari 2 tahun
    UPDATE artikel 
    SET status_artikel = 'arsip' 
    WHERE status_artikel = 'draft' 
    AND updated_at < DATE_SUB(NOW(), INTERVAL 2 YEAR);
END$$

DELIMITER ;

-- --------------------------------------------------------
-- AKHIR DARI FILE SQL
-- --------------------------------------------------------