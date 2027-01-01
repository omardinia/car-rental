-- ============================================================================
-- Car Rental Management System — Database Seed
-- Version: 1.0
-- Development/Demo Data
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------
-- 1. ROLES
-- -----------------------------------------------------------
INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'admin', 'Full system access and configuration'),
(2, 'manager', 'Daily operations management, excluding user management'),
(3, 'staff', 'Limited access to assigned tasks');

-- -----------------------------------------------------------
-- 2. PERMISSIONS
-- -----------------------------------------------------------
INSERT INTO `permissions` (`id`, `slug`, `description`) VALUES
(1,  'vehicles.view', 'View vehicle list and details'),
(2,  'vehicles.create', 'Add new vehicles'),
(3,  'vehicles.edit', 'Edit vehicle details'),
(4,  'vehicles.delete', 'Deactivate/delete vehicles'),
(5,  'bookings.view', 'View bookings'),
(6,  'bookings.create', 'Create bookings'),
(7,  'bookings.edit', 'Edit bookings'),
(8,  'bookings.cancel', 'Cancel bookings'),
(9,  'bookings.override_price', 'Manually adjust booking price'),
(10, 'customers.view', 'View customer records'),
(11, 'customers.create', 'Create new customers'),
(12, 'customers.edit', 'Edit customer details'),
(13, 'customers.verify', 'Verify customer documents/status'),
(14, 'users.view', 'View user accounts'),
(15, 'users.create', 'Create new user accounts'),
(16, 'users.edit', 'Edit user accounts'),
(17, 'users.delete', 'Deactivate/delete user accounts'),
(18, 'reports.view', 'View reports and statistics'),
(19, 'settings.manage', 'Manage system settings');

-- -----------------------------------------------------------
-- 3. ROLE PERMISSIONS
-- -----------------------------------------------------------
-- Admin: all permissions
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1, 1), (1, 2), (1, 3), (1, 4),
(1, 5), (1, 6), (1, 7), (1, 8), (1, 9),
(1, 10), (1, 11), (1, 12), (1, 13),
(1, 14), (1, 15), (1, 16), (1, 17),
(1, 18), (1, 19);

-- Manager: everything except user management and settings
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(2, 1), (2, 2), (2, 3), (2, 4),
(2, 5), (2, 6), (2, 7), (2, 8), (2, 9),
(2, 10), (2, 11), (2, 12), (2, 13),
(2, 18);

-- Staff: view and basic create/edit for vehicles, bookings, customers
INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(3, 1), (3, 5), (3, 6), (3, 7),
(3, 10), (3, 11);

-- -----------------------------------------------------------
-- 4. USERS (passwords are 'password' hashed with bcrypt)
-- -----------------------------------------------------------
INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role_id`, `status`) VALUES
(1, 'admin', 'admin@carrental.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'active'),
(2, 'staff', 'staff@carrental.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'active');

-- -----------------------------------------------------------
-- 5. VEHICLE CATEGORIES
-- -----------------------------------------------------------
INSERT INTO `vehicle_categories` (`id`, `name`, `description`) VALUES
(1, 'Economy', 'Small, fuel-efficient cars ideal for city driving'),
(2, 'Compact', 'Slightly larger than economy, good for short trips'),
(3, 'SUV', 'Sport Utility Vehicles, spacious and versatile'),
(4, 'Luxury', 'Premium vehicles with high-end features'),
(5, 'Van', 'Passenger or cargo vans for groups and hauling');

-- -----------------------------------------------------------
-- 6. VEHICLES (sample fleet)
-- -----------------------------------------------------------
INSERT INTO `vehicles` (`id`, `brand`, `model`, `year`, `registration_number`, `category_id`, `transmission`, `fuel_type`, `seats`, `doors`, `daily_price`, `status`) VALUES
(1, 'Toyota', 'Yaris', 2024, 'ABC-1234', 1, 'automatic', 'petrol', 5, 4, 45.00, 'active'),
(2, 'Honda', 'Civic', 2023, 'DEF-5678', 2, 'automatic', 'petrol', 5, 4, 55.00, 'active'),
(3, 'Ford', 'Explorer', 2025, 'GHI-9012', 3, 'automatic', 'diesel', 7, 5, 95.00, 'active'),
(4, 'BMW', '5 Series', 2024, 'JKL-3456', 4, 'automatic', 'petrol', 5, 4, 150.00, 'active'),
(5, 'Mercedes', 'Vito', 2023, 'MNO-7890', 5, 'manual', 'diesel', 9, 4, 110.00, 'maintenance'),
(6, 'Kia', 'Rio', 2022, 'PQR-1234', 1, 'manual', 'petrol', 5, 4, 40.00, 'active');

-- -----------------------------------------------------------
-- 7. BOOKING STATUSES
-- -----------------------------------------------------------
INSERT INTO `booking_statuses` (`id`, `name`, `display_name`, `description`, `sort_order`) VALUES
(1, 'pending',   'Pending',   'Awaiting admin confirmation', 1),
(2, 'confirmed', 'Confirmed', 'Booking approved and reserved', 2),
(3, 'active',    'Active',    'Vehicle is with the customer', 3),
(4, 'completed', 'Completed', 'Vehicle returned successfully', 4),
(5, 'cancelled', 'Cancelled', 'Booking was cancelled', 5),
(6, 'rejected',  'Rejected',  'Admin rejected the booking', 6);

-- -----------------------------------------------------------
-- 8. SYSTEM SETTINGS
-- -----------------------------------------------------------
INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `description`) VALUES
(1, 'company_name', 'Car Rental Co.', 'Public-facing company name'),
(2, 'company_email', 'info@carrental.local', 'Contact email address'),
(3, 'company_phone', '+1 (555) 123-4567', 'Business phone number'),
(4, 'currency', 'USD', 'Currency code for pricing'),
(5, 'date_format', 'Y-m-d', 'Default date format'),
(6, 'timezone', 'America/New_York', 'Server timezone'),
(7, 'booking_prefix', 'CR-', 'Prefix for booking reference numbers');

-- -----------------------------------------------------------
-- 9. PRICING (example seasonal rule – Global 10% surcharge in July)
-- -----------------------------------------------------------
INSERT INTO `pricing` (`id`, `vehicle_id`, `category_id`, `start_date`, `end_date`, `daily_price_override`, `multiplier`, `description`) VALUES
(1, NULL, NULL, '2026-07-01', '2026-08-01', NULL, 1.10, 'High season 10% surcharge');

-- Reset auto-increment values to avoid future conflicts
ALTER TABLE `roles` AUTO_INCREMENT = 10;
ALTER TABLE `permissions` AUTO_INCREMENT = 50;
ALTER TABLE `users` AUTO_INCREMENT = 10;
ALTER TABLE `vehicle_categories` AUTO_INCREMENT = 10;
ALTER TABLE `vehicles` AUTO_INCREMENT = 10;
ALTER TABLE `booking_statuses` AUTO_INCREMENT = 10;
ALTER TABLE `system_settings` AUTO_INCREMENT = 10;
ALTER TABLE `pricing` AUTO_INCREMENT = 10;

SET FOREIGN_KEY_CHECKS = 1;