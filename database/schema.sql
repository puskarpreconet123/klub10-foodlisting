-- ============================================================
-- Ola Pizza Restaurant — MySQL Database Schema & Seed Data
-- ============================================================

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    address TEXT,
    role ENUM('customer','admin') DEFAULT 'customer',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- COUPONS
-- ============================================================
CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    type ENUM('percent', 'fixed') NOT NULL DEFAULT 'percent',
    value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0.00,
    active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- CATEGORIES
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT '🍽️',
    sort_order INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- MENU ITEMS
-- ============================================================
CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    base_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    has_sizes TINYINT(1) DEFAULT 0,
    sort_order INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- ITEM SIZES (for items that have sizes e.g. pizza)
-- ============================================================
CREATE TABLE IF NOT EXISTS item_sizes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    label VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (item_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- ITEM OPTIONS (add-ons / extras)
-- ============================================================
CREATE TABLE IF NOT EXISTS item_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    item_id INT NOT NULL,
    label VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) DEFAULT 0.00,
    option_type ENUM('checkbox','radio') DEFAULT 'checkbox',
    is_required TINYINT(1) DEFAULT 0,
    FOREIGN KEY (item_id) REFERENCES menu_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- ORDERS
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    status ENUM('pending','received','preparing','out_for_delivery','delivered','cancelled') DEFAULT 'pending',
    delivery_type ENUM('delivery','pickup') DEFAULT 'delivery',
    payment_method ENUM('stripe','cod') DEFAULT 'cod',
    payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
    stripe_payment_intent VARCHAR(255) DEFAULT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL,
    delivery_address TEXT,
    phone VARCHAR(50),
    notes TEXT,
    coupon_code VARCHAR(50) DEFAULT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- ORDER ITEMS
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT DEFAULT NULL,
    item_name VARCHAR(255) NOT NULL,
    size_label VARCHAR(100) DEFAULT NULL,
    options_label TEXT DEFAULT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES menu_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- SEED DATA FOR TABLE: users
-- ============================================================
INSERT INTO users (id, name, email, password_hash, phone, address, role, created_at) VALUES (1, 'Admin', 'admin@foodhouse.com', '$2y$12$65BrtFjMTAs1yptlvTi83.BG15.hZa4t39VI5W4Ivo7tXlVICc2ou', NULL, NULL, 'admin', '2026-06-20 06:34:08');
INSERT INTO users (id, name, email, password_hash, phone, address, role, created_at) VALUES (2, 'Test', 'test@example.com', '$2y$12$en0yDjDGTUUCbDWLhyD0Qe46BYnPjyJ/N/JSmpS3vY96GA5L5tlAu', '', NULL, 'customer', '2026-06-20 07:00:38');
INSERT INTO users (id, name, email, password_hash, phone, address, role, created_at) VALUES (3, 'Puskar Das', 'puskar123@gmail.com', '$2y$12$n/1/GW4W0nwgSRS4InulA.VFqTHTe66FAYIYpbgNXGtdyoSVuvaLu', 8996762027, NULL, 'customer', '2026-06-20 08:56:16');

-- ============================================================
-- SEED DATA FOR TABLE: coupons
-- ============================================================
INSERT INTO coupons (id, code, type, value, min_order, active, created_at) VALUES (1, 'DISCOUNT20', 'percent', '20.0', '12.0', 1, '2026-06-20 09:16:32');
INSERT INTO coupons (id, code, type, value, min_order, active, created_at) VALUES (2, 'WELCOME10', 'percent', '10.0', '10.0', 1, '2026-06-20 09:17:10');
INSERT INTO coupons (id, code, type, value, min_order, active, created_at) VALUES (3, 'SAVE5', 'fixed', '5.0', '15.0', 1, '2026-06-20 09:17:10');

