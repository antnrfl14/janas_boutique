-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2026 at 02:58 AM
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
-- Database: `janas_boutique_db`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_add_new_item` (IN `p_desc` VARCHAR(20), IN `p_price` VARCHAR(20), IN `p_stock` INT)   BEGIN
    INSERT INTO item (description, price, stock_quantity) VALUES (p_desc, p_price, p_stock);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_get_order_history` (IN `p_custID` INT)   BEGIN
    SELECT o.orderID, o.orderDate, i.description, b.total_amount
    FROM `order` o
    JOIN item i ON o.itemNO = i.itemNO
    JOIN billing b ON o.orderID = b.orderID
    WHERE o.custID = p_custID;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_register_customer` (IN `p_fname` VARCHAR(20), IN `p_lname` VARCHAR(20), IN `p_email` VARCHAR(100), IN `p_pass` VARCHAR(255))   BEGIN
    INSERT INTO customer (firstName, lastName, email, password) VALUES (p_fname, p_lname, p_email, p_pass);
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `txn_cancel_order` (IN `p_orderID` INT)   BEGIN
    DECLARE v_itemNO INT;
    DECLARE v_qty INT DEFAULT 1;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SELECT 'Transaction Failed: Could not cancel.' AS Message;
    END;

    START TRANSACTION;
    SELECT itemNO INTO v_itemNO FROM `order` WHERE orderID = p_orderID;
    UPDATE item SET stock_quantity = stock_quantity + v_qty WHERE itemNO = v_itemNO;
    DELETE FROM `order` WHERE orderID = p_orderID;
    COMMIT;
    SELECT 'Transaction Successful: Order Cancelled.' AS Message;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `txn_process_order` (IN `p_custID` INT, IN `p_itemNO` INT, IN `p_adminID` INT, IN `p_qty` INT)   BEGIN
    DECLARE v_price DECIMAL(10,2);
    DECLARE v_stock INT;
    DECLARE v_total DECIMAL(10,2);
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SELECT 'Transaction Failed: Rolled back due to insufficient stock or error.' AS Message;
    END;

    START TRANSACTION;
    -- Convert Varchar price to Decimal for calculation
    SELECT CAST(price AS DECIMAL(10,2)), stock_quantity INTO v_price, v_stock FROM item WHERE itemNO = p_itemNO FOR UPDATE;
    
    IF v_stock < p_qty THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient stock available.';
    END IF;
    
    SET v_total = v_price * p_qty;
    
    INSERT INTO `order` (orderDate, custID, adminID, itemNO) VALUES (CURDATE(), p_custID, p_adminID, p_itemNO);
    SET @new_order_id = LAST_INSERT_ID();
    
    INSERT INTO billing (orderID, total_amount) VALUES (@new_order_id, v_total);
    SET @new_billing_id = LAST_INSERT_ID();
    
    INSERT INTO payment (billingID, totalPayment) VALUES (@new_billing_id, v_total);
    
    UPDATE item SET stock_quantity = stock_quantity - p_qty WHERE itemNO = p_itemNO;
    
    COMMIT;
    SELECT 'Transaction Successful: Order placed.' AS Message;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `txn_restock_item` (IN `p_itemNO` INT, IN `p_qty` INT)   BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        SELECT 'Transaction Failed.' AS Message;
    END;

    START TRANSACTION;
    UPDATE item SET stock_quantity = stock_quantity + p_qty WHERE itemNO = p_itemNO;
    COMMIT;
    SELECT 'Transaction Successful: Item Restocked.' AS Message;
END$$

--
-- Functions
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_calculate_total_revenue` () RETURNS DECIMAL(10,2) DETERMINISTIC BEGIN
    DECLARE v_total DECIMAL(10,2);
    SELECT SUM(totalPayment) INTO v_total FROM payment;
    RETURN IFNULL(v_total, 0.00);
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_count_customer_orders` (`p_custID` INT) RETURNS INT(11) DETERMINISTIC BEGIN
    DECLARE v_count INT;
    SELECT COUNT(*) INTO v_count FROM `order` WHERE custID = p_custID;
    RETURN v_count;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_get_item_stock` (`p_itemNO` INT) RETURNS INT(11) DETERMINISTIC BEGIN
    DECLARE v_stock INT;
    SELECT stock_quantity INTO v_stock FROM item WHERE itemNO = p_itemNO;
    RETURN IFNULL(v_stock, 0);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `adminID` int(11) NOT NULL,
  `lastName` varchar(20) NOT NULL,
  `firstName` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`adminID`, `lastName`, `firstName`, `email`, `password`) VALUES
