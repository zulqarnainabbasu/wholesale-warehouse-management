-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 12, 2026 at 01:49 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `wholesale_warehouse_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_state`
--

CREATE TABLE `app_state` (
  `id` tinyint(4) NOT NULL,
  `payload` longtext NOT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_state`
--

INSERT INTO `app_state` (`id`, `payload`, `updated_at`) VALUES
(1, '{\"categories\":[{\"id\":\"c-general\",\"name\":\"Cold Drink\"},{\"id\":\"CATEGORY-MXKEJ009-8NMY\",\"name\":\"Pamper\"},{\"id\":\"CATEGORY-MXKEJ4H8-FTDH\",\"name\":\"Moomphali\"},{\"id\":\"CATEGORY-MXKEJ8CZ-NWZD\",\"name\":\"Egg\"}],\"items\":[],\"customers\":[{\"id\":\"cust-walkin\",\"name\":\"Walk-in Customer\",\"phone\":\"\",\"address\":\"\"}],\"suppliers\":[],\"sales\":[],\"stockMoves\":[],\"logs\":[{\"id\":\"LOG-MXKEJ8CZ-4C5U\",\"at\":\"2026-12-12T12:39:22.643Z\",\"user\":\"admin\",\"action\":\"Created category\",\"details\":\"Egg\"},{\"id\":\"LOG-MXKEJ4H8-8JON\",\"at\":\"2026-12-12T12:39:17.612Z\",\"user\":\"admin\",\"action\":\"Created category\",\"details\":\"Moomphali\"},{\"id\":\"LOG-MXKEJ009-OG18\",\"at\":\"2026-12-12T12:39:11.817Z\",\"user\":\"admin\",\"action\":\"Created category\",\"details\":\"Pamper\"},{\"id\":\"LOG-MXKEIVD3-NP7A\",\"at\":\"2026-12-12T12:39:05.799Z\",\"user\":\"admin\",\"action\":\"Updated category\",\"details\":\"Cold Drink\"},{\"id\":\"LOG-MXKEIJ1S-9P10\",\"at\":\"2026-12-12T12:38:49.840Z\",\"user\":\"admin\",\"action\":\"User updated\",\"details\":\"cashier\"},{\"id\":\"LOG-MXKEI8WR-LSL9\",\"at\":\"2026-12-12T12:38:36.699Z\",\"user\":\"admin\",\"action\":\"User updated\",\"details\":\"admin\"},{\"id\":\"LOG-MXKCCOKM-WADP\",\"at\":\"2026-12-12T11:38:17.830Z\",\"user\":\"admin\",\"action\":\"User created\",\"details\":\"cashier\"}]}', '2026-12-12 12:39:22');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` varchar(80) NOT NULL,
  `username` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('Admin','Cashier') NOT NULL DEFAULT 'Cashier',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role`, `active`, `created_at`) VALUES
('USR-b8b4127b9214ddf8', 'admin', '$2y$12$BQIJaw3TSYRBNA1kw7vzpOLMmHS4U5WG.687RJ1DdN4kJVWPJcCMC', 'Admin', 1, '2026-12-12 11:37:03'),
('USR-ce698dd938ff18da', 'cashier', '$2y$12$2HyjsGgrUHHFVk40qvnFjuGMk86o/v8SOTXYbtQMXe3mwmt5v9ZaO', 'Cashier', 1, '2026-12-12 11:38:17');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_state`
--
ALTER TABLE `app_state`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
