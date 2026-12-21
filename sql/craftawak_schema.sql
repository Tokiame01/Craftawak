-- ============================================================================
-- CRAFTAWAK: Sarawak Handicraft Online Marketplace
-- Database Schema & Seed Data (MariaDB 10.4+ / MySQL 8.0+, InnoDB, utf8mb4)
-- Assessment Compliance:
--   * 13 related InnoDB tables with primary & foreign keys
--   * Multiple 1-to-many (categories->products, artisans->products, users->orders, orders->order_items)
--   * Many-to-many relationship (products <-> product_tags <-> tags)
--   * Audit log recording price, stock, order-status & catalog changes
--   * 4 flagship Sarawak craft categories and 24 authentic craft products
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS email_notifications;
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS product_tags;
DROP TABLE IF EXISTS tags;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS artisans;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. USERS (Members & Administrators)
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100) NOT NULL,
    email           VARCHAR(100) NOT NULL UNIQUE,
    contact_number  VARCHAR(20)  NOT NULL,
    address_line    VARCHAR(200) NOT NULL,
    postcode        CHAR(5)      NOT NULL,
    city            VARCHAR(80)  NOT NULL,
    state           VARCHAR(50)  NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('member', 'admin') NOT NULL DEFAULT 'member',
    status          ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. CATEGORIES (1-to-many with products)
