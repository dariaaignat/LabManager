-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Gazdă: 127.0.0.1
-- Timp de generare: mai 07, 2026 la 02:21 PM
-- Versiune server: 10.4.32-MariaDB
-- Versiune PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Bază de date: `lims_db`
--

DELIMITER $$
--
-- Proceduri
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_recalc_total_comanda` (IN `p_id_comanda` INT)   BEGIN
  UPDATE comenzi c
  JOIN (
    SELECT p.id_comanda, COALESCE(SUM(pa.pret_unitar),0) AS suma
    FROM probe p
    LEFT JOIN probe_analize pa ON pa.id_proba = p.id
    WHERE p.id_comanda = p_id_comanda
    GROUP BY p.id_comanda
  ) x ON x.id_comanda = c.id
  SET c.total = x.suma
  WHERE c.id = p_id_comanda;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `analize`
--

CREATE TABLE `analize` (
  `id` int(11) NOT NULL,
  `denumire` varchar(150) NOT NULL,
  `cod_analiza` varchar(20) DEFAULT NULL,
  `tarif` decimal(10,2) NOT NULL,
  `departament` enum('microbiologie','chimie') DEFAULT 'microbiologie',
  `mediu_cultura` varchar(100) DEFAULT NULL,
  `standard` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Eliminarea datelor din tabel `analize`
--

INSERT INTO `analize` (`id`, `denumire`, `cod_analiza`, `tarif`, `departament`, `mediu_cultura`, `standard`) VALUES
(1, 'Număr total de germeni (NTG) la 30°C', NULL, 45.00, 'microbiologie', 'PCA', 'SR EN ISO 4833-1:2014'),
(2, 'Salmonella spp.', NULL, 85.00, 'microbiologie', 'BPW / XLD', 'SR EN ISO 6579-1:2017'),
(3, 'Escherichia coli', NULL, 55.00, 'microbiologie', 'TBX', 'SR ISO 16649-2:2007'),
(4, 'Listeria monocytogenes', NULL, 95.00, 'microbiologie', 'Half-Fraser / ALOA', 'SR EN ISO 11290-1:2017'),
(5, 'Stafilococi coagulazo-pozitivi', NULL, 60.00, 'microbiologie', 'Baird-Parker', 'SR EN ISO 6888-1:2021'),
(6, 'Bacterii coliforme', NULL, 50.00, 'microbiologie', 'VRBL', 'SR ISO 4832:2009'),
(7, 'Drojdii și mucegaiuri', NULL, 55.00, 'microbiologie', 'DRBC / DG18', 'SR ISO 21527-1:2009'),
(8, 'Umiditate', NULL, 40.00, 'chimie', 'Etuva', 'SR ISO 712:2010'),
(9, 'Conținut de grăsime', NULL, 75.00, 'chimie', 'Metoda Soxhlet', 'SR ISO 1443:2008'),
(10, 'Conținut de proteine', NULL, 80.00, 'chimie', 'Metoda Kjeldahl', 'SR EN ISO 8968-1:2014'),
(11, 'Conținut de sare (NaCl)', NULL, 45.00, 'chimie', 'Metoda Mohr', 'SR ISO 1841-1:2000'),
(12, 'Indice de peroxid', NULL, 65.00, 'chimie', 'Titrare volumetrica', 'SR EN ISO 3960:2017'),
(13, 'Enterobacteriaceae', NULL, 38.00, 'microbiologie', 'VRBG', 'SR EN ISO 11290-1:2017'),
(14, 'Enterococi intestinali', NULL, 50.00, 'microbiologie', '', '');

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `analize_medii`
--

CREATE TABLE `analize_medii` (
  `id` int(11) NOT NULL,
  `id_analiza` int(11) NOT NULL,
  `mediu` varchar(100) NOT NULL,
  `etapa` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `clienti`
--

CREATE TABLE `clienti` (
  `id` int(11) NOT NULL,
  `societatea` varchar(200) NOT NULL,
  `cod_fiscal` varchar(50) DEFAULT NULL,
  `nr_reg_com` varchar(50) DEFAULT NULL,
  `adresa` varchar(250) DEFAULT NULL,
  `telefon` varchar(50) DEFAULT NULL,
  `delegat` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Eliminarea datelor din tabel `clienti`
--

INSERT INTO `clienti` (`id`, `societatea`, `cod_fiscal`, `nr_reg_com`, `adresa`, `telefon`, `delegat`, `created_at`) VALUES
(1, 'SC Lactate Sibiu SRL', 'RO12345678', 'J32/123/2020', 'Str. Fabricii nr. 10, Sibiu', '0722 123 456', 'Popescu Ion', '2025-10-12 12:26:51'),
(3, 'SC DARIA SRL', 'RO90327456', 'J32/245/989', 'Str Luptei nr.7, Cluj', '0786523456', 'Daria Andreea', '2025-10-14 13:24:47'),
(4, 'SC FRANCESCA SRL', 'RO826425', 'J32/526/789', 'Str. Siretului nr.8, Sibiu', '0734123567', 'Francesca Ignat', '2025-10-19 09:40:23'),
(5, 'SC RamFood SRL', 'RO789654', 'J32/245/989', 'Str Argesului 10', '0765234123', 'Popa Ramona', '2025-12-04 16:14:19'),
(6, 'SC MARIOLA SRL', 'Ro897567', 'J56/894/768', 'Str M.Viteazu 10', '0786546789', 'Pop Ion', '2026-02-18 14:28:02');

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `comenzi`
--

CREATE TABLE `comenzi` (
  `id` int(11) NOT NULL,
  `nr_comanda` int(11) NOT NULL,
  `id_client` int(11) NOT NULL,
  `reprezentant` varchar(150) DEFAULT NULL,
  `produs_analizat` varchar(200) NOT NULL,
  `data_fabricatie` date DEFAULT NULL,
  `data_expirare` date DEFAULT NULL,
  `cantitate_lot` varchar(100) DEFAULT NULL,
  `cantitate_receptionata` varchar(100) DEFAULT NULL,
  `nr_probe` int(11) DEFAULT 1,
  `analize_solicitate_text` varchar(300) DEFAULT NULL,
  `data_recoltare` date DEFAULT NULL,
  `data_receptionare` date DEFAULT NULL,
  `delegat` varchar(255) DEFAULT NULL,
  `data_eliberare` date DEFAULT NULL,
  `total` decimal(10,2) DEFAULT 0.00,
  `status` enum('în lucru','finalizată') DEFAULT 'în lucru'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Eliminarea datelor din tabel `comenzi`
--

INSERT INTO `comenzi` (`id`, `nr_comanda`, `id_client`, `reprezentant`, `produs_analizat`, `data_fabricatie`, `data_expirare`, `cantitate_lot`, `cantitate_receptionata`, `nr_probe`, `analize_solicitate_text`, `data_recoltare`, `data_receptionare`, `delegat`, `data_eliberare`, `total`, `status`) VALUES
(12, 21, 3, 'Daria I', '', NULL, NULL, NULL, NULL, 3, NULL, '2025-10-14', '2025-10-14', NULL, '2026-02-16', 76.00, ''),
(14, 23, 3, 'Maria D', '', NULL, NULL, NULL, NULL, 3, NULL, '2025-10-14', '2025-10-14', NULL, '2025-10-19', 1060.00, 'în lucru'),
(15, 24, 1, 'Dumitru Andrada', '', NULL, NULL, NULL, NULL, 2, NULL, '2025-10-14', '2025-10-14', NULL, '2026-02-16', 760.00, ''),
(17, 26, 3, 'Dumitru Andrada', '', NULL, NULL, NULL, NULL, 2, NULL, '2025-10-15', '2025-10-15', NULL, '2025-10-19', 630.00, 'în lucru'),
(20, 29, 3, 'Daria I', '', NULL, NULL, NULL, NULL, 2, NULL, '2025-10-18', '2025-10-18', NULL, '2025-10-27', 760.00, ''),
(21, 30, 4, 'Francesca Ignat', '', NULL, NULL, NULL, NULL, 2, NULL, '2025-10-19', '2025-10-19', NULL, '2025-10-27', 256.00, ''),
(22, 31, 4, 'Francesca Ignat', '', NULL, NULL, NULL, NULL, 2, NULL, '2025-10-19', '2025-10-19', NULL, '2025-10-27', 228.00, ''),
(23, 32, 3, 'Daria', '', NULL, NULL, NULL, NULL, 1, NULL, '2025-10-27', '2025-10-27', '', '2025-11-24', 38.00, ''),
(24, 33, 3, 'Daria', '', NULL, NULL, NULL, NULL, 1, NULL, '2025-11-24', '2025-11-24', NULL, '2025-11-25', 380.00, ''),
(25, 34, 6, 'Maria D', 'Carne cruda', '2026-02-18', '2026-02-20', '1,250 kg', '5 x 500g', 5, 'E.coli', '2026-02-18', '2026-02-18', NULL, NULL, 50.00, ''),
(26, 35, 3, 'Daria I', '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-19', NULL, NULL, 114.00, 'în lucru'),
(27, 36, 4, 'Francesca Ignat', '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-19', NULL, NULL, 38.00, 'în lucru'),
(28, 37, 6, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-19', 'Maria Ola', NULL, 114.00, 'în lucru'),
(29, 38, 3, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-19', 'Daria Andreea', NULL, 0.00, 'în lucru'),
(30, 39, 3, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-19', 'Margoi Ioana', NULL, 104.00, 'în lucru'),
(31, 40, 4, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-19', 'Margoi Ioana', NULL, 114.00, 'în lucru'),
(32, 41, 5, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-19', 'Ramona ', '2026-02-19', 55.00, 'în lucru'),
(33, 42, 3, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-20', 'Daria Andreea', '2026-02-20', 55.00, 'în lucru'),
(34, 43, 6, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-20', 'Maria Ola', '2026-02-20', 55.00, 'în lucru'),
(35, 44, 3, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-28', 'Daria Andreea', NULL, 60.00, 'în lucru'),
(36, 45, 3, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-02-28', 'Daria Andreea', NULL, 85.00, 'în lucru'),
(37, 46, 3, NULL, '', NULL, NULL, NULL, NULL, 1, NULL, NULL, '2026-03-19', 'Daria Andreea', '2026-03-19', 133.00, 'în lucru');

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `probe`
--

CREATE TABLE `probe` (
  `id` int(11) NOT NULL,
  `id_comanda` int(11) NOT NULL,
  `cod_proba` varchar(50) NOT NULL,
  `denumire_proba` varchar(200) NOT NULL,
  `lot_data` varchar(100) DEFAULT NULL,
  `cantitate` varchar(100) DEFAULT NULL,
  `starea_probei` varchar(150) NOT NULL COMMENT 'ex: 5 eșantioane × 250g',
  `departament` enum('microbiologie','chimie') DEFAULT 'microbiologie',
  `data_sosirii` date NOT NULL DEFAULT curdate(),
  `data_finalizare` date DEFAULT NULL,
  `observatii` text DEFAULT NULL,
  `nr_esantioane` int(11) DEFAULT 1,
  `cantitate_lot` varchar(100) DEFAULT NULL,
  `data_fabricatie` date DEFAULT NULL,
  `data_expirare` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Eliminarea datelor din tabel `probe`
--

INSERT INTO `probe` (`id`, `id_comanda`, `cod_proba`, `denumire_proba`, `lot_data`, `cantitate`, `starea_probei`, `departament`, `data_sosirii`, `data_finalizare`, `observatii`, `nr_esantioane`, `cantitate_lot`, `data_fabricatie`, `data_expirare`) VALUES
(17, 12, '21-01', 'Paine alba', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-14', NULL, NULL, 5, '500 kg', '2025-10-21', '2025-10-21'),
(18, 12, '21-02', 'Paste', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-14', NULL, NULL, 4, '1,250 kg', '2025-10-14', '2025-10-14'),
(21, 14, '14-01', 'Bulgur - preparat culinar', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-14', NULL, NULL, 5, '1,250 kg', '2025-10-14', '2025-10-14'),
(22, 14, '14-02', 'Paste arrabiatta - preparat culinar', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-14', NULL, NULL, 5, '1,250 kg', '2025-10-14', '2025-10-21'),
(23, 14, '14-03', 'paine', NULL, NULL, '5x 300g', 'microbiologie', '2025-10-14', NULL, NULL, 5, '5 kg', '2025-10-14', '2025-10-21'),
(24, 15, '15-01', 'Lapte crud', NULL, NULL, '5 x 300ml', 'microbiologie', '2025-10-14', NULL, NULL, 5, '20l', '2025-10-14', '2025-10-16'),
(28, 17, '17-01', 'Paste carbonara', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-15', NULL, NULL, 5, '1,250 kg', '2025-10-15', '2025-10-15'),
(29, 17, '17-02', 'Paine in ou', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-15', NULL, NULL, 5, '1,250 kg', '2025-10-15', '2025-10-15'),
(37, 20, '29-01', 'Prajitura cu mere', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-18', NULL, NULL, 5, '1,250 kg', '2025-10-18', '2025-10-18'),
(38, 20, '29-02', 'Limonada', NULL, NULL, '5 x 300 ml', 'microbiologie', '2025-10-18', NULL, NULL, 5, '20l', '2025-10-18', '2025-10-18'),
(39, 21, '30-01', 'Paste cu pesto - preparat culinar', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-19', NULL, NULL, 5, '1,250 kg', '2025-10-19', '2025-10-19'),
(40, 21, '30-02', 'Test sanitatie masa lucru bucatarie', NULL, NULL, '1', 'microbiologie', '2025-10-19', NULL, NULL, 1, '1', '0000-00-00', '0000-00-00'),
(41, 22, '31-01', 'Paste cu pesto - preparat culinar', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-19', NULL, NULL, 5, '1,250 kg', '2025-10-19', '2025-10-19'),
(42, 22, '31-02', 'Apa ', NULL, NULL, '1 x 1L', 'microbiologie', '2025-10-19', NULL, NULL, 1, '', '0000-00-00', '0000-00-00'),
(43, 23, '32-01', 'Paine alba', NULL, NULL, '5 x 250g', 'microbiologie', '2025-10-27', NULL, NULL, 1, '500 kg', '2025-10-27', '2025-10-27'),
(44, 24, '33-01', 'Cheesecake', NULL, NULL, '5 x 100g', 'microbiologie', '2025-11-24', NULL, NULL, 5, '3 kg', '2025-11-21', '2025-11-24'),
(45, 26, '35-01', 'Cascaval', NULL, NULL, '5 esantioane x 500g', 'microbiologie', '2026-02-19', NULL, NULL, 5, NULL, NULL, NULL),
(46, 26, '35-02', 'Lapte', NULL, NULL, '5 esantioane x 250g', 'microbiologie', '2026-02-19', NULL, NULL, 5, NULL, NULL, NULL),
(48, 27, '36-01', 'Paine', NULL, NULL, '1', 'microbiologie', '2026-02-19', NULL, NULL, 5, '1,250 kg', '2026-02-19', '2026-02-20'),
(49, 27, '36-02', 'Ciocolata', NULL, NULL, '', 'microbiologie', '2026-02-19', NULL, NULL, 5, '1,250kg', NULL, NULL),
(50, 28, '37-01', 'Apa', NULL, NULL, '', 'microbiologie', '2026-02-19', NULL, NULL, 5, NULL, NULL, NULL),
(51, 28, '37-02', 'Suc', NULL, NULL, '', 'microbiologie', '2026-02-19', NULL, NULL, 5, NULL, NULL, NULL),
(52, 31, '', 'Ciocolata', '250 buc', '5 x 250g', '1', 'microbiologie', '2026-02-19', NULL, NULL, 5, NULL, '2026-02-19', '2026-02-19'),
(56, 31, '40-02', 'Apa ', '', '', 'Corespunzătoare', 'microbiologie', '2026-02-19', NULL, NULL, 1, '', '0000-00-00', '0000-00-00'),
(57, 30, '39-01', 'Lapte ', 'lot 456', '5x1l', '', 'microbiologie', '2026-02-19', NULL, NULL, 5, '100l', '2026-02-19', '2026-02-22'),
(58, 30, '39-02', 'Branza', '3456', '5 x 250g', '', 'microbiologie', '2026-02-19', NULL, NULL, 5, '2kg', '2026-02-20', '2026-02-22'),
(59, 25, '34-01', 'Branza', '3456', '5 x 250g', '', 'microbiologie', '2026-02-19', NULL, NULL, 5, '2kg', '2026-02-20', '2026-02-22'),
(60, 31, '40-03', 'Ciocolata', NULL, NULL, '5 esantioane x 100g', 'microbiologie', '2026-02-19', NULL, NULL, 5, '2kg', '2026-02-19', '2026-02-19'),
(61, 32, '41-01', 'Covrigi cu susan', NULL, NULL, '5 esantioane x 100g', 'microbiologie', '2026-02-19', NULL, NULL, 5, '1,250 kg', '2026-02-19', '2026-02-26'),
(62, 32, '41-02', 'Covrigi cu mac', NULL, NULL, '5 esantioane x 100g', 'microbiologie', '2026-02-19', NULL, NULL, 5, '1,250 kg', '2026-02-19', '2026-02-26'),
(63, 32, '41-03', 'Cascaval', NULL, NULL, '', 'microbiologie', '2026-02-20', NULL, NULL, 5, NULL, NULL, NULL),
(64, 33, '42-01', 'Branza de vaci', NULL, NULL, '', 'microbiologie', '2026-02-20', NULL, NULL, 5, '1,250kg', '2026-02-20', '2026-02-22'),
(65, 34, '43-01', 'Burger de vita', NULL, NULL, 'Corespunde', 'microbiologie', '2026-02-20', NULL, NULL, 5, '5 x 250g', '2026-02-20', '2026-02-20'),
(66, 35, '44-01', 'Branza proaspata de vaci', NULL, NULL, '', 'microbiologie', '2026-02-28', NULL, NULL, 5, '5 esantioane x 250g', '2026-02-28', '2026-03-04'),
(67, 36, '45-01', 'Branza proaspata de vaci', NULL, NULL, '', 'microbiologie', '2026-02-28', NULL, NULL, 3, '3 esantioane x 250g', '2026-02-28', '2026-03-04'),
(68, 37, '46-01', 'Chilli con carne - preparat culinar', NULL, NULL, '', 'microbiologie', '2026-03-19', NULL, NULL, 5, '5 esantioane x 250g', '2026-03-19', '2026-03-19'),
(69, 37, '46-02', 'Test sanitatie masa lucru bucatarie', NULL, NULL, '', 'microbiologie', '2026-03-19', NULL, NULL, 1, '1', '2026-03-19', '0000-00-00');

--
-- Declanșatori `probe`
--
DELIMITER $$
CREATE TRIGGER `trg_total_after_probe_ins` AFTER INSERT ON `probe` FOR EACH ROW BEGIN
  CALL sp_recalc_total_comanda(NEW.id_comanda);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `probe_analize`
--

CREATE TABLE `probe_analize` (
  `id` int(11) NOT NULL,
  `id_proba` int(11) NOT NULL,
  `id_analiza` int(11) NOT NULL,
  `pret_unitar` decimal(10,2) NOT NULL,
  `rezultat` varchar(100) DEFAULT NULL,
  `rezultat_text` varchar(100) DEFAULT NULL,
  `rezultat_numeric` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Eliminarea datelor din tabel `probe_analize`
--

INSERT INTO `probe_analize` (`id`, `id_proba`, `id_analiza`, `pret_unitar`, `rezultat`, `rezultat_text`, `rezultat_numeric`) VALUES
(80, 63, 3, 55.00, NULL, NULL, NULL),
(81, 64, 3, 55.00, NULL, NULL, NULL),
(82, 65, 7, 55.00, NULL, NULL, NULL),
(83, 66, 5, 60.00, NULL, NULL, NULL),
(84, 67, 2, 85.00, NULL, NULL, NULL),
(85, 68, 13, 38.00, NULL, NULL, NULL),
(86, 69, 6, 50.00, NULL, NULL, NULL),
(87, 69, 1, 45.00, NULL, NULL, NULL);

--
-- Declanșatori `probe_analize`
--
DELIMITER $$
CREATE TRIGGER `trg_price_on_probe_analize_ins` BEFORE INSERT ON `probe_analize` FOR EACH ROW BEGIN
  DECLARE t DECIMAL(10,2);
  SELECT tarif INTO t FROM analize WHERE id = NEW.id_analiza;
  SET NEW.pret_unitar = t;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_total_after_pa_del` AFTER DELETE ON `probe_analize` FOR EACH ROW BEGIN
  CALL sp_recalc_total_comanda((SELECT id_comanda FROM probe WHERE id = OLD.id_proba));
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_total_after_pa_ins` AFTER INSERT ON `probe_analize` FOR EACH ROW BEGIN
  CALL sp_recalc_total_comanda((SELECT id_comanda FROM probe WHERE id = NEW.id_proba));
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `produse_comanda`
--

CREATE TABLE `produse_comanda` (
  `id` int(11) NOT NULL,
  `id_comanda` int(11) DEFAULT NULL,
  `denumire_produs` varchar(200) DEFAULT NULL,
  `data_fabricatie` date DEFAULT NULL,
  `data_expirare` date DEFAULT NULL,
  `cantitate_lot` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `rezultate_esantioane`
--

CREATE TABLE `rezultate_esantioane` (
  `id` int(11) NOT NULL,
  `id_probe_analize` int(11) NOT NULL,
  `nr_esantion` int(11) NOT NULL,
  `rezultat` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Eliminarea datelor din tabel `rezultate_esantioane`
--

INSERT INTO `rezultate_esantioane` (`id`, `id_probe_analize`, `nr_esantion`, `rezultat`) VALUES
(165, 81, 1, '<10 ufc/g'),
(166, 81, 2, '<10 ufc/g'),
(167, 81, 3, '<10 ufc/g'),
(168, 81, 4, '<10 ufc/g'),
(169, 81, 5, '<10 ufc/g'),
(170, 82, 1, '<10 ufc/g'),
(171, 82, 2, '<10 ufc/g'),
(172, 82, 3, '<10 ufc/g'),
(173, 82, 4, '<10 ufc/g'),
(174, 82, 5, '<10 ufc/g'),
(175, 85, 1, '<10 ufc/g'),
(176, 85, 2, '<10 ufc/g'),
(177, 85, 3, '<10 ufc/g'),
(178, 85, 4, '<10 ufc/g'),
(179, 85, 5, '<10 ufc/g'),
(180, 86, 1, 'abs/10cm'),
(181, 87, 1, 'abs/10cm');

-- --------------------------------------------------------

--
-- Structură tabel pentru tabel `utilizatori`
--

CREATE TABLE `utilizatori` (
  `id` int(11) NOT NULL,
  `nume` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `parola` varchar(255) NOT NULL,
  `rol` enum('administrator','sef_laborator','operator') NOT NULL DEFAULT 'operator',
  `activ` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Eliminarea datelor din tabel `utilizatori`
--

INSERT INTO `utilizatori` (`id`, `nume`, `email`, `parola`, `rol`, `activ`) VALUES
(1, 'Admin', 'admin@lims.ro', '8c6976e5b5410415bde908bd4dee15dfb167a9c873fc4bb8a81f6f2ab448a918', 'administrator', 1),
(2, 'Șef laborator', 'sef@lims.ro', 'e5751dd4aa5ecd9cbe1a5f8fc1bcc685dee27dd4949bb3305b01c19705546691', 'sef_laborator', 1),
(3, 'Operator', 'operator@lims.ro', 'ec6e1c25258002eb1c67d15c7f45da7945fa4c58778fd7d88faa5e53e3b4698d', 'operator', 1);

-- --------------------------------------------------------

--
-- Substitut structură pentru vizualizare `v_registru_r01`
-- (Vezi mai jos vizualizarea actuală)
--
CREATE TABLE `v_registru_r01` (
`id_intern` int(11)
,`nr_crt` bigint(21)
,`data_primire` date
,`client` varchar(200)
,`cod_fiscal` varchar(50)
,`nr_reg_com` varchar(50)
,`adresa` varchar(250)
,`telefon` varchar(50)
,`delegat` varchar(150)
,`cod_proba` varchar(50)
,`denumire_proba` varchar(200)
,`data_fabricatie` date
,`data_expirare` date
,`cantitate_lot` varchar(100)
,`cantitate_receptionata` varchar(150)
,`analize_solicitate` mediumtext
,`departament` enum('microbiologie','chimie')
,`data_eliberare_buletin` date
);

-- --------------------------------------------------------

--
-- Substitut structură pentru vizualizare `v_registru_r04`
-- (Vezi mai jos vizualizarea actuală)
--
CREATE TABLE `v_registru_r04` (
`id_intern` int(11)
,`nr_crt` bigint(21)
,`data_primire` date
,`cod_proba` varchar(50)
,`denumire_proba` varchar(200)
,`cantitate_receptionata` varchar(150)
,`analize_solicitate` mediumtext
,`data_finalizare_buletin` date
);

-- --------------------------------------------------------

--
-- Structură pentru vizualizare `v_registru_r01`
--
DROP TABLE IF EXISTS `v_registru_r01`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_registru_r01`  AS SELECT `p`.`id` AS `id_intern`, row_number() over ( order by `p`.`data_sosirii`,`p`.`cod_proba`) AS `nr_crt`, `p`.`data_sosirii` AS `data_primire`, `cl`.`societatea` AS `client`, `cl`.`cod_fiscal` AS `cod_fiscal`, `cl`.`nr_reg_com` AS `nr_reg_com`, `cl`.`adresa` AS `adresa`, `cl`.`telefon` AS `telefon`, `cl`.`delegat` AS `delegat`, `p`.`cod_proba` AS `cod_proba`, `p`.`denumire_proba` AS `denumire_proba`, `c`.`data_fabricatie` AS `data_fabricatie`, `c`.`data_expirare` AS `data_expirare`, `c`.`cantitate_lot` AS `cantitate_lot`, `p`.`starea_probei` AS `cantitate_receptionata`, group_concat(distinct `a`.`denumire` order by `a`.`denumire` ASC separator ', ') AS `analize_solicitate`, `p`.`departament` AS `departament`, `p`.`data_finalizare` AS `data_eliberare_buletin` FROM ((((`probe` `p` join `comenzi` `c` on(`c`.`id` = `p`.`id_comanda`)) join `clienti` `cl` on(`cl`.`id` = `c`.`id_client`)) left join `probe_analize` `pa` on(`pa`.`id_proba` = `p`.`id`)) left join `analize` `a` on(`a`.`id` = `pa`.`id_analiza`)) GROUP BY `p`.`id`, `p`.`data_sosirii`, `p`.`cod_proba`, `p`.`denumire_proba`, `c`.`data_fabricatie`, `c`.`data_expirare`, `c`.`cantitate_lot`, `p`.`starea_probei`, `p`.`departament`, `p`.`data_finalizare`, `cl`.`societatea`, `cl`.`cod_fiscal`, `cl`.`nr_reg_com`, `cl`.`adresa`, `cl`.`telefon`, `cl`.`delegat` ;

