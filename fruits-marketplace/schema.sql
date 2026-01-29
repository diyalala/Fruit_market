-- Fruits Marketplace Database Schema
-- Drop database if exists (use only for fresh install)
-- DROP DATABASE IF EXISTS fruits_marketplace;
CREATE DATABASE IF NOT EXISTS fruits_marketplace;
USE fruits_marketplace;

-- Users table with enhanced security
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'seller', 'buyer') NOT NULL DEFAULT 'buyer',
    profile_photo VARCHAR(255),
    full_name VARCHAR(100),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login_at TIMESTAMP NULL,
    password_changed_at TIMESTAMP NULL,
    failed_attempts INT DEFAULT 0,
    lockout_until TIMESTAMP NULL,
    status ENUM('active', 'inactive', 'locked') DEFAULT 'active',
    INDEX idx_role (role),
    INDEX idx_email (email),
    INDEX idx_status (status)
);

-- Password history for preventing reuse
CREATE TABLE password_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
);

-- Categories
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug)
);

-- Products
CREATE TABLE products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    seller_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image_path VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_seller_id (seller_id),
    INDEX idx_category_id (category_id),
    INDEX idx_is_active (is_active),
    FULLTEXT idx_product_search (name, description)
);

-- Cart
CREATE TABLE cart (
    id INT PRIMARY KEY AUTO_INCREMENT,
    buyer_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_buyer_cart (buyer_id)
);

-- Cart items
CREATE TABLE cart_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cart_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cart_id) REFERENCES cart(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_product (cart_id, product_id),
    INDEX idx_cart_id (cart_id)
);

-- Orders
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_number VARCHAR(20) UNIQUE NOT NULL,
    buyer_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    shipping_address TEXT NOT NULL,
    payment_method VARCHAR(50),
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_buyer_id (buyer_id),
    INDEX idx_status (status),
    INDEX idx_order_number (order_number)
);

-- Order items
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    seller_id INT NOT NULL,
    quantity INT NOT NULL,
    price_at_purchase DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_order_id (order_id),
    INDEX idx_seller_id (seller_id)
);

-- Audit logs
CREATE TABLE audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    event_type VARCHAR(100) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    metadata JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_event_type (event_type),
    INDEX idx_created_at (created_at)
);

-- Security logs
CREATE TABLE security_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_type ENUM('failed_login', 'successful_login', 'password_change', 'account_lockout', 'account_unlock', 'mfa_attempt') NOT NULL,
    user_id INT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_type (event_type),
    INDEX idx_user_id (user_id),
    INDEX idx_ip_address (ip_address)
);

-- Insert default admin (password: Admin@Secure123!)
-- Generate hash: password_hash('Admin@Secure123!', PASSWORD_BCRYPT)
INSERT INTO users (username, email, password_hash, role, full_name, status) VALUES
('admin', 'admin@freshfruits.com', '$2y$10$VYQN2H5B5LzB8Z8jKJmZQuJQ8cW9rL9N8cW9rL9N8cW9rL9N8cW9rL', 'admin', 'System Administrator', 'active');

-- Insert sample categories (without duplicates)
INSERT INTO categories (name, slug, description) VALUES
('Fresh Fruits', 'fresh-fruits', 'Seasonal and tropical fruits'),
('Organic Vegetables', 'organic-vegetables', 'Fresh organic vegetables and greens'),
('Organic Produce', 'organic-produce', 'Certified organic fruits and vegetables'),
('Fresh Berries', 'fresh-berries', 'Fresh berries and small fruits'),
('Tropical Fruits', 'tropical-fruits', 'Exotic fruits from around the world'),
('Leafy Greens', 'leafy-greens', 'Fresh salad greens and herbs'),
('Root Vegetables', 'root-vegetables', 'Potatoes, carrots, and other root vegetables');

