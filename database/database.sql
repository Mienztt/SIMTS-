-- ============================================================================
-- DATABASE: db_simts_qurtuba
-- Aplikasi: SIMS (Sistem Informasi Manajemen Santri)
-- Lembaga : Rumah Qur'an Qurthuba (Berdiri Legal: 19 November 2021)
-- Sinkron 100% dengan Dokumen Laporan Revisi Terbaru
-- ============================================================================

SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS `db_simts_qurtuba` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_simts_qurtuba`;

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. TABEL LEMBAGA
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `lembaga`;
CREATE TABLE `lembaga` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_lembaga` VARCHAR(150) NOT NULL,
  `nsm_npsn` VARCHAR(50) DEFAULT NULL,
  `mudir_pimpinan` VARCHAR(120) NOT NULL,
  `alamat` TEXT NOT NULL,
  `kota` VARCHAR(80) DEFAULT 'Jakarta',
  `telepon` VARCHAR(60) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `website` VARCHAR(100) DEFAULT NULL,
  `tahun_ajaran_aktif` VARCHAR(20) DEFAULT '2025/2026',
  `semester_aktif` ENUM('Ganjil','Genap') DEFAULT 'Genap',
  `logo` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `lembaga` (`id`, `nama_lembaga`, `nsm_npsn`, `mudir_pimpinan`, `alamat`, `kota`, `telepon`, `email`, `website`, `tahun_ajaran_aktif`, `semester_aktif`, `logo`) VALUES
(1, 'Rumah Qur''an Qurthuba', '510032040092', 'Ustadz Ridwan Kamal', 'Perum. Griya Ranca Indah 1 Blok B1, No. 7 Kel. Jelegong, Kec. Rancaekek, Kab. Bandung', 'Kab. Bandung', '+62 896-3986-8831 (Ust. Dicky)', 'info@qurthuba.sch.id', 'https://qurthuba.sch.id', '2025/2026', 'Genap', 'assets/img/logo-qurthuba.png');

-- ----------------------------------------------------------------------------
-- 2. TABEL USERS (Admin, Pengajar, Orang Tua Santri)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_lengkap` VARCHAR(120) NOT NULL,
  `username` VARCHAR(60) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','pengajar','orang_tua') NOT NULL DEFAULT 'orang_tua',
  `jabatan_label` VARCHAR(80) DEFAULT 'Orang Tua Santri',
  `no_hp` VARCHAR(25) DEFAULT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `status_aktif` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password default:
-- admin -> admin123
-- pengajar 2 halaqah (dicky, fatah) -> 123456
-- seluruh orang tua (ortu_<panggilan>) -> 123456
INSERT INTO `users` (`id`, `nama_lengkap`, `username`, `password`, `role`, `jabatan_label`, `no_hp`, `status_aktif`) VALUES
-- 1. Admin / Pimpinan
(1, 'Ustadz Ridwan Kamal', 'admin', '$2y$10$1fg4PNpvhOlKq5hKNcV.DOVIJEAfnrxkFJFxdqWicNuzKXmpo.tim', 'admin', 'Pimpinan / Mudir & Admin', '081290000001', 'Aktif'),
-- 2. Guru / Musyrif 2 Halaqah Utama
(2, 'Ustadz Dicky Hantaturi', 'dicky', '123456', 'pengajar', 'Musyrif Halaqah Tahsin Dasar (Iqra)', '089639868831', 'Aktif'),
(3, 'Ustadz Abdul Fatah', 'fatah', '123456', 'pengajar', 'Musyrif Halaqah Talaqqi Al-Qur''an (Setoran)', '081290000003', 'Aktif'),
-- 3. Orang Tua Santri Aktif (27 Akun — 1 Akun = 1 Santri Aktif)
(4,  'Orang Tua Arif', 'ortu_arif', '123456', 'orang_tua', 'Orang Tua: Arif', '081283000011', 'Aktif'),
(5,  'Orang Tua Alif Nur Fajar S', 'ortu_alif', '123456', 'orang_tua', 'Orang Tua: Alif Nur Fajar S', '081283000012', 'Aktif'),
(6,  'Orang Tua Muhammad Abdul Rizal Ismail', 'ortu_rizal', '123456', 'orang_tua', 'Orang Tua: Muhammad Abdul Rizal Ismail', '081283000014', 'Aktif'),
(7,  'Orang Tua Rifqi Miftah Ramdani', 'ortu_rifqi', '123456', 'orang_tua', 'Orang Tua: Rifqi Miftah Ramdani', '081283000015', 'Aktif'),
(8,  'Orang Tua Muhammad Afnan F', 'ortu_afnan', '123456', 'orang_tua', 'Orang Tua: Muhammad Afnan F', '081283000016', 'Aktif'),
(9,  'Orang Tua Rafa Hanafi', 'ortu_rafa', '123456', 'orang_tua', 'Orang Tua: Rafa Hanafi', '081283000017', 'Aktif'),
(10, 'Orang Tua Giovani Apriliansyah Pama', 'ortu_gio', '123456', 'orang_tua', 'Orang Tua: Giovani Apriliansyah Pama', '081283000018', 'Aktif'),
(11, 'Orang Tua Taufiq', 'ortu_taufiq', '123456', 'orang_tua', 'Orang Tua: Taufiq', '081284000019', 'Aktif'),
(12, 'Orang Tua Yunda Yuda Anshori', 'ortu_yuda', '123456', 'orang_tua', 'Orang Tua: Yunda Yuda Anshori', '081284000021', 'Aktif'),
(13, 'Orang Tua Safdar Assiraj', 'ortu_siraj', '123456', 'orang_tua', 'Orang Tua: Safdar Assiraj', '081284000022', 'Aktif'),
(14, 'Orang Tua Rafka Ramdani', 'ortu_rafka', '123456', 'orang_tua', 'Orang Tua: Rafka Ramdani', '081284000023', 'Aktif'),
(15, 'Orang Tua Hilmi Amaludin Hamasura', 'ortu_hilmi', '123456', 'orang_tua', 'Orang Tua: Hilmi Amaludin Hamasura', '081284000024', 'Aktif'),
(16, 'Orang Tua El Fatih Yushra', 'ortu_fatih', '123456', 'orang_tua', 'Orang Tua: El Fatih Yushra', '081284000025', 'Aktif'),
(17, 'Orang Tua Ramdan Nurul Sahidin', 'ortu_adam', '123456', 'orang_tua', 'Orang Tua: Ramdan Nurul Sahidin', '081284000026', 'Aktif'),
(18, 'Orang Tua Dian Ramdani', 'ortu_dian', '123456', 'orang_tua', 'Orang Tua: Dian Ramdani', '081284000027', 'Aktif'),
(19, 'Orang Tua Dzikri', 'ortu_zikri', '123456', 'orang_tua', 'Orang Tua: Dzikri', '081284000028', 'Aktif'),
(20, 'Orang Tua Saprijal', 'ortu_saprijal', '123456', 'orang_tua', 'Orang Tua: Saprijal', '081284000029', 'Aktif'),
(21, 'Orang Tua Akmal Mursidin', 'ortu_akmal', '123456', 'orang_tua', 'Orang Tua: Akmal Mursidin', '081285000030', 'Aktif'),
(22, 'Orang Tua Deden Febrian', 'ortu_deden', '123456', 'orang_tua', 'Orang Tua: Deden Febrian', '081285000031', 'Aktif'),
(23, 'Orang Tua Fadhl Abdillah', 'ortu_fadhl', '123456', 'orang_tua', 'Orang Tua: Fadhl Abdillah', '081285000032', 'Aktif'),
(24, 'Orang Tua Ibnu Hafidz', 'ortu_ibnu', '123456', 'orang_tua', 'Orang Tua: Ibnu Hafidz', '081285000033', 'Aktif'),
(25, 'Orang Tua Iqbal', 'ortu_iqbal', '123456', 'orang_tua', 'Orang Tua: Iqbal', '081285000034', 'Aktif'),
(26, 'Orang Tua Marcelo', 'ortu_marcelo', '123456', 'orang_tua', 'Orang Tua: Marcelo', '081285000035', 'Aktif'),
(27, 'Orang Tua Nazi Ahmad', 'ortu_naji', '123456', 'orang_tua', 'Orang Tua: Nazi Ahmad', '081285000036', 'Aktif'),
(28, 'Orang Tua Muhammad Rizal Santana Bahari', 'ortu_rizalsb', '123456', 'orang_tua', 'Orang Tua: Muhammad Rizal Santana Bahari', '081285000037', 'Aktif'),
(29, 'Orang Tua Umar Abdul Aziz', 'ortu_umar', '123456', 'orang_tua', 'Orang Tua: Umar Abdul Aziz', '081285000038', 'Aktif'),
(30, 'Orang Tua Zahran Sabir', 'ortu_zahran', '123456', 'orang_tua', 'Orang Tua: Zahran Sabir', '081285000039', 'Aktif');

-- ----------------------------------------------------------------------------
-- 3. TABEL PENGAJAR / MUSYRIF (15 Data Aktif)
-- Spesialisasi tugas:
--   - Musyrif Halaqah Tahsin (Dasar)
--   - Musyrif Halaqah Tahfidz (Lanjutan)
--   - Musyrif Pendamping Asrama
--   - Pimpinan Pesantren / Mudir & Petugas Rekapitulasi Internal
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `pengajar`;
CREATE TABLE `pengajar` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `santri_id` INT DEFAULT NULL,
  `nip` VARCHAR(30) NOT NULL UNIQUE,
  `nama_pengajar` VARCHAR(120) NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `nik` VARCHAR(30) DEFAULT NULL,
  `jenis_kelamin` ENUM('L','P') NOT NULL DEFAULT 'L',
  `tempat_lahir` VARCHAR(60) DEFAULT NULL,
  `tanggal_lahir` DATE DEFAULT NULL,
  `pendidikan_terakhir` VARCHAR(80) DEFAULT 'S1 Syariah / LIPIA',
  `jumlah_hafalan_juz` INT DEFAULT 30,
  `spesialisasi` VARCHAR(80) DEFAULT 'Musyrif Halaqah Tahfidz (Lanjutan)',
  `no_hp` VARCHAR(25) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `kota_alamat` VARCHAR(80) DEFAULT 'Kab. Bandung',
  `tanggal_bergabung` DATE DEFAULT '2021-11-19',
  `status` VARCHAR(30) NOT NULL DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pengajar_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pengajar` (`id`, `user_id`, `santri_id`, `nip`, `nama_pengajar`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `pendidikan_terakhir`, `jumlah_hafalan_juz`, `spesialisasi`, `no_hp`, `alamat`, `tanggal_bergabung`, `status`) VALUES
