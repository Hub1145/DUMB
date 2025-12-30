-- Users Table: Stores basic login and status information for users.
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `phone_number` VARCHAR(255) NOT NULL,
  `username` VARCHAR(255) NULL,
  `email` VARCHAR(255) NULL,
  `password` VARCHAR(255) NOT NULL,
  `status` ENUM('unverified', 'pending_verification', 'pending_payment', 'active', 'suspended') NOT NULL DEFAULT 'unverified',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `phone_number` (`phone_number`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
);

-- Admins Table: Stores login information for administrators.
CREATE TABLE `admins` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(255) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
);

-- Insert a default admin user: admin / password
INSERT INTO `admins` (`username`, `password`) VALUES ('admin', '$2y$10$9.p2k.3.0qU/7w.9jJ2/a.8Y6O1W2Z.p8x3.1o2z.a6s3/4k5K.e'); -- Hashed 'password'

-- Verifications Table: Stores user-submitted PII for verification.
CREATE TABLE `verifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `full_name` VARCHAR(255) NOT NULL,
  `dob` DATE NOT NULL,
  `country` VARCHAR(255) NOT NULL,
  `photo_path` VARCHAR(255) NOT NULL,
  `id_card_path` VARCHAR(255) NOT NULL,
  `ssn` VARBINARY(255) NOT NULL, -- Encrypted
  `encryption_iv` VARBINARY(16) NOT NULL, -- IV for SSN
  `phone_number` VARCHAR(255) NOT NULL,
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_by` INT NULL,
  `reviewed_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`reviewed_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
);

-- Payments Table: Tracks user deposits.
CREATE TABLE `payments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `amount` DECIMAL(18, 8) NOT NULL,
  `currency` VARCHAR(10) NOT NULL DEFAULT 'USDT',
  `transaction_id` VARCHAR(255) NULL, -- User-provided transaction hash
  `status` ENUM('pending', 'confirmed', 'failed') NOT NULL DEFAULT 'pending',
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `confirmed_by` INT NULL,
  `confirmed_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`confirmed_by`) REFERENCES `admins`(`id`) ON DELETE SET NULL
);

-- Support Tickets Table: Main table for user support requests.
CREATE TABLE `support_tickets` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('open', 'in_progress', 'closed') NOT NULL DEFAULT 'open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
);

-- Ticket Replies Table: Stores replies to support tickets from users or admins.
CREATE TABLE `ticket_replies` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `ticket_id` INT NOT NULL,
  `user_id` INT NULL,
  `admin_id` INT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`admin_id`) REFERENCES `admins`(`id`) ON DELETE CASCADE
);