-- --------------------------------------------------------

--
-- Structură pentru vizualizare `v_registru_r04`
--
DROP TABLE IF EXISTS `v_registru_r04`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_registru_r04`  AS SELECT `p`.`id` AS `id_intern`, row_number() over ( order by `p`.`data_sosirii`,`p`.`cod_proba`) AS `nr_crt`, `p`.`data_sosirii` AS `data_primire`, `p`.`cod_proba` AS `cod_proba`, `p`.`denumire_proba` AS `denumire_proba`, `p`.`starea_probei` AS `cantitate_receptionata`, group_concat(distinct `a`.`denumire` order by `a`.`denumire` ASC separator ', ') AS `analize_solicitate`, `p`.`data_finalizare` AS `data_finalizare_buletin` FROM ((`probe` `p` left join `probe_analize` `pa` on(`pa`.`id_proba` = `p`.`id`)) left join `analize` `a` on(`a`.`id` = `pa`.`id_analiza`)) GROUP BY `p`.`id`, `p`.`data_sosirii`, `p`.`cod_proba`, `p`.`denumire_proba`, `p`.`starea_probei`, `p`.`data_finalizare` ;

--
-- Indexuri pentru tabele eliminate
--

--
-- Indexuri pentru tabele `analize`
--
ALTER TABLE `analize`
  ADD PRIMARY KEY (`id`);

--
-- Indexuri pentru tabele `analize_medii`
--
ALTER TABLE `analize_medii`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_analiza` (`id_analiza`);

