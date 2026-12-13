USE heivandre;


INSERT INTO roles (id, name) VALUES 
(1, 'admin'), 
(2, 'user');


INSERT INTO users (id, role_id, email, password_hash, full_name, phone, api_token) VALUES 
(1, 1, 'admin@heivandre.ru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Администратор HeiVandre', '+79990000000', 'admin_token_123');

INSERT INTO categories (id, name, slug) VALUES 
(1, 'Рюкзаки и сумки', 'backpacks'),
(2, 'Бивак и кемпинг', 'camping');

INSERT INTO products (id, category_id, title, description) VALUES 
(1, 1, 'Треккинговый рюкзак HeiVandre Nomad', 'Водоотталкивающий рюкзак с анатомической спинкой и чехлом от дождя'),
(2, 2, 'Термос HeiVandre Arctic 1L', 'Вакуумный термос из нержавеющей стали, держит тепло до 24 часов');


INSERT INTO product_variants (id, product_id, sku, title, price) VALUES 
(1, 1, 'HV-BP-45L-GRN', '45 литров / Хаки', 7900.00),
(2, 1, 'HV-BP-65L-BLK', '65 литров / Черный', 9500.00),
(3, 2, 'HV-TM-1L-STL', '1 литр / Стальной', 2400.00);


INSERT INTO stocks (variant_id, quantity, reserved) VALUES 
(1, 10, 0),
(2, 4, 0),
(3, 1, 0);
