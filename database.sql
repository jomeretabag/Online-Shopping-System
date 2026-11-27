CREATE DATABASE IF NOT EXISTS online_shopping_system
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE online_shopping_system;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    contact VARCHAR(30) NOT NULL DEFAULT '',
    address VARCHAR(500) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(60) NOT NULL,
    icon VARCHAR(12) NOT NULL,
    image_url VARCHAR(1000) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(500) NOT NULL,
    price DECIMAL(10,2) UNSIGNED NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    icon VARCHAR(12) NOT NULL,
    image_url VARCHAR(1000) NOT NULL,
    featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_products_category (category_id),
    UNIQUE KEY uq_products_name (name),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id)
        REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

SET @category_image_migration = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'image_url') = 0,
    'ALTER TABLE categories ADD COLUMN image_url VARCHAR(1000) NOT NULL DEFAULT '''' AFTER icon',
    'SELECT 1'
);
PREPARE category_image_statement FROM @category_image_migration;
EXECUTE category_image_statement;
DEALLOCATE PREPARE category_image_statement;

SET @product_image_migration = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'image_url') = 0,
    'ALTER TABLE products ADD COLUMN image_url VARCHAR(1000) NOT NULL DEFAULT '''' AFTER icon',
    'SELECT 1'
);
PREPARE product_image_statement FROM @product_image_migration;
EXECUTE product_image_statement;
DEALLOCATE PREPARE product_image_statement;

