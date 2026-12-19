-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: dwp_is_kemenkeu_test
-- ------------------------------------------------------
-- Server version	8.0.30

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `dwp_is_kemenkeu_test`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `dwp_is_kemenkeu_test` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `dwp_is_kemenkeu_test`;

--
-- Table structure for table `anggota`
--

DROP TABLE IF EXISTS `anggota`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `anggota` (
  `id_anggota` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_pengguna` bigint unsigned DEFAULT NULL,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_panggilan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_telepon` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tempat_lahir` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat_lengkap` text COLLATE utf8mb4_unicode_ci,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_suami` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_unit_kerja` bigint unsigned DEFAULT NULL,
  `tingkat_pendidikan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bidang_pendidikan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keahlian` text COLLATE utf8mb4_unicode_ci,
  `instansi_kerja` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bidang_usaha` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bekerja` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_bidang` bigint unsigned DEFAULT NULL,
  `jabatan_bidang` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `posisi_kepengurusan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `dihapus_pada` timestamp NULL DEFAULT NULL,
  `dibuat_oleh` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_anggota`),
  UNIQUE KEY `anggota_id_pengguna_unique` (`id_pengguna`),
  KEY `anggota_id_unit_kerja_foreign` (`id_unit_kerja`),
  KEY `anggota_id_bidang_foreign` (`id_bidang`),
  KEY `anggota_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `anggota_dihapus_pada_index` (`dihapus_pada`),
  KEY `anggota_status_index` (`status`),
  CONSTRAINT `anggota_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `anggota_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id_bidang`),
  CONSTRAINT `anggota_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `anggota_id_unit_kerja_foreign` FOREIGN KEY (`id_unit_kerja`) REFERENCES `unit_kerja` (`id_unit_kerja`)
) ENGINE=InnoDB AUTO_INCREMENT=309 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `anggota`
--

