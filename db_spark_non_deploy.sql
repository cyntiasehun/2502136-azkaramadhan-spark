-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 19, 2026 at 04:53 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_spark`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_cek_kelayakan_peminjam` (IN `p_id_pengguna` INT)   BEGIN
    DECLARE v_status_akun VARCHAR(20);
    DECLARE v_jumlah_sanksi INT DEFAULT 0;

    SELECT status_akun INTO v_status_akun
    FROM pengguna
    WHERE id_pengguna = p_id_pengguna;

    SELECT COUNT(*) INTO v_jumlah_sanksi
    FROM sanksi_pengguna
    WHERE id_pengguna = p_id_pengguna
      AND status_sanksi = 'Aktif'
      AND (tanggal_berakhir IS NULL OR tanggal_berakhir >= CURDATE());

    IF v_status_akun IS NULL THEN
        SELECT 0 AS layak, 'Akun pengguna tidak ditemukan.' AS pesan;
    ELSEIF v_status_akun <> 'Aktif' THEN
        SELECT 0 AS layak, CONCAT('Akun berstatus ', v_status_akun, ', tidak dapat mengajukan peminjaman.') AS pesan;
    ELSEIF v_jumlah_sanksi > 0 THEN
        SELECT 0 AS layak, 'Pengguna sedang dalam masa sanksi/skorsing aktif.' AS pesan;
    ELSE
        SELECT 1 AS layak, 'Pengguna memenuhi syarat untuk mengajukan peminjaman.' AS pesan;
    END IF;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int NOT NULL,
  `id_kategori_barang` int NOT NULL,
  `kode_katalog` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_barang` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `merk_tipe` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `maks_hari_pinjam` int NOT NULL DEFAULT '3',
  `boleh_dipinjam_mahasiswa` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `id_kategori_barang`, `kode_katalog`, `nama_barang`, `merk_tipe`, `maks_hari_pinjam`, `boleh_dipinjam_mahasiswa`) VALUES
(1, 1, 'KAT-PRJ-01', 'Proyektor Portable Full HD', 'Epson EB-X500', 3, 1),
(2, 2, 'KAT-AUD-01', 'Portable Wireless PA Speaker', 'Behringer EPA150', 2, 1),
(3, 3, 'KAT-LPT-01', 'Laptop Praktikum & Sidang', 'Lenovo ThinkPad T14', 5, 1),
(4, 4, 'KAT-NET-01', 'Router & Switch Lab Kit', 'MikroTik RB4011', 7, 1),
(5, 5, 'KAT-CAM-01', 'Kamera Mirrorless Dokumentasi', 'Sony Alpha A6400', 2, 0),
(6, 1, 'KAT-LSR-01', 'Wireless Presenter & Laser Pointer', 'Logitech R500s', 3, 1),
(7, 5, 'KAT-KD-01', 'Kamera Mirrorless', 'Sony Alpha a6400', 1, 1),
(12, 3, 'KAT-KL-01', 'Laptop Lenovo Thinkpad', 'Thinkpad T490', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `catatan_pelanggaran`
--

CREATE TABLE `catatan_pelanggaran` (
  `id_catatan_pelanggaran` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `id_jenis_pelanggaran` int NOT NULL,
  `dicatat_oleh` int NOT NULL,
  `kronologi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_kejadian` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `catatan_pelanggaran`
--

INSERT INTO `catatan_pelanggaran` (`id_catatan_pelanggaran`, `id_peminjaman`, `id_jenis_pelanggaran`, `dicatat_oleh`, `kronologi`, `tanggal_kejadian`) VALUES
(1, 7, 1, 1, 'Peminjam mengembalikan kunci ruang A101 dan speaker portable melewati batas waktu pukul 19.00 WIB hingga pukul 20.15 WIB tanpa konfirmasi.', '2026-11-14 20:15:00'),
(2, 7, 3, 3, 'Ditemukan goresan pada bodi speaker portable saat pemeriksaan pengembalian.', '2026-11-15 08:30:00'),
(3, 2, 1, 1, 'Kunci ruang rapat dikembalikan terlambat 45 menit dari jadwal selesai.', '2026-11-04 18:45:00'),
(4, 11, 5, 1, 'Terdapat peserta membawa makanan berat ke dalam Aula Mini yang dilarang tata tertib.', '2026-11-25 14:00:00'),
(5, 12, 1, 3, 'Pengembalian kit router terlambat 1 hari dari jadwal yang disepakati.', '2026-11-29 10:00:00'),
(6, 36, 1, 1, 'terlambat pengembalian', '2026-12-16 21:34:54');

-- --------------------------------------------------------

--
-- Table structure for table `detail_aset_rusak`
--

CREATE TABLE `detail_aset_rusak` (
  `id_detail_rusak` int NOT NULL,
  `id_laporan_kerusakan` int NOT NULL,
  `id_unit_barang` int DEFAULT NULL,
  `id_detail_fasilitas` int DEFAULT NULL,
  `tingkat_keparahan` enum('Ringan','Sedang','Berat','Total') COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_aset_rusak`
--

INSERT INTO `detail_aset_rusak` (`id_detail_rusak`, `id_laporan_kerusakan`, `id_unit_barang`, `id_detail_fasilitas`, `tingkat_keparahan`) VALUES
(1, 1, NULL, 4, 'Sedang'),
(2, 2, 4, NULL, 'Ringan'),
(3, 3, 13, NULL, 'Total'),
(4, 4, 15, NULL, 'Total'),
(5, 5, 8, NULL, 'Sedang'),
(6, 6, 1, NULL, 'Ringan'),
(7, 7, 21, NULL, 'Berat');

--
-- Triggers `detail_aset_rusak`
--
DELIMITER $$
CREATE TRIGGER `trg_after_insert_aset_rusak` AFTER INSERT ON `detail_aset_rusak` FOR EACH ROW BEGIN
    IF NEW.id_unit_barang IS NOT NULL THEN
        UPDATE unit_barang
        SET status_ketersediaan = 'Dalam Perbaikan',
            kondisi_fisik = CASE 
                WHEN NEW.tingkat_keparahan IN ('Berat', 'Total') THEN 'Rusak Berat'
                ELSE 'Rusak Ringan'
            END
        WHERE id_unit_barang = NEW.id_unit_barang
          AND status_ketersediaan <> 'Dihapus';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `detail_fasilitas_ruangan`
--

