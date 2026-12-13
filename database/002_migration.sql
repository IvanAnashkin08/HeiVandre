USE heivandre;


ALTER TABLE orders 
ADD COLUMN customer_email VARCHAR(150) NOT NULL AFTER customer_phone;


ALTER TABLE products 
ADD COLUMN is_archived TINYINT(1) NOT NULL DEFAULT 0;