LOCK TABLES `anggota` WRITE;
/*!40000 ALTER TABLE `anggota` DISABLE KEYS */;
/*!40000 ALTER TABLE `anggota` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bidang`
--

DROP TABLE IF EXISTS `bidang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bidang` (
  `id_bidang` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_bidang` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_penanggung_jawab_sistem` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_bidang`),
  UNIQUE KEY `bidang_nama_bidang_unique` (`nama_bidang`),
  KEY `bidang_id_penanggung_jawab_sistem_foreign` (`id_penanggung_jawab_sistem`),
  CONSTRAINT `bidang_id_penanggung_jawab_sistem_foreign` FOREIGN KEY (`id_penanggung_jawab_sistem`) REFERENCES `anggota` (`id_anggota`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=1741 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bidang`
--

LOCK TABLES `bidang` WRITE;
/*!40000 ALTER TABLE `bidang` DISABLE KEYS */;
/*!40000 ALTER TABLE `bidang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `catatan_laporan`
--

DROP TABLE IF EXISTS `catatan_laporan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `catatan_laporan` (
  `id_catatan_laporan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_laporan_kegiatan` bigint unsigned NOT NULL,
  `isi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_oleh` bigint unsigned DEFAULT NULL,
  `dibaca_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_catatan_laporan`),
  KEY `catatan_laporan_id_laporan_kegiatan_foreign` (`id_laporan_kegiatan`),
  KEY `catatan_laporan_dibuat_oleh_foreign` (`dibuat_oleh`),
  CONSTRAINT `catatan_laporan_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  CONSTRAINT `catatan_laporan_id_laporan_kegiatan_foreign` FOREIGN KEY (`id_laporan_kegiatan`) REFERENCES `laporan_kegiatan` (`id_laporan_kegiatan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `catatan_laporan`
--

LOCK TABLES `catatan_laporan` WRITE;
/*!40000 ALTER TABLE `catatan_laporan` DISABLE KEYS */;
/*!40000 ALTER TABLE `catatan_laporan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dokumentasi_laporan`
--

DROP TABLE IF EXISTS `dokumentasi_laporan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dokumentasi_laporan` (
  `id_dokumentasi_laporan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_laporan_kegiatan` bigint unsigned NOT NULL,
  `nama_file_asli` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `path_file` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ukuran_file` bigint NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diunggah_oleh` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_dokumentasi_laporan`),
  KEY `dokumentasi_laporan_id_laporan_kegiatan_foreign` (`id_laporan_kegiatan`),
  KEY `dokumentasi_laporan_diunggah_oleh_foreign` (`diunggah_oleh`),
  CONSTRAINT `dokumentasi_laporan_diunggah_oleh_foreign` FOREIGN KEY (`diunggah_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  CONSTRAINT `dokumentasi_laporan_id_laporan_kegiatan_foreign` FOREIGN KEY (`id_laporan_kegiatan`) REFERENCES `laporan_kegiatan` (`id_laporan_kegiatan`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dokumentasi_laporan`
--

LOCK TABLES `dokumentasi_laporan` WRITE;
/*!40000 ALTER TABLE `dokumentasi_laporan` DISABLE KEYS */;
/*!40000 ALTER TABLE `dokumentasi_laporan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jabatan_dwp`
--

DROP TABLE IF EXISTS `jabatan_dwp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jabatan_dwp` (
  `id_jabatan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_jabatan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('ketua','wakil_ketua') COLLATE utf8mb4_unicode_ci NOT NULL,
  `urutan` smallint unsigned NOT NULL DEFAULT '0',
  `id_anggota` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_jabatan`),
  UNIQUE KEY `jabatan_dwp_nama_jabatan_unique` (`nama_jabatan`),
  UNIQUE KEY `jabatan_dwp_id_anggota_unique` (`id_anggota`),
  KEY `jabatan_dwp_jenis_urutan_index` (`jenis`,`urutan`),
  CONSTRAINT `jabatan_dwp_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jabatan_dwp`
--

LOCK TABLES `jabatan_dwp` WRITE;
/*!40000 ALTER TABLE `jabatan_dwp` DISABLE KEYS */;
/*!40000 ALTER TABLE `jabatan_dwp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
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
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategori_keuangan`
--

DROP TABLE IF EXISTS `kategori_keuangan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kategori_keuangan` (
  `id_kategori_keuangan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('masuk','keluar','keduanya') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'keduanya',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_kategori_keuangan`),
  UNIQUE KEY `kategori_keuangan_nama_kategori_unique` (`nama_kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=309 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori_keuangan`
--

LOCK TABLES `kategori_keuangan` WRITE;
/*!40000 ALTER TABLE `kategori_keuangan` DISABLE KEYS */;
/*!40000 ALTER TABLE `kategori_keuangan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kegiatan`
--

DROP TABLE IF EXISTS `kegiatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kegiatan` (
  `id_kegiatan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_program_kerja` bigint unsigned NOT NULL,
  `nama_kegiatan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_oleh` bigint unsigned NOT NULL,
  `dihapus_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_kegiatan`),
  KEY `kegiatan_dihapus_pada_index` (`dihapus_pada`),
  KEY `kegiatan_id_program_kerja_foreign` (`id_program_kerja`),
  KEY `kegiatan_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `kegiatan_tanggal_mulai_index` (`tanggal_mulai`),
  CONSTRAINT `kegiatan_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `kegiatan_id_program_kerja_foreign` FOREIGN KEY (`id_program_kerja`) REFERENCES `program_kerja` (`id_program_kerja`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=495 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kegiatan`
--

LOCK TABLES `kegiatan` WRITE;
/*!40000 ALTER TABLE `kegiatan` DISABLE KEYS */;
/*!40000 ALTER TABLE `kegiatan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `laporan_kegiatan`
--

DROP TABLE IF EXISTS `laporan_kegiatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `laporan_kegiatan` (
  `id_laporan_kegiatan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_kegiatan` bigint unsigned NOT NULL,
  `id_bidang` bigint unsigned NOT NULL,
  `judul_kegiatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_kegiatan` date DEFAULT NULL,
  `penjelasan_singkat` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draf',
  `dibuat_oleh` bigint unsigned DEFAULT NULL,
  `dikirim_pada` timestamp NULL DEFAULT NULL,
  `dikirim_oleh` bigint unsigned DEFAULT NULL,
  `diperiksa_pada` timestamp NULL DEFAULT NULL,
  `diperiksa_oleh` bigint unsigned DEFAULT NULL,
  `dikembalikan_pada` timestamp NULL DEFAULT NULL,
  `dikembalikan_oleh` bigint unsigned DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_laporan_kegiatan`),
  KEY `laporan_kegiatan_id_kegiatan_foreign` (`id_kegiatan`),
  KEY `laporan_kegiatan_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `laporan_kegiatan_id_bidang_status_index` (`id_bidang`,`status`),
  KEY `laporan_kegiatan_dikirim_oleh_foreign` (`dikirim_oleh`),
  KEY `laporan_kegiatan_diperiksa_oleh_foreign` (`diperiksa_oleh`),
  KEY `laporan_kegiatan_dikembalikan_oleh_foreign` (`dikembalikan_oleh`),
  CONSTRAINT `laporan_kegiatan_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  CONSTRAINT `laporan_kegiatan_dikembalikan_oleh_foreign` FOREIGN KEY (`dikembalikan_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  CONSTRAINT `laporan_kegiatan_dikirim_oleh_foreign` FOREIGN KEY (`dikirim_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  CONSTRAINT `laporan_kegiatan_diperiksa_oleh_foreign` FOREIGN KEY (`diperiksa_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  CONSTRAINT `laporan_kegiatan_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id_bidang`),
  CONSTRAINT `laporan_kegiatan_id_kegiatan_foreign` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`)
) ENGINE=InnoDB AUTO_INCREMENT=153 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `laporan_kegiatan`
--

LOCK TABLES `laporan_kegiatan` WRITE;
/*!40000 ALTER TABLE `laporan_kegiatan` DISABLE KEYS */;
/*!40000 ALTER TABLE `laporan_kegiatan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_login`
--

DROP TABLE IF EXISTS `log_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_login` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pengguna_id` bigint unsigned DEFAULT NULL,
  `nama_pengguna` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `berhasil` tinyint(1) NOT NULL,
  `alasan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dicatat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `log_login_nama_pengguna_index` (`nama_pengguna`),
  KEY `log_login_dicatat_pada_index` (`dicatat_pada`)
) ENGINE=InnoDB AUTO_INCREMENT=72 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_login`
--

LOCK TABLES `log_login` WRITE;
/*!40000 ALTER TABLE `log_login` DISABLE KEYS */;
/*!40000 ALTER TABLE `log_login` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_10_28_041607_create_peran_table',1),(5,'2026_10_28_041638_create_bidang_table',1),(6,'2026_10_28_041656_create_pengguna_table',1),(7,'2026_10_29_123911_create_log_login_table',1),(8,'2026_11_03_135022_tambah_penanda_hapus_pada_pengguna',1),(9,'2026_11_09_155941_pengguna_id_bidang_nullable',1),(10,'2026_11_11_073127_create_unit_kerja_table',1),(11,'2026_11_11_073144_create_anggota_table',1),(12,'2026_11_11_142913_create_pengguna_bidang_table',1),(13,'2026_11_14_013702_create_program_kerja_table',1),(14,'2026_11_15_100000_tambah_jabatan_bidang_pada_anggota',1),(15,'2026_11_15_141804_tambah_bekerja_pada_anggota',1),(16,'2026_11_16_100000_create_surat_masuk_table',1),(17,'2026_11_16_100100_create_surat_keluar_table',1),(18,'2026_11_16_100200_create_surat_keputusan_table',1),(19,'2026_11_18_223453_create_kegiatan_table',1),(20,'2026_11_24_000000_tambah_kolom_persetujuan_pada_program_kerja',1),(21,'2026_11_24_000100_tambah_penanggung_jawab_sistem_pada_bidang',1),(22,'2026_11_25_000001_create_jabatan_dwp_table',1),(23,'2026_11_25_015934_create_template_laporan_table',1),(24,'2026_11_25_022132_create_laporan_kegiatan_table',1),(25,'2026_11_25_030900_tambah_program_kerja_pada_surat_masuk',1),(26,'2026_11_29_013850_add_berkas_metadata_to_surat_masuk_and_surat_keluar_tables',1),(27,'2026_12_01_100000_create_rekening_table',1),(28,'2026_12_01_100100_create_kategori_keuangan_table',1),(29,'2026_12_01_100200_create_transaksi_keuangan_table',1),(30,'2026_12_01_110000_tambah_penanda_hapus_pada_program_kerja',1),(31,'2026_12_02_012936_create_riwayat_perpindahan_bidang_table',1),(32,'2026_12_03_033201_sesuaikan_kolom_anggota_untuk_impor',1),(33,'2026_12_08_112815_add_status_pembayaran_to_transaksi_keuangan_table',1),(34,'2026_12_08_114025_add_pengiriman_laporan_dan_catatan_laporan',1),(35,'2026_12_08_132505_create_permintaan_dana_table',1),(36,'2026_12_08_134424_tambah_kolom_pemosting_pada_transaksi_keuangan',1),(37,'2026_12_09_031919_tambah_kolom_pengembalian_pada_permintaan_dana',1),(38,'2026_12_09_072358_make_laporan_kegiatan_fields_nullable',1),(39,'2026_12_13_150813_add_dibaca_pada_to_catatan_laporan_table',1),(40,'2026_12_14_035418_create_dokumentasi_laporan_table',1),(41,'2026_12_15_065347_create_riwayat_status_permintaan_dana_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengguna`
--

DROP TABLE IF EXISTS `pengguna`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengguna` (
  `id_pengguna` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_pengguna` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kata_sandi_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `perlu_ganti_kata_sandi` tinyint(1) NOT NULL DEFAULT '0',
  `dihapus_pada` timestamp NULL DEFAULT NULL,
  `id_peran` bigint unsigned NOT NULL,
  `id_bidang` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `dihapus_oleh` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `pengguna_nama_pengguna_unique` (`nama_pengguna`),
  KEY `pengguna_id_peran_foreign` (`id_peran`),
  KEY `pengguna_id_bidang_foreign` (`id_bidang`),
  KEY `pengguna_dihapus_oleh_foreign` (`dihapus_oleh`),
  KEY `pengguna_dihapus_pada_index` (`dihapus_pada`),
  CONSTRAINT `pengguna_dihapus_oleh_foreign` FOREIGN KEY (`dihapus_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `pengguna_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id_bidang`),
  CONSTRAINT `pengguna_id_peran_foreign` FOREIGN KEY (`id_peran`) REFERENCES `peran` (`id_peran`)
) ENGINE=InnoDB AUTO_INCREMENT=2144 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengguna`
--

LOCK TABLES `pengguna` WRITE;
/*!40000 ALTER TABLE `pengguna` DISABLE KEYS */;
/*!40000 ALTER TABLE `pengguna` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengguna_bidang`
--

DROP TABLE IF EXISTS `pengguna_bidang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pengguna_bidang` (
  `id_pengguna` bigint unsigned NOT NULL,
  `id_bidang` bigint unsigned NOT NULL,
  PRIMARY KEY (`id_pengguna`,`id_bidang`),
  KEY `pengguna_bidang_id_bidang_foreign` (`id_bidang`),
  CONSTRAINT `pengguna_bidang_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id_bidang`) ON DELETE CASCADE,
  CONSTRAINT `pengguna_bidang_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengguna_bidang`
--

LOCK TABLES `pengguna_bidang` WRITE;
/*!40000 ALTER TABLE `pengguna_bidang` DISABLE KEYS */;
/*!40000 ALTER TABLE `pengguna_bidang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `peran`
--

DROP TABLE IF EXISTS `peran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `peran` (
  `id_peran` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_peran` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_peran`),
  UNIQUE KEY `peran_nama_peran_unique` (`nama_peran`)
) ENGINE=InnoDB AUTO_INCREMENT=2054 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `peran`
--

LOCK TABLES `peran` WRITE;
/*!40000 ALTER TABLE `peran` DISABLE KEYS */;
/*!40000 ALTER TABLE `peran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permintaan_dana`
--

DROP TABLE IF EXISTS `permintaan_dana`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permintaan_dana` (
  `id_permintaan_dana` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_bidang` bigint unsigned NOT NULL,
  `id_kegiatan` bigint unsigned NOT NULL,
  `diajukan_oleh` bigint unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `nomor_nota` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal` decimal(15,2) NOT NULL,
  `peruntukan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kategori_keuangan` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'diajukan',
  `diverifikasi_oleh` bigint unsigned DEFAULT NULL,
  `diverifikasi_pada` timestamp NULL DEFAULT NULL,
  `ditolak_oleh` bigint unsigned DEFAULT NULL,
  `ditolak_pada` timestamp NULL DEFAULT NULL,
  `alasan_penolakan` text COLLATE utf8mb4_unicode_ci,
  `catatan_pengembalian` text COLLATE utf8mb4_unicode_ci,
  `dikembalikan_oleh` bigint unsigned DEFAULT NULL,
  `dikembalikan_pada` timestamp NULL DEFAULT NULL,
  `id_rekening_asal` bigint unsigned DEFAULT NULL,
  `jumlah_dicairkan` decimal(15,2) DEFAULT NULL,
  `tanggal_pencairan` date DEFAULT NULL,
  `dicairkan_oleh` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_permintaan_dana`),
  UNIQUE KEY `permintaan_dana_nomor_nota_unique` (`nomor_nota`),
  KEY `permintaan_dana_id_kegiatan_foreign` (`id_kegiatan`),
  KEY `permintaan_dana_diajukan_oleh_foreign` (`diajukan_oleh`),
  KEY `permintaan_dana_id_kategori_keuangan_foreign` (`id_kategori_keuangan`),
  KEY `permintaan_dana_diverifikasi_oleh_foreign` (`diverifikasi_oleh`),
  KEY `permintaan_dana_ditolak_oleh_foreign` (`ditolak_oleh`),
  KEY `permintaan_dana_id_rekening_asal_foreign` (`id_rekening_asal`),
  KEY `permintaan_dana_dicairkan_oleh_foreign` (`dicairkan_oleh`),
  KEY `permintaan_dana_id_bidang_status_index` (`id_bidang`,`status`),
  KEY `permintaan_dana_dikembalikan_oleh_foreign` (`dikembalikan_oleh`),
  CONSTRAINT `permintaan_dana_diajukan_oleh_foreign` FOREIGN KEY (`diajukan_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `permintaan_dana_dicairkan_oleh_foreign` FOREIGN KEY (`dicairkan_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `permintaan_dana_dikembalikan_oleh_foreign` FOREIGN KEY (`dikembalikan_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `permintaan_dana_ditolak_oleh_foreign` FOREIGN KEY (`ditolak_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `permintaan_dana_diverifikasi_oleh_foreign` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `permintaan_dana_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id_bidang`),
  CONSTRAINT `permintaan_dana_id_kategori_keuangan_foreign` FOREIGN KEY (`id_kategori_keuangan`) REFERENCES `kategori_keuangan` (`id_kategori_keuangan`),
  CONSTRAINT `permintaan_dana_id_kegiatan_foreign` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`),
  CONSTRAINT `permintaan_dana_id_rekening_asal_foreign` FOREIGN KEY (`id_rekening_asal`) REFERENCES `rekening` (`id_rekening`)
) ENGINE=InnoDB AUTO_INCREMENT=254 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permintaan_dana`
--

LOCK TABLES `permintaan_dana` WRITE;
/*!40000 ALTER TABLE `permintaan_dana` DISABLE KEYS */;
/*!40000 ALTER TABLE `permintaan_dana` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_kerja`
--

DROP TABLE IF EXISTS `program_kerja`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `program_kerja` (
  `id_program_kerja` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_bidang` bigint unsigned NOT NULL,
  `nama_program` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tujuan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `sasaran_peserta` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `metode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `tempat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `anggaran` decimal(15,2) NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Diajukan',
  `tanggal_persetujuan` datetime DEFAULT NULL,
  `disetujui_oleh` bigint unsigned DEFAULT NULL,
  `catatan_revisi` text COLLATE utf8mb4_unicode_ci,
  `dihapus_pada` timestamp NULL DEFAULT NULL,
  `dibuat_oleh` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_program_kerja`),
  KEY `program_kerja_id_bidang_foreign` (`id_bidang`),
  KEY `program_kerja_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `program_kerja_tanggal_mulai_index` (`tanggal_mulai`),
  KEY `program_kerja_disetujui_oleh_foreign` (`disetujui_oleh`),
  KEY `program_kerja_status_index` (`status`),
  KEY `program_kerja_dihapus_pada_index` (`dihapus_pada`),
  CONSTRAINT `program_kerja_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `program_kerja_disetujui_oleh_foreign` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `program_kerja_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id_bidang`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=743 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_kerja`
--

LOCK TABLES `program_kerja` WRITE;
/*!40000 ALTER TABLE `program_kerja` DISABLE KEYS */;
/*!40000 ALTER TABLE `program_kerja` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rekening`
--

DROP TABLE IF EXISTS `rekening`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `rekening` (
  `id_rekening` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_rekening` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` enum('bank','kas') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bank',
  `aktif` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_rekening`),
  UNIQUE KEY `rekening_nama_rekening_unique` (`nama_rekening`)
) ENGINE=InnoDB AUTO_INCREMENT=177 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rekening`
--

LOCK TABLES `rekening` WRITE;
/*!40000 ALTER TABLE `rekening` DISABLE KEYS */;
/*!40000 ALTER TABLE `rekening` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `riwayat_perpindahan_bidang`
--

DROP TABLE IF EXISTS `riwayat_perpindahan_bidang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `riwayat_perpindahan_bidang` (
  `id_riwayat_perpindahan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_anggota` bigint unsigned NOT NULL,
  `id_bidang_lama` bigint unsigned NOT NULL,
  `id_bidang_baru` bigint unsigned NOT NULL,
  `tanggal_pindah` timestamp NOT NULL,
  `dilakukan_oleh` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_riwayat_perpindahan`),
  KEY `riwayat_perpindahan_bidang_id_bidang_lama_foreign` (`id_bidang_lama`),
  KEY `riwayat_perpindahan_bidang_id_bidang_baru_foreign` (`id_bidang_baru`),
  KEY `riwayat_perpindahan_bidang_dilakukan_oleh_foreign` (`dilakukan_oleh`),
  KEY `riwayat_perpindahan_bidang_id_anggota_tanggal_pindah_index` (`id_anggota`,`tanggal_pindah`),
  CONSTRAINT `riwayat_perpindahan_bidang_dilakukan_oleh_foreign` FOREIGN KEY (`dilakukan_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT,
  CONSTRAINT `riwayat_perpindahan_bidang_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON DELETE RESTRICT,
  CONSTRAINT `riwayat_perpindahan_bidang_id_bidang_baru_foreign` FOREIGN KEY (`id_bidang_baru`) REFERENCES `bidang` (`id_bidang`) ON DELETE RESTRICT,
  CONSTRAINT `riwayat_perpindahan_bidang_id_bidang_lama_foreign` FOREIGN KEY (`id_bidang_lama`) REFERENCES `bidang` (`id_bidang`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `riwayat_perpindahan_bidang`
--

LOCK TABLES `riwayat_perpindahan_bidang` WRITE;
/*!40000 ALTER TABLE `riwayat_perpindahan_bidang` DISABLE KEYS */;
/*!40000 ALTER TABLE `riwayat_perpindahan_bidang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `riwayat_status_permintaan_dana`
--

DROP TABLE IF EXISTS `riwayat_status_permintaan_dana`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `riwayat_status_permintaan_dana` (
  `id_riwayat_status_permintaan_dana` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_permintaan_dana` bigint unsigned NOT NULL,
  `status_sebelumnya` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_baru` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `diubah_oleh` bigint unsigned DEFAULT NULL,
  `waktu_perubahan` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_riwayat_status_permintaan_dana`),
  KEY `riwayat_status_permintaan_dana_diubah_oleh_foreign` (`diubah_oleh`),
  KEY `riwayat_status_permintaan_waktu_idx` (`id_permintaan_dana`,`waktu_perubahan`),
  CONSTRAINT `riwayat_status_permintaan_dana_diubah_oleh_foreign` FOREIGN KEY (`diubah_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  CONSTRAINT `riwayat_status_permintaan_dana_id_permintaan_dana_foreign` FOREIGN KEY (`id_permintaan_dana`) REFERENCES `permintaan_dana` (`id_permintaan_dana`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `riwayat_status_permintaan_dana`
--

LOCK TABLES `riwayat_status_permintaan_dana` WRITE;
/*!40000 ALTER TABLE `riwayat_status_permintaan_dana` DISABLE KEYS */;
/*!40000 ALTER TABLE `riwayat_status_permintaan_dana` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `surat_keluar`
--

DROP TABLE IF EXISTS `surat_keluar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surat_keluar` (
  `id_surat_keluar` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nomor_surat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_bidang_terkait` bigint unsigned DEFAULT NULL,
  `tanggal` date NOT NULL,
  `tujuan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `perihal` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_terkirim` enum('sudah','belum','batal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `dibuat_oleh` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `berkas_nama_asli` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `berkas_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `berkas_ukuran` bigint DEFAULT NULL,
  `berkas_mime` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `berkas_diunggah_oleh` bigint unsigned DEFAULT NULL,
  `berkas_diunggah_pada` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_surat_keluar`),
  UNIQUE KEY `surat_keluar_nomor_surat_unique` (`nomor_surat`),
  KEY `surat_keluar_id_bidang_terkait_foreign` (`id_bidang_terkait`),
  KEY `surat_keluar_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `surat_keluar_tanggal_index` (`tanggal`),
  KEY `surat_keluar_berkas_diunggah_oleh_foreign` (`berkas_diunggah_oleh`),
  CONSTRAINT `surat_keluar_berkas_diunggah_oleh_foreign` FOREIGN KEY (`berkas_diunggah_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `surat_keluar_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `surat_keluar_id_bidang_terkait_foreign` FOREIGN KEY (`id_bidang_terkait`) REFERENCES `bidang` (`id_bidang`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surat_keluar`
--

LOCK TABLES `surat_keluar` WRITE;
/*!40000 ALTER TABLE `surat_keluar` DISABLE KEYS */;
/*!40000 ALTER TABLE `surat_keluar` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `surat_keputusan`
--

DROP TABLE IF EXISTS `surat_keputusan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surat_keputusan` (
  `id_surat_keputusan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nomor_sk` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal` date NOT NULL,
  `perihal` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_penetapan` enum('sudah','belum','batal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum',
  `dibuat_oleh` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_surat_keputusan`),
  UNIQUE KEY `surat_keputusan_nomor_sk_unique` (`nomor_sk`),
  KEY `surat_keputusan_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `surat_keputusan_tanggal_index` (`tanggal`),
  CONSTRAINT `surat_keputusan_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surat_keputusan`
--

LOCK TABLES `surat_keputusan` WRITE;
/*!40000 ALTER TABLE `surat_keputusan` DISABLE KEYS */;
/*!40000 ALTER TABLE `surat_keputusan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `surat_masuk`
--

DROP TABLE IF EXISTS `surat_masuk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surat_masuk` (
  `id_surat_masuk` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nomor_agenda` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_surat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `asal_surat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_surat` date NOT NULL,
  `tanggal_diterima` date NOT NULL,
  `lampiran` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `perihal` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `disposisi` text COLLATE utf8mb4_unicode_ci,
  `tanggal_disposisi` date DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `id_program_kerja` bigint unsigned DEFAULT NULL,
  `dibuat_oleh` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `berkas_nama_asli` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `berkas_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `berkas_ukuran` bigint DEFAULT NULL,
  `berkas_mime` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `berkas_diunggah_oleh` bigint unsigned DEFAULT NULL,
  `berkas_diunggah_pada` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_surat_masuk`),
  UNIQUE KEY `surat_masuk_nomor_agenda_unique` (`nomor_agenda`),
  UNIQUE KEY `surat_masuk_nomor_surat_unique` (`nomor_surat`),
  KEY `surat_masuk_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `surat_masuk_tanggal_surat_index` (`tanggal_surat`),
  KEY `surat_masuk_tanggal_diterima_index` (`tanggal_diterima`),
  KEY `surat_masuk_id_program_kerja_foreign` (`id_program_kerja`),
  KEY `surat_masuk_berkas_diunggah_oleh_foreign` (`berkas_diunggah_oleh`),
  CONSTRAINT `surat_masuk_berkas_diunggah_oleh_foreign` FOREIGN KEY (`berkas_diunggah_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `surat_masuk_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `surat_masuk_id_program_kerja_foreign` FOREIGN KEY (`id_program_kerja`) REFERENCES `program_kerja` (`id_program_kerja`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=93 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `surat_masuk`
--

LOCK TABLES `surat_masuk` WRITE;
/*!40000 ALTER TABLE `surat_masuk` DISABLE KEYS */;
/*!40000 ALTER TABLE `surat_masuk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `template_laporan`
--

DROP TABLE IF EXISTS `template_laporan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `template_laporan` (
  `id_template_laporan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `label_judul_kegiatan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label_tanggal_kegiatan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label_penjelasan_singkat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label_dokumentasi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diubah_oleh` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_template_laporan`),
  KEY `template_laporan_diubah_oleh_foreign` (`diubah_oleh`),
  CONSTRAINT `template_laporan_diubah_oleh_foreign` FOREIGN KEY (`diubah_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `template_laporan`
--

LOCK TABLES `template_laporan` WRITE;
/*!40000 ALTER TABLE `template_laporan` DISABLE KEYS */;
/*!40000 ALTER TABLE `template_laporan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transaksi_keuangan`
--

DROP TABLE IF EXISTS `transaksi_keuangan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transaksi_keuangan` (
  `id_transaksi_keuangan` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `id_rekening` bigint unsigned NOT NULL,
  `jenis` enum('masuk','keluar') COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nominal` decimal(18,2) NOT NULL,
  `status_pembayaran` enum('lunas','belum_lunas') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_bidang` bigint unsigned DEFAULT NULL,
  `id_kategori_keuangan` bigint unsigned DEFAULT NULL,
  `nomor_nota` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_posting` enum('belum_diposting','diposting','batal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'belum_diposting',
  `diposting_oleh` bigint unsigned DEFAULT NULL,
  `diposting_pada` timestamp NULL DEFAULT NULL,
  `dicatat_oleh` bigint unsigned NOT NULL,
  `dihapus_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_transaksi_keuangan`),
  KEY `transaksi_keuangan_id_rekening_foreign` (`id_rekening`),
  KEY `transaksi_keuangan_id_bidang_foreign` (`id_bidang`),
  KEY `transaksi_keuangan_id_kategori_keuangan_foreign` (`id_kategori_keuangan`),
  KEY `transaksi_keuangan_dicatat_oleh_foreign` (`dicatat_oleh`),
  KEY `transaksi_keuangan_tanggal_index` (`tanggal`),
  KEY `transaksi_keuangan_jenis_index` (`jenis`),
  KEY `transaksi_keuangan_status_posting_index` (`status_posting`),
  KEY `transaksi_keuangan_dihapus_pada_index` (`dihapus_pada`),
  KEY `transaksi_keuangan_diposting_oleh_foreign` (`diposting_oleh`),
  CONSTRAINT `transaksi_keuangan_dicatat_oleh_foreign` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `transaksi_keuangan_diposting_oleh_foreign` FOREIGN KEY (`diposting_oleh`) REFERENCES `pengguna` (`id_pengguna`),
  CONSTRAINT `transaksi_keuangan_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id_bidang`),
  CONSTRAINT `transaksi_keuangan_id_kategori_keuangan_foreign` FOREIGN KEY (`id_kategori_keuangan`) REFERENCES `kategori_keuangan` (`id_kategori_keuangan`),
  CONSTRAINT `transaksi_keuangan_id_rekening_foreign` FOREIGN KEY (`id_rekening`) REFERENCES `rekening` (`id_rekening`)
) ENGINE=InnoDB AUTO_INCREMENT=68 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaksi_keuangan`
--

LOCK TABLES `transaksi_keuangan` WRITE;
/*!40000 ALTER TABLE `transaksi_keuangan` DISABLE KEYS */;
/*!40000 ALTER TABLE `transaksi_keuangan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `unit_kerja`
--

DROP TABLE IF EXISTS `unit_kerja`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `unit_kerja` (
  `id_unit_kerja` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_unit_kerja` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_unit_kerja`),
  UNIQUE KEY `unit_kerja_nama_unit_kerja_unique` (`nama_unit_kerja`)
) ENGINE=InnoDB AUTO_INCREMENT=111 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `unit_kerja`
--

LOCK TABLES `unit_kerja` WRITE;
/*!40000 ALTER TABLE `unit_kerja` DISABLE KEYS */;
/*!40000 ALTER TABLE `unit_kerja` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'dwp_is_kemenkeu_test'
--

--
-- Dumping routines for database 'dwp_is_kemenkeu_test'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-19 20:49:53