CREATE TABLE `detail_fasilitas_ruangan` (
  `id_detail_fasilitas` int NOT NULL,
  `id_ruangan` int NOT NULL,
  `id_fasilitas` int NOT NULL,
  `jumlah` int NOT NULL,
  `kondisi` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baik'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_fasilitas_ruangan`
--

INSERT INTO `detail_fasilitas_ruangan` (`id_detail_fasilitas`, `id_ruangan`, `id_fasilitas`, `jumlah`, `kondisi`) VALUES
(1, 1, 1, 2, 'Baik'),
(2, 1, 2, 1, 'Baik'),
(3, 2, 4, 1, 'Baik'),
(4, 3, 1, 2, 'Rusak Ringan'),
(5, 3, 2, 1, 'Baik'),
(6, 4, 1, 2, 'Baik'),
(7, 5, 5, 2, 'Baik'),
(8, 6, 2, 2, 'Baik');

-- --------------------------------------------------------

--
-- Table structure for table `detail_pinjam_barang`
--

CREATE TABLE `detail_pinjam_barang` (
  `id_detail_pinjam_barang` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `id_unit_barang` int NOT NULL,
  `kondisi_saat_ambil` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kondisi_saat_kembali` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_pinjam_barang`
--

INSERT INTO `detail_pinjam_barang` (`id_detail_pinjam_barang`, `id_peminjaman`, `id_unit_barang`, `kondisi_saat_ambil`, `kondisi_saat_kembali`) VALUES
(1, 1, 1, 'Baik, lengkap tas & kabel HDMI', 'Baik, lengkap'),
(2, 2, 3, 'Baik, baterai penuh + 2 mic', 'Baik, lengkap'),
(3, 3, 11, 'Baik, berfungsi normal', 'Baik, normal'),
(4, 4, 8, 'Baik, adaptor & kabel konsol lengkap', 'Baik, lengkap'),
(5, 5, 3, 'Baik, lengkap', 'Baik, lengkap'),
(6, 6, 5, 'Baik, charger terpasang', 'Baik, normal'),
(7, 7, 4, 'Baik, lengkap', 'Baik, ada baret halus di bodi'),
(8, 8, 1, 'Baik, lengkap', 'Baik, lengkap'),
(9, 9, 12, 'Baik, normal', 'Baik, normal'),
(10, 10, 10, 'Baik, lensa bersih + baterai 2 buah', 'Baik, lengkap'),
(11, 11, 3, 'Baik, lengkap', 'Baik, lengkap'),
(12, 12, 9, 'Baik, lengkap', 'Baik, lengkap'),
(13, 13, 6, 'Baik, unit laptop + charger', 'Baik, lengkap'),
(14, 14, 11, 'Baik, berfungsi normal', 'Baik'),
(15, 15, 2, 'Baik, tas + kabel power + HDMI', 'Baik'),
(16, 16, 4, 'Baik, lengkap', 'Baik'),
(17, 17, 5, 'Baik, lengkap', 'Baik'),
(18, 18, 1, 'Baik, lengkap', 'Baik'),
(19, 19, 7, 'Baik, lengkap', 'Baik'),
(20, 20, 2, 'Dibatalkan karena pengajuan ditolak', NULL),
(21, 21, 1, 'Baik, lengkap', 'Baik, lengkap'),
(22, 22, 7, 'Baik, lengkap', 'Baik'),
(23, 24, 3, 'Baik', 'Baik'),
(24, 25, 6, 'Baik', 'Baik'),
(25, 27, 6, 'Baik', 'Baik'),
(26, 28, 12, 'Baik, lengkap', 'Baik, lengkap'),
(27, 34, 2, 'Menunggu persetujuan', NULL),
(28, 35, 5, 'Menunggu persetujuan', NULL),
(29, 36, 21, 'Baik, lengkap', 'Baik, lengkap');

-- --------------------------------------------------------

--
-- Table structure for table `detail_pinjam_ruangan`
--

CREATE TABLE `detail_pinjam_ruangan` (
  `id_detail_pinjam_ruangan` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `id_ruangan` int NOT NULL,
  `catatan_penggunaan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_pinjam_ruangan`
--

INSERT INTO `detail_pinjam_ruangan` (`id_detail_pinjam_ruangan`, `id_peminjaman`, `id_ruangan`, `catatan_penggunaan`) VALUES
(1, 1, 3, 'Butuh akses penuh komputer lab dan proyektor'),
(2, 2, 1, 'Pengaturan kursi melingkar untuk rapat'),
(3, 3, 3, 'Menggunakan server lokal MySQL'),
(4, 4, 4, 'Butuh koneksi internet kabel LAN aktif'),
(5, 5, 6, 'Kapasitas 100 peserta seminar'),
(6, 6, 2, 'Ruang tertutup untuk sidang proposal'),
(7, 7, 1, 'Rapat sore setelah jam kuliah selesai'),
(8, 8, 3, 'Instalasi environment Node.js & PHP'),
(9, 9, 3, 'Kelas tambahan 35 mahasiswa'),
(10, 10, 6, 'Penggunaan panggung utama dan sound system'),
(11, 11, 6, 'Kegiatan seharian penuh'),
(12, 12, 5, 'Meja praktik mikrokontroler'),
(13, 13, 4, 'Konfigurasi topologi jaringan'),
(14, 14, 3, 'Sesi praktikum pagi'),
(15, 15, 6, 'Stand demo aplikasi mahasiswa'),
(16, 16, 6, 'Persiapan kursi tamu undangan'),
(17, 17, 2, 'Meja penguji 3 dosen'),
(18, 18, 1, 'Rapat internal panitia'),
(19, 19, 3, 'Workshop teknis peserta terbatas'),
(20, 20, 6, 'Kegiatan non-akademik malam hari'),
(21, 21, 3, ''),
(22, 23, 1, ''),
(23, 25, 2, NULL),
(24, 26, 3, NULL),
(25, 29, 3, NULL),
(26, 30, 3, NULL),
(27, 31, 1, NULL),
(28, 32, 5, NULL),
(29, 33, 1, ''),
(30, 37, 3, ''),
(31, 38, 3, ''),
(32, 39, 4, ''),
(33, 40, 3, ''),
(34, 41, 7, ''),
(35, 42, 7, ''),
(36, 43, 6, '');

-- --------------------------------------------------------

--
-- Table structure for table `dokumen_pendukung`
--

CREATE TABLE `dokumen_pendukung` (
  `id_dokumen` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `jenis_dokumen` enum('Surat Izin Kegiatan','KTM','Proposal','Lainnya') COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_verifikasi` enum('Pending','Valid','Tidak Valid') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `diverifikasi_oleh` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dokumen_pendukung`
--

INSERT INTO `dokumen_pendukung` (`id_dokumen`, `id_peminjaman`, `jenis_dokumen`, `file_path`, `status_verifikasi`, `diverifikasi_oleh`) VALUES
(1, 1, 'Surat Izin Kegiatan', 'uploads/dokumen/surat_bkg_001.pdf', 'Valid', 3),
(2, 2, 'Surat Izin Kegiatan', 'uploads/dokumen/surat_bkg_002.pdf', 'Valid', 1),
(3, 4, 'Proposal', 'uploads/dokumen/proposal_bkg_004.pdf', 'Valid', 4),
(4, 5, 'Surat Izin Kegiatan', 'uploads/dokumen/surat_bkg_005.pdf', 'Valid', 1),
(5, 7, 'Surat Izin Kegiatan', 'uploads/dokumen/surat_bkg_007.pdf', 'Valid', 1),
(6, 10, 'Proposal', 'uploads/dokumen/proposal_bkg_010.pdf', 'Valid', 1),
(7, 13, 'Surat Izin Kegiatan', 'uploads/dokumen/surat_bkg_013.pdf', 'Valid', 4),
(8, 15, 'Proposal', 'uploads/dokumen/proposal_bkg_015.pdf', 'Valid', 3),
(9, 18, 'Surat Izin Kegiatan', 'uploads/dokumen/surat_bkg_018.pdf', 'Valid', 1),
(10, 20, 'Lainnya', 'uploads/dokumen/surat_bkg_020.pdf', 'Tidak Valid', 1),
(11, 22, 'KTM', 'uploads/dokumen/dok_bkg-2026-022_1797233123.png', 'Valid', 1),
(12, 24, 'KTM', 'uploads/dokumen/5578db3cc8b3f3f76879.png', 'Valid', 1),
(13, 26, 'KTM', 'uploads/dokumen/DOK_20261215_175257_eb36a4.png', 'Valid', 1),
(14, 33, 'KTM', 'uploads/dokumen/dok_bkg-2026-033_1797420900.png', 'Valid', 1),
(15, 34, 'KTM', 'uploads/dokumen/dok_bkg-2026-034_1797421141.png', 'Pending', NULL),
(16, 36, 'KTM', 'uploads/dokumen/dok_bkg-2026-036_1797431488.png', 'Valid', 1),
(17, 41, 'KTM', 'uploads/dokumen/dok_bkg-2026-041_1797445107.png', 'Pending', NULL),
(18, 42, 'KTM', 'uploads/dokumen/dok_bkg-2026-042_1797445188.png', 'Pending', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fasilitas_ruangan`
--

CREATE TABLE `fasilitas_ruangan` (
  `id_fasilitas` int NOT NULL,
  `nama_fasilitas` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fasilitas_ruangan`
--

INSERT INTO `fasilitas_ruangan` (`id_fasilitas`, `nama_fasilitas`, `satuan`) VALUES
(1, 'AC Split 2 PK', 'Unit'),
(2, 'Proyektor Gantung LCD', 'Unit'),
(3, 'Papan Tulis Kaca (Glassboard)', 'Buah'),
(4, 'Smart TV 65 Inch', 'Unit'),
(5, 'Access Point Wi-Fi 6', 'Unit');

-- --------------------------------------------------------

--
-- Table structure for table `gedung_lokasi`
--

CREATE TABLE `gedung_lokasi` (
  `id_gedung` int NOT NULL,
  `kode_gedung` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_gedung` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jumlah_lantai` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gedung_lokasi`
--

INSERT INTO `gedung_lokasi` (`id_gedung`, `kode_gedung`, `nama_gedung`, `jumlah_lantai`) VALUES
(1, 'GD-A', 'FPMIPA A', 4),
(2, 'GD-B', 'FMPIPA B', 3),
(3, 'GD-C', 'FPMIPA C', 3),
(4, 'GD-D', 'Gedung Auditorium & Seminar D', 2);

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_kuliah_tetap`
--

CREATE TABLE `jadwal_kuliah_tetap` (
  `id_jadwal` int NOT NULL,
  `id_ruangan` int NOT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') COLLATE utf8mb4_unicode_ci NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `kode_matkul` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_matkul` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kelas` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_dosen` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_jadwal` enum('Aktif','Nonaktif') COLLATE utf8mb4_unicode_ci DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jadwal_kuliah_tetap`
--

INSERT INTO `jadwal_kuliah_tetap` (`id_jadwal`, `id_ruangan`, `hari`, `jam_mulai`, `jam_selesai`, `kode_matkul`, `nama_matkul`, `kelas`, `nama_dosen`, `status_jadwal`) VALUES
(1, 1, 'Senin', '08:00:00', '10:30:00', 'IK-201', 'Sistem Basis Data', 'Kelas A', 'Dr. Hendra Wijaya, M.Kom.', 'Aktif'),
(2, 1, 'Senin', '13:00:00', '15:30:00', 'IK-201', 'Sistem Basis Data', 'Kelas B', 'Dr. Hendra Wijaya, M.Kom.', 'Aktif'),
(3, 3, 'Selasa', '08:00:00', '10:30:00', 'IK-203', 'Praktikum Basis Data', 'Kelas A', 'Budi Santoso, M.Cs.', 'Aktif'),
(4, 3, 'Selasa', '10:30:00', '13:00:00', 'IK-203', 'Praktikum Basis Data', 'Kelas B', 'Budi Santoso, M.Cs.', 'Aktif'),
(5, 1, 'Rabu', '09:30:00', '12:00:00', 'IK-301', 'Pemrograman Web', 'Kelas A', 'Siti Aminah, M.Kom.', 'Aktif'),
(6, 3, 'Rabu', '13:00:00', '15:30:00', 'IK-301', 'Praktikum Pemrograman Web', 'Kelas B', 'Siti Aminah, M.Kom.', 'Aktif'),
(7, 4, 'Kamis', '08:00:00', '10:30:00', 'IK-305', 'Jaringan Komputer', 'Kelas A', 'Budi Santoso, M.Cs.', 'Aktif'),
(8, 4, 'Kamis', '10:30:00', '13:00:00', 'IK-305', 'Jaringan Komputer', 'Kelas B', 'Budi Santoso, M.Cs.', 'Aktif'),
(9, 5, 'Jumat', '08:00:00', '10:30:00', 'IK-401', 'Internet of Things & Multimedia', 'Kelas A', 'Siti Aminah, M.Kom.', 'Aktif'),
(10, 5, 'Jumat', '13:30:00', '16:00:00', 'IK-401', 'Internet of Things & Multimedia', 'Kelas B', 'Siti Aminah, M.Kom.', 'Aktif');

-- --------------------------------------------------------

--
-- Table structure for table `jenis_kegiatan`
--

CREATE TABLE `jenis_kegiatan` (
  `id_jenis_kegiatan` int NOT NULL,
  `nama_kegiatan` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `wajib_surat_izin` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jenis_kegiatan`
--

INSERT INTO `jenis_kegiatan` (`id_jenis_kegiatan`, `nama_kegiatan`, `wajib_surat_izin`) VALUES
(1, 'Praktikum & Kuliah Pengganti', 0),
(2, 'Seminar & Workshop Prodi', 1),
(3, 'Rapat Organisasi Mahasiswa', 1),
(4, 'Lomba & Pelatihan Tim Kampus', 1),
(5, 'Sidang Tugas Akhir & Penelitian', 0);

-- --------------------------------------------------------

--
-- Table structure for table `jenis_pelanggaran`
--

CREATE TABLE `jenis_pelanggaran` (
  `id_jenis_pelanggaran` int NOT NULL,
  `nama_pelanggaran` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `durasi_skorsing_hari` int NOT NULL DEFAULT '0',
  `keterangan_sanksi` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jenis_pelanggaran`
--

INSERT INTO `jenis_pelanggaran` (`id_jenis_pelanggaran`, `nama_pelanggaran`, `durasi_skorsing_hari`, `keterangan_sanksi`) VALUES
(1, 'Keterlambatan Pengembalian Aset (< 24 Jam)', 7, 'Penangguhan hak peminjaman selama 7 hari kalender'),
(2, 'Keterlambatan Pengembalian Aset (> 24 Jam)', 14, 'Penangguhan hak peminjaman selama 14 hari kalender'),
(3, 'Kelalaian Menyebabkan Kerusakan Ringan Aset', 14, 'Skorsing 14 hari dan wajib mengganti biaya perbaikan ringan'),
(4, 'Kelalaian Menyebabkan Kerusakan Berat / Hilang', 30, 'Skorsing 30 hari dan wajib mengganti unit/biaya sesuai nilai aset'),
(5, 'Penggunaan Ruangan Tidak Sesuai Izin Kegiatan', 10, 'Skorsing 10 hari dan pembatalan jadwal berikutnya');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_barang`
--

CREATE TABLE `kategori_barang` (
  `id_kategori_barang` int NOT NULL,
  `nama_kategori` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_barang`
--

INSERT INTO `kategori_barang` (`id_kategori_barang`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Perangkat Presentasi & Visual', 'Proyektor portable, layar tripod, dan pointer presentasi'),
(2, 'Audio & Sound System', 'Speaker aktif portable, mikrofon wireless, dan mixer audio'),
(3, 'Komputer & Laptop', 'Unit laptop operasional, praktikum, dan tablet pengujian'),
(4, 'Perangkat Jaringan & IoT', 'Router, switch manageable, crimping kit, dan modul sensor'),
(5, 'Kamera & Dokumentasi', 'Kamera mirrorless, tripod, dan lighting dokumentasi acara');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_kerusakan`
--

CREATE TABLE `kategori_kerusakan` (
  `id_kategori_kerusakan` int NOT NULL,
  `nama_kategori` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tingkat_prioritas_default` enum('Rendah','Sedang','Tinggi','Kritis') COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_kerusakan`
--

INSERT INTO `kategori_kerusakan` (`id_kategori_kerusakan`, `nama_kategori`, `tingkat_prioritas_default`) VALUES
(1, 'Kerusakan Optik & Display', 'Tinggi'),
(2, 'Kerusakan Sistem Pendingin (AC)', 'Sedang'),
(3, 'Kerusakan Perangkat Audio', 'Sedang'),
(4, 'Kerusakan Hardware Komputer & Laptop', 'Tinggi'),
(5, 'Kerusakan Jaringan & Kelistrikan', 'Kritis');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_pengaduan`
--

CREATE TABLE `kategori_pengaduan` (
  `id_kategori_pengaduan` int NOT NULL,
  `nama_kategori` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `estimasi_sla_jam` int NOT NULL DEFAULT '24'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori_pengaduan`
--

INSERT INTO `kategori_pengaduan` (`id_kategori_pengaduan`, `nama_kategori`, `estimasi_sla_jam`) VALUES
(1, 'Gangguan Fasilitas Ruangan (AC/Lampu/Kursi)', 24),
(2, 'Kendala Koneksi Wi-Fi & Jaringan Lab', 12),
(3, 'Keluhan Kelengkapan Barang Pinjaman', 6),
(4, 'Kebersihan & Kenyamanan Ruang Kuliah', 24),
(5, 'Kendala Sistem & Administrasi Peminjaman', 12);

-- --------------------------------------------------------

--
-- Table structure for table `lampiran_pengaduan`
--

CREATE TABLE `lampiran_pengaduan` (
  `id_lampiran` int NOT NULL,
  `id_pengaduan` int NOT NULL,
  `file_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe_file` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lampiran_pengaduan`
--

INSERT INTO `lampiran_pengaduan` (`id_lampiran`, `id_pengaduan`, `file_url`, `tipe_file`, `uploaded_at`) VALUES
(1, 1, 'uploads/aduan/foto_ac_bocor_001.jpg', 'image/jpeg', '2026-12-09 03:47:38'),
(2, 3, 'uploads/aduan/foto_hdmi_003.jpg', 'image/jpeg', '2026-12-09 03:47:38'),
(3, 6, 'uploads/aduan/foto_lampu_006.jpg', 'image/jpeg', '2026-12-09 03:47:38'),
(4, 15, 'uploads/aduan/foto_stopkontak_015.jpg', 'image/jpeg', '2026-12-09 03:47:38'),
(5, 17, 'uploads/aduan/foto_tirai_017.png', 'image/png', '2026-12-09 03:47:38'),
(6, 20, 'uploads/aduan/foto_kursi_020.jpg', 'image/jpeg', '2026-12-09 03:47:38');

-- --------------------------------------------------------

--
-- Table structure for table `laporan_kerusakan`
--

CREATE TABLE `laporan_kerusakan` (
  `id_laporan_kerusakan` int NOT NULL,
  `kode_laporan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_kategori_kerusakan` int NOT NULL,
  `id_pelapor` int NOT NULL,
  `id_peminjaman` int DEFAULT NULL,
  `tanggal_lapor` datetime NOT NULL,
  `deskripsi_kerusakan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_penanganan` enum('Dilaporkan','Dicek Teknisi','Dalam Perbaikan','Selesai','Tidak Dapat Diperbaiki') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Dilaporkan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `laporan_kerusakan`
--

INSERT INTO `laporan_kerusakan` (`id_laporan_kerusakan`, `kode_laporan`, `id_kategori_kerusakan`, `id_pelapor`, `id_peminjaman`, `tanggal_lapor`, `deskripsi_kerusakan`, `status_penanganan`) VALUES
(1, 'RSK-2026-001', 2, 3, NULL, '2026-11-18 10:30:00', 'AC Split unit barat di Lab B101 tidak dingin dan meneteskan air', 'Selesai'),
(2, 'RSK-2026-002', 3, 1, 7, '2026-11-15 09:00:00', 'Bodi speaker portable tergores dan knob volume agak longgar', 'Selesai'),
(3, 'RSK-2026-003', 1, 1, NULL, '2026-10-10 11:00:00', 'Lampu proyektor Epson lama mati total dan motherboard terbakar', 'Tidak Dapat Diperbaiki'),
(4, 'RSK-2026-004', 4, 3, NULL, '2026-10-15 14:00:00', 'Laptop praktikum angkatan 2019 gagal booting dan baterai menggembung', 'Tidak Dapat Diperbaiki'),
(5, 'RSK-2026-005', 5, 4, NULL, '2026-11-25 13:20:00', 'Port SFP+ pada router MikroTik lama rusak akibat lonjakan listrik', 'Selesai'),
(6, 'RSK-2026-006', 1, 3, NULL, '2026-12-02 15:00:00', 'Lensa proyektor portable berjamur dan butuh kalibrasi warna', 'Selesai'),
(7, 'RSK-2026-007', 4, 1, NULL, '2026-12-16 21:41:42', '[Eskalasi TIK-2026-027] kacaw', 'Tidak Dapat Diperbaiki');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int NOT NULL,
  `id_pengguna` int NOT NULL,
  `judul` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pesan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori_notif` enum('Peminjaman','Pengaduan','Kerusakan','Sanksi') COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_pengguna`, `judul`, `pesan`, `kategori_notif`, `is_read`, `created_at`) VALUES
(1, 7, 'Pengajuan Peminjaman Disetujui', 'Booking BKG-2026-001 untuk Workshop UI/UX telah disetujui Kepala Lab.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(2, 8, 'Pengajuan Peminjaman Disetujui', 'Booking BKG-2026-002 untuk Rapat Kerja Kepanitiaan telah disetujui.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(3, 5, 'Pengajuan Peminjaman Disetujui', 'Booking BKG-2026-003 untuk Kuliah Pengganti telah disetujui.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(4, 9, 'Pengajuan Peminjaman Disetujui', 'Booking BKG-2026-004 untuk Latihan Tim Gemastik telah disetujui.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(5, 10, 'Pengajuan Peminjaman Disetujui', 'Booking BKG-2026-005 untuk Seminar Nasional AI telah disetujui.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(6, 11, 'Peringatan Keterlambatan Pengembalian', 'Pengembalian aset BKG-2026-007 tercatat terlambat dan dikenakan sanksi skorsing 7 hari.', 'Sanksi', 1, '2026-12-09 03:47:38'),
(7, 7, 'Tiket Pengaduan Dieskalasi', 'Tiket TIK-2026-001 (AC Lab B101) telah diteruskan ke tim teknisi sarpras.', 'Pengaduan', 1, '2026-12-09 03:47:38'),
(8, 8, 'Tiket Pengaduan Selesai', 'Tiket TIK-2026-002 (Wi-Fi R-A202) telah ditangani dan dinyatakan selesai.', 'Pengaduan', 1, '2026-12-09 03:47:38'),
(9, 5, 'Tiket Pengaduan Selesai', 'Tiket TIK-2026-003 (Kabel HDMI R-A101) telah diganti dengan unit baru.', 'Pengaduan', 1, '2026-12-09 03:47:38'),
(10, 9, 'Tiket Pengaduan Selesai', 'Tiket TIK-2026-004 telah ditindaklanjuti oleh Laboran.', 'Pengaduan', 1, '2026-12-09 03:47:38'),
(11, 11, 'Sanksi Aktif Diterapkan', 'Akun Anda dikenakan skorsing aktif hingga 15 Desember 2026 terkait kerusakan ringan aset.', 'Sanksi', 0, '2026-12-09 03:47:38'),
(12, 11, 'Pengajuan Peminjaman Ditolak', 'Booking BKG-2026-020 ditolak karena kegiatan di luar jam operasional gedung.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(13, 7, 'Peminjaman Sedang Berlangsung', 'Aset untuk BKG-2026-013 telah diserahterimakan. Harap kembalikan tepat waktu.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(14, 5, 'Peminjaman Sedang Berlangsung', 'Kunci Lab B101 dan presenter untuk BKG-2026-014 telah diserahkan.', 'Peminjaman', 0, '2026-12-09 03:47:38'),
(15, 8, 'Peminjaman Sedang Berlangsung', 'Proyektor Epson #2 untuk BKG-2026-015 telah diserahterimakan.', 'Peminjaman', 0, '2026-12-09 03:47:38'),
(16, 9, 'Pengajuan Peminjaman Disetujui', 'Booking BKG-2026-016 untuk Seminar Keamanan Data telah disetujui.', 'Peminjaman', 0, '2026-12-09 03:47:38'),
(17, 6, 'Pengajuan Peminjaman Disetujui', 'Booking BKG-2026-017 untuk Sidang Akhir telah disetujui.', 'Peminjaman', 0, '2026-12-09 03:47:38'),
(18, 3, 'Laporan Kerusakan Baru', 'Laporan RSK-2026-001 pada fasilitas AC Lab B101 sedang dalam proses servis vendor.', 'Kerusakan', 1, '2026-12-09 03:47:38'),
(19, 1, 'Pengajuan Baru Menunggu Verifikasi', 'Booking BKG-2026-018 dari Tari Wulandari menunggu verifikasi dokumen.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(20, 1, 'Pengajuan Baru Menunggu Verifikasi', 'Booking BKG-2026-019 dari Rizky Maulana menunggu verifikasi dokumen.', 'Peminjaman', 1, '2026-12-09 03:47:38'),
(21, 12, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-019 (Workshop Cloud Computing & Docker) kini berstatus Disetujui.', 'Peminjaman', 0, '2026-12-09 04:13:02'),
(22, 10, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-018 (Rapat Koordinasi Panitia Wisuda) kini berstatus Disetujui.', 'Peminjaman', 0, '2026-12-09 04:13:07'),
(23, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-013 (Simulasi Lomba Jaringan Nasional) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-09 04:13:14'),
(24, 9, 'Update Tiket TIK-2026-017: Diproses', 'Petugas menanggapi tiket Anda: oke', 'Pengaduan', 0, '2026-12-09 04:14:17'),
(25, 9, 'Update Tiket TIK-2026-017: Selesai', 'Petugas menanggapi tiket Anda: udah selesai ya', 'Pengaduan', 0, '2026-12-09 04:14:36'),
(26, 9, 'Update Tiket TIK-2026-017: Selesai', 'Petugas menanggapi tiket Anda: udah selesai ya', 'Pengaduan', 0, '2026-12-09 04:15:13'),
(27, 9, 'Update Tiket TIK-2026-017: Selesai', 'Petugas menanggapi tiket Anda: udah selesai ya', 'Pengaduan', 0, '2026-12-09 04:17:05'),
(28, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-021 (Almanapi) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-14 06:52:26'),
(29, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-021 (Almanapi) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-14 06:53:19'),
(30, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-021 (Almanapi) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-14 06:55:05'),
(31, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-021 (Almanapi) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-14 06:55:15'),
(32, 9, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-016 (Seminar Keamanan Data & Privasi) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-14 06:55:24'),
(33, 6, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-017 (Sidang Akhir Mahasiswa Bimbingan) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-14 06:55:27'),
(34, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-022 (GEMASTIK 2027) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-14 07:25:23'),
(35, 15, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-022 (GEMASTIK 2027) kini berstatus Disetujui.', 'Peminjaman', 0, '2026-12-14 07:27:25'),
(36, 15, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-022 (GEMASTIK 2027) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-14 07:27:28'),
(37, 10, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-018 (Rapat Koordinasi Panitia Wisuda) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-14 07:35:04'),
(38, 12, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-019 (Workshop Cloud Computing & Docker) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-14 07:35:05'),
(39, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-023 (Responsi) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-14 08:22:05'),
(40, 15, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-023 (Responsi) kini berstatus Disetujui.', 'Peminjaman', 0, '2026-12-14 08:22:36'),
(41, 15, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-023 (Responsi) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-14 08:22:37'),
(42, 12, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-019 (Workshop Cloud Computing & Docker) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-15 05:43:46'),
(43, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-024 (Coba) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-15 05:45:38'),
(44, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-024 (Coba) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-15 05:45:49'),
(45, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-025 (Rapat Koordinasi Asisten Lab) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-15 06:19:07'),
(46, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-025 (Rapat Koordinasi Asisten Lab) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-15 06:19:07'),
(47, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-025 (Rapat Koordinasi Asisten Lab) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-15 06:19:07'),
(48, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-024 (Coba) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-15 08:42:41'),
(49, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-20261215-586C (Kelas Struktur Data) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-15 10:54:01'),
(50, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-20261215-586C (Kelas Struktur Data) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-15 10:54:14'),
(51, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-20261215-23CB (iyah) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-15 10:59:46'),
(52, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-20261215-23CB (iyah) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-15 10:59:52'),
(53, 3, 'Tiket Pengaduan Baru', 'Tiket TIK-2026-021: Tong Sampah Pabalatak (Prioritas: Normal)', 'Pengaduan', 0, '2026-12-15 11:01:37'),
(54, 1, 'Pengajuan Baru: BKG-20261215-CDDB', 'Andi Saputra mengajukan peminjaman \"lagi\" [Barang: Wireless Presenter & Laser Pointer (INV-LSR-2025-002)] untuk jadwal 15 Dec 2026 18:52 s/d 15 Dec 2026 19:52.', 'Peminjaman', 1, '2026-12-15 11:52:53'),
(55, 2, 'Pengajuan Baru: BKG-20261215-CDDB', 'Andi Saputra mengajukan peminjaman \"lagi\" [Barang: Wireless Presenter & Laser Pointer (INV-LSR-2025-002)] untuk jadwal 15 Dec 2026 18:52 s/d 15 Dec 2026 19:52.', 'Peminjaman', 1, '2026-12-15 11:52:53'),
(56, 3, 'Pengajuan Baru: BKG-20261215-CDDB', 'Andi Saputra mengajukan peminjaman \"lagi\" [Barang: Wireless Presenter & Laser Pointer (INV-LSR-2025-002)] untuk jadwal 15 Dec 2026 18:52 s/d 15 Dec 2026 19:52.', 'Peminjaman', 0, '2026-12-15 11:52:53'),
(57, 4, 'Pengajuan Baru: BKG-20261215-CDDB', 'Andi Saputra mengajukan peminjaman \"lagi\" [Barang: Wireless Presenter & Laser Pointer (INV-LSR-2025-002)] untuk jadwal 15 Dec 2026 18:52 s/d 15 Dec 2026 19:52.', 'Peminjaman', 0, '2026-12-15 11:52:53'),
(58, 17, 'Pengajuan Baru: BKG-20261215-CDDB', 'Andi Saputra mengajukan peminjaman \"lagi\" [Barang: Wireless Presenter & Laser Pointer (INV-LSR-2025-002)] untuk jadwal 15 Dec 2026 18:52 s/d 15 Dec 2026 19:52.', 'Peminjaman', 1, '2026-12-15 11:52:53'),
(61, 5, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-014 (Praktikum Tambahan Pemrograman Web) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-15 11:53:49'),
(62, 8, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-015 (Pameran Karya Proyek Perangkat Lunak) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-15 11:53:52'),
(63, 9, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-016 (Seminar Keamanan Data & Privasi) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-15 11:53:54'),
(64, 6, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-017 (Sidang Akhir Mahasiswa Bimbingan) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-15 11:53:56'),
(65, 10, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-018 (Rapat Koordinasi Panitia Wisuda) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-15 11:53:58'),
(66, 15, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-022 (GEMASTIK 2027) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-15 11:53:59'),
(67, 15, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-023 (Responsi) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-15 11:54:00'),
(68, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-20261215-586C (Kelas Struktur Data) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-15 11:54:01'),
(69, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-20261215-23CB (iyah) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-15 11:54:03'),
(70, 2, 'Lolos Tahap 1: BKG-20261215-CDDB', 'Pengajuan BKG-20261215-CDDB (\"lagi\") telah lolos verifikasi Tahap 1 dan menunggu persetujuan final.', 'Peminjaman', 1, '2026-12-15 11:54:08'),
(71, 3, 'Lolos Tahap 1: BKG-20261215-CDDB', 'Pengajuan BKG-20261215-CDDB (\"lagi\") telah lolos verifikasi Tahap 1 dan menunggu persetujuan final.', 'Peminjaman', 0, '2026-12-15 11:54:08'),
(72, 4, 'Lolos Tahap 1: BKG-20261215-CDDB', 'Pengajuan BKG-20261215-CDDB (\"lagi\") telah lolos verifikasi Tahap 1 dan menunggu persetujuan final.', 'Peminjaman', 0, '2026-12-15 11:54:08'),
(73, 17, 'Lolos Tahap 1: BKG-20261215-CDDB', 'Pengajuan BKG-20261215-CDDB (\"lagi\") telah lolos verifikasi Tahap 1 dan menunggu persetujuan final.', 'Peminjaman', 1, '2026-12-15 11:54:08'),
(77, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-20261215-CDDB (lagi) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-15 11:54:11'),
(78, 1, 'Pengajuan Baru: BKG-20261215-615E', 'Andi Saputra mengajukan peminjaman \"Sistem Basis Data\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 18:55 s/d 15 Dec 2026 19:55.', 'Peminjaman', 1, '2026-12-15 11:55:16'),
(79, 2, 'Pengajuan Baru: BKG-20261215-615E', 'Andi Saputra mengajukan peminjaman \"Sistem Basis Data\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 18:55 s/d 15 Dec 2026 19:55.', 'Peminjaman', 1, '2026-12-15 11:55:16'),
(80, 3, 'Pengajuan Baru: BKG-20261215-615E', 'Andi Saputra mengajukan peminjaman \"Sistem Basis Data\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 18:55 s/d 15 Dec 2026 19:55.', 'Peminjaman', 0, '2026-12-15 11:55:16'),
(81, 4, 'Pengajuan Baru: BKG-20261215-615E', 'Andi Saputra mengajukan peminjaman \"Sistem Basis Data\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 18:55 s/d 15 Dec 2026 19:55.', 'Peminjaman', 0, '2026-12-15 11:55:16'),
(82, 17, 'Pengajuan Baru: BKG-20261215-615E', 'Andi Saputra mengajukan peminjaman \"Sistem Basis Data\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 18:55 s/d 15 Dec 2026 19:55.', 'Peminjaman', 1, '2026-12-15 11:55:16'),
(85, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-20261215-615E (Sistem Basis Data) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-15 11:55:39'),
(86, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-20261215-615E (Sistem Basis Data) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-15 11:55:58'),
(87, 1, 'Pengajuan Baru: BKG-20261215-3630', 'Andi Saputra mengajukan peminjaman \"Pemrograman Internet\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 20:00 s/d 15 Dec 2026 22:00.', 'Peminjaman', 1, '2026-12-15 11:57:07'),
(88, 2, 'Pengajuan Baru: BKG-20261215-3630', 'Andi Saputra mengajukan peminjaman \"Pemrograman Internet\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 20:00 s/d 15 Dec 2026 22:00.', 'Peminjaman', 1, '2026-12-15 11:57:07'),
(89, 3, 'Pengajuan Baru: BKG-20261215-3630', 'Andi Saputra mengajukan peminjaman \"Pemrograman Internet\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 20:00 s/d 15 Dec 2026 22:00.', 'Peminjaman', 0, '2026-12-15 11:57:07'),
(90, 4, 'Pengajuan Baru: BKG-20261215-3630', 'Andi Saputra mengajukan peminjaman \"Pemrograman Internet\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 20:00 s/d 15 Dec 2026 22:00.', 'Peminjaman', 0, '2026-12-15 11:57:07'),
(91, 17, 'Pengajuan Baru: BKG-20261215-3630', 'Andi Saputra mengajukan peminjaman \"Pemrograman Internet\" [Ruang: LAB-B101 - Lab Pemrograman & Basis Data] untuk jadwal 15 Dec 2026 20:00 s/d 15 Dec 2026 22:00.', 'Peminjaman', 1, '2026-12-15 11:57:07'),
(94, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-20261215-3630 (Pemrograman Internet) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-15 11:57:29'),
(95, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-20261215-3630 (Pemrograman Internet) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-15 11:57:57'),
(96, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-20261215-3630 (Pemrograman Internet) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-15 11:58:19'),
(97, 1, 'Pengajuan Baru: BKG-20261215-D0BE', 'Andi Saputra mengajukan peminjaman \"Kalkulus\" [Ruang: R-A101 - Ruang Kuliah Teori A101] untuk jadwal 16 Dec 2026 08:00 s/d 16 Dec 2026 11:00.', 'Peminjaman', 1, '2026-12-15 11:59:39'),
(98, 2, 'Pengajuan Baru: BKG-20261215-D0BE', 'Andi Saputra mengajukan peminjaman \"Kalkulus\" [Ruang: R-A101 - Ruang Kuliah Teori A101] untuk jadwal 16 Dec 2026 08:00 s/d 16 Dec 2026 11:00.', 'Peminjaman', 1, '2026-12-15 11:59:39'),
(99, 3, 'Pengajuan Baru: BKG-20261215-D0BE', 'Andi Saputra mengajukan peminjaman \"Kalkulus\" [Ruang: R-A101 - Ruang Kuliah Teori A101] untuk jadwal 16 Dec 2026 08:00 s/d 16 Dec 2026 11:00.', 'Peminjaman', 0, '2026-12-15 11:59:39'),
(100, 4, 'Pengajuan Baru: BKG-20261215-D0BE', 'Andi Saputra mengajukan peminjaman \"Kalkulus\" [Ruang: R-A101 - Ruang Kuliah Teori A101] untuk jadwal 16 Dec 2026 08:00 s/d 16 Dec 2026 11:00.', 'Peminjaman', 0, '2026-12-15 11:59:39'),
(101, 17, 'Pengajuan Baru: BKG-20261215-D0BE', 'Andi Saputra mengajukan peminjaman \"Kalkulus\" [Ruang: R-A101 - Ruang Kuliah Teori A101] untuk jadwal 16 Dec 2026 08:00 s/d 16 Dec 2026 11:00.', 'Peminjaman', 1, '2026-12-15 11:59:39'),
(104, 7, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-20261215-D0BE (Kalkulus) kini berstatus Disetujui.', 'Peminjaman', 0, '2026-12-15 12:00:25'),
(105, 1, 'Pengajuan Baru: BKG-20261215-B396', 'Azka Ramadhan mengajukan peminjaman \"Screening Film Multimedia\" [Ruang: LAB-B301 - Lab Multimedia & Internet of Things] untuk jadwal 22 Dec 2026 07:00 s/d 22 Dec 2026 10:20.', 'Peminjaman', 1, '2026-12-15 12:13:50'),
(106, 2, 'Pengajuan Baru: BKG-20261215-B396', 'Azka Ramadhan mengajukan peminjaman \"Screening Film Multimedia\" [Ruang: LAB-B301 - Lab Multimedia & Internet of Things] untuk jadwal 22 Dec 2026 07:00 s/d 22 Dec 2026 10:20.', 'Peminjaman', 1, '2026-12-15 12:13:50'),
(107, 3, 'Pengajuan Baru: BKG-20261215-B396', 'Azka Ramadhan mengajukan peminjaman \"Screening Film Multimedia\" [Ruang: LAB-B301 - Lab Multimedia & Internet of Things] untuk jadwal 22 Dec 2026 07:00 s/d 22 Dec 2026 10:20.', 'Peminjaman', 0, '2026-12-15 12:13:50'),
(108, 4, 'Pengajuan Baru: BKG-20261215-B396', 'Azka Ramadhan mengajukan peminjaman \"Screening Film Multimedia\" [Ruang: LAB-B301 - Lab Multimedia & Internet of Things] untuk jadwal 22 Dec 2026 07:00 s/d 22 Dec 2026 10:20.', 'Peminjaman', 0, '2026-12-15 12:13:50'),
(109, 17, 'Pengajuan Baru: BKG-20261215-B396', 'Azka Ramadhan mengajukan peminjaman \"Screening Film Multimedia\" [Ruang: LAB-B301 - Lab Multimedia & Internet of Things] untuk jadwal 22 Dec 2026 07:00 s/d 22 Dec 2026 10:20.', 'Peminjaman', 1, '2026-12-15 12:13:50'),
(112, 3, 'Tiket Pengaduan Baru', 'Tiket TIK-2026-022: Wi-Fi ngeleg (Prioritas: Tinggi)', 'Pengaduan', 0, '2026-12-15 12:14:41'),
(113, 14, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-20261215-B396 (Screening Film Multimedia) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-15 12:15:37'),
(114, 14, 'Update Tiket TIK-2026-022: Selesai', 'Petugas menanggapi tiket Anda: sudah selesai ya', 'Pengaduan', 1, '2026-12-15 12:16:21'),
(115, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-033 (Seminar Pendidikan Agama Islam) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 11:35:00'),
(116, 14, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-033 (Seminar Pendidikan Agama Islam) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-16 11:36:15'),
(117, 14, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-033 (Seminar Pendidikan Agama Islam) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-16 11:37:14'),
(118, 14, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-033 (Seminar Pendidikan Agama Islam) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-16 11:37:23'),
(119, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-034 (Evaluasi BEM Kemakom 2026) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 11:39:01'),
(120, 3, 'Tiket Pengaduan Baru', 'Tiket TIK-2026-023: Kursi Patah (Prioritas: Normal)', 'Pengaduan', 0, '2026-12-16 11:40:18'),
(121, 3, 'Tiket Pengaduan Baru', 'Tiket TIK-2026-024: Kursi Patah (Prioritas: Normal)', 'Pengaduan', 0, '2026-12-16 11:43:56'),
(122, 3, 'Tiket Pengaduan Baru', 'Tiket TIK-2026-025: Kursi goyang (Prioritas: Normal)', 'Pengaduan', 0, '2026-12-16 12:09:13'),
(123, 3, 'Tiket Pengaduan Baru', 'Tiket TIK-2026-026: Kursi goyang dumang (Prioritas: Normal)', 'Pengaduan', 0, '2026-12-16 12:18:10'),
(124, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-035 (iyah) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 14:13:16'),
(125, 14, 'Status Peminjaman: Ditolak', 'Pengajuan BKG-2026-035 (iyah) kini berstatus Ditolak.', 'Peminjaman', 1, '2026-12-16 14:13:33'),
(126, 14, 'Status Peminjaman: Ditolak', 'Pengajuan BKG-2026-034 (Evaluasi BEM Kemakom 2026) kini berstatus Ditolak.', 'Peminjaman', 1, '2026-12-16 14:13:38'),
(127, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-036 (Inaugurasi: Santara 2025) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 14:31:28'),
(128, 18, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-036 (Inaugurasi: Santara 2025) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-16 14:32:19'),
(129, 18, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-036 (Inaugurasi: Santara 2025) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-16 14:33:01'),
(130, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-20261215-615E (Sistem Basis Data) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-16 14:34:01'),
(131, 18, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-036 (Inaugurasi: Santara 2025) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-16 14:34:05'),
(132, 18, 'Pemberitahuan Sanksi Peminjaman', 'Tercatat pelanggaran (Keterlambatan Pengembalian Aset (< 24 Jam)) pada booking BKG-2026-036. Akun dikenakan skorsing hingga 23 Dec 2026. Kewajiban ganti rugi: Rp 5.000.', 'Sanksi', 1, '2026-12-16 14:34:54'),
(133, 14, 'Update Tiket TIK-2026-026: Selesai', 'Petugas menanggapi tiket Anda: siap', 'Pengaduan', 1, '2026-12-16 14:38:16'),
(134, 3, 'Tiket Pengaduan Baru', 'Tiket TIK-2026-027: Lesan Kamera Rusak (Prioritas: Tinggi)', 'Pengaduan', 0, '2026-12-16 14:40:27'),
(135, 18, 'Update Tiket TIK-2026-027: Dieskalasi', 'Petugas menanggapi tiket Anda: kacaw', 'Pengaduan', 1, '2026-12-16 14:41:42'),
(136, 14, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-20261215-B396 (Screening Film Multimedia) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-16 16:53:02'),
(137, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-037 (coba laboran) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 16:55:12'),
(138, 14, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-037 (coba laboran) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-16 16:56:27'),
(139, 14, 'Status Peminjaman: Selesai', 'Pengajuan BKG-20261215-B396 (Screening Film Multimedia) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-16 16:56:36'),
(140, 14, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-037 (coba laboran) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-16 16:56:42'),
(141, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-20261215-D0BE (Kalkulus) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-16 16:56:43'),
(142, 7, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-20261215-CDDB (lagi) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-16 16:56:44'),
(143, 14, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-037 (coba laboran) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-16 16:56:44'),
(144, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-20261215-D0BE (Kalkulus) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-16 16:56:45'),
(145, 7, 'Status Peminjaman: Selesai', 'Pengajuan BKG-20261215-CDDB (lagi) kini berstatus Selesai.', 'Peminjaman', 0, '2026-12-16 16:56:45'),
(146, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-038 (coba lagi) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 16:58:59'),
(147, 1, 'Pengajuan Baru: BKG-2026-039', 'Azka Ramadhan mengajukan peminjaman \"cikan bor\" (17 Dec 2026 00:02 - 17 Dec 2026 03:02).', 'Peminjaman', 1, '2026-12-16 17:02:54'),
(148, 2, 'Pengajuan Baru: BKG-2026-039', 'Azka Ramadhan mengajukan peminjaman \"cikan bor\" (17 Dec 2026 00:02 - 17 Dec 2026 03:02).', 'Peminjaman', 0, '2026-12-16 17:02:54'),
(149, 3, 'Pengajuan Baru: BKG-2026-039', 'Azka Ramadhan mengajukan peminjaman \"cikan bor\" (17 Dec 2026 00:02 - 17 Dec 2026 03:02).', 'Peminjaman', 0, '2026-12-16 17:02:54'),
(150, 4, 'Pengajuan Baru: BKG-2026-039', 'Azka Ramadhan mengajukan peminjaman \"cikan bor\" (17 Dec 2026 00:02 - 17 Dec 2026 03:02).', 'Peminjaman', 0, '2026-12-16 17:02:54'),
(151, 17, 'Pengajuan Baru: BKG-2026-039', 'Azka Ramadhan mengajukan peminjaman \"cikan bor\" (17 Dec 2026 00:02 - 17 Dec 2026 03:02).', 'Peminjaman', 1, '2026-12-16 17:02:54'),
(154, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-039 (cikan bor) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 17:02:54'),
(155, 14, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-039 (cikan bor) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-16 17:03:44'),
(156, 14, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-038 (coba lagi) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-16 17:23:24'),
(157, 14, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-039 (cikan bor) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-16 17:23:25'),
(158, 14, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-038 (coba lagi) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-16 17:23:25'),
(159, 14, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-039 (cikan bor) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-16 17:23:26'),
(160, 14, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-038 (coba lagi) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-16 17:23:27'),
(161, 14, 'Update Tiket TIK-2026-025: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 1, '2026-12-16 17:23:48'),
(162, 14, 'Update Tiket TIK-2026-024: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 1, '2026-12-16 17:23:55'),
(163, 10, 'Update Tiket TIK-2026-011: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 0, '2026-12-16 17:24:24'),
(164, 8, 'Update Tiket TIK-2026-015: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 0, '2026-12-16 17:24:32'),
(165, 12, 'Update Tiket TIK-2026-019: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 0, '2026-12-16 17:24:36'),
(166, 14, 'Update Tiket TIK-2026-023: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 1, '2026-12-16 17:24:42'),
(167, 7, 'Update Tiket TIK-2026-021: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 0, '2026-12-16 17:24:47'),
(168, 10, 'Update Tiket TIK-2026-018: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 0, '2026-12-16 17:24:52'),
(169, 7, 'Update Tiket TIK-2026-020: Selesai', 'Petugas menanggapi tiket Anda: ya', 'Pengaduan', 0, '2026-12-16 17:25:00'),
(170, 1, 'Pengajuan Baru: BKG-2026-040', 'Azka Ramadhan mengajukan peminjaman \"tes bentrok\" (17 Dec 2026 00:36 - 17 Dec 2026 01:36).', 'Peminjaman', 1, '2026-12-16 17:36:56'),
(171, 2, 'Pengajuan Baru: BKG-2026-040', 'Azka Ramadhan mengajukan peminjaman \"tes bentrok\" (17 Dec 2026 00:36 - 17 Dec 2026 01:36).', 'Peminjaman', 0, '2026-12-16 17:36:56'),
(172, 3, 'Pengajuan Baru: BKG-2026-040', 'Azka Ramadhan mengajukan peminjaman \"tes bentrok\" (17 Dec 2026 00:36 - 17 Dec 2026 01:36).', 'Peminjaman', 0, '2026-12-16 17:36:56'),
(173, 4, 'Pengajuan Baru: BKG-2026-040', 'Azka Ramadhan mengajukan peminjaman \"tes bentrok\" (17 Dec 2026 00:36 - 17 Dec 2026 01:36).', 'Peminjaman', 0, '2026-12-16 17:36:56'),
(174, 17, 'Pengajuan Baru: BKG-2026-040', 'Azka Ramadhan mengajukan peminjaman \"tes bentrok\" (17 Dec 2026 00:36 - 17 Dec 2026 01:36).', 'Peminjaman', 0, '2026-12-16 17:36:56'),
(177, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-040 (tes bentrok) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 17:36:56'),
(178, 14, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-040 (tes bentrok) kini berstatus Disetujui.', 'Peminjaman', 1, '2026-12-16 17:37:17'),
(179, 14, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-040 (tes bentrok) kini berstatus Sedang Berlangsung.', 'Peminjaman', 1, '2026-12-16 17:48:16'),
(180, 14, 'Status Peminjaman: Selesai', 'Pengajuan BKG-2026-040 (tes bentrok) kini berstatus Selesai.', 'Peminjaman', 1, '2026-12-16 17:48:18'),
(181, 1, 'Pengajuan Baru: BKG-2026-041', 'Azka Ramadhan mengajukan peminjaman \"Multimedia\" (22 Dec 2026 07:00 - 22 Dec 2026 10:20).', 'Peminjaman', 1, '2026-12-16 18:18:27'),
(182, 2, 'Pengajuan Baru: BKG-2026-041', 'Azka Ramadhan mengajukan peminjaman \"Multimedia\" (22 Dec 2026 07:00 - 22 Dec 2026 10:20).', 'Peminjaman', 0, '2026-12-16 18:18:27'),
(183, 22, 'Pengajuan Baru: BKG-2026-041', 'Azka Ramadhan mengajukan peminjaman \"Multimedia\" (22 Dec 2026 07:00 - 22 Dec 2026 10:20).', 'Peminjaman', 0, '2026-12-16 18:18:27'),
(184, 3, 'Pengajuan Baru: BKG-2026-041', 'Azka Ramadhan mengajukan peminjaman \"Multimedia\" (22 Dec 2026 07:00 - 22 Dec 2026 10:20).', 'Peminjaman', 0, '2026-12-16 18:18:27'),
(185, 4, 'Pengajuan Baru: BKG-2026-041', 'Azka Ramadhan mengajukan peminjaman \"Multimedia\" (22 Dec 2026 07:00 - 22 Dec 2026 10:20).', 'Peminjaman', 0, '2026-12-16 18:18:27'),
(186, 17, 'Pengajuan Baru: BKG-2026-041', 'Azka Ramadhan mengajukan peminjaman \"Multimedia\" (22 Dec 2026 07:00 - 22 Dec 2026 10:20).', 'Peminjaman', 0, '2026-12-16 18:18:27'),
(188, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-041 (Multimedia) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 18:18:27'),
(189, 1, 'Pengajuan Baru: BKG-2026-042', 'Azka Ramadhan mengajukan peminjaman \"Pemrograman Internet\" (21 Dec 2026 13:00 - 21 Dec 2026 16:20).', 'Peminjaman', 1, '2026-12-16 18:19:48'),
(190, 2, 'Pengajuan Baru: BKG-2026-042', 'Azka Ramadhan mengajukan peminjaman \"Pemrograman Internet\" (21 Dec 2026 13:00 - 21 Dec 2026 16:20).', 'Peminjaman', 0, '2026-12-16 18:19:48'),
(191, 22, 'Pengajuan Baru: BKG-2026-042', 'Azka Ramadhan mengajukan peminjaman \"Pemrograman Internet\" (21 Dec 2026 13:00 - 21 Dec 2026 16:20).', 'Peminjaman', 0, '2026-12-16 18:19:48'),
(192, 3, 'Pengajuan Baru: BKG-2026-042', 'Azka Ramadhan mengajukan peminjaman \"Pemrograman Internet\" (21 Dec 2026 13:00 - 21 Dec 2026 16:20).', 'Peminjaman', 0, '2026-12-16 18:19:48'),
(193, 4, 'Pengajuan Baru: BKG-2026-042', 'Azka Ramadhan mengajukan peminjaman \"Pemrograman Internet\" (21 Dec 2026 13:00 - 21 Dec 2026 16:20).', 'Peminjaman', 0, '2026-12-16 18:19:48'),
(194, 17, 'Pengajuan Baru: BKG-2026-042', 'Azka Ramadhan mengajukan peminjaman \"Pemrograman Internet\" (21 Dec 2026 13:00 - 21 Dec 2026 16:20).', 'Peminjaman', 0, '2026-12-16 18:19:48'),
(196, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-042 (Pemrograman Internet) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 18:19:48'),
(197, 1, 'Pengajuan Baru: BKG-2026-043', 'Azka Ramadhan mengajukan peminjaman \"Rapat Divisi BEM Kemakom 26/27\" (20 Dec 2026 10:20 - 20 Dec 2026 13:20).', 'Peminjaman', 1, '2026-12-16 18:22:22'),
(198, 2, 'Pengajuan Baru: BKG-2026-043', 'Azka Ramadhan mengajukan peminjaman \"Rapat Divisi BEM Kemakom 26/27\" (20 Dec 2026 10:20 - 20 Dec 2026 13:20).', 'Peminjaman', 0, '2026-12-16 18:22:22'),
(199, 22, 'Pengajuan Baru: BKG-2026-043', 'Azka Ramadhan mengajukan peminjaman \"Rapat Divisi BEM Kemakom 26/27\" (20 Dec 2026 10:20 - 20 Dec 2026 13:20).', 'Peminjaman', 0, '2026-12-16 18:22:22'),
(200, 3, 'Pengajuan Baru: BKG-2026-043', 'Azka Ramadhan mengajukan peminjaman \"Rapat Divisi BEM Kemakom 26/27\" (20 Dec 2026 10:20 - 20 Dec 2026 13:20).', 'Peminjaman', 0, '2026-12-16 18:22:22'),
(201, 4, 'Pengajuan Baru: BKG-2026-043', 'Azka Ramadhan mengajukan peminjaman \"Rapat Divisi BEM Kemakom 26/27\" (20 Dec 2026 10:20 - 20 Dec 2026 13:20).', 'Peminjaman', 0, '2026-12-16 18:22:22'),
(202, 17, 'Pengajuan Baru: BKG-2026-043', 'Azka Ramadhan mengajukan peminjaman \"Rapat Divisi BEM Kemakom 26/27\" (20 Dec 2026 10:20 - 20 Dec 2026 13:20).', 'Peminjaman', 0, '2026-12-16 18:22:22'),
(204, 1, 'Pengajuan Peminjaman Baru', 'Pengajuan BKG-2026-043 (Rapat Divisi BEM Kemakom 26/27) menunggu verifikasi.', 'Peminjaman', 1, '2026-12-16 18:22:22'),
(205, 14, 'Status Peminjaman: Dibatalkan', 'Pengajuan BKG-2026-041 (Multimedia) kini berstatus Dibatalkan.', 'Peminjaman', 1, '2026-12-16 18:32:40'),
(206, 14, 'Status Peminjaman: Disetujui', 'Pengajuan BKG-2026-043 (Rapat Divisi BEM Kemakom 26/27) kini berstatus Disetujui.', 'Peminjaman', 0, '2026-12-17 01:00:50'),
(207, 14, 'Status Peminjaman: Sedang Berlangsung', 'Pengajuan BKG-2026-043 (Rapat Divisi BEM Kemakom 26/27) kini berstatus Sedang Berlangsung.', 'Peminjaman', 0, '2026-12-17 01:01:01');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int NOT NULL,
  `kode_booking` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_peminjam` int NOT NULL,
  `id_jenis_kegiatan` int NOT NULL,
  `judul_kegiatan` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_mulai` datetime NOT NULL,
  `waktu_selesai` datetime NOT NULL,
  `status_peminjaman` enum('Menunggu Verifikasi','Disetujui','Ditolak','Sedang Berlangsung','Selesai','Dibatalkan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu Verifikasi',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `kode_booking`, `id_peminjam`, `id_jenis_kegiatan`, `judul_kegiatan`, `waktu_mulai`, `waktu_selesai`, `status_peminjaman`, `created_at`) VALUES
(1, 'BKG-2026-001', 7, 2, 'Workshop UI/UX HMJ Informatika', '2026-11-02 08:00:00', '2026-11-02 15:00:00', 'Selesai', '2026-12-09 03:45:49'),
(2, 'BKG-2026-002', 8, 3, 'Rapat Kerja Kepanitiaan Dies Natalis', '2026-11-04 15:30:00', '2026-11-04 18:00:00', 'Selesai', '2026-12-09 03:45:49'),
(3, 'BKG-2026-003', 5, 1, 'Kuliah Pengganti Basis Data Lanjut', '2026-11-05 09:00:00', '2026-11-05 11:30:00', 'Selesai', '2026-12-09 03:45:49'),
(4, 'BKG-2026-004', 9, 4, 'Latihan Tim Gemastik Divisi Keamanan Siber', '2026-11-07 13:00:00', '2026-11-07 17:00:00', 'Selesai', '2026-12-09 03:45:49'),
(5, 'BKG-2026-005', 10, 2, 'Seminar Nasional Kecerdasan Buatan', '2026-11-10 08:00:00', '2026-11-10 16:00:00', 'Selesai', '2026-12-09 03:45:49'),
(6, 'BKG-2026-006', 6, 5, 'Ujian Proposal Skripsi Gelombang 1', '2026-11-12 08:30:00', '2026-11-12 14:00:00', 'Selesai', '2026-12-09 03:45:49'),
(7, 'BKG-2026-007', 11, 3, 'Rapat Evaluasi Program Kerja Himpunan', '2026-11-14 16:00:00', '2026-11-14 19:00:00', 'Selesai', '2026-12-09 03:45:49'),
(8, 'BKG-2026-008', 12, 4, 'Bootcamp Pengembangan Web Fullstack', '2026-11-17 09:00:00', '2026-11-17 16:00:00', 'Selesai', '2026-12-09 03:45:49'),
(9, 'BKG-2026-009', 7, 1, 'Responsi Praktikum Algoritma Pemrograman', '2026-11-19 13:00:00', '2026-11-19 15:30:00', 'Selesai', '2026-12-09 03:45:49'),
(10, 'BKG-2026-010', 8, 2, 'Talkshow Karir Alumni Informatika', '2026-11-22 09:00:00', '2026-11-22 13:00:00', 'Selesai', '2026-12-09 03:45:49'),
(11, 'BKG-2026-011', 9, 3, 'Musyawarah Besar Mahasiswa Prodi', '2026-11-25 08:00:00', '2026-11-25 17:00:00', 'Selesai', '2026-12-09 03:45:49'),
(12, 'BKG-2026-012', 10, 4, 'Pelatihan Internet of Things Dasar', '2026-11-28 09:00:00', '2026-11-28 15:00:00', 'Selesai', '2026-12-09 03:45:49'),
(13, 'BKG-2026-013', 7, 4, 'Simulasi Lomba Jaringan Nasional', '2026-12-09 08:00:00', '2026-12-09 17:00:00', 'Selesai', '2026-12-09 03:45:49'),
(14, 'BKG-2026-014', 5, 1, 'Praktikum Tambahan Pemrograman Web', '2026-12-09 09:00:00', '2026-12-09 12:00:00', 'Selesai', '2026-12-09 03:45:49'),
(15, 'BKG-2026-015', 8, 2, 'Pameran Karya Proyek Perangkat Lunak', '2026-12-09 08:30:00', '2026-12-09 16:00:00', 'Selesai', '2026-12-09 03:45:49'),
(16, 'BKG-2026-016', 9, 2, 'Seminar Keamanan Data & Privasi', '2026-12-12 08:00:00', '2026-12-12 13:00:00', 'Selesai', '2026-12-09 03:45:49'),
(17, 'BKG-2026-017', 6, 5, 'Sidang Akhir Mahasiswa Bimbingan', '2026-12-14 09:00:00', '2026-12-14 15:00:00', 'Selesai', '2026-12-09 03:45:49'),
(18, 'BKG-2026-018', 10, 3, 'Rapat Koordinasi Panitia Wisuda', '2026-12-16 15:00:00', '2026-12-16 17:30:00', 'Selesai', '2026-12-09 03:45:49'),
(19, 'BKG-2026-019', 12, 4, 'Workshop Cloud Computing & Docker', '2026-12-18 09:00:00', '2026-12-18 15:00:00', 'Selesai', '2026-12-09 03:45:49'),
(20, 'BKG-2026-020', 11, 3, 'Nonton Bareng & Gathering Anggota', '2026-12-05 18:00:00', '2026-12-05 22:00:00', 'Ditolak', '2026-12-09 03:45:49'),
(21, 'BKG-2026-021', 7, 1, 'Almanapi', '2026-12-14 13:51:00', '2026-12-14 15:51:00', 'Selesai', '2026-12-14 06:52:26'),
(22, 'BKG-2026-022', 15, 4, 'GEMASTIK 2027', '2026-12-14 14:24:00', '2026-12-14 16:24:00', 'Selesai', '2026-12-14 07:25:23'),
(23, 'BKG-2026-023', 15, 1, 'Responsi', '2026-12-14 15:21:00', '2026-12-14 21:21:00', 'Selesai', '2026-12-14 08:22:05'),
(24, 'BKG-2026-024', 7, 1, 'Coba', '2026-12-15 12:40:00', '2026-12-15 13:40:00', 'Selesai', '2026-12-15 05:40:45'),
(25, 'BKG-2026-025', 7, 1, 'Rapat Koordinasi Asisten Lab', '2026-12-20 09:00:00', '2026-12-20 11:00:00', 'Selesai', '2026-12-15 06:18:52'),
(26, 'BKG-20261215-586C', 7, 1, 'Kelas Struktur Data', '2026-12-15 17:52:00', '2026-12-15 17:54:00', 'Selesai', '2026-12-15 10:52:57'),
(27, 'BKG-20261215-23CB', 7, 1, 'iyah', '2026-12-15 17:56:00', '2026-12-15 21:56:00', 'Selesai', '2026-12-15 10:56:18'),
(28, 'BKG-20261215-CDDB', 7, 1, 'lagi', '2026-12-15 18:52:00', '2026-12-15 19:52:00', 'Selesai', '2026-12-15 11:52:53'),
(29, 'BKG-20261215-615E', 7, 1, 'Sistem Basis Data', '2026-12-15 18:55:00', '2026-12-15 19:55:00', 'Selesai', '2026-12-15 11:55:16'),
(30, 'BKG-20261215-3630', 7, 1, 'Pemrograman Internet', '2026-12-15 20:00:00', '2026-12-15 22:00:00', 'Selesai', '2026-12-15 11:57:07'),
(31, 'BKG-20261215-D0BE', 7, 1, 'Kalkulus', '2026-12-16 08:00:00', '2026-12-16 11:00:00', 'Selesai', '2026-12-15 11:59:39'),
(32, 'BKG-20261215-B396', 14, 1, 'Screening Film Multimedia', '2026-12-22 07:00:00', '2026-12-22 10:20:00', 'Selesai', '2026-12-15 12:13:50'),
(33, 'BKG-2026-033', 14, 1, 'Seminar Pendidikan Agama Islam', '2026-12-17 15:30:00', '2026-12-17 17:20:00', 'Selesai', '2026-12-16 11:35:00'),
(34, 'BKG-2026-034', 14, 1, 'Evaluasi BEM Kemakom 2026', '2026-12-16 18:37:00', '2026-12-16 19:37:00', 'Ditolak', '2026-12-16 11:39:01'),
(35, 'BKG-2026-035', 14, 1, 'iyah', '2026-12-16 21:13:00', '2026-12-16 23:13:00', 'Ditolak', '2026-12-16 14:13:16'),
(36, 'BKG-2026-036', 18, 1, 'Inaugurasi: Santara 2025', '2026-12-16 21:30:00', '2026-12-16 22:30:00', 'Selesai', '2026-12-16 14:31:28'),
(37, 'BKG-2026-037', 14, 1, 'coba laboran', '2026-12-16 23:54:00', '2026-12-17 23:54:00', 'Selesai', '2026-12-16 16:55:12'),
(38, 'BKG-2026-038', 14, 1, 'coba lagi', '2026-12-16 23:58:00', '2026-12-17 03:58:00', 'Selesai', '2026-12-16 16:58:59'),
(39, 'BKG-2026-039', 14, 1, 'cikan bor', '2026-12-17 00:02:00', '2026-12-17 03:02:00', 'Selesai', '2026-12-16 17:02:54'),
(40, 'BKG-2026-040', 14, 1, 'tes bentrok', '2026-12-17 00:36:00', '2026-12-17 01:36:00', 'Selesai', '2026-12-16 17:36:56'),
(41, 'BKG-2026-041', 14, 1, 'Multimedia', '2026-12-22 07:00:00', '2026-12-22 10:20:00', 'Dibatalkan', '2026-12-16 18:18:27'),
(42, 'BKG-2026-042', 14, 1, 'Pemrograman Internet', '2026-12-21 13:00:00', '2026-12-21 16:20:00', 'Menunggu Verifikasi', '2026-12-16 18:19:48'),
(43, 'BKG-2026-043', 14, 3, 'Rapat Divisi BEM Kemakom 26/27', '2026-12-20 10:20:00', '2026-12-20 13:20:00', 'Sedang Berlangsung', '2026-12-16 18:22:22');

--
-- Triggers `peminjaman`
--
DELIMITER $$
CREATE TRIGGER `trg_after_insert_peminjaman_notif_admin` AFTER INSERT ON `peminjaman` FOR EACH ROW BEGIN
    DECLARE v_nama_peminjam VARCHAR(100);

    SELECT nama_lengkap INTO v_nama_peminjam
    FROM pengguna
    WHERE id_pengguna = NEW.id_peminjam
    LIMIT 1;

    INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
    SELECT DISTINCT
        pg.id_pengguna,
        CONCAT('Pengajuan Baru: ', NEW.kode_booking),
        CONCAT(
            COALESCE(v_nama_peminjam, 'Peminjam'),
            ' mengajukan peminjaman "', NEW.judul_kegiatan,
            '" (', DATE_FORMAT(NEW.waktu_mulai, '%d %b %Y %H:%i'),
            ' - ', DATE_FORMAT(NEW.waktu_selesai, '%d %b %Y %H:%i'), ').'
        ),
        'Peminjaman',
        0
    FROM pengguna pg
    JOIN pengguna_role pr ON pg.id_pengguna = pr.id_pengguna
    JOIN role r ON pr.id_role = r.id_role
    WHERE r.level_akses = 'Admin'
      AND pg.status_akun = 'Aktif';
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_after_update_status_peminjaman` AFTER UPDATE ON `peminjaman` FOR EACH ROW BEGIN
    IF OLD.status_peminjaman <> NEW.status_peminjaman THEN
        -- Kirim notifikasi otomatis ke peminjam
        INSERT INTO notifikasi (id_pengguna, judul, pesan, kategori_notif, is_read)
        VALUES (
            NEW.id_peminjam,
            CONCAT('Status Peminjaman: ', NEW.status_peminjaman),
            CONCAT('Pengajuan ', NEW.kode_booking, ' (', NEW.judul_kegiatan, ') kini berstatus ', NEW.status_peminjaman, '.'),
            'Peminjaman',
            FALSE
        );

        -- Jika mulai berlangsung, ubah status unit barang menjadi Dipinjam
        IF NEW.status_peminjaman = 'Sedang Berlangsung' THEN
            UPDATE unit_barang ub
            JOIN detail_pinjam_barang dpb ON ub.id_unit_barang = dpb.id_unit_barang
            SET ub.status_ketersediaan = 'Dipinjam'
            WHERE dpb.id_peminjaman = NEW.id_peminjaman;
        END IF;

        -- Jika selesai atau dibatalkan, kembalikan status unit barang menjadi Tersedia
        IF NEW.status_peminjaman IN ('Selesai', 'Dibatalkan') THEN
            UPDATE unit_barang ub
            JOIN detail_pinjam_barang dpb ON ub.id_unit_barang = dpb.id_unit_barang
            SET ub.status_ketersediaan = 'Tersedia'
            WHERE dpb.id_peminjaman = NEW.id_peminjaman
              AND ub.status_ketersediaan = 'Dipinjam';
        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `penanggung_jawab_unit`
--

CREATE TABLE `penanggung_jawab_unit` (
  `id_pj_unit` int NOT NULL,
  `id_pengguna` int NOT NULL,
  `id_unit` int NOT NULL,
  `jabatan_pic` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `periode_mulai` date NOT NULL,
  `periode_selesai` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penanggung_jawab_unit`
--

INSERT INTO `penanggung_jawab_unit` (`id_pj_unit`, `id_pengguna`, `id_unit`, `jabatan_pic`, `periode_mulai`, `periode_selesai`) VALUES
(1, 2, 1, 'Kepala Laboratorium Terpadu', '2025-01-01', NULL),
(2, 3, 1, 'Koordinator Laboran RPL', '2025-01-01', NULL),
(3, 4, 2, 'Koordinator Laboran Jaringan', '2025-01-01', NULL),
(4, 1, 4, 'Koordinator Sarpras Prodi', '2025-01-01', NULL),
(5, 3, 3, 'Penanggung Jawab Inventaris IoT', '2025-06-01', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengaduan`
--

CREATE TABLE `pengaduan` (
  `id_pengaduan` int NOT NULL,
  `nomor_tiket` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pelapor` int NOT NULL,
  `id_kategori_pengaduan` int NOT NULL,
  `judul_pengaduan` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isi_pengaduan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `prioritas` enum('Rendah','Normal','Tinggi','Darurat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Normal',
  `status_tiket` enum('Terbuka','Diproses','Dieskalasi','Selesai','Ditutup') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Terbuka',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaduan`
--

INSERT INTO `pengaduan` (`id_pengaduan`, `nomor_tiket`, `id_pelapor`, `id_kategori_pengaduan`, `judul_pengaduan`, `isi_pengaduan`, `prioritas`, `status_tiket`, `created_at`) VALUES
(1, 'TIK-2026-001', 7, 1, 'AC Lab B101 Meneteskan Air', 'Saat praktikum pagi, AC sebelah barat meneteskan air ke meja komputer nomor 4.', 'Tinggi', 'Dieskalasi', '2026-12-09 03:47:38'),
(2, 'TIK-2026-002', 8, 2, 'Wi-Fi di Ruang Rapat A202 Sering Putus', 'Koneksi Wi-Fi kampus di R-A202 tidak stabil saat dipakai presentasi online.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(3, 'TIK-2026-003', 5, 1, 'Kabel HDMI di Ruang A101 Longgar', 'Tampilan proyektor berkedip hijau karena ujung kabel HDMI sudah aus.', 'Tinggi', 'Selesai', '2026-12-09 03:47:38'),
(4, 'TIK-2026-004', 9, 3, 'Tas Proyektor #1 Tidak Ada Kabel Konverter VGA', 'Saat mengambil proyektor Epson #1, kabel konverter VGA tidak tersedia di tas.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(5, 'TIK-2026-005', 10, 4, 'Sampah Bekas Seminar di Aula Mini Belum Diangkut', 'Mohon bantuan kebersihan di AUD-D101 sebelum jadwal kuliah besok pagi.', 'Rendah', 'Ditutup', '2026-12-09 03:47:38'),
(6, 'TIK-2026-006', 6, 1, 'Lampu TL Bagian Belakang Ruang A101 Mati 2 Buah', 'Pencahayaan bagian belakang ruang kelas agak redup saat sore hari.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(7, 'TIK-2026-007', 12, 2, 'Port LAN Meja 12 Lab Jaringan Tidak Terdeteksi', 'Kabel UTP di meja 12 Lab B201 tidak menyala indikator link-nya.', 'Tinggi', 'Selesai', '2026-12-09 03:47:38'),
(8, 'TIK-2026-008', 7, 5, 'Mohon Percepatan Verifikasi Surat Izin Workshop', 'Surat izin kegiatan sudah diunggah sejak kemarin pagi untuk acara lusa.', 'Normal', 'Ditutup', '2026-12-09 03:47:38'),
(9, 'TIK-2026-009', 8, 1, 'Engsel Pintu Ruang Rapat A202 Berdecit Keras', 'Pintu masuk R-A202 berbunyi keras dan agak seret saat ditutup.', 'Rendah', 'Selesai', '2026-12-09 03:47:38'),
(10, 'TIK-2026-010', 9, 3, 'Baterai Cadangan Mic Wireless Lemah', 'Saat peminjaman PA Speaker, salah satu baterai cadangan sudah habis daya.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(11, 'TIK-2026-011', 10, 2, 'Kecepatan Download di Lab Multimedia Lambat', 'Saat praktikum mengunduh SDK Android, bandwidth terasa sangat terbatas.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(12, 'TIK-2026-012', 5, 1, 'Remote AC Ruang A101 Tidak Merespons', 'Tombol suhu pada remote AC di R-A101 tidak berfungsi meski baterai sudah diganti.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(13, 'TIK-2026-013', 12, 4, 'Spidol Papan Tulis di Lab B101 Habis Tinta', 'Tiga buah spidol di meja dosen sudah kering dan butuh isi ulang.', 'Rendah', 'Ditutup', '2026-12-09 03:47:38'),
(14, 'TIK-2026-014', 7, 2, 'IP Conflict pada PC Praktikum Lab RPL', 'Beberapa komputer klien mendapatkan IP statis yang bentrok.', 'Tinggi', 'Selesai', '2026-12-09 03:47:38'),
(15, 'TIK-2026-015', 8, 1, 'Stopkontak Dinding Sisi Timur Aula Mini Longgar', 'Colokan listrik di sisi timur AUD-D101 mudah lepas saat dipakai laptop.', 'Darurat', 'Selesai', '2026-12-09 03:47:38'),
(16, 'TIK-2026-016', 6, 5, 'Permintaan Penambahan Durasi Pinjam Laptop Sidang', 'Mohon penyesuaian jadwal pengembalian laptop hingga pukul 16.00 WIB.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(17, 'TIK-2026-017', 9, 1, 'Tirai Jendela Ruang A101 Macet', 'Tirai gulung sisi selatan tidak bisa diturunkan sehingga layar silau.', 'Rendah', 'Selesai', '2026-12-09 03:47:38'),
(18, 'TIK-2026-018', 10, 3, 'Kabel Charger Laptop ThinkPad #2 Agak Panas', 'Adaptor charger terasa cukup panas setelah pemakaian 2 jam berturut-turut.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(19, 'TIK-2026-019', 12, 2, 'Akses SSH Keluar Server Kampus Terblokir Firewall', 'Untuk keperluan praktikum cloud, mohon pembukaan port SSH keluar.', 'Tinggi', 'Selesai', '2026-12-09 03:47:38'),
(20, 'TIK-2026-020', 7, 4, 'Kursi Kuliah Lipat Rusak 2 Unit di R-A101', 'Meja lipat pada dua kursi di baris belakang patah engselnya.', 'Normal', 'Selesai', '2026-12-09 03:47:38'),
(21, 'TIK-2026-021', 7, 4, 'Tong Sampah Pabalatak', 'banyak sampah yang mudal', 'Normal', 'Selesai', '2026-12-15 11:01:37'),
(22, 'TIK-2026-022', 14, 2, 'Wi-Fi ngeleg', 'ngeleg banget wifinya males', 'Tinggi', 'Selesai', '2026-12-15 12:14:41'),
(23, 'TIK-2026-023', 14, 1, 'Kursi Patah', 'kursinya patah gara gara dimainin sama Yahfasyat kelas A', 'Normal', 'Selesai', '2026-12-16 11:40:18'),
(24, 'TIK-2026-024', 14, 1, 'Kursi Patah', 'jeohdhsajdsa', 'Normal', 'Selesai', '2026-12-16 11:43:56'),
(25, 'TIK-2026-025', 14, 1, 'Kursi goyang', 'awokowkoakwokwa', 'Normal', 'Selesai', '2026-12-16 12:09:13'),
(26, 'TIK-2026-026', 14, 1, 'Kursi goyang dumang', 'wah piraku ah', 'Normal', 'Selesai', '2026-12-16 12:18:10'),
(27, 'TIK-2026-027', 18, 3, 'Lesan Kamera Rusak', 'lensanya tadi pecah waktu prokeran', 'Tinggi', 'Dieskalasi', '2026-12-16 14:40:27');

-- --------------------------------------------------------

--
-- Table structure for table `pengaduan_terkait_aset`
--

CREATE TABLE `pengaduan_terkait_aset` (
  `id_pengaduan_aset` int NOT NULL,
  `id_pengaduan` int NOT NULL,
  `id_peminjaman` int DEFAULT NULL,
  `id_unit_barang` int DEFAULT NULL,
  `id_ruangan` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaduan_terkait_aset`
--

INSERT INTO `pengaduan_terkait_aset` (`id_pengaduan_aset`, `id_pengaduan`, `id_peminjaman`, `id_unit_barang`, `id_ruangan`) VALUES
(1, 1, NULL, NULL, 3),
(2, 2, NULL, NULL, 2),
(3, 3, NULL, NULL, 1),
(4, 4, 1, 1, NULL),
(5, 5, 5, NULL, 6),
(6, 7, NULL, NULL, 4),
(7, 10, 2, 3, NULL),
(8, 11, NULL, NULL, 5),
(9, 15, 15, NULL, 6),
(10, 18, 13, 6, NULL),
(11, 22, NULL, NULL, 5),
(12, 23, NULL, NULL, 1),
(13, 27, NULL, 21, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int NOT NULL,
  `nim_nip` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_kampus` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_hp` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_akun` enum('Aktif','Nonaktif','Suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Aktif',
  `terakhir_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nim_nip`, `nama_lengkap`, `email_kampus`, `username`, `password_hash`, `no_hp`, `status_akun`, `terakhir_login`, `created_at`) VALUES
(1, '198504122010121001', 'Rina Kartika, S.Kom., M.T.', 'rina.kartika@kampus.ac.id', 'admin_prodi', '$2y$10$ANJLl0LjwCVVhr0iTuDKSOg/Z5ge2h7/1B0o/7SWjBknVKCO2O846', '081234567801', 'Aktif', '2026-12-17 07:59:51', '2026-12-09 03:45:49'),
(2, '198008172008011002', 'Dr. Hendra Wijaya, M.Kom.', 'hendra.wijaya@kampus.ac.id', 'kepala_lab', '$2y$10$7DbsNAjN1gN5fpSB0lOZXep7NeASDCD.QnjedGY6WhCCMcLA/BTlO', '081234567802', 'Aktif', '2026-12-16 23:52:10', '2026-12-09 03:45:49'),
(3, '199402102019031003', 'Bagas Pratama, S.T.', 'bagas.pratama@kampus.ac.id', 'laboran_rpl', '$2y$10$4X9K83JfO7Kuy4p5axW/2uGxg4/Uw86GTg63KF.FOmg6vhu/I9UV.', '081234567803', 'Aktif', '2026-12-15 13:19:07', '2026-12-09 03:45:49'),
(4, '199607212020122004', 'Dina Maharani, A.Md.', 'dina.maharani@kampus.ac.id', 'laboran_jar', '$2y$10$WjU6sadWtYvBzmvpZ.JZde8P0BpwNN2wSJGaaZz4hWlFBKlMFkPIe', '081234567804', 'Aktif', '2026-12-08 16:20:00', '2026-12-09 03:45:49'),
(5, '198811052014041005', 'Budi Santoso, M.Cs.', 'budi.santoso@kampus.ac.id', 'dosen_budi', '$2y$10$0LsCwIwzROavzz7k5WnihuMohZklSZZt/JpvHaB6WuDN5x8AdFzXe', '081234567805', 'Aktif', '2026-12-08 13:10:00', '2026-12-09 03:45:49'),
(6, '199003142016092006', 'Siti Aminah, M.Kom.', 'siti.aminah@kampus.ac.id', 'dosen_siti', '$2y$10$Rgp2HUbf5bJ3o5LMy7PTiu5gJgdMWBILd1PG9s2h0T55yiXMYYice', '081234567806', 'Aktif', '2026-12-07 10:00:00', '2026-12-09 03:45:49'),
(7, '230101001', 'Andi Saputra', 'andi.230101001@mhs.kampus.ac.id', 'mhs_andi', '$2y$10$D66XBzksMWL1g./i9/CPk.MEMeXMYgXhUppSSKFKU7580Ry5B.092', '085711110001', 'Nonaktif', '2026-12-15 18:58:35', '2026-12-09 03:45:49'),
(8, '230101002', 'Nadia Putri Lestari', 'nadia.230101002@mhs.kampus.ac.id', 'mhs_nadia', '$2y$10$5M9dGdgMOx1Kxb46IMPqP.F6c7TAfUQhDbyDVIAapaif40V7E0ZKu', '085711110002', 'Nonaktif', '2026-12-08 19:30:00', '2026-12-09 03:45:49'),
(9, '230101003', 'Dimas Prayoga', 'dimas.230101003@mhs.kampus.ac.id', 'mhs_dimas', '$2y$10$xThewY29dRi61ovPS3cXd.f.CX/6N2VcoSGWvMPXQ6Y16VSCpTuRK', '085711110003', 'Nonaktif', '2026-12-08 14:40:00', '2026-12-09 03:45:49'),
(10, '230101004', 'Tari Wulandari', 'tari.230101004@mhs.kampus.ac.id', 'mhs_tari', '$2y$10$WdsV1.iPRJw2HxVyWKd.KOvjhvmguuEnEqL40prK9Sv8X.gV0VjoS', '085711110004', 'Nonaktif', '2026-12-07 11:20:00', '2026-12-09 03:45:49'),
(11, '230101005', 'Fajar Ramadhan', 'fajar.230101005@mhs.kampus.ac.id', 'mhs_fajar', '$2y$10$beQrux8fPlElOQxNu9rKLu3CWJjSys4Jayc6ePGYOCKjhvVB/q/U2', '085711110005', 'Nonaktif', '2026-12-01 09:15:00', '2026-12-09 03:45:49'),
(12, '230101006', 'Rizky Maulana', 'rizky.230101006@mhs.kampus.ac.id', 'mhs_rizky', '$2y$10$xF9nb0dsy8SPzsquU2UmB.YYh4vP0s2MpmivuiyiUsythdOyFCKga', '085711110006', 'Nonaktif', '2026-12-15 19:11:16', '2026-12-09 03:45:49'),
(14, '2502136', 'Azka Ramadhan', 'azka@upi.edu', 'mhs_azka', '$2y$10$Ey6z9uSV5wIOe3AnMh0i7OMk30Xb.UA6vdktxJfar62fUQ6fTgpsO', '085135158185', 'Aktif', '2026-12-17 07:56:56', '2026-12-14 07:21:07'),
(15, '1234567', 'Almanapi', 'almanapi@upi.edu', 'mhs_almanapi', '$2y$10$4vB3xMR7ri4nfPOnN9eH7OfkArk3GZAKpz9FpHDn8q5P/CmRMLPNG', '1234567890', 'Nonaktif', '2026-12-14 15:23:16', '2026-12-14 07:22:59'),
(17, '25092006', 'Azka Ramadhan', 'azka@dosen.upi.edu', 'laboran_azka', '$2y$10$8EDk9rQeI3HcHolkv8AQEeF7Ky74c2aUYSJOpXOlNW0kqNQ0m.1ai', '085135158185', 'Aktif', '2026-12-17 00:26:37', '2026-12-14 07:43:11'),
(18, '2501234', 'Keyra', 'keyra@gmail.com', 'mhs_keyra', '$2y$10$hlHYExIBa6RN9s7G0XKLDuv.3FH7B4KrWeIPNNVbC/.vHVn5/3AC.', '085135150956', 'Nonaktif', '2026-12-16 21:47:09', '2026-12-16 14:17:12'),
(19, '13125015', 'Tubagus Kinaya Akhsan', 'kinaya@gmail.com', 'mhs_kinaya', '$2y$10$d.EkiB/D69.FZ6h.2.UlreeZlomHz/pBC4Tb68MGjoW/GhUaYaRh2', '085111112222', 'Nonaktif', '2026-12-16 22:10:09', '2026-12-16 15:08:33'),
(22, '0987654321', 'Dr. Iman, M.T.', 'iman@dosen.upi', 'dosen_iman', '$2y$10$42Kpw792eQZf5LlbgG1EC.5Mh0RdhlBaJhcE9Sw7.nDQW8UmKx3ry', '085712344321', 'Aktif', '2026-12-17 00:48:05', '2026-12-16 17:47:59');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna_role`
--

CREATE TABLE `pengguna_role` (
  `id_pengguna_role` int NOT NULL,
  `id_pengguna` int NOT NULL,
  `id_role` int NOT NULL,
  `tanggal_ditetapkan` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna_role`
--

INSERT INTO `pengguna_role` (`id_pengguna_role`, `id_pengguna`, `id_role`, `tanggal_ditetapkan`) VALUES
(1, 1, 1, '2025-01-10'),
(2, 2, 2, '2025-01-10'),
(3, 3, 3, '2025-01-15'),
(4, 4, 3, '2025-01-15'),
(5, 5, 4, '2025-02-01'),
(6, 6, 4, '2025-02-01'),
(7, 7, 5, '2025-08-20'),
(8, 8, 5, '2025-08-20'),
(9, 9, 5, '2025-08-20'),
(10, 10, 5, '2025-08-20'),
(11, 11, 5, '2025-08-20'),
(12, 12, 5, '2025-08-20'),
(13, 14, 5, '2026-12-14'),
(14, 15, 5, '2026-12-14'),
(15, 17, 3, '2026-12-14'),
(16, 18, 5, '2026-12-16'),
(17, 19, 5, '2026-12-16'),
(24, 22, 2, '2026-12-17'),
(25, 22, 4, '2026-12-17');

-- --------------------------------------------------------

--
-- Table structure for table `penghapusan_aset`
--

CREATE TABLE `penghapusan_aset` (
  `id_penghapusan` int NOT NULL,
  `nomor_ba_afkir` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_unit_barang` int NOT NULL,
  `id_laporan_kerusakan` int DEFAULT NULL,
  `disetujui_oleh` int NOT NULL,
  `tanggal_penghapusan` date NOT NULL,
  `alasan_penghapusan` text COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penghapusan_aset`
--

INSERT INTO `penghapusan_aset` (`id_penghapusan`, `nomor_ba_afkir`, `id_unit_barang`, `id_laporan_kerusakan`, `disetujui_oleh`, `tanggal_penghapusan`, `alasan_penghapusan`) VALUES
(1, 'BA-AFK-2026-001', 13, 3, 2, '2026-10-25', 'Mainboard proyektor terbakar total dan suku cadang sudah diskontinu'),
(2, 'BA-AFK-2026-002', 14, NULL, 2, '2026-10-25', 'Amplifier speaker mati total akibat usia pakai melebihi 6 tahun'),
(3, 'BA-AFK-2026-003', 15, 4, 2, '2026-10-25', 'Motherboard laptop rusak berat dan tidak ekonomis untuk diperbaiki'),
(4, 'BA-AFK-2026-004', 16, NULL, 2, '2026-11-02', 'Port ethernet mati total pasca sambaran petir'),
(5, 'BA-AFK-2026-005', 17, NULL, 1, '2026-11-02', 'Modul laser pointer mati dan casing pecah'),
(6, 'BA-AFK-2026-006', 21, 7, 1, '2026-12-16', 'rusak'),
(9, 'BA-AFK-2026-007', 18, 7, 1, '2026-12-16', 'rusak');

-- --------------------------------------------------------

--
-- Table structure for table `perbaikan_aset`
--

CREATE TABLE `perbaikan_aset` (
  `id_perbaikan` int NOT NULL,
  `id_laporan_kerusakan` int NOT NULL,
  `id_vendor` int NOT NULL,
  `id_penanggung_jawab` int NOT NULL,
  `tanggal_mulai_servis` date NOT NULL,
  `tanggal_selesai_servis` date DEFAULT NULL,
  `tindakan_perbaikan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `biaya_perbaikan` decimal(12,2) NOT NULL DEFAULT '0.00',
  `hasil_servis` enum('Proses','Berhasil Normal','Gagal / Afkir') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Proses'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `perbaikan_aset`
--

INSERT INTO `perbaikan_aset` (`id_perbaikan`, `id_laporan_kerusakan`, `id_vendor`, `id_penanggung_jawab`, `tanggal_mulai_servis`, `tanggal_selesai_servis`, `tindakan_perbaikan`, `biaya_perbaikan`, `hasil_servis`) VALUES
(1, 1, 2, 3, '2026-12-05', NULL, 'Pembersihan evaporator, perbaikan saluran pembuangan, dan isi freon R32', 450000.00, 'Proses'),
(2, 2, 1, 3, '2026-11-16', '2026-11-17', 'Pengencangan potensiometer volume dan pembersihan casing', 50000.00, 'Berhasil Normal'),
(3, 3, 3, 1, '2026-10-12', '2026-10-18', 'Pengecekan mainboard dan ballast lampu; biaya ganti melebihi harga unit baru', 150000.00, 'Gagal / Afkir'),
(4, 4, 4, 3, '2026-10-16', '2026-10-20', 'Diagnosa kerusakan IC power motherboard dan baterai kembung', 100000.00, 'Gagal / Afkir'),
(5, 5, 5, 4, '2026-11-26', '2026-11-28', 'Penggantian modul transceiver dan update firmware RouterOS', 320000.00, 'Berhasil Normal'),
(6, 6, 3, 3, '2026-12-03', '2026-12-06', 'Cleaning optik lensa, filter udara, dan kalibrasi fokus LCD', 375000.00, 'Berhasil Normal'),
(7, 1, 2, 1, '2026-12-15', '2026-12-15', 'anjay', 4500000.00, 'Berhasil Normal'),
(8, 7, 2, 1, '2026-12-16', '2026-12-16', 'penggantian sparepart', 2000000.00, 'Gagal / Afkir');

-- --------------------------------------------------------

--
-- Table structure for table `permission`
--

CREATE TABLE `permission` (
  `id_permission` int NOT NULL,
  `kode_permission` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_modul` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permission`
--

INSERT INTO `permission` (`id_permission`, `kode_permission`, `nama_modul`, `keterangan`) VALUES
(1, 'kelola_master_aset', 'Master Sarana', 'Tambah, ubah, dan hapus data ruangan serta unit barang'),
(2, 'ajukan_peminjaman', 'Peminjaman', 'Mengajukan reservasi ruangan dan peminjaman unit barang'),
(3, 'verifikasi_peminjaman', 'Peminjaman', 'Memverifikasi dokumen syarat dan approval tahap 1'),
(4, 'approve_final_peminjaman', 'Peminjaman', 'Memberikan persetujuan akhir peminjaman tahap 2'),
(5, 'kelola_kerusakan_servis', 'Kerusakan & Perbaikan', 'Mencatat kerusakan, vendor servis, dan afkir aset'),
(6, 'kelola_pengaduan_sanksi', 'Helpdesk & Sanksi', 'Menindaklanjuti tiket pengaduan serta menjatuhkan sanksi');

-- --------------------------------------------------------

--
-- Table structure for table `persetujuan_peminjaman`
--

CREATE TABLE `persetujuan_peminjaman` (
  `id_persetujuan` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `id_approver` int NOT NULL,
  `tahap_approval` int NOT NULL,
  `status_keputusan` enum('Menunggu','Disetujui','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu',
  `catatan_approver` text COLLATE utf8mb4_unicode_ci,
  `waktu_keputusan` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `persetujuan_peminjaman`
--

INSERT INTO `persetujuan_peminjaman` (`id_persetujuan`, `id_peminjaman`, `id_approver`, `tahap_approval`, `status_keputusan`, `catatan_approver`, `waktu_keputusan`) VALUES
(1, 1, 3, 1, 'Disetujui', 'Berkas lengkap, jadwal lab kosong', '2026-11-01 09:00:00'),
(2, 1, 2, 2, 'Disetujui', 'Acc kegiatan workshop HMJ', '2026-11-01 11:30:00'),
(3, 2, 1, 1, 'Disetujui', 'Ruang A101 tersedia', '2026-11-03 10:00:00'),
(4, 3, 3, 1, 'Disetujui', 'Kuliah pengganti dosen terverifikasi', '2026-11-04 13:00:00'),
(5, 4, 4, 1, 'Disetujui', 'Perangkat MikroTik siap pakai', '2026-11-06 09:20:00'),
(6, 4, 2, 2, 'Disetujui', 'Disetujui untuk persiapan lomba', '2026-11-06 14:00:00'),
(7, 5, 1, 1, 'Disetujui', 'Aula mini booked', '2026-11-08 10:15:00'),
(8, 6, 1, 1, 'Disetujui', 'Jadwal sidang sesuai kalender akademik', '2026-11-11 09:00:00'),
(9, 7, 1, 1, 'Disetujui', 'Harap selesai tepat waktu pukul 19.00', '2026-11-13 11:00:00'),
(10, 8, 3, 1, 'Disetujui', 'Lab RPL siap digunakan', '2026-11-16 09:45:00'),
(11, 9, 3, 1, 'Disetujui', 'Acc responsi praktikum', '2026-11-18 10:00:00'),
(12, 10, 1, 1, 'Disetujui', 'Kamera dipinjamkan dengan pendampingan dosen', '2026-11-21 09:30:00'),
(13, 11, 1, 1, 'Disetujui', 'Acc Mubes HMJ', '2026-11-24 10:00:00'),
(14, 12, 3, 1, 'Disetujui', 'Lab Multimedia & IoT tersedia', '2026-11-27 11:00:00'),
(15, 13, 4, 1, 'Disetujui', 'Verifikasi teknis OK', '2026-12-08 09:00:00'),
(16, 13, 2, 2, 'Disetujui', 'Final approval disetujui', '2026-12-08 11:15:00'),
(17, 14, 3, 1, 'Disetujui', 'Acc praktikum dosen', '2026-12-08 13:00:00'),
(18, 15, 3, 1, 'Disetujui', 'Proyektor portable dialokasikan', '2026-12-08 14:20:00'),
(19, 16, 1, 1, 'Disetujui', 'Disetujui untuk seminar prodi', '2026-12-09 08:30:00'),
(20, 17, 1, 1, 'Disetujui', 'Ruang sidang dan laptop siap', '2026-12-09 08:45:00'),
(21, 18, 1, 1, 'Menunggu', NULL, NULL),
(22, 20, 1, 1, 'Ditolak', 'Kegiatan di luar jam operasional gedung tanpa izin khusus', '2026-12-04 15:00:00'),
(23, 19, 1, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-09 11:13:02'),
(24, 18, 1, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-09 11:13:07'),
(25, 21, 1, 1, 'Disetujui', 'sia', '2026-12-14 13:53:19'),
(26, 22, 1, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-14 14:27:25'),
(27, 23, 17, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-14 15:22:36'),
(28, 24, 1, 1, 'Disetujui', NULL, '2026-12-15 12:45:38'),
(29, 25, 3, 1, 'Disetujui', 'Dokumen lengkap', '2026-12-15 13:19:07'),
(30, 25, 2, 2, 'Disetujui', 'Disetujui', '2026-12-15 13:19:07'),
(31, 26, 1, 1, 'Disetujui', NULL, '2026-12-15 17:53:52'),
(32, 26, 1, 2, 'Disetujui', 'jangan bandel', '2026-12-15 17:54:01'),
(33, 27, 1, 2, 'Disetujui', NULL, '2026-12-15 17:59:46'),
(34, 28, 1, 1, 'Disetujui', NULL, '2026-12-15 18:54:08'),
(35, 28, 1, 2, 'Disetujui', NULL, '2026-12-15 18:54:11'),
(36, 29, 1, 2, 'Disetujui', NULL, '2026-12-15 18:55:39'),
(37, 30, 1, 2, 'Disetujui', NULL, '2026-12-15 18:57:29'),
(38, 31, 1, 2, 'Disetujui', NULL, '2026-12-15 19:00:25'),
(39, 32, 1, 2, 'Disetujui', NULL, '2026-12-15 19:15:37'),
(40, 33, 1, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-16 18:36:15'),
(41, 35, 1, 1, 'Ditolak', 'Pengajuan ditolak petugas', '2026-12-16 21:13:33'),
(42, 34, 1, 1, 'Ditolak', 'Pengajuan ditolak petugas', '2026-12-16 21:13:38'),
(43, 36, 1, 1, 'Disetujui', 'jaga baik-baik ya', '2026-12-16 21:32:19'),
(44, 37, 17, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-16 23:56:27'),
(45, 39, 17, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-17 00:03:44'),
(46, 38, 1, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-17 00:23:24'),
(47, 40, 1, 1, 'Disetujui', 'Disetujui untuk pelaksanaan kegiatan', '2026-12-17 00:37:17'),
(48, 43, 1, 2, 'Disetujui', NULL, '2026-12-17 08:00:50');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_login`
--

CREATE TABLE `riwayat_login` (
  `id_log` int NOT NULL,
  `id_pengguna` int NOT NULL,
  `waktu_login` datetime NOT NULL,
  `waktu_logout` datetime DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_login` enum('Berhasil','Gagal') COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `riwayat_login`
--

INSERT INTO `riwayat_login` (`id_log`, `id_pengguna`, `waktu_login`, `waktu_logout`, `ip_address`, `user_agent`, `status_login`) VALUES
(1, 1, '2026-11-20 08:01:10', '2026-11-20 16:05:00', '192.168.1.10', 'Chrome/131 Windows', 'Berhasil'),
(2, 3, '2026-11-20 08:12:45', '2026-11-20 15:50:12', '192.168.1.15', 'Chrome/131 Windows', 'Berhasil'),
(3, 7, '2026-11-21 09:30:00', '2026-11-21 10:15:22', '10.10.14.21', 'Firefox/132 Linux', 'Berhasil'),
(4, 8, '2026-11-22 10:05:11', '2026-11-22 10:40:00', '10.10.14.25', 'Safari/18 macOS', 'Berhasil'),
(5, 2, '2026-11-23 11:00:00', '2026-11-23 14:20:00', '192.168.1.12', 'Edge/131 Windows', 'Berhasil'),
(6, 9, '2026-11-24 13:15:30', NULL, '10.10.15.88', 'Chrome/131 Android', 'Gagal'),
(7, 9, '2026-11-24 13:16:05', '2026-11-24 14:00:00', '10.10.15.88', 'Chrome/131 Android', 'Berhasil'),
(8, 5, '2026-11-25 08:45:00', '2026-11-25 11:30:00', '192.168.2.30', 'Chrome/131 Windows', 'Berhasil'),
(9, 10, '2026-11-26 15:20:10', '2026-11-26 16:00:45', '10.10.16.12', 'Chrome/131 Windows', 'Berhasil'),
(10, 4, '2026-11-27 07:55:00', '2026-11-27 16:10:00', '192.168.1.16', 'Chrome/131 Windows', 'Berhasil'),
(11, 11, '2026-11-28 10:10:10', '2026-11-28 10:50:00', '10.10.17.44', 'Chrome/131 Windows', 'Berhasil'),
(12, 12, '2026-11-29 14:05:00', '2026-11-29 14:45:19', '10.10.18.09', 'Safari/18 iOS', 'Berhasil'),
(13, 6, '2026-12-01 09:00:00', '2026-12-01 12:15:00', '192.168.2.35', 'Chrome/131 macOS', 'Berhasil'),
(14, 1, '2026-12-02 08:05:33', '2026-12-02 16:30:00', '192.168.1.10', 'Chrome/131 Windows', 'Berhasil'),
(15, 7, '2026-12-03 16:40:00', '2026-12-03 17:10:00', '10.10.14.21', 'Firefox/132 Linux', 'Berhasil'),
(16, 8, '2026-12-04 19:00:12', '2026-12-04 19:35:00', '10.10.14.25', 'Safari/18 macOS', 'Berhasil'),
(17, 3, '2026-12-05 07:50:00', '2026-12-05 16:00:00', '192.168.1.15', 'Chrome/131 Windows', 'Berhasil'),
(18, 10, '2026-12-07 11:20:00', '2026-12-07 12:00:00', '10.10.16.12', 'Chrome/131 Windows', 'Berhasil'),
(19, 1, '2026-12-09 08:00:00', NULL, '192.168.1.10', 'Chrome/131 Windows', 'Berhasil'),
(20, 7, '2026-12-09 09:00:00', NULL, '10.10.14.21', 'Chrome/131 Windows', 'Berhasil'),
(21, 7, '2026-12-09 11:06:38', '2026-12-09 11:11:11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(22, 1, '2026-12-09 11:11:23', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(23, 1, '2026-12-09 11:11:32', '2026-12-09 11:17:07', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(24, 7, '2026-12-09 11:17:16', '2026-12-09 11:17:40', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(25, 3, '2026-12-09 11:18:30', '2026-12-09 11:22:26', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(26, 7, '2026-12-14 13:50:13', '2026-12-14 13:50:26', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(27, 7, '2026-12-14 13:50:58', '2026-12-14 13:52:48', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(28, 1, '2026-12-14 13:52:55', '2026-12-14 13:53:44', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(29, 7, '2026-12-14 13:54:21', '2026-12-14 13:54:45', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(30, 1, '2026-12-14 13:54:51', '2026-12-14 13:58:15', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(31, 15, '2026-12-14 14:23:37', '2026-12-14 14:27:03', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(32, 1, '2026-12-14 14:27:12', '2026-12-14 14:35:46', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(33, 15, '2026-12-14 14:35:56', '2026-12-14 14:38:34', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(34, 1, '2026-12-14 14:40:20', '2026-12-14 14:44:14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(35, 17, '2026-12-14 14:44:27', '2026-12-14 15:21:27', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(36, 15, '2026-12-14 15:21:35', '2026-12-14 15:22:17', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(37, 17, '2026-12-14 15:22:27', '2026-12-14 15:23:09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(38, 15, '2026-12-14 15:23:16', '2026-12-14 15:24:07', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(39, 17, '2026-12-14 15:24:15', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(40, 7, '2026-12-15 12:38:20', '2026-12-15 12:41:04', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(41, 2, '2026-12-15 12:41:40', '2026-12-15 12:44:03', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(42, 1, '2026-12-15 12:44:40', '2026-12-15 12:45:54', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(43, 7, '2026-12-15 12:46:01', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(44, 7, '2026-12-15 12:49:35', '2026-12-15 12:49:41', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(45, 1, '2026-12-15 13:14:29', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(46, 1, '2026-12-15 13:14:37', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(47, 1, '2026-12-15 13:15:02', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(48, 7, '2026-12-15 13:15:03', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(49, 7, '2026-12-15 13:15:19', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Gagal'),
(50, 7, '2026-12-15 13:15:19', '2026-12-15 13:15:19', '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(51, 1, '2026-12-15 13:17:10', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36', 'Berhasil'),
(52, 7, '2026-12-15 13:18:52', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(53, 3, '2026-12-15 13:19:07', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(54, 2, '2026-12-15 13:19:07', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(55, 1, '2026-12-15 13:19:44', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(56, 7, '2026-12-15 13:19:44', NULL, '::1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.19041.7291', 'Berhasil'),
(57, 7, '2026-12-15 13:26:00', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(58, 7, '2026-12-15 13:27:58', '2026-12-15 13:44:35', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(59, 7, '2026-12-15 13:50:14', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(60, 7, '2026-12-15 13:52:40', '2026-12-15 13:53:28', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(61, 7, '2026-12-15 13:55:46', '2026-12-15 13:56:20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(62, 7, '2026-12-15 13:56:30', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(63, 7, '2026-12-15 13:56:41', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(64, 1, '2026-12-15 13:57:04', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(65, 1, '2026-12-15 13:57:08', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(66, 1, '2026-12-15 14:00:34', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(67, 1, '2026-12-15 14:02:04', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(68, 7, '2026-12-15 14:02:38', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(69, 7, '2026-12-15 14:03:40', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(70, 7, '2026-12-15 14:03:58', '2026-12-15 14:05:58', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(71, 7, '2026-12-15 14:06:04', '2026-12-15 14:06:15', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(72, 1, '2026-12-15 14:06:21', '2026-12-15 14:16:46', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(73, 1, '2026-12-15 14:17:13', '2026-12-15 14:25:33', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(74, 7, '2026-12-15 14:36:45', '2026-12-15 14:54:36', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(75, 7, '2026-12-15 14:55:59', '2026-12-15 15:22:48', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(76, 1, '2026-12-15 15:22:55', '2026-12-15 15:24:02', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(77, 7, '2026-12-15 15:24:06', '2026-12-15 15:41:51', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(78, 1, '2026-12-15 15:41:58', '2026-12-15 15:47:02', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(79, 7, '2026-12-15 15:47:10', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(80, 7, '2026-12-15 17:42:29', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(81, 7, '2026-12-15 17:42:33', '2026-12-15 17:53:03', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(82, 1, '2026-12-15 17:53:09', '2026-12-15 17:54:19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(83, 7, '2026-12-15 17:54:23', '2026-12-15 17:54:58', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(84, 7, '2026-12-15 17:55:30', '2026-12-15 17:56:20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(85, 1, '2026-12-15 17:56:33', '2026-12-15 17:59:53', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(86, 7, '2026-12-15 17:59:59', '2026-12-15 18:52:55', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(87, 1, '2026-12-15 18:53:01', '2026-12-15 18:54:30', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(88, 7, '2026-12-15 18:54:36', '2026-12-15 18:55:23', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(89, 1, '2026-12-15 18:55:31', '2026-12-15 18:56:22', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(90, 7, '2026-12-15 18:56:27', '2026-12-15 18:57:09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(91, 1, '2026-12-15 18:57:14', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(92, 1, '2026-12-15 18:57:19', '2026-12-15 18:58:30', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(93, 7, '2026-12-15 18:58:35', '2026-12-15 18:59:51', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(94, 1, '2026-12-15 18:59:57', '2026-12-15 19:10:20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(95, 15, '2026-12-15 19:10:40', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Gagal'),
(96, 12, '2026-12-15 19:11:16', '2026-12-15 19:11:44', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(97, 14, '2026-12-15 19:12:22', '2026-12-15 19:14:51', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(98, 1, '2026-12-15 19:14:58', '2026-12-15 19:18:47', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(99, 1, '2026-12-15 19:19:29', '2026-12-15 19:24:34', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(100, 1, '2026-12-15 19:25:00', '2026-12-15 19:25:25', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(101, 1, '2026-12-15 19:26:01', '2026-12-15 19:29:14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(102, 14, '2026-12-15 19:33:40', '2026-12-15 19:38:49', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(103, 1, '2026-12-15 19:38:55', '2026-12-15 19:55:21', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(104, 14, '2026-12-15 19:55:29', '2026-12-15 20:23:38', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(105, 1, '2026-12-15 20:23:46', '2026-12-15 20:29:59', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(106, 14, '2026-12-15 20:30:05', '2026-12-15 20:31:29', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(107, 14, '2026-12-15 20:32:05', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'Berhasil'),
(108, 14, '2026-12-16 18:32:02', '2026-12-16 18:35:06', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(109, 1, '2026-12-16 18:35:13', '2026-12-16 18:37:38', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(110, 14, '2026-12-16 18:37:40', '2026-12-16 18:40:24', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(111, 1, '2026-12-16 18:40:26', '2026-12-16 18:43:28', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(112, 14, '2026-12-16 18:43:31', '2026-12-16 18:44:00', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(113, 1, '2026-12-16 18:44:23', '2026-12-16 18:45:02', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(114, 14, '2026-12-16 18:45:48', '2026-12-16 19:09:16', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(115, 1, '2026-12-16 19:09:20', '2026-12-16 19:17:45', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(116, 14, '2026-12-16 19:17:48', '2026-12-16 19:18:12', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(117, 1, '2026-12-16 19:18:15', '2026-12-16 19:19:05', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(118, 14, '2026-12-16 19:19:07', '2026-12-16 19:24:52', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(119, 1, '2026-12-16 19:24:54', '2026-12-16 21:12:52', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(120, 14, '2026-12-16 21:12:56', '2026-12-16 21:13:18', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(121, 1, '2026-12-16 21:13:22', '2026-12-16 21:13:40', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(122, 14, '2026-12-16 21:13:43', '2026-12-16 21:14:59', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(123, 18, '2026-12-16 21:17:18', '2026-12-16 21:17:47', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(124, 1, '2026-12-16 21:17:49', '2026-12-16 21:30:11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(125, 14, '2026-12-16 21:30:14', '2026-12-16 21:30:22', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(126, 18, '2026-12-16 21:30:24', '2026-12-16 21:31:37', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(127, 1, '2026-12-16 21:31:40', '2026-12-16 21:32:26', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(128, 18, '2026-12-16 21:32:29', '2026-12-16 21:32:47', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(129, 1, '2026-12-16 21:32:51', '2026-12-16 21:33:03', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(130, 14, '2026-12-16 21:33:05', '2026-12-16 21:33:11', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(131, 18, '2026-12-16 21:33:14', '2026-12-16 21:33:44', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(132, 1, '2026-12-16 21:33:48', '2026-12-16 21:35:06', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(133, 18, '2026-12-16 21:35:09', '2026-12-16 21:35:40', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(134, 1, '2026-12-16 21:35:43', '2026-12-16 21:35:58', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(135, 18, '2026-12-16 21:36:01', '2026-12-16 21:36:04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(136, 1, '2026-12-16 21:36:10', '2026-12-16 21:37:45', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(137, 2, '2026-12-16 21:37:52', '2026-12-16 21:38:49', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(138, 18, '2026-12-16 21:38:55', '2026-12-16 21:40:29', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(139, 1, '2026-12-16 21:40:32', '2026-12-16 21:45:04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(140, 1, '2026-12-16 21:45:08', '2026-12-16 21:45:09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(141, 18, '2026-12-16 21:45:12', '2026-12-16 21:45:33', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(142, 1, '2026-12-16 21:45:36', '2026-12-16 21:47:05', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(143, 18, '2026-12-16 21:47:09', '2026-12-16 21:52:13', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(144, 1, '2026-12-16 21:52:16', '2026-12-16 22:07:16', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(145, 19, '2026-12-16 22:08:39', '2026-12-16 22:08:51', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(146, 1, '2026-12-16 22:08:55', '2026-12-16 22:09:26', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(147, 19, '2026-12-16 22:09:34', '2026-12-16 22:10:04', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(148, 19, '2026-12-16 22:10:09', '2026-12-16 22:16:19', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(149, 1, '2026-12-16 22:16:22', '2026-12-16 22:19:00', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(150, 1, '2026-12-16 22:19:04', '2026-12-16 22:19:15', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(153, 14, '2026-12-16 23:03:49', '2026-12-16 23:21:15', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(154, 1, '2026-12-16 23:21:18', '2026-12-16 23:21:32', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(155, 2, '2026-12-16 23:22:08', '2026-12-16 23:35:56', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(156, 2, '2026-12-16 23:37:54', '2026-12-16 23:38:49', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(157, 17, '2026-12-16 23:38:59', '2026-12-16 23:42:34', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(158, 1, '2026-12-16 23:42:47', '2026-12-16 23:43:14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(159, 17, '2026-12-16 23:43:21', '2026-12-16 23:44:50', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(160, 1, '2026-12-16 23:45:34', '2026-12-16 23:45:55', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(161, 17, '2026-12-16 23:46:00', '2026-12-16 23:48:00', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(162, 17, '2026-12-16 23:49:34', '2026-12-16 23:49:44', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(163, 1, '2026-12-16 23:49:47', '2026-12-16 23:52:06', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(164, 2, '2026-12-16 23:52:10', '2026-12-16 23:52:32', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(165, 17, '2026-12-16 23:52:37', '2026-12-16 23:53:14', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(166, 14, '2026-12-16 23:53:24', '2026-12-16 23:55:28', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(167, 17, '2026-12-16 23:55:33', '2026-12-16 23:58:01', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(168, 14, '2026-12-16 23:58:07', '2026-12-16 23:59:02', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(169, 17, '2026-12-16 23:59:07', '2026-12-16 23:59:09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(170, 1, '2026-12-16 23:59:11', '2026-12-17 00:02:16', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(171, 17, '2026-12-17 00:02:20', '2026-12-17 00:02:22', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(172, 14, '2026-12-17 00:02:30', '2026-12-17 00:02:56', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(173, 17, '2026-12-17 00:03:01', '2026-12-17 00:03:48', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(174, 14, '2026-12-17 00:03:52', '2026-12-17 00:04:09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(175, 14, '2026-12-17 00:08:02', '2026-12-17 00:08:05', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(176, 14, '2026-12-17 00:08:08', '2026-12-17 00:21:53', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(177, 1, '2026-12-17 00:21:56', '2026-12-17 00:22:56', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(178, 1, '2026-12-17 00:23:00', '2026-12-17 00:26:34', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(179, 17, '2026-12-17 00:26:37', '2026-12-17 00:29:17', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(180, 14, '2026-12-17 00:31:25', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Gagal'),
(181, 14, '2026-12-17 00:31:36', '2026-12-17 00:31:55', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(182, 14, '2026-12-17 00:33:19', '2026-12-17 00:33:20', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(183, 14, '2026-12-17 00:34:09', '2026-12-17 00:37:08', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(184, 1, '2026-12-17 00:37:10', '2026-12-17 00:37:22', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(185, 14, '2026-12-17 00:37:26', '2026-12-17 00:43:39', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(186, 14, '2026-12-17 00:44:28', '2026-12-17 00:44:32', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(187, 1, '2026-12-17 00:45:35', '2026-12-17 00:48:03', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(188, 22, '2026-12-17 00:48:05', '2026-12-17 00:55:44', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(189, 1, '2026-12-17 00:55:48', '2026-12-17 01:08:34', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(190, 14, '2026-12-17 01:13:11', '2026-12-17 01:23:24', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(191, 1, '2026-12-17 01:23:27', '2026-12-17 01:24:06', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(192, 14, '2026-12-17 01:24:12', '2026-12-17 01:35:25', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(193, 1, '2026-12-17 01:35:28', '2026-12-17 01:36:50', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(194, 14, '2026-12-17 01:36:53', '2026-12-17 01:43:41', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(195, 1, '2026-12-17 01:43:45', '2026-12-17 01:43:56', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(196, 1, '2026-12-17 01:44:00', '2026-12-17 07:06:29', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(197, 1, '2026-12-17 07:08:41', '2026-12-17 07:14:10', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(198, 1, '2026-12-17 07:14:58', '2026-12-17 07:17:09', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(199, 14, '2026-12-17 07:17:13', '2026-12-17 07:42:50', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(200, 14, '2026-12-17 07:46:05', '2026-12-17 07:56:05', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(201, 14, '2026-12-17 07:56:56', '2026-12-17 07:59:48', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil'),
(202, 1, '2026-12-17 07:59:51', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'Berhasil');

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `id_role` int NOT NULL,
  `nama_role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `level_akses` enum('User','Admin') COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`id_role`, `nama_role`, `level_akses`, `deskripsi`) VALUES
(1, 'Admin Prodi', 'Admin', 'Pengelola utama administrasi sarana, ruangan, dan laporan prodi'),
(2, 'Kepala Lab', 'Admin', 'Pemberi persetujuan akhir peminjaman laboratorium dan penghapusan aset'),
(3, 'Laboran', 'Admin', 'Verifikator teknis dokumen, serah terima aset, dan tindak lanjut servis'),
(4, 'Dosen', 'User', 'Staf pengajar yang dapat meminjam sarana/peralatan dan melapor aduan'),
(5, 'Mahasiswa', 'User', 'Mahasiswa aktif prodi yang mengajukan peminjaman kegiatan dan aduan');

-- --------------------------------------------------------

--
-- Table structure for table `role_permission`
--

CREATE TABLE `role_permission` (
  `id_role_permission` int NOT NULL,
  `id_role` int NOT NULL,
  `id_permission` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permission`
--

INSERT INTO `role_permission` (`id_role_permission`, `id_role`, `id_permission`) VALUES
(1, 1, 1),
(2, 1, 3),
(3, 1, 4),
(4, 1, 6),
(5, 2, 4),
(6, 2, 5),
(7, 3, 1),
(8, 3, 3),
(9, 3, 5),
(10, 3, 6),
(11, 4, 2),
(12, 5, 2);

-- --------------------------------------------------------

--
-- Table structure for table `ruangan`
--

CREATE TABLE `ruangan` (
  `id_ruangan` int NOT NULL,
  `id_gedung` int NOT NULL,
  `id_unit` int NOT NULL,
  `kode_ruangan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_ruangan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lantai` int NOT NULL,
  `kapasitas` int NOT NULL,
  `status_ruangan` enum('Tersedia','Renovasi','Nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ruangan`
--

INSERT INTO `ruangan` (`id_ruangan`, `id_gedung`, `id_unit`, `kode_ruangan`, `nama_ruangan`, `lantai`, `kapasitas`, `status_ruangan`) VALUES
(1, 1, 4, 'R-A101', 'Ruang Kuliah Teori A101', 1, 45, 'Tersedia'),
(2, 1, 4, 'R-A202', 'Ruang Rapat & Sidang Prodi', 2, 25, 'Tersedia'),
(3, 2, 1, 'LAB-B101', 'Lab Pemrograman & Basis Data', 1, 40, 'Tersedia'),
(4, 2, 2, 'LAB-B201', 'Lab Jaringan Komputer & Server', 2, 35, 'Tersedia'),
(5, 2, 3, 'LAB-B301', 'Lab Multimedia & Internet of Things', 3, 30, 'Tersedia'),
(6, 4, 4, 'AUD-D101', 'Aula Mini Seminar Prodi', 1, 120, 'Tersedia'),
(7, 1, 4, 'S-305', 'Ruang Kuliah S305', 3, 40, 'Tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `sanksi_pengguna`
--

CREATE TABLE `sanksi_pengguna` (
  `id_sanksi` int NOT NULL,
  `id_catatan_pelanggaran` int NOT NULL,
  `id_pengguna` int NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_berakhir` date DEFAULT NULL,
  `nominal_ganti_rugi` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status_sanksi` enum('Aktif','Selesai','Dibebaskan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sanksi_pengguna`
--

INSERT INTO `sanksi_pengguna` (`id_sanksi`, `id_catatan_pelanggaran`, `id_pengguna`, `tanggal_mulai`, `tanggal_berakhir`, `nominal_ganti_rugi`, `status_sanksi`) VALUES
(1, 1, 11, '2026-11-15', '2026-11-22', 0.00, 'Selesai'),
(2, 2, 11, '2026-12-01', '2026-12-15', 50000.00, 'Selesai'),
(3, 3, 8, '2026-11-05', '2026-11-12', 0.00, 'Selesai'),
(4, 4, 9, '2026-11-26', '2026-12-06', 0.00, 'Selesai'),
(5, 5, 10, '2026-11-29', '2026-12-06', 0.00, 'Selesai'),
(6, 6, 18, '2026-12-16', '2026-12-23', 5000.00, 'Selesai');

-- --------------------------------------------------------

--
-- Table structure for table `serah_terima_aset`
--

CREATE TABLE `serah_terima_aset` (
  `id_serah_terima` int NOT NULL,
  `id_peminjaman` int NOT NULL,
  `id_petugas_serah` int NOT NULL,
  `waktu_ambil_aktual` datetime NOT NULL,
  `id_petugas_terima` int DEFAULT NULL,
  `waktu_kembali_aktual` datetime DEFAULT NULL,
  `catatan_berita_acara` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `serah_terima_aset`
--

INSERT INTO `serah_terima_aset` (`id_serah_terima`, `id_peminjaman`, `id_petugas_serah`, `waktu_ambil_aktual`, `id_petugas_terima`, `waktu_kembali_aktual`, `catatan_berita_acara`) VALUES
(1, 1, 3, '2026-11-02 07:50:00', 3, '2026-11-02 15:05:00', 'Dikembalikan tepat waktu dalam kondisi bersih'),
(2, 2, 1, '2026-11-04 15:20:00', 1, '2026-11-04 18:00:00', 'Ruangan dan speaker kembali lengkap'),
(3, 3, 3, '2026-11-05 08:55:00', 3, '2026-11-05 11:30:00', 'Selesai tanpa kendala'),
(4, 4, 4, '2026-11-07 12:50:00', 4, '2026-11-07 17:05:00', 'Router MikroTik telah di-reset ke default'),
(5, 5, 1, '2026-11-10 07:45:00', 1, '2026-11-10 16:10:00', 'Aula dan audio lengkap'),
(6, 6, 1, '2026-11-12 08:20:00', 1, '2026-11-12 14:00:00', 'Laptop sidang kembali normal'),
(7, 7, 1, '2026-11-14 15:55:00', 1, '2026-11-14 20:15:00', 'Terlambat mengembalikan kunci ruang dan speaker 1 jam 15 menit'),
(8, 8, 3, '2026-11-17 08:50:00', 3, '2026-11-17 16:00:00', 'Lengkap dan rapi'),
(9, 9, 3, '2026-11-19 12:55:00', 3, '2026-11-19 15:30:00', 'Selesai sesuai jadwal'),
(10, 10, 1, '2026-11-22 08:45:00', 1, '2026-11-22 13:10:00', 'Unit kamera dicek lengkap'),
(11, 11, 1, '2026-11-25 07:50:00', 1, '2026-11-25 17:00:00', 'Aula bersih kembali'),
(12, 12, 3, '2026-11-28 08:50:00', 3, '2026-11-28 15:05:00', 'Perangkat jaringan aman'),
(13, 13, 4, '2026-12-09 07:55:00', 1, '2026-12-09 11:13:14', 'Laptop ThinkPad #2 diserahkan ke peminjam | Dikembalikan lengkap'),
(14, 14, 3, '2026-12-09 08:50:00', 1, '2026-12-15 18:53:49', 'Kunci Lab B101 dan pointer diserahkan | Kembali: '),
(15, 15, 3, '2026-12-09 08:20:00', 1, '2026-12-15 18:53:52', 'Proyektor Epson #2 diserahkan untuk pameran | Kembali: '),
(16, 21, 1, '2026-12-14 13:55:05', 1, '2026-12-14 13:55:15', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(17, 16, 1, '2026-12-14 13:55:24', 1, '2026-12-15 18:53:54', 'Aset diserahkan dalam kondisi baik dan lengkap | Kembali: '),
(18, 17, 1, '2026-12-14 13:55:27', 1, '2026-12-15 18:53:56', 'Aset diserahkan dalam kondisi baik dan lengkap | Kembali: '),
(19, 22, 1, '2026-12-14 14:27:28', 1, '2026-12-15 18:53:59', 'Aset diserahkan dalam kondisi baik dan lengkap | Kembali: '),
(20, 18, 1, '2026-12-14 14:35:04', 1, '2026-12-15 18:53:58', 'Aset diserahkan dalam kondisi baik dan lengkap | Kembali: '),
(21, 19, 1, '2026-12-14 14:35:10', 2, '2026-12-15 12:43:46', 'Aset diserahkan dalam kondisi baik dan lengkap'),
(23, 23, 17, '2026-12-14 15:22:37', 1, '2026-12-15 18:54:00', 'Aset diserahkan dalam kondisi baik dan lengkap | Kembali: '),
(24, 24, 1, '2026-12-15 12:45:49', 1, '2026-12-15 15:42:41', 'Sok mangga | Kembali: '),
(25, 25, 3, '2026-12-15 13:19:07', 3, '2026-12-15 13:19:07', 'Kunci diserahkan | Kembali lengkap'),
(26, 26, 1, '2026-12-15 17:54:14', 1, '2026-12-15 18:54:01', 'awas kamu ya | Kembali: '),
(27, 27, 1, '2026-12-15 17:59:52', 1, '2026-12-15 18:54:03', ' | Kembali: '),
(28, 29, 1, '2026-12-15 18:55:58', 1, '2026-12-16 21:34:01', ' | Dikembalikan lengkap'),
(29, 30, 1, '2026-12-15 18:57:57', 1, '2026-12-15 18:58:19', ' | Kembali: '),
(30, 33, 1, '2026-12-16 18:37:14', 1, '2026-12-16 18:37:23', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(31, 36, 1, '2026-12-16 21:33:01', 1, '2026-12-16 21:34:05', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(32, 32, 17, '2026-12-16 23:53:02', 17, '2026-12-16 23:56:36', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(33, 37, 17, '2026-12-16 23:56:42', 17, '2026-12-16 23:56:44', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(34, 31, 17, '2026-12-16 23:56:43', 17, '2026-12-16 23:56:45', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(35, 28, 17, '2026-12-16 23:56:44', 17, '2026-12-16 23:56:45', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(36, 39, 1, '2026-12-17 00:23:25', 1, '2026-12-17 00:23:26', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(37, 38, 1, '2026-12-17 00:23:25', 1, '2026-12-17 00:23:27', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(38, 40, 22, '2026-12-17 00:48:16', 22, '2026-12-17 00:48:18', 'Aset diserahkan dalam kondisi baik dan lengkap | Dikembalikan lengkap'),
(39, 43, 1, '2026-12-17 08:01:01', NULL, NULL, '');

-- --------------------------------------------------------

--
-- Table structure for table `tindak_lanjut_pengaduan`
--

CREATE TABLE `tindak_lanjut_pengaduan` (
  `id_tindak_lanjut` int NOT NULL,
  `id_pengaduan` int NOT NULL,
  `id_petugas` int NOT NULL,
  `id_laporan_kerusakan` int DEFAULT NULL,
  `catatan_respon` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `waktu_respon` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tindak_lanjut_pengaduan`
--

INSERT INTO `tindak_lanjut_pengaduan` (`id_tindak_lanjut`, `id_pengaduan`, `id_petugas`, `id_laporan_kerusakan`, `catatan_respon`, `waktu_respon`) VALUES
(1, 1, 3, 1, 'Sudah dicek di lokasi dan dieskalasi menjadi laporan kerusakan RSK-2026-001 untuk servis vendor AC.', '2026-12-09 03:47:38'),
(2, 2, 4, NULL, 'Access Point di R-A202 sudah di-restart dan kanal frekuensi disesuaikan.', '2026-12-09 03:47:38'),
(3, 3, 3, NULL, 'Kabel HDMI sepanjang 5 meter sudah diganti dengan unit baru.', '2026-12-09 03:47:38'),
(4, 4, 3, NULL, 'Konverter HDMI-to-VGA sudah ditambahkan ke dalam tas proyektor #1.', '2026-12-09 03:47:38'),
(5, 5, 1, NULL, 'Petugas kebersihan gedung sudah membersihkan aula pagi ini.', '2026-12-09 03:47:38'),
(6, 6, 1, NULL, 'Dua buah lampu LED TL sudah diganti oleh teknisi UPT.', '2026-12-09 03:47:38'),
(7, 7, 4, NULL, 'Konektor RJ45 pada wallplate meja 12 telah di-crimping ulang.', '2026-12-09 03:47:38'),
(8, 8, 1, NULL, 'Dokumen sudah diverifikasi dan pengajuan peminjaman disetujui.', '2026-12-09 03:47:38'),
(9, 10, 3, NULL, 'Stok baterai alkaline AA baru sudah disiapkan di loket peminjaman.', '2026-12-09 03:47:38'),
(10, 15, 1, NULL, 'Aliran listrik ke stopkontak tersebut sementara dimatikan dan sedang dijadwalkan perbaikan teknisi.', '2026-12-09 03:47:38'),
(11, 17, 1, NULL, 'oke', '2026-12-09 04:14:17'),
(12, 17, 1, NULL, 'udah selesai ya', '2026-12-09 04:14:36'),
(13, 17, 1, NULL, 'udah selesai ya', '2026-12-09 04:15:13'),
(14, 17, 1, NULL, 'udah selesai ya', '2026-12-09 04:17:05'),
(15, 22, 1, NULL, 'sudah selesai ya', '2026-12-15 12:16:21'),
(16, 26, 2, NULL, 'siap', '2026-12-16 14:38:16'),
(17, 27, 1, 7, 'kacaw', '2026-12-16 14:41:42'),
(18, 25, 1, NULL, 'ya', '2026-12-16 17:23:48'),
(19, 24, 1, NULL, 'ya', '2026-12-16 17:23:55'),
(20, 11, 1, NULL, 'ya', '2026-12-16 17:24:24'),
(21, 15, 1, NULL, 'ya', '2026-12-16 17:24:32'),
(22, 19, 1, NULL, 'ya', '2026-12-16 17:24:36'),
(23, 23, 1, NULL, 'ya', '2026-12-16 17:24:42'),
(24, 21, 1, NULL, 'ya', '2026-12-16 17:24:47'),
(25, 18, 1, NULL, 'ya', '2026-12-16 17:24:52'),
(26, 20, 1, NULL, 'ya', '2026-12-16 17:25:00');

-- --------------------------------------------------------

--
-- Table structure for table `unit_bagian`
--

CREATE TABLE `unit_bagian` (
  `id_unit` int NOT NULL,
  `kode_unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_unit` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_unit` enum('Laboratorium','Tata Usaha','Himpunan','Umum') COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `unit_bagian`
--

INSERT INTO `unit_bagian` (`id_unit`, `kode_unit`, `nama_unit`, `jenis_unit`) VALUES
(1, 'LAB-RPL', 'Laboratorium Rekayasa Perangkat Lunak', 'Laboratorium'),
(2, 'LAB-JAR', 'Laboratorium Jaringan & Keamanan Siber', 'Laboratorium'),
(3, 'LAB-MM', 'Laboratorium Multimedia & IoT', 'Laboratorium'),
(4, 'TU-PRODI', 'Tata Usaha Program Studi', 'Tata Usaha'),
(5, 'KEMAKOM', 'Keluarga Mahasiswa Komputer', 'Himpunan');

-- --------------------------------------------------------

--
-- Table structure for table `unit_barang`
--

CREATE TABLE `unit_barang` (
  `id_unit_barang` int NOT NULL,
  `id_barang` int NOT NULL,
  `id_unit` int NOT NULL,
  `id_ruangan` int DEFAULT NULL,
  `kode_inventaris` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_seri` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_pengadaan` year NOT NULL,
  `kondisi_fisik` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baik',
  `status_ketersediaan` enum('Tersedia','Dipinjam','Dalam Perbaikan','Dihapus') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `unit_barang`
--

INSERT INTO `unit_barang` (`id_unit_barang`, `id_barang`, `id_unit`, `id_ruangan`, `kode_inventaris`, `nomor_seri`, `tahun_pengadaan`, `kondisi_fisik`, `status_ketersediaan`) VALUES
(1, 1, 4, 2, 'INV-PRJ-2024-001', 'SN-EPS-88101', '2024', 'Baik', 'Tersedia'),
(2, 1, 4, 2, 'INV-PRJ-2024-002', 'SN-EPS-88102', '2024', 'Baik', 'Tersedia'),
(3, 2, 4, 2, 'INV-AUD-2024-001', 'SN-BHR-44201', '2024', 'Baik', 'Tersedia'),
(4, 2, 4, 2, 'INV-AUD-2024-002', 'SN-BHR-44202', '2024', 'Baik', 'Tersedia'),
(5, 3, 1, 3, 'INV-LPT-2025-001', 'SN-LNV-99301', '2025', 'Baik', 'Tersedia'),
(6, 3, 1, 3, 'INV-LPT-2025-002', 'SN-LNV-99302', '2025', 'Baik', 'Tersedia'),
(7, 3, 1, 3, 'INV-LPT-2025-003', 'SN-LNV-99303', '2025', 'Baik', 'Tersedia'),
(8, 4, 2, 4, 'INV-NET-2024-001', 'SN-MKT-77401', '2024', 'Baik', 'Tersedia'),
(9, 4, 2, 4, 'INV-NET-2024-002', 'SN-MKT-77402', '2024', 'Baik', 'Tersedia'),
(10, 5, 3, 5, 'INV-CAM-2025-001', 'SN-SNY-55501', '2025', 'Baik', 'Tersedia'),
(11, 6, 4, 2, 'INV-LSR-2025-001', 'SN-LGT-66601', '2025', 'Baik', 'Tersedia'),
(12, 6, 4, 2, 'INV-LSR-2025-002', 'SN-LGT-66602', '2025', 'Baik', 'Tersedia'),
(13, 1, 4, 2, 'INV-PRJ-2020-009', 'SN-EPS-11009', '2020', 'Rusak Berat', 'Dihapus'),
(14, 2, 4, 2, 'INV-AUD-2019-008', 'SN-BHR-11008', '2019', 'Rusak Berat', 'Dihapus'),
(15, 3, 1, 3, 'INV-LPT-2019-007', 'SN-LNV-11007', '2019', 'Rusak Berat', 'Dihapus'),
(16, 4, 2, 4, 'INV-NET-2020-006', 'SN-MKT-11006', '2020', 'Rusak Berat', 'Dihapus'),
(17, 6, 4, 2, 'INV-LSR-2021-005', 'SN-LGT-11005', '2021', 'Rusak Berat', 'Dihapus'),
(18, 3, 4, NULL, 'INV-LPT-01', 'SN-2026-2509', '2026', 'Rusak Berat', 'Dihapus'),
(20, 5, 5, NULL, 'INV-LPT-2025-004', '', '2026', 'Baik', 'Tersedia'),
(21, 7, 5, 5, 'INV-KD-01', 'SN-KD-01', '2026', 'Rusak Berat', 'Dihapus'),
(24, 5, 5, NULL, 'INV-CAM-01', 'SN-2026-01', '2026', 'Baik', 'Tersedia'),
(25, 12, 4, NULL, 'INV-KL-01', 'SN-2026-01', '2026', 'Baik', 'Tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `vendor_teknisi`
--

CREATE TABLE `vendor_teknisi` (
  `id_vendor` int NOT NULL,
  `nama_vendor` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_teknisi` enum('Internal Kampus','Vendor Eksternal') COLLATE utf8mb4_unicode_ci NOT NULL,
  `kontak_pic` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vendor_teknisi`
--

INSERT INTO `vendor_teknisi` (`id_vendor`, `nama_vendor`, `jenis_teknisi`, `kontak_pic`, `alamat`) VALUES
(1, 'Unit Pemeliharaan Sarpras Kampus (UPT)', 'Internal Kampus', '081122334401', 'Gedung Rektorat Lt. 1'),
(2, 'CV. Sejuk Mandiri Teknik AC', 'Vendor Eksternal', '081122334402', 'Jl. Dipatiukur No. 45, Bandung'),
(3, 'PT. Cahaya Visual Proyektor', 'Vendor Eksternal', '081122334403', 'Jl. Wastukencana No. 18, Bandung'),
(4, 'Sentra Servis Komputer & Laptop', 'Vendor Eksternal', '081122334404', 'Jl. Purnawarman No. 22, Bandung'),
(5, 'Tim Teknisi Jaringan Prodi', 'Internal Kampus', '081122334405', 'Lab Jaringan Gedung B Lt. 2');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_katalog_aset_tersedia`
-- (See below for the actual view)
--
CREATE TABLE `v_katalog_aset_tersedia` (
`id_unit_barang` int
,`kode_inventaris` varchar(40)
,`nomor_seri` varchar(60)
,`tahun_pengadaan` year
,`kondisi_fisik` enum('Baik','Rusak Ringan','Rusak Berat')
,`status_ketersediaan` enum('Tersedia','Dipinjam','Dalam Perbaikan','Dihapus')
,`id_barang` int
,`kode_katalog` varchar(30)
,`nama_barang` varchar(120)
,`merk_tipe` varchar(80)
,`maks_hari_pinjam` int
,`boleh_dipinjam_mahasiswa` tinyint(1)
,`nama_kategori` varchar(80)
,`unit_pemilik` varchar(100)
,`kode_ruangan` varchar(20)
,`nama_ruangan` varchar(100)
,`nama_gedung` varchar(100)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_rekap_peminjaman_lengkap`
-- (See below for the actual view)
--
CREATE TABLE `v_rekap_peminjaman_lengkap` (
`id_peminjaman` int
,`kode_booking` varchar(30)
,`nim_nip` varchar(25)
,`nama_peminjam` varchar(100)
,`nama_kegiatan` varchar(80)
,`judul_kegiatan` varchar(150)
,`waktu_mulai` datetime
,`waktu_selesai` datetime
,`status_peminjaman` enum('Menunggu Verifikasi','Disetujui','Ditolak','Sedang Berlangsung','Selesai','Dibatalkan')
,`daftar_ruangan` text
,`daftar_barang` text
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `kode_katalog` (`kode_katalog`),
  ADD KEY `fk_barang_kategori` (`id_kategori_barang`);

--
-- Indexes for table `catatan_pelanggaran`
--
ALTER TABLE `catatan_pelanggaran`
  ADD PRIMARY KEY (`id_catatan_pelanggaran`),
  ADD KEY `fk_cp_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_cp_jenis` (`id_jenis_pelanggaran`),
  ADD KEY `fk_cp_pencatat` (`dicatat_oleh`);

--
-- Indexes for table `detail_aset_rusak`
--
ALTER TABLE `detail_aset_rusak`
  ADD PRIMARY KEY (`id_detail_rusak`),
  ADD KEY `fk_dar_laporan` (`id_laporan_kerusakan`),
  ADD KEY `fk_dar_unit_barang` (`id_unit_barang`),
  ADD KEY `fk_dar_fasilitas` (`id_detail_fasilitas`);

--
-- Indexes for table `detail_fasilitas_ruangan`
--
ALTER TABLE `detail_fasilitas_ruangan`
  ADD PRIMARY KEY (`id_detail_fasilitas`),
  ADD KEY `fk_dfr_ruangan` (`id_ruangan`),
  ADD KEY `fk_dfr_fasilitas` (`id_fasilitas`);

--
-- Indexes for table `detail_pinjam_barang`
--
ALTER TABLE `detail_pinjam_barang`
  ADD PRIMARY KEY (`id_detail_pinjam_barang`),
  ADD KEY `fk_dpb_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_dpb_unit_barang` (`id_unit_barang`);

--
-- Indexes for table `detail_pinjam_ruangan`
--
ALTER TABLE `detail_pinjam_ruangan`
  ADD PRIMARY KEY (`id_detail_pinjam_ruangan`),
  ADD KEY `fk_dpr_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_dpr_ruangan` (`id_ruangan`);

--
-- Indexes for table `dokumen_pendukung`
--
ALTER TABLE `dokumen_pendukung`
  ADD PRIMARY KEY (`id_dokumen`),
  ADD KEY `fk_dok_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_dok_verifikator` (`diverifikasi_oleh`);

--
-- Indexes for table `fasilitas_ruangan`
--
ALTER TABLE `fasilitas_ruangan`
  ADD PRIMARY KEY (`id_fasilitas`),
  ADD UNIQUE KEY `nama_fasilitas` (`nama_fasilitas`);

--
-- Indexes for table `gedung_lokasi`
--
ALTER TABLE `gedung_lokasi`
  ADD PRIMARY KEY (`id_gedung`),
  ADD UNIQUE KEY `kode_gedung` (`kode_gedung`);

--
-- Indexes for table `jadwal_kuliah_tetap`
--
ALTER TABLE `jadwal_kuliah_tetap`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD KEY `fk_jadwal_ruangan` (`id_ruangan`);

--
-- Indexes for table `jenis_kegiatan`
--
ALTER TABLE `jenis_kegiatan`
  ADD PRIMARY KEY (`id_jenis_kegiatan`),
  ADD UNIQUE KEY `nama_kegiatan` (`nama_kegiatan`);

--
-- Indexes for table `jenis_pelanggaran`
--
ALTER TABLE `jenis_pelanggaran`
  ADD PRIMARY KEY (`id_jenis_pelanggaran`),
  ADD UNIQUE KEY `nama_pelanggaran` (`nama_pelanggaran`);

--
-- Indexes for table `kategori_barang`
--
ALTER TABLE `kategori_barang`
  ADD PRIMARY KEY (`id_kategori_barang`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `kategori_kerusakan`
--
ALTER TABLE `kategori_kerusakan`
  ADD PRIMARY KEY (`id_kategori_kerusakan`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `kategori_pengaduan`
--
ALTER TABLE `kategori_pengaduan`
  ADD PRIMARY KEY (`id_kategori_pengaduan`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `lampiran_pengaduan`
--
ALTER TABLE `lampiran_pengaduan`
  ADD PRIMARY KEY (`id_lampiran`),
  ADD KEY `fk_lampiran_aduan` (`id_pengaduan`);

--
-- Indexes for table `laporan_kerusakan`
--
ALTER TABLE `laporan_kerusakan`
  ADD PRIMARY KEY (`id_laporan_kerusakan`),
  ADD UNIQUE KEY `kode_laporan` (`kode_laporan`),
  ADD KEY `fk_lk_kategori` (`id_kategori_kerusakan`),
  ADD KEY `fk_lk_pelapor` (`id_pelapor`),
  ADD KEY `fk_lk_peminjaman` (`id_peminjaman`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `fk_notif_pengguna` (`id_pengguna`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD UNIQUE KEY `kode_booking` (`kode_booking`),
  ADD KEY `fk_pinjam_peminjam` (`id_peminjam`),
  ADD KEY `fk_pinjam_kegiatan` (`id_jenis_kegiatan`);

--
-- Indexes for table `penanggung_jawab_unit`
--
ALTER TABLE `penanggung_jawab_unit`
  ADD PRIMARY KEY (`id_pj_unit`),
  ADD KEY `fk_pju_pengguna` (`id_pengguna`),
  ADD KEY `fk_pju_unit` (`id_unit`);

--
-- Indexes for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD PRIMARY KEY (`id_pengaduan`),
  ADD UNIQUE KEY `nomor_tiket` (`nomor_tiket`),
  ADD KEY `fk_aduan_pelapor` (`id_pelapor`),
  ADD KEY `fk_aduan_kategori` (`id_kategori_pengaduan`);

--
-- Indexes for table `pengaduan_terkait_aset`
--
ALTER TABLE `pengaduan_terkait_aset`
  ADD PRIMARY KEY (`id_pengaduan_aset`),
  ADD KEY `fk_pta_aduan` (`id_pengaduan`),
  ADD KEY `fk_pta_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_pta_unit_barang` (`id_unit_barang`),
  ADD KEY `fk_pta_ruangan` (`id_ruangan`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `nim_nip` (`nim_nip`),
  ADD UNIQUE KEY `email_kampus` (`email_kampus`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `pengguna_role`
--
ALTER TABLE `pengguna_role`
  ADD PRIMARY KEY (`id_pengguna_role`),
  ADD UNIQUE KEY `uq_pengguna_role` (`id_pengguna`,`id_role`),
  ADD KEY `fk_pr_role` (`id_role`);

--
-- Indexes for table `penghapusan_aset`
--
ALTER TABLE `penghapusan_aset`
  ADD PRIMARY KEY (`id_penghapusan`),
  ADD UNIQUE KEY `nomor_ba_afkir` (`nomor_ba_afkir`),
  ADD UNIQUE KEY `id_unit_barang` (`id_unit_barang`),
  ADD KEY `fk_afkir_laporan` (`id_laporan_kerusakan`),
  ADD KEY `fk_afkir_approver` (`disetujui_oleh`);

--
-- Indexes for table `perbaikan_aset`
--
ALTER TABLE `perbaikan_aset`
  ADD PRIMARY KEY (`id_perbaikan`),
  ADD KEY `fk_pa_laporan` (`id_laporan_kerusakan`),
  ADD KEY `fk_pa_vendor` (`id_vendor`),
  ADD KEY `fk_pa_pj` (`id_penanggung_jawab`);

--
-- Indexes for table `permission`
--
ALTER TABLE `permission`
  ADD PRIMARY KEY (`id_permission`),
  ADD UNIQUE KEY `kode_permission` (`kode_permission`);

--
-- Indexes for table `persetujuan_peminjaman`
--
ALTER TABLE `persetujuan_peminjaman`
  ADD PRIMARY KEY (`id_persetujuan`),
  ADD KEY `fk_pp_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_pp_approver` (`id_approver`);

--
-- Indexes for table `riwayat_login`
--
ALTER TABLE `riwayat_login`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_rl_pengguna` (`id_pengguna`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`id_role`),
  ADD UNIQUE KEY `nama_role` (`nama_role`);

--
-- Indexes for table `role_permission`
--
ALTER TABLE `role_permission`
  ADD PRIMARY KEY (`id_role_permission`),
  ADD UNIQUE KEY `uq_role_permission` (`id_role`,`id_permission`),
  ADD KEY `fk_rp_permission` (`id_permission`);

--
-- Indexes for table `ruangan`
--
ALTER TABLE `ruangan`
  ADD PRIMARY KEY (`id_ruangan`),
  ADD UNIQUE KEY `kode_ruangan` (`kode_ruangan`),
  ADD KEY `fk_ruangan_gedung` (`id_gedung`),
  ADD KEY `fk_ruangan_unit` (`id_unit`);

--
-- Indexes for table `sanksi_pengguna`
--
ALTER TABLE `sanksi_pengguna`
  ADD PRIMARY KEY (`id_sanksi`),
  ADD UNIQUE KEY `id_catatan_pelanggaran` (`id_catatan_pelanggaran`),
  ADD KEY `fk_sp_pengguna` (`id_pengguna`);

--
-- Indexes for table `serah_terima_aset`
--
ALTER TABLE `serah_terima_aset`
  ADD PRIMARY KEY (`id_serah_terima`),
  ADD UNIQUE KEY `id_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_sta_petugas_serah` (`id_petugas_serah`),
  ADD KEY `fk_sta_petugas_terima` (`id_petugas_terima`);

--
-- Indexes for table `tindak_lanjut_pengaduan`
--
ALTER TABLE `tindak_lanjut_pengaduan`
  ADD PRIMARY KEY (`id_tindak_lanjut`),
  ADD KEY `fk_tlp_aduan` (`id_pengaduan`),
  ADD KEY `fk_tlp_petugas` (`id_petugas`),
  ADD KEY `fk_tlp_laporan` (`id_laporan_kerusakan`);

--
-- Indexes for table `unit_bagian`
--
ALTER TABLE `unit_bagian`
  ADD PRIMARY KEY (`id_unit`),
  ADD UNIQUE KEY `kode_unit` (`kode_unit`);

--
-- Indexes for table `unit_barang`
--
ALTER TABLE `unit_barang`
  ADD PRIMARY KEY (`id_unit_barang`),
  ADD UNIQUE KEY `kode_inventaris` (`kode_inventaris`),
  ADD KEY `fk_ub_barang` (`id_barang`),
  ADD KEY `fk_ub_unit` (`id_unit`),
  ADD KEY `fk_ub_ruangan` (`id_ruangan`);

--
-- Indexes for table `vendor_teknisi`
--
ALTER TABLE `vendor_teknisi`
  ADD PRIMARY KEY (`id_vendor`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `catatan_pelanggaran`
--
ALTER TABLE `catatan_pelanggaran`
  MODIFY `id_catatan_pelanggaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `detail_aset_rusak`
--
ALTER TABLE `detail_aset_rusak`
  MODIFY `id_detail_rusak` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `detail_fasilitas_ruangan`
--
ALTER TABLE `detail_fasilitas_ruangan`
  MODIFY `id_detail_fasilitas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `detail_pinjam_barang`
--
ALTER TABLE `detail_pinjam_barang`
  MODIFY `id_detail_pinjam_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `detail_pinjam_ruangan`
--
ALTER TABLE `detail_pinjam_ruangan`
  MODIFY `id_detail_pinjam_ruangan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `dokumen_pendukung`
--
ALTER TABLE `dokumen_pendukung`
  MODIFY `id_dokumen` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `fasilitas_ruangan`
--
ALTER TABLE `fasilitas_ruangan`
  MODIFY `id_fasilitas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `gedung_lokasi`
--
ALTER TABLE `gedung_lokasi`
  MODIFY `id_gedung` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `jadwal_kuliah_tetap`
--
ALTER TABLE `jadwal_kuliah_tetap`
  MODIFY `id_jadwal` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `jenis_kegiatan`
--
ALTER TABLE `jenis_kegiatan`
  MODIFY `id_jenis_kegiatan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `jenis_pelanggaran`
--
ALTER TABLE `jenis_pelanggaran`
  MODIFY `id_jenis_pelanggaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kategori_barang`
--
ALTER TABLE `kategori_barang`
  MODIFY `id_kategori_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kategori_kerusakan`
--
ALTER TABLE `kategori_kerusakan`
  MODIFY `id_kategori_kerusakan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `kategori_pengaduan`
--
ALTER TABLE `kategori_pengaduan`
  MODIFY `id_kategori_pengaduan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `lampiran_pengaduan`
--
ALTER TABLE `lampiran_pengaduan`
  MODIFY `id_lampiran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `laporan_kerusakan`
--
ALTER TABLE `laporan_kerusakan`
  MODIFY `id_laporan_kerusakan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=208;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `penanggung_jawab_unit`
--
ALTER TABLE `penanggung_jawab_unit`
  MODIFY `id_pj_unit` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pengaduan`
--
ALTER TABLE `pengaduan`
  MODIFY `id_pengaduan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `pengaduan_terkait_aset`
--
ALTER TABLE `pengaduan_terkait_aset`
  MODIFY `id_pengaduan_aset` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `pengguna_role`
--
ALTER TABLE `pengguna_role`
  MODIFY `id_pengguna_role` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `penghapusan_aset`
--
ALTER TABLE `penghapusan_aset`
  MODIFY `id_penghapusan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `perbaikan_aset`
--
ALTER TABLE `perbaikan_aset`
  MODIFY `id_perbaikan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `permission`
--
ALTER TABLE `permission`
  MODIFY `id_permission` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `persetujuan_peminjaman`
--
ALTER TABLE `persetujuan_peminjaman`
  MODIFY `id_persetujuan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `riwayat_login`
--
ALTER TABLE `riwayat_login`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=203;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `id_role` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `role_permission`
--
ALTER TABLE `role_permission`
  MODIFY `id_role_permission` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `ruangan`
--
ALTER TABLE `ruangan`
  MODIFY `id_ruangan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sanksi_pengguna`
--
ALTER TABLE `sanksi_pengguna`
  MODIFY `id_sanksi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `serah_terima_aset`
--
ALTER TABLE `serah_terima_aset`
  MODIFY `id_serah_terima` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `tindak_lanjut_pengaduan`
--
ALTER TABLE `tindak_lanjut_pengaduan`
  MODIFY `id_tindak_lanjut` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `unit_bagian`
--
ALTER TABLE `unit_bagian`
  MODIFY `id_unit` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `unit_barang`
--
ALTER TABLE `unit_barang`
  MODIFY `id_unit_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `vendor_teknisi`
--
ALTER TABLE `vendor_teknisi`
  MODIFY `id_vendor` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

-- --------------------------------------------------------

--
-- Structure for view `v_katalog_aset_tersedia`
--
DROP TABLE IF EXISTS `v_katalog_aset_tersedia`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_katalog_aset_tersedia`  AS SELECT `ub`.`id_unit_barang` AS `id_unit_barang`, `ub`.`kode_inventaris` AS `kode_inventaris`, `ub`.`nomor_seri` AS `nomor_seri`, `ub`.`tahun_pengadaan` AS `tahun_pengadaan`, `ub`.`kondisi_fisik` AS `kondisi_fisik`, `ub`.`status_ketersediaan` AS `status_ketersediaan`, `b`.`id_barang` AS `id_barang`, `b`.`kode_katalog` AS `kode_katalog`, `b`.`nama_barang` AS `nama_barang`, `b`.`merk_tipe` AS `merk_tipe`, `b`.`maks_hari_pinjam` AS `maks_hari_pinjam`, `b`.`boleh_dipinjam_mahasiswa` AS `boleh_dipinjam_mahasiswa`, `kb`.`nama_kategori` AS `nama_kategori`, `u`.`nama_unit` AS `unit_pemilik`, `r`.`kode_ruangan` AS `kode_ruangan`, `r`.`nama_ruangan` AS `nama_ruangan`, `g`.`nama_gedung` AS `nama_gedung` FROM (((((`unit_barang` `ub` join `barang` `b` on((`ub`.`id_barang` = `b`.`id_barang`))) join `kategori_barang` `kb` on((`b`.`id_kategori_barang` = `kb`.`id_kategori_barang`))) join `unit_bagian` `u` on((`ub`.`id_unit` = `u`.`id_unit`))) left join `ruangan` `r` on((`ub`.`id_ruangan` = `r`.`id_ruangan`))) left join `gedung_lokasi` `g` on((`r`.`id_gedung` = `g`.`id_gedung`))) WHERE ((`ub`.`kondisi_fisik` = 'Baik') AND (`ub`.`status_ketersediaan` = 'Tersedia')) ;

-- --------------------------------------------------------

--
-- Structure for view `v_rekap_peminjaman_lengkap`
--
DROP TABLE IF EXISTS `v_rekap_peminjaman_lengkap`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_rekap_peminjaman_lengkap`  AS SELECT `p`.`id_peminjaman` AS `id_peminjaman`, `p`.`kode_booking` AS `kode_booking`, `pg`.`nim_nip` AS `nim_nip`, `pg`.`nama_lengkap` AS `nama_peminjam`, `jk`.`nama_kegiatan` AS `nama_kegiatan`, `p`.`judul_kegiatan` AS `judul_kegiatan`, `p`.`waktu_mulai` AS `waktu_mulai`, `p`.`waktu_selesai` AS `waktu_selesai`, `p`.`status_peminjaman` AS `status_peminjaman`, group_concat(distinct `r`.`nama_ruangan` separator ', ') AS `daftar_ruangan`, group_concat(distinct concat(`b`.`nama_barang`,' (',`ub`.`kode_inventaris`,')') separator ', ') AS `daftar_barang` FROM (((((((`peminjaman` `p` join `pengguna` `pg` on((`p`.`id_peminjam` = `pg`.`id_pengguna`))) join `jenis_kegiatan` `jk` on((`p`.`id_jenis_kegiatan` = `jk`.`id_jenis_kegiatan`))) left join `detail_pinjam_ruangan` `dpr` on((`p`.`id_peminjaman` = `dpr`.`id_peminjaman`))) left join `ruangan` `r` on((`dpr`.`id_ruangan` = `r`.`id_ruangan`))) left join `detail_pinjam_barang` `dpb` on((`p`.`id_peminjaman` = `dpb`.`id_peminjaman`))) left join `unit_barang` `ub` on((`dpb`.`id_unit_barang` = `ub`.`id_unit_barang`))) left join `barang` `b` on((`ub`.`id_barang` = `b`.`id_barang`))) GROUP BY `p`.`id_peminjaman` ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori_barang`) REFERENCES `kategori_barang` (`id_kategori_barang`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `catatan_pelanggaran`
--
ALTER TABLE `catatan_pelanggaran`
  ADD CONSTRAINT `fk_cp_jenis` FOREIGN KEY (`id_jenis_pelanggaran`) REFERENCES `jenis_pelanggaran` (`id_jenis_pelanggaran`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cp_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cp_pencatat` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `detail_aset_rusak`
--
ALTER TABLE `detail_aset_rusak`
  ADD CONSTRAINT `fk_dar_fasilitas` FOREIGN KEY (`id_detail_fasilitas`) REFERENCES `detail_fasilitas_ruangan` (`id_detail_fasilitas`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dar_laporan` FOREIGN KEY (`id_laporan_kerusakan`) REFERENCES `laporan_kerusakan` (`id_laporan_kerusakan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dar_unit_barang` FOREIGN KEY (`id_unit_barang`) REFERENCES `unit_barang` (`id_unit_barang`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `detail_fasilitas_ruangan`
--
ALTER TABLE `detail_fasilitas_ruangan`
  ADD CONSTRAINT `fk_dfr_fasilitas` FOREIGN KEY (`id_fasilitas`) REFERENCES `fasilitas_ruangan` (`id_fasilitas`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dfr_ruangan` FOREIGN KEY (`id_ruangan`) REFERENCES `ruangan` (`id_ruangan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `detail_pinjam_barang`
--
ALTER TABLE `detail_pinjam_barang`
  ADD CONSTRAINT `fk_dpb_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dpb_unit_barang` FOREIGN KEY (`id_unit_barang`) REFERENCES `unit_barang` (`id_unit_barang`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `detail_pinjam_ruangan`
--
ALTER TABLE `detail_pinjam_ruangan`
  ADD CONSTRAINT `fk_dpr_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dpr_ruangan` FOREIGN KEY (`id_ruangan`) REFERENCES `ruangan` (`id_ruangan`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `dokumen_pendukung`
--
ALTER TABLE `dokumen_pendukung`
  ADD CONSTRAINT `fk_dok_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_dok_verifikator` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `jadwal_kuliah_tetap`
--
ALTER TABLE `jadwal_kuliah_tetap`
  ADD CONSTRAINT `fk_jadwal_ruangan` FOREIGN KEY (`id_ruangan`) REFERENCES `ruangan` (`id_ruangan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `lampiran_pengaduan`
--
ALTER TABLE `lampiran_pengaduan`
  ADD CONSTRAINT `fk_lampiran_aduan` FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `laporan_kerusakan`
--
ALTER TABLE `laporan_kerusakan`
  ADD CONSTRAINT `fk_lk_kategori` FOREIGN KEY (`id_kategori_kerusakan`) REFERENCES `kategori_kerusakan` (`id_kategori_kerusakan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lk_pelapor` FOREIGN KEY (`id_pelapor`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_lk_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notif_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_pinjam_kegiatan` FOREIGN KEY (`id_jenis_kegiatan`) REFERENCES `jenis_kegiatan` (`id_jenis_kegiatan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pinjam_peminjam` FOREIGN KEY (`id_peminjam`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `penanggung_jawab_unit`
--
ALTER TABLE `penanggung_jawab_unit`
  ADD CONSTRAINT `fk_pju_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pju_unit` FOREIGN KEY (`id_unit`) REFERENCES `unit_bagian` (`id_unit`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD CONSTRAINT `fk_aduan_kategori` FOREIGN KEY (`id_kategori_pengaduan`) REFERENCES `kategori_pengaduan` (`id_kategori_pengaduan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_aduan_pelapor` FOREIGN KEY (`id_pelapor`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `pengaduan_terkait_aset`
--
ALTER TABLE `pengaduan_terkait_aset`
  ADD CONSTRAINT `fk_pta_aduan` FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pta_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pta_ruangan` FOREIGN KEY (`id_ruangan`) REFERENCES `ruangan` (`id_ruangan`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pta_unit_barang` FOREIGN KEY (`id_unit_barang`) REFERENCES `unit_barang` (`id_unit_barang`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `pengguna_role`
--
ALTER TABLE `pengguna_role`
  ADD CONSTRAINT `fk_pr_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pr_role` FOREIGN KEY (`id_role`) REFERENCES `role` (`id_role`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `penghapusan_aset`
--
ALTER TABLE `penghapusan_aset`
  ADD CONSTRAINT `fk_afkir_approver` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_afkir_laporan` FOREIGN KEY (`id_laporan_kerusakan`) REFERENCES `laporan_kerusakan` (`id_laporan_kerusakan`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_afkir_unit_barang` FOREIGN KEY (`id_unit_barang`) REFERENCES `unit_barang` (`id_unit_barang`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `perbaikan_aset`
--
ALTER TABLE `perbaikan_aset`
  ADD CONSTRAINT `fk_pa_laporan` FOREIGN KEY (`id_laporan_kerusakan`) REFERENCES `laporan_kerusakan` (`id_laporan_kerusakan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pa_pj` FOREIGN KEY (`id_penanggung_jawab`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pa_vendor` FOREIGN KEY (`id_vendor`) REFERENCES `vendor_teknisi` (`id_vendor`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `persetujuan_peminjaman`
--
ALTER TABLE `persetujuan_peminjaman`
  ADD CONSTRAINT `fk_pp_approver` FOREIGN KEY (`id_approver`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pp_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `riwayat_login`
--
ALTER TABLE `riwayat_login`
  ADD CONSTRAINT `fk_rl_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `role_permission`
--
ALTER TABLE `role_permission`
  ADD CONSTRAINT `fk_rp_permission` FOREIGN KEY (`id_permission`) REFERENCES `permission` (`id_permission`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rp_role` FOREIGN KEY (`id_role`) REFERENCES `role` (`id_role`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `ruangan`
--
ALTER TABLE `ruangan`
  ADD CONSTRAINT `fk_ruangan_gedung` FOREIGN KEY (`id_gedung`) REFERENCES `gedung_lokasi` (`id_gedung`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ruangan_unit` FOREIGN KEY (`id_unit`) REFERENCES `unit_bagian` (`id_unit`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `sanksi_pengguna`
--
ALTER TABLE `sanksi_pengguna`
  ADD CONSTRAINT `fk_sp_catatan` FOREIGN KEY (`id_catatan_pelanggaran`) REFERENCES `catatan_pelanggaran` (`id_catatan_pelanggaran`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sp_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `serah_terima_aset`
--
ALTER TABLE `serah_terima_aset`
  ADD CONSTRAINT `fk_sta_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sta_petugas_serah` FOREIGN KEY (`id_petugas_serah`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sta_petugas_terima` FOREIGN KEY (`id_petugas_terima`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `tindak_lanjut_pengaduan`
--
ALTER TABLE `tindak_lanjut_pengaduan`
  ADD CONSTRAINT `fk_tlp_aduan` FOREIGN KEY (`id_pengaduan`) REFERENCES `pengaduan` (`id_pengaduan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tlp_laporan` FOREIGN KEY (`id_laporan_kerusakan`) REFERENCES `laporan_kerusakan` (`id_laporan_kerusakan`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tlp_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `unit_barang`
--
ALTER TABLE `unit_barang`
  ADD CONSTRAINT `fk_ub_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ub_ruangan` FOREIGN KEY (`id_ruangan`) REFERENCES `ruangan` (`id_ruangan`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ub_unit` FOREIGN KEY (`id_unit`) REFERENCES `unit_bagian` (`id_unit`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
