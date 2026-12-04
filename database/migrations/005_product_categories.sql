SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    filter_key VARCHAR(100) NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @add_category_fk = NOT EXISTS (
    SELECT 1 FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND CONSTRAINT_NAME = 'fk_products_category'
);

INSERT IGNORE INTO product_categories (name)
SELECT existing.name
FROM (
    SELECT DISTINCT IF(TRIM(category) = '', 'Sem categoria', TRIM(category)) AS name FROM products
    UNION ALL SELECT 'Canecas'
    UNION ALL SELECT 'Tigelas e pratos'
    UNION ALL SELECT 'Bichinhos'
    UNION ALL SELECT 'Cestos e potes'
    UNION ALL SELECT 'Natal'
    UNION ALL SELECT 'Coleção da Dona Gê'
) AS existing
WHERE @add_category_fk;

UPDATE product_categories SET filter_key = CASE name
    WHEN 'Canecas' THEN 'canecas'
    WHEN 'Tigelas e pratos' THEN 'tigelas'
    WHEN 'Bichinhos' THEN 'bichinhos'
    WHEN 'Cestos e potes' THEN 'cestos'
    WHEN 'Natal' THEN 'natal'
    WHEN 'Coleção da Dona Gê' THEN 'dona-ge'
    ELSE NULL END
WHERE @add_category_fk;

UPDATE products p JOIN product_categories c
    ON c.name = IF(TRIM(p.category) = '', 'Sem categoria', TRIM(p.category))
SET p.category = c.name
WHERE @add_category_fk AND BINARY p.category <> BINARY c.name;

SET @sql = IF(@add_category_fk,
    'ALTER TABLE products ADD CONSTRAINT fk_products_category FOREIGN KEY (category) REFERENCES product_categories(name) ON UPDATE CASCADE ON DELETE RESTRICT',
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