-- Insert sample users (passwords are hashed versions of 'Password123!')
INSERT INTO users (username, email, password_hash, role, full_name, phone, address, status) VALUES
('john_farmer', 'john@freshfruits.com', '$2y$10$VYQN2H5B5LzB8Z8jKJmZQuJQ8cW9rL9N8cW9rL9N8cW9rL9N8cW9rL', 'seller', 'John Farmer', '+1234567891', '456 Farm Road, Countryside', 'active'),
('sara_gardens', 'sara@freshfruits.com', '$2y$10$VYQN2H5B5LzB8Z8jKJmZQuJQ8cW9rL9N8cW9rL9N8cW9rL9N8cW9rL', 'seller', 'Sara Gardens', '+1234567892', '789 Garden Lane, Greenville', 'active'),
('buyer1', 'buyer1@email.com', '$2y$10$VYQN2H5B5LzB8Z8jKJmZQuJQ8cW9rL9N8cW9rL9N8cW9rL9N8cW9rL', 'buyer', 'Alex Johnson', '+1234567893', '123 Buyer Street, City', 'active'),
('buyer2', 'buyer2@email.com', '$2y$10$VYQN2H5B5LzB8Z8jKJmZQuJQ8cW9rL9N8cW9rL9N8cW9rL9N8cW9rL', 'buyer', 'Maria Garcia', '+1234567894', '456 Customer Ave, Townsville', 'active');

-- Insert sample products
INSERT INTO products (seller_id, category_id, name, description, price, stock, is_active) VALUES
(2, 1, 'Fresh Organic Apples', 'Crisp organic apples, perfect for snacks and baking. Grown without pesticides.', 2.99, 150, 1),
(2, 1, 'Sweet Strawberries', 'Sweet and juicy strawberries, picked at peak ripeness. Perfect for desserts.', 4.99, 80, 1),
(2, 2, 'Fresh Carrots', 'Crunchy organic carrots, rich in vitamins and perfect for salads.', 1.99, 200, 1),
(3, 3, 'Organic Avocados', 'Creamy organic avocados, perfect for guacamole or toast.', 3.50, 60, 1),
(3, 4, 'Blueberries', 'Antioxidant-rich blueberries, great for smoothies and baking.', 5.99, 40, 1),
(3, 5, 'Mangoes', 'Sweet tropical mangoes, perfect for smoothies and desserts.', 2.99, 75, 1),
(2, 6, 'Spinach', 'Fresh leafy spinach, packed with iron and perfect for salads.', 2.49, 100, 1),
(3, 7, 'Potatoes', 'Versatile potatoes, great for roasting, mashing, or frying.', 1.99, 180, 1),
(2, 1, 'Bananas', 'Sweet bananas, excellent source of potassium.', 0.99, 300, 1),
(3, 2, 'Broccoli', 'Fresh broccoli, perfect for steaming or stir-fry.', 2.99, 90, 1);

-- Create carts for buyers
INSERT INTO cart (buyer_id) VALUES (4), (5);

-- Create triggers for password history
DELIMITER //
CREATE TRIGGER after_password_update
AFTER UPDATE ON users
FOR EACH ROW
BEGIN
    IF NEW.password_hash != OLD.password_hash THEN
        INSERT INTO password_history (user_id, password_hash) 
        VALUES (NEW.id, OLD.password_hash);
    END IF;
END //
DELIMITER ;

UPDATE users
SET 
  password_hash = '$2y$10$HPNsfPi9ilGVxMPo4GBBbOIN7kgFm5wlIfixm00sFlQD2F2ZJy0w.',
  password_changed_at = NOW(),
  failed_attempts = 0,
  lockout_until = NULL
WHERE role = 'admin';

ALTER TABLE users
  ADD mfa_enabled TINYINT(1) NOT NULL DEFAULT 0,
  ADD mfa_secret VARCHAR(64) NULL;

ALTER TABLE users
  ADD mfa_method VARCHAR(20) NOT NULL DEFAULT 'email';

UPDATE users SET mfa_enabled = 0 WHERE role = 'admin';
UPDATE users SET mfa_enabled = 1 WHERE role IN ('buyer','seller');

CREATE TABLE mfa_otps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  otp_hash VARCHAR(255) NOT NULL,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  attempt_count INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX(user_id),
  INDEX(expires_at),
  CONSTRAINT fk_mfa_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
