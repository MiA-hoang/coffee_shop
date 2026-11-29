CREATE DATABASE IF NOT EXISTS coffee_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE coffee_shop;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    image VARCHAR(500) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    reviewer_name VARCHAR(80) NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment VARCHAR(2000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT chk_review_rating CHECK (rating BETWEEN 1 AND 5),
    INDEX idx_reviews_product_created (product_id, created_at)
) ENGINE=InnoDB;

INSERT INTO products (name, description, price, image) VALUES
('Nâu Signature', 'Espresso đậm, sữa tươi và lớp kem cốt dừa béo nhẹ.', 45000, 'assets/images/cafemuoi.jpg'),
('Bạc xỉu kem muối', 'Vị sữa ngọt dịu, phủ kem muối mặn nhẹ ở cuối ngụm.', 42000, 'assets/images/cafemuoi.jpg'),
('Cold brew cam sả', 'Ủ lạnh 18 giờ, thêm cam tươi và chút sả thơm.', 55000, 'assets/images/cafemuoi.jpg'),
('Cappuccino caramel', 'Bọt sữa mịn, caramel cháy nhẹ trên nền espresso.', 49000, 'assets/images/cafemuoi.jpg');