(1, 'Smith', 'Admin', 'admin@janas.com', 'admin123');

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` int(11) NOT NULL,
  `itemNO` int(11) DEFAULT NULL,
  `old_stock` int(11) DEFAULT NULL,
  `new_stock` int(11) DEFAULT NULL,
  `change_date` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`log_id`, `itemNO`, `old_stock`, `new_stock`, `change_date`) VALUES
(1, 1, 5, 4, '2026-12-04 13:55:53'),
(2, 2, 2, 1, '2026-12-04 13:56:17'),
(3, 2, 1, 0, '2026-12-04 13:58:57'),
(4, 1, 4, 3, '2026-12-04 13:59:02'),
(5, 1, 3, 2, '2026-12-04 14:00:40'),
(6, 1, 2, 1, '2026-12-04 14:02:30'),
(7, 4, 10, 9, '2026-12-04 14:10:55'),
(8, 4, 9, 8, '2026-12-04 14:40:37'),
(9, 4, 8, 7, '2026-12-04 14:41:35'),
(10, 3, 10, 9, '2026-12-04 14:51:54'),
(11, 3, 9, 8, '2026-12-04 14:56:55'),
(12, 2, 0, 4, '2026-12-04 14:59:13'),
(13, 1, 1, 0, '2026-12-04 15:12:56');

-- --------------------------------------------------------

--
-- Table structure for table `billing`
--

CREATE TABLE `billing` (
  `billingID` int(11) NOT NULL,
  `orderID` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `billing`
--

INSERT INTO `billing` (`billingID`, `orderID`, `total_amount`) VALUES
(1, 1, 1999.00),
(2, 2, 2500.00),
(3, 3, 2500.00),
(4, 4, 1999.00),
(5, 5, 1999.00),
(6, 6, 1500.00),
(7, 7, 1500.00),
(8, 8, 1500.00),
(9, 9, 899.00),
(10, 10, 899.00),
(11, 11, 1999.00);

-- --------------------------------------------------------

--
-- Table structure for table `customer`
--

CREATE TABLE `customer` (
  `custID` int(11) NOT NULL,
  `lastName` varchar(20) NOT NULL,
  `firstName` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer`
--

INSERT INTO `customer` (`custID`, `lastName`, `firstName`, `email`, `password`) VALUES
(1, 'Luna', 'Juan', 'juanluna@gmail.com', 'juanluna10');

-- --------------------------------------------------------

--
-- Table structure for table `item`
--