CREATE TABLE IF NOT EXISTS carts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    session_key CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_carts_session_key (session_key),
    KEY idx_carts_user (user_id),
    CONSTRAINT fk_carts_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    cart_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_cart_product (cart_id, product_id),
    CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id)
        REFERENCES carts (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_items_product FOREIGN KEY (product_id)
        REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    reference VARCHAR(20) NOT NULL,
    customer_name VARCHAR(100) NOT NULL,
    contact VARCHAR(30) NOT NULL,
    shipping_address VARCHAR(500) NOT NULL,
    payment_method VARCHAR(40) NOT NULL,
    total DECIMAL(10,2) UNSIGNED NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'Processing',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_reference (reference),
    KEY idx_orders_user_date (user_id, created_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NULL,
    product_name VARCHAR(120) NOT NULL,
    unit_price DECIMAL(10,2) UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    KEY idx_order_items_order (order_id),
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
        REFERENCES orders (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id)
        REFERENCES products (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

UPDATE categories SET name = 'Electronics' WHERE name = 'Tech';
UPDATE categories SET name = 'Clothing' WHERE name = 'Fashion';
UPDATE categories SET name = 'Beauty & Personal Care' WHERE name = 'Accessories';

INSERT INTO categories (name, icon, image_url) VALUES
    ('Electronics', '◉', 'https://images.pexels.com/photos/4917455/pexels-photo-4917455.jpeg?auto=compress&cs=tinysrgb&w=900'),
    ('Clothing', '✿', 'https://images.pexels.com/photos/36942017/pexels-photo-36942017.jpeg?auto=compress&cs=tinysrgb&w=900'),
    ('Home & Living', '⌂', 'https://images.pexels.com/photos/7063741/pexels-photo-7063741.jpeg?auto=compress&cs=tinysrgb&w=900'),
    ('Beauty & Personal Care', '✦', 'https://images.pexels.com/photos/15569182/pexels-photo-15569182.jpeg?auto=compress&cs=tinysrgb&w=900')
ON DUPLICATE KEY UPDATE icon = VALUES(icon), image_url = VALUES(image_url);

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = CASE c.name
    WHEN 'Electronics' THEN 'https://images.pexels.com/photos/4917455/pexels-photo-4917455.jpeg?auto=compress&cs=tinysrgb&w=900'
    WHEN 'Clothing' THEN 'https://images.pexels.com/photos/36942017/pexels-photo-36942017.jpeg?auto=compress&cs=tinysrgb&w=900'
    WHEN 'Home & Living' THEN 'https://images.pexels.com/photos/7063741/pexels-photo-7063741.jpeg?auto=compress&cs=tinysrgb&w=900'
    ELSE 'https://images.pexels.com/photos/15569182/pexels-photo-15569182.jpeg?auto=compress&cs=tinysrgb&w=900'
END
WHERE p.image_url = '';

INSERT INTO products (category_id, name, description, price, stock, icon, image_url, featured) VALUES
    ((SELECT id FROM categories WHERE name = 'Electronics'), 'Wireless Earbuds', 'Compact true-wireless earbuds with clear sound, a pocket-size charging case, and an easy fit for commutes or study sessions.', 1499.00, 24, '🎧', 'https://images.pexels.com/photos/11599421/pexels-photo-11599421.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Electronics'), 'Bluetooth Speaker', 'A portable Bluetooth speaker with room-filling sound, simple pairing, and a durable design for desk or weekend listening.', 1899.00, 16, '🔊', 'https://images.pexels.com/photos/4917455/pexels-photo-4917455.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Electronics'), 'Wireless Mouse', 'A comfortable wireless mouse with a precise optical sensor and a compact shape for work, school, or travel.', 699.00, 30, '🖱️', 'https://images.pexels.com/photos/7172697/pexels-photo-7172697.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Electronics'), 'Mechanical Keyboard', 'A sturdy mechanical keyboard with tactile keys and a satisfying feel for everyday typing and gaming.', 2399.00, 12, '⌨️', 'https://images.pexels.com/photos/9020272/pexels-photo-9020272.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Electronics'), 'Smart Watch', 'A versatile smartwatch for checking the time, tracking daily activity, and keeping useful notifications close at hand.', 3299.00, 14, '⌚', 'https://images.pexels.com/photos/5081914/pexels-photo-5081914.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Clothing'), 'Oversized T-Shirt', 'A relaxed-fit cotton tee with a soft feel and easy drape, made for comfortable everyday outfits.', 599.00, 35, '👕', 'https://images.pexels.com/photos/36942017/pexels-photo-36942017.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Clothing'), 'Hoodie', 'A cozy fleece-lined pullover hoodie with a roomy front pocket for cool mornings and laid-back days.', 1499.00, 20, '🧥', 'https://images.pexels.com/photos/28701960/pexels-photo-28701960.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Clothing'), 'Denim Jeans', 'Classic mid-rise denim jeans with a comfortable straight fit that pairs easily with everyday favorites.', 1299.00, 18, '👖', 'https://images.pexels.com/photos/10133274/pexels-photo-10133274.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Clothing'), 'Casual Sneakers', 'Lightweight casual sneakers with a cushioned sole for everyday walks, errands, and weekend plans.', 2199.00, 15, '👟', 'https://images.pexels.com/photos/1027130/pexels-photo-1027130.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Clothing'), 'Backpack', 'A practical day backpack with a roomy main compartment and handy pockets for school or daily essentials.', 1199.00, 22, '🎒', 'https://images.pexels.com/photos/37580640/pexels-photo-37580640.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Home & Living'), 'Desk Lamp', 'A compact adjustable desk lamp that brings focused light to a reading corner, study desk, or bedside table.', 899.00, 17, '💡', 'https://images.pexels.com/photos/7063741/pexels-photo-7063741.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Home & Living'), 'Water Bottle', 'A reusable insulated bottle designed to keep drinks close at hand at school, work, or on the go.', 499.00, 28, '🧴', 'https://images.pexels.com/photos/3737800/pexels-photo-3737800.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Home & Living'), 'Pillow', 'A soft, supportive pillow with a smooth cover to make your bed or favorite reading nook more comfortable.', 799.00, 19, '🛏️', 'https://images.pexels.com/photos/4271665/pexels-photo-4271665.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Home & Living'), 'Storage Organizer', 'A versatile home organizer that helps keep small everyday items tidy on a shelf, desk, or inside a cabinet.', 649.00, 21, '🗃️', 'https://images.pexels.com/photos/8581007/pexels-photo-8581007.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Home & Living'), 'Coffee Mug', 'A comfortable ceramic mug sized for your morning coffee, afternoon tea, or a quiet break at home.', 399.00, 32, '☕', 'https://images.pexels.com/photos/9261414/pexels-photo-9261414.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Beauty & Personal Care'), 'Facial Cleanser', 'A gentle daily facial cleanser that removes everyday buildup while leaving skin feeling fresh and comfortable.', 499.00, 26, '🫧', 'https://images.pexels.com/photos/15569182/pexels-photo-15569182.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Beauty & Personal Care'), 'Sunscreen', 'A lightweight broad-spectrum SPF 50 sunscreen for everyday face and body protection. Reapply as directed on the label.', 699.00, 24, '☀️', 'https://images.pexels.com/photos/16378485/pexels-photo-16378485.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Beauty & Personal Care'), 'Moisturizer', 'A nourishing daily face moisturizer with a comfortable, non-greasy feel for a simple morning or evening routine.', 649.00, 20, '🧴', 'https://images.pexels.com/photos/33756874/pexels-photo-33756874.jpeg?auto=compress&cs=tinysrgb&w=900', 1),
    ((SELECT id FROM categories WHERE name = 'Beauty & Personal Care'), 'Perfume', 'A polished everyday fragrance in a travel-friendly bottle, suitable for gifting or adding a finishing touch to your routine.', 1599.00, 13, '🌸', 'https://images.pexels.com/photos/15096784/pexels-photo-15096784.jpeg?auto=compress&cs=tinysrgb&w=900', 0),
    ((SELECT id FROM categories WHERE name = 'Beauty & Personal Care'), 'Hair Dryer', 'A compact hair dryer with multiple heat settings and a concentrator nozzle for convenient at-home styling.', 1999.00, 11, '💨', 'https://images.pexels.com/photos/3993328/pexels-photo-3993328.jpeg?auto=compress&cs=tinysrgb&w=900', 0)
ON DUPLICATE KEY UPDATE
    category_id = VALUES(category_id),
    description = VALUES(description),
    price = VALUES(price),
    icon = VALUES(icon),
    image_url = VALUES(image_url),
    featured = VALUES(featured);
