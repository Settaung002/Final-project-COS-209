-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 08, 2026 at 06:13 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `green_ev_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `position` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--
-- Username - admin
-- password - Admin@123
INSERT INTO `admins` (`id`, `username`, `email`, `password_hash`, `position`, `created_at`) VALUES
(1, 'admin', 'admin@greenev.buc', '$2y$12$hI14vg1aBToKfOo.dbF7RuHXMm/G5cAVSJZ.FWlcHcZyZfX9DwhgS', 'System Administrator', '2026-11-07 23:00:03');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_ref` varchar(20) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `booking_type` varchar(20) NOT NULL,
  `trip_id` int(10) UNSIGNED DEFAULT NULL,
  `route_id` int(10) UNSIGNED DEFAULT NULL,
  `vehicle_id` int(10) UNSIGNED DEFAULT NULL,
  `travel_date` date NOT NULL,
  `departure_time` time DEFAULT NULL,
  `rental_end_date` date DEFAULT NULL,
  `seats` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `pickup_location` varchar(150) DEFAULT NULL,
  `dropoff_location` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `booking_ref`, `customer_name`, `customer_email`, `customer_phone`, `booking_type`, `trip_id`, `route_id`, `vehicle_id`, `travel_date`, `departure_time`, `rental_end_date`, `seats`, `pickup_location`, `dropoff_location`, `notes`, `status`, `created_at`) VALUES
(1, 'GEV-240001', 'Aung Min', 'aungmin@example.com', '0912345678', 'shared_seat', 1, 1, 1, '2026-11-15', NULL, NULL, 2, 'Yangon Railway Station', 'Naypyidaw Bus Terminal', 'Window seats preferred.', 'pending', '2026-11-07 23:00:03'),
(2, 'GEV-240002', 'Thiri Aye', 'thiri.aye@example.com', '0998765432', 'private_rental', NULL, NULL, 4, '2026-11-18', '09:00:00', '2026-11-20', 1, 'Yangon International Airport', 'Bagan Hotel Zone', 'Need child seat if available.', 'confirmed', '2026-11-07 23:00:03');

-- --------------------------------------------------------

--
-- Table structure for table `routes`
--

CREATE TABLE `routes` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `origin` varchar(100) NOT NULL,
  `destination` varchar(100) NOT NULL,
  `distance_km` decimal(8,2) NOT NULL,
  `duration_minutes` int(10) UNSIGNED NOT NULL,
  `base_fare` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `routes`
--

INSERT INTO `routes` (`id`, `name`, `origin`, `destination`, `distance_km`, `duration_minutes`, `base_fare`, `description`, `status`, `created_at`) VALUES
(1, 'Yangon Express North', 'Yangon', 'Naypyidaw', 325.00, 300, 28000.00, 'Direct EV express from Yangon to Naypyidaw.', 'active', '2026-11-07 23:00:03'),
(2, 'Mandalay Corridor', 'Yangon', 'Mandalay', 620.00, 540, 45000.00, 'Long-distance EV coach from Yangon to Mandalay.', 'active', '2026-11-07 23:00:03'),
(3, 'Bagan Heritage Run', 'Naypyidaw', 'Bagan', 150.00, 180, 18000.00, 'Scenic EV service to Bagan.', 'active', '2026-11-07 23:00:03'),
(4, 'Inle Lake Link', 'Mandalay', 'Nyaungshwe', 170.00, 210, 20000.00, 'EV transfer toward Inle Lake.', 'active', '2026-11-07 23:00:03'),
(5, 'Bago Day Shuttle', 'Yangon', 'Bago', 80.00, 90, 8000.00, 'Short trip suitable for a day visit.', 'active', '2026-11-07 23:00:03');

-- --------------------------------------------------------

--
-- Table structure for table `trips`
--