-- ============================================================
-- SEED DATA FOR TABLE: categories
-- ============================================================
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (1, 'Salads', 'salads', '🥗', 1, 0);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (2, 'Pizza', 'pizza', '🍕', 3, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (3, 'Burgers', 'burgers', '🍔', 2, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (4, 'Pasta', 'pasta', '🍝', 4, 0);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (5, 'Sides', 'sides', '🍟', 5, 0);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (6, 'Desserts', 'desserts', '🍰', 6, 0);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (7, 'Drinks', 'drinks', '🥤', 7, 0);

-- ============================================================
-- SEED DATA FOR TABLE: menu_items
-- ============================================================
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (1, 1, 'Mixed Salad', 'Fresh garden salad with house dressing', 4.9, NULL, 0, 0, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (2, 1, 'Tuna Salad', 'With premium tuna, olives and capers', 6.5, NULL, 0, 0, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (3, 1, 'Chicken Salad', 'Grilled chicken on mixed greens with honey mustard', 7.9, NULL, 0, 0, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (4, 2, 'Pizza Margherita', 'Classic tomato, mozzarella and fresh basil', 8.5, 'item_1781942526_6225.jpg', 1, 1, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (5, 2, 'Pizza Salami', 'Rich tomato sauce with premium salami', '9.0', 'item_1781942686_8607.jpg', 1, 1, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (6, 2, 'Pizza Hawaii', 'Tomato, mozzarella, ham and pineapple', '9.0', 'item_1781942701_4958.jpg', 1, 1, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (7, 2, 'Pizza BBQ Chicken', 'BBQ sauce, grilled chicken, red onion, peppers', '10.0', 'item_1781942741_4376.jpg', 1, 1, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (8, 2, 'Pizza Funghi', 'Tomato, mozzarella and fresh mushrooms', '9.0', 'item_1781942758_8238.jpg', 1, 1, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (9, 2, 'Pizza Quattro Formaggi', 'Four cheese blend on tomato base', 9.5, 'item_1781942774_6215.jpg', 1, 1, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (10, 2, 'Pizza Diavola', 'Spicy salami, chilli, tomato, mozzarella', 9.5, 'item_1781942788_2377.jpg', 1, 1, 0, '2026-06-20 06:34:08');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (11, 3, 'Beef Burger', 'Beef patty, Onions, Lettuce, Tomatoes, Pickles, Ketchup, Mayo, Mustard', 8.5, 'item_1781939643_5113.jpg', 1, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (12, 3, 'BBQ Chicken', 'Grilled Chicken, Mozza Cheese, Grilled Onion, Lettuce, Mayo, BBQ Sauce', 9.9, 'item_1781939745_8624.jpg', 1, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (13, 3, 'Crispy Chicken', 'Crispy Chicken, Cheeder Cheese, Grilled Onion, Tomatoes, Lettuce, Pickles, Garlic Sauce, Mayo, Chipotle Sauce', 8.5, 'item_1781939853_8967.jpg', 1, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (14, 3, 'Spicy Buffalo', 'Crispy Chicken, Mozza Cheese, Grilled Onion, Tomatoes, Lettuce, Garlic Sauce &amp;amp; Buffalo Sauce', 8.9, 'item_1781940223_7420.jpg', 1, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (15, 3, 'Spicy Tandoori', 'Tandoori Chicken, Chedder Chese, Grilled Onion, Tomatoes, Lettuce, Pickles, Garlic Sauce, Mayo', 9.9, 'item_1781939195_3785.jpg', 1, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (16, 4, 'Spaghetti Bolognese', 'Traditional beef ragù with spaghetti, parmesan', 8.9, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (17, 4, 'Penne Arrabiata', 'Spicy tomato sauce, garlic, chilli, parmesan', 7.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (18, 4, 'Fettuccine Carbonara', 'Pancetta, egg, pecorino, black pepper', 9.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (19, 4, 'Pesto Gnocchi', 'Potato gnocchi with basil pesto and cherry tomatoes', 8.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (20, 5, 'French Fries', 'Crispy golden fries with house seasoning', 2.9, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (21, 5, 'Garlic Bread', 'Toasted baguette with garlic butter and herbs', 2.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (22, 5, 'Mozzarella Sticks', '6 crispy mozzarella sticks with marinara sauce', 4.9, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (23, 5, 'Onion Rings', 'Beer-battered onion rings (8 pieces)', 3.9, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (24, 5, 'Coleslaw', 'Homemade creamy coleslaw', '2.0', NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (25, 6, 'Tiramisu', 'Classic Italian tiramisu with mascarpone', 4.9, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (26, 6, 'Chocolate Lava Cake', 'Warm chocolate cake with vanilla ice cream', 5.9, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (27, 6, 'Cheesecake', 'New York style cheesecake with berry coulis', 4.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (28, 6, 'Ice Cream', '2 scoops — vanilla, chocolate or strawberry', 3.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (29, 7, 'Coca-Cola', '0.33L / 0.5L can', '2.0', NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (30, 7, 'Still Water', '0.5L mineral water', 1.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (31, 7, 'Orange Juice', 'Freshly squeezed 0.3L', 2.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (32, 7, 'Lemonade', 'House-made lemonade with mint', 2.9, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (33, 7, 'Iced Tea', 'Peach or lemon iced tea 0.4L', 2.5, NULL, 0, 0, 0, '2026-06-20 06:34:09');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (34, 3, 'Chicken Paradise', 'Grilled Chicken, Mozza Cheese, Grilled Pineapple, Lettuce, Onions, Mayo, Jalapenosw, Garlic Sauce', 8.2, 'item_1781940329_4630.jpg', 1, 0, 0, '2026-06-20 07:25:29');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (37, 3, 'Hawaiian Burger', 'Beef Patty, Grilled Pineapple, Mozza Cheese, Onions, Tomatoes, Lettuce, Mayo, BBQ Sauce', 9.49, 'item_1781940454_8827.jpg', 1, 0, 0, '2026-06-20 07:27:34');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (38, 3, 'Cheese Burger', 'Beef Patty, Chedder Cheese, Grilled Onions, Tomatoes, Pickles, Lettuce, Ketchup, Mayo, Mustard', 7.9, 'item_1781941121_5500.jpg', 1, 0, 0, '2026-06-20 07:38:41');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (39, 3, 'Beef Bacon', 'Beef Bacons, Beef Patty, Chedder Cheese, Grilled Onions, Tomatoes, Pickles, Lettuce, Ketchup, Mayo, Mustard', 8.45, 'item_1781941347_3397.jpg', 1, 0, 0, '2026-06-20 07:42:27');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (40, 3, 'Creamy Mushroom', 'Beef Patty, Cream of Mushroom, Mozza Cheese, Grilled Onions, Mayo', 7.25, 'item_1781941432_9363.jpg', 1, 0, 0, '2026-06-20 07:43:52');

-- ============================================================
-- SEED DATA FOR TABLE: item_sizes
-- ============================================================
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (41, 4, '20cm', 8.5, 0);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (42, 4, '26cm', 9.5, 1);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (43, 4, '32cm', '10.0', 2);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (44, 4, '40cm', '13.0', 3);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (45, 4, '60x40cm', '16.0', 4);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (46, 5, '20cm', '9.0', 0);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (47, 5, '26cm', '10.0', 1);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (48, 5, '32cm', 10.5, 2);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (49, 5, '40cm', 13.5, 3);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (50, 5, '60x40cm', 16.5, 4);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (51, 6, '20cm', '9.0', 0);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (52, 6, '26cm', '10.0', 1);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (53, 6, '32cm', 10.5, 2);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (54, 6, '40cm', '14.0', 3);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (55, 6, '60x40cm', '17.0', 4);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (56, 7, '20cm', '10.0', 0);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (57, 7, '26cm', '11.0', 1);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (58, 7, '32cm', 11.5, 2);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (59, 7, '40cm', '15.0', 3);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (60, 7, '60x40cm', '18.0', 4);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (61, 8, '20cm', '9.0', 0);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (62, 8, '26cm', '10.0', 1);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (63, 8, '32cm', 10.5, 2);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (64, 8, '40cm', 13.5, 3);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (65, 8, '60x40cm', 16.5, 4);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (66, 9, '20cm', 9.5, 0);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (67, 9, '26cm', 10.5, 1);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (68, 9, '32cm', 11.5, 2);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (69, 9, '40cm', 14.5, 3);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (70, 9, '60x40cm', 17.5, 4);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (71, 10, '20cm', 9.5, 0);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (72, 10, '26cm', 10.5, 1);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (73, 10, '32cm', '11.0', 2);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (74, 10, '40cm', '14.0', 3);
INSERT INTO item_sizes (id, item_id, label, price, sort_order) VALUES (75, 10, '60x40cm', '17.0', 4);

-- ============================================================
-- SEED DATA FOR TABLE: item_options
-- ============================================================
-- No data

-- ============================================================
-- SEED DATA FOR TABLE: orders
-- ============================================================
INSERT INTO orders (id, user_id, status, delivery_type, payment_method, payment_status, stripe_payment_intent, subtotal, delivery_fee, total, delivery_address, phone, notes, created_at, updated_at, coupon_code, discount_amount) VALUES (1, 3, 'received', 'delivery', 'cod', 'pending', NULL, 9.9, 2.5, 12.4, 'DSgfxdf egsf', 8996762027, 'sfdgb sgfds', '2026-06-20 08:57:42', NULL, NULL, '0.0');
INSERT INTO orders (id, user_id, status, delivery_type, payment_method, payment_status, stripe_payment_intent, subtotal, delivery_fee, total, delivery_address, phone, notes, created_at, updated_at, coupon_code, discount_amount) VALUES (2, 3, 'cancelled', 'delivery', 'stripe', 'pending', 'pi_3TkKp117mw0Y0J3z00GdUtni', 16.35, 2.5, 18.85, '15A dhirendra nath ghosh road', 8996762027, '', '2026-06-20 09:04:43', NULL, NULL, '0.0');
INSERT INTO orders (id, user_id, status, delivery_type, payment_method, payment_status, stripe_payment_intent, subtotal, delivery_fee, total, delivery_address, phone, notes, created_at, updated_at, coupon_code, discount_amount) VALUES (3, 3, 'pending', 'delivery', 'stripe', 'pending', 'pi_3TkL3j17mw0Y0J3z0cVf6Vo7', 18.4, 2.5, 17.22, '15A dhirendra nath ghosh road', 8996762027, 'RAWGADFCZ', '2026-06-20 09:19:55', NULL, 'DISCOUNT20', 3.68);
INSERT INTO orders (id, user_id, status, delivery_type, payment_method, payment_status, stripe_payment_intent, subtotal, delivery_fee, total, delivery_address, phone, notes, created_at, updated_at, coupon_code, discount_amount) VALUES (4, 3, 'pending', 'pickup', 'cod', 'pending', NULL, '34.0', '0.0', '29.0', '15A dhirendra nath ghosh road', 8996762027, '', '2026-06-20 09:33:56', NULL, 'SAVE5', '5.0');

-- ============================================================
-- SEED DATA FOR TABLE: order_items
-- ============================================================
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (1, 1, 12, 'BBQ Chicken', NULL, NULL, 1, 9.9);
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (2, 2, 38, 'Cheese Burger', NULL, NULL, 1, 7.9);
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (3, 2, 39, 'Beef Bacon', NULL, NULL, 1, 8.45);
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (4, 3, 11, 'Beef Burger', NULL, NULL, 1, 8.5);
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (5, 3, 12, 'BBQ Chicken', NULL, NULL, 1, 9.9);
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (6, 4, 11, 'Beef Burger', NULL, NULL, 4, 8.5);
