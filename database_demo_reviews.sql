USE coffee_shop;

-- Demo-only reviews for previewing the rating and comment UI.
-- Safe to import more than once: each demo entry is checked before insert.
INSERT INTO product_reviews (product_id, reviewer_name, rating, comment)
SELECT p.id, 'Minh', 5, 'Vị cà phê đậm, lớp kem béo nhẹ và uống khá cân bằng.'
FROM products p WHERE p.name = 'Nâu Signature'
AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.reviewer_name = 'Minh' AND r.comment = 'Vị cà phê đậm, lớp kem béo nhẹ và uống khá cân bằng.') LIMIT 1;

INSERT INTO product_reviews (product_id, reviewer_name, rating, comment)
SELECT p.id, 'Lan', 4, 'Thơm và dễ uống, mình thích hậu vị cà phê.'
FROM products p WHERE p.name = 'Nâu Signature'
AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.reviewer_name = 'Lan' AND r.comment = 'Thơm và dễ uống, mình thích hậu vị cà phê.') LIMIT 1;

INSERT INTO product_reviews (product_id, reviewer_name, rating, comment)
SELECT p.id, 'Gia Huy', 5, 'Kem muối mặn nhẹ, hợp với vị sữa ngọt.'
FROM products p WHERE p.name = 'Bạc xỉu kem muối'
AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.reviewer_name = 'Gia Huy' AND r.comment = 'Kem muối mặn nhẹ, hợp với vị sữa ngọt.') LIMIT 1;

INSERT INTO product_reviews (product_id, reviewer_name, rating, comment)
SELECT p.id, 'Vy', 4, 'Vị dịu, lớp kem không quá mặn.'
FROM products p WHERE p.name = 'Bạc xỉu kem muối'
AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.reviewer_name = 'Vy' AND r.comment = 'Vị dịu, lớp kem không quá mặn.') LIMIT 1;

INSERT INTO product_reviews (product_id, reviewer_name, rating, comment)
SELECT p.id, 'Girl đẹp gái tím tái con tim', 5, 'Vị cam sả thơm, uống lạnh rất hợp ngày nóng.'
FROM products p WHERE p.name = 'Cold brew cam sả'
AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.reviewer_name = 'Girl đẹp gái tím tái con tim' AND r.comment = 'Vị cam sả thơm, uống lạnh rất hợp ngày nóng.') LIMIT 1;

INSERT INTO product_reviews (product_id, reviewer_name, rating, comment)
SELECT p.id, 'Thu Trang', 4, 'Cà phê thanh, mùi cam dễ chịu.'
FROM products p WHERE p.name = 'Cold brew cam sả'
AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.reviewer_name = 'Thu Trang' AND r.comment = 'Cà phê thanh, mùi cam dễ chịu.') LIMIT 1;

INSERT INTO product_reviews (product_id, reviewer_name, rating, comment)
SELECT p.id, 'Khoa', 5, 'Bọt sữa mịn, caramel thơm và không quá ngọt.'
FROM products p WHERE p.name = 'Cappuccino caramel'
AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.reviewer_name = 'Khoa' AND r.comment = 'Bọt sữa mịn, caramel thơm và không quá ngọt.') LIMIT 1;

INSERT INTO product_reviews (product_id, reviewer_name, rating, comment)
SELECT p.id, 'Thắng Chó', 4, 'Cappuccino thơm, hợp uống buổi sáng.'
FROM products p WHERE p.name = 'Cappuccino caramel'
AND NOT EXISTS (SELECT 1 FROM product_reviews r WHERE r.reviewer_name = 'Thắng Chó' AND r.comment = 'Cappuccino thơm, hợp uống buổi sáng.') LIMIT 1;