CREATE TABLE `trips` (
  `id` int(10) UNSIGNED NOT NULL,
  `route_id` int(10) UNSIGNED NOT NULL,
  `vehicle_id` int(10) UNSIGNED DEFAULT NULL,
  `departure_at` datetime NOT NULL,
  `arrival_at` datetime DEFAULT NULL,
  `total_seats` tinyint(3) UNSIGNED NOT NULL,
  `booked_seats` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `fare` decimal(10,2) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'scheduled',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trips`
--

INSERT INTO `trips` (`id`, `route_id`, `vehicle_id`, `departure_at`, `arrival_at`, `total_seats`, `booked_seats`, `fare`, `status`, `created_at`) VALUES
(1, 1, 1, '2026-11-15 07:00:00', '2026-11-15 12:00:00', 40, 6, 28000.00, 'scheduled', '2026-11-07 23:00:03'),
(2, 1, 1, '2026-11-15 14:30:00', '2026-11-15 19:30:00', 40, 12, 28000.00, 'scheduled', '2026-11-07 23:00:03'),
(3, 1, 1, '2026-11-18 07:00:00', '2026-11-18 12:00:00', 40, 2, 28000.00, 'scheduled', '2026-11-07 23:00:03'),
(4, 2, 2, '2026-11-16 06:00:00', '2026-11-16 15:00:00', 45, 18, 45000.00, 'scheduled', '2026-11-07 23:00:03'),
(5, 2, 2, '2026-11-20 06:00:00', '2026-11-20 15:00:00', 45, 4, 45000.00, 'scheduled', '2026-11-07 23:00:03'),
(6, 3, 3, '2026-11-17 08:00:00', '2026-11-17 11:00:00', 12, 5, 18000.00, 'scheduled', '2026-11-07 23:00:03'),
(7, 4, 6, '2026-11-17 09:00:00', '2026-11-17 12:30:00', 7, 1, 20000.00, 'scheduled', '2026-11-07 23:00:03'),
(8, 5, 1, '2026-11-15 09:00:00', '2026-11-15 10:30:00', 40, 9, 8000.00, 'scheduled', '2026-11-07 23:00:03'),
(9, 5, 1, '2026-11-16 09:00:00', '2026-11-16 10:30:00', 40, 40, 8000.00, 'scheduled', '2026-11-07 23:00:03');

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `id` int(10) UNSIGNED NOT NULL,
  `route_id` int(10) UNSIGNED DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `model` varchar(80) NOT NULL,
  `vehicle_type` varchar(30) NOT NULL,
  `service_mode` varchar(20) NOT NULL DEFAULT 'both',
  `registration_no` varchar(30) NOT NULL,
  `capacity` tinyint(3) UNSIGNED NOT NULL,
  `battery_range_km` int(10) UNSIGNED NOT NULL,
  `hourly_rate` decimal(10,2) DEFAULT NULL,
  `daily_rate` decimal(10,2) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'available',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`id`, `route_id`, `name`, `model`, `vehicle_type`, `service_mode`, `registration_no`, `capacity`, `battery_range_km`, `hourly_rate`, `daily_rate`, `image_path`, `description`, `status`, `created_at`) VALUES
(1, 1, 'GreenLine Coach 01', 'BYD C9', 'express_bus', 'express', 'YGN-EV-1001', 40, 400, NULL, NULL, NULL, 'Main express coach for Yangon-Naypyidaw.', 'available', '2026-11-07 23:00:03'),
(2, 2, 'GreenLine Coach 02', 'Yutong E12', 'express_bus', 'express', 'YGN-EV-1002', 45, 380, NULL, NULL, NULL, 'Long-range coach for Yangon-Mandalay.', 'available', '2026-11-07 23:00:03'),
(3, 3, 'Heritage Minibus', 'Wuling Mini EV Van', 'minibus', 'both', 'NPT-EV-2001', 12, 250, 15000.00, 90000.00, NULL, 'Minibus for Bagan; also for short rental.', 'available', '2026-11-07 23:00:03'),
(4, NULL, 'City Sedan Alpha', 'BYD Atto 3', 'sedan', 'rental', 'YGN-EV-3001', 4, 420, 12000.00, 70000.00, NULL, 'Comfort sedan for city and intercity rental.', 'available', '2026-11-07 23:00:03'),
(5, NULL, 'Family SUV Plus', 'Hyundai Kona Electric', 'suv', 'rental', 'YGN-EV-3002', 5, 390, 15000.00, 85000.00, NULL, 'Family SUV for airport and weekend rental.', 'available', '2026-11-07 23:00:03'),
(6, 4, 'Inle Shuttle Van', 'Nissan e-NV200', 'van', 'both', 'MDL-EV-4001', 7, 200, 10000.00, 60000.00, NULL, 'Van for Inle Lake; also for private rental.', 'available', '2026-11-07 23:00:03');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_admins_username` (`username`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bookings_ref` (`booking_ref`),
  ADD KEY `trip_id` (`trip_id`),
  ADD KEY `route_id` (`route_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- Indexes for table `routes`
--
ALTER TABLE `routes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `trips`
--
ALTER TABLE `trips`
  ADD PRIMARY KEY (`id`),
  ADD KEY `route_id` (`route_id`),
  ADD KEY `vehicle_id` (`vehicle_id`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_vehicles_registration` (`registration_no`),
  ADD KEY `route_id` (`route_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `routes`
--
ALTER TABLE `routes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `trips`
--
ALTER TABLE `trips`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`route_id`) REFERENCES `routes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `trips`
--
ALTER TABLE `trips`
  ADD CONSTRAINT `trips_ibfk_1` FOREIGN KEY (`route_id`) REFERENCES `routes` (`id`),
  ADD CONSTRAINT `trips_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD CONSTRAINT `vehicles_ibfk_1` FOREIGN KEY (`route_id`) REFERENCES `routes` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