(1, 1, NULL, '1', 'Ustadz Ridwan Kamal', 'L', 'Bandung', '1988-05-14', 'Pimpinan / Mudir Pesantren', 30, 'Pimpinan / Mudir (Halaqah Subuh Fleksibel)', '081290000001', 'Rumah Qur''an Qurthuba, Rancaekek', '2021-11-19', 'Aktif'),
(2, 2, NULL, '2', 'Ustadz Dicky Hantaturi', 'L', 'Bandung', '1991-04-12', 'Pengajar Tahsin & Iqra', 15, 'Musyrif Halaqah Tahsin Dasar (Iqra & Pelancaran)', '089639868831', 'Rumah Qur''an Qurthuba, Rancaekek', '2021-11-19', 'Aktif'),
(3, 3, NULL, '3', 'Ustadz Abdul Fatah', 'L', 'Bandung', '1992-08-17', 'Musyrif Al-Qur''an', 30, 'Musyrif Halaqah Talaqqi Al-Qur''an (Setoran)', '081290000003', 'Rumah Qur''an Qurthuba, Rancaekek', '2022-01-10', 'Aktif'),
(4, NULL, NULL, '4', 'Desi Wulandari', 'P', 'Bandung', '1990-06-21', 'Pengajar Bahasa Arab', 10, 'Pengajar Bahasa Arab & Halaqah Fleksibel', '081290000004', 'Rumah Qur''an Qurthuba, Rancaekek', '2021-11-19', 'Aktif'),
(5, NULL, NULL, '5', 'Teh Gea', 'P', 'Bandung', '1996-03-15', 'Pengajar Akademik', 5, 'Pengajar Akademik (Matematika, dll)', '081290000005', 'Kab. Bandung', '2023-07-01', 'Aktif'),
(6, NULL, 3, '6', 'Muhammad Ridwan', 'L', 'Kab. Bandung', '2004-05-10', 'Alumni Santri Angkatan 1 / Musyrif', 10, 'Musyrif Talaqqi Al-Qur''an & Halaqah Siang/Sore (B. Jepang, B. Inggris)', '081290000006', 'Rumah Qur''an Qurthuba, Rancaekek', '2021-11-19', 'Aktif'),
(7, NULL, 1, '7', 'Raihan Muhammad Hikam', 'L', 'Kab. Bandung', '2004-09-12', 'Alumni Santri Angkatan 1 / Musyrif', 20, 'Musyrif Halaqah Siang/Sore (Hadis, Khat, dll)', '081290000007', 'Rumah Qur''an Qurthuba, Rancaekek', '2021-11-19', 'Aktif'),
(8, NULL, 2, '8', 'Riski Ramadani', 'L', 'Kab. Bandung', '2004-11-20', 'Alumni Santri Angkatan 1 / Musyrif', 10, 'Musyrif Halaqah Siang/Sore (Doa-doa, Hadis, dll)', '081290000008', 'Rumah Qur''an Qurthuba, Rancaekek', '2021-11-19', 'Aktif'),
(9, NULL, 6, '9', 'Sayid Abdul Aziz', 'L', 'Kab. Bandung', '2005-04-09', 'Alumni Santri Angkatan 2 / Tim Multimedia', 8, 'Staf Multimedia & Pembina Santri', '081290000009', 'Rumah Qur''an Qurthuba, Rancaekek', '2022-07-15', 'Aktif');

-- ----------------------------------------------------------------------------
-- 4. TABEL HALAQAH (Kelompok Bimbingan Musyrif)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `halaqah`;
CREATE TABLE `halaqah` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_halaqah` VARCHAR(20) NOT NULL UNIQUE,
  `nama_halaqah` VARCHAR(100) NOT NULL,
  `pengajar_id` INT NOT NULL,
  `ruangan` VARCHAR(60) DEFAULT 'Ruang Utama Masjid',
  `target_program` VARCHAR(80) DEFAULT 'Tahfidz Lanjutan',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_halaqah_pengajar` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `halaqah` (`id`, `kode_halaqah`, `nama_halaqah`, `pengajar_id`, `ruangan`, `target_program`) VALUES
(1, 'HLQ-01', 'Tahsin Dasar (Iqra)', 2, 'Ruang Belajar Tahsin Dasar', 'Tahsin Dasar'),
(2, 'HLQ-02', 'Talaqqi Al-Qur''an (Setoran)', 3, 'Masjid Qurthuba Utama', 'Talaqqi Al-Qur''an');

