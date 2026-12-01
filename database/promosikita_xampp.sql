CREATE DATABASE IF NOT EXISTS promosikita
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE promosikita;

-- =========================
-- 1. Users
-- =========================
CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('visitor', 'seller', 'admin') NOT NULL DEFAULT 'visitor',
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    avatar_url VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 2. Stores / Toko
-- =========================
CREATE TABLE stores (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL,
    description TEXT DEFAULT NULL,
    whatsapp_number VARCHAR(25) DEFAULT NULL,
    logo_url VARCHAR(255) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stores_slug (slug),
    KEY idx_stores_user_id (user_id),
    CONSTRAINT fk_stores_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 3. Categories
-- =========================
CREATE TABLE categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_id BIGINT UNSIGNED DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    description TEXT DEFAULT NULL,
    image_url VARCHAR(255) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug),
    KEY idx_categories_parent (parent_id),
    CONSTRAINT fk_categories_parent
        FOREIGN KEY (parent_id) REFERENCES categories(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 4. Listings / Produk
-- =========================
CREATE TABLE listings (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    store_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    currency CHAR(3) NOT NULL DEFAULT 'IDR',
    status ENUM('draft','pending','approved','rejected','inactive','archived') NOT NULL DEFAULT 'pending',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    view_count INT UNSIGNED NOT NULL DEFAULT 0,
    click_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_listings_slug (slug),
    KEY idx_listings_store (store_id),
    KEY idx_listings_category (category_id),
    KEY idx_listings_status_created (status, created_at),
    CONSTRAINT fk_listings_store
        FOREIGN KEY (store_id) REFERENCES stores(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_listings_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 5. Listing Images
-- =========================
CREATE TABLE listing_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_listing_images_listing (listing_id),
    CONSTRAINT fk_listing_images_listing
        FOREIGN KEY (listing_id) REFERENCES listings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 6. Listing Links
-- =========================
CREATE TABLE listing_links (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    platform ENUM('whatsapp','shopee','tokopedia','tiktok','other') NOT NULL,
    label VARCHAR(60) NOT NULL,
    url TEXT NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_listing_links_listing (listing_id),
    CONSTRAINT fk_listing_links_listing
        FOREIGN KEY (listing_id) REFERENCES listings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 7. Click Tracking
-- =========================
CREATE TABLE listing_clicks (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    source VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_listing_clicks_listing (listing_id),
    KEY idx_listing_clicks_user (user_id),
    CONSTRAINT fk_listing_clicks_listing
        FOREIGN KEY (listing_id) REFERENCES listings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_listing_clicks_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 8. Favorites
-- =========================
CREATE TABLE favorites (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    listing_id BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_favorites_user_listing (user_id, listing_id),
    CONSTRAINT fk_favorites_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_favorites_listing
        FOREIGN KEY (listing_id) REFERENCES listings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 9. Moderation Logs
-- =========================
CREATE TABLE moderation_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    listing_id BIGINT UNSIGNED NOT NULL,
    admin_id BIGINT UNSIGNED NOT NULL,
    action ENUM('approved','rejected','pending','flagged') NOT NULL,
    note TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_moderation_logs_listing (listing_id),
    KEY idx_moderation_logs_admin (admin_id),
    CONSTRAINT fk_moderation_logs_listing
        FOREIGN KEY (listing_id) REFERENCES listings(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_moderation_logs_admin
        FOREIGN KEY (admin_id) REFERENCES users(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================
-- 10. Seed Categories
-- =========================
INSERT INTO categories (name, slug, description, sort_order) VALUES
('Pakaian', 'pakaian', 'Produk fashion dan pakaian', 1),
('Makanan', 'makanan', 'Produk makanan dan minuman', 2),
('Tas', 'tas', 'Produk tas dan aksesoris', 3),
('Kosmetik', 'kosmetik', 'Produk kecantikan dan perawatan', 4),
('Kerajinan', 'kerajinan', 'Produk handmade dan kerajinan', 5),
('Buku', 'buku', 'Produk buku dan perlengkapan baca', 6);

SET @pakaian_id = (SELECT id FROM categories WHERE slug = 'pakaian');
SET @makanan_id = (SELECT id FROM categories WHERE slug = 'makanan');
SET @tas_id = (SELECT id FROM categories WHERE slug = 'tas');
SET @kosmetik_id = (SELECT id FROM categories WHERE slug = 'kosmetik');
SET @kerajinan_id = (SELECT id FROM categories WHERE slug = 'kerajinan');
SET @buku_id = (SELECT id FROM categories WHERE slug = 'buku');

INSERT INTO categories (parent_id, name, slug, description, sort_order) VALUES
(@pakaian_id, 'Baju Muslim', 'baju-muslim', 'Pakaian muslim', 1),
(@makanan_id, 'Cemilan', 'cemilan', 'Cemilan dan snack', 1),
(@tas_id, 'Tas Wanita', 'tas-wanita', 'Tas untuk kebutuhan wanita', 1),
(@kosmetik_id, 'Skincare', 'skincare', 'Produk perawatan kulit', 1),
(@kerajinan_id, 'Anyaman', 'anyaman', 'Kerajinan anyaman tradisional', 1),
(@buku_id, 'Novel', 'novel', 'Buku cerita dan novel', 1);

INSERT INTO users (name, email, phone, password_hash, role, is_verified) VALUES
-- Password hash generated with password_hash('admin123', PASSWORD_DEFAULT).
('Admin PromosiKita', 'admin@promosikita.id', '081234567890', '$2y$10$0e.yk8slnTc1AtBEiMbLeuidUkOtpIdgYDnwiiws/DrjlDRQCGute', 'admin', 1);
