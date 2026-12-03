-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 25, 2026 at 04:09 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `penagihan`
--

-- --------------------------------------------------------

--
-- Table structure for table `distribusisurat`
--

CREATE TABLE `distribusisurat` (
  `id` int(11) NOT NULL,
  `tanggal` date DEFAULT NULL,
  `durasi` int(11) DEFAULT NULL,
  `nopol` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `desa` varchar(100) DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `pkb` decimal(14,2) DEFAULT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  `hari` date DEFAULT NULL,
  `hasil_dl` varchar(255) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `distribusisurat`
--

INSERT INTO `distribusisurat` (`id`, `tanggal`, `durasi`, `nopol`, `alamat`, `desa`, `kecamatan`, `pkb`, `user_id`, `hari`, `hasil_dl`, `foto`) VALUES
(11, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(12, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(14, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(15, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(16, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(17, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(18, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(20, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(21, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(22, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(23, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(24, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(25, '2026-03-30', NULL, 'AE9822WG', 'Jl Imam Bonjol 92A', 'Krajan', 'Ponorogo', 4930000.00, '199712132025041004', '2026-03-31', 'x', '[\"1781163990_1_pp pak samson 2.png\",\"1781163990_2_pp pak samson.png\"]'),
(26, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(27, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(28, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(29, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(30, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(32, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(33, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(34, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(35, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(36, '1970-01-01', NULL, '', '', '', '', 0.00, '', '1970-01-01', '', NULL),
(37, '2026-03-20', NULL, 'AE1109BB', 'JUANDA', 'S', 'A', 100000.00, '199712132025041000', '1970-01-01', '', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `gropyokan`
--

CREATE TABLE `gropyokan` (
  `id` int(11) NOT NULL,
  `tanggal` date DEFAULT NULL,
  `durasi` int(11) DEFAULT NULL,
  `nopol` varchar(20) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `desa` varchar(100) DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `pkb` decimal(14,2) DEFAULT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  `hari` varchar(20) DEFAULT NULL,
  `hasil_dl` varchar(255) DEFAULT NULL,
  `foto` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `gropyokan`
--

INSERT INTO `gropyokan` (`id`, `tanggal`, `durasi`, `nopol`, `alamat`, `desa`, `kecamatan`, `pkb`, `user_id`, `hari`, `hasil_dl`, `foto`) VALUES
(3, '2026-03-26', NULL, 'AE9190WW', 'Jl Juanda 80', 'Tonatan', 'Ponorogo', 3500000.00, '199712132025041004', '2026-03-31', 'tambah waktu 2 hari', '[\"1781167044_0_WhatsApp Image 2026-05-22 at 15.49.04.jpeg\",\"1781167094_0_rekap notice kasir 2302 januari - maret 2026.png\",\"1781167094_1_penagihan 22.04.2026.jpeg\",\"1781167094_2_WhatsApp Image 2026-04-09 at 07.55.35.jpeg\"]');

-- --------------------------------------------------------

--
-- Table structure for table `opgab`
--

CREATE TABLE `opgab` (
  `id` int(11) NOT NULL,
  `tanggal` date DEFAULT NULL,
  `judul` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `foto` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `opgab`
--

INSERT INTO `opgab` (`id`, `tanggal`, `judul`, `keterangan`, `foto`) VALUES
(3, '2026-02-04', 'OPERASI SEMERU - Tambakbayan Ponorogo', NULL, '[\"1775446293_0_Salinan IMG_0276.JPG\",\"1775446293_1_Salinan IMG_20250715_074302.jpg\",\"1775785549_0_1775785177_0_SS FERDI.pdf\",\"1775785569_0_Password SIAPP (1).xlsx\",\"1775785938_0_NOTULENSI SEMINAR AKTUALISASI (2).docx\"]');

-- --------------------------------------------------------

--
-- Table structure for table `sosialisasi`
--

CREATE TABLE `sosialisasi` (
  `id` int(11) NOT NULL,
  `tanggal` date DEFAULT NULL,
  `judul` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `foto` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `sosialisasi`
--

INSERT INTO `sosialisasi` (`id`, `tanggal`, `judul`, `keterangan`, `foto`) VALUES
(2, '2026-01-29', 'SOSIALISASI OPSEN 2026 - Kecamatan Slahung', NULL, '[\"1775446903_0_WhatsApp Image 2025-09-02 at 09.42.41_f2792048.jpg\",\"1775446903_1_WhatsApp Image 2025-09-02 at 09.42.42_f26b2b31.jpg\"]');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `username`, `nama`, `password`, `role`) VALUES
(1, '199712132025041004', 'FERDINAN OKY FAHRERRI', '$2y$10$u20TkytQGDvNY1k064FYaeT1VmP7rosc25oSpEOZNokVMWhcb018W', 'admin'),
(3, '120240919840520103096', 'AGUS KURNIA DINARIANTO, S. ST', '$2y$10$ULYUmKx95IRDc/34D0ut0u.rZnypAiy0VlpqCL3bkWbRBlp6h9xsS', 'user'),
(4, '120080719910120143082', 'ANNEKE LUTFI WITDAYANTI', '$2y$10$Kb5ghjXbkO8R/nQBlqiIXeqjJu5k8IRNIxAvpe.5qbts//C274pFK', 'user'),
(5, '198203142010011007', 'BAGUS WIRA WARDHANA', '$2y$10$DHn3lskHf5hNjjfq.JiPXOKbyMO0oNZbLnXpoIkyrz6JxeZ52gJIu', 'admin'),
(6, '120311019950120143099', 'DENDI EKA PRATAMA', '$2y$10$cSIeLURdsph9IePb5/oHRuVhEjJcZmVvPwSapbc9Of9UPMtHYVFLi', 'user'),
(7, '198211022011011009', 'DIAN WISNU WARDHANA', '$2y$10$vwk0OOGmqi7JVvsISoSwaeo63ovV.JazfHImuBKhjDdQZaqsNRMDa', 'user'),
(8, '120120119840420113100', 'DONI EKO WULANDONO', '$2y$10$2axOdELRieG8w5cFes04H.w3vrx0V/j4K3o19sjQEhN7Vp0b1Po6y', 'user'),
(9, '120030819860120153447', 'ENDRO CAHYONO', '$2y$10$SPgXj3uaL2smsOl8PePOy.0.q.C7HG6YN.dHSITdyKEouuC7l2cPq', 'user'),
(10, '120100719850720073171', 'ERNA ERAWATI, A.Md', '$2y$10$l8HumvUmzcTZhBxdfCpdqOSjz0UOz/Wtq/WEtsJepPfVdM2YIO5fe', 'user'),
(11, '199904092022022001', 'FELINA WILINDRA, A.Md.A.Pj.', '$2y$10$sEZ.k8tv27I7u3KesgNFmu2L1IZLt.iI5ydiQWepXb6dxr8loODW6', 'user'),
(12, '199304282022042001', 'FIFTAH ANTI ROHMATUN FARIDAH, A.Md', '$2y$10$HX48BxC21Y.bmw0Q51cROueRdPhJYFj5.eVbkK91WH2phTaTc9BN6', 'user'),
(13, '120210119810520103086', 'FUAD ARIWIYANTO', '$2y$10$G4Jj3WdqWJsr1IOrY7w1AefrEI7uIRniD.0JikuiYOipEL0tNv.Ri', 'user'),
(14, '199404072025041004', 'GALANG BUDI PRAYOGA', '$2y$10$W.0DBArZroQU5SKVWvVEq.1nq.wcticjGeW/DoqzFl.GHYP0lUv12', 'user'),
(15, '120080719870220153452', 'HENDRA YULIANTO', '$2y$10$evLEJzL..ITRX6KwI39fLuUH75uS4AlebZAB/kAZ0.KpoxQvS/xZi', 'user'),
(16, '120200219860520103102', 'HENDY FATCHURROHMAN', '$2y$10$end1OZuCu/vp6uUxwe938uOBcsicDJBnrTurFpZ6NarsjLW2VDVLe', 'user'),
(17, '120290519890520103103', 'IBRAHIM FAFDULLAH', '$2y$10$Vba9dOHQHCadLY8XQzMzOerZMJbgA4FlgZ2HCjl2iwc4VDYEvsURi', 'user'),
(18, '120200719730520103104', 'IWAN SUBIANTO', '$2y$10$d5d/LWCZru2MpV1FW0Vjw.xzOQ9zvSIRpChdRWW4biXH6z/VmugtO', 'user'),
(19, '197408282002121009', 'MUH SAINI', '$2y$10$UfXx3BduQF/hJrM0fuZe1e.nP8bE1Q8Y3tyv0TgAeVpZjnf1QbMQO', 'user'),
(20, '199910162025042007', 'NUR HANIF', '$2y$10$DsCIYXKy0SlK1ysNEG/feeo0gjL2OKb5qPCY0W7WlQSp5OrBOxKeO', 'user'),
(21, '202050619900120189594', 'PANDU PRATAMA', '$2y$10$1oLnEkHEnONvsuyVETPHKuGaiBeJBjx78L4abPVe9CXALnJhaQRUu', 'user'),
(22, '120270219840120102971', 'PARAMITA DEVI C.P., SE', '$2y$10$.fdhMJN2pBi3p9AgrCbdU.pN84mURH3rt4zoPMFrLMFQ2WAxr4d.6', 'user'),
(23, '199508172025041005', 'PASCAL PRAHARDHIKA', '$2y$10$CWUAdn0RT8j5MqURDfRupeezD1mB1UNpyzodjVnEMTTyNlZ0EEeb2', 'user'),
(24, '120280319790320093106', 'PURWONO MINTARKO', '$2y$10$oAMQhaH4H8JkciMvNiN/re1u9BV7vRtXgsuDCt83WF1ditLEf/HzC', 'user'),
(25, '200009252022022001', 'RACHMA IGALAROSA WILANDA, A.Md.A.Pj.', '$2y$10$AsDZn2q.DIvTOQUgwpm51eLfp9NXTZSQo3exK6CPI3zt9YS7V7xg6', 'user'),
(26, '120210619840120143090', 'RADEN TRI BAGUS JUNIANSYAH', '$2y$10$nKFbPABjsQ4Y.KUvfao5RefAX/7u5zRnWlZ2nW4HLnZqIdFOhIHNm', 'user'),
(27, '199709142025042003', 'RIKA NURHANIPAH', '$2y$10$0nCRLm6C7M25WWIr477gOOTL5h.Le0Rff8CYre8aAE5S/S6sEY..y', 'user'),
(28, '120240719730220113079', 'RUDI HENDRIONO', '$2y$10$gAjCy68.2XPEqNpb0IQS/.cD3OIL/czzCeK4GJUzzDKRYtNRJihOW', 'user'),
(29, '199610102025042007', 'SOFFY ENDIKA AYU SARLIM', '$2y$10$pz/9DOWOTtxTOHQ.CaIUvuW7Dk1Kcw0ylcJ7zLUZOVUm97s7wDIna', 'user'),
(30, '120170319720220113108', 'SOFIAN HARTOYO', '$2y$10$AejyuBYPFykmfEzrX8DsruesZtERvp0H0H1bk/ZRe8XLkOcXrlay6', 'user'),
(31, '197005242010011002', 'SUPRIADI', '$2y$10$5.mRxFQ1VT.JqbX2rf37wOSE7t3XAHhMaGzoCTsjCJ6dvQnlIukA2', 'user'),
(32, '198501292015032001', 'YEDDA ARAFIYANURI', '$2y$10$7egfg1pjyDEYCLhek/32m.2IsFZz2rNDh0wS4puWEnsjyrmuiLo02', 'user');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `distribusisurat`
--
ALTER TABLE `distribusisurat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user_distribusi` (`user_id`);

--
-- Indexes for table `gropyokan`
--
ALTER TABLE `gropyokan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user_gropyokan` (`user_id`);

--
-- Indexes for table `opgab`
--
ALTER TABLE `opgab`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sosialisasi`
--
ALTER TABLE `sosialisasi`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `distribusisurat`
--
ALTER TABLE `distribusisurat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `gropyokan`
--
ALTER TABLE `gropyokan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `opgab`
--
ALTER TABLE `opgab`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `sosialisasi`
--
ALTER TABLE `sosialisasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