--
-- Indexuri pentru tabele `clienti`
--
ALTER TABLE `clienti`
  ADD PRIMARY KEY (`id`);

--
-- Indexuri pentru tabele `comenzi`
--
ALTER TABLE `comenzi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_comenzi_clienti` (`id_client`);

--
-- Indexuri pentru tabele `probe`
--
ALTER TABLE `probe`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cod_proba` (`cod_proba`),
  ADD KEY `fk_probe_comenzi` (`id_comanda`);

--
-- Indexuri pentru tabele `probe_analize`
--
ALTER TABLE `probe_analize`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_probeanalize_probe` (`id_proba`),
  ADD KEY `fk_probeanalize_analize` (`id_analiza`);

--
-- Indexuri pentru tabele `produse_comanda`
--
ALTER TABLE `produse_comanda`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_comanda` (`id_comanda`);

--
-- Indexuri pentru tabele `rezultate_esantioane`
--
ALTER TABLE `rezultate_esantioane`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_probe_analize` (`id_probe_analize`);

--
-- Indexuri pentru tabele `utilizatori`
--
ALTER TABLE `utilizatori`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT pentru tabele eliminate
--

--
-- AUTO_INCREMENT pentru tabele `analize`
--
ALTER TABLE `analize`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pentru tabele `analize_medii`
--
ALTER TABLE `analize_medii`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pentru tabele `clienti`
--
ALTER TABLE `clienti`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pentru tabele `comenzi`
--
ALTER TABLE `comenzi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT pentru tabele `probe`
--
ALTER TABLE `probe`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT pentru tabele `probe_analize`
--
ALTER TABLE `probe_analize`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT pentru tabele `produse_comanda`
--
ALTER TABLE `produse_comanda`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pentru tabele `rezultate_esantioane`
--
ALTER TABLE `rezultate_esantioane`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=182;

--
-- AUTO_INCREMENT pentru tabele `utilizatori`
--
ALTER TABLE `utilizatori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constrângeri pentru tabele eliminate
--