CREATE TABLE `item` (
  `itemNO` int(11) NOT NULL,
  `description` varchar(20) NOT NULL,
  `price` varchar(20) NOT NULL,
  `stock_quantity` int(11) NOT NULL DEFAULT 0 CHECK (`stock_quantity` >= 0),
  `category` varchar(50) NOT NULL DEFAULT 'Uncategorized'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `item`
--

INSERT INTO `item` (`itemNO`, `description`, `price`, `stock_quantity`, `category`) VALUES
(1, 'Cute Beige Shoes', '1999', 0, 'Shoes'),
(2, 'Black Leather Bag', '2500', 4, 'Accessories'),
(3, 'Gold Necklace', '899', 8, 'Accessories'),
(4, 'Summer Dress', '1500', 7, 'Tops'),
(5, 'Classic T-Shirt', '499', 20, 'Tops'),
(6, 'Black Leggings', '699', 15, 'Bottoms'),
(7, 'Denim Pants', '1299', 10, 'Bottoms'),
(8, 'Summer Shorts', '599', 12, 'Bottoms'),
(9, 'High Heels', '2199', 5, 'Shoes'),
(10, 'Leather Boots', '2899', 4, 'Shoes'),
(11, 'Casual Loafers', '1799', 8, 'Shoes'),
(12, 'Gold Earrings', '399', 25, 'Accessories');

--
-- Triggers `item`
--
DELIMITER $$
CREATE TRIGGER `trg_log_stock_change` AFTER UPDATE ON `item` FOR EACH ROW BEGIN
    IF OLD.stock_quantity != NEW.stock_quantity THEN
        INSERT INTO audit_log (itemNO, old_stock, new_stock) 
        VALUES (NEW.itemNO, OLD.stock_quantity, NEW.stock_quantity);
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_prevent_negative_stock` BEFORE UPDATE ON `item` FOR EACH ROW BEGIN
    IF NEW.stock_quantity < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock cannot be negative';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `orderID` int(11) NOT NULL,
  `orderDate` date NOT NULL,
  `custID` int(11) NOT NULL,
  `adminID` int(11) NOT NULL,
  `itemNO` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order`
--

INSERT INTO `order` (`orderID`, `orderDate`, `custID`, `adminID`, `itemNO`) VALUES
(1, '2026-12-04', 1, 1, 1),
(2, '2026-12-04', 1, 1, 2),
(3, '2026-12-04', 1, 1, 2),
(4, '2026-12-04', 1, 1, 1),
(5, '2026-12-04', 1, 1, 1),
(6, '2026-12-04', 1, 1, 4),
(7, '2026-12-04', 1, 1, 4),
(8, '2026-12-04', 1, 1, 4),
(9, '2026-12-04', 1, 1, 3),
(10, '2026-12-04', 1, 1, 3),
(11, '2026-12-04', 1, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `orNO` int(11) NOT NULL,
  `billingID` int(11) NOT NULL,
  `totalPayment` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`orNO`, `billingID`, `totalPayment`) VALUES
(1, 1, 1999.00),
(2, 2, 2500.00),
(3, 3, 2500.00),
(4, 4, 1999.00),
(5, 5, 1999.00),
(6, 6, 1500.00),
(7, 7, 1500.00),
(8, 8, 1500.00),
(9, 9, 899.00),
(10, 10, 899.00),
(11, 11, 1999.00);

--
-- Triggers `payment`
--
DELIMITER $$
CREATE TRIGGER `trg_auto_date_payment` BEFORE INSERT ON `payment` FOR EACH ROW BEGIN
    -- Ensures that if a date is somehow passed as null, it uses today
    IF NEW.totalPayment <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Payment must be greater than 0';
    END IF;
END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`adminID`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `Admin_ID_index` (`adminID`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `billing`
--
ALTER TABLE `billing`
  ADD PRIMARY KEY (`billingID`),
  ADD UNIQUE KEY `orderID` (`orderID`),
  ADD KEY `billing_ID_index` (`billingID`),
  ADD KEY `billing_orderID_index` (`orderID`);

--
-- Indexes for table `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`custID`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `customer_ID_index` (`custID`);

--
-- Indexes for table `item`
--
ALTER TABLE `item`
  ADD PRIMARY KEY (`itemNO`),
  ADD KEY `item_NO_index` (`itemNO`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`orderID`),
  ADD KEY `order_ID_index` (`orderID`),
  ADD KEY `order_customerID_index` (`custID`),
  ADD KEY `adminID` (`adminID`),
  ADD KEY `itemNO` (`itemNO`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`orNO`),
  ADD KEY `order_NO_index` (`orNO`),
  ADD KEY `billingID` (`billingID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `adminID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `billing`
--
ALTER TABLE `billing`
  MODIFY `billingID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `customer`
--
ALTER TABLE `customer`
  MODIFY `custID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `item`
--
ALTER TABLE `item`
  MODIFY `itemNO` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `order`
--
ALTER TABLE `order`
  MODIFY `orderID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `orNO` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `billing`
--
ALTER TABLE `billing`
  ADD CONSTRAINT `billing_ibfk_1` FOREIGN KEY (`orderID`) REFERENCES `order` (`orderID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `order`
--
ALTER TABLE `order`
  ADD CONSTRAINT `order_ibfk_1` FOREIGN KEY (`custID`) REFERENCES `customer` (`custID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_ibfk_2` FOREIGN KEY (`adminID`) REFERENCES `admin` (`adminID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `order_ibfk_3` FOREIGN KEY (`itemNO`) REFERENCES `item` (`itemNO`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`billingID`) REFERENCES `billing` (`billingID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
