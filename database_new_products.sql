USE coffee_shop;

-- New menu items from the image files in public/assets/images.
INSERT INTO products (name, description, price, image)
SELECT 'Cafe Latte', 'Espresso đậm hòa cùng sữa tươi, phủ lớp latte art mềm mịn.', 45000, 'assets/images/cafelatte.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Cafe Latte');

INSERT INTO products (name, description, price, image)
SELECT 'Cappuccino dừa', 'Cappuccino thơm béo với lớp kem dừa nhẹ nhàng.', 52000, 'assets/images/cappuccinodua.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Cappuccino dừa');

INSERT INTO products (name, description, price, image)
SELECT 'Chanh leo cam sả', 'Chanh leo chua dịu kết hợp cam tươi và hương sả thơm.', 48000, 'assets/images/chanhleocamsa.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Chanh leo cam sả');

INSERT INTO products (name, description, price, image)
SELECT 'Mango Coconut Sparkling Cooler', 'Xoài chín, dừa mát và soda sủi nhẹ cho ngày nắng.', 55000, 'assets/images/mangococonutsparklingcooler.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Mango Coconut Sparkling Cooler');

INSERT INTO products (name, description, price, image)
SELECT 'Matcha Latte', 'Matcha thơm dịu hòa cùng sữa tươi, phủ lớp kem mịn.', 50000, 'assets/images/matchalatte.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Matcha Latte');

INSERT INTO products (name, description, price, image)
SELECT 'Trà cam', 'Trà thanh mát kết hợp cam tươi và chút hương thảo mộc.', 42000, 'assets/images/tracam.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Trà cam');

INSERT INTO products (name, description, price, image)
SELECT 'Trà vải', 'Trà thơm nhẹ dùng cùng vải ngọt và đá mát lạnh.', 45000, 'assets/images/travai.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Trà vải');

INSERT INTO products (name, description, price, image)
SELECT 'Vanilla Jasmine', 'Vị vanilla dịu ngọt hòa cùng hương hoa nhài thanh tao.', 48000, 'assets/images/vanillajasmine.jpg'
WHERE NOT EXISTS (SELECT 1 FROM products WHERE name = 'Vanilla Jasmine');