--
-- Constrângeri pentru tabele `analize_medii`
--
ALTER TABLE `analize_medii`
  ADD CONSTRAINT `analize_medii_ibfk_1` FOREIGN KEY (`id_analiza`) REFERENCES `analize` (`id`) ON DELETE CASCADE;

--
-- Constrângeri pentru tabele `comenzi`
--
ALTER TABLE `comenzi`
  ADD CONSTRAINT `fk_comenzi_clienti` FOREIGN KEY (`id_client`) REFERENCES `clienti` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constrângeri pentru tabele `probe`
--
ALTER TABLE `probe`
  ADD CONSTRAINT `fk_probe_comenzi` FOREIGN KEY (`id_comanda`) REFERENCES `comenzi` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constrângeri pentru tabele `probe_analize`
--
ALTER TABLE `probe_analize`
  ADD CONSTRAINT `fk_probeanalize_analize` FOREIGN KEY (`id_analiza`) REFERENCES `analize` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_probeanalize_probe` FOREIGN KEY (`id_proba`) REFERENCES `probe` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constrângeri pentru tabele `produse_comanda`
--
ALTER TABLE `produse_comanda`
  ADD CONSTRAINT `produse_comanda_ibfk_1` FOREIGN KEY (`id_comanda`) REFERENCES `comenzi` (`id`);

--
-- Constrângeri pentru tabele `rezultate_esantioane`
--
ALTER TABLE `rezultate_esantioane`
  ADD CONSTRAINT `rezultate_esantioane_ibfk_1` FOREIGN KEY (`id_probe_analize`) REFERENCES `probe_analize` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
