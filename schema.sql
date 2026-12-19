CREATE DATABASE IF NOT EXISTS pizzahouse_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pizzahouse_db;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS pizzas (
    pizza_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NOT NULL DEFAULT '',
    image_file VARCHAR(255) NOT NULL DEFAULT '',
    price DECIMAL(10,2) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

ALTER TABLE pizzas
    ADD COLUMN IF NOT EXISTS description VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS image_file VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS is_available TINYINT(1) NOT NULL DEFAULT 1;

INSERT INTO pizzas (name, description, image_file, price)
SELECT 'Margherita', 'Tomato sauce, mozzarella, and basil', 'mergherita.png', 20.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Margherita')
UNION ALL SELECT 'Pepperoni', 'Mozzarella and pepperoni', 'pepperoni.png', 25.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Pepperoni')
UNION ALL SELECT 'Garden Veggie', 'Fresh vegetables and mozzarella', 'garden_veggie.png', 23.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Garden Veggie')
UNION ALL SELECT 'Chicken BBQ', 'Smoky BBQ sauce, chicken, and mozzarella', 'chicken_bbq.jpg', 25.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Chicken BBQ')
UNION ALL SELECT 'Chicken Mushroom', 'Chicken, mushrooms, and mozzarella', 'chicken_mushroom.png', 25.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Chicken Mushroom')
UNION ALL SELECT 'Spicy Tuna', 'Seasoned tuna, spicy sauce, and mozzarella', 'spicy_tuna.png', 23.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Spicy Tuna')
UNION ALL SELECT 'Seafood', 'Seafood toppings, tomato sauce, and mozzarella', 'seafood.png', 28.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Seafood')
UNION ALL SELECT 'Beef Blackpepper', 'Seasoned beef, black pepper sauce, and mozzarella', 'beef_blackpepper.png', 30.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Beef Blackpepper')
UNION ALL SELECT 'Wagyu', 'Premium wagyu beef, signature sauce, and mozzarella', 'wagyu.png', 50.00 WHERE NOT EXISTS (SELECT 1 FROM pizzas WHERE name = 'Wagyu');

UPDATE pizzas SET
    description = CASE WHEN description = '' THEN CASE name
        WHEN 'Margherita' THEN 'Tomato sauce, mozzarella, and basil'
        WHEN 'Pepperoni' THEN 'Mozzarella and pepperoni'
        WHEN 'Garden Veggie' THEN 'Fresh vegetables and mozzarella'
        WHEN 'Chicken BBQ' THEN 'Smoky BBQ sauce, chicken, and mozzarella'
        WHEN 'Chicken Mushroom' THEN 'Chicken, mushrooms, and mozzarella'
        WHEN 'Spicy Tuna' THEN 'Seasoned tuna, spicy sauce, and mozzarella'
        WHEN 'Seafood' THEN 'Seafood toppings, tomato sauce, and mozzarella'
        WHEN 'Beef Blackpepper' THEN 'Seasoned beef, black pepper sauce, and mozzarella'
        WHEN 'Wagyu' THEN 'Premium wagyu beef, signature sauce, and mozzarella'
        ELSE description END ELSE description END,
    image_file = CASE WHEN image_file = '' THEN CASE name
        WHEN 'Margherita' THEN 'mergherita.png'
        WHEN 'Pepperoni' THEN 'pepperoni.png'
        WHEN 'Garden Veggie' THEN 'garden_veggie.png'
        WHEN 'Chicken BBQ' THEN 'chicken_bbq.jpg'
        WHEN 'Chicken Mushroom' THEN 'chicken_mushroom.png'
        WHEN 'Spicy Tuna' THEN 'spicy_tuna.png'
        WHEN 'Seafood' THEN 'seafood.png'
        WHEN 'Beef Blackpepper' THEN 'beef_blackpepper.png'
        WHEN 'Wagyu' THEN 'wagyu.png'
        ELSE image_file END ELSE image_file END;

CREATE TABLE IF NOT EXISTS loyalty_accounts (
    user_id INT UNSIGNED PRIMARY KEY,
    current_points INT NOT NULL DEFAULT 0,
    lifetime_earned INT UNSIGNED NOT NULL DEFAULT 0,
    total_redeemed INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_loyalty_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    order_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    customer_name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL DEFAULT '',
    phone VARCHAR(30) NOT NULL,
    order_date DATE NULL,
    order_time TIME NULL,
    order_type ENUM('pickup','delivery') NOT NULL DEFAULT 'delivery',
    delivery_address TEXT NULL,
    special_requests TEXT NULL,
    payment_method ENUM('cash_on_delivery','online','legacy') NOT NULL DEFAULT 'legacy',
    payment_status ENUM('pending','paid','refunded') NOT NULL DEFAULT 'pending',
    status ENUM('pending','processing','completed','cancelled','refunded') NOT NULL DEFAULT 'pending',
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    loyalty_points_credited TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS user_id INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS payment_method ENUM('cash_on_delivery','online','legacy') NOT NULL DEFAULT 'legacy',
    ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','refunded') NOT NULL DEFAULT 'pending',
    ADD COLUMN IF NOT EXISTS status ENUM('pending','processing','completed','cancelled','refunded') NOT NULL DEFAULT 'pending',
    ADD COLUMN IF NOT EXISTS total DECIMAL(10,2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS loyalty_points_credited TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS reward_redemptions (
    redemption_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    pizza_id INT NOT NULL,
    points_spent INT UNSIGNED NOT NULL DEFAULT 300,
    status ENUM('in_cart','ordered','cancelled') NOT NULL DEFAULT 'in_cart',
    order_id INT UNSIGNED NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_redemption_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL,
    pizza_id INT NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    price_each DECIMAL(10,2) NOT NULL,
    pizza_name VARCHAR(100) NOT NULL DEFAULT '',
    image VARCHAR(255) NOT NULL DEFAULT '',
    reward_redemption_id INT UNSIGNED NULL,
    CONSTRAINT fk_order_item_reward FOREIGN KEY (reward_redemption_id) REFERENCES reward_redemptions(redemption_id)
) ENGINE=InnoDB;

ALTER TABLE order_items
    ADD COLUMN IF NOT EXISTS pizza_name VARCHAR(100) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS image VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS reward_redemption_id INT UNSIGNED NULL;

UPDATE orders AS o
JOIN (
    SELECT order_id, SUM(quantity * price_each) AS items_total
    FROM order_items
    GROUP BY order_id
) AS item_totals ON item_totals.order_id = o.order_id
SET o.total = item_totals.items_total
WHERE o.total = 0 AND item_totals.items_total > 0;

CREATE TABLE IF NOT EXISTS cart_items (
    cart_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    pizza_id INT NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    reward_redemption_id INT UNSIGNED NULL UNIQUE,
    cart_slot INT UNSIGNED GENERATED ALWAYS AS (COALESCE(reward_redemption_id, 0)) STORED,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_reward FOREIGN KEY (reward_redemption_id) REFERENCES reward_redemptions(redemption_id) ON DELETE CASCADE,
    UNIQUE KEY uniq_cart_product (user_id, pizza_id, cart_slot)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loyalty_transactions (
    transaction_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    order_id INT UNSIGNED NULL,
    redemption_id INT UNSIGNED NULL,
    points INT NOT NULL,
    transaction_type ENUM('earned','redeemed','refund') NOT NULL,
    description VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_loyalty_transaction_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_loyalty_transaction_redemption FOREIGN KEY (redemption_id) REFERENCES reward_redemptions(redemption_id) ON DELETE SET NULL,
    UNIQUE KEY uniq_earned_order (order_id, transaction_type)
) ENGINE=InnoDB;