CREATE TABLE categories (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(80)  NOT NULL UNIQUE,
    slug            VARCHAR(100) NOT NULL UNIQUE,
    description     VARCHAR(500) NOT NULL,
    sort_order      INT NOT NULL DEFAULT 0,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ARTISANS (1-to-many with products; verified Sarawak makers)
CREATE TABLE artisans (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    ethnic_group    VARCHAR(60)  NOT NULL,
    district        VARCHAR(80)  NOT NULL,
    verified_badge  TINYINT(1)   NOT NULL DEFAULT 1,
    bio             TEXT         NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. PRODUCTS
CREATE TABLE products (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id         INT UNSIGNED NOT NULL,
    artisan_id          INT UNSIGNED NOT NULL,
    name                VARCHAR(100) NOT NULL,
    slug                VARCHAR(120) NOT NULL UNIQUE,
    description         TEXT         NOT NULL,
    price               DECIMAL(10,2) NOT NULL,
    stock               INT UNSIGNED NOT NULL DEFAULT 0,
    image_path          VARCHAR(255) NOT NULL,
    is_available        TINYINT(1)   NOT NULL DEFAULT 1,
    is_featured         TINYINT(1)   NOT NULL DEFAULT 0,
    low_stock_threshold INT UNSIGNED NOT NULL DEFAULT 5,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_product_category_name (category_id, name),
    INDEX idx_products_filter (category_id, is_available, price),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_products_artisan  FOREIGN KEY (artisan_id)  REFERENCES artisans(id)   ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. TAGS (Many-to-many with products via product_tags)
CREATE TABLE tags (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name    VARCHAR(50) NOT NULL UNIQUE,
    slug    VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. PRODUCT_TAGS (Junction table for M:N relationship)
CREATE TABLE product_tags (
    product_id  INT UNSIGNED NOT NULL,
    tag_id      INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, tag_id),
    CONSTRAINT fk_pt_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_pt_tag     FOREIGN KEY (tag_id)     REFERENCES tags(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. CARTS (Supports both guest session & logged-in member carts)
CREATE TABLE carts (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NULL UNIQUE,
    session_token   VARCHAR(128) NULL UNIQUE,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. CART_ITEMS
CREATE TABLE cart_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id     INT UNSIGNED NOT NULL,
    product_id  INT UNSIGNED NOT NULL,
    quantity    INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_cart_product (cart_id, product_id),
    CONSTRAINT fk_ci_cart    FOREIGN KEY (cart_id)    REFERENCES carts(id)    ON DELETE CASCADE,
    CONSTRAINT fk_ci_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. ORDERS (1-to-many from users)
CREATE TABLE orders (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number        VARCHAR(32)  NOT NULL UNIQUE,
    user_id             INT UNSIGNED NOT NULL,
    status              ENUM('Pending Payment','Confirmed','Processing','Completed','Cancelled','Failed') NOT NULL DEFAULT 'Pending Payment',
    subtotal            DECIMAL(10,2) NOT NULL,
    discount_amount     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_fee        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    platform_commission DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount        DECIMAL(10,2) NOT NULL,
    shipping_name       VARCHAR(100) NOT NULL,
    shipping_phone      VARCHAR(20)  NOT NULL,
    shipping_address    VARCHAR(200) NOT NULL,
    shipping_postcode   CHAR(5)      NOT NULL,
    shipping_city       VARCHAR(80)  NOT NULL,
    shipping_state      VARCHAR(50)  NOT NULL,
    payment_method      VARCHAR(60)  NOT NULL,
    payment_reference   VARCHAR(80)  NULL,
    coupon_code         VARCHAR(30)  NULL,
    notes               VARCHAR(300) NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_orders_user (user_id, created_at),
    INDEX idx_orders_status_date (status, created_at),
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. ORDER_ITEMS (1-to-many from orders)
CREATE TABLE order_items (
    id                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id              INT UNSIGNED NOT NULL,
    product_id            INT UNSIGNED NOT NULL,
    product_name_snapshot VARCHAR(100) NOT NULL,
    unit_price            DECIMAL(10,2) NOT NULL,
    quantity              INT UNSIGNED NOT NULL,
    line_total            DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_oi_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. PAYMENTS
CREATE TABLE payments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED NOT NULL,
    method          VARCHAR(60)  NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    status          ENUM('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
    transaction_ref VARCHAR(80)  NOT NULL,
    paid_at         DATETIME     NULL,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. AUDIT_LOGS (Records key admin actions: price, stock, order-status & catalog changes)
CREATE TABLE audit_logs (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id     INT UNSIGNED NOT NULL,
    action_type  VARCHAR(40)  NOT NULL,
    target_table VARCHAR(40)  NOT NULL,
    target_id    INT UNSIGNED NOT NULL,
    summary      VARCHAR(255) NOT NULL,
    old_value    TEXT         NULL,
    new_value    TEXT         NULL,
    ip_address   VARCHAR(45)  NOT NULL DEFAULT '127.0.0.1',
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_type_date (action_type, created_at),
    CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. EMAIL_NOTIFICATIONS
CREATE TABLE email_notifications (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id        INT UNSIGNED NULL,
    recipient_email VARCHAR(100) NOT NULL,
    subject         VARCHAR(180) NOT NULL,
    body_preview    TEXT         NOT NULL,
    status          ENUM('Logged','Sent','Failed') NOT NULL DEFAULT 'Sent',
    sent_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_email_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- Test Accounts:
--   Member 1: aminah@craftawak.my / Kraf@Sarawak2026
--   Member 2: daniel@craftawak.my / Kraf@Sarawak2026
--   Admin:    admin@craftawak.my  / Admin@Craft2026!
-- ============================================================================

INSERT INTO users (id, full_name, email, contact_number, address_line, postcode, city, state, password_hash, role, status, created_at) VALUES
(1, 'Craftawak Operations Admin', 'admin@craftawak.my', '0128801000', 'Level 3, Main Bazaar Heritage Hub, Jalan Main Bazaar', '93000', 'Kuching', 'Sarawak', '$2y$10$zqg12.gACGsNL2uEn/SEpe7fFI1bkhlMDQVfN5Pxrak5ZxNvAusGG', 'admin', 'active', '2026-07-01 09:00:00'),
(2, 'Siti Aminah binti Ali', 'aminah@craftawak.my', '0128765432', 'Lot 12, Jalan Muara Tuang', '94300', 'Kota Samarahan', 'Sarawak', '$2y$10$YS6liFhLwsTlGxJKpfDjkeL1B5wjl2fOjzX8RolvoO3bkpTkb9K4.', 'member', 'active', '2026-08-12 10:15:00'),
(3, 'Daniel Anak Empaling', 'daniel@craftawak.my', '0198234567', 'No. 45, Lorong Song 4, Tabuan Heights', '93350', 'Kuching', 'Sarawak', '$2y$10$YS6liFhLwsTlGxJKpfDjkeL1B5wjl2fOjzX8RolvoO3bkpTkb9K4.', 'member', 'active', '2026-09-04 14:20:00'),
(4, 'Nurul Huda binti Rahman', 'nurul.huda@example.my', '0137654321', '18 Jalan SS 15/4B, Subang Jaya', '47500', 'Subang Jaya', 'Selangor', '$2y$10$YS6liFhLwsTlGxJKpfDjkeL1B5wjl2fOjzX8RolvoO3bkpTkb9K4.', 'member', 'active', '2026-10-02 16:40:00');

INSERT INTO categories (id, name, slug, description, sort_order, is_active) VALUES
(1, 'Pua Kumbu Textiles', 'pua-kumbu-textiles', 'Authentic Iban ikat-woven ceremonial cotton cloths, table runners, and framed heritage textile art.', 1, 1),
(2, 'Beadwork', 'beadwork', 'Hand-strung Orang Ulu, Bidayuh, and Iban glass seed-bead necklaces, earrings, collars, and accessories.', 2, 1),
(3, 'Woodcarvings', 'woodcarvings', 'Hand-carved Iban, Kenyah, and Kayan hornbill sculptures, shields, wall reliefs, and belian ironwood pieces.', 3, 1),
(4, 'Rattan Baskets', 'rattan-baskets', 'Hand-plaited Sarawakian rattan and bemban baskets, backpacks, totes, and dining mats.', 4, 1);

INSERT INTO artisans (id, name, ethnic_group, district, verified_badge, bio) VALUES
(1, 'Indai Laila Weaving Collective', 'Iban', 'Kapit', 1, 'Third-generation Iban master weavers preserving natural engkudu root-dyeing and ceremonial ikat motifs along the Baleh River.'),
(2, 'Rumah Panjai Saribas Looms', 'Iban', 'Betong', 1, 'Women-led longhouse textile studio specializing in contemporary home decor woven on traditional backstrap looms.'),
(3, 'Sulan Lah Bead Atelier', 'Orang Ulu (Kayan)', 'Belaga', 1, 'Master beadworker crafting heirloom Orang Ulu geometric motifs using fine Japanese and vintage glass seed beads.'),
(4, 'Dayung Bidayuh Craft Circle', 'Bidayuh', 'Bau', 1, 'Community cooperative of Bidayuh artisans creating lightweight heritage jewelry and festive accessories.'),
(5, 'Apai Rentap Timber Studio', 'Iban', 'Sibu', 1, 'Woodcarving workshop dedicated to traditional Kenyalang hornbill sculptures and ceremonial terabai motifs.'),
(6, 'Baram River Carving Guild', 'Kenyah', 'Baram, Miri', 1, 'Kenyah and Kayan master carvers working with sustainably sourced jelutong, meranti, and reclaimed belian hardwood.'),
(7, 'Ulu Baram Penan Weavers', 'Penan', 'Ulu Baram', 1, 'Direct-trade Penan weaving collective producing durable wild-rattan ajat backpacks and natural-dyed baskets.'),
(8, 'Serian Bemban Heritage Craft', 'Bidayuh', 'Serian', 1, 'Family workshop harvesting and sun-drying riverside bemban reed for finely plaited mats, coasters, and trays.');

INSERT INTO tags (id, name, slug) VALUES
(1, 'Handmade', 'handmade'),
(2, 'Iban Heritage', 'iban-heritage'),
(3, 'Orang Ulu', 'orang-ulu'),
(4, 'Bidayuh Craft', 'bidayuh-craft'),
(5, 'Penan Weave', 'penan-weave'),
(6, 'Natural Dye', 'natural-dye'),
(7, 'Gift Ready', 'gift-ready'),
(8, 'Sarawak Certified', 'sarawak-certified');

INSERT INTO products (id, category_id, artisan_id, name, slug, description, price, stock, image_path, is_available, is_featured, low_stock_threshold) VALUES
-- Pua Kumbu Textiles (6)
(1, 1, 1, 'Pua Kumbu Table Runner', 'pua-kumbu-table-runner', 'Handwoven Iban ikat cotton table runner featuring traditional Buah Engkeramba geometric motifs dyed in deep terracotta and warm gold. Measures 180cm by 35cm and includes an artisan provenance card.', 189.90, 14, 'assets/images/crafts/textile-1.webp', 1, 1, 5),
(2, 1, 1, 'Ceremonial Pua Kumbu Cloth', 'ceremonial-pua-kumbu-cloth', 'Museum-grade full-length Iban Pua Kumbu woven over six weeks on a traditional backstrap loom using natural engkudu root and indigo pigments. Ideal as a centerpiece wall hanging or heirloom textile.', 1280.00, 2, 'assets/images/crafts/textile-2.webp', 1, 1, 3),
(3, 1, 2, 'Pua Kumbu Cushion Cover Set', 'pua-kumbu-cushion-cover-set', 'Pair of 45cm by 45cm handwoven Sarawak cotton cushion covers with concealed brass zippers and soft unbleached linen backing, bringing Bornean warmth to modern living rooms.', 220.00, 11, 'assets/images/crafts/textile-3.webp', 1, 0, 5),
(4, 1, 2, 'Framed Heritage Pua Wall Art', 'framed-heritage-pua-wall-art', 'Authentic woven Pua Kumbu textile panel professionally mounted behind UV-protective glass in a hand-finished Sarawakian belian wood shadow frame ready for wall display.', 460.00, 4, 'assets/images/crafts/textile-4.webp', 1, 1, 5),
(5, 1, 2, 'Iban Selampai Woven Shawl', 'iban-selampai-woven-shawl', 'Lightweight breathable cotton selampai shoulder shawl handwoven in Betong with delicate ikat borders and hand-knotted fringes, suitable for Gawai celebrations or formal attire.', 295.00, 9, 'assets/images/crafts/textile-5.webp', 1, 0, 5),
(6, 1, 1, 'Pua Kumbu Heritage Tote Bag', 'pua-kumbu-heritage-tote-bag', 'Everyday structured tote pairing genuine handwoven Pua Kumbu exterior panels with durable dark forest canvas lining, interior zip pocket, and stitched leather handles.', 165.00, 18, 'assets/images/crafts/textile-3.webp', 1, 0, 5),

-- Beadwork (6)
(7, 2, 3, 'Orang Ulu Seed Bead Necklace', 'orang-ulu-seed-bead-necklace', 'Intricately hand-strung Kayan and Kenyah heirloom-style necklace combining crimson, hornbill gold, and ivory glass seed beads with an adjustable woven cord clasp.', 145.00, 12, 'assets/images/crafts/beadwork-3.webp', 1, 1, 5),
(8, 2, 4, 'Bidayuh Heritage Drop Earrings', 'bidayuh-heritage-drop-earrings', 'Featherlight hand-beaded diamond drop earrings crafted by Bidayuh women artisans in Bau using hypoallergenic gold-plated ear hooks and glossy Miyuki glass beads.', 58.00, 24, 'assets/images/crafts/beadwork-2.webp', 1, 0, 5),
(9, 2, 3, 'Kenyah Motif Beaded Cuff', 'kenyah-motif-beaded-cuff', 'Bold hand-loomed beadwork wrist cuff displaying traditional Kenyah protective spiral patterns backed with soft suede for comfortable all-day wear.', 88.00, 15, 'assets/images/crafts/beadwork-1.webp', 1, 0, 5),
(10, 2, 4, 'Iban Tango Beaded Collar', 'iban-tango-beaded-collar', 'Statement ceremonial beaded shoulder collar inspired by the classic Iban Marik Empang, painstakingly woven with over 4,000 glass beads and brass bell accents.', 268.00, 3, 'assets/images/crafts/beadwork-5.webp', 1, 1, 5),
(11, 2, 4, 'Sarawak Beaded ID Lanyard', 'sarawak-beaded-id-lanyard', 'Hand-beaded office and conference lanyard featuring crisp hornbill and diamond ethnic geometry, complete with a swivel bronze clasp and safety breakaway.', 45.00, 30, 'assets/images/crafts/beadwork-4.webp', 1, 0, 5),
(12, 2, 3, 'Kelabit Beaded Eyewear Cord', 'kelabit-beaded-eyewear-cord', 'Fine handmade beaded glasses strap inspired by Bario Highland heirloom beads, fitted with durable silicone loops that grip any sunglasses or reading frames.', 64.00, 19, 'assets/images/crafts/beadwork-1.webp', 1, 0, 5),

-- Woodcarvings (6)
(13, 3, 5, 'Kenyalang Hornbill Sculpture', 'kenyalang-hornbill-sculpture', 'Iconic Sarawak rhinoceros hornbill hand-carved from seasoned jelutong timber and hand-painted with traditional crimson, ochre, and black ceremonial flourishes.', 380.00, 6, 'assets/images/crafts/wood-1.webp', 1, 1, 5),
(14, 3, 5, 'Miniature Terabai War Shield', 'miniature-terabai-war-shield', 'Collectible desktop replica of the traditional Iban Terabai shield carved from solid tropical hardwood and detailed with protective spiral motifs on a display stand.', 195.00, 9, 'assets/images/crafts/wood-5.webp', 1, 0, 5),
(15, 3, 6, 'Kenyah Hudoq Wall Plaque', 'kenyah-hudoq-wall-plaque', 'Expressive hand-chiseled Kenyah guardian spirit relief carved from dense Borneo timber and sealed with natural beeswax for a rich satin patina.', 540.00, 2, 'assets/images/crafts/wood-2.webp', 1, 1, 4),
(16, 3, 6, 'Artisan Carved Mini Sape', 'artisan-carved-mini-sape', 'Decorative 42cm miniature Orang Ulu Sape lute hand-carved in Miri with traditional swirling Kalong carvings and tuned decorative strings, complete with wooden stand.', 275.00, 7, 'assets/images/crafts/wood-4.webp', 1, 0, 5),
(17, 3, 5, 'Borneo Ironwood Serving Tray', 'borneo-ironwood-serving-tray', 'Heirloom serving tray crafted from reclaimed Sarawak belian ironwood with hand-carved side handles and food-safe tung oil finish built to last generations.', 310.00, 5, 'assets/images/crafts/wood-3.webp', 1, 0, 5),
(18, 3, 6, 'Kayan Aso Motif Wall Relief', 'kayan-aso-motif-wall-relief', 'Longhouse-inspired horizontal timber relief depicting the mythical Kayan Aso dragon-dog motif, individually hand-carved by Baram master craftsmen.', 690.00, 1, 'assets/images/crafts/wood-2.webp', 1, 0, 3),

-- Rattan Baskets (6)
(19, 4, 7, 'Penan Ajat Woven Backpack', 'penan-ajat-woven-backpack', 'Authentic Ulu Baram Penan drawstring backpack tightly hand-plaited from wild jungle rattan in crisp black-and-cream diamond patterns with adjustable woven straps.', 185.00, 10, 'assets/images/crafts/rattan-4.webp', 1, 1, 5),
(20, 4, 8, 'Bidayuh Bemban Dining Mat Set', 'bidayuh-bemban-dining-mat-set', 'Set of four naturally glossy sun-dried bemban reed placemats woven by Serian Bidayuh artisans, naturally heat-resistant and easy to wipe clean.', 115.00, 16, 'assets/images/crafts/rattan-3.webp', 1, 0, 5),
(21, 4, 7, 'Hand-Plaited Sarawak Tote', 'hand-plaited-sarawak-tote', 'Structured market-to-cafe tote bag woven from fine split rattan featuring an interlocked diamond motif, reinforced base, and smooth rolled cane handles.', 158.00, 13, 'assets/images/crafts/rattan-1.webp', 1, 1, 5),
(22, 4, 7, 'Nested Rattan Storage Trio', 'nested-rattan-storage-trio', 'Three graduated round storage baskets crafted from smoked Sarawakian rattan cane, perfect for organizing throws, magazines, or potted indoor plants.', 245.00, 4, 'assets/images/crafts/rattan-2.webp', 1, 0, 5),
(23, 4, 8, 'Star-Weave Rattan Centerpiece', 'star-weave-rattan-centerpiece', 'Generous 38cm shallow woven rattan platter showcasing an eight-point Borneo star pattern dyed with natural forest bark tannins.', 132.00, 11, 'assets/images/crafts/rattan-5.webp', 1, 0, 5),
(24, 4, 8, 'Woven Bemban Coaster Set (6pc)', 'woven-bemban-coaster-set', 'Six finely plaited bemban reed drink coasters tucked inside a matching woven holder, making an authentic and lightweight Sarawakian corporate or housewarming gift.', 48.00, 28, 'assets/images/crafts/rattan-3.webp', 1, 0, 5);

INSERT INTO product_tags (product_id, tag_id) VALUES
(1,1),(1,2),(1,6),(1,8),
(2,1),(2,2),(2,6),(2,8),
(3,1),(3,2),(3,7),
(4,1),(4,2),(4,8),
(5,1),(5,2),(5,7),
(6,1),(6,2),(6,7),
(7,1),(7,3),(7,8),
(8,1),(8,4),(8,7),
(9,1),(9,3),(9,7),
(10,1),(10,2),(10,8),
(11,1),(11,4),(11,7),
(12,1),(12,3),(12,7),
(13,1),(13,2),(13,8),
(14,1),(14,2),(14,7),
(15,1),(15,3),(15,8),
(16,1),(16,3),(16,7),
(17,1),(17,2),(17,8),
(18,1),(18,3),(18,8),
(19,1),(19,5),(19,8),
(20,1),(20,4),(20,6),
(21,1),(21,5),(21,7),
(22,1),(22,5),(22,6),
(23,1),(23,4),(23,6),
(24,1),(24,4),(24,7);

-- Sample Historical Orders for Live Admin Dashboard Analytics
INSERT INTO orders (id, order_number, user_id, status, subtotal, discount_amount, shipping_fee, platform_commission, total_amount, shipping_name, shipping_phone, shipping_address, shipping_postcode, shipping_city, shipping_state, payment_method, payment_reference, coupon_code, created_at) VALUES
(1, 'CRW-202608-0001', 2, 'Completed', 334.90, 10.00, 0.00, 32.49, 324.90, 'Siti Aminah binti Ali', '0128765432', 'Lot 12, Jalan Muara Tuang', '94300', 'Kota Samarahan', 'Sarawak', 'FPX Online Banking (Billplz)', 'BPZ-20260818-9012', 'WELCOME10', '2026-08-18 11:25:00'),
(2, 'CRW-202609-0002', 3, 'Completed', 575.00, 28.75, 0.00, 54.63, 546.25, 'Daniel Anak Empaling', '0198234567', 'No. 45, Lorong Song 4, Tabuan Heights', '93350', 'Kuching', 'Sarawak', 'DuitNow QR', 'DNQ-20260912-4421', NULL, '2026-09-12 15:40:00'),
(3, 'CRW-202610-0003', 4, 'Completed', 460.00, 10.00, 0.00, 45.00, 450.00, 'Nurul Huda binti Rahman', '0137654321', '18 Jalan SS 15/4B, Subang Jaya', '47500', 'Subang Jaya', 'Selangor', 'FPX Online Banking (Billplz)', 'BPZ-20261005-7743', 'WELCOME10', '2026-10-05 09:50:00'),
(4, 'CRW-202610-0004', 2, 'Completed', 233.00, 0.00, 8.00, 23.30, 241.00, 'Siti Aminah binti Ali', '0128765432', 'Lot 12, Jalan Muara Tuang', '94300', 'Kota Samarahan', 'Sarawak', 'Touch n Go / GrabPay', 'EWL-20261021-3190', NULL, '2026-10-21 19:10:00'),
(5, 'CRW-202611-0005', 3, 'Processing', 343.00, 0.00, 0.00, 34.30, 343.00, 'Daniel Anak Empaling', '0198234567', 'No. 45, Lorong Song 4, Tabuan Heights', '93350', 'Kuching', 'Sarawak', 'FPX Online Banking (Billplz)', 'BPZ-20261108-5518', NULL, '2026-11-08 14:15:00'),
(6, 'CRW-202611-0006', 4, 'Confirmed', 540.00, 27.00, 0.00, 51.30, 513.00, 'Nurul Huda binti Rahman', '0137654321', '18 Jalan SS 15/4B, Subang Jaya', '47500', 'Subang Jaya', 'Selangor', 'Debit / Credit Card', 'CRD-20261119-8824', NULL, '2026-11-19 10:35:00'),
(7, 'CRW-202611-0007', 2, 'Pending Payment', 165.00, 0.00, 8.00, 16.50, 173.00, 'Siti Aminah binti Ali', '0128765432', 'Lot 12, Jalan Muara Tuang', '94300', 'Kota Samarahan', 'Sarawak', 'FPX Online Banking (Billplz)', 'BPZ-20261122-6109', NULL, '2026-11-22 16:05:00');

INSERT INTO order_items (order_id, product_id, product_name_snapshot, unit_price, quantity, line_total) VALUES
(1, 1, 'Pua Kumbu Table Runner', 189.90, 1, 189.90),
(1, 7, 'Orang Ulu Seed Bead Necklace', 145.00, 1, 145.00),
(2, 13, 'Kenyalang Hornbill Sculpture', 380.00, 1, 380.00),
(2, 14, 'Miniature Terabai War Shield', 195.00, 1, 195.00),
(3, 4, 'Framed Heritage Pua Wall Art', 460.00, 1, 460.00),
(4, 19, 'Penan Ajat Woven Backpack', 185.00, 1, 185.00),
(4, 24, 'Woven Bemban Coaster Set (6pc)', 48.00, 1, 48.00),
(5, 19, 'Penan Ajat Woven Backpack', 185.00, 1, 185.00),
(5, 21, 'Hand-Plaited Sarawak Tote', 158.00, 1, 158.00),
(6, 15, 'Kenyah Hudoq Wall Plaque', 540.00, 1, 540.00),
(7, 6, 'Pua Kumbu Heritage Tote Bag', 165.00, 1, 165.00);

INSERT INTO payments (order_id, method, amount, status, transaction_ref, paid_at) VALUES
(1, 'FPX Online Banking (Billplz)', 324.90, 'Paid', 'BPZ-20260818-9012', '2026-08-18 11:25:12'),
(2, 'DuitNow QR', 546.25, 'Paid', 'DNQ-20260912-4421', '2026-09-12 15:40:10'),
(3, 'FPX Online Banking (Billplz)', 450.00, 'Paid', 'BPZ-20261005-7743', '2026-10-05 09:50:19'),
(4, 'Touch n Go / GrabPay', 241.00, 'Paid', 'EWL-20261021-3190', '2026-10-21 19:10:08'),
(5, 'FPX Online Banking (Billplz)', 343.00, 'Paid', 'BPZ-20261108-5518', '2026-11-08 14:15:11'),
(6, 'Debit / Credit Card', 513.00, 'Paid', 'CRD-20261119-8824', '2026-11-19 10:35:06'),
(7, 'FPX Online Banking (Billplz)', 173.00, 'Pending', 'BPZ-20261122-6109', NULL);

INSERT INTO audit_logs (admin_id, action_type, target_table, target_id, summary, old_value, new_value, ip_address, created_at) VALUES
(1, 'price_change', 'products', 1, 'Adjusted Pua Kumbu Table Runner price for festive craft season', 'RM 179.90', 'RM 189.90', '127.0.0.1', '2026-10-01 09:30:00'),
(1, 'stock_change', 'products', 13, 'Restocked Kenyalang Hornbill Sculpture from Apai Rentap Timber Studio', '3', '6', '127.0.0.1', '2026-10-15 14:10:00'),
(1, 'order_status_change', 'orders', 5, 'Updated order CRW-202611-0005 status to Processing', 'Confirmed', 'Processing', '127.0.0.1', '2026-11-09 10:00:00');
