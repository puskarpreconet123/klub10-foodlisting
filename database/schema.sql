-- ============================================================
-- KLUBB 10 Bar & Sky Lounge — MySQL Database Schema & Seed Data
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
    payment_method ENUM('cod') DEFAULT 'cod',
    payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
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
-- SITE SETTINGS
-- ============================================================
CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT DEFAULT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA FOR TABLE: users
-- ============================================================
INSERT INTO users (id, name, email, password_hash, phone, address, role, created_at) VALUES (1, 'Admin', 'admin@klubb10.com', '$2y$12$65BrtFjMTAs1yptlvTi83.BG15.hZa4t39VI5W4Ivo7tXlVICc2ou', NULL, NULL, 'admin', '2026-06-20 06:34:08');
INSERT INTO users (id, name, email, password_hash, phone, address, role, created_at) VALUES (2, 'Test', 'test@example.com', '$2y$12$en0yDjDGTUUCbDWLhyD0Qe46BYnPjyJ/N/JSmpS3vY96GA5L5tlAu', '', NULL, 'customer', '2026-06-20 07:00:38');
INSERT INTO users (id, name, email, password_hash, phone, address, role, created_at) VALUES (3, 'Puskar Das', 'puskar123@gmail.com', '$2y$12$n/1/GW4W0nwgSRS4InulA.VFqTHTe66FAYIYpbgNXGtdyoSVuvaLu', 8996762027, NULL, 'customer', '2026-06-20 08:56:16');

-- ============================================================
-- SEED DATA FOR TABLE: coupons
-- ============================================================
INSERT INTO coupons (id, code, type, value, min_order, active, created_at) VALUES (1, 'DISCOUNT20', 'percent', '20.0', '300.0', 1, '2026-06-20 09:16:32');
INSERT INTO coupons (id, code, type, value, min_order, active, created_at) VALUES (2, 'WELCOME10', 'percent', '10.0', '250.0', 1, '2026-06-20 09:17:10');
INSERT INTO coupons (id, code, type, value, min_order, active, created_at) VALUES (3, 'SAVE100', 'fixed', '100.0', '500.0', 1, '2026-06-20 09:17:10');

