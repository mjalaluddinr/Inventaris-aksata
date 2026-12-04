-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 04, 2026 at 08:04 AM
-- Server version: 8.0.30
-- PHP Version: 8.4.24

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `inventaris`
--

-- --------------------------------------------------------

--
-- Table structure for table `akun`
--

CREATE TABLE `akun` (
  `akun_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','laboran','peminjam') COLLATE utf8mb4_unicode_ci NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `akun`
--

INSERT INTO `akun` (`akun_id`, `username`, `first_name`, `last_name`, `password_hash`, `role`, `must_change_password`, `is_active`, `last_login_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
('01a23a7e-0332-7242-ab45-e75146c1a279', 'admin', 'Admin', 'User', '$2y$12$2VmjB76DKXOfkh5PdaLT..X2CIs15NVuEPplkmcXvywag2JUdiFZ2', 'admin', 0, 1, '2026-12-04 07:09:12', '2026-12-03 13:01:06', '2026-12-04 07:09:12', NULL),
('01a23af4-9062-70cf-893d-d5cb3b0e67a1', 'peminjam', 'peminjam', 'udin', '$2y$12$W8RilWLldDTsDclLFET9xeRpgsxvTRibOou4RXn5kyEQGaQD1FG9u', 'peminjam', 0, 1, '2026-12-04 03:26:49', '2026-12-03 15:10:36', '2026-12-04 03:26:49', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `barang_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_barang` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_barang` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unit',
  `stok_total` int NOT NULL DEFAULT '0',
  `stok_tersedia` int NOT NULL DEFAULT '0',
  `kondisi` enum('baru','lama') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'baru',
  `kelayakan` enum('layak','tidak_layak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'layak',
  `spesifikasi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `kategori_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `barang_dipakai`
--

CREATE TABLE `barang_dipakai` (
  `barang_dipakai_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aktif','ditarik') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `tanggal_pasang` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_tarik` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `barang_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruangan_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `akun_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `detail_peminjaman`
--

CREATE TABLE `detail_peminjaman` (
  `detail_peminjaman_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_pinjam` int NOT NULL,
  `jumlah_kembali` int NOT NULL DEFAULT '0',
  `status` enum('pending','dipinjam','dikembalikan','ditolak','dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `tanggal_kembali` timestamp NULL DEFAULT NULL,
  `kondisi_kembali` enum('baik','rusak_ringan','rusak_berat','hilang') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan_kembali` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `peminjaman_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `barang_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `kategori_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_kategori` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_kategori` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`kategori_id`, `kode_kategori`, `nama_kategori`, `keterangan`, `created_at`, `updated_at`, `deleted_at`) VALUES
('01a23af0-57e9-73a9-a84b-f4af7c0544e3', 'KAT-001', 'terserahku', NULL, '2026-12-03 08:05:59', '2026-12-03 08:05:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lemari`
--

CREATE TABLE `lemari` (
  `lemari_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_lemari` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lemari` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `ruangan_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_input`
--

CREATE TABLE `log_input` (
  `log_input_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_input` enum('akun','barang') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_baris` int NOT NULL,
  `baris_berhasil` int NOT NULL,
  `baris_gagal` int NOT NULL,
  `status` enum('proses','selesai','sebagian','gagal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `detail_error` json DEFAULT NULL,
  `mulai_at` datetime NOT NULL DEFAULT '2026-12-03 13:00:43',
  `selesai_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `log_mutasi_barang`
--

CREATE TABLE `log_mutasi_barang` (
  `log_mutasi_barang_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` enum('masuk','dipinjam','dikembalikan','dipakai','ditarik','dipindahkan','penyesuaian') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah` int NOT NULL,
  `stok_sebelum` int NOT NULL,
  `stok_sesudah` int NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `barang_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruangan_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lemari_asal_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lemari_tujuan_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `akun_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `oleh_akun_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detail_peminjaman_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `barang_dipakai_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `log_input_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lokasi_barang`
--

CREATE TABLE `lokasi_barang` (
  `lokasi_barang_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stok_total` int NOT NULL DEFAULT '0',
  `stok_tersedia` int NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `barang_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ruangan_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lemari_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `toolbox_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000001_create_cache_table', 1),
(2, '0001_01_01_000002_create_jobs_table', 1),
(3, '2026_10_10_121342_akun', 1),
(4, '2026_10_10_122534_create_sessions_table', 1),
(5, '2026_10_10_123017_log_input', 1),
(6, '2026_10_10_125949_privilege', 1),
(7, '2026_10_11_123945_ruangan', 1),
(8, '2026_10_14_075531_kategori', 1),
(9, '2026_10_14_075641_lemari', 1),
(10, '2026_10_14_081318_barang', 1),
(11, '2026_10_14_233748_toolbox_table', 1),
(12, '2026_10_14_233749_lokasi_barang', 1),
(13, '2026_10_14_233909_peminjaman', 1),
(14, '2026_10_14_234017_detail_peminjaman', 1),
(15, '2026_10_14_234214_barang_dipakai', 1),
(16, '2026_10_14_234352_log_mutasi', 1);

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `peminjaman_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_peminjaman` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_peminjaman` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keperluan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_pengajuan` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_pinjam` timestamp NULL DEFAULT NULL,
  `tanggal_rencana_kembali` date DEFAULT NULL,
  `catatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `akun_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diproses_akun_id` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `privilege`
--

CREATE TABLE `privilege` (
  `privilege_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `akun_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hak_akses` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ruangan`
--

CREATE TABLE `ruangan` (
  `ruangan_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_ruangan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_ruangan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `toolbox`
--

CREATE TABLE `toolbox` (
  `toolbox_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_toolbox` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_toolbox` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `akun`
--
ALTER TABLE `akun`
  ADD PRIMARY KEY (`akun_id`);

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`barang_id`),
  ADD UNIQUE KEY `uq_barang_kode` (`kode_barang`),
  ADD KEY `barang_kategori_id_foreign` (`kategori_id`);

--
-- Indexes for table `barang_dipakai`
--
ALTER TABLE `barang_dipakai`
  ADD PRIMARY KEY (`barang_dipakai_id`),
  ADD KEY `barang_dipakai_barang_id_foreign` (`barang_id`),
  ADD KEY `barang_dipakai_ruangan_id_foreign` (`ruangan_id`),
  ADD KEY `barang_dipakai_akun_id_foreign` (`akun_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD PRIMARY KEY (`detail_peminjaman_id`),
  ADD UNIQUE KEY `uq_detail_peminjaman_barang` (`peminjaman_id`,`barang_id`),
  ADD KEY `detail_peminjaman_barang_id_foreign` (`barang_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`kategori_id`),
  ADD UNIQUE KEY `uq_kategori_kode` (`kode_kategori`),
  ADD UNIQUE KEY `uq_kategori_nama` (`nama_kategori`);

--
-- Indexes for table `lemari`
--
ALTER TABLE `lemari`
  ADD PRIMARY KEY (`lemari_id`),
  ADD UNIQUE KEY `uq_lemari_ruangan_kode` (`ruangan_id`,`kode_lemari`);

--
-- Indexes for table `log_input`
--
ALTER TABLE `log_input`
  ADD PRIMARY KEY (`log_input_id`);

--
-- Indexes for table `log_mutasi_barang`
--
ALTER TABLE `log_mutasi_barang`
  ADD PRIMARY KEY (`log_mutasi_barang_id`),
  ADD KEY `log_mutasi_barang_barang_id_foreign` (`barang_id`),
  ADD KEY `log_mutasi_barang_ruangan_id_foreign` (`ruangan_id`),
  ADD KEY `log_mutasi_barang_lemari_asal_id_foreign` (`lemari_asal_id`),
  ADD KEY `log_mutasi_barang_lemari_tujuan_id_foreign` (`lemari_tujuan_id`),
  ADD KEY `log_mutasi_barang_akun_id_foreign` (`akun_id`),
  ADD KEY `log_mutasi_barang_oleh_akun_id_foreign` (`oleh_akun_id`),
  ADD KEY `log_mutasi_barang_detail_peminjaman_id_foreign` (`detail_peminjaman_id`),
  ADD KEY `log_mutasi_barang_barang_dipakai_id_foreign` (`barang_dipakai_id`),
  ADD KEY `log_mutasi_barang_log_input_id_foreign` (`log_input_id`);

--
-- Indexes for table `lokasi_barang`
--
ALTER TABLE `lokasi_barang`
  ADD PRIMARY KEY (`lokasi_barang_id`),
  ADD KEY `lokasi_barang_barang_id_foreign` (`barang_id`),
  ADD KEY `lokasi_barang_ruangan_id_foreign` (`ruangan_id`),
  ADD KEY `lokasi_barang_lemari_id_foreign` (`lemari_id`),
  ADD KEY `lokasi_barang_toolbox_id_foreign` (`toolbox_id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`peminjaman_id`),
  ADD UNIQUE KEY `uq_peminjaman_kode` (`kode_peminjaman`),
  ADD KEY `peminjaman_akun_id_foreign` (`akun_id`),
  ADD KEY `peminjaman_diproses_akun_id_foreign` (`diproses_akun_id`);

--
-- Indexes for table `privilege`
--
ALTER TABLE `privilege`
  ADD PRIMARY KEY (`privilege_id`),
  ADD KEY `privilege_akun_id_foreign` (`akun_id`);

--
-- Indexes for table `ruangan`
--
ALTER TABLE `ruangan`
  ADD PRIMARY KEY (`ruangan_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `toolbox`
--
ALTER TABLE `toolbox`
  ADD PRIMARY KEY (`toolbox_id`),
  ADD UNIQUE KEY `uq_toolbox_kode` (`kode_toolbox`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `barang_kategori_id_foreign` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`kategori_id`) ON DELETE RESTRICT;

--
-- Constraints for table `barang_dipakai`
--
ALTER TABLE `barang_dipakai`
  ADD CONSTRAINT `barang_dipakai_akun_id_foreign` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`akun_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `barang_dipakai_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `barang_dipakai_ruangan_id_foreign` FOREIGN KEY (`ruangan_id`) REFERENCES `ruangan` (`ruangan_id`) ON DELETE RESTRICT;

--
-- Constraints for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD CONSTRAINT `detail_peminjaman_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `detail_peminjaman_peminjaman_id_foreign` FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`peminjaman_id`) ON DELETE CASCADE;

--
-- Constraints for table `lemari`
--
ALTER TABLE `lemari`
  ADD CONSTRAINT `lemari_ruangan_id_foreign` FOREIGN KEY (`ruangan_id`) REFERENCES `ruangan` (`ruangan_id`) ON DELETE RESTRICT;

--
-- Constraints for table `log_mutasi_barang`
--
ALTER TABLE `log_mutasi_barang`
  ADD CONSTRAINT `log_mutasi_barang_akun_id_foreign` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`akun_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `log_mutasi_barang_barang_dipakai_id_foreign` FOREIGN KEY (`barang_dipakai_id`) REFERENCES `barang_dipakai` (`barang_dipakai_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `log_mutasi_barang_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `log_mutasi_barang_detail_peminjaman_id_foreign` FOREIGN KEY (`detail_peminjaman_id`) REFERENCES `detail_peminjaman` (`detail_peminjaman_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `log_mutasi_barang_lemari_asal_id_foreign` FOREIGN KEY (`lemari_asal_id`) REFERENCES `lemari` (`lemari_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `log_mutasi_barang_lemari_tujuan_id_foreign` FOREIGN KEY (`lemari_tujuan_id`) REFERENCES `lemari` (`lemari_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `log_mutasi_barang_log_input_id_foreign` FOREIGN KEY (`log_input_id`) REFERENCES `log_input` (`log_input_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `log_mutasi_barang_oleh_akun_id_foreign` FOREIGN KEY (`oleh_akun_id`) REFERENCES `akun` (`akun_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `log_mutasi_barang_ruangan_id_foreign` FOREIGN KEY (`ruangan_id`) REFERENCES `ruangan` (`ruangan_id`) ON DELETE SET NULL;

--
-- Constraints for table `lokasi_barang`
--
ALTER TABLE `lokasi_barang`
  ADD CONSTRAINT `lokasi_barang_barang_id_foreign` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`barang_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `lokasi_barang_lemari_id_foreign` FOREIGN KEY (`lemari_id`) REFERENCES `lemari` (`lemari_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `lokasi_barang_ruangan_id_foreign` FOREIGN KEY (`ruangan_id`) REFERENCES `ruangan` (`ruangan_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `lokasi_barang_toolbox_id_foreign` FOREIGN KEY (`toolbox_id`) REFERENCES `toolbox` (`toolbox_id`) ON DELETE RESTRICT;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_akun_id_foreign` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`akun_id`) ON DELETE RESTRICT,
  ADD CONSTRAINT `peminjaman_diproses_akun_id_foreign` FOREIGN KEY (`diproses_akun_id`) REFERENCES `akun` (`akun_id`) ON DELETE SET NULL;

--
-- Constraints for table `privilege`
--
ALTER TABLE `privilege`
  ADD CONSTRAINT `privilege_akun_id_foreign` FOREIGN KEY (`akun_id`) REFERENCES `akun` (`akun_id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
