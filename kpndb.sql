-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 19, 2025 at 12:22 PM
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
-- Database: `kpndb`
--

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`id`, `name`, `type`) VALUES
(1, 'Yamaha', 'Sport'),
(2, 'Yamaha', 'Naked'),
(3, 'Honda', 'Sport'),
(4, 'Honda', 'Naked'),
(5, 'Kawasaki', 'Sport'),
(6, 'Kawasaki', 'Naked'),
(7, 'Ducati', 'Sport'),
(8, 'Ducati', 'Naked');

-- --------------------------------------------------------

--
-- Table structure for table `orderdetails`
--

CREATE TABLE `orderdetails` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orderdetails`
--

INSERT INTO `orderdetails` (`id`, `order_id`, `product_id`, `qty`) VALUES
(32, 27, 6, 1),
(33, 27, 9, 1),
(34, 28, 8, 1),
(35, 28, 7, 1),
(36, 29, 17, 1),
(37, 29, 7, 1);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL,
  `payment_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `order_date`, `total_amount`, `payment_id`) VALUES
(27, 1, '2025-08-15 06:47:11', 400005.00, 32),
(28, 1, '2025-08-15 06:48:36', 350005.00, 33),
(29, 1, '2025-08-16 13:38:39', 400005.00, 34);

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `id` int(11) NOT NULL,
  `payment_type` varchar(255) NOT NULL,
  `pay_date` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`id`, `payment_type`, `pay_date`) VALUES
(32, 'kpay', '2025-08-15 13:17:11'),
(33, 'ayapay', '2025-08-15 13:18:36'),
(34, 'kpay', '2025-08-16 20:08:39');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) DEFAULT NULL,
  `product_category` varchar(30) DEFAULT NULL,
  `product_price` float DEFAULT NULL,
  `product_stock` int(11) DEFAULT NULL,
  `product_image` blob DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `product_name`, `product_category`, `product_price`, `product_stock`, `product_image`, `category_id`) VALUES
(6, 'Kawasaki', 'Sport', 200000, 20, 0x696d672f7a78203130722e706e67, NULL),
(7, 'Kawasaki', 'Naked', 200000, 10, 0x696d672f7a313030302e706e67, NULL),
(8, 'Kawasaki', 'Naked', 150000, 20, 0x696d672f7a31303030722e6a706567, NULL),
(9, 'Yamaha', 'Naked', 200000, 10, 0x696d672f6d743132352e6a7067, NULL),
(17, 'Honda', 'Sport', 200000, 20, 0x696d672f636272203130303072722e77656270, NULL),
(19, 'Honda', 'Sport', 150000, 10, 0x696d672f636272313530722e77656270, NULL),
(20, 'Ducati', 'Naked', 200000, 10, 0x696d672f4475636174692d4d6f6e737465722d313230302d522e77656270, NULL),
(21, 'Yamaha', 'Sport', 200000, 20, 0x696d672f7220332e77656270, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `uid` int(11) NOT NULL,
  `username` varchar(30) NOT NULL,
  `email` varchar(30) NOT NULL,
  `gender` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(30) NOT NULL,
  `action` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`uid`, `username`, `email`, `gender`, `password`, `role`, `action`) VALUES
(1, 'David', 'david@gmail.com', 'male', 'David224578', 'admin', ''),
(2, 'Kaung Myat Soe', 'kaungmyatsoe@gmail.com', 'male', 'Kms223568', 'user', ''),
(3, 'Khant Phone Nyo', 'khantphonenyo57@gmail.com', 'male', 'Kpn123456', 'user', ''),
(4, 'Dana Aung', 'dana@gmail.com', 'male', 'Dana234578', 'user', ''),
(5, 'Thet Aung Hein', 'thetaung@gmail.com', 'male', 'Thet224578', 'user', ''),
(6, 'Hein Htoo Naing', 'hein@gmail.com', 'male', 'Hein2233445', 'user', ''),
(7, 'Nyan Lin Htet', 'nyan@gmail.com', 'male', 'Nyan224531', 'user', ''),
(8, 'Paing Thant Htoo', 'paing@gmail.com', 'male', 'Paing782396', 'user', ''),
(9, 'Su Su', 'susu@gmail.com', 'female', 'Susu112245', 'user', ''),
(10, 'Ko Min', 'komin@gmail.com', 'male', 'Komin224531', 'user', ''),
(11, 'Nyi Nyi', 'nyinyi@gmail.com', 'male', 'Nyi24581', 'user', ''),
(12, 'Thiri', 'thiri@gmail.com', 'female', 'Thiri223142', 'user', ''),
(13, 'Bo Bo', 'bobo@gmail.com', 'male', 'Bobo224356', 'user', ''),
(14, 'Hlum Htet Aung', 'hlum@gmail.com', 'male', 'Hlum902241', 'user', '');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orderdetails`
--
ALTER TABLE `orderdetails`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`uid`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `orderdetails`
--
ALTER TABLE `orderdetails`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=38;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `uid` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orderdetails`
--
ALTER TABLE `orderdetails`
  ADD CONSTRAINT `orderdetails_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  ADD CONSTRAINT `orderdetails_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`uid`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`payment_id`) REFERENCES `payment` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `category` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