-- ============================================================
-- SEED DATA FOR TABLE: categories
-- ============================================================
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (1, 'Salads', 'salads', '🥗', 1, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (2, 'Soups', 'soups', '🍲', 2, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (3, 'Starters - Veg', 'starters-veg', '🥦', 3, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (4, 'Starters - Chicken', 'starters-chicken', '🍗', 4, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (5, 'Starters Fish & Prawn', 'starters-fish-prawn', '🦐', 5, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (6, 'Starters - Mutton', 'starters-mutton', '🍖', 6, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (7, 'Starters - Continental', 'starters-continental', '🍟', 7, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (8, 'Pizza - Veg & Nonveg', 'pizza-veg-nonveg', '🍕', 8, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (9, 'Starters Pan Asian - Veg', 'starters-pan-asian-veg', '🥢', 9, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (10, 'Starters Pan Asian - Non Veg', 'starters-pan-asian-non-veg', '🥡', 10, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (11, 'Dim Sum - Veg', 'dim-sum-veg', '🥟', 11, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (12, 'Dim Sum - Chicken', 'dim-sum-chicken', '🥟', 12, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (13, 'Dim Sum - Prawn', 'dim-sum-prawn', '🥟', 13, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (14, 'Sushi - Veg', 'sushi-veg', '🍣', 14, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (15, 'Sushi - Non - Veg', 'sushi-non-veg', '🍣', 15, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (16, 'Main Course Indian - Veg', 'main-course-indian-veg', '🍛', 16, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (17, 'Main Course Indian Paneer', 'main-course-indian-paneer', '🧀', 17, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (18, 'Main Course Indian Chicken', 'main-course-indian-chicken', '🍗', 18, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (19, 'Main Course Indian Mutton', 'main-course-indian-mutton', '🍖', 19, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (20, 'Main Course Indian Fish & Prawn', 'main-course-indian-fish-prawn', '🐟', 20, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (21, 'Indian Breads', 'indian-breads', '🫓', 21, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (22, 'Dal', 'dal', '🥣', 22, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (23, 'Rice', 'rice', '🍚', 23, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (24, 'Biryani', 'biryani', '🥘', 24, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (25, 'Continental - Main Course', 'continental-main-course', '🍽️', 25, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (26, 'Pasta', 'pasta', '🍝', 26, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (27, 'Pan Asian Choice of Sauce', 'pan-asian-choice-of-sauce', '🥫', 27, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (28, 'Main Course Pan Asian Rice', 'main-course-pan-asian-rice', '🍚', 28, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (29, 'Main Course Pan Asian Noodles', 'main-course-pan-asian-noodles', '🍜', 29, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (30, 'Main Course Thai', 'main-course-thai', '🍲', 30, 1);
INSERT INTO categories (id, name, slug, icon, sort_order, is_active) VALUES (31, 'Dessert', 'dessert', '🍨', 31, 1);

-- ============================================================
-- SEED DATA FOR TABLE: menu_items
-- ============================================================
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (1, 1, 'Green Garden', 'A vibrant medley of garden-fresh greens and crisp vegetables, dressed for a clean, refreshing finish.', 150.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (2, 1, 'Caesar Crunch Veg', 'Crisp greens and garden vegetables tossed in a creamy Caesar dressing with a delicate savoury crunch.', 325.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (3, 1, 'Caesar Crunch Chicken', 'Tender chicken and crisp greens layered with creamy Caesar dressing and finished with a satisfying crunch.', 455.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (4, 1, 'Chicken Broccoli', 'Tender chicken and crisp broccoli brought together in a light, wholesome salad with a refined savoury finish.', 455.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (5, 1, 'Roast Chicken & Avocado', 'Succulent roasted chicken paired with buttery avocado and fresh greens for an elegant balance of richness and freshness.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (6, 1, 'Greek Puritan', 'A refreshing Greek-inspired composition of crisp vegetables and creamy accents with a bright, clean finish.', 455.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (7, 2, 'Lung Fung Chicken', 'A classic Chinese-style chicken soup, delicately seasoned and enriched with tender chicken for a comforting finish.', 255.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (8, 2, 'Sweet Corn Veg', 'Velvety sweet corn broth layered with garden vegetables for a delicate balance of sweetness and savoury warmth.', 225.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (9, 2, 'Sweet Corn Egg & Chicken', 'Silky sweet corn soup enriched with tender chicken and ribbons of egg for a comforting, savoury finish.', 265.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (10, 2, 'Garlic Chilli Coriander (Veg)', 'A fragrant broth infused with garlic, chilli and fresh coriander, delivering warmth with a gentle aromatic kick.', 265.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (11, 2, 'Garlic Chilli Coriander (Chicken)', 'Tender chicken in a fragrant garlic, chilli and coriander broth, balancing spice, freshness and savoury depth.', 325.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (12, 2, 'Baby Broccoli & Cheddar Cream', 'Tender baby broccoli folded into a rich cheddar cream soup for an indulgently smooth and savoury finish.', 275.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (13, 2, 'Baby Broccoli Roasted Almonds', 'Tender baby broccoli paired with roasted almonds in a delicate preparation that balances freshness with nutty richness.', 350.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (14, 3, 'Angara Paneer Tikka', 'Char-grilled cottage cheese infused with smoky spices, delivering a bold, fiery and irresistibly succulent bite.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (15, 3, 'Hara Bhara Kebab', 'A verdant medley of greens and vegetables shaped into delicate kebabs with a beautifully crisp exterior.', 425.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (16, 3, 'Classic Dahi Kebab', 'Silken hung curd delicately seasoned and transformed into golden kebabs with a creamy centre and crisp finish.', 465.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (17, 3, 'Malai Broccoli', 'Tender broccoli enveloped in a luxurious malai marinade and charred to a delicately smoky finish.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (18, 3, 'Truffle Forest Mushroom', 'Earthy forest mushrooms elevated with the luxurious aroma of truffle for an indulgent, umami-rich bite.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (19, 4, 'Murgh Tandoori (Half)', 'Juicy chicken marinated in aromatic spices and char-grilled in the tandoor for a classic smoky finish.', 365.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (20, 4, 'Murgh Tandoori (Full)', 'A generous whole tandoori preparation of succulent chicken, richly marinated and char-grilled for deep smoky flavour.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (21, 4, 'Afghani Murgh Tangri', 'Succulent chicken drumsticks in a creamy, aromatic Afghani marinade, finished with a gentle char.', 500.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (22, 4, 'Angara Murgh Tikka', 'Tender chicken tikka infused with robust smoky spices and char-grilled for a bold Angara finish.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (23, 4, 'Tulsi Murgh Pudina Tikka', 'Tender chicken tikka brightened with tulsi and fresh mint, delicately char-grilled for an aromatic finish.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (24, 4, 'Murgh Rolati Kebab', 'Succulent minced chicken delicately spiced and shaped into refined kebabs, grilled for a beautifully savoury finish.', 525.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (25, 4, 'Alfaham Chicken (full meal)', 'Whole chicken marinated in aromatic spices and flame-grilled for a deeply smoky, succulent and flavourful finish.', 675.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (26, 5, 'Gondhoraj Fish Tikka', 'Tender fish marinated with fragrant Gondhoraj lime and aromatic spices, then grilled to delicate perfection.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (27, 5, 'Kasundi Fish Tikka', 'Succulent fish kissed with pungent Bengali kasundi and spices, grilled for a distinctive mustard-led finish.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (28, 5, 'Sharaabi Prawn', 'Juicy prawns infused with a spirited, aromatic marinade and finished with a delicate crispness.', 725.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (29, 5, 'Irani Fish Seekh Kebab', 'Delicately spiced minced fish shaped into tender seekh kebabs and grilled for a refined, aromatic finish.', 625.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (30, 6, 'Galauti Kebab Kesar Paratha (meal)', 'Silken, delicately spiced galauti kebab served with fragrant saffron paratha for a luxurious Awadhi-inspired indulgence.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (31, 6, 'Mutton Gilafi Seekh Kebab', 'Succulent minced mutton wrapped in a delicate vegetable gilaf and grilled to a richly aromatic finish.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (32, 7, 'Champagne Reggiano', 'A sophisticated Continental creation bringing together refined savoury flavours with the distinctive richness of Reggiano.', 625.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (33, 7, 'French Fries Classic', 'Golden-cut potatoes fried to a crisp exterior and fluffy centre for timeless comfort.', 275.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (34, 7, 'French Fries Peri-Peri', 'Crisp golden fries generously seasoned with vibrant peri-peri spice for a fiery finish.', 325.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (35, 7, 'French Fries Cheese', 'Golden crisp fries generously crowned with luscious cheese for an indulgently savoury bite.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (36, 7, 'Corn & Spinach Roll With Mango Dip', 'A crisp golden roll filled with sweet corn and spinach, paired with a bright, fruity mango dip.', 525.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (37, 7, 'Herbs & Garlic Fish Finger', 'Tender fish coated in a fragrant herb-and-garlic crust, fried until delicately crisp and golden.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (38, 7, 'Peri-Peri Chicken Wings', 'Juicy chicken wings tossed in vibrant peri-peri seasoning for a fiery, smoky and addictive finish.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (39, 7, 'Lemon Coriander Chicken', 'Tender chicken brightened with zesty lemon and fresh coriander for a refreshing yet savoury finish.', 480.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (40, 7, 'Parsley Pesto Prawns', 'Succulent prawns coated in vibrant parsley pesto, bringing together fresh herbaceous notes and delicate sweetness.', 625.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (41, 7, 'Crispy Crunchy Coconut Prawn', 'Juicy prawns wrapped in a crisp coconut coating, delivering a delicate sweetness with every crunchy bite.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (42, 8, 'Margherita Pizza', 'A timeless Italian classic of rich tomato, creamy mozzarella and fragrant basil on a crisp-baked base.', 595.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (43, 8, 'Pesto Funghi Pizza', 'Earthy mushrooms, aromatic basil pesto and melted cheese layered over a beautifully crisp pizza base.', 695.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (44, 8, 'Farmer''s Pizza (Veg)', 'A generous garden-inspired pizza loaded with fresh vegetables, savoury cheese and rustic Mediterranean character.', 555.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (45, 8, 'BBQ Chicken Pizza', 'Tender BBQ chicken, melted cheese and smoky savoury toppings layered over a freshly baked crisp base.', 695.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (46, 8, 'Chicken Tikka Pizza', 'Succulent Indian-spiced chicken tikka paired with molten cheese and aromatic toppings on a crisp Italian base.', 695.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (47, 9, 'Crispy Chilli Baby Corn', 'Crisp baby corn wok-tossed with vibrant chilli seasoning and savoury Pan-Asian aromatics.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (48, 9, 'Crispy American Corn — Salt & Pepper', 'Golden American corn crisped to perfection and finished with fragrant salt and pepper seasoning.', 375.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (49, 9, 'Lotus Stem In Honey Chilli Sauce', 'Crispy lotus stem glazed in a seductive honey-chilli sauce for the perfect sweet-heat balance.', 425.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (50, 9, 'Africano Paneer', 'Crisp-edged cottage cheese tossed in a bold, aromatic African-inspired spice profile for a distinctive finish.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (51, 9, 'Lemongrass Paneer', 'Tender paneer infused with fragrant lemongrass and wok-tossed for a fresh, citrusy Pan-Asian finish.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (52, 9, 'Green Oriental Paneer', 'Succulent paneer enveloped in a vibrant green Oriental sauce with fresh aromatic depth.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (53, 9, 'Hot Peri-Peri Paneer', 'Crisp-edged paneer coated in fiery peri-peri seasoning for a bold and lingering heat.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (54, 9, 'Red Oriental Paneer', 'Tender paneer glazed in a rich red Oriental sauce with a savoury, mildly spicy finish.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (55, 10, 'Oriental Chicken', 'Tender chicken wok-tossed in fragrant Oriental aromatics for a savoury, glossy and deeply satisfying finish.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (56, 10, 'Takrai Chicken', 'Succulent chicken prepared with a bold Pan-Asian spice profile and wok-fired for an aromatic finish.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (57, 10, 'Dynamite Chicken', 'Crisp chicken coated in a creamy, fiery dynamite-style glaze for a rich sweet-heat experience.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (58, 10, 'Africano Chicken', 'Tender chicken tossed with bold African-inspired spices and wok-fired for a robust aromatic finish.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (59, 10, 'Lemongrass Chicken', 'Succulent chicken infused with fragrant lemongrass and wok-tossed for a fresh citrusy aroma.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (60, 10, 'Green Oriental Chicken', 'Tender chicken glazed in a vibrant green Oriental sauce with fresh herbs and aromatic depth.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (61, 10, 'Hot Peri-Peri Chicken', 'Juicy chicken coated in fiery peri-peri seasoning for a bold, smoky and lingering kick.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (62, 10, 'Red Oriental Chicken', 'Tender chicken enveloped in a rich red Oriental sauce, balancing savoury depth with gentle heat.', 495.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (63, 10, 'Prawn In Chilli Basil', 'Juicy prawns wok-tossed with fragrant basil and vibrant chilli for a fresh yet fiery finish.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (64, 10, 'Fish In Chinese Parsley', 'Tender fish delicately wok-tossed with Chinese parsley and aromatic seasonings for a refined finish.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (65, 10, 'Red Oriental Fish', 'Succulent fish glazed in a rich red Oriental sauce with balanced savoury spice.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (66, 10, 'Red Oriental Prawn', 'Juicy prawns coated in a glossy red Oriental glaze, delivering sweet-savoury depth with gentle heat.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (67, 10, 'Lemongrass Fish', 'Tender fish infused with aromatic lemongrass and wok-fired for a bright, citrusy finish.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (68, 10, 'Lemongrass Prawn', 'Succulent prawns paired with fragrant lemongrass for a delicate citrus-led Pan-Asian finish.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (69, 11, 'Chinese Jiucai', 'Delicate steamed dumplings filled with fragrant Chinese chives and savoury seasoning for an elegant bite.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (70, 11, 'Cream Cheese', 'Silken dumplings filled with luscious cream cheese, delivering a delicate wrapper and rich creamy centre.', 550.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (71, 12, 'Black Pepper Chicken', 'Delicate dumplings filled with succulent chicken and fragrant black pepper for a warm, aromatic finish.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (72, 12, 'Chicken Basil Oyster', 'Tender chicken and fragrant basil paired with savoury oyster notes inside delicate Pan-Asian dumplings.', 600.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (73, 12, 'Chicken Sriracha Schezwan', 'Succulent chicken infused with fiery Sriracha and Schezwan flavours, wrapped in delicate dumpling skins.', 575.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (74, 13, 'Prawn Har Gow', 'Translucent delicate dumplings encasing succulent prawns, crafted for a refined, naturally sweet finish.', 795.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (75, 14, 'Avocado Maki', 'Delicate sushi rolls centred around creamy avocado, wrapped in seasoned rice and nori for a clean, elegant bite.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (76, 14, 'Crunchy Munchy', 'Crisp, textural sushi rolls combining delicate seasoned rice with a satisfying crunchy finish.', 745.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (77, 15, 'Tori Karaage (Japanese Fried Chicken)', 'Crisp Japanese-style fried chicken paired with seasoned sushi rice and delicate rolls for a playful fusion bite.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (78, 15, 'Ebi Tempura (Prawn)', 'Crisp tempura prawns paired with seasoned sushi rice and delicate nori for an elegant Japanese-inspired bite.', 745.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (79, 16, 'Banarasi Dum Aloo', 'Baby potatoes slow-cooked in a richly spiced Banarasi gravy for a deep, comforting and aromatic finish.', 350.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (80, 16, 'Sabzi Kurchan', 'A vibrant medley of vegetables julienned and cooked with aromatic spices for a rustic, layered texture.', 400.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (81, 16, 'Rajasthani Malai Kofta', 'Delicate vegetable koftas simmered in a luxurious, creamy Rajasthani-style gravy with aromatic spices.', 550.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (82, 17, 'Smoky Paneer Butter Masala', 'Charred paneer nestled in a velvety tomato-butter gravy, enriched with gentle spices and a subtle smoky note.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (83, 17, 'Paneer Nimbu Do Pyaza', 'Tender paneer paired with generous onions and a bright touch of lemon for a beautifully balanced savoury finish.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (84, 17, 'Paneer Steak Goda Masala', 'A generous paneer steak finished in aromatic Goda masala, bringing together roasted spice depth and creamy richness.', 575.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (85, 18, 'Smoky Butter Chicken', 'Tandoor-kissed chicken simmered in a velvety tomato-butter gravy with delicate spices and a smoky finish.', 550.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (86, 18, 'Murgh Mumtaz', 'Tender chicken enveloped in a luxurious, aromatic Mughlai-style gravy for an indulgently creamy finish.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (87, 18, 'Murgh Amritsari', 'Tender chicken prepared with robust Punjabi spices for a rich, hearty and aromatic Amritsari-style experience.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (88, 18, 'Murgh Shikarpuri', 'Succulent chicken cooked in a richly spiced Shikarpuri-style gravy with deep savoury character.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (89, 19, 'Mutton Rogan Josh', 'Tender mutton slow-cooked in a fragrant Kashmiri-style gravy rich with aromatic spices and deep savoury character.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (90, 19, 'Afghani Mutton Do Pyaza', 'Succulent mutton simmered with generous onions and aromatic spices for a rich, rustic Afghani-inspired finish.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (91, 19, 'Irani Kheema Chaap', 'Tender mutton chaap paired with richly seasoned kheema in an indulgent preparation inspired by Persian-Iranian flavours.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (92, 19, 'Afghani Kheema', 'Robust minced mutton cooked with aromatic spices in an intensely savoury Afghani-style preparation.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (93, 20, 'Prawn Malwani Masala', 'Succulent prawns simmered in a vibrant coastal Malwani masala with fragrant spices and a gentle warmth.', 575.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (94, 20, 'Fish Seekh Kashundi Masala', 'Delicate fish seekh finished in a rich Kashundi-infused masala for a distinctive mustard-led Bengali touch.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (95, 20, 'Fish Malwani Masala', 'Tender fish simmered in a fragrant Malwani gravy, bringing together coastal spices and rich aromatic depth.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (96, 21, 'Tandoori Roti', 'Classic whole-wheat flatbread baked in the tandoor for a rustic char and beautifully soft centre.', 50.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (97, 21, 'Adrak Mirchi Ki Roti', 'Tandoor-baked Indian bread infused with aromatic ginger and green chilli for a warm, lively finish.', 65.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (98, 21, 'Butter Naan', 'Soft, pillowy naan freshly baked in the tandoor and generously finished with butter.', 75.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (99, 21, 'Butter Laccha Naan', 'Flaky, layered naan baked to perfection and brushed with butter for a rich, delicate finish.', 80.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (100, 21, 'Butter Garlic Naan', 'Soft tandoori naan generously topped with fragrant garlic and finished with melted butter.', 85.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (101, 21, 'Laccha Paratha', 'Golden, flaky and beautifully layered Indian flatbread with a delicate crisp exterior.', 85.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (102, 21, 'Cheese Garlic Naan', 'Pillowy naan generously filled with luscious cheese and aromatic garlic, then finished in the tandoor.', 145.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (103, 21, 'Butter Garlic Paste Naan', 'Soft tandoori naan generously coated with aromatic garlic paste and finished with butter.', 120.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (104, 21, 'Masala Kulcha', 'Flaky tandoor-baked kulcha packed with aromatic masala for a rich savoury accompaniment.', 195.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (105, 21, 'Sunrise Tomato Olive Parmesan Cheese Naan', 'A gourmet naan layered with tomato, olives and Parmesan cheese for a luxurious Italian-inspired twist.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (106, 22, 'Yellow Dal Tadka', 'Silky yellow lentils tempered with fragrant spices for a comforting classic with a warm aromatic finish.', 255.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (107, 22, 'Klubb 10 Smoked Dal Bukhara', 'Slow-cooked black lentils enriched with creamy depth and finished with a signature smoky character.', 350.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (108, 23, 'Steamed Rice', 'Perfectly steamed grains of fragrant rice, light, fluffy and crafted to complement every curry.', 175.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (109, 23, 'Jeera Rice', 'Fluffy basmati rice delicately tempered with aromatic cumin for a warm, fragrant finish.', 225.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (110, 23, 'Veg Pulao', 'Fragrant basmati rice cooked with garden vegetables and delicate spices for a refined, aromatic accompaniment.', 275.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (111, 23, 'Peas Pulao', 'Long-grain basmati rice studded with sweet green peas and delicately spiced for a fragrant finish.', 275.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (112, 24, 'Sufrani Chicken Biryani', 'Aromatic basmati rice layered with succulent chicken, saffron-toned spices and fragrant biryani aromatics.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (113, 24, 'Sufrani Mutton Biryani', 'Tender mutton layered with fragrant basmati rice and aromatic spices for a richly indulgent biryani experience.', 550.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (114, 25, 'Fish & Chips', 'Crisp golden-battered fish served with classic fries for an elegant take on a timeless Continental favourite.', 695.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (115, 25, 'Grilled Kolkata Bhetki', 'Premium Kolkata bhetki delicately grilled to retain its natural succulence and finished with refined Continental accents.', 850.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (116, 25, 'Chicken à la Kiev', 'Tender chicken enclosing a rich garlic-butter centre, delicately crumbed and cooked to a beautifully golden finish.', 675.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (117, 25, 'Chicken Florentine', 'Succulent chicken paired with creamy spinach and refined Continental flavours for a rich, comforting finish.', 750.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (118, 25, 'Cottage Cheese Steak', 'A generous cottage-cheese steak grilled to perfection and paired with rich savoury Continental flavours.', 625.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (119, 26, 'Penne Pasta Veg (Alfredo / Arrabbiata / Pesto)', 'Italian-style pasta prepared with your choice of classic sauce.', 525.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (120, 26, 'Penne Pasta Chicken (Alfredo / Arrabbiata / Pesto)', 'Italian-style pasta prepared with your choice of classic sauce.', 575.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (121, 26, 'Spaghetti Pasta Veg (Alfredo / Arrabbiata / Pesto)', 'Italian-style pasta prepared with your choice of classic sauce.', 550.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (122, 26, 'Spaghetti Pasta Chicken (Alfredo / Arrabbiata / Pesto)', 'Italian-style pasta prepared with your choice of classic sauce.', 575.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (123, 26, 'Lasagna Veg', 'Layers of pasta, garden vegetables, rich sauce and cheese baked together into a beautifully indulgent Italian classic.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (124, 26, 'Lasagna Chicken', 'Layers of pasta, succulent chicken, rich sauce and cheese baked to a golden, comforting finish.', 700.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (125, 27, 'Veg in Kung Pao Sauce', 'Crisp vegetables wok-tossed in a savoury Kung Pao glaze with aromatic spice and a gentle heat.', 425.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (126, 27, 'Paneer', 'Succulent paneer wok-tossed in your choice of Hot Garlic, Kung Pao, Red Oriental, Green Oriental or Lemongrass sauce.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (127, 27, 'Chicken', 'Tender chicken wok-fired in your choice of five signature Pan-Asian sauces for a personalised flavour profile.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (128, 27, 'Seafood', 'A medley of succulent seafood wok-tossed in your choice of aromatic Pan-Asian sauce.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (129, 27, 'Mountain Chicken', 'Tender chicken prepared in a bold, aromatic Pan-Asian style and finished with your choice of signature sauce.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (130, 28, 'FRIED RICE — Veg', 'Fragrant rice wok-tossed with crisp vegetables and savoury aromatics for a classic Pan-Asian finish.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (131, 28, 'FRIED RICE — Chicken', 'Wok-fired rice tossed with tender chicken, vegetables and savoury seasonings for a fragrant, satisfying plate.', 300.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (132, 28, 'FRIED RICE — Mixed', 'Fragrant rice wok-tossed with vegetables, chicken and seafood for a generous mixed Pan-Asian classic.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (133, 28, 'BURNT CHILLI GARLIC RICE — Veg', 'Fragrant rice wok-tossed with roasted garlic and burnt chilli for a smoky, spicy and aromatic finish.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (134, 28, 'BURNT CHILLI GARLIC RICE — Chicken', 'Wok-fired rice with tender chicken, burnt garlic and chilli delivering smoky depth with a lively kick.', 300.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (135, 28, 'BURNT CHILLI GARLIC RICE — Mixed', 'Aromatic rice wok-tossed with chicken, seafood, burnt garlic and chilli for a deeply savoury finish.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (136, 28, 'HONG KONG RICE — Veg', 'Fragrant rice wok-tossed with vegetables and refined Hong Kong-style seasonings for a savoury finish.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (137, 28, 'HONG KONG RICE — Chicken', 'Wok-tossed rice with tender chicken, vegetables and Hong Kong-style savoury aromatics.', 300.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (138, 28, 'HONG KONG RICE — Mixed', 'A generous combination of rice, chicken, seafood and vegetables wok-fired with Hong Kong-inspired seasonings.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (139, 29, 'HAKKA NOODLES — Veg', 'Springy Hakka noodles wok-tossed with crisp vegetables and aromatic savoury seasonings.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (140, 29, 'HAKKA NOODLES — Chicken', 'Wok-fired Hakka noodles tossed with tender chicken, vegetables and classic savoury aromatics.', 300.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (141, 29, 'HAKKA NOODLES — Mixed', 'Springy Hakka noodles tossed with vegetables, chicken and seafood for a hearty mixed preparation.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (142, 29, 'Burnt Chilli Garlic Noodles — Veg', 'Wok-tossed noodles infused with roasted garlic and burnt chilli for smoky depth and lively heat.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (143, 29, 'Burnt Chilli Garlic Noodles — Chicken', 'Tender chicken and noodles wok-fired with burnt garlic and chilli for a bold aromatic finish.', 300.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (144, 29, 'Burnt Chilli Garlic Noodles — Mixed', 'Noodles tossed with chicken, seafood, burnt garlic and chilli for an intensely savoury Pan-Asian experience.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (145, 29, 'SINGAPORE RICE NOODLES — Veg', 'Delicate rice noodles wok-tossed with vegetables and fragrant Singapore-style seasonings.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (146, 29, 'SINGAPORE RICE NOODLES — Chicken', 'Rice noodles wok-fired with tender chicken, vegetables and aromatic Singapore-style spices.', 300.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (147, 29, 'SINGAPORE RICE NOODLES — Mixed', 'Fragrant rice noodles tossed with chicken, seafood and vegetables for a generous Singapore-style preparation.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (148, 29, 'PAD THAI NOODLES — Veg', 'Classic Thai rice noodles wok-tossed with vegetables in a balanced sweet, savoury and tangy Pad Thai-style sauce.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (149, 29, 'PAD THAI NOODLES — Chicken', 'Thai rice noodles tossed with tender chicken in a beautifully balanced sweet, savoury and tangy sauce.', 300.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (150, 29, 'PAD THAI NOODLES — Mixed', 'Rice noodles wok-tossed with chicken, seafood and vegetables in a vibrant Thai sweet-savoury-tangy glaze.', 395.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (151, 30, 'THAI FRIED RICE — Veg', 'Fragrant rice wok-tossed with garden vegetables and Thai aromatics for a vibrant savoury finish.', 350.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (152, 30, 'THAI FRIED RICE — Chicken', 'Fragrant Thai-style rice wok-fired with tender chicken, vegetables and aromatic seasonings.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (153, 30, 'THAI FRIED RICE — Mixed', 'Thai-style fried rice combining chicken, seafood and vegetables with fragrant Oriental aromatics.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (154, 30, 'THAI BASIL NOODLES — Veg', 'Wok-tossed noodles infused with fragrant Thai basil and garden vegetables for a fresh aromatic finish.', 350.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (155, 30, 'THAI BASIL NOODLES — Chicken', 'Tender chicken and noodles wok-fired with fragrant Thai basil for a deeply aromatic finish.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (156, 30, 'THAI BASIL NOODLES — Mixed', 'Noodles tossed with chicken, seafood, vegetables and fragrant Thai basil for a richly aromatic plate.', 475.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (157, 30, 'THAI GREEN CURRY WITH JASMINE RICE — Veg', 'Silky green curry infused with Thai herbs and aromatics, served with fragrant jasmine rice.', 550.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (158, 30, 'THAI GREEN CURRY WITH JASMINE RICE — Chicken', 'Tender chicken simmered in aromatic Thai green curry and served with fragrant jasmine rice.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (159, 30, 'THAI GREEN CURRY WITH JASMINE RICE - Prawn', 'Succulent prawns immersed in fragrant Thai green curry and served with delicate jasmine rice.', 745.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (160, 30, 'THAI RED CURRY WITH JASMINE RICE — Veg', 'Aromatic Thai red curry with garden vegetables, served alongside fragrant jasmine rice.', 550.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (161, 30, 'THAI RED CURRY WITH JASMINE RICE — Chicken', 'Tender chicken simmered in rich Thai red curry and paired with fragrant jasmine rice.', 650.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (162, 30, 'THAI RED CURRY WITH JASMINE RICE - Prawn', 'Succulent prawns cooked in aromatic Thai red curry and served with fragrant jasmine rice.', 745.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (163, 31, 'Choice of Ice Cream', 'Your choice of ice cream.', 250.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (164, 31, 'Tiramisu', 'Classic Italian dessert with coffee, cocoa and a creamy mascarpone-style finish.', 350.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (165, 31, 'Blueberry Cheesecake', 'Creamy cheesecake finished with a bright blueberry topping.', 375.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (166, 31, 'Pistachio Baklava', 'Flaky pastry layered with pistachio and a delicate sweet finish.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (167, 31, 'BROWNIE with Chocolate Sauce & Vanilla Ice Cream', 'Warm, rich chocolate brownie served with chocolate sauce and vanilla ice cream.', 350.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');
INSERT INTO menu_items (id, category_id, name, description, base_price, image, is_active, has_sizes, sort_order, created_at) VALUES (168, 31, 'Chocolate With Cigar Roll', 'A thoughtfully prepared KLUBB 10 signature, crafted with balanced flavours and premium ingredients.', 450.0, NULL, 1, 0, 0, '2026-12-09 10:00:00');

-- ============================================================
-- SEED DATA FOR TABLE: item_sizes
-- ============================================================
-- No data

-- ============================================================
-- SEED DATA FOR TABLE: item_options
-- ============================================================
-- No data

-- ============================================================
-- SEED DATA FOR TABLE: orders
-- ============================================================
INSERT INTO orders (id, user_id, status, delivery_type, payment_method, payment_status, subtotal, delivery_fee, total, delivery_address, phone, notes, created_at, updated_at, coupon_code, discount_amount) VALUES (1, 3, 'received', 'delivery', 'cod', 'pending', 595.0, 0.0, 595.0, '15A Dhirendra Nath Ghosh Road, Kolkata', '8996762027', 'Extra oregano', '2026-12-09 10:10:00', NULL, NULL, 0.0);
INSERT INTO orders (id, user_id, status, delivery_type, payment_method, payment_status, subtotal, delivery_fee, total, delivery_address, phone, notes, created_at, updated_at, coupon_code, discount_amount) VALUES (2, 3, 'pending', 'delivery', 'cod', 'pending', 720.0, 0.0, 576.0, '26 Hindustan Park, Gariahat, Kolkata', '8996762027', 'Ring bell on arrival', '2026-12-09 10:20:00', NULL, 'DISCOUNT20', 144.0);

-- ============================================================
-- SEED DATA FOR TABLE: order_items
-- ============================================================
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (1, 1, 42, 'Margherita Pizza', NULL, NULL, 1, 595.0);
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (2, 2, 85, 'Smoky Butter Chicken', NULL, NULL, 1, 550.0);
INSERT INTO order_items (id, order_id, item_id, item_name, size_label, options_label, quantity, unit_price) VALUES (3, 2, 100, 'Butter Garlic Naan', NULL, NULL, 2, 85.0);