-- ----------------------------------------------------------------------------
-- 5. TABEL SANTRI (tb_santri - 58 Data Lintas Angkatan 2021-2026)
--   - 31 Santri Aktif : 8 (2023/2024), 12 (2024/2025), 11 (2025/2026)
--   -  6 Santri Alumni: 4 (2021/2022),  2 (2022/2023)
--   - 21 Santri Keluar: 6 (2021/2022),  6 (2022/2023), 4 (2023/2024), 3 (2024/2025), 2 (2025/2026)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `santri`;
CREATE TABLE `santri` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_santri` INT GENERATED ALWAYS AS (`id`) VIRTUAL,
  `nis` VARCHAR(30) NOT NULL UNIQUE,
  `nisn` VARCHAR(30) DEFAULT NULL,
  `nama_santri` VARCHAR(120) NOT NULL,
  `foto` VARCHAR(255) DEFAULT NULL,
  `nama_panggilan` VARCHAR(60) DEFAULT NULL,
  `nik` VARCHAR(30) DEFAULT NULL,
  `jenis_kelamin` ENUM('L','P') NOT NULL DEFAULT 'L',
  `tempat_lahir` VARCHAR(60) DEFAULT 'Kab. Bandung',
  `tanggal_lahir` DATE DEFAULT '2012-01-01',
  `usia` INT NOT NULL DEFAULT 14,
  `anak_ke` INT DEFAULT 1,
  `jml_saudara` INT DEFAULT 2,
  `status_anak` VARCHAR(20) DEFAULT 'KANDUNG',
  `jenjang` ENUM('SMP','SMA') NOT NULL DEFAULT 'SMP',
  `asal_sekolah` VARCHAR(100) DEFAULT 'SMP / MTs Sederajat',
  `alamat_sekolah` VARCHAR(150) DEFAULT NULL,
  `tahun_angkatan` VARCHAR(20) NOT NULL DEFAULT '2025/2026',
  `kategori_halaqah` ENUM('Tahsin Dasar','Tahfidz Lanjutan') NOT NULL DEFAULT 'Tahsin Dasar',
  `kelompok_musyrif` VARCHAR(100) NOT NULL DEFAULT 'Tahsin Dasar (Iqra)',
  `kelas_program` VARCHAR(50) DEFAULT 'Tahun ke-1 (Tingkat Dasar)',
  `jilid_tahsin` VARCHAR(40) DEFAULT 'Tahsin Dasar (Iqra)',
  `target_juz` INT NOT NULL DEFAULT 5,
  `total_hafalan_juz` DECIMAL(4,1) DEFAULT 1.0,
  `hafalan_lancar` DECIMAL(4,1) DEFAULT 0.0,
  `halaqah_id` INT DEFAULT 1,
  `pengajar_id` INT DEFAULT 1,
  `id_user_orang_tua` INT DEFAULT 3,
  `nama_orang_tua` VARCHAR(120) DEFAULT NULL,
  `no_hp_orang_tua` VARCHAR(25) DEFAULT NULL,
  `data_ortu_json` TEXT DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `kota_alamat` VARCHAR(80) DEFAULT 'Kab. Bandung',
  `kecamatan` VARCHAR(80) DEFAULT 'Rancaekek',
  `kelurahan` VARCHAR(80) DEFAULT 'Jelegong',
  `status_berkas` VARCHAR(60) DEFAULT 'Lengkap (7 Berkas)',
  `jalur_pendaftaran` VARCHAR(50) DEFAULT 'Reguler',
  `tanggal_masuk` DATE DEFAULT '2025-07-15',
  `status_santri` VARCHAR(30) NOT NULL DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_santri_halaqah` FOREIGN KEY (`halaqah_id`) REFERENCES `halaqah`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_santri_pengajar` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_santri_ortu` FOREIGN KEY (`id_user_orang_tua`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `santri` (`id`, `nis`, `nisn`, `nama_santri`, `nama_panggilan`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `usia`, `jenjang`, `tahun_angkatan`, `kategori_halaqah`, `kelompok_musyrif`, `kelas_program`, `jilid_tahsin`, `target_juz`, `total_hafalan_juz`, `halaqah_id`, `pengajar_id`, `id_user_orang_tua`, `nama_orang_tua`, `no_hp_orang_tua`, `alamat`, `tanggal_masuk`, `status_santri`) VALUES
-- Angkatan 1 / 2021-2022 (4 Santri Lulus / Alumni — 2 santri bernama Muhammad Ridwan dibedakan via NIS & nama_panggilan)
(1, '1', '0041001001', 'Raihan Muhammad Hikam', 'Raihan', 'L', 'Kab. Bandung', '2004-09-12', 22, 'SMA', '2021/2022', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 1 (Lulus / Alumni)', 'Talaqqi Al-Qur''an', 20, 20.0, 2, 3, NULL, 'Orang Tua Raihan Muhammad Hikam', '081281000001', 'Rancaekek, Kab. Bandung', '2021-11-19', 'Lulus'),
(2, '2', '0041001002', 'Riski Ramadani', 'Riski', 'L', 'Kab. Bandung', '2004-11-20', 22, 'SMA', '2021/2022', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 1 (Lulus / Alumni)', 'Talaqqi Al-Qur''an', 10, 10.0, 2, 3, NULL, 'Orang Tua Riski Ramadani', '081281000002', 'Rancaekek, Kab. Bandung', '2021-11-19', 'Lulus'),
(3, '3', '0041001003', 'Muhammad Ridwan', 'Ridwan 1', 'L', 'Kab. Bandung', '2004-05-10', 22, 'SMA', '2021/2022', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 1 (Lulus / Alumni)', 'Talaqqi Al-Qur''an', 10, 10.0, 2, 3, NULL, 'Orang Tua Muhammad Ridwan (1)', '081281000003', 'Rancaekek, Kab. Bandung', '2021-11-19', 'Lulus'),
(4, '4', '0041001004', 'Muhammad Ridwan', 'Ridwan 2', 'L', 'Kab. Bandung', '2004-07-18', 22, 'SMA', '2021/2022', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 1 (Lulus / Alumni)', 'Talaqqi Al-Qur''an', 10, 10.0, 2, 3, NULL, 'Orang Tua Muhammad Ridwan (2)', '081281000004', 'Rancaekek, Kab. Bandung', '2021-11-19', 'Lulus'),

-- Angkatan 2 / 2022-2023 (6 Santri: 2 Lulus / Alumni, 4 Keluar)
(5, '5', '0052001005', 'Rival Saefullah', 'Rival', 'L', 'Kab. Bandung', '2005-03-14', 21, 'SMA', '2022/2023', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 2 (Lulus / Alumni)', 'Talaqqi Al-Qur''an', 5, 4.0, 2, 3, NULL, 'Orang Tua Rival Saefullah', '081282000005', 'Rancaekek, Kab. Bandung', '2022-07-15', 'Lulus'),
(6, '6', '0052001006', 'Sayid Abdul Aziz', 'Aziz', 'L', 'Kab. Bandung', '2005-04-09', 21, 'SMA', '2022/2023', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 2 (Lulus / Alumni)', 'Talaqqi Al-Qur''an', 10, 8.0, 2, 3, NULL, 'Orang Tua Sayid Abdul Aziz', '081282000006', 'Rancaekek, Kab. Bandung', '2022-07-15', 'Lulus'),
(7, '7', '0062001007', 'Hafiz Muhammad Aldi', 'Hafiz Aldi', 'L', 'Kab. Bandung', '2006-01-12', 20, 'SMA', '2022/2023', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 2', 'Tahsin Dasar (Iqra)', 10, 2.0, 1, 2, NULL, 'Orang Tua Hafiz Muhammad Aldi', '081282000007', 'Kab. Bandung', '2022-07-15', 'Keluar'),
(8, '8', '0062001008', 'Raihan Fauzan', 'Raihan', 'L', 'Kab. Bandung', '2006-06-18', 20, 'SMA', '2022/2023', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 2', 'Tahsin Dasar (Iqra)', 10, 2.0, 1, 2, NULL, 'Orang Tua Raihan Fauzan', '081282000008', 'Kab. Bandung', '2022-07-15', 'Keluar'),
(9, '9', '0062001009', 'Sajid Yaskur', 'Sajid', 'L', 'Kab. Bandung', '2006-08-22', 20, 'SMA', '2022/2023', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 2', 'Tahsin Dasar (Iqra)', 10, 1.5, 1, 2, NULL, 'Orang Tua Sajid Yaskur', '081282000009', 'Kab. Bandung', '2022-07-15', 'Keluar'),
(10, '10', '0062001010', 'Salman Al Farisi', 'Salman', 'L', 'Kab. Bandung', '2006-11-05', 20, 'SMA', '2022/2023', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 2', 'Tahsin Dasar (Iqra)', 10, 1.5, 1, 2, NULL, 'Orang Tua Salman Al Farisi', '081282000010', 'Kab. Bandung', '2022-07-15', 'Keluar'),

-- Angkatan 3 / 2023-2024 (8 Santri: 7 Aktif, 1 Keluar)
(11, '11', '0083001011', 'Arif', 'Arif', 'L', 'Kab. Bandung', '2008-03-11', 18, 'SMA', '2023/2024', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 3', 'Talaqqi Al-Qur''an', 30, 14.0, 2, 3, 4, 'Orang Tua Arif', '081283000011', 'Kab. Bandung', '2023-07-15', 'Aktif'),
(12, '12', '0083001012', 'Alif Nur Fajar S', 'Alif', 'L', 'Kab. Bandung', '2008-05-19', 18, 'SMA', '2023/2024', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 3', 'Talaqqi Al-Qur''an', 30, 15.0, 2, 3, 5, 'Orang Tua Alif Nur Fajar S', '081283000012', 'Kab. Bandung', '2023-07-15', 'Aktif'),
(13, '13', '0083001013', 'Muhammad Raudhan Rahmat', 'Raudhan', 'L', 'Kab. Bandung', '2008-07-04', 18, 'SMA', '2023/2024', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 3', 'Tahsin Dasar (Iqra)', 10, 2.0, 1, 2, NULL, 'Orang Tua Muhammad Raudhan Rahmat', '081283000013', 'Kab. Bandung', '2023-07-15', 'Keluar'),
(14, '14', '0083001014', 'Muhammad Abdul Rizal Ismail', 'Rizal', 'L', 'Kab. Bandung', '2008-09-14', 18, 'SMA', '2023/2024', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 3', 'Talaqqi Al-Qur''an', 30, 16.5, 2, 3, 6, 'Orang Tua Muhammad Abdul Rizal Ismail', '081283000014', 'Rancaekek, Kab. Bandung', '2023-07-15', 'Aktif'),
(15, '15', '0083001015', 'Rifqi Miftah Ramdani', 'Rifqi', 'L', 'Kab. Bandung', '2008-11-23', 18, 'SMA', '2023/2024', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 3', 'Talaqqi Al-Qur''an', 30, 14.5, 2, 6, 7, 'Orang Tua Rifqi Miftah Ramdani', '081283000015', 'Kab. Bandung', '2023-07-15', 'Aktif'),
(16, '16', '0093001016', 'Muhammad Afnan F', 'Afnan', 'L', 'Kab. Bandung', '2009-02-08', 17, 'SMA', '2023/2024', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 3', 'Talaqqi Al-Qur''an', 30, 13.0, 2, 6, 8, 'Orang Tua Muhammad Afnan F', '081283000016', 'Kab. Bandung', '2023-07-15', 'Aktif'),
(17, '17', '0093001017', 'Rafa Hanafi', 'Rafa', 'L', 'Kab. Bandung', '2009-04-17', 17, 'SMA', '2023/2024', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 3', 'Talaqqi Al-Qur''an', 30, 12.5, 2, 6, 9, 'Orang Tua Rafa Hanafi', '081283000017', 'Kab. Bandung', '2023-07-15', 'Aktif'),
(18, '18', '0093001018', 'Giovani Apriliansyah Pama', 'Gio', 'L', 'Kab. Bandung', '2009-04-29', 17, 'SMA', '2023/2024', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 3', 'Talaqqi Al-Qur''an', 30, 12.0, 2, 6, 10, 'Orang Tua Giovani Apriliansyah Pama', '081283000018', 'Kab. Bandung', '2023-07-15', 'Aktif'),

-- Angkatan 4 / 2024-2025 (11 Santri: 10 Aktif, 1 Keluar)
(19, '19', '0104001019', 'Taufiq', 'Taufiq', 'L', 'Kab. Bandung', '2010-01-15', 16, 'SMP', '2024/2025', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 4', 'Talaqqi Al-Qur''an', 15, 8.0, 2, 6, 11, 'Orang Tua Taufiq', '081284000019', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(20, '20', '0104001020', 'Muhammad Hafiz', 'Hafiz', 'L', 'Kab. Bandung', '2010-03-20', 16, 'SMP', '2024/2025', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 4', 'Tahsin Dasar (Iqra)', 10, 1.5, 1, 2, NULL, 'Orang Tua Muhammad Hafiz', '081284000020', 'Kab. Bandung', '2024-07-15', 'Keluar'),
(21, '21', '0104001021', 'Yunda Yuda Anshori', 'Yuda', 'L', 'Kab. Bandung', '2010-05-11', 16, 'SMP', '2024/2025', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 4', 'Talaqqi Al-Qur''an', 15, 7.5, 2, 6, 12, 'Orang Tua Yunda Yuda Anshori', '081284000021', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(22, '22', '0104001022', 'Safdar Assiraj', 'Siraj', 'L', 'Kab. Bandung', '2010-07-14', 16, 'SMP', '2024/2025', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 4', 'Talaqqi Al-Qur''an', 15, 8.5, 2, 3, 13, 'Orang Tua Safdar Assiraj', '081284000022', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(23, '23', '0104001023', 'Rafka Ramdani', 'Rafka', 'L', 'Kab. Bandung', '2010-09-25', 16, 'SMP', '2024/2025', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 4', 'Talaqqi Al-Qur''an', 15, 7.0, 2, 3, 14, 'Orang Tua Rafka Ramdani', '081284000023', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(24, '24', '0114001024', 'Hilmi Amaludin Hamasura', 'Hilmi', 'L', 'Kab. Bandung', '2011-01-19', 15, 'SMP', '2024/2025', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 4', 'Talaqqi Al-Qur''an', 15, 6.5, 2, 6, 15, 'Orang Tua Hilmi Amaludin Hamasura', '081284000024', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(25, '25', '0114001025', 'El Fatih Yushra', 'Fatih', 'L', 'Kab. Bandung', '2011-03-04', 15, 'SMP', '2024/2025', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 4', 'Talaqqi Al-Qur''an', 15, 7.0, 2, 6, 16, 'Orang Tua El Fatih Yushra', '081284000025', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(26, '26', '0114001026', 'Ramdan Nurul Sahidin', 'Adam', 'L', 'Kab. Bandung', '2011-06-12', 15, 'SMP', '2024/2025', 'Tahfidz Lanjutan', 'Talaqqi Al-Qur''an (Setoran)', 'Angkatan 4', 'Talaqqi Al-Qur''an', 15, 6.0, 2, 6, 17, 'Orang Tua Ramdan Nurul Sahidin', '081284000026', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(27, '27', '0114001027', 'Dian Ramdani', 'Dian', 'L', 'Kab. Bandung', '2011-08-18', 15, 'SMP', '2024/2025', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 4', 'Al-Qur''an / Tajwid', 10, 5.0, 1, 2, 18, 'Orang Tua Dian Ramdani', '081284000027', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(28, '28', '0114001028', 'Dzikri', 'Zikri', 'L', 'Kab. Bandung', '2011-10-09', 15, 'SMP', '2024/2025', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 4', 'Al-Qur''an / Tajwid', 10, 4.5, 1, 2, 19, 'Orang Tua Dzikri', '081284000028', 'Kab. Bandung', '2024-07-15', 'Aktif'),
(29, '29', '0114001029', 'Saprijal', 'Saprijal', 'L', 'Kab. Bandung', '2011-12-21', 15, 'SMP', '2024/2025', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 4', 'Al-Qur''an / Tajwid', 10, 4.0, 1, 2, 20, 'Orang Tua Saprijal', '081284000029', 'Kab. Bandung', '2024-07-15', 'Aktif'),

-- Angkatan 5 / 2025-2026 (10 Santri Aktif)
(30, '30', '0125001030', 'Akmal Mursidin', 'Akmal', 'L', 'Kab. Bandung', '2012-02-14', 14, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Iqra 2', 5, 1.5, 1, 2, 21, 'Orang Tua Akmal Mursidin', '081285000030', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(31, '31', '0125001031', 'Deden Febrian', 'Deden', 'L', 'Kab. Bandung', '2012-04-05', 14, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Iqra 3', 5, 1.5, 1, 2, 22, 'Orang Tua Deden Febrian', '081285000031', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(32, '32', '0125001032', 'Fadhl Abdillah', 'Fadhl', 'L', 'Kab. Bandung', '2012-06-19', 14, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Iqra 4', 5, 1.0, 1, 2, 23, 'Orang Tua Fadhl Abdillah', '081285000032', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(33, '33', '0125001033', 'Ibnu Hafidz', 'Ibnu', 'L', 'Kab. Bandung', '2012-08-11', 14, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Iqra 5', 5, 1.0, 1, 2, 24, 'Orang Tua Ibnu Hafidz', '081285000033', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(34, '34', '0125001034', 'Iqbal', 'Iqbal', 'L', 'Kab. Bandung', '2012-10-23', 14, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Iqra 5', 5, 1.0, 1, 2, 25, 'Orang Tua Iqbal', '081285000034', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(35, '35', '0125001035', 'Marcelo', 'Marcelo', 'L', 'Kab. Bandung', '2013-01-08', 13, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Iqra 6', 5, 1.0, 1, 2, 26, 'Orang Tua Marcelo', '081285000035', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(36, '36', '0125001036', 'Nazi Ahmad', 'Naji', 'L', 'Kab. Bandung', '2013-03-16', 13, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Pelancaran Baca Al-Qur''an', 5, 2.0, 1, 2, 27, 'Orang Tua Nazi Ahmad', '081285000036', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(37, '37', '0125001037', 'Muhammad Rizal Santana Bahari', 'Rizal SB', 'L', 'Kab. Bandung', '2013-05-28', 13, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Pelancaran Baca Al-Qur''an', 5, 2.0, 1, 2, 28, 'Orang Tua Muhammad Rizal Santana Bahari', '081285000037', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(38, '38', '0125001038', 'Umar Abdul Aziz', 'Umar', 'L', 'Kab. Bandung', '2013-07-19', 13, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Pelancaran Baca Al-Qur''an', 5, 2.0, 1, 2, 29, 'Orang Tua Umar Abdul Aziz', '081285000038', 'Kab. Bandung', '2025-07-15', 'Aktif'),
(39, '39', '0125001039', 'Zahran Sabir', 'Zahran', 'L', 'Kab. Bandung', '2013-09-30', 13, 'SMP', '2025/2026', 'Tahsin Dasar', 'Tahsin Dasar (Iqra)', 'Angkatan 5', 'Pelancaran Baca Al-Qur''an', 5, 2.0, 1, 2, 30, 'Orang Tua Zahran Sabir', '081285000039', 'Kab. Bandung', '2025-07-15', 'Aktif');

-- Pas foto santri yang sudah diunggah
UPDATE `santri` SET `foto` = 'santri_20261202030322_1533b3.jpg' WHERE `id` = 2;
UPDATE `santri` SET `foto` = 'santri_20261202030123_54eea2.jpg' WHERE `id` = 14;
UPDATE `santri` SET `foto` = 'santri_20261202031653_193b1d.jpg' WHERE `id` = 23;
UPDATE `santri` SET `foto` = 'santri_20261202032152_2dfdf0.png' WHERE `id` = 24;
UPDATE `santri` SET `foto` = 'santri_20261202031017_037505.jpg' WHERE `id` = 26;
UPDATE `santri` SET `foto` = 'santri_20261202030822_aa17e0.jpg' WHERE `id` = 27;
UPDATE `santri` SET `foto` = 'santri_20261202030508_3187fc.jpg' WHERE `id` = 30;
UPDATE `santri` SET `foto` = 'santri_20261202030750_4524ce.jpg' WHERE `id` = 36;

-- ----------------------------------------------------------------------------
-- 6. TABEL TARGET TAHFIDZ
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `target_tahfidz`;
CREATE TABLE `target_tahfidz` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Genap',
  `tahun_ajaran` VARCHAR(20) NOT NULL DEFAULT '2025/2026',
  `juz_target` VARCHAR(50) NOT NULL,
  `target_halaman` INT NOT NULL DEFAULT 20,
  `tercapai_halaman` INT NOT NULL DEFAULT 0,
  `persentase_capaian` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `batas_waktu` DATE DEFAULT NULL,
  `status_target` ENUM('Belum Tercapai','Proses','Tercapai') NOT NULL DEFAULT 'Proses',
  `keterangan` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_target_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `target_tahfidz` (`santri_id`, `semester`, `tahun_ajaran`, `juz_target`, `target_halaman`, `tercapai_halaman`, `persentase_capaian`, `batas_waktu`, `status_target`, `keterangan`) VALUES
(14, 'Genap', '2025/2026', 'Juz 17 & Juz 18', 40, 36, 90.00, '2026-12-20', 'Proses', 'Persiapan Ujian Tasmi bersama Ustadz Abdul Fatah'),
(12, 'Genap', '2025/2026', 'Juz 15 & Juz 16', 40, 40, 100.00, '2026-12-20', 'Tercapai', 'Alhamdulillah tuntas sebelum batas waktu'),
(22, 'Genap', '2025/2026', 'Juz 9', 20, 16, 80.00, '2026-12-20', 'Proses', 'Konsisten setoran ziyadah harian'),
(15, 'Genap', '2025/2026', 'Juz 15', 20, 12, 60.00, '2026-12-20', 'Proses', 'Lancar setoran bersama Muhammad Ridwan');

-- ----------------------------------------------------------------------------
-- 7. TABEL SETORAN (tb_setoran)
-- Kategori: Tahsin Dasar, Ziyadah, Murajaah, Hafalan Hadis & Kitab,
--           Evaluasi Tertutup 10 Halaman, Ujian Tasmi 5 Juz
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `setoran_tahfidz`;
CREATE TABLE `setoran_tahfidz` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `pengajar_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `jenis_setoran` ENUM('Tahsin Dasar','Ziyadah','Murajaah','Hafalan Hadis & Kitab','Evaluasi Tertutup 10 Halaman','Ujian Tasmi 5 Juz') NOT NULL DEFAULT 'Ziyadah',
  `juz` INT NOT NULL DEFAULT 30,
  `surah_awal` VARCHAR(60) NOT NULL,
  `ayat_awal` INT NOT NULL DEFAULT 1,
  `surah_akhir` VARCHAR(60) NOT NULL,
  `ayat_akhir` INT NOT NULL DEFAULT 10,
  `jumlah_halaman` DECIMAL(4,1) NOT NULL DEFAULT 1.0,
  `jumlah_baris` INT NOT NULL DEFAULT 15,
  `nilai_kelancaran` INT NOT NULL DEFAULT 90,
  `nilai_tajwid` INT NOT NULL DEFAULT 90,
  `nilai_makhraj` INT NOT NULL DEFAULT 90,
  `predikat` VARCHAR(30) NOT NULL DEFAULT 'Mumtaz',
  `catatan` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_setoran_tahfidz_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_setoran_tahfidz_pengajar` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `setoran_tahfidz` (`santri_id`, `pengajar_id`, `tanggal`, `jenis_setoran`, `juz`, `surah_awal`, `ayat_awal`, `surah_akhir`, `ayat_akhir`, `jumlah_halaman`, `jumlah_baris`, `nilai_kelancaran`, `nilai_tajwid`, `nilai_makhraj`, `predikat`, `catatan`) VALUES
(14, 3, CURDATE(), 'Ziyadah', 17, 'Al-Anbiya', 1, 'Al-Anbiya', 75, 10.0, 150, 95, 94, 95, 'Mumtaz', 'Mencapai akumulasi 10 halaman, lanjut Evaluasi Tertutup'),
(14, 3, CURDATE(), 'Murajaah', 16, 'Thaha', 1, 'Thaha', 90, 8.0, 120, 96, 95, 96, 'Mumtaz', 'Murajaah sesi Subuh lancar tanpa teguran'),
(14, 7, CURDATE(), 'Hafalan Hadis & Kitab', 1, 'Arbain Nawawi Hadis 1', 1, 'Arbain Nawawi Hadis 5', 5, 2.0, 30, 94, 92, 93, 'Mumtaz', 'Setoran hafalan hadis sesi sore bersama Raihan Muhammad Hikam'),
(14, 1, CURDATE(), 'Evaluasi Tertutup 10 Halaman', 17, 'Al-Anbiya', 1, 'Al-Anbiya', 75, 10.0, 150, 95, 95, 94, 'Mumtaz', 'Lulus Evaluasi Tertutup 10 Halaman bersama Musyrif'),
(12, 1, CURDATE(), 'Ujian Tasmi 5 Juz', 15, 'Juz 11', 1, 'Juz 15', 100, 100.0, 1500, 96, 96, 97, 'Mumtaz', 'Ujian Tasmi 5 Juz sekali duduk bersama Mudir Ustadz Ridwan Kamal'),
(22, 6, CURDATE(), 'Ziyadah', 9, 'Al-A''raf', 1, 'Al-A''raf', 40, 4.0, 60, 92, 91, 93, 'Mumtaz', 'Bacaan talaqqi tartil dan makhraj sangat baik'),
(15, 6, CURDATE(), 'Ziyadah', 15, 'Al-Isra', 1, 'Al-Isra', 30, 3.0, 45, 91, 90, 92, 'Mumtaz', 'Setoran ziyadah lancar dan makhraj terjaga');

-- ----------------------------------------------------------------------------
-- 8. TABEL EVALUASI TERTUTUP 10 HALAMAN & TASMI' 5 JUZ
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `ujian_tasmi`;
CREATE TABLE `ujian_tasmi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `penguji_id` INT NOT NULL,
  `tanggal_ujian` DATE NOT NULL,
  `jenis_ujian` VARCHAR(50) NOT NULL DEFAULT 'Evaluasi Tertutup 10 Halaman',
  `juz_diujikan` VARCHAR(50) NOT NULL,
  `halaman_awal` INT NOT NULL DEFAULT 582,
  `halaman_akhir` INT NOT NULL DEFAULT 591,
  `kesalahan_fathah_lupa` INT NOT NULL DEFAULT 0,
  `kesalahan_tajwid` INT NOT NULL DEFAULT 0,
  `nilai_akhir` DECIMAL(5,2) NOT NULL DEFAULT 95.00,
  `predikat` ENUM('Mumtaz','Jayyid Jiddan','Jayyid','Maqbul','Mengulang') NOT NULL DEFAULT 'Mumtaz',
  `status_lulus` ENUM('Lulus','Mengulang') NOT NULL DEFAULT 'Lulus',
  `catatan_penguji` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tasmi_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tasmi_penguji` FOREIGN KEY (`penguji_id`) REFERENCES `pengajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ujian_tasmi` (`santri_id`, `penguji_id`, `tanggal_ujian`, `jenis_ujian`, `juz_diujikan`, `halaman_awal`, `halaman_akhir`, `kesalahan_fathah_lupa`, `kesalahan_tajwid`, `nilai_akhir`, `predikat`, `status_lulus`, `catatan_penguji`) VALUES
(14, 1, CURDATE(), 'Evaluasi Tertutup 10 Halaman', 'Juz 17 (Hal 322-331)', 322, 331, 1, 1, 95.00, 'Mumtaz', 'Lulus', 'Lulus evaluasi tertutup 10 halaman, diizinkan lanjut halaman baru'),
(12, 1, CURDATE(), 'Ujian Tasmi 5 Juz', 'Juz 11 - Juz 15', 202, 301, 2, 1, 96.50, 'Mumtaz', 'Lulus', 'Ujian Tasmi 5 Juz bersama Mudir Ustadz Ridwan Kamal sangat mutqin');

-- ----------------------------------------------------------------------------
-- 9. TABEL SETORAN TAHSIN (Tingkat Dasar - Tahun ke-1)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `setoran_tahsin`;
CREATE TABLE `setoran_tahsin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `pengajar_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `metode_jilid` VARCHAR(60) NOT NULL DEFAULT 'Tahsin Dasar (Iqra)',
  `halaman` VARCHAR(20) NOT NULL,
  `baris` VARCHAR(20) DEFAULT '1-15',
  `nilai_makhraj` INT NOT NULL DEFAULT 85,
  `nilai_mad` INT NOT NULL DEFAULT 85,
  `nilai_ghunnah` INT NOT NULL DEFAULT 85,
  `predikat` ENUM('Lancar','Kurang Lancar','Mengulang') NOT NULL DEFAULT 'Lancar',
  `catatan` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_tahsin_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tahsin_pengajar` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `setoran_tahsin` (`santri_id`, `pengajar_id`, `tanggal`, `metode_jilid`, `halaman`, `baris`, `nilai_makhraj`, `nilai_mad`, `nilai_ghunnah`, `predikat`, `catatan`) VALUES
(36, 2, CURDATE(), 'Pelancaran Baca Al-Qur''an', '18', '1-15', 89, 90, 88, 'Lancar', 'Siap diajukan naik ke Talaqqi Al-Qur''an bersama Ustadz Dicky Hantaturi'),
(30, 2, CURDATE(), 'Iqra 2', '22', '1-12', 84, 83, 85, 'Lancar', 'Pengenalan huruf sambung dan harakat lancar');

-- ----------------------------------------------------------------------------
-- 10. TABEL UJIAN KENAIKAN JILID TAHSIN
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `ujian_tahsin`;
CREATE TABLE `ujian_tahsin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `penguji_id` INT NOT NULL,
  `tanggal_ujian` DATE NOT NULL,
  `jilid_asal` VARCHAR(50) NOT NULL,
  `jilid_tujuan` VARCHAR(50) NOT NULL,
  `nilai_makharijul_huruf` INT NOT NULL DEFAULT 85,
  `nilai_shifatul_huruf` INT NOT NULL DEFAULT 85,
  `nilai_ahkamul_huruf` INT NOT NULL DEFAULT 85,
  `nilai_mad_waqaf` INT NOT NULL DEFAULT 85,
  `nilai_rata_rata` DECIMAL(5,2) NOT NULL DEFAULT 85.00,
  `keputusan` ENUM('Naik Jilid','Belum Naik / Mengulang') NOT NULL DEFAULT 'Naik Jilid',
  `catatan` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ujian_tahsin_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ujian_tahsin_penguji` FOREIGN KEY (`penguji_id`) REFERENCES `pengajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `ujian_tahsin` (`santri_id`, `penguji_id`, `tanggal_ujian`, `jilid_asal`, `jilid_tujuan`, `nilai_makharijul_huruf`, `nilai_shifatul_huruf`, `nilai_ahkamul_huruf`, `nilai_mad_waqaf`, `nilai_rata_rata`, `keputusan`, `catatan`) VALUES
(36, 2, CURDATE(), 'Iqra 6', 'Pelancaran Baca Al-Qur''an', 90, 88, 89, 91, 89.50, 'Naik Jilid', 'Lulus Iqra 6 dengan baik, lanjut ke Pelancaran Baca Al-Qur''an');

-- ----------------------------------------------------------------------------
-- 11. TABEL MASTER MUTABAAH YAUMIYAH (21 Butir: Shalat 5 Waktu + Lembar Mutaba'ah Harian Qurthuba)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `master_mutabaah`;
CREATE TABLE `master_mutabaah` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_amalan` VARCHAR(20) NOT NULL UNIQUE,
  `nama_amalan` VARCHAR(120) NOT NULL,
  `kategori` ENUM('Ibadah Wajib','Ibadah Sunnah','Tilawah & Dzikir','Adab & Akhlak') NOT NULL DEFAULT 'Ibadah Sunnah',
  `target_harian` VARCHAR(60) DEFAULT 'Dilaksanakan setiap hari',
  `poin_amalan` INT NOT NULL DEFAULT 1,
  `status_aktif` ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `master_mutabaah` (`id`, `kode_amalan`, `nama_amalan`, `kategori`, `target_harian`, `poin_amalan`, `status_aktif`) VALUES
(1, 'MTB-01', 'Shalat Shubuh Berjamaah', 'Ibadah Wajib', 'Berjamaah di Masjid', 1, 'Aktif'),
(2, 'MTB-02', 'Shalat Dzuhur Berjamaah', 'Ibadah Wajib', 'Berjamaah di Masjid', 1, 'Aktif'),
(3, 'MTB-03', 'Shalat Ashar Berjamaah', 'Ibadah Wajib', 'Berjamaah di Masjid', 1, 'Aktif'),
(4, 'MTB-04', 'Shalat Maghrib Berjamaah', 'Ibadah Wajib', 'Berjamaah di Masjid', 1, 'Aktif'),
(5, 'MTB-05', 'Shalat Isya Berjamaah', 'Ibadah Wajib', 'Berjamaah di Masjid', 1, 'Aktif'),
(6, 'MTB-06', 'Tahajjud', 'Ibadah Sunnah', 'Qiyamul Lail / Tahajjud', 1, 'Aktif'),
(7, 'MTB-07', 'Sahur', 'Ibadah Sunnah', 'Sahur Puasa Sunnah', 1, 'Aktif'),
(8, 'MTB-08', 'Syuruq', 'Ibadah Sunnah', 'Shalat Syuruq / Isyraq', 1, 'Aktif'),
(9, 'MTB-09', 'Dhuha', 'Ibadah Sunnah', 'Shalat Sunnah Dhuha', 1, 'Aktif'),
(10, 'MTB-10', 'QS (Qobliyah Shubuh)', 'Ibadah Sunnah', 'Rawatib QS - 2 Rakaat', 1, 'Aktif'),
(11, 'MTB-11', 'QD (Qobliyah Dzuhur)', 'Ibadah Sunnah', 'Rawatib QD - 2/4 Rakaat', 1, 'Aktif'),
(12, 'MTB-12', 'BD (Ba''diyah Dzuhur)', 'Ibadah Sunnah', 'Rawatib BD - 2 Rakaat', 1, 'Aktif'),
(13, 'MTB-13', 'BM (Ba''diyah Maghrib)', 'Ibadah Sunnah', 'Rawatib BM - 2 Rakaat', 1, 'Aktif'),
(14, 'MTB-14', 'BI (Ba''diyah Isya)', 'Ibadah Sunnah', 'Rawatib BI - 2 Rakaat', 1, 'Aktif'),
(15, 'MTB-15', 'Shaum Sunnah', 'Ibadah Sunnah', 'Puasa Senin/Kamis / Sunnah', 1, 'Aktif'),
(16, 'MTB-16', 'Halaqoh Shubuh', 'Tilawah & Dzikir', 'Halaqah Shubuh', 1, 'Aktif'),
(17, 'MTB-17', 'Halaqoh Pagi', 'Tilawah & Dzikir', 'Halaqah Pagi / Tahsin', 1, 'Aktif'),
(18, 'MTB-18', 'Halaqoh Siang', 'Tilawah & Dzikir', 'Halaqah Siang', 1, 'Aktif'),
(19, 'MTB-19', 'Halaqoh Sore', 'Tilawah & Dzikir', 'Halaqah Sore (Hadis/Doa/Khat)', 1, 'Aktif'),
(20, 'MTB-20', 'Halaqoh Malam', 'Tilawah & Dzikir', 'Halaqah Malam / Evaluasi', 1, 'Aktif'),
(21, 'MTB-21', 'Piket', 'Adab & Akhlak', 'Piket Kebersihan Asrama & Masjid', 1, 'Aktif');

-- ----------------------------------------------------------------------------
-- 12. TABEL ISI MUTABAAH SANTRI
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `mutabaah_santri`;
CREATE TABLE `mutabaah_santri` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `master_mutabaah_id` INT NOT NULL,
  `status_pelaksanaan` ENUM('Ya','Tidak','Uzur') NOT NULL DEFAULT 'Ya',
  `jumlah_capaian` VARCHAR(60) DEFAULT 'Tuntas',
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `diinput_oleh` VARCHAR(60) DEFAULT 'Musyrif Halaqah',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_mutabaah_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_mutabaah_master` FOREIGN KEY (`master_mutabaah_id`) REFERENCES `master_mutabaah`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mutabaah_santri` (`santri_id`, `tanggal`, `master_mutabaah_id`, `status_pelaksanaan`, `jumlah_capaian`, `keterangan`, `diinput_oleh`) VALUES
(14, CURDATE(), 1, 'Ya', 'Terlaksana', 'Shubuh berjamaah', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(14, CURDATE(), 2, 'Ya', 'Terlaksana', 'Dzuhur berjamaah', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(14, CURDATE(), 3, 'Ya', 'Terlaksana', 'Ashar berjamaah', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(14, CURDATE(), 4, 'Ya', 'Terlaksana', 'Maghrib berjamaah', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(14, CURDATE(), 5, 'Ya', 'Terlaksana', 'Isya berjamaah', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(14, CURDATE(), 6, 'Ya', 'Terlaksana', 'Tahajjud berjamaah', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(14, CURDATE(), 10, 'Ya', 'Terlaksana', 'Qobliyah Shubuh', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(14, CURDATE(), 16, 'Ya', 'Terlaksana', 'Halaqoh Shubuh', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(14, CURDATE(), 21, 'Ya', 'Terlaksana', 'Piket kebersihan', 'Musyrif Halaqah (Ustadz Abdul Fatah)'),
(30, CURDATE(), 1, 'Ya', 'Terlaksana', 'Shubuh berjamaah', 'Musyrif Halaqah (Ustadz Dicky Hantaturi)'),
(30, CURDATE(), 2, 'Ya', 'Terlaksana', 'Dzuhur berjamaah', 'Musyrif Halaqah (Ustadz Dicky Hantaturi)'),
(30, CURDATE(), 16, 'Ya', 'Terlaksana', 'Halaqoh Shubuh', 'Musyrif Halaqah (Ustadz Dicky Hantaturi)'),
(30, CURDATE(), 17, 'Ya', 'Terlaksana', 'Halaqoh Pagi', 'Musyrif Halaqah (Ustadz Dicky Hantaturi)'),
(30, CURDATE(), 21, 'Ya', 'Terlaksana', 'Piket asrama', 'Musyrif Halaqah (Ustadz Dicky Hantaturi)');

-- ----------------------------------------------------------------------------
-- 13. TABEL MASTER PELANGGARAN & POIN (12 Butir: Ringan 5-10, Sedang 15-30, Berat 50-100)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `jenis_pelanggaran`;
CREATE TABLE `jenis_pelanggaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_pelanggaran` VARCHAR(20) NOT NULL UNIQUE,
  `nama_pelanggaran` VARCHAR(150) NOT NULL,
  `kategori` ENUM('Ringan','Sedang','Berat') NOT NULL DEFAULT 'Ringan',
  `poin` INT NOT NULL DEFAULT 5,
  `sanksi_pembinaan` VARCHAR(200) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `jenis_pelanggaran` (`id`, `kode_pelanggaran`, `nama_pelanggaran`, `kategori`, `poin`, `sanksi_pembinaan`) VALUES
(1, 'PLG-01', 'Terlambat mengikuti halaqah', 'Ringan', 5, 'Teguran lisan dan tugas kebersihan oleh musyrif'),
(2, 'PLG-02', 'Tidak melaksanakan piket kebersihan', 'Ringan', 10, 'Teguran lisan dan tugas kebersihan oleh musyrif'),
(3, 'PLG-03', 'Tidur saat pengajian / halaqah berlangsung', 'Ringan', 5, 'Teguran lisan dan tugas kebersihan oleh musyrif'),
(4, 'PLG-04', 'Tidak merapikan tempat tidur asrama', 'Ringan', 5, 'Teguran lisan dan tugas kebersihan oleh musyrif'),
(5, 'PLG-05', 'Berbicara kasar / kurang sopan', 'Sedang', 15, 'Pemanggilan oleh musyrif, pembinaan kedisiplinan, dan Kartu Kuning (SP-1)'),
(6, 'PLG-06', 'Mengabaikan shalat berjamaah tanpa uzur', 'Sedang', 20, 'Pemanggilan oleh musyrif, pembinaan kedisiplinan, dan Kartu Kuning (SP-1)'),
(7, 'PLG-07', 'Keluar area asrama tanpa izin musyrif pendamping', 'Sedang', 25, 'Pemanggilan oleh musyrif, pembinaan kedisiplinan, dan Kartu Kuning (SP-1)'),
(8, 'PLG-08', 'Alpa halaqah tanpa keterangan resmi', 'Sedang', 30, 'Pemanggilan oleh musyrif, pembinaan kedisiplinan, dan Kartu Kuning (SP-1)'),
(9, 'PLG-09', 'Membawa ponsel (handphone) secara sembunyi-sembunyi', 'Berat', 50, 'Kartu Merah, pemanggilan Orang Tua Santri, serta evaluasi oleh dewan asatidz dan pimpinan pesantren'),
(10, 'PLG-10', 'Berkelahi atau melakukan kekerasan fisik', 'Berat', 75, 'Kartu Merah, pemanggilan Orang Tua Santri, serta evaluasi oleh dewan asatidz dan pimpinan pesantren'),
(11, 'PLG-11', 'Mencuri barang milik santri / lembaga', 'Berat', 100, 'Kartu Merah, pemanggilan Orang Tua Santri, serta evaluasi oleh dewan asatidz dan pimpinan pesantren'),
(12, 'PLG-12', 'Melakukan tindakan amoral / pelanggaran adab berat', 'Berat', 100, 'Kartu Merah, pemanggilan Orang Tua Santri, serta evaluasi oleh dewan asatidz dan pimpinan pesantren');

-- ----------------------------------------------------------------------------
-- 14. TABEL PELANGGARAN SANTRI
-- Ambang Akumulasi Status:
--   0 - 14 Poin  : Aman
--   15 - 29 Poin : Teguran Lisan
--   30 - 49 Poin : Kartu Kuning / SP-1
--   >= 50 Poin   : Kartu Merah / Evaluasi Beasiswa
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `pelanggaran_santri`;
CREATE TABLE `pelanggaran_santri` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `jenis_pelanggaran_id` INT NOT NULL,
  `pelapor_id` INT DEFAULT NULL,
  `tanggal` DATE NOT NULL,
  `kronologi` TEXT DEFAULT NULL,
  `poin_saat_itu` INT NOT NULL DEFAULT 5,
  `tindakan_pembinaan` VARCHAR(255) DEFAULT NULL,
  `status_penanganan` ENUM('Proses','Selesai','Panggilan Orang Tua Santri') NOT NULL DEFAULT 'Selesai',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pelanggaran_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pelanggaran_jenis` FOREIGN KEY (`jenis_pelanggaran_id`) REFERENCES `jenis_pelanggaran`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pelanggaran_pelapor` FOREIGN KEY (`pelapor_id`) REFERENCES `pengajar`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pelanggaran_santri` (`santri_id`, `jenis_pelanggaran_id`, `pelapor_id`, `tanggal`, `kronologi`, `poin_saat_itu`, `tindakan_pembinaan`, `status_penanganan`) VALUES
(26, 1, 8, CURDATE(), 'Terlambat 10 menit pada Sesi 2 - Subuh / Halaqah Utama', 5, 'Teguran lisan dan tugas kebersihan teras masjid oleh musyrif', 'Selesai'),
(30, 7, 2, CURDATE(), 'Keluar area asrama ke warung sekitar tanpa izin musyrif pendamping', 25, 'Teguran lisan & pembinaan kedisiplinan musyrif asrama', 'Proses'),
(27, 8, 8, CURDATE(), 'Alpa mengikuti sesi halaqah tanpa keterangan resmi', 30, 'Penerbitan Kartu Kuning / SP-1 dan pembinaan khusus', 'Proses'),
(31, 9, 2, CURDATE(), 'Kedapatan membawa ponsel secara sembunyi-sembunyi di asrama', 50, 'Kartu Merah, pemanggilan Orang Tua Santri & evaluasi beasiswa', 'Panggilan Orang Tua Santri');

-- ----------------------------------------------------------------------------
-- 15. TABEL PRESENSI 7 SESI KEGIATAN HARIAN (tb_absensi)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `presensi_halaqah`;
CREATE TABLE `presensi_halaqah` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `pengajar_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `sesi_halaqah` VARCHAR(80) NOT NULL DEFAULT 'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)',
  `status_kehadiran` ENUM('Hadir','Sakit','Izin','Alpa') NOT NULL DEFAULT 'Hadir',
  `waktu_hadir` TIME DEFAULT '04:30:00',
  `keterangan` VARCHAR(200) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_presensi_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_presensi_pengajar` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `presensi_halaqah` (`santri_id`, `pengajar_id`, `tanggal`, `sesi_halaqah`, `status_kehadiran`, `waktu_hadir`, `keterangan`) VALUES
(14, 1, CURDATE(), 'Sesi 1 - Dini Hari / Tahajud (03.00 - 04.30)', 'Hadir', '03:05:00', 'Qiyamul lail berjamaah'),
(14, 3, CURDATE(), 'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)', 'Hadir', '04:30:00', 'Setoran ziyadah & talaqqi Al-Qur''an'),
(14, 3, CURDATE(), 'Sesi 3 - Pagi / Dhuha (08.00 - 11.00)', 'Hadir', '08:00:00', 'Shalat Dhuha & murajaah lanjutan'),
(14, 4, CURDATE(), 'Sesi 4 - Siang / Kondisional (13.00 - 14.30)', 'Hadir', '13:00:00', 'Pelajaran Bahasa Arab bersama Desi Wulandari'),
(14, 7, CURDATE(), 'Sesi 5 - Sore / Ashar: Halaqah Hadis (16.00 - 17.30)', 'Hadir', '16:00:00', 'Halaqah hafalan hadis & khat bersama Raihan Muhammad Hikam'),
(14, 8, CURDATE(), 'Sesi 6 - Maghrib: Tilawah / Kajian Jumat (18.00 - 19.30)', 'Hadir', '18:05:00', 'Tilawah mandiri & doa-doa bersama Riski Ramadani'),
(14, 6, CURDATE(), 'Sesi 7 - Ba''da Isya: Evaluasi & Mutaba''ah (19.30 - 21.00)', 'Hadir', '19:35:00', 'Evaluasi mutabaah harian'),
(22, 3, CURDATE(), 'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)', 'Hadir', '04:32:00', 'Hadir tepat waktu'),
(30, 2, CURDATE(), 'Sesi 2 - Subuh / Halaqah Utama (04.30 - 06.30)', 'Hadir', '04:35:00', 'Hadir halaqah tahsin dasar (Iqra)');

-- ----------------------------------------------------------------------------
-- 16. TABEL RAPOR SEMESTER (Evaluasi 6 Bulanan)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `rapor_semester`;
CREATE TABLE `rapor_semester` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `santri_id` INT NOT NULL,
  `pengajar_id` INT NOT NULL,
  `semester` ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Genap',
  `tahun_ajaran` VARCHAR(20) NOT NULL DEFAULT '2025/2026',
  `periode_laporan` VARCHAR(80) DEFAULT NULL,
  `total_hafalan_juz` DECIMAL(4,1) NOT NULL DEFAULT 1.0,
  `capaian_ziyadah_halaman` INT NOT NULL DEFAULT 20,
  `nilai_tahfidz` DECIMAL(5,2) NOT NULL DEFAULT 90.00,
  `nilai_tahsin` DECIMAL(5,2) NOT NULL DEFAULT 90.00,
  `nilai_mutabaah` DECIMAL(5,2) NOT NULL DEFAULT 90.00,
  `nilai_akhlak` CHAR(2) NOT NULL DEFAULT 'A',
  `jumlah_hadir` INT NOT NULL DEFAULT 110,
  `jumlah_sakit` INT NOT NULL DEFAULT 1,
  `jumlah_izin` INT NOT NULL DEFAULT 1,
  `jumlah_alpa` INT NOT NULL DEFAULT 0,
  `total_poin_pelanggaran` INT NOT NULL DEFAULT 0,
  `catatan_muhaffizh` TEXT DEFAULT NULL,
  `saran_orang_tua` TEXT DEFAULT NULL,
  `catatan_mudir` TEXT DEFAULT NULL,
  `detail_penilaian_json` LONGTEXT DEFAULT NULL,
  `status_publikasi` ENUM('Draft','Terbit') NOT NULL DEFAULT 'Terbit',
  `tanggal_terbit` DATE DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_rapor_santri` FOREIGN KEY (`santri_id`) REFERENCES `santri`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rapor_pengajar` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rapor_semester` (`santri_id`, `pengajar_id`, `semester`, `tahun_ajaran`, `periode_laporan`, `total_hafalan_juz`, `capaian_ziyadah_halaman`, `nilai_tahfidz`, `nilai_tahsin`, `nilai_mutabaah`, `nilai_akhlak`, `jumlah_hadir`, `jumlah_sakit`, `jumlah_izin`, `jumlah_alpa`, `total_poin_pelanggaran`, `catatan_muhaffizh`, `saran_orang_tua`, `catatan_mudir`, `status_publikasi`, `tanggal_terbit`) VALUES
(14, 3, 'Ganjil', '2025/2026', 'Juli - Desember 2025', 16.5, 42, 95.00, 94.00, 96.50, 'A', 120, 0, 1, 0, 0, 'Alhamdulillah ananda Muhammad Abdul Rizal Ismail istiqamah dalam setoran talaqqi Al-Qur''an, muraja''ah harian, serta memiliki ketepatan tajwid yang sangat baik.', 'Mohon bantuan dan doa dari orang tua ananda agar senantiasa mengingatkan serta menyemangati ananda dalam menjaga tilawah dan muraja''ah hariannya dengan baik dan maksimal.', 'Pertahankan mutqin hafalan dan adab mulia di Rumah Qur''an Qurthuba.', 'Terbit', CURDATE()),
(22, 3, 'Ganjil', '2025/2026', 'Juli - Desember 2025', 8.5, 28, 92.50, 93.00, 94.00, 'A', 118, 1, 0, 0, 0, 'Alhamdulillah ananda Safdar Assiraj memiliki potensi yang sangat baik dalam menghafal Al-Qur''an, tajwid serta makharijul huruf semakin rapi dan terjaga selama halaqah berlangsung.', 'Mohon dukungan orang tua/wali untuk terus memberikan motivasi agar ananda dapat mencapai target hafalan bulanannya secara konsisten.', 'Teruskan semangat menuju target 15 juz.', 'Terbit', CURDATE());

-- ----------------------------------------------------------------------------
-- 17. VIEW KOMPATIBILITAS CLASS DIAGRAM (tb_*)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `tb_user` AS
SELECT `id` AS `id_user`, `nama_lengkap`, `username`, `password`, `role`, `jabatan_label`, `no_hp`, `foto`, `status_aktif`, `created_at`
FROM `users`;

CREATE OR REPLACE VIEW `tb_santri` AS
SELECT `id_santri`, `nis`, `nisn`, `nama_santri`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `usia`, `jenjang`, `tahun_angkatan`, `kategori_halaqah`, `kelompok_musyrif`, `kelas_program`, `jilid_tahsin`, `target_juz`, `total_hafalan_juz`, `halaqah_id`, `pengajar_id`, `id_user_orang_tua`, `nama_orang_tua`, `no_hp_orang_tua`, `alamat`, `tanggal_masuk`, `status_santri`, `created_at`
FROM `santri`;

CREATE OR REPLACE VIEW `tb_absensi` AS
SELECT `id` AS `id_absensi`, `santri_id` AS `id_santri`, `pengajar_id` AS `id_pengajar`, `tanggal`, `sesi_halaqah`, `status_kehadiran` AS `status_hadir`, `waktu_hadir`, `keterangan`, `created_at`
FROM `presensi_halaqah`;

CREATE OR REPLACE VIEW `tb_setoran` AS
SELECT `id` AS `id_setoran`, `santri_id` AS `id_santri`, `pengajar_id` AS `id_pengajar`, `tanggal`, `jenis_setoran` AS `kategori`,
       CONCAT('Juz ', `juz`, ': ', `surah_awal`, ' (', `ayat_awal`, ') - ', `surah_akhir`, ' (', `ayat_akhir`, ')') AS `detail_capaian`,
       `predikat` AS `nilai`, `catatan` AS `catatan_ustadz`, `jumlah_halaman`, `jumlah_baris`, `nilai_kelancaran`, `nilai_tajwid`, `nilai_makhraj`, `created_at`
FROM `setoran_tahfidz`;

CREATE OR REPLACE VIEW `tb_master_mutabaah` AS
SELECT `id` AS `id_item`, `kode_amalan`, `nama_amalan` AS `nama_ibadah`, `kategori`, `target_harian`, `poin_amalan`, `status_aktif`, `created_at`
FROM `master_mutabaah`;

CREATE OR REPLACE VIEW `tb_mutabaah` AS
SELECT `id` AS `id_mutabaah`, `santri_id` AS `id_santri`, `master_mutabaah_id` AS `id_item`, `tanggal`, `status_pelaksanaan`, `jumlah_capaian`, `keterangan`, `diinput_oleh`, `created_at`
FROM `mutabaah_santri`;

CREATE OR REPLACE VIEW `tb_master_pelanggaran` AS
SELECT `id` AS `id_jenis_pelanggaran`, `kode_pelanggaran`, `nama_pelanggaran`, `kategori` AS `kategori_sanksi`, `poin` AS `bobot_poin`, `sanksi_pembinaan`, `created_at`
FROM `jenis_pelanggaran`;

CREATE OR REPLACE VIEW `tb_pelanggaran` AS
SELECT `id` AS `id_pelanggaran`, `santri_id` AS `id_santri`, `jenis_pelanggaran_id` AS `id_jenis_pelanggaran`, `pelapor_id` AS `id_pengajar`, `tanggal`, `kronologi`, `poin_saat_itu`, `tindakan_pembinaan`, `status_penanganan`, `created_at`
FROM `pelanggaran_santri`;

SET FOREIGN_KEY_CHECKS = 1;
