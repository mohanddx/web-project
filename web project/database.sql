CREATE DATABASE IF NOT EXISTS tech_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tech_store;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT NOT NULL,
  price DECIMAL(10, 2) NOT NULL,
  discount TINYINT NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  image VARCHAR(255) NOT NULL,
  is_top_sale TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (category_id) REFERENCES categories(id)
);

CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  customer_name VARCHAR(100) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address VARCHAR(255) NOT NULL,
  total_amount DECIMAL(10, 2) NOT NULL,
  status ENUM('pending', 'confirmed', 'shipped', 'cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10, 2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
);

INSERT IGNORE INTO categories (id, name) VALUES
  (1, 'Laptops'),
  (2, 'Tablets'),
  (3, 'Keyboards'),
  (4, 'Bags');

INSERT INTO products (id, category_id, name, description, price, discount, stock, image, is_top_sale) VALUES
  (1, 1, 'AeroBook Pro 15', 'Slim 15-inch ultrabook with 16GB RAM and 512GB SSD for coding and projects.', 1199.00, 15, 10, 'assets/images/notebook.jpg', 1),
  (2, 1, 'HP Pavilion 14', 'Lightweight Windows 11 student laptop with crisp FHD display.', 849.00, 10, 12, 'assets/images/shopping.jpg', 1),
  (3, 2, 'SlatePad Air + Stylus', '11-inch tablet with stylus for digital notes and studying.', 699.00, 20, 15, 'assets/images/tablet.jpg', 1),
  (4, 3, 'Lapcare USB Keyboard', 'Quiet compact USB keyboard for everyday desk setups.', 45.00, 0, 25, 'assets/images/keyboard.jpg', 1),
  (5, 4, 'Urban Leather Bag', 'Padded carry bag fitting up to 15-inch laptops and tablets.', 129.00, 15, 10, 'assets/images/lap-bag-.jpg', 0),
  (6, 2, 'SlatePad Mini Kit', 'Portable 10-inch tablet ideal for reading PDFs and online quizzes.', 499.00, 10, 14, 'assets/images/tablet.jpg', 0)
ON DUPLICATE KEY UPDATE id = id;